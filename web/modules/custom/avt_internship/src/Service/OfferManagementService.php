<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\file\Entity\File;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service for managing offer letter tokens, emails, and acceptance workflow.
 */
class OfferManagementService {

  use StringTranslationTrait;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs an OfferManagementService object.
   */
  public function __construct(Connection $database, ConfigFactoryInterface $config_factory, AccountProxyInterface $current_user, MailManagerInterface $mail_manager, RequestStack $request_stack) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
    $this->requestStack = $request_stack;
  }

  /**
   * Generate secure offer token.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $document_id
   *   The document ID.
   * @param int $expiry_days
   *   Number of days until token expires.
   *
   * @return array
   *   Result with token and expiry timestamp.
   */
  public function generateOfferToken($submission_id, $document_id, $expiry_days = NULL) {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    
    if ($expiry_days === NULL) {
      $expiry_days = $config->get('default_expiry_days') ?? 15;
    }

    $token_length = $config->get('token_length') ?? 64;
    $token = bin2hex(random_bytes($token_length / 2));
    $expires_at = strtotime("+{$expiry_days} days");

    // Insert into tracking table
    $this->database->insert('avt_internship_offer_tracking')
      ->fields([
        'submission_id' => $submission_id,
        'document_id' => $document_id,
        'offer_token' => $token,
        'status' => 'pending',
        'sent_at' => time(),
        'expires_at' => $expires_at,
        'reminder_sent_count' => 0,
        'resend_count' => 0,
      ])
      ->execute();

    return [
      'token' => $token,
      'expires_at' => $expires_at,
      'expiry_date' => date('F d, Y', $expires_at),
    ];
  }

  /**
   * Send offer letter email.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $document_id
   *   The document ID.
   * @param string $token
   *   The offer token.
   *
   * @return bool
   *   TRUE if email sent successfully.
   */
  public function sendOfferLetterEmail($submission_id, $document_id, $token) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return FALSE;
    }

    $data = $submission->getData();
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');

    // Get document file
    $document = $this->database->select('avt_internship_documents', 'd')
      ->fields('d')
      ->condition('id', $document_id)
      ->execute()
      ->fetchObject();

    if (!$document) {
      return FALSE;
    }

    $file = File::load($document->file_id);
    if (!$file) {
      return FALSE;
    }

    // Generate acceptance URL
    $base_url = \Drupal::request()->getSchemeAndHttpHost();
    $acceptance_url = "{$base_url}/internship/offer/accept/{$token}";

    // Prepare email variables
    $variables = [
      'student_name' => $data['name'] ?? 'Student',
      'acceptance_url' => $acceptance_url,
      'expiry_date' => date('F d, Y', $this->getOfferExpiry($token)),
      'document_number' => $document->document_number,
      'file_url' => $file->createFileUrl(FALSE),
    ];

    // Send email
    $to = $data['email'] ?? '';
    $params = [
      'subject' => $config->get('email_subject') ?? 'Internship Offer Letter from IIST',
      'variables' => $variables,
      'attachment' => $file,
    ];

    $result = $this->mailManager->mail('avt_internship', 'offer_letter', $to, 'en', $params);

    // Update sent_at timestamp
    if ($result['result']) {
      $this->database->update('avt_internship_documents')
        ->fields(['sent_at' => time()])
        ->condition('id', $document_id)
        ->execute();

      \Drupal::logger('avt_internship')->info('Offer letter email sent for submission @sid', [
        '@sid' => $submission_id,
      ]);
    }

    return $result['result'];
  }

  /**
   * Resend offer letter with new token.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $reason
   *   Reason for resending.
   * @param int $expiry_days
   *   New expiry duration.
   *
   * @return array
   *   Result array.
   */
  public function resendOfferEmail($submission_id, $reason, $expiry_days = NULL) {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');

    // Check if resend is allowed
    $can_resend = $this->canResendOffer($submission_id);
    if (!$can_resend['allowed']) {
      return [
        'success' => FALSE,
        'error' => $can_resend['reason'],
      ];
    }

    // Get existing tracking record
    $tracking = $this->getOfferTracking($submission_id);
    if (!$tracking) {
      return [
        'success' => FALSE,
        'error' => 'No existing offer found.',
      ];
    }

    // Invalidate old token if configured
    if ($config->get('invalidate_old_token_on_resend')) {
      $this->database->update('avt_internship_offer_tracking')
        ->fields(['status' => 'invalidated'])
        ->condition('submission_id', $submission_id)
        ->condition('status', 'pending')
        ->execute();
    }

    // Generate new token
    $token_data = $this->generateOfferToken($submission_id, $tracking->document_id, $expiry_days);

    // Update resend tracking
    $this->database->update('avt_internship_offer_tracking')
      ->expression('resend_count', 'resend_count + 1')
      ->fields([
        'resend_reason' => $reason,
        'last_resent_at' => time(),
      ])
      ->condition('submission_id', $submission_id)
      ->condition('offer_token', $token_data['token'])
      ->execute();

    // Send email with new token
    $email_sent = $this->sendOfferLetterEmail($submission_id, $tracking->document_id, $token_data['token']);

    if ($email_sent) {
      return [
        'success' => TRUE,
        'token' => $token_data['token'],
        'expires_at' => $token_data['expires_at'],
      ];
    }

    return [
      'success' => FALSE,
      'error' => 'Failed to send email.',
    ];
  }

  /**
   * Check if offer can be resent.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Result with allowed status and reason.
   */
  public function canResendOffer($submission_id) {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    $max_resend = $config->get('max_resend_limit') ?? 3;
    $cooldown = $config->get('resend_cooldown_minutes') ?? 60;

    // Get resend count
    $tracking = $this->getOfferTracking($submission_id);
    if (!$tracking) {
      return [
        'allowed' => FALSE,
        'reason' => 'No offer found for this submission.',
      ];
    }

    // Check if already accepted/rejected
    if (in_array($tracking->status, ['accepted', 'rejected'])) {
      return [
        'allowed' => FALSE,
        'reason' => 'Offer has already been ' . $tracking->status . '.',
      ];
    }

    // Check resend limit
    if ($tracking->resend_count >= $max_resend) {
      return [
        'allowed' => FALSE,
        'reason' => "Maximum resend limit ({$max_resend}) reached.",
      ];
    }

    // Check cooldown period
    if ($tracking->last_resent_at) {
      $elapsed_minutes = (time() - $tracking->last_resent_at) / 60;
      if ($elapsed_minutes < $cooldown) {
        $remaining = ceil($cooldown - $elapsed_minutes);
        return [
          'allowed' => FALSE,
          'reason' => "Please wait {$remaining} minutes before resending.",
        ];
      }
    }

    return [
      'allowed' => TRUE,
      'resend_count' => $tracking->resend_count,
      'max_resend' => $max_resend,
    ];
  }

  /**
   * Validate offer token.
   *
   * @param string $token
   *   The offer token.
   *
   * @return array
   *   Validation result with tracking data.
   */
  public function validateOfferToken($token) {
    $tracking = $this->database->select('avt_internship_offer_tracking', 't')
      ->fields('t')
      ->condition('offer_token', $token)
      ->execute()
      ->fetchObject();

    if (!$tracking) {
      return [
        'valid' => FALSE,
        'error' => 'Invalid token.',
      ];
    }

    // Check status
    if ($tracking->status !== 'pending') {
      return [
        'valid' => FALSE,
        'error' => 'This offer has already been ' . $tracking->status . '.',
        'status' => $tracking->status,
      ];
    }

    // Check expiry
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    $grace_period = $config->get('grace_period_hours') ?? 24;
    $grace_expiry = $tracking->expires_at + ($grace_period * 3600);

    if (time() > $grace_expiry) {
      // Mark as expired
      $this->database->update('avt_internship_offer_tracking')
        ->fields(['status' => 'expired'])
        ->condition('id', $tracking->id)
        ->execute();

      return [
        'valid' => FALSE,
        'error' => 'This offer has expired.',
        'expired_at' => date('F d, Y', $tracking->expires_at),
      ];
    }

    return [
      'valid' => TRUE,
      'tracking' => $tracking,
      'in_grace_period' => time() > $tracking->expires_at,
    ];
  }

  /**
   * Accept offer.
   *
   * @param string $token
   *   The offer token.
   *
   * @return array
   *   Result array.
   */
  public function acceptOffer($token) {
    $validation = $this->validateOfferToken($token);
    if (!$validation['valid']) {
      return [
        'success' => FALSE,
        'error' => $validation['error'],
      ];
    }

    $tracking = $validation['tracking'];
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');

    // Get IP address if tracking is enabled
    $ip_address = NULL;
    if ($config->get('track_ip_address')) {
      $request = $this->requestStack->getCurrentRequest();
      $ip_address = $request->getClientIp();
    }

    // Update tracking status
    $this->database->update('avt_internship_offer_tracking')
      ->fields([
        'status' => 'accepted',
        'responded_at' => time(),
        'response_type' => 'accept',
        'acceptance_ip' => $ip_address,
      ])
      ->condition('id', $tracking->id)
      ->execute();

    // Send notification email to admin if configured
    if ($config->get('notify_on_acceptance')) {
      $this->sendAdminNotification($tracking->submission_id, 'accepted');
    }

    \Drupal::logger('avt_internship')->info('Offer accepted for submission @sid', [
      '@sid' => $tracking->submission_id,
    ]);

    return [
      'success' => TRUE,
      'submission_id' => $tracking->submission_id,
    ];
  }

  /**
   * Reject offer.
   *
   * @param string $token
   *   The offer token.
   * @param string $reason
   *   Rejection reason.
   *
   * @return array
   *   Result array.
   */
  public function rejectOffer($token, $reason) {
    $validation = $this->validateOfferToken($token);
    if (!$validation['valid']) {
      return [
        'success' => FALSE,
        'error' => $validation['error'],
      ];
    }

    $tracking = $validation['tracking'];
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');

    // Get IP address if tracking is enabled
    $ip_address = NULL;
    if ($config->get('track_ip_address')) {
      $request = $this->requestStack->getCurrentRequest();
      $ip_address = $request->getClientIp();
    }

    // Update tracking status
    $this->database->update('avt_internship_offer_tracking')
      ->fields([
        'status' => 'rejected',
        'responded_at' => time(),
        'response_type' => 'reject',
        'rejection_reason' => $reason,
        'acceptance_ip' => $ip_address,
      ])
      ->condition('id', $tracking->id)
      ->execute();

    // Send notification email to admin if configured
    if ($config->get('notify_on_rejection')) {
      $this->sendAdminNotification($tracking->submission_id, 'rejected', $reason);
    }

    \Drupal::logger('avt_internship')->info('Offer rejected for submission @sid. Reason: @reason', [
      '@sid' => $tracking->submission_id,
      '@reason' => $reason,
    ]);

    return [
      'success' => TRUE,
      'submission_id' => $tracking->submission_id,
    ];
  }

  /**
   * Get offer status.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return object|null
   *   Tracking record or NULL.
   */
  public function getOfferStatus($submission_id) {
    return $this->database->select('avt_internship_offer_tracking', 't')
      ->fields('t')
      ->condition('submission_id', $submission_id)
      ->orderBy('sent_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get offer tracking record.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return object|null
   *   Tracking record.
   */
  protected function getOfferTracking($submission_id) {
    return $this->database->select('avt_internship_offer_tracking', 't')
      ->fields('t')
      ->condition('submission_id', $submission_id)
      ->orderBy('sent_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get offer expiry timestamp.
   *
   * @param string $token
   *   The offer token.
   *
   * @return int
   *   Expiry timestamp.
   */
  protected function getOfferExpiry($token) {
    return $this->database->select('avt_internship_offer_tracking', 't')
      ->fields('t', ['expires_at'])
      ->condition('offer_token', $token)
      ->execute()
      ->fetchField();
  }

  /**
   * Send notification to admin.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $action
   *   The action (accepted, rejected, expired).
   * @param string $reason
   *   Optional reason for rejection.
   */
  protected function sendAdminNotification($submission_id, $action, $reason = NULL) {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    $admin_emails = $config->get('admin_notification_emails');

    if (empty($admin_emails)) {
      return;
    }

    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return;
    }

    $data = $submission->getData();
    $params = [
      'subject' => "Internship Offer {$action} - {$data['name']}",
      'student_name' => $data['name'],
      'student_email' => $data['email'],
      'action' => $action,
      'reason' => $reason,
      'submission_id' => $submission_id,
    ];

    $emails = explode(',', $admin_emails);
    foreach ($emails as $email) {
      $email = trim($email);
      if (!empty($email)) {
        $this->mailManager->mail('avt_internship', 'offer_notification', $email, 'en', $params);
      }
    }
  }

  /**
   * Send reminder emails for expiring offers.
   *
   * @return int
   *   Number of reminders sent.
   */
  public function sendExpiryReminders() {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    
    if (!$config->get('enable_reminders')) {
      return 0;
    }

    $reminder_schedule = $config->get('reminder_schedule') ?? [];
    if (empty($reminder_schedule)) {
      return 0;
    }

    $reminders_sent = 0;

    // Get pending offers
    $pending_offers = $this->database->select('avt_internship_offer_tracking', 't')
      ->fields('t')
      ->condition('status', 'pending')
      ->condition('expires_at', time(), '>')
      ->execute()
      ->fetchAll();

    foreach ($pending_offers as $offer) {
      $days_until_expiry = ceil(($offer->expires_at - time()) / 86400);

      // Check if reminder should be sent for this day
      if (in_array($days_until_expiry, $reminder_schedule)) {
        // Check if reminder already sent for this day
        $already_sent = $this->database->select('avt_internship_offer_tracking', 't')
          ->condition('id', $offer->id)
          ->condition('reminder_sent_count', '>', 0)
          ->condition('last_reminder_at', strtotime('today'), '>=')
          ->countQuery()
          ->execute()
          ->fetchField();

        if (!$already_sent) {
          $this->sendReminderEmail($offer);
          $reminders_sent++;
        }
      }
    }

    return $reminders_sent;
  }

  /**
   * Send reminder email.
   *
   * @param object $offer
   *   Offer tracking record.
   */
  protected function sendReminderEmail($offer) {
    $submission = WebformSubmission::load($offer->submission_id);
    if (!$submission) {
      return;
    }

    $data = $submission->getData();
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');

    $base_url = \Drupal::request()->getSchemeAndHttpHost();
    $acceptance_url = "{$base_url}/internship/offer/accept/{$offer->offer_token}";
    $days_remaining = ceil(($offer->expires_at - time()) / 86400);

    $params = [
      'subject' => $config->get('reminder_email_subject') ?? 'Reminder: Internship Offer Expiring Soon',
      'student_name' => $data['name'],
      'acceptance_url' => $acceptance_url,
      'days_remaining' => $days_remaining,
      'expiry_date' => date('F d, Y', $offer->expires_at),
    ];

    $result = $this->mailManager->mail('avt_internship', 'offer_reminder', $data['email'], 'en', $params);

    if ($result['result']) {
      $this->database->update('avt_internship_offer_tracking')
        ->expression('reminder_sent_count', 'reminder_sent_count + 1')
        ->fields(['last_reminder_at' => time()])
        ->condition('id', $offer->id)
        ->execute();
    }
  }

  /**
   * Mark expired offers.
   *
   * @return int
   *   Number of offers marked as expired.
   */
  public function markExpiredOffers() {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    
    if (!$config->get('auto_expire_offers')) {
      return 0;
    }

    $grace_period = $config->get('grace_period_hours') ?? 24;

    $expired_count = $this->database->update('avt_internship_offer_tracking')
      ->fields(['status' => 'expired'])
      ->condition('status', 'pending')
      ->condition('expires_at', time() - ($grace_period * 3600), '<')
      ->execute();

    // Send notification if configured
    if ($expired_count > 0 && $config->get('notify_on_expiry')) {
      $expired_offers = $this->database->select('avt_internship_offer_tracking', 't')
        ->fields('t', ['submission_id'])
        ->condition('status', 'expired')
        ->condition('expires_at', time() - ($grace_period * 3600), '>')
        ->execute()
        ->fetchCol();

      foreach ($expired_offers as $submission_id) {
        $this->sendAdminNotification($submission_id, 'expired');
      }
    }

    return $expired_count;
  }

}
