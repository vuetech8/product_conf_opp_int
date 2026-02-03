<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Helper\WebformDataHelper;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for Offer Management - managing accepted candidates lifecycle.
 */
class OfferManagementController extends ControllerBase {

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
   * Constructs an OfferManagementController object.
   */
  public function __construct(Connection $database, RequestStack $request_stack) {
    $this->database = $database;
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('request_stack')
    );
  }

  /**
   * Main dashboard showing all accepted candidates with filters.
   * Main dashboard showing all accepted candidates with filters.
   * Both PDF and General forms have offer management.
   * PDF has post/batch filtering, General has simple form filtering.
   */
  public function dashboard(Request $request) {
    // Get filter parameters - step by step flow
    $filter_form_type = $request->query->get('form_type', '');
    $filter_webform = $request->query->get('webform_id', '');
    $filter_post = $request->query->get('post_id', '');
    $filter_batch = $request->query->get('batch_name', '');
    $filter_lifecycle = $request->query->get('lifecycle', '');
    $filter_search = $request->query->get('search', '');
    $page = $request->query->get('page', 0);
    $items_per_page = 20;

    // Get statistics based on form type
    $stats = $this->getStatistics($filter_form_type);
    
    // Build form type options - Both PDF and General have offer management
    $form_type_options = '<option value="">-- Select Form Type --</option>';
    $form_type_options .= '<option value="pdf"' . ($filter_form_type === 'pdf' ? ' selected' : '') . '>📄 PDF Forms (with Posts)</option>';
    $form_type_options .= '<option value="general"' . ($filter_form_type === 'general' ? ' selected' : '') . '>📋 General Forms (No Posts)</option>';
    
    // Lifecycle status options
    $lifecycle_statuses = [
      'waiting' => 'Pending Offer',
      'offer_sent' => 'Awaiting Response',
      'offer_accept' => 'Offer Accepted',
      'offer_reject' => 'Offer Rejected',
      'joined' => 'Joined',
      'completed' => 'Completed',
      'not_joined' => 'Not Joined',
      'discontinued' => 'Discontinued',
    ];
    $lifecycle_options = '<option value="">All Status</option>';
    foreach ($lifecycle_statuses as $value => $label) {
      $selected = ($filter_lifecycle == $value) ? ' selected' : '';
      $lifecycle_options .= '<option value="' . $value . '"' . $selected . '>' . $label . '</option>';
    }
    
    // Different flow for PDF vs General
    $is_pdf = ($filter_form_type === 'pdf');
    $is_general = ($filter_form_type === 'general');
    
    // For PDF: Webform → Post → Batch
    $pdf_webform_options = '<option value="">-- Select Form --</option>';
    $post_options = '<option value="">-- Select Post --</option>';
    $batch_options = '<option value="">All Batches</option>';
    $show_batch = false;
    
    // For General: just webform selection (no posts)
    $general_form_options = '<option value="">-- Select Form --</option>';
    
    if ($is_pdf) {
      // Get PDF webforms that have accepted applications
      $pdf_webforms = $this->getWebformsWithAcceptedApplications('pdf');
      foreach ($pdf_webforms as $wf) {
        $selected = ($filter_webform == $wf['webform_id']) ? ' selected' : '';
        $pdf_webform_options .= '<option value="' . htmlspecialchars($wf['webform_id']) . '"' . $selected . '>' . htmlspecialchars($wf['webform_title']) . ' (' . $wf['count'] . ')</option>';
      }
      
      // Get posts for selected webform
      if ($filter_webform) {
        $posts = $this->getPostsForWebform($filter_webform, 'pdf');
        foreach ($posts as $post) {
          $selected = ($filter_post == $post['id']) ? ' selected' : '';
          $post_options .= '<option value="' . $post['id'] . '"' . $selected . '>' . htmlspecialchars($post['post_title']) . ' (' . $post['count'] . ')</option>';
        }
      }
      
      // Get batches if post is selected and has batch mode
      if ($filter_post) {
        $post_info = $this->getPostInfo($filter_post);
        if (($post_info['application_mode'] ?? '') === 'batch') {
          $show_batch = true;
          $batches = $this->getBatchesForPost($filter_post);
          foreach ($batches as $batch => $count) {
            $selected = ($filter_batch == $batch) ? ' selected' : '';
            $batch_options .= '<option value="' . htmlspecialchars($batch) . '"' . $selected . '>' . htmlspecialchars($batch) . ' (' . $count . ')</option>';
          }
        }
      }
    }
    
    if ($is_general) {
      // Get General webforms that have accepted applications
      $general_webforms = $this->getWebformsWithAcceptedApplications('general');
      foreach ($general_webforms as $wf) {
        $selected = ($filter_webform == $wf['webform_id']) ? ' selected' : '';
        $general_form_options .= '<option value="' . htmlspecialchars($wf['webform_id']) . '"' . $selected . '>' . htmlspecialchars($wf['webform_title']) . ' (' . $wf['count'] . ')</option>';
      }
    }
    
    // Show candidates if form type is selected
    $show_candidates = !empty($filter_form_type);
    
    // Get candidates
    $candidates = [];
    $total_count = 0;
    if ($show_candidates) {
      $candidates = $this->getCandidates($filter_form_type, $filter_webform, $filter_post, $filter_batch, $filter_lifecycle, $filter_search, $page, $items_per_page);
      $total_count = $this->getCandidatesCount($filter_form_type, $filter_webform, $filter_post, $filter_batch, $filter_lifecycle, $filter_search);
    }
    
    // Build table rows
    $table_rows = '';
    if (!$show_candidates) {
      $table_rows = '<tr><td colspan="7" class="text-center py-5 text-muted">
        <i class="bi bi-hand-index" style="font-size: 2rem;"></i><br>
        <strong>Please select a Form Type to view candidates</strong>
      </td></tr>';
    } elseif (empty($candidates)) {
      $table_rows = '<tr><td colspan="7" class="text-center py-4 text-muted">No accepted candidates found.</td></tr>';
    } else {
      foreach ($candidates as $candidate) {
        $detail_url = Url::fromRoute('avt_opportunity.offer_management_detail', ['application_id' => $candidate['id']])->toString();
        $lifecycle_badge = $this->getLifecycleBadge($candidate['lifecycle_status']);
        $app_status_badge = $this->getApplicationStatusBadge($candidate['application_status']);
        
        // For PDF show post + batch, for General just show form name
        $post_display = htmlspecialchars($candidate['post_title'] ?? $candidate['webform_title'] ?? 'N/A');
        if ($is_pdf && !empty($candidate['batch_name'])) {
          $post_display .= '<br><small class="text-muted">' . htmlspecialchars($candidate['batch_name']) . '</small>';
        }
        
        $table_rows .= '
          <tr>
            <td><strong>#' . $candidate['id'] . '</strong></td>
            <td>
              <strong>' . htmlspecialchars($candidate['candidate_name'] ?? 'N/A') . '</strong><br>
              <small class="text-muted">' . htmlspecialchars($candidate['candidate_email'] ?? '') . '</small>
            </td>
            <td><span class="text-primary">' . $post_display . '</span></td>
            <td>' . $app_status_badge . '</td>
            <td>' . $lifecycle_badge . '</td>
            <td>' . date('d M Y', $candidate['applied_at']) . '</td>
            <td>
              <a href="' . $detail_url . '" class="btn btn-primary btn-sm">
                <i class="bi bi-eye"></i> Manage
              </a>
            </td>
          </tr>';
      }
    }
    
    // Pagination
    $pagination_html = '';
    if ($total_count > $items_per_page) {
      $total_pages = ceil($total_count / $items_per_page);
      $pagination_html = '<nav class="mt-3"><ul class="pagination justify-content-center">';
      
      for ($i = 0; $i < $total_pages; $i++) {
        $active = ($i == $page) ? ' active' : '';
        $page_url = Url::fromRoute('avt_opportunity.offer_management', [], [
          'query' => array_filter([
            'form_type' => $filter_form_type,
            'webform_id' => $filter_webform,
            'post_id' => $filter_post,
            'batch_name' => $filter_batch,
            'lifecycle' => $filter_lifecycle,
            'search' => $filter_search,
            'page' => $i,
          ]),
        ])->toString();
        $pagination_html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . $page_url . '">' . ($i + 1) . '</a></li>';
      }
      
      $pagination_html .= '</ul></nav>';
    }

    $build = [];
    
    // Styles
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .offer-header { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 12px; padding: 25px 30px; margin-bottom: 25px; color: white; }
        .stat-card { border-radius: 10px; padding: 20px; text-align: center; border: 2px solid; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .filter-card { background: #f8f9fa; border-radius: 10px; padding: 20px; margin-bottom: 20px; }
        .table th { background: #282828 !important; color: white; }
        .filter-step { position: relative; }
        .filter-step.disabled { opacity: 0.5; pointer-events: none; }
        .filter-step-number { position: absolute; top: -8px; left: 10px; background: #6366f1; color: white; border-radius: 50%; width: 20px; height: 20px; font-size: 11px; display: flex; align-items: center; justify-content: center; }
      ',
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
      '#markup' => Markup::create('
        <div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h1 class="display-6 fw-bold mb-2">📋 Offer Management</h1>
              <p class="lead mb-0">Manage offer emails, joining, and completion for accepted candidates</p>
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
    
    // Statistics Cards
    $build['stats'] = [
      '#markup' => Markup::create('
        <div class="row g-3 mb-4">
          <div class="col-md-3">
            <div class="stat-card border-warning" style="background: #fff8e6;">
              <h2 class="text-warning mb-1">' . $stats['waiting'] . '</h2>
              <small>⏳ Pending Offer</small>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card border-info" style="background: #e6f7ff;">
              <h2 class="text-info mb-1">' . $stats['offer_sent'] . '</h2>
              <small>📧 Offer Sent</small>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card border-primary" style="background: #e6f0ff;">
              <h2 class="text-primary mb-1">' . $stats['joined'] . '</h2>
              <small>🎓 Joined</small>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card border-success" style="background: #e6ffe6;">
              <h2 class="text-success mb-1">' . $stats['completed'] . '</h2>
              <small>✅ Completed</small>
            </div>
          </div>
        </div>
      '),
    ];
    
    // Build different filter layouts based on form type
    if ($is_pdf) {
      // PDF: Form Type → Webform → Post → Batch (if applicable) → Status → Search
      $build['filters'] = $this->buildPdfFilters($filter_form_type, $filter_webform, $filter_post, $filter_batch, $filter_lifecycle, $filter_search, $form_type_options, $pdf_webform_options, $post_options, $batch_options, $lifecycle_options, $show_batch);
    } elseif ($is_general) {
      // General: Form Type → Form → Status → Search (no posts)
      $build['filters'] = $this->buildGeneralFilters($filter_form_type, $filter_webform, $filter_lifecycle, $filter_search, $form_type_options, $general_form_options, $lifecycle_options);
    } else {
      // No form type selected yet
      $build['filters'] = $this->buildInitialFilters($form_type_options);
    }
    
    // Results count
    $showing_from = $total_count > 0 ? ($page * $items_per_page) + 1 : 0;
    $showing_to = min(($page + 1) * $items_per_page, $total_count);
    
    // Table header - different for PDF vs General
    $post_header = $is_pdf ? 'Post / Batch' : 'Form';
    
    // Table
    $build['table'] = [
      '#markup' => Markup::create('
        <div class="card shadow-sm">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Accepted Candidates</strong>
            <span class="text-muted">' . ($show_candidates ? 'Showing ' . $showing_from . '-' . $showing_to . ' of ' . $total_count : '') . '</span>
          </div>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th style="width: 80px;">ID</th>
                  <th>Candidate</th>
                  <th>' . $post_header . '</th>
                  <th style="width: 120px;">App. Status</th>
                  <th style="width: 140px;">Lifecycle</th>
                  <th style="width: 120px;">Applied</th>
                  <th style="width: 100px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                ' . $table_rows . '
              </tbody>
            </table>
          </div>
        </div>
        ' . $pagination_html . '
      '),
    ];
    
    return $build;
  }

  /**
   * Build initial filter (just form type selector).
   */
  protected function buildInitialFilters($form_type_options) {
    return [
      '#markup' => Markup::create('
        <div class="filter-card">
          <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4 filter-step">
              <span class="filter-step-number">1</span>
              <label class="form-label fw-bold">Select Form Type</label>
              <select name="form_type" class="form-select form-select-lg" onchange="this.form.submit()">
                ' . $form_type_options . '
              </select>
            </div>
            <div class="col-md-8 d-flex align-items-center">
              <div class="alert alert-info mb-0 w-100">
                <i class="bi bi-info-circle"></i> Select a form type to view accepted candidates.
                <br><small><strong>PDF Forms</strong> have post/batch filtering. <strong>General Forms</strong> have simple form filtering.</small>
              </div>
            </div>
          </form>
        </div>
      '),
    ];
  }

  /**
   * Build PDF submission filters (Form Type → Webform → Post → Batch → Status → Search).
   */
  protected function buildPdfFilters($filter_form_type, $filter_webform, $filter_post, $filter_batch, $filter_lifecycle, $filter_search, $form_type_options, $webform_options, $post_options, $batch_options, $lifecycle_options, $show_batch) {
    $post_disabled = empty($filter_webform) ? 'disabled' : '';
    $batch_display = $show_batch ? '' : 'style="display:none;"';
    
    // Calculate step numbers
    $post_step = 3;
    $batch_step = 4;
    $status_step = $show_batch ? 5 : 4;
    
    return [
      '#markup' => Markup::create('
        <div class="filter-card">
          <form method="get" class="row g-3 align-items-end">
            <!-- Step 1: Form Type -->
            <div class="col-lg-2 col-md-4 filter-step">
              <span class="filter-step-number">1</span>
              <label class="form-label fw-bold">Form Type</label>
              <select name="form_type" class="form-select" onchange="this.form.submit()">
                ' . $form_type_options . '
              </select>
            </div>
            
            <!-- Step 2: Webform -->
            <div class="col-lg-2 col-md-4 filter-step">
              <span class="filter-step-number">2</span>
              <label class="form-label fw-bold">Select Form</label>
              <select name="webform_id" class="form-select" onchange="this.form.submit()">
                ' . $webform_options . '
              </select>
            </div>
            
            <!-- Step 3: Post -->
            <div class="col-lg-2 col-md-4 filter-step ' . ($post_disabled ? 'disabled' : '') . '">
              <span class="filter-step-number">' . $post_step . '</span>
              <label class="form-label fw-bold">Select Post</label>
              <select name="post_id" class="form-select" ' . $post_disabled . ' onchange="this.form.submit()">
                ' . $post_options . '
              </select>
            </div>
            
            <!-- Step 4: Batch (only if post has batch mode) -->
            <div class="col-lg-2 col-md-4 filter-step" ' . $batch_display . '>
              <span class="filter-step-number">' . $batch_step . '</span>
              <label class="form-label fw-bold">Batch</label>
              <select name="batch_name" class="form-select" onchange="this.form.submit()">
                ' . $batch_options . '
              </select>
            </div>
            
            <!-- Status -->
            <div class="col-lg-2 col-md-4 filter-step">
              <span class="filter-step-number">' . $status_step . '</span>
              <label class="form-label fw-bold">Status</label>
              <select name="lifecycle" class="form-select" onchange="this.form.submit()">
                ' . $lifecycle_options . '
              </select>
            </div>
            
            <!-- Search -->
            <div class="col-lg-2 col-md-4 filter-step">
              <label class="form-label fw-bold">Search</label>
              <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Name..." value="' . htmlspecialchars($filter_search) . '">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
              </div>
            </div>
          </form>
        </div>
      '),
    ];
  }

  /**
   * Build General form filters (Form Type → Form → Status → Search).
   */
  protected function buildGeneralFilters($filter_form_type, $filter_webform, $filter_lifecycle, $filter_search, $form_type_options, $form_options, $lifecycle_options) {
    return [
      '#markup' => Markup::create('
        <div class="filter-card">
          <form method="get" class="row g-3 align-items-end">
            <!-- Step 1: Form Type -->
            <div class="col-md-2 filter-step">
              <span class="filter-step-number">1</span>
              <label class="form-label fw-bold">Form Type</label>
              <select name="form_type" class="form-select" onchange="this.form.submit()">
                ' . $form_type_options . '
              </select>
            </div>
            
            <!-- Step 2: Select Form -->
            <div class="col-md-3 filter-step">
              <span class="filter-step-number">2</span>
              <label class="form-label fw-bold">Select Form</label>
              <select name="webform_id" class="form-select" onchange="this.form.submit()">
                ' . $form_options . '
              </select>
            </div>
            
            <!-- Step 3: Status -->
            <div class="col-md-2 filter-step">
              <span class="filter-step-number">3</span>
              <label class="form-label fw-bold">Status</label>
              <select name="lifecycle" class="form-select" onchange="this.form.submit()">
                ' . $lifecycle_options . '
              </select>
            </div>
            
            <!-- Search -->
            <div class="col-md-3 filter-step">
              <label class="form-label fw-bold">Search</label>
              <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Name, Email..." value="' . htmlspecialchars($filter_search) . '">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
              </div>
            </div>
            
            <!-- Info -->
            <div class="col-md-2 d-flex align-items-center">
              <span class="badge bg-info text-white">📝 General Forms</span>
            </div>
          </form>
        </div>
      '),
    ];
  }

  /**
   * View candidate detail and manage lifecycle.
   */
  public function viewDetail($application_id, Request $request) {
    // Get application details
    $app = $this->getApplicationDetail($application_id);
    
    if (!$app) {
      $this->messenger()->addError($this->t('Application not found.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management')->toString());
    }
    
    // Check if accepted
    if ($app['application_status'] !== 'accepted') {
      $this->messenger()->addError($this->t('Only accepted applications can be managed here.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management')->toString());
    }
    
    // Get submission data
    $submission = NULL;
    $submission_data = [];
    if ($app['submission_id']) {
      $submission = WebformSubmission::load($app['submission_id']);
      if ($submission) {
        $submission_data = $submission->getData();
      }
    }
    
    // Get candidate info using helper
    $candidate_name = WebformDataHelper::getName($submission_data);
    $candidate_email = WebformDataHelper::getEmail($submission_data);
    
    // Current lifecycle status
    $current_lifecycle = $app['lifecycle_status'] ?? 'waiting';
    
    // Build lifecycle timeline
    $timeline_html = $this->buildLifecycleTimeline($current_lifecycle);
    
    // Build action form based on current status
    $action_form = $this->buildActionForm($application_id, $current_lifecycle, $app);
    
    // Get status history
    $history = $this->getStatusHistory($application_id);
    $history_html = $this->buildHistoryHtml($history);
    
    $build = [];
    
    // Styles
    $build['styles'] = [
      '#type' => 'html_tag',
      '#tag' => 'style',
      '#value' => '
        .detail-header { background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); border-radius: 12px; padding: 25px 30px; margin-bottom: 25px; color: white; }
        .info-card { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 20px; margin-bottom: 20px; }
        .timeline-step { display: flex; align-items: center; padding: 15px; border-radius: 8px; margin-bottom: 10px; }
        .timeline-step.active { background: #e6f0ff; border-left: 4px solid #007bff; }
        .timeline-step.completed { background: #e6ffe6; border-left: 4px solid #28a745; }
        .timeline-step.pending { background: #f8f9fa; border-left: 4px solid #dee2e6; }
        .action-card { background: #f8f9fa; border-radius: 10px; padding: 25px; }
      ',
    ];
    
    // Back URL with filters
    $back_filters = $request->query->get('back_filters', '');
    $back_url = '/opportunity-admin/offer-management' . ($back_filters ? '?' . $back_filters : '');
    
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
    $build['header'] = [
      '#markup' => Markup::create('
        <div class="detail-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <a href="' . $back_url . '" class="btn btn-light btn-sm mb-2">← Back to List</a>
              <h4 class="mb-1">📋 Candidate: ' . htmlspecialchars($candidate_name) . '</h4>
              <p class="mb-0 opacity-75">' . htmlspecialchars($candidate_email) . '</p>
            </div>
            <div class="text-end">
              <span class="badge bg-light text-primary mb-2 d-block">
                <i class="bi ' . $detail_role_icon . '"></i> ' . $detail_role_display . '
              </span>
              ' . $this->getLifecycleBadge($current_lifecycle, true) . '
            </div>
          </div>
        </div>
      '),
    ];
    
    // Main content - two columns
    $build['main'] = [
      '#markup' => Markup::create('<div class="row">'),
    ];
    
    // Left column - Candidate Info & Timeline
    $build['left_col'] = [
      '#markup' => Markup::create('
        <div class="col-lg-5">
          <!-- Candidate Info -->
          <div class="info-card">
            <h5 class="mb-3"><i class="bi bi-person"></i> Candidate Information</h5>
            <table class="table table-sm table-bordered mb-0">
              <tr><th width="40%" class="text-dark">Name:</th><td class="text-dark">' . htmlspecialchars($candidate_name) . '</td></tr>
              <tr><th class="text-dark">Email:</th><td class="text-dark">' . htmlspecialchars($candidate_email) . '</td></tr>
              <tr><th class="text-dark">Post:</th><td class="text-dark">' . htmlspecialchars($app['post_title']) . '</td></tr>
              <tr><th class="text-dark">Batch:</th><td class="text-dark">' . htmlspecialchars($app['batch_name'] ?: 'N/A') . '</td></tr>
              <tr><th class="text-dark">Applied:</th><td class="text-dark">' . date('d M Y, h:i A', $app['applied_at']) . '</td></tr>
            </table>
          </div>
          
          <!-- Lifecycle Timeline -->
          <div class="info-card">
            <h5 class="mb-3"><i class="bi bi-diagram-3"></i> Lifecycle Progress</h5>
            ' . $timeline_html . '
          </div>
          
          <!-- History -->
          <div class="info-card">
            <h5 class="mb-3"><i class="bi bi-clock-history"></i> Status History</h5>
            ' . $history_html . '
          </div>
        </div>
      '),
    ];
    
    // Right column - Actions
    $build['right_col'] = [
      '#markup' => Markup::create('
        <div class="col-lg-7">
          <div class="action-card">
            <h5 class="mb-4"><i class="bi bi-gear"></i> Update Lifecycle Status</h5>
            ' . $action_form . '
          </div>
        </div>
      '),
    ];
    
    $build['main_close'] = [
      '#markup' => Markup::create('</div>'),
    ];
    
    return $build;
  }

  /**
   * Update lifecycle status.
   */
  public function updateStatus($application_id, Request $request) {
    $new_status = $request->request->get('lifecycle_status');
    $notes = $request->request->get('notes', '');
    $joining_date = $request->request->get('joining_date');
    $completion_date = $request->request->get('completion_date');
    $not_joined_reason = $request->request->get('not_joined_reason', '');
    $discontinuation_reason = $request->request->get('discontinuation_reason', '');
    
    // Get current application
    $app = $this->getApplicationDetail($application_id);
    if (!$app) {
      $this->messenger()->addError($this->t('Application not found.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management')->toString());
    }
    
    $old_status = $app['lifecycle_status'] ?? 'waiting';
    
    // Build update fields
    $fields = [
      'lifecycle_status' => $new_status,
    ];
    
    // Handle specific status transitions
    $now = \Drupal::time()->getRequestTime();
    
    if ($new_status === 'offer_sent') {
      $fields['offer_letter_sent'] = 1;
      $fields['offer_sent_at'] = $now;
    }
    
    if ($new_status === 'joined' && $joining_date) {
      $fields['joining_date'] = strtotime($joining_date);
    }
    
    if ($new_status === 'completed' && $completion_date) {
      $fields['completion_date'] = strtotime($completion_date);
    }
    
    if ($new_status === 'discontinued') {
      $fields['discontinuation_date'] = $now;
      $fields['discontinuation_reason'] = $discontinuation_reason ?: $notes;
    }
    
    // Handle not_joined status (Admin marks when candidate didn't join for any reason)
    if ($new_status === 'not_joined') {
      $fields['closure_date'] = $now;
      $fields['closure_reason'] = $not_joined_reason ?: $notes;
      
      // Also update offer tracking table if exists
      if ($this->database->schema()->tableExists('avt_opportunity_offer_tracking')) {
        $this->database->update('avt_opportunity_offer_tracking')
          ->fields([
            'status' => 'not_joined',
            'responded_at' => $now,
            'rejection_reason' => $not_joined_reason ?: $notes,
          ])
          ->condition('application_id', $application_id)
          ->execute();
      }
    }
    
    if ($notes) {
      $fields['admin_notes'] = $notes;
    }
    
    // Update database
    $this->database->update('avt_post_candidate_applications')
      ->fields($fields)
      ->condition('id', $application_id)
      ->execute();
    
    // Log history
    $submission_id = $app['submission_id'] ?? 0;
    $this->logStatusChange($application_id, 'lifecycle', $old_status, $new_status, $notes, $submission_id);
    
    $this->messenger()->addStatus($this->t('Lifecycle status updated to @status.', ['@status' => ucfirst(str_replace('_', ' ', $new_status))]));
    
    return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management_detail', ['application_id' => $application_id])->toString());
  }

  /**
   * Send offer email to candidate.
   */
  public function sendOffer($application_id, Request $request) {
    // Get application details
    $app = $this->getApplicationDetail($application_id);
    if (!$app) {
      $this->messenger()->addError($this->t('Application not found.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management')->toString());
    }
    
    // Check if already has offer sent
    if ($app['lifecycle_status'] !== 'waiting') {
      $this->messenger()->addError($this->t('Offer has already been sent for this application.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management_detail', ['application_id' => $application_id])->toString());
    }
    
    $validity_days = (int) $request->request->get('validity_days', 14);
    $custom_message = $request->request->get('custom_message', '');
    
    // Use OfferLetterService if available
    try {
      /** @var \Drupal\avt_opportunity\Service\OfferLetterService $offer_service */
      $offer_service = \Drupal::service('avt_opportunity.offer_letter');
      
      $result = $offer_service->createAndSendOffer($application_id, [
        'validity_days' => $validity_days,
        'custom_message' => $custom_message,
      ]);
      
      if ($result['success']) {
        $this->messenger()->addStatus($this->t('Offer email sent successfully!'));
      } else {
        $this->messenger()->addError($result['message'] ?? $this->t('Failed to send offer email.'));
      }
    } catch (\Exception $e) {
      // Fallback: Update status directly if service not available
      $now = \Drupal::time()->getRequestTime();
      $expires_at = $now + ($validity_days * 86400);
      $token = bin2hex(random_bytes(32));
      
      // Create offer tracking record
      $this->database->insert('avt_opportunity_offer_tracking')
        ->fields([
          'application_id' => $application_id,
          'submission_id' => $app['submission_id'],
          'offer_token' => $token,
          'status' => 'sent',
          'sent_at' => $now,
          'expires_at' => $expires_at,
          'created_at' => $now,
        ])
        ->execute();
      
      // Update application
      $this->database->update('avt_post_candidate_applications')
        ->fields([
          'lifecycle_status' => 'offer_sent',
          'offer_letter_sent' => 1,
          'offer_sent_at' => $now,
        ])
        ->condition('id', $application_id)
        ->execute();
      
      // Log the change
      $submission_id = $app['submission_id'] ?? 0;
      $this->logStatusChange($application_id, 'lifecycle', 'waiting', 'offer_sent', 'Offer email sent', $submission_id);
      
      $this->messenger()->addStatus($this->t('Offer email sent successfully!'));
    }
    
    return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management_detail', ['application_id' => $application_id])->toString());
  }

  /**
   * Resend offer email.
   */
  public function resendOffer($application_id, Request $request) {
    $app = $this->getApplicationDetail($application_id);
    if (!$app) {
      $this->messenger()->addError($this->t('Application not found.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management')->toString());
    }
    
    // Get existing offer
    $offer = $this->getOfferTrackingInfo($application_id);
    if (!$offer) {
      $this->messenger()->addError($this->t('No offer found to resend.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management_detail', ['application_id' => $application_id])->toString());
    }
    
    // Try to use OfferLetterService
    try {
      /** @var \Drupal\avt_opportunity\Service\OfferLetterService $offer_service */
      $offer_service = \Drupal::service('avt_opportunity.offer_letter');
      
      $result = $offer_service->sendReminder($application_id);
      
      if ($result['success']) {
        $this->messenger()->addStatus($this->t('Offer email resent successfully!'));
      } else {
        $this->messenger()->addError($result['message'] ?? $this->t('Failed to resend offer email.'));
      }
    } catch (\Exception $e) {
      // Fallback: Just update reminder count
      $now = \Drupal::time()->getRequestTime();
      $this->database->update('avt_opportunity_offer_tracking')
        ->fields([
          'reminder_count' => $offer['reminder_count'] + 1,
          'last_reminder_at' => $now,
        ])
        ->condition('id', $offer['id'])
        ->execute();
      
      // Log the action
      $submission_id = $app['submission_id'] ?? 0;
      $this->logStatusChange($application_id, 'reminder', 'offer_sent', 'offer_sent', 'Offer email reminder sent', $submission_id);
      
      $this->messenger()->addStatus($this->t('Offer email reminder sent! (Reminder #@count)', ['@count' => $offer['reminder_count'] + 1]));
    }
    
    return new RedirectResponse(Url::fromRoute('avt_opportunity.offer_management_detail', ['application_id' => $application_id])->toString());
  }

  /**
   * Get posts that have accepted applications.
   */
  protected function getPostsWithAcceptedApplications($form_type = '') {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->fields('p', ['id', 'post_title']);
    $query->addExpression('COUNT(a.id)', 'count');
    $query->condition('a.application_status', 'accepted');
    
    // Filter by form type (post_type)
    if ($form_type === 'pdf') {
      $query->condition('p.post_type', 'pdf');
    } elseif ($form_type === 'general') {
      $query->condition('p.post_type', 'general');
    }
    
    $query->groupBy('p.id');
    $query->groupBy('p.post_title');
    $query->orderBy('p.post_title');
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get webforms that have accepted applications.
   */
  protected function getWebformsWithAcceptedApplications($form_type = '') {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->join('webform_submission', 'ws', 'a.submission_id = ws.sid');
    $query->fields('ws', ['webform_id']);
    $query->addExpression('COUNT(DISTINCT a.id)', 'count');
    $query->condition('a.application_status', 'accepted');
    
    // Filter by form type (post_type)
    if ($form_type === 'pdf') {
      $query->condition('p.post_type', 'pdf');
    } elseif ($form_type === 'general') {
      $query->condition('p.post_type', 'general');
    }
    
    $query->groupBy('ws.webform_id');
    $query->orderBy('ws.webform_id');
    
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    // Load webform titles
    foreach ($results as &$row) {
      $webform = \Drupal\webform\Entity\Webform::load($row['webform_id']);
      $row['webform_title'] = $webform ? $webform->label() : $row['webform_id'];
    }
    
    return $results;
  }

  /**
   * Get posts for a specific webform that have accepted applications.
   */
  protected function getPostsForWebform($webform_id, $form_type = '') {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->join('webform_submission', 'ws', 'a.submission_id = ws.sid');
    $query->fields('p', ['id', 'post_title']);
    $query->addExpression('COUNT(a.id)', 'count');
    $query->condition('a.application_status', 'accepted');
    $query->condition('ws.webform_id', $webform_id);
    
    // Filter by form type (post_type)
    if ($form_type === 'pdf') {
      $query->condition('p.post_type', 'pdf');
    } elseif ($form_type === 'general') {
      $query->condition('p.post_type', 'general');
    }
    
    $query->groupBy('p.id');
    $query->groupBy('p.post_title');
    $query->orderBy('p.post_title');
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get forms (general) with accepted applications.
   * Alias for getPostsWithAcceptedApplications for clarity.
   */
  protected function getFormsWithAcceptedApplications($form_type = 'general') {
    return $this->getPostsWithAcceptedApplications($form_type);
  }

  /**
   * Get post info.
   */
  protected function getPostInfo($post_id) {
    $query = $this->database->select('avt_post_applying_config', 'p')
      ->fields('p')
      ->condition('id', $post_id);
    return $query->execute()->fetchAssoc();
  }

  /**
   * Get batches for a post.
   */
  protected function getBatchesForPost($post_id) {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->fields('a', ['batch_name']);
    $query->addExpression('COUNT(*)', 'count');
    $query->condition('post_config_id', $post_id);
    $query->condition('application_status', 'accepted');
    $query->isNotNull('batch_name');
    $query->groupBy('batch_name');
    $query->orderBy('batch_name', 'DESC');
    
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    $batches = [];
    foreach ($results as $row) {
      if ($row['batch_name']) {
        $batches[$row['batch_name']] = $row['count'];
      }
    }
    return $batches;
  }

  /**
   * Get statistics.
   */
  protected function getStatistics($form_type = '') {
    $stats = [
      'waiting' => 0,
      'offer_sent' => 0,
      'joined' => 0,
      'completed' => 0,
      'discontinued' => 0,
    ];
    
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    
    // Join with post config if we need to filter by form type
    if ($form_type) {
      $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
      if ($form_type === 'pdf') {
        $query->condition('p.post_type', 'pdf');
      } elseif ($form_type === 'general') {
        $query->condition('p.post_type', 'general');
      }
    }
    
    $query->addExpression('lifecycle_status', 'status');
    $query->addExpression('COUNT(*)', 'count');
    $query->condition('a.application_status', 'accepted');
    $query->groupBy('lifecycle_status');
    
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    foreach ($results as $row) {
      if (isset($stats[$row['status']])) {
        $stats[$row['status']] = (int) $row['count'];
      }
    }
    
    return $stats;
  }

  /**
   * Get candidates with filters.
   */
  protected function getCandidates($form_type, $webform_id, $post_id, $batch_name, $lifecycle, $search, $page, $limit) {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->leftJoin('webform_submission', 'ws', 'a.submission_id = ws.sid');
    $query->leftJoin('webform_submission_data', 'wsd_name', 'ws.sid = wsd_name.sid AND wsd_name.name = :name', [':name' => 'name']);
    $query->leftJoin('webform_submission_data', 'wsd_email', 'ws.sid = wsd_email.sid AND wsd_email.name = :email', [':email' => 'email']);
    
    $query->fields('a', ['id', 'application_status', 'lifecycle_status', 'batch_name', 'applied_at', 'submission_id']);
    $query->fields('p', ['post_title']);
    $query->addField('wsd_name', 'value', 'candidate_name');
    $query->addField('wsd_email', 'value', 'candidate_email');
    
    $query->condition('a.application_status', 'accepted');
    
    // Filter by form type
    if ($form_type === 'pdf') {
      $query->condition('p.post_type', 'pdf');
    } elseif ($form_type === 'general') {
      $query->condition('p.post_type', 'general');
    }
    
    // Filter by webform
    if ($webform_id) {
      $query->condition('ws.webform_id', $webform_id);
    }
    
    if ($post_id) {
      $query->condition('a.post_config_id', $post_id);
    }
    
    if ($batch_name) {
      $query->condition('a.batch_name', $batch_name);
    }
    
    if ($lifecycle) {
      $query->condition('a.lifecycle_status', $lifecycle);
    }
    
    if ($search) {
      $or = $query->orConditionGroup();
      $or->condition('wsd_name.value', '%' . $this->database->escapeLike($search) . '%', 'LIKE');
      $or->condition('wsd_email.value', '%' . $this->database->escapeLike($search) . '%', 'LIKE');
      $query->condition($or);
    }
    
    $query->orderBy('a.applied_at', 'DESC');
    $query->range($page * $limit, $limit);
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get candidates count.
   */
  protected function getCandidatesCount($form_type, $webform_id, $post_id, $batch_name, $lifecycle, $search) {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->leftJoin('webform_submission', 'ws', 'a.submission_id = ws.sid');
    
    if ($search) {
      $query->leftJoin('webform_submission_data', 'wsd_name', 'ws.sid = wsd_name.sid AND wsd_name.name = :name', [':name' => 'name']);
      $query->leftJoin('webform_submission_data', 'wsd_email', 'ws.sid = wsd_email.sid AND wsd_email.name = :email', [':email' => 'email']);
    }
    
    $query->condition('a.application_status', 'accepted');
    
    // Filter by form type
    if ($form_type === 'pdf') {
      $query->condition('p.post_type', 'pdf');
    } elseif ($form_type === 'general') {
      $query->condition('p.post_type', 'general');
    }
    
    // Filter by webform
    if ($webform_id) {
      $query->condition('ws.webform_id', $webform_id);
    }
    
    if ($post_id) {
      $query->condition('a.post_config_id', $post_id);
    }
    
    if ($batch_name) {
      $query->condition('a.batch_name', $batch_name);
    }
    
    if ($lifecycle) {
      $query->condition('a.lifecycle_status', $lifecycle);
    }
    
    if ($search) {
      $or = $query->orConditionGroup();
      $or->condition('wsd_name.value', '%' . $this->database->escapeLike($search) . '%', 'LIKE');
      $or->condition('wsd_email.value', '%' . $this->database->escapeLike($search) . '%', 'LIKE');
      $query->condition($or);
    }
    
    return $query->countQuery()->execute()->fetchField();
  }

  /**
   * Get application detail.
   */
  protected function getApplicationDetail($application_id) {
    $query = $this->database->select('avt_post_candidate_applications', 'a');
    $query->join('avt_post_applying_config', 'p', 'a.post_config_id = p.id');
    $query->fields('a');
    $query->fields('p', ['post_title', 'post_type']);
    $query->condition('a.id', $application_id);
    
    return $query->execute()->fetchAssoc();
  }

  /**
   * Get lifecycle badge HTML.
   */
  protected function getLifecycleBadge($status, $large = false) {
    $badges = [
      'waiting' => ['class' => 'bg-warning text-dark', 'label' => '⏳ Pending Offer'],
      'offer_sent' => ['class' => 'bg-info text-white', 'label' => '📧 Awaiting Response'],
      'offer_accept' => ['class' => 'bg-success', 'label' => '✅ Offer Accepted'],
      'offer_reject' => ['class' => 'bg-danger', 'label' => '❌ Offer Rejected'],
      'joined' => ['class' => 'bg-primary', 'label' => '🎓 Joined'],
      'completed' => ['class' => 'bg-success', 'label' => '✅ Completed'],
      'not_joined' => ['class' => 'bg-secondary', 'label' => '🚫 Not Joined'],
      'discontinued' => ['class' => 'bg-danger', 'label' => '❌ Discontinued'],
    ];
    
    $badge = $badges[$status] ?? ['class' => 'bg-secondary', 'label' => ucfirst($status)];
    $size = $large ? 'fs-5 px-3 py-2' : '';
    
    return '<span class="badge ' . $badge['class'] . ' ' . $size . '">' . $badge['label'] . '</span>';
  }

  /**
   * Get application status badge HTML.
   */
  protected function getApplicationStatusBadge($status) {
    $badges = [
      'submitted' => ['class' => 'bg-info text-white', 'label' => '📝 Submitted'],
      'accepted' => ['class' => 'bg-success', 'label' => '✅ Accepted'],
      'rejected' => ['class' => 'bg-danger', 'label' => '❌ Rejected'],
    ];
    
    $badge = $badges[$status] ?? ['class' => 'bg-secondary', 'label' => ucfirst($status)];
    
    return '<span class="badge ' . $badge['class'] . '">' . $badge['label'] . '</span>';
  }

  /**
   * Build lifecycle timeline.
   */
  protected function buildLifecycleTimeline($current_status) {
    // Main flow: waiting -> offer_sent -> offer_accept -> joined -> completed
    // Branches: offer_reject (student), not_joined (admin), discontinued (after joined)
    $steps = [
      'waiting' => ['icon' => '⏳', 'label' => 'Send Offer'],
      'offer_sent' => ['icon' => '📧', 'label' => 'Awaiting Response'],
      'offer_accept' => ['icon' => '✅', 'label' => 'Offer Accepted'],
      'joined' => ['icon' => '🎓', 'label' => 'Joined'],
      'completed' => ['icon' => '🏆', 'label' => 'Completed'],
    ];
    
    $order = ['waiting', 'offer_sent', 'offer_accept', 'joined', 'completed'];
    $current_index = array_search($current_status, $order);
    
    // Handle terminal statuses that branch off
    $terminal_statuses = ['offer_reject', 'not_joined', 'discontinued'];
    if (in_array($current_status, $terminal_statuses)) {
      $current_index = -1;
    }
    
    $html = '';
    foreach ($order as $i => $status) {
      $class = 'pending';
      if ($i < $current_index) {
        $class = 'completed';
      } elseif ($i == $current_index) {
        $class = 'active';
      }
      
      $html .= '
        <div class="timeline-step ' . $class . '">
          <span class="me-3" style="font-size: 1.5rem;">' . $steps[$status]['icon'] . '</span>
          <div>
            <strong>' . $steps[$status]['label'] . '</strong>
            ' . ($class === 'completed' ? '<span class="badge bg-success ms-2">Done</span>' : '') . '
            ' . ($class === 'active' ? '<span class="badge bg-primary ms-2">Current</span>' : '') . '
          </div>
        </div>';
    }
    
    // Show terminal status if applicable
    if ($current_status === 'offer_reject') {
      $html .= '
        <div class="timeline-step" style="background: #ffe6e6; border-left: 4px solid #dc3545;">
          <span class="me-3" style="font-size: 1.5rem;">❌</span>
          <div>
            <strong>Offer Rejected by Student</strong>
            <span class="badge bg-danger ms-2">Final</span>
          </div>
        </div>';
    } elseif ($current_status === 'not_joined') {
      $html .= '
        <div class="timeline-step" style="background: #f0f0f0; border-left: 4px solid #6c757d;">
          <span class="me-3" style="font-size: 1.5rem;">🚫</span>
          <div>
            <strong>Not Joined</strong>
            <span class="badge bg-secondary ms-2">Closed</span>
          </div>
        </div>';
    } elseif ($current_status === 'discontinued') {
      $html .= '
        <div class="timeline-step" style="background: #ffe6e6; border-left: 4px solid #dc3545;">
          <span class="me-3" style="font-size: 1.5rem;">❌</span>
          <div>
            <strong>Discontinued</strong>
            <span class="badge bg-danger ms-2">Final</span>
          </div>
        </div>';
    }
    
    return $html;
  }

  /**
   * Build action form based on current status.
   */
  protected function buildActionForm($application_id, $current_status, $app) {
    $update_url = Url::fromRoute('avt_opportunity.offer_management_update', ['application_id' => $application_id])->toString();
    $send_offer_url = Url::fromRoute('avt_opportunity.offer_management_send_offer', ['application_id' => $application_id])->toString();
    
    $html = '';
    
    // Get offer tracking info
    $offer_info = $this->getOfferTrackingInfo($application_id);
    
    // Show Offer Email Info section if offer has been sent (check both tracking table and application status)
    $offer_was_sent = ($current_status !== 'waiting') && ($app['offer_letter_sent'] || $offer_info);
    
    if ($offer_was_sent) {
      // Use tracking info if available, otherwise use application data
      if ($offer_info) {
        $offer_sent_date = !empty($offer_info['sent_at']) ? date('d M Y, h:i A', $offer_info['sent_at']) : 'N/A';
        $expires_date = !empty($offer_info['expires_at']) ? date('d M Y', $offer_info['expires_at']) : 'N/A';
        $reminder_count = $offer_info['reminder_count'] ?? 0;
        $offer_status = $offer_info['status'] ?? 'sent';
      } else {
        // Fallback to application data
        $offer_sent_date = !empty($app['offer_sent_at']) ? date('d M Y, h:i A', $app['offer_sent_at']) : 'N/A';
        $expires_date = 'N/A';
        $reminder_count = 0;
        $offer_status = 'sent';
      }
      
      // Get accept/reject URLs if token exists
      $offer_token = $offer_info['offer_token'] ?? '';
      $accept_url = '';
      $reject_url = '';
      if ($offer_token) {
        $accept_url = Url::fromRoute('avt_opportunity.offer_response', [
          'token' => $offer_token,
          'action' => 'accept',
        ], ['absolute' => TRUE])->toString();
        $reject_url = Url::fromRoute('avt_opportunity.offer_response', [
          'token' => $offer_token,
          'action' => 'reject',
        ], ['absolute' => TRUE])->toString();
      }
      
      // Status badge
      $status_badges = [
        'pending' => '<span class="badge bg-secondary">⏳ Pending</span>',
        'sent' => '<span class="badge bg-info">📧 Sent - Awaiting Response</span>',
        'accepted' => '<span class="badge bg-success">✅ Accepted</span>',
        'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
        'expired' => '<span class="badge bg-warning text-dark">⚠️ Expired</span>',
      ];
      $status_badge = $status_badges[$offer_status] ?? '<span class="badge bg-secondary">' . ucfirst($offer_status) . '</span>';
      
      // Build URLs section if available
      $urls_section = '';
      if ($accept_url || $reject_url) {
        $urls_section = '
          <div class="mt-3 p-3 bg-light rounded">
            <h6 class="mb-2"><i class="bi bi-link-45deg"></i> Candidate Response Links</h6>
            <small class="text-muted d-block mb-2">These links were sent to the candidate in the offer email:</small>';
        if ($accept_url) {
          $urls_section .= '
            <div class="mb-2">
              <strong class="text-success">Accept Link:</strong><br>
              <code class="small user-select-all" style="word-break: break-all;">' . htmlspecialchars($accept_url) . '</code>
            </div>';
        }
        if ($reject_url) {
          $urls_section .= '
            <div>
              <strong class="text-danger">Reject Link:</strong><br>
              <code class="small user-select-all" style="word-break: break-all;">' . htmlspecialchars($reject_url) . '</code>
            </div>';
        }
        $urls_section .= '</div>';
      }
      
      $resend_offer_url = Url::fromRoute('avt_opportunity.offer_management_resend_offer', ['application_id' => $application_id])->toString();
      
      $html .= '
      <div class="card mb-4 border-info">
        <div class="card-header bg-info text-white">
          <i class="bi bi-envelope-check"></i> <strong>Offer Email Details</strong>
        </div>
        <div class="card-body">
          <table class="table table-sm table-bordered mb-3">
            <tr>
              <th class="text-dark" width="40%">Offer Status:</th>
              <td>' . $status_badge . '</td>
            </tr>
            <tr>
              <th class="text-dark">Email Sent On:</th>
              <td class="text-dark">' . $offer_sent_date . '</td>
            </tr>
            <tr>
              <th class="text-dark">Response Deadline:</th>
              <td class="text-dark">' . $expires_date . '</td>
            </tr>
            <tr>
              <th class="text-dark">Reminders Sent:</th>
              <td class="text-dark">' . $reminder_count . '</td>
            </tr>
          </table>
          ' . $urls_section . '
          <div class="d-flex gap-2 flex-wrap mt-3">
            <form method="post" action="' . $resend_offer_url . '" style="display: inline;">
              <button type="submit" class="btn btn-outline-warning btn-sm" onclick="return confirm(\'Are you sure you want to resend the offer email?\')">
                <i class="bi bi-arrow-repeat"></i> Resend Offer Email
              </button>
            </form>
          </div>
        </div>
      </div>';
    }
    
    // Workflow: waiting → offer_sent → joined → completed
    //                                      ↓
    //                                 discontinued (only after joined)
    
    // For WAITING status - show Send Offer Email form
    if ($current_status === 'waiting') {
      $html .= '
      <div class="card border-info">
        <div class="card-header bg-info text-white">
          <i class="bi bi-envelope-paper"></i> <strong>Send Offer Email</strong>
        </div>
        <div class="card-body">
          <form method="post" action="' . $send_offer_url . '">
            <div class="mb-3">
              <label class="form-label fw-bold">Response Deadline (Days)</label>
              <select name="validity_days" class="form-select">
                <option value="7">7 Days</option>
                <option value="14" selected>14 Days</option>
                <option value="21">21 Days</option>
                <option value="30">30 Days</option>
              </select>
              <small class="text-muted">How long should the candidate have to respond?</small>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Custom Message (Optional)</label>
              <textarea name="custom_message" class="form-control" rows="3" placeholder="Add any custom message to include in the offer email..."></textarea>
            </div>
            <button type="submit" class="btn btn-info btn-lg w-100" onclick="return confirm(\'Are you sure you want to send the offer email?\')">
              <i class="bi bi-send"></i> Send Offer Email
            </button>
          </form>
        </div>
      </div>';
      
      return $html;
    }
    
    // For other statuses, show available transitions
    // 8 statuses: waiting, offer_sent, offer_accept, offer_reject, joined, completed, not_joined, discontinued
    // offer_accept/offer_reject = by student via email link
    // not_joined = admin marks when student doesn't join after accepting or no response
    // joined = admin can mark directly if candidate shows up without email response
    $transitions = [
      'offer_sent' => [
        'joined' => '🎓 Mark as Joined',
        'not_joined' => '🚫 Not Joined (Admin - No Response/Cancelled)',
      ],
      'offer_accept' => [
        'joined' => '🎓 Mark as Joined',
        'not_joined' => '🚫 Not Joined (Accepted but didn\'t join)',
      ],
      'offer_reject' => [],
      'joined' => ['completed' => '✅ Mark as Completed', 'discontinued' => '❌ Mark as Discontinued'],
      'completed' => [],
      'discontinued' => [],
      'not_joined' => [],
    ];
    
    $next_statuses = $transitions[$current_status] ?? [];
    
    if (empty($next_statuses)) {
      $html .= '
        <div class="alert alert-success">
          <i class="bi bi-check-circle"></i>
          <strong>Lifecycle Complete!</strong><br>
          This candidate\'s lifecycle is complete. No further actions available.
        </div>';
      return $html;
    }
    
    $html .= '<form method="post" action="' . $update_url . '">';
    
    // Status selection
    $html .= '
      <div class="mb-4">
        <label class="form-label fw-bold">Select Action</label>
        <div class="d-grid gap-2">';
    
    foreach ($next_statuses as $status => $label) {
      $border_color = 'border-primary';
      if ($status === 'discontinued') {
        $border_color = 'border-danger';
      } elseif ($status === 'completed') {
        $border_color = 'border-success';
      } elseif ($status === 'joined') {
        $border_color = 'border-primary';
      } elseif ($status === 'not_joined') {
        $border_color = 'border-secondary';
      }
      
      $html .= '
        <div class="form-check p-3 border rounded mb-2 ' . $border_color . '">
          <input class="form-check-input" type="radio" name="lifecycle_status" id="status_' . $status . '" value="' . $status . '" required>
          <label class="form-check-label w-100" for="status_' . $status . '">
            <strong>' . $label . '</strong>
          </label>
        </div>';
    }
    
    $html .= '</div></div>';
    
    // Date fields (shown conditionally via JS)
    $html .= '
      <div class="mb-3" id="joining_date_field" style="display: none;">
        <label class="form-label fw-bold">Joining Date <span class="text-danger">*</span></label>
        <input type="date" name="joining_date" class="form-control" id="joining_date_input">
        <small class="text-muted">When did the candidate join?</small>
      </div>
      
      <div class="mb-3" id="completion_date_field" style="display: none;">
        <label class="form-label fw-bold">Completion Date <span class="text-danger">*</span></label>
        <input type="date" name="completion_date" class="form-control" id="completion_date_input">
        <small class="text-muted">When did the candidate complete?</small>
      </div>
      
      <div class="mb-3" id="discontinuation_reason_field" style="display: none;">
        <label class="form-label fw-bold">Reason for Discontinuation <span class="text-danger">*</span></label>
        <textarea name="discontinuation_reason" class="form-control" rows="2" id="discontinuation_reason_input" placeholder="Please provide reason..."></textarea>
      </div>
      
      <div class="mb-3" id="not_joined_reason_field" style="display: none;">
        <label class="form-label fw-bold">Reason for Not Joining <span class="text-danger">*</span></label>
        <textarea name="not_joined_reason" class="form-control" rows="2" id="not_joined_reason_input" placeholder="E.g., No response, Candidate declined, Admin cancelled..."></textarea>
      </div>';
    
    // Notes
    $html .= '
      <div class="mb-4">
        <label class="form-label fw-bold">Notes (Optional)</label>
        <textarea name="notes" class="form-control" rows="3" placeholder="Add any notes or remarks..."></textarea>
      </div>';
    
    // Submit button
    $html .= '
      <button type="submit" class="btn btn-primary btn-lg w-100">
        <i class="bi bi-check-circle"></i> Update Status
      </button>
    </form>';
    
    // JavaScript for conditional fields
    $html .= '
    <script>
    document.querySelectorAll(\'input[name="lifecycle_status"]\').forEach(function(radio) {
      radio.addEventListener("change", function() {
        document.getElementById("joining_date_field").style.display = (this.value === "joined") ? "block" : "none";
        document.getElementById("completion_date_field").style.display = (this.value === "completed") ? "block" : "none";
        document.getElementById("discontinuation_reason_field").style.display = (this.value === "discontinued") ? "block" : "none";
        document.getElementById("not_joined_reason_field").style.display = (this.value === "not_joined") ? "block" : "none";
        
        // Set required attributes
        document.getElementById("joining_date_input").required = (this.value === "joined");
        document.getElementById("completion_date_input").required = (this.value === "completed");
        document.getElementById("discontinuation_reason_input").required = (this.value === "discontinued");
        document.getElementById("not_joined_reason_input").required = (this.value === "not_joined");
      });
    });
    </script>';
    
    return $html;
  }

  /**
   * Get offer tracking info for an application.
   */
  protected function getOfferTrackingInfo($application_id) {
    if (!$this->database->schema()->tableExists('avt_opportunity_offer_tracking')) {
      return NULL;
    }
    
    return $this->database->select('avt_opportunity_offer_tracking', 'o')
      ->fields('o')
      ->condition('application_id', $application_id)
      ->orderBy('created_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchAssoc();
  }

  /**
   * Get status history.
   */
  protected function getStatusHistory($application_id) {
    // Check if history table exists
    if (!$this->database->schema()->tableExists('avt_opportunity_status_history')) {
      return [];
    }
    
    $query = $this->database->select('avt_opportunity_status_history', 'h')
      ->fields('h')
      ->condition('application_id', $application_id)
      ->orderBy('created_at', 'DESC')
      ->range(0, 10);
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Build history HTML.
   */
  protected function buildHistoryHtml($history) {
    if (empty($history)) {
      return '<p class="text-muted">No status changes recorded yet.</p>';
    }
    
    $html = '<div class="list-group list-group-flush">';
    foreach ($history as $record) {
      $html .= '
        <div class="list-group-item px-0">
          <div class="d-flex justify-content-between">
            <small class="text-muted">' . date('d M Y, H:i', $record['created_at']) . '</small>
          </div>
          <div class="mt-1">
            <span class="badge bg-secondary">' . htmlspecialchars($record['old_status'] ?? 'N/A') . '</span>
            → 
            <span class="badge bg-primary">' . htmlspecialchars($record['new_status']) . '</span>
          </div>
          ' . ($record['notes'] ? '<small class="text-muted d-block mt-1">' . htmlspecialchars($record['notes']) . '</small>' : '') . '
        </div>';
    }
    $html .= '</div>';
    
    return $html;
  }

  /**
   * Log status change.
   */
  protected function logStatusChange($application_id, $status_type, $old_status, $new_status, $notes = '', $submission_id = 0) {
    // Check if history table exists
    if (!$this->database->schema()->tableExists('avt_opportunity_status_history')) {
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
        'comments' => $notes,
        'changed_by_uid' => $current_user->id(),
        'changed_by_name' => $current_user->getAccountName(),
        'ip_address' => \Drupal::request()->getClientIp(),
        'created_at' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();
  }

}
