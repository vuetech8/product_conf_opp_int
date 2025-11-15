<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Session\AccountInterface;

/**
 * Service for checking internship-related permissions.
 */
class InternshipPermissionChecker {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $currentUser;

  /**
   * The role manager service.
   *
   * @var \Drupal\avt_internship\Service\InternshipRoleManager
   */
  protected InternshipRoleManager $roleManager;

  /**
   * Constructs a new InternshipPermissionChecker.
   *
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\avt_internship\Service\InternshipRoleManager $role_manager
   *   The role manager service.
   */
  public function __construct(
    AccountInterface $current_user,
    InternshipRoleManager $role_manager
  ) {
    $this->currentUser = $current_user;
    $this->roleManager = $role_manager;
  }

  /**
   * Check if current user can view application.
   *
   * @param int $application_id
   *   The application node ID.
   *
   * @return bool
   *   TRUE if user can view the application.
   */
  public function canViewApplication(int $application_id): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    switch ($primary_role) {
      case 'admin':
      case 'coordinator':
      case 'dean_sa':
        return TRUE;

      case 'faculty':
        return $this->isFacultyAssignedToApplication($application_id);

      case 'student':
        return $this->isUserOwnerOfApplication($application_id);

      default:
        return FALSE;
    }
  }

  /**
   * Check if current user can edit application.
   *
   * @param int $application_id
   *   The application node ID.
   *
   * @return bool
   *   TRUE if user can edit the application.
   */
  public function canEditApplication(int $application_id): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    switch ($primary_role) {
      case 'admin':
      case 'coordinator':
        return TRUE;

      case 'faculty':
        return $this->isFacultyAssignedToApplication($application_id);

      case 'student':
        return $this->isUserOwnerOfApplication($application_id) && 
               $this->isApplicationEditable($application_id);

      default:
        return FALSE;
    }
  }

  /**
   * Check if current user can approve application.
   *
   * @param int $application_id
   *   The application node ID.
   *
   * @return bool
   *   TRUE if user can approve the application.
   */
  public function canApproveApplication(int $application_id): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    return in_array($primary_role, ['admin', 'coordinator', 'dean_sa', 'faculty']);
  }

  /**
   * Check if current user can create topics.
   *
   * @return bool
   *   TRUE if user can create topics.
   */
  public function canCreateTopics(): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    return in_array($primary_role, ['admin', 'coordinator', 'faculty']);
  }

  /**
   * Check if current user can edit topic.
   *
   * @param int $topic_id
   *   The topic node ID.
   *
   * @return bool
   *   TRUE if user can edit the topic.
   */
  public function canEditTopic(int $topic_id): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    switch ($primary_role) {
      case 'admin':
      case 'coordinator':
        return TRUE;

      case 'faculty':
        return $this->isUserOwnerOfTopic($topic_id);

      default:
        return FALSE;
    }
  }

  /**
   * Check if current user can send notifications.
   *
   * @return bool
   *   TRUE if user can send notifications.
   */
  public function canSendNotifications(): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    return in_array($primary_role, ['admin', 'coordinator', 'faculty']);
  }

  /**
   * Check if current user can access statistics.
   *
   * @param string $level
   *   Level of statistics (basic, detailed, full).
   *
   * @return bool
   *   TRUE if user can access statistics.
   */
  public function canAccessStatistics(string $level = 'basic'): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    switch ($level) {
      case 'full':
        return in_array($primary_role, ['admin', 'coordinator']);

      case 'detailed':
        return in_array($primary_role, ['admin', 'coordinator', 'dean_sa']);

      case 'basic':
      default:
        return in_array($primary_role, ['admin', 'coordinator', 'dean_sa', 'faculty']);
    }
  }

  /**
   * Check if current user can manage users.
   *
   * @return bool
   *   TRUE if user can manage users.
   */
  public function canManageUsers(): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    return in_array($primary_role, ['admin', 'coordinator']);
  }

  /**
   * Check if current user can access reports.
   *
   * @return bool
   *   TRUE if user can access reports.
   */
  public function canAccessReports(): bool {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    return in_array($primary_role, ['admin', 'coordinator', 'dean_sa']);
  }

  /**
   * Check if faculty is assigned to specific application.
   *
   * @param int $application_id
   *   The application node ID.
   *
   * @return bool
   *   TRUE if faculty is assigned to the application.
   */
  protected function isFacultyAssignedToApplication(int $application_id): bool {
    // This would need to check actual field values
    // For now, return true for all faculty to view all applications
    // TODO: Implement based on actual field structure
    return TRUE;
  }

  /**
   * Check if current user owns the application.
   *
   * @param int $application_id
   *   The application node ID.
   *
   * @return bool
   *   TRUE if user owns the application.
   */
  protected function isUserOwnerOfApplication(int $application_id): bool {
    try {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($application_id);
      if ($node && $node->bundle() === 'internship_application') {
        return $node->getOwnerId() == $this->currentUser->id();
      }
    }
    catch (\Exception $e) {
      // Log error and deny access
    }

    return FALSE;
  }

  /**
   * Check if current user owns the topic.
   *
   * @param int $topic_id
   *   The topic node ID.
   *
   * @return bool
   *   TRUE if user owns the topic.
   */
  protected function isUserOwnerOfTopic(int $topic_id): bool {
    try {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($topic_id);
      if ($node && $node->bundle() === 'internship_topic') {
        return $node->getOwnerId() == $this->currentUser->id();
      }
    }
    catch (\Exception $e) {
      // Log error and deny access
    }

    return FALSE;
  }

  /**
   * Check if application is still editable by student.
   *
   * @param int $application_id
   *   The application node ID.
   *
   * @return bool
   *   TRUE if application is editable.
   */
  protected function isApplicationEditable(int $application_id): bool {
    try {
      $node = \Drupal::entityTypeManager()->getStorage('node')->load($application_id);
      if ($node && $node->hasField('field_application_status')) {
        $status = $node->get('field_application_status')->value;
        // Students can edit applications that are submitted or under_review
        return in_array($status, ['submitted', 'under_review']);
      }
    }
    catch (\Exception $e) {
      // Log error and deny access
    }

    return FALSE;
  }

  /**
   * Get accessible application states for current user.
   *
   * @return array
   *   Array of accessible application states.
   */
  public function getAccessibleApplicationStates(): array {
    $primary_role = $this->roleManager->getPrimaryInternshipRole();

    $all_states = [
      'submitted',
      'under_review',
      'approved',
      'rejected',
      'joined',
      'completed',
      'withdrawn'
    ];

    switch ($primary_role) {
      case 'admin':
      case 'coordinator':
        return $all_states;

      case 'dean_sa':
        return ['submitted', 'under_review', 'approved', 'joined', 'completed'];

      case 'faculty':
        return ['submitted', 'under_review', 'approved', 'rejected', 'joined', 'completed'];

      case 'student':
        return ['submitted', 'under_review', 'approved', 'rejected', 'joined', 'completed', 'withdrawn'];

      default:
        return [];
    }
  }

}