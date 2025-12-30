<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Controller for conference settings overview page.
 */
class SettingsOverviewController extends ControllerBase {

  /**
   * Settings overview page showing all configuration options.
   */
  public function overview() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>⚙️ Conference System Settings</h1>
          <p>Manage all conference system configurations from this central location</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">System Admin</span>
        </div>
      </div>',
    ];
    
    // Settings Cards Grid
    $build['settings_grid'] = [
      '#markup' => $this->getSettingsGrid(),
    ];

    return $build;
  }

  /**
   * Generate settings cards grid.
   */
  protected function getSettingsGrid() {
    $settings_cards = [
      [
        'title' => '✉️ Email Templates',
        'description' => 'Configure ALL email notifications: registration, verification, reviews, payments, abstracts, and more. Complete email management in one place.',
        'icon' => '✉️',
        'url' => '/admin/conference/settings/email-templates',
        'color' => 'primary',
        'features' => [
          'Email verification & user registration',
          'Conference registration confirmations',
          'Abstract review invitations & decisions',
          'Payment confirmations & notifications',
          'All email templates & global settings',
        ],
      ],
      [
        'title' => '💳 Payment Gateways',
        'description' => 'Configure payment gateways, transaction settings, fee structures, and payment verification workflows.',
        'icon' => '💳',
        'url' => '/admin/conference/payment-gateways',
        'color' => 'warning',
        'features' => [
          'Payment gateway configuration',
          'Transaction management',
          'Payment proof verification',
          'Fee structure setup',
          'Payment reports & analytics',
        ],
      ],
      [
        'title' => '📋 Webform Management',
        'description' => 'Manage all conference webforms including registration, abstracts, travel requests, and custom forms.',
        'icon' => '📋',
        'url' => '/admin/webform',
        'color' => 'success',
        'features' => [
          'Conference registration forms',
          'Abstract submission forms',
          'Travel & accommodation requests',
          'Custom form creation',
          'Form submissions & results',
        ],
      ],
      [
        'title' => '👥 User Roles & Permissions',
        'description' => 'Configure user roles, permissions, and access control for participants, reviewers, and administrators.',
        'icon' => '👥',
        'url' => '/admin/people/roles',
        'color' => 'info',
        'features' => [
          'Participant role configuration',
          'Reviewer access management',
          'Conference admin permissions',
          'Custom role creation',
          'Permission assignments',
        ],
      ],
      [
        'title' => '🎪 Conference Content Types',
        'description' => 'Manage conference content types including conference nodes, speakers, committee members, and abstracts.',
        'icon' => '🎪',
        'url' => '/admin/structure/types',
        'color' => 'secondary',
        'features' => [
          'Conference content type',
          'Speaker profiles',
          'Committee member profiles',
          'Abstract submissions',
          'Field configurations',
        ],
      ],
      [
        'title' => '🔧 System Configuration',
        'description' => 'Access Drupal system configuration including site information, regional settings, and development tools.',
        'icon' => '🔧',
        'url' => '/admin/config',
        'color' => 'purple',
        'features' => [
          'Site name & email settings',
          'Date & time configuration',
          'File system settings',
          'Performance optimization',
          'Development tools',
        ],
      ],
    ];

    $output = '<div class="settings-overview-grid">';
    
    foreach ($settings_cards as $card) {
      $features_list = '';
      foreach ($card['features'] as $feature) {
        $features_list .= '<li><i class="bi bi-check-circle-fill text-success"></i> ' . htmlspecialchars($feature) . '</li>';
      }
      
      $output .= '
        <div class="settings-card settings-card-' . $card['color'] . '">
          <div class="settings-card-header">
            <div class="settings-icon">' . $card['icon'] . '</div>
            <h3>' . htmlspecialchars($card['title']) . '</h3>
          </div>
          <div class="settings-card-body">
            <p class="settings-description">' . htmlspecialchars($card['description']) . '</p>
            <ul class="settings-features">' . $features_list . '</ul>
          </div>
          <div class="settings-card-footer">
            <a href="' . $card['url'] . '" class="btn btn-' . $card['color'] . ' btn-block">
              <i class="bi bi-gear-fill"></i> Configure
            </a>
          </div>
        </div>';
    }
    
    $output .= '</div>';
    
    // Add quick stats section
    $output .= '
      <div class="settings-stats-section">
        <h2>📊 System Status</h2>
        <div class="stats-grid">
          ' . $this->getSystemStats() . '
        </div>
      </div>';

    return $output;
  }

  /**
   * Get system statistics.
   */
  protected function getSystemStats() {
    // Get conference counts
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->condition('status', 1)
      ->accessCheck(FALSE);
    $total_conferences = count($query->execute());
    
    // Get webform counts
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    $total_webforms = count($webforms);
    
    // Get user counts
    $participant_count = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', 'participant')
      ->accessCheck(FALSE)
      ->count()
      ->execute();
    
    $reviewer_count = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', 'reviewer')
      ->accessCheck(FALSE)
      ->count()
      ->execute();
    
    $output = '
      <div class="stat-card">
        <div class="stat-icon">🎪</div>
        <div class="stat-content">
          <h4>' . $total_conferences . '</h4>
          <p>Active Conferences</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">📋</div>
        <div class="stat-content">
          <h4>' . $total_webforms . '</h4>
          <p>Webforms</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-content">
          <h4>' . $participant_count . '</h4>
          <p>Participants</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🔍</div>
        <div class="stat-content">
          <h4>' . $reviewer_count . '</h4>
          <p>Reviewers</p>
        </div>
      </div>';
    
    return $output;
  }

}
