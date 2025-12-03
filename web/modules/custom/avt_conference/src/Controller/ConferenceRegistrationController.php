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
      $build['already_submitted'] = [
        '#markup' => '<div class="alert alert-info" style="padding: 30px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 8px; margin: 20px 0;">
          <h2 style="color: #0c5460; margin-top: 0;">✅ Abstract Already Submitted</h2>
          <p style="color: #0c5460;">You have already submitted an abstract for this conference. Only one submission per user is allowed.</p>
          <p style="margin-top: 20px;">
            <a href="/participant/conference/' . $node->id() . '" class="btn btn-primary" style="display: inline-block; padding: 10px 20px; background: #17a2b8; color: white; text-decoration: none; border-radius: 5px;">← Return to Conference Dashboard</a>
          </p>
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
      '#markup' => '<div class="abstract-header">
        <h1>Submit Abstract for ' . $node->getTitle() . '</h1>
        <p>Please complete the abstract submission form below.</p>
      </div>',
    ];
    
    $build['webform'] = \Drupal::formBuilder()->getForm($webform_submission_form);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
  }
  
  /**
   * Conference travel form page.
   */
  public function conferenceTravel(NodeInterface $node) {
    $build = [];
    
    // Check if user is logged in
    if ($this->currentUser()->isAnonymous()) {
      return $this->redirect('user.login', [], ['query' => ['destination' => \Drupal::request()->getRequestUri()]]);
    }
    
    // Check if conference has travel form
    if ($node->get('field_travel_form')->isEmpty()) {
      $build['no_form'] = [
        '#markup' => '<div class="alert alert-warning">
          <h3>Travel Form Not Available</h3>
          <p>Travel arrangements form is not currently available for this conference.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
      return $build;
    }
    
    $webform = $node->get('field_travel_form')->entity;
    if (!$webform) {
      $build['error'] = [
        '#markup' => '<div class="alert alert-error">
          <h3>Form Not Found</h3>
          <p>The travel form for this conference could not be found.</p>
          <a href="' . $node->toUrl()->toString() . '">← Back to Conference</a>
        </div>',
      ];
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
      '#markup' => '<div class="travel-header">
        <h1>Travel Arrangements for ' . $node->getTitle() . '</h1>
        <p>Please complete the travel requirements form below.</p>
      </div>',
    ];
    
    $build['webform'] = \Drupal::formBuilder()->getForm($webform_submission_form);
    
    $build['#attached']['library'][] = 'avt_conference/frontend';
    
    return $build;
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