<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for Conference Admin dashboard functionality.
 * 
 * This controller provides conference admin features including:
 * - Conference admin dashboard
 * - Conference management
 * - Registration management
 * - Statistics and reporting
 */
class ConferenceAdminDashboardController extends ControllerBase {

  /**
   * Conference Admin dashboard showing conferences and registrations.
   */
  public function dashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Enhanced header with role identification
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>Welcome, ' . htmlspecialchars($user_name) . '</h1>
          <p>Conference Admin Dashboard - Create and manage conferences, view registrations</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];
    
    // Get statistics
    $stats = $this->getDashboardStatistics();
    
    $build['statistics'] = [
      '#markup' => '<div class="dashboard-section">
        <h2>📊 Overview</h2>
        <div class="row g-3">
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-dark text-white">
              <div class="card-body text-center py-4 text-white">
                <h2 class="display-4 fw-bold mb-1 text-white">' . $stats['conferences'] . '</h2>
                <p class="mb-0 opacity-75">🎪 My Conferences</p>
              </div>
            </div>
          </div>
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-success text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $stats['speakers'] . '</h2>
                <p class="mb-0 opacity-75">🎤 Total Speakers</p>
              </div>
            </div>
          </div>
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-info text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $stats['committee'] . '</h2>
                <p class="mb-0 opacity-75">👥 Committee Members</p>
              </div>
            </div>
          </div>
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-warning text-dark">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $stats['webforms'] . '</h2>
                <p class="mb-0 opacity-75">📋 My Webforms</p>
              </div>
            </div>
          </div>
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-danger text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $stats['submissions'] . '</h2>
                <p class="mb-0 opacity-75">📝 Total Submissions</p>
              </div>
            </div>
          </div>
          <div class="col-md-4 col-lg-2">
            <div class="card border-0 shadow-sm h-100 bg-secondary text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $stats['active_conferences'] . '</h2>
                <p class="mb-0 opacity-75">✅ Active Conferences</p>
              </div>
            </div>
          </div>
        </div>
      </div>',
    ];
    
    // Show conference breakdown
    if (!empty($stats['conference_details'])) {
      $conference_breakdown = '<div class="dashboard-section">
        <h2>🎪 My Conferences Breakdown</h2>
        <div class="conference-breakdown">';
      
      foreach ($stats['conference_details'] as $conf) {
        $status_class = $conf['status'] ? 'active' : 'inactive';
        $status_badge = $conf['status'] ? '<span class="badge bg-success">✅ Active</span>' : '<span class="badge bg-secondary">⚪ Inactive</span>';
        
        // Build date and venue info
        $date_venue_info = '<div class="conference-meta">';
        if (!empty($conf['start_date']) && !empty($conf['end_date'])) {
          $date_venue_info .= '<div class="meta-item"><span class="meta-icon">📅</span> <span class="meta-text">' . htmlspecialchars($conf['start_date']) . ' - ' . htmlspecialchars($conf['end_date']) . '</span></div>';
        } elseif (!empty($conf['start_date'])) {
          $date_venue_info .= '<div class="meta-item"><span class="meta-icon">📅</span> <span class="meta-text">' . htmlspecialchars($conf['start_date']) . '</span></div>';
        }
        if (!empty($conf['venue'])) {
          $date_venue_info .= '<div class="meta-item"><span class="meta-icon">📍</span> <span class="meta-text">' . htmlspecialchars($conf['venue']) . '</span></div>';
        }
        $date_venue_info .= '</div>';
        
        $conference_breakdown .= '
          <div class="conference-item">
            <div class="conference-header">
              <div class="conference-title-block">
                <h4><a href="/conference-admin/conference/' . $conf['id'] . '">' . htmlspecialchars($conf['title']) . '</a></h4>
                ' . $date_venue_info . '
              </div>
              ' . $status_badge . '
            </div>
            <div class="conference-stats">
              <div class="mini-stat">
                <span class="mini-stat-icon">🎤</span>
                <span class="mini-stat-value">' . $conf['speakers'] . '</span>
                <span class="mini-stat-label">Speakers</span>
              </div>
              <div class="mini-stat">
                <span class="mini-stat-icon">👥</span>
                <span class="mini-stat-value">' . $conf['committee'] . '</span>
                <span class="mini-stat-label">Committee</span>
              </div>
              <div class="mini-stat">
                <span class="mini-stat-icon">📋</span>
                <span class="mini-stat-value">' . $conf['webforms'] . '</span>
                <span class="mini-stat-label">Forms</span>
              </div>
              <div class="mini-stat">
                <span class="mini-stat-icon">📝</span>
                <span class="mini-stat-value">' . $conf['submissions'] . '</span>
                <span class="mini-stat-label">Submissions</span>
              </div>
            </div>
          </div>';
      }
      
      $conference_breakdown .= '</div></div>';
      
      $build['conference_breakdown'] = [
        '#markup' => $conference_breakdown,
      ];
    }
    
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-section quick-actions">
        <h2>⚡ Quick Actions</h2>
        <div class="action-buttons action-buttons-grid">
          <a href="/conference-admin/conferences" class="action-btn secondary">🎪 Manage Conferences</a>
          <a href="/admin/webform" class="action-btn info">📋 Manage Webforms</a>
          <a href="/conference-admin/speakers" class="action-btn success">🎤 Manage Speakers</a>
          <a href="/conference-admin/committee" class="action-btn primary">👥 Manage Committee</a>
        </div>
        <div class="mt-3">
          <p class="text-muted">
            <strong>📝 Note:</strong> Use the "Manage Webforms" link above to access the full Drupal webform management interface. 
            You can create, edit, view results, configure settings, and manage all aspects of webforms assigned to your conferences.
          </p>
        </div>
      </div>',
    ];
    
    // Get the reviewer registration URL
    $reviewer_url = Url::fromRoute('avt_conference.reviewer_registration', [], ['absolute' => TRUE])->toString();
    
    $build['share_links'] = [
      '#markup' => Markup::create('<div class="dashboard-section">
        <h2>🔗 Share Registration Links</h2>
        <p class="text-muted mb-3">Share these links with users to allow them to register for specific roles.</p>
        <div class="share-links-grid">
          <div class="share-link-card">
            <div class="share-link-icon">👨‍🔬</div>
            <div class="share-link-content">
              <h4>Reviewer Registration</h4>
              <p>Share this link with potential reviewers to let them self-register.</p>
              <div class="share-link-url-container">
                <input type="hidden" class="share-link-url" id="reviewer-url" value="' . htmlspecialchars($reviewer_url) . '" readonly>
                <button type="button" class="btn btn-sm btn-primary copy-url-btn" data-copy-target="reviewer-url">
                  📋 Copy
                </button>
              </div>
              <div class="share-link-actions mt-2">
                <a href="' . htmlspecialchars($reviewer_url) . '" target="_blank" class="btn btn-sm btn-outline-secondary">🔗 Open Link</a>
              </div>
            </div>
          </div>
        </div>
      </div>'),
    ];

    return $build;
  }

  /**
   * Conference Admin conferences page.
   */
  public function conferences() {
    $current_user = $this->currentUser();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎪 Manage Conferences</h1>
          <p>Create and manage all your conferences</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="admin-links mb-3">
          <a href="/node/add/conference" class="btn btn-primary">➕ Create Conference</a>
          <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
      </div>',
    ];
    
    $build['conferences_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'content' => ['#markup' => $this->getConferencesList()],
    ];

    return $build;
  }
  
  /**
   * Get list of all conferences.
   */
  protected function getConferencesList() {
    $current_user = \Drupal::currentUser();
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>No conferences found. <a href="/node/add/conference" class="btn btn-primary">Create your first conference</a></p>';
    }
    
    $conferences = Node::loadMultiple($nids);
    
    // Filter conferences based on assigned admins
    $accessible_conferences = [];
    foreach ($conferences as $conference) {
      // Admin (uid 1) sees all
      if ($current_user->id() == 1) {
        $accessible_conferences[] = $conference;
        continue;
      }
      
      // Check if field_assigned_conference_admins exists and has values
      if ($conference->hasField('field_assigned_conference_admins') && !$conference->get('field_assigned_conference_admins')->isEmpty()) {
        $assigned_admins = $conference->get('field_assigned_conference_admins')->getValue();
        $assigned_uids = array_column($assigned_admins, 'target_id');
        
        // Only show if current user is assigned
        if (in_array($current_user->id(), $assigned_uids)) {
          $accessible_conferences[] = $conference;
        }
      }
      // If no assigned admins field or empty - don't show (only show assigned conferences)
    }
    
    if (empty($accessible_conferences)) {
      return '<p>No conferences assigned to you. Contact the administrator for access.</p>';
    }
    
    $conferences = $accessible_conferences;
    
    $output = '<div class="table-responsive">
      <table class="table table-striped table-hover">
        <thead>
          <tr>
            <th>Conference Name</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Location</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>';
    
    foreach ($conferences as $conference) {
      $start_date = $conference->hasField('field_start_date') && !$conference->get('field_start_date')->isEmpty() 
        ? date('M d, Y', strtotime($conference->get('field_start_date')->value))
        : 'N/A';
      
      $end_date = $conference->hasField('field_end_date') && !$conference->get('field_end_date')->isEmpty() 
        ? date('M d, Y', strtotime($conference->get('field_end_date')->value))
        : 'N/A';
      
      $location = $conference->hasField('field_location') && !$conference->get('field_location')->isEmpty() 
        ? $conference->get('field_location')->value 
        : 'N/A';
      
      $status = $conference->isPublished() 
        ? '<span class="badge badge-success">Published</span>' 
        : '<span class="badge badge-warning">Draft</span>';
      
      $output .= '<tr>
        <td><strong>' . htmlspecialchars($conference->getTitle()) . '</strong></td>
        <td>' . htmlspecialchars($start_date) . '</td>
        <td>' . htmlspecialchars($end_date) . '</td>
        <td>' . htmlspecialchars($location) . '</td>
        <td>' . $status . '</td>
        <td>
          <a href="/conference-admin/conference/' . $conference->id() . '" class="btn btn-sm btn-info">View</a>
          <a href="/node/' . $conference->id() . '/edit" class="btn btn-sm btn-primary">Edit</a>
          <a href="/node/' . $conference->id() . '/delete" class="btn btn-sm btn-danger">Delete</a>
        </td>
      </tr>';
    }
    
    $output .= '</tbody>
      </table>
    </div>';
    
    return $output;
  }

  /**
   * Get webforms organizer has access to based on permissions.
   */
  protected function getOrganizerAccessibleWebforms() {
    $current_user = $this->currentUser();
    $output = '<div class="organizer-webforms-grid">';
    
    // Load all webforms and filter for conference-related ones only
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($webforms as $webform_id => $webform) {
      // First check if it's conference-related
      if (!$this->isConferenceRelatedWebform($webform_id, $webform)) {
        continue;
      }
      
      // Then check if organizer has access to this webform
      $access = $webform->access('submission_view_any', $current_user);
      
      if ($access) {
        $webform_title = $webform->label();
        $submission_count = $this->getWebformSubmissionCount($webform_id);
        
        // Get icon based on webform title or ID
        $icon = $this->getWebformIcon($webform_title, $webform_id);
        
        $output .= '
        <div class="organizer-webform-card">
          <div class="webform-header">
            <h3>' . $icon . ' ' . htmlspecialchars($webform_title) . '</h3>
          </div>
          <div class="webform-stats">
            <p><strong>' . $submission_count . '</strong> submissions</p>
          </div>
          <div class="webform-actions">
            <a href="/organizer/webform/' . $webform_id . '/applications" class="btn btn-primary">📋 Review Applications</a>
          </div>
          <div class="webform-description">
            <p>Access and review submitted applications for this webform. You can view submissions, 
            add organizer comments, and manage the review process.</p>
          </div>
        </div>';
      }
    }
    
    if ($output === '<div class="organizer-webforms-grid">') {
      $output = '<div class="no-webforms">
        <p>You don\'t have access to any webforms yet.</p>
        <p><strong>To get access:</strong></p>
        <ul>
          <li>Contact the administrator to configure webform permissions</li>
          <li>Ensure you have the proper organizer role assigned</li>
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
   * Check if a webform is conference-related.
   */
  protected function isConferenceRelatedWebform($webform_id, $webform) {
    // Exclude template webforms (they start with 'template_')
    if (strpos($webform_id, 'template_') === 0) {
      return false;
    }
    
    // Check if webform has specific access settings for organizer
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
  public function organizerWebformSubmissionsRedirect($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Check access to this webform
    if (!$this->isConferenceRelatedWebform($webform_id, $webform)) {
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
   * Organizer webform applications list - shows submissions for review.
   */
  public function webformSubmissions($webform_id) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new NotFoundHttpException();
    }
    
    // Check access to this webform
    if (!$this->isConferenceRelatedWebform($webform_id, $webform)) {
      throw new AccessDeniedHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header organizer-header">
        <div class="title-block">
          <h1>📋 Review Applications: ' . $webform->label() . '</h1>
          <p>Review submitted applications and add organizer comments</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Organizer Portal</span>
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
      '#attributes' => ['class' => ['dashboard-section', 'organizer-applications-table']],
      'title' => ['#markup' => '<h2>� Submitted Applications</h2>'],
      'content' => ['#markup' => $this->getOrganizerApplicationsTable($webform_id)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="organizer-links">
        <a href="/organizer/webforms" class="btn btn-secondary">← Back to My Webforms</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Get application statistics for organizer applications page.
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
        $status = $data['organizer_review_status'] ?? 'pending';
        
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
   * Get organizer applications in table format for better space efficiency.
   */
  protected function getOrganizerApplicationsTable($webform_id) {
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
        
        // Get organizer review status
        $organizer_review_status = $data['organizer_review_status'] ?? 'pending';
        $organizer_comments = $data['organizer_comments'] ?? '';
        $last_review = $data['organizer_review_date'] ?? 'Not reviewed';
        
        $status_badge = '';
        $row_class = '';
        switch ($organizer_review_status) {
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
        if ($organizer_review_status === 'pending') {
          $action_button = '<a href="/organizer/review/' . $submission_id . '" class="btn btn-sm btn-primary">📝 Review</a>';
        } else {
          $action_button = '<a href="/organizer/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View</a>';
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
        if (!empty($organizer_comments)) {
          $output .= '
          <tr class="comments-row ' . $row_class . '">
            <td colspan="7" class="comments-cell">
              <div class="comments-content">
                <strong>Comments:</strong> ' . nl2br(htmlspecialchars($organizer_comments)) . '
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
   * Organizer review submission page - custom review interface.
   */
  public function conferenceDetails($submission_id) {
    $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
    
    if (!$submission) {
      throw new NotFoundHttpException();
    }
    
    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    
    // Check access to this webform
    if (!$this->isConferenceRelatedWebform($webform_id, $webform)) {
      throw new AccessDeniedHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'core/drupal.bootstrap';
    
    $data = $submission->getData();
    $applicant_name = $data['name'] ?? $data['full_name'] ?? 'Unknown Applicant';
    $organizer_review_status = $data['organizer_review_status'] ?? 'pending';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header organizer-header">
      <div class="title-block">
        <h1>📋 Review Application: ' . htmlspecialchars($applicant_name) . '</h1>
        <p>' . $webform->label() . ' - Submission #' . $submission_id . '</p>
      </div>
      <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Organizer Portal</span>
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
    
    // Organizer review section - conditional based on review status
    $review_section_content = '';
    if ($organizer_review_status === 'pending') {
      // Show review buttons for pending applications
      $review_section_content = '
        <div class="review-actions">
          <p>Use the form below to provide your review and recommendation for this conference application.</p>
          <a href="/organizer/review/' . $submission_id . '/form" class="btn btn-primary btn-lg">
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
    
    $build['organizer_review'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'organizer-review-container']],
      'title' => ['#markup' => '<h2>👩‍🏫 Organizer Review</h2>'],
      'content' => [
        '#markup' => $review_section_content,
      ],
    ];
    
    // Conditional links based on review status
    $links_content = '<a href="/organizer/webform/' . $webform_id . '/applications" class="btn btn-secondary">← Back to Applications</a>';
    if ($organizer_review_status === 'pending') {
      $links_content .= ' <a href="/organizer/review/' . $submission_id . '/form" class="btn btn-primary">📝 Review Application</a>';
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
   * Get native webform submission view excluding organizer fields.
   */
  protected function getNativeWebformView($submission) {
    // Use native webform submission view builder
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    
    // Render the submission in 'html' view mode
    $build = $view_builder->view($submission, 'html');
    
    // Remove organizer review fields from the rendered output
    $organizer_fields = [
      'organizer_review_section', 
      'organizer_review_status', 
      'organizer_comments', 
      'admin_processing_section', 
      'application_status', 
      'admin_comments'
    ];
    
    // Process the build array to exclude organizer fields
    if (isset($build['submission'])) {
      foreach ($organizer_fields as $field) {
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
    if (empty($data['organizer_review_status'])) {
      return '<div class="alert alert-info"><strong>Status:</strong> Pending Review</div>';
    }

    $status = $data['organizer_review_status'];
    $comments = $data['organizer_comments'] ?? '';
    $reviewer = $data['organizer_reviewer'] ?? 'Unknown';
    $review_date = $data['organizer_review_date'] ?? '';

    $status_badges = [
      'approved' => '<span class="badge bg-success">✅ Approved</span>',
      'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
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
   * Get dashboard statistics.
   */
  public function getDashboardStatistics() {
    $current_user = \Drupal::currentUser();
    $stats = [
      'conferences' => 0,
      'active_conferences' => 0,
      'speakers' => 0,
      'committee' => 0,
      'webforms' => 0,
      'submissions' => 0,
      'conference_details' => [],
    ];
    
    // Get accessible conference IDs
    $accessible_conference_ids = [];
    $accessible_conferences = [];
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    $conference_nids = $query->execute();
    
    if (!empty($conference_nids)) {
      $conferences = Node::loadMultiple($conference_nids);
      foreach ($conferences as $conference) {
        $has_access = false;
        
        // Admin sees all
        if ($current_user->id() == 1) {
          $has_access = true;
        }
        // Check assigned admins
        elseif ($conference->hasField('field_assigned_conference_admins') && !$conference->get('field_assigned_conference_admins')->isEmpty()) {
          $assigned_admins = $conference->get('field_assigned_conference_admins')->getValue();
          $assigned_uids = array_column($assigned_admins, 'target_id');
          if (in_array($current_user->id(), $assigned_uids)) {
            $has_access = true;
          }
        }
        
        if ($has_access) {
          $accessible_conference_ids[] = $conference->id();
          $accessible_conferences[$conference->id()] = $conference;
        }
      }
    }
    
    $stats['conferences'] = count($accessible_conference_ids);
    
    // Count active conferences (published)
    if (!empty($accessible_conference_ids)) {
      $active_query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->condition('nid', $accessible_conference_ids, 'IN')
        ->condition('status', 1)
        ->accessCheck(FALSE);
      $stats['active_conferences'] = count($active_query->execute());
    }
    
    // Get detailed stats for each conference
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    
    foreach ($accessible_conferences as $conf_id => $conference) {
      $conf_stats = [
        'id' => $conf_id,
        'title' => $conference->getTitle(),
        'status' => $conference->isPublished(),
        'start_date' => '',
        'end_date' => '',
        'venue' => '',
        'speakers' => 0,
        'committee' => 0,
        'webforms' => 0,
        'submissions' => 0,
      ];
      
      // Get conference dates
      if ($conference->hasField('field_conference_dates') && !$conference->get('field_conference_dates')->isEmpty()) {
        $dates = $conference->get('field_conference_dates')->first();
        if ($dates) {
          $start_date = $dates->get('value')->getValue();
          $end_date = $dates->get('end_value')->getValue();
          
          if ($start_date) {
            $conf_stats['start_date'] = \Drupal::service('date.formatter')->format(
              strtotime($start_date),
              'custom',
              'd M Y'
            );
          }
          if ($end_date) {
            $conf_stats['end_date'] = \Drupal::service('date.formatter')->format(
              strtotime($end_date),
              'custom',
              'd M Y'
            );
          }
        }
      }
      
      // Get venue
      if ($conference->hasField('field_venue') && !$conference->get('field_venue')->isEmpty()) {
        $conf_stats['venue'] = $conference->get('field_venue')->value;
      }
      
      // Count speakers for this conference
      $speaker_query = \Drupal::entityQuery('node')
        ->condition('type', 'conference_speaker')
        ->condition('field_speaker_conference', $conf_id)
        ->accessCheck(FALSE);
      $conf_stats['speakers'] = count($speaker_query->execute());
      
      // Count committee for this conference
      $committee_query = \Drupal::entityQuery('node')
        ->condition('type', 'conference_committee')
        ->condition('field_committee_conference', $conf_id)
        ->accessCheck(FALSE);
      $conf_stats['committee'] = count($committee_query->execute());
      
      // Check webforms linked to this conference (SINGLE SOURCE from webform third-party settings)
      $conference_webforms = [];
      
      // Load all webforms and check their third-party settings
      $all_webforms = $webform_storage->loadMultiple();
      foreach ($all_webforms as $webform_id => $webform) {
        $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        if ($assigned_conference == $conf_id) {
          $conference_webforms[] = $webform_id;
        }
      }
      
      $conf_stats['webforms'] = count($conference_webforms);
      
      // Count submissions for this conference's webforms
      if (!empty($conference_webforms)) {
        $submission_query = $submission_storage->getQuery()
          ->condition('webform_id', $conference_webforms, 'IN')
          ->accessCheck(FALSE);
        $conf_stats['submissions'] = count($submission_query->execute());
      }
      
      $stats['conference_details'][] = $conf_stats;
    }
    
    // Update global totals
    foreach ($stats['conference_details'] as $conf_detail) {
      $stats['speakers'] += $conf_detail['speakers'];
      $stats['committee'] += $conf_detail['committee'];
      $stats['webforms'] += $conf_detail['webforms'];
      $stats['submissions'] += $conf_detail['submissions'];
    }
    
    return $stats;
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
