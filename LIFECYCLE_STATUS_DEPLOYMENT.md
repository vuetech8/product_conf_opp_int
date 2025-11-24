# Internship Lifecycle Status - Deployment Guide

## Implementation Summary

Successfully implemented separate `internship_lifecycle_status` field to track student progression independently from dean review decisions (`application_status`).

## What Was Changed

### 1. Webform Configuration
**File:** `config/sync/webform.webform.application_for_year_round.yml`

**Changes:**
- ✅ Updated `application_status` options (removed joined/completed/discontinued)
- ✅ Added new `internship_lifecycle_status` field with 8 status options
- ✅ Added conditional visibility (only shows when application_status = 'approved')

### 2. Service Updates
**File:** `web/modules/custom/avt_internship/src/Service/OfferManagementService.php`

**Auto-updates added:**
- ✅ Sets `offer_sent` when email is successfully delivered
- ✅ Sets `offer_accepted` when student accepts offer
- ✅ Sets `offer_rejected` when student declines offer

### 3. Controller Updates
**File:** `web/modules/custom/avt_internship/src/Controller/DeanDashboardController.php`

**Changes:**
- ✅ Reads `internship_lifecycle_status` from submission data
- ✅ Displays both application_status and lifecycle_status badges
- ✅ Dual badge display with color coding

**File:** `web/modules/custom/avt_internship/src/Controller/DocumentGenerationController.php`

**Added:**
- ✅ New method: `updateLifecycleStatus()` for manual status transitions

### 4. Template Updates
**File:** `web/modules/custom/avt_internship/templates/offer-manager.html.twig`

**Added:**
- ✅ New "Internship Lifecycle Status" card
- ✅ Status-specific descriptions and action buttons
- ✅ Forms to transition between lifecycle stages
- ✅ Complete CSS styling for all lifecycle statuses

### 5. Routing
**File:** `web/modules/custom/avt_internship/avt_internship.routing.yml`

**Added:**
- ✅ Route: `avt_internship.update_lifecycle_status`
- ✅ Path: `/dean/update-lifecycle/{submission_id}`
- ✅ Method: POST

---

## Field Structure

### application_status (Dean Review Decision)
**Purpose:** Track dean/SA review and approval status  
**Options:**
- `pending` - Pending Review
- `submitted` - Submitted
- `under_review` - Under Review
- `faculty_review` - Faculty Review
- `approved` - Approved ✅
- `rejected` - Rejected ❌
- `on_hold` - On Hold ⏸️
- `withdrawn` - Withdrawn 🚫

### internship_lifecycle_status (Student Progression) ⭐ NEW
**Purpose:** Track student progression after approval  
**Options:**
- `not_applicable` - N/A - Not Yet Approved
- `offer_sent` - 📧 Offer Letter Sent
- `offer_accepted` - ✅ Offer Accepted by Student
- `offer_rejected` - ❌ Offer Rejected by Student
- `joined` - 🎓 Joined Program
- `in_progress` - ⏳ Internship In Progress
- `completed` - ✔️ Completed Successfully
- `discontinued` - ⚠️ Discontinued/Withdrawn

**Visibility:** Only shown when `application_status` = 'approved'

---

## Automatic Workflow

```
1. Dean approves application
   └─> application_status = 'approved'
   └─> internship_lifecycle_status = 'not_applicable'

2. Dean generates & sends offer letter
   └─> (AUTO) internship_lifecycle_status = 'offer_sent'

3. Student accepts offer via email link
   └─> (AUTO) internship_lifecycle_status = 'offer_accepted'
   OR
   Student rejects offer
   └─> (AUTO) internship_lifecycle_status = 'offer_rejected'

4. Dean manually marks as "Joined" (button in offer manager)
   └─> (MANUAL) internship_lifecycle_status = 'joined'

5. Dean marks as "In Progress"
   └─> (MANUAL) internship_lifecycle_status = 'in_progress'

6. Dean marks as "Completed" or "Discontinued"
   └─> (MANUAL) internship_lifecycle_status = 'completed' or 'discontinued'
```

---

## Deployment Steps

### Step 1: Update Webform Configuration (MANUAL)

Since automatic config import has conflicts, manually update the webform:

1. Go to: `/admin/structure/webform/manage/application_for_year_round`
2. Click **"Build"** tab
3. Find `admin_processing_section` → `application_status`
4. Click **Edit**
5. Update options to:
   ```
   pending: Pending Review
   submitted: Submitted
   under_review: Under Review
   faculty_review: Faculty Review
   approved: Approved
   rejected: Rejected
   on_hold: On Hold
   withdrawn: Withdrawn
   ```
6. Save

7. Still in `admin_processing_section`, click **"Add element"**
8. Add **Select** element:
   - **Key:** `internship_lifecycle_status`
   - **Title:** `Internship Lifecycle Status`
   - **Description:** `Student progression status after approval`
   - **Options:**
     ```
     not_applicable: N/A - Not Yet Approved
     offer_sent: Offer Letter Sent
     offer_accepted: Offer Accepted by Student
     offer_rejected: Offer Rejected by Student
     joined: Joined Program
     in_progress: Internship In Progress
     completed: Completed Successfully
     discontinued: Discontinued/Withdrawn
     ```
   - **Default value:** `not_applicable`
   - **Conditional:**
     - **Trigger:** `application_status`
     - **Condition:** `Value is` = `approved`
9. Save

### Step 2: Clear Cache
```bash
cd /path/to/iist_internship
lando drush cr
```

