<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\avt_internship\Service\WebformAssignmentService;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for assigning webform submissions to faculty.
 */
class AssignmentForm extends FormBase {

  /**
   * The webform assignment service.
   *
   * @var \Drupal\avt_internship\Service\WebformAssignmentService
   */
  protected WebformAssignmentService $assignmentService;

  /**
   * Constructs an AssignmentForm object.
   *
   * @param \Drupal\avt_internship\Service\WebformAssignmentService $assignment_service
   *   The assignment service.
   */
  public function __construct(WebformAssignmentService $assignment_service) {
    $this->assignmentService = $assignment_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_internship.assignment_service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'avt_internship_assignment_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    
    // Get webform ID from route parameter
    $webform_id = $this->getRouteMatch()->getParameter('webform_id') ?: 'application_for_year_round';
    
    // Get submission data
    $submission_data = $this->assignmentService->getSubmissionsByAssignmentStatus($webform_id);
    
    $form['#title'] = $this->t('Manage Internship Assignments');

    // Summary
    $form['summary'] = [
      '#type' => 'item',
      '#markup' => $this->t('Total submissions: @total | Assigned: @assigned | Unassigned: @unassigned', [
        '@total' => $submission_data['total'],
        '@assigned' => count($submission_data['assigned']),
        '@unassigned' => count($submission_data['unassigned']),
      ]),
    ];

    // Get faculty users
    $faculty_users = $this->getFacultyUsers();
    $faculty_options = [];
    foreach ($faculty_users as $user) {
      $faculty_options[$user->id()] = $user->getDisplayName();
    }

    if (empty($submission_data['unassigned'])) {
      $form['no_submissions'] = [
        '#markup' => '<p>' . $this->t('No unassigned submissions found.') . '</p>',
      ];
      return $form;
    }

    // Unassigned submissions table
    $form['unassigned'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Unassigned Submissions'),
      '#collapsible' => FALSE,
    ];

    $form['unassigned']['assignments'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Submission'),
        $this->t('Student Name'),
        $this->t('Submission Date'),
        $this->t('Assign to Faculty'),
      ],
      '#empty' => $this->t('No unassigned submissions.'),
    ];

    foreach ($submission_data['unassigned'] as $index => $submission) {
      $submission_data_array = $submission->toArray();
      $student_name = 'Unknown';
      
      // Try to get student name from submission data
      if (isset($submission_data_array['data']['student_name'])) {
        $student_name = $submission_data_array['data']['student_name'];
      } elseif (isset($submission_data_array['data']['full_name'])) {
        $student_name = $submission_data_array['data']['full_name'];
      } elseif (isset($submission_data_array['data']['first_name']) && isset($submission_data_array['data']['last_name'])) {
        $student_name = $submission_data_array['data']['first_name'] . ' ' . $submission_data_array['data']['last_name'];
      }

      $form['unassigned']['assignments'][$index] = [
        'submission_id' => [
          '#type' => 'hidden',
          '#value' => $submission->id(),
        ],
        'submission_link' => [
          '#markup' => $submission->toLink($this->t('Submission #@id', ['@id' => $submission->id()]))->toString(),
        ],
        'student_name' => [
          '#markup' => $student_name,
        ],
        'created' => [
          '#markup' => \Drupal::service('date.formatter')->format($submission->getCreatedTime(), 'short'),
        ],
        'faculty_assignment' => [
          '#type' => 'select',
          '#options' => ['' => $this->t('- Select Faculty -')] + $faculty_options,
          '#required' => FALSE,
        ],
      ];
    }

    // Assignment notes
    $form['notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Assignment Notes (optional)'),
      '#description' => $this->t('These notes will be added to all assigned submissions.'),
      '#rows' => 3,
    ];

    // Bulk assignment option
    $form['bulk_assignment'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Bulk Assignment'),
      '#collapsible' => TRUE,
      '#collapsed' => TRUE,
    ];

    $form['bulk_assignment']['bulk_faculty'] = [
      '#type' => 'select',
      '#title' => $this->t('Assign all unassigned submissions to'),
      '#options' => ['' => $this->t('- Select Faculty -')] + $faculty_options,
      '#description' => $this->t('This will assign ALL unassigned submissions to the selected faculty member.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Assignments'),
      '#button_type' => 'primary',
    ];

    $form['actions']['bulk_assign'] = [
      '#type' => 'submit',
      '#value' => $this->t('Bulk Assign'),
      '#submit' => ['::bulkAssignSubmit'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $assignments = [];
    $notes = $form_state->getValue('notes', '');

    // Process individual assignments
    $assignment_data = $form_state->getValue('assignments', []);
    foreach ($assignment_data as $row) {
      if (!empty($row['faculty_assignment']) && !empty($row['submission_id'])) {
        $assignments[$row['submission_id']] = $row['faculty_assignment'];
      }
    }

    if (!empty($assignments)) {
      $results = $this->assignmentService->bulkAssignSubmissions($assignments, $notes);
      
      if ($results['success'] > 0) {
        $this->messenger()->addStatus($this->t('Successfully assigned @count submissions.', [
          '@count' => $results['success'],
        ]));
      }
      
      if ($results['failed'] > 0) {
        $this->messenger()->addError($this->t('Failed to assign @count submissions.', [
          '@count' => $results['failed'],
        ]));
      }
    } else {
      $this->messenger()->addWarning($this->t('No assignments were made.'));
    }
  }

  /**
   * Submit handler for bulk assignment.
   */
  public function bulkAssignSubmit(array &$form, FormStateInterface $form_state): void {
    $bulk_faculty = $form_state->getValue('bulk_faculty');
    $notes = $form_state->getValue('notes', '');

    if (empty($bulk_faculty)) {
      $this->messenger()->addError($this->t('Please select a faculty member for bulk assignment.'));
      return;
    }

    // Get all unassigned submissions
    $webform_id = $this->getRouteMatch()->getParameter('webform_id') ?: 'internship_application';
    $unassigned = $this->assignmentService->getUnassignedSubmissions($webform_id);

    $assignments = [];
    foreach ($unassigned as $submission) {
      $assignments[$submission->id()] = $bulk_faculty;
    }

    if (!empty($assignments)) {
      $results = $this->assignmentService->bulkAssignSubmissions($assignments, $notes);
      
      $this->messenger()->addStatus($this->t('Bulk assignment completed: @success success, @failed failed.', [
        '@success' => $results['success'],
        '@failed' => $results['failed'],
      ]));
    } else {
      $this->messenger()->addWarning($this->t('No unassigned submissions found.'));
    }
  }

  /**
   * Get all users with faculty role.
   *
   * @return \Drupal\user\Entity\User[]
   *   Array of faculty users.
   */
  protected function getFacultyUsers(): array {
    $user_storage = \Drupal::entityTypeManager()->getStorage('user');
    
    $query = $user_storage->getQuery()
      ->condition('roles', 'faculty')
      ->condition('status', 1)
      ->sort('name')
      ->accessCheck(FALSE);
    
    $uids = $query->execute();
    
    return $user_storage->loadMultiple($uids);
  }

}