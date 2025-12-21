<?php

namespace Drupal\avt_conference\Controller;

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
 * Enhanced controller for reviewer dashboard functionality.
 * 
 * This controller provides all reviewer-specific dashboard features including:
 * - Reviewer dashboard
 * - Webform access and management
 * - Application review interface
 * - Statistics and reporting
 */
class ReviewerDashboardController extends ControllerBase {

  /**
   * Reviewer dashboard showing assigned conferences and reviews.
   */
  public function reviewerDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $uid = $current_user->id();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Enhanced header with role identification
    $build['header'] = [
      '#markup' => '<div class="dashboard-header reviewer-header">
        <div class="title-block">
          <h1>👩‍🏫 Reviewer Dashboard</h1>
          <p>Welcome, ' . htmlspecialchars($user_name) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🔍</span>
          <span class="role-text">Reviewer Portal</span>
        </div>
      </div>',
    ];
    
    // Get pending review count
    $pending_count = $this->getPendingReviewCount($uid);
    
    // Main dashboard card
    $build['main_card'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card dashboard-card reviewer-card">
          <div class="card-body text-center">
            <h2 class="card-title">📝 Abstract Reviews</h2>
            <div class="dashboard-stat">
              <span class="stat-number">' . $pending_count . '</span>
              <span class="stat-label">Pending Reviews</span>
            </div>
            <a href="/reviewer/my-abstracts" class="btn btn-primary btn-lg mt-3">
              View My Assignments →
            </a>
          </div>
        </div>
      </div>',
    ];
    
    $build['quick_stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'reviewer-statistics']],
      'title' => ['#markup' => '<h2>📊 My Statistics</h2>'],
      'content' => ['#markup' => $this->getReviewerStatistics($uid)],
    ];

