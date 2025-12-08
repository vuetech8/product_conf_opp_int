<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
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
    if (!$node->get('field_registration_form')->isEmpty()) {
      $webform = $node->get('field_registration_form')->entity;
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
    if (!$node->get('field_abstract_submission_form')->isEmpty()) {
      $webform = $node->get('field_abstract_submission_form')->entity;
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
    if (!$node->get('field_travel_form')->isEmpty()) {
      $webform = $node->get('field_travel_form')->entity;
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
            <strong>Registration Fee:</strong> $' . ($node->get('field_registration_fee')->value ?: '0.00') . '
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
    if (!$node->get('field_registration_form')->isEmpty()) {
      $total_forms++;
      $webform = $node->get('field_registration_form')->entity;
      if ($this->hasUserSubmitted($webform, $user, $node)) {
        $completed_forms++;
      }
    }
    
    // Check abstract form
    if (!$node->get('field_abstract_submission_form')->isEmpty()) {
      $total_forms++;
      $webform = $node->get('field_abstract_submission_form')->entity;
      if ($this->hasUserSubmitted($webform, $user, $node)) {
        $completed_forms++;
      }
    }
    
    // Check travel form
    if (!$node->get('field_travel_form')->isEmpty()) {
      $total_forms++;
      $webform = $node->get('field_travel_form')->entity;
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
    if ($node->get('field_registration_form')->isEmpty()) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Registration Not Available</h3>
          <p>Registration is not currently available for this conference.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
    $webform = $node->get('field_registration_form')->entity;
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
      
      // Show the existing submission
      $build['message'] = [
        '#markup' => '<div class="alert alert-success border-success shadow-sm mb-4">
          <div class="d-flex align-items-center mb-3">
            <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
            <div>
              <h4 class="alert-heading mb-1">Registration Already Completed</h4>
              <p class="mb-0 text-dark">You have already registered for this conference. Your submitted information is shown below.</p>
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
            <h5 class="mb-0"><i class="bi bi-person-check me-2"></i>Registration Details</h5>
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
   * Conference abstract submission form page.
   */
  public function conferenceAbstract(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has abstract form
    if ($node->get('field_abstract_submission_form')->isEmpty()) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Abstract Submission Not Available</h3>
          <p>Abstract submission is not currently available for this conference.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
    $webform = $node->get('field_abstract_submission_form')->entity;
    if (!$webform) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-error">
          <h3>Form Not Found</h3>
          <p>The abstract submission form for this conference could not be found.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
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
      $submission_id = reset($existing_submissions);
      $submission = $submission_storage->load($submission_id);
      
      // Show the existing submission
      $build['message'] = [
        '#markup' => '<div class="alert alert-success border-success shadow-sm mb-4">
          <div class="d-flex align-items-center mb-3">
            <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
            <div>
              <h4 class="alert-heading mb-1">Abstract Already Submitted</h4>
              <p class="mb-0 text-dark">You have already submitted an abstract for this conference. Your submitted information is shown below.</p>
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
            <h5 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Submitted Abstract Details</h5>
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
      
      $build['#attached']['library'][] = 'avt_conference/frontend';
      return $build;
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
    
    // Build the submission form using webform's render array
    $build['header'] = [
      '#markup' => '<div class="abstract-header">
        <h1>Submit Abstract for ' . $node->getTitle() . '</h1>
        <p>Please complete the abstract submission form below.</p>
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
   * Conference travel form page.
   */
  public function conferenceTravel(NodeInterface $node) {
    return $this->renderConferenceForm(
      $node,
      'field_travel_form',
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
  protected function renderConferenceForm(NodeInterface $node, $field_name, $title, $form_type, $description) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if field exists and conference has the specified form
    if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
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
    
    $webform = $node->get($field_name)->entity;
    if (!$webform) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-error">
          <h3>Form Not Found</h3>
          <p>The ' . strtolower($title) . ' for this conference could not be found.</p>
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