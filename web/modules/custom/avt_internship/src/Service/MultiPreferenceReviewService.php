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
      // Check old single-preference format - try database first for reliability
      $old_data = $this->database->select('webform_submission_data', 'd')
        ->fields('d', ['name', 'value'])
        ->condition('sid', $submission_id)
        ->condition('name', ['faculty_review_status', 'faculty_reviewer_id'], 'IN')
        ->execute()
        ->fetchAllKeyed();
      
      $old_status = $old_data['faculty_review_status'] ?? NULL;
      $old_reviewer_id = $old_data['faculty_reviewer_id'] ?? NULL;
      
      if ($old_status && $old_reviewer_id == $faculty_uid) {
        return $old_status;
      }
      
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
    
    if ($count > 0) {
      return TRUE;
    }
    
    // Fallback: Check old single-preference format
    $old_data = $this->database->select('webform_submission_data', 'd')
      ->fields('d', ['name', 'value'])
      ->condition('sid', $submission_id)
      ->condition('name', ['faculty_review_status', 'faculty_reviewer_id'], 'IN')
      ->execute()
      ->fetchAllKeyed();
    
    $old_status = $old_data['faculty_review_status'] ?? NULL;
    $old_reviewer_id = $old_data['faculty_reviewer_id'] ?? NULL;
    
    // Consider reviewed if old format has non-pending status and belongs to this faculty
    if ($old_status && $old_status !== 'pending' && $old_reviewer_id == $faculty_uid) {
      return TRUE;
    }
    
    return FALSE;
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
    $review = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->orderBy('reviewed_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetch();
    
    // If no review in custom table, check old format from database directly
    if (!$review) {
      $old_data = $this->database->select('webform_submission_data', 'd')
        ->fields('d', ['name', 'value'])
        ->condition('sid', $submission_id)
        ->condition('name', ['faculty_review_status', 'faculty_reviewer_id', 'faculty_comments', 'faculty_review_timestamp'], 'IN')
        ->execute()
        ->fetchAllKeyed();
      
      $old_status = $old_data['faculty_review_status'] ?? NULL;
      $old_reviewer_id = $old_data['faculty_reviewer_id'] ?? NULL;
      
      if ($old_status && $old_reviewer_id == $faculty_uid) {
        return (object) [
          'faculty_comments' => $old_data['faculty_comments'] ?? '',
          'reviewed_at' => $old_data['faculty_review_timestamp'] ?? NULL,
          'review_status' => $old_status,
          'selection_priority' => NULL,
        ];
      }
    }
    
    return $review;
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
   * Check if ALL required faculty reviews are complete.
   * 
   * Returns TRUE when all faculty members have reviewed their assigned preferences,
   * regardless of whether they accepted or rejected.
   * This allows Dean/SA to proceed with their review once all faculty input is received.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if all required reviews are complete (accept OR reject).
   */
  public function hasAcceptedReview($submission_id) {
    // Get review progress to check if all reviews are complete
    $progress = $this->getFacultyReviewProgress($submission_id);
    
    // Return TRUE if all preferences have been reviewed (accept or reject)
    return $progress['complete'];
  }

  /**
   * Get faculty review progress for a submission.
   * 
   * Checks how many preferences have been reviewed vs total preferences selected.
   * Used by Dean/SA dashboard to determine if all faculty reviews are complete.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array with keys:
   *   - 'total': Total number of preferences selected
   *   - 'reviewed': Number of preferences reviewed (accept/reject, not pending)
   *   - 'accepted': Number of preferences accepted
   *   - 'rejected': Number of preferences rejected
   *   - 'pending': Number of preferences still pending
   *   - 'complete': Boolean, TRUE if all preferences reviewed
   *   - 'percentage': Review completion percentage
   */
  public function getFacultyReviewProgress($submission_id) {
    // First, check internship type to determine review requirements
    $internship_type = $this->database->select('webform_submission_data', 'd')
      ->fields('d', ['value'])
      ->condition('sid', $submission_id)
      ->condition('name', 'internship_type')
      ->execute()
      ->fetchField();
    
    $is_summer = ($internship_type === 'summer_internship');
    
    // For summer internship: count actual preferences selected
    // For other types: always require 1 review regardless of preferences
    if ($is_summer) {
      $total_preferences = $this->database->select('webform_submission_data', 'd')
        ->fields('d', ['name'])
        ->condition('sid', $submission_id)
        ->condition('name', ['first_preference', 'second_preference', 'third_preference'], 'IN')
        ->condition('value', '', '!=')
        ->countQuery()
        ->execute()
        ->fetchField();
      
      // If no preferences found, default to 1
      if ($total_preferences === 0) {
        $total_preferences = 1;
      }
    } else {
      // Non-summer internships always require exactly 1 review
      $total_preferences = 1;
    }
    
    // Get all faculty reviews from custom table
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll();
    
    // Count reviews by status
    $accepted = 0;
    $rejected = 0;
    $pending = 0;
    
    foreach ($reviews as $review) {
      if ($review->review_status === 'accept') {
        $accepted++;
      } elseif ($review->review_status === 'reject') {
        $rejected++;
      } elseif ($review->review_status === 'pending') {
        $pending++;
      }
    }
    
    $reviewed = $accepted + $rejected;
    
    // Fallback: Check old single-preference format if no reviews in custom table
    if ($reviewed === 0) {
      $old_data = $this->database->select('webform_submission_data', 'd')
        ->fields('d', ['name', 'value'])
        ->condition('sid', $submission_id)
        ->condition('name', ['faculty_review_status', 'faculty_reviewer_id'], 'IN')
        ->execute()
        ->fetchAllKeyed();
      
      $old_status = $old_data['faculty_review_status'] ?? NULL;
      $old_reviewer_id = $old_data['faculty_reviewer_id'] ?? NULL;
      
      // If old format review exists, count only as 1 review
      // (For summer internship with multiple preferences, this means partial completion)
      if ($old_status && $old_reviewer_id) {
        $reviewed = 1; // Count as 1 review completed
        if ($old_status === 'accept') {
          $accepted = 1;
        } elseif ($old_status === 'reject') {
          $rejected = 1;
        }
      }
    }
    
    $complete = ($reviewed >= $total_preferences);
    $percentage = $total_preferences > 0 ? round(($reviewed / $total_preferences) * 100) : 0;
    
    return [
      'total' => $total_preferences,
      'reviewed' => $reviewed,
      'accepted' => $accepted,
      'rejected' => $rejected,
      'pending' => $total_preferences - $reviewed,
      'complete' => $complete,
      'percentage' => $percentage,
    ];
  }

  /**
   * Get detailed faculty review information for all preferences.
   * 
   * Returns review details for each preference including faculty name and comments.
   * Used by Dean/SA detail view to show complete faculty review status.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array of review details keyed by preference number.
   */
  public function getDetailedFacultyReviews($submission_id) {
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->orderBy('preference_number', 'ASC')
      ->execute()
      ->fetchAll();
    
    $detailed = [];
    
    foreach ($reviews as $review) {
      $faculty_user = \Drupal\user\Entity\User::load($review->faculty_uid);
      $faculty_name = $faculty_user ? $faculty_user->getDisplayName() : 'Unknown';
      
      $topic_name = '';
      if ($review->topic_id) {
        $topic = Node::load($review->topic_id);
        if ($topic) {
          $topic_name = $topic->getTitle();
        }
      }
      
      $detailed[$review->preference_number] = [
        'preference_number' => $review->preference_number,
        'topic_id' => $review->topic_id,
        'topic_name' => $topic_name,
        'review_status' => $review->review_status,
        'faculty_uid' => $review->faculty_uid,
        'faculty_name' => $faculty_name,
        'selection_priority' => $review->selection_priority,
        'faculty_comments' => $review->faculty_comments,
        'reviewed_at' => $review->reviewed_at,
      ];
    }
    
    return $detailed;
  }

  /**
   * Get topic-wise faculty review status for Dean/SA dashboard.
   * 
   * Shows which specific topics have been reviewed by which faculty.
   * For multi-preference: Returns status for each preference with topic and faculty info.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array with:
   *   - 'preferences': Array of preference info with review status
   *   - 'summary': Text summary for display
   */
  public function getTopicWiseFacultyStatus($submission_id) {
    // Check internship type first
    $internship_type = $this->database->select('webform_submission_data', 'd')
      ->fields('d', ['value'])
      ->condition('sid', $submission_id)
      ->condition('name', 'internship_type')
      ->execute()
      ->fetchField();
    
    $is_summer = ($internship_type === 'summer_internship');
    
    // Get submission data to find preferences
    $preferences_data = $this->database->select('webform_submission_data', 'd')
      ->fields('d', ['name', 'value'])
      ->condition('sid', $submission_id)
      ->condition('name', ['first_preference', 'second_preference', 'third_preference'], 'IN')
      ->condition('value', '', '!=')
      ->execute()
      ->fetchAllKeyed();
    
    if (empty($preferences_data)) {
      return [
        'preferences' => [],
        'summary' => 'No preferences',
        'all_reviewed' => FALSE,
      ];
    }
    
    // For non-summer internships, only check first preference (single review required)
    if (!$is_summer && count($preferences_data) > 1) {
      $preferences_data = array_slice($preferences_data, 0, 1, true);
    }
    
    $preference_map = [
      'first_preference' => 1,
      'second_preference' => 2,
      'third_preference' => 3,
    ];
    
    $preferences = [];
    $reviewed_count = 0;
    $total_count = 0;
    
    foreach ($preferences_data as $field_name => $topic_id) {
      $pref_num = $preference_map[$field_name];
      $total_count++;
      
      // Get topic info
      $topic = Node::load($topic_id);
      $topic_name = $topic ? $topic->getTitle() : 'Unknown Topic';
      
      // Get faculty supervisor
      $faculty_uid = NULL;
      $faculty_name = 'Not Assigned';
      if ($topic && $topic->hasField('field_faculty_supervisor')) {
        $faculty_uid = $topic->get('field_faculty_supervisor')->target_id;
        if ($faculty_uid) {
          $faculty_user = \Drupal\user\Entity\User::load($faculty_uid);
          $faculty_name = $faculty_user ? $faculty_user->getDisplayName() : 'Unknown Faculty';
        }
      }
      
      // Check if this preference has been reviewed
      $review = $this->database->select('avt_internship_faculty_reviews', 'r')
        ->fields('r')
        ->condition('submission_id', $submission_id)
        ->condition('preference_number', $pref_num)
        ->execute()
        ->fetch();
      
      $status = 'pending';
      $status_icon = '⏳';
      $status_class = 'warning';
      $reviewed_at = NULL;
      
      if ($review) {
        $status = $review->review_status;
        $reviewed_at = $review->reviewed_at;
        $reviewed_count++;
        
        if ($status === 'accept') {
          $status_icon = '✅';
          $status_class = 'success';
        } elseif ($status === 'reject') {
          $status_icon = '❌';
          $status_class = 'danger';
        }
      }
      
      $preferences[$pref_num] = [
        'preference_number' => $pref_num,
        'topic_id' => $topic_id,
        'topic_name' => $topic_name,
        'faculty_uid' => $faculty_uid,
        'faculty_name' => $faculty_name,
        'review_status' => $status,
        'status_icon' => $status_icon,
        'status_class' => $status_class,
        'reviewed_at' => $reviewed_at,
      ];
    }
    
    // Build summary
    $all_reviewed = ($reviewed_count === $total_count);
    $summary = "{$reviewed_count}/{$total_count} reviewed";
    
    return [
      'preferences' => $preferences,
      'summary' => $summary,
      'all_reviewed' => $all_reviewed,
      'reviewed_count' => $reviewed_count,
      'total_count' => $total_count,
    ];
  }

  /**
   * Save Dean review decision on a faculty-reviewed preference.
   *
   * @param int $review_id
   *   The faculty review ID.
   * @param string $decision
   *   Dean decision: approved, rejected, waitlisted, on_hold.
   * @param string|null $comments
   *   Optional dean comments.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function saveDeanDecision($review_id, $decision, $comments = NULL) {
    try {
      $this->database->update('avt_internship_faculty_reviews')
        ->fields([
          'dean_decision' => $decision,
          'dean_comments' => $comments,
          'dean_uid' => $this->currentUser->id(),
          'dean_reviewed_at' => time(),
        ])
        ->condition('id', $review_id)
        ->execute();
      
      return TRUE;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Failed to save Dean decision: @error', [
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Get overall Dean status for a submission based on preference reviews.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return string
   *   Overall status: approved, rejected, partially_approved, pending.
   */
  public function getOverallDeanStatus($submission_id) {
    $query = $this->database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['dean_decision'])
      ->condition('fr.submission_id', $submission_id)
      ->condition('fr.review_status', 'accept'); // Only consider faculty-accepted preferences
    
    $results = $query->execute()->fetchAll();
    
    if (empty($results)) {
      return 'pending';
    }
    
    $approved_count = 0;
    $rejected_count = 0;
    $pending_count = 0;
    
    foreach ($results as $row) {
      if (empty($row->dean_decision)) {
        $pending_count++;
      }
      elseif ($row->dean_decision === 'approved') {
        $approved_count++;
      }
      elseif ($row->dean_decision === 'rejected') {
        $rejected_count++;
      }
    }
    
    $total = count($results);
    
    // If any pending, overall is pending
    if ($pending_count > 0) {
      return 'pending';
    }
    
    // If at least one approved
    if ($approved_count > 0) {
      if ($rejected_count == 0) {
        return 'approved';
      }
      else {
        return 'partially_approved';
      }
    }
    
    // If all rejected
    if ($rejected_count == $total) {
      return 'rejected';
    }
    
    return 'pending';
  }

  /**
   * Check if all faculty-accepted preferences have been reviewed by Dean.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if all reviewed, FALSE otherwise.
   */
  public function areAllDeanReviewsComplete($submission_id) {
    $query = $this->database->select('avt_internship_faculty_reviews', 'fr')
      ->condition('fr.submission_id', $submission_id)
      ->condition('fr.review_status', 'accept');
    
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression('COUNT(dean_decision)', 'reviewed');
    
    $result = $query->execute()->fetch();
    
    return $result && $result->total > 0 && $result->total == $result->reviewed;
  }

  /**
   * Get the highest priority approved preference by Dean.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return object|null
   *   The review record or NULL if none approved.
   */
  public function getHighestPriorityApprovedPreference($submission_id) {
    $query = $this->database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr')
      ->condition('fr.submission_id', $submission_id)
      ->condition('fr.review_status', 'accept')
      ->condition('fr.dean_decision', 'approved')
      ->orderBy('fr.selection_priority', 'ASC')
      ->range(0, 1);
    
    return $query->execute()->fetch();
  }

  /**
   * Get all preferences with faculty and dean review status for dean review form.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array of preferences with complete review information.
   */
  public function getPreferencesWithDeanReviewStatus($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return [];
    }

    $data = $submission->getData();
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
          $topic = Node::load($topic_id);
          if ($topic) {
            // Get faculty review
            $faculty_review = $this->database->select('avt_internship_faculty_reviews', 'fr')
              ->fields('fr')
              ->condition('fr.submission_id', $submission_id)
              ->condition('fr.preference_number', $pref_num)
              ->execute()
              ->fetch();
            
            // Get faculty info
            $faculty_name = 'N/A';
            if ($topic->hasField('field_faculty_supervisor')) {
              $faculty_id = $topic->get('field_faculty_supervisor')->target_id;
              if ($faculty_id) {
                $faculty_user = \Drupal\user\Entity\User::load($faculty_id);
                if ($faculty_user) {
                  $faculty_name = $faculty_user->getDisplayName();
                }
              }
            }
            
            $preferences[$pref_num] = [
              'preference_number' => $pref_num,
              'topic_id' => $topic_id,
              'topic_title' => $topic->getTitle(),
              'topic_code' => $topic->hasField('field_topic_code') ? $topic->get('field_topic_code')->value : '',
              'faculty_name' => $faculty_name,
              'faculty_review' => $faculty_review ? [
                'status' => $faculty_review->review_status,
                'selection_priority' => $faculty_review->selection_priority,
                'comments' => $faculty_review->faculty_comments,
                'reviewed_at' => $faculty_review->reviewed_at,
                'dean_decision' => $faculty_review->dean_decision ?? NULL,
                'dean_comments' => $faculty_review->dean_comments ?? NULL,
              ] : NULL,
            ];
          }
        }
      }
    }

    return $preferences;
  }

  /**
   * Save Dean review for a specific preference.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   * @param array $data
   *   Review data containing dean_decision and dean_comments.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function saveDeanReview($submission_id, $preference_number, array $data) {
    try {
      // Update the faculty review record with dean decision
      $affected = $this->database->update('avt_internship_faculty_reviews')
        ->fields([
          'dean_decision' => $data['dean_decision'],
          'dean_comments' => $data['dean_comments'] ?? NULL,
          'dean_uid' => $this->currentUser->id(),
          'dean_reviewed_at' => time(),
        ])
        ->condition('submission_id', $submission_id)
        ->condition('preference_number', $preference_number)
        ->execute();
      
      return $affected > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Failed to save Dean review: @error', [
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

}
