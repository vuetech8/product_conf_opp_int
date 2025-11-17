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
          <a href="/admin/internship/assignments/application_for_year_round" class="action-btn secondary">👥 Assign Year Round</a>
          <a href="/admin/internship/assignments/application_for_iist_summer_inte" class="action-btn info">☀️ Assign Summer</a>
          <a href="/admin/internship/assignments/application_for_phd_visiting" class="action-btn warning">🎓 Assign PhD</a>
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
          <a href="/faculty/webforms" class="action-btn info">👀 Applications</a>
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
      'title' => ['#markup' => '<h2>📥 Application Access</h2>'],
      'content' => ['#markup' => $this->getApplicationAccessInfo($current_user->id())],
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
          <a href="/form/application-for-iist-summer-inte" class="apply-btn summer">☀️ Summer Internship</a>
          <a href="/form/application-for-year-round" class="apply-btn yearround">📅 Year Round</a>
          <a href="/form/application-for-phd-visiting" class="apply-btn phd">🎓 Ph.D. Visiting</a>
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
      'total_applications' => $this->getWebformSubmissionsCount(), // Use count method instead
      'total_topics' => $this->getNodeCount('internship_topic'),
      'webform_submissions' => $this->getWebformSubmissionsCount(),
      'active_topics' => $this->getActiveTopics(),
    ];

    return '
    <div class="stats-grid admin-stats">
      <div class="stat-card primary">
        <div class="stat-number">' . $stats['total_applications'] . '</div>
        <div class="stat-label">Total Applications (Webforms)</div>
      </div>
      <div class="stat-card secondary">
        <div class="stat-number">' . $stats['total_topics'] . '</div>
        <div class="stat-label">Available Topics</div>
      </div>
      <div class="stat-card success">
        <div class="stat-number">' . $stats['active_topics'] . '</div>
        <div class="stat-label">Active Topics</div>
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
    // Since we're using webforms instead of content type, get webform submissions
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->sort('created', 'DESC')
        ->range(0, $limit)
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<p>No applications found.</p>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      $output = '<div class="recent-applications">';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y', $submission->getCreatedTime());
        $webform_id = $submission->getWebform()->id();
        $webform_title = $submission->getWebform()->label();
        $submission_id = $submission->id();
        
        // Get submission data to extract applicant name if available
        $data = $submission->getData();
        $applicant_name = 'Unknown Applicant';
        
        // Try to extract name from various possible fields
        if (isset($data['name'])) {
          $applicant_name = $data['name'];
        } elseif (isset($data['full_name'])) {
          $applicant_name = $data['full_name'];
        } elseif (isset($data['first_name']) && isset($data['last_name'])) {
          $applicant_name = $data['first_name'] . ' ' . $data['last_name'];
        }
        
        $output .= '
        <div class="application-item">
          <div class="app-title"><a href="/admin/structure/webform/manage/' . $webform_id . '/submission/' . $submission_id . '">' . $applicant_name . ' - ' . $webform_title . '</a></div>
          <div class="app-meta">
            <span class="app-date">' . $created . '</span>
            <span class="app-status status-submitted">Submitted</span>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p>Unable to load recent applications.</p>';
    }
  }

  /**
   * Get pending applications.
   */
  protected function getPendingApplications($limit = 10) {
    // Use webform submissions instead of content type
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('uid', 0) // Unassigned submissions (our new assignment system)
        ->sort('created', 'ASC')
        ->range(0, $limit)
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<p class="no-items">🎉 No pending applications at this time.</p>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      $output = '<div class="pending-applications">';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y', $submission->getCreatedTime());
        $webform_title = $submission->getWebform()->label();
        $submission_id = $submission->id();
        
        $output .= '
        <div class="pending-item priority">
          <div class="pending-title"><a href="/faculty/submission/' . $submission_id . '">' . $webform_title . ' #' . $submission_id . '</a></div>
          <div class="pending-meta">
            <span class="pending-date">Applied: ' . $created . '</span>
            <span class="pending-status">Unassigned</span>
            <a href="/admin/internship/assignments/' . $submission->getWebform()->id() . '" class="review-btn">Assign →</a>
            <form method="post" action="/admin/internship/assign-submission" style="display: inline-block; margin-left: 10px;">
              <input type="hidden" name="submission_id" value="' . $submission_id . '" />
              <select name="faculty_uid" required style="margin-right: 5px;">
                <option value="">Quick Assign...</option>
                <option value="10">test_faculty</option>
                <option value="7">summerfaculty</option>
                <option value="8">yearroundfaculty</option>
                <option value="9">phdfaculty</option>
              </select>
              <button type="submit" class="btn btn-xs">Assign</button>
            </form>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p class="no-items">Unable to load pending applications.</p>';
    }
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
   * Get application access information for faculty.
   */
  protected function getApplicationAccessInfo($uid) {
    $current_user = $this->currentUser();
    $accessible_forms = 0;
    
    // Get all webforms and check access dynamically, but filter for internship-related ones
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($webforms as $webform_id => $webform) {
      if ($this->isInternshipRelatedWebform($webform_id, $webform) && 
          $webform->access('submission_view_any', $current_user)) {
        $accessible_forms++;
      }
    }
    
    if ($accessible_forms > 0) {
      return '<p><strong>' . $accessible_forms . '</strong> webform(s) available for you to access. <a href="/faculty/webforms">View accessible webforms →</a></p>
      <div class="access-info">
        <h4>📋 Access Model:</h4>
        <ul>
          <li>✅ View webforms based on your permissions</li>
          <li>✅ Access granted via webform configuration</li>
          <li>✅ No custom assignment needed</li>
        </ul>
      </div>';
    } else {
      return '<p>No webforms configured for faculty access yet. <a href="/admin/structure/webform">Configure webform permissions →</a></p>
      <div class="access-help">
        <h4>🔧 Setup Required:</h4>
        <ul>
          <li>Configure webform access permissions</li>
          <li>Enable faculty role access to specific webforms</li>
          <li>Set field-level permissions as needed</li>
        </ul>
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
    // Check webform submissions submitted by this user
    try {
      // First check if user has submitted any webforms when logged in
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('uid', $uid)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<p>You haven\'t submitted any applications yet. Use the links above to apply!</p>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      $output = '<div class="student-applications">';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y', $submission->getCreatedTime());
        $webform_title = $submission->getWebform()->label();
        $submission_id = $submission->id();
        
        // Check if assigned (uid > 0 means assigned)
        $assigned_uid = $submission->getOwnerId();
        $status = ($assigned_uid > 0) ? 'Under Review' : 'Submitted';
        
        $output .= '
        <div class="app-card">
          <div class="app-title">' . $webform_title . ' (#' . $submission_id . ')</div>
          <div class="app-details">
            <span class="app-date">Applied: ' . $created . '</span>
            <span class="app-status status-' . strtolower(str_replace(' ', '_', $status)) . '">' . $status . '</span>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p>Unable to load your applications. Please try again later.</p>';
    }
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
    // Count only internship-related webforms dynamically
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $total_programs = 0;
    
    foreach ($webforms as $webform_id => $webform) {
      if ($this->isInternshipRelatedWebform($webform_id, $webform)) {
        $total_programs++;
      }
    }
    
    $stats = [
      'total_programs' => $total_programs,
      'total_applications' => $this->getWebformSubmissionsCount(),
      'total_topics' => $this->getNodeCount('internship_topic'),
      'active_assignments' => $this->getAssignedSubmissions(),
    ];

    return '
    <div class="dean-stats">
      <div class="dean-stat">
        <h3>' . $stats['total_programs'] . '</h3>
        <p>Available Webforms</p>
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
        <h3>' . $stats['active_assignments'] . '</h3>
        <p>Assigned Applications</p>
      </div>
    </div>';
  }

  /**
   * Get program performance metrics.
   */
  protected function getProgramPerformance() {
    $output = '<div class="program-performance">';
    
    // Get only internship-related webforms and show their performance
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($webforms as $webform_id => $webform) {
      if ($this->isInternshipRelatedWebform($webform_id, $webform)) {
        $submission_count = $this->getWebformSubmissionCount($webform_id);
        $webform_title = $webform->label();
        
        $output .= '
        <div class="performance-item">
          <h4>' . $webform_title . '</h4>
          <p>Applications: ' . $submission_count . '</p>
        </div>';
      }
    }
    
    if ($output === '<div class="program-performance">') {
      $output .= '<p>No internship webforms available.</p>';
    }
    
    $output .= '</div>';
    return $output;
  }

  /**
   * Get items requiring approval.
   */
  protected function getItemsRequiringApproval() {
    $unassigned_count = $this->getUnassignedSubmissions();
    
    return '
    <div class="approval-items">
      <div class="approval-item">
        <span class="approval-count">' . $unassigned_count . '</span>
        <span class="approval-desc">Unassigned Applications</span>
        <a href="/admin/internship/assignments/application_for_year_round" class="approval-link">Assign →</a>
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
   * @deprecated - No longer used since we don't use internship_application content type
   */
  protected function getApplicationsByStatus($statuses) {
    return 0; // Content type not used
  }

  /**
   * Helper: Get active topics count.
   */
  protected function getActiveTopics() {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_topic')
        ->condition('status', 1)
        ->accessCheck(FALSE);
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Helper: Get assigned submissions count.
   */
  protected function getAssignedSubmissions() {
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('uid', 0, '>')
        ->accessCheck(FALSE);
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Helper: Get unassigned submissions count.
   */
  protected function getUnassignedSubmissions() {
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('uid', 0)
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
    $current_user = $this->currentUser();
    $faculty_uid = $current_user->id();
    
    // Debug logging
    \Drupal::logger('avt_internship')->notice('getWebformSubmissions called for user ID: @uid', [
      '@uid' => $faculty_uid,
    ]);
    
    try {
      $webforms = ['application_for_iist_summer_inte', 'application_for_year_round', 'application_for_phd_visiting'];
      $output = '<div class="webform-submissions-list">';
      
      foreach ($webforms as $webform_id) {
        // Get only submissions assigned to this faculty member
        $submissions = $this->getFacultyAccessibleSubmissions($webform_id, $faculty_uid, 5);
        if (!empty($submissions)) {
          $webform = Webform::load($webform_id);
          $webform_title = $webform ? $webform->label() : $webform_id;
          
          \Drupal::logger('avt_internship')->notice('Found @count submissions for webform @webform_id', [
            '@count' => count($submissions),
            '@webform_id' => $webform_id,
          ]);
          
          $output .= '<div class="webform-group">
            <h3>' . $webform_title . '</h3>
            <div class="submissions-list">';
          
          foreach ($submissions as $submission) {
            $created = date('M d, Y', $submission->getCreatedTime());
            $submission_id = $submission->id();
            $data = $submission->getData();
            
            // Extract applicant name
            $name = 'Unknown Applicant';
            if (isset($data['name'])) {
              $name = $data['name'];
            } elseif (isset($data['full_name'])) {
              $name = $data['full_name'];
            } elseif (isset($data['first_name']) && isset($data['last_name'])) {
              $name = $data['first_name'] . ' ' . $data['last_name'];
            }
            
            $output .= '<div class="submission-item">
              <div class="submission-info">
                <strong>' . $name . '</strong> (#' . $submission_id . ')
                <span class="submission-date">' . $created . '</span>
              </div>
              <div class="submission-actions">
                <a href="/faculty/submission/' . $submission_id . '" class="btn btn-sm">View Details</a>
              </div>
            </div>';
          }
          
          $output .= '</div>
            <p><a href="/faculty/submissions/' . $webform_id . '">View all ' . $webform_title . ' submissions assigned to me</a></p>
          </div>';
        }
      }
      
      if ($output === '<div class="webform-submissions-list">') {
        $output = '<p>No webform submissions assigned to you yet.</p>';
      } else {
        $output .= '</div>';
      }
      
      return $output;
    }
    catch (\Exception $e) {
      return '<p>Unable to load webform submissions.</p>';
    }
  }

  /**
   * Helper: Get faculty accessible submissions (only assigned to them).
   */
  protected function getFacultyAccessibleSubmissions($webform_id, $faculty_uid, $limit = 10) {
    try {
      // Debug logging
      \Drupal::logger('avt_internship')->notice('getFacultyAccessibleSubmissions called with webform_id: @webform_id, faculty_uid: @faculty_uid', [
        '@webform_id' => $webform_id,
        '@faculty_uid' => $faculty_uid,
      ]);
      
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->condition('uid', $faculty_uid) // Only submissions assigned to this faculty
        ->sort('created', 'DESC')
        ->range(0, $limit)
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      \Drupal::logger('avt_internship')->notice('Found submission IDs: @ids', [
        '@ids' => implode(', ', $submission_ids),
      ]);
      
      if (!empty($submission_ids)) {
        return \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      }
      
      return [];
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error in getFacultyAccessibleSubmissions: @error', [
        '@error' => $e->getMessage(),
      ]);
      return [];
    }
  }

  /**
   * Helper: Get total webform submissions count.
   */
  protected function getWebformSubmissionsCount() {
    try {
      // Get only internship-related webforms dynamically
      $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
      $total = 0;
      
      foreach ($webforms as $webform_id => $webform) {
        if ($this->isInternshipRelatedWebform($webform_id, $webform)) {
          $total += $this->getWebformSubmissionCount($webform_id);
        }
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

  /**
   * Faculty assignments page - simple version.
   */
  public function facultyAssignments() {
    $current_user = $this->currentUser();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>📊 My Assignments</h1>
        <p>Review webform submissions assigned to you</p>
      </div>',
    ];
    
    $build['assignments'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-assignments']],
      'title' => ['#markup' => '<h2>📋 Assigned Submissions</h2>'],
      'content' => ['#markup' => $this->getFacultyAssignments($current_user->id())],
    ];
    
      $build['links'] = [
        '#markup' => '
        <div class="assignment-links">
          <a href="/faculty/webforms" class="btn btn-primary">View All Webforms</a>
          <a href="/faculty/internship-dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>',
      ];    return $build;
  }

  /**
   * Get faculty assignments in a simple format.
   */
  protected function getFacultyAssignments($uid) {
    try {
      // Get submissions assigned to this faculty member (uid field)
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('uid', $uid)
        ->sort('created', 'DESC')
        ->range(0, 20)
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<p class="no-assignments">📝 No submissions assigned to you yet.</p>
        <div class="assignment-help">
          <h4>How assignments work:</h4>
          <ul>
            <li>Admin assigns webform submissions to faculty for review</li>
            <li>Assigned submissions will appear here</li>
            <li>You can then review and provide feedback</li>
          </ul>
          <p><a href="/admin/reports/webform">View webform submissions →</a></p>
        </div>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      $output = '<div class="faculty-assignments-list">';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $webform = $submission->getWebform();
        $webform_title = $webform->label();
        $submission_id = $submission->id();
        
        // Get submission data for student info
        $data = $submission->getData();
        $student_name = 'Unknown Student';
        
        if (isset($data['name'])) {
          $student_name = $data['name'];
        } elseif (isset($data['full_name'])) {
          $student_name = $data['full_name'];
        } elseif (isset($data['first_name']) && isset($data['last_name'])) {
          $student_name = $data['first_name'] . ' ' . $data['last_name'];
        }
        
        $output .= '
        <div class="assignment-item">
          <div class="assignment-header">
            <h4><a href="/faculty/submission/' . $submission_id . '">' . $webform_title . ' - ' . $student_name . '</a></h4>
            <span class="assignment-date">' . $created . '</span>
          </div>
          <div class="assignment-meta">
            <span class="submission-id">ID: #' . $submission_id . '</span>
            <span class="webform-type">' . $webform_title . '</span>
          </div>
          <div class="assignment-actions">
            <a href="/faculty/submission/' . $submission_id . '" class="btn btn-sm btn-primary">Review Submission</a>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p class="error">Unable to load assignments. Please contact administrator.</p>';
    }
  }

  /**
   * Faculty webforms page showing webforms they have access to.
   */
  public function facultyWebforms() {
    $current_user = $this->currentUser();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>📋 My Webforms</h1>
        <p>Access webforms you have permission to view and manage</p>
      </div>',
    ];
    
    $build['webforms_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-webforms-list']],
      'title' => ['#markup' => '<h2>� Available Webforms</h2>'],
      'content' => ['#markup' => $this->getFacultyAccessibleWebforms()],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="faculty-links">
        <a href="/faculty/internship-dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        <a href="/admin/structure/webform" class="btn btn-outline-info">Manage All Webforms</a>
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
    
    // Load all webforms and filter for internship-related ones only
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($webforms as $webform_id => $webform) {
      // First check if it's internship-related
      if (!$this->isInternshipRelatedWebform($webform_id, $webform)) {
        continue;
      }
      
      // Then check if faculty has access to this webform
      $access = $webform->access('submission_view_any', $current_user);
      
      if ($access) {
        $webform_title = $webform->label();
        $submission_count = $this->getWebformSubmissionCount($webform_id);
        
        // Get icon based on webform title or ID
        $icon = $this->getWebformIcon($webform_title, $webform_id);
        
        $output .= '
        <div class="faculty-webform-card">
          <div class="webform-header">
            <div class="webform-icon">' . $icon . '</div>
            <h3 class="webform-title">' . $webform_title . '</h3>
          </div>
          <div class="webform-stats">
            <span class="submission-count">' . $submission_count . ' submissions</span>
          </div>
          <div class="webform-actions">
            <a href="/faculty/webform/' . $webform_id . '/submissions" class="btn btn-primary">📊 View Submissions</a>
            <a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-success">✅ Review Applications</a>
          </div>
          <div class="webform-description">
            <p><strong>📊 View Submissions:</strong> Uses native webform table view with sorting, filtering, and export</p>
            <p><strong>✅ Review Applications:</strong> Faculty review interface for decision making</p>
            <p><strong>Native Views:</strong> All webform views rendered directly in faculty interface</p>
          </div>
        </div>';
      }
    }
    
    if ($output === '<div class="faculty-webforms-grid">') {
      $output = '<div class="no-webforms">
        <p>You don\'t have access to any webforms yet.</p>
        <p><strong>To get access:</strong></p>
        <ul>
          <li>Contact the administrator to configure webform permissions</li>
          <li>Ensure you have the proper faculty role assigned</li>
          <li>Check webform access settings for each form</li>
        </ul>
        <a href="/admin/structure/webform" class="btn btn-outline-info">View All Webforms</a>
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
   * Check if a webform is internship-related.
   */
  protected function isInternshipRelatedWebform($webform_id, $webform) {
    // Exclude template webforms (they start with 'template_')
    if (strpos($webform_id, 'template_') === 0) {
      return false;
    }
    
    // Check if webform has specific access settings for faculty
    $current_user = \Drupal::currentUser();
    $access_rules = $webform->getAccessRules();
    
    // If no specific view_any access is configured, don't show it
    if (empty($access_rules['view_any']['roles']) && 
        empty($access_rules['view_any']['users']) && 
        empty($access_rules['view_any']['permissions'])) {
      return false;
    }
    
    // Check if current user has specific access to this webform
    return $webform->access('submission_view_any', $current_user);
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
   * Faculty webform submissions view - custom submissions interface.
   * @deprecated Use facultyWebformSubmissionsRedirect() instead to leverage native webform table
   */
  public function facultyWebformSubmissions($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Check access to this webform
    if (!$this->isInternshipRelatedWebform($webform_id, $webform)) {
      throw new AccessDeniedHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>📊 Submissions: ' . $webform->label() . '</h1>
        <p>View and analyze all submitted applications</p>
      </div>',
    ];
    
    // Summary statistics
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'submissions-statistics']],
      'title' => ['#markup' => '<h2>📈 Submission Statistics</h2>'],
      'content' => ['#markup' => $this->getSubmissionStatistics($webform_id)],
    ];
    
    // Submissions table
    $build['submissions_table'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'submissions-table']],
      'title' => ['#markup' => '<h2>📋 All Submissions</h2>'],
      'content' => ['#markup' => $this->getSubmissionsTable($webform_id)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="faculty-links">
        <a href="/faculty/webforms" class="btn btn-secondary">← Back to My Webforms</a>
        <a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-success">Review Applications</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Get submission statistics for a webform.
   */
  protected function getSubmissionStatistics($webform_id) {
    try {
      // Get all submissions
      $total_query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $total_count = $total_query->count()->execute();
      
      if ($total_count == 0) {
        return '<div class="no-statistics">
          <p>📝 No submissions yet for this webform.</p>
        </div>';
      }
      
      // Get submissions with review status
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadByProperties(['webform_id' => $webform_id]);
      
      $stats = [
        'total' => $total_count,
        'pending' => 0,
        'approved' => 0,
        'rejected' => 0,
        'needs_revision' => 0
      ];
      
      foreach ($submissions as $submission) {
        $data = $submission->getData();
        $status = $data['faculty_review_status'] ?? 'pending';
        
        switch ($status) {
          case 'approved':
            $stats['approved']++;
            break;
          case 'rejected':
            $stats['rejected']++;
            break;
          case 'needs_revision':
            $stats['needs_revision']++;
            break;
          default:
            $stats['pending']++;
        }
      }
      
      $output = '
      <div class="statistics-grid">
        <div class="stat-card total">
          <div class="stat-number">' . $stats['total'] . '</div>
          <div class="stat-label">Total Submissions</div>
        </div>
        <div class="stat-card pending">
          <div class="stat-number">' . $stats['pending'] . '</div>
          <div class="stat-label">⏳ Pending Review</div>
        </div>
        <div class="stat-card approved">
          <div class="stat-number">' . $stats['approved'] . '</div>
          <div class="stat-label">✅ Approved</div>
        </div>
        <div class="stat-card rejected">
          <div class="stat-number">' . $stats['rejected'] . '</div>
          <div class="stat-label">❌ Rejected</div>
        </div>
        <div class="stat-card revision">
          <div class="stat-number">' . $stats['needs_revision'] . '</div>
          <div class="stat-label">📝 Needs Revision</div>
        </div>
      </div>';
      
      return $output;
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load submission statistics.</div>';
    }
  }

  /**
   * Get submissions table for faculty view.
   */
  protected function getSubmissionsTable($webform_id) {
    try {
      // Get all submissions for this webform
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<div class="no-submissions">
          <p>📝 No submissions found for this webform.</p>
        </div>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      $output = '
      <div class="submissions-table-wrapper">
        <table class="submissions-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Applicant</th>
              <th>Email</th>
              <th>Submitted</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($submissions as $submission) {
        $submission_id = $submission->id();
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $data = $submission->getData();
        
        // Get applicant info
        $applicant_name = $data['name'] ?? $data['full_name'] ?? 'Unknown';
        if (isset($data['first_name']) && isset($data['last_name']) && empty($applicant_name)) {
          $applicant_name = $data['first_name'] . ' ' . $data['last_name'];
        }
        
        $applicant_email = $data['email'] ?? $data['email_address'] ?? 'Not provided';
        
        // Get review status
        $faculty_review_status = $data['faculty_review_status'] ?? 'pending';
        
        $status_badge = '';
        $row_class = '';
        switch ($faculty_review_status) {
          case 'approved':
            $status_badge = '<span class="status-badge approved">✅ Approved</span>';
            $row_class = 'row-approved';
            break;
          case 'rejected':
            $status_badge = '<span class="status-badge rejected">❌ Rejected</span>';
            $row_class = 'row-rejected';
            break;
          case 'needs_revision':
            $status_badge = '<span class="status-badge revision">📝 Needs Revision</span>';
            $row_class = 'row-revision';
            break;
          default:
            $status_badge = '<span class="status-badge pending">⏳ Pending</span>';
            $row_class = 'row-pending';
        }
        
        $output .= '
        <tr class="' . $row_class . '">
          <td>#' . $submission_id . '</td>
          <td>' . htmlspecialchars($applicant_name) . '</td>
          <td>' . htmlspecialchars($applicant_email) . '</td>
          <td>' . $created . '</td>
          <td>' . $status_badge . '</td>
          <td class="actions-cell">
            <a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-primary">📝 Review</a>
          </td>
        </tr>';
      }
      
      $output .= '
          </tbody>
        </table>
      </div>';
      
      return $output;
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load submissions table.</div>';
    }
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
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>📋 Review Applications: ' . $webform->label() . '</h1>
        <p>Review submitted applications and add faculty comments</p>
      </div>',
    ];
    
    // Statistics summary
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'applications-statistics']],
      'title' => ['#markup' => '<h2>📈 Application Statistics</h2>'],
      'content' => ['#markup' => $this->getApplicationsStatistics($webform_id)],
    ];
    
    $build['applications_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-applications-table']],
      'title' => ['#markup' => '<h2>� Submitted Applications</h2>'],
      'content' => ['#markup' => $this->getFacultyApplicationsTable($webform_id)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="faculty-links">
        <a href="/faculty/webforms" class="btn btn-secondary">← Back to My Webforms</a>
        <a href="/admin/webform/manage/' . $webform_id . '/results/submissions" class="btn btn-outline-info">Admin View</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Get application statistics for faculty applications page.
   */
  protected function getApplicationsStatistics($webform_id) {
    try {
      // Get all submissions for this webform
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE);
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<div class="no-statistics">
          <p>📊 No applications submitted yet.</p>
        </div>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      // Count by status
      $stats = [
        'total' => count($submissions),
        'pending' => 0,
        'recommended' => 0,
        'not_recommended' => 0,
        'under_review' => 0,
      ];
      
      foreach ($submissions as $submission) {
        $data = $submission->getData();
        $status = $data['faculty_review_status'] ?? 'pending';
        
        switch ($status) {
          case 'recommended':
            $stats['recommended']++;
            break;
          case 'not_recommended':
            $stats['not_recommended']++;
            break;
          case 'under_review':
            $stats['under_review']++;
            break;
          default:
            $stats['pending']++;
        }
      }
      
      // Calculate reviewed applications (non-pending)
      $stats['reviewed'] = $stats['recommended'] + $stats['not_recommended'] + $stats['under_review'];
      
      return '
      <div class="applications-stats-grid">
        <div class="stat-card total">
          <div class="stat-icon">📊</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['total'] . '</div>
            <div class="stat-label">Total Applications</div>
          </div>
        </div>
        <div class="stat-card reviewed">
          <div class="stat-icon">📋</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['total'] . '/' . $stats['reviewed'] . '</div>
            <div class="stat-label">Total/Reviewed</div>
          </div>
        </div>
        <div class="stat-card recommended">
          <div class="stat-icon">✅</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['recommended'] . '</div>
            <div class="stat-label">Recommended</div>
          </div>
        </div>
        <div class="stat-card not-recommended">
          <div class="stat-icon">❌</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['not_recommended'] . '</div>
            <div class="stat-label">Not Recommended</div>
          </div>
        </div>
        <div class="stat-card under-review">
          <div class="stat-icon">👀</div>
          <div class="stat-content">
            <div class="stat-number">' . $stats['under_review'] . '</div>
            <div class="stat-label">Under Review</div>
          </div>
        </div>
      </div>';
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load application statistics.</div>';
    }
  }

  /**
   * Get faculty applications in table format for better space efficiency.
   */
  protected function getFacultyApplicationsTable($webform_id) {
    try {
      // Get all submissions for this webform
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<div class="no-applications">
          <p>📝 No applications submitted yet for this webform.</p>
          <p>Applications will appear here when students submit them.</p>
        </div>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      $output = '
      <div class="applications-table-wrapper">
        <table class="applications-table table table-striped">
          <thead>
            <tr>
              <th>ID</th>
              <th>Applicant Name</th>
              <th>Email</th>
              <th>Submitted</th>
              <th>Status</th>
              <th>Last Review</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y', $submission->getCreatedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Get applicant info
        $applicant_name = 'Unknown Applicant';
        $applicant_email = 'Not provided';
        
        if (isset($data['name'])) {
          $applicant_name = $data['name'];
        } elseif (isset($data['full_name'])) {
          $applicant_name = $data['full_name'];
        } elseif (isset($data['first_name']) && isset($data['last_name'])) {
          $applicant_name = $data['first_name'] . ' ' . $data['last_name'];
        }
        
        if (isset($data['email'])) {
          $applicant_email = $data['email'];
        } elseif (isset($data['email_address'])) {
          $applicant_email = $data['email_address'];
        }
        
        // Get faculty review status
        $faculty_review_status = $data['faculty_review_status'] ?? 'pending';
        $faculty_comments = $data['faculty_comments'] ?? '';
        $last_review = $data['faculty_review_date'] ?? 'Not reviewed';
        
        $status_badge = '';
        $row_class = '';
        switch ($faculty_review_status) {
          case 'recommended':
            $status_badge = '<span class="status-badge recommended">✅ Recommended</span>';
            $row_class = 'row-recommended';
            break;
          case 'not_recommended':
            $status_badge = '<span class="status-badge not-recommended">❌ Not Recommended</span>';
            $row_class = 'row-not-recommended';
            break;
          case 'under_review':
            $status_badge = '<span class="status-badge under-review">👀 Under Review</span>';
            $row_class = 'row-under-review';
            break;
          default:
            $status_badge = '<span class="status-badge pending">⏳ Pending</span>';
            $row_class = 'row-pending';
        }
        
        // Format last review date
        if ($last_review !== 'Not reviewed' && !empty($last_review)) {
          $last_review = date('M d, Y', strtotime($last_review));
        }
        
        // Show appropriate button based on review status
        $action_button = '';
        if ($faculty_review_status === 'pending') {
          $action_button = '<a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-primary">📝 Review</a>';
        } else {
          $action_button = '<a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View</a>';
        }
        
        $output .= '
        <tr class="' . $row_class . '">
          <td class="id-cell">#' . $submission_id . '</td>
          <td class="name-cell">
            <div class="applicant-name">' . htmlspecialchars($applicant_name) . '</div>
          </td>
          <td class="email-cell">' . htmlspecialchars($applicant_email) . '</td>
          <td class="date-cell">' . $created . '</td>
          <td class="status-cell">' . $status_badge . '</td>
          <td class="review-cell">' . htmlspecialchars($last_review) . '</td>
          <td class="actions-cell">' . $action_button . '</td>
        </tr>';
        
        // Add comments row if there are comments
        if (!empty($faculty_comments)) {
          $output .= '
          <tr class="comments-row ' . $row_class . '">
            <td colspan="7" class="comments-cell">
              <div class="comments-content">
                <strong>Comments:</strong> ' . nl2br(htmlspecialchars($faculty_comments)) . '
              </div>
            </td>
          </tr>';
        }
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
   * Get faculty applications list for review.
   */
  protected function getFacultyApplicationsList($webform_id) {
    try {
      // Get all submissions for this webform
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC')
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<div class="no-applications">
          <p>📝 No applications submitted yet for this webform.</p>
          <p>Applications will appear here when students submit them.</p>
        </div>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      $output = '<div class="faculty-applications-grid">
        <div class="applications-count">📊 Total: ' . count($submissions) . ' applications</div>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Get applicant info
        $applicant_name = 'Unknown Applicant';
        $applicant_email = '';
        
        if (isset($data['name'])) {
          $applicant_name = $data['name'];
        } elseif (isset($data['full_name'])) {
          $applicant_name = $data['full_name'];
        } elseif (isset($data['first_name']) && isset($data['last_name'])) {
          $applicant_name = $data['first_name'] . ' ' . $data['last_name'];
        }
        
        if (isset($data['email'])) {
          $applicant_email = $data['email'];
        } elseif (isset($data['email_address'])) {
          $applicant_email = $data['email_address'];
        }
        
        // Get faculty review status
        $faculty_review_status = isset($data['faculty_review_status']) ? $data['faculty_review_status'] : '';
        $faculty_comments = isset($data['faculty_comments']) ? $data['faculty_comments'] : '';
        
        $status_badge = '';
        $status_class = '';
        switch ($faculty_review_status) {
          case 'recommended':
            $status_badge = '<span class="badge badge-success">✅ Recommended</span>';
            $status_class = 'application-recommended';
            break;
          case 'not_recommended':
            $status_badge = '<span class="badge badge-danger">❌ Not Recommended</span>';
            $status_class = 'application-not-recommended';
            break;
          case 'pending':
            $status_badge = '<span class="badge badge-warning">� Pending Review</span>';
            $status_class = 'application-pending';
            break;
          default:
            $status_badge = '<span class="badge badge-secondary">⏳ No Review</span>';
            $status_class = 'application-no-review';
        }
        
        $output .= '
        <div class="application-card ' . $status_class . '">
          <div class="application-header">
            <div class="applicant-info">
              <h4>' . htmlspecialchars($applicant_name) . '</h4>
              <p class="applicant-email">' . htmlspecialchars($applicant_email) . '</p>
              <p class="submission-date">Submitted: ' . $created . '</p>
            </div>
            <div class="review-status">
              ' . $status_badge . '
            </div>
          </div>
          <div class="application-actions">
            <a href="/faculty/review/' . $submission_id . '" class="btn btn-primary">📝 Review Application</a>
          </div>';
        
        if (!empty($faculty_comments)) {
          $output .= '<div class="existing-comments">
            <strong>Previous Comments:</strong>
            <p>' . nl2br(htmlspecialchars($faculty_comments)) . '</p>
          </div>';
        }
        
        $output .= '</div>';
      }
      
      $output .= '</div>';
      return $output;
      
    } catch (\Exception $e) {
      return '<div class="error">Unable to load applications for review.</div>';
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
    
    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    
    // Check access to this webform
    if (!$this->isInternshipRelatedWebform($webform_id, $webform)) {
      throw new AccessDeniedHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    
    $data = $submission->getData();
    $applicant_name = $data['name'] ?? $data['full_name'] ?? 'Unknown Applicant';
    $faculty_review_status = $data['faculty_review_status'] ?? 'pending';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>📋 Review Application: ' . htmlspecialchars($applicant_name) . '</h1>
        <p>' . $webform->label() . ' - Submission #' . $submission_id . '</p>
      </div>',
    ];
    
    // Application data with native webform view
    $build['application_data'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'application-data']],
      'title' => ['#markup' => '<h2>📄 Application Details</h2>'],
      'content' => $this->getNativeWebformView($submission),
    ];
    
    // Faculty review section - conditional based on review status
    $review_section_content = '';
    if ($faculty_review_status === 'pending') {
      // Show review buttons for pending applications
      $review_section_content = '
        <div class="review-actions">
          <p>Use the form below to provide your review and recommendation for this internship application.</p>
          <a href="/faculty/review/' . $submission_id . '/form" class="btn btn-primary btn-lg">
            📝 Start Review
          </a>
        </div>
        ' . $this->displayCurrentReviewStatus($data);
    } else {
      // Show only status for reviewed applications
      $review_section_content = '
        <div class="review-completed">
          <p><strong>This application has been reviewed.</strong> You can view the details and status below.</p>
        </div>
        ' . $this->displayCurrentReviewStatus($data);
    }
    
    $build['faculty_review'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-review-container']],
      'title' => ['#markup' => '<h2>👩‍🏫 Faculty Review</h2>'],
      'content' => [
        '#markup' => $review_section_content,
      ],
    ];
    
    // Conditional links based on review status
    $links_content = '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary">← Back to Applications</a>';
    if ($faculty_review_status === 'pending') {
      $links_content .= ' <a href="/faculty/review/' . $submission_id . '/form" class="btn btn-primary">📝 Review Application</a>';
    }
    
    $build['links'] = [
      '#markup' => '
      <div class="review-links">
        ' . $links_content . '
      </div>',
    ];

    return $build;
  }

  /**
   * Get native webform submission table view excluding faculty fields.
   */
  protected function getNativeWebformTableView($submission) {
    $webform = $submission->getWebform();
    $elements = $webform->getElementsInitialized();
    $data = $submission->getData();
    
    // Remove faculty review fields from display
    $faculty_fields = [
      'faculty_review_section', 
      'faculty_review_status', 
      'faculty_comments', 
      'admin_processing_section', 
      'application_status', 
      'assigned_faculty', 
      'admin_comments'
    ];
    
    $table = [
      '#type' => 'table',
      '#attributes' => ['class' => ['webform-submission-table', 'table', 'table-striped']],
      '#header' => [
        'label' => 'Field',
        'value' => 'Value',
      ],
      '#rows' => [],
    ];
    
    foreach ($data as $key => $value) {
      if (in_array($key, $faculty_fields) || empty($value)) {
        continue;
      }
      
      $element_info = $elements[$key] ?? [];
      $label = $element_info['#title'] ?? $this->formatFieldLabel($key);
      
      // Format value properly
      if (is_array($value)) {
        // Filter out empty values and convert to string
        $filtered_values = array_filter($value, function($v) {
          return !is_null($v) && $v !== '' && $v !== 0;
        });
        
        // Handle nested arrays
        $string_values = [];
        foreach ($filtered_values as $v) {
          if (is_array($v)) {
            $string_values[] = implode(' | ', array_filter($v));
          } else {
            $string_values[] = (string) $v;
          }
        }
        $formatted_value = implode(', ', $string_values);
      } else {
        // Handle file uploads
        if (isset($element_info['#type']) && $element_info['#type'] === 'managed_file') {
          if (!empty($value) && !is_array($value) && is_numeric($value)) {
            $file = \Drupal\file\Entity\File::load($value);
            if ($file) {
              $formatted_value = [
                '#markup' => '<a href="' . $file->createFileUrl() . '" target="_blank">📎 ' . $file->getFilename() . '</a>'
              ];
            } else {
              $formatted_value = 'File not found';
            }
          } else {
            $formatted_value = 'No file uploaded';
          }
        } else {
          // Ensure we have a string before processing
          if (!is_string($value)) {
            $value = is_scalar($value) ? (string) $value : '';
          }
          $formatted_value = [
            '#markup' => nl2br(htmlspecialchars($value))
          ];
        }
      }
      
      $table['#rows'][] = [
        'label' => [
          '#markup' => '<strong>' . htmlspecialchars($label) . '</strong>'
        ],
        'value' => is_string($formatted_value) ? ['#markup' => htmlspecialchars($formatted_value)] : $formatted_value,
      ];
    }
    
    if (empty($table['#rows'])) {
      return [
        '#markup' => '<div class="alert alert-info">No application data to display in table format.</div>'
      ];
    }
    
    return $table;
  }

  /**
   * Get native webform submission view excluding faculty fields.
   */
  protected function getNativeWebformView($submission) {
    // Use native webform submission view builder
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    
    // Render the submission in 'html' view mode
    $build = $view_builder->view($submission, 'html');
    
    // Remove faculty review fields from the rendered output
    $faculty_fields = [
      'faculty_review_section', 
      'faculty_review_status', 
      'faculty_comments', 
      'admin_processing_section', 
      'application_status', 
      'assigned_faculty', 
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
   * Format application data for display using native webform rendering.
   * @deprecated Use getNativeWebformView() instead for direct render array
   */
  protected function formatApplicationData($submission, $data) {
    // Use native webform submission view builder for proper rendering
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    
    // Render the submission in 'html' view mode (default webform view)
    $build = $view_builder->view($submission, 'html');
    
    // Remove faculty review fields from the rendered output
    $faculty_fields = [
      'faculty_review_section', 
      'faculty_review_status', 
      'faculty_comments', 
      'admin_processing_section', 
      'application_status', 
      'assigned_faculty', 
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
    
    // Render to HTML and return
    return \Drupal::service('renderer')->render($build);
  }

  /**
   * Display current review status if any.
   */
  protected function displayCurrentReviewStatus($data) {
    if (empty($data['faculty_review_status'])) {
      return '<div class="alert alert-info"><strong>Status:</strong> Pending Review</div>';
    }

    $status = $data['faculty_review_status'];
    $comments = $data['faculty_comments'] ?? '';
    $reviewer = $data['faculty_reviewer'] ?? 'Unknown';
    $review_date = $data['faculty_review_date'] ?? '';

    $status_badges = [
      'approved' => '<span class="badge bg-success">✅ Approved</span>',
      'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
      'needs_revision' => '<span class="badge bg-warning">📝 Needs Revision</span>',
      'pending' => '<span class="badge bg-info">⏳ Pending Review</span>',
      'recommended' => '<span class="badge bg-success">👍 Recommended</span>',
      'not_recommended' => '<span class="badge bg-danger">👎 Not Recommended</span>',
    ];

    $badge = $status_badges[$status] ?? '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';

    $output = '<div class="alert alert-light border">
      <h5>Current Review Status</h5>
      <p><strong>Status:</strong> ' . $badge . '</p>';
    
    if ($reviewer) {
      $output .= '<p><strong>Reviewer:</strong> ' . htmlspecialchars($reviewer) . '</p>';
    }
    
    if ($review_date) {
      $output .= '<p><strong>Review Date:</strong> ' . htmlspecialchars($review_date) . '</p>';
    }
    
    if ($comments) {
      $output .= '<p><strong>Comments:</strong></p><blockquote class="blockquote">' . nl2br(htmlspecialchars($comments)) . '</blockquote>';
    }
    
    $output .= '</div>';

    return $output;
  }

  /**
   * Get faculty review form using webform's faculty review section.
   */
  protected function getFacultyReviewForm($submission, $data) {
    $submission_id = $submission->id();
    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    
    // Get webform elements and find faculty review section
    $elements = $webform->getElementsInitialized();
    $faculty_section_key = 'faculty_review_section';
    
    if (!isset($elements[$faculty_section_key])) {
      // Fallback to manual form if faculty section not found
      return $this->getFallbackFacultyForm($submission, $data);
    }
    
    $faculty_section = $elements[$faculty_section_key];
    
    // Build the form using Drupal Form API
    $form_builder = \Drupal::formBuilder();
    $form_state = new \Drupal\Core\Form\FormState();
    
    // Create form render array
    $form = [
      '#type' => 'form',
      '#method' => 'POST',
      '#action' => '/faculty/review/' . $submission_id,
      '#attributes' => ['class' => ['faculty-review-form']],
    ];
    
    // Add CSRF token
    $form_token = \Drupal::csrfToken()->get('faculty_review_' . $submission_id);
    $form['_token'] = [
      '#type' => 'hidden',
      '#value' => $form_token,
    ];
    
    $form['submission_id'] = [
      '#type' => 'hidden',
      '#value' => $submission_id,
    ];
    
    // Add form header
    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<h3>Faculty Review</h3><p>Review this internship application and provide your decision.</p>',
    ];
    
    // Render faculty review section fields dynamically
    $this->renderFacultyReviewFields($form, $faculty_section, $data);
    
    // Add form actions
    $form['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['form-actions']],
    ];
    
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => 'Save Review',
      '#attributes' => ['class' => ['btn', 'btn-primary']],
    ];
    
    $form['actions']['back'] = [
      '#type' => 'markup',
      '#markup' => '<a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary">Back to Applications</a>',
    ];
    
    // Add CSS for form styling
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .faculty-review-form {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
          }
          .faculty-review-form .form-item {
            margin-bottom: 20px;
          }
          .faculty-review-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
          }
          .faculty-review-form input,
          .faculty-review-form select,
          .faculty-review-form textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
          }
          .faculty-review-form .form-actions {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
          }
          .faculty-review-form .btn {
            display: inline-block;
            padding: 8px 16px;
            margin-right: 10px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            border: none;
          }
          .faculty-review-form .btn-primary {
            background: #007cba;
            color: white;
          }
          .faculty-review-form .btn-secondary {
            background: #6c757d;
            color: white;
          }
          .faculty-review-form .btn:hover {
            opacity: 0.9;
          }
          .faculty-review-form .description {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
          }
        ',
      ],
      'faculty-review-styles'
    ];
    
    return $form;
  }
  
  /**
   * Render faculty review fields dynamically from webform configuration.
   */
  protected function renderFacultyReviewFields(&$form, $faculty_section, $data) {
    $current_user = \Drupal::currentUser();
    
    // Skip non-field elements
    $skip_keys = ['#type', '#title', '#description', '#access_create_roles', '#access_update_roles', '#access_view_roles'];
    
    foreach ($faculty_section as $field_key => $field_config) {
      if (in_array($field_key, $skip_keys) || strpos($field_key, '#') === 0) {
        continue;
      }
      
      // Check if current user has access to this field
      if (isset($field_config['#access_create_roles'])) {
        $allowed_roles = $field_config['#access_create_roles'];
        $user_roles = $current_user->getRoles();
        if (!array_intersect($user_roles, $allowed_roles)) {
          continue; // Skip this field - user doesn't have access
        }
      }
      
      // Get current value from submission data
      $current_value = $data[$field_key] ?? ($field_config['#default_value'] ?? '');
      
      // Create form element based on webform field configuration
      $form_element = $this->createFormElement($field_key, $field_config, $current_value);
      
      if ($form_element) {
        $form[$field_key] = $form_element;
      }
    }
  }
  
  /**
   * Create form element from webform field configuration.
   */
  protected function createFormElement($field_key, $field_config, $current_value) {
    $element = [
      '#title' => $field_config['#title'] ?? $this->formatFieldLabel($field_key),
      '#default_value' => $current_value,
      '#required' => !empty($field_config['#required']),
    ];
    
    // Add description if available
    if (!empty($field_config['#description'])) {
      $element['#description'] = $field_config['#description'];
    }
    
    // Handle different field types
    $field_type = $field_config['#type'] ?? 'textfield';
    
    switch ($field_type) {
      case 'select':
        $element['#type'] = 'select';
        $element['#options'] = $field_config['#options'] ?? [];
        $element['#empty_option'] = $field_config['#empty_option'] ?? '-- Select --';
        break;
        
      case 'textarea':
        $element['#type'] = 'textarea';
        $element['#rows'] = $field_config['#rows'] ?? 4;
        break;
        
      case 'textfield':
        $element['#type'] = 'textfield';
        break;
        
      case 'email':
        $element['#type'] = 'email';
        break;
        
      case 'date':
        $element['#type'] = 'date';
        break;
        
      case 'radios':
        $element['#type'] = 'radios';
        $element['#options'] = $field_config['#options'] ?? [];
        break;
        
      case 'checkboxes':
        $element['#type'] = 'checkboxes';
        $element['#options'] = $field_config['#options'] ?? [];
        break;
        
      case 'number':
        $element['#type'] = 'number';
        $element['#min'] = $field_config['#min'] ?? null;
        $element['#max'] = $field_config['#max'] ?? null;
        $element['#step'] = $field_config['#step'] ?? 1;
        break;
        
      default:
        $element['#type'] = 'textfield';
        break;
    }
    
    return $element;
  }
  
  /**
   * Fallback faculty review form for cases where faculty section is not found.
   */
  protected function getFallbackFacultyForm($submission, $data) {
    $submission_id = $submission->id();
    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    $current_status = $data['faculty_review_status'] ?? '';
    $current_comments = $data['faculty_comments'] ?? '';
    $form_token = \Drupal::csrfToken()->get('faculty_review_' . $submission_id);
    
    return [
      '#type' => 'markup',
      '#markup' => '
        <div class="faculty-review-container">
          <h3>Faculty Review</h3>
          <p>Review this internship application and provide your decision.</p>
          <form method="POST" action="/faculty/review/' . $submission_id . '" class="faculty-review-form">
            <input type="hidden" name="_token" value="' . $form_token . '">
            <input type="hidden" name="submission_id" value="' . $submission_id . '">
            <div class="form-group">
              <label for="faculty_review_status"><strong>Review Status *</strong></label>
              <select name="faculty_review_status" id="faculty_review_status" required class="form-control">
                <option value="">-- Select Status --</option>
                <option value="pending"' . ($current_status === 'pending' ? ' selected' : '') . '>Pending Review</option>
                <option value="recommended"' . ($current_status === 'recommended' ? ' selected' : '') . '>Recommended</option>
                <option value="not_recommended"' . ($current_status === 'not_recommended' ? ' selected' : '') . '>Not Recommended</option>
              </select>
            </div>
            <div class="form-group">
              <label for="faculty_comments"><strong>Comments</strong></label>
              <textarea name="faculty_comments" id="faculty_comments" rows="5" class="form-control" 
                        placeholder="Provide your review comments...">' . htmlspecialchars($current_comments) . '</textarea>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Save Review</button>
              <a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-secondary">Back to Applications</a>
            </div>
          </form>
        </div>',
    ];
  }
  protected function renderFormField($field_key, $field_config, $current_value) {
    $field_title = $field_config['#title'] ?? $this->formatFieldLabel($field_key);
    $field_type = $field_config['#type'] ?? 'textfield';
    $is_required = !empty($field_config['#required']);
    $description = $field_config['#description'] ?? '';
    
    $output = '<div class="form-item">';
    $output .= '<label for="' . $field_key . '"><strong>' . htmlspecialchars($field_title);
    if ($is_required) {
      $output .= ' <span class="required">*</span>';
    }
    $output .= '</strong></label>';
    
    // Render different field types
    switch ($field_type) {
      case 'select':
      case 'webform_select':
        $output .= '<select name="' . $field_key . '" id="' . $field_key . '" class="form-control"';
        if ($is_required) $output .= ' required';
        $output .= '>';
        
        if (isset($field_config['#options'])) {
          $output .= '<option value="">-- Select --</option>';
          foreach ($field_config['#options'] as $option_key => $option_value) {
            $selected = ($current_value === $option_key) ? ' selected' : '';
            $output .= '<option value="' . htmlspecialchars($option_key) . '"' . $selected . '>';
            $output .= htmlspecialchars($option_value) . '</option>';
          }
        }
        $output .= '</select>';
        break;
        
      case 'textarea':
      case 'webform_textarea':
        $rows = $field_config['#rows'] ?? 6;
        $placeholder = $field_config['#placeholder'] ?? 'Enter your comments...';
        $output .= '<textarea name="' . $field_key . '" id="' . $field_key . '" rows="' . $rows . '" class="form-control"';
        if ($is_required) $output .= ' required';
        $output .= ' placeholder="' . htmlspecialchars($placeholder) . '">';
        $output .= htmlspecialchars($current_value);
        $output .= '</textarea>';
        break;
        
      case 'date':
      case 'webform_date':
        $output .= '<input type="date" name="' . $field_key . '" id="' . $field_key . '" class="form-control"';
        if ($is_required) $output .= ' required';
        if ($current_value) {
          $output .= ' value="' . htmlspecialchars($current_value) . '"';
        } else if ($field_key === 'faculty_review_date') {
          $output .= ' value="' . date('Y-m-d') . '"';
        }
        if ($field_key === 'faculty_review_date') {
          $output .= ' readonly';
        }
        $output .= '>';
        break;
        
      case 'radios':
      case 'webform_radios':
        if (isset($field_config['#options'])) {
          foreach ($field_config['#options'] as $option_key => $option_value) {
            $checked = ($current_value === $option_key) ? ' checked' : '';
            $output .= '<div class="radio-option">';
            $output .= '<label><input type="radio" name="' . $field_key . '" value="' . htmlspecialchars($option_key) . '"' . $checked;
            if ($is_required) $output .= ' required';
            $output .= '> ' . htmlspecialchars($option_value) . '</label>';
            $output .= '</div>';
          }
        }
        break;
        
      case 'checkboxes':
      case 'webform_checkboxes':
        if (isset($field_config['#options'])) {
          $current_values = is_array($current_value) ? $current_value : [$current_value];
          foreach ($field_config['#options'] as $option_key => $option_value) {
            $checked = in_array($option_key, $current_values) ? ' checked' : '';
            $output .= '<div class="checkbox-option">';
            $output .= '<label><input type="checkbox" name="' . $field_key . '[]" value="' . htmlspecialchars($option_key) . '"' . $checked . '>';
            $output .= ' ' . htmlspecialchars($option_value) . '</label>';
            $output .= '</div>';
          }
        }
        break;
        
      default: // textfield
        $output .= '<input type="text" name="' . $field_key . '" id="' . $field_key . '" class="form-control"';
        if ($is_required) $output .= ' required';
        if ($current_value) {
          $output .= ' value="' . htmlspecialchars($current_value) . '"';
        }
        if (isset($field_config['#placeholder'])) {
          $output .= ' placeholder="' . htmlspecialchars($field_config['#placeholder']) . '"';
        }
        $output .= '>';
        break;
    }
    
    // Add description if available
    if (!empty($description)) {
      $output .= '<small class="form-description">' . htmlspecialchars($description) . '</small>';
    }
    
    $output .= '</div>';
    
    return $output;
  }
  
  /**
   * Render default faculty review fields.
   */
  protected function renderDefaultFacultyFields($data) {
    $current_status = $data['faculty_review_status'] ?? '';
    $current_comments = $data['faculty_comments'] ?? '';
    
    $output = '
    <div class="form-item">
      <label for="faculty_review_status"><strong>Review Status: <span class="required">*</span></strong></label>
      <select name="faculty_review_status" id="faculty_review_status" class="form-control" required>
        <option value="">-- Select Status --</option>
        <option value="approved"' . ($current_status === 'approved' ? ' selected' : '') . '>✅ Approved</option>
        <option value="rejected"' . ($current_status === 'rejected' ? ' selected' : '') . '>❌ Rejected</option>
        <option value="needs_revision"' . ($current_status === 'needs_revision' ? ' selected' : '') . '>📝 Needs Revision</option>
      </select>
      <small class="form-description">Choose the appropriate review status for this application.</small>
    </div>
    
    <div class="form-item">
      <label for="faculty_comments"><strong>Faculty Comments:</strong></label>
      <textarea name="faculty_comments" id="faculty_comments" rows="6" class="form-control" 
                placeholder="Add your detailed review comments here...">' . htmlspecialchars($current_comments) . '</textarea>
      <small class="form-description">Provide constructive feedback to help the student.</small>
    </div>
    
    <div class="form-item">
      <label for="faculty_review_date"><strong>Review Date:</strong></label>
      <input type="date" name="faculty_review_date" id="faculty_review_date" class="form-control" 
             value="' . date('Y-m-d') . '" readonly>
      <small class="form-description">Date of this review (automatically set to today).</small>
    </div>';
    
    return $output;
  }

  /**
   * Handle faculty review form submission.
   */
  protected function handleFacultyReviewSubmission($submission) {
    $request = \Drupal::request();
    $submission_id = $submission->id();
    $webform = $submission->getWebform();
    $current_user = \Drupal::currentUser();
    
    // CSRF validation
    $token = $request->request->get('_token');
    if (!\Drupal::csrfToken()->validate($token, 'faculty_review_' . $submission_id)) {
      \Drupal::messenger()->addError('Invalid security token. Please try again.');
      return new RedirectResponse('/faculty/review/' . $submission_id);
    }
    
    // Get webform elements and find faculty review section
    $elements = $webform->getElementsInitialized();
    $faculty_section_key = 'faculty_review_section';
    
    if (!isset($elements[$faculty_section_key])) {
      // Fallback to basic field handling
      return $this->handleBasicFacultyReviewSubmission($submission, $request);
    }
    
    $faculty_section = $elements[$faculty_section_key];
    $current_data = $submission->getData();
    $updated_data = $current_data;
    $errors = [];
    
    // Process all faculty review fields dynamically
    $this->processFacultyReviewFields($request, $faculty_section, $current_user, $updated_data, $errors);
    
    // Check for validation errors
    if (!empty($errors)) {
      foreach ($errors as $error) {
        \Drupal::messenger()->addError($error);
      }
      return new RedirectResponse('/faculty/review/' . $submission_id);
    }
    
    try {
      // Save updated data to webform submission
      $submission->setData($updated_data);
      $submission->save();
      
      // Add success message based on review status
      $status = $updated_data['faculty_review_status'] ?? '';
      $status_messages = [
        'pending' => '🔄 Application marked as pending review.',
        'recommended' => '✅ Application recommended successfully! Student will be notified.',
        'not_recommended' => '❌ Application not recommended. Student will receive notification with feedback.'
      ];
      
      $message = $status_messages[$status] ?? 'Faculty review has been saved successfully.';
      \Drupal::messenger()->addMessage($message);
      
      // Log the review action
      \Drupal::logger('avt_internship')->notice('Faculty review submitted by @user for submission @sid with status @status', [
        '@user' => $current_user->getDisplayName(),
        '@sid' => $submission_id,
        '@status' => $status,
      ]);
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error saving faculty review: @message', ['@message' => $e->getMessage()]);
      \Drupal::messenger()->addError('Error saving review. Please try again.');
      return new RedirectResponse('/faculty/review/' . $submission_id);
    }
    
    // Redirect back to applications list
    $webform_id = $submission->getWebform()->id();
    $url = Url::fromRoute('avt_internship.faculty_webform_applications', ['webform_id' => $webform_id]);
    return new RedirectResponse($url->toString());
  }
  
  /**
   * Process faculty review fields dynamically from form submission.
   */
  protected function processFacultyReviewFields($request, $faculty_section, $current_user, &$updated_data, &$errors) {
    // Skip non-field elements
    $skip_keys = ['#type', '#title', '#description', '#access_create_roles', '#access_update_roles', '#access_view_roles'];
    
    foreach ($faculty_section as $field_key => $field_config) {
      if (in_array($field_key, $skip_keys) || strpos($field_key, '#') === 0) {
        continue;
      }
      
      // Check if current user has access to this field
      if (isset($field_config['#access_create_roles'])) {
        $allowed_roles = $field_config['#access_create_roles'];
        $user_roles = $current_user->getRoles();
        if (!array_intersect($user_roles, $allowed_roles)) {
          continue; // Skip this field - user doesn't have access
        }
      }
      
      // Get submitted value
      $submitted_value = $request->request->get($field_key);
      
      // Validate field if required
      if (!empty($field_config['#required']) && empty($submitted_value)) {
        $field_title = $field_config['#title'] ?? $this->formatFieldLabel($field_key);
        $errors[] = "Field '{$field_title}' is required.";
        continue;
      }
      
      // Perform field-specific validation
      $this->validateFacultyField($field_key, $field_config, $submitted_value, $errors);
      
      // Store the value in submission data
      if ($submitted_value !== null) {
        $updated_data[$field_key] = $submitted_value;
      }
    }
    
    // Add auto-populated fields
    $this->addAutoPopulatedFields($updated_data, $current_user);
  }
  
  /**
   * Validate individual faculty review field.
   */
  protected function validateFacultyField($field_key, $field_config, $value, &$errors) {
    $field_title = $field_config['#title'] ?? $this->formatFieldLabel($field_key);
    
    // Field-specific validation
    switch ($field_key) {
      case 'faculty_review_status':
        // Ensure valid status
        $valid_statuses = ['pending', 'recommended', 'not_recommended'];
        if (!empty($value) && !in_array($value, $valid_statuses)) {
          $errors[] = "Invalid review status selected for '{$field_title}'.";
        }
        break;
        
      case 'faculty_comments':
        // Require comments for "not recommended" status
        if (isset($_POST['faculty_review_status']) && 
            $_POST['faculty_review_status'] === 'not_recommended' && 
            strlen(trim($value)) < 20) {
          $errors[] = "Detailed comments are required when not recommending an application (minimum 20 characters).";
        }
        break;
        
      default:
        // General validation based on field type
        $field_type = $field_config['#type'] ?? 'textfield';
        
        if ($field_type === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
          $errors[] = "Invalid email format for '{$field_title}'.";
        }
        
        if ($field_type === 'number' && !empty($value)) {
          if (isset($field_config['#min']) && $value < $field_config['#min']) {
            $errors[] = "'{$field_title}' must be at least {$field_config['#min']}.";
          }
          if (isset($field_config['#max']) && $value > $field_config['#max']) {
            $errors[] = "'{$field_title}' must be no more than {$field_config['#max']}.";
          }
        }
        break;
    }
  }
  
  /**
   * Add auto-populated fields to the faculty review data.
   */
  protected function addAutoPopulatedFields(&$updated_data, $current_user) {
    // Add review date and faculty info
    $updated_data['faculty_reviewer'] = $current_user->getDisplayName();
    $updated_data['faculty_reviewer_id'] = $current_user->id();
    $updated_data['faculty_review_timestamp'] = time();
    $updated_data['faculty_review_date'] = date('Y-m-d H:i:s');
  }
  
  /**
   * Handle basic faculty review submission (fallback).
   */
  protected function handleBasicFacultyReviewSubmission($submission, $request) {
    $submission_id = $submission->id();
    $faculty_review_status = $request->request->get('faculty_review_status');
    $faculty_comments = trim($request->request->get('faculty_comments'));
    
    // Validation
    if (empty($faculty_review_status)) {
      \Drupal::messenger()->addError('Please select a review status.');
      return new RedirectResponse('/faculty/review/' . $submission_id);
    }
    
    // Require comments for not recommended applications
    if ($faculty_review_status === 'not_recommended' && strlen($faculty_comments) < 20) {
      \Drupal::messenger()->addError('Not recommended status requires detailed explanation (minimum 20 characters).');
      return new RedirectResponse('/faculty/review/' . $submission_id);
    }
    
    try {
      $data = $submission->getData();
      $data['faculty_review_status'] = $faculty_review_status;
      $data['faculty_comments'] = $faculty_comments;
      
      // Add metadata for tracking
      $data['faculty_reviewer'] = \Drupal::currentUser()->getDisplayName();
      $data['faculty_reviewer_id'] = \Drupal::currentUser()->id();
      $data['faculty_review_timestamp'] = time();
      $data['faculty_review_date'] = date('Y-m-d H:i:s');
      
      $submission->setData($data);
      $submission->save();
      
      \Drupal::messenger()->addMessage('Faculty review has been saved successfully.');
      
    } catch (\Exception $e) {
      \Drupal::messenger()->addError('Error saving review: ' . $e->getMessage());
      return new RedirectResponse('/faculty/review/' . $submission_id);
    }
    
    $webform_id = $submission->getWebform()->id();
    $url = Url::fromRoute('avt_internship.faculty_webform_applications', ['webform_id' => $webform_id]);
    return new RedirectResponse($url->toString());
  }

  /**
   * Faculty submissions for specific webform.
   */
  public function facultySubmissions($webform_id) {
    $build = [];
    
    $webform = Webform::load($webform_id);
    $webform_title = $webform ? $webform->label() : $webform_id;
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <h1>📋 ' . $webform_title . ' Submissions</h1>
        <p>View submissions assigned to you for this webform</p>
      </div>',
    ];
    
    $build['submissions_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'submissions-list']],
      'title' => ['#markup' => '<h2>📋 Assigned Submissions</h2>'],
      'content' => ['#markup' => $this->getDetailedWebformSubmissions($webform_id)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="webform-links">
        <a href="/faculty/webforms" class="btn btn-primary">← Back to Webforms</a>
        <a href="/faculty/assignments" class="btn btn-secondary">My Assignments</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Faculty individual submission view.
   */
  public function facultySubmission($submission_id) {
    $current_user = $this->currentUser();
    $faculty_uid = $current_user->id();
    
    try {
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      
      if (!$submission) {
        throw new \Exception('Submission not found');
      }
      
      // Check if this submission is assigned to the current faculty member
      if ($submission->getOwnerId() != $faculty_uid) {
        throw new \Exception('Access denied - submission not assigned to you');
      }
      
      $webform = $submission->getWebform();
      $webform_title = $webform->label();
      $data = $submission->getData();
      
      $build = [];
      $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
      
      $build['header'] = [
        '#markup' => '<div class="dashboard-header faculty-header">
          <h1>📄 Submission Details</h1>
          <p>' . $webform_title . ' - Submission #' . $submission_id . '</p>
        </div>',
      ];
      
      $build['submission_info'] = [
        '#markup' => $this->formatSubmissionDetails($submission, $data),
      ];
      
      $build['actions'] = [
        '#markup' => '
        <div class="submission-actions">
          <a href="/faculty/webforms" class="btn btn-primary">← Back to Applications</a>
          <a href="/faculty/assignments" class="btn btn-secondary">My Assignments</a>
        </div>',
      ];
      
      return $build;
    }
    catch (\Exception $e) {
      $build = [];
      $build['error'] = [
        '#markup' => '<div class="error-message">
          <h2>Access Denied</h2>
          <p>' . $e->getMessage() . '</p>
          <a href="/faculty/webforms" class="btn btn-primary">← Back to Applications</a>
        </div>',
      ];
      return $build;
    }
  }

  /**
   * Get detailed webform submissions for a specific webform.
   */
  protected function getDetailedWebformSubmissions($webform_id) {
    $current_user = $this->currentUser();
    $faculty_uid = $current_user->id();
    
    try {
      // Get only submissions assigned to this faculty member
      $submissions = $this->getFacultyAccessibleSubmissions($webform_id, $faculty_uid, 50);
      
      if (empty($submissions)) {
        return '<p>No submissions assigned to you for this webform.</p>';
      }
      
      $output = '<div class="detailed-submissions-list">
        <div class="submissions-count">Total: ' . count($submissions) . ' submissions assigned to you</div>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Extract key information
        $name = 'Unknown Applicant';
        $email = '';
        
        if (isset($data['name'])) {
          $name = $data['name'];
        } elseif (isset($data['full_name'])) {
          $name = $data['full_name'];
        } elseif (isset($data['first_name']) && isset($data['last_name'])) {
          $name = $data['first_name'] . ' ' . $data['last_name'];
        }
        
        if (isset($data['email'])) {
          $email = $data['email'];
        } elseif (isset($data['email_address'])) {
          $email = $data['email_address'];
        }
        
        $output .= '<div class="submission-detail-item">
          <div class="submission-header">
            <h4><a href="/faculty/submission/' . $submission_id . '">' . $name . '</a></h4>
            <span class="submission-status assigned">Assigned to You</span>
          </div>
          <div class="submission-meta">
            <span class="submission-id">ID: #' . $submission_id . '</span>
            <span class="submission-date">' . $created . '</span>
            ' . ($email ? '<span class="submission-email">' . $email . '</span>' : '') . '
          </div>
          <div class="submission-actions">
            <a href="/faculty/submission/' . $submission_id . '" class="btn btn-sm btn-primary">View Details</a>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p>Unable to load submissions for this webform.</p>';
    }
  }

  /**
   * Format submission details for display.
   */
  protected function formatSubmissionDetails($submission, $data) {
    $created = date('F d, Y \a\t H:i', $submission->getCreatedTime());
    $webform_title = $submission->getWebform()->label();
    
    $output = '<div class="submission-details">';
    
    // Basic info
    $output .= '<div class="submission-basic-info">
      <h3>📋 Application Information</h3>
      <div class="info-grid">
        <div class="info-item">
          <strong>Application Type:</strong> ' . $webform_title . '
        </div>
        <div class="info-item">
          <strong>Submission ID:</strong> #' . $submission->id() . '
        </div>
        <div class="info-item">
          <strong>Submitted On:</strong> ' . $created . '
        </div>
        <div class="info-item">
          <strong>Status:</strong> <span class="status-assigned">Assigned to You</span>
        </div>
      </div>
    </div>';
    
    // Form data
    $output .= '<div class="submission-form-data">
      <h3>📄 Application Details</h3>
      <div class="form-data-list">';
    
    foreach ($data as $key => $value) {
      if (is_array($value)) {
        $value = implode(', ', $value);
      }
      
      // Convert field names to readable labels
      $label = $this->formatFieldLabel($key);
      
      if (!empty($value)) {
        $output .= '<div class="form-data-item">
          <div class="field-label">' . $label . ':</div>
          <div class="field-value">' . htmlspecialchars($value) . '</div>
        </div>';
      }
    }
    
    $output .= '</div>
    </div>';
    
    $output .= '</div>';
    
    return $output;
  }

  /**
   * Convert field names to readable labels.
   */
  protected function formatFieldLabel($field_name) {
    $labels = [
      'name' => 'Full Name',
      'first_name' => 'First Name',
      'last_name' => 'Last Name',
      'email' => 'Email Address',
      'email_address' => 'Email Address',
      'phone' => 'Phone Number',
      'phone_number' => 'Phone Number',
      'address' => 'Address',
      'university' => 'University',
      'institution' => 'Institution',
      'course' => 'Course/Program',
      'year_of_study' => 'Year of Study',
      'academic_year' => 'Academic Year',
      'research_interest' => 'Research Interest',
      'previous_experience' => 'Previous Experience',
      'motivation' => 'Motivation',
      'preferred_duration' => 'Preferred Duration',
      'start_date' => 'Start Date',
      'end_date' => 'End Date',
      'cv_upload' => 'CV/Resume',
      'cover_letter' => 'Cover Letter',
      'academic_transcripts' => 'Academic Transcripts',
      'recommendation_letter' => 'Recommendation Letter',
    ];
    
    return $labels[$field_name] ?? ucwords(str_replace(['_', '-'], ' ', $field_name));
  }

  /**
   * Admin assignment interface for webform submissions.
   */
  public function adminAssignments($webform_id) {
    // Additional access check
    $current_user = $this->currentUser();
    if (!$current_user->hasPermission('administer webform submission') && 
        !$current_user->hasRole('administrator') && 
        !$current_user->hasRole('dean_sa')) {
      throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException();
    }
    
    $build = [];
    
    $webform = Webform::load($webform_id);
    $webform_title = $webform ? $webform->label() : $webform_id;
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header admin-header">
        <h1>👥 Assign ' . $webform_title . '</h1>
        <p>Assign submissions to faculty members for review</p>
      </div>',
    ];
    
    $build['unassigned'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'unassigned-submissions']],
      'title' => ['#markup' => '<h2>📋 Unassigned Submissions</h2>'],
      'content' => ['#markup' => $this->getUnassignedSubmissionsList($webform_id)],
    ];
    
    $build['assigned'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'assigned-submissions']],
      'title' => ['#markup' => '<h2>✅ Assigned Submissions</h2>'],
      'content' => ['#markup' => $this->getAssignedSubmissionsList($webform_id)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="admin-links">
        <a href="/admin/internship-dashboard" class="btn btn-primary">← Back to Admin Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Get unassigned submissions for admin assignment.
   */
  protected function getUnassignedSubmissionsList($webform_id) {
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->condition('uid', 0) // Unassigned
        ->sort('created', 'DESC')
        ->range(0, 50)
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<p>✅ All submissions have been assigned!</p>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      $faculty_users = $this->getFacultyUsers();
      
      $output = '<div class="unassigned-submissions-list">
        <div class="submissions-count">📋 ' . count($submissions) . ' submissions need assignment</div>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Extract applicant name
        $name = $this->extractApplicantName($data);
        
        $output .= '<div class="unassigned-submission-item">
          <div class="submission-info">
            <h4>' . $name . ' (#' . $submission_id . ')</h4>
            <span class="submission-date">' . $created . '</span>
          </div>
          <div class="assignment-form">
            <form method="post" action="/admin/internship/assign-submission">
              <input type="hidden" name="submission_id" value="' . $submission_id . '" />
              <select name="faculty_uid" required>
                <option value="">Select Faculty...</option>';
                
        foreach ($faculty_users as $uid => $name_email) {
          $output .= '<option value="' . $uid . '">' . $name_email . '</option>';
        }
        
        $output .= '      </select>
              <button type="submit" class="btn btn-sm btn-primary">Assign</button>
              <a href="/faculty/submission/' . $submission_id . '" class="btn btn-sm btn-secondary">Preview</a>
            </form>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p>Unable to load unassigned submissions.</p>';
    }
  }

  /**
   * Get assigned submissions for admin review.
   */
  protected function getAssignedSubmissionsList($webform_id) {
    try {
      $query = \Drupal::entityQuery('webform_submission')
        ->condition('webform_id', $webform_id)
        ->condition('uid', 0, '>') // Assigned (uid > 0)
        ->sort('changed', 'DESC')
        ->range(0, 50)
        ->accessCheck(FALSE);
      
      $submission_ids = $query->execute();
      
      if (empty($submission_ids)) {
        return '<p>No submissions have been assigned yet.</p>';
      }
      
      $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($submission_ids);
      
      $output = '<div class="assigned-submissions-list">
        <div class="submissions-count">✅ ' . count($submissions) . ' submissions assigned</div>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y', $submission->getCreatedTime());
        $changed = date('M d, Y', $submission->getChangedTime());
        $submission_id = $submission->id();
        $data = $submission->getData();
        
        // Get assigned faculty info
        $assigned_user = User::load($submission->getOwnerId());
        $faculty_name = $assigned_user ? $assigned_user->getDisplayName() : 'Unknown Faculty';
        
        // Extract applicant name
        $name = $this->extractApplicantName($data);
        
        $output .= '<div class="assigned-submission-item">
          <div class="submission-info">
            <h4>' . $name . ' (#' . $submission_id . ')</h4>
            <div class="assignment-meta">
              <span class="assigned-to">👨‍🏫 Assigned to: ' . $faculty_name . '</span>
              <span class="submitted-date">📅 Submitted: ' . $created . '</span>
              <span class="assigned-date">🔄 Last updated: ' . $changed . '</span>
            </div>
          </div>
          <div class="assignment-actions">
            <a href="/faculty/submission/' . $submission_id . '" class="btn btn-sm btn-primary">View Details</a>
            <form method="post" action="/admin/internship/unassign-submission" style="display: inline;">
              <input type="hidden" name="submission_id" value="' . $submission_id . '" />
              <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm(\'Unassign this submission?\')">Unassign</button>
            </form>
          </div>
        </div>';
      }
      
      $output .= '</div>';
      return $output;
    }
    catch (\Exception $e) {
      return '<p>Unable to load assigned submissions.</p>';
    }
  }

  /**
   * Get faculty users for assignment dropdown.
   */
  protected function getFacultyUsers() {
    $faculty_users = [];
    
    try {
      $query = \Drupal::entityQuery('user')
        ->condition('status', 1)
        ->condition('roles', 'faculty')
        ->accessCheck(FALSE);
      
      $uids = $query->execute();
      $users = User::loadMultiple($uids);
      
      foreach ($users as $user) {
        $faculty_users[$user->id()] = $user->getDisplayName() . ' (' . $user->getEmail() . ')';
      }
    }
    catch (\Exception $e) {
      // Return empty array on error
    }
    
    return $faculty_users;
  }

  /**
   * Extract applicant name from submission data.
   */
  protected function extractApplicantName($data) {
    if (isset($data['name'])) {
      return $data['name'];
    } elseif (isset($data['full_name'])) {
      return $data['full_name'];
    } elseif (isset($data['first_name']) && isset($data['last_name'])) {
      return $data['first_name'] . ' ' . $data['last_name'];
    }
    return 'Unknown Applicant';
  }

  /**
   * Assign submission to faculty member.
   */
  public function assignSubmission() {
    $submission_id = \Drupal::request()->request->get('submission_id');
    $faculty_uid = \Drupal::request()->request->get('faculty_uid');
    
    try {
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      
      if (!$submission) {
        \Drupal::messenger()->addError('Submission not found.');
        return $this->redirect('avt_internship.admin_dashboard');
      }
      
      $faculty_user = User::load($faculty_uid);
      
      if (!$faculty_user || !$faculty_user->hasRole('faculty')) {
        \Drupal::messenger()->addError('Invalid faculty user selected.');
        return $this->redirect('avt_internship.admin_assignments', ['webform_id' => $submission->getWebform()->id()]);
      }
      
      // Assign the submission
      $submission->setOwnerId($faculty_uid);
      $submission->save();
      
      $faculty_name = $faculty_user->getDisplayName();
      $applicant_name = $this->extractApplicantName($submission->getData());
      
      \Drupal::messenger()->addMessage("✅ Successfully assigned submission from {$applicant_name} to {$faculty_name}.");
      
      // TODO: Send notification email to faculty member
      
      return $this->redirect('avt_internship.admin_assignments', ['webform_id' => $submission->getWebform()->id()]);
    }
    catch (\Exception $e) {
      \Drupal::messenger()->addError('Error assigning submission: ' . $e->getMessage());
      return $this->redirect('avt_internship.admin_dashboard');
    }
  }

  /**
   * Unassign submission from faculty member.
   */
  public function unassignSubmission() {
    $submission_id = \Drupal::request()->request->get('submission_id');
    
    try {
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      
      if (!$submission) {
        \Drupal::messenger()->addError('Submission not found.');
        return $this->redirect('avt_internship.admin_dashboard');
      }
      
      $applicant_name = $this->extractApplicantName($submission->getData());
      
      // Unassign the submission
      $submission->setOwnerId(0);
      $submission->save();
      
      \Drupal::messenger()->addMessage("✅ Successfully unassigned submission from {$applicant_name}.");
      
      return $this->redirect('avt_internship.admin_assignments', ['webform_id' => $submission->getWebform()->id()]);
    }
    catch (\Exception $e) {
      \Drupal::messenger()->addError('Error unassigning submission: ' . $e->getMessage());
      return $this->redirect('avt_internship.admin_dashboard');
    }
  }

}