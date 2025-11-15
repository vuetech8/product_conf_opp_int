<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;

/**
 * Enhanced controller for internship dashboard functionality.
 */
class InternshipDashboardController extends ControllerBase {

  /**
   * Display the main dashboard based on user role.
   */
  public function dashboard() {
    $current_user = $this->currentUser();
    $user = User::load($current_user->id());
    
    // Determine which dashboard to show based on roles
    $roles = $user->getRoles();
    
    // Admin gets the most comprehensive view
    if (in_array('administrator', $roles) || in_array('internship_coordinator', $roles)) {
      return $this->adminDashboard();
    }
    // Faculty get their specific dashboard
    elseif (in_array('faculty', $roles)) {
      return $this->facultyDashboard();
    }
    // Dean SA gets overview dashboard
    elseif (in_array('dean_sa', $roles)) {
      return $this->deanDashboard();
    }
    // Students and others get student dashboard
    else {
      return $this->studentDashboard();
    }
  }

  /**
   * Admin/Coordinator comprehensive dashboard.
   */
  protected function adminDashboard() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header admin-header">
        <h1>🎓 Internship Management - Admin Dashboard</h1>
        <p>Comprehensive overview of all internship programs and applications</p>
      </div>',
    ];
    
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'admin-actions']],
      'title' => ['#markup' => '<h2>🚀 Quick Actions</h2>'],
      'buttons' => [
        '#markup' => '
        <div class="action-grid">
          <a href="/admin/content" class="action-btn primary">📄 All Applications</a>
          <a href="/admin/internship/content-types" class="action-btn secondary">🏗️ Content Types</a>
          <a href="/admin/internship/webforms" class="action-btn info">📋 Webforms</a>
          <a href="/admin/structure/webform" class="action-btn warning">⚙️ Webform Config</a>
          <a href="/admin/people" class="action-btn success">👥 User Management</a>
          <a href="/admin/internship/guide" class="action-btn outline">📖 User Guide</a>
        </div>'
      ],
    ];
    
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'statistics-section']],
      'title' => ['#markup' => '<h2>📊 System Overview</h2>'],
      'stats' => ['#markup' => $this->getAdminStatistics()],
    ];
    
    $build['recent_activity'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'recent-activity']],
      'title' => ['#markup' => '<h2>📋 Recent Applications</h2>'],
      'content' => ['#markup' => $this->getRecentApplications(10)],
    ];
    
    $build['pending_reviews'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'pending-reviews']],
      'title' => ['#markup' => '<h2>⏳ Pending Reviews</h2>'],
      'content' => ['#markup' => $this->getPendingApplications(10)],
    ];

    return $build;
  }

  /**
   * Faculty dashboard showing their topics and applications.
   */
  public function facultyDashboard() {
    $current_user = $this->currentUser();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>👨‍🏫 Faculty Dashboard</h1>
        <p>Manage your internship topics and review student applications</p>
      </div>',
    ];
    
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-actions']],
      'title' => ['#markup' => '<h2>🎯 Quick Actions</h2>'],
      'buttons' => [
        '#markup' => '
        <div class="action-grid">
          <a href="/node/add/internship_topic" class="action-btn primary">➕ Create Topic</a>
          <a href="/admin/content?title=&type=internship_topic&status=All&langcode=All" class="action-btn secondary">📋 My Topics</a>
          <a href="/admin/structure/webform/manage/year_round_internship/results/submissions" class="action-btn info">👀 Applications</a>
          <a href="/admin/content?title=&type=internship_application&status=All&langcode=All" class="action-btn success">📊 All Applications</a>
        </div>'
      ],
    ];
    
    $build['my_topics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'my-topics']],
      'title' => ['#markup' => '<h2>🎯 My Internship Topics</h2>'],
      'content' => ['#markup' => $this->getFacultyTopics($current_user->id())],
    ];
    
    $build['applications_for_me'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'applications-for-me']],
      'title' => ['#markup' => '<h2>📥 Applications Requiring My Review</h2>'],
      'content' => ['#markup' => $this->getApplicationsForFaculty($current_user->id())],
    ];
    
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-stats']],
      'title' => ['#markup' => '<h2>📈 My Statistics</h2>'],
      'stats' => ['#markup' => $this->getFacultyStatistics($current_user->id())],
    ];

    return $build;
  }

  /**
   * Student dashboard showing their applications and available opportunities.
   */
  protected function studentDashboard() {
    $current_user = $this->currentUser();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header student-header">
        <h1>🎓 Student Dashboard</h1>
        <p>Track your applications and explore internship opportunities</p>
      </div>',
    ];
    
    $build['quick_apply'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'quick-apply']],
      'title' => ['#markup' => '<h2>📝 Apply for Internships</h2>'],
      'buttons' => [
        '#markup' => '
        <div class="apply-grid">
          <a href="/form/summer-internship" class="apply-btn summer">☀️ Summer Internship</a>
          <a href="/form/year-round-internship" class="apply-btn yearround">📅 Year Round</a>
          <a href="/form/phd-visiting-student" class="apply-btn phd">🎓 Ph.D. Visiting</a>
        </div>'
      ],
    ];
    
    $build['my_applications'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'my-applications']],
      'title' => ['#markup' => '<h2>📋 My Applications</h2>'],
      'content' => ['#markup' => $this->getStudentApplications($current_user->id())],
    ];
    
    $build['available_topics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'available-topics']],
      'title' => ['#markup' => '<h2>🎯 Available Topics</h2>'],
      'content' => ['#markup' => $this->getAvailableTopics(5)],
    ];

    return $build;
  }

  /**
   * Dean SA oversight dashboard.
   */
  protected function deanDashboard() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <h1>🏛️ Dean SA Dashboard</h1>
        <p>Strategic oversight of internship programs and institutional partnerships</p>
      </div>',
    ];
    
    $build['overview_stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'overview-stats']],
      'title' => ['#markup' => '<h2>📈 Program Overview</h2>'],
      'stats' => ['#markup' => $this->getDeanStatistics()],
    ];
    
    $build['program_performance'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'program-performance']],
      'title' => ['#markup' => '<h2>🎯 Program Performance</h2>'],
      'content' => ['#markup' => $this->getProgramPerformance()],
    ];
    
    $build['approvals_needed'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'approvals-needed']],
      'title' => ['#markup' => '<h2>✅ Items Requiring Approval</h2>'],
      'content' => ['#markup' => $this->getItemsRequiringApproval()],
    ];

    return $build;
  }

  /**
   * Get admin statistics.
   */
  protected function getAdminStatistics() {
    $stats = [
      'total_applications' => $this->getNodeCount('internship_application'),
      'total_topics' => $this->getNodeCount('internship_topic'),
      'pending_applications' => $this->getApplicationsByStatus(['submitted', 'under_review']),
      'approved_applications' => $this->getApplicationsByStatus(['approved']),
      'active_internships' => $this->getApplicationsByStatus(['joined']),
      'completed_internships' => $this->getApplicationsByStatus(['completed']),
      'webform_submissions' => $this->getWebformSubmissions(),
    ];

    return '
    <div class="stats-grid admin-stats">
      <div class="stat-card primary">
        <div class="stat-number">' . $stats['total_applications'] . '</div>
        <div class="stat-label">Total Applications</div>
      </div>
      <div class="stat-card secondary">
        <div class="stat-number">' . $stats['total_topics'] . '</div>
        <div class="stat-label">Available Topics</div>
      </div>
      <div class="stat-card warning">
        <div class="stat-number">' . $stats['pending_applications'] . '</div>
        <div class="stat-label">Pending Review</div>
      </div>
      <div class="stat-card success">
        <div class="stat-number">' . $stats['approved_applications'] . '</div>
        <div class="stat-label">Approved</div>
      </div>
      <div class="stat-card info">
        <div class="stat-number">' . $stats['active_internships'] . '</div>
        <div class="stat-label">Active Internships</div>
      </div>
      <div class="stat-card dark">
        <div class="stat-number">' . $stats['completed_internships'] . '</div>
        <div class="stat-label">Completed</div>
      </div>
      <div class="stat-card accent">
        <div class="stat-number">' . $stats['webform_submissions'] . '</div>
        <div class="stat-label">Total Submissions</div>
      </div>
    </div>';
  }

  /**
   * Get recent applications.
   */
  protected function getRecentApplications($limit = 5) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_application')
      ->sort('created', 'DESC')
      ->range(0, $limit)
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>No applications found.</p>';
    }
    
    $applications = Node::loadMultiple($nids);
    $output = '<div class="recent-applications">';
    
    foreach ($applications as $application) {
      $created = date('M d, Y', $application->getCreatedTime());
      $title = $application->getTitle();
      $status = $application->hasField('field_application_status') && !$application->get('field_application_status')->isEmpty() 
        ? $application->get('field_application_status')->value 
        : 'Submitted';
      
      $output .= '
      <div class="application-item">
        <div class="app-title"><a href="/node/' . $application->id() . '">' . $title . '</a></div>
        <div class="app-meta">
          <span class="app-date">' . $created . '</span>
          <span class="app-status status-' . $status . '">' . ucwords(str_replace('_', ' ', $status)) . '</span>
        </div>
      </div>';
    }
    
    $output .= '</div>';
    return $output;
  }

  /**
   * Get pending applications.
   */
  protected function getPendingApplications($limit = 10) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_application')
      ->condition('field_application_status', ['submitted', 'under_review'], 'IN')
      ->sort('created', 'ASC')
      ->range(0, $limit)
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p class="no-items">🎉 No pending applications at this time.</p>';
    }
    
    $applications = Node::loadMultiple($nids);
    $output = '<div class="pending-applications">';
    
    foreach ($applications as $application) {
      $created = date('M d, Y', $application->getCreatedTime());
      $title = $application->getTitle();
      $status = $application->get('field_application_status')->value ?? 'submitted';
      
      $output .= '
      <div class="pending-item priority">
        <div class="pending-title"><a href="/node/' . $application->id() . '">' . $title . '</a></div>
        <div class="pending-meta">
          <span class="pending-date">Applied: ' . $created . '</span>
          <span class="pending-status">' . ucwords(str_replace('_', ' ', $status)) . '</span>
          <a href="/node/' . $application->id() . '/edit" class="review-btn">Review →</a>
        </div>
      </div>';
    }
    
    $output .= '</div>';
    return $output;
  }

  /**
   * Get faculty topics.
   */
  protected function getFacultyTopics($uid) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->sort('created', 'DESC')
      ->range(0, 10)
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>You haven\'t created any topics yet. <a href="/node/add/internship_topic">Create your first topic</a></p>';
    }
    
    $topics = Node::loadMultiple($nids);
    $output = '<div class="faculty-topics">';
    
    foreach ($topics as $topic) {
      $department = $topic->hasField('field_department') && !$topic->get('field_department')->isEmpty()
        ? $topic->get('field_department')->entity->getName()
        : 'No Department';
      
      $output .= '
      <div class="topic-item">
        <div class="topic-title"><a href="/node/' . $topic->id() . '">' . $topic->getTitle() . '</a></div>
        <div class="topic-meta">
          <span class="topic-dept">' . $department . '</span>
          <a href="/node/' . $topic->id() . '/edit" class="edit-link">Edit</a>
        </div>
      </div>';
    }
    
    $output .= '</div>';
    return $output;
  }

  /**
   * Get applications for faculty review.
   */
  protected function getApplicationsForFaculty($uid) {
    // This would need to be refined based on actual field structure
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_application')
      ->condition('field_application_status', ['submitted', 'under_review'], 'IN')
      ->sort('created', 'ASC')
      ->range(0, 10)
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>No applications requiring your review at this time.</p>';
    }
    
    return '<p>' . count($nids) . ' applications need your review. <a href="/admin/content?type=internship_application">View all applications</a></p>';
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
        <div class="stat-num">' . $topics_count . '</div>
        <div class="stat-desc">My Topics</div>
      </div>
      <div class="stat-item">
        <div class="stat-num">' . $total_applications . '</div>
        <div class="stat-desc">Total Applications</div>
      </div>
    </div>';
  }

  /**
   * Get student applications.
   */
  protected function getStudentApplications($uid) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_application')
      ->condition('uid', $uid)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>You haven\'t submitted any applications yet. Use the links above to apply!</p>';
    }
    
    $applications = Node::loadMultiple($nids);
    $output = '<div class="student-applications">';
    
    foreach ($applications as $application) {
      $status = $application->hasField('field_application_status') && !$application->get('field_application_status')->isEmpty()
        ? $application->get('field_application_status')->value
        : 'submitted';
      $created = date('M d, Y', $application->getCreatedTime());
      
      $output .= '
      <div class="app-card">
        <div class="app-title">' . $application->getTitle() . '</div>
        <div class="app-details">
          <span class="app-date">Applied: ' . $created . '</span>
          <span class="app-status status-' . $status . '">' . ucwords(str_replace('_', ' ', $status)) . '</span>
        </div>
      </div>';
    }
    
    $output .= '</div>';
    return $output;
  }

  /**
   * Get available topics.
   */
  protected function getAvailableTopics($limit = 5) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->range(0, $limit)
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>No topics available currently. Please check back later.</p>';
    }
    
    $topics = Node::loadMultiple($nids);
    $output = '<div class="available-topics">';
    
    foreach ($topics as $topic) {
      $department = $topic->hasField('field_department') && !$topic->get('field_department')->isEmpty()
        ? $topic->get('field_department')->entity->getName()
        : 'General';
      
      $output .= '
      <div class="topic-card">
        <div class="topic-title"><a href="/node/' . $topic->id() . '">' . $topic->getTitle() . '</a></div>
        <div class="topic-dept">' . $department . '</div>
      </div>';
    }
    
    $output .= '<p><a href="/internship/topics">View all available topics →</a></p>';
    $output .= '</div>';
    return $output;
  }

  /**
   * Get dean statistics.
   */
  protected function getDeanStatistics() {
    $stats = [
      'total_programs' => 3, // Summer, Year Round, PhD
      'total_applications' => $this->getNodeCount('internship_application'),
      'total_topics' => $this->getNodeCount('internship_topic'),
      'active_internships' => $this->getApplicationsByStatus(['joined']),
    ];

    return '
    <div class="dean-stats">
      <div class="dean-stat">
        <h3>' . $stats['total_programs'] . '</h3>
        <p>Active Programs</p>
      </div>
      <div class="dean-stat">
        <h3>' . $stats['total_applications'] . '</h3>
        <p>Total Applications</p>
      </div>
      <div class="dean-stat">
        <h3>' . $stats['total_topics'] . '</h3>
        <p>Research Topics</p>
      </div>
      <div class="dean-stat">
        <h3>' . $stats['active_internships'] . '</h3>
        <p>Active Internships</p>
      </div>
    </div>';
  }

  /**
   * Get program performance metrics.
   */
  protected function getProgramPerformance() {
    return '
    <div class="program-performance">
      <div class="performance-item">
        <h4>Summer Program</h4>
        <p>Applications: ' . $this->getWebformSubmissionCount('summer_internship') . '</p>
      </div>
      <div class="performance-item">
        <h4>Year Round Program</h4>
        <p>Applications: ' . $this->getWebformSubmissionCount('year_round_internship') . '</p>
      </div>
      <div class="performance-item">
        <h4>PhD Visiting Program</h4>
        <p>Applications: ' . $this->getWebformSubmissionCount('phd_visiting_student') . '</p>
      </div>
    </div>';
  }

  /**
   * Get items requiring approval.
   */
  protected function getItemsRequiringApproval() {
    $pending_count = $this->getApplicationsByStatus(['under_review']);
    
    return '
    <div class="approval-items">
      <div class="approval-item">
        <span class="approval-count">' . $pending_count . '</span>
        <span class="approval-desc">Applications Under Review</span>
        <a href="/admin/content?type=internship_application&field_application_status=under_review" class="approval-link">Review →</a>
      </div>
    </div>';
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
   * Helper: Get applications by status.
   */
  protected function getApplicationsByStatus($statuses) {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_application')
        ->condition('field_application_status', $statuses, 'IN')
        ->accessCheck(FALSE);
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Helper: Get total webform submissions.
   */
  protected function getWebformSubmissions() {
    try {
      $webforms = ['summer_internship', 'year_round_internship', 'phd_visiting_student'];
      $total = 0;
      
      foreach ($webforms as $webform_id) {
        $total += $this->getWebformSubmissionCount($webform_id);
      }
      
      return $total;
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

}