<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Internship System user guide.
 */
class InternshipGuideController extends ControllerBase {

  /**
   * Display the user guide.
   */
  public function userGuide() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 AVT Internship Management System - User Guide</h1>
        <p>Complete setup and usage instructions for managing internship programs.</p>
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

    $build['#attached']['library'][] = 'avt_internship/user-guide';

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
        <li><a href="#workflows">6. Application Workflows</a></li>
        <li><a href="#notifications">7. Email & SMS Notifications</a></li>
        <li><a href="#dashboards">8. Dashboard Usage</a></li>
        <li><a href="#reports">9. Reports & Analytics</a></li>
        <li><a href="#troubleshooting">10. Troubleshooting</a></li>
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
        <p>The AVT Internship Management System handles three distinct internship programs:</p>
        
        <div class="program-types">
          <div class="program-card">
            <h3>☀️ Summer Internships</h3>
            <ul>
              <li>Faculty create specific research topics</li>
              <li>Students apply with preferences</li>
              <li>Structured 6-8 week programs</li>
              <li>Fixed application deadlines</li>
            </ul>
          </div>
          
          <div class="program-card">
            <h3>🔄 Year Round Internships</h3>
            <ul>
              <li>Continuous application process</li>
              <li>Direct faculty approval workflow</li>
              <li>Flexible duration (2-6 months)</li>
              <li>Project-based assignments</li>
            </ul>
          </div>
          
          <div class="program-card">
            <h3>🎓 Ph.D. Visiting Students</h3>
            <ul>
              <li>International/domestic Ph.D. students</li>
              <li>Supervisor recommendation required</li>
              <li>Research collaboration focus</li>
              <li>Extended duration programs</li>
            </ul>
          </div>
        </div>
      </section>

      <section id="installation" class="guide-section">
        <h2>⚙️ 2. Installation & Initial Setup</h2>
        
        <h3>2.1 Prerequisites</h3>
        <div class="code-block">
          <code>
# Install required modules
composer require drupal/webform drupal/entity_print drupal/token drupal/smtp

# Enable AVT Communication module (for notifications)
drush en avt_communication -y

# Enable AVT Internship module
drush en avt_internship -y
          </code>
        </div>

        <h3>2.2 Initial Configuration</h3>
        <p>Navigate to: <strong>Administration → Configuration → System → AVT Settings → Internship Settings</strong></p>
        
        <div class="config-checklist">
          <h4>✅ Configuration Checklist:</h4>
          <ul>
            <li>Set system email address</li>
            <li>Configure file upload limits</li>
            <li>Set application deadlines</li>
            <li>Enable notification preferences</li>
            <li>Configure security settings</li>
          </ul>
        </div>
      </section>

      <section id="user-roles" class="guide-section">
        <h2>👥 3. User Roles & Permissions</h2>
        
        <div class="roles-table">
          <table>
            <thead>
              <tr>
                <th>Role</th>
                <th>Responsibilities</th>
                <th>Access Level</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>Super User</strong></td>
                <td>Complete system administration</td>
                <td>All functions</td>
              </tr>
              <tr>
                <td><strong>Dean SA</strong></td>
                <td>Final approvals, offer letters</td>
                <td>High-level oversight</td>
              </tr>
              <tr>
                <td><strong>Coordinator</strong></td>
                <td>Program coordination</td>
                <td>Administrative functions</td>
              </tr>
              <tr>
                <td><strong>Faculty</strong></td>
                <td>Application review, supervision</td>
                <td>Academic oversight</td>
              </tr>
              <tr>
                <td><strong>Candidate</strong></td>
                <td>Application submission</td>
                <td>Student portal access</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section id="content-types" class="guide-section">
        <h2>🏗️ 4. Content Types Configuration</h2>
        
        <p>The system automatically creates required content types:</p>
        
        <h3>4.1 Internship Topic</h3>
        <p>For Summer internship faculty topics</p>
        <ul>
          <li><strong>Machine Name:</strong> internship_topic</li>
          <li><strong>Purpose:</strong> Faculty-defined research projects</li>
          <li><strong>Key Fields:</strong> Title, Description, Faculty, Department, Prerequisites</li>
        </ul>

        <h3>4.2 Internship Application</h3>
        <p>Student applications for all program types</p>
        <ul>
          <li><strong>Machine Name:</strong> internship_application</li>
          <li><strong>Purpose:</strong> Centralized application management</li>
          <li><strong>Key Fields:</strong> Type, Candidate, Status, Documents, Dates</li>
        </ul>

        <h3>4.3 Supervisor Recommendation</h3>
        <p>External supervisor recommendations for Ph.D. programs</p>
        <ul>
          <li><strong>Machine Name:</strong> supervisor_recommendation</li>
          <li><strong>Purpose:</strong> Secure recommendation collection</li>
          <li><strong>Key Fields:</strong> Supervisor details, Recommendation content, Status</li>
        </ul>
      </section>

      <section id="webforms" class="guide-section">
        <h2>📝 5. Webform Setup</h2>
        
        <p>Create application forms for each internship type:</p>
        
        <h3>5.1 Summer Internship Form</h3>
        <div class="form-setup">
          <p><strong>Machine Name:</strong> summer_internship_application</p>
          <p><strong>Required Sections:</strong></p>
          <ul>
            <li>Personal Information</li>
            <li>Academic Details</li>
            <li>Topic Preferences</li>
            <li>Document Uploads</li>
          </ul>
        </div>

        <h3>5.2 Year Round Form</h3>
        <div class="form-setup">
          <p><strong>Machine Name:</strong> year_round_internship_application</p>
          <p><strong>Key Differences:</strong></p>
          <ul>
            <li>Faculty preference instead of topics</li>
            <li>Flexible start dates</li>
            <li>Duration preferences</li>
            <li>Research area description</li>
          </ul>
        </div>

