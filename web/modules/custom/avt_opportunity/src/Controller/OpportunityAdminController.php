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

    // Enhanced inline styles within Drupal admin
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .govt-dashboard-container { max-width: 1400px; margin: 0 auto; padding: 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .govt-hero-dashboard { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #06b6d4 100%); border-radius: 20px; padding: 40px; margin-bottom: 30px; color: white; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.15); position: relative; overflow: hidden; }
        .govt-hero-dashboard::before { content: ""; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); animation: shimmer 3s ease-in-out infinite; }
        @keyframes shimmer { 0%, 100% { opacity: 0; } 50% { opacity: 1; } }
        .govt-dashboard-icon { font-size: 4rem; margin-bottom: 20px; animation: pulse-dashboard 2s infinite; position: relative; z-index: 2; }
        @keyframes pulse-dashboard { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        .govt-dashboard-title { font-size: 2.8rem; font-weight: 700; margin: 0 0 15px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); position: relative; z-index: 2; }
        .govt-dashboard-subtitle { font-size: 1.2rem; margin: 0; opacity: 0.95; line-height: 1.6; position: relative; z-index: 2; }

        .govt-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; margin: 30px 0; }
        .govt-stat-card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); border: 1px solid #f1f5f9; transition: all 0.3s ease; position: relative; overflow: hidden; }
        .govt-stat-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #3b82f6, #06b6d4); }
        .govt-stat-card:hover { transform: translateY(-8px); box-shadow: 0 25px 50px rgba(0,0,0,0.15); }
        .govt-stat-icon { font-size: 3rem; margin-bottom: 15px; display: block; }
        .govt-stat-title { color: #1e293b; font-size: 1.1rem; font-weight: 600; margin-bottom: 10px; }
        .govt-stat-number { font-size: 3rem; font-weight: 800; color: #3b82f6; margin-bottom: 8px; line-height: 1; }
        .govt-stat-desc { color: #64748b; font-size: 0.95rem; margin: 0; }

        .govt-dashboard-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px; }
        .govt-dashboard-section { background: white; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #f1f5f9; }
        .govt-section-header { background: linear-gradient(135deg, #1e293b 0%, #374151 100%); color: white; padding: 25px 30px; }
        .govt-section-title { font-size: 1.4rem; font-weight: 600; margin: 0; display: flex; align-items: center; gap: 12px; }
        .govt-section-body { padding: 30px; }

        .govt-quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .govt-action-card { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border: 2px solid #e2e8f0; border-radius: 15px; padding: 25px; text-align: center; transition: all 0.3s ease; cursor: pointer; }
        .govt-action-card:hover { border-color: #3b82f6; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); transform: translateY(-3px); box-shadow: 0 10px 25px rgba(59, 130, 246, 0.15); }
        .govt-action-icon { font-size: 2.5rem; margin-bottom: 15px; display: block; }
        .govt-action-card a { color: #1e293b; text-decoration: none; font-weight: 600; font-size: 1rem; }
        .govt-action-card:hover a { color: #3b82f6; }

        .govt-status-list { list-style: none; padding: 0; margin: 0; }
        .govt-status-list li { display: flex; align-items: center; gap: 12px; padding: 15px 20px; background: #f8fafc; border-radius: 10px; margin-bottom: 12px; border-left: 4px solid #e2e8f0; transition: all 0.3s ease; }
        .govt-status-list li:hover { background: #eff6ff; border-left-color: #3b82f6; }
        .govt-status-list li.success { border-left-color: #10b981; background: linear-gradient(135deg, #f0fdf4, #dcfce7); }
        .govt-status-list li.warning { border-left-color: #f59e0b; background: linear-gradient(135deg, #fefce8, #fef3c7); }

        .govt-activity-list { list-style: none; padding: 0; margin: 0; max-height: 300px; overflow-y: auto; }
        .govt-activity-list li { padding: 15px 20px; border-bottom: 1px solid #e2e8f0; transition: all 0.3s ease; }
        .govt-activity-list li:hover { background: #f8fafc; }
        .govt-activity-list li:last-child { border-bottom: none; }

        .govt-content-links { margin-top: 30px; }
        .govt-content-links ul { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
        .govt-content-links li { background: white; border: 2px solid #e2e8f0; border-radius: 12px; transition: all 0.3s ease; }
        .govt-content-links li:hover { border-color: #3b82f6; box-shadow: 0 8px 25px rgba(59, 130, 246, 0.1); }
        .govt-content-links a { display: block; padding: 20px; color: #1e293b; text-decoration: none; font-weight: 500; }
        .govt-content-links a:hover { color: #3b82f6; }

        @media (max-width: 1024px) {
          .govt-dashboard-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
          .govt-dashboard-container { padding: 10px; }
          .govt-hero-dashboard { padding: 25px; }
          .govt-dashboard-title { font-size: 2.2rem; }
          .govt-stats-grid { grid-template-columns: 1fr; }
        }
      ',
    ];

    $build['container_open'] = [
      '#markup' => '<div class="govt-dashboard-container">',
    ];

    // Hero Dashboard Section
    $build['hero'] = [
      '#markup' => '
      <div class="govt-hero-dashboard">
        <div class="govt-dashboard-icon">🏛️</div>
        <h1 class="govt-dashboard-title">Government Opportunity Management</h1>
        <p class="govt-dashboard-subtitle">Comprehensive administrative interface for managing career opportunities, government job postings, and streamlined application processes</p>
      </div>',
    ];

    // Enhanced Statistics Cards
    $build['stats'] = [
      '#markup' => '<div class="govt-stats-grid">
        <div class="govt-stat-card">
          <div class="govt-stat-icon">🎯</div>
          <div class="govt-stat-title">Total Opportunities</div>
          <div class="govt-stat-number">' . $this->getOpportunityCount() . '</div>
          <div class="govt-stat-desc">Active government job postings and career opportunities</div>
        </div>
        <div class="govt-stat-card">
          <div class="govt-stat-icon">📄</div>
          <div class="govt-stat-title">Total Applications</div>
          <div class="govt-stat-number">' . $this->getApplicationCount() . '</div>
          <div class="govt-stat-desc">Job applications received from candidates</div>
        </div>
        <div class="govt-stat-card">
          <div class="govt-stat-icon">📂</div>
          <div class="govt-stat-title">Job Categories</div>
          <div class="govt-stat-number">' . $this->getCategoryCount() . '</div>
          <div class="govt-stat-desc">Different government opportunity categories</div>
        </div>
      </div>',
    ];

    // Main Dashboard Grid
    $build['main_content_open'] = [
      '#markup' => '<div class="govt-dashboard-grid">',
    ];

    // Left Column - Quick Actions
    $build['quick_actions'] = [
      '#markup' => '<div class="govt-dashboard-section">
        <div class="govt-section-header">
          <h2 class="govt-section-title">⚡ Quick Actions</h2>
        </div>
        <div class="govt-section-body">
          <div class="govt-quick-actions">
            <div class="govt-action-card">
              <div class="govt-action-icon">📝</div>
              ' . Link::createFromRoute('Create Opportunity', 'node.add', ['node_type' => 'opportunity'])->toString() . '
            </div>
            <div class="govt-action-card">
              <div class="govt-action-icon">👥</div>
              ' . Link::createFromRoute('Manage Users', 'entity.user.collection')->toString() . '
            </div>
            <div class="govt-action-card">
              <div class="govt-action-icon">📊</div>
              ' . Link::createFromRoute('View Reports', 'system.admin_reports')->toString() . '
            </div>
            <div class="govt-action-card">
              <div class="govt-action-icon">⚙️</div>
              ' . Link::createFromRoute('System Settings', 'avt_opportunity.settings')->toString() . '
            </div>
          </div>
        </div>
      </div>',
    ];

    // Right Column - System Status
    $build['system_status'] = [
      '#markup' => '<div class="govt-dashboard-section">
        <div class="govt-section-header">
          <h2 class="govt-section-title">🔧 System Status</h2>
        </div>
        <div class="govt-section-body">
          ' . $this->getSystemStatus() . '
        </div>
      </div>',
    ];

    $build['main_content_close'] = [
      '#markup' => '</div>',
    ];

    // Recent Activity Section
    $build['recent_activity'] = [
      '#markup' => '<div class="govt-dashboard-section" style="margin-top: 30px;">
        <div class="govt-section-header">
          <h2 class="govt-section-title">📈 Recent Activity</h2>
        </div>
        <div class="govt-section-body">
          ' . $this->getRecentActivity() . '
        </div>
      </div>',
    ];

    // Content Management Links
    $build['content_links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['govt-content-links']],
      'links' => [
        '#theme' => 'item_list',
        '#items' => [
          Link::createFromRoute('📄 View All Opportunities', 'system.admin_content', [], [
            'query' => ['type' => 'opportunity'],
          ]),
          Link::createFromRoute('📋 View All Applications', 'entity.webform.results_submissions', ['webform' => 'job_application', 'submission_view' => 'default']),
          Link::createFromRoute('🗂️ Manage Categories', 'entity.taxonomy_vocabulary.overview_form', ['taxonomy_vocabulary' => 'job_categories']),
          Link::createFromRoute('👥 User Management', 'entity.user.collection'),
        ],
      ],
    ];

    $build['container_close'] = [
      '#markup' => '</div>',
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
    if ($opportunity_exists) {
      $status_items[] = '<li class="success">✅ <strong>Opportunity Content Type:</strong> Created</li>';
    } else {
      $status_items[] = '<li class="warning">❌ <strong>Opportunity Content Type:</strong> Not Created</li>';
    }
    
    // Check if company content type exists
    $company_exists = $this->contentTypeExists('company');
    if ($company_exists) {
      $status_items[] = '<li class="success">✅ <strong>Company Content Type:</strong> Created</li>';
    } else {
      $status_items[] = '<li class="warning">❌ <strong>Company Content Type:</strong> Not Created</li>';
    }
    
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
      $forms_count = count($opportunity_forms);
      if ($forms_count > 0) {
        $status_items[] = '<li class="success">✅ <strong>Job Application Forms:</strong> ' . $forms_count . ' configured</li>';
      } else {
        $status_items[] = '<li class="warning">❌ <strong>Job Application Forms:</strong> 0 configured</li>';
      }
    } catch (\Exception $e) {
      $status_items[] = '<li class="warning">❌ <strong>Job Application Forms:</strong> 0 configured</li>';
    }
    
    // Check taxonomy
    $job_categories_exists = $this->vocabularyExists('job_categories');
    if ($job_categories_exists) {
      $status_items[] = '<li class="success">✅ <strong>Job Categories Vocabulary:</strong> Created</li>';
    } else {
      $status_items[] = '<li class="warning">❌ <strong>Job Categories Vocabulary:</strong> Not Created</li>';
    }

    return '<ul class="govt-status-list">' . implode('', $status_items) . '</ul>';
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
        ->range(0, 8)
        ->accessCheck(FALSE)
        ->execute();
      
      if (!empty($recent_opportunities)) {
        $opportunities = $entity_type_manager->getStorage('node')->loadMultiple($recent_opportunities);
        foreach ($opportunities as $opportunity) {
          $activities[] = '<li>🎯 <strong>Opportunity created:</strong> "' . $opportunity->label() . '"</li>';
        }
      }
      
      // Add some sample activities for demonstration
      if (count($activities) < 3) {
        $activities[] = '<li>📊 <strong>System Status:</strong> Government opportunity system initialized</li>';
        $activities[] = '<li>� <strong>Configuration:</strong> Content types and taxonomy ready for setup</li>';
      }
      
    } catch (\Exception $e) {
      $activities[] = '<li>ℹ️ <strong>No recent activity</strong> - Content types may not be created yet</li>';
    }
    
    if (empty($activities)) {
      $activities[] = '<li>ℹ️ <strong>No recent activity</strong> - Start by creating content types using the <a href="/admin/content/opportunity/guide" style="color: #3b82f6; font-weight: 500;">User Guide</a></li>';
      $activities[] = '<li>🚀 <strong>Getting Started:</strong> Set up your government opportunity system step by step</li>';
      $activities[] = '<li>📝 <strong>Next Steps:</strong> Create opportunity content types and configure taxonomy</li>';
    }

    return '<ul class="govt-activity-list">' . implode('', $activities) . '</ul>';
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