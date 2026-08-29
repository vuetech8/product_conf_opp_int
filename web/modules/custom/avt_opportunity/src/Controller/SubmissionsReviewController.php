<?php

namespace Drupal\avt_opportunity\Controller;

use Dompdf\Dompdf;
use Dompdf\Options;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;
use Drupal\avt_opportunity\Helper\WebformDataHelper;
use Drupal\avt_opportunity\Service\PostApplyingConfigService;
use Drupal\avt_opportunity\Service\LifecycleManagementService;
use Drupal\avt_opportunity\Service\SubmissionDetailsService;
use Drupal\avt_opportunity\Service\ReferenceApprovalService;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\webform\Entity\Webform;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for submissions review dashboard.
 * 
 * This controller provides dashboards for reviewing PDF and General opportunity
 * applications. It supports:
 * - Filtering by Post (batch-wise or period-wise)
 * - Filtering by Batch/Period name
 * - Application status management (submitted, under_review, approved, rejected, selected)
 * - Lifecycle status tracking (offer_sent, joined, completed, etc.)
 * - Re-application control
 */
class SubmissionsReviewController extends ControllerBase {

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * The lifecycle management service.
   *
   * @var \Drupal\avt_opportunity\Service\LifecycleManagementService
   */
  protected $lifecycleService;

  /**
   * The submission details service.
   *
   * @var \Drupal\avt_opportunity\Service\SubmissionDetailsService
   */
  protected $submissionDetailsService;

