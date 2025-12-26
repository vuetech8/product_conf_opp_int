<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\ReportAssignmentService;
use Drupal\user\Entity\User;
use Drupal\node\Entity\Node;

/**
 * Form for assigning report managers to conferences.
 */
class AssignReportManagerForm extends FormBase {

  /**
   * The report assignment service.
   *
   * @var \Drupal\avt_conference\Service\ReportAssignmentService
   */
  protected $reportAssignment;

  /**
   * Constructs an AssignReportManagerForm.
   */
  public function __construct(ReportAssignmentService $report_assignment) {
    $this->reportAssignment = $report_assignment;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.report_assignment')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'assign_report_manager_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $conference_id = NULL) {
    if (!$conference_id) {
      $this->messenger()->addError($this->t('Conference ID is required.'));
      return $form;
    }

    $conference = Node::load($conference_id);
    if (!$conference || $conference->bundle() !== 'conference') {
      $this->messenger()->addError($this->t('Conference not found.'));
      return $form;
    }

    $form_state->set('conference_id', $conference_id);

    // Attach dashboard libraries for consistent styling
    $form['#attached']['library'][] = 'avt_conference/admin_dashboard';
    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';

    // Container wrapper
    $form['#prefix'] = '<div class="container-fluid px-4 py-3">';
    $form['#suffix'] = '</div>';

    // Dashboard header (matching Abstract Management style)
    $form['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header mb-4">
        <div class="title-block">
          <h1>👤 Assign Report Manager</h1>
          <p>' . htmlspecialchars($conference->getTitle()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Content container
    $form['content_wrapper_open'] = [
      '#markup' => '<div class="container" style="max-width: 960px;">',
      '#weight' => -99,
    ];

    $form['description'] = [
      '#markup' => '<p class="lead text-muted mb-4">Assign a user to manage reports and exports for this conference.</p>',
      '#weight' => -98,
    ];

    // User selection card
    $form['user_selection'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4'], 'style' => 'overflow: visible;'],
    ];

    $form['user_selection']['header'] = [
      '#markup' => '<div class="card-header bg-white border-bottom">
        <h5 class="mb-0">Select User</h5>
      </div>',
    ];

    $form['user_selection']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body'], 'style' => 'position: relative; overflow: visible;'],
    ];

    $form['user_selection']['body']['user_id'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Select User'),
      '#title_display' => 'invisible',
      '#target_type' => 'user',
      '#selection_settings' => [
        'include_anonymous' => FALSE,
      ],
      '#required' => TRUE,
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'Search and select a user to assign as report manager...'],
      '#description' => $this->t('Search and select a user to assign as report manager. The user will be automatically granted the Report Manager role if they don\'t have it.'),
      '#prefix' => '<div style="position: relative; z-index: 1050;">',
      '#suffix' => '</div>',
    ];

    // Permissions card (all auto-enabled)
    $form['permissions_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4']],
    ];

    $form['permissions_card']['header'] = [
      '#markup' => '<div class="card-header bg-white border-bottom">
        <h5 class="mb-0">Permissions</h5>
      </div>',
    ];

    $form['permissions_card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    $form['permissions_card']['body']['info'] = [
      '#markup' => '<div class="alert alert-success mb-3">
        <strong>All permissions will be automatically granted:</strong>
      </div>
      <ul class="list-unstyled mb-0">
        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> <strong>View Reports and Submissions</strong> <span class="text-muted">- This permission is required and cannot be disabled.</span></li>
        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> <strong>Export Data as CSV</strong> <span class="text-muted">- Allow exporting webform submissions as CSV files.</span></li>
        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> <strong>Export Submissions as PDF</strong> <span class="text-muted">- Allow exporting individual submissions as PDF documents.</span></li>
      </ul>',
    ];

    // Notes card
    $form['notes_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4']],
    ];

    $form['notes_card']['header'] = [
      '#markup' => '<div class="card-header bg-white border-bottom">
        <h5 class="mb-0">Notes (Optional)</h5>
      </div>',
    ];

    $form['notes_card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    $form['notes_card']['body']['notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Notes'),
      '#title_display' => 'invisible',
      '#description' => $this->t('Add any notes about this assignment for reference.'),
      '#rows' => 3,
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'Add any notes about this assignment for reference...'],
    ];

    // Notification option
    $form['notification_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4']],
    ];

    $form['notification_card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body', 'bg-light']],
    ];

    $form['notification_card']['body']['send_notification'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('<i class="fas fa-envelope me-2"></i> Send email notification to user'),
      '#default_value' => TRUE,
      '#description' => $this->t('The user will receive an email informing them of this assignment.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['d-flex', 'gap-2', 'justify-content-end']],
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Assign Report Manager'),
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg']],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_conference.conference_admin_view_conference', [
        'node' => $conference_id,
      ]),
      '#attributes' => [
        'class' => ['btn', 'btn-outline-secondary', 'btn-lg'],
      ],
    ];

    // Close content wrapper
    $form['content_wrapper_close'] = [
      '#markup' => '</div>',
      '#weight' => 100,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $user_id = $form_state->getValue('user_id');
    $conference_id = $form_state->get('conference_id');

    if ($user_id && $conference_id) {
      // Check if already assigned
      if ($this->reportAssignment->isAssigned($conference_id, $user_id)) {
        $form_state->setErrorByName('user_id', $this->t('This user is already assigned as a report manager for this conference.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $user_id = $form_state->getValue('user_id');
    $conference_id = $form_state->get('conference_id');
    $notes = $form_state->getValue('notes');
    $send_notification = $form_state->getValue('send_notification');

    // All permissions are automatically granted
    $permissions = [
      'view' => TRUE,
      'export_csv' => TRUE,
      'export_pdf' => TRUE,
    ];

    // Assign report manager
    $assignment_id = $this->reportAssignment->assignReportManager(
      $conference_id,
      $user_id,
      $permissions,
      $notes,
      $send_notification
    );

    if ($assignment_id) {
      $user = User::load($user_id);
      $this->messenger()->addStatus($this->t('Report manager @name has been assigned successfully with all permissions.', [
        '@name' => $user->getDisplayName(),
      ]));

      // Redirect to conference view or manage page
      $form_state->setRedirect('avt_conference.manage_report_managers', [
        'conference_id' => $conference_id,
      ]);
    }
  }

}
