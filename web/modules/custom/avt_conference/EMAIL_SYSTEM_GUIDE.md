# AVT Conference - Email System Guide

## Overview

The AVT Conference module uses the **AVT Communication** module for all email sending operations. This provides a centralized, reliable email service that works across all IIST projects.

---

## Architecture

### Email Flow
```
avt_conference → avt_conference_send_verification_email()
                → EmailTemplateHelper::sendTemplatedEmail()
                → avt_send_email() [AVT Communication Module]
                → Email API → Gmail/SMTP
```

### Key Components

1. **avt_conference.module**
   - Entry point for email operations
   - `avt_conference_send_verification_email()` - User registration verification
   - Development mode detection

2. **EmailTemplateHelper.php**
   - Template processing and token replacement
   - `sendTemplatedEmail()` - Sends emails using configured templates
   - `getProcessedTemplate()` - Processes templates with tokens

3. **AVT Communication Module**
   - `avt_send_email()` - Global email sending function
   - Handles API communication
   - Manages email formatting and delivery

4. **Email Template Settings Form**
   - `/admin/conference/settings/email-templates`
   - Configure all email templates
   - Set global email settings (from address, reply-to, etc.)

---

## Email Templates

### Available Templates

| Template Type | Purpose | Tokens Available |
|--------------|---------|------------------|
| `email_verification` | User registration email verification | `[user_name]`, `[site_name]`, `[verification_url]`, `[expiry_hours]` |
| `review_invitation` | Invite reviewers to review abstracts | `[reviewer_name]`, `[conference_name]`, `[review_url]`, `[deadline]` |
| `review_reminder` | Remind reviewers about pending reviews | `[reviewer_name]`, `[conference_name]`, `[review_url]`, `[deadline]` |
| `review_completed` | Confirm review submission | `[reviewer_name]`, `[conference_name]`, `[abstract_title]` |
| `decision_accept` | Abstract acceptance notification | `[author_name]`, `[conference_name]`, `[abstract_title]`, `[decision_comments]` |
| `decision_reject` | Abstract rejection notification | `[author_name]`, `[conference_name]`, `[abstract_title]`, `[decision_comments]` |
| `decision_revision` | Abstract revision request | `[author_name]`, `[conference_name]`, `[abstract_title]`, `[revision_comments]` |
| `payment_confirmation` | Payment submission confirmation | `[user_name]`, `[conference_name]`, `[amount]`, `[transaction_id]` |
| `payment_verified` | Payment verification success | `[user_name]`, `[conference_name]`, `[amount]`, `[verification_date]` |
| `payment_rejected` | Payment verification failure | `[user_name]`, `[conference_name]`, `[rejection_reason]` |

### Token System

All templates support token replacement using `[token_name]` syntax:

```php
$tokens = [
  'user_name' => 'John Doe',
  'site_name' => 'IIST Conference Portal',
  'verification_url' => 'https://...',
];

$email_helper->sendTemplatedEmail('email_verification', $email, $tokens, $name);
```

---

## Development Mode

### Purpose
- **Skip email sending** during local development
- **Prevent timeout issues** when testing
- **Log email attempts** without actual delivery
- **Test workflows** without spamming real users

### Configuration

#### Method 1: Constant (Recommended)
Edit `/web/modules/custom/avt_conference/avt_conference.module`:

```php
// Set to TRUE for development, FALSE for production
define('AVT_CONFERENCE_DEVELOPMENT_MODE', TRUE);
```

#### Method 2: Automatic Detection
The system automatically detects local development:
- Domains ending in `.lndo.site` (Lando)
- `localhost` domains
- No configuration needed!

### Checking Mode

```php
if (avt_conference_is_development_mode()) {
  // In development - emails will be skipped
}
```

### Development Mode Behavior

**When ENABLED:**
- ✅ All email operations return `TRUE` (success)
- ✅ Email details logged to watchdog: `admin/reports/dblog`
- ✅ User workflows continue normally
- ❌ No actual emails sent
- ❌ No API calls made

**Log Format:**
```
🔧 DEVELOPMENT MODE: Skipped verification email to user@example.com (would have sent to: John Doe)
🔧 DEVELOPMENT MODE: Skipped review_invitation email to reviewer@example.com (Prof. Smith)
```

### Testing Emails Locally

1. **Set Development Mode:**
   ```php
   define('AVT_CONFERENCE_DEVELOPMENT_MODE', TRUE);
   ```

2. **Test User Registration:**
   - Create new user account
   - Check logs: `/admin/reports/dblog`
   - Search for "avt_conference"

3. **Verify Email Content:**
   - Check `EmailTemplateHelper.php` for defaults
   - Or configure templates at `/admin/conference/settings/email-templates`

4. **Monitor Logs:**
   ```bash
   lando drush watchdog:show --type=avt_conference
   ```

---

## Production Deployment

### Pre-Deployment Checklist

