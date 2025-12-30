<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedException;
use Drupal\Core\Render\Markup;
use Drupal\avt_conference\Helper\PaymentHelper;
use Drupal\avt_conference\Helper\ParticipantHelper;

/**
 * Controller for Conference Admin content management.
 */
class ConferenceAdminContentController extends ControllerBase {

  /**
   * The form builder.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface
   */
  protected $formBuilder;

  /**
   * Constructs a ConferenceAdminContentController object.
   *
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder.
   */
  public function __construct(FormBuilderInterface $form_builder) {
    $this->formBuilder = $form_builder;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('form_builder')
    );
  }

  /**
   * Add new conference.
   */
  public function addConference() {
    $current_user = \Drupal::currentUser();
    
    // Create a new conference node
    $node = Node::create(['type' => 'conference']);
    
    // Auto-assign current conference admin if not uid 1
    if ($current_user->id() != 1 && $current_user->hasRole('conference_admin')) {
      if ($node->hasField('field_assigned_conference_admins')) {
        $node->set('field_assigned_conference_admins', [['target_id' => $current_user->id()]]);
      }
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>➕ Create Conference</h1>
          <p>Add a new conference to the system</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Edit conference.
   */
  public function editConference(NodeInterface $node) {
    // Verify this is a conference node
    if ($node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Check if user has access to this conference
    if (!$this->hasConferenceAccess($node)) {
      throw new AccessDeniedException('You are not assigned to manage this conference.');
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Conference</h1>
          <p>Update conference information</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/conferences" class="btn btn-secondary">← Back to Conferences</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Delete conference.
   */
  public function deleteConference(NodeInterface $node) {
    // Verify this is a conference node
    if ($node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Check if user has access to this conference
    if (!$this->hasConferenceAccess($node)) {
      throw new AccessDeniedException('You are not assigned to manage this conference.');
    }
    
    // Get the delete form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'delete');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗑️ Delete Conference</h1>
          <p>Confirm deletion of conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    return $build;
  }

  /**
   * View conference details.
   */
  public function viewConference(NodeInterface $node) {
    // Verify this is a conference node
    if ($node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Check if user has access to this conference
    if (!$this->hasConferenceAccess($node)) {
      throw new AccessDeniedException('You are not assigned to manage this conference.');
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $conference_id = $node->id();
    $conference_title = $node->getTitle();
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎪 ' . htmlspecialchars($conference_title) . '</h1>
          <p>Conference Management Dashboard</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="admin-links mb-3">
          <a href="/conference-admin/conference/' . $conference_id . '/abstracts" class="btn btn-primary">📋 Manage Abstracts</a>
          <a href="/conference-admin/conference/' . $conference_id . '/payments" class="btn btn-success">💳 Verify Payments</a>
          <a href="/conference-admin/conference/' . $conference_id . '/participants" class="btn btn-info">👥 Participants</a>
          <a href="/conference-admin/conferences" class="btn btn-secondary">← Back to List</a>
        </div>
      </div>',
    ];
    
    // Get conference statistics
    $stats = $this->getConferenceStatistics($node);
    
    // Get payment statistics
    $payment_stats = PaymentHelper::getPaymentStats($conference_id);
    $pending_payments = $payment_stats['pending'] + $payment_stats['resubmitted'];
    
    // Get participant counts
    $participant_counts = ParticipantHelper::getParticipantCounts($conference_id);
    
    $build['statistics'] = [
      '#markup' => '<div class="dashboard-section">
        <h2>📊 Conference Statistics</h2>
        <div class="row g-3">
          <div class="col-md-4 col-lg-2">
            <a href="/conference-admin/speakers" class="text-decoration-none">
              <div class="card border-0 shadow-sm h-100 bg-success text-white">
                <div class="card-body text-center py-4">
                  <h2 class="display-4 fw-bold mb-1">' . $stats['speakers'] . '</h2>
                  <p class="mb-0 opacity-75">🎤 Speakers</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-md-4 col-lg-2">
            <a href="/conference-admin/committee" class="text-decoration-none">
              <div class="card border-0 shadow-sm h-100 bg-info text-white">
                <div class="card-body text-center py-4">
                  <h2 class="display-4 fw-bold mb-1 text-white">' . $stats['committee'] . '</h2>
                  <p class="mb-0 opacity-75">👥 Committee</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-md-4 col-lg-2">
            <a href="#conference-forms" class="text-decoration-none">
              <div class="card border-0 shadow-sm h-100 bg-warning text-dark">
                <div class="card-body text-center py-4">
                  <h2 class="display-4 fw-bold mb-1">' . $stats['webforms'] . '</h2>
                  <p class="mb-0 opacity-75">📋 Webforms</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-md-4 col-lg-2">
            <a href="/conference-admin/conference/' . $conference_id . '/submissions" class="text-decoration-none">
              <div class="card border-0 shadow-sm h-100 bg-danger text-white">
                <div class="card-body text-center py-4">
                  <h2 class="display-4 fw-bold mb-1">' . $stats['total_submissions'] . '</h2>
                  <p class="mb-0 opacity-75">📝 Submissions</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-md-4 col-lg-2">
            <a href="/conference-admin/conference/' . $conference_id . '/abstracts" class="text-decoration-none">
              <div class="card border-0 shadow-sm h-100 bg-primary text-white">
                <div class="card-body text-center py-4">
                  <h2 class="display-4 fw-bold mb-1 text-white">' . $stats['abstracts'] . '</h2>
                  <p class="mb-0 opacity-75">📄 Abstracts</p>
                </div>
              </div>
            </a>
          </div>
          <div class="col-md-4 col-lg-2">
            <a href="/conference-admin/conference/' . $conference_id . '/participants" class="text-decoration-none">
              <div class="card border-0 shadow-sm h-100 bg-dark text-white">
                <div class="card-body text-center py-4">
                  <h2 class="display-4 fw-bold mb-1 text-white">' . $participant_counts['total'] . '</h2>
                  <p class="mb-0 opacity-75">👤 Participants</p>
                </div>
              </div>
            </a>
          </div>
        </div>
      </div>',
    ];
    
    // Conference details
    $build['details'] = [
      '#markup' => $this->renderConferenceDetails($node),
    ];
    
    // Webforms section
    $build['webforms'] = [
      '#markup' => $this->renderConferenceWebforms($node, $stats['webform_details']),
    ];
    
    // Report Management section
    $build['report_management'] = [
      '#markup' => $this->renderReportManagement($conference_id),
    ];
    
    return $build;
  }
  
  /**
   * Render report management section.
   */
  protected function renderReportManagement($conference_id) {
    $report_service = \Drupal::service('avt_conference.report_assignment');
    $managers = $report_service->getConferenceReportManagers($conference_id);
    
    $html = '<div class="dashboard-section" id="report-management">
      <h2>📊 Report Management</h2>
      <div class="card">
        <div class="card-body">';
    
    if (empty($managers)) {
      $html .= '<p>No report managers assigned to this conference yet.</p>
        <p><a href="/conference-admin/conference/' . $conference_id . '/assign-report-manager" class="btn btn-primary">➕ Assign Report Manager</a></p>';
    } else {
      $html .= '<div class="mb-3">
        <p><strong>Assigned Report Managers:</strong> ' . count($managers) . '</p>
        <ul class="list-group mb-3">';
      
      foreach ($managers as $manager_data) {
        $user = $manager_data['user'];
        $permissions = $manager_data['permissions'];
        
        $permission_badges = '';
        if (isset($permissions['export_csv']) && $permissions['export_csv']) {
          $permission_badges .= '<span class="badge badge-success">📥 CSV</span> ';
        }
        if (isset($permissions['export_pdf']) && $permissions['export_pdf']) {
          $permission_badges .= '<span class="badge badge-info">📄 PDF</span>';
        }
        
        $html .= '<li class="list-group-item">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <strong>' . htmlspecialchars($user->getDisplayName()) . '</strong><br>
              <small>' . htmlspecialchars($user->getEmail()) . '</small><br>
              ' . $permission_badges . '
            </div>
          </div>
        </li>';
      }
      
      $html .= '</ul>
        <div class="btn-group">
          <a href="/conference-admin/conference/' . $conference_id . '/assign-report-manager" class="btn btn-primary">➕ Assign Another</a>
          <a href="/conference-admin/conference/' . $conference_id . '/report-managers" class="btn btn-outline-primary">👥 Manage All</a>
        </div>';
    }
    
    $html .= '</div>
      </div>
    </div>';
    
    return $html;
  }
  
  /**
   * Get statistics for a specific conference.
   */
  protected function getConferenceStatistics(NodeInterface $conference) {
    $conference_id = $conference->id();
    $stats = [
      'speakers' => 0,
      'committee' => 0,
      'webforms' => 0,
      'total_submissions' => 0,
      'abstracts' => 0,
      'webform_details' => [],
    ];
    
    // Count speakers for this conference
    $speaker_query = \Drupal::entityQuery('node')
      ->condition('type', 'conference_speaker')
      ->condition('field_speaker_conference', $conference_id)
      ->accessCheck(FALSE);
    $stats['speakers'] = count($speaker_query->execute());
    
    // Count committee members for this conference
    $committee_query = \Drupal::entityQuery('node')
      ->condition('type', 'committee_member')
      ->accessCheck(FALSE);
    $stats['committee'] = count($committee_query->execute());
    
    // Get webforms linked to this conference - IMPROVED LOGIC
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    
    // Track which webforms we've already added (to avoid duplicates)
    $processed_webforms = [];
    $webform_details = [];
    
    // Get ALL webforms assigned to this conference via third-party settings (SINGLE SOURCE)
    $all_webforms = $webform_storage->loadMultiple();
    foreach ($all_webforms as $webform_id => $webform) {
      // Check if this webform is assigned to this conference
      $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      if ($assigned_conference == $conference_id) {
        // Get form type and priority from third-party settings
        $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type', 'other');
        $priority = $webform->getThirdPartySetting('avt_conference', 'display_priority', 50);
        
        // Map form type to icon
        $icon_map = [
          'registration' => '📝',
          'abstract' => '📄',
          'travel' => '✈️',
          'payment' => '💳',
          'accommodation' => '🏨',
          'feedback' => '💬',
          'other' => '📋',
        ];
        $icon = $icon_map[$form_type] ?? '📋';
        
        $is_abstract = ($form_type === 'abstract');
        
        $submission_count = $this->getWebformSubmissionCount($webform_id, $conference_id, $form_type);
        
        if ($is_abstract) {
          $stats['abstracts'] += $submission_count;
        }
        
        $webform_details[] = [
          'id' => $webform_id,
          'label' => $webform->label(),
          'submissions' => $submission_count,
          'type' => $form_type,
          'icon' => $icon,
          'is_abstract' => $is_abstract,
          'priority' => $priority,
        ];
        
        $stats['webforms']++;
        $stats['total_submissions'] += $submission_count;
      }
    }
    
    // Sort webforms by priority
    usort($webform_details, function($a, $b) {
      return $a['priority'] - $b['priority'];
    });
    
    $stats['webform_details'] = $webform_details;
    
    return $stats;
  }
  
  /**
   * Get submission count for a webform.
   */
  protected function getWebformSubmissionCount($webform_id, $conference_id, $type) {
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    
    // Count total submissions for all webform types
    $submission_query = $submission_storage->getQuery()
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    return count($submission_query->execute());
  }
  
  /**
   * Render conference details section.
   */
  protected function renderConferenceDetails(NodeInterface $conference) {
    $start_date = 'Not set';
    $end_date = 'Not set';
    
    if ($conference->hasField('field_conference_dates') && !$conference->get('field_conference_dates')->isEmpty()) {
      $dates = $conference->get('field_conference_dates')->first();
      if ($dates) {
        $start_date = date('F d, Y', strtotime($dates->get('value')->getValue()));
        $end_date = date('F d, Y', strtotime($dates->get('end_value')->getValue()));
      }
    }
    
    $location = $conference->hasField('field_venue') && !$conference->get('field_venue')->isEmpty() 
      ? htmlspecialchars($conference->get('field_venue')->value)
      : 'Not set';
    
    $description = $conference->hasField('body') && !$conference->get('body')->isEmpty() 
      ? $conference->get('body')->value
      : 'No description available.';
    
    $status = $conference->isPublished() 
      ? '<span class="badge bg-success">✅ Published</span>' 
      : '<span class="badge bg-warning">⚠️ Draft</span>';
    
    return '<div class="row mb-4">
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white border-bottom">
            <h3 class="mb-0">📋 Conference Details</h3>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-3">
                <div class="p-3 bg-light rounded">
                  <small class="text-muted d-block mb-1">📅 Start Date</small>
                  <strong>' . $start_date . '</strong>
                </div>
              </div>
              <div class="col-md-3">
                <div class="p-3 bg-light rounded">
                  <small class="text-muted d-block mb-1">📅 End Date</small>
                  <strong>' . $end_date . '</strong>
                </div>
              </div>
              <div class="col-md-4">
                <div class="p-3 bg-light rounded">
                  <small class="text-muted d-block mb-1">📍 Location</small>
                  <strong>' . $location . '</strong>
                </div>
              </div>
              <div class="col-md-2">
                <div class="p-3 bg-light rounded">
                  <small class="text-muted d-block mb-1">🔖 Status</small>
                  ' . $status . '
                </div>
              </div>
            </div>
            <hr class="my-4">
            <div>
              <h5 class="mb-3">📝 Description</h5>
              <div class="text-muted">' . $description . '</div>
            </div>
          </div>
        </div>
      </div>
    </div>';
  }
  
  /**
   * Render conference webforms section.
   */
  protected function renderConferenceWebforms(NodeInterface $conference, array $webform_details) {
    $conference_id = $conference->id();
    
    if (empty($webform_details)) {
      return '<div class="row mb-4">
        <div class="col-12">
          <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">
              <div class="display-1 mb-3">📋</div>
              <h3>No Forms Linked</h3>
              <p class="text-muted">No webforms are currently linked to this conference.</p>
              <p class="text-muted mt-2">Link forms by:</p>
              <ul class="text-muted text-start" style="max-width: 500px; margin: 0 auto;">
                <li>Selecting forms in the conference edit page (Registration, Abstract, Travel fields)</li>
                <li>Assigning forms to this conference in webform settings under "Assign to Conference"</li>
              </ul>
              <a href="/admin/webform" class="btn btn-primary mt-3">Browse Webforms</a>
            </div>
          </div>
        </div>
      </div>';
    }
    
    // Separate forms by type for better organization
    // Main forms: Registration (10) and Abstract (20)
    // Other forms: Payment (30) and Other (50+)
    $main_forms = [];
    $other_forms = [];
    
    foreach ($webform_details as $webform) {
      $type = $webform['type'] ?? 'other';
      if (in_array($type, ['registration', 'abstract'])) {
        $main_forms[] = $webform;
      } else {
        $other_forms[] = $webform;
      }
    }
    
    $output = '<div class="row mb-4" id="conference-forms">
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white border-bottom">
            <h3 class="mb-0">📋 Conference Forms & Submissions</h3>
            <p class="text-muted mb-0 mt-2">Click on any form to view and manage its submissions.</p>
          </div>
          <div class="card-body">';
    
    // Show Main forms (Registration & Abstract)
    if (!empty($main_forms)) {
      $output .= '<h4 class="mb-3 text-primary">🎯 Primary Forms</h4>
            <p class="text-muted small mb-3">Essential conference forms - Registration and Abstract submissions.</p>
            <div class="row g-3 mb-4">';
      
      foreach ($main_forms as $webform) {
        $output .= '<div class="col-md-4">' . $this->renderWebformCard($webform, $conference_id) . '</div>';
      }
      
      $output .= '</div>';
    }
    
    // Show Other forms (Payment, Travel, Accommodation, Feedback, etc.)
    if (!empty($other_forms)) {
      $output .= '<hr class="my-4">
            <h4 class="mb-3 text-secondary">📑 Supporting Forms</h4>
            <p class="text-muted small mb-3">Payment, travel, accommodation, feedback, and other conference services.</p>
            <div class="row g-3">';
      
      foreach ($other_forms as $webform) {
        $output .= '<div class="col-md-4">' . $this->renderWebformCard($webform, $conference_id) . '</div>';
      }
      
      $output .= '</div>';
    }
    
    $output .= '</div>
        </div>
      </div>
    </div>';
    
    return $output;
  }
  
  /**
   * Render individual webform card.
   */
  protected function renderWebformCard($webform, $conference_id) {
    $icon = isset($webform['icon']) ? $webform['icon'] : '📋';
    $type = isset($webform['type']) ? $webform['type'] : 'other';
    $is_abstract = isset($webform['is_abstract']) ? $webform['is_abstract'] : false;
    
    // Set card styling based on type
    $badge_color = 'info';
    $border_color = 'border-info';
    
    if ($is_abstract) {
      $badge_color = 'primary';
      $border_color = 'border-primary';
    } elseif ($type === 'registration') {
      $badge_color = 'success';
      $border_color = 'border-success';
    } elseif ($type === 'travel') {
      $badge_color = 'warning';
      $border_color = 'border-warning';
    } elseif ($type === 'payment') {
      $badge_color = 'danger';
      $border_color = 'border-danger';
    }
    
    $card = '<div class="card h-100 shadow-sm ' . $border_color . ' border-2">
        <div class="card-header bg-' . $badge_color . ' bg-opacity-10 border-bottom">
          <h5 class="mb-0 text-white">' . $icon . ' ' . htmlspecialchars($webform['label']) . '</h5>
        </div>
        <div class="card-body">
          <div class="text-center mb-3 p-3 bg-light rounded">
            <div class="display-4 fw-bold text-' . $badge_color . '">' . $webform['submissions'] . '</div>
            <div class="text-muted">Total Submissions</div>
          </div>
          <div class="d-grid gap-2">';
    
    // Different actions for abstract forms vs regular forms
    if ($is_abstract) {
      $card .= '
            <a href="/conference-admin/conference/' . $conference_id . '/abstracts" class="btn btn-primary">
              <i class="bi bi-card-checklist"></i> Manage Abstracts
            </a>
            <a href="/admin/webform/manage/' . $webform['id'] . '/results/submissions" class="btn btn-outline-secondary">
              <i class="bi bi-download"></i> Export Data
            </a>';
    } else {
      $card .= '
            <a href="/conference-admin/webforms/' . $webform['id'] . '" class="btn btn-primary">
              <i class="bi bi-eye"></i> View Submissions
            </a>
            <a href="/admin/webform/manage/' . $webform['id'] . '/results/submissions" class="btn btn-outline-secondary">
              <i class="bi bi-download"></i> Export Data
            </a>';
    }
    
    $card .= '</div>
        </div>
      </div>';
    
    return $card;
  }

  /**
   * Get conference title for route title.
   */
  public function getConferenceTitle(NodeInterface $node) {
    return $node->getTitle();
  }

  /**
   * Add new speaker.
   */
  public function addSpeaker() {
    // Create a new speaker node
    $node = Node::create(['type' => 'conference_speaker']);
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎤 Add Speaker</h1>
          <p>Add a new speaker to the conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Edit speaker.
   */
  public function editSpeaker(NodeInterface $node) {
    // Verify this is a speaker node
    if ($node->bundle() !== 'conference_speaker') {
      throw new NotFoundHttpException();
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Speaker</h1>
          <p>Update speaker information</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/speakers" class="btn btn-secondary">← Back to Speakers</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Delete speaker.
   */
  public function deleteSpeaker(NodeInterface $node) {
    // Verify this is a speaker node
    if ($node->bundle() !== 'conference_speaker') {
      throw new NotFoundHttpException();
    }
    
    // Get the delete form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'delete');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗑️ Delete Speaker</h1>
          <p>Confirm deletion of speaker</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    return $build;
  }

  /**
   * View speaker details.
   */
  public function viewSpeaker(NodeInterface $node) {
    // Verify this is a speaker node
    if ($node->bundle() !== 'conference_speaker') {
      throw new NotFoundHttpException();
    } 
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎤 ' . htmlspecialchars($node->getTitle()) . '</h1>
          <p>Speaker Details</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="admin-links mb-3">
          <a href="/node/' . $node->id() . '/edit" class="btn btn-primary">✏️ Edit</a>
          <a href="/node/' . $node->id() . '/delete" class="btn btn-danger">🗑️ Delete</a>
          <a href="/conference-admin/speakers" class="btn btn-secondary">← Back to List</a>
        </div>
      </div>',
    ];
    
    // Get all field values
    $conference_name = 'N/A';
    if ($node->hasField('field_speaker_conference') && !$node->get('field_speaker_conference')->isEmpty()) {
      $conference = $node->get('field_speaker_conference')->entity;
      if ($conference) {
        $conference_name = $conference->getTitle();
      }
    }
    
    $email = $node->hasField('field_email') && !$node->get('field_email')->isEmpty() 
      ? $node->get('field_email')->value : 'N/A';
    
    $organization = $node->hasField('field_organization_affiliation') && !$node->get('field_organization_affiliation')->isEmpty() 
      ? $node->get('field_organization_affiliation')->value : 'N/A';
    
    $session_title = $node->hasField('field_session_title') && !$node->get('field_session_title')->isEmpty() 
      ? $node->get('field_session_title')->value : 'N/A';
    
    $session_datetime = 'N/A';
    if ($node->hasField('field_session_datetime') && !$node->get('field_session_datetime')->isEmpty()) {
      $datetime = $node->get('field_session_datetime')->value;
      if ($datetime) {
        $session_datetime = \Drupal::service('date.formatter')->format(
          strtotime($datetime),
          'custom',
          'd M Y, h:i A'
        );
      }
    }
    
    $session_abstract = $node->hasField('field_session_abstract') && !$node->get('field_session_abstract')->isEmpty() 
      ? $node->get('field_session_abstract')->value : 'N/A';
    
    $expertise = $node->hasField('field_speaker_expertise') && !$node->get('field_speaker_expertise')->isEmpty() 
      ? $node->get('field_speaker_expertise')->value : 'N/A';
    
    $category = 'N/A';
    if ($node->hasField('field_speaker_category') && !$node->get('field_speaker_category')->isEmpty()) {
      $category_term = $node->get('field_speaker_category')->entity;
      if ($category_term) {
        $category = $category_term->getName();
      }
    }
    
    $bio = '';
    if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
      $bio = $node->get('body')->processed;
    }
    
    $status = $node->isPublished() ? '<span class="badge bg-success">✅ Published</span>' : '<span class="badge bg-warning text-dark">📝 Draft</span>';
    
    // Get thumbnail
    $thumbnail_html = '';
    if ($node->hasField('field_thumbnail') && !$node->get('field_thumbnail')->isEmpty()) {
      $media = $node->get('field_thumbnail')->entity;
      if ($media && $media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
        $file = $media->get('field_media_image')->entity;
        if ($file) {
          $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
          $thumbnail_html = '<img src="' . htmlspecialchars($url) . '" alt="Speaker Photo" class="img-fluid rounded" style="max-width: 200px;">';
        }
      }
    }
    
    $content = '<div class="dashboard-section">
      <div class="row">
        <div class="col-md-8">
          <h3 class="mb-4">📋 Speaker Information</h3>
          
          <div class="info-grid">
            <div class="info-item">
              <div class="info-label">📊 Conference</div>
              <div class="info-value"><strong>' . htmlspecialchars($conference_name) . '</strong></div>
            </div>
            
            <div class="info-item">
              <div class="info-label">📧 Email</div>
              <div class="info-value"><a href="mailto:' . htmlspecialchars($email) . '">' . htmlspecialchars($email) . '</a></div>
            </div>
            
            <div class="info-item">
              <div class="info-label">🏢 Organization</div>
              <div class="info-value">' . htmlspecialchars($organization) . '</div>
            </div>
            
            <div class="info-item">
              <div class="info-label">🏷️ Category</div>
              <div class="info-value">' . htmlspecialchars($category) . '</div>
            </div>
            
            <div class="info-item">
              <div class="info-label">📊 Status</div>
              <div class="info-value">' . $status . '</div>
            </div>
          </div>
          
          <hr class="my-4">
          
          <h3 class="mb-3">🎯 Session Details</h3>
          
          <div class="info-grid">
            <div class="info-item full-width">
              <div class="info-label">📝 Session Title</div>
              <div class="info-value"><strong>' . htmlspecialchars($session_title) . '</strong></div>
            </div>
            
            <div class="info-item full-width">
              <div class="info-label">📅 Session Date & Time</div>
              <div class="info-value">' . htmlspecialchars($session_datetime) . '</div>
            </div>
            
            <div class="info-item full-width">
              <div class="info-label">📄 Session Abstract</div>
              <div class="info-value">' . nl2br(htmlspecialchars($session_abstract)) . '</div>
            </div>
          </div>
          
          ' . ($expertise !== 'N/A' ? '
          <hr class="my-4">
          <h3 class="mb-3">💡 Expertise</h3>
          <div class="content-box">
            ' . nl2br(htmlspecialchars($expertise)) . '
          </div>' : '') . '
          
          ' . ($bio !== '' ? '
          <hr class="my-4">
          <h3 class="mb-3">👤 Biography</h3>
          <div class="content-box">
            ' . $bio . '
          </div>' : '') . '
          
        </div>
        
        <div class="col-md-4">
          ' . ($thumbnail_html !== '' ? '
          <div class="card mb-3">
            <div class="card-body text-center">
              <h5 class="card-title mb-3">📷 Speaker Photo</h5>
              ' . $thumbnail_html . '
            </div>
          </div>' : '') . '
          
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">ℹ️ Quick Info</h5>
              <ul class="list-unstyled mb-0">
                <li class="mb-2"><strong>Created:</strong><br>' . \Drupal::service('date.formatter')->format($node->getCreatedTime(), 'medium') . '</li>
                <li class="mb-2"><strong>Updated:</strong><br>' . \Drupal::service('date.formatter')->format($node->getChangedTime(), 'medium') . '</li>
                <li><strong>Author:</strong><br>' . $node->getOwner()->getDisplayName() . '</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>';
    
    $build['content'] = [
      '#markup' => Markup::create($content),
    ];
    
    return $build;
  }

  /**
   * Get speaker title for route title.
   */
  public function getSpeakerTitle(NodeInterface $node) {
    return $node->getTitle();
  }

  /**
   * Add new committee member.
   */
  public function addCommittee() {
    // Create a new committee node
    $node = Node::create(['type' => 'conference_committee']);
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 Add Committee Member</h1>
          <p>Add a new committee member to the conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/committee" class="btn btn-secondary">← Back to Committee</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Edit committee member.
   */
  public function editCommittee(NodeInterface $node) {
    // Verify this is a committee node
    if ($node->bundle() !== 'conference_committee') {
      throw new NotFoundHttpException();
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Committee Member</h1>
          <p>Update committee member information</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/committee" class="btn btn-secondary">← Back to Committee</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Delete committee member.
   */
  public function deleteCommittee(NodeInterface $node) {
    // Verify this is a committee node
    if ($node->bundle() !== 'conference_committee') {
      throw new NotFoundHttpException();
    }
    
    // Get the delete form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'delete');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗑️ Delete Committee Member</h1>
          <p>Confirm deletion of committee member</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    return $build;
  }

  /**
   * View committee member details.
   */
  public function viewCommittee(NodeInterface $node) {
    // Verify this is a committee node
    if ($node->bundle() !== 'conference_committee') {
      throw new NotFoundHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Header
    $build['header'] = [
      '#markup' => Markup::create('<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 ' . htmlspecialchars($node->getTitle()) . '</h1>
          <p>Committee Member Details</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>'),
    ];
    
    // Action buttons
    $build['actions'] = [
      '#markup' => Markup::create('<div class="admin-actions mb-4">
        <a href="/node/' . $node->id() . '/edit" class="btn btn-primary">✏️ Edit</a>
        <a href="/node/' . $node->id() . '/delete" class="btn btn-danger">🗑️ Delete</a>
        <a href="/conference-admin/committee" class="btn btn-secondary">← Back to List</a>
      </div>'),
    ];
    
    // Get field values
    $conference_name = 'Not Assigned';
    if ($node->hasField('field_committee_conference') && !$node->get('field_committee_conference')->isEmpty()) {
      $conference = $node->get('field_committee_conference')->entity;
      if ($conference) {
        $conference_name = $conference->getTitle();
      }
    }
    
    $email = $node->hasField('field_email') && !$node->get('field_email')->isEmpty() 
      ? $node->get('field_email')->value 
      : 'Not provided';
    
    $institution = $node->hasField('field_institution_organization') && !$node->get('field_institution_organization')->isEmpty() 
      ? $node->get('field_institution_organization')->value 
      : 'Not provided';
    
    $role = $node->hasField('field_committee_role') && !$node->get('field_committee_role')->isEmpty() 
      ? $node->get('field_committee_role')->value 
      : 'Not specified';
    
    $bio = '';
    if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
      $bio = $node->get('body')->processed;
    }
    
    $thumbnail_html = '';
    if ($node->hasField('field_thumbnail') && !$node->get('field_thumbnail')->isEmpty()) {
      $media = $node->get('field_thumbnail')->entity;
      if ($media && $media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
        $file = $media->get('field_media_image')->entity;
        if ($file) {
          $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
          $thumbnail_html = '<img src="' . htmlspecialchars($url) . '" alt="' . htmlspecialchars($node->getTitle()) . '" class="img-fluid rounded shadow-sm mb-3">';
        }
      }
    }
    
    $status_badge = $node->isPublished() 
      ? '<span class="badge bg-success">Published</span>' 
      : '<span class="badge bg-warning">Draft</span>';
    
    // Format dates
    $created = date('F j, Y', $node->getCreatedTime());
    $changed = date('F j, Y', $node->getChangedTime());
    $author = $node->getOwner()->getDisplayName();
    
    // Build content
    $content = '<div class="container-fluid mt-4">
      <div class="row">
        <!-- Main Content -->
        <div class="col-md-8">
          <div class="card shadow-sm mb-4">
            <div class="card-body">
              <h2 class="card-title mb-4">Committee Member Information</h2>
              
              <div class="info-grid">
                <div class="info-item">
                  <div class="info-label">🎓 Conference</div>
                  <div class="info-value">' . htmlspecialchars($conference_name) . '</div>
                </div>
                
                <div class="info-item">
                  <div class="info-label">👤 Role/Position</div>
                  <div class="info-value">' . htmlspecialchars($role) . '</div>
                </div>
                
                <div class="info-item">
                  <div class="info-label">📧 Email</div>
                  <div class="info-value">
                    ' . ($email !== 'Not provided' ? '<a href="mailto:' . htmlspecialchars($email) . '">' . htmlspecialchars($email) . '</a>' : $email) . '
                  </div>
                </div>
                
                <div class="info-item">
                  <div class="info-label">🏢 Institution/Organization</div>
                  <div class="info-value">' . htmlspecialchars($institution) . '</div>
                </div>
              </div>
            </div>
          </div>';
    
    if (!empty($bio)) {
      $content .= '<div class="card shadow-sm mb-4">
        <div class="card-body">
          <h3 class="card-title">📝 Biography</h3>
          <div class="content-box">' . $bio . '</div>
        </div>
      </div>';
    }
    
    $content .= '
        </div>
        
        <!-- Sidebar -->
        <div class="col-md-4">
          <div class="card shadow-sm mb-4">
            <div class="card-body text-center">';
    
    if (!empty($thumbnail_html)) {
      $content .= $thumbnail_html;
    } else {
      $content .= '<div class="no-photo-placeholder mb-3">
        <i class="fas fa-user-circle" style="font-size: 120px; color: #dee2e6;"></i>
        <p class="text-muted mt-2">No photo available</p>
      </div>';
    }
    
    $content .= '
              <h3>' . htmlspecialchars($node->getTitle()) . '</h3>
              <p class="text-muted">' . htmlspecialchars($role) . '</p>
              <div class="mb-3">' . $status_badge . '</div>
            </div>
          </div>
          
          <div class="card shadow-sm">
            <div class="card-body">
              <h4 class="card-title">ℹ️ Quick Info</h4>
              <div class="info-grid">
                <div class="info-item">
                  <div class="info-label">Conference</div>
                  <div class="info-value">' . htmlspecialchars($conference_name) . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Institution</div>
                  <div class="info-value">' . htmlspecialchars($institution) . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Created</div>
                  <div class="info-value">' . $created . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Updated</div>
                  <div class="info-value">' . $changed . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Author</div>
                  <div class="info-value">' . htmlspecialchars($author) . '</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>';
    
    $build['content'] = [
      '#markup' => Markup::create($content),
    ];
    
    return $build;
  }

  /**
   * Get committee member title for route title.
   */
  public function getCommitteeTitle(NodeInterface $node) {
    return $node->getTitle();
  }

  /**
   * Check if current user has access to manage this conference.
   * 
   * @param \Drupal\node\NodeInterface $node
   *   The conference node.
   * 
   * @return bool
   *   TRUE if user has access, FALSE otherwise.
   */
  protected function hasConferenceAccess(NodeInterface $node) {
    $current_user = \Drupal::currentUser();
    
    // Admin (uid 1) always has access
    if ($current_user->id() == 1) {
      return TRUE;
    }
    
    // Check if field_assigned_conference_admins exists and has values
    if ($node->hasField('field_assigned_conference_admins') && !$node->get('field_assigned_conference_admins')->isEmpty()) {
      // Field has values - check if current user is in the list
      $assigned_admins = $node->get('field_assigned_conference_admins')->getValue();
      $assigned_uids = array_column($assigned_admins, 'target_id');
      
      return in_array($current_user->id(), $assigned_uids);
    }
    
    // Field is empty - no access (only assigned admins can access)
    return FALSE;
  }

}
