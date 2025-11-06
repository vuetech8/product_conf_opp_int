<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Opportunity System User Guide.
 */
class OpportunityGuideController extends ControllerBase {

  /**
   * Display the user guide overview.
   */
  public function userGuide() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="opportunity-guide">
        <div class="guide-header">
          <h1>📚 Opportunity System User Guide</h1>
          <p>Complete setup and management guide for the AVT Opportunity Management System. Follow these step-by-step instructions to configure your career portal.</p>
        </div>
      </div>',
    ];

    // Progress tracker
    $build['progress'] = [
      '#markup' => $this->getProgressTracker(),
    ];

    // Guide sections
    $sections = $this->getGuideSections();
    
    foreach ($sections as $id => $section) {
      $build[$id] = [
        '#type' => 'details',
        '#title' => $section['title'],
        '#open' => ($id === 'content_types'), // Open first section by default
        '#attributes' => ['class' => ['guide-section'], 'data-section' => $id],
        'content' => [
          '#markup' => $section['content'],
        ],
        'actions' => [
          '#markup' => $section['actions'],
        ],
      ];
    }

    $build['quick_reference'] = [
      '#type' => 'details',
      '#title' => '🔖 Quick Reference',
      '#open' => FALSE,
      'content' => [
        '#markup' => $this->getQuickReference(),
      ],
    ];

    // Add CSS
    $build['#attached']['library'][] = 'avt_opportunity/guide';

    return $build;
  }

  /**
   * Display a specific guide section.
   */
  public function guideSection($section) {
    $sections = $this->getGuideSections();
    
    if (!isset($sections[$section])) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }
    
    $section_data = $sections[$section];
    
    $build['header'] = [
      '#markup' => '<div class="guide-section-header">
        <h1>' . $section_data['title'] . '</h1>
        <p>' . $section_data['description'] . '</p>
      </div>',
    ];
    
    $build['content'] = [
      '#markup' => $section_data['detailed_content'],
    ];
    
    $build['actions'] = [
      '#markup' => $section_data['actions'],
    ];

    $build['#attached']['library'][] = 'avt_opportunity/guide';

    return $build;
  }

  /**
   * Get progress indicator.
   */
  protected function getProgressTracker() {
    return '
    <div class="progress-tracker">
      <h2>🎯 Setup Progress</h2>
      <div class="progress-steps">
        <div class="progress-line" style="width: 25%"></div>
        <div class="progress-step">
          <div class="step-circle completed">1</div>
          <div class="step-label completed">Content Types</div>
        </div>
        <div class="progress-step">
          <div class="step-circle active">2</div>
          <div class="step-label active">Taxonomy</div>
        </div>
        <div class="progress-step">
          <div class="step-circle">3</div>
          <div class="step-label">Webforms</div>
        </div>
        <div class="progress-step">
          <div class="step-circle">4</div>
          <div class="step-label">Permissions</div>
        </div>
        <div class="progress-step">
          <div class="step-circle">5</div>
          <div class="step-label">Configuration</div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get guide sections.
   */
  protected function getGuideSections() {
    return [
      'content_types' => [
        'title' => '🏗️ Step 1: Create Content Types',
        'description' => 'Set up the fundamental content structure for opportunities and companies.',
        'content' => $this->getContentTypesContent(),
        'actions' => $this->getContentTypesActions(),
        'detailed_content' => $this->getContentTypesDetailedContent(),
      ],
      'taxonomy' => [
        'title' => '🗂️ Step 2: Set up Taxonomy',
        'description' => 'Create categories and classification systems for opportunities.',
        'content' => $this->getTaxonomyContent(),
        'actions' => $this->getTaxonomyActions(),
        'detailed_content' => $this->getTaxonomyDetailedContent(),
      ],
      'webforms' => [
        'title' => '📝 Step 3: Create Application Forms',
        'description' => 'Set up job application and registration forms.',
        'content' => $this->getWebformsContent(),
        'actions' => $this->getWebformsActions(),
        'detailed_content' => $this->getWebformsDetailedContent(),
      ],
      'permissions' => [
        'title' => '🔐 Step 4: Configure Permissions',
        'description' => 'Set up user roles and access permissions.',
        'content' => $this->getPermissionsContent(),
        'actions' => $this->getPermissionsActions(),
        'detailed_content' => $this->getPermissionsDetailedContent(),
      ],
      'configuration' => [
        'title' => '⚙️ Step 5: System Configuration',
        'description' => 'Configure system settings and integrations.',
        'content' => $this->getConfigurationContent(),
        'actions' => $this->getConfigurationActions(),
        'detailed_content' => $this->getConfigurationDetailedContent(),
      ],
    ];
  }

  /**
   * Content types section.
   */
  protected function getContentTypesContent() {
    return '
    <div class="section-description">
      Create the foundation of your opportunity system by setting up content types for government job opportunities and applications.
    </div>
    
    <div class="checklist">
      <h4>📋 Required Content Types:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Opportunity</strong><p>Government job postings, internships, and career opportunities</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Application</strong><p>Job application records (optional, can use webforms instead)</p></div></li>
      </ul>
    </div>';
  }

  protected function getContentTypesActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Create Content Type', 'node.type_add', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('View Content Types', 'entity.node_type.collection', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
      ' . Link::createFromRoute('Detailed Instructions', 'avt_opportunity.content_types', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getContentTypesDetailedContent() {
    return '
    <h3>Creating Content Types for Government Opportunity System</h3>
    
    <div class="content-type-setup">
      <h4>1. Opportunity Content Type</h4>
      <p><strong>Path:</strong> Structure > Content types > Add content type</p>
      
      <div class="field-specifications">
        <h5>Basic Settings:</h5>
        <ul>
          <li><strong>Name:</strong> Opportunity</li>
          <li><strong>Machine name:</strong> opportunity</li>
          <li><strong>Description:</strong> Government job opportunities, internships, and career postings</li>
        </ul>
        
        <h5>Required Fields:</h5>
        <ul>
          <li><strong>Position Title</strong> (Text - single line, required)</li>
          <li><strong>Department/Ministry</strong> (Text - single line, required)</li>
          <li><strong>Job Description</strong> (Text - formatted, long, required)</li>
          <li><strong>Eligibility Criteria</strong> (Text - formatted, long, required)</li>
          <li><strong>Position Type</strong> (List - Permanent, Temporary, Contract, Internship, Fellowship)</li>
          <li><strong>Location</strong> (Text - single line, required)</li>
          <li><strong>Pay Scale/Grade</strong> (Text - single line)</li>
          <li><strong>Application Deadline</strong> (Date, required)</li>
          <li><strong>Job Category</strong> (Term reference to Government Sectors vocabulary)</li>
          <li><strong>Experience Required</strong> (Text - single line)</li>
          <li><strong>Qualifications Required</strong> (Text - formatted, long, required)</li>
          <li><strong>Benefits</strong> (Text - formatted, long)</li>
          <li><strong>Contact Email</strong> (Email, required)</li>
          <li><strong>Application Process</strong> (Text - formatted, long)</li>
          <li><strong>Selection Process</strong> (Text - formatted)</li>
          <li><strong>Number of Positions</strong> (Number - integer)</li>
        </ul>
      </div>
    </div>';
  }

  /**
   * Taxonomy section.
   */
  protected function getTaxonomyContent() {
    return '
    <div class="section-description">
      Set up classification systems to organize government opportunities by sectors, services, and qualifications.
    </div>
    
    <div class="checklist">
      <h4>📂 Required Vocabularies:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Government Sectors</strong><p>Defense, Space, Education, Healthcare, Administration, etc.</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Service Categories</strong><p>Administrative, Technical, Scientific, Defense, Judicial, etc.</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Qualifications</strong><p>Educational qualifications, technical skills, certifications</p></div></li>
        <li><div class="step-number">4</div><div class="step-content"><strong>Locations</strong><p>Cities, states, regions, duty stations</p></div></li>
      </ul>
    </div>';
  }

  protected function getTaxonomyActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Add Vocabulary', 'entity.taxonomy_vocabulary.add_form', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('Manage Vocabularies', 'entity.taxonomy_vocabulary.collection', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getTaxonomyDetailedContent() {
    return '
    <h3>Setting Up Taxonomy for Government Opportunity Classification</h3>
    
    <div class="taxonomy-setup">
      <h4>1. Government Sectors Vocabulary</h4>
      <p><strong>Path:</strong> Structure > Taxonomy > Add vocabulary</p>
      
      <div class="vocabulary-settings">
        <h5>Basic Settings:</h5>
        <ul>
          <li><strong>Name:</strong> Government Sectors</li>
          <li><strong>Machine name:</strong> government_sectors</li>
          <li><strong>Description:</strong> Different government sectors and departments</li>
        </ul>
        
        <h5>Sample Terms:</h5>
        <ul>
          <li>Space & Satellite Technology</li>
          <li>Defense & Security</li>
          <li>Education & Research</li>
          <li>Healthcare & Medical Services</li>
          <li>Administration & Governance</li>
          <li>Finance & Revenue</li>
          <li>Infrastructure & Development</li>
          <li>Science & Technology</li>
          <li>Legal & Judicial Services</li>
          <li>Information & Broadcasting</li>
        </ul>
      </div>
      
      <h4>2. Service Categories Vocabulary</h4>
      <div class="vocabulary-settings">
        <h5>Sample Terms:</h5>
        <ul>
          <li>Administrative Service</li>
          <li>Technical Service</li>
          <li>Scientific Service</li>
          <li>Defense Service</li>
          <li>Judicial Service</li>
          <li>Educational Service</li>
          <li>Medical Service</li>
          <li>Engineering Service</li>
          <li>Research & Development</li>
          <li>Support & Allied Services</li>
        </ul>
      </div>
    </div>';
  }

  /**
   * Webforms section.
   */
  protected function getWebformsContent() {
    return '
    <div class="section-description">
      Create application forms for candidates to apply for government opportunities and register on your platform.
    </div>
    
    <div class="checklist">
      <h4>📝 Required Forms:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Job Application Form</strong><p>Standard application form for all government opportunities</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Candidate Registration</strong><p>User registration with profile information</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Department Registration</strong><p>Government department registration for posting opportunities</p></div></li>
      </ul>
    </div>';
  }

  protected function getWebformsActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Create Webform', 'entity.webform.add_form', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('Manage Webforms', 'entity.webform.collection', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
      ' . Link::createFromRoute('Form Generator', 'avt_opportunity.webforms', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getWebformsDetailedContent() {
    return '
    <h3>Creating Application Forms</h3>
    
    <div class="webform-setup">
      <h4>1. Job Application Form</h4>
      <p><strong>Machine name:</strong> job_application</p>
      
      <div class="form-fields">
        <h5>Personal Information:</h5>
        <ul>
          <li>Full Name (required)</li>
          <li>Email Address (required)</li>
          <li>Phone Number (required)</li>
          <li>Current Address</li>
          <li>Date of Birth</li>
        </ul>
        
        <h5>Professional Information:</h5>
        <ul>
          <li>Current Position</li>
          <li>Years of Experience</li>
          <li>Education Level</li>
          <li>Skills (checkboxes)</li>
          <li>Resume Upload (required)</li>
          <li>Cover Letter</li>
          <li>Portfolio/LinkedIn URL</li>
        </ul>
        
        <h5>Application Specific:</h5>
        <ul>
          <li>Position Applied For (entity reference)</li>
          <li>Expected Salary</li>
          <li>Available Start Date</li>
          <li>Willing to Relocate</li>
          <li>Additional Comments</li>
        </ul>
      </div>
    </div>';
  }

  /**
   * Permissions section.
   */
  protected function getPermissionsContent() {
    return '
    <div class="section-description">
      Configure user roles and permissions to control who can create, edit, and view different types of content.
    </div>
    
    <div class="checklist">
      <h4>👥 User Roles:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Job Seeker</strong><p>Can view opportunities and submit applications</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Employer</strong><p>Can create and manage opportunity postings</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>HR Manager</strong><p>Can manage all opportunities and applications</p></div></li>
        <li><div class="step-number">4</div><div class="step-content"><strong>Administrator</strong><p>Full system access and configuration</p></div></li>
      </ul>
    </div>';
  }

  protected function getPermissionsActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Manage Roles', 'entity.user_role.collection', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('Permissions', 'user.admin_permissions', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getPermissionsDetailedContent() {
    return '
    <h3>Setting Up User Roles and Permissions</h3>
    
    <div class="permissions-setup">
      <h4>Job Seeker Role Permissions:</h4>
      <ul>
        <li>✅ View published opportunity content</li>
        <li>✅ Submit job application webforms</li>
        <li>✅ Create and edit own user profile</li>
        <li>✅ View company profiles</li>
        <li>❌ Create or edit opportunities</li>
        <li>❌ Access admin sections</li>
      </ul>
      
      <h4>Employer Role Permissions:</h4>
      <ul>
        <li>✅ Create opportunity content</li>
        <li>✅ Edit own opportunity content</li>
        <li>✅ View job applications for own postings</li>
        <li>✅ Create and edit company profiles</li>
        <li>❌ View other employers\' applications</li>
        <li>❌ Access system configuration</li>
      </ul>
      
      <h4>HR Manager Role Permissions:</h4>
      <ul>
        <li>✅ Create, edit, delete all opportunities</li>
        <li>✅ View all job applications</li>
        <li>✅ Manage user accounts</li>
        <li>✅ Access reporting features</li>
        <li>✅ Moderate content</li>
        <li>❌ System configuration changes</li>
      </ul>
    </div>';
  }

  /**
   * Configuration section.
   */
  protected function getConfigurationContent() {
    return '
    <div class="section-description">
      Configure system settings, email notifications, and integrate with external services.
    </div>
    
    <div class="checklist">
      <h4>⚙️ Configuration Areas:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Email Settings</strong><p>Configure notification emails and templates</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>Display Settings</strong><p>Set up views and page layouts</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Search Configuration</strong><p>Enable and configure search functionality</p></div></li>
        <li><div class="step-number">4</div><div class="step-content"><strong>Integration Setup</strong><p>Connect with external APIs and services</p></div></li>
      </ul>
    </div>';
  }

  protected function getConfigurationActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('System Settings', 'avt_opportunity.settings', [], ['attributes' => ['class' => ['btn-primary']]])->toString() . '
      ' . Link::createFromRoute('Email Settings', 'system.site_information_settings', [], ['attributes' => ['class' => ['btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getConfigurationDetailedContent() {
    return '
    <h3>System Configuration</h3>
    
    <div class="configuration-setup">
      <h4>1. Email Notification Setup</h4>
      <p>Configure automated emails for various events:</p>
      <ul>
        <li><strong>Application Confirmation:</strong> Sent to applicants when they submit applications</li>
        <li><strong>New Application Alert:</strong> Sent to employers when applications are received</li>
        <li><strong>Application Status Update:</strong> Sent when application status changes</li>
        <li><strong>New Opportunity Alert:</strong> Sent to job seekers about new postings</li>
      </ul>
      
      <h4>2. Display Configuration</h4>
      <p>Set up how content is displayed:</p>
      <ul>
        <li><strong>Opportunity Listing Page:</strong> Create views for job listings</li>
        <li><strong>Company Directory:</strong> Display company profiles</li>
        <li><strong>Search and Filter:</strong> Add search functionality</li>
        <li><strong>User Profiles:</strong> Configure candidate and employer profiles</li>
      </ul>
      
      <h4>3. Integration Options</h4>
      <p>Connect with external services:</p>
      <ul>
        <li><strong>Payment Gateway:</strong> For premium job postings</li>
        <li><strong>Social Media Login:</strong> LinkedIn, Google authentication</li>
        <li><strong>Job Board APIs:</strong> Sync with external job boards</li>
        <li><strong>Analytics:</strong> Google Analytics integration</li>
      </ul>
    </div>';
  }

  /**
   * Quick reference section.
   */
  protected function getQuickReference() {
    return '
    <div class="quick-reference">
      <h3>🔖 Quick Reference</h3>
      
      <div class="reference-sections">
        <div class="reference-section">
          <h4>📋 Content Management</h4>
          <ul>
            <li>' . Link::createFromRoute('Add Opportunity', 'node.add', ['node_type' => 'opportunity'])->toString() . '</li>
            <li>' . Link::createFromRoute('Add Company', 'node.add', ['node_type' => 'company'])->toString() . '</li>
            <li>' . Link::createFromRoute('Manage Content', 'system.admin_content')->toString() . '</li>
            <li>' . Link::createFromRoute('View Applications', 'entity.webform.collection')->toString() . '</li>
          </ul>
        </div>
        
        <div class="reference-section">
          <h4>👥 User Management</h4>
          <ul>
            <li>' . Link::createFromRoute('Add User', 'user.admin_create')->toString() . '</li>
            <li>' . Link::createFromRoute('Manage Users', 'entity.user.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('User Roles', 'entity.user_role.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('Permissions', 'user.admin_permissions')->toString() . '</li>
          </ul>
        </div>
        
        <div class="reference-section">
          <h4>⚙️ Configuration</h4>
          <ul>
            <li>' . Link::createFromRoute('Content Types', 'entity.node_type.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('Taxonomies', 'entity.taxonomy_vocabulary.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('Webforms', 'entity.webform.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('Site Settings', 'system.site_information_settings')->toString() . '</li>
          </ul>
        </div>
        
        <div class="reference-section">
          <h4>📊 Reports & Analytics</h4>
          <ul>
            <li>' . Link::createFromRoute('Site Reports', 'system.admin_reports')->toString() . '</li>
            <li>' . Link::createFromRoute('Recent Log', 'dblog.overview')->toString() . '</li>
            <li>' . Link::createFromRoute('Status Report', 'system.status')->toString() . '</li>
          </ul>
        </div>
      </div>
    </div>';
  }

}