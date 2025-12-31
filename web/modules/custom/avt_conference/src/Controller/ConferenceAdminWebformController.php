<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;
use Drupal\node\Entity\Node;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Controller for Conference Admin webform management.
 */
class ConferenceAdminWebformController extends ControllerBase {

  /**
   * List all webforms with statistics.
   */
  public function webformsList() {
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Get filter parameters
    $conference_filter = \Drupal::request()->query->get('conference');
    $search_name = \Drupal::request()->query->get('search_name');
    $status_filter = \Drupal::request()->query->get('status');
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📋 Manage Forms</h1>
          <p>Manage all conference webforms and submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['filters'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'content' => ['#markup' => \Drupal\Core\Render\Markup::create($this->getSearchFilters($conference_filter, $search_name, $status_filter))],
    ];
    
    $build['webforms'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'content' => ['#markup' => \Drupal\Core\Render\Markup::create($this->getWebformsTable($conference_filter, $search_name, $status_filter))],
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        <a href="/admin/webform/add" class="btn btn-primary">➕ Create New Webform</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Get search filters form.
   */
  protected function getSearchFilters($conference_filter = NULL, $search_name = '', $status_filter = NULL) {
    $current_user = \Drupal::currentUser();
    $accessible_conference_ids = $this->getAccessibleConferenceIds($current_user);
    
    // Load accessible conferences
    $conferences = Node::loadMultiple($accessible_conference_ids);
    
    $conference_options = '<option value="">All Conferences</option>';
    foreach ($conferences as $conference) {
      $selected = ($conference_filter == $conference->id()) ? 'selected' : '';
      $conference_options .= '<option value="' . $conference->id() . '" ' . $selected . '>' . htmlspecialchars($conference->getTitle()) . '</option>';
    }
    
    $output = '<div class="filter-section mb-4">
      <form method="get" action="/conference-admin/webforms" class="row g-3">
        <div class="col-md-4">
          <label for="conference" class="form-label">🎓 Conference</label>
          <select name="conference" id="conference" class="form-select">
            ' . $conference_options . '
          </select>
        </div>
        
        <div class="col-md-3">
          <label for="search_name" class="form-label">🔍 Webform Name</label>
          <input type="text" name="search_name" id="search_name" class="form-control" 
                 placeholder="Search by name..." value="' . htmlspecialchars($search_name) . '">
        </div>
        
        <div class="col-md-3">
          <label for="status" class="form-label">📊 Status</label>
          <select name="status" id="status" class="form-select">
            <option value="">All Status</option>
            <option value="open" ' . ($status_filter === 'open' ? 'selected' : '') . '>Open</option>
            <option value="closed" ' . ($status_filter === 'closed' ? 'selected' : '') . '>Closed</option>
          </select>
        </div>
        
        <div class="col-md-2">
          <label class="form-label d-block">&nbsp;</label>
          <button type="submit" class="btn btn-primary w-100 mb-2">
            🔍 Search
          </button>
          <a href="/conference-admin/webforms" class="btn btn-outline-secondary w-100">
            ✖️ Clear
          </a>
        </div>
      </form>
    </div>';
    
    return $output;
  }

  /**
   * Get webforms table with statistics.
   */
  protected function getWebformsTable($conference_filter = NULL, $search_name = '', $status_filter = NULL) {
    $database = \Drupal::database();
    $current_user = \Drupal::currentUser();
    
    // Get accessible conference IDs
    $accessible_conference_ids = $this->getAccessibleConferenceIds($current_user);
    
    // Load all webforms
    $webforms = Webform::loadMultiple();
    
    if (empty($webforms)) {
      return '<p>No webforms found. <a href="/admin/webform/add" class="btn btn-primary">Create your first webform</a></p>';
    }
    
    $filtered_webforms = [];
    
    // Build a map of webform_id => conference_id from single source (third-party settings)
    $webform_conference_map = [];
    
    if (!empty($accessible_conference_ids)) {
      $all_webforms = $webform_storage->loadMultiple();
      
      foreach ($all_webforms as $webform_id => $webform) {
        $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        if ($assigned_conference && in_array($assigned_conference, $accessible_conference_ids)) {
          $webform_conference_map[$webform_id] = $assigned_conference;
        }
      }
    }
    
    // Filter webforms based on conference access and search criteria
    foreach ($webforms as $webform_id => $webform) {
      // Check if webform is assigned to any accessible conference
      $webform_conference_id = isset($webform_conference_map[$webform_id]) ? $webform_conference_map[$webform_id] : NULL;
      
      if ($webform_conference_id) {
        // If webform is linked to a specific conference, check access
        if (!in_array($webform_conference_id, $accessible_conference_ids)) {
          continue; // Skip if user doesn't have access to this conference
        }
        
        // Apply conference filter
        if ($conference_filter && $webform_conference_id != $conference_filter) {
          continue;
        }
      }
      // If no conference has this webform, skip it (unless admin and no filter)
      elseif ($current_user->id() != 1 || $conference_filter) {
        continue;
      }
      
      // Apply name search filter
      if (!empty($search_name) && stripos($webform->label(), $search_name) === false && stripos($webform_id, $search_name) === false) {
        continue;
      }
      
      // Apply status filter
      if (!empty($status_filter)) {
        if ($status_filter === 'open' && !$webform->isOpen()) {
          continue;
        }
        if ($status_filter === 'closed' && $webform->isOpen()) {
          continue;
        }
      }
      
      $filtered_webforms[$webform_id] = [
        'webform' => $webform,
        'conference_id' => $webform_conference_id,
      ];
    }
    
    if (empty($filtered_webforms)) {
      return '<div class="alert alert-info">No webforms found matching your criteria.</div>';
    }
    
    // Get conference names for display
    $conference_names = [];
    if (!empty($accessible_conference_ids)) {
      $conferences = Node::loadMultiple($accessible_conference_ids);
      foreach ($conferences as $conf) {
        $conference_names[$conf->id()] = $conf->getTitle();
      }
    }
    
    $results_count = count($filtered_webforms);
    $output = '<div class="table-responsive">';
    $output .= '<div class="mb-3"><strong>Found ' . $results_count . ' webform(s)</strong></div>';
    $output .= '<table class="table table-striped table-hover">';
    $output .= '<thead class="table-dark">
      <tr>
        <th>Webform</th>
        <th>Conference</th>
        <th>Description</th>
        <th>Status</th>
        <th>Submissions</th>
        <th>Actions</th>
      </tr>
    </thead><tbody>';
    
    foreach ($filtered_webforms as $webform_id => $item) {
      $webform = $item['webform'];
      $conf_id = $item['conference_id'];
      
      // Get submission count
      $count = $database->select('webform_submission', 'ws')
        ->condition('webform_id', $webform_id)
        ->countQuery()
        ->execute()
        ->fetchField();
      
      $status = $webform->isOpen() ? '<span class="badge bg-success">Open</span>' : '<span class="badge bg-warning">Closed</span>';
      $description = $webform->get('description') ?: '-';
      $conference_name = $conf_id && isset($conference_names[$conf_id]) ? $conference_names[$conf_id] : 'Not Assigned';
      
      $output .= '<tr>';
      $output .= '<td><strong>' . htmlspecialchars($webform->label()) . '</strong></td>';
      $output .= '<td>' . htmlspecialchars($conference_name) . '</td>';
      $output .= '<td>' . htmlspecialchars($description) . '</td>';
      $output .= '<td>' . $status . '</td>';
      $output .= '<td><span class="badge bg-info">' . $count . '</span></td>';
      $output .= '<td>
        <a href="/conference-admin/webforms/' . $webform_id . '" class="btn btn-sm btn-info">View Details</a>
        <a href="/admin/webform/manage/' . $webform_id . '" class="btn btn-sm btn-secondary">Settings</a>
      </td>';
      $output .= '</tr>';
    }
    
    $output .= '</tbody></table>';
    $output .= '</div>';
    
    return $output;
  }

  /**
   * Get accessible conference IDs for current user.
   */
  protected function getAccessibleConferenceIds($current_user) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    $conferences = \Drupal\node\Entity\Node::loadMultiple($nids);
    
    $accessible_ids = [];
    
    foreach ($conferences as $conference) {
      // Admin sees all
      if ($current_user->id() == 1) {
        $accessible_ids[] = $conference->id();
        continue;
      }
      
      // Check if field_assigned_conference_admins exists and has values
      if ($conference->hasField('field_assigned_conference_admins') && !$conference->get('field_assigned_conference_admins')->isEmpty()) {
        $assigned_admins = $conference->get('field_assigned_conference_admins')->getValue();
        $assigned_uids = array_column($assigned_admins, 'target_id');
        
        if (in_array($current_user->id(), $assigned_uids)) {
          $accessible_ids[] = $conference->id();
        }
      }
    }
    
    return $accessible_ids;
  }

  /**
   * View submission details.
   */
  public function viewSubmission(Webform $webform, WebformSubmission $webform_submission) {
    // Verify submission belongs to this webform
    if ($webform_submission->getWebform()->id() !== $webform->id()) {
      throw new NotFoundHttpException();
    }
    
    // Check if this is a payment webform - redirect to custom payment verification page
    $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    
    if ($form_type === 'payment' && $conference_id) {
      return new \Symfony\Component\HttpFoundation\RedirectResponse(
        \Drupal\Core\Url::fromRoute('avt_conference.admin_payment_view', [
          'node' => $conference_id,
          'submission_id' => $webform_submission->id(),
        ])->toString()
      );
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'avt_conference/webforms';
    
    // Get submitter info
    $user = User::load($webform_submission->getOwnerId());
    $user_name = $user ? $user->getDisplayName() : 'Anonymous';
    $user_email = $user ? $user->getEmail() : 'N/A';
    $created = date('F j, Y, g:i a', $webform_submission->getCreatedTime());
    $changed = date('F j, Y, g:i a', $webform_submission->getChangedTime());
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👁️ Submission #' . $webform_submission->id() . '</h1>
          <p>' . htmlspecialchars($webform->label()) . ' - Submitted by ' . htmlspecialchars($user_name) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="admin-actions mb-4">
        <a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $webform_submission->id() . '/edit" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>
        <a href="/conference-admin/webforms/' . $webform->id() . '" class="btn btn-secondary">← Back to Webform</a>
      </div>',
    ];
    
    // Submission meta info card
    $build['meta_info'] = [
      '#markup' => Markup::create('<div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-light">
          <h5 class="mb-0 fw-bold">📋 Submission Information</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Submission ID</label>
              <div class="fw-semibold"><span class="badge bg-primary fs-6">#' . $webform_submission->id() . '</span></div>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Submitted By</label>
              <div class="fw-semibold">' . htmlspecialchars($user_name) . '</div>
              <small class="text-muted">' . htmlspecialchars($user_email) . '</small>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Created</label>
              <div class="fw-semibold">' . $created . '</div>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Last Updated</label>
              <div class="fw-semibold">' . $changed . '</div>
            </div>
          </div>
        </div>
      </div>'),
    ];
    
    // Wrap the submission view in a styled card
    $build['submission_wrapper_start'] = [
      '#markup' => '<div class="card border-0 shadow-sm mb-4 webform-submission-view-card">
        <div class="card-header bg-info text-white">
          <h5 class="mb-0 fw-bold">📝 Submission Data</h5>
        </div>
        <div class="card-body webform-submission-view">',
    ];
    
    // Render submission data
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    $build['submission'] = $view_builder->view($webform_submission);
    
    $build['submission_wrapper_end'] = [
      '#markup' => '</div></div>',
    ];
    
    return $build;
  }

  /**
   * Edit submission.
   */
  public function editSubmission(Webform $webform, WebformSubmission $webform_submission) {
    // Verify submission belongs to this webform
    if ($webform_submission->getWebform()->id() !== $webform->id()) {
      throw new NotFoundHttpException();
    }
    
    // Check if this is a payment webform - redirect to custom payment verification page (no edit allowed)
    $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    
    if ($form_type === 'payment' && $conference_id) {
      \Drupal::messenger()->addWarning(t('Payment submissions cannot be edited directly. Use the payment verification page.'));
      return new \Symfony\Component\HttpFoundation\RedirectResponse(
        \Drupal\Core\Url::fromRoute('avt_conference.admin_payment_view', [
          'node' => $conference_id,
          'submission_id' => $webform_submission->id(),
        ])->toString()
      );
    }
    
    // Get the submission form
    $form = \Drupal::service('entity.form_builder')->getForm($webform_submission, 'edit');
    
    // Get submitter info
    $user = User::load($webform_submission->getOwnerId());
    $user_name = $user ? $user->getDisplayName() : 'Anonymous';
    $user_email = $user ? $user->getEmail() : 'N/A';
    $created = date('F j, Y, g:i a', $webform_submission->getCreatedTime());
    $changed = date('F j, Y, g:i a', $webform_submission->getChangedTime());
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'avt_conference/webforms';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Submission #' . $webform_submission->id() . '</h1>
          <p>' . htmlspecialchars($webform->label()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    // Submission meta info card
    $build['meta_info'] = [
      '#markup' => Markup::create('<div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-light">
          <h5 class="mb-0 fw-bold">📋 Submission Information</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Submission ID</label>
              <div class="fw-semibold"><span class="badge bg-primary fs-6">#' . $webform_submission->id() . '</span></div>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Submitted By</label>
              <div class="fw-semibold">' . htmlspecialchars($user_name) . '</div>
              <small class="text-muted">' . htmlspecialchars($user_email) . '</small>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Created</label>
              <div class="fw-semibold">' . $created . '</div>
            </div>
            <div class="col-md-3">
              <label class="form-label text-muted text-uppercase small fw-bold">Last Updated</label>
              <div class="fw-semibold">' . $changed . '</div>
            </div>
          </div>
        </div>
      </div>'),
    ];
    
    // Wrap the form in a styled card
    $build['form_wrapper_start'] = [
      '#markup' => '<div class="card border-0 shadow-sm mb-4 webform-submission-edit-card">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0 fw-bold">📝 Edit Form Data</h5>
        </div>
        <div class="card-body webform-submission-edit-form">',
    ];
    
    $build['form'] = $form;
    
    $build['form_wrapper_end'] = [
      '#markup' => '</div></div>',
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $webform_submission->id() . '" class="btn btn-secondary">← Back to Submission</a>
        <a href="/conference-admin/webforms/' . $webform->id() . '" class="btn btn-outline-secondary">← Back to Webform</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * View webform submissions list.
   */
  public function viewWebformSubmissions(Webform $webform) {
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $webform_id = $webform->id();
    
    // Check if this is a payment webform - redirect to custom payment dashboard
    $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    
    if ($form_type === 'payment' && $conference_id) {
      return new \Symfony\Component\HttpFoundation\RedirectResponse(
        \Drupal\Core\Url::fromRoute('avt_conference.admin_payment_dashboard', ['node' => $conference_id])->toString()
      );
    }
    $webform_title = $webform->label();
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📋 ' . htmlspecialchars($webform_title) . '</h1>
          <p>View and manage webform submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    // Get submissions count
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $webform_id)
      ->accessCheck(FALSE);
    $submission_ids = $query->execute();
    $submission_count = count($submission_ids);
    
    $build['stats'] = [
      '#markup' => '<div class="row g-3 mb-4">
          <div class="col-md-4 col-lg-3">
            <div class="card border-0 shadow-sm h-100 bg-dark text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $submission_count . '</h2>
                <p class="mb-0 opacity-75">📝 Total Submissions</p>
              </div>
            </div>
          </div>
        </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="admin-links mb-3">
          <a href="/admin/webform/manage/' . $webform_id . '/results/submissions" class="btn btn-primary">📊 View All Submissions</a>
          <a href="/admin/webform/manage/' . $webform_id . '/results/download" class="btn btn-outline-primary">⬇️ Export Data</a>
          <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
      </div>',
    ];
    
    // Show recent submissions table
    if ($submission_count > 0) {
      $submissions = $submission_storage->loadMultiple(array_slice($submission_ids, 0, 20, true));
      
      $output = '<div class="dashboard-section">
        <h2>Recent Submissions (Last 20)</h2>
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>ID</th>
                <th>Submitted</th>
                <th>User</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>';
      
      foreach ($submissions as $submission) {
        $created = date('M d, Y H:i', $submission->getCreatedTime());
        $user = $submission->getOwner();
        $user_name = $user ? $user->getDisplayName() : 'Anonymous';
        
        $output .= '<tr>
          <td>#' . $submission->id() . '</td>
          <td>' . $created . '</td>
          <td>' . htmlspecialchars($user_name) . '</td>
          <td>
            <a href="/conference-admin/webforms/' . $webform_id . '/submission/' . $submission->id() . '" class="btn btn-sm btn-info">View</a>
            <a href="/conference-admin/webforms/' . $webform_id . '/submission/' . $submission->id() . '/edit" class="btn btn-sm btn-primary">Edit</a>
          </td>
        </tr>';
      }
      
      $output .= '</tbody>
          </table>
        </div>
      </div>';
      
      $build['submissions'] = [
        '#markup' => $output,
      ];
    }
    
    return $build;
  }

  /**
   * Get webform title for route title callback.
   */
  public function getWebformTitle(Webform $webform) {
    return $webform->label();
  }

}