        <h3>5.3 Ph.D. Visiting Student Form</h3>
        <div class="form-setup">
          <p><strong>Machine Name:</strong> phd_visiting_application</p>
          <p><strong>Additional Requirements:</strong></p>
          <ul>
            <li>Current Ph.D. program details</li>
            <li>Thesis supervisor information</li>
            <li>Research proposal</li>
            <li>Progress reports</li>
          </ul>
        </div>
      </section>

      <section id="workflows" class="guide-section">
        <h2>🔄 6. Application Workflows</h2>
        
        <h3>6.1 Workflow States</h3>
        <div class="workflow-states">
          <div class="state-flow">
            <div class="state">Submitted</div>
            <div class="arrow">→</div>
            <div class="state">Under Review</div>
            <div class="arrow">→</div>
            <div class="state">Selected/Rejected</div>
            <div class="arrow">→</div>
            <div class="state">Offer Sent</div>
            <div class="arrow">→</div>
            <div class="state">Joined</div>
            <div class="arrow">→</div>
            <div class="state">Completed</div>
          </div>
        </div>

        <h3>6.2 Role-based Transitions</h3>
        <ul>
          <li><strong>Faculty:</strong> Review → Select/Reject</li>
          <li><strong>Dean SA:</strong> Send offers, Approve joining</li>
          <li><strong>Coordinator:</strong> Monitor progress, Generate reports</li>
        </ul>
      </section>

      <section id="notifications" class="guide-section">
        <h2>📧 7. Email & SMS Notifications</h2>
        
        <h3>7.1 Automatic Notifications</h3>
        <ul>
          <li><strong>Application Confirmation:</strong> Sent to students upon submission</li>
          <li><strong>Faculty Alerts:</strong> New applications require review</li>
          <li><strong>Status Updates:</strong> Selection/rejection notifications</li>
          <li><strong>Offer Letters:</strong> Formal program offers</li>
          <li><strong>Supervisor Requests:</strong> Ph.D. recommendation links</li>
        </ul>

        <h3>7.2 SMS Integration</h3>
        <p>Critical notifications via BSNL SMS API:</p>
        <ul>
          <li>Application status changes</li>
          <li>Deadline reminders</li>
          <li>OTP verification for joining</li>
        </ul>
      </section>

      <section id="dashboards" class="guide-section">
        <h2>📊 8. Dashboard Usage</h2>
        
        <h3>8.1 Faculty Dashboard</h3>
        <p><strong>URL:</strong> /faculty/internship-dashboard</p>
        <ul>
          <li>Pending application reviews</li>
          <li>Current supervised students</li>
          <li>Topic management (Summer)</li>
          <li>Progress tracking tools</li>
        </ul>

        <h3>8.2 Admin Dashboard</h3>
        <p><strong>URL:</strong> /admin/internship</p>
        <ul>
          <li>System-wide statistics</li>
          <li>User management</li>
          <li>Configuration settings</li>
          <li>Report generation</li>
        </ul>

        <h3>8.3 Student Dashboard</h3>
        <p><strong>URL:</strong> /internship/my-applications</p>
        <ul>
          <li>Application status tracking</li>
          <li>Document uploads</li>
          <li>Communication tools</li>
          <li>Offer management</li>
        </ul>
      </section>

      <section id="reports" class="guide-section">
        <h2>📈 9. Reports & Analytics</h2>
        
        <h3>9.1 Available Reports</h3>
        <ul>
          <li><strong>Application Statistics:</strong> Program-wise application counts</li>
          <li><strong>Faculty Workload:</strong> Supervision and review metrics</li>
          <li><strong>Completion Rates:</strong> Success and dropout analysis</li>
          <li><strong>Department Analytics:</strong> Department-wise performance</li>
        </ul>

        <h3>9.2 Export Options</h3>
        <ul>
          <li>CSV exports for external analysis</li>
          <li>PDF reports for presentations</li>
          <li>Excel formats for detailed processing</li>
        </ul>
      </section>

      <section id="troubleshooting" class="guide-section">
        <h2>🔧 10. Troubleshooting</h2>
        
        <h3>10.1 Common Issues</h3>
        
        <div class="issue-card">
          <h4>❌ Email notifications not working</h4>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Check AVT Communication module settings</li>
            <li>Verify SMTP configuration</li>
            <li>Review email queue status</li>
            <li>Check server email limits</li>
          </ul>
        </div>

        <div class="issue-card">
          <h4>❌ File uploads failing</h4>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Check PHP upload_max_filesize setting</li>
            <li>Verify Drupal file upload limits</li>
            <li>Check directory permissions</li>
            <li>Review allowed file extensions</li>
          </ul>
        </div>

        <div class="issue-card">
          <h4>❌ Controller not callable errors</h4>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Clear all caches: <code>drush cr</code></li>
            <li>Check controller class syntax</li>
            <li>Verify routing.yml configuration</li>
            <li>Ensure proper namespace declarations</li>
          </ul>
        </div>

        <h3>10.2 Performance Optimization</h3>
        <ul>
          <li>Enable Drupal caching for better performance</li>
          <li>Optimize database queries with proper indexing</li>
          <li>Use email queuing for bulk notifications</li>
          <li>Regular cleanup of temporary files</li>
        </ul>
      </section>

      <section class="guide-footer">
        <h2>📞 Support & Contact</h2>
        <p>For additional assistance:</p>
        <ul>
          <li>Check system logs: <code>drush ws</code></li>
          <li>Review module documentation</li>
          <li>Contact system administrator</li>
          <li>Submit issues to development team</li>
        </ul>
      </section>
      
    </div>';
  }

}