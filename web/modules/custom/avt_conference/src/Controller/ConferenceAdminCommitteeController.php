<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for managing conference committee members.
 */
class ConferenceAdminCommitteeController extends ControllerBase {

  /**
   * List all committee members with conference filter.
   */
  public function committeeList(Request $request) {
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $conference_filter = $request->query->get('conference');
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 Manage Committee</h1>
          <p>View and manage all conference committee members</p>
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
          <a href="/node/add/conference_committee" class="btn btn-primary">➕ Add New Committee Member</a>
          <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
      </div>',
    ];
    
    $build['filter'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'content' => ['#markup' => $this->getConferenceFilter($conference_filter)],
    ];
    
    $build['committee'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'content' => ['#markup' => $this->getCommitteeTable($conference_filter)],
    ];
    
    return $build;
  }

  /**
   * Get conference filter dropdown.
   */
  protected function getConferenceFilter($selected_conference) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    $conferences = Node::loadMultiple($nids);
    
    $output = '<div class="conference-filter mb-3">
      <label for="conference-select" style="font-weight: 600; margin-right: 10px;">Filter by Conference:</label>
      <select id="conference-select" class="form-control" style="display: inline-block; width: auto; max-width: 400px;" onchange="window.location.href=\'/conference-admin/committee?conference=\'+this.value">
        <option value="">All Conferences</option>';
    
    foreach ($conferences as $conference) {
      $selected = ($selected_conference == $conference->id()) ? 'selected' : '';
      $output .= '<option value="' . $conference->id() . '" ' . $selected . '>' . htmlspecialchars($conference->getTitle()) . '</option>';
    }
    
    $output .= '</select>
    </div>';
    
    return $output;
  }

  /**
   * Get committee members table.
   */
  protected function getCommitteeTable($conference_filter = NULL) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference_committee')
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<p>No committee members found. <a href="/node/add/conference_committee" class="btn btn-primary">Add your first committee member</a></p>';
    }
    
    $members = Node::loadMultiple($nids);
    
    $output = '<div class="table-responsive">
      <table class="table table-striped table-hover">
        <thead>
          <tr>
            <th>Name</th>
            <th>Conference</th>
            <th>Role/Position</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>';
    
    foreach ($members as $member) {
      // Get conference reference
      $conference_name = 'N/A';
      if ($member->hasField('field_conference') && !$member->get('field_conference')->isEmpty()) {
        $conference_id = $member->get('field_conference')->target_id;
        
        // Apply filter if set
        if ($conference_filter && $conference_id != $conference_filter) {
          continue;
        }
        
        $conference = Node::load($conference_id);
        if ($conference) {
          $conference_name = $conference->getTitle();
        }
      } elseif ($conference_filter) {
        // Skip if filter is set but member has no conference
        continue;
      }
      
      $role = $member->hasField('field_role') && !$member->get('field_role')->isEmpty() 
        ? $member->get('field_role')->value 
        : 'N/A';
      
      $email = $member->hasField('field_email') && !$member->get('field_email')->isEmpty() 
        ? $member->get('field_email')->value 
        : 'N/A';
      
      $phone = $member->hasField('field_phone') && !$member->get('field_phone')->isEmpty() 
        ? $member->get('field_phone')->value 
        : 'N/A';
      
      $status = $member->isPublished() 
        ? '<span class="badge badge-success">Published</span>' 
        : '<span class="badge badge-warning">Draft</span>';
      
      $output .= '<tr>
        <td><strong>' . htmlspecialchars($member->getTitle()) . '</strong></td>
        <td>' . htmlspecialchars($conference_name) . '</td>
        <td>' . htmlspecialchars($role) . '</td>
        <td>' . htmlspecialchars($email) . '</td>
        <td>' . htmlspecialchars($phone) . '</td>
        <td>' . $status . '</td>
        <td>
          <a href="/node/' . $member->id() . '" class="btn btn-sm btn-info">View</a>
          <a href="/node/' . $member->id() . '/edit" class="btn btn-sm btn-primary">Edit</a>
          <a href="/node/' . $member->id() . '/delete" class="btn btn-sm btn-danger">Delete</a>
        </td>
      </tr>';
    }
    
    $output .= '</tbody>
      </table>
    </div>';
    
    return $output;
  }

}
