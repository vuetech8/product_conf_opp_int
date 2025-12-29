<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\Component\Render\MarkupInterface;
use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Render\Markup;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for conference registration pages.
 */
class ConferenceRegistrationController extends ControllerBase {

  /**
   * Conference registration dashboard.
   */
  public function registrationDashboard(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    $current_user = $this->currentUser();
    
    // Dashboard header
    $build['header'] = [
      '#markup' => '<div class="conference-dashboard-header">
        <h1>Conference Dashboard</h1>
        <h2>' . $node->getTitle() . '</h2>
        <div class="user-info">
          <p>Welcome, <strong>' . $current_user->getAccountName() . '</strong></p>
          <p class="conference-dates">' . $this->getConferenceDates($node) . '</p>
        </div>
      </div>',
    ];
    
    // Progress overview
    $build['progress'] = [
      '#markup' => $this->getProgressOverview($node, $current_user),
    ];
    
    // Quick actions
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-quick-actions">
        <h3>Quick Actions</h3>
        <div class="action-grid">',
    ];
    
    // Registration status and action
    $registration_webform = avt_conference_get_form_by_type($node->id(), 'registration');
    if ($registration_webform) {
      $webform = $registration_webform;
      if ($webform) {
        $registration_status = $this->getSubmissionStatus($webform, $current_user, $node);
        $build['registration_card'] = [
          '#markup' => '<div class="dashboard-card registration-card">
            <div class="card-header">
              <h4>Conference Registration</h4>
              <span class="status-badge ' . $registration_status['class'] . '">' . $registration_status['text'] . '</span>
            </div>
            <div class="card-body">
              <p>' . $registration_status['description'] . '</p>
              <div class="card-actions">
                <a href="' . $node->toUrl()->toString() . '#registration" class="button button--primary">Register Now</a>
                <a href="' . Url::fromRoute('avt_conference.conference_register', ['node' => $node->id()])->toString() . '" class="button button--secondary">Standalone Form</a>
              </div>
            </div>
          </div>',
        ];
      }
    }
    
    // Abstract submission status and action
    $abstract_webform = avt_conference_get_form_by_type($node->id(), 'abstract');
    if ($abstract_webform) {
      $webform = $abstract_webform;
      if ($webform) {
        $abstract_status = $this->getSubmissionStatus($webform, $current_user, $node);
        $build['abstract_card'] = [
          '#markup' => '<div class="dashboard-card abstract-card">
            <div class="card-header">
              <h4>Abstract Submission</h4>
              <span class="status-badge ' . $abstract_status['class'] . '">' . $abstract_status['text'] . '</span>
            </div>
            <div class="card-body">
              <p>' . $abstract_status['description'] . '</p>
              <div class="card-actions">
                <a href="' . Url::fromRoute('avt_conference.conference_abstract', ['node' => $node->id()])->toString() . '" class="button button--primary">Submit Abstract</a>
              </div>
            </div>
          </div>',
        ];
      }
    }
    
    // Travel arrangements status and action
    $travel_webform = avt_conference_get_form_by_type($node->id(), 'other');
    if ($travel_webform) {
      $webform = $travel_webform;
      if ($webform) {
        $travel_status = $this->getSubmissionStatus($webform, $current_user, $node);
        $build['travel_card'] = [
          '#markup' => '<div class="dashboard-card travel-card">
            <div class="card-header">
              <h4>Travel Arrangements</h4>
              <span class="status-badge ' . $travel_status['class'] . '">' . $travel_status['text'] . '</span>
            </div>
            <div class="card-body">
              <p>' . $travel_status['description'] . '</p>
              <div class="card-actions">
                <a href="' . Url::fromRoute('avt_conference.conference_travel', ['node' => $node->id()])->toString() . '" class="button button--primary">Travel Form</a>
              </div>
            </div>
          </div>',
        ];
      }
    }
    
    // Conference information
    $build['conference_info'] = [
      '#markup' => '<div class="dashboard-info">
        <h3>Conference Information</h3>
        <div class="info-grid">
          <div class="info-item">
            <strong>Status:</strong> ' . ($node->get('field_conference_status')->value ? ucfirst($node->get('field_conference_status')->value) : 'Active') . '
          </div>
          <div class="info-item">
            <strong>Venue:</strong> ' . ($node->get('field_venue')->value ?: 'TBA') . '
          </div>
          <div class="info-item">
            <strong>Registration:</strong> Complete the registration form below
          </div>
        </div>
      </div>',
    ];
    
