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
 * Controller for participant dashboard functionality.
 * 
 * Provides participant-specific conference features:
 * - View upcoming conferences
 * - Register for conferences
 * - Submit conference forms (abstracts, travel, etc.) AFTER registration
 * - Track conference participation and form submission status
 */
class ParticipantDashboardController extends ControllerBase {

  /**
   * Participant dashboard - main landing page.
   */
  public function participantDashboard() {
    $current_user = $this->currentUser();
    $user_name = $current_user->getDisplayName();
    $uid = $current_user->id();
    $user = User::load($uid);
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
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
    
    // Add custom CSS for profile pictures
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
      'participant_dashboard_styles',
    ];
    
    // Header with Bootstrap
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-5 fw-bold mb-2">👋 Welcome, ' . htmlspecialchars($user_name) . '</h1>
            <p class="lead mb-0">Discover conferences, register, and manage your participation</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-5 px-3 py-2">
              <i class="bi bi-ticket-perforated"></i> Participant
            </span>
          </div>
        </div>
      </div>',
    ];
    
    // Two column layout with Bootstrap
    $build['dashboard_layout'] = [
      '#markup' => '<div class="container-fluid"><div class="row g-4">',
    ];
    
    // LEFT SIDEBAR: Profile + Registered Conferences
    $build['left_sidebar'] = [
      '#markup' => '<div class="col-lg-3 col-md-4">
        ' . $this->getUserProfileCard($user) . '
        ' . $this->getRegisteredConferencesList($uid) . '
      </div>',
    ];
    
    // RIGHT CONTENT: Upcoming Conferences (default view)
    $build['right_content'] = [
      '#markup' => '<div class="col-lg-9 col-md-8">
        ' . $this->getUpcomingConferencesGrid($uid) . '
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
   * Get registered conferences list for sidebar.
   */
  protected function getRegisteredConferencesList($uid) {
    $conferences = $this->getUserRegisteredConferences($uid);
    
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-ticket-perforated"></i> My Conferences <span class="badge bg-light text-success">' . count($conferences) . '</span></h5>
      </div>
      <div class="card-body p-0">';
    
    if (empty($conferences)) {
      $output .= '<div class="text-center py-4 px-3">
        <p class="text-muted mb-2">You haven\'t registered for any conferences yet.</p>
        <p class="small text-muted">Browse upcoming conferences to get started!</p>
      </div>';
    } else {
      $output .= '<div class="list-group list-group-flush">';
      
      foreach ($conferences as $conference) {
        $nid = $conference->id();
        $title = $conference->getTitle();
        $status = $conference->get('field_conference_status')->value ?? 'unknown';
        
        // Status badge - show all statuses
        $status_badges_map = [
          'active' => '<span class="badge bg-success">Active</span>',
          'registration_open' => '<span class="badge bg-success">Open</span>',
          'upcoming' => '<span class="badge bg-info">Upcoming</span>',
          'ongoing' => '<span class="badge bg-primary">Ongoing</span>',
          'registration_closed' => '<span class="badge bg-warning text-dark">Closed</span>',
          'completed' => '<span class="badge bg-dark">Completed</span>',
          'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
          'postponed' => '<span class="badge bg-secondary">Postponed</span>',
        ];
        $status_badge = $status_badges_map[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
        
        // Get dates
        $dates_display = 'Dates TBA';
        if ($conference->hasField('field_conference_dates') && !$conference->get('field_conference_dates')->isEmpty()) {
          $dates = $conference->get('field_conference_dates')->first();
          $start = $dates->get('value')->getValue();
          
          if ($start) {
            $start_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $start);
            if ($start_date) {
              $dates_display = $start_date->format('M j, Y');
            }
          }
        }
        
        $output .= '<a href="/participant/conference/' . $nid . '" class="list-group-item list-group-item-action" data-conference-id="' . $nid . '">
            <div class="d-flex w-100 justify-content-between align-items-start">
              <div class="flex-grow-1">
                <h6 class="mb-1 fw-bold">' . htmlspecialchars($title) . '</h6>
                <p class="mb-1 small text-muted"><i class="bi bi-calendar3"></i> ' . htmlspecialchars($dates_display) . '</p>
              </div>
              <div>' . $status_badge . '</div>
            </div>
          </a>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div></div>';
    
    return $output;
  }
  
  /**
   * Get upcoming conferences grid for main content.
   */
  protected function getUpcomingConferencesGrid($uid) {
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-white">
        <h3 class="mb-1"><i class="bi bi-calendar-event"></i> Upcoming Conferences</h3>
        <p class="text-muted mb-0 small">Browse and register for upcoming academic conferences</p>
      </div>
      <div class="card-body">';
    
    try {
      // Get current date for filtering
      $current_date = new \DateTime('now');
      $current_timestamp = $current_date->format('Y-m-d\TH:i:s');
      
      // Query all conferences where:
      // 1. Conference is published
      // 2. End date is today or in the future (conference hasn't ended yet)
      // 3. NO status filter - show all (upcoming, registration_open, cancelled, etc.)
      //    Users can see cancelled conferences but won't be able to register
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->condition('status', 1)
        ->condition('field_conference_dates.end_value', $current_timestamp, '>=')
        ->sort('field_conference_dates.value', 'ASC')
        ->accessCheck(FALSE);
      
      // Use pager for pagination
      $query->pager(21);
      $nids = $query->execute();
      
      if (empty($nids)) {
        $output .= '<div class="text-center py-5">
          <div class="mb-3">
            <i class="bi bi-inbox" style="font-size: 4rem; color: #6c757d;"></i>
          </div>
          <h4 class="text-muted">No Upcoming Conferences</h4>
          <p class="text-muted">Check back later for new conferences to register for.</p>
        </div>';
      } else {
        $conferences = Node::loadMultiple($nids);
        $output .= '<div class="row g-4">';
        
        foreach ($conferences as $conference) {
          $output .= $this->renderConferenceCard($conference, $uid, false);
        }
        
        $output .= '</div>';
        
        // Add pagination
        $pager = [
          '#type' => 'pager',
          '#quantity' => 5,
        ];
        $output .= \Drupal::service('renderer')->render($pager);
      }
      
    } catch (\Exception $e) {
      $output .= '<div class="alert alert-danger">Unable to load conferences.</div>';
    }
    
    $output .= '</div></div>';
    
    return $output;
  }

  /**
   * Conference-specific details page for participant.
   * Shows all forms for a specific conference with completion status.
   */
  public function conferenceDetails($node) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();
    
    if (!$node || $node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Check if user has registered
    $has_registered = $this->hasUserRegistered($node->id(), $uid);
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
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
    
    // Get conference details
    $title = $node->getTitle();
    $status = $node->get('field_conference_status')->value ?? 'unknown';
    $venue = $node->hasField('field_venue') && !$node->get('field_venue')->isEmpty()
      ? $node->get('field_venue')->value
      : 'TBA';
    $description = $node->hasField('body') && !$node->get('body')->isEmpty()
      ? $node->get('body')->value
      : '';
    
    // Get dates
    $dates_display = 'Dates TBA';
    $start_date_formatted = '';
    $end_date_formatted = '';
    if ($node->hasField('field_conference_dates') && !$node->get('field_conference_dates')->isEmpty()) {
      $dates = $node->get('field_conference_dates')->first();
      $start = $dates->get('value')->getValue();
      $end = $dates->get('end_value')->getValue();
      
      if ($start && $end) {
        $start_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $start);
        $end_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $end);
        
        if ($start_date && $end_date) {
          $dates_display = $start_date->format('M j') . ' - ' . $end_date->format('M j, Y');
          $start_date_formatted = $start_date->format('F j, Y');
          $end_date_formatted = $end_date->format('F j, Y');
        }
      }
    }
    
    // Get status badge HTML
    $status_badges = [
      'active' => '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Active</span>',
      'registration_open' => '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Registration Open</span>',
      'upcoming' => '<span class="badge bg-info"><i class="bi bi-calendar-event"></i> Upcoming</span>',
      'ongoing' => '<span class="badge bg-primary"><i class="bi bi-clock-history"></i> Ongoing</span>',
      'registration_closed' => '<span class="badge bg-warning text-dark"><i class="bi bi-lock"></i> Registration Closed</span>',
      'completed' => '<span class="badge bg-dark"><i class="bi bi-check-all"></i> Completed</span>',
      'cancelled' => '<span class="badge bg-danger"><i class="bi bi-x-circle"></i> Cancelled</span>',
      'postponed' => '<span class="badge bg-secondary"><i class="bi bi-pause-circle"></i> Postponed</span>',
    ];
    $status_badge = $status_badges[$status] ?? '<span class="badge bg-secondary">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) . '</span>';
    
    // Calculate stats
    $stats = $this->calculateConferenceStats($node, $uid);
    
    // Header with back button
    $output = '<div class="container-fluid">
      <div class="mb-3">
        <a href="/participant/conference-dashboard" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
      </div>';
    
    // Stats bar at top
    $registration_status_badge = $has_registered 
      ? '<span class="badge bg-success fs-6"><i class="bi bi-check-circle-fill"></i> Registered</span>'
      : '<span class="badge bg-warning text-dark fs-6"><i class="bi bi-exclamation-triangle-fill"></i> Not Registered</span>';
    
    $output .= '<div class="card shadow-sm mb-4 border-primary">
      <div class="card-body bg-light">
        <div class="row g-3 align-items-center">
          <div class="col-md-4">
            <div class="d-flex align-items-center">
              <i class="bi bi-clipboard-check fs-3 text-primary me-3"></i>
              <div>
                <div class="fs-4 fw-bold text-primary">' . $stats['completed'] . ' / ' . $stats['total'] . '</div>
                <div class="text-muted small">Forms Completed</div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="d-flex align-items-center">
              <i class="bi bi-person-check fs-3 text-success me-3"></i>
              <div>
                <div class="mb-1">' . $registration_status_badge . '</div>
                <div class="text-muted small">Registration Status</div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="d-flex align-items-center">
              <i class="bi bi-flag fs-3 text-info me-3"></i>
              <div>
                <div class="mb-1">' . $status_badge . '</div>
                <div class="text-muted small">Conference Status</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>';
    
    // Two-column layout: Left sidebar (conference info) + Right content (forms)
    $output .= '<div class="row g-4">
      <!-- Left Sidebar: Conference Information -->
      <div class="col-lg-4">
        <div class="card shadow-sm h-100">
          <div class="card-header bg-primary text-white">
            <h4 class="mb-0 text-white"><i class="bi bi-info-circle"></i> Conference Details</h4>
          </div>
          <div class="card-body">
            <h3 class="h5 fw-bold mb-3">' . htmlspecialchars($title) . '</h3>
            
            <div class="mb-3">
              <h6 class="text-muted mb-2"><i class="bi bi-calendar3"></i> Dates</h6>
              <p class="mb-0"><strong>Start:</strong> ' . htmlspecialchars($start_date_formatted ?: 'TBA') . '</p>
              <p class="mb-0"><strong>End:</strong> ' . htmlspecialchars($end_date_formatted ?: 'TBA') . '</p>
            </div>
            
            <div class="mb-3">
              <h6 class="text-muted mb-2"><i class="bi bi-geo-alt"></i> Venue</h6>
              <p class="mb-0">' . htmlspecialchars($venue) . '</p>
            </div>';
    
    if ($description) {
      $output .= '<div class="mb-3">
        <h6 class="text-muted mb-2"><i class="bi bi-file-text"></i> Description</h6>
        <div class="small">' . substr(strip_tags($description), 0, 300) . '...</div>
      </div>';
    }
    
    $output .= '<div class="mb-3">
        <h6 class="text-muted mb-2"><i class="bi bi-flag"></i> Status</h6>
        ' . $status_badge . '
      </div>';
    
    // Register button (if not registered and status allows)
    if (!$has_registered && !in_array($status, ['cancelled', 'completed', 'postponed'])) {
      $output .= '<div class="d-grid gap-2 mt-4">
        <a href="/participant/conference/' . $node->id() . '/register" class="btn btn-primary btn-lg">
          <i class="bi bi-ticket-perforated"></i> Register Now
        </a>
      </div>';
    } elseif (!$has_registered) {
      $output .= '<div class="alert alert-secondary mt-4">
        <i class="bi bi-info-circle"></i> Registration is not available for this conference.
      </div>';
    }
    
    $output .= '</div>
        </div>
      </div>
      
      <!-- Right Content: Forms List -->
      <div class="col-lg-8">';
    
    if (!$has_registered) {
      $output .= '<div class="alert alert-warning shadow-sm">
        <h5 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> Registration Required</h5>
        <p class="mb-0">Please register for the conference to access and submit other forms.</p>
      </div>';
    } else {
      $output .= $this->getConferenceFormsSection($node, $uid);
    }
    
    $output .= '</div>
    </div>
  </div>';
    
    $build['content'] = [
      '#markup' => $output,
    ];
    
    return $build;
  }
  
  /**
   * Calculate form completion statistics for a conference.
   */
  protected function calculateConferenceStats($conference, $uid) {
    $total = 0;
    $completed = 0;
    $nid = $conference->id();
    $webform_ids_counted = [];
    
    // Check registration form (from legacy field)
    if ($conference->hasField('field_registration_form') && !$conference->get('field_registration_form')->isEmpty()) {
      $webform = $conference->get('field_registration_form')->entity;
      if ($webform) {
        $total++;
        if ($this->hasUserSubmittedForm($webform->id(), $uid, $conference->id())) {
          $completed++;
        }
        $webform_ids_counted[] = $webform->id();
      }
    }
    
    // Check abstract form (from legacy field)
    if ($conference->hasField('field_abstract_submission_form') && !$conference->get('field_abstract_submission_form')->isEmpty()) {
      $webform = $conference->get('field_abstract_submission_form')->entity;
      if ($webform) {
        $total++;
        if ($this->hasUserSubmittedForm($webform->id(), $uid, $conference->id())) {
          $completed++;
        }
        $webform_ids_counted[] = $webform->id();
      }
    }
    
    // Check travel form (from legacy field)
    if ($conference->hasField('field_travel_form') && !$conference->get('field_travel_form')->isEmpty()) {
      $webform = $conference->get('field_travel_form')->entity;
      if ($webform) {
        $total++;
        if ($this->hasUserSubmittedForm($webform->id(), $uid, $conference->id())) {
          $completed++;
        }
        $webform_ids_counted[] = $webform->id();
      }
    }
    
    // Check additional forms assigned via third_party_settings
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    foreach ($all_webforms as $webform_id => $webform) {
      // Skip if already counted
      if (in_array($webform_id, $webform_ids_counted)) {
        continue;
      }
      
      // Check if this webform is assigned to this conference
      $webform_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      
      if ($webform_conference == $nid) {
        $total++;
        if ($this->hasUserSubmittedForm($webform_id, $uid, $nid)) {
          $completed++;
        }
        $webform_ids_counted[] = $webform_id;
      }
    }
    
    return [
      'total' => $total,
      'completed' => $completed,
      'percentage' => $total > 0 ? round(($completed / $total) * 100) : 0,
    ];
  }
  
  /**
   * Get conference forms section with completion status.
   */
  protected function getConferenceFormsSection($conference, $uid) {
    $nid = $conference->id();
    $output = '<div class="card shadow-sm">
      <div class="card-header bg-white">
        <h3 class="mb-1"><i class="bi bi-clipboard-check"></i> Conference Forms</h3>
        <p class="text-muted mb-0 small">Complete all required forms for this conference</p>
      </div>
      <div class="card-body">
        <div class="row g-4">';
    
    // Get all forms for this conference
    $forms = [];
    $webform_ids_added = []; // Track which webforms we've already added to avoid duplicates
    
    // Registration form (from legacy field)
    if ($conference->hasField('field_registration_form') && !$conference->get('field_registration_form')->isEmpty()) {
      $webform = $conference->get('field_registration_form')->entity;
      if ($webform) {
        $forms[] = [
          'type' => 'registration',
          'label' => 'Conference Registration',
          'icon' => '🎫',
          'webform' => $webform,
          'required' => true,
        ];
        $webform_ids_added[] = $webform->id();
      }
    }
    
    // Abstract form (from legacy field)
    if ($conference->hasField('field_abstract_submission_form') && !$conference->get('field_abstract_submission_form')->isEmpty()) {
      $webform = $conference->get('field_abstract_submission_form')->entity;
      \Drupal::logger('avt_conference')->notice('Abstract form check: webform = @webform', [
        '@webform' => $webform ? $webform->id() : 'NULL',
      ]);
      if ($webform) {
        $forms[] = [
          'type' => 'abstract',
          'label' => 'Abstract Submission',
          'icon' => '📝',
          'webform' => $webform,
          'required' => false,
        ];
        $webform_ids_added[] = $webform->id();
      }
    }
    
    // Travel form (from legacy field)
    if ($conference->hasField('field_travel_form') && !$conference->get('field_travel_form')->isEmpty()) {
      $webform = $conference->get('field_travel_form')->entity;
      if ($webform) {
        $forms[] = [
          'type' => 'travel',
          'label' => 'Travel Request',
          'icon' => '✈️',
          'webform' => $webform,
          'required' => false,
        ];
        $webform_ids_added[] = $webform->id();
      }
    }
    
    // Accommodations form - Check if field exists before accessing
    if ($conference->hasField('field_accommodations_form')) {
      try {
        if (!$conference->get('field_accommodations_form')->isEmpty()) {
          $webform = $conference->get('field_accommodations_form')->entity;
          if ($webform) {
            $forms[] = [
              'type' => 'accommodations',
              'label' => 'Accommodations',
              'icon' => '🏨',
              'webform' => $webform,
              'required' => false,
            ];
            $webform_ids_added[] = $webform->id();
          }
        }
      } catch (\Exception $e) {
        // Field exists but there's an issue accessing it, skip silently
        \Drupal::logger('avt_conference')->warning('Error accessing field_accommodations_form: @message', ['@message' => $e->getMessage()]);
      }
    }
    
    // Payment form
    if ($conference->hasField('field_payment_form') && !$conference->get('field_payment_form')->isEmpty()) {
      $webform = $conference->get('field_payment_form')->entity;
      if ($webform) {
        $forms[] = [
          'type' => 'payment',
          'label' => 'Payment Proof',
          'icon' => '💳',
          'webform' => $webform,
          'required' => false,
        ];
        $webform_ids_added[] = $webform->id();
      }
    }
    
    // Get additional forms assigned via webform settings (third_party_settings)
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    foreach ($all_webforms as $webform_id => $webform) {
      // Skip if already added
      if (in_array($webform_id, $webform_ids_added)) {
        continue;
      }
      
      // Check if this webform is assigned to this conference via third_party_settings
      $webform_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      
      if ($webform_conference == $nid) {
        // Use webform title as label and a generic icon
        $forms[] = [
          'type' => 'custom',
          'label' => $webform->label(),
          'icon' => '📋',
          'webform' => $webform,
          'required' => false,
        ];
        $webform_ids_added[] = $webform_id;
      }
    }
    
    // Render each form card
    foreach ($forms as $form_info) {
      $webform = $form_info['webform'];
      $completed = $this->hasUserSubmittedForm($webform->id(), $uid, $nid);
      
      // Default status for non-abstract forms
      $status_class = $completed ? 'completed' : 'not-started';
      $status_icon = $completed ? '✅' : '⏳';
      $status_text = $completed ? 'Submitted' : 'Not Started';
      $required_badge = $form_info['required'] ? '<span class="badge bg-danger">Required</span>' : '';
      
      // Check if this is an abstract submission and get its workflow status
      $abstract_status_info = NULL;
      $can_edit_abstract = FALSE;
      $status_display = [];
      $is_abstract = ($form_info['type'] === 'abstract' || strpos(strtolower($webform->id()), 'abstract') !== FALSE);
      
      if ($is_abstract && $completed) {
        try {
          $abstractStatusService = \Drupal::service('avt_conference.abstract_status');
          
          // Look up abstract by author and conference (not by webform submission)
          $abstract_submission = $abstractStatusService->getLatestByAuthorAndConference($uid, $nid);
          
          if ($abstract_submission) {
            // Abstract is tracked - show workflow status
            $abstract_status_info = $abstract_submission;
            $can_edit_abstract = $abstractStatusService->canAuthorEdit($abstract_submission->id, $uid);
            
            // Override status with workflow state
            $status_display = $this->getAbstractStatusDisplay($abstract_submission->status);
            $status_icon = $status_display['icon'];
            $status_text = $status_display['text'];
            $status_class = $status_display['class'];
            
            // Get the submission ID for version history link
            $submission_id = $abstract_submission->webform_submission_id;
          } else {
            // Abstract submitted but not tracked yet (legacy submission)
            $status_icon = '📋';
            $status_text = 'Submitted (Processing)';
            $status_class = 'submitted';
            $submission_id = $this->getLatestSubmissionId($webform->id(), $uid, $nid);
          }
        } catch (\Exception $e) {
          // Service not available - show generic submitted status
          $status_icon = '📋';
          $status_text = 'Submitted';
          $status_class = 'submitted';
        }
      }
      
      // Define route map for forms with dedicated fields on conference node
      // Note: accommodations removed - now uses generic custom form route
      $route_map = [
        'registration' => '/participant/conference/' . $nid . '/register',
        'abstract' => '/participant/conference/' . $nid . '/abstract',
        'travel' => '/participant/conference/' . $nid . '/travel',
        'payment' => '/participant/conference/' . $nid . '/payment',
      ];
      
      $action_button = '';
      if ($completed) {
        // Try to detect form type from webform ID for completed forms
        $webform_id_lower = strtolower($webform->id());
        $detected_type = null;
        
        if (strpos($webform_id_lower, 'accommodat') !== false) {
          $detected_type = 'accommodations';
        } elseif (strpos($webform_id_lower, 'payment') !== false || strpos($webform_id_lower, 'proof') !== false) {
          $detected_type = 'payment';
        } elseif (strpos($webform_id_lower, 'travel') !== false) {
          $detected_type = 'travel';
        } elseif (strpos($webform_id_lower, 'abstract') !== false) {
          $detected_type = 'abstract';
        } elseif (strpos($webform_id_lower, 'registration') !== false || strpos($webform_id_lower, 'register') !== false) {
          $detected_type = 'registration';
        }
        
        // Use detected type or original type
        $form_type = $detected_type ?? $form_info['type'];
        
        // Use conference route if available, otherwise use the generic conference form route
        if (isset($route_map[$form_type])) {
          $view_url = $route_map[$form_type];
        } else {
          // For custom forms, use the generic conference form route which will show the submitted data
          $view_url = '/participant/conference/' . $nid . '/form/' . $webform->id();
        }
        
        $action_button = '<a href="' . $view_url . '" class="btn btn-outline-secondary w-100">
          <i class="bi bi-eye"></i> View Submission
        </a>';
      } else {
        
        // Try to detect form type from webform ID for custom forms
        $webform_id_lower = strtolower($webform->id());
        $detected_type = null;
        
        if (strpos($webform_id_lower, 'accommodat') !== false) {
          $detected_type = 'accommodations';
        } elseif (strpos($webform_id_lower, 'payment') !== false || strpos($webform_id_lower, 'proof') !== false) {
          $detected_type = 'payment';
        } elseif (strpos($webform_id_lower, 'travel') !== false) {
          $detected_type = 'travel';
        } elseif (strpos($webform_id_lower, 'abstract') !== false) {
          $detected_type = 'abstract';
        } elseif (strpos($webform_id_lower, 'registration') !== false || strpos($webform_id_lower, 'register') !== false) {
          $detected_type = 'registration';
        }
        
        // Use detected type or original type, fallback to custom URL
        $form_type = $detected_type ?? $form_info['type'];
        
        if (isset($route_map[$form_type])) {
          $form_url = $route_map[$form_type];
        } else {
          // For custom forms that don't match any type, use the generic conference form route
          $form_url = '/participant/conference/' . $nid . '/form/' . $webform->id();
        }
        
        // Check if user has registered (for non-registration forms)
        $has_registration = $this->hasUserRegistered($nid, $uid);
        
        if (!$has_registration && $form_type !== 'registration') {
          // Show disabled button with registration requirement
          $action_button = '<div class="alert alert-warning p-2 mb-2 small">
            <i class="bi bi-exclamation-circle"></i> Registration required first
          </div>
          <a href="/participant/conference/' . $nid . '/register" class="btn btn-outline-primary w-100">
            <i class="bi bi-pencil-square"></i> Register First
          </a>';
        } else {
          $action_button = '<a href="' . $form_url . '" class="btn btn-primary w-100">
            <i class="bi bi-pencil-square"></i> Submit Form
          </a>';
        }
      }
      
      // Determine card styling based on status
      $card_border = 'border-secondary';
      $header_bg = 'bg-light';
      
      if ($abstract_status_info && !empty($status_display)) {
        // Use workflow status colors for abstracts
        $status_colors = [
          'accepted' => ['border' => 'border-success', 'bg' => 'bg-success bg-opacity-10'],
          'rejected' => ['border' => 'border-danger', 'bg' => 'bg-danger bg-opacity-10'],
          'revision' => ['border' => 'border-warning', 'bg' => 'bg-warning bg-opacity-10'],
          'under-review' => ['border' => 'border-primary', 'bg' => 'bg-primary bg-opacity-10'],
          'pending' => ['border' => 'border-info', 'bg' => 'bg-info bg-opacity-10'],
          'reviewed' => ['border' => 'border-secondary', 'bg' => 'bg-secondary bg-opacity-10'],
        ];
        $color_config = $status_colors[$status_class] ?? $status_colors['pending'];
        $card_border = $color_config['border'];
        $header_bg = $color_config['bg'];
      } elseif ($is_abstract && $completed) {
        // Abstract submitted but pending workflow
        $card_border = 'border-info';
        $header_bg = 'bg-info bg-opacity-10';
      } elseif ($completed) {
        // Non-abstract forms that are completed
        $card_border = 'border-success';
        $header_bg = 'bg-success bg-opacity-10';
      } else {
        // Not started
        $card_border = 'border-secondary';
        $header_bg = 'bg-light';
      }
      
      // All forms use col-6 for consistent 2-column layout
      $output .= '<div class="col-md-6 mb-4">
        <div class="card h-100 shadow-sm ' . $card_border . ' border-2">
          <div class="card-header ' . $header_bg . '">
            <div class="d-flex justify-content-between align-items-center">
              <h5 class="mb-0">' . $form_info['icon'] . ' ' . htmlspecialchars($form_info['label']) . '</h5>
              ' . $required_badge . '
            </div>
          </div>
          <div class="card-body">';
      
      // Status badge and message
      if ($abstract_status_info && !empty($status_display)) {
        // Abstract with workflow tracking - show detailed status
        $output .= '<div class="mb-3">
              <div class="d-flex align-items-center mb-2">
                <span class="fs-3 me-2">' . $status_display['icon'] . '</span>
                <div>
                  <span class="badge bg-' . $status_display['color'] . ' fs-6">' . $status_display['text'] . '</span>
                  <br><small class="text-muted">Version ' . $abstract_status_info->version_number . ' • Submitted ' . date('M j, Y', $abstract_status_info->created_at) . '</small>
                </div>
              </div>
              <div class="alert alert-' . $status_display['color'] . ' p-2 small mb-2">
                ' . $status_display['message'] . '
              </div>
            </div>';
      } elseif ($is_abstract && $completed) {
        // Abstract submitted but not in workflow (legacy or processing)
        $output .= '<div class="mb-3">
              <div class="d-flex align-items-center mb-2">
                <span class="fs-3 me-2">📋</span>
                <div>
                  <span class="badge bg-info fs-6">' . $status_icon . ' ' . $status_text . '</span>
                </div>
              </div>
              <div class="alert alert-info p-2 small mb-2">
                Your abstract has been submitted. It will be assigned for review shortly.
              </div>
            </div>';
      } else {
        // Regular forms or not started
        $badge_color = 'bg-secondary';
        if ($completed) {
          $badge_color = 'bg-success';
        }
        
        $output .= '<div class="mb-3">
              <span class="badge ' . $badge_color . ' fs-6">
                ' . $status_icon . ' ' . $status_text . '
              </span>
            </div>';
      }
      
      $output .= '<p class="card-text text-muted small">' . htmlspecialchars($webform->getDescription() ?: 'Complete this form for conference participation') . '</p>';
      
      // Simple revision notice (if revision required)
      if ($abstract_status_info && $can_edit_abstract) {
        $output .= '<div class="alert alert-warning p-2 small mb-2">
              <i class="bi bi-exclamation-triangle-fill me-1"></i>
              <strong>Action Required:</strong> Please review the feedback and resubmit your abstract.
            </div>';
      }
      
      $output .= '</div>
          <div class="card-footer bg-transparent">';
      
      // Action buttons
      if ($can_edit_abstract) {
        $output .= '<a href="/participant/conference/' . $nid . '/abstract/resubmit" class="btn btn-warning w-100 mb-2">
              <i class="bi bi-pencil"></i> Edit & Resubmit
            </a>';
      }
      
      $output .= $action_button;
      
      // View history link for abstracts
      if ($abstract_status_info) {
        $output .= '<a href="/conference/abstract/' . $submission_id . '/versions" class="btn btn-outline-secondary btn-sm w-100 mt-2">
              <i class="bi bi-clock-history"></i> View History
            </a>';
      }
      
      $output .= '</div>
        </div>
      </div>';
    }
    
    if (empty($forms)) {
      $output .= '<div class="col-12">
        <div class="alert alert-info text-center">
          <i class="bi bi-info-circle"></i> No forms have been configured for this conference yet.
        </div>
      </div>';
    }
    
    $output .= '</div></div></div>';
    
    return $output;
  }

  /**
   * Render a conference card.
   */
  protected function renderConferenceCard($conference, $uid, $is_registered) {
    $nid = $conference->id();
    $title = $conference->getTitle();
    $status = $conference->get('field_conference_status')->value ?? 'unknown';
    $venue = $conference->hasField('field_venue') && !$conference->get('field_venue')->isEmpty()
      ? $conference->get('field_venue')->value
      : 'TBA';
    
    // Get dates
    $dates_display = 'Dates TBA';
    if ($conference->hasField('field_conference_dates') && !$conference->get('field_conference_dates')->isEmpty()) {
      $dates = $conference->get('field_conference_dates')->first();
      $start = $dates->get('value')->getValue();
      $end = $dates->get('end_value')->getValue();
      
      if ($start && $end) {
        $start_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $start);
        $end_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $end);
        
        if ($start_date && $end_date) {
          $dates_display = $start_date->format('M j') . ' - ' . $end_date->format('M j, Y');
        }
      }
    }
    
    // Status badge - include all possible statuses
    $status_badges = [
      'active' => '<span class="badge bg-success">Active</span>',
      'upcoming' => '<span class="badge bg-info">Upcoming</span>',
      'registration_open' => '<span class="badge bg-success">Registration Open</span>',
      'registration_closed' => '<span class="badge bg-warning text-dark">Registration Closed</span>',
      'ongoing' => '<span class="badge bg-primary">Ongoing</span>',
      'completed' => '<span class="badge bg-dark">Completed</span>',
      'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
      'postponed' => '<span class="badge bg-secondary">Postponed</span>',
    ];
    $status_badge = $status_badges[$status] ?? '<span class="badge bg-secondary">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) . '</span>';
    
    $output = '<div class="col-md-6 mb-4">';
    $output .= '<div class="card h-100 shadow-sm border-0">';
    $output .= '<div class="card-header bg-primary text-white">';
    $output .= '<h5 class="card-title mb-0 text-white">' . htmlspecialchars($title) . '</h5>';
    $output .= '</div>';
    
    $output .= '<div class="card-body">';
    $output .= '<div class="mb-2">' . $status_badge . '</div>';
    $output .= '<ul class="list-unstyled">';
    $output .= '<li class="mb-2"><i class="bi bi-calendar3 text-primary"></i> <strong>Dates:</strong> ' . htmlspecialchars($dates_display) . '</li>';
    $output .= '<li class="mb-2"><i class="bi bi-geo-alt text-primary"></i> <strong>Venue:</strong> ' . htmlspecialchars($venue) . '</li>';
    $output .= '</ul>';
    
    // If registered, show form completion status
    if ($is_registered) {
      $form_status = $this->getFormCompletionStatus($nid, $uid);
      $output .= '<hr class="my-3">';
      $output .= '<h6 class="text-muted mb-2">Form Status:</h6>';
      $output .= '<div class="list-group list-group-flush">';
      
      foreach ($form_status as $form_info) {
        $icon = $form_info['completed'] ? '✅' : '⏳';
        $badge_class = $form_info['completed'] ? 'bg-success' : 'bg-warning';
        $badge_text = $form_info['completed'] ? 'Completed' : 'Pending';
        $output .= '<div class="list-group-item px-0 py-2 border-0">';
        $output .= '<div class="d-flex justify-content-between align-items-center">';
        $output .= '<span class="small">' . $icon . ' ' . htmlspecialchars($form_info['label']) . '</span>';
        $output .= '<span class="badge ' . $badge_class . ' badge-sm">' . $badge_text . '</span>';
        $output .= '</div>';
        $output .= '</div>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div>';
    
    // Actions
    $output .= '<div class="card-footer bg-transparent">';
    $output .= '<div class="d-grid gap-2">';
    
    if ($is_registered) {
      // Show manage button for registered conferences - goes to details page
      $output .= '<a href="/participant/conference/' . $nid . '" class="btn btn-primary">
        <i class="bi bi-pencil-square"></i> Manage Forms
      </a>';
      $output .= '<a href="/node/' . $nid . '" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-info-circle"></i> View Details
      </a>';
    } else {
      // Show register button only if registration is open
      // For cancelled/completed conferences, only show details button
      $has_reg_form = !$conference->get('field_registration_form')->isEmpty();
      
      if ($status === 'cancelled') {
        // Cancelled conference - show disabled button with message
        $output .= '<button class="btn btn-secondary" disabled>
          <i class="bi bi-x-circle"></i> Registration Cancelled
        </button>';
      } elseif ($status === 'completed') {
        // Completed conference - show disabled button
        $output .= '<button class="btn btn-secondary" disabled>
          <i class="bi bi-check-circle"></i> Conference Ended
        </button>';
      } elseif ($status === 'registration_closed') {
        // Registration closed but conference upcoming
        $output .= '<button class="btn btn-warning" disabled>
          <i class="bi bi-lock"></i> Registration Closed
        </button>';
      } elseif ($has_reg_form && ($status === 'registration_open' || $status === 'upcoming')) {
        // Active registration - show register button
        $output .= '<a href="/participant/conference/' . $nid . '/register" class="btn btn-success">
          <i class="bi bi-ticket-perforated"></i> Register Now
        </a>';
      } elseif ($has_reg_form && $status === 'ongoing') {
        // Conference ongoing - check if late registration allowed
        $output .= '<a href="/participant/conference/' . $nid . '/register" class="btn btn-warning">
          <i class="bi bi-ticket-perforated"></i> Late Registration
        </a>';
      }
      
      $output .= '<a href="/participant/conference/' . $nid . '" class="btn btn-outline-primary">
        <i class="bi bi-info-circle"></i> View Details
      </a>';
    }
    
    $output .= '</div>';
    $output .= '</div>';
    $output .= '</div>';
    $output .= '</div>';
    
    return $output;
  }

  /**
   * Get conferences user has registered for.
   * Shows current and recent conferences (not completed ones from long ago).
   */
  protected function getUserRegisteredConferences($uid) {
    $registered_conferences = [];
    
    try {
      // Get current date minus 6 months to include recent past conferences
      $six_months_ago = new \DateTime('-6 months');
      $past_cutoff = $six_months_ago->format('Y-m-d\TH:i:s');
      
      // Get conference nodes where:
      // 1. Conference is published
      // 2. End date is within last 6 months or in future (excludes very old conferences)
      // 3. Sort by date descending (most recent first)
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->condition('status', 1)
        ->condition('field_conference_dates.end_value', $past_cutoff, '>=')
        ->sort('field_conference_dates.value', 'DESC')
        ->accessCheck(FALSE);
      
      $nids = $query->execute();
      
      if (empty($nids)) {
        return [];
      }
      
      $conferences = Node::loadMultiple($nids);
      
      // Check each conference for user registration
      foreach ($conferences as $conference) {
        if ($this->hasUserRegistered($conference->id(), $uid)) {
          $registered_conferences[$conference->id()] = $conference;
        }
      }
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error getting registered conferences: @message', ['@message' => $e->getMessage()]);
    }
    
    return $registered_conferences;
  }

  /**
   * Check if user has registered for a conference.
   */
  protected function hasUserRegistered($conference_id, $uid) {
    $conference = Node::load($conference_id);
    
    if (!$conference || !$conference->hasField('field_registration_form')) {
      return false;
    }
    
    if ($conference->get('field_registration_form')->isEmpty()) {
      return false;
    }
    
    $webform = $conference->get('field_registration_form')->entity;
    if (!$webform) {
      return false;
    }
    
    // Check for submissions
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $uid)
      ->condition('entity_type', 'node')
      ->condition('entity_id', $conference_id)
      ->range(0, 1)
      ->accessCheck(FALSE);
    
    $result = $query->execute();
    return !empty($result);
  }

  /**
   * Get form completion status for a conference.
   */
  protected function getFormCompletionStatus($conference_id, $uid) {
    $conference = Node::load($conference_id);
    $forms_status = [];
    
    if (!$conference) {
      return $forms_status;
    }
    
    // Check registration form
    if ($conference->hasField('field_registration_form') && !$conference->get('field_registration_form')->isEmpty()) {
      $webform = $conference->get('field_registration_form')->entity;
      if ($webform) {
        $forms_status[] = [
          'label' => 'Registration',
          'webform_id' => $webform->id(),
          'completed' => $this->hasUserSubmittedForm($webform->id(), $uid, $conference_id),
        ];
      }
    }
    
    // Check abstract form
    if ($conference->hasField('field_abstract_submission_form') && !$conference->get('field_abstract_submission_form')->isEmpty()) {
      $webform = $conference->get('field_abstract_submission_form')->entity;
      if ($webform) {
        $forms_status[] = [
          'label' => 'Abstract Submission',
          'webform_id' => $webform->id(),
          'completed' => $this->hasUserSubmittedForm($webform->id(), $uid, $conference_id),
        ];
      }
    }
    
    // Check travel form
    if ($conference->hasField('field_travel_form') && !$conference->get('field_travel_form')->isEmpty()) {
      $webform = $conference->get('field_travel_form')->entity;
      if ($webform) {
        $forms_status[] = [
          'label' => 'Travel Request',
          'webform_id' => $webform->id(),
          'completed' => $this->hasUserSubmittedForm($webform->id(), $uid, $conference_id),
        ];
      }
    }
    
    return $forms_status;
  }

  /**
   * Check if user has submitted a specific form for a conference.
   */
  protected function hasUserSubmittedForm($webform_id, $uid, $conference_id) {
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform_id)
      ->condition('uid', $uid)
      ->condition('entity_type', 'node')
      ->condition('entity_id', $conference_id)
      ->range(0, 1)
      ->accessCheck(FALSE);
    
    $result = $query->execute();
    return !empty($result);
  }

  /**
   * Get latest submission ID for a user's form submission.
   */
  protected function getLatestSubmissionId($webform_id, $uid, $conference_id) {
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform_id)
      ->condition('uid', $uid)
      ->condition('entity_type', 'node')
      ->condition('entity_id', $conference_id)
      ->sort('sid', 'DESC')
      ->range(0, 1)
      ->accessCheck(FALSE);
    
    $result = $query->execute();
    return !empty($result) ? reset($result) : NULL;
  }

  /**
   * Get forms by type (registration, abstract, travel).
   */
  protected function getFormsByType($type) {
    $forms = [];
    
    try {
      // Map type to field name
      $field_map = [
        'registration' => 'field_registration_form',
        'abstract' => 'field_abstract_submission_form',
        'travel' => 'field_travel_form',
      ];
      
      if (!isset($field_map[$type])) {
        return $forms;
      }
      
      $field_name = $field_map[$type];
      
      // Get all conferences
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->condition('status', 1)
        ->accessCheck(FALSE);
      
      $nids = $query->execute();
      
      if (empty($nids)) {
        return $forms;
      }
      
      $conferences = Node::loadMultiple($nids);
      
      foreach ($conferences as $conference) {
        if ($conference->hasField($field_name) && !$conference->get($field_name)->isEmpty()) {
          $webform = $conference->get($field_name)->entity;
          if ($webform) {
            $forms[$webform->id()] = $webform;
          }
        }
      }
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error getting forms by type: @message', ['@message' => $e->getMessage()]);
    }
    
    return $forms;
  }
  
  /**
   * Get user-friendly status display for abstract workflow.
   */
  protected function getAbstractStatusDisplay($status) {
    $status_map = [
      'pending' => [
        'icon' => '📋',
        'text' => 'Submitted - Pending Review',
        'class' => 'pending',
        'color' => 'info',
        'message' => 'Your abstract has been submitted and is waiting for review assignment.',
      ],
      'under_review' => [
        'icon' => '👀',
        'text' => 'Under Review',
        'class' => 'under-review',
        'color' => 'primary',
        'message' => 'Your abstract is currently being reviewed by our committee.',
      ],
      'reviewed' => [
        'icon' => '✓',
        'text' => 'Review Completed',
        'class' => 'reviewed',
        'color' => 'secondary',
        'message' => 'All reviews have been completed. Awaiting final decision.',
      ],
      'accepted' => [
        'icon' => '✅',
        'text' => 'Accepted',
        'class' => 'accepted',
        'color' => 'success',
        'message' => 'Congratulations! Your abstract has been accepted.',
      ],
      'rejected' => [
        'icon' => '❌',
        'text' => 'Not Accepted',
        'class' => 'rejected',
        'color' => 'danger',
        'message' => 'Unfortunately, your abstract was not accepted at this time.',
      ],
      'revision_required' => [
        'icon' => '✏️',
        'text' => 'Revision Required',
        'class' => 'revision',
        'color' => 'warning',
        'message' => 'Please review the feedback and resubmit your abstract.',
      ],
    ];
    
    return $status_map[$status] ?? [
      'icon' => '⏳',
      'text' => 'Processing',
      'class' => 'processing',
      'color' => 'secondary',
      'message' => 'Your submission is being processed.',
    ];
  }

  /**
   * Title callback for conference details page.
   */
  public function getConferenceTitle($node) {
    if ($node && $node->bundle() === 'conference') {
      return $node->getTitle();
    }
    return 'Conference Details';
  }

}
