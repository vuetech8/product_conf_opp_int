<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Controller for Conference Management System user guide.
 */
class ConferenceGuideController extends ControllerBase {

  /**
   * Display the user guide.
   */
  public function userGuide()
  {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 AVT Conference Management System - User Guide</h1>
        <p>Complete setup and usage instructions for managing academic conferences.</p>
        <div class="quick-links">
          <a href="#quick-start" class="btn btn-primary">🚀 Quick Start</a>
          <a href="/admin/conference" class="btn btn-secondary">📊 Admin Dashboard</a>
          <a href="/organizer/conference-dashboard" class="btn btn-info">👨‍💼 Organizer Dashboard</a>
        </div>
      </div>',
    ];

    $build['container'] = [
      '#markup' => '<div class="guide-container">',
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

    $build['#attached']['library'][] = 'avt_conference/user-guide';

    return $build;
  }

  /**
   * Generate table of contents.
   */
  protected function getTableOfContents()
  {
    return '<div class="guide-toc">
      <h2>📑 Table of Contents</h2>
      <ul class="toc-list">
        <li><a href="#quick-start">🚀 Quick Start Guide</a></li>
        <li><a href="#overview">1. System Overview</a></li>
        <li><a href="#architecture">2. System Architecture</a></li>
        <li><a href="#user-roles">3. User Roles & Permissions</a></li>
        <li><a href="#single-webform">4. Single Webform Approach (RECOMMENDED)</a></li>
        <li><a href="#webform-structure">5. Webform Structure & Sections</a></li>
        <li><a href="#role-based-sections">6. Role-Based Approval Sections</a></li>
        <li><a href="#workflows">7. Multi-Stage Approval Workflows</a></li>
        <li><a href="#email-notifications">8. Email Notification System</a></li>
        <li><a href="#dashboards">9. Dashboard Usage by Role</a></li>
        <li><a href="#conference-listing">10. Conference Listing & Landing Pages</a></li>
        <li><a href="#production-deployment">11. Production Deployment</a></li>
        <li><a href="#troubleshooting">12. Troubleshooting</a></li>
        <li><a href="#faq">13. Frequently Asked Questions</a></li>
      </ul>
    </div>';
  }

