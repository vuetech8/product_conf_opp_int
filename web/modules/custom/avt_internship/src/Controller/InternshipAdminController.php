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
        'content' => [
          '#markup' => Link::createFromRoute('🏗️ Content Types', 'avt_internship.content_types', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-secondary']],
          ])->toString(),
        ],
        'forms' => [
          '#markup' => Link::createFromRoute('📝 Webforms', 'avt_internship.webforms', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-info']],
          ])->toString(),
        ],
        'topic_filtering' => [
          '#markup' => Link::createFromRoute('🎯 Topic Filtering', 'avt_topic_filter.admin_settings', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-primary']],
          ])->toString(),
        ],
        'settings' => [
          '#markup' => Link::createFromRoute('⚙️ Settings', 'avt_internship.admin_settings', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-warning']],
          ])->toString(),
        ],
        'avt_tools' => [
          '#markup' => Link::createFromRoute('🚀 AVT Tools', 'avt_communication.overview', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-danger']],
          ])->toString(),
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

    // Content Management Section  
    $build['content_management'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'content-management']],
      'title' => [
        '#markup' => '<h2 class="section-title">📋 Content Management</h2>',
      ],
      'links' => [
        '#type' => 'container',
        '#attributes' => ['class' => ['management-buttons']],
        'all_content' => [
          '#markup' => Link::createFromRoute('📄 All Content', 'system.admin_content', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-primary']],
          ])->toString(),
        ],
        'content_types' => [
          '#markup' => Link::createFromRoute('🏗️ Content Types', 'avt_internship.content_types', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-secondary']],
          ])->toString(),
        ],
        'users' => [
          '#markup' => Link::createFromRoute('👥 Users', 'entity.user.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-info']],
          ])->toString(),
        ],
        'webforms' => [
          '#markup' => Link::createFromRoute('📝 Webforms', 'avt_internship.webforms', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-success']],
          ])->toString(),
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
        <div class="stat-label">Total Applications</div>
      </div>
      <div class="stat-item">
        <div class="stat-number">' . $stats['pending_reviews'] . '</div>
        <div class="stat-label">Pending Reviews</div>
      </div>
      <div class="stat-item">
        <div class="stat-number">' . $stats['active_internships'] . '</div>
        <div class="stat-label">Active Internships</div>
      </div>
      <div class="stat-item">
        <div class="stat-number">' . $stats['completed_internships'] . '</div>
        <div class="stat-label">Completed Programs</div>
      </div>
    </div>';
  }

  /**
   * Get system information.
   */
  protected function getSystemInfo() {
    $config = \Drupal::config('avt_internship.settings');
    
    return '<div class="system-info-grid">
      <div class="info-item">
        <strong>Module Version:</strong> 1.0.0
      </div>
      <div class="info-item">
        <strong>System Email:</strong> ' . ($config->get('system_email') ?: 'Not configured') . '
      </div>
      <div class="info-item">
        <strong>Email Notifications:</strong> ' . ($config->get('enable_email_notifications') ? 'Enabled' : 'Disabled') . '
      </div>
      <div class="info-item">
        <strong>SMS Notifications:</strong> ' . ($config->get('enable_sms_notifications') ? 'Enabled' : 'Disabled') . '
      </div>
      <div class="info-item">
        <strong>Token Expiry:</strong> ' . ($config->get('token_expiry_hours') ?: '72') . ' hours
      </div>
    </div>';
  }

  /**
   * Get total application count.
   */
  protected function getApplicationCount() {
    try {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_application')
        ->accessCheck(FALSE);
      return $query->count()->execute();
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
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_application')
        ->condition('field_application_status', ['submitted', 'under_review'], 'IN')
        ->accessCheck(FALSE);
      return $query->count()->execute();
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
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_application')
        ->condition('field_application_status', 'joined')
        ->accessCheck(FALSE);
      return $query->count()->execute();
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
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_application')
        ->condition('field_application_status', 'completed')
        ->accessCheck(FALSE);
      return $query->count()->execute();
    }
    catch (\Exception $e) {
      return 0;
    }
  }

}