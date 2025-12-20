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

    $form['#prefix'] = '<div class="assign-report-manager-form">';
    $form['#suffix'] = '</div>';

    $form['conference_info'] = [
      '#markup' => '<div class="alert alert-info">
        <h3>Assign Report Manager</h3>
        <p><strong>Conference:</strong> ' . htmlspecialchars($conference->getTitle()) . '</p>
        <p>Assign a user to manage reports and exports for this conference.</p>
      </div>',
    ];

    // User selection
    $form['user_id'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Select User'),
      '#target_type' => 'user',
      '#selection_settings' => [
        'include_anonymous' => FALSE,
      ],
      '#required' => TRUE,
      '#description' => $this->t('Search and select a user to assign as report manager. The user will be automatically granted the Report Manager role if they don\'t have it.'),
    ];

    // Permissions checkboxes
    $form['permissions'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Permissions'),
      '#description' => $this->t('Select what the report manager can do for this conference.'),
    ];

    $form['permissions']['view_reports'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('View Reports and Submissions'),
      '#default_value' => TRUE,
      '#disabled' => TRUE,
      '#description' => $this->t('This permission is required and cannot be disabled.'),
    ];

    $form['permissions']['export_csv'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Export Data as CSV'),
      '#default_value' => TRUE,
      '#description' => $this->t('Allow exporting webform submissions as CSV files.'),
    ];

    $form['permissions']['export_pdf'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Export Submissions as PDF'),
      '#default_value' => TRUE,
      '#description' => $this->t('Allow exporting individual submissions as PDF documents.'),
    ];

    // Notes
    $form['notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Notes (Optional)'),
      '#description' => $this->t('Add any notes about this assignment for reference.'),
      '#rows' => 3,
    ];

    // Send notification
    $form['send_notification'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send email notification to user'),
      '#default_value' => TRUE,
      '#description' => $this->t('The user will receive an email informing them of this assignment.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Assign Report Manager'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_conference.conference_admin_view_conference', [
        'node' => $conference_id,
      ]),
      '#attributes' => [
        'class' => ['btn', 'btn-secondary'],
      ],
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

    // Build permissions array
    $permissions = [
      'view' => TRUE, // Always enabled
      'export_csv' => (bool) $form_state->getValue('export_csv'),
      'export_pdf' => (bool) $form_state->getValue('export_pdf'),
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
      $this->messenger()->addStatus($this->t('Report manager @name has been assigned successfully.', [
        '@name' => $user->getDisplayName(),
      ]));

      // Redirect to conference view or manage page
      $form_state->setRedirect('avt_conference.manage_report_managers', [
        'conference_id' => $conference_id,
      ]);
    }
  }

}
