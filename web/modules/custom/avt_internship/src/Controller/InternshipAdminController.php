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

    // Dashboard header
    $build['header'] = [
      '#markup' => '<div class="internship-dashboard-header">
        <h1>🎓 AVT Internship Management System</h1>
        <p>Manage Summer Internships, Year Round Programs, and Ph.D. Visiting Students from this central dashboard.</p>
      </div>',
    ];

    // Quick actions section
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['internship-quick-actions']],
      'title' => [
        '#markup' => '<h2>🚀 Quick Actions</h2>',
      ],
      'actions' => [
        '#theme' => 'item_list',
        '#items' => [
          Link::createFromRoute('📖 User Guide & Documentation', 'avt_internship.user_guide', [], [
            'attributes' => ['class' => ['button', 'button--primary']],
          ]),
          Link::createFromRoute('⚡ Quick Setup Wizard', 'avt_internship.quick_setup', [], [
            'attributes' => ['class' => ['button', 'button--action']],
          ]),
          Link::createFromRoute('🏗️ Content Type Manager', 'avt_internship.content_types', [], [
            'attributes' => ['class' => ['button']],
          ]),
          Link::createFromRoute('📝 Webform Generator', 'avt_internship.webforms', [], [
            'attributes' => ['class' => ['button']],
          ]),
          Link::createFromRoute('⚙️ System Settings', 'avt_internship.admin_settings', [], [
            'attributes' => ['class' => ['button']],
          ]),
        ],
      ],
    ];

    // Statistics section
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['internship-statistics']],
      'title' => [
        '#markup' => '<h2>📊 System Statistics</h2>',
      ],
      'stats' => [
        '#markup' => $this->getStatistics(),
      ],
    ];

    // Content management section
    $build['content_management'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['internship-content-management']],
      'title' => [
        '#markup' => '<h2>📋 Content Management</h2>',
      ],
      'links' => [
        '#theme' => 'item_list',
        '#items' => [
          Link::createFromRoute('View All Applications', 'view.internship_applications.page_1', [], [
            'attributes' => ['class' => ['admin-link']],
          ]),
          Link::createFromRoute('Manage Internship Topics', 'view.internship_topics.page_1', [], [
            'attributes' => ['class' => ['admin-link']],
          ]),
          Link::createFromRoute('User Management', 'entity.user.collection', [], [
            'attributes' => ['class' => ['admin-link']],
          ]),
          Link::createFromRoute('Webform Submissions', 'entity.webform.collection', [], [
            'attributes' => ['class' => ['admin-link']],
          ]),
        ],
      ],
    ];

    // System information
    $build['system_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['internship-system-info']],
      'title' => [
        '#markup' => '<h2>ℹ️ System Information</h2>',
      ],
      'info' => [
        '#markup' => $this->getSystemInfo(),
      ],
    ];

    // Add CSS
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
      <div class="stat-card">
        <div class="stat-number">' . $stats['total_applications'] . '</div>
        <div class="stat-label">Total Applications</div>
      </div>
      <div class="stat-card">
        <div class="stat-number">' . $stats['pending_reviews'] . '</div>
        <div class="stat-label">Pending Reviews</div>
      </div>
      <div class="stat-card">
        <div class="stat-number">' . $stats['active_internships'] . '</div>
        <div class="stat-label">Active Internships</div>
      </div>
      <div class="stat-card">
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
    
    return '<div class="system-info">
      <p><strong>Module Version:</strong> 1.0.0</p>
      <p><strong>System Email:</strong> ' . ($config->get('system_email') ?: 'Not configured') . '</p>
      <p><strong>Email Notifications:</strong> ' . ($config->get('enable_email_notifications') ? 'Enabled' : 'Disabled') . '</p>
      <p><strong>SMS Notifications:</strong> ' . ($config->get('enable_sms_notifications') ? 'Enabled' : 'Disabled') . '</p>
      <p><strong>Token Expiry:</strong> ' . ($config->get('token_expiry_hours') ?: '72') . ' hours</p>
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