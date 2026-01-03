<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Service for managing offer letters and acceptance workflow.
 */
class OfferLetterService {

  use StringTranslationTrait;

  /**
   * Offer status constants.
   */
  const OFFER_PENDING = 'pending';
  const OFFER_SENT = 'sent';
  const OFFER_ACCEPTED = 'accepted';
  const OFFER_REJECTED = 'rejected';
  const OFFER_EXPIRED = 'expired';
  const OFFER_CANCELLED = 'cancelled';

  /**
   * Document type constants.
   */
  const DOC_OFFER_LETTER = 'offer_letter';
  const DOC_APPOINTMENT_LETTER = 'appointment_letter';
  const DOC_CERTIFICATE = 'certificate';
  const DOC_EXTENSION_LETTER = 'extension_letter';

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The lifecycle management service.
   *
   * @var \Drupal\avt_opportunity\Service\LifecycleManagementService
   */
  protected $lifecycleService;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Constructs an OfferLetterService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\avt_opportunity\Service\LifecycleManagementService $lifecycle_service
   *   The lifecycle management service.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   The file system service.
   */
  public function __construct(
    Connection $database,
    AccountInterface $current_user,
    LifecycleManagementService $lifecycle_service,
    FileSystemInterface $file_system
  ) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->lifecycleService = $lifecycle_service;
    $this->fileSystem = $file_system;
  }

  /**
   * Create and send offer letter.
   *
   * @param int $application_id
   *   The application ID.
   * @param array $offer_data
   *   Additional offer data (validity_days, custom_message, etc.).
   *
   * @return array
   *   Result array with success status and message.
   */
  public function createAndSendOffer($application_id, array $offer_data = []) {
    $application = $this->lifecycleService->getApplication($application_id);
    if (!$application) {
      return ['success' => FALSE, 'message' => $this->t('Application not found.')];
    }

    // Check if already has pending/sent offer
    $existing = $this->getActiveOffer($application_id);
    if ($existing) {
      return ['success' => FALSE, 'message' => $this->t('An active offer already exists for this application.')];
    }

    // Load webform submission for candidate details
    $submission = WebformSubmission::load($application['submission_id']);
    if (!$submission) {
      return ['success' => FALSE, 'message' => $this->t('Webform submission not found.')];
    }

    $now = \Drupal::time()->getRequestTime();
    $validity_days = $offer_data['validity_days'] ?? 7;
    $expires_at = $now + ($validity_days * 86400);

    // Generate secure token
    $token = $this->generateSecureToken();

    // Create offer tracking record
    $offer_id = $this->database->insert('avt_opportunity_offer_tracking')
      ->fields([
        'application_id' => $application_id,
        'submission_id' => $application['submission_id'],
        'offer_token' => $token,
        'status' => self::OFFER_PENDING,
        'expires_at' => $expires_at,
        'created_at' => $now,
      ])
      ->execute();

    // Generate offer letter document
    $document_result = $this->generateOfferLetterDocument($application_id, $submission, $offer_data);

    if ($document_result['success']) {
      // Update offer with document ID
      $this->database->update('avt_opportunity_offer_tracking')
        ->fields(['document_id' => $document_result['document_id']])
        ->condition('id', $offer_id)
        ->execute();
    }

    // Send email
    $email_result = $this->sendOfferEmail($application_id, $submission, $token, $expires_at, $offer_data);

    if ($email_result['success']) {
      // Update status to sent
      $this->database->update('avt_opportunity_offer_tracking')
        ->fields([
          'status' => self::OFFER_SENT,
          'sent_at' => $now,
        ])
        ->condition('id', $offer_id)
        ->execute();

      // Update lifecycle status
      $this->lifecycleService->updateLifecycleStatus(
        $application_id,
        LifecycleManagementService::LIFECYCLE_OFFER_SENT,
        'Offer letter sent via email'
      );

      return [
        'success' => TRUE,
        'message' => $this->t('Offer letter sent successfully.'),
        'offer_id' => $offer_id,
        'token' => $token,
      ];
    }

    return [
      'success' => FALSE,
      'message' => $email_result['message'] ?? $this->t('Failed to send offer email.'),
    ];
  }

  /**
   * Process offer acceptance.
   *
   * @param string $token
   *   The offer token.
   *
   * @return array
   *   Result array.
   */
  public function acceptOffer($token) {
    $offer = $this->getOfferByToken($token);

    if (!$offer) {
      return ['success' => FALSE, 'message' => $this->t('Invalid or expired offer link.')];
    }

    if ($offer['status'] !== self::OFFER_SENT) {
      return ['success' => FALSE, 'message' => $this->t('This offer has already been responded to or is no longer valid.')];
    }

    $now = \Drupal::time()->getRequestTime();

    if ($now > $offer['expires_at']) {
      // Mark as expired
      $this->database->update('avt_opportunity_offer_tracking')
        ->fields(['status' => self::OFFER_EXPIRED])
        ->condition('id', $offer['id'])
        ->execute();
      return ['success' => FALSE, 'message' => $this->t('This offer has expired. Please contact the administration.')];
    }

    // Update offer tracking
    $request = \Drupal::request();
    $this->database->update('avt_opportunity_offer_tracking')
      ->fields([
        'status' => self::OFFER_ACCEPTED,
        'responded_at' => $now,
        'response_type' => 'accept',
        'acceptance_ip' => $request ? $request->getClientIp() : NULL,
      ])
      ->condition('id', $offer['id'])
      ->execute();

    // Update lifecycle status
    $this->lifecycleService->updateLifecycleStatus(
      $offer['application_id'],
      LifecycleManagementService::LIFECYCLE_OFFER_ACCEPTED,
      'Candidate accepted offer via link'
    );

    // Send confirmation emails
    $this->sendAcceptanceConfirmation($offer);

    return [
      'success' => TRUE,
      'message' => $this->t('You have successfully accepted the offer. You will receive further instructions via email.'),
    ];
  }

  /**
   * Process offer rejection.
   *
   * @param string $token
   *   The offer token.
   * @param string|null $reason
   *   Optional rejection reason.
   *
   * @return array
   *   Result array.
   */
  public function rejectOffer($token, $reason = NULL) {
    $offer = $this->getOfferByToken($token);

    if (!$offer) {
      return ['success' => FALSE, 'message' => $this->t('Invalid or expired offer link.')];
    }

    if ($offer['status'] !== self::OFFER_SENT) {
      return ['success' => FALSE, 'message' => $this->t('This offer has already been responded to or is no longer valid.')];
    }

    $now = \Drupal::time()->getRequestTime();
    $request = \Drupal::request();

    // Update offer tracking
    $this->database->update('avt_opportunity_offer_tracking')
      ->fields([
        'status' => self::OFFER_REJECTED,
        'responded_at' => $now,
        'response_type' => 'reject',
        'rejection_reason' => $reason,
        'acceptance_ip' => $request ? $request->getClientIp() : NULL,
      ])
      ->condition('id', $offer['id'])
      ->execute();

    // Update lifecycle status
    $this->lifecycleService->updateLifecycleStatus(
      $offer['application_id'],
      LifecycleManagementService::LIFECYCLE_OFFER_REJECTED,
      'Candidate rejected offer: ' . ($reason ?? 'No reason provided')
    );

    // Send notification to admin
    $this->sendRejectionNotification($offer, $reason);

    return [
      'success' => TRUE,
      'message' => $this->t('Your response has been recorded. Thank you for letting us know.'),
    ];
  }

  /**
   * Get offer by token.
   *
   * @param string $token
   *   The offer token.
   *
   * @return array|null
   *   Offer data or NULL.
   */
  public function getOfferByToken($token) {
    $query = $this->database->select('avt_opportunity_offer_tracking', 'o')
      ->fields('o')
      ->condition('offer_token', $token);

    return $query->execute()->fetchAssoc();
  }

  /**
   * Get active offer for application.
   *
   * @param int $application_id
   *   The application ID.
   *
   * @return array|null
   *   Active offer data or NULL.
   */
  public function getActiveOffer($application_id) {
    $query = $this->database->select('avt_opportunity_offer_tracking', 'o')
      ->fields('o')
      ->condition('application_id', $application_id)
      ->condition('status', [self::OFFER_PENDING, self::OFFER_SENT], 'IN');

    return $query->execute()->fetchAssoc();
  }

  /**
   * Get all offers for application.
   *
   * @param int $application_id
   *   The application ID.
   *
   * @return array
   *   Array of offers.
   */
  public function getOffersForApplication($application_id) {
    $query = $this->database->select('avt_opportunity_offer_tracking', 'o')
      ->fields('o')
      ->condition('application_id', $application_id)
      ->orderBy('created_at', 'DESC');

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Cancel an offer.
   *
   * @param int $offer_id
   *   The offer ID.
   * @param string|null $reason
   *   Cancellation reason.
   *
   * @return bool
   *   TRUE if cancelled successfully.
   */
  public function cancelOffer($offer_id, $reason = NULL) {
    $offer = $this->database->select('avt_opportunity_offer_tracking', 'o')
      ->fields('o')
      ->condition('id', $offer_id)
      ->execute()
      ->fetchAssoc();

    if (!$offer || !in_array($offer['status'], [self::OFFER_PENDING, self::OFFER_SENT])) {
      return FALSE;
    }

    $this->database->update('avt_opportunity_offer_tracking')
      ->fields([
        'status' => self::OFFER_CANCELLED,
        'rejection_reason' => $reason ?? 'Cancelled by admin',
      ])
      ->condition('id', $offer_id)
      ->execute();

    return TRUE;
  }

  /**
   * Send reminder for pending offer.
   *
   * @param int $offer_id
   *   The offer ID.
   *
   * @return bool
   *   TRUE if reminder sent.
   */
  public function sendReminder($offer_id) {
    $offer = $this->database->select('avt_opportunity_offer_tracking', 'o')
      ->fields('o')
      ->condition('id', $offer_id)
      ->execute()
      ->fetchAssoc();

    if (!$offer || $offer['status'] !== self::OFFER_SENT) {
      return FALSE;
    }

    $application = $this->lifecycleService->getApplication($offer['application_id']);
    $submission = WebformSubmission::load($offer['submission_id']);

    if (!$submission) {
      return FALSE;
    }

    // Send reminder email
    $data = $submission->getData();
    $candidate_email = $data['email'] ?? $data['applicant_email'] ?? NULL;

    if (!$candidate_email) {
      return FALSE;
    }

    $candidate_name = $data['full_name'] ?? $data['applicant_name'] ?? 'Candidate';
    $post_title = $data['post_applying_for_label'] ?? $data['post_applying_for'] ?? 'Position';

    $accept_url = Url::fromRoute('avt_opportunity.offer_response', [
      'token' => $offer['offer_token'],
      'action' => 'accept',
    ], ['absolute' => TRUE])->toString();

    $reject_url = Url::fromRoute('avt_opportunity.offer_response', [
      'token' => $offer['offer_token'],
      'action' => 'reject',
    ], ['absolute' => TRUE])->toString();

    $days_left = max(0, ceil(($offer['expires_at'] - \Drupal::time()->getRequestTime()) / 86400));
    $expires_date = date('F d, Y', $offer['expires_at']);

    // Check for development mode - skip email sending
    if (function_exists('avt_opportunity_is_development_mode') && avt_opportunity_is_development_mode()) {
      \Drupal::logger('avt_opportunity')->notice('DEV MODE: Skipped reminder email to @email', [
        '@email' => $candidate_email,
      ]);
    }
    else {
      // Use EmailTemplateHelper for dynamic templates
      /** @var \Drupal\avt_opportunity\Helper\EmailTemplateHelper $email_helper */
      $email_helper = \Drupal::service('avt_opportunity.email_template_helper');

      // Prepare tokens for template
      $tokens = [
        'candidate_name' => $candidate_name,
        'post_title' => $post_title,
        'days_remaining' => $days_left,
        'expiry_date' => $expires_date,
        'accept_url' => $accept_url,
        'decline_url' => $reject_url,
      ];

      // Send templated email
      $email_helper->sendTemplatedEmail('reminder', $candidate_email, $tokens, $candidate_name);
    }

    // Update reminder count
    $now = \Drupal::time()->getRequestTime();
    $this->database->update('avt_opportunity_offer_tracking')
      ->fields([
        'reminder_count' => $offer['reminder_count'] + 1,
        'last_reminder_at' => $now,
      ])
      ->condition('id', $offer_id)
      ->execute();

    return TRUE;
  }

  /**
   * Generate secure token.
   *
   * @return string
   *   Secure token.
   */
  protected function generateSecureToken() {
    return bin2hex(random_bytes(32));
  }

  /**
   * Generate offer letter document.
   *
   * @param int $application_id
   *   The application ID.
   * @param \Drupal\webform\Entity\WebformSubmission $submission
   *   The webform submission.
   * @param array $offer_data
   *   Additional offer data.
   *
   * @return array
   *   Result with document_id.
   */
  protected function generateOfferLetterDocument($application_id, WebformSubmission $submission, array $offer_data) {
    // Generate document number
    $year = date('Y');
    $count = $this->database->select('avt_opportunity_documents', 'd')
      ->condition('document_type', self::DOC_OFFER_LETTER)
      ->condition('generated_at', strtotime("$year-01-01"), '>=')
      ->countQuery()
      ->execute()
      ->fetchField();

    $document_number = sprintf('IIST/OPP/OFFER/%s/%03d', $year, $count + 1);

    $now = \Drupal::time()->getRequestTime();

    // Create document record
    $document_id = $this->database->insert('avt_opportunity_documents')
      ->fields([
        'application_id' => $application_id,
        'submission_id' => $submission->id(),
        'document_type' => self::DOC_OFFER_LETTER,
        'document_number' => $document_number,
        'generated_by' => $this->currentUser->id(),
        'generated_at' => $now,
        'metadata' => json_encode($offer_data),
      ])
      ->execute();

    return [
      'success' => TRUE,
      'document_id' => $document_id,
      'document_number' => $document_number,
    ];
  }

  /**
   * Send offer email.
   *
   * @param int $application_id
   *   The application ID.
   * @param \Drupal\webform\Entity\WebformSubmission $submission
   *   The webform submission.
   * @param string $token
   *   The offer token.
   * @param int $expires_at
   *   Expiry timestamp.
   * @param array $offer_data
   *   Additional offer data.
   *
   * @return array
   *   Result array.
   */
  protected function sendOfferEmail($application_id, WebformSubmission $submission, $token, $expires_at, array $offer_data) {
    $data = $submission->getData();

    // Get candidate email
    $candidate_email = $data['email'] ?? $data['applicant_email'] ?? NULL;
    if (!$candidate_email) {
      return ['success' => FALSE, 'message' => $this->t('Candidate email not found.')];
    }

    $candidate_name = $data['full_name'] ?? $data['applicant_name'] ?? 'Candidate';
    $post_title = $data['post_applying_for_label'] ?? $data['post_applying_for'] ?? 'Position';
    $department_name = $data['department_applying_to_label'] ?? $data['department_applying_to'] ?? '';

    // Generate URLs
    $accept_url = Url::fromRoute('avt_opportunity.offer_response', [
      'token' => $token,
      'action' => 'accept',
    ], ['absolute' => TRUE])->toString();

    $reject_url = Url::fromRoute('avt_opportunity.offer_response', [
      'token' => $token,
      'action' => 'reject',
    ], ['absolute' => TRUE])->toString();

    $expires_date = date('F d, Y', $expires_at);

    // Check for development mode - skip email sending but simulate success
    if (function_exists('avt_opportunity_is_development_mode') && avt_opportunity_is_development_mode()) {
      \Drupal::logger('avt_opportunity')->notice('DEV MODE: Skipped offer email to @email. Accept URL: @accept, Reject URL: @reject', [
        '@email' => $candidate_email,
        '@accept' => $accept_url,
        '@reject' => $reject_url,
      ]);
      return ['success' => TRUE, 'message' => 'DEV MODE: Email skipped'];
    }

    // Use EmailTemplateHelper for dynamic templates
    /** @var \Drupal\avt_opportunity\Helper\EmailTemplateHelper $email_helper */
    $email_helper = \Drupal::service('avt_opportunity.email_template_helper');

    // Prepare tokens for template
    $tokens = [
      'candidate_name' => $candidate_name,
      'post_title' => $post_title,
      'department_name' => $department_name,
      'expiry_date' => $expires_date,
      'accept_url' => $accept_url,
      'decline_url' => $reject_url,
      'custom_message' => $offer_data['custom_message'] ?? '',
    ];

    // Send templated email
    $result = $email_helper->sendTemplatedEmail('offer', $candidate_email, $tokens, $candidate_name);

    return ['success' => $result, 'message' => $result ? 'Email sent' : 'Email failed'];
  }

  /**
   * Build offer email body.
   * @deprecated Use EmailTemplateHelper instead.
   */
  protected function buildOfferEmailBody($name, $data, $accept_url, $reject_url, $expires_date, $offer_data) {
    $post_title = $data['post_applying_for_label'] ?? $data['post_applying_for'] ?? 'Position';
    $custom_message = $offer_data['custom_message'] ?? '';

    return '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
          <h2 style="margin: 0;">🎉 Congratulations!</h2>
          <p style="margin: 10px 0 0 0;">Offer Letter</p>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px;">Dear ' . htmlspecialchars($name) . ',</p>
          
          <p>We are pleased to inform you that your application for <strong>' . htmlspecialchars($post_title) . '</strong> has been approved.</p>
          
          ' . ($custom_message ? '<p>' . nl2br(htmlspecialchars($custom_message)) . '</p>' : '') . '
          
          <p><strong>Please respond to this offer by ' . $expires_date . '.</strong></p>
          
          <div style="margin: 30px 0; text-align: center;">
            <a href="' . $accept_url . '" style="display: inline-block; padding: 15px 40px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin-right: 15px;">✅ Accept Offer</a>
            <a href="' . $reject_url . '" style="display: inline-block; padding: 15px 40px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">❌ Decline Offer</a>
          </div>
          
          <p style="font-size: 13px; color: #666;">
            If the buttons above don\'t work, copy and paste these links in your browser:<br>
            Accept: ' . $accept_url . '<br>
            Decline: ' . $reject_url . '
          </p>
        </div>
        
        <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
          <p style="margin: 0;"><strong>IIST Opportunity Team</strong></p>
          <p style="margin: 5px 0 0 0;">Indian Institute of Space Science and Technology</p>
        </div>
      </div>
    ';
  }

  /**
   * Build reminder email body.
   */
  protected function buildReminderEmailBody($data, $accept_url, $reject_url, $days_left) {
    $name = $data['full_name'] ?? $data['applicant_name'] ?? 'Candidate';

    return '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: #ffc107; color: #212529; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
          <h2 style="margin: 0;">⏰ Reminder: Response Required</h2>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px;">Dear ' . htmlspecialchars($name) . ',</p>
          
          <p>This is a reminder that your offer letter is awaiting response.</p>
          
          <p style="color: #dc3545; font-weight: bold;">⚠️ This offer expires in ' . $days_left . ' day(s).</p>
          
          <div style="margin: 30px 0; text-align: center;">
            <a href="' . $accept_url . '" style="display: inline-block; padding: 15px 40px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin-right: 15px;">✅ Accept Offer</a>
            <a href="' . $reject_url . '" style="display: inline-block; padding: 15px 40px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">❌ Decline Offer</a>
          </div>
        </div>
        
        <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
          <p style="margin: 0;"><strong>IIST Opportunity Team</strong></p>
        </div>
      </div>
    ';
  }

  /**
   * Send acceptance confirmation.
   */
  protected function sendAcceptanceConfirmation($offer) {
    $submission = WebformSubmission::load($offer['submission_id']);
    if (!$submission) {
      return;
    }

    $data = $submission->getData();
    $candidate_email = $data['email'] ?? $data['applicant_email'] ?? NULL;
    $candidate_name = $data['full_name'] ?? $data['applicant_name'] ?? 'Candidate';
    $post_title = $data['post_applying_for_label'] ?? $data['post_applying_for'] ?? 'Position';

    if ($candidate_email) {
      // Check for development mode - skip email sending
      if (function_exists('avt_opportunity_is_development_mode') && avt_opportunity_is_development_mode()) {
        \Drupal::logger('avt_opportunity')->notice('DEV MODE: Skipped acceptance confirmation email to @email', [
          '@email' => $candidate_email,
        ]);
      }
      else {
        // Use EmailTemplateHelper for dynamic templates
        /** @var \Drupal\avt_opportunity\Helper\EmailTemplateHelper $email_helper */
        $email_helper = \Drupal::service('avt_opportunity.email_template_helper');

        // Prepare tokens for template
        $tokens = [
          'candidate_name' => $candidate_name,
          'post_title' => $post_title,
        ];

        // Send templated email
        $email_helper->sendTemplatedEmail('acceptance', $candidate_email, $tokens, $candidate_name);
      }
    }
  }

  /**
   * Send rejection notification to admin.
   */
  protected function sendRejectionNotification($offer, $reason) {
    // Get email template helper
    /** @var \Drupal\avt_opportunity\Helper\EmailTemplateHelper $email_helper */
    $email_helper = \Drupal::service('avt_opportunity.email_template_helper');
    
    $settings = $email_helper->getGlobalEmailSettings();
    $admin_email = $settings['admin_email'] ?? '';
    
    if (empty($admin_email)) {
      return; // No admin email configured
    }

    $submission = WebformSubmission::load($offer['submission_id']);
    if (!$submission) {
      return;
    }

    $data = $submission->getData();
    $candidate_name = $data['full_name'] ?? $data['applicant_name'] ?? 'Candidate';

    // Prepare tokens
    $tokens = [
      'candidate_name' => $candidate_name,
      'rejection_reason' => $reason ?? 'Candidate declined without providing a reason',
    ];

    // Send templated email to admin
    $email_helper->sendTemplatedEmail('rejection', $admin_email, $tokens, 'Admin');
  }

  /**
   * Get documents for application.
   *
   * @param int $application_id
   *   The application ID.
   *
   * @return array
   *   Array of documents.
   */
  public function getDocumentsForApplication($application_id) {
    $query = $this->database->select('avt_opportunity_documents', 'd')
      ->fields('d')
      ->condition('application_id', $application_id)
      ->orderBy('generated_at', 'DESC');

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

}
