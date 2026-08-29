<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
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
   * The database connection.
   */
  protected Connection $database;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    $instance->database = $container->get('database');
    return $instance;
  }

  /**
   * Candidate dashboard - main landing page.
   */
  public function candidateDashboard() {
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    $user = User::load($uid);
    $user_name = $this->getCandidateDisplayName($user);
    
    $build = [];
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    $build['#attached']['library'][] = 'avt_opportunity/candidate-dashboard';
    
    // Get user role for display
    $user_roles = $current_user->getRoles();
    $role_display = 'Candidate';
    $role_icon = 'bi-person-badge';
    if (in_array('administrator', $user_roles) || $current_user->hasPermission('administer users')) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    }

    $build['dashboard_open'] = [
      '#markup' => '<div class="candidate-dashboard">',
    ];

    $build['header'] = [
      '#markup' => '<section class="candidate-dashboard__hero">
        <div class="candidate-dashboard__hero-content">
          <div>
            <span class="candidate-dashboard__eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Candidate portal</span>
            <h1>Welcome back, ' . Html::escape($user_name) . '</h1>
            <p>Find open opportunities, manage your profile, and track every application from one place.</p>
          </div>
          <span class="candidate-dashboard__role"><i class="bi ' . $role_icon . '" aria-hidden="true"></i> ' . Html::escape($role_display) . '</span>
        </div>
      </section>',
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
        ' . $this->getNotificationsPreview($uid) . '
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

    $build['dashboard_close'] = [
      '#markup' => '</div>',
    ];

    return $build;
  }

  /**
   * Displays every tracked application owned by the current candidate.
   */
  public function applications(): array {
    $applications = $this->getCandidateApplications((int) $this->currentUser()->id());
    $content = '<div class="candidate-portal-page candidate-applications-page">
      ' . $this->getPortalPageHeader('bi-file-earmark-text', 'My Applications', 'Review submissions and follow each application through the selection process.') . '
      <div class="candidate-portal-page__content">';

    if (!$applications) {
      $content .= '<div class="candidate-dashboard__empty-state candidate-dashboard__empty-state--large">
        <i class="bi bi-folder2-open" aria-hidden="true"></i>
        <p>No applications have been submitted yet.</p>
        <small>Return to the dashboard to browse currently open opportunities.</small>
        <a class="candidate-portal-page__primary-action" href="/candidate/dashboard">Browse opportunities</a>
      </div>';
    }
    else {
      $content .= '<div class="candidate-application-grid">';
      foreach ($applications as $application) {
        $title = $this->getApplicationTitle($application);
        $application_status = $this->formatStatus($application['application_status'] ?? 'submitted');
        $lifecycle_status = $this->formatStatus($application['lifecycle_status'] ?? 'waiting');
        $status_class = $this->getStatusClass($application['application_status'] ?? 'submitted');
        $submission_url = '/webform/' . rawurlencode((string) $application['webform_id']) . '/submissions/' . (int) $application['submission_id'];

        $content .= '<article class="candidate-application-card">
          <div class="candidate-application-card__topline">
            <span class="candidate-status candidate-status--' . $status_class . '">' . Html::escape($application_status) . '</span>
            <time datetime="' . date('Y-m-d', (int) $application['applied_at']) . '">' . date('M d, Y', (int) $application['applied_at']) . '</time>
          </div>
          <h2>' . Html::escape($title) . '</h2>
          <dl>
            <div><dt>Application ID</dt><dd>#' . (int) $application['submission_id'] . '</dd></div>
            <div><dt>Current stage</dt><dd>' . Html::escape($lifecycle_status) . '</dd></div>
          </dl>
          <a class="candidate-application-card__action" href="' . Html::escape($submission_url) . '">View submission <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </article>';
      }
      $content .= '</div>';
    }

    $content .= '</div></div>';

    return [
      '#markup' => $content,
      '#attached' => [
        'library' => ['avt_opportunity/candidate-dashboard'],
      ],
    ];
  }

  /**
   * Displays candidate-facing submission and status notifications.
   */
  public function notifications(): array {
    $notifications = $this->getCandidateNotifications((int) $this->currentUser()->id());
    $content = '<div class="candidate-portal-page candidate-notifications-page">
      ' . $this->getPortalPageHeader('bi-bell', 'Notifications', 'Application receipts and selection-status updates are collected here.') . '
      <div class="candidate-portal-page__content">';

    if (!$notifications) {
      $content .= '<div class="candidate-dashboard__empty-state candidate-dashboard__empty-state--large">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <p>No notifications yet.</p>
        <small>Application confirmations and status changes will appear here.</small>
      </div>';
    }
    else {
      $content .= '<div class="candidate-notification-list">';
      foreach ($notifications as $notification) {
        $content .= '<a class="candidate-notification candidate-notification--' . Html::escape($notification['tone']) . '" href="' . Html::escape($notification['url']) . '">
          <span class="candidate-notification__icon"><i class="bi ' . Html::escape($notification['icon']) . '" aria-hidden="true"></i></span>
          <span class="candidate-notification__body">
            <strong>' . Html::escape($notification['title']) . '</strong>
            <span>' . Html::escape($notification['message']) . '</span>
            <time datetime="' . date(DATE_ATOM, $notification['created']) . '">' . date('M d, Y · h:i A', $notification['created']) . '</time>
          </span>
          <i class="bi bi-chevron-right candidate-notification__arrow" aria-hidden="true"></i>
        </a>';
      }
      $content .= '</div>';
    }

    $content .= '</div></div>';

    return [
      '#markup' => $content,
      '#attached' => [
        'library' => ['avt_opportunity/candidate-dashboard'],
      ],
    ];
  }

  /**
   * Builds a consistent heading for candidate portal pages.
   */
  protected function getPortalPageHeader(string $icon, string $title, string $description): string {
    return '<header class="candidate-portal-page__header">
      <span class="candidate-portal-page__header-icon"><i class="bi ' . Html::escape($icon) . '" aria-hidden="true"></i></span>
      <div><span class="candidate-dashboard__eyebrow">Candidate portal</span><h1>' . Html::escape($title) . '</h1><p>' . Html::escape($description) . '</p></div>
    </header>';
  }

  /**
   * Loads tracked applications for a candidate.
   */
  protected function getCandidateApplications(int $uid, ?int $limit = NULL): array {
    if (!$this->database->schema()->tableExists('avt_post_candidate_applications')) {
      return [];
    }

    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->leftJoin('avt_post_applying_config', 'p', 'p.id = a.post_config_id');
    $query->fields('a', [
      'id',
      'submission_id',
      'webform_id',
      'application_status',
      'lifecycle_status',
      'applied_at',
    ]);
    $query->fields('p', ['post_title', 'post_code']);
    $query->condition('a.candidate_uid', $uid);
    $query->orderBy('a.applied_at', 'DESC');
    if ($limit) {
      $query->range(0, $limit);
    }

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Counts tracked applications for a candidate.
   */
  protected function getCandidateApplicationCount(int $uid): int {
    if (!$this->database->schema()->tableExists('avt_post_candidate_applications')) {
      return 0;
    }

    return (int) $this->database->select('avt_post_candidate_applications', 'a')
      ->condition('candidate_uid', $uid)
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Creates the candidate notification stream from application audit data.
   */
  protected function getCandidateNotifications(int $uid, ?int $limit = NULL): array {
    $notifications = [];
    $applications = $this->getCandidateApplications($uid);

    foreach ($applications as $application) {
      $notifications[] = [
        'title' => 'Application received',
        'message' => $this->getApplicationTitle($application) . ' was submitted successfully.',
        'created' => (int) $application['applied_at'],
        'url' => '/webform/' . rawurlencode((string) $application['webform_id']) . '/submissions/' . (int) $application['submission_id'],
        'icon' => 'bi-check2-circle',
        'tone' => 'success',
      ];
    }

    if ($this->database->schema()->tableExists('avt_opportunity_status_history')) {
      $query = $this->database->select('avt_opportunity_status_history', 'h');
      $query->innerJoin('avt_post_candidate_applications', 'a', 'a.id = h.application_id');
      $query->leftJoin('avt_post_applying_config', 'p', 'p.id = a.post_config_id');
      $query->fields('h', ['status_type', 'new_status', 'created_at']);
      $query->fields('a', ['submission_id', 'webform_id']);
      $query->fields('p', ['post_title', 'post_code']);
      $query->condition('a.candidate_uid', $uid);
      $query->orderBy('h.created_at', 'DESC');

      foreach ($query->execute()->fetchAll(\PDO::FETCH_ASSOC) as $update) {
        $status = $this->formatStatus($update['new_status']);
        $tone = $this->getStatusClass($update['new_status']);
        $notifications[] = [
          'title' => $update['status_type'] === 'lifecycle_status' ? 'Application stage updated' : 'Application status updated',
          'message' => $this->getApplicationTitle($update) . ' is now ' . $status . '.',
          'created' => (int) $update['created_at'],
          'url' => '/webform/' . rawurlencode((string) $update['webform_id']) . '/submissions/' . (int) $update['submission_id'],
          'icon' => $tone === 'negative' ? 'bi-exclamation-circle' : 'bi-arrow-repeat',
          'tone' => $tone,
        ];
      }
    }

    usort($notifications, static fn(array $a, array $b): int => $b['created'] <=> $a['created']);

    return $limit ? array_slice($notifications, 0, $limit) : $notifications;
  }

  /**
   * Gets a human-readable opportunity title from an application record.
   */
  protected function getApplicationTitle(array $application): string {
    if (!empty($application['post_title'])) {
      return $application['post_title'];
    }
    if (!empty($application['post_code'])) {
      return $application['post_code'];
    }
    if (!empty($application['webform_id'])) {
      $webform = $this->entityTypeManager()->getStorage('webform')->load($application['webform_id']);
      if ($webform) {
        return $webform->label();
      }
    }

    return 'Opportunity application';
  }

  /**
   * Formats a stored workflow status for candidates.
   */
  protected function formatStatus(string $status): string {
    $labels = [
      'submitted' => 'Submitted',
      'under_review' => 'Under review',
      'accepted' => 'Accepted',
      'approved' => 'Approved',
      'selected' => 'Selected',
      'rejected' => 'Not selected',
      'waiting' => 'Awaiting review',
      'offer_sent' => 'Offer sent',
      'offer_accept' => 'Offer accepted',
      'offer_reject' => 'Offer declined',
      'joined' => 'Joined',
      'completed' => 'Completed',
      'not_joined' => 'Not joined',
      'discontinued' => 'Discontinued',
    ];

    return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
  }

  /**
   * Maps a workflow status to a visual tone.
   */
  protected function getStatusClass(string $status): string {
    if (in_array($status, ['accepted', 'approved', 'selected', 'offer_accept', 'joined', 'completed'], TRUE)) {
      return 'positive';
    }
    if (in_array($status, ['rejected', 'offer_reject', 'not_joined', 'discontinued'], TRUE)) {
      return 'negative';
    }

    return 'pending';
  }

  /**
   * Gets the candidate's full name, falling back to the account name.
   */
  protected function getCandidateDisplayName(User $user): string {
    if ($user->hasField('field_full_name') && !$user->get('field_full_name')->isEmpty()) {
      return $user->get('field_full_name')->value;
    }

    return $user->getDisplayName();
  }

  /**
   * Get user profile card.
   */
  protected function getUserProfileCard($user) {
    $name = $this->getCandidateDisplayName($user);
    $email = $user->getEmail();
    $created = $user->getCreatedTime();
    $created_date = date('M Y', $created);
    
    // Get user picture if available
    $user_picture = '';
    if ($user->hasField('user_picture') && !$user->get('user_picture')->isEmpty()) {
      $picture_file = $user->get('user_picture')->entity;
      if ($picture_file) {
        $picture_url = \Drupal::service('file_url_generator')->generateAbsoluteString($picture_file->getFileUri());
        $user_picture = '<img src="' . Html::escape($picture_url) . '" alt="Profile picture" class="profile-picture">';
      }
    }
    
    if (empty($user_picture)) {
      $user_picture = '<div class="profile-picture-placeholder">
        <span class="profile-initial">' . Html::escape(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>
      </div>';
    }
    
    return '<div class="card candidate-dashboard-card candidate-profile-card mb-4">
      <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-person-circle"></i> My Profile</h5>
      </div>
      <div class="card-body text-center">
        ' . $user_picture . '
        <h5 class="card-title mt-3 mb-1">' . Html::escape($name) . '</h5>
        <p class="candidate-profile-card__detail"><i class="bi bi-envelope"></i> ' . Html::escape($email) . '</p>
        <p class="candidate-profile-card__detail"><i class="bi bi-calendar-check"></i> Member since ' . Html::escape($created_date) . '</p>
      </div>
      <div class="card-footer bg-transparent">
        <a href="/user/' . $user->id() . '/edit" class="btn candidate-dashboard__secondary-action w-100">
          <i class="bi bi-pencil"></i> Edit Profile
        </a>
      </div>
    </div>';
  }
  
  /**
   * Get my applications list for sidebar.
   */
  protected function getMyApplicationsList($uid) {
    $applications = $this->getCandidateApplications((int) $uid, 5);
    $application_count = $this->getCandidateApplicationCount((int) $uid);
    
    $output = '<div class="card candidate-dashboard-card candidate-applications-card">
      <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> My Applications <span class="badge bg-light text-success">' . $application_count . '</span></h5>
      </div>
      <div class="card-body p-0">';
    
    if (!$applications) {
      $output .= '<div class="candidate-dashboard__empty-state">
        <i class="bi bi-folder2-open" aria-hidden="true"></i>
        <p>You haven\'t submitted any applications yet.</p>
        <small>Choose an open opportunity to get started.</small>
      </div>';
    }
    else {
      $output .= '<div class="list-group list-group-flush">';
      
      foreach ($applications as $application) {
        $title = $this->getApplicationTitle($application);
        $created = date('M d, Y', (int) $application['applied_at']);
        $status = $this->formatStatus($application['application_status'] ?? 'submitted');
        $url = '/webform/' . rawurlencode((string) $application['webform_id']) . '/submissions/' . (int) $application['submission_id'];
        
        $output .= '<a href="' . Html::escape($url) . '" class="list-group-item list-group-item-action candidate-application-item">
          <div class="d-flex w-100 justify-content-between">
            <h6 class="mb-1">' . Html::escape($title) . '</h6>
            <small class="text-muted">' . Html::escape($created) . '</small>
          </div>
          <p class="mb-1 small text-muted"><i class="bi bi-check-circle"></i> ' . Html::escape($status) . '</p>
        </a>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div><div class="card-footer bg-transparent">
      <a href="/candidate/applications" class="candidate-dashboard__text-link">View all applications <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div></div>';
    
    return $output;
  }

  /**
   * Gets the latest notification preview for the dashboard sidebar.
   */
  protected function getNotificationsPreview(int $uid): string {
    $notifications = $this->getCandidateNotifications($uid, 3);
    $output = '<div class="card candidate-dashboard-card candidate-notifications-card mt-4">
      <div class="card-header"><h5 class="mb-0"><i class="bi bi-bell"></i> Notifications</h5></div>
      <div class="card-body p-0">';

    if (!$notifications) {
      $output .= '<div class="candidate-dashboard__empty-state"><i class="bi bi-bell" aria-hidden="true"></i><p>No updates yet.</p></div>';
    }
    else {
      foreach ($notifications as $notification) {
        $output .= '<a class="candidate-notification-preview" href="' . Html::escape($notification['url']) . '">
          <i class="bi ' . Html::escape($notification['icon']) . '" aria-hidden="true"></i>
          <span><strong>' . Html::escape($notification['title']) . '</strong><small>' . date('M d, Y', $notification['created']) . '</small></span>
        </a>';
      }
    }

    $output .= '</div><div class="card-footer bg-transparent">
      <a href="/candidate/notifications" class="candidate-dashboard__text-link">View all notifications <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div></div>';

    return $output;
  }
  
  /**
   * Get available opportunities grid.
   * Shows only webforms that are currently open for submissions.
   */
  protected function getAvailableOpportunitiesGrid($uid) {
    $output = '<div class="card candidate-dashboard-card candidate-opportunities-card">
      <div class="card-header">
        <div>
          <h4 class="mb-1"><i class="bi bi-briefcase"></i> Available Opportunities</h4>
          <p>Applications currently open for submission</p>
        </div>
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
      $output .= '<div class="col-12"><div class="candidate-dashboard__empty-state candidate-dashboard__empty-state--large">
        <i class="bi bi-calendar2-check" aria-hidden="true"></i>
        <p>No opportunities are open right now.</p>
        <small>Please check back later for new application calls.</small>
      </div></div>';
    }
    else {
      foreach ($available_webforms as $webform) {
        $output .= '<div class="col-md-6 col-lg-4">
          <div class="card h-100 opportunity-card">
            <div class="card-body">
              <span class="opportunity-card__status"><i class="bi bi-circle-fill"></i> Open</span>
              <h5 class="card-title">' . Html::escape($webform->label()) . '</h5>
              <a href="/webform/' . $webform->id() . '" class="opportunity-card__action">
                Apply now <i class="bi bi-arrow-right" aria-hidden="true"></i>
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
