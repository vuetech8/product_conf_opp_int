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
        <a href="/admin/structure/webform/add" class="btn btn-primary">➕ Create New Webform</a>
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
      return '<p>No webforms found. <a href="/admin/structure/webform/add" class="btn btn-primary">Create your first webform</a></p>';
    }
    
    $filtered_webforms = [];
    
    // Build a map of webform_id => conference_id based on actual conference field references
    $webform_conference_map = [];
    
    if (!empty($accessible_conference_ids)) {
      $conferences = Node::loadMultiple($accessible_conference_ids);
      
      foreach ($conferences as $conference) {
        $conf_id = $conference->id();
        
        // Check field_registration_form
        if ($conference->hasField('field_registration_form') && !$conference->get('field_registration_form')->isEmpty()) {
          $field_value = $conference->get('field_registration_form')->first();
          if ($field_value) {
            $webform_id = $field_value->get('target_id')->getValue();
            if ($webform_id) {
              $webform_conference_map[$webform_id] = $conf_id;
            }
          }
        }
        
        // Check field_abstract_submission_form
        if ($conference->hasField('field_abstract_submission_form') && !$conference->get('field_abstract_submission_form')->isEmpty()) {
          $field_value = $conference->get('field_abstract_submission_form')->first();
          if ($field_value) {
            $webform_id = $field_value->get('target_id')->getValue();
            if ($webform_id) {
              $webform_conference_map[$webform_id] = $conf_id;
            }
          }
        }
        
        // Check field_travel_form
        if ($conference->hasField('field_travel_form') && !$conference->get('field_travel_form')->isEmpty()) {
          $field_value = $conference->get('field_travel_form')->first();
          if ($field_value) {
            $webform_id = $field_value->get('target_id')->getValue();
            if ($webform_id) {
              $webform_conference_map[$webform_id] = $conf_id;
            }
          }
        }
      }
    }
    
    // Filter webforms based on conference access and search criteria
    foreach ($webforms as $webform_id => $webform) {
      // Check if webform is referenced by any accessible conference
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
        <a href="/admin/structure/webform/manage/' . $webform_id . '" class="btn btn-sm btn-secondary">Settings</a>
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
   * View webform details with submissions.
   */
  public function webformDetails(Webform $webform) {
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📋 ' . $webform->label() . '</h1>
          <p>Webform submissions and statistics</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['statistics'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'title' => ['#markup' => '<h2>📊 Statistics</h2>'],
      'content' => ['#markup' => $this->getWebformStatistics($webform)],
    ];
    
    $build['submissions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'title' => ['#markup' => '<h2>📝 Recent Submissions</h2>'],
      'content' => ['#markup' => $this->getSubmissionsTable($webform)],
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/webforms" class="btn btn-secondary">← Back to Webforms</a>
        <a href="/admin/structure/webform/manage/' . $webform->id() . '" class="btn btn-info">⚙️ Webform Settings</a>
        <a href="/admin/structure/webform/manage/' . $webform->id() . '/results/submissions" class="btn btn-primary">📊 All Submissions</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Get webform statistics.
   */
  protected function getWebformStatistics(Webform $webform) {
    $database = \Drupal::database();
    
    $total_submissions = $database->select('webform_submission', 'ws')
      ->condition('webform_id', $webform->id())
      ->countQuery()
      ->execute()
      ->fetchField();
    
    $today_submissions = $database->select('webform_submission', 'ws')
      ->condition('webform_id', $webform->id())
      ->condition('created', strtotime('today'), '>=')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    $week_submissions = $database->select('webform_submission', 'ws')
      ->condition('webform_id', $webform->id())
      ->condition('created', strtotime('-7 days'), '>=')
      ->countQuery()
      ->execute()
      ->fetchField();
    
    $status = $webform->isOpen() ? 'Open' : 'Closed';
    
    $output = '<div class="statistics-grid">';
    $output .= '
      <div class="stat-card">
        <div class="stat-icon">📝</div>
        <div class="stat-value">' . $total_submissions . '</div>
        <div class="stat-label">Total Submissions</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-value">' . $today_submissions . '</div>
        <div class="stat-label">Today</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">📆</div>
        <div class="stat-value">' . $week_submissions . '</div>
        <div class="stat-label">This Week</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">🔖</div>
        <div class="stat-value">' . $status . '</div>
        <div class="stat-label">Status</div>
      </div>
    ';
    $output .= '</div>';
    
    return $output;
  }

  /**
   * Get submissions table.
   */
  protected function getSubmissionsTable(Webform $webform) {
    $database = \Drupal::database();
    
    $query = $database->select('webform_submission', 'ws')
      ->fields('ws', ['sid', 'uid', 'created', 'changed'])
      ->condition('webform_id', $webform->id())
      ->orderBy('created', 'DESC')
      ->range(0, 20);
    
    $results = $query->execute()->fetchAll();
    
    if (empty($results)) {
      return '<p>No submissions yet.</p>';
    }
    
    $output = '<div class="table-responsive">';
    $output .= '<table class="table table-striped table-hover">';
    $output .= '<thead class="thead-dark">
      <tr>
        <th>ID</th>
        <th>User</th>
        <th>Submitted</th>
        <th>Last Updated</th>
        <th>Actions</th>
      </tr>
    </thead><tbody>';
    
    foreach ($results as $row) {
      $user = User::load($row->uid);
      $user_name = $user ? $user->getDisplayName() : 'Anonymous';
      
      $output .= '<tr>';
      $output .= '<td><strong>#' . $row->sid . '</strong></td>';
      $output .= '<td>' . $user_name . '</td>';
      $output .= '<td>' . date('M d, Y H:i', $row->created) . '</td>';
      $output .= '<td>' . date('M d, Y H:i', $row->changed) . '</td>';
      $output .= '<td>
        <a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $row->sid . '" class="btn btn-sm btn-info">👁️ View</a>
        <a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $row->sid . '/edit" class="btn btn-sm btn-primary">✏️ Edit</a>
      </td>';
      $output .= '</tr>';
    }
    
    $output .= '</tbody></table>';
    $output .= '</div>';
    
    if ($results) {
      $output .= '<p class="mt-3"><a href="/admin/structure/webform/manage/' . $webform->id() . '/results/submissions" class="btn btn-secondary">View All Submissions →</a></p>';
    }
    
    return $output;
  }

  /**
   * View submission details.
   */
  public function viewSubmission(Webform $webform, WebformSubmission $webform_submission) {
    // Verify submission belongs to this webform
    if ($webform_submission->getWebform()->id() !== $webform->id()) {
      throw new NotFoundHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $user = User::load($webform_submission->getOwnerId());
    $user_name = $user ? $user->getDisplayName() : 'Anonymous';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👁️ Submission #' . $webform_submission->id() . '</h1>
          <p>' . $webform->label() . ' - Submitted by ' . $user_name . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="admin-actions mb-3">
        <a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $webform_submission->id() . '/edit" class="btn btn-primary">✏️ Edit</a>
        <a href="/conference-admin/webforms/' . $webform->id() . '" class="btn btn-secondary">← Back to Webform</a>
      </div>',
    ];
    
    // Render submission data
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
    $build['submission'] = $view_builder->view($webform_submission);
    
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
    
    // Get the submission form
    $form = \Drupal::service('entity.form_builder')->getForm($webform_submission, 'edit');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Submission #' . $webform_submission->id() . '</h1>
          <p>' . $webform->label() . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $webform_submission->id() . '" class="btn btn-secondary">← Back to Submission</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Get webform title for route title.
   */
  public function getWebformTitle(Webform $webform) {
    return $webform->label();
  }

}
