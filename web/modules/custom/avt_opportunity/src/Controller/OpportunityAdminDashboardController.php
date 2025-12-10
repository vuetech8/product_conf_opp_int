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
    
    // Statistics cards
    $stats = $this->getStatistics();
    $build['statistics'] = [
      '#markup' => '<div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
          <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body bg-gradient-primary text-white rounded-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h6 class="text-white-50 mb-2">Total Opportunities</h6>
                  <h2 class="mb-0 fw-bold">' . $stats['total_opportunities'] . '</h2>
                </div>
                <div>
                  <i class="bi bi-briefcase display-4 opacity-50"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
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
        <div class="col-lg-3 col-md-6">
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
        <div class="col-lg-3 col-md-6">
          <div class="card stat-card shadow-sm h-100 border-0">
            <div class="card-body bg-gradient-info text-white rounded-3">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h6 class="text-white-50 mb-2">Open Opportunities</h6>
                  <h2 class="mb-0 fw-bold">' . $stats['open_opportunities'] . '</h2>
                </div>
                <div>
                  <i class="bi bi-door-open display-4 opacity-50"></i>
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
    
    // Recent applications
    $build['recent_applications'] = [
      '#markup' => '<div class="col-lg-8">
        ' . $this->getRecentApplications() . '
      </div>',
    ];
    
    // Quick actions + Recent candidates
    $build['sidebar'] = [
      '#markup' => '<div class="col-lg-4">
        ' . $this->getQuickActions() . '
        ' . $this->getRecentCandidates() . '
      </div>',
    ];
    
    $build['main_layout_close'] = [
      '#markup' => '</div>',
    ];
    
    // All opportunities section
    $build['all_opportunities'] = [
      '#markup' => '<div class="mt-4">' . $this->getAllOpportunitiesTable() . '</div>',
    ];

    return $build;
  }
  
  /**
   * Get system statistics.
   */
  protected function getStatistics() {
    $stats = [
      'total_opportunities' => 0,
      'total_applications' => 0,
      'total_candidates' => 0,
      'open_opportunities' => 0,
    ];
    
    // Count opportunities
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'opportunity')
      ->accessCheck(FALSE);
    $stats['total_opportunities'] = $query->count()->execute();
    
    // Count open opportunities
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'opportunity')
      ->condition('status', 1)
      ->accessCheck(FALSE);
    $stats['open_opportunities'] = $query->count()->execute();
    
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
   * Get recent applications table.
   */
  protected function getRecentApplications() {
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Applications</h5>
      </div>
      <div class="card-body p-0">';
    
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->sort('created', 'DESC')
      ->range(0, 10)
      ->accessCheck(FALSE);
    $submission_ids = $query->execute();
    
    if (empty($submission_ids)) {
      $output .= '<div class="text-center py-4"><p class="text-muted mb-0">No applications yet.</p></div>';
    } else {
      $submissions = $submission_storage->loadMultiple($submission_ids);
      $output .= '<div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>Candidate</th>
              <th>Opportunity</th>
              <th>Submitted</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($submissions as $submission) {
        $webform = $submission->getWebform();
        $user = $submission->getOwner();
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        
        $output .= '<tr>
          <td>' . htmlspecialchars($user->getDisplayName()) . '</td>
          <td>' . htmlspecialchars($webform->label()) . '</td>
          <td><small class="text-muted">' . htmlspecialchars($created) . '</small></td>
          <td>
            <a href="/webform/' . $webform->id() . '/submissions/' . $submission->id() . '" class="btn btn-sm btn-outline-primary">
              <i class="bi bi-eye"></i> View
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
   * Get quick actions card.
   */
  protected function getQuickActions() {
    return '<div class="card shadow-sm mb-4">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
      </div>
      <div class="card-body">
        <div class="d-grid gap-2">
          <a href="/node/add/opportunity" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Create Opportunity
          </a>
          <a href="/admin/structure/webform" class="btn btn-outline-primary">
            <i class="bi bi-ui-checks"></i> Manage Forms
          </a>
          <a href="/admin/people" class="btn btn-outline-primary">
            <i class="bi bi-people"></i> Manage Users
          </a>
          <a href="/admin/content" class="btn btn-outline-primary">
            <i class="bi bi-files"></i> View All Content
          </a>
        </div>
      </div>
    </div>';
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
