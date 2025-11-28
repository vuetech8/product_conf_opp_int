# Reference Approval System - Complete Guide

## Overview

The Reference Approval Email System provides centralized control over all reference-related communications in the AVT Internship module. Dean/SA users can configure email templates, link expiry settings, and reminder preferences from a single administrative interface.

## Configuration Access

- **URL**: `/dean/reference-settings`
- **Navigation**: Dean Dashboard → Settings Overview → References Card → Configure Button
- **Required Role**: Dean SA
- **Module**: AVT Internship (avt_internship)

## Key Features

1. **Token-Based Email Templates**: Use dynamic placeholders that automatically replace with actual data
2. **Configurable Link Expiry**: Set how many days approval links remain valid (default: 14 days)
3. **Automated Reminders**: Optional automatic reminders sent via cron before expiry
4. **Manual Resend**: Faculty can resend approval requests from their dashboard
5. **Approval Tracking**: Real-time badge showing progress (e.g., "📊 1/2 approved")
6. **Review Blocking**: Faculty review disabled until ALL references approved

## Configuration Sections

### 1. Email Settings

Configure the primary reference approval email templates sent when students submit applications.

**Fields:**
- **Email Subject Template**: Subject line for initial reference approval emails
  - Example: `Reference Approval Request - [applicant_name]`
- **Email Body Template**: Main content of approval request emails
  - Supports multiple paragraphs and line breaks
  - Example:
    ```
    Dear [referee_name],
    
    [applicant_name] has applied for an internship at [site_name] and has provided your name as a reference.
    
    Please review their application and provide your approval by clicking the link below:
    [approval_link]
    
    This link will expire in [expiry_days] days.
    
    Thank you for your time.
    
    Best regards,
    [site_name] Internship Team
    ```
- **From Name**: Display name that appears as sender (defaults to site name if empty)
  - Example: `IIST Internship Team`
- **From Email Address**: Reply-to email address (defaults to site email if empty)
  - Example: `internships@iist.ac.in`
  - **Important**: Must be a valid, monitored email address

### 2. Link Expiry Settings

Control how long reference approval links remain valid.

**Fields:**
- **Link Expiry Days**: Number of days before approval link expires
  - Default: 14 days
  - Recommended: 14-21 days
  - Range: 1-90 days
- **Expiry Warning Days**: When to start showing expiry warnings
  - Default: 3 days before expiry
  - Used for visual indicators on approval forms

**How It Works:**
1. When email sent: `expiry_date = current_date + link_expiry_days`
2. System generates unique 32-character cryptographic token
3. Token stored in database with expiry timestamp
4. When link clicked: system validates token exists, email matches, and current time < expiry timestamp
5. If expired: shows error message with option to contact faculty
6. If valid: displays approval form

