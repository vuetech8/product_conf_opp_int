<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for AVT Internship admin dashboard.
 */
class InternshipAdminController extends ControllerBase {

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
          <h1>🎯 AVT Internship Management System</h1>
          <p>Complete overview of the internship management system and its three distinct programs</p>
        </div>
        
        <div class="programs-section">
          <h2 class="section-title">📋 Internship Programs</h2>
          <p style="font-size: 1.05em; color: #666; margin-bottom: 20px;">The AVT Internship Management System handles three distinct internship programs:</p>
          
          <div class="programs-grid">
            <div class="program-card summer">
              <h3>☀️ Summer Internships</h3>
              <ul>
                <li>Faculty create specific research topics</li>
                <li>Students apply with preferences</li>
                <li>Structured 6-8 week programs</li>
                <li>Admin-controlled application periods</li>
              </ul>
            </div>
            
            <div class="program-card yearround">
              <h3>📅 Year Round Internships</h3>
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
              <span>Manage internship applications, topics, and programs</span>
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
            <a href="/admin/internship/guide" class="quick-link-btn btn-primary">📖 User Guide</a>
            <a href="/admin/internship/quick-setup" class="quick-link-btn btn-success">⚡ Quick Setup</a>
            <a href="/admin/internship/content-types" class="quick-link-btn btn-info">🏗️ Content Types</a>
            <a href="/admin/internship/webforms" class="quick-link-btn btn-warning">📋 Webforms</a>
          </div>
        </div>
      </div>
      ',
    ];

    return $build;
  }

  /**
   * Display the internship management dashboard.
   */
  public function dashboard() {
    $build = [];

    // Clean header like user guide
    $build['header'] = [
      '#markup' => '<div class="dashboard-header">
        <h1>🎓 AVT Internship Management System</h1>
        <p>Manage Summer Internships, Year Round Programs, and Ph.D. Visiting Students from this central dashboard.</p>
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
        'guide' => [
          '#markup' => Link::createFromRoute('📖 User Guide', 'avt_internship.user_guide', [], [
            'attributes' => ['class' => ['btn', 'btn-primary']],
          ])->toString(),
        ],
        'setup' => [
          '#markup' => Link::createFromRoute('⚡ Quick Setup', 'avt_internship.quick_setup', [], [
            'attributes' => ['class' => ['btn', 'btn-success']],
          ])->toString(),
        ],
        'webforms' => [
          '#markup' => '<a href="/admin/structure/webform" class="btn btn-outline-info">📝 Webforms</a>',
        ],
        'content' => [
          '#markup' => '<a href="/admin/content" class="btn btn-outline-warning">🎯 Content Management</a>',
        ],
        'settings' => [
          '#markup' => Link::createFromRoute('⚙️ Settings', 'avt_internship.admin_settings', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-secondary']],
          ])->toString(),
        ],
      ],
    ];

    // Webform Management Section
    $build['webform_management'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'webform-management']],
      'title' => [
        '#markup' => '<h2 class="section-title">📋 Application Forms</h2>',
      ],
      'description' => [
        '#markup' => '<p style="margin-bottom: 15px; color: #666;">Manage webform applications and submissions. Access control is configured per webform.</p>',
      ],
      'links' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['webform-buttons']],
        'webform_list' => [
          '#markup' => '<a href="/admin/structure/webform" class="btn btn-primary">📝 All Webforms</a>',
        ],
        'summer_webform' => [
          '#markup' => '<a href="/admin/structure/webform/manage/application_for_iist_summer_inte" class="btn btn-outline-primary">☀️ Summer Applications</a>',
        ],
        'yearround_webform' => [
          '#markup' => '<a href="/admin/structure/webform/manage/application_for_year_round" class="btn btn-outline-success">📅 Year Round Applications</a>',
        ],
        'phd_webform' => [
          '#markup' => '<a href="/admin/structure/webform/manage/application_for_phd_visiting" class="btn btn-outline-info">🎓 Ph.D. Visiting Applications</a>',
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
        '#markup' => '<h2 class="section-title">� User Management</h2>',
      ],
      'description' => [
        '#markup' => '<p style="margin-bottom: 15px; color: #666;">Manage users and their roles. Access control follows the webform permission model.</p>',
      ],
      'links' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['user-buttons']],
        'all_users' => [
          '#markup' => Link::createFromRoute('� All Users', 'entity.user.collection', [], [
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
    $build['#attached']['library'][] = 'avt_internship/admin-dashboard';

    // Attach Dashboard Library
    $build['#attached']['library'][] = 'avt_internship/admin-dashboard';

    return $build;
  }

  /**
   * Get system statistics.
   */
  protected function getStatistics() {
    // Get statistics from database
    $stats = [
      'total_applications' => $this->getApplicationCount(),
      'pending_reviews' => $this->getPendingReviews(),
      'active_internships' => $this->getActiveInternships(),
      'completed_internships' => $this->getCompletedInternships(),
    ];

    return '<div class="stats-grid">
      <div class="stat-item">
        <div class="stat-number">' . $stats['total_applications'] . '</div>
        <div class="stat-label">Total Submissions</div>
      </div>
      <div class="stat-item">
        <div class="stat-number">' . $stats['pending_reviews'] . '</div>
        <div class="stat-label">Unassigned Submissions</div>
      </div>
      <div class="stat-item">
        <div class="stat-number">' . $stats['active_internships'] . '</div>
        <div class="stat-label">Assigned to Faculty</div>
      </div>
      <div class="stat-item">
        <div class="stat-number">' . $stats['completed_internships'] . '</div>
        <div class="stat-label">Recent Submissions</div>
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
   * Get total application count.
   */
  protected function getApplicationCount() {
    try {
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get pending reviews count.
   */
  protected function getPendingReviews() {
    try {
      // Count unassigned submissions (uid = 0)
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->condition('uid', 0)
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get active internships count.
   */
  protected function getActiveInternships() {
    try {
      // Count assigned submissions (uid > 0)
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->condition('uid', 0, '>')
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get completed internships count.
   */
  protected function getCompletedInternships() {
    try {
      // For now, return completed submissions (you can enhance this logic)
      $query = \Drupal::database()->select('webform_submission', 'ws')
        ->fields('ws', ['sid'])
        ->condition('completed', time() - (30 * 24 * 60 * 60), '<') // Last 30 days
        ->countQuery();
      return $query->execute()->fetchField();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

}