<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Service for managing admin decisions on abstract submissions.
 */
class AbstractDecisionService {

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
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The abstract status service.
   *
   * @var \Drupal\avt_conference\Service\AbstractStatusService
   */
  protected $abstractStatus;

  /**
   * The email template helper.
   *
   * @var \Drupal\avt_conference\Helper\EmailTemplateHelper
   */
  protected $emailTemplateHelper;

  /**
   * Constructs an AbstractDecisionService object.
   */
  public function __construct(
    Connection $database,
    AccountInterface $current_user,
    MailManagerInterface $mail_manager,
    LoggerChannelFactoryInterface $logger_factory,
    EntityTypeManagerInterface $entity_type_manager,
    AbstractStatusService $abstract_status,
    $email_template_helper = NULL
  ) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
    $this->loggerFactory = $logger_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->abstractStatus = $abstract_status;
    $this->emailTemplateHelper = $email_template_helper ?: \Drupal::service('avt_conference.email_template_helper');
  }

  /**
   * Save admin decision on abstract submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param array $decision_data
   *   Decision data including:
   *   - decision: accept|minor_revision|major_revision|reject
   *   - decision_comments: Comments for author
   *   - revision_instructions: Specific revision requirements
   *   - revision_deadline: Optional deadline timestamp
   *   - notify_author: Whether to send notification
   *
   * @return int|bool
   *   The decision ID or FALSE on failure.
   */
  public function makeDecision($submission_id, array $decision_data) {
    try {
      // Get submission details
      $submission = $this->entityTypeManager
        ->getStorage('webform_submission')
        ->load($submission_id);

      if (!$submission) {
        $this->loggerFactory->get('avt_conference')->error('Submission @id not found', ['@id' => $submission_id]);
        return FALSE;
      }

      // Get conference ID from submission
      $conference_id = NULL;
      if ($submission->hasField('conference') && !$submission->get('conference')->isEmpty()) {
        $conference_id = $submission->get('conference')->value;
      }

      // Get or create abstract version
      $version_id = $this->getOrCreateVersionId($submission_id, $conference_id);

      // Get review statistics
      $review_stats = $this->getReviewStatistics($submission_id);

      // Check if decision already exists
      $existing = $this->getDecision($submission_id);

      if ($existing) {
        // Update existing decision
        $result = $this->database->update('avt_conference_admin_decisions')
          ->fields([
            'decision' => $decision_data['decision'],
            'decision_comments' => $decision_data['decision_comments'] ?? '',
            'revision_instructions' => $decision_data['revision_instructions'] ?? '',
            'revision_deadline' => !empty($decision_data['revision_deadline']) 
              ? strtotime($decision_data['revision_deadline']) 
              : NULL,
            'total_reviews' => $review_stats['total'],
            'average_rating' => $review_stats['average'],
            'accept_recommendations' => $review_stats['accept'],
            'reject_recommendations' => $review_stats['reject'],
            'revision_recommendations' => $review_stats['revision'],
            'decided_by_uid' => $this->currentUser->id(),
            'decided_at' => time(),
            'notify_author' => $decision_data['notify_author'] ?? 1,
          ])
          ->condition('submission_id', $submission_id)
          ->execute();

        $decision_id = $existing->id;
      }
      else {
        // Insert new decision
        $decision_id = $this->database->insert('avt_conference_admin_decisions')
          ->fields([
            'abstract_version_id' => $version_id,
            'submission_id' => $submission_id,
            'conference_id' => $conference_id,
            'decision' => $decision_data['decision'],
            'decision_comments' => $decision_data['decision_comments'] ?? '',
            'revision_instructions' => $decision_data['revision_instructions'] ?? '',
            'revision_deadline' => !empty($decision_data['revision_deadline']) 
              ? strtotime($decision_data['revision_deadline']) 
              : NULL,
            'total_reviews' => $review_stats['total'],
            'average_rating' => $review_stats['average'],
            'accept_recommendations' => $review_stats['accept'],
            'reject_recommendations' => $review_stats['reject'],
            'revision_recommendations' => $review_stats['revision'],
            'decided_by_uid' => $this->currentUser->id(),
            'decided_at' => time(),
            'notify_author' => $decision_data['notify_author'] ?? 1,
          ])
          ->execute();
      }

      // Update submission status
      $this->updateSubmissionStatus($submission, $decision_data['decision']);

      // Send notification if requested
      if (!empty($decision_data['notify_author'])) {
        $this->notifyAuthor($submission_id, $decision_data);
      }

      $this->loggerFactory->get('avt_conference')->info(
        'Admin decision saved for submission @sid: @decision',
        ['@sid' => $submission_id, '@decision' => $decision_data['decision']]
      );

      return $decision_id;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_conference')->error(
        'Error saving decision: @message',
        ['@message' => $e->getMessage()]
      );
      return FALSE;
    }
  }

  /**
   * Get decision for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return object|null
   *   The decision record or NULL.
   */
  public function getDecision($submission_id) {
    return $this->database->select('avt_conference_admin_decisions', 'd')
      ->fields('d')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetch();
  }

  /**
   * Get review statistics for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Statistics including total, average, and recommendation counts.
   */
  protected function getReviewStatistics($submission_id) {
    $stats = [
      'total' => 0,
      'average' => 0,
      'accept' => 0,
      'reject' => 0,
      'revision' => 0,
    ];

    // Get all reviews
    $reviews = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['overall_rating', 'recommendation'])
      ->condition('submission_id', $submission_id)
      ->condition('status', 'completed')
      ->execute()
      ->fetchAll();

    if (empty($reviews)) {
      return $stats;
    }

    $stats['total'] = count($reviews);
    $total_rating = 0;

    foreach ($reviews as $review) {
      $total_rating += $review->overall_rating ?? 0;

      // Count recommendations
      if ($review->recommendation == 'accept') {
        $stats['accept']++;
      }
      elseif ($review->recommendation == 'reject') {
        $stats['reject']++;
      }
      elseif (in_array($review->recommendation, ['minor_revision', 'major_revision'])) {
        $stats['revision']++;
      }
    }

    $stats['average'] = $stats['total'] > 0 ? round($total_rating / $stats['total'], 2) : 0;

    return $stats;
  }

  /**
   * Get or create version ID for submission.
   */
  protected function getOrCreateVersionId($submission_id, $conference_id) {
    // Check if version exists
    $version = $this->database->select('avt_conference_abstract_submissions', 's')
      ->fields('s', ['id'])
      ->condition('webform_submission_id', $submission_id)
      ->execute()
      ->fetch();

    if ($version) {
      return $version->id;
    }

    // Create new version
    return $this->database->insert('avt_conference_abstract_submissions')
      ->fields([
        'webform_submission_id' => $submission_id,
        'conference_id' => $conference_id,
        'version_number' => 1,
        'created_at' => time(),
      ])
      ->execute();
  }

  /**
   * Update submission status based on decision.
   */
  protected function updateSubmissionStatus($submission, $decision) {
    $status_map = [
      'accept' => 'accepted',
      'minor_revision' => 'revision_required',
      'major_revision' => 'major_revision_required',
      'reject' => 'rejected',
    ];

    if (isset($status_map[$decision])) {
      $this->abstractStatus->updateSubmissionStatus(
        $submission->id(),
        $status_map[$decision]
      );
    }
  }

  /**
   * Send notification email to author.
   */
  protected function notifyAuthor($submission_id, $decision_data) {
    try {
      $submission = $this->entityTypeManager
        ->getStorage('webform_submission')
        ->load($submission_id);

      if (!$submission) {
        return FALSE;
      }

      $data = $submission->getData();

      // Get author info
      $author = $submission->getOwner();
      $author_name = $author ? $author->getDisplayName() : 'Author';
      $author_email = NULL;

      // Try to get email from submission data first
      if (!empty($data['email'])) {
        $author_email = $data['email'];
      }
      elseif ($author && $author->getEmail()) {
        $author_email = $author->getEmail();
      }

      if (!$author_email) {
        $this->loggerFactory->get('avt_conference')->warning(
          'No email found for submission @sid',
          ['@sid' => $submission_id]
        );
        return FALSE;
      }

      // Get abstract title
      $abstract_title = $data['title'] ?? 'Your Abstract Submission';

      // Get conference info
      $conference_title = 'Conference';
      $conference_id = NULL;
      if (!empty($data['conference'])) {
        $conference_id = $data['conference'];
        $conference = $this->entityTypeManager
          ->getStorage('node')
          ->load($conference_id);
        if ($conference) {
          $conference_title = $conference->getTitle();
        }
      }

      // Get version number
      $version_query = $this->database->select('avt_conference_abstract_submissions', 's')
        ->fields('s', ['version_number'])
        ->condition('webform_submission_id', $submission_id)
        ->execute()
        ->fetch();
      $version_number = $version_query ? $version_query->version_number : 1;

      // Determine template type based on decision
      $template_type = 'decision_reject';
      if ($decision_data['decision'] === 'accept') {
        $template_type = 'decision_accept';
      }
      elseif (in_array($decision_data['decision'], ['minor_revision', 'major_revision'])) {
        $template_type = 'decision_revision';
      }

      // Prepare tokens for email template
      $tokens = [
        '[author_name]' => $author_name,
        '[conference_name]' => $conference_title,
        '[abstract_title]' => $abstract_title,
        '[decision]' => ucfirst(str_replace('_', ' ', $decision_data['decision'])),
        '[decision_comments]' => $decision_data['decision_comments'] ?? 'No additional comments provided.',
        '[revision_instructions]' => $decision_data['revision_instructions'] ?? '',
        '[version_number]' => $version_number,
        '[decision_date]' => date('F j, Y'),
      ];

      // Send email using template helper
      $result = $this->emailTemplateHelper->sendTemplatedEmail(
        $template_type,
        $author_email,
        $tokens
      );

      if ($result) {
        // Update notification sent timestamp
        $this->database->update('avt_conference_admin_decisions')
          ->fields(['notification_sent_at' => time()])
          ->condition('submission_id', $submission_id)
          ->execute();

        $this->loggerFactory->get('avt_conference')->info(
          'Decision notification sent to @email for submission @sid',
          ['@email' => $author_email, '@sid' => $submission_id]
        );

        return TRUE;
      }

      return FALSE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_conference')->error(
        'Error sending notification: @message',
        ['@message' => $e->getMessage()]
      );
      return FALSE;
    }
  }

  /**
   * Get decision statistics for a conference.
   *
   * @param int $conference_id
   *   The conference ID.
   *
   * @return array
   *   Statistics by decision type.
   */
  public function getDecisionStatistics($conference_id) {
    $query = $this->database->select('avt_conference_admin_decisions', 'd')
      ->fields('d', ['decision'])
      ->condition('conference_id', $conference_id);

    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('decision');

    $results = $query->execute()->fetchAll();

    $stats = [
      'accept' => 0,
      'minor_revision' => 0,
      'major_revision' => 0,
      'reject' => 0,
      'total' => 0,
    ];

    foreach ($results as $row) {
      if (isset($stats[$row->decision])) {
        $stats[$row->decision] = (int) $row->count;
        $stats['total'] += (int) $row->count;
      }
    }

    return $stats;
  }

  /**
   * Get all decisions for a conference with submission details.
   *
   * @param int $conference_id
   *   The conference ID.
   *
   * @return array
   *   Array of decisions with details.
   */
  public function getConferenceDecisions($conference_id) {
    return $this->database->select('avt_conference_admin_decisions', 'd')
      ->fields('d')
      ->condition('conference_id', $conference_id)
      ->orderBy('decided_at', 'DESC')
      ->execute()
      ->fetchAll();
  }

}
