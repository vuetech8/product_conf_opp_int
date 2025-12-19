<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Database\Connection;
use Drupal\avt_internship\Service\ReferenceApprovalService;

/**
 * Service for managing faculty supervision capacity.
 */
class FacultyCapacityService {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The reference approval service.
   *
   * @var \Drupal\avt_internship\Service\ReferenceApprovalService
   */
  protected $referenceApprovalService;

  /**
   * Constructs a FacultyCapacityService object.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager,
    Connection $database,
    ReferenceApprovalService $reference_approval_service
  ) {
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->database = $database;
    $this->referenceApprovalService = $reference_approval_service;
  }

  /**
   * Get faculty's current capacity status.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   *
   * @return array
   *   Array with capacity information:
   *   - current_count: Current number of students
   *   - max_allowed: Maximum students allowed
   *   - available_slots: Available capacity
   *   - is_full: Whether at maximum capacity
   *   - is_set: Whether faculty has set their current count
   */
  public function getCapacityStatus($faculty_uid) {
    $config = $this->configFactory->get('avt_internship.settings');
    $max_allowed = $config->get('max_students_per_faculty') ?: 6;
    
    $user = $this->entityTypeManager->getStorage('user')->load($faculty_uid);
    $current_count = NULL;
    
    if ($user && $user->hasField('field_current_student_under_me')) {
      $current_count = $user->get('field_current_student_under_me')->value;
    }
    
    $is_set = ($current_count !== NULL && $current_count !== '');
    $current_count = $is_set ? (int)$current_count : 0;
    $available_slots = $is_set ? max(0, $max_allowed - $current_count) : 0;
    
    return [
      'current_count' => $current_count,
      'max_allowed' => $max_allowed,
      'available_slots' => $available_slots,
      'is_full' => $is_set && ($current_count >= $max_allowed),
      'is_set' => $is_set,
    ];
  }

  /**
   * Check if faculty can accept N students.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param int $students_count
   *   Number of students to accept.
   *
   * @return array
   *   Array with:
   *   - can_accept: TRUE if can accept, FALSE otherwise
   *   - reason: Error message if cannot accept
   *   - available_slots: Number of available slots
   */
  public function canAcceptStudents($faculty_uid, $students_count) {
    $capacity = $this->getCapacityStatus($faculty_uid);
    
    if (!$capacity['is_set']) {
      return [
        'can_accept' => FALSE,
        'reason' => 'Please update your current student count on the dashboard before accepting applications',
        'available_slots' => 0,
      ];
    }
    
    if ($capacity['is_full']) {
      return [
        'can_accept' => FALSE,
        'reason' => sprintf('You have reached maximum capacity (%d/%d students)', 
          $capacity['current_count'], 
          $capacity['max_allowed']
        ),
        'available_slots' => 0,
      ];
    }
    
    if ($students_count > $capacity['available_slots']) {
      return [
        'can_accept' => FALSE,
        'reason' => sprintf('Insufficient capacity: You can only accept %d student(s), but this requires %d (Current: %d/%d)', 
          $capacity['available_slots'],
          $students_count,
          $capacity['current_count'], 
          $capacity['max_allowed']
        ),
        'available_slots' => $capacity['available_slots'],
      ];
    }
    
    return [
      'can_accept' => TRUE,
      'reason' => '',
      'available_slots' => $capacity['available_slots'],
    ];
  }

