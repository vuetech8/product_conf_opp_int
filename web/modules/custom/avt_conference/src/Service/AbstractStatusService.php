<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\avt_conference\Helper\EmailTemplateHelper;

/**
 * Simplified service for managing abstract submission status.
 * 
 * Note: Version/revision tracking has been removed. All status changes
 * are made directly on the webform submissions.
 */
class AbstractStatusService {

  use StringTranslationTrait;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The email template helper.
   *
   * @var \Drupal\avt_conference\Helper\EmailTemplateHelper
   */
  protected $emailTemplateHelper;

  /**
   * Constructs an AbstractStatusService object.
   */
  public function __construct(Connection $database, AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager, MessengerInterface $messenger, MailManagerInterface $mail_manager, EmailTemplateHelper $email_template_helper) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->mailManager = $mail_manager;
    $this->emailTemplateHelper = $email_template_helper;
  }

  /**
   * Update review progress for an abstract submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   */
  public function updateReviewProgress($submission_id) {
    $reviews = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll();

    $total = count($reviews);
    $completed = 0;
    $total_rating = 0;

    foreach ($reviews as $review) {
      if ($review->status == 'completed') {
        $completed++;
        $total_rating += $review->overall_rating ?? 0;
      }
    }

    // Status is managed through webform submission data directly
    // Admin can change status as needed through the UI
    // No automatic status changes
  }

  /**
   * Log status change event for audit purposes.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $old_status
   *   The old status (optional).
   * @param string $new_status
   *   The new status.
   * @param string $reason
   *   The reason for status change.
   */
  protected function logStatusChange($submission_id, $old_status, $new_status, $reason = '') {
    // Log to watchdog for audit trail
    \Drupal::logger('avt_conference')->info(
      'Abstract @id status changed from @old to @new. Reason: @reason. Changed by: @user',
      [
        '@id' => $submission_id,
        '@old' => $old_status ?: 'none',
        '@new' => $new_status,
        '@reason' => $reason,
        '@user' => $this->currentUser->id(),
      ]
    );
  }

  /**
   * Get user role for logging.
   *
   * @return string
   *   The user role.
   */
  protected function getUserRole() {
    $roles = $this->currentUser->getRoles();
    if (in_array('administrator', $roles)) {
      return 'admin';
    }
    if (in_array('conference_admin', $roles)) {
      return 'admin';
    }
    if (in_array('reviewer', $roles)) {
      return 'reviewer';
    }
    return 'author';
  }

  /**
   * Get status badge HTML.
   *
   * @param string $status
   *   The status.
   *
   * @return string
   *   HTML badge markup.
   */
  public function getStatusBadge($status) {
    $badges = [
      'pending' => '<span class="badge bg-warning text-dark">📋 Pending Reviewer Assignment</span>',
      'under_review' => '<span class="badge bg-primary">👀 Under Review</span>',
      'reviewed' => '<span class="badge bg-info">✅ Reviewed</span>',
      'accepted' => '<span class="badge bg-success">✓ Accepted</span>',
      'rejected' => '<span class="badge bg-danger">✗ Rejected</span>',
      'withdrawn' => '<span class="badge bg-secondary">↩ Withdrawn</span>',
    ];

    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
  }

  /**
   * Get review statistics for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array with review statistics.
   */
  public function getReviewStats($submission_id) {
    $reviews = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll();

    $total = count($reviews);
    $completed = 0;
    $total_rating = 0;
    $accept_count = 0;
    $reject_count = 0;

    foreach ($reviews as $review) {
      if ($review->status == 'completed') {
        $completed++;
        $total_rating += $review->overall_rating ?? 0;
        $recommendation = strtolower($review->recommendation ?? '');
        if ($recommendation == 'accept') {
          $accept_count++;
        }
        elseif ($recommendation == 'reject') {
          $reject_count++;
        }
      }
    }

    $avg_rating = $completed > 0 ? $total_rating / $completed : NULL;

    return [
      'total_reviews' => $total,
      'completed_reviews' => $completed,
      'average_rating' => $avg_rating,
      'accept_recommendations' => $accept_count,
      'reject_recommendations' => $reject_count,
    ];
  }

  /**
   * Backward compatibility: These methods are kept as stubs to prevent errors
   * but they no longer perform version/revision operations.
   */

  /**
   * @deprecated No longer creates separate version records.
   */
  public function createSubmission($webform_submission_id, $conference_id, $author_uid, array $data) {
    // No longer creates records in removed tables
    $this->logStatusChange($webform_submission_id, NULL, 'pending', 'Initial submission');
    return $webform_submission_id;
  }

  /**
   * @deprecated No longer tracks versions.
   */
  public function createRevision($original_abstract_id, $new_webform_submission_id, array $data) {
    // Revisions are no longer supported
    throw new \Exception('Revisions are no longer supported. Admin can directly edit submissions if needed.');
  }

  /**
   * @deprecated No longer uses separate submission records.
   */
  public function getSubmission($abstract_id) {
    // Return NULL as this table no longer exists
    return NULL;
  }

  /**
   * @deprecated No longer uses separate submission records.
   */
  public function getLatestByWebformSubmission($webform_submission_id) {
    // Return NULL as this table no longer exists
    return NULL;
  }

  /**
   * @deprecated No longer tracks versions.
   */
  public function getAllVersions($webform_submission_id) {
    // Return empty array as versions are no longer tracked
    return [];
  }

  /**
   * @deprecated Status history table removed.
   */
  public function getStatusHistory($abstract_id) {
    // Return empty array as this table no longer exists
    return [];
  }

  /**
   * @deprecated Admin decisions table removed.
   */
  public function getDecision($decision_id) {
    // Return NULL as this table no longer exists
    return NULL;
  }

  /**
   * @deprecated Admin decisions table removed.
   */
  public function getDecisionByAbstract($abstract_id) {
    // Return NULL as this table no longer exists
    return NULL;
  }

  /**
   * @deprecated Submissions table removed.
   */
  public function getSubmissionsByConference($conference_id, $status = NULL) {
    // Return empty array as this table no longer exists
    return [];
  }

  /**
   * @deprecated Submissions table removed.
   */
  public function getLatestByAuthorAndConference($author_uid, $conference_id) {
    // Return NULL as this table no longer exists
    return NULL;
  }

  /**
   * @deprecated Revision functionality removed.
   */
  public function canAuthorEdit($abstract_id, $uid) {
    // Authors cannot request revisions anymore
    // Admin can directly edit if needed
    return FALSE;
  }

  /**
   * @deprecated Status changes handled directly on webform submissions.
   */
  public function changeStatus($abstract_id, $new_status, $reason = NULL) {
    // Status is now managed directly through webform submission data
    $this->logStatusChange($abstract_id, NULL, $new_status, $reason);
    return TRUE;
  }

  /**
   * @deprecated Admin decisions table removed.
   */
  public function recordAdminDecision($abstract_id, $decision, array $decision_data = []) {
    // Decisions are now made directly on webform submissions
    // No separate decision records
    throw new \Exception('Use direct webform submission updates for decisions.');
  }

}
