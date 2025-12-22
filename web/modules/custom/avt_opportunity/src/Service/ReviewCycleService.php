<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Service for managing post review cycles.
 */
class ReviewCycleService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ReviewCycleService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Get all review cycles for a post configuration.
   *
   * @param int $post_config_id
   *   The post configuration ID.
   * @param string|null $status
   *   Optional status filter.
   *
   * @return array
   *   Array of review cycles.
   */
  public function getCyclesByPost($post_config_id, $status = NULL) {
    $query = $this->database->select('avt_post_review_cycles', 'rc')
      ->fields('rc')
      ->condition('post_config_id', $post_config_id)
      ->orderBy('start_date', 'DESC');

    if ($status) {
      $query->condition('status', $status);
    }

    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get a specific review cycle.
   *
   * @param int $cycle_id
   *   The cycle ID.
   *
   * @return array|bool
   *   The cycle data or FALSE.
   */
  public function getCycle($cycle_id) {
    $result = $this->database->select('avt_post_review_cycles', 'rc')
      ->fields('rc')
      ->condition('id', $cycle_id)
      ->execute()
      ->fetchAssoc();

    return $result ?: FALSE;
  }

  /**
   * Get the current active cycle for a post.
   *
   * For batch mode: Returns cycle where current time is between start_date and end_date
   * For continuous mode: Returns current quarter
   *
   * @param int $post_config_id
   *   The post configuration ID.
   * @param string $post_mode
   *   The post mode (continuous or batch).
   *
   * @return array|bool
   *   The active cycle or FALSE.
   */
  public function getActiveCycle($post_config_id, $post_mode = 'batch') {
    $now = time();

    if ($post_mode === 'batch') {
      // For batch mode, find cycle where current time is within range
      return $this->database->select('avt_post_review_cycles', 'rc')
        ->fields('rc')
        ->condition('post_config_id', $post_config_id)
        ->condition('start_date', $now, '<=')
        ->condition('end_date', $now, '>=')
        ->condition('status', ['pending', 'active'], 'IN')
        ->execute()
        ->fetchAssoc() ?: FALSE;
    }
    else {
      // For continuous mode, find current quarter cycle
      return $this->database->select('avt_post_review_cycles', 'rc')
        ->fields('rc')
        ->condition('post_config_id', $post_config_id)
        ->condition('start_date', $now, '<=')
        ->condition('end_date', $now, '>=')
        ->condition('cycle_type', 'quarterly')
        ->execute()
        ->fetchAssoc() ?: FALSE;
    }
  }

  /**
   * Get the next upcoming cycle for a post.
   *
   * @param int $post_config_id
   *   The post configuration ID.
   *
   * @return array|bool
   *   The next cycle or FALSE.
   */
  public function getNextCycle($post_config_id) {
    $now = time();

    return $this->database->select('avt_post_review_cycles', 'rc')
      ->fields('rc')
      ->condition('post_config_id', $post_config_id)
      ->condition('start_date', $now, '>')
      ->condition('status', ['pending', 'active'], 'IN')
      ->orderBy('start_date', 'ASC')
      ->range(0, 1)
      ->execute()
      ->fetchAssoc() ?: FALSE;
  }

  /**
   * Create a new review cycle.
   *
   * @param array $cycle_data
   *   The cycle data.
   *
   * @return int|bool
   *   The new cycle ID or FALSE.
   */
  public function createCycle(array $cycle_data) {
    $now = time();
    
    $cycle_data += [
      'status' => 'pending',
      'created_at' => $now,
      'updated_at' => $now,
    ];

    try {
      return $this->database->insert('avt_post_review_cycles')
        ->fields($cycle_data)
        ->execute();
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_opportunity')->error('Error creating review cycle: @message', ['@message' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Update a review cycle.
   *
   * @param int $cycle_id
   *   The cycle ID.
   * @param array $cycle_data
   *   The cycle data to update.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function updateCycle($cycle_id, array $cycle_data) {
    $cycle_data['updated_at'] = time();

    try {
      $num_updated = $this->database->update('avt_post_review_cycles')
        ->fields($cycle_data)
        ->condition('id', $cycle_id)
        ->execute();

      return $num_updated > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_opportunity')->error('Error updating review cycle: @message', ['@message' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Delete a review cycle.
   *
   * @param int $cycle_id
   *   The cycle ID.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function deleteCycle($cycle_id) {
    try {
      // Check if cycle has applications
      $app_count = $this->database->select('avt_post_candidate_applications', 'a')
        ->condition('review_cycle_id', $cycle_id)
        ->countQuery()
        ->execute()
        ->fetchField();

      if ($app_count > 0) {
        \Drupal::messenger()->addError(t('Cannot delete cycle with existing applications.'));
        return FALSE;
      }

      $num_deleted = $this->database->delete('avt_post_review_cycles')
        ->condition('id', $cycle_id)
        ->execute();

      return $num_deleted > 0;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_opportunity')->error('Error deleting review cycle: @message', ['@message' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Auto-generate quarterly cycles for a post.
   *
   * @param int $post_config_id
   *   The post configuration ID.
   * @param int $year
   *   The year to generate cycles for.
   *
   * @return int
   *   Number of cycles created.
   */
  public function generateQuarterlyCycles($post_config_id, $year = NULL) {
    if (!$year) {
      $year = (int) date('Y');
    }

    $quarters = [
      ['Q1', 1, 1, 3, 31],   // Q1: Jan 1 - Mar 31
      ['Q2', 4, 1, 6, 30],   // Q2: Apr 1 - Jun 30
      ['Q3', 7, 1, 9, 30],   // Q3: Jul 1 - Sep 30
      ['Q4', 10, 1, 12, 31], // Q4: Oct 1 - Dec 31
    ];

    $created = 0;

    foreach ($quarters as $quarter) {
      [$q_name, $start_month, $start_day, $end_month, $end_day] = $quarter;

      $cycle_name = "{$q_name}-{$year}";
      
      // Check if cycle already exists
      $exists = $this->database->select('avt_post_review_cycles', 'rc')
        ->condition('post_config_id', $post_config_id)
        ->condition('cycle_name', $cycle_name)
        ->countQuery()
        ->execute()
        ->fetchField();

      if ($exists) {
        continue;
      }

      $start_date = mktime(0, 0, 0, $start_month, $start_day, $year);
      $end_date = mktime(23, 59, 59, $end_month, $end_day, $year);

      $cycle_data = [
        'post_config_id' => $post_config_id,
        'cycle_name' => $cycle_name,
        'cycle_type' => 'quarterly',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'status' => 'pending',
      ];

      if ($this->createCycle($cycle_data)) {
        $created++;
      }
    }

    return $created;
  }

  /**
   * Get application count for a cycle.
   *
   * @param int $cycle_id
   *   The cycle ID.
   * @param string|null $status
   *   Optional status filter.
   *
   * @return int
   *   The application count.
   */
  public function getApplicationCount($cycle_id, $status = NULL) {
    $query = $this->database->select('avt_post_candidate_applications', 'a')
      ->condition('review_cycle_id', $cycle_id);

    if ($status) {
      $query->condition('application_status', $status);
    }

    return $query->countQuery()->execute()->fetchField();
  }

  /**
   * Get all applications for a cycle.
   *
   * @param int $cycle_id
   *   The cycle ID.
   *
   * @return array
   *   Array of applications.
   */
  public function getCycleApplications($cycle_id) {
    return $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a')
      ->condition('review_cycle_id', $cycle_id)
      ->orderBy('applied_at', 'DESC')
      ->execute()
      ->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Check if a user has applied in a specific cycle.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $cycle_id
   *   The cycle ID.
   *
   * @return bool
   *   TRUE if user has applied, FALSE otherwise.
   */
  public function hasUserAppliedInCycle($user_id, $cycle_id) {
    $count = $this->database->select('avt_post_candidate_applications', 'a')
      ->condition('candidate_uid', $user_id)
      ->condition('review_cycle_id', $cycle_id)
      ->countQuery()
      ->execute()
      ->fetchField();

    return $count > 0;
  }

  /**
   * Check if a user has any pending application for a post.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $post_config_id
   *   The post configuration ID.
   *
   * @return bool
   *   TRUE if user has pending application, FALSE otherwise.
   */
  public function hasUserPendingApplication($user_id, $post_config_id) {
    $count = $this->database->query("
      SELECT COUNT(*) 
      FROM {avt_post_candidate_applications} a
      INNER JOIN {avt_post_review_cycles} rc ON a.review_cycle_id = rc.id
      WHERE a.candidate_uid = :uid 
        AND rc.post_config_id = :post_id
        AND a.application_status IN ('submitted', 'under_review')
        AND a.can_reapply = 0
    ", [
      ':uid' => $user_id,
      ':post_id' => $post_config_id,
    ])->fetchField();

    return $count > 0;
  }

}
