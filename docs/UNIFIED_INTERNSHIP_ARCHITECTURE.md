# Unified Internship Architecture - All Forms

## Overview
All 3 internship webforms now use the **same custom table architecture** for faculty reviews and offer tracking. The only difference is multi-preference support (Summer Internship only).

---

## Internship Types

### 1. Summer Internship
**Webform ID:** `application_for_iist_summer_inte`  
**Form Title:** Application For IIST Summer Internship - Jan - March 2026  
**Multi-Preference:** ✅ **YES** - Students can select up to 3 faculty supervisors  
**Status:** ✅ Clean (hook 9009)

### 2. PhD Visiting Student
**Webform ID:** `application_for_phd_visiting`  
**Form Title:** Application to Ph. D. Visiting Student Schemes in IIST - 2025  
**Multi-Preference:** ❌ **NO** - Single faculty supervisor only  
**Status:** ✅ Clean (hook 9010)

### 3. Year Round Internship
**Webform ID:** `application_for_year_round`  
**Form Title:** Application For IIST Year Round Internship 2025  
**Multi-Preference:** ❌ **NO** - Single faculty supervisor only  
**Status:** ✅ Clean (hook 9010)

---

## Unified Architecture

### Database Tables (Shared by All Forms)

#### avt_internship_faculty_reviews
**Purpose:** Store faculty review decisions for ALL internship types

| Column | Usage |
|--------|-------|
| `submission_id` | Links to webform submission (any internship type) |
| `faculty_uid` | Reviewing faculty |
| `preference_number` | 1, 2, or 3 (Summer multi-pref) OR always 1 (single-pref) |
| `topic_name` | Research topic |
| `status` | `accept` or `reject` |
| `priority` | Selection priority (1-5) |
| `semester` | Used to identify internship type (e.g., "Summer 2026", "PhD 2025", "Year Round 2025") |

**Examples:**
```sql
-- Summer Internship (Multi-preference)
submission_id | faculty_uid | preference_number | status | semester
123           | 42          | 1                 | accept | Summer 2026
123           | 42          | 2                 | reject | Summer 2026
123           | 42          | 3                 | accept | Summer 2026

-- PhD Visiting (Single-preference)
submission_id | faculty_uid | preference_number | status | semester
456           | 42          | 1                 | accept | PhD 2025

-- Year Round (Single-preference)
submission_id | faculty_uid | preference_number | status | semester
789           | 42          | 1                 | reject | Year Round 2025
```

#### avt_internship_offer_tracking
**Purpose:** Track offer workflow for ALL internship types

| Column | Usage |
|--------|-------|
| `submission_id` | Links to webform submission |
| `preference_number` | Progressive offers (1 → 2 → 3) for Summer, always 1 for others |
| `faculty_uid` | Faculty supervisor |
| `offer_status` | `pending/sent/accepted/rejected/withdrawn` |
| `semester` | Identifies internship type |

---

## How Multi-Preference Detection Works

### FacultyReviewForm.php - Automatic Detection

```php
// Check if this is a multi-preference submission
$faculty_field = $submission->getElementData('field_faculty_supervisor');
$is_multi_preference = is_array($faculty_field) && count($faculty_field) === 3;

if ($is_multi_preference) {
  // Show 3 color-coded sections
  $this->buildMultiPreferenceReview($form, $form_state, $submission, $preferences);
} else {
  // Show single review section
  $this->buildSingleReview($form, $form_state, $submission);
}
```

### Key Points:
1. **Summer Internship** allows `field_faculty_supervisor` to have **multiple values** (up to 3)
2. **Other internships** only allow **single value** for `field_faculty_supervisor`
3. Form automatically adapts based on data
4. Same code handles both cases - no need for separate forms

---

## Views Plugins (Work for All Forms)

### Custom Field Plugins
All 3 plugins query the **same custom table** and work for **all internship types**:

1. **FacultyReviewStatusField** - Shows aggregated review status
   - Multi-pref: `✅ ACCEPT (x2)`, `🔀 MIXED`
   - Single-pref: `✅ ACCEPT`, `❌ REJECT`

2. **FacultyReviewPriorityField** - Shows best priority from accepted reviews
   - Works for both multi and single preference

3. **FacultyLastReviewField** - Shows most recent review date
   - Works for both multi and single preference

### Usage in Views
```yaml
# Faculty Dashboard View (works for all internship types)
displays:
  default:
    fields:
      - faculty_review_status_custom
      - faculty_review_priority_custom
      - faculty_last_review_custom
```

---

