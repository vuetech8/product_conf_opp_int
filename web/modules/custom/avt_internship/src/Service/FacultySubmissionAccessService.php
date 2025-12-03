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
   * The multi-preference review service.
   *
   * @var \Drupal\avt_internship\Service\MultiPreferenceReviewService
   */
  protected MultiPreferenceReviewService $multiPreferenceService;

  /**
   * Constructs a FacultySubmissionAccessService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\avt_internship\Service\MultiPreferenceReviewService $multi_preference_service
   *   The multi-preference review service.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    MultiPreferenceReviewService $multi_preference_service
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->multiPreferenceService = $multi_preference_service;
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
          // Check review status from custom table
          $has_reviewed = $this->multiPreferenceService->hasReviewed(
            $submission->id(),
            $faculty_uid
          );
          
          if ($has_reviewed) {
            $reviewed_count++;
          } else {
            $pending_count++;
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

    // Condition 2: Check if faculty is assigned as supervisor (with smart detection)
    if ($this->isFacultySupervisor($faculty_uid, $data, $webform)) {
      return TRUE;
    }

    // Condition 3: Check if student selected faculty's topics (with smart detection)
    if ($this->hasStudentSelectedFacultyTopics($faculty_uid, $data, $webform)) {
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
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform object (optional, for smart detection).
   *
   * @return bool
   *   TRUE if faculty is the assigned supervisor.
   */
  protected function isFacultySupervisor(int $faculty_uid, array $submission_data, Webform $webform = NULL): bool {
    $faculty_user = User::load($faculty_uid);
    if (!$faculty_user) {
      return FALSE;
    }

    // Get supervisor fields using smart detection (manual checkboxes + auto-detection)
    $supervisor_fields = [];
    if ($webform) {
      $supervisor_fields = $this->getWebformSupervisorFields($webform);
    }
    
    // If no fields detected, cannot determine supervisor assignment
    if (empty($supervisor_fields)) {
      return FALSE;
    }

    // Check all potential supervisor fields
    foreach ($supervisor_fields as $field) {
      if (isset($submission_data[$field]) && !empty($submission_data[$field])) {
        $value = $submission_data[$field];
        
        // Handle different value formats
        if (is_array($value)) {
          // Array of user IDs or emails
          if (in_array($faculty_uid, $value) || 
              in_array($faculty_user->getEmail(), $value) ||
              in_array($faculty_user->getAccountName(), $value)) {
            return TRUE;
          }
        } elseif (is_numeric($value)) {
          // User ID
          if ((int)$value === $faculty_uid) {
            return TRUE;
          }
        } elseif (is_string($value)) {
          // Email or username
          if ($value === $faculty_user->getEmail() || 
              $value === $faculty_user->getAccountName()) {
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
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform object (optional, for smart detection).
   *
   * @return bool
   *   TRUE if student selected faculty's topics.
   */
  protected function hasStudentSelectedFacultyTopics(int $faculty_uid, array $submission_data, Webform $webform = NULL): bool {
    // Get faculty's topics
    $faculty_topics = $this->getFacultyTopics($faculty_uid);
    
    if (empty($faculty_topics)) {
      return FALSE;
    }

    // Get topic fields using smart detection (manual checkboxes + auto-detection)
    $topic_fields = [];
    if ($webform) {
      $topic_fields = $this->getWebformTopicFields($webform);
    }
    
    // If no fields detected, cannot determine topic selection
    if (empty($topic_fields)) {
      return FALSE;
    }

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
   * Get all topics created by or assigned to a faculty member.
   *
   * This method returns topics where faculty is either:
   * 1. The author (uid field)
   * 2. The assigned supervisor (field_faculty_supervisor field)
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array of topic node objects.
   */
  protected function getFacultyTopics(int $faculty_uid): array {
    // Query topics where faculty is the author
    $query1 = $this->entityTypeManager->getStorage('node')
      ->getQuery()
      ->condition('type', 'internship_topic')
      ->condition('uid', $faculty_uid)
      ->condition('status', 1) // Only published topics
      ->accessCheck(FALSE);
    
    $nids1 = $query1->execute();
    
    // Query topics where faculty is assigned via field_faculty_supervisor
    $query2 = $this->entityTypeManager->getStorage('node')
      ->getQuery()
      ->condition('type', 'internship_topic')
      ->condition('field_faculty_supervisor', $faculty_uid)
      ->condition('status', 1) // Only published topics
      ->accessCheck(FALSE);
    
    $nids2 = $query2->execute();
    
    // Merge and deduplicate
    $all_nids = array_unique(array_merge($nids1, $nids2));
    
    if (empty($all_nids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('node')->loadMultiple($all_nids);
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

    // Check supervisor assignment (with smart detection)
    if ($this->isFacultySupervisor($faculty_uid, $data, $webform)) {
      $details['has_access'] = TRUE;
      $details['access_reasons'][] = 'Assigned as faculty supervisor';
      
      // Add detected supervisor field names for transparency
      $supervisor_fields = $this->getWebformSupervisorFields($webform);
      if (!empty($supervisor_fields)) {
        $details['supervisor_fields_detected'] = $supervisor_fields;
      }
    }

    // Check topic selection (with smart detection)
    if ($this->hasStudentSelectedFacultyTopics($faculty_uid, $data, $webform)) {
      $details['has_access'] = TRUE;
      $details['access_reasons'][] = 'Student selected your research topic(s)';
      
      // Get matched topics
      $faculty_topics = $this->getFacultyTopics($faculty_uid);
      $topic_fields = $this->getWebformTopicFields($webform);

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
      
      // Add detected topic field names for transparency
      if (!empty($topic_fields)) {
        $details['topic_fields_detected'] = $topic_fields;
      }
    }

    return $details;
  }

  /**
   * Get topic preference field names from a webform.
   * 
   * First checks for manually marked fields (via checkboxes in field settings),
   * then falls back to automatic detection by analyzing field structure.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform to analyze.
   *
   * @return array
   *   Array of field machine names that are topic references.
   */
  protected function getWebformTopicFields(Webform $webform): array {
    $topic_fields = [];
    $elements = $webform->getElementsDecoded();
    
    // First: Check for manually marked fields
    $this->findManuallyMarkedTopicFields($elements, $topic_fields);
    
    // Fallback: If no manual markings, use automatic detection
    if (empty($topic_fields)) {
      $this->findTopicFieldsRecursive($elements, $topic_fields);
    }
    
    return $topic_fields;
  }

  /**
   * Find manually marked topic preference fields.
   *
   * @param array $elements
   *   The webform elements array.
   * @param array &$topic_fields
   *   Reference to array to collect field names.
   * @param string $parent_key
   *   Parent key for nested elements.
   */
  protected function findManuallyMarkedTopicFields(array $elements, array &$topic_fields, string $parent_key = ''): void {
    foreach ($elements as $key => $element) {
      // Skip special keys that start with #
      if (strpos($key, '#') === 0) {
        continue;
      }
      
      // Check if this field is manually marked as topic field
      if (isset($element['#faculty_topic_field']) && $element['#faculty_topic_field'] === TRUE) {
        $topic_fields[] = $key;
      }
      
      // Recursively check nested elements
      if (is_array($element)) {
        $field_key = $parent_key ? $parent_key . '_' . $key : $key;
        $this->findManuallyMarkedTopicFields($element, $topic_fields, $field_key);
      }
    }
  }

  /**
   * Find manually marked supervisor fields.
   *
   * @param array $elements
   *   The webform elements array.
   * @param array &$supervisor_fields
   *   Reference to array to collect field names.
   * @param string $parent_key
   *   Parent key for nested elements.
   */
  protected function findManuallyMarkedSupervisorFields(array $elements, array &$supervisor_fields, string $parent_key = ''): void {
    foreach ($elements as $key => $element) {
      // Skip special keys that start with #
      if (strpos($key, '#') === 0) {
        continue;
      }
      
      // Check if this field is manually marked as supervisor field
      if (isset($element['#faculty_supervisor_field']) && $element['#faculty_supervisor_field'] === TRUE) {
        $supervisor_fields[] = $key;
      }
      
      // Recursively check nested elements
      if (is_array($element)) {
        $field_key = $parent_key ? $parent_key . '_' . $key : $key;
        $this->findManuallyMarkedSupervisorFields($element, $supervisor_fields, $field_key);
      }
    }
  }

  /**
   * Recursively find topic reference fields in webform elements (automatic detection).
   *
   * @param array $elements
   *   The webform elements array.
   * @param array &$topic_fields
   *   Reference to array to collect field names.
   * @param string $parent_key
   *   Parent key for nested elements.
   */
  protected function findTopicFieldsRecursive(array $elements, array &$topic_fields, string $parent_key = ''): void {
    foreach ($elements as $key => $element) {
      // Skip special keys that start with #
      if (strpos($key, '#') === 0) {
        continue;
      }
      
      $field_key = $parent_key ? $parent_key . '_' . $key : $key;
      
      // Check if this is an entity reference field targeting internship_topic
      if (isset($element['#type'])) {
        $type = $element['#type'];
        
        // Check for entity reference fields
        if (in_array($type, ['webform_entity_select', 'entity_autocomplete', 'entity_reference'])) {
          if (isset($element['#target_type']) && $element['#target_type'] === 'node') {
            // Check if it's filtering for internship_topic
            if (isset($element['#selection_settings']['target_bundles']['internship_topic']) ||
                isset($element['#selection_settings']['view'])) {
              $topic_fields[] = $key;
            }
          }
        }
      }
      
      // Recursively check nested elements
      if (is_array($element)) {
        $this->findTopicFieldsRecursive($element, $topic_fields, $field_key);
      }
    }
  }

  /**
   * Get faculty supervisor field names from a webform.
   * 
   * First checks for manually marked fields (via checkboxes in field settings),
   * then falls back to automatic detection by analyzing field structure.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform to analyze.
   *
   * @return array
   *   Array of field machine names that are faculty references.
   */
  protected function getWebformSupervisorFields(Webform $webform): array {
    $supervisor_fields = [];
    $elements = $webform->getElementsDecoded();
    
    // First: Check for manually marked fields
    $this->findManuallyMarkedSupervisorFields($elements, $supervisor_fields);
    
    // Fallback: If no manual markings, use automatic detection
    if (empty($supervisor_fields)) {
      $this->findSupervisorFieldsRecursive($elements, $supervisor_fields);
    }
    
    return $supervisor_fields;
  }

  /**
   * Recursively find faculty supervisor reference fields in webform elements.
   *
   * @param array $elements
   *   The webform elements array.
   * @param array &$supervisor_fields
   *   Reference to array to collect field names.
   * @param string $parent_key
   *   Parent key for nested elements.
   */
  protected function findSupervisorFieldsRecursive(array $elements, array &$supervisor_fields, string $parent_key = ''): void {
    foreach ($elements as $key => $element) {
      // Skip special keys that start with #
      if (strpos($key, '#') === 0) {
        continue;
      }
      
      $field_key = $parent_key ? $parent_key . '_' . $key : $key;
      
      // Check if this is a user reference field
      if (isset($element['#type'])) {
        $type = $element['#type'];
        
        // Check for entity reference fields targeting users
        if (in_array($type, ['webform_entity_select', 'entity_autocomplete', 'entity_reference'])) {
          if (isset($element['#target_type']) && $element['#target_type'] === 'user') {
            // Check if it's filtering for faculty role
            if (isset($element['#selection_settings']['filter']['role']['faculty']) ||
                isset($element['#selection_settings']['include_anonymous']) ||
                // Also match by common field name patterns
                preg_match('/(faculty|supervisor|assigned)/i', $key)) {
              $supervisor_fields[] = $key;
            }
          }
        }
      }
      
      // Recursively check nested elements
      if (is_array($element)) {
        $this->findSupervisorFieldsRecursive($element, $supervisor_fields, $field_key);
      }
    }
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