  /**
   * Check if faculty can review a specific submission.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array with:
   *   - can_review: TRUE if can review
   *   - reason: Reason if cannot review
   *   - blocking_type: Type of block (capacity/reference/already_reviewed/none)
   *   - students_required: Number of students required
   *   - available_slots: Available capacity slots
   */
  public function canReviewSubmission($faculty_uid, $submission_id, $webform_id = NULL) {
    // Load submission to get students_required
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($submission_id);
    
    if (!$submission) {
      return [
        'can_review' => FALSE,
        'reason' => 'Submission not found',
        'blocking_type' => 'error',
        'students_required' => 0,
        'available_slots' => 0,
      ];
    }
    
    $data = $submission->getData();
    $students_required = isset($data['students_required']) ? (int)$data['students_required'] : 1;
    
    if (!$webform_id) {
      $webform_id = $submission->getWebform()->id();
    }
    
    // Check if already reviewed
    $has_reviewed = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->countQuery()
      ->execute()
      ->fetchField();
    
    if ($has_reviewed > 0) {
      return [
        'can_review' => FALSE,
        'reason' => 'You have already reviewed this application',
        'blocking_type' => 'already_reviewed',
        'students_required' => $students_required,
        'available_slots' => 0,
      ];
    }
    
    // Check reference approvals if enabled
    if ($this->referenceApprovalService->webformHasReferenceApproval($webform_id)) {
      $approval_status = $this->referenceApprovalService->getSubmissionApprovalStatus($submission_id, $webform_id);
      
      if (!$approval_status['all_approved']) {
        return [
          'can_review' => FALSE,
          'reason' => 'Waiting for reference approvals to be completed',
          'blocking_type' => 'reference',
          'students_required' => $students_required,
          'available_slots' => 0,
        ];
      }
    }
    
    // Check capacity
    $capacity_check = $this->canAcceptStudents($faculty_uid, $students_required);
    
    if (!$capacity_check['can_accept']) {
      return [
        'can_review' => FALSE,
        'reason' => $capacity_check['reason'],
        'blocking_type' => 'capacity',
        'students_required' => $students_required,
        'available_slots' => $capacity_check['available_slots'],
      ];
    }
    
    // All checks passed
    return [
      'can_review' => TRUE,
      'reason' => '',
      'blocking_type' => 'none',
      'students_required' => $students_required,
      'available_slots' => $capacity_check['available_slots'],
    ];
  }

  /**
   * Validate review action (when faculty submits review form).
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param array $submission_data
   *   The webform submission data.
   * @param string $action
   *   The review action (accept/reject/etc).
   *
   * @return array
   *   Array with:
   *   - valid: TRUE if valid
   *   - error_message: Error message if invalid
   *   - available_slots: Available slots
   */
  public function validateReviewAction($faculty_uid, $submission_data, $action) {
    // Only validate capacity for 'accept' actions
    if ($action !== 'accept') {
      return [
        'valid' => TRUE,
        'error_message' => '',
        'available_slots' => 0,
      ];
    }
    
    $students_required = isset($submission_data['students_required']) ? (int)$submission_data['students_required'] : 1;
    $capacity_check = $this->canAcceptStudents($faculty_uid, $students_required);
    
    if (!$capacity_check['can_accept']) {
      return [
        'valid' => FALSE,
        'error_message' => sprintf('Cannot accept: %s', $capacity_check['reason']),
        'available_slots' => $capacity_check['available_slots'],
      ];
    }
    
    return [
      'valid' => TRUE,
      'error_message' => '',
      'available_slots' => $capacity_check['available_slots'],
    ];
  }

  /**
   * Build capacity alert HTML for display.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param int $students_required
   *   Number of students required.
   *
   * @return string
   *   HTML markup for capacity alert.
   */
  public function buildCapacityAlert($faculty_uid, $students_required = 0) {
    $capacity = $this->getCapacityStatus($faculty_uid);
    
    if (!$capacity['is_set']) {
      return '<div class="alert alert-warning mb-3">
        <i class="fas fa-exclamation-triangle"></i> <strong>Student Count Not Set:</strong>
        Please update your current student count on the faculty dashboard before reviewing applications.
      </div>';
    }
    
    if ($students_required > 0) {
      $capacity_check = $this->canAcceptStudents($faculty_uid, $students_required);
      
      if (!$capacity_check['can_accept']) {
        return '<div class="alert alert-danger mb-3">
          <i class="fas fa-exclamation-triangle"></i> <strong>Cannot Accept This Application:</strong><br>
          This application requires <strong>' . $students_required . ' student(s)</strong>.<br>
          ' . htmlspecialchars($capacity_check['reason']) . '
        </div>';
      }
      
      return '<div class="alert alert-info mb-3">
        <i class="fas fa-info-circle"></i> <strong>Capacity Check:</strong>
        This application requires <strong>' . $students_required . ' student(s)</strong>.<br>
        Your available capacity: <strong>' . $capacity['available_slots'] . ' slot(s)</strong>
        (Current: ' . $capacity['current_count'] . '/' . $capacity['max_allowed'] . ')
      </div>';
    }
    
    // General capacity display
    $alert_class = $capacity['is_full'] ? 'alert-warning' : 'alert-info';
    $icon = $capacity['is_full'] ? 'fa-exclamation-triangle' : 'fa-info-circle';
    
    return '<div class="alert ' . $alert_class . ' mb-3">
      <i class="fas ' . $icon . '"></i> <strong>Your Capacity:</strong>
      Current: <strong>' . $capacity['current_count'] . '/' . $capacity['max_allowed'] . ' students</strong> | 
      Available: <strong>' . $capacity['available_slots'] . ' slot(s)</strong>
    </div>';
  }

}
