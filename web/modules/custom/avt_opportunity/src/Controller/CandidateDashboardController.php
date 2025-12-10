<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\User;

/**
 * Controller for candidate dashboard functionality.
 * 
 * Provides candidate-specific opportunity features:
 * - View available opportunities
 * - Apply for opportunities
 * - Track application status
 * - Manage profile and submissions
 */
class CandidateDashboardController extends ControllerBase {

  /**
   * Candidate dashboard - main landing page.
   */
  public function candidateDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $uid = $current_user->id();
    $user = User::load($uid);
    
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
          .profile-picture, .profile-picture-placeholder {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto;
            display: block;
            border: 3px solid #0d6efd;
          }
          .profile-picture-placeholder {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
          }
          .profile-initial {
            color: white;
            font-size: 2rem;
            font-weight: bold;
          }
          .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          }
        ',
      ],
      'candidate_dashboard_styles',
    ];
    
    // Header with Bootstrap
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-5 fw-bold mb-2">👋 Welcome, ' . htmlspecialchars($user_name) . '</h1>
            <p class="lead mb-0">Explore opportunities and manage your applications</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-5 px-3 py-2">
              <i class="bi bi-person-badge"></i> Candidate
            </span>
          </div>
        </div>
      </div>',
    ];
    
    // Two column layout with Bootstrap
    $build['dashboard_layout'] = [
      '#markup' => '<div class="container-fluid"><div class="row g-4">',
    ];
    
    // LEFT SIDEBAR: Profile + My Applications
    $build['left_sidebar'] = [
      '#markup' => '<div class="col-lg-3 col-md-4">
        ' . $this->getUserProfileCard($user) . '
        ' . $this->getMyApplicationsList($uid) . '
      </div>',
    ];
    
    // RIGHT CONTENT: Available Opportunities
    $build['right_content'] = [
      '#markup' => '<div class="col-lg-9 col-md-8">
        ' . $this->getAvailableOpportunitiesGrid($uid) . '
      </div>',
    ];
    
    $build['dashboard_layout_close'] = [
      '#markup' => '</div></div>',
    ];

    return $build;
  }

  /**
   * Get user profile card.
   */
  protected function getUserProfileCard($user) {
    $name = $user->getDisplayName();
    $email = $user->getEmail();
    $created = $user->getCreatedTime();
    $created_date = date('M Y', $created);
    
    // Get user picture if available
    $user_picture = '';
    if ($user->hasField('user_picture') && !$user->get('user_picture')->isEmpty()) {
      $picture_file = $user->get('user_picture')->entity;
      if ($picture_file) {
        $picture_url = \Drupal::service('file_url_generator')->generateAbsoluteString($picture_file->getFileUri());
        $user_picture = '<img src="' . $picture_url . '" alt="Profile picture" class="profile-picture">';
      }
    }
    
    if (empty($user_picture)) {
      $user_picture = '<div class="profile-picture-placeholder">
        <span class="profile-initial">' . strtoupper(substr($name, 0, 1)) . '</span>
      </div>';
    }
    
    return '<div class="card shadow-sm mb-4">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-person-circle"></i> My Profile</h5>
      </div>
      <div class="card-body text-center">
        ' . $user_picture . '
        <h5 class="card-title mt-3 mb-1">' . htmlspecialchars($name) . '</h5>
        <p class="text-muted small mb-2"><i class="bi bi-envelope"></i> ' . htmlspecialchars($email) . '</p>
        <p class="text-muted small"><i class="bi bi-calendar-check"></i> Member since ' . htmlspecialchars($created_date) . '</p>
      </div>
      <div class="card-footer bg-transparent">
        <a href="/user/' . $user->id() . '/edit" class="btn btn-outline-primary btn-sm w-100">
          <i class="bi bi-pencil"></i> Edit Profile
        </a>
      </div>
    </div>';
  }
  
  /**
   * Get my applications list for sidebar.
   */
  protected function getMyApplicationsList($uid) {
    // Get webform submissions for this user
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('uid', $uid)
      ->sort('created', 'DESC')
      ->range(0, 5)
      ->accessCheck(FALSE);
    $submission_ids = $query->execute();
    
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> My Applications <span class="badge bg-light text-success">' . count($submission_ids) . '</span></h5>
      </div>
      <div class="card-body p-0">';
    
    if (empty($submission_ids)) {
      $output .= '<div class="text-center py-4 px-3">
        <p class="text-muted mb-2">You haven\'t submitted any applications yet.</p>
        <p class="small text-muted">Browse available opportunities to apply!</p>
      </div>';
    } else {
      $submissions = $submission_storage->loadMultiple($submission_ids);
      $output .= '<div class="list-group list-group-flush">';
      
      foreach ($submissions as $submission) {
        $webform = $submission->getWebform();
        $title = $webform->label();
        $created = date('M d, Y', $submission->getCreatedTime());
        
        $output .= '<a href="/webform/' . $webform->id() . '/submissions/' . $submission->id() . '" class="list-group-item list-group-item-action">
          <div class="d-flex w-100 justify-content-between">
            <h6 class="mb-1">' . htmlspecialchars($title) . '</h6>
            <small class="text-muted">' . htmlspecialchars($created) . '</small>
          </div>
          <p class="mb-1 small text-muted"><i class="bi bi-check-circle"></i> Submitted</p>
        </a>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div></div>';
    
    return $output;
  }
  
  /**
   * Get available opportunities grid.
   */
  protected function getAvailableOpportunitiesGrid($uid) {
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-info text-white">
        <h4 class="mb-0"><i class="bi bi-briefcase"></i> Available Opportunities</h4>
      </div>
      <div class="card-body">
        <div class="row g-4">';
    
    // Load opportunity nodes (you'll need to create this content type)
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'opportunity')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->range(0, 12)
      ->accessCheck(TRUE);
    $nids = $query->execute();
    
    if (empty($nids)) {
      $output .= '<div class="col-12"><div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No opportunities available at this time. Please check back later.
      </div></div>';
    } else {
      $nodes = \Drupal\node\Entity\Node::loadMultiple($nids);
      
      foreach ($nodes as $node) {
        $title = $node->getTitle();
        $nid = $node->id();
        $url = $node->toUrl()->toString();
        
        $output .= '<div class="col-md-6 col-lg-4">
          <div class="card h-100 shadow-sm">
            <div class="card-body">
              <h5 class="card-title">' . htmlspecialchars($title) . '</h5>
              <a href="' . $url . '" class="btn btn-primary btn-sm mt-2">
                <i class="bi bi-arrow-right-circle"></i> View Details
              </a>
            </div>
          </div>
        </div>';
      }
    }
    
    $output .= '</div></div></div>';
    
    return $output;
  }

}
