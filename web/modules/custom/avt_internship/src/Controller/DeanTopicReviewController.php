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

    // Submission Period Status with accordion view
    $build['periods'] = [
      '#type' => 'markup',
      '#markup' => new FormattableMarkup($this->renderSubmissionPeriodStatus(), []),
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
   * Render submission period status with accordion view for multiple periods.
   */
  protected function renderSubmissionPeriodStatus() {
    // Get all unique periods (grouped by academic_year and internship_title)
    $all_periods = $this->getAllSubmissionPeriods();
    
    if (empty($all_periods)) {
      return '<div style="background: #f8f9fa; padding: 40px; text-align: center; border-radius: 8px; margin-bottom: 30px;">
        <p style="color: #6c757d; margin: 0;">No submission periods configured yet.</p>
        <a href="/dean/submission-period" class="btn btn-primary" style="margin-top: 15px;">⚙️ Configure First Period</a>
      </div>';
    }
    
    $html = '<div id="submission-periods" style="margin-bottom: 30px;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h2 style="font-size: 20px; margin: 0; display: flex; align-items: center;">⏰ Submission Periods</h2>
        <a href="/dean/submission-period" class="btn btn-primary" style="padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 500;">⚙️ Configure Period</a>
      </div>';
    
    // Render each period
    foreach ($all_periods as $index => $period) {
      $is_first = ($index === 0);
      $is_open = ($period['status'] === 'open');
      $period_id = 'period-' . $index;
      
      $status_color = $is_open ? '#d4edda' : '#e9ecef';
      $status_border = $is_open ? '#c3e6cb' : '#dee2e6';
      $status_text = $is_open ? '#155724' : '#495057';
      $status_icon = $is_open ? '🟢' : '🔴';
      $status_label = $is_open ? 'Open' : 'Closed';
      
      $days_remaining = '';
      if ($is_open && $period['period_end']) {
        $end_timestamp = strtotime($period['period_end']);
        $current_timestamp = time();
        $diff = $end_timestamp - $current_timestamp;
        $days = floor($diff / (60 * 60 * 24));
        if ($days > 0) {
          $days_remaining = '<span style="color: #28a745; font-weight: 600;">⏱ ' . $days . ' day' . ($days != 1 ? 's' : '') . ' remaining</span>';
        } else {
          $days_remaining = '<span style="color: #dc3545; font-weight: 600;">⚠️ Ends today!</span>';
        }
      }
      
      // Header - collapsible
      $html .= '<div style="border: 2px solid ' . $status_border . '; border-radius: 8px; margin-bottom: 12px; overflow: hidden; ' . ($is_open ? 'box-shadow: 0 4px 8px rgba(40, 167, 69, 0.15);' : '') . '">
        <div onclick="togglePeriod(\'' . $period_id . '\')" style="background: linear-gradient(135deg, ' . $status_color . ' 0%, ' . $status_color . ' 100%); padding: 16px 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid ' . $status_border . ';">
          <div style="flex: 1;">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
              <span style="font-size: 20px;">' . $status_icon . '</span>
              <h3 style="margin: 0; color: ' . $status_text . '; font-size: 17px; font-weight: 600;">' . htmlspecialchars($period['internship_title']) . ' - ' . htmlspecialchars($period['academic_year']) . '</h3>
              <span style="background: ' . ($is_open ? '#28a745' : '#6c757d') . '; color: white; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 600;">' . strtoupper($status_label) . '</span>
            </div>
            <div style="display: flex; gap: 20px; font-size: 13px; color: ' . $status_text . ';">
              <span>📅 ' . date('M j, Y', strtotime($period['period_start'])) . ' → ' . date('M j, Y', strtotime($period['period_end'])) . '</span>
              ' . ($days_remaining ? '<span>|</span><span>' . $days_remaining . '</span>' : '') . '
            </div>
          </div>
          <span id="' . $period_id . '-icon" style="font-size: 20px; transition: transform 0.3s; ' . ($is_first ? '' : 'transform: rotate(-90deg);') . '">▼</span>
        </div>
        
        <div id="' . $period_id . '" style="display: ' . ($is_first ? 'block' : 'none') . '; background: white; padding: 20px;">
          ' . $this->renderPeriodStatistics($period) . '
        </div>
      </div>';
    }
    
    $html .= '</div>
    <script>
    function togglePeriod(periodId) {
      const content = document.getElementById(periodId);
      const icon = document.getElementById(periodId + "-icon");
      if (content.style.display === "none") {
        content.style.display = "block";
        icon.style.transform = "rotate(0deg)";
      } else {
        content.style.display = "none";
        icon.style.transform = "rotate(-90deg)";
      }
    }
    </script>';
    
    return $html;
  }
  
  /**
   * Get all submission periods from database, ordered by most recent first.
   */
  protected function getAllSubmissionPeriods() {
    // Query periods from database table
    $query = $this->database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->orderBy('submission_start', 'DESC');
    
    $periods = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    // Map database fields to expected format
    $formatted_periods = [];
    foreach ($periods as $period) {
      $formatted_periods[] = [
        'period_id' => $period['period_id'],
        'status' => $period['status'],
        'academic_year' => $period['academic_year'],
        'internship_title' => $period['internship_title'],
        'period_start' => $period['submission_start'],
        'period_end' => $period['submission_end'],
        'description' => $period['description'] ?? '',
      ];
    }
    
    return $formatted_periods;
  }
  
  /**
   * Render statistics for a specific period.
   */
  protected function renderPeriodStatistics($period) {
    // Get statistics for this specific period using period_id
    $query = $this->database->select('avt_internship_topic_submissions', 't');
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression('SUM(CASE WHEN status = :pending THEN 1 ELSE 0 END)', 'pending', [':pending' => 'pending']);
    $query->addExpression('SUM(CASE WHEN status = :approved THEN 1 ELSE 0 END)', 'approved', [':approved' => 'approved']);
    $query->addExpression('SUM(CASE WHEN status = :rejected THEN 1 ELSE 0 END)', 'rejected', [':rejected' => 'rejected']);
    
    // Filter by period_id if available
    if (!empty($period['period_id'])) {
      $query->condition('period_id', $period['period_id']);
    } else {
      // Fallback to academic_year for legacy data
      $query->condition('academic_year', $period['academic_year']);
    }
    
    $stats = $query->execute()->fetchAssoc();
    
    // Count published topics for this period
    $node_query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('status', 1)
      ->condition('field_academic_year', $period['academic_year'])
      ->accessCheck(FALSE);
    $published_count = count($node_query->execute());
    
    return '<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
      <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 8px; text-align: center; color: white;">
        <div style="font-size: 16px; margin-bottom: 6px;">📚</div>
        <div style="font-size: 32px; font-weight: 700; margin-bottom: 6px;">' . $published_count . '</div>
        <div style="font-size: 13px; opacity: 0.9;">Published Topics</div>
      </div>
      <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 20px; border-radius: 8px; text-align: center; color: white;">
        <div style="font-size: 16px; margin-bottom: 6px;">⏳</div>
        <div style="font-size: 32px; font-weight: 700; margin-bottom: 6px;">' . ($stats['pending'] ?? 0) . '</div>
        <div style="font-size: 13px; opacity: 0.9;">Pending Review</div>
      </div>
      <div style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); padding: 20px; border-radius: 8px; text-align: center; color: white;">
        <div style="font-size: 16px; margin-bottom: 6px;">✅</div>
        <div style="font-size: 32px; font-weight: 700; margin-bottom: 6px;">' . ($stats['approved'] ?? 0) . '</div>
        <div style="font-size: 13px; opacity: 0.9;">Approved</div>
      </div>
      <div style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); padding: 20px; border-radius: 8px; text-align: center; color: white;">
        <div style="font-size: 16px; margin-bottom: 6px;">❌</div>
        <div style="font-size: 32px; font-weight: 700; margin-bottom: 6px;">' . ($stats['rejected'] ?? 0) . '</div>
        <div style="font-size: 13px; opacity: 0.9;">Rejected</div>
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
