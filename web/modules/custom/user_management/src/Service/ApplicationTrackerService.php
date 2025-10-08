<?php

namespace Drupal\user_management\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;

/**
 * Service for tracking job applications.
 */
class ApplicationTrackerService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs an ApplicationTrackerService object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, AccountProxyInterface $current_user, Connection $database) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
    $this->database = $database;
  }

  /**
   * Creates a job application record.
   */
  public function createJobApplication($user_id, $webform_id, $submission_id, $job_node_id = NULL) {
    $fields = [
      'user_id' => $user_id,
      'webform_id' => $webform_id,
      'submission_id' => $submission_id,
      'job_node_id' => $job_node_id,
      'status' => 'submitted',
      'applied_date' => \Drupal::time()->getRequestTime(),
    ];

    return $this->database->insert('user_job_applications')
      ->fields($fields)
      ->execute();
  }

  /**
   * Gets user applications.
   */
  public function getUserApplications($user_id, $limit = NULL) {
    // Get applications directly from webform submissions
    $storage = $this->entityTypeManager->getStorage('webform_submission');
    $query = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('uid', $user_id)
      ->condition('completed', 0, '>')
      ->sort('completed', 'DESC');

    // Filter to only job application webforms
    $webform_condition = $query->orConditionGroup()
      ->condition('webform_id', 'job_application', 'STARTS_WITH')
      ->condition('webform_id', 'job-application', 'STARTS_WITH');
    $query->condition($webform_condition);

    if ($limit) {
      $query->range(0, $limit);
    }

    $submission_ids = $query->execute();

    $applications = [];
    if (!empty($submission_ids)) {
      $submissions = $storage->loadMultiple($submission_ids);
      
      foreach ($submissions as $submission) {
        // Get basic submission info using raw database query for reliability
        $submission_data = $this->database->select('webform_submission', 'ws')
          ->fields('ws', ['sid', 'webform_id', 'uid', 'created', 'completed'])
          ->condition('sid', $submission->id())
          ->execute()
          ->fetchAssoc();
        
        if ($submission_data) {
          $webform = $this->entityTypeManager->getStorage('webform')->load($submission_data['webform_id']);
          
          $application = [
            'id' => $submission_data['sid'],
            'webform_id' => $submission_data['webform_id'],
            'webform_title' => $webform ? $webform->label() : $submission_data['webform_id'],
            'submission_id' => $submission_data['sid'],
            'applied_date' => $submission_data['completed'] ?: $submission_data['created'],
            'status' => 'submitted',
            'job_title' => '',
            'job_url' => '',
          ];

          // Try to get job details from webform title
          if ($webform) {
            $job_title = $webform->label();
            if (strpos($job_title, 'Job Application') !== FALSE) {
              $application['job_title'] = str_replace(['Job Application for ', 'New Job Application for '], '', $job_title);
            }
          }

          $applications[] = $application;
        }
      }
    }

    return $applications;
  }

  /**
   * Checks if user has already applied for a position.
   */
  public function hasUserApplied($user_id, $webform_id, $job_node_id = NULL) {
    $query = $this->database->select('user_job_applications', 'uja')
      ->fields('uja', ['id'])
      ->condition('user_id', $user_id)
      ->condition('webform_id', $webform_id);

    if ($job_node_id) {
      $query->condition('job_node_id', $job_node_id);
    }

    return $query->execute()->fetchField();
  }

  /**
   * Updates application status.
   */
  public function updateApplicationStatus($application_id, $status) {
    return $this->database->update('user_job_applications')
      ->fields(['status' => $status])
      ->condition('id', $application_id)
      ->execute();
  }
}