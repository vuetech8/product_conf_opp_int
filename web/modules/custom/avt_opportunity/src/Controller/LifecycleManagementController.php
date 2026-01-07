<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Helper\WebformDataHelper;
use Drupal\avt_opportunity\Service\LifecycleManagementService;
use Drupal\avt_opportunity\Service\PostApplyingConfigService;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for lifecycle management admin pages.
 */
class LifecycleManagementController extends ControllerBase {

  /**
   * The lifecycle management service.
   *
   * @var \Drupal\avt_opportunity\Service\LifecycleManagementService
   */
  protected $lifecycleService;

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * Constructs a LifecycleManagementController object.
   */
  public function __construct(LifecycleManagementService $lifecycle_service, PostApplyingConfigService $post_config_service) {
    $this->lifecycleService = $lifecycle_service;
    $this->postConfigService = $post_config_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_opportunity.lifecycle'),
      $container->get('avt_opportunity.post_config')
    );
  }

  /**
   * Overview page showing all posts with lifecycle status summary.
   */
  public function overview() {
    $posts = $this->postConfigService->getAllPosts();
    
    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['lifecycle-overview']],
    ];

    // Get user role for display
    $current_user = \Drupal::currentUser();
    $user_name = $current_user->getDisplayName();
    $user_roles = $current_user->getRoles();
    $role_display = 'User';
    $role_icon = 'bi-person';
    if (in_array('administrator', $user_roles)) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $user_roles)) {
      $role_display = 'Opportunity Admin';
      $role_icon = 'bi-person-gear';
    }
    
    // Header
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-6 fw-bold mb-2">📊 Lifecycle Management Overview</h1>
            <p class="lead mb-0">Track and manage candidate lifecycle status across all opportunity posts</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-6 px-3 py-2 mb-2 d-block">
              <i class="bi ' . $role_icon . '"></i> ' . $role_display . '
            </span>
            <a href="/opportunity-admin/dashboard" class="btn btn-light btn-sm">
              <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
          </div>
        </div>
      </div>',
    ];

    // Summary cards
    $build['summary'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['lifecycle-summary'],
        'style' => 'display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;',
      ],
    ];

    // Get overall statistics
    $total_approved = 0;
    $total_joined = 0;
    $total_completed = 0;
    $total_pending_offers = 0;

    foreach ($posts as $post) {
      $stats = $this->lifecycleService->getApplicationStatistics($post['id']);
      $total_approved += ($stats['by_application_status']['approved'] ?? 0) + ($stats['by_application_status']['selected'] ?? 0);
      $total_joined += $stats['by_lifecycle_status']['joined'] ?? 0;
      $total_completed += $stats['by_lifecycle_status']['completed'] ?? 0;
      $total_pending_offers += $stats['by_lifecycle_status']['offer_sent'] ?? 0;
    }

    $summary_cards = [
      ['label' => 'Approved/Selected', 'count' => $total_approved, 'color' => '#28a745', 'icon' => '✅'],
      ['label' => 'Pending Offers', 'count' => $total_pending_offers, 'color' => '#17a2b8', 'icon' => '📧'],
      ['label' => 'Currently Joined', 'count' => $total_joined, 'color' => '#007bff', 'icon' => '🎓'],
      ['label' => 'Completed', 'count' => $total_completed, 'color' => '#28a745', 'icon' => '🏆'],
    ];

    foreach ($summary_cards as $i => $card) {
      $build['summary']['card_' . $i] = [
        '#markup' => '
          <div style="background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; text-align: center; border-left: 4px solid ' . $card['color'] . ';">
            <div style="font-size: 32px; margin-bottom: 10px;">' . $card['icon'] . '</div>
            <div style="font-size: 28px; font-weight: bold; color: ' . $card['color'] . ';">' . $card['count'] . '</div>
            <div style="color: #666; font-size: 14px;">' . $card['label'] . '</div>
          </div>
        ',
      ];
    }

    // Posts table
    $header = [
      'post' => $this->t('Post/Position'),
      'type' => $this->t('Type'),
      'approved' => $this->t('Approved'),
      'offer_sent' => $this->t('Offer Sent'),
      'joined' => $this->t('Joined'),
      'completed' => $this->t('Completed'),
      'actions' => $this->t('Actions'),
    ];

    $rows = [];
    foreach ($posts as $post) {
      $stats = $this->lifecycleService->getApplicationStatistics($post['id']);
      
      $approved_count = ($stats['by_application_status']['approved'] ?? 0) + ($stats['by_application_status']['selected'] ?? 0);
      
      $manage_url = Url::fromRoute('avt_opportunity.lifecycle_by_post', ['post_id' => $post['id']]);
      
      $rows[] = [
        'post' => [
          'data' => [
            '#markup' => '<strong>' . htmlspecialchars($post['post_title']) . '</strong><br><small class="text-muted">' . htmlspecialchars($post['batch_name'] ?? $post['post_code']) . '</small>',
          ],
        ],
        'type' => [
          'data' => [
            '#markup' => $this->getTypeBadge($post['post_type']),
          ],
        ],
        'approved' => $approved_count,
        'offer_sent' => $stats['by_lifecycle_status']['offer_sent'] ?? 0,
        'joined' => $stats['by_lifecycle_status']['joined'] ?? 0,
        'completed' => $stats['by_lifecycle_status']['completed'] ?? 0,
        'actions' => [
          'data' => [
            '#type' => 'link',
            '#title' => $this->t('Manage'),
            '#url' => $manage_url,
            '#attributes' => [
              'class' => ['btn', 'btn-primary', 'btn-sm'],
              'style' => 'background: #007bff; color: #fff; padding: 5px 15px; border-radius: 4px; text-decoration: none;',
            ],
          ],
        ],
      ];
    }

    $build['posts_table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No posts configured.'),
      '#attributes' => ['class' => ['table', 'table-striped']],
    ];

    $build['#attached']['library'][] = 'avt_opportunity/admin-styles';

    return $build;
  }

  /**
   * Lifecycle management for a specific post.
   */
  public function byPost($post_id) {
    $post = $this->postConfigService->getPostConfig($post_id);
    if (!$post) {
      $this->messenger()->addError($this->t('Post configuration not found.'));
      return $this->redirect('avt_opportunity.lifecycle_management');
    }

    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['lifecycle-by-post']],
    ];

    // Back link
    $build['back'] = [
      '#type' => 'link',
      '#title' => $this->t('← Back to Overview'),
      '#url' => Url::fromRoute('avt_opportunity.lifecycle_management'),
      '#attributes' => ['class' => ['btn', 'btn-secondary'], 'style' => 'margin-bottom: 20px;'],
    ];

    // Post info
    $build['post_info'] = [
      '#markup' => '<h2>📋 ' . htmlspecialchars($post['post_title']) . '</h2>
        <p class="text-muted">' . htmlspecialchars($post['batch_name'] ?? $post['post_code']) . ' | Type: ' . ucfirst($post['post_type']) . '</p>',
    ];

    // Get applications by status
    $approved_apps = $this->getApplicationsWithDetails($post_id, ['approved', 'selected']);

    // Filter tabs
    $build['filters'] = [
      '#markup' => '
        <div style="margin: 20px 0;">
          <button class="btn btn-outline-primary lifecycle-filter active" data-status="all">All (' . count($approved_apps) . ')</button>
          <button class="btn btn-outline-info lifecycle-filter" data-status="offer_sent">Offer Sent</button>
          <button class="btn btn-outline-success lifecycle-filter" data-status="joined">Joined</button>
          <button class="btn btn-outline-success lifecycle-filter" data-status="completed">Completed</button>
          <button class="btn btn-outline-danger lifecycle-filter" data-status="discontinued">Discontinued</button>
        </div>
      ',
    ];

    // Applications table
    $header = [
      'candidate' => $this->t('Candidate'),
      'email' => $this->t('Email'),
      'app_status' => $this->t('App Status'),
      'lifecycle' => $this->t('Lifecycle Status'),
      'dates' => $this->t('Key Dates'),
      'actions' => $this->t('Actions'),
    ];

    $rows = [];
    foreach ($approved_apps as $app) {
      $update_url = Url::fromRoute('avt_opportunity.lifecycle_update_status', ['application_id' => $app['id']]);
      $history_url = Url::fromRoute('avt_opportunity.lifecycle_history', ['application_id' => $app['id']]);
      
      // Build actions
      $actions = [];
      $actions[] = Link::fromTextAndUrl($this->t('Update'), $update_url)->toString();
      $actions[] = Link::fromTextAndUrl($this->t('History'), $history_url)->toString();
      
      // Add send offer button for approved applications without offer
      if ($post['post_type'] === 'pdf' && 
          in_array($app['lifecycle_status'], ['waiting', '']) &&
          in_array($app['application_status'], ['approved', 'selected'])) {
        $offer_url = Url::fromRoute('avt_opportunity.lifecycle_send_offer', ['application_id' => $app['id']]);
        $actions[] = Link::fromTextAndUrl($this->t('📧 Send Offer'), $offer_url)->toString();
      }

      // Build dates display
      $dates = [];
      if (!empty($app['joining_date'])) {
        $dates[] = 'Joined: ' . date('d M Y', $app['joining_date']);
      }
      if (!empty($app['completion_date'])) {
        $dates[] = 'Completed: ' . date('d M Y', $app['completion_date']);
      }
      if (!empty($app['discontinuation_date'])) {
        $dates[] = 'Discontinued: ' . date('d M Y', $app['discontinuation_date']);
      }

      $rows[] = [
        'candidate' => [
          'data' => [
            '#markup' => '<strong>' . htmlspecialchars($app['candidate_name'] ?? 'N/A') . '</strong>',
          ],
        ],
        'email' => htmlspecialchars($app['candidate_email'] ?? 'N/A'),
        'app_status' => [
          'data' => [
            '#markup' => $this->lifecycleService->getStatusBadge($app['application_status'], 'application'),
          ],
        ],
        'lifecycle' => [
          'data' => [
            '#markup' => $this->lifecycleService->getStatusBadge($app['lifecycle_status'] ?? 'waiting', 'lifecycle'),
          ],
        ],
        'dates' => implode('<br>', $dates) ?: '-',
        'actions' => [
          'data' => [
            '#markup' => implode(' | ', $actions),
          ],
        ],
      ];
    }

    $build['applications_table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No approved/selected applications found for this post.'),
      '#attributes' => ['class' => ['table', 'table-striped', 'lifecycle-table']],
    ];

    return $build;
  }

  /**
   * View status history for an application.
   */
  public function viewHistory($application_id) {
    $application = $this->lifecycleService->getApplication($application_id);
    if (!$application) {
      $this->messenger()->addError($this->t('Application not found.'));
      return $this->redirect('avt_opportunity.lifecycle_management');
    }

    $history = $this->lifecycleService->getStatusHistory($application_id);

    // Load submission for candidate details
    $submission = WebformSubmission::load($application['submission_id']);
    $data = $submission ? $submission->getData() : [];
    $candidate_name = $data['full_name'] ?? $data['applicant_name'] ?? 'Unknown';

    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['status-history']],
    ];

    // Back link
    $post_config = $this->postConfigService->getPostConfig($application['post_config_id']);
    if ($post_config) {
      $build['back'] = [
        '#type' => 'link',
        '#title' => $this->t('← Back to Post'),
        '#url' => Url::fromRoute('avt_opportunity.lifecycle_by_post', ['post_id' => $application['post_config_id']]),
        '#attributes' => ['class' => ['btn', 'btn-secondary'], 'style' => 'margin-bottom: 20px;'],
      ];
    }

    // Get user role for display
    $history_user = \Drupal::currentUser();
    $history_user_roles = $history_user->getRoles();
    $history_role_display = 'User';
    $history_role_icon = 'bi-person';
    if (in_array('administrator', $history_user_roles)) {
      $history_role_display = 'Administrator';
      $history_role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $history_user_roles)) {
      $history_role_display = 'Opportunity Admin';
      $history_role_icon = 'bi-person-gear';
    }
    
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-3 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h4 class="mb-1">📜 Status History</h4>
            <p class="mb-0 opacity-75">Candidate: <strong>' . htmlspecialchars($candidate_name) . '</strong></p>
          </div>
          <span class="badge bg-light text-primary fs-6 px-3 py-2">
            <i class="bi ' . $history_role_icon . '"></i> ' . $history_role_display . '
          </span>
        </div>
      </div>',
    ];

    // Current status
    $build['current'] = [
      '#markup' => '
        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
          <strong>Current Application Status:</strong> ' . $this->lifecycleService->getStatusBadge($application['application_status'], 'application') . '<br>
          <strong>Current Lifecycle Status:</strong> ' . $this->lifecycleService->getStatusBadge($application['lifecycle_status'] ?? 'waiting', 'lifecycle') . '
        </div>
      ',
    ];

    // History timeline
    if (empty($history)) {
      $build['empty'] = [
        '#markup' => '<p class="text-muted">No status changes recorded.</p>',
      ];
    }
    else {
      $timeline_html = '<div class="timeline" style="position: relative; padding-left: 30px;">';
      
      foreach ($history as $record) {
        $date = date('M d, Y H:i', $record['created_at']);
        $type_label = $record['status_type'] === 'application_status' ? 'Application' : 'Lifecycle';
        $old_status = $record['old_status'] ?? 'N/A';
        $new_status = $record['new_status'];
        
        $timeline_html .= '
          <div style="position: relative; margin-bottom: 20px; padding: 15px; background: #fff; border: 1px solid #ddd; border-radius: 8px; border-left: 4px solid #007bff;">
            <div style="position: absolute; left: -38px; top: 20px; width: 16px; height: 16px; background: #007bff; border-radius: 50%;"></div>
            <small style="color: #666;">' . $date . '</small>
            <div style="font-weight: bold; margin: 5px 0;">' . $type_label . ' Status Changed</div>
            <div>' . htmlspecialchars($old_status) . ' → <strong>' . htmlspecialchars($new_status) . '</strong></div>
            <div style="font-size: 13px; color: #666;">Changed by: ' . htmlspecialchars($record['changed_by_name'] ?? 'System') . '</div>
            ' . (!empty($record['comments']) ? '<div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px;"><em>' . nl2br(htmlspecialchars($record['comments'])) . '</em></div>' : '') . '
          </div>
        ';
      }
      
      $timeline_html .= '</div>';
      
      $build['timeline'] = [
        '#markup' => $timeline_html,
      ];
    }

    return $build;
  }

  /**
   * Get applications with candidate details.
   */
  protected function getApplicationsWithDetails($post_id, array $statuses) {
    $db = \Drupal::database();
    
    $query = $db->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('post_config_id', $post_id)
      ->condition('application_status', $statuses, 'IN')
      ->orderBy('applied_at', 'DESC');

    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);

    // Enrich with candidate details from webform submissions
    foreach ($results as &$app) {
      $submission = WebformSubmission::load($app['submission_id']);
      if ($submission) {
        $data = $submission->getData();
        $app['candidate_name'] = WebformDataHelper::getName($data);
        $app['candidate_email'] = WebformDataHelper::getEmail($data);
      }
    }

    return $results;
  }

  /**
   * Get type badge HTML.
   */
  protected function getTypeBadge($type) {
    $colors = [
      'pdf' => '#6f42c1',
      'normal' => '#17a2b8',
    ];
    $color = $colors[$type] ?? '#6c757d';
    $label = strtoupper($type);

    return '<span style="display:inline-block;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:500;color:#fff;background:' . $color . ';">' . $label . '</span>';
  }

}