    // Navigation links
    $build['navigation'] = [
      '#markup' => '<div class="dashboard-navigation">
        <a href="' . $node->toUrl()->toString() . '" class="nav-link">← Back to Conference Details</a>
        <a href="/user/' . $current_user->id() . '" class="nav-link">My Account →</a>
      </div>',
    ];
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }
  
  /**
   * Get conference dates formatted string.
   */
  private function getConferenceDates($node) {
    if (!$node->get('field_conference_dates')->isEmpty()) {
      $dates = $node->get('field_conference_dates')->first();
      $start = $dates->get('value')->getValue();
      $end = $dates->get('end_value')->getValue();
      
      if ($start && $end) {
        $start_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $start);
        $end_date = \DateTime::createFromFormat('Y-m-d\TH:i:s', $end);
        
        if ($start_date && $end_date) {
          return $start_date->format('M j') . ' - ' . $end_date->format('M j, Y');
        }
      }
    }
    return 'Dates TBA';
  }
  
  /**
   * Get progress overview.
   */
  private function getProgressOverview($node, $user) {
    $total_forms = 0;
    $completed_forms = 0;
    
    // Check registration form
    $registration_webform = avt_conference_get_form_by_type($node->id(), 'registration');
    if ($registration_webform) {
      $total_forms++;
      $webform = $registration_webform;
      if ($this->hasUserSubmitted($webform, $user, $node)) {
        $completed_forms++;
      }
    }
    
    // Check abstract form
    $abstract_webform = avt_conference_get_form_by_type($node->id(), 'abstract');
    if ($abstract_webform) {
      $total_forms++;
      $webform = $abstract_webform;
      if ($this->hasUserSubmitted($webform, $user, $node)) {
        $completed_forms++;
      }
    }
    
    // Check travel form
    $travel_webform = avt_conference_get_form_by_type($node->id(), 'other');
    if ($travel_webform) {
      $total_forms++;
      $webform = $travel_webform;
      if ($this->hasUserSubmitted($webform, $user, $node)) {
        $completed_forms++;
      }
    }
    
    $percentage = $total_forms > 0 ? round(($completed_forms / $total_forms) * 100) : 0;
    
    return '<div class="progress-overview">
      <h3>Your Progress</h3>
      <div class="progress-bar">
        <div class="progress-fill" style="width: ' . $percentage . '%"></div>
      </div>
      <p>' . $completed_forms . ' of ' . $total_forms . ' forms completed (' . $percentage . '%)</p>
    </div>';
  }
  
  /**
   * Get submission status for a webform.
   */
  private function getSubmissionStatus($webform, $user, $node) {
    if ($this->hasUserSubmitted($webform, $user, $node)) {
      return [
        'class' => 'status-completed',
        'text' => 'Completed',
        'description' => 'You have already submitted this form. You can update your submission if needed.',
      ];
    } else {
      return [
        'class' => 'status-pending',
        'text' => 'Pending',
        'description' => 'Please complete this form to proceed with your conference participation.',
      ];
    }
  }
  
  /**
   * Check if user has submitted a webform.
   */
  private function hasUserSubmitted($webform, $user, $node) {
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $user->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->range(0, 1);
    
    $result = $query->execute();
    return !empty($result);
  }
  
  /**
   * Conference registration form page.
   */
  public function conferenceRegister(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has registration form
    $registration_webform = avt_conference_get_form_by_type($node->id(), 'registration');
    if (!$registration_webform) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Registration Not Available</h3>
          <p>Registration is not currently available for this conference.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
    $webform = $registration_webform;
    if (!$webform) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-error">
          <h3>Form Not Found</h3>
          <p>The registration form for this conference could not be found.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
    // Check if user has already submitted registration
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $this->currentUser()->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->accessCheck(FALSE);
    
    $existing_submissions = $query->execute();
    
    if (!empty($existing_submissions)) {
      $submission_id = reset($existing_submissions);
      $submission = $submission_storage->load($submission_id);
      
      // Get submission data
      $data = $submission->getData();
      
      // Check if user can edit (pending status)
      $can_edit = \Drupal\avt_conference\Helper\AbstractReviewHelper::canEditRegistration($submission_id, $this->currentUser()->id());
      $registration_status = $data['registration_status'] ?? 'pending';
      $registration_number = $data['registration_number'] ?? NULL;
      
      // Status badge based on registration status
      $status_badge = '';
      $status_message = '';
      if ($registration_status === 'approved') {
        $status_badge = '<span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i>Approved</span>';
        $status_message = 'Your registration has been approved by the conference administrator.';
      } elseif ($registration_status === 'rejected') {
        $status_badge = '<span class="badge bg-danger fs-6"><i class="bi bi-x-circle me-1"></i>Rejected</span>';
        $status_message = 'Your registration has been rejected. Please contact the conference administrator for more information.';
      } else {
        $status_badge = '<span class="badge bg-warning text-dark fs-6"><i class="bi bi-clock me-1"></i>Pending Approval</span>';
        $status_message = 'Your registration is pending approval from the conference administrator. You can still edit your submission.';
      }
      
      // Registration number display
      $reg_number_html = $registration_number 
        ? '<span class="badge bg-primary fs-6 ms-2"><i class="bi bi-hash me-1"></i>' . htmlspecialchars($registration_number) . '</span>'
        : '';
      
      // Edit button (only show if can edit)
      $edit_button = '';
      if ($can_edit) {
        $edit_button = '<a href="/participant/conference/' . $node->id() . '/register/edit" class="btn btn-warning">
            <i class="bi bi-pencil-square"></i> Edit Registration
          </a>';
      }
      
      // Show the existing submission
      $build['message'] = [
        '#markup' => '<div class="alert ' . ($registration_status === 'rejected' ? 'alert-danger' : ($registration_status === 'approved' ? 'alert-success' : 'alert-info')) . ' border shadow-sm mb-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
              <i class="bi bi-' . ($registration_status === 'approved' ? 'check-circle-fill text-success' : ($registration_status === 'rejected' ? 'x-circle-fill text-danger' : 'hourglass-split text-warning')) . ' fs-3 me-3"></i>
              <div>
                <h4 class="alert-heading mb-1">Registration Status ' . $status_badge . $reg_number_html . '</h4>
                <p class="mb-0">' . $status_message . '</p>
              </div>
            </div>
          </div>
          <div class="d-flex gap-2">
            <a href="/participant/conference/' . $node->id() . '" class="btn btn-outline-primary">
              <i class="bi bi-arrow-left"></i> Return to Dashboard
            </a>
            ' . $edit_button . '
          </div>
        </div>',
      ];
      
      // Fields to skip in display
      $skip_fields = ['conference_id', 'registration_number', 'registration_status'];
      
      // Display the submitted data in a styled card
      $build['submission_card'] = [
        '#markup' => '<div class="card shadow-sm mb-4">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-person-check me-2"></i>Registration Details</h5>
          </div>
          <div class="card-body">
            <div class="row g-4">',
      ];
      
      // Build styled fields
      $fields_html = '';
      foreach ($data as $key => $value) {
        if (empty($value) || in_array($key, $skip_fields)) continue;
        
        // Format the label
        $label = ucwords(str_replace('_', ' ', $key));
        
        // Handle different field types
        if (is_array($value)) {
          $value = implode(', ', $value);
        }
        
        // Determine column width based on field type
        $col_class = (strlen($value) > 100 || in_array($key, ['abstract_text', 'abstract', 'description', 'content', 'comments', 'message'])) 
          ? 'col-12' 
          : 'col-md-6';
        
        $fields_html .= '<div class="' . $col_class . '">
          <div class="mb-3">
            <label class="form-label fw-bold text-primary mb-2">
              <i class="bi bi-tag-fill me-1"></i>' . htmlspecialchars($label) . '
            </label>
            <div class="p-3 bg-light border rounded">' . nl2br(htmlspecialchars($value)) . '</div>
          </div>
        </div>';
      }
      
      $build['submission_fields'] = [
        '#markup' => $fields_html . '
            </div>
          </div>
          <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
              <small class="text-muted">
                <i class="bi bi-calendar-check me-1"></i>
                Submitted on: ' . date('F j, Y \a\t g:i A', $submission->getCreatedTime()) . '
              </small>
              <small class="text-muted">
                <i class="bi bi-hash me-1"></i>
                Submission ID: ' . $submission->id() . '
              </small>
            </div>
          </div>
        </div>',
      ];
      
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Set source entity for webform
    $webform_submission_form = \Drupal::entityTypeManager()
      ->getFormObject('webform_submission', 'add')
      ->setEntity(\Drupal::entityTypeManager()
        ->getStorage('webform_submission')
        ->create([
          'webform_id' => $webform->id(),
          'entity_type' => 'node',
          'entity_id' => $node->id(),
        ]));
    
    $build['header'] = [
      '#markup' => '<div class="registration-header">
        <h1>Register for ' . $node->getTitle() . '</h1>
        <p>Please complete the registration form below.</p>
      </div>',
    ];
    
    $build['webform'] = \Drupal::formBuilder()->getForm($webform_submission_form);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }

  /**
   * Conference registration edit form page.
   */
  public function conferenceRegisterEdit(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has registration form
    $webform = avt_conference_get_form_by_type($node->id(), 'registration');
    if (!$webform) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Registration Not Available</h3>
          <p>This conference does not have registration enabled.</p>
          <a href="/participant/conference/' . $node->id() . '">← Return to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Find user's existing submission
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $this->currentUser()->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->accessCheck(FALSE);
    
    $existing_submissions = $query->execute();
    
    if (empty($existing_submissions)) {
      // No existing submission - redirect to register
      return $this->redirect('avt_conference.conference_register', ['node' => $node->id()]);
    }
    
    $submission_id = reset($existing_submissions);
    $submission = $submission_storage->load($submission_id);
    
    // Check if user can edit
    $can_edit = \Drupal\avt_conference\Helper\AbstractReviewHelper::canEditRegistration($submission_id, $this->currentUser()->id());
    
    if (!$can_edit) {
      $data = $submission->getData();
      $status = $data['registration_status'] ?? 'pending';
      
      $message = 'You cannot edit this registration.';
      if ($status === 'approved') {
        $message = 'Your registration has been approved. Editing is no longer allowed.';
      } elseif ($status === 'rejected') {
        $message = 'Your registration has been rejected. Please contact the conference administrator.';
      }
      
      $build['no_edit'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Editing Not Allowed</h3>
          <p>' . $message . '</p>
          <a href="/participant/conference/' . $node->id() . '/register" class="btn btn-primary">
            <i class="bi bi-arrow-left"></i> View Registration
          </a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Get registration data for display
    $data = $submission->getData();
    $registration_number = $data['registration_number'] ?? NULL;
    
    // Build header
    $reg_display = $registration_number ? ' <span class="badge bg-primary">' . htmlspecialchars($registration_number) . '</span>' : '';
    $build['header'] = [
      '#markup' => '<div class="registration-header mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="d-flex justify-content-between align-items-center">
              <h1 class="mb-0 h3 fw-bold d-flex align-items-center">
                <i class="bi bi-pencil-square me-3"></i>
                Edit Registration' . $reg_display . '
              </h1>
              <a href="/participant/conference/' . $node->id() . '" class="btn btn-outline-light">
                <i class="bi bi-arrow-left"></i> Back
              </a>
            </div>
          </div>
          <div class="card-body">
            <p class="mb-0">Update your registration details below. Changes will be saved when you submit.</p>
            <div class="alert alert-info mt-3 mb-0">
              <i class="bi bi-info-circle-fill me-2"></i>
              <strong>Note:</strong> You can edit your registration until it is approved by the conference administrator.
            </div>
          </div>
        </div>
      </div>',
    ];
    
    // Build edit form using existing submission
    $webform_submission_form = \Drupal::entityTypeManager()
      ->getFormObject('webform_submission', 'edit')
      ->setEntity($submission);
    
    $build['webform'] = \Drupal::formBuilder()->getForm($webform_submission_form);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }
  
  /**
   * Conference abstract submission form page.
   */
  public function conferenceAbstract(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has abstract form
    $abstract_webform = avt_conference_get_form_by_type($node->id(), 'abstract');
    if (!$abstract_webform) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Abstract Submission Not Available</h3>
          <p>Abstract submission is not currently available for this conference.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
    $webform = $abstract_webform;
    
    // Check if user has already submitted
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $this->currentUser()->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->accessCheck(FALSE);
    
    $existing_submissions = $query->execute();
    
    if (!empty($existing_submissions)) {
      // Get the LATEST abstract by author and conference (not just first submission)
      $abstractStatusService = \Drupal::service('avt_conference.abstract_status');
      $latest_abstract = $abstractStatusService->getLatestByAuthorAndConference($this->currentUser()->id(), $node->id());
      
      // If we have a tracked abstract, use its webform_submission_id
      if ($latest_abstract) {
        $submission = $submission_storage->load($latest_abstract->webform_submission_id);
      } else {
        // Fallback to first submission found (for legacy abstracts)
        $submission_id = reset($existing_submissions);
        $submission = $submission_storage->load($submission_id);
      }
      
      if (!$submission) {
        // Submission not found, allow new submission
        $submission = NULL;
      }
    }
    
    if (!empty($existing_submissions) && $submission) {
      // Get abstract tracking info from database
      $abstract_submission = $latest_abstract ?? $abstractStatusService->getLatestByWebformSubmission($submission->id());
      
      // Get submission data
      $data = $submission->getData();
      
      // Check if user can edit (pending/under_review status)
      $can_edit = \Drupal\avt_conference\Helper\AbstractReviewHelper::canEditAbstract($submission->id(), $this->currentUser()->id());
      $abstract_status = $data['abstract_status'] ?? 'pending';
      $abstract_number = $data['abstract_number'] ?? NULL;
      
      // Status badge based on abstract status
      $status_badge = '';
      $status_message = '';
      $alert_class = 'alert-info';
      if ($abstract_status === 'accepted') {
        $status_badge = '<span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i>Accepted</span>';
        $status_message = 'Congratulations! Your abstract has been accepted.';
        $alert_class = 'alert-success';
      } elseif ($abstract_status === 'rejected') {
        $status_badge = '<span class="badge bg-danger fs-6"><i class="bi bi-x-circle me-1"></i>Rejected</span>';
        $status_message = 'Your abstract has been rejected. Please contact the conference administrator for more information.';
        $alert_class = 'alert-danger';
      } elseif ($abstract_status === 'under_review') {
        $status_badge = '<span class="badge bg-primary fs-6"><i class="bi bi-search me-1"></i>Under Review</span>';
        $status_message = 'Your abstract is currently being reviewed. You can still edit until a decision is made.';
        $alert_class = 'alert-primary';
      } else {
        $status_badge = '<span class="badge bg-warning text-dark fs-6"><i class="bi bi-clock me-1"></i>Pending</span>';
        $status_message = 'Your abstract is pending review assignment. You can still edit your submission.';
        $alert_class = 'alert-warning';
      }
      
      // Abstract number display
      $abs_number_html = $abstract_number 
        ? '<span class="badge bg-secondary fs-6 ms-2"><i class="bi bi-hash me-1"></i>' . htmlspecialchars($abstract_number) . '</span>'
        : '';
      
      // Edit button (only show if can edit)
      $edit_button = '';
      if ($can_edit) {
        $edit_button = '<a href="/participant/conference/' . $node->id() . '/abstract/edit" class="btn btn-warning">
            <i class="bi bi-pencil-square"></i> Edit Abstract
          </a>';
      }
      
      // Show the existing submission - Header with status and back button
      $build['header'] = [
        '#markup' => '<div class="' . $alert_class . ' border shadow-sm mb-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center">
              <i class="bi bi-file-earmark-text fs-3 me-3"></i>
              <div>
                <h4 class="alert-heading mb-1">Abstract Status ' . $status_badge . $abs_number_html . '</h4>
                <p class="mb-0">' . $status_message . '</p>
              </div>
            </div>
          </div>
          <div class="d-flex gap-2">
            <a href="/participant/conference/' . $node->id() . '" class="btn btn-outline-primary">
              <i class="bi bi-arrow-left"></i> Return to Dashboard
            </a>
            ' . $edit_button . '
          </div>
        </div>',
      ];
      
      // Abstract submissions are now managed directly through webform submissions
      // No need to check custom table
      $abstract_record = NULL;
      
      // Fields to skip in display
      $skip_fields = ['conference_id', 'abstract_number', 'abstract_status', 'admin_decision', 'decision_comments'];
      
      // Start two-column layout
      $build['layout_start'] = [
        '#markup' => '<div class="row g-4">',
      ];
      
      // LEFT COLUMN: Submission Info + Abstract Details
      $build['left_col_start'] = [
        '#markup' => '<div class="col-lg-8">',
      ];
      
      // SUBMISSION INFORMATION CARD (TOP OF LEFT COLUMN)
      if ($abstract_record) {
        $author = \Drupal\user\Entity\User::load($abstract_record->author_uid);
        $author_name = $author ? $author->getDisplayName() : 'Unknown';
        $author_email = $author ? $author->getEmail() : 'N/A';
        
        $info_html = '<div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-secondary border-0">
            <h6 class="mb-0 fw-bold text-white"><i class="bi bi-person-badge me-2"></i>Submission Information</h6>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <strong class="text-muted d-block mb-1" style="font-size: 13px;">Author:</strong>
                <div class="text-dark">' . htmlspecialchars($author_name) . '</div>
              </div>
              <div class="col-md-6 mb-3">
                <strong class="text-muted d-block mb-1" style="font-size: 13px;">Email:</strong>
                <div class="text-dark">' . htmlspecialchars($author_email) . '</div>
              </div>
              <div class="col-md-4 mb-3">
                <strong class="text-muted d-block mb-1" style="font-size: 13px;">Submitted Date:</strong>
                <div class="text-dark">' . date('M d, Y H:i', $abstract_record->submitted_at) . '</div>
              </div>
              <div class="col-md-4 mb-3">
                <strong class="text-muted d-block mb-1" style="font-size: 13px;">Version:</strong>
                <div class="text-dark">Version ' . $abstract_record->version_number . '</div>
              </div>
              <div class="col-md-4 mb-0">
                <strong class="text-muted d-block mb-1" style="font-size: 13px;">Submission ID:</strong>
                <div class="text-dark">#' . $submission->id() . '</div>
              </div>
            </div>
          </div>
        </div>';
        
        $build['info_card_left'] = [
          '#markup' => $info_html,
        ];
      }
      
      // SUBMITTED ABSTRACT DETAILS (BELOW SUBMISSION INFO)
      $build['left_col_start'] = [
        '#markup' => '<div class="col-lg-8">',
      ];
      
      // Display the submitted data in a styled card
      $build['submission_card'] = [
        '#markup' => '<div class="card shadow-sm mb-4">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Submitted Abstract Details</h5>
          </div>
          <div class="card-body">
            <div class="row g-4">',
      ];
      
      // Build styled fields
      $fields_html = '';
      foreach ($data as $key => $value) {
        if (empty($value) || in_array($key, $skip_fields)) continue;
        
        // Format the label
        $label = ucwords(str_replace('_', ' ', $key));
        
        // Handle different field types
        if (is_array($value)) {
          $value = implode(', ', $value);
        }
        
        // Determine column width based on field type
        $col_class = (strlen($value) > 100 || in_array($key, ['abstract_text', 'abstract', 'description', 'content'])) 
          ? 'col-12' 
          : 'col-md-6';
        
        $fields_html .= '<div class="' . $col_class . '">
          <div class="mb-3">
            <label class="form-label fw-bold text-primary mb-2">
              <i class="bi bi-tag-fill me-1"></i>' . htmlspecialchars($label) . '
            </label>
            <div class="p-3 bg-light border rounded">' . nl2br(htmlspecialchars($value)) . '</div>
          </div>
        </div>';
      }
      
      $build['submission_fields'] = [
        '#markup' => $fields_html . '
            </div>
          </div>
          <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
              <small class="text-muted">
                <i class="bi bi-calendar-check me-1"></i>
                Submitted on: ' . date('F j, Y \a\t g:i A', $submission->getCreatedTime()) . '
              </small>
              <small class="text-muted">
                <i class="bi bi-hash me-1"></i>
                Submission ID: ' . $submission->id() . '
              </small>
            </div>
          </div>
        </div>',
      ];
      
      $build['left_col_end'] = [
        '#markup' => '</div>',
      ];
      
      // RIGHT COLUMN: Only Abstract Lifecycle Progress
      $build['right_col_start'] = [
        '#markup' => '<div class="col-lg-4">',
      ];
      
      if ($abstract_record) {
        $status = $abstract_record->status;
        
        // Get review progress
        $reviews = $database->select('avt_conference_abstract_reviews', 'r')
          ->fields('r')
          ->condition('r.submission_id', $submission->id())
          ->execute()
          ->fetchAll();
        
        $total_reviewers = count($reviews);
        $completed_reviews = 0;
        foreach ($reviews as $review) {
          if ($review->status === 'completed') {
            $completed_reviews++;
          }
        }
        
        // Determine current step based on status and review progress
        $current_step = 1;
        
        // If reviewers are assigned, move to step 2 (Under Review)
        if ($total_reviewers > 0) {
          $current_step = 2;
        }
        
        // If status indicates final decision, move to step 3
        if (in_array($status, ['accepted', 'rejected', 'revision_required'])) {
          $current_step = 3;
        }
        
        // Build Lifecycle Progress Tracker (like internship system)
        $progress_html = '<div class="card border-0 shadow sticky-top" style="top: 20px;">
          <div class="card-header bg-secondary border-0">
            <h6 class="mb-0 fw-bold text-white d-flex align-items-center">
              <i class="bi bi-graph-up-arrow me-2" style="font-size: 1.2rem;"></i>
              <span>Lifecycle Progress</span>
            </h6>
          </div>
          <div class="card-body" style="background: #f8f9fa; padding: 25px 20px;">';
        
        // Step 1: Submitted
        $step1_active = $current_step >= 1;
        $step1_complete = $current_step > 1;
        $step1_bg = $step1_complete ? 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)' : 'white';
        $step1_border = $current_step === 1 ? 'border-left: 4px solid #11998e !important;' : '';
        $progress_html .= '
              <div class="card border-0 shadow-sm mb-3" style="' . $step1_border . ' background: ' . $step1_bg . ';">
                <div class="card-body p-3">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0 fw-bold d-flex align-items-center" style="color: ' . ($step1_active ? '#2c3e50' : '#6c757d') . ';">
                      <span class="badge rounded-circle me-2" style="width: 30px !important; height: 30px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; background: ' . ($step1_complete ? '#28a745' : ($step1_active ? '#11998e' : '#6c757d')) . ' !important; padding: 0 !important;">
                        ' . ($step1_complete ? '<i class="bi bi-check-lg text-white"></i>' : '<span class="text-white" style="font-size: 14px;">1</span>') . '
                      </span>
                      Submitted
                    </h6>
                    ' . ($step1_complete ? '<i class="bi bi-check-circle-fill text-success" style="font-size: 24px;"></i>' : '') . '
                  </div>
                  <p class="mb-0 small" style="color: ' . ($step1_complete ? '#155724' : '#6c757d') . '; margin-left: 38px;">Abstract received and logged in system</p>
                  ' . ($current_step === 1 ? '<div class="mt-2" style="margin-left: 38px;"><span class="badge rounded-pill" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); font-size: 11px; padding: 5px 12px;">Current Status</span></div>' : '') . '
                </div>
              </div>';
        

        
        // Step 2: Under Review
        $step2_active = $current_step >= 2;
        $step2_complete = $current_step > 2;
        $step2_bg = $step2_complete ? 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)' : 'white';
        $step2_border = $current_step === 2 ? 'border-left: 4px solid #4facfe !important;' : '';
        $review_text = $total_reviewers > 0 ? "$completed_reviews/$total_reviewers reviews completed" : "Awaiting reviewer assignment";
        $progress_html .= '
              <div class="card border-0 shadow-sm mb-3" style="' . $step2_border . ' background: ' . $step2_bg . ';">
                <div class="card-body p-3">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0 fw-bold d-flex align-items-center" style="color: ' . ($step2_active ? '#2c3e50' : '#6c757d') . ';">
                      <span class="badge rounded-circle me-2" style="width: 30px !important; height: 30px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; background: ' . ($step2_complete ? '#28a745' : ($step2_active ? '#4facfe' : '#6c757d')) . ' !important; padding: 0 !important;">
                        ' . ($step2_complete ? '<i class="bi bi-check-lg text-white"></i>' : '<span class="text-white" style="font-size: 14px;">2</span>') . '
                      </span>
                      Under Review
                    </h6>
                    ' . ($step2_complete ? '<i class="bi bi-check-circle-fill text-success" style="font-size: 24px;"></i>' : '') . '
                  </div>
                  <p class="mb-0 small" style="color: ' . ($step2_complete ? '#155724' : '#6c757d') . '; margin-left: 38px;">' . $review_text . '</p>
                  ' . ($current_step === 2 ? '<div class="mt-2" style="margin-left: 38px;"><span class="badge rounded-pill" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); font-size: 11px; padding: 5px 12px;"><i class="bi bi-arrow-repeat me-1"></i>In Progress</span></div>' : '') . '
                </div>
              </div>';
        

        
        // Step 3: Final Decision (previously step 4)
        $step3_active = $current_step >= 3;
        $step4_gradient = '#e9ecef';
        $step4_badge_color = 'secondary';
        $step4_badge_text = 'Pending';
        $step4_icon = '';
        $step4_border = '';
        
        if ($status === 'accepted') {
          $step4_gradient = 'linear-gradient(135deg, #11998e 0%, #38ef7d 100%)';
          $step4_badge_color = 'success';
          $step4_badge_text = 'Accepted';
          $step4_icon = '<i class="bi bi-check-circle-fill text-success" style="font-size: 20px;"></i>';
          $step4_border = 'border-left: 4px solid #11998e !important;';
        } elseif ($status === 'rejected') {
          $step4_gradient = 'linear-gradient(135deg, #eb3349 0%, #f45c43 100%)';
          $step4_badge_color = 'danger';
          $step4_badge_text = 'Rejected';
          $step4_icon = '<i class="bi bi-x-circle-fill text-danger" style="font-size: 20px;"></i>';
          $step4_border = 'border-left: 4px solid #eb3349 !important;';
        } elseif ($status === 'revision_required') {
          $step4_gradient = 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)';
          $step4_badge_color = 'warning';
          $step4_badge_text = 'Revision Required';
          $step4_icon = '<i class="bi bi-pencil-square text-warning" style="font-size: 20px;"></i>';
          $step4_border = 'border-left: 4px solid #f093fb !important;';
        }
        
        $step3_bg = ($step3_active && in_array($status, ['accepted', 'rejected', 'revision_required'])) ? 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)' : 'white';
        $step3_badge_bg = $step3_active ? ($status === 'accepted' ? '#28a745' : ($status === 'rejected' ? '#dc3545' : ($status === 'revision_required' ? '#ffc107' : '#6c757d'))) : '#6c757d';
        
        $progress_html .= '
              <div class="card border-0 shadow-sm" style="' . ($current_step === 3 ? $step4_border . ' ' : '') . 'background: ' . $step3_bg . ';">
                <div class="card-body p-3">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0 fw-bold d-flex align-items-center" style="color: ' . ($step3_active ? '#2c3e50' : '#6c757d') . ';">
                      <span class="badge rounded-circle me-2" style="width: 30px !important; height: 30px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; background: ' . $step3_badge_bg . ' !important; padding: 0 !important;">
                        ' . (($step3_active && in_array($status, ['accepted', 'rejected', 'revision_required'])) ? '<i class="bi bi-check-lg text-white"></i>' : '<span class="text-white" style="font-size: 14px;">3</span>') . '
                      </span>
                      Final Decision
                    </h6>
                    ' . $step4_icon . '
                  </div>
                  <p class="mb-0 small" style="color: ' . (($step3_active && in_array($status, ['accepted', 'rejected', 'revision_required'])) ? '#155724' : '#6c757d') . '; margin-left: 38px;">Admin review complete</p>
                  ' . ($current_step === 3 ? '<div class="mt-2" style="margin-left: 38px;"><span class="badge rounded-pill bg-' . $step4_badge_color . '" style="font-size: 11px; padding: 5px 12px;">' . $step4_badge_text . '</span></div>' : '') . '
                </div>
              </div>';
        
        $progress_html .= '
          </div>
        </div>';
        
        $build['progress_tracker'] = [
          '#markup' => Markup::create($progress_html),
        ];
        
        // Get admin decision if exists
        // Admin decisions table has been removed
        $decision = NULL;
        
        if ($decision) {
          $decision_badges = [
            'accept' => ['class' => 'success', 'icon' => 'check-circle-fill', 'label' => 'Accepted', 'bg' => '#d4edda'],
            'reject' => ['class' => 'danger', 'icon' => 'x-circle-fill', 'label' => 'Rejected', 'bg' => '#f8d7da'],
            'request_revision' => ['class' => 'warning', 'icon' => 'pencil-square', 'label' => 'Revision Requested', 'bg' => '#fff3cd'],
          ];
          
          $decision_badge = $decision_badges[$decision->decision] ?? ['class' => 'secondary', 'icon' => 'question', 'label' => $decision->decision, 'bg' => '#e2e3e5'];
          
          $decision_html = '<div class="card border-0 shadow-sm mb-3" style="border-left: 4px solid var(--bs-' . $decision_badge['class'] . ') !important;">
            <div class="card-header bg-white border-bottom">
              <h6 class="mb-0 fw-bold text-' . $decision_badge['class'] . '">
                <i class="bi bi-' . $decision_badge['icon'] . ' me-2"></i>' . $decision_badge['label'] . '
              </h6>
            </div>
            <div class="card-body">';
          
          $decision_html .= '
              <div class="mb-3">
                <strong class="text-muted d-block mb-1" style="font-size: 13px;"><i class="bi bi-calendar3 me-1"></i>Decision Date:</strong>
                <div class="text-dark">' . date('F j, Y', $decision->decided_at) . '</div>
              </div>';
          
          if ($decision->decision_comments) {
            $decision_html .= '
              <div class="mb-3">
                <strong class="text-muted d-block mb-2" style="font-size: 13px;"><i class="bi bi-chat-left-text me-1"></i>Admin Comments:</strong>
                <div class="p-3 rounded" style="background-color: ' . $decision_badge['bg'] . '; border: 1px solid var(--bs-' . $decision_badge['class'] . ');">
                  <small class="text-dark">' . nl2br(htmlspecialchars($decision->decision_comments)) . '</small>
                </div>
              </div>';
          }
          
          if ($decision->revision_instructions && $status === 'revision_required') {
            $decision_html .= '
              <div class="mb-3">
                <strong class="text-muted d-block mb-2" style="font-size: 13px;"><i class="bi bi-pencil-square me-1"></i>Revision Instructions:</strong>
                <div class="p-3 rounded bg-warning bg-opacity-10 border border-warning">
                  <small class="text-dark">' . nl2br(htmlspecialchars($decision->revision_instructions)) . '</small>
                </div>
              </div>
              <div class="d-grid">
                <a href="/conference/' . $node->id() . '/abstract/edit" class="btn btn-warning btn-lg">
                  <i class="bi bi-pencil-square me-2"></i>Edit & Resubmit Abstract
                </a>
              </div>';
          }
          
          $decision_html .= '
            </div>
          </div>';
          
          $build['decision_card'] = [
            '#markup' => $decision_html,
          ];
        }
        
        // Help Info Card
        $help_html = '<div class="card border-0 shadow-sm mb-3" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
          <div class="card-body p-3">
            <h6 class="mb-2 fw-bold"><i class="bi bi-info-circle me-2"></i>What happens next?</h6>
            <ul class="mb-0 small" style="padding-left: 1.2rem; color: #2c3e50;">';
        
        if ($status === 'pending') {
          $help_html .= '
              <li>Your abstract is waiting for reviewer assignment</li>
              <li>Admin will assign expert reviewers soon</li>
              <li>You will be notified when review starts</li>';
        } elseif ($status === 'under_review') {
          $help_html .= '
              <li>Expert reviewers are currently evaluating your abstract</li>
              <li>Review progress: ' . $completed_reviews . ' of ' . $total_reviewers . ' completed</li>
              <li>You will be notified when all reviews are done</li>';
        } elseif ($status === 'reviewed') {
          $help_html .= '
              <li>All reviews have been completed</li>
              <li>Admin is making the final decision</li>
              <li>You will receive notification soon</li>';
        } elseif ($status === 'accepted') {
          $help_html .= '
              <li>Congratulations! Your abstract has been accepted</li>
              <li>Check your email for next steps</li>
              <li>Further instructions will be provided</li>';
        } elseif ($status === 'rejected') {
          $help_html .= '
              <li>Your abstract was not accepted this time</li>
              <li>Review the feedback for improvement</li>
              <li>You may submit to future conferences</li>';
        } elseif ($status === 'revision_required') {
          $help_html .= '
              <li>Please review the revision instructions carefully</li>
              <li>Click "Edit & Resubmit" to update your abstract</li>
              <li>Your revised abstract will be re-reviewed</li>';
        }
        
        $help_html .= '
            </ul>
          </div>
        </div>';
        
        $build['help_card'] = [
          '#markup' => $help_html,
        ];
      }
      
      $build['right_col_end'] = [
        '#markup' => '</div>',
      ];
      
      $build['layout_end'] = [
        '#markup' => '</div>',
      ];
      
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check if this is an edit/resubmit scenario
    $is_editing = FALSE;
    $existing_submission = NULL;
    $original_submission_id = NULL;
    
    // Check if user has an existing abstract submission for this conference
    $abstractStatusService = \Drupal::service('avt_conference.abstract_status');
    $current_user = $this->currentUser();
    
    if (!$current_user->isAnonymous()) {
      // Find the user's latest abstract submission for this conference
      $existing_abstract = $abstractStatusService->getLatestByAuthorAndConference(
        $current_user->id(),
        $node->id()
      );
      
      if ($existing_abstract && $abstractStatusService->canAuthorEdit($existing_abstract->id, $current_user->id())) {
        // User has a revision-required abstract - redirect to resubmit page
        return $this->redirect('avt_conference.conference_abstract_resubmit', ['node' => $node->id()]);
      }
    }
    
    // Check webform access for current user
    $webform_access = $webform->access('submission_create', $this->currentUser(), TRUE);
    if (!$webform_access->isAllowed()) {
      $build['no_access'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Access Denied</h3>
          <p>You do not have permission to submit abstracts for this conference.</p>
          <p>Please ensure you have registered for the conference first.</p>
          <a href="/participant/conference/' . $node->id() . '">← Return to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Build header for new submission
    $build['header'] = [
      '#markup' => '<div class="abstract-header mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <h1 class="mb-0 h3 fw-bold d-flex align-items-center">
              <i class="bi bi-file-earmark-text me-3"></i>
              Submit Abstract for ' . $node->getTitle() . '
            </h1>
          </div>
          <div class="card-body">
            <p class="mb-0">Please complete the abstract submission form below.</p>
          </div>
        </div>
      </div>',
    ];
    
    // Prepare webform values for new submission
    $webform_values = [
      'entity_type' => 'node',
      'entity_id' => $node->id(),
    ];
    
    // Build webform
    $build['webform'] = $webform->getSubmissionForm($webform_values);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }

  /**
   * Conference abstract edit form page.
   */
  public function conferenceAbstractEdit(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has abstract form
    $webform = avt_conference_get_form_by_type($node->id(), 'abstract');
    if (!$webform) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Abstract Submission Not Available</h3>
          <p>This conference does not have abstract submission enabled.</p>
          <a href="/participant/conference/' . $node->id() . '">← Return to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Find user's existing submission
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $this->currentUser()->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->accessCheck(FALSE)
      ->sort('created', 'DESC')
      ->range(0, 1);
    
    $existing_submissions = $query->execute();
    
    if (empty($existing_submissions)) {
      // No existing submission - redirect to abstract form
      return $this->redirect('avt_conference.conference_abstract', ['node' => $node->id()]);
    }
    
    $submission_id = reset($existing_submissions);
    $submission = $submission_storage->load($submission_id);
    
    // Check if user can edit
    $can_edit = \Drupal\avt_conference\Helper\AbstractReviewHelper::canEditAbstract($submission_id, $this->currentUser()->id());
    
    if (!$can_edit) {
      $data = $submission->getData();
      $status = $data['abstract_status'] ?? 'pending';
      
      $message = 'You cannot edit this abstract.';
      if ($status === 'accepted') {
        $message = 'Your abstract has been accepted. Editing is no longer allowed.';
      } elseif ($status === 'rejected') {
        $message = 'Your abstract has been rejected. Please contact the conference administrator.';
      }
      
      $build['no_edit'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Editing Not Allowed</h3>
          <p>' . $message . '</p>
          <a href="/participant/conference/' . $node->id() . '/abstract" class="btn btn-primary">
            <i class="bi bi-arrow-left"></i> View Abstract
          </a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Get abstract data for display
    $data = $submission->getData();
    $abstract_number = $data['abstract_number'] ?? NULL;
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Your Abstract';
    
    // Build header
    $abs_display = $abstract_number ? ' <span class="badge bg-primary">' . htmlspecialchars($abstract_number) . '</span>' : '';
    $build['header'] = [
      '#markup' => '<div class="abstract-header mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="d-flex justify-content-between align-items-center">
              <h1 class="mb-0 h3 fw-bold d-flex align-items-center">
                <i class="bi bi-pencil-square me-3"></i>
                Edit Abstract' . $abs_display . '
              </h1>
              <a href="/participant/conference/' . $node->id() . '/abstract" class="btn btn-outline-light">
                <i class="bi bi-arrow-left"></i> Back
              </a>
            </div>
          </div>
          <div class="card-body">
            <p class="mb-0">Update your abstract details below. Changes will be saved when you submit.</p>
            <div class="alert alert-info mt-3 mb-0">
              <i class="bi bi-info-circle-fill me-2"></i>
              <strong>Note:</strong> You can edit your abstract until it is accepted or rejected by the conference administrator.
            </div>
          </div>
        </div>
      </div>',
    ];
    
    // Build edit form using existing submission
    $webform_submission_form = \Drupal::entityTypeManager()
      ->getFormObject('webform_submission', 'edit')
      ->setEntity($submission);
    
    $build['webform'] = \Drupal::formBuilder()->getForm($webform_submission_form);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }

  /**
   * Conference abstract resubmission page (with admin feedback).
   */
  public function conferenceAbstractResubmit(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has abstract form
    if (!avt_conference_has_form_type($node->id(), 'abstract')) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Abstract Submission Not Available</h3>
          <p>This conference does not have abstract submission enabled.</p>
          <a href="/participant/conference/' . $node->id() . '">← Return to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    $webform = $abstract_webform;
    if (!$webform) {
      return $build;
    }
    
    // Get abstract status service
    $abstractStatusService = \Drupal::service('avt_conference.abstract_status');
    $current_user = $this->currentUser();
    
    // Find the user's latest abstract submission for this conference
    // Bypass cache to get fresh data (important after resubmission)
    $existing_abstract = $abstractStatusService->getLatestByAuthorAndConference(
      $current_user->id(),
      $node->id()
    );
    
    // Refresh the object from database to ensure we have latest status
    if ($existing_abstract) {
      $existing_abstract = $abstractStatusService->getSubmission($existing_abstract->id);
    }
    
    // Check if user can actually edit (revision required)
    if (!$existing_abstract || !$abstractStatusService->canAuthorEdit($existing_abstract->id, $current_user->id())) {
      // Determine appropriate message based on status
      $message = 'You do not have permission to edit this abstract.';
      $title = 'Cannot Edit';
      
      if ($existing_abstract) {
        $status = $existing_abstract->status;
        if ($status === 'resubmitted') {
          $title = 'Already Resubmitted';
          $message = 'Your revised abstract has been submitted and is awaiting review. You cannot edit it at this time.';
        }
        elseif ($status === 'pending') {
          $title = 'Already Submitted';
          $message = 'Your abstract has been submitted and is awaiting review. You cannot edit it at this time.';
        }
        elseif ($status === 'under_review') {
          $title = 'Under Review';
          $message = 'Your abstract is currently being reviewed. You cannot edit it at this time.';
        }
        elseif ($status === 'accepted') {
          $title = 'Already Accepted';
          $message = 'Your abstract has been accepted. No further edits are needed.';
        }
        elseif ($status === 'rejected') {
          $title = 'Submission Closed';
          $message = 'This abstract has been closed. Please contact the conference administrator if you have questions.';
        }
        else {
          $message = 'No revision is currently required for this abstract.';
        }
      }
      
      $build['no_permission'] = [
        '#markup' => '<div class="alert alert-info">
          <h3>' . $title . '</h3>
          <p>' . $message . '</p>
          <a href="/participant/conference/' . $node->id() . '" class="btn btn-primary mt-2">
            <i class="bi bi-arrow-left me-2"></i>Return to Conference Dashboard
          </a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Load existing webform submission to prepopulate
    $original_submission_id = $existing_abstract->webform_submission_id;
    
    try {
      $webform_submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
      $existing_submission = $webform_submission_storage->load($original_submission_id);
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Failed to load webform submission @id for editing: @error', [
        '@id' => $original_submission_id,
        '@error' => $e->getMessage(),
      ]);
      $build['error'] = [
        '#markup' => '<div class="alert alert-danger">
          <h3>Error</h3>
          <p>Unable to load your previous submission. Please contact the administrator.</p>
          <a href="/participant/conference/' . $node->id() . '" class="btn btn-primary mt-2">
            <i class="bi bi-arrow-left me-2"></i>Return to Conference Dashboard
          </a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    if (!$existing_submission) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-danger">
          <h3>Error</h3>
          <p>Unable to load your previous submission. Please contact the administrator.</p>
          <a href="/participant/conference/' . $node->id() . '" class="btn btn-primary mt-2">
            <i class="bi bi-arrow-left me-2"></i>Return to Conference Dashboard
          </a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Build header for resubmission
    $build['header'] = [
      '#markup' => '<div class="abstract-header mb-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <h1 class="mb-0 h3 fw-bold d-flex align-items-center">
              <i class="bi bi-pencil-square me-3"></i>
              Edit & Resubmit Abstract
            </h1>
          </div>
          <div class="card-body">
            <p class="mb-0">Make the required changes to your abstract based on the feedback received. A new version will be created when you submit.</p>
            <div class="alert alert-info mt-3 mb-0">
              <i class="bi bi-info-circle-fill me-2"></i>
              This will create <strong>Version ' . ($existing_abstract->version_number + 1) . '</strong> of your abstract. The previous version will be preserved for reference.
            </div>
          </div>
        </div>
      </div>',
    ];
    
    // Two-column layout with feedback sidebar
    $build['layout_start'] = [
      '#markup' => '<div class="row g-4">',
    ];
    
    $build['left_column_start'] = [
      '#markup' => '<div class="col-lg-8">',
    ];
    
    // Get existing submission data and prepare default values
    $submission_data = $existing_submission->getData();
    
    // Add tracking field to identify this as a resubmission
    $submission_data['original_submission_id'] = $original_submission_id;
    
    // Build webform with prepopulated values
    $form = $webform->getSubmissionForm([
      'entity_type' => 'node',
      'entity_id' => $node->id(),
      'data' => $submission_data,
    ]);
    
    // Add hidden field to carry original_submission_id through the form submission
    $form['elements']['original_submission_id'] = [
      '#type' => 'hidden',
      '#value' => $original_submission_id,
      '#weight' => -100,
    ];
    
    $build['webform'] = $form;
    
    $build['left_column_end'] = [
      '#markup' => '</div>',
    ];
    
    // Get decision info for feedback
    $decision = $abstractStatusService->getDecisionByAbstract($existing_abstract->id);
    
    $build['right_column_start'] = [
      '#markup' => '<div class="col-lg-4">',
    ];
    
    // Admin Feedback Sidebar
    $feedback_html = '<div class="card border-0 shadow sticky-top" style="top: 20px;">
      <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <h5 class="mb-0 fw-bold d-flex align-items-center">
          <i class="bi bi-megaphone me-2"></i>
          Conference Admin Feedback
        </h5>
      </div>
      <div class="card-body" style="background-color: #f8f9fa;">';
    
    if ($decision) {
      // Decision status badge
      $decision_label = ucfirst(str_replace('_', ' ', $decision->decision));
      $badge_color = match($decision->decision) {
        'minor_revision' => 'warning',
        'major_revision' => 'warning',
        'accept' => 'success',
        'reject' => 'danger',
        default => 'secondary',
      };
      
      $feedback_html .= '<div class="mb-3">
        <small class="text-muted d-block mb-2">Decision Status</small>
        <span class="badge bg-' . $badge_color . ' fs-6 px-3 py-2">' . htmlspecialchars($decision_label) . '</span>
      </div>';
      
      // Admin Comments
      if (!empty($decision->decision_comments)) {
        $feedback_html .= '<div class="mb-3">
          <h6 class="fw-bold mb-2 d-flex align-items-center" style="color: #0d6efd;">
            <i class="bi bi-chat-left-text me-2"></i>
            Admin Comments
          </h6>
          <div class="p-3 rounded border" style="background-color: #ffffff; line-height: 1.6;">
            ' . nl2br(htmlspecialchars($decision->decision_comments)) . '
          </div>
        </div>';
      }
      
      // Revision Instructions (highlighted)
      if (!empty($decision->revision_instructions)) {
        $feedback_html .= '<div class="mb-3">
          <h6 class="fw-bold mb-2 d-flex align-items-center" style="color: #ff6b6b;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Required Changes
          </h6>
          <div class="p-3 rounded border border-warning" style="background-color: #fff3cd; line-height: 1.6;">
            ' . nl2br(htmlspecialchars($decision->revision_instructions)) . '
          </div>
        </div>';
      }
      
      // Review Summary if available
      if (isset($decision->average_rating) && $decision->average_rating > 0) {
        $feedback_html .= '<div class="mb-3">
          <h6 class="fw-bold mb-2 d-flex align-items-center" style="color: #0d6efd;">
            <i class="bi bi-star-fill text-warning me-2"></i>
            Review Summary
          </h6>
          <div class="p-3 rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="text-white text-center">
              <div class="h2 mb-0">' . number_format($decision->average_rating, 1) . '/5.0</div>
              <small>Average Rating</small>
            </div>
          </div>
        </div>';
      }
    } else {
      $feedback_html .= '<div class="alert alert-info mb-0">
        <i class="bi bi-info-circle me-2"></i>
        Please review and update your abstract based on the feedback received.
      </div>';
    }
    
    $feedback_html .= '</div></div>';
    
    $build['feedback_sidebar'] = [
      '#markup' => $feedback_html,
    ];
    
    $build['right_column_end'] = [
      '#markup' => '</div>',
    ];
    
    $build['layout_end'] = [
      '#markup' => '</div>',
    ];
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }
  
  /**
   * Conference travel form page.
   */
  public function conferenceTravel(NodeInterface $node) {
    return $this->renderConferenceForm(
      $node,
      'other',
      'Travel Arrangements',
      'travel',
      'Please complete the travel requirements form below.'
    );
  }
  
  /**
   * Conference accommodations form page.
   * This is deprecated - redirects to custom form if found.
   */
  public function conferenceAccommodations(NodeInterface $node) {
    // Try to find an accommodations webform associated with this conference
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    foreach ($all_webforms as $webform_id => $webform) {
      // Check if this webform is assigned to this conference
      $webform_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      
      if ($webform_conference == $node->id()) {
        // Check if this looks like an accommodations form
        $webform_id_lower = strtolower($webform_id);
        $webform_title_lower = strtolower($webform->label());
        
        if (strpos($webform_id_lower, 'accommodat') !== false || 
            strpos($webform_title_lower, 'accommodat') !== false) {
          // Redirect to the generic custom form route
          return $this->redirect('avt_conference.conference_custom_form', [
            'node' => $node->id(),
            'webform_id' => $webform_id,
          ]);
        }
      }
    }
    
    // If no accommodations webform found, check for field-based form
    return $this->renderConferenceForm(
      $node,
      'field_accommodations_form',
      'Accommodation Request',
      'accommodations',
      'Please complete your accommodation requirements below.'
    );
  }
  
  /**
   * Conference payment proof upload page.
   */
  public function conferencePayment(NodeInterface $node) {
    return $this->renderConferenceForm(
      $node,
      'field_payment_form',
      'Payment Proof Upload',
      'payment',
      'Please upload your payment proof for verification.'
    );
  }
  
  /**
   * Generic method to render conference forms.
   */
  protected function renderConferenceForm(NodeInterface $node, $form_type_param, $title, $form_type, $description) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Get webform by type (form_type_param is now the form type, not field name)
    $webform = avt_conference_get_form_by_type($node->id(), $form_type_param);
    
    if (!$webform) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>' . $title . ' Not Available</h3>
          <p>' . $title . ' is not currently available for this conference.</p>
          <a href="/participant/conference/' . $node->id() . '">← Back to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check webform access for current user
    $webform_access = $webform->access('submission_create', $this->currentUser(), TRUE);
    if (!$webform_access->isAllowed()) {
      $build['no_access'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Access Denied</h3>
          <p>You do not have permission to submit this form.</p>
          <p>Please ensure you have registered for the conference first.</p>
          <a href="/participant/conference/' . $node->id() . '">← Return to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check if user has already submitted this form
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $this->currentUser()->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->accessCheck(FALSE);
    
    $existing_submissions = $query->execute();
    
    if (!empty($existing_submissions)) {
      $submission_id = reset($existing_submissions);
      $submission = $submission_storage->load($submission_id);
      
      // Show the existing submission
      $build['message'] = [
        '#markup' => '<div class="alert alert-success border-success shadow-sm mb-4">
          <div class="d-flex align-items-center mb-3">
            <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
            <div>
              <h4 class="alert-heading mb-1">Form Already Submitted</h4>
              <p class="mb-0 text-dark">You have already submitted the ' . strtolower($title) . ' for this conference. Your submitted information is shown below.</p>
            </div>
          </div>
          <a href="/participant/conference/' . $node->id() . '" class="btn btn-info">
            <i class="bi bi-arrow-left"></i> Return to Conference Dashboard
          </a>
        </div>',
      ];
      
      // Get submission data
      $data = $submission->getData();
      
      // Display the submitted data in a styled card
      $build['submission_card'] = [
        '#markup' => '<div class="card shadow-sm mb-4">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-file-text me-2"></i>' . htmlspecialchars($title) . '</h5>
          </div>
          <div class="card-body">
            <div class="row g-4">',
      ];
      
      // Build styled fields
      $fields_html = '';
      foreach ($data as $key => $value) {
        if (empty($value)) continue;
        
        // Format the label
        $label = ucwords(str_replace('_', ' ', $key));
        
        // Handle different field types
        if (is_array($value)) {
          $value = implode(', ', $value);
        }
        
        // Determine column width based on field type
        $col_class = (strlen($value) > 100 || in_array($key, ['abstract_text', 'abstract', 'description', 'content', 'comments', 'message', 'address', 'special_requirements'])) 
          ? 'col-12' 
          : 'col-md-6';
        
        $fields_html .= '<div class="' . $col_class . '">
          <div class="mb-3">
            <label class="form-label fw-bold text-primary mb-2">
              <i class="bi bi-tag-fill me-1"></i>' . htmlspecialchars($label) . '
            </label>
            <div class="p-3 bg-light border rounded">' . nl2br(htmlspecialchars($value)) . '</div>
          </div>
        </div>';
      }
      
      $build['submission_fields'] = [
        '#markup' => $fields_html . '
            </div>
          </div>
          <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
              <small class="text-muted">
                <i class="bi bi-calendar-check me-1"></i>
                Submitted on: ' . date('F j, Y \a\t g:i A', $submission->getCreatedTime()) . '
              </small>
              <small class="text-muted">
                <i class="bi bi-hash me-1"></i>
                Submission ID: ' . $submission->id() . '
              </small>
            </div>
          </div>
        </div>',
      ];
      
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check if registration is required and completed (except for registration form itself)
    if ($form_type !== 'registration') {
      $has_registration = $this->userHasRegistered($node->id(), $this->currentUser()->id());
      if (!$has_registration) {
        $build['registration_required'] = [
          '#markup' => '<div class="alert alert-warning">
            <h3>Registration Required</h3>
            <p>You must complete the conference registration before accessing this form.</p>
            <a href="/conference/' . $node->id() . '/register" class="btn btn-primary">Complete Registration First</a>
            <a href="/participant/conference/' . $node->id() . '">← Back to Conference Dashboard</a>
          </div>',
        ];
        $build['#attached']['library'][] = 'avt_conference/frontend';
        return $build;
      }
    }
    
    // Build the submission form
    $build['header'] = [
      '#markup' => '<div class="form-header">
        <h1>' . $title . ' for ' . $node->getTitle() . '</h1>
        <p>' . $description . '</p>
      </div>',
    ];
    
    // Use webform\'s getSubmissionForm with array of values
    $build['webform'] = $webform->getSubmissionForm([
      'entity_type' => 'node',
      'entity_id' => $node->id(),
    ]);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }
  
  /**
   * Check if user has registered for a conference.
   */
  protected function userHasRegistered($conference_id, $user_id) {
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', 'registration', 'CONTAINS')
      ->condition('uid', $user_id)
      ->condition('entity_type', 'node')
      ->condition('entity_id', $conference_id)
      ->accessCheck(FALSE)
      ->count();
    
    return $query->execute() > 0;
  }
  
  /**
   * Generic handler for custom conference webforms.
   */
  public function conferenceCustomForm(NodeInterface $node, $webform_id) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Load the webform
    $webform = \Drupal::entityTypeManager()->getStorage('webform')->load($webform_id);
    
    if (!$webform) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-danger">
          <h3>Form Not Found</h3>
          <p>The requested form could not be found.</p>
          <a href="/participant/conference/' . $node->id() . '">← Back to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Verify this webform is associated with this conference
    $webform_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    if ($webform_conference != $node->id()) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-danger">
          <h3>Access Denied</h3>
          <p>This form is not available for this conference.</p>
          <a href="/participant/conference/' . $node->id() . '">← Back to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check if user has registered for this conference first
    $has_registration = $this->userHasRegistered($node->id(), $this->currentUser()->id());
    if (!$has_registration) {
      $build['registration_required'] = [
        '#markup' => '<div class="alert alert-warning border-warning shadow-sm">
          <div class="d-flex align-items-start mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
            <div>
              <h4 class="alert-heading mb-1">Registration Required</h4>
              <p class="mb-0">You must complete the conference registration before accessing this form.</p>
            </div>
          </div>
          <div class="d-flex gap-2">
            <a href="/conference/' . $node->id() . '/register" class="btn btn-primary">
              <i class="bi bi-pencil-square"></i> Complete Registration First
            </a>
            <a href="/participant/conference/' . $node->id() . '" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left"></i> Back to Conference Dashboard
            </a>
          </div>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check webform access for current user
    $webform_access = $webform->access('submission_create', $this->currentUser(), TRUE);
    if (!$webform_access->isAllowed()) {
      $build['no_access'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Access Denied</h3>
          <p>You do not have permission to submit this form.</p>
          <a href="/participant/conference/' . $node->id() . '">← Return to Conference Dashboard</a>
        </div>',
      ];
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Check if user has already submitted this form
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform->id())
      ->condition('uid', $this->currentUser()->id())
      ->condition('entity_type', 'node')
      ->condition('entity_id', $node->id())
      ->accessCheck(FALSE);
    
    $existing_submissions = $query->execute();
    
    if (!empty($existing_submissions)) {
      $submission_id = reset($existing_submissions);
      $submission = $submission_storage->load($submission_id);
      
      // Show the existing submission with improved design
      $build['message'] = [
        '#markup' => '<div class="alert alert-success border-success shadow-sm mb-4">
          <div class="d-flex align-items-center mb-3">
            <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
            <div>
              <h4 class="alert-heading mb-1">Form Already Submitted</h4>
              <p class="mb-0 text-dark">You have already submitted this form for this conference. Your submitted information is shown below.</p>
            </div>
          </div>
          <a href="/participant/conference/' . $node->id() . '" class="btn btn-info">
            <i class="bi bi-arrow-left"></i> Return to Conference Dashboard
          </a>
        </div>',
      ];
      
      // Get submission data
      $data = $submission->getData();
      
      // Display the submitted data in a styled card
      $build['submission_card'] = [
        '#markup' => '<div class="card shadow-sm mb-4">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-file-text me-2"></i>' . htmlspecialchars($webform->label()) . '</h5>
          </div>
          <div class="card-body">
            <div class="row g-4">',
      ];
      
      // Build styled fields
      $fields_html = '';
      foreach ($data as $key => $value) {
        if (empty($value)) continue;
        
        // Format the label
        $label = ucwords(str_replace('_', ' ', $key));
        
        // Handle different field types
        if (is_array($value)) {
          $value = implode(', ', $value);
        }
        
        // Determine column width based on field type
        $col_class = (strlen($value) > 100 || in_array($key, ['abstract_text', 'abstract', 'description', 'content', 'comments', 'message', 'address', 'special_requirements', 'details'])) 
          ? 'col-12' 
          : 'col-md-6';
        
        $fields_html .= '<div class="' . $col_class . '">
          <div class="mb-3">
            <label class="form-label fw-bold text-primary mb-2">
              <i class="bi bi-tag-fill me-1"></i>' . htmlspecialchars($label) . '
            </label>
            <div class="p-3 bg-light border rounded">' . nl2br(htmlspecialchars($value)) . '</div>
          </div>
        </div>';
      }
      
      $build['submission_fields'] = [
        '#markup' => $fields_html . '
            </div>
          </div>
          <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
              <small class="text-muted">
                <i class="bi bi-calendar-check me-1"></i>
                Submitted on: ' . date('F j, Y \a\t g:i A', $submission->getCreatedTime()) . '
              </small>
              <small class="text-muted">
                <i class="bi bi-hash me-1"></i>
                Submission ID: ' . $submission->id() . '
              </small>
            </div>
          </div>
        </div>',
      ];
      
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
    }
    
    // Build the submission form
    $build['header'] = [
      '#markup' => '<div class="form-header mb-4">
        <h1>' . htmlspecialchars($webform->label()) . ' for ' . $node->getTitle() . '</h1>
        <p class="text-muted">' . htmlspecialchars($webform->getDescription() ?: 'Please complete the form below.') . '</p>
      </div>',
    ];
    
    // Use webform's getSubmissionForm with array of values
    $build['webform'] = $webform->getSubmissionForm([
      'entity_type' => 'node',
      'entity_id' => $node->id(),
    ]);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }
  
  /**
   * Title callback for custom conference forms.
   */
  public function getCustomFormTitle($webform_id) {
    $webform = \Drupal::entityTypeManager()->getStorage('webform')->load($webform_id);
    return $webform ? $webform->label() : 'Conference Form';
  }
  
  /**
   * Access callback for conference registration pages.
   */
  public function access(NodeInterface $node, AccountInterface $account) {
    // Check if node is a conference
    if ($node->bundle() !== 'conference') {
      return AccessResult::forbidden();
    }
    
    // Check if user has permission to view content
    if (!$account->hasPermission('access content')) {
      return AccessResult::forbidden();
    }
    
    // Check if conference is published
    if (!$node->isPublished()) {
      return AccessResult::forbidden();
    }
    
    return AccessResult::allowed();
  }
}