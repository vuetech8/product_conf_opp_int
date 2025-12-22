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
   * The activity log service.
   *
   * @var \Drupal\avt_internship\Service\ActivityLogService
   */
  protected $activityLog;

  /**
   * The waitlist management service.
   *
   * @var \Drupal\avt_internship\Service\WaitlistManagementService
   */
  protected $waitlistManagement;

  /**
   * The document generation service.
   *
   * @var \Drupal\avt_internship\Service\DocumentGenerationService
   */
  protected $documentGeneration;

  /**
   * Constructs an OfferManagementService object.
   */
  public function __construct(Connection $database, ConfigFactoryInterface $config_factory, AccountProxyInterface $current_user, MailManagerInterface $mail_manager, RequestStack $request_stack, ActivityLogService $activity_log = NULL, WaitlistManagementService $waitlist_management = NULL, DocumentGenerationService $document_generation = NULL) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
    $this->requestStack = $request_stack;
    $this->activityLog = $activity_log;
    $this->waitlistManagement = $waitlist_management;
    $this->documentGeneration = $document_generation;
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
    // Note: offered_preference is NULL for non-multi-preference applications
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
        'offered_preference' => NULL,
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
    // Check if we're in development mode - skip email sending
    if (avt_internship_is_development_mode()) {
      \Drupal::logger('avt_internship')->info('DEV MODE: Skipped sending offer letter email for submission @sid, document @did', [
        '@sid' => $submission_id,
        '@did' => $document_id,
      ]);
      
      // Update sent_at timestamp even in dev mode
      $this->database->update('avt_internship_documents')
        ->fields(['sent_at' => time()])
        ->condition('id', $document_id)
        ->execute();
      
      // Update lifecycle status
      $submission = WebformSubmission::load($submission_id);
      if ($submission && \Drupal\avt_internship\Helper\InternshipHelper::isDeanApproved($submission_id)) {
        $submission_data = $submission->getData();
        $submission_data['internship_lifecycle_status'] = 'offer_sent';
        $submission->setData($submission_data);
        $submission->save();
      }
      
      return TRUE; // Simulate successful send
    }
    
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
    
    // Get student email using centralized helper
    $student_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data);
    
    if (empty($student_email)) {
      \Drupal::logger('avt_internship')->error('No email found for submission @sid', [
        '@sid' => $submission_id,
      ]);
      return FALSE;
    }
    
    // Get student name using centralized helper
    $student_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data);

    // Get expiry date
    $expiry_timestamp = $this->getOfferExpiry($token);
    $expiry_date = date('F d, Y', $expiry_timestamp);
    
    // Get email template helper
    $email_helper = \Drupal::service('avt_internship.email_template_helper');
    
    $file_url = $file->createFileUrl(FALSE);
    $download_url = \Drupal\Core\Url::fromRoute('avt_internship.download_offer_token', [
      'token' => $token,
    ], ['absolute' => TRUE])->toString();
    
    // Prepare tokens for email template
    $tokens = [
      'student_name' => $student_name,
      'document_number' => $document->document_number,
      'expiry_date' => $expiry_date,
      'acceptance_url' => $acceptance_url,
      'download_url' => $download_url,
      'site_name' => \Drupal::config('system.site')->get('name'),
      'site_url' => \Drupal::request()->getSchemeAndHttpHost(),
      'submission_id' => $submission_id,
    ];
    
    // Get subject and body from templates
    $subject = $email_helper->getProcessedTemplate('offer', $tokens, 'subject');
    $body = $email_helper->getProcessedTemplate('offer', $tokens, 'body');
    
    // Fallback to hardcoded template if dynamic template is empty (for backward compatibility)
    if (empty($body)) {
      $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
          <h2 style="margin: 0;">Internship Offer Letter</h2>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px; margin-bottom: 20px;">Dear <strong>' . htmlspecialchars($student_name) . '</strong>,</p>
          
          <p style="font-size: 14px; line-height: 1.6;">Congratulations! We are pleased to offer you an internship position at the <strong>Indian Institute of Space Science and Technology (IIST)</strong>.</p>
          
          <div style="background: white; padding: 20px; border-left: 4px solid #667eea; margin: 20px 0; border-radius: 4px;">
            <h3 style="margin-top: 0; color: #667eea;">Offer Details</h3>
            <p><strong>Document Number:</strong> ' . htmlspecialchars($document->document_number) . '</p>
            <p><strong>Offer Expires:</strong> ' . htmlspecialchars($expiry_date) . '</p>
          </div>
          
          <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 4px; margin: 20px 0;">
            <h4 style="margin-top: 0; color: #856404;">Action Required</h4>
            <p style="margin: 0;">Please review the attached offer letter and accept or decline the offer using the button below before <strong>' . htmlspecialchars($expiry_date) . '</strong>.</p>
          </div>
          
          <p style="text-align: center; margin: 30px 0;">
            <a href="' . $acceptance_url . '" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin: 5px;">
              Accept Offer
            </a>
            <a href="' . $download_url . '" style="background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin: 5px;">
              Download Letter
            </a>
          </p>
          
          <div style="background: #e8f4f8; border-left: 4px solid #17a2b8; padding: 15px; margin: 20px 0;">
            <p style="margin: 0; font-size: 13px; color: #0c5460;">
              <strong>Important:</strong> This offer expires on <strong>' . htmlspecialchars($expiry_date) . '</strong>. Please respond before this date.
            </p>
          </div>
          
          <p style="font-size: 13px; color: #666; margin-top: 30px;">
            For any questions, please contact the Internship Coordinator at <a href="mailto:internships@iist.ac.in">internships@iist.ac.in</a>
          </p>
        </div>
        
        <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
          <p style="margin: 0;"><strong>IIST Internship Team</strong></p>
          <p style="margin: 5px 0 0 0;">Indian Institute of Space Science and Technology</p>
        </div>
      </div>
    ';
    }

    // Send email using AVT Communication module
    $result = FALSE;
    $email_result = NULL;
    if (function_exists('avt_send_email')) {
      $email_result = avt_send_email($student_email, $subject, $body, ['name' => $student_name, 'format_html' => FALSE]);
      // Check if result is an array with success key, or a boolean
      if (is_array($email_result)) {
        $result = !empty($email_result['success']);
      } else {
        $result = (bool) $email_result;
      }
    } else {
      \Drupal::logger('avt_internship')->error('avt_send_email function not found. AVT Communication module may not be enabled.');
    }

    // Update sent_at timestamp
    if ($result) {
      $this->database->update('avt_internship_documents')
        ->fields(['sent_at' => time()])
        ->condition('id', $document_id)
        ->execute();

      // Update internship_lifecycle_status to 'offer_sent'
      $submission_data = $submission->getData();
      if (\Drupal\avt_internship\Helper\InternshipHelper::isDeanApproved($submission_id)) {
        $submission_data['internship_lifecycle_status'] = 'offer_sent';
        $submission->setData($submission_data);
        $submission->save();
      }

      \Drupal::logger('avt_internship')->info('Offer letter email sent to @email for submission @sid', [
        '@email' => $student_email,
        '@sid' => $submission_id,
      ]);
    }
    else {
      $error_message = 'Unknown error';
      if (is_array($email_result) && isset($email_result['message'])) {
        $error_message = $email_result['message'];
      }
      
      \Drupal::logger('avt_internship')->error('Failed to send offer letter email to @email for submission @sid. Error: @error', [
        '@email' => $student_email,
        '@sid' => $submission_id,
        '@error' => $error_message,
      ]);
    }

    return $result;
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
    $cooldown = $config->get('resend_cooldown') ?? 0;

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

    // Check cooldown period (only if cooldown > 0)
    if ($cooldown > 0 && $tracking->last_resent_at) {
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
    \Drupal::logger('avt_internship')->debug('Validating token: @token', [
      '@token' => substr($token, 0, 10) . '...',
    ]);

    $tracking = $this->database->select('avt_internship_offer_tracking', 't')
      ->fields('t')
      ->condition('offer_token', $token)
      ->execute()
      ->fetchObject();
    if (!$tracking) {
      \Drupal::logger('avt_internship')->warning('Token not found in database: @token', [
        '@token' => substr($token, 0, 10) . '...',
      ]);
      return [
        'valid' => FALSE,
        'error' => 'Invalid token.',
      ];
    }

    \Drupal::logger('avt_internship')->debug('Token found - ID: @id, Status: @status', [
      '@id' => $tracking->id,
      '@status' => $tracking->status,
    ]);

    // Check status
    if ($tracking->status !== 'pending') {
      \Drupal::logger('avt_internship')->warning('Token status not pending: @status for token @token', [
        '@status' => $tracking->status,
        '@token' => substr($token, 0, 10) . '...',
      ]);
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

    // Update internship_lifecycle_status to 'offer_accepted'
    $submission = WebformSubmission::load($tracking->submission_id);
    if ($submission) {
      $submission_data = $submission->getData();
      if (\Drupal\avt_internship\Helper\InternshipHelper::isDeanApproved($tracking->submission_id)) {
        $submission_data['internship_lifecycle_status'] = 'offer_accepted';
        
        // Store accepted preference details for multi-preference applications
        if (!empty($tracking->offered_preference)) {
          $submission_data['accepted_preference_number'] = $tracking->offered_preference;
          $submission_data['accepted_topic_id'] = $tracking->offered_topic_id;
          $submission_data['accepted_faculty_uid'] = $tracking->offered_faculty_uid;
          
          // Load topic to get title for logging
          $topic = \Drupal\node\Entity\Node::load($tracking->offered_topic_id);
          $topic_title = $topic ? $topic->getTitle() : 'Unknown';
          
          \Drupal::logger('avt_internship')->info('Student accepted preference @pref for topic @topic (ID: @tid)', [
            '@pref' => $tracking->offered_preference,
            '@topic' => $topic_title,
            '@tid' => $tracking->offered_topic_id,
          ]);
        }
        
        $submission->setData($submission_data);
        $submission->save();

        // Log activity
        if ($this->activityLog) {
          $this->activityLog->logActivity(
            $tracking->submission_id,
            'offer_accepted',
            'offer_accepted',
            'offer_sent',
            [
              'student_name' => $submission_data['student_name'] ?? '',
              'accepted_at' => date('Y-m-d H:i:s'),
              'ip_address' => $ip_address,
              'accepted_preference' => $tracking->offered_preference ?? NULL,
              'accepted_topic_id' => $tracking->offered_topic_id ?? NULL,
            ]
          );
        }
      }
    }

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

    // Update internship_lifecycle_status
    $submission = WebformSubmission::load($tracking->submission_id);
    if ($submission) {
      $submission_data = $submission->getData();
      if (\Drupal\avt_internship\Helper\InternshipHelper::isDeanApproved($tracking->submission_id)) {
        // For multi-preference: Check if there are more preferences to try
        $is_multi_pref = !empty($tracking->offered_preference);
        $has_more_prefs = false;
        
        if ($is_multi_pref) {
          // Check if there are any remaining preferences
          $current_pref = $tracking->offered_preference;
          for ($next = $current_pref + 1; $next <= 3; $next++) {
            $pref_key = $next == 1 ? 'first_preference' : ($next == 2 ? 'second_preference' : 'third_preference');
            if (!empty($submission_data[$pref_key])) {
              $has_more_prefs = true;
              break;
            }
          }
        }
        
        // Only set to 'offer_rejected' if this is the final rejection (no more preferences)
        // For multi-preference, if more prefs exist, keep it as 'offer_sent' for next round
        if (!$is_multi_pref || !$has_more_prefs) {
          $submission_data['internship_lifecycle_status'] = 'offer_rejected';
        }
        // If has more preferences, don't change lifecycle - it will be set to 'offer_sent' when next one is sent
        
        $submission->setData($submission_data);
        $submission->save();

        // Log activity
        if ($this->activityLog) {
          $log_context = [
            'student_name' => $submission_data['student_name'] ?? '',
            'rejected_at' => date('Y-m-d H:i:s'),
            'rejection_reason' => $reason,
            'ip_address' => $ip_address,
          ];
          
          if ($is_multi_pref) {
            $log_context['preference_number'] = $tracking->offered_preference;
            $log_context['has_more_preferences'] = $has_more_prefs;
          }
          
          $this->activityLog->logActivity(
            $tracking->submission_id,
            'offer_rejected',
            'offer_rejected',
            'offer_sent',
            $log_context
          );
        }
      }
    }

    // Send notification email to admin if configured
    if ($config->get('notify_on_rejection')) {
      $this->sendAdminNotification($tracking->submission_id, 'rejected', $reason);
    }

    \Drupal::logger('avt_internship')->info('Offer rejected for submission @sid. Reason: @reason', [
      '@sid' => $tracking->submission_id,
      '@reason' => $reason,
    ]);

    // DISABLED: Automatic waitlist promotion
    // Dean must manually promote candidates from waitlist dashboard for better control
    // This prevents unintended promotions when rejection errors occur
    /*
    if ($submission && $this->waitlistManagement) {
      $webform_id = $submission->getWebform()->id();
      $webform = $submission->getWebform();
      $elements = $webform->getElementsDecoded();
      $internship_type = isset($elements['internship_type']['#default_value']) ? $elements['internship_type']['#default_value'] : NULL;

      if ($internship_type === 'summer_internship') {
        // Automatically promote next candidate from waitlist
        $promotion_result = $this->waitlistManagement->promoteNextCandidate($webform_id, $tracking->submission_id);
        
        if ($promotion_result['success']) {
          \Drupal::logger('avt_internship')->info('Auto-promoted submission @promoted_sid from waitlist after @rejected_sid rejected offer', [
            '@promoted_sid' => $promotion_result['submission_id'],
            '@rejected_sid' => $tracking->submission_id,
          ]);
        }
      }
    }
    */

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
    $student_name = $data['name'] ?? $data['full_name'] ?? 'Student';
    $student_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: 'N/A';
    
    $subject = "Internship Offer {$action} - {$student_name}";
    
    $action_color = $action === 'Accepted' ? '#28a745' : '#dc3545';
    $action_label = $action === 'Accepted' ? '[ACCEPTED]' : '[REJECTED]';
    
    $reason_html = '';
    if (!empty($reason)) {
      $reason_html = '
        <tr>
          <td style="padding: 8px; color: #666;"><strong>Reason:</strong></td>
          <td style="padding: 8px;">' . htmlspecialchars($reason) . '</td>
        </tr>
      ';
    }
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
          <h2 style="margin: 0;">' . $action_label . ' Offer ' . htmlspecialchars($action) . '</h2>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px; margin-bottom: 20px;">A student has <strong>' . strtolower($action) . '</strong> the internship offer.</p>
          
          <div style="background: white; padding: 20px; border-left: 4px solid ' . $action_color . '; margin: 20px 0; border-radius: 4px;">
            <h3 style="margin-top: 0; color: ' . $action_color . ';">Student Details</h3>
            <table style="width: 100%; border-collapse: collapse;">
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Name:</strong></td>
                <td style="padding: 8px;">' . htmlspecialchars($student_name) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Email:</strong></td>
                <td style="padding: 8px;">' . htmlspecialchars($student_email) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Submission ID:</strong></td>
                <td style="padding: 8px;">' . $submission_id . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Action:</strong></td>
                <td style="padding: 8px;"><strong style="color: ' . $action_color . ';">' . htmlspecialchars($action) . '</strong></td>
              </tr>
              ' . $reason_html . '
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Date/Time:</strong></td>
                <td style="padding: 8px;">' . date('F d, Y H:i:s') . '</td>
              </tr>
            </table>
          </div>
          
          <p style="font-size: 13px; color: #666; margin-top: 30px;">
            This is an automated notification from the IIST Internship Management System.
          </p>
        </div>
        
        <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
          <p style="margin: 0;"><strong>IIST Internship Team</strong></p>
          <p style="margin: 5px 0 0 0;">Indian Institute of Space Science and Technology</p>
        </div>
      </div>
    ';

    $emails = explode(',', $admin_emails);
    foreach ($emails as $email) {
      $email = trim($email);
      if (!empty($email) && function_exists('avt_send_email')) {
        avt_send_email($email, $subject, $body, ['format_html' => FALSE]);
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
    $expiry_date = date('F d, Y', $offer->expires_at);
    
    // Get student email and name
    $student_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data);
    $student_name = $data['name'] ?? $data['full_name'] ?? 'Student';
    
    if (empty($student_email)) {
      \Drupal::logger('avt_internship')->error('No email found for reminder, submission @sid', [
        '@sid' => $offer->submission_id,
      ]);
      return;
    }

    $subject = $config->get('reminder_email_subject') ?? 'Reminder: Internship Offer Expiring Soon';
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
          <h2 style="margin: 0;">Offer Expiring Soon</h2>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px; margin-bottom: 20px;">Dear <strong>' . htmlspecialchars($student_name) . '</strong>,</p>
          
          <p style="font-size: 14px; line-height: 1.6;">This is a reminder that your internship offer from IIST will expire in <strong>' . $days_remaining . ' day(s)</strong>.</p>
          
          <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 20px; border-radius: 4px; margin: 20px 0; text-align: center;">
            <h3 style="margin-top: 0; color: #856404;">Action Required</h3>
            <p style="font-size: 18px; margin: 10px 0;"><strong>Expires on: ' . htmlspecialchars($expiry_date) . '</strong></p>
            <p style="margin: 10px 0;">Days remaining: <strong>' . $days_remaining . '</strong></p>
          </div>
          
          <p style="text-align: center; margin: 30px 0;">
            <a href="' . $acceptance_url . '" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 25px; display: inline-block; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
              Accept Offer Now
            </a>
          </p>
          
          <p style="font-size: 13px; color: #666; margin-top: 30px;">
            If you have any questions, please contact us at <a href="mailto:internships@iist.ac.in">internships@iist.ac.in</a>
          </p>
        </div>
        
        <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
          <p style="margin: 0;"><strong>IIST Internship Team</strong></p>
          <p style="margin: 5px 0 0 0;">Indian Institute of Space Science and Technology</p>
        </div>
      </div>
    ';

    $result = FALSE;
    if (function_exists('avt_send_email')) {
      $result = avt_send_email($student_email, $subject, $body, ['name' => $student_name, 'format_html' => FALSE]);
    }

    if ($result) {
      $this->database->update('avt_internship_offer_tracking')
        ->expression('reminder_sent_count', 'reminder_sent_count + 1')
        ->fields(['last_reminder_at' => time()])
        ->condition('id', $offer->id)
        ->execute();
        
      \Drupal::logger('avt_internship')->info('Reminder email sent to @email for submission @sid', [
        '@email' => $student_email,
        '@sid' => $offer->submission_id,
      ]);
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

  /**
   * Get the current state of offers for multi-preference applications.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   State information: current_preference, current_status, can_send_next, etc.
   */
  public function getOfferState($submission_id) {
    // Load submission to check if summer internship
    $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
    if (!$submission) {
      return ['error' => 'Submission not found'];
    }

    $data = $submission->getData();
    $is_summer = ($data['internship_type'] ?? '') === 'summer_internship';

    if (!$is_summer) {
      return [
        'is_multi_preference' => FALSE,
        'message' => 'Not a summer internship',
      ];
    }

    // Check if has multiple preferences
    $has_prefs = !empty($data['first_preference']) || 
                 !empty($data['second_preference']) || 
                 !empty($data['third_preference']);

    if (!$has_prefs) {
      return [
        'is_multi_preference' => FALSE,
        'message' => 'No preferences found',
      ];
    }

    // Get all existing offers ordered by preference
    $offers = $this->database->select('avt_internship_offer_tracking', 'o')
      ->fields('o')
      ->condition('submission_id', $submission_id)
      ->orderBy('offered_preference', 'ASC')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);

    $state = [
      'is_multi_preference' => TRUE,
      'preferences' => [
        1 => ['field' => 'first_preference', 'topic_id' => $data['first_preference'] ?? NULL],
        2 => ['field' => 'second_preference', 'topic_id' => $data['second_preference'] ?? NULL],
        3 => ['field' => 'third_preference', 'topic_id' => $data['third_preference'] ?? NULL],
      ],
      'offers' => [],
      'current_preference' => NULL,
      'current_status' => NULL,
      'can_send_next' => FALSE,
      'next_preference' => NULL,
      'locked_preferences' => [],
      'completed' => FALSE,
    ];

    // Map offers by preference
    $offer_map = [];
    foreach ($offers as $offer) {
      $pref = $offer['offered_preference'];
      if ($pref) {
        $offer_map[$pref] = $offer;
        $state['offers'][$pref] = $offer;
      }
    }

    // Determine current state
    for ($pref = 1; $pref <= 3; $pref++) {
      if (empty($state['preferences'][$pref]['topic_id'])) {
        continue; // Skip empty preferences
      }

      if (!isset($offer_map[$pref])) {
        // No offer sent yet for this preference
        $state['current_preference'] = $pref;
        $state['current_status'] = 'not_sent';
        $state['can_send_next'] = ($pref == 1) || (isset($offer_map[$pref - 1]) && in_array($offer_map[$pref - 1]['status'], ['rejected', 'expired']));
        break;
      }

      $offer = $offer_map[$pref];
      $status = $offer['status'];

      if ($status === 'generated') {
        // Document generated but not sent yet - allow sending
        $state['current_preference'] = $pref;
        $state['current_status'] = 'generated';
        $state['can_send_next'] = ($pref == 1) || (isset($offer_map[$pref - 1]) && in_array($offer_map[$pref - 1]['status'], ['rejected', 'expired']));
        break;
      }
      elseif ($status === 'accepted') {
        $state['current_preference'] = $pref;
        $state['current_status'] = 'accepted';
        $state['completed'] = TRUE;
        break;
      }
      elseif ($status === 'pending') {
        $state['current_preference'] = $pref;
        $state['current_status'] = 'pending';
        $state['can_send_next'] = FALSE; // Wait for response
        $state['locked_preferences'] = range($pref + 1, 3);
        break;
      }
      elseif (in_array($status, ['rejected', 'expired'])) {
        // Continue to next preference
        if ($pref < 3) {
          $state['next_preference'] = $pref + 1;
          continue;
        }
        else {
          $state['current_preference'] = $pref;
          $state['current_status'] = $status;
          $state['completed'] = TRUE; // All rejected
        }
      }
    }

    return $state;
  }

  /**
   * Send offer letter for a specific preference.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   *
   * @return array
   *   Result with success status and details.
   */
  public function generateOfferForPreference($submission_id, $preference_number) {
    // Load submission
    $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
    if (!$submission) {
      return ['success' => FALSE, 'error' => 'Submission not found'];
    }

    $data = $submission->getData();
    
    // Get topic for this preference
    $field_map = [
      1 => 'first_preference',
      2 => 'second_preference',
      3 => 'third_preference',
    ];

    $field_name = $field_map[$preference_number];
    $topic_id = $data[$field_name] ?? NULL;

    if (!$topic_id) {
      return ['success' => FALSE, 'error' => "No topic selected for preference {$preference_number}"];
    }

    $topic = \Drupal\node\Entity\Node::load($topic_id);
    if (!$topic) {
      return ['success' => FALSE, 'error' => 'Topic not found'];
    }

    $topic_title = $topic->getTitle();

    // Get faculty for this topic
    $faculty_uid = $topic->hasField('field_faculty_supervisor') ? $topic->get('field_faculty_supervisor')->target_id : NULL;

    // Check if already generated for this preference
    $existing_offer = $this->database->select('avt_internship_offer_tracking', 'ot')
      ->fields('ot')
      ->condition('submission_id', $submission_id)
      ->condition('offered_preference', $preference_number)
      ->orderBy('id', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();

    if ($existing_offer && $existing_offer->document_id) {
      // Get document details
      $existing_doc = $this->database->select('avt_internship_documents', 'd')
        ->fields('d')
        ->condition('id', $existing_offer->document_id)
        ->execute()
        ->fetchObject();
      
      if ($existing_doc) {
        return [
          'success' => TRUE,
          'topic' => $topic_title,
          'document_number' => $existing_doc->document_number,
          'document_id' => $existing_doc->id,
          'preference_number' => $preference_number,
          'already_exists' => TRUE,
        ];
      }
    }

    // Generate the offer letter document
    $result = $this->documentGeneration->generateOfferLetter($submission_id);
    
    if (!$result['success']) {
      return [
        'success' => FALSE,
        'error' => $result['error'] ?? 'Failed to generate offer letter',
      ];
    }

    // Create offer tracking record (status will be 'pending' until actually sent)
    // This allows the UI to detect that document is generated and show the Send button
    $expiry_days = $this->configFactory->get('avt_internship.settings')->get('offer_expiry_days') ?? 7;
    $expires_at = strtotime("+{$expiry_days} days");
    $token = bin2hex(random_bytes(32));

    $offer_id = $this->database->insert('avt_internship_offer_tracking')
      ->fields([
        'submission_id' => $submission_id,
        'document_id' => $result['document_id'],
        'offer_token' => $token,
        'status' => 'generated', // New status: generated but not sent yet
        'sent_at' => NULL, // Not sent yet
        'expires_at' => $expires_at,
        'offered_preference' => $preference_number,
        'offered_topic_id' => $topic_id,
        'offered_faculty_uid' => $faculty_uid,
        'can_fallback_to_next' => 1,
        'previous_offer_id' => NULL,
      ])
      ->execute();

    return [
      'success' => TRUE,
      'topic' => $topic_title,
      'document_number' => $result['document_number'],
      'document_id' => $result['document_id'],
      'preference_number' => $preference_number,
      'offer_id' => $offer_id,
    ];
  }

  /**
   * Send offer letter for specific preference in multi-preference workflow.
   * 
   * @param int $submission_id
   *   The submission ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   *
   * @return array
   *   Result with success status and details.
   */
  public function sendOfferForPreference($submission_id, $preference_number) {
    // Validate state first
    $state = $this->getOfferState($submission_id);

    if (!$state['is_multi_preference']) {
      return [
        'success' => FALSE,
        'error' => 'Not a multi-preference application',
      ];
    }

    // Check if can send this preference
    if ($state['current_preference'] != $preference_number || !$state['can_send_next']) {
      $current = $state['current_preference'];
      $status = $state['current_status'];
      
      return [
        'success' => FALSE,
        'error' => "Cannot send preference {$preference_number}. Current state: preference {$current} is {$status}",
        'state' => $state,
      ];
    }

    // Load submission
    $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
    if (!$submission) {
      return ['success' => FALSE, 'error' => 'Submission not found'];
    }

    $data = $submission->getData();
    
    // Get topic for this preference
    $field_map = [
      1 => 'first_preference',
      2 => 'second_preference',
      3 => 'third_preference',
    ];

    $field_name = $field_map[$preference_number];
    $topic_id = $data[$field_name] ?? NULL;

    if (!$topic_id) {
      return ['success' => FALSE, 'error' => "No topic selected for preference {$preference_number}"];
    }

    $topic = \Drupal\node\Entity\Node::load($topic_id);
    if (!$topic) {
      return ['success' => FALSE, 'error' => 'Topic not found'];
    }

    $topic_title = $topic->getTitle();
    $faculty_uid = $topic->hasField('field_faculty_supervisor') ? $topic->get('field_faculty_supervisor')->target_id : NULL;

    // Find previous rejected offer if this is fallback
    $previous_offer_id = NULL;
    if ($preference_number > 1 && !empty($state['offers'][$preference_number - 1])) {
      $previous_offer_id = $state['offers'][$preference_number - 1]['id'];
    }

    // Check if offer tracking record already exists (created during generation)
    $existing_offer = $this->database->select('avt_internship_offer_tracking', 'ot')
      ->fields('ot')
      ->condition('submission_id', $submission_id)
      ->condition('offered_preference', $preference_number)
      ->orderBy('id', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();

    if ($existing_offer && $existing_offer->status === 'generated') {
      // Update existing record to mark as sent
      $expiry_days = $this->configFactory->get('avt_internship.settings')->get('offer_expiry_days') ?? 7;
      $expires_at = strtotime("+{$expiry_days} days");
      $token = bin2hex(random_bytes(32));

      $updated = $this->database->update('avt_internship_offer_tracking')
        ->fields([
          'offer_token' => $token,
          'status' => 'pending',
          'sent_at' => time(),
          'expires_at' => $expires_at,
        ])
        ->condition('id', $existing_offer->id)
        ->execute();

      \Drupal::logger('avt_internship')->info('Updated offer tracking @id with new token @token, status=pending, updated=@updated', [
        '@id' => $existing_offer->id,
        '@token' => substr($token, 0, 10) . '...',
        '@updated' => $updated ? 'yes' : 'no',
      ]);

      $offer_id = $existing_offer->id;
      $document_id = $existing_offer->document_id;
    } elseif ($existing_offer && $existing_offer->status === 'pending') {
      // Offer was already sent - allow resending with same record
      $expiry_days = $this->configFactory->get('avt_internship.settings')->get('offer_expiry_days') ?? 7;
      $expires_at = strtotime("+{$expiry_days} days");
      $token = bin2hex(random_bytes(32));

      $this->database->update('avt_internship_offer_tracking')
        ->fields([
          'offer_token' => $token,
          'status' => 'pending',
          'sent_at' => time(),
          'expires_at' => $expires_at,
          'resend_count' => ($existing_offer->resend_count ?? 0) + 1,
          'last_resent_at' => time(),
        ])
        ->condition('id', $existing_offer->id)
        ->execute();

      $offer_id = $existing_offer->id;
      $document_id = $existing_offer->document_id;
    } else {
      // No generated offer found - need to generate first
      $status_msg = $existing_offer ? " (current status: {$existing_offer->status})" : "";
      return ['success' => FALSE, 'error' => 'No offer letter found. Please generate the offer letter first.' . $status_msg];
    }

    // Send email with the correct document ID (integer)
    $result = $this->sendOfferLetterEmail($submission_id, $document_id, $token);

    if (!$result) {
      // Email failed but offer is in pending state - log error
      \Drupal::logger('avt_internship')->error('Failed to send email for preference @pref, submission @sid', [
        '@pref' => $preference_number,
        '@sid' => $submission_id,
      ]);
      
      return [
        'success' => FALSE,
        'error' => 'Offer letter was prepared but email failed to send. Please try resending.',
        'offer_id' => $offer_id,
      ];
    }

    return [
      'success' => TRUE,
      'offer_id' => $offer_id,
      'document_id' => $document_id,
      'preference_number' => $preference_number,
      'topic' => $topic_title,
      'token' => $token,
      'expires_at' => $expires_at,
      'email_sent' => TRUE,
    ];
  }

  /**
   * Handle offer rejection with automatic fallback to next preference.
   *
   * @param string $token
   *   The offer token.
   * @param string $reason
   *   Rejection reason.
   *
   * @return array
   *   Result with fallback information.
   */
  public function handleOfferRejectionWithFallback($token, $reason) {
    // First, mark current offer as rejected (use existing method)
    $rejection = $this->rejectOffer($token, $reason);

    if (!$rejection || !$rejection['success']) {
      return ['success' => FALSE, 'error' => 'Failed to reject offer'];
    }

    // Get offer details using correct field name
    $offer = $this->database->select('avt_internship_offer_tracking', 'o')
      ->fields('o')
      ->condition('offer_token', $token)
      ->execute()
      ->fetchObject();
      // echo $token;
      // echo $reason;
      // echo '<pre>';print_r($offer); exit;
    if (!$offer) {
      return ['success' => FALSE, 'error' => 'Offer not found'];
    }

    // Check if can fallback
    if (!$offer->can_fallback_to_next) {
      return [
        'success' => TRUE,
        'message' => 'Offer rejected, no fallback enabled',
        'fallback' => FALSE,
      ];
    }

    $current_pref = $offer->offered_preference;
    $submission_id = $offer->submission_id;

    // Check state for next preference
    $state = $this->getOfferState($submission_id);

    if ($state['next_preference'] && $state['can_send_next']) {
      return [
        'success' => TRUE,
        'message' => 'Offer rejected, next preference is now available',
        'fallback' => TRUE,
        'next_preference' => $state['next_preference'],
        'auto_send' => FALSE, // Manual for now, could be auto
      ];
    }

    return [
      'success' => TRUE,
      'message' => 'Offer rejected, no more preferences available',
      'fallback' => FALSE,
      'completed' => TRUE,
    ];
  }

}
