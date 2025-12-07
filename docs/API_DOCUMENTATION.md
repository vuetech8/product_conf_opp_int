# Offer Letter System - API Documentation

## 📚 Table of Contents

1. [Overview](#overview)
2. [Services](#services)
3. [Controllers](#controllers)
4. [Database Schema](#database-schema)
5. [Configuration](#configuration)
6. [Hooks](#hooks)
7. [Code Examples](#code-examples)

---

## Overview

### System Architecture

```
┌─────────────────────────────────────────────────────┐
│                   Controllers                        │
│  DocumentGenerationController | OfferAcceptanceController │
├─────────────────────────────────────────────────────┤
│                     Services                         │
│  DocumentGenerationService | OfferManagementService │
├─────────────────────────────────────────────────────┤
│                  Data Layer                          │
│  avt_internship_documents | avt_internship_offer_tracking │
└─────────────────────────────────────────────────────┘
```

### Dependencies

- **Drupal Core**: 9.x or 10.x
- **Entity Print**: 2.18.0+
- **Dompdf**: 2.0.8+
- **Webform**: 6.x

---

## Services

### DocumentGenerationService

**Service ID**: `avt_internship.document_generation`

**Purpose**: Generate PDF documents (offer letters, certificates) with IIST branding

#### Constructor Dependencies

```php
public function __construct(
  Connection $database,
  EntityPrintPluginManagerInterface $pluginManager,
  ConfigFactoryInterface $configFactory,
  FileSystemInterface $fileSystem,
  AccountProxyInterface $currentUser
)
```

#### Methods

##### `generateOfferLetter(int $submission_id): array|bool`

Generates an offer letter PDF for a webform submission.

**Parameters**:
- `$submission_id` (int): Webform submission ID

**Returns**:
- `array`: Success response with document details
  ```php
  [
    'success' => true,
    'document_id' => 123,
    'document_number' => 'IIST/OFFER/2025/0042',
    'file_path' => '/path/to/file.pdf',
    'file_url' => 'https://example.com/files/offer.pdf'
  ]
  ```
- `false`: On failure

**Example**:
```php
$service = \Drupal::service('avt_internship.document_generation');
$result = $service->generateOfferLetter(42);

if ($result['success']) {
  $document_id = $result['document_id'];
  $file_url = $result['file_url'];
}
```

---

##### `generateCertificate(int $submission_id): array|bool`

Generates a completion certificate PDF.

**Parameters**:
- `$submission_id` (int): Webform submission ID

**Returns**:
- Same format as `generateOfferLetter()`

**Example**:
```php
$service = \Drupal::service('avt_internship.document_generation');
$result = $service->generateCertificate(42);
```

---

##### `generateDocumentNumber(string $type, int $year = NULL): string`

Generates a unique document number.

**Parameters**:
- `$type` (string): Document type (`'offer'` or `'certificate'`)
- `$year` (int, optional): Year (defaults to current year)

**Returns**:
- `string`: Document number in format `IIST/{TYPE}/{YEAR}/{NNNN}`

**Example**:
```php
$service = \Drupal::service('avt_internship.document_generation');
$doc_number = $service->generateDocumentNumber('offer', 2025);
// Returns: "IIST/OFFER/2025/0042"
```

---

##### `savePDFFile(string $html_content, string $filename, string $type): array|bool`

Saves HTML content as PDF file.

**Parameters**:
- `$html_content` (string): HTML to convert
- `$filename` (string): Filename without extension
- `$type` (string): Document type (`'offer_letter'` or `'certificate'`)

**Returns**:
- `array`: Success with file info
  ```php
  [
    'success' => true,
    'file_path' => '/var/www/html/files/offer_letters/file.pdf',
    'file_url' => 'https://example.com/sites/default/files/offer_letters/file.pdf'
  ]
  ```
- `false`: On failure

---

##### `createHTMLTemplate(array $data, string $type): string`

Creates HTML template for PDF generation.

**Parameters**:
- `$data` (array): Template variables
- `$type` (string): Document type (`'offer_letter'` or `'certificate'`)

**Returns**:
- `string`: Complete HTML with CSS

**Template Variables (Offer Letter)**:
```php
[
  'student_name' => 'John Doe',
  'document_number' => 'IIST/OFFER/2025/0042',
  'start_date' => '2025-06-01',
  'end_date' => '2025-08-31',
  'duration_weeks' => 12,
  'programme' => 'Machine Learning Research',
  'supervisor_name' => 'Dr. Jane Smith',
  'email' => 'john@example.com',
  'phone' => '+91-9876543210',
  'institution' => 'ABC University',
  'department' => 'Computer Science',
  'signatory_name' => 'Dr. Dean Name',
  'signatory_title' => 'Dean (Student Affairs)',
  'required_documents' => ['ID Proof', 'NOC', 'Photo'],
  'current_date' => '2025-01-15'
]
```

---

### OfferManagementService

**Service ID**: `avt_internship.offer_management`

**Purpose**: Manage offer lifecycle (tokens, sending, tracking, reminders)

#### Constructor Dependencies

```php
public function __construct(
  Connection $database,
  MailManagerInterface $mailManager,
  ConfigFactoryInterface $configFactory,
  DocumentGenerationService $documentGenerationService
)
```

#### Methods

##### `generateOfferToken(int $submission_id, int $document_id, int $expires_in_days = NULL): array|bool`

Generates a secure token for offer acceptance.

**Parameters**:
- `$submission_id` (int): Webform submission ID
- `$document_id` (int): Document ID from `avt_internship_documents`
- `$expires_in_days` (int, optional): Expiry duration (defaults to config)

**Returns**:
- `array`: Success with token details
  ```php
  [
    'success' => true,
    'token' => '64-character-hex-string',
    'tracking_id' => 123,
    'expires_at' => 1735689600
  ]
  ```
- `false`: On failure

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$result = $service->generateOfferToken(42, 123, 15);

if ($result['success']) {
  $token = $result['token'];
  $link = "https://example.com/offer/accept/{$token}";
}
```

---

##### `sendOfferLetterEmail(int $submission_id, int $document_id, string $token): bool`

Sends offer letter email with PDF attachment.

**Parameters**:
- `$submission_id` (int): Webform submission ID
- `$document_id` (int): Document ID
- `$token` (string): Acceptance token

**Returns**:
- `bool`: Success status

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$sent = $service->sendOfferLetterEmail(42, 123, $token);

if ($sent) {
  \Drupal::messenger()->addStatus('Offer letter sent successfully.');
}
```

---

##### `resendOfferEmail(int $submission_id, string $reason, int $new_expiry_days = NULL): array`

Resends offer email with new token.

**Parameters**:
- `$submission_id` (int): Webform submission ID
- `$reason` (string): Reason for resending
- `$new_expiry_days` (int, optional): New expiry duration

**Returns**:
- `array`: Result with success status and message
  ```php
  [
    'success' => true,
    'message' => 'Offer letter resent successfully',
    'new_token' => 'new-token-string',
    'tracking_id' => 124
  ]
  ```

**Error Responses**:
```php
// Max resend limit reached
['success' => false, 'message' => 'Maximum resend limit reached (3)']

// Cooldown period active
['success' => false, 'message' => 'Please wait 45 more minutes before resending']

// Already responded
['success' => false, 'message' => 'Cannot resend - offer already accepted']
```

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$result = $service->resendOfferEmail(42, 'Student email bounced', 10);

if ($result['success']) {
  \Drupal::messenger()->addStatus($result['message']);
} else {
  \Drupal::messenger()->addError($result['message']);
}
```

---

##### `canResendOffer(int $submission_id): array`

Checks if an offer can be resent.

**Parameters**:
- `$submission_id` (int): Webform submission ID

**Returns**:
- `array`: Validation result
  ```php
  [
    'can_resend' => true,
    'reason' => '',
    'resend_count' => 1,
    'max_resends' => 3,
    'cooldown_remaining' => 0
  ]
  ```

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$check = $service->canResendOffer(42);

if ($check['can_resend']) {
  // Show resend button
} else {
  // Show reason: $check['reason']
}
```

---

##### `validateOfferToken(string $token): array|bool`

Validates an offer acceptance token.

**Parameters**:
- `$token` (string): Token from URL

**Returns**:
- `array`: Valid token data
  ```php
  [
    'tracking_id' => 123,
    'submission_id' => 42,
    'document_id' => 123,
    'status' => 'pending',
    'expires_at' => 1735689600,
    'is_expired' => false,
    'is_valid' => true
  ]
  ```
- `false`: Invalid token

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$validation = $service->validateOfferToken($token);

if ($validation && $validation['is_valid']) {
  // Proceed with acceptance page
} else {
  // Show error page
}
```

---

##### `acceptOffer(string $token, string $ip_address = NULL): array`

Marks an offer as accepted.

**Parameters**:
- `$token` (string): Acceptance token
- `$ip_address` (string, optional): User's IP address

**Returns**:
- `array`: Result
  ```php
  [
    'success' => true,
    'message' => 'Offer accepted successfully'
  ]
  ```

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$ip = \Drupal::request()->getClientIp();
$result = $service->acceptOffer($token, $ip);

if ($result['success']) {
  // Redirect to thank you page
}
```

---

##### `rejectOffer(string $token, string $reason, string $ip_address = NULL): array`

Marks an offer as rejected.

**Parameters**:
- `$token` (string): Acceptance token
- `$reason` (string): Rejection reason
- `$ip_address` (string, optional): User's IP address

**Returns**:
- Same format as `acceptOffer()`

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$result = $service->rejectOffer($token, 'Found another opportunity', $ip);
```

---

##### `sendReminders(): int`

Sends reminder emails for expiring offers (called by cron).

**Returns**:
- `int`: Number of reminders sent

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$count = $service->sendReminders();
\Drupal::logger('avt_internship')->info("Sent {$count} reminder emails");
```

---

##### `expireOffers(): int`

Marks expired offers as expired (called by cron).

**Returns**:
- `int`: Number of offers expired

**Example**:
```php
$service = \Drupal::service('avt_internship.offer_management');
$count = $service->expireOffers();
```

---

##### `getOfferStatus(int $submission_id): array|null`

Gets current offer status for a submission.

**Parameters**:
- `$submission_id` (int): Webform submission ID

**Returns**:
- `array`: Status data
  ```php
  [
    'tracking_id' => 123,
    'document_id' => 123,
    'status' => 'accepted',
    'sent_at' => 1735000000,
    'responded_at' => 1735100000,
    'expires_at' => 1735689600,
    'resend_count' => 1,
    'last_reminder_sent' => 1735500000
  ]
  ```
- `null`: No offer found

---

## Controllers

### DocumentGenerationController

**Path**: `src/Controller/DocumentGenerationController.php`

#### Routes

##### Generate Offer Letter
- **Path**: `/admin/internship/generate-offer/{submission_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: JSON response

##### Send Offer Letter
- **Path**: `/admin/internship/send-offer/{submission_id}`
- **Method**: POST
- **Permission**: `dean_sa` role
- **Returns**: JSON response

##### Resend Offer Letter
- **Path**: `/admin/internship/resend-offer/{submission_id}`
- **Method**: POST
- **Permission**: `dean_sa` role
- **Parameters**: `reason`, `new_expiry_days`
- **Returns**: JSON response

##### Download Offer Letter
- **Path**: `/admin/internship/download-offer/{document_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: PDF file

##### Preview Offer Letter
- **Path**: `/admin/internship/preview-offer/{document_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: HTML preview

##### Offer Manager
- **Path**: `/admin/internship/offer-manager/{submission_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: Rendered page

##### Get Offer Status (AJAX)
- **Path**: `/admin/internship/offer-status/{submission_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: JSON with status

##### Resend Modal (AJAX)
- **Path**: `/admin/internship/resend-modal/{submission_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: HTML modal content

##### Process Resend (AJAX)
- **Path**: `/admin/internship/process-resend/{submission_id}`
- **Method**: POST
- **Permission**: `dean_sa` role
- **Returns**: JSON response

##### Generate Certificate
- **Path**: `/admin/internship/generate-certificate/{submission_id}`
- **Method**: GET
- **Permission**: `dean_sa` role
- **Returns**: JSON response

---

### OfferAcceptanceController

**Path**: `src/Controller/OfferAcceptanceController.php`

#### Routes

##### Offer Acceptance Page
- **Path**: `/offer/accept/{token}`
- **Method**: GET
- **Permission**: Public access
- **Returns**: Rendered acceptance page

##### Accept Offer
- **Path**: `/offer/accept/{token}/confirm`
- **Method**: POST
- **Permission**: Public access
- **Returns**: Redirect to thank you page

##### Reject Offer
- **Path**: `/offer/reject/{token}`
- **Method**: POST
- **Permission**: Public access
- **Parameters**: `reason`
- **Returns**: Redirect to thank you page

##### Thank You Page
- **Path**: `/offer/thank-you/{action}/{submission_id}`
- **Method**: GET
- **Permission**: Public access
- **Returns**: Rendered thank you page

##### Error Page
- **Path**: `/offer/error/{error_type}`
- **Method**: GET
- **Permission**: Public access
- **Returns**: Rendered error page

##### Check Status (AJAX)
- **Path**: `/offer/status/{token}`
- **Method**: GET
- **Permission**: Public access
- **Returns**: JSON with current status

---

## Database Schema

### `avt_internship_documents`

Stores generated PDF documents.

```sql
CREATE TABLE avt_internship_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,
  document_type VARCHAR(50) NOT NULL,
  document_number VARCHAR(100) UNIQUE NOT NULL,
  file_path TEXT,
  file_url TEXT,
  generated_at INT NOT NULL,
  generated_by INT NOT NULL,
  INDEX idx_submission (submission_id),
  INDEX idx_type (document_type),
  INDEX idx_number (document_number)
);
```

**Fields**:
- `id`: Primary key
- `submission_id`: Webform submission ID
- `document_type`: `'offer_letter'` or `'certificate'`
- `document_number`: Unique identifier (e.g., `IIST/OFFER/2025/0042`)
- `file_path`: Absolute file system path
- `file_url`: Public URL
- `generated_at`: UNIX timestamp
- `generated_by`: User ID who generated

---

### `avt_internship_offer_tracking`

Tracks offer status and acceptance.

```sql
CREATE TABLE avt_internship_offer_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,
  document_id INT NOT NULL,
  token VARCHAR(255) UNIQUE NOT NULL,
  status VARCHAR(50) DEFAULT 'pending',
  sent_at INT NOT NULL,
  expires_at INT NOT NULL,
  responded_at INT,
  response_ip VARCHAR(45),
  rejection_reason TEXT,
  resend_count INT DEFAULT 0,
  last_resend_at INT,
  last_reminder_sent INT,
  is_valid BOOLEAN DEFAULT TRUE,
  INDEX idx_submission (submission_id),
  INDEX idx_token (token),
  INDEX idx_status (status),
  INDEX idx_expires (expires_at),
  FOREIGN KEY (document_id) REFERENCES avt_internship_documents(id)
);
```

**Fields**:
- `id`: Primary key
- `submission_id`: Webform submission ID
- `document_id`: Foreign key to documents table
- `token`: 64-character secure token
- `status`: `'pending'`, `'accepted'`, `'rejected'`, `'expired'`, `'invalidated'`
- `sent_at`: When offer was sent (UNIX timestamp)
- `expires_at`: Expiry date (UNIX timestamp)
- `responded_at`: When student responded
- `response_ip`: IP address of response
- `rejection_reason`: If rejected, the reason
- `resend_count`: Number of times resent
- `last_resend_at`: Last resend timestamp
- `last_reminder_sent`: Last reminder timestamp
- `is_valid`: Whether token is valid (false if superseded)

---

## Configuration

### Configuration Object

**Config Name**: `avt_internship.offer_letter_settings`

### Available Settings

```php
$config = \Drupal::config('avt_internship.offer_letter_settings');

// Email Settings
$sender_name = $config->get('email.sender_name');
$sender_email = $config->get('email.sender_email');
$subject = $config->get('email.subject');
$resend_subject = $config->get('email.resend_subject');
$cc_recipients = $config->get('email.cc_recipients');

// Expiry Settings
$expiry_days = $config->get('expiry.default_days');
$grace_hours = $config->get('expiry.grace_period_hours');
$auto_expire = $config->get('expiry.auto_expire');
$cron_frequency = $config->get('expiry.cron_frequency');

// Resend Settings
$max_resends = $config->get('resend.max_limit');
$cooldown = $config->get('resend.cooldown_minutes');
$reasons = $config->get('resend.reasons');
$invalidate_old = $config->get('resend.invalidate_old_token');

// PDF Settings
$signatory_name = $config->get('pdf.signatory_name');
$signatory_title = $config->get('pdf.signatory_title');
$required_docs = $config->get('pdf.required_documents');

// Reminder Settings
$reminder_days = $config->get('reminders.days_before');
```

### Updating Configuration

```php
$config = \Drupal::configFactory()->getEditable('avt_internship.offer_letter_settings');

$config->set('email.sender_name', 'New Name')
       ->set('expiry.default_days', 20)
       ->save();
```

---

## Hooks

### `hook_mail()`

Defines email templates.

**Implementation**: `avt_internship.module`

**Email Keys**:
- `offer_letter`: Initial offer email
- `offer_reminder`: Reminder email
- `offer_notification`: Admin notification
- `reference_approval_resend`: Resend notification

**Example**:
```php
function avt_internship_mail($key, &$message, $params) {
  switch ($key) {
    case 'offer_letter':
      $message['subject'] = $params['subject'];
      $message['body'][] = $params['body'];
      if (isset($params['attachments'])) {
        $message['params']['attachments'][] = $params['attachments'];
      }
      break;
  }
}
```

---

### `hook_cron()`

Executes automated tasks.

**Implementation**: `avt_internship.module`

**Tasks**:
1. Send reminder emails
2. Expire old offers
3. Clean up invalid tokens

**Example**:
```php
function avt_internship_cron() {
  $offer_service = \Drupal::service('avt_internship.offer_management');
  
  // Send reminders
  $reminders_sent = $offer_service->sendReminders();
  
  // Expire offers
  $expired_count = $offer_service->expireOffers();
  
  \Drupal::logger('avt_internship')->info(
    "Cron: Sent @reminders reminders, expired @expired offers",
    ['@reminders' => $reminders_sent, '@expired' => $expired_count]
  );
}
```

---

### `hook_theme()`

Defines templates.

**Implementation**: `avt_internship.module`

**Templates**:
- `offer_acceptance_page`: Student acceptance interface
- `offer_error`: Error page
- `offer_thank_you`: Confirmation page
- `offer_manager`: Admin dashboard
- `resend_modal`: Resend dialog

**Example**:
```php
function avt_internship_theme($existing, $type, $theme, $path) {
  return [
    'offer_acceptance_page' => [
      'variables' => [
        'token' => NULL,
        'submission_data' => NULL,
        'document' => NULL,
        'tracking' => NULL,
        'file_url' => NULL,
        'expires_at' => NULL,
        'submission_id' => NULL,
      ],
      'template' => 'offer-acceptance-page',
    ],
    // ... more templates
  ];
}
```

---

## Code Examples

### Example 1: Generate and Send Offer Programmatically

```php
// Get services
$doc_service = \Drupal::service('avt_internship.document_generation');
$offer_service = \Drupal::service('avt_internship.offer_management');

$submission_id = 42;

// Step 1: Generate PDF
$doc_result = $doc_service->generateOfferLetter($submission_id);

if ($doc_result['success']) {
  $document_id = $doc_result['document_id'];
  
  // Step 2: Generate token
  $token_result = $offer_service->generateOfferToken($submission_id, $document_id, 15);
  
  if ($token_result['success']) {
    $token = $token_result['token'];
    
    // Step 3: Send email
    $sent = $offer_service->sendOfferLetterEmail($submission_id, $document_id, $token);
    
    if ($sent) {
      \Drupal::messenger()->addStatus('Offer sent successfully!');
    }
  }
}
```

---

### Example 2: Check Offer Status

```php
$offer_service = \Drupal::service('avt_internship.offer_management');
$submission_id = 42;

$status = $offer_service->getOfferStatus($submission_id);

if ($status) {
  switch ($status['status']) {
    case 'pending':
      $days_left = floor(($status['expires_at'] - time()) / 86400);
      echo "Offer pending, expires in {$days_left} days";
      break;
      
    case 'accepted':
      $accepted_date = date('Y-m-d', $status['responded_at']);
      echo "Offer accepted on {$accepted_date}";
      break;
      
    case 'rejected':
      echo "Offer rejected";
      break;
      
    case 'expired':
      echo "Offer expired";
      break;
  }
}
```

---

### Example 3: Custom Reminder Logic

```php
$database = \Drupal::database();
$offer_service = \Drupal::service('avt_internship.offer_management');

// Find offers expiring in 2 days that haven't been reminded
$query = $database->select('avt_internship_offer_tracking', 't')
  ->fields('t')
  ->condition('status', 'pending')
  ->condition('expires_at', time() + (2 * 86400), '<')
  ->condition('expires_at', time(), '>')
  ->isNull('last_reminder_sent');

$results = $query->execute()->fetchAll();

foreach ($results as $tracking) {
  // Send custom reminder
  $submission = \Drupal\webform\Entity\WebformSubmission::load($tracking->submission_id);
  
  // Custom email logic here
  // ...
  
  // Update last_reminder_sent
  $database->update('avt_internship_offer_tracking')
    ->fields(['last_reminder_sent' => time()])
    ->condition('id', $tracking->id)
    ->execute();
}
```

---

### Example 4: Bulk Operations

```php
// Get all pending offers for a specific webform
$webform_id = 'internship_application_form';
$database = \Drupal::database();

$query = $database->select('webform_submission', 'ws')
  ->fields('ws', ['sid'])
  ->condition('webform_id', $webform_id)
  ->condition('completed', 0, '>')
  ->orderBy('completed', 'DESC');

$submission_ids = $query->execute()->fetchCol();

$doc_service = \Drupal::service('avt_internship.document_generation');
$offer_service = \Drupal::service('avt_internship.offer_management');

foreach ($submission_ids as $sid) {
  // Check if offer already sent
  $status = $offer_service->getOfferStatus($sid);
  
  if (!$status) {
    // Generate and send
    $doc_result = $doc_service->generateOfferLetter($sid);
    
    if ($doc_result['success']) {
      $token_result = $offer_service->generateOfferToken($sid, $doc_result['document_id']);
      $offer_service->sendOfferLetterEmail($sid, $doc_result['document_id'], $token_result['token']);
    }
  }
}
```

---

### Example 5: Custom Token Validation

```php
$token = $_GET['token'];
$offer_service = \Drupal::service('avt_internship.offer_management');

$validation = $offer_service->validateOfferToken($token);

if (!$validation || !$validation['is_valid']) {
  // Invalid token
  return new RedirectResponse('/offer/error/invalid');
}

if ($validation['is_expired']) {
  // Expired token
  return new RedirectResponse('/offer/error/expired');
}

if ($validation['status'] !== 'pending') {
  // Already responded
  return new RedirectResponse('/offer/error/already_responded');
}

// Token is valid, show acceptance page
// ...
```

---

### Example 6: Extending with Custom Fields

```php
// In your custom module
use Drupal\avt_internship\Service\DocumentGenerationService;

class CustomDocumentGenerationService extends DocumentGenerationService {
  
  public function generateOfferLetter(int $submission_id): array|bool {
    // Load submission
    $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
    $data = $submission->getData();
    
    // Add custom field
    $data['custom_field'] = 'Custom Value';
    
    // Call parent method with modified data
    return parent::generateOfferLetter($submission_id);
  }
  
  protected function createHTMLTemplate(array $data, string $type): string {
    // Add custom field to template
    $html = parent::createHTMLTemplate($data, $type);
    
    // Inject custom content
    $custom_html = '<p>Custom Content: ' . $data['custom_field'] . '</p>';
    $html = str_replace('</body>', $custom_html . '</body>', $html);
    
    return $html;
  }
}

// Register in yourmodule.services.yml
// services:
//   yourmodule.custom_document_generation:
//     class: Drupal\yourmodule\Service\CustomDocumentGenerationService
//     arguments: ['@database', '@entity_print.plugin_manager', '@config.factory', '@file_system', '@current_user']
//     decorates: avt_internship.document_generation
```

---

## Testing

### Unit Testing Example

```php
namespace Drupal\Tests\avt_internship\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\avt_internship\Service\OfferManagementService;

class OfferManagementServiceTest extends UnitTestCase {
  
  public function testTokenGeneration() {
    $service = $this->createMock(OfferManagementService::class);
    
    $result = $service->generateOfferToken(1, 1, 15);
    
    $this->assertTrue($result['success']);
    $this->assertNotEmpty($result['token']);
    $this->assertEquals(64, strlen($result['token']));
  }
  
  public function testOfferExpiry() {
    // Test expiry logic
  }
}
```

---

## Security Considerations

### Token Security
- Tokens are 64-character cryptographically secure random strings
- Each token is unique and tied to specific submission
- Tokens expire after configured period
- Old tokens can be invalidated on resend

### Input Validation
- All user inputs sanitized
- File paths validated to prevent directory traversal
- Email addresses validated
- IP addresses logged for audit trail

### Access Control
- Admin routes require `dean_sa` role
- Student routes are public but token-protected
- File downloads verify token validity

---

## Performance Optimization

### Database Indexing
```sql
-- Add composite index for faster queries
CREATE INDEX idx_status_expires ON avt_internship_offer_tracking(status, expires_at);

-- Add index for token lookup
CREATE INDEX idx_token_valid ON avt_internship_offer_tracking(token, is_valid);
```

### Caching
```php
// Cache offer status for 5 minutes
$cid = 'offer_status:' . $submission_id;
$cache = \Drupal::cache()->get($cid);

if ($cache) {
  return $cache->data;
}

$status = $offer_service->getOfferStatus($submission_id);

\Drupal::cache()->set($cid, $status, time() + 300);
return $status;
```

---

## Troubleshooting

### Enable Debugging
```php
// In settings.php
$config['system.logging']['error_level'] = 'verbose';

// Log service calls
\Drupal::logger('avt_internship')->debug('Method called', [
  'submission_id' => $submission_id,
  'result' => $result
]);
```

### Common Issues

**PDF Generation Fails**:
```php
// Check dompdf installation
$plugin_manager = \Drupal::service('entity_print.plugin_manager');
$plugins = $plugin_manager->getDefinitions();
var_dump($plugins); // Should show dompdf
```

**Emails Not Sending**:
```php
// Test email configuration
$mailManager = \Drupal::service('plugin.manager.mail');
$result = $mailManager->mail('avt_internship', 'test', 'test@example.com', 'en');
var_dump($result); // Check result
```

---

**Document Version**: 1.0  
**Last Updated**: November 24, 2025  
**For IIST Internship Management System**
