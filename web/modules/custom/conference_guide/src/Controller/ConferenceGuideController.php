<?php

namespace Drupal\conference_guide\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Conference Guide Controller - Complete Documentation and Navigation Help.
 * 
 * This module is portable and can be copied to any conference project.
 * All documentation, guides, and navigation help is self-contained here.
 */
class ConferenceGuideController extends ControllerBase {

  /**
   * Overview page - Quick navigation and guide index.
   */
  public function overview() {
    $build = [];

    $build['#attached']['library'][] = 'conference_guide/guide';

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
            ' . Link::fromTextAndUrl('View Guide', Url::fromRoute('conference_guide.user_guide'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>⚙️ Setup Instructions</h3>
            <p>Step-by-step installation</p>
            ' . Link::fromTextAndUrl('View Setup', Url::fromRoute('conference_guide.setup'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>🧭 Navigation Help</h3>
            <p>Learn how to navigate</p>
            ' . Link::fromTextAndUrl('View Navigation', Url::fromRoute('conference_guide.navigation'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>✨ Features</h3>
            <p>Explore all features</p>
            ' . Link::fromTextAndUrl('View Features', Url::fromRoute('conference_guide.features'))->toString() . '
          </div>
          <div class="nav-card">
            <h3>🔧 Troubleshooting</h3>
            <p>Common issues & solutions</p>
            ' . Link::fromTextAndUrl('View Troubleshooting', Url::fromRoute('conference_guide.troubleshooting'))->toString() . '
          </div>
        </div>
      </div>',
    ];