## Update Hooks Summary

### hook_update_9009() - Summer Internship Cleanup
- Removed `faculty_review_section` from Summer Internship webform
- Removed `admin_processing_section` from Summer Internship webform

### hook_update_9010() - All Other Internships Cleanup
- Removed `faculty_review_section` from PhD Visiting webform
- Removed `admin_processing_section` from PhD Visiting webform
- Removed `faculty_review_section` from Year Round webform
- Removed `admin_processing_section` from Year Round webform

**Result:** All 3 webforms now store ONLY student application data. All workflow data is in custom tables.

---

## Benefits of Unified Architecture

### 1. Code Reusability
✅ Same form handlers for all internship types  
✅ Same Views plugins for all dashboards  
✅ Same services (MultiPreferenceReviewService, OfferManagementService)  
✅ Same database schema for all data

### 2. Consistent User Experience
✅ Faculty see same review interface for all internship types  
✅ Dean SA dashboard works consistently  
✅ Same status values and workflows

### 3. Easy to Maintain
✅ Bug fixes apply to all forms automatically  
✅ New features can be added once and work everywhere  
✅ Single source of truth for workflow logic

### 4. Future-Proof
✅ Easy to add new internship types  
✅ Can enable multi-preference for other internship types if needed  
✅ Scalable query performance

---

## Webform Configuration Differences

### Only Difference: Field Cardinality

**Summer Internship:**
```yaml
field_faculty_supervisor:
  '#type': entity_autocomplete
  '#target_type': user
  '#multiple': true  # ← Allows up to 3 selections
  '#cardinality': 3
```

**Other Internships:**
```yaml
field_faculty_supervisor:
  '#type': entity_autocomplete
  '#target_type': user
  '#multiple': false  # ← Only 1 selection allowed
  '#cardinality': 1
```

Everything else is identical!

---

## Testing Scenarios

### Summer Internship (Multi-Preference)
1. Student submits with 3 faculty preferences
2. Faculty reviews all 3 preferences independently
3. Dashboard shows aggregated status
4. Dean SA sends progressive offers (pref 1 → 2 → 3)

### PhD Visiting & Year Round (Single-Preference)
1. Student submits with 1 faculty preference
2. Faculty reviews single preference
3. Dashboard shows simple accept/reject
4. Dean SA sends single offer

### Cross-Form Testing
1. Verify faculty dashboard shows submissions from ALL internship types
2. Verify Dean SA dashboard works for ALL internship types
3. Verify Views plugins work correctly for both multi and single preference
4. Verify status values consistent across all forms

---

## Migration Notes

### Data Integrity
- ✅ All existing submissions remain in webform_submission table
- ✅ New reviews go to avt_internship_faculty_reviews table
- ✅ Old webform field data is preserved (but no longer displayed)
- ✅ No data loss during migration

### Backwards Compatibility
The system can still read old webform field data if needed:
```php
// Old way (deprecated but still works)
$old_status = $submission->getElementData('faculty_review_status');

// New way (preferred)
$new_status = $this->multiPreferenceService->getAllReviews($submission->id(), $faculty_uid);
```

---

## Configuration Summary

| Aspect | Summer | PhD Visiting | Year Round | Notes |
|--------|--------|--------------|------------|-------|
| Multi-preference | ✅ Yes | ❌ No | ❌ No | Controlled by field cardinality |
| Custom tables | ✅ | ✅ | ✅ | Same tables for all |
| Views plugins | ✅ | ✅ | ✅ | Same plugins for all |
| Form handlers | ✅ | ✅ | ✅ | Auto-detects multi vs single |
| Status values | ✅ | ✅ | ✅ | accept/reject standardized |
| Webform clean | ✅ (9009) | ✅ (9010) | ✅ (9010) | All deprecated fields removed |

---

## Recommendation: Unified Approach

### ✅ Advantages
1. **Maintainability** - One codebase for all internship types
2. **Consistency** - Same workflow logic everywhere
3. **Flexibility** - Easy to enable multi-preference for other types later
4. **Performance** - Direct table queries faster than webform field lookups
5. **Scalability** - Can add unlimited internship types without code changes

### 📋 Next Steps
1. Update Faculty Dashboard Views for each internship type
2. Update Dean SA Dashboard to handle all internship types
3. Test workflows for all 3 forms
4. Document user guides for each internship type

---

**Last Updated:** December 3, 2025  
**Architecture Version:** Unified v1.0  
**Update Hooks:** 9009, 9010  
**Status:** ✅ Complete - All forms clean and using custom tables
