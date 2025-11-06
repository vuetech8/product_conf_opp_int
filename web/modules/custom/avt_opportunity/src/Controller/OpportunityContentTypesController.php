<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Opportunity Content Types management.
 */
class OpportunityContentTypesController extends ControllerBase {

  /**
   * Display content types setup page.
   */
  public function contentTypes() {
    $build = [];

    // Enhanced inline styles within Drupal admin
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .govt-content-container { max-width: 1200px; margin: 0 auto; padding: 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .govt-hero-card { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #06b6d4 100%); border-radius: 20px; padding: 40px; margin-bottom: 30px; color: white; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.15); }
        .govt-hero-icon { font-size: 4rem; margin-bottom: 20px; animation: pulse-govt 2s infinite; }
        @keyframes pulse-govt { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        .govt-hero-title { font-size: 2.5rem; font-weight: 700; margin: 0 0 15px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        .govt-hero-subtitle { font-size: 1.2rem; margin: 0 0 20px 0; opacity: 0.9; line-height: 1.5; }
        
        .govt-status-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin: 30px 0; }
        .govt-status-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 8px 25px rgba(0,0,0,0.08); border: 1px solid #f1f5f9; transition: all 0.3s ease; }
        .govt-status-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.12); }
        
        .status-success { background: linear-gradient(135deg, #f0fdf4, #dcfce7); border-left: 5px solid #10b981; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
        .status-success strong { color: #065f46; font-size: 1.1rem; display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
        .status-success br + strong { margin-top: 8px; }
        
        .status-warning { background: linear-gradient(135deg, #fefce8, #fef3c7); border-left: 5px solid #f59e0b; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
        .status-warning strong { color: #92400e; font-size: 1.1rem; display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
        
        .govt-content-card { background: white; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #f1f5f9; margin-bottom: 25px; }
        .govt-content-card details { border: none; }
        .govt-content-card details > summary { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 25px; cursor: pointer; font-size: 1.3rem; font-weight: 600; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s ease; list-style: none; }
        .govt-content-card details > summary::-webkit-details-marker { display: none; }
        .govt-content-card details > summary::after { content: "▼"; font-size: 1rem; transition: transform 0.3s ease; }
        .govt-content-card details[open] > summary::after { transform: rotate(180deg); }
        .govt-content-card details > summary:hover { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); }
        
        .govt-content-body { padding: 30px; background: #fafbfc; }
        
        .field-list { margin-top: 20px; }
        .field-list h5 { color: #1e293b; font-size: 1.2rem; margin: 25px 0 15px 0; padding: 12px 20px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius: 8px; border-left: 4px solid #3b82f6; }
        .field-list ul { list-style: none; padding: 0; margin: 0 0 20px 0; }
        .field-list li { display: flex; align-items: flex-start; gap: 15px; padding: 15px 20px; background: white; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 10px; transition: all 0.3s ease; }
        .field-list li:hover { border-color: #3b82f6; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.1); transform: translateY(-2px); }
        .field-list strong { color: #1e293b; font-weight: 600; min-width: 180px; }
        
        .action-buttons { display: flex; gap: 15px; flex-wrap: wrap; padding: 20px 30px; background: #f8fafc; border-top: 1px solid #e2e8f0; }
        .govt-btn { padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 500; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; }
        .govt-btn-primary { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white !important; }
        .govt-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(59,130,246,0.4); text-decoration: none; color: white !important; }
        .govt-btn-secondary { background: white; color: #374151 !important; border: 2px solid #e5e7eb; }
        .govt-btn-secondary:hover { background: #f9fafb; text-decoration: none; }
        
        .setup-steps { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 25px; border-radius: 12px; margin: 20px 0; }
        .setup-steps h4 { color: #1e293b; margin-bottom: 15px; font-size: 1.1rem; }
        .setup-steps ul { margin: 0; }
        .setup-steps li { margin-bottom: 8px; }
        
        @media (max-width: 768px) {
          .govt-content-container { padding: 10px; }
          .govt-hero-card { padding: 25px; }
          .govt-hero-title { font-size: 2rem; }
          .govt-status-grid { grid-template-columns: 1fr; }
        }
      ',
    ];

    $build['container_open'] = [
      '#markup' => '<div class="govt-content-container">',
    ];

    // Hero Section
    $build['hero'] = [
      '#markup' => '
      <div class="govt-hero-card">
        <div class="govt-hero-icon">🏗️</div>
        <h1 class="govt-hero-title">Government Content Types Generator</h1>
        <p class="govt-hero-subtitle">Set up the fundamental content structure for your government opportunity management system.<br>Create content types for government job opportunities and streamlined application management.</p>
      </div>',
    ];

    // Status Overview
    $build['status_overview'] = [
      '#markup' => '<div class="govt-status-grid">
        <div class="govt-status-card">
          <h3 style="color: #1e293b; margin: 0 0 15px 0; font-size: 1.3rem;">📊 Content Type Status</h3>
          ' . $this->getContentTypeStatus('opportunity') . '
        </div>
        <div class="govt-status-card">
          <h3 style="color: #1e293b; margin: 0 0 15px 0; font-size: 1.3rem;">🎯 Quick Actions</h3>
          <div style="display: flex; flex-direction: column; gap: 12px;">
            <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="govt-btn govt-btn-primary">➕ Create Content Type</a>
            <a href="' . Url::fromRoute('entity.node_type.collection')->toString() . '" class="govt-btn govt-btn-secondary">📋 Manage Content Types</a>
            <a href="' . Url::fromRoute('system.admin_content')->toString() . '" class="govt-btn govt-btn-secondary">📄 View All Content</a>
          </div>
        </div>
      </div>',
    ];

    // Main Content Type Setup
    $build['opportunity_type'] = [
      '#type' => 'details',
      '#title' => '🎯 Government Opportunity Content Type Setup',
      '#open' => TRUE,
      '#attributes' => ['class' => ['govt-content-card']],
      'content' => [
        '#markup' => '<div class="govt-content-body">' . $this->getOpportunityTypeInstructions() . '</div>',
      ],
    ];

    $build['container_close'] = [
      '#markup' => '</div>',
    ];

    $build['#attached']['library'][] = 'avt_opportunity/content-types';

    return $build;
  }

  /**
   * Get content type status.
   */
  protected function getContentTypeStatus($type) {
    $exists = $this->contentTypeExists($type);
    
    if ($exists) {
      $node_type = $this->entityTypeManager()->getStorage('node_type')->load($type);
      $node_count = $this->getNodeCount($type);
      
      return '<div class="status-success">
        <strong>✅ Content Type Created Successfully</strong>
        <div style="margin-top: 10px; color: #065f46;">
          <div style="margin-bottom: 8px;"><strong>📝 Name:</strong> ' . ($node_type->label() ?: 'Opportunity') . '</div>
          <div style="margin-bottom: 8px;"><strong>📊 Content Count:</strong> ' . $node_count . ' opportunities</div>
          <div style="margin-top: 15px;">
            <a href="' . Url::fromRoute('entity.node_type.edit_form', ['node_type' => $type])->toString() . '" style="color: #059669; font-weight: 500; text-decoration: none; margin-right: 15px;">⚙️ Edit Content Type</a>
            <a href="' . Url::fromRoute('system.admin_content', [], ['query' => ['type' => $type]])->toString() . '" style="color: #059669; font-weight: 500; text-decoration: none;">📄 View All Content</a>
          </div>
        </div>
      </div>';
    } else {
      return '<div class="status-warning">
        <strong>⚠️ Content Type Not Created Yet</strong>
        <div style="margin-top: 10px; color: #92400e;">
          The Opportunity content type has not been created. Follow the detailed instructions below to set it up for your government opportunity system.
        </div>
      </div>';
    }
  }

  /**
   * Opportunity content type instructions.
   */
  protected function getOpportunityTypeInstructions() {
    return '
    <div style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); padding: 25px; border-radius: 12px; border-left: 4px solid #3b82f6; margin-bottom: 30px;">
      <h3 style="color: #1e293b; margin: 0 0 10px 0; font-size: 1.4rem;">🏛️ Government Opportunity Content Type Setup Guide</h3>
      <p style="color: #4b5563; margin: 0; font-size: 1rem;">Follow these comprehensive steps to create a robust content type for managing government job opportunities, internships, and career postings.</p>
    </div>
    
    <div class="setup-steps">
      <h4>🚀 Step 1: Basic Content Type Creation</h4>
      <ul>
        <li>Navigate to <strong>Structure → Content types → Add content type</strong></li>
        <li><strong>Name:</strong> Opportunity</li>
        <li><strong>Machine name:</strong> opportunity (auto-generated)</li>
        <li><strong>Description:</strong> Government job opportunities, internships, and career postings for public sector recruitment</li>
        <li>Click <strong>Save and manage fields</strong> to proceed</li>
      </ul>
    </div>
    
    <div style="margin: 30px 0;">
      <h4 style="color: #1e293b; font-size: 1.3rem; margin-bottom: 20px;">⚙️ Step 2: Add Required Fields</h4>
      <p style="color: #4b5563; margin-bottom: 25px;">Click <strong>"Manage fields"</strong> and systematically add these government-specific fields:</p>
    </div>
    
    <div class="field-list">
      <h5>🎯 Basic Information Fields</h5>
      <ul>
        <li><strong>Position Title</strong> <span style="color: #64748b;">(Text - single line, required)</span> - Official government position title</li>
        <li><strong>Department/Ministry</strong> <span style="color: #64748b;">(Text - single line, required)</span> - Government department, ministry, or agency</li>
        <li><strong>Position Description</strong> <span style="color: #64748b;">(Text - formatted, long, required)</span> - Comprehensive position description and overview</li>
        <li><strong>Eligibility Criteria</strong> <span style="color: #64748b;">(Text - formatted, long, required)</span> - Required qualifications and eligibility requirements</li>
        <li><strong>Key Responsibilities</strong> <span style="color: #64748b;">(Text - formatted, long)</span> - Primary duties and responsibilities</li>
      </ul>
      
      <h5>📋 Position & Employment Details</h5>
      <ul>
        <li><strong>Position Type</strong> <span style="color: #64748b;">(List - select)</span> - Permanent | Temporary | Contract | Internship | Fellowship</li>
        <li><strong>Experience Required</strong> <span style="color: #64748b;">(Text - single line)</span> - Minimum years of relevant experience</li>
        <li><strong>Location/Duty Station</strong> <span style="color: #64748b;">(Text - single line, required)</span> - Work location or duty station</li>
        <li><strong>Pay Scale/Grade</strong> <span style="color: #64748b;">(Text - single line)</span> - Government pay scale, grade, or salary range</li>
        <li><strong>Application Deadline</strong> <span style="color: #64748b;">(Date, required)</span> - Last date for application submission</li>
        <li><strong>Expected Joining Date</strong> <span style="color: #64748b;">(Date)</span> - Anticipated start date</li>
        <li><strong>Number of Positions</strong> <span style="color: #64748b;">(Number - integer)</span> - Total number of vacancies available</li>
      </ul>
      
      <h5>🏷️ Classification & Requirements</h5>
      <ul>
        <li><strong>Government Sector</strong> <span style="color: #64748b;">(Entity reference - Government Sectors vocabulary)</span> - Sector classification</li>
        <li><strong>Service Category</strong> <span style="color: #64748b;">(List - select)</span> - Administrative | Technical | Scientific | Defense | Education | Healthcare</li>
        <li><strong>Educational Qualification</strong> <span style="color: #64748b;">(Text - formatted, long, required)</span> - Required educational background</li>
        <li><strong>Age Limit</strong> <span style="color: #64748b;">(Text - single line)</span> - Age eligibility criteria (e.g., "21-35 years")</li>
        <li><strong>Reservation Category</strong> <span style="color: #64748b;">(List - checkboxes)</span> - SC | ST | OBC | EWS | PWD | General</li>
      </ul>
      
      <h5>💼 Application & Selection Process</h5>
      <ul>
        <li><strong>Application Process</strong> <span style="color: #64748b;">(Text - formatted, long, required)</span> - Step-by-step application instructions</li>
        <li><strong>Selection Process</strong> <span style="color: #64748b;">(Text - formatted, long)</span> - Selection methodology and examination process</li>
        <li><strong>Contact Email</strong> <span style="color: #64748b;">(Email, required)</span> - Official contact email for inquiries</li>
        <li><strong>Contact Office Details</strong> <span style="color: #64748b;">(Text - formatted)</span> - Complete office address and contact information</li>
        <li><strong>Application Fee</strong> <span style="color: #64748b;">(Text - single line)</span> - Fee details and payment instructions</li>
        <li><strong>Important Instructions</strong> <span style="color: #64748b;">(Text - formatted)</span> - Critical instructions and special notes</li>
      </ul>
    </div>
    
    <div class="setup-steps">
      <h4>🎨 Step 3: Configure Display & Forms</h4>
      <ul>
        <li><strong>Manage display:</strong> Configure "Default" and "Teaser" view modes for public display</li>
        <li><strong>Manage form display:</strong> Organize field order and select appropriate widgets</li>
        <li><strong>URL aliases:</strong> Set pattern like <code>/opportunities/[node:title]</code> or <code>/jobs/[node:nid]</code></li>
        <li><strong>Publishing options:</strong> Configure moderation workflow if needed</li>
      </ul>
    </div>
    
    <div style="background: linear-gradient(135deg, #f0fdf4, #dcfce7); padding: 20px; border-radius: 12px; border-left: 4px solid #10b981; margin-top: 25px;">
      <h4 style="color: #065f46; margin: 0 0 10px 0;">✅ Pro Tips for Government Setup</h4>
      <ul style="margin: 0; color: #064e3b;">
        <li>Enable content moderation for approval workflow</li>
        <li>Set up automatic email notifications for new opportunities</li>
        <li>Configure taxonomy terms before creating content</li>
        <li>Test the content type with sample data before going live</li>
      </ul>
    </div>';
  }



  /**
   * Helper methods.
   */
  protected function contentTypeExists($type) {
    try {
      $node_type = $this->entityTypeManager()->getStorage('node_type')->load($type);
      return !empty($node_type);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  protected function getNodeCount($type) {
    try {
      $count = $this->entityTypeManager()->getStorage('node')->getQuery()
        ->condition('type', $type)
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      return $count;
    } catch (\Exception $e) {
      return 0;
    }
  }

}