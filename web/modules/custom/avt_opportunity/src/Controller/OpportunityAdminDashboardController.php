<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;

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
        ',
      ],
      'admin_dashboard_styles',
    ];
    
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
              <i class="bi bi-shield-check"></i> Administrator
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
    
    // Main content area with two columns
    $build['main_layout'] = [
      '#markup' => '<div class="row g-4">',
    ];
    
    // Two-column layout for PDF and General actions
    $build['actions_row'] = [
      '#markup' => '<div class="row g-4">
        <div class="col-lg-6">
          ' . $this->getQuickActions() . '
        </div>
        <div class="col-lg-6">
          ' . $this->getGeneralActions() . '
        </div>
      </div>',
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
   * Get quick actions card.
   */
  protected function getQuickActions() {
    return '<div class="card shadow-sm mb-4">
      <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <span><i class="bi bi-lightning"></i> PDF Management</span>
        <i class="bi bi-file-earmark-pdf"></i>
      </div>
      <div class="card-body">
        <div class="d-grid gap-2">
          <a href="/admin/content/opportunity/post-config/add" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Create PDF Post
          </a>
          <a href="/admin/content/opportunity/post-config" class="btn btn-outline-primary">
            <i class="bi bi-list-check"></i> Manage PDF Posts
          </a>
          <a href="/admin/structure/webform" class="btn btn-outline-primary">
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
   * Get general (non-PDF) actions card.
   */
  protected function getGeneralActions() {
    $actions_html = '<div class="card shadow-sm mb-4">
      <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <span><i class="bi bi-gear"></i> General Opportunities</span>
        <i class="bi bi-list-stars"></i>
      </div>
      <div class="card-body">
        <div class="d-grid gap-2">
          <a href="/admin/content/opportunity/post-config/add" class="btn btn-secondary">
            <i class="bi bi-plus-circle"></i> Create General Post
          </a>
          <a href="/admin/content/opportunity/post-config" class="btn btn-outline-secondary">
            <i class="bi bi-list-check"></i> Manage General Posts
          </a>
          <a href="/admin/structure/webform" class="btn btn-outline-secondary">
            <i class="bi bi-ui-checks"></i> Manage General Forms
          </a>';
    
    // Add Database Management for administrators only
    $current_user = \Drupal::currentUser();
    if ($current_user->hasRole('administrator')) {
      $actions_html .= '
          <a href="/admin/content/opportunity/database" class="btn btn-outline-dark">
            <i class="bi bi-database"></i> Database Management
          </a>';
    }
    
    $actions_html .= '
        </div>
      </div>
    </div>';
    
    return $actions_html;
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

}
