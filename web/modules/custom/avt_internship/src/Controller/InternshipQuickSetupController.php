<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for the Internship Quick Setup Wizard.
 */
class InternshipQuickSetupController extends ControllerBase {

  /**
   * Quick setup wizard page.
   *
   * @return array
   *   Render array for the quick setup wizard.
   */
  public function quickSetup() {
    $build = [];
    
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['quick-setup-header']],
    ];
    
    $build['header']['title'] = [
      '#markup' => '<h1>⚡ Quick Setup Wizard</h1>',
    ];
    
    $build['header']['description'] = [
      '#markup' => '<p class="lead">Get your internship system up and running in minutes with this guided setup.</p>',
    ];

    // Setup steps
    $build['steps'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['setup-steps', 'row']],
    ];

    $steps = [
      [
        'title' => '1. System Settings',
        'description' => 'Configure basic internship system settings',
        'route' => 'avt_internship.admin_settings',
        'icon' => '⚙️',
        'completed' => $this->checkSystemSettings(),
      ],
      [
        'title' => '2. Communication Setup',
        'description' => 'Configure SMS and Email notifications',
        'route' => 'avt_communication.settings',
        'icon' => '📡',
        'completed' => $this->checkCommunicationSettings(),
      ],
      [
        'title' => '3. User Roles',
        'description' => 'Set up user permissions and roles',
        'route' => 'entity.user_role.collection',
        'icon' => '👥',
        'completed' => $this->checkUserRoles(),
      ],
      [
        'title' => '4. Content Types',
        'description' => 'Review internship-related content types',
        'route' => 'entity.node_type.collection',
        'icon' => '📝',
        'completed' => $this->checkContentTypes(),
      ],
    ];

    foreach ($steps as $index => $step) {
      $build['steps']['step_' . $index] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['col-md-6', 'mb-4']],
      ];

      $status_class = $step['completed'] ? 'border-success' : 'border-warning';
      $status_icon = $step['completed'] ? '✅' : '⏳';

      $build['steps']['step_' . $index]['card'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card', 'h-100', $status_class]],
      ];

      $build['steps']['step_' . $index]['card']['body'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card-body']],
      ];

      $build['steps']['step_' . $index]['card']['body']['header'] = [
        '#markup' => sprintf('<h5 class="card-title">%s %s %s</h5>', 
          $step['icon'], $step['title'], $status_icon
        ),
      ];

      $build['steps']['step_' . $index]['card']['body']['description'] = [
        '#markup' => sprintf('<p class="card-text">%s</p>', $step['description']),
      ];

      $build['steps']['step_' . $index]['card']['body']['action'] = [
        '#markup' => Link::createFromRoute(
          $step['completed'] ? 'Review Settings' : 'Configure Now',
          $step['route'],
          [],
          ['attributes' => ['class' => ['btn', $step['completed'] ? 'btn-outline-success' : 'btn-primary']]]
        )->toString(),
      ];
    }

    // Progress indicator
    $completed_steps = array_filter($steps, function($step) { return $step['completed']; });
    $progress = count($completed_steps) / count($steps) * 100;
    
    $build['progress'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['progress-section', 'mt-4']],
      '#weight' => -1,
    ];
    
    $build['progress']['title'] = [
      '#markup' => '<h3>Setup Progress</h3>',
    ];
    
    $build['progress']['bar'] = [
      '#markup' => sprintf(
        '<div class="progress mb-3"><div class="progress-bar %s" style="width: %d%%">%d%% Complete</div></div>',
        $progress == 100 ? 'bg-success' : 'bg-primary',
        $progress,
        $progress
      ),
    ];

    // Action buttons
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['action-buttons', 'mt-4']],
    ];

    $build['actions']['dashboard'] = [
      '#markup' => Link::createFromRoute(
        '🏠 Back to Dashboard',
        'avt_internship.admin_dashboard',
        [],
        ['attributes' => ['class' => ['btn', 'btn-outline-secondary', 'me-2']]]
      )->toString(),
    ];

    $build['actions']['guide'] = [
      '#markup' => Link::createFromRoute(
        '📚 User Guide',
        'avt_internship.user_guide',
        [],
        ['attributes' => ['class' => ['btn', 'btn-outline-info']]]
      )->toString(),
    ];

    // Add CSS
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
        .quick-setup-header { margin-bottom: 2rem; }
        .setup-steps .card { transition: transform 0.2s; }
        .setup-steps .card:hover { transform: translateY(-2px); }
        .border-success { border-left: 4px solid #28a745 !important; }
        .border-warning { border-left: 4px solid #ffc107 !important; }
        .progress-section { background: #f8f9fa; padding: 1.5rem; border-radius: 0.5rem; }
        .action-buttons { text-align: center; }
        '
      ],
      'quick-setup-styles'
    ];

    return $build;
  }

  /**
   * Check if system settings are configured.
   */
  private function checkSystemSettings() {
    $config = $this->config('avt_internship.settings');
    return !empty($config->get('system_configured'));
  }

  /**
   * Check if communication settings are configured.
   */
  private function checkCommunicationSettings() {
    $config = $this->config('avt_communication.settings');
    return !empty($config->get('sms_api_url')) || !empty($config->get('email_smtp_host'));
  }

  /**
   * Check if user roles are properly configured.
   */
  private function checkUserRoles() {
    $roles = ['faculty', 'student', 'admin'];
    foreach ($roles as $role) {
      if (!\Drupal::entityTypeManager()->getStorage('user_role')->load($role)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Check if content types are configured.
   */
  private function checkContentTypes() {
    $content_types = ['internship_application', 'job_opening'];
    foreach ($content_types as $type) {
      if (!\Drupal::entityTypeManager()->getStorage('node_type')->load($type)) {
        return FALSE;
      }
    }
    return TRUE;
  }

}