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

      // Get academic year and ensure taxonomy term exists
      $academic_year = $data['academic_year'] ?? NULL;
      $academic_year_tid = NULL;
      
      $this->logger->info('Topic approval - Raw academic_year from submission: @year', [
        '@year' => $academic_year ?? 'NULL',
      ]);
      
      if ($academic_year) {
        // Clean the year value (remove underscores, keep only digits)
        $year_value = preg_replace('/[^0-9]/', '', trim($academic_year));
        
        $this->logger->info('Topic approval - Cleaned year value: @year', [
          '@year' => $year_value,
        ]);
        
        $academic_year_tid = $this->ensureAcademicYearExists($year_value);
        
        $this->logger->info('Topic approval - Term ID returned: @tid', [
          '@tid' => $academic_year_tid ?? 'NULL',
        ]);
      }
      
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
        'field_academic_year' => $academic_year_tid ? ['target_id' => $academic_year_tid] : NULL,
        'field_department' => $data['department'],
        'field_faculty_supervisor' => $data['faculty_supervisor'],
        'field_eligibility_criteria' => [
          'value' => $data['eligibility_criteria'],
          'format' => 'basic_html',
        ],
        'field_topic_code' => $data['topic_code'],
      ]);

      $node->save();
      
      // Log field value after save
      $saved_year_field = $node->get('field_academic_year');
      $this->logger->info('Topic approval - Node @nid saved. Academic year field: empty=@empty, tid=@tid', [
        '@nid' => $node->id(),
        '@empty' => $saved_year_field->isEmpty() ? 'YES' : 'NO',
        '@tid' => $saved_year_field->isEmpty() ? 'NULL' : $saved_year_field->target_id,
      ]);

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
   * Ensure the academic year exists as a taxonomy term.
   * Creates a new term in the internship_year vocabulary if it doesn't exist.
   *
   * @param string $year_value
   *   The academic year value (e.g., '2025', '20251').
   *
   * @return int|null
   *   The taxonomy term ID, or NULL if creation failed.
   */
  protected function ensureAcademicYearExists($year_value) {
    try {
      // Check if term already exists
      $existing_terms = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'vid' => 'internship_year',
          'name' => $year_value,
        ]);
      
      if (!empty($existing_terms)) {
        // Term exists, return its ID
        $term = reset($existing_terms);
        return $term->id();
      }
      
      // Create new taxonomy term
      $term = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->create([
          'vid' => 'internship_year',
          'name' => $year_value,
        ]);
      
      $term->save();
      
      $this->logger->info('Created internship year term "@year" (Topic approval)', [
        '@year' => $year_value,
      ]);
      
      return $term->id();
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to create internship year term "@year": @error', [
        '@year' => $year_value,
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

}
