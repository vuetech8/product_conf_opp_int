<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Opportunity System user guide.
 */
class OpportunityGuideController extends ControllerBase {

  /**
   * Display the user guide.
   */
  public function userGuide() {
    $build = [];

<<<<<<< HEAD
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
        
        /* Reference Verification Specific Styles */
        .reference-verification-complete-guide { background: #fafbfc; border-radius: 15px; padding: 25px; margin-top: 20px; }
        .reference-verification-complete-guide .guide-header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #e2e8f0; }
        .reference-verification-complete-guide .guide-subtitle { color: #64748b; font-size: 1.1rem; margin: 10px 0 20px 0; }
        .reference-verification-complete-guide .guide-badges { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .reference-verification-complete-guide .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 500; }
        .reference-verification-complete-guide .badge-success { background: #dcfce7; color: #166534; }
        .reference-verification-complete-guide .badge-info { background: #dbeafe; color: #1e40af; }
        .reference-verification-complete-guide .badge-primary { background: #e0e7ff; color: #3730a3; }
        .reference-verification-complete-guide .badge-warning { background: #fef3c7; color: #92400e; }
        .reference-verification-complete-guide .guide-content-wrapper { background: white; border-radius: 12px; padding: 30px; margin: 20px 0; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .reference-verification-complete-guide .guide-footer { margin-top: 30px; padding-top: 20px; border-top: 2px solid #e2e8f0; }
        .reference-verification-complete-guide .quick-links-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-top: 15px; }
        .reference-verification-complete-guide .quick-link-card { display: block; background: white; border: 2px solid #e5e7eb; border-radius: 10px; padding: 20px; text-decoration: none; color: inherit; transition: all 0.3s ease; }
        .reference-verification-complete-guide .quick-link-card:hover { border-color: #3b82f6; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1); text-decoration: none; }
        .reference-verification-complete-guide .quick-link-card h5 { margin: 0 0 8px 0; color: #1e293b; font-size: 1.1rem; }
        .reference-verification-complete-guide .quick-link-card p { margin: 0; color: #64748b; font-size: 0.9rem; line-height: 1.4; }
        .reference-verification-complete-guide .reference-toc { background: #eff6ff; border: 1px solid #c7d2fe; border-radius: 10px; padding: 20px; margin: 20px 0; }
        .reference-verification-complete-guide .reference-toc h3 { margin-top: 0; color: #1e40af; }
        .reference-verification-complete-guide .reference-section { margin: 30px 0; }
        .reference-verification-complete-guide .reference-section h2 { color: #1e293b; border-bottom: 2px solid #3b82f6; padding-bottom: 8px; margin-bottom: 20px; }
        .reference-verification-complete-guide .reference-section h3 { color: #374151; margin-top: 25px; margin-bottom: 12px; }
        .reference-verification-complete-guide .reference-section h4 { color: #4b5563; margin-top: 20px; margin-bottom: 10px; }
        .reference-verification-complete-guide pre { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 16px; overflow-x: auto; font-size: 0.9rem; }
        .reference-verification-complete-guide code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.85em; color: #374151; }
        .reference-verification-complete-guide blockquote { background: #fefce8; border-left: 4px solid #facc15; padding: 15px 20px; margin: 15px 0; border-radius: 0 6px 6px 0; }
        .reference-verification-complete-guide ul, .reference-verification-complete-guide ol { padding-left: 20px; }
        .reference-verification-complete-guide li { margin-bottom: 6px; line-height: 1.5; }
        .reference-verification-complete-guide .alert { padding: 15px 20px; border-radius: 8px; margin: 15px 0; }
        .reference-verification-complete-guide .alert-info { background: #eff6ff; border: 1px solid #c7d2fe; color: #1e40af; }
        
        @media (max-width: 768px) {
            .govt-guide-container { padding: 10px; }
            .govt-hero-card { padding: 25px; }
            .govt-hero-title { font-size: 2.2rem; }
            .govt-steps-grid { grid-template-columns: 1fr; }
            .reference-verification-complete-guide .quick-links-grid { grid-template-columns: 1fr; }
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
            <div class="govt-step-title">Webforms</div>
            <div class="govt-step-desc">Build application & registration forms</div>
          </div>
          <div class="govt-step-card">
            <div class="govt-step-number">3</div>
            <div class="govt-step-title">Reference System</div>
            <div class="govt-step-desc">Configure automated reference verification</div>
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
=======
    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 Government Opportunity Management System - User Guide</h1>
        <p>Complete setup and usage instructions for managing government job opportunities.</p>
      </div>',
    ];

    $build['container'] = [
      '#markup' => '<div class="guide-container">',
>>>>>>> 864d52c4a8c2bd905a604eba25596019bb184331
    ];

    $build['toc'] = [
      '#markup' => $this->getTableOfContents(),
    ];

    $build['content'] = [
      '#markup' => $this->getGuideContent(),
    ];

    $build['container_close'] = [
      '#markup' => '</div>',
    ];

    $build['#attached']['library'][] = 'avt_opportunity/user-guide';

    return $build;
  }

  /**
   * Display a specific guide section.
   */
  public function guideSection($section) {
    return $this->userGuide();
  }

  /**
   * Generate table of contents.
   */
<<<<<<< HEAD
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
            <div class="step-title">Webforms</div>
            <div class="step-description">Build application & registration forms</div>
          </div>
        </div>
        
        <div class="progress-step" data-step="3">
          <div class="step-circle">
            <span class="step-number">3</span>
          </div>
          <div class="step-content">
            <div class="step-title">Permissions</div>
            <div class="step-description">Configure user roles & access control</div>
          </div>
        </div>
        
        <div class="progress-step" data-step="4">
          <div class="step-circle">
            <span class="step-number">4</span>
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
          <div class="stat-number">2</div>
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
      'webforms' => [
        'title' => '📝 Step 2: Create Application Forms',
        'description' => 'Set up job application and registration forms.',
        'content' => $this->getWebformsContent(),
        'actions' => $this->getWebformsActions(),
        'detailed_content' => $this->getWebformsDetailedContent(),
      ],
      'reference_verification' => [
        'title' => '🔄 Step 3: Reference Verification System',
        'description' => 'Complete setup guide for IIST automated reference verification.',
        'content' => $this->getReferenceVerificationContent(),
        'actions' => $this->getReferenceVerificationActions(),
        'detailed_content' => $this->getReferenceVerificationDetailedContent(),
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
   * Reference verification section.
   */
  protected function getReferenceVerificationContent() {
    return '
    <div class="section-description">
      Set up automated reference verification for IIST job applications with email-based verification system.
    </div>
    
    <div class="checklist">
      <h4>🔄 Reference System Components:</h4>
      <ul class="section-steps">
        <li><div class="step-number">1</div><div class="step-content"><strong>Installation & Setup</strong><p>Complete system installation and basic configuration</p></div></li>
        <li><div class="step-number">2</div><div class="step-content"><strong>User Roles & Permissions</strong><p>Configure HR staff, candidates, and reference provider access</p></div></li>
        <li><div class="step-number">3</div><div class="step-content"><strong>Webform Integration</strong><p>Add reference verification to job application forms</p></div></li>
        <li><div class="step-number">4</div><div class="step-content"><strong>Email Configuration</strong><p>Set up SMTP and customize email templates</p></div></li>
        <li><div class="step-number">5</div><div class="step-content"><strong>Admin Dashboard</strong><p>Configure management interface for HR staff</p></div></li>
      </ul>
    </div>';
  }

  protected function getReferenceVerificationActions() {
    return '<div class="section-actions">
      ' . Link::createFromRoute('Reference Dashboard', 'avt_custom_webform.dashboard', [], ['attributes' => ['class' => ['govt-btn', 'govt-btn-primary'], 'target' => '_blank']])->toString() . '
      ' . Link::createFromRoute('AVT Settings', 'avt_custom_webform.settings', [], ['attributes' => ['class' => ['govt-btn', 'govt-btn-secondary']]])->toString() . '
      ' . Link::createFromRoute('Manage Applications', 'avt_custom_webform.applications', [], ['attributes' => ['class' => ['govt-btn', 'govt-btn-secondary']]])->toString() . '
    </div>';
  }

  protected function getReferenceVerificationDetailedContent() {
    // Read the complete user manual from the file and display it directly
    $module_path = \Drupal::service('extension.list.module')->getPath('avt_custom_webform');
    $manual_path = DRUPAL_ROOT . '/' . $module_path . '/USER_MANUAL.md';
    
    if (file_exists($manual_path)) {
      $manual_content = file_get_contents($manual_path);
      
      // Convert Markdown to HTML for better display
      $html_content = $this->convertMarkdownToHtml($manual_content);
      
      return '
      <div class="reference-verification-complete-guide">
        <div class="guide-header">
          <h2>📋 IIST Reference Verification System - Complete User Guide</h2>
          <p class="guide-subtitle">Complete setup and usage instructions for managing IIST job application reference verification system.</p>
          <div class="guide-badges">
            <span class="badge badge-success">✅ IIST Ready</span>
            <span class="badge badge-info">📧 Automated</span>
            <span class="badge badge-primary">🔒 Secure</span>
            <span class="badge badge-warning">📊 Dashboard Included</span>
          </div>
        </div>
        
        <div class="guide-content-wrapper">
          ' . $html_content . '
        </div>
        
        <div class="guide-footer">
          <h4>🚀 Quick Access Links</h4>
          <div class="quick-links-grid">
            <a href="/admin/avt-reference/dashboard" class="quick-link-card" target="_blank">
              <h5>📊 Reference Dashboard</h5>
              <p>Main management interface for HR staff</p>
            </a>
            <a href="/admin/avt-reference/applications" class="quick-link-card" target="_blank">
              <h5>📝 Applications Management</h5>
              <p>View and manage job applications</p>
            </a>
            <a href="/admin/config/avt-custom-webform/settings" class="quick-link-card" target="_blank">
              <h5>⚙️ System Settings</h5>
              <p>Configure reference verification system</p>
            </a>
            <a href="/admin/avt-reference/queue" class="quick-link-card" target="_blank">
              <h5>📧 Email Queue</h5>
              <p>Monitor email processing status</p>
            </a>
          </div>
        </div>
      </div>';
    }
    
    return $this->getFallbackReferenceContent();
  }

  /**
   * Get fallback reference content if manual file is not available.
   */
  protected function getFallbackReferenceContent() {
    return '
    <div class="reference-verification-summary">
      <h3>📋 IIST Reference Verification System</h3>
      
      <div class="system-overview">
        <h4>🎯 System Overview</h4>
        <p>The IIST Reference Verification System automates the reference checking process for IIST job applications, handling three distinct workflows:</p>
        
        <div class="workflow-grid">
          <div class="workflow-card">
            <h5>🏢 IIST Faculty Positions</h5>
            <ul>
              <li>Academic and professional references required</li>
              <li>Extended verification periods</li>
              <li>Automated email-based verification</li>
            </ul>
          </div>
          
          <div class="workflow-card">
            <h5>💼 IIST Staff Positions</h5>
            <ul>
              <li>Professional references from employers</li>
              <li>Streamlined verification process</li>
              <li>Standard verification timelines</li>
            </ul>
          </div>
          
          <div class="workflow-card">
            <h5>🎓 IIST Research Positions</h5>
            <ul>
              <li>Academic supervisors and collaborators</li>
              <li>Research-focused verification</li>
              <li>Extended evaluation periods</li>
            </ul>
          </div>
        </div>
      </div>
      
      <div class="alert alert-info">
        <h4>📄 Complete User Manual</h4>
        <p>The detailed user manual is available in the module directory. For complete setup instructions, configuration details, and troubleshooting guides, please refer to the USER_MANUAL.md file.</p>
      </div>
    </div>';
  }

  /**
   * Convert basic Markdown to HTML for display.
   */
  protected function convertMarkdownToHtml($markdown) {
    // Enhanced markdown conversion for better display
    $html = $markdown;
    
    // Convert headers with proper hierarchy
    $html = preg_replace('/^#### (.+)$/m', '<h4>$1</h4>', $html);
    $html = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $html);
    $html = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $html);
    $html = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $html);
    
    // Convert code blocks with language detection
    $html = preg_replace('/```(\w+)?\n?(.*?)\n?```/s', '<div class="code-block"><pre><code class="language-$1">$2</code></pre></div>', $html);
    $html = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $html);
    
    // Convert blockquotes
    $html = preg_replace('/^> (.+)$/m', '<blockquote>$1</blockquote>', $html);
    
    // Convert tables (basic support)
    $html = preg_replace('/\|(.+)\|/m', '<tr><td>' . str_replace('|', '</td><td>', '$1') . '</td></tr>', $html);
    
    // Convert links
    $html = preg_replace('/\[([^\]]+)\]\(([^\)]+)\)/', '<a href="$2" target="_blank">$1</a>', $html);
    
    // Convert lists with better nesting
    $html = preg_replace('/^\s*[-\*\+] (.+)$/m', '<li>$1</li>', $html);
    $html = preg_replace('/^\s*(\d+)\. (.+)$/m', '<li>$2</li>', $html);
    
    // Wrap consecutive list items in ul/ol tags
    $html = preg_replace('/(<li>.*?<\/li>)(\s*\n\s*<li>.*?<\/li>)*/s', '<ul>$0</ul>', $html);
    
    // Convert bold and italic with better patterns
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace('/\*([^\*\n]+?)\*/', '<em>$1</em>', $html);
    
    // Convert horizontal rules
    $html = preg_replace('/^---$/m', '<hr>', $html);
    
    // Add section dividers for major sections
    $html = preg_replace('/<h2>([^<]+)<\/h2>/', '<div class="reference-section"><h2>$1</h2>', $html);
    $html = preg_replace('/<div class="reference-section">([^<]*<\/h2>.*?)(?=<div class="reference-section">|$)/s', '$1</div>', $html);
    
    // Convert line breaks to paragraphs
    $html = preg_replace('/\n\n+/', '</p><p>', $html);
    $html = '<p>' . $html . '</p>';
    
    // Clean up empty paragraphs and fix malformed HTML
    $html = preg_replace('/<p><\/p>/', '', $html);
    $html = preg_replace('/<p>(<h[1-6]>.*?<\/h[1-6]>)<\/p>/', '$1', $html);
    $html = preg_replace('/<p>(<div.*?>)<\/p>/', '$1', $html);
    $html = preg_replace('/<p>(<\/div>)<\/p>/', '$1', $html);
    $html = preg_replace('/<p>(<ul>.*?<\/ul>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<ol>.*?<\/ol>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<blockquote>.*?<\/blockquote>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<pre>.*?<\/pre>)<\/p>/s', '$1', $html);
    $html = preg_replace('/<p>(<hr>)<\/p>/', '$1', $html);
    
    // Add table of contents
    preg_match_all('/<h([2-3])>([^<]+)<\/h[2-3]>/', $html, $matches, PREG_SET_ORDER);
    $toc = '<div class="reference-toc"><h3>📚 Table of Contents</h3><ul>';
    foreach ($matches as $match) {
      $level = $match[1];
      $title = strip_tags($match[2]);
      $anchor = strtolower(preg_replace('/[^a-z0-9]+/', '-', $title));
      $html = str_replace($match[0], '<h' . $level . ' id="' . $anchor . '">' . $match[2] . '</h' . $level . '>', $html);
      $indent = $level == 3 ? 'style="margin-left: 20px;"' : '';
      $toc .= '<li ' . $indent . '><a href="#' . $anchor . '">' . $title . '</a></li>';
    }
    $toc .= '</ul></div>';
    
    // Insert TOC after the first h1
    $html = preg_replace('/(<h1>.*?<\/h1>)/', '$1' . $toc, $html, 1);
    
    return $html;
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
=======
  protected function getTableOfContents() {
    return '<div class="guide-toc">
      <h2>📑 Table of Contents</h2>
      <ul class="toc-list">
        <li><a href="#overview">1. System Overview</a></li>
        <li><a href="#content-types">2. Content Types Setup</a></li>
        <li><a href="#taxonomy">3. Taxonomy Configuration</a></li>
        <li><a href="#webforms">4. Webform Setup</a></li>
        <li><a href="#permissions">5. User Roles & Permissions</a></li>
        <li><a href="#configuration">6. System Configuration</a></li>
        <li><a href="#avt-communication">7. AVT Communication Setup</a></li>
        <li><a href="#avt-webform">8. Custom Webform System</a></li>
        <li><a href="#workflows">9. Application Workflows</a></li>
        <li><a href="#reports">10. Reports & Analytics</a></li>
>>>>>>> 864d52c4a8c2bd905a604eba25596019bb184331
      </ul>
    </div>';
  }

  /**
   * Generate the main guide content.
   */
  protected function getGuideContent() {
    return '<div class="guide-content">
      
      <section id="overview" class="guide-section">
        <h2>🎯 1. System Overview</h2>
        <p>The Government Opportunity Management System is designed for managing government job postings, internships, and career opportunities across various departments and ministries.</p>
        
        <div class="program-types">
          <div class="program-card">
            <h3>🏛️ Government Jobs</h3>
            <ul>
              <li>Permanent and temporary positions</li>
              <li>Multiple departments and sectors</li>
              <li>Structured application process</li>
              <li>Fixed application deadlines</li>
            </ul>
          </div>
          
          <div class="program-card">
            <h3>🎓 Internships & Fellowships</h3>
            <ul>
              <li>Student internship programs</li>
              <li>Research fellowships</li>
              <li>Project-based assignments</li>
              <li>Variable duration programs</li>
            </ul>
          </div>
          
          <div class="program-card">
            <h3>⚡ Contract Positions</h3>
            <ul>
              <li>Fixed-term contracts</li>
              <li>Project-specific hiring</li>
              <li>Specialized roles</li>
              <li>Flexible engagement terms</li>
            </ul>
          </div>
        </div>

        <h3>Key Features</h3>
        <ul>
          <li>✅ Department-wise organization</li>
          <li>✅ Category and sector classification</li>
          <li>✅ Application tracking and management</li>
          <li>✅ SMS and Email notifications</li>
          <li>✅ Document management</li>
          <li>✅ Reporting and analytics</li>
        </ul>
      </section>

      <section id="content-types" class="guide-section">
        <h2>🏗️ 2. Content Types Setup</h2>
        
        <h3>2.1 Opportunity Content Type</h3>
        <p><strong>Path:</strong> Structure → Content types → Add content type</p>
        
        <div class="config-block">
          <h4>Basic Configuration</h4>
          <ul>
            <li><strong>Name:</strong> Opportunity</li>
            <li><strong>Machine name:</strong> opportunity</li>
            <li><strong>Description:</strong> Government job opportunities, internships, and career postings</li>
          </ul>
        </div>

        <div class="fields-section">
          <h4>Required Fields</h4>
          
          <div class="field-item">
            <strong>Position Title</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 255 characters</li>
                <li>Required: Yes</li>
                <li>Example: "Senior Scientific Officer - Space Technology"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Department/Ministry</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 255 characters</li>
                <li>Required: Yes</li>
                <li>Example: "Department of Space", "Ministry of Defence"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Job Description</strong>
            <span class="field-type">Text (formatted, long)</span>
            <div class="field-config">
              <ul>
                <li>Format: Full HTML</li>
                <li>Required: Yes</li>
                <li>Widget: CKEditor text area</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Eligibility Criteria</strong>
            <span class="field-type">Text (formatted, long)</span>
            <div class="field-config">
              <ul>
                <li>Format: Full HTML</li>
                <li>Required: Yes</li>
                <li>Include: Educational qualifications, experience, age limits</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Position Type</strong>
            <span class="field-type">List (text)</span>
            <div class="field-config">
              <ul>
                <li>Values: permanent|Permanent, temporary|Temporary, contract|Contract, internship|Internship, fellowship|Fellowship</li>
                <li>Widget: Select list</li>
                <li>Required: Yes</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Location</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 255 characters</li>
                <li>Required: Yes</li>
                <li>Example: "Thiruvananthapuram, Kerala"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Pay Scale/Grade</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 100 characters</li>
                <li>Example: "Level 10 (Rs. 56,100 - 1,77,500)"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Application Deadline</strong>
            <span class="field-type">Date</span>
            <div class="field-config">
              <ul>
                <li>Widget: HTML5 Date picker</li>
                <li>Required: Yes</li>
                <li>Validation: Future dates only</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Job Category</strong>
            <span class="field-type">Entity Reference (Taxonomy)</span>
            <div class="field-config">
              <ul>
                <li>Target: Government Sectors vocabulary</li>
                <li>Widget: Select list</li>
                <li>Required: Yes</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Number of Positions</strong>
            <span class="field-type">Number (integer)</span>
            <div class="field-config">
              <ul>
                <li>Min: 1, Max: 999</li>
                <li>Suffix: "positions"</li>
                <li>Default: 1</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Contact Email</strong>
            <span class="field-type">Email</span>
            <div class="field-config">
              <ul>
                <li>Required: Yes</li>
                <li>For application queries and communications</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <section id="taxonomy" class="guide-section">
        <h2>🗂️ 3. Taxonomy Configuration</h2>
        
        <h3>3.1 Government Sectors Vocabulary</h3>
        <p><strong>Path:</strong> Structure → Taxonomy → Add vocabulary</p>
        
        <div class="config-block">
          <h4>Configuration</h4>
          <ul>
            <li><strong>Name:</strong> Government Sectors</li>
            <li><strong>Machine name:</strong> government_sectors</li>
            <li><strong>Description:</strong> Different government sectors and departments</li>
          </ul>
        </div>

        <div class="terms-list">
          <h4>Sample Terms</h4>
          <ul>
<<<<<<< HEAD
            <li>' . Link::createFromRoute('Content Types', 'entity.node_type.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('Webforms', 'entity.webform.collection')->toString() . '</li>
            <li>' . Link::createFromRoute('Site Settings', 'system.site_information_settings')->toString() . '</li>
=======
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
>>>>>>> 864d52c4a8c2bd905a604eba25596019bb184331
          </ul>
        </div>

        <h3>3.2 Service Categories Vocabulary</h3>
        <div class="terms-list">
          <h4>Sample Terms</h4>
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

        <h3>3.3 Qualifications Vocabulary</h3>
        <div class="terms-list">
          <h4>Sample Terms</h4>
          <ul>
            <li>10+2 / Senior Secondary</li>
            <li>Diploma</li>
            <li>Graduate (B.A/B.Sc/B.Com)</li>
            <li>Post Graduate (M.A/M.Sc/M.Com)</li>
            <li>B.Tech/B.E</li>
            <li>M.Tech/M.E</li>
            <li>Ph.D</li>
            <li>Professional Qualifications (CA/CS/CMA)</li>
          </ul>
        </div>
      </section>

      <section id="webforms" class="guide-section">
        <h2>📝 4. Webform Setup</h2>
        
        <h3>4.1 Job Application Form</h3>
        <p><strong>Path:</strong> Structure → Webforms → Add webform</p>
        
        <div class="config-block">
          <h4>Basic Settings</h4>
          <ul>
            <li><strong>Title:</strong> Job Application Form</li>
            <li><strong>Machine name:</strong> job_application</li>
            <li><strong>Description:</strong> Standard application form for government opportunities</li>
          </ul>
        </div>

        <div class="form-structure">
          <h4>Form Structure</h4>
          
          <h5>Personal Information Section</h5>
          <ul>
            <li>Full Name (required)</li>
            <li>Email Address (required)</li>
            <li>Phone Number (required)</li>
            <li>Current Address (text area)</li>
            <li>Date of Birth (date)</li>
            <li>Gender (select list)</li>
          </ul>

          <h5>Professional Information Section</h5>
          <ul>
            <li>Current Position/Designation</li>
            <li>Years of Experience (number)</li>
            <li>Education Level (select list)</li>
            <li>Skills (checkboxes)</li>
            <li>Resume Upload (file, required, PDF only, 5MB max)</li>
            <li>Cover Letter (text area)</li>
            <li>Portfolio/LinkedIn URL</li>
          </ul>

          <h5>Application Specific Section</h5>
          <ul>
            <li>Position Applied For (entity reference to Opportunity)</li>
            <li>Expected Salary (text)</li>
            <li>Available Start Date (date)</li>
            <li>Willing to Relocate (yes/no)</li>
            <li>Additional Comments (text area)</li>
          </ul>
        </div>

        <h3>4.2 Candidate Registration Form</h3>
        <p>For job seekers to create their profile and receive notifications.</p>
      </section>

      <section id="permissions" class="guide-section">
        <h2>🔐 5. User Roles & Permissions</h2>
        
        <p><strong>Path:</strong> People → Roles → Add role</p>

        <div class="roles-table">
          <h3>5.1 Job Seeker Role</h3>
          <h4>Permissions:</h4>
          <ul>
            <li>✅ View published opportunity content</li>
            <li>✅ Submit job application webforms</li>
            <li>✅ Create and edit own user profile</li>
            <li>✅ View company/department profiles</li>
            <li>❌ Create or edit opportunities</li>
            <li>❌ Access admin sections</li>
          </ul>
        </div>

        <div class="roles-table">
          <h3>5.2 Employer Role</h3>
          <h4>Permissions:</h4>
          <ul>
            <li>✅ Create opportunity content</li>
            <li>✅ Edit own opportunity content</li>
            <li>✅ View job applications for own postings</li>
            <li>✅ Create and edit department profiles</li>
            <li>❌ View other employers\' applications</li>
            <li>❌ Access system configuration</li>
          </ul>
        </div>

        <div class="roles-table">
          <h3>5.3 HR Manager Role</h3>
          <h4>Permissions:</h4>
          <ul>
            <li>✅ Create, edit, delete all opportunities</li>
            <li>✅ View all job applications</li>
            <li>✅ Manage user accounts</li>
            <li>✅ Access reporting features</li>
            <li>✅ Moderate content</li>
            <li>❌ System configuration changes</li>
          </ul>
        </div>

        <div class="roles-table">
          <h3>5.4 Administrator Role</h3>
          <h4>Full system access including:</h4>
          <ul>
            <li>✅ All content operations</li>
            <li>✅ User management</li>
            <li>✅ System configuration</li>
            <li>✅ Module installation</li>
            <li>✅ Security settings</li>
            <li>✅ Database access</li>
          </ul>
        </div>
      </section>

      <section id="configuration" class="guide-section">
        <h2>⚙️ 6. System Configuration</h2>
        
        <h3>6.1 Email Notification Setup</h3>
        <p><strong>Path:</strong> Configuration → System → Site information</p>
        
        <div class="config-block">
          <h4>Notification Scenarios:</h4>
          <ul>
            <li><strong>Application Confirmation:</strong> Sent to applicants when they submit applications</li>
            <li><strong>New Application Alert:</strong> Sent to employers when applications are received</li>
            <li><strong>Application Status Update:</strong> Sent when application status changes</li>
            <li><strong>New Opportunity Alert:</strong> Sent to job seekers about new postings</li>
            <li><strong>Interview Scheduled:</strong> Send interview details to candidates</li>
            <li><strong>Selection/Rejection:</strong> Final decision notification</li>
          </ul>
        </div>

        <h3>6.2 Display Configuration</h3>
        <p><strong>Path:</strong> Structure → Views</p>
        
        <div class="config-block">
          <h4>Required Views:</h4>
          <ul>
            <li><strong>Opportunity Listing:</strong> Public page showing all active opportunities</li>
            <li><strong>Company Directory:</strong> List of government departments/ministries</li>
            <li><strong>My Applications:</strong> Candidate\'s application history</li>
            <li><strong>Application Management:</strong> HR view of all applications</li>
          </ul>
        </div>

        <h3>6.3 File Upload Settings</h3>
        <p><strong>Path:</strong> Configuration → Media → File system</p>
        
        <div class="config-block">
          <h4>Recommended Settings:</h4>
          <ul>
            <li><strong>Public file path:</strong> sites/default/files</li>
            <li><strong>Private file path:</strong> sites/default/private</li>
            <li><strong>Max upload size:</strong> 25MB</li>
            <li><strong>Allowed extensions:</strong> pdf, doc, docx (resumes/documents)</li>
          </ul>
        </div>
      </section>

      <section id="avt-communication" class="guide-section">
        <h2>📡 7. AVT Communication Setup</h2>
        
        <p>The AVT Communication module provides SMS and Email notification services.</p>
        <p><strong>Access:</strong> AVT Settings → Communication System</p>

        <h3>7.1 SMS API Configuration</h3>
        <p><strong>Path:</strong> AVT Settings → Communication System → SMS Configuration</p>
        
        <div class="config-block">
          <h4>BSNL SMS Gateway Settings:</h4>
          <ul>
            <li><strong>SMS Gateway URL:</strong> BSNL provided endpoint</li>
            <li><strong>Username:</strong> Your BSNL account username</li>
            <li><strong>Password:</strong> Your BSNL account password</li>
            <li><strong>Sender ID:</strong> 6-character approved sender ID</li>
            <li><strong>Priority:</strong> High/Normal/Low</li>
          </ul>
        </div>

        <h3>7.2 Email API Configuration</h3>
        <p><strong>Path:</strong> AVT Settings → Communication System → Email Configuration</p>
        
        <div class="config-block">
          <h4>Email Service Settings:</h4>
          <ul>
            <li><strong>SMTP Server:</strong> Your email server address</li>
            <li><strong>SMTP Port:</strong> 587 (TLS) or 465 (SSL)</li>
            <li><strong>From Email:</strong> noreply@yourdomain.gov.in</li>
            <li><strong>From Name:</strong> Government Opportunity Portal</li>
            <li><strong>Authentication:</strong> Username and password</li>
          </ul>
        </div>

        <h3>7.3 Testing Communications</h3>
        <p><strong>Path:</strong> AVT Settings → Communication System → API Testing</p>
        
        <div class="test-section">
          <h4>Before going live:</h4>
          <ul>
            <li>✅ Test SMS delivery to multiple numbers</li>
            <li>✅ Test email delivery and formatting</li>
            <li>✅ Verify sender ID/email appears correctly</li>
            <li>✅ Check delivery time and reliability</li>
            <li>✅ Test notification templates</li>
          </ul>
        </div>
      </section>

      <section id="avt-webform" class="guide-section">
        <h2>📝 8. Custom Webform System</h2>
        
        <p>The AVT Custom Webform module adds advanced features to standard webforms.</p>
        <p><strong>Access:</strong> AVT Settings → Custom Webform System</p>

        <h3>8.1 Reference Verification System</h3>
        <p>Enable reference checking for job applications:</p>
        
        <div class="config-block">
          <h4>Features:</h4>
          <ul>
            <li>Collect reference details from candidates</li>
            <li>Send verification requests to references via email</li>
            <li>Track reference responses and submissions</li>
            <li>Generate reference reports for HR review</li>
            <li>Automated follow-up reminders</li>
          </ul>
        </div>

        <h3>8.2 Document Management</h3>
        <p>Configure document upload and verification workflow:</p>
        
        <div class="config-block">
          <h4>Document Types:</h4>
          <ul>
            <li><strong>Resume/CV:</strong> Required, PDF format, 5MB max</li>
            <li><strong>Educational Certificates:</strong> Scanned copies, PDF/Image</li>
            <li><strong>Identity Proofs:</strong> Aadhar, PAN, etc.</li>
            <li><strong>Experience Letters:</strong> Previous employment proof</li>
            <li><strong>Caste/Category Certificates:</strong> For reservation benefits</li>
          </ul>
        </div>

        <h3>8.3 Communication Integration</h3>
        <p>Link webforms with the AVT Communication system:</p>
        
        <div class="config-block">
          <h4>Automated Notifications:</h4>
          <ul>
            <li>✅ Email confirmation on form submission</li>
            <li>✅ SMS notification for important updates</li>
            <li>✅ Reference verification emails</li>
            <li>✅ Status update notifications</li>
            <li>✅ Interview call letters via email</li>
          </ul>
        </div>
      </section>

      <section id="workflows" class="guide-section">
        <h2>�� 9. Application Workflows</h2>
        
        <h3>9.1 Standard Application Flow</h3>
        <div class="workflow-diagram">
          <div class="workflow-step">
            <strong>1. Application Submission</strong>
            <p>Candidate submits application via webform</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>2. Initial Screening</strong>
            <p>HR reviews applications for eligibility</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>3. Shortlisting</strong>
            <p>Qualified candidates are shortlisted</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>4. Interview Process</strong>
            <p>Shortlisted candidates are interviewed</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>5. Final Selection</strong>
            <p>Selected candidates receive offer letters</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>6. Onboarding</strong>
            <p>Joining formalities and documentation</p>
          </div>
        </div>

        <h3>9.2 Application Status Codes</h3>
        <div class="status-list">
          <ul>
            <li><span class="status-badge new">Submitted</span> - Application received</li>
            <li><span class="status-badge review">Under Review</span> - Being evaluated by HR</li>
            <li><span class="status-badge shortlist">Shortlisted</span> - Eligible for interview</li>
            <li><span class="status-badge interview">Interview Scheduled</span> - Interview date assigned</li>
            <li><span class="status-badge selected">Selected</span> - Offer letter issued</li>
            <li><span class="status-badge rejected">Rejected</span> - Not selected</li>
            <li><span class="status-badge withdrawn">Withdrawn</span> - Candidate withdrew</li>
          </ul>
        </div>
      </section>

      <section id="reports" class="guide-section">
        <h2>📊 10. Reports & Analytics</h2>
        
        <h3>10.1 Application Reports</h3>
        <p><strong>Path:</strong> Reports → Webform Results</p>
        
        <div class="report-types">
          <h4>Available Reports:</h4>
          <ul>
            <li><strong>Applications by Position:</strong> Count of applications per opportunity</li>
            <li><strong>Applications by Status:</strong> Distribution across workflow stages</li>
            <li><strong>Applications by Department:</strong> Department-wise statistics</li>
            <li><strong>Applications by Date Range:</strong> Time-based analysis</li>
            <li><strong>Candidate Demographics:</strong> Educational background, experience level</li>
          </ul>
        </div>

        <h3>10.2 Opportunity Reports</h3>
        <p><strong>Path:</strong> Content → Opportunity → Analytics</p>
        
        <div class="report-types">
          <h4>Metrics:</h4>
          <ul>
            <li>Total active opportunities</li>
            <li>Opportunities by department/ministry</li>
            <li>Application conversion rates</li>
            <li>Average time to fill positions</li>
            <li>Popular job categories</li>
          </ul>
        </div>

        <h3>10.3 Export Options</h3>
        <div class="export-options">
          <ul>
            <li>📄 Excel/CSV export for data analysis</li>
            <li>📑 PDF reports for presentations</li>
            <li>📧 Scheduled email reports</li>
            <li>📊 Dashboard widgets for quick views</li>
          </ul>
        </div>
      </section>

    </div>';
  }

}