  /**
   * Generate the main guide content.
   */
  protected function getGuideContent()
  {
    $markdown_file = DRUPAL_ROOT . '/../CONFERENCE_SETUP_GUIDE.md';
    
    // Check if markdown file exists
    if (file_exists($markdown_file)) {
      $content = file_get_contents($markdown_file);
      
      // Simple markdown to HTML conversion for display
      // Convert headers
      $content = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $content);
      $content = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $content);
      $content = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $content);
      
      // Convert lists
      $content = preg_replace('/^\- (.+)$/m', '<li>$1</li>', $content);
      
      // Convert bold
      $content = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $content);
      
      // Convert code blocks
      $content = preg_replace('/```bash\n(.+?)\n```/s', '<pre class="code-block"><code>$1</code></pre>', $content);
      $content = preg_replace('/```yaml\n(.+?)\n```/s', '<pre class="code-block"><code>$1</code></pre>', $content);
      $content = preg_replace('/```\n(.+?)\n```/s', '<pre class="code-block"><code>$1</code></pre>', $content);
      
      // Convert inline code
      $content = preg_replace('/`(.+?)`/', '<code>$1</code>', $content);
      
      // Convert paragraphs
      $content = preg_replace('/\n\n/', '</p><p>', $content);
      $content = '<div class="guide-content"><p>' . $content . '</p></div>';
      
      return $content;
    }
    
    // Fallback content if file doesn't exist
    return '<div class="guide-content">
      <section id="quick-start" class="guide-section">
        <h2>🚀 Quick Start Guide</h2>
        <p>Welcome to the AVT Conference Management System user guide. This system provides comprehensive tools for managing academic conferences.</p>
        
        <h3>For Administrators - Get Started in 5 Minutes</h3>
        <ol>
          <li><strong>Access Admin Dashboard:</strong> Navigate to <a href="/admin/conference">/admin/conference</a></li>
          <li><strong>Create First Conference:</strong> Go to Content → Add content → Conference</li>
          <li><strong>Review Webforms:</strong> Check webforms at <a href="/admin/structure/webform">/admin/structure/webform</a></li>
          <li><strong>Configure Email Handlers:</strong> Add email notifications to each webform</li>
          <li><strong>Test Workflows:</strong> Submit test forms and review approval process</li>
        </ol>
      </section>
      
      <section id="overview" class="guide-section">
        <h2>🎯 1. System Overview</h2>
        <p>The AVT Conference Management System includes:</p>
        <ul>
          <li><strong>Conference Registration</strong> - Online registration with verification</li>
          <li><strong>Abstract Submission</strong> - Multi-stage review process</li>
          <li><strong>Payment Management</strong> - Payment proof verification</li>
          <li><strong>Travel Assistance</strong> - Travel request approval</li>
          <li><strong>Role-Based Dashboards</strong> - Customized for each user role</li>
          <li><strong>Email Notifications</strong> - Automated via AVT Communication Service</li>
        </ul>
      </section>
      
      <section id="architecture" class="guide-section">
        <h2>🏗️ 2. System Architecture</h2>
        <h3>Core Components</h3>
        <ul>
          <li><strong>Content Types:</strong> Conference with 15+ fields</li>
          <li><strong>Webforms:</strong> conference_registration, abstract_submission, payment_proof, travel_request</li>
          <li><strong>Modules:</strong> avt_conference, avt_communication, webform, views</li>
        </ul>
      </section>
      
      <section id="user-roles" class="guide-section">
        <h2>👥 3. User Roles & Permissions</h2>
        <table>
          <thead>
            <tr>
              <th>Role</th>
              <th>Responsibilities</th>
              <th>Dashboard</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Administrator</td>
              <td>Complete system administration</td>
              <td>/admin/conference</td>
            </tr>
            <tr>
              <td>Organizer</td>
              <td>Conference organization, approvals</td>
              <td>/organizer/conference-dashboard</td>
            </tr>
            <tr>
              <td>Committee</td>
              <td>Registration verification</td>
              <td>/committee/conference-dashboard</td>
            </tr>
            <tr>
              <td>Reviewer</td>
              <td>Abstract review</td>
              <td>/reviewer/conference-dashboard</td>
            </tr>
            <tr>
              <td>Participant</td>
              <td>Attend, submit forms</td>
              <td>/participant/conference-dashboard</td>
            </tr>
          </tbody>
        </table>
      </section>
      
      <section id="single-webform" class="guide-section">
        <h2>📝 4. Single Webform Approach (RECOMMENDED)</h2>
        <p>The conference system uses a <strong>single webform approach</strong> with role-based sections:</p>
        <ul>
          <li>✅ <strong>Participant Section:</strong> Public submission fields</li>
          <li>✅ <strong>Review Section:</strong> Role-specific approval fields</li>
          <li>✅ <strong>Admin Section:</strong> Final processing</li>
        </ul>
        
        <h3>Benefits</h3>
        <ul>
          <li>Single source of truth - all data in one place</li>
          <li>Complete audit trail</li>
          <li>Field-level access control</li>
          <li>Simplified management</li>
          <li>Better user experience</li>
          <li>Easier reporting</li>
        </ul>
      </section>
      
      <section id="webform-structure" class="guide-section">
        <h2>🏗️ 5. Webform Structure & Sections</h2>
        
        <h3>5.1 Abstract Submission Webform</h3>
        <h4>Section 1: Author Information (All Users)</h4>
        <p>Fields: Presenting Author Name, Email, Affiliation, Co-authors</p>
        
        <h4>Section 2: Abstract Details (All Users)</h4>
        <p>Fields: Conference, Title, Abstract Text, Keywords, Type, File Upload</p>
        
        <h4>Section 3: Reviewer Assessment (Reviewers Only)</h4>
        <p><strong>🔒 Hidden from participants</strong></p>
        <p>Fields: review_status, reviewer_comments, quality_rating (1-5)</p>
        
        <h4>Section 4: Committee Decision (Committee/Organizer Only)</h4>
        <p><strong>🔒 Hidden from participants and reviewers</strong></p>
        <p>Fields: committee_status, committee_remarks, session_assignment</p>
        
        <h3>5.2 Conference Registration Webform</h3>
        <h4>Sections:</h4>
        <ul>
          <li>Participant Information (All Users)</li>
          <li>Committee Verification (Committee/Organizer)</li>
          <li>Payment Processing (Organizer/Admin)</li>
        </ul>
        
        <h3>5.3 Payment Proof Upload</h3>
        <h4>Sections:</h4>
        <ul>
          <li>Payment Information (All Users)</li>
          <li>Payment Verification (Organizer/Admin)</li>
        </ul>
        
        <h3>5.4 Travel Request</h3>
        <h4>Sections:</h4>
        <ul>
          <li>Travel Information (All Users)</li>
          <li>Travel Arrangements (Organizer/Admin)</li>
        </ul>
      </section>
      
      <section id="role-based-sections" class="guide-section">
        <h2>🔐 6. Role-Based Approval Sections</h2>
        
        <h3>How It Works</h3>
        <p>Each section has access properties:</p>
        <pre><code>\'#access_create_roles\': []  // Empty = no one can create
