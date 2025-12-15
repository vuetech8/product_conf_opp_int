# Live Server Setup Guide - Abstract Revision Workflow

## After Pushing Code to Live Server

### Step 1: Clear Cache
```bash
drush cr
```

### Step 2: Add Webform Handler (IMPORTANT!)

The abstract revision workflow requires a webform handler to be configured on each abstract submission form. This **MUST be done via the admin panel** on the live server.

#### How to Add the Handler:

1. **Go to Webform Settings**
   - Navigate to: `/admin/structure/webform`
   - Find your abstract submission form (e.g., "Abstract Submission Form02")
   - Click **"Build"**

2. **Add Handler**
   - Click on the **"Settings"** tab at the top
   - Click on **"Emails / Handlers"** sub-tab
   - Click **"+ Add handler"** button

3. **Select Handler Type**
   - From the dropdown, select: **"Conference Submission Handler"**
   - Click **"Add handler"**

4. **Configure Handler** (usually defaults are fine)
   - Handler ID: `conference_submission_handler` (auto-generated)
   - Label: `Conference Submission Handler`
   - Status: **Enabled** (checkbox checked)
   - Click **"Save handler"**

5. **Verify Handler is Active**
   - You should see "Conference Submission Handler" listed under handlers
   - Status should show "Enabled"

### Step 3: Configure Conference ID (Third Party Settings)

Each abstract webform needs to be linked to its conference:

1. **Still on Webform Settings Page**
   - Click **"Settings"** tab
   - Scroll to **"Third party settings"** section
   - Look for **"AVT Conference"** section

2. **Set Conference ID**
   - Conference ID: Enter the node ID of your conference (e.g., `494`)
   - Click **"Save"**

### Step 4: Test the Workflow

1. **Submit a Test Abstract** (as participant)
   - Register for conference
   - Submit abstract via `/conference/{nid}/abstract`
   - Check it appears in admin dashboard

2. **Make a Revision Decision** (as admin)
   - Go to: `/conference-admin/conference/{nid}/abstracts`
   - Click **"Decide"** on the test abstract
   - Select **"Minor Revision Required"**
   - Add revision instructions: "Please expand the methodology section with more details"
   - Add admin comments: "Good work, but needs more detail"
   - Check "Send email notification"
   - Submit

3. **Test Edit & Resubmit** (as participant)
   - Go to: `/participant/conference/{nid}`
   - You should see **"Revision Required"** status
   - Click **"Edit & Resubmit"** button
   - Form should be **prepopulated** with original data
   - **Right sidebar** should show admin feedback and revision instructions
   - Make changes and submit
   - Should create **Version 2**

4. **Verify Version Tracking**
   - Go back to admin dashboard
   - Click **"View Versions"** on the abstract
   - Should show both Version 1 and Version 2
   - Version 2 should have status "Pending" for re-review

## What This Handler Does

The **Conference Submission Handler** automatically:

✅ Creates abstract tracking record in `avt_conference_abstract_submissions` table  
✅ Assigns version numbers (1, 2, 3, etc.)  
✅ Links revisions to original submission via `original_submission_id`  
✅ Sets status to "pending" for initial/revised submissions  
✅ Preserves all previous versions (`is_latest_version` flag)  
✅ Enables version history and timeline tracking  
✅ Triggers email notifications (if configured)  

## Troubleshooting

### Abstract Not Appearing in Admin Dashboard
- Check webform handler is **enabled**
- Check conference ID is set in third party settings
- Check database table: `SELECT * FROM avt_conference_abstract_submissions ORDER BY id DESC LIMIT 5;`

### Edit & Resubmit Button Not Showing
- Status must be `revision_required` or `major_revision_required`
- User must be the original author
- Check with: `SELECT id, status, author_uid FROM avt_conference_abstract_submissions WHERE id = ?;`

### Form Not Prepopulating
- Check `original_submission_id` is being passed in form data
- Check webform submission exists: `SELECT * FROM webform_submission WHERE sid = ?;`

### New Version Not Created
- Handler must be enabled on webform
- Check watchdog logs: `/admin/reports/dblog`
- Look for errors from 'avt_conference' module

## Quick Reference Commands

```bash
# Clear all caches
drush cr

# Export config (after making webform changes via UI)
drush config:export

# Check handler exists programmatically
drush eval "print_r(\Drupal::entityTypeManager()->getStorage('webform')->load('abstract_submission_form02')->getHandlers()->getInstanceIds());"

# Check recent abstract submissions
drush sqlq "SELECT id, webform_submission_id, version_number, status, abstract_title FROM avt_conference_abstract_submissions ORDER BY id DESC LIMIT 10;"

# Check status history
drush sqlq "SELECT * FROM avt_conference_abstract_status_history ORDER BY changed_at DESC LIMIT 20;"
```

## Files Modified in This Update

### Core Functionality:
- `ConferenceRegistrationController.php` - Edit mode detection and form prepopulation
- `AbstractStatusService.php` - Added `getLatestByAuthorAndConference()` method
- `ConferenceSubmissionHandler.php` - Version tracking on resubmit
- `ParticipantDashboardController.php` - Simplified dashboard feedback

### UI/UX:
- `AdminDecisionForm.php` - Admin decision form with proper submit button
- `EmailTemplateHelper.php` - Decision email templates
- `dashboard-styles.css` - Enhanced styling

### Services:
- `avt_conference.services.yml` - Email helper dependency for decision service

## Important Notes

⚠️ **DO NOT** manually edit config/sync files on live server  
⚠️ **DO** use admin UI to configure webform handlers  
⚠️ **DO** export config after making changes via UI: `drush config:export`  
⚠️ **DO** test the complete workflow after setup  

## Support

If you encounter issues:
1. Check watchdog logs: `/admin/reports/dblog`
2. Check database tables for data
3. Verify handler is enabled on webform
4. Test with a fresh abstract submission

---
**Last Updated:** December 15, 2025  
**Version:** 1.0 - Abstract Revision Workflow Complete
