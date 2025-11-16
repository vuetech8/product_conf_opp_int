<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\avt_internship\Service\WebformAssignmentService;
use Drupal\avt_internship\Service\InternshipRoleManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Session\AccountInterface;

/**
 * Controller for faculty assignment dashboard.
 */
class FacultyAssignmentController extends ControllerBase {

  /**
   * The webform assignment service.
   *
   * @var \Drupal\avt_internship\Service\WebformAssignmentService
   */
  protected WebformAssignmentService $assignmentService;

  /**
   * The role manager.
   *
   * @var \Drupal\avt_internship\Service\InternshipRoleManager
   */
  protected InternshipRoleManager $roleManager;

  /**
   * Constructs a FacultyAssignmentController object.
   *
   * @param \Drupal\avt_internship\Service\WebformAssignmentService $assignment_service
   *   The assignment service.
   * @param \Drupal\avt_internship\Service\InternshipRoleManager $role_manager
   *   The role manager.
   */
  public function __construct(WebformAssignmentService $assignment_service, InternshipRoleManager $role_manager) {
    $this->assignmentService = $assignment_service;
    $this->roleManager = $role_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_internship.assignment_service'),
      $container->get('avt_internship.role_manager')
    );
  }

  /**
   * Displays the faculty assignment dashboard.
   *
   * @return array
   *   A render array.
   */
  public function dashboard(): array {
    $current_user = $this->currentUser();
    
    // Get assigned submissions for current faculty
    $assigned_submissions = $this->assignmentService->getAssignedSubmissions();
    
    $build = [
      '#title' => $this->t('My Assigned Submissions'),
      '#theme' => 'faculty_assignment_dashboard',
      '#attached' => [
        'library' => ['avt_internship/faculty-dashboard'],
      ],
    ];

    // Summary section
    $build['summary'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['assignment-summary']],
    ];

    $build['summary']['count'] = [
      '#markup' => '<div class="assignment-count"><h3>' . 
        $this->formatPlural(count($assigned_submissions), '1 Submission Assigned', '@count Submissions Assigned') . 
        '</h3></div>',
    ];

    if (empty($assigned_submissions)) {
      $build['no_assignments'] = [
        '#markup' => '<div class="no-assignments">' . 
          $this->t('You have no assigned submissions at this time.') . 
          '</div>',
      ];
      return $build;
    }

    // Submissions table
    $build['submissions_table'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Submission'),
        $this->t('Student Name'),
        $this->t('Submitted'),
        $this->t('Status'),
        $this->t('Notes'),
        $this->t('Actions'),
      ],
      '#attributes' => ['class' => ['assignment-table']],
      '#empty' => $this->t('No assigned submissions.'),
    ];

    foreach ($assigned_submissions as $submission) {
      $submission_data = $submission->toArray();
      
      // Extract student name
      $student_name = $this->extractStudentName($submission_data);
      
      // Get submission status
      $status = $submission->isLocked() ? $this->t('Locked') : $this->t('Active');
      if ($submission->isSticky()) {
        $status .= ' (' . $this->t('Priority') . ')';
      }

      // Get notes (truncated)
      $notes = $submission->getNotes();
      $truncated_notes = $notes ? $this->truncateText($notes, 100) : '';

      $build['submissions_table'][] = [
        'submission' => [
          '#markup' => $submission->toLink($this->t('Submission #@id', ['@id' => $submission->id()]))->toString(),
        ],
        'student_name' => [
          '#markup' => $student_name,
        ],
        'submitted' => [
          '#markup' => $this->dateFormatter()->format($submission->getCreatedTime(), 'short'),
        ],
        'status' => [
          '#markup' => '<span class="submission-status">' . $status . '</span>',
        ],
        'notes' => [
          '#markup' => '<div class="submission-notes" title="' . htmlspecialchars($notes) . '">' . $truncated_notes . '</div>',
        ],
        'actions' => [
          '#type' => 'dropbutton',
          '#links' => [
            'view' => [
              'title' => $this->t('View'),
              'url' => $submission->toUrl(),
            ],
            'edit' => [
              'title' => $this->t('Edit'),
              'url' => $submission->toUrl('edit-form'),
            ],
            'add_note' => [
              'title' => $this->t('Add Note'),
              'url' => $submission->toUrl('notes-form'),
            ],
          ],
        ],
      ];
    }

    // Quick actions
    $build['quick_actions'] = [
      '#type' => 'details',
      '#title' => $this->t('Quick Actions'),
      '#open' => FALSE,
    ];

    $build['quick_actions']['actions'] = [
      '#theme' => 'item_list',
      '#list_type' => 'ul',
      '#items' => [
        ['#markup' => '<a href="/admin/content/webform_submission">' . $this->t('View All Submissions') . '</a>'],
        ['#markup' => '<a href="/faculty/internship-dashboard">' . $this->t('Faculty Dashboard') . '</a>'],
      ],
    ];

    return $build;
  }

  /**
   * Extract student name from submission data.
   */
  private function extractStudentName(array $submission_data): string {
    $data = $submission_data['data'] ?? [];
    
    // Try various field combinations
    if (!empty($data['student_name'])) {
      return $data['student_name'];
    }
    
    if (!empty($data['full_name'])) {
      return $data['full_name'];
    }
    
    if (!empty($data['first_name']) && !empty($data['last_name'])) {
      return $data['first_name'] . ' ' . $data['last_name'];
    }
    
    if (!empty($data['name'])) {
      return $data['name'];
    }
    
    return $this->t('Unknown Student');
  }

  /**
   * Truncate text to specified length.
   */
  private function truncateText(string $text, int $length): string {
    if (strlen($text) <= $length) {
      return $text;
    }
    
    return substr($text, 0, $length) . '...';
  }

  /**
   * Access callback for faculty assignment dashboard.
   */
  public function access(AccountInterface $account): AccessResult {
    // Allow access if user has faculty role or higher permissions
    if ($account->hasRole('faculty') || 
        $account->hasRole('academic_head') || 
        $account->hasRole('department_admin') || 
        $account->hasRole('super_admin')) {
      return AccessResult::allowed();
    }
    
    return AccessResult::forbidden();
  }

}