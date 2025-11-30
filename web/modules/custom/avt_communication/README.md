# AVT Communication Module

A universal Drupal module for SMS and Email communication across all projects using external APIs.

## Features

- **Universal SMS Service** - Send SMS via BSNL API with JWT authentication
- **Universal Email Service** - Send emails via custom Email API  
- **Automatic Mail Interception** - Hooks into Drupal mail system to route ALL emails through AVT API
- **Webform Integration** - Automatically handles webform email handlers without configuration
- **Global Helper Functions** - Easy-to-use functions accessible anywhere
- **Drupal Service Integration** - Full dependency injection support
- **Professional Templates** - Auto-formatted HTML emails with branding
- **Bulk Operations** - Send to multiple recipients with batching
- **Testing Interface** - Built-in API testing and configuration validation
- **Error Handling** - Comprehensive logging and fallback mechanisms
- **Cross-Project Compatibility** - Reusable across multiple Drupal installations

## Installation

1. Copy the module to your `modules/custom/` directory
2. Enable the module: `drush en avt_communication -y`
3. Configure API settings at `/admin/config/system/avt-communication`
4. Test API connectivity at `/admin/config/system/avt-communication/test`

## Configuration

### SMS API (BSNL)
- API URL: `https://bulksms.bsnl.in:5010/api/Send_SMS`
- Bearer Token: JWT token for authentication
- Header: SMS sender ID (6 characters max)
- Entity ID: DLT Entity ID for compliance
- Template ID: Default SMS template ID
- Message Type: TXN, SE, SI, PML

### Email API (Custom)
- API URL: Your custom email API endpoint
- From Address: Default sender email
- From Name: Default sender name
- BCC Settings: Optional default BCC
- Fallback: Use Drupal mail if API fails

## Usage Examples

### Global Helper Functions (Easiest)

```php
// Send SMS
$result = avt_send_sms('9497265942', 'Hello World');

// Send Email
$result = avt_send_email('user@example.com', 'Subject', 'Body');

// Send OTP
$result = avt_send_otp('9497265942', '123456');

// Send Both SMS and Email
$result = avt_send_both([
  'phone' => '9497265942',
  'email' => 'user@example.com', 
  'name' => 'John Doe'
], [
  'sms' => 'Your OTP is 123456',
  'email_subject' => 'OTP Verification',
  'email_body' => 'Your verification code is 123456'
]);

// Send OTP to Both
$result = avt_send_otp_both([
  'phone' => '9497265942',
  'email' => 'user@example.com'
], '123456');

// Check Service Status
$status = avt_communication_status();
// Returns: ['sms' => bool, 'email' => bool, 'both' => bool, 'any' => bool]
```

### Helper Class Methods

```php
use Drupal\avt_communication\Helper\AvtCommunicationHelper;

// Basic SMS/Email
$result = AvtCommunicationHelper::sendSms('9497265942', 'Message');
$result = AvtCommunicationHelper::sendEmail('user@example.com', 'Subject', 'Body');

// Advanced SMS with Template
$result = AvtCommunicationHelper::sendNotification('9497265942', [
  'name' => 'John',
  'amount' => '500'
], [
  'template_id' => '1407173691510025874'
]);

// Bulk Operations
$recipients = [
  ['phone' => '9497265942', 'vars' => ['name' => 'John']],
  ['phone' => '9876543210', 'vars' => ['name' => 'Jane']]
];
$result = AvtCommunicationHelper::sendBulkSms($recipients, ['otp' => '123456']);

// Testing
$result = AvtCommunicationHelper::testSms('9497265942');
$result = AvtCommunicationHelper::testEmail('test@example.com');
```

### Service Dependency Injection

```php
class MyCustomService {
  
  protected $communicationService;

  public function __construct(AvtCommunicationService $communication_service) {
    $this->communicationService = $communication_service;
  }

  public function sendWelcomeMessage($user) {
    // Send SMS
    $sms_result = $this->communicationService->sendOtpSms(
      $user->getPhone(), 
      $user->getOtp()
    );

    // Send Email
    $email_result = $this->communicationService->sendEmail(
      $user->getEmail(),
      'Welcome to IIST',
      $this->buildWelcomeEmail($user)
    );
    
    return ['sms' => $sms_result, 'email' => $email_result];
  }
}
```

