<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\avt_conference\Helper\AbstractReviewHelper;

/**
 * Service for managing abstract review assignments and operations.
 */
class AbstractReviewService {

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
   * The mail manager.
  /**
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
   * Constructs an AbstractReviewService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\avt_conference\Helper\EmailTemplateHelper $email_template_helper
   *   The email template helper.
   */
  public function __construct(Connection $database, AccountProxyInterface $current_user, MailManagerInterface $mail_manager, $email_template_helper) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
    $this->emailTemplateHelper = $email_template_helper;
  }

  /**
   * Assign a reviewer to an abstract submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $conference_id
   *   The conference node ID.
   * @param array $reviewer_data
   *   Array with reviewer information:
   *   - reviewer_type: 'user_based' or 'link_based'
   *   - reviewer_uid: User ID (for user_based)
   *   - reviewer_name: Reviewer name
   *   - reviewer_email: Reviewer email
   *   - reviewer_affiliation: Institution (optional)
   *   - review_deadline: Unix timestamp (optional)
   *   - send_invitation: Boolean (default TRUE)
   *   - personal_message: Custom message (optional)
   * @param int $assigned_by_uid
   *   User ID of admin assigning the review.
   *
   * @return int|false
   *   The review ID if successful, FALSE on failure.
   */
  public function assignReviewer($submission_id, $conference_id, array $reviewer_data, $assigned_by_uid = NULL) {
    // Use current user if not specified
    if (!$assigned_by_uid) {
      $assigned_by_uid = $this->currentUser->id();
    }

    // Validate that the submission exists
    if (!AbstractReviewHelper::submissionExists($submission_id)) {
      \Drupal::messenger()->addError($this->t('Cannot assign reviewer: Abstract submission #@id does not exist.', [
        '@id' => $submission_id,
      ]));
      return FALSE;
    }

    // Check if reviewer already assigned
    if (AbstractReviewHelper::isReviewerAssigned($submission_id, $reviewer_data['reviewer_email'])) {
      \Drupal::messenger()->addWarning($this->t('Reviewer @email is already assigned to this abstract.', [
        '@email' => $reviewer_data['reviewer_email'],
      ]));
      return FALSE;
    }

    $current_time = time();
    $fields = [
      'submission_id' => $submission_id,
      'conference_id' => $conference_id,
      'reviewer_type' => $reviewer_data['reviewer_type'],
      'reviewer_name' => $reviewer_data['reviewer_name'],
      'reviewer_email' => $reviewer_data['reviewer_email'],
      'reviewer_affiliation' => $reviewer_data['reviewer_affiliation'] ?? NULL,
      'assigned_by_uid' => $assigned_by_uid,
      'assigned_at' => $current_time,
      'review_deadline' => $reviewer_data['review_deadline'] ?? NULL,
      'status' => 'pending',
      'created_at' => $current_time,
    ];

    // Add reviewer UID for user-based reviews
    if ($reviewer_data['reviewer_type'] === 'user_based' && !empty($reviewer_data['reviewer_uid'])) {
      $fields['reviewer_uid'] = $reviewer_data['reviewer_uid'];
    }

    // Generate token for link-based reviews
    if ($reviewer_data['reviewer_type'] === 'link_based') {
      $fields['review_token'] = AbstractReviewHelper::generateReviewToken();
      
      // Set token expiry (30 days default)
      $expiry_days = $reviewer_data['token_expiry_days'] ?? 30;
      $fields['token_expires_at'] = $current_time + ($expiry_days * 86400);
    }

    try {
      $review_id = $this->database->insert('avt_conference_abstract_reviews')
        ->fields($fields)
        ->execute();

      // Send invitation email if requested
      if (!empty($reviewer_data['send_invitation']) || $reviewer_data['send_invitation'] !== FALSE) {
        $this->sendReviewInvitation($review_id, $reviewer_data['personal_message'] ?? '');
      }

      return $review_id;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error assigning reviewer: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Assign multiple reviewers to a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $conference_id
   *   The conference node ID.
   * @param array $reviewers_array
   *   Array of reviewer data arrays.
   *
   * @return array
   *   Array of assigned review IDs.
   */
  public function bulkAssignReviewers($submission_id, $conference_id, array $reviewers_array) {
    $assigned_reviews = [];

    foreach ($reviewers_array as $reviewer_data) {
      $review_id = $this->assignReviewer($submission_id, $conference_id, $reviewer_data);
      if ($review_id) {
        $assigned_reviews[] = $review_id;
      }
    }

    return $assigned_reviews;
  }

  /**
   * Remove a reviewer assignment.
   *
   * @param int $review_id
   *   The review ID to remove.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function removeReviewer($review_id) {
    try {
      $deleted = $this->database->delete('avt_conference_abstract_reviews')
        ->condition('id', $review_id)
        ->execute();

      return $deleted > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error removing reviewer: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Update review status.
   *
   * @param int $review_id
   *   The review ID.
   * @param string $status
   *   New status value.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function updateReviewStatus($review_id, $status) {
    try {
      $updated = $this->database->update('avt_conference_abstract_reviews')
        ->fields([
          'status' => $status,
          'updated_at' => time(),
        ])
        ->condition('id', $review_id)
        ->execute();

      return $updated > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error updating review status: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Submit a review with ratings and comments.
   *
   * @param int $review_id
   *   The review ID.
   * @param array $review_data
   *   Array with review data:
   *   - quality_rating: 1-5
   *   - originality_rating: 1-5
   *   - relevance_rating: 1-5
   *   - clarity_rating: 1-5
   *   - overall_rating: 1-5 (or auto-calculated)
   *   - recommendation: accept/minor_revision/major_revision/reject
   *   - reviewer_comments: Detailed feedback
   *   - confidential_comments: Admin-only comments (optional)
   *   - review_duration: Time spent in seconds (optional)
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function submitReview($review_id, array $review_data) {
    // Auto-calculate overall rating only if at least one criteria rating is provided
    if (empty($review_data['overall_rating'])) {
      $ratings = array_filter([
        $review_data['quality_rating'] ?? NULL,
        $review_data['originality_rating'] ?? NULL,
        $review_data['relevance_rating'] ?? NULL,
        $review_data['clarity_rating'] ?? NULL,
      ], function($val) { return $val !== NULL && $val !== ''; });
      
      if (!empty($ratings)) {
        $review_data['overall_rating'] = round(array_sum($ratings) / count($ratings));
      }
    }

    // Only include ratings that have values (not NULL or empty string)
    $fields = [
      'quality_rating' => !empty($review_data['quality_rating']) ? $review_data['quality_rating'] : NULL,
      'originality_rating' => !empty($review_data['originality_rating']) ? $review_data['originality_rating'] : NULL,
      'relevance_rating' => !empty($review_data['relevance_rating']) ? $review_data['relevance_rating'] : NULL,
      'clarity_rating' => !empty($review_data['clarity_rating']) ? $review_data['clarity_rating'] : NULL,
      'overall_rating' => !empty($review_data['overall_rating']) ? $review_data['overall_rating'] : NULL,
      'recommendation' => $review_data['recommendation'] ?? NULL,
      'reviewer_comments' => $review_data['reviewer_comments'] ?? NULL,
      'confidential_comments' => $review_data['confidential_comments'] ?? NULL,
      'review_duration' => $review_data['review_duration'] ?? NULL,
      'review_ip' => \Drupal::request()->getClientIp(),
      'reviewed_at' => time(),
      'status' => 'completed',
      'updated_at' => time(),
    ];

    try {
      $updated = $this->database->update('avt_conference_abstract_reviews')
        ->fields($fields)
        ->condition('id', $review_id)
        ->execute();

      if ($updated) {
        // Send confirmation emails
        $this->sendReviewCompletedNotification($review_id);
      }

      return $updated > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error submitting review: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Decline a review invitation.
   *
   * @param int $review_id
   *   The review ID.
   * @param string $reason
   *   Reason for declining (optional).
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function declineReview($review_id, $reason = '') {
    try {
      $fields = [
        'status' => 'declined',
        'confidential_comments' => $reason,
        'updated_at' => time(),
      ];

      $updated = $this->database->update('avt_conference_abstract_reviews')
        ->fields($fields)
        ->condition('id', $review_id)
        ->execute();

      // Notify admin
      if ($updated) {
        $this->sendReviewDeclinedNotification($review_id);
      }

      return $updated > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error declining review: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Renew an expired review token.
   *
   * @param int $review_id
   *   The review ID.
   * @param int $new_expiry
   *   New expiry timestamp.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function renewToken($review_id, $new_expiry) {
    try {
      $updated = $this->database->update('avt_conference_abstract_reviews')
        ->fields([
          'token_expires_at' => $new_expiry,
          'status' => 'pending',
          'updated_at' => time(),
        ])
        ->condition('id', $review_id)
        ->execute();

      return $updated > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error renewing token: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Send review invitation email.
   *
   * @param int $review_id
   *   The review ID.
   * @param string $personal_message
   *   Optional personal message from admin.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function sendReviewInvitation($review_id, $personal_message = '') {
    $review = $this->getReviewById($review_id);
    if (!$review) {
      return FALSE;
    }

    // Load submission and conference data
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($review->submission_id);
    
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($review->conference_id);

    if (!$submission || !$conference) {
      return FALSE;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id;

    // Prepare tokens for email template
    $tokens = [
      '[reviewer_name]' => $review->reviewer_name,
      '[conference_name]' => $conference->getTitle(),
      '[abstract_title]' => $abstract_title,
      '[review_link]' => \Drupal::request()->getSchemeAndHttpHost() . '/conference/review/' . $review->id,
      '[deadline]' => date('F j, Y', $review->review_deadline ?? strtotime('+14 days')),
      '[personal_message]' => $personal_message ?: 'We look forward to your review.',
    ];

    // Send email using template helper
    $result = $this->emailTemplateHelper->sendTemplatedEmail(
      'review_invitation',
      $review->reviewer_email,
      $tokens,
      $review->reviewer_name
    );

    return $result;
  }

  /**
   * Send reminder email for pending review.
   *
   * @param int $review_id
   *   The review ID.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function sendReviewReminder($review_id) {
    $review = $this->getReviewById($review_id);
    if (!$review || $review->status !== 'pending') {
      return FALSE;
    }

    // Load submission and conference
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($review->submission_id);
    
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($review->conference_id);

    if (!$submission || !$conference) {
      return FALSE;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id;

    // Calculate days remaining
    $deadline = $review->review_deadline ?? strtotime('+7 days');
    $days_remaining = max(0, floor(($deadline - time()) / 86400));

    // Prepare tokens for reminder email
    $tokens = [
      '[reviewer_name]' => $review->reviewer_name,
      '[conference_name]' => $conference->getTitle(),
      '[abstract_title]' => $abstract_title,
      '[review_link]' => \Drupal::request()->getSchemeAndHttpHost() . '/conference/review/' . $review->id,
      '[deadline]' => date('F j, Y', $deadline),
      '[days_remaining]' => $days_remaining . ' ' . ($days_remaining == 1 ? 'day' : 'days'),
    ];

    // Send reminder email using template helper
    $result = $this->emailTemplateHelper->sendTemplatedEmail(
      'review_reminder',
      $review->reviewer_email,
      $tokens,
      $review->reviewer_name
    );

    if ($result) {
      // Update reminder count
      $this->database->update('avt_conference_abstract_reviews')
        ->fields([
          'reminder_sent_count' => $review->reminder_sent_count + 1,
          'last_reminder_at' => time(),
        ])
        ->condition('id', $review_id)
        ->execute();
      
      return TRUE;
    }

    return FALSE;
  }

  /**
   * Send bulk reminders for pending reviews in a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return int
   *   Number of reminders sent.
   */
  public function sendBulkReminders($conference_id) {
    $query = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['id'])
      ->condition('conference_id', $conference_id)
      ->condition('status', 'pending');

    $review_ids = $query->execute()->fetchCol();
    $sent_count = 0;

    foreach ($review_ids as $review_id) {
      if ($this->sendReviewReminder($review_id)) {
        $sent_count++;
      }
    }

    return $sent_count;
  }

  /**
   * Send notification when review is completed.
   *
   * @param int $review_id
   *   The review ID.
   */
  protected function sendReviewCompletedNotification($review_id) {
    $review = $this->getReviewById($review_id);
    if (!$review) {
      return;
    }

    // Load submission and conference
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($review->submission_id);
    
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($review->conference_id);

    if (!$submission || !$conference) {
      return;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id;

    // Prepare tokens for completion confirmation
    $tokens = [
      '[reviewer_name]' => $review->reviewer_name,
      '[conference_name]' => $conference->getTitle(),
      '[abstract_title]' => $abstract_title,
      '[submission_date]' => date('F j, Y'),
    ];

    // Send confirmation email using template helper
    $this->emailTemplateHelper->sendTemplatedEmail(
      'review_completed',
      $review->reviewer_email,
      $tokens
    );
  }

  /**
   * Send notification when review is declined.
   *
   * @param int $review_id
   *   The review ID.
   */
  protected function sendReviewDeclinedNotification($review_id) {
    $review = $this->getReviewById($review_id);
    if (!$review) {
      return;
    }

    // Load submission and conference
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($review->submission_id);
    
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($review->conference_id);

    if (!$submission || !$conference) {
      return;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id;

    // Send notification to admin
    $config = \Drupal::config('avt_conference.email_templates');
    $admin_email = $config->get('admin_email') ?: \Drupal::config('system.site')->get('mail');
    
    // Prepare tokens for decline notification
    $tokens = [
      '[reviewer_name]' => $review->reviewer_name,
      '[conference_name]' => $conference->getTitle(),
      '[abstract_title]' => $abstract_title,
      '[declined_date]' => date('F j, Y'),
    ];

    // Send decline notification using template helper
    $this->emailTemplateHelper->sendTemplatedEmail(
      'review_declined',
      $admin_email,
      $tokens
    );
  }

  /**
   * Get review record by ID.
   *
   * @param int $review_id
   *   The review ID.
   *
   * @return object|false
   *   Review record or FALSE if not found.
   */
  public function getReviewById($review_id) {
    $query = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('id', $review_id);

    return $query->execute()->fetchObject();
  }

  /**
   * Get review by token (delegates to helper).
   *
   * @param string $token
   *   The review token.
   *
   * @return array|false
   *   Review record or FALSE if invalid.
   */
  public function getReviewByToken($token) {
    return AbstractReviewHelper::validateReviewToken($token);
  }

}
