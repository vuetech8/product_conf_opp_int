# Document Generation & Management System - Implementation Plan

## Overview
After Dean/SA approves an application, the system needs to generate and manage two types of documents:
1. **Offer Letters** (Formal admission letter with acceptance/rejection workflow)
2. **Completion Certificates** (Final certificate after internship completion)

### Offer Letter Workflow:
- Dean generates offer letter
- System sends email with secure acceptance link (time-bound)
- Student can Accept or Reject via link
- If Accepted → Admin marks as "Joined" → Track internship progress
- If Rejected or Expired → Move to rejection list automatically
- All actions tracked with timestamps

---

## 🎯 Recommended Architecture

### Recommended Approach: Enhanced Listing + Dedicated Document Controller

**Two-Part System:**
1. **Enhanced Listing Page** (`/dean/webform/{webform_id}/applications`)
   - Quick actions for document generation
   - Status-based filtering
   - Offer acceptance tracking
   
2. **Dedicated Offer Management Page** (`/dean/offers/manager`)
   - Comprehensive offer letter management
   - Track acceptance/rejection status
   - Bulk operations
   - Expiry tracking

#### Advantages:
- ✅ Clean separation of concerns
- ✅ Easy to maintain and extend
- ✅ Dedicated routes for each document type
- ✅ Automatic offer acceptance/rejection workflow
- ✅ Time-bound secure links with expiry
- ✅ Email automation integrated
- ✅ Better access control per document type
- ✅ Scalable for future document types

#### File Structure:
```
web/modules/custom/avt_internship/src/
├── Controller/
│   ├── DocumentGenerationController.php  (NEW - PDF generation)
│   ├── OfferAcceptanceController.php     (NEW - Student acceptance workflow)
│   ├── DeanDashboardController.php       (Enhanced with document actions)
│   └── ...
├── Service/
│   ├── DocumentGenerationService.php     (NEW - PDF creation)
│   ├── OfferManagementService.php        (NEW - Offer tracking & emails)
│   └── ...
└── templates/
    ├── documents/
    │   ├── offer-letter.html.twig             (NEW - PDF template)
    │   ├── completion-certificate.html.twig    (NEW - PDF template)
    │   └── offer-acceptance-page.html.twig     (NEW - Student facing page)
    └── ...
```

---

## 📋 Implementation Plan

### Phase 1: Setup Document Generation Infrastructure

#### Step 1.1: Install Required Modules
```bash
# Entity Print for PDF generation
composer require drupal/entity_print
composer require dompdf/dompdf

# Enable modules
lando drush en entity_print -y

# Alternative: Use TCPDF or wkhtmltopdf
# composer require tecnickcom/tcpdf
```

#### Step 1.2: Create Document Generation Service
**File:** `src/Service/DocumentGenerationService.php`

**Purpose:**
- Generate PDFs from templates
- Populate templates with submission data
- Store generated documents
- Track document history

**Key Methods:**
```php
- generateOfferLetter($submission_id)
- generateCompletionCertificate($submission_id)
- getDocumentUrl($document_id)
- listSubmissionDocuments($submission_id)
```

#### Step 1.3: Create Offer Management Service
**File:** `src/Service/OfferManagementService.php`

**Purpose:**
- Generate secure offer acceptance tokens
- Send offer letter emails with acceptance links
- Track offer status (sent, accepted, rejected, expired)
- Handle offer expiry logic
- Update submission status based on acceptance

**Key Methods:**
```php
- generateOfferToken($submission_id, $expiry_days = 15)
- sendOfferLetterEmail($submission_id, $offer_file_id)
- validateOfferToken($token)
- acceptOffer($token)
- rejectOffer($token, $reason = '')
- checkExpiredOffers()  // Cron job
- getOfferStatus($submission_id)
- resendOfferEmail($submission_id, $reason, $expiry_days)  // Resend with new token
- canResendOffer($submission_id)  // Check if resend is allowed
- cancelOffer($submission_id)  // Cancel/revoke offer
```

---

### Phase 2: Create Document Generation Controller

#### Step 2.1: Create Controller
**File:** `src/Controller/DocumentGenerationController.php`

**Routes to Add:**
```yaml
# ==================================================
# OFFER LETTER ROUTES (Admin Side)
# ==================================================

# Generate Offer Letter
avt_internship.generate_offer_letter:
  path: '/dean/submission/{submission_id}/generate-offer'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::generateOfferLetter'
    _title: 'Generate Offer Letter'
  requirements:
    _role: 'dean_sa'
  methods: [GET, POST]

# Send Offer Letter Email
avt_internship.send_offer_letter:
  path: '/dean/submission/{submission_id}/send-offer'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::sendOfferLetter'
    _title: 'Send Offer Letter'
  requirements:
    _role: 'dean_sa'
  methods: [GET, POST]

# Resend Offer Letter
avt_internship.resend_offer_letter:
  path: '/dean/submission/{submission_id}/resend-offer'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::resendOfferLetter'
    _title: 'Resend Offer Letter'
  requirements:
    _role: 'dean_sa'
  methods: [GET]

# Download Offer Letter
avt_internship.download_offer_letter:
  path: '/dean/submission/{submission_id}/download-offer'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::downloadOfferLetter'
    _title: 'Download Offer Letter'
  requirements:
    _role: 'dean_sa+faculty+authenticated'
  methods: [GET]

# Preview Offer Letter
avt_internship.preview_offer_letter:
  path: '/dean/submission/{submission_id}/preview-offer'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::previewOfferLetter'
    _title: 'Preview Offer Letter'
  requirements:
    _role: 'dean_sa'
  methods: [GET]

# Offer Manager Dashboard
avt_internship.offer_manager:
  path: '/dean/offers/manager'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::offerManager'
    _title: 'Offer Letter Manager'
  requirements:
    _role: 'dean_sa'
  methods: [GET]

# ==================================================
# OFFER ACCEPTANCE ROUTES (Student Side - Public)
# ==================================================

# Student Offer Acceptance Page
avt_internship.offer_acceptance:
  path: '/internship/offer/{token}'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\OfferAcceptanceController::offerAcceptancePage'
    _title: 'Internship Offer'
  requirements:
    _access: 'TRUE'
  methods: [GET]

# Accept Offer Action
avt_internship.offer_accept:
  path: '/internship/offer/{token}/accept'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\OfferAcceptanceController::acceptOffer'
    _title: 'Accept Offer'
  requirements:
    _access: 'TRUE'
  methods: [POST]

# Reject Offer Action
avt_internship.offer_reject:
  path: '/internship/offer/{token}/reject'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\OfferAcceptanceController::rejectOffer'
    _title: 'Reject Offer'
  requirements:
    _access: 'TRUE'
  methods: [POST]

# Offer Thank You Page
avt_internship.offer_thank_you:
  path: '/internship/offer/thank-you'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\OfferAcceptanceController::thankYouPage'
    _title: 'Thank You'
  requirements:
    _access: 'TRUE'
  methods: [GET]

# ==================================================
# CERTIFICATE ROUTES
# ==================================================

# Generate Certificate
avt_internship.generate_certificate:
  path: '/dean/submission/{submission_id}/generate-certificate'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::generateCertificate'
    _title: 'Generate Completion Certificate'
  requirements:
    _role: 'dean_sa'
  methods: [GET, POST]

# Send Certificate Email
avt_internship.send_certificate:
  path: '/dean/submission/{submission_id}/send-certificate'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::sendCertificate'
    _title: 'Send Certificate'
  requirements:
    _role: 'dean_sa'
  methods: [GET]

# Download Certificate (Student Access)
avt_internship.download_certificate:
  path: '/internship/certificate/{token}'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\OfferAcceptanceController::downloadCertificate'
    _title: 'Download Certificate'
  requirements:
    _access: 'TRUE'
  methods: [GET]

# ==================================================
# BULK OPERATIONS
# ==================================================

# Bulk Document Generation
avt_internship.bulk_document_generation:
  path: '/dean/documents/bulk-generate'
  defaults:
    _form: '\Drupal\avt_internship\Form\BulkDocumentGenerationForm'
    _title: 'Bulk Document Generation'
  requirements:
    _role: 'dean_sa'
  methods: [GET, POST]
```

---

### Phase 3: Enhance Dean Applications Listing Page

#### Current Page:
`/dean/webform/application_for_phd_visiting/applications`

#### Enhancements Needed:

##### 3.1: Add Offer Status and Document Action Columns
```php
// In DeanDashboardController::deanWebformApplications()

// Add new columns to table header
$output .= '<th>Offer Status</th>';
$output .= '<th>Documents</th>';

// In table body, add offer status tracking
$output .= '<td class="offer-status-cell">';

// Get offer details from database
$offer_data = $this->offerManagementService->getOfferStatus($sid);

if ($offer_data) {
  $offer_status = $offer_data['status'];
  $expires_at = $offer_data['expires_at'];
  $time_left = $expires_at - time();
  $hours_left = max(0, round($time_left / 3600));
  
  switch ($offer_status) {
    case 'sent':
      $badge_class = 'warning';
      $icon = '📧';
      $label = 'Sent - Awaiting Response';
      if ($time_left > 0) {
        $label .= ' (' . $hours_left . 'h left)';
      } else {
        $badge_class = 'danger';
        $icon = '⏰';
        $label = 'Expired';
      }
      break;
    case 'accepted':
      $badge_class = 'success';
      $icon = '✅';
      $label = 'Accepted';
      break;
    case 'rejected':
      $badge_class = 'danger';
      $icon = '❌';
      $label = 'Rejected';
      break;
    case 'expired':
      $badge_class = 'secondary';
      $icon = '⏰';
      $label = 'Expired';
      break;
    default:
      $badge_class = 'secondary';
      $icon = '📄';
      $label = 'Not Sent';
  }
  
  $output .= '<span class="badge bg-' . $badge_class . '">' . $icon . ' ' . $label . '</span>';
} else {
  $output .= '<span class="badge bg-secondary">📄 No Offer</span>';
}

$output .= '</td>';

// Add document actions column
$output .= '<td class="document-actions">';
$output .= '<div class="btn-group-vertical btn-group-sm" role="group">';

// Offer Letter Actions
if ($faculty_status === 'accept' || $faculty_status === 'approved') {
  if ($offer_data && $offer_data['file_id']) {
    // Offer generated
    $output .= '<a href="/dean/submission/' . $sid . '/download-offer" class="btn btn-sm btn-success" title="Download Offer Letter">';
    $output .= '<i class="bi bi-file-earmark-pdf"></i> Download</a>';
    
    // Send/Resend button based on status
    if (!$offer_data['sent_at'] || $offer_data['status'] === 'expired') {
      $output .= '<a href="/dean/submission/' . $sid . '/send-offer" class="btn btn-sm btn-primary" title="Send Offer Email">';
      $output .= '<i class="bi bi-envelope"></i> Send Offer</a>';
    } else {
      $output .= '<a href="/dean/submission/' . $sid . '/resend-offer" class="btn btn-sm btn-outline-secondary" title="Resend Offer Email">';
      $output .= '<i class="bi bi-envelope-arrow-up"></i> Resend</a>';
    }
  } else {
    // No offer generated yet
    $output .= '<a href="/dean/submission/' . $sid . '/generate-offer" class="btn btn-sm btn-outline-primary" title="Generate Offer Letter">';
    $output .= '<i class="bi bi-plus-circle"></i> Generate Offer</a>';
  }
}

// Mark as Joined (only if offer accepted)
if ($offer_data && $offer_data['status'] === 'accepted' && $data['application_status'] !== 'joined') {
  $output .= '<a href="/dean/submission/' . $sid . '/mark-joined" class="btn btn-sm btn-info" title="Mark as Joined">';
  $output .= '<i class="bi bi-person-check"></i> Mark Joined</a>';
}

// Certificate Generation (only for completed internships)
if ($data['application_status'] === 'completed') {
  $cert_data = $this->documentService->getDocument($sid, 'certificate');
  if ($cert_data) {
    $output .= '<a href="/dean/submission/' . $sid . '/download-certificate" class="btn btn-sm btn-warning" title="Download Certificate">';
    $output .= '<i class="bi bi-award"></i> Certificate</a>';
    
    $output .= '<a href="/dean/submission/' . $sid . '/send-certificate" class="btn btn-sm btn-outline-warning" title="Send Certificate Email">';
    $output .= '<i class="bi bi-envelope"></i> Send Cert</a>';
  } else {
    $output .= '<a href="/dean/submission/' . $sid . '/generate-certificate" class="btn btn-sm btn-outline-warning" title="Generate Certificate">';
    $output .= '<i class="bi bi-plus-circle"></i> Generate Cert</a>';
  }
}

$output .= '</div></td>';
```

##### 3.2: Add Bulk Action Toolbar
```php
// At the top of the applications table
$output .= '<div class="bulk-actions-toolbar mb-3">';
$output .= '<div class="d-flex justify-content-between align-items-center">';
$output .= '<div class="bulk-actions-left">';
$output .= '<button class="btn btn-sm btn-primary" id="select-all">Select All</button>';
$output .= '<button class="btn btn-sm btn-secondary" id="deselect-all">Deselect All</button>';
$output .= '</div>';
$output .= '<div class="bulk-actions-right">';
$output .= '<select class="form-select form-select-sm d-inline-block w-auto me-2" id="bulk-action">';
$output .= '<option value="">-- Bulk Action --</option>';
$output .= '<option value="generate_offers">Generate Offer Letters</option>';
$output .= '<option value="generate_reports">Generate Progress Reports</option>';
$output .= '<option value="generate_certificates">Generate Certificates</option>';
$output .= '<option value="send_emails">Send Email Notifications</option>';
$output .= '</select>';
$output .= '<button class="btn btn-sm btn-success" id="execute-bulk-action">Execute</button>';
$output .= '</div>';
$output .= '</div>';
$output .= '</div>';
```

##### 3.3: Add Filter/Status Tabs (Enhanced)
```php
// Add status-based filtering tabs with offer status
$output .= '<ul class="nav nav-tabs mb-3" role="tablist">';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'all' ? 'active' : '') . '" href="?status=all">All (' . $total_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'approved' ? 'active' : '') . '" href="?status=approved">✅ Approved (' . $approved_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'offer_pending' ? 'active' : '') . '" href="?status=offer_pending">📄 Pending Offer (' . $offer_pending_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'offer_sent' ? 'active' : '') . '" href="?status=offer_sent">📧 Offer Sent (' . $offer_sent_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'offer_accepted' ? 'active' : '') . '" href="?status=offer_accepted">✅ Accepted (' . $offer_accepted_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'offer_rejected' ? 'active' : '') . '" href="?status=offer_rejected">❌ Rejected (' . $offer_rejected_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'offer_expired' ? 'active' : '') . '" href="?status=offer_expired">⏰ Expired (' . $offer_expired_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'joined' ? 'active' : '') . '" href="?status=joined">🎓 Joined (' . $joined_count . ')</a></li>';
$output .= '<li class="nav-item"><a class="nav-link ' . ($filter === 'completed' ? 'active' : '') . '" href="?status=completed">🏆 Completed (' . $completed_count . ')</a></li>';
$output .= '</ul>';
```

