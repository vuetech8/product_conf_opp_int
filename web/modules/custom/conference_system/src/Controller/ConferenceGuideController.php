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
    if ($this->contentTypeExists('conference') && 
        $this->contentTypeExists('conference_committee') && 
        $this->contentTypeExists('conference_speaker')) {
      $completed[] = 'content_types';
    }
    
    // Check if taxonomy exists
    if ($this->taxonomyExists('committee_roles') && $this->taxonomyExists('speaker_category')) {
      $completed[] = 'taxonomy';
    }
    
    // Check if webforms exist
    if ($this->webformExists('conference_registration') || 
        $this->webformExists('speaker_registration') || 
        $this->webformExists('committee_application')) {
      $completed[] = 'webforms';
    }
    
    // Check if views exist
    if ($this->viewExists('conferences') || 
        $this->viewExists('conference_speakers') || 
        $this->viewExists('conference_committee')) {
      $completed[] = 'views';
    }
    
    // Check permissions (basic check if content manager role exists)
    if ($this->roleExists('conference_manager') || $this->roleExists('content_manager')) {
      $completed[] = 'permissions';
    }
    
    // Check if testing step is complete (basic functionality test)
    if (count($completed) >= 5) {
      $completed[] = 'testing';
    }
    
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
      'testing' => [
        'title' => '🧪 Step 6: Test System',
        'content' => $this->getTestingContent(),
        'actions' => $this->getTestingActions(),
        'detailed_content' => $this->getTestingDetailedContent(),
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
    <h2>Conference Content Type (Machine name: conference)</h2>
    <p>The main content type for conference information with the following fields:</p>
    
    <h3>Required Fields:</h3>
    <ul>
      <li><strong>Title</strong> - Conference name (built-in)</li>
      <li><strong>Conference Dates</strong> (<code>field_conference_dates</code>) - Date range for conference</li>
      <li><strong>Conference Status</strong> (<code>field_conference_status</code>) - Planning, Upcoming, Registration Open, Registration Closed, Ongoing, Completed, Cancelled</li>
    </ul>
    
    <h3>Optional Fields:</h3>
    <ul>
      <li><strong>Body</strong> - Conference description (built-in)</li>
      <li><strong>Venue</strong> (<code>field_venue</code>) - Conference location</li>
      <li><strong>Conference Website</strong> (<code>field_conference_website</code>) - Official website link</li>
      <li><strong>Registration Fee</strong> (<code>field_registration_fee</code>) - Cost to attend</li>
      <li><strong>Important Dates</strong> (<code>field_important_dates</code>) - Deadlines and key dates</li>
      <li><strong>Contact Information</strong> (<code>field_contact_information</code>) - Contact details</li>
      <li><strong>Program Schedule</strong> (<code>field_program_schedule</code>) - Conference agenda</li>
      <li><strong>Additional Information</strong> (<code>field_additional_information</code>) - Extra details</li>
    </ul>
    
    <h3>Webform Integration Fields:</h3>
    <ul>
      <li><strong>Registration Form</strong> (<code>field_registration_form</code>) - Link to registration webform</li>
      <li><strong>Abstract Submission Form</strong> (<code>field_abstract_submission_form</code>) - Link to abstract webform</li>
      <li><strong>Travel Form</strong> (<code>field_travel_form</code>) - Link to travel arrangement webform</li>
    </ul>
    
    <h2>Conference Speaker Content Type (Machine name: conference_speaker)</h2>
    <p>For managing speaker information:</p>
    <ul>
      <li><strong>Title</strong> - Speaker name (built-in)</li>
      <li><strong>Body</strong> - Speaker biography (built-in)</li>
      <li><strong>Speaker Conference</strong> (<code>field_speaker_conference</code>) - References which conference</li>
      <li><strong>Speaker Category</strong> (<code>field_speaker_category</code>) - Keynote, Invited, Panel, etc.</li>
      <li><strong>Email</strong> (<code>field_email</code>) - Speaker contact</li>
      <li><strong>Organization/Affiliation</strong> (<code>field_organization_affiliation</code>) - Institution</li>
      <li><strong>Speaker Photo</strong> (<code>field_thumbnail</code>) - Profile image</li>
      <li><strong>Session Title</strong> (<code>field_session_title</code>) - Presentation title</li>
      <li><strong>Session Abstract</strong> (<code>field_session_abstract</code>) - Presentation description</li>
      <li><strong>Session DateTime</strong> (<code>field_session_datetime</code>) - When speaker presents</li>
      <li><strong>Speaker Expertise</strong> (<code>field_speaker_expertise</code>) - Areas of expertise</li>
    </ul>
    
    <h2>Conference Committee Content Type (Machine name: conference_committee)</h2>
    <p>For managing committee members:</p>
    <ul>
      <li><strong>Title</strong> - Member name (built-in)</li>
      <li><strong>Body</strong> - Member biography (built-in)</li>
      <li><strong>Committee Conference</strong> (<code>field_committee_conference</code>) - References which conference</li>
      <li><strong>Committee Role</strong> (<code>field_committee_role</code>) - Chair, Co-chair, Secretary, etc.</li>
      <li><strong>Contact Email</strong> (<code>field_email</code>) - Member contact</li>
      <li><strong>Institution/Organization</strong> (<code>field_institution_organization</code>) - Affiliated institution</li>
      <li><strong>Member Photo</strong> (<code>field_thumbnail</code>) - Profile image</li>
    </ul>
    ';
  }

  /**
   * Additional section methods would continue here...
   */
  protected function getTaxonomyContent() {
    return '<p>Create taxonomy vocabularies for categorizing committee roles and speaker types...</p>';
  }

  protected function getTaxonomyActions() {
    return '<div class="action-buttons">
      <a href="' . Url::fromRoute('entity.taxonomy_vocabulary.collection')->toString() . '" class="button button--primary">Manage Taxonomies</a>
    </div>';
  }

  protected function getTaxonomyDetailedContent() {
    return '
    <h2>Required Taxonomy Vocabularies</h2>
    
    <h3>Committee Roles (Machine name: committee_roles)</h3>
    <p>Define roles for committee members:</p>
    <ul>
      <li><strong>Chair</strong> - Conference chair</li>
      <li><strong>Co-chair</strong> - Conference co-chair</li>
      <li><strong>Secretary</strong> - Secretary role</li>
      <li><strong>Treasurer</strong> - Treasurer role</li>
      <li><strong>Program Committee</strong> - Program committee member</li>
      <li><strong>Organizing Committee</strong> - Organizing committee member</li>
    </ul>
    
    <h3>Speaker Category (Machine name: speaker_category)</h3>
    <p>Categorize different types of speakers:</p>
    <ul>
      <li><strong>Keynote Speaker</strong> - Main keynote presentation</li>
      <li><strong>Invited Speaker</strong> - Invited presentation</li>
      <li><strong>Panel Speaker</strong> - Panel discussion participant</li>
      <li><strong>Workshop Leader</strong> - Workshop facilitator</li>
    </ul>
    
    <h2>Setup Instructions</h2>
    <ol>
      <li>Go to <strong>Structure → Taxonomy</strong></li>
      <li>Create each vocabulary with the machine names above</li>
      <li>Add the suggested terms to each vocabulary</li>
      <li>Set appropriate permissions for managing terms</li>
    </ol>
    ';
  }

  protected function getWebformsContent() {
    return '<p>Create three essential webforms: Conference Registration, Speaker Registration, and Committee Application through the admin panel...</p>';
  }

  protected function getWebformsActions() {
    return '<div class="action-buttons">
      <a href="/admin/structure/webform" class="button button--primary">Create Webforms</a>
      <a href="/admin/structure/webform" class="button">Manage All Webforms</a>
    </div>';
  }

  protected function getWebformsDetailedContent() {
    return '
    <h2>Step 3: Create Webforms</h2>
    <p>Create three essential webforms through the admin panel: <strong>Structure → Webforms → Add webform</strong></p>
    
    <h3>🔹 1. Conference Registration Form</h3>
    <p><strong>Machine name:</strong> <code>conference_registration</code></p>
    <p><strong>Required fields to add:</strong></p>
    <ul>
      <li><code>first_name</code> - Textfield - "First Name" (Required)</li>
      <li><code>last_name</code> - Textfield - "Last Name" (Required)</li>
      <li><code>email</code> - Email - "Email Address" (Required)</li>
      <li><code>phone</code> - Telephone - "Phone Number"</li>
      <li><code>affiliation</code> - Textfield - "Organization/Affiliation" (Required)</li>
      <li><code>registration_type</code> - Select - "Registration Type" (Required)
        <br>Options: <code>early_bird|Early Bird</code>, <code>regular|Regular</code>, <code>student|Student</code>, <code>faculty|Faculty</code></li>
      <li><code>dietary_restrictions</code> - Textarea - "Dietary Restrictions"</li>
      <li><code>special_accommodations</code> - Textarea - "Special Accommodations"</li>
    </ul>
    
    <h3>🔹 2. Speaker Registration Form</h3>
    <p><strong>Machine name:</strong> <code>speaker_registration</code></p>
    <p><strong>Required fields to add:</strong></p>
    <ul>
      <li><code>first_name</code> - Textfield - "First Name" (Required)</li>
      <li><code>last_name</code> - Textfield - "Last Name" (Required)</li>
      <li><code>email</code> - Email - "Email Address" (Required)</li>
      <li><code>phone</code> - Telephone - "Phone Number"</li>
      <li><code>affiliation</code> - Textfield - "Organization/Affiliation" (Required)</li>
      <li><code>bio</code> - Textarea - "Biography" (Required) - Max 250 words</li>
      <li><code>expertise</code> - Textarea - "Areas of Expertise" (Required)</li>
      <li><code>presentation_title</code> - Textfield - "Presentation Title" (Required)</li>
      <li><code>presentation_abstract</code> - Textarea - "Presentation Abstract" (Required) - Max 300 words</li>
      <li><code>speaker_category</code> - Select - "Speaker Category" (Required)
        <br>Options: <code>keynote|Keynote Speaker</code>, <code>invited|Invited Speaker</code>, <code>panel|Panel Speaker</code>, <code>workshop|Workshop Leader</code></li>
      <li><code>av_requirements</code> - Textarea - "A/V Requirements"</li>
    </ul>
    
    <h3>🔹 3. Committee Application Form</h3>
    <p><strong>Machine name:</strong> <code>committee_application</code></p>
    <p><strong>Required fields to add:</strong></p>
    <ul>
      <li><code>first_name</code> - Textfield - "First Name" (Required)</li>
      <li><code>last_name</code> - Textfield - "Last Name" (Required)</li>
      <li><code>email</code> - Email - "Email Address" (Required)</li>
      <li><code>phone</code> - Telephone - "Phone Number"</li>
      <li><code>affiliation</code> - Textfield - "Organization/Affiliation" (Required)</li>
      <li><code>preferred_role</code> - Select - "Preferred Committee Role" (Required)
        <br>Options: <code>chair|Chair</code>, <code>co_chair|Co-chair</code>, <code>secretary|Secretary</code>, <code>treasurer|Treasurer</code>, <code>program|Program Committee</code>, <code>organizing|Organizing Committee</code></li>
      <li><code>experience</code> - Textarea - "Relevant Experience" (Required)</li>
      <li><code>availability</code> - Textarea - "Availability" (Required)</li>
      <li><code>motivation</code> - Textarea - "Motivation" (Required)</li>
      <li><code>skills</code> - Textarea - "Special Skills"</li>
    </ul>
    
    <h3>📧 Email Configuration</h3>
    <p>For each webform, configure email handlers:</p>
    <ol>
      <li>Go to <strong>Emails/Handlers</strong> tab</li>
      <li>Add <strong>Email</strong> handler</li>
      <li>Set <strong>To email</strong> to admin email</li>
      <li>Set <strong>From email</strong> to <code>[webform_submission:values:email:raw]</code></li>
      <li>Configure confirmation messages</li>
    </ol>
    
    <h3>✅ Verification</h3>
    <p>After creating webforms:</p>
    <ul>
      <li>✅ Test each form submission</li>
      <li>✅ Verify email notifications work</li>
      <li>✅ Check webform permissions</li>
      <li>✅ Ensure forms are accessible to public</li>
    </ul>
    ';
  }

  protected function getViewsContent() {
    return '<p>Create three essential views to display conferences, speakers, and committee members...</p>';
  }

  protected function getViewsActions() {
    return '<div class="action-buttons">
      <a href="/admin/structure/views" class="button button--primary">Create Views</a>
      <a href="/admin/structure/views" class="button">Manage All Views</a>
    </div>';
  }

  protected function getViewsDetailedContent() {
    return '
    <h2>Step 4: Configure Views</h2>
    <p>Create display views through: <strong>Structure → Views → Add view</strong></p>
    
    <h3>🔹 1. Conferences List View</h3>
    <p><strong>Machine name:</strong> <code>conferences</code></p>
    <p><strong>Setup Instructions:</strong></p>
    <ol>
      <li><strong>View basic information:</strong>
        <ul>
          <li>View name: "Conferences"</li>
          <li>Show: Content of type "Conference"</li>
          <li>Create a page: ✓ Checked</li>
          <li>Page title: "Conferences"</li>
          <li>Path: <code>conferences</code></li>
        </ul>
      </li>
      <li><strong>Add Fields:</strong>
        <ul>
          <li>Content: Title (linked to content)</li>
          <li>Content: Conference Dates</li>
          <li>Content: Status</li>
          <li>Content: Venue</li>
        </ul>
      </li>
      <li><strong>Configure Format:</strong> Table with sortable columns</li>
      <li><strong>Add Sort:</strong> Conference Dates (descending)</li>
      <li><strong>Add to Menu:</strong> Main navigation</li>
    </ol>
    
    <h3>🔹 2. Conference Speakers View</h3>
    <p><strong>Machine name:</strong> <code>conference_speakers</code></p>
    <p><strong>Setup Instructions:</strong></p>
    <ol>
      <li><strong>View basic information:</strong>
        <ul>
          <li>View name: "Conference Speakers"</li>
          <li>Show: Content of type "Conference Speaker"</li>
          <li>Create a page: ✓ Checked</li>
          <li>Page title: "Speakers"</li>
          <li>Path: <code>speakers</code></li>
        </ul>
      </li>
      <li><strong>Add Fields:</strong>
        <ul>
          <li>Content: Title (Speaker name)</li>
          <li>Content: Affiliation</li>
          <li>Content: Speaker Category</li>
          <li>Content: Conference (entity reference)</li>
          <li>Content: Speaker Photo (if added)</li>
        </ul>
      </li>
      <li><strong>Configure Format:</strong> Grid or Card layout</li>
      <li><strong>Add Contextual Filter:</strong> Conference ID (for speaker-per-conference display)</li>
    </ol>
    
    <h3>🔹 3. Conference Committee View</h3>
    <p><strong>Machine name:</strong> <code>conference_committee</code></p>
    <p><strong>Setup Instructions:</strong></p>
    <ol>
      <li><strong>View basic information:</strong>
        <ul>
          <li>View name: "Conference Committee"</li>
          <li>Show: Content of type "Conference Committee"</li>
          <li>Create a page: ✓ Checked</li>
          <li>Page title: "Committee"</li>
          <li>Path: <code>committee</code></li>
        </ul>
      </li>
      <li><strong>Add Fields:</strong>
        <ul>
          <li>Content: Title (Member name)</li>
          <li>Content: Committee Role</li>
          <li>Content: Affiliation</li>
          <li>Content: Email</li>
          <li>Content: Conference (entity reference)</li>
        </ul>
      </li>
      <li><strong>Configure Format:</strong> Table format</li>
      <li><strong>Add Sort:</strong> Committee Role weight</li>
    </ol>
    
    <h3>📱 Additional View Displays</h3>
    <p>For each view, consider adding:</p>
    <ul>
      <li><strong>Block Display:</strong> For homepage/sidebar widgets</li>
      <li><strong>REST Export:</strong> For API access</li>
      <li><strong>Attachment:</strong> For related content sections</li>
    </ul>
    
    <h3>🎨 Display Customization</h3>
    <ul>
      <li>Configure paging (10 items per page)</li>
      <li>Add exposed filters for search/filtering</li>
      <li>Style with CSS classes</li>
      <li>Add empty text for no results</li>
    </ul>
    
    <h3>✅ Verification</h3>
    <p>After creating views:</p>
    <ul>
      <li>✅ Visit each view URL to test</li>
      <li>✅ Verify fields display correctly</li>
      <li>✅ Test sorting and filtering</li>
      <li>✅ Check responsive design</li>
    </ul>
    ';
  }

  protected function getPermissionsContent() {
    return '<p>Configure user roles and permissions for conference management...</p>';
  }

  protected function getPermissionsActions() {
    return '<div class="action-buttons">
      <a href="/admin/people/roles" class="button button--primary">Manage Roles</a>
      <a href="/admin/people/permissions" class="button">Manage Permissions</a>
    </div>';
  }

  protected function getPermissionsDetailedContent() {
    return '
    <h2>Step 5: Set Permissions</h2>
    <p>Configure user roles and permissions through: <strong>People → Roles</strong> and <strong>People → Permissions</strong></p>
    
    <h3>🔹 1. Create Conference Manager Role</h3>
    <p>Go to <strong>People → Roles → Add role</strong></p>
    <ul>
      <li><strong>Role name:</strong> "Conference Manager"</li>
      <li><strong>Machine name:</strong> <code>conference_manager</code></li>
      <li><strong>Description:</strong> "Manages conference content and settings"</li>
    </ul>
    
    <h3>🔹 2. Configure Content Permissions</h3>
    <p>Go to <strong>People → Permissions</strong> and grant the following to <strong>Conference Manager</strong>:</p>
    
    <h4>Conference Content Type:</h4>
    <ul>
      <li>✅ <code>Conference: Create new content</code></li>
      <li>✅ <code>Conference: Edit own content</code></li>
      <li>✅ <code>Conference: Edit any content</code></li>
      <li>✅ <code>Conference: Delete own content</code></li>
      <li>✅ <code>Conference: Delete any content</code></li>
    </ul>
    
    <h4>Conference Speaker Content Type:</h4>
    <ul>
      <li>✅ <code>Conference Speaker: Create new content</code></li>
      <li>✅ <code>Conference Speaker: Edit own content</code></li>
      <li>✅ <code>Conference Speaker: Edit any content</code></li>
      <li>✅ <code>Conference Speaker: Delete own content</code></li>
      <li>✅ <code>Conference Speaker: Delete any content</code></li>
    </ul>
    
    <h4>Conference Committee Content Type:</h4>
    <ul>
      <li>✅ <code>Conference Committee: Create new content</code></li>
      <li>✅ <code>Conference Committee: Edit own content</code></li>
      <li>✅ <code>Conference Committee: Edit any content</code></li>
      <li>✅ <code>Conference Committee: Delete own content</code></li>
      <li>✅ <code>Conference Committee: Delete any content</code></li>
    </ul>
    
    <h3>🔹 3. Webform Permissions</h3>
    <h4>For Conference Manager Role:</h4>
    <ul>
      <li>✅ <code>Access webform overview</code></li>
      <li>✅ <code>Create webform</code></li>
      <li>✅ <code>Edit webform</code></li>
      <li>✅ <code>View webform submissions</code></li>
      <li>✅ <code>Edit webform submissions</code></li>
      <li>✅ <code>Delete webform submissions</code></li>
    </ul>
    
    <h4>For Anonymous/Authenticated Users:</h4>
    <ul>
      <li>✅ <code>Access webform</code> (for specific webforms)</li>
      <li>✅ Allow submission to registration forms</li>
    </ul>
    
    <h3>🔹 4. Taxonomy Permissions</h3>
    <h4>For Conference Manager Role:</h4>
    <ul>
      <li>✅ <code>Committee Roles: Create terms</code></li>
      <li>✅ <code>Committee Roles: Edit terms</code></li>
      <li>✅ <code>Committee Roles: Delete terms</code></li>
      <li>✅ <code>Speaker Category: Create terms</code></li>
      <li>✅ <code>Speaker Category: Edit terms</code></li>
      <li>✅ <code>Speaker Category: Delete terms</code></li>
    </ul>
    
    <h3>🔹 5. Views and Structure Permissions</h3>
    <h4>For Conference Manager Role:</h4>
    <ul>
      <li>✅ <code>Administer views</code></li>
      <li>✅ <code>Access administration pages</code></li>
      <li>✅ <code>View the administration theme</code></li>
      <li>✅ <code>Access content overview</code></li>
    </ul>
    
    <h3>🔹 6. File and Media Permissions</h3>
    <ul>
      <li>✅ <code>Create files</code></li>
      <li>✅ <code>Edit own files</code></li>
      <li>✅ <code>View files</code></li>
    </ul>
    
    <h3>👥 Role Assignment</h3>
    <p>Assign the Conference Manager role to appropriate users:</p>
    <ol>
      <li>Go to <strong>People → List</strong></li>
      <li>Edit user accounts</li>
      <li>Check <strong>"Conference Manager"</strong> role</li>
      <li>Save user account</li>
    </ol>
    
    <h3>✅ Verification</h3>
    <p>Test permissions by:</p>
    <ul>
      <li>✅ Log in as Conference Manager user</li>
      <li>✅ Test creating conference content</li>
      <li>✅ Test webform access and management</li>
      <li>✅ Verify taxonomy term management</li>
      <li>✅ Check view access permissions</li>
    </ul>
    ';
  }

  protected function getTestingContent() {
    return '<p>Test all system components to ensure everything works correctly...</p>';
  }

  protected function getTestingActions() {
    return '<div class="action-buttons">
      <a href="/admin/content" class="button button--primary">Test Content Creation</a>
      <a href="/admin/structure/webform" class="button">Test Webforms</a>
    </div>';
  }

  protected function getTestingDetailedContent() {
    return '
    <h2>Step 6: Test System</h2>
    <p>Thoroughly test all components to ensure the conference system works correctly.</p>
    
    <h3>🔹 1. Content Creation Testing</h3>
    <p><strong>Test Conference Creation:</strong></p>
    <ol>
      <li>Go to <strong>Content → Add content → Conference</strong></li>
      <li>Fill in all required fields:
        <ul>
          <li>Title: "Test Conference 2025"</li>
          <li>Conference Dates: Set future dates</li>
          <li>Status: "Planning"</li>
          <li>Venue: "Test Venue"</li>
          <li>Description: Add sample content</li>
        </ul>
      </li>
      <li>Save and verify the conference displays correctly</li>
    </ol>
    
    <p><strong>Test Speaker Creation:</strong></p>
    <ol>
      <li>Go to <strong>Content → Add content → Conference Speaker</strong></li>
      <li>Fill in required fields:
        <ul>
          <li>Title: "Dr. Jane Smith"</li>
          <li>Affiliation: "University of Technology"</li>
          <li>Email: "jane@university.edu"</li>
          <li>Speaker Category: Select from taxonomy</li>
          <li>Conference: Link to test conference</li>
        </ul>
      </li>
      <li>Save and verify speaker displays correctly</li>
    </ol>
    
    <p><strong>Test Committee Member Creation:</strong></p>
    <ol>
      <li>Go to <strong>Content → Add content → Conference Committee</strong></li>
      <li>Fill in required fields:
        <ul>
          <li>Title: "John Doe"</li>
          <li>Email: "john@organization.org"</li>
          <li>Affiliation: "Tech Institute"</li>
          <li>Committee Role: Select from taxonomy</li>
          <li>Conference: Link to test conference</li>
        </ul>
      </li>
      <li>Save and verify committee member displays correctly</li>
    </ol>
    
    <h3>🔹 2. Webform Testing</h3>
    <p><strong>Test Conference Registration Form:</strong></p>
    <ol>
      <li>Visit <code>/form/conference-registration</code></li>
      <li>Fill out the form completely</li>
      <li>Submit and verify confirmation message</li>
      <li>Check that email notifications are sent</li>
      <li>Verify submission appears in webform results</li>
    </ol>
    
    <p><strong>Test Speaker Registration Form:</strong></p>
    <ol>
      <li>Visit <code>/form/speaker-registration</code></li>
      <li>Complete all required fields</li>
      <li>Test file uploads if configured</li>
      <li>Submit and verify processing</li>
    </ol>
    
    <p><strong>Test Committee Application Form:</strong></p>
    <ol>
      <li>Visit <code>/form/committee-application</code></li>
      <li>Fill out application completely</li>
      <li>Submit and verify confirmation</li>
      <li>Check admin notifications</li>
    </ol>
    
    <h3>🔹 3. Views Testing</h3>
    <p><strong>Test Conference List:</strong></p>
    <ol>
      <li>Visit <code>/conferences</code></li>
      <li>Verify conferences display in table format</li>
      <li>Test sorting by different columns</li>
      <li>Check that links work correctly</li>
    </ol>
    
    <p><strong>Test Speakers View:</strong></p>
    <ol>
      <li>Visit <code>/speakers</code></li>
      <li>Verify speakers display with correct information</li>
      <li>Test filtering if configured</li>
      <li>Check entity reference links work</li>
    </ol>
    
    <p><strong>Test Committee View:</strong></p>
    <ol>
      <li>Visit <code>/committee</code></li>
      <li>Verify committee members display correctly</li>
      <li>Test role-based sorting</li>
      <li>Check contact information displays</li>
    </ol>
    
    <h3>🔹 4. Permission Testing</h3>
    <p><strong>Test Conference Manager Role:</strong></p>
    <ol>
      <li>Create a test user with Conference Manager role</li>
      <li>Log in as that user</li>
      <li>Test content creation permissions</li>
      <li>Test webform management access</li>
      <li>Verify taxonomy management works</li>
    </ol>
    
    <p><strong>Test Anonymous User Access:</strong></p>
    <ol>
      <li>Log out (anonymous user)</li>
      <li>Test webform access</li>
      <li>Test view access</li>
      <li>Verify content is viewable but not editable</li>
    </ol>
    
    <h3>🔹 5. Integration Testing</h3>
    <p><strong>Test Entity References:</strong></p>
    <ul>
      <li>Verify speakers link correctly to conferences</li>
      <li>Check committee members associate with conferences</li>
      <li>Test taxonomy term relationships</li>
    </ul>
    
    <p><strong>Test Email System:</strong></p>
    <ul>
      <li>Submit webforms and verify emails are sent</li>
      <li>Check email templates and formatting</li>
      <li>Test reply-to addresses work correctly</li>
    </ul>
    
    <h3>📱 Responsive Testing</h3>
    <ul>
      <li>Test on mobile devices</li>
      <li>Verify tablet display</li>
      <li>Check desktop functionality</li>
      <li>Test form submissions on all devices</li>
    </ul>
    
    <h3>✅ Final Verification Checklist</h3>
    <table class="testing-checklist">
      <thead>
        <tr><th>Component</th><th>Test</th><th>Status</th></tr>
      </thead>
      <tbody>
        <tr><td>Content Types</td><td>Create/Edit/Delete</td><td>⭕ Pending</td></tr>
        <tr><td>Taxonomies</td><td>Terms creation and assignment</td><td>⭕ Pending</td></tr>
        <tr><td>Webforms</td><td>Form submission and emails</td><td>⭕ Pending</td></tr>
        <tr><td>Views</td><td>Display and filtering</td><td>⭕ Pending</td></tr>
        <tr><td>Permissions</td><td>Role-based access</td><td>⭕ Pending</td></tr>
        <tr><td>Entity References</td><td>Cross-content linking</td><td>⭕ Pending</td></tr>
        <tr><td>Email System</td><td>Notifications and confirmations</td><td>⭕ Pending</td></tr>
        <tr><td>Responsive Design</td><td>Multi-device compatibility</td><td>⭕ Pending</td></tr>
      </tbody>
    </table>
    
    <p><strong>🎉 System is ready for production when all tests pass!</strong></p>
    ';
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

  protected function viewExists($view_id) {
    try {
      $view = $this->entityTypeManager()->getStorage('view')->load($view_id);
      return !empty($view);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  protected function roleExists($role_id) {
    try {
      $role = $this->entityTypeManager()->getStorage('user_role')->load($role_id);
      return !empty($role);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

}