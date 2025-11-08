<?php

namespace Drupal\conference_system\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Controller for Conference Management System user guide.
 */
class ConferenceGuideController extends ControllerBase {

  /**
   * Display the comprehensive user guide.
   */
  public function userGuide() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 Conference Management System - User Guide</h1>
        <p>Complete setup and usage instructions for managing academic conferences.</p>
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

    $build['#attached']['library'][] = 'conference_system/guide';

    return $build;
  }

  /**
   * Generate table of contents.
   */
  protected function getTableOfContents() {
    return '<div class="guide-toc">
      <h2 title="Click to expand/collapse">📑 Table of Contents</h2>
      <ul class="toc-list">
        <li><a href="#overview">1. System Overview</a></li>
        <li><a href="#installation">2. Installation & Initial Setup</a></li>
        <li><a href="#user-roles">3. User Roles & Permissions</a></li>
        <li><a href="#content-types">4. Content Types Configuration</a></li>
        <li><a href="#webforms">5. Webform Setup</a></li>
        <li><a href="#workflows">6. Conference Workflows</a></li>
        <li><a href="#dashboard">7. Dashboard Usage</a></li>
        <li><a href="#reports">8. Reports & Analytics</a></li>
        <li><a href="#security">9. Security & Performance</a></li>
        <li><a href="#admin-tasks">10. Administrative Tasks</a></li>
        <li><a href="#user-workflows">11. User Workflows</a></li>
        <li><a href="#troubleshooting">12. Troubleshooting</a></li>
      </ul>
    </div>';
  }

  /**
   * Generate the main guide content.
   */
  protected function getGuideContent() {
    return '<div class="guide-content">' . $this->getOverviewSection() . $this->getInstallationSection() . $this->getUserRolesSection() . $this->getContentTypesSection() . $this->getWebformsSection() . $this->getDashboardsSection() . $this->getTroubleshootingSection() . '</div>';
  }

  protected function getOverviewSection() {
    return '<section id="overview" class="guide-section">
      <h2>🎯 1. System Overview</h2>
      <p>The Conference Management System handles academic conference organization with comprehensive features for:</p>
      <ul>
        <li><strong>Conference Management:</strong> Create and manage conference details, dates, venues</li>
        <li><strong>Speaker Management:</strong> Speaker profiles, sessions, and scheduling</li>
        <li><strong>Registration System:</strong> Attendee registration and payment processing</li>
        <li><strong>Abstract Submission:</strong> Research paper submission workflow</li>
        <li><strong>Committee Management:</strong> Organizing committee and roles</li>
        <li><strong>User Dashboards:</strong> Participant and administrative interfaces</li>
      </ul>
    </section>';
  }

  protected function getInstallationSection() {
    return '<section id="installation" class="guide-section">
      <h2>⚙️ 2. Installation & Initial Setup</h2>
      <h3>Prerequisites</h3>
      <ul>
        <li>✅ Drupal 10/11 installation</li>
        <li>✅ PHP 8.0+ with required extensions</li>
        <li>✅ MySQL/MariaDB database</li>
        <li>✅ Web server (Apache/Nginx)</li>
        <li>✅ Composer for dependency management</li>
      </ul>
      <h3>Required Modules</h3>
      <ul>
        <li><code>webform</code> - Form builder and submission handling</li>
        <li><code>views</code> - Content listing and filtering</li>
        <li><code>field</code> - Field API for content types</li>
        <li><code>taxonomy</code> - Classification and categorization</li>
        <li><code>user</code> - User management and permissions</li>
      </ul>
    </section>';
  }

  protected function getUserRolesSection() {
    return '<section id="user-roles" class="guide-section">
      <h2>👥 3. User Roles & Permissions</h2>
      <table>
        <thead>
          <tr><th>Role</th><th>Responsibilities</th><th>Access Level</th></tr>
        </thead>
        <tbody>
          <tr><td><strong>Administrator</strong></td><td>Complete system administration</td><td>All functions</td></tr>
          <tr><td><strong>Conference Manager</strong></td><td>Conference setup and management</td><td>Conference content management</td></tr>
          <tr><td><strong>Committee Member</strong></td><td>Review and coordination tasks</td><td>Limited administrative functions</td></tr>
          <tr><td><strong>Speaker</strong></td><td>Session and profile management</td><td>Own profile and session editing</td></tr>
          <tr><td><strong>Participant</strong></td><td>Registration and attendance</td><td>Registration forms and dashboard</td></tr>
        </tbody>
      </table>
    </section>';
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
        <a href="' . \Drupal\Core\Url::fromRoute('conference_system.user_guide')->toString() . '">← Back to User Guide</a>
      </nav>',
    ];

    $build['section'] = [
      '#markup' => '<h1>Conference Guide Section: ' . ucfirst($section) . '</h1>
        <p>This section is under development. Please refer to the main user guide for complete information.</p>',
    ];

    $build['#attached']['library'][] = 'conference_system/guide';

    return $build;
  }

}