---

### Phase 4: Database Schema for Document & Offer Tracking

#### Table 1: Documents Table
```sql
CREATE TABLE `avt_internship_documents` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `submission_id` INT UNSIGNED NOT NULL,
  `document_type` VARCHAR(50) NOT NULL COMMENT 'offer_letter, certificate',
  `file_id` INT UNSIGNED NULL COMMENT 'Reference to file_managed table',
  `document_number` VARCHAR(100) NULL COMMENT 'Unique document number (IIST/INTERN/2025/001)',
  `generated_by` INT UNSIGNED NOT NULL COMMENT 'User ID who generated',
  `generated_at` INT UNSIGNED NOT NULL COMMENT 'Timestamp',
  `sent_at` INT UNSIGNED NULL COMMENT 'Email sent timestamp',
  `metadata` LONGTEXT NULL COMMENT 'JSON metadata',
  INDEX `idx_submission` (`submission_id`),
  INDEX `idx_type` (`document_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Table 2: Offer Acceptance Tracking Table
```sql
CREATE TABLE `avt_internship_offer_tracking` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `submission_id` INT UNSIGNED NOT NULL,
  `document_id` INT UNSIGNED NOT NULL COMMENT 'Reference to avt_internship_documents',
  `offer_token` VARCHAR(64) NOT NULL UNIQUE COMMENT 'Secure token for acceptance link',
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, sent, accepted, rejected, expired, cancelled',
  `sent_at` INT UNSIGNED NULL COMMENT 'When offer email was sent',
  `expires_at` INT UNSIGNED NOT NULL COMMENT 'Token expiration timestamp',
  `responded_at` INT UNSIGNED NULL COMMENT 'When student responded',
  `response_type` VARCHAR(20) NULL COMMENT 'accept, reject',
  `rejection_reason` TEXT NULL COMMENT 'Optional reason for rejection',
  `acceptance_ip` VARCHAR(45) NULL COMMENT 'IP address of response',
  `reminder_sent_count` TINYINT DEFAULT 0 COMMENT 'Number of reminder emails sent',
  `last_reminder_at` INT UNSIGNED NULL,
  `resend_count` TINYINT DEFAULT 0 COMMENT 'Number of times offer was resent (max 3)',
  `resend_reason` VARCHAR(100) NULL COMMENT 'Reason for last resend: expired, not_received, student_request, etc.',
  `last_resent_at` INT UNSIGNED NULL COMMENT 'Timestamp of last resend',
  INDEX `idx_submission` (`submission_id`),
  INDEX `idx_token` (`offer_token`),
  INDEX `idx_status` (`status`),
  INDEX `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Install Schema
```php
// In avt_internship.install

/**
 * Implements hook_schema().
 */
function avt_internship_schema() {
  $schema['avt_internship_documents'] = [
    'description' => 'Stores generated document information',
    'fields' => [
      'id' => [
        'type' => 'serial',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'submission_id' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'document_type' => [
        'type' => 'varchar',
        'length' => 50,
        'not null' => TRUE,
      ],
      // ... rest of fields
    ],
    'primary key' => ['id'],
    'indexes' => [
      'submission_id' => ['submission_id'],
      'document_type' => ['document_type'],
    ],
  ];
  
  return $schema;
}
```

---

### Phase 5: Document Templates

#### 5.1: Offer Letter Template
**File:** `templates/documents/offer-letter.html.twig`

```twig
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .header { text-align: center; margin-bottom: 30px; }
    .logo { max-width: 150px; }
    .content { line-height: 1.6; }
    .signature { margin-top: 50px; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    td { padding: 8px; }
    .label { font-weight: bold; width: 40%; }
  </style>
</head>
<body>
  <div class="header">
    <img src="{{ logo_url }}" class="logo" alt="IIST Logo">
    <h2>Indian Institute of Space Science and Technology</h2>
    <p>Thiruvananthapuram, Kerala, India</p>
  </div>

  <div class="content">
    <p><strong>Date:</strong> {{ offer_date|date('F d, Y') }}</p>
    <p><strong>Offer Letter No:</strong> {{ offer_number }}</p>
    
    <p>Dear {{ student_name }},</p>
    
    <p>We are pleased to inform you that you have been selected for the <strong>{{ internship_type }}</strong> at the Indian Institute of Space Science and Technology (IIST).</p>
    
    <h3>Internship Details:</h3>
    <table border="1">
      <tr>
        <td class="label">Student Name</td>
        <td>{{ student_name }}</td>
      </tr>
      <tr>
        <td class="label">Program</td>
        <td>{{ programme }}</td>
      </tr>
      <tr>
        <td class="label">Institution</td>
        <td>{{ institution }}</td>
      </tr>
      <tr>
        <td class="label">Supervisor</td>
        <td>{{ faculty_name }}</td>
      </tr>
      <tr>
        <td class="label">Department</td>
        <td>{{ department }}</td>
      </tr>
      <tr>
        <td class="label">Duration</td>
        <td>{{ start_date|date('F d, Y') }} to {{ end_date|date('F d, Y') }}</td>
      </tr>
      <tr>
        <td class="label">Stipend (if applicable)</td>
        <td>{{ stipend|default('As per IIST guidelines') }}</td>
      </tr>
    </table>
    
    <h3>Terms and Conditions:</h3>
    <ol>
      <li>You must report to the institute on or before {{ joining_date|date('F d, Y') }}.</li>
      <li>This offer is subject to verification of documents and approval from your parent institution.</li>
      <li>You are required to maintain discipline and follow IIST guidelines throughout the internship.</li>
      <li>Please confirm your acceptance by {{ response_deadline|date('F d, Y') }}.</li>
    </ol>
    
    <h3>Required Documents:</h3>
    <ul>
      <li>No Objection Certificate (NOC) from your institution</li>
      <li>Copy of ID proof</li>
      <li>Latest academic transcripts</li>
      <li>Medical fitness certificate</li>
    </ul>
    
    <p>We look forward to your positive response and a successful internship at IIST.</p>
    
    <div class="signature">
      <p><strong>Dr. [Dean Name]</strong><br>
      Dean (Student Affairs)<br>
      Indian Institute of Space Science and Technology</p>
    </div>
  </div>
</body>
</html>
```

#### 5.2: Student Offer Acceptance Page Template
**File:** `templates/documents/offer-acceptance-page.html.twig`

```twig
{# Student-facing offer acceptance page #}
<div class="offer-acceptance-container">
  {% if offer.status == 'expired' %}
    {# Expired Offer #}
    <div class="alert alert-danger text-center">
      <i class="bi bi-clock-history fs-1"></i>
      <h2 class="mt-3">Offer Link Expired</h2>
      <p>This offer letter link expired on {{ offer.expires_at|date('F d, Y \\a\\t h:i A') }}.</p>
      <p>Please contact the Dean's office at <a href="mailto:dean@iist.ac.in">dean@iist.ac.in</a> if you still wish to accept this offer.</p>
    </div>
  {% elseif offer.status == 'accepted' %}
    {# Already Accepted #}
    <div class="alert alert-success text-center">
      <i class="bi bi-check-circle fs-1"></i>
      <h2 class="mt-3">Offer Already Accepted</h2>
      <p>You have already accepted this offer on {{ offer.responded_at|date('F d, Y \\a\\t h:i A') }}.</p>
      <p>You will receive joining instructions via email shortly.</p>
    </div>
  {% elseif offer.status == 'rejected' %}
    {# Already Rejected #}
    <div class="alert alert-warning text-center">
      <i class="bi bi-x-circle fs-1"></i>
      <h2 class="mt-3">Offer Declined</h2>
      <p>You declined this offer on {{ offer.responded_at|date('F d, Y \\a\\t h:i A') }}.</p>
      <p>Thank you for your response.</p>
    </div>
  {% else %}
    {# Active Offer - Allow Response #}
    <div class="card shadow-lg">
      <div class="card-header bg-primary text-white text-center py-4">
        <img src="{{ logo_url }}" alt="IIST Logo" class="mb-3" style="max-width: 100px;">
        <h2>🎓 Internship Offer Letter</h2>
        <p class="mb-0">Indian Institute of Space Science and Technology</p>
      </div>
      
      <div class="card-body p-4">
        <div class="alert alert-info">
          <i class="bi bi-clock"></i> <strong>Response Required By:</strong> {{ offer.expires_at|date('F d, Y \\a\\t h:i A') }}
          <br>
          <small>Time Remaining: {{ time_remaining }}</small>
        </div>
        
        <h4>Dear {{ student_name }},</h4>
        <p>Congratulations! You have been selected for the <strong>{{ internship_type }}</strong> at IIST.</p>
        
        <table class="table table-bordered mt-3">
          <tr>
            <th width="35%">Student Name</th>
            <td>{{ student_name }}</td>
          </tr>
          <tr>
            <th>Program</th>
            <td>{{ programme }}</td>
          </tr>
          <tr>
            <th>Institution</th>
            <td>{{ institution }}</td>
          </tr>
          <tr>
            <th>Supervisor</th>
            <td>{{ faculty_name }}</td>
          </tr>
          <tr>
            <th>Department</th>
            <td>{{ department }}</td>
          </tr>
          <tr>
            <th>Duration</th>
            <td>{{ start_date|date('F d, Y') }} to {{ end_date|date('F d, Y') }}</td>
          </tr>
          <tr>
            <th>Offer Number</th>
            <td>{{ offer_number }}</td>
          </tr>
        </table>
        
        <div class="mt-4">
          <a href="{{ offer_pdf_url }}" class="btn btn-outline-primary" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> Download Complete Offer Letter (PDF)
          </a>
        </div>
        
        <hr class="my-4">
        
        <h5>⚠️ Important Instructions:</h5>
        <ul>
          <li>Please respond to this offer by {{ offer.expires_at|date('F d, Y') }}</li>
          <li>If you accept, you will receive joining instructions via email</li>
          <li>You must submit No Objection Certificate (NOC) from your institution</li>
          <li>Report to IIST on or before the joining date</li>
        </ul>
        
        <div class="alert alert-warning mt-4">
          <i class="bi bi-exclamation-triangle"></i> <strong>Note:</strong> This link will expire automatically after the response deadline. Please respond promptly.
        </div>
      </div>
      
      <div class="card-footer bg-light p-4">
        <h5 class="text-center mb-3">Your Response</h5>
        <p class="text-center text-muted">Please confirm your decision below:</p>
        
        <div class="row g-3">
          <div class="col-md-6">
            <form method="POST" action="/internship/offer/{{ offer.offer_token }}/accept" id="accept-form">
              {{ csrf_token }}
              <button type="submit" class="btn btn-success btn-lg w-100" onclick="return confirm('Are you sure you want to ACCEPT this offer? This action cannot be undone.');">
                <i class="bi bi-check-circle"></i> ✅ Accept Offer
              </button>
            </form>
          </div>
          <div class="col-md-6">
            <button type="button" class="btn btn-danger btn-lg w-100" data-bs-toggle="modal" data-bs-target="#rejectModal">
              <i class="bi bi-x-circle"></i> ❌ Decline Offer
            </button>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form method="POST" action="/internship/offer/{{ offer.offer_token }}/reject">
            {{ csrf_token }}
            <div class="modal-header bg-danger text-white">
              <h5 class="modal-title">Decline Offer</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <p>We're sorry to see you decline this offer. Would you like to share a reason? (Optional)</p>
              <div class="mb-3">
                <label for="rejection_reason" class="form-label">Reason for Declining:</label>
                <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="4" 
                  placeholder="E.g., Accepted another offer, Personal reasons, etc."></textarea>
              </div>
              <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> This action cannot be undone.
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-danger">Confirm Decline</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  {% endif %}
</div>
```

#### 5.3: Completion Certificate Template
**File:** `templates/documents/completion-certificate.html.twig`

```twig
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    @page { size: A4 landscape; margin: 0; }
    body { 
      font-family: 'Georgia', serif; 
      margin: 0;
      padding: 60px;
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      position: relative;
      min-height: 100vh;
    }
    .certificate {
      background: white;
      padding: 60px;
      border: 20px solid #0066cc;
      border-image: linear-gradient(45deg, #0066cc, #0099cc) 1;
      position: relative;
    }
    .header {
      text-align: center;
      margin-bottom: 40px;
    }
    .logo {
      max-width: 120px;
      margin-bottom: 20px;
    }
    h1 {
      color: #0066cc;
      font-size: 48px;
      margin: 20px 0;
      font-weight: bold;
      letter-spacing: 2px;
    }
    .subtitle {
      font-size: 18px;
      color: #666;
      margin: 10px 0;
    }
    .body {
      text-align: center;
      line-height: 2;
      font-size: 18px;
      margin: 40px 0;
    }
    .student-name {
      font-size: 36px;
      font-weight: bold;
      color: #0066cc;
      margin: 20px 0;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    .details {
      font-size: 16px;
      margin: 30px 0;
    }
    .signatures {
      display: flex;
      justify-content: space-around;
      margin-top: 60px;
    }
    .signature-block {
      text-align: center;
    }
    .signature-line {
      border-top: 2px solid #333;
      width: 200px;
      margin: 10px auto;
    }
    .watermark {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%) rotate(-45deg);
      font-size: 100px;
      color: rgba(0, 102, 204, 0.05);
      font-weight: bold;
      z-index: 0;
    }
  </style>
</head>
<body>
  <div class="watermark">IIST</div>
  <div class="certificate">
    <div class="header">
      <img src="{{ logo_url }}" class="logo" alt="IIST Logo">
      <h1>CERTIFICATE OF COMPLETION</h1>
      <p class="subtitle">Indian Institute of Space Science and Technology</p>
      <p class="subtitle">Thiruvananthapuram, Kerala, India</p>
    </div>

    <div class="body">
      <p>This is to certify that</p>
      
      <div class="student-name">{{ student_name }}</div>
      
      <p>from <strong>{{ institution }}</strong></p>
      
      <p>has successfully completed the <strong>{{ internship_type }}</strong></p>
      
      <p>under the guidance of <strong>{{ faculty_name }}</strong>, {{ department }}</p>
      
      <div class="details">
        <p>Period: {{ start_date|date('F d, Y') }} to {{ end_date|date('F d, Y') }}</p>
        <p>Project Title: <strong>{{ project_title|default('As assigned') }}</strong></p>
        <p>Certificate No: <strong>{{ certificate_number }}</strong></p>
        <p>Date of Issue: <strong>{{ issue_date|date('F d, Y') }}</strong></p>
      </div>
      
      <p style="margin-top: 30px; font-size: 14px; font-style: italic;">
        The intern has demonstrated excellent performance and successfully completed all assigned tasks during the internship period.
      </p>
    </div>

    <div class="signatures">
      <div class="signature-block">
        <div class="signature-line"></div>
        <p><strong>{{ faculty_name }}</strong></p>
        <p>Supervisor</p>
      </div>
      
      <div class="signature-block">
        <div class="signature-line"></div>
        <p><strong>Dean (Student Affairs)</strong></p>
        <p>IIST</p>
      </div>
    </div>
  </div>
</body>
</html>
```

