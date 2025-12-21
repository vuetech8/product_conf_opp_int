<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\user\Entity\User;
use Drupal\node\Entity\Node;

/**
 * Service for managing report manager assignments to conferences.
 */
class ReportAssignmentService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * Constructs a ReportAssignmentService.
   */
  public function __construct(Connection $database, AccountProxyInterface $current_user, MailManagerInterface $mail_manager) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
  }

  /**
   * Assign a report manager to a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param int $user_id
   *   The user ID to assign as report manager.
   * @param array $permissions
   *   Array of permissions: view, export_csv, export_pdf.
   * @param string $notes
   *   Optional notes about the assignment.
   * @param bool $send_notification
   *   Whether to send email notification.
   *
   * @return int|false
   *   The assignment ID if successful, FALSE on failure.
   */
  public function assignReportManager($conference_id, $user_id, array $permissions = [], $notes = '', $send_notification = TRUE) {
    // Check if already assigned
    if ($this->isAssigned($conference_id, $user_id)) {
      \Drupal::messenger()->addWarning(t('This user is already assigned as a report manager for this conference.'));
      return FALSE;
    }

    // Default permissions if none provided
    if (empty($permissions)) {
      $permissions = ['view' => TRUE, 'export_csv' => TRUE, 'export_pdf' => TRUE];
    }

    $current_time = time();
    $assigned_by_uid = $this->currentUser->id();

    try {
      $assignment_id = $this->database->insert('avt_conference_report_assignments')
        ->fields([
          'conference_id' => $conference_id,
          'user_id' => $user_id,
          'assigned_by_uid' => $assigned_by_uid,
          'assigned_at' => $current_time,
          'permissions' => json_encode($permissions),
          'notes' => $notes,
          'status' => 'active',
        ])
        ->execute();

      // Grant report_manager role if user doesn't have it
      $user = User::load($user_id);
      if ($user && !$user->hasRole('report_manager')) {
        $user->addRole('report_manager');
        $user->save();
      }

      // Send notification
      if ($send_notification) {
        $this->sendAssignmentNotification($conference_id, $user_id, $assigned_by_uid);
      }

      \Drupal::messenger()->addStatus(t('Report manager assigned successfully.'));
      return $assignment_id;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Failed to assign report manager: @message', ['@message' => $e->getMessage()]);
      \Drupal::messenger()->addError(t('Failed to assign report manager. Please try again.'));
      return FALSE;
    }
  }

  /**
   * Check if a user is already assigned to a conference.
   */
  public function isAssigned($conference_id, $user_id) {
    $count = $this->database->select('avt_conference_report_assignments', 'r')
      ->condition('conference_id', $conference_id)
      ->condition('user_id', $user_id)
      ->condition('status', 'active')
      ->countQuery()
      ->execute()
      ->fetchField();

    return $count > 0;
  }

  /**
   * Get all conferences assigned to a report manager.
   *
   * @param int $user_id
   *   The user ID of the report manager.
   *
   * @return array
   *   Array of conference data.
   */
  public function getAssignedConferences($user_id) {
    $query = $this->database->select('avt_conference_report_assignments', 'r');
    $query->fields('r');
    $query->condition('r.user_id', $user_id);
    $query->condition('r.status', 'active');
    $query->orderBy('r.assigned_at', 'DESC');

    $assignments = $query->execute()->fetchAll();

    $conferences = [];
    foreach ($assignments as $assignment) {
      $conference = Node::load($assignment->conference_id);
      if ($conference && $conference->bundle() === 'conference') {
        $conferences[] = [
          'assignment_id' => $assignment->id,
          'conference_id' => $assignment->conference_id,
          'conference' => $conference,
          'permissions' => json_decode($assignment->permissions, TRUE),
          'assigned_at' => $assignment->assigned_at,
          'notes' => $assignment->notes,
        ];
      }
    }

    return $conferences;
  }

  /**
   * Get all report managers assigned to a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Array of report manager data.
   */
  public function getConferenceReportManagers($conference_id) {
    $query = $this->database->select('avt_conference_report_assignments', 'r');
    $query->fields('r');
    $query->condition('r.conference_id', $conference_id);
    $query->condition('r.status', 'active');
    $query->orderBy('r.assigned_at', 'DESC');

    $assignments = $query->execute()->fetchAll();

    $managers = [];
    foreach ($assignments as $assignment) {
      $user = User::load($assignment->user_id);
      $assigned_by = User::load($assignment->assigned_by_uid);
      
      if ($user) {
        $managers[] = [
          'assignment_id' => $assignment->id,
          'user_id' => $assignment->user_id,
          'user' => $user,
          'assigned_by' => $assigned_by,
          'permissions' => json_decode($assignment->permissions, TRUE),
          'assigned_at' => $assignment->assigned_at,
          'notes' => $assignment->notes,
        ];
      }
    }

    return $managers;
  }

  /**
   * Update report manager permissions.
   */
  public function updatePermissions($assignment_id, array $permissions, $notes = NULL) {
    $fields = [
      'permissions' => json_encode($permissions),
    ];

    if ($notes !== NULL) {
      $fields['notes'] = $notes;
    }

    try {
      $this->database->update('avt_conference_report_assignments')
        ->fields($fields)
        ->condition('id', $assignment_id)
        ->execute();

      \Drupal::messenger()->addStatus(t('Permissions updated successfully.'));
      return TRUE;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Failed to update permissions: @message', ['@message' => $e->getMessage()]);
      \Drupal::messenger()->addError(t('Failed to update permissions.'));
      return FALSE;
    }
  }

  /**
   * Remove a report manager assignment.
   */
  public function removeAssignment($assignment_id, $send_notification = TRUE) {
    // Get assignment details before removing
    $assignment = $this->database->select('avt_conference_report_assignments', 'r')
      ->fields('r')
      ->condition('id', $assignment_id)
      ->execute()
      ->fetchObject();

    if (!$assignment) {
      \Drupal::messenger()->addError(t('Assignment not found.'));
      return FALSE;
    }

    try {
      $this->database->update('avt_conference_report_assignments')
        ->fields(['status' => 'inactive'])
        ->condition('id', $assignment_id)
        ->execute();

      // Send notification
      if ($send_notification) {
        $this->sendRemovalNotification($assignment->conference_id, $assignment->user_id);
      }

      \Drupal::messenger()->addStatus(t('Report manager assignment removed.'));
      return TRUE;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Failed to remove assignment: @message', ['@message' => $e->getMessage()]);
      \Drupal::messenger()->addError(t('Failed to remove assignment.'));
      return FALSE;
    }
  }

  /**
   * Get statistics for report manager dashboard.
   */
  public function getReportManagerStatistics($user_id) {
    $conferences = $this->getAssignedConferences($user_id);
    
    $total_webforms = 0;
    $total_submissions = 0;

    foreach ($conferences as $conf_data) {
      $conference = $conf_data['conference'];
      $conference_id = $conference->id();
      
      // Get webforms for this conference via third-party settings
      $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
      $webforms = $webform_storage->loadMultiple();
      
      foreach ($webforms as $webform) {
        $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        if ($assigned_conference == $conference_id) {
          $total_webforms++;
          
          // Count submissions for this webform
          $webform_id = $webform->id();
          $count = $this->database->select('webform_submission', 'ws')
            ->condition('webform_id', $webform_id)
            ->countQuery()
            ->execute()
            ->fetchField();
          
          $total_submissions += $count;
        }
      }
    }

    return [
      'total_conferences' => count($conferences),
      'total_webforms' => $total_webforms,
      'total_submissions' => $total_submissions,
      'conferences' => $conferences,
    ];
  }

  /**
   * Send assignment notification email.
   */
  protected function sendAssignmentNotification($conference_id, $user_id, $assigned_by_uid) {
    $conference = Node::load($conference_id);
    $user = User::load($user_id);
    $assigned_by = User::load($assigned_by_uid);

    if (!$conference || !$user) {
      return;
    }

    $params = [
      'subject' => t('You have been assigned as Report Manager for @conference', [
        '@conference' => $conference->getTitle(),
      ]),
      'conference_name' => $conference->getTitle(),
      'conference_url' => $conference->toUrl('canonical', ['absolute' => TRUE])->toString(),
      'user_name' => $user->getDisplayName(),
      'assigned_by_name' => $assigned_by ? $assigned_by->getDisplayName() : 'Administrator',
      'dashboard_url' => \Drupal\Core\Url::fromRoute('avt_conference.report_manager_dashboard', [], ['absolute' => TRUE])->toString(),
    ];

    $this->mailManager->mail(
      'avt_conference',
      'report_manager_assigned',
      $user->getEmail(),
      $user->getPreferredLangcode(),
      $params
    );
  }

  /**
   * Send removal notification email.
   */
  protected function sendRemovalNotification($conference_id, $user_id) {
    $conference = Node::load($conference_id);
    $user = User::load($user_id);

    if (!$conference || !$user) {
      return;
    }

    $params = [
      'subject' => t('Report Manager assignment removed for @conference', [
        '@conference' => $conference->getTitle(),
      ]),
      'conference_name' => $conference->getTitle(),
      'user_name' => $user->getDisplayName(),
    ];

    $this->mailManager->mail(
      'avt_conference',
      'report_manager_removed',
      $user->getEmail(),
      $user->getPreferredLangcode(),
      $params
    );
  }

}
