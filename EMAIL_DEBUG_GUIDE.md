# Email Debug System Guide

## Overview
The email debug system tracks all email notifications sent during form submission and displays comprehensive information on the confirmation page.

## Configuration

### Enable/Disable Debug Display
Edit: `web/modules/custom/avt_internship/avt_internship_confirmation.inc`

```php
// Line 13-15
define('AVT_INTERNSHIP_IS_DEVELOPMENT', TRUE);  // Show debug panel
define('AVT_INTERNSHIP_IS_DEVELOPMENT', FALSE); // Hide debug panel
```

**Important:** Set to `FALSE` before deploying to production!

## What Information is Tracked

### 1. Faculty Notifications
- **When**: Sent when students select faculty members in Additional Details
- **Tracked Info**:
  - Recipient email and name
  - Selected topics (comma-separated)
  - Status: sent / skipped_local / failed

### 2. Reference Approval Requests
- **When**: Sent for each Faculty Reference field marked with "Reference Approval" checkbox
- **Tracked Info**:
  - Recipient email and name
  - Which reference field (Faculty Reference 1, Faculty Reference 2, etc.)
  - Approval link (unique secure token)
  - Status: sent / skipped_local / failed

### 3. Thesis Supervisor Recommendation
- **When**: Sent if HoD/Functionary Authentication field is marked for reference approval
- **Tracked Info**:
  - Recipient email and name
  - Field label
  - Status: sent / skipped_local / failed

## Debug Panel Display

### What You'll See
After form submission, the confirmation page shows:

```
📧 Email Notification Debug Log [DEBUG ENABLED]

👨‍🏫 Faculty Notifications
  ✅ SENT to faculty@example.com (Dr. Faculty Name)
     Topics: AI, Machine Learning, Neural Networks
  
  ⏭️ SKIPPED_LOCAL to faculty2@example.com (Dr. Another Faculty)
     Topics: Quantum Computing

📨 Reference Approval Requests
  ✅ SENT to reference1@example.com (Dr. Reference One)
     Field: Faculty Reference 1
     Link: https://example.com/internship/reference-approval/abc123...
  
  ⏭️ SKIPPED_LOCAL to reference2@example.com (Dr. Reference Two)
     Field: Faculty Reference 2
     Link: https://example.com/internship/reference-approval/xyz789...

📋 Summary Statistics
  Total Emails: 4
  ✅ Sent: 2
  ⏭️ Skipped (Local): 2
  ❌ Failed: 0
```

### Status Indicators
- ✅ **SENT** (Green) - Email sent successfully
- ⏭️ **SKIPPED_LOCAL** (Yellow) - Skipped in local development environment
- ❌ **FAILED** (Red) - Email sending failed

## Local vs Server Behavior

### Local Environment (lndo.site/localhost)
- **Email Sending**: Automatically skipped (prevents timeout issues)
- **Debug Panel**: Shows when `AVT_INTERNSHIP_IS_DEVELOPMENT = TRUE`
- **Status**: All emails show "SKIPPED_LOCAL"

### Server Environment
- **Email Sending**: Actually sends emails
- **Debug Panel**: Shows when `AVT_INTERNSHIP_IS_DEVELOPMENT = TRUE`
- **Status**: Shows actual "SENT" or "FAILED" status
- **Production**: Set `AVT_INTERNSHIP_IS_DEVELOPMENT = FALSE` to hide debug

## How It Works

### 1. Form Submission
When a form is submitted, `avt_internship_webform_submission_insert()` hook:
- Calls all email sending functions
- Collects return status from each function
- Stores complete log in tempstore (session storage)

### 2. Email Functions Return Status
Each email function returns structured data:
```php
[
  'email' => 'recipient@example.com',
  'name' => 'Recipient Name',
  'type' => 'Faculty Notification',
  'status' => 'sent' / 'skipped_local' / 'failed',
  'topics' => 'AI, ML' // (faculty only)
  'field' => 'Faculty Reference 1' // (references only)
]
```

### 3. Confirmation Page
`avt_internship_webform_confirmation_alter()` hook:
- Checks if debug is enabled
- Retrieves email log from tempstore
- Renders HTML debug panel
- Cleans up tempstore data

## Troubleshooting

### Debug Panel Not Showing
1. Check `AVT_INTERNSHIP_IS_DEVELOPMENT` is `TRUE`
2. Clear cache: `lando drush cr`
3. Verify you're on the confirmation page after submission

### No Email Data in Panel
1. Check if form has reference approval fields configured
2. Verify faculty selection fields are filled
3. Check if emails are actually being called in submission hook

### Testing Email Sending
1. **Local**: All emails show "SKIPPED_LOCAL" - this is expected
2. **Server (Debug Mode)**: Should show "SENT" or "FAILED"
3. **Server (Production)**: Set `AVT_INTERNSHIP_IS_DEVELOPMENT = FALSE` to hide panel

## Deployment Checklist

### Before Deploying to Production
- [ ] Set `AVT_INTERNSHIP_IS_DEVELOPMENT = FALSE`
- [ ] Test form submission locally
- [ ] Commit and push changes
- [ ] Pull on server: `git pull origin master`
- [ ] Clear cache on server: `drush cr`
- [ ] Test one submission with debug enabled (set `TRUE` temporarily)
- [ ] Verify emails are actually sent (check email inbox)
- [ ] Set back to `FALSE` for production
- [ ] Clear cache again

### Testing on Server with Debug Enabled
```bash
# SSH to server
ssh user@server

# Navigate to project
cd /path/to/iist_internship

# Pull latest code
git pull origin master

# Enable debug temporarily
nano web/modules/custom/avt_internship/avt_internship_confirmation.inc
# Change line 13: define('AVT_INTERNSHIP_IS_DEVELOPMENT', TRUE);

# Clear cache
drush cr

# Submit test form and check confirmation page

# Disable debug for production
nano web/modules/custom/avt_internship/avt_internship_confirmation.inc
# Change line 13: define('AVT_INTERNSHIP_IS_DEVELOPMENT', FALSE);

# Clear cache
drush cr
```

## Files Modified
- `web/modules/custom/avt_internship/avt_internship.module` - Email tracking logic
- `web/modules/custom/avt_internship/avt_internship_confirmation.inc` - Debug display

## Quick Toggle
**Show Debug:**
```php
define('AVT_INTERNSHIP_IS_DEVELOPMENT', TRUE);
```

**Hide Debug (Production):**
```php
define('AVT_INTERNSHIP_IS_DEVELOPMENT', FALSE);
```

Then run: `lando drush cr` or `drush cr`
