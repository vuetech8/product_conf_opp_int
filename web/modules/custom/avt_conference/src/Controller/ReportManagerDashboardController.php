<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\ReportAssignmentService;
use Drupal\avt_conference\Helper\ReportManagerHelper;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Controller for Report Manager dashboard functionality.
 */
class ReportManagerDashboardController extends ControllerBase {

  /**
   * The report assignment service.
   *
   * @var \Drupal\avt_conference\Service\ReportAssignmentService
   */
  protected $reportAssignment;

  /**
   * Constructs a ReportManagerDashboardController.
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
   * Report Manager dashboard showing assigned conferences.
   */
  public function dashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $uid = $current_user->id();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Get statistics
    $stats = $this->reportAssignment->getReportManagerStatistics($uid);
    $conferences = $stats['conferences'];

    // Enhanced header with role identification
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-header', 'report-manager-header']],
      'title_block' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['title-block']],
        'title' => ['#markup' => '<h1>📊 Report Manager Dashboard</h1>'],
        'subtitle' => ['#markup' => '<p>Welcome, ' . htmlspecialchars($user_name) . '</p>'],
      ],
      'badge' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-role-badge']],
        'icon' => ['#markup' => '<span class="role-icon">📊</span>'],
        'text' => ['#markup' => '<span class="role-text">Report Manager</span>'],
      ],
    ];

    // Dashboard switcher navigation
    $build['dashboard_nav'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-switcher-nav']],
      '#markup' => '
        <div class="dashboard-tabs">
          <a href="/participant/conference-dashboard" class="dashboard-tab">
            <span class="tab-icon">👤</span>
            <span class="tab-label">Participant Dashboard</span>
          </a>
          <a href="/report-manager/dashboard" class="dashboard-tab active">
            <span class="tab-icon">📊</span>
            <span class="tab-label">Report Manager Dashboard</span>
          </a>
        </div>
      ',
    ];

    // Assigned conferences list
    if (!empty($conferences)) {
      $build['conferences'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section']],
        'title' => ['#markup' => '<h2>🎪 My Assigned Conferences</h2>'],
      ];
      
      $conferences_html = '<div class="conferences-grid">';

      foreach ($conferences as $conf_data) {
        $conference = $conf_data['conference'];
        $conference_id = $conference->id();
        $permissions = $conf_data['permissions'];

        // Get webforms for this conference via third-party settings
        $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
        $all_webforms = $webform_storage->loadMultiple();
        
        $conference_webforms = [];
        foreach ($all_webforms as $webform) {
          $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
          if ($assigned_conference == $conference_id) {
            $conference_webforms[] = $webform;
          }
        }
        
        $webform_count = count($conference_webforms);

        // Get submission count
        $submission_count = 0;
        foreach ($conference_webforms as $webform) {
          $submission_count += ReportManagerHelper::getSubmissionCount($webform->id());
        }

        // Get date range
        $start_date = $conference->hasField('field_start_date') && !$conference->get('field_start_date')->isEmpty() 
          ? date('M d, Y', strtotime($conference->get('field_start_date')->value))
          : 'Date TBD';
        
        $end_date = $conference->hasField('field_end_date') && !$conference->get('field_end_date')->isEmpty()
          ? date('M d, Y', strtotime($conference->get('field_end_date')->value))
          : '';

        $date_range = $start_date;
        if ($end_date && $end_date !== $start_date) {
          $date_range .= ' - ' . $end_date;
        }

        // Permission badges
        $permission_badges = '';
        if (isset($permissions['export_csv']) && $permissions['export_csv']) {
          $permission_badges .= '<span class="badge badge-success">📥 CSV</span> ';
        }
        if (isset($permissions['export_pdf']) && $permissions['export_pdf']) {
          $permission_badges .= '<span class="badge badge-info">📄 PDF</span>';
        }

        $view_url = Url::fromRoute('avt_conference.report_manager_conference', [
          'conference_id' => $conference_id,
        ])->toString();

        $conferences_html .= '
        <div class="conference-card">
          <div class="conference-card-header">
            <h3>' . htmlspecialchars($conference->getTitle()) . '</h3>
            <div class="conference-meta">
              <span class="date">📅 ' . htmlspecialchars($date_range) . '</span>
            </div>
          </div>
          <div class="conference-card-body">
            <div class="conference-stats">
              <div class="stat-item">
                <span class="stat-value">' . $webform_count . '</span>
                <span class="stat-label">Webforms</span>
              </div>
              <div class="stat-item">
                <span class="stat-value">' . $submission_count . '</span>
                <span class="stat-label">Submissions</span>
              </div>
            </div>
            <div class="permissions-info">
              <strong>Your Permissions:</strong><br>
              ' . $permission_badges . '
            </div>
          </div>
          <div class="conference-card-footer">
            <a href="' . $view_url . '" class="btn btn-primary">📊 View Reports</a>
          </div>
        </div>';
      }

      $conferences_html .= '</div>';

      $build['conferences']['content'] = [
        '#markup' => $conferences_html,
      ];
    }
    else {
      // No conferences assigned
      $build['no_conferences'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section']],
        'message' => [
          '#type' => 'container',
          '#attributes' => ['class' => ['alert', 'alert-info']],
          '#markup' => '<h3>No Conferences Assigned</h3>
            <p>You have not been assigned to any conferences yet. Please contact the Conference Admin for access.</p>',
        ],
      ];
    }

    return $build;
  }

}
