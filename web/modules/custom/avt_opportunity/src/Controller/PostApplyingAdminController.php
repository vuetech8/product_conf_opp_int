<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for post applying administration pages.
 */
class PostApplyingAdminController extends ControllerBase {

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    return $instance;
  }

  /**
   * List all post configurations.
   */
  public function listPosts() {
    $build = [];

    // Add action links
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['action-links-wrapper'],
        'style' => 'display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;',
      ],
    ];

    $build['actions']['add'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Post Configuration'),
      '#url' => Url::fromRoute('avt_opportunity.post_config_add'),
      '#attributes' => [
        'class' => ['button', 'button--primary'],
        'style' => 'padding: 8px 16px; background: #0073aa; color: white; text-decoration: none; border-radius: 4px; font-weight: 500;',
      ],
    ];

    $build['actions']['cycles'] = [
      '#type' => 'link',
      '#title' => $this->t('Manage Review Cycles'),
      '#url' => Url::fromRoute('avt_opportunity.review_cycles_overview'),
      '#attributes' => [
        'class' => ['button', 'button--secondary'],
        'style' => 'padding: 8px 16px; background: #f1f1f1; color: #333; text-decoration: none; border-radius: 4px; font-weight: 500; border: 1px solid #ccc;',
      ],
    ];

    // Get all posts
    $all_posts = $this->postConfigService->getAllPosts();

    if (empty($all_posts)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info">' . $this->t('No post configurations found. <a href="@url">Add your first post configuration</a>.', [
          '@url' => Url::fromRoute('avt_opportunity.post_config_add')->toString(),
        ]) . '</div>',
      ];
      return $build;
    }

    // Build table
    $header = [
      $this->t('Post Code'),
      $this->t('Post Title'),
      $this->t('Mode'),
      $this->t('Category'),
      $this->t('Application Period'),
      $this->t('Status'),
      $this->t('Applications'),
      $this->t('Operations'),
    ];

    $rows = [];
    $now = time();
    
    foreach ($all_posts as $post) {
      // Get application count
      $app_count = $this->postConfigService->getApplicationCount($post['id']);
      
      // Get category and its review mode
      $category_name = $this->t('N/A');
      $review_mode = 'batch'; // default
      if (!empty($post['category_tid'])) {
        $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($post['category_tid']);
        if ($term) {
          $category_name = $term->getName();
          if ($term->hasField('field_review_mode') && !$term->get('field_review_mode')->isEmpty()) {
            $review_mode = $term->get('field_review_mode')->value;
          }
        }
      }
      
      // Format mode display
      $mode_label = ($review_mode === 'period') ? 'Period' : 'Batch';
      $mode_class = ($review_mode === 'period') ? 'background: #dbeafe; color: #1e40af;' : 'background: #f0fdf4; color: #166534;';
      
      // Format dates and period display
      $has_start = !empty($post['start_date']);
      $has_end = !empty($post['end_date']);
      
      if ($has_start && $has_end) {
        $start_date = date('M j, Y', $post['start_date']);
        $end_date = date('M j, Y', $post['end_date']);
        $period_display = $start_date . ' → ' . $end_date;
      }
      elseif ($has_start) {
        $start_date = date('M j, Y', $post['start_date']);
        $period_display = 'From ' . $start_date;
      }
      elseif ($has_end) {
        $end_date = date('M j, Y', $post['end_date']);
        $period_display = 'Until ' . $end_date;
      }
      else {
        $period_display = '<em style="color: #6b7280;">Always Open</em>';
      }
      
      // Add batch name if available (for batch mode)
      if ($review_mode === 'batch' && !empty($post['batch_name'])) {
        $period_display = '<strong>' . $post['batch_name'] . '</strong><br><small style="color: #6b7280;">' . $period_display . '</small>';
      }
      
      // Determine status
      $status_label = '';
      $status_style = '';
      
      if ($post['status'] !== 'active') {
        // Manually set to inactive
        $status_label = '⏸️ Inactive';
        $status_style = 'background: #f3f4f6; color: #6b7280; padding: 4px 10px; border-radius: 4px; font-size: 0.85rem;';
      }
      elseif (!$has_start && !$has_end) {
        // No dates = always open
        $status_label = '🟢 Open (Always)';
        $status_style = 'background: #d1fae5; color: #065f46; padding: 4px 10px; border-radius: 4px; font-size: 0.85rem;';
      }
      elseif ($has_start && $now < $post['start_date']) {
        // Not started yet
        $days_until = ceil(($post['start_date'] - $now) / 86400);
        $status_label = '🕐 Upcoming (' . $days_until . 'd)';
        $status_style = 'background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 4px; font-size: 0.85rem;';
      }
      elseif ($has_end && $now > $post['end_date']) {
        // Ended
        $status_label = '🔴 Closed';
        $status_style = 'background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 4px; font-size: 0.85rem;';
      }
      else {
        // Currently active
        if ($has_end) {
          $days_left = ceil(($post['end_date'] - $now) / 86400);
          $status_label = '🟢 Open (' . $days_left . 'd left)';
        }
        else {
          $status_label = '🟢 Open';
        }
        $status_style = 'background: #d1fae5; color: #065f46; padding: 4px 10px; border-radius: 4px; font-size: 0.85rem;';
      }

      // Operations
      $operations = [
        Link::fromTextAndUrl($this->t('Edit'), Url::fromRoute('avt_opportunity.post_config_edit', ['post_id' => $post['id']]))->toString(),
        Link::fromTextAndUrl($this->t('View Applications'), Url::fromRoute('avt_opportunity.applications_report', ['post_id' => $post['id']]))->toString(),
        Link::fromTextAndUrl($this->t('Delete'), Url::fromRoute('avt_opportunity.post_config_delete', ['post_id' => $post['id']]))->toString(),
      ];

      $rows[] = [
        ['data' => ['#markup' => '<strong>' . $post['post_code'] . '</strong>']],
        $post['post_title'],
        ['data' => ['#markup' => '<span style="' . $mode_class . ' padding: 3px 8px; border-radius: 4px; font-size: 0.85rem; font-weight: 500;">' . $mode_label . '</span>']],
        $category_name,
        ['data' => ['#markup' => $period_display]],
        ['data' => ['#markup' => '<span style="' . $status_style . '">' . $status_label . '</span>']],
        ['data' => ['#markup' => '<a href="' . Url::fromRoute('avt_opportunity.applications_report', ['post_id' => $post['id']])->toString() . '" style="color: #3b82f6; font-weight: 600;">' . $app_count . '</a>']],
        ['data' => ['#markup' => implode(' | ', $operations)]],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped']],
    ];

    return $build;
  }

  /**
   * View applications report.
   */
  public function applicationsReport($post_id = NULL) {
    $build = [];

    // Get all posts for batch filter
    $all_posts = $this->postConfigService->getAllPosts();
    
    // If specific post requested
    if ($post_id) {
      $post_config = $this->postConfigService->getPostConfig($post_id);
      if (!$post_config) {
        $this->messenger()->addError($this->t('Post configuration not found.'));
        return $build;
      }

      $build['title'] = [
        '#markup' => '<h2>' . $this->t('Applications for: @title (@batch)', [
          '@title' => $post_config['post_title'],
          '@batch' => $post_config['batch_name'],
        ]) . '</h2>',
      ];

      $applications = $this->postConfigService->getApplicationsForPost($post_id);
    }
    else {
      $build['title'] = [
        '#markup' => '<h2>' . $this->t('All Applications') . '</h2>',
      ];

      // Batch filter form
      $build['filter'] = $this->formBuilder()->getForm('Drupal\avt_opportunity\Form\ApplicationsFilterForm');

      // Get applications based on filter (implement later)
      $applications = [];
    }

    if (empty($applications)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info">' . $this->t('No applications found.') . '</div>',
      ];
      return $build;
    }

    // Build applications table
    $header = [
      $this->t('Candidate'),
      $this->t('Email'),
      $this->t('Post Applied'),
      $this->t('Batch/Cycle'),
      $this->t('Department'),
      $this->t('Faculty Mentor'),
      $this->t('Applied On'),
      $this->t('Submission ID'),
    ];

    $rows = [];
    foreach ($applications as $app) {
      // Load user
      $user = \Drupal\user\Entity\User::load($app['candidate_uid']);
      $candidate_name = $user ? $user->getDisplayName() : $this->t('Unknown');
      $candidate_email = $user ? $user->getEmail() : '';

      // Load faculty
      $faculty = \Drupal\user\Entity\User::load($app['faculty_uid']);
      $faculty_name = $faculty ? $faculty->getDisplayName() : $this->t('N/A');

      // Load department
      $dept_name = $this->t('N/A');
      if ($app['department_tid']) {
        $dept_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($app['department_tid']);
        if ($dept_term) {
          $dept_name = $dept_term->getName();
        }
      }

      // Get post details
      $post = $this->postConfigService->getPostConfig($app['post_config_id']);
      $batch_label = $app['batch_name'] ?: ($post['batch_name'] ?? '');
      
      $applied_date = date('M j, Y g:i A', $app['applied_at']);

      $rows[] = [
        $candidate_name,
        $candidate_email,
        $post['post_title'],
        $batch_label,
        $dept_name,
        $faculty_name,
        $applied_date,
        $app['submission_id'],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped', 'table-sm']],
    ];

    // Add export functionality
    $build['export'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['mt-3']],
    ];

    $build['export']['csv'] = [
      '#type' => 'link',
      '#title' => $this->t('Export to CSV'),
      '#url' => Url::fromRoute('avt_opportunity.applications_export', ['post_id' => $post_id]),
      '#attributes' => ['class' => ['btn', 'btn-success', 'btn-sm']],
    ];

    return $build;
  }

  /**
   * Delete post configuration confirmation.
   */
  public function deletePost($post_id) {
    $post_config = $this->postConfigService->getPostConfig($post_id);
    
    if (!$post_config) {
      $this->messenger()->addError($this->t('Post configuration not found.'));
      return $this->redirect('avt_opportunity.post_config_list');
    }

    return $this->formBuilder()->getForm('Drupal\avt_opportunity\Form\PostApplyingDeleteForm', $post_id);
  }

  /**
   * Export applications to CSV.
   */
  public function exportApplications($post_id = NULL) {
    if ($post_id) {
      $applications = $this->postConfigService->getApplicationsForPost($post_id);
      $post_config = $this->postConfigService->getPostConfig($post_id);
      $filename = 'applications_' . $post_config['post_code'] . '_' . date('Y-m-d') . '.csv';
    }
    else {
      // Export all applications
      $applications = []; // Implement getAllApplications() method
      $filename = 'all_applications_' . date('Y-m-d') . '.csv';
    }

    // Create CSV
    $csv_data = [];
    $csv_data[] = [
      'Candidate Name',
      'Email',
      'Post Title',
      'Post Code',
      'Batch Name',
      'Department',
      'Faculty Mentor',
      'Applied Date',
      'Submission ID',
    ];

    foreach ($applications as $app) {
      $user = \Drupal\user\Entity\User::load($app['candidate_uid']);
      $faculty = \Drupal\user\Entity\User::load($app['faculty_uid']);
      $post = $this->postConfigService->getPostConfig($app['post_id']);
      
      $dept_name = '';
      if ($app['department_tid']) {
        $dept_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($app['department_tid']);
        if ($dept_term) {
          $dept_name = $dept_term->getName();
        }
      }

      $csv_data[] = [
        $user ? $user->getDisplayName() : '',
        $user ? $user->getEmail() : '',
        $post['post_title'],
        $post['post_code'],
        $post['batch_name'],
        $dept_name,
        $faculty ? $faculty->getDisplayName() : '',
        date('Y-m-d H:i:s', $app['applied_date']),
        $app['webform_submission_id'],
      ];
    }

    // Generate CSV file
    $output = fopen('php://memory', 'w');
    foreach ($csv_data as $row) {
      fputcsv($output, $row);
    }
    fseek($output, 0);
    $csv_content = stream_get_contents($output);
    fclose($output);

    // Send response
    $response = new \Symfony\Component\HttpFoundation\Response($csv_content);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

}
