<?php

namespace Drupal\avt_communication\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * AVT Overview Controller.
 * 
 * Provides overview and navigation for all AVT modules and settings.
 */
class AvtOverviewController extends ControllerBase {

  /**
   * AVT Settings overview page.
   */
  public function overview() {
    $build = [];

    // Header Section
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['avt-overview-header']],
    ];

    $build['header']['content'] = [
      '#markup' => '
        <div class="avt-hero">
          <h1>🚀 AVT System Overview</h1>
          <p class="subtitle">Advanced Verification Technology - Complete System Management</p>
          <p class="description">Centralized control panel for all AVT modules, settings, and configurations</p>
        </div>
      ',
    ];

    // Quick Stats
    $build['stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['avt-stats']],
    ];

    // Check module statuses
    $communication_enabled = \Drupal::moduleHandler()->moduleExists('avt_communication');
    $webform_enabled = \Drupal::moduleHandler()->moduleExists('avt_custom_webform');

    // Get service statuses
    $sms_available = FALSE;
    $email_available = FALSE;
    if ($communication_enabled) {
      try {
        $service = \Drupal::service('avt_communication.service');
        $sms_available = $service->isSmsServiceAvailable();
        $email_available = $service->isEmailServiceAvailable();
      } catch (\Exception $e) {
        // Service not available
      }
    }

    $build['stats']['content'] = [
      '#markup' => '
        <div class="stats-grid">
          <div class="stat-card ' . ($communication_enabled ? 'active' : 'inactive') . '">
            <div class="stat-icon">📡</div>
            <div class="stat-label">Communication Module</div>
            <div class="stat-value">' . ($communication_enabled ? 'ENABLED' : 'DISABLED') . '</div>
          </div>
          <div class="stat-card ' . ($sms_available ? 'active' : 'inactive') . '">
            <div class="stat-icon">📱</div>
            <div class="stat-label">SMS Service</div>
            <div class="stat-value">' . ($sms_available ? 'ACTIVE' : 'INACTIVE') . '</div>
          </div>
          <div class="stat-card ' . ($email_available ? 'active' : 'inactive') . '">
            <div class="stat-icon">📧</div>
            <div class="stat-label">Email Service</div>
            <div class="stat-value">' . ($email_available ? 'ACTIVE' : 'INACTIVE') . '</div>
          </div>
          <div class="stat-card ' . ($webform_enabled ? 'active' : 'inactive') . '">
            <div class="stat-icon">📝</div>
            <div class="stat-label">Webform Module</div>
            <div class="stat-value">' . ($webform_enabled ? 'ENABLED' : 'DISABLED') . '</div>
          </div>
        </div>
      ',
    ];

    // Navigation Modules
    $build['modules'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['avt-modules']],
    ];

    $build['modules']['title'] = [
      '#markup' => '<h2>🎯 AVT Modules & Features</h2>',
    ];

    // Communication Module Section
    if ($communication_enabled) {
      $build['modules']['communication'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['module-section', 'communication-module']],
      ];

      $dashboard_link = Link::fromTextAndUrl('🚀 Open Dashboard', Url::fromRoute('avt_communication.dashboard'))->toString();
      $sms_config_link = Link::fromTextAndUrl('📱 SMS Settings', Url::fromRoute('avt_communication.sms_config'))->toString();
      $email_config_link = Link::fromTextAndUrl('📧 Email Settings', Url::fromRoute('avt_communication.email_config'))->toString();
      $test_link = Link::fromTextAndUrl('🧪 API Testing', Url::fromRoute('avt_communication.test'))->toString();
      $advanced_link = Link::fromTextAndUrl('⚙️ Advanced Settings', Url::fromRoute('avt_communication.settings'))->toString();

      $build['modules']['communication']['content'] = [
        '#markup' => '
          <div class="module-card">
            <div class="module-header">
              <h3>📡 AVT Communication System</h3>
              <span class="module-status active">Active</span>
            </div>
            <div class="module-description">
              <p>Universal SMS and Email API management system for all projects</p>
              <ul class="feature-list">
                <li>BSNL SMS API Integration</li>
                <li>Custom Email API Integration</li>
                <li>Global Helper Functions</li>
                <li>Professional Email Templates</li>
                <li>Real-time Testing Interface</li>
              </ul>
            </div>
            <div class="module-actions">
              <div class="action-group primary-actions">
                ' . $dashboard_link . '
                ' . $test_link . '
              </div>
              <div class="action-group secondary-actions">
                ' . $sms_config_link . '
                ' . $email_config_link . '
                ' . $advanced_link . '
              </div>
            </div>
          </div>
        ',
      ];
    }

    // Custom Webform Module Section
    if ($webform_enabled) {
      $build['modules']['webform'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['module-section', 'webform-module']],
      ];

      $webform_settings_link = '#';
      $webform_comm_settings_link = '#';
      $webform_test_link = '#';

      // Check if routes exist
      try {
        $webform_settings_link = Link::fromTextAndUrl('⚙️ Webform Settings', Url::fromRoute('avt_custom_webform.admin_settings'))->toString();
      } catch (\Exception $e) {}

      try {
        $webform_comm_settings_link = Link::fromTextAndUrl('📡 Communication Settings', Url::fromRoute('avt_custom_webform.communication_settings'))->toString();
      } catch (\Exception $e) {}

      try {
        $webform_test_link = Link::fromTextAndUrl('🧪 Communication Test', Url::fromRoute('avt_custom_webform.communication_test'))->toString();
      } catch (\Exception $e) {}

      $build['modules']['webform']['content'] = [
        '#markup' => '
          <div class="module-card">
            <div class="module-header">
              <h3>📝 AVT Custom Webform System</h3>
              <span class="module-status active">Active</span>
            </div>
            <div class="module-description">
              <p>Advanced reference verification and webform management system</p>
              <ul class="feature-list">
                <li>Reference Verification System</li>
                <li>Dynamic Webform Management</li>
                <li>Email Integration (via AVT Communication)</li>
                <li>Token Management</li>
                <li>Automated Workflows</li>
              </ul>
            </div>
            <div class="module-actions">
              <div class="action-group primary-actions">
                ' . $webform_settings_link . '
                ' . $webform_test_link . '
              </div>
              <div class="action-group secondary-actions">
                ' . $webform_comm_settings_link . '
              </div>
            </div>
          </div>
        ',
      ];
    }

    // Quick Actions
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['quick-actions-section']],
    ];

    $guide_link = Link::fromTextAndUrl('📚 User Guide', Url::fromRoute('avt_communication.user_guide'))->toString();
    $logs_link = Link::fromTextAndUrl('📋 System Logs', Url::fromRoute('dblog.overview', [], ['query' => ['type' => 'avt_communication']]))->toString();

    $build['quick_actions']['content'] = [
      '#markup' => '
        <div class="quick-actions-card">
          <h3>⚡ Quick Actions</h3>
          <div class="action-buttons">
            ' . $guide_link . '
            ' . $logs_link . '
            <a href="#" onclick="location.reload();" class="btn btn-refresh">🔄 Refresh Status</a>
          </div>
        </div>
      ',
    ];

    // System Information
    $build['system_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['system-info']],
    ];

    $drupal_version = \Drupal::VERSION;
    $php_version = PHP_VERSION;
    
    $build['system_info']['content'] = [
      '#markup' => '
        <div class="system-info-card">
          <h3>🔧 System Information</h3>
          <div class="info-grid">
            <div class="info-item">
              <label>Drupal Version:</label>
              <span>' . $drupal_version . '</span>
            </div>
            <div class="info-item">
              <label>PHP Version:</label>
              <span>' . $php_version . '</span>
            </div>
            <div class="info-item">
              <label>Environment:</label>
              <span>Development (Lando)</span>
            </div>
            <div class="info-item">
              <label>AVT Communication:</label>
              <span>' . ($communication_enabled ? 'v1.0 Active' : 'Not Installed') . '</span>
            </div>
            <div class="info-item">
              <label>AVT Webform:</label>
              <span>' . ($webform_enabled ? 'Active' : 'Not Installed') . '</span>
            </div>
          </div>
        </div>
      ',
    ];

    // Add CSS styles
    $this->addOverviewStyles($build);

    return $build;
  }

  /**
   * Add CSS styles for the overview page.
   */
  protected function addOverviewStyles(&$build) {
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .avt-overview-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
          }

          .avt-hero h1 {
            font-size: 3em;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
          }

          .subtitle {
            font-size: 1.4em;
            margin: 10px 0;
            opacity: 0.9;
          }

          .description {
            font-size: 1.1em;
            margin: 20px 0 0 0;
            opacity: 0.8;
          }

          .avt-stats {
            margin-bottom: 40px;
          }

          .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
          }

          .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: 2px solid #ddd;
            transition: transform 0.2s ease;
          }

          .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
          }

          .stat-card.active {
            border-color: #28a745;
            background: linear-gradient(45deg, #f8fff9, #e8f5e8);
          }

          .stat-card.inactive {
            border-color: #dc3545;
            background: linear-gradient(45deg, #fff8f8, #f5e8e8);
          }

          .stat-icon {
            font-size: 2.5em;
            margin-bottom: 10px;
          }

          .stat-label {
            font-weight: bold;
            color: #666;
            margin-bottom: 5px;
          }

          .stat-value {
            font-size: 1.1em;
            font-weight: bold;
            color: #333;
          }

          .avt-modules h2 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2em;
          }

          .module-section {
            margin-bottom: 30px;
          }

          .module-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
          }

          .module-card:hover {
            border-color: #007bff;
            box-shadow: 0 8px 20px rgba(0,123,255,0.1);
          }

          .module-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 15px;
          }

          .module-header h3 {
            margin: 0;
            color: #333;
            font-size: 1.5em;
          }

          .module-status {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
            text-transform: uppercase;
          }

          .module-status.active {
            background: #28a745;
            color: white;
          }

          .module-status.inactive {
            background: #dc3545;
            color: white;
          }

          .module-description {
            margin-bottom: 25px;
          }

          .module-description p {
            font-size: 1.1em;
            color: #666;
            margin-bottom: 15px;
          }

          .feature-list {
            list-style: none;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 8px;
          }

          .feature-list li {
            padding: 5px 0;
            color: #555;
            position: relative;
            padding-left: 20px;
          }

          .feature-list li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
          }

          .module-actions {
            margin-top: 25px;
          }

          .action-group {
            margin-bottom: 15px;
          }

          .primary-actions a {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
            padding: 12px 25px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            margin-right: 15px;
            font-weight: bold;
            transition: all 0.2s ease;
          }

          .primary-actions a:hover {
            background: linear-gradient(45deg, #0056b3, #004085);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,123,255,0.3);
          }

          .secondary-actions a {
            background: #f8f9fa;
            color: #495057;
            border: 1px solid #dee2e6;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
            font-size: 0.9em;
            transition: all 0.2s ease;
          }

          .secondary-actions a:hover {
            background: #e9ecef;
            border-color: #adb5bd;
            color: #212529;
          }

          .quick-actions-section {
            margin: 40px 0;
          }

          .quick-actions-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
          }

          .quick-actions-card h3 {
            margin: 0 0 20px 0;
            color: white;
          }

          .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
          }

          .action-buttons a,
          .action-buttons .btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
          }

          .action-buttons a:hover,
          .action-buttons .btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
          }

          .system-info-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 25px;
          }

          .system-info-card h3 {
            margin: 0 0 20px 0;
            color: #495057;
          }

          .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
          }

          .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
          }

          .info-item label {
            font-weight: bold;
            color: #495057;
          }

          .info-item span {
            color: #6c757d;
          }

          @media (max-width: 768px) {
            .avt-hero h1 {
              font-size: 2em;
            }
            
            .stats-grid {
              grid-template-columns: 1fr;
            }
            
            .action-buttons {
              flex-direction: column;
            }
            
            .primary-actions a,
            .secondary-actions a {
              display: block;
              margin: 8px 0;
              text-align: center;
            }
          }
        ',
      ],
      'avt-overview-styles',
    ];
  }

}