<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_internship\Service\ReferenceApprovalService;
use Drupal\avt_internship\Service\MultiPreferenceReviewService;
use Drupal\avt_internship\Helper\InternshipHelper;
use Drupal\Core\Database\Connection;

/**
 * Enhanced controller for dean/system administrator dashboard functionality.
 * 
 * This controller provides all dean-specific dashboard features including:
 * - Dean dashboard with comprehensive overview
 * - Administrative access to all webforms
 * - Complete application review interface
 * - System-wide statistics and reporting
 * - Administrative oversight capabilities
 */
class DeanDashboardController extends ControllerBase {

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
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a DeanDashboardController object.
   *
   * @param \Drupal\avt_internship\Service\ReferenceApprovalService $reference_approval_service
   *   The reference approval service.
   * @param \Drupal\avt_internship\Service\MultiPreferenceReviewService $multi_preference_service
   *   The multi-preference review service.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(
    ReferenceApprovalService $reference_approval_service,
    MultiPreferenceReviewService $multi_preference_service,
    Connection $database
  ) {
    $this->referenceApprovalService = $reference_approval_service;
    $this->multiPreferenceService = $multi_preference_service;
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_internship.reference_approval'),
      $container->get('avt_internship.multi_preference_review'),
      $container->get('database')
    );
  }

  /**
   * Dean dashboard showing system overview and administrative functions.
   */
  public function deanDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Enhanced header with dean role identification
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
            <h1>Welcome, ' . htmlspecialchars($user_name) . '</h1>
            <p>Dean Dashboard - Administrative oversight and system management</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
        
      </div>',
    ];
    
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-section quick-actions">
        <h2>⚡ Administrative Actions</h2>
        <div class="action-buttons action-buttons-grid">
          <a href="/dean/webforms" class="action-btn primary">📋 Internship Applications</a>
          <a href="/dean/offer-letters-overview" class="action-btn success">📄 Offer Letters</a>
          <a href="/dean/certificates-overview" class="action-btn secondary">🎓 Certificates</a>
          <a href="/dean/topic-management" class="action-btn info">🎯 Topic Management</a>
          <a href="/dean/settings-overview" class="action-btn warning">⚙️ Settings</a>
        </div>
      </div>',
    ];
    
    $build['system_overview'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-overview']],
      'title' => ['#markup' => '<h2>🔍 System Overview</h2>'],
      'content' => ['#markup' => $this->getDeanSystemOverview()],
    ];
    
    $build['pending_reviews'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-pending']],
      'title' => ['#markup' => '<h2>⏳ Pending Dean/SA Reviews</h2>'],
      'content' => ['#markup' => $this->getDeanPendingReviews()],
    ];
    
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-statistics']],
      'title' => ['#markup' => '<h2>📈 System Statistics</h2>'],
      'content' => ['#markup' => $this->getDeanStatistics()],
    ];

    return $build;
  }

  /**
   * Get system overview for dean dashboard.
   */
  protected function getDeanSystemOverview() {
    // Get comprehensive system statistics - exclude template webforms
    $all_webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $total_webforms = 0;
    foreach ($all_webforms as $webform_id => $webform) {
      // Skip template webforms
      if (strpos($webform_id, 'template_') !== 0) {
        $total_webforms++;
      }
    }
    $total_topics = $this->getNodeCount('internship_topic');
    $active_faculty = $this->getActiveUserCount('faculty');
    
    return '
    <div class="dean-overview-grid">
      <div class="overview-card webforms">
        <div class="overview-icon">📋</div>
        <div class="overview-content">
          <h3>' . $total_webforms . '</h3>
          <p>Total Internship Forms</p>
          <a href="/dean/webforms" class="overview-link">Manage →</a>
        </div>
      </div>
      <div class="overview-card topics">
        <div class="overview-icon">🎯</div>
        <div class="overview-content">
          <h3>' . $total_topics . '</h3>
          <p>Research Topics</p>
          <a href="/dean/topic-management" class="overview-link">Manage →</a>
        </div>
      </div>
      <div class="overview-card faculty">
        <div class="overview-icon">👩‍🏫</div>
        <div class="overview-content">
          <h3>' . $active_faculty . '</h3>
          <p>Active Faculty</p>
          <a href="/admin/people?role=faculty" class="overview-link">Manage →</a>
        </div>
      </div>
    </div>';
  }

  /**
   * Get pending dean/SA reviews.
   */
  protected function getDeanPendingReviews() {
    // Get all webforms and count pending reviews across all of them
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $pending_by_form = [];
    $total_pending = 0;
    $total_faculty_pending = 0;
    $total_dean_sa_pending = 0;
    $total_dean_pending = 0;
    
    foreach ($webforms as $webform_id => $webform) {
      // Skip template webforms
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      $form_faculty_pending = 0;
      $form_dean_sa_pending = 0;
      $form_dean_pending = 0;
      $pending_count = 0;
      
      if (!empty($submission_ids)) {
        $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
        foreach ($submissions as $submission) {
          $data = $submission->getData();
          
          // Check faculty review status from custom table - aggregate all faculty reviews
          // For dean view, we check if ANY faculty has reviewed (not just one specific faculty)
          $has_faculty_review = $this->multiPreferenceService->hasAnyReview($submission->id());
          $faculty_status = $has_faculty_review ? 'reviewed' : 'pending';
          
          // Check Dean/SA processing status from custom table
          $dean_sa_status = $this->getDeanDecision($submission->id());
          
          // Count as pending based on workflow stage
          $needs_faculty_review = !$has_faculty_review;
          $needs_dean_sa_review = ($dean_sa_status === 'pending' || $dean_sa_status === 'submitted' || $dean_sa_status === '');
          
          // Faculty accepted applications that haven't been reviewed by dean yet
          $is_faculty_accepted = in_array($faculty_status, ['accept', 'recommended']);
          $faculty_accepted_pending_dean = ($is_faculty_accepted && $needs_dean_sa_review);
          
          if ($needs_faculty_review) {
            $form_faculty_pending++;
            $pending_count++;
          } 
          elseif ($faculty_accepted_pending_dean) {
            // Faculty accepted, now needs dean review
            $form_dean_sa_pending++;
            $pending_count++;
          }
        }
      }
      
      // Only show webforms that have actual Dean/SA pending items (not just faculty pending)
      if ($form_dean_sa_pending > 0) {
        $pending_by_form[$webform_id] = [
          'title' => $webform->label(),
          'count' => $form_dean_sa_pending,  // Only count Dean/SA pending
          'faculty_pending' => 0,  // Don't show faculty pending in this section
          'dean_sa_pending' => $form_dean_sa_pending,
          'dean_pending' => $form_dean_pending,
        ];
        $total_dean_sa_pending += $form_dean_sa_pending;
        $total_dean_pending += $form_dean_pending;
      }
      
      // Track total faculty pending separately for overall stats
      $total_faculty_pending += $form_faculty_pending;
    }
    
    if (empty($pending_by_form)) {
      return '<div class="no-pending">
        <p>✅ No pending applications requiring Dean SA review.</p>
        <p>All applications are up to date.</p>
      </div>';
    }
    
    $output = '<div class="pending-reviews-list">';
    foreach ($pending_by_form as $webform_id => $info) {
      // Only show Dean/SA pending count (faculty-accepted applications)
      $breakdown_text = '(' . $info['dean_sa_pending'] . ' faculty-accepted)';
      
      $output .= '
      <div class="pending-review-item">
        <div class="pending-info">
          <h4>' . htmlspecialchars($info['title']) . '</h4>
          <p><strong>' . $info['count'] . '</strong> pending applications ' . $breakdown_text . '</p>
        </div>
        <div class="pending-actions">
          <a href="/dean/webform/' . $webform_id . '/applications" class="btn btn-primary">Review Applications</a>
        </div>
      </div>';
    }
    $output .= '</div>';
    
    $output .= '<div class="pending-summary">
      <p><strong>Total Pending Dean/SA Reviews:</strong> ' . $total_dean_sa_pending . ' applications across ' . count($pending_by_form) . ' webforms</p>
      <div class="pending-breakdown">
        <span class="dean-sa-pending">Dean/SA: ' . $total_dean_sa_pending . '</span>
      </div>
    </div>';
    
    return $output;
  }

  /**
   * Get comprehensive dean statistics.
   */
  protected function getDeanStatistics() {
    // Get all submission statistics with dean oversight perspective
    $total_submissions = 0;
    $faculty_reviewed = 0;  // Total reviewed by faculty (recommended + rejected)
    $faculty_pending = 0;   // Pending faculty review
    $dean_sa_reviewed = 0;    // Total reviewed by dean/SA
    $dean_sa_pending = 0;     // Pending dean/SA review
    $dean_pending = 0;      // Specifically pending dean review
    $faculty_accepted_total = 0; // Total applications accepted by faculty (eligible for Dean/SA review)
    
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    foreach ($webforms as $webform_id => $webform) {
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      if (!empty($submission_ids)) {
        $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
        foreach ($submissions as $submission) {
          $data = $submission->getData();
          
          // Check if any faculty has reviewed from custom table
          $has_faculty_review = $this->multiPreferenceService->hasAnyReview($submission->id());
          $faculty_status = $has_faculty_review ? 'reviewed' : 'pending';
          
          // Get dean decision from custom table
          $dean_sa_status = $this->getDeanDecision($submission->id());
          $dean_status = \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($submission->id());
          
          $total_submissions++;
          
          // Count faculty reviews
          if ($faculty_status === 'pending') {
            $faculty_pending++;
          } else {
            $faculty_reviewed++; // Count both recommended and not_recommended as reviewed
          }
          
          // Only count Dean/SA reviews for faculty-accepted applications
          // Faculty must accept/recommend before Dean/SA can review
          $is_faculty_accepted = in_array($faculty_status, ['accept', 'recommended']);
          
          if ($is_faculty_accepted) {
            $faculty_accepted_total++;
            
            // Count dean/SA reviews - from custom table (avt_internship_faculty_reviews)
            if ($dean_sa_status !== 'pending' && $dean_sa_status !== 'submitted') {
              $dean_sa_reviewed++;
            } else {
              $dean_sa_pending++;
            }
            
            // Count dean-specific pending
            if ($dean_sa_status === 'approved' && $dean_status === 'pending') {
              $dean_pending++;
            }
          }
        }
      }
    }
    
    // Calculate total pending
    $total_pending = $faculty_pending + $dean_sa_pending;
    
    // Calculate rates
    $faculty_review_rate = $total_submissions > 0 ? round(($faculty_reviewed / $total_submissions) * 100, 1) : 0;
    // Dean/SA review rate is based only on faculty-accepted applications
    $dean_sa_review_rate = $faculty_accepted_total > 0 ? round(($dean_sa_reviewed / $faculty_accepted_total) * 100, 1) : 0;
    
    return '
    <div class="dean-stats-grid">
      <div class="stat-card total">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
          <div class="stat-number">' . $total_submissions . '</div>
          <div class="stat-label">Total Applications</div>
        </div>
      </div>
      <div class="stat-card faculty-rate">
        <div class="stat-icon">👨‍🏫</div>
        <div class="stat-content">
          <div class="stat-number">' . $faculty_review_rate . '%</div>
          <div class="stat-label">Faculty Review Rate</div>
          <small>' . $faculty_reviewed . ' / ' . $total_submissions . ' reviewed</small>
        </div>
      </div>
      <div class="stat-card dean-sa-rate">
        <div class="stat-icon">👨‍💼</div>
        <div class="stat-content">
          <div class="stat-number">' . $dean_sa_review_rate . '%</div>
          <div class="stat-label">Dean/SA Review Rate</div>
          <small>' . $dean_sa_reviewed . ' / ' . $faculty_accepted_total . ' reviewed</small>
        </div>
      </div>
      <div class="stat-card pending">
        <div class="stat-icon">⏳</div>
        <div class="stat-content">
          <div class="stat-number">' . $total_pending . '</div>
          <div class="stat-label">Total Pending</div>
          <small>Faculty: ' . $faculty_pending . ' | Dean/SA: ' . ($dean_sa_pending + $dean_pending) . '</small>
        </div>
      </div>
      <div class="stat-card completion">
        <div class="stat-icon">📈</div>
        <div class="stat-content">
          <div class="stat-number">' . min($faculty_review_rate, $dean_sa_review_rate) . '%</div>
          <div class="stat-label">Overall Completion</div>
        </div>
      </div>
    </div>';
  }

  /**
   * Dean webforms page showing ALL webforms with administrative access.
   */
  public function deanWebforms() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
            <h1>📋 Internship Applications</h1>
            <p>Administrative access to all internship application forms</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
        
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/internship-dashboard" class="btn-back">← Back to Dashboard</a>
      </div>',
    ];
    
    $build['webforms_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-webforms-list']],
      'title' => ['#markup' => '<h2>🗂️ Application Forms</h2>'],
      'content' => ['#markup' => $this->getDeanAccessibleWebforms()],
    ];

    return $build;
  }

  /**
   * Get all webforms for dean administrative access.
   */
  protected function getDeanAccessibleWebforms() {
    $output = '<div class="dean-webforms-grid">';
    
    // Load all webforms - dean has access to everything
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $form_count = 0;
    
    foreach ($webforms as $webform_id => $webform) {
      // Skip template webforms unless they're relevant
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      $webform_title = $webform->label();
      $submission_count = $this->getWebformSubmissionCount($webform_id);
      
      // Get pending count for this form
      $pending_count = 0;
      $faculty_pending_count = 0;
      $dean_reviewed_count = 0;
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      if (!empty($submission_ids)) {
        $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
        foreach ($submissions as $submission) {
          $data = $submission->getData();
          
          // Get faculty review progress
          $review_progress = $this->multiPreferenceService->getFacultyReviewProgress($submission->id());
          
          // Check dean/SA review status from custom table
          $dean_sa_status = $this->getDeanDecision($submission->id());
          
          // Count faculty pending (not all reviews complete)
          if (!$review_progress['complete']) {
            $faculty_pending_count++;
          }
          
          // Count dean/SA pending (faculty done, dean not done)
          if ($review_progress['complete'] && in_array($dean_sa_status, ['pending', 'submitted', ''])) {
            $pending_count++;
          }
          
          // Count dean reviewed
          if (!in_array($dean_sa_status, ['pending', 'submitted', ''])) {
            $dean_reviewed_count++;
          }
        }
      }
      
      // Get icon based on webform title or ID
      $icon = $this->getWebformIcon($webform_title, $webform_id);
      
      $pending_badge = '';
      if ($pending_count > 0) {
        $pending_badge = '<div class="pending-badge">' . $pending_count . ' pending</div>';
      }
      
      // Determine status message
      $status_message = '';
      if ($pending_count > 0) {
        $status_message = '<p class="pending-text"><strong>' . $pending_count . '</strong> need Dean/SA review</p>';
      } elseif ($faculty_pending_count > 0) {
        $status_message = '<p class="faculty-pending-text" style="color: #856404;"><strong>' . $faculty_pending_count . '</strong> waiting for faculty review</p>';
      } elseif ($submission_count > 0 && $dean_reviewed_count === $submission_count) {
        $status_message = '<p class="up-to-date">✅ All reviewed</p>';
      } else {
        $status_message = '<p class="up-to-date">✅ All up to date</p>';
      }
      
      // Check if this is a summer internship webform (check for internship_type field)
      $is_summer_internship = FALSE;
      if (!empty($submission_ids)) {
        $sample_submission = reset($submissions);
        $sample_data = $sample_submission->getData();
        $is_summer_internship = (isset($sample_data['internship_type']) && $sample_data['internship_type'] === 'summer_internship');
      }
      
      // Build action buttons
      $action_buttons = '<a href="/dean/webform/' . $webform_id . '/applications" class="btn btn-primary">📋 Review Applications</a>';
      $action_buttons .= '
          <a href="/admin/webform/manage/' . $webform_id . '" class="btn btn-outline-secondary">⚙️ Configure</a>';
      
      $output .= '
      <div class="dean-webform-card">
        <div class="webform-header">
          <h3>' . $icon . ' ' . htmlspecialchars($webform_title) . '</h3>
          ' . $pending_badge . '
        </div>
        <div class="webform-stats">
          <p><strong>' . $submission_count . '</strong> total submissions</p>
          ' . $status_message . '
        </div>
        <div class="webform-actions">
          ' . $action_buttons . '
        </div>
      </div>';
      
      $form_count++;
    }
    
    if ($form_count === 0) {
      $output = '<div class="no-webforms">
        <p>No application forms found in the system.</p>
        <a href="/admin/webform/add" class="btn btn-primary">Create First Webform</a>
      </div>';
    } else {
      $output .= '</div>';
    }
    
    return $output;
  }

  /**
   * Topic Management Hub - Simple table view of all periods.
   */
  public function topicManagementHub() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>🎯 Topic Management Dashboard</h1>
          <p>Manage submission periods and review faculty topic submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/internship-dashboard" class="btn-back">← Back to Dashboard</a>
      </div>',
    ];
    
    // Periods table
    $build['periods_table'] = [
      '#markup' => $this->renderPeriodsTable(),
    ];

    return $build;
  }
  
  /**
   * Render periods in a simple table format.
   */
  protected function renderPeriodsTable() {
    $database = \Drupal::database();
    
    // Get all periods - ordered by most recently created first
    $query = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->orderBy('period_id', 'DESC');
    
    $periods = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    $html = '<div class="card">
      <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="far fa-calendar-alt"></i> Submission Periods</h4>
        <a href="/dean/periods/create" class="btn btn-light btn-sm"><i class="fas fa-plus"></i> Add New Period</a>
      </div>
      <div class="card-body p-0">';
    
    if (empty($periods)) {
      $html .= '<div class="text-center p-5">
        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
        <p class="text-muted">No submission periods found</p>
        <a href="/dean/periods/create" class="btn btn-primary"><i class="fas fa-plus"></i> Create First Period</a>
      </div>';
    } else {
      $html .= '<div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead style="position: sticky; top: 0; z-index: 10; background-color: #3f9f9f;">
            <tr>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Period</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Internship Year</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Start Date</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">End Date</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Topics</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($periods as $period) {
        $html .= $this->renderPeriodRow($period);
      }
      
      $html .= '</tbody>
        </table>
      </div>';
    }
    
    $html .= '</div></div>';
    
    return $html;
  }
  
  /**
   * Render a single period row in the table.
   */
  protected function renderPeriodRow($period) {
    $database = \Drupal::database();
    
    // Determine if period is currently active based on dates
    $now = time();
    $start = strtotime($period['submission_start']);
    $end = strtotime($period['submission_end']);
    $is_active = ($now >= $start && $now <= $end);
    
    // Get topic count
    $topic_count = $database->select('avt_internship_topic_submissions', 't')
      ->condition('period_id', $period['period_id'])
      ->countQuery()
      ->execute()
      ->fetchField();
    
    // Get pending count
    $pending_count = $database->select('avt_internship_topic_submissions', 't')
      ->condition('period_id', $period['period_id'])
      ->condition('status', 'pending')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    $topic_badge = $topic_count > 0 ? 
      '<span class="badge bg-info">' . $topic_count . ' total</span>' : 
      '<span class="badge bg-light text-muted">0 topics</span>';
    
    if ($pending_count > 0) {
      $topic_badge .= ' <span class="badge bg-warning text-dark">' . $pending_count . ' pending</span>';
    }
    
    // Add visual indicator for active period
    $row_class = $is_active ? 'table-success' : '';
    
    return '<tr class="' . $row_class . '">
      <td><strong>' . htmlspecialchars($period['internship_title']) . '</strong>' . ($is_active ? ' <span class="badge bg-success ms-1"><i class="fas fa-check-circle"></i> Active</span>' : '') . '</td>
      <td>' . htmlspecialchars($period['academic_year']) . '</td>
      <td>' . date('M j, Y', strtotime($period['submission_start'])) . '</td>
      <td>' . date('M j, Y', strtotime($period['submission_end'])) . '</td>
      <td>' . $topic_badge . '</td>
      <td>
        <div class="btn-group btn-group-sm" role="group">
          <a href="/dean/periods/' . $period['period_id'] . '/topics" class="btn btn-primary" title="Manage Topics"><i class="fas fa-tasks"></i> Manage</a>
          <a href="/dean/periods/' . $period['period_id'] . '/edit" class="btn btn-secondary" title="Edit Period"><i class="fas fa-edit"></i> Edit</a>
          ' . ($topic_count == 0 ? '<a href="/dean/periods/' . $period['period_id'] . '/delete" class="btn btn-danger" title="Delete Period" onclick="return confirm(\'Are you sure you want to delete this period?\');"><i class="fas fa-trash"></i> Delete</a>' : '') . '
        </div>
      </td>
    </tr>';
  }

  /**
   * Get topic statistics.
   */
  protected function getTopicStatistics() {
    $database = \Drupal::database();
    $config = \Drupal::config('avt_internship.topic_settings');
    $current_year = $config->get('current_academic_year');

    // Get statistics from custom table
    $query = $database->select('avt_internship_topic_submissions', 't');
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression('SUM(CASE WHEN status = :pending THEN 1 ELSE 0 END)', 'pending', [':pending' => 'pending']);
    $query->addExpression('SUM(CASE WHEN status = :approved THEN 1 ELSE 0 END)', 'approved', [':approved' => 'approved']);
    $query->addExpression('SUM(CASE WHEN status = :rejected THEN 1 ELSE 0 END)', 'rejected', [':rejected' => 'rejected']);
    
    if ($current_year) {
      $query->condition('academic_year', $current_year);
    }

    $stats = $query->execute()->fetchAssoc();
    
    // Count published topics (nodes)
    $node_query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('status', 1)
      ->accessCheck(FALSE);
    
    if ($current_year) {
      $node_query->condition('field_academic_year', $current_year);
    }
    
    $published_topics = count($node_query->execute());
    
    return '
    <div class="dean-stats-grid">
      <div class="stat-card total">
        <div class="stat-icon">📚</div>
        <div class="stat-content">
          <div class="stat-number">' . $published_topics . '</div>
          <div class="stat-label">Published Topics</div>
        </div>
      </div>
      <div class="stat-card pending">
        <div class="stat-icon">⏳</div>
        <div class="stat-content">
          <div class="stat-number">' . ($stats['pending'] ?? 0) . '</div>
          <div class="stat-label">Pending Review</div>
        </div>
      </div>
      <div class="stat-card approved">
        <div class="stat-icon">✅</div>
        <div class="stat-content">
          <div class="stat-number">' . ($stats['approved'] ?? 0) . '</div>
          <div class="stat-label">Approved Submissions</div>
        </div>
      </div>
      <div class="stat-card rejected">
        <div class="stat-icon">❌</div>
        <div class="stat-content">
          <div class="stat-number">' . ($stats['rejected'] ?? 0) . '</div>
          <div class="stat-label">Rejected Submissions</div>
        </div>
      </div>
    </div>';
  }

  /**
   * Render all submission periods with accordion and statistics.
   */
  protected function renderSubmissionPeriods() {
    $database = \Drupal::database();
    
    // Get all periods
    $query = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->orderBy('submission_start', 'DESC');
    
    $periods = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    if (empty($periods)) {
      return '<div class="alert alert-info text-center p-5">
        <div class="mb-3"><i class="fas fa-inbox fa-4x text-muted"></i></div>
        <h4 class="alert-heading">No Submission Periods Yet</h4>
        <p class="mb-4">Create your first submission period to start accepting faculty topic submissions</p>
        <a href="/dean/periods/create" class="btn btn-primary btn-lg"><i class="fas fa-plus-circle"></i> Create First Period</a>
      </div>';
    }
    
    $html = '<div class="mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0"><i class="far fa-clock"></i> Submission Periods</h2>
        <a href="/dean/topic-management" class="btn btn-primary"><i class="fas fa-calendar-alt"></i> Manage All Periods</a>
      </div>
      <div class="accordion" id="periodsAccordion">';
    
    // Render each period
    foreach ($periods as $index => $period) {
      $html .= $this->renderPeriodCard($period, $index === 0, $index);
    }
    
    $html .= '</div></div>';
    
    return $html;
  }
  
  /**
   * Render a single period card with statistics.
   */
  protected function renderPeriodCard($period, $is_first = false, $index = 0) {
    $database = \Drupal::database();
    $collapse_id = 'collapse' . $period['period_id'];
    $heading_id = 'heading' . $period['period_id'];
    $is_open = ($period['status'] === 'open');
    $is_draft = ($period['status'] === 'draft');
    
    // Status badge
    if ($is_open) {
      $badge_class = 'success';
      $badge_icon = '<i class="fas fa-check-circle"></i>';
      $badge_text = 'OPEN';
    } elseif ($is_draft) {
      $badge_class = 'secondary';
      $badge_icon = '<i class="fas fa-edit"></i>';
      $badge_text = 'DRAFT';
    } else {
      $badge_class = 'danger';
      $badge_icon = '<i class="fas fa-lock"></i>';
      $badge_text = 'CLOSED';
    }
    
    // Days remaining
    $days_badge = '';
    if ($is_open) {
      $end_timestamp = strtotime($period['submission_end']);
      $current_timestamp = time();
      $diff = $end_timestamp - $current_timestamp;
      $days = floor($diff / (60 * 60 * 24));
      if ($days > 0) {
        $days_badge = '<span class="badge badge-success ms-2"><i class="far fa-clock"></i> ' . $days . ' day' . ($days != 1 ? 's' : '') . ' remaining</span>';
      } else {
        $days_badge = '<span class="badge badge-warning ms-2"><i class="fas fa-exclamation-triangle"></i> Ends today!</span>';
      }
    }
    
    // Get statistics
    $query = $database->select('avt_internship_topic_submissions', 't');
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression('SUM(CASE WHEN status = :pending THEN 1 ELSE 0 END)', 'pending', [':pending' => 'pending']);
    $query->addExpression('SUM(CASE WHEN status = :approved THEN 1 ELSE 0 END)', 'approved', [':approved' => 'approved']);
    $query->addExpression('SUM(CASE WHEN status = :rejected THEN 1 ELSE 0 END)', 'rejected', [':rejected' => 'rejected']);
    $query->condition('period_id', $period['period_id']);
    
    $stats = $query->execute()->fetchAssoc();
    
    // Count published topics
    $node_query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('status', 1)
      ->condition('field_academic_year', $period['academic_year'])
      ->accessCheck(FALSE);
    $published_count = count($node_query->execute());
    
    return '<div class="card mb-3 ' . ($is_open ? 'border-success' : '') . '">
      <div class="card-header" id="' . $heading_id . '">
        <h5 class="mb-0">
          <button class="btn btn-link w-100 text-start d-flex justify-content-between align-items-center text-decoration-none ' . ($is_first ? '' : 'collapsed') . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $collapse_id . '" aria-expanded="' . ($is_first ? 'true' : 'false') . '" aria-controls="' . $collapse_id . '">
            <div class="d-flex align-items-center flex-wrap">
              <strong class="me-2">' . htmlspecialchars($period['internship_title']) . ' - ' . htmlspecialchars($period['academic_year']) . '</strong>
              <span class="badge bg-' . $badge_class . ' me-2">' . $badge_icon . ' ' . $badge_text . '</span>
              ' . $days_badge . '
              <small class="text-muted ms-3"><i class="far fa-calendar"></i> ' . date('M j, Y', strtotime($period['submission_start'])) . ' → ' . date('M j, Y', strtotime($period['submission_end'])) . '</small>
            </div>
            <i class="fas fa-chevron-down"></i>
          </button>
        </h5>
      </div>
      
      <div id="' . $collapse_id . '" class="collapse ' . ($is_first ? 'show' : '') . '" aria-labelledby="' . $heading_id . '" data-bs-parent="#periodsAccordion">
        <div class="card-body">
          <div class="row g-3 mb-3">
            <div class="col-md-3">
              <div class="card bg-primary text-white h-100">
                <div class="card-body text-center">
                  <i class="fas fa-book fa-2x mb-2"></i>
                  <h3 class="mb-0">' . $published_count . '</h3>
                  <small>Published Topics</small>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card bg-warning text-white h-100">
                <div class="card-body text-center">
                  <i class="fas fa-hourglass-half fa-2x mb-2"></i>
                  <h3 class="mb-0">' . ($stats['pending'] ?? 0) . '</h3>
                  <small>Pending Review</small>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                  <i class="fas fa-check-circle fa-2x mb-2"></i>
                  <h3 class="mb-0">' . ($stats['approved'] ?? 0) . '</h3>
                  <small>Approved</small>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card bg-danger text-white h-100">
                <div class="card-body text-center">
                  <i class="fas fa-times-circle fa-2x mb-2"></i>
                  <h3 class="mb-0">' . ($stats['rejected'] ?? 0) . '</h3>
                  <small>Rejected</small>
                </div>
              </div>
            </div>
          </div>
          <div class="d-flex gap-2">
            <a href="/dean/periods/' . $period['period_id'] . '/topics" class="btn btn-primary flex-fill"><i class="fas fa-eye"></i> View Submissions</a>
            <a href="/dean/periods/' . $period['period_id'] . '/edit" class="btn btn-secondary"><i class="fas fa-edit"></i> Edit</a>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get submission period status.
   */
  protected function getSubmissionPeriodStatus() {
    $config = \Drupal::config('avt_internship.topic_settings');
    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');
    $submission_status = $config->get('submission_status') ?? 'closed';
    $current_year = $config->get('current_academic_year') ?? 'Not Set';
    $internship_title = $config->get('internship_title') ?? 'Not Set';
    
    $status_class = 'closed';
    $status_icon = '🔒';
    $status_text = 'Closed';
    $status_message = 'Topic submissions are currently closed.';
    $alert_class = 'alert-danger';
    $border_color = '#dc3545';
    
    if ($submission_status === 'open' && !empty($period_start) && !empty($period_end)) {
      $now = time();
      $start = strtotime($period_start);
      $end = strtotime($period_end);
      
      if ($now >= $start && $now <= $end) {
        $status_class = 'open';
        $status_icon = '🟢';
        $status_text = 'Open';
        $days_left = ceil(($end - $now) / 86400);
        $status_message = 'Faculty can submit topics. Period ends in ' . $days_left . ' days.';
        $alert_class = 'alert-success';
        $border_color = '#28a745';
      } elseif ($now < $start) {
        $status_class = 'scheduled';
        $status_icon = '🔵';
        $status_text = 'Scheduled';
        $days_until = ceil(($start - $now) / 86400);
        $status_message = 'Period will open in ' . $days_until . ' days.';
        $alert_class = 'alert-info';
        $border_color = '#17a2b8';
      } else {
        $status_class = 'expired';
        $status_icon = '⚠️';
        $status_text = 'Expired';
        $status_message = 'Submission period has ended. Please configure new period.';
        $alert_class = 'alert-warning';
        $border_color = '#ffc107';
      }
    }
    
    $formatted_start = !empty($period_start) ? date('M j, Y g:i A', strtotime($period_start)) : 'Not configured';
    $formatted_end = !empty($period_end) ? date('M j, Y g:i A', strtotime($period_end)) : 'Not configured';
    
    return '
    <div class="alert ' . $alert_class . ' shadow-sm mb-4" role="alert" style="border-left: 5px solid ' . $border_color . '; border-radius: 8px;">
      <div class="d-flex align-items-center mb-3">
        <div class="flex-shrink-0 me-3" style="font-size: 48px;">' . $status_icon . '</div>
        <div class="flex-grow-1">
          <h4 class="alert-heading mb-1">Status: ' . $status_text . '</h4>
          <p class="mb-0">' . $status_message . '</p>
        </div>
      </div>
      <hr>
      <div class="row g-3">
        <div class="col-md-4">
          <strong class="d-block text-muted mb-1">Internship Title:</strong>
          <span>' . htmlspecialchars($internship_title) . '</span>
        </div>
        <div class="col-md-4">
          <strong class="d-block text-muted mb-1">Internship Year:</strong>
          <span>' . htmlspecialchars($current_year) . '</span>
        </div>
        <div class="col-md-4 text-md-end">
          <a href="/dean/topic-settings" class="btn btn-primary">⚙️ Configure Period</a>
        </div>
      </div>
      <div class="row g-3 mt-2">
        <div class="col-md-6">
          <strong class="d-block text-muted mb-1">Period Start:</strong>
          <span>' . $formatted_start . '</span>
        </div>
        <div class="col-md-6">
          <strong class="d-block text-muted mb-1">Period End:</strong>
          <span>' . $formatted_end . '</span>
        </div>
      </div>
    </div>';
  }

  /**
   * Get recent submissions preview.
   */
  protected function getRecentSubmissionsPreview() {
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    
    $query = $webform_storage->getQuery()
      ->condition('webform_id', 'faculty_topic_submission')
      ->condition('entity_type', 'webform_submission')
      ->accessCheck(FALSE)
      ->sort('created', 'DESC')
      ->range(0, 5);
    
    $submission_ids = $query->execute();
    
    if (empty($submission_ids)) {
      return '<div class="no-submissions">
        <p>📭 No faculty submissions yet.</p>
        <p>Faculty submissions will appear here when they submit topics during an open period.</p>
      </div>';
    }
    
    $submissions = $webform_storage->loadMultiple($submission_ids);
    
    $output = '<div class="submissions-preview-table"><table class="table table-striped">
      <thead>
        <tr>
          <th>Topic Title</th>
          <th>Faculty</th>
          <th>Submitted</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>';
    
    foreach ($submissions as $submission) {
      $data = $submission->getData();
      $status = $data['approval_status'] ?? 'pending_review';
      
      // Get faculty name
      $faculty_uid = $data['faculty_supervisor'] ?? NULL;
      $faculty_name = 'Unknown';
      if ($faculty_uid) {
        $faculty = \Drupal::entityTypeManager()->getStorage('user')->load($faculty_uid);
        if ($faculty) {
          $faculty_name = $faculty->getDisplayName();
        }
      }
      
      $status_badges = [
        'pending_review' => '<span class="status-badge pending">⏳ Pending</span>',
        'approved' => '<span class="status-badge approved">✅ Approved</span>',
        'rejected' => '<span class="status-badge rejected">❌ Rejected</span>',
      ];
      
      $action_button = '';
      if ($status === 'pending_review') {
        $action_button = '<a href="/dean/topic-approve/' . $submission->id() . '" class="btn btn-sm btn-success">✓ Approve</a> 
                         <a href="/dean/topic-reject/' . $submission->id() . '" class="btn btn-sm btn-danger">✗ Reject</a>';
      } else {
        $action_button = '<a href="/webform/faculty_topic_submission/submissions/' . $submission->id() . '" class="btn btn-sm btn-info">👁️ View</a>';
      }
      
      $output .= '<tr>
        <td><strong>' . htmlspecialchars($data['title'] ?? 'Untitled') . '</strong></td>
        <td>' . htmlspecialchars($faculty_name) . '</td>
        <td>' . date('M j, Y', $submission->getCreatedTime()) . '</td>
        <td>' . ($status_badges[$status] ?? $status) . '</td>
        <td>' . $action_button . '</td>
      </tr>';
    }
    
    $output .= '</tbody></table></div>';
    $output .= '<div class="view-all-link">
      <a href="/dean/topic-review" class="btn btn-primary">View All Submissions →</a>
    </div>';
    
    return $output;
  }
  /**
   * Dean webform applications - administrative view of all applications.
   */
  public function deanWebformApplications($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Get filter parameter from query string
    $faculty_filter = \Drupal::request()->query->get('faculty_status', 'all');
    $dean_filter = \Drupal::request()->query->get('dean_status', 'all');
    $department_filter = \Drupal::request()->query->get('department', 'all');
    
    // Determine title based on active filters
    $title = '📋 Dean/SA Review: ' . $webform->label();
    $subtitle = 'Dean administrative oversight of all applications';
    
    if ($faculty_filter !== 'all' || $dean_filter !== 'all' || $department_filter !== 'all') {
      $filter_parts = [];
      if ($faculty_filter !== 'all') {
        $filter_parts[] = 'Faculty: ' . ucwords(str_replace('_', ' ', $faculty_filter));
      }
      if ($dean_filter !== 'all') {
        $filter_parts[] = 'Dean: ' . ucwords(str_replace('_', ' ', $dean_filter));
      }
      if ($department_filter !== 'all') {
        // Get department name
        $dept_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($department_filter);
        if ($dept_term) {
          $filter_parts[] = 'Department: ' . $dept_term->getName();
        }
      }
      $subtitle = '🔍 Filtered by: ' . implode(' | ', $filter_parts);
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['drupalSettings']['avt_internship']['filterEnabled'] = TRUE;
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
            <h1>' . $title . '</h1>
            <p>' . $subtitle . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
        
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/webforms" class="btn btn-secondary">← Back to Internship Applications</a>
      </div>',
    ];
    
    // Enhanced statistics for dean
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-statistics']],
      'title' => ['#markup' => '<h2>📊 Administrative Analytics</h2>'],
      'content' => ['#markup' => $this->getDeanApplicationStatistics($webform_id, $faculty_filter, $dean_filter, $department_filter)],
    ];
    
    $build['applications_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-applications-table']],
      'title' => ['#markup' => '<h2>📝 All Applications</h2>'],
      'content' => ['#markup' => $this->getDeanApplicationsTable($webform_id, $faculty_filter, $dean_filter, $department_filter)],
    ];
    
    $build['admin_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-admin-actions']],
      'title' => ['#markup' => '<h2>⚙️ Administrative Actions</h2>'],
      'content' => ['#markup' => $this->getDeanAdminActions($webform_id)],
    ];

    return $build;
  }

  /**
   * Get enhanced application statistics for dean view.
   */
  protected function getDeanApplicationStatistics($webform_id, $faculty_filter = 'all', $dean_filter = 'all', $department_filter = 'all') {
    $current_faculty_filter = \Drupal::request()->query->get('faculty_status', 'all');
    $current_dean_filter = \Drupal::request()->query->get('dean_status', 'all');
    $current_department_filter = \Drupal::request()->query->get('department', 'all');
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<div class="no-statistics">
          <p>📊 No applications submitted yet for Dean/SA review.</p>
        </div>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      // Enhanced statistics for dean administrative perspective
      $stats = [
        'total' => count($submissions),
        'faculty_pending' => 0,
        'faculty_reviewed' => 0,
        'faculty_accepted_total' => 0,
        'dean_sa_pending' => 0,
        'dean_sa_reviewed' => 0,
        'dean_processing' => 0,
        'this_week' => 0,
        'this_month' => 0,
      ];
      
      $one_week_ago = time() - (7 * 24 * 60 * 60);
      $one_month_ago = time() - (30 * 24 * 60 * 60);
      
      foreach ($submissions as $submission) {
        $data = $submission->getData();
        
        // Get faculty review status from custom table
        $faculty_status = $this->getFacultyReviewStatusFromTable($submission->id());
        
        // Get dean decision from custom table
        $dean_sa_status = $this->getDeanDecision($submission->id());
        $created = $submission->getCreatedTime();
        
        // Count faculty reviews
        if ($faculty_status === 'pending') {
          $stats['faculty_pending']++;
        } else {
          $stats['faculty_reviewed']++;
        }
        
        // Only count Dean/SA reviews for faculty-accepted applications
        $is_faculty_accepted = in_array($faculty_status, ['accept', 'recommended']);
        
        if ($is_faculty_accepted) {
          $stats['faculty_accepted_total']++;
          
          // Count dean/SA reviews - from custom table (avt_internship_faculty_reviews)
          if ($dean_sa_status !== 'pending' && $dean_sa_status !== 'submitted') {
            $stats['dean_sa_reviewed']++;
          } else {
            $stats['dean_sa_pending']++;
          }
        }
        
        // Count by time
        if ($created >= $one_week_ago) {
          $stats['this_week']++;
        }
        if ($created >= $one_month_ago) {
          $stats['this_month']++;
        }
      }
      
      $total_pending = $stats['faculty_pending'] + $stats['dean_sa_pending'];
      $faculty_rate = $stats['total'] > 0 ? round(($stats['faculty_reviewed'] / $stats['total']) * 100, 1) : 0;
      // Dean/SA review rate is based only on faculty-accepted applications
      $dean_sa_rate = $stats['faculty_accepted_total'] > 0 ? round(($stats['dean_sa_reviewed'] / $stats['faculty_accepted_total']) * 100, 1) : 0;
      
      // Generate filter URLs using Drupal URL API
      $all_url = Url::fromRoute('avt_internship.dean_webform_applications', 
        ['webform_id' => $webform_id], 
        ['query' => ['faculty_status' => 'all', 'dean_status' => 'all']]
      )->toString();
      
      $faculty_pending_url = Url::fromRoute('avt_internship.dean_webform_applications', 
        ['webform_id' => $webform_id], 
        ['query' => ['faculty_status' => 'pending', 'dean_status' => $current_dean_filter]]
      )->toString();
      
      $faculty_reviewed_url = Url::fromRoute('avt_internship.dean_webform_applications', 
        ['webform_id' => $webform_id], 
        ['query' => ['faculty_status' => 'reviewed', 'dean_status' => $current_dean_filter]]
      )->toString();
      
      $dean_pending_url = Url::fromRoute('avt_internship.dean_webform_applications', 
        ['webform_id' => $webform_id], 
        ['query' => ['faculty_status' => $current_faculty_filter, 'dean_status' => 'pending']]
      )->toString();
      
      // Determine active class
      $all_active = ($current_faculty_filter === 'all' && $current_dean_filter === 'all') ? ' active' : '';
      $faculty_pending_active = ($current_faculty_filter === 'pending') ? ' active' : '';
      $faculty_reviewed_active = ($current_faculty_filter === 'reviewed') ? ' active' : '';
      $dean_pending_active = ($current_dean_filter === 'pending') ? ' active' : '';
      
      return '
      <div class="dean-stats-grid">
        <a href="' . $all_url . '" class="stat-card-link">
          <div class="stat-card total' . $all_active . '">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['total'] . '</div>
              <div class="stat-label">Total Applications</div>
            </div>
          </div>
        </a>
        <a href="' . $faculty_pending_url . '" class="stat-card-link">
          <div class="stat-card pending' . $faculty_pending_active . '">
            <div class="stat-icon">⏳</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['faculty_pending'] . '</div>
              <div class="stat-label">Faculty Pending</div>
            </div>
          </div>
        </a>
        <a href="' . $faculty_reviewed_url . '" class="stat-card-link">
          <div class="stat-card faculty-rate' . $faculty_reviewed_active . '">
            <div class="stat-icon">👨‍🏫</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['faculty_reviewed'] . '</div>
              <div class="stat-label">Faculty Reviewed</div>
            </div>
          </div>
        </a>
        <a href="' . $dean_pending_url . '" class="stat-card-link">
          <div class="stat-card dean-sa-rate' . $dean_pending_active . '">
            <div class="stat-icon">👨‍💼</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['dean_sa_pending'] . '</div>
              <div class="stat-label">Dean/SA Pending</div>
            </div>
          </div>
        </a>
        <div class="stat-card info">
          <div class="stat-icon">📅</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['this_week'] . '</div>
            <div class="stat-label">This Week</div>
          </div>
        </div>
      </div>';
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load administrative statistics.</div>';
    }
  }

  /**
   * Get dean applications table with administrative features.
   */
  protected function getDeanApplicationsTable($webform_id, $faculty_filter = 'all', $dean_filter = 'all', $department_filter = 'all') {
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      // Always load submissions (even if empty) to build filter form
      $submissions = [];
      if (!empty($submission_ids)) {
        $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      }
      
      // Store original unfiltered submissions for filter form
      $all_submissions = $submissions;
      
      // Check if this is a summer internship form
      $is_summer_internship = false;
      if (!empty($submissions)) {
        $first_submission = reset($submissions);
        $first_data = $first_submission->getData();
        $internship_type = $first_data['internship_type'] ?? '';
        $is_summer_internship = ($internship_type === 'summer_internship');
      }

      // Apply filters
      if ($faculty_filter !== 'all' || $dean_filter !== 'all' || $department_filter !== 'all') {
        $submissions = array_filter($submissions, function($submission) use ($faculty_filter, $dean_filter, $department_filter, $is_summer_internship) {
          $data = $submission->getData();
          
          // Check department filter - filter by faculty department
          if ($department_filter !== 'all') {
            $faculty_uids = [];
            
            // Get faculty UIDs from topic preferences (for summer internships)
            if ($is_summer_internship) {
              $preferences = [];
              if (!empty($data['first_preference'])) $preferences[] = $data['first_preference'];
              if (!empty($data['second_preference'])) $preferences[] = $data['second_preference'];
              if (!empty($data['third_preference'])) $preferences[] = $data['third_preference'];
              
              // Load topics and get faculty UIDs
              foreach ($preferences as $topic_id) {
                $topic = \Drupal\node\Entity\Node::load($topic_id);
                if ($topic) {
                  $faculty_uids[] = $topic->getOwnerId();
                }
              }
            } else {
              // For regular internships, get faculty from reviews table
              $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
                ->fields('r', ['faculty_uid'])
                ->condition('submission_id', $submission->id())
                ->execute()
                ->fetchAll();
              
              foreach ($reviews as $review) {
                $faculty_uids[] = $review->faculty_uid;
              }
            }
            
            // Check if any faculty belongs to the selected department
            $has_matching_department = FALSE;
            foreach (array_unique($faculty_uids) as $faculty_uid) {
              $faculty_user = \Drupal\user\Entity\User::load($faculty_uid);
              if ($faculty_user && $faculty_user->hasField('field_department') && !$faculty_user->get('field_department')->isEmpty()) {
                $user_dept_tid = $faculty_user->get('field_department')->target_id;
                if ($user_dept_tid == $department_filter) {
                  $has_matching_department = TRUE;
                  break;
                }
              }
            }
            
            if (!$has_matching_department) {
              return false;
            }
          }
          
          // Check faculty filter using custom table
          if ($faculty_filter !== 'all') {
            // Determine faculty status from custom table
            $has_any_review = $this->multiPreferenceService->hasAnyReview($submission->id());
            $has_accepted = $this->multiPreferenceService->hasAcceptedReview($submission->id());
            
            $faculty_status = $has_accepted ? 'accept' : ($has_any_review ? 'reviewed' : 'pending');
            
            if ($faculty_filter === 'reviewed') {
              // Show all except pending
              if (!$has_any_review) {
                return false;
              }
            } else {
              // Show specific status
              if ($faculty_status !== $faculty_filter) {
                return false;
              }
            }
          }
          
          // Check dean filter
          if ($dean_filter !== 'all') {
            // For summer internships, use preference-based status
            if ($is_summer_internship) {
              $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
              $dean_status = $multi_pref_service->getOverallDeanStatus($submission->id());
            } else {
              // For regular internships, use webform submission data
              // Get dean decision from custom table
              $dean_status = $this->getDeanDecision($submission->id());
            }
            
            if ($dean_filter === 'reviewed') {
              // Show all except pending/submitted
              if (in_array($dean_status, ['pending', 'submitted'])) {
                return false;
              }
            } else {
              // Show specific status
              if ($dean_status !== $dean_filter) {
                return false;
              }
            }
          }
          
          return true;
        });
      }
      
      // Build filter messages for display
      $active_filters = [];
      if ($faculty_filter !== 'all') {
        $active_filters[] = 'Faculty: ' . ucwords(str_replace('_', ' ', $faculty_filter));
      }
      if ($dean_filter !== 'all') {
        $active_filters[] = 'Dean: ' . ucwords(str_replace('_', ' ', $dean_filter));
      }
      if ($department_filter !== 'all') {
        $dept_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($department_filter);
        if ($dept_term) {
          $active_filters[] = 'Department: ' . $dept_term->getName();
        }
      }
      $has_active_filters = !empty($active_filters);
      
      // Check if this is a summer internship form
      $is_summer_internship = false;
      if (!empty($submissions)) {
        $first_submission = reset($submissions);
        $first_data = $first_submission->getData();
        $internship_type = $first_data['internship_type'] ?? '';
        $is_summer_internship = ($internship_type === 'summer_internship');
      }
      
      // Sort by faculty priority (ascending - 1 first, then 2, 3, etc.) - Only for summer internship
      if ($is_summer_internship) {
        uasort($submissions, function($a, $b) {
          $data_a = $a->getData();
          $data_b = $b->getData();
          
          $priority_a = isset($data_a['selection_priority']) && !empty($data_a['selection_priority']) ? (int)$data_a['selection_priority'] : PHP_INT_MAX;
          $priority_b = isset($data_b['selection_priority']) && !empty($data_b['selection_priority']) ? (int)$data_b['selection_priority'] : PHP_INT_MAX;
          
          // If priorities are different, sort by priority (lower number = higher priority)
          if ($priority_a !== $priority_b) {
            return $priority_a - $priority_b;
          }
          
          // If priorities are same (or both empty), sort by created date (newest first)
          return $b->getCreatedTime() - $a->getCreatedTime();
        });
      }
      
      // Define status options directly (no longer stored in webform after custom table migration)
      // Faculty review status options
      $webform_status_options = [
        'pending' => 'Pending Review',
        'accept' => 'Accepted',
        'reject' => 'Rejected',
      ];
      
      // Dean/SA status options (independent of webform configuration)
      $dean_sa_status_options = [
        'pending' => 'Pending Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'on_hold' => 'On Hold',
        'withdrawn' => 'Withdrawn',
      ];
      
      // Count actual submissions by status
      $faculty_statuses = [];
      $dean_sa_statuses = [];
      
      foreach ($submissions as $submission) {
        $data = $submission->getData();
        
        // Count faculty statuses using same logic as table display
        $review_progress = $this->multiPreferenceService->getFacultyReviewProgress($submission->id());
        $has_any_review = $this->multiPreferenceService->hasAnyReview($submission->id());
        $all_reviewed = $review_progress['complete'];
        
        if ($all_reviewed) {
          if ($review_progress['accepted'] === $review_progress['total']) {
            $faculty_status = 'accept';
          } elseif ($review_progress['rejected'] === $review_progress['total']) {
            $faculty_status = 'reject';
          } else {
            $faculty_status = 'reviewed';
          }
        } else {
          $faculty_status = $has_any_review ? 'reviewed' : 'pending';
        }
        
        if (!isset($faculty_statuses[$faculty_status])) {
          $faculty_statuses[$faculty_status] = 0;
        }
        $faculty_statuses[$faculty_status]++;
        
        // Count Dean/SA statuses - use preference-based for summer internships
        if ($is_summer_internship) {
          $dean_sa_status = $this->multiPreferenceService->getOverallDeanStatus($submission->id());
        } else {
          // Get dean decision from custom table
          $dean_sa_status = $this->getDeanDecision($submission->id());
        }
        
        if (!isset($dean_sa_statuses[$dean_sa_status])) {
          $dean_sa_statuses[$dean_sa_status] = 0;
        }
        $dean_sa_statuses[$dean_sa_status]++;
      }
      
      // Build dynamic filter options using webform configuration - Show ALL options
      $filter_options = '<option value="all">All Applications (' . count($submissions) . ')</option>';
      $filter_options .= '<option value="accepted" selected>✅ Accepted by Faculty (Default)</option>';
      
      // Add ALL options from webform configuration (show even if count is 0)
      if (!empty($webform_status_options)) {
        foreach ($webform_status_options as $option_value => $option_label) {
          $count = $faculty_statuses[$option_value] ?? 0;
          
          // Determine icon based on status value
          $status_icon = '🔵';
          $option_value_lower = strtolower($option_value);
          
          if ($option_value_lower === 'accept') {
            $status_icon = '✅';
          } elseif ($option_value_lower === 'reject') {
            $status_icon = '❌';
          } elseif (in_array($option_value_lower, ['pending', 'pending review'])) {
            $status_icon = '⏳';
          } elseif (strpos($option_value_lower, 'review') !== false) {
            $status_icon = '🔍';
          } elseif (strpos($option_value_lower, 'hold') !== false) {
            $status_icon = '⏸️';
          }
          
          // Show all options with count (even if 0)
          $filter_options .= '<option value="' . htmlspecialchars($option_value) . '">' . 
                            $status_icon . ' ' . htmlspecialchars($option_label) . ' (' . $count . ')</option>';
        }
      }
      
      // Add any statuses found in submissions but not in webform options
      foreach ($faculty_statuses as $status => $count) {
        if ($status !== 'pending' && $status !== '' && !isset($webform_status_options[$status])) {
          $status_label = ucwords(str_replace('_', ' ', $status));
          $filter_options .= '<option value="' . htmlspecialchars($status) . '">🔵 ' . htmlspecialchars($status_label) . ' (' . $count . ')</option>';
        }
      }
      
      // Build Dean/SA status filter options - Show ALL available options
      $dean_sa_filter_options = '<option value="all" selected>All Statuses (' . count($submissions) . ')</option>';
      
      // Add ALL options from webform configuration (show even if count is 0)
      if (!empty($dean_sa_status_options)) {
        foreach ($dean_sa_status_options as $option_value => $option_label) {
          $count = $dean_sa_statuses[$option_value] ?? 0;
          
          // Determine icon based on status value
          $status_icon = '🔵';
          $option_value_lower = strtolower($option_value);
          
          if (in_array($option_value_lower, ['approved', 'accepted'])) {
            $status_icon = '✅';
          } elseif (in_array($option_value_lower, ['rejected', 'denied'])) {
            $status_icon = '❌';
          } elseif (in_array($option_value_lower, ['pending', 'submitted'])) {
            $status_icon = '⏳';
          } elseif (in_array($option_value_lower, ['on_hold', 'hold'])) {
            $status_icon = '⏸️';
          } elseif (strpos($option_value_lower, 'review') !== false) {
            $status_icon = '🔍';
          } elseif (in_array($option_value_lower, ['joined', 'enrolled'])) {
            $status_icon = '🎓';
          } elseif (in_array($option_value_lower, ['completed', 'finished'])) {
            $status_icon = '✔️';
          } elseif (in_array($option_value_lower, ['discontinued', 'terminated', 'withdrawn'])) {
            $status_icon = '🚫';
          }
          
          // Show all options with count (even if 0)
          $dean_sa_filter_options .= '<option value="' . htmlspecialchars($option_value) . '">' . 
                            $status_icon . ' ' . htmlspecialchars($option_label) . ' (' . $count . ')</option>';
        }
      }
      
      // Add any Dean/SA statuses found in submissions but not in webform options
      foreach ($dean_sa_statuses as $status => $count) {
        if ($status !== 'pending' && $status !== '' && !isset($dean_sa_status_options[$status])) {
          $status_label = ucwords(str_replace('_', ' ', $status));
          $dean_sa_filter_options .= '<option value="' . htmlspecialchars($status) . '">🔵 ' . htmlspecialchars($status_label) . ' (' . $count . ')</option>';
        }
      }
      
      // Build filter form HTML (always show, even if no data) - use all_submissions for accurate counts
      $filter_form_html = $this->buildFilterForm($webform_id, $all_submissions, $faculty_filter, $dean_filter, $department_filter);
      
      // If no submissions at all (initial state)
      if (empty($submission_ids)) {
        return Markup::create($filter_form_html . '
        <div class="alert alert-info text-center" style="margin: 20px 0; padding: 40px;">
          <h4><i class="fas fa-inbox"></i> No Applications Yet</h4>
          <p class="mb-0">No applications have been submitted for this webform yet. Applications will appear here once students submit their forms.</p>
        </div>');
      }
      
      // If filtered results are empty (but submissions exist)
      if (empty($submissions) && $has_active_filters) {
        $filter_text = implode(' & ', $active_filters);
        return Markup::create($filter_form_html . '
        <div class="alert alert-warning text-center" style="margin: 20px 0; padding: 40px;">
          <h4><i class="fas fa-filter"></i> No Matching Applications</h4>
          <p style="font-size: 16px;">No applications found matching: <strong>' . htmlspecialchars($filter_text) . '</strong></p>
          <p class="mb-0">Try selecting different filters above or <a href="/dean/webform/' . $webform_id . '/applications?faculty_status=all&dean_status=all&department=all" class="alert-link">view all applications</a>.</p>
        </div>');
      }
      
      $output = $filter_form_html . '
      <div class="card shadow-sm applications-table-wrapper border-0">
        <div class="card-body p-0">
        <div class="table-responsive">
        <table class="applications-table table table-striped table-hover mb-0">
          <thead class="table-light" style="position: sticky; top: 0; z-index: 10; background-color: #f8f9fa;">
            <tr>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">ID</th>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Applicant Name</th>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Email</th>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Submitted</th>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Faculty Review</th>';
      
      // Add Faculty Progress column for summer internship (multi-preference)
      if ($is_summer_internship) {
        $output .= '<th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600; text-align: center;">Progress</th>';
      }
      
      // Check if this webform has reference approval enabled
      $has_reference_approval = $this->referenceApprovalService->webformHasReferenceApproval($webform_id);
      if ($has_reference_approval) {
        $output .= '<th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">References</th>';
      }
      
      $output .= '<th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Dean/SA Review</th>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Last Updated</th>
              <th class="fw-semibold" style="background-color: #31849b; color: #fff; padding: 12px 8px; font-weight: 600;">Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $updated = date('M d, Y H:i', $submission->getChangedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Get applicant info using centralized helpers
        $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, 'Unknown Applicant');
        $applicant_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: 'Not provided';
        
        // Get faculty review progress (for multi-preference tracking)
        $review_progress = $this->multiPreferenceService->getFacultyReviewProgress($submission->id());
        
        // Determine faculty review status based on completion
        $has_any_review = $this->multiPreferenceService->hasAnyReview($submission->id());
        $all_reviewed = $review_progress['complete']; // All required reviews complete
        
        // Faculty status logic:
        // - 'reviewed': All required reviews complete (accept/reject/mixed)
        // - 'pending': Not all reviews complete yet
        if ($all_reviewed) {
          // All reviews complete - determine overall result
          if ($review_progress['accepted'] === $review_progress['total']) {
            $faculty_review_status = 'accept'; // All accepted
          } elseif ($review_progress['rejected'] === $review_progress['total']) {
            $faculty_review_status = 'reject'; // All rejected
          } else {
            $faculty_review_status = 'reviewed'; // Mixed results
          }
        } else {
          $faculty_review_status = $has_any_review ? 'reviewed' : 'pending';
        }
        
        // Get topic-wise faculty review status for detailed display
        $topic_wise_status = $this->multiPreferenceService->getTopicWiseFacultyStatus($submission->id());
        
        // For summer internships, calculate overall status from preference-based reviews
        if ($is_summer_internship) {
          $dean_sa_review_status = $this->multiPreferenceService->getOverallDeanStatus($submission->id());
        } else {
          // For regular internships, use webform submission data
          // Get dean decision from custom table
          $dean_sa_review_status = $this->getDeanDecision($submission->id());
        }
        
        $lifecycle_status = (isset($data['internship_lifecycle_status']) && !empty($data['internship_lifecycle_status']))
          ? $data['internship_lifecycle_status']
          : 'not_applicable';
        
        // Get faculty review details from custom table
        $faculty_reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
          ->fields('r')
          ->condition('submission_id', $submission->id())
          ->orderBy('reviewed_at', 'DESC')
          ->execute()
          ->fetchAll();
        
        $faculty_comments = '';
        $faculty_reviewer = 'Not assigned';
        $last_review = 'Never';
        
        if (!empty($faculty_reviews)) {
          $latest = $faculty_reviews[0];
          $faculty_comments = $latest->faculty_comments ?? '';
          $last_review = $latest->reviewed_at ? date('Y-m-d H:i', $latest->reviewed_at) : 'Never';
          
          // Get faculty name
          $faculty_user = \Drupal\user\Entity\User::load($latest->faculty_uid);
          if ($faculty_user) {
            $faculty_reviewer = $faculty_user->getDisplayName();
          }
        }
        
        // Build detailed faculty info with topic-wise status for multi-preference
        $faculty_info = '';
        if ($is_summer_internship && !empty($topic_wise_status['preferences'])) {
          $faculty_info .= '<div class="topic-wise-reviews" style="margin-top: 8px; font-size: 0.85em;">';
          foreach ($topic_wise_status['preferences'] as $pref) {
            $short_topic = strlen($pref['topic_name']) > 25 ? substr($pref['topic_name'], 0, 25) . '...' : $pref['topic_name'];
            $faculty_info .= '<div style="margin: 3px 0; display: flex; align-items: center; gap: 6px;">';
            $faculty_info .= '<span class="badge bg-' . $pref['status_class'] . '" style="min-width: 20px;">' . $pref['status_icon'] . '</span>';
            $faculty_info .= '<span style="color: #666;" title="' . htmlspecialchars($pref['topic_name']) . '">' . htmlspecialchars($short_topic) . '</span>';
            $faculty_info .= '<span style="color: #999; font-size: 0.9em;">(' . htmlspecialchars($pref['faculty_name']) . ')</span>';
            $faculty_info .= '</div>';
          }
          $faculty_info .= '</div>';
        } elseif (!empty($faculty_reviewer) && $faculty_reviewer !== 'Not assigned') {
          $faculty_info = '<div class="reviewer-info" style="margin-top: 6px; font-size: 0.85em; color: #666;">';
          $faculty_info .= '<div class="reviewer-name">' . htmlspecialchars($faculty_reviewer) . '</div>';
          if ($last_review !== 'Never') {
            $faculty_info .= '<div class="review-date">' . $last_review . '</div>';
          }
          $faculty_info .= '</div>';
        }
        
        // Determine if faculty accepted or rejected
        $is_faculty_accepted = ($faculty_review_status === 'accept');
        $is_faculty_rejected = ($faculty_review_status === 'reject');
        $is_faculty_pending = ($faculty_review_status === 'pending' || $faculty_review_status === '');
        
        // Create faculty status badge
        $faculty_status_badge = '';
        $faculty_row_class = '';
        switch ($faculty_review_status) {
          case 'pending':
          case '':
            $faculty_status_badge = '<span class="status-badge pending">⏳ Pending Review</span>';
            $faculty_row_class = 'faculty-pending';
            break;
          case 'accept':
            $faculty_status_badge = '<span class="status-badge accepted">✅ Accepted</span>';
            $faculty_row_class = 'faculty-accepted';
            break;
          case 'reject':
            $faculty_status_badge = '<span class="status-badge rejected">❌ Rejected</span>';
            $faculty_row_class = 'faculty-rejected';
            break;
          case 'reviewed':
            $faculty_status_badge = '<span class="status-badge reviewed">✔️ Reviewed</span>';
            $faculty_row_class = 'faculty-reviewed';
            break;
          case 'under_review':
            $faculty_status_badge = '<span class="status-badge under-review">🔍 Under Review</span>';
            $faculty_row_class = 'faculty-under-review';
            break;
          case 'on_hold':
            $faculty_status_badge = '<span class="status-badge on-hold">⏸️ On Hold</span>';
            $faculty_row_class = 'faculty-on-hold';
            break;
          default:
            $faculty_status_badge = '<span class="status-badge pending">⏳ '.$faculty_status_badge.'</span>';
            $faculty_row_class = 'faculty-pending';
        }
        
        // Create dean/SA status badge - independent of faculty review
        $dean_sa_status_badge = '';
        $dean_sa_row_class = '';
        switch ($dean_sa_review_status) {
          case 'approved':
            $dean_sa_status_badge = '<span class="status-badge approved">✅ Approved</span>';
            $dean_sa_row_class = 'dean-sa-approved';
            break;
          case 'rejected':
            $dean_sa_status_badge = '<span class="status-badge rejected">❌ Rejected</span>';
            $dean_sa_row_class = 'dean-sa-rejected';
            break;
          case 'on_hold':
            $dean_sa_status_badge = '<span class="status-badge on-hold">⏸️ On Hold</span>';
            $dean_sa_row_class = 'dean-sa-on-hold';
            break;
          case 'withdrawn':
            $dean_sa_status_badge = '<span class="status-badge withdrawn">🚫 Withdrawn</span>';
            $dean_sa_row_class = 'dean-sa-withdrawn';
            break;
          case 'pending':
          case 'submitted':
          case '':
            $dean_sa_status_badge = '<span class="status-badge pending">⏳ Pending Review</span>';
            $dean_sa_row_class = 'dean-sa-pending';
            break;
          default:
            $status_display = ucwords(str_replace('_', ' ', $dean_sa_review_status));
            $dean_sa_status_badge = '<span class="status-badge pending">⏳ ' . $status_display . '</span>';
            $dean_sa_row_class = 'dean-sa-pending';
        }
        
        // Add lifecycle status badge if applicable
        $lifecycle_badge = '';
        if ($dean_sa_review_status === 'approved' && $lifecycle_status !== 'not_applicable') {
          switch ($lifecycle_status) {
            case 'offer_sent':
              $lifecycle_badge = '<span class="status-badge lifecycle-status offer-sent">📧 Offer Sent</span>';
              break;
            case 'offer_accepted':
              $lifecycle_badge = '<span class="status-badge lifecycle-status offer-accepted">✅ Offer Accepted</span>';
              break;
            case 'offer_rejected':
              $lifecycle_badge = '<span class="status-badge lifecycle-status offer-rejected">❌ Offer Rejected</span>';
              break;
            case 'joined':
              $lifecycle_badge = '<span class="status-badge lifecycle-status joined">🎓 Joined</span>';
              break;
            case 'in_progress':
              $lifecycle_badge = '<span class="status-badge lifecycle-status in-progress">⏳ In Progress</span>';
              break;
            case 'completed':
              $lifecycle_badge = '<span class="status-badge lifecycle-status completed">✔️ Completed</span>';
              break;
            case 'discontinued':
              $lifecycle_badge = '<span class="status-badge lifecycle-status discontinued">⚠️ Discontinued</span>';
              break;
          }
        }
        
        // Combine badges
        if (!empty($lifecycle_badge)) {
          $dean_sa_status_badge = '<div class="status-badges">' . $dean_sa_status_badge . ' ' . $lifecycle_badge . '</div>';
        }
        
        // Combine row classes
        $row_class = $faculty_row_class . ' ' . $dean_sa_row_class;
        
        // Format review info for faculty column
        $faculty_info = '';
        if ($faculty_review_status !== 'pending') {
          if (!empty($faculty_reviewer)) {
            $faculty_info .= '<div class="reviewer-name">' . htmlspecialchars($faculty_reviewer) . '</div>';
          }
          if ($last_review !== 'Never' && !empty($last_review)) {
            $formatted_date = date('M d, Y', strtotime($last_review));
            $faculty_info .= '<div class="review-date">' . $formatted_date . '</div>';
          }
        } else {
          $faculty_info = '<div class="no-review">Not yet reviewed</div>';
        }
        
        // Format dean/SA review info
        $dean_sa_info = '';
        if ($dean_sa_review_status === 'pending' || $dean_sa_review_status === 'submitted') {
          $dean_sa_info = '<div class="no-review">Not yet reviewed</div>';
        } else {
          $dean_sa_reviewer = $data['admin_reviewer'] ?? '';
          $dean_sa_review_date = $data['admin_review_date'] ?? '';
          
          if (!empty($dean_sa_reviewer)) {
            $dean_sa_info .= '<div class="reviewer-name">' . htmlspecialchars($dean_sa_reviewer) . '</div>';
            if (!empty($dean_sa_review_date)) {
              $formatted_dean_sa_date = date('M d, Y', strtotime($dean_sa_review_date));
              $dean_sa_info .= '<div class="review-date">' . $formatted_dean_sa_date . '</div>';
            }
          } else {
            $dean_sa_info = '<div class="no-review">Not yet reviewed</div>';
          }
        }
        
        // Dean/SA action buttons - based on review status, faculty decision, and review progress
        $dean_sa_actions = '';
        $pending_dean_statuses = ['pending', 'submitted', ''];
        
        if ($is_faculty_rejected) {
          // Faculty rejected - Dean/SA can still view details
          $dean_sa_actions = '<a href="/dean/review/' . $submission_id . '" class="btn btn-sm btn-secondary">👁️ View</a>';
        } elseif (!$review_progress['complete'] && $is_summer_internship) {
          // Multi-preference: Faculty review incomplete - Show View to see status, but note pending reviews
          $remaining = $review_progress['pending'];
          $dean_sa_actions = '<a href="/dean/review/' . $submission_id . '" class="btn btn-sm btn-warning" title="View details - ' . $remaining . ' faculty review(s) still pending">👁️ View</a>';
          $dean_sa_actions .= '<div style="font-size: 0.75em; color: #856404; margin-top: 4px;">⏳ ' . $remaining . ' pending</div>';
        } elseif (empty($dean_sa_review_status) || in_array($dean_sa_review_status, $pending_dean_statuses)) {
          // Not yet reviewed by dean/SA - show Review button (only if faculty review complete)
          $dean_sa_actions = '<a href="/dean/review/' . $submission_id . '" class="btn btn-sm btn-primary">📝 Review</a>';
        } else {
          // Already reviewed by dean/SA - show View button and Offer Manager link
          $dean_sa_actions = '<a href="/dean/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View</a>';
          
          // Add Offer Manager button for approved applications
          if ($dean_sa_review_status === 'approved') {
            $dean_sa_actions .= ' <a href="/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id . '" class="btn btn-sm btn-success" title="Manage offer letters and certificates">📄 Offer Manager</a>';
          }
        }
        
        // Add data attributes for filtering (both category and specific status)
        $filter_status = 'accepted';
        if ($is_faculty_rejected) {
          $filter_status = 'rejected';
        } elseif ($is_faculty_pending) {
          $filter_status = 'pending';
        }
        
        // Get reference approval info if enabled
        $reference_cell = '';
        if ($has_reference_approval) {
          $reference_cell = '<td class="reference-cell">' . $this->referenceApprovalService->getApprovalSummaryBadge($submission_id, $webform_id) . '</td>';
        }
        
        // Calculate colspan: ID + Name + Email + Submitted + Faculty + (Progress?) + (References?) + Dean + Updated + Actions
        $colspan = 8; // Base columns
        if ($is_summer_internship) $colspan++; // Add Progress column
        if ($has_reference_approval) $colspan++; // Add References column
        
        $output .= '
        <tr class="' . $row_class . '" data-faculty-filter="' . $filter_status . '" data-faculty-status="' . htmlspecialchars($faculty_review_status) . '" data-dean-sa-status="' . htmlspecialchars($dean_sa_review_status) . '">
          <td class="id-cell">#' . $submission_id . '</td>
          <td class="name-cell">
            <div class="applicant-name">' . htmlspecialchars($applicant_name) . '</div>
          </td>
          <td class="email-cell">' . htmlspecialchars($applicant_email) . '</td>
          <td class="date-cell">' . $created . '</td>
          <td class="faculty-review-cell">
            <div class="status-container">
              ' . $faculty_status_badge . '
            </div>';
        
        // Add toggle button for summer internship faculty review details in Faculty Review column
        if ($is_summer_internship) {
          $output .= '<button class="btn btn-sm btn-outline-info mt-2" onclick="toggleFacultyReview(' . $submission_id . ')" title="View Faculty Review Details" style="display: block; width: 100%;">
              <i class="fas fa-eye"></i> View Details
            </button>';
        }
        
        $output .= '</td>';
        
        // Add faculty progress cell for summer internship (multi-preference)
        if ($is_summer_internship) {
          $progress_badge_class = $review_progress['complete'] ? 'success' : ($review_progress['reviewed'] > 0 ? 'warning' : 'secondary');
          $progress_icon = $review_progress['complete'] ? '✅' : ($review_progress['reviewed'] > 0 ? '⏳' : '⏸️');
          $progress_text = $review_progress['reviewed'] . '/' . $review_progress['total'];
          
          $output .= '<td class="progress-cell" style="text-align: center;">
            <span class="badge bg-' . $progress_badge_class . '" style="font-size: 0.95em;" title="' . $review_progress['reviewed'] . ' out of ' . $review_progress['total'] . ' preferences reviewed">
              ' . $progress_icon . ' ' . $progress_text . '
            </span>
            <div style="font-size: 0.75em; color: #666; margin-top: 2px;">' . $review_progress['percentage'] . '%</div>
          </td>';
        }
        
        $output .= $reference_cell . '
          <td class="dean-sa-review-cell">
            <div class="status-container">
              ' . $dean_sa_status_badge . '
              ' . $dean_sa_info . '
            </div>
          </td>
          <td class="date-cell">' . $updated . '</td>
          <td class="actions-cell">' . $dean_sa_actions . '</td>
        </tr>';
        
        // Add detailed faculty review row below for summer internships (hidden by default)
        if ($is_summer_internship) {
          $output .= '
        <tr class="faculty-detail-row" id="faculty-review-' . $submission_id . '" data-submission-id="' . $submission_id . '" data-faculty-filter="' . $filter_status . '" data-faculty-status="' . htmlspecialchars($faculty_review_status) . '" data-dean-sa-status="' . htmlspecialchars($dean_sa_review_status) . '" style="display: none;">
          <td colspan="' . $colspan . '" style="padding: 12px 20px; background: #f8f9fa; border-top: none;">
            <div style="background: white; padding: 15px; border-radius: 6px; border-left: 4px solid #31849b;">
              <strong style="color: #31849b; display: block; margin-bottom: 10px; font-size: 0.9em;">📋 Faculty Review Details:</strong>
              ' . $this->buildCompactFacultyReviews($submission_id) . '
            </div>
          </td>
        </tr>';
        }
      }
      
      $output .= '
          </tbody>
        </table>
        </div>
        </div>
      </div>';
      
      return Markup::create($output);
      
    } catch (\Exception $e) {
      return Markup::create('<div class="error">Unable to load applications table for administrative review.</div>');
    }
  }

  /**
   * Build filter form HTML with improved Bootstrap styling.
   * Always shows the filter form regardless of data availability.
   */
  protected function buildFilterForm($webform_id, $submissions, $faculty_filter = 'all', $dean_filter = 'all', $department_filter = 'all') {
    $total_count = count($submissions);
    
    // Determine if this is summer internship
    $is_summer_internship = false;
    if (!empty($submissions)) {
      $first_submission = reset($submissions);
      $first_data = $first_submission->getData();
      $internship_type = $first_data['internship_type'] ?? '';
      $is_summer_internship = ($internship_type === 'summer_internship');
    }
    
    // Count submissions by status for filter options
    $faculty_statuses = [];
    $dean_sa_statuses = [];
    
    foreach ($submissions as $submission) {
      $data = $submission->getData();
      
      // Count faculty statuses
      $review_progress = $this->multiPreferenceService->getFacultyReviewProgress($submission->id());
      $has_any_review = $this->multiPreferenceService->hasAnyReview($submission->id());
      $all_reviewed = $review_progress['complete'];
      
      if ($all_reviewed) {
        if ($review_progress['accepted'] === $review_progress['total']) {
          $faculty_status = 'accept';
        } elseif ($review_progress['rejected'] === $review_progress['total']) {
          $faculty_status = 'reject';
        } else {
          $faculty_status = 'reviewed';
        }
      } else {
        $faculty_status = $has_any_review ? 'reviewed' : 'pending';
      }
      
      if (!isset($faculty_statuses[$faculty_status])) {
        $faculty_statuses[$faculty_status] = 0;
      }
      $faculty_statuses[$faculty_status]++;
      
      // Count Dean/SA statuses
      if ($is_summer_internship) {
        $dean_sa_status = $this->multiPreferenceService->getOverallDeanStatus($submission->id());
      } else {
        $dean_sa_status = $this->getDeanDecision($submission->id());
      }
      
      if (!isset($dean_sa_statuses[$dean_sa_status])) {
        $dean_sa_statuses[$dean_sa_status] = 0;
      }
      $dean_sa_statuses[$dean_sa_status]++;
    }
    
    // Define status options
    $webform_status_options = [
      'pending' => 'Pending Review',
      'accept' => 'Accepted',
      'reject' => 'Rejected',
    ];
    
    $dean_sa_status_options = [
      'pending' => 'Pending Review',
      'approved' => 'Approved',
      'rejected' => 'Rejected',
    ];
    
    // Build faculty filter options
    $filter_options = '<option value="all">All Applications (' . $total_count . ')</option>';
    foreach ($webform_status_options as $option_value => $option_label) {
      $count = $faculty_statuses[$option_value] ?? 0;
      $status_icon = $option_value === 'accept' ? '✅' : ($option_value === 'reject' ? '❌' : '⏳');
      $selected = ($faculty_filter === $option_value) ? ' selected' : '';
      $filter_options .= '<option value="' . htmlspecialchars($option_value) . '"' . $selected . '>' . 
                        $status_icon . ' ' . htmlspecialchars($option_label) . ' (' . $count . ')</option>';
    }
    
    // Build dean/SA filter options  
    $dean_sa_filter_options = '<option value="all">All Statuses (' . $total_count . ')</option>';
    foreach ($dean_sa_status_options as $option_value => $option_label) {
      $count = $dean_sa_statuses[$option_value] ?? 0;
      $status_icon = '🔵';
      if (in_array($option_value, ['approved', 'accepted'])) $status_icon = '✅';
      elseif (in_array($option_value, ['rejected', 'denied'])) $status_icon = '❌';
      elseif (in_array($option_value, ['pending', 'submitted'])) $status_icon = '⏳';
      elseif (in_array($option_value, ['on_hold', 'hold'])) $status_icon = '⏸️';
      
      $selected = ($dean_filter === $option_value) ? ' selected' : '';
      $dean_sa_filter_options .= '<option value="' . htmlspecialchars($option_value) . '"' . $selected . '>' . 
                                $status_icon . ' ' . htmlspecialchars($option_label) . ' (' . $count . ')</option>';
    }
    
    // Build department filter options with pending counts
    $departments = \Drupal::entityTypeManager()->getStorage('taxonomy_term')
      ->loadTree('department', 0, NULL, TRUE);
    
    // Count pending applications per department
    $department_pending_counts = [];
    foreach ($submissions as $submission) {
      $data = $submission->getData();
      
      // Check if Dean/SA status is pending
      if ($is_summer_internship) {
        $dean_sa_status = $this->multiPreferenceService->getOverallDeanStatus($submission->id());
      } else {
        $dean_sa_status = $this->getDeanDecision($submission->id());
      }
      
      // Only count pending applications
      if ($dean_sa_status === 'pending') {
        // Get faculty UID from submission
        $faculty_uid = null;
        
        if ($is_summer_internship) {
          // For summer internship, get faculty from first topic
          if (!empty($data['first_preference'])) {
            $topic = \Drupal\node\Entity\Node::load($data['first_preference']);
            if ($topic && $topic->hasField('field_faculty_supervisor')) {
              $faculty_uid = $topic->get('field_faculty_supervisor')->target_id;
            }
          }
        } else {
          // For regular internship, get from faculty_reviews table
          $faculty_review = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
            ->fields('fr', ['faculty_uid'])
            ->condition('fr.submission_id', $submission->id())
            ->execute()
            ->fetchAssoc();
          
          $faculty_uid = $faculty_review['faculty_uid'] ?? null;
        }
        
        // Get faculty's department
        if ($faculty_uid) {
          $faculty_user = \Drupal\user\Entity\User::load($faculty_uid);
          if ($faculty_user && $faculty_user->hasField('field_department') && !$faculty_user->get('field_department')->isEmpty()) {
            $dept_id = $faculty_user->get('field_department')->target_id;
            if (!isset($department_pending_counts[$dept_id])) {
              $department_pending_counts[$dept_id] = 0;
            }
            $department_pending_counts[$dept_id]++;
          }
        }
      }
    }
    
    $department_filter_options = '<option value="all">All Departments</option>';
    foreach ($departments as $term) {
      $pending_count = $department_pending_counts[$term->id()] ?? 0;
      $selected = ($department_filter == $term->id()) ? ' selected' : '';
      $count_display = $pending_count > 0 ? ' (' . $pending_count . ' pending)' : '';
      $department_filter_options .= '<option value="' . $term->id() . '"' . $selected . '>🏢 ' . htmlspecialchars($term->getName()) . $count_display . '</option>';
    }
    
    // Active filters badge
    $active_filter_count = 0;
    if ($faculty_filter !== 'all') $active_filter_count++;
    if ($dean_filter !== 'all') $active_filter_count++;
    if ($department_filter !== 'all') $active_filter_count++;
    
    $filter_badge = '';
    if ($active_filter_count > 0) {
      $filter_badge = '<span class="badge bg-success ms-2">' . $active_filter_count . ' Active</span>';
    }
    
    return '
    <div class="card shadow-sm mb-4 applications-filter-card border-0">
      <div class="card-header bg-gradient text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center">
            <i class="fas fa-filter me-2" style="font-size: 1.2em;"></i>
            <h5 class="mb-0 fw-bold">Advanced Filters</h5>
            ' . $filter_badge . '
          </div>
          <small class="text-white-50">
            <i class="fas fa-database me-1"></i>' . $total_count . ' Total Applications
          </small>
        </div>
      </div>
      <div class="card-body bg-light p-4">
        <div class="row g-3 align-items-end">
          <div class="col-lg-3 col-md-4">
            <label for="facultyStatusFilter" class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
              <i class="fas fa-user-graduate text-primary me-2"></i>Faculty Review Status
            </label>
            <select id="facultyStatusFilter" class="form-select form-select-lg shadow-sm border-2" onchange="filterApplications()" style="border-color: #667eea;">
              ' . $filter_options . '
            </select>
          </div>
          <div class="col-lg-3 col-md-4">
            <label for="deanSaStatusFilter" class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
              <i class="fas fa-user-tie text-success me-2"></i>Dean/SA Status
            </label>
            <select id="deanSaStatusFilter" class="form-select form-select-lg shadow-sm border-2" onchange="filterApplications()" style="border-color: #667eea;">
              ' . $dean_sa_filter_options . '
            </select>
          </div>
          <div class="col-lg-3 col-md-4">
            <label for="departmentFilter" class="form-label fw-bold text-dark mb-2" style="font-size: 0.95rem;">
              <i class="fas fa-building text-info me-2"></i>Faculty Department
            </label>
            <select id="departmentFilter" class="form-select form-select-lg shadow-sm border-2" onchange="filterApplications()" style="border-color: #667eea;">
              ' . $department_filter_options . '
            </select>
          </div>
          <div class="col-lg-3 col-md-12">
            <button class="btn btn-outline-danger btn-sm shadow-sm" onclick="resetAllFilters()" title="Reset all filters" style="padding: 0.7rem 1.5rem;">
              <i class="fas fa-redo me-2"></i>Reset Filters
            </button>
          </div>
        </div>
        <div class="row mt-3">
          <div class="col-12">
            <div class="alert alert-info mb-0 d-flex align-items-center border-0 shadow-sm" style="background-color: #e3f2fd; padding: 12px 16px;">
              <i class="fas fa-lightbulb me-2" style="font-size: 1.2em; color: #1976d2;"></i>
              <div style="font-size: 0.95rem;">
                <strong style="color: #1565c0;">Tip:</strong>
                <span style="color: #424242;">Combine multiple filters to narrow down results. Department filter shows applications where faculty belong to specific departments.</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get dean administrative actions section.
   */
  protected function getDeanAdminActions($webform_id) {
    $webform = Webform::load($webform_id);
    
    return '
    <div class="dean-admin-actions-grid">
      <div class="admin-action-card">
        <div class="action-icon">📊</div>
        <div class="action-content">
          <h4>Export Data</h4>
          <p>Export all application data for analysis</p>
          <a href="/admin/webform/manage/' . $webform_id . '/results/download" class="btn btn-outline-primary">Export CSV</a>
        </div>
      </div>
      <div class="admin-action-card">
        <div class="action-icon">🔧</div>
        <div class="action-content">
          <h4>Form Settings</h4>
          <p>Modify webform configuration and settings</p>
          <a href="/admin/webform/manage/' . $webform_id . '" class="btn btn-outline-secondary">Configure</a>
        </div>
      </div>
      <div class="admin-action-card">
        <div class="action-icon">📧</div>
        <div class="action-content">
          <h4>Email Settings</h4>
          <p>Manage email handlers and notifications</p>
          <a href="/admin/webform/manage/' . $webform_id . '/handlers" class="btn btn-outline-info">Email Config</a>
        </div>
      </div>
      <div class="admin-action-card">
        <div class="action-icon">🔒</div>
        <div class="action-content">
          <h4>Access Control</h4>
          <p>Manage permissions and access settings</p>
          <a href="/admin/webform/manage/' . $webform_id . '/access" class="btn btn-outline-warning">Permissions</a>
        </div>
      </div>
    </div>';
  }

  /**
   * Dean review submission page - administrative oversight.
   */
  public function deanReviewSubmission($submission_id) {
    $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
    
    if (!$submission) {
      throw new NotFoundHttpException();
    }
    
    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    
    $data = $submission->getData();
    $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, 'Unknown Applicant');
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
            <h1>🔍 Review Application: ' . htmlspecialchars($applicant_name) . '</h1>
            <p>' . $webform->label() . ' - Submission #' . $submission_id . ' (Administrative Review)</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
        
      </div>',
    ];
    
    // Application data with native webform view - same structure as faculty
    $build['application_data'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'application-data']],
      'title' => ['#markup' => '<h2>� Application Details</h2>'],
      'content' => $this->getNativeWebformView($submission),
    ];
    
    // Reference Approvals section (if applicable)
    if ($this->referenceApprovalService->webformHasReferenceApproval($webform_id)) {
      $approval_stats = $this->referenceApprovalService->getSubmissionApprovalStats($submission_id);
      if ($approval_stats['total'] > 0) {
        $build['reference_approvals'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['dashboard-section', 'reference-approvals']],
          'title' => ['#markup' => '<h2>📝 Reference Approvals</h2>'],
          'content' => ['#markup' => $this->referenceApprovalService->getApprovalDetailsHtml($submission_id)],
        ];
      }
    }
    
    // Check internship type to determine which faculty review display to show
    $is_summer = ($data['internship_type'] ?? '') === 'summer_internship';
    
    // Faculty review section - show different content based on internship type
    if ($is_summer) {
      // For summer internships, use unified multi-preference display
      $build['faculty_review'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section', 'multi-preference-reviews']],
        'content' => [
          '#markup' => \Drupal\avt_internship\Helper\InternshipHelper::buildReviewDisplay($submission_id),
        ],
      ];
    } else {
      // For regular internships, show standard faculty review status
      $build['faculty_review'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section', 'faculty-review-container']],
        'title' => ['#markup' => '<h2>👨‍🏫 Faculty Review Status</h2>'],
        'content' => [
          '#markup' => $this->displayCurrentReviewStatus($data, $submission_id),
        ],
      ];
    }

    // Dean SA Review Section - Consolidated view
    // Get dean decision from custom table
    $application_status = $this->getDeanDecision($submission_id);
    $admin_reviewer = $data['admin_reviewer'] ?? '';
    $admin_review_date = $data['admin_review_date'] ?? '';
    $admin_comments = $data['admin_comments'] ?? '';
    $is_reviewed = !empty($application_status) && $application_status !== 'pending';
    
    // Check if all faculty reviews are complete (for enabling/disabling Start Review button)
    $all_faculty_reviews_complete = FALSE; // Default to false
    
    if ($is_summer) {
      $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
      $review_progress = $multi_pref_service->getFacultyReviewProgress($submission_id);
      $all_faculty_reviews_complete = $review_progress['complete'] ?? FALSE;
    } else {
      // For non-summer internships, check if faculty review exists in custom table
      $faculty_review = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['id', 'review_status'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchAssoc();
      
      // Faculty review is complete if a review exists and it's not pending
      $all_faculty_reviews_complete = $faculty_review && !empty($faculty_review['review_status']) && $faculty_review['review_status'] !== 'pending';
    }
    
    // Build consolidated review content
    $review_content = '';
    
    if ($is_reviewed) {
      // Show completed review with full details
      $formatted_date = !empty($admin_review_date) ? date('F j, Y \a\t g:i A', strtotime($admin_review_date)) : 'Unknown date';
      
      $review_content = '<div class="alert alert-success" style="background-color: #d4edda; border: 1px solid #28a745; padding: 20px; margin-bottom: 20px; border-radius: 5px;">
          <h4 style="color: #155724; margin-top: 0;">✅ Dean SA Review Completed</h4>
          <p style="margin-bottom: 0;">This application has already been reviewed. To modify the review, please contact the system administrator.</p>
        </div>';
      
      // Add detailed status display
      $review_content .= $this->getAdminStatusDisplay($data, $submission_id);
      
    } else {
      // Show review prompt for pending applications
      if ($all_faculty_reviews_complete) {
        $review_content = '<p>Use the form below to provide your Dean SA review and decision for this internship application.</p>
          <div class="review-actions">
            <a href="/dean/review/' . $submission_id . '/form" class="btn btn-primary">📝 Start Review</a>
          </div>';
      } else {
        // Faculty reviews are not yet complete
        $review_progress_text = '';
        if ($is_summer && isset($review_progress)) {
          $review_progress_text = ' (' . $review_progress['reviewed_count'] . '/' . $review_progress['total_count'] . ' completed)';
        }
        $review_content = '<div class="alert alert-warning" style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 20px; margin-bottom: 20px; border-radius: 5px;">
            <h4 style="color: #856404; margin-top: 0;">⏳ Waiting for Faculty Reviews</h4>
            <p style="margin-bottom: 0;">All faculty members must complete their reviews before Dean SA review can begin' . $review_progress_text . '.</p>
          </div>';
      }
    }
    
    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/webform/' . $webform_id . '/applications" class="btn-back">← Back to Applications</a>
        <a href="/dean/review/' . $submission_id . '/form" class="btn btn-warning">📝 Review Application</a>
      </div>',
    ];

    $build['dean_review'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-review-section']],
      'title' => ['#markup' => '<h2>👨‍💼 Dean SA Review</h2>'],
      'content' => [
        '#markup' => $review_content,
      ],
    ];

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
   * Display current review status for dean view.
   */
  protected function displayCurrentReviewStatus($data, $submission_id = NULL) {
    // ALWAYS get faculty review status from custom table (not webform data)
    $faculty_review_status = 'pending';
    $faculty_comments = '';
    $faculty_reviewer = 'Not assigned';
    $faculty_review_date = '';
    
    if ($submission_id) {
      $review = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['review_status', 'faculty_comments', 'faculty_uid', 'reviewed_at'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchAssoc();
      
      if ($review) {
        $faculty_review_status = strtolower(trim($review['review_status']));
        $faculty_comments = $review['faculty_comments'] ?? '';
        
        // Load faculty user to get name
        if (!empty($review['faculty_uid'])) {
          $faculty_user = \Drupal\user\Entity\User::load($review['faculty_uid']);
          if ($faculty_user) {
            $faculty_reviewer = $faculty_user->getDisplayName();
          }
        }
        
        // Format reviewed_at timestamp
        if (!empty($review['reviewed_at'])) {
          $faculty_review_date = date('Y-m-d H:i:s', $review['reviewed_at']);
        }
      }
    }
    
    $status_html = '<div class="current-status">';
    
    switch ($faculty_review_status) {
      case 'accept':
        $status_html .= '
        <div class="status-display accepted">
          <div class="status-header">
            <span class="status-icon">✅</span>
            <h4>Faculty Accepted</h4>
          </div>
          <p>This application has been accepted by faculty for approval.</p>
        </div>';
        break;
        
      case 'reject':
        $status_html .= '
        <div class="status-display rejected">
          <div class="status-header">
            <span class="status-icon">❌</span>
            <h4>Faculty Rejected</h4>
          </div>
          <p>This application was rejected by faculty.</p>
        </div>';
        break;
        
      case 'under_review':
      case 'reviewing':
        $status_html .= '
        <div class="status-display under-review">
          <div class="status-header">
            <span class="status-icon">👀</span>
            <h4>Under Faculty Review</h4>
          </div>
          <p>This application is currently being reviewed by faculty.</p>
        </div>';
        break;
        
      default:
        $status_html .= '
        <div class="status-display pending">
          <div class="status-header">
            <span class="status-icon">⏳</span>
            <h4>Pending Faculty Review</h4>
          </div>
          <p>This application is waiting for faculty review.</p>
        </div>';
    }
    
    // Add review details if available
    if ($faculty_review_status !== 'pending') {
      $status_html .= '<div class="review-details">';
      $status_html .= '<h5>Review Information</h5>';
      $status_html .= '<div class="review-meta">';
      
      if (!empty($faculty_reviewer)) {
        $status_html .= '<p><strong>Reviewed by:</strong> ' . htmlspecialchars($faculty_reviewer) . '</p>';
      }
      
      if (!empty($faculty_review_date)) {
        $formatted_date = date('F j, Y \a\t g:i A', strtotime($faculty_review_date));
        $status_html .= '<p><strong>Review date:</strong> ' . $formatted_date . '</p>';
      }
      
      // Add priority for summer internship - fetch from custom table
      $selection_priority = '';
      $internship_type = $data['internship_type'] ?? '';
      if ($internship_type === 'summer_internship' && $submission_id) {
        $database = \Drupal::database();
        $priority_result = $database->select('avt_internship_faculty_reviews', 'fr')
          ->fields('fr', ['selection_priority'])
          ->condition('submission_id', $submission_id)
          ->execute()
          ->fetchField();
        $selection_priority = $priority_result ?? '';
      }
      if ($internship_type === 'summer_internship' && !empty($selection_priority)) {
        $status_html .= '<p><strong>🎯 Faculty Priority Ranking:</strong> <span style="background: #28a745; color: white; padding: 4px 12px; border-radius: 20px; font-weight: bold; display: inline-block;">#' . htmlspecialchars($selection_priority) . '</span></p>';
        $status_html .= '<p style="color: #666; font-size: 0.9em; margin-top: 5px; margin-bottom: 10px;"><em>Lower number = Higher priority (1 is highest)</em></p>';
      }
      
      if (!empty($faculty_comments)) {
        $status_html .= '<div class="faculty-comments">';
        $status_html .= '<p><strong>Faculty Comments:</strong></p>';
        $status_html .= '<div class="comments-text">' . nl2br(htmlspecialchars($faculty_comments)) . '</div>';
        $status_html .= '</div>';
      }
      
      $status_html .= '</div></div>';
    }
    
    $status_html .= '</div>';
    
    return $status_html;
  }

  // Helper methods (similar to faculty controller but with administrative scope)
  
  protected function getWebformSubmissionCount($webform_id) {
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    return count($query->execute());
  }
  
  protected function getWebformIcon($webform_title, $webform_id) {
    $title_lower = strtolower($webform_title);
    $id_lower = strtolower($webform_id);
    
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
      return '📋';
    }
  }
  
  protected function getNodeCount($type) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', $type)
      ->accessCheck(FALSE);
    return count($query->execute());
  }
  
  protected function getActiveUserCount($role) {
    $query = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', $role)
      ->accessCheck(FALSE);
    return count($query->execute());
  }

  /**
   * Dean applications overview - system-wide applications view.
   */
  public function applicationsOverview() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
            <h1>📊 Applications Overview</h1>
            <p>System-wide view of all internship applications</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
        
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/internship-dashboard" class="btn-back">← Back to Dashboard</a>
        <a href="/dean/webforms" class="btn btn-primary">📋 Manage Webforms</a>
      </div>',
    ];
    
    $build['system_summary'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-system-summary']],
      'title' => ['#markup' => '<h2>📈 System Summary</h2>'],
      'content' => ['#markup' => $this->getSystemSummary()],
    ];
    
    $build['webforms_overview'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-webforms-overview']],
      'title' => ['#markup' => '<h2>📋 Webforms Overview</h2>'],
      'content' => ['#markup' => $this->getWebformsOverview()],
    ];

    return $build;
  }

  /**
   * Get system-wide summary for applications overview.
   */
  protected function getSystemSummary() {
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $total_applications = 0;
    $total_pending = 0;
    $total_approved = 0;
    $total_rejected = 0;
    $webform_count = 0;
    
    foreach ($webforms as $webform_id => $webform) {
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      $webform_count++;
      
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      if (!empty($submission_ids)) {
        $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
        foreach ($submissions as $submission) {
          $data = $submission->getData();
          $status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
            ? $data['faculty_review_status'] 
            : 'pending';
          
          $total_applications++;
          switch ($status) {
            case 'recommended':
              $total_approved++;
              break;
            case 'not_recommended':
              $total_rejected++;
              break;
            default:
              $total_pending++;
          }
        }
      }
    }
    
    $completion_rate = $total_applications > 0 ? round((($total_approved + $total_rejected) / $total_applications) * 100, 1) : 0;
    
    return '
    <div class="system-summary-grid">
      <div class="summary-stat total-apps">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
          <h3>' . $total_applications . '</h3>
          <p>Total Applications</p>
          <small>Across ' . $webform_count . ' webforms</small>
        </div>
      </div>
      <div class="summary-stat completion-rate">
        <div class="stat-icon">📈</div>
        <div class="stat-info">
          <h3>' . $completion_rate . '%</h3>
          <p>Completion Rate</p>
          <small>Applications reviewed</small>
        </div>
      </div>
      <div class="summary-stat approved">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
          <h3>' . $total_approved . '</h3>
          <p>Approved</p>
          <small>Faculty recommended</small>
        </div>
      </div>
      <div class="summary-stat rejected">
        <div class="stat-icon">❌</div>
        <div class="stat-info">
          <h3>' . $total_rejected . '</h3>
          <p>Rejected</p>
          <small>Not recommended</small>
        </div>
      </div>
      <div class="summary-stat pending">
        <div class="stat-icon">⏳</div>
        <div class="stat-info">
          <h3>' . $total_pending . '</h3>
          <p>Pending Review</p>
          <small>Awaiting faculty</small>
        </div>
      </div>
    </div>';
  }

  /**
   * Get webforms overview for applications overview.
   */
  protected function getWebformsOverview() {
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $webforms_data = [];
    
    foreach ($webforms as $webform_id => $webform) {
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
      
      if (!empty($submission_ids)) {
        $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
        foreach ($submissions as $submission) {
          $data = $submission->getData();
          $status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
            ? $data['faculty_review_status'] 
            : 'pending';
          
          $stats['total']++;
          switch ($status) {
            case 'recommended':
              $stats['approved']++;
              break;
            case 'not_recommended':
              $stats['rejected']++;
              break;
            default:
              $stats['pending']++;
          }
        }
      }
      
      $webforms_data[] = [
        'id' => $webform_id,
        'title' => $webform->label(),
        'stats' => $stats,
        'icon' => $this->getWebformIcon($webform->label(), $webform_id),
      ];
    }
    
    if (empty($webforms_data)) {
      return '<div class="no-webforms">
        <p>No webforms found in the system.</p>
        <a href="/admin/webform/add" class="btn btn-primary">Create First Webform</a>
      </div>';
    }
    
    // Sort by total applications (most active first)
    usort($webforms_data, function($a, $b) {
      return $b['stats']['total'] - $a['stats']['total'];
    });
    
    $output = '<div class="webforms-overview-grid">';
    foreach ($webforms_data as $webform_data) {
      $stats = $webform_data['stats'];
      $completion_rate = $stats['total'] > 0 ? round((($stats['approved'] + $stats['rejected']) / $stats['total']) * 100) : 0;
      
      $output .= '
      <div class="webform-overview-card">
        <div class="webform-header">
          <h4>' . $webform_data['icon'] . ' ' . htmlspecialchars($webform_data['title']) . '</h4>
        </div>
        <div class="webform-stats">
          <div class="stat-row">
            <span class="stat-label">Total:</span>
            <span class="stat-value">' . $stats['total'] . '</span>
          </div>
          <div class="stat-row">
            <span class="stat-label">Pending:</span>
            <span class="stat-value pending">' . $stats['pending'] . '</span>
          </div>
          <div class="stat-row">
            <span class="stat-label">Approved:</span>
            <span class="stat-value approved">' . $stats['approved'] . '</span>
          </div>
          <div class="stat-row">
            <span class="stat-label">Rejected:</span>
            <span class="stat-value rejected">' . $stats['rejected'] . '</span>
          </div>
          <div class="completion-bar">
            <div class="completion-progress" style="width: ' . $completion_rate . '%"></div>
            <span class="completion-text">' . $completion_rate . '% complete</span>
          </div>
        </div>
        <div class="webform-actions">
          <a href="/dean/webform/' . $webform_data['id'] . '/applications" class="btn btn-primary">Review</a>
          <a href="/admin/webform/manage/' . $webform_data['id'] . '" class="btn btn-outline-secondary">Config</a>
        </div>
      </div>';
    }
    $output .= '</div>';
    
    return $output;
  }

  /**
   * Get administrative status display for dean review.
   */
  protected function getAdminStatusDisplay($data, $submission_id = NULL) {
    // Get dean decision from custom table (always use custom table, not webform data)
    $application_status = $submission_id ? $this->getDeanDecision($submission_id) : 'pending';
    $admin_comments = $data['admin_comments'] ?? '';
    $admin_reviewer = $data['admin_reviewer'] ?? '';
    $admin_review_date = $data['admin_review_date'] ?? '';
    
    $status_html = '<div class="admin-status">';
    
    switch ($application_status) {
      case 'approved':
        $status_html .= '
        <div class="status-display approved">
          <div class="status-header">
            <span class="status-icon">✅</span>
            <h4>Application Approved</h4>
          </div>
          <p>This application has been approved by the dean and is ready for processing.</p>
        </div>';
        break;
        
      case 'rejected':
        $status_html .= '
        <div class="status-display rejected">
          <div class="status-header">
            <span class="status-icon">❌</span>
            <h4>Application Rejected</h4>
          </div>
          <p>This application has been rejected by the Dean SA review.</p>
        </div>';
        break;
        
      case 'on_hold':
        $status_html .= '
        <div class="status-display on-hold">
          <div class="status-header">
            <span class="status-icon">⏸️</span>
            <h4>Application On Hold</h4>
          </div>
          <p>This application has been placed on hold pending additional information.</p>
        </div>';
        break;
        
      case 'withdrawn':
        $status_html .= '
        <div class="status-display withdrawn">
          <div class="status-header">
            <span class="status-icon">🚫</span>
            <h4>Application Withdrawn</h4>
          </div>
          <p>This application has been withdrawn by the applicant or administration.</p>
        </div>';
        break;
        
      default:
        $status_html .= '
        <div class="status-display pending">
          <div class="status-header">
            <span class="status-icon">⏳</span>
            <h4>Pending Dean SA Review</h4>
          </div>
          <p>This application is pending Dean SA review.</p>
        </div>';
    }
    
    // Add administrative details if available
    if ($application_status !== 'pending') {
      $status_html .= '<div class="admin-details">';
      $status_html .= '<h5>Dean SA Review Information</h5>';
      $status_html .= '<div class="admin-meta">';
      
      if (!empty($admin_reviewer)) {
        $status_html .= '<p><strong>Reviewed by:</strong> ' . htmlspecialchars($admin_reviewer) . '</p>';
      }
      
      if (!empty($admin_review_date)) {
        $formatted_date = date('F j, Y \a\t g:i A', strtotime($admin_review_date));
        $status_html .= '<p><strong>Review date:</strong> ' . $formatted_date . '</p>';
      }
      
      if (!empty($admin_comments)) {
        $status_html .= '<div class="admin-comments">';
        $status_html .= '<p><strong>Dean SA Comments:</strong></p>';
        $status_html .= '<div class="comments-text">' . nl2br(htmlspecialchars($admin_comments)) . '</div>';
        $status_html .= '</div>';
      }
      
      $status_html .= '</div></div>';
    }
    
    $status_html .= '</div>';
    
    return $status_html;
  }

  /**
   * Export webform submissions to Excel/CSV.
   */
  public function exportSubmissions($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }

    // Get format from query parameter (default to csv)
    $request = \Drupal::request();
    $format = $request->query->get('format', 'csv');
    
    // Load all submissions for this webform
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $submission_ids = $query->execute();
    
    if (empty($submission_ids)) {
      \Drupal::messenger()->addWarning('No submissions found to export.');
      return new RedirectResponse('/dean/webform/' . $webform_id . '/applications');
    }

    try {
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      // Build filename
      $filename = $webform_id . '_submissions_' . date('Y-m-d_His') . '.csv';
      
      // Create CSV content
      $csv_data = [];
      
      // Get all possible fields from webform
      $elements = $webform->getElementsDecoded();
      $headers = ['Submission ID', 'Created', 'Updated'];
      
      // Flatten elements to get all field keys
      $field_keys = [];
      $this->extractFieldKeys($elements, $field_keys);
      
      // Add field labels to headers
      foreach ($field_keys as $key => $label) {
        $headers[] = $label;
      }
      
      $csv_data[] = $headers;
      
      // Add submission data
      foreach ($submissions as $submission) {
        $data = $submission->getData();
        $row = [
          $submission->id(),
          date('Y-m-d H:i:s', $submission->getCreatedTime()),
          date('Y-m-d H:i:s', $submission->getChangedTime()),
        ];
        
        // Add field values
        foreach ($field_keys as $key => $label) {
          $value = $data[$key] ?? '';
          
          // Handle different data types
          if (is_array($value)) {
            // For arrays, check if it's associative or indexed
            if (empty($value)) {
              $value = '';
            } else {
              // Handle nested arrays and objects
              $formatted_values = [];
              foreach ($value as $k => $v) {
                if (is_array($v)) {
                  // Nested array - flatten it
                  $formatted_values[] = $this->flattenArrayValue($v);
                } elseif (is_object($v)) {
                  // Object - convert to string
                  $formatted_values[] = (string) $v;
                } else {
                  // Simple value
                  $formatted_values[] = $v;
                }
              }
              $value = implode('; ', array_filter($formatted_values));
            }
          } elseif (is_object($value)) {
            $value = (string) $value;
          } elseif (is_bool($value)) {
            $value = $value ? 'Yes' : 'No';
          }
          
          $row[] = $value;
        }
        
        $csv_data[] = $row;
      }
      
      // Generate CSV
      $output = fopen('php://temp', 'r+');
      foreach ($csv_data as $row) {
        fputcsv($output, $row);
      }
      rewind($output);
      $csv_content = stream_get_contents($output);
      fclose($output);
      
      // Create response
      $response = new \Symfony\Component\HttpFoundation\Response($csv_content);
      $response->headers->set('Content-Type', 'text/csv');
      $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
      
      return $response;
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Export failed: @message', ['@message' => $e->getMessage()]);
      \Drupal::messenger()->addError('Export failed: ' . $e->getMessage());
      return new RedirectResponse('/dean/webform/' . $webform_id . '/applications');
    }
  }
  
  /**
   * Extract field keys and labels from webform elements recursively.
   */
  private function extractFieldKeys($elements, &$field_keys, $parent_label = '') {
    foreach ($elements as $key => $element) {
      // Skip if key starts with # (these are properties, not fields)
      if (strpos($key, '#') === 0) {
        continue;
      }
      
      // Get label
      $label = $element['#title'] ?? $key;
      if ($parent_label) {
        $label = $parent_label . ' - ' . $label;
      }
      
      // Check if this is a container with children
      $has_children = FALSE;
      foreach ($element as $child_key => $child_value) {
        if (strpos($child_key, '#') !== 0 && is_array($child_value)) {
          $has_children = TRUE;
          break;
        }
      }
      
      // If it has children, recurse
      if ($has_children) {
        $this->extractFieldKeys($element, $field_keys, $label);
      } else {
        // It's a field, add it
        $field_keys[$key] = $label;
      }
    }
  }
  
  /**
   * Flatten nested array values for CSV export.
   */
  private function flattenArrayValue($array) {
    if (!is_array($array)) {
      return (string) $array;
    }
    
    $flat = [];
    foreach ($array as $key => $value) {
      if (is_array($value)) {
        $flat[] = $this->flattenArrayValue($value);
      } elseif (is_object($value)) {
        $flat[] = (string) $value;
      } else {
        // For associative arrays, include the key
        if (!is_numeric($key)) {
          $flat[] = $key . ': ' . $value;
        } else {
          $flat[] = $value;
        }
      }
    }
    
    return implode(' | ', array_filter($flat));
  }

  /**
   * Settings overview page - Unified access to all system settings.
   */
  public function settingsOverview() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
            margin-top: 20px;
          }
          
          @media (min-width: 1400px) {
            .settings-grid {
              grid-template-columns: repeat(4, 1fr);
            }
          }
          
          @media (min-width: 1000px) and (max-width: 1399px) {
            .settings-grid {
              grid-template-columns: repeat(3, 1fr);
            }
          }
          
          @media (min-width: 700px) and (max-width: 999px) {
            .settings-grid {
              grid-template-columns: repeat(2, 1fr);
            }
          }
          
          .settings-card {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
          }
          
          .settings-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            border-color: #ccc;
          }
          
          .settings-card-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
          }
          
          .settings-card-icon {
            font-size: 36px;
            margin-right: 15px;
          }
          
          .settings-card-title {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
          }
          
          .settings-card-description {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
            flex-grow: 1;
          }
          
          .settings-card-features {
            color: #777;
            font-size: 13px;
            margin: 0 0 20px 0;
            padding-left: 20px;
            line-height: 1.8;
          }
          
          .settings-card-features li {
            margin-bottom: 5px;
          }
          
          .settings-card-action {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            transition: all 0.2s ease;
            margin-top: auto;
          }
          
          .settings-card-action:hover {
            transform: scale(1.05);
            opacity: 0.9;
          }
          
          .settings-note {
            background: #f0f9ff;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            border-left: 4px solid #3b82f6;
            margin-top: auto;
          }
          
          .back-button-container {
            margin-top: 40px;
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #e0e0e0;
          }
          
          .back-button {
            display: inline-block;
            background: #6c757d;
            color: #fff;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
          }
          
          .back-button:hover {
            background: #5a6268;
            transform: translateX(-5px);
          }
        ',
      ],
      'settings-overview-styles',
    ];
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 8px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h1 style="margin: 0 0 10px 0; font-size: 32px;">⚙️ System Settings</h1>
        <p style="margin: 0; font-size: 16px; opacity: 0.95;">Configure all aspects of the internship management system</p>
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/internship-dashboard" class="btn-back">← Back to Dashboard</a>
      </div>',
    ];
    
    $build['settings_cards'] = [
      '#markup' => '
      
      <div class="dashboard-section">
        <div class="settings-grid">
          
          <!-- Offer Letter Settings -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">📄</span>
              <h3 class="settings-card-title" style="color: #31849b;">Offer Letters</h3>
            </div>
            <p class="settings-card-description">Configure offer letter generation, email templates, expiry settings, and PDF customization.</p>
            <ul class="settings-card-features">
              <li>Email templates</li>
              <li>Expiry & timing</li>
              <li>Resend limits</li>
              <li>PDF settings</li>
            </ul>
            <a href="/dean/offer-settings" class="settings-card-action" style="background: #31849b; color: #fff;">Configure →</a>
          </div>
          
          <!-- Certificate Settings -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">🎓</span>
              <h3 class="settings-card-title" style="color: #28a745;">Certificates</h3>
            </div>
            <p class="settings-card-description">Generate completion certificates for interns after successful internship completion.</p>
            <ul class="settings-card-features">
              <li>Certificate templates</li>
              <li>Signatory details</li>
              <li>Document numbering</li>
              <li>PDF format</li>
            </ul>
            <div class="settings-note">
              <strong>Note:</strong> Generated via Offer Manager
            </div>
          </div>
          
          <!-- General Settings -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">🔧</span>
              <h3 class="settings-card-title" style="color: #fd9226;">General</h3>
            </div>
            <p class="settings-card-description">Configure system-wide settings including notifications, permissions, and behavior.</p>
            <ul class="settings-card-features">
              <li>System preferences</li>
              <li>Notifications</li>
              <li>Role permissions</li>
              <li>Module config</li>
            </ul>
            <a href="/dean/internship-settings" class="settings-card-action" style="background: #fd9226; color: #fff;">Configure →</a>
          </div>
          
          <!-- Webform Configuration -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">📝</span>
              <h3 class="settings-card-title" style="color: #6c757d;">Webforms</h3>
            </div>
            <p class="settings-card-description">Manage application forms, fields, validation rules, and submission workflows.</p>
            <ul class="settings-card-features">
              <li>Form fields</li>
              <li>Validation rules</li>
              <li>Conditional logic</li>
              <li>Handlers</li>
            </ul>
            <a href="/dean/webform-config" class="settings-card-action" style="background: #6c757d; color: #fff;">Manage →</a>
          </div>
          
          <!-- Email Templates -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">✉️</span>
              <h3 class="settings-card-title" style="color: #9c27b0;">Email Templates</h3>
            </div>
            <p class="settings-card-description">Manage all email templates with dynamic tokens - Offers, References, Notifications.</p>
            <ul class="settings-card-features">
              <li>Offer letter emails</li>
              <li>Reference requests</li>
              <li>Faculty notifications</li>
              <li>Acceptance/Rejection</li>
            </ul>
            <a href="/dean/email-templates" class="settings-card-action" style="background: #9c27b0; color: #fff;">Manage Templates →</a>
          </div>
          
          <!-- Applications Overview -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">📊</span>
              <h3 class="settings-card-title" style="color: #28a745;">Applications</h3>
            </div>
            <p class="settings-card-description">View comprehensive overview of all internship applications and their current status.</p>
            <ul class="settings-card-features">
              <li>All submissions</li>
              <li>Status overview</li>
              <li>Filter & search</li>
              <li>Bulk actions</li>
            </ul>
            <a href="/dean/applications/overview" class="settings-card-action" style="background: #28a745; color: #fff;">View Overview →</a>
          </div>
          
          <!-- User Management -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">👥</span>
              <h3 class="settings-card-title" style="color: #17a2b8;">Users</h3>
            </div>
            <p class="settings-card-description">Manage user accounts, roles, permissions, and access control for the system.</p>
            <ul class="settings-card-features">
              <li>User accounts</li>
              <li>Role assignment</li>
              <li>Permissions</li>
              <li>Access control</li>
            </ul>
            <a href="/dean/user-management" class="settings-card-action" style="background: #17a2b8; color: #fff;">Manage Users →</a>
          </div>
          
          <!-- Webform Config -->
          <div class="settings-card">
            <div class="settings-card-header">
              <span class="settings-card-icon">🔧</span>
              <h3 class="settings-card-title" style="color: #fd7e14;">Webform Config</h3>
            </div>
            <p class="settings-card-description">Advanced webform configuration including handlers, elements, and submission settings.</p>
            <ul class="settings-card-features">
              <li>Advanced settings</li>
              <li>Custom handlers</li>
              <li>Element types</li>
              <li>System config</li>
            </ul>
            <a href="/dean/webform-config" class="settings-card-action" style="background: #fd7e14; color: #fff;">Advanced Config →</a>
          </div>
          
        </div>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Redirect to webform configuration (admin/webform).
   */
  public function webformConfigRedirect() {
    return new \Symfony\Component\HttpFoundation\RedirectResponse('/admin/webform');
  }

  /**
   * Redirect to email settings (SMTP configuration).
   */
  /**
   * Email settings overview page.
   */
  public function emailSettingsRedirect() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .email-settings-container {
            max-width: 1200px;
            margin: 0 auto;
          }
          
          .email-card {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
          }
          
          .email-card h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
          }
          
          .email-card-icon {
            font-size: 24px;
          }
          
          .email-card-description {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
          }
          
          .config-list {
            list-style: none;
            padding: 0;
            margin: 20px 0;
          }
          
          .config-list li {
            padding: 12px 15px;
            background: #f8f9fa;
            border-left: 4px solid #17a2b8;
            margin-bottom: 10px;
            border-radius: 4px;
          }
          
          .config-list li strong {
            color: #333;
          }
          
          .email-action-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #17a2b8;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
          }
          
          .email-action-btn:hover {
            background: #138496;
            transform: translateY(-2px);
          }
          
          .info-alert {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
            color: #0c5460;
          }
          
          .info-alert strong {
            display: block;
            margin-bottom: 8px;
          }
          
          .back-link {
            display: inline-block;
            margin-top: 30px;
            padding: 10px 20px;
            background: #6c757d;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
          }
          
          .back-link:hover {
            background: #5a6268;
            transform: translateX(-5px);
          }
        ',
      ],
      'email-settings-styles',
    ];
    
    // Get current site email configuration
    $site_config = \Drupal::config('system.site');
    $site_mail = $site_config->get('mail') ?: 'Not configured';
    $site_name = $site_config->get('name');
    
    // Check if avt_communication module exists
    $module_handler = \Drupal::service('module_handler');
    $avt_comm_enabled = $module_handler->moduleExists('avt_communication');
    
    $build['header'] = [
      '#markup' => '<div class="email-settings-container">
        <div class="dashboard-header" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; border-radius: 8px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <h1 style="margin: 0 0 10px 0; font-size: 32px;">📧 Email Configuration</h1>
          <p style="margin: 0; font-size: 16px; opacity: 0.95;">Configure SMTP settings, email templates, and notification preferences</p>
        </div>',
    ];
    
    $build['smtp_config'] = [
      '#markup' => '
        <div class="email-card">
          <h3><span class="email-card-icon">⚙️</span> SMTP Configuration</h3>
          <p class="email-card-description">Configure SMTP server settings for sending emails from the internship portal.</p>
          
          <div class="info-alert">
            <strong>Current System Mail:</strong>
            ' . $site_mail . '
          </div>
          
          <ul class="config-list">
            <li><strong>SMTP Server:</strong> Configure at <code>/admin/config/system/smtp</code> (requires SMTP module)</li>
            <li><strong>Site Email:</strong> Set at <code>/admin/config/system/site-information</code></li>
            <li><strong>Email Module:</strong> ' . ($avt_comm_enabled ? '✅ AVT Communication enabled' : '❌ AVT Communication disabled') . '</li>
            <li><strong>AVT Communication:</strong> Full email and SMS settings at <a href="/admin/config/system/avt-communication/dashboard">Communication Dashboard</a></li>
          </ul>
          
          <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/admin/config/system/site-information" class="email-action-btn">Configure Site Email →</a>
            ' . ($avt_comm_enabled ? '<a href="/admin/config/system/avt-communication/dashboard" class="email-action-btn" style="background: #28a745;">Communication Dashboard →</a>' : '') . '
          </div>
        </div>',
    ];
    
    $build['email_templates'] = [
      '#markup' => '
        <div class="email-card">
          <h3><span class="email-card-icon">📝</span> Email Templates</h3>
          <p class="email-card-description">Manage all email templates from one central location.</p>
          
          <div style="background: #d1ecf1; border: 1px solid #bee5eb; padding: 15px; border-radius: 6px; margin: 15px 0;">
            <strong>✨ New Centralized Email Template Management</strong><br>
            All email templates (Offer Letters, References, Faculty Notifications, etc.) can now be managed from a single settings page with dynamic token replacement.
          </div>
          
          <ul class="config-list">
            <li><strong>All Email Templates:</strong> <a href="/dean/email-templates">Email Template Settings</a> ⭐ New!</li>
            <li><strong>Offer Letters:</strong> <a href="/dean/offer-settings">Offer Letter Settings</a></li>
            <li><strong>Reference Approvals:</strong> <a href="/dean/reference-settings">Reference Settings</a></li>
          </ul>
          
          <div style="margin-top: 20px;">
            <a href="/dean/email-templates" class="email-action-btn" style="background: #28a745;">Manage All Email Templates →</a>
          </div>
        </div>',
    ];
    
    $build['sender_addresses'] = [
      '#markup' => '
        <div class="email-card">
          <h3><span class="email-card-icon">👤</span> Sender Addresses</h3>
          <p class="email-card-description">Configure sender names and email addresses for different email types.</p>
          
          <ul class="config-list">
            <li><strong>Default Site Email:</strong> ' . $site_mail . '</li>
            <li><strong>System Name:</strong> ' . $site_name . '</li>
            <li><strong>Reference Emails:</strong> Configured in <a href="/dean/reference-settings">Reference Settings</a></li>
            <li><strong>Offer Letter Emails:</strong> Configured in <a href="/dean/offer-settings">Offer Letter Settings</a></li>
          </ul>
          
          <div class="info-alert">
            <strong>Note:</strong> Sender addresses can be customized per notification type in their respective settings pages.
          </div>
        </div>',
    ];
    
    $build['notifications'] = [
      '#markup' => '
        <div class="email-card">
          <h3><span class="email-card-icon">🔔</span> Notification Settings</h3>
          <p class="email-card-description">System automatically sends notifications at various stages of the internship application process.</p>
          
          <ul class="config-list">
            <li><strong>Student Submissions:</strong> Confirmation emails sent on form submission</li>
            <li><strong>Faculty Notifications:</strong> Alerts when students select faculty members</li>
            <li><strong>Reference Requests:</strong> Approval emails sent to references</li>
            <li><strong>Offer Letters:</strong> Automated emails with offer letter PDFs</li>
            <li><strong>Dean Notifications:</strong> Updates on application status changes</li>
          </ul>
          
          <div class="info-alert">
            <strong>Local Development:</strong> Emails are automatically skipped on local environments (*.lndo.site, localhost) to prevent timeouts.
          </div>
        </div>',
    ];
    
    $build['back'] = [
      '#markup' => '
        <a href="/dean/settings-overview" class="back-link">← Back to Settings</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Redirect to user management (admin/people).
   */
  public function userManagementRedirect() {
    return new \Symfony\Component\HttpFoundation\RedirectResponse('/admin/people');
  }

  /**
   * System-wide overview of all offer letters across all webforms.
   */
  public function offerLettersOverview() {
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#cache'] = [
      'max-age' => 0,
      'contexts' => ['url', 'user'],
    ];
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>📄 All Offer Letters</h1>
          <p>System-wide overview of offer letters across all internship programs</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/internship-dashboard" class="btn-back">← Back to Dashboard</a>
        <a href="/dean/certificates-overview" class="btn btn-info">🎓 All Certificates</a>
      </div>',
    ];

    // Get all webforms
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $webforms = $webform_storage->loadMultiple();
    
    $database = \Drupal::database();
    $all_offers = [];

    foreach ($webforms as $webform_id => $webform) {
      // Skip template webforms
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      // Get approved submissions for this webform
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();

      foreach ($submission_ids as $submission_id) {
        $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
        $data = $submission->getData();
        
        // Only show approved applications - get from custom table
        $status = $this->getDeanDecision($submission_id);
        if ($status !== 'approved') {
          continue;
        }

        // Check if offer letter exists
        $document = $database->select('avt_internship_documents', 'd')
          ->fields('d')
          ->condition('submission_id', $submission_id)
          ->condition('document_type', 'offer_letter')
          ->execute()
          ->fetchObject();

        // Check offer tracking
        $offer = $database->select('avt_internship_offer_tracking', 'o')
          ->fields('o')
          ->condition('submission_id', $submission_id)
          ->execute()
          ->fetchObject();

        $all_offers[] = [
          'webform_id' => $webform_id,
          'webform_label' => $webform->label(),
          'submission_id' => $submission_id,
          'applicant_name' => ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''),
          'email' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
          'created' => date('M d, Y', $submission->getCreatedTime()),
          'document' => $document,
          'offer' => $offer,
        ];
      }
    }

    // Build cards grouped by webform
    $cards_html = '<div class="dean-webforms-grid">';
    
    // Group by webform
    $grouped_offers = [];
    foreach ($all_offers as $item) {
      $grouped_offers[$item['webform_id']]['label'] = $item['webform_label'];
      $grouped_offers[$item['webform_id']]['offers'][] = $item;
    }
    
    if (empty($grouped_offers)) {
      $cards_html .= '<div class="no-webforms">
        <p>📄 No approved applications with offer letters found.</p>
      </div>';
    } else {
      foreach ($grouped_offers as $webform_id => $group) {
        $total = count($group['offers']);
        $generated = 0;
        $sent = 0;
        $accepted = 0;
        
        foreach ($group['offers'] as $item) {
          if ($item['document']) {
            $generated++;
            if ($item['offer']) {
              $sent++;
              if (($item['offer']->status ?? '') === 'accepted') {
                $accepted++;
              }
            }
          }
        }
        
        $pending_badge = ($total - $generated > 0) 
          ? '<div class="pending-badge">' . ($total - $generated) . ' not generated</div>' 
          : '';
        
        $cards_html .= '
        <div class="dean-webform-card">
          <div class="webform-header">
            <h3>📋 ' . htmlspecialchars($group['label']) . '</h3>
            ' . $pending_badge . '
          </div>
          <div class="webform-stats">
            <p><strong>' . $total . '</strong> approved applications</p>
            <p><strong>' . $generated . '</strong> offer letters generated</p>
            <p><strong>' . $sent . '</strong> sent to applicants</p>
            <p class="up-to-date"><strong>' . $accepted . '</strong> accepted</p>
          </div>
          <div class="webform-actions">
            <a href="/dean/webform/' . $webform_id . '/offer_letters" class="btn btn-primary">📄 Manage Offer Letters</a>
            <a href="/dean/webform/' . $webform_id . '/applications" class="btn btn-outline-secondary">📋 View Applications</a>
          </div>
        </div>';
      }
    }
    
    $cards_html .= '</div>';

    $build['webforms_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-webforms-list']],
      'title' => ['#markup' => '<h2>🗂️ Offer Letters by Program</h2>'],
      'content' => ['#markup' => $cards_html],
    ];

    return $build;
  }

  /**
   * System-wide overview of all certificates across all webforms.
   */
  public function certificatesOverview() {
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#cache'] = [
      'max-age' => 0,
      'contexts' => ['url', 'user'],
    ];
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>🎓 All Certificates</h1>
          <p>System-wide overview of completion certificates across all internship programs</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/internship-dashboard" class="btn-back">← Back to Dashboard</a>
        <a href="/dean/offer-letters-overview" class="btn btn-info">📄 All Offer Letters</a>
      </div>',
    ];

    // Get all webforms
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $webforms = $webform_storage->loadMultiple();
    
    $database = \Drupal::database();
    $all_certificates = [];

    foreach ($webforms as $webform_id => $webform) {
      // Skip template webforms
      if (strpos($webform_id, 'template_') === 0) {
        continue;
      }
      
      // Get accepted offer submissions
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();

      foreach ($submission_ids as $submission_id) {
        // Check if they accepted the offer
        $offer = $database->select('avt_internship_offer_tracking', 'o')
          ->fields('o')
          ->condition('submission_id', $submission_id)
          ->condition('status', 'accepted')
          ->execute()
          ->fetchObject();

        if (!$offer) {
          continue;
        }

        $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
        $data = $submission->getData();

        // Check if certificate exists
        $certificate = $database->select('avt_internship_documents', 'd')
          ->fields('d')
          ->condition('submission_id', $submission_id)
          ->condition('document_type', 'certificate')
          ->execute()
          ->fetchObject();

        $all_certificates[] = [
          'webform_id' => $webform_id,
          'webform_label' => $webform->label(),
          'submission_id' => $submission_id,
          'applicant_name' => ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''),
          'email' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
          'accepted_date' => date('M d, Y', strtotime($offer->response_date)),
          'certificate' => $certificate,
        ];
      }
    }

    // Build cards
    $cards_html = '<div class="dean-webforms-grid">';
    
    // Group by webform
    $grouped_certificates = [];
    foreach ($all_certificates as $item) {
      $grouped_certificates[$item['webform_id']]['label'] = $item['webform_label'];
      $grouped_certificates[$item['webform_id']]['certificates'][] = $item;
    }
    
    if (empty($grouped_certificates)) {
      $cards_html .= '<div class="no-webforms">
        <p>🎓 No accepted offers with certificates found.</p>
      </div>';
    } else {
      foreach ($grouped_certificates as $webform_id => $group) {
        $total = count($group['certificates']);
        $generated = 0;
        
        foreach ($group['certificates'] as $item) {
          if ($item['certificate']) {
            $generated++;
          }
        }
        
        $pending_badge = ($total - $generated > 0) 
          ? '<div class="pending-badge">' . ($total - $generated) . ' pending</div>' 
          : '';
        
        $cards_html .= '
        <div class="dean-webform-card">
          <div class="webform-header">
            <h3>🎓 ' . htmlspecialchars($group['label']) . '</h3>
            ' . $pending_badge . '
          </div>
          <div class="webform-stats">
            <p><strong>' . $total . '</strong> accepted interns</p>
            <p><strong>' . $generated . '</strong> certificates generated</p>
            ' . ($generated === $total ? '<p class="up-to-date">✅ All certificates issued</p>' : '<p class="pending-text"><strong>' . ($total - $generated) . '</strong> pending</p>') . '
          </div>
          <div class="webform-actions">
            <a href="/dean/webform/' . $webform_id . '/certificates" class="btn btn-success">🎓 Manage Certificates</a>
            <a href="/dean/webform/' . $webform_id . '/applications" class="btn btn-outline-secondary">📋 View Applications</a>
          </div>
        </div>';
      }
    }
    
    $cards_html .= '</div>';

    $build['webforms_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'dean-webforms-list']],
      'title' => ['#markup' => '<h2>🗂️ Certificates by Program</h2>'],
      'content' => ['#markup' => $cards_html],
    ];

    return $build;
  }
  
  /**
   * Ranked selection view for summer internship - sorted by faculty priority.
   * 
   * @param string $webform_id
   *   The webform ID.
   * 
   * @return array
   *   Render array.
   */
  public function rankedSelectionView($webform_id) {
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $webform = Webform::load($webform_id);
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Check if this is a summer internship
    $webform_elements = $webform->getElementsDecoded();
    $internship_type = $webform_elements['internship_type']['#default_value'] ?? '';
    if ($internship_type !== 'summer_internship') {
      $this->messenger()->addWarning('Ranked selection view is only available for summer internship programs.');
      return new RedirectResponse(Url::fromRoute('avt_internship.dean_webform_applications', ['webform_id' => $webform_id])->toString());
    }
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header">
        <h1>🎯 Ranked Selection - ' . htmlspecialchars($webform->label()) . '</h1>
        <p>Candidates sorted by faculty priority ranking. Send offers to top candidates in batches.</p>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/webform/' . $webform_id . '/applications" class="btn-back">← Back to Applications</a>
        <a href="/dean/webform/' . $webform_id . '/offer_letters" class="btn btn-info">📄 Offer Letters</a>
      </div>',
    ];
    
    $build['ranked_table'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'ranked-selection-table']],
      'title' => ['#markup' => '<h2>📊 Ranked Candidates</h2>'],
      'content' => ['#markup' => $this->getRankedCandidatesTable($webform_id)],
    ];
    
    return $build;
  }
  
  /**
   * Get ranked candidates table for summer internship.
   */
  protected function getRankedCandidatesTable($webform_id) {
    try {
      $database = \Drupal::database();
      
      // Get all submissions for this webform
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $sids = $query->execute();
      
      if (empty($sids)) {
        return '<div class="no-data">
          <p>📭 No applications found for this internship program.</p>
        </div>';
      }
      
      // Load submissions and filter for accepted candidates
      $accepted_candidates = [];
      foreach ($sids as $sid) {
        $submission = \Drupal\webform\Entity\WebformSubmission::load($sid);
        if (!$submission) continue;
        
        $data = $submission->getData();
        $faculty_status = $data['faculty_review_status'] ?? '';
        // Get dean decision from custom table
        $application_status = $this->getDeanDecision($sid);
        
        // Only show accepted by faculty AND approved by dean
        if ($faculty_status === 'accept' && $application_status === 'approved') {
          // Get offer tracking info
          $offer_tracking = $database->select('avt_internship_offer_tracking', 'ot')
            ->fields('ot')
            ->condition('submission_id', $sid)
            ->execute()
            ->fetchObject();
          
          // Get priority from custom table
          $priority_result = $database->select('avt_internship_faculty_reviews', 'fr')
            ->fields('fr', ['selection_priority'])
            ->condition('submission_id', $sid)
            ->execute()
            ->fetchField();
          
          $accepted_candidates[] = [
            'submission' => $submission,
            'data' => $data,
            'offer_tracking' => $offer_tracking,
            'priority' => $priority_result ?? 999,
            'created' => $submission->getCreatedTime(),
          ];
        }
      }
      
      if (empty($accepted_candidates)) {
        return '<div class="no-data">
          <p>📭 No accepted candidates yet. Faculty members need to review and approve applications first.</p>
        </div>';
      }
      
      // Sort by priority (ASC) then by submission date (ASC)
      usort($accepted_candidates, function($a, $b) {
        if ($a['priority'] == $b['priority']) {
          return $a['created'] - $b['created'];
        }
        return $a['priority'] - $b['priority'];
      });
      
      // Build table
      $output = '
        <div class="table-responsive">
          <table class="table table-striped table-bordered ranked-selection-table">
            <thead>
              <tr>
                <th>Rank</th>
                <th>Priority</th>
                <th>Applicant Name</th>
                <th>Email</th>
                <th>Faculty Reviewer</th>
                <th>Offer Status</th>
                <th>Batch</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>';
      
      $rank = 1;
      foreach ($accepted_candidates as $candidate) {
        $submission = $candidate['submission'];
        $data = $candidate['data'];
        $offer_tracking = $candidate['offer_tracking'];
        $submission_id = $submission->id();
        
        // Get applicant info
        $applicant_name = $data['first_name'] . ' ' . $data['last_name'];
        $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, 'Unknown Applicant');
        $applicant_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: 'Not provided';
        
        // Faculty reviewer
        $faculty_reviewer = $data['faculty_reviewer'] ?? 'Unknown';
        
        // Priority badge
        $priority = $candidate['priority'];
        $priority_badge = $priority < 999 
          ? '<span class="badge bg-primary">🎯 ' . $priority . '</span>'
          : '<span class="badge bg-secondary">—</span>';
        
        // Offer status
        $lifecycle_status = $data['internship_lifecycle_status'] ?? 'not_applicable';
        $offer_status = 'Not Sent';
        $offer_badge_class = 'secondary';
        $batch_info = '—';
        
        if ($offer_tracking) {
          $batch_info = $offer_tracking->offer_batch ? '<span class="badge bg-info">Batch ' . $offer_tracking->offer_batch . '</span>' : '—';
          
          if ($offer_tracking->offer_batch) {
            $offer_status = 'Sent';
            $offer_badge_class = 'info';
            
            if ($lifecycle_status === 'offer_accepted') {
              $offer_status = 'Accepted';
              $offer_badge_class = 'success';
            } elseif ($lifecycle_status === 'offer_rejected') {
              $offer_status = 'Rejected';
              $offer_badge_class = 'danger';
            }
          }
          
          if ($offer_tracking->promoted_from_waitlist) {
            $offer_status .= ' (Promoted)';
          }
        } else {
          $offer_status = 'Waitlisted';
          $offer_badge_class = 'warning';
        }
        
        $offer_badge = '<span class="badge bg-' . $offer_badge_class . '">' . $offer_status . '</span>';
        
        // Actions
        $actions = '<a href="/dean/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View</a>';
        if (!$offer_tracking || !$offer_tracking->offer_batch) {
          $actions .= ' <a href="/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id . '" class="btn btn-sm btn-success">📧 Send Offer</a>';
        } else {
          $actions .= ' <a href="/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id . '" class="btn btn-sm btn-primary">📄 Manage Offer</a>';
        }
        
        // Rank badge
        $rank_badge = '<span class="badge bg-dark">#' . $rank . '</span>';
        
        $output .= '
          <tr>
            <td class="rank-cell">' . $rank_badge . '</td>
            <td class="priority-cell">' . $priority_badge . '</td>
            <td class="name-cell">' . htmlspecialchars($applicant_name) . '</td>
            <td class="email-cell">' . htmlspecialchars($applicant_email) . '</td>
            <td class="faculty-cell">' . htmlspecialchars($faculty_reviewer) . '</td>
            <td class="status-cell">' . $offer_badge . '</td>
            <td class="batch-cell">' . $batch_info . '</td>
            <td class="actions-cell">' . $actions . '</td>
          </tr>';
        
        $rank++;
      }
      
      $output .= '
            </tbody>
          </table>
        </div>
        
        <div class="batch-actions">
          <h3>📦 Batch Actions</h3>
          <p>Total accepted candidates: <strong>' . count($accepted_candidates) . '</strong></p>
          <div class="batch-buttons">
            <button class="btn btn-primary" onclick="alert(\'Batch send feature coming soon!\')">📧 Send First Batch (Top 6)</button>
            <button class="btn btn-secondary" onclick="alert(\'Custom batch feature coming soon!\')">📝 Custom Batch Selection</button>
          </div>
        </div>';
      
      return Markup::create($output);
      
    } catch (\Exception $e) {
      return Markup::create('<div class="error">Unable to load ranked candidates table.</div>');
    }
  }
  
  /**
   * Check if a submission is waitlisted for summer internship.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param array $data
   *   The submission data.
   * 
   * @return bool
   *   TRUE if waitlisted, FALSE otherwise.
   */
  protected function isWaitlisted($submission_id, $data) {
    $internship_type = $data['internship_type'] ?? '';
    if ($internship_type !== 'summer_internship') {
      return FALSE;
    }
    
    $faculty_status = $data['faculty_review_status'] ?? '';
    // Get dean decision from custom table
    $application_status = $this->getDeanDecision($submission_id);
    
    // Must be accepted by faculty and approved by dean
    if ($faculty_status !== 'accept' || $application_status !== 'approved') {
      return FALSE;
    }
    
    // Check if offer has been sent
    $database = \Drupal::database();
    $offer_tracking = $database->select('avt_internship_offer_tracking', 'ot')
      ->fields('ot')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchObject();
    
    // Waitlisted = Approved but no offer sent yet (offer_batch is NULL)
    return (!$offer_tracking || $offer_tracking->offer_batch === NULL);
  }
  
  /**
   * Get waitlist position for a submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return int|null
   *   The waitlist position or NULL.
   */
  protected function getWaitlistPosition($submission_id) {
    $submission = \Drupal\webform\Entity\WebformSubmission::load($submission_id);
    if (!$submission) {
      return NULL;
    }
    
    $data = $submission->getData();
    $webform_id = $submission->getWebform()->id();
    $internship_type = $data['internship_type'] ?? '';
    
    if ($internship_type !== 'summer_internship') {
      return NULL;
    }
    
    // Get priority from custom table
    $priority_result = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['selection_priority'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchField();
    $current_priority = $priority_result ?? 999;
    
    // Get all waitlisted candidates for this webform
    $database = \Drupal::database();
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    $sids = $query->execute();
    
    $waitlisted = [];
    foreach ($sids as $sid) {
      $sub = \Drupal\webform\Entity\WebformSubmission::load($sid);
      if (!$sub) continue;
      
      $sub_data = $sub->getData();
      if ($this->isWaitlisted($sid, $sub_data)) {
        $waitlisted[] = [
          'sid' => $sid,
          'priority' => $sub_data['selection_priority'] ?? 999,
          'created' => $sub->getCreatedTime(),
        ];
      }
    }
    
    // Sort by priority (ASC) then by created date (ASC)
    usort($waitlisted, function($a, $b) {
      if ($a['priority'] == $b['priority']) {
        return $a['created'] - $b['created'];
      }
      return $a['priority'] - $b['priority'];
    });
    
    // Find position
    $position = 1;
    foreach ($waitlisted as $item) {
      if ($item['sid'] == $submission_id) {
        return $position;
      }
      $position++;
    }
    
    return NULL;
  }
  
  /**
   * Get status badge for a submission (with waitlist support).
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param array $data
   *   The submission data.
   * 
   * @return string
   *   HTML for status badge.
   */
  protected function getStatusBadgeWithWaitlist($submission_id, $data) {
    $internship_type = $data['internship_type'] ?? '';
    $lifecycle_status = $data['internship_lifecycle_status'] ?? 'not_applicable';
    
    // Check for waitlist status (summer internship only)
    if ($internship_type === 'summer_internship' && $this->isWaitlisted($submission_id, $data)) {
      $position = $this->getWaitlistPosition($submission_id);
      $position_text = $position ? " (#{$position})" : '';
      return '<span class="badge bg-warning">⏳ Waitlisted' . $position_text . '</span>';
    }
    
    // Check if promoted from waitlist
    $database = \Drupal::database();
    $offer_tracking = $database->select('avt_internship_offer_tracking', 'ot')
      ->fields('ot')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchObject();
      
    if ($offer_tracking && $offer_tracking->promoted_from_waitlist) {
      $batch_text = $offer_tracking->offer_batch ? " (Batch {$offer_tracking->offer_batch})" : '';
      return '<span class="badge bg-success">🎉 Promoted' . $batch_text . '</span> ' . $this->getStandardLifecycleBadge($lifecycle_status);
    }
    
    // Add batch info for summer internship offers
    if ($internship_type === 'summer_internship' && $offer_tracking && $offer_tracking->offer_batch) {
      $batch_badge = '<span class="badge bg-info">Batch ' . $offer_tracking->offer_batch . '</span> ';
      return $batch_badge . $this->getStandardLifecycleBadge($lifecycle_status);
    }
    
    // Standard lifecycle badge
    return $this->getStandardLifecycleBadge($lifecycle_status);
  }
  
  /**
   * Get standard lifecycle status badge.
   * 
   * @param string $lifecycle_status
   *   The lifecycle status.
   * 
   * @return string
   *   HTML for badge.
   */
  protected function getStandardLifecycleBadge($lifecycle_status) {
    $badges = [
      'not_applicable' => '<span class="badge bg-secondary">N/A</span>',
      'offer_sent' => '<span class="badge bg-info">📧 Offer Sent</span>',
      'offer_accepted' => '<span class="badge bg-success">✅ Accepted</span>',
      'offer_rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
      'joined' => '<span class="badge bg-primary">🎓 Joined</span>',
      'in_progress' => '<span class="badge bg-warning">⏳ In Progress</span>',
      'completed' => '<span class="badge bg-success">✔️ Completed</span>',
      'discontinued' => '<span class="badge bg-danger">⚠️ Discontinued</span>',
    ];
    
    return $badges[$lifecycle_status] ?? '<span class="badge bg-secondary">' . htmlspecialchars($lifecycle_status) . '</span>';
  }

  /**
   * Build multi-preference review display for dean dashboard.
   *
   * @param array $faculty_reviews
   *   Reviews organized by preference number.
   * @param array $data
   *   Submission data.
   *
   * @return string
   *   HTML markup.
   */
  protected function buildMultiReviewDisplay($faculty_reviews, $data) {
    $html = '<div class="multi-preference-reviews-container">';
    
    // Get preference field values
    $preference_map = [
      1 => $data['first_preference'] ?? NULL,
      2 => $data['second_preference'] ?? NULL,
      3 => $data['third_preference'] ?? NULL,
    ];

    foreach ([1, 2, 3] as $pref_num) {
      if (empty($preference_map[$pref_num])) {
        continue; // Skip empty preferences
      }

      $topic_id = $preference_map[$pref_num];
      $pref_label = $this->getPreferenceLabel($pref_num);
      
      // Load topic details
      $topic = \Drupal\node\Entity\Node::load($topic_id);
      $topic_title = $topic ? $topic->getTitle() : 'Unknown Topic';
      
      $color_class = ['', 'preference-1-bg', 'preference-2-bg', 'preference-3-bg'][$pref_num];
      
      $html .= '<div class="preference-review-box ' . $color_class . '" style="border-left: 4px solid ' . ['', '#4CAF50', '#2196F3', '#FF9800'][$pref_num] . '; padding: 15px; margin-bottom: 15px; background: #f9f9f9; border-radius: 4px;">';
      $html .= '<h4 style="margin-top: 0;">' . $pref_label . ': ' . htmlspecialchars($topic_title) . '</h4>';
      
      if (isset($faculty_reviews[$pref_num]) && !empty($faculty_reviews[$pref_num])) {
        foreach ($faculty_reviews[$pref_num] as $review) {
          $status_badge = $this->getReviewStatusBadge($review['review_status']);
          $priority_text = $review['selection_priority'] ? " | Priority: <strong>{$review['selection_priority']}/10</strong>" : '';
          
          $html .= '<div class="review-item" style="margin: 10px 0; padding: 10px; background: white; border-radius: 4px; border: 1px solid #ddd;">';
          $html .= '<p><strong>Faculty:</strong> ' . htmlspecialchars($review['faculty_name']) . ' | <strong>Status:</strong> ' . $status_badge . $priority_text . '</p>';
          
          if (!empty($review['faculty_comments'])) {
            $html .= '<p><strong>Comments:</strong> ' . nl2br(htmlspecialchars($review['faculty_comments'])) . '</p>';
          }
          
          if (!empty($review['reviewed_at'])) {
            $html .= '<p style="font-size: 0.9em; color: #666;"><em>Reviewed: ' . date('M j, Y g:i A', $review['reviewed_at']) . '</em></p>';
          }
          $html .= '</div>';
        }
      } else {
        $html .= '<p style="color: #999; font-style: italic;">No faculty review yet for this preference.</p>';
      }
      
      $html .= '</div>';
    }
    
    $html .= '</div>';
    return $html;
  }

  /**
   * Get preference label (1st, 2nd, 3rd).
   */
  protected function getPreferenceLabel($preference_number) {
    $labels = [
      1 => '1st Preference',
      2 => '2nd Preference',
      3 => '3rd Preference',
    ];
    return $labels[$preference_number] ?? "Preference {$preference_number}";
  }

  /**
   * Get review status badge.
   */
  protected function getReviewStatusBadge($status) {
    $badges = [
      'approved' => '<span class="badge bg-success">✅ Approved</span>',
      'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
      'pending' => '<span class="badge bg-warning">⏳ Pending</span>',
      'needs_revision' => '<span class="badge bg-info">📝 Needs Revision</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
  }

  /**
   * Build compact faculty reviews display for table cell.
   * Shows ALL preferences selected by student (reviewed or not) for complete visibility.
   */
  protected function buildCompactFacultyReviews($submission_id) {
    // Load the submission to get all selected preferences
    $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
    if (!$submission) {
      return '<div style="color: #999; font-style: italic; font-size: 0.9em; padding: 8px;">Unable to load submission</div>';
    }
    
    $data = $submission->getData();
    
    // Get all preferences from submission data
    $all_preferences = [];
    if (!empty($data['first_preference'])) {
      $all_preferences[1] = $data['first_preference'];
    }
    if (!empty($data['second_preference'])) {
      $all_preferences[2] = $data['second_preference'];
    }
    if (!empty($data['third_preference'])) {
      $all_preferences[3] = $data['third_preference'];
    }
    
    if (empty($all_preferences)) {
      return '<div style="color: #999; font-style: italic; font-size: 0.9em; padding: 8px;">No preferences selected</div>';
    }
    
    // Get faculty reviews for this submission
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAllAssoc('preference_number');
    
    // Get dean reviews from faculty reviews table
    $dean_reviews = [];
    foreach ($reviews as $pref_num => $review) {
      if (!empty($review->dean_decision)) {
        $dean_reviews[$pref_num] = $review;
      }
    }
    
    // Use horizontal grid layout for better space utilization
    $output = '<div class="compact-faculty-reviews" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 12px;">';
    
    // Loop through ALL preferences (1, 2, 3) regardless of review status
    foreach ($all_preferences as $pref_num => $topic_id) {
      // Load topic info
      $topic = \Drupal\node\Entity\Node::load($topic_id);
      if (!$topic) {
        continue;
      }
      
      $topic_name = $topic->getTitle();
      $short_topic = strlen($topic_name) > 35 ? substr($topic_name, 0, 35) . '...' : $topic_name;
      $faculty_owner = $topic->getOwner();
      $faculty_name = $faculty_owner ? $faculty_owner->getDisplayName() : 'Unknown';
      
      // Faculty review status
      $review = isset($reviews[$pref_num]) ? $reviews[$pref_num] : null;
      $status_class = 'warning';
      $status_icon = '⚠️';
      $status_label = 'Not Reviewed';
      
      if ($review) {
        switch ($review->review_status) {
          case 'accept':
            $status_class = 'success';
            $status_icon = '✅';
            $status_label = 'Accepted';
            break;
          case 'reject':
            $status_class = 'danger';
            $status_icon = '❌';
            $status_label = 'Rejected';
            break;
        }
      }
      
      // Dean review status (from same faculty review record)
      $dean_status_badge = '';
      
      if ($review && !empty($review->dean_decision)) {
        $dean_icon = '';
        $dean_label = '';
        $dean_class = '';
        
        switch ($review->dean_decision) {
          case 'approved':
            $dean_icon = '✅';
            $dean_label = 'Approved';
            $dean_class = 'success';
            break;
          case 'rejected':
            $dean_icon = '❌';
            $dean_label = 'Rejected';
            $dean_class = 'danger';
            break;
          case 'waitlisted':
            $dean_icon = '⏳';
            $dean_label = 'Waitlisted';
            $dean_class = 'warning';
            break;
          case 'on_hold':
            $dean_icon = '⏸️';
            $dean_label = 'On Hold';
            $dean_class = 'secondary';
            break;
        }
        
        $dean_status_badge = '<span class="badge bg-' . $dean_class . '" style="font-size: 0.8em;" title="Dean Decision">🎓 Dean: ' . $dean_icon . ' ' . $dean_label . '</span>';
      }
      
      // Faculty priority badge
      $priority_badge = '';
      if ($review && $review->selection_priority && $review->review_status === 'accept') {
        $priority_badge = '<span class="badge bg-info" style="font-size: 0.8em;" title="Faculty Priority">Faculty Priority #' . $review->selection_priority . '</span>';
      }
      
      $border_color = $status_class === 'success' ? '#28a745' : ($status_class === 'danger' ? '#dc3545' : ($status_class === 'warning' ? '#ffc107' : '#6c757d'));
      
      $output .= '<div style="padding: 12px; border-left: 4px solid ' . $border_color . '; background: #f8f9fa; border-radius: 4px; border: 1px solid #dee2e6;">';
      
      // Preference header
      $output .= '<div style="display: flex; align-items: center; gap: 6px; margin-bottom: 8px; flex-wrap: wrap;">';
      $output .= '<span class="badge bg-info" style="font-size: 0.8em;">Pref #' . $pref_num . '</span>';
      $output .= '<span class="badge bg-' . $status_class . '" style="font-size: 0.8em;" title="Faculty Decision">' . $status_icon . ' ' . $status_label . '</span>';
      if ($priority_badge) {
        $output .= $priority_badge;
      }
      $output .= '</div>';
      
      // Dean decision (if exists)
      if ($dean_status_badge) {
        $output .= '<div style="margin-bottom: 8px;">' . $dean_status_badge . '</div>';
      }
      
      // Topic and Faculty info
      $output .= '<div style="font-size: 0.9em; color: #495057;">';
      $output .= '<div style="margin-bottom: 4px;" title="' . htmlspecialchars($topic_name) . '"><strong>📚</strong> ' . htmlspecialchars($short_topic) . '</div>';
      $output .= '<div><strong>👨‍🏫</strong> ' . htmlspecialchars($faculty_name) . '</div>';
      $output .= '</div>';
      
      $output .= '</div>';
    }
    
    $output .= '</div>';
    
    return $output;
  }

  /**
   * Get dean decision from custom table (delegates to InternshipHelper).
   */
  protected function getDeanDecision($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($submission_id);
  }

  /**
   * Get faculty review status from custom table (delegates to InternshipHelper).
   */
  protected function getFacultyReviewStatusFromTable($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getFacultyReviewStatusFromTable($submission_id);
  }

  /**
   * Get faculty review status (delegates to InternshipHelper).
   */
  protected function getFacultyReviewStatus($submission_id, $is_multi_preference = FALSE) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getFacultyReviewStatus($submission_id, $is_multi_preference);
  }

  /**
   * Check if faculty review exists (delegates to InternshipHelper).
   */
  protected function hasFacultyReview($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::hasFacultyReview($submission_id);
  }

  /**
   * Check if multi-faculty review is complete (delegates to InternshipHelper).
   */
  protected function isMultiFacultyReviewComplete($submission_id, $data) {
    return \Drupal\avt_internship\Helper\InternshipHelper::isMultiFacultyReviewComplete($submission_id, $data);
  }

  /**
   * Get comprehensive review status (delegates to InternshipHelper).
   */
  protected function getComprehensiveReviewStatus($submission_id, $data) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getComprehensiveReviewStatus($submission_id, $data);
  }

}