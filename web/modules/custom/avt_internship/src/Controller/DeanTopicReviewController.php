<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Url;
use Drupal\Component\Render\FormattableMarkup;

/**
 * Dean Topic Review Controller - manage faculty topic submissions.
 */
class DeanTopicReviewController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a DeanTopicReviewController object.
   */
  public function __construct(
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    ConfigFactoryInterface $config_factory
  ) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager'),
      $container->get('config.factory')
    );
  }

  /**
   * Display topic review dashboard.
   */
  public function reviewPage(Request $request) {
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';

    // Get filter from URL parameter (default: pending)
    $filter = $request->query->get('status', 'pending');
    $allowed_filters = ['pending', 'approved', 'rejected'];
    if (!in_array($filter, $allowed_filters)) {
      $filter = 'pending';
    }

    // Page Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>📋 Review Faculty Topic Submissions</h1>
          <p>Review and approve or reject faculty topic submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    // Get statistics
    $stats = $this->getStatistics();
    $build['statistics'] = [
      '#type' => 'markup',
      '#markup' => new FormattableMarkup($this->renderStatistics($stats, $filter), []),
    ];

    // Get filtered submissions
    $submissions = $this->getFilteredSubmissions($filter);
    $build['submissions'] = [
      '#type' => 'markup',
      '#markup' => new FormattableMarkup($this->renderSubmissions($submissions, $filter), []),
    ];

    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $build;
  }

  /**
   * Get submission statistics.
   */
  protected function getStatistics() {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $current_year = $config->get('current_academic_year');

    $query = $this->database->select('avt_internship_topic_submissions', 't');
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression('SUM(CASE WHEN status = :pending THEN 1 ELSE 0 END)', 'pending', [':pending' => 'pending']);
    $query->addExpression('SUM(CASE WHEN status = :approved THEN 1 ELSE 0 END)', 'approved', [':approved' => 'approved']);
    $query->addExpression('SUM(CASE WHEN status = :rejected THEN 1 ELSE 0 END)', 'rejected', [':rejected' => 'rejected']);
    
    if ($current_year) {
      $query->condition('academic_year', $current_year);
    }

    return $query->execute()->fetchAssoc();
  }

  /**
   * Render statistics cards.
   */
  protected function renderStatistics($stats, $active_filter = 'pending') {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $current_year = $config->get('current_academic_year');
    
    // Count published topics (approved and created as nodes)
    $node_query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('status', 1)
      ->accessCheck(FALSE);
    
    if ($current_year) {
      $node_query->condition('field_academic_year', $current_year);
    }
    
    $published_count = count($node_query->execute());
    
    $pending_active = $active_filter === 'pending' ? 'active-filter' : '';
    $approved_active = $active_filter === 'approved' ? 'active-filter' : '';
    $rejected_active = $active_filter === 'rejected' ? 'active-filter' : '';
    
    return '<style>
      .stat-card {
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        text-decoration: none;
        display: block;
      }
      .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.2) !important;
      }
      .stat-card.active-filter::after {
        content: "✓ Active";
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(255,255,255,0.3);
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
      }
    </style>
    <div style="margin-bottom: 30px;">
      <h2 style="font-size: 20px; margin-bottom: 15px; display: flex; align-items: center;">📊 Topic Statistics <span style="font-size: 14px; font-weight: normal; color: #6c757d; margin-left: 10px;">(Click to filter)</span></h2>
      <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;">
        <a href="/dean/topic-review?status=approved" class="stat-card ' . $approved_active . '" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 24px; border-radius: 10px; color: white; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <div style="font-size: 18px; margin-bottom: 8px;">📚</div>
          <div style="font-size: 36px; font-weight: 700; margin-bottom: 8px;">' . $published_count . '</div>
          <div style="font-size: 14px; opacity: 0.9;">Published Topics</div>
        </a>
        <a href="/dean/topic-review?status=pending" class="stat-card ' . $pending_active . '" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 24px; border-radius: 10px; color: white; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <div style="font-size: 18px; margin-bottom: 8px;">⏳</div>
          <div style="font-size: 36px; font-weight: 700; margin-bottom: 8px;">' . ($stats['pending'] ?? 0) . '</div>
          <div style="font-size: 14px; opacity: 0.9;">Pending Review</div>
        </a>
        <a href="/dean/topic-review?status=approved" class="stat-card ' . $approved_active . '" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); padding: 24px; border-radius: 10px; color: white; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <div style="font-size: 18px; margin-bottom: 8px;">✅</div>
          <div style="font-size: 36px; font-weight: 700; margin-bottom: 8px;">' . ($stats['approved'] ?? 0) . '</div>
          <div style="font-size: 14px; opacity: 0.9;">Approved Submissions</div>
        </a>
        <a href="/dean/topic-review?status=rejected" class="stat-card ' . $rejected_active . '" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); padding: 24px; border-radius: 10px; color: white; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <div style="font-size: 18px; margin-bottom: 8px;">❌</div>
          <div style="font-size: 36px; font-weight: 700; margin-bottom: 8px;">' . ($stats['rejected'] ?? 0) . '</div>
          <div style="font-size: 14px; opacity: 0.9;">Rejected Submissions</div>
        </a>
      </div>
    </div>';
  }

  /**
   * Render submission period status.
   */
  protected function renderSubmissionPeriodStatus() {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $submission_status = $config->get('submission_status') ?? 'closed';
    $is_open = ($submission_status === 'open');
    $start_date = $config->get('period_start');
    $end_date = $config->get('period_end');
    $current_year = $config->get('current_academic_year') ?? 'N/A';
    $internship_title = $config->get('internship_title') ?? 'N/A';

    $status_color = $is_open ? '#d4edda' : '#f8d7da';
    $status_border = $is_open ? '#c3e6cb' : '#f5c6cb';
    $status_text = $is_open ? '#155724' : '#721c24';
    $status_icon = $is_open ? '🟢' : '🔴';
    $status_label = $is_open ? 'Open' : 'Closed';
    
    $days_remaining = '';
    if ($is_open && $end_date) {
      $end_timestamp = strtotime($end_date);
      $current_timestamp = time();
      $diff = $end_timestamp - $current_timestamp;
      $days = floor($diff / (60 * 60 * 24));
      if ($days > 0) {
        $days_remaining = 'Faculty can submit topics. Period ends in ' . $days . ' day' . ($days != 1 ? 's' : '') . '.';
      } else {
        $days_remaining = 'Period ends today!';
      }
    } else if (!$is_open) {
      $days_remaining = 'Faculty cannot submit topics. Configure period to accept submissions.';
    }

    return '<div id="submission-period" style="margin-bottom: 30px;">
      <h2 style="font-size: 20px; margin-bottom: 15px; display: flex; align-items: center;">⏰ Submission Period Status</h2>
      <div style="background-color: ' . $status_color . '; border: 1px solid ' . $status_border . '; border-left: 4px solid ' . $status_border . '; padding: 20px; border-radius: 8px;">
        <div style="display: flex; justify-content: space-between; align-items: start;">
          <div style="flex: 1;">
            <h3 style="margin: 0 0 10px 0; color: ' . $status_text . '; font-size: 18px; font-weight: 600;">' . $status_icon . ' Status: ' . $status_label . '</h3>
            <p style="margin: 0 0 8px 0; color: ' . $status_text . '; font-size: 14px;">' . $days_remaining . '</p>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
              <div>
                <strong style="color: ' . $status_text . ';">Internship Title:</strong><br>
                <span style="color: ' . $status_text . ';">' . htmlspecialchars($internship_title) . '</span>
              </div>
              <div>
                <strong style="color: ' . $status_text . ';">Academic Year:</strong><br>
                <span style="color: ' . $status_text . ';">' . htmlspecialchars($current_year) . '</span>
              </div>
              ' . ($start_date ? '<div>
                <strong style="color: ' . $status_text . ';">Period Start:</strong><br>
                <span style="color: ' . $status_text . ';">' . date('M j, Y g:i A', strtotime($start_date)) . '</span>
              </div>' : '') . '
              ' . ($end_date ? '<div>
                <strong style="color: ' . $status_text . ';">Period End:</strong><br>
                <span style="color: ' . $status_text . ';">' . date('M j, Y g:i A', strtotime($end_date)) . '</span>
              </div>' : '') . '
            </div>
          </div>
          <div>
            <a href="/dean/submission-period" class="btn btn-primary" style="padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 500; white-space: nowrap;">⚙️ Configure Period</a>
          </div>
        </div>
      </div>
    </div>';
  }

  /**
   * Get all submissions.
   */
  protected function getAllSubmissions() {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $current_year = $config->get('current_academic_year');

    $query = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->orderBy('created_at', 'DESC');
    
    if ($current_year) {
      $query->condition('academic_year', $current_year);
    }

    return $query->execute()->fetchAll();
  }

  /**
   * Get filtered submissions by status.
   */
  protected function getFilteredSubmissions($status) {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $current_year = $config->get('current_academic_year');

    $query = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('status', $status)
      ->orderBy('created_at', 'DESC');
    
    if ($current_year) {
      $query->condition('academic_year', $current_year);
    }

    return $query->execute()->fetchAll();
  }

  /**
   * Render submissions table.
   */
  protected function renderSubmissions($submissions, $filter = 'pending') {
    $filter_labels = [
      'pending' => 'Pending Review',
      'approved' => 'Approved',
      'rejected' => 'Rejected',
    ];
    $filter_label = $filter_labels[$filter] ?? ucfirst($filter);

    if (empty($submissions)) {
      return '<div style="margin-bottom: 30px;">
        <h2 style="font-size: 20px; margin-bottom: 15px; display: flex; align-items: center;">📝 Faculty Topic Submissions <span style="background: #6c757d; color: white; padding: 4px 12px; border-radius: 12px; font-size: 14px; margin-left: 10px;">Filtered: ' . $filter_label . '</span></h2>
        <div style="background-color: #d1ecf1; border: 1px solid #bee5eb; border-left: 4px solid #17a2b8; padding: 20px; border-radius: 8px; text-align: center;">
          <div style="font-size: 48px; margin-bottom: 10px;">📋</div>
          <h3 style="color: #0c5460; margin: 0 0 8px 0;">No ' . $filter_label . ' submissions</h3>
          <p style="color: #0c5460; margin: 0;">There are no submissions with ' . $filter_label . ' status.</p>
        </div>
      </div>';
    }

    $output = '<div style="margin-bottom: 30px;">
      <h2 style="font-size: 20px; margin-bottom: 15px; display: flex; align-items: center;">📝 Faculty Topic Submissions <span style="background: #667eea; color: white; padding: 4px 12px; border-radius: 12px; font-size: 14px; margin-left: 10px;">Showing: ' . $filter_label . ' (' . count($submissions) . ')</span></h2>
      <div style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <div style="overflow-x: auto;">
          <table id="submissions-table" style="width: 100%; border-collapse: collapse;">
            <thead>
              <tr style="background-color: #4ba3a9; color: white;">
                <th style="padding: 12px; text-align: left; font-weight: 600; font-size: 14px;">Topic Code</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; font-size: 14px;">Title</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; font-size: 14px;">Faculty</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; font-size: 14px;">Department</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; font-size: 14px;">Submitted</th>
                <th style="padding: 12px; text-align: center; font-weight: 600; font-size: 14px;">Status</th>
                <th style="padding: 12px; text-align: center; font-weight: 600; font-size: 14px;">Actions</th>
              </tr>
            </thead>
            <tbody>';
    
    foreach ($submissions as $submission) {
    //echo '<pre>';print_r($submission);echo '</pre>'; // Debug line to inspect $submission object
      $faculty = $this->entityTypeManager->getStorage('user')->load($submission->faculty_uid);
      $faculty_name = $faculty ? $faculty->getDisplayName() : 'Unknown';
      
      $department_name = '-';
      if ($submission->department_tid) {
        $department = $this->entityTypeManager->getStorage('taxonomy_term')->load($submission->department_tid);
        $department_name = $department ? $department->label() : '-';
      }
      
      $submitted = date('M j, Y', $submission->created_at);
      
      // Status badge
      $status_badges = [
        'pending' => '<span style="background-color: #ffc107; color: #000; padding: 5px 12px; border-radius: 4px; font-size: 13px; font-weight: 500;">⏳ Pending</span>',
        'approved' => '<span style="background-color: #28a745; color: #fff; padding: 5px 12px; border-radius: 4px; font-size: 13px; font-weight: 500;">✅ Approved</span>',
        'rejected' => '<span style="background-color: #dc3545; color: #fff; padding: 5px 12px; border-radius: 4px; font-size: 13px; font-weight: 500;">❌ Rejected</span>',
      ];
      $status_badge = $status_badges[$submission->status] ?? '<span style="background-color: #6c757d; color: #fff; padding: 5px 12px; border-radius: 4px; font-size: 13px; font-weight: 500;">' . ucfirst($submission->status) . '</span>';
      
      // Action button based on status
      $action_button = '';
      if ($submission->status === 'pending') {
        $action_button = '<a href="/dean/topic-review/' . $submission->id . '" style="background: #667eea; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500; display: inline-block;">👁️ Review</a>';
      } else {
        $action_button = '<a href="/dean/topic-review/' . $submission->id . '" style="background: #6c757d; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500; display: inline-block;">👁️ View</a>';
      }
      
      $output .= '<tr class="submission-row" data-status="' . htmlspecialchars($submission->status) . '" style="border-bottom: 1px solid #e9ecef;">
        <td style="padding: 12px;"><strong style="color: #667eea;">' . htmlspecialchars($submission->topic_code) . '</strong></td>
        <td style="padding: 12px;">' . htmlspecialchars($submission->topic_title) . '</td>
        <td style="padding: 12px;">' . htmlspecialchars($faculty_name) . '</td>
        <td style="padding: 12px;">' . htmlspecialchars($department_name) . '</td>
        <td style="padding: 12px;">' . $submitted . '</td>
        <td style="padding: 12px; text-align: center;">' . $status_badge . '</td>
        <td style="padding: 12px; text-align: center;">' . $action_button . '</td>
      </tr>';
    }
    
    $output .= '</tbody>
          </table>
        </div>
      </div>
    </div>';

    return $output;
  }

  /**
   * Display single submission details for review.
   */
  public function reviewSubmission($submission_id) {
    $submission = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->execute()
      ->fetchObject();

    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.dean_topic_review')->toString());
    }

    $faculty = $this->entityTypeManager->getStorage('user')->load($submission->faculty_uid);
    $department = $this->entityTypeManager->getStorage('taxonomy_term')->load($submission->department_tid);

    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';

    // Page Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>📄 Review Topic Submission</h1>
          <p>Review submission details and approve or reject</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    $build['back'] = [
      '#markup' => '<div class="mb-3">
        <a href="/dean/topic-review" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back to List
        </a>
      </div>',
    ];

    $build['details'] = [
      '#markup' => '<div class="card mb-4">
        <div class="card-header bg-primary text-white">
          <h3 class="mb-0"><i class="fas fa-file-alt"></i> Topic Submission Details</h3>
        </div>
        <div class="card-body">
          <div class="row mb-3">
            <div class="col-md-6">
              <strong>Topic Code:</strong> ' . htmlspecialchars($submission->topic_code) . '
            </div>
            <div class="col-md-6">
              <strong>Status:</strong> <span class="badge bg-warning">' . ucfirst($submission->status) . '</span>
            </div>
          </div>
          <div class="row mb-3">
            <div class="col-md-6">
              <strong>Faculty:</strong> ' . ($faculty ? htmlspecialchars($faculty->getDisplayName()) : 'N/A') . '
            </div>
            <div class="col-md-6">
              <strong>Department:</strong> ' . ($department ? htmlspecialchars($department->label()) : 'N/A') . '
            </div>
          </div>
          <div class="row mb-3">
            <div class="col-md-6">
              <strong>Academic Year:</strong> ' . htmlspecialchars($submission->academic_year) . '
            </div>
            <div class="col-md-6">
              <strong>Submitted:</strong> ' . date('F j, Y g:i A', $submission->created_at) . '
            </div>
          </div>
          <hr>
          <h4>Topic Title</h4>
          <p class="lead">' . htmlspecialchars($submission->topic_title) . '</p>
          
          <h4 class="mt-4">Project Description</h4>
          <p>' . nl2br(htmlspecialchars($submission->project_description)) . '</p>
          
          ' . ($submission->eligibility_criteria ? '
          <h4 class="mt-4">Eligibility Criteria</h4>
          <p>' . nl2br(htmlspecialchars($submission->eligibility_criteria)) . '</p>' : '') . '
          
          ' . ($submission->prerequisites ? '
          <h4 class="mt-4">Prerequisites</h4>
          <p>' . nl2br(htmlspecialchars($submission->prerequisites)) . '</p>' : '') . '
        </div>
      </div>',
    ];

    if ($submission->status === 'pending') {
      // Show approval form
      $build['approval_form'] = \Drupal::formBuilder()->getForm(
        'Drupal\avt_internship\Form\DeanTopicApprovalForm',
        $submission
      );
    }

    return $build;
  }

  /**
   * Approve submission and create node.
   */
  public function approveSubmission($submission_id) {
    $submission = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->execute()
      ->fetchObject();

    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.dean_topic_review')->toString());
    }

    try {
      // Create internship_topic node
      $node_storage = $this->entityTypeManager->getStorage('node');
      $node = $node_storage->create([
        'type' => 'internship_topic',
        'title' => $submission->topic_title,
        'uid' => $submission->faculty_uid,
        'status' => 1, // Published
        'field_topic_code' => $submission->topic_code,
        'field_academic_year' => $submission->academic_year,
        'field_department' => $submission->department_tid,
        'field_project_description' => [
          'value' => $submission->project_description,
          'format' => 'full_html',
        ],
        'field_eligibility_criteria' => [
          'value' => $submission->eligibility_criteria,
          'format' => 'full_html',
        ],
        'field_prerequisites' => [
          'value' => $submission->prerequisites,
          'format' => 'full_html',
        ],
      ]);
      $node->save();

      // Update submission record
      $this->database->update('avt_internship_topic_submissions')
        ->fields([
          'status' => 'approved',
          'node_id' => $node->id(),
          'reviewed_by_uid' => $this->currentUser()->id(),
          'reviewed_at' => time(),
          'updated_at' => time(),
        ])
        ->condition('id', $submission_id)
        ->execute();

      // Send approval email to faculty
      $this->sendApprovalEmail($submission, $node);

      $this->messenger()->addStatus($this->t('Topic approved and published successfully! Topic Code: @code', [
        '@code' => $submission->topic_code,
      ]));
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Topic approval error: @error', ['@error' => $e->getMessage()]);
      $this->messenger()->addError($this->t('Error approving topic. Please try again.'));
    }

    return new RedirectResponse(Url::fromRoute('avt_internship.dean_topic_review')->toString());
  }

  /**
   * Reject submission.
   */
  public function rejectSubmission($submission_id) {
    // This would show a form to collect rejection reason
    // For now, direct rejection
    try {
      $this->database->update('avt_internship_topic_submissions')
        ->fields([
          'status' => 'rejected',
          'reviewed_by_uid' => $this->currentUser()->id(),
          'reviewed_at' => time(),
          'review_comments' => 'Rejected by Dean', // Would come from form
          'updated_at' => time(),
        ])
        ->condition('id', $submission_id)
        ->execute();

      $this->messenger()->addWarning($this->t('Topic submission has been rejected.'));
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Topic rejection error: @error', ['@error' => $e->getMessage()]);
      $this->messenger()->addError($this->t('Error rejecting topic. Please try again.'));
    }

    return new RedirectResponse(Url::fromRoute('avt_internship.dean_topic_review')->toString());
  }

  /**
   * Send approval email to faculty.
   */
  protected function sendApprovalEmail($submission, $node) {
    // Check if we're in development mode - skip email sending
    if (avt_internship_is_development_mode()) {
      \Drupal::logger('avt_internship')->info('DEV MODE: Skipped sending topic approval email for topic @code', [
        '@code' => $submission->topic_code,
      ]);
      return;
    }
    
    $faculty = $this->entityTypeManager->getStorage('user')->load($submission->faculty_uid);
    
    if ($faculty) {
      $mailManager = \Drupal::service('plugin.manager.mail');
      $params = [
        'subject' => 'Topic Submission Approved - ' . $submission->topic_code,
        'topic_title' => $submission->topic_title,
        'topic_code' => $submission->topic_code,
        'node_url' => $node->toUrl('canonical', ['absolute' => TRUE])->toString(),
      ];

      $mailManager->mail(
        'avt_internship',
        'topic_approval_notification',
        $faculty->getEmail(),
        $faculty->getPreferredLangcode(),
        $params
      );
    }
  }

}
