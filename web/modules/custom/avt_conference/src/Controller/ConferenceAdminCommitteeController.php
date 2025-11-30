<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Render\Markup;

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
    $search_name = $request->query->get('name');
    $search_email = $request->query->get('email');
    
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
          <a href="/conference-admin/committee/add" class="btn btn-primary">➕ Add New Committee Member</a>
          <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
      </div>',
    ];
    
    $build['filter'] = [
      '#type' => 'markup',
      '#markup' => Markup::create($this->getSearchFilters($conference_filter, $search_name, $search_email)),
    ];
    
    $build['committee'] = [
      '#type' => 'markup',
      '#markup' => Markup::create('<div class="dashboard-section">' . $this->getCommitteeTable($conference_filter, $search_name, $search_email) . '</div>'),
    ];
    
    return $build;
  }

  /**
   * Get search and filter form.
   */
  protected function getSearchFilters($selected_conference, $search_name, $search_email) {
    $current_user = \Drupal::currentUser();
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    $all_conferences = Node::loadMultiple($nids);
    
    // Get accessible conference IDs
    $accessible_conference_ids = $this->getAccessibleConferenceIds($current_user);
    
    // Filter conferences
    $conferences = [];
    foreach ($all_conferences as $conf) {
      if (in_array($conf->id(), $accessible_conference_ids)) {
        $conferences[$conf->id()] = $conf;
      }
    }
    
    $search_name_value = htmlspecialchars($search_name ?? '');
    $search_email_value = htmlspecialchars($search_email ?? '');
    
    $output = '<div class="dashboard-section filter-section">
      <h3 class="mb-3">🔍 Search & Filter</h3>
      <form method="get" action="/conference-admin/committee" class="filter-form" id="committee-filter-form">
        <div class="row g-3">
          <div class="col-lg-3 col-md-6">
            <label for="conference-select" class="form-label">
              📊 Conference
            </label>
            <select id="conference-select" name="conference" class="form-select">
              <option value="">All Conferences</option>';
    
    foreach ($conferences as $conference) {
      $selected = ($selected_conference == $conference->id()) ? 'selected' : '';
      $output .= '<option value="' . $conference->id() . '" ' . $selected . '>' . htmlspecialchars($conference->getTitle()) . '</option>';
    }
    
    $output .= '</select>
          </div>
          <div class="col-lg-3 col-md-6">
            <label for="name-search" class="form-label">
              👤 Member Name
            </label>
            <input type="text" id="name-search" name="name" class="form-control" placeholder="Enter member name..." value="' . $search_name_value . '" autocomplete="off">
          </div>
          <div class="col-lg-3 col-md-6">
            <label for="email-search" class="form-label">
              ✉️ Email Address
            </label>
            <input type="text" id="email-search" name="email" class="form-control" placeholder="Enter email..." value="' . $search_email_value . '" autocomplete="off">
          </div>
          <div class="col-lg-3 col-md-6">
            <label class="form-label d-block">&nbsp;</label>
            <button type="submit" class="btn btn-primary w-100 mb-2">
              🔍 Search
            </button>
            <a href="/conference-admin/committee" class="btn btn-outline-secondary w-100">
              ✖️ Clear Filters
            </a>
          </div>
        </div>
      </form>
    </div>';
    
    return $output;
  }

  /**
   * Get committee members table.
   */
  protected function getCommitteeTable($conference_filter = NULL, $search_name = NULL, $search_email = NULL) {
    $current_user = \Drupal::currentUser();
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference_committee')
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<div class="alert alert-info">
        <strong>No committee members found.</strong> 
        <a href="/conference-admin/committee/add" class="btn btn-sm btn-primary ms-2">Add your first committee member</a>
      </div>';
    }
    
    $members = Node::loadMultiple($nids);
    
    // Get accessible conference IDs for current user
    $accessible_conference_ids = $this->getAccessibleConferenceIds($current_user);
    
    $filtered_members = [];
    
    foreach ($members as $member) {
      // Get conference reference
      $conference_name = 'N/A';
      $conference_id = NULL;
      
      if ($member->hasField('field_committee_conference') && !$member->get('field_committee_conference')->isEmpty()) {
        $conference_id = $member->get('field_committee_conference')->target_id;
        
        // Check if user has access to this conference
        if (!in_array($conference_id, $accessible_conference_ids)) {
          continue;
        }
        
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
      } else {
        // Member has no conference - skip if user is not admin
        if ($current_user->id() != 1) {
          continue;
        }
      }
      
      // Get member name
      $member_name = $member->getTitle();
      
      // Apply name search filter
      if (!empty($search_name) && stripos($member_name, $search_name) === false) {
        continue;
      }
      
      // Get email
      $email = $member->hasField('field_email') && !$member->get('field_email')->isEmpty() 
        ? $member->get('field_email')->value 
        : '';
      
      // Apply email search filter
      if (!empty($search_email) && stripos($email, $search_email) === false) {
        continue;
      }
      
      // Add to filtered results
      $filtered_members[] = [
        'member' => $member,
        'conference_name' => $conference_name,
        'email' => $email,
      ];
    }
    
    // Build the table HTML
    $results_count = count($filtered_members);
    $output = '<div class="table-responsive">
      <div class="mb-3"><strong>Found ' . $results_count . ' committee member(s)</strong></div>
      <table class="table table-striped table-hover">
        <thead class="table-dark">
          <tr>
            <th>Name</th>
            <th>Conference</th>
            <th>Role/Position</th>
            <th>Email</th>
            <th>Institution</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>';
    
    if (empty($filtered_members)) {
      $output .= '<tr><td colspan="7" class="text-center text-muted">No committee members found</td></tr>';
    } else {
      foreach ($filtered_members as $item) {
        $member = $item['member'];
        $conference_name = $item['conference_name'];
        $email = $item['email'] ?: 'N/A';
        
        $role = $member->hasField('field_committee_role') && !$member->get('field_committee_role')->isEmpty() 
          ? $member->get('field_committee_role')->value 
          : 'N/A';
        
        $institution = $member->hasField('field_institution_organization') && !$member->get('field_institution_organization')->isEmpty() 
          ? $member->get('field_institution_organization')->value 
          : 'N/A';
        
        $status = $member->isPublished() 
          ? '<span class="badge bg-success">Published</span>' 
          : '<span class="badge bg-warning">Draft</span>';
        
        $output .= '<tr>
          <td><strong>' . htmlspecialchars($member->getTitle()) . '</strong></td>
          <td>' . htmlspecialchars($conference_name) . '</td>
          <td>' . htmlspecialchars($role) . '</td>
          <td>' . htmlspecialchars($email) . '</td>
          <td>' . htmlspecialchars($institution) . '</td>
          <td>' . $status . '</td>
          <td>
            <a href="/conference-admin/committee/' . $member->id() . '" class="btn btn-sm btn-info">View</a>
            <a href="/conference-admin/committee/' . $member->id() . '/edit" class="btn btn-sm btn-primary">Edit</a>
            <a href="/conference-admin/committee/' . $member->id() . '/delete" class="btn btn-sm btn-danger">Delete</a>
          </td>
        </tr>';
      }
    }
    
    $output .= '</tbody>
      </table>
    </div>';
    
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
    $conferences = Node::loadMultiple($nids);
    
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
      // If no assigned admins - don't add to accessible list
    }
    
    return $accessible_ids;
  }

}
