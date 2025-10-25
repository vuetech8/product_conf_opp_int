<?php

namespace Drupal\conference_system\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for Conference System user guide.
 */
class ConferenceGuideController extends ControllerBase {

  /**
   * Display the main user guide page.
   */
  public function userGuide() {
    $build = [];

    // Guide header
    $build['header'] = [
      '#markup' => '<div class="conference-guide-header">
        <h1>📖 Conference System User Guide</h1>
        <p>Step-by-step guide to set up and manage your conference system. Follow the sections below to create a complete conference management solution.</p>
      </div>',
    ];

    // Progress indicator
    $build['progress'] = [
      '#markup' => $this->getProgressIndicator(),
    ];

    // Guide sections
    $build['sections'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['guide-sections']],
    ];

    $sections = $this->getGuideSections();
    foreach ($sections as $section_id => $section) {
      $build['sections'][$section_id] = [
        '#type' => 'details',
        '#title' => $section['title'],
        '#open' => $section_id === 'overview',
        'content' => [
          '#markup' => $section['content'],
        ],
        'actions' => [
          '#markup' => $section['actions'],
        ],
      ];
    }

    // Quick reference
    $build['quick_ref'] = [
      '#type' => 'details',
      '#title' => '🔍 Quick Reference',
      '#open' => FALSE,
      'content' => [
        '#markup' => $this->getQuickReference(),
      ],
    ];

    // Add CSS
    $build['#attached']['library'][] = 'conference_system/guide';

