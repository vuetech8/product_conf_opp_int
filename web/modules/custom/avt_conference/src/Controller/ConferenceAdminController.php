<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for AVT Conference admin dashboard.
 */
class ConferenceAdminController extends ControllerBase {

  /**
   * Display the system overview page.
   */
  public function overview() {
    $build = [];

    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
        .overview-container {
          max-width: 1200px;
          margin: 0 auto;
          padding: 20px;
        }
        .overview-header {
          background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          color: white;
          padding: 40px 30px;
          border-radius: 10px;
          margin-bottom: 30px;
          box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .overview-header h1 {
          margin: 0 0 10px 0;
          font-size: 2em;
          font-weight: 600;
        }
        .overview-header p {
          margin: 0;
          font-size: 1.1em;
          opacity: 0.95;
        }
        .programs-section {
          margin-bottom: 40px;
        }
        .section-title {
          font-size: 1.5em;
          font-weight: 600;
          margin-bottom: 20px;
          color: #333;
          border-bottom: 3px solid #667eea;
          padding-bottom: 10px;
        }
        .programs-grid {
          display: grid;
          grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
          gap: 25px;
          margin: 30px 0;
        }
        .program-card {
          border-radius: 10px;
          padding: 25px;
          background: white;
          box-shadow: 0 2px 10px rgba(0,0,0,0.1);
          transition: transform 0.3s, box-shadow 0.3s;
          border-left: 5px solid;
        }
        .program-card:hover {
          transform: translateY(-5px);
          box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .program-card.summer {
          border-left-color: #0066cc;
        }
        .program-card.yearround {
          border-left-color: #28a745;
        }
        .program-card.phd {
          border-left-color: #6f42c1;
        }
        .program-card h3 {
          margin: 0 0 15px 0;
          font-size: 1.3em;
          display: flex;
          align-items: center;
          gap: 8px;
        }
        .program-card.summer h3 { color: #0066cc; }
        .program-card.yearround h3 { color: #28a745; }
        .program-card.phd h3 { color: #6f42c1; }
        .program-card ul {
          margin: 0;
          padding-left: 20px;
          line-height: 1.8;
        }
        .program-card li {
          margin-bottom: 8px;
          color: #555;
        }
        .features-grid {
          display: grid;
          grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
          gap: 20px;
          margin: 30px 0;
        }
        .feature-card {
          padding: 20px;
          background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
          border-radius: 10px;
          box-shadow: 0 2px 8px rgba(0,0,0,0.08);
          transition: transform 0.3s;
        }
        .feature-card:hover {
          transform: translateY(-3px);
        }
        .feature-card strong {
          display: block;
          font-size: 1.1em;
          margin-bottom: 8px;
          color: #333;
        }
        .feature-card span {
          display: block;
          color: #666;
          font-size: 0.95em;
          line-height: 1.5;
        }
        .quick-links {
          margin: 30px 0;
          display: flex;
          flex-wrap: wrap;
          gap: 15px;
        }
        .quick-link-btn {
          display: inline-flex;
          align-items: center;
          gap: 8px;
          padding: 12px 24px;
          border-radius: 8px;
          text-decoration: none;
          font-weight: 500;
          transition: all 0.3s;
          box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .quick-link-btn:hover {
          transform: translateY(-2px);
          box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .btn-primary { background: #0066cc; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-warning { background: #ffc107; color: #212529; }
        ',
      ],
      'overview-styles',
    ];

    $build['content'] = [
      '#type' => 'inline_template',
      '#template' => '
      <div class="overview-container">
        <div class="overview-header">
          <h1>🎯 AVT Conference Management System</h1>
          <p>Complete overview of the conference management system and its three distinct programs</p>
        </div>
        
        <div class="programs-section">
          <h2 class="section-title">📋 Conference Programs</h2>
          <p style="font-size: 1.05em; color: #666; margin-bottom: 20px;">The AVT Conference Management System handles three distinct conference programs:</p>
          
          <div class="programs-grid">
            <div class="program-card summer">
              <h3>☀️ Summer Conferences</h3>
              <ul>
                <li>Faculty create specific research topics</li>
                <li>Students apply with preferences</li>
                <li>Structured 6-8 week programs</li>
                <li>Admin-controlled application periods</li>
              </ul>
            </div>
            
            <div class="program-card yearround">
              <h3>📅 Year Round Conferences</h3>
              <ul>
                <li>Continuous application process</li>
                <li>Direct faculty approval workflow</li>
                <li>Flexible duration (2-6 months)</li>
                <li>Project-based assignments</li>
              </ul>
            </div>
            
            <div class="program-card phd">
              <h3>🎓 Ph.D. Visiting Students</h3>
              <ul>
                <li>International/domestic Ph.D. students</li>
                <li>Supervisor recommendation required</li>
                <li>Research collaboration focus</li>
                <li>Extended duration programs</li>
              </ul>
            </div>
          </div>
        </div>
        
        <div class="features-section">
          <h2 class="section-title">🔑 Key Features</h2>
          <div class="features-grid">
            <div class="feature-card">
              <strong>📝 Content Management</strong>
              <span>Manage conference applications, topics, and programs</span>
            </div>
            <div class="feature-card">
              <strong>📋 Custom Webforms</strong>
              <span>Application forms for each program type</span>
            </div>
            <div class="feature-card">
              <strong>👥 Role-Based Access</strong>
              <span>Student, Faculty, Admin, and Coordinator roles</span>
            </div>
            <div class="feature-card">
              <strong>📧 Email Notifications</strong>
              <span>Automated status updates and alerts</span>
            </div>
            <div class="feature-card">
              <strong>🎯 Topic Filtering</strong>
              <span>Faculty can create and manage research topics</span>
            </div>
            <div class="feature-card">
              <strong>📊 Dashboard Views</strong>
              <span>Customized dashboards for all user roles</span>
            </div>
          </div>
        </div>
        
        <div class="quick-links-section">
          <h2 class="section-title">🚀 Quick Links</h2>
          <div class="quick-links">
            <a href="/admin/conference/guide" class="quick-link-btn btn-primary">📖 User Guide</a>
            <a href="/admin/conference/quick-setup" class="quick-link-btn btn-success">⚡ Quick Setup</a>
            <a href="/admin/conference/content-types" class="quick-link-btn btn-info">🏗️ Content Types</a>
            <a href="/admin/conference/webforms" class="quick-link-btn btn-warning">📋 Webforms</a>
          </div>
        </div>
      </div>
      ',
    ];

    return $build;
  }

  /**
   * Display the conference management dashboard.
   */
  public function dashboard() {
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header with consistent styling
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎓 Conference Management System</h1>
          <p>Manage multiple conferences, registrations, abstract submissions, and participant payments</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">System Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Quick Actions Section
    $build['quick_actions'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card mb-4">
          <div class="card-header bg-primary text-white">
            <h2 class="mb-0">🚀 Quick Actions</h2>
          </div>
          <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
              <a href="/node/add/conference" class="btn btn-success">➕ Add New Conference</a>
              ' . Link::createFromRoute('📖 User Guide', 'avt_conference.user_guide', [], [
                'attributes' => ['class' => ['btn', 'btn-primary']],
              ])->toString() . '
              <a href="/admin/content?type=conference" class="btn btn-outline-primary">🎯 All Conferences</a>
              <a href="/admin/webform" class="btn btn-outline-info">📝 Webforms</a>
              ' . Link::createFromRoute('⚙️ Settings', 'avt_conference.settings_overview', [], [
                'attributes' => ['class' => ['btn', 'btn-warning']],
              ])->toString() . '
            </div>
          </div>
        </div>
      </div>',
    ];

    // Conference Management Section
    $build['conference_management'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card mb-4">
          <div class="card-header bg-info text-white">
            <h2 class="mb-0">📅 Conference Management</h2>
          </div>
          <div class="card-body">
            <p class="text-muted mb-3">Create and manage conferences. Each conference can have registrations, abstracts, speakers, and committee members.</p>
            <div class="d-flex flex-wrap gap-2">
              <a href="/node/add/conference" class="btn btn-primary">➕ Create New Conference</a>
              <a href="/admin/content?type=conference" class="btn btn-outline-primary">📋 Manage All Conferences</a>
              <a href="/admin/content?type=conference_speaker" class="btn btn-outline-success">🎤 Manage Speakers</a>
              <a href="/admin/content?type=conference_committee" class="btn btn-outline-info">👥 Manage Committee</a>
            </div>
          </div>
        </div>
      </div>',
    ];

    // Registration & Submissions Section
    $build['registration_management'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card mb-4">
          <div class="card-header bg-success text-white">
            <h2 class="mb-0">📋 Registration & Submissions</h2>
          </div>
          <div class="card-body">
            <p class="text-muted mb-3">Manage participant registrations, abstract submissions, and payment proof uploads.</p>
            <div class="d-flex flex-wrap gap-2">
              <a href="/admin/webform" class="btn btn-primary">📝 All Forms</a>
              <a href="/admin/webform/manage/conference_registration/results/submissions" class="btn btn-outline-primary">✅ Conference Registrations</a>
              <a href="/admin/webform/manage/abstract_submission/results/submissions" class="btn btn-outline-success">📄 Abstract Submissions</a>
              <a href="/admin/webform/manage/payment_proof/results/submissions" class="btn btn-outline-warning">💳 Payment Proofs</a>
              <a href="/admin/webform/manage/travel_request/results/submissions" class="btn btn-outline-info">✈️ Travel Requests</a>
            </div>
          </div>
        </div>
      </div>',
    ];

    // Statistics Section
    $build['statistics'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card mb-4">
          <div class="card-header bg-warning text-dark">
            <h2 class="mb-0">📊 System Statistics</h2>
          </div>
          <div class="card-body">
            ' . $this->getStatistics() . '
          </div>
        </div>
      </div>',
    ];

    // User Management Section
    $build['avt_conference'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card mb-4">
          <div class="card-header bg-secondary text-white">
            <h2 class="mb-0">👥 User Management</h2>
          </div>
          <div class="card-body">
            <p class="text-muted mb-3">Manage users and their roles. Configure permissions for organizers, committee, reviewers, speakers, and participants.</p>
            <div class="d-flex flex-wrap gap-2">
              ' . Link::createFromRoute('👤 All Users', 'entity.user.collection', [], [
                'attributes' => ['class' => ['btn', 'btn-primary']],
              ])->toString() . '
              <a href="/admin/people/roles" class="btn btn-outline-secondary">🎭 Roles & Permissions</a>
              <a href="/admin/people/permissions" class="btn btn-outline-info">🔐 Permissions</a>
            </div>
          </div>
        </div>
      </div>',
    ];

    // System Information Section
    $build['system_info'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="card mb-4">
          <div class="card-header bg-dark text-white">
            <h2 class="mb-0">ℹ️ System Information</h2>
          </div>
          <div class="card-body">
            ' . $this->getSystemInfo() . '
            <hr>
            <div class="d-flex flex-wrap gap-2 mt-3">
              <a href="/admin/conference/database" class="btn btn-warning">🗄️ Database Management</a>
            </div>
          </div>
        </div>
      </div>',
    ];

    return $build;
  }

