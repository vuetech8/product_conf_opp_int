<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;
use Drupal\node\Entity\Node;

/**
 * Service for determining faculty access to student submissions.
 * 
 * This service handles the complex logic of determining which submissions
 * a faculty member should be able to view and review based on:
 * 1. Webform access settings (Access tab configuration)
 * 2. Topic selection (student selected faculty's topics)
 * 3. Direct supervisor assignment (faculty_supervisor field)
 */
class FacultySubmissionAccessService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs a FacultySubmissionAccessService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Get all accessible webforms for a faculty member with submission counts.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array of webforms with counts: [
   *     'webform_id' => [
   *       'webform' => Webform object,
   *       'title' => webform title,
   *       'total_submissions' => total count of accessible submissions,
   *       'pending_review' => count of submissions pending faculty review,
   *       'reviewed' => count of reviewed submissions,
   *     ]
   *   ]
   */
  public function getFacultyAccessibleWebforms(int $faculty_uid): array {
    $faculty_user = User::load($faculty_uid);
    if (!$faculty_user) {
      return [];
    }

    $accessible_webforms = [];
    $webforms = $this->entityTypeManager->getStorage('webform')->loadMultiple();

    foreach ($webforms as $webform_id => $webform) {
      // Skip template webforms
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }

      // Check if faculty has access through webform settings
      $has_webform_access = $this->checkWebformAccess($webform, $faculty_user);

      // Get submissions accessible to this faculty
      $submissions = $this->getFacultyAccessibleSubmissions($faculty_uid, $webform_id);

      // Only include webforms where faculty has access OR has accessible submissions
      if ($has_webform_access || !empty($submissions)) {
        $pending_count = 0;
        $reviewed_count = 0;

        foreach ($submissions as $submission) {
          $data = $submission->getData();
          $status = $data['faculty_review_status'] ?? '';
          
          if (empty($status) || $status === 'pending') {
            $pending_count++;
          } else {
            $reviewed_count++;
          }
        }

        $accessible_webforms[$webform_id] = [
          'webform' => $webform,
          'title' => $webform->label(),
          'total_submissions' => count($submissions),
          'pending_review' => $pending_count,
          'reviewed' => $reviewed_count,
          'has_direct_access' => $has_webform_access,
        ];
      }
    }

    return $accessible_webforms;
  }

  /**
   * Get all submissions accessible to a faculty member for a specific webform.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array of accessible WebformSubmission objects.
   */
  public function getFacultyAccessibleSubmissions(int $faculty_uid, string $webform_id): array {
    $faculty_user = User::load($faculty_uid);
    if (!$faculty_user) {
      return [];
    }

    $webform = Webform::load($webform_id);
    if (!$webform) {
      return [];
    }

    // Get all submissions for this webform
    $query = $this->entityTypeManager->getStorage('webform_submission')
      ->getQuery()
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    
    $submission_ids = $query->execute();
    
    if (empty($submission_ids)) {
      return [];
    }

    $all_submissions = $this->entityTypeManager->getStorage('webform_submission')
      ->loadMultiple($submission_ids);

    // Check if faculty has direct webform access
    $has_webform_access = $this->checkWebformAccess($webform, $faculty_user);

    // If faculty has direct access to webform, return all submissions
    if ($has_webform_access) {
      return $all_submissions;
    }

    // Otherwise, filter submissions based on topic selection and supervisor assignment
    $accessible_submissions = [];

    foreach ($all_submissions as $submission) {
      if ($this->canFacultyAccessSubmission($faculty_uid, $submission)) {
        $accessible_submissions[$submission->id()] = $submission;
      }
    }

    return $accessible_submissions;
  }

  /**
   * Check if a faculty member can access a specific submission.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param \Drupal\webform\Entity\WebformSubmission $submission
   *   The webform submission.
   *
   * @return bool
   *   TRUE if faculty can access the submission.
   */
  public function canFacultyAccessSubmission(int $faculty_uid, WebformSubmission $submission): bool {
    $faculty_user = User::load($faculty_uid);
    if (!$faculty_user) {
      return FALSE;
    }

    $webform = $submission->getWebform();

    // Condition 1: Check webform access settings
    if ($this->checkWebformAccess($webform, $faculty_user)) {
      return TRUE;
    }

    $data = $submission->getData();

    // Condition 2: Check if faculty is assigned as supervisor
    if ($this->isFacultySupervisor($faculty_uid, $data)) {
      return TRUE;
    }

    // Condition 3: Check if student selected faculty's topics
    if ($this->hasStudentSelectedFacultyTopics($faculty_uid, $data)) {
      return TRUE;
    }

    return FALSE;
  }

  /**
   * Check if faculty has access through webform settings.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform.
   * @param \Drupal\user\Entity\User $faculty_user
   *   The faculty user.
   *
   * @return bool
   *   TRUE if faculty has access through webform settings.
   */
  protected function checkWebformAccess(Webform $webform, User $faculty_user): bool {
    // Check if webform has specific access settings
    $access_rules = $webform->getAccessRules();
    
    // Check ONLY roles and users explicitly configured in webform
    // Do NOT use Drupal's access() method as it uses OR logic with permissions
    
    // Check if no roles or users are configured
    if (empty($access_rules['view_any']['roles']) && 
        empty($access_rules['view_any']['users'])) {
      return FALSE;
    }

    // Check if user has any of the allowed roles
    if (!empty($access_rules['view_any']['roles'])) {
      $user_roles = $faculty_user->getRoles();
      $allowed_roles = $access_rules['view_any']['roles'];
      $matching_roles = array_intersect($user_roles, $allowed_roles);
      
      if (!empty($matching_roles)) {
        return TRUE;
      }
    }
    
    // Check if user is explicitly listed
    if (!empty($access_rules['view_any']['users'])) {
      if (in_array($faculty_user->id(), $access_rules['view_any']['users'])) {
        return TRUE;
      }
    }
    
    // No role or user match found
    return FALSE;
  }

  /**
   * Check if faculty is assigned as supervisor in submission.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param array $submission_data
   *   The submission data array.
   *
   * @return bool
   *   TRUE if faculty is the assigned supervisor.
   */
  protected function isFacultySupervisor(int $faculty_uid, array $submission_data): bool {
    // Check for faculty_supervisor field (machine name)
    if (isset($submission_data['faculty_supervisor'])) {
      $supervisor_value = $submission_data['faculty_supervisor'];
      
      // Handle different formats
      if (is_array($supervisor_value)) {
        return in_array($faculty_uid, $supervisor_value);
      } elseif (is_numeric($supervisor_value)) {
        return (int)$supervisor_value === $faculty_uid;
      } elseif (is_string($supervisor_value)) {
        // Might be email or username
        $faculty_user = User::load($faculty_uid);
        if ($faculty_user) {
          return $supervisor_value === $faculty_user->getEmail() || 
                 $supervisor_value === $faculty_user->getAccountName();
        }
      }
    }

    // Also check for other possible supervisor field names
    $supervisor_fields = [
      'supervisor',
      'faculty_supervisor_email',
      'supervisor_email',
      'assigned_supervisor',
      'preferred_supervisor',
    ];

    foreach ($supervisor_fields as $field) {
      if (isset($submission_data[$field])) {
        $value = $submission_data[$field];
        $faculty_user = User::load($faculty_uid);
        
        if ($faculty_user) {
          if (is_array($value) && in_array($faculty_user->getEmail(), $value)) {
            return TRUE;
          } elseif ($value === $faculty_user->getEmail() || 
                    $value === $faculty_user->getAccountName() ||
                    (is_numeric($value) && (int)$value === $faculty_uid)) {
            return TRUE;
          }
        }
      }
    }

    return FALSE;
  }

  /**
   * Check if student selected any of faculty's topics.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param array $submission_data
   *   The submission data array.
   *
   * @return bool
   *   TRUE if student selected faculty's topics.
   */
  protected function hasStudentSelectedFacultyTopics(int $faculty_uid, array $submission_data): bool {
    // Get faculty's topics
    $faculty_topics = $this->getFacultyTopics($faculty_uid);
    
    if (empty($faculty_topics)) {
      return FALSE;
    }

    // Check for topic selection fields in submission
    $topic_fields = [
      'topic_choice_1',
      'topic_choice_2', 
      'topic_choice_3',
      'preferred_topic_1',
      'preferred_topic_2',
      'preferred_topic_3',
      'research_topic_1',
      'research_topic_2',
      'research_topic_3',
      'selected_topics',
      'topic_preferences',
    ];

    foreach ($topic_fields as $field) {
      if (isset($submission_data[$field]) && !empty($submission_data[$field])) {
        $selected_value = $submission_data[$field];
        
        // Handle array of topics
        if (is_array($selected_value)) {
          foreach ($selected_value as $value) {
            if ($this->matchesTopicValue($value, $faculty_topics)) {
              return TRUE;
            }
          }
        } else {
          // Single topic selection
          if ($this->matchesTopicValue($selected_value, $faculty_topics)) {
            return TRUE;
          }
        }
      }
    }

    return FALSE;
  }

  /**
   * Check if a topic value matches any faculty topics.
   *
   * @param mixed $value
   *   The topic value from submission.
   * @param array $faculty_topics
   *   Array of faculty topic nodes.
   *
   * @return bool
   *   TRUE if value matches a faculty topic.
   */
  protected function matchesTopicValue($value, array $faculty_topics): bool {
    foreach ($faculty_topics as $topic) {
      // Check by node ID
      if (is_numeric($value) && (int)$value === (int)$topic->id()) {
        return TRUE;
      }
      
      // Check by topic title
      if (is_string($value) && $value === $topic->getTitle()) {
        return TRUE;
      }
      
      // Check by topic code
      if ($topic->hasField('field_topic_code') && !$topic->get('field_topic_code')->isEmpty()) {
        $topic_code = $topic->get('field_topic_code')->value;
        if ($value === $topic_code) {
          return TRUE;
        }
      }
    }

    return FALSE;
  }

  /**
   * Get all topics created by a faculty member.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array of topic node objects.
   */
  protected function getFacultyTopics(int $faculty_uid): array {
    $query = $this->entityTypeManager->getStorage('node')
      ->getQuery()
      ->condition('type', 'internship_topic')
      ->condition('uid', $faculty_uid)
      ->condition('status', 1) // Only published topics
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

  /**
   * Get detailed access information for a submission.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param \Drupal\webform\Entity\WebformSubmission $submission
   *   The webform submission.
   *
   * @return array
   *   Array containing access details: [
   *     'has_access' => bool,
   *     'access_reasons' => array of reasons,
   *     'matched_topics' => array of matched topics,
   *   ]
   */
  public function getSubmissionAccessDetails(int $faculty_uid, WebformSubmission $submission): array {
    $details = [
      'has_access' => FALSE,
      'access_reasons' => [],
      'matched_topics' => [],
    ];

    $faculty_user = User::load($faculty_uid);
    if (!$faculty_user) {
      return $details;
    }

    $webform = $submission->getWebform();
    $data = $submission->getData();

    // Check webform access
    if ($this->checkWebformAccess($webform, $faculty_user)) {
      $details['has_access'] = TRUE;
      $details['access_reasons'][] = 'Direct webform access (configured in Access settings)';
    }

    // Check supervisor assignment
    if ($this->isFacultySupervisor($faculty_uid, $data)) {
      $details['has_access'] = TRUE;
      $details['access_reasons'][] = 'Assigned as faculty supervisor';
    }

    // Check topic selection
    if ($this->hasStudentSelectedFacultyTopics($faculty_uid, $data)) {
      $details['has_access'] = TRUE;
      $details['access_reasons'][] = 'Student selected your research topic(s)';
      
      // Get matched topics
      $faculty_topics = $this->getFacultyTopics($faculty_uid);
      $topic_fields = [
        'topic_choice_1', 'topic_choice_2', 'topic_choice_3',
        'preferred_topic_1', 'preferred_topic_2', 'preferred_topic_3',
      ];

      foreach ($topic_fields as $field) {
        if (isset($data[$field])) {
          foreach ($faculty_topics as $topic) {
            if ($this->matchesTopicValue($data[$field], [$topic])) {
              $details['matched_topics'][] = [
                'field' => $field,
                'topic_title' => $topic->getTitle(),
                'topic_id' => $topic->id(),
              ];
            }
          }
        }
      }
    }

    return $details;
  }

  /**
   * Get statistics for faculty dashboard.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array of statistics.
   */
  public function getFacultyStatistics(int $faculty_uid): array {
    $webforms = $this->getFacultyAccessibleWebforms($faculty_uid);
    
    $stats = [
      'total_webforms' => count($webforms),
      'total_submissions' => 0,
      'pending_review' => 0,
      'reviewed' => 0,
      'by_webform' => [],
    ];

    foreach ($webforms as $webform_id => $info) {
      $stats['total_submissions'] += $info['total_submissions'];
      $stats['pending_review'] += $info['pending_review'];
      $stats['reviewed'] += $info['reviewed'];
      
      $stats['by_webform'][$webform_id] = [
        'title' => $info['title'],
        'submissions' => $info['total_submissions'],
        'pending' => $info['pending_review'],
        'reviewed' => $info['reviewed'],
      ];
    }

    return $stats;
  }

}
