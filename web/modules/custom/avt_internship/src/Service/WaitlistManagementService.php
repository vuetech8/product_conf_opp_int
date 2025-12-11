<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\file\Entity\File;

/**
 * Service for managing summer internship waitlist and automatic promotion.
 */
class WaitlistManagementService {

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
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The document generation service.
   *
   * @var \Drupal\avt_internship\Service\DocumentGenerationService
   */
  protected $documentGenerationService;

  /**
   * The logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * Constructs a WaitlistManagementService object.
   */
  public function __construct(
    Connection $database,
    ConfigFactoryInterface $config_factory,
    MailManagerInterface $mail_manager,
    DocumentGenerationService $document_generation_service,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->mailManager = $mail_manager;
    $this->documentGenerationService = $document_generation_service;
    $this->logger = $logger_factory->get('avt_internship');
  }

  /**
   * Get all waitlisted candidates for a webform, sorted by priority.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array of waitlisted candidates with submission data.
   */
  public function getWaitlistByPriority($webform_id) {
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    $sids = $query->execute();

    $waitlisted = [];
    foreach ($sids as $sid) {
      $submission = WebformSubmission::load($sid);
      if (!$submission) {
        continue;
      }

      $data = $submission->getData();
      $internship_type = $data['internship_type'] ?? '';
      
      // Only process summer internship
      if ($internship_type !== 'summer_internship') {
        continue;
      }

      $faculty_status = \Drupal\avt_internship\Helper\InternshipHelper::getFacultyReviewStatus($sid, false);
      $application_status = \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($sid);

      // Check if approved but no offer sent
      if ($faculty_status === 'accept' && $application_status === 'approved') {
        $offer_tracking = $this->database->select('avt_internship_offer_tracking', 'ot')
          ->fields('ot')
          ->condition('submission_id', $sid)
          ->execute()
          ->fetchObject();

        // Waitlisted = no offer tracking or offer_batch is NULL
        if (!$offer_tracking || $offer_tracking->offer_batch === NULL) {
          // Get priority from custom table
          $priority_result = $this->database->select('avt_internship_faculty_reviews', 'fr')
            ->fields('fr', ['selection_priority'])
            ->condition('submission_id', $sid)
            ->execute()
            ->fetchField();
          
          $waitlisted[] = [
            'submission_id' => $sid,
            'submission' => $submission,
            'data' => $data,
            'priority' => $priority_result ?? 999,
            'created' => $submission->getCreatedTime(),
          ];
        }
      }
    }

    // Sort by priority (ASC) then by created date (ASC)
    usort($waitlisted, function ($a, $b) {
      if ($a['priority'] == $b['priority']) {
        return $a['created'] - $b['created'];
      }
      return $a['priority'] - $b['priority'];
    });

    return $waitlisted;
  }