\'#access_update_roles\': [\'reviewer\', \'committee\', \'organizer\', \'administrator\']</code></pre>
        
        <h3>Testing</h3>
        <ol>
          <li>Login as participant - should NOT see reviewer/committee sections</li>
          <li>Login as reviewer - should see reviewer section only</li>
          <li>Login as committee - should see all internal sections</li>
        </ol>
      </section>
      
      <section id="workflows" class="guide-section">
        <h2>🔄 7. Multi-Stage Approval Workflows</h2>
        
        <h3>Abstract Submission Workflow</h3>
        <ol>
          <li>Participant Submits → Status: Submitted</li>
          <li>Reviewer Assessment → Status: Under Review</li>
          <li>Committee Decision → Status: Approved/Declined</li>
          <li>Author Notified → Status: Complete</li>
        </ol>
      </section>
      
      <section id="email-notifications" class="guide-section">
        <h2>📧 8. Email Notification System</h2>
        
        <h3>Configuration Steps</h3>
        <ol>
          <li>Go to Structure → Webforms → [Webform] → Handlers</li>
          <li>Click Add handler</li>
          <li>Select Conference Email Notifications</li>
          <li>Configure participant and organizer emails</li>
          <li>Save configuration</li>
        </ol>
        
        <h3>Testing</h3>
        <pre><code>lando drush watchdog:show --type=avt_communication</code></pre>
      </section>
      
      <section id="dashboards" class="guide-section">
        <h2>📊 9. Dashboard Usage by Role</h2>
        <ul>
          <li><strong>Admin:</strong> <a href="/admin/conference">/admin/conference</a></li>
          <li><strong>Organizer:</strong> <a href="/organizer/conference-dashboard">/organizer/conference-dashboard</a></li>
          <li><strong>Committee:</strong> <a href="/committee/conference-dashboard">/committee/conference-dashboard</a></li>
          <li><strong>Reviewer:</strong> <a href="/reviewer/conference-dashboard">/reviewer/conference-dashboard</a></li>
          <li><strong>Participant:</strong> <a href="/participant/conference-dashboard">/participant/conference-dashboard</a></li>
        </ul>
      </section>
      
      <section id="conference-listing" class="guide-section">
        <h2>🌐 10. Conference Listing & Landing Pages</h2>
        <p>Public conference listing available at <a href="/conferences">/conferences</a></p>
        <p>Create landing pages using Layout Builder with pre-built CSS/JS assets.</p>
      </section>
      
      <section id="production-deployment" class="guide-section">
        <h2>🚀 11. Production Deployment</h2>
        
        <h3>Pre-Launch Checklist</h3>
        <ul>
          <li>☐ Remove test users</li>
          <li>☐ Delete test conference</li>
          <li>☐ Review permissions</li>
          <li>☐ Configure email handlers</li>
          <li>☐ Test workflows</li>
          <li>☐ Enable caching</li>
        </ul>
        
        <h3>Quick Commands</h3>
        <pre><code>lando drush sql:dump > backup.sql
