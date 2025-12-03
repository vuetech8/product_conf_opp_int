<?php

namespace Drupal\avt_internship\Plugin\views\field;

use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A handler to provide faculty review status from custom table.
 *
 * @ingroup views_field_handlers
 *
 * @ViewsField("faculty_review_status_field")
 */
class FacultyReviewStatusField extends FieldPluginBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * {@inheritdoc}
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, Connection $database) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('database')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function query() {
    // Don't add anything to the query - we'll fetch data in render()
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $submission_id = $this->getValue($values);
    
    if (!$submission_id) {
      return '';
    }

    $current_user = \Drupal::currentUser();
    
    // Get reviews for this submission by current faculty
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r', ['review_status', 'preference_number'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $current_user->id())
      ->execute()
      ->fetchAll();

    if (empty($reviews)) {
      return '<span class="badge badge-warning">⏳ PENDING REVIEW</span>';
    }

    // Count accept/reject
    $accept_count = 0;
    $reject_count = 0;
    $statuses = [];
    
    foreach ($reviews as $review) {
      if ($review->review_status === 'accept') {
        $accept_count++;
        $statuses[] = '✅';
      } elseif ($review->review_status === 'reject') {
        $reject_count++;
        $statuses[] = '❌';
      }
    }

    // Build badge
    if ($accept_count > 0 && $reject_count > 0) {
      // Mixed
      return '<span class="badge badge-info" title="' . $accept_count . ' accepted, ' . $reject_count . ' rejected">🔀 MIXED (' . implode(' ', $statuses) . ')</span>';
    } elseif ($accept_count > 0) {
      // All accepted
      if ($accept_count > 1) {
        return '<span class="badge badge-success">✅ ACCEPT (x' . $accept_count . ')</span>';
      }
      return '<span class="badge badge-success">✅ ACCEPT</span>';
    } elseif ($reject_count > 0) {
      // All rejected
      if ($reject_count > 1) {
        return '<span class="badge badge-danger">❌ REJECT (x' . $reject_count . ')</span>';
      }
      return '<span class="badge badge-danger">❌ REJECT</span>';
    }

    return '<span class="badge badge-secondary">Unknown</span>';
  }

}
