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
   * Admin content creation tools page.
   */
  public function adminContentTools() {
    $build = [];

    // Check if user has permission to administer content types
    if (!$this->currentUser()->hasPermission('administer content types')) {
      $build['access_denied'] = [
        '#markup' => '<div class="alert alert-danger">Access Denied: You need content administration permissions to use these tools.</div>',
      ];
      return $build;
    }

    $build['header'] = [
      '#markup' => '<div class="admin-tools-header">
        <h1>🛠️ Admin Content Creation Tools</h1>
        <p>Create and manage content types, fields, and forms for the internship system.</p>
      </div>',
    ];

    $build['quick_actions'] = [
      '#markup' => $this->getQuickActions(),
    ];

    $build['field_templates'] = [
      '#markup' => $this->getFieldTemplates(),
    ];

    $build['content_type_wizard'] = [
      '#markup' => $this->getContentTypeWizard(),
    ];

    $build['#attached']['library'][] = 'avt_internship/admin-tools';

    return $build;
  }

  /**
   * Generate quick action buttons.
   */
  protected function getQuickActions() {
    return '<div class="quick-actions-section">
      <h2>⚡ Quick Actions</h2>
      <div class="actions-grid">
        <div class="action-card">
          <h3>🏗️ Content Types</h3>
          <div class="action-buttons">
            <a href="/admin/structure/types" class="btn btn-primary">Manage Content Types</a>
            <a href="/admin/structure/types/add" class="btn btn-success">Create New Type</a>
          </div>
        </div>
        
        <div class="action-card">
          <h3>📝 Fields</h3>
          <div class="action-buttons">
            <a href="/admin/reports/fields" class="btn btn-info">Field Usage Report</a>
            <a href="/admin/structure/types/manage/internship_topic/fields" class="btn btn-primary">Topic Fields</a>
            <a href="/admin/structure/types/manage/internship_application/fields" class="btn btn-primary">Application Fields</a>
          </div>
        </div>
        
        <div class="action-card">
          <h3>🏷️ Taxonomy</h3>
          <div class="action-buttons">
            <a href="/admin/structure/taxonomy" class="btn btn-primary">Manage Vocabularies</a>
            <a href="/admin/structure/taxonomy/add" class="btn btn-success">Create Vocabulary</a>
          </div>
        </div>
        
        <div class="action-card">
          <h3>📋 Webforms</h3>
          <div class="action-buttons">
            <a href="/admin/structure/webform" class="btn btn-primary">Manage Forms</a>
            <a href="/admin/structure/webform/add" class="btn btn-success">Create Form</a>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Generate field templates section.
   */
  protected function getFieldTemplates() {
    return '<div class="field-templates-section">
      <h2>📝 Field Configuration Templates</h2>
      <p>Use these pre-configured templates for common field types, including topic-specific configurations:</p>
      
      <div class="topic-templates-section">
        <h3>🎯 Topic-Specific Field Templates</h3>
        <div class="topic-templates-grid">
          <div class="template-card topic-template" data-field-type="topic-code">
            <h4>🏷️ Topic Code Field</h4>
            <div class="template-config">
              <strong>Configuration:</strong>
              <ul>
                <li>Type: Text (plain)</li>
                <li>Max Length: 50 characters</li>
                <li>Required: Yes</li>
                <li>Placeholder: AE01, CS15, ME07</li>
                <li>Validation: Unique within academic year</li>
              </ul>
              <strong>Use case:</strong> Unique topic identifiers like AE01, CS15
            </div>
          </div>
          
          <div class="template-card topic-template" data-field-type="academic-year">
            <h4>📅 Academic Year Field</h4>
            <div class="template-config">
              <strong>Configuration:</strong>
              <ul>
                <li>Type: List (text)</li>
                <li>Values: 2024-25|Academic Year 2024-25</li>
                <li>Widget: Select list</li>
                <li>Default: Current academic year</li>
              </ul>
              <strong>Use case:</strong> Annual topic management and filtering
            </div>
          </div>
          
          <div class="template-card topic-template" data-field-type="department-reference">
            <h4>🏢 Department Reference</h4>
            <div class="template-config">
              <strong>Configuration:</strong>
              <ul>
                <li>Type: Entity Reference (Taxonomy)</li>
                <li>Target: Department vocabulary</li>
                <li>Widget: Select list</li>
                <li>Required: Yes</li>
              </ul>
              <strong>Use case:</strong> Department-wise topic organization
            </div>
          </div>
          
          <div class="template-card topic-template" data-field-type="positions-field">
            <h4>👥 Positions Available</h4>
            <div class="template-config">
              <strong>Configuration:</strong>
              <ul>
                <li>Type: Number (integer)</li>
                <li>Min: 1, Max: 10</li>
                <li>Suffix: positions</li>
                <li>Default: 1</li>
              </ul>
              <strong>Use case:</strong> Track available student positions
            </div>
          </div>
          
          <div class="template-card topic-template" data-field-type="topic-status">
            <h4>📊 Topic Status Field</h4>
            <div class="template-config">
              <strong>Configuration:</strong>
              <ul>
                <li>Type: List (text)</li>
                <li>Values: draft|Draft, active|Active, filled|Filled</li>
                <li>Widget: Select list</li>
                <li>Default: draft</li>
              </ul>
              <strong>Use case:</strong> Topic lifecycle management
            </div>
          </div>
          
          <div class="template-card topic-template" data-field-type="eligibility">
            <h4>✅ Eligibility Criteria</h4>
            <div class="template-config">
              <strong>Configuration:</strong>
              <ul>
                <li>Type: Text (formatted, long)</li>
                <li>Format: Basic HTML</li>
                <li>Widget: Text area (4 rows)</li>
                <li>Required: Yes</li>
              </ul>
              <strong>Use case:</strong> Student qualification requirements
            </div>
          </div>
        </div>
      </div>
      
      <div class="templates-grid">
        <div class="template-card" data-field-type="text">
          <h3>📝 Basic Text Field</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: Text (plain)</li>
              <li>Max Length: 255 characters</li>
              <li>Widget: Text field</li>
              <li>Required: Optional</li>
            </ul>
            <strong>Best for:</strong> Names, titles, short codes
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="text-plain">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="textarea">
          <h3>📄 Description Field</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: Text (formatted, long)</li>
              <li>Text Format: Basic HTML</li>
              <li>Widget: Text area with summary</li>
              <li>Rows: 5</li>
            </ul>
            <strong>Best for:</strong> Detailed descriptions, prerequisites
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="text-long">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="date">
          <h3>📅 Date Field</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: Date</li>
              <li>Widget: HTML5 Date</li>
              <li>Default: None</li>
              <li>Validation: Future dates only</li>
            </ul>
            <strong>Best for:</strong> Deadlines, start dates, events
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="date">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="integer">
          <h3>🔢 Number Field</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: Number (integer)</li>
              <li>Min: 1, Max: 999</li>
              <li>Step: 1</li>
              <li>Suffix: Optional unit</li>
            </ul>
            <strong>Best for:</strong> Counts, durations, quantities
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="integer">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="entity-reference-user">
          <h3>👤 User Reference</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: Entity Reference</li>
              <li>Target: User</li>
              <li>Widget: Autocomplete</li>
              <li>Filter: By role</li>
            </ul>
            <strong>Best for:</strong> Faculty, supervisors, candidates
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="user-ref">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="list-text">
          <h3>📊 Status/List Field</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: List (text)</li>
              <li>Widget: Select list</li>
              <li>Values: key|label format</li>
              <li>Default: First option</li>
            </ul>
            <strong>Best for:</strong> Status, types, categories
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="list-text">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="file">
          <h3>📁 File Upload</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: File</li>
              <li>Extensions: pdf, doc, docx</li>
              <li>Max Size: 25MB</li>
              <li>Storage: Private</li>
            </ul>
            <strong>Best for:</strong> Documents, reports, certificates
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="file">Copy Configuration</button>
          </div>
        </div>
        
        <div class="template-card" data-field-type="entity-reference-taxonomy">
          <h3>🏷️ Taxonomy Reference</h3>
          <div class="template-config">
            <strong>Configuration:</strong>
            <ul>
              <li>Type: Entity Reference</li>
              <li>Target: Taxonomy term</li>
              <li>Widget: Select list</li>
              <li>Create terms: No</li>
            </ul>
            <strong>Best for:</strong> Departments, categories, tags
            <button class="btn btn-sm btn-outline-primary copy-config" data-config="taxonomy-ref">Copy Configuration</button>
          </div>
        </div>
      </div>
      
      <div class="config-instructions">
        <h3>📋 How to Use Templates</h3>
        <ol>
          <li>Navigate to your content type\'s "Manage fields" page</li>
          <li>Click "Add field" and select the appropriate field type</li>
          <li>Use the configuration values from the templates above</li>
          <li>Customize labels, help text, and validation as needed</li>
          <li>Save and configure the field display settings</li>
        </ol>
      </div>
    </div>';
  }

  /**
   * Generate content type creation wizard.
   */
  protected function getContentTypeWizard() {
    return '<div class="content-type-wizard">
      <h2>🧙‍♂️ Content Type Creation Wizard</h2>
      
      <div class="wizard-steps">
        <div class="step-indicator">
          <div class="step active" data-step="1">1</div>
          <div class="step" data-step="2">2</div>
          <div class="step" data-step="3">3</div>
          <div class="step" data-step="4">4</div>
          <div class="step" data-step="5">5</div>
        </div>
        
        <div class="wizard-content">
          <div class="step-content active" data-step="1">
            <h3>Step 1: Choose Content Type Purpose</h3>
            <div class="purpose-options">
              <label class="purpose-option">
                <input type="radio" name="purpose" value="internship-topic">
                <div class="option-card">
                  <h4>📚 Internship Topic</h4>
                  <p>Faculty-created research topics for summer internships</p>
                </div>
              </label>
              
              <label class="purpose-option">
                <input type="radio" name="purpose" value="application">
                <div class="option-card">
                  <h4>📝 Application</h4>
                  <p>Student applications for internship programs</p>
                </div>
              </label>
              
              <label class="purpose-option">
                <input type="radio" name="purpose" value="evaluation">
                <div class="option-card">
                  <h4>📊 Evaluation</h4>
                  <p>Faculty evaluation forms for student performance</p>
                </div>
              </label>
              
              <label class="purpose-option">
                <input type="radio" name="purpose" value="custom">
                <div class="option-card">
                  <h4>🔧 Custom</h4>
                  <p>Custom content type with manual field selection</p>
                </div>
              </label>
            </div>
            <button class="btn btn-primary next-step">Next →</button>
          </div>
          
          <div class="step-content" data-step="2">
            <h3>Step 2: Basic Information</h3>
            <div class="form-group">
              <label>Content Type Name:</label>
              <input type="text" id="ct-name" class="form-control" placeholder="e.g., Research Project">
            </div>
            <div class="form-group">
              <label>Machine Name:</label>
              <input type="text" id="ct-machine-name" class="form-control" placeholder="research_project">
            </div>
            <div class="form-group">
              <label>Description:</label>
              <textarea id="ct-description" class="form-control" rows="3" placeholder="Brief description of this content type\'s purpose"></textarea>
            </div>
            <button class="btn btn-secondary prev-step">← Previous</button>
            <button class="btn btn-primary next-step">Next →</button>
          </div>
          
          <div class="step-content" data-step="3">
            <h3>Step 3: Select Fields</h3>
            <div class="fields-selection">
              <p>Select the fields needed for your content type:</p>
              <!-- Field selection checkboxes will be populated based on purpose -->
              <div id="field-selection-container">
                <!-- Dynamic content based on selected purpose -->
              </div>
            </div>
            <button class="btn btn-secondary prev-step">← Previous</button>
            <button class="btn btn-primary next-step">Next →</button>
          </div>
          
          <div class="step-content" data-step="4">
            <h3>Step 4: Configure Permissions</h3>
            <div class="permissions-config">
              <div class="permission-group">
                <h4>Who can create this content?</h4>
                <label><input type="checkbox" value="faculty"> Faculty</label>
                <label><input type="checkbox" value="coordinator"> Coordinators</label>
                <label><input type="checkbox" value="admin"> Administrators</label>
                <label><input type="checkbox" value="student"> Students</label>
              </div>
              
              <div class="permission-group">
                <h4>Who can edit this content?</h4>
                <label><input type="checkbox" value="author"> Content author</label>
                <label><input type="checkbox" value="faculty"> Any faculty</label>
                <label><input type="checkbox" value="admin"> Administrators only</label>
              </div>
              
              <div class="permission-group">
                <h4>Who can view this content?</h4>
                <label><input type="checkbox" value="public"> Public (anonymous users)</label>
                <label><input type="checkbox" value="authenticated"> All logged-in users</label>
                <label><input type="checkbox" value="restricted"> Restricted by role</label>
              </div>
            </div>
            <button class="btn btn-secondary prev-step">← Previous</button>
            <button class="btn btn-primary next-step">Next →</button>
          </div>
          
          <div class="step-content" data-step="5">
            <h3>Step 5: Review & Create</h3>
            <div class="review-summary">
              <h4>Content Type Summary:</h4>
              <div id="review-content">
                <!-- Summary will be populated dynamically -->
              </div>
            </div>
            
            <div class="creation-options">
              <h4>Creation Options:</h4>
              <label><input type="radio" name="create-method" value="manual" checked> 
                Generate configuration instructions (recommended)</label>
              <label><input type="radio" name="create-method" value="automatic"> 
                Attempt automatic creation (requires additional permissions)</label>
            </div>
            
            <button class="btn btn-secondary prev-step">← Previous</button>
            <button class="btn btn-success create-content-type">🎯 Create Content Type</button>
          </div>
        </div>
      </div>
      
      <div id="creation-result" class="creation-result" style="display: none;">
        <!-- Results will be shown here -->
      </div>
    </div>';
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
        <li><a href="#field-types">5. Field Types Reference Guide</a></li>
        <li><a href="#field-config">6. Field Configuration Tips</a></li>
        <li><a href="#webforms">7. Webform Setup</a></li>
        <li><a href="#workflows">8. Application Workflows</a></li>
        <li><a href="#notifications">9. Email & SMS Notifications</a></li>
        <li><a href="#dashboards">10. Dashboard Usage</a></li>
        <li><a href="#reports">11. Reports & Analytics</a></li>
        <li><a href="#admin-tools">12. Admin Content Creation Tools</a></li>
        <li><a href="#troubleshooting">13. Troubleshooting</a></li>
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
        <p>Faculty-created research topics with department-wise organization and annual management</p>
        <ul>
          <li><strong>Machine Name:</strong> internship_topic</li>
          <li><strong>Purpose:</strong> Structured research projects with preference-based selection</li>
          <li><strong>Features:</strong> Department filtering, academic year management, status tracking</li>
          <li><strong>Integration:</strong> Dynamic webform selection with preference ranking</li>
        </ul>
        
        <div class="key-fields-section">
          <h4>🔧 Key Fields & Field Types:</h4>
          <div class="fields-list">
            <div class="field-item">
              <strong>Topic Code:</strong> <span class="field-type">Text (plain)</span>
              <span class="field-config">- Max 50 chars, Required, Unique identifier (e.g., AE01, CS15)</span>
            </div>
            <div class="field-item">
              <strong>Department:</strong> <span class="field-type">Entity Reference (Taxonomy)</span>
              <span class="field-config">- Target: Department vocabulary, Required, Select list widget</span>
            </div>
            <div class="field-item">
              <strong>Faculty Supervisor:</strong> <span class="field-type">Entity Reference (User)</span>
              <span class="field-config">- Target: Faculty role users, Required, Autocomplete widget</span>
            </div>
            <div class="field-item">
              <strong>Academic Year:</strong> <span class="field-type">List (text)</span>
              <span class="field-config">- Values: 2024-25|Academic Year 2024-25, Required, Select list</span>
            </div>
            <div class="field-item">
              <strong>Project Description:</strong> <span class="field-type">Text (formatted, long)</span>
              <span class="field-config">- Basic HTML format, Required, Text area with summary</span>
            </div>
            <div class="field-item">
              <strong>Eligibility Criteria:</strong> <span class="field-type">Text (formatted, long)</span>
              <span class="field-config">- Basic HTML format, Required, Text area (4+ rows)</span>
            </div>
            <div class="field-item">
              <strong>Positions Available:</strong> <span class="field-type">Number (integer)</span>
              <span class="field-config">- Min: 1, Max: 10, Required, Suffix: "positions"</span>
            </div>
            <div class="field-item">
              <strong>Internship Period:</strong> <span class="field-type">Date range</span>
              <span class="field-config">- Start/End dates, Required, Date range picker widget</span>
            </div>
            <div class="field-item">
              <strong>Application Deadline:</strong> <span class="field-type">Date</span>
              <span class="field-config">- Required, HTML5 date picker, Future date validation</span>
            </div>
            <div class="field-item">
              <strong>Topic Status:</strong> <span class="field-type">List (text)</span>
              <span class="field-config">- Values: draft|Draft, active|Active, filled|Filled, closed|Closed</span>
            </div>
            <div class="field-item">
              <strong>Created Date:</strong> <span class="field-type">Date</span>
              <span class="field-config">- Default: Current date, Optional, For tracking purposes</span>
            </div>
          </div>
        </div>
        
        <div class="topic-features">
          <h4>🎯 Topic Management Features:</h4>
          <div class="features-grid">
            <div class="feature-card">
              <h5>📊 Department Organization</h5>
              <p>Topics organized by academic departments with tabbed interface for easy browsing and filtering.</p>
            </div>
            <div class="feature-card">
              <h5>📅 Annual Lifecycle</h5>
              <p>Academic year-based topic management with automatic archival and status updates.</p>
            </div>
            <div class="feature-card">
              <h5>🎯 Preference System</h5>
              <p>Students can select 1st, 2nd, and 3rd preference topics with dynamic webform integration.</p>
            </div>
            <div class="feature-card">
              <h5>⚡ Smart Filtering</h5>
              <p>Automatic filtering by availability, eligibility, deadlines, and academic year.</p>
            </div>
          </div>
        </div>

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
        
        <div class="topic-integration-demo">
          <h3>🔗 Topic-Webform Integration Example</h3>
          <div class="integration-example">
            <h4>Department-wise Topic Display:</h4>
            <div class="dept-tabs-demo">
              <div class="tab active">Aerospace</div>
              <div class="tab">Avionics</div>
              <div class="tab">Chemistry</div>
              <div class="tab">Mathematics</div>
              <div class="tab">Physics</div>
            </div>
            
            <div class="topic-listing-demo">
              <div class="topic-item">
                <strong>AE01:</strong> Plume Analysis of Satellite Thrusters
                <br><em>Faculty:</em> Dr. Shine S. R.
                <br><em>Positions:</em> 1/2 available
              </div>
              <div class="topic-item">
                <strong>AE02:</strong> Human Physiology Modeling  
                <br><em>Faculty:</em> Dr. Shine S. R.
                <br><em>Positions:</em> 1/1 available
              </div>
            </div>
            
            <h4>Student Preference Selection:</h4>
            <div class="preference-demo">
              <div class="form-group">
                <label>🥇 First Preference:</label>
                <select class="form-control">
                  <option>Select topic...</option>
                  <option>AE01: Plume Analysis of Satellite Thrusters</option>
                  <option>AE02: Human Physiology Modeling</option>
                </select>
              </div>
              <div class="form-group">
                <label>🥈 Second Preference:</label>
                <select class="form-control">
                  <option>Select topic...</option>
                  <option>CS15: Machine Learning Applications</option>
                  <option>ME07: Thermal Analysis Systems</option>
                </select>
              </div>
              <div class="form-group">
                <label>🥉 Third Preference:</label>
                <select class="form-control">
                  <option>Select topic...</option>
                  <option>PH12: Quantum Computing Research</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section id="field-types" class="guide-section">
        <h2>📝 5. Field Types Reference Guide</h2>
        
        <p>Understanding Drupal field types is crucial for creating effective content structures. Here\'s a comprehensive guide to help you choose the right field type for each use case:</p>
        
        <div class="field-types-grid">
          <div class="field-type-card">
            <h3>📝 Text Fields</h3>
            <div class="field-details">
              <h4>Text (Plain)</h4>
              <ul>
                <li><strong>Best for:</strong> Short text without formatting</li>
                <li><strong>Max length:</strong> 255 characters</li>
                <li><strong>Examples:</strong> Names, codes, IDs, titles</li>
                <li><strong>Validation:</strong> Length, required field</li>
              </ul>
              
              <h4>Text (Formatted)</h4>
              <ul>
                <li><strong>Best for:</strong> Text needing basic formatting</li>
                <li><strong>Features:</strong> Rich text editor, HTML support</li>
                <li><strong>Examples:</strong> Descriptions, notes, instructions</li>
                <li><strong>Security:</strong> Text format controls allowed HTML</li>
              </ul>
              
              <h4>Text (Formatted, Long)</h4>
              <ul>
                <li><strong>Best for:</strong> Extended content with formatting</li>
                <li><strong>Features:</strong> Unlimited length, summary support</li>
                <li><strong>Examples:</strong> Prerequisites, detailed descriptions</li>
                <li><strong>Performance:</strong> Consider caching for large content</li>
              </ul>
            </div>
          </div>

          <div class="field-type-card">
            <h3>🔢 Number Fields</h3>
            <div class="field-details">
              <h4>Number (Integer)</h4>
              <ul>
                <li><strong>Best for:</strong> Whole numbers, counts, quantities</li>
                <li><strong>Range:</strong> -2.1B to 2.1B</li>
                <li><strong>Examples:</strong> Student count, duration, priority</li>
                <li><strong>Config:</strong> Min/max values, step, prefix/suffix</li>
              </ul>
              
              <h4>Number (Decimal)</h4>
              <ul>
                <li><strong>Best for:</strong> Precise decimal values</li>
                <li><strong>Precision:</strong> Configurable digits and places</li>
                <li><strong>Examples:</strong> CGPA, ratings, measurements</li>
                <li><strong>Use case:</strong> Financial calculations</li>
              </ul>
            </div>
          </div>

          <div class="field-type-card">
            <h3>📅 Date & Time Fields</h3>
            <div class="field-details">
              <h4>Date</h4>
              <ul>
                <li><strong>Format:</strong> YYYY-MM-DD</li>
                <li><strong>Examples:</strong> Deadlines, start dates, birth dates</li>
                <li><strong>Timezone:</strong> Stored in UTC, displayed locally</li>
                <li><strong>Widget:</strong> Date picker, text input</li>
              </ul>
              
              <h4>Date Range</h4>
              <ul>
                <li><strong>Components:</strong> Start and end dates</li>
                <li><strong>Examples:</strong> Internship periods, events</li>
                <li><strong>Validation:</strong> End date after start date</li>
                <li><strong>Display:</strong> Various format options</li>
              </ul>
            </div>
          </div>

          <div class="field-type-card">
            <h3>🔗 Reference Fields</h3>
            <div class="field-details">
              <h4>Entity Reference</h4>
              <ul>
                <li><strong>Purpose:</strong> Link to other content/users</li>
                <li><strong>Targets:</strong> Content, Users, Taxonomy terms</li>
                <li><strong>Examples:</strong> Faculty reference, department selection</li>
                <li><strong>Performance:</strong> Use views for large datasets</li>
              </ul>
              
              <h4>Entity Reference (User)</h4>
              <ul>
                <li><strong>Target:</strong> User accounts with specific roles</li>
                <li><strong>Examples:</strong> Faculty supervisor, student candidate</li>
                <li><strong>Security:</strong> Respects user permissions</li>
                <li><strong>Display:</strong> Username, full name, or custom</li>
              </ul>
            </div>
          </div>

          <div class="field-type-card">
            <h3>📋 Selection Fields</h3>
            <div class="field-details">
              <h4>List (Text)</h4>
              <ul>
                <li><strong>Format:</strong> key|label pairs</li>
                <li><strong>Examples:</strong> Status, type, priority levels</li>
                <li><strong>Widgets:</strong> Select, radios, checkboxes</li>
                <li><strong>Storage:</strong> Saves key value</li>
              </ul>
              
              <h4>Boolean</h4>
              <ul>
                <li><strong>Values:</strong> TRUE (1) or FALSE (0)</li>
                <li><strong>Examples:</strong> Active status, agreements</li>
                <li><strong>Widgets:</strong> Checkbox, select, radios</li>
                <li><strong>Labels:</strong> Customizable on/off text</li>
              </ul>
            </div>
          </div>

          <div class="field-type-card">
            <h3>📁 File & Media Fields</h3>
            <div class="field-details">
              <h4>File</h4>
              <ul>
                <li><strong>Purpose:</strong> Document uploads (PDF, DOC, etc.)</li>
                <li><strong>Config:</strong> Extensions, size limits, directory</li>
                <li><strong>Examples:</strong> Reports, transcripts, certificates</li>
                <li><strong>Security:</strong> Private/public storage options</li>
              </ul>
              
              <h4>Image</h4>
              <ul>
                <li><strong>Features:</strong> Image processing, alt text</li>
                <li><strong>Styles:</strong> Automatic resizing, formats</li>
                <li><strong>Examples:</strong> Profile photos, project images</li>
                <li><strong>Validation:</strong> Resolution, format restrictions</li>
              </ul>
            </div>
          </div>
        </div>

        <div class="field-selection-guide">
          <h3>🎯 Quick Field Selection Guide</h3>
          <table class="field-guide-table">
            <thead>
              <tr>
                <th>Use Case</th>
                <th>Recommended Field Type</th>
                <th>Configuration Notes</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>Student Name</td>
                <td>Text (plain)</td>
                <td>Max 100 chars, required</td>
              </tr>
              <tr>
                <td>Topic Description</td>
                <td>Text (formatted, long)</td>
                <td>Basic HTML, summary enabled</td>
              </tr>
              <tr>
                <td>Duration in Weeks</td>
                <td>Number (integer)</td>
                <td>Min: 1, Max: 52, Suffix: weeks</td>
              </tr>
              <tr>
                <td>Application Deadline</td>
                <td>Date</td>
                <td>Required, future date validation</td>
              </tr>
              <tr>
                <td>Faculty Supervisor</td>
                <td>Entity Reference (User)</td>
                <td>Target: Faculty role, autocomplete</td>
              </tr>
              <tr>
                <td>Application Status</td>
                <td>List (text)</td>
                <td>Predefined workflow states</td>
              </tr>
              <tr>
                <td>Project Report</td>
                <td>File</td>
                <td>PDF only, 25MB limit, private storage</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section id="field-config" class="guide-section">
        <h2>⚙️ 6. Field Configuration Best Practices</h2>
        
        <div class="config-practices">
          <h3>📝 Naming Conventions</h3>
          <ul>
            <li><strong>Machine names:</strong> Use <code>field_</code> prefix with descriptive names</li>
            <li><strong>Labels:</strong> Clear, user-friendly names</li>
            <li><strong>Help text:</strong> Always provide context and examples</li>
            <li><strong>Placeholder text:</strong> Show expected format</li>
          </ul>

          <h3>🔧 Configuration Guidelines</h3>
          <div class="config-grid">
            <div class="config-item">
              <h4>Required Fields Strategy</h4>
              <ul>
                <li>Make essential data required</li>
                <li>Balance completeness with usability</li>
                <li>Use conditional requirements when possible</li>
                <li>Provide clear error messages</li>
              </ul>
            </div>
            
            <div class="config-item">
              <h4>Validation Rules</h4>
              <ul>
                <li>Set appropriate limits and formats</li>
                <li>Implement business rule validation</li>
                <li>Provide user-friendly feedback</li>
                <li>Consider data integrity requirements</li>
              </ul>
            </div>
            
            <div class="config-item">
              <h4>Performance Considerations</h4>
              <ul>
                <li>Limit fields per content type (<20)</li>
                <li>Use views for large reference datasets</li>
                <li>Configure appropriate caching</li>
                <li>Consider file size implications</li>
              </ul>
            </div>
            
            <div class="config-item">
              <h4>Security & Access</h4>
              <ul>
                <li>Use private storage for sensitive files</li>
                <li>Configure field-level permissions</li>
                <li>Implement role-based access</li>
                <li>Regular security audits</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <section id="webforms" class="guide-section">
        <h2>📝 7. Webform Setup</h2>
        
        <p>Create year-wise application forms for easy student management and data organization:</p>
        
        <div class="webform-naming-strategy">
          <h3>🗓️ Year-wise Webform Naming Strategy</h3>
          <div class="naming-explanation">
            <p><strong>Benefits of Year-wise Forms:</strong></p>
            <ul>
              <li>Easy student filtering by academic year</li>
              <li>Separate data management for each year</li>
              <li>Historical data preservation</li>
              <li>Simplified reporting and analytics</li>
              <li>Clean separation of application cycles</li>
            </ul>
          </div>
        </div>
        
        <h3>7.1 Summer Internship Form (Year-wise)</h3>
        <div class="form-setup">
          <h4>📝 Naming Convention:</h4>
          <div class="naming-examples">
            <ul>
              <li><strong>Title:</strong> "Summer Internship Application 2025"</li>
              <li><strong>Machine Name:</strong> <code>summer_internship_2025</code></li>
              <li><strong>Next Year:</strong> <code>summer_internship_2026</code></li>
              <li><strong>Description:</strong> "Application form for Summer Internship Program 2025-26"</li>
            </ul>
          </div>
          
          <h4>📋 Required Sections & Field Types:</h4>
          <div class="webform-sections">
            <div class="section-card">
              <h5>1. Personal Information</h5>
              <div class="field-list">
                <div class="field-item"><strong>Full Name:</strong> <code>Textfield</code> - Required, 100 chars max</div>
                <div class="field-item"><strong>Email:</strong> <code>Email</code> - Required, Email validation</div>
                <div class="field-item"><strong>Phone:</strong> <code>Telephone</code> - Required, 10 digits</div>
                <div class="field-item"><strong>Date of Birth:</strong> <code>Date</code> - Required, Past dates only</div>
                <div class="field-item"><strong>Gender:</strong> <code>Select</code> - Male|Female|Other|Prefer not to say</div>
                <div class="field-item"><strong>Address:</strong> <code>Textarea</code> - Required, 5 rows</div>
              </div>
            </div>
            
            <div class="section-card">
              <h5>2. Academic Details</h5>
              <div class="field-list">
                <div class="field-item"><strong>Institution:</strong> <code>Textfield</code> - Required, 150 chars max</div>
                <div class="field-item"><strong>Course/Program:</strong> <code>Textfield</code> - Required, B.Tech/M.Tech/etc.</div>
                <div class="field-item"><strong>Specialization:</strong> <code>Textfield</code> - Required, Branch/Stream</div>
                <div class="field-item"><strong>Current Semester:</strong> <code>Select</code> - 1st to 8th semester options</div>
                <div class="field-item"><strong>CGPA/Percentage:</strong> <code>Number</code> - Required, Min: 0, Max: 10</div>
                <div class="field-item"><strong>Expected Graduation:</strong> <code>Date</code> - Required, Future date</div>
              </div>
            </div>
            
            <div class="section-card">
              <h5>3. Topic Preferences (Dynamic)</h5>
              <div class="field-list">
                <div class="field-item"><strong>Department Filter:</strong> <code>Select</code> - Optional, Filters topics dynamically</div>
                <div class="field-item"><strong>First Preference:</strong> <code>Entity Autocomplete</code> - Target: Topic (2025), Required</div>
                <div class="field-item"><strong>Second Preference:</strong> <code>Entity Autocomplete</code> - Target: Topic (2025), Optional</div>
                <div class="field-item"><strong>Third Preference:</strong> <code>Entity Autocomplete</code> - Target: Topic (2025), Optional</div>
                <div class="field-item"><strong>Preference Justification:</strong> <code>Textarea</code> - Why these topics? 500 chars</div>
              </div>
            </div>
            
            <div class="section-card">
              <h5>4. Document Uploads</h5>
              <div class="field-list">
                <div class="field-item"><strong>Resume/CV:</strong> <code>File</code> - PDF only, 5MB max, Required</div>
                <div class="field-item"><strong>Academic Transcripts:</strong> <code>File</code> - PDF only, 10MB max, Required</div>
                <div class="field-item"><strong>Cover Letter:</strong> <code>File</code> - PDF/DOC, 5MB max, Optional</div>
                <div class="field-item"><strong>Recommendation Letter:</strong> <code>File</code> - PDF only, 5MB max, Optional</div>
                <div class="field-item"><strong>Additional Documents:</strong> <code>File</code> - Multiple files, 20MB total, Optional</div>
              </div>
            </div>
          </div>
        </div>

        <h3>7.2 Year Round Internship Form</h3>
        <div class="form-setup">
          <h4>📝 Naming Convention:</h4>
          <div class="naming-examples">
            <ul>
              <li><strong>Title:</strong> "Year Round Internship Application 2025"</li>
              <li><strong>Machine Name:</strong> <code>year_round_internship_2025</code></li>
              <li><strong>Description:</strong> "Continuous internship application for academic year 2025-26"</li>
            </ul>
          </div>
          
          <h4>🔄 Key Differences from Summer Form:</h4>
          <div class="differences-list">
            <div class="diff-item">
              <strong>Faculty Preference:</strong> <code>Entity Reference (User)</code> - Target: Faculty role, Required
              <span class="note">Instead of topic selection</span>
            </div>
            <div class="diff-item">
              <strong>Preferred Start Date:</strong> <code>Date</code> - Future dates, Flexible timing
            </div>
            <div class="diff-item">
              <strong>Duration Preference:</strong> <code>Select</code> - 3 months|6 months|12 months
            </div>
            <div class="diff-item">
              <strong>Research Area:</strong> <code>Textarea</code> - Describe research interests, 1000 chars
            </div>
          </div>
        </div>

        <h3>7.3 Ph.D. Visiting Student Form</h3>
        <div class="form-setup">
          <h4>📝 Naming Convention:</h4>
          <div class="naming-examples">
            <ul>
              <li><strong>Title:</strong> "Ph.D. Visiting Student Application 2025"</li>
              <li><strong>Machine Name:</strong> <code>phd_visiting_student_2025</code></li>
              <li><strong>Description:</strong> "Research collaboration application for Ph.D. students 2025-26"</li>
            </ul>
          </div>
          
          <h4>🎓 Additional Required Fields:</h4>
          <div class="phd-fields">
            <div class="field-item"><strong>Current Ph.D. Program:</strong> <code>Textfield</code> - University and program details</div>
            <div class="field-item"><strong>Thesis Supervisor:</strong> <code>Textfield</code> - Name, email, institution</div>
            <div class="field-item"><strong>Research Proposal:</strong> <code>File</code> - PDF, 10MB max, Required</div>
            <div class="field-item"><strong>Progress Report:</strong> <code>File</code> - Current Ph.D. progress, PDF</div>
            <div class="field-item"><strong>Collaboration Duration:</strong> <code>Select</code> - 3-12 months options</div>
            <div class="field-item"><strong>Expected Outcomes:</strong> <code>Textarea</code> - Publications, research goals</div>
          </div>
        </div>

        <div class="webform-management">
          <h3>📊 Annual Webform Management Strategy</h3>
          
          <h4>🔄 Form Lifecycle Management:</h4>
          <div class="lifecycle-steps">
            <div class="step-item">
              <strong>Step 1 - Planning Phase (March-April):</strong>
              <ul>
                <li>Clone previous year\'s forms</li>
                <li>Update academic year references</li>
                <li>Update topic entity reference targets</li>
                <li>Test form functionality</li>
              </ul>
            </div>
            
            <div class="step-item">
              <strong>Step 2 - Active Phase (April-June):</strong>
              <ul>
                <li>Publish new year forms</li>
                <li>Close previous year forms</li>
                <li>Monitor submissions</li>
                <li>Provide support</li>
              </ul>
            </div>
            
            <div class="step-item">
              <strong>Step 3 - Archive Phase (July onwards):</strong>
              <ul>
                <li>Export submission data</li>
                <li>Archive completed forms</li>
                <li>Generate annual reports</li>
                <li>Prepare for next cycle</li>
              </ul>
            </div>
          </div>
          
          <h4>📈 Student Data Management Benefits:</h4>
          <div class="benefits-grid">
            <div class="benefit-item">
              <strong>Easy Filtering:</strong> Filter students by academic year for targeted communication
            </div>
            <div class="benefit-item">
              <strong>Historical Analysis:</strong> Compare application trends across years
            </div>
            <div class="benefit-item">
              <strong>Reporting:</strong> Generate year-specific reports and statistics
            </div>
            <div class="benefit-item">
              <strong>Data Integrity:</strong> Separate data sets prevent confusion and errors
            </div>
          </div>
        </div>
      </section>

      <section id="workflows" class="guide-section">
        <h2>🔄 8. Application Workflows</h2>
        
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
        <h2>📧 9. Email & SMS Notifications</h2>
        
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
        <h2>📊 10. Dashboard Usage</h2>
        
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
        <h2>📈 11. Reports & Analytics</h2>
        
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

      <section id="admin-tools" class="guide-section">
        <h2>🛠️ 12. Admin Content Creation Tools</h2>
        
        <p>Administrative tools to create and manage content types, fields, and configurations directly from the admin panel.</p>
        
        <div class="admin-tools-grid">
          <div class="tool-section">
            <h3>🏗️ Content Type Management</h3>
            <div class="tool-links">
              <a href="/admin/structure/types" class="admin-link btn btn-primary">
                📋 Manage Content Types
              </a>
              <a href="/admin/structure/types/add" class="admin-link btn btn-success">
                ➕ Create New Content Type
              </a>
            </div>
            
            <h4>🎯 Topic Management Quick Actions:</h4>
            <ul>
              <li><strong>Create Topic Content Type:</strong> With department filtering and academic year management</li>
              <li><strong>Setup Department Taxonomy:</strong> For topic organization and filtering</li>
              <li><strong>Configure Topic Views:</strong> Department-wise listings and webform integration</li>
              <li><strong>Annual Topic Migration:</strong> Archive old topics and prepare for new academic year</li>
              <li><strong>Topic Status Automation:</strong> Rules for deadline-based status updates</li>
            </ul>
            
            <div class="topic-links">
              <h5>Direct Topic Management Links:</h5>
              <a href="/admin/content?type=internship_topic" class="btn btn-outline-primary">📋 Manage All Topics</a>
              <a href="/node/add/internship-topic" class="btn btn-outline-success">➕ Create New Topic</a>
              <a href="/admin/structure/taxonomy/manage/department/overview" class="btn btn-outline-info">🏷️ Manage Departments</a>
            </div>
          </div>

          <div class="tool-section">
            <h3>📝 Field Management</h3>
            <div class="tool-links">
              <a href="/admin/reports/fields" class="admin-link btn btn-info">
                📊 Field Usage Report
              </a>
              <a href="/admin/structure/types/manage/internship_topic/fields" class="admin-link btn btn-primary">
                🔧 Manage Topic Fields
              </a>
              <a href="/admin/structure/types/manage/internship_application/fields" class="admin-link btn btn-primary">
                📋 Manage Application Fields
              </a>
            </div>
            
            <div class="field-templates">
              <h4>Pre-configured Field Templates:</h4>
              <div class="template-grid">
                <div class="template-card">
                  <h5>📝 Basic Text Field</h5>
                  <ul>
                    <li>Type: Text (plain)</li>
                    <li>Max length: 255</li>
                    <li>Widget: Textfield</li>
                    <li>Use for: Names, titles, codes</li>
                  </ul>
                </div>
                
                <div class="template-card">
                  <h5>📄 Description Field</h5>
                  <ul>
                    <li>Type: Text (formatted, long)</li>
                    <li>Format: Basic HTML</li>
                    <li>Widget: Textarea with summary</li>
                    <li>Use for: Detailed descriptions</li>
                  </ul>
                </div>
                
                <div class="template-card">
                  <h5>📅 Date Field</h5>
                  <ul>
                    <li>Type: Date</li>
                    <li>Widget: HTML5 date picker</li>
                    <li>Validation: Future dates</li>
                    <li>Use for: Deadlines, start dates</li>
                  </ul>
                </div>
                
                <div class="template-card">
                  <h5>👤 User Reference</h5>
                  <ul>
                    <li>Type: Entity Reference</li>
                    <li>Target: User</li>
                    <li>Filter: Specific roles</li>
                    <li>Use for: Faculty, students</li>
                  </ul>
                </div>
                
                <div class="template-card">
                  <h5>📊 Status Field</h5>
                  <ul>
                    <li>Type: List (text)</li>
                    <li>Widget: Select list</li>
                    <li>Values: Workflow states</li>
                    <li>Use for: Application status</li>
                  </ul>
                </div>
                
                <div class="template-card">
                  <h5>📁 File Upload</h5>
                  <ul>
                    <li>Type: File</li>
                    <li>Extensions: pdf, doc, docx</li>
                    <li>Storage: Private</li>
                    <li>Use for: Documents, reports</li>
                  </ul>
                </div>
              </div>
            </div>
          </div>

          <div class="tool-section">
            <h3>🗂️ Taxonomy Management</h3>
            <div class="tool-links">
              <a href="/admin/structure/taxonomy" class="admin-link btn btn-primary">
                🏷️ Manage Vocabularies
              </a>
              <a href="/admin/structure/taxonomy/add" class="admin-link btn btn-success">
                ➕ Create New Vocabulary
              </a>
            </div>
            
            <h4>Recommended Vocabularies:</h4>
            <ul>
              <li><strong>Department:</strong> Academic departments</li>
              <li><strong>Skills:</strong> Required technical skills</li>
              <li><strong>Research Areas:</strong> Research domains</li>
              <li><strong>Program Types:</strong> Internship categories</li>
            </ul>
          </div>

          <div class="tool-section">
            <h3>📋 Form Management</h3>
            <div class="tool-links">
              <a href="/admin/structure/webform" class="admin-link btn btn-primary">
                📝 Manage Webforms
              </a>
              <a href="/admin/structure/webform/add" class="admin-link btn btn-success">
                ➕ Create New Form
              </a>
            </div>
            
            <h4>Form Templates Available:</h4>
            <ul>
              <li><strong>Summer Internship Application:</strong> Topic-based applications</li>
              <li><strong>Year Round Application:</strong> Faculty-based applications</li>
              <li><strong>Ph.D. Visiting Student:</strong> Research collaboration forms</li>
              <li><strong>Evaluation Form:</strong> Student performance assessment</li>
            </ul>
          </div>
        </div>

        <div class="creation-workflow">
          <h3>🔄 Content Creation Workflow</h3>
          <div class="workflow-steps">
            <div class="step">
              <div class="step-number">1</div>
              <div class="step-content">
                <h4>Plan Content Structure</h4>
                <p>Identify required fields, relationships, and validation rules using the Field Types Reference Guide above.</p>
              </div>
            </div>
            
            <div class="step">
              <div class="step-number">2</div>
              <div class="step-content">
                <h4>Create Content Type</h4>
                <p>Navigate to Structure > Content Types and create new content type with appropriate machine name and description.</p>
              </div>
            </div>
            
            <div class="step">
              <div class="step-number">3</div>
              <div class="step-content">
                <h4>Add Fields</h4>
                <p>Use the field templates above to add required fields with proper configuration and validation.</p>
              </div>
            </div>
            
            <div class="step">
              <div class="step-number">4</div>
              <div class="step-content">
                <h4>Configure Display</h4>
                <p>Set up form display for content entry and manage display for public viewing.</p>
              </div>
            </div>
            
            <div class="step">
              <div class="step-number">5</div>
              <div class="step-content">
                <h4>Set Permissions</h4>
                <p>Configure who can create, edit, view, and delete content of this type.</p>
              </div>
            </div>
            
            <div class="step">
              <div class="step-number">6</div>
              <div class="step-content">
                <h4>Test & Validate</h4>
                <p>Create test content, verify all fields work correctly, and check permissions.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="quick-commands">
          <h3>⚡ Quick Setup Commands</h3>
          <p>For developers and advanced administrators:</p>
          
          <div class="command-section">
            <h4>Drush Commands:</h4>
            <div class="code-block">
              <code>
# Create content type
drush generate:content-type

# Add field to content type  
drush generate:field

# Export configuration
drush config:export

# Import configuration
drush config:import
              </code>
            </div>
          </div>
          
          <div class="command-section">
            <h4>Programmatic Creation:</h4>
            <div class="code-block">
              <code>
# Enable field UI and admin toolbar for easier management
drush en field_ui admin_toolbar -y

# Clear cache after changes
drush cr

# Check field status
drush field:list
              </code>
            </div>
          </div>
        </div>
      </section>

      <section id="troubleshooting" class="guide-section">
        <h2>🔧 13. Troubleshooting</h2>
        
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