<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;

/**
 * Form for bulk assigning reviewers to multiple abstracts.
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
          .ui-dialog-content { 
            padding: 20px !important; 
            overflow-y: auto !important;
            background: white !important;
            max-height: calc(90vh - 60px) !important;
          }
          
          /* Form wrapper */
          .bulk-assign-form-wrapper { 
            max-width: 100%; 
            margin: 0;
            padding: 0;
          }
          
          /* Form elements */
          .form-item { margin-bottom: 1.5rem; }
          .form-item label { 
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
          
          /* Checkboxes */
          .form-checkboxes { 
            max-height: 300px; 
            overflow-y: auto; 
            border: 1px solid #ddd; 
            padding: 15px; 
            border-radius: 6px;
            background: #f8f9fa;
          }
          .form-checkboxes .form-item { margin-bottom: 0.75rem; }
          .form-checkboxes label { 
            font-weight: normal !important; 
            display: inline !important;
            margin-left: 8px;
          }
          
          /* Alert and summary */
          .alert { 
            padding: 15px 20px; 
            border-radius: 6px; 
            margin-bottom: 1.5rem;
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
            margin-bottom: 1.5rem;
            border-radius: 6px;
            overflow: hidden;
          }
          .list-group-item { 
            padding: 12px 15px; 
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
          .list-group-item strong { color: #333; }
          .list-group-item small { 
            color: #6c757d; 
            font-size: 13px;
          }
          
          /* Details/Summary for collapsible lists */
          details { 
            margin-bottom: 1.5rem; 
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
            margin-top: 1.5rem; 
            padding-top: 1.5rem; 
            border-top: 2px solid #dee2e6; 
            display: flex; 
            gap: 10px;
            background: white;
            position: sticky;
            bottom: 0;
          }
          .form-actions .btn { 
            padding: 12px 28px; 
            font-size: 16px; 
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
        ',
      ],
      'bulk_assign_modal_styles',
    ];
    
    // Add body class for modal styling
    $form['#attributes']['class'][] = 'bulk-assign-form-wrapper';

    // Get abstract details
    $abstracts = $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a', ['id', 'abstract_title', 'author_uid'])
      ->condition('id', $abstract_id_array, 'IN')
      ->condition('is_latest_version', 1)
      ->execute()
      ->fetchAll();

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

    // Get all users with potential reviewer access
    $reviewer_options = $this->getReviewerOptions($conference_id, $abstract_id_array);

    if (empty($reviewer_options)) {
      $form['no_reviewers'] = [
        '#markup' => '<div class="alert alert-warning">
          No eligible reviewers found. Users must be registered for this conference to be assigned as reviewers.
        </div>',
      ];
      return $form;
    }

    $form['reviewers'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select Reviewers'),
      '#options' => $reviewer_options,
      '#description' => $this->t('Select one or more reviewers. If a user does not have the "Reviewer" role, it will be automatically assigned.'),
      '#required' => TRUE,
    ];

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
   * Get eligible reviewer options.
   */
  protected function getReviewerOptions($conference_id, $abstract_id_array) {
    // Get authors of the selected abstracts (can't review own work)
    $author_uids = $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a', ['author_uid'])
      ->condition('id', $abstract_id_array, 'IN')
      ->execute()
      ->fetchCol();

    // Get all active users (excluding authors and anonymous)
    $query = $this->entityTypeManager->getStorage('user')->getQuery();
    $query->condition('status', 1);
    $query->condition('uid', 0, '<>'); // Exclude anonymous
    if (!empty($author_uids)) {
      $query->condition('uid', $author_uids, 'NOT IN'); // Exclude authors
    }
    $query->accessCheck(FALSE);
    
    $user_ids = $query->execute();

    if (empty($user_ids)) {
      return [];
    }

    // Get already assigned reviewers for these abstracts
    $assigned_reviewers = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['reviewer_uid', 'submission_id'])
      ->condition('submission_id', $abstract_id_array, 'IN')
      ->condition('reviewer_uid', $user_ids, 'IN')
      ->execute()
      ->fetchAll();
    
    // Group assignments by reviewer
    $reviewer_assignments = [];
    foreach ($assigned_reviewers as $assignment) {
      if (!isset($reviewer_assignments[$assignment->reviewer_uid])) {
        $reviewer_assignments[$assignment->reviewer_uid] = [];
      }
      $reviewer_assignments[$assignment->reviewer_uid][] = $assignment->submission_id;
    }

    // Load users
    $users = $this->entityTypeManager->getStorage('user')->loadMultiple($user_ids);
    
    $options = [];
    $total_abstracts = count($abstract_id_array);
    
    foreach ($users as $user) {
      // Skip user ID 1 (super admin)
      if ($user->id() == 1) {
        continue;
      }
      
      $uid = $user->id();
      $roles = $user->getRoles(TRUE); // Exclude authenticated role
      $role_badge = in_array('reviewer', $roles) ? '👩‍🏫' : '⭐';
      
      // Check assignment status
      $assigned_count = isset($reviewer_assignments[$uid]) ? count($reviewer_assignments[$uid]) : 0;
      
      if ($assigned_count === 0) {
        // Not assigned to any selected abstracts
        $role_text = in_array('reviewer', $roles) ? ' (Reviewer)' : ' (New Reviewer)';
        $options[$uid] = $user->getDisplayName() . ' ' . $role_badge . $role_text;
      } elseif ($assigned_count === $total_abstracts) {
        // Already assigned to ALL selected abstracts
        $options[$uid] = $user->getDisplayName() . ' 📌 (Already Assigned to All)';
      } else {
        // Partially assigned
        $options[$uid] = $user->getDisplayName() . ' ' . $role_badge . ' (Assigned to ' . $assigned_count . '/' . $total_abstracts . ')';
      }
    }

    return $options;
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
      $abstract = $this->database->select('avt_conference_abstract_submissions', 'a')
        ->fields('a', ['status', 'webform_submission_id'])
        ->condition('id', $abstract_id)
        ->execute()
        ->fetchObject();

      if ($abstract && $abstract->status === 'pending') {
        $this->database->update('avt_conference_abstract_submissions')
          ->fields(['status' => 'under_review'])
          ->condition('id', $abstract_id)
          ->execute();

        // Log status change
        $this->database->insert('avt_conference_abstract_status_history')
          ->fields([
            'abstract_version_id' => $abstract_id,
            'submission_id' => $abstract->webform_submission_id,
            'old_status' => 'pending',
            'new_status' => 'under_review',
            'changed_by_uid' => $this->currentUser->id(),
            'changed_at' => time(),
            'change_reason' => 'Reviewers assigned (bulk assignment)',
          ])
          ->execute();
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

    // Get abstract details
    $abstract = $this->database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a', ['abstract_title', 'webform_submission_id'])
      ->condition('id', $abstract_id)
      ->execute()
      ->fetchObject();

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
      'abstract_title' => $abstract->abstract_title,
      'abstract_id' => $abstract_id,
      'submission_id' => $abstract->webform_submission_id,
    ];

    $mailManager->mail('avt_conference', 'reviewer_assignment', $reviewer->getEmail(), $reviewer->getPreferredLangcode(), $params, NULL, TRUE);
  }

}
