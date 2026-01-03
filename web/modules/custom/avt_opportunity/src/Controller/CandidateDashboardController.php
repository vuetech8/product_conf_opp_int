<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;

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
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    return $instance;
  }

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
    
    // Get user role for display
    $user_roles = $current_user->getRoles();
    $role_display = 'Candidate';
    $role_icon = 'bi-person-badge';
    if (in_array('administrator', $user_roles)) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    }
    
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
              <i class="bi ' . $role_icon . '"></i> ' . $role_display . '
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
   * Shows only webforms that are currently open for submissions.
   */
  protected function getAvailableOpportunitiesGrid($uid) {
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-info text-white">
        <h4 class="mb-0"><i class="bi bi-briefcase"></i> Available Opportunities</h4>
      </div>
      <div class="card-body">
        <div class="row g-4">';

    // Get all webforms (we'll filter by status)
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $webform_ids = $webform_storage->getQuery()
      ->accessCheck(TRUE)
      ->execute();
    
    $available_webforms = [];
    $now = new \DateTime();
    
    if (!empty($webform_ids)) {
      $webforms = $webform_storage->loadMultiple($webform_ids);
      
      foreach ($webforms as $webform) {
        $status = $webform->get('status');
        
        // Skip closed webforms
        if ($status === 'closed') {
          continue;
        }
        
        // For open webforms, always show
        if ($status === 'open') {
          $available_webforms[] = $webform;
          continue;
        }
        
        // For scheduled webforms, check if current date is within open/close range
        if ($status === 'scheduled') {
          $open_date = $webform->get('open');
          $close_date = $webform->get('close');
          
          // Check if we're within the scheduled period
          $is_open = TRUE;
          
          if ($open_date) {
            $open_datetime = new \DateTime($open_date);
            if ($now < $open_datetime) {
              $is_open = FALSE; // Not yet open
            }
          }
          
          if ($close_date && $is_open) {
            $close_datetime = new \DateTime($close_date);
            if ($now > $close_datetime) {
              $is_open = FALSE; // Already closed
            }
          }
          
          if ($is_open) {
            $available_webforms[] = $webform;
          }
        }
      }
    }
    
    if (empty($available_webforms)) {
      $output .= '<div class="col-12"><div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No opportunities available at this time. Please check back later.
      </div></div>';
    }
    else {
      foreach ($available_webforms as $webform) {
        $output .= '<div class="col-md-6 col-lg-4">
          <div class="card h-100 shadow-sm opportunity-card">
            <div class="card-body">
              <h5 class="card-title">' . htmlspecialchars($webform->label()) . '</h5>
              <a href="/webform/' . $webform->id() . '" class="btn btn-primary btn-sm">
                <i class="bi bi-arrow-right-circle"></i> Apply
              </a>
            </div>
          </div>
        </div>';
      }
    }

    $output .= '</div></div></div>';

    return $output;
  }

  /**
   * Opportunity posts page - shows available posts for a specific webform.
   */
  public function opportunityPosts($webform_id) {
    $webform = \Drupal::entityTypeManager()->getStorage('webform')->load($webform_id);
    
    if (!$webform) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }
    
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
    
    // Add custom styles
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .opportunity-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          }
          .post-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
            transition: all 0.3s ease;
          }
        ',
      ],
      'opportunity_posts_styles',
    ];
    
    // Header
    $build['header'] = [
      '#markup' => '<div class="opportunity-header text-white py-4 px-4 rounded-3 shadow-sm mb-4">
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="/candidate/dashboard" class="text-white-50">Dashboard</a></li>
            <li class="breadcrumb-item active text-white" aria-current="page">' . htmlspecialchars($webform->label()) . '</li>
          </ol>
        </nav>
        <h1 class="display-6 fw-bold mb-2">' . htmlspecialchars($webform->label()) . '</h1>
        <p class="lead mb-0">Select a position to apply</p>
      </div>',
    ];
    
    // Get posts for this webform
    $posts = $this->postConfigService->getActivePosts();
    $filtered_posts = array_filter($posts, function($post) use ($webform_id) {
      return $post['webform_id'] === $webform_id;
    });
    
    $build['posts_container'] = [
      '#markup' => '<div class="container-fluid"><div class="row g-4">',
    ];
    
    if (empty($filtered_posts)) {
      $build['no_posts'] = [
        '#markup' => '<div class="col-12"><div class="alert alert-info">
          <i class="bi bi-info-circle"></i> No positions available for this opportunity at this time.
        </div></div>',
      ];
    }
    else {
      $posts_html = '';
      foreach ($filtered_posts as $post) {
        $labels = [];
        if (!empty($post['batch_name'])) {
          $labels[] = '<span class="badge bg-primary me-1">' . htmlspecialchars($post['batch_name']) . '</span>';
        }
        if (!empty($post['start_date']) && !empty($post['end_date'])) {
          $labels[] = '<span class="badge bg-secondary me-1">' . date('M j', $post['start_date']) . ' - ' . date('M j, Y', $post['end_date']) . '</span>';
        }
        
        $type_mode = strtoupper($post['post_type']) . ' / ' . ucfirst($post['post_mode']);
        $labels[] = '<span class="badge bg-info">' . $type_mode . '</span>';
        
        $apply_url = '/webform/' . $webform_id . '?post_id=' . $post['post_id'];
        
        $posts_html .= '<div class="col-md-6 col-lg-4">
          <div class="card h-100 shadow-sm post-card">
            <div class="card-body">
              <h5 class="card-title mb-3">' . htmlspecialchars($post['post_title']) . '</h5>
              <div class="mb-3">' . implode('', $labels) . '</div>
              <a href="' . $apply_url . '" class="btn btn-success">
                <i class="bi bi-arrow-right-circle"></i> Apply Now
              </a>
            </div>
          </div>
        </div>';
      }
      
      $build['posts'] = [
        '#markup' => $posts_html,
      ];
    }
    
    $build['posts_container_close'] = [
      '#markup' => '</div></div>',
    ];
    
    // Back button
    $build['back_button'] = [
      '#markup' => '<div class="mt-4">
        <a href="/candidate/dashboard" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
      </div>',
    ];
    
    return $build;
  }

}
