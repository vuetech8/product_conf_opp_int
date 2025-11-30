<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;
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
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📋 Registration Forms</h1>
          <p>Manage conference registration webforms</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['webforms'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'content' => ['#markup' => $this->getWebformsTable()],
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
   * Get webforms table with statistics.
   */
  protected function getWebformsTable() {
    $database = \Drupal::database();
    
    // Load all webforms
    $webforms = Webform::loadMultiple();
    
    if (empty($webforms)) {
      return '<p>No webforms found. <a href="/admin/structure/webform/add" class="btn btn-primary">Create your first webform</a></p>';
    }
    
    $output = '<div class="table-responsive">';
    $output .= '<table class="table table-striped table-hover">';
    $output .= '<thead class="thead-dark">
      <tr>
        <th>Webform</th>
        <th>Description</th>
        <th>Status</th>
        <th>Submissions</th>
        <th>Actions</th>
      </tr>
    </thead><tbody>';
    
    foreach ($webforms as $webform_id => $webform) {
      // Get submission count
      $count = $database->select('webform_submission', 'ws')
        ->condition('webform_id', $webform_id)
        ->countQuery()
        ->execute()
        ->fetchField();
      
      $status = $webform->isOpen() ? '<span class="badge badge-success">Open</span>' : '<span class="badge badge-warning">Closed</span>';
      $description = $webform->get('description') ?: '-';
      
      $output .= '<tr>';
      $output .= '<td><strong>' . $webform->label() . '</strong></td>';
      $output .= '<td>' . $description . '</td>';
      $output .= '<td>' . $status . '</td>';
      $output .= '<td><span class="badge badge-info">' . $count . '</span></td>';
      $output .= '<td>
        <a href="/conference-admin/webforms/' . $webform_id . '" class="btn btn-sm btn-primary">📊 View Details</a>
        <a href="/admin/structure/webform/manage/' . $webform_id . '" class="btn btn-sm btn-secondary">⚙️ Settings</a>
      </td>';
      $output .= '</tr>';
    }
    
    $output .= '</tbody></table>';
    $output .= '</div>';
    
    return $output;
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
