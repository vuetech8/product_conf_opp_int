<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for Opportunity System User Guide.
 */
class OpportunityGuideController extends ControllerBase {

  /**
   * Display the user guide overview.
   */
  public function userGuide() {
    $build = [];

    // Enhanced inline styles within Drupal admin
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .govt-guide-container { max-width: 1200px; margin: 0 auto; padding: 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .govt-hero-card { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #06b6d4 100%); border-radius: 20px; padding: 40px; margin-bottom: 30px; color: white; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.15); }
        .govt-hero-icon { font-size: 4rem; margin-bottom: 20px; animation: pulse-govt 2s infinite; }
        @keyframes pulse-govt { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        .govt-hero-title { font-size: 2.8rem; font-weight: 700; margin: 0 0 15px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        .govt-hero-subtitle { font-size: 1.3rem; margin: 0 0 20px 0; opacity: 0.9; }
        .govt-badges { display: flex; justify-content: center; gap: 15px; margin-top: 25px; flex-wrap: wrap; }
        .govt-badge { display: flex; align-items: center; gap: 8px; padding: 8px 16px; background: rgba(255,255,255,0.2); border-radius: 25px; font-size: 0.9rem; font-weight: 500; }
        .govt-progress-card { background: white; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); padding: 35px; margin-bottom: 30px; }
        .govt-progress-header { text-align: center; margin-bottom: 30px; }
        .govt-progress-title { font-size: 2rem; color: #1e293b; margin: 0 0 10px 0; font-weight: 600; }
        .govt-progress-subtitle { color: #64748b; font-size: 1.1rem; margin: 0; }
        .govt-steps-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0; }
        .govt-step-card { background: white; border: 2px solid #e2e8f0; border-radius: 15px; padding: 25px; text-align: center; transition: all 0.3s ease; cursor: pointer; }
        .govt-step-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .govt-step-card.completed { border-color: #10b981; background: linear-gradient(135deg, #f0fdf4, #dcfce7); }
        .govt-step-card.active { border-color: #3b82f6; background: linear-gradient(135deg, #eff6ff, #dbeafe); animation: pulse-border-govt 2s ease-in-out infinite; }
        @keyframes pulse-border-govt { 0%, 100% { border-color: #3b82f6; } 50% { border-color: #1d4ed8; } }
        .govt-step-number { width: 50px; height: 50px; border-radius: 50%; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; margin: 0 auto 15px; }
        .govt-step-card.completed .govt-step-number { background: #10b981; color: white; }
        .govt-step-card.active .govt-step-number { background: #3b82f6; color: white; }
        .govt-step-title { font-weight: 600; color: #1e293b; margin-bottom: 8px; }
        .govt-step-desc { color: #64748b; font-size: 0.9rem; line-height: 1.4; }
        
        .govt-sections-grid { display: grid; gap: 25px; margin-top: 30px; }
        .govt-section-card { background: white; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #f1f5f9; margin-bottom: 20px; }
        
        .govt-section-card details { border: none; }
        .govt-section-card details > summary { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 25px; cursor: pointer; font-size: 1.2rem; font-weight: 600; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s ease; list-style: none; }
        .govt-section-card details > summary::-webkit-details-marker { display: none; }
        .govt-section-card details > summary::after { content: "▼"; font-size: 1rem; transition: transform 0.3s ease; }
        .govt-section-card details[open] > summary::after { transform: rotate(180deg); }
        .govt-section-card details > summary:hover { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); }
        
        .govt-section-content { padding: 30px; background: #fafbfc; }
        .govt-section-actions { padding: 20px 30px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 15px; flex-wrap: wrap; }
        
        .section-description { font-size: 1.1rem; color: #4b5563; margin-bottom: 25px; padding: 20px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius: 12px; border-left: 4px solid #3b82f6; }
        .checklist h4 { color: #1e293b; font-size: 1.3rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .section-steps { list-style: none; padding: 0; margin: 0; }
        .section-steps li { display: flex; align-items: flex-start; gap: 15px; padding: 20px; background: white; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 15px; transition: all 0.3s ease; }
        .section-steps li:hover { border-color: #3b82f6; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1); transform: translateY(-2px); }
        .step-number { background: #3b82f6; color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; flex-shrink: 0; }
        .step-content strong { display: block; color: #1e293b; font-size: 1.1rem; margin-bottom: 5px; font-weight: 600; }
        .step-content p { margin: 0; color: #64748b; line-height: 1.5; }
        
        .govt-btn { padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 500; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; margin-right: 10px; }
        .govt-btn-primary { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white !important; }
        .govt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(59,130,246,0.4); text-decoration: none; color: white !important; }
        .govt-btn-secondary { background: white; color: #374151 !important; border: 2px solid #e5e7eb; }
        .govt-btn-secondary:hover { background: #f9fafb; text-decoration: none; }
        
        @media (max-width: 768px) {
            .govt-guide-container { padding: 10px; }
            .govt-hero-card { padding: 25px; }
            .govt-hero-title { font-size: 2.2rem; }
            .govt-steps-grid { grid-template-columns: 1fr; }
        }
      ',
    ];

    $build['container_open'] = [
      '#markup' => '<div class="govt-guide-container">',
    ];

    // Hero Section
    $build['hero'] = [
      '#markup' => '
      <div class="govt-hero-card">
        <div class="govt-hero-icon">🏛️</div>
        <h1 class="govt-hero-title">Government Opportunity System</h1>
        <p class="govt-hero-subtitle">Complete Setup and Management Guide</p>
        <div class="govt-badges">
          <div class="govt-badge">🔖 v2.0</div>
          <div class="govt-badge">✅ Government Ready</div>
          <div class="govt-badge">🎯 IIST Compatible</div>
        </div>
      </div>',
    ];

    // Progress Section
    $build['progress'] = [
      '#markup' => '
      <div class="govt-progress-card">
        <div class="govt-progress-header">
          <h2 class="govt-progress-title">🎯 Setup Progress</h2>
          <p class="govt-progress-subtitle">Follow these steps to configure your government opportunity system</p>
        </div>
        <div class="govt-steps-grid">
          <div class="govt-step-card completed">
            <div class="govt-step-number">✓</div>
            <div class="govt-step-title">Content Types</div>
            <div class="govt-step-desc">Set up government job opportunity structure</div>
          </div>
          <div class="govt-step-card active">
            <div class="govt-step-number">2</div>
            <div class="govt-step-title">Taxonomy</div>
            <div class="govt-step-desc">Create government sectors & classifications</div>
          </div>
          <div class="govt-step-card">
            <div class="govt-step-number">3</div>
            <div class="govt-step-title">Webforms</div>
            <div class="govt-step-desc">Build application & registration forms</div>
          </div>
          <div class="govt-step-card">
            <div class="govt-step-number">4</div>
            <div class="govt-step-title">Permissions</div>
            <div class="govt-step-desc">Configure user roles & access control</div>
          </div>
          <div class="govt-step-card">
            <div class="govt-step-number">5</div>
            <div class="govt-step-title">Configuration</div>
            <div class="govt-step-desc">Finalize system settings & integrations</div>
          </div>
        </div>
      </div>',
    ];

    // Guide sections as Drupal details elements
    $sections = $this->getGuideSections();
    
    $build['sections_open'] = [
      '#markup' => '<div class="govt-sections-grid">',
    ];

    foreach ($sections as $id => $section) {
      $section_class = ['govt-section-card'];
      
      $build['section_' . $id] = [
        '#type' => 'details',
        '#title' => $section['title'],
        '#open' => ($id === 'content_types'),
        '#attributes' => ['class' => $section_class],
        'content' => [
          '#markup' => '<div class="govt-section-content">' . $section['content'] . '</div>',
        ],
        'actions' => [
          '#markup' => '<div class="govt-section-actions">' . $section['actions'] . '</div>',
        ],
      ];
    }

    $build['sections_close'] = [
      '#markup' => '</div>',
    ];

    $build['container_close'] = [
      '#markup' => '</div>',
    ];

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
    <div class="setup-progress-container">
      <div class="progress-header">
        <h2><span class="progress-icon">🎯</span> Setup Progress</h2>
        <div class="progress-subtitle">Follow these steps to configure your government opportunity system</div>
      </div>
      
      <div class="progress-steps-wrapper">
        <div class="progress-connector"></div>
        
        <div class="progress-step completed" data-step="1">
          <div class="step-circle">
            <span class="step-number">1</span>
            <div class="step-indicator completed-indicator">✓</div>
          </div>
          <div class="step-content">
            <div class="step-title">Content Types</div>
            <div class="step-description">Set up government job opportunity structure</div>
          </div>
        </div>
        
        <div class="progress-step active" data-step="2">
          <div class="step-circle">
            <span class="step-number">2</span>
            <div class="step-indicator active-indicator">⚡</div>
          </div>
          <div class="step-content">
            <div class="step-title">Taxonomy</div>
            <div class="step-description">Create government sectors & classifications</div>
          </div>
        </div>
        
        <div class="progress-step" data-step="3">
          <div class="step-circle">
            <span class="step-number">3</span>
          </div>
          <div class="step-content">
            <div class="step-title">Webforms</div>
            <div class="step-description">Build application & registration forms</div>
          </div>
        </div>
        
        <div class="progress-step" data-step="4">
          <div class="step-circle">
            <span class="step-number">4</span>
          </div>
          <div class="step-content">
            <div class="step-title">Permissions</div>
            <div class="step-description">Configure user roles & access control</div>
          </div>
        </div>
        
        <div class="progress-step" data-step="5">
          <div class="step-circle">
            <span class="step-number">5</span>
          </div>
          <div class="step-content">
            <div class="step-title">Configuration</div>
            <div class="step-description">Finalize system settings & integrations</div>
          </div>
        </div>
      </div>
      
      <div class="progress-stats">
        <div class="stat-item">
          <div class="stat-number">1</div>
          <div class="stat-label">Completed</div>
        </div>
        <div class="stat-item active">
          <div class="stat-number">1</div>
          <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-item">
          <div class="stat-number">3</div>
          <div class="stat-label">Remaining</div>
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