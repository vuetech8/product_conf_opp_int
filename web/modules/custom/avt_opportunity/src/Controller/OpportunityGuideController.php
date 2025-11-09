<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Opportunity System user guide.
 */
class OpportunityGuideController extends ControllerBase {

  /**
   * Display the user guide.
   */
  public function userGuide() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="guide-header">
        <h1>📖 Government Opportunity Management System - User Guide</h1>
        <p>Complete setup and usage instructions for managing government job opportunities.</p>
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

    $build['#attached']['library'][] = 'avt_opportunity/user-guide';

    return $build;
  }

  /**
   * Display a specific guide section.
   */
  public function guideSection($section) {
    return $this->userGuide();
  }

  /**
   * Generate table of contents.
   */
  protected function getTableOfContents() {
    return '<div class="guide-toc">
      <h2>📑 Table of Contents</h2>
      <ul class="toc-list">
        <li><a href="#overview">1. System Overview</a></li>
        <li><a href="#content-types">2. Content Types Setup</a></li>
        <li><a href="#taxonomy">3. Taxonomy Configuration</a></li>
        <li><a href="#webforms">4. Webform Setup</a></li>
        <li><a href="#permissions">5. User Roles & Permissions</a></li>
        <li><a href="#configuration">6. System Configuration</a></li>
        <li><a href="#avt-communication">7. AVT Communication Setup</a></li>
        <li><a href="#avt-webform">8. Custom Webform System</a></li>
        <li><a href="#workflows">9. Application Workflows</a></li>
        <li><a href="#reports">10. Reports & Analytics</a></li>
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
        <p>The Government Opportunity Management System is designed for managing government job postings, internships, and career opportunities across various departments and ministries.</p>
        
        <div class="program-types">
          <div class="program-card">
            <h3>🏛️ Government Jobs</h3>
            <ul>
              <li>Permanent and temporary positions</li>
              <li>Multiple departments and sectors</li>
              <li>Structured application process</li>
              <li>Fixed application deadlines</li>
            </ul>
          </div>
          
          <div class="program-card">
            <h3>🎓 Internships & Fellowships</h3>
            <ul>
              <li>Student internship programs</li>
              <li>Research fellowships</li>
              <li>Project-based assignments</li>
              <li>Variable duration programs</li>
            </ul>
          </div>
          
          <div class="program-card">
            <h3>⚡ Contract Positions</h3>
            <ul>
              <li>Fixed-term contracts</li>
              <li>Project-specific hiring</li>
              <li>Specialized roles</li>
              <li>Flexible engagement terms</li>
            </ul>
          </div>
        </div>

        <h3>Key Features</h3>
        <ul>
          <li>✅ Department-wise organization</li>
          <li>✅ Category and sector classification</li>
          <li>✅ Application tracking and management</li>
          <li>✅ SMS and Email notifications</li>
          <li>✅ Document management</li>
          <li>✅ Reporting and analytics</li>
        </ul>
      </section>

      <section id="content-types" class="guide-section">
        <h2>🏗️ 2. Content Types Setup</h2>
        
        <h3>2.1 Opportunity Content Type</h3>
        <p><strong>Path:</strong> Structure → Content types → Add content type</p>
        
        <div class="config-block">
          <h4>Basic Configuration</h4>
          <ul>
            <li><strong>Name:</strong> Opportunity</li>
            <li><strong>Machine name:</strong> opportunity</li>
            <li><strong>Description:</strong> Government job opportunities, internships, and career postings</li>
          </ul>
        </div>

        <div class="fields-section">
          <h4>Required Fields</h4>
          
          <div class="field-item">
            <strong>Position Title</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 255 characters</li>
                <li>Required: Yes</li>
                <li>Example: "Senior Scientific Officer - Space Technology"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Department/Ministry</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 255 characters</li>
                <li>Required: Yes</li>
                <li>Example: "Department of Space", "Ministry of Defence"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Job Description</strong>
            <span class="field-type">Text (formatted, long)</span>
            <div class="field-config">
              <ul>
                <li>Format: Full HTML</li>
                <li>Required: Yes</li>
                <li>Widget: CKEditor text area</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Eligibility Criteria</strong>
            <span class="field-type">Text (formatted, long)</span>
            <div class="field-config">
              <ul>
                <li>Format: Full HTML</li>
                <li>Required: Yes</li>
                <li>Include: Educational qualifications, experience, age limits</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Position Type</strong>
            <span class="field-type">List (text)</span>
            <div class="field-config">
              <ul>
                <li>Values: permanent|Permanent, temporary|Temporary, contract|Contract, internship|Internship, fellowship|Fellowship</li>
                <li>Widget: Select list</li>
                <li>Required: Yes</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Location</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 255 characters</li>
                <li>Required: Yes</li>
                <li>Example: "Thiruvananthapuram, Kerala"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Pay Scale/Grade</strong>
            <span class="field-type">Text (plain, single line)</span>
            <div class="field-config">
              <ul>
                <li>Max Length: 100 characters</li>
                <li>Example: "Level 10 (Rs. 56,100 - 1,77,500)"</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Application Deadline</strong>
            <span class="field-type">Date</span>
            <div class="field-config">
              <ul>
                <li>Widget: HTML5 Date picker</li>
                <li>Required: Yes</li>
                <li>Validation: Future dates only</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Job Category</strong>
            <span class="field-type">Entity Reference (Taxonomy)</span>
            <div class="field-config">
              <ul>
                <li>Target: Government Sectors vocabulary</li>
                <li>Widget: Select list</li>
                <li>Required: Yes</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Number of Positions</strong>
            <span class="field-type">Number (integer)</span>
            <div class="field-config">
              <ul>
                <li>Min: 1, Max: 999</li>
                <li>Suffix: "positions"</li>
                <li>Default: 1</li>
              </ul>
            </div>
          </div>

          <div class="field-item">
            <strong>Contact Email</strong>
            <span class="field-type">Email</span>
            <div class="field-config">
              <ul>
                <li>Required: Yes</li>
                <li>For application queries and communications</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <section id="taxonomy" class="guide-section">
        <h2>🗂️ 3. Taxonomy Configuration</h2>
        
        <h3>3.1 Government Sectors Vocabulary</h3>
        <p><strong>Path:</strong> Structure → Taxonomy → Add vocabulary</p>
        
        <div class="config-block">
          <h4>Configuration</h4>
          <ul>
            <li><strong>Name:</strong> Government Sectors</li>
            <li><strong>Machine name:</strong> government_sectors</li>
            <li><strong>Description:</strong> Different government sectors and departments</li>
          </ul>
        </div>

        <div class="terms-list">
          <h4>Sample Terms</h4>
          <ul>
            <li>Space & Satellite Technology</li>
            <li>Defense & Security</li>
            <li>Education & Research</li>
            <li>Healthcare & Medical Services</li>
            <li>Administration & Governance</li>
            <li>Finance & Revenue</li>
            <li>Infrastructure & Development</li>
            <li>Science & Technology</li>
            <li>Legal & Judicial Services</li>
            <li>Information & Broadcasting</li>
          </ul>
        </div>

        <h3>3.2 Service Categories Vocabulary</h3>
        <div class="terms-list">
          <h4>Sample Terms</h4>
          <ul>
            <li>Administrative Service</li>
            <li>Technical Service</li>
            <li>Scientific Service</li>
            <li>Defense Service</li>
            <li>Judicial Service</li>
            <li>Educational Service</li>
            <li>Medical Service</li>
            <li>Engineering Service</li>
            <li>Research & Development</li>
            <li>Support & Allied Services</li>
          </ul>
        </div>

        <h3>3.3 Qualifications Vocabulary</h3>
        <div class="terms-list">
          <h4>Sample Terms</h4>
          <ul>
            <li>10+2 / Senior Secondary</li>
            <li>Diploma</li>
            <li>Graduate (B.A/B.Sc/B.Com)</li>
            <li>Post Graduate (M.A/M.Sc/M.Com)</li>
            <li>B.Tech/B.E</li>
            <li>M.Tech/M.E</li>
            <li>Ph.D</li>
            <li>Professional Qualifications (CA/CS/CMA)</li>
          </ul>
        </div>
      </section>

      <section id="webforms" class="guide-section">
        <h2>📝 4. Webform Setup</h2>
        
        <h3>4.1 Job Application Form</h3>
        <p><strong>Path:</strong> Structure → Webforms → Add webform</p>
        
        <div class="config-block">
          <h4>Basic Settings</h4>
          <ul>
            <li><strong>Title:</strong> Job Application Form</li>
            <li><strong>Machine name:</strong> job_application</li>
            <li><strong>Description:</strong> Standard application form for government opportunities</li>
          </ul>
        </div>

        <div class="form-structure">
          <h4>Form Structure</h4>
          
          <h5>Personal Information Section</h5>
          <ul>
            <li>Full Name (required)</li>
            <li>Email Address (required)</li>
            <li>Phone Number (required)</li>
            <li>Current Address (text area)</li>
            <li>Date of Birth (date)</li>
            <li>Gender (select list)</li>
          </ul>

          <h5>Professional Information Section</h5>
          <ul>
            <li>Current Position/Designation</li>
            <li>Years of Experience (number)</li>
            <li>Education Level (select list)</li>
            <li>Skills (checkboxes)</li>
            <li>Resume Upload (file, required, PDF only, 5MB max)</li>
            <li>Cover Letter (text area)</li>
            <li>Portfolio/LinkedIn URL</li>
          </ul>

          <h5>Application Specific Section</h5>
          <ul>
            <li>Position Applied For (entity reference to Opportunity)</li>
            <li>Expected Salary (text)</li>
            <li>Available Start Date (date)</li>
            <li>Willing to Relocate (yes/no)</li>
            <li>Additional Comments (text area)</li>
          </ul>
        </div>

        <h3>4.2 Candidate Registration Form</h3>
        <p>For job seekers to create their profile and receive notifications.</p>
      </section>

      <section id="permissions" class="guide-section">
        <h2>🔐 5. User Roles & Permissions</h2>
        
        <p><strong>Path:</strong> People → Roles → Add role</p>

        <div class="roles-table">
          <h3>5.1 Job Seeker Role</h3>
          <h4>Permissions:</h4>
          <ul>
            <li>✅ View published opportunity content</li>
            <li>✅ Submit job application webforms</li>
            <li>✅ Create and edit own user profile</li>
            <li>✅ View company/department profiles</li>
            <li>❌ Create or edit opportunities</li>
            <li>❌ Access admin sections</li>
          </ul>
        </div>

        <div class="roles-table">
          <h3>5.2 Employer Role</h3>
          <h4>Permissions:</h4>
          <ul>
            <li>✅ Create opportunity content</li>
            <li>✅ Edit own opportunity content</li>
            <li>✅ View job applications for own postings</li>
            <li>✅ Create and edit department profiles</li>
            <li>❌ View other employers\' applications</li>
            <li>❌ Access system configuration</li>
          </ul>
        </div>

        <div class="roles-table">
          <h3>5.3 HR Manager Role</h3>
          <h4>Permissions:</h4>
          <ul>
            <li>✅ Create, edit, delete all opportunities</li>
            <li>✅ View all job applications</li>
            <li>✅ Manage user accounts</li>
            <li>✅ Access reporting features</li>
            <li>✅ Moderate content</li>
            <li>❌ System configuration changes</li>
          </ul>
        </div>

        <div class="roles-table">
          <h3>5.4 Administrator Role</h3>
          <h4>Full system access including:</h4>
          <ul>
            <li>✅ All content operations</li>
            <li>✅ User management</li>
            <li>✅ System configuration</li>
            <li>✅ Module installation</li>
            <li>✅ Security settings</li>
            <li>✅ Database access</li>
          </ul>
        </div>
      </section>

      <section id="configuration" class="guide-section">
        <h2>⚙️ 6. System Configuration</h2>
        
        <h3>6.1 Email Notification Setup</h3>
        <p><strong>Path:</strong> Configuration → System → Site information</p>
        
        <div class="config-block">
          <h4>Notification Scenarios:</h4>
          <ul>
            <li><strong>Application Confirmation:</strong> Sent to applicants when they submit applications</li>
            <li><strong>New Application Alert:</strong> Sent to employers when applications are received</li>
            <li><strong>Application Status Update:</strong> Sent when application status changes</li>
            <li><strong>New Opportunity Alert:</strong> Sent to job seekers about new postings</li>
            <li><strong>Interview Scheduled:</strong> Send interview details to candidates</li>
            <li><strong>Selection/Rejection:</strong> Final decision notification</li>
          </ul>
        </div>

        <h3>6.2 Display Configuration</h3>
        <p><strong>Path:</strong> Structure → Views</p>
        
        <div class="config-block">
          <h4>Required Views:</h4>
          <ul>
            <li><strong>Opportunity Listing:</strong> Public page showing all active opportunities</li>
            <li><strong>Company Directory:</strong> List of government departments/ministries</li>
            <li><strong>My Applications:</strong> Candidate\'s application history</li>
            <li><strong>Application Management:</strong> HR view of all applications</li>
          </ul>
        </div>

        <h3>6.3 File Upload Settings</h3>
        <p><strong>Path:</strong> Configuration → Media → File system</p>
        
        <div class="config-block">
          <h4>Recommended Settings:</h4>
          <ul>
            <li><strong>Public file path:</strong> sites/default/files</li>
            <li><strong>Private file path:</strong> sites/default/private</li>
            <li><strong>Max upload size:</strong> 25MB</li>
            <li><strong>Allowed extensions:</strong> pdf, doc, docx (resumes/documents)</li>
          </ul>
        </div>
      </section>

      <section id="avt-communication" class="guide-section">
        <h2>📡 7. AVT Communication Setup</h2>
        
        <p>The AVT Communication module provides SMS and Email notification services.</p>
        <p><strong>Access:</strong> AVT Settings → Communication System</p>

        <h3>7.1 SMS API Configuration</h3>
        <p><strong>Path:</strong> AVT Settings → Communication System → SMS Configuration</p>
        
        <div class="config-block">
          <h4>BSNL SMS Gateway Settings:</h4>
          <ul>
            <li><strong>SMS Gateway URL:</strong> BSNL provided endpoint</li>
            <li><strong>Username:</strong> Your BSNL account username</li>
            <li><strong>Password:</strong> Your BSNL account password</li>
            <li><strong>Sender ID:</strong> 6-character approved sender ID</li>
            <li><strong>Priority:</strong> High/Normal/Low</li>
          </ul>
        </div>

        <h3>7.2 Email API Configuration</h3>
        <p><strong>Path:</strong> AVT Settings → Communication System → Email Configuration</p>
        
        <div class="config-block">
          <h4>Email Service Settings:</h4>
          <ul>
            <li><strong>SMTP Server:</strong> Your email server address</li>
            <li><strong>SMTP Port:</strong> 587 (TLS) or 465 (SSL)</li>
            <li><strong>From Email:</strong> noreply@yourdomain.gov.in</li>
            <li><strong>From Name:</strong> Government Opportunity Portal</li>
            <li><strong>Authentication:</strong> Username and password</li>
          </ul>
        </div>

        <h3>7.3 Testing Communications</h3>
        <p><strong>Path:</strong> AVT Settings → Communication System → API Testing</p>
        
        <div class="test-section">
          <h4>Before going live:</h4>
          <ul>
            <li>✅ Test SMS delivery to multiple numbers</li>
            <li>✅ Test email delivery and formatting</li>
            <li>✅ Verify sender ID/email appears correctly</li>
            <li>✅ Check delivery time and reliability</li>
            <li>✅ Test notification templates</li>
          </ul>
        </div>
      </section>

      <section id="avt-webform" class="guide-section">
        <h2>📝 8. Custom Webform System</h2>
        
        <p>The AVT Custom Webform module adds advanced features to standard webforms.</p>
        <p><strong>Access:</strong> AVT Settings → Custom Webform System</p>

        <h3>8.1 Reference Verification System</h3>
        <p>Enable reference checking for job applications:</p>
        
        <div class="config-block">
          <h4>Features:</h4>
          <ul>
            <li>Collect reference details from candidates</li>
            <li>Send verification requests to references via email</li>
            <li>Track reference responses and submissions</li>
            <li>Generate reference reports for HR review</li>
            <li>Automated follow-up reminders</li>
          </ul>
        </div>

        <h3>8.2 Document Management</h3>
        <p>Configure document upload and verification workflow:</p>
        
        <div class="config-block">
          <h4>Document Types:</h4>
          <ul>
            <li><strong>Resume/CV:</strong> Required, PDF format, 5MB max</li>
            <li><strong>Educational Certificates:</strong> Scanned copies, PDF/Image</li>
            <li><strong>Identity Proofs:</strong> Aadhar, PAN, etc.</li>
            <li><strong>Experience Letters:</strong> Previous employment proof</li>
            <li><strong>Caste/Category Certificates:</strong> For reservation benefits</li>
          </ul>
        </div>

        <h3>8.3 Communication Integration</h3>
        <p>Link webforms with the AVT Communication system:</p>
        
        <div class="config-block">
          <h4>Automated Notifications:</h4>
          <ul>
            <li>✅ Email confirmation on form submission</li>
            <li>✅ SMS notification for important updates</li>
            <li>✅ Reference verification emails</li>
            <li>✅ Status update notifications</li>
            <li>✅ Interview call letters via email</li>
          </ul>
        </div>
      </section>

      <section id="workflows" class="guide-section">
        <h2>�� 9. Application Workflows</h2>
        
        <h3>9.1 Standard Application Flow</h3>
        <div class="workflow-diagram">
          <div class="workflow-step">
            <strong>1. Application Submission</strong>
            <p>Candidate submits application via webform</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>2. Initial Screening</strong>
            <p>HR reviews applications for eligibility</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>3. Shortlisting</strong>
            <p>Qualified candidates are shortlisted</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>4. Interview Process</strong>
            <p>Shortlisted candidates are interviewed</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>5. Final Selection</strong>
            <p>Selected candidates receive offer letters</p>
            <span class="arrow">↓</span>
          </div>
          
          <div class="workflow-step">
            <strong>6. Onboarding</strong>
            <p>Joining formalities and documentation</p>
          </div>
        </div>

        <h3>9.2 Application Status Codes</h3>
        <div class="status-list">
          <ul>
            <li><span class="status-badge new">Submitted</span> - Application received</li>
            <li><span class="status-badge review">Under Review</span> - Being evaluated by HR</li>
            <li><span class="status-badge shortlist">Shortlisted</span> - Eligible for interview</li>
            <li><span class="status-badge interview">Interview Scheduled</span> - Interview date assigned</li>
            <li><span class="status-badge selected">Selected</span> - Offer letter issued</li>
            <li><span class="status-badge rejected">Rejected</span> - Not selected</li>
            <li><span class="status-badge withdrawn">Withdrawn</span> - Candidate withdrew</li>
          </ul>
        </div>
      </section>

      <section id="reports" class="guide-section">
        <h2>📊 10. Reports & Analytics</h2>
        
        <h3>10.1 Application Reports</h3>
        <p><strong>Path:</strong> Reports → Webform Results</p>
        
        <div class="report-types">
          <h4>Available Reports:</h4>
          <ul>
            <li><strong>Applications by Position:</strong> Count of applications per opportunity</li>
            <li><strong>Applications by Status:</strong> Distribution across workflow stages</li>
            <li><strong>Applications by Department:</strong> Department-wise statistics</li>
            <li><strong>Applications by Date Range:</strong> Time-based analysis</li>
            <li><strong>Candidate Demographics:</strong> Educational background, experience level</li>
          </ul>
        </div>

        <h3>10.2 Opportunity Reports</h3>
        <p><strong>Path:</strong> Content → Opportunity → Analytics</p>
        
        <div class="report-types">
          <h4>Metrics:</h4>
          <ul>
            <li>Total active opportunities</li>
            <li>Opportunities by department/ministry</li>
            <li>Application conversion rates</li>
            <li>Average time to fill positions</li>
            <li>Popular job categories</li>
          </ul>
        </div>

        <h3>10.3 Export Options</h3>
        <div class="export-options">
          <ul>
            <li>📄 Excel/CSV export for data analysis</li>
            <li>📑 PDF reports for presentations</li>
            <li>📧 Scheduled email reports</li>
            <li>📊 Dashboard widgets for quick views</li>
          </ul>
        </div>
      </section>

    </div>';
  }

}