### In Hooks and Custom Code

```php
/**
 * Implements hook_user_insert().
 */
function mymodule_user_insert($account) {
  // Send welcome SMS and Email
  avt_send_both([
    'phone' => $account->get('field_phone')->value,
    'email' => $account->getEmail(),
    'name' => $account->getDisplayName()
  ], [
    'sms' => 'Welcome to IIST! Your account has been created.',
    'email_subject' => 'Welcome to IIST',
    'email_body' => '<h2>Welcome!</h2><p>Your account has been successfully created.</p>'
  ]);
}

/**
 * Implements hook_form_alter().
 */
function mymodule_form_alter(&$form, $form_state, $form_id) {
  if ($form_id == 'contact_message_form') {
    $form['#submit'][] = 'mymodule_contact_form_submit';
  }
}

function mymodule_contact_form_submit($form, $form_state) {
  $values = $form_state->getValues();
  
  // Send notification to admin
  avt_send_email('admin@iist.ac.in', 
    'New Contact Form Submission',
    'New message from: ' . $values['name']
  );
}
```

## Response Format

All communication methods return a standardized response array:

```php
[
  'success' => TRUE/FALSE,        // Operation status
  'message' => 'Description',     // Human readable message
  'method' => 'api_method',       // Method used (bsnl_api, email_api, etc)
  'response' => 'API response',   // Raw API response (if available)
  'phone' => '9497265942',        // Phone number (SMS only)
  'email' => 'user@example.com',  // Email address (Email only) 
  'api_data' => [...],            // Data sent to API (for debugging)
  'error' => 'Error details'      // Error information (if failed)
]
```

## Bulk Operations

### Bulk SMS

```php
$recipients = [
  [
    'phone' => '9497265942',
    'name' => 'John Doe',
    'vars' => ['name' => 'John', 'course' => 'Physics']
  ],
  [
    'phone' => '9876543210', 
    'name' => 'Jane Smith',
    'vars' => ['name' => 'Jane', 'course' => 'Chemistry']
  ]
];

$result = avt_send_bulk_sms($recipients, ['type' => 'welcome'], [
  'template_id' => '1407173691510025875',
  'batch_size' => 10,
  'delay' => 1 // seconds between batches
]);

// Result format:
// ['success' => 2, 'failed' => 0, 'errors' => [], 'details' => [...]]
```

### Bulk Email

```php
$recipients = [
  ['email' => 'user1@example.com', 'name' => 'John Doe'],
  ['email' => 'user2@example.com', 'name' => 'Jane Smith']
];

$result = avt_send_bulk_email($recipients, 
  'Newsletter: Latest Updates',
  '<h2>Monthly Newsletter</h2><p>Here are the latest updates...</p>',
  ['batch_size' => 50, 'delay' => 2]
);
```

## SMS Template System

The module supports BSNL's DLT-compliant SMS templates:

```php
// Using default OTP template
avt_send_sms('9497265942', '123456');

// Using custom template with variables
avt_send_notification('9497265942', [
  'name' => 'John',
  'amount' => '500',
  'date' => '2024-01-15'
], [
  'template_id' => '1407173691510025876'
]);

// Different message types
avt_send_sms('9497265942', 'OTP: 123456', [
  'message_type' => 'TXN'  // Transactional
]);

avt_send_sms('9497265942', 'Update available', [
  'message_type' => 'SI'   // Service Implicit
]);
```

## Email Templates and Formatting

The module automatically formats emails with professional HTML templates:

