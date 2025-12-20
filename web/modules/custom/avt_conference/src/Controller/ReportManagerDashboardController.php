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
      '#markup' => '<div class="dashboard-header report-manager-header">
        <div class="title-block">
          <h1>📊 Welcome, ' . htmlspecialchars($user_name) . '</h1>
          <p>Report Manager Dashboard - View and export conference data</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">📊</span>
          <span class="role-text">Report Manager</span>
        </div>
      </div>',
    ];

    // Statistics overview
    $build['statistics'] = [
      '#markup' => '<div class="dashboard-section">
        <h2>📈 Overview</h2>
        <div class="stats-grid">
          <div class="stat-card stat-card-primary">
            <div class="stat-icon">🎪</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['total_conferences'] . '</div>
              <div class="stat-label">Assigned Conferences</div>
              <div class="stat-detail">Total assigned to you</div>
            </div>
          </div>
          <div class="stat-card stat-card-success">
            <div class="stat-icon">📋</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['total_webforms'] . '</div>
              <div class="stat-label">Total Webforms</div>
              <div class="stat-detail">Across all conferences</div>
            </div>
          </div>
          <div class="stat-card stat-card-info">
            <div class="stat-icon">📝</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['total_submissions'] . '</div>
              <div class="stat-label">Total Submissions</div>
              <div class="stat-detail">All responses</div>
            </div>
          </div>
          <div class="stat-card stat-card-warning">
            <div class="stat-icon">⚡</div>
            <div class="stat-content">
              <div class="stat-number">' . count($conferences) . '</div>
              <div class="stat-label">Active Assignments</div>
              <div class="stat-detail">Currently managing</div>
            </div>
          </div>
        </div>
      </div>',
    ];

    // Quick actions
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-section quick-actions">
        <h2>⚡ Quick Actions</h2>
        <div class="action-buttons action-buttons-grid">
          <a href="/report-manager/dashboard" class="action-btn primary">📊 My Dashboard</a>
          <a href="#conferences" class="action-btn secondary">🎪 View Conferences</a>
          <a href="/user/logout" class="action-btn danger">🚪 Logout</a>
        </div>
      </div>',
    ];

    // Assigned conferences list
    if (!empty($conferences)) {
      $conferences_html = '<div class="dashboard-section">
        <h2>🎪 My Assigned Conferences</h2>
        <div class="conferences-grid">';

      foreach ($conferences as $conf_data) {
        $conference = $conf_data['conference'];
        $conference_id = $conference->id();
        $permissions = $conf_data['permissions'];

        // Get webform count
        $webform_field = $conference->get('field_conference_webforms');
        $webform_count = !$webform_field->isEmpty() ? count($webform_field) : 0;

        // Get submission count
        $submission_count = 0;
        if (!$webform_field->isEmpty()) {
          foreach ($webform_field as $item) {
            $submission_count += ReportManagerHelper::getSubmissionCount($item->target_id);
          }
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

      $conferences_html .= '</div></div>';

      $build['conferences'] = [
        '#markup' => $conferences_html,
      ];
    }
    else {
      // No conferences assigned
      $build['no_conferences'] = [
        '#markup' => '<div class="dashboard-section">
          <div class="alert alert-info">
            <h3>No Conferences Assigned</h3>
            <p>You have not been assigned to any conferences yet. Please contact the Conference Admin for access.</p>
          </div>
        </div>',
      ];
    }

    return $build;
  }

}