---

### Phase 6: Complete Offer Acceptance Workflow

#### 6.1: Offer Letter Email Template
```html
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
    .content { background: #f9f9f9; padding: 30px; }
    .button { display: inline-block; padding: 15px 40px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
    .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    td { padding: 10px; border: 1px solid #ddd; }
    th { background: #667eea; color: white; padding: 10px; text-align: left; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>🎓 Congratulations!</h1>
      <p>Internship Offer from IIST</p>
    </div>
    
    <div class="content">
      <p>Dear <strong>{{ student_name }}</strong>,</p>
      
      <p>We are delighted to inform you that you have been <strong>selected</strong> for the 
      <strong>{{ internship_type }}</strong> at the Indian Institute of Space Science and Technology (IIST).</p>
      
      <table>
        <tr>
          <th colspan="2">Offer Details</th>
        </tr>
        <tr>
          <td><strong>Offer Number:</strong></td>
          <td>{{ offer_number }}</td>
        </tr>
        <tr>
          <td><strong>Program:</strong></td>
          <td>{{ programme }}</td>
        </tr>
        <tr>
          <td><strong>Supervisor:</strong></td>
          <td>{{ faculty_name }}</td>
        </tr>
        <tr>
          <td><strong>Duration:</strong></td>
          <td>{{ start_date }} to {{ end_date }}</td>
        </tr>
        <tr>
          <td><strong>Response Deadline:</strong></td>
          <td><strong style="color: #dc3545;">{{ response_deadline }}</strong></td>
        </tr>
      </table>
      
      <div class="warning">
        <strong>⚠️ Action Required:</strong><br>
        Please respond to this offer by <strong>{{ response_deadline }}</strong>. 
        The offer link will expire automatically after this date.
      </div>
      
      <div style="text-align: center;">
        <a href="{{ acceptance_url }}" class="button">
          ✅ View & Respond to Offer
        </a>
      </div>
      
      <p><strong>What's Next?</strong></p>
      <ul>
        <li>Click the button above to view your complete offer letter</li>
        <li>Review all terms and conditions carefully</li>
        <li>Accept or decline the offer before the deadline</li>
        <li>If accepted, you'll receive joining instructions</li>
      </ul>
      
      <p><strong>Important Documents Required (if you accept):</strong></p>
      <ul>
        <li>No Objection Certificate (NOC) from your institution</li>
        <li>Copy of ID proof</li>
        <li>Medical fitness certificate</li>
        <li>Latest academic transcripts</li>
      </ul>
      
      <hr>
      
      <p style="font-size: 12px; color: #666;">
        <strong>Need Help?</strong><br>
        Contact: Dean's Office<br>
        Email: dean@iist.ac.in<br>
        Phone: +91-XXX-XXX-XXXX<br><br>
        
        <em>This is an automated email. Please do not reply to this address.</em>
      </p>
    </div>
  </div>
</body>
</html>
```

#### 6.2: Cron Job for Expired Offers
```php
// File: src/Cron/OfferExpiryCheck.php

/**
 * Cron job to check and mark expired offers
 * Runs daily to check for expired offer tokens
 */
class OfferExpiryCheck {
  
  /**
   * Runs every 6 hours to check for expired offers
   */
  public function checkExpiredOffers() {
    $database = \Drupal::database();
    $current_time = time();
    
    // Find offers that are sent but expired
    $query = $database->select('avt_internship_offer_tracking', 'o')
      ->fields('o', ['id', 'submission_id', 'offer_token'])
      ->condition('status', 'sent')
      ->condition('expires_at', $current_time, '<');
    
    $expired_offers = $query->execute()->fetchAll();
    
    foreach ($expired_offers as $offer) {
      // Update offer status to expired
      $database->update('avt_internship_offer_tracking')
        ->fields(['status' => 'expired'])
        ->condition('id', $offer->id)
        ->execute();
      
      // Update submission status
      $submission = \Drupal::entityTypeManager()
        ->getStorage('webform_submission')
        ->load($offer->submission_id);
      
      if ($submission) {
        $data = $submission->getData();
        $data['offer_status'] = 'expired';
        $data['application_status'] = 'offer_expired';
        $submission->setData($data);
        $submission->save();
        
        // Log the expiry
        \Drupal::logger('avt_internship')->notice(
          'Offer expired for submission @sid (Token: @token)', 
          ['@sid' => $offer->submission_id, '@token' => $offer->offer_token]
        );
      }
    }
    
    return count($expired_offers);
  }
  
  /**
   * Send reminder emails 3 days before expiry
   */
  public function sendExpiryReminders() {
    $database = \Drupal::database();
    $current_time = time();
    $three_days_later = $current_time + (3 * 24 * 60 * 60);
    
    // Find offers expiring in 3 days that haven't been reminded
    $query = $database->select('avt_internship_offer_tracking', 'o')
      ->fields('o')
      ->condition('status', 'sent')
      ->condition('expires_at', [$three_days_later - 3600, $three_days_later + 3600], 'BETWEEN')
      ->condition('reminder_sent_count', 0);
    
    $offers_to_remind = $query->execute()->fetchAll();
    
    foreach ($offers_to_remind as $offer) {
      // Send reminder email
      $this->sendReminderEmail($offer);
      
      // Update reminder count
      $database->update('avt_internship_offer_tracking')
        ->fields([
          'reminder_sent_count' => 1,
          'last_reminder_at' => $current_time,
        ])
        ->condition('id', $offer->id)
        ->execute();
    }
    
    return count($offers_to_remind);
  }
}
```

#### 6.3: Automatic Status Updates
```php
// No automatic generation - Manual workflow for better control

/**
 * Workflow Steps:
 * 
 * 1. Dean approves application (faculty_review_status = 'accept')
 * 2. Dean manually generates offer letter PDF
 * 3. Dean reviews and sends offer email (with expiry date selection)
 * 4. System creates secure token and sends email to student
 * 5. Student clicks link and accepts/rejects
 * 6. If accepted: Dean marks as "Joined" when student reports
 * 7. If rejected: Automatically moved to rejected list
 * 8. If expired: Cron job marks as expired, admin can resend
 * 9. After completion: Dean generates certificate
 * 10. Certificate sent via email to student
 */
```

---

## 🎨 UI/UX Enhancements for Listing Page

### Enhanced Table Layout with Offer Status Tracking
```
+------------------------------------------------------------------------------------------------------------------+
| Bulk Actions: [Select All] [Deselect All]  |  Action: [Generate Offers ▼] [Execute]                            |
+------------------------------------------------------------------------------------------------------------------+
| Tabs: [All (45)] [✅ Approved (12)] [📄 Pending Offer (8)] [📧 Sent (5)] [✅ Accepted (3)] [❌ Rejected (2)]   |
|       [⏰ Expired (1)] [🎓 Joined (15)] [🏆 Completed (10)]                                                      |
+------------------------------------------------------------------------------------------------------------------+
| Search: [____________________]  Sort: [Date ▼]  Filter: [Offer Status ▼] [Faculty ▼]  Export: [📥 CSV]        |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | #  | Student  | Email        | Faculty Review | Offer Status      | Date   | Documents      | Actions       |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | 69 | Student6 | s6@email.com | ✅ Accepted    | 📄 Not Generated  | Nov 22 | -              |               |
|   |    |          |              |                |                   |        |                | [📄 Generate] |
|   |    |          |              |                |                   |        |                | [👁️ Review]  |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | 68 | Student5 | s5@email.com | ✅ Accepted    | 📧 Sent (48h left)| Nov 20 | [📥 Offer PDF] |               |
|   |    |          |              |                | Resent: 0/3       |        |                | [📤 Resend]   |
|   |    |          |              |                |                   |        |                | [🚫 Cancel]   |
|   |    |          |              |                |                   |        |                | [👁️ Review]  |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | 67 | Student4 | s4@email.com | ✅ Accepted    | ✅ Accepted       | Nov 18 | [📥 Offer PDF] |               |
|   |    |          |              |                | (Nov 21, 2:30 PM) |        |                | [🎓 Mark Join]|
|   |    |          |              |                |                   |        |                | [👁️ Review]  |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | 66 | Student3 | s3@email.com | ✅ Accepted    | ❌ Rejected       | Nov 15 | [📥 Offer PDF] |               |
|   |    |          |              |                | (Nov 19, 5:45 PM) |        |                | [👁️ Review]  |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | 65 | Student2 | s2@email.com | ✅ Accepted    | ⏰ Expired        | Nov 10 | [📥 Offer PDF] |               |
|   |    |          |              |                | (Expired Nov 25)  |        |                | [📤 Resend]   |
|   |    |          |              |                | Resent: 1/3       |        |                | [🚫 Cancel]   |
|   |    |          |              |                |                   |        |                | [👁️ Review]  |
+------------------------------------------------------------------------------------------------------------------+
| ☐ | 64 | Student1 | s1@email.com | ✅ Accepted    | ⏰ Expired        | Nov 05 | [📥 Offer PDF] |               |
|   |    |          |              |                | (Expired Nov 20)  |        |                | ⚠️ Limit      |
|   |    |          |              |                | Resent: 3/3 MAX   |        |                | [📞 Contact]  |
|   |    |          |              |                |                   |        |                | [👁️ Review]  |
+------------------------------------------------------------------------------------------------------------------+
```

### Resend Button States & Conditions:

```
┌─────────────────────────────────────────────────────────────────────┐
│                   RESEND BUTTON STATE LOGIC                         │
└─────────────────────────────────────────────────────────────────────┘

Condition 1: Offer Status = "Sent" (Not Yet Responded)
├─ Show: [📤 Resend] button (Orange/Warning color)
├─ Tooltip: "Resend offer (Student hasn't responded yet)"
├─ Enabled: Yes (if resend_count < 3)
└─ Click Action: Opens resend modal with reason "not_received"

Condition 2: Offer Status = "Expired" (No Response)
├─ Show: [📤 Resend] button (Red color)
├─ Tooltip: "Resend expired offer"
├─ Enabled: Yes (if resend_count < 3)
├─ Badge: "⏰ Expired" in red
└─ Click Action: Opens resend modal with reason "expired"

Condition 3: Resend Count = 1 or 2
├─ Show: Resend counter below offer status
├─ Display: "Resent: 1/3" or "Resent: 2/3"
├─ Color: Warning yellow
├─ Tooltip: "X resend(s) used, Y remaining"
└─ Still allows resend

Condition 4: Resend Count = 3 (Maximum Reached)
├─ Show: ⚠️ Limit badge
├─ Display: "Resent: 3/3 MAX"
├─ Color: Danger red
├─ Button: Disabled or replaced with [📞 Contact] button
├─ Tooltip: "Maximum resend limit reached. Contact student directly."
└─ Action: Cannot resend via system

Condition 5: Offer Status = "Accepted"
├─ No resend button shown
├─ Show: [🎓 Mark as Joined] button
└─ Cannot resend accepted offers

Condition 6: Offer Status = "Rejected"
├─ No resend button shown
├─ Show: Rejection reason (if provided)
└─ Cannot resend rejected offers

Condition 7: Offer Status = "Cancelled"
├─ No resend button shown
├─ Display: "🚫 Cancelled" badge
├─ Option: Generate new offer (resets resend count)
└─ Cannot resend cancelled offers
```

### Resend Button Visual Design:

```css
/* Resend Button Styles */
.btn-resend {
  background: #ff9800;
  color: white;
  border: none;
  padding: 6px 12px;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.3s;
}

.btn-resend:hover {
  background: #f57c00;
  box-shadow: 0 2px 8px rgba(255, 152, 0, 0.4);
}

.btn-resend:disabled {
  background: #ccc;
  cursor: not-allowed;
  opacity: 0.6;
}

.resend-counter {
  font-size: 11px;
  color: #ff9800;
  display: block;
  margin-top: 4px;
}

.resend-counter.max-reached {
  color: #f44336;
  font-weight: bold;
}

.resend-limit-badge {
  background: #f44336;
  color: white;
  padding: 4px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: bold;
}
```

---

## 📊 Document Manager Dashboard

### Dedicated Route: `/dean/documents/manager`

#### Features:
1. **Document Statistics**
   - Total documents generated
   - Documents by type
   - Documents pending generation

2. **Recent Documents**
   - Last 20 generated documents
   - Quick preview/download links

3. **Bulk Operations**
   - Generate missing offer letters
   - Regenerate certificates
   - Bulk email sending

4. **Document Templates Management**
   - Edit template content
   - Preview before generation
   - Version control

---

## 🔒 Access Control

### Permissions Matrix:
```
Document Type       | Generate | Download | Send Email | View
--------------------|----------|----------|------------|------
Offer Letter        | Dean SA  | All      | Dean SA    | All
Progress Report     | Faculty  | Faculty  | Faculty    | Faculty, Dean
Completion Cert     | Dean SA  | All      | Dean SA    | All
```

---

## 📧 Email Integration

### Automatic Emails:
1. **Offer Letter Email**
   - Trigger: After offer letter generation
   - Attachment: PDF offer letter
   - Template: Professional HTML email

2. **Certificate Email**
   - Trigger: After certificate generation
   - Attachment: PDF certificate
   - Template: Congratulations message

---

## 🚀 Implementation Priority

### Priority 1 (Week 1):
1. ✅ Install Entity Print and PDF library
2. ✅ Create DocumentGenerationService
3. ✅ Create basic offer letter template
4. ✅ Add document generation routes
5. ✅ Enhance listing page with document column

### Priority 2 (Week 2):
1. ✅ Create DocumentGenerationController
2. ✅ Add certificate template
3. ✅ Add progress report template
4. ✅ Implement document tracking database
5. ✅ Add bulk generation functionality

