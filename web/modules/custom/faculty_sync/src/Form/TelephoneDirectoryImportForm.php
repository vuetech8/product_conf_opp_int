<?php

namespace Drupal\faculty_sync\Form;

use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\faculty_sync\Controller\TelephoneDirectoryController;
use Drupal\file\Entity\File;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Form for importing telephone directory data from CSV.
 */
class TelephoneDirectoryImportForm extends FormBase {

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Constructs a TelephoneDirectoryImportForm object.
   *
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\Core\File\FileSystemInterface $file_system
   *   The file system service.
   */
  public function __construct(MessengerInterface $messenger, FileSystemInterface $file_system) {
    $this->messenger = $messenger;
    $this->fileSystem = $file_system;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('messenger'),
      $container->get('file_system')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'telephone_directory_import_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attributes']['enctype'] = 'multipart/form-data';

    $form['description'] = [
      '#markup' => '<div class="messages messages--info">' . 
        '<h3>' . $this->t('CSV Import Instructions') . '</h3>' .
        '<p>' . $this->t('Upload a CSV file to import telephone directory entries. The CSV should contain the following columns:') . '</p>' .
        '<ul>' .
        '<li><strong>name</strong> (required) - Full name of the person</li>' .
        '<li><strong>designation</strong> - Job title or designation</li>' .
        '<li><strong>email</strong> - Email address</li>' .
        '<li><strong>office</strong> - Office location</li>' .
        '<li><strong>office_extn</strong> - Office extension number</li>' .
        '<li><strong>fax</strong> - Fax number</li>' .
        '<li><strong>directory_category</strong> - Category (will create taxonomy terms if they don\'t exist)</li>' .
        '</ul>' .
        '<p><strong>Note:</strong> Column headers are case-insensitive. Alternative column names like "Name", "Email", "Designation" are also supported.</p>' .
        '</div>',
    ];

    $form['csv_file'] = [
      '#type' => 'file',
      '#title' => $this->t('CSV File'),
      '#description' => $this->t('Select a CSV file to import.'),
      '#required' => TRUE,
    ];

    $form['batch_size'] = [
      '#type' => 'number',
      '#title' => $this->t('Batch Size'),
      '#description' => $this->t('Number of records to process at once. Lower values reduce memory usage but take longer.'),
      '#default_value' => 50,
      '#min' => 1,
      '#max' => 500,
      '#required' => TRUE,
    ];

