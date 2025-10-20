# IIST Global Email Helper - Developer Guide

## Overview

The IIST Global Email Helper provides a unified, easy-to-use interface for sending emails throughout the Drupal site using the external IIST email API. This system automatically handles API communication, fallback to Drupal mail, rate limiting, and professional formatting.

## Quick Start

### Basic Usage

```php
// Send a simple email
use Drupal\avt_custom_webform\Helper\IistEmailHelper;

$result = IistEmailHelper::sendEmail(
  'recipient@example.com',
  'Welcome to IIST',
  'Your account has been created successfully.'
);

if ($result) {
  \Drupal::messenger()->addStatus('Email sent successfully!');
}
```

### Using Convenience Functions

```php
// Even simpler - use global function
$success = iist_send_email(
  'student@example.com', 
  'Admission Update', 
  'Your application status has been updated.'
);
```

## Core Features

### 1. **Simple Email Sending**

```php
// Basic email
IistEmailHelper::sendEmail($to, $subject, $body);

// With additional options
IistEmailHelper::sendEmail($to, $subject, $body, [
  'to_name' => 'John Doe',
  'from' => 'admissions@iist.ac.in',
  'from_name' => 'IIST Admissions Office',
  'bcc_id' => 'archive@iist.ac.in',
  'bcc_name' => 'Email Archive'
]);
```

### 2. **Template-Based Emails**

```php
// Send using Twig templates
IistEmailHelper::sendTemplateEmail(
  'admission-notification',  // Template name
  [                         // Template variables
    'student_name' => 'Jane Smith',
    'program' => 'Aerospace Engineering',
    'admission_date' => '2024-08-15'
  ],
  'student@example.com',    // Recipient
  'Admission Confirmation'  // Subject
);
```

### 3. **Bulk Email Sending**

```php
// Send to multiple recipients with rate limiting
$recipients = [
  ['email' => 'student1@example.com', 'name' => 'Student One'],
  ['email' => 'student2@example.com', 'name' => 'Student Two'],
  ['email' => 'student3@example.com', 'name' => 'Student Three'],
];

$results = IistEmailHelper::sendBulkEmail(
  $recipients,
  'Important Announcement',
  'This is an important update for all students.',
  [
    'batch_size' => 5,        // Send 5 emails per batch
    'delay' => 2,             // Wait 2 seconds between batches
    'from' => 'announce@iist.ac.in',
    'from_name' => 'IIST Announcements'
  ]
);

// Check results
echo "Sent: {$results['success']}, Failed: {$results['failed']}";
foreach ($results['errors'] as $error) {
  echo "Failed to send to {$error['email']}: {$error['message']}";
}
```

### 4. **Professional Email Formatting**

```php
// Create professionally formatted email
$content = "
  <h2>Welcome to IIST!</h2>
  <p>Dear Student,</p>
  <p>We are pleased to inform you about your admission status.</p>
  <p>Please find the details below:</p>
  <ul>
    <li>Program: Aerospace Engineering</li>
    <li>Start Date: August 15, 2024</li>
    <li>Campus: Thiruvananthapuram</li>
  </ul>
  <p>Best regards,<br>IIST Admissions Team</p>
";

$formatted_email = IistEmailHelper::formatEmailBody($content, [
  'title' => 'Admission Confirmation',
  'include_logo' => true,
  'footer' => 'Indian Institute of Space Science and Technology'
]);

IistEmailHelper::sendEmail('student@example.com', 'Admission Confirmed', $formatted_email);
```

## Advanced Usage

### Error Handling and Detailed Results

```php
// Get detailed results for debugging
$result = IistEmailHelper::sendEmailWithDetails(
  'test@example.com',
  'Test Email',
  'This is a test message.'
);

if ($result['success']) {
  echo "Email sent via: " . $result['method'];  // 'external_api' or 'drupal_mail'
  echo "Response: " . $result['response'];
} else {
  echo "Failed: " . $result['message'];
  // Log the error or take corrective action
}
```

### Configuration Check

```php
// Check if email API is available
if (IistEmailHelper::isEmailApiAvailable()) {
  echo "Email API is configured and ready";
} else {
  echo "Email API is not available, will use Drupal mail";
}

// Get current configuration
$config = IistEmailHelper::getEmailApiConfig();
echo "API URL: " . $config['api_url'];
echo "Fallback enabled: " . ($config['fallback_to_drupal'] ? 'Yes' : 'No');
```

