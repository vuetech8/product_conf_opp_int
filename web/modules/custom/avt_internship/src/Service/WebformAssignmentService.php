<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Service for managing webform submission assignments.
 */
class WebformAssignmentService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $currentUser;

  /**
   * The logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected LoggerChannelFactoryInterface $loggerFactory;

  /**
   * Constructs a WebformAssignmentService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, AccountInterface $current_user, LoggerChannelFactoryInterface $logger_factory) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Assign a webform submission to a faculty member.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param string $notes
   *   Assignment notes.
   *
   * @return bool
   *   TRUE if assignment was successful.
   */
  public function assignSubmissionToFaculty(int $submission_id, int $faculty_uid, string $notes = ''): bool {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->loggerFactory->get('avt_internship')->error('Submission @id not found', ['@id' => $submission_id]);
        return FALSE;
      }

      // Verify faculty user exists and has faculty role
      $faculty_user = User::load($faculty_uid);
      if (!$faculty_user || !$faculty_user->hasRole('faculty')) {
        $this->loggerFactory->get('avt_internship')->error('Invalid faculty user @uid', ['@uid' => $faculty_uid]);
        return FALSE;
      }

      // Assign submission to faculty
      $submission->setOwnerId($faculty_uid);
      
      // Add assignment notes
      if ($notes) {
        $existing_notes = $submission->getNotes();
        $assignment_note = "Assigned to {$faculty_user->getDisplayName()} by {$this->currentUser->getDisplayName()} on " . date('Y-m-d H:i:s') . "\nNotes: {$notes}";
        $new_notes = $existing_notes ? $existing_notes . "\n\n" . $assignment_note : $assignment_note;
        $submission->setNotes($new_notes);
      }

      // Mark as assigned (sticky)
      $submission->setSticky(TRUE);
      
      // Save the submission
      $submission->save();

      $this->loggerFactory->get('avt_internship')->info('Submission @sid assigned to faculty @faculty', [
        '@sid' => $submission_id,
        '@faculty' => $faculty_user->getDisplayName(),
      ]);

      return TRUE;

    } catch (\Exception $e) {
      $this->loggerFactory->get('avt_internship')->error('Error assigning submission @id: @error', [
        '@id' => $submission_id,
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Get submissions assigned to current user.
   *
   * @return array
   *   Array of webform submissions.
   */
  public function getAssignedSubmissions(): array {
    $submission_storage = $this->entityTypeManager->getStorage('webform_submission');
    
    $submissions = $submission_storage->loadByProperties([
      'uid' => $this->currentUser->id(),
    ]);

    return $submissions;
  }

  /**
   * Get unassigned submissions for a specific webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array of unassigned webform submissions.
   */
  public function getUnassignedSubmissions(string $webform_id = NULL): array {
    $submission_storage = $this->entityTypeManager->getStorage('webform_submission');
    
    $properties = ['uid' => 0]; // Anonymous submissions are unassigned
    if ($webform_id) {
      $properties['webform_id'] = $webform_id;
    }
    
    $submissions = $submission_storage->loadByProperties($properties);

    return $submissions;
  }

  /**
   * Get all submissions for a specific webform with assignment status.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array with 'assigned' and 'unassigned' submissions.
   */
  public function getSubmissionsByAssignmentStatus(string $webform_id): array {
    $submission_storage = $this->entityTypeManager->getStorage('webform_submission');
    
    $all_submissions = $submission_storage->loadByProperties([
      'webform_id' => $webform_id,
    ]);

    $assigned = [];
    $unassigned = [];

    foreach ($all_submissions as $submission) {
      if ($submission->getOwnerId() == 0) {
        $unassigned[] = $submission;
      } else {
        $assigned[] = $submission;
      }
    }

    return [
      'assigned' => $assigned,
      'unassigned' => $unassigned,
      'total' => count($all_submissions),
    ];
  }

  /**
   * Bulk assign submissions to faculty members.
   *
   * @param array $assignments
   *   Array of ['submission_id' => faculty_uid] assignments.
   * @param string $notes
   *   Common notes for all assignments.
   *
   * @return array
   *   Results of bulk assignment.
   */
  public function bulkAssignSubmissions(array $assignments, string $notes = ''): array {
    $results = [
      'success' => 0,
      'failed' => 0,
      'errors' => [],
    ];

    foreach ($assignments as $submission_id => $faculty_uid) {
      if ($this->assignSubmissionToFaculty($submission_id, $faculty_uid, $notes)) {
        $results['success']++;
      } else {
        $results['failed']++;
        $results['errors'][] = "Failed to assign submission {$submission_id}";
      }
    }

    $this->loggerFactory->get('avt_internship')->info('Bulk assignment completed: @success success, @failed failed', [
      '@success' => $results['success'],
      '@failed' => $results['failed'],
    ]);

    return $results;
  }

  /**
   * Remove assignment from a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if unassignment was successful.
   */
  public function unassignSubmission(int $submission_id): bool {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        return FALSE;
      }

      // Reset to anonymous (unassigned)
      $submission->setOwnerId(0);
      $submission->setSticky(FALSE);
      
      // Add unassignment note
      $existing_notes = $submission->getNotes();
      $unassignment_note = "Unassigned by {$this->currentUser->getDisplayName()} on " . date('Y-m-d H:i:s');
      $new_notes = $existing_notes ? $existing_notes . "\n\n" . $unassignment_note : $unassignment_note;
      $submission->setNotes($new_notes);
      
      $submission->save();

      return TRUE;

    } catch (\Exception $e) {
      $this->loggerFactory->get('avt_internship')->error('Error unassigning submission @id: @error', [
        '@id' => $submission_id,
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

}