    return $build;
  }

  /**
   * Get pending review count for reviewer.
   */
  protected function getPendingReviewCount($uid) {
    $database = \Drupal::database();
    
    // Count reviews assigned to this reviewer with status 'pending'
    // Join with submissions to ensure the abstract still exists
    $query = $database->select('avt_conference_abstract_reviews', 'r');
    $query->join('avt_conference_abstract_submissions', 'a', 'r.submission_id = a.id');
    $query->condition('r.reviewer_uid', $uid)
      ->condition('r.status', 'pending')
      ->condition('a.is_latest_version', 1);
    $count = $query->countQuery()
      ->execute()
      ->fetchField();
    
    return (int) $count;
  }

  /**
   * Get reviewer statistics.
   */
  protected function getReviewerStatistics($uid) {
    $database = \Drupal::database();
    
    // Total assignments - join with submissions to ensure abstract exists
    $query = $database->select('avt_conference_abstract_reviews', 'r');
    $query->join('avt_conference_abstract_submissions', 'a', 'r.submission_id = a.id');
    $query->condition('r.reviewer_uid', $uid)
      ->condition('a.is_latest_version', 1);
    $total_assigned = $query->countQuery()
      ->execute()
      ->fetchField();
    
    // Pending reviews - join with submissions
    $query = $database->select('avt_conference_abstract_reviews', 'r');
    $query->join('avt_conference_abstract_submissions', 'a', 'r.submission_id = a.id');
    $query->condition('r.reviewer_uid', $uid)
      ->condition('r.status', 'pending')
      ->condition('a.is_latest_version', 1);
    $pending = $query->countQuery()
      ->execute()
      ->fetchField();
    
    // Completed reviews - join with submissions
    $query = $database->select('avt_conference_abstract_reviews', 'r');
    $query->join('avt_conference_abstract_submissions', 'a', 'r.submission_id = a.id');
    $query->condition('r.reviewer_uid', $uid)
      ->condition('r.status', 'completed')
      ->condition('a.is_latest_version', 1);
    $completed = $query->countQuery()
      ->execute()
      ->fetchField();
    
    // Average rating given (only count reviews that have overall_rating)
    $query = $database->select('avt_conference_abstract_reviews', 'r');
    $query->join('avt_conference_abstract_submissions', 'a', 'r.submission_id = a.id');
    $query->condition('r.reviewer_uid', $uid)
      ->condition('r.status', 'completed')
      ->condition('a.is_latest_version', 1)
      ->isNotNull('r.overall_rating')
      ->fields('r', ['overall_rating']);
    $ratings = $query->execute()->fetchCol();
    $average = !empty($ratings) ? number_format(array_sum($ratings) / count($ratings), 1) : 'N/A';
    
    return '
    <div class="row">
      <div class="col-md-3">
        <div class="card text-white bg-primary mb-3">
          <div class="card-body text-center">
            <h1>📊</h1>
            <h2 class="display-4">' . $total_assigned . '</h2>
            <p class="card-text">Total Assigned</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-white bg-warning mb-3">
          <div class="card-body text-center">
            <h1>⏳</h1>
            <h2 class="display-4">' . $pending . '</h2>
            <p class="card-text">Pending</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-white bg-success mb-3">
          <div class="card-body text-center">
            <h1>✅</h1>
            <h2 class="display-4">' . $completed . '</h2>
            <p class="card-text">Completed</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-white bg-info mb-3">
          <div class="card-body text-center">
            <h1>⭐</h1>
            <h2 class="display-4">' . $average . '</h2>
            <p class="card-text">Avg Rating</p>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get assigned conferences to this reviewer.
   */
  protected function getAssignedConferences($uid) {
    // This method is deprecated - use custom table queries instead
    return [];
  }

  /**
   * Get pending reviews for this reviewer.
   */
  protected function getPendingReviews($uid) {
    // This method is deprecated - use custom table queries instead  
    return [];
  }

  /**
   * Reviewer webforms page showing webforms they have access to.
   */
  public function reviewerWebforms() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $build = [];
    
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header reviewer-header">
        <div class="title-block">
          <h1>📋 My Webforms</h1>
          <p>Access webforms you have permission to view and manage</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Reviewer Portal</span>
        </div>
        
      </div>',
    ];
    
    $build['webforms_list'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'reviewer-webforms-list']],
      'title' => ['#markup' => '<h2>📋 Available Webforms</h2>'],
      'content' => ['#markup' => $this->getReviewerAccessibleWebforms()],
    ];

    return $build;
  }

  /**
   * Get webforms reviewer has access to based on permissions.
   */
  protected function getReviewerAccessibleWebforms() {
    $current_user = $this->currentUser();
    $output = '<div class="reviewer-webforms-grid">';
    
    // Load all webforms and filter for conference-related ones only
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($webforms as $webform_id => $webform) {
      // First check if it's conference-related
      if (!$this->isConferenceRelatedWebform($webform_id, $webform)) {
        continue;
      }
      
      // Then check if reviewer has access to this webform
      $access = $webform->access('submission_view_any', $current_user);
      
      if ($access) {
        $webform_title = $webform->label();
        $submission_count = $this->getWebformSubmissionCount($webform_id);
        
        // Get icon based on webform title or ID
        $icon = $this->getWebformIcon($webform_title, $webform_id);
        
        $output .= '
        <div class="reviewer-webform-card">
          <div class="webform-header">
            <h3>' . $icon . ' ' . htmlspecialchars($webform_title) . '</h3>
          </div>
          <div class="webform-stats">
            <p><strong>' . $submission_count . '</strong> submissions</p>
          </div>
          <div class="webform-actions">
            <a href="/reviewer/webform/' . $webform_id . '/applications" class="btn btn-primary">📋 Review Applications</a>
          </div>
          <div class="webform-description">
            <p>Access and review submitted applications for this webform. You can view submissions, 
            add reviewer comments, and manage the review process.</p>
          </div>
        </div>';
      }
    }
    
    if ($output === '<div class="reviewer-webforms-grid">') {
      $output = '<div class="no-webforms">
        <p>You don\'t have access to any webforms yet.</p>
        <p><strong>To get access:</strong></p>
        <ul>
          <li>Contact the administrator to configure webform permissions</li>
          <li>Ensure you have the proper reviewer role assigned</li>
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
    
    // Check if webform has specific access settings for reviewer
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
  public function reviewerWebformSubmissionsRedirect($webform_id) {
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
   * Reviewer webform applications list - shows submissions for review.
   */
  public function reviewerWebformApplications($webform_id) {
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
      '#markup' => '<div class="dashboard-header reviewer-header">
        <div class="title-block">
          <h1>📋 Review Applications: ' . $webform->label() . '</h1>
          <p>Review submitted applications and add reviewer comments</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Reviewer Portal</span>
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
      '#attributes' => ['class' => ['dashboard-section', 'reviewer-applications-table']],
      'title' => ['#markup' => '<h2>� Submitted Applications</h2>'],
      'content' => ['#markup' => $this->getReviewerApplicationsTable($webform_id)],
    ];
    
    $build['links'] = [
      '#markup' => '
      <div class="reviewer-links">
        <a href="/reviewer/webforms" class="btn btn-secondary">← Back to My Webforms</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Get application statistics for reviewer applications page.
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
        $status = $data['reviewer_review_status'] ?? 'pending';
        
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
   * Get reviewer applications in table format for better space efficiency.
   */
  protected function getReviewerApplicationsTable($webform_id) {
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
        
        // Get reviewer review status
        $reviewer_review_status = $data['reviewer_review_status'] ?? 'pending';
        $reviewer_comments = $data['reviewer_comments'] ?? '';
        $last_review = $data['reviewer_review_date'] ?? 'Not reviewed';
        
        $status_badge = '';
        $row_class = '';
        switch ($reviewer_review_status) {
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
        if ($reviewer_review_status === 'pending') {
          $action_button = '<a href="/reviewer/review/' . $submission_id . '" class="btn btn-sm btn-primary">📝 Review</a>';
        } else {
          $action_button = '<a href="/reviewer/review/' . $submission_id . '" class="btn btn-sm btn-info">👁️ View</a>';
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
        if (!empty($reviewer_comments)) {
          $output .= '
          <tr class="comments-row ' . $row_class . '">
            <td colspan="7" class="comments-cell">
              <div class="comments-content">
                <strong>Comments:</strong> ' . nl2br(htmlspecialchars($reviewer_comments)) . '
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
   * Reviewer review submission page - custom review interface.
   */
  public function reviewerReviewSubmission($submission_id) {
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
    $reviewer_review_status = $data['reviewer_review_status'] ?? 'pending';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header reviewer-header">
      <div class="title-block">
        <h1>📋 Review Application: ' . htmlspecialchars($applicant_name) . '</h1>
        <p>' . $webform->label() . ' - Submission #' . $submission_id . '</p>
      </div>
      <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Reviewer Portal</span>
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
    
    // Reviewer review section - conditional based on review status
    $review_section_content = '';
    if ($reviewer_review_status === 'pending') {
      // Show review buttons for pending applications
      $review_section_content = '
        <div class="review-actions">
          <p>Use the form below to provide your review and recommendation for this conference application.</p>
          <a href="/reviewer/review/' . $submission_id . '/form" class="btn btn-primary btn-lg">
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
    
    $build['reviewer_review'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'reviewer-review-container']],
      'title' => ['#markup' => '<h2>👩‍🏫 Reviewer Review</h2>'],
      'content' => [
        '#markup' => $review_section_content,
      ],
    ];
    
    // Conditional links based on review status
    $links_content = '<a href="/reviewer/webform/' . $webform_id . '/applications" class="btn btn-secondary">← Back to Applications</a>';
    if ($reviewer_review_status === 'pending') {
      $links_content .= ' <a href="/reviewer/review/' . $submission_id . '/form" class="btn btn-primary">📝 Review Application</a>';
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
   * Get native webform submission view excluding reviewer fields.
   */
  protected function getNativeWebformView($submission) {
    // Use native webform submission view builder
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    
    // Render the submission in 'html' view mode
    $build = $view_builder->view($submission, 'html');
    
    // Remove reviewer review fields from the rendered output
    $reviewer_fields = [
      'reviewer_review_section', 
      'reviewer_review_status', 
      'reviewer_comments', 
      'admin_processing_section', 
      'application_status', 
      'admin_comments'
    ];
    
    // Process the build array to exclude reviewer fields
    if (isset($build['submission'])) {
      foreach ($reviewer_fields as $field) {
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
    if (empty($data['reviewer_review_status'])) {
      return '<div class="alert alert-info"><strong>Status:</strong> Pending Review</div>';
    }

    $status = $data['reviewer_review_status'];
    $comments = $data['reviewer_comments'] ?? '';
    $reviewer = $data['reviewer_reviewer'] ?? 'Unknown';
    $review_date = $data['reviewer_review_date'] ?? '';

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