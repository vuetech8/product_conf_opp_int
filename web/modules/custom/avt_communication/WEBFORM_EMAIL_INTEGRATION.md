# Webform Email Integration with AVT Communication

## 🎉 Automatic Email Routing

The AVT Communication module now **automatically intercepts ALL emails** sent through Drupal's mail system, including webform email handlers.

## ✅ What This Means

### Before (Manual Integration)
```php
// Had to write custom code in hook_webform_submission_insert()
function mymodule_webform_submission_insert($submission) {
  $data = $submission->getData();
  avt_send_email($data['email'], 'Subject', 'Body');
}
```

### After (Automatic - Zero Code!)
```
1. Configure webform email handler in UI
2. That's it! ✅
```

## 🚀 How to Use

### Step 1: Configure Webform Email Handler

1. Go to your webform (e.g., "Application For IIST Year Round Internship 2025")
2. Click **Settings** tab
3. Click **Emails/Handlers** sub-tab
4. Click **+ Add email** button (or edit existing email handler)

### Step 2: Configure Email Settings

```yaml
To email: [webform_submission:values:email]
From email: internships@iist.ac.in
From name: IIST Internship Team
Subject: Application Received - [webform_submission:values:full_name]
Message: 
  Dear [webform_submission:values:full_name],
  
  Thank you for applying to the Year Round Internship Program.
  
  Your application has been received and is under review.
  
  Best regards,
  IIST Internship Team
```

### Step 3: Save

Click **Save** button.

**✅ Done!** The email will automatically be sent via AVT Communication Email API.

## 🔍 How It Works

### Technical Flow

```
Webform Submission
    ↓
Webform Email Handler Triggered
    ↓
Drupal Mail System (drupal_mail)
    ↓
hook_mail_alter() [AVT Communication]
    ↓
Intercepts Email
    ↓
Routes to AVT Communication Email API
    ↓
Professional HTML Formatting Applied
    ↓
Sent via Custom Email API
    ↓
Fallback to Drupal Mail (if API fails)
```

### Code Implementation

The magic happens in `avt_communication.module`:

```php
/**
 * Implements hook_mail_alter().
 * 
 * Intercepts ALL Drupal mail sending and routes through AVT Communication.
 */
function avt_communication_mail_alter(&$message) {
  // Check if AVT email is available
  if (!avt_email_available()) {
    return; // Use default mail
  }
  
  // Extract email components
  $to = $message['to'];
  $subject = $message['subject'];
  $body = is_array($message['body']) ? implode("\n", $message['body']) : $message['body'];
  
  // Send via AVT Communication API
  $result = avt_send_email($to, $subject, $body, $options);
  
  if ($result['success']) {
    $message['send'] = FALSE; // Prevent Drupal from sending again
  }
}
```

## 📧 Email Features

### Automatic HTML Formatting

All emails are automatically formatted with professional HTML templates:

**Plain Text Input:**
```
Dear John,

Thank you for applying!

Best regards,
IIST Team
```

**Auto-Formatted Output:**
```html
<!DOCTYPE html>
<html>
<head>
  <style>
    body { font-family: Arial, sans-serif; }
    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
    .header { background: #003366; color: white; padding: 20px; }
    .content { padding: 20px; }
    .footer { background: #f5f5f5; padding: 10px; text-align: center; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>IIST</h1>
    </div>
    <div class="content">
      <p>Dear John,</p>
      <p>Thank you for applying!</p>
      <p>Best regards,<br>IIST Team</p>
    </div>
    <div class="footer">
      <p>© 2025 Indian Institute of Space Science and Technology</p>
    </div>
  </div>
</body>
</html>
```

### Token Replacement

Webform tokens work seamlessly:

- `[webform_submission:values:email]` → Student's email
- `[webform_submission:values:full_name]` → Student's name
- `[webform_submission:serial]` → Submission ID
- `[webform_submission:created]` → Submission date
- `[webform:title]` → Webform title

## 🎯 Use Cases

### 1. Application Confirmation Email

**Configuration:**
- **To:** `[webform_submission:values:email]`
- **Subject:** `Application Received - Reference #[webform_submission:serial]`
- **Message:** Confirmation message with next steps

**Result:** Student receives professionally formatted confirmation email via AVT Communication API

### 2. Faculty Notification Email

**Configuration:**
- **To:** `[webform_submission:values:assigned_faculty:entity:mail]`
- **Subject:** `New Application Assigned - [webform_submission:values:full_name]`
- **Message:** Details about new application

**Result:** Faculty receives notification when student selects them

### 3. Admin Notification Email

**Configuration:**
- **To:** `dean@iist.ac.in, coordinator@iist.ac.in`
- **Subject:** `New Internship Application`
- **Message:** Summary of application details

