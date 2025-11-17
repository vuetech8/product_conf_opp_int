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

    // Header for conference management system
    $build['header'] = [
      '#markup' => '<div class="dashboard-header">
        <h1>🎓 Conference Management System</h1>
        <p>Manage multiple conferences, registrations, abstract submissions, and participant payments from this central dashboard.</p>
      </div>',
    ];

    // Dashboard container
    $build['container'] = [
      '#markup' => '<div class="dashboard-container">',
    ];

    // Quick Actions Section
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'quick-actions']],
      'title' => [
        '#markup' => '<h2 class="section-title">🚀 Quick Actions</h2>',
      ],
      'actions' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['action-buttons']],
        'new_conference' => [
          '#markup' => '<a href="/node/add/conference" class="btn btn-success">➕ Add New Conference</a>',
        ],
        'guide' => [
          '#markup' => Link::createFromRoute('📖 User Guide', 'avt_conference.user_guide', [], [
            'attributes' => ['class' => ['btn', 'btn-primary']],
          ])->toString(),
        ],
        'conferences' => [
          '#markup' => '<a href="/admin/content?type=conference" class="btn btn-outline-primary">🎯 All Conferences</a>',
        ],
        'webforms' => [
          '#markup' => '<a href="/admin/structure/webform" class="btn btn-outline-info">📝 Webforms</a>',
        ],
        'settings' => [
          '#markup' => '<a href="/admin/config" class="btn btn-outline-secondary">⚙️ Configuration</a>',
        ],
      ],
    ];

    // Conference Management Section
    $build['conference_management'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'conference-management']],
      'title' => [
        '#markup' => '<h2 class="section-title">📅 Conference Management</h2>',
      ],
      'description' => [
        '#markup' => '<p style="margin-bottom: 15px; color: #666;">Create and manage conferences. Each conference can have registrations, abstracts, speakers, and committee members.</p>',
      ],
      'links' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['conference-buttons']],
        'add_conference' => [
          '#markup' => '<a href="/node/add/conference" class="btn btn-primary">➕ Create New Conference</a>',
        ],
        'view_conferences' => [
          '#markup' => '<a href="/admin/content?type=conference" class="btn btn-outline-primary">📋 Manage All Conferences</a>',
        ],
        'speakers' => [
          '#markup' => '<a href="/admin/content?type=conference_speaker" class="btn btn-outline-success">🎤 Manage Speakers</a>',
        ],
        'committee' => [
          '#markup' => '<a href="/admin/content?type=conference_committee" class="btn btn-outline-info">👥 Manage Committee</a>',
        ],
      ],
    ];

    // Registration & Submissions Section
    $build['registration_management'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'registration-management']],
      'title' => [
        '#markup' => '<h2 class="section-title">📋 Registration & Submissions</h2>',
      ],
      'description' => [
        '#markup' => '<p style="margin-bottom: 15px; color: #666;">Manage participant registrations, abstract submissions, and payment proof uploads.</p>',
      ],
      'links' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['webform-buttons']],
        'webform_list' => [
          '#markup' => '<a href="/admin/structure/webform" class="btn btn-primary">📝 All Forms</a>',
        ],
        'registrations' => [
          '#markup' => '<a href="/admin/structure/webform/manage/conference_registration/results/submissions" class="btn btn-outline-primary">✅ Conference Registrations</a>',
        ],
        'abstracts' => [
          '#markup' => '<a href="/admin/structure/webform/manage/abstract_submission/results/submissions" class="btn btn-outline-success">� Abstract Submissions</a>',
        ],
        'payments' => [
          '#markup' => '<a href="/admin/structure/webform/manage/payment_proof/results/submissions" class="btn btn-outline-warning">💳 Payment Proofs</a>',
        ],
        'travel' => [
          '#markup' => '<a href="/admin/structure/webform/manage/travel_request/results/submissions" class="btn btn-outline-info">✈️ Travel Requests</a>',
        ],
      ],
    ];

    // Statistics Section
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'statistics']],
      'title' => [
        '#markup' => '<h2 class="section-title">📊 System Statistics</h2>',
      ],
      'stats' => [
        '#markup' => $this->getStatistics(),
      ],
    ];

    // User Management Section
    $build['user_management'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'user-management']],
      'title' => [
        '#markup' => '<h2 class="section-title">👥 User Management</h2>',
      ],
      'description' => [
        '#markup' => '<p style="margin-bottom: 15px; color: #666;">Manage users and their roles. Configure permissions for organizers, committee, reviewers, speakers, and participants.</p>',
      ],
      'links' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['user-buttons']],
        'all_users' => [
          '#markup' => Link::createFromRoute('👤 All Users', 'entity.user.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-primary']],
          ])->toString(),
        ],
        'roles' => [
          '#markup' => '<a href="/admin/people/roles" class="btn btn-outline-secondary">🎭 Roles & Permissions</a>',
        ],
        'permissions' => [
          '#markup' => '<a href="/admin/people/permissions" class="btn btn-outline-info">🔐 Permissions</a>',
        ],
      ],
    ];

    // System Information Section
    $build['system_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'system-info']],
      'title' => [
        '#markup' => '<h2 class="section-title">ℹ️ System Information</h2>',
      ],
      'info' => [
        '#markup' => $this->getSystemInfo(),
      ],
    ];

    $build['container_close'] = [
      '#markup' => '</div>',
    ];

    // Add CSS
    $build['#attached']['library'][] = 'avt_conference/admin-dashboard';

    // Attach Dashboard Library
    $build['#attached']['library'][] = 'avt_conference/admin-dashboard';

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

    return '<div class="stats-grid">
      <div class="stat-item stat-primary">
        <div class="stat-number">' . $stats['total_conferences'] . '</div>
        <div class="stat-label">Total Conferences</div>
      </div>
      <div class="stat-item stat-success">
        <div class="stat-number">' . $stats['active_conferences'] . '</div>
        <div class="stat-label">Active Conferences</div>
      </div>
      <div class="stat-item stat-info">
        <div class="stat-number">' . $stats['total_registrations'] . '</div>
        <div class="stat-label">Total Registrations</div>
      </div>
      <div class="stat-item stat-warning">
        <div class="stat-number">' . $stats['total_abstracts'] . '</div>
        <div class="stat-label">Abstract Submissions</div>
      </div>
      <div class="stat-item stat-purple">
        <div class="stat-number">' . $stats['total_speakers'] . '</div>
        <div class="stat-label">Total Speakers</div>
      </div>
      <div class="stat-item stat-danger">
        <div class="stat-number">' . $stats['payment_pending'] . '</div>
        <div class="stat-label">Pending Payments</div>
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
    
    return '<div class="system-info-grid">
      <div class="info-item">
        <strong>Module Version:</strong> 1.0.0
      </div>
      <div class="info-item">
        <strong>Site Name:</strong> ' . ($site_config->get('name') ?: 'Not configured') . '
      </div>
      <div class="info-item">
        <strong>Site Email:</strong> ' . ($site_config->get('mail') ?: 'Not configured') . '
      </div>
      <div class="info-item">
        <strong>Drupal Version:</strong> ' . $drupal_version . '
      </div>
      <div class="info-item">
        <strong>Last Updated:</strong> ' . date('Y-m-d H:i:s') . '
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