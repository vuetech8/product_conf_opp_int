<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Render\Markup;

/**
 * Controller for managing conference speakers.
 */
class ConferenceAdminSpeakerController extends ControllerBase {

  /**
   * List all speakers with conference filter.
   */
  public function speakersList(Request $request) {
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $conference_filter = $request->query->get('conference');
    $search_name = $request->query->get('name');
    $search_email = $request->query->get('email');
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎤 Manage Speakers</h1>
          <p>View and manage all conference speakers</p>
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
          <a href="/conference-admin/speaker/add" class="btn btn-primary">➕ Add New Speaker</a>
          <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
      </div>',
    ];
    
    $build['filter'] = [
      '#type' => 'markup',
      '#markup' => Markup::create($this->getSearchFilters($conference_filter, $search_name, $search_email)),
    ];
    
    $build['speakers'] = [
      '#type' => 'markup',
      '#markup' => Markup::create('<div class="dashboard-section">' . $this->getSpeakersTable($conference_filter, $search_name, $search_email) . '</div>'),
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
      <form method="get" action="/conference-admin/speakers" class="filter-form" id="speaker-filter-form">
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
              👤 Speaker Name
            </label>
            <input type="text" id="name-search" name="name" class="form-control" placeholder="Enter speaker name..." value="' . $search_name_value . '" autocomplete="off">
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
            <a href="/conference-admin/speakers" class="btn btn-outline-secondary w-100">
              ✖️ Clear Filters
            </a>
          </div>
        </div>
      </form>
    </div>';
    
    return $output;
  }

  /**
   * Get speakers table.
   */
  protected function getSpeakersTable($conference_filter = NULL, $search_name = NULL, $search_email = NULL) {
    $current_user = \Drupal::currentUser();
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference_speaker')
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (empty($nids)) {
      return '<div class="alert alert-info">
        <strong>No speakers found.</strong> 
        <a href="/conference-admin/speaker/add" class="btn btn-sm btn-primary ms-2">Add your first speaker</a>
      </div>';
    }
    
    $speakers = Node::loadMultiple($nids);
    
    // Get accessible conference IDs for current user
    $accessible_conference_ids = $this->getAccessibleConferenceIds($current_user);
    
    $filtered_speakers = [];
    $total_count = 0;
    
    foreach ($speakers as $speaker) {
      // Get conference reference
      $conference_name = 'N/A';
      $conference_id = NULL;
      
      if ($speaker->hasField('field_speaker_conference') && !$speaker->get('field_speaker_conference')->isEmpty()) {
        $conference_id = $speaker->get('field_speaker_conference')->target_id;
        
        // Check if user has access to this conference
        if (!in_array($conference_id, $accessible_conference_ids)) {
          continue;
        }
        
        // Apply conference filter if set
        if ($conference_filter && $conference_id != $conference_filter) {
          continue;
        }
        
        $conference = Node::load($conference_id);
        if ($conference) {
          $conference_name = $conference->getTitle();
        }
      } elseif ($conference_filter) {
        // Skip if filter is set but speaker has no conference
        continue;
      } else {
        // Speaker has no conference - skip if user is not admin
        if ($current_user->id() != 1) {
          continue;
        }
      }
      
      $email = $speaker->hasField('field_email') && !$speaker->get('field_email')->isEmpty() 
        ? $speaker->get('field_email')->value 
        : '';
      
      // Apply name search filter
      if ($search_name && stripos($speaker->getTitle(), $search_name) === false) {
        continue;
      }
      
      // Apply email search filter
      if ($search_email && stripos($email, $search_email) === false) {
        continue;
      }
      
      $filtered_speakers[] = [
        'speaker' => $speaker,
        'conference_name' => $conference_name,
        'email' => $email ?: 'N/A',
      ];
      $total_count++;
    }
    
    if (empty($filtered_speakers)) {
      return '<div class="alert alert-warning">
        <strong>No speakers found matching your criteria.</strong> 
        <a href="/conference-admin/speakers" class="btn btn-sm btn-secondary ms-2">Clear filters</a>
      </div>';
    }
    
    $output = '<div class="results-info mb-3">
      <span class="badge bg-primary">' . $total_count . ' speaker(s) found</span>
    </div>
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th scope="col">Speaker Name</th>
            <th scope="col">Conference</th>
            <th scope="col">Email</th>
            <th scope="col">Organization</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>';
    
    foreach ($filtered_speakers as $item) {
      $speaker = $item['speaker'];
      $conference_name = $item['conference_name'];
      $email = $item['email'];
      
      $organization = $speaker->hasField('field_organization_affiliation') && !$speaker->get('field_organization_affiliation')->isEmpty() 
        ? $speaker->get('field_organization_affiliation')->value 
        : 'N/A';
      
      $status = $speaker->isPublished() 
        ? '<span class="badge bg-success">✅ Published</span>' 
        : '<span class="badge bg-warning text-dark">📝 Draft</span>';
      
      $output .= '<tr>
        <td><strong>' . htmlspecialchars($speaker->getTitle()) . '</strong></td>
        <td><span class="text-primary">' . htmlspecialchars($conference_name) . '</span></td>
        <td><small>' . htmlspecialchars($email) . '</small></td>
        <td><small>' . htmlspecialchars($organization) . '</small></td>
        <td>' . $status . '</td>
        <td class="text-center">
          <div class="btn-group btn-group-sm" role="group">
            <a href="/conference-admin/speaker/' . $speaker->id() . '" class="btn btn-outline-info" title="View">👁️</a>
            <a href="/conference-admin/speaker/' . $speaker->id() . '/edit" class="btn btn-outline-primary" title="Edit">✏️</a>
            <a href="/conference-admin/speaker/' . $speaker->id() . '/delete" class="btn btn-outline-danger" title="Delete">🗑️</a>
          </div>
        </td>
      </tr>';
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