  /**
   * Promote the next candidate from waitlist.
   *
   * @param string $webform_id
   *   The webform ID.
   * @param int $rejected_submission_id
   *   The submission ID that rejected the offer (optional).
   *
   * @return array|null
   *   Result array with promoted candidate info, or NULL if no candidates.
   */
  public function promoteNextCandidate($webform_id, $rejected_submission_id = NULL) {
    $waitlist = $this->getWaitlistByPriority($webform_id);

    if (empty($waitlist)) {
      $this->logger->notice('No waitlisted candidates available for promotion in webform @webform_id', [
        '@webform_id' => $webform_id,
      ]);
      return NULL;
    }

    // Get the first candidate in waitlist
    $next_candidate = $waitlist[0];
    $submission_id = $next_candidate['submission_id'];
    $data = $next_candidate['data'];

    // Determine batch number (increment from highest existing batch)
    $max_batch = $this->database->select('avt_internship_offer_tracking', 'ot')
      ->condition('submission_id', $submission_id, '<>')
      ->fields('ot', ['offer_batch'])
      ->orderBy('offer_batch', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchField();

    $new_batch = $max_batch ? $max_batch + 1 : 2;

    // Generate offer letter
    try {
      $offer_result = $this->documentGenerationService->generateOfferLetter($submission_id);

      if (!$offer_result || !$offer_result['success']) {
        $this->logger->error('Failed to generate offer letter for promoted candidate @sid', [
          '@sid' => $submission_id,
        ]);
        return NULL;
      }
      
      $document_id = $offer_result['document_id'];

      // Generate offer token
      $config = $this->configFactory->get('avt_internship.offer_letter_settings');
      $expiry_days = $config->get('default_expiry_days') ?? 15;
      $token_length = $config->get('token_length') ?? 64;
      $token = bin2hex(random_bytes($token_length / 2));
      $expires_at = strtotime("+{$expiry_days} days");

      // Insert/Update offer tracking with promotion info
      $existing = $this->database->select('avt_internship_offer_tracking', 'ot')
        ->fields('ot', ['id'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchField();

      // Get priority from custom table
      $priority_result = $this->database->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['selection_priority'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchField();
      $priority = $priority_result ?? NULL;
      
      if ($existing) {
        $this->database->update('avt_internship_offer_tracking')
          ->fields([
            'offer_token' => $token,
            'status' => 'pending',
            'sent_at' => time(),
            'expires_at' => $expires_at,
            'selection_priority' => $priority,
            'offer_batch' => $new_batch,
            'promoted_from_waitlist' => 1,
            'promotion_date' => time(),
          ])
          ->condition('id', $existing)
          ->execute();
      }
      else {
        $this->database->insert('avt_internship_offer_tracking')
          ->fields([
            'submission_id' => $submission_id,
            'document_id' => $document_id,
            'offer_token' => $token,
            'status' => 'pending',
            'sent_at' => time(),
            'expires_at' => $expires_at,
            'selection_priority' => $priority,
            'offer_batch' => $new_batch,
            'promoted_from_waitlist' => 1,
            'promotion_date' => time(),
          ])
          ->execute();
      }

      // Send offer email
      $email_sent = $this->sendOfferEmail($submission_id, $document_id, $token, $expires_at);

      if ($email_sent) {
        $this->logger->notice('Successfully promoted candidate @sid from waitlist to batch @batch', [
          '@sid' => $submission_id,
          '@batch' => $new_batch,
        ]);

        return [
          'success' => TRUE,
          'submission_id' => $submission_id,
          'batch' => $new_batch,
          'applicant_name' => ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''),
          'applicant_email' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
        ];
      }

      return NULL;

    }
    catch (\Exception $e) {
      $this->logger->error('Error promoting candidate from waitlist: @message', [
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Send batch offers to top N candidates.
   *
   * @param string $webform_id
   *   The webform ID.
   * @param int $batch_size
   *   Number of offers to send (default 6).
   * @param int $batch_number
   *   The batch number (default 1).
   *
   * @return array
   *   Result array with success count and details.
   */
  public function sendBatchOffers($webform_id, $batch_size = 6, $batch_number = 1) {
    // Get all accepted candidates sorted by priority
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    $sids = $query->execute();

    $accepted_candidates = [];
    foreach ($sids as $sid) {
      $submission = WebformSubmission::load($sid);
      if (!$submission) {
        continue;
      }

      $data = $submission->getData();
      $internship_type = $data['internship_type'] ?? '';
      
      // Only process summer internship
      if ($internship_type !== 'summer_internship') {
        continue;
      }

      $faculty_status = \Drupal\avt_internship\Helper\InternshipHelper::getFacultyReviewStatus($sid, false);
      $application_status = \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($sid);

      // Only accepted and approved candidates
      if ($faculty_status === 'accept' && $application_status === 'approved') {
        // Check if already has offer
        $offer_tracking = $this->database->select('avt_internship_offer_tracking', 'ot')
          ->fields('ot')
          ->condition('submission_id', $sid)
          ->execute()
          ->fetchObject();

        // Only include if no offer sent yet
        if (!$offer_tracking || $offer_tracking->offer_batch === NULL) {
          // Get priority from custom table
          $priority_result = $this->database->select('avt_internship_faculty_reviews', 'fr')
            ->fields('fr', ['selection_priority'])
            ->condition('submission_id', $sid)
            ->execute()
            ->fetchField();
          
          $accepted_candidates[] = [
            'submission_id' => $sid,
            'submission' => $submission,
            'data' => $data,
            'priority' => $priority_result ?? 999,
            'created' => $submission->getCreatedTime(),
          ];
        }
      }
    }

    // Sort by priority
    usort($accepted_candidates, function ($a, $b) {
      if ($a['priority'] == $b['priority']) {
        return $a['created'] - $b['created'];
      }
      return $a['priority'] - $b['priority'];
    });

    // Take top N candidates
    $candidates_to_send = array_slice($accepted_candidates, 0, $batch_size);
    $results = [
      'success' => 0,
      'failed' => 0,
      'total' => count($candidates_to_send),
      'details' => [],
    ];

    foreach ($candidates_to_send as $candidate) {
      $submission_id = $candidate['submission_id'];
      $data = $candidate['data'];

      try {
        // Generate offer letter
        $offer_result = $this->documentGenerationService->generateOfferLetter($submission_id);

        if (!$offer_result || !$offer_result['success']) {
          $results['failed']++;
          $results['details'][] = [
            'submission_id' => $submission_id,
            'status' => 'failed',
            'reason' => 'Document generation failed',
          ];
          continue;
        }
        
        $document_id = $offer_result['document_id'];

        // Generate token
        $config = $this->configFactory->get('avt_internship.offer_letter_settings');
        $expiry_days = $config->get('default_expiry_days') ?? 15;
        $token_length = $config->get('token_length') ?? 64;
        $token = bin2hex(random_bytes($token_length / 2));
        $expires_at = strtotime("+{$expiry_days} days");

        // Insert/Update tracking
        // Get priority from custom table
        $priority_result = $this->database->select('avt_internship_faculty_reviews', 'fr')
          ->fields('fr', ['selection_priority'])
          ->condition('submission_id', $submission_id)
          ->execute()
          ->fetchField();
        $priority = $priority_result ?? NULL;
        
        $existing = $this->database->select('avt_internship_offer_tracking', 'ot')
          ->fields('ot', ['id'])
          ->condition('submission_id', $submission_id)
          ->execute()
          ->fetchField();

        if ($existing) {
          $this->database->update('avt_internship_offer_tracking')
            ->fields([
              'offer_token' => $token,
              'status' => 'pending',
              'sent_at' => time(),
              'expires_at' => $expires_at,
              'selection_priority' => $priority,
              'offer_batch' => $batch_number,
              'promoted_from_waitlist' => 0,
            ])
            ->condition('id', $existing)
            ->execute();
        }
        else {
          $this->database->insert('avt_internship_offer_tracking')
            ->fields([
              'submission_id' => $submission_id,
              'document_id' => $document_id,
              'offer_token' => $token,
              'status' => 'pending',
              'sent_at' => time(),
              'expires_at' => $expires_at,
              'selection_priority' => $priority,
              'offer_batch' => $batch_number,
              'promoted_from_waitlist' => 0,
            ])
            ->execute();
        }

        // Send email
        $email_sent = $this->sendOfferEmail($submission_id, $document_id, $token, $expires_at);

        if ($email_sent) {
          $results['success']++;
          $results['details'][] = [
            'submission_id' => $submission_id,
            'status' => 'success',
            'name' => ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''),
            'email' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
          ];
        }
        else {
          $results['failed']++;
          $results['details'][] = [
            'submission_id' => $submission_id,
            'status' => 'failed',
            'reason' => 'Email sending failed',
          ];
        }
      }
      catch (\Exception $e) {
        $results['failed']++;
        $results['details'][] = [
          'submission_id' => $submission_id,
          'status' => 'failed',
          'reason' => $e->getMessage(),
        ];
      }
    }

    $this->logger->notice('Batch @batch sent: @success successful, @failed failed out of @total', [
      '@batch' => $batch_number,
      '@success' => $results['success'],
      '@failed' => $results['failed'],
      '@total' => $results['total'],
    ]);

    return $results;
  }

  /**
   * Get waitlist statistics for a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Statistics array.
   */
  public function getWaitlistStatistics($webform_id) {
    $waitlist = $this->getWaitlistByPriority($webform_id);

    return [
      'total_waitlisted' => count($waitlist),
      'highest_priority' => !empty($waitlist) ? $waitlist[0]['priority'] : NULL,
      'lowest_priority' => !empty($waitlist) ? end($waitlist)['priority'] : NULL,
    ];
  }

  /**
   * Send offer letter email to candidate.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $document_id
   *   The generated document ID.
   * @param string $token
   *   The offer acceptance token.
   * @param int $expires_at
   *   Token expiration timestamp.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  protected function sendOfferEmail($submission_id, $document_id, $token, $expires_at) {
    // Check if we're in development mode - skip email sending
    if (avt_internship_is_development_mode()) {
      $this->logger->info('DEV MODE: Skipped sending waitlist offer email for submission @sid, document @did', [
        '@sid' => $submission_id,
        '@did' => $document_id,
      ]);
      return TRUE; // Simulate successful send
    }
    
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return FALSE;
    }

    $data = $submission->getData();
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    
    // Get recipient email
    $to_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: NULL;
    if (!$to_email) {
      $this->logger->error('No email found for submission @sid', ['@sid' => $submission_id]);
      return FALSE;
    }

    // Get document record to fetch document_number
    $document_record = $this->database->select('avt_internship_documents', 'd')
      ->fields('d')
      ->condition('id', $document_id)
      ->execute()
      ->fetchObject();
    
    if (!$document_record) {
      $this->logger->error('Document record @did not found', ['@did' => $document_id]);
      return FALSE;
    }
    
    // Get document file
    $file = File::load($document_record->file_id);
    if (!$file) {
      $this->logger->error('Document file for document @did not found', ['@did' => $document_id]);
      return FALSE;
    }

    // Build acceptance URLs
    $base_url = \Drupal::request()->getSchemeAndHttpHost();
    $accept_url = $base_url . '/internship/offer/accept/' . $token;
    $reject_url = $base_url . '/internship/offer/reject/' . $token;

    // Prepare email parameters - match the structure expected by avt_internship_mail()
    $params = [
      'subject' => 'Internship Offer Letter - IIST',
      'attachment' => $file,
      'variables' => [
        'student_name' => ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''),
        'acceptance_url' => $accept_url,
        'expiry_date' => date('F d, Y', $expires_at),
        'document_number' => $document_record->document_number ?? 'N/A',
        'file_url' => $file->createFileUrl(),
      ],
    ];

    // Send email
    $result = $this->mailManager->mail(
      'avt_internship',
      'offer_letter',
      $to_email,
      'en',
      $params,
      $config->get('from_email') ?? \Drupal::config('system.site')->get('mail'),
      TRUE
    );

    if ($result['result']) {
      $this->logger->info('Offer letter email sent to @email for submission @sid', [
        '@email' => $to_email,
        '@sid' => $submission_id,
      ]);
      return TRUE;
    }

    $this->logger->error('Failed to send offer letter email to @email for submission @sid', [
      '@email' => $to_email,
      '@sid' => $submission_id,
    ]);
    return FALSE;
  }

}