### Admin Notifications

```php
// Send notifications to administrators
IistEmailHelper::sendAdminNotification(
  'System Alert: High Application Volume',
  'The system is experiencing high application submission volume. Please monitor performance.',
  ['to_name' => 'System Administrator']
);
```

## Integration Examples

### 1. **Custom Module Integration**

```php
// In your custom module
function mymodule_user_registration_complete($account) {
  $welcome_content = "
    <h2>Welcome to IIST Portal!</h2>
    <p>Dear " . $account->getDisplayName() . ",</p>
    <p>Your account has been successfully created.</p>
    <p><strong>Username:</strong> " . $account->getAccountName() . "</p>
    <p>You can now access the student portal using your credentials.</p>
  ";
  
  $formatted_email = iist_format_email($welcome_content, [
    'title' => 'Account Created Successfully'
  ]);
  
  iist_send_email(
    $account->getEmail(),
    'Welcome to IIST Portal',
    $formatted_email
  );
}
```

### 2. **Webform Integration**

```php
// In webform handler
function webform_submission_handler($webform_submission) {
  $data = $webform_submission->getData();
  
  // Send confirmation to applicant
  $confirmation_content = "
    <h2>Application Received</h2>
    <p>Dear " . $data['applicant_name'] . ",</p>
    <p>We have received your application for " . $data['program'] . ".</p>
    <p><strong>Application ID:</strong> " . $webform_submission->serial() . "</p>
    <p>You will receive updates on your application status via email.</p>
  ";
  
  IistEmailHelper::sendEmail(
    $data['email'],
    'Application Confirmation - ' . $data['program'],
    IistEmailHelper::formatEmailBody($confirmation_content),
    ['to_name' => $data['applicant_name']]
  );
  
  // Send notification to admissions team
  IistEmailHelper::sendAdminNotification(
    'New Application Received',
    "New application submitted for {$data['program']} by {$data['applicant_name']}"
  );
}
```

### 3. **Scheduled Email Tasks**

```php
// In cron hook or scheduled task
function send_weekly_digest() {
  // Get list of subscribers
  $subscribers = get_newsletter_subscribers();
  
  $digest_content = generate_weekly_digest_content();
  
  $recipients = [];
  foreach ($subscribers as $subscriber) {
    $recipients[] = [
      'email' => $subscriber->email,
      'name' => $subscriber->name
    ];
  }
  
  // Send bulk email with rate limiting
  $results = IistEmailHelper::sendBulkEmail(
    $recipients,
    'IIST Weekly Digest - ' . date('F j, Y'),
    $digest_content,
    [
      'batch_size' => 10,
      'delay' => 3,
      'from' => 'digest@iist.ac.in',
      'from_name' => 'IIST Weekly Digest'
    ]
  );
  
  // Log results
  \Drupal::logger('newsletter')->info('Weekly digest sent: @success successful, @failed failed', [
    '@success' => $results['success'],
    '@failed' => $results['failed']
  ]);
}
```

## Configuration

### Email API Settings

Navigate to: **Configuration** › **AVT Custom Webform** › **Email API Settings**
URL: `/admin/config/avt-custom-webform/email-api`

**Key Settings:**
- **API URL**: `http://172.20.10.112/mailapi/email_api.php`
- **Enable API**: Enable/disable external API usage
- **Fallback**: Use Drupal mail if API fails
- **Default From**: `noreply@iist.ac.in`
- **Default From Name**: `IIST Admissions`
- **BCC Settings**: Optional admin BCC for all emails

### Rate Limiting Configuration

```php
// Configure bulk email settings
$config = \Drupal::configFactory()->getEditable('avt_custom_webform.settings');
$config
  ->set('email_api.bulk_batch_size', 10)     // Emails per batch
  ->set('email_api.bulk_delay', 1)           // Seconds between batches
  ->save();
```

## Email Templates

### Creating Custom Templates

1. **Create Twig Template**
   ```twig
   {# templates/email/my-custom-email.html.twig #}
   <h2>Hello {{ recipient_name }}!</h2>
   <p>This is a custom email template.</p>
   <p>Custom data: {{ custom_field }}</p>
   ```

