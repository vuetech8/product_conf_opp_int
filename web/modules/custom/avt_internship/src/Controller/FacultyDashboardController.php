<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_internship\Service\FacultySubmissionAccessService;
use Drupal\avt_internship\Service\ReferenceApprovalService;
use Drupal\avt_internship\Service\MultiPreferenceReviewService;
use Drupal\Component\Render\MarkupInterface;
use Drupal\Component\Render\FormattableMarkup;

/**
 * Enhanced controller for faculty dashboard functionality.
 * 
 * This controller provides all faculty-specific dashboard features including:
 * - Faculty dashboard
 * - Webform access and management
 * - Application review interface
 * - Statistics and reporting
 */
class FacultyDashboardController extends ControllerBase {

  /**
   * The faculty submission access service.
   *
   * @var \Drupal\avt_internship\Service\FacultySubmissionAccessService
   */
  protected $facultyAccessService;

  /**
   * The reference approval service.
   *
   * @var \Drupal\avt_internship\Service\ReferenceApprovalService
   */
  protected $referenceApprovalService;

  /**
   * The multi-preference review service.
   *
   * @var \Drupal\avt_internship\Service\MultiPreferenceReviewService
   */
  protected $multiPreferenceService;

  /**
   * Constructs a FacultyDashboardController object.
   *
   * @param \Drupal\avt_internship\Service\FacultySubmissionAccessService $faculty_access_service
   *   The faculty submission access service.
   * @param \Drupal\avt_internship\Service\ReferenceApprovalService $reference_approval_service
   *   The reference approval service.
   * @param \Drupal\avt_internship\Service\MultiPreferenceReviewService $multi_preference_service
   *   The multi-preference review service.
   */
  public function __construct(
    FacultySubmissionAccessService $faculty_access_service,
    ReferenceApprovalService $reference_approval_service,
    MultiPreferenceReviewService $multi_preference_service
  ) {
    $this->facultyAccessService = $faculty_access_service;
    $this->referenceApprovalService = $reference_approval_service;
    $this->multiPreferenceService = $multi_preference_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_internship.faculty_submission_access'),
      $container->get('avt_internship.reference_approval'),
      $container->get('avt_internship.multi_preference_review')
    );
  }

  /**
   * Faculty dashboard showing their topics and applications.
   */
  public function facultyDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['library'][] = 'avt_internship/current-student-banner';
    
    // Check if current student count is set
    $user = User::load($current_user->id());
    $current_student_count = $user->hasField('field_current_student_under_me') ? $user->get('field_current_student_under_me')->value : NULL;
    
    // Enhanced header with role identification
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>Welcome, ' . htmlspecialchars($user_name) . '</h1>
          <p>Faculty Dashboard - Manage your internship topics and review applications</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
        
      </div>',
    ];
    
    // Show student count banner if not set, otherwise show capacity widget
    if ($current_student_count === NULL || $current_student_count === '') {
      $build['student_count_banner'] = $this->buildStudentCountBanner($current_user->id());
    }
    
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-section quick-actions">
        <h2>⚡ Quick Actions</h2>
        <div class="action-buttons action-buttons-grid">
          <a href="/faculty/webforms" class="action-btn primary">📋 My Internship Applications</a>
          <a href="/faculty/topics-management" class="action-btn secondary">🎯 Manage Topics</a>
        </div>
      </div>',
    ];
    
    $build['applications_for_me'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-applications']],
      'title' => ['#markup' => '<h2>📝 Applications & Access</h2>'],
      'content' => ['#markup' => $this->getApplicationAccessInfo($current_user->id())],
    ];
    
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-statistics']],
      'title' => ['#markup' => '<h2>📊 My Statistics</h2>'],
      'content' => ['#markup' => $this->getFacultyStatistics($current_user->id())],
    ];
    
    // Show capacity widget in statistics section if count is set
    if ($current_student_count !== NULL && $current_student_count !== '') {
      $build['statistics']['capacity_widget'] = $this->buildCapacityWidget($current_user->id(), $current_student_count);
    }

    return $build;
  }

  /**
   * Get faculty topics summary.
   */
  protected function getFacultyTopics($uid) {
    // Get total count of topics
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->accessCheck(FALSE);
    
    $total_topics = $query->count()->execute();
    
    if ($total_topics == 0) {
      return '
      <div class="research-topics-card no-topics">
        <div class="no-topics-icon">🎯</div>
        <h3>No Research Topics Yet</h3>
        <p class="lead">Create your first research topic to start receiving applications.</p>
        
        <div class="topics-help-card">
          <h4>💡 Why Create Research Topics?</h4>
          <div class="help-benefits">
            <div class="benefit-item">
              <span class="benefit-icon">👥</span>
              <span class="benefit-text">Students can discover and apply for your research</span>
            </div>
            <div class="benefit-item">
              <span class="benefit-icon">🎓</span>
              <span class="benefit-text">Build your research team with qualified candidates</span>
            </div>
            <div class="benefit-item">
              <span class="benefit-icon">📊</span>
              <span class="benefit-text">Track applications and manage student interest</span>
            </div>
          </div>
        </div>
        
        <div class="topics-action">
          <a href="/node/add/internship_topic" class="btn btn-success btn-lg">
            <i class="fas fa-plus-circle"></i> Create Your First Topic
          </a>
        </div>
      </div>';
    }
    
    // Get recent topics for preview
    $recent_query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->sort('created', 'DESC')
      ->range(0, 3)
      ->accessCheck(FALSE);
    
    $recent_nids = $recent_query->execute();
    $recent_topics = Node::loadMultiple($recent_nids);
    
    // Count published vs unpublished
    $published_query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->condition('status', 1)
      ->accessCheck(FALSE);
    $published_count = $published_query->count()->execute();
    $unpublished_count = $total_topics - $published_count;
    
    $output = '
    <div class="research-topics-card">
      <div class="topics-summary">
        <div class="summary-stat">
          <div class="stat-icon">🎯</div>
          <div class="stat-content">
            <div class="stat-number">' . $total_topics . '</div>
            <div class="stat-label">Total Topics</div>
          </div>
        </div>
        <div class="summary-stat published">
          <div class="stat-icon">✅</div>
          <div class="stat-content">
            <div class="stat-number">' . $published_count . '</div>
            <div class="stat-label">Published</div>
          </div>
        </div>
        <div class="summary-stat unpublished">
          <div class="stat-icon">⏸️</div>
          <div class="stat-content">
            <div class="stat-number">' . $unpublished_count . '</div>
            <div class="stat-label">Unpublished</div>
          </div>
        </div>
      </div>
      
      <div class="topics-preview">
        <h4>📝 Recent Topics</h4>
        <div class="recent-topics-list">';
    
    foreach ($recent_topics as $topic) {
      $status_badge = $topic->isPublished() 
        ? '<span class="badge badge-success">Published</span>' 
        : '<span class="badge badge-secondary">Draft</span>';
      
      $department = $topic->hasField('field_department') && !$topic->get('field_department')->isEmpty()
        ? $topic->get('field_department')->entity->label()
        : 'Not specified';
      
      $output .= '
      <div class="recent-topic-item">
        <div class="topic-header">
          <h5><a href="' . $topic->toUrl()->toString() . '">' . htmlspecialchars($topic->getTitle()) . '</a></h5>
          ' . $status_badge . '
        </div>
        <div class="topic-meta">
          <span class="meta-item"><i class="fas fa-building"></i> ' . htmlspecialchars($department) . '</span>
          <span class="meta-item"><i class="fas fa-calendar"></i> ' . date('M d, Y', $topic->getCreatedTime()) . '</span>
        </div>
      </div>';
    }
    
    $output .= '
        </div>
      </div>
      
      <div class="topics-actions">
        <a href="/faculty/my-topics" class="btn btn-primary btn-block">
          View All Topics <i class="fas fa-arrow-right"></i>
        </a>
        <a href="/node/add/internship_topic" class="btn btn-success btn-block">
          <i class="fas fa-plus"></i> Create New Topic
        </a>
      </div>
    </div>';
    
    return $output;
  }

  /**
   * Get application access information for faculty.
   */
  protected function getApplicationAccessInfo($uid) {
    // Use the new service to get accessible webforms
    $accessible_webforms = $this->facultyAccessService->getFacultyAccessibleWebforms($uid);
    $accessible_forms = count($accessible_webforms);
    
    if ($accessible_forms > 0) {
      $total_submissions = 0;
      $pending_review = 0;
      
      foreach ($accessible_webforms as $info) {
        $total_submissions += $info['total_submissions'];
        $pending_review += $info['pending_review'];
      }
      
      return '
      <div class="application-access-card">
        <div class="access-summary">
          <div class="summary-stat">
            <div class="stat-icon">📋</div>
            <div class="stat-content">
              <div class="stat-number">' . $accessible_forms . '</div>
              <div class="stat-label">Available Webforms</div>
            </div>
          </div>
          <div class="summary-stat">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
              <div class="stat-number">' . $total_submissions . '</div>
              <div class="stat-label">Total Submissions</div>
            </div>
          </div>
          <div class="summary-stat highlight">
            <div class="stat-icon">⏳</div>
            <div class="stat-content">
              <div class="stat-number">' . $pending_review . '</div>
              <div class="stat-label">Pending Review</div>
            </div>
          </div>
        </div>
        
        <div class="access-features">
          <h4>✨ What You Can Do</h4>
          <div class="features-grid">
            <div class="feature-item">
              <span class="feature-icon">📋</span>
              <span class="feature-text">View and review student applications</span>
            </div>
            <div class="feature-item">
              <span class="feature-icon">📊</span>
              <span class="feature-text">Access submission statistics and analytics</span>
            </div>
            <div class="feature-item">
              <span class="feature-icon">💬</span>
              <span class="feature-text">Add faculty comments and recommendations</span>
            </div>
            <div class="feature-item">
              <span class="feature-icon">📈</span>
              <span class="feature-text">Track application progress over time</span>
            </div>
          </div>
        </div>
        
        <div class="access-action">
          <a href="/faculty/webforms" class="btn btn-primary btn-lg btn-block">
            View Accessible Webforms <i class="fas fa-arrow-right"></i>
          </a>
        </div>
      </div>';
    } else {
      return '
      <div class="application-access-card no-access">
        <div class="no-access-icon">🔒</div>
        <h3>No Internship Applications Available</h3>
        <p class="lead">You don\'t have access to any Internship Applications yet.</p>
        
      </div>';
    }
  }

  /**
   * Get faculty statistics.
   */
  protected function getFacultyStatistics($uid) {
    $topics_count = $this->getNodeCountByAuthor('internship_topic', $uid);
    $total_applications = $this->getNodeCount('internship_application');
    
    return '
    <div class="faculty-stats">
      <div class="stat-item">
        <span class="stat-number">' . $topics_count . '</span>
        <span class="stat-label">Research Topics</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">' . $total_applications . '</span>
        <span class="stat-label">Total Applications</span>
      </div>
    </div>';
  }

  /**
   * Faculty topics management hub - unified topics overview.
   */
  public function topicsManagement() {
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>🎯 Topic Management</h1>
          <p>Manage your research topics by submission period</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    $build['breadcrumb'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/internship-dashboard" class="btn btn-sm btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    // Get all submission periods
    $database = \Drupal::database();
    $periods = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->orderBy('submission_start', 'DESC')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);
    
    if (empty($periods)) {
      $build['no_periods'] = [
        '#markup' => '<div class="alert alert-info">
          <i class="fas fa-info-circle"></i> No submission periods have been configured yet.
        </div>',
      ];
      return $build;
    }
    
    // Render period cards
    $build['periods'] = [
      '#markup' => $this->renderFacultyPeriodCards($periods, $uid),
    ];
    
    return $build;
  }
  
  /**
   * Render period cards for faculty.
   */
  protected function renderFacultyPeriodCards($periods, $uid) {
    $database = \Drupal::database();
    $html = '<div class="row g-4">';
    
    foreach ($periods as $period) {
      // Get stats for this faculty and period
      $stats = $database->select('avt_internship_topic_submissions', 't')
        ->fields('t', ['status'])
        ->condition('period_id', $period['period_id'])
        ->condition('faculty_uid', $uid)
        ->execute()
        ->fetchAll();
      
      $counts = [
        'total' => count($stats),
        'pending' => 0,
        'approved' => 0,
        'rejected' => 0,
      ];
      
      foreach ($stats as $stat) {
        if (isset($counts[$stat->status])) {
          $counts[$stat->status]++;
        }
      }
      
      // Determine period status based on dates
      $now = time();
      $start = strtotime($period['submission_start']);
      $end = strtotime($period['submission_end']);
      
      // Period is active if current date is within the start and end dates
      $is_active = ($now >= $start && $now <= $end);
      
      $status_badge = $is_active 
        ? '<span class="badge bg-success"><i class="fas fa-check-circle"></i> ACTIVE</span>'
        : '<span class="badge bg-secondary"><i class="fas fa-lock"></i> CLOSED</span>';
      
      $card_class = $is_active ? 'border-success' : 'border-secondary';
      
      $html .= '<div class="col-md-6 col-lg-4">
        <div class="card h-100 ' . $card_class . '" style="border-width: 2px;">
          <div class="card-header bg-light">
            <h5 class="card-title mb-0">
              <i class="fas fa-calendar-alt"></i> ' . htmlspecialchars($period['internship_title']) . '
            </h5>
            <small class="text-muted">' . htmlspecialchars($period['academic_year']) . '</small>
          </div>
          <div class="card-body">
            <div class="mb-3">' . $status_badge . '</div>
            
            <p class="text-muted mb-2">
              <i class="fas fa-clock"></i> 
              <small>' . date('M j, Y', $start) . ' - ' . date('M j, Y', $end) . '</small>
            </p>';
      
      if ($counts['total'] > 0) {
        $html .= '<div class="mb-3">
          <strong>Your Topics:</strong>
          <div class="d-flex justify-content-between mt-2">
            <span><i class="fas fa-list"></i> Total: <strong>' . $counts['total'] . '</strong></span>
          </div>
          <div class="d-flex justify-content-between text-sm">
            <span class="text-warning">⏳ Pending: ' . $counts['pending'] . '</span>
            <span class="text-success">✓ Approved: ' . $counts['approved'] . '</span>
            <span class="text-danger">✗ Rejected: ' . $counts['rejected'] . '</span>
          </div>
        </div>';
      } else {
        $html .= '<div class="alert alert-light mb-3">
          <small>No topics submitted yet</small>
        </div>';
      }
      
      $html .= '<div class="d-grid gap-2">';
      
      if ($is_active) {
        $html .= '<a href="/faculty/periods/' . $period['period_id'] . '/topics/add" class="btn btn-success btn-sm">
          <i class="fas fa-plus"></i> Submit New Topic
        </a>';
      }
      
      if ($counts['total'] > 0) {
        $html .= '<a href="/faculty/periods/' . $period['period_id'] . '/topics" class="btn btn-primary btn-sm">
          <i class="fas fa-folder-open"></i> Manage My Topics
        </a>';
      }
      
      $html .= '</div>
          </div>
        </div>
      </div>';
    }
    
    $html .= '</div>';
    return $html;
  }
  
  /**
   * Manage topics for a specific period (Faculty view).
   */
  public function managePeriodTopics($period_id, \Symfony\Component\HttpFoundation\Request $request) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    $database = \Drupal::database();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['library'][] = 'avt_internship/topic-view-modal';
    
    // Pass API endpoint to JavaScript
    $build['#attached']['drupalSettings']['avtInternship']['topicDetailsUrl'] = '/faculty/topic-details/';
    
    // Get period details
    $period = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->condition('period_id', $period_id)
      ->execute()
      ->fetchAssoc();
    
    if (!$period) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Period not found');
    }
    
    // Get filter from URL
    $filter = $request->query->get('status', 'all');
    
    // Determine if period is currently active based on dates
    $now = time();
    $start = strtotime($period['submission_start']);
    $end = strtotime($period['submission_end']);
    $is_active = ($now >= $start && $now <= $end);
    
    // Page Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>📋 My Topics: ' . htmlspecialchars($period['internship_title']) . ' - ' . htmlspecialchars($period['academic_year']) . '</h1>
          <p>Manage your topic submissions for this period</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="badge bg-' . ($is_active ? 'success' : 'secondary') . '">' . ($is_active ? 'ACTIVE' : 'CLOSED') . '</span>
        </div>
      </div>',
    ];
    
    // Back button and Submit button in one row
    $submit_button_html = '';
    if ($is_active) {
      $submit_button_html = '<a href="/faculty/periods/' . $period_id . '/topics/add" class="btn btn-success">
          <i class="fas fa-plus-circle"></i> Submit New Topic
        </a>';
    }
    
    $build['action_buttons'] = [
      '#markup' => '<div class="mb-3 d-flex justify-content-between align-items-center">
        <a href="/faculty/topics-management" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back to Period List
        </a>
        ' . $submit_button_html . '
      </div>',
    ];
    
    // Get topics for this faculty and period
    $query = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('period_id', $period_id)
      ->condition('faculty_uid', $uid);
    
    if ($filter !== 'all') {
      $query->condition('status', $filter);
    }
    
    $query->orderBy('created_at', 'DESC');
    $submissions = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    // Render topics table
    $build['topics'] = [
      '#markup' => \Drupal\Core\Render\Markup::create($this->renderFacultyTopicsTable($submissions, $period, $filter, $is_active)),
    ];
    
    return $build;
  }
  
  /**
   * Render faculty topics table for a period.
   */
  protected function renderFacultyTopicsTable($submissions, $period, $filter, $is_active) {
    $database = \Drupal::database();
    
    // Get actual counts from database
    $stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    
    foreach (['pending', 'approved', 'rejected'] as $status) {
      $count = $database->select('avt_internship_topic_submissions', 't')
        ->condition('period_id', $period['period_id'])
        ->condition('faculty_uid', $uid)
        ->condition('status', $status)
        ->countQuery()
        ->execute()
        ->fetchField();
      $stats[$status] = $count;
    }
    
    $stats['all'] = $stats['pending'] + $stats['approved'] + $stats['rejected'];
    
    $html = '<style>
      .nav-tabs .nav-link {
        color: #495057 !important;
        font-weight: 500;
      }
      .nav-tabs .nav-link:hover {
        color: #0056b3 !important;
      }
      .nav-tabs .nav-link.active {
        color: #0056b3 !important;
        font-weight: 600;
        border-bottom: 3px solid #0056b3 !important;
      }
    </style>
    <div class="card">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="fas fa-list"></i> My Topic Submissions</h5>
      </div>
      <div class="card-body">
        
        <!-- Filter Tabs -->
        <ul class="nav nav-tabs mb-3">
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'all' ? 'active' : '') . '" href="/faculty/periods/' . $period['period_id'] . '/topics?status=all">
              All <span class="badge bg-secondary">' . $stats['all'] . '</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'pending' ? 'active' : '') . '" href="/faculty/periods/' . $period['period_id'] . '/topics?status=pending">
              Pending <span class="badge bg-warning text-dark">' . $stats['pending'] . '</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'approved' ? 'active' : '') . '" href="/faculty/periods/' . $period['period_id'] . '/topics?status=approved">
              Approved <span class="badge bg-success">' . $stats['approved'] . '</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'rejected' ? 'active' : '') . '" href="/faculty/periods/' . $period['period_id'] . '/topics?status=rejected">
              Rejected <span class="badge bg-danger">' . $stats['rejected'] . '</span>
            </a>
          </li>
        </ul>';
    
    if (empty($submissions)) {
      $html .= '<div class="alert alert-info text-center">
        <i class="fas fa-inbox fa-2x mb-2"></i>
        <p class="mb-0">No topics found for this filter</p>
      </div>';
    } else {
      $html .= '<div class="table-responsive">
        <table class="table table-hover">
          <thead style="position: sticky; top: 0; z-index: 10; background-color: #3f9f9f;">
            <tr>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Topic Code</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Title</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Department</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Submitted</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Status</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($submissions as $submission) {
        $html .= $this->renderFacultyTopicRow($submission, $period['period_id'], $is_active);
      }
      
      $html .= '</tbody>
        </table>
      </div>';
    }
    
    $html .= '</div></div>';
    
    // Add modal for viewing topic details
    $html .= '
    <div class="modal fade" id="topicViewModal" tabindex="-1" aria-labelledby="topicViewModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header bg-info text-white">
            <h5 class="modal-title" id="topicViewModalLabel">Topic Details</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" id="topicDetailsContent">
            <div class="text-center py-5">
              <div class="spinner-border text-info" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>';
    
    return $html;
  }
  
  /**
   * Render a single faculty topic row.
   */
  protected function renderFacultyTopicRow($submission, $period_id, $is_active) {
    // Get department name
    $dept_name = '-';
    if ($submission['department_tid']) {
      $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($submission['department_tid']);
      if ($term) {
        $dept_name = $term->getName();
      }
    }
    
    // Status badge
    if ($submission['status'] === 'pending') {
      $status_badge = '<span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Pending</span>';
    } elseif ($submission['status'] === 'approved') {
      $status_badge = '<span class="badge bg-success"><i class="fas fa-check"></i> Approved</span>';
    } else {
      $status_badge = '<span class="badge bg-danger"><i class="fas fa-times"></i> Rejected</span>';
    }
    
    // Actions based on status and period activity
    $actions = '<div class="btn-group btn-group-sm">';
    
    // Edit button for pending or rejected topics
    if ($submission['status'] === 'pending' || $submission['status'] === 'rejected') {
      $actions .= '<a href="/faculty/periods/' . $period_id . '/topics/edit/' . $submission['id'] . '" class="btn btn-warning" title="Edit"><i class="fas fa-edit"></i> Edit</a>';
    }
    
    // Delete button for pending topics only
    if ($submission['status'] === 'pending') {
      $actions .= '<a href="/faculty/topics/delete/' . $submission['id'] . '" class="btn btn-danger" title="Delete" onclick="return confirm(\'Are you sure you want to delete this topic submission?\');"><i class="fas fa-trash"></i> Delete</a>';
    }
    
    // View button for all
    $actions .= '<button type="button" class="btn btn-info topic-view-btn" data-topic-id="' . $submission['id'] . '" title="View Details"><i class="fas fa-eye"></i> View</button>';
    $actions .= '</div>';
    
    return '<tr>
      <td><strong>' . htmlspecialchars($submission['topic_code']) . '</strong></td>
      <td>' . htmlspecialchars($submission['topic_title']) . '</td>
      <td>' . htmlspecialchars($dept_name) . '</td>
      <td><small>' . date('M j, Y', $submission['created_at']) . '</small></td>
      <td>' . $status_badge . '</td>
      <td>' . $actions . '</td>
    </tr>';
  }
  
  /**
   * OLD METHOD - Keep for backward compatibility but update it.
   */
  public function topicsManagementOld() {
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>🎯 Topic Management</h1>
          <p>Manage all your research topics - create, view, and track submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    $build['breadcrumb'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/internship-dashboard" class="btn btn-sm btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    // Check submission period status
    $period_status = $this->getTopicSubmissionPeriodStatus();
    
    // Show submission period status if configured
    if ($period_status['configured']) {
      $build['submission_period'] = [
        '#markup' => $this->renderSubmissionPeriodCard($period_status),
      ];
    }
    
    // Statistics
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
      'title' => ['#markup' => '<h2>📊 Topics Overview</h2>'],
      'content' => ['#markup' => $this->getTopicsStatistics($uid)],
    ];
    
    // Pending Submissions - moved above Published Topics
    $build['pending_submissions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
      'title' => ['#markup' => '<h2>⏳ Pending Submissions</h2>'],
      'content' => [
        '#type' => 'markup',
        '#markup' => new FormattableMarkup($this->getPendingSubmissions($uid), []),
      ],
    ];
    
    // Published Topics
    $build['published_topics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
      'title' => ['#markup' => '<h2>✅ Published Topics</h2>'],
      'content' => [
        '#type' => 'markup',
        '#markup' => new FormattableMarkup($this->getPublishedTopics($uid), []),
      ],
    ];
    
    return $build;
  }
  
  /**
   * Get topic submission period status.
   */
  protected function getTopicSubmissionPeriodStatus() {
    $config = \Drupal::config('avt_internship.topic_settings');
    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');
    $submission_status = $config->get('submission_status') ?? 'open';
    $internship_title = $config->get('internship_title');
    $academic_year = $config->get('current_academic_year');
    
    $status = [
      'configured' => !empty($period_start) && !empty($period_end),
      'active' => FALSE,
      'scheduled' => FALSE,
      'ended' => FALSE,
      'title' => $internship_title,
      'academic_year' => $academic_year,
      'start' => $period_start,
      'end' => $period_end,
    ];
    
    if ($status['configured'] && $submission_status === 'open') {
      $now = time();
      $start = strtotime($period_start);
      $end = strtotime($period_end);
      
      if ($now >= $start && $now <= $end) {
        $status['active'] = TRUE;
        $status['days_left'] = ceil(($end - $now) / 86400);
      } elseif ($now < $start) {
        $status['scheduled'] = TRUE;
        $status['days_until'] = ceil(($start - $now) / 86400);
      } else {
        $status['ended'] = TRUE;
      }
    }
    
    return $status;
  }
  
  /**
   * Render submission period status card.
   */
  protected function renderSubmissionPeriodCard($status) {
    if ($status['active']) {
      $alert_class = 'alert-success';
      $icon = '🟢';
      $title = 'Topic Submission Period Active';
      $message = 'You can submit new topics through the webform. Period ends in ' . $status['days_left'] . ' days.';
      $actions = '<div class="row g-2 mt-3">
        <div class="col-md-6">
          <a href="/faculty/submit-topic" class="btn btn-success w-100">
            <i class="fas fa-plus-circle"></i> Submit Topic Form
          </a>
        </div>
        <div class="col-md-6">
          <a href="/faculty/my-submitted-topics" class="btn btn-outline-success w-100">
            <i class="fas fa-list"></i> View My Submissions
          </a>
        </div>
      </div>';
    } elseif ($status['scheduled']) {
      $alert_class = 'alert-info';
      $icon = '🔵';
      $title = 'Topic Submission Period Scheduled';
      $message = 'Submission period will open in ' . $status['days_until'] . ' days (' . date('F j, Y g:i A', strtotime($status['start'])) . ').';
      $actions = '<div class="mt-3">
        <a href="/faculty/my-submitted-topics" class="btn btn-info">
          <i class="fas fa-list"></i> View Previous Submissions
        </a>
      </div>';
    } else {
      $alert_class = 'alert-warning';
      $icon = '⚠️';
      $title = 'Topic Submission Period Ended';
      $message = 'The submission period has ended. You can still create topics directly using the form below.';
      $actions = '<div class="mt-3">
        <a href="/faculty/my-submitted-topics" class="btn btn-warning">
          <i class="fas fa-list"></i> View My Submissions
        </a>
      </div>';
    }
    
    $internship_info = '';
    if ($status['title'] || $status['academic_year']) {
      $internship_info = '<div class="mt-2 pt-2 border-top">
        <small class="text-muted">';
      if ($status['title']) {
        $internship_info .= '<strong>Program:</strong> ' . htmlspecialchars($status['title']);
      }
      if ($status['academic_year']) {
        $internship_info .= ' | <strong>Internship Year:</strong> ' . htmlspecialchars($status['academic_year']);
      }
      $internship_info .= '</small>
      </div>';
    }
    
    return '<div class="dashboard-section mb-4">
      <div class="alert ' . $alert_class . ' shadow-sm" role="alert">
        <div class="d-flex align-items-start">
          <div class="flex-shrink-0 me-3" style="font-size: 2.5rem;">' . $icon . '</div>
          <div class="flex-grow-1">
            <h4 class="alert-heading mb-2">' . $title . '</h4>
            <p class="mb-0">' . $message . '</p>
            ' . $internship_info . '
            ' . $actions . '
          </div>
        </div>
      </div>
    </div>';
  }
  
  /**
   * Get topics statistics.
   */
  protected function getTopicsStatistics($uid) {
    $node_storage = \Drupal::entityTypeManager()->getStorage('node');
    
    // Count topics by status
    $total = $node_storage->getQuery()
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->accessCheck(FALSE)
      ->count()
      ->execute();
      
    $published = $node_storage->getQuery()
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->condition('status', 1)
      ->accessCheck(FALSE)
      ->count()
      ->execute();
      
    $unpublished = $total - $published;
    
    // Get custom table submissions count (pending, approved, rejected)
    $database = \Drupal::database();
    $pending_count = $database->select('avt_internship_topic_submissions', 't')
      ->condition('faculty_uid', $uid)
      ->condition('status', 'pending')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    $approved_count = $database->select('avt_internship_topic_submissions', 't')
      ->condition('faculty_uid', $uid)
      ->condition('status', 'approved')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return '
    <div class="row g-3">
      <div class="col-md-3">
        <div class="alert alert-primary text-center mb-0">
          <div style="font-size: 2.5rem; font-weight: bold;">' . $total . '</div>
          <div class="text-muted">Published Topics</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="alert alert-warning text-center mb-0">
          <div style="font-size: 2.5rem; font-weight: bold;">' . $pending_count . '</div>
          <div class="text-muted">Pending Review</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="alert alert-success text-center mb-0">
          <div style="font-size: 2.5rem; font-weight: bold;">' . $approved_count . '</div>
          <div class="text-muted">Approved</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="alert alert-secondary text-center mb-0">
          <div style="font-size: 2.5rem; font-weight: bold;">' . $unpublished . '</div>
          <div class="text-muted">Unpublished</div>
        </div>
      </div>
    </div>';
  }
  
  /**
   * Get published topics from content type.
   */
  protected function getPublishedTopics($uid) {
    $node_storage = \Drupal::entityTypeManager()->getStorage('node');
    
    $query = $node_storage->getQuery()
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->accessCheck(FALSE)
      ->sort('created', 'DESC');
      
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<div class="alert alert-light border text-center p-5">
        <div style="font-size: 4rem; opacity: 0.3;">📚</div>
        <h4 class="mt-3">No Published Topics Yet</h4>
        <p class="text-muted mb-0">Topics will appear here once approved by Dean SA.</p>
      </div>';
    }
    
    $nodes = $node_storage->loadMultiple($nids);
    
    $output = '<div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead style="background-color: #4ba3a9; color: white;">
          <tr>
            <th>Topic Code</th>
            <th>Title</th>
            <th>Internship Year</th>
            <th>Submitted</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>';
    
    foreach ($nodes as $node) {
      $topic_code = $node->hasField('field_topic_code') && !$node->get('field_topic_code')->isEmpty() 
        ? $node->get('field_topic_code')->value : '-';
      $academic_year = $node->hasField('field_academic_year') && !$node->get('field_academic_year')->isEmpty()
        ? $node->get('field_academic_year')->value : '-';
      $status_badge = $node->isPublished() 
        ? '<span class="badge" style="background-color: #ffc107; color: #000; padding: 5px 12px; font-size: 13px;">Published</span>' 
        : '<span class="badge" style="background-color: #6c757d; color: #fff; padding: 5px 12px; font-size: 13px;">Unpublished</span>';
      $created = date('M j, Y', $node->getCreatedTime());
      
      $output .= '<tr>
        <td>' . htmlspecialchars($topic_code) . '</td>
        <td>' . htmlspecialchars($node->label()) . '</td>
        <td>' . htmlspecialchars($academic_year) . '</td>
        <td>' . $created . '</td>
        <td>' . $status_badge . '</td>
        <td>-</td>
      </tr>';
    }
    
    $output .= '</tbody></table></div>';
    return $output;
  }

  /**
   * Get pending submissions from custom table.
   */
  protected function getPendingSubmissions($uid) {
    $database = \Drupal::database();
    
    $query = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('faculty_uid', $uid)
      ->orderBy('created_at', 'DESC');
    
    $submissions = $query->execute()->fetchAll();
    
    if (empty($submissions)) {
      return '<div class="alert alert-light border text-center p-5">
        <div style="font-size: 4rem; opacity: 0.3;">⏳</div>
        <h4 class="mt-3">No Pending Submissions</h4>
        <p class="text-muted mb-0">All your submissions have been reviewed.</p>
      </div>';
    }
    
    $output = '<div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead style="background-color: #4ba3a9; color: white;">
          <tr>
            <th>Topic Code</th>
            <th>Title</th>
            <th>Internship Year</th>
            <th>Submitted</th>
            <th>Status</th>
            <th>Comments</th>
          </tr>
        </thead>
        <tbody>';
    
    foreach ($submissions as $sub) {
      $status_labels = [
        'pending' => '<span class="badge" style="background-color: #ffc107; color: #000; padding: 5px 12px; font-size: 13px;">Pending</span>',
        'approved' => '<span class="badge" style="background-color: #28a745; color: #fff; padding: 5px 12px; font-size: 13px;">Approved</span>',
        'rejected' => '<span class="badge" style="background-color: #dc3545; color: #fff; padding: 5px 12px; font-size: 13px;">Rejected</span>',
      ];
      
      $status_badge = $status_labels[$sub->status] ?? '<span class="badge" style="background-color: #6c757d; color: #fff; padding: 5px 12px; font-size: 13px;">' . ucfirst($sub->status) . '</span>';
      $submitted = date('M j, Y', $sub->created_at);
      $comments = !empty($sub->review_comments) ? htmlspecialchars($sub->review_comments) : '-';
      
      $output .= '<tr>
        <td>' . htmlspecialchars($sub->topic_code) . '</td>
        <td>' . htmlspecialchars($sub->topic_title) . '</td>
        <td>' . htmlspecialchars($sub->academic_year) . '</td>
        <td>' . $submitted . '</td>
        <td>' . $status_badge . '</td>
        <td>' . $comments . '</td>
      </tr>';
    }
    
    $output .= '</tbody></table></div>';
    
    return $output;
  }

  /**
   * Faculty webforms page showing webforms they have access to.
   */
  public function facultyWebforms() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>📋 My Internship Applications</h1>
          <p>Access webforms you have permission to view and manage</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    // Get statistics
    $accessible_webforms = $this->facultyAccessService->getFacultyAccessibleWebforms($current_user->id());
    $total_webforms = count($accessible_webforms);
    $total_submissions = 0;
    $total_pending = 0;
    $total_reviewed = 0;
    
    foreach ($accessible_webforms as $info) {
      $total_submissions += $info['total_submissions'];
      $total_pending += $info['pending_review'];
      $total_reviewed += $info['reviewed'];
    }
    
    $build['statistics'] = [
      '#markup' => '<div class="dashboard-section">
        <h2>📊 Overview Statistics</h2>
        <div class="stats-grid">
          <div class="stat-card primary">
            <div class="stat-number">' . $total_webforms . '</div>
            <div class="stat-label">Available Webforms</div>
          </div>
          <div class="stat-card info">
            <div class="stat-number">' . $total_submissions . '</div>
            <div class="stat-label">Total Submissions</div>
          </div>
          <div class="stat-card warning">
            <div class="stat-number">' . $total_pending . '</div>
            <div class="stat-label">Pending Review</div>
          </div>
          <div class="stat-card success">
            <div class="stat-number">' . $total_reviewed . '</div>
            <div class="stat-label">Reviewed</div>
          </div>
        </div>
      </div>',
    ];
    
    $build['webforms_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-webforms-list']],
      'title' => ['#markup' => '<h2>📝 Available Webforms</h2>'],
      'content' => ['#markup' => $this->getFacultyAccessibleWebforms()],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="dashboard-section text-center" style="margin-top: 40px; padding: 30px;">
        <a href="/faculty/internship-dashboard" class="btn btn-lg btn-outline-primary" style="min-width: 200px;">
          <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
      </div>',
    ];

    return $build;
  }

  /**
   * Get webforms faculty has access to based on permissions.
   */
  protected function getFacultyAccessibleWebforms() {
    $current_user = $this->currentUser();
    $output = '<div class="faculty-webforms-grid">';
    
    // Use the new service to get accessible webforms
    $accessible_webforms = $this->facultyAccessService->getFacultyAccessibleWebforms($current_user->id());
    
    foreach ($accessible_webforms as $webform_id => $info) {
      // echo '<pre>';
      // print_r($info['has_direct_access']);
      // echo '</pre>';
      // die();
      $webform = $info['webform'];
      $webform_title = $info['title'];
      $submission_count = $info['total_submissions'];
      $pending_count = $info['pending_review'];
      $has_direct_access = $info['has_direct_access'];
      
      // Get icon based on webform title or ID
      $icon = $this->getWebformIcon($webform_title, $webform_id);
      
      // Access type badge
      $access_badge = '';
      if ($has_direct_access) {
        $access_badge = '<span class="access-badge direct">📌 Direct Access</span>';
      } else {
        $access_badge = '<span class="access-badge indirect">🔗 Topic/Supervisor Access</span>';
      }
      
      $output .= '
      <div class="faculty-webform-card">
        <div class="webform-header">
          <div class="header-content">
            <h3>' . $icon . ' ' . htmlspecialchars($webform_title) . '</h3>
            ' . $access_badge . '
          </div>
        </div>
        <div class="webform-stats-grid">
          <div class="stat-item">
            <div class="stat-icon">📊</div>
            <div class="stat-value">' . $submission_count . '</div>
            <div class="stat-label">Total</div>
          </div>
          <div class="stat-item pending">
            <div class="stat-icon">⏳</div>
            <div class="stat-value">' . $pending_count . '</div>
            <div class="stat-label">Pending</div>
          </div>
          <div class="stat-item reviewed">
            <div class="stat-icon">✅</div>
            <div class="stat-value">' . ($submission_count - $pending_count) . '</div>
            <div class="stat-label">Reviewed</div>
          </div>
        </div>
        <div class="webform-actions">
          <a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-primary btn-block">📋 Review Applications</a>
        </div>
      </div>';
    }
    
    if ($output === '<div class="faculty-webforms-grid">') {
      $output = '<div class="no-webforms">
        <p>You don\'t have access to any webforms yet.</p>
        <p><strong>To get access:</strong></p>
        <ul>
          <li>Contact the administrator to configure webform permissions</li>
          <li>Ensure you have the proper faculty role assigned</li>
          <li>Check webform access settings for each form</li>
          <li>Have students select your research topics in their applications</li>
          <li>Be assigned as a supervisor in student applications</li>
        </ul>
      </div>';
    } else {
      $output .= '</div>';
    }
    
    return $output;
  }

  /**
   * Get appropriate icon for a webform based on title or ID.
   */
  protected function getWebformIcon($webform_title, $webform_id) {
    $title_lower = strtolower($webform_title);
    $id_lower = strtolower($webform_id);
    
    // Check for keywords in title or ID
    if (strpos($title_lower, 'summer') !== false || strpos($id_lower, 'summer') !== false) {
      return '☀️';
    } elseif (strpos($title_lower, 'year round') !== false || strpos($id_lower, 'year_round') !== false) {
      return '📅';
    } elseif (strpos($title_lower, 'phd') !== false || strpos($id_lower, 'phd') !== false || 
              strpos($title_lower, 'visiting') !== false || strpos($id_lower, 'visiting') !== false) {
      return '🎓';
    } elseif (strpos($title_lower, 'application') !== false || strpos($id_lower, 'application') !== false) {
      return '📝';
    } elseif (strpos($title_lower, 'evaluation') !== false || strpos($id_lower, 'evaluation') !== false) {
      return '⭐';
    } elseif (strpos($title_lower, 'feedback') !== false || strpos($id_lower, 'feedback') !== false) {
      return '💬';
    } else {
      return '📋'; // Default icon for any webform
    }
  }

  /**
   * Check if a webform is internship-related and accessible to faculty.
   */
  protected function isInternshipRelatedWebform($webform_id, $webform) {
    // Exclude template webforms (they start with 'template_')
    if (strpos($webform_id, 'template_') === 0) {
      return false;
    }
    
    $current_user = $this->currentUser();
    
    // Check if faculty has any accessible submissions for this webform
    $accessible_submissions = $this->facultyAccessService->getFacultyAccessibleSubmissions($current_user->id(), $webform_id);
    
    return !empty($accessible_submissions);
  }

  /**
   * Redirect to native webform submissions table view.
   */
  public function facultyWebformSubmissionsRedirect($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Check access to this webform
    if (!$this->isInternshipRelatedWebform($webform_id, $webform)) {
      throw new AccessDeniedHttpException();
    }
    
    // Redirect to the native webform submissions table
    // This uses the existing webform table view functionality
    $url = Url::fromRoute('entity.webform.results_submissions', [
      'webform' => $webform_id,
      'submission_view' => 'table'
    ])->toString();
    
    return new RedirectResponse($url);
  }

  /**
   * Faculty webform applications list - shows submissions for review.
   */
  public function facultyWebformApplications($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Check access to this webform
    if (!$this->isInternshipRelatedWebform($webform_id, $webform)) {
      throw new AccessDeniedHttpException();
    }
    
    // Get filter from URL parameter
    $request = \Drupal::request();
    $filter = $request->query->get('filter', 'all');
    
    // Validate filter parameter (security)
    $allowed_filters = ['all', 'pending', 'reviewed', 'approved', 'accept', 'rejected', 'reject'];
    if (!in_array($filter, $allowed_filters)) {
      $filter = 'all';
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Get title based on filter
    $title_map = [
      'all' => '📋 All Submitted Applications',
      'pending' => '⏳ Pending Review Applications',
      'reviewed' => '✅ Reviewed Applications',
      'approved' => '✅ Accepted Applications',
      'accept' => '✅ Accepted Applications',
      'rejected' => '❌ Rejected Applications',
      'reject' => '❌ Rejected Applications',
    ];
    $applications_title = $title_map[$filter] ?? '📋 Submitted Applications';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>📋 Review Applications: ' . $webform->label() . '</h1>
          <p>Review submitted applications and add faculty comments</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
        
      </div>',
    ];
    
    // Statistics summary with clickable cards
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'applications-statistics']],
      'title' => ['#markup' => '<h2>📈 Application Statistics</h2>'],
      'content' => ['#markup' => $this->getApplicationsStatistics($webform_id, $filter)],
    ];
    
    $build['applications_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-applications-table']],
      'title' => ['#markup' => '<h2 id="applications-title">' . $applications_title . '</h2>'],
      'content' => ['#markup' => $this->getFacultyApplicationsTable($webform_id, $filter)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="faculty-links">
        <a href="/faculty/webforms" class="btn btn-secondary">← Back to My Internship Applications</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Get faculty review status options from webform.
   */
  protected function getFacultyReviewStatusOptions($webform_id) {
    $webform = \Drupal\webform\Entity\Webform::load($webform_id);
    if (!$webform) {
      return [];
    }
    
    $elements = $webform->getElementsDecoded();
    
    // Try to find the faculty_review_status field
    if (isset($elements['faculty_review_status']['#options'])) {
      return $elements['faculty_review_status']['#options'];
    }
    
    // Fallback to default statuses if field not found
    return [
      'pending' => 'Pending Review',
      'accept' => 'Accept',
      'reject' => 'Reject',
    ];
  }

  /**
   * Get status badge configuration.
   */
  protected function getStatusBadgeConfig($status) {
    $status_lower = strtolower(str_replace(' ', '_', $status));
    
    $configs = [
      'pending' => ['icon' => '⏳', 'class' => 'pending', 'color' => '#ffc107'],
      'pending_review' => ['icon' => '⏳', 'class' => 'pending', 'color' => '#ffc107'],
      'accept' => ['icon' => '✅', 'class' => 'accept', 'color' => '#28a745'],
      'reject' => ['icon' => '❌', 'class' => 'reject', 'color' => '#dc3545'],
      'under_review' => ['icon' => '🔍', 'class' => 'under-review', 'color' => '#17a2b8'],
      'approved' => ['icon' => '✅', 'class' => 'approved', 'color' => '#28a745'],
      'rejected' => ['icon' => '❌', 'class' => 'rejected', 'color' => '#dc3545'],
      'on_hold' => ['icon' => '⏸️', 'class' => 'on-hold', 'color' => '#6c757d'],
    ];
    
    return $configs[$status_lower] ?? ['icon' => '📋', 'class' => 'default', 'color' => '#6c757d'];
  }

  /**
   * Get application statistics for faculty applications page.
   */
  protected function getApplicationsStatistics($webform_id, $current_filter = 'all') {
    try {
      $current_user = $this->currentUser();
      
      // Get only the submissions that this faculty member has access to
      $submissions = $this->facultyAccessService->getFacultyAccessibleSubmissions($current_user->id(), $webform_id);
      
      if (empty($submissions)) {
        return '<div class="no-statistics">
          <p>📊 No accessible applications yet.</p>
        </div>';
      }
      
      // Get dynamic status options from webform
      $status_options = $this->getFacultyReviewStatusOptions($webform_id);
      
      // Initialize stats with total and dynamic status counts
      $stats = ['total' => count($submissions)];
      
      // Initialize counters for each status option
      foreach ($status_options as $status_key => $status_label) {
        $stats[$status_key] = 0;
      }
      
      // Add pending counter if not in options
      if (!isset($stats['pending'])) {
        $stats['pending'] = 0;
      }
      
      // Count submissions by status from custom table
      foreach ($submissions as $submission) {
        // Get aggregated review status from custom table
        $status = $this->multiPreferenceService->getAggregatedReviewStatus(
          $submission->id(),
          $current_user->id()
        );
        
        // Increment counter for this status
        if (isset($stats[$status])) {
          $stats[$status]++;
        } else {
          // If status not in predefined list, count as pending
          $stats['pending']++;
        }
      }
      
      // Calculate reviewed applications
      $stats['reviewed'] = $stats['total'] - $stats['pending'];
      
      // Build statistics cards HTML with clickable links
      $base_url = '/faculty/webform/' . $webform_id . '/applications';
      $output = '<div class="applications-stats-grid">';
      
      // Total card - link to show all
      $active_class = ($current_filter === 'all') ? ' active' : '';
      $output .= '
        <a href="' . $base_url . '?filter=all" class="stat-card total clickable-stat-card' . $active_class . '" title="Click to show all applications">
          <div class="stat-icon">📊</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['total'] . '</div>
            <div class="stat-label">Total Applications</div>
          </div>
        </a>';
      
      // Pending card - link to show only pending
      $pending_count = $stats['pending'] ?? 0;
      $active_class = ($current_filter === 'pending') ? ' active' : '';
      $output .= '
        <a href="' . $base_url . '?filter=pending" class="stat-card pending clickable-stat-card' . $active_class . '" title="Click to show pending applications">
          <div class="stat-icon">⏳</div>
          <div class="stat-content">
            <div class="stat-number">' . $pending_count . '</div>
            <div class="stat-label">Pending Review</div>
          </div>
        </a>';
      
      // Dynamic status cards based on webform options
      foreach ($status_options as $status_key => $status_label) {
        if ($status_key === 'pending') {
          continue; // Skip pending as it's already shown above
        }
        
        $config = $this->getStatusBadgeConfig($status_key);
        $count = $stats[$status_key] ?? 0;
        $active_class = ($current_filter === $status_key) ? ' active' : '';
        
        $output .= '
        <a href="' . $base_url . '?filter=' . htmlspecialchars($status_key) . '" class="stat-card ' . htmlspecialchars($config['class']) . ' clickable-stat-card' . $active_class . '" title="Click to show ' . htmlspecialchars($status_label) . ' applications">
          <div class="stat-icon">' . $config['icon'] . '</div>
          <div class="stat-content">
            <div class="stat-number">' . $count . '</div>
            <div class="stat-label">' . htmlspecialchars($status_label) . '</div>
          </div>
        </a>';
      }
      
      // Reviewed card - link to show reviewed (accept + reject)
      $active_class = ($current_filter === 'reviewed') ? ' active' : '';
      $output .= '
        <a href="' . $base_url . '?filter=reviewed" class="stat-card reviewed clickable-stat-card' . $active_class . '" title="Click to show all reviewed applications">
          <div class="stat-icon">📋</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['reviewed'] . '</div>
            <div class="stat-label">Reviewed</div>
          </div>
        </a>';
      
      $output .= '</div>';
      
      return $output;
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load application statistics.</div>';
    }
  }

  /**
   * Get faculty applications in table format for better space efficiency.
   */
  protected function getFacultyApplicationsTable($webform_id, $filter = 'all') {
    try {
      $current_user = $this->currentUser();
      
      // Use the new service to get only accessible submissions for this faculty
      $submissions = $this->facultyAccessService->getFacultyAccessibleSubmissions($current_user->id(), $webform_id);
      
      if (empty($submissions)) {
        return '<div class="no-applications">
          <p>📝 No accessible applications for this webform.</p>
          <p>Applications will appear here when:</p>
          <ul>
            <li>Students submit applications and select your topics</li>
            <li>You are assigned as a supervisor</li>
            <li>You are granted direct access to the webform</li>
          </ul>
        </div>';
      }
      
      // Filter submissions based on filter parameter
      if ($filter !== 'all') {
        $faculty_uid = $current_user->id();
        $submissions = array_filter($submissions, function($submission) use ($filter, $faculty_uid) {
          // Get status from custom table
          $status = $this->multiPreferenceService->getAggregatedReviewStatus(
            $submission->id(),
            $faculty_uid
          );
          
          if ($filter === 'reviewed') {
            // Show all except pending
            return $status !== 'pending';
          } else {
            // Show specific status
            return $status === $filter;
          }
        });
      }
      
      // Check if filtered results are empty
      if (empty($submissions)) {
        $filter_labels = [
          'pending' => 'pending review',
          'reviewed' => 'reviewed',
          'approved' => 'accepted',
          'accept' => 'accepted',
          'rejected' => 'rejected',
          'reject' => 'rejected',
        ];
        $filter_label = $filter_labels[$filter] ?? $filter;
        
        return '<div class="no-filter-results" style="padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
          <p style="font-size: 18px; color: #666; margin: 0;">📭 No ' . htmlspecialchars($filter_label) . ' applications found.</p>
          <p style="color: #999; margin-top: 10px;">Try selecting a different filter above or <a href="/faculty/webform/' . $webform_id . '/applications?filter=all">view all applications</a>.</p>
        </div>';
      }
      
      // Sort by created date (descending)
      uasort($submissions, function($a, $b) {
        return $b->getCreatedTime() - $a->getCreatedTime();
      });
      
      // Check if this is a summer internship webform
      $webform = Webform::load($webform_id);
      $elements = $webform->getElementsDecoded();
      $internship_type = $elements['internship_type']['#default_value'] ?? NULL;
      $is_summer_internship = ($internship_type === 'summer_internship');
      
      // Check if this webform has reference approval enabled
      $has_reference_approval = $this->referenceApprovalService->webformHasReferenceApproval($webform_id);
      
      $output = '
      <div class="applications-table-wrapper">
        <table class="applications-table table table-striped">
          <thead>
            <tr>
              <th>ID</th>
              <th>Applicant Name</th>
              <th>Email</th>
              <th>Submitted</th>
              <th>Status</th>' . 
              ($is_summer_internship ? '<th>Priority</th>' : '') .
              ($has_reference_approval ? '<th>References</th>' : '') . '
              <th>Last Review</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y', $submission->getCreatedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Get applicant info using centralized helpers
        $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, 'Unknown Applicant');
        $applicant_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: 'Not provided';
        //echo '<pre>';print_r($data);echo '</pre>';
        // Get faculty review status from custom table
        $faculty_review_status = $this->multiPreferenceService->getAggregatedReviewStatus(
          $submission->id(),
          $current_user->id()
        );
        
        // Get latest review for comments and date
        $latest_review = $this->multiPreferenceService->getLatestReview(
          $submission->id(),
          $current_user->id()
        );
        $faculty_comments = $latest_review ? $latest_review->faculty_comments : '';
        $last_review = $latest_review && $latest_review->reviewed_at ? date('Y-m-d H:i', $latest_review->reviewed_at) : 'Not reviewed';
        
        // Get status options to find the label
        $status_options = $this->getFacultyReviewStatusOptions($webform_id);
        $status_label = $status_options[$faculty_review_status] ?? ucfirst(str_replace('_', ' ', $faculty_review_status));
        
        // Get status badge configuration
        $config = $this->getStatusBadgeConfig($faculty_review_status);
        
        $status_badge = '<span class="status-badge ' . $config['class'] . '">' . $config['icon'] . ' ' . htmlspecialchars($status_label) . '</span>';
        $row_class = 'row-' . $config['class'];
        
        // Format last review date
        if ($last_review !== 'Not reviewed' && !empty($last_review)) {
          $last_review = date('M d, Y', strtotime($last_review));
        }
        
        // Check if references are blocking review
        $can_review = TRUE;
        $blocking_reason = '';
        if ($has_reference_approval && $faculty_review_status === 'pending') {
          $approval_stats = $this->referenceApprovalService->getSubmissionApprovalStats($submission_id);
          $expected_count = $this->referenceApprovalService->countReferenceApprovalFields($webform_id);
          
          // NEW LOGIC: Allow review if at least 1 reference is approved
          // Block ONLY if ALL references are rejected OR no references yet
          if ($approval_stats['total'] > 0) {
            // If all references have rejected, block review
            if ($approval_stats['rejected'] == $approval_stats['total']) {
              $can_review = FALSE;
              $blocking_reason = 'All references have been rejected';
            }
            // If no approvals yet and still pending, wait
            elseif ($approval_stats['approved'] == 0 && $approval_stats['pending'] > 0) {
              $can_review = FALSE;
              $blocking_reason = 'Waiting for reference approval';
            }
            // At least 1 approved - allow review
          } elseif ($expected_count > 0) {
            // No references submitted yet
            $can_review = FALSE;
            $blocking_reason = 'Waiting for references';
          }
        }
        
        // Check capacity if can still review
        $capacity_blocked = FALSE;
        if ($can_review && $faculty_review_status === 'pending') {
          $capacity_service = \Drupal::service('avt_internship.faculty_capacity');
          $capacity_check = $capacity_service->canReviewSubmission($current_user->id(), $submission_id, $webform_id);
          
          if (!$capacity_check['can_review'] && $capacity_check['blocking_type'] === 'capacity') {
            $can_review = FALSE;
            $capacity_blocked = TRUE;
            $blocking_reason = $capacity_check['reason'];
          }
        }
        
        // Show appropriate button based on review status, references, and capacity
        $action_button = '';
        if ($faculty_review_status === 'pending') {
          if ($capacity_blocked) {
            // Capacity full - show disabled button with tooltip
            $action_button = '<button class="btn btn-sm btn-warning" disabled title="' . htmlspecialchars($blocking_reason) . '">⚠️ No Capacity</button>';
          }
          elseif ($can_review) {
            // Can review - show Review button
            $action_button = '<a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-primary">📝 Review</a>';
          } else {
            // References or other blocking - show View button
            $action_button = '<a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-secondary" title="' . htmlspecialchars($blocking_reason) . '">👁️ View</a>';
          }
        } else {
          $action_button = '<a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View</a>';
        }
        
        // Get all priorities for summer internship from custom table (faculty might review multiple preferences)
        $priority_cell = '';
        if ($is_summer_internship) {
          // Get all reviews by this faculty for this submission
          $all_reviews = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
            ->fields('fr', ['preference_number', 'selection_priority', 'review_status'])
            ->condition('submission_id', $submission_id)
            ->condition('faculty_uid', $current_user->id())
            ->orderBy('preference_number', 'ASC')
            ->execute()
            ->fetchAll();
          
          if (!empty($all_reviews)) {
            $priority_badges = [];
            foreach ($all_reviews as $review) {
              if (!empty($review->selection_priority) && ($review->review_status === 'accept')) {
                // Color code by preference: 1=blue, 2=green, 3=red
                $badge_colors = [1 => 'primary', 2 => 'success', 3 => 'danger'];
                $badge_color = $badge_colors[$review->preference_number] ?? 'secondary';
                $pref_ordinal = ['1' => '1st', '2' => '2nd', '3' => '3rd'][$review->preference_number] ?? $review->preference_number . 'th';
                $title_text = 'Student\'s ' . $pref_ordinal . ' Preference - Faculty gave Priority Ranking #' . $review->selection_priority;
                $priority_badges[] = '<span class="badge bg-' . $badge_color . '" style="margin: 2px; cursor: help;" title="' . htmlspecialchars($title_text) . '">🎯' . htmlspecialchars($review->preference_number) . '→#' . htmlspecialchars($review->selection_priority) . '</span>';
              }
            }
            if (!empty($priority_badges)) {
              $priority_cell = '<td class="priority-cell">' . implode(' ', $priority_badges) . '</td>';
            } else {
              $priority_cell = '<td class="priority-cell"><span class="text-muted">—</span></td>';
            }
          } else {
            $priority_cell = '<td class="priority-cell"><span class="text-muted">—</span></td>';
          }
        }
        
        // Get reference approval info if enabled
        $reference_cell = '';
        if ($has_reference_approval) {
          $reference_cell = '<td class="reference-cell">' . $this->referenceApprovalService->getApprovalSummaryBadge($submission_id, $webform_id) . '</td>';
        }
        
        $output .= '
        <tr class="' . $row_class . ' application-row" data-status="' . htmlspecialchars($faculty_review_status) . '">
          <td class="id-cell">#' . $submission_id . '</td>
          <td class="name-cell">
            <div class="applicant-name">' . htmlspecialchars($applicant_name) . '</div>
          </td>
          <td class="email-cell">' . htmlspecialchars($applicant_email) . '</td>
          <td class="date-cell">' . $created . '</td>
          <td class="status-cell">' . $status_badge . '</td>' .
          $priority_cell .
          $reference_cell . '
          <td class="review-cell">' . htmlspecialchars($last_review) . '</td>
          <td class="actions-cell">' . $action_button . '</td>
        </tr>';
      }
      
      $output .= '
          </tbody>
        </table>
      </div>';
      
      return $output;
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load applications table.</div>';
    }
  }

  /**
   * Faculty review submission page - custom review interface.
   */
  public function facultyReviewSubmission($submission_id) {
    $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
    
    if (!$submission) {
      throw new NotFoundHttpException();
    }
    
    $current_user = $this->currentUser();
    
    // Check if faculty can access this submission
    if (!$this->facultyAccessService->canFacultyAccessSubmission($current_user->id(), $submission)) {
      throw new AccessDeniedHttpException('You do not have permission to access this submission.');
    }
    
    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    
    $data = $submission->getData();
    $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, 'Unknown Applicant');
    
    // Check internship type to determine review display
    $internship_type = $data['internship_type'] ?? '';
    $is_summer = $internship_type === 'summer_internship';
    
    // Use the new helper function to check if faculty can/should review
    $faculty_review_check = $this->canFacultyReview($submission_id, $current_user->id(), $data);
    $all_faculty_preferences_reviewed = $faculty_review_check['all_preferences_reviewed'];
    $can_faculty_review = $faculty_review_check['can_review'];
    $faculty_review_status = $all_faculty_preferences_reviewed ? 'reviewed' : 'pending';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
      <div class="title-block">
        <h1>📋 Review Application: ' . htmlspecialchars($applicant_name) . '</h1>
        <p>' . $webform->label() . ' - Submission #' . $submission_id . '</p>
      </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    // Application data with native webform view
    $build['application_data'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'application-data']],
      'title' => ['#markup' => '<h2>📄 Application Details</h2>'],
      'content' => $this->getNativeWebformView($submission),
    ];
    
    // Reference Approvals section (if applicable)
    $can_review = TRUE;
    $reference_blocking_message = '';
    if ($this->referenceApprovalService->webformHasReferenceApproval($webform_id)) {
      $approval_stats = $this->referenceApprovalService->getSubmissionApprovalStats($submission_id);
      if ($approval_stats['total'] > 0) {
        $build['reference_approvals'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['dashboard-section', 'reference-approvals']],
          'title' => ['#markup' => '<h2>📝 Reference Approvals</h2>'],
          'content' => ['#markup' => $this->referenceApprovalService->getApprovalDetailsHtml($submission_id)],
        ];
        
        // Check if references allow review
        // NEW LOGIC: Allow review if at least 1 reference is approved
        // Block ONLY if ALL references are rejected
        $expected_count = $this->referenceApprovalService->countReferenceApprovalFields($webform_id);
        
        if ($approval_stats['total'] > 0) {
          // If ALL references have rejected, block review
          if ($approval_stats['rejected'] == $approval_stats['total']) {
            $can_review = FALSE;
            $reference_blocking_message = '<div class="alert alert-danger" style="margin: 20px 0;">
              <strong>❌ Cannot Review:</strong> All references have been rejected. Faculty review is blocked.
            </div>';
          }
          // If no approvals yet and still pending, show waiting message but don't block
          elseif ($approval_stats['approved'] == 0 && $approval_stats['pending'] > 0) {
            $can_review = FALSE;
            $reference_blocking_message = '<div class="alert alert-warning" style="margin: 20px 0;">
              <strong>⏳ Waiting for References:</strong> At least one reference must approve before faculty can review. 
              Currently ' . $approval_stats['pending'] . ' reference(s) pending.
            </div>';
          }
          // At least 1 approved - allow review (even if some rejected or pending)
          elseif ($approval_stats['approved'] > 0) {
            // Show info if some references still pending or rejected
            if ($approval_stats['pending'] > 0 || $approval_stats['rejected'] > 0) {
              $reference_blocking_message = '<div class="alert alert-info" style="margin: 20px 0;">
                <strong>ℹ️ Reference Status:</strong> ' . $approval_stats['approved'] . ' approved, ' . 
                $approval_stats['rejected'] . ' rejected, ' . $approval_stats['pending'] . ' pending. 
                <br><small>Review is allowed since at least one reference has approved.</small>
              </div>';
            }
          }
        }
      }
    }
    
    // Faculty review section - use unified multi-preference display for summer internships
    $current_user_uid = \Drupal::currentUser()->id();
    
    if ($is_summer) {
      // For summer internships, show multi-preference review display (filtered to current faculty only)
      $build['faculty_review'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section', 'multi-preference-reviews']],
        'content' => [
          '#markup' => \Drupal\avt_internship\Helper\InternshipHelper::buildReviewDisplay($submission_id, $current_user_uid),
        ],
      ];
      
      // Add action buttons below the multi-preference display - centered and side-by-side with clean styling
      $action_buttons = '<div class="faculty-actions mb-5 text-center">';
      if (!$can_review) {
        // References not approved - show blocking message
        $action_buttons .= '<div>' . $reference_blocking_message . '</div>';
        $action_buttons .= '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary btn-lg">← Back to Applications</a>';
      } elseif ($all_faculty_preferences_reviewed) {
        // All faculty's assigned preferences have been reviewed
        $total_count = $faculty_review_check['total_faculty_topics'];
        $action_buttons .= '<div class="alert alert-success" style="margin: 20px 0;">';
        $action_buttons .= '<strong>✅ Review Complete:</strong> You have reviewed all ' . $total_count . ' preference' . ($total_count != 1 ? 's' : '') . ' assigned to you.';
        $action_buttons .= '</div>';
        $action_buttons .= '<div>';
        $action_buttons .= '<a href="/faculty/review/' . $submission_id . '/form" class="btn btn-secondary btn-lg">👁️ View/Update Your Reviews</a>';
        $action_buttons .= '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary btn-lg">← Back to Applications</a>';
        $action_buttons .= '</div>';
      } else {
        // Faculty still has preferences to review
        $pending_count = $faculty_review_check['pending_count'];
        $total_count = $faculty_review_check['total_faculty_topics'];
        $reviewed_count = $total_count - $pending_count;
        
        $action_buttons .= '<div class="alert alert-info" style="margin: 20px 0;">';
        $action_buttons .= '<strong>⏳ Pending Review:</strong> You have reviewed ' . $reviewed_count . ' of ' . $total_count . ' preference' . ($total_count != 1 ? 's' : '') . '. ';
        $action_buttons .= $pending_count . ' preference' . ($pending_count != 1 ? 's' : '') . ' still need' . ($pending_count == 1 ? 's' : '') . ' your review.';
        $action_buttons .= '</div>';
        $action_buttons .= '<div>';
        $action_buttons .= '<a href="/faculty/review/' . $submission_id . '/form" class="btn btn-primary btn-lg">📝 Review/Update Your Reviews</a>';
        $action_buttons .= '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary btn-lg">← Back to Applications</a>';
        $action_buttons .= '</div>';
      }
      $action_buttons .= '</div>';
      
      $build['faculty_actions'] = [
        '#markup' => $action_buttons,
      ];
    } else {
      // Regular internship - use unified InternshipHelper display
      $build['faculty_review'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section', 'faculty-review-container']],
        'content' => [
          '#markup' => \Drupal\avt_internship\Helper\InternshipHelper::buildReviewDisplay($submission_id, $current_user_uid),
        ],
      ];
      
      // Add action buttons for regular internships matching summer internship style
      $action_buttons = '<div class="faculty-actions mb-5 text-center">';
      if ($faculty_review_status === 'pending' && $can_review) {
        // All references approved - show review button
        $action_buttons .= '<div>';
        $action_buttons .= '<a href="/faculty/review/' . $submission_id . '/form" class="btn btn-primary btn-lg">📝 Start Review</a>';
        $action_buttons .= '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary btn-lg">← Back to Applications</a>';
        $action_buttons .= '</div>';
      } elseif ($faculty_review_status === 'pending' && !$can_review) {
        // References pending - viewing only, no review button shown
        $action_buttons .= '<div class="alert alert-warning" style="margin: 20px 0;">';
        $action_buttons .= '<strong>👁️ View Mode:</strong> Waiting for all references to be approved before you can review this application.';
        $action_buttons .= '</div>';
        $action_buttons .= '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary btn-lg">← Back to Applications</a>';
      } else {
        // Already reviewed
        $action_buttons .= '<div>';
        $action_buttons .= '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary btn-lg">← Back to Applications</a>';
        $action_buttons .= '</div>';
      }
      $action_buttons .= '</div>';
      
      $build['links'] = [
        '#markup' => $action_buttons,
      ];
    }
    
    // Note: Button section already added above for both summer and regular internships

    return $build;
  }

  /**
   * Get native webform submission view excluding faculty fields.
   */
  protected function getNativeWebformView($submission) {
    // Use native webform submission view builder
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    
    // Render the submission in 'html' view mode
    $build = $view_builder->view($submission, 'html');
    
    // Remove faculty review fields from the rendered output (these are managed in custom table)
    $faculty_fields = [
      'faculty_review_section', 
      'faculty_review_status', 
      'faculty_comments', 
      'admin_processing_section', 
      'application_status',  // Stored in avt_internship_faculty_reviews, not webform data
      'admin_comments'
    ];
    
    // Process the build array to exclude faculty fields
    if (isset($build['submission'])) {
      foreach ($faculty_fields as $field) {
        if (isset($build['submission'][$field])) {
          unset($build['submission'][$field]);
        }
      }
    }
    
    return $build;
  }

  /**
   * Display current review status if any.
   */
  protected function displayCurrentReviewStatus($submission, $webform_id = NULL) {
    $current_user = $this->currentUser();
    $submission_id = $submission->id();
    
    if (!$submission_id) {
      return '<div class="alert alert-info"><strong>Status:</strong> ⏳ Pending Review</div>';
    }

    // Get all reviews for this submission from custom table
    $reviews = $this->multiPreferenceService->getFacultyReviewsForSubmission(
      $submission_id,
      $current_user->id()
    );

    // If no reviews in custom table, show pending status
    if (empty($reviews)) {
      return '<div class="alert alert-info"><strong>Status:</strong> ⏳ Pending Review</div>';
    }

    // Get dynamic status options if webform_id is provided
    $status_options = [];
    if ($webform_id) {
      $status_options = $this->getFacultyReviewStatusOptions($webform_id);
    }

    // Get reviewer name
    $reviewer = $current_user->getDisplayName();

    $output = '<div class="alert alert-light border">
      <h5>Current Review Status</h5>
      <p><strong>Reviewer:</strong> ' . htmlspecialchars($reviewer) . '</p>';

    // Display each preference review separately
    foreach ($reviews as $pref_num => $review) {
      $status = $review['review_status'];
      $status_label = $status_options[$status] ?? ucfirst(str_replace('_', ' ', $status));
      
      // Get status badge configuration
      $config = $this->getStatusBadgeConfig($status);
      
      // Determine badge color based on status
      $badge_class = 'bg-secondary';
      if ($status === 'accept') {
        $badge_class = 'bg-success';
      } elseif ($status === 'reject') {
        $badge_class = 'bg-danger';
      } elseif ($status === 'pending') {
        $badge_class = 'bg-warning';
      }
      
      $badge = '<span class="badge ' . $badge_class . '">' . $config['icon'] . ' ' . htmlspecialchars($status_label) . '</span>';
      
      // Get topic name if available
      $topic_name = '';
      if (!empty($review['topic_id'])) {
        $topic_node = \Drupal\node\Entity\Node::load($review['topic_id']);
        if ($topic_node) {
          $topic_name = $topic_node->getTitle();
        }
      }

      $output .= '<div class="preference-review mb-3 p-3" style="background: #f8f9fa; border-left: 4px solid ' . ($status === 'accept' ? '#28a745' : ($status === 'reject' ? '#dc3545' : '#6c757d')) . ';">';
      $output .= '<h6><strong>Preference ' . $pref_num . '</strong>' . ($topic_name ? ': ' . htmlspecialchars($topic_name) : '') . '</h6>';
      $output .= '<p><strong>Status:</strong> ' . $badge . '</p>';
      
      if (!empty($review['selection_priority'])) {
        $output .= '<p><strong>Selection Priority:</strong> ' . htmlspecialchars($review['selection_priority']) . '</p>';
      }
      
      if (!empty($review['reviewed_at'])) {
        $output .= '<p><strong>Review Date:</strong> ' . date('Y-m-d H:i', $review['reviewed_at']) . '</p>';
      }
      
      if (!empty($review['faculty_comments'])) {
        $output .= '<p><strong>Comments:</strong></p><blockquote class="blockquote mb-0" style="font-size: 0.95rem;">' . nl2br(htmlspecialchars($review['faculty_comments'])) . '</blockquote>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div>';

    return $output;
  }

  /**
   * Helper: Get node count by type.
   */
  protected function getNodeCount($type) {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', $type)
        ->accessCheck(FALSE);
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Helper: Get node count by author.
   */
  protected function getNodeCountByAuthor($type, $uid) {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', $type)
        ->condition('uid', $uid)
        ->accessCheck(FALSE);
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Helper: Get webform submission count.
   */
  protected function getWebformSubmissionCount($webform_id) {
    try {
      $webform = Webform::load($webform_id);
      if ($webform) {
        $query = \Drupal::entityQuery('webform_submission')
          ->condition('webform_id', $webform_id)
          ->accessCheck(FALSE);
        return $query->count()->execute();
      }
      return 0;
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Format field label for display.
   */
  protected function formatFieldLabel($key) {
    // Convert underscores to spaces and capitalize words
    return ucwords(str_replace('_', ' ', $key));
  }

  /**
   * Check if faculty can review this submission.
   * 
   * For summer internships:
   * - Checks if faculty has reviewed ALL their assigned preference topics
   * - Faculty can only review topics they own (as author or supervisor)
   * 
   * For regular internships:
   * - Checks if faculty has provided any review
   * 
   * @param int $submission_id
   *   The submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param array $data
   *   The submission data.
   * 
   * @return array
   *   Array with:
   *   - 'can_review': TRUE if faculty can/should review, FALSE if already complete
   *   - 'all_preferences_reviewed': TRUE if all faculty's preferences reviewed
   *   - 'faculty_preferences': Array of topic IDs this faculty should review
   *   - 'reviewed_topics': Array of topic IDs faculty has already reviewed
   *   - 'pending_topics': Array of topic IDs faculty still needs to review
   */
  protected function canFacultyReview($submission_id, $faculty_uid, $data) {
    $result = [
      'can_review' => TRUE,
      'all_preferences_reviewed' => FALSE,
      'faculty_preferences' => [],
      'reviewed_topics' => [],
      'pending_topics' => [],
      'total_faculty_topics' => 0, // How many topics belong to this faculty
      'pending_count' => 0, // How many still need review
    ];

    // Check internship type
    $internship_type = $data['internship_type'] ?? '';
    $is_summer = $internship_type === 'summer_internship';

    if ($is_summer) {
      // Get all preferences from submission
      $preferences = [];
      if (!empty($data['first_preference'])) $preferences[] = $data['first_preference'];
      if (!empty($data['second_preference'])) $preferences[] = $data['second_preference'];
      if (!empty($data['third_preference'])) $preferences[] = $data['third_preference'];

      // Get faculty's topic IDs (topics they own or supervise)
      $faculty_topic_query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_topic')
        ->condition('status', 1) // Only published topics
        ->accessCheck(FALSE);

      // Topics where faculty is author OR supervisor
      // Try both author (uid) and supervisor field if it exists
      $group = $faculty_topic_query->orConditionGroup()
        ->condition('uid', $faculty_uid);
      
      // Safely try to add supervisor condition
      try {
        $group->condition('field_faculty_supervisor', $faculty_uid);
      } catch (\Exception $e) {
        // Field might not exist, that's okay - we still check uid
      }
      
      $faculty_topic_query->condition($group);
      $faculty_topic_ids = $faculty_topic_query->execute();

      // Find which preferences belong to this faculty
      $faculty_preferences = array_intersect($preferences, $faculty_topic_ids);
      $result['faculty_preferences'] = array_values($faculty_preferences);
      $result['total_faculty_topics'] = count($faculty_preferences);

      if (!empty($faculty_preferences)) {
        // Get faculty's reviews for this submission
        $faculty_reviews = $this->multiPreferenceService->getFacultyReviewsForSubmission($submission_id, $faculty_uid);
        $reviewed_topic_ids = [];
        foreach ($faculty_reviews as $review) {
          // Reviews are returned as associative arrays
          $reviewed_topic_ids[] = $review['topic_id'];
        }
        $result['reviewed_topics'] = $reviewed_topic_ids;

        // Find pending topics
        $pending = array_diff($faculty_preferences, $reviewed_topic_ids);
        $result['pending_topics'] = array_values($pending);
        $result['pending_count'] = count($pending);

        // Check if all faculty preferences have been reviewed
        $result['all_preferences_reviewed'] = empty($pending);
        $result['can_review'] = !$result['all_preferences_reviewed'];
      } else {
        // If no preferences belong to this faculty, they shouldn't review
        $result['all_preferences_reviewed'] = TRUE;
        $result['can_review'] = FALSE;
        $result['pending_count'] = 0;
      }
    } else {
      // Regular internship - check if faculty has any review
      $has_reviewed = $this->multiPreferenceService->hasReviewed($submission_id, $faculty_uid);
      $result['all_preferences_reviewed'] = $has_reviewed;
      $result['can_review'] = !$has_reviewed;
    }

    return $result;
  }

  /**
   * Check if Dean SA can review this submission.
   * 
   * For summer internships:
   * - Gets all preference topics from submission
   * - Checks if ALL preferences have been reviewed by their respective faculty
   * - Dean can only review after all faculty reviews are complete
   * 
   * For regular internships:
   * - Checks if faculty has provided their review
   * 
   * @param int $submission_id
   *   The submission ID.
   * @param array $data
   *   The submission data.
   * 
   * @return array
   *   Array with:
   *   - 'can_review': TRUE if Dean can review, FALSE if waiting for faculty
   *   - 'all_faculty_reviews_complete': TRUE if all faculty reviewed
   *   - 'preferences': Array of all preference topic IDs
   *   - 'review_status': Array of review status per preference
   *   - 'pending_count': Number of preferences still pending
   *   - 'reviewed_count': Number of preferences reviewed
   */
  protected function canDeanSAReview($submission_id, $data) {
    $result = [
      'can_review' => FALSE,
      'all_faculty_reviews_complete' => FALSE,
      'preferences' => [],
      'review_status' => [],
      'pending_count' => 0,
      'reviewed_count' => 0,
    ];

    // Check internship type
    $internship_type = $data['internship_type'] ?? '';
    $is_summer = $internship_type === 'summer_internship';

    if ($is_summer) {
      // Get all preferences from submission
      $preferences = [];
      if (!empty($data['first_preference'])) $preferences[] = $data['first_preference'];
      if (!empty($data['second_preference'])) $preferences[] = $data['second_preference'];
      if (!empty($data['third_preference'])) $preferences[] = $data['third_preference'];

      $result['preferences'] = $preferences;

      if (empty($preferences)) {
        // No preferences selected - Dean can review
        $result['can_review'] = TRUE;
        $result['all_faculty_reviews_complete'] = TRUE;
        return $result;
      }

      // Get all faculty reviews for this submission (from ALL faculty)
      // Query directly since service method requires faculty_uid
      $database = \Drupal::database();
      $all_reviews = $database->select('avt_internship_faculty_reviews', 'r')
        ->fields('r', ['topic_id'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchAll();
      
      $reviewed_topic_ids = [];
      foreach ($all_reviews as $review) {
        $reviewed_topic_ids[] = $review->topic_id;
      }

      // Check each preference
      foreach ($preferences as $pref_num => $topic_id) {
        if (in_array($topic_id, $reviewed_topic_ids)) {
          $result['review_status'][$topic_id] = 'reviewed';
          $result['reviewed_count']++;
        } else {
          $result['review_status'][$topic_id] = 'pending';
          $result['pending_count']++;
        }
      }

      // Dean can review only if ALL preferences have faculty reviews
      $result['all_faculty_reviews_complete'] = ($result['pending_count'] === 0);
      $result['can_review'] = $result['all_faculty_reviews_complete'];

    } else {
      // Regular internship - check if any faculty has reviewed
      // Query directly since service method requires faculty_uid
      $database = \Drupal::database();
      $review_count = $database->select('avt_internship_faculty_reviews', 'r')
        ->condition('submission_id', $submission_id)
        ->countQuery()
        ->execute()
        ->fetchField();
      
      $has_faculty_review = $review_count > 0;

      $result['all_faculty_reviews_complete'] = $has_faculty_review;
      $result['can_review'] = $has_faculty_review;
      $result['reviewed_count'] = $has_faculty_review ? 1 : 0;
      $result['pending_count'] = $has_faculty_review ? 0 : 1;
    }

    return $result;
  }

  /**
   * Build student count update banner.
   */
  protected function buildStudentCountBanner($faculty_uid) {
    $config = $this->config('avt_internship.settings');
    $max_students = $config->get('max_students_per_faculty') ?: 6;
    
    $banner_html = '<div class="student-count-banner-wrapper">
  <div class="alert alert-warning student-count-banner" id="student-count-banner" role="alert">
    <div class="banner-header">
      <span class="banner-icon">⚠️</span>
      <h4 class="banner-title">Action Required: Update Your Student Supervision Count</h4>
    </div>
    
    <p class="banner-description">
      To help us manage faculty workload effectively, please tell us how many students are currently under your supervision.
    </p>
    
    <form id="student-count-form" class="student-count-form mt-3" data-faculty-uid="' . $faculty_uid . '">
      <div class="row">
        <div class="col-md-4 mb-3">
          <label for="current_student_count" class="form-label">
            Current Students Under Me <span class="text-danger">*</span>
          </label>
          <input type="number" 
                 class="form-control form-control-lg" 
                 id="current_student_count" 
                 name="current_student_count" 
                 min="0" 
                 max="' . $max_students . '" 
                 required
                 placeholder="Enter number (0-' . $max_students . ')" />
          <small class="form-text text-muted">Enter 0 if you have no students currently</small>
        </div>
        
        <div class="col-md-4 mb-3">
          <label class="form-label">Maximum Allowed</label>
          <div class="capacity-display">
            <span class="badge bg-primary fs-5">' . $max_students . ' students</span>
          </div>
        </div>
        
        <div class="col-md-4 mb-3 d-flex align-items-end">
          <div class="button-group w-100">
            <button type="submit" class="btn btn-success btn-lg w-100 btn-update-count">
              <i class="fas fa-check"></i> Update Count
            </button>
          </div>
        </div>
      </div>
      
      <div id="capacity-warning" class="alert alert-info" style="display:none;">
        <strong>Available Slots:</strong> <span id="available-slots"></span>
      </div>
      
      <div id="over-capacity-warning" class="alert alert-danger" style="display:none;">
        <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> Your current student count exceeds the maximum allowed capacity. 
        You won\'t be able to create new topics or approve new students until capacity is available.
      </div>
    </form>
    
    <div id="banner-success-message" class="alert alert-success" style="display:none;">
      <i class="fas fa-check-circle"></i> <strong>Success!</strong> Your student count has been updated.
    </div>
  </div>
</div>';
    
    return [
      '#markup' => $banner_html,
      '#allowed_tags' => ['div', 'button', 'span', 'h4', 'p', 'form', 'label', 'input', 'small', 'i', 'strong'],
    ];
  }

  /**
   * Build capacity widget showing current student count with edit option.
   */
  protected function buildCapacityWidget($faculty_uid, $current_count) {
    $config = $this->config('avt_internship.settings');
    $max_students = $config->get('max_students_per_faculty') ?: 6;
    $available = max(0, $max_students - $current_count);
    $percentage = ($current_count / $max_students) * 100;
    
    // Determine status color
    $status_class = 'success';
    $status_icon = '✅';
    if ($current_count >= $max_students) {
      $status_class = 'danger';
      $status_icon = '⚠️';
    } elseif ($current_count >= ($max_students * 0.8)) {
      $status_class = 'warning';
      $status_icon = '⚡';
    }
    
    $widget_html = '<div class="capacity-widget-wrapper mb-4">
  <div class="card capacity-widget">
    <div class="card-body">
      <div class="capacity-header">
        <h5 class="card-title">
          <i class="fas fa-users"></i> Student Supervision Capacity
        </h5>
        <button type="button" class="btn btn-sm btn-outline-primary edit-capacity-btn" id="edit-capacity-btn">
          <i class="fas fa-edit"></i> Update
        </button>
      </div>
      
      <div class="capacity-display-section" id="capacity-display-section">
        <div class="row text-center">
          <div class="col-md-4">
            <div class="stat-box">
              <div class="stat-label">Current Students</div>
              <div class="stat-value text-primary">' . $current_count . '</div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stat-box">
              <div class="stat-label">Maximum Allowed</div>
              <div class="stat-value text-info">' . $max_students . '</div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stat-box">
              <div class="stat-label">Available Slots</div>
              <div class="stat-value text-' . $status_class . '">' . $status_icon . ' ' . $available . '</div>
            </div>
          </div>
        </div>
        
        <div class="progress mt-3" style="height: 25px;">
          <div class="progress-bar bg-' . $status_class . '" role="progressbar" style="width: ' . $percentage . '%;" aria-valuenow="' . $current_count . '" aria-valuemin="0" aria-valuemax="' . $max_students . '">
            ' . $current_count . ' / ' . $max_students . '
          </div>
        </div>
        
        ' . ($current_count >= $max_students ? 
          '<div class="alert alert-danger mt-3 mb-0">
            <i class="fas fa-exclamation-triangle"></i> <strong>Capacity Full:</strong> You cannot create new topics or approve new students until capacity is available.
          </div>' : '') . '
      </div>
      
      <div class="capacity-edit-section" id="capacity-edit-section" style="display:none;">
        <form id="capacity-update-form" class="capacity-update-form" data-faculty-uid="' . $faculty_uid . '" data-current-count="' . $current_count . '">
          <div class="row align-items-end">
            <div class="col-md-6">
              <label for="update_student_count" class="form-label">
                Update Current Students <span class="text-danger">*</span>
              </label>
              <input type="number" 
                     class="form-control form-control-lg" 
                     id="update_student_count" 
                     name="update_student_count" 
                     min="0" 
                     max="' . $max_students . '" 
                     value="' . $current_count . '"
                     required
                     placeholder="Enter number (0-' . $max_students . ')">
            </div>
            <div class="col-md-6">
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success btn-lg flex-fill">
                  <i class="fas fa-check"></i> Save Changes
                </button>
                <button type="button" class="btn btn-secondary btn-lg cancel-edit-btn">
                  <i class="fas fa-times"></i> Cancel
                </button>
              </div>
            </div>
          </div>
          
          <div id="widget-capacity-warning" class="alert alert-info mt-3" style="display:none;">
            <strong>Available Slots:</strong> <span id="widget-available-slots"></span>
          </div>
          
          <div id="widget-over-capacity-warning" class="alert alert-danger mt-3" style="display:none;">
            <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> This exceeds the maximum allowed capacity.
          </div>
        </form>
        
        <div id="widget-success-message" class="alert alert-success mt-3" style="display:none;">
          <i class="fas fa-check-circle"></i> <strong>Success!</strong> Your student count has been updated.
        </div>
      </div>
    </div>
  </div>
</div>';
    
    return [
      '#markup' => $widget_html,
      '#allowed_tags' => ['div', 'h5', 'button', 'i', 'span', 'form', 'label', 'input', 'strong', 'p'],
    ];
  }

}
