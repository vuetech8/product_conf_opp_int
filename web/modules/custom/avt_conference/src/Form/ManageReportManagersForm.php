<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\ReportAssignmentService;
use Drupal\node\Entity\Node;

/**
 * Form for managing report manager assignments.
 */
class ManageReportManagersForm extends FormBase {

  /**
   * The report assignment service.
   *
   * @var \Drupal\avt_conference\Service\ReportAssignmentService
   */
  protected $reportAssignment;

  /**
   * Constructs a ManageReportManagersForm.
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
    return 'manage_report_managers_form';
  }

  /**
   * Build the management page.
   */
  public function buildPage($conference_id) {
    if (!$conference_id) {
      $this->messenger()->addError($this->t('Conference ID is required.'));
      return [];
    }

    $conference = Node::load($conference_id);
    if (!$conference || $conference->bundle() !== 'conference') {
      $this->messenger()->addError($this->t('Conference not found.'));
      return [];
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 Manage Report Managers</h1>
          <p>' . htmlspecialchars($conference->getTitle()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];

    // Back and add buttons
    $back_url = Url::fromRoute('avt_conference.conference_admin_view_conference', [
      'node' => $conference_id,
    ])->toString();

    $assign_url = Url::fromRoute('avt_conference.assign_report_manager', [
      'conference_id' => $conference_id,
    ])->toString();

    $build['actions'] = [
      '#markup' => '<div class="mb-4">
        <a href="' . $back_url . '" class="btn btn-secondary">← Back to Conference</a>
        <a href="' . $assign_url . '" class="btn btn-primary">➕ Assign Report Manager</a>
      </div>',
    ];

    // Get assigned report managers
    $managers = $this->reportAssignment->getConferenceReportManagers($conference_id);

    if (empty($managers)) {
      $build['no_managers'] = [
        '#markup' => '<div class="alert alert-info">
          <h3>No Report Managers Assigned</h3>
          <p>No report managers have been assigned to this conference yet.</p>
          <p><a href="' . $assign_url . '" class="btn btn-primary">Assign First Report Manager</a></p>
        </div>',
      ];
      return $build;
    }

    // Managers table
    $header = [
      'User',
      'Email',
      'Permissions',
      'Assigned By',
      'Assigned Date',
      'Actions',
    ];

    $rows = [];
    foreach ($managers as $manager_data) {
      $user = $manager_data['user'];
      $assigned_by = $manager_data['assigned_by'];
      $permissions = $manager_data['permissions'];

      // Permission badges
      $permission_badges = '<span class="badge badge-primary">👁️ View</span> ';
      if (isset($permissions['export_csv']) && $permissions['export_csv']) {
        $permission_badges .= '<span class="badge badge-success">📥 CSV</span> ';
      }
      if (isset($permissions['export_pdf']) && $permissions['export_pdf']) {
        $permission_badges .= '<span class="badge badge-info">📄 PDF</span>';
      }

      $rows[] = [
        htmlspecialchars($user->getDisplayName()),
        htmlspecialchars($user->getEmail()),
        ['data' => ['#markup' => $permission_badges]],
        $assigned_by ? htmlspecialchars($assigned_by->getDisplayName()) : 'N/A',
        date('M d, Y', $manager_data['assigned_at']),
        [
          'data' => [
            '#type' => 'operations',
            '#links' => [
              'remove' => [
                'title' => $this->t('Remove'),
                'url' => Url::fromRoute('avt_conference.remove_report_manager', [
                  'assignment_id' => $manager_data['assignment_id'],
                ]),
              ],
            ],
          ],
        ],
      ];
    }

    $build['managers_table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped']],
    ];

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // This form is not used directly, using buildPage instead
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Not used
  }

}