lando drush cr
lando drush pm:security</code></pre>
      </section>
      
      <section id="troubleshooting" class="guide-section">
        <h2>🔧 12. Troubleshooting</h2>
        
        <h3>Role-Based Sections Not Visible</h3>
        <ol>
          <li>Clear cache: <code>lando drush cr</code></li>
          <li>Verify user has correct role</li>
          <li>Check webform field access settings</li>
        </ol>
        
        <h3>Emails Not Sending</h3>
        <ol>
          <li>Check AVT Communication service status</li>
          <li>Test email API directly</li>
          <li>Check logs: <code>lando drush watchdog:show --type=avt_communication</code></li>
          <li>Verify handler is added to webform</li>
        </ol>
      </section>
      
      <section id="faq" class="guide-section">
        <h2>❓ 13. Frequently Asked Questions</h2>
        
        <h3>Q: Can participants see reviewer comments?</h3>
        <p><strong>A:</strong> No. Role-based access ensures participants only see their own sections.</p>
        
        <h3>Q: How do I add more reviewers?</h3>
        <p><strong>A:</strong> Go to People → Add user and assign the "reviewer" role.</p>
        
        <h3>Q: Can I customize email templates?</h3>
        <p><strong>A:</strong> Yes. Edit ConferenceEmailHandler.php methods.</p>
        
        <h3>Q: How do I export submission data?</h3>
        <p><strong>A:</strong> Go to Structure → Webforms → [Webform] → Results → Download.</p>
      </section>
      
      <section class="guide-footer">
        <h2>📞 Support & Contact</h2>
        <p>For additional assistance:</p>
        <ul>
          <li>Check system logs: <code>drush ws</code></li>
          <li>Review module documentation</li>
          <li>Contact system administrator</li>
        </ul>
        <p><strong>Complete documentation available in CONFERENCE_SETUP_GUIDE.md</strong></p>
      </section>
    </div>';
  }

  /**
   * Generate the main guide content.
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

  protected function getContentTypesSection() {
    return '<section id="content-types" class="guide-section">
      <h2>🏗️ 4. Content Types Configuration</h2>
      <h3>4.1 Conference Content Type (Machine name: conference)</h3>
      <p>Main content type for conference information:</p>
      <ul>
        <li><strong>Title</strong> - Conference name (built-in)</li>
        <li><strong>Body</strong> - Conference description (built-in)</li>
        <li><strong>Conference Dates</strong> (field_conference_dates) - Date range field</li>
        <li><strong>Conference Status</strong> (field_conference_status) - List (text)</li>
        <li><strong>Venue</strong> (field_venue) - Text (plain)</li>
        <li><strong>Conference Website</strong> (field_conference_website) - Link field</li>
        <li><strong>Registration Fee</strong> (field_registration_fee) - Number (decimal)</li>
        <li><strong>Registration Form</strong> (field_registration_form) - Entity reference to Webform</li>
        <li><strong>Abstract Submission Form</strong> (field_abstract_submission_form) - Entity reference to Webform</li>
        <li><strong>Travel Form</strong> (field_travel_form) - Entity reference to Webform</li>
      </ul>
      
      <h3>4.2 Conference Speaker Content Type (Machine name: conference_speaker)</h3>
      <p>For managing speaker information:</p>
      <ul>
        <li><strong>Title</strong> - Speaker name (built-in)</li>
        <li><strong>Body</strong> - Speaker biography (built-in)</li>
        <li><strong>Speaker Conference</strong> (field_speaker_conference) - Entity reference to Conference</li>
        <li><strong>Speaker Category</strong> (field_speaker_category) - Taxonomy reference</li>
        <li><strong>Session Title</strong> (field_session_title) - Text (plain)</li>
        <li><strong>Session DateTime</strong> (field_session_datetime) - Date with time</li>
        <li><strong>Speaker Photo</strong> (field_speaker_photo) - Image</li>
        <li><strong>Contact Email</strong> (field_contact_email) - Email</li>
        <li><strong>Organization</strong> (field_organization) - Text (plain)</li>
      </ul>
    </section>';
  }

  protected function getWebformsSection() {
    return '<section id="webforms" class="guide-section">
      <h2>📝 5. Webform Setup</h2>
      <h3>5.1 Conference Registration Form</h3>
      <ul>
        <li><strong>Machine Name:</strong> conference_registration</li>
        <li><strong>Title:</strong> Conference Registration</li>
        <li><strong>Description:</strong> Register for conference attendance</li>
      </ul>
      <h4>Required Form Elements:</h4>
      <ul>
        <li><strong>First Name</strong> (textfield, required)</li>
        <li><strong>Last Name</strong> (textfield, required)</li>
        <li><strong>Email Address</strong> (email, required)</li>
        <li><strong>Phone Number</strong> (tel)</li>
        <li><strong>Organization/Institution</strong> (textfield)</li>
        <li><strong>Academic Level</strong> (select: Student, Postdoc, Faculty, Industry)</li>
        <li><strong>Registration Type</strong> (radios: Regular, Student, Early Bird)</li>
      </ul>
      
      <h3>5.2 Abstract Submission Form</h3>
      <ul>
        <li><strong>Machine Name:</strong> abstract_submission</li>
        <li><strong>Title:</strong> Abstract Submission</li>
        <li><strong>Description:</strong> Submit your research abstract for review</li>
      </ul>
    </section>';
  }

  protected function getDashboardsSection() {
    return '<section id="dashboards" class="guide-section">
      <h2>📊 6. Dashboard Usage</h2>
      <h3>6.1 User Dashboard</h3>
      <p>The user dashboard provides participants with:</p>
      <ul>
        <li><strong>Registration Status:</strong> View current conference registrations</li>
        <li><strong>Available Conferences:</strong> Browse upcoming conferences</li>
        <li><strong>Quick Actions:</strong> Access to registration forms and profile management</li>
        <li><strong>Submission History:</strong> Track form submissions and status</li>
      </ul>
      <p><strong>Access URL:</strong> /dashboard - Main user dashboard</p>
      
      <h3>6.2 Administrative Dashboard</h3>
      <p>Conference managers have access to:</p>
      <ul>
        <li><strong>Conference Management:</strong> Create and edit conferences</li>
        <li><strong>Speaker Management:</strong> Add and organize speakers</li>
        <li><strong>Registration Oversight:</strong> View and manage registrations</li>
        <li><strong>System Statistics:</strong> Monitor system usage</li>
      </ul>
      <p><strong>Access URL:</strong> /admin/content/conference - Main admin dashboard</p>
    </section>';
  }

  protected function getTroubleshootingSection() {
    return '<section id="troubleshooting" class="guide-section">
      <h2>🔧 7. Troubleshooting</h2>
      
      <div class="issue-item">
        <h4>❌ Webforms not displaying properly</h4>
        <p><strong>Solutions:</strong></p>
        <ul>
          <li>Check webform permissions for anonymous/authenticated users</li>
          <li>Verify entity reference fields are properly configured</li>
          <li>Clear all caches (Configuration → Performance → Clear all caches)</li>
          <li>Check webform settings for access restrictions</li>
        </ul>
      </div>
      
      <div class="issue-item">
        <h4>❌ User dashboard access denied</h4>
        <p><strong>Solutions:</strong></p>
        <ul>
          <li>Verify user has "participant" role assigned</li>
          <li>Check route permissions in routing.yml file</li>
          <li>Confirm user_management module is enabled</li>
          <li>Review user role permissions for content access</li>
        </ul>
      </div>
      
      <div class="issue-item">
        <h4>❌ Email notifications not sending</h4>
        <p><strong>Solutions:</strong></p>
        <ul>
          <li>Check site email configuration (Basic site settings)</li>
          <li>Verify webform email handler settings</li>
          <li>Test with a known working email address</li>
          <li>Check server mail configuration</li>
        </ul>
      </div>
      
      <h3>🆘 Getting Help</h3>
      <p>If you need additional support:</p>
      <ul>
        <li><strong>System Administrator:</strong> Contact your local IT support</li>
        <li><strong>Documentation:</strong> Refer to Drupal.org documentation</li>
        <li><strong>Community:</strong> Drupal community forums and Stack Overflow</li>
        <li><strong>Module Issues:</strong> Check module-specific documentation</li>
      </ul>
    </section>';
  }

  /**
   * Display a specific guide section.
   */
  public function guideSection($section) {
    $build = [];
    
    $build['breadcrumb'] = [
      '#markup' => '<nav class="breadcrumb">
        <a href="' . \Drupal\Core\Url::fromRoute('avt_conference.user_guide')->toString() . '">← Back to User Guide</a>
      </nav>',
    ];

    $build['section'] = [
      '#markup' => '<h1>Conference Guide Section: ' . ucfirst($section) . '</h1>
        <p>This section is under development. Please refer to the main user guide for complete information.</p>',
    ];

    $build['#attached']['library'][] = 'avt_conference/guide';

    return $build;
  }

  /**
   * Overview page - Quick navigation and guide index.
   */
  public function overview() {
    $build = [];

    $build['#attached']['library'][] = 'avt_conference/guide';

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📚 Conference Management System - Documentation</h1>
        <p>Complete guide, setup instructions, and navigation help</p>
      </div>',
    ];

    $build['quick_nav'] = [
      '#markup' => '<div class="guide-quick-nav">
        <h2>🎯 Quick Navigation</h2>
        <div class="nav-cards">
          <div class="nav-card">
            <h3>📖 User Guide</h3>
            <p>Complete system documentation</p>
            ' . \Drupal\Core\Link::fromTextAndUrl('View Guide', \Drupal\Core\Url::fromRoute('avt_conference.user_guide'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>⚙️ Setup Instructions</h3>
            <p>Step-by-step installation</p>
            ' . \Drupal\Core\Link::fromTextAndUrl('View Setup', \Drupal\Core\Url::fromRoute('avt_conference.guide_setup'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>🧭 Navigation Help</h3>
            <p>Learn how to navigate</p>
            ' . \Drupal\Core\Link::fromTextAndUrl('View Navigation', \Drupal\Core\Url::fromRoute('avt_conference.guide_navigation'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>✨ Features</h3>
            <p>Explore all features</p>
            ' . \Drupal\Core\Link::fromTextAndUrl('View Features', \Drupal\Core\Url::fromRoute('avt_conference.guide_features'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>🔧 Troubleshooting</h3>
            <p>Common issues & solutions</p>
            ' . \Drupal\Core\Link::fromTextAndUrl('View Troubleshooting', \Drupal\Core\Url::fromRoute('avt_conference.guide_troubleshooting'))->toString() . '
          </div>
        </div>
      </div>',
    ];

    return $build;
  }

  /**
   * Setup Instructions page.
   */
  public function setup() {
    $build = [];

    $build['#attached']['library'][] = 'avt_conference/guide';

    $build['content'] = [
      '#markup' => '<div class="guide-content">
        <h1>⚙️ Setup Instructions</h1>
        <p>Follow these steps to set up the Conference Management System:</p>
        
        <h2>1. Module Installation</h2>
        <pre><code>cd /path/to/drupal
drush en avt_conference -y
drush cr</code></pre>
        
        <h2>2. Configure Permissions</h2>
        <p>Navigate to <code>/admin/people/permissions</code> and set appropriate permissions for conference management roles.</p>
        
        <h2>3. Create Content Types</h2>
        <p>Use the Content Type Generator at <code>/admin/conference/content-types</code> to create required content types.</p>
        
        <h2>4. Set Up Webforms</h2>
        <p>Configure registration and abstract submission forms at <code>/admin/conference/webforms</code>.</p>
        
        <h2>5. Test the System</h2>
        <p>Access the dashboard at <code>/admin/conference</code> and verify all features are working.</p>
      </div>',
    ];

    return $build;
  }

  /**
   * Navigation Help page.
   */
  public function navigation() {
    $build = [];

    $build['#attached']['library'][] = 'avt_conference/guide';

    $build['content'] = [
      '#markup' => '<div class="guide-content">
        <h1>🧭 Navigation Help</h1>
        <p>Learn how to navigate the Conference Management System:</p>
        
        <h2>Main Menu Structure</h2>
        <ul>
          <li><strong>🎓 Conference Management</strong> - Main section
            <ul>
              <li>📖 User Guide - This documentation</li>
              <li>📋 Content Types - Content type generator</li>
              <li>📄 Webforms - Webform configuration</li>
              <li>🚀 AVT Settings - System settings</li>
            </ul>
          </li>
        </ul>
        
        <h2>Quick Access URLs</h2>
        <ul>
          <li><code>/admin/conference</code> - Main Dashboard</li>
          <li><code>/admin/conference/guide</code> - User Guide</li>
          <li><code>/organizer/conference-dashboard</code> - Organizer Dashboard</li>
          <li><code>/committee/conference-dashboard</code> - Committee Dashboard</li>
          <li><code>/reviewer/conference-dashboard</code> - Reviewer Dashboard</li>
          <li><code>/participant/conference-dashboard</code> - Participant Dashboard</li>
        </ul>
      </div>',
    ];

    return $build;
  }

  /**
   * Features Overview page.
   */
  public function features() {
    $build = [];

    $build['#attached']['library'][] = 'avt_conference/guide';

    $build['content'] = [
      '#markup' => '<div class="guide-content">
        <h1>✨ Features Overview</h1>
        <p>Explore all features of the Conference Management System:</p>
        
        <h2>Core Features</h2>
        <ul>
          <li>Conference creation and management</li>
          <li>Speaker and session management</li>
          <li>Online registration system</li>
          <li>Abstract submission workflow</li>
          <li>Payment integration</li>
          <li>Multi-stage approval workflows</li>
        </ul>
        
        <h2>Advanced Features</h2>
        <ul>
          <li>Multi-conference support</li>
          <li>Role-based dashboards for different user types</li>
          <li>Email notifications via AVT Communication</li>
          <li>Reports and analytics</li>
          <li>Custom webform builder</li>
          <li>Role-based field access control</li>
          <li>Single webform approach for simplified management</li>
          <li>Mobile-responsive design</li>
        </ul>
        
        <h2>Dashboard Features</h2>
        <ul>
          <li><strong>Admin Dashboard:</strong> Complete system overview and management</li>
          <li><strong>Organizer Dashboard:</strong> Conference organization and approvals</li>
          <li><strong>Committee Dashboard:</strong> Registration verification</li>
          <li><strong>Reviewer Dashboard:</strong> Abstract review and assessment</li>
          <li><strong>Participant Dashboard:</strong> Personal registrations and submissions</li>
        </ul>
      </div>',
    ];

    return $build;
  }

  /**
   * Troubleshooting page.
   */
  public function troubleshooting() {
    $build = [];

    $build['#attached']['library'][] = 'avt_conference/guide';

    $build['content'] = [
      '#markup' => '<div class="guide-content">
        <h1>🔧 Troubleshooting</h1>
        <p>Common issues and their solutions:</p>
        
        <h2>Installation Issues</h2>
        <div class="troubleshooting-item">
          <h3>Module Won\'t Enable</h3>
          <p><strong>Cause:</strong> Missing dependencies</p>
          <p><strong>Solution:</strong> Run <code>composer install</code> and check dependencies</p>
        </div>
        
        <h2>Permission Issues</h2>
        <div class="troubleshooting-item">
          <h3>Users Can\'t Access Features</h3>
          <p><strong>Cause:</strong> Insufficient permissions</p>
          <p><strong>Solution:</strong> Configure permissions at <code>/admin/people/permissions</code></p>
        </div>
        
        <h2>Form Issues</h2>
        <div class="troubleshooting-item">
          <h3>Webform Not Submitting</h3>
          <p><strong>Cause:</strong> Form configuration or validation errors</p>
          <p><strong>Solution:</strong> Check webform settings and field validations</p>
        </div>
        
        <div class="troubleshooting-item">
          <h3>Role-Based Sections Not Visible</h3>
          <p><strong>Cause:</strong> User doesn\'t have correct role or field access not configured</p>
          <p><strong>Solution:</strong> 
            <ol>
              <li>Verify user has correct role (reviewer, committee, organizer)</li>
              <li>Check webform field access settings</li>
              <li>Clear cache: <code>drush cr</code></li>
            </ol>
          </p>
        </div>
        
        <h2>Email Issues</h2>
        <div class="troubleshooting-item">
          <h3>Email Notifications Not Sending</h3>
          <p><strong>Cause:</strong> AVT Communication service not configured or handler not added</p>
          <p><strong>Solution:</strong>
            <ol>
              <li>Check AVT Communication service status</li>
              <li>Verify email handler is added to webform</li>
              <li>Test email API directly</li>
              <li>Check logs: <code>drush watchdog:show --type=avt_communication</code></li>
            </ol>
          </p>
        </div>
        
        <h2>Dashboard Issues</h2>
        <div class="troubleshooting-item">
          <h3>Dashboard Access Denied</h3>
          <p><strong>Cause:</strong> User doesn\'t have required role or permission</p>
          <p><strong>Solution:</strong>
            <ul>
              <li>Verify user has appropriate role (organizer, committee, reviewer, participant)</li>
              <li>Check permissions at <code>/admin/people/permissions</code></li>
              <li>Ensure user is logged in</li>
            </ul>
          </p>
        </div>
        
        <h2>Getting More Help</h2>
        <ul>
          <li>Check the User Guide for detailed instructions</li>
          <li>Contact your system administrator</li>
          <li>Review Drupal watchdog logs: <code>drush watchdog:show</code></li>
          <li>Check module README files for specific features</li>
        </ul>
      </div>',
    ];

    return $build;
  }

}
