<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Opportunity Webforms management.
 */
class OpportunityWebformsController extends ControllerBase {

  /**
   * Display webforms setup page.
   */
  public function webforms() {
    $build = [];
    
    // Get user role for display
    $current_user = \Drupal::currentUser();
    $user_roles = $current_user->getRoles();
    $role_display = 'User';
    $role_icon = 'bi-person';
    if (in_array('administrator', $user_roles)) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $user_roles)) {
      $role_display = 'Opportunity Admin';
      $role_icon = 'bi-person-gear';
    }

    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-6 fw-bold mb-2">📝 Opportunity Webform Generator</h1>
            <p class="lead mb-0">Set up application forms for job seekers and registration forms</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-6 px-3 py-2 mb-2 d-block">
              <i class="bi ' . $role_icon . '"></i> ' . $role_display . '
            </span>
            <a href="/opportunity-admin/dashboard" class="btn btn-light btn-sm">
              <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
          </div>
        </div>
      </div>',
    ];

    // Job Application Form
    $build['job_application'] = [
      '#type' => 'details',
      '#title' => '📋 Job Application Form',
      '#open' => TRUE,
      'status' => [
        '#markup' => $this->getWebformStatus('job_application'),
      ],
      'instructions' => [
        '#markup' => $this->getJobApplicationInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
          <a href="' . Url::fromRoute('entity.webform.collection')->toString() . '" class="button">📋 Manage Webforms</a>
        </div>',
      ],
    ];

    // Candidate Registration Form
    $build['candidate_registration'] = [
      '#type' => 'details',
      '#title' => '👤 Candidate Registration Form',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getWebformStatus('candidate_registration'),
      ],
      'instructions' => [
        '#markup' => $this->getCandidateRegistrationInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
        </div>',
      ],
    ];

    // Employer Registration Form
    $build['employer_registration'] = [
      '#type' => 'details',
      '#title' => '🏢 Employer Registration Form',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getWebformStatus('employer_registration'),
      ],
      'instructions' => [
        '#markup' => $this->getEmployerRegistrationInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('entity.webform.add_form')->toString() . '" class="button button--primary">➕ Create Webform</a>
        </div>',
      ],
    ];

    $build['#attached']['library'][] = 'avt_opportunity/webforms';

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
   * Job application form instructions.
   */
  protected function getJobApplicationInstructions() {
    return '
    <h3>Job Application Form Setup:</h3>
    
    <h4>1. Basic Webform Setup</h4>
    <ul>
      <li>Go to <strong>Structure > Webforms > Add webform</strong></li>
      <li><strong>Title:</strong> Job Application</li>
      <li><strong>Machine name:</strong> job_application</li>
      <li><strong>Description:</strong> Standard application form for all job opportunities</li>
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
        <li><strong>Current Address</strong> (textarea)</li>
        <li><strong>Date of Birth</strong> (date)</li>
        <li><strong>Nationality</strong> (select)</li>
      </ul>
      
      <h5>💼 Professional Information Section</h5>
      <ul>
        <li><strong>Section:</strong> Professional Information</li>
        <li><strong>Current Position</strong> (textfield)</li>
        <li><strong>Current Organization</strong> (textfield)</li>
        <li><strong>Years of Experience</strong> (select: 0-1, 2-5, 6-10, 10+)</li>
        <li><strong>Education Level</strong> (select: High School, Bachelor, Master, PhD)</li>
        <li><strong>Field of Study</strong> (textfield)</li>
        <li><strong>Skills</strong> (checkboxes or textarea)</li>
        <li><strong>Certifications</strong> (textarea)</li>
      </ul>
      
      <h5>📄 Documents Section</h5>
      <ul>
        <li><strong>Section:</strong> Documents</li>
        <li><strong>Resume/CV</strong> (file upload, PDF/DOC, required)</li>
        <li><strong>Cover Letter</strong> (file upload or textarea)</li>
        <li><strong>Portfolio</strong> (file upload, multiple)</li>
        <li><strong>LinkedIn Profile</strong> (url)</li>
        <li><strong>Personal Website</strong> (url)</li>
      </ul>
      
      <h5>🎯 Application Details Section</h5>
      <ul>
        <li><strong>Section:</strong> Application Details</li>
        <li><strong>Position Applied For</strong> (entity_autocomplete, target: Opportunity)</li>
        <li><strong>Expected Salary</strong> (textfield)</li>
        <li><strong>Available Start Date</strong> (date)</li>
        <li><strong>Willing to Relocate</strong> (radios: Yes/No)</li>
        <li><strong>Work Authorization</strong> (select: Citizen, Visa Required, etc.)</li>
        <li><strong>Additional Comments</strong> (textarea)</li>
      </ul>
      
      <h5>✅ Final Section</h5>
      <ul>
        <li><strong>Terms and Conditions</strong> (checkbox, required)</li>
        <li><strong>Newsletter Subscription</strong> (checkbox)</li>
      </ul>
    </div>
    
    <h4>3. Email Settings</h4>
    <p>Set up email handlers:</p>
    <ul>
      <li><strong>Confirmation Email:</strong> To applicants confirming application receipt</li>
      <li><strong>Admin Notification:</strong> To HR team about new applications</li>
    </ul>';
  }

  /**
   * Candidate registration form instructions.
   */
  protected function getCandidateRegistrationInstructions() {
    return '
    <h3>Candidate Registration Form Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Title:</strong> Candidate Registration</li>
      <li><strong>Machine name:</strong> candidate_registration</li>
      <li><strong>Description:</strong> Registration form for job seekers to create profiles</li>
    </ul>
    
    <h4>2. Form Elements:</h4>
    
    <div class="form-elements">
      <h5>🔐 Account Information</h5>
      <ul>
        <li><strong>Username</strong> (textfield, required)</li>
        <li><strong>Password</strong> (password, required)</li>
        <li><strong>Confirm Password</strong> (password_confirm, required)</li>
        <li><strong>Email Address</strong> (email, required)</li>
      </ul>
      
      <h5>👤 Personal Profile</h5>
      <ul>
        <li><strong>Full Name</strong> (textfield, required)</li>
        <li><strong>Profile Photo</strong> (image upload)</li>
        <li><strong>Phone Number</strong> (telephone)</li>
        <li><strong>Location</strong> (textfield)</li>
        <li><strong>Professional Summary</strong> (textarea)</li>
      </ul>
      
      <h5>🎯 Job Preferences</h5>
      <ul>
        <li><strong>Preferred Job Categories</strong> (checkboxes)</li>
        <li><strong>Desired Salary Range</strong> (select)</li>
        <li><strong>Preferred Locations</strong> (checkboxes)</li>
        <li><strong>Job Type Preference</strong> (checkboxes: Full-time, Part-time, etc.)</li>
        <li><strong>Remote Work Preference</strong> (radios)</li>
      </ul>
    </div>';
  }

  /**
   * Government organization registration form instructions.
   */
  protected function getEmployerRegistrationInstructions() {
    return '
    <h3>Government Organization Registration Form Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Title:</strong> Government Organization Registration</li>
      <li><strong>Machine name:</strong> govt_organization_registration</li>
      <li><strong>Description:</strong> Registration form for government departments and organizations to post opportunities</li>
    </ul>
    
    <h4>2. Form Elements:</h4>
    
    <div class="form-elements">
      <h5>🔐 Account Information</h5>
      <ul>
        <li><strong>Official Email</strong> (email, required)</li>
        <li><strong>Password</strong> (password, required)</li>
        <li><strong>Confirm Password</strong> (password_confirm, required)</li>
        <li><strong>Authorized Person Name</strong> (textfield, required)</li>
        <li><strong>Designation</strong> (textfield, required)</li>
        <li><strong>Employee ID</strong> (textfield)</li>
      </ul>
      
      <h5>�️ Government Organization Information</h5>
      <ul>
        <li><strong>Department/Ministry Name</strong> (textfield, required)</li>
        <li><strong>Organization Type</strong> (select: Ministry, Department, Agency, PSU, Autonomous Body)</li>
        <li><strong>Parent Ministry</strong> (textfield)</li>
        <li><strong>Official Website</strong> (url)</li>
        <li><strong>Organization Description</strong> (textarea)</li>
        <li><strong>Organization Logo</strong> (image upload)</li>
      </ul>
      
      <h5>📍 Location & Contact</h5>
      <ul>
        <li><strong>Office Address</strong> (textarea, required)</li>
        <li><strong>Office Phone</strong> (telephone, required)</li>
        <li><strong>District</strong> (textfield, required)</li>
        <li><strong>State</strong> (select, required)</li>
        <li><strong>Pin Code</strong> (textfield, required)</li>
      </ul>
      
      <h5>📋 Authorization & Verification</h5>
      <ul>
        <li><strong>Organization Code</strong> (textfield, required)</li>
        <li><strong>Authorization Letter</strong> (file upload, required)</li>
        <li><strong>Office Order Copy</strong> (file upload)</li>
        <li><strong>ID Proof of Authorized Person</strong> (file upload, required)</li>
        <li><strong>Terms & Conditions</strong> (checkbox, required)</li>
      </ul>
    </div>';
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