<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service for managing application status and lifecycle.
 */
class LifecycleManagementService {

  use StringTranslationTrait;

  /**
   * Application status constants.
   */
  const STATUS_SUBMITTED = 'submitted';
  const STATUS_ACCEPTED = 'accepted';
  const STATUS_REJECTED = 'rejected';

  /**
   * Lifecycle status constants.
   * 8 statuses: waiting, offer_sent, offer_accept, offer_reject, joined, completed, not_joined, discontinued
   */
  const LIFECYCLE_WAITING = 'waiting';
  const LIFECYCLE_OFFER_SENT = 'offer_sent';
  const LIFECYCLE_OFFER_ACCEPTED = 'offer_accept';  // Student accepts via email link
  const LIFECYCLE_OFFER_REJECTED = 'offer_reject';  // Student rejects via email link
  const LIFECYCLE_JOINED = 'joined';
  const LIFECYCLE_COMPLETED = 'completed';
  const LIFECYCLE_NOT_JOINED = 'not_joined';  // Admin marks (no response, cancelled, etc.)
  const LIFECYCLE_DISCONTINUED = 'discontinued';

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
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs a LifecycleManagementService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(Connection $database, AccountInterface $current_user, RequestStack $request_stack) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->requestStack = $request_stack;
  }

  /**
   * Get all application statuses.
   *
   * @return array
   *   Array of status => label.
   */
  public function getApplicationStatuses() {
    return [
      self::STATUS_SUBMITTED => $this->t('Submitted'),
      self::STATUS_ACCEPTED => $this->t('Accepted'),
      self::STATUS_REJECTED => $this->t('Rejected'),
    ];
  }

  /**
   * Get all lifecycle statuses.
   *
   * @return array
   *   Array of status => label.
   */
  public function getLifecycleStatuses() {
    return [
      self::LIFECYCLE_WAITING => $this->t('Waiting'),
      self::LIFECYCLE_OFFER_SENT => $this->t('Offer Sent'),
      self::LIFECYCLE_OFFER_ACCEPTED => $this->t('Offer Accepted'),
      self::LIFECYCLE_OFFER_REJECTED => $this->t('Offer Rejected'),
      self::LIFECYCLE_JOINED => $this->t('Joined'),
      self::LIFECYCLE_COMPLETED => $this->t('Completed'),
      self::LIFECYCLE_NOT_JOINED => $this->t('Not Joined'),
      self::LIFECYCLE_DISCONTINUED => $this->t('Discontinued'),
    ];
  }

  /**
   * Get lifecycle statuses available after approval.
   *
   * @return array
   *   Array of status => label.
   */
  public function getPostApprovalLifecycleStatuses() {
    return [
      self::LIFECYCLE_OFFER_SENT => $this->t('Offer Sent'),
      self::LIFECYCLE_OFFER_ACCEPTED => $this->t('Offer Accepted'),
      self::LIFECYCLE_OFFER_REJECTED => $this->t('Offer Rejected'),
      self::LIFECYCLE_JOINED => $this->t('Joined'),
      self::LIFECYCLE_COMPLETED => $this->t('Completed'),
      self::LIFECYCLE_NOT_JOINED => $this->t('Not Joined'),
      self::LIFECYCLE_DISCONTINUED => $this->t('Discontinued'),
    ];
  }

  /**
   * Get valid next statuses based on current status.
   *
   * @param string $current_status
   *   The current lifecycle status.
   *
   * @return array
   *   Array of valid next statuses.
   */
  public function getValidNextLifecycleStatuses($current_status) {
    // 8 statuses: waiting, offer_sent, offer_accept, offer_reject, joined, completed, not_joined, discontinued
    // offer_accept/offer_reject = by student via email link
    // not_joined = admin marks when student doesn't join
    $transitions = [
      self::LIFECYCLE_WAITING => [self::LIFECYCLE_OFFER_SENT],
      self::LIFECYCLE_OFFER_SENT => [self::LIFECYCLE_OFFER_ACCEPTED, self::LIFECYCLE_OFFER_REJECTED, self::LIFECYCLE_NOT_JOINED],
      self::LIFECYCLE_OFFER_ACCEPTED => [self::LIFECYCLE_JOINED, self::LIFECYCLE_NOT_JOINED],
      self::LIFECYCLE_OFFER_REJECTED => [], // End state - student rejected
      self::LIFECYCLE_JOINED => [self::LIFECYCLE_COMPLETED, self::LIFECYCLE_DISCONTINUED],
      self::LIFECYCLE_COMPLETED => [], // End state - successfully completed
      self::LIFECYCLE_NOT_JOINED => [], // End state - didn't join
      self::LIFECYCLE_DISCONTINUED => [], // End state - left after joining
    ];

    return $transitions[$current_status] ?? [];
  }

  /**
   * Update application status.
   *
   * @param int $application_id
   *   The application ID.
   * @param string $new_status
   *   The new status.
   * @param string|null $comments
   *   Optional comments.
   * @param bool $can_reapply
   *   Whether candidate can reapply (for rejected).
   *
   * @return bool
   *   TRUE if successful.
   */
  public function updateApplicationStatus($application_id, $new_status, $comments = NULL, $can_reapply = FALSE) {
    // Get current application
    $application = $this->getApplication($application_id);
    if (!$application) {
      return FALSE;
    }

    $old_status = $application['application_status'];

    // Update the status
    $fields = [
      'application_status' => $new_status,
    ];

    if ($new_status === self::STATUS_REJECTED) {
      $fields['can_reapply'] = $can_reapply ? 1 : 0;
    }

    // If accepted, set lifecycle to waiting (ready for next step)
    if ($new_status === self::STATUS_ACCEPTED) {
      $fields['lifecycle_status'] = self::LIFECYCLE_WAITING;
    }

    $this->database->update('avt_post_candidate_applications')
      ->fields($fields)
      ->condition('id', $application_id)
      ->execute();

    // Log the change
    $this->logStatusChange($application_id, $application['submission_id'], 'application_status', $old_status, $new_status, $comments);

    return TRUE;
  }

  /**
   * Update lifecycle status.
   *
   * @param int $application_id
   *   The application ID.
   * @param string $new_status
   *   The new lifecycle status.
   * @param string|null $comments
   *   Optional comments.
   * @param array $extra_data
   *   Extra data like joining_date, completion_date, discontinuation_reason.
   *
   * @return bool
   *   TRUE if successful.
   */
  public function updateLifecycleStatus($application_id, $new_status, $comments = NULL, array $extra_data = []) {
    // Get current application
    $application = $this->getApplication($application_id);
    if (!$application) {
      return FALSE;
    }

    $old_status = $application['lifecycle_status'] ?? self::LIFECYCLE_WAITING;

    // Build update fields
    $fields = [
      'lifecycle_status' => $new_status,
    ];

    // Handle specific status transitions
    $now = \Drupal::time()->getRequestTime();

    switch ($new_status) {
      case self::LIFECYCLE_OFFER_SENT:
        $fields['offer_letter_sent'] = 1;
        break;

      case self::LIFECYCLE_JOINED:
        $fields['joining_date'] = $extra_data['joining_date'] ?? $now;
        break;

      case self::LIFECYCLE_COMPLETED:
        $fields['completion_date'] = $extra_data['completion_date'] ?? $now;
        break;

      case self::LIFECYCLE_DISCONTINUED:
        $fields['discontinuation_date'] = $extra_data['discontinuation_date'] ?? $now;
        if (!empty($extra_data['discontinuation_reason'])) {
          $fields['discontinuation_reason'] = $extra_data['discontinuation_reason'];
        }
        break;
    }

    // Add admin notes if provided
    if (!empty($extra_data['admin_notes'])) {
      $fields['admin_notes'] = $extra_data['admin_notes'];
    }

    $this->database->update('avt_post_candidate_applications')
      ->fields($fields)
      ->condition('id', $application_id)
      ->execute();

    // Log the change
    $this->logStatusChange($application_id, $application['submission_id'], 'lifecycle_status', $old_status, $new_status, $comments);

    // Update webform submission data if needed
    $this->updateWebformSubmissionStatus($application['submission_id'], $new_status);

    return TRUE;
  }

  /**
   * Log status change to history table.
   *
   * @param int $application_id
   *   The application ID.
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $status_type
   *   Type: application_status or lifecycle_status.
   * @param string|null $old_status
   *   Previous status.
   * @param string $new_status
   *   New status.
   * @param string|null $comments
   *   Optional comments.
   */
  protected function logStatusChange($application_id, $submission_id, $status_type, $old_status, $new_status, $comments = NULL) {
    $request = $this->requestStack->getCurrentRequest();

    $this->database->insert('avt_opportunity_status_history')
      ->fields([
        'application_id' => $application_id,
        'submission_id' => $submission_id,
        'status_type' => $status_type,
        'old_status' => $old_status,
        'new_status' => $new_status,
        'changed_by_uid' => $this->currentUser->id(),
        'changed_by_name' => $this->currentUser->getDisplayName(),
        'comments' => $comments,
        'ip_address' => $request ? $request->getClientIp() : NULL,
        'created_at' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();
  }

  /**
   * Update webform submission with lifecycle status.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $lifecycle_status
   *   The new lifecycle status.
   */
  protected function updateWebformSubmissionStatus($submission_id, $lifecycle_status) {
    $submission = WebformSubmission::load($submission_id);
    if ($submission) {
      $data = $submission->getData();
      $data['opportunity_lifecycle_status'] = $lifecycle_status;
      $submission->setData($data);
      $submission->save();
    }
  }

  /**
   * Get application by ID.
   *
   * @param int $application_id
   *   The application ID.
   *
   * @return array|null
   *   Application data or NULL.
   */
  public function getApplication($application_id) {
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('id', $application_id);

    $row = $query->execute()->fetchAssoc();

    return $row ?: NULL;
  }

  /**
   * Get application by submission ID.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array|null
   *   Application data or NULL.
   */
  public function getApplicationBySubmission($submission_id) {
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('submission_id', $submission_id);

    $row = $query->execute()->fetchAssoc();

    return $row ?: NULL;
  }

  /**
   * Get status history for an application.
   *
   * @param int $application_id
   *   The application ID.
   *
   * @return array
   *   Array of history records.
   */
  public function getStatusHistory($application_id) {
    $query = $this->database->select('avt_opportunity_status_history', 'h')
      ->fields('h')
      ->condition('application_id', $application_id)
      ->orderBy('created_at', 'DESC');

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get applications by status.
   *
   * @param string $status
   *   The application status.
   * @param int|null $post_config_id
   *   Optional post config ID filter.
   *
   * @return array
   *   Array of applications.
   */
  public function getApplicationsByStatus($status, $post_config_id = NULL) {
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('application_status', $status)
      ->orderBy('applied_at', 'DESC');

    if ($post_config_id) {
      $query->condition('post_config_id', $post_config_id);
    }

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get applications by lifecycle status.
   *
   * @param string $lifecycle_status
   *   The lifecycle status.
   * @param int|null $post_config_id
   *   Optional post config ID filter.
   *
   * @return array
   *   Array of applications.
   */
  public function getApplicationsByLifecycleStatus($lifecycle_status, $post_config_id = NULL) {
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('lifecycle_status', $lifecycle_status)
      ->orderBy('applied_at', 'DESC');

    if ($post_config_id) {
      $query->condition('post_config_id', $post_config_id);
    }

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get application statistics by post.
   *
   * @param int $post_config_id
   *   The post config ID.
   *
   * @return array
   *   Statistics array.
   */
  public function getApplicationStatistics($post_config_id) {
    $stats = [
      'total' => 0,
      'by_application_status' => [],
      'by_lifecycle_status' => [],
    ];

    // Count by application status
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a', ['application_status'])
      ->condition('post_config_id', $post_config_id);
    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('application_status');

    $results = $query->execute()->fetchAll();
    foreach ($results as $row) {
      $stats['by_application_status'][$row->application_status] = (int) $row->count;
      $stats['total'] += (int) $row->count;
    }

    // Count by lifecycle status (only for accepted)
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a', ['lifecycle_status'])
      ->condition('post_config_id', $post_config_id)
      ->condition('application_status', self::STATUS_ACCEPTED);
    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('lifecycle_status');

    $results = $query->execute()->fetchAll();
    foreach ($results as $row) {
      $stats['by_lifecycle_status'][$row->lifecycle_status] = (int) $row->count;
    }

    return $stats;
  }

  /**
   * Bulk update application status.
   *
   * @param array $application_ids
   *   Array of application IDs.
   * @param string $new_status
   *   The new status.
   * @param string|null $comments
   *   Optional comments.
   *
   * @return int
   *   Number of updated applications.
   */
  public function bulkUpdateApplicationStatus(array $application_ids, $new_status, $comments = NULL) {
    $updated = 0;
    foreach ($application_ids as $app_id) {
      if ($this->updateApplicationStatus($app_id, $new_status, $comments)) {
        $updated++;
      }
    }
    return $updated;
  }

  /**
   * Bulk update lifecycle status.
   *
   * @param array $application_ids
   *   Array of application IDs.
   * @param string $new_status
   *   The new lifecycle status.
   * @param string|null $comments
   *   Optional comments.
   *
   * @return int
   *   Number of updated applications.
   */
  public function bulkUpdateLifecycleStatus(array $application_ids, $new_status, $comments = NULL) {
    $updated = 0;
    foreach ($application_ids as $app_id) {
      if ($this->updateLifecycleStatus($app_id, $new_status, $comments)) {
        $updated++;
      }
    }
    return $updated;
  }

  /**
   * Check if lifecycle status can be updated.
   *
   * @param int $application_id
   *   The application ID.
   * @param string $new_status
   *   The desired new status.
   *
   * @return bool
   *   TRUE if transition is valid.
   */
  public function canUpdateLifecycleStatus($application_id, $new_status) {
    $application = $this->getApplication($application_id);
    if (!$application) {
      return FALSE;
    }

    // Must be accepted to have lifecycle status
    if ($application['application_status'] !== self::STATUS_ACCEPTED) {
      return FALSE;
    }

    $current_status = $application['lifecycle_status'] ?? self::LIFECYCLE_WAITING;
    $valid_next = $this->getValidNextLifecycleStatuses($current_status);

    return in_array($new_status, $valid_next);
  }

  /**
   * Get status badge HTML.
   *
   * @param string $status
   *   The status value.
   * @param string $type
   *   Type: 'application' or 'lifecycle'.
   *
   * @return string
   *   HTML badge markup.
   */
  public function getStatusBadge($status, $type = 'application') {
    $colors = [
      // Application statuses
      'submitted' => '#6c757d',
      'under_review' => '#17a2b8',
      'approved' => '#28a745',
      'rejected' => '#dc3545',
      'selected' => '#007bff',
      // Lifecycle statuses
      'waiting' => '#ffc107',
      'offer_sent' => '#17a2b8',
      'offer_accepted' => '#28a745',
      'offer_rejected' => '#dc3545',
      'joined' => '#007bff',
      'in_progress' => '#ffc107',
      'completed' => '#28a745',
      'discontinued' => '#dc3545',
    ];

    $labels = $type === 'application' ? $this->getApplicationStatuses() : $this->getLifecycleStatuses();
    $label = $labels[$status] ?? $status;
    $color = $colors[$status] ?? '#6c757d';

    return sprintf(
      '<span style="display:inline-block;padding:4px 8px;border-radius:4px;font-size:12px;font-weight:500;color:#fff;background:%s;">%s</span>',
      $color,
      htmlspecialchars($label)
    );
  }

}