### Priority 3 (Week 3):
1. ✅ Document manager dashboard
2. ✅ Email automation
3. ✅ Template customization UI
4. ✅ Document versioning
5. ✅ Testing and refinement

---

## 💾 Code Examples

### Example: Generate Offer Letter Method
```php
/**
 * Generate offer letter for a submission.
 */
public function generateOfferLetter($submission_id) {
  $submission = $this->loadSubmission($submission_id);
  $data = $submission->getData();
  
  // Prepare template variables
  $variables = [
    'student_name' => $data['name'] ?? '',
    'institution' => $data['name_and_location_of_institution'] ?? '',
    'programme' => $data['programme'] ?? '',
    'faculty_name' => $this->getFacultyName($data['faculty_supervisor']),
    'offer_number' => $this->generateOfferNumber($submission_id),
    'offer_date' => date('Y-m-d'),
    'joining_date' => $data['expected_start_date'] ?? '',
    'response_deadline' => date('Y-m-d', strtotime('+15 days')),
    'logo_url' => $this->getLogoUrl(),
  ];
  
  // Generate PDF
  $pdf = $this->renderTemplate('offer-letter', $variables);
  $file = $this->savePdf($pdf, "Offer_Letter_{$submission_id}.pdf");
  
  // Track in database
  $this->trackDocument($submission_id, 'offer_letter', $file->id());
  
  return $file;
}
```

---

## ✅ Testing Checklist

- [ ] Generate offer letter for approved application
- [ ] Download generated document
- [ ] Preview document before generation
- [ ] Generate certificate for completed internship
- [ ] Bulk generate documents for multiple students
- [ ] Email offer letter to student
- [ ] Track document generation history
- [ ] Verify document numbers are unique
- [ ] Test access control (only authorized users)
- [ ] Verify PDF quality and formatting

---

## 📊 Complete Offer Acceptance Workflow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                    OFFER LETTER WORKFLOW                                │
└─────────────────────────────────────────────────────────────────────────┘

Step 1: Faculty Approval
├─ Faculty reviews application
├─ Faculty marks as "Accept" (faculty_review_status = 'accept')
└─ Application appears in "Approved" tab on Dean dashboard

Step 2: Dean Generates Offer Letter (Manual)
├─ Dean clicks "Generate Offer" button
├─ System creates PDF with offer details
├─ PDF stored in database (file_managed + avt_internship_documents)
└─ Offer available for download/preview

Step 3: Dean Sends Offer Email
├─ Dean clicks "Send Offer" button
├─ Dean selects expiry duration (7, 15, 30 days)
├─ System generates secure token (SHA256 hash)
├─ System creates offer tracking record
├─ System sends HTML email with:
│  ├─ PDF attachment
│  ├─ Secure acceptance link: /internship/offer/{token}
│  └─ Response deadline
└─ Offer status: "Sent"

Step 4: Student Receives Email
├─ Student clicks secure link
├─ System validates token and expiry
└─ Shows offer acceptance page

Step 5a: Student Accepts Offer
├─ Student clicks "Accept Offer" button
├─ System records:
│  ├─ Status: "Accepted"
│  ├─ Timestamp
│  └─ IP address
├─ System updates submission: offer_status = 'accepted'
├─ System sends confirmation email to student
├─ System notifies Dean/Admin
└─ Student sees "Thank You" page

Step 5b: Student Rejects Offer
├─ Student clicks "Decline Offer"
├─ Student optionally provides reason
├─ System records:
│  ├─ Status: "Rejected"
│  ├─ Timestamp
│  ├─ Reason
│  └─ IP address
├─ System updates submission: offer_status = 'rejected'
├─ System sends confirmation email to student
├─ System notifies Dean/Admin
└─ Application moved to "Rejected" list

Step 5c: Offer Expires (No Response)
├─ Cron job runs daily (or every 6 hours)
├─ Checks for expired tokens (expires_at < current_time)
├─ Updates status to "Expired"
├─ Updates submission: offer_status = 'expired'
├─ Dean can resend offer with new token
└─ Reminder email sent 3 days before expiry

Step 5d: Resend Offer (Expired or Not Received)
├─ Dean clicks "Resend Offer" button
├─ System shows resend confirmation modal:
│  ├─ Current status (Expired/Sent)
│  ├─ Resend count (e.g., "1 of 3 resends used")
│  ├─ Reason dropdown:
│  │  ├─ "Offer expired - no response"
│  │  ├─ "Student didn't receive email"
│  │  ├─ "Student requested resend"
│  │  └─ "Other (specify)"
│  └─ New expiry duration (7, 15, 30 days)
├─ Dean confirms resend
├─ System generates NEW secure token
├─ System updates offer record:
│  ├─ New token and expiry date
│  ├─ Status: "Sent"
│  ├─ Increments resend_count
│  ├─ Records resend_reason
│  └─ Updates last_resent_at timestamp
├─ System sends email with:
│  ├─ "RESENT" label in subject
│  ├─ New secure link
│  ├─ Mention this is a resent offer
│  └─ New deadline
├─ Old token is automatically invalidated
└─ Maximum 3 resends allowed per offer

Step 6: Dean Marks as Joined (If Accepted)
├─ Student reports to IIST
├─ Dean verifies documents
├─ Dean clicks "Mark as Joined" button
├─ System updates: application_status = 'joined'
├─ System records joining date
└─ Internship tracking begins

Step 7: Internship Completion
├─ Internship period ends
├─ Dean marks as "Completed"
├─ Dean generates completion certificate
├─ Certificate sent to student via email
└─ Student downloads via secure link
```

---

## ⚙️ ADMIN SETTINGS PAGE - Configuration Management

### Overview:
A dedicated settings page where Dean/SA can configure all offer letter system parameters without touching code. This provides flexibility and control over email templates, expiry durations, limits, and more.

### Settings Page Route:
**Path:** `/admin/internship/offer-settings`  
**Permission:** `dean_sa` role only

### Settings Page UI Preview:

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│  Admin > Internship > Offer Letter System Settings                    [Save]     │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                   │
│  ⚙️ Offer Letter System Configuration                                            │
│  Configure all aspects of the offer letter system including email templates,     │
│  expiry settings, resend limits, and more.                                       │
│                                                                                   │
├──────────────────────────────────────────────────────────────────────────────────┤
│                                                                                   │
│  ▼ 📧 Email Settings                                                             │
│     ├─ Initial Offer Email Subject: [Internship Offer Letter - IIST________]    │
│     ├─ Initial Offer Email Template: [Rich Text Editor with token guide]        │
│     ├─ Resend Offer Email Subject: [[RESENT] Internship Offer...______]         │
│     ├─ Resend Offer Email Template: [Rich Text Editor__________________]        │
│     ├─ Sender Name: [IIST Dean Office_________________________________]         │
│     ├─ Sender Email: [dean@iist.ac.in________________________________]          │
│     ├─ Reply-To Email: [dean@iist.ac.in_______________________________]         │
│     └─ CC Emails (one per line): [_____________________________________]         │
│                                                                                   │
│  ▼ ⏰ Expiry & Timing Settings                                                   │
│     ├─ Default Offer Expiry: [15 Days (Recommended) ▼]                          │
│     ├─ ☑ Allow Dean to set custom expiry per offer                              │
│     ├─ Available Expiry Options: ☑ 7 Days  ☑ 15 Days  ☑ 30 Days                │
│     ├─ Grace Period After Expiry: [24] hours                                    │
│     ├─ ☑ Enable Automatic Expiry                                                │
│     └─ Expiry Check Frequency: [Every 6 Hours (Recommended) ▼]                  │
│                                                                                   │
│  ▼ 🔄 Resend Settings                                                            │
│     ├─ Maximum Resend Limit: [3 Resends (Recommended) ▼]                        │
│     ├─ Resend Cooldown Period: [60] minutes                                     │
│     ├─ Resend Reason Options:                                                    │
│     │   [expired|Offer expired - No response_________________________]           │
│     │   [not_received|Student didn't receive email_________________]            │
│     │   [student_request|Student requested resend__________________]            │
│     ├─ Default Expiry for Resends: [15 Days (Recommended) ▼]                    │
│     └─ ☑ Invalidate old token when resending                                    │
│                                                                                   │
│  ▶ 🔔 Reminder Email Settings                                                    │
│  ▶ 📄 Offer Letter PDF Settings                                                  │
│  ▶ 🎨 UI & Display Settings                                                      │
│  ▶ 🔒 Security Settings                                                          │
│  ▶ 🔔 Admin Notification Settings                                                │
│                                                                                   │
│  [Preview Email Template]                        [Reset to Defaults]  [Save]    │
│                                                                                   │
└──────────────────────────────────────────────────────────────────────────────────┘
```

### Settings Categories:

```
┌──────────────────────────────────────────────────────────────────┐
│              OFFER LETTER SYSTEM SETTINGS                        │
└──────────────────────────────────────────────────────────────────┘

📧 EMAIL SETTINGS (6 fields)
├─ Email Templates (Initial, Resend, Reminder, Confirmation)
├─ Sender Configuration (Name, Email, Reply-To)
├─ CC Recipients
└─ Subject Lines

⏰ EXPIRY & TIMING SETTINGS (6 fields)
├─ Default Expiry Duration (7-60 days)
├─ Custom Expiry Options
├─ Grace Period (0-168 hours)
├─ Auto-Expire Toggle
└─ Cron Check Frequency

🔄 RESEND SETTINGS (5 fields)
├─ Maximum Resend Limit (1-unlimited)
├─ Resend Cooldown Period
├─ Allowed Resend Reasons (customizable)
├─ Default Resend Expiry
└─ Token Invalidation Toggle

🔔 REMINDER SETTINGS (4 fields)
├─ Enable/Disable Reminders
├─ Reminder Schedule (1, 2, 3, 5, 7 days before)
├─ Reminder Email Subject
└─ Reminder Email Template

📄 OFFER LETTER PDF SETTINGS (7 fields)
├─ Document Header (with logo)
├─ Document Footer
├─ Signatory Name & Title
├─ Digital Signature Upload
├─ Terms & Conditions
└─ Required Documents List

🎨 UI & DISPLAY SETTINGS (7 fields)
├─ Date Format Options
├─ DateTime Format Options
└─ Status Badge Colors (5 colors)

🔒 SECURITY SETTINGS (6 fields)
├─ Token Length (32, 64, 128 chars)
├─ IP Address Tracking Toggle
├─ Access Logging Toggle
├─ Confirmation Requirement Toggle
├─ Rate Limiting Toggle
└─ Max Attempts Per Hour

🔔 ADMIN NOTIFICATION SETTINGS (4 fields)
├─ Notify on Accept
├─ Notify on Reject
├─ Notify on Expire
└─ Admin Email List
```

---

### 1️⃣ EMAIL SETTINGS

#### 1.1 Email Template Configuration

**Settings:**
- **Initial Offer Email Template** (Rich Text Editor)
- **Resend Offer Email Template** (Rich Text Editor)
- **Acceptance Confirmation Email** (Rich Text Editor)
- **Rejection Confirmation Email** (Rich Text Editor)
- **Reminder Email Template** (Rich Text Editor)
- **Expiry Notification Email** (Rich Text Editor)

**Available Tokens/Variables:**
```
{{ student_name }}
{{ student_email }}
{{ offer_number }}
{{ programme }}
{{ faculty_name }}
{{ start_date }}
{{ end_date }}
{{ response_deadline }}
{{ acceptance_url }}
{{ resend_count }}
{{ resend_reason }}
{{ new_deadline }}
{{ offer_expiry_date }}
```

**Form Structure:**
```php
$form['email_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('📧 Email Settings'),
  '#open' => TRUE,
];

$form['email_settings']['offer_email_subject'] = [
  '#type' => 'textfield',
  '#title' => $this->t('Initial Offer Email Subject'),
  '#default_value' => $config->get('offer_email_subject') 
    ?? 'Internship Offer Letter - IIST',
  '#description' => $this->t('Subject line for initial offer emails.'),
  '#required' => TRUE,
];

$form['email_settings']['offer_email_template'] = [
  '#type' => 'text_format',
  '#title' => $this->t('Initial Offer Email Template'),
  '#default_value' => $config->get('offer_email_template.value'),
  '#format' => $config->get('offer_email_template.format') ?? 'full_html',
  '#description' => $this->t('HTML template for initial offer letters. Available tokens: @tokens', [
    '@tokens' => '{{ student_name }}, {{ programme }}, {{ acceptance_url }}, etc.',
  ]),
];

$form['email_settings']['resend_email_subject'] = [
  '#type' => 'textfield',
  '#title' => $this->t('Resend Offer Email Subject'),
  '#default_value' => $config->get('resend_email_subject') 
    ?? '[RESENT] Internship Offer Letter - IIST (Action Required)',
  '#required' => TRUE,
];

$form['email_settings']['resend_email_template'] = [
  '#type' => 'text_format',
  '#title' => $this->t('Resend Offer Email Template'),
  '#default_value' => $config->get('resend_email_template.value'),
  '#format' => $config->get('resend_email_template.format') ?? 'full_html',
  '#description' => $this->t('Template for resend emails with [RESENT] badge.'),
];

$form['email_settings']['sender_name'] = [
  '#type' => 'textfield',
  '#title' => $this->t('Email Sender Name'),
  '#default_value' => $config->get('sender_name') ?? 'IIST Dean Office',
  '#description' => $this->t('Name that appears as sender in emails.'),
];

$form['email_settings']['sender_email'] = [
  '#type' => 'email',
  '#title' => $this->t('Email Sender Address'),
  '#default_value' => $config->get('sender_email') ?? 'dean@iist.ac.in',
  '#description' => $this->t('Email address used as sender.'),
];

$form['email_settings']['reply_to_email'] = [
  '#type' => 'email',
  '#title' => $this->t('Reply-To Email Address'),
  '#default_value' => $config->get('reply_to_email') ?? 'dean@iist.ac.in',
  '#description' => $this->t('Email where replies should go.'),
];

$form['email_settings']['cc_emails'] = [
  '#type' => 'textarea',
  '#title' => $this->t('CC Email Addresses'),
  '#default_value' => $config->get('cc_emails') ?? '',
  '#description' => $this->t('One email per line. These will be CCed on all offer emails.'),
  '#rows' => 3,
];
```

---

### 2️⃣ EXPIRY & TIMING SETTINGS