    return $build;
  }

  /**
   * Complete User Guide with all documentation.
   */
  public function userGuide() {
    $build = [];

    $build['#attached']['library'][] = 'conference_guide/guide';

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 Conference Management System - User Guide</h1>
        <p>Complete setup and usage instructions for managing academic conferences</p>
      </div>',
    ];

    $build['container'] = ['#markup' => '<div class="guide-container">'];

    $build['toc'] = ['#markup' => $this->getTableOfContents()];

    $build['content'] = ['#markup' => $this->getCompleteGuide()];

    $build['container_close'] = ['#markup' => '</div>'];

    return $build;
  }

  /**
   * Generate Table of Contents.
   */
  protected function getTableOfContents() {
    return '<div class="guide-toc">
      <h2 title="Click to expand/collapse">📑 Table of Contents</h2>
      <ul class="toc-list">
        <li><a href="#overview">1. System Overview</a></li>
        <li><a href="#installation">2. Installation & Setup</a></li>
        <li><a href="#user-roles">3. User Roles & Permissions</a></li>
        <li><a href="#content-types">4. Content Types</a></li>
        <li><a href="#webforms">5. Webforms</a></li>
        <li><a href="#workflows">6. Conference Workflows</a></li>
        <li><a href="#dashboard">7. Dashboard Usage</a></li>
        <li><a href="#reports">8. Reports & Analytics</a></li>
        <li><a href="#troubleshooting">9. Troubleshooting</a></li>
      </ul>
    </div>';
  }

  /**
   * Get complete guide content.
   */
  protected function getCompleteGuide() {
    return '<div class="guide-content">' .
      $this->getOverviewSection() .
      $this->getInstallationSection() .
      $this->getUserRolesSection() .
      $this->getContentTypesSection() .
      $this->getWebformsSection() .
      $this->getWorkflowsSection() .
      $this->getDashboardSection() .
      $this->getReportsSection() .
      $this->getTroubleshootingSection() .
      '</div>';
  }

  /**
   * System Overview Section.
   */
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

  /**
   * Installation Section.
   */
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
      <h3>Installation Steps</h3>
      <ol>
        <li>Copy the <code>conference_system</code> module to <code>modules/custom/</code></li>
        <li>Enable the module: <code>drush en conference_system -y</code></li>
        <li>Copy the <code>conference_guide</code> module for documentation</li>
        <li>Enable the guide: <code>drush en conference_guide -y</code></li>
        <li>Clear cache: <code>drush cr</code></li>
        <li>Access dashboard at <code>/admin/content/conference</code></li>
      </ol>
    </section>';
  }

  /**
   * User Roles Section.
   */
  protected function getUserRolesSection() {
    return '<section id="user-roles" class="guide-section">
      <h2>👥 3. User Roles & Permissions</h2>
      <h3>Administrator</h3>
      <ul>
        <li>Full system access</li>
        <li>Configure content types and webforms</li>
        <li>Manage all conferences</li>
        <li>View reports and analytics</li>
      </ul>
      <h3>Conference Organizer</h3>
      <ul>
        <li>Create and manage conferences</li>
        <li>Review registrations and abstracts</li>
        <li>Manage speakers and sessions</li>
        <li>Generate reports</li>
      </ul>
      <h3>Registered User</h3>
      <ul>
        <li>Register for conferences</li>
        <li>Submit abstracts</li>
        <li>View personal dashboard</li>
        <li>Download certificates</li>
      </ul>
    </section>';
  }

  /**
   * Content Types Section.
   */
  protected function getContentTypesSection() {
    return '<section id="content-types" class="guide-section">
      <h2>📋 4. Content Types Configuration</h2>
      <h3>Conference Content Type</h3>
      <p>Main conference entity with:</p>
      <ul>
        <li>Title, Description, Dates</li>
        <li>Venue, Capacity</li>
        <li>Registration deadlines</li>
        <li>Abstract submission settings</li>
      </ul>
      <h3>Speaker Content Type</h3>
      <ul>
        <li>Name, Bio, Photo</li>
        <li>Affiliation, Expertise</li>
        <li>Contact information</li>
        <li>Session assignments</li>
      </ul>
      <h3>Session Content Type</h3>
      <ul>
        <li>Session title, description</li>
        <li>Time slot, venue</li>
        <li>Speaker(s)</li>
        <li>Session materials</li>
      </ul>
    </section>';
  }

  /**
   * Webforms Section.
   */
  protected function getWebformsSection() {
    return '<section id="webforms" class="guide-section">
      <h2>📝 5. Webform Setup</h2>
      <h3>Conference Registration Form</h3>
      <ul>
        <li>Personal information</li>
        <li>Affiliation details</li>
        <li>Registration category</li>
        <li>Payment information</li>
        <li>Special requirements</li>
      </ul>
      <h3>Abstract Submission Form</h3>
      <ul>
        <li>Title and abstract</li>
        <li>Authors and affiliations</li>
        <li>Keywords and category</li>
        <li>File uploads</li>
        <li>Presentation preferences</li>
      </ul>
    </section>';
  }

  /**
   * Workflows Section.
   */
  protected function getWorkflowsSection() {
    return '<section id="workflows" class="guide-section">
      <h2>🔄 6. Conference Workflows</h2>
      <h3>Registration Workflow</h3>
      <ol>
        <li>User registers via webform</li>
        <li>Admin reviews registration</li>
        <li>Approval/rejection notification</li>
        <li>Payment confirmation</li>
        <li>Certificate generation</li>
      </ol>
      <h3>Abstract Submission Workflow</h3>
      <ol>
        <li>Author submits abstract</li>
        <li>Reviewers assigned</li>
        <li>Peer review process</li>
        <li>Accept/reject decision</li>
        <li>Author notification</li>
        <li>Presentation scheduling</li>
      </ol>
    </section>';
  }

  /**
   * Dashboard Section.
   */
  protected function getDashboardSection() {
    return '<section id="dashboard" class="guide-section">
      <h2>📊 7. Dashboard Usage</h2>
      <h3>Admin Dashboard</h3>
      <p>Access at <code>/admin/content/conference</code></p>
      <ul>
        <li>Overview of all conferences</li>
        <li>Registration statistics</li>
        <li>Abstract submission status</li>
        <li>Quick actions menu</li>
      </ul>
      <h3>User Dashboard</h3>
      <ul>
        <li>My registrations</li>
        <li>My abstracts</li>
        <li>Conference schedule</li>
        <li>Downloads and certificates</li>
      </ul>
    </section>';
  }

  /**
   * Reports Section.
   */
  protected function getReportsSection() {
    return '<section id="reports" class="guide-section">
      <h2>📈 8. Reports & Analytics</h2>
      <h3>Available Reports</h3>
      <ul>
        <li>Registration summary</li>
        <li>Abstract statistics</li>
        <li>Payment tracking</li>
        <li>Attendance records</li>
        <li>Speaker schedule</li>
        <li>Participant list</li>
      </ul>
      <h3>Export Options</h3>
      <ul>
        <li>CSV export</li>
        <li>PDF reports</li>
        <li>Excel format</li>
        <li>Custom filters</li>
      </ul>
    </section>';
  }

  /**
   * Troubleshooting Section.
   */
  protected function getTroubleshootingSection() {
    return '<section id="troubleshooting" class="guide-section">
      <h2>🔧 9. Troubleshooting</h2>
      <h3>Common Issues</h3>
      <div class="troubleshooting-item">
        <h4>Registration Form Not Showing</h4>
        <p><strong>Solution:</strong> Check webform permissions and ensure the form is published.</p>
      </div>
      <div class="troubleshooting-item">
        <h4>Email Notifications Not Sending</h4>
        <p><strong>Solution:</strong> Verify email configuration in AVT Settings and test SMTP connection.</p>
      </div>
      <div class="troubleshooting-item">
        <h4>Abstract Submission Deadline Passed</h4>
        <p><strong>Solution:</strong> Extend deadline in conference configuration settings.</p>
      </div>
      <h3>Getting Help</h3>
      <ul>
        <li><strong>System Administrator:</strong> Contact your local IT support</li>
        <li><strong>Documentation:</strong> Refer to this user guide</li>
        <li><strong>Module Issues:</strong> Check module-specific documentation</li>
      </ul>
    </section>';
  }

  /**
   * Setup Instructions page.
   */
  public function setup() {
    $build = [];

    $build['#attached']['library'][] = 'conference_guide/guide';

    $build['content'] = [
      '#markup' => '<div class="guide-content">
        <h1>⚙️ Setup Instructions</h1>
        <p>Follow these steps to set up the Conference Management System:</p>
        
        <h2>1. Module Installation</h2>
        <pre><code>cd /path/to/drupal
drush en conference_system conference_guide -y
drush cr</code></pre>
        
        <h2>2. Configure Permissions</h2>
        <p>Navigate to <code>/admin/people/permissions</code> and set appropriate permissions for conference management roles.</p>
        
        <h2>3. Create Content Types</h2>
        <p>Use the Content Type Generator at <code>/admin/conference/content-types</code> to create required content types.</p>
        
        <h2>4. Set Up Webforms</h2>
        <p>Configure registration and abstract submission forms at <code>/admin/content/conference/webforms</code>.</p>
        
        <h2>5. Test the System</h2>
        <p>Access the dashboard at <code>/admin/content/conference</code> and verify all features are working.</p>
      </div>',
    ];

    return $build;
  }

  /**
   * Navigation Help page.
   */
  public function navigation() {
    $build = [];

    $build['#attached']['library'][] = 'conference_guide/guide';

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
          <li><code>/admin/content/conference</code> - Main Dashboard</li>
          <li><code>/admin/conference/guide</code> - User Guide</li>
          <li><code>/admin/content/conference/settings</code> - Settings</li>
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

    $build['#attached']['library'][] = 'conference_guide/guide';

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
          <li>Certificate generation</li>
        </ul>
        
        <h2>Advanced Features</h2>
        <ul>
          <li>Multi-conference support</li>
          <li>Role-based dashboards</li>
          <li>Email notifications via AVT Communication</li>
          <li>Reports and analytics</li>
          <li>Custom webform builder</li>
          <li>Mobile-responsive design</li>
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

    $build['#attached']['library'][] = 'conference_guide/guide';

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
        
        <h2>Getting More Help</h2>
        <ul>
          <li>Check the User Guide for detailed instructions</li>
          <li>Contact your system administrator</li>
          <li>Review Drupal watchdog logs: <code>drush watchdog:show</code></li>
        </ul>
      </div>',
    ];

    return $build;
  }

}
