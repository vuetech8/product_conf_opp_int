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
 * Service for managing abstract submission status and versions.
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
   * Create initial abstract submission record.
   *
   * @param int $webform_submission_id
   *   The webform submission ID.
   * @param int $conference_id
   *   The conference node ID.
   * @param int $author_uid
   *   The author user ID.
   * @param array $data
   *   Abstract data containing title, text, keywords, authors.
   *
   * @return int
   *   The created submission ID.
   */
  public function createSubmission($webform_submission_id, $conference_id, $author_uid, array $data) {
    $submission_id = $this->database->insert('avt_conference_abstract_submissions')
      ->fields([
        'webform_submission_id' => $webform_submission_id,
        'conference_id' => $conference_id,
        'author_uid' => $author_uid,
        'version_number' => 1,
        'is_latest_version' => 1,
        'status' => 'pending',
        'abstract_title' => $data['abstract_title'] ?? $data['title'] ?? '',
        'abstract_text' => $data['abstract_text'] ?? $data['abstract'] ?? '',
        'keywords' => is_array($data['keywords'] ?? NULL) ? implode(', ', $data['keywords']) : ($data['keywords'] ?? ''),
        'authors' => $data['authors'] ?? '',
        'submitted_at' => time(),
        'updated_at' => time(),
      ])
      ->execute();

    // Log status history
    $this->logStatusChange($submission_id, $webform_submission_id, NULL, 'pending', 'Initial submission');

    return $submission_id;
  }

  /**
   * Change status of abstract.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   * @param string $new_status
   *   The new status.
   * @param string $reason
   *   Optional reason for status change.
   *
   * @return bool
   *   TRUE if successful.
   *
   * @throws \Exception
   */
  public function changeStatus($abstract_id, $new_status, $reason = NULL) {
    // Get current status
    $current = $this->getSubmission($abstract_id);
    if (!$current) {
      throw new \Exception('Abstract submission not found');
    }

    // Update status
    $this->database->update('avt_conference_abstract_submissions')
      ->fields([
        'previous_status' => $current->status,
        'status' => $new_status,
        'status_changed_at' => time(),
        'status_changed_by' => $this->currentUser->id(),
        'updated_at' => time(),
      ])
      ->condition('id', $abstract_id)
      ->execute();

    // Log change
    $this->logStatusChange(
      $abstract_id,
      $current->webform_submission_id,
      $current->status,
      $new_status,
      $reason
    );

    return TRUE;
  }

  /**
   * Create new version (revision).
   *
   * @param int $original_abstract_id
   *   The original abstract ID.
   * @param int $new_webform_submission_id
   *   The new webform submission ID.
   * @param array $data
   *   Updated abstract data.
   *
   * @return int
   *   The new version ID.
   *
   * @throws \Exception
   */
  public function createRevision($original_abstract_id, $new_webform_submission_id, array $data) {
    // Get original
    $original = $this->getSubmission($original_abstract_id);
    if (!$original) {
      throw new \Exception('Original abstract not found');
    }

    // Mark all previous versions as not latest
    $this->database->update('avt_conference_abstract_submissions')
      ->fields(['is_latest_version' => 0])
      ->condition('webform_submission_id', $original->webform_submission_id)
      ->execute();

    // Also mark all versions in the chain
    $all_versions = $this->getAllVersions($original->webform_submission_id);
    foreach ($all_versions as $version) {
      $this->database->update('avt_conference_abstract_submissions')
        ->fields(['is_latest_version' => 0])
        ->condition('id', $version->id)
        ->execute();
    }

    // Create new version
    $new_version_number = $original->version_number + 1;

    $new_id = $this->database->insert('avt_conference_abstract_submissions')
      ->fields([
        'webform_submission_id' => $new_webform_submission_id,
        'conference_id' => $original->conference_id,
        'author_uid' => $original->author_uid,
        'version_number' => $new_version_number,
        'is_latest_version' => 1,
        'parent_version_id' => $original_abstract_id,
        'status' => 'pending',
        'abstract_title' => $data['abstract_title'] ?? $data['title'] ?? '',
        'abstract_text' => $data['abstract_text'] ?? $data['abstract'] ?? '',
        'keywords' => is_array($data['keywords'] ?? NULL) ? implode(', ', $data['keywords']) : ($data['keywords'] ?? ''),
        'authors' => $data['authors'] ?? '',
        'submitted_at' => time(),
        'updated_at' => time(),
      ])
      ->execute();

    // Log status
    $this->logStatusChange(
      $new_id,
      $new_webform_submission_id,
      NULL,
      'pending',
      "Revision v{$new_version_number} submitted"
    );

    return $new_id;
  }

  /**
   * Update review progress for an abstract.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   */
  public function updateReviewProgress($abstract_id) {
    $reviews = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('abstract_version_id', $abstract_id)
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

    $avg_rating = $completed > 0 ? $total_rating / $completed : NULL;

    $this->database->update('avt_conference_abstract_submissions')
      ->fields([
        'reviews_completed' => $completed,
        'average_rating' => $avg_rating,
        'updated_at' => time(),
      ])
      ->condition('id', $abstract_id)
      ->execute();

    // If all reviews complete, change status to reviewed
    if ($completed > 0 && $completed == $total) {
      $this->changeStatus($abstract_id, 'reviewed', 'All reviews completed');
    }
    elseif ($completed > 0) {
      // Update to under_review if at least one review started
      $current = $this->getSubmission($abstract_id);
      if ($current && $current->status == 'pending') {
        $this->changeStatus($abstract_id, 'under_review', 'Reviews in progress');
      }
    }
  }

  /**
   * Record admin decision.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   * @param string $decision
   *   The decision (accept, reject, minor_revision, major_revision).
   * @param array $decision_data
   *   Additional decision data.
   *
   * @return int
   *   The decision record ID.
   */
  public function recordAdminDecision($abstract_id, $decision, array $decision_data = []) {
    $submission = $this->getSubmission($abstract_id);
    if (!$submission) {
      throw new \Exception('Abstract submission not found');
    }

    // Get review statistics
    $reviews = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('abstract_version_id', $abstract_id)
      ->condition('status', 'completed')
      ->execute()
      ->fetchAll();

    $total_reviews = count($reviews);
    $total_rating = 0;
    $accept_count = 0;
    $reject_count = 0;
    $revision_count = 0;

    foreach ($reviews as $review) {
      $total_rating += $review->overall_rating ?? 0;
      $recommendation = strtolower($review->recommendation ?? '');
      if ($recommendation == 'accept') {
        $accept_count++;
      }
      elseif ($recommendation == 'reject') {
        $reject_count++;
      }
      elseif (strpos($recommendation, 'revision') !== FALSE) {
        $revision_count++;
      }
    }

    $avg_rating = $total_reviews > 0 ? $total_rating / $total_reviews : NULL;

    // Insert decision record
    $decision_id = $this->database->insert('avt_conference_admin_decisions')
      ->fields([
        'abstract_version_id' => $abstract_id,
        'submission_id' => $submission->webform_submission_id,
        'conference_id' => $submission->conference_id,
        'decision' => $decision,
        'decision_comments' => $decision_data['comments'] ?? '',
        'revision_instructions' => $decision_data['revision_instructions'] ?? '',
        'revision_deadline' => !empty($decision_data['revision_deadline']) ? strtotime($decision_data['revision_deadline']) : NULL,
        'total_reviews' => $total_reviews,
        'average_rating' => $avg_rating,
        'accept_recommendations' => $accept_count,
        'reject_recommendations' => $reject_count,
        'revision_recommendations' => $revision_count,
        'decided_by_uid' => $this->currentUser->id(),
        'decided_at' => time(),
        'notify_author' => $decision_data['notify_author'] ?? 1,
      ])
      ->execute();

    // Update submission with decision
    $status_map = [
      'accept' => 'accepted',
      'reject' => 'rejected',
      'minor_revision' => 'revision_required',
      'major_revision' => 'major_revision_required',
    ];

    $new_status = $status_map[$decision] ?? 'reviewed';

    $this->database->update('avt_conference_abstract_submissions')
      ->fields([
        'admin_decision' => $decision,
        'admin_decision_uid' => $this->currentUser->id(),
        'admin_decision_at' => time(),
        'admin_comments' => $decision_data['comments'] ?? '',
        'revision_instructions' => $decision_data['revision_instructions'] ?? '',
        'status' => $new_status,
        'previous_status' => $submission->status,
        'status_changed_at' => time(),
        'status_changed_by' => $this->currentUser->id(),
        'updated_at' => time(),
      ])
      ->condition('id', $abstract_id)
      ->execute();

    // Log status change
    $this->logStatusChange(
      $abstract_id,
      $submission->webform_submission_id,
      $submission->status,
      $new_status,
      "Admin decision: {$decision}"
    );

    // Send notification if requested
    if (!empty($decision_data['notify_author'])) {
      $this->sendDecisionNotification($abstract_id, $decision_id);
    }

    return $decision_id;
  }

  /**
   * Send decision notification to author.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   * @param int $decision_id
   *   The decision record ID.
   */
  protected function sendDecisionNotification($abstract_id, $decision_id) {
    $submission = $this->getSubmission($abstract_id);
    $decision = $this->getDecision($decision_id);

    if (!$submission || !$decision) {
      return;
    }

    // Load author
    $author = $this->entityTypeManager->getStorage('user')->load($submission->author_uid);
    if (!$author) {
      return;
    }

    // Load conference
    $conference = $this->entityTypeManager->getStorage('node')->load($submission->conference_id);
    if (!$conference) {
      return;
    }

    // Determine template type based on decision
    $template_map = [
      'accept' => 'decision_accept',
      'reject' => 'decision_reject',
      'minor_revision' => 'decision_revision',
      'major_revision' => 'decision_revision',
    ];

    $template_type = $template_map[$decision->decision] ?? 'decision_reject';

    // Prepare tokens for email template
    $tokens = [
      'author_name' => $author->getDisplayName(),
      'conference_name' => $conference->getTitle(),
      'abstract_title' => $submission->abstract_title,
      'decision' => ucfirst(str_replace('_', ' ', $decision->decision)),
      'decision_comments' => $decision->decision_comments ?? '',
      'revision_instructions' => $decision->revision_instructions ?? '',
      'version_number' => $submission->version_number,
      'abstract_id' => $abstract_id,
      'total_reviews' => $decision->total_reviews ?? 0,
      'average_rating' => $decision->average_rating ? number_format($decision->average_rating, 1) : 'N/A',
    ];

    // Send email using template system
    $result = $this->emailTemplateHelper->sendTemplatedEmail(
      $template_type,
      $author->getEmail(),
      $tokens,
      $author->getDisplayName()
    );

    if ($result) {
      // Update notification sent timestamp
      $this->database->update('avt_conference_admin_decisions')
        ->fields(['notification_sent_at' => time()])
        ->condition('id', $decision_id)
        ->execute();
    }
  }

  /**
   * Log status change to history.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $old_status
   *   The old status.
   * @param string $new_status
   *   The new status.
   * @param string $reason
   *   The reason for change.
   */
  protected function logStatusChange($abstract_id, $submission_id, $old_status, $new_status, $reason) {
    $this->database->insert('avt_conference_abstract_status_history')
      ->fields([
        'abstract_version_id' => $abstract_id,
        'submission_id' => $submission_id,
        'old_status' => $old_status,
        'new_status' => $new_status,
        'changed_by_uid' => $this->currentUser->id(),
        'changed_by_role' => $this->getUserRole(),
        'change_reason' => $reason,
        'changed_at' => time(),
      ])
      ->execute();
  }

  /**
   * Get submission by ID.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   *
   * @return object|null
   *   The submission object or NULL.
   */
  public function getSubmission($abstract_id) {
    return $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('id', $abstract_id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get latest version by webform submission ID.
   *
   * @param int $webform_submission_id
   *   The webform submission ID.
   *
   * @return object|null
   *   The submission object or NULL.
   */
  public function getLatestByWebformSubmission($webform_submission_id) {
    return $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('webform_submission_id', $webform_submission_id)
      ->condition('is_latest_version', 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get all versions of an abstract.
   *
   * @param int $webform_submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array of submission objects ordered by version.
   */
  public function getAllVersions($webform_submission_id) {
    // Get the first version
    $first = $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('webform_submission_id', $webform_submission_id)
      ->execute()
      ->fetchObject();

    if (!$first) {
      return [];
    }

    // Get all versions in the chain
    $versions = [$first];
    $current_id = $first->id;

    while (TRUE) {
      $next = $this->database->select('avt_conference_abstract_submissions', 'a')
        ->fields('a')
        ->condition('parent_version_id', $current_id)
        ->execute()
        ->fetchObject();

      if (!$next) {
        break;
      }

      $versions[] = $next;
      $current_id = $next->id;
    }

    return $versions;
  }

  /**
   * Get status history.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   *
   * @return array
   *   Array of status history records.
   */
  public function getStatusHistory($abstract_id) {
    return $this->database->select('avt_conference_abstract_status_history', 'h')
      ->fields('h')
      ->condition('abstract_version_id', $abstract_id)
      ->orderBy('changed_at', 'DESC')
      ->execute()
      ->fetchAll();
  }

  /**
   * Get decision record.
   *
   * @param int $decision_id
   *   The decision ID.
   *
   * @return object|null
   *   The decision object or NULL.
   */
  public function getDecision($decision_id) {
    return $this->database->select('avt_conference_admin_decisions', 'd')
      ->fields('d')
      ->condition('id', $decision_id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get decision by abstract ID.
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   *
   * @return object|null
   *   The decision object or NULL.
   */
  public function getDecisionByAbstract($abstract_id) {
    return $this->database->select('avt_conference_admin_decisions', 'd')
      ->fields('d')
      ->condition('abstract_version_id', $abstract_id)
      ->orderBy('decided_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get submissions by conference and status.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param string $status
   *   Optional status filter.
   *
   * @return array
   *   Array of submission objects.
   */
  public function getSubmissionsByConference($conference_id, $status = NULL) {
    $query = $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('conference_id', $conference_id)
      ->condition('is_latest_version', 1);

    if ($status) {
      $query->condition('status', $status);
    }

    return $query->execute()->fetchAll();
  }

  /**
   * Get latest submission by author and conference.
   *
   * @param int $author_uid
   *   The author user ID.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return object|null
   *   The latest submission record or NULL if not found.
   */
  public function getLatestByAuthorAndConference($author_uid, $conference_id) {
    return $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('author_uid', $author_uid)
      ->condition('conference_id', $conference_id)
      ->condition('is_latest_version', 1)
      ->orderBy('version_number', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Check if user can edit (revision required).
   *
   * @param int $abstract_id
   *   The abstract submission ID.
   * @param int $uid
   *   The user ID.
   *
   * @return bool
   *   TRUE if user can edit.
   */
  public function canAuthorEdit($abstract_id, $uid) {
    $submission = $this->getSubmission($abstract_id);

    if (!$submission || $submission->author_uid != $uid) {
      return FALSE;
    }

    return in_array($submission->status, [
      'revision_required',
      'major_revision_required',
    ]);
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
      'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
      'under_review' => '<span class="badge bg-primary">Under Review</span>',
      'reviewed' => '<span class="badge bg-info">Reviewed</span>',
      'accepted' => '<span class="badge bg-success">Accepted</span>',
      'rejected' => '<span class="badge bg-danger">Rejected</span>',
      'revision_required' => '<span class="badge bg-warning">Revision Required</span>',
      'major_revision_required' => '<span class="badge bg-warning">Major Revision Required</span>',
      'withdrawn' => '<span class="badge bg-secondary">Withdrawn</span>',
    ];

    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
  }

}