    return $build;
  }

  /**
   * Display a specific guide section.
   */
  public function guideSection($section, Request $request) {
    $sections = $this->getGuideSections();
    
    if (!isset($sections[$section])) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    $section_data = $sections[$section];
    
    $build = [];
    
    $build['breadcrumb'] = [
      '#markup' => '<nav class="breadcrumb">
        <a href="' . Url::fromRoute('conference_system.user_guide')->toString() . '">← Back to User Guide</a>
      </nav>',
    ];

    $build['section'] = [
      '#markup' => '<h1>' . $section_data['title'] . '</h1>' . $section_data['detailed_content'],
    ];

    $build['actions'] = [
      '#markup' => $section_data['actions'],
    ];

    $build['#attached']['library'][] = 'conference_system/guide';

    return $build;
  }

  /**
   * Get progress indicator.
   */
  protected function getProgressIndicator() {
    $steps = [
      'overview' => 'System Overview',
      'content_types' => 'Create Content Types',
      'taxonomy' => 'Set up Taxonomy',
      'webforms' => 'Create Webforms',
      'views' => 'Configure Views',
      'permissions' => 'Set Permissions',
      'testing' => 'Test System',
    ];

    $completed_steps = $this->getCompletedSteps();
    
    $progress_html = '<div class="progress-indicator">';
    $progress_html .= '<h3>Setup Progress</h3>';
    $progress_html .= '<div class="progress-bar">';
    
    $total_steps = count($steps);
    $completed_count = count($completed_steps);
    $percentage = ($completed_count / $total_steps) * 100;
    
    $progress_html .= '<div class="progress-fill" style="width: ' . $percentage . '%"></div>';
    $progress_html .= '</div>';
    $progress_html .= '<p>' . $completed_count . ' of ' . $total_steps . ' steps completed (' . round($percentage) . '%)</p>';
    
    $progress_html .= '<ul class="step-list">';
    foreach ($steps as $step_id => $step_name) {
      $is_completed = in_array($step_id, $completed_steps);
      $icon = $is_completed ? '✅' : '⭕';
      $class = $is_completed ? 'completed' : 'pending';
      $progress_html .= '<li class="' . $class . '">' . $icon . ' ' . $step_name . '</li>';
    }
    $progress_html .= '</ul>';
    $progress_html .= '</div>';
    
    return $progress_html;
  }

  /**
   * Get completed setup steps.
   */
  protected function getCompletedSteps() {
    $completed = [];
    
    // Always mark overview as completed since they're viewing the guide
    $completed[] = 'overview';
    
    // Check if content types exist
    if ($this->contentTypeExists('conference')) {
      $completed[] = 'content_types';
    }
    
    // Check if taxonomy exists
    if ($this->taxonomyExists('department') || $this->taxonomyExists('conference_category')) {
      $completed[] = 'taxonomy';
    }
    
    // Check if webforms exist
    if ($this->webformExists('conference_registration')) {
      $completed[] = 'webforms';
    }
    
    // Add other checks as needed
    
    return $completed;
  }

  /**
   * Get all guide sections.
   */
  protected function getGuideSections() {
    return [
      'overview' => [
        'title' => '🎯 System Overview',
        'content' => $this->getOverviewContent(),
        'actions' => '',
        'detailed_content' => $this->getOverviewDetailedContent(),
      ],
      'content_types' => [
        'title' => '🏗️ Step 1: Create Content Types',
        'content' => $this->getContentTypesContent(),
        'actions' => $this->getContentTypesActions(),
        'detailed_content' => $this->getContentTypesDetailedContent(),
      ],
      'taxonomy' => [
        'title' => '🗂️ Step 2: Set up Taxonomy',
        'content' => $this->getTaxonomyContent(),
        'actions' => $this->getTaxonomyActions(),
        'detailed_content' => $this->getTaxonomyDetailedContent(),
      ],
      'webforms' => [
        'title' => '📝 Step 3: Create Webforms',
        'content' => $this->getWebformsContent(),
        'actions' => $this->getWebformsActions(),
        'detailed_content' => $this->getWebformsDetailedContent(),
      ],
      'views' => [
        'title' => '👁️ Step 4: Configure Views',
        'content' => $this->getViewsContent(),
        'actions' => $this->getViewsActions(),
        'detailed_content' => $this->getViewsDetailedContent(),
      ],
      'permissions' => [
        'title' => '🔐 Step 5: Set Permissions',
        'content' => $this->getPermissionsContent(),
        'actions' => $this->getPermissionsActions(),
        'detailed_content' => $this->getPermissionsDetailedContent(),
      ],
    ];
  }

  /**
   * Overview content.
   */
  protected function getOverviewContent() {
    return '
    <p>The Conference Management System provides a complete solution for managing academic conferences. This guide will walk you through setting up:</p>
    <ul>
      <li><strong>Conference Content Type</strong> - Main conference information</li>
      <li><strong>Speaker Content Type</strong> - Speaker profiles and sessions</li>
      <li><strong>Committee Content Type</strong> - Committee member information</li>
      <li><strong>Registration Webforms</strong> - Attendee registration forms</li>
      <li><strong>Views & Reports</strong> - Display and management interfaces</li>
    </ul>
    <p><strong>Estimated setup time:</strong> 30-60 minutes</p>
    ';
  }

  protected function getOverviewDetailedContent() {
    return $this->getOverviewContent() . '
    <h2>Architecture Overview</h2>
    <p>The system is built with Drupal best practices:</p>
    <ul>
      <li><strong>Content Types</strong> for structured data</li>
      <li><strong>Taxonomy</strong> for categorization</li>
      <li><strong>Webforms</strong> for registration and submissions</li>
      <li><strong>Views</strong> for listing and filtering</li>
      <li><strong>Paragraphs</strong> for flexible content layout</li>
    </ul>
    ';
  }

  /**
   * Content Types section.
   */
  protected function getContentTypesContent() {
    $conference_exists = $this->contentTypeExists('conference');
    $speaker_exists = $this->contentTypeExists('speaker');
    $committee_exists = $this->contentTypeExists('committee_member');
    
    $status = '';
    $status .= '📊 Conference: ' . ($conference_exists ? '✅ Created' : '❌ Not Created') . '<br>';
    $status .= '👥 Speaker: ' . ($speaker_exists ? '✅ Created' : '❌ Not Created') . '<br>';
    $status .= '🏛️ Committee: ' . ($committee_exists ? '✅ Created' : '❌ Not Created') . '<br>';
    
    return '
    <p>Create the core content types needed for conference management:</p>
    <div class="status-check">' . $status . '</div>
    <p>Each content type includes pre-configured fields for conference-specific data.</p>
    ';
  }

  protected function getContentTypesActions() {
    return '
    <div class="action-buttons">
      <a href="' . Url::fromRoute('conference_system.content_types')->toString() . '" class="button button--primary">📋 View Content Type Setup Guide</a>
      <a href="' . Url::fromRoute('node.type_add')->toString() . '" class="button">➕ Add Content Type Manually</a>
    </div>
    ';
  }

  protected function getContentTypesDetailedContent() {
    return '
    <h2>Conference Content Type</h2>
    <p>The main content type for conference information with fields:</p>
    <ul>
      <li><strong>Title</strong> - Conference name</li>
      <li><strong>Body</strong> - Conference description</li>
      <li><strong>Conference Dates</strong> - Start and end dates</li>
      <li><strong>Registration Period</strong> - When registration is open</li>
      <li><strong>Venue</strong> - Conference location</li>
      <li><strong>Status</strong> - Planning, Upcoming, Ongoing, Completed</li>
    </ul>
    
    <h2>Speaker Content Type</h2>
    <p>For managing speaker information:</p>
    <ul>
      <li><strong>Name</strong> - Speaker name</li>
      <li><strong>Bio</strong> - Speaker biography</li>
      <li><strong>Affiliation</strong> - Institution/organization</li>
      <li><strong>Photo</strong> - Speaker photo</li>
      <li><strong>Session Title</strong> - Talk/session title</li>
      <li><strong>Conference Reference</strong> - Link to conference</li>
    </ul>
    ';
  }

  /**
   * Additional section methods would continue here...
   */
  protected function getTaxonomyContent() {
    return '<p>Set up taxonomy vocabularies for categorizing content...</p>';
  }

  protected function getTaxonomyActions() {
    return '<div class="action-buttons">
      <a href="' . Url::fromRoute('entity.taxonomy_vocabulary.collection')->toString() . '" class="button button--primary">Manage Taxonomies</a>
    </div>';
  }

  protected function getTaxonomyDetailedContent() {
    return '<p>Detailed taxonomy setup instructions...</p>';
  }

  protected function getWebformsContent() {
    return '<p>Create registration and submission forms...</p>';
  }

  protected function getWebformsActions() {
    return '<div class="action-buttons">
      <a href="' . Url::fromRoute('entity.webform.collection')->toString() . '" class="button button--primary">Manage Webforms</a>
    </div>';
  }

  protected function getWebformsDetailedContent() {
    return '<p>Detailed webform setup instructions...</p>';
  }

  protected function getViewsContent() {
    return '<p>Set up displays and listings...</p>';
  }

  protected function getViewsActions() {
    return '<div class="action-buttons">
      <a href="' . Url::fromRoute('entity.view.collection')->toString() . '" class="button button--primary">Manage Views</a>
    </div>';
  }

  protected function getViewsDetailedContent() {
    return '<p>Detailed views setup instructions...</p>';
  }

  protected function getPermissionsContent() {
    return '<p>Configure user roles and permissions...</p>';
  }

  protected function getPermissionsActions() {
    return '<div class="action-buttons">
      <a href="' . Url::fromRoute('user.admin_permissions')->toString() . '" class="button button--primary">Manage Permissions</a>
    </div>';
  }

  protected function getPermissionsDetailedContent() {
    return '<p>Detailed permissions setup instructions...</p>';
  }

  /**
   * Get quick reference content.
   */
  protected function getQuickReference() {
    return '
    <h3>Field Machine Names Reference</h3>
    <table class="quick-ref-table">
      <thead>
        <tr><th>Field Label</th><th>Machine Name</th><th>Field Type</th></tr>
      </thead>
      <tbody>
        <tr><td>Conference Dates</td><td>field_conference_dates</td><td>Date range</td></tr>
        <tr><td>Registration Period</td><td>field_registration_period</td><td>Date range</td></tr>
        <tr><td>Conference Status</td><td>field_conference_status</td><td>List</td></tr>
        <tr><td>Venue</td><td>field_venue</td><td>Text</td></tr>
        <tr><td>Speaker Bio</td><td>field_speaker_bio</td><td>Text (long)</td></tr>
        <tr><td>Affiliation</td><td>field_affiliation</td><td>Text</td></tr>
      </tbody>
    </table>
    
    <h3>Status Values</h3>
    <ul>
      <li><code>planning|Planning</code></li>
      <li><code>upcoming|Upcoming</code></li>
      <li><code>registration_open|Registration Open</code></li>
      <li><code>ongoing|Ongoing</code></li>
      <li><code>completed|Completed</code></li>
    </ul>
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

  protected function taxonomyExists($vocabulary) {
    try {
      $vocab = $this->entityTypeManager()->getStorage('taxonomy_vocabulary')->load($vocabulary);
      return !empty($vocab);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  protected function webformExists($webform_id) {
    try {
      $webform = $this->entityTypeManager()->getStorage('webform')->load($webform_id);
      return !empty($webform);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

}