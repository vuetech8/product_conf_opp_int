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
      '#attributes' => ['class' => ['mb-3']],
    ];

    $build['actions']['add'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Post Configuration'),
      '#url' => Url::fromRoute('avt_opportunity.post_config_add'),
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-sm']],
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
      $this->t('Batch'),
      $this->t('Start Date'),
      $this->t('End Date'),
      $this->t('Status'),
      $this->t('Applications'),
      $this->t('Operations'),
    ];

    $rows = [];
    foreach ($all_posts as $post) {
      // Get application count
      $app_count = $this->postConfigService->getApplicationCount($post['id']);
      
      // Format dates
      $start_date = date('M j, Y', $post['start_date']);
      $end_date = date('M j, Y', $post['end_date']);
      
      // Check if active
      $now = time();
      $is_active = ($post['status'] === 'active' && $now >= $post['start_date'] && $now <= $post['end_date']);
      
      $status_class = $is_active ? 'badge-success' : 'badge-secondary';
      $status_label = $is_active ? $this->t('Active') : $this->t('Inactive');

      // Operations
      $operations = [
        Link::fromTextAndUrl($this->t('Edit'), Url::fromRoute('avt_opportunity.post_config_edit', ['post_id' => $post['id']]))->toString(),
        Link::fromTextAndUrl($this->t('View Applications'), Url::fromRoute('avt_opportunity.applications_report', ['post_id' => $post['id']]))->toString(),
        Link::fromTextAndUrl($this->t('Delete'), Url::fromRoute('avt_opportunity.post_config_delete', ['post_id' => $post['id']]))->toString(),
      ];

      $rows[] = [
        ['data' => ['#markup' => '<strong>' . $post['post_code'] . '</strong>']],
        $post['post_title'],
        $post['batch_name'],
        $start_date,
        $end_date,
        ['data' => ['#markup' => '<span class="badge ' . $status_class . '">' . $status_label . '</span>']],
        ['data' => ['#markup' => '<a href="' . Url::fromRoute('avt_opportunity.applications_report', ['post_id' => $post['id']])->toString() . '">' . $app_count . '</a>']],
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
      $this->t('Batch'),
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
      $post = $this->postConfigService->getPostConfig($app['post_id']);
      
      $applied_date = date('M j, Y g:i A', $app['applied_date']);

      $rows[] = [
        $candidate_name,
        $candidate_email,
        $post['post_title'],
        $post['batch_name'],
        $dept_name,
        $faculty_name,
        $applied_date,
        $app['webform_submission_id'],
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
