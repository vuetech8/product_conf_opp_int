<?php

namespace Drupal\avt_internship\Plugin\views\field;

use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A handler to show best priority from faculty reviews.
 *
 * @ingroup views_field_handlers
 *
 * @ViewsField("faculty_review_priority_field")
 */
class FacultyReviewPriorityField extends FieldPluginBase {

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
      return '—';
    }

    $current_user = \Drupal::currentUser();
    
    // Get best (lowest) priority from accepted reviews
    $priority = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r', ['selection_priority'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $current_user->id())
      ->condition('review_status', 'accept')
      ->orderBy('selection_priority', 'ASC')
      ->range(0, 1)
      ->execute()
      ->fetchField();

    if ($priority) {
      return '<span class="badge badge-primary">' . $priority . '</span>';
    }

    return '—';
  }

}