  /**
   * Get system statistics.
   */
  protected function getStatistics() {
    // Get statistics from database
    $stats = [
      'total_conferences' => $this->getTotalConferences(),
      'active_conferences' => $this->getActiveConferences(),
      'total_registrations' => $this->getTotalRegistrations(),
      'total_abstracts' => $this->getTotalAbstracts(),
      'total_speakers' => $this->getTotalSpeakers(),
      'payment_pending' => $this->getPaymentPending(),
    ];

    return '<div class="row g-3">
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card text-center bg-primary text-white h-100">
          <div class="card-body">
            <div class="fs-1 mb-2">📊</div>
            <h3 class="display-6 mb-1">' . $stats['total_conferences'] . '</h3>
            <p class="small mb-0">Total Conferences</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card text-center bg-success text-white h-100">
          <div class="card-body">
            <div class="fs-1 mb-2">✅</div>
            <h3 class="display-6 mb-1">' . $stats['active_conferences'] . '</h3>
            <p class="small mb-0">Active Conferences</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card text-center bg-info text-white h-100">
          <div class="card-body">
            <div class="fs-1 mb-2">👥</div>
            <h3 class="display-6 mb-1">' . $stats['total_registrations'] . '</h3>
            <p class="small mb-0">Total Registrations</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card text-center bg-warning text-dark h-100">
          <div class="card-body">
            <div class="fs-1 mb-2">📄</div>
            <h3 class="display-6 mb-1">' . $stats['total_abstracts'] . '</h3>
            <p class="small mb-0">Abstract Submissions</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card text-center bg-secondary text-white h-100">
          <div class="card-body">
            <div class="fs-1 mb-2">🎤</div>
            <h3 class="display-6 mb-1">' . $stats['total_speakers'] . '</h3>
            <p class="small mb-0">Total Speakers</p>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card text-center bg-danger text-white h-100">
          <div class="card-body">
            <div class="fs-1 mb-2">💳</div>
            <h3 class="display-6 mb-1">' . $stats['payment_pending'] . '</h3>
            <p class="small mb-0">Pending Payments</p>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get system information.
   */
  protected function getSystemInfo() {
    // Get basic site information
    $site_config = \Drupal::config('system.site');
    $drupal_version = \Drupal::VERSION;
    
    return '<div class="row g-3">
      <div class="col-md-6 col-lg-4">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="me-3 text-primary fs-3">🔧</div>
          <div>
            <div class="fw-bold">Module Version</div>
            <div class="text-muted">1.0.0</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="me-3 text-success fs-3">🌐</div>
          <div>
            <div class="fw-bold">Site Name</div>
            <div class="text-muted">' . ($site_config->get('name') ?: 'Not configured') . '</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="me-3 text-info fs-3">📧</div>
          <div>
            <div class="fw-bold">Site Email</div>
            <div class="text-muted small">' . ($site_config->get('mail') ?: 'Not configured') . '</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="me-3 text-warning fs-3">🚀</div>
          <div>
            <div class="fw-bold">Drupal Version</div>
            <div class="text-muted">' . $drupal_version . '</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="me-3 text-secondary fs-3">⏰</div>
          <div>
            <div class="fw-bold">Last Updated</div>
            <div class="text-muted small">' . date('M j, Y g:i A') . '</div>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get total conferences count.
   */
  protected function getTotalConferences() {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->accessCheck(FALSE)
        ->count();
      return $query->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get active conferences count.
   */
  protected function getActiveConferences() {
    try {
      // Count published conferences with status "Registration Open" or "Upcoming" or "Ongoing"
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->condition('status', 1)
        ->accessCheck(FALSE);
      
      // If you have a field_conference_status field
      if (\Drupal::entityTypeManager()->getStorage('node')->getEntityType()->hasKey('field_conference_status')) {
        $query->condition('field_conference_status', ['registration_open', 'upcoming', 'ongoing'], 'IN');
      }
      
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get total registrations count.
   */
  protected function getTotalRegistrations() {
    try {
      // Count all registration webform submissions
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->condition('webform_id', '%registration%', 'LIKE')
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get total abstracts count.
   */
  protected function getTotalAbstracts() {
    try {
      // Count abstract submissions
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->condition('webform_id', '%abstract%', 'LIKE')
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get total speakers count.
   */
  protected function getTotalSpeakers() {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference_speaker')
        ->condition('status', 1)
        ->accessCheck(FALSE)
        ->count();
      return $query->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get payment pending count.
   */
  protected function getPaymentPending() {
    try {
      // Count payment submissions that need review
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->condition('webform_id', '%payment%', 'LIKE')
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

}