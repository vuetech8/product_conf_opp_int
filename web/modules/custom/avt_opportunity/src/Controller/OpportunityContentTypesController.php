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
        <h1>🏗️ Government Opportunity Content Types Generator</h1>
        <p>Set up the fundamental content structure for your government opportunity management system. Create content types for government job opportunities and application management.</p>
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
    <h3>Government Opportunity Content Type Setup:</h3>
    
    <h4>1. Basic Content Type Setup</h4>
    <ul>
      <li>Go to <strong>Structure > Content types > Add content type</strong></li>
      <li><strong>Name:</strong> Opportunity</li>
      <li><strong>Machine name:</strong> opportunity</li>
      <li><strong>Description:</strong> Government job opportunities, internships, and career postings</li>
      <li>Save the content type</li>
    </ul>
    
    <h4>2. Add Required Fields</h4>
    <p>Click "Manage fields" and add these fields:</p>
    
    <div class="field-list">
      <h5>🎯 Basic Information</h5>
      <ul>
        <li><strong>Position Title</strong> (Text - single line, required) - Government position title</li>
        <li><strong>Department/Ministry</strong> (Text - single line, required) - Government department or ministry</li>
        <li><strong>Position Description</strong> (Text - formatted, long, required) - Detailed position description</li>
        <li><strong>Eligibility Criteria</strong> (Text - formatted, long, required) - Required qualifications and eligibility</li>
        <li><strong>Key Responsibilities</strong> (Text - formatted, long) - Main duties and responsibilities</li>
      </ul>
      
      <h5>📋 Position Details</h5>
      <ul>
        <li><strong>Position Type</strong> (List - Permanent, Temporary, Contract, Internship, Fellowship)</li>
        <li><strong>Experience Required</strong> (Text - single line) - Years of experience needed</li>
        <li><strong>Location</strong> (Text - single line, required) - Duty station location</li>
        <li><strong>Pay Scale/Grade</strong> (Text - single line) - Government pay scale or grade</li>
        <li><strong>Application Deadline</strong> (Date, required) - Last date to apply</li>
        <li><strong>Expected Joining Date</strong> (Date) - Expected date of joining</li>
        <li><strong>Number of Positions</strong> (Number - integer) - Total vacancies available</li>
      </ul>
      
      <h5>🏷️ Classification</h5>
      <ul>
        <li><strong>Sector</strong> (Term reference - Government Sectors vocabulary)</li>
        <li><strong>Service Category</strong> (List - Administrative, Technical, Scientific, Defense, Education)</li>
        <li><strong>Qualification Required</strong> (Text - formatted, long, required) - Educational qualifications</li>
        <li><strong>Age Limit</strong> (Text - single line) - Age eligibility criteria</li>
      </ul>
      
      <h5>💼 Application Process</h5>
      <ul>
        <li><strong>Application Process</strong> (Text - formatted, long, required) - How to apply instructions</li>
        <li><strong>Selection Process</strong> (Text - formatted, long) - Selection methodology</li>
        <li><strong>Contact Email</strong> (Email, required) - Official contact email</li>
        <li><strong>Contact Office</strong> (Text - formatted) - Office contact details</li>
        <li><strong>Application Fee</strong> (Text - single line) - Fee details if applicable</li>
        <li><strong>Important Instructions</strong> (Text - formatted) - Special instructions for applicants</li>
      </ul>
    </div>
    
    <h4>3. Configure Display</h4>
    <p>Set up how opportunities are displayed:</p>
    <ul>
      <li><strong>Manage display:</strong> Configure teaser and full view modes</li>
      <li><strong>Form display:</strong> Organize field order and widgets</li>
      <li><strong>URL alias:</strong> Set pattern like /opportunities/[node:title]</li>
    </ul>';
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