```php
// Auto-formatted email
$result = avt_send_email('user@example.com', 'Welcome', 
  'Welcome to IIST! Your account is ready.'
);

// Custom formatting options
$result = avt_send_email('user@example.com', 'Custom Email',
  '<h2>Important Update</h2><p>Please review the attached information.</p>',
  [
    'format_html' => TRUE,
    'title' => 'IIST Important Notice',
    'organization' => 'Indian Institute of Space Science and Technology',
    'include_logo' => TRUE,
    'style' => '.highlight { background: yellow; }'
  ]
);

// Plain text email (no formatting)
$result = avt_send_email('user@example.com', 'Plain Text',
  'This is a plain text email.',
  ['format_html' => FALSE]
);
```

## Testing and Debugging

### Built-in Testing Interface

1. Visit `/admin/config/system/avt-communication/test`
2. Enter test phone number and email
3. Click "Send Test SMS" or "Send Test Email"
4. View results and API responses

### Programmatic Testing

```php
// Test SMS API
$result = avt_test_sms('9497265942');

// Test Email API  
$result = avt_test_email('test@example.com');

// Check service availability
if (avt_sms_available()) {
  // SMS service is configured and available
}

if (avt_email_available()) {
  // Email service is configured and available
}

// Get configuration (for debugging)
$sms_config = avt_get_sms_config();
$email_config = avt_get_email_config();
```

### Logging

All communication activities are logged to the `avt_communication` log channel:

```bash
# View logs
drush watchdog:show --type=avt_communication

# Tail logs in real-time
drush watchdog:tail --type=avt_communication
```

## Error Handling

The module includes comprehensive error handling:

1. **API Failures** - Automatic retry and fallback mechanisms
2. **Configuration Errors** - Clear validation messages
3. **Network Issues** - Timeout handling and logging  
4. **Invalid Data** - Phone/email validation before sending
5. **Service Unavailable** - Graceful degradation

### Common Error Scenarios

```php
// Handle SMS failures
$result = avt_send_sms('invalid-phone', 'Test');
if (!$result['success']) {
  \Drupal::logger('mymodule')->error('SMS failed: @message', [
    '@message' => $result['message']
  ]);
}

// Handle Email with fallback
$result = avt_send_email('user@example.com', 'Subject', 'Body');
if (!$result['success'] && $result['method'] !== 'drupal_mail_fallback') {
  // API failed but Drupal fallback not attempted
  \Drupal::messenger()->addError('Email delivery failed: ' . $result['message']);
}
```

## Automatic Mail Interception

The module automatically intercepts **ALL emails** sent through Drupal's mail system using `hook_mail_alter()`. This means:

### ✅ Automatic Coverage

- **Webform Email Handlers** - All webform emails automatically use AVT Communication API
- **Drupal Core Emails** - User registration, password reset, notifications
- **Contrib Module Emails** - Any module using `\Drupal::service('plugin.manager.mail')->mail()`
- **Custom Code** - Your own `drupal_mail()` or `MailManager` calls

### 🎯 How It Works

```php
// Webform email handler in UI
// Settings → Emails/Handlers → Email
// - To: [webform_submission:values:email]
// - Subject: Application Received
// - Message: Thank you for applying!
// 
// ✅ Automatically sent via AVT Communication API
// ✅ No code changes needed
// ✅ Professional HTML formatting applied
// ✅ Falls back to Drupal mail if API unavailable
```

### 🔍 Verification

Check your Drupal logs to see emails being sent:

```bash
# View AVT Communication logs
drush watchdog:show --type=avt_communication

# Look for messages like:
# "Email sent via AVT Communication API (hook_mail_alter) to user@example.com"
```

### ⚙️ Configuration Priority

The mail system checks in this order:
1. **AVT Communication API** (if configured and available)
2. **Drupal Default Mail** (fallback if API fails)

This ensures emails are always delivered even if the API is temporarily unavailable.

## Integration with Other Modules

### Webform Integration

**Automatic (Recommended):**

Simply configure your webform email handlers in the UI:
1. Go to your webform → **Settings** → **Emails/Handlers**
2. Add an **Email** handler
3. Configure recipient, subject, message as normal
4. Save

