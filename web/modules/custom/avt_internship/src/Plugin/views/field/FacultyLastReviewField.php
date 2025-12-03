<?php

namespace Drupal\avt_internship\Plugin\views\field;

use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A handler to show last review date from faculty reviews.
 *
 * @ingroup views_field_handlers
 *
 * @ViewsField("faculty_last_review_field")
 */
class FacultyLastReviewField extends FieldPluginBase {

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
    // Don't add anything to the query
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $submission_id = $this->getValue($values);
    
    if (!$submission_id) {
      return 'Not reviewed';
    }

    $current_user = \Drupal::currentUser();
    
    // Get most recent review date
    $timestamp = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r', ['reviewed_at'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $current_user->id())
      ->orderBy('reviewed_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchField();

    if ($timestamp) {
      return \Drupal::service('date.formatter')->format($timestamp, 'custom', 'M d, Y');
    }

    return 'Not reviewed';
  }

}
