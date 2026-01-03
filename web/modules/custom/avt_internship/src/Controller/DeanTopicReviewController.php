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
   * Manage topics for a specific period - Simple table view.
   */
  public function managePeriodTopics($period_id, Request $request) {
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $build['#attached']['library'][] = 'avt_internship/topic-view-modal';
    
    // Pass API endpoint to JavaScript
    $build['#attached']['drupalSettings']['avtInternship']['topicDetailsUrl'] = '/dean/topic-details/';

    // Get period details
    $period = $this->database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->condition('period_id', $period_id)
      ->execute()
      ->fetchAssoc();

    if (!$period) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Period not found');
    }

    // Get filters from URL
    $filter = $request->query->get('status', 'all');
    $department_filter = $request->query->get('department', 'all');

    // Determine if period is currently active based on dates
    $now = time();
    $start = strtotime($period['submission_start']);
    $end = strtotime($period['submission_end']);
    $is_active = ($now >= $start && $now <= $end);
    
    // Page Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>📋 Manage Topics: ' . htmlspecialchars($period['internship_title']) . ' - ' . htmlspecialchars($period['academic_year']) . '</h1>
          <p>Review and manage faculty topic submissions for this period</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="badge bg-' . ($is_active ? 'success' : 'danger') . '">' . ($is_active ? 'ACTIVE' : 'CLOSED') . '</span>
        </div>
      </div>',
    ];

    // Back button
    $build['back_button'] = [
      '#markup' => '<div class="mb-3">
        <a href="/dean/topic-management" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back to Period List
        </a>
      </div>',
    ];

    // Get topics for this period
    $query = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('period_id', $period_id);

    if ($filter !== 'all') {
      $query->condition('status', $filter);
    }
    
    if ($department_filter !== 'all') {
      $query->condition('department_tid', $department_filter);
    }

    $query->orderBy('created_at', 'DESC');
    $submissions = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);

    // Render topics table
    $build['topics'] = [
      '#markup' => \Drupal\Core\Render\Markup::create($this->renderTopicsTable($submissions, $period, $filter, $department_filter)),
    ];

    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $build['#attached']['library'][] = 'avt_internship/topic-view-modal';

    return $build;
  }



  /**
   * Display single submission details for review.
   */
  public function reviewSubmission($period_id, $submission_id) {
    $submission = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->execute()
      ->fetchObject();

    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.dean_periods_topics', ['period_id' => $period_id])->toString());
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
        <a href="/dean/periods/' . $period_id . '/topics" class="btn btn-secondary">
          <i class="fas fa-arrow-left"></i> Back to Topics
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
              <strong>Internship Year:</strong> ' . htmlspecialchars($submission->academic_year) . '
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
          
          ' . (isset($submission->prerequisites) && $submission->prerequisites ? '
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
      return new RedirectResponse(Url::fromRoute('avt_internship.topic_management_hub')->toString());
    }

    try {
      // Get or create taxonomy term for academic year
      $academic_year_value = preg_replace('/[^0-9]/', '', trim($submission->academic_year));
      $academic_year_tid = $this->ensureAcademicYearTerm($academic_year_value);
      // echo $academic_year_value;
      // echo '<br />';
      // echo $academic_year_tid;
      // die();
      // Create internship_topic node
      $node_storage = $this->entityTypeManager->getStorage('node');
      $node = $node_storage->create([
        'type' => 'internship_topic',
        'title' => $submission->topic_title,
        'uid' => $submission->faculty_uid,
        'status' => 1, // Published
        'field_topic_code' => $submission->topic_code,
        'field_academic_year' => $academic_year_tid ? ['target_id' => $academic_year_tid] : NULL,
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

    return new RedirectResponse(Url::fromRoute('avt_internship.dean_periods_topics', ['period_id' => $submission->period_id])->toString());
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

    // Get submission to get period_id
    $submission = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t', ['period_id'])
      ->condition('id', $submission_id)
      ->execute()
      ->fetchObject();
    
    $period_id = $submission ? $submission->period_id : 1;
    return new RedirectResponse(Url::fromRoute('avt_internship.dean_periods_topics', ['period_id' => $period_id])->toString());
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

  /**
   * Render topics table for a period.
   */
  protected function renderTopicsTable($submissions, $period, $filter, $department_filter = 'all') {
    // Get actual counts from database (not from filtered submissions)
    $stats = [
      'pending' => 0,
      'approved' => 0,
      'rejected' => 0,
    ];

    // Count all submissions for this period by status (considering department filter)
    foreach (['pending', 'approved', 'rejected'] as $status) {
      $count_query = $this->database->select('avt_internship_topic_submissions', 't')
        ->condition('period_id', $period['period_id'])
        ->condition('status', $status);
      
      if ($department_filter !== 'all') {
        $count_query->condition('department_tid', $department_filter);
      }
      
      $stats[$status] = $count_query->countQuery()->execute()->fetchField();
    }
    
    // Calculate total for "All" tab
    $stats['all'] = $stats['pending'] + $stats['approved'] + $stats['rejected'];
    
    // Get departments for filter dropdown
    $departments = \Drupal::entityTypeManager()->getStorage('taxonomy_term')
      ->loadTree('department', 0, NULL, TRUE);

    $html = '<style>
      .nav-tabs .nav-link {
        color: #495057 !important;
        font-weight: 500;
      }
      .nav-tabs .nav-link:hover {
        color: #0056b3 !important;
      }
      .nav-tabs .nav-link.active {
        color: #0056b3 !important;
        font-weight: 600;
        border-bottom: 3px solid #0056b3 !important;
      }
    </style>
    <div class="card mb-3">
      <div class="card-header bg-gradient text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex align-items-center">
          <i class="fas fa-building me-2" style="font-size: 1.2em;"></i>
          <h5 class="mb-0 fw-bold">Department Filter</h5>
        </div>
      </div>
      <div class="card-body bg-light p-3">
        <div class="row g-3 align-items-end">
          <div class="col-md-10">
            <label for="departmentFilter" class="form-label fw-bold text-dark mb-2">
              <i class="fas fa-building text-info me-2"></i>Select Department
            </label>
            <select id="departmentFilter" class="form-select form-select-lg shadow-sm" onchange="filterByDepartment()" style="border-color: #667eea;">
              <option value="all"' . ($department_filter === 'all' ? ' selected' : '') . '>All Departments</option>';
    
    foreach ($departments as $term) {
      $selected = ($department_filter == $term->id()) ? ' selected' : '';
      $html .= '<option value="' . $term->id() . '"' . $selected . '>🏢 ' . htmlspecialchars($term->getName()) . '</option>';
    }
    
    $html .= '</select>
          </div>
          <div class="col-md-2">
            <button class="btn btn-outline-danger w-100" onclick="resetDepartmentFilter()" title="Reset filter">
              <i class="fas fa-redo me-2"></i>Reset
            </button>
          </div>
        </div>
      </div>
    </div>
    
    <script>
      function filterByDepartment() {
        const department = document.getElementById("departmentFilter").value;
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set("department", department);
        window.location.search = urlParams.toString();
      }
      
      function resetDepartmentFilter() {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set("department", "all");
        window.location.search = urlParams.toString();
      }
    </script>
    
    <div class="card">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="fas fa-list"></i> Topic Submissions</h5>
      </div>
      <div class="card-body">
        
        <!-- Filter Tabs -->
        <ul class="nav nav-tabs mb-3">
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'all' ? 'active' : '') . '" href="/dean/periods/' . $period['period_id'] . '/topics?status=all&department=' . $department_filter . '">
              All <span class="badge bg-secondary">' . $stats['all'] . '</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'pending' ? 'active' : '') . '" href="/dean/periods/' . $period['period_id'] . '/topics?status=pending&department=' . $department_filter . '">
              Pending <span class="badge bg-warning text-dark">' . $stats['pending'] . '</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'approved' ? 'active' : '') . '" href="/dean/periods/' . $period['period_id'] . '/topics?status=approved&department=' . $department_filter . '">
              Approved <span class="badge bg-success">' . $stats['approved'] . '</span>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ' . ($filter === 'rejected' ? 'active' : '') . '" href="/dean/periods/' . $period['period_id'] . '/topics?status=rejected&department=' . $department_filter . '">
              Rejected <span class="badge bg-danger">' . $stats['rejected'] . '</span>
            </a>
          </li>
        </ul>';

    if (empty($submissions)) {
      $html .= '<div class="alert alert-info text-center">
        <i class="fas fa-inbox fa-2x mb-2"></i>
        <p class="mb-0">No topics found for this filter</p>
      </div>';
    } else {
      $html .= '<div class="table-responsive">
        <table class="table table-hover">
          <thead style="position: sticky; top: 0; z-index: 10; background-color: #3f9f9f;">
            <tr>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Topic Code</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Title</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Faculty</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Department</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Students</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Submitted</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Status</th>
              <th style="background-color: #3f9f9f; color: #fff; padding: 12px 8px; font-weight: 600;">Actions</th>
            </tr>
          </thead>
          <tbody>';

      foreach ($submissions as $submission) {
        $html .= $this->renderTopicRow($submission, $period['period_id']);
      }

      $html .= '</tbody>
        </table>
      </div>';
    }

    $html .= '</div></div>';
    
    // Add modal for viewing topic details (JavaScript is in topic-view-modal.js)
    $html .= '
    <!-- Topic Details Modal -->
    <div class="modal fade" id="topicViewModal" tabindex="-1" aria-labelledby="topicViewModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header bg-info text-white">
            <h5 class="modal-title" id="topicViewModalLabel"><i class="fas fa-file-alt"></i> Topic Details</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" id="topicDetailsContent">
            <div class="text-center py-5">
              <div class="spinner-border text-info" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <p class="mt-3">Loading topic details...</p>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>';

    return $html;
  }

  /**
   * Render a single topic row.
   */
  protected function renderTopicRow($submission, $period_id) {
    // Get faculty name
    $faculty = \Drupal\user\Entity\User::load($submission['faculty_uid']);
    $faculty_name = $faculty ? $faculty->getDisplayName() : 'Unknown';

    // Get department name
    $dept_name = '-';
    if ($submission['department_tid']) {
      $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($submission['department_tid']);
      if ($term) {
        $dept_name = $term->getName();
      }
    }

    // Status badge
    if ($submission['status'] === 'pending') {
      $status_badge = '<span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Pending</span>';
    } elseif ($submission['status'] === 'approved') {
      $status_badge = '<span class="badge bg-success"><i class="fas fa-check"></i> Approved</span>';
    } else {
      $status_badge = '<span class="badge bg-danger"><i class="fas fa-times"></i> Rejected</span>';
    }

    // Actions
    $actions = '<div class="btn-group btn-group-sm">';
    if ($submission['status'] === 'pending') {
      $actions .= '<a href="/dean/periods/' . $period_id . '/topics/review/' . $submission['id'] . '" class="btn btn-primary" title="Review"><i class="fas fa-clipboard-check"></i> Review</a>';
    }
    $actions .= '<button type="button" class="btn btn-info topic-view-btn" data-topic-id="' . $submission['id'] . '" title="View Details"><i class="fas fa-eye"></i> View</button>';
    $actions .= '</div>';

    // Students required display
    $students_required = isset($submission['students_required']) ? (int)$submission['students_required'] : 1;
    $students_display = '<span class="badge bg-light text-dark border"><i class="fas fa-users"></i> ' . $students_required . '</span>';

    return '<tr>
      <td><strong>' . htmlspecialchars($submission['topic_code']) . '</strong></td>
      <td>' . htmlspecialchars($submission['topic_title']) . '</td>
      <td>' . htmlspecialchars($faculty_name) . '</td>
      <td>' . htmlspecialchars($dept_name) . '</td>
      <td>' . $students_display . '</td>
      <td><small>' . date('M j, Y', $submission['created_at']) . '</small></td>
      <td>' . $status_badge . '</td>
      <td>' . $actions . '</td>
    </tr>';
  }
  
  /**
   * Get topic details via AJAX for modal display.
   */
  public function getTopicDetails($topic_id) {
    // Get topic submission details
    $submission = $this->database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $topic_id)
      ->execute()
      ->fetchAssoc();

    if (!$submission) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => false,
        'message' => 'Topic not found',
      ]);
    }

    // Get faculty name
    $faculty = \Drupal\user\Entity\User::load($submission['faculty_uid']);
    $faculty_name = $faculty ? $faculty->getDisplayName() : 'Unknown';

    // Get department name
    $dept_name = 'Not specified';
    if ($submission['department_tid']) {
      $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($submission['department_tid']);
      if ($term) {
        $dept_name = $term->getName();
      }
    }

    // Format the data for display - only include fields with actual data
    $topic_data = [
      'topic_code' => $submission['topic_code'],
      'topic_title' => $submission['topic_title'],
      'academic_year' => $submission['academic_year'],
      'faculty_name' => $faculty_name,
      'status' => $submission['status'],
      'created_at' => date('F j, Y g:i A', $submission['created_at']),
    ];

    // Add optional fields only if they have data
    if (!empty($submission['project_description'])) {
      $topic_data['description'] = nl2br(htmlspecialchars($submission['project_description']));
    }
    
    if (!empty($submission['eligibility_criteria'])) {
      $topic_data['eligibility'] = nl2br(htmlspecialchars($submission['eligibility_criteria']));
    }
    
    if (!empty($submission['department_tid'])) {
      $topic_data['department'] = $dept_name;
    }
    
    if (!empty($submission['max_students'])) {
      $topic_data['max_students'] = $submission['max_students'];
    }
    
    if (!empty($submission['duration'])) {
      $topic_data['duration'] = $submission['duration'];
    }
    
    if (isset($submission['prerequisites']) && !empty($submission['prerequisites'])) {
      $topic_data['prerequisites'] = nl2br(htmlspecialchars($submission['prerequisites']));
    }
    
    if (!empty($submission['expected_outcomes'])) {
      $topic_data['expected_outcomes'] = nl2br(htmlspecialchars($submission['expected_outcomes']));
    }
    
    if (!empty($submission['review_notes'])) {
      $topic_data['review_notes'] = nl2br(htmlspecialchars($submission['review_notes']));
    }

    return new \Symfony\Component\HttpFoundation\JsonResponse([
      'success' => true,
      'topic' => $topic_data,
    ]);
  }

  /**
   * Ensure the academic year exists as a taxonomy term.
   * Creates a new term in the internship_year vocabulary if it doesn't exist.
   *
   * @param string $year_value
   *   The academic year value (e.g., '2025', '20251').
   *
   * @return int|null
   *   The taxonomy term ID, or NULL if creation failed.
   */
  protected function ensureAcademicYearTerm($year_value) {
    try {
      // Check if term already exists
      $existing_terms = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'vid' => 'internship_year',
          'name' => $year_value,
        ]);
      
      if (!empty($existing_terms)) {
        // Term exists, return its ID
        $term = reset($existing_terms);
        return $term->id();
      }
      
      // Create new taxonomy term
      $term = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->create([
          'vid' => 'internship_year',
          'name' => $year_value,
        ]);
      
      $term->save();
      
      \Drupal::logger('avt_internship')->info('Created internship year term "@year" (Dean approval)', [
        '@year' => $year_value,
      ]);
      
      return $term->id();
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Failed to create internship year term "@year": @error', [
        '@year' => $year_value,
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

}
