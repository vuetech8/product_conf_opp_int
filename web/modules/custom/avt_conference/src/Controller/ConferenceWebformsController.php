<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Conference Webforms management.
 */
class ConferenceWebformsController extends ControllerBase {

  /**
   * Display webforms setup page.
   */
  public function webforms() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📝 Conference Webform Generator</h1>
          <p>Set up registration and submission forms for your conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];

    // Conference Registration Form
    $build['registration_form'] = [
      '#type' => 'details',
      '#title' => '📋 Conference Registration Form',
      '#open' => TRUE,
      'status' => [
        '#markup' => $this->getWebformStatus('conference_registration'),
      ],
      'instructions' => [
        '#markup' => $this->getRegistrationFormInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
          <a href="' . Url::fromRoute('entity.webform.collection')->toString() . '" class="button">📋 Manage Webforms</a>
        </div>',
      ],
    ];

    // Abstract Submission Form
    $build['abstract_form'] = [
      '#type' => 'details',
      '#title' => '📄 Abstract Submission Form',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getWebformStatus('abstract_submission'),
      ],
      'instructions' => [
        '#markup' => $this->getAbstractFormInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
        </div>',
      ],
    ];

    // Speaker Registration Form
    $build['speaker_form'] = [
      '#type' => 'details',
      '#title' => '🎤 Speaker Registration Form',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getWebformStatus('speaker_registration'),
      ],
      'instructions' => [
        '#markup' => $this->getSpeakerFormInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
        </div>',
      ],
    ];

    // Committee Application Form
    $build['committee_form'] = [
      '#type' => 'details',
      '#title' => '🏛️ Committee Application Form',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getWebformStatus('committee_application'),
      ],
      'instructions' => [
        '#markup' => $this->getCommitteeFormInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
        </div>',
      ],
    ];

    $build['#attached']['library'][] = 'avt_conference/webforms';

    return $build;
  }

  /**
   * Get webform status.
   */
  protected function getWebformStatus($webform_id) {
    $exists = $this->webformExists($webform_id);
    
    if ($exists) {
      $webform = $this->entityTypeManager()->getStorage('webform')->load($webform_id);
      $submission_count = $this->getSubmissionCount($webform_id);
      
      return '<div class="status-success">
        ✅ <strong>Webform Created</strong><br>
        📊 Submissions: ' . $submission_count . '<br>
        📝 Status: Active<br>
        <a href="' . Url::fromRoute('entity.webform.edit_form', ['webform' => $webform_id])->toString() . '">Edit Webform</a> | 
        <a href="' . Url::fromRoute('entity.webform.results_submissions', ['webform' => $webform_id, 'submission_view' => 'default'])->toString() . '">View Submissions</a>
      </div>';
    } else {
      return '<div class="status-warning">
        ❌ <strong>Webform Not Created</strong><br>
        Follow the instructions below to create this webform.
      </div>';
    }
  }

  /**
   * Registration form instructions.
   */
  protected function getRegistrationFormInstructions() {
    return '
    <h3>Conference Registration Form Setup:</h3>
    
    <h4>1. Basic Webform Setup</h4>
    <ul>
      <li>Go to <strong>Structure > Webforms > Add webform</strong></li>
      <li><strong>Title:</strong> Conference Registration</li>
      <li><strong>Machine name:</strong> conference_registration</li>
      <li><strong>Description:</strong> Registration form for conference attendees</li>
      <li>Save the webform</li>
    </ul>
    
    <h4>2. Add Form Elements</h4>
    <p>Click "Build" and add these elements:</p>
    
    <div class="form-elements">
      <h5>👤 Personal Information Section</h5>
      <ul>
        <li><strong>Section:</strong> Personal Information</li>
        <li><strong>First Name</strong> (textfield, required)</li>
        <li><strong>Last Name</strong> (textfield, required)</li>
        <li><strong>Email</strong> (email, required)</li>
        <li><strong>Phone</strong> (telephone, required)</li>
        <li><strong>Organization/Institution</strong> (textfield, required)</li>
        <li><strong>Designation</strong> (textfield)</li>
      </ul>
      
      <h5>🎯 Registration Details Section</h5>
      <ul>
        <li><strong>Section:</strong> Registration Details</li>
        <li><strong>Conference</strong> (entity_autocomplete, target: Conference content type)</li>
        <li><strong>Registration Type</strong> (select: Student/Faculty/Industry/International)</li>
        <li><strong>Dietary Requirements</strong> (textarea)</li>
        <li><strong>Accommodation Required</strong> (checkbox)</li>
        <li><strong>Special Assistance</strong> (textarea)</li>
      </ul>
      
      <h5>💳 Payment Information Section</h5>
      <ul>
        <li><strong>Section:</strong> Payment Information</li>
        <li><strong>Payment Method</strong> (radios: Online/Bank Transfer/Cash)</li>
        <li><strong>Transaction ID</strong> (textfield)</li>
        <li><strong>Payment Receipt</strong> (file upload, PDF/JPG)</li>
      </ul>
      
      <h5>📄 Additional Information</h5>
      <ul>
        <li><strong>How did you hear about us?</strong> (select)</li>
        <li><strong>Comments/Questions</strong> (textarea)</li>
        <li><strong>Terms and Conditions</strong> (checkbox, required)</li>
      </ul>
    </div>
    
    <h4>3. Email Settings</h4>
    <p>Set up email handlers:</p>
    <ul>
      <li><strong>Confirmation Email:</strong> To registrant</li>
      <li><strong>Admin Notification:</strong> To conference organizers</li>
    </ul>
    
    <h4>4. Form Settings</h4>
    <ul>
      <li><strong>Submission limit:</strong> 1 per user (optional)</li>
      <li><strong>Confirmation message:</strong> Thank you for registering</li>
      <li><strong>Redirect URL:</strong> Conference details page</li>
    </ul>
    ';
  }

  /**
   * Abstract submission form instructions.
   */
  protected function getAbstractFormInstructions() {
    return '
    <h3>Abstract Submission Form Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Title:</strong> Abstract Submission</li>
      <li><strong>Machine name:</strong> abstract_submission</li>
      <li><strong>Description:</strong> Submit abstracts for conference presentations</li>
    </ul>
    
    <h4>2. Form Elements:</h4>
    
    <div class="form-elements">
      <h5>👤 Author Information</h5>
      <ul>
        <li><strong>Primary Author Name</strong> (textfield, required)</li>
        <li><strong>Primary Author Email</strong> (email, required)</li>
        <li><strong>Primary Author Affiliation</strong> (textfield, required)</li>
        <li><strong>Co-Authors</strong> (textarea, format: Name, Affiliation)</li>
      </ul>
      
      <h5>📄 Abstract Details</h5>
      <ul>
        <li><strong>Conference</strong> (entity_autocomplete)</li>
        <li><strong>Abstract Title</strong> (textfield, required)</li>
        <li><strong>Abstract</strong> (textarea, required, max 500 words)</li>
        <li><strong>Keywords</strong> (textfield, comma-separated)</li>
        <li><strong>Presentation Type</strong> (radios: Oral/Poster)</li>
        <li><strong>Track/Session</strong> (select)</li>
      </ul>
      
      <h5>📎 File Uploads</h5>
      <ul>
        <li><strong>Abstract PDF</strong> (file, PDF only, required)</li>
        <li><strong>Supporting Documents</strong> (file, multiple, PDF/DOC)</li>
        <li><strong>Author Photo</strong> (image, JPG/PNG)</li>
      </ul>
    </div>
    ';
  }

  /**
   * Speaker registration form instructions.
   */
  protected function getSpeakerFormInstructions() {
    return '
    <h3>Speaker Registration Form Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Title:</strong> Speaker Registration</li>
      <li><strong>Machine name:</strong> speaker_registration</li>
      <li><strong>Description:</strong> Registration for conference speakers</li>
    </ul>
    
    <h4>2. Form Elements:</h4>
    
    <div class="form-elements">
      <h5>👤 Speaker Information</h5>
      <ul>
        <li><strong>Full Name</strong> (textfield, required)</li>
        <li><strong>Email</strong> (email, required)</li>
        <li><strong>Phone</strong> (telephone)</li>
        <li><strong>Professional Title</strong> (textfield)</li>
        <li><strong>Organization</strong> (textfield, required)</li>
        <li><strong>Biography</strong> (textarea, required, max 200 words)</li>
      </ul>
      
      <h5>🎤 Session Information</h5>
      <ul>
        <li><strong>Conference</strong> (entity_autocomplete)</li>
        <li><strong>Session Title</strong> (textfield, required)</li>
        <li><strong>Session Abstract</strong> (textarea, required)</li>
        <li><strong>Session Type</strong> (radios: Keynote/Invited/Regular)</li>
        <li><strong>Duration</strong> (select: 30/45/60 minutes)</li>
        <li><strong>Technical Requirements</strong> (checkboxes)</li>
      </ul>
      
      <h5>📎 Documents</h5>
      <ul>
        <li><strong>Speaker Photo</strong> (image, required, high-res)</li>
        <li><strong>Presentation Slides</strong> (file, PDF/PPT)</li>
        <li><strong>CV/Resume</strong> (file, PDF)</li>
      </ul>
    </div>
    ';
  }

  /**
   * Committee application form instructions.
   */
  protected function getCommitteeFormInstructions() {
    return '
    <h3>Committee Application Form Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Title:</strong> Committee Application</li>
      <li><strong>Machine name:</strong> committee_application</li>
      <li><strong>Description:</strong> Apply to join conference organizing committee</li>
    </ul>
    
    <h4>2. Form Elements:</h4>
    
    <div class="form-elements">
      <h5>👤 Applicant Information</h5>
      <ul>
        <li><strong>Full Name</strong> (textfield, required)</li>
        <li><strong>Email</strong> (email, required)</li>
        <li><strong>Phone</strong> (telephone)</li>
        <li><strong>Current Position</strong> (textfield, required)</li>
        <li><strong>Organization</strong> (textfield, required)</li>
        <li><strong>Experience</strong> (textarea, required)</li>
      </ul>
      
      <h5>🎯 Committee Preferences</h5>
      <ul>
        <li><strong>Conference</strong> (entity_autocomplete)</li>
        <li><strong>Preferred Role</strong> (checkboxes: Chair/Co-chair/Member)</li>
        <li><strong>Area of Interest</strong> (checkboxes: Technical/Finance/Logistics)</li>
        <li><strong>Availability</strong> (textarea)</li>
        <li><strong>Previous Committee Experience</strong> (textarea)</li>
      </ul>
      
      <h5>📎 Supporting Documents</h5>
      <ul>
        <li><strong>CV/Resume</strong> (file, PDF, required)</li>
        <li><strong>Cover Letter</strong> (file, PDF)</li>
      </ul>
    </div>
    ';
  }

  /**
   * Helper methods.
   */
  protected function webformExists($webform_id) {
    try {
      $webform = $this->entityTypeManager()->getStorage('webform')->load($webform_id);
      return !empty($webform);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  protected function getSubmissionCount($webform_id) {
    try {
      $count = $this->entityTypeManager()
        ->getStorage('webform_submission')
        ->getQuery()
        ->condition('webform_id', $webform_id)
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      return $count;
    } catch (\Exception $e) {
      return 0;
    }
  }

}