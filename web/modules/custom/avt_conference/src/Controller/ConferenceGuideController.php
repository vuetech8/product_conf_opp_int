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
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📖 AVT Conference Management System</h1>
          <p>Complete setup and usage instructions for managing academic conferences</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">📚</span>
          <span class="role-text">User Guide</span>
        </div>
      </div>
      <div class="quick-links mb-4">
        <a href="#quick-start" class="btn btn-primary">🚀 Quick Start</a>
        <a href="/admin/conference" class="btn btn-secondary">📊 Admin Dashboard</a>
        <a href="/organizer/conference-dashboard" class="btn btn-info">👨‍💼 Organizer Dashboard</a>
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
        <li><a href="#user-roles">3. User Roles & Permissions</a>
          <ul>
            <li><a href="#user-roles">⭐ Conference Admin - Full Webform Management</a></li>
          </ul>
        </li>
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
        <li><a href="#participant-workflow">13. Participant Workflow & Dashboard</a></li>
        <li><a href="#conference-forms-urls">14. Conference Forms URL Structure</a>
          <ul>
            <li><a href="#forms-overview">14.1 Overview & Benefits</a></li>
            <li><a href="#forms-available">14.2 Available Forms</a></li>
            <li><a href="#forms-access-control">14.3 Access Control Flow</a></li>
            <li><a href="#forms-registration-workflow">14.4 Registration-First Workflow</a></li>
            <li><a href="#forms-testing">14.5 Testing Checklist</a></li>
          </ul>
        </li>
        <li><a href="#form-redirect-system">15. Automatic Form Redirect System</a>
          <ul>
            <li><a href="#redirect-overview">15.1 System Overview</a></li>
            <li><a href="#redirect-methods">15.2 Two Conference Assignment Methods</a></li>
            <li><a href="#redirect-event-subscriber">15.3 Event Subscriber Implementation</a></li>
            <li><a href="#redirect-developer-guide">15.4 Developer Guide</a></li>
          </ul>
        </li>
        <li><a href="#conference-listing">16. Conference Listing & Landing Pages</a></li>
        <li><a href="#production-deployment">17. Production Deployment</a></li>
        <li><a href="#abstract-workflow">18. Abstract Submission Workflow System</a>
          <ul>
            <li><a href="#abstract-overview">18.1 System Overview</a></li>
            <li><a href="#abstract-participant">18.2 Participant Experience</a></li>
            <li><a href="#abstract-admin">18.3 Admin Dashboard</a></li>
            <li><a href="#abstract-decisions">18.4 Making Decisions</a></li>
            <li><a href="#abstract-revisions">18.5 Revision Workflow</a></li>
            <li><a href="#abstract-status">18.6 Status Meanings</a></li>
          </ul>
        </li>
        <li><a href="#troubleshooting">19. Troubleshooting</a></li>
        <li><a href="#faq">20. Frequently Asked Questions</a></li>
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
          <li><strong>Review Webforms:</strong> Check webforms at <a href="/admin/webform">/admin/webform</a></li>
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
              <td><strong>Conference Admin</strong> ⭐</td>
              <td><strong>Manage assigned conferences, Full webform management</strong></td>
              <td>/conference-admin/dashboard</td>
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
        
        <div class="info-box mt-4">
          <h3>⭐ Conference Admin Role - Full Webform Management</h3>
          <p><strong>NEW:</strong> Conference admins now have full access to Drupal\'s native webform management system!</p>
          
          <h4>What Conference Admins Can Do:</h4>
          <ul>
            <li>✅ Access <code>/admin/webform</code> - Full Drupal webform interface</li>
            <li>✅ Create, edit, delete webforms for their assigned conferences</li>
            <li>✅ Build forms with drag-and-drop interface</li>
            <li>✅ Configure advanced settings (scheduling, limits, conditional logic)</li>
            <li>✅ Set up email handlers and notifications</li>
            <li>✅ View and manage all submissions</li>
            <li>✅ Export data (Excel, CSV, JSON)</li>
            <li>✅ Access all webform features (file uploads, multi-page, etc.)</li>
            <li>✅ Manage speakers and committee members</li>
            <li>❌ Cannot access other conference admins\' webforms</li>
          </ul>
          
          <h4>Required Permissions (Auto-Granted on Deployment):</h4>
          <p><strong>⚠️ CRITICAL:</strong> Role must have <code>is_admin: false</code> - Setting to <code>true</code> grants ALL site permissions!</p>
          
          <div class="permissions-grid">
            <div class="permission-group">
              <h5>🔐 Admin Interface Access (4 permissions)</h5>
              <ul>
                <li><code>access administration pages</code></li>
                <li><code>access toolbar</code></li>
                <li><code>view the administration theme</code> ⭐ <em>Required for Gin admin theme</em></li>
                <li><code>access user dashboard</code></li>
              </ul>
            </div>
            
            <div class="permission-group">
              <h5>📋 Core Webform Administration (13 permissions)</h5>
              <ul>
                <li><code>administer webform</code> ⭐ <em>Master permission for full webform UI</em></li>
                <li><code>administer webform element access</code></li>
                <li><code>administer webform submission</code></li>
                <li><code>access any webform configuration</code></li>
                <li><code>access webform overview</code></li>
                <li><code>access webform submission user</code></li>
                <li><code>access webform submissions</code></li>
                <li><code>access webform help</code></li>
                <li><code>create webform</code></li>
                <li><code>edit own webform</code></li>
                <li><code>edit any webform</code></li>
                <li><code>delete own webform</code></li>
                <li><code>delete any webform</code></li>
              </ul>
            </div>
            
            <div class="permission-group">
              <h5>📊 Webform Submission Management (8 permissions)</h5>
              <ul>
                <li><code>view any webform submission</code></li>
                <li><code>view own webform submission</code></li>
                <li><code>edit any webform submission</code></li>
                <li><code>edit own webform submission</code></li>
                <li><code>delete any webform submission</code></li>
                <li><code>delete own webform submission</code></li>
                <li><code>manage webform submissions</code> <em>(Custom permission)</em></li>
                <li><code>entity print access type webform_submission</code></li>
              </ul>
            </div>
            
            <div class="permission-group">
              <h5>🏛️ Conference-Specific Permissions (4 permissions)</h5>
              <ul>
                <li><code>access conference admin dashboard</code> <em>(Custom)</em></li>
                <li><code>manage assigned conference webforms</code> <em>(Custom)</em></li>
                <li><code>view assigned conference submissions</code> <em>(Custom)</em></li>
                <li><code>edit assigned conference submissions</code> <em>(Custom)</em></li>
                <li><code>delete assigned conference submissions</code> <em>(Custom)</em></li>
              </ul>
            </div>
            
            <div class="permission-group">
              <h5>📝 Conference Content Types (9 permissions)</h5>
              <ul>
                <li><code>create conference content</code></li>
                <li><code>edit own conference content</code></li>
                <li><code>delete own conference content</code></li>
                <li><code>create conference_speaker content</code></li>
                <li><code>edit own conference_speaker content</code></li>
                <li><code>delete own conference_speaker content</code></li>
                <li><code>create conference_committee content</code></li>
                <li><code>edit own conference_committee content</code></li>
                <li><code>delete own conference_committee content</code></li>
              </ul>
            </div>
            
            <div class="permission-group">
              <h5>👥 Content & User Access (6 permissions)</h5>
              <ul>
                <li><code>access content</code></li>
                <li><code>access content overview</code></li>
                <li><code>access conference content</code> <em>(Custom)</em></li>
                <li><code>access user profiles</code></li>
                <li><code>view own conference registrations</code> <em>(Custom)</em></li>
              </ul>
            </div>
          </div>
          
          <div class="alert alert-warning mt-3">
            <h5>⚠️ Total Permissions: 44</h5>
            <p><strong>What Conference Admins CANNOT Do:</strong></p>
            <ul>
              <li>❌ No access to site administration (blocks, menus, taxonomy, etc.)</li>
              <li>❌ No user management (cannot create/edit/delete users)</li>
              <li>❌ No permissions management (cannot modify roles)</li>
              <li>❌ No module/theme management</li>
              <li>❌ No comment/media/file system administration</li>
              <li>❌ Limited to webform and conference content only</li>
            </ul>
          </div>
          
          <div class="alert alert-info mt-3">
            <h5>🔧 Technical Implementation Details</h5>
            <ul>
              <li><strong>Update Hook:</strong> <code>avt_conference_update_9002()</code> in <code>avt_conference.install</code></li>
              <li><strong>Role ID:</strong> <code>conference_admin</code></li>
              <li><strong>is_admin Flag:</strong> <code>false</code> (must NOT be <code>true</code>)</li>
              <li><strong>Config File:</strong> <code>config/sync/user.role.conference_admin.yml</code></li>
              <li><strong>Route Subscriber:</strong> <code>src/Routing/RouteSubscriber.php</code> (forces admin theme on webform routes)</li>
              <li><strong>Service:</strong> Registered in <code>avt_conference.services.yml</code></li>
            </ul>
          </div>
          
          <h4>How Access Control Works:</h4>
          <ol>
            <li>Site admin assigns conference admins to conferences via <code>field_assigned_conference_admins</code> field</li>
            <li>Conference admin logs in and navigates to <code>/admin/webform</code></li>
            <li>System checks which conferences the user is assigned to</li>
            <li>Admin can only manage webforms assigned to their conferences</li>
            <li>Multi-admin support: Each admin sees only their conferences</li>
          </ol>
          
          <h4>Setting Up Conference Admins:</h4>
          <pre><code># Step 1: Create user with conference_admin role
