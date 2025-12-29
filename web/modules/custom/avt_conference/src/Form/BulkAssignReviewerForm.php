<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;

/**
 * Form for bulk assigning reviewers to multiple abstracts.
 *
 * Features:
 * - Radio button filter: All Users / Reviewers (This Conference) / Participants
 * - Real-time search by name or email
 * - Automatic reviewer role assignment
 * - Conference-specific reviewer tracking
 */
class BulkAssignReviewerForm extends FormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Constructs a BulkAssignReviewerForm.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, Connection $database, AccountInterface $current_user) {
    $this->entityTypeManager = $entity_type_manager;
    $this->database = $database;
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('database'),
      $container->get('current_user')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_bulk_assign_reviewer_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $conference_id = NULL, $abstract_ids = NULL) {
    // Store in form state
    $form_state->set('conference_id', $conference_id);
    $form_state->set('abstract_ids', $abstract_ids);

    // Parse abstract IDs
    $abstract_id_array = $abstract_ids ? explode(',', $abstract_ids) : [];
    
    if (empty($abstract_id_array)) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger">No abstracts selected.</div>',
      ];
      return $form;
    }

    // Add CSS for better modal display
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $form['#attached']['library'][] = 'avt_conference/abstract-bulk-assign';
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          body.in-modal { margin: 0; padding: 0; background: white; overflow-x: hidden; }
          .toolbar-bar, .breadcrumb, #toolbar-administration, .manage-display { display: none !important; }
          header.region-sticky, .region-sticky, .region-sticky--is-sticky { display: none !important; }
          
          /* Fix modal dialog positioning */
          .ui-dialog { position: fixed !important; }
          .ui-dialog-titlebar { 
            background: #2c3e50 !important; 
            color: white !important; 
            padding: 15px 20px !important;
            border: none !important;
            border-radius: 0 !important;
          }
          .ui-dialog-title { 
            font-size: 18px !important; 
            font-weight: 600 !important; 
            color: white !important;
          }
          .ui-dialog-titlebar-close {
            background: rgba(255,255,255,0.2) !important;
            border: none !important;
            border-radius: 4px !important;
            width: 32px !important;
            height: 32px !important;
            position: absolute !important;
            right: 10px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            cursor: pointer !important;
            opacity: 1 !important;
          }
          .ui-dialog-titlebar-close:hover {
            background: rgba(255,255,255,0.3) !important;
          }
          .ui-dialog-titlebar-close .ui-icon,
          .ui-dialog-titlebar-close .ui-button-icon {
            background: none !important;
          }
          .ui-dialog-titlebar-close::before {
            content: "✕" !important;
            color: white !important;
            font-size: 18px !important;
            font-weight: bold !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            height: 100% !important;
          }
          .ui-dialog-titlebar-close .ui-button-icon-space,
          .ui-dialog-titlebar-close span {
            display: none !important;
          }
          .ui-dialog-content { 
            padding: 0 !important; 
            overflow-y: auto !important;
            background: #f8f9fa !important;
            max-height: calc(90vh - 60px) !important;
          }
          
          /* Form wrapper */
          .bulk-assign-form-wrapper { 
            max-width: 100%; 
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
          }
          
          /* Filter Section */
          .filter-section {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
          }
          
          .filter-section > label {
            font-weight: 600;
            margin-bottom: 12px;
            display: block;
            color: #495057;
            font-size: 15px;
          }
          
          .filter-radios .form-radios {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
          }
          
          .filter-radios .form-type-radio {
            margin: 0;
            display: inline-block;
          }
          
          .filter-radios .form-type-radio label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: #e9ecef;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
            font-size: 14px;
            margin: 0;
          }
          
          .filter-radios .form-type-radio label:hover {
            background: #dee2e6;
          }
          
          .filter-radios .form-type-radio input:checked + label,
          .filter-radios .form-type-radio input[type="radio"]:checked ~ label {
            background: #0d6efd;
            color: white;
          }
          
          .filter-radios .form-type-radio input[type="radio"] {
            display: none;
          }
          
          /* Search Box */
          .search-container {
            margin-top: 15px;
          }
          
          .search-container input[type="text"] {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
          }
          
          .search-container input[type="text"]:focus {
            outline: none;
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13,110,253,0.25);
          }
          
          /* Reviewer List Container */
          .reviewer-list-container {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            max-height: 320px;
            overflow-y: auto;
            margin-bottom: 15px;
          }
          
          .reviewer-list-container .form-checkboxes {
            padding: 0;
            max-height: none;
            border: none;
            background: transparent;
          }
          
          .reviewer-list-container .form-type-checkbox {
            padding: 12px 15px;
            border-bottom: 1px solid #f1f3f4;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
          }
          
          .reviewer-list-container .form-type-checkbox:hover {
            background: #f8f9fa;
          }
          
          .reviewer-list-container .form-type-checkbox:last-child {
            border-bottom: none;
          }
          
          .reviewer-list-container .form-type-checkbox label {
            font-weight: normal !important;
            margin-left: 8px;
            display: inline !important;
          }
          
          /* Reviewer Count */
          .reviewer-count {
            font-size: 13px;
            color: #6c757d;
            padding: 10px 15px;
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            border-radius: 0 0 8px 8px;
          }
          
          /* No Reviewers Message */
          .no-reviewers-message {
            padding: 40px;
            text-align: center;
            color: #6c757d;
          }
          
          .no-reviewers-message .icon { font-size: 48px; margin-bottom: 15px; }
          .no-reviewers-message h5 { margin: 0 0 10px; color: #495057; }
          .no-reviewers-message p { margin: 0; font-size: 14px; line-height: 1.6; }
          
          /* Reviewer Badges */
          .reviewer-badge {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 5px;
            font-weight: 500;
          }
          
          .badge-reviewer { background: #d4edda; color: #155724; }
          .badge-participant { background: #cce5ff; color: #004085; }
          .badge-new { background: #fff3cd; color: #856404; }
          .badge-assigned { background: #f8d7da; color: #721c24; }
          .badge-conf-reviewer { background: #e2d9f3; color: #6f42c1; }
          
          /* Form elements */
          .form-item { margin-bottom: 1rem; }
          .form-item > label { 
            font-weight: 600; 
            margin-bottom: 0.5rem; 
            display: block;
            color: #333;
          }
          .form-item .description { 
            font-size: 14px; 
            color: #666; 
            margin-top: 0.25rem;
          }
          
          /* Alert and summary */
          .alert { 
            padding: 15px 20px; 
            border-radius: 6px; 
            margin-bottom: 15px;
            border: 1px solid;
          }
          .alert-primary { 
            background-color: #cfe2ff; 
            border-color: #b6d4fe; 
            color: #084298;
          }
          .alert h5 { 
            margin: 0 0 8px 0; 
            font-size: 16px;
          }
          .alert p { 
            margin: 0; 
            font-size: 14px;
          }
          
          /* List group */
          .list-group { 
            margin-bottom: 1rem;
            border-radius: 6px;
            overflow: hidden;
          }
          .list-group-item { 
            padding: 10px 15px; 
            background: white; 
            border: 1px solid #dee2e6; 
            border-bottom: none;
            display: flex;
            flex-direction: column;
            gap: 4px;
          }
          .list-group-item:last-child { 
            border-bottom: 1px solid #dee2e6;
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
          }
          .list-group-item:first-child { 
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
          }
          .list-group-item strong { color: #333; font-size: 14px; }
          .list-group-item small { 
            color: #6c757d; 
            font-size: 12px;
          }
          
          /* Details/Summary for collapsible lists */
          details { 
            margin-bottom: 15px; 
            border: 1px solid #dee2e6;
            border-radius: 6px;
            background: white;
          }
          details summary { 
            padding: 12px 15px; 
            cursor: pointer; 
            font-weight: 600;
            background: #f8f9fa;
            border-radius: 6px;
            user-select: none;
            font-size: 14px;
          }
          details summary:hover { 
            background: #e9ecef; 
          }
          details[open] summary { 
            border-bottom: 1px solid #dee2e6;
            border-radius: 6px 6px 0 0;
          }
          details .list-group { 
            margin: 0;
            border-radius: 0 0 6px 6px;
          }
          details .list-group-item:first-child { 
            border-radius: 0;
          }
          
          /* Actions */
          .form-actions { 
            margin-top: 15px; 
            padding-top: 15px; 
            border-top: 2px solid #dee2e6; 
            display: flex; 
            gap: 10px;
            background: #f8f9fa;
          }
          .form-actions .btn { 
            padding: 12px 28px; 
            font-size: 15px; 
            border-radius: 6px; 
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
          }
          .form-actions .btn-primary {
            background: #0d6efd;
            border: 2px solid #0d6efd;
            color: white;
          }
          .form-actions .btn-primary:hover {
            background: #0b5ed7;
            border-color: #0b5ed7;
          }
          .form-actions .btn-outline-secondary { 
            background: white; 
            border: 2px solid #6c757d; 
            color: #6c757d; 
          }
          .form-actions .btn-outline-secondary:hover { 
            background: #6c757d; 
            color: white; 
          }
          
          /* AJAX loading indicator */
          .ajax-progress { display: none !important; }
        ',
      ],
      'bulk_assign_modal_styles',
    ];
    
    // Add body class for modal styling
    $form['#attributes']['class'][] = 'bulk-assign-form-wrapper';

    // Get abstract details from webform submissions directly
    // The intermediate avt_conference_abstract_submissions table has been removed
    $abstracts = [];
    $webform_submissions = $this->entityTypeManager->getStorage('webform_submission')->loadMultiple($abstract_id_array);
    foreach ($webform_submissions as $ws) {
      $ws_data = $ws->getData();
      $abstracts[] = (object) [
        'id' => $ws->id(),
        'abstract_title' => $ws_data['title'] ?? ($ws_data['abstract_title'] ?? 'Untitled'),
        'author_uid' => $ws->getOwnerId(),
      ];
    }

    $form['#prefix'] = '<div id="bulk-assign-form-wrapper">';
    $form['#suffix'] = '</div>';

    $form['summary'] = [
      '#markup' => '<div class="alert alert-primary mb-4">
        <h5 class="mb-2"><strong>📋 Bulk Assignment</strong></h5>
        <p class="mb-0">Assigning reviewers to <strong>' . count($abstracts) . '</strong> abstract(s)</p>
      </div>',
    ];

    // Display abstract list - collapsible for large lists
    $abstract_list = '';
    if (count($abstracts) <= 5) {
      // Show all if 5 or fewer
      $abstract_list = '<div class="mb-4"><strong>Selected Abstracts:</strong></div><ul class="list-group mb-4">';
      foreach ($abstracts as $abstract) {
        $author = $this->entityTypeManager->getStorage('user')->load($abstract->author_uid);
        $author_name = $author ? $author->getDisplayName() : 'Unknown';
        $abstract_list .= '<li class="list-group-item">
          <div><strong>' . htmlspecialchars(substr($abstract->abstract_title, 0, 80)) . '...</strong></div>
          <small class="text-muted">Author: ' . htmlspecialchars($author_name) . '</small>
        </li>';
      }
      $abstract_list .= '</ul>';
    } else {
      // Collapsible details for more than 5
      $abstract_list = '<div class="mb-4">
        <details>
          <summary class="btn btn-sm btn-outline-secondary mb-2" style="cursor: pointer;">
            <strong>📄 View ' . count($abstracts) . ' Selected Abstracts</strong>
          </summary>
          <ul class="list-group mt-2">';
      foreach ($abstracts as $abstract) {
        $author = $this->entityTypeManager->getStorage('user')->load($abstract->author_uid);
        $author_name = $author ? $author->getDisplayName() : 'Unknown';
        $abstract_list .= '<li class="list-group-item">
          <div><strong>' . htmlspecialchars(substr($abstract->abstract_title, 0, 80)) . '...</strong></div>
          <small class="text-muted">Author: ' . htmlspecialchars($author_name) . '</small>
        </li>';
      }
      $abstract_list .= '</ul>
        </details>
      </div>';
    }

    $form['abstract_list'] = [
      '#markup' => $abstract_list,
    ];

    // === FILTER SECTION ===
    $form['filter_section'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['filter-section']],
    ];

    $form['filter_section']['filter_label'] = [
      '#markup' => '<label>🔍 Filter Reviewers</label>',
    ];

    // Get current filter and search values
    $current_filter = $form_state->getValue('user_filter', 'all');
    $current_search = $form_state->getValue('search_text', '');

    $form['filter_section']['user_filter'] = [
      '#type' => 'radios',
      '#options' => [
        'all' => '👥 All Users',
        'reviewers' => '👩‍🏫 Reviewers (This Conference)',
        'participants' => '🎫 Participants (This Conference)',
      ],
      '#default_value' => $current_filter,
      '#prefix' => '<div class="filter-radios">',
      '#suffix' => '</div>',
      '#ajax' => [
        'callback' => '::updateReviewerList',
        'wrapper' => 'reviewer-list-wrapper',
        'event' => 'change',
        'progress' => ['type' => 'none'],
      ],
    ];

    $form['filter_section']['search_text'] = [
      '#type' => 'textfield',
      '#placeholder' => '🔎 Search by name or email...',
      '#default_value' => $current_search,
      '#prefix' => '<div class="search-container">',
      '#suffix' => '</div>',
      '#ajax' => [
        'callback' => '::updateReviewerList',
        'wrapper' => 'reviewer-list-wrapper',
        'event' => 'keyup',
        'progress' => ['type' => 'none'],
      ],
    ];

    // === REVIEWER LIST WRAPPER (for AJAX updates) ===
    $form['reviewer_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'reviewer-list-wrapper'],
    ];

    // Get filtered reviewer options
    $filter_result = $this->getFilteredReviewerOptions($conference_id, $abstract_id_array, $current_filter, $current_search);
    $reviewer_options = $filter_result['options'];
    $filter_label = $this->getFilterLabel($current_filter);

    if (empty($reviewer_options)) {
      $no_reviewer_message = $this->getNoReviewersMessage($current_filter);
      $form['reviewer_wrapper']['no_reviewers'] = [
        '#markup' => '<div class="reviewer-list-container">
          <div class="no-reviewers-message">
            <div class="icon">🔍</div>
            <h5>No reviewers found</h5>
            <p>' . $no_reviewer_message . '</p>
          </div>
        </div>',
      ];
    } else {
      $form['reviewer_wrapper']['reviewers'] = [
        '#type' => 'checkboxes',
        '#options' => $reviewer_options,
        '#prefix' => '<div class="reviewer-list-container">',
        '#suffix' => '<div class="reviewer-count">Showing <strong>' . count($reviewer_options) . '</strong> ' . $filter_label . '</div></div>',
      ];
    }

    $form['notify'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send email notification to reviewers'),
      '#default_value' => TRUE,
      '#description' => $this->t('Notify assigned reviewers about their new assignments via email.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('✓ Assign Reviewers'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg']],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'html_tag',
      '#tag' => 'button',
      '#value' => $this->t('✕ Cancel'),
      '#attributes' => [
        'type' => 'button',
        'class' => ['btn', 'btn-outline-secondary', 'btn-lg', 'bulk-assign-cancel'],
      ],
    ];

    return $form;
  }

  /**
   * AJAX callback to update reviewer list based on filter/search.
   */
  public function updateReviewerList(array &$form, FormStateInterface $form_state) {
    return $form['reviewer_wrapper'];
  }

  /**
   * Get message when no reviewers found for a filter.
   */
  protected function getNoReviewersMessage($filter) {
    switch ($filter) {
      case 'reviewers':
        return 'No reviewers are assigned to this conference yet.<br><small>Assign reviewers via <strong>Bulk Assign</strong> → they will be auto-added to the conference panel.</small>';
      case 'participants':
        return 'No participants have registered for this conference yet.';
      default:
        return 'No eligible users found matching your criteria.<br><small>Try changing the filter or clearing the search.</small>';
    }
  }

  /**
   * Get label for the current filter.
   */
  protected function getFilterLabel($filter) {
    switch ($filter) {
      case 'reviewers':
        return 'reviewers for this conference';
      case 'participants':
        return 'participants registered for this conference';
      default:
        return 'eligible users';
    }
  }

  /**
   * Get filtered reviewer options based on filter type and search.
   */
  protected function getFilteredReviewerOptions($conference_id, $abstract_id_array, $filter = 'all', $search = '') {
    // Get authors of the selected abstracts (can't review own work)
    $author_uids = [];
    $webform_submissions = $this->entityTypeManager->getStorage('webform_submission')->loadMultiple($abstract_id_array);
    foreach ($webform_submissions as $ws) {
      $author_uids[] = $ws->getOwnerId();
    }
    $author_uids = array_unique($author_uids);

    $user_ids = [];

    switch ($filter) {
      case 'reviewers':
        // Get reviewers specifically assigned to THIS conference
        $reviewer_uids = $this->database->select('avt_conference_reviewer_conferences', 'rc')
          ->fields('rc', ['reviewer_uid'])
          ->condition('conference_id', $conference_id)
          ->condition('status', 'active')
          ->execute()
          ->fetchCol();
        
        if (!empty($reviewer_uids)) {
          $user_ids = $reviewer_uids;
        }
        break;

      case 'participants':
        // Get participants registered for THIS conference via registration webform
        $registration_webform = avt_conference_get_form_by_type($conference_id, 'registration');
        if ($registration_webform) {
          $query = $this->entityTypeManager->getStorage('webform_submission')->getQuery()
            ->condition('webform_id', $registration_webform->id())
            ->accessCheck(FALSE);
          $reg_submission_ids = $query->execute();
          
          if (!empty($reg_submission_ids)) {
            $reg_submissions = $this->entityTypeManager->getStorage('webform_submission')->loadMultiple($reg_submission_ids);
            foreach ($reg_submissions as $rs) {
              $uid = $rs->getOwnerId();
              if ($uid > 0) {
                $user_ids[] = $uid;
              }
            }
            $user_ids = array_unique($user_ids);
          }
        }
        break;

      default:
        // All active users
        $query = $this->entityTypeManager->getStorage('user')->getQuery();
        $query->condition('status', 1);
        $query->condition('uid', 0, '<>');
        $query->accessCheck(FALSE);
        $user_ids = $query->execute();
        break;
    }

    // Exclude authors (can't review own work)
    if (!empty($author_uids) && !empty($user_ids)) {
      $user_ids = array_diff($user_ids, $author_uids);
    }

    if (empty($user_ids)) {
      return ['options' => [], 'count' => 0];
    }

    // Get already assigned reviewers for these abstracts
    $assigned_reviewers = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['reviewer_uid', 'submission_id'])
      ->condition('submission_id', $abstract_id_array, 'IN')
      ->condition('reviewer_uid', $user_ids, 'IN')
      ->execute()
      ->fetchAll();
    
    $reviewer_assignments = [];
    foreach ($assigned_reviewers as $assignment) {
      if (!isset($reviewer_assignments[$assignment->reviewer_uid])) {
        $reviewer_assignments[$assignment->reviewer_uid] = [];
      }
      $reviewer_assignments[$assignment->reviewer_uid][] = $assignment->submission_id;
    }

    // Get conference-specific reviewers for badge display
    $conference_reviewers = $this->database->select('avt_conference_reviewer_conferences', 'rc')
      ->fields('rc', ['reviewer_uid'])
      ->condition('conference_id', $conference_id)
      ->condition('status', 'active')
      ->execute()
      ->fetchCol();
    $conference_reviewers = array_flip($conference_reviewers);

    // Load users
    $users = $this->entityTypeManager->getStorage('user')->loadMultiple($user_ids);
    
    $options = [];
    $total_abstracts = count($abstract_id_array);
    
    foreach ($users as $user) {
      // Skip user ID 1 (super admin)
      if ($user->id() == 1) {
        continue;
      }
      
      // Skip blocked/inactive users
      if (!$user->isActive()) {
        continue;
      }
      
      // Apply search filter
      if (!empty($search)) {
        $search_lower = strtolower(trim($search));
        $name_lower = strtolower($user->getDisplayName());
        $email_lower = strtolower($user->getEmail());
        
        if (strpos($name_lower, $search_lower) === FALSE && strpos($email_lower, $search_lower) === FALSE) {
          continue;
        }
      }
      
      $uid = $user->id();
      $roles = $user->getRoles(TRUE);
      
      // Build display text with badges
      $display = htmlspecialchars($user->getDisplayName());
      
      // Conference-specific reviewer badge (highest priority)
      if (isset($conference_reviewers[$uid])) {
        $display .= ' <span class="reviewer-badge badge-conf-reviewer">🎯 Conference Reviewer</span>';
      } elseif (in_array('reviewer', $roles)) {
        $display .= ' <span class="reviewer-badge badge-reviewer">👩‍🏫 Reviewer</span>';
      } elseif (in_array('participant', $roles)) {
        $display .= ' <span class="reviewer-badge badge-participant">🎫 Participant</span>';
      } else {
        $display .= ' <span class="reviewer-badge badge-new">⭐ New</span>';
      }
      
      // Assignment status for selected abstracts
      $assigned_count = isset($reviewer_assignments[$uid]) ? count($reviewer_assignments[$uid]) : 0;
      
      if ($assigned_count === $total_abstracts) {
        $display .= ' <span class="reviewer-badge badge-assigned">📌 All Assigned</span>';
      } elseif ($assigned_count > 0) {
        $display .= ' <span class="reviewer-badge badge-assigned">' . $assigned_count . '/' . $total_abstracts . '</span>';
      }
      
      $options[$uid] = $display;
    }

    // Sort by name
    asort($options);

    return ['options' => $options, 'count' => count($options)];
  }

  /**
   * Legacy method - redirects to new filtered method.
   *
   * @deprecated Use getFilteredReviewerOptions instead.
   */
  protected function getReviewerOptions($conference_id, $abstract_id_array) {
    $result = $this->getFilteredReviewerOptions($conference_id, $abstract_id_array, 'all', '');
    return $result['options'];
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $conference_id = $form_state->get('conference_id');
    $abstract_ids = $form_state->get('abstract_ids');
    $abstract_id_array = explode(',', $abstract_ids);
    $selected_reviewers = array_filter($form_state->getValue('reviewers'));
    $send_notification = $form_state->getValue('notify');

    $assigned_count = 0;
    $role_granted_count = 0;
    $skipped_count = 0;

    foreach ($abstract_id_array as $abstract_id) {
      foreach ($selected_reviewers as $reviewer_uid) {
        // Check if already assigned
        $existing = $this->database->select('avt_conference_abstract_reviews', 'r')
          ->condition('submission_id', $abstract_id)
          ->condition('reviewer_uid', $reviewer_uid)
          ->countQuery()
          ->execute()
          ->fetchField();

        if (!$existing) {
          // Load reviewer user to get name and email
          $reviewer = $this->entityTypeManager->getStorage('user')->load($reviewer_uid);
          if (!$reviewer) {
            continue;
          }
          
          // Insert reviewer assignment
          $this->database->insert('avt_conference_abstract_reviews')
            ->fields([
              'submission_id' => $abstract_id,
              'conference_id' => $conference_id,
              'reviewer_uid' => $reviewer_uid,
              'reviewer_name' => $reviewer->getDisplayName(),
              'reviewer_email' => $reviewer->getEmail(),
              'reviewer_type' => 'user_based',
              'status' => 'pending',
              'assigned_at' => time(),
              'assigned_by_uid' => $this->currentUser->id(),
              'created_at' => time(),
            ])
            ->execute();

          $assigned_count++;

          // Grant reviewer role if needed
          if (!$reviewer->hasRole('reviewer')) {
            $reviewer->addRole('reviewer');
            $reviewer->save();
            $role_granted_count++;
          }

          // Auto-add reviewer to conference panel if not already there
          $existing_conference_assignment = $this->database->select('avt_conference_reviewer_conferences', 'rc')
            ->condition('reviewer_uid', $reviewer_uid)
            ->condition('conference_id', $conference_id)
            ->countQuery()
            ->execute()
            ->fetchField();

          if (!$existing_conference_assignment) {
            $this->database->insert('avt_conference_reviewer_conferences')
              ->fields([
                'reviewer_uid' => $reviewer_uid,
                'conference_id' => $conference_id,
                'status' => 'active',
                'assigned_at' => time(),
                'assigned_by_uid' => $this->currentUser->id(),
              ])
              ->execute();
          }

          // Send email notification if enabled
          if ($send_notification) {
            $this->sendReviewerNotification($reviewer_uid, $abstract_id, $conference_id);
          }
        } else {
          // Already assigned - skip
          $skipped_count++;
        }
      }

      // Update abstract status to 'under_review' if still pending
      // Now using webform submission directly (old table removed)
      $submission = $this->entityTypeManager->getStorage('webform_submission')->load($abstract_id);
      
      if ($submission) {
        $submission_data = $submission->getData();
        $current_status = $submission_data['abstract_status'] ?? 'pending';
        
        if ($current_status === 'pending') {
          // Update status in webform submission data
          $submission_data['abstract_status'] = 'under_review';
          $submission->setData($submission_data);
          $submission->save();
        }
      }
    }

    // Build detailed success message
    $message_parts = [];
    if ($assigned_count > 0) {
      $message_parts[] = '✅ <strong>' . $assigned_count . '</strong> new reviewer assignment(s) created';
    }
    if ($role_granted_count > 0) {
      $message_parts[] = '⭐ <strong>' . $role_granted_count . '</strong> user(s) granted Reviewer role';
    }
    if ($skipped_count > 0) {
      $message_parts[] = '📌 <strong>' . $skipped_count . '</strong> assignment(s) skipped (already assigned)';
    }
    
    $message = implode('<br>', $message_parts);
    
    // Overall status
    $status_message = '';
    if ($assigned_count > 0) {
      $status_message = 'Assignment Complete!';
      $icon = '✅';
      $bg_color = '#d1e7dd';
      $border_color = '#0f5132';
      $text_color = '#0f5132';
    } elseif ($skipped_count > 0) {
      $status_message = 'No New Assignments';
      $icon = 'ℹ️';
      $bg_color = '#cff4fc';
      $border_color = '#055160';
      $text_color = '#055160';
      $message = 'All selected reviewers are already assigned to these abstracts.';
    } else {
      $status_message = 'No Changes Made';
      $icon = '⚠️';
      $bg_color = '#fff3cd';
      $border_color = '#664d03';
      $text_color = '#664d03';
      $message = 'No assignments were made.';
    }

    // Build success HTML with auto-close
    $success_html = '
      <!DOCTYPE html>
      <html>
      <head>
        <style>
          body { 
            margin: 0; 
            padding: 20px; 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f8f9fa;
          }
          .success-message {
            background: ' . $bg_color . ';
            border: 2px solid ' . $border_color . ';
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            max-width: 600px;
            margin: 40px auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
          }
          .success-icon {
            font-size: 48px;
            margin-bottom: 15px;
          }
          .success-title {
            font-size: 24px;
            font-weight: 600;
            color: ' . $text_color . ';
            margin-bottom: 15px;
          }
          .success-details {
            font-size: 16px;
            color: ' . $text_color . ';
            line-height: 1.8;
            margin-bottom: 20px;
            text-align: left;
            display: inline-block;
          }
          .closing-message {
            font-size: 14px;
            color: #6c757d;
            font-style: italic;
          }
        </style>
      </head>
      <body>
        <div class="success-message">
          <div class="success-icon">' . $icon . '</div>
          <div class="success-title">' . $status_message . '</div>
          <div class="success-details">' . $message . '</div>
          <div class="closing-message">Closing window and refreshing list...</div>
        </div>
        <script>
          setTimeout(function() {
            if (window.parent && window.parent.jQuery) {
              window.parent.jQuery(".bulk-assign-dialog").dialog("close");
              window.parent.location.reload();
            }
          }, 3000);
        </script>
      </body>
      </html>
    ';
    
    $form_state->setResponse(new \Symfony\Component\HttpFoundation\Response($success_html));
  }

  /**
   * Send email notification to reviewer.
   */
  protected function sendReviewerNotification($reviewer_uid, $abstract_id, $conference_id) {
    // Get reviewer
    $reviewer = $this->entityTypeManager->getStorage('user')->load($reviewer_uid);
    if (!$reviewer) {
      return;
    }

    // Get abstract details from webform submission directly (old table removed)
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($abstract_id);
    if (!$submission) {
      return;
    }
    $submission_data = $submission->getData();
    $abstract_title = $submission_data['title'] ?? ($submission_data['abstract_title'] ?? 'Untitled');

    // Get conference node
    $conference = $this->entityTypeManager->getStorage('node')->load($conference_id);
    if (!$conference) {
      return;
    }

    // Send email
    $mailManager = \Drupal::service('plugin.manager.mail');
    $params = [
      'reviewer_name' => $reviewer->getDisplayName(),
      'conference_title' => $conference->getTitle(),
      'abstract_title' => $abstract_title,
      'abstract_id' => $abstract_id,
      'submission_id' => $abstract_id,
    ];

    $mailManager->mail('avt_conference', 'reviewer_assignment', $reviewer->getEmail(), $reviewer->getPreferredLangcode(), $params, NULL, TRUE);
  }

}
