<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for faculty topic submission.
 */
class FacultyTopicController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a FacultyTopicController.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    AccountProxyInterface $current_user,
    ConfigFactoryInterface $config_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('current_user'),
      $container->get('config.factory')
    );
  }

  /**
   * Displays the topic submission page with period check.
   */
  public function submitTopicPage() {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    
    // Check if submission period is active
    $is_active = $this->isSubmissionPeriodActive($config);
    $status_message = $this->getStatusMessage($config);

    $build = [];
    
    // Add page title
    $build['#title'] = $this->t('Submit Internship Topic');
    
    // Add dashboard styles library
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Add header matching faculty dashboard design
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>🎯 Submit Internship Topic</h1>
          <p>Submit a new research topic for student internships</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    // Add breadcrumb
    $build['breadcrumb'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/topics-management" class="btn btn-sm btn-secondary">← Back to Topics Management</a>
      </div>',
    ];

    if ($is_active) {
      // Display custom form instead of webform
      $build['form'] = \Drupal::formBuilder()->getForm('Drupal\avt_internship\Form\TopicSubmissionForm');
    }
    else {
      $build['status'] = [
        '#type' => 'markup',
        '#markup' => '<div class="container mt-4">
          <div class="alert alert-warning" role="alert">
            <h4 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> Topic Submission Not Available</h4>
            <hr>
            <p class="mb-0">' . $status_message . '</p>
          </div>
          <div class="mt-3">
            <a href="/faculty/topics-management" class="btn btn-primary">
              <i class="fas fa-arrow-left"></i> Back to Topics Management
            </a>
          </div>
        </div>',
      ];
    }

    return $build;
  }

  /**
   * Displays faculty's submitted topics.
   */
  public function mySubmittedTopics() {
    $build = [];
    
    // Add dashboard styles library
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Add header matching faculty dashboard design
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>📋 My Submitted Topics</h1>
          <p>View and track your topic submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    // Add breadcrumb
    $build['breadcrumb'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/topics-management" class="btn btn-sm btn-secondary">← Back to Topics Management</a>
      </div>',
    ];

    // Link to submit new topic
    $build['actions'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/submit-topic" class="btn btn-success">
          <i class="fas fa-plus-circle"></i> Submit New Topic
        </a>
      </div>',
    ];

    // Load submissions from custom table by current user
    $database = \Drupal::database();
    $query = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('faculty_uid', $this->currentUser->id())
      ->orderBy('created_at', 'DESC');
    
    $submissions = $query->execute()->fetchAll();

    if (empty($submissions)) {
      $build['no_submissions'] = [
        '#markup' => '<div class="alert alert-info">
          <i class="fas fa-info-circle"></i> ' . $this->t('You have not submitted any topics yet.') . '
        </div>',
      ];
      return $build;
    }

    // Build table
    $header = [
      $this->t('Topic Code'),
      $this->t('Title'),
      $this->t('Academic Year'),
      $this->t('Submitted'),
      $this->t('Status'),
      $this->t('Actions'),
    ];

    $rows = [];
    foreach ($submissions as $submission) {
      $status = $submission->status;
      
      $status_labels = [
        'pending' => $this->t('Pending Review'),
        'approved' => $this->t('Approved'),
        'rejected' => $this->t('Rejected'),
        'revision_requested' => $this->t('Revision Requested'),
      ];

      $status_classes = [
        'pending' => 'badge bg-warning',
        'approved' => 'badge bg-success',
        'rejected' => 'badge bg-danger',
        'revision_requested' => 'badge bg-info',
      ];

      $actions = [];
      
      // If approved and node created, link to the node
      if ($status === 'approved' && !empty($submission->node_id)) {
        $node_url = Url::fromRoute('entity.node.canonical', [
          'node' => $submission->node_id,
        ]);
        $actions[] = Link::fromTextAndUrl($this->t('View Topic'), $node_url)->toString();
      }

      // If rejected, show comments
      if ($status === 'rejected' && !empty($submission->review_comments)) {
        $actions[] = '<small class="text-danger">' . htmlspecialchars($submission->review_comments) . '</small>';
      }

      $rows[] = [
        $submission->topic_code,
        $submission->topic_title,
        $submission->academic_year,
        date('M j, Y', $submission->created_at),
        [
          'data' => [
            '#markup' => '<span class="' . $status_classes[$status] . '">' . $status_labels[$status] . '</span>',
          ],
        ],
        [
          'data' => [
            '#markup' => !empty($actions) ? implode('<br>', $actions) : '-',
          ],
        ],
      ];
    }

    $build['table'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['table-responsive']],
    ];
    
    $build['table']['content'] = [
      '#theme' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped', 'table-hover']],
      '#empty' => $this->t('No submissions found.'),
    ];

    return $build;
  }

  /**
   * Check if submission period is active.
   */
  protected function isSubmissionPeriodActive($config) {
    $status = $config->get('submission_status') ?? 'open';
    
    if ($status === 'closed') {
      return FALSE;
    }

    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');

    if (!$period_start || !$period_end) {
      return FALSE;
    }

    $current_time = new DrupalDateTime();
    $start_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_start);
    $end_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_end);

    return ($current_time >= $start_time && $current_time <= $end_time);
  }

  /**
   * Get status message for current period.
   */
  protected function getStatusMessage($config) {
    $status = $config->get('submission_status') ?? 'open';
    
    if ($status === 'closed') {
      return $this->t('Topic submission is currently closed by the administrator.');
    }

    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');

    if (!$period_start || !$period_end) {
      return $this->t('Submission period has not been configured yet.');
    }

    $current_time = new DrupalDateTime();
    $start_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_start);
    $end_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_end);

    if ($current_time < $start_time) {
      return $this->t('Submission period will open on @date', [
        '@date' => $start_time->format('F j, Y g:i A'),
      ]);
    }

    if ($current_time > $end_time) {
      return $this->t('Submission period ended on @date', [
        '@date' => $end_time->format('F j, Y g:i A'),
      ]);
    }

    return $this->t('Submission period is open until @date', [
      '@date' => $end_time->format('F j, Y g:i A'),
    ]);
  }

}