**✅ Done!** The module automatically intercepts and sends via AVT Communication API.

**Manual (For Custom Logic):**

```php
/**
 * Implements hook_webform_submission_insert().
 */
function mymodule_webform_submission_insert($webform_submission) {
  $webform_id = $webform_submission->getWebform()->id();
  
  if ($webform_id == 'contact_form') {
    $data = $webform_submission->getData();
    
    // Send confirmation to user
    avt_send_email($data['email'], 
      'Form Submission Received',
      'Thank you for contacting us. We will respond within 24 hours.'
    );
    
    // Send notification to admin
    avt_send_sms('9497265942', 
      'New contact form submission from ' . $data['name']
    );
  }
}
```

### User Registration Integration

```php
/**
 * Implements hook_user_presave().
 */
function mymodule_user_presave($account) {
  if ($account->isNew()) {
    $phone = $account->get('field_phone')->value;
    $otp = rand(100000, 999999);
    
    // Store OTP for verification
    $tempstore = \Drupal::service('tempstore.private')->get('user_registration');
    $tempstore->set($account->getEmail() . '_otp', $otp);
    
    // Send OTP via SMS and Email
    avt_send_otp_both([
      'phone' => $phone,
      'email' => $account->getEmail(),
      'name' => $account->getDisplayName()
    ], $otp);
  }
}
```

## Security Considerations

1. **API Tokens** - Bearer tokens are stored securely in configuration
2. **Input Validation** - All phone numbers and emails are validated
3. **Rate Limiting** - Built-in batching prevents API abuse
4. **Permissions** - Proper permission checks for admin functions
5. **CSRF Protection** - Test endpoints include CSRF tokens

## Performance Optimization

1. **Batch Processing** - Configurable batch sizes for bulk operations
2. **Timeouts** - Configurable request timeouts prevent hanging
3. **Caching** - Service configuration is cached
4. **Async Support** - Compatible with queue systems for background processing

## Troubleshooting

### Common Issues

1. **SMS not sending**
   - Check Bearer token validity
   - Verify phone number format (10 digits without country code)
   - Confirm template ID is correct
   - Check API URL accessibility

2. **Email not sending**
   - Verify Email API URL is accessible
   - Check network connectivity to API server
   - Review Drupal logs for detailed error messages
   - Test with fallback enabled

3. **Configuration errors**
   - Use the test interface to validate settings
   - Check file permissions for config writes
   - Verify module dependencies are met

### Debug Mode

Enable verbose logging by adding to settings.php:

```php
$config['system.logging']['error_level'] = 'verbose';
```

## API Reference

### Global Functions

- `avt_send_sms($phone, $message, $options = [])`
- `avt_send_email($to, $subject, $body, $options = [])`
- `avt_send_otp($phone, $otp, $options = [])`
- `avt_send_both($recipient, $messages, $options = [])`
- `avt_send_otp_both($recipient, $otp, $options = [])`
- `avt_send_notification($phone, $template_vars, $options = [])`
- `avt_send_bulk_sms($recipients, $template_vars = [], $options = [])`
- `avt_send_bulk_email($recipients, $subject, $body, $options = [])`
- `avt_test_sms($test_phone)`
- `avt_test_email($test_email)`
- `avt_sms_available()`
- `avt_email_available()`
- `avt_communication_status()`
- `avt_get_sms_config()`
- `avt_get_email_config()`

### Service Methods

All methods are available via `\Drupal::service('avt_communication.service')` or dependency injection.

## License

This module is licensed under GPL v2 or later.

## Support

For support and issues:
1. Check the configuration at `/admin/config/system/avt-communication`
2. Use the test interface at `/admin/config/system/avt-communication/test`
3. Review Drupal logs for detailed error information
4. Contact the development team for API-specific issues

## Version History

- **1.0.0** - Initial release with SMS and Email API support
- **1.1.0** - Added bulk operations and improved error handling
- **1.2.0** - Added Drupal mail plugin integration
- **1.3.0** - Enhanced template system and professional email formatting