```php
$form['expiry_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('⏰ Expiry & Timing Settings'),
  '#open' => TRUE,
];

$form['expiry_settings']['default_expiry_days'] = [
  '#type' => 'select',
  '#title' => $this->t('Default Offer Expiry Duration'),
  '#options' => [
    7 => $this->t('7 Days'),
    10 => $this->t('10 Days'),
    15 => $this->t('15 Days (Recommended)'),
    21 => $this->t('21 Days'),
    30 => $this->t('30 Days'),
    45 => $this->t('45 Days'),
    60 => $this->t('60 Days'),
  ],
  '#default_value' => $config->get('default_expiry_days') ?? 15,
  '#description' => $this->t('Default duration before offer link expires.'),
  '#required' => TRUE,
];

$form['expiry_settings']['allow_custom_expiry'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Allow Dean to set custom expiry when sending offers'),
  '#default_value' => $config->get('allow_custom_expiry') ?? TRUE,
  '#description' => $this->t('If enabled, Dean can override default expiry per offer.'),
];

$form['expiry_settings']['expiry_options'] = [
  '#type' => 'checkboxes',
  '#title' => $this->t('Available Expiry Options'),
  '#options' => [
    7 => $this->t('7 Days'),
    10 => $this->t('10 Days'),
    15 => $this->t('15 Days'),
    21 => $this->t('21 Days'),
    30 => $this->t('30 Days'),
    45 => $this->t('45 Days'),
    60 => $this->t('60 Days'),
  ],
  '#default_value' => $config->get('expiry_options') ?? [7, 15, 30],
  '#description' => $this->t('Expiry durations Dean can choose from when sending/resending offers.'),
  '#states' => [
    'visible' => [
      ':input[name="allow_custom_expiry"]' => ['checked' => TRUE],
    ],
  ],
];

$form['expiry_settings']['grace_period_hours'] = [
  '#type' => 'number',
  '#title' => $this->t('Grace Period After Expiry (Hours)'),
  '#default_value' => $config->get('grace_period_hours') ?? 24,
  '#min' => 0,
  '#max' => 168, // 7 days
  '#description' => $this->t('Students can still respond X hours after expiry (0 = no grace period).'),
];

$form['expiry_settings']['auto_expire_enabled'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Enable Automatic Expiry'),
  '#default_value' => $config->get('auto_expire_enabled') ?? TRUE,
  '#description' => $this->t('Cron will automatically mark expired offers.'),
];

$form['expiry_settings']['cron_frequency'] = [
  '#type' => 'select',
  '#title' => $this->t('Expiry Check Frequency'),
  '#options' => [
    3600 => $this->t('Every Hour'),
    10800 => $this->t('Every 3 Hours'),
    21600 => $this->t('Every 6 Hours (Recommended)'),
    43200 => $this->t('Every 12 Hours'),
    86400 => $this->t('Once Daily'),
  ],
  '#default_value' => $config->get('cron_frequency') ?? 21600,
  '#states' => [
    'visible' => [
      ':input[name="auto_expire_enabled"]' => ['checked' => TRUE],
    ],
  ],
];
```

---

### 3️⃣ RESEND SETTINGS

```php
$form['resend_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('🔄 Resend Settings'),
  '#open' => TRUE,
];

$form['resend_settings']['max_resend_limit'] = [
  '#type' => 'select',
  '#title' => $this->t('Maximum Resend Limit'),
  '#options' => [
    1 => $this->t('1 Resend'),
    2 => $this->t('2 Resends'),
    3 => $this->t('3 Resends (Recommended)'),
    4 => $this->t('4 Resends'),
    5 => $this->t('5 Resends'),
    999 => $this->t('Unlimited'),
  ],
  '#default_value' => $config->get('max_resend_limit') ?? 3,
  '#description' => $this->t('Maximum times an offer can be resent.'),
  '#required' => TRUE,
];

$form['resend_settings']['resend_cooldown'] = [
  '#type' => 'number',
  '#title' => $this->t('Resend Cooldown Period (Minutes)'),
  '#default_value' => $config->get('resend_cooldown') ?? 60,
  '#min' => 0,
  '#description' => $this->t('Minimum time between resends to prevent accidental multiple sends (0 = no cooldown).'),
];

$form['resend_settings']['resend_reasons'] = [
  '#type' => 'textarea',
  '#title' => $this->t('Resend Reason Options'),
  '#default_value' => $config->get('resend_reasons') ?? 
    "expired|Offer expired - No response from student\n" .
    "not_received|Student didn't receive email\n" .
    "student_request|Student requested resend\n" .
    "technical_issue|Technical issue with email delivery\n" .
    "email_bounce|Email bounced back\n" .
    "other|Other reason (specify)",
  '#description' => $this->t('One per line in format: <code>value|Label</code>'),
  '#rows' => 6,
];

$form['resend_settings']['resend_default_expiry'] = [
  '#type' => 'select',
  '#title' => $this->t('Default Expiry for Resends'),
  '#options' => [
    7 => $this->t('7 Days'),
    10 => $this->t('10 Days'),
    15 => $this->t('15 Days (Recommended)'),
    21 => $this->t('21 Days'),
    30 => $this->t('30 Days'),
  ],
  '#default_value' => $config->get('resend_default_expiry') ?? 15,
  '#description' => $this->t('Default expiry when resending offers.'),
];

$form['resend_settings']['invalidate_old_token'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Invalidate old token when resending'),
  '#default_value' => $config->get('invalidate_old_token') ?? TRUE,
  '#description' => $this->t('Recommended: Old link stops working when new one is sent.'),
];
```

---

### 4️⃣ REMINDER SETTINGS

```php
$form['reminder_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('🔔 Reminder Email Settings'),
  '#open' => FALSE,
];

$form['reminder_settings']['send_reminders'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Enable Reminder Emails'),
  '#default_value' => $config->get('send_reminders') ?? TRUE,
  '#description' => $this->t('Send reminder emails before offer expires.'),
];

$form['reminder_settings']['reminder_schedule'] = [
  '#type' => 'checkboxes',
  '#title' => $this->t('Send Reminders At'),
  '#options' => [
    1 => $this->t('1 Day before expiry'),
    2 => $this->t('2 Days before expiry'),
    3 => $this->t('3 Days before expiry'),
    5 => $this->t('5 Days before expiry'),
    7 => $this->t('7 Days before expiry'),
  ],
  '#default_value' => $config->get('reminder_schedule') ?? [3],
  '#description' => $this->t('Select when to send reminder emails.'),
  '#states' => [
    'visible' => [
      ':input[name="send_reminders"]' => ['checked' => TRUE],
    ],
  ],
];

$form['reminder_settings']['reminder_email_subject'] = [
  '#type' => 'textfield',
  '#title' => $this->t('Reminder Email Subject'),
  '#default_value' => $config->get('reminder_email_subject') 
    ?? 'Reminder: Respond to Your Internship Offer - IIST',
  '#states' => [
    'visible' => [
      ':input[name="send_reminders"]' => ['checked' => TRUE],
    ],
  ],
];

$form['reminder_settings']['reminder_email_template'] = [
  '#type' => 'text_format',
  '#title' => $this->t('Reminder Email Template'),
  '#default_value' => $config->get('reminder_email_template.value'),
  '#format' => $config->get('reminder_email_template.format') ?? 'full_html',
  '#states' => [
    'visible' => [
      ':input[name="send_reminders"]' => ['checked' => TRUE],
    ],
  ],
];
```

---

### 5️⃣ OFFER LETTER PDF SETTINGS

```php
$form['pdf_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('📄 Offer Letter PDF Settings'),
  '#open' => FALSE,
];

$form['pdf_settings']['letter_header'] = [
  '#type' => 'text_format',
  '#title' => $this->t('Letter Header'),
  '#default_value' => $config->get('letter_header.value'),
  '#format' => $config->get('letter_header.format') ?? 'full_html',
  '#description' => $this->t('Header appears at top of offer letter (logo, institute name, etc.)'),
];

$form['pdf_settings']['letter_footer'] = [
  '#type' => 'text_format',
  '#title' => $this->t('Letter Footer'),
  '#default_value' => $config->get('letter_footer.value'),
  '#format' => $config->get('letter_footer.format') ?? 'full_html',
  '#description' => $this->t('Footer appears at bottom of offer letter.'),
];

$form['pdf_settings']['signatory_name'] = [
  '#type' => 'textfield',
  '#title' => $this->t('Signatory Name'),
  '#default_value' => $config->get('signatory_name') ?? 'Dr. [Dean Name]',
  '#description' => $this->t('Name of person signing offer letters.'),
];

$form['pdf_settings']['signatory_title'] = [
  '#type' => 'textfield',
  '#title' => $this->t('Signatory Title'),
  '#default_value' => $config->get('signatory_title') ?? 'Dean (Student Affairs)',
  '#description' => $this->t('Official title of signatory.'),
];

$form['pdf_settings']['signature_image'] = [
  '#type' => 'managed_file',
  '#title' => $this->t('Digital Signature Image'),
  '#upload_location' => 'public://offer_signatures/',
  '#default_value' => $config->get('signature_image') ?? [],
  '#upload_validators' => [
    'file_validate_extensions' => ['png jpg jpeg'],
    'file_validate_size' => [1024 * 1024], // 1MB
  ],
  '#description' => $this->t('Upload signature image (PNG recommended with transparency).'),
];

$form['pdf_settings']['terms_and_conditions'] = [
  '#type' => 'text_format',
  '#title' => $this->t('Terms and Conditions'),
  '#default_value' => $config->get('terms_and_conditions.value'),
  '#format' => $config->get('terms_and_conditions.format') ?? 'full_html',
  '#description' => $this->t('Standard terms included in all offer letters.'),
];

$form['pdf_settings']['required_documents_text'] = [
  '#type' => 'textarea',
  '#title' => $this->t('Required Documents List'),
  '#default_value' => $config->get('required_documents_text') ?? 
    "- No Objection Certificate (NOC) from your institution\n" .
    "- Copy of ID proof\n" .
    "- Medical fitness certificate\n" .
    "- Latest academic transcripts",
  '#description' => $this->t('List of documents students must submit if they accept.'),
  '#rows' => 5,
];
```

---

### 6️⃣ UI & DISPLAY SETTINGS

```php
$form['ui_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('🎨 UI & Display Settings'),
  '#open' => FALSE,
];

$form['ui_settings']['date_format'] = [
  '#type' => 'select',
  '#title' => $this->t('Date Format'),
  '#options' => [
    'F d, Y' => date('F d, Y'), // November 24, 2025
    'd/m/Y' => date('d/m/Y'),   // 24/11/2025
    'm/d/Y' => date('m/d/Y'),   // 11/24/2025
    'Y-m-d' => date('Y-m-d'),   // 2025-11-24
    'd-M-Y' => date('d-M-Y'),   // 24-Nov-2025
  ],
  '#default_value' => $config->get('date_format') ?? 'F d, Y',
  '#description' => $this->t('Date format used in emails and PDFs.'),
];

$form['ui_settings']['datetime_format'] = [
  '#type' => 'select',
  '#title' => $this->t('Date & Time Format'),
  '#options' => [
    'F d, Y \\a\\t h:i A' => date('F d, Y \a\t h:i A'), // November 24, 2025 at 02:30 PM
    'd/m/Y H:i' => date('d/m/Y H:i'),                   // 24/11/2025 14:30
    'Y-m-d H:i:s' => date('Y-m-d H:i:s'),               // 2025-11-24 14:30:00
  ],
  '#default_value' => $config->get('datetime_format') ?? 'F d, Y \\a\\t h:i A',
];

$form['ui_settings']['status_badge_colors'] = [
  '#type' => 'details',
  '#title' => $this->t('Status Badge Colors'),
  '#open' => FALSE,
];

$statuses = [
  'sent' => 'Sent',
  'accepted' => 'Accepted',
  'rejected' => 'Rejected',
  'expired' => 'Expired',
  'cancelled' => 'Cancelled',
];

foreach ($statuses as $key => $label) {
  $form['ui_settings']['status_badge_colors']["color_{$key}"] = [
    '#type' => 'color',
    '#title' => $this->t('@label Badge Color', ['@label' => $label]),
    '#default_value' => $config->get("color_{$key}") ?? $this->getDefaultColor($key),
  ];
}
```

---

### 7️⃣ SECURITY SETTINGS

```php
$form['security_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('🔒 Security Settings'),
  '#open' => FALSE,
];

$form['security_settings']['token_length'] = [
  '#type' => 'select',
  '#title' => $this->t('Token Security Level'),
  '#options' => [
    32 => $this->t('Standard (32 characters)'),
    64 => $this->t('High (64 characters) - Recommended'),
    128 => $this->t('Very High (128 characters)'),
  ],
  '#default_value' => $config->get('token_length') ?? 64,
  '#description' => $this->t('Length of secure acceptance link tokens.'),
];

$form['security_settings']['track_ip'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Track IP Address on Acceptance/Rejection'),
  '#default_value' => $config->get('track_ip') ?? TRUE,
  '#description' => $this->t('Record IP address when student responds to offer.'),
];

$form['security_settings']['log_access'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Log All Offer Link Access'),
  '#default_value' => $config->get('log_access') ?? FALSE,
  '#description' => $this->t('Log every time someone views offer acceptance page (useful for debugging).'),
];

$form['security_settings']['require_confirmation'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Require Confirmation Click for Accept/Reject'),
  '#default_value' => $config->get('require_confirmation') ?? TRUE,
  '#description' => $this->t('Show confirmation dialog before accepting/rejecting offer.'),
];

$form['security_settings']['rate_limit_enabled'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Enable Rate Limiting'),
  '#default_value' => $config->get('rate_limit_enabled') ?? TRUE,
  '#description' => $this->t('Prevent multiple rapid requests from same IP.'),
];

$form['security_settings']['rate_limit_attempts'] = [
  '#type' => 'number',
  '#title' => $this->t('Max Attempts Per Hour'),
  '#default_value' => $config->get('rate_limit_attempts') ?? 10,
  '#min' => 1,
  '#max' => 100,
  '#states' => [
    'visible' => [
      ':input[name="rate_limit_enabled"]' => ['checked' => TRUE],
    ],
  ],
];
```

---

### 8️⃣ NOTIFICATION SETTINGS

```php
$form['notification_settings'] = [
  '#type' => 'details',
  '#title' => $this->t('🔔 Admin Notification Settings'),
  '#open' => FALSE,
];

$form['notification_settings']['notify_on_accept'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Notify admin when student accepts offer'),
  '#default_value' => $config->get('notify_on_accept') ?? TRUE,
];

$form['notification_settings']['notify_on_reject'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Notify admin when student rejects offer'),
  '#default_value' => $config->get('notify_on_reject') ?? TRUE,
];

$form['notification_settings']['notify_on_expire'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Notify admin when offer expires'),
  '#default_value' => $config->get('notify_on_expire') ?? FALSE,
];

$form['notification_settings']['admin_notification_emails'] = [
  '#type' => 'textarea',
  '#title' => $this->t('Admin Notification Email Addresses'),
  '#default_value' => $config->get('admin_notification_emails') ?? '',
  '#description' => $this->t('One email per line. These admins receive notifications.'),
  '#rows' => 3,
];
```

