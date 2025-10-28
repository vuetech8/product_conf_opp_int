<?php

namespace Drupal\user_management\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Service for managing conference-related data and user interactions.
 */
class ConferenceService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new ConferenceService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Get all available conferences.
   *
   * @param int $limit
   *   Number of conferences to return.
   *
   * @return array
   *   Array of conference data.
   */
  public function getAvailableConferences($limit = 10) {
    $conferences = [];
    
    try {
      $query = $this->entityTypeManager->getStorage('node')->getQuery()
        ->condition('type', 'conference')
        ->condition('status', 1)
        ->sort('created', 'DESC')
        ->range(0, $limit)
        ->accessCheck(TRUE);
      
      $nids = $query->execute();
      
      if ($nids) {
        $nodes = Node::loadMultiple($nids);
        
        foreach ($nodes as $node) {
          $conferences[] = [
            'id' => $node->id(),
            'title' => $node->getTitle(),
            'url' => $node->toUrl()->toString(),
            'status' => $node->get('field_conference_status')->value ?: 'active',
            'registration_fee' => $node->get('field_registration_fee')->value ?: '0.00',
            'venue' => $node->get('field_venue')->value ?: 'TBA',
            'dates' => $this->formatConferenceDates($node),
            'registration_open' => $this->isRegistrationOpen($node),
          ];
        }
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('conference_service')->error('Error loading conferences: @message', ['@message' => $e->getMessage()]);
    }
    
    return $conferences;
  }

  /**
   * Get user's conference registrations and submissions.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $limit
   *   Number of submissions to return.
   *
   * @return array
   *   Array of user's conference submissions.
   */
  public function getUserConferenceSubmissions($user_id, $limit = 10) {
    $submissions = [];
    
    try {
      // Get all webform submissions by this user
      $query = $this->entityTypeManager->getStorage('webform_submission')->getQuery()
        ->condition('uid', $user_id)
        ->sort('created', 'DESC')
        ->range(0, $limit)
        ->accessCheck(TRUE);
      
      $sids = $query->execute();
      
      if ($sids) {
        $webform_submissions = WebformSubmission::loadMultiple($sids);
        
        foreach ($webform_submissions as $submission) {
          $webform = $submission->getWebform();
          $source_entity = $submission->getSourceEntity();
          
          // Only include submissions related to conferences
          if ($source_entity && $source_entity->bundle() === 'conference') {
            $submission_data = $submission->getData();
            
            $submissions[] = [
              'id' => $submission->id(),
              'webform_id' => $webform->id(),
              'webform_title' => $webform->label(),
              'conference_id' => $source_entity->id(),
              'conference_title' => $source_entity->label(),
              'conference_url' => $source_entity->toUrl()->toString(),
              'submission_type' => $this->getSubmissionType($webform->id()),
              'status' => $submission->isDraft() ? 'draft' : 'submitted',
              'created' => $submission->getCreatedTime(),
              'data' => $submission_data,
            ];
          }
        }
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('conference_service')->error('Error loading user submissions: @message', ['@message' => $e->getMessage()]);
    }
    
    return $submissions;
  }

  /**
   * Get conference statistics for a user.
   *
   * @param int $user_id
   *   The user ID.
   *
   * @return array
   *   Array of statistics.
   */
  public function getUserConferenceStats($user_id) {
    $stats = [
      'total_registrations' => 0,
      'pending_submissions' => 0,
      'completed_registrations' => 0,
      'abstract_submissions' => 0,
      'travel_requests' => 0,
    ];
    
    try {
      $submissions = $this->getUserConferenceSubmissions($user_id, 100);
      
      foreach ($submissions as $submission) {
        if ($submission['submission_type'] === 'registration') {
          $stats['total_registrations']++;
          if ($submission['status'] === 'submitted') {
            $stats['completed_registrations']++;
          }
        }
        elseif ($submission['submission_type'] === 'abstract') {
          $stats['abstract_submissions']++;
        }
        elseif ($submission['submission_type'] === 'travel') {
          $stats['travel_requests']++;
        }
        
        if ($submission['status'] === 'draft') {
          $stats['pending_submissions']++;
        }
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('conference_service')->error('Error calculating user stats: @message', ['@message' => $e->getMessage()]);
    }
    
    return $stats;
  }

  /**
   * Check if registration is open for a conference.
   *
   * @param \Drupal\node\Entity\Node $conference_node
   *   The conference node.
   *
   * @return bool
   *   TRUE if registration is open.
   */
  private function isRegistrationOpen($conference_node) {
    // Check if conference has registration form
    if ($conference_node->get('field_registration_form')->isEmpty()) {
      return FALSE;
    }
    
    // Check conference status
    $status = $conference_node->get('field_conference_status')->value;
    if ($status && in_array($status, ['cancelled', 'completed'])) {
      return FALSE;
    }
    
    // Additional logic can be added here for date-based registration windows
    return TRUE;
  }

  /**
   * Format conference dates for display.
   *
   * @param \Drupal\node\Entity\Node $conference_node
   *   The conference node.
   *
   * @return string
   *   Formatted date string.
   */
  private function formatConferenceDates($conference_node) {
    if (!$conference_node->get('field_conference_dates')->isEmpty()) {
      $date_values = $conference_node->get('field_conference_dates')->getValue();
      if (!empty($date_values[0])) {
        $start_date = $date_values[0]['value'] ?? null;
        $end_date = $date_values[0]['end_value'] ?? null;
        
        if ($start_date) {
          $start_datetime = new \DateTime($start_date);
          $formatted = $start_datetime->format('M j, Y');
          if ($end_date && $end_date != $start_date) {
            $end_datetime = new \DateTime($end_date);
            $formatted .= ' - ' . $end_datetime->format('M j, Y');
          }
          return $formatted;
        }
      }
    }
    
    return 'Date TBA';
  }

  /**
   * Get detailed information about a conference.
   *
   * @param \Drupal\node\Entity\Node $conference_node
   *   The conference node.
   *
   * @return array
   *   Array of conference details.
   */
  public function getConferenceDetails($conference_node) {
    $details = [
      'id' => $conference_node->id(),
      'title' => $conference_node->getTitle(),
      'url' => $conference_node->toUrl()->toString(),
      'status' => $conference_node->get('field_conference_status')->value ?: 'active',
      'registration_fee' => $conference_node->get('field_registration_fee')->value ?: '0.00',
      'venue' => $conference_node->get('field_venue')->value ?: 'TBA',
      'dates' => $this->formatConferenceDates($conference_node),
      'description' => '',
      'registration_open' => $this->isRegistrationOpen($conference_node),
    ];
    
    // Get description/body if available
    if (!$conference_node->get('body')->isEmpty()) {
      $details['description'] = $conference_node->get('body')->processed;
    }
    
    return $details;
  }

  /**
   * Get all forms available for a conference.
   *
   * @param \Drupal\node\Entity\Node $conference_node
   *   The conference node.
   *
   * @return array
   *   Array of available forms with their details.
   */
  public function getConferenceForms($conference_node) {
    $forms = [];
    
    // Registration form
    if (!$conference_node->get('field_registration_form')->isEmpty()) {
      $webform = $conference_node->get('field_registration_form')->entity;
      if ($webform) {
        $forms['registration'] = [
          'id' => $webform->id(),
          'title' => $webform->label(),
          'description' => $webform->getDescription(),
          'type' => 'registration',
          'url' => Url::fromRoute('entity.webform.canonical', ['webform' => $webform->id()], [
            'query' => ['source_entity_type' => 'node', 'source_entity_id' => $conference_node->id()]
          ])->toString(),
          'required' => TRUE,
        ];
      }
    }
    
    // Abstract submission form
    if (!$conference_node->get('field_abstract_submission_form')->isEmpty()) {
      $webform = $conference_node->get('field_abstract_submission_form')->entity;
      if ($webform) {
        $forms['abstract'] = [
          'id' => $webform->id(),
          'title' => $webform->label(),
          'description' => $webform->getDescription(),
          'type' => 'abstract',
          'url' => Url::fromRoute('entity.webform.canonical', ['webform' => $webform->id()], [
            'query' => ['source_entity_type' => 'node', 'source_entity_id' => $conference_node->id()]
          ])->toString(),
          'required' => FALSE,
        ];
      }
    }
    
    // Travel form
    if (!$conference_node->get('field_travel_form')->isEmpty()) {
      $webform = $conference_node->get('field_travel_form')->entity;
      if ($webform) {
        $forms['travel'] = [
          'id' => $webform->id(),
          'title' => $webform->label(),
          'description' => $webform->getDescription(),
          'type' => 'travel',
          'url' => Url::fromRoute('entity.webform.canonical', ['webform' => $webform->id()], [
            'query' => ['source_entity_type' => 'node', 'source_entity_id' => $conference_node->id()]
          ])->toString(),
          'required' => FALSE,
        ];
      }
    }
    
    return $forms;
  }

  /**
   * Get user's submissions for a specific conference.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $limit
   *   Number of submissions to return.
   * @param int $conference_id
   *   Optional conference ID to filter by.
   *
   * @return array
   *   Array of user's conference submissions.
   */
  public function getUserConferenceSubmissionsForConference($user_id, $limit = 10, $conference_id = NULL) {
    $submissions = $this->getUserConferenceSubmissions($user_id, $limit);
    
    // Filter by conference ID if provided
    if ($conference_id) {
      $submissions = array_filter($submissions, function($submission) use ($conference_id) {
        return $submission['conference_id'] == $conference_id;
      });
    }
    
    return $submissions;
  }

  /**
   * Check if user has submitted a specific form for a conference.
   *
   * @param int $user_id
   *   The user ID.
   * @param string $webform_id
   *   The webform ID.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return bool|array
   *   FALSE if not submitted, or submission data if submitted.
   */
  public function hasUserSubmittedForm($user_id, $webform_id, $conference_id) {
    try {
      $query = $this->entityTypeManager->getStorage('webform_submission')->getQuery()
        ->condition('uid', $user_id)
        ->condition('webform_id', $webform_id)
        ->condition('entity_type', 'node')
        ->condition('entity_id', $conference_id)
        ->accessCheck(TRUE);
      
      $sids = $query->execute();
      
      if ($sids) {
        $submission = WebformSubmission::load(reset($sids));
        return [
          'id' => $submission->id(),
          'status' => $submission->isDraft() ? 'draft' : 'submitted',
          'created' => $submission->getCreatedTime(),
          'data' => $submission->getData(),
        ];
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('conference_service')->error('Error checking user submission: @message', ['@message' => $e->getMessage()]);
    }
    
    return FALSE;
  }

  /**
   * Determine submission type based on webform ID.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return string
   *   The submission type.
   */
  private function getSubmissionType($webform_id) {
    if (strpos($webform_id, 'registration') !== FALSE) {
      return 'registration';
    }
    elseif (strpos($webform_id, 'abstract') !== FALSE) {
      return 'abstract';
    }
    elseif (strpos($webform_id, 'travel') !== FALSE) {
      return 'travel';
    }
    
    return 'other';
  }

}