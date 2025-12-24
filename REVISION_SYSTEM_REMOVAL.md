# Abstract Revision/Version System Removal - Complete Guide

## Overview
The abstract management system has been simplified by removing all revision/version tracking functionality. This change makes the workflow more straightforward: abstracts are reviewed once, and admin can directly edit submissions if needed.

## Changes Made

### 1. Database Changes
**Tables Removed:**
- `avt_conference_abstract_submissions` - Version tracking table
- `avt_conference_abstract_status_history` - Status history table  
- `avt_conference_admin_decisions` - Admin decisions table

**Fields Removed from `avt_conference_abstract_reviews`:**
- `abstract_version_id` - Link to version table
- `is_final_review` - Final review flag
- `review_round` - Review round number

### 2. Status Workflow Simplified

**Old Workflow:**
- Pending → Under Review → Reviewed → Needs Revision → (repeat) → Accepted/Rejected

**New Workflow:**
- Pending (Pending Reviewer Assignment) → Under Review → Reviewed → Accepted/Rejected

### 3. Files Modified

#### Core Files Removed:
- `src/Controller/AbstractRevisionsController.php` - Version/timeline controller

#### Files Updated:
1. **avt_conference.install**
   - Removed version/revision tables from schema
   - Added update hook `avt_conference_update_9017()` to drop obsolete tables

2. **avt_conference.routing.yml**
   - Removed routes: `abstract_versions`, `abstract_compare`, `status_timeline`

3. **src/Service/AbstractStatusService.php**
   - Completely rewritten as simplified service
   - Deprecated methods return NULL/empty to prevent errors
   - Status managed directly on webform submissions

4. **src/Service/AbstractDecisionService.php**
   - Updated to remove revision-related parameters

5. **src/Controller/AdminAbstractsController.php**
   - Removed "Needs Revision" tab
   - Updated "Pending" tab label to "Pending Reviewer Assignment"
   - Removed major_revision_required and revision_required from unique author counts

6. **src/Controller/ConferenceAdminDashboardController.php**
   - Removed "Needs Revision" status badge

7. **src/Controller/ReviewerDashboardController.php**
   - Removed "Needs Revision" status badge

8. **src/Helper/AbstractReviewHelper.php**
   - Removed "Minor Revision" and "Major Revision" recommendation badges
   - Only "Accept" and "Reject" recommendations remain

9. **src/Helper/EmailTemplateHelper.php**
   - Removed `decision_revision` email template

### 4. Status Labels Updated

**Pending Status:**
- **Old:** "Pending"
- **New:** "📋 Pending Reviewer Assignment"
- **Meaning:** Abstract is waiting for admin to assign reviewers

**Other Statuses:**
- Under Review: 👀 Reviewers are actively reviewing
- Reviewed: ✅ All reviews completed
- Accepted: ✓ Accepted for conference
- Rejected: ✗ Not accepted
- Withdrawn: ↩ Author withdrew submission

### 5. Review Recommendations Simplified

**Old Options:**
- Accept
- Minor Revision
- Major Revision  
- Reject

**New Options:**
- Accept
- Reject

### 6. Admin Workflow

**For Editing Abstracts:**
- Admin can directly edit webform submissions if changes are needed
- No need for author to resubmit or create versions
- Changes are immediate and direct

**For Making Decisions:**
- Review all reviewer feedback
- Make final decision: Accept or Reject
- Decision is final - no revision loop

## Running the Update

Execute this command to remove obsolete tables:

```bash
cd /Users/avt/Projects/Drupal/IIST/iist_conference
drush updb -y
drush cr
```

This will:
1. Drop `avt_conference_abstract_submissions` table
2. Drop `avt_conference_abstract_status_history` table
3. Drop `avt_conference_admin_decisions` table
4. Remove version-related fields from `avt_conference_abstract_reviews`
5. Clear all caches

## Impact on Existing Data

**Data Loss:**
- All version history will be lost
- Status change history will be lost
- Admin decision records will be lost

**Data Preserved:**
- Original webform submissions (unchanged)
- Review assignments (unchanged)
- Review feedback and ratings (unchanged)
- Current status on webform submissions (unchanged)

## Benefits

1. **Simpler Workflow:** No complex version tracking
2. **Cleaner Database:** Fewer tables to maintain
3. **Better Performance:** Less data to query
4. **Easier Admin:** Direct editing instead of revision requests
5. **Clearer Status:** "Pending" clearly means "waiting for reviewer assignment"

## Backward Compatibility

Deprecated methods in `AbstractStatusService` are kept as stubs to prevent errors in existing code that might call them. They will:
- Log warnings
- Return NULL or empty arrays
- Throw exceptions for critical operations

## Future Considerations

If version tracking is needed again in the future:
- Consider using Drupal's built-in revision system for webform submissions
- Or implement a simpler "edit history" log instead of full versioning

## Testing Checklist

After running the update, verify:
- [ ] Abstract list page loads without errors
- [ ] Status tabs show correct counts
- [ ] "Pending" tab shows "Pending Reviewer Assignment"
- [ ] No "Needs Revision" tab visible
- [ ] Reviewer assignment works
- [ ] Review submission works  
- [ ] Review recommendations only show Accept/Reject
- [ ] Admin can view abstract details
- [ ] No version/timeline links visible
- [ ] Status badges display correctly
- [ ] Email notifications work (accept/reject only)

## Support

For questions or issues related to this change, contact the development team.

---

**Date:** December 24, 2025
**Update Hook:** avt_conference_update_9017()