---

### Settings Form Implementation

**File:** `src/Form/OfferLetterSettingsForm.php`

```php
<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure offer letter system settings.
 */
class OfferLetterSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.offer_letter_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_offer_letter_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.offer_letter_settings');

    $form['intro'] = [
      '#markup' => '<div class="messages messages--status">' .
        '<h3>⚙️ Offer Letter System Configuration</h3>' .
        '<p>Configure all aspects of the offer letter system including email templates, expiry settings, resend limits, and more.</p>' .
        '</div>',
    ];

    // Add all setting sections here (from above)
    // ... EMAIL SETTINGS ...
    // ... EXPIRY SETTINGS ...
    // ... RESEND SETTINGS ...
    // etc.

    $form['actions']['preview'] = [
      '#type' => 'button',
      '#value' => $this->t('Preview Email Template'),
      '#ajax' => [
        'callback' => '::previewEmailTemplate',
        'wrapper' => 'email-preview',
      ],
    ];

    $form['email_preview'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'email-preview'],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * AJAX callback to preview email template.
   */
  public function previewEmailTemplate(array &$form, FormStateInterface $form_state) {
    $template = $form_state->getValue('offer_email_template')['value'];
    
    // Replace tokens with sample data
    $sample_data = [
      '{{ student_name }}' => 'John Doe',
      '{{ programme }}' => 'Summer Internship 2025',
      '{{ faculty_name }}' => 'Dr. Sample Faculty',
      '{{ start_date }}' => 'June 1, 2025',
      '{{ end_date }}' => 'July 31, 2025',
      '{{ response_deadline }}' => 'December 10, 2025',
      '{{ acceptance_url }}' => 'https://iist.ac.in/internship/offer/sample-token',
    ];
    
    $preview = str_replace(array_keys($sample_data), array_values($sample_data), $template);
    
    $form['email_preview']['content'] = [
      '#markup' => '<div class="email-preview-box" style="border: 2px solid #ccc; padding: 20px; background: white;">' .
        '<h4>Email Preview:</h4>' .
        $preview .
        '</div>',
    ];
    
    return $form['email_preview'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validate email addresses
    $sender_email = $form_state->getValue('sender_email');
    if (!filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('sender_email', $this->t('Invalid sender email address.'));
    }

    // Validate resend limit
    $max_resend = $form_state->getValue('max_resend_limit');
    if ($max_resend < 1 || $max_resend > 999) {
      $form_state->setErrorByName('max_resend_limit', $this->t('Resend limit must be between 1 and 999.'));
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.offer_letter_settings');

    // Save all settings
    $config
      ->set('offer_email_subject', $form_state->getValue('offer_email_subject'))
      ->set('offer_email_template', $form_state->getValue('offer_email_template'))
      ->set('resend_email_subject', $form_state->getValue('resend_email_subject'))
      ->set('resend_email_template', $form_state->getValue('resend_email_template'))
      ->set('sender_name', $form_state->getValue('sender_name'))
      ->set('sender_email', $form_state->getValue('sender_email'))
      ->set('reply_to_email', $form_state->getValue('reply_to_email'))
      ->set('cc_emails', $form_state->getValue('cc_emails'))
      ->set('default_expiry_days', $form_state->getValue('default_expiry_days'))
      ->set('allow_custom_expiry', $form_state->getValue('allow_custom_expiry'))
      ->set('expiry_options', $form_state->getValue('expiry_options'))
      ->set('grace_period_hours', $form_state->getValue('grace_period_hours'))
      ->set('auto_expire_enabled', $form_state->getValue('auto_expire_enabled'))
      ->set('cron_frequency', $form_state->getValue('cron_frequency'))
      ->set('max_resend_limit', $form_state->getValue('max_resend_limit'))
      ->set('resend_cooldown', $form_state->getValue('resend_cooldown'))
      ->set('resend_reasons', $form_state->getValue('resend_reasons'))
      ->set('resend_default_expiry', $form_state->getValue('resend_default_expiry'))
      ->set('invalidate_old_token', $form_state->getValue('invalidate_old_token'))
      ->set('send_reminders', $form_state->getValue('send_reminders'))
      ->set('reminder_schedule', $form_state->getValue('reminder_schedule'))
      ->set('reminder_email_subject', $form_state->getValue('reminder_email_subject'))
      ->set('reminder_email_template', $form_state->getValue('reminder_email_template'))
      ->set('letter_header', $form_state->getValue('letter_header'))
      ->set('letter_footer', $form_state->getValue('letter_footer'))
      ->set('signatory_name', $form_state->getValue('signatory_name'))
      ->set('signatory_title', $form_state->getValue('signatory_title'))
      ->set('signature_image', $form_state->getValue('signature_image'))
      ->set('terms_and_conditions', $form_state->getValue('terms_and_conditions'))
      ->set('required_documents_text', $form_state->getValue('required_documents_text'))
      ->set('date_format', $form_state->getValue('date_format'))
      ->set('datetime_format', $form_state->getValue('datetime_format'))
      ->set('token_length', $form_state->getValue('token_length'))
      ->set('track_ip', $form_state->getValue('track_ip'))
      ->set('log_access', $form_state->getValue('log_access'))
      ->set('require_confirmation', $form_state->getValue('require_confirmation'))
      ->set('rate_limit_enabled', $form_state->getValue('rate_limit_enabled'))
      ->set('rate_limit_attempts', $form_state->getValue('rate_limit_attempts'))
      ->set('notify_on_accept', $form_state->getValue('notify_on_accept'))
      ->set('notify_on_reject', $form_state->getValue('notify_on_reject'))
      ->set('notify_on_expire', $form_state->getValue('notify_on_expire'))
      ->set('admin_notification_emails', $form_state->getValue('admin_notification_emails'))
      ->save();

    // Clear caches to apply new settings
    drupal_flush_all_caches();

    $this->messenger()->addStatus($this->t('Offer letter settings have been saved successfully.'));

    parent::submitForm($form, $form_state);
  }

}
```

---

### Route Definition

**Add to `avt_internship.routing.yml`:**

```yaml
avt_internship.offer_settings:
  path: '/admin/internship/offer-settings'
  defaults:
    _form: '\Drupal\avt_internship\Form\OfferLetterSettingsForm'
    _title: 'Offer Letter System Settings'
  requirements:
    _role: 'dean_sa'
  options:
    _admin_route: TRUE
```

---

### Using Settings in Code

**In Services/Controllers:**

```php
// Load settings
$config = \Drupal::config('avt_internship.offer_letter_settings');

// Get default expiry
$default_expiry = $config->get('default_expiry_days') ?? 15;

// Get max resend limit
$max_resends = $config->get('max_resend_limit') ?? 3;

// Get email template
$email_template = $config->get('offer_email_template.value');

// Replace tokens
$tokens = [
  '{{ student_name }}' => $student_name,
  '{{ programme }}' => $programme,
  // ... etc
];
$email_body = str_replace(array_keys($tokens), array_values($tokens), $email_template);

// Send email using configured sender
$mail_manager->mail(
  'avt_internship',
  'offer_letter',
  $student_email,
  $language,
  [
    'subject' => $config->get('offer_email_subject'),
    'body' => $email_body,
    'from' => $config->get('sender_email'),
  ]
);
```

---

### Benefits of Settings Page:

✅ **No Code Changes Needed** - Dean can update templates and settings via UI  
✅ **Flexible Configuration** - Adjust expiry, limits, and timings per institution needs  
✅ **Template Preview** - Preview emails before saving  
✅ **Per-Category Organization** - Settings grouped logically  
✅ **Token Documentation** - Clear guidance on available variables  
✅ **Default Values** - Sensible defaults prevent misconfiguration  
✅ **Validation** - Form validation ensures valid settings  
✅ **Version Control** - Settings stored in config, can be exported/imported  

---

## 🔄 RESEND OFFER FUNCTIONALITY - Detailed Implementation

### Why Resend is Needed:
1. **Offer Expired** - Student didn't respond within deadline
2. **Email Not Received** - Technical issues, spam folder, wrong email
3. **Student Lost Email** - Student requests new link
4. **Email Bounce** - Invalid or changed email address

### Resend Workflow:

```
┌──────────────────────────────────────────────────────────────────┐
│                 RESEND OFFER WORKFLOW                            │
└──────────────────────────────────────────────────────────────────┘

Trigger Point 1: Expired Offer
├─ Cron job marks offer as "Expired"
├─ Dean sees "⏰ Expired" badge in listing
├─ Dean clicks "Resend" button
└─ Resend modal opens

Trigger Point 2: Student Reports Non-Receipt
├─ Student contacts Dean saying email not received
├─ Dean verifies offer status is "Sent"
├─ Dean clicks "Resend" button on that submission
└─ Resend modal opens

Resend Process:
├─ System validates:
│  ├─ Offer exists and is in valid state (sent/expired)
│  ├─ Resend count < 3 (maximum 3 resends)
│  └─ Offer not already accepted/rejected
│
├─ Dean fills resend modal:
│  ├─ Selects reason:
│  │  ├─ "Offer expired - No response from student"
│  │  ├─ "Student didn't receive email"
│  │  ├─ "Student requested resend"
│  │  ├─ "Technical issue with email delivery"
│  │  └─ "Other (specify)"
│  └─ Selects new expiry duration (7, 15, or 30 days)
│
├─ System processes resend:
│  ├─ Generates NEW secure token (old token invalidated)
│  ├─ Calculates new expiry timestamp
│  ├─ Updates database:
│  │  ├─ offer_token = new_token
│  │  ├─ status = 'sent'
│  │  ├─ sent_at = current_time
│  │  ├─ expires_at = new_expiry_time
│  │  ├─ resend_count += 1
│  │  ├─ resend_reason = selected_reason
│  │  └─ last_resent_at = current_time
│  │
│  ├─ Sends email with:
│  │  ├─ Subject: "[RESENT] Internship Offer Letter - IIST"
│  │  ├─ Resend badge and reason displayed
│  │  ├─ New acceptance URL with new token
│  │  ├─ New deadline prominently shown
│  │  ├─ Resend count indicator (e.g., "Resend 1 of 3")
│  │  └─ PDF attachment (same offer letter)
│  │
│  └─ Logs action:
│     ├─ Admin user who resent
│     ├─ Timestamp
│     └─ Reason for resend
│
└─ Confirmation shown to Dean:
   ├─ "Offer successfully resent"
   ├─ "New link sent to student@email.com"
   ├─ "Expires on: [New Deadline]"
   └─ "Resends used: 1 of 3"
```

### Database Fields for Resend Tracking:

```sql
-- In avt_internship_offer_tracking table:
`resend_count` TINYINT DEFAULT 0 COMMENT 'Number of times resent'
`resend_reason` VARCHAR(100) NULL COMMENT 'Last resend reason'
`last_resent_at` INT UNSIGNED NULL COMMENT 'Last resend timestamp'
```

### Service Method: `resendOfferEmail()`

```php
/**
 * Resend offer letter with new token.
 *
 * @param int $submission_id
 *   The webform submission ID.
 * @param string $reason
 *   Reason for resending: 'expired', 'not_received', 'student_request', etc.
 * @param int $expiry_days
 *   New expiry duration in days (default: 15).
 *
 * @return array
 *   Result with success status and message.
 *
 * @throws \Exception
 *   If resend is not allowed.
 */
public function resendOfferEmail($submission_id, $reason = 'expired', $expiry_days = 15) {
  // 1. Load existing offer record
  $offer = $this->database->select('avt_internship_offer_tracking', 'o')
    ->fields('o')
    ->condition('submission_id', $submission_id)
    ->execute()
    ->fetchObject();
    
  if (!$offer) {
    throw new \Exception('No offer found for this submission.');
  }
  
  // 2. Validate resend is allowed
  if (!in_array($offer->status, ['sent', 'expired'])) {
    throw new \Exception('Cannot resend offer with status: ' . $offer->status);
  }
  
  if ($offer->resend_count >= 3) {
    throw new \Exception('Maximum resend limit (3) reached for this offer.');
  }
  
  // 3. Generate new secure token
  $new_token = hash('sha256', $submission_id . time() . random_bytes(32));
  $new_expires_at = time() + ($expiry_days * 24 * 60 * 60);
  
  // 4. Update offer tracking record
  $this->database->update('avt_internship_offer_tracking')
    ->fields([
      'offer_token' => $new_token,
      'status' => 'sent',
      'sent_at' => time(),
      'expires_at' => $new_expires_at,
      'resend_count' => $offer->resend_count + 1,
      'resend_reason' => $reason,
      'last_resent_at' => time(),
    ])
    ->condition('id', $offer->id)
    ->execute();
  
  // 5. Send resend email
  $mail_params = [
    'submission_id' => $submission_id,
    'token' => $new_token,
    'expiry' => $new_expires_at,
    'is_resend' => TRUE,
    'resend_count' => $offer->resend_count + 1,
    'resend_reason' => $this->getResendReasonLabel($reason),
  ];
  
  $result = $this->mailManager->mail(
    'avt_internship',
    'offer_letter_resend',
    $student_email,
    $language,
    $mail_params,
    NULL,
    TRUE
  );
  
  // 6. Log the action
  \Drupal::logger('avt_internship')->notice(
    'Offer resent for submission @sid. Reason: @reason. Resend count: @count/3',
    [
      '@sid' => $submission_id,
      '@reason' => $reason,
      '@count' => $offer->resend_count + 1,
    ]
  );
  
  return [
    'success' => $result['result'],
    'message' => 'Offer successfully resent to student.',
    'new_token' => $new_token,
    'expires_at' => $new_expires_at,
    'resend_count' => $offer->resend_count + 1,
  ];
}

/**
 * Check if offer can be resent.
 */
public function canResendOffer($submission_id) {
  $offer = $this->database->select('avt_internship_offer_tracking', 'o')
    ->fields('o')
    ->condition('submission_id', $submission_id)
    ->execute()
    ->fetchObject();
    
  if (!$offer) {
    return [
      'allowed' => FALSE,
      'reason' => 'No offer found',
    ];
  }
  
  // Check conditions
  $valid_statuses = ['sent', 'expired'];
  $is_valid_status = in_array($offer->status, $valid_statuses);
  $within_limit = $offer->resend_count < 3;
  
  return [
    'allowed' => $is_valid_status && $within_limit,
    'reason' => !$is_valid_status ? 'Invalid offer status: ' . $offer->status :
                (!$within_limit ? 'Maximum resend limit (3) reached' : ''),
    'current_status' => $offer->status,
    'resend_count' => $offer->resend_count,
    'max_resends' => 3,
  ];
}
```