  /**
   * The reference approval service.
   *
   * @var \Drupal\avt_opportunity\Service\ReferenceApprovalService
   */
  protected $referenceApprovalService;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    $instance->lifecycleService = $container->get('avt_opportunity.lifecycle');
    $instance->submissionDetailsService = $container->get('avt_opportunity.submission_details');
    $instance->referenceApprovalService = $container->get('avt_opportunity.reference_approval');
    $instance->database = $container->get('database');
    $instance->requestStack = $container->get('request_stack');
    return $instance;
  }

  /**
   * PDF Submissions Review Dashboard.
   */
  public function pdfSubmissions(Request $request) {
    return $this->buildSubmissionsDashboard($request, 'pdf');
  }

  /**
   * General Submissions Review Dashboard.
   * 
   * General forms do NOT have post/department/faculty selection.
   * They support: Reference Approval, Lifecycle Management, and Offer Management.
   * Submissions are fetched directly from webform submissions.
   */
  public function generalSubmissions(Request $request) {
    $build = [];
    $build['#attached']['library'][] = 'avt_opportunity/admin-styles';
    $build['page_open'] = [
      '#markup' => '<div class="opportunity-review-shell">',
    ];
    
    // Get filter parameters
    $filter_webform = $request->query->get('webform_id', '');
    $filter_status = $request->query->get('status', '');
    $search_query = $request->query->get('search', '');
    $page = (int) $request->query->get('page', 0);
    $items_per_page = 25;
    
    // Get all General Form webforms
    $general_webforms = $this->getWebformsByType('normal');
    
    // Build webform options with useful workload and availability context.
    $webform_counts = $this->getWebformSubmissionCounts(array_keys($general_webforms));
    $webform_options = '<option value="">-- Select Form --</option>';
    foreach ($general_webforms as $wf_id => $wf_label) {
      $selected = ($filter_webform == $wf_id) ? ' selected' : '';
      $webform = Webform::load($wf_id);
      $form_state = ($webform && $webform->isOpen()) ? 'Running' : 'Closed';
      $count = $webform_counts[$wf_id] ?? 0;
      $count_label = $count === 1 ? '1 submission' : $count . ' submissions';
      $option_label = $wf_label . ' — ' . $count_label . ' · ' . $form_state;
      $webform_options .= '<option value="' . htmlspecialchars($wf_id) . '"' . $selected . '>' . htmlspecialchars($option_label) . '</option>';
    }
    
    // Status options for general forms
    $status_options = [
      '' => 'All Status',
      'submitted' => 'Pending Review',
      'accepted' => 'Accepted',
      'rejected' => 'Rejected',
    ];
    $status_select = '';
    foreach ($status_options as $val => $label) {
      $selected = ($filter_status == $val) ? ' selected' : '';
      $status_select .= '<option value="' . $val . '"' . $selected . '>' . $label . '</option>';
    }
    
    // Add styles
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .general-header { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); border-radius: 12px; padding: 25px 30px; margin-bottom: 25px; color: white; }
        .filter-card { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 20px; margin-bottom: 20px; }
        .submissions-table { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; }
        .submissions-table .table-responsive { border-radius: 10px; }
        .submissions-table thead th { background: #0b2948 !important; color: #fff !important; border-color: #24435f !important; font-weight: 700; padding: 14px 12px; white-space: nowrap; }
        .submissions-table tbody td { padding: 13px 12px; vertical-align: middle; }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-accepted { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .action-btn { padding: 5px 10px; font-size: 12px; white-space: nowrap; }
        .reference-id { color: #0b5ed7; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; font-weight: 700; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
      ',
    ];
    
    // Header
    $build['header'] = [
      '#markup' => Markup::create('
        <div class="general-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <h3 class="mb-1"><i class="bi bi-clipboard-data-fill"></i> General Submissions Review</h3>
              <p class="mb-0 opacity-75">Review and manage general form submissions</p>
            </div>
            <div>
              <a href="/opportunity-admin" class="btn btn-light btn-sm">← Dashboard</a>
            </div>
          </div>
        </div>
      '),
    ];
    
    // Filter form
    $build['filters'] = [
      '#markup' => Markup::create('
        <div class="filter-card">
          <h5 class="mb-3"><i class="bi bi-funnel text-primary"></i> Filter Submissions</h5>
          <form method="get" action="/opportunity-admin/submissions/general">
            <div class="row g-3">
              <div class="col-md-5">
                <label class="form-label">Select Form <span class="text-danger">*</span></label>
                <select name="webform_id" class="form-select" onchange="this.form.submit()">
                  ' . $webform_options . '
                </select>
              </div>
              ' . ($filter_webform ? '
              <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                  ' . $status_select . '
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, Email..." value="' . htmlspecialchars($search_query) . '">
              </div>
              <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                  <i class="bi bi-search"></i> Filter
                </button>
              </div>
              ' : '<div class="col-md-8"><p class="text-muted mt-4">↑ Select a form to see submissions</p></div>') . '
            </div>
          </form>
        </div>
      '),
    ];
    
    // If webform is selected, show submissions
    if ($filter_webform) {
      $submissions = $this->getGeneralFormSubmissions($filter_webform, $filter_status, $search_query, $page, $items_per_page);
      $total_count = $this->getGeneralFormSubmissionsCount($filter_webform, $filter_status, $search_query);
      
      if (!empty($submissions)) {
        // Build table rows
        $rows_html = '';
        foreach ($submissions as $sub) {
          $status_class = 'status-pending';
          if ($sub['status'] === 'accepted') $status_class = 'status-accepted';
          if ($sub['status'] === 'rejected') $status_class = 'status-rejected';

          $status_labels = [
            'submitted' => 'Pending review',
            'accepted' => 'Accepted',
            'rejected' => 'Rejected',
          ];
          $review_url = Url::fromRoute('avt_opportunity.general_submission_review', [
            'submission_id' => $sub['sid'],
          ], [
            'query' => [
              'back_filters' => http_build_query([
                'webform_id' => $filter_webform,
                'status' => $filter_status,
                'search' => $search_query,
                'page' => $page,
              ]),
            ],
          ])->toString();
          $edit_url = Url::fromRoute('entity.webform_submission.edit_form', [
            'webform' => $filter_webform,
            'webform_submission' => $sub['sid'],
          ])->toString();
          $pdf_url = Url::fromRoute('avt_opportunity.submission_export_pdf', [
            'submission_id' => $sub['sid'],
          ])->toString();
          $review_button = in_array($sub['status'], ['accepted', 'rejected'], TRUE)
            ? '<button type="button" class="btn btn-secondary btn-sm action-btn" disabled title="This application has already been reviewed"><i class="bi bi-lock"></i> Reviewed</button>'
            : '<a href="' . htmlspecialchars($review_url) . '" class="btn btn-primary btn-sm action-btn"><i class="bi bi-clipboard-check"></i> Review</a>';
          
          $rows_html .= '
            <tr>
              <td>' . $sub['sid'] . '</td>
              <td><span class="reference-id">' . htmlspecialchars($sub['reference']) . '</span></td>
              <td>
                <strong>' . htmlspecialchars($sub['name']) . '</strong><br>
                <small class="text-muted">' . htmlspecialchars($sub['email']) . '</small>
              </td>
              <td>' . date('d M Y, h:i A', $sub['created']) . '</td>
              <td><span class="status-badge ' . $status_class . '">' . ($status_labels[$sub['status']] ?? ucfirst($sub['status'])) . '</span></td>
              <td>
                <div class="d-flex gap-1 flex-wrap">
                  ' . $review_button . '
                  <a href="' . htmlspecialchars($review_url) . '" class="btn btn-outline-primary btn-sm action-btn">
                    <i class="bi bi-eye"></i> View
                  </a>
                  <a href="' . htmlspecialchars($pdf_url) . '" class="btn btn-outline-danger btn-sm action-btn">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                  </a>
                  <a href="' . htmlspecialchars($edit_url) . '" class="btn btn-outline-secondary btn-sm action-btn" title="Edit submission">
                    <i class="bi bi-pencil"></i>
                  </a>
                </div>
              </td>
            </tr>
          ';
        }
        
        $build['submissions'] = [
          '#markup' => Markup::create('
            <div class="submissions-table"><div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead>
                  <tr>
                    <th width="80">ID</th>
                    <th>Reference ID</th>
                    <th>Candidate</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th width="300">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  ' . $rows_html . '
                </tbody>
              </table></div>
            </div>
          '),
        ];
        
        // Pagination
        if ($total_count > $items_per_page) {
          $total_pages = ceil($total_count / $items_per_page);
          $pagination_html = '<nav class="mt-4"><ul class="pagination justify-content-center">';
          
          for ($i = 0; $i < $total_pages; $i++) {
            $active = ($i == $page) ? ' active' : '';
            $pagination_html .= '<li class="page-item' . $active . '"><a class="page-link" href="?webform_id=' . $filter_webform . '&status=' . $filter_status . '&search=' . urlencode($search_query) . '&page=' . $i . '">' . ($i + 1) . '</a></li>';
          }
          
          $pagination_html .= '</ul></nav>';
          $build['pagination'] = ['#markup' => Markup::create($pagination_html)];
        }
        
        // Summary
        $build['summary'] = [
          '#markup' => Markup::create('<p class="text-muted mt-3">Showing ' . count($submissions) . ' of ' . $total_count . ' submissions</p>'),
        ];
      }
      else {
        $build['empty'] = [
          '#markup' => Markup::create('
            <div class="submissions-table">
              <div class="empty-state">
                <i class="bi bi-inbox" style="font-size: 48px;"></i>
                <h5 class="mt-3">No Submissions Found</h5>
                <p>No submissions match your filter criteria.</p>
              </div>
            </div>
          '),
        ];
      }
    }
    else {
      // Show info when no form selected
      $build['info'] = [
        '#markup' => Markup::create('
          <div class="filter-card">
            <div class="row">
              <div class="col-md-6">
                <h6><i class="bi bi-info-circle text-primary"></i> How General Forms Work</h6>
                <ul class="small text-muted">
                  <li>General forms have a simplified workflow</li>
                  <li>No post/department/faculty selection</li>
                  <li>Submissions tracked directly via Webform</li>
                  <li>Reference Approval available for all general forms</li>
                </ul>
              </div>
              <div class="col-md-6">
                <h6><i class="bi bi-link-45deg text-success"></i> Quick Links</h6>
                <a href="/opportunity-admin/reference-approval" class="btn btn-outline-success btn-sm me-2 mb-2">Reference Approval</a>
                <a href="/opportunity-admin/offer-management?form_type=general" class="btn btn-outline-primary btn-sm mb-2">Offer Management</a>
              </div>
            </div>
          </div>
        '),
      ];
    }
    
    $build['page_close'] = [
      '#markup' => '</div>',
    ];

    return $build;
  }
  
  /**
   * Get submissions for a general form webform.
   */
  protected function getGeneralFormSubmissions($webform_id, $status = '', $search = '', $page = 0, $limit = 25) {
    $submissions = [];

    $query = $this->database->select('webform_submission', 'ws')
      ->fields('ws', ['sid', 'created', 'completed'])
      ->condition('ws.webform_id', $webform_id)
      ->orderBy('ws.created', 'DESC');

    $tracking_alias = $query->leftJoin('avt_post_candidate_applications', 'app', 'ws.sid = app.submission_id');
    if ($status === 'submitted') {
      $pending = $query->orConditionGroup()
        ->isNull($tracking_alias . '.id')
        ->condition($tracking_alias . '.application_status', 'submitted');
      $query->condition($pending);
    }
    elseif (in_array($status, ['accepted', 'rejected'], TRUE)) {
      $query->condition($tracking_alias . '.application_status', $status);
    }

    if ($search) {
      $data_alias = $query->leftJoin('webform_submission_data', 'search_data', 'ws.sid = search_data.sid');
      $or = $query->orConditionGroup()
        ->condition($data_alias . '.value', '%' . $this->database->escapeLike($search) . '%', 'LIKE');
      $query->condition($or);
    }

    $query->distinct()->range($page * $limit, $limit);
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);

    foreach ($results as $row) {
      // Load full submission to get data
      $submission = WebformSubmission::load($row['sid']);
      if (!$submission) continue;
      
      $data = $submission->getData();
      
      // Use WebformDataHelper to get name and email
      $name = \Drupal\avt_opportunity\Helper\WebformDataHelper::getName($data);
      $email = \Drupal\avt_opportunity\Helper\WebformDataHelper::getEmail($data);
      
      // Application decisions belong to the tracking workflow, not reference approvals.
      $sub_status = $this->database->select('avt_post_candidate_applications', 'app')
        ->fields('app', ['application_status'])
        ->condition('submission_id', $row['sid'])
        ->execute()
        ->fetchField();
      $sub_status = $sub_status ?: 'submitted';
      
      $submissions[] = [
        'sid' => $row['sid'],
        'name' => $name,
        'email' => $email,
        'created' => $row['created'],
        'status' => $sub_status,
        'reference' => $data['application_reference_id'] ?? ('AVT-SUB-' . str_pad((string) $row['sid'], 6, '0', STR_PAD_LEFT)),
      ];
    }
    
    return $submissions;
  }
  
  /**
   * Get count of submissions for a general form.
   */
  protected function getGeneralFormSubmissionsCount($webform_id, $status = '', $search = '') {
    $query = $this->database->select('webform_submission', 'ws')
      ->condition('ws.webform_id', $webform_id);

    $tracking_alias = $query->leftJoin('avt_post_candidate_applications', 'app', 'ws.sid = app.submission_id');
    if ($status === 'submitted') {
      $pending = $query->orConditionGroup()
        ->isNull($tracking_alias . '.id')
        ->condition($tracking_alias . '.application_status', 'submitted');
      $query->condition($pending);
    }
    elseif (in_array($status, ['accepted', 'rejected'], TRUE)) {
      $query->condition($tracking_alias . '.application_status', $status);
    }

    $query->addExpression('COUNT(DISTINCT ws.sid)', 'count');

    if ($search) {
      $query->leftJoin('webform_submission_data', 'wsd', 'ws.sid = wsd.sid');
      $query->condition('wsd.value', '%' . $this->database->escapeLike($search) . '%', 'LIKE');
    }
    
    return (int) $query->execute()->fetchField();
  }

  /**
   * Get submission totals keyed by Webform ID.
   */
  protected function getWebformSubmissionCounts(array $webform_ids) {
    if (empty($webform_ids)) {
      return [];
    }

    $query = $this->database->select('webform_submission', 'ws');
    $query->addField('ws', 'webform_id');
    $query->addExpression('COUNT(DISTINCT ws.sid)', 'submission_count');
    $query->condition('ws.webform_id', $webform_ids, 'IN');
    $query->groupBy('ws.webform_id');

    return array_map('intval', $query->execute()->fetchAllKeyed());
  }

  /**
   * Build the submissions dashboard.
   */
  protected function buildSubmissionsDashboard(Request $request, $post_type) {
    $build = [];
    
    // Get filter parameters
    $filter_post = $request->query->get('post_id', '');
    $filter_batch = $request->query->get('batch_name', '');
    $filter_status = $request->query->get('status', '');
    $filter_lifecycle = $request->query->get('lifecycle', '');
    $filter_date_from = $request->query->get('date_from', '');
    $filter_date_to = $request->query->get('date_to', '');
    $search_query = $request->query->get('search', '');
    $page = (int) $request->query->get('page', 0);
    $items_per_page = 25;
    
    // Check if filter has been applied (required: post_id must be selected)
    $filter_applied = $request->query->has('post_id') && !empty($filter_post);

    $type_label = ($post_type === 'pdf') ? 'PDF' : 'General';
    $type_icon = ($post_type === 'pdf') ? 'bi-file-earmark-pdf-fill' : 'bi-clipboard-data-fill';
    $gradient_start = ($post_type === 'pdf') ? '#6f42c1' : '#0d6efd';
    $gradient_end = ($post_type === 'pdf') ? '#330867' : '#0a58ca';
    $btn_class = ($post_type === 'pdf') ? 'btn-purple' : 'btn-primary';

    // Get posts for JS context (for dynamic batch loading and date auto-fill)
    $posts = $this->getPostsByType($post_type);
    $posts_data = [];
    foreach ($posts as $post) {
      // Convert timestamps to date strings for JS
      $start_date = $post['start_date'] ? date('Y-m-d', $post['start_date']) : '';
      $end_date = $post['end_date'] ? date('Y-m-d', $post['end_date']) : '';
      
      // Get batches and their submission counts for this post
      $post_batches = $this->getBatches($post_type, $post['id']);
      $batch_counts = $this->getBatchSubmissionCounts($post['id']);
      
      $posts_data[$post['id']] = [
        'id' => $post['id'],
        'title' => $post['post_title'],
        'mode' => $post['post_mode'],
        'batch_name' => $post['batch_name'],
        'status' => $post['status'],
        'start_date' => $start_date,
        'end_date' => $end_date,
        'created_at' => $post['created_at'],
        'batches' => $post_batches,
        'batch_counts' => $batch_counts,
      ];
    }

    // Attach libraries
    $build['#attached']['library'][] = 'avt_opportunity/submissions-review';
    $build['#attached']['library'][] = 'avt_opportunity/admin-styles';
    $build['#attached']['drupalSettings']['avtOpportunity'] = [
      'posts' => $posts_data,
      'currentPostId' => $filter_post,
    ];
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'link',
        '#attributes' => [
          'rel' => 'stylesheet',
          'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css',
        ],
      ],
      'bootstrap_icons',
    ];
    
    // Add custom styles
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => $this->getCustomStyles($gradient_start, $gradient_end),
      ],
      'submissions_custom_styles',
    ];

    $build['page_open'] = [
      '#markup' => '<div class="opportunity-review-shell">',
    ];

    $route_name = ($post_type === 'pdf') ? 'avt_opportunity.pdf_submissions_review' : 'avt_opportunity.general_submissions_review';
    $filter_url = Url::fromRoute($route_name)->toString();

    // Handle export
    if ($request->query->get('export') === 'csv') {
      return $this->exportSubmissions($post_type, [
        'post_id' => $filter_post,
        'batch_name' => $filter_batch,
        'status' => $filter_status,
        'lifecycle' => $filter_lifecycle,
        'search' => $search_query,
        'date_from' => $filter_date_from,
        'date_to' => $filter_date_to,
      ]);
    }

    // Get user role for display
    $current_user = \Drupal::currentUser();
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
    
    // Page Header
    $build['header'] = [
      '#markup' => Markup::create('
        <div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
              <h1 class="display-6 fw-bold mb-2"><i class="bi ' . $type_icon . '"></i> ' . $type_label . ' Applications Review</h1>
              <p class="lead mb-0 opacity-75">Review and manage ' . strtolower($type_label) . ' opportunity applications by post and batch</p>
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
        </div>
      '),
    ];

    // Build filters array for stats
    $stats_filters = [
      'post_id' => $filter_post,
      'batch_name' => $filter_batch,
      'date_from' => $filter_date_from,
      'date_to' => $filter_date_to,
    ];

    // Statistics (filtered) - only show when filter is applied
    if ($filter_applied) {
      $stats = $this->getApplicationStats($post_type, $stats_filters);
      $build['stats'] = [
        '#markup' => Markup::create('
          <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
              <div class="card review-card stat-card h-100 border-top border-4 border-primary">
                <div class="card-body text-center py-3">
                  <h3 class="mb-0 text-primary fw-bold">' . $stats['total'] . '</h3>
                  <small class="text-muted">Total Applications</small>
                </div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="card review-card stat-card h-100 border-top border-4 border-secondary">
                <div class="card-body text-center py-3">
                  <h3 class="mb-0 text-secondary fw-bold">' . $stats['submitted'] . '</h3>
                  <small class="text-muted">Submitted</small>
                </div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="card review-card stat-card h-100 border-top border-4 border-success">
                <div class="card-body text-center py-3">
                  <h3 class="mb-0 text-success fw-bold">' . $stats['accepted'] . '</h3>
                  <small class="text-muted">Accepted</small>
                </div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="card review-card stat-card h-100 border-top border-4 border-danger">
                <div class="card-body text-center py-3">
                  <h3 class="mb-0 text-danger fw-bold">' . $stats['rejected'] . '</h3>
                  <small class="text-muted">Rejected</small>
                </div>
              </div>
            </div>
          </div>
        '),
      ];
    }

    // Get posts for filter dropdown
    $posts = $this->getPostsByType($post_type);
    $post_options = '<option value="">-- Select Post --</option>';
    foreach ($posts as $post) {
      $selected = ($filter_post == $post['id']) ? 'selected' : '';
      $mode_badge = ($post['post_mode'] === 'batch') ? '[Batch]' : '[Period]';
      $status_indicator = ($post['status'] === 'active') ? '🟢' : '🔴';
      // Get submission count for this post
      $post_count = $this->getApplicationsCount($post_type, ['post_id' => $post['id']]);
      $count_label = ' (' . $post_count . ')';
      $post_options .= '<option value="' . $post['id'] . '" ' . $selected . '>' . $status_indicator . ' ' . htmlspecialchars($post['post_title']) . ' ' . $mode_badge . $count_label . '</option>';
    }

    // Get batches for filter with counts (only if post is selected)
    $batches = $filter_post ? $this->getBatches($post_type, $filter_post) : [];
    $batch_counts = $filter_post ? $this->getBatchSubmissionCounts($filter_post) : [];
    $batch_options = '<option value="">All Batches</option>';
    foreach ($batches as $batch) {
      $selected = ($filter_batch === $batch) ? 'selected' : '';
      $count = isset($batch_counts[$batch]) ? $batch_counts[$batch] : 0;
      $count_label = ' (' . $count . ')';
      $batch_options .= '<option value="' . htmlspecialchars($batch) . '" ' . $selected . '>' . htmlspecialchars($batch) . $count_label . '</option>';
    }

    // Application statuses from LifecycleManagementService
    $app_statuses = $this->lifecycleService->getApplicationStatuses();
    $status_options = '<option value="">All Status</option>';
    foreach ($app_statuses as $key => $label) {
      $selected = ($filter_status === $key) ? 'selected' : '';
      $status_options .= '<option value="' . $key . '" ' . $selected . '>' . $label . '</option>';
    }

    // Lifecycle statuses
    $lifecycle_statuses = $this->lifecycleService->getLifecycleStatuses();
    $lifecycle_options = '<option value="">All Lifecycle</option>';
    foreach ($lifecycle_statuses as $key => $label) {
      $selected = ($filter_lifecycle === $key) ? 'selected' : '';
      $lifecycle_options .= '<option value="' . $key . '" ' . $selected . '>' . $label . '</option>';
    }
    
    // Determine which filter sections to show (step-by-step)
    $show_batch_section = !empty($filter_post);
    
    // Batch section visibility class
    $batch_section_class = $show_batch_section ? '' : 'd-none';

    // Filters Card - Simplified Layout
    $build['filters'] = [
      '#markup' => Markup::create('
        <div class="card review-card mb-4">
          <div class="card-header bg-light py-3">
            <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Filter Applications</h5>
          </div>
          <div class="card-body">
            <form method="get" action="' . $filter_url . '" id="filter-form">
              <div class="row g-3">
                <!-- Left Side: Post Selection -->
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Select Post <small class="text-muted">(🟢 Active)</small></label>
                  <select name="post_id" class="form-select" id="post-filter">
                    ' . $post_options . '
                  </select>
                </div>
                
                <!-- Right Side: Batch Selection -->
                <div class="col-md-6 ' . $batch_section_class . '" id="batch-section">
                  <label class="form-label fw-semibold">Select Batch/Period</label>
                  <select name="batch_name" class="form-select" id="batch-filter">
                    ' . $batch_options . '
                  </select>
                </div>
              </div>
              
              <!-- Additional Filters Row (shows after post selection) -->
              <div class="row g-3 mt-2 ' . $batch_section_class . '" id="advanced-section">
                <div class="col-md-3">
                  <label class="form-label fw-semibold">Application Status</label>
                  <select name="status" class="form-select">
                    ' . $status_options . '
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label fw-semibold">Lifecycle Status</label>
                  <select name="lifecycle" class="form-select">
                    ' . $lifecycle_options . '
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label fw-semibold">Date From</label>
                  <input type="date" name="date_from" class="form-control" value="' . htmlspecialchars($filter_date_from) . '">
                </div>
                <div class="col-md-3">
                  <label class="form-label fw-semibold">Date To</label>
                  <input type="date" name="date_to" class="form-control" value="' . htmlspecialchars($filter_date_to) . '">
                </div>
              </div>
              
              <!-- Search and Actions -->
              <div class="row g-3 mt-2 ' . $batch_section_class . '">
                <div class="col-md-6">
                  <label class="form-label fw-semibold">Search</label>
                  <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Name, Email, ID..." value="' . htmlspecialchars($search_query) . '">
                  </div>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                  <div class="d-flex gap-2 w-100 justify-content-end">
                    <button type="submit" class="btn ' . $btn_class . '">
                      <i class="bi bi-search me-1"></i> Apply Filter
                    </button>
                    <a href="' . $filter_url . '" class="btn btn-outline-secondary">
                      <i class="bi bi-x-circle me-1"></i> Clear
                    </a>
                    ' . ($filter_applied ? '
                    <a href="' . $filter_url . '?export=csv&post_id=' . urlencode($filter_post) . '&batch_name=' . urlencode($filter_batch) . '&status=' . urlencode($filter_status) . '&lifecycle=' . urlencode($filter_lifecycle) . '&search=' . urlencode($search_query) . '&date_from=' . urlencode($filter_date_from) . '&date_to=' . urlencode($filter_date_to) . '" class="btn btn-success">
                      <i class="bi bi-download me-1"></i> Export
                    </a>' : '') . '
                  </div>
                </div>
              </div>
              
              <!-- Initial prompt when no post selected -->
              <div class="text-center py-3 ' . ($show_batch_section ? 'd-none' : '') . '" id="select-post-prompt">
                <small class="text-muted"><i class="bi bi-arrow-up me-1"></i>Select a post to see more filter options</small>
              </div>
            </form>
          </div>
        </div>
      '),
    ];

    // Only show results if filter has been applied
    if (!$filter_applied) {
      $build['results'] = [
        '#markup' => Markup::create('
          <div class="card review-card">
            <div class="card-body text-center py-5">
              <i class="bi bi-funnel display-1 text-primary opacity-50"></i>
              <h4 class="mt-3 text-muted">Select a Post to View Applications</h4>
              <p class="text-secondary">Please select a post from the filter above to view its applications.</p>
              <div class="alert alert-light d-inline-block mt-3 border">
                <div class="d-flex align-items-center gap-3">
                  <div class="text-start">
                    <strong class="text-primary"><i class="bi bi-1-circle me-1"></i> Step 1:</strong> Select a Post<br>
                    <strong class="text-primary"><i class="bi bi-2-circle me-1"></i> Step 2:</strong> Select Batch (optional)<br>
                    <strong class="text-primary"><i class="bi bi-3-circle me-1"></i> Step 3:</strong> Click Apply Filter
                  </div>
                </div>
              </div>
            </div>
          </div>
        '),
      ];
      
      return $build;
    }

    // Get applications (only when filter is applied)
    $applications = $this->getApplications($post_type, [
      'post_id' => $filter_post,
      'batch_name' => $filter_batch,
      'status' => $filter_status,
      'lifecycle' => $filter_lifecycle,
      'search' => $search_query,
      'date_from' => $filter_date_from,
      'date_to' => $filter_date_to,
    ], $page, $items_per_page);

    $total_count = $this->getApplicationsCount($post_type, [
      'post_id' => $filter_post,
      'batch_name' => $filter_batch,
      'status' => $filter_status,
      'lifecycle' => $filter_lifecycle,
      'search' => $search_query,
      'date_from' => $filter_date_from,
      'date_to' => $filter_date_to,
    ]);

    $showing_from = $total_count > 0 ? ($page * $items_per_page) + 1 : 0;
    $showing_to = min(($page + 1) * $items_per_page, $total_count);

    if (empty($applications)) {
      $build['results'] = [
        '#markup' => Markup::create('
          <div class="card review-card">
            <div class="card-body text-center py-5">
              <i class="bi bi-inbox display-1 text-muted"></i>
              <h4 class="mt-3 text-muted">No applications found</h4>
              <p class="text-secondary">Applications will appear here once candidates submit their forms.</p>
              <div class="alert alert-info d-inline-block mt-3">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Note:</strong> Make sure "Track Applications" is enabled in webform settings under "AVT Opportunity Settings" → "Field Mappings".
              </div>
            </div>
          </div>
        '),
      ];
    }
    else {
      // Build table rows
      $table_rows = '';
      
      // Build query string for preserving filters on navigation
      $filter_params = http_build_query([
        'post_id' => $filter_post,
        'batch_name' => $filter_batch,
        'status' => $filter_status,
        'lifecycle' => $filter_lifecycle,
        'search' => $search_query,
        'date_from' => $filter_date_from,
        'date_to' => $filter_date_to,
      ]);
      
      foreach ($applications as $app) {
        $status_badge = $this->getStatusBadge($app['application_status']);
        $lifecycle_badge = $this->getLifecycleBadge($app['lifecycle_status']);
        $reapply_badge = $app['can_reapply'] ? '<span class="badge bg-warning text-dark ms-1" title="Candidate can submit new application"><i class="bi bi-arrow-repeat"></i></span>' : '';
        $mode_icon = ($app['post_mode'] === 'batch') ? '<i class="bi bi-collection text-info" title="Batch-wise"></i>' : '<i class="bi bi-calendar-range text-success" title="Period-wise"></i>';
        
        // Preserve filter parameters in view URL
        $view_url = '/opportunity-admin/submissions/' . $post_type . '/' . $app['id'] . '?back_filters=' . urlencode($filter_params);
        
        $table_rows .= '
          <tr class="submission-row" data-app-id="' . $app['id'] . '">
            <td class="align-middle">
              <input type="checkbox" class="form-check-input submission-checkbox" value="' . $app['id'] . '">
            </td>
            <td class="align-middle">
              <span class="badge bg-light text-dark border">#' . $app['id'] . '</span>
            </td>
            <td class="align-middle">
              <div class="fw-semibold text-dark">' . htmlspecialchars($app['candidate_name']) . '</div>
              <small class="text-muted">' . htmlspecialchars($app['candidate_email']) . '</small>
            </td>
            <td class="align-middle">
              <div class="text-truncate" style="max-width: 180px;" title="' . htmlspecialchars($app['post_title']) . '">
                ' . $mode_icon . ' ' . htmlspecialchars($app['post_title']) . '
              </div>
              <small class="text-muted"><i class="bi bi-tag me-1"></i>' . htmlspecialchars($app['batch_name'] ?: 'N/A') . '</small>
            </td>
            <td class="align-middle">
              ' . $status_badge . $reapply_badge . '
            </td>
            <td class="align-middle">' . $lifecycle_badge . '</td>
            <td class="align-middle">
              <div>' . date('M d, Y', $app['applied_at']) . '</div>
              <small class="text-muted">' . date('h:i A', $app['applied_at']) . '</small>
            </td>
            <td class="align-middle text-center">
              <a href="' . $view_url . '" class="btn btn-sm btn-outline-primary" title="View Submission">
                <i class="bi bi-eye"></i> View
              </a>
            </td>
          </tr>
        ';
      }

      $build['results'] = [
        '#markup' => Markup::create('
          <div class="card review-card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
              <div class="d-flex align-items-center gap-3">
                <div class="form-check">
                  <input type="checkbox" class="form-check-input" id="select-all">
                  <label class="form-check-label" for="select-all">Select All</label>
                </div>
                <div id="bulk-actions" class="d-none">
                  <div class="d-flex gap-2 align-items-center">
                    <select id="bulk-status" class="form-select form-select-sm" style="width: auto;">
                      <option value="">Change Status...</option>
                      <option value="accepted">Accepted</option>
                      <option value="rejected">Rejected</option>
                    </select>
                    <button id="apply-bulk" class="btn btn-sm ' . $btn_class . '">Apply</button>
                  </div>
                </div>
              </div>
              <span class="text-muted">Showing ' . $showing_from . '-' . $showing_to . ' of ' . $total_count . '</span>
            </div>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead style="background-color: #282828 !important;">
                  <tr>
                    <th style="width: 40px; color: #fff;"></th>
                    <th style="width: 70px; color: #fff;">ID</th>
                    <th style="color: #fff;">Applicant</th>
                    <th style="color: #fff;">Post / Batch</th>
                    <th style="width: 140px; color: #fff;">Status</th>
                    <th style="width: 120px; color: #fff;">Lifecycle</th>
                    <th style="width: 110px; color: #fff;">Applied</th>
                    <th style="width: 80px; color: #fff;" class="text-center">View</th>
                  </tr>
                </thead>
                <tbody>
                  ' . $table_rows . '
                </tbody>
              </table>
            </div>
          </div>
        '),
      ];

      // Pagination
      if ($total_count > $items_per_page) {
        $total_pages = ceil($total_count / $items_per_page);
        $query_params = array_filter([
          'post_id' => $filter_post,
          'batch_name' => $filter_batch,
          'status' => $filter_status,
          'lifecycle' => $filter_lifecycle,
          'search' => $search_query,
          'date_from' => $filter_date_from,
          'date_to' => $filter_date_to,
        ]);

        $pagination_html = '<nav class="mt-4"><ul class="pagination justify-content-center">';
        
        if ($page > 0) {
          $prev_params = array_merge($query_params, ['page' => $page - 1]);
          $pagination_html .= '<li class="page-item"><a class="page-link" href="' . $filter_url . '?' . http_build_query($prev_params) . '"><i class="bi bi-chevron-left"></i></a></li>';
        }
        else {
          $pagination_html .= '<li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-left"></i></span></li>';
        }
        
        for ($i = 0; $i < $total_pages; $i++) {
          $page_params = array_merge($query_params, ['page' => $i]);
          $active_class = ($i == $page) ? ' active' : '';
          $pagination_html .= '<li class="page-item' . $active_class . '"><a class="page-link" href="' . $filter_url . '?' . http_build_query($page_params) . '">' . ($i + 1) . '</a></li>';
        }
        
        if ($page < $total_pages - 1) {
          $next_params = array_merge($query_params, ['page' => $page + 1]);
          $pagination_html .= '<li class="page-item"><a class="page-link" href="' . $filter_url . '?' . http_build_query($next_params) . '"><i class="bi bi-chevron-right"></i></a></li>';
        }
        else {
          $pagination_html .= '<li class="page-item disabled"><span class="page-link"><i class="bi bi-chevron-right"></i></span></li>';
        }
        
        $pagination_html .= '</ul></nav>';
        $build['pagination'] = ['#markup' => Markup::create($pagination_html)];
      }
    }

    // Legend & Info
    $build['legend'] = [
      '#markup' => Markup::create('
        <div class="card review-card mt-4">
          <div class="card-body">
            <h6 class="card-title mb-3"><i class="bi bi-info-circle me-2"></i>Review System Guide</h6>
            <div class="row mb-3">
              <div class="col-md-6">
                <p class="mb-2 fw-semibold">Application Status Flow:</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                  <span class="badge bg-secondary">Submitted</span>
                  <span class="text-muted">→</span>
                  <span class="badge bg-success">Accepted</span>
                  <span class="text-muted">/</span>
                  <span class="badge bg-danger">Rejected</span>
                </div>
              </div>
              <div class="col-md-6">
                <p class="mb-2 fw-semibold">Lifecycle Status (Post-Selection):</p>
                <div class="d-flex flex-wrap gap-2">
                  <span class="badge bg-primary">Offer Sent</span>
                  <span class="text-muted">→</span>
                  <span class="badge bg-success">Joined</span>
                  <span class="text-muted">→</span>
                  <span class="badge bg-dark">Completed</span>
                  <span class="text-muted">/</span>
                  <span class="badge bg-warning text-dark">Discontinued</span>
                </div>
              </div>
            </div>
            <hr>
            <div class="row">
              <div class="col-md-6">
                <p class="mb-2 fw-semibold">Post Modes:</p>
                <ul class="list-unstyled mb-0">
                  <li><i class="bi bi-collection text-info me-2"></i><strong>Batch-wise:</strong> Applications grouped by quarterly batches (e.g., Q1-2025). No date restrictions.</li>
                  <li><i class="bi bi-calendar-range text-success me-2"></i><strong>Period-wise:</strong> Applications accepted only during specified start/end date period.</li>
                </ul>
              </div>
              <div class="col-md-6">
                <p class="mb-2 fw-semibold">Re-application Logic:</p>
                <p class="mb-0 text-muted small">
                  <i class="bi bi-shield-lock me-1"></i>
                  Once submitted, candidates <strong>cannot reapply</strong> to the same post until their application is <strong>rejected</strong> and admin enables "Allow Reapply".
                  <br>
                  <span class="badge bg-warning text-dark"><i class="bi bi-arrow-repeat"></i></span> indicator shows candidates who can reapply.
                </p>
              </div>
            </div>
          </div>
        </div>
      '),
    ];

    $build['page_close'] = [
      '#markup' => '</div>',
    ];

    return $build;
  }

  /**
   * Get custom CSS styles.
   */
  protected function getCustomStyles($gradient_start, $gradient_end) {
    return '
      .btn-purple { background: #6f42c1; border-color: #6f42c1; color: white; }
      .btn-purple:hover { background: #5a32a3; border-color: #5a32a3; color: white; }
      .text-purple { color: #6f42c1 !important; }
      .review-card { border-radius: 12px; border: none; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
      .stat-card { transition: transform 0.2s; }
      .stat-card:hover { transform: translateY(-3px); }
      .table-hover tbody tr:hover { background-color: #f8f9ff; }
      .form-control:focus, .form-select:focus { border-color: ' . $gradient_start . '; box-shadow: 0 0 0 0.2rem rgba(111, 66, 193, 0.15); }
      .badge { font-weight: 500; }
      .submission-row { cursor: pointer; }
      .header-gradient { background: linear-gradient(135deg, ' . $gradient_start . ' 0%, ' . $gradient_end . ' 100%); }
      .page-link.active, .active > .page-link { background-color: ' . $gradient_start . '; border-color: ' . $gradient_start . '; }
      .dropdown-menu { box-shadow: 0 4px 12px rgba(0,0,0,0.15); border: none; }
      
      /* Step Indicators */
      .filter-steps {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.25rem;
      }
      .step-indicator {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        transition: all 0.2s;
      }
      .step-indicator.text-success {
        background: #d1e7dd;
      }
      .step-indicator.text-primary.fw-bold {
        background: #cfe2ff;
      }
      
      /* Filter Steps Animation */
      .filter-step {
        transition: all 0.3s ease-in-out;
      }
      .filter-step.d-none {
        opacity: 0;
        height: 0;
        overflow: hidden;
        margin: 0 !important;
        padding: 0 !important;
      }
      
      /* Step Section Styling */
      .filter-step.step-2,
      .filter-step.step-3 {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 8px;
        margin-top: 0.5rem;
      }
      
      /* Searchable Select Styles */
      .searchable-select-wrapper {
        position: relative;
      }
      .searchable-select-wrapper .post-search-input {
        border-radius: 6px 6px 0 0;
        border-bottom: none;
        background: #f8f9fa;
      }
      .searchable-select-wrapper .post-search-input:focus {
        background: #fff;
        border-color: ' . $gradient_start . ';
      }
      .searchable-select-wrapper select {
        border-radius: 0 0 6px 6px;
        max-height: 200px;
        overflow-y: auto;
        border-top: 1px dashed #dee2e6;
      }
      .searchable-select-wrapper select option {
        padding: 8px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f0f0f0;
        color: #333;
        background: #fff;
      }
      .searchable-select-wrapper select option:hover {
        background: #e9ecef;
      }
      .searchable-select-wrapper select option:checked,
      .searchable-select-wrapper select option:focus,
      .searchable-select-wrapper select option:active {
        background: linear-gradient(135deg, ' . $gradient_start . ' 0%, ' . $gradient_end . ' 100%);
        color: white !important;
        -webkit-text-fill-color: white !important;
      }
      .searchable-select-wrapper select option.hidden-option {
        display: none;
      }
      
      /* Initial State Message */
      .initial-state-card {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      }
      
      /* Action buttons */
      .filter-actions {
        background: #f8f9fa;
        margin: 0 -1rem -1rem;
        padding: 1rem;
        border-radius: 0 0 12px 12px;
      }
    ';
  }

  /**
   * Get posts by type.
   */
  protected function getPostsByType($post_type) {
    $query = $this->database->select('avt_post_applying_config', 'p')
      ->fields('p', ['id', 'post_code', 'post_title', 'post_mode', 'batch_name', 'status', 'start_date', 'end_date', 'created_at'])
      ->condition('post_type', $post_type)
      ->orderBy('status', 'ASC') // Active first
      ->orderBy('post_title', 'ASC');
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get batches for a post type with submission counts.
   */
  protected function getBatches($post_type, $post_id = NULL) {
    $batches = [];
    
    // If a specific post is selected, check its mode
    if ($post_id) {
      $post = $this->database->select('avt_post_applying_config', 'p')
        ->fields('p', ['post_mode', 'batch_name', 'start_date', 'created_at'])
        ->condition('id', $post_id)
        ->execute()
        ->fetchAssoc();
      
      if ($post && $post['post_mode'] === 'batch') {
        // Generate quarterly batches from start_date (preferred) or created_at (fallback)
        $batch_start = !empty($post['start_date']) ? $post['start_date'] : $post['created_at'];
        $batches = $this->generateQuarterlyBatches($batch_start);
        return $batches;
      } elseif ($post && $post['batch_name']) {
        return [$post['batch_name']];
      }
      return [];
    }
    
    // Get all batch-mode posts for this type and generate quarters
    $batch_posts = $this->database->select('avt_post_applying_config', 'p')
      ->fields('p', ['id', 'start_date', 'created_at'])
      ->condition('p.post_type', $post_type)
      ->condition('p.post_mode', 'batch')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);
    
    $all_quarters = [];
    foreach ($batch_posts as $bp) {
      // Use start_date if available, otherwise fallback to created_at
      $batch_start = !empty($bp['start_date']) ? $bp['start_date'] : $bp['created_at'];
      $quarters = $this->generateQuarterlyBatches($batch_start);
      $all_quarters = array_merge($all_quarters, $quarters);
    }
    
    // Also get named batches from posts (for period mode or existing batches)
    $post_query = $this->database->select('avt_post_applying_config', 'p')
      ->fields('p', ['batch_name'])
      ->condition('p.post_type', $post_type)
      ->isNotNull('p.batch_name')
      ->condition('p.batch_name', '', '<>')
      ->groupBy('p.batch_name')
      ->orderBy('p.batch_name', 'DESC');
    
    $post_batches = $post_query->execute()->fetchCol();
    
    $all_batches = array_unique(array_merge($all_quarters, $post_batches));
    rsort($all_batches); // Most recent first
    
    return array_filter($all_batches);
  }

  /**
   * Get batch submission counts for a specific post.
   */
  protected function getBatchSubmissionCounts($post_id) {
    $counts = [];
    
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a', ['batch_name'])
      ->condition('post_config_id', $post_id)
      ->groupBy('batch_name');
    $query->addExpression('COUNT(*)', 'count');
    
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
      if (!empty($row['batch_name'])) {
        $counts[$row['batch_name']] = (int) $row['count'];
      }
    }
    
    return $counts;
  }
  
  /**
   * Generate quarterly batch names from a start date to now.
   */
  protected function generateQuarterlyBatches($start_timestamp) {
    $batches = [];
    
    // Determine start quarter
    $start_date = new \DateTime('@' . $start_timestamp);
    $start_date->setTimezone(new \DateTimeZone('Asia/Kolkata'));
    $start_year = (int) $start_date->format('Y');
    $start_month = (int) $start_date->format('n');
    $start_quarter = ceil($start_month / 3);
    
    // Current date
    $now = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
    $current_year = (int) $now->format('Y');
    $current_month = (int) $now->format('n');
    $current_quarter = ceil($current_month / 3);
    
    // Quarter to month range mapping
    $quarter_months = [
      1 => ['Jan', 'Feb', 'Mar'],
      2 => ['Apr', 'May', 'Jun'],
      3 => ['Jul', 'Aug', 'Sep'],
      4 => ['Oct', 'Nov', 'Dec'],
    ];
    
    // Generate all quarters from start to current
    for ($year = $start_year; $year <= $current_year; $year++) {
      $q_start = ($year == $start_year) ? $start_quarter : 1;
      $q_end = ($year == $current_year) ? $current_quarter : 4;
      
      for ($q = $q_start; $q <= $q_end; $q++) {
        $months = $quarter_months[$q];
        $batch_name = "Q{$q}-{$year} {$months[0]}-{$months[2]}";
        $batches[] = $batch_name;
      }
    }
    
    return array_reverse($batches); // Most recent first
  }

  /**
   * Get quarter name from a timestamp.
   *
   * @param int $timestamp
   *   Unix timestamp.
   *
   * @return string
   *   Quarter name like "Q4-2025 Oct-Dec".
   */
  protected function getQuarterFromTimestamp($timestamp) {
    $date = new \DateTime('@' . $timestamp);
    $date->setTimezone(new \DateTimeZone('Asia/Kolkata'));
    $year = (int) $date->format('Y');
    $month = (int) $date->format('n');
    $quarter = ceil($month / 3);
    
    // Must match the format in generateQuarterlyBatches
    $quarter_months = [
      1 => ['Jan', 'Feb', 'Mar'],
      2 => ['Apr', 'May', 'Jun'],
      3 => ['Jul', 'Aug', 'Sep'],
      4 => ['Oct', 'Nov', 'Dec'],
    ];
    
    $months = $quarter_months[$quarter];
    return "Q{$quarter}-{$year} {$months[0]}-{$months[2]}";
  }

  /**
   * Get date range from quarter string.
   *
   * @param string $quarter_str
   *   Quarter string like "Q4-2025 Oct-Dec".
   *
   * @return array|null
   *   Array with 'start' and 'end' timestamps, or null if invalid.
   */
  protected function getDateRangeFromQuarter($quarter_str) {
    // Parse "Q4-2025 Oct-Dec" format
    if (!preg_match('/Q(\d)-(\d{4})/', $quarter_str, $matches)) {
      return NULL;
    }
    
    $quarter = (int) $matches[1];
    $year = (int) $matches[2];
    
    $quarter_ranges = [
      1 => ['start' => '01-01', 'end' => '03-31'],
      2 => ['start' => '04-01', 'end' => '06-30'],
      3 => ['start' => '07-01', 'end' => '09-30'],
      4 => ['start' => '10-01', 'end' => '12-31'],
    ];
    
    if (!isset($quarter_ranges[$quarter])) {
      return NULL;
    }
    
    $range = $quarter_ranges[$quarter];
    return [
      'start' => strtotime("{$year}-{$range['start']}"),
      'end' => strtotime("{$year}-{$range['end']} 23:59:59"),
    ];
  }

  /**
   * Get application statistics.
   */
  protected function getApplicationStats($post_type, array $filters = []) {
    $stats = [
      'total' => 0,
      'submitted' => 0,
      'accepted' => 0,
      'rejected' => 0,
    ];

    // Check if filtering by quarter - convert to date range
    $batch_filter = $filters['batch_name'] ?? '';
    $quarter_date_range = NULL;
    if ($batch_filter && preg_match('/^Q\d-\d{4}/', $batch_filter)) {
      $quarter_date_range = $this->getDateRangeFromQuarter($batch_filter);
    }

    // Check if we have applications in tracking table
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->condition('p.post_type', $post_type);
    
    // Apply filters
    if (!empty($filters['post_id'])) {
      $query->condition('a.post_config_id', $filters['post_id']);
    }
    if (!empty($batch_filter)) {
      if ($quarter_date_range) {
        $query->condition('a.applied_at', $quarter_date_range['start'], '>=');
        $query->condition('a.applied_at', $quarter_date_range['end'], '<=');
      } else {
        $or_group = $query->orConditionGroup()
          ->condition('a.batch_name', $batch_filter)
          ->condition('p.batch_name', $batch_filter);
        $query->condition($or_group);
      }
    }
    if (!$quarter_date_range) {
      if (!empty($filters['date_from'])) {
        $query->condition('a.applied_at', strtotime($filters['date_from']), '>=');
      }
      if (!empty($filters['date_to'])) {
        $query->condition('a.applied_at', strtotime($filters['date_to'] . ' 23:59:59'), '<=');
      }
    }
    
    $query->addExpression('COUNT(*)', 'total');
    $total = (int) $query->execute()->fetchField();

    if ($total > 0) {
      $stats['total'] = $total;
      
      // By status
      foreach (['submitted', 'accepted', 'rejected'] as $status) {
        $query = $this->database->select('avt_post_candidate_applications', 'a');
        $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
        $query->condition('p.post_type', $post_type);
        $query->condition('a.application_status', $status);
        
        // Apply same filters
        if (!empty($filters['post_id'])) {
          $query->condition('a.post_config_id', $filters['post_id']);
        }
        if (!empty($batch_filter)) {
          if ($quarter_date_range) {
            $query->condition('a.applied_at', $quarter_date_range['start'], '>=');
            $query->condition('a.applied_at', $quarter_date_range['end'], '<=');
          } else {
            $or_group = $query->orConditionGroup()
              ->condition('a.batch_name', $batch_filter)
              ->condition('p.batch_name', $batch_filter);
            $query->condition($or_group);
          }
        }
        if (!$quarter_date_range) {
          if (!empty($filters['date_from'])) {
            $query->condition('a.applied_at', strtotime($filters['date_from']), '>=');
          }
          if (!empty($filters['date_to'])) {
            $query->condition('a.applied_at', strtotime($filters['date_to'] . ' 23:59:59'), '<=');
          }
        }
        
        $query->addExpression('COUNT(*)', 'count');
        $stats[$status] = (int) $query->execute()->fetchField();
      }
    }
    else {
      // Fall back to webform submissions
      $stats = $this->getWebformStats($post_type, $filters, $quarter_date_range);
    }

    return $stats;
  }

  /**
   * Get stats from webform submissions (fallback).
   */
  protected function getWebformStats($post_type, array $filters, $quarter_date_range = NULL) {
    $stats = [
      'total' => 0,
      'submitted' => 0,
      'accepted' => 0,
      'rejected' => 0,
    ];

    $webforms = $this->getWebformsByType($post_type);
    if (empty($webforms)) {
      return $stats;
    }
    
    $webform_ids = array_keys($webforms);
    
    $query = $this->database->select('webform_submission', 'ws')
      ->fields('ws', ['sid', 'created'])
      ->condition('webform_id', $webform_ids, 'IN');
    
    // Apply date filters
    if ($quarter_date_range) {
      $query->condition('created', $quarter_date_range['start'], '>=');
      $query->condition('created', $quarter_date_range['end'], '<=');
    } else {
      if (!empty($filters['date_from'])) {
        $query->condition('created', strtotime($filters['date_from']), '>=');
      }
      if (!empty($filters['date_to'])) {
        $query->condition('created', strtotime($filters['date_to'] . ' 23:59:59'), '<=');
      }
    }
    
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    $batch_filter = $filters['batch_name'] ?? '';
    
    foreach ($results as $row) {
      // If filtering by post, check submission data
      if (!empty($filters['post_id'])) {
        $submission = WebformSubmission::load($row['sid']);
        if ($submission) {
          $data = $submission->getData();
          $submission_post_id = $data['pdf_post_apply_for'] ?? $data['post_applying_for'] ?? NULL;
          if ($submission_post_id != $filters['post_id']) {
            continue;
          }
        }
      }
      
      // If filtering by batch (non-quarter), check post's batch_name
      if (!empty($batch_filter) && !$quarter_date_range) {
        $submission = WebformSubmission::load($row['sid']);
        if ($submission) {
          $data = $submission->getData();
          $submission_post_id = $data['pdf_post_apply_for'] ?? $data['post_applying_for'] ?? NULL;
          if ($submission_post_id) {
            $post_batch = $this->database->select('avt_post_applying_config', 'p')
              ->fields('p', ['batch_name'])
              ->condition('id', $submission_post_id)
              ->execute()
              ->fetchField();
            if ($post_batch !== $batch_filter) {
              continue;
            }
          }
        }
      }
      
      $stats['total']++;
      $stats['submitted']++;
    }
    
    return $stats;
  }

  /**
   * Get webforms by type.
   */
  protected function getWebformsByType($post_type) {
    $webforms = [];
    $all_webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($all_webforms as $webform) {
      $avt_settings = $webform->getThirdPartySetting('avt_opportunity', 'settings', []);
      $form_type = $avt_settings['form_type'] ?? 'other';
      
      if ($post_type === 'pdf' && $form_type === 'pdf') {
        $webforms[$webform->id()] = $webform->label();
      }
      elseif ($post_type === 'normal' && $form_type === 'normal') {
        $webforms[$webform->id()] = $webform->label();
      }
    }
    
    asort($webforms);
    return $webforms;
  }

  /**
   * Get applications.
   */
  protected function getApplications($post_type, array $filters, $page = 0, $limit = 25) {
    // First try to get from applications table
    $applications = $this->getApplicationsFromTable($post_type, $filters, $page, $limit);
    
    // If no applications in table, fall back to webform submissions
    if (empty($applications)) {
      $applications = $this->getApplicationsFromWebform($post_type, $filters, $page, $limit);
    }
    
    return $applications;
  }

  /**
   * Get applications from tracking table.
   */
  protected function getApplicationsFromTable($post_type, array $filters, $page, $limit) {
    // Check if filtering by quarter for batch-wise posts
    // If so, convert quarter to date range
    $batch_filter = $filters['batch_name'] ?? '';
    $quarter_date_range = NULL;
    if ($batch_filter && preg_match('/^Q\d-\d{4}/', $batch_filter)) {
      $quarter_date_range = $this->getDateRangeFromQuarter($batch_filter);
    }

    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->orderBy('a.applied_at', 'DESC');
    
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->addField('p', 'post_title');
    $query->addField('p', 'post_mode');
    $query->addField('p', 'post_code');
    $query->addField('p', 'batch_name', 'post_batch_name');
    $query->condition('p.post_type', $post_type);

    if (!empty($filters['post_id'])) {
      $query->condition('a.post_config_id', $filters['post_id']);
    }
    
    // Handle batch filtering
    if (!empty($batch_filter)) {
      if ($quarter_date_range) {
        // For quarterly batch filter, use date range filtering
        // This works for both batch-wise (calculated) and period-wise posts
        $query->condition('a.applied_at', $quarter_date_range['start'], '>=');
        $query->condition('a.applied_at', $quarter_date_range['end'], '<=');
      } else {
        // For non-quarter batch names (period mode), filter by stored batch_name
        $or_group = $query->orConditionGroup()
          ->condition('a.batch_name', $batch_filter)
          ->condition('p.batch_name', $batch_filter);
        $query->condition($or_group);
      }
    }
    
    if (!empty($filters['status'])) {
      $query->condition('a.application_status', $filters['status']);
    }
    if (!empty($filters['lifecycle'])) {
      $query->condition('a.lifecycle_status', $filters['lifecycle']);
    }
    
    // Apply date filters if not already set by quarter
    if (!$quarter_date_range) {
      if (!empty($filters['date_from'])) {
        $query->condition('a.applied_at', strtotime($filters['date_from']), '>=');
      }
      if (!empty($filters['date_to'])) {
        $query->condition('a.applied_at', strtotime($filters['date_to'] . ' 23:59:59'), '<=');
      }
    }

    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    $applications = [];

    foreach ($results as $row) {
      $candidate_name = 'Unknown';
      $candidate_email = 'N/A';
      
      // Try to get user info
      $user = User::load($row['candidate_uid']);
      if ($user) {
        $candidate_name = $user->getDisplayName();
        $candidate_email = $user->getEmail();
      }

      // Get more accurate info from webform submission
      if (!empty($row['submission_id'])) {
        $submission = WebformSubmission::load($row['submission_id']);
        if ($submission) {
          $data = $submission->getData();
          $candidate_name = WebformDataHelper::getName($data, $candidate_name);
          $candidate_email = WebformDataHelper::getEmail($data, $candidate_email);
        }
      }

      // Apply search filter
      if (!empty($filters['search'])) {
        $search = strtolower($filters['search']);
        $match = strpos(strtolower($candidate_name), $search) !== FALSE ||
                 strpos(strtolower($candidate_email), $search) !== FALSE ||
                 strpos((string) $row['id'], $search) !== FALSE ||
                 strpos((string) $row['submission_id'], $search) !== FALSE;
        if (!$match) {
          continue;
        }
      }

      // Determine batch name based on post mode
      $batch_name = '';
      if ($row['post_mode'] === 'batch') {
        // For batch-wise posts, calculate quarter from applied_at timestamp
        $batch_name = $this->getQuarterFromTimestamp($row['applied_at']);
      } else {
        // For period-wise posts, use stored batch_name or post_code
        $batch_name = $row['batch_name'] ?: $row['post_code'];
      }

      // Filter by batch_name if specified (for batch-wise posts with calculated quarters)
      if (!empty($filters['batch_name']) && $row['post_mode'] === 'batch') {
        if ($batch_name !== $filters['batch_name']) {
          continue;
        }
      }

      $applications[] = [
        'id' => $row['id'],
        'candidate_uid' => $row['candidate_uid'],
        'candidate_name' => $candidate_name,
        'candidate_email' => $candidate_email,
        'post_config_id' => $row['post_config_id'],
        'post_title' => $row['post_title'],
        'post_mode' => $row['post_mode'],
        'batch_name' => $batch_name,
        'submission_id' => $row['submission_id'],
        'webform_id' => $row['webform_id'],
        'application_status' => $row['application_status'],
        'lifecycle_status' => $row['lifecycle_status'],
        'can_reapply' => $row['can_reapply'],
        'applied_at' => $row['applied_at'],
      ];
    }

    return $applications;
  }

  /**
   * Get applications from webform submissions (fallback).
   */
  protected function getApplicationsFromWebform($post_type, array $filters, $page, $limit) {
    $webforms = $this->getWebformsByType($post_type);
    if (empty($webforms)) {
      return [];
    }
    
    $webform_ids = array_keys($webforms);

    // Check if filtering by quarter - convert to date range
    $batch_filter = $filters['batch_name'] ?? '';
    $quarter_date_range = NULL;
    if ($batch_filter && preg_match('/^Q\d-\d{4}/', $batch_filter)) {
      $quarter_date_range = $this->getDateRangeFromQuarter($batch_filter);
    }

    $query = $this->database->select('webform_submission', 'ws')
      ->fields('ws', ['sid', 'webform_id', 'uid', 'created', 'in_draft', 'locked'])
      ->condition('webform_id', $webform_ids, 'IN')
      ->orderBy('created', 'DESC');

    // Apply date filters - either from quarter or from manual date filter
    if ($quarter_date_range) {
      $query->condition('created', $quarter_date_range['start'], '>=');
      $query->condition('created', $quarter_date_range['end'], '<=');
    } else {
      if (!empty($filters['date_from'])) {
        $query->condition('created', strtotime($filters['date_from']), '>=');
      }
      if (!empty($filters['date_to'])) {
        $query->condition('created', strtotime($filters['date_to'] . ' 23:59:59'), '<=');
      }
    }

    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    $applications = [];
    $skipped = 0;

    foreach ($results as $row) {
      $submission = WebformSubmission::load($row['sid']);
      if (!$submission) {
        continue;
      }

      $data = $submission->getData();
      $webform = $submission->getWebform();
      
      $name = WebformDataHelper::getName($data, '');
      $email = WebformDataHelper::getEmail($data, '');
      
      // Get post info from submission data
      $submission_post_id = $data['pdf_post_apply_for'] ?? $data['post_applying_for'] ?? NULL;
      $post_title = $webform ? $webform->label() : 'Unknown Form';
      $post_mode = 'batch';
      $post_batch_name = '';
      $post_type_match = TRUE;
      
      if ($submission_post_id) {
        $post_query = $this->database->select('avt_post_applying_config', 'p')
          ->fields('p', ['post_title', 'post_mode', 'batch_name', 'post_type'])
          ->condition('id', $submission_post_id)
          ->execute()
          ->fetchAssoc();
        if ($post_query) {
          $post_title = $post_query['post_title'];
          $post_mode = $post_query['post_mode'];
          $post_batch_name = $post_query['batch_name'];
          // Check if post type matches
          $post_type_match = ($post_query['post_type'] === $post_type);
        }
      }

      // Skip if post type doesn't match
      if (!$post_type_match) {
        continue;
      }

      // Filter by post_id if specified
      if (!empty($filters['post_id']) && $submission_post_id != $filters['post_id']) {
        continue;
      }

      // Determine batch name based on post mode
      $batch_name = '';
      if ($post_mode === 'batch') {
        // For batch-wise posts, calculate quarter from submission date
        $batch_name = $this->getQuarterFromTimestamp($row['created']);
      } else {
        // For period-wise posts, use the post's batch name
        $batch_name = $post_batch_name;
      }

      // Filter by batch_name if specified
      if (!empty($filters['batch_name']) && $batch_name !== $filters['batch_name']) {
        continue;
      }

      // Determine status from webform state
      $status = 'submitted';

      // Apply search filter
      if (!empty($filters['search'])) {
        $search = strtolower($filters['search']);
        $match = strpos(strtolower($name), $search) !== FALSE ||
                 strpos(strtolower($email), $search) !== FALSE ||
                 strpos((string) $row['sid'], $search) !== FALSE;
        if (!$match) {
          continue;
        }
      }

      // Apply status filter
      if (!empty($filters['status']) && $status !== $filters['status']) {
        continue;
      }

      // Pagination logic (skip first N items, take limit items)
      if ($skipped < $page * $limit) {
        $skipped++;
        continue;
      }
      
      if (count($applications) >= $limit) {
        break;
      }

      $applications[] = [
        'id' => $row['sid'],
        'candidate_uid' => $row['uid'],
        'candidate_name' => $name ?: 'N/A',
        'candidate_email' => $email ?: 'N/A',
        'post_config_id' => $submission_post_id,
        'post_title' => $post_title,
        'post_mode' => $post_mode,
        'batch_name' => $batch_name,
        'submission_id' => $row['sid'],
        'webform_id' => $row['webform_id'],
        'application_status' => $status,
        'lifecycle_status' => 'waiting',
        'can_reapply' => 0,
        'applied_at' => $row['created'],
      ];
    }

    return $applications;
  }

  /**
   * Get applications count.
   */
  protected function getApplicationsCount($post_type, array $filters) {
    // Check if filtering by quarter - convert to date range
    $batch_filter = $filters['batch_name'] ?? '';
    $quarter_date_range = NULL;
    if ($batch_filter && preg_match('/^Q\d-\d{4}/', $batch_filter)) {
      $quarter_date_range = $this->getDateRangeFromQuarter($batch_filter);
    }

    // Query tracking table only - this is the source of truth
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->condition('p.post_type', $post_type);

    if (!empty($filters['post_id'])) {
      $query->condition('a.post_config_id', $filters['post_id']);
    }
    
    // Handle batch filtering
    if (!empty($batch_filter)) {
      if ($quarter_date_range) {
        // For quarterly batch filter, use date range
        $query->condition('a.applied_at', $quarter_date_range['start'], '>=');
        $query->condition('a.applied_at', $quarter_date_range['end'], '<=');
      } else {
        // For non-quarter batch names
        $or_group = $query->orConditionGroup()
          ->condition('a.batch_name', $batch_filter)
          ->condition('p.batch_name', $batch_filter);
        $query->condition($or_group);
      }
    }
    
    if (!empty($filters['status'])) {
      $query->condition('a.application_status', $filters['status']);
    }
    if (!empty($filters['lifecycle'])) {
      $query->condition('a.lifecycle_status', $filters['lifecycle']);
    }
    
    // Apply date filters if not already set by quarter
    if (!$quarter_date_range) {
      if (!empty($filters['date_from'])) {
        $query->condition('a.applied_at', strtotime($filters['date_from']), '>=');
      }
      if (!empty($filters['date_to'])) {
        $query->condition('a.applied_at', strtotime($filters['date_to'] . ' 23:59:59'), '<=');
      }
    }

    return (int) $query->countQuery()->execute()->fetchField();
  }

  /**
   * Get status badge HTML.
   */
  protected function getStatusBadge($status) {
    $badges = [
      'submitted' => '<span class="badge bg-secondary">Submitted</span>',
      'accepted' => '<span class="badge bg-success">Accepted</span>',
      'rejected' => '<span class="badge bg-danger">Rejected</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
  }

  /**
   * Get lifecycle badge HTML.
   */
  protected function getLifecycleBadge($status) {
    $badges = [
      'waiting' => '<span class="badge bg-warning text-dark">Waiting</span>',
      'offer_sent' => '<span class="badge bg-primary">Offer Sent</span>',
      'joined' => '<span class="badge bg-success">Joined</span>',
      'completed' => '<span class="badge bg-dark">Completed</span>',
      'discontinued' => '<span class="badge bg-danger">Discontinued</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-light text-dark border">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
  }

  /**
   * Export applications to CSV.
   */
  protected function exportSubmissions($post_type, array $filters) {
    $type_label = ($post_type === 'pdf') ? 'PDF' : 'General';
    $filename = strtolower($type_label) . '_applications_' . date('Y-m-d_His') . '.csv';

    $applications = $this->getApplications($post_type, $filters, 0, 10000);

    $csv_data = [];
    $csv_data[] = [
      'ID',
      'Submission ID',
      'Applicant Name',
      'Email',
      'Post',
      'Post Mode',
      'Batch/Period',
      'Application Status',
      'Lifecycle Status',
      'Can Reapply',
      'Applied Date',
    ];

    foreach ($applications as $app) {
      $csv_data[] = [
        $app['id'],
        $app['submission_id'],
        $app['candidate_name'],
        $app['candidate_email'],
        $app['post_title'],
        ucfirst($app['post_mode']),
        $app['batch_name'] ?: 'N/A',
        ucfirst(str_replace('_', ' ', $app['application_status'])),
        ucfirst(str_replace('_', ' ', $app['lifecycle_status'])),
        $app['can_reapply'] ? 'Yes' : 'No',
        date('Y-m-d H:i:s', $app['applied_at']),
      ];
    }

    $output = fopen('php://memory', 'w');
    foreach ($csv_data as $row) {
      fputcsv($output, $row);
    }
    fseek($output, 0);
    $csv_content = stream_get_contents($output);
    fclose($output);

    $response = new Response($csv_content);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

  /**
   * Update application status via AJAX.
   */
  public function updateApplicationStatus(Request $request) {
    $data = json_decode($request->getContent(), TRUE);
    
    if (empty($data['app_id']) || empty($data['status'])) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Invalid request data',
      ]);
    }

    try {
      $app = $this->database->select('avt_post_candidate_applications', 'a')
        ->fields('a')
        ->condition('id', $data['app_id'])
        ->execute()
        ->fetchAssoc();

      if ($app) {
        $update = ['application_status' => $data['status']];
        
        if ($data['status'] === 'rejected' && !empty($data['allow_reapply'])) {
          $update['can_reapply'] = 1;
        }

        $this->database->update('avt_post_candidate_applications')
          ->fields($update)
          ->condition('id', $data['app_id'])
          ->execute();

        // Log status change
        if (method_exists($this->lifecycleService, 'logStatusChange')) {
          $this->lifecycleService->logStatusChange(
            $data['app_id'],
            $app['submission_id'],
            'application_status',
            $app['application_status'],
            $data['status'],
            $data['comment'] ?? ''
          );
        }
      }

      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Status updated successfully',
      ]);
    }
    catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Bulk update application status.
   */
  public function bulkUpdateStatus(Request $request) {
    $data = json_decode($request->getContent(), TRUE);
    
    if (empty($data['ids']) || empty($data['status'])) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Invalid request data',
      ]);
    }

    try {
      $updated = 0;
      foreach ($data['ids'] as $app_id) {
        $result = $this->database->update('avt_post_candidate_applications')
          ->fields(['application_status' => $data['status']])
          ->condition('id', $app_id)
          ->execute();
        
        if ($result) {
          $updated++;
        }
      }

      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Updated ' . $updated . ' application(s)',
      ]);
    }
    catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Allow reapplication for a candidate.
   */
  public function allowReapply(Request $request) {
    $data = json_decode($request->getContent(), TRUE);
    
    if (empty($data['app_id'])) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Invalid request data',
      ]);
    }

    try {
      $this->database->update('avt_post_candidate_applications')
        ->fields(['can_reapply' => 1])
        ->condition('id', $data['app_id'])
        ->execute();

      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Candidate can now reapply',
      ]);
    }
    catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * View submission details (legacy redirect).
   */
  public function viewSubmission($application_id) {
    // Try to get from application table first to determine post type
    $app = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a', ['submission_id', 'webform_id', 'post_config_id'])
      ->condition('id', $application_id)
      ->execute()
      ->fetchAssoc();

    if ($app) {
      // Get post type
      $post_type = $this->database->select('avt_post_applying_config', 'p')
        ->fields('p', ['post_type'])
        ->condition('id', $app['post_config_id'])
        ->execute()
        ->fetchField();
      
      $route = ($post_type === 'pdf') 
        ? 'avt_opportunity.pdf_submission_view' 
        : 'avt_opportunity.general_submission_view';
      
      return $this->redirect($route, ['application_id' => $application_id]);
    }

    // Fallback - show error
    $this->messenger()->addError($this->t('Submission not found.'));
    return $this->redirect('avt_opportunity.pdf_submissions_review');
  }

  /**
   * Open a general Webform submission in the tracked review workflow.
   */
  public function reviewGeneralSubmission($submission_id, Request $request) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return $this->redirect('avt_opportunity.general_submissions_review');
    }

    $tracking_id = $this->database->select('avt_post_candidate_applications', 'app')
      ->fields('app', ['id'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchField();

    if (!$tracking_id) {
      $tracking_id = $this->autoCreateTrackingRecord($submission, 'normal');
    }

    if (!$tracking_id) {
      $this->messenger()->addError($this->t('The submission could not be added to the review workflow.'));
      return $this->redirect('avt_opportunity.general_submissions_review');
    }

    $options = [];
    if ($request->query->has('back_filters')) {
      $options['query']['back_filters'] = $request->query->get('back_filters');
    }

    return $this->redirect('avt_opportunity.general_submission_view', [
      'application_id' => $tracking_id,
    ], $options);
  }

  /**
   * View submission detail page.
   */
  public function viewSubmissionDetail($application_id, $post_type = 'pdf') {
    // First try to get from application tracking table
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('a.id', $application_id);
    
    // General forms intentionally have no post config, so this must remain a
    // left join. An inner join made valid tracked submissions disappear.
    $query->leftJoin('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->addField('p', 'post_title');
    $query->addField('p', 'post_code');
    $query->addField('p', 'post_mode');
    $query->addField('p', 'post_type');
    
    $app = $query->execute()->fetchAssoc();

    // If not found in tracking table, try to load as webform submission directly
    // and AUTO-CREATE the tracking record
    if (!$app) {
      $submission = WebformSubmission::load($application_id);
      
      if (!$submission) {
        $this->messenger()->addError($this->t('Application not found.'));
        $route = ($post_type === 'pdf') 
          ? 'avt_opportunity.pdf_submissions_review' 
          : 'avt_opportunity.general_submissions_review';
        return $this->redirect($route);
      }
      
      // Auto-create tracking record for this submission
      $tracking_id = $this->autoCreateTrackingRecord($submission, $post_type);
      
      if ($tracking_id) {
        // Redirect to the newly tracked application
        $route = ($post_type === 'pdf') 
          ? 'avt_opportunity.pdf_submission_view' 
          : 'avt_opportunity.general_submission_view';
        return $this->redirect($route, ['application_id' => $tracking_id]);
      }
      
      // If tracking creation failed, build app data from submission for display
      $data = $submission->getData();
      $webform = $submission->getWebform();
      $submission_post_id = $data['pdf_post_apply_for'] ?? $data['post_applying_for'] ?? NULL;
      
      // Get post info
      $post_info = NULL;
      if ($submission_post_id) {
        $post_info = $this->database->select('avt_post_applying_config', 'p')
          ->fields('p', ['post_title', 'post_code', 'post_mode', 'post_type', 'batch_name'])
          ->condition('id', $submission_post_id)
          ->execute()
          ->fetchAssoc();
      }
      
      $app = [
        'id' => NULL, // No tracking ID
        'submission_id' => $application_id,
        'candidate_uid' => $submission->getOwnerId(),
        'post_config_id' => $submission_post_id,
        'post_title' => $post_info['post_title'] ?? ($webform ? $webform->label() : 'Unknown'),
        'post_code' => $post_info['post_code'] ?? '',
        'post_mode' => $post_info['post_mode'] ?? 'batch',
        'post_type' => $post_info['post_type'] ?? $post_type,
        'batch_name' => $post_info['batch_name'] ?? $this->getQuarterFromTimestamp($submission->getCreatedTime()),
        'application_status' => 'submitted',
        'lifecycle_status' => NULL,
        'can_reapply' => 0,
        'applied_at' => $submission->getCreatedTime(),
        'admin_notes' => '',
        'webform_id' => $webform ? $webform->id() : '',
      ];
    }

    // Get submission data
    $submission = isset($submission) ? $submission : WebformSubmission::load($app['submission_id']);
    if (!$submission) {
      $this->messenger()->addError($this->t('Submission data not found.'));
      return $this->redirect('avt_opportunity.pdf_submissions_review');
    }

    // Get candidate details
    $candidate = User::load($app['candidate_uid']);
    $candidate_name = $candidate ? $candidate->getDisplayName() : 'Unknown';
    $candidate_email = $candidate ? $candidate->getEmail() : 'Unknown';

    // Get webform data
    $webform = $submission->getWebform();
    $data = $submission->getData();
    $elements = $webform->getElementsDecodedAndFlattened();

    // Prefer candidate-entered identity over an administrator account name.
    $candidate_name = WebformDataHelper::getName($data, $candidate_name);
    $candidate_email = WebformDataHelper::getEmail($data, $candidate_email);
    $app['post_title'] = $app['post_title'] ?: $webform->label();
    $app['post_type'] = $app['post_type'] ?: $post_type;

    // Get status history
    $history = $this->getStatusHistory($application_id);

    // Prepare UI colors
    $is_pdf = ($app['post_type'] === 'pdf');
    $gradient_start = $is_pdf ? '#6f42c1' : '#0d6efd';
    $gradient_end = $is_pdf ? '#330867' : '#0a58ca';
    $type_label = $is_pdf ? 'PDF' : 'General';
    
    // Build back URL with preserved filters
    $base_back_url = $is_pdf ? '/opportunity-admin/submissions/pdf' : '/opportunity-admin/submissions/general';
    $back_filters = $this->requestStack->getCurrentRequest()->query->get('back_filters', '');
    $back_url = $back_filters ? $base_back_url . '?' . urldecode($back_filters) : $base_back_url;

    $build = [];

    // Attach library
    $build['#attached']['library'][] = 'avt_opportunity/admin-styles';

    // Custom styles
    $build['styles'] = [
      '#markup' => Markup::create('<style>
        .btn-purple { background: #6f42c1; border-color: #6f42c1; color: white; }
        .btn-purple:hover { background: #5a32a3; border-color: #5a32a3; color: white; }
        .detail-card { border-radius: 12px; border: none; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
        .header-gradient { background: linear-gradient(135deg, ' . $gradient_start . ' 0%, ' . $gradient_end . ' 100%); }
        .field-label { font-weight: 600; color: #6c757d; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .field-value { color: #2d3748; }
        .section-title { border-bottom: 2px solid ' . $gradient_start . '; padding-bottom: 8px; margin-bottom: 20px; }
        .timeline-item { position: relative; padding-left: 30px; padding-bottom: 20px; border-left: 2px solid #e2e8f0; }
        .timeline-item:last-child { border-left: 0; padding-bottom: 0; }
        .timeline-dot { position: absolute; left: -8px; top: 0; width: 14px; height: 14px; border-radius: 50%; background: ' . $gradient_start . '; }
        .file-preview { max-width: 100%; border: 1px solid #dee2e6; border-radius: 8px; padding: 10px; background: #f8f9fa; }
        .status-action-btn { min-width: 120px; }
        .notes-textarea { min-height: 120px; }
      </style>'),
    ];

    $build['page_open'] = [
      '#markup' => '<div class="opportunity-review-shell">',
    ];

    // Get user role for display
    $detail_user = \Drupal::currentUser();
    $detail_user_roles = $detail_user->getRoles();
    $detail_role_display = 'User';
    $detail_role_icon = 'bi-person';
    if (in_array('administrator', $detail_user_roles)) {
      $detail_role_display = 'Administrator';
      $detail_role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $detail_user_roles)) {
      $detail_role_display = 'Opportunity Admin';
      $detail_role_icon = 'bi-person-gear';
    }
    
    // Header
    $status_badge = $this->getStatusBadge($app['application_status']);
    $lifecycle_badge = ($app['application_status'] === 'accepted')
      ? $this->getLifecycleBadge($app['lifecycle_status'])
      : '';
    $header_id = $app['id'] ?: ('S' . $app['submission_id']);
    $reference_id = $data['application_reference_id'] ?? ('AVT-SUB-' . str_pad((string) $app['submission_id'], 6, '0', STR_PAD_LEFT));
    $edit_submission_url = Url::fromRoute('entity.webform_submission.edit_form', [
      'webform' => $webform->id(),
      'webform_submission' => $submission->id(),
    ])->toString();
    $export_pdf_url = Url::fromRoute('avt_opportunity.submission_export_pdf', [
      'submission_id' => $submission->id(),
    ])->toString();
    
    $build['header'] = [
      '#markup' => Markup::create('
        <div class="card detail-card mb-4">
          <div class="card-header header-gradient text-white py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div class="d-flex align-items-center gap-3">
                <a href="' . $back_url . '" class="btn btn-outline-light btn-sm">
                  <i class="bi bi-arrow-left"></i> Back
                </a>
                <div>
                  <h4 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>' . htmlspecialchars($reference_id) . '</h4>
                  <small class="opacity-75">Internal #' . $header_id . ' · Submitted on ' . date('F d, Y \\a\\t h:i A', $app['applied_at']) . '</small>
                </div>
              </div>
              <div class="text-end d-flex align-items-center gap-2 flex-wrap justify-content-end">
                <a href="' . htmlspecialchars($export_pdf_url) . '" class="btn btn-outline-light btn-sm">
                  <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
                </a>
                <a href="' . htmlspecialchars($edit_submission_url) . '" class="btn btn-light btn-sm">
                  <i class="bi bi-pencil me-1"></i>Edit submission
                </a>
                <span class="badge bg-light text-primary me-2">
                  <i class="bi ' . $detail_role_icon . '"></i> ' . $detail_role_display . '
                </span>
                ' . $status_badge . ' ' . $lifecycle_badge . '
              </div>
            </div>
          </div>
        </div>
      '),
    ];

    // Main content - two columns
    $build['main'] = [
      '#markup' => Markup::create('<div class="row">'),
    ];

    // Left column - Submission Data
    $submission_fields_html = $this->buildSubmissionFieldsHtml($data, $elements, $submission);
    
    $build['left_col'] = [
      '#markup' => Markup::create('
        <div class="col-lg-8">
          <div class="card detail-card mb-4">
            <div class="card-header bg-light">
              <h5 class="mb-0"><i class="bi bi-person-lines-fill me-2"></i>Submission Details</h5>
            </div>
            <div class="card-body">
              ' . $submission_fields_html . '
            </div>
          </div>
        </div>
      '),
    ];

    // Right column - Simple Review Form
    $tracking_id = $app['id'];
    $submission_id = $app['submission_id'];
    $current_status = $app['application_status'] ?? 'submitted';
    
    // Build simple status dropdown
    $status_options = [
      'submitted' => 'Submitted (Pending Review)',
      'accepted' => 'Accepted',
      'rejected' => 'Rejected',
    ];
    
    $status_select = '<select name="status_value" id="status-select" class="form-select form-select-lg mb-3">';
    foreach ($status_options as $value => $label) {
      $selected = ($current_status === $value) ? ' selected' : '';
      $status_select .= '<option value="' . $value . '"' . $selected . '>' . $label . '</option>';
    }
    $status_select .= '</select>';

    $build['right_col'] = [
      '#markup' => Markup::create('
        <div class="col-lg-4">
          <!-- Application Info -->
          <div class="card detail-card mb-4">
            <div class="card-header bg-light">
              <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Application Info</h6>
            </div>
            <div class="card-body">
              <div class="mb-2">
                <strong>' . htmlspecialchars($candidate_name) . '</strong><br>
                <small class="text-muted">' . htmlspecialchars($candidate_email) . '</small>
              </div>
              <hr class="my-2">
              <div class="small">
                <div><strong>Post:</strong> ' . htmlspecialchars($app['post_title']) . '</div>
                <div><strong>Batch:</strong> ' . htmlspecialchars($app['batch_name'] ?: 'N/A') . '</div>
                <div><strong>Applied:</strong> ' . date('d M Y, h:i A', $app['applied_at']) . '</div>
              </div>
            </div>
          </div>

          <!-- Review Form -->
          ' . $this->buildReviewFormCard($app, $tracking_id, $status_select) . '

          ' . $this->buildReferenceSection($submission, $app['id'], $app['submission_id']) . '

          <div class="card detail-card mt-4">
            <div class="card-header bg-light">
              <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Review History</h6>
            </div>
            <div class="card-body">' . $this->buildHistoryHtml($history) . '</div>
          </div>
        </div>
      '),
    ];

    $build['main_close'] = [
      '#markup' => Markup::create('</div>'),
    ];

    // Simple form submission script
    $build['scripts'] = [
      '#markup' => Markup::create('
        <script>
        document.addEventListener("DOMContentLoaded", function() {
          const form = document.getElementById("review-form");
          const statusSelect = document.getElementById("status-select");
          const comment = document.getElementById("comment");

          if (!form || !statusSelect) {
            return;
          }
          
          form.addEventListener("submit", function(e) {
            const status = statusSelect.value;
            
            if (status === "rejected") {
              if (!confirm("Are you sure you want to REJECT this application?")) {
                e.preventDefault();
                return false;
              }
            }
            
            if (status === "accepted") {
              if (!confirm("Are you sure you want to ACCEPT this application?")) {
                e.preventDefault();
                return false;
              }
            }
            
          });
          
          // Change card header color based on selection
          statusSelect.addEventListener("change", function() {
            comment.required = this.value === "rejected";
            const card = this.closest(".card");
            const header = card.querySelector(".card-header");
            header.classList.remove("bg-success", "bg-danger", "bg-warning", "text-white");
            
            if (this.value === "accepted") {
              header.classList.add("bg-success", "text-white");
            } else if (this.value === "rejected") {
              header.classList.add("bg-danger", "text-white");
            } else {
              header.classList.add("bg-warning");
            }
          });

          comment.required = statusSelect.value === "rejected";
        });
        </script>
      '),
    ];

    $build['page_close'] = [
      '#markup' => '</div>',
    ];

    return $build;
  }

  /**
   * Export a complete submission as a reference-numbered PDF.
   */
  public function exportSubmissionPdf($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      throw new NotFoundHttpException('Submission not found.');
    }

    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('a.submission_id', $submission_id)
      ->range(0, 1);
    $query->leftJoin('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->addField('p', 'post_title');
    $app = $query->execute()->fetchAssoc() ?: [];

    $webform = $submission->getWebform();
    $data = $submission->getData();
    $elements = $webform->getElementsDecodedAndFlattened();
    $owner = User::load($submission->getOwnerId());
    $candidate_name = WebformDataHelper::getName($data, $owner ? $owner->getDisplayName() : 'Unknown');
    $candidate_email = WebformDataHelper::getEmail($data, $owner ? $owner->getEmail() : 'Unknown');
    $reference_id = $data['application_reference_id'] ?? ('AVT-SUB-' . str_pad((string) $submission_id, 6, '0', STR_PAD_LEFT));
    $status = $app['application_status'] ?? ($data['opportunity_application_status'] ?? 'submitted');
    $post_title = $app['post_title'] ?? $webform->label();
    $batch_name = $app['batch_name'] ?? '';
    $applied_at = $app['applied_at'] ?? $submission->getCreatedTime();
    $history = !empty($app['id']) ? $this->getStatusHistory($app['id']) : [];

    $fields_html = $this->buildPdfSubmissionFieldsHtml($data, $elements, $submission);
    $history_html = '';
    foreach ($history as $item) {
      $history_html .= '<tr>'
        . '<td>' . date('d M Y, h:i A', $item['created_at']) . '</td>'
        . '<td>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $item['new_status']))) . '</td>'
        . '<td>' . htmlspecialchars($item['changed_by_name'] ?? 'System') . '</td>'
        . '<td>' . htmlspecialchars($item['comments'] ?: '—') . '</td>'
        . '</tr>';
    }
    if ($history_html === '') {
      $history_html = '<tr><td colspan="4" class="muted">No review activity recorded.</td></tr>';
    }

    $html = '<!doctype html><html><head><meta charset="UTF-8"><style>
      @page { margin: 22mm 14mm 20mm; }
      body { color: #172b4d; font-family: "DejaVu Sans", sans-serif; font-size: 10px; line-height: 1.45; }
      h1, h2 { margin: 0; }
      .header { background: #0b2948; color: #fff; padding: 18px 20px; border-radius: 8px; }
      .header h1 { font-size: 21px; }
      .header .ref { color: #8fd8f5; font-size: 12px; font-weight: bold; margin-top: 5px; }
      .status { display: inline-block; padding: 4px 9px; border-radius: 12px; background: #e8f1fa; color: #0b2948; font-weight: bold; text-transform: uppercase; }
      .summary { width: 100%; border-collapse: collapse; margin: 14px 0 18px; }
      .summary td { width: 50%; border: 1px solid #dce5ee; padding: 8px 10px; vertical-align: top; }
      .label { color: #60758a; display: block; font-size: 8px; font-weight: bold; letter-spacing: .4px; text-transform: uppercase; }
      .value { color: #172b4d; font-size: 10px; }
      .section-title { color: #0b2948; font-size: 14px; border-bottom: 2px solid #1d8dbb; padding-bottom: 5px; margin: 18px 0 9px; }
      .fields, .history { width: 100%; border-collapse: collapse; }
      .fields th, .fields td, .history th, .history td { border: 1px solid #dce5ee; padding: 7px 8px; text-align: left; vertical-align: top; }
      .fields th { width: 32%; color: #425b72; background: #f3f7fa; }
      .history th { background: #0b2948; color: #fff; }
      .muted { color: #718096; }
      .footer { position: fixed; bottom: -13mm; left: 0; right: 0; color: #718096; border-top: 1px solid #dce5ee; padding-top: 5px; text-align: center; font-size: 8px; }
    </style></head><body>
      <div class="header">
        <h1>Application Submission</h1>
        <div class="ref">Reference ID: ' . htmlspecialchars($reference_id) . '</div>
      </div>
      <table class="summary">
        <tr><td><span class="label">Candidate</span><span class="value">' . htmlspecialchars($candidate_name) . '</span></td>
            <td><span class="label">Email</span><span class="value">' . htmlspecialchars($candidate_email) . '</span></td></tr>
        <tr><td><span class="label">Application</span><span class="value">' . htmlspecialchars($post_title) . '</span></td>
            <td><span class="label">Submitted</span><span class="value">' . date('d M Y, h:i A', $applied_at) . '</span></td></tr>
        <tr><td><span class="label">Batch / Period</span><span class="value">' . htmlspecialchars($batch_name ?: 'N/A') . '</span></td>
            <td><span class="label">Review Status</span><span class="status">' . htmlspecialchars(str_replace('_', ' ', $status)) . '</span></td></tr>
      </table>
      <h2 class="section-title">Full Submission Details</h2>
      <table class="fields">' . $fields_html . '</table>
      <h2 class="section-title">Review History</h2>
      <table class="history"><thead><tr><th>Date</th><th>Status</th><th>Reviewed by</th><th>Comment</th></tr></thead><tbody>' . $history_html . '</tbody></table>
      <div class="footer">AVT Institute Opportunity Portal · ' . htmlspecialchars($reference_id) . ' · Generated ' . date('d M Y, h:i A') . '</div>
    </body></html>';

    $options = new Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', FALSE);
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $safe_reference = preg_replace('/[^A-Za-z0-9_-]+/', '-', $reference_id);
    $response = new Response($dompdf->output());
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $safe_reference . '.pdf"');
    $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
    return $response;
  }

  /**
   * Build simple, print-safe field rows for a submission PDF.
   */
  protected function buildPdfSubmissionFieldsHtml(array $data, array $elements, $submission) {
    $rows = '';
    $system_keys = ['application_reference_id', 'opportunity_application_status'];

    foreach ($elements as $key => $element) {
      $type = $element['#type'] ?? 'textfield';
      if (
        in_array($type, ['webform_actions', 'value', 'captcha', 'webform_wizard_page'], TRUE)
        || in_array($key, $system_keys, TRUE)
        || strpos($key, '_') === 0
      ) {
        continue;
      }
      if ($type === 'hidden') {
        continue;
      }

      $value = $data[$key] ?? NULL;
      if ($value === NULL || $value === '' || (is_array($value) && empty($value))) {
        continue;
      }

      $label = $element['#title'] ?? ucfirst(str_replace('_', ' ', $key));
      $formatted = $this->formatFieldValue($value, $type, $element, $submission, $key);
      $formatted = preg_replace('/<br\s*\/?\s*>|<\/p>|<\/div>|<\/tr>/i', "\n", $formatted);
      $formatted = preg_replace('/<\/(td|th)>/i', ' | ', $formatted);
      $plain = html_entity_decode(strip_tags($formatted), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $plain = preg_replace('/[ \t]+/', ' ', $plain);
      $plain = preg_replace('/\n\s*\n+/', "\n", trim($plain));

      $rows .= '<tr><th>' . htmlspecialchars($label) . '</th><td>' . nl2br(htmlspecialchars($plain)) . '</td></tr>';
    }

    return $rows ?: '<tr><td class="muted">No submitted field values were found.</td></tr>';
  }

  /**
   * Build submission fields HTML.
   */
  protected function buildSubmissionFieldsHtml($data, $elements, $submission) {
    $html = '<div class="row">';
    $col = 0;
    
    foreach ($elements as $key => $element) {
      $type = $element['#type'] ?? 'textfield';
      
      // Skip certain elements (but allow hidden fields with important data like _id, _category)
      if (in_array($type, ['webform_actions', 'value', 'captcha', 'webform_wizard_page'])) {
        continue;
      }
      // Skip hidden fields UNLESS they contain important reference data
      if ($type === 'hidden') {
        $key_lower = strtolower($key);
        if (strpos($key_lower, '_id') === false && 
            strpos($key_lower, 'category') === false && 
            strpos($key_lower, 'department') === false) {
          continue;
        }
      }
      if (strpos($key, '_') === 0) {
        continue; // Skip system elements
      }
      
      $value = $data[$key] ?? NULL;
      if ($value === NULL || $value === '' || (is_array($value) && empty($value))) {
        continue;
      }
      
      $label = $element['#title'] ?? ucfirst(str_replace('_', ' ', $key));
      
      $formatted_value = $this->formatFieldValue($value, $type, $element, $submission, $key);
      
      // Determine column width based on content
      $col_class = 'col-md-6';
      if ($type === 'textarea' || $type === 'webform_markup' || $type === 'processed_text' || strlen($formatted_value) > 200) {
        $col_class = 'col-12';
      }
      
      $html .= '
        <div class="' . $col_class . ' mb-3">
          <div class="submission-field">
            <div class="field-label">' . htmlspecialchars($label) . '</div>
            <div class="field-value">' . $formatted_value . '</div>
          </div>
        </div>
      ';
    }
    
    $html .= '</div>';
    return $html;
  }

  /**
   * Format field value based on type.
   */
  protected function formatFieldValue($value, $type, $element, $submission, $field_key = '') {
    if (is_array($value)) {
      // Handle multiple values
      if ($type === 'checkboxes' || $type === 'webform_checkboxes_other') {
        $options = $element['#options'] ?? [];
        $labels = [];
        foreach ($value as $v) {
          $labels[] = $options[$v] ?? $v;
        }
        return implode(', ', $labels);
      }
      if ($type === 'webform_document_file' || $type === 'managed_file') {
        $files = [];
        foreach ($value as $fid) {
          $file = \Drupal\file\Entity\File::load($fid);
          if ($file) {
            $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
            $files[] = '<a href="' . $url . '" target="_blank" class="btn btn-sm btn-outline-primary me-2 mb-1">
              <i class="bi bi-file-earmark-arrow-down me-1"></i>' . htmlspecialchars($file->getFilename()) . '
            </a>';
          }
        }
        return implode('', $files) ?: 'No files';
      }
      
      // Handle address composite field
      if ($type === 'webform_address') {
        return $this->formatAddressValue($value);
      }
      
      // Handle custom composite fields (array of arrays - multiple rows)
      if ($type === 'webform_custom_composite' || isset($value[0]) && is_array($value[0])) {
        return $this->formatCompositeTable($value, $element);
      }
      
      // Handle single composite (associative array with string keys)
      if ($this->isAssociativeArray($value)) {
        return $this->formatSingleComposite($value, $element);
      }
      
      // Simple array - list items
      $items = array_map('htmlspecialchars', $value);
      return implode(', ', $items);
    }
    
    // Handle file fields (single)
    if ($type === 'webform_document_file' || $type === 'managed_file') {
      $file = \Drupal\file\Entity\File::load($value);
      if ($file) {
        $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
        return '<a href="' . $url . '" target="_blank" class="btn btn-sm btn-outline-primary">
          <i class="bi bi-file-earmark-arrow-down me-1"></i>' . htmlspecialchars($file->getFilename()) . '
        </a>';
      }
      return 'File not found';
    }
    
    // Handle select fields - use service for term/user resolution
    if ($type === 'select' || $type === 'radios' || $type === 'webform_select_other') {
      $options = $element['#options'] ?? [];
      
      // If options is a string (custom options source like 'avt_departments'), 
      // the value is likely a term ID - use service to resolve
      if (is_string($options) && is_numeric($value)) {
        return $this->submissionDetailsService->formatFieldValueHtml($value, $field_key);
      }
      
      // If value is numeric and not found in options, try service
      if (is_numeric($value) && is_array($options) && !isset($options[$value])) {
        return $this->submissionDetailsService->formatFieldValueHtml($value, $field_key);
      }
      
      return htmlspecialchars($options[$value] ?? $value);
    }
    
    // Handle date fields
    if ($type === 'date') {
      try {
        $date = new \DateTime($value);
        return $date->format('F d, Y');
      } catch (\Exception $e) {
        return htmlspecialchars($value);
      }
    }
    
    // Handle entity reference (user/term) - use service
    if ($type === 'entity_autocomplete' || $type === 'webform_entity_select' || $type === 'webform_term_select') {
      $target_type = $element['#target_type'] ?? '';
      if ($target_type === 'user') {
        return htmlspecialchars($this->submissionDetailsService->getUserName($value));
      }
      if ($target_type === 'taxonomy_term') {
        $term_data = $this->submissionDetailsService->getTermWithUrl($value);
        if ($term_data['url']) {
          return '<a href="' . $term_data['url'] . '" target="_blank">' . htmlspecialchars($term_data['name']) . '</a>';
        }
        return htmlspecialchars($term_data['name']);
      }
    }
    
    // Try to detect if numeric value needs resolution - use service
    if (is_numeric($value) && $value > 0) {
      $key = $field_key ?: ($element['#webform_key'] ?? '');
      if (!empty($key)) {
        $formatted = $this->submissionDetailsService->formatFieldValueHtml($value, $key);
        // Only return if it was actually resolved (not just the number)
        if ($formatted !== htmlspecialchars($value)) {
          return $formatted;
        }
      }
    }
    
    // Handle textarea/long text
    if ($type === 'textarea' || $type === 'webform_html_editor') {
      return '<div class="p-2 bg-light rounded">' . nl2br(htmlspecialchars($value)) . '</div>';
    }
    
    // Handle email
    if ($type === 'email' || $type === 'webform_email_confirm') {
      return '<a href="mailto:' . htmlspecialchars($value) . '">' . htmlspecialchars($value) . '</a>';
    }
    
    // Handle URL/link
    if ($type === 'url' || $type === 'webform_link') {
      return '<a href="' . htmlspecialchars($value) . '" target="_blank">' . htmlspecialchars($value) . '</a>';
    }
    
    // Default
    return htmlspecialchars($value);
  }

  /**
   * Check if an array is associative (has string keys).
   */
  protected function isAssociativeArray($arr) {
    if (!is_array($arr) || empty($arr)) {
      return false;
    }
    return array_keys($arr) !== range(0, count($arr) - 1);
  }

  /**
   * Format address composite field value.
   */
  protected function formatAddressValue($value) {
    $parts = [];
    
    // Build address parts in logical order
    if (!empty($value['address'])) {
      $parts[] = htmlspecialchars($value['address']);
    }
    if (!empty($value['address_2'])) {
      $parts[] = htmlspecialchars($value['address_2']);
    }
    if (!empty($value['city'])) {
      $parts[] = htmlspecialchars($value['city']);
    }
    if (!empty($value['state_province'])) {
      $parts[] = htmlspecialchars($value['state_province']);
    }
    if (!empty($value['postal_code'])) {
      $parts[] = 'PIN: ' . htmlspecialchars($value['postal_code']);
    }
    if (!empty($value['country'])) {
      $parts[] = htmlspecialchars($value['country']);
    }
    
    if (empty($parts)) {
      return '<span class="text-muted">Not provided</span>';
    }
    
    return '<div class="p-2 bg-light rounded">' . implode('<br>', $parts) . '</div>';
  }

  /**
   * Format a single composite (key-value pairs).
   */
  protected function formatSingleComposite($value, $element) {
    $html = '<div class="p-2 bg-light rounded small">';
    foreach ($value as $key => $val) {
      if ($val === '' || $val === null) {
        continue;
      }
      $label = $this->formatFieldKey($key);
      $formatted_val = is_array($val) ? implode(', ', $val) : htmlspecialchars($val);
      $html .= '<div><strong>' . $label . ':</strong> ' . $formatted_val . '</div>';
    }
    $html .= '</div>';
    return $html;
  }

  /**
   * Format composite field as a table (multiple rows).
   */
  protected function formatCompositeTable($values, $element) {
    if (empty($values)) {
      return '<span class="text-muted">No data</span>';
    }
    
    // Get headers from first row
    $first_row = reset($values);
    if (!is_array($first_row)) {
      return htmlspecialchars(json_encode($values));
    }
    
    $headers = array_keys($first_row);
    
    $html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">';
    
    // Table header - use fw-semibold for visible headers
    $html .= '<thead class="table-light"><tr>';
    foreach ($headers as $header) {
      $html .= '<th class="fw-semibold text-dark" style="font-size: 0.85rem;">' . $this->formatFieldKey($header) . '</th>';
    }
    $html .= '</tr></thead>';
    
    // Table body
    $html .= '<tbody>';
    foreach ($values as $row) {
      $html .= '<tr>';
      foreach ($headers as $header) {
        $cell_value = $row[$header] ?? '';
        
        // Format special values
        if ($header === 'email' && !empty($cell_value)) {
          $cell_value = '<a href="mailto:' . htmlspecialchars($cell_value) . '">' . htmlspecialchars($cell_value) . '</a>';
        } elseif ($header === 'date' && !empty($cell_value)) {
          try {
            $date = new \DateTime($cell_value);
            $cell_value = $date->format('d M Y');
          } catch (\Exception $e) {
            $cell_value = htmlspecialchars($cell_value);
          }
        } elseif (is_array($cell_value)) {
          $cell_value = htmlspecialchars(implode(', ', $cell_value));
        } else {
          // Clean up multi-line text (like address)
          $cell_value = nl2br(htmlspecialchars($cell_value));
        }
        
        $html .= '<td class="small">' . $cell_value . '</td>';
      }
      $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';
    
    return $html;
  }

  /**
   * Format a field key to a readable label.
   */
  protected function formatFieldKey($key) {
    // Convert snake_case to Title Case
    $label = str_replace(['_', '-'], ' ', $key);
    return ucwords($label);
  }

  /**
   * Build action buttons for status changes.
   */
  protected function buildActionButtons($app) {
    $current_app_status = $app['application_status'] ?? 'submitted';
    $current_lifecycle = $app['lifecycle_status'] ?? '';
    
    $buttons = [
      'application' => '',
      'lifecycle' => '',
    ];
    
    // Application status buttons
    $app_statuses = [
      'submitted' => ['label' => 'Submitted', 'class' => 'btn-secondary', 'icon' => 'bi-hourglass'],
      'accepted' => ['label' => 'Accept', 'class' => 'btn-success', 'icon' => 'bi-check-circle'],
      'rejected' => ['label' => 'Reject', 'class' => 'btn-danger', 'icon' => 'bi-x-circle'],
    ];
    
    foreach ($app_statuses as $status => $info) {
      $active = ($current_app_status === $status) ? ' active' : '';
      $disabled = ($current_app_status === $status) ? ' disabled' : '';
      $buttons['application'] .= '
        <button type="button" class="btn ' . $info['class'] . ' status-action-btn status-btn' . $active . '"
                data-status-type="application" data-status="' . $status . '"' . $disabled . '>
          <i class="bi ' . $info['icon'] . ' me-1"></i> ' . $info['label'] . '
        </button>
      ';
    }
    
    // Lifecycle status buttons (only if accepted)
    if ($current_app_status === 'accepted') {
      $lifecycle_statuses = [
        'offer_sent' => ['label' => 'Offer Sent', 'class' => 'btn-primary', 'icon' => 'bi-envelope'],
        'joined' => ['label' => 'Joined', 'class' => 'btn-success', 'icon' => 'bi-person-check'],
        'completed' => ['label' => 'Completed', 'class' => 'btn-dark', 'icon' => 'bi-trophy'],
        'discontinued' => ['label' => 'Discontinued', 'class' => 'btn-warning', 'icon' => 'bi-x-octagon'],
      ];
      
      foreach ($lifecycle_statuses as $status => $info) {
        $active = ($current_lifecycle === $status) ? ' active' : '';
        $disabled = ($current_lifecycle === $status) ? ' disabled' : '';
        $buttons['lifecycle'] .= '
          <button type="button" class="btn ' . $info['class'] . ' status-action-btn status-btn' . $active . '"
                  data-status-type="lifecycle" data-status="' . $status . '"' . $disabled . '>
            <i class="bi ' . $info['icon'] . ' me-1"></i> ' . $info['label'] . '
          </button>
        ';
      }
    }
    
    return $buttons;
  }

  /**
   * Get status history for application.
   */
  protected function getStatusHistory($application_id) {
    // Check if table exists
    $schema = $this->database->schema();
    if (!$schema->tableExists('avt_opportunity_status_history')) {
      return [];
    }
    
    $query = $this->database->select('avt_opportunity_status_history', 'h')
      ->fields('h')
      ->condition('application_id', $application_id)
      ->orderBy('created_at', 'DESC');
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Build history HTML.
   */
  protected function buildHistoryHtml($history) {
    if (empty($history)) {
      return '<p class="text-muted text-center mb-0"><i class="bi bi-clock me-1"></i>No activity recorded yet.</p>';
    }
    
    $html = '<div class="timeline">';
    
    foreach ($history as $item) {
      $type_label = ($item['status_type'] === 'application_status') ? 'Application' : 'Lifecycle';
      $badge_class = $this->getStatusBadgeClass($item['new_status']);
      
      $html .= '
        <div class="timeline-item">
          <div class="timeline-dot"></div>
          <div class="small text-muted mb-1">' . date('M d, Y h:i A', $item['created_at']) . '</div>
          <div class="mb-1">
            <strong>' . $type_label . ':</strong> 
            <span class="badge ' . $badge_class . '">' . ucfirst(str_replace('_', ' ', $item['new_status'])) . '</span>
          </div>
          <div class="small text-muted">
            By: ' . htmlspecialchars($item['changed_by_name'] ?? 'System') . '
          </div>
          ' . ($item['comments'] ? '<div class="small mt-1 text-secondary"><i class="bi bi-chat-left-text me-1"></i>' . htmlspecialchars($item['comments']) . '</div>' : '') . '
        </div>
      ';
    }
    
    $html .= '</div>';
    return $html;
  }

  /**
   * Get badge class for status.
   */
  protected function getStatusBadgeClass($status) {
    $classes = [
      'submitted' => 'bg-secondary',
      'accepted' => 'bg-success',
      'rejected' => 'bg-danger',
      'offer_sent' => 'bg-primary',
      'joined' => 'bg-success',
      'completed' => 'bg-dark',
      'discontinued' => 'bg-warning text-dark',
    ];
    return $classes[$status] ?? 'bg-secondary';
  }

  /**
   * Save admin notes.
   */
  public function saveNotes($application_id, Request $request) {
    try {
      $notes = $request->request->get('admin_notes', '');
      
      $this->database->update('avt_post_candidate_applications')
        ->fields(['admin_notes' => $notes])
        ->condition('id', $application_id)
        ->execute();
      
      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Notes saved successfully.',
      ]);
    }
    catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Update status from detail page.
   */
  public function updateStatus($application_id, Request $request) {
    try {
      $status_type = $request->request->get('status_type');
      $status_value = $request->request->get('status_value');
      $comment = $request->request->get('comment', '');

      $token = $request->request->get('review_token', '');
      if (!\Drupal::service('csrf_token')->validate($token, 'avt_opportunity.review.' . $application_id)) {
        throw new \Exception('The review form expired. Please reload the page and try again.');
      }

      $allowed_statuses = [
        'application' => ['submitted', 'accepted', 'rejected'],
        'lifecycle' => ['waiting', 'offer_sent', 'joined', 'completed', 'discontinued'],
      ];
      if (!isset($allowed_statuses[$status_type]) || !in_array($status_value, $allowed_statuses[$status_type], TRUE)) {
        throw new \Exception('Invalid review status.');
      }
      if ($status_type === 'application' && $status_value === 'rejected' && trim($comment) === '') {
        throw new \Exception('A rejection reason is required.');
      }
      
      // Get current application
      $app = $this->database->select('avt_post_candidate_applications', 'a')
        ->fields('a', ['application_status', 'lifecycle_status', 'submission_id', 'post_config_id'])
        ->condition('id', $application_id)
        ->execute()
        ->fetchAssoc();
      
      if (!$app) {
        throw new \Exception('Application not found.');
      }

      if (
        $status_type === 'application'
        && in_array($app['application_status'], ['accepted', 'rejected'], TRUE)
      ) {
        throw new \Exception('This application has already been reviewed. The decision is locked.');
      }
      
      $old_status = ($status_type === 'application') ? $app['application_status'] : $app['lifecycle_status'];
      
      // Update the appropriate status
      $fields = [];
      if ($status_type === 'application') {
        $fields['application_status'] = $status_value;
        // Accepted applications enter the offer queue; all other decisions
        // remain outside the lifecycle workflow.
        $fields['lifecycle_status'] = 'waiting';
        // Auto-enable reapply when rejected, disable for others
        if ($status_value === 'rejected') {
          $fields['can_reapply'] = 1;
        } else {
          $fields['can_reapply'] = 0;
        }
      } else {
        $fields['lifecycle_status'] = $status_value;
      }
      
      $this->database->update('avt_post_candidate_applications')
        ->fields($fields)
        ->condition('id', $application_id)
        ->execute();

      // Keep the decision with the Webform submission for exports and future
      // candidate-facing status displays as well as the tracking table.
      $submission = WebformSubmission::load($app['submission_id']);
      if ($submission) {
        $submission_data = $submission->getData();
        $submission_data['opportunity_application_status'] = $status_type === 'application'
          ? $status_value
          : $app['application_status'];
        $submission->setData($submission_data);
        $submission->save();
      }
      
      // Log to history
      $this->logStatusChange($application_id, $app['submission_id'], $status_type . '_status', $old_status, $status_value, $comment);
      
      // Get post type for redirect
      $post_type = $this->database->select('avt_post_applying_config', 'p')
        ->fields('p', ['post_type'])
        ->condition('id', $app['post_config_id'])
        ->execute()
        ->fetchField();

      if (!$post_type && $submission) {
        $settings = $submission->getWebform()->getThirdPartySetting('avt_opportunity', 'settings', []);
        $post_type = $settings['form_type'] ?? 'normal';
      }
      
      $this->messenger()->addStatus($this->t('Status updated successfully.'));
      
      $route = ($post_type === 'pdf') 
        ? 'avt_opportunity.pdf_submission_view' 
        : 'avt_opportunity.general_submission_view';
      
      return $this->redirect($route, ['application_id' => $application_id]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @message', ['@message' => $e->getMessage()]));
      return $this->redirect('avt_opportunity.general_submissions_review');
    }
  }

  /**
   * Auto-create tracking record for a webform submission.
   *
   * Called automatically when viewing an untracked submission.
   *
   * @param \Drupal\webform\Entity\WebformSubmission $submission
   *   The webform submission.
   * @param string $post_type
   *   The post type (pdf or normal).
   *
   * @return int|null
   *   The new tracking ID, or NULL on failure.
   */
  protected function autoCreateTrackingRecord($submission, $post_type) {
    try {
      $submission_id = $submission->id();
      
      // Check if already tracked
      $existing = $this->database->select('avt_post_candidate_applications', 'a')
        ->fields('a', ['id'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchField();
      
      if ($existing) {
        return $existing;
      }
      
      // Get submission data
      $data = $submission->getData();
      $webform = $submission->getWebform();
      
      // Get post config ID from submission
      $post_config_id = $data['pdf_post_apply_for'] ?? $data['post_applying_for'] ?? NULL;
      
      // Get post info if available
      $post_info = NULL;
      if ($post_config_id) {
        $post_info = $this->database->select('avt_post_applying_config', 'p')
          ->fields('p')
          ->condition('id', $post_config_id)
          ->execute()
          ->fetchAssoc();
      }
      
      // Calculate batch name based on post mode
      $batch_name = '';
      if ($post_info && $post_info['post_mode'] === 'batch') {
        $batch_name = $this->getQuarterFromTimestamp($submission->getCreatedTime());
      } elseif ($post_info) {
        $batch_name = $post_info['batch_name'] ?? '';
      } else {
        $batch_name = $this->getQuarterFromTimestamp($submission->getCreatedTime());
      }
      
      // Create tracking record
      $fields = [
        'candidate_uid' => $submission->getOwnerId(),
        'post_config_id' => $post_config_id ?: 0,
        'submission_id' => $submission_id,
        'webform_id' => $webform ? $webform->id() : '',
        'application_status' => 'submitted',
        'lifecycle_status' => 'waiting',
        'can_reapply' => 0,
        'batch_name' => $batch_name,
        'applied_at' => $submission->getCreatedTime(),
        'admin_notes' => '',
      ];
      
      // Get department and faculty if available
      if (isset($data['department'])) {
        $fields['department_tid'] = is_array($data['department']) ? reset($data['department']) : $data['department'];
      }
      if (isset($data['faculty_mentor']) || isset($data['faculty'])) {
        $fields['faculty_uid'] = $data['faculty_mentor'] ?? $data['faculty'];
      }
      
      $new_id = $this->database->insert('avt_post_candidate_applications')
        ->fields($fields)
        ->execute();
      
      // Log the tracking start
      $this->logStatusChange($new_id, $submission_id, 'application_status', NULL, 'submitted', 'Application auto-tracked on first view.');
      
      return $new_id;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_opportunity')->error('Auto-tracking failed: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Log status change to history table.
   */
  protected function logStatusChange($application_id, $submission_id, $status_type, $old_status, $new_status, $comment = '') {
    // Check if table exists
    $schema = $this->database->schema();
    if (!$schema->tableExists('avt_opportunity_status_history')) {
      return;
    }
    
    $current_user = \Drupal::currentUser();
    
    $this->database->insert('avt_opportunity_status_history')
      ->fields([
        'application_id' => $application_id,
        'submission_id' => $submission_id,
        'status_type' => $status_type,
        'old_status' => $old_status,
        'new_status' => $new_status,
        'changed_by_uid' => $current_user->id(),
        'changed_by_name' => $current_user->getDisplayName(),
        'comments' => $comment,
        'ip_address' => \Drupal::request()->getClientIp(),
        'created_at' => time(),
      ])
      ->execute();
  }

  /**
   * Start tracking a webform submission.
   *
   * Creates a record in avt_post_candidate_applications table for submissions
   * that are not yet being tracked.
   */
  public function startTracking($submission_id, Request $request) {
    try {
      $post_type = $request->request->get('post_type', 'pdf');
      
      // Load the submission
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        throw new \Exception('Submission not found.');
      }
      
      // Check if already tracked
      $existing = $this->database->select('avt_post_candidate_applications', 'a')
        ->fields('a', ['id'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchField();
      
      if ($existing) {
        $this->messenger()->addStatus($this->t('This submission is already being tracked.'));
        $route = ($post_type === 'pdf') 
          ? 'avt_opportunity.pdf_submission_view' 
          : 'avt_opportunity.general_submission_view';
        return $this->redirect($route, ['application_id' => $existing]);
      }
      
      // Get submission data
      $data = $submission->getData();
      $webform = $submission->getWebform();
      
      // Get post config ID from submission
      $post_config_id = $data['pdf_post_apply_for'] ?? $data['post_applying_for'] ?? NULL;
      
      // Get post info if available
      $post_info = NULL;
      if ($post_config_id) {
        $post_info = $this->database->select('avt_post_applying_config', 'p')
          ->fields('p')
          ->condition('id', $post_config_id)
          ->execute()
          ->fetchAssoc();
      }
      
      // Calculate batch name based on post mode
      $batch_name = '';
      if ($post_info && $post_info['post_mode'] === 'batch') {
        $batch_name = $this->getQuarterFromTimestamp($submission->getCreatedTime());
      } elseif ($post_info) {
        $batch_name = $post_info['batch_name'] ?? '';
      }
      
      // Create tracking record
      $fields = [
        'candidate_uid' => $submission->getOwnerId(),
        'post_config_id' => $post_config_id ?: 0,
        'submission_id' => $submission_id,
        'webform_id' => $webform ? $webform->id() : '',
        'application_status' => 'submitted',
        'lifecycle_status' => 'waiting',
        'can_reapply' => 0,
        'batch_name' => $batch_name,
        'applied_at' => $submission->getCreatedTime(),
        'admin_notes' => '',
      ];
      
      // Get department and faculty if available
      if (isset($data['department'])) {
        $fields['department_tid'] = is_array($data['department']) ? reset($data['department']) : $data['department'];
      }
      if (isset($data['faculty_mentor']) || isset($data['faculty'])) {
        $fields['faculty_uid'] = $data['faculty_mentor'] ?? $data['faculty'];
      }
      
      $new_id = $this->database->insert('avt_post_candidate_applications')
        ->fields($fields)
        ->execute();
      
      // Log the tracking start
      $this->logStatusChange($new_id, $submission_id, 'application_status', NULL, 'submitted', 'Application tracking started by admin.');
      
      $this->messenger()->addStatus($this->t('Application is now being tracked. You can manage its status.'));
      
      // Redirect to the tracked view
      $route = ($post_type === 'pdf') 
        ? 'avt_opportunity.pdf_submission_view' 
        : 'avt_opportunity.general_submission_view';
      
      return $this->redirect($route, ['application_id' => $new_id]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @message', ['@message' => $e->getMessage()]));
      return $this->redirect('avt_opportunity.pdf_submissions_review');
    }
  }

  /**
   * Build the review form card.
   *
   * @param array $app
   *   The application data.
   * @param int $tracking_id
   *   The tracking ID.
   * @param string $status_select
   *   The status select HTML.
   *
   * @return string
   *   The HTML for the review form card.
   */
  protected function buildReviewFormCard(array $app, $tracking_id, $status_select) {
    $current_status = $app['application_status'] ?? 'submitted';
    $lifecycle_status = $app['lifecycle_status'] ?? 'waiting';
    
    // A final review decision is immutable. Lifecycle progression also locks
    // the review form even if legacy data has a non-final application status.
    $locked_statuses = ['offer_sent', 'joined', 'completed', 'discontinued'];
    $is_final = in_array($current_status, ['accepted', 'rejected'], TRUE);
    $is_locked = $is_final || in_array($lifecycle_status, $locked_statuses, TRUE);
    
    // Header color based on status
    $header_class = 'bg-warning';
    if ($current_status === 'accepted') {
      $header_class = 'bg-success text-white';
    } elseif ($current_status === 'rejected') {
      $header_class = 'bg-danger text-white';
    }
    
    // If locked, show read-only view
    if ($is_locked) {
      $lifecycle_label = ucfirst(str_replace('_', ' ', $lifecycle_status));
      $lifecycle_url = Url::fromRoute('avt_opportunity.lifecycle_management')->toString();
      
      return '
        <div class="card detail-card">
          <div class="card-header ' . $header_class . '">
            <h6 class="mb-0"><i class="bi bi-lock me-2"></i>Review Application</h6>
          </div>
          <div class="card-body">
            <div class="alert alert-secondary mb-3">
              <i class="bi bi-info-circle me-2"></i>
              <strong>Review Locked</strong>
              <p class="mb-0 mt-2 small">
                ' . ($is_final
                  ? 'This application has been reviewed. The final decision cannot be changed.'
                  : 'This application has progressed in the lifecycle. The decision cannot be changed.') . '
              </p>
            </div>
            
            <div class="mb-3">
              <label class="form-label fw-bold">Current Decision</label>
              <div class="p-2 bg-light rounded">
                <span class="badge ' . ($current_status === 'accepted' ? 'bg-success' : 'bg-danger') . ' fs-6">
                  ' . ucfirst($current_status) . '
                </span>
              </div>
            </div>
            
            <div class="mb-3">
              <label class="form-label fw-bold">Lifecycle Status</label>
              <div class="p-2 bg-light rounded">
                <span class="badge bg-info fs-6">' . $lifecycle_label . '</span>
              </div>
            </div>
            
            <a href="' . $lifecycle_url . '" class="btn btn-outline-primary w-100">
              <i class="bi bi-arrow-right-circle me-2"></i>Go to Offer Management
            </a>
          </div>
        </div>';
    }
    
    $review_token = \Drupal::service('csrf_token')->get('avt_opportunity.review.' . $tracking_id);

    // Normal editable form
    return '
      <div class="card detail-card">
        <div class="card-header ' . $header_class . '">
          <h6 class="mb-0"><i class="bi bi-clipboard-check me-2"></i>Review Application</h6>
        </div>
        <div class="card-body">
          <form id="review-form" method="post" action="/opportunity-admin/submissions/' . $tracking_id . '/update-status">
            <input type="hidden" name="application_id" value="' . $tracking_id . '">
            <input type="hidden" name="review_token" value="' . htmlspecialchars($review_token) . '">
            <input type="hidden" name="status_type" value="application">
            
            <div class="mb-3">
              <label for="status-select" class="form-label fw-bold">Decision <span class="text-danger">*</span></label>
              ' . $status_select . '
            </div>
            
            <div class="mb-3">
              <label for="comment" class="form-label fw-bold">Review comment <small class="text-muted">(required when rejected)</small></label>
              <textarea class="form-control" id="comment" name="comment" rows="3" placeholder="Add remarks or explain the decision..."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary btn-lg w-100">
              <i class="bi bi-check2-circle me-2"></i>Submit Review
            </button>
          </form>
        </div>
      </div>';
  }

  /**
   * Build the reference approval section HTML.
   *
   * @param \Drupal\webform\Entity\WebformSubmission $submission
   *   The webform submission.
   * @param int|null $tracking_id
   *   The tracking ID from avt_post_candidate_applications.
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return string
   *   The HTML for the reference section.
   */
  protected function buildReferenceSection($submission, $tracking_id, $submission_id) {
    $webform = $submission->getWebform();
    
    // Check if reference system is enabled for this webform
    $reference_enabled = $webform->getThirdPartySetting('avt_opportunity', 'reference_enabled', FALSE);
    
    if (!$reference_enabled) {
      return '';  // Reference system not enabled for this form
    }
    
    // Get reference settings
    $settings = $this->referenceApprovalService->getReferenceSettings($webform->id());
    if (empty($settings['reference_field'])) {
      return '';  // No reference field configured
    }
    
    // Extract references from submission
    $references = $this->referenceApprovalService->extractReferencesFromSubmission($submission_id);
    
    if (empty($references)) {
      return '
        <div class="card detail-card mt-4">
          <div class="card-header bg-light">
            <h6 class="mb-0"><i class="bi bi-people me-2"></i>Reference Approvals</h6>
          </div>
          <div class="card-body text-center text-muted py-4">
            <i class="bi bi-info-circle fs-4 mb-2 d-block"></i>
            No reference information found in this submission.<br>
            <small>Field configured: <code>' . htmlspecialchars($settings['reference_field']) . '</code></small>
          </div>
        </div>
      ';
    }
    
    // Auto-create reference records if they don't exist
    $this->referenceApprovalService->createReferenceRecords($submission_id, $tracking_id);
    
    // Get existing approval records for this submission (after auto-creation)
    $approvals = $this->database->select('avt_opportunity_reference_approvals', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->orderBy('id', 'ASC')
      ->execute()
      ->fetchAll();
    
    // Build approvals map by email for quick lookup
    $approvals_map = [];
    foreach ($approvals as $approval) {
      $approvals_map[$approval->approver_email] = $approval;
    }
    
    // Build reference table
    $current_url = Url::fromRoute('<current>')->toString();
    $table_rows = '';
    $pending_count = 0;
    $approved_count = 0;
    $rejected_count = 0;
    $not_sent_count = 0;
    
    foreach ($references as $index => $ref) {
      $email = $ref['email'];
      $name = $ref['name'];
      
      $approval = $approvals_map[$email] ?? NULL;
      
      if ($approval) {
        $status = $approval->status;
        $email_sent = !empty($approval->email_sent_at);
        $email_count = $approval->email_sent_count ?? 0;
        
        // Status badge
        if ($status === 'approved') {
          $status_badge = '<span class="badge bg-success">✓ Approved</span>';
          $approved_count++;
        } elseif ($status === 'rejected') {
          $status_badge = '<span class="badge bg-danger">✗ Rejected</span>';
          $rejected_count++;
        } else {
          $status_badge = '<span class="badge bg-warning text-dark">⏳ Pending</span>';
          $pending_count++;
        }
        
        // Email status
        if ($email_sent) {
          $email_badge = '<span class="badge bg-info">Sent ' . $email_count . 'x</span>';
        } else {
          $email_badge = '<span class="badge bg-secondary">Not Sent</span>';
          $not_sent_count++;
        }
        
        // Action buttons
        $actions = '';
        if ($status === 'pending') {
          // Send/Resend email button
          $send_url = Url::fromRoute('avt_opportunity.reference_send_email', [
            'approval_id' => $approval->id,
          ], ['query' => ['destination' => $current_url]])->toString();
          
          $btn_label = $email_sent ? 'Resend' : 'Send';
          $btn_class = $email_sent ? 'btn-outline-secondary' : 'btn-outline-primary';
          $actions .= '<a href="' . $send_url . '" class="btn btn-sm ' . $btn_class . '" title="' . $btn_label . ' Email">
            <i class="bi bi-envelope"></i> ' . $btn_label . '
          </a>';
        } else {
          // View feedback
          if ($approval->comments) {
            $actions .= '<button type="button" class="btn btn-sm btn-outline-secondary" 
              data-bs-toggle="popover" data-bs-trigger="hover focus" 
              data-bs-title="Feedback" 
              data-bs-content="' . htmlspecialchars($approval->comments) . '">
              <i class="bi bi-chat-text"></i> View
            </button>';
          } else {
            $actions .= '<span class="text-muted small">No comments</span>';
          }
        }
        
        // Submitted timestamp
        $submitted_at = '';
        if ($approval->submitted_at) {
          $submitted_at = '<small class="text-muted d-block">' . date('d M Y', $approval->submitted_at) . '</small>';
        }
        
        $table_rows .= '
          <tr>
            <td><strong>' . htmlspecialchars($name) . '</strong><br><small class="text-muted">' . htmlspecialchars($email) . '</small></td>
            <td class="text-center">' . $email_badge . '</td>
            <td class="text-center">' . $status_badge . $submitted_at . '</td>
            <td class="text-end">' . $actions . '</td>
          </tr>
        ';
      }
    }
    
    // Summary badges
    $summary = '';
    if ($approved_count > 0) {
      $summary .= '<span class="badge bg-success me-1">' . $approved_count . ' Approved</span>';
    }
    if ($rejected_count > 0) {
      $summary .= '<span class="badge bg-danger me-1">' . $rejected_count . ' Rejected</span>';
    }
    if ($pending_count > 0) {
      $summary .= '<span class="badge bg-warning text-dark me-1">' . $pending_count . ' Pending</span>';
    }
    
    // Action buttons - Send All if there are unsent emails
    $action_buttons = '';
    if ($not_sent_count > 0) {
      $send_all_url = Url::fromRoute('avt_opportunity.reference_send_all', [
        'submission_id' => $submission_id,
      ], ['query' => ['destination' => $current_url]])->toString();
      
      $action_buttons .= '<a href="' . $send_all_url . '" class="btn btn-sm btn-primary">
        <i class="bi bi-send-fill me-1"></i>Send All (' . $not_sent_count . ')
      </a>';
    } elseif ($pending_count > 0) {
      // All emails sent, some still pending response
      $action_buttons .= '<span class="badge bg-info"><i class="bi bi-clock me-1"></i>Awaiting ' . $pending_count . ' response(s)</span>';
    }
    
    return '
      <div class="card detail-card mt-4">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
          <h6 class="mb-0"><i class="bi bi-people me-2"></i>Reference Approvals ' . $summary . '</h6>
          <div>' . $action_buttons . '</div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead class="table-light">
                <tr>
                  <th>Reference</th>
                  <th class="text-center">Email</th>
                  <th class="text-center">Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                ' . $table_rows . '
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <script>
        // Initialize Bootstrap popovers for feedback
        document.addEventListener("DOMContentLoaded", function() {
          var popoverTriggerList = [].slice.call(document.querySelectorAll(\'[data-bs-toggle="popover"]\'));
          popoverTriggerList.map(function (popoverTriggerEl) {
            return new bootstrap.Popover(popoverTriggerEl);
          });
        });
      </script>
    ';
  }

}
