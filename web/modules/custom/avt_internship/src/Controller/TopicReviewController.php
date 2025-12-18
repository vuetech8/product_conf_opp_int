<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\webform\WebformSubmissionStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Database\Connection;

/**
 * Controller for Dean SA topic review dashboard.
 */
class TopicReviewController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a TopicReviewController object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, Connection $database) {
    $this->entityTypeManager = $entity_type_manager;
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('database')
    );
  }

  /**
   * Displays the topic review dashboard.
   */
  public function dashboard() {
    $build = [];
    
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';

    // Enhanced page header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>📋 Review Faculty Topic Submissions</h1>
          <p>Review and approve/reject faculty-submitted internship topics</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    // Action buttons
    $build['action_buttons'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/topic-management" class="btn-back">← Topic Management</a>
        <a href="/dean/topic-settings" class="btn btn-primary">⚙️ Configure Period</a>
      </div>',
    ];

    // Get submissions
    $webform_storage = $this->entityTypeManager->getStorage('webform_submission');
    
    // Load faculty_topic_submission webform submissions
    $query = $webform_storage->getQuery()
      ->condition('webform_id', 'faculty_topic_submission')
      ->accessCheck(FALSE)
      ->sort('created', 'DESC');
    
    $submission_ids = $query->execute();
    
    // Statistics first
    $stats = $this->getSubmissionStatistics();
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'topic-statistics']],
      'title' => ['#markup' => '<h2>📊 Submission Statistics</h2>'],
      'content' => [
        '#markup' => '
        <div class="dean-stats-grid">
          <div class="stat-card total">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['total'] . '</div>
              <div class="stat-label">Total Submissions</div>
            </div>
          </div>
          <div class="stat-card pending">
            <div class="stat-icon">⏳</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['pending'] . '</div>
              <div class="stat-label">Pending Review</div>
            </div>
          </div>
          <div class="stat-card approved">
            <div class="stat-icon">✅</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['approved'] . '</div>
              <div class="stat-label">Approved</div>
            </div>
          </div>
          <div class="stat-card rejected">
            <div class="stat-icon">❌</div>
            <div class="stat-content">
              <div class="stat-number">' . $stats['rejected'] . '</div>
              <div class="stat-label">Rejected</div>
            </div>
          </div>
        </div>',
      ],
    ];
    
    if (empty($submission_ids)) {
      $build['no_submissions'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section']],
        'content' => [
          '#markup' => '<div class="no-submissions">
            <p>📝 No topic submissions found.</p>
            <p>Faculty submissions will appear here when they submit topics during an open period.</p>
          </div>',
        ],
      ];
      return $build;
    }

    $submissions = $webform_storage->loadMultiple($submission_ids);

    // Build submissions table with enhanced styling
    $header = [
      $this->t('ID'),
      $this->t('Topic Code'),
      $this->t('Topic Title'),
      $this->t('Faculty'),
      $this->t('Department'),
      $this->t('Internship Year'),
      $this->t('Submitted'),
      $this->t('Status'),
      $this->t('Actions'),
    ];

    $rows = [];
    foreach ($submissions as $submission) {
      $data = $submission->getData();
      $status = $data['approval_status'] ?? 'pending_review';
      
      $actions = [];
      
      if ($status === 'pending_review') {
        $actions[] = '<a href="/dean/topic-approve/' . $submission->id() . '" class="btn btn-sm btn-success">✓ Approve</a>';
        $actions[] = '<a href="/dean/topic-reject/' . $submission->id() . '" class="btn btn-sm btn-danger">✗ Reject</a>';
      } else {
        $actions[] = '<a href="/webform/faculty_topic_submission/submissions/' . $submission->id() . '" class="btn btn-sm btn-info">👁️ View</a>';
      }

      // Get faculty name
      $faculty_uid = $data['faculty_supervisor'] ?? NULL;
      $faculty_name = 'Unknown';
      if ($faculty_uid) {
        $faculty = $this->entityTypeManager->getStorage('user')->load($faculty_uid);
        if ($faculty) {
          $faculty_name = $faculty->getDisplayName();
        }
      }

      // Get department name
      $department_tid = $data['department'] ?? NULL;
      $department_name = 'Unknown';
      if ($department_tid) {
        $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($department_tid);
        if ($term) {
          $department_name = $term->getName();
        }
      }

      $status_badges = [
        'pending_review' => '<span class="status-badge pending">⏳ Pending</span>',
        'approved' => '<span class="status-badge approved">✅ Approved</span>',
        'rejected' => '<span class="status-badge rejected">❌ Rejected</span>',
      ];

      $row_class = 'status-' . $status;

      $rows[] = [
        'data' => [
          '#' . $submission->id(),
          $data['topic_code'] ?? 'N/A',
          '<strong>' . htmlspecialchars($data['title'] ?? 'Untitled') . '</strong>',
          htmlspecialchars($faculty_name),
          htmlspecialchars($department_name),
          str_replace('_', '-', $data['academic_year'] ?? 'N/A'),
          date('M j, Y', $submission->getCreatedTime()),
          [
            'data' => [
              '#markup' => $status_badges[$status] ?? $status,
            ],
          ],
          [
            'data' => [
              '#markup' => implode(' ', $actions),
            ],
          ],
        ],
        'class' => [$row_class],
      ];
    }

    $build['submissions_table'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'submissions-table-section']],
      'title' => ['#markup' => '<h2>📝 All Submissions</h2>'],
      'table' => [
        '#theme' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No submissions available.'),
        '#attributes' => ['class' => ['table', 'table-striped', 'submissions-table']],
      ],
    ];

    return $build;
  }

  /**
   * Get submission statistics.
   */
  protected function getSubmissionStatistics() {
    $webform_storage = $this->entityTypeManager->getStorage('webform_submission');
    
    $query = $webform_storage->getQuery()
      ->condition('webform_id', 'faculty_topic_submission')
      ->accessCheck(FALSE);
    $total = $query->count()->execute();

    // Count by status
    $pending = $this->countByStatus('pending_review');
    $approved = $this->countByStatus('approved');
    $rejected = $this->countByStatus('rejected');

    return [
      'total' => $total,
      'pending' => $pending,
      'approved' => $approved,
      'rejected' => $rejected,
    ];
  }

  /**
   * Count submissions by status.
   */
  protected function countByStatus($status) {
    // Query webform_submission_data table
    $query = $this->database->select('webform_submission_data', 'wsd')
      ->condition('wsd.webform_id', 'faculty_topic_submission')
      ->condition('wsd.name', 'approval_status')
      ->condition('wsd.value', $status);
    
    return $query->countQuery()->execute()->fetchField();
  }

}
