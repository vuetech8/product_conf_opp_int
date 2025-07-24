<?php

namespace Drupal\faculty_sync\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for Telephone Directory CSV import functionality.
 */
class TelephoneDirectoryController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * Constructs a TelephoneDirectoryController.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, LoggerChannelFactoryInterface $logger_factory, MessengerInterface $messenger) {
    $this->entityTypeManager = $entity_type_manager;
    $this->loggerFactory = $logger_factory;
    $this->messenger = $messenger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('logger.factory'),
      $container->get('messenger')
    );
  }

  /**
   * Process the CSV import for telephone directory.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse|\Symfony\Component\HttpFoundation\RedirectResponse
   *   JSON response for AJAX or redirect response.
   */
  public function processImport(Request $request) {
    $file_id = $request->get('file_id');
    $batch_size = $request->get('batch_size', 50);
    $offset = $request->get('offset', 0);

    if (!$file_id) {
      return new JsonResponse(['error' => 'No file ID provided'], 400);
    }

    $file = File::load($file_id);
    if (!$file) {
      return new JsonResponse(['error' => 'File not found'], 404);
    }

    $file_path = $file->getFileUri();
    $real_path = \Drupal::service('file_system')->realpath($file_path);

    if (!file_exists($real_path)) {
      return new JsonResponse(['error' => 'File does not exist'], 404);
    }

    $results = $this->processCsvBatch($real_path, $offset, $batch_size);

    if ($request->isXmlHttpRequest()) {
      return new JsonResponse($results);
    }

    // Redirect back to import form with results.
    $this->messenger->addMessage($this->t('Processed @count records. @success successful, @errors errors.', [
      '@count' => $results['processed'],
      '@success' => $results['success'],
      '@errors' => count($results['errors']),
    ]));

    return new RedirectResponse('/admin/config/telephone-directory/csv-import');
  }

  /**
   * Process a batch of CSV records.
   *
   * @param string $file_path
   *   The path to the CSV file.
   * @param int $offset
   *   The offset to start processing from.
   * @param int $batch_size
   *   Number of records to process.
   *
   * @return array
   *   Processing results.
   */
  protected function processCsvBatch($file_path, $offset = 0, $batch_size = 50) {
    $results = [
      'processed' => 0,
      'success' => 0,
      'errors' => [],
      'has_more' => FALSE,
      'next_offset' => $offset,
    ];

    $handle = fopen($file_path, 'r');
    if (!$handle) {
      $results['errors'][] = 'Unable to open CSV file';
      return $results;
    }

    // Skip header row
    $header = fgetcsv($handle);
    if (!$header) {
      $results['errors'][] = 'Invalid CSV format - no header row';
      fclose($handle);
      return $results;
    }

    // Skip to offset
    for ($i = 0; $i < $offset; $i++) {
      if (fgetcsv($handle) === FALSE) {
        break;
      }
    }

    $current_batch = 0;
    while (($row = fgetcsv($handle)) !== FALSE && $current_batch < $batch_size) {
      $results['processed']++;
      
      try {
        if ($this->createTelephoneDirectoryNode($header, $row)) {
          $results['success']++;
        }
      } catch (\Exception $e) {
        $results['errors'][] = 'Row ' . ($offset + $current_batch + 1) . ': ' . $e->getMessage();
      }
      
      $current_batch++;
    }

    // Check if there are more records
    $results['has_more'] = (fgetcsv($handle) !== FALSE);
    $results['next_offset'] = $offset + $current_batch;

    fclose($handle);
    return $results;
  }

  /**
   * Create a telephone directory node from CSV data.
   *
   * @param array $header
   *   CSV header row.
   * @param array $row
   *   CSV data row.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  protected function createTelephoneDirectoryNode(array $header, array $row) {
    // Map CSV columns to expected fields
    $data = array_combine($header, $row);
    
    // Required field: title (name)
    $title = $data['name'] ?? $data['Name'] ?? $data['title'] ?? $data['Title'] ?? '';
    if (empty($title)) {
      throw new \Exception('Name/Title is required');
    }

    // Check if node already exists
    $existing_nodes = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'telephone_directory',
        'title' => $title,
      ]);

    if (!empty($existing_nodes)) {
      // Update existing node
      $node = reset($existing_nodes);
    } else {
      // Create new node
      $node = Node::create([
        'type' => 'telephone_directory',
        'title' => $title,
        'status' => 1,
      ]);
    }

    // Map other fields
    $this->mapCsvFieldsToNode($node, $data);

    $node->save();
    return TRUE;
  }

  /**
   * Map CSV fields to telephone directory node fields.
   *
   * @param \Drupal\node\Entity\Node $node
   *   The node to update.
   * @param array $data
   *   The CSV data array.
   */
  protected function mapCsvFieldsToNode(Node $node, array $data) {
    // Designation
    $designation = $data['designation'] ?? $data['Designation'] ?? '';
    if (!empty($designation)) {
      $node->set('field_designation', $designation);
    }

    // Email
    $email = $data['email'] ?? $data['Email'] ?? $data['emp_email'] ?? '';
    if (!empty($email)) {
      $node->set('field_emp_email', $email);
    }

    // Office
    $office = $data['office'] ?? $data['Office'] ?? '';
    if (!empty($office)) {
      $node->set('field_office', $office);
    }

    // Office Extension
    $office_extn = $data['office_extn'] ?? $data['Office Extension'] ?? $data['extension'] ?? '';
    if (!empty($office_extn)) {
      $node->set('field_office_extn', $office_extn);
    }

    // Fax
    $fax = $data['fax'] ?? $data['Fax'] ?? '';
    if (!empty($fax)) {
      $node->set('field_fax', $fax);
    }

    // Directory Category (taxonomy term)
    $category = $data['directory_category'] ?? $data['Directory Category'] ?? $data['category'] ?? '';
    if (!empty($category)) {
      $term = $this->getOrCreateTaxonomyTerm('telephone_directory', $category);
      if ($term) {
        $node->set('field_directory_category', $term->id());
      }
    }
  }

  /**
   * Get or create a taxonomy term.
   *
   * @param string $vocabulary
   *   The vocabulary machine name.
   * @param string $term_name
   *   The term name.
   *
   * @return \Drupal\taxonomy\Entity\Term|null
   *   The taxonomy term or NULL.
   */
  protected function getOrCreateTaxonomyTerm($vocabulary, $term_name) {
    // First, try to find existing term
    $terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadByProperties([
        'vid' => $vocabulary,
        'name' => $term_name,
      ]);

    if (!empty($terms)) {
      $term = reset($terms);
      return $term instanceof Term ? $term : NULL;
    }

    // Create new term
    try {
      $term = Term::create([
        'vid' => $vocabulary,
        'name' => $term_name,
      ]);
      $term->save();
      return $term;
    } catch (\Exception $e) {
      $this->loggerFactory->get('faculty_sync')->error('Failed to create taxonomy term: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

}