### Resend Email Template:

**Subject:** [RESENT] Internship Offer Letter - IIST (Action Required)

```html
<!DOCTYPE html>
<html>
<head>
  <style>
    .resend-badge { 
      background: #f44336; 
      color: white; 
      padding: 8px 20px; 
      border-radius: 25px; 
      font-weight: bold;
      display: inline-block;
      margin: 10px 0;
    }
    .warning-box {
      background: #fff3cd;
      border-left: 5px solid #ff9800;
      padding: 20px;
      margin: 20px 0;
    }
    .resend-count {
      background: #e3f2fd;
      border: 2px dashed #2196f3;
      padding: 15px;
      margin: 15px 0;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header" style="background: #ff9800; color: white;">
      <span class="resend-badge">⚠️ RESENT OFFER</span>
      <h2>Internship Offer Letter</h2>
      <p>Indian Institute of Space Science and Technology</p>
    </div>
    
    <div class="warning-box">
      <strong>📧 This is a resent offer letter</strong><br>
      <strong>Reason:</strong> {{ resend_reason }}<br>
      <strong>Previous link has been invalidated.</strong> Please use the new link below.
    </div>
    
    <div class="content">
      <p>Dear {{ student_name }},</p>
      
      <p>We are resending your internship offer letter for the {{ program_name }} program.</p>
      
      <div class="resend-count">
        <strong>📬 Resend Information</strong><br>
        This is resend <strong>#{{ resend_count }}</strong> of maximum 3 resends<br>
        <small>Please respond promptly to avoid further resends</small>
      </div>
      
      <table>
        <tr><th colspan="2">Offer Details</th></tr>
        <tr><td><strong>Duration:</strong></td><td>{{ start_date }} to {{ end_date }}</td></tr>
        <tr><td><strong>Supervisor:</strong></td><td>{{ faculty_name }}</td></tr>
        <tr>
          <td><strong>NEW Response Deadline:</strong></td>
          <td><strong style="color: #f44336; font-size: 18px;">{{ new_deadline }}</strong></td>
        </tr>
      </table>
      
      <div style="text-align: center; margin: 30px 0;">
        <a href="{{ new_acceptance_url }}" class="button" style="background: #4CAF50;">
          ✅ View & Respond to Offer (NEW LINK)
        </a>
      </div>
      
      <div class="warning-box">
        <strong>⏰ IMPORTANT - Action Required</strong>
        <ul>
          <li>This is a time-sensitive offer</li>
          <li>Please respond by <strong>{{ new_deadline }}</strong></li>
          <li>This offer will automatically expire after the deadline</li>
          <li>Maximum {{ 3 - resend_count }} more resend(s) available</li>
        </ul>
      </div>
      
      <p><strong>Why am I receiving this again?</strong></p>
      <p>{{ resend_reason_explanation }}</p>
      
      <p><strong>What you need to do:</strong></p>
      <ol>
        <li>Click the green button above to view your offer</li>
        <li>Review all terms and conditions</li>
        <li>Accept or decline before {{ new_deadline }}</li>
        <li>Check your spam/junk folder if you don't see future emails</li>
      </ol>
      
      <hr>
      
      <p style="font-size: 12px; color: #666;">
        <strong>Questions?</strong> Contact Dean's Office<br>
        Email: dean@iist.ac.in | Phone: +91-XXX-XXX-XXXX<br>
        <em>If you did not request this resend, please contact us immediately.</em>
      </p>
    </div>
  </div>
</body>
</html>
```

### Admin UI - Resend Button Placement:

**In Dean Listing Table:**
```php
// For each submission row
if ($offer_status === 'expired' || $offer_status === 'sent') {
  $resend_check = $offer_service->canResendOffer($sid);
  
  if ($resend_check['allowed']) {
    $output .= '<button class="btn btn-warning btn-sm" ';
    $output .= 'data-bs-toggle="modal" ';
    $output .= 'data-bs-target="#resendModal-' . $sid . '" ';
    $output .= 'title="Resend offer (' . $resend_check['resend_count'] . '/3 used)">';
    $output .= '<i class="bi bi-send-fill"></i> Resend';
    if ($resend_check['resend_count'] > 0) {
      $output .= ' (' . $resend_check['resend_count'] . '/3)';
    }
    $output .= '</button>';
  } else {
    $output .= '<span class="badge bg-secondary" title="' . $resend_check['reason'] . '">';
    $output .= '<i class="bi bi-x-circle"></i> Cannot Resend';
    $output .= '</span>';
  }
}
```

### Resend Modal (Bootstrap):

```html
<div class="modal fade" id="resendModal-{{ submission_id }}" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title">
          <i class="fas fa-redo-alt"></i> Resend Offer Letter
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      
      <div class="modal-body">
        <div class="alert alert-info">
          <strong>Current Status:</strong> {{ current_status }}<br>
          <strong>Resends Used:</strong> {{ resend_count }} of 3<br>
          <strong>Last Sent:</strong> {{ last_sent_date }}
        </div>
        
        <form id="resendForm-{{ submission_id }}" method="post" 
              action="/dean/submission/{{ submission_id }}/resend-offer">
          
          <div class="mb-3">
            <label class="form-label"><strong>Reason for Resend:</strong></label>
            <select name="resend_reason" class="form-select" required>
              <option value="">-- Select Reason --</option>
              <option value="expired">Offer expired - No response from student</option>
              <option value="not_received">Student didn't receive email</option>
              <option value="student_request">Student requested resend</option>
              <option value="technical_issue">Technical issue with email delivery</option>
              <option value="other">Other reason (specify below)</option>
            </select>
          </div>
          
          <div class="mb-3" id="otherReasonField" style="display: none;">
            <label class="form-label">Specify Reason:</label>
            <input type="text" name="other_reason" class="form-control" 
                   placeholder="Enter specific reason">
          </div>
          
          <div class="mb-3">
            <label class="form-label"><strong>New Expiry Duration:</strong></label>
            <select name="expiry_days" class="form-select" required>
              <option value="7">7 Days</option>
              <option value="15" selected>15 Days (Recommended)</option>
              <option value="30">30 Days</option>
            </select>
          </div>
          
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Important:</strong>
            <ul class="mb-0 mt-2">
              <li>A new secure link will be generated</li>
              <li>Previous link will be invalidated immediately</li>
              <li>Student will receive email with "RESENT" label</li>
              <li>Resend count will be incremented</li>
              <li>Maximum {{ 3 - resend_count }} more resend(s) available</li>
            </ul>
          </div>
          
          {{ csrf_token }}
        </form>
      </div>
      
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          Cancel
        </button>
        <button type="submit" form="resendForm-{{ submission_id }}" 
                class="btn btn-warning">
          <i class="fas fa-paper-plane"></i> Resend Offer Email
        </button>
      </div>
    </div>
  </div>
</div>

<script>
// Show/hide other reason field
document.querySelector('#resendForm-{{ submission_id }} select[name="resend_reason"]')
  .addEventListener('change', function() {
    document.getElementById('otherReasonField').style.display = 
      this.value === 'other' ? 'block' : 'none';
  });
</script>
```

### Controller Method: `resendOfferLetter()`

```php
/**
 * Resend offer letter to student.
 *
 * Route: /dean/submission/{submission_id}/resend-offer
 */
public function resendOfferLetter($submission_id, Request $request) {
  // Validate form submission
  $reason = $request->request->get('resend_reason');
  $other_reason = $request->request->get('other_reason');
  $expiry_days = (int) $request->request->get('expiry_days', 15);
  
  // Use other_reason if reason is 'other'
  if ($reason === 'other' && $other_reason) {
    $reason = $other_reason;
  }
  
  try {
    // Call service to resend
    $result = $this->offerManagementService->resendOfferEmail(
      $submission_id,
      $reason,
      $expiry_days
    );
    
    if ($result['success']) {
      $this->messenger()->addStatus(
        $this->t('Offer successfully resent to student. New expiry: @date. Resends used: @count/3', [
          '@date' => date('F d, Y h:i A', $result['expires_at']),
          '@count' => $result['resend_count'],
        ])
      );
    } else {
      $this->messenger()->addError($this->t('Failed to resend offer email.'));
    }
    
  } catch (\Exception $e) {
    $this->messenger()->addError($this->t('Error: @message', [
      '@message' => $e->getMessage(),
    ]));
  }
  
  // Redirect back to listing
  return $this->redirect('avt_internship.dean_applications');
}
```

### Maximum Resend Logic:

- **Maximum 3 resends per offer**
- After 3rd resend, "Resend" button is disabled
- Badge shows: "Cannot Resend (Limit Reached)"
- Dean must contact student via phone/alternate method
- Option to cancel and create fresh offer (resets count)

---

## 📝 Summary

**Recommended Approach:**
- ✅ **Admin Settings Page** (`/admin/internship/offer-settings`) - Complete control over system
- ✅ Enhanced `DeanDashboardController` with offer status tracking
- ✅ New `OfferAcceptanceController` for student-facing pages
- ✅ New `OfferManagementService` for token generation & tracking
- ✅ New `OfferLetterSettingsForm` for configuration management
- ✅ Two custom database tables (documents + offer_tracking)
- ✅ Time-bound secure tokens with automatic expiry
- ✅ Complete email workflow (offer, reminders, confirmations)
- ✅ **Configurable email templates** - Dean can edit via rich text editor
- ✅ **Flexible expiry settings** - Choose from 7-60 days
- ✅ **Adjustable resend limits** - Configure max resends (1-unlimited)
- ✅ Manual offer generation for better control
- ✅ Automatic status updates based on student response
- ✅ Cron job for expiry checking and reminders

**Benefits:**
- ✅ Complete offer acceptance tracking
- ✅ Time-bound secure links prevent misuse
- ✅ Automatic expiry management
- ✅ Clear audit trail for all actions
- ✅ Email reminders prevent missed deadlines
- ✅ Student-friendly acceptance interface
- ✅ Admin has full visibility of offer status
- ✅ Scalable architecture for future enhancements

**Key Features:**
- 🔒 **Secure**: Token-based authentication, IP tracking
- ⏰ **Time-Bound**: Configurable expiry (7-30 days)
- 📧 **Automated**: Email notifications at each step
- 📊 **Trackable**: Complete audit trail with resend history
- 🔄 **Resendable**: Can resend expired/undelivered offers (max 3 times)
  - Multiple resend reasons supported
  - New token generated each time
  - Old token automatically invalidated
  - Resend count tracking and limits
- 📱 **Mobile-Friendly**: Responsive acceptance page
- 🎯 **User-Friendly**: Simple Accept/Reject interface
- ⚠️ **Fail-Safe**: Handles email delivery issues gracefully

**Resend Offer Features:**
- ✅ **Multiple Resend Reasons**: expired, not_received, student_request, technical_issue, other
- ✅ **Resend Limits**: Maximum 3 resends per offer to prevent abuse
- ✅ **Token Regeneration**: New secure token generated, old token invalidated
- ✅ **Configurable Expiry**: Dean selects new deadline (7, 15, or 30 days)
- ✅ **Resend Counter**: Tracks and displays resend count (e.g., "1 of 3 used")
- ✅ **Special Email Template**: Resend emails have distinct [RESENT] badge
- ✅ **Audit Trail**: Logs all resend actions with reason and timestamp
- ✅ **UI Validation**: Cannot resend if already accepted/rejected or limit reached

**Settings Page Features:**
- ⚙️ **8 Configuration Categories**: Email, Expiry, Resend, Reminder, PDF, UI, Security, Notifications
- 📧 **Rich Text Email Templates**: Edit offer, resend, reminder emails with WYSIWYG editor
- 🔍 **Live Email Preview**: Preview templates with sample data before saving
- ⏰ **Flexible Expiry Options**: 7-60 days, configurable per-offer or default
- 🔄 **Resend Configuration**: Max limit (1-unlimited), cooldown period, custom reasons
- 📄 **PDF Customization**: Header/footer, signatory details, digital signature upload
- 🎨 **UI Customization**: Date formats, status badge colors, display options
- 🔒 **Security Controls**: Token length, IP tracking, rate limiting, access logging
- 📱 **Token System**: Available variables documented for easy template editing
- ✅ **Form Validation**: Prevents invalid configurations
- 💾 **Config Export/Import**: Settings can be version controlled

---

## 📅 IMPLEMENTATION TIMELINE - 4 Week Plan

### **Week 1: Foundation & Infrastructure** (Days 1-7)

#### Day 1-2: Environment Setup & Dependencies
```bash
# Install required modules
composer require drupal/entity_print
composer require dompdf/dompdf
lando drush en entity_print -y

# Configure Entity Print
# Admin > Configuration > Content authoring > Entity Print
# Select Dompdf as PDF engine
# Test PDF generation
```

**Tasks:**
- ✅ Install and configure Entity Print
- ✅ Install Dompdf library
- ✅ Test basic PDF generation
- ✅ Configure file directories (`public://offer_letters/`, `public://offer_signatures/`)
- ✅ Set up logging for debugging

**Deliverables:**
- PDF generation working
- File upload directories created
- Entity Print configured

---

#### Day 3-4: Database Schema Creation

**File:** `avt_internship.install`