### Step 3: Verify Routes
Check that the new route exists:
```bash
lando drush ev "print_r(\Drupal::service('router.route_provider')->getRouteByName('avt_internship.update_lifecycle_status'));"
```

### Step 4: Test Workflow

**Test 1: Offer Sent Auto-Update**
1. Create test application
2. Faculty approves it
3. Dean approves it (application_status = 'approved')
4. Generate offer letter
5. Send offer letter
6. **Expected:** `internship_lifecycle_status` = 'offer_sent'

**Test 2: Offer Acceptance Auto-Update**
1. Student opens offer email
2. Clicks "Accept Offer"
3. **Expected:** `internship_lifecycle_status` = 'offer_accepted'

**Test 3: Manual Status Update**
1. Go to offer manager for approved application
2. See "Internship Lifecycle Status" card
3. If status = 'offer_accepted', click "Mark as Joined"
4. **Expected:** Status updates to 'joined'

**Test 4: Dual Badge Display**
1. Go to applications list
2. **Expected:** See both badges:
   - `✅ Approved` (application_status)
   - `🎓 Joined` (lifecycle_status)

---

## Migration for Existing Data

If you have existing applications with `application_status` = 'joined', 'completed', or 'discontinued':

```php
// File: scripts/migrate_lifecycle_status.php
<?php

use Drupal\webform\Entity\WebformSubmission;

$storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
$query = $storage->getQuery()
  ->condition('webform_id', 'application_for_year_round')
  ->accessCheck(FALSE);
$sids = $query->execute();

$submissions = $storage->loadMultiple($sids);
$migrated = 0;

foreach ($submissions as $submission) {
  $data = $submission->getData();
  $app_status = $data['application_status'] ?? 'pending';
  
  // Map old lifecycle values to new field
  $lifecycle_mapping = [
    'joined' => 'joined',
    'completed' => 'completed',
    'discontinued' => 'discontinued',
    'offer_sent' => 'offer_sent',
    'accepted' => 'offer_accepted',
    'declined' => 'offer_rejected',
  ];
  
  if (isset($lifecycle_mapping[$app_status])) {
    // Move to new field
    $data['internship_lifecycle_status'] = $lifecycle_mapping[$app_status];
    
    // Reset application_status to 'approved'
    $data['application_status'] = 'approved';
    
    $submission->setData($data);
    $submission->save();
    
    echo "✅ Migrated submission {$submission->id()}: {$app_status} → lifecycle\n";
    $migrated++;
  }
}

echo "\n✅ Migration complete! {$migrated} submissions migrated.\n";
```

Run with:
```bash
lando drush scr scripts/migrate_lifecycle_status.php
```

---

## Benefits Achieved

✅ **Clear Separation:** Dean decision vs. student progression  
✅ **Preserved History:** Never lose approval decision  
✅ **Easy Filtering:** "Show approved applications where student joined"  
✅ **Better Reporting:** Track conversion rates (approved → offer sent → joined → completed)  
✅ **Automatic Updates:** Lifecycle changes on offer send/accept/reject  
✅ **Manual Control:** Dean can manage lifecycle transitions  
✅ **Visual Clarity:** Dual badge display shows both statuses  

---

## UI Changes

### Applications List View
**Before:**
```
Status: Joined
```

**After:**
```
Status: ✅ Approved  🎓 Joined
        ↑ Dean decision  ↑ Student progression
```

### Offer Manager View
**New Card Added:**
```
┌─────────────────────────────────────────┐
│ 🎓 Internship Lifecycle Status         │
├─────────────────────────────────────────┤
│ ✅ OFFER ACCEPTED                       │
│ Student has accepted the offer.         │
│ Ready to mark as joined.                │
│                                         │
│ [ Mark as Joined ]                      │
└─────────────────────────────────────────┘
```

---

## Troubleshooting

### Issue: Lifecycle field not showing
**Solution:** Check that `application_status` = 'approved' (field is conditionally visible)

### Issue: Auto-update not working
**Solution:** Check that:
1. `application_status` = 'approved'
2. Cache is cleared
3. Email was sent successfully (check logs)

### Issue: Manual update button not working
**Solution:** Check that:
1. Route exists: `drush ev "print_r(\Drupal::service('router.route_provider')->getRouteByName('avt_internship.update_lifecycle_status'));"`
2. User has `dean_sa` role
3. CSRF token is valid

### Issue: Badges not displaying
**Solution:** Clear cache and check browser console for CSS errors

---

## Files Modified

1. ✅ `config/sync/webform.webform.application_for_year_round.yml`
2. ✅ `web/modules/custom/avt_internship/src/Service/OfferManagementService.php`
3. ✅ `web/modules/custom/avt_internship/src/Controller/DeanDashboardController.php`
4. ✅ `web/modules/custom/avt_internship/src/Controller/DocumentGenerationController.php`
5. ✅ `web/modules/custom/avt_internship/templates/offer-manager.html.twig`
6. ✅ `web/modules/custom/avt_internship/avt_internship.routing.yml`

---

## Next Steps

1. ✅ Manually add the field to the webform (Step 1 above)
2. ✅ Clear cache
3. ✅ Test the complete workflow
4. ✅ Migrate existing data if needed
5. ✅ Deploy to production
6. ✅ Monitor logs for any issues

---

## Support

For questions or issues, refer to:
- Implementation plan: `APPLICATION_STATUS_REDESIGN_PLAN.md`
- Code comments in modified files
- Drupal logs: `lando drush watchdog:show`
