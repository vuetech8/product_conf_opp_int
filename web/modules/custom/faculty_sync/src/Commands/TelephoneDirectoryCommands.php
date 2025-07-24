<?php

namespace Drupal\faculty_sync\Commands;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\faculty_sync\Controller\TelephoneDirectoryController;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for telephone directory import.
 */
class TelephoneDirectoryCommands extends DrushCommands {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The telephone directory controller.
   *
   * @var \Drupal\faculty_sync\Controller\TelephoneDirectoryController
   */
  protected $telephoneController;

  /**
   * Constructs a TelephoneDirectoryCommands object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\faculty_sync\Controller\TelephoneDirectoryController $telephone_controller
   *   The telephone directory controller.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, TelephoneDirectoryController $telephone_controller) {
    $this->entityTypeManager = $entity_type_manager;
    $this->telephoneController = $telephone_controller;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('class_resolver')->getInstanceFromDefinition(TelephoneDirectoryController::class)
    );
  }

  /**
   * Import telephone directory from CSV file.
   *
   * @param string $file_path
   *   Path to the CSV file.
   * @param array $options
   *   Command options.
   *
   * @command telephone-directory:import
   * @aliases tdi
   * @option batch-size Number of records to process at once (default: 50)
   * @usage telephone-directory:import /path/to/file.csv
   *   Import telephone directory entries from CSV file.
   */
  public function import($file_path, array $options = ['batch-size' => 50]) {
    if (!file_exists($file_path)) {
      $this->logger()->error('File not found: ' . $file_path);
      return;
    }

    $batch_size = $options['batch-size'];
    $this->logger()->notice('Starting import from: ' . $file_path);
    
    // Use reflection to access the protected method
    $reflection = new \ReflectionClass($this->telephoneController);
    $method = $reflection->getMethod('processCsvBatch');
    $method->setAccessible(TRUE);
    
    $offset = 0;
    $total_processed = 0;
    $total_success = 0;
    $total_errors = [];

    do {
      $results = $method->invoke($this->telephoneController, $file_path, $offset, $batch_size);
      
      $total_processed += $results['processed'];
      $total_success += $results['success'];
      $total_errors = array_merge($total_errors, $results['errors']);
      
      $this->logger()->notice("Processed batch: {$results['processed']} records, {$results['success']} successful");
      
      $offset += $batch_size;
    } while ($results['has_more']);

    $this->logger()->success("Import completed! Total processed: $total_processed, Successful: $total_success, Errors: " . count($total_errors));
    
    if (!empty($total_errors)) {
      $this->logger()->warning('Errors encountered:');
      foreach (array_slice($total_errors, 0, 10) as $error) {
        $this->logger()->warning('  - ' . $error);
      }
      if (count($total_errors) > 10) {
        $this->logger()->warning('  ... and ' . (count($total_errors) - 10) . ' more errors.');
      }
    }
  }

  /**
   * Test the telephone directory import functionality with sample data.
   *
   * @command telephone-directory:test
   * @aliases tdt
   * @usage telephone-directory:test
   *   Test telephone directory import with sample data.
   */
  public function test() {
    $sample_file = \Drupal::service('extension.list.module')->getPath('faculty_sync') . '/sample_telephone_directory.csv';
    
    if (!file_exists($sample_file)) {
      $this->logger()->error('Sample file not found: ' . $sample_file);
      return;
    }

    $this->logger()->notice('Testing with sample data from: ' . $sample_file);
    $this->import($sample_file, ['batch-size' => 10]);
  }

}