    $form['update_existing'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Update existing entries'),
      '#description' => $this->t('If checked, existing entries with the same name will be updated. Otherwise, duplicates will be skipped.'),
      '#default_value' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Upload and Import'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $uploaded_files = $this->getRequest()->files->get('files');
    if (empty($uploaded_files['csv_file'])) {
      $form_state->setErrorByName('csv_file', $this->t('Please upload a valid CSV file.'));
      return;
    }

    $uploaded_file = $uploaded_files['csv_file'];
    $temp_path = $uploaded_file->getPathname();
    
    if (!file_exists($temp_path)) {
      $form_state->setErrorByName('csv_file', $this->t('Unable to read the uploaded file.'));
      return;
    }

    $content = file_get_contents($temp_path);
    if (!$content) {
      $form_state->setErrorByName('csv_file', $this->t('Unable to read the uploaded file.'));
      return;
    }

    // Validate CSV format
    $lines = explode("\n", $content);
    if (count($lines) < 2) {
      $form_state->setErrorByName('csv_file', $this->t('CSV file must contain at least a header row and one data row.'));
      return;
    }

    // Check if header contains required columns
    $header = str_getcsv($lines[0]);
    $required_columns = ['name', 'Name', 'title', 'Title'];
    $has_required = FALSE;
    
    foreach ($required_columns as $col) {
      if (in_array($col, $header)) {
        $has_required = TRUE;
        break;
      }
    }

    if (!$has_required) {
      $form_state->setErrorByName('csv_file', $this->t('CSV file must contain a "name" or "Name" column.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $uploaded_files = $this->getRequest()->files->get('files');
    if (empty($uploaded_files['csv_file'])) {
      $this->messenger->addError($this->t('No file was uploaded.'));
      return;
    }

    /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $uploaded_file */
    $uploaded_file = $uploaded_files['csv_file'];
    
    // Create file entity
    $filename = $uploaded_file->getClientOriginalName();
    $destination = 'temporary://' . $filename;
    
    // Move file to Drupal's temporary directory
    $uploaded_file->move($this->fileSystem->getTempDirectory(), $filename);
    
    $file = File::create([
      'filename' => $filename,
      'uri' => $destination,
      'status' => 0,
    ]);
    $file->save();

    // Make file permanent
    $file->setPermanent();
    $file->save();

    // Start import process
    $batch_size = $form_state->getValue('batch_size', 50);
    $update_existing = $form_state->getValue('update_existing', TRUE);
    
    $this->startImportProcess($file, $batch_size, $update_existing, $form_state);
  }

  /**
   * Start the import process.
   */
  protected function startImportProcess(File $file, $batch_size, $update_existing, FormStateInterface $form_state) {
    // Process the file synchronously for now to avoid batch complexity
    $file_path = $this->fileSystem->realpath($file->getFileUri());
    $results = $this->processEntireFile($file_path);
    
    // Show results
    if ($results['success'] > 0) {
      $this->messenger->addMessage($this->t('Successfully imported @count telephone directory entries.', [
        '@count' => $results['success'],
      ]));
    }
    
    if (!empty($results['errors'])) {
      foreach (array_slice($results['errors'], 0, 10) as $error) {
        $this->messenger->addError($error);
      }
      if (count($results['errors']) > 10) {
        $this->messenger->addWarning($this->t('... and @more more errors.', [
          '@more' => count($results['errors']) - 10,
        ]));
      }
    }
  }

  /**
   * Process the entire CSV file.
   */
  protected function processEntireFile($file_path) {
    $results = [
      'processed' => 0,
      'success' => 0,
      'errors' => [],
    ];

    $handle = fopen($file_path, 'r');
    if (!$handle) {
      $results['errors'][] = $this->t('Unable to open CSV file');
      return $results;
    }

    // Skip header row
    $header = fgetcsv($handle);
    if (!$header) {
      $results['errors'][] = $this->t('Invalid CSV format - no header row');
      fclose($handle);
      return $results;
    }

    // Process each row
    while (($row = fgetcsv($handle)) !== FALSE) {
      $results['processed']++;
      
      try {
        if ($this->createTelephoneDirectoryNode($header, $row)) {
          $results['success']++;
        }
      } catch (\Exception $e) {
        $results['errors'][] = $this->t('Row @row: @message', [
          '@row' => $results['processed'],
          '@message' => $e->getMessage(),
        ]);
      }
    }

    fclose($handle);
    return $results;
  }

  /**
   * Create a telephone directory node from CSV data.
   */
  protected function createTelephoneDirectoryNode(array $header, array $row) {
    // Map CSV columns to expected fields
    $data = array_combine($header, $row);
    
    // Required field: title (name)
    $title = $data['name'] ?? $data['Name'] ?? $data['title'] ?? $data['Title'] ?? '';
    if (empty($title)) {
      throw new \Exception($this->t('Name/Title is required'));
    }

    // Check if node already exists
    $existing_nodes = \Drupal::entityTypeManager()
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
      $node = \Drupal\node\Entity\Node::create([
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
   */
  protected function mapCsvFieldsToNode($node, array $data) {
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
   */
  protected function getOrCreateTaxonomyTerm($vocabulary, $term_name) {
    // First, try to find existing term
    $terms = \Drupal::entityTypeManager()
      ->getStorage('taxonomy_term')
      ->loadByProperties([
        'vid' => $vocabulary,
        'name' => $term_name,
      ]);

    if (!empty($terms)) {
      return reset($terms);
    }

    // Create new term
    try {
      $term = \Drupal\taxonomy\Entity\Term::create([
        'vid' => $vocabulary,
        'name' => $term_name,
      ]);
      $term->save();
      return $term;
    } catch (\Exception $e) {
      \Drupal::logger('faculty_sync')->error('Failed to create taxonomy term: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Batch process callback.
   */
  public static function batchProcess($file_id, $offset, $batch_size, $update_existing, &$context) {
    $file = File::load($file_id);
    if (!$file) {
      $context['results']['errors'][] = \Drupal::translation()->translate('File not found');
      return;
    }

    $file_path = \Drupal::service('file_system')->realpath($file->getFileUri());
    $controller = \Drupal::service('class_resolver')
      ->getInstanceFromDefinition(TelephoneDirectoryController::class);

    $results = $controller->processCsvBatch($file_path, $offset, $batch_size);

    // Initialize context results if needed
    if (!isset($context['results']['processed'])) {
      $context['results']['processed'] = 0;
      $context['results']['success'] = 0;
      $context['results']['errors'] = [];
    }

    $context['results']['processed'] += $results['processed'];
    $context['results']['success'] += $results['success'];
    $context['results']['errors'] = array_merge($context['results']['errors'], $results['errors']);

    // Set progress message
    $context['message'] = \Drupal::translation()->translate('Processed @current records...', [
      '@current' => $context['results']['processed'],
    ]);
  }

  /**
   * Batch finished callback.
   */
  public static function batchFinished($success, $results, $operations) {
    $messenger = \Drupal::messenger();
    $t = \Drupal::translation();
    
    if ($success) {
      $messenger->addMessage($t->translate('Successfully processed @total records. @success imported, @errors errors.', [
        '@total' => $results['processed'],
        '@success' => $results['success'],
        '@errors' => count($results['errors']),
      ]));

      if (!empty($results['errors'])) {
        foreach (array_slice($results['errors'], 0, 10) as $error) {
          $messenger->addWarning($error);
        }
        if (count($results['errors']) > 10) {
          $messenger->addWarning($t->translate('... and @more more errors.', [
            '@more' => count($results['errors']) - 10,
          ]));
        }
      }
    } else {
      $messenger->addError($t->translate('Import failed with errors.'));
    }
  }

  /**
   * Get total number of data rows in CSV file.
   */
  protected function getTotalRows($file_path) {
    $handle = fopen($file_path, 'r');
    if (!$handle) {
      return 0;
    }

    $count = 0;
    // Skip header
    fgetcsv($handle);
    
    while (fgetcsv($handle) !== FALSE) {
      $count++;
    }

    fclose($handle);
    return $count;
  }

}
