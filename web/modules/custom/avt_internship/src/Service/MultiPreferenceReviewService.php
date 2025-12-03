<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\node\Entity\Node;

/**
 * Service for handling multi-preference reviews in summer internships.
 */
class MultiPreferenceReviewService {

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
   * Constructs a MultiPreferenceReviewService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   */
  public function __construct(Connection $database, AccountProxyInterface $current_user) {
    $this->database = $database;
    $this->currentUser = $current_user;
  }

  /**
   * Get all preferences that belong to a specific faculty member.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array of preferences with preference_number, topic_id, topic_title.
   */
  public function getFacultyPreferences($submission_id, $faculty_uid) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return [];
    }

    $data = $submission->getData();
    $is_summer = ($data['internship_type'] ?? '') === 'summer_internship';
    
    if (!$is_summer) {
      return [];
    }

    $preferences = [];
    
    // Map preference fields to numbers
    $preference_fields = [
      1 => 'first_preference',
      2 => 'second_preference',
      3 => 'third_preference',
    ];

    foreach ($preference_fields as $pref_num => $field_name) {
      if (!empty($data[$field_name])) {
        $topic_id = is_array($data[$field_name]) ? $data[$field_name][0] : $data[$field_name];
        
        if ($topic_id) {
          // Check if this topic belongs to the faculty
          $topic = Node::load($topic_id);
          if ($topic && $topic->hasField('field_faculty_supervisor')) {
            $topic_faculty_id = $topic->get('field_faculty_supervisor')->target_id;
            
            if ($topic_faculty_id == $faculty_uid) {
              $preferences[] = [
                'preference_number' => $pref_num,
                'topic_id' => $topic_id,
                'topic_title' => $topic->getTitle(),
                'field_name' => $field_name,
              ];
            }
          }
        }
      }
    }

    return $preferences;
  }

  /**
   * Save or update a faculty review for a specific preference.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   * @param int $topic_id
   *   The topic node ID.
   * @param string $review_status
   *   Status: 'pending', 'accept', 'reject'.
   * @param int|null $selection_priority
   *   Priority ranking 1-10 (optional).
   * @param string|null $faculty_comments
   *   Faculty feedback (optional).
   *
   * @return int
   *   The review ID.
   */
  public function saveFacultyReview($submission_id, $faculty_uid, $preference_number, $topic_id, $review_status, $selection_priority = NULL, $faculty_comments = NULL) {
    // Check if review already exists
    $existing = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r', ['id'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->condition('preference_number', $preference_number)
      ->execute()
      ->fetchField();

    $now = time();

    if ($existing) {
      // Update existing review
      $this->database->update('avt_internship_faculty_reviews')
        ->fields([
          'topic_id' => $topic_id,
          'review_status' => $review_status,
          'selection_priority' => $selection_priority,
          'faculty_comments' => $faculty_comments,
          'reviewed_at' => $now,
        ])
        ->condition('id', $existing)
        ->execute();
      
      return $existing;
    }
    else {
      // Insert new review
      return $this->database->insert('avt_internship_faculty_reviews')
        ->fields([
          'submission_id' => $submission_id,
          'faculty_uid' => $faculty_uid,
          'preference_number' => $preference_number,
          'topic_id' => $topic_id,
          'review_status' => $review_status,
          'selection_priority' => $selection_priority,
          'faculty_comments' => $faculty_comments,
          'reviewed_at' => $now,
          'created_at' => $now,
        ])
        ->execute();
    }
  }

  /**
   * Get all reviews for a submission (organized by preference).
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array keyed by preference_number containing review data.
   */
  public function getSubmissionReviews($submission_id) {
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->orderBy('preference_number', 'ASC')
      ->orderBy('reviewed_at', 'DESC')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);

    // Organize by preference number
    $organized = [];
    foreach ($reviews as $review) {
      $pref_num = $review['preference_number'];
      if (!isset($organized[$pref_num])) {
        $organized[$pref_num] = [];
      }
      
      // Load topic and faculty details
      $topic = Node::load($review['topic_id']);
      $faculty = \Drupal\user\Entity\User::load($review['faculty_uid']);
      
      $review['topic_title'] = $topic ? $topic->getTitle() : 'Unknown Topic';
      $review['faculty_name'] = $faculty ? $faculty->getDisplayName() : 'Unknown Faculty';
      
      $organized[$pref_num][] = $review;
    }

    return $organized;
  }

  /**
   * Get the best review for a specific preference.
   *
   * Best = accept with highest priority (lowest number).
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   *
   * @return object|null
   *   The best review record or NULL.
   */
  public function getBestReviewForPreference($submission_id, $preference_number) {
    return $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->condition('preference_number', $preference_number)
      ->condition('review_status', 'accept')
      ->orderBy('selection_priority', 'ASC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Check if a preference has any accepted reviews.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   *
   * @return bool
   *   TRUE if accepted, FALSE otherwise.
   */
  public function isPreferenceApproved($submission_id, $preference_number) {
    $count = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->condition('submission_id', $submission_id)
      ->condition('preference_number', $preference_number)
      ->condition('review_status', 'accept')
      ->countQuery()
      ->execute()
      ->fetchField();

    return $count > 0;
  }

  /**
   * Get review statistics for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Statistics with total, pending, accept, reject counts by preference.
   */
  public function getReviewStatistics($submission_id) {
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r', ['preference_number', 'review_status'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);

    $stats = [
      1 => ['total' => 0, 'pending' => 0, 'accept' => 0, 'reject' => 0],
      2 => ['total' => 0, 'pending' => 0, 'accept' => 0, 'reject' => 0],
      3 => ['total' => 0, 'pending' => 0, 'accept' => 0, 'reject' => 0],
    ];

    foreach ($reviews as $review) {
      $pref = $review['preference_number'];
      $status = $review['review_status'];
      
      if (isset($stats[$pref])) {
        $stats[$pref]['total']++;
        $stats[$pref][$status]++;
      }
    }

    return $stats;
  }

  /**
   * Delete all reviews for a submission (cleanup utility).
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return int
   *   Number of reviews deleted.
   */
  public function deleteSubmissionReviews($submission_id) {
    return $this->database->delete('avt_internship_faculty_reviews')
      ->condition('submission_id', $submission_id)
      ->execute();
  }

  /**
   * Get all reviews for a specific submission and faculty.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array of review records keyed by preference_number.
   */
  public function getFacultyReviewsForSubmission($submission_id, $faculty_uid) {
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->orderBy('preference_number', 'ASC')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);
    
    // Key by preference number for easy access
    $keyed = [];
    foreach ($reviews as $review) {
      $keyed[$review['preference_number']] = $review;
    }
    
    return $keyed;
  }

  /**
   * Get aggregated review status for a submission/faculty combination.
   * 
   * For multi-preference: returns 'accept' if any accepted, 'reject' if all rejected, 
   * 'mixed' if some accepted and some rejected, 'pending' if no reviews.
   * 
   * For single-preference: returns the status directly.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return string
   *   Status: 'pending', 'accept', 'reject', 'mixed'.
   */
  public function getAggregatedReviewStatus($submission_id, $faculty_uid) {
    $reviews = $this->getFacultyReviewsForSubmission($submission_id, $faculty_uid);
    
    if (empty($reviews)) {
      return 'pending';
    }
    
    $statuses = array_column($reviews, 'review_status');
    $has_accept = in_array('accept', $statuses);
    $has_reject = in_array('reject', $statuses);
    $has_pending = in_array('pending', $statuses);
    
    // If any pending, overall is pending
    if ($has_pending) {
      return 'pending';
    }
    
    // Check for mixed status
    if ($has_accept && $has_reject) {
      return 'mixed';
    }
    
    // Single status
    if ($has_accept) {
      return 'accept';
    }
    
    if ($has_reject) {
      return 'reject';
    }
    
    return 'pending';
  }

  /**
   * Check if faculty has reviewed a submission (at least one non-pending review).
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return bool
   *   TRUE if faculty has submitted at least one review.
   */
  public function hasReviewed($submission_id, $faculty_uid) {
    $count = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->condition('review_status', 'pending', '!=')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $count > 0;
  }

  /**
   * Get the most recent review for a submission by a faculty member.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return object|null
   *   Review record or NULL if not found.
   */
  public function getLatestReview($submission_id, $faculty_uid) {
    return $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->orderBy('reviewed_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetch();
  }

  /**
   * Get existing review for a specific preference.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param int $preference_number
   *   The preference number.
   *
   * @return object|null
   *   Review record or NULL if not found.
   */
  public function getExistingReview($submission_id, $faculty_uid, $preference_number) {
    return $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->condition('preference_number', $preference_number)
      ->execute()
      ->fetch();
  }

  /**
   * Check if ANY faculty has reviewed a submission.
   * 
   * Used by Dean dashboard to determine if submission has any faculty review.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if any faculty has reviewed this submission.
   */
  public function hasAnyReview($submission_id) {
    $count = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->condition('submission_id', $submission_id)
      ->condition('review_status', 'pending', '!=')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $count > 0;
  }

  /**
   * Check if ANY faculty has accepted the submission.
   * 
   * Used by Dean dashboard to determine if submission has faculty acceptance.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if any faculty has accepted this submission.
   */
  public function hasAcceptedReview($submission_id) {
    $count = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->condition('submission_id', $submission_id)
      ->condition('review_status', 'accept')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $count > 0;
  }

}
