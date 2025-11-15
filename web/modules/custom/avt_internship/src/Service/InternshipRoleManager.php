<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\user\Entity\User;

/**
 * Service for managing internship-related user roles and permissions.
 */
class InternshipRoleManager {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $currentUser;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The logger.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Constructs a new InternshipRoleManager.
   *
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    AccountInterface $current_user,
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->logger = $logger_factory->get('avt_internship');
  }

  /**
   * Get the primary internship role for a user.
   *
   * @param int|null $uid
   *   User ID, defaults to current user.
   *
   * @return string|null
   *   The primary role (student, faculty, coordinator, dean_sa, admin) or NULL.
   */
  public function getPrimaryInternshipRole($uid = NULL): ?string {
    if ($uid === NULL) {
      $uid = $this->currentUser->id();
    }

    $user = User::load($uid);
    if (!$user) {
      return NULL;
    }

    $roles = $user->getRoles();

    // Priority order: admin > coordinator > dean_sa > faculty > student/candidate
    $role_priority = [
      'administrator' => 'admin',
      'coordinator' => 'coordinator',
      'dean_sa' => 'dean_sa',
      'faculty' => 'faculty',
      'student' => 'student',
      'candidate' => 'student', // Candidate is treated as student for internships
    ];

    foreach ($role_priority as $drupal_role => $internship_role) {
      if (in_array($drupal_role, $roles)) {
        return $internship_role;
      }
    }

    return 'student'; // Default role for authenticated users
  }

  /**
   * Check if user has a specific internship role.
   *
   * @param string $role
   *   The role to check (student, faculty, coordinator, dean_sa, admin).
   * @param int|null $uid
   *   User ID, defaults to current user.
   *
   * @return bool
   *   TRUE if user has the role.
   */
  public function hasInternshipRole(string $role, $uid = NULL): bool {
    return $this->getPrimaryInternshipRole($uid) === $role;
  }

  /**
   * Get dashboard route based on user's primary role.
   *
   * @param int|null $uid
   *   User ID, defaults to current user.
   *
   * @return string
   *   The appropriate dashboard route name.
   */
  public function getDashboardRoute($uid = NULL): string {
    $primary_role = $this->getPrimaryInternshipRole($uid);

    $route_mapping = [
      'admin' => 'avt_internship.admin_dashboard',
      'coordinator' => 'avt_internship.admin_dashboard',
      'dean_sa' => 'avt_internship.dashboard',
      'faculty' => 'avt_internship.faculty_dashboard',
      'student' => 'avt_internship.dashboard',
    ];

    return $route_mapping[$primary_role] ?? 'avt_internship.dashboard';
  }

  /**
   * Get allowed actions for a user based on their role.
   *
   * @param int|null $uid
   *   User ID, defaults to current user.
   *
   * @return array
   *   Array of allowed actions.
   */
  public function getAllowedActions($uid = NULL): array {
    $primary_role = $this->getPrimaryInternshipRole($uid);

    $actions = [
      'admin' => [
        'view_all_applications',
        'edit_all_applications',
        'approve_applications',
        'manage_users',
        'access_reports',
        'manage_settings',
        'create_topics',
        'edit_all_topics',
        'send_notifications',
        'access_statistics',
      ],
      'coordinator' => [
        'view_all_applications',
        'edit_all_applications',
        'approve_applications',
        'manage_users',
        'access_reports',
        'create_topics',
        'edit_all_topics',
        'send_notifications',
        'access_statistics',
      ],
      'dean_sa' => [
        'view_all_applications',
        'approve_applications',
        'access_reports',
        'access_statistics',
        'view_all_topics',
      ],
      'faculty' => [
        'view_assigned_applications',
        'approve_assigned_applications',
        'create_topics',
        'edit_own_topics',
        'send_notifications',
        'access_limited_statistics',
      ],
      'student' => [
        'create_applications',
        'view_own_applications',
        'edit_own_applications',
        'view_topics',
      ],
    ];

    return $actions[$primary_role] ?? $actions['student'];
  }

  /**
   * Assign internship role to a user.
   *
   * @param int $uid
   *   User ID.
   * @param string $role
   *   The internship role to assign (student, faculty, coordinator, dean_sa).
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function assignInternshipRole(int $uid, string $role): bool {
    $user = User::load($uid);
    if (!$user) {
      return FALSE;
    }

    $role_mapping = [
      'student' => 'student',
      'faculty' => 'faculty',
      'coordinator' => 'coordinator',
      'dean_sa' => 'dean_sa',
    ];

    if (!isset($role_mapping[$role])) {
      $this->logger->error('Invalid internship role: @role', ['@role' => $role]);
      return FALSE;
    }

    $drupal_role = $role_mapping[$role];

    try {
      $user->addRole($drupal_role);
      $user->save();

      $this->logger->info('Assigned role @role to user @uid', [
        '@role' => $role,
        '@uid' => $uid,
      ]);

      return TRUE;
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to assign role @role to user @uid: @error', [
        '@role' => $role,
        '@uid' => $uid,
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Get users by internship role.
   *
   * @param string $role
   *   The internship role (student, faculty, coordinator, dean_sa, admin).
   *
   * @return array
   *   Array of user IDs.
   */
  public function getUsersByInternshipRole(string $role): array {
    $role_mapping = [
      'student' => ['student', 'candidate'],
      'faculty' => ['faculty'],
      'coordinator' => ['coordinator'],
      'dean_sa' => ['dean_sa'],
      'admin' => ['administrator'],
    ];

    if (!isset($role_mapping[$role])) {
      return [];
    }

    $drupal_roles = $role_mapping[$role];
    $user_storage = $this->entityTypeManager->getStorage('user');

    $query = $user_storage->getQuery()
      ->condition('status', 1)
      ->condition('roles', $drupal_roles, 'IN')
      ->accessCheck(FALSE);

    return $query->execute();
  }

  /**
   * Get role statistics.
   *
   * @return array
   *   Array with counts for each role.
   */
  public function getRoleStatistics(): array {
    $stats = [];
    $roles = ['student', 'faculty', 'coordinator', 'dean_sa', 'admin'];

    foreach ($roles as $role) {
      $stats[$role] = count($this->getUsersByInternshipRole($role));
    }

    return $stats;
  }

  /**
   * Check if user can access specific dashboard type.
   *
   * @param string $dashboard_type
   *   Type of dashboard (admin, faculty, dean, student).
   * @param int|null $uid
   *   User ID, defaults to current user.
   *
   * @return bool
   *   TRUE if user can access the dashboard.
   */
  public function canAccessDashboard(string $dashboard_type, $uid = NULL): bool {
    $primary_role = $this->getPrimaryInternshipRole($uid);

    $access_mapping = [
      'admin' => ['admin', 'coordinator'],
      'faculty' => ['faculty'],
      'dean' => ['dean_sa'],
      'student' => ['student', 'dean_sa', 'faculty', 'coordinator', 'admin'],
    ];

    return in_array($primary_role, $access_mapping[$dashboard_type] ?? []);
  }

}