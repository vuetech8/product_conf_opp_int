<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Service for approving topic submissions and creating nodes.
 */
class TopicApprovalService {

  use StringTranslationTrait;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The logger.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Constructs a TopicApprovalService.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    AccountInterface $current_user,
    MailManagerInterface $mail_manager,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
    $this->logger = $logger_factory->get('avt_internship');
  }

  /**
   * Approve a topic submission and create the corresponding node.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The created node, or NULL if creation failed.
   */
  public function approveTopic($submission_id) {
    try {
      // Load the submission
      $submission_storage = $this->entityTypeManager->getStorage('webform_submission');
      $submission = $submission_storage->load($submission_id);

      if (!$submission) {
        $this->logger->error('Submission @id not found', ['@id' => $submission_id]);
        return NULL;
      }

      $data = $submission->getData();

      // Check if already approved
      if (($data['approval_status'] ?? 'pending_review') === 'approved') {
        $this->logger->warning('Submission @id already approved', ['@id' => $submission_id]);
        return NULL;
      }

      // Ensure academic year is in the allowed values list
      $academic_year = $data['academic_year'] ?? NULL;
      if ($academic_year) {
        $this->ensureAcademicYearExists($academic_year);
      }
      echo $academic_year;
      die();
      // Create the node
      $node_storage = $this->entityTypeManager->getStorage('node');
      $node = $node_storage->create([
        'type' => 'internship_topic',
        'title' => $data['title'],
        'status' => 1, // Published
        'uid' => $data['faculty_supervisor'] ?? 1,
        'body' => [
          'value' => $data['project_description'],
          'format' => 'basic_html',
        ],
        'field_academic_year' => $academic_year,
        'field_department' => $data['department'],
        'field_faculty_supervisor' => $data['faculty_supervisor'],
        'field_eligibility_criteria' => [
          'value' => $data['eligibility_criteria'],
          'format' => 'basic_html',
        ],
        'field_topic_code' => $data['topic_code'],
      ]);

      $node->save();

      // Update submission status
      $submission->setElementData('approval_status', 'approved');
      $submission->setElementData('approved_node_id', $node->id());
      $submission->setElementData('approved_by', $this->currentUser->id());
      $submission->setElementData('approved_date', date('Y-m-d H:i:s'));
      $submission->save();

      // Send notification email to faculty
      $this->sendApprovalNotification($submission, $node);

      $this->logger->info('Topic @topic_code approved and node @nid created', [
        '@topic_code' => $data['topic_code'],
        '@nid' => $node->id(),
      ]);

      return $node;
    }
    catch (\Exception $e) {
      $this->logger->error('Error approving topic: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Reject a topic submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $reason
   *   The reason for rejection.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function rejectTopic($submission_id, $reason = '') {
    try {
      $submission_storage = $this->entityTypeManager->getStorage('webform_submission');
      $submission = $submission_storage->load($submission_id);

      if (!$submission) {
        return FALSE;
      }

      // Update submission status
      $submission->setElementData('approval_status', 'rejected');
      $submission->setElementData('rejection_reason', $reason);
      $submission->setElementData('rejected_by', $this->currentUser->id());
      $submission->setElementData('rejected_date', date('Y-m-d H:i:s'));
      $submission->save();

      // Send rejection notification email to faculty
      $this->sendRejectionNotification($submission, $reason);

      $this->logger->info('Topic submission @id rejected', ['@id' => $submission_id]);

      return TRUE;
    }
    catch (\Exception $e) {
      $this->logger->error('Error rejecting topic: @message', ['@message' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Send approval notification to faculty.
   */
  protected function sendApprovalNotification($submission, $node) {
    $data = $submission->getData();
    $faculty_uid = $data['faculty_supervisor'] ?? NULL;

    if (!$faculty_uid) {
      return;
    }

    $faculty = $this->entityTypeManager->getStorage('user')->load($faculty_uid);
    if (!$faculty) {
      return;
    }

    $params = [
      'subject' => $this->t('Your Topic Submission Has Been Approved'),
      'faculty_name' => $faculty->getDisplayName(),
      'topic_code' => $data['topic_code'],
      'topic_title' => $data['title'],
      'node_url' => $node->toUrl('canonical', ['absolute' => TRUE])->toString(),
    ];

    $this->mailManager->mail(
      'avt_internship',
      'topic_approved',
      $faculty->getEmail(),
      $faculty->getPreferredLangcode(),
      $params
    );
  }

  /**
   * Send rejection notification to faculty.
   */
  protected function sendRejectionNotification($submission, $reason) {
    $data = $submission->getData();
    $faculty_uid = $data['faculty_supervisor'] ?? NULL;

    if (!$faculty_uid) {
      return;
    }

    $faculty = $this->entityTypeManager->getStorage('user')->load($faculty_uid);
    if (!$faculty) {
      return;
    }

    $params = [
      'subject' => $this->t('Your Topic Submission Has Been Rejected'),
      'faculty_name' => $faculty->getDisplayName(),
      'topic_code' => $data['topic_code'],
      'topic_title' => $data['title'],
      'reason' => $reason,
    ];

    $this->mailManager->mail(
      'avt_internship',
      'topic_rejected',
      $faculty->getEmail(),
      $faculty->getPreferredLangcode(),
      $params
    );
  }

  /**
   * Ensure the academic year exists in the field's allowed values.
   * Stores year as simple numeric value (e.g., 2025, 20251, 20252).
   *
   * @param string $academic_year
   *   The academic year value (e.g., '2025', '20251').
   */
  protected function ensureAcademicYearExists($academic_year) {
    // Clean and normalize: Keep only digits (e.g., '2025', '20251')
    // This ensures consistent storage format for filtering
    $normalized_year = preg_replace('/[^0-9]/', '', trim($academic_year));
    
    // Load the field storage config
    $field_storage = $this->entityTypeManager
      ->getStorage('field_storage_config')
      ->load('node.field_academic_year');
    
    if (!$field_storage) {
      $this->logger->error('Field storage for field_academic_year not found');
      return;
    }
    
    // Get current allowed values
    $settings = $field_storage->getSettings();
    $allowed_values = $settings['allowed_values'] ?? [];
    
    // Ensure allowed_values is an array and normalize structure
    if (!is_array($allowed_values)) {
      $allowed_values = [];
    }
    
    // Normalize all values to array format and force scalar labels
    $normalized_values = [];
    foreach ($allowed_values as $item) {
      if (is_array($item) && isset($item['value'])) {
        $label = $item['label'] ?? $item['value'];
        if (is_array($label)) {
          $label = reset($label);
        }
        $normalized_values[] = [
          'value' => (string) $item['value'],
          'label' => (string) $label,
        ];
      }
    }
    $allowed_values = $normalized_values;
    
    // Check if the value already exists
    $value_exists = FALSE;
    foreach ($allowed_values as $allowed_value) {
      if ($allowed_value['value'] === $normalized_year) {
        $value_exists = TRUE;
        break;
      }
    }
    
    // Add the new academic year if it doesn't exist
    if (!$value_exists) {
      // Create display label (e.g., '2025', '20251', '20252')
      $display_label = $normalized_year;
      
      // Simply append the new value (cannot modify existing values when field has data)
      $allowed_values[] = [
        'value' => $normalized_year,
        'label' => $display_label,
      ];
      
      // IMPORTANT: Only save if we're truly adding a NEW value
      // Do not modify or reorder existing values
      try {
        $settings['allowed_values'] = $allowed_values;
        $field_storage->setSettings($settings);
        $field_storage->save();
        
        $this->logger->info('Added academic year @year to field_academic_year allowed values (Topic approved)', [
          '@year' => $display_label,
        ]);
      }
      catch (\Exception $e) {
        $this->logger->error('Failed to add academic year @year: @error', [
          '@year' => $display_label,
          '@error' => $e->getMessage(),
        ]);
      }
    }
  }

}
