# Custom Table Migration - Code Review and Fix Plan

## Date: December 3, 2025

## Current Situation

The custom tables (`avt_internship_faculty_reviews` and `avt_internship_offer_tracking`) exist and update hooks 9009-9010 have removed deprecated webform sections. However, **multiple controllers and services are still reading review status from webform submission data** instead of from custom tables.

---

## Test Results Summary

**✅ Working:**
- Custom tables exist
- Webform sections removed
- Services exist
- Views plugins registered

**❌ Not Working:**
- Controllers still reading from webform fields
- Column naming mismatch in documentation vs actual schema
- Missing helper methods in services
- No views_data_alter to inject custom table data

---

## Actual Database Schema

### avt_internship_faculty_reviews (ACTUAL columns)
```
id                  - int (auto_increment)
submission_id       - int
faculty_uid         - int
preference_number   - tinyint
topic_id            - int (NOT topic_name!)
review_status       - varchar(20) (NOT status!)
selection_priority  - smallint (NOT priority!)
faculty_comments    - longtext (NOT comments!)
reviewed_at         - int (timestamp)
created_at          - int (timestamp)
```

**Missing columns from documentation:**
- `reviewed_by` - NOT in table
- `semester` - NOT in table

---

## Files That Need Updating

### 1. **FacultyDashboardController.php** ❌ CRITICAL
**Problem:** Reading `faculty_review_status`, `faculty_comments` from webform data

**Lines to fix:**
- Line 86: `$status = $data['faculty_review_status'] ?? '';`
- Line 1120: `$status = (isset($data['faculty_review_status'])...`
- Line 1229: `$status = (isset($data['faculty_review_status'])...`
- Line 1319: `$faculty_review_status = (isset($data['faculty_review_status'])...`
- Line 1322: `$faculty_comments = $data['faculty_comments'] ?? '';`

**Solution:** Query custom table for review data instead

### 2. **FacultySubmissionAccessService.php** ❌ CRITICAL
**Problem:** Reading `faculty_review_status` from webform to count pending/reviewed

**Lines to fix:**
- Line 85: `$status = $data['faculty_review_status'] ?? '';`

**Solution:** Query custom table for review counts

### 3. **DeanDashboardController.php** ❌ CRITICAL
**Problem:** Reading `faculty_review_status`, `application_status` from webform

**Lines to fix:**
- Line 193: `$faculty_status = (isset($data['faculty_review_status'])...`
- Line 300: `$faculty_status = (isset($data['faculty_review_status'])...`
- Line 469: `$faculty_status = isset($data['faculty_review_status'])...`
- Line 943: `$faculty_status = (isset($data['faculty_review_status'])...`
- Line 1717: `$faculty_review_status = (isset($data['faculty_review_status'])...`
- Line 1872: `$faculty_review_status = (isset($data['faculty_review_status'])...`
- Line 2173: `$status = (isset($data['faculty_review_status'])...`

**Solution:** Query custom tables for both faculty reviews and offers

### 4. **OfferManagementService.php** ⚠️ MEDIUM
**Problem:** Reading `application_status` from webform

**Lines to fix:**
- Line 284: `if (($submission_data['application_status'] ?? '') === 'approved')`
- Line 538: Similar check
- Line 621: Similar check

**Solution:** Read from `avt_internship_offer_tracking` table

---

## Implementation Strategy

### Phase 1: Add Helper Methods to Services ✅ DO FIRST

**MultiPreferenceReviewService - Add these methods:**

```php
/**
 * Get all reviews for a specific submission and faculty.
 * 
 * @param int $submission_id
 * @param int $faculty_uid
 * @return array
 */
public function getFacultyReviewsForSubmission($submission_id, $faculty_uid) {
  return $this->database->select('avt_internship_faculty_reviews', 'r')
    ->fields('r')
    ->condition('submission_id', $submission_id)
    ->condition('faculty_uid', $faculty_uid)
    ->orderBy('preference_number', 'ASC')
    ->execute()
    ->fetchAllAssoc('preference_number', \PDO::FETCH_ASSOC);
}

/**
 * Get aggregated review status for a submission/faculty combo.
 * 
 * @param int $submission_id
 * @param int $faculty_uid
 * @return string ('pending', 'accept', 'reject', 'mixed')
 */
public function getAggregatedReviewStatus($submission_id, $faculty_uid) {
  $reviews = $this->getFacultyReviewsForSubmission($submission_id, $faculty_uid);
  
  if (empty($reviews)) {
    return 'pending';
  }
  
  $statuses = array_column($reviews, 'review_status');
  $has_accept = in_array('accept', $statuses);
  $has_reject = in_array('reject', $statuses);
  
  if ($has_accept && $has_reject) {
    return 'mixed';
  } elseif ($has_accept) {
    return 'accept';
  } elseif ($has_reject) {
    return 'reject';
  }
  
  return 'pending';
}

/**
 * Check if faculty has reviewed a submission.
 * 
 * @param int $submission_id
 * @param int $faculty_uid
 * @return bool
 */
public function hasReviewed($submission_id, $faculty_uid) {
  $count = $this->database->select('avt_internship_faculty_reviews', 'r')
    ->condition('submission_id', $submission_id)
    ->condition('faculty_uid', $faculty_uid)
    ->condition('review_status', 'pending', '!=')
    ->countQuery()
    ->execute()
    ->fetchField();
  
  return $count > 0;
}
```

### Phase 2: Update Controllers to Use Services

**Pattern to replace:**
```php
// OLD - Reading from webform
$faculty_review_status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
  ? $data['faculty_review_status'] 
  : 'pending';

// NEW - Reading from custom table
$faculty_review_status = $this->multiPreferenceService->getAggregatedReviewStatus(
  $submission->id(),
  $faculty_uid
);
```

### Phase 3: Add Views Integration via hook_views_data_alter()

**Currently missing:** A way for Views to automatically show custom table data for each submission.

**Add to avt_internship.module:**

```php
/**
 * Implements hook_views_data_alter().
 */
function avt_internship_views_data_alter(array &$data) {
  // Add relationship from webform_submission to faculty_reviews
  $data['webform_submission']['faculty_reviews_rel'] = [
    'title' => t('Faculty Reviews'),
    'help' => t('Reference to faculty review records in custom table'),
    'relationship' => [
      'base' => 'avt_internship_faculty_reviews',
      'base field' => 'submission_id',
      'relationship field' => 'sid',
      'id' => 'standard',
      'label' => t('Faculty Reviews'),
    ],
  ];
  
  // Add direct fields that aggregate from custom table
  $data['webform_submission']['faculty_review_aggregate_status'] = [
    'title' => t('Faculty Review Status (Aggregated)'),
    'help' => t('Aggregated faculty review status from custom table'),
    'field' => [
      'id' => 'faculty_review_status_field',
    ],
  ];
}
```

---

## Testing Checklist

After implementing fixes:

- [ ] Faculty Dashboard shows correct review status from custom table
- [ ] Faculty Dashboard counts (pending/reviewed) are accurate
- [ ] Single-preference submissions show status correctly
- [ ] Multi-preference submissions show aggregated status
- [ ] Dean SA Dashboard reads from custom tables
- [ ] Offer tracking uses offer_tracking table
- [ ] Views display custom field data correctly
- [ ] Test script passes all tests

---

## Backward Compatibility

**Question:** Should we keep old webform fields for backward compatibility?

**Answer:** NO - because:
1. Update hooks 9009-9010 already removed the webform sections
2. No migration needed (old data stays in webform, new workflow uses tables)
3. Clean separation: webforms = student data, tables = workflow data

**However:** We should add a one-time migration script to copy any existing webform review data into custom tables (if needed for production deployment).

---

## Next Steps (Priority Order)

1. ✅ **Run test script** - Identify all failing tests
2. 🔨 **Add missing methods to MultiPreferenceReviewService**
3. 🔨 **Update FacultyDashboardController** to use service methods
4. 🔨 **Update FacultySubmissionAccessService** to use service methods
5. 🔨 **Update DeanDashboardController** to use service methods
6. 🔨 **Add hook_views_data_alter()** for Views integration
7. ✅ **Re-run test script** - All should pass
8. 📋 **Create migration script** (optional - for production)
9. 📝 **Update documentation** with correct column names

---

## Files to Create/Modify

### Create:
1. `test_custom_tables.php` - ✅ DONE
2. `CUSTOM_TABLE_MIGRATION_PLAN.md` - This file ✅ DONE
3. `migrate_webform_reviews_to_tables.php` - Optional migration script

### Modify:
1. `MultiPreferenceReviewService.php` - Add helper methods
2. `FacultyDashboardController.php` - Use services
3. `FacultySubmissionAccessService.php` - Use services
4. `DeanDashboardController.php` - Use services
5. `OfferManagementService.php` - Use offer_tracking table
6. `avt_internship.module` - Add hook_views_data_alter()

---

## Estimated Time

- Add service methods: **30 min**
- Update Faculty Dashboard Controller: **1 hour**
- Update Dean Dashboard Controller: **1 hour**
- Add Views integration: **30 min**
- Testing and fixes: **1 hour**

**Total: ~4 hours**

---

## Risk Assessment

**LOW RISK** because:
- Database tables exist and are populated
- Webform sections already removed
- Services already exist
- Only need to change WHERE data is READ FROM
- No data loss (webform data preserved)
- Can test incrementally per controller

---

## Success Criteria

1. ✅ Test script passes 100%
2. ✅ Faculty dashboard shows accurate review status
3. ✅ Multi-preference reviews display correctly
4. ✅ Dean SA dashboard reads from custom tables
5. ✅ No references to deprecated webform fields in code
6. ✅ Views display custom table data
7. ✅ Documentation matches actual implementation

---

**Status:** 📋 PLAN COMPLETE - Ready for implementation
**Next Action:** Add helper methods to MultiPreferenceReviewService
