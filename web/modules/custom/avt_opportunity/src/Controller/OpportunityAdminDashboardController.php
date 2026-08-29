<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;

/**
 * Controller for opportunity admin dashboard functionality.
 * 
 * Provides admin features for managing opportunities:
 * - View all opportunities
 * - Manage opportunity applications
 * - View candidate information
 * - Review submissions
 * - System statistics
 */
class OpportunityAdminDashboardController extends ControllerBase {

  /**
   * Opportunity admin dashboard - main landing page.
   */
  public function opportunityAdminDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    
    $build = [];
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    $build['#attached']['library'][] = 'avt_opportunity/admin-styles';
    
    // Add Bootstrap Icons CSS
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'link',
        '#attributes' => [
          'rel' => 'stylesheet',
          'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css',
        ],
      ],
      'bootstrap_icons',
    ];
    
    // Add custom CSS
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .stat-card {
            transition: transform 0.2s, box-shadow 0.2s;
          }
          .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important;
          }
          .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          }
          .bg-gradient-success {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
          }
          .bg-gradient-warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
          }
          .bg-gradient-info {
            background: linear-gradient(135deg, #30cfd0 0%, #330867 100%);
          }
          .application-workflow-table thead th {
            background: #0b2948 !important;
            color: #fff !important;
            border-color: #24435f !important;
            font-weight: 700;
            white-space: nowrap;
          }
          .application-workflow-table td { vertical-align: middle; }
          .workflow-count { min-width: 2rem; display: inline-block; text-align: center; }
        ',
      ],
      'admin_dashboard_styles',
    ];

    $build['shell_open'] = [
      '#markup' => '<div class="opportunity-admin-shell">',
    ];
    
    // Get user role for display
    $user_roles = $current_user->getRoles();
    $role_display = 'User';
    $role_icon = 'bi-person';
    if (in_array('administrator', $user_roles)) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $user_roles)) {
      $role_display = 'Opportunity Admin';
      $role_icon = 'bi-person-gear';
    } elseif (in_array('candidate', $user_roles)) {
      $role_display = 'Candidate';
      $role_icon = 'bi-person-badge';
    }
    
    // Header with Bootstrap
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-5 fw-bold mb-2">🎯 Opportunity Management</h1>
            <p class="lead mb-0">Welcome back, ' . htmlspecialchars($user_name) . '</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-5 px-3 py-2">
              <i class="bi ' . $role_icon . '"></i> ' . $role_display . '
            </span>
          </div>
        </div>
      </div>',
    ];
    
    // Statistics cards (applications and candidates only)
    $stats = $this->getStatistics();
    $build['statistics'] = [
      '#markup' => '<div class="row g-4 mb-4">
        <div class="col-lg-6 col-md-6">
          <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body bg-gradient-success text-white rounded-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h6 class="text-white-50 mb-2">Total Applications</h6>
                  <h2 class="mb-0 fw-bold">' . $stats['total_applications'] . '</h2>
                </div>
                <div>
                  <i class="bi bi-file-earmark-check display-4 opacity-50"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6 col-md-6">
          <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body bg-gradient-warning text-white rounded-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h6 class="text-white-50 mb-2">Active Candidates</h6>
                  <h2 class="mb-0 fw-bold">' . $stats['total_candidates'] . '</h2>
                </div>
                <div>
                  <i class="bi bi-people display-4 opacity-50"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>',
    ];
    
    // Unified application workflow. Legacy PDF Management is intentionally
    // hidden so administrators have one clear review queue.
    $build['actions_row'] = [
      '#markup' => $this->getApplicationWorkflowCard(),
    ];

    // Offer Management Section - Full width
    $build['offer_section'] = [
      '#markup' => $this->getOfferManagementSection(),
    ];
    
    // Settings Section - Full width
    $build['settings_section'] = [
      '#markup' => $this->getSettingsSection(),
    ];

    $build['shell_close'] = [
      '#markup' => '</div>',
    ];

    return $build;
  }
  
  /**
   * Get system statistics.
   */
  protected function getStatistics() {
    $stats = [
      'total_applications' => 0,
      'total_candidates' => 0,
    ];
    
    // Count webform submissions
    $query = \Drupal::entityQuery('webform_submission')
      ->accessCheck(FALSE);
    $stats['total_applications'] = $query->count()->execute();
    
    // Count candidates
    $query = \Drupal::entityQuery('user')
      ->condition('roles', 'candidate')
      ->accessCheck(FALSE);
    $stats['total_candidates'] = $query->count()->execute();
    
    return $stats;
  }

  /**
   * Build the unified application form and review workload table.
   */
  protected function getApplicationWorkflowCard() {
    $storage = \Drupal::entityTypeManager()->getStorage('webform');
    $webforms = [];
    foreach ($storage->loadMultiple() as $webform) {
      $settings = $webform->getThirdPartySetting('avt_opportunity', 'settings', []);
      if (($settings['form_type'] ?? '') === 'normal') {
        $webforms[$webform->id()] = $webform;
      }
    }

    uasort($webforms, static function ($a, $b) {
      return strcasecmp($a->label(), $b->label());
    });

    $totals = [];
    if ($webforms) {
      $total_query = \Drupal::database()->select('webform_submission', 'ws');
      $total_query->addField('ws', 'webform_id');
      $total_query->addExpression('COUNT(DISTINCT ws.sid)', 'submission_count');
      $total_query->condition('ws.webform_id', array_keys($webforms), 'IN');
      $total_query->groupBy('ws.webform_id');
      $totals = array_map('intval', $total_query->execute()->fetchAllKeyed());
    }

    $decisions = [];
    if ($webforms) {
      $decision_query = \Drupal::database()->select('avt_post_candidate_applications', 'app');
      $decision_query->addField('app', 'webform_id');
      $decision_query->addField('app', 'application_status');
      $decision_query->addExpression('COUNT(DISTINCT app.submission_id)', 'decision_count');
      $decision_query->condition('app.webform_id', array_keys($webforms), 'IN');
      $decision_query->groupBy('app.webform_id');
      $decision_query->groupBy('app.application_status');
      foreach ($decision_query->execute()->fetchAll(\PDO::FETCH_ASSOC) as $row) {
        $decisions[$row['webform_id']][$row['application_status']] = (int) $row['decision_count'];
      }
    }

    $rows = '';
    $all_pending = 0;
    foreach ($webforms as $webform_id => $webform) {
      $total = $totals[$webform_id] ?? 0;
      $accepted = $decisions[$webform_id]['accepted'] ?? 0;
      $rejected = $decisions[$webform_id]['rejected'] ?? 0;
      $pending = max(0, $total - $accepted - $rejected);
      $all_pending += $pending;

      if ($webform->isOpen()) {
        $workflow_label = 'Running';
        $workflow_class = 'bg-success';
      }
      elseif ($pending > 0) {
        $workflow_label = 'Pending review';
        $workflow_class = 'bg-warning text-dark';
      }
      elseif ($total > 0) {
        $workflow_label = 'Completed';
        $workflow_class = 'bg-primary';
      }
      else {
        $workflow_label = 'Closed';
        $workflow_class = 'bg-secondary';
      }

      $review_url = Url::fromRoute('avt_opportunity.general_submissions_review', [], [
        'query' => ['webform_id' => $webform_id],
      ])->toString();
      $edit_url = Url::fromRoute('entity.webform.edit_form', [
        'webform' => $webform_id,
      ])->toString();

      $rows .= '<tr>
        <td><strong>' . htmlspecialchars($webform->label()) . '</strong><br><small class="text-muted">' . htmlspecialchars($webform_id) . '</small></td>
        <td><span class="badge ' . $workflow_class . '">' . $workflow_label . '</span></td>
        <td><span class="badge bg-dark workflow-count">' . $total . '</span></td>
        <td><span class="badge bg-warning text-dark workflow-count">' . $pending . '</span></td>
        <td><span class="badge bg-success workflow-count">' . $accepted . '</span></td>
        <td><span class="badge bg-danger workflow-count">' . $rejected . '</span></td>
        <td>
          <div class="d-flex gap-2 flex-wrap">
            <a href="' . htmlspecialchars($review_url) . '" class="btn btn-primary btn-sm"><i class="bi bi-clipboard-check me-1"></i>Review</a>
            <a href="' . htmlspecialchars($edit_url) . '" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil me-1"></i>Edit form</a>
          </div>
        </td>
      </tr>';
    }

    if (!$rows) {
      $rows = '<tr><td colspan="7" class="text-center text-muted py-4">No application forms are configured.</td></tr>';
    }

    return '<div class="card shadow-sm mb-4">
      <div class="card-header text-white d-flex justify-content-between align-items-center" style="background:linear-gradient(135deg,#0b5ed7,#0b2948)">
        <span><i class="bi bi-kanban me-2"></i>Application Review Workflow</span>
        <span class="badge bg-warning text-dark">' . $all_pending . ' pending</span>
      </div>
      <div class="card-body p-0">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div><strong>Forms and review queues</strong><br><small class="text-muted">Open forms are Running. Closed forms remain available for review until decisions are complete.</small></div>
          <a href="/admin/webform" class="btn btn-outline-primary btn-sm"><i class="bi bi-ui-checks me-1"></i>Manage forms</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0 application-workflow-table">
            <thead><tr><th>Application form</th><th>Availability</th><th>Total</th><th>Pending</th><th>Accepted</th><th>Rejected</th><th>Actions</th></tr></thead>
            <tbody>' . $rows . '</tbody>
          </table>
        </div>
      </div>
    </div>';
  }
  
  /**
   * Get quick actions card.
   */
  protected function getQuickActions() {
    // Get PDF submission statistics
    $pdf_stats = $this->getPdfSubmissionStats();
    
    return '<div class="card shadow-sm mb-4">
      <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <span><i class="bi bi-lightning"></i> PDF Management</span>
        <i class="bi bi-file-earmark-pdf"></i>
      </div>
      <div class="card-body">
        <div class="d-grid gap-2">
          <a href="/opportunity-admin/submissions/pdf" class="btn btn-success position-relative">
            <i class="bi bi-inbox-fill"></i> Review PDF Submissions
            ' . ($pdf_stats['pending'] > 0 ? '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">' . $pdf_stats['pending'] . '</span>' : '') . '
          </a>
          <a href="/admin/content/opportunity/post-config/add" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Create PDF Post
          </a>
          <a href="/admin/content/opportunity/post-config" class="btn btn-outline-primary">
            <i class="bi bi-list-check"></i> Manage PDF Posts
          </a>
          <a href="/admin/webform" class="btn btn-outline-primary">
            <i class="bi bi-ui-checks"></i> Manage PDF Form
          </a>
          <a href="/admin/structure/taxonomy/manage/opportunity_categories/overview" class="btn btn-outline-primary">
            <i class="bi bi-tags"></i> Manage PDF Categories
          </a>
          <a href="/admin/structure/taxonomy/manage/department/overview" class="btn btn-outline-primary">
            <i class="bi bi-building"></i> Manage Departments
          </a>
        </div>
      </div>
    </div>';
  }

  /**
   * Get System Tools card (replaces General Actions since General forms don't have post system).
   */
  /**
   * Get General Submissions card (no post system, but has tracking, lifecycle, offers).
   */
  protected function getSystemToolsCard() {
    // Get General submission statistics
    $general_stats = $this->getGeneralSubmissionStats();
    
    $actions_html = '<div class="card shadow-sm mb-4">
      <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clipboard-data"></i> General Submissions</span>
        <i class="bi bi-list-stars"></i>
      </div>
      <div class="card-body">
        <div class="d-grid gap-2">
          <a href="/opportunity-admin/submissions/general" class="btn btn-info text-white position-relative">
            <i class="bi bi-inbox-fill"></i> Review General Submissions
            ' . ($general_stats['pending'] > 0 ? '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">' . $general_stats['pending'] . '</span>' : '') . '
          </a>
          <a href="/admin/webform" class="btn btn-outline-info">
            <i class="bi bi-ui-checks"></i> Manage General Forms
          </a>';
    
    // Add Database Management and Faculty Sync for administrators only
    $current_user = \Drupal::currentUser();
    if ($current_user->hasPermission('administer site configuration')) {
      $actions_html .= '
          <a href="/admin/content/opportunity/database" class="btn btn-outline-dark">
            <i class="bi bi-database"></i> Database Management
          </a>
          <a href="/admin/config/avt-internship/faculty-sync" class="btn btn-outline-info">
            <i class="bi bi-people-fill"></i> Faculty Sync
          </a>';
    }
    
    $actions_html .= '
        </div>
        <div class="mt-3 p-2 bg-light rounded">
          <small class="text-muted">
            <i class="bi bi-info-circle"></i> General forms have tracking, lifecycle & offers. 
            <strong>No post system</strong> - use PDF Forms for post-based applications.
          </small>
        </div>
      </div>
    </div>';
    
    return $actions_html;
  }

  /**
   * Get general (non-PDF) actions card.
   */
  protected function getGeneralActions() {
    return $this->getSystemToolsCard();
  }

  /**
   * Get Offer Management section for dashboard.
   */
  protected function getOfferManagementSection() {
    $offer_stats = $this->getOfferStatistics();
    
    return '<div class="row g-4 mt-2">
      <div class="col-12">
        <div class="card shadow-sm">
          <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: #fff;">
            <span><i class="bi bi-envelope-paper"></i> 📋 Offer Management</span>
            <i class="bi bi-send-check"></i>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <!-- Statistics Cards -->
              <div class="col-lg-3 col-md-6">
                <div class="card border-warning h-100">
                  <div class="card-body text-center py-3">
                    <h3 class="text-warning mb-1">' . $offer_stats['waiting'] . '</h3>
                    <small class="text-muted">⏳ Waiting for Offer</small>
                  </div>
                </div>
              </div>
              <div class="col-lg-3 col-md-6">
                <div class="card border-info h-100">
                  <div class="card-body text-center py-3">
                    <h3 class="text-info mb-1">' . $offer_stats['offer_sent'] . '</h3>
                    <small class="text-muted">📧 Offer Sent</small>
                  </div>
                </div>
              </div>
              <div class="col-lg-3 col-md-6">
                <div class="card border-primary h-100">
                  <div class="card-body text-center py-3">
                    <h3 class="text-primary mb-1">' . $offer_stats['joined'] . '</h3>
                    <small class="text-muted">🎓 Joined</small>
                  </div>
                </div>
              </div>
              <div class="col-lg-3 col-md-6">
                <div class="card border-success h-100">
                  <div class="card-body text-center py-3">
                    <h3 class="text-success mb-1">' . $offer_stats['completed'] . '</h3>
                    <small class="text-muted">✅ Completed</small>
                  </div>
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="col-12 mt-3">
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                  <a href="/opportunity-admin/offer-management?lifecycle=waiting" class="btn btn-warning">
                    <i class="bi bi-hourglass-split"></i> Pending Offers (' . $offer_stats['waiting'] . ')
                  </a>
                  <a href="/opportunity-admin/offer-management?lifecycle=offer_sent" class="btn btn-info text-white">
                    <i class="bi bi-envelope-check"></i> Offer Sent (' . $offer_stats['offer_sent'] . ')
                  </a>
                  <a href="/opportunity-admin/offer-management?lifecycle=joined" class="btn btn-primary">
                    <i class="bi bi-person-check"></i> Joined (' . $offer_stats['joined'] . ')
                  </a>
                  <a href="/opportunity-admin/offer-management" class="btn btn-outline-dark">
                    <i class="bi bi-list-ul"></i> View All Candidates
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get offer statistics for all accepted candidates.
   */
  protected function getOfferStatistics() {
    $stats = [
      'waiting' => 0,
      'offer_sent' => 0,
      'joined' => 0,
      'completed' => 0,
      'discontinued' => 0,
    ];
    
    $database = \Drupal::database();
    
    // Only count accepted applications
    $query = $database->select('avt_post_candidate_applications', 'a')
      ->condition('application_status', 'accepted');
    $query->addExpression('lifecycle_status', 'status');
    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('lifecycle_status');
    
    $results = $query->execute()->fetchAllAssoc('status');
    
    foreach ($results as $status => $row) {
      if (isset($stats[$status])) {
        $stats[$status] = (int) $row->count;
      }
    }
    
    return $stats;
  }

  /**
   * Get settings section card for dashboard.
   */
  protected function getSettingsSection() {
    return '<div class="row g-4 mt-2">
      <div class="col-12">
        <div class="card shadow-sm">
          <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <span><i class="bi bi-gear-fill"></i> ⚙️ Settings</span>
            <i class="bi bi-sliders"></i>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-lg-3 col-md-6">
                <a href="/opportunity-admin/email-templates" class="btn btn-warning w-100 py-3">
                  <i class="bi bi-envelope-fill d-block mb-1" style="font-size: 1.5rem;"></i>
                  📧 Email Templates
                </a>
              </div>
              <div class="col-lg-3 col-md-6">
                <a href="/admin/webform" class="btn btn-success w-100 py-3">
                  <i class="bi bi-ui-checks-grid d-block mb-1" style="font-size: 1.5rem;"></i>
                  📝 Webforms
                </a>
              </div>
              <div class="col-lg-3 col-md-6">
                <a href="/admin/structure/taxonomy" class="btn btn-info text-white w-100 py-3">
                  <i class="bi bi-tags-fill d-block mb-1" style="font-size: 1.5rem;"></i>
                  🏷️ Taxonomies
                </a>
              </div>
              <div class="col-lg-3 col-md-6">
                <a href="/admin/people" class="btn btn-primary w-100 py-3">
                  <i class="bi bi-people-fill d-block mb-1" style="font-size: 1.5rem;"></i>
                  👥 Users
                </a>
              </div>
              <div class="col-lg-3 col-md-6">
                <a href="/admin/content" class="btn btn-secondary w-100 py-3">
                  <i class="bi bi-file-earmark-text-fill d-block mb-1" style="font-size: 1.5rem;"></i>
                  📄 Content
                </a>
              </div>
              <div class="col-lg-3 col-md-6">
                <a href="/opportunity-admin/settings-overview" class="btn btn-outline-dark w-100 py-3">
                  <i class="bi bi-grid-fill d-block mb-1" style="font-size: 1.5rem;"></i>
                  🔧 All Settings
                </a>
              </div>
              ' . $this->getAdminOnlySettingsButtons() . '
            </div>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get admin-only settings buttons.
   */
  protected function getAdminOnlySettingsButtons() {
    $current_user = \Drupal::currentUser();
    $buttons = '';
    
    if ($current_user->hasPermission('administer site configuration')) {
      $buttons .= '<div class="col-lg-3 col-md-6">
                <a href="/admin/config" class="btn btn-dark w-100 py-3">
                  <i class="bi bi-tools d-block mb-1" style="font-size: 1.5rem;"></i>
                  🔧 System Config
                </a>
              </div>';
    }
    
    return $buttons;
  }

  /**
   * Get PDF submission statistics.
   */
  protected function getPdfSubmissionStats() {
    $database = \Drupal::database();
    $stats = ['total' => 0, 'pending' => 0];
    
    // Get PDF post IDs
    $posts = $database->select('avt_post_applying_config', 'p')
      ->fields('p', ['id'])
      ->condition('post_type', 'pdf')
      ->execute()
      ->fetchCol();
    
    if (empty($posts)) {
      return $stats;
    }
    
    // Count total
    $stats['total'] = $database->select('avt_post_candidate_applications', 'a')
      ->condition('post_config_id', $posts, 'IN')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    // Count pending (submitted status)
    $stats['pending'] = $database->select('avt_post_candidate_applications', 'a')
      ->condition('post_config_id', $posts, 'IN')
      ->condition('application_status', 'submitted')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $stats;
  }

  /**
   * Get General submission statistics.
   */
  protected function getGeneralSubmissionStats() {
    $database = \Drupal::database();
    $stats = ['total' => 0, 'pending' => 0];
    
    // Get non-PDF post IDs
    $posts = $database->select('avt_post_applying_config', 'p')
      ->fields('p', ['id'])
      ->condition('post_type', 'normal')
      ->execute()
      ->fetchCol();
    
    if (empty($posts)) {
      return $stats;
    }
    
    // Count total
    $stats['total'] = $database->select('avt_post_candidate_applications', 'a')
      ->condition('post_config_id', $posts, 'IN')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    // Count pending (submitted status)
    $stats['pending'] = $database->select('avt_post_candidate_applications', 'a')
      ->condition('post_config_id', $posts, 'IN')
      ->condition('application_status', 'submitted')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $stats;
  }
  
  /**
   * Get recent candidates.
   */
  protected function getRecentCandidates() {
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="bi bi-person-plus"></i> Recent Candidates</h5>
      </div>
      <div class="card-body p-0">';
    
    $query = \Drupal::entityQuery('user')
      ->condition('roles', 'candidate')
      ->sort('created', 'DESC')
      ->range(0, 5)
      ->accessCheck(FALSE);
    $uids = $query->execute();
    
    if (empty($uids)) {
      $output .= '<div class="text-center py-3"><p class="text-muted small mb-0">No candidates yet.</p></div>';
    } else {
      $users = \Drupal\user\Entity\User::loadMultiple($uids);
      $output .= '<div class="list-group list-group-flush">';
      
      foreach ($users as $user) {
        $name = $user->getDisplayName();
        $created = date('M d, Y', $user->getCreatedTime());
        
        $output .= '<a href="/user/' . $user->id() . '" class="list-group-item list-group-item-action">
          <div class="d-flex w-100 justify-content-between">
            <h6 class="mb-1">' . htmlspecialchars($name) . '</h6>
            <small class="text-muted">' . htmlspecialchars($created) . '</small>
          </div>
        </a>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div></div>';
    
    return $output;
  }
  
  /**
   * Get all opportunities table.
   */
  protected function getAllOpportunitiesTable() {
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-dark text-white">
        <h5 class="mb-0"><i class="bi bi-briefcase-fill"></i> All Opportunities</h5>
      </div>
      <div class="card-body p-0">';
    
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'opportunity')
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    $nids = $query->execute();
    
    if (empty($nids)) {
      $output .= '<div class="text-center py-4">
        <p class="text-muted mb-3">No opportunities created yet.</p>
        <a href="/node/add/opportunity" class="btn btn-primary">
          <i class="bi bi-plus-circle"></i> Create First Opportunity
        </a>
      </div>';
    } else {
      $nodes = \Drupal\node\Entity\Node::loadMultiple($nids);
      $output .= '<div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>Title</th>
              <th>Status</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($nodes as $node) {
        $title = $node->getTitle();
        $status = $node->isPublished() ? '<span class="badge bg-success">Published</span>' : '<span class="badge bg-secondary">Unpublished</span>';
        $created = date('M d, Y', $node->getCreatedTime());
        $nid = $node->id();
        
        $output .= '<tr>
          <td><strong>' . htmlspecialchars($title) . '</strong></td>
          <td>' . $status . '</td>
          <td>' . htmlspecialchars($created) . '</td>
          <td>
            <a href="/node/' . $nid . '" class="btn btn-sm btn-outline-primary" target="_blank">
              <i class="bi bi-eye"></i> View
            </a>
            <a href="/node/' . $nid . '/edit" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-pencil"></i> Edit
            </a>
          </td>
        </tr>';
      }
      
      $output .= '</tbody></table></div>';
    }
    
    $output .= '</div></div>';
    
    return $output;
  }

  /**
   * Settings overview page.
   * 
   * Provides a centralized settings management interface
   * similar to internship dean dashboard settings.
   */
  public function settingsOverview() {
    $build = [];
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    
    // Add Bootstrap Icons CSS
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'link',
        '#attributes' => [
          'rel' => 'stylesheet',
          'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css',
        ],
      ],
      'bootstrap_icons',
    ];
    
    // Add custom CSS for settings grid
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
          }
          .settings-card {
            background: #fff;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
            transition: transform 0.2s, box-shadow 0.2s;
          }
          .settings-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
          }
          .settings-card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
          }
          .settings-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
          }
          .settings-card-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
          }
          .settings-card-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
          }
          .settings-card-features {
            list-style: none;
            padding: 0;
            margin: 0 0 1rem;
          }
          .settings-card-features li {
            padding: 0.25rem 0;
            color: #555;
            font-size: 0.85rem;
          }
          .settings-card-features li::before {
            content: "✓";
            color: #28a745;
            margin-right: 0.5rem;
          }
          .btn-settings {
            width: 100%;
            padding: 0.6rem;
            font-weight: 500;
          }
          .settings-header {
            background: linear-gradient(135deg, #2c3e50 0%, #4a6278 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
          }
          .settings-header h1 {
            margin: 0;
            font-size: 1.75rem;
          }
          .settings-header p {
            margin: 0.5rem 0 0;
            opacity: 0.85;
          }
          .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #666;
            text-decoration: none;
          }
          .back-link:hover {
            color: #333;
          }
        ',
      ],
      'settings_overview_styles',
    ];
    
    // Get user role for display
    $current_user = \Drupal::currentUser();
    $user_name = $current_user->getDisplayName();
    $user_roles = $current_user->getRoles();
    $role_display = 'User';
    $role_icon = 'bi-person';
    if (in_array('administrator', $user_roles)) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $user_roles)) {
      $role_display = 'Opportunity Admin';
      $role_icon = 'bi-person-gear';
    }
    
    // Header
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-6 fw-bold mb-2">⚙️ Settings Overview</h1>
            <p class="lead mb-0">Manage system configuration for the Opportunity Management System</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-6 px-3 py-2 mb-2 d-block">
              <i class="bi ' . $role_icon . '"></i> ' . $role_display . '
            </span>
            <a href="/opportunity-admin/dashboard" class="btn btn-light btn-sm">
              <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
          </div>
        </div>
      </div>',
    ];
    
    // Settings grid
    $settings_cards = $this->getSettingsCards();
    $build['settings_grid'] = [
      '#markup' => '<div class="settings-grid">' . $settings_cards . '</div>',
    ];
    
    return $build;
  }

  /**
   * Get settings cards for the settings overview page.
   */
  protected function getSettingsCards() {
    $cards = '';
    
    // Email Templates Card
    $cards .= '<div class="settings-card">
      <div class="settings-card-header">
        <div class="settings-card-icon" style="background: #fef3c7; color: #d97706;">
          <i class="bi bi-envelope-fill"></i>
        </div>
        <h3 class="settings-card-title">📧 Email Templates</h3>
      </div>
      <p class="settings-card-description">Customize email content sent to candidates and references.</p>
      <ul class="settings-card-features">
        <li>Verification email templates</li>
        <li>Reference request emails</li>
        <li>Offer letter notifications</li>
        <li>Reminder & acceptance emails</li>
      </ul>
      <a href="/opportunity-admin/email-templates" class="btn btn-warning btn-settings">
        <i class="bi bi-pencil"></i> Manage Email Templates
      </a>
    </div>';
    
    // Post Configuration Card
    $cards .= '<div class="settings-card">
      <div class="settings-card-header">
        <div class="settings-card-icon" style="background: #dbeafe; color: #2563eb;">
          <i class="bi bi-file-earmark-post"></i>
        </div>
        <h3 class="settings-card-title">📋 Post Configuration</h3>
      </div>
      <p class="settings-card-description">Manage opportunity posts and application forms.</p>
      <ul class="settings-card-features">
        <li>Create PDF & General posts</li>
        <li>Configure application deadlines</li>
        <li>Set eligibility criteria</li>
        <li>Manage post visibility</li>
      </ul>
      <a href="/admin/content/opportunity/post-config" class="btn btn-primary btn-settings">
        <i class="bi bi-list-check"></i> Manage Posts
      </a>
    </div>';
    
    // Webform Management Card
    $cards .= '<div class="settings-card">
      <div class="settings-card-header">
        <div class="settings-card-icon" style="background: #dcfce7; color: #16a34a;">
          <i class="bi bi-ui-checks-grid"></i>
        </div>
        <h3 class="settings-card-title">📝 Webform Management</h3>
      </div>
      <p class="settings-card-description">Configure application webforms and submissions.</p>
      <ul class="settings-card-features">
        <li>Edit form fields</li>
        <li>Configure form handlers</li>
        <li>View form submissions</li>
        <li>Export submission data</li>
      </ul>
      <a href="/admin/webform" class="btn btn-success btn-settings">
        <i class="bi bi-gear"></i> Manage Webforms
      </a>
    </div>';
    
    // Taxonomy Management Card
    $cards .= '<div class="settings-card">
      <div class="settings-card-header">
        <div class="settings-card-icon" style="background: #f3e8ff; color: #9333ea;">
          <i class="bi bi-tags-fill"></i>
        </div>
        <h3 class="settings-card-title">🏷️ Categories & Departments</h3>
      </div>
      <p class="settings-card-description">Manage opportunity categories and departments.</p>
      <ul class="settings-card-features">
        <li>Opportunity categories</li>
        <li>Department taxonomy</li>
        <li>Add/Edit/Delete terms</li>
        <li>Organize hierarchies</li>
      </ul>
      <a href="/admin/structure/taxonomy" class="btn btn-secondary btn-settings" style="background: #9333ea; border-color: #9333ea;">
        <i class="bi bi-diagram-3"></i> Manage Taxonomies
      </a>
    </div>';
    
    // User Management Card
    $cards .= '<div class="settings-card">
      <div class="settings-card-header">
        <div class="settings-card-icon" style="background: #fce7f3; color: #db2777;">
          <i class="bi bi-people-fill"></i>
        </div>
        <h3 class="settings-card-title">👥 User Management</h3>
      </div>
      <p class="settings-card-description">Manage candidates, faculty, and administrators.</p>
      <ul class="settings-card-features">
        <li>View all users</li>
        <li>Manage user roles</li>
        <li>Candidate accounts</li>
        <li>Faculty permissions</li>
      </ul>
      <a href="/admin/people" class="btn btn-settings" style="background: #db2777; border-color: #db2777; color: white;">
        <i class="bi bi-person-gear"></i> Manage Users
      </a>
    </div>';
    
    // Content Management Card
    $cards .= '<div class="settings-card">
      <div class="settings-card-header">
        <div class="settings-card-icon" style="background: #e0e7ff; color: #4f46e5;">
          <i class="bi bi-file-earmark-text-fill"></i>
        </div>
        <h3 class="settings-card-title">📄 Content Management</h3>
      </div>
      <p class="settings-card-description">Manage opportunity content and pages.</p>
      <ul class="settings-card-features">
        <li>Opportunity nodes</li>
        <li>Information pages</li>
        <li>Content moderation</li>
        <li>URL aliases</li>
      </ul>
      <a href="/admin/content" class="btn btn-settings" style="background: #4f46e5; border-color: #4f46e5; color: white;">
        <i class="bi bi-folder"></i> Manage Content
      </a>
    </div>';
    
    // Database Management Card (Admin only)
    $current_user = \Drupal::currentUser();
    if ($current_user->hasPermission('administer site configuration')) {
      $cards .= '<div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-database-fill-gear"></i>
          </div>
          <h3 class="settings-card-title">🗄️ Database Management</h3>
        </div>
        <p class="settings-card-description">Advanced database operations (Admin only).</p>
        <ul class="settings-card-features">
          <li>View application data</li>
          <li>Export records</li>
          <li>Data cleanup tools</li>
          <li>System maintenance</li>
        </ul>
        <a href="/admin/content/opportunity/database" class="btn btn-danger btn-settings">
          <i class="bi bi-database"></i> Database Tools
        </a>
      </div>';
    }
    
    // System Configuration Card (Admin only)
    if ($current_user->hasPermission('administer site configuration')) {
      $cards .= '<div class="settings-card">
        <div class="settings-card-header">
          <div class="settings-card-icon" style="background: #f1f5f9; color: #475569;">
            <i class="bi bi-sliders"></i>
          </div>
          <h3 class="settings-card-title">🔧 System Configuration</h3>
        </div>
        <p class="settings-card-description">Core Drupal system settings.</p>
        <ul class="settings-card-features">
          <li>Site configuration</li>
          <li>Performance settings</li>
          <li>Module management</li>
          <li>Cache operations</li>
        </ul>
        <a href="/admin/config" class="btn btn-dark btn-settings">
          <i class="bi bi-tools"></i> System Config
        </a>
      </div>';
    }
    
    return $cards;
  }

}
