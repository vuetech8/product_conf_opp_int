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
   * Faculty dashboard showing their topics and applications.
   */
  public function facultyDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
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
    
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-section quick-actions">
        <h2>⚡ Quick Actions</h2>
        <div class="action-buttons action-buttons-grid">
          <a href="/faculty/webforms" class="action-btn primary">📋 My Webforms</a>
          <a href="/node/add/internship_topic" class="action-btn secondary">➕ Create Topic</a>
          <a href="/faculty/my-topics" class="action-btn info">📊 Manage My Topics</a>
        </div>
      </div>',
    ];
    
    $build['my_topics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-topics']],
      'title' => ['#markup' => '<h2>🎯 My Research Topics</h2>'],
      'content' => ['#markup' => $this->getFacultyTopics($current_user->id())],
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

    return $build;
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
        ? $topic->get('field_department')->entity->label()
        : 'Not specified';
      
      $output .= '
      <div class="topic-item">
        <h4><a href="' . $topic->toUrl()->toString() . '">' . $topic->getTitle() . '</a></h4>
        <p><strong>Department:</strong> ' . $department . '</p>
        <p><strong>Created:</strong> ' . date('M d, Y', $topic->getCreatedTime()) . '</p>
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
        <ul>
          <li>📋 View and review student applications</li>
          <li>📊 Access submission statistics and analytics</li>
          <li>💬 Add faculty comments and recommendations</li>
          <li>📈 Track application progress over time</li>
        </ul>
      </div>';
    } else {
      return '<p>No webforms configured for faculty access yet.</p>
      <div class="access-help">
        <p><strong>To get access to applications:</strong></p>
        <ul>
          <li>Contact the administrator to configure webform permissions</li>
          <li>Ensure you have the proper faculty role assigned</li>
          <li>Check webform access settings for each form</li>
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
          <h1>📋 My Webforms</h1>
          <p>Access webforms you have permission to view and manage</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
        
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
      </div>',
    ];

    return $build;
  }

  /**
   * Faculty my topics page - shows only topics created by the logged-in faculty.
   */
  public function facultyMyTopics() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $uid = $current_user->id();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>📊 Manage My Topics</h1>
          <p>View and manage your internship research topics</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="dashboard-section quick-actions">
        <div class="action-buttons">
          <a href="/node/add/internship_topic" class="action-btn primary">➕ Create New Topic</a>
          <a href="/faculty/internship-dashboard" class="action-btn secondary">← Back to Dashboard</a>
        </div>
      </div>',
    ];
    
    $build['topics_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'faculty-topics-list']],
      'title' => ['#markup' => '<h2>🎯 Your Research Topics</h2>'],
      'content' => ['#markup' => $this->getMyTopicsList($uid)],
    ];

    return $build;
  }

  /**
   * Get list of topics created by the faculty member.
   */
  protected function getMyTopicsList($uid) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('uid', $uid)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<div class="no-topics">
        <p>You haven\'t created any research topics yet.</p>
        <p><a href="/node/add/internship_topic" class="btn btn-primary">Create your first topic →</a></p>
      </div>';
    }
    
    $topics = Node::loadMultiple($nids);
    $output = '<div class="topics-table-wrapper">';
    $output .= '<table class="topics-table">';
    $output .= '<thead>
      <tr>
        <th>Topic Title</th>
        <th>Department</th>
        <th>Topic Code</th>
        <th>Created</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>';
    
    foreach ($topics as $topic) {
      $department = $topic->hasField('field_department') && !$topic->get('field_department')->isEmpty()
        ? $topic->get('field_department')->entity->label()
        : 'Not specified';
      
      $topic_code = $topic->hasField('field_topic_code') && !$topic->get('field_topic_code')->isEmpty()
        ? $topic->get('field_topic_code')->value
        : 'N/A';
      
      $status = $topic->isPublished() ? '<span class="status-badge published">Published</span>' : '<span class="status-badge unpublished">Unpublished</span>';
      
      $view_url = $topic->toUrl()->toString();
      $edit_url = $topic->toUrl('edit-form')->toString();
      $delete_url = $topic->toUrl('delete-form')->toString();
      
      $output .= '<tr>
        <td><a href="' . $view_url . '">' . htmlspecialchars($topic->getTitle()) . '</a></td>
        <td>' . htmlspecialchars($department) . '</td>
        <td>' . htmlspecialchars($topic_code) . '</td>
        <td>' . date('M d, Y', $topic->getCreatedTime()) . '</td>
        <td>' . $status . '</td>
        <td class="actions-cell">
          <a href="' . $edit_url . '" class="action-link edit" title="Edit">✏️ Edit</a>
        </td>
      </tr>';
    }
    
    $output .= '</tbody></table></div>';
    
    $total = count($topics);
    $output .= '<div class="topics-summary">
      <p><strong>Total Topics:</strong> ' . $total . '</p>
    </div>';
    
    return $output;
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
            <h3>' . $icon . ' ' . htmlspecialchars($webform_title) . '</h3>
          </div>
          <div class="webform-stats">
            <p><strong>' . $submission_count . '</strong> submissions</p>
          </div>
          <div class="webform-actions">
            <a href="/faculty/webform/' . $webform_id . '/applications" class="btn btn-primary">📋 Review Applications</a>
          </div>
          <div class="webform-description">
            <p>Access and review submitted applications for this webform. You can view submissions, 
            add faculty comments, and manage the review process.</p>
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
        $status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
          ? $data['faculty_review_status'] 
          : 'pending';
        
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
        //echo '<pre>';print_r($data);echo '</pre>';
        if (isset($data['email'])) {
          $applicant_email = $data['email'];
        } elseif (isset($data['email_id'])) {
          $applicant_email = $data['email_id'];
        }elseif (isset($data['email_address'])) {
          $applicant_email = $data['email_address'];
        }
        
        // Get faculty review status - check if key exists and is not blank
        $faculty_review_status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
          ? $data['faculty_review_status'] 
          : 'pending';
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
            $status_badge = '<span class="status-badge pending text-white">⏳ Pending</span>';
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
          $action_button = '<a href="/faculty/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View '.$faculty_review_status.'</a>';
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
    $faculty_review_status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
      ? $data['faculty_review_status'] 
      : 'pending';
    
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
  protected function displayCurrentReviewStatus($data) {
    if (!isset($data['faculty_review_status']) || empty($data['faculty_review_status'])) {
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
}