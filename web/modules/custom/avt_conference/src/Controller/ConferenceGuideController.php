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
        <li><a href="#webform-management">6. Webform Management & Conference Assignment</a>
          <ul>
            <li><a href="#webform-assignment-methods">6.1 Two Methods of Assignment</a></li>
            <li><a href="#webform-filtering">6.2 Webform Filtering by Conference</a></li>
            <li><a href="#webform-uniqueness">6.3 Uniqueness Validation</a></li>
            <li><a href="#webform-future-forms">6.4 Adding New Form Types</a></li>
          </ul>
        </li>
        <li><a href="#conference-admin-features">7. Conference Admin Dashboard Features</a>
          <ul>
            <li><a href="#dashboard-statistics">7.1 Dashboard Statistics</a></li>
            <li><a href="#speaker-management">7.2 Speaker Management with Filters</a></li>
            <li><a href="#committee-management">7.3 Committee Management</a></li>
            <li><a href="#webform-list-page">7.4 Webform List Page</a></li>
          </ul>
        </li>
        <li><a href="#role-based-sections">8. Role-Based Approval Sections</a></li>
        <li><a href="#workflows">9. Multi-Stage Approval Workflows</a></li>
        <li><a href="#email-notifications">10. Email Notification System</a></li>
        <li><a href="#dashboards">11. Dashboard Usage by Role</a></li>
        <li><a href="#user-auth-banner">12. User Authentication Banner Configuration</a></li>
        <li><a href="#conference-listing">13. Conference Listing & Landing Pages</a></li>
        <li><a href="#production-deployment">14. Production Deployment</a></li>
        <li><a href="#troubleshooting">15. Troubleshooting</a></li>
        <li><a href="#faq">16. Frequently Asked Questions</a></li>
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
      
      <section id="webform-management" class="guide-section">
        <h2>📋 6. Webform Management & Conference Assignment</h2>
        <p>The system provides flexible webform-to-conference assignment with two complementary methods.</p>
        
        <section id="webform-assignment-methods">
          <h3>6.1 Two Methods of Assignment</h3>
          
          <div class="method-box">
            <h4>✅ Method 1: Direct Webform Assignment (RECOMMENDED)</h4>
            <p><strong>Location:</strong> Webform Settings Page (<code>/admin/structure/webform/manage/[webform-id]/settings</code>)</p>
            
            <h5>How to Use:</h5>
            <ol>
              <li>Navigate to <a href="/admin/structure/webform">/admin/structure/webform</a></li>
              <li>Click <strong>Settings</strong> for any webform</li>
              <li>Find the <strong>"Conference Assignment"</strong> section at the top of the settings page</li>
              <li>Select which conference this webform belongs to from the dropdown</li>
              <li>Click <strong>Save</strong></li>
            </ol>
            
            <h5>Advantages:</h5>
            <ul>
              <li>✅ <strong>Unlimited forms</strong> per conference - not restricted to 3 types</li>
              <li>✅ <strong>Easy expansion</strong> - add new form types without code changes</li>
              <li>✅ <strong>Clear ownership</strong> - conference ID stored directly on webform</li>
              <li>✅ <strong>Future-proof</strong> - scales with your needs</li>
              <li>✅ <strong>Perfect for custom forms</strong> - accommodation, visa, payment, badge printing, etc.</li>
            </ul>
            
            <h5>When to Use:</h5>
            <ul>
              <li>🎯 Creating NEW webforms</li>
              <li>🎯 Adding CUSTOM form types beyond Registration/Abstract/Travel</li>
              <li>🎯 Future conferences needing specialized forms</li>
            </ul>
          </div>
          
          <div class="method-box mt-4">
            <h4>⚠️ Method 2: Conference Field References (LEGACY)</h4>
            <p><strong>Location:</strong> Conference Edit Page (<code>/conference-admin/conference/[nid]/edit</code>)</p>
            
            <h5>How to Use:</h5>
            <ol>
              <li>Edit a conference node</li>
              <li>Select webforms in these three fields:
                <ul>
                  <li><strong>Registration Form</strong> (field_registration_form)</li>
                  <li><strong>Abstract Submission Form</strong> (field_abstract_submission_form)</li>
                  <li><strong>Travel Form</strong> (field_travel_form)</li>
                </ul>
              </li>
              <li>Save the conference</li>
            </ol>
            
            <h5>Limitations:</h5>
            <ul>
              <li>❌ Maximum of <strong>3 forms only</strong> per conference</li>
              <li>❌ Cannot add custom form types without code modifications</li>
              <li>❌ Less flexible for future requirements</li>
              <li>❌ Requires developer involvement to add new form types</li>
            </ul>
            
            <h5>When to Use:</h5>
            <ul>
              <li>📌 Maintaining existing conferences already configured this way</li>
              <li>📌 Standard conferences needing only Registration/Abstract/Travel forms</li>
            </ul>
          </div>
          
          <div class="info-box mt-4">
            <h4>💡 Both Methods Work Together</h4>
            <p>The system checks BOTH methods when displaying webforms to conference admins:</p>
            <ul>
              <li>Webforms assigned via Method 1 (direct assignment)</li>
              <li>Webforms referenced via Method 2 (3-field system)</li>
            </ul>
            <p>This ensures backward compatibility while enabling future growth!</p>
          </div>
        </section>
        
        <section id="webform-filtering">
          <h3>6.2 Webform Filtering by Conference</h3>
          <p>Conference admins see a filtered webform list at <a href="/conference-admin/webforms">/conference-admin/webforms</a></p>
          
          <h4>Filter Options:</h4>
          <ul>
            <li><strong>🎓 Conference:</strong> Dropdown showing only assigned conferences</li>
            <li><strong>🔍 Webform Name:</strong> Search by webform title or machine name</li>
            <li><strong>📊 Status:</strong> Filter by Open or Closed webforms</li>
          </ul>
          
          <h4>Features:</h4>
          <ul>
            <li>✅ Combined filtering - all filters work together</li>
            <li>✅ Results counter shows matching webforms</li>
            <li>✅ Clear button to reset filters</li>
            <li>✅ Access control - admins only see their assigned conferences</li>
          </ul>
          
          <h4>Table Displays:</h4>
          <ul>
            <li>Webform name (clickable to settings)</li>
            <li>Assigned conference</li>
            <li>Description</li>
            <li>Status (Open/Closed with badges)</li>
            <li>Submission count</li>
            <li>Actions (View Details, Settings)</li>
          </ul>
        </section>
        
        <section id="webform-uniqueness">
          <h3>6.3 Uniqueness Validation</h3>
          <p><strong>Important Rule:</strong> Each webform can only be assigned to ONE conference at a time.</p>
          
          <h4>How It Works:</h4>
          <ol>
            <li>When saving a conference (Method 2), system checks if selected webforms are already used elsewhere</li>
            <li>When saving a webform (Method 1), system validates against existing assignments</li>
            <li>If duplicate detected, shows error message with conflicting conference name</li>
            <li>User must resolve conflict before proceeding</li>
          </ol>
          
          <h4>Error Messages:</h4>
          <div class="code-box">
            <strong>Method 1 (Webform Settings):</strong><br>
            <code>"This webform is already assigned to [Conference Name] through the legacy field system. Please remove it from that conference first."</code>
            
            <br><br>
            <strong>Method 2 (Conference Edit):</strong><br>
            <code>"This webform is already assigned to [Conference Name]. Each webform can only be used by one conference at a time."</code>
          </div>
          
          <h4>Resolving Conflicts:</h4>
          <ol>
            <li>Note which conference is using the webform (shown in error)</li>
            <li>Choose one option:
              <ul>
                <li>Option A: Select a DIFFERENT webform for the new conference</li>
                <li>Option B: Go to the conflicting conference and remove/change the webform</li>
              </ul>
            </li>
            <li>Try saving again</li>
          </ol>
        </section>
        
        <section id="webform-future-forms">
          <h3>6.4 Adding New Form Types</h3>
          
          <h4>Example: Adding an Accommodation Request Form</h4>
          
          <h5>Old Way (Not Possible with Method 2):</h5>
          <ul>
            <li>❌ Would need to add <code>field_accommodation_form</code> to conference content type</li>
            <li>❌ Requires code changes and developer involvement</li>
            <li>❌ Requires database schema updates</li>
            <li>❌ Still limited to specific types</li>
          </ul>
          
          <h5>New Way (Simple with Method 1):</h5>
          <ol>
            <li>Go to <a href="/admin/structure/webform/add">/admin/structure/webform/add</a></li>
            <li>Create "Accommodation Request" webform</li>
            <li>Add your form fields (hotel preferences, dates, special requests, etc.)</li>
            <li>Click <strong>Save</strong></li>
            <li>Go to webform <strong>Settings</strong></li>
            <li>In <strong>"Conference Assignment"</strong> section, select your conference</li>
            <li>Click <strong>Save</strong></li>
            <li>✅ Done! Form now appears in conference admin\'s webform list</li>
          </ol>
          
          <h4>Other Form Type Examples:</h4>
          <ul>
            <li>🛂 <strong>Visa Application Form</strong> - for international attendees</li>
            <li>💳 <strong>Invoice Request Form</strong> - for institutional payments</li>
            <li>🎫 <strong>Badge Information Form</strong> - for printing name badges</li>
            <li>🚗 <strong>Parking Request Form</strong> - for venue parking</li>
            <li>📋 <strong>Workshop Registration</strong> - for parallel sessions</li>
            <li>📸 <strong>Media Consent Form</strong> - for photos/videos</li>
            <li>🍽️ <strong>Dietary Requirements Form</strong> - for catering</li>
          </ul>
          
          <p><strong>No code changes required!</strong> Just create webform → assign to conference → ready to use.</p>
        </section>
        
        <div class="best-practice-box mt-4">
          <h4>🎯 Best Practice Recommendation</h4>
          <p><strong>For New Projects:</strong></p>
          <ul>
            <li>Use <strong>Method 1 (Direct Assignment)</strong> exclusively</li>
            <li>More flexible and scalable</li>
            <li>Easier to manage long-term</li>
          </ul>
          
          <p><strong>For Existing Projects:</strong></p>
          <ul>
            <li>Keep existing webforms in Method 2 (avoid migration hassle)</li>
            <li>Use Method 1 for all NEW webforms and form types</li>
            <li>Gradually migrate to Method 1 if time permits</li>
          </ul>
          
          <p><strong>For Future Expansion:</strong></p>
          <ul>
            <li>Plan to eventually deprecate the 3-field system (Method 2)</li>
            <li>Move all webforms to Method 1 for cleaner architecture</li>
            <li>Remove field_registration_form, field_abstract_submission_form, field_travel_form from conference content type</li>
          </ul>
        </div>
      </section>
      
      <section id="conference-admin-features" class="guide-section">
        <h2>👨‍💼 7. Conference Admin Dashboard Features</h2>
        <p>The Conference Admin dashboard (<code>/conference-admin/dashboard</code>) provides comprehensive management tools.</p>
        
        <section id="dashboard-statistics">
          <h3>7.1 Dashboard Statistics</h3>
          <p>The main dashboard displays key metrics for each assigned conference:</p>
          
          <h4>Statistics Display:</h4>
          <ul>
            <li><strong>Conference Breakdown Cards:</strong>
              <ul>
                <li>Conference name and dates</li>
                <li>Venue location</li>
                <li>Speaker count</li>
                <li>Committee member count</li>
                <li>Abstract submission count</li>
              </ul>
            </li>
            <li><strong>Global Totals:</strong> Total speakers, committee members, abstracts across all conferences</li>
            <li><strong>Quick Actions:</strong> Links to manage speakers, committee, webforms</li>
          </ul>
          
          <h4>Access Control:</h4>
          <ul>
            <li>Admin (UID 1): Sees ALL conferences</li>
            <li>Conference Admins: See only conferences where they\'re assigned in <code>field_assigned_conference_admins</code></li>
          </ul>
        </section>
        
        <section id="speaker-management">
          <h3>7.2 Speaker Management with Filters</h3>
          <p>Location: <a href="/conference-admin/speakers">/conference-admin/speakers</a></p>
          
          <h4>Filter Options:</h4>
          <ul>
            <li><strong>Conference:</strong> Dropdown of accessible conferences</li>
            <li><strong>Name:</strong> Search speaker name (case-insensitive)</li>
            <li><strong>Email:</strong> Search speaker email (case-insensitive)</li>
          </ul>
          
          <h4>Speaker List Features:</h4>
          <ul>
            <li>Results counter (e.g., "Found 5 speaker(s)")</li>
            <li>Bootstrap table with columns:
              <ul>
                <li>Name</li>
                <li>Conference</li>
                <li>Organization/Affiliation</li>
                <li>Email</li>
                <li>Status (Published/Draft badges)</li>
                <li>Actions (View/Edit/Delete)</li>
              </ul>
            </li>
            <li>Combined filtering - all filters work together</li>
            <li>Clear filters button</li>
          </ul>
          
          <h4>Speaker Detail Page:</h4>
          <ul>
            <li>Two-column responsive layout</li>
            <li><strong>Main Content:</strong>
              <ul>
                <li>Speaker information (conference, email, organization, category)</li>
                <li>Session details (title, date/time, abstract)</li>
                <li>Expertise area</li>
                <li>Biography (HTML rendered)</li>
              </ul>
            </li>
            <li><strong>Sidebar:</strong>
              <ul>
                <li>Speaker photo (or placeholder)</li>
                <li>Quick info card (metadata: created, updated, author)</li>
                <li>Status badge</li>
              </ul>
            </li>
          </ul>
        </section>
        
        <section id="committee-management">
          <h3>7.3 Committee Management</h3>
          <p>Location: <a href="/conference-admin/committee">/conference-admin/committee</a></p>
          
          <h4>Identical Features to Speaker Management:</h4>
          <ul>
            <li>Same filter system (Conference, Name, Email)</li>
            <li>Results counter</li>
            <li>Table with columns:
              <ul>
                <li>Name</li>
                <li>Conference</li>
                <li>Role/Position</li>
                <li>Email</li>
                <li>Institution</li>
                <li>Status</li>
                <li>Actions</li>
              </ul>
            </li>
          </ul>
          
          <h4>Committee Detail Page:</h4>
          <ul>
            <li>Two-column layout matching speaker page</li>
            <li>Displays: conference, role, email, institution, biography</li>
            <li>Photo display with fallback</li>
            <li>Quick info sidebar</li>
          </ul>
        </section>
        
        <section id="webform-list-page">
          <h3>7.4 Webform List Page</h3>
          <p>Location: <a href="/conference-admin/webforms">/conference-admin/webforms</a></p>
          
          <h4>Page Header:</h4>
          <ul>
            <li>Title: "📋 Manage Forms"</li>
            <li>Description: "Manage all conference webforms and submissions"</li>
          </ul>
          
          <h4>Filter Section:</h4>
          <ul>
            <li>Conference dropdown (only shows accessible conferences)</li>
            <li>Webform name search</li>
            <li>Status filter (Open/Closed)</li>
            <li>Search and Clear buttons</li>
          </ul>
          
          <h4>Webform Table:</h4>
          <ul>
            <li>Results counter</li>
            <li>Columns:
              <ul>
                <li>Webform name</li>
                <li>Conference (shows assignment)</li>
                <li>Description</li>
                <li>Status (Open/Closed badges)</li>
                <li>Submissions count</li>
                <li>Actions (View Details, Settings)</li>
              </ul>
            </li>
          </ul>
          
          <h4>Access Logic:</h4>
          <ol>
            <li>Gets conferences where user is assigned admin</li>
            <li>Checks Method 1: Webforms with matching <code>conference_id</code></li>
            <li>Checks Method 2: Webforms referenced in conference fields</li>
            <li>Shows union of both results</li>
          </ol>
        </section>
      </section>
      
      <section id="role-based-sections" class="guide-section">
        <h2>🔐 8. Role-Based Approval Sections</h2>
        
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
        <h2>🔄 9. Multi-Stage Approval Workflows</h2>
        
        <h3>Abstract Submission Workflow</h3>
        <ol>
          <li>Participant Submits → Status: Submitted</li>
          <li>Reviewer Assessment → Status: Under Review</li>
          <li>Committee Decision → Status: Approved/Declined</li>
          <li>Author Notified → Status: Complete</li>
        </ol>
      </section>
      
      <section id="email-notifications" class="guide-section">
        <h2>📧 10. Email Notification System</h2>
        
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
        <h2>📊 11. Dashboard Usage by Role</h2>
        <ul>
          <li><strong>Admin:</strong> <a href="/admin/conference">/admin/conference</a></li>
          <li><strong>Organizer:</strong> <a href="/organizer/conference-dashboard">/organizer/conference-dashboard</a></li>
          <li><strong>Committee:</strong> <a href="/committee/conference-dashboard">/committee/conference-dashboard</a></li>
          <li><strong>Reviewer:</strong> <a href="/reviewer/conference-dashboard">/reviewer/conference-dashboard</a></li>
          <li><strong>Participant:</strong> <a href="/participant/conference-dashboard">/participant/conference-dashboard</a></li>
        </ul>
      </section>
      
      <section id="user-auth-banner" class="guide-section">
        <h2>🎨 12. User Authentication Banner Configuration</h2>
        <p>The system includes a dynamic banner system for user authentication pages (Login, Registration, Password Reset) that can be fully managed from the admin panel.</p>
        
        <h3>12.1 Overview</h3>
        <p>The User Authentication Banner allows you to:</p>
        <ul>
          <li>✅ Upload custom banner images for auth pages</li>
          <li>✅ Set different titles and subtitles for each page type</li>
          <li>✅ Update content without touching code</li>
          <li>✅ Provide a professional, branded experience</li>
        </ul>
        
        <h3>12.2 Configuration Steps</h3>
        
        <h4>Step 1: Access Block Layout</h4>
        <ol>
          <li>Navigate to <strong>Structure → Block layout</strong></li>
          <li>Or go directly to: <a href="/admin/structure/block">/admin/structure/block</a></li>
        </ol>
        
        <h4>Step 2: Locate User Authentication Banner Region</h4>
        <p>Scroll down the page to find the <strong>"User Authentication Banner"</strong> region</p>
        
        <h4>Step 3: Place the Block</h4>
        <ol>
          <li>Click <strong>"Place block"</strong> next to "User Authentication Banner" region</li>
          <li>In the popup, search for <strong>"User Authentication Banner"</strong></li>
          <li>Click <strong>"Place block"</strong> next to it</li>
        </ol>
        
        <h4>Step 4: Configure Banner Settings</h4>
        
        <h5>Banner Image Section:</h5>
        <ul>
          <li><strong>Banner Image:</strong> Upload an image (JPG, PNG, GIF, WebP)</li>
          <li><strong>Recommended Size:</strong> 1920x400 pixels</li>
          <li><strong>Max Size:</strong> 5MB</li>
          <li><strong>Note:</strong> One image is used for all auth pages</li>
        </ul>
        
        <h5>Login Page Settings:</h5>
        <ul>
          <li><strong>Title:</strong> Main heading (default: "Welcome Back")</li>
          <li><strong>Subtitle:</strong> Description text (default: "Login to access your conference account")</li>
        </ul>
        
        <h5>Registration Page Settings:</h5>
        <ul>
          <li><strong>Title:</strong> Main heading (default: "Join Our Community")</li>
          <li><strong>Subtitle:</strong> Description text (default: "Create an account to participate in conferences")</li>
        </ul>
        
        <h5>Password Reset Page Settings:</h5>
        <ul>
          <li><strong>Title:</strong> Main heading (default: "Reset Password")</li>
          <li><strong>Subtitle:</strong> Description text (default: "Recover access to your account")</li>
        </ul>
        
        <h4>Step 5: Configure Visibility (Optional)</h4>
        <p>Click on the <strong>"Visibility"</strong> tab to further restrict where the banner appears. By default, it automatically shows only on:</p>
        <ul>
          <li><code>/user/login</code> - Login page</li>
          <li><code>/user/register</code> - Registration page</li>
          <li><code>/user/password</code> - Password reset page</li>
        </ul>
        
        <h4>Step 6: Save Configuration</h4>
        <ol>
          <li>Review all settings</li>
          <li>Click <strong>"Save block"</strong></li>
          <li>The banner will now appear on all authentication pages</li>
        </ol>
        
        <h3>12.3 Updating Banner Content</h3>
        <p>To update the banner at any time:</p>
        <ol>
          <li>Go to <a href="/admin/structure/block">/admin/structure/block</a></li>
          <li>Find "User Authentication Banner" in the "User Authentication Banner" region</li>
          <li>Click <strong>"Configure"</strong></li>
          <li>Update image, titles, or subtitles as needed</li>
          <li>Click <strong>"Save block"</strong></li>
          <li>Changes appear immediately (no cache clear needed)</li>
        </ol>
        
        <h3>12.4 Content Guidelines</h3>
        
        <h4>Title Best Practices:</h4>
        <ul>
          <li>Keep it short and welcoming (3-5 words)</li>
          <li>Use action-oriented language</li>
          <li>Be consistent with your brand voice</li>
        </ul>
        
        <h4>Subtitle Best Practices:</h4>
        <ul>
          <li>Provide clear context (what users should do)</li>
          <li>Keep under 60 characters</li>
          <li>Use simple, professional language</li>
        </ul>
        
        <h4>Image Guidelines:</h4>
        <ul>
          <li><strong>Resolution:</strong> 1920x400px (or similar aspect ratio)</li>
          <li><strong>Content:</strong> Campus, conference, or branded imagery</li>
          <li><strong>Text Overlay:</strong> Avoid - text is added dynamically</li>
          <li><strong>Contrast:</strong> Use images that work well with white text overlay</li>
          <li><strong>File Size:</strong> Optimize for web (under 500KB recommended)</li>
        </ul>
        
        <h3>12.5 Example Configurations</h3>
        
        <div class="example-box">
          <h4>Example 1: Academic Conference</h4>
          <ul>
            <li><strong>Image:</strong> Campus building or conference hall</li>
            <li><strong>Login Title:</strong> "Welcome Back"</li>
            <li><strong>Login Subtitle:</strong> "Access your conference account"</li>
            <li><strong>Register Title:</strong> "Join Our Community"</li>
            <li><strong>Register Subtitle:</strong> "Register for upcoming conferences"</li>
          </ul>
        </div>
        
        <div class="example-box">
          <h4>Example 2: Research Institute</h4>
          <ul>
            <li><strong>Image:</strong> Laboratory or research facility</li>
            <li><strong>Login Title:</strong> "Researcher Portal"</li>
            <li><strong>Login Subtitle:</strong> "Login to manage your submissions"</li>
            <li><strong>Register Title:</strong> "Join IIST Research Network"</li>
            <li><strong>Register Subtitle:</strong> "Create account to submit abstracts"</li>
          </ul>
        </div>
        
        <h3>12.6 Fallback Behavior</h3>
        <p>If the block is not configured or disabled:</p>
        <ul>
          <li>System uses default banner with preset text</li>
          <li>Default image: <code>/sites/default/files/2025-11/Banner7.jpg</code></li>
          <li>Default titles and subtitles are displayed</li>
          <li>Pages remain functional and styled</li>
        </ul>
        
        <h3>12.7 Troubleshooting</h3>
        
        <div class="troubleshooting-item">
          <h4>❌ Banner not appearing</h4>
          <p><strong>Solutions:</strong></p>
          <ul>
            <li>Verify block is placed in "User Authentication Banner" region</li>
            <li>Check block is enabled (not disabled)</li>
            <li>Clear all caches: <code>drush cr</code></li>
            <li>Verify you\'re on <code>/user/login</code>, <code>/user/register</code>, or <code>/user/password</code></li>
          </ul>
        </div>
        
        <div class="troubleshooting-item">
          <h4>❌ Image not displaying</h4>
          <p><strong>Solutions:</strong></p>
          <ul>
            <li>Check image was successfully uploaded</li>
            <li>Verify image file exists in <code>public://user-auth-banners/</code></li>
            <li>Check file permissions on server</li>
            <li>Try a different image format (JPG instead of PNG)</li>
            <li>Ensure image is under 5MB</li>
          </ul>
        </div>
        
        <div class="troubleshooting-item">
          <h4>❌ Text changes not showing</h4>
          <p><strong>Solutions:</strong></p>
          <ul>
            <li>Click "Save block" after making changes</li>
            <li>Hard refresh browser (Ctrl+Shift+R or Cmd+Shift+R)</li>
            <li>Clear browser cache</li>
            <li>Try in incognito/private window</li>
          </ul>
        </div>
        
        <h3>12.8 Technical Details</h3>
        <ul>
          <li><strong>Block ID:</strong> <code>user_auth_banner_block</code></li>
          <li><strong>Region:</strong> <code>user_banner</code></li>
          <li><strong>Module:</strong> <code>avt_conference</code></li>
          <li><strong>Template:</strong> <code>user-auth-banner.html.twig</code></li>
          <li><strong>Upload Location:</strong> <code>public://user-auth-banners/</code></li>
          <li><strong>Cache Context:</strong> <code>url.path</code> (changes per page)</li>
        </ul>
        
        <h3>12.9 Quick Access Links</h3>
        <ul>
          <li><strong>Block Configuration:</strong> <a href="/admin/structure/block">/admin/structure/block</a></li>
          <li><strong>Preview Login Page:</strong> <a href="/user/login">/user/login</a> (logout first)</li>
          <li><strong>Preview Register Page:</strong> <a href="/user/register">/user/register</a></li>
          <li><strong>Preview Password Page:</strong> <a href="/user/password">/user/password</a></li>
        </ul>
      </section>
      
      <section id="conference-listing" class="guide-section">
        <h2>🌐 13. Conference Listing & Landing Pages</h2>
        <p>Public conference listing available at <a href="/conferences">/conferences</a></p>
        <p>Create landing pages using Layout Builder with pre-built CSS/JS assets.</p>
      </section>
      
      <section id="production-deployment" class="guide-section">
        <h2>🚀 14. Production Deployment</h2>
        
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
        <h2>🔧 15. Troubleshooting</h2>
        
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
        <h2>❓ 16. Frequently Asked Questions</h2>
        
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
