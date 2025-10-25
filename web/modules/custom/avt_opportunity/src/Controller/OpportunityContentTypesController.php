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

    $build['header'] = [
      '#markup' => '<div class="content-types-header">
        <h1>🏗️ Opportunity Content Types Generator</h1>
        <p>Set up the fundamental content structure for your opportunity management system. Create content types for job opportunities, company profiles, and application management.</p>
      </div>',
    ];

    // Opportunity Content Type
    $build['opportunity_type'] = [
      '#type' => 'details',
      '#title' => '🎯 Opportunity Content Type',
      '#open' => TRUE,
      'status' => [
        '#markup' => $this->getContentTypeStatus('opportunity'),
      ],
      'instructions' => [
        '#markup' => $this->getOpportunityTypeInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="button button--primary">➕ Create Content Type</a>
          <a href="' . Url::fromRoute('entity.node_type.collection')->toString() . '" class="button">📋 Manage Content Types</a>
        </div>',
      ],
    ];

    // Company Content Type
    $build['company_type'] = [
      '#type' => 'details',
      '#title' => '🏢 Company Content Type',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getContentTypeStatus('company'),
      ],
      'instructions' => [
        '#markup' => $this->getCompanyTypeInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="button button--primary">➕ Create Content Type</a>
        </div>',
      ],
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
        ✅ <strong>Content Type Created</strong><br>
        📝 Description: ' . ($node_type->label() ?: 'No description') . '<br>
        📊 Content Count: ' . $node_count . '<br>
        <a href="' . Url::fromRoute('entity.node_type.edit_form', ['node_type' => $type])->toString() . '">Edit Content Type</a> | 
        <a href="' . Url::fromRoute('system.admin_content', [], ['query' => ['type' => $type]])->toString() . '">View Content</a>
      </div>';
    } else {
      return '<div class="status-warning">
        ❌ <strong>Content Type Not Created</strong><br>
        Follow the instructions below to create this content type.
      </div>';
    }
  }

  /**
   * Opportunity content type instructions.
   */
  protected function getOpportunityTypeInstructions() {
    return '
    <h3>Opportunity Content Type Setup:</h3>
    
    <h4>1. Basic Content Type Setup</h4>
    <ul>
      <li>Go to <strong>Structure > Content types > Add content type</strong></li>
      <li><strong>Name:</strong> Opportunity</li>
      <li><strong>Machine name:</strong> opportunity</li>
      <li><strong>Description:</strong> Job opportunities, internships, and career postings</li>
      <li>Save the content type</li>
    </ul>
    
    <h4>2. Add Required Fields</h4>
    <p>Click "Manage fields" and add these fields:</p>
    
    <div class="field-list">
      <h5>🎯 Basic Information</h5>
      <ul>
        <li><strong>Job Title</strong> (Text - single line, required) - Main job position title</li>
        <li><strong>Company</strong> (Entity reference - Company content type) - Employer organization</li>
        <li><strong>Job Description</strong> (Text - formatted, long, required) - Detailed job description</li>
        <li><strong>Requirements</strong> (Text - formatted, long) - Required qualifications and skills</li>
        <li><strong>Responsibilities</strong> (Text - formatted, long) - Job duties and responsibilities</li>
      </ul>
      
      <h5>📋 Job Details</h5>
      <ul>
        <li><strong>Job Type</strong> (List - Full-time, Part-time, Contract, Internship, Freelance)</li>
        <li><strong>Experience Level</strong> (List - Entry Level, Mid Level, Senior Level, Executive)</li>
        <li><strong>Location</strong> (Text - single line) - Job location or Remote</li>
        <li><strong>Salary Range</strong> (Text - single line) - Salary information</li>
        <li><strong>Application Deadline</strong> (Date) - Last date to apply</li>
        <li><strong>Start Date</strong> (Date) - Expected joining date</li>
      </ul>
      
      <h5>🏷️ Classification</h5>
      <ul>
        <li><strong>Job Category</strong> (Term reference - Job Categories vocabulary)</li>
        <li><strong>Industry</strong> (Term reference - Industries vocabulary)</li>
        <li><strong>Skills Required</strong> (Term reference - Skills vocabulary, multiple)</li>
        <li><strong>Education Level</strong> (List - High School, Bachelor, Master, PhD)</li>
      </ul>
      
      <h5>💼 Additional Information</h5>
      <ul>
        <li><strong>Benefits</strong> (Text - formatted, long) - Employee benefits and perks</li>
        <li><strong>Contact Email</strong> (Email) - Application contact email</li>
        <li><strong>Application Link</strong> (Link field) - External application URL</li>
        <li><strong>Is Featured</strong> (Boolean) - Mark as featured opportunity</li>
        <li><strong>Is Urgent</strong> (Boolean) - Mark as urgent hiring</li>
      </ul>
    </div>
    
    <h4>3. Configure Display</h4>
    <p>Set up how opportunities are displayed:</p>
    <ul>
      <li><strong>Manage display:</strong> Configure teaser and full view modes</li>
      <li><strong>Form display:</strong> Organize field order and widgets</li>
      <li><strong>URL alias:</strong> Set pattern like /jobs/[node:title]</li>
    </ul>';
  }

  /**
   * Company content type instructions.
   */
  protected function getCompanyTypeInstructions() {
    return '
    <h3>Company Content Type Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Name:</strong> Company</li>
      <li><strong>Machine name:</strong> company</li>
      <li><strong>Description:</strong> Employer and organization profiles</li>
    </ul>
    
    <h4>2. Required Fields:</h4>
    
    <div class="field-list">
      <h5>🏢 Company Information</h5>
      <ul>
        <li><strong>Company Name</strong> (Text - single line, required)</li>
        <li><strong>Logo</strong> (Image field) - Company logo/branding</li>
        <li><strong>About Company</strong> (Text - formatted, long, required)</li>
        <li><strong>Mission Statement</strong> (Text - formatted)</li>
        <li><strong>Company Culture</strong> (Text - formatted)</li>
      </ul>
      
      <h5>📊 Company Details</h5>
      <ul>
        <li><strong>Industry</strong> (Term reference - Industries vocabulary)</li>
        <li><strong>Company Size</strong> (List - Startup (1-10), Small (11-50), Medium (51-200), Large (201-1000), Enterprise (1000+))</li>
        <li><strong>Founded Year</strong> (Number - integer)</li>
        <li><strong>Company Type</strong> (List - Private, Public, Non-profit, Government, Startup)</li>
        <li><strong>Revenue Range</strong> (List - various revenue brackets)</li>
      </ul>
      
      <h5>📍 Location & Contact</h5>
      <ul>
        <li><strong>Headquarters</strong> (Text - single line)</li>
        <li><strong>Office Locations</strong> (Text - multiple values)</li>
        <li><strong>Website</strong> (Link field, required)</li>
        <li><strong>Contact Email</strong> (Email)</li>
        <li><strong>Phone Number</strong> (Telephone)</li>
      </ul>
      
      <h5>🌐 Social & Media</h5>
      <ul>
        <li><strong>LinkedIn Profile</strong> (Link field)</li>
        <li><strong>Twitter Handle</strong> (Text - single line)</li>
        <li><strong>Facebook Page</strong> (Link field)</li>
        <li><strong>Company Photos</strong> (Image field - multiple)</li>
        <li><strong>Company Video</strong> (Link field or File field)</li>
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