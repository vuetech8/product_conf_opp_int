<?php

namespace Drupal\conference_system\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for Conference System admin dashboard.
 */
class ConferenceAdminController extends ControllerBase {

  /**
   * Display the conference management dashboard.
   */
  public function dashboard() {
    $build = [];

    // Dashboard header
    $build['header'] = [
      '#markup' => '<div class="conference-dashboard-header">
        <h1>Conference Management System</h1>
        <p>Manage conferences, speakers, committees, and registrations from this central dashboard.</p>
      </div>',
    ];

    // Quick actions section
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['conference-quick-actions']],
      'title' => [
        '#markup' => '<h2>Quick Actions</h2>',
      ],
      'actions' => [
        '#theme' => 'item_list',
        '#items' => [
          Link::createFromRoute('📖 User Guide & Setup Instructions', 'conference_system.user_guide', [], [
            'attributes' => ['class' => ['button', 'button--primary']],
          ]),
          Link::createFromRoute('⚡ Quick Setup Wizard', 'conference_system.quick_setup', [], [
            'attributes' => ['class' => ['button', 'button--action']],
          ]),
          Link::createFromRoute('🏗️ Content Type Generator', 'conference_system.content_types', [], [
            'attributes' => ['class' => ['button']],
          ]),
          Link::createFromRoute('📝 Webform Generator', 'conference_system.webforms', [], [
            'attributes' => ['class' => ['button']],
          ]),
          Link::createFromRoute('⚙️ System Settings', 'conference_system.settings', [], [
            'attributes' => ['class' => ['button']],
          ]),
        ],
      ],
    ];

    // Current status section
    $build['status'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['conference-status']],
      'title' => [
        '#markup' => '<h2>System Status</h2>',
      ],
      'content' => [
        '#markup' => $this->getSystemStatus(),
      ],
    ];

    // Recent activity
    $build['activity'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['conference-activity']],
      'title' => [
        '#markup' => '<h2>Recent Activity</h2>',
      ],
      'content' => [
        '#markup' => $this->getRecentActivity(),
      ],
    ];

    // Content management links
    $build['content_links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['conference-content-links']],
      'title' => [
        '#markup' => '<h2>Content Management</h2>',
      ],
      'links' => [
        '#theme' => 'item_list',
        '#items' => [
          Link::createFromRoute('View All Conferences', 'system.admin_content', [], [
            'query' => ['type' => 'conference'],
          ]),
          Link::createFromRoute('View All Speakers', 'system.admin_content', [], [
            'query' => ['type' => 'speaker'],
          ]),
          Link::createFromRoute('View Committee Members', 'system.admin_content', [], [
            'query' => ['type' => 'committee_member'],
          ]),
          Link::createFromRoute('View Registrations', 'entity.webform.results_submissions', ['webform' => 'conference_registration', 'submission_view' => 'default']),
        ],
      ],
    ];

    // Add CSS for styling
    $build['#attached']['library'][] = 'conference_system/admin';

    return $build;
  }

  /**
   * Get system status information.
   */
  protected function getSystemStatus() {
    $entity_type_manager = $this->entityTypeManager();
    
    $status_items = [];
    
    // Check if conference content type exists
    $conference_exists = $this->contentTypeExists('conference');
    $speaker_exists = $this->contentTypeExists('speaker');
    $committee_exists = $this->contentTypeExists('committee_member');
    
    $status_items[] = '✅ Conference Content Type: ' . ($conference_exists ? 'Created' : '❌ Not Created');
    $status_items[] = '✅ Speaker Content Type: ' . ($speaker_exists ? 'Created' : '❌ Not Created');
    $status_items[] = '✅ Committee Content Type: ' . ($committee_exists ? 'Created' : '❌ Not Created');
    
    // Count existing content
    if ($conference_exists) {
      $conference_count = $entity_type_manager->getStorage('node')->getQuery()
        ->condition('type', 'conference')
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      $status_items[] = "📊 Total Conferences: {$conference_count}";
    }
    
    if ($speaker_exists) {
      $speaker_count = $entity_type_manager->getStorage('node')->getQuery()
        ->condition('type', 'speaker')
        ->accessCheck(FALSE)
        ->count()
        ->execute();
      $status_items[] = "👥 Total Speakers: {$speaker_count}";
    }
    
    // Check webforms
    try {
      $webform_storage = $entity_type_manager->getStorage('webform');
      $all_webforms = $webform_storage->loadMultiple();
      $conference_forms = array();
      foreach ($all_webforms as $webform) {
        if (strpos($webform->id(), 'conference') !== FALSE) {
          $conference_forms[] = $webform;
        }
      }
      $status_items[] = "📝 Conference Webforms: " . count($conference_forms);
    } catch (\Exception $e) {
      $status_items[] = "📝 Conference Webforms: 0";
    }
    
    return '<ul><li>' . implode('</li><li>', $status_items) . '</li></ul>';
  }

  /**
   * Get recent activity information.
   */
  protected function getRecentActivity() {
    $entity_type_manager = $this->entityTypeManager();
    
    $activities = [];
    
    try {
      // Recent conferences
      $recent_conferences = $entity_type_manager->getStorage('node')->getQuery()
        ->condition('type', 'conference')
        ->sort('created', 'DESC')
        ->range(0, 5)
        ->accessCheck(FALSE)
        ->execute();
      
      if ($recent_conferences) {
        $conferences = $entity_type_manager->getStorage('node')->loadMultiple($recent_conferences);
        foreach ($conferences as $conference) {
          $activities[] = "📅 Conference '{$conference->label()}' created";
        }
      }
      
      // Recent speakers
      $recent_speakers = $entity_type_manager->getStorage('node')->getQuery()
        ->condition('type', 'speaker')
        ->sort('created', 'DESC')
        ->range(0, 3)
        ->accessCheck(FALSE)
        ->execute();
      
      if ($recent_speakers) {
        $speakers = $entity_type_manager->getStorage('node')->loadMultiple($recent_speakers);
        foreach ($speakers as $speaker) {
          $activities[] = "👤 Speaker '{$speaker->label()}' added";
        }
      }
      
    } catch (\Exception $e) {
      $activities[] = "ℹ️ No recent activity (content types may not be created yet)";
    }
    
    if (empty($activities)) {
      $activities[] = "ℹ️ No recent activity. Start by creating content types using the Quick Setup wizard.";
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

}