2. **Register Template**
   ```php
   // In your module's .module file
   function mymodule_theme($existing, $type, $theme, $path) {
     return [
       'my_custom_email' => [
         'variables' => [
           'recipient_name' => NULL,
           'custom_field' => NULL,
         ],
         'template' => 'my-custom-email',
       ],
     ];
   }
   ```

3. **Use Template**
   ```php
   IistEmailHelper::sendTemplateEmail(
     'my-custom',  // Template name (without 'email' suffix)
     ['recipient_name' => 'John', 'custom_field' => 'Value'],
     'john@example.com',
     'Custom Email Subject'
   );
   ```

## Error Handling

### Logging

```php
// Manual logging
IistEmailHelper::log('Custom email operation completed', [
  'recipient' => $email,
  'status' => 'success'
], 'info');

// Check logs at: /admin/reports/dblog
```

### Troubleshooting

**Common Issues:**

1. **API Not Responding**
   ```php
   // Check API availability
   if (!IistEmailHelper::isEmailApiAvailable()) {
     // Handle gracefully - emails will use Drupal fallback
   }
   ```

2. **Rate Limiting**
   ```php
   // For large email batches, increase delay
   $options = [
     'batch_size' => 5,    // Smaller batches
     'delay' => 5,         // Longer delays
   ];
   ```

3. **Email Formatting Issues**
   ```php
   // Test email formatting
   $formatted = IistEmailHelper::formatEmailBody($content);
   file_put_contents('/tmp/email_test.html', $formatted);
   // Review the HTML file
   ```

## Best Practices

### 1. **Always Use Professional Formatting**
```php
// Good
$formatted_content = IistEmailHelper::formatEmailBody($content, [
  'title' => 'Official Communication',
  'include_logo' => true
]);

// Avoid sending plain text without formatting
```

### 2. **Handle Errors Gracefully**
```php
$result = IistEmailHelper::sendEmailWithDetails($to, $subject, $body);
if (!$result['success']) {
  // Log the error
  \Drupal::logger('mymodule')->error('Email failed: @message', [
    '@message' => $result['message']
  ]);
  
  // Notify user or take alternative action
  \Drupal::messenger()->addWarning('Email notification could not be sent. Please contact support.');
}
```

### 3. **Use Bulk Methods for Multiple Recipients**
```php
// Good - uses rate limiting
IistEmailHelper::sendBulkEmail($recipients, $subject, $body);

// Avoid - can overwhelm the server
foreach ($recipients as $recipient) {
  IistEmailHelper::sendEmail($recipient['email'], $subject, $body);
}
```

### 4. **Validate Email Addresses**
```php
if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
  IistEmailHelper::sendEmail($email, $subject, $body);
} else {
  \Drupal::logger('email')->warning('Invalid email address: @email', ['@email' => $email]);
}
```

## Performance Considerations

### 1. **Batch Processing**
- Use bulk methods for multiple emails
- Configure appropriate batch sizes (5-10 for external API)
- Add delays between batches to prevent rate limiting

### 2. **Asynchronous Processing**
```php
// For large email operations, consider queuing
$queue = \Drupal::queue('email_queue');
$queue->createItem([
  'recipients' => $large_recipient_list,
  'subject' => $subject,
  'body' => $body
]);
```

### 3. **Monitoring**
- Check email delivery logs regularly
- Monitor API response times
- Set up alerts for high failure rates

## Security Considerations

### 1. **Input Validation**
```php
// Validate all inputs
$to = filter_var($email, FILTER_VALIDATE_EMAIL);
$subject = strip_tags($subject);
$body = \Drupal\Component\Utility\Xss::filterAdmin($body);
```

### 2. **Rate Limiting**
```php
// Prevent abuse with flood control
$flood = \Drupal::flood();
if (!$flood->isAllowed('email_send', 5, 3600)) {
  throw new \Exception('Email rate limit exceeded');
}
$flood->register('email_send');
```

### 3. **Content Sanitization**
```php
// For user-generated content
$safe_content = \Drupal\Component\Utility\Html::escape($user_input);
```

## Support and Maintenance

### Logs and Monitoring
- Email activity: `/admin/reports/dblog` (filter by 'avt_custom_webform')
- API performance: Check response times in logs
- Delivery rates: Monitor success/failure ratios

### Updates and Maintenance
- Regularly test email delivery
- Update API endpoints if changed
- Monitor external API status
- Backup email templates and configuration

---

**For technical support or questions about the IIST Email Helper, contact the development team or refer to the main USER_MANUAL.md file.**