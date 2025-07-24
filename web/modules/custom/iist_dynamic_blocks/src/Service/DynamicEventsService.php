<?php

namespace Drupal\iist_dynamic_blocks\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Service for handling dynamic events logic.
 */
class DynamicEventsService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * Constructs a DynamicEventsService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, TimeInterface $time) {
    $this->entityTypeManager = $entity_type_manager;
    $this->time = $time;
  }

  /**
   * Check if there are upcoming events.
   *
   * @param string $date_field
   *   The machine name of the date field.
   * @param array $filters
   *   Optional filters to apply.
   *
   * @return bool
   *   TRUE if there are upcoming events, FALSE otherwise.
   */
  public function hasUpcomingEvents($date_field = 'field_event_date', array $filters = []) {
    $count = $this->getEventsCount('upcoming', $date_field, $filters);
    return $count > 0;
  }

  /**
   * Get count of events based on criteria.
   *
   * @param string $type
   *   Either 'upcoming' or 'past'.
   * @param string $date_field
   *   The machine name of the date field.
   * @param array $filters
   *   Optional filters to apply.
   *
   * @return int
   *   Count of events.
   */
  public function getEventsCount($type, $date_field = 'field_event_date', array $filters = []) {
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->condition('status', 1)
      ->condition('type', 'events')
      ->accessCheck(TRUE);

    // Apply date filter
    $current_timestamp = $this->getCurrentTimestamp();
    if ($type === 'upcoming') {
      $query->condition($date_field, $current_timestamp, '>=');
    } else {
      $query->condition($date_field, $current_timestamp, '<');
    }

    // Apply additional filters
    foreach ($filters as $field => $value) {
      if (!empty($value)) {
        $query->condition($field, $value);
      }
    }

    return $query->count()->execute();
  }

  /**
   * Get events based on criteria.
   *
   * @param string $type
   *   Either 'upcoming' or 'past'.
   * @param string $date_field
   *   The machine name of the date field.
   * @param array $filters
   *   Optional filters to apply.
   * @param int $limit
   *   Maximum number of events to return.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of event nodes.
   */
  public function getEvents($type, $date_field = 'field_event_date', array $filters = [], $limit = 10) {
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->condition('status', 1)
      ->condition('type', 'events')
      ->accessCheck(TRUE)
      ->range(0, $limit);

    // Apply date filter and sorting
    $current_timestamp = $this->getCurrentTimestamp();
    if ($type === 'upcoming') {
      $query->condition($date_field, $current_timestamp, '>=');
      $query->sort($date_field, 'ASC');
    } else {
      $query->condition($date_field, $current_timestamp, '<');
      $query->sort($date_field, 'DESC');
    }

    // Apply additional filters
    foreach ($filters as $field => $value) {
      if (!empty($value)) {
        $query->condition($field, $value);
      }
    }

    $nids = $query->execute();
    
    if (empty($nids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

  /**
   * Get current timestamp in the correct format.
   *
   * @return string
   *   Current timestamp.
   */
  protected function getCurrentTimestamp() {
    $current_date = new DrupalDateTime('now');
    $current_date->setTimezone(new \DateTimeZone('UTC'));
    return $current_date->format('Y-m-d\TH:i:s');
  }

  /**
   * Get events data for a specific department.
   *
   * @param string $department
   *   The department identifier.
   * @param string $date_field
   *   The machine name of the date field.
   * @param int $limit
   *   Maximum number of events per type.
   *
   * @return array
   *   Array containing upcoming and past events data.
   */
  public function getDepartmentEventsData($department, $date_field = 'field_event_date', $limit = 5) {
    $filters = [];
    if (!empty($department)) {
      $filters['field_department_name.target_id'] = $department;
    }

    $upcoming_count = $this->getEventsCount('upcoming', $date_field, $filters);
    $past_count = $this->getEventsCount('past', $date_field, $filters);

    return [
      'has_upcoming' => $upcoming_count > 0,
      'upcoming_count' => $upcoming_count,
      'past_count' => $past_count,
      'upcoming_events' => $this->getEvents('upcoming', $date_field, $filters, $limit),
      'past_events' => $this->getEvents('past', $date_field, $filters, $limit),
    ];
  }

}
