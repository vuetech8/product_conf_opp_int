<?php

namespace Drupal\conference_system\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Conference Content Types management.
 */
class ConferenceContentTypesController extends ControllerBase {

  /**
   * Display content types setup page.
   */
  public function contentTypes() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="content-types-header">
        <h1>🏗️ Conference Content Type Generator</h1>
        <p>Set up the required content types for your conference management system. Follow the instructions below to create each content type manually.</p>
      </div>',
    ];

    // Conference Content Type
    $build['conference_type'] = [
      '#type' => 'details',
      '#title' => '📅 Conference Content Type',
      '#open' => TRUE,
      'status' => [
        '#markup' => $this->getContentTypeStatus('conference'),
      ],
      'instructions' => [
        '#markup' => $this->getConferenceInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="button button--primary">➕ Create Content Type</a>
          <a href="' . Url::fromRoute('entity.node_type.collection')->toString() . '" class="button">📋 Manage Content Types</a>
        </div>',
      ],
    ];

    // Speaker Content Type
    $build['speaker_type'] = [
      '#type' => 'details',
      '#title' => '👤 Speaker Content Type',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getContentTypeStatus('speaker'),
      ],
      'instructions' => [
        '#markup' => $this->getSpeakerInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="button button--primary">➕ Create Content Type</a>
        </div>',
      ],
    ];

    // Committee Content Type
    $build['committee_type'] = [
      '#type' => 'details',
      '#title' => '🏛️ Committee Member Content Type',
      '#open' => FALSE,
      'status' => [
        '#markup' => $this->getContentTypeStatus('committee_member'),
      ],
      'instructions' => [
        '#markup' => $this->getCommitteeInstructions(),
      ],
      'actions' => [
        '#markup' => '<div class="action-buttons">
          <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="button button--primary">➕ Create Content Type</a>
        </div>',
      ],
    ];

        $build['#attached']['library'][] = 'conference_system/content-types';

    return $build;
  }

  /**
   * Get content type status.
   */
  protected function getContentTypeStatus($type) {
    $exists = $this->contentTypeExists($type);
    
    if ($exists) {
      $node_type = $this->entityTypeManager()->getStorage('node_type')->load($type);
      $field_count = $this->getFieldCount($type);
      
      return '<div class="status-success">
        ✅ <strong>Content Type Created</strong><br>
        📊 Fields: ' . $field_count . '<br>
        📝 Description: ' . ($node_type->label() ?: 'No description') . '<br>
        <a href="' . Url::fromRoute('entity.node_type.edit_form', ['node_type' => $type])->toString() . '">Edit Content Type</a> | 
        <a href="' . Url::fromRoute('entity.entity_form_display.node.default', ['node_type' => $type])->toString() . '">Manage Fields</a>
      </div>';
    } else {
      return '<div class="status-warning">
        ❌ <strong>Content Type Not Created</strong><br>
        Follow the instructions below to create this content type.
      </div>';
    }
  }

  /**
   * Get conference content type instructions.
   */
  protected function getConferenceInstructions() {
    return '
    <h3>Step-by-Step Instructions:</h3>
    
    <h4>1. Basic Content Type Setup</h4>
    <ul>
      <li>Go to <strong>Structure > Content types > Add content type</strong></li>
      <li><strong>Name:</strong> Conference</li>
      <li><strong>Machine name:</strong> conference</li>
      <li><strong>Description:</strong> Conference information and details</li>
      <li>Save the content type</li>
    </ul>
    
    <h4>2. Add Required Fields</h4>
    <p>Click "Manage fields" and add these fields:</p>
    
    <div class="field-instructions">
      <h5>📅 Conference Dates</h5>
      <ul>
        <li><strong>Field type:</strong> Date range</li>
        <li><strong>Label:</strong> Conference Dates</li>
        <li><strong>Machine name:</strong> field_conference_dates</li>
        <li><strong>Required:</strong> Yes</li>
        <li><strong>Settings:</strong> Include both date and time</li>
      </ul>
      
      <h5>📝 Registration Period</h5>
      <ul>
        <li><strong>Field type:</strong> Date range</li>
        <li><strong>Label:</strong> Registration Period</li>
        <li><strong>Machine name:</strong> field_registration_period</li>
        <li><strong>Required:</strong> No</li>
        <li><strong>Help text:</strong> When users can register for the conference</li>
      </ul>
      
      <h5>📊 Conference Status</h5>
      <ul>
        <li><strong>Field type:</strong> List (text)</li>
        <li><strong>Label:</strong> Conference Status</li>
        <li><strong>Machine name:</strong> field_conference_status</li>
        <li><strong>Required:</strong> Yes</li>
        <li><strong>Allowed values:</strong></li>
      </ul>
      <pre>planning|Planning
upcoming|Upcoming
registration_open|Registration Open
registration_closed|Registration Closed
ongoing|Ongoing
completed|Completed
cancelled|Cancelled</pre>
      
      <h5>🏢 Venue</h5>
      <ul>
        <li><strong>Field type:</strong> Text (plain)</li>
        <li><strong>Label:</strong> Venue</li>
        <li><strong>Machine name:</strong> field_venue</li>
        <li><strong>Required:</strong> No</li>
      </ul>
      
      <h5>🌐 Conference Website</h5>
      <ul>
        <li><strong>Field type:</strong> Link</li>
        <li><strong>Label:</strong> Conference Website</li>
        <li><strong>Machine name:</strong> field_conference_website</li>
        <li><strong>Required:</strong> No</li>
      </ul>
      
      <h5>💰 Registration Fee</h5>
      <ul>
        <li><strong>Field type:</strong> Number (decimal)</li>
        <li><strong>Label:</strong> Registration Fee</li>
        <li><strong>Machine name:</strong> field_registration_fee</li>
        <li><strong>Required:</strong> No</li>
        <li><strong>Precision:</strong> 10</li>
        <li><strong>Scale:</strong> 2</li>
      </ul>
    </div>
    
    <h4>3. Optional: Add Paragraph Field for Content Sections</h4>
    <p>If you want flexible content sections (recommended):</p>
    <ul>
      <li><strong>Field type:</strong> Entity reference revisions (Paragraph)</li>
      <li><strong>Label:</strong> Conference Content</li>
      <li><strong>Machine name:</strong> field_conference_content</li>
      <li><strong>Unlimited values:</strong> Yes</li>
    </ul>
    ';
  }

  /**
   * Get speaker instructions.
   */
  protected function getSpeakerInstructions() {
    return '
    <h3>Speaker Content Type Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Name:</strong> Speaker</li>
      <li><strong>Machine name:</strong> speaker</li>
      <li><strong>Description:</strong> Conference speaker information</li>
    </ul>
    
    <h4>2. Required Fields:</h4>
    
    <div class="field-instructions">
      <h5>👤 Speaker Photo</h5>
      <ul>
        <li><strong>Field type:</strong> Image</li>
        <li><strong>Label:</strong> Speaker Photo</li>
        <li><strong>Machine name:</strong> field_speaker_photo</li>
      </ul>
      
      <h5>📝 Biography</h5>
      <ul>
        <li><strong>Field type:</strong> Text (formatted, long)</li>
        <li><strong>Label:</strong> Biography</li>
        <li><strong>Machine name:</strong> field_speaker_bio</li>
      </ul>
      
      <h5>🏢 Affiliation</h5>
      <ul>
        <li><strong>Field type:</strong> Text (plain)</li>
        <li><strong>Label:</strong> Affiliation</li>
        <li><strong>Machine name:</strong> field_affiliation</li>
      </ul>
      
      <h5>🎤 Session Title</h5>
      <ul>
        <li><strong>Field type:</strong> Text (plain)</li>
        <li><strong>Label:</strong> Session Title</li>
        <li><strong>Machine name:</strong> field_session_title</li>
      </ul>
      
      <h5>📅 Conference Reference</h5>
      <ul>
        <li><strong>Field type:</strong> Entity reference</li>
        <li><strong>Label:</strong> Conference</li>
        <li><strong>Machine name:</strong> field_conference_ref</li>
        <li><strong>Target type:</strong> Content</li>
        <li><strong>Target bundles:</strong> Conference</li>
      </ul>
    </div>
    ';
  }

  /**
   * Get committee instructions.
   */
  protected function getCommitteeInstructions() {
    return '
    <h3>Committee Member Content Type Setup:</h3>
    
    <h4>1. Basic Setup</h4>
    <ul>
      <li><strong>Name:</strong> Committee Member</li>
      <li><strong>Machine name:</strong> committee_member</li>
      <li><strong>Description:</strong> Conference committee member information</li>
    </ul>
    
    <h4>2. Required Fields:</h4>
    
    <div class="field-instructions">
      <h5>👤 Member Photo</h5>
      <ul>
        <li><strong>Field type:</strong> Image</li>
        <li><strong>Label:</strong> Photo</li>
        <li><strong>Machine name:</strong> field_member_photo</li>
      </ul>
      
      <h5>🏢 Affiliation</h5>
      <ul>
        <li><strong>Field type:</strong> Text (plain)</li>
        <li><strong>Label:</strong> Affiliation</li>
        <li><strong>Machine name:</strong> field_affiliation</li>
      </ul>
      
      <h5>🎯 Role</h5>
      <ul>
        <li><strong>Field type:</strong> List (text)</li>
        <li><strong>Label:</strong> Committee Role</li>
        <li><strong>Machine name:</strong> field_committee_role</li>
        <li><strong>Allowed values:</strong></li>
      </ul>
      <pre>chair|Committee Chair
co_chair|Co-Chair
convener|Convener
member|Member
advisor|Advisory Member</pre>
      
      <h5>📧 Email</h5>
      <ul>
        <li><strong>Field type:</strong> Email</li>
        <li><strong>Label:</strong> Email</li>
        <li><strong>Machine name:</strong> field_email</li>
      </ul>
      
      <h5>📅 Conference Reference</h5>
      <ul>
        <li><strong>Field type:</strong> Entity reference</li>
        <li><strong>Label:</strong> Conference</li>
        <li><strong>Machine name:</strong> field_conference_ref</li>
        <li><strong>Target type:</strong> Content</li>
        <li><strong>Target bundles:</strong> Conference</li>
      </ul>
    </div>
    ';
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

  protected function getFieldCount($content_type) {
    try {
      $fields = $this->entityTypeManager()
        ->getStorage('field_config')
        ->loadByProperties(['entity_type' => 'node', 'bundle' => $content_type]);
      return count($fields);
    } catch (\Exception $e) {
      return 0;
    }
  }

}