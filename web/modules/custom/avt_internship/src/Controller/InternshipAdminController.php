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
          '#markup' => Link::createFromRoute('🏗️ Content Types', 'entity.node_type.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-secondary']],
          ])->toString(),
        ],
        'forms' => [
          '#markup' => Link::createFromRoute('📝 Webforms', 'entity.webform.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-info']],
          ])->toString(),
        ],
        'drupal_config' => [
          '#markup' => '<a href="/admin/config" class="btn btn-outline-warning">⚙️ Site Configuration</a>',
        ],
        'file_system' => [
          '#markup' => '<a href="/admin/config/media/file-system" class="btn btn-outline-success">📁 File System</a>',
        ],
        'communication' => [
          '#markup' => '<a href="/admin/config/system/avt-communication/dashboard" class="btn btn-outline-danger">📡 Communication System</a>',
        ],
        'faculty_sync' => [
          '#markup' => '<a href="/admin/config/avt-internship/faculty-sync" class="btn btn-outline-primary">👥 Faculty Sync API</a>',
        ],
        'database' => [
          '#markup' => Link::createFromRoute('🗄️ Database Tables', 'avt_internship.database.list', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-dark']],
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
          '#markup' => Link::createFromRoute('🏗️ Content Types', 'entity.node_type.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-secondary']],
          ])->toString(),
        ],
        'users' => [
          '#markup' => Link::createFromRoute('👥 Users', 'entity.user.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-info']],
          ])->toString(),
        ],
        'webforms' => [
          '#markup' => Link::createFromRoute('📝 Webforms', 'entity.webform.collection', [], [
            'attributes' => ['class' => ['btn', 'btn-outline-primary']],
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