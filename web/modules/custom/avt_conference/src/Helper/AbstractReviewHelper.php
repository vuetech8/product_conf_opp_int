<?php

namespace Drupal\avt_conference\Helper;

use Drupal\Core\Render\Markup;

/**
 * Helper class for conference abstract review functionality.
 * 
 * Provides reusable static methods for:
 * - Review status checking
 * - Review progress calculation
 * - Token generation and validation
 * - Display formatting
 * - Submission validation
 */
class AbstractReviewHelper {

  /**
   * Get comprehensive abstract data for display.
   * 
   * This is a centralized function to get all abstract submission data
   * formatted for display. Use this in both web views and PDF exports
   * to ensure consistency.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return array|null
   *   Array containing:
   *   - submission: The webform submission entity
   *   - data: Raw submission data
   *   - fields: Formatted fields for display (label => value pairs)
   *   - meta: Metadata (id, submitter, email, created, etc.)
   *   - conference: Conference info (name, dates, venue)
   *   - status: Status info (abstract_status, admin_decision, etc.)
   *   Or NULL if submission not found.
   */
  public static function getAbstractData($submission_id, $include_empty = TRUE) {
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);
    
    if (!$submission) {
      return NULL;
    }
    
    $data = $submission->getData();
    $webform = $submission->getWebform();
    $elements = $webform ? $webform->getElementsDecodedAndFlattened() : [];
    
    // Get submitter info
    $submitter = $submission->getOwner();
    $submitter_name = $submitter ? $submitter->getDisplayName() : 'Unknown';
    $submitter_email = $submitter ? $submitter->getEmail() : '';
    
    // Get conference info
    $conference_id = $data['conference_id'] ?? NULL;
    $conference = NULL;
    $conference_info = [
      'id' => $conference_id,
      'name' => 'Conference',
      'start_date' => NULL,
      'end_date' => NULL,
      'date_display' => '',
      'venue' => '',
    ];
    
    if ($conference_id) {
      $conference = \Drupal::entityTypeManager()
        ->getStorage('node')
        ->load($conference_id);
      
      if ($conference) {
        $conference_info['name'] = $conference->getTitle();
        $conference_info['start_date'] = $conference->hasField('field_start_date') ? $conference->get('field_start_date')->value : NULL;
        $conference_info['end_date'] = $conference->hasField('field_end_date') ? $conference->get('field_end_date')->value : NULL;
        $conference_info['venue'] = $conference->hasField('field_venue') ? $conference->get('field_venue')->value : '';
        
        // Format dates
        if ($conference_info['start_date'] && $conference_info['end_date']) {
          $conference_info['date_display'] = date('M j, Y', strtotime($conference_info['start_date'])) . ' - ' . date('M j, Y', strtotime($conference_info['end_date']));
        } elseif ($conference_info['start_date']) {
          $conference_info['date_display'] = date('M j, Y', strtotime($conference_info['start_date']));
        }
      }
    }
    
    // Build formatted fields array - render ALL webform elements in order
    $formatted_fields = [];
    foreach ($elements as $field_key => $element) {
      // Skip non-input elements (containers, markup, actions, etc.)
      $element_type = $element['#type'] ?? '';
      $skip_types = ['webform_markup', 'processed_text', 'container', 'fieldset', 'details', 'webform_actions', 'webform_wizard_page', 'hidden'];
      if (in_array($element_type, $skip_types)) {
        continue;
      }
      
      // Skip file fields (need special handling)
      $file_types = ['managed_file', 'webform_document_file', 'webform_image_file', 'webform_attachment_pdf'];
      if (in_array($element_type, $file_types)) {
        // Still include file fields but mark them differently
        $field_label = $element['#title'] ?? ucwords(str_replace(['_', '-'], ' ', $field_key));
        $field_value = $data[$field_key] ?? NULL;
        $formatted_fields[] = [
          'key' => $field_key,
          'label' => $field_label,
          'value' => !empty($field_value) ? '[File Uploaded]' : '[Empty]',
          'is_long' => FALSE,
          'is_empty' => empty($field_value),
          'is_file' => TRUE,
        ];
        continue;
      }
      
      // Get value from submission data
      $field_value = $data[$field_key] ?? NULL;
      
      // Get field label from webform element
      $field_label = $element['#title'] ?? ucwords(str_replace(['_', '-'], ' ', $field_key));
      
      // Handle different field types
      $display_value = '';
      if (!empty($field_value)) {
        if (is_array($field_value)) {
          $display_value = implode(', ', array_filter($field_value));
        } else {
          $display_value = $field_value;
        }
      }
      
      // Skip empty values if not including them
      if (empty($display_value) && !$include_empty) {
        continue;
      }
      
      $formatted_fields[] = [
        'key' => $field_key,
        'label' => $field_label,
        'value' => !empty($display_value) ? $display_value : '[Empty]',
        'is_long' => strlen($display_value) > 200 || strpos($display_value, "\n") !== false,
        'is_empty' => empty($display_value),
        'is_file' => FALSE,
      ];
    }
    
