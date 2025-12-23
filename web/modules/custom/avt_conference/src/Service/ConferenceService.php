<?php

namespace Drupal\avt_conference\Service;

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
      'payment_submissions' => 0,
      'other_submissions' => 0,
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
        elseif ($submission['submission_type'] === 'payment') {
          $stats['payment_submissions']++;
        }
        else {
          $stats['other_submissions']++;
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
   * Get registration form for a conference.
   *
   * @param \Drupal\node\Entity\Node $conference_node
   *   The conference node.
   *
   * @return \Drupal\webform\Entity\Webform|null
   *   The registration webform or NULL.
   */
  private function getRegistrationWebform($conference_node) {
    $conference_id = $conference_node->id();
    
    // Check if conference has registration form assigned (SINGLE SOURCE)
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    foreach ($all_webforms as $webform) {
      $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
      if ($assigned_conference == $conference_id && $form_type === 'registration') {
        return $webform;
      }
    }
    
    return NULL;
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
    $registration_webform = $this->getRegistrationWebform($conference_node);
    
    if (!$registration_webform) {
      return FALSE;
    }
    
    // Check if the webform itself is open (scheduled/open status)
    if (!$registration_webform->isOpen()) {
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
   * Get registration schedule information.
   *
   * @param \Drupal\node\Entity\Node $conference_node
   *   The conference node.
   *
   * @return array
   *   Array with registration schedule details.
   */
  public function getRegistrationSchedule($conference_node) {
    $schedule = [
      'has_form' => FALSE,
      'is_open' => FALSE,
      'status' => 'closed',
      'open_date' => NULL,
      'close_date' => NULL,
      'formatted_open_date' => NULL,
      'formatted_close_date' => NULL,
    ];
    
    $registration_webform = $this->getRegistrationWebform($conference_node);
    
    if (!$registration_webform) {
      return $schedule;
    }
    
    $schedule['has_form'] = TRUE;
    
    // Check conference status
    $conf_status = $conference_node->get('field_conference_status')->value;
    if ($conf_status && in_array($conf_status, ['cancelled', 'completed'])) {
      $schedule['status'] = $conf_status;
      return $schedule;
    }
    
    // Get webform status
    $schedule['is_open'] = $registration_webform->isOpen();
    
    // Get the raw webform data to access open/close dates directly
    $webform_data = $registration_webform->toArray();
    
    // Get site timezone for proper date display - handle both array and string formats
    $timezone_config = \Drupal::config('system.date')->get('timezone');
    $site_timezone = is_array($timezone_config) ? ($timezone_config['default'] ?? 'UTC') : ($timezone_config ?: 'UTC');
    
    // Check for open date
    if (!empty($webform_data['open'])) {
      $schedule['open_date'] = $webform_data['open'];
      try {
        // Parse as UTC and convert to site timezone for display
        $open_datetime = new \DateTime($webform_data['open'], new \DateTimeZone('UTC'));
        $open_datetime->setTimezone(new \DateTimeZone($site_timezone));
        $schedule['formatted_open_date'] = $open_datetime->format('M j, Y');
      } catch (\Exception $e) {
        \Drupal::logger('conference_service')->error('Error parsing open date: @message', ['@message' => $e->getMessage()]);
      }
    }
    
    // Check for close date
    if (!empty($webform_data['close'])) {
      $schedule['close_date'] = $webform_data['close'];
      try {
        // Parse as UTC and convert to site timezone for display
        $close_datetime = new \DateTime($webform_data['close'], new \DateTimeZone('UTC'));
        $close_datetime->setTimezone(new \DateTimeZone($site_timezone));
        $schedule['formatted_close_date'] = $close_datetime->format('M j, Y');
      } catch (\Exception $e) {
        \Drupal::logger('conference_service')->error('Error parsing close date: @message', ['@message' => $e->getMessage()]);
      }
    }
    
    // Determine status based on dates first, then fallback to isOpen()
    $current_time = time();
    
    if ($schedule['open_date'] || $schedule['close_date']) {
      try {
        $open_timestamp = $schedule['open_date'] ? strtotime($schedule['open_date']) : NULL;
        $close_timestamp = $schedule['close_date'] ? strtotime($schedule['close_date']) : NULL;
        
        if ($open_timestamp && $current_time < $open_timestamp) {
          // Registration opens in the future
          $schedule['status'] = 'scheduled';
        }
        elseif ($close_timestamp && $current_time > $close_timestamp) {
          // Registration has closed
          $schedule['status'] = 'closed';
        }
        elseif ($schedule['is_open']) {
          // Currently open
          $schedule['status'] = 'open';
        }
        else {
          // Default to closed if not explicitly open
          $schedule['status'] = 'closed';
        }
      } catch (\Exception $e) {
        // If date parsing fails, use isOpen() as fallback
        $schedule['status'] = $schedule['is_open'] ? 'open' : 'closed';
      }
    }
    elseif ($schedule['is_open']) {
      // No dates set, but form is open
      $schedule['status'] = 'open';
    }
    else {
      // No dates and not open
      $schedule['status'] = 'closed';
    }
    
    return $schedule;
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
    $registration_schedule = $this->getRegistrationSchedule($conference_node);
    
    $details = [
      'id' => $conference_node->id(),
      'title' => $conference_node->getTitle(),
      'url' => $conference_node->toUrl()->toString(),
      'status' => $conference_node->get('field_conference_status')->value ?: 'active',
      'venue' => $conference_node->get('field_venue')->value ?: 'TBA',
      'dates' => $this->formatConferenceDates($conference_node),
      'description' => '',
      'registration_open' => $this->isRegistrationOpen($conference_node),
      'registration_schedule' => $registration_schedule,
    ];
    echo '<pre>'; var_dump($details); echo '</pre>';
    die();
    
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
    $conference_id = $conference_node->id();
    
    // Load all webforms assigned to this conference (SINGLE SOURCE)
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    foreach ($all_webforms as $webform_id => $webform) {
      $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      if ($assigned_conference == $conference_id) {
        $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type', 'other');
        $priority = $webform->getThirdPartySetting('avt_conference', 'display_priority', 50);
        
        $forms[$form_type] = [
          'id' => $webform->id(),
          'title' => $webform->label(),
          'description' => $webform->getDescription(),
          'type' => $form_type,
          'priority' => $priority,
          'url' => Url::fromRoute('entity.webform.canonical', ['webform' => $webform->id()], [
            'query' => ['source_entity_type' => 'node', 'source_entity_id' => $conference_id]
          ])->toString(),
          'required' => ($form_type === 'registration'),
          'is_open' => $webform->isOpen(),
        ];
      }
    }
    
    // Sort by priority
    uasort($forms, function($a, $b) {
      return $a['priority'] - $b['priority'];
    });
    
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
   * Determine submission type based on webform third-party settings.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return string
   *   The submission type (registration, abstract, payment, or other).
   */
  private function getSubmissionType($webform_id) {
    // Load webform and get form_type from third-party settings
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $webform = $webform_storage->load($webform_id);
    
    if ($webform) {
      $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
      if ($form_type) {
        return $form_type;
      }
    }
    
    // Fallback: guess from webform ID for backwards compatibility
    if (strpos($webform_id, 'registration') !== FALSE) {
      return 'registration';
    }
    elseif (strpos($webform_id, 'abstract') !== FALSE) {
      return 'abstract';
    }
    elseif (strpos($webform_id, 'payment') !== FALSE || strpos($webform_id, 'fee') !== FALSE) {
      return 'payment';
    }
    
    return 'other';
  }

  /**
   * Get webforms assigned to a specific conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param string $form_type
   *   Optional. Filter by form type (registration, abstract, payment, other).
   *
   * @return array
   *   Array of webform entities assigned to this conference.
   */
  public function getWebformsForConference($conference_id, $form_type = NULL) {
    $webforms = [];
    
    try {
      $webform_storage = $this->entityTypeManager->getStorage('webform');
      $all_webforms = $webform_storage->loadMultiple();
      
      foreach ($all_webforms as $webform_id => $webform) {
        // Check if assigned to this conference
        $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        
        if ($assigned_conference == $conference_id) {
          // If form_type filter is specified, check it
          if ($form_type) {
            $webform_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
            if ($webform_type !== $form_type) {
              continue;
            }
          }
          
          $webforms[$webform_id] = $webform;
        }
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('conference_service')->error('Error loading webforms for conference: @message', ['@message' => $e->getMessage()]);
    }
    
    return $webforms;
  }

  /**
   * Get a specific form type for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param string $form_type
   *   The form type (registration, abstract, payment, other).
   *
   * @return \Drupal\webform\Entity\Webform|null
   *   The webform entity or NULL if not found.
   */
  public function getConferenceFormByType($conference_id, $form_type) {
    $webforms = $this->getWebformsForConference($conference_id, $form_type);
    return !empty($webforms) ? reset($webforms) : NULL;
  }

}