**Security Features:**
- Tokens are cryptographically random (not predictable)
- Each token is unique and single-use
- Tokens tied to specific email addresses
- Expired tokens cannot be used even if URL is saved
- No user authentication required (referee doesn't need Drupal account)

### 3. Reminder Email Settings

Configure reminder emails for pending reference approvals.

**Fields:**
- **Enable Auto-Reminders**: Checkbox to enable/disable automatic reminders via cron
  - Note: Requires cron to be properly configured
- **Reminder Days Before Expiry**: When to send automatic reminder
  - Default: 3 days
  - Example: If expiry is 14 days, reminder sent on day 11
- **Reminder Email Subject**: Subject line for reminder emails
  - Example: `Reminder: Reference Approval Expiring Soon - [applicant_name]`
- **Reminder Email Body**: Content for reminder notifications
  - Example:
    ```
    Dear [referee_name],
    
    This is a reminder that you have a pending reference approval request for [applicant_name].
    
    Your approval link will expire on [expiry_date] ([days_remaining] days remaining).
    
    Please click the link below to complete your review:
    [approval_link]
    
    If you need assistance, please contact us.
    
    Thank you,
    [site_name] Team
    ```

**Reminder Types:**

#### A. Manual Reminders (Always Available)
Faculty can click "Resend" button on dashboard to send immediate reminder.

**Process:**
1. Faculty views application with pending references
2. Clicks "Resend" button next to referee name
3. System loads reminder templates from config
4. Generates NEW token with fresh expiry date
5. Updates database record
6. Replaces all tokens including `[expiry_date]` and `[days_remaining]`
7. Sends reminder email
8. Shows success message with new expiry date

#### B. Automatic Reminders (Optional - Requires Cron)
System automatically sends reminders via daily cron job.

**Process:**
1. Cron runs daily (configured via `drush cron` or system crontab)
2. Checks if auto-reminders enabled in config
3. Queries database for pending approvals
4. For each pending approval:
   - Calculate days remaining until expiry
   - Check if matches `reminder_days_before_expiry` threshold
   - Check if reminder not already sent
5. If conditions met, send reminder using existing token (no regeneration)
6. Update database with `reminder_sent` timestamp
7. Log activity for monitoring

## Available Tokens

Tokens are dynamic placeholders that get replaced with actual values when emails are sent.

| Token | Description | Example Output |
|-------|-------------|----------------|
| `[applicant_name]` | Student/applicant full name | John Smith |
| `[applicant_email]` | Applicant email address | john.smith@university.edu |
| `[referee_name]` | Reference person name | Dr. Jane Doe |
| `[referee_email]` | Reference person email | jane.doe@institute.edu |
| `[referee_designation]` | Reference person title/position | Professor |
| `[approval_link]` | Unique tokenized approval URL | https://iist.ac.in/reference-approval/access/abc123... |
| `[expiry_days]` | Number of days until link expires | 14 |
| `[expiry_date]` | Formatted expiry date (for reminders) | 15 December 2025 |
| `[days_remaining]` | Days left before expiry (for reminders) | 3 |
| `[webform_title]` | Name of application form | Summer Internship 2025-26 |
| `[site_name]` | Institution name | Indian Institute of Space Science and Technology |
| `[site_url]` | Website URL | https://iist.ac.in |

**Token Usage Tips:**
- **Case Sensitive**: Must match exactly - `[applicant_name]` not `[Applicant_Name]`
- **Square Brackets**: Always use `[]`, not `{}` or `()`
- **No Spaces**: Don't add spaces inside brackets - `[ applicant_name ]` won't work
- **Multiple Uses**: You can use the same token multiple times in a template
- **HTML Safe**: Tokens are automatically escaped for HTML safety

## Complete Workflow

### Step 1: Application Submission
**Student Action**: Submits internship application with 2-3 reference contacts

**System Actions:**
- Saves webform submission to database
- Triggers: `avt_internship_send_reference_approval_emails($submission)`
- Loads config: `\Drupal::config('avt_internship.reference_settings')`
- Gets email templates, expiry days, from name/email
- Loops through each reference field

**For Each Reference:**
- Extract name, email, designation, contact
- Generate token: `bin2hex(random_bytes(16))` (32-character hex string)
- Calculate expiry: `time() + ($expiry_days * 86400)`
- Create database record in `avt_internship_reference_approvals`
- Build approval URL: `/reference-approval/access/{token}`
- Replace all tokens in templates
- Send email via Drupal mail system

### Step 2: Faculty Dashboard Display
**Faculty Views**: `/faculty/internship-dashboard`

**Badge Display Logic:**
```php
// Count expected references in webform
$expected_count = countReferenceApprovalFields($webform_id);
// Returns: 2 (for details_of_two_faculty field)

// Query database for approval statistics
$approval_stats = getApprovalStatistics($submission_id, $webform_id);
// Returns: ['approved' => 1, 'pending' => 1, 'rejected' => 0, 'total' => 2]

// Generate badge
$badge = "📊 {$approval_stats['approved']}/{$approval_stats['total']}";
// Result: "📊 1/2"
```

**Review Button Logic:**
```php
// Check if all references approved
$can_review = ($approval_stats['approved'] >= $expected_count)
           && ($approval_stats['approved'] >= $approval_stats['total']);

if ($can_review) {
  // Show "📝 Review" button (enabled, green)
} else {
  // Show "👁️ View" button (disabled, gray)
  // Display: "⏳ Waiting for pending reference approvals"
}
```

### Step 3: Reference Approval/Rejection
**Referee Action**: Clicks approval link in email

**Validation Process:**
1. Extract token from URL parameter
2. Query database for matching token
3. Validate conditions:
   - Token exists in database
   - Email matches approver_email
   - Current time < expires_at timestamp
   - Status is still 'pending'
4. If all valid: Show approval form with Approve/Reject buttons
5. If expired: Show error with contact information

**On Submission:**
```sql
UPDATE avt_internship_reference_approvals
SET status = 'approved',  -- or 'rejected'
    comments = $form_comments,
    updated = time()
WHERE id = $approval_id;
```

**Confirmation:**
- Show success message to referee
- Send confirmation email
- Update faculty dashboard badge in real-time

### Step 4: Manual Resend (If Needed)
**Faculty Action**: Clicks "Resend" button for pending reference

**System Processing:**
```php
// Load reminder templates
$config = \Drupal::config('avt_internship.reference_settings');
$reminder_subject = $config->get('reminder_email_subject');
$reminder_body = $config->get('reminder_email_body');
$expiry_days = $config->get('reference_link_expiry_days') ?: 14;

// Generate fresh token and expiry
$new_token = bin2hex(random_bytes(16));
$new_expiration = time() + ($expiry_days * 86400);

// Update database
UPDATE avt_internship_reference_approvals
SET token = $new_token,
    expires_at = $new_expiration,
    updated = time()
WHERE id = $approval_id;

// Calculate additional tokens
$expiry_date = date('j F Y', $new_expiration);
$days_remaining = ceil(($new_expiration - time()) / 86400);

// Replace all tokens and send
$subject = str_replace($tokens, $values, $reminder_subject);
$body = str_replace($tokens, $values, $reminder_body);
$mailManager->mail('avt_internship', 'reference_approval_resend', ...);
```

### Step 5: All References Approved - Review Unlocked
**Condition:**
```php
$can_review = ($approval_stats['approved'] >= $expected_count)
           && ($approval_stats['approved'] >= $approval_stats['total']);
// Result: (2 >= 2) && (2 >= 2) = TRUE
```

**Faculty Dashboard Changes:**
- Badge shows: "📊 2/2" (all approved)
- "📝 Review" button becomes enabled (green background)
- Faculty can access FacultyReviewForm
- Application progresses to next stage

## Technical Architecture

### File Structure
```
web/modules/custom/avt_internship/
├── src/
│   ├── Form/
│   │   └── ReferenceSettingsForm.php          # Configuration form
│   ├── Controller/
│   │   ├── ReferenceApprovalController.php    # Access & resend logic
│   │   ├── FacultyDashboardController.php     # Dashboard with badges
│   │   └── DeanDashboardController.php        # Settings overview
│   └── Service/
│       └── ReferenceApprovalService.php       # Statistics & badge logic
├── avt_internship.module                      # Hooks & helper functions
├── avt_internship.routing.yml                 # Route definitions
└── config/
    └── schema/
        └── avt_internship.schema.yml          # Config schema
```

### Database Schema
```sql
CREATE TABLE avt_internship_reference_approvals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,              -- Links to webform_submission
  webform_id VARCHAR(255) NOT NULL,        -- Which webform
  approver_email VARCHAR(255) NOT NULL,    -- Referee email
  approver_name VARCHAR(255),              -- Referee name
  approver_designation VARCHAR(255),       -- Referee title
  token VARCHAR(32) NOT NULL UNIQUE,       -- Cryptographic token
  expires_at INT NOT NULL,                 -- Unix timestamp
  status VARCHAR(20) DEFAULT 'pending',    -- pending/approved/rejected/expired
  comments TEXT,                           -- Referee feedback
  reminder_sent INT,                       -- Unix timestamp or NULL
  created INT NOT NULL,                    -- Creation timestamp
  updated INT NOT NULL,                    -- Last update timestamp
  
  INDEX idx_submission (submission_id),
  INDEX idx_token (token),
  INDEX idx_status_expiry (status, expires_at)
);
```

### Configuration Storage
```yaml
# config/sync/avt_internship.reference_settings.yml

reference_email_subject: 'Reference Approval Request - [applicant_name]'
reference_email_body: |
  Dear [referee_name],
  
  [applicant_name] has applied for an internship at [site_name]...
  [approval_link]
  
  Expires in [expiry_days] days.
reference_email_from_name: 'IIST Internship Team'
reference_email_from_address: 'internships@iist.ac.in'
reference_link_expiry_days: 14
reference_link_expiry_warning_days: 3
enable_auto_reminders: true
reminder_days_before_expiry: 3
reminder_email_subject: 'Reminder: Reference Approval - [applicant_name]'
reminder_email_body: |
  This is a reminder...
  Expires: [expiry_date] ([days_remaining] days remaining)
```

### Key Functions

**In avt_internship.module:**
- `avt_internship_send_reference_approval_emails()` - Initial email dispatch with token replacement
- `avt_internship_create_approval_record()` - Create database record with unique token
- `avt_internship_mail()` - Drupal mail hook for email formatting
- `avt_internship_cron()` - Automatic reminder processing (if enabled)

**In ReferenceApprovalService.php:**
- `getApprovalStatistics($sid, $wid)` - Returns approved/pending/rejected counts
- `countReferenceApprovalFields($wid)` - Counts expected references in webform
- `getApprovalSummaryBadge($sid, $wid)` - Returns HTML badge: "📊 1/2"

**In ReferenceApprovalController.php:**
- `access($token)` - Validate token and show approval form
- `resendEmail($approval_id)` - Resend functionality with new token generation

## Best Practices

### Email Template Writing
- Use clear, professional language
- Include `[approval_link]` token prominently on its own line
- Always mention `[expiry_days]` to set expectations
- Provide contact information for questions
- Include `[site_name]` for legitimacy
- Use line breaks (not `<br>` tags - system applies `nl2br()` automatically)

### Timing Configuration
- **Expiry Days**: 14-21 days optimal for most scenarios
  - Too short (<7 days): Causes stress and complaints
  - Too long (>30 days): Reduces urgency, lower response rates
- **Reminder Timing**: 3-5 days before expiry is best
  - Earlier: Often ignored
  - Later: May be too late
- **Weekend Consideration**: Reminders sent Friday-Sunday may be ignored
- **Academic Calendar**: Extend expiry during holiday periods

### Security Considerations
- Token strength: Default 32-character tokens are cryptographically secure
- Email verification: System checks token AND email match
- Single use: Approved/rejected tokens can't be reused
- No authentication needed: Referees don't need Drupal accounts
- HTTPS required: Ensure site uses SSL for token transmission
- Rate limiting: Consider implementing to prevent abuse

### Testing Protocol
1. **Save Templates**: Configure all settings in `/dean/reference-settings`
2. **Clear Cache**: Run `drush cr`
3. **Test Submission**: Submit application with your email as referee
4. **Check Email**: Verify all tokens replaced correctly
5. **Click Link**: Test approval form loads properly
6. **Submit Approval**: Check database updates correctly
7. **Check Dashboard**: Verify badge updates from "📊 0/1" to "📊 1/1"
8. **Test Resend**: Click resend, verify new token generated
9. **Test Expiry**: Manually set old expires_at in database, verify error shown
10. **Test All References**: Submit with 2+ references, verify all work

## Troubleshooting

### Problem: Tokens showing as literal text
**Symptoms**: Email contains "[applicant_name]" instead of actual name

**Causes:**
- Token spelling mismatch (case-sensitive)
- Extra spaces: "[ applicant_name ]"
- Wrong brackets: "{applicant_name}" or "(applicant_name)"
- Submission data missing for that field

**Solutions:**
1. Copy token exactly from help text (don't type manually)
2. Check token list - only use supported tokens
3. Inspect submission data: `drush webform:export WEBFORM_ID`
4. Add debugging in code to log token values

### Problem: Emails not sending
**Symptoms**: No emails received, no errors shown

**Diagnosis:**
1. Check Drupal logs: `/admin/reports/dblog` - filter by "mail"
2. Check PHP error logs
3. Test mail system: `drush php-eval "mail('test@example.com', 'Test', 'Body');"`
4. Check SMTP settings: `/admin/config/system/smtp`
5. Verify from_email is valid

**Common Fixes:**
- Enable SMTP module instead of PHP mail()
- Configure SPF/DKIM records for from_email domain
- Check firewall allowing outbound port 25/587
- Verify mail server authentication credentials

### Problem: Links expired immediately
**Symptoms**: Referee clicks link seconds after receiving, sees "expired" error

**Causes:**
- Server time incorrect (timezone mismatch)
- Expiry calculation bug
- Database storing wrong timestamp format

**Solutions:**
1. Check server time: `date` and `php -r "echo date('Y-m-d H:i:s');"`
2. Check timezone: `/admin/config/regional/settings`
3. Inspect database: `SELECT id, expires_at, FROM_UNIXTIME(expires_at) FROM avt_internship_reference_approvals;`
4. Verify calculation: `expiry_days * 24 * 60 * 60` should give seconds
5. Check config: `drush config:get avt_internship.reference_settings reference_link_expiry_days`

### Problem: Faculty can't see Review button
**Symptoms**: All references approved but still shows "View" button

**Debug:**
Add logging before button render:
```php
$debug = [
  'approval_stats' => $approval_stats,
  'expected_count' => $expected_count,
  'can_review' => $can_review,
];
\Drupal::logger('avt_internship')->notice('Debug: @debug', [
  '@debug' => print_r($debug, TRUE)
]);
```

**Common Issues:**
- Database not updated after approval (cache issue)
- Webform has 3 reference fields but system counting as 2
- Status is "approved" but query excludes it
- Cache not cleared after approval

**Fixes:**
- Clear cache: `drush cr`
- Check `ReferenceApprovalService::countReferenceApprovalFields()` logic
- Verify database: `SELECT status, COUNT(*) FROM avt_internship_reference_approvals WHERE submission_id=X GROUP BY status;`
- Force refresh: Add cache context to dashboard render array

### Problem: Resend not generating new token
**Symptoms**: Resend clicked but old token still in database

**Check:**
```sql
-- Before and after resend
SELECT id, token, expires_at, updated 
FROM avt_internship_reference_approvals 
WHERE id = X;
-- Token and expires_at should change
```

**Possible Causes:**
- Database UPDATE query failing silently
- Approval ID not passed correctly
- Database permissions issue
- Transaction rollback

**Solutions:**
- Add error checking after UPDATE
- Check database logs for errors
- Verify approval_id in URL matches database ID
- Test manual UPDATE in database

### Problem: Automatic reminders not sending
**Symptoms**: Auto-reminders enabled but no emails sent

**Check Cron:**
```bash
# Check last cron run
drush core:cron
drush state:get system.cron_last

# Check if cron scheduled
crontab -l | grep drush

# Manually trigger
drush cron
# Then check: /admin/reports/dblog
```

**Diagnosis:**
- Cron not running (check `/admin/config/system/cron`)
- enable_auto_reminders set to FALSE
- reminder_sent timestamp already set (prevents duplicates)
- No approvals match reminder_days_before_expiry threshold

**Solutions:**
- Enable cron: Add to system crontab or use Drupal's built-in
- Check config: `drush config:get avt_internship.reference_settings enable_auto_reminders`
- Reset for testing: `UPDATE avt_internship_reference_approvals SET reminder_sent = NULL WHERE status='pending';`
- Add logging to `avt_internship_cron()` function

## Monitoring & Reporting

### Database Queries

**Overall Statistics:**
```sql
SELECT 
  status,
  COUNT(*) as count,
  COUNT(*) * 100.0 / (SELECT COUNT(*) FROM avt_internship_reference_approvals) as percentage
FROM avt_internship_reference_approvals
GROUP BY status;
```

**Pending Approvals Approaching Expiry:**
```sql
SELECT 
  ara.id,
  ara.approver_email,
  ara.approver_name,
  ws.sid,
  FROM_UNIXTIME(ara.expires_at) as expires,
  CEIL((ara.expires_at - UNIX_TIMESTAMP()) / 86400) as days_remaining
FROM avt_internship_reference_approvals ara
JOIN webform_submission ws ON ara.submission_id = ws.sid
WHERE ara.status = 'pending'
  AND ara.expires_at > UNIX_TIMESTAMP()
ORDER BY days_remaining ASC;
```

**Expired But Not Processed:**
```sql
SELECT COUNT(*) as expired_pending
FROM avt_internship_reference_approvals
WHERE status = 'pending'
  AND expires_at < UNIX_TIMESTAMP();
```

**Approval Rate by Webform:**
```sql
SELECT 
  webform_id,
  COUNT(*) as total,
  SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved,
  SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) * 100.0 / COUNT(*) as approval_rate
FROM avt_internship_reference_approvals
GROUP BY webform_id;
```

**Average Response Time:**
```sql
SELECT 
  AVG(updated - created) / 86400 as avg_days_to_respond
FROM avt_internship_reference_approvals
WHERE status IN ('approved', 'rejected');
```

**Reminders Effectiveness:**
```sql
SELECT 
  COUNT(*) as total_reminders_sent,
  COUNT(CASE WHEN status='approved' THEN 1 END) as approved_after_reminder,
  COUNT(CASE WHEN status='approved' THEN 1 END) * 100.0 / COUNT(*) as conversion_rate
FROM avt_internship_reference_approvals
WHERE reminder_sent IS NOT NULL;
```

### Creating Admin Report View

1. Navigate to: `/admin/structure/views/add`
2. View name: "Reference Approval Report"
3. Show: Custom (query avt_internship_reference_approvals table)
4. Add fields: ID, Submission ID, Approver Email, Status, Expires At, Created, Updated
5. Add filters: Status (exposed), Webform ID (exposed), Expiry range
6. Add relationships: Link to webform_submission for applicant details
7. Format: Table with sortable columns
8. Access: Role = Administrator, Dean SA
9. Page path: `/admin/reports/reference-approvals`

## Configuration Management

### Exporting Settings
```bash
# Export single configuration
drush config:export --name=avt_internship.reference_settings

# File: config/sync/avt_internship.reference_settings.yml

# Export all configuration
drush config:export

# Create backup before changes
cp config/sync/avt_internship.reference_settings.yml \
   config/sync/avt_internship.reference_settings.yml.backup
```

### Importing Settings
```bash
# Copy from staging to production
scp staging:/path/to/config/sync/avt_internship.reference_settings.yml \
    production:/path/to/config/sync/

# Import single configuration
drush config:import --partial avt_internship.reference_settings

# Or import all configuration
drush config:import

# Clear cache
drush cr
```

### Version Control
```bash
# After making changes in /dean/reference-settings
drush config:export

# Check what changed
git diff config/sync/avt_internship.reference_settings.yml

# Commit
git add config/sync/avt_internship.reference_settings.yml
git commit -m "Update reference email templates - add urgency language"

# Deploy to production
git push origin main
# On production:
git pull origin main
drush config:import
drush cr
```

## Pre-Production Checklist

Before enabling reference system in production, complete this checklist:

- [ ] Email templates configured with all necessary tokens
- [ ] From name and email set to monitored addresses
- [ ] Link expiry days set appropriately (14+ recommended)
- [ ] SMTP configured and tested
- [ ] Test emails sent and verified (all tokens replaced)
- [ ] Test approval flow completed (submit → email → approve → badge update)
- [ ] Test resend functionality (new token generated)
- [ ] Test expired link handling (shows error message)
- [ ] Test multiple references (2+ referees per application)
- [ ] Test review button blocking (disabled until all approved)
- [ ] Cron configured if using auto-reminders
- [ ] Reminder templates configured (if enabled)
- [ ] SSL/HTTPS enabled for secure token transmission
- [ ] Database backups scheduled
- [ ] Configuration exported to version control
- [ ] Admin monitoring view created
- [ ] Error logging reviewed (no warnings in dblog)
- [ ] User guide shared with faculty and Dean/SA
- [ ] Support contact information added to emails
- [ ] Load testing completed

## Support

For additional assistance or questions about the Reference Approval System:

- Check Drupal logs: `/admin/reports/dblog`
- Review configuration: `/dean/reference-settings`
- Test mail system: `drush php-eval "mail('test@example.com', 'Subject', 'Body');"`
- Clear cache: `drush cr`
- Export config for backup: `drush config:export`

---

**Document Version**: 1.0  
**Last Updated**: 27 November 2025  
**Module Version**: AVT Internship 1.0  
**Drupal Version**: 9.x / 10.x