- [ ] Set `AVT_CONFERENCE_DEVELOPMENT_MODE = FALSE`
- [ ] Verify AVT Communication module is enabled
- [ ] Configure email templates at `/admin/conference/settings/email-templates`
- [ ] Set global email settings (from address, reply-to)
- [ ] Test email verification with real account
- [ ] Check email logs for errors
- [ ] Verify email delivery

### Email Settings Configuration

1. **Navigate to Settings:**
   ```
   /admin/conference/settings/email-templates
   ```

2. **Configure Global Settings:**
   - **From Name:** "IIST Conference Portal"
   - **From Email:** "noreply@iist.ac.in"
   - **Reply-To Email:** "conference@iist.ac.in"

3. **Configure Templates:**
   - Customize subject and body for each template type
   - Use tokens for dynamic content
   - Test with real data

4. **Email Verification Settings:**
   - **Expiry Hours:** 24 hours (default)
   - **Block Until Verified:** Yes (recommended)

### Troubleshooting Production

**Emails Not Sending:**
1. Check AVT Communication module status
2. Verify API credentials in `/admin/config/avt-communication/settings`
3. Check Drupal logs: `/admin/reports/dblog`
4. Verify email templates are configured
5. Test with `avt_send_email()` directly

**Emails Going to Spam:**
1. Configure proper "From" email address
2. Set reply-to address
3. Verify SPF/DKIM records
4. Use organization email domain

---

## Email Sending Examples

### Example 1: Verification Email (Automatic)

```php
// Automatically sent when user registers (hook_user_insert)
function avt_conference_user_insert($account) {
  // Block user until verified
  $account->block();
  $account->save();
  
  // Send verification email
  avt_conference_send_verification_email($account);
}
```

### Example 2: Custom Templated Email

```php
$email_helper = \Drupal::service('avt_conference.email_template_helper');

$tokens = [
  'reviewer_name' => 'Dr. Smith',
  'conference_name' => 'ICSS 2025',
  'review_url' => 'https://conference.iist.ac.in/review/123',
  'deadline' => 'January 30, 2025',
];

$result = $email_helper->sendTemplatedEmail(
  'review_invitation',
  'reviewer@example.com',
  $tokens,
  'Dr. Smith'
);

if ($result) {
  \Drupal::messenger()->addMessage('Review invitation sent successfully!');
}
```

### Example 3: Direct Email (No Template)

```php
if (function_exists('avt_send_email')) {
  $result = avt_send_email(
    'user@example.com',
    'Your Subject',
    '<p>HTML email body</p>',
    [
      'name' => 'User Name',
      'from_name' => 'Conference Portal',
      'from_email' => 'noreply@iist.ac.in',
    ]
  );
}
```

---

## Monitoring & Logs

### Check Email Logs

**Via Drupal Admin:**
```
/admin/reports/dblog
Filter by: avt_conference
```

**Via Drush:**
```bash
lando drush watchdog:show --type=avt_conference
lando drush watchdog:tail --extended
```

### Log Types

| Type | Message | Meaning |
|------|---------|---------|
| Info | `Verification email sent to @email` | ✅ Email sent successfully |
| Error | `Failed to send verification email` | ❌ Email sending failed |
| Info | `🔧 DEVELOPMENT MODE: Skipped email` | 🔧 Development mode active |

---

## API Reference

### Functions

#### `avt_conference_is_development_mode()`
Check if development mode is active.

**Returns:** `bool` - TRUE if development, FALSE if production

**Example:**
```php
if (avt_conference_is_development_mode()) {
  \Drupal::messenger()->addWarning('Development mode active - emails disabled');
}
```

#### `avt_conference_send_verification_email($account)`
Send email verification to new user.

**Parameters:**
- `$account` - User entity object

**Returns:** `void`

**Example:**
```php
$account = \Drupal\user\Entity\User::load($uid);
avt_conference_send_verification_email($account);
```

---

## Best Practices

### 1. Always Use Templates
✅ Use `EmailTemplateHelper::sendTemplatedEmail()`  
❌ Don't hardcode email content

### 2. Token Replacement
✅ Use `[token_name]` in templates  
❌ Don't concatenate strings manually

### 3. Error Handling
```php
$result = $email_helper->sendTemplatedEmail(...);

if (!$result) {
  \Drupal::logger('avt_conference')->error('Email failed: @type', [
    '@type' => $template_type
  ]);
}
```

### 4. Development Mode
✅ Enable for local testing  
✅ Check logs to verify email content  
❌ Don't disable in production accidentally

### 5. User Experience
- Always provide feedback after email operations
- Log all email attempts
- Handle failures gracefully
- Provide resend options

---

## Related Documentation

- **AVT Communication Module:** `/web/modules/custom/avt_communication/README.md`
- **Email Template Settings:** `/admin/conference/settings/email-templates`
- **System Logs:** `/admin/reports/dblog`
- **Configuration Export:** `/admin/config/development/configuration`

---

## Support

For email-related issues:
1. Check development mode status
2. Verify AVT Communication module configuration
3. Review Drupal logs for errors
4. Test with direct `avt_send_email()` call
5. Contact system administrator

**Last Updated:** December 10, 2025