```php
/**
 * Implements hook_schema().
 */
function avt_internship_schema() {
  $schema = [];

  // Documents table
  $schema['avt_internship_documents'] = [
    'description' => 'Stores generated document information',
    'fields' => [
      'id' => [
        'type' => 'serial',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'submission_id' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'document_type' => [
        'type' => 'varchar',
        'length' => 50,
        'not null' => TRUE,
        'description' => 'offer_letter, certificate',
      ],
      'file_id' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'description' => 'Reference to file_managed table',
      ],
      'document_number' => [
        'type' => 'varchar',
        'length' => 100,
        'description' => 'Unique document number',
      ],
      'generated_by' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
        'description' => 'User ID who generated',
      ],
      'generated_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
        'description' => 'Timestamp',
      ],
      'sent_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'description' => 'Email sent timestamp',
      ],
      'metadata' => [
        'type' => 'text',
        'size' => 'big',
        'description' => 'JSON metadata',
      ],
    ],
    'primary key' => ['id'],
    'indexes' => [
      'submission' => ['submission_id'],
      'type' => ['document_type'],
    ],
  ];

  // Offer tracking table
  $schema['avt_internship_offer_tracking'] = [
    'description' => 'Tracks offer letter acceptance/rejection',
    'fields' => [
      'id' => [
        'type' => 'serial',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'submission_id' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'document_id' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'offer_token' => [
        'type' => 'varchar',
        'length' => 255,
        'not null' => TRUE,
      ],
      'status' => [
        'type' => 'varchar',
        'length' => 20,
        'not null' => TRUE,
        'default' => 'pending',
      ],
      'sent_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
      ],
      'expires_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
      ],
      'responded_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
      ],
      'response_type' => [
        'type' => 'varchar',
        'length' => 20,
      ],
      'rejection_reason' => [
        'type' => 'text',
      ],
      'acceptance_ip' => [
        'type' => 'varchar',
        'length' => 45,
      ],
      'reminder_sent_count' => [
        'type' => 'int',
        'size' => 'tiny',
        'default' => 0,
      ],
      'last_reminder_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
      ],
      'resend_count' => [
        'type' => 'int',
        'size' => 'tiny',
        'default' => 0,
      ],
      'resend_reason' => [
        'type' => 'varchar',
        'length' => 100,
      ],
      'last_resent_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
      ],
    ],
    'primary key' => ['id'],
    'unique keys' => [
      'token' => ['offer_token'],
    ],
    'indexes' => [
      'submission' => ['submission_id'],
      'status' => ['status'],
      'expires' => ['expires_at'],
    ],
  ];

  return $schema;
}
```

**Run:**
```bash
# Create tables
lando drush updatedb -y

# Verify tables created
lando drush sqlq "SHOW TABLES LIKE 'avt_internship_%'"
```

**Deliverables:**
- ✅ Two database tables created
- ✅ Schema properly indexed
- ✅ Update hooks working

---

#### Day 5-7: Settings Form & Configuration

**File:** `src/Form/OfferLetterSettingsForm.php`

Create complete settings form with all 8 categories (use code from settings section above).

**File:** `config/install/avt_internship.offer_letter_settings.yml`

```yaml
# Default configuration
offer_email_subject: 'Internship Offer Letter - IIST'
resend_email_subject: '[RESENT] Internship Offer Letter - IIST (Action Required)'
sender_name: 'IIST Dean Office'
sender_email: 'dean@iist.ac.in'
reply_to_email: 'dean@iist.ac.in'
default_expiry_days: 15
allow_custom_expiry: true
expiry_options:
  - 7
  - 15
  - 30
max_resend_limit: 3
resend_cooldown: 60
resend_default_expiry: 15
invalidate_old_token: true
send_reminders: true
reminder_schedule:
  - 3
auto_expire_enabled: true
cron_frequency: 21600
token_length: 64
track_ip: true
require_confirmation: true
notify_on_accept: true
notify_on_reject: true
```

**Route:** Add to `avt_internship.routing.yml`

```yaml
avt_internship.offer_settings:
  path: '/admin/internship/offer-settings'
  defaults:
    _form: '\Drupal\avt_internship\Form\OfferLetterSettingsForm'
    _title: 'Offer Letter System Settings'
  requirements:
    _role: 'dean_sa'
  options:
    _admin_route: TRUE
```

**Test:**
```bash
lando drush cr
# Navigate to /admin/internship/offer-settings
# Verify all fields display correctly
```

**Deliverables:**
- ✅ Settings form complete
- ✅ Default configuration file
- ✅ Route accessible by Dean/SA
- ✅ Form saves and loads settings

---

### **Week 2: Core Services & Controllers** (Days 8-14)

#### Day 8-10: Document Generation Service

**File:** `src/Service/DocumentGenerationService.php`

```php
<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\file\Entity\File;

/**
 * Service for generating offer letters and certificates.
 */
class DocumentGenerationService {

  protected $database;
  protected $configFactory;
  protected $currentUser;

  public function __construct(Connection $database, ConfigFactoryInterface $config_factory, AccountProxyInterface $current_user) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
  }

  /**
   * Generate offer letter PDF.
   */
  public function generateOfferLetter($submission_id) {
    // Load submission data
    $submission = $this->loadSubmission($submission_id);
    $data = $submission->getData();
    
    // Load settings
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    
    // Prepare template variables
    $variables = [
      'student_name' => $data['name'] ?? '',
      'student_email' => $data['email'] ?? '',
      'programme' => $data['programme'] ?? '',
      'institution' => $data['name_and_location_of_institution'] ?? '',
      'faculty_name' => $this->getFacultyName($data['faculty_supervisor']),
      'start_date' => $data['from_date'] ?? '',
      'end_date' => $data['to_date'] ?? '',
      'document_number' => $this->generateDocumentNumber('OFFER'),
      'generated_date' => date($config->get('date_format') ?? 'F d, Y'),
      'signatory_name' => $config->get('signatory_name') ?? 'Dean',
      'signatory_title' => $config->get('signatory_title') ?? 'Dean (Student Affairs)',
      'letter_header' => $config->get('letter_header.value') ?? '',
      'letter_footer' => $config->get('letter_footer.value') ?? '',
      'terms_and_conditions' => $config->get('terms_and_conditions.value') ?? '',
      'required_documents' => $config->get('required_documents_text') ?? '',
    ];
    
    // Generate PDF using Entity Print
    $pdf_content = $this->generatePDF('offer-letter', $variables);
    
    // Save PDF file
    $file = $this->savePDFFile($pdf_content, "offer_letter_{$submission_id}.pdf");
    
    // Save to documents table
    $document_id = $this->database->insert('avt_internship_documents')
      ->fields([
        'submission_id' => $submission_id,
        'document_type' => 'offer_letter',
        'file_id' => $file->id(),
        'document_number' => $variables['document_number'],
        'generated_by' => $this->currentUser->id(),
        'generated_at' => time(),
        'metadata' => json_encode($variables),
      ])
      ->execute();
    
    return [
      'success' => TRUE,
      'document_id' => $document_id,
      'file_id' => $file->id(),
      'file_url' => $file->createFileUrl(),
    ];
  }

  /**
   * Generate unique document number.
   */
  protected function generateDocumentNumber($type) {
    $year = date('Y');
    $count = $this->database->select('avt_internship_documents', 'd')
      ->condition('document_type', 'offer_letter')
      ->condition('generated_at', strtotime('January 1, ' . $year), '>=')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return sprintf('IIST/%s/%s/%04d', $type, $year, $count + 1);
  }

  // Additional helper methods...
}
```

**Register Service:** `avt_internship.services.yml`

```yaml
services:
  avt_internship.document_generation:
    class: Drupal\avt_internship\Service\DocumentGenerationService
    arguments: ['@database', '@config.factory', '@current_user']

  avt_internship.offer_management:
    class: Drupal\avt_internship\Service\OfferManagementService
    arguments: ['@database', '@config.factory', '@plugin.manager.mail', '@current_user']
```

**Deliverables:**
- ✅ DocumentGenerationService complete
- ✅ PDF generation working
- ✅ Document numbering system
- ✅ Files saved to database

---

#### Day 11-12: Offer Management Service

**File:** `src/Service/OfferManagementService.php`

Implement all methods:
- `generateOfferToken()`
- `sendOfferLetterEmail()`
- `resendOfferEmail()`
- `canResendOffer()`
- `validateOfferToken()`
- `acceptOffer()`
- `rejectOffer()`
- `getOfferStatus()`

**Deliverables:**
- ✅ OfferManagementService complete
- ✅ Token generation working
- ✅ Email sending functional
- ✅ Resend logic implemented

---

#### Day 13-14: Controllers

**File:** `src/Controller/DocumentGenerationController.php`

Methods:
- `generateOfferLetter()`
- `sendOfferLetter()`
- `resendOfferLetter()`
- `downloadOfferLetter()`
- `offerManager()`

**File:** `src/Controller/OfferAcceptanceController.php`

Methods:
- `offerAcceptancePage()`
- `acceptOffer()`
- `rejectOffer()`
- `thankYouPage()`

**Add Routes:** `avt_internship.routing.yml`

**Deliverables:**
- ✅ All controller methods working
- ✅ Routes accessible
- ✅ Proper permissions

---

### **Week 3: Templates, UI & Email** (Days 15-21)

#### Day 15-16: Twig Templates

**File:** `templates/documents/offer-letter.html.twig`
**File:** `templates/documents/completion-certificate.html.twig`
**File:** `templates/documents/offer-acceptance-page.html.twig`

Create all templates from plan.

**Deliverables:**
- ✅ Three Twig templates created
- ✅ Templates render correctly
- ✅ Token replacement working

---

#### Day 17-18: Enhanced Dean Dashboard

Enhance `DeanDashboardController::deanWebformApplications()`

Add:
- Offer status column
- Document action buttons
- Resend buttons with counter
- Modal triggers

**Deliverables:**
- ✅ Enhanced listing page
- ✅ Offer status badges
- ✅ Action buttons functional

---

#### Day 19-20: Email Templates

**File:** `src/Mail/OfferLetterMail.php`

Implement mail hooks:
- `hook_mail()`
- Email template loading from config
- Token replacement
- Attachment handling

**Deliverables:**
- ✅ Email system working
- ✅ Templates use config values
- ✅ Attachments working

---

#### Day 21: Modals & JavaScript

Create:
- Resend offer modal
- Send offer modal
- Confirmation dialogs

**File:** `js/offer-management.js`

**Deliverables:**
- ✅ Modals functional
- ✅ AJAX interactions working
- ✅ Form validation

---

### **Week 4: Automation & Testing** (Days 22-28)

#### Day 22-23: Cron Job

**File:** `src/Cron/OfferExpiryCheck.php`

```php
/**
 * Check and mark expired offers.
 */
public function checkExpiredOffers() {
  $config = \Drupal::config('avt_internship.offer_letter_settings');
  
  if (!$config->get('auto_expire_enabled')) {
    return;
  }
  
  $current_time = time();
  
  // Find expired offers
  $expired = $this->database->select('avt_internship_offer_tracking', 'o')
    ->fields('o')
    ->condition('status', 'sent')
    ->condition('expires_at', $current_time, '<')
    ->execute()
    ->fetchAll();
  
  foreach ($expired as $offer) {
    $this->database->update('avt_internship_offer_tracking')
      ->fields(['status' => 'expired'])
      ->condition('id', $offer->id)
      ->execute();
    
    // Notify admin if enabled
    if ($config->get('notify_on_expire')) {
      $this->notifyAdmin($offer);
    }
  }
}
```

**Register Cron:** `avt_internship.module`

```php
/**
 * Implements hook_cron().
 */
function avt_internship_cron() {
  $config = \Drupal::config('avt_internship.offer_letter_settings');
  $frequency = $config->get('cron_frequency') ?? 21600; // 6 hours
  
  $last_run = \Drupal::state()->get('avt_internship.offer_cron_last_run', 0);
  
  if (time() - $last_run > $frequency) {
    $cron = \Drupal::service('avt_internship.offer_cron');
    $cron->checkExpiredOffers();
    $cron->sendReminders();
    
    \Drupal::state()->set('avt_internship.offer_cron_last_run', time());
  }
}
```

**Deliverables:**
- ✅ Cron job functional
- ✅ Automatic expiry working
- ✅ Reminder emails sending

---

#### Day 24-25: Testing

Create test scenarios:
1. Generate offer letter
2. Send offer email
3. Student accepts offer
4. Student rejects offer
5. Offer expires
6. Resend offer (all reasons)
7. Settings changes apply
8. Cron job runs

**Deliverables:**
- ✅ All workflows tested
- ✅ Edge cases handled
- ✅ Error logging working

---

#### Day 26-27: Documentation

Create:
- Admin user guide (PDF)
- Settings documentation
- Troubleshooting guide
- Video walkthrough

**Deliverables:**
- ✅ User documentation
- ✅ Technical documentation
- ✅ Training materials

---

#### Day 28: Production Deployment

**Deployment Checklist:**
```bash
# 1. Backup database
lando drush sql:dump > backup_$(date +%Y%m%d).sql

# 2. Export configuration
lando drush cex -y

# 3. Git commit
git add .
git commit -m "Offer Letter System - Complete Implementation"
git push origin master

# 4. Production deployment
# (Transfer files to production server)

# 5. Run updates
drush updatedb -y
drush cr

# 6. Import configuration
drush cim -y

# 7. Test on production
# - Generate test offer
# - Send test email
# - Verify cron job

# 8. Monitor logs
drush watchdog:tail
```

**Deliverables:**
- ✅ Code deployed to production
- ✅ Database updated
- ✅ System functional
- ✅ Monitoring enabled

---

## 📊 Implementation Checklist

### Foundation (Week 1)
- [ ] Entity Print installed & configured
- [ ] Database tables created
- [ ] Settings form complete
- [ ] Default config file created
- [ ] File directories set up

### Core (Week 2)
- [ ] DocumentGenerationService complete
- [ ] OfferManagementService complete
- [ ] DocumentGenerationController complete
- [ ] OfferAcceptanceController complete
- [ ] All routes defined

### UI (Week 3)
- [ ] Offer letter template
- [ ] Certificate template
- [ ] Acceptance page template
- [ ] Enhanced dean dashboard
- [ ] Email templates
- [ ] Modals & JavaScript

### Automation (Week 4)
- [ ] Cron job implemented
- [ ] Auto-expiry working
- [ ] Reminder emails sending
- [ ] Complete testing done
- [ ] Documentation created
- [ ] Production deployment

---

## 🎯 Quick Start Commands

```bash
# Day 1: Install dependencies
composer require drupal/entity_print dompdf/dompdf
lando drush en entity_print -y

# Day 3: Create database
lando drush updatedb -y

# Day 5: Clear cache after settings form
lando drush cr

# Day 8: Test document generation
lando drush php:eval "print_r(\Drupal::service('avt_internship.document_generation')->generateOfferLetter(69));"

# Day 11: Test email sending
lando drush php:eval "\Drupal::service('avt_internship.offer_management')->sendOfferLetterEmail(69, 123);"

# Day 22: Test cron manually
lando drush cron

# Production: Full deployment
drush updatedb -y && drush cim -y && drush cr
```

---

## 🚀 Success Criteria

**System is ready when:**
1. ✅ Dean can configure all settings via UI
2. ✅ Offer letters generate with custom templates
3. ✅ Emails send with configured sender
4. ✅ Students can accept/reject via secure link
5. ✅ Resend works with all reasons (max 3 times)
6. ✅ Offers expire automatically via cron
7. ✅ Reminder emails send before expiry
8. ✅ All actions logged and tracked
9. ✅ Settings changes apply immediately
10. ✅ System handles errors gracefully

**Timeline: 4 weeks (28 days)**  
**Resources: 1 developer, full-time**  
**Complexity: Medium-High**