**Result:** Multiple admins notified of new submission

### 4. Status Update Email

**Configuration:**
- **To:** `[webform_submission:values:email]`
- **Subject:** `Application Status Update - [webform_submission:values:application_status]`
- **Message:** Status change notification

**Result:** Student notified when application status changes

## 🔧 Advanced Configuration

### Custom From Address per Webform

```yaml
From email: summer.internships@iist.ac.in
From name: Summer Internship Program
```

### BCC to Admin

```yaml
BCC: admin@iist.ac.in
```

### Conditional Emails

Use webform conditions to send emails only when certain criteria are met:

1. Edit email handler
2. Go to **Conditions** tab
3. Add condition (e.g., "Status is 'approved'")
4. Save

## 📊 Monitoring & Debugging

### Check If Emails Are Using AVT Communication

```bash
# View logs
lando drush watchdog:show --type=avt_communication

# Look for:
# "Email sent via AVT Communication API (hook_mail_alter) to user@example.com"
```

### Verify Email API Configuration

```bash
# Check status
lando drush php-eval "print_r(avt_communication_status());"

# Should show:
# Array (
#   [email] => 1
#   [sms] => 1
#   [both] => 1
#   [any] => 1
# )
```

### Test Email Sending

1. Go to `/admin/config/system/avt-communication/test`
2. Enter test email address
3. Click "Send Test Email"
4. Check email delivery

## ⚠️ Troubleshooting

### Email Not Sending via AVT API

**Check 1: API Configuration**
- Go to `/admin/config/system/avt-communication`
- Verify Email API URL is set
- Test connection using test interface

**Check 2: Email API Status**
```bash
lando drush php-eval "var_dump(avt_email_available());"
# Should output: bool(true)
```

**Check 3: Check Logs**
```bash
lando drush watchdog:tail --type=avt_communication
```

Look for error messages explaining why API failed.

**Check 4: Fallback Working?**
If API fails, Drupal should use standard mail. Check if emails are still being delivered.

### Emails Going to Spam

1. Verify "From" address is a valid domain email
2. Check SPF/DKIM records for your domain
3. Ensure Email API server has proper email reputation

### HTML Formatting Not Applied

Check if email body contains HTML tags. If you want plain text:
- The system auto-detects HTML vs plain text
- If body contains `<` tags, formatted as HTML
- Otherwise, sent as plain text

## 🎓 Best Practices

### 1. Use Meaningful Subjects
```
✅ Good: "Application Received - Reference #12345"
❌ Bad: "Form Submission"
```

### 2. Include Context in Email Body
```
✅ Good: 
Dear [name],
Your application (#[serial]) for [program] has been received.
Status: [status]
Next steps: ...

❌ Bad:
Thank you for submitting.
```

### 3. Test Before Production
1. Create test webform submission
2. Verify email received
3. Check formatting and content
4. Confirm all tokens replaced correctly

### 4. Monitor Logs Regularly
```bash
# Weekly check
lando drush watchdog:show --type=avt_communication --severity=Error
```

### 5. Configure Fallback Email
Ensure Drupal's default mail system works as fallback:
- Configure SMTP module (recommended)
- OR ensure PHP `mail()` function works

## 🚀 Advanced Integration

### Multiple Email Handlers per Webform

You can have multiple email handlers:
1. **Confirmation to Student** - Immediate
2. **Notification to Faculty** - When assigned
3. **Alert to Admin** - For all submissions
4. **Status Update to Student** - When status changes

Each automatically uses AVT Communication API.

### Combining with Custom Code

```php
/**
 * Send additional custom email after webform submission.
 */
function mymodule_webform_submission_insert($submission) {
  $data = $submission->getData();
  
  // Additional custom logic
  if ($data['application_type'] === 'phd_visiting') {
    // Send to department head
    $dept_email = get_department_head_email($data['department']);
    
    // This will also use AVT Communication automatically!
    \Drupal::service('plugin.manager.mail')->mail(
      'mymodule',
      'dept_notification',
      $dept_email,
      'en',
      ['subject' => 'New PhD Application', 'body' => $body]
    );
  }
}
```

## 📚 Summary

### What You Need to Do:
1. ✅ Configure webform email handlers in UI (no code!)
2. ✅ Emails automatically use AVT Communication API
3. ✅ Monitor logs occasionally

### What Happens Automatically:
- ✅ Email interception via `hook_mail_alter()`
- ✅ Routing to AVT Communication Email API
- ✅ Professional HTML formatting
- ✅ Token replacement
- ✅ Error handling and fallback
- ✅ Logging for monitoring

### Zero Code Required!
Just configure in UI and it works! 🎉