    // Get abstract title
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Untitled';
    
    // Get abstract number (auto-generated unique identifier)
    $abstract_number = $data['abstract_number'] ?? NULL;
    
    return [
      'submission' => $submission,
      'data' => $data,
      'fields' => $formatted_fields,
      'meta' => [
        'submission_id' => $submission_id,
        'abstract_number' => $abstract_number,
        'title' => $abstract_title,
        'author_name' => $submitter_name,
        'author_email' => $submitter_email,
        'created' => $submission->getCreatedTime(),
        'changed' => $submission->getChangedTime(),
        'created_formatted' => date('M j, Y, g:i a', $submission->getCreatedTime()),
        'changed_formatted' => date('M j, Y, g:i a', $submission->getChangedTime()),
      ],
      'conference' => [
        'id' => $conference_info['id'],
        'title' => $conference_info['name'],
        'name' => $conference_info['name'],
        'start_date' => $conference_info['start_date'],
        'end_date' => $conference_info['end_date'],
        'date_display' => $conference_info['date_display'],
        'venue' => $conference_info['venue'],
      ],
      'status' => [
        'current' => $data['abstract_status'] ?? 'pending',
        'decision' => $data['admin_decision'] ?? NULL,
        'decision_comments' => $data['decision_comments'] ?? '',
      ],
    ];
  }

  /**
   * Generate a unique registration number for a conference.
   * 
   * Format: CONF{conference_id}-REG{sequential_padded}
   * Example: CONF76-REG0001, CONF76-REG0002
   * 
   * @param int $conference_id
   *   The conference node ID.
   * 
   * @return string
   *   The generated registration number.
   */
  public static function generateRegistrationNumber($conference_id) {
    // Get the count of existing registration submissions for this conference
    $count = self::getRegistrationCount($conference_id);
    $next_number = $count + 1;
    
    // Format: CONF{id}-REG{4-digit padded number}
    return 'CONF' . $conference_id . '-REG' . str_pad($next_number, 4, '0', STR_PAD_LEFT);
  }

  /**
   * Generate a unique abstract number for a conference.
   * 
   * Format: CONF{conference_id}-ABS{sequential_padded}
   * Example: CONF76-ABS0001, CONF76-ABS0002
   * 
   * @param int $conference_id
   *   The conference node ID.
   * 
   * @return string
   *   The generated abstract number.
   */
  public static function generateAbstractNumber($conference_id) {
    // Get the count of existing abstract submissions for this conference
    $count = self::getAbstractCount($conference_id);
    $next_number = $count + 1;
    
    // Format: CONF{id}-ABS{4-digit padded number}
    return 'CONF' . $conference_id . '-ABS' . str_pad($next_number, 4, '0', STR_PAD_LEFT);
  }

  /**
   * Get count of registration submissions for a conference.
   * 
   * @param int $conference_id
   *   The conference node ID.
   * 
   * @return int
   *   Number of existing registration submissions.
   */
  public static function getRegistrationCount($conference_id) {
    // Get registration webform for this conference
    $webform = avt_conference_get_form_by_type($conference_id, 'registration');
    if (!$webform) {
      return 0;
    }
    
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->accessCheck(FALSE);
    
    return (int) $query->count()->execute();
  }

  /**
   * Get count of abstract submissions for a conference.
   * 
   * @param int $conference_id
   *   The conference node ID.
   * 
   * @return int
   *   Number of existing abstract submissions.
   */
  public static function getAbstractCount($conference_id) {
    // Get abstract webform for this conference
    $webform = avt_conference_get_form_by_type($conference_id, 'abstract');
    if (!$webform) {
      return 0;
    }
    
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->accessCheck(FALSE);
    
    return (int) $query->count()->execute();
  }

  /**
   * Get registration data for a user in a conference.
   * 
   * @param int $conference_id
   *   The conference node ID.
   * @param int $uid
   *   The user ID.
   * 
   * @return array|null
   *   Registration data including registration_number, or NULL if not registered.
   */
  public static function getRegistrationData($conference_id, $uid) {
    // Get registration webform for this conference
    $webform = avt_conference_get_form_by_type($conference_id, 'registration');
    if (!$webform) {
      return NULL;
    }
    
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $uid)
      ->accessCheck(FALSE)
      ->range(0, 1);
    
    $result = $query->execute();
    if (empty($result)) {
      return NULL;
    }
    
    $submission_id = reset($result);
    $submission = $storage->load($submission_id);
    if (!$submission) {
      return NULL;
    }
    
    $data = $submission->getData();
    $user = \Drupal::entityTypeManager()->getStorage('user')->load($uid);
    
    return [
      'submission_id' => $submission_id,
      'registration_number' => $data['registration_number'] ?? NULL,
      'registration_status' => $data['registration_status'] ?? 'pending',
      'user_name' => $user ? $user->getDisplayName() : 'Unknown',
      'user_email' => $user ? $user->getEmail() : '',
      'registered_at' => $submission->getCreatedTime(),
      'registered_at_formatted' => date('M j, Y, g:i a', $submission->getCreatedTime()),
      'data' => $data,
    ];
  }

  /**
   * Check if a user can edit their abstract submission.
   * 
   * Editing is allowed until the abstract is accepted or rejected by conference admin.
   * Editable statuses: pending, under_review
   * Not editable: accepted, rejected
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $uid
   *   The user ID trying to edit.
   * 
   * @return bool
   *   TRUE if user can edit, FALSE otherwise.
   */
  public static function canEditAbstract($submission_id, $uid) {
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);
    
    if (!$submission) {
      return FALSE;
    }
    
    // Check if user owns this submission
    if ($submission->getOwnerId() != $uid) {
      return FALSE;
    }
    
    $data = $submission->getData();
    $status = $data['abstract_status'] ?? 'pending';
    
    // Allow editing only when not yet decided
    // Editable: pending, under_review
    // Not editable: accepted, rejected
    $editable_statuses = ['pending', 'under_review'];
    
    return in_array($status, $editable_statuses);
  }

  /**
   * Check if a user can edit their registration submission.
   * 
   * Editing is allowed until the registration is approved by conference admin.
   * Editable statuses: pending
   * Not editable: approved, rejected
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $uid
   *   The user ID trying to edit.
   * 
   * @return bool
   *   TRUE if user can edit, FALSE otherwise.
   */
  public static function canEditRegistration($submission_id, $uid) {
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);
    
    if (!$submission) {
      return FALSE;
    }
    
    // Check if user owns this submission
    if ($submission->getOwnerId() != $uid) {
      return FALSE;
    }
    
    $data = $submission->getData();
    $status = $data['registration_status'] ?? 'pending';
    
    // Allow editing only when not yet approved
    // Editable: pending
    // Not editable: approved, rejected
    return $status === 'pending';
  }

  /**
   * Get abstract submission for a user in a conference.
   * 
   * @param int $conference_id
   *   The conference node ID.
   * @param int $uid
   *   The user ID.
   * 
   * @return array|null
   *   Abstract data including abstract_number, status, or NULL if not submitted.
   */
  public static function getAbstractSubmissionData($conference_id, $uid) {
    // Get abstract webform for this conference
    $webform = avt_conference_get_form_by_type($conference_id, 'abstract');
    if (!$webform) {
      return NULL;
    }
    
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $uid)
      ->accessCheck(FALSE)
      ->sort('created', 'DESC')
      ->range(0, 1);
    
    $result = $query->execute();
    if (empty($result)) {
      return NULL;
    }
    
    $submission_id = reset($result);
    $submission = $storage->load($submission_id);
    if (!$submission) {
      return NULL;
    }
    
    $data = $submission->getData();
    $user = \Drupal::entityTypeManager()->getStorage('user')->load($uid);
    
    return [
      'submission_id' => $submission_id,
      'abstract_number' => $data['abstract_number'] ?? NULL,
      'abstract_status' => $data['abstract_status'] ?? 'pending',
      'abstract_title' => $data['abstract_title'] ?? $data['title'] ?? 'Untitled',
      'can_edit' => self::canEditAbstract($submission_id, $uid),
      'user_name' => $user ? $user->getDisplayName() : 'Unknown',
      'user_email' => $user ? $user->getEmail() : '',
      'submitted_at' => $submission->getCreatedTime(),
      'submitted_at_formatted' => date('M j, Y, g:i a', $submission->getCreatedTime()),
      'data' => $data,
    ];
  }

  /**
   * Check if an abstract submission exists.
   * 
   * @param int $submission_id
   *   The abstract submission ID.
   * 
   * @return bool
   *   TRUE if the submission exists, FALSE otherwise.
   */
  public static function submissionExists($submission_id) {
    // Abstract submissions are now managed via webform submissions
    // Check if webform submission exists
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $submission = $submission_storage->load($submission_id);
    return !empty($submission);
  }

  /**
   * Generate a secure random token for review access.
   * 
   * @return string
   *   A cryptographically secure random token (32 characters).
   */
  public static function generateReviewToken() {
    return bin2hex(random_bytes(32));
  }

  /**
   * Validate if a review token is valid and not expired.
   * 
   * @param string $token
   *   The review token to validate.
   * 
   * @return array|false
   *   Review record if valid, FALSE otherwise.
   */
  public static function validateReviewToken($token) {
    if (empty($token)) {
      return FALSE;
    }

    $database = \Drupal::database();
    $query = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('review_token', $token)
      ->condition('status', ['pending', 'in_progress'], 'IN');
    
    $review = $query->execute()->fetchObject();
    
    if (!$review) {
      return FALSE;
    }

    // Check if token has expired
    if ($review->token_expires_at && $review->token_expires_at < time()) {
      // Update status to expired
      $database->update('avt_conference_abstract_reviews')
        ->fields(['status' => 'expired'])
        ->condition('id', $review->id)
        ->execute();
      
      return FALSE;
    }

    return (array) $review;
  }

  /**
   * Get all reviews for a specific submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return array
   *   Array of review records.
   */
  public static function getReviewsBySubmission($submission_id) {
    $database = \Drupal::database();
    $query = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->orderBy('assigned_at', 'DESC');
    
    return $query->execute()->fetchAll();
  }

  /**
   * Get reviews assigned to a specific reviewer.
   * 
   * @param mixed $reviewer_identifier
   *   Either reviewer UID (int) or email (string).
   * @param string $status
   *   Optional status filter (pending, completed, etc.).
   * 
   * @return array
   *   Array of review records.
   */
  public static function getReviewsByReviewer($reviewer_identifier, $status = NULL) {
    $database = \Drupal::database();
    $query = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r');
    
    // Determine if identifier is UID or email
    if (is_numeric($reviewer_identifier)) {
      $query->condition('reviewer_uid', $reviewer_identifier);
    } else {
      $query->condition('reviewer_email', $reviewer_identifier);
    }
    
    if ($status) {
      $query->condition('status', $status);
    }
    
    $query->orderBy('assigned_at', 'DESC');
    
    return $query->execute()->fetchAll();
  }

  /**
   * Get pending reviews for a reviewer.
   * 
   * @param mixed $reviewer_identifier
   *   Either reviewer UID or email.
   * 
   * @return array
   *   Array of pending review records.
   */
  public static function getPendingReviews($reviewer_identifier) {
    return self::getReviewsByReviewer($reviewer_identifier, 'pending');
  }

  /**
   * Calculate review progress for a submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return array
   *   Array with keys:
   *   - total: Total reviewers assigned
   *   - completed: Number of completed reviews
   *   - pending: Number of pending reviews
   *   - expired: Number of expired reviews
   *   - declined: Number of declined reviews
   *   - percentage: Completion percentage
   *   - status: Overall status (pending/partial/complete)
   */
  public static function getReviewProgress($submission_id) {
    $reviews = self::getReviewsBySubmission($submission_id);
    
    $stats = [
      'total' => count($reviews),
      'completed' => 0,
      'pending' => 0,
      'in_progress' => 0,
      'expired' => 0,
      'declined' => 0,
      'percentage' => 0,
      'status' => 'pending',
    ];
    
    foreach ($reviews as $review) {
      switch ($review->status) {
        case 'completed':
          $stats['completed']++;
          break;
        case 'pending':
          $stats['pending']++;
          break;
        case 'in_progress':
          $stats['in_progress']++;
          break;
        case 'expired':
          $stats['expired']++;
          break;
        case 'declined':
          $stats['declined']++;
          break;
      }
    }
    
    // Calculate completion percentage
    if ($stats['total'] > 0) {
      $stats['percentage'] = round(($stats['completed'] / $stats['total']) * 100);
    }
    
    // Determine overall status
    if ($stats['completed'] === $stats['total'] && $stats['total'] > 0) {
      $stats['status'] = 'complete';
    } elseif ($stats['completed'] > 0) {
      $stats['status'] = 'partial';
    }
    
    return $stats;
  }

  /**
   * Check if a reviewer has already been assigned to a submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $reviewer_email
   *   The reviewer's email address.
   * 
   * @return bool
   *   TRUE if already assigned, FALSE otherwise.
   */
  public static function isReviewerAssigned($submission_id, $reviewer_email) {
    $database = \Drupal::database();
    $count = $database->select('avt_conference_abstract_reviews', 'r')
      ->condition('submission_id', $submission_id)
      ->condition('reviewer_email', $reviewer_email)
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $count > 0;
  }

  /**
   * Get review statistics for a conference.
   * 
   * @param int $conference_id
   *   The conference node ID.
   * 
   * @return array
   *   Array with review statistics.
   */
  public static function getConferenceReviewStatistics($conference_id) {
    $database = \Drupal::database();
    
    $stats = [
      'total_reviews' => 0,
      'completed_reviews' => 0,
      'pending_reviews' => 0,
      'expired_reviews' => 0,
      'declined_reviews' => 0,
      'average_rating' => 0,
      'total_submissions' => 0,
      'reviewed_submissions' => 0,
    ];
    
    // Get review counts by status
    $query = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['status'])
      ->condition('conference_id', $conference_id);
    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('status');
    
    $results = $query->execute()->fetchAllKeyed();
    
    $stats['total_reviews'] = array_sum($results);
    $stats['completed_reviews'] = $results['completed'] ?? 0;
    $stats['pending_reviews'] = $results['pending'] ?? 0;
    $stats['expired_reviews'] = $results['expired'] ?? 0;
    $stats['declined_reviews'] = $results['declined'] ?? 0;
    
    // Get average rating for completed reviews
    $avg_query = $database->select('avt_conference_abstract_reviews', 'r')
      ->condition('conference_id', $conference_id)
      ->condition('status', 'completed')
      ->condition('overall_rating', NULL, 'IS NOT NULL');
    $avg_query->addExpression('AVG(overall_rating)', 'avg_rating');
    
    $avg_result = $avg_query->execute()->fetchField();
    $stats['average_rating'] = $avg_result ? round($avg_result, 2) : 0;
    
    // Get unique submissions count
    $submissions_query = $database->select('avt_conference_abstract_reviews', 'r')
      ->condition('conference_id', $conference_id);
    $submissions_query->addExpression('COUNT(DISTINCT submission_id)', 'unique_submissions');
    
    $stats['total_submissions'] = $submissions_query->execute()->fetchField();
    
    // Get submissions with at least one completed review
    $reviewed_query = $database->select('avt_conference_abstract_reviews', 'r')
      ->condition('conference_id', $conference_id)
      ->condition('status', 'completed');
    $reviewed_query->addExpression('COUNT(DISTINCT submission_id)', 'reviewed_submissions');
    
    $stats['reviewed_submissions'] = $reviewed_query->execute()->fetchField();
    
    return $stats;
  }

  /**
   * Get reviewer workload statistics.
   * 
   * @param mixed $reviewer_identifier
   *   Either reviewer UID or email.
   * 
   * @return array
   *   Array with workload statistics.
   */
  public static function getReviewerWorkload($reviewer_identifier) {
    $reviews = self::getReviewsByReviewer($reviewer_identifier);
    
    $workload = [
      'total_assigned' => count($reviews),
      'completed' => 0,
      'pending' => 0,
      'overdue' => 0,
      'average_time' => 0,
      'average_rating' => 0,
    ];
    
    $total_duration = 0;
    $total_rating = 0;
    $rating_count = 0;
    $current_time = time();
    
    foreach ($reviews as $review) {
      if ($review->status === 'completed') {
        $workload['completed']++;
        
        if ($review->review_duration) {
          $total_duration += $review->review_duration;
        }
        
        if ($review->overall_rating) {
          $total_rating += $review->overall_rating;
          $rating_count++;
        }
      } elseif ($review->status === 'pending') {
        $workload['pending']++;
        
        if ($review->review_deadline && $review->review_deadline < $current_time) {
          $workload['overdue']++;
        }
      }
    }
    
    // Calculate averages
    if ($workload['completed'] > 0) {
      $workload['average_time'] = round($total_duration / $workload['completed']);
    }
    
    if ($rating_count > 0) {
      $workload['average_rating'] = round($total_rating / $rating_count, 2);
    }
    
    return $workload;
  }

  /**
   * Format review status as colored badge.
   * 
   * @param string $status
   *   The review status.
   * 
   * @return \Drupal\Core\Render\Markup
   *   Formatted HTML badge.
   */
  public static function formatStatusBadge($status) {
    $badges = [
      'pending' => '<span class="badge badge-warning" style="background: #ffc107; color: #000; padding: 5px 10px; border-radius: 3px;">⏳ Pending</span>',
      'in_progress' => '<span class="badge badge-info" style="background: #17a2b8; color: #fff; padding: 5px 10px; border-radius: 3px;">🔄 In Progress</span>',
      'completed' => '<span class="badge badge-success" style="background: #28a745; color: #fff; padding: 5px 10px; border-radius: 3px;">✅ Completed</span>',
      'expired' => '<span class="badge badge-danger" style="background: #dc3545; color: #fff; padding: 5px 10px; border-radius: 3px;">⏰ Expired</span>',
      'declined' => '<span class="badge badge-secondary" style="background: #6c757d; color: #fff; padding: 5px 10px; border-radius: 3px;">❌ Declined</span>',
    ];
    
    return Markup::create($badges[$status] ?? $status);
  }

  /**
   * Format recommendation as colored badge.
   * 
   * @param string $recommendation
   *   The review recommendation.
   * 
   * @return \Drupal\Core\Render\Markup
   *   Formatted HTML badge.
   */
  public static function formatRecommendationBadge($recommendation) {
    $badges = [
      'accept' => '<span class="badge badge-success" style="background: #28a745; color: #fff; padding: 5px 10px; border-radius: 3px;">✓ Accept</span>',
      'reject' => '<span class="badge badge-danger" style="background: #dc3545; color: #fff; padding: 5px 10px; border-radius: 3px;">✗ Reject</span>',
    ];
    
    return Markup::create($badges[$recommendation] ?? $recommendation);
  }

  /**
   * Format star rating display.
   * 
   * @param int $rating
   *   Rating value (1-5).
   * @param int $max
   *   Maximum rating value (default: 5).
   * 
   * @return \Drupal\Core\Render\Markup
   *   Formatted HTML stars.
   */
  public static function formatStarRating($rating, $max = 5) {
    if ($rating === NULL) {
      return Markup::create('<span style="color: #ccc;">Not rated</span>');
    }
    
    $stars = '';
    for ($i = 1; $i <= $max; $i++) {
      if ($i <= $rating) {
        $stars .= '<span style="color: #ffc107; font-size: 1.2em;">★</span>';
      } else {
        $stars .= '<span style="color: #ccc; font-size: 1.2em;">☆</span>';
      }
    }
    
    $stars .= ' <span style="color: #6c757d;">(' . $rating . '/' . $max . ')</span>';
    
    return Markup::create($stars);
  }

  /**
   * Check if a review deadline has passed.
   * 
   * @param int $deadline
   *   Unix timestamp of deadline.
   * 
   * @return bool
   *   TRUE if deadline has passed, FALSE otherwise.
   */
  public static function isDeadlinePassed($deadline) {
    if (!$deadline) {
      return FALSE;
    }
    
    return $deadline < time();
  }

  /**
   * Get days until deadline.
   * 
   * @param int $deadline
   *   Unix timestamp of deadline.
   * 
   * @return int
   *   Number of days (negative if overdue).
   */
  public static function getDaysUntilDeadline($deadline) {
    if (!$deadline) {
      return 0;
    }
    
    $diff = $deadline - time();
    return floor($diff / 86400);
  }

  /**
   * Format deadline display with urgency indicator.
   * 
   * @param int $deadline
   *   Unix timestamp of deadline.
   * 
   * @return \Drupal\Core\Render\Markup
   *   Formatted deadline string.
   */
  public static function formatDeadline($deadline) {
    if (!$deadline) {
      return Markup::create('<span style="color: #6c757d;">No deadline set</span>');
    }
    
    $days = self::getDaysUntilDeadline($deadline);
    $date = date('F j, Y', $deadline);
    
    if ($days < 0) {
      $overdue = abs($days);
      return Markup::create('<span style="color: #dc3545; font-weight: bold;">⚠ Overdue by ' . $overdue . ' day(s)</span><br><small>' . $date . '</small>');
    } elseif ($days === 0) {
      return Markup::create('<span style="color: #dc3545; font-weight: bold;">⚠ Due Today</span><br><small>' . $date . '</small>');
    } elseif ($days <= 3) {
      return Markup::create('<span style="color: #ffc107; font-weight: bold;">⚡ ' . $days . ' day(s) remaining</span><br><small>' . $date . '</small>');
    } else {
      return Markup::create('<span style="color: #28a745;">' . $days . ' day(s) remaining</span><br><small>' . $date . '</small>');
    }
  }

  // =========================================================================
  // ABSTRACT DECISION METHODS (Custom Table: avt_conference_abstract_decisions)
  // =========================================================================

  /**
   * Get decision for a submission from custom table.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return object|null
   *   Decision record object or NULL if not found.
   */
  public static function getDecision($submission_id) {
    return \Drupal::database()->select('avt_conference_abstract_decisions', 'd')
      ->fields('d')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Save or update a decision for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $conference_id
   *   The conference node ID.
   * @param string $decision
   *   The decision: 'accept' or 'reject'.
   * @param string $presentation_type
   *   The presentation type (only for accepted): poster, oral, plenary, other.
   * @param string $decision_comments
   *   Comments to send to the author.
   * @param int $admin_uid
   *   The admin user ID making the decision.
   * @param bool $notification_sent
   *   Whether email notification was sent.
   *
   * @return int
   *   The decision record ID.
   */
  public static function saveDecision($submission_id, $conference_id, $decision, $presentation_type, $decision_comments, $admin_uid, $notification_sent = FALSE) {
    $database = \Drupal::database();
    $now = time();
    
    // Check if decision already exists
    $existing = self::getDecision($submission_id);
    
    if ($existing) {
      // Update existing decision
      $database->update('avt_conference_abstract_decisions')
        ->fields([
          'decision' => $decision,
          'presentation_type' => $decision === 'accept' ? $presentation_type : NULL,
          'decision_comments' => $decision_comments,
          'admin_uid' => $admin_uid,
          'notification_sent' => $notification_sent ? 1 : 0,
          'changed' => $now,
        ])
        ->condition('id', $existing->id)
        ->execute();
      
      return $existing->id;
    } else {
      // Insert new decision
      return $database->insert('avt_conference_abstract_decisions')
        ->fields([
          'submission_id' => $submission_id,
          'conference_id' => $conference_id,
          'decision' => $decision,
          'presentation_type' => $decision === 'accept' ? $presentation_type : NULL,
          'decision_comments' => $decision_comments,
          'admin_uid' => $admin_uid,
          'notification_sent' => $notification_sent ? 1 : 0,
          'created' => $now,
          'changed' => $now,
        ])
        ->execute();
    }
  }

  /**
   * Delete a decision for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return int
   *   Number of deleted records.
   */
  public static function deleteDecision($submission_id) {
    return \Drupal::database()->delete('avt_conference_abstract_decisions')
      ->condition('submission_id', $submission_id)
      ->execute();
  }

  /**
   * Check if a submission has a decision.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if decision exists, FALSE otherwise.
   */
  public static function hasDecision($submission_id) {
    return self::getDecision($submission_id) !== NULL;
  }

  /**
   * Get all decisions for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param string|null $decision_filter
   *   Optional filter: 'accept' or 'reject'.
   * @param string|null $presentation_type_filter
   *   Optional filter: 'poster', 'oral', 'plenary', 'other'.
   *
   * @return array
   *   Array of decision records.
   */
  public static function getConferenceDecisions($conference_id, $decision_filter = NULL, $presentation_type_filter = NULL) {
    $query = \Drupal::database()->select('avt_conference_abstract_decisions', 'd')
      ->fields('d')
      ->condition('conference_id', $conference_id);
    
    if ($decision_filter) {
      $query->condition('decision', $decision_filter);
    }
    
    if ($presentation_type_filter) {
      $query->condition('presentation_type', $presentation_type_filter);
    }
    
    $query->orderBy('created', 'DESC');
    
    return $query->execute()->fetchAll();
  }

  /**
   * Get decision statistics for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Array with counts:
   *   - total: Total decisions made
   *   - accepted: Number accepted
   *   - rejected: Number rejected
   *   - by_presentation_type: Array of counts per presentation type
   */
  public static function getDecisionStats($conference_id) {
    $database = \Drupal::database();
    
    // Get total counts by decision
    $results = $database->select('avt_conference_abstract_decisions', 'd')
      ->fields('d', ['decision'])
      ->condition('conference_id', $conference_id)
      ->execute()
      ->fetchAll();
    
    $stats = [
      'total' => count($results),
      'accepted' => 0,
      'rejected' => 0,
      'by_presentation_type' => [
        'poster' => 0,
        'oral' => 0,
        'plenary' => 0,
        'other' => 0,
      ],
    ];
    
    foreach ($results as $row) {
      if ($row->decision === 'accept') {
        $stats['accepted']++;
      } else {
        $stats['rejected']++;
      }
    }
    
    // Get presentation type breakdown for accepted
    $presentation_results = $database->select('avt_conference_abstract_decisions', 'd')
      ->fields('d', ['presentation_type'])
      ->condition('conference_id', $conference_id)
      ->condition('decision', 'accept')
      ->isNotNull('presentation_type')
      ->execute()
      ->fetchAll();
    
    foreach ($presentation_results as $row) {
      if (isset($stats['by_presentation_type'][$row->presentation_type])) {
        $stats['by_presentation_type'][$row->presentation_type]++;
      }
    }
    
    return $stats;
  }

  /**
   * Get presentation type labels.
   *
   * @return array
   *   Array of presentation type key => label pairs.
   */
  public static function getPresentationTypeLabels() {
    return [
      'poster' => 'Poster',
      'oral' => 'Oral Contributory',
      'plenary' => 'Plenary',
      'invited' => 'Invited',
      'keynote' => 'Keynote',
      'industry' => 'Industry',
      'outreach' => 'Outreach',
      'other' => 'Other',
    ];
  }

}
