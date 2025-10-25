<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Opportunity Management Dashboard.
 */
class OpportunityAdminController extends ControllerBase {

  /**
   * Display the main dashboard.
   */
  public function dashboard() {
    $build = [];

    // Dashboard header
    $build['header'] = [
      '#markup' => '<div class="opportunity-admin">
        <div class="admin-header">
          <h1>🎯 Opportunity Management Dashboard</h1>
          <p>Comprehensive admin interface for managing career opportunities, job postings, and application processes</p>
        </div>
      </div>',
    ];

    // System statistics
    $build['stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['admin-stats']],
      'opportunities' => [
        '#markup' => '<div class="stat-card">
          <h3>🎯 Total Opportunities</h3>
          <div class="stat-number">' . $this->getOpportunityCount() . '</div>
          <p class="stat-description">Active job postings and career opportunities</p>
        </div>',
      ],
      'applications' => [
        '#markup' => '<div class="stat-card">
          <h3>📄 Total Applications</h3>
          <div class="stat-number">' . $this->getApplicationCount() . '</div>
          <p class="stat-description">Job applications received</p>
        </div>',
      ],
      'categories' => [
        '#markup' => '<div class="stat-card">
          <h3>📂 Job Categories</h3>
          <div class="stat-number">' . $this->getCategoryCount() . '</div>
          <p class="stat-description">Different opportunity categories</p>
        </div>',
      ],
    ];

    // Quick actions
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['quick-actions']],
      'title' => [
        '#markup' => '<h2>⚡ Quick Actions</h2>',
      ],
      'actions' => [
        '#markup' => '<div class="action-grid">
          <div class="action-item">
            <span class="icon">📝</span>
            ' . Link::createFromRoute('Create Opportunity', 'node.add', ['node_type' => 'opportunity'])->toString() . '
          </div>
          <div class="action-item">
            <span class="icon">👥</span>
            ' . Link::createFromRoute('Manage Users', 'entity.user.collection')->toString() . '
          </div>
          <div class="action-item">
            <span class="icon">📊</span>
            ' . Link::createFromRoute('View Reports', 'system.admin_reports')->toString() . '
          </div>
          <div class="action-item">
            <span class="icon">⚙️</span>
            ' . Link::createFromRoute('System Settings', 'avt_opportunity.settings')->toString() . '
          </div>
        </div>',
      ],
    ];

    // System status
    $build['system_status'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['system-status']],
      'title' => [
        '#markup' => '<h2>🔧 System Status</h2>',
      ],
      'status' => [
        '#markup' => $this->getSystemStatus(),
      ],
    ];

    // Recent activity
    $build['recent_activity'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['recent-activity']],
      'title' => [
        '#markup' => '<h2>📈 Recent Activity</h2>',
      ],
      'activity' => [
        '#markup' => $this->getRecentActivity(),
      ],
    ];

    // Content management links
    $build['content_links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['opportunity-content-links']],
      'title' => [
        '#markup' => '<h2>📋 Content Management</h2>',
      ],
      'links' => [
        '#theme' => 'item_list',
        '#items' => [
          Link::createFromRoute('View All Opportunities', 'system.admin_content', [], [
            'query' => ['type' => 'opportunity'],
          ]),
          Link::createFromRoute('View All Applications', 'entity.webform.results_submissions', ['webform' => 'job_application', 'submission_view' => 'default']),
          Link::createFromRoute('Manage Categories', 'entity.taxonomy_vocabulary.overview_form', ['taxonomy_vocabulary' => 'job_categories']),
          Link::createFromRoute('User Management', 'entity.user.collection'),
        ],
      ],
    ];

    // Add CSS for styling
    $build['#attached']['library'][] = 'avt_opportunity/admin';

    return $build;
  }

  /**
   * Get opportunity count.
   */
  protected function getOpportunityCount() {
    try {
      $count = $this->entityTypeManager()->getStorage('node')->getQuery()
        ->condition('type', 'opportunity')
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      return $count;
    } catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get application count.
   */
  protected function getApplicationCount() {
    try {
      $count = $this->entityTypeManager()->getStorage('webform_submission')->getQuery()
        ->condition('webform_id', 'job_application')
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      return $count;
    } catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get category count.
   */
  protected function getCategoryCount() {
    try {
      $count = $this->entityTypeManager()->getStorage('taxonomy_term')->getQuery()
        ->condition('vid', 'job_categories')
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      return $count;
    } catch (\Exception $e) {
      return 0;
    }
  }

  /**
   * Get system status information.
   */
  protected function getSystemStatus() {
    $entity_type_manager = $this->entityTypeManager();
    
    $status_items = [];
    
    // Check if opportunity content type exists
    $opportunity_exists = $this->contentTypeExists('opportunity');
    $company_exists = $this->contentTypeExists('company');
    
    $status_items[] = '✅ Opportunity Content Type: ' . ($opportunity_exists ? 'Created' : '❌ Not Created');
    $status_items[] = '✅ Company Content Type: ' . ($company_exists ? 'Created' : '❌ Not Created');
    
    // Check webforms
    try {
      $webform_storage = $entity_type_manager->getStorage('webform');
      $all_webforms = $webform_storage->loadMultiple();
      $opportunity_forms = array();
      foreach ($all_webforms as $webform) {
        if (strpos($webform->id(), 'job') !== FALSE || strpos($webform->id(), 'application') !== FALSE) {
          $opportunity_forms[] = $webform;
        }
      }
      $status_items[] = "📝 Job Application Forms: " . count($opportunity_forms);
    } catch (\Exception $e) {
      $status_items[] = "📝 Job Application Forms: 0";
    }
    
    // Check taxonomy
    $job_categories_exists = $this->vocabularyExists('job_categories');
    $status_items[] = '📂 Job Categories Vocabulary: ' . ($job_categories_exists ? 'Created' : '❌ Not Created');

    return '<ul><li>' . implode('</li><li>', $status_items) . '</li></ul>';
  }

  /**
   * Get recent activity information.
   */
  protected function getRecentActivity() {
    $entity_type_manager = $this->entityTypeManager();
    
    $activities = [];
    
    try {
      // Recent opportunities
      $recent_opportunities = $entity_type_manager->getStorage('node')->getQuery()
        ->condition('type', 'opportunity')
        ->sort('created', 'DESC')
        ->range(0, 5)
        ->accessCheck(FALSE)
        ->execute();
      
      if (!empty($recent_opportunities)) {
        $opportunities = $entity_type_manager->getStorage('node')->loadMultiple($recent_opportunities);
        foreach ($opportunities as $opportunity) {
          $activities[] = "🎯 Opportunity '{$opportunity->label()}' created";
        }
      }
      
    } catch (\Exception $e) {
      $activities[] = "ℹ️ No recent activity (content types may not be created yet)";
    }
    
    if (empty($activities)) {
      $activities[] = "ℹ️ No recent activity. Start by creating content types using the User Guide.";
    }

    return '<ul><li>' . implode('</li><li>', array_slice($activities, 0, 8)) . '</li></ul>';
  }

  /**
   * Check if a content type exists.
   */
  protected function contentTypeExists($type) {
    try {
      $node_type = $this->entityTypeManager()->getStorage('node_type')->load($type);
      return !empty($node_type);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Check if a vocabulary exists.
   */
  protected function vocabularyExists($vid) {
    try {
      $vocabulary = $this->entityTypeManager()->getStorage('taxonomy_vocabulary')->load($vid);
      return !empty($vocabulary);
    } catch (\Exception $e) {
      return FALSE;
    }
  }

}