# Go to /admin/people/create

# Step 2: Assign to conference
# Edit conference node → "Assigned Conference Admins" field → Select user

# Step 3: User can now access /admin/webform
          </code></pre>
          
          <h4>Deployment to Production:</h4>
          <pre><code># Automatic deployment - runs update hook
drush updb -y    # Runs avt_conference_update_9002() - grants all 44 permissions
drush cr         # Clear all caches

# Verify permissions were set correctly
drush config:get user.role.conference_admin permissions
drush config:get user.role.conference_admin is_admin  # Must be: false

# Manual permission reset (if needed)
drush php:eval "\\$role = \\Drupal\\user\\Entity\\Role::load(\'conference_admin\'); \\$role->set(\'is_admin\', false); \\$role->save();"
drush cr
          </code></pre>
          
          <h4>🐛 Troubleshooting Common Issues:</h4>
          
          <div class="troubleshooting-box">
            <h5>Issue 1: Permission page shows ALL checkboxes checked</h5>
            <p><strong>Cause:</strong> <code>is_admin: true</code> grants all site permissions automatically</p>
            <p><strong>Solution:</strong></p>
            <pre><code># Check current value
drush config:get user.role.conference_admin is_admin

# If it shows "true", fix it:
drush php:eval "\\$config = \\Drupal::configFactory()->getEditable(\'user.role.conference_admin\'); \\$config->set(\'is_admin\', false); \\$config->save();"
drush cr

# Verify fix
drush config:get user.role.conference_admin is_admin  # Should show: false</code></pre>
          </div>
          
          <div class="troubleshooting-box">
            <h5>Issue 2: Admin theme (Gin) not loading on /admin/webform</h5>
            <p><strong>Cause:</strong> Missing <code>view the administration theme</code> permission or route not marked as admin route</p>
            <p><strong>Solution:</strong></p>
            <pre><code># Check if permission exists
drush config:get user.role.conference_admin permissions | grep "view the administration theme"

# If missing, grant it:
drush php:eval "\\$role = \\Drupal\\user\\Entity\\Role::load(\'conference_admin\'); \\$role->grantPermission(\'view the administration theme\'); \\$role->save();"
drush cr

# Verify RouteSubscriber is registered
drush debug:event-subscriber | grep avt_conference

# Check if service exists
grep -A 5 "avt_conference.route_subscriber" web/modules/custom/avt_conference/avt_conference.services.yml</code></pre>
          </div>
          
          <div class="troubleshooting-box">
            <h5>Issue 3: Conference admin sees "Access Denied" on /admin/webform</h5>
            <p><strong>Cause:</strong> Missing <code>administer webform</code> or <code>access administration pages</code> permissions</p>
            <p><strong>Solution:</strong></p>
            <pre><code># Run the update hook to grant all permissions
drush updb -y
drush cr

# Or manually verify critical permissions exist
drush role:perm:list conference_admin | grep -E "(administer webform|access administration)"</code></pre>
          </div>
          
          <div class="troubleshooting-box">
            <h5>Issue 4: Webform tabs (Templates, Add-ons, etc.) not visible</h5>
            <p><strong>Cause:</strong> Incomplete webform permissions or custom access hooks interfering</p>
            <p><strong>Solution:</strong></p>
            <pre><code># Ensure custom access hooks are commented out
grep -n "hook_webform_access" web/modules/custom/avt_conference/avt_conference.module

# Should show commented lines (// or /* */)
# If not commented, disable them and clear cache
drush cr</code></pre>
          </div>
          
          <div class="troubleshooting-box">
            <h5>Issue 5: After config import, permissions revert to old values</h5>
            <p><strong>Cause:</strong> Config sync file has outdated permissions or <code>is_admin: true</code></p>
            <p><strong>Solution:</strong></p>
            <pre><code># Export current (correct) config to sync directory
drush config:export -y

# Verify sync file is correct
cat config/sync/user.role.conference_admin.yml | grep "is_admin:"  # Should be false
cat config/sync/user.role.conference_admin.yml | grep -c "permissions:" -A 50 | grep "  - " | wc -l  # Should be 44

# Commit the corrected config
git add config/sync/user.role.conference_admin.yml
git commit -m "Fix: Set conference_admin is_admin to false, 44 permissions only"</code></pre>
          </div>
          
          <h4>✅ Verification Checklist:</h4>
          <ol>
            <li>✅ <code>is_admin</code> is <code>false</code> (check: <code>drush config:get user.role.conference_admin is_admin</code>)</li>
            <li>✅ Exactly 44 permissions granted (check: <code>drush config:get user.role.conference_admin permissions | grep -c "  - "</code>)</li>
            <li>✅ Gin admin theme loads on <code>/admin/webform</code> (check visually)</li>
            <li>✅ All webform tabs visible: Forms, Templates, Submissions, Options, Configuration, Add-ons, Help</li>
            <li>✅ Permission page shows ONLY webform and conference content permissions checked</li>
            <li>✅ No block/comment/media/user/module admin permissions</li>
            <li>✅ RouteSubscriber service registered (check: <code>drush debug:event-subscriber | grep avt_conference</code>)</li>
            <li>✅ Config sync file is up to date (check: <code>git status config/sync/user.role.conference_admin.yml</code>)</li>
          </ol>
          
          <p><strong>Documentation References:</strong></p>
          <ul>
            <li>📖 <code>DEPLOYMENT_GUIDE.md</code> - Production deployment steps</li>
            <li>📋 <code>ROLE_PERMISSION_CHECKLIST.md</code> - Complete permission checklist</li>
            <li>🚀 <code>QUICK_START_WEBFORM_MANAGEMENT.md</code> - User quick reference</li>
            <li>📚 <code>CONFERENCE_ADMIN_WEBFORM_MANAGEMENT.md</code> - Detailed guide</li>
            <li>🔧 <code>FACULTY_ACCESS_SYSTEM_ARCHITECTURE.md</code> - Similar implementation in internship system</li>
          </ul>
          
          <p><strong>Key Files:</strong></p>
          <ul>
            <li><code>web/modules/custom/avt_conference/avt_conference.install</code> - Update hook 9002</li>
            <li><code>web/modules/custom/avt_conference/src/Routing/RouteSubscriber.php</code> - Admin route marking</li>
            <li><code>web/modules/custom/avt_conference/avt_conference.services.yml</code> - Service registration</li>
            <li><code>config/sync/user.role.conference_admin.yml</code> - Role configuration</li>
          </ul>
        </div>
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
            <p><strong>Location:</strong> Webform Settings Page (<code>/admin/webform/manage/[webform-id]/settings</code>)</p>
            
            <h5>How to Use:</h5>
            <ol>
              <li>Navigate to <a href="/admin/webform">/admin/webform</a></li>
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
            <li>Go to <a href="/admin/webform/add">/admin/webform/add</a></li>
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
      
      <section id="participant-workflow" class="guide-section">
        <h2>🎫 13. Participant Workflow & Dashboard</h2>
        
        <div class="alert alert-info">
          <h4>Important: Conference-Specific Workflow</h4>
          <p>The participant dashboard is designed specifically for <strong>conference management</strong>, not internship management. Participants view conferences, register, and submit conference-related forms.</p>
        </div>
        
        <h3>13.1 Participant Journey</h3>
        
        <h4>Step 1: Login → Dashboard</h4>
        <ul>
          <li>Participant logs in → Redirected to <code>/participant/conference-dashboard</code></li>
          <li>Dashboard Layout:
            <ul>
              <li><strong>Left Sidebar:</strong>
                <ul>
                  <li>👤 User profile card (name, email, photo)</li>
                  <li>🎫 List of registered conferences (clickable)</li>
                </ul>
              </li>
              <li><strong>Right Content Area:</strong>
                <ul>
                  <li>Default: Shows upcoming conferences grid</li>
                  <li>When conference clicked: Shows that conference\'s forms and status</li>
                </ul>
              </li>
            </ul>
          </li>
        </ul>
        
        <h4>Step 2: Browse Upcoming Conferences</h4>
        <ul>
          <li>View conferences with status: "Registration Open" or "Upcoming"</li>
          <li>Each conference card shows:
            <ul>
              <li>Conference name</li>
              <li>Dates and venue</li>
              <li>Registration fee</li>
              <li>Registration status</li>
              <li>Action buttons: "Register Now" or "View Details"</li>
            </ul>
          </li>
        </ul>
        
        <h4>Step 3: Register for Conference</h4>
        <ul>
          <li>Click "Register Now" → <code>/conference/{nid}/register</code></li>
          <li>Fill registration form (name, email, affiliation, etc.)</li>
          <li>Submit form</li>
          <li><strong>Important:</strong> Registration is REQUIRED before accessing other forms</li>
        </ul>
        
        <h4>Step 4: Access Additional Forms (After Registration)</h4>
        <ul>
          <li>After registering, conference appears in left sidebar "My Conferences" list</li>
          <li>Click conference name in sidebar → Right side shows conference-specific form cards</li>
          <li>Each form card displays:
            <ul>
              <li>Form icon and name (e.g., 📝 Abstract Submission)</li>
              <li>Status: ✅ Completed or ⏳ Not Started</li>
              <li>Required badge (if mandatory)</li>
              <li>Action button: "Submit Form" or "View Submission"</li>
            </ul>
          </li>
          <li>Forms shown are <strong>conference-specific</strong>:
            <ul>
              <li>🎫 Registration (always shown, completed)</li>
              <li>📝 Abstract (if configured for this conference)</li>
              <li>✈️ Travel Request (if configured for this conference)</li>
              <li>💳 Payment Proof (if configured for this conference)</li>
              <li>Any other custom forms assigned to this specific conference</li>
            </ul>
          </li>
        </ul>
        
        <h3>13.2 Form Access Rules</h3>
        
        <div class="info-box">
          <h4>Registration-Gated Access</h4>
          <p>The system enforces a <strong>registration-first</strong> policy:</p>
          
          <h5>✅ Always Accessible:</h5>
          <ul>
            <li><strong>Registration Form</strong> - Available to all authenticated users when conference status = "Registration Open"</li>
            <li><strong>Conference Details</strong> - Public information page</li>
          </ul>
          
          <h5>🔒 Requires Registration First:</h5>
          <ul>
            <li><strong>Abstract Submission</strong> - Must register first</li>
            <li><strong>Travel Request</strong> - Must register first</li>
            <li><strong>Payment Proof Upload</strong> - Must register first</li>
            <li><strong>Custom Conference Forms</strong> - Must register first</li>
          </ul>
          
          <h5>Implementation:</h5>
          <pre><code>// System checks:
if (!user_has_registered_for_conference($conference_id, $user_id)) {
  show_message("Please register for this conference first");
  redirect_to_registration_form();
} else {
  show_abstract_submission_form();
}</code></pre>
        </div>
        
        <h3>13.3 Dashboard Layout Design</h3>
        
        <h4>Why This Layout?</h4>
        <p>The two-column design solves a key UX problem: <strong>Different conferences have different forms</strong>.</p>
        
        <div class="info-box">
          <h5>Problem with Global Statistics:</h5>
          <p>Showing "Abstracts Submitted: 2" at the top doesn\'t tell the user:</p>
          <ul>
            <li>Which conferences those abstracts belong to</li>
            <li>Whether a specific conference even requires abstracts</li>
            <li>What forms are still pending for each conference</li>
          </ul>
          
          <h5>Solution: Conference-Specific View:</h5>
          <p>When user clicks a conference in the sidebar, they see <strong>only that conference\'s forms</strong>:</p>
          <ul>
            <li>✅ Clear what needs to be done for THIS conference</li>
            <li>✅ No confusion about which conference requires what</li>
            <li>✅ Progress tracking per conference, not globally</li>
            <li>✅ User can manage one conference at a time</li>
          </ul>
        </div>
        
        <h4>Layout Sections:</h4>
        
        <h5>Left Sidebar (Fixed):</h5>
        <ul>
          <li><strong>Profile Card:</strong> User photo, name, email, "Edit Profile" link</li>
          <li><strong>My Conferences List:</strong> Clickable list showing:
            <ul>
              <li>Status icon (🟢 Open, 🔵 Upcoming, 🔴 Ongoing, ⚫ Completed)</li>
              <li>Conference name</li>
              <li>Start date</li>
            </ul>
          </li>
        </ul>
        
        <h5>Right Content Area (Dynamic):</h5>
        <ul>
          <li><strong>Default View:</strong> Grid of upcoming conferences (not yet registered)</li>
          <li><strong>Conference Selected:</strong> Shows conference-specific form cards</li>
        </ul>
        
        <h3>13.4 Conference Forms Display</h3>
        
        <h4>When User Clicks Conference in Sidebar:</h4>
        <pre class="example-output">URL: /participant/conference/123

┌─ Conference Forms ────────────────────────────┐
│                                               │
│  [📋 Conference Forms]                        │
│  Complete all required forms for this         │
│  conference                                   │
│                                               │
│  ┌──────────────────────────────────┐        │
│  │ 🎫 Conference Registration       │        │
│  │ [Required]                       │        │
│  │ ✅ Completed                     │        │
│  │ Registered for conference        │        │
│  │ participation                    │        │
│  │ [👁️ View Submission]             │        │
│  └──────────────────────────────────┘        │
│                                               │
│  ┌──────────────────────────────────┐        │
│  │ 📝 Abstract Submission           │        │
│  │ ⏳ Not Started                   │        │
│  │ Submit your research abstract    │        │
│  │ for conference presentation      │        │
│  │ [📝 Submit Form]                 │        │
│  └──────────────────────────────────┘        │
│                                               │
│  ┌──────────────────────────────────┐        │
│  │ ✈️ Travel Request                │        │
│  │ ⏳ Not Started                   │        │
│  │ Request travel assistance for    │        │
│  │ conference attendance            │        │
│  │ [📝 Submit Form]                 │        │
│  └──────────────────────────────────┘        │
│                                               │
└───────────────────────────────────────────────┘</pre>
        
        <h4>Key Features:</h4>
        <ul>
          <li><strong>Per-Conference View:</strong> Only shows forms for the selected conference</li>
          <li><strong>Dynamic Form List:</strong> Forms vary based on conference configuration</li>
          <li><strong>Clear Status:</strong> ✅ Completed or ⏳ Not Started</li>
          <li><strong>Required Badges:</strong> Shows which forms are mandatory</li>
          <li><strong>Context Actions:</strong> "Submit Form" for pending, "View Submission" for completed</li>
        </ul>
        
        <h3>13.5 URL Structure for Participants</h3>
        
        <table class="guide-table">
          <thead>
            <tr>
              <th>Page</th>
              <th>URL</th>
              <th>Purpose</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Main Dashboard</td>
              <td><code>/participant/conference-dashboard</code></td>
              <td>Participant landing page with sidebar + upcoming conferences</td>
            </tr>
            <tr>
              <td>Conference Forms</td>
              <td><code>/participant/conference/{nid}</code></td>
              <td>Shows all forms for specific conference (clicked from sidebar)</td>
            </tr>
            <tr>
              <td>Conference Info</td>
              <td><code>/node/{nid}</code></td>
              <td>Public conference information page</td>
            </tr>
            <tr>
              <td>Register</td>
              <td><code>/conference/{nid}/register</code></td>
              <td>Registration form submission</td>
            </tr>
            <tr>
              <td>Submit Abstract</td>
              <td><code>/conference/{nid}/abstract</code></td>
              <td>Abstract submission form (after registration)</td>
            </tr>
            <tr>
              <td>Travel Request</td>
              <td><code>/conference/{nid}/travel</code></td>
              <td>Travel request form (after registration)</td>
            </tr>
          </tbody>
        </table>
        
        <h4>Navigation Flow:</h4>
        <pre>1. Login → /participant/conference-dashboard
   ├─ LEFT: Profile + My Conferences list
   └─ RIGHT: Upcoming conferences grid

2. Click conference in sidebar → /participant/conference/{nid}
   └─ Shows all forms for that specific conference
   
3. Click "Submit Form" → /conference/{nid}/abstract (or /register, /travel)
   └─ Form submission page
   
4. After submission → Redirected back to /participant/conference/{nid}
   └─ Form now shows ✅ Completed</pre>
        
        <h3>13.6 Why Conference-Specific Form View?</h3>
        
        <div class="info-box">
          <h4>Design Decision: No Global Statistics</h4>
          
          <h5>❌ Problem with Global Stats Approach:</h5>
          <pre>Dashboard shows:
├─ Registered Conferences: 3
├─ Abstracts Submitted: 2
├─ Travel Requests: 1
└─ Total Submissions: 6

User thinks: "Which conferences have I submitted abstracts for?"
           "Does Conference A even require travel request?"
           "What\'s still pending for Conference B?"</pre>
          
          <h5>✅ Solution: Conference-Specific View:</h5>
          <pre>User clicks "AI Conference 2025" in sidebar:

Shows ONLY forms for AI Conference:
├─ 🎫 Registration: ✅ Completed
├─ 📝 Abstract: ⏳ Not Started  ← Clear: THIS conference needs abstract
└─ ✈️ Travel: ⏳ Not Started    ← Clear: THIS conference needs travel

User clicks "Blockchain Summit 2025" in sidebar:

Shows ONLY forms for Blockchain Summit:
├─ 🎫 Registration: ✅ Completed
└─ 📝 Abstract: ✅ Completed    ← Clear: No travel form for this one

Benefits:
✅ No confusion about which conference requires what
✅ Can handle 1 conference or 10 conferences equally well
✅ Clear action items per conference
✅ Future-proof for conferences with custom forms</pre>
        </div>
        
        <h3>13.7 Differences from Internship System</h3>
        
        <div class="warning-box">
          <h4>⚠️ What\'s NOT in Conference System</h4>
          <p>The participant dashboard does NOT include these internship-specific features:</p>
          <ul>
            <li>❌ <strong>Research Topics</strong> - Not applicable to conferences</li>
            <li>❌ <strong>Faculty Dashboard Access</strong> - Different role structure</li>
            <li>❌ <strong>Application Review by Participants</strong> - Participants submit, not review</li>
            <li>❌ <strong>Job/Internship Listings</strong> - Replaced with conference listings</li>
            <li>❌ <strong>Global Abstract Count</strong> - Now per-conference</li>
          </ul>
          
          <h4>✅ Conference-Specific Features</h4>
          <ul>
            <li>✅ <strong>Two-Column Layout</strong> - Profile + conferences sidebar + main content</li>
            <li>✅ <strong>Conference-Specific Forms</strong> - Each conference shows its own forms</li>
            <li>✅ <strong>Per-Conference Progress</strong> - Track completion per conference, not globally</li>
            <li>✅ <strong>Flexible Form Configuration</strong> - Conferences can have different forms</li>
            <li>✅ <strong>Multi-Conference Support</strong> - Easy to manage multiple conferences</li>
          </ul>
        </div>
        
        <h3>13.7 Form Submission & Automatic Redirect</h3>
        
        <div class="alert alert-success">
          <h4>✨ Automatic Post-Submission Redirect</h4>
          <p>After submitting any conference form, users are <strong>automatically redirected back</strong> to the conference details page with updated completion status.</p>
          
          <h5>User Experience:</h5>
          <ol>
            <li>User submits registration form</li>
            <li>✅ Success message: "Your form has been submitted successfully!"</li>
            <li>Automatically redirected to <code>/participant/conference/123</code></li>
            <li>Registration card shows: <span class="text-success">✅ Completed</span></li>
            <li>Stats bar updates: "1/3 Forms Completed"</li>
            <li>Other forms now accessible</li>
          </ol>
          
          <h5>Benefits:</h5>
          <ul>
            <li>✅ User stays within conference context</li>
            <li>✅ Immediate visual feedback</li>
            <li>✅ Can proceed to next form seamlessly</li>
            <li>✅ Clear progress tracking</li>
          </ul>
          
          <p><strong>Technical Details:</strong> See Section 14 for implementation.</p>
        </div>
        
        <h3>13.8 Admin Configuration for Participant Access</h3>
        
        <h4>Enabling Participant Registration:</h4>
        <ol>
          <li>Create conference node at <code>/node/add/conference</code></li>
          <li>Set conference status to "Registration Open"</li>
          <li>Assign registration webform in <code>field_registration_form</code></li>
          <li>(Optional) Assign abstract and travel forms</li>
          <li>Publish the conference</li>
        </ol>
        
        <h4>User Role Assignment:</h4>
        <ul>
          <li><strong>Automatic:</strong> New registrations automatically get "Participant" role (via <code>hook_user_insert()</code>)</li>
          <li><strong>Manual:</strong> Admin can assign "Participant" role at <code>/admin/people</code></li>
        </ul>
        
        <h4>Testing Participant Workflow:</h4>
        <ol>
          <li>Create test participant account</li>
          <li>Login as participant → Visit <code>/participant/conference-dashboard</code></li>
          <li>Verify upcoming conferences appear</li>
          <li>Register for a conference</li>
          <li>Verify conference moves to "My Conferences"</li>
          <li>Check form completion status</li>
          <li>Submit abstract/travel forms</li>
          <li>Verify status updates</li>
        </ol>
      </section>
      
      <section id="conference-forms-urls" class="guide-section">
        <h2>🔗 14. Conference Forms URL Structure</h2>
        
        <div class="alert alert-success">
          <h4>✨ Clean & Semantic URLs</h4>
          <p>All conference forms use clean, RESTful URLs following the pattern: <code>/conference/{conference_id}/{form_type}</code></p>
          <p><strong>Example:</strong> <code>/conference/493/abstract</code> instead of <code>/webform/abstract_submission/add?conference=493</code></p>
        </div>
        
        <h3 id="forms-overview">14.1 Overview & Benefits</h3>
        
        <h4>URL Pattern</h4>
        <pre class="code-example">/conference/{conference_id}/{form_type}

Examples:
• /conference/493/register       → Conference Registration
• /conference/493/abstract       → Abstract Submission
• /conference/493/travel         → Travel Arrangements
• /conference/493/accommodations → Accommodation Request
• /conference/493/payment        → Payment Proof Upload</pre>
        
        <h4>Benefits</h4>
        <ul>
          <li><strong>Clean & Semantic:</strong> Easy to remember and understand</li>
          <li><strong>RESTful Design:</strong> Resource-based structure with clear hierarchy</li>
          <li><strong>User-Friendly:</strong> Self-documenting, easy to share and bookmark</li>
          <li><strong>SEO-Friendly:</strong> Descriptive URLs without query parameters</li>
          <li><strong>Consistent:</strong> All forms follow the same pattern</li>
        </ul>
        
        <h3 id="forms-available">14.2 Available Conference Forms</h3>
        
        <table class="guide-table">
          <thead>
            <tr>
              <th>Form Type</th>
              <th>URL Pattern</th>
              <th>Field Reference</th>
              <th>Registration Required</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Registration</strong></td>
              <td><code>/conference/{id}/register</code></td>
              <td><code>field_registration_form</code></td>
              <td>❌ No (entry point)</td>
            </tr>
            <tr>
              <td><strong>Abstract</strong></td>
              <td><code>/conference/{id}/abstract</code></td>
              <td><code>field_abstract_submission_form</code></td>
              <td>✅ Yes</td>
            </tr>
            <tr>
              <td><strong>Travel</strong></td>
              <td><code>/conference/{id}/travel</code></td>
              <td><code>field_travel_form</code></td>
              <td>✅ Yes</td>
            </tr>
            <tr>
              <td><strong>Accommodations</strong></td>
              <td><code>/conference/{id}/accommodations</code></td>
              <td><code>field_accommodations_form</code></td>
              <td>✅ Yes</td>
            </tr>
            <tr>
              <td><strong>Payment</strong></td>
              <td><code>/conference/{id}/payment</code></td>
              <td><code>field_payment_form</code></td>
              <td>✅ Yes</td>
            </tr>
          </tbody>
        </table>
        
        <h3 id="forms-access-control">14.3 Access Control Flow</h3>
        
        <p>Each form URL goes through multiple security checks:</p>
        
        <pre class="code-example">User accesses /conference/493/abstract
    ↓
[1] Route Access Check (ConferenceRegistrationController::access)
    ✓ Is node a conference?
    ✓ Is conference published?
    ✓ Does user have \'access content\' permission?
    ↓
[2] Controller Method (conferenceAbstract)
    ✓ Is user logged in?
    ✓ Does conference have abstract form field?
    ✓ Does webform exist?
    ↓
[3] Webform Access Check
    ✓ Does webform allow participant role to create submissions?
    ✓ Does user have webform submission permissions?
    ↓
[4] Registration Check (except for registration form)
    ✓ Has user completed conference registration?
    ↓
[5] Render Form
    ✓ Use $webform->getSubmissionForm() with source entity
    ✓ Attach conference_id and entity_type for redirect</pre>
        
        <h4>Required Permissions for Participant Role</h4>
        <ul>
          <li><code>access content</code> - View published content</li>
          <li><code>access conference content</code> - Access conference pages</li>
          <li><code>access participant dashboard</code> - Access participant dashboard</li>
          <li><code>view own webform submission</code> - View own submissions</li>
          <li><code>edit own webform submission</code> - Edit own submissions</li>
          <li><code>delete own webform submission</code> - Delete own submissions</li>
        </ul>
        
        <h3 id="forms-registration-workflow">14.4 Registration-First Workflow</h3>
        
        <div class="info-box">
          <h4>Important: Registration Required</h4>
          <p>All forms except <code>/conference/{id}/register</code> require the user to complete conference registration first.</p>
        </div>
        
        <h4>Workflow Diagram</h4>
        <pre class="code-example">User clicks "Submit Abstract" button
    ↓
System checks: Has user registered for this conference?
    ↓
    ├─ NO  → Show "Registration Required" message
    │        Provide link to /conference/{id}/register
    │        User completes registration
    │        Redirected back to abstract form
    │
    └─ YES → Show abstract submission form
             User completes and submits
             Redirected to /participant/conference/{id}</pre>
        
        <h4>Error Messages</h4>
        
        <div class="example-box">
          <h5>Registration Required</h5>
          <pre>┌──────────────────────────────────────┐
│ ⚠️ Registration Required             │
│                                      │
│ You must complete the conference     │
│ registration before accessing this   │
│ form.                                │
│                                      │
│ [Complete Registration First]        │
│ ← Back to Conference Dashboard       │
└──────────────────────────────────────┘</pre>
        </div>
        
        <div class="example-box">
          <h5>Access Denied</h5>
          <pre>┌──────────────────────────────────────┐
│ 🚫 Access Denied                     │
│                                      │
│ You do not have permission to submit │
│ this form. Please ensure you have    │
│ registered for the conference first. │
│                                      │
│ ← Return to Conference Dashboard     │
└──────────────────────────────────────┘</pre>
        </div>
        
        <div class="example-box">
          <h5>Form Not Available</h5>
          <pre>┌──────────────────────────────────────┐
│ ⚠️ Abstract Submission Not Available │
│                                      │
│ Abstract submission is not currently │
│ available for this conference.       │
│                                      │
│ ← Back to Conference Dashboard       │
└──────────────────────────────────────┘</pre>
        </div>
        
        <h3 id="forms-testing">14.5 Testing Checklist</h3>
        
        <h4>For Each Form URL:</h4>
        
        <table class="guide-table">
          <thead>
            <tr>
              <th>Test Scenario</th>
              <th>Expected Behavior</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Logged Out User</strong></td>
              <td>Redirects to login page with destination parameter</td>
            </tr>
            <tr>
              <td><strong>No Participant Role</strong></td>
              <td>Shows access denied message</td>
            </tr>
            <tr>
              <td><strong>No Registration</strong></td>
              <td>Shows "Registration Required" (except /register)</td>
            </tr>
            <tr>
              <td><strong>Registered Participant</strong></td>
              <td>Form displays correctly, can submit</td>
            </tr>
            <tr>
              <td><strong>After Submission</strong></td>
              <td>Redirects to /participant/conference/{id}</td>
            </tr>
            <tr>
              <td><strong>Abstract Resubmission</strong></td>
              <td>Shows "Already Submitted" message</td>
            </tr>
          </tbody>
        </table>
        
        <h4>Manual Testing Steps</h4>
        
        <ol>
          <li><strong>Create test participant:</strong>
            <pre><code>drush user:create testparticipant --mail=test@example.com --password=test123
drush user:role:add participant testparticipant</code></pre>
          </li>
          <li><strong>Test logged-out access:</strong> Visit <code>/conference/493/abstract</code> → Should redirect to login</li>
          <li><strong>Login and test registration required:</strong> Should show registration message</li>
          <li><strong>Complete registration:</strong> Visit <code>/conference/493/register</code> and submit</li>
          <li><strong>Test form access:</strong> Now <code>/conference/493/abstract</code> should show form</li>
          <li><strong>Submit form:</strong> Should redirect to <code>/participant/conference/493</code></li>
          <li><strong>Verify dashboard:</strong> Form should show "✅ Completed" status</li>
        </ol>
        
        <h4>Troubleshooting</h4>
        
        <div class="troubleshooting-box">
          <h5>Issue: "Access Denied" for registered participant</h5>
          <p><strong>Causes:</strong></p>
          <ul>
            <li>Participant role missing permissions</li>
            <li>Webform access settings too restrictive</li>
            <li>Cache needs clearing</li>
          </ul>
          <p><strong>Solutions:</strong></p>
          <pre><code># Check role permissions
drush config:get user.role.participant permissions

# Check webform access
drush config:get webform.webform.conference_abstract_test access

# Clear cache
drush cr</code></pre>
        </div>
        
        <div class="troubleshooting-box">
          <h5>Issue: Registration check fails even though registered</h5>
          <p><strong>Cause:</strong> Registration webform ID doesn\'t contain "registration"</p>
          <p><strong>Solution:</strong> Ensure registration webform ID includes "registration" in the name, or update the check in <code>userHasRegistered()</code> method</p>
        </div>
        
        <h4>Adding New Form Types</h4>
        
        <p>To add a new conference form type (e.g., "feedback"):</p>
        
        <ol>
          <li><strong>Add field to Conference content type:</strong>
            <pre><code>Field name: field_feedback_form
Field type: Entity reference → Webform</code></pre>
          </li>
          <li><strong>Add route in avt_conference.routing.yml:</strong>
            <pre><code>avt_conference.conference_feedback:
  path: \'/conference/{node}/feedback\'
  defaults:
    _controller: \'\\Drupal\\avt_conference\\Controller\\ConferenceRegistrationController::conferenceFeedback\'
    _title: \'Conference Feedback\'
  requirements:
    _custom_access: \'\\Drupal\\avt_conference\\Controller\\ConferenceRegistrationController::access\'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]</code></pre>
          </li>
          <li><strong>Add controller method:</strong>
            <pre><code>public function conferenceFeedback(NodeInterface $node) {
  return $this->renderConferenceForm(
    $node,
    \'field_feedback_form\',
    \'Conference Feedback\',
    \'feedback\',
    \'Please share your conference experience.\'
  );
}</code></pre>
          </li>
          <li><strong>Clear cache:</strong>
            <pre><code>drush cr</code></pre>
          </li>
        </ol>
        
        <p>✅ Done! Your new form is now available at <code>/conference/{id}/feedback</code></p>
        
        <div class="best-practice-box">
          <h4>💡 Best Practices</h4>
          <ul>
            <li>Use descriptive, singular form types: <code>/abstract</code>, <code>/travel</code>, <code>/payment</code></li>
            <li>Keep URLs lowercase and use hyphens for multi-word types: <code>/payment-proof</code></li>
            <li>Configure webform access to allow "participant" role for create</li>
            <li>Set appropriate field reference name: <code>field_{form_type}_form</code></li>
            <li>Test with actual participant accounts before production</li>
            <li>Document new form types in this guide</li>
          </ul>
        </div>
      </section>
      
      <section id="conference-listing" class="guide-section">
        <h2>🔄 15. Automatic Form Redirect System</h2>
        
        <div class="alert alert-info">
          <h4>📘 For Administrators & Developers</h4>
          <p>This section explains how the automatic post-submission redirect system works, allowing users to be redirected back to the conference dashboard after form submission.</p>
        </div>
        
        <h3 id="redirect-overview">15.1 System Overview</h3>
        
        <h4>The Problem</h4>
        <p>By default, Drupal webforms show a generic confirmation page at <code>/form/{webform_id}/confirmation</code> after submission. This takes users out of the conference participant flow.</p>
        
        <h4>The Solution</h4>
        <p>The system uses an <strong>Event Subscriber</strong> to automatically detect conference-related form submissions and redirect users back to <code>/participant/conference/{nid}</code>.</p>
        
        <h4>User Flow:</h4>
        <pre class="code-example">1. User at /participant/conference/123 clicks "Register Now"
2. Redirected to /conference/123/register
3. Submits registration form
4. Instead of: /form/registration/confirmation ❌
5. Event Subscriber redirects to: /participant/conference/123 ✅
6. Success message displayed: "Your form has been submitted successfully!"
7. Registration card updates to show ✅ Completed
8. Stats bar updates: "1/3 Forms Completed"</pre>
        
        <h3 id="redirect-methods">15.2 Two Conference Assignment Methods</h3>
        
        <div class="info-box">
          <h4>How System Identifies Conference Forms</h4>
          <p>The redirect works when the system can identify which conference the submission belongs to. There are <strong>two methods</strong>:</p>
          
          <h5>Method 1: Source Entity (Recommended) ⭐</h5>
          <p><strong>When:</strong> Forms accessed through conference routes</p>
          <ul>
            <li><code>/conference/123/register</code></li>
            <li><code>/conference/123/abstract</code></li>
            <li><code>/conference/123/travel</code></li>
          </ul>
          
          <p><strong>How it works:</strong></p>
          <pre class="code-example">// In ConferenceRegistrationController.php
$webform_submission_form = \\Drupal::entityTypeManager()
  ->getFormObject(\'webform_submission\', \'add\')
  ->setEntity(\\Drupal::entityTypeManager()
    ->getStorage(\'webform_submission\')
    ->create([
      \'webform_id\' => $webform->id(),
      \'entity_type\' => \'node\',      // ← Links to node
      \'entity_id\' => $node->id(),    // ← Conference node ID
    ]));</pre>
          
          <p><strong>Benefits:</strong></p>
          <ul>
            <li>✅ Automatic - no manual configuration needed</li>
            <li>✅ Submission permanently linked to conference</li>
            <li>✅ Works with Drupal\'s built-in entity reference system</li>
          </ul>
          
          <h5>Method 2: Form Field Assignment</h5>
          <p><strong>When:</strong> Forms accessed directly (not through conference routes)</p>
          <ul>
            <li><code>/form/registration</code></li>
            <li><code>/webform/registration</code></li>
          </ul>
          
          <p><strong>How it works:</strong></p>
          <ol>
            <li>Add "Assign to Conference" field to webform (entity reference)</li>
            <li>User selects conference from dropdown when filling form</li>
            <li>Selection stored in submission data: <code>assign_to_conference = 123</code></li>
            <li>Event subscriber reads this field value</li>
          </ol>
          
          <p><strong>Configuration:</strong></p>
          <pre class="code-example">Structure → Webforms → Registration → Build tab
Add element:
  - Type: Entity Reference
  - Label: "Assign to Conference"
  - Machine name: assign_to_conference
  - Target type: Content (node)
  - Bundle: Conference</pre>
          
          <p><strong>When to use:</strong></p>
          <ul>
            <li>✅ Forms accessed directly by URL</li>
            <li>✅ Multi-purpose forms not conference-specific</li>
            <li>✅ Admin backdoor submissions</li>
          </ul>
        </div>
        
        <h3 id="redirect-event-subscriber">15.3 Event Subscriber Implementation</h3>
        
        <h4>File Location</h4>
        <p><code>web/modules/custom/avt_conference/src/EventSubscriber/WebformSubmissionCheckSubscriber.php</code></p>
        
        <h4>How It Works</h4>
        
        <div class="code-section">
          <h5>Step 1: Intercept Confirmation Page</h5>
          <pre class="code-example">public function onRequest(RequestEvent $event) {
  $route_name = $this->routeMatch->getRouteName();
  
  // Check if user is on confirmation page
  if ($route_name === \'entity.webform.confirmation\') {
    // Proceed with redirect logic
  }
}</pre>
          
          <h5>Step 2: Get Recent Submission</h5>
          <pre class="code-example">// Get the most recent submission for this user
$submission_storage = $this->entityTypeManager
  ->getStorage(\'webform_submission\');
  
$query = $submission_storage->getQuery()
  ->condition(\'webform_id\', $webform_id)
  ->condition(\'uid\', $this->currentUser->id())
  ->sort(\'created\', \'DESC\')
  ->range(0, 1)
  ->accessCheck(FALSE);
  
$submission_ids = $query->execute();
$submission = $submission_storage->load(reset($submission_ids));</pre>
          
          <h5>Step 3: Check Conference Link (Method 1)</h5>
          <pre class="code-example">// Check source entity (set by ConferenceRegistrationController)
$source_entity = $submission->getSourceEntity();

if ($source_entity && 
    $source_entity->getEntityTypeId() === \'node\' && 
    $source_entity->bundle() === \'conference\') {
  $conference_id = $source_entity->id();
}</pre>
          
          <h5>Step 4: Check Form Field (Method 2 - Fallback)</h5>
          <pre class="code-example">// If no source entity, check submission data for field
if (!$conference_id) {
  $submission_data = $submission->getData();
  if (!empty($submission_data[\'assign_to_conference\'])) {
    $conference_id = $submission_data[\'assign_to_conference\'];
  }
}</pre>
          
          <h5>Step 5: Execute Redirect</h5>
          <pre class="code-example">// Redirect if conference is identified
if ($conference_id) {
  $url = \\Drupal\\Core\\Url::fromRoute(
    \'avt_conference.participant_conference_details\',
    [\'node\' => $conference_id]
  );
  
  $this->messenger->addStatus(
    $this->t(\'Your form has been submitted successfully!\')
  );
  
  $response = new RedirectResponse($url->toString());
  $event->setResponse($response);
}</pre>
        </div>
        
        <h3 id="redirect-developer-guide">15.4 Developer Guide</h3>
        
        <h4>For Developers: Adding New Form Types</h4>
        
        <div class="code-section">
          <h5>Option A: Use Conference Routes (Recommended)</h5>
          <p>Add a new route in <code>avt_conference.routing.yml</code>:</p>
          <pre class="code-example"># Conference payment form
avt_conference.conference_payment:
  path: \'/conference/{node}/payment\'
  defaults:
    _controller: \'\\Drupal\\avt_conference\\Controller\\ConferenceRegistrationController::conferencePayment\'
    _title: \'Payment Proof\'
  requirements:
    _custom_access: \'\\Drupal\\avt_conference\\Controller\\ConferenceRegistrationController::access\'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]</pre>
          
          <p>Add controller method:</p>
          <pre class="code-example">public function conferencePayment(NodeInterface $node) {
  $webform = $node->get(\'field_payment_form\')->entity;
  
  // Set source entity - this enables automatic redirect!
  $webform_submission_form = \\Drupal::entityTypeManager()
    ->getFormObject(\'webform_submission\', \'add\')
    ->setEntity(\\Drupal::entityTypeManager()
      ->getStorage(\'webform_submission\')
      ->create([
        \'webform_id\' => $webform->id(),
        \'entity_type\' => \'node\',     // ← Key line
        \'entity_id\' => $node->id(),   // ← Key line
      ]));
  
  $build[\'webform\'] = \\Drupal::formBuilder()
    ->getForm($webform_submission_form);
  
  return $build;
}</pre>
          
          <p><strong>Result:</strong> Automatic redirect works without any additional code! ✨</p>
          
          <h5>Option B: Add "Assign to Conference" Field</h5>
          <ol>
            <li>Go to Structure → Webforms → [Your Form] → Build</li>
            <li>Add element: Entity Reference</li>
            <li>Configure:
              <ul>
                <li>Label: "Assign to Conference"</li>
                <li>Machine name: <code>assign_to_conference</code></li>
                <li>Target: Content (node)</li>
                <li>Bundle: Conference</li>
              </ul>
            </li>
            <li>Save</li>
          </ol>
          
          <p>Event subscriber will automatically detect this field and redirect! ✨</p>
        </div>
        
        <h4>Testing the Redirect</h4>
        
        <ol>
          <li><strong>Clear Cache:</strong> <code>lando drush cr</code></li>
          <li><strong>Test Method 1 (Source Entity):</strong>
            <ul>
              <li>Visit <code>/participant/conference/123</code></li>
              <li>Click "Register Now"</li>
              <li>Fill and submit form</li>
              <li>Should redirect to <code>/participant/conference/123</code> ✅</li>
            </ul>
          </li>
          <li><strong>Test Method 2 (Form Field):</strong>
            <ul>
              <li>Visit <code>/form/registration</code> directly</li>
              <li>Select conference from "Assign to Conference" dropdown</li>
              <li>Fill and submit form</li>
              <li>Should redirect to <code>/participant/conference/123</code> ✅</li>
            </ul>
          </li>
        </ol>
        
        <h4>Troubleshooting</h4>
        
        <div class="troubleshooting">
          <h5>Problem: Redirect Not Working</h5>
          
          <p><strong>Check 1: Cache Cleared?</strong></p>
          <pre>lando drush cr</pre>
          
          <p><strong>Check 2: Event Subscriber Registered?</strong></p>
          <pre>lando drush debug:event-subscriber | grep WebformSubmissionCheckSubscriber</pre>
          
          <p><strong>Check 3: Source Entity Set?</strong></p>
          <pre class="code-example">// In your controller, verify:
$submission = $webform_submission_form->getEntity();
$source = $submission->getSourceEntity();
dpm($source); // Should show conference node</pre>
          
          <p><strong>Check 4: Form Field Exists?</strong></p>
          <ul>
            <li>Go to webform → Build tab</li>
            <li>Verify field name is exactly: <code>assign_to_conference</code></li>
            <li>Verify field type is: Entity Reference to Conference nodes</li>
          </ul>
          
          <p><strong>Check 5: Watch Logs</strong></p>
          <pre>lando drush watchdog:show --tail</pre>
        </div>
        
        <h4>Benefits of This Approach</h4>
        
        <ul>
          <li>✅ <strong>No Handler Needed:</strong> Works without custom webform handlers</li>
          <li>✅ <strong>Automatic:</strong> Works for all conference-linked forms</li>
          <li>✅ <strong>Two Methods:</strong> Supports both route-based and direct access</li>
          <li>✅ <strong>Flexible:</strong> Easy to add new form types</li>
          <li>✅ <strong>User-Friendly:</strong> Keeps users in conference context</li>
          <li>✅ <strong>Future-Proof:</strong> Works with any number of conferences</li>
        </ul>
      </section>
      
      <section id="conference-listing" class="guide-section">
        <h2>🌐 15. Conference Listing & Landing Pages</h2>
        <p>Public conference listing available at <a href="/conferences">/conferences</a></p>
        <p>Create landing pages using Layout Builder with pre-built CSS/JS assets.</p>
      </section>
      
      <section id="production-deployment" class="guide-section">
        <h2>🚀 16. Production Deployment</h2>
        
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
        <h2>🔧 17. Troubleshooting</h2>
        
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
        <h2>❓ 18. Frequently Asked Questions</h2>
        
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
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📚 Conference Management System - Documentation</h1>
          <p>Complete guide, setup instructions, and navigation help</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">📚</span>
          <span class="role-text">Documentation</span>
        </div>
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
        
        <!-- Abstract Submission Workflow System -->
        <div id="abstract-workflow" class="guide-section">
          <h2>18. Abstract Submission Workflow System</h2>
          
          <div id="abstract-overview" class="subsection">
            <h3>18.1 System Overview</h3>
            <p>The abstract workflow system provides complete lifecycle management for conference abstracts from submission through acceptance/rejection with version control and revision capabilities.</p>
            
            <h4>Key Features:</h4>
            <ul>
              <li>✅ Automatic tracking of all abstract submissions</li>
              <li>📊 Multi-stage status workflow (Pending → Under Review → Reviewed → Decision)</li>
              <li>📝 Version control with complete change history</li>
              <li>✏️ Revision workflow when modifications are needed</li>
              <li>📧 Automatic email notifications to participants</li>
              <li>👥 Optional reviewer assignment and rating system</li>
              <li>📈 Admin dashboard with statistics and filters</li>
            </ul>
            
            <h4>Database Tables:</h4>
            <ul>
              <li><code>avt_conference_abstract_submissions</code> - Main submission records with versioning</li>
              <li><code>avt_conference_abstract_status_history</code> - Complete audit trail of status changes</li>
              <li><code>avt_conference_admin_decisions</code> - Admin decision records with feedback</li>
              <li><code>avt_conference_abstract_reviews</code> - Optional reviewer evaluations (enhanced)</li>
            </ul>
          </div>

          <div id="abstract-participant" class="subsection">
            <h3>18.2 Participant Experience</h3>
            
            <h4>Step 1: Submit Abstract</h4>
            <pre class="code-block">
URL: /conference/{conference_id}/abstract

1. Fill out abstract form (title, text, keywords, etc.)
2. Submit form
3. Handler automatically creates tracking record
4. Status set to: "pending" (📋 Submitted - Pending Review)</pre>

            <h4>Step 2: View Status on Dashboard</h4>
            <pre class="code-block">
URL: /participant/conference/{conference_id}

Status Display Examples:
┌─────────────────────────────────────────────┐
│ 📝 Abstract Submission                      │
│                                              │
│ 📋 Submitted - Pending Review                │
│ Version 1 • Submitted Dec 7, 2025            │
│                                              │
│ Your abstract has been submitted and is     │
│ waiting for review assignment.              │
└─────────────────────────────────────────────┘</pre>

            <h4>Status Badge Colors:</h4>
            <ul>
              <li>🔵 <strong>Blue (Info)</strong> - Pending / Submitted</li>
              <li>🔷 <strong>Primary Blue</strong> - Under Review</li>
              <li>⚫ <strong>Gray</strong> - Reviewed (awaiting decision)</li>
              <li>🟢 <strong>Green</strong> - Accepted</li>
              <li>🔴 <strong>Red</strong> - Rejected</li>
              <li>🟡 <strong>Yellow</strong> - Revision Required</li>
            </ul>

            <h4>Step 3: If Revision Required</h4>
            <pre class="code-block">
Dashboard shows:
┌─────────────────────────────────────────────┐
│ ✏️ Revision Required                        │
│                                              │
│ ⚠️ Action Required:                         │
│ Please expand the methodology section       │
│ with at least 500 words and include refs.  │
│                                              │
│ [Edit & Resubmit Button]                    │
│ [View History Link]                         │
└─────────────────────────────────────────────┘</pre>

            <p>Click "Edit & Resubmit" → Modify abstract → Submit → New version created automatically</p>
          </div>

          <div id="abstract-admin" class="subsection">
            <h3>18.3 Admin Dashboard</h3>
            
            <h4>Access Admin Dashboard</h4>
            <pre class="code-block">
URL: /conference-admin/conference/{conference_id}/abstracts
Permission: "access admin dashboard"</pre>

            <h4>Dashboard Features:</h4>
            <div class="info-box">
              <h5>📊 Statistics Cards</h5>
              <pre>
┌─────────┬──────────┬──────────┬──────────┐
│ Total   │ Pending  │ Accepted │ Rejected │
│   15    │    8     │    5     │    2     │
└─────────┴──────────┴──────────┴──────────┘</pre>
            </div>

            <div class="info-box">
              <h5>🔍 Filter Tabs</h5>
              <ul>
                <li>All Submissions</li>
                <li>Pending</li>
                <li>Under Review</li>
                <li>Reviewed</li>
                <li>Accepted</li>
                <li>Rejected</li>
                <li>Revision Required</li>
              </ul>
            </div>

            <div class="info-box">
              <h5>📋 Submissions Table</h5>
              <pre>
ID | Title           | Author      | Status        | Actions
1  | AI in Medicine  | John Doe    | Pending       | [View] [Decide]
2  | Machine Learn   | Jane Smith  | Under Review  | [View] [Decide]
3  | Data Science    | Bob Jones   | Accepted      | [View]</pre>
            </div>
          </div>

          <div id="abstract-decisions" class="subsection">
            <h3>18.4 Making Decisions</h3>
            
            <h4>Decision Form</h4>
            <pre class="code-block">
URL: /admin/conference/abstract/{abstract_id}/decision
Access: Click "Decide" button from admin dashboard</pre>

            <div class="warning-box">
              <h5>Decision Form Fields:</h5>
              <ol>
                <li><strong>Decision (Required)</strong>
                  <ul>
                    <li>⚪ Accept</li>
                    <li>⚪ Reject</li>
                    <li>⚪ Revision Required</li>
                  </ul>
                </li>
                <li><strong>Admin Comments</strong> (visible to participant)
                  <ul>
                    <li>General feedback about the abstract</li>
                    <li>Reasons for decision</li>
                    <li>Shown in participant dashboard</li>
                  </ul>
                </li>
                <li><strong>Revision Instructions</strong> (only if revision required)
                  <ul>
                    <li>Specific changes needed</li>
                    <li>What to add/modify/remove</li>
                    <li>Shown prominently with warning badge</li>
                  </ul>
                </li>
              </ol>
            </div>

            <h4>What Happens After Decision:</h4>
            <pre class="code-block">
1. Decision record saved to: avt_conference_admin_decisions
2. Status updated in: avt_conference_abstract_submissions
3. Status change logged in: avt_conference_abstract_status_history
4. Email sent to participant with decision details
5. Dashboard updated with new status and badges</pre>

            <h4>Status Transitions:</h4>
            <pre class="code-block">
pending → reviewed → accepted
                   → rejected
                   → revision_required → pending (after resubmit)</pre>
          </div>

          <div id="abstract-revisions" class="subsection">
            <h3>18.5 Revision Workflow</h3>
            
            <h4>Complete Revision Cycle:</h4>
            <ol>
              <li><strong>Admin Requests Revision</strong>
                <pre class="code-block">
Decision: "Revision Required"
Admin Comments: "Good start but needs expansion"
Revision Instructions: "Add 2 more references and expand methodology by 300 words"

Result:
- Status: revision_required
- Email sent to participant
- "Edit & Resubmit" button appears on dashboard</pre>
              </li>

              <li><strong>Participant Edits Abstract</strong>
                <pre class="code-block">
1. Click "Edit & Resubmit" button
2. Redirected to: /conference/{conference_id}/abstract
3. Form pre-filled with current content
4. Make changes
5. Submit form</pre>
              </li>

              <li><strong>New Version Created Automatically</strong>
                <pre class="code-block">
System automatically:
1. Marks old version: is_latest_version = 0
2. Creates new version:
   - version_number = 2
   - parent_version_id = 1 (links to previous)
   - is_latest_version = 1
   - status = "pending"
3. Logs version creation
4. Admin can review again</pre>
              </li>

              <li><strong>View Version History</strong>
                <pre class="code-block">
URL: /conference/abstract/{submission_id}/versions

Timeline Display:
┌─────────────────────────────────────────┐
│ Version 2 (Latest) - Status: Pending    │
│ ├─ Submitted: Dec 7, 2025 9:30 PM      │
│ └─ Changes: Added 2 references          │
│                                          │
│ Version 1 - Status: Revision Required   │
│ ├─ Submitted: Dec 7, 2025 8:37 PM      │
│ ├─ Decision: Revision Required          │
│ └─ Admin: "Need more methodology"       │
└─────────────────────────────────────────┘</pre>
              </li>

              <li><strong>Compare Versions</strong>
                <pre class="code-block">
URL: /conference/abstract/{submission_id}/compare?v1=1&v2=2

Side-by-side comparison showing:
- Highlighted changes
- Added/removed content
- Version metadata</pre>
              </li>
            </ol>
          </div>

          <div id="abstract-status" class="subsection">
            <h3>18.6 Status Meanings & Actions</h3>
            
            <table class="guide-table">
              <thead>
                <tr>
                  <th>Status</th>
                  <th>Icon</th>
                  <th>Meaning</th>
                  <th>Participant Can</th>
                  <th>Admin Can</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><strong>pending</strong></td>
                  <td>📋</td>
                  <td>Just submitted, waiting for review assignment</td>
                  <td>View status, View history</td>
                  <td>Assign reviewers, Make decision</td>
                </tr>
                <tr>
                  <td><strong>under_review</strong></td>
                  <td>👀</td>
                  <td>Assigned to reviewers, evaluation in progress</td>
                  <td>View status</td>
                  <td>View reviews, Make decision</td>
                </tr>
                <tr>
                  <td><strong>reviewed</strong></td>
                  <td>✓</td>
                  <td>All reviews completed, awaiting admin decision</td>
                  <td>View status</td>
                  <td>View all reviews, Make final decision</td>
                </tr>
                <tr>
                  <td><strong>accepted</strong></td>
                  <td>✅</td>
                  <td>Abstract accepted for conference</td>
                  <td>View acceptance, View history</td>
                  <td>View only</td>
                </tr>
                <tr>
                  <td><strong>rejected</strong></td>
                  <td>❌</td>
                  <td>Abstract not accepted</td>
                  <td>View decision, View feedback</td>
                  <td>View only</td>
                </tr>
                <tr>
                  <td><strong>revision_required</strong></td>
                  <td>✏️</td>
                  <td>Changes needed, can resubmit</td>
                  <td>Edit & Resubmit, View instructions</td>
                  <td>View, Monitor resubmission</td>
                </tr>
              </tbody>
            </table>

            <h4>Testing the Workflow:</h4>
            <pre class="code-block">
# 1. Submit a test abstract as participant
Visit: /conference/493/abstract
Fill form and submit

# 2. Check admin dashboard
Visit: /conference-admin/conference/493/abstracts
Verify submission appears in "Pending" tab

# 3. Make a decision
Click "Decide" button
Select "Revision Required"
Add feedback and instructions
Submit decision

# 4. Check participant dashboard
Visit: /participant/conference/493
Verify "Revision Required" status shows
Verify "Edit & Resubmit" button appears

# 5. Test revision
Click "Edit & Resubmit"
Modify abstract
Submit
Verify new version created

# 6. View history
Visit: /conference/abstract/{sid}/versions
Verify both versions show
Verify status timeline displays</pre>

            <div class="success-box">
              <h5>✅ Best Practices:</h5>
              <ul>
                <li>Always provide clear, actionable feedback in admin comments</li>
                <li>Be specific in revision instructions (what to add/change)</li>
                <li>Check version history before making decisions on resubmissions</li>
                <li>Use the review system for multi-reviewer evaluation</li>
                <li>Monitor the dashboard statistics to track progress</li>
                <li>Send decisions promptly to maintain good participant experience</li>
              </ul>
            </div>
          </div>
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
