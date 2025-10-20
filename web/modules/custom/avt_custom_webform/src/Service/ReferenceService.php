<?php

namespace Drupal\avt_custom_webform\Service;

use Drupal\avt_custom_webform\Helper\AvtCommunicationHelper;
use Drupal\avt_custom_webform\Service\TokenService;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform\WebformSubmissionInterface;

/**
 * Service for managing reference workflow and data.
 */
class ReferenceService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The token service.
   *
   * @var \Drupal\avt_custom_webform\Service\TokenService
   */
  protected $tokenService;

  /**
   * The communication helper.
   *
   * @var \Drupal\avt_custom_webform\Helper\AvtCommunicationHelper
   */
  protected $communicationHelper;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a ReferenceService object.
   */
  public function __construct(Connection $database, TokenService $token_service, AvtCommunicationHelper $communication_helper, EntityTypeManagerInterface $entity_type_manager) {
    $this->database = $database;
    $this->tokenService = $token_service;
    $this->communicationHelper = $communication_helper;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Process references for a webform submission.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $submission
   *   The webform submission.
   * @param array $webform_config
   *   Webform-specific configuration.
   *
   * @return array
   *   Array of results with token data.
   */
  public function processSubmissionReferences(WebformSubmissionInterface $submission, array $webform_config = []) {
    $submission_data = $submission->getData();
    $webform = $submission->getWebform();
    $results = [];

    // Extract reference data from submission
    $references = $this->extractReferenceData($submission_data, $webform_config);
    
    if (empty($references)) {
      return $results;
    }

    // Get candidate data
    $candidate_data = $this->extractCandidateData($submission_data);

    // Process each reference
    foreach ($references as $index => $reference) {
      $result = $this->processIndividualReference(
        $submission,
        $reference,
        $index + 1,
        $candidate_data,
        $webform_config
      );
      
      if ($result) {
        $results[] = $result;
        
        // Update webform submission with initial reference status
        $this->updateSubmissionReferenceStatus($submission, $index + 1, 'email_sent');
      }
    }

    // Send admin notification for new application
    if (!empty($results)) {
      $admin_subject = 'New Application Submitted - ' . $webform->label();
      $admin_body = "New application submitted:\n\n";
      $admin_body .= "Submission ID: " . $submission->id() . "\n";
      $admin_body .= "Form: " . $webform->label() . "\n";
      $admin_body .= "Created: " . date('Y-m-d H:i:s', $submission->getCreatedTime()) . "\n";
      $admin_body .= "Number of references: " . count($results) . "\n";
      
      $this->communicationHelper->sendMail(
        'admin@iist.ac.in', // You may want to make this configurable
        $admin_subject,
        $admin_body
      );
    }

    return $results;
  }

  /**
   * Process an individual reference.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $submission
   *   The webform submission.
   * @param array $reference_data
   *   Reference data.
   * @param int $reference_index
   *   Reference index.
   * @param array $candidate_data
   *   Candidate data.
   * @param array $webform_config
   *   Webform configuration.
   *
   * @return array|false
   *   Token data on success, FALSE on failure.
   */
  protected function processIndividualReference(WebformSubmissionInterface $submission, array $reference_data, $reference_index, array $candidate_data, array $webform_config) {
    $webform = $submission->getWebform();
    
    // Check if token already exists for this reference
    if ($this->tokenService->tokenExistsForReference($submission->id(), $reference_index)) {
      return FALSE;
    }

    // Generate verification token
    $expiry_days = $webform_config['token_expiry_days'] ?? 30;
    $token = $this->tokenService->generateToken(
      $submission->id(),
      $reference_data['email'],
      $reference_data['name'],
      $reference_index,
      $webform->id(),
      $expiry_days
    );

    // Get token data
    $token_data = $this->tokenService->getTokenData($token);
    
    if (!$token_data) {
      return FALSE;
    }

    // Prepare submission data for email
    $submission_data = [
      'submission_id' => $submission->id(),
      'webform_id' => $webform->id(),
      'webform_title' => $webform->label(),
      'created' => $submission->getCreatedTime(),
    ];

    // Send verification email
    $verification_subject = 'Reference Verification Required - ' . $submission_data['webform_title'];
    $verification_body = "Dear " . $reference_data['name'] . ",\n\n";
    $verification_body .= "You have been requested to provide a reference for an application.\n";
    $verification_body .= "Please click the link below to complete the reference verification:\n\n";
    $verification_body .= $token_data['verification_url'] . "\n\n";
    $verification_body .= "This link will expire on " . date('Y-m-d H:i:s', $token_data['expires_at']) . "\n\n";
    $verification_body .= "Thank you for your cooperation.\n\nIIST";
    
    $email_result = $this->communicationHelper->sendMail(
      $reference_data['email'],
      $verification_subject,
      $verification_body
    );

    if ($email_result['success']) {
      return $token_data;
    }

    return FALSE;
  }

  /**
   * Save reference feedback.
   *
   * @param int $token_id
   *   The token ID.
   * @param array $feedback_data
   *   Feedback data.
   *
   * @return int|false
   *   Feedback ID on success, FALSE on failure.
   */
  public function saveReferenceFeedback($token_id, array $feedback_data) {
    // Prepare feedback data
    $fields = [
      'token_id' => $token_id,
      'verification_status' => $feedback_data['verification_status'],
      'feedback_text' => $feedback_data['feedback_text'] ?? '',
      'reference_rating' => $feedback_data['reference_rating'] ?? NULL,
      'reference_phone' => $feedback_data['reference_phone'] ?? '',
      'submitted_timestamp' => time(),
      'reference_ip' => \Drupal::request()->getClientIp(),
      'user_agent' => \Drupal::request()->headers->get('User-Agent'),
    ];

    // Store additional data as JSON
    if (!empty($feedback_data['additional_data'])) {
      $fields['additional_data'] = json_encode($feedback_data['additional_data']);
    }

    // Insert feedback
    $feedback_id = $this->database->insert('avt_reference_feedback')
      ->fields($fields)
      ->execute();

    if ($feedback_id) {
      // Get token data to update submission
      $token_data = $this->database->select('avt_reference_verification_tokens', 't')
        ->fields('t')
        ->condition('id', $token_id)
        ->execute()
        ->fetchAssoc();

      if ($token_data) {
        // Mark token as completed
        $this->tokenService->markTokenAsUsed($token_data['verification_token']);
        
        // Update webform submission
        $this->updateSubmissionWithFeedback($token_data, $feedback_data);
        
        // Send completion notification to admin
        $this->sendCompletionNotifications($token_data, $feedback_data);
        
        // Check if all references are completed
        $this->checkAllReferencesCompleted($token_data['submission_id']);
      }
    }

    return $feedback_id;
  }

  /**
   * Update webform submission with reference feedback.
   *
   * @param array $token_data
   *   Token data.
   * @param array $feedback_data
   *   Feedback data.
   */
  protected function updateSubmissionWithFeedback(array $token_data, array $feedback_data) {
    try {
      $submission = WebformSubmission::load($token_data['submission_id']);

      if ($submission) {
        $data = $submission->getData();
        $ref_index = $token_data['reference_index'];
        
        // Update reference status fields
        $data["reference_{$ref_index}_status"] = $feedback_data['verification_status'];
        $data["reference_{$ref_index}_feedback"] = $feedback_data['feedback_text'] ?? '';
        $data["reference_{$ref_index}_rating"] = $feedback_data['reference_rating'] ?? '';
        $data["reference_{$ref_index}_completed_date"] = date('Y-m-d H:i:s');
        
        // Add additional feedback data
        if (!empty($feedback_data['reference_phone'])) {
          $data["reference_{$ref_index}_contact_phone"] = $feedback_data['reference_phone'];
        }

        $submission->setData($data);
        $submission->save();
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Failed to update submission with feedback: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Send completion notifications.
   *
   * @param array $token_data
   *   Token data.
   * @param array $feedback_data
   *   Feedback data.
   */
  protected function sendCompletionNotifications(array $token_data, array $feedback_data) {
    try {
      $submission = WebformSubmission::load($token_data['submission_id']);

      if ($submission) {
        $candidate_data = $this->extractCandidateData($submission->getData());
        
        // Send reference completion notification
        $completion_subject = 'Reference Feedback Completed';
        $completion_body = "Dear " . ($candidate_data['name'] ?? 'Candidate') . ",\n\n";
        $completion_body .= "A reference has completed their feedback for your application.\n";
        $completion_body .= "Reference Token: " . $token_data['token'] . "\n";
        $completion_body .= "Feedback submitted on: " . date('Y-m-d H:i:s') . "\n\n";
        $completion_body .= "Thank you.\n\nIIST";
        
        $this->communicationHelper->sendMail(
          $candidate_data['email'] ?? 'admin@iist.ac.in',
          $completion_subject,
          $completion_body
        );
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Failed to send completion notification: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Check if all references are completed for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   */
  protected function checkAllReferencesCompleted($submission_id) {
    $pending_count = $this->tokenService->getPendingTokensCount($submission_id);
    
    if ($pending_count === 0) {
      // All references completed - send notification
      try {
        $submission = WebformSubmission::load($submission_id);

        if ($submission) {
          $candidate_data = $this->extractCandidateData($submission->getData());
          
          // Send admin notification that all references are completed
          $admin_subject = 'All References Completed - ' . $submission->getWebform()->label();
          $admin_body = "All references have been completed for application:\n\n";
          $admin_body .= "Submission ID: " . $submission_id . "\n";
          $admin_body .= "Form: " . $submission->getWebform()->label() . "\n";
          $admin_body .= "Candidate: " . ($candidate_data['name'] ?? 'Unknown') . "\n";
          $admin_body .= "Completed on: " . date('Y-m-d H:i:s') . "\n\n";
          $admin_body .= "You can now proceed with the application review.\n\nIIST";
          
          $this->communicationHelper->sendMail(
            'admin@iist.ac.in',
            $admin_subject,
            $admin_body
          );
          
          // Update submission status to indicate all references completed
          $this->updateSubmissionReferenceStatus($submission, 0, 'all_completed');
        }
      }
      catch (\Exception $e) {
        \Drupal::logger('avt_custom_webform')->error('Failed to process all references completed: @message', ['@message' => $e->getMessage()]);
      }
    }
  }

  /**
   * Extract reference data from webform submission.
   *
   * @param array $submission_data
   *   Submission data.
   * @param array $webform_config
   *   Webform configuration.
   *
   * @return array
   *   Array of reference data.
   */
  protected function extractReferenceData(array $submission_data, array $webform_config = []) {
    $references = [];
    $max_references = $webform_config['max_references'] ?? 10;

    // Determine number of references to process
    $num_references = $submission_data['number_of_references'] ?? 
                     $webform_config['required_references'] ?? 
                     $this->countReferenceFields($submission_data);

    for ($i = 1; $i <= min($num_references, $max_references); $i++) {
      if (!empty($submission_data["reference_{$i}_email"])) {
        $reference = $this->buildReferenceData($submission_data, $i, $webform_config);
        
        if ($this->validateReferenceData($reference)) {
          $references[] = $reference;
        }
      }
    }

    return $references;
  }

  /**
   * Build reference data from submission.
   *
   * @param array $submission_data
   *   Submission data.
   * @param int $index
   *   Reference index.
   * @param array $webform_config
   *   Webform configuration.
   *
   * @return array
   *   Reference data.
   */
  protected function buildReferenceData(array $submission_data, $index, array $webform_config = []) {
    $reference = [
      'name' => $submission_data["reference_{$index}_name"] ?? '',
      'email' => $submission_data["reference_{$index}_email"] ?? '',
      'title' => $submission_data["reference_{$index}_title"] ?? '',
      'company' => $submission_data["reference_{$index}_company"] ?? '',
      'relationship' => $submission_data["reference_{$index}_relationship"] ?? '',
    ];

    // Add optional fields based on configuration
    $additional_fields = $webform_config['additional_fields'] ?? [];
    $reference['additional_fields'] = [];

    foreach ($additional_fields as $field) {
      $field_name = "reference_{$index}_{$field}";
      if (isset($submission_data[$field_name])) {
        $reference['additional_fields'][$field] = $submission_data[$field_name];
      }
    }

    // Set email template if specified
    $reference['email_template'] = $webform_config['email_template'] ?? 'default';

    return $reference;
  }

  /**
   * Extract candidate data from submission.
   *
   * @param array $submission_data
   *   Submission data.
   *
   * @return array
   *   Candidate data.
   */
  protected function extractCandidateData(array $submission_data) {
    return [
      'name' => $submission_data['full_name'] ?? 
                $submission_data['candidate_name'] ?? 
                $submission_data['name'] ?? '',
      'email' => $submission_data['email'] ?? 
                 $submission_data['candidate_email'] ?? '',
      'phone' => $submission_data['phone'] ?? 
                 $submission_data['candidate_phone'] ?? 
                 $submission_data['mobile'] ?? '',
      'position' => $submission_data['position'] ?? 
                    $submission_data['position_applied'] ?? 
                    $submission_data['post_applying_for'] ?? '',
    ];
  }

  /**
   * Validate reference data.
   *
   * @param array $reference
   *   Reference data.
   *
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  protected function validateReferenceData(array $reference) {
    return !empty($reference['name']) && 
           !empty($reference['email']) && 
           filter_var($reference['email'], FILTER_VALIDATE_EMAIL);
  }

  /**
   * Count reference fields in submission data.
   *
   * @param array $submission_data
   *   Submission data.
   *
   * @return int
   *   Number of reference fields with data.
   */
  protected function countReferenceFields(array $submission_data) {
    $count = 0;
    for ($i = 1; $i <= 10; $i++) {
      if (!empty($submission_data["reference_{$i}_email"])) {
        $count++;
      }
    }
    return $count;
  }

  /**
   * Update submission reference status.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $submission
   *   The submission.
   * @param int $reference_index
   *   Reference index (0 for overall status).
   * @param string $status
   *   The status.
   */
  protected function updateSubmissionReferenceStatus(WebformSubmissionInterface $submission, $reference_index, $status) {
    try {
      $data = $submission->getData();
      
      if ($reference_index === 0) {
        // Overall status
        $data['overall_reference_status'] = $status;
      } else {
        // Individual reference status
        $data["reference_{$reference_index}_status"] = $status;
        $data["reference_{$reference_index}_email_sent_date"] = date('Y-m-d H:i:s');
      }
      
      $submission->setData($data);
      $submission->save();
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Failed to update submission reference status: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Get reference status for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Reference status data.
   */
  public function getReferenceStatus($submission_id) {
    $tokens = $this->tokenService->getTokensForSubmission($submission_id);
    $status = [
      'total' => count($tokens),
      'pending' => 0,
      'completed' => 0,
      'expired' => 0,
      'references' => [],
    ];

    foreach ($tokens as $token) {
      $status['references'][] = [
        'index' => $token['reference_index'],
        'name' => $token['reference_name'],
        'email' => $token['reference_email'],
        'status' => $token['status'],
        'created' => $token['created_timestamp'],
        'expires' => $token['expires_timestamp'],
        'completed' => $token['completed_timestamp'],
        'reminder_count' => $token['reminder_count'],
      ];

      $status[$token['status']]++;
    }

    // Calculate completion percentage
    $status['completion_percentage'] = $status['total'] > 0 ? 
      round(($status['completed'] / $status['total']) * 100, 1) : 0;

    return $status;
  }

  /**
   * Get all references for a submission with feedback.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Reference data with feedback.
   */
  public function getAllReferencesForSubmission($submission_id) {
    $query = $this->database->select('avt_reference_verification_tokens', 't');
    $query->leftJoin('avt_reference_feedback', 'f', 't.id = f.token_id');
    $query->fields('t');
    $query->addField('f', 'verification_status', 'feedback_status');
    $query->addField('f', 'feedback_text');
    $query->addField('f', 'reference_rating');
    $query->addField('f', 'reference_phone', 'feedback_phone');
    $query->addField('f', 'submitted_timestamp', 'feedback_submitted');
    $query->condition('t.submission_id', $submission_id);
    $query->orderBy('t.reference_index', 'ASC');

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Send reminder emails for pending references.
   *
   * @param array $config
   *   Configuration for reminders.
   *
   * @return int
   *   Number of reminder emails sent.
   */
  public function sendReminderEmails(array $config = []) {
    $reminder_days = $config['reminder_days'] ?? 7;
    $max_reminders = $config['max_reminders'] ?? 2;
    
    $tokens_needing_reminder = $this->tokenService->getTokensNeedingReminder($reminder_days, $max_reminders);
    $sent_count = 0;

    foreach ($tokens_needing_reminder as $token_data) {
      try {
        $submission = WebformSubmission::load($token_data['submission_id']);

        if ($submission) {
          $submission_data = $submission->getData();
          $candidate_data = $this->extractCandidateData($submission_data);
          $reference_data = [
            'name' => $token_data['reference_name'],
            'email' => $token_data['reference_email'],
          ];

          // Send reminder email
          $reminder_subject = 'Reminder: Reference Verification Required';
          $reminder_body = "Dear " . $reference_data['name'] . ",\n\n";
          $reminder_body .= "This is a reminder that you have a pending reference verification.\n";
          $reminder_body .= "Please complete your reference feedback using the link below:\n\n";
          $reminder_body .= $token_data['verification_url'] . "\n\n";
          $reminder_body .= "This link will expire on " . date('Y-m-d H:i:s', $token_data['expires_at']) . "\n\n";
          $reminder_body .= "Thank you for your cooperation.\n\nIIST";
          
          $sent_result = $this->communicationHelper->sendMail(
            $reference_data['email'],
            $reminder_subject,
            $reminder_body
          );

          if ($sent_result['success']) {
            $sent_count++;
          }
        }
      }
      catch (\Exception $e) {
        \Drupal::logger('avt_custom_webform')->error('Failed to send reminder email: @message', ['@message' => $e->getMessage()]);
      }
    }

    return $sent_count;
  }

  /**
   * Gets submission data for display purposes.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array|null
   *   The submission data or NULL if not found.
   */
  public function getSubmissionData(int $submission_id): ?array {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        return NULL;
      }

      $data = $submission->getData();
      $webform = $submission->getWebform();

      return [
        'submission_id' => $submission_id,
        'webform_id' => $webform->id(),
        'webform_title' => $webform->label(),
        'data' => $data,
        'created' => $submission->getCreatedTime(),
        'applicant_name' => $data['name'] ?? $data['applicant_name'] ?? 'Unknown',
        'applicant_email' => $data['email'] ?? $data['applicant_email'] ?? '',
      ];
    }
    catch (\Exception $e) {
      // Log to watchdog since no logger service available
      \Drupal::logger('avt_custom_webform')->error('Failed to get submission data: @error', [
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Gets reference feedback for a specific reference.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $reference_field
   *   The reference field name.
   * @param string $reference_email
   *   The reference email address.
   *
   * @return array|null
   *   The feedback data or NULL if not found.
   */
  public function getReferenceFeedback(int $submission_id, string $reference_field, string $reference_email): ?array {
    try {
      $query = $this->database->select('avt_reference_feedback', 'f')
        ->fields('f')
        ->condition('webform_submission_id', $submission_id)
        ->condition('reference_field', $reference_field)
        ->condition('reference_email', $reference_email)
        ->execute();

      $result = $query->fetchAssoc();
      if ($result) {
        $result['feedback_data'] = json_decode($result['feedback_data'], TRUE);
        return $result;
      }

      return NULL;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Failed to get reference feedback: @error', [
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Resends verification email with a new token.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $reference_field
   *   The reference field name.
   * @param string $reference_email
   *   The reference email address.
   *
   * @return string|null
   *   The new token or NULL on failure.
   */
  public function resendVerificationEmail(int $submission_id, string $reference_field, string $reference_email): ?string {
    try {
      // Generate new token with proper parameters
      $new_token = $this->tokenService->generateToken(
        $submission_id, 
        $reference_email, 
        $reference_field, 
        1, // reference index
        'webform_id', // will get from submission
        7 // 7 days expiry
      );
      
      if (!$new_token) {
        return NULL;
      }

      // Get submission data
      $submission_data = $this->getSubmissionData($submission_id);
      if (!$submission_data) {
        return NULL;
      }

      // Prepare reference data for email
      $reference_data = [
        'email' => $reference_email,
        'token' => $new_token,
      ];

      // Send verification email
      $verification_subject = 'Reference Verification Required (Resent)';
      $verification_body = "Dear Reference Provider,\n\n";
      $verification_body .= "You have been requested to provide a reference for an application.\n";
      $verification_body .= "Please click the link below to complete the reference verification:\n\n";
      $verification_body .= $reference_data['verification_url'] ?? 'Please contact admin for the verification link' . "\n\n";
      $verification_body .= "Thank you for your cooperation.\n\nIIST";
      
      $email_result = $this->communicationHelper->sendMail(
        $reference_email,
        $verification_subject,
        $verification_body
      );

      if ($email_result['success']) {
        \Drupal::logger('avt_custom_webform')->info('Verification email resent for submission @id, field @field', [
          '@id' => $submission_id,
          '@field' => $reference_field,
        ]);
        return $new_token;
      }

      return NULL;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Failed to resend verification email: @error', [
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Delete all reference data for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function deleteSubmissionReferences($submission_id) {
    try {
      $this->tokenService->deleteTokensForSubmission($submission_id);
      return TRUE;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Failed to delete submission references: @message', ['@message' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Stores a webform submission for manual reference processing.
   *
   * This method extracts reference information from the submission but doesn't
   * send verification emails, storing the data for manual admin review.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $webform_submission
   *   The webform submission.
   * @param array $webform_config
   *   Configuration array containing field mappings.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function storeSubmissionForManualProcessing(WebformSubmissionInterface $webform_submission, array $webform_config): bool {
    try {
      $submission_data = $webform_submission->getData();
      $reference_field = $webform_config['reference_field'];
      
      if (!isset($submission_data[$reference_field]) || !is_array($submission_data[$reference_field])) {
        \Drupal::logger('avt_custom_webform')->warning('Reference field @field not found in submission @id', [
          '@field' => $reference_field,
          '@id' => $webform_submission->id(),
        ]);
        return FALSE;
      }

      $references = $submission_data[$reference_field];
      $processed_count = 0;

      foreach ($references as $index => $reference) {
        if (!is_array($reference) || empty($reference[$webform_config['email_subfield']])) {
          continue;
        }

        $email = $reference[$webform_config['email_subfield']];
        $name = $reference[$webform_config['name_subfield']] ?? '';
        $position = $reference[$webform_config['position_subfield']] ?? '';

        // Create token but don't send email yet (manual processing)
        $token_data = $this->tokenService->generateToken(
          $webform_submission->id(),
          $email,
          $name,
          $index,
          $webform_submission->getWebform()->id()
        );

        if ($token_data) {
          $processed_count++;
          \Drupal::logger('avt_custom_webform')->info('Stored reference @email for manual processing (submission @id)', [
            '@email' => $email,
            '@id' => $webform_submission->id(),
          ]);
        }
      }

      return $processed_count > 0;

    } catch (\Exception $e) {
      \Drupal::logger('avt_custom_webform')->error('Error storing submission for manual processing: @error', [
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

}