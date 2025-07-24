<?php

namespace Drupal\faculty_sync\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\faculty_sync\Service\FacultySyncService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Faculty Sync Form for bulk import from API.
 */
class FacultySyncForm extends FormBase {

  /**
   * The faculty sync service.
   *
   * @var \Drupal\faculty_sync\Service\FacultySyncService
   */
  protected $facultySyncService;

  /**
   * Constructs a new FacultySyncForm object.
   */
  public function __construct(FacultySyncService $faculty_sync_service) {
    $this->facultySyncService = $faculty_sync_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('faculty_sync.service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'faculty_sync_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#title'] = $this->t('People Directory Import');

    // Clean up old temp files (older than 1 hour)
    $this->cleanupOldTempFiles();

    // Check if we're continuing chunked processing
    $continue = \Drupal::request()->query->get('continue');
    $keepalive = \Drupal::request()->query->get('keepalive');
    $session = \Drupal::service('session');
    
    // Handle keepalive requests
    if ($keepalive && $session->has('faculty_sync_file')) {
      // Just return a simple response to keep session alive
      return ['#markup' => 'OK'];
    }
    
    if ($continue && $session->has('faculty_sync_file')) {
      return $this->buildProgressForm($form, $form_state);
    }

    $form['api_url'] = [
      '#type' => 'url',
      '#title' => $this->t('API URL'),
      '#description' => $this->t('Enter the API URL to fetch data from. Example: https://events.iist.ac.in/people_api1.php'),
      '#default_value' => 'https://events.iist.ac.in/people_api1.php',
      '#required' => TRUE,
    ];

    $form['data_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Data Type'),
      '#description' => $this->t('Select the type of data to import'),
      '#options' => [
        'faculty' => $this->t('Faculty'),
        'staff' => $this->t('Staff'),
        'student' => $this->t('Students'),
        'alumni' => $this->t('Alumni'),
      ],
      '#default_value' => 'faculty',
      '#required' => TRUE,
    ];

    $form['batch_size'] = [
      '#type' => 'number',
      '#title' => $this->t('Batch Size'),
      '#description' => $this->t('Number of records to process per batch (recommended: 25-50 for server, 100+ for local)'),
      '#default_value' => 25,
      '#min' => 10,
      '#max' => 200,
      '#required' => TRUE,
    ];

    $form['test_mode'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Test Mode'),
      '#description' => $this->t('Enable test mode to preview data without importing (first 10 records only)'),
      '#default_value' => FALSE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['preview'] = [
      '#type' => 'submit',
      '#value' => $this->t('Preview Data'),
      '#submit' => ['::previewData'],
      '#ajax' => [
        'callback' => '::ajaxPreviewCallback',
        'wrapper' => 'preview-wrapper',
      ],
    ];

    $form['actions']['import'] = [
      '#type' => 'submit',
      '#value' => $this->t('Start Import'),
      '#submit' => ['::startImport'],
    ];

    $form['preview_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'preview-wrapper'],
    ];

    // Show preview data if available
    if ($form_state->get('preview_data')) {
      $preview_data = $form_state->get('preview_data');
      $form['preview_wrapper']['preview'] = [
        '#type' => 'details',
        '#title' => $this->t('Data Preview'),
        '#open' => TRUE,
      ];

      $form['preview_wrapper']['preview']['summary'] = [
        '#markup' => '<p><strong>' . $this->t('Total records found: @count', ['@count' => $preview_data['total']]) . '</strong></p>',
      ];

      if (!empty($preview_data['sample'])) {
        $header = array_keys($preview_data['sample'][0]);
        $rows = [];
        foreach ($preview_data['sample'] as $record) {
          $rows[] = array_values($record);
        }

        $form['preview_wrapper']['preview']['table'] = [
          '#type' => 'table',
          '#header' => $header,
          '#rows' => $rows,
          '#caption' => $this->t('Sample records (showing first 10)'),
        ];
      }
    }

    return $form;
  }

  /**
   * AJAX callback for preview data.
   */
  public function ajaxPreviewCallback(array &$form, FormStateInterface $form_state) {
    return $form['preview_wrapper'];
  }

  /**
   * Preview data submit handler.
   */
  public function previewData(array &$form, FormStateInterface $form_state) {
    $api_url = $form_state->getValue('api_url');
    $data_type = $form_state->getValue('data_type');

    try {
      $preview_data = $this->facultySyncService->previewApiData($api_url, $data_type);
      $form_state->set('preview_data', $preview_data);
      
      if ($preview_data['total'] > 0) {
        $this->messenger()->addStatus($this->t('Found @count records. Review the preview below.', ['@count' => $preview_data['total']]));
      } else {
        $this->messenger()->addWarning($this->t('No records found from the API.'));
      }
    } catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error fetching data: @error', ['@error' => $e->getMessage()]));
    }

    $form_state->setRebuild(TRUE);
  }

  /**
   * Start import submit handler.
   */
  public function startImport(array &$form, FormStateInterface $form_state) {
    $api_url = $form_state->getValue('api_url');
    $data_type = $form_state->getValue('data_type');
    $batch_size = $form_state->getValue('batch_size');
    $test_mode = $form_state->getValue('test_mode');

    try {
      // Fetch data from API
      $api_data = $this->facultySyncService->fetchApiData($api_url, $data_type);
      
      if (empty($api_data)) {
        $this->messenger()->addWarning($this->t('No data found to import.'));
        return;
      }

      // In test mode, limit to first 10 records
      if ($test_mode) {
        $api_data = array_slice($api_data, 0, 10);
        $this->messenger()->addStatus($this->t('Test mode enabled - processing only first 10 records.'));
      }

      // Process data immediately for smaller datasets or use file-based processing
      $total_records = count($api_data);
      
      if ($total_records <= $batch_size) {
        // Process all at once for small datasets
        $result = $this->facultySyncService->processBatchChunk($api_data, $data_type, $test_mode);
        
        $message = $this->t('Import completed!<br>');
        $message .= $this->t('Data Type: @type<br>', ['@type' => ucfirst($data_type)]);
        $message .= $this->t('Total Processed: @processed<br>', ['@processed' => $result['processed']]);
        $message .= $this->t('Created: @created<br>', ['@created' => $result['created']]);
        $message .= $this->t('Updated: @updated<br>', ['@updated' => $result['updated']]);
        $message .= $this->t('Skipped: @skipped', ['@skipped' => $result['skipped']]);
        
        if ($test_mode) {
          $message .= '<br><strong>' . $this->t('(Test Mode - No actual data was saved)') . '</strong>';
        }
        
        $this->messenger()->addStatus($message);
        
        if (!empty($result['errors'])) {
          $error_message = $this->t('Errors encountered:') . '<br>' . implode('<br>', $result['errors']);
          $this->messenger()->addWarning($error_message);
        }
        
      } else {
        // For large datasets, use file-based chunked processing to avoid session issues
        $this->messenger()->addStatus($this->t('Processing @count records in chunks...', ['@count' => $total_records]));
        
        // Store data in temporary file instead of session to avoid session write issues
        $temp_dir = \Drupal::service('file_system')->getTempDirectory();
        $temp_file = $temp_dir . '/faculty_sync_' . uniqid() . '.json';
        
        $sync_data = [
          'api_data' => $api_data,
          'data_type' => $data_type,
          'batch_size' => $batch_size,
          'test_mode' => $test_mode,
          'processed' => 0,
          'total' => $total_records,
          'results' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []],
          'temp_file' => $temp_file
        ];
        
        file_put_contents($temp_file, json_encode($sync_data));
        \Drupal::logger('faculty_sync')->info('Created temp file for import: @file with @count records', [
          '@file' => $temp_file,
          '@count' => $total_records
        ]);
        
        // Store only the file path in session (much smaller)
        $session = \Drupal::service('session');
        $session->set('faculty_sync_file', $temp_file);
        
        // Redirect to processing page
        $form_state->setRedirect('faculty_sync.api_import_form', ['continue' => 1]);
      }
      
    } catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error starting import: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Build progress form for chunked processing.
   */
  protected function buildProgressForm(array $form, FormStateInterface $form_state) {
    $session = \Drupal::service('session');
    $temp_file = $session->get('faculty_sync_file');
    
    if (!$temp_file || !file_exists($temp_file)) {
      $this->messenger()->addError($this->t('Import data not found. Please start the import again.'));
      $form_state->setRedirect('faculty_sync.api_import_form');
      return $form;
    }
    
    $sync_data = json_decode(file_get_contents($temp_file), TRUE);
    
    if (!$sync_data) {
      $this->messenger()->addError($this->t('Invalid import data. Please start the import again.'));
      $form_state->setRedirect('faculty_sync.api_import_form');
      return $form;
    }
    
    // Check if processing is complete
    if ($sync_data['processed'] >= $sync_data['total']) {
      // Processing complete, show results
      $form['completion'] = [
        '#markup' => $this->buildCompletionMessage($sync_data),
      ];
      
      $form['actions'] = [
        '#type' => 'actions',
      ];
      
      $form['actions']['restart'] = [
        '#type' => 'submit',
        '#value' => $this->t('Start New Import'),
        '#submit' => ['::restartImport'],
      ];
      
      // Clean up temp file and session data
      if (file_exists($temp_file)) {
        unlink($temp_file);
      }
      $session->remove('faculty_sync_file');
      
      return $form;
    }
    
    // Continue processing
    $this->processNextChunk($sync_data, $temp_file);
    
    // Calculate progress
    $progress_percent = round(($sync_data['processed'] / $sync_data['total']) * 100, 1);
    
    $form['progress'] = [
      '#markup' => '
        <div style="margin: 20px 0;">
          <h3>' . $this->t('Processing @type Data', ['@type' => ucfirst($sync_data['data_type'])]) . '</h3>
          <div style="background: #f0f0f0; border: 1px solid #ccc; padding: 10px; border-radius: 5px;">
            <div style="background: #4CAF50; height: 20px; width: ' . $progress_percent . '%; border-radius: 3px; margin-bottom: 10px;"></div>
            <p><strong>' . $this->t('Progress: @progress% (@processed of @total records)', [
              '@progress' => $progress_percent,
              '@processed' => $sync_data['processed'],
              '@total' => $sync_data['total']
            ]) . '</strong></p>
            <p>' . $this->t('Created: @created | Updated: @updated | Skipped: @skipped | Errors: @errors', [
              '@created' => $sync_data['results']['created'],
              '@updated' => $sync_data['results']['updated'],
              '@skipped' => $sync_data['results']['skipped'],
              '@errors' => count($sync_data['results']['errors'])
            ]) . '</p>
          </div>
        </div>
      ',
    ];
    
    // Use JavaScript-based refresh instead of meta refresh to avoid session issues
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => '
          (function() {
            function refreshPage() {
              // Use fetch to keep session alive and then refresh
              fetch(window.location.href, {
                method: "GET",
                headers: {
                  "Cache-Control": "no-cache"
                }
              }).then(function() {
                window.location.reload();
              }).catch(function() {
                // If fetch fails, still try to reload
                setTimeout(function() { window.location.reload(); }, 1000);
              });
            }
            // Refresh every 3 seconds
            setTimeout(refreshPage, 3000);
          })();
        ',
      ],
      'faculty_sync_refresh'
    ];
    
    return $form;
  }
  
  /**
   * Process next chunk of data.
   */
  protected function processNextChunk(&$sync_data, $temp_file = NULL) {
    $batch_size = $sync_data['batch_size'];
    $start_index = $sync_data['processed'];
    $chunk = array_slice($sync_data['api_data'], $start_index, $batch_size);
    
    if (!empty($chunk)) {
      try {
        $result = $this->facultySyncService->processBatchChunk(
          $chunk, 
          $sync_data['data_type'], 
          $sync_data['test_mode']
        );
        
        // Update counters
        $sync_data['processed'] += $result['processed'];
        $sync_data['results']['created'] += $result['created'];
        $sync_data['results']['updated'] += $result['updated'];
        $sync_data['results']['skipped'] += $result['skipped'];
        $sync_data['results']['errors'] = array_merge($sync_data['results']['errors'], $result['errors']);
        
        // Save updated data back to file
        if ($temp_file) {
          file_put_contents($temp_file, json_encode($sync_data));
        } else {
          // Fallback to session (for backward compatibility)
          $session = \Drupal::service('session');
          $session->set('faculty_sync_data', $sync_data);
        }
        
      } catch (\Exception $e) {
        $sync_data['results']['errors'][] = 'Chunk processing error: ' . $e->getMessage();
        $sync_data['processed'] += count($chunk); // Skip this chunk
        
        // Save error state
        if ($temp_file) {
          file_put_contents($temp_file, json_encode($sync_data));
        } else {
          $session = \Drupal::service('session');
          $session->set('faculty_sync_data', $sync_data);
        }
      }
    }
  }
  
  /**
   * Build completion message.
   */
  protected function buildCompletionMessage($sync_data) {
    $message = '<div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;">';
    $message .= '<h3 style="color: #155724; margin-top: 0;">' . $this->t('Import Completed Successfully!') . '</h3>';
    $message .= '<div style="font-size: 16px; line-height: 1.6;">';
    $message .= '<p><strong>' . $this->t('Data Type:') . '</strong> ' . ucfirst($sync_data['data_type']) . '</p>';
    $message .= '<p><strong>' . $this->t('Total Records Processed:') . '</strong> ' . $sync_data['processed'] . '</p>';
    $message .= '<p><strong>' . $this->t('Created:') . '</strong> ' . $sync_data['results']['created'] . '</p>';
    $message .= '<p><strong>' . $this->t('Updated:') . '</strong> ' . $sync_data['results']['updated'] . '</p>';
    $message .= '<p><strong>' . $this->t('Skipped:') . '</strong> ' . $sync_data['results']['skipped'] . '</p>';
    
    if (!empty($sync_data['results']['errors'])) {
      $message .= '<p><strong style="color: #721c24;">' . $this->t('Errors:') . '</strong> ' . count($sync_data['results']['errors']) . '</p>';
      $message .= '<details><summary>' . $this->t('View Error Details') . '</summary>';
      $message .= '<ul>';
      foreach ($sync_data['results']['errors'] as $error) {
        $message .= '<li>' . $error . '</li>';
      }
      $message .= '</ul></details>';
    }
    
    if ($sync_data['test_mode']) {
      $message .= '<p style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; border-radius: 3px; margin-top: 10px;"><strong>' . $this->t('Note: This was a TEST MODE run - no actual data was saved.') . '</strong></p>';
    }
    
    $message .= '</div></div>';
    
    return $message;
  }
  
  /**
   * Restart import submit handler.
   */
  public function restartImport(array &$form, FormStateInterface $form_state) {
    $session = \Drupal::service('session');
    
    // Clean up temp file if it exists
    $temp_file = $session->get('faculty_sync_file');
    if ($temp_file && file_exists($temp_file)) {
      unlink($temp_file);
    }
    
    // Clear session data
    $session->remove('faculty_sync_file');
    $session->remove('faculty_sync_data'); // Remove old session data if any
    
    // Clear any query parameters and redirect to clean form
    $form_state->setRedirect('faculty_sync.api_import_form');
  }

  /**
   * Clean up old temporary files to prevent disk space issues.
   */
  protected function cleanupOldTempFiles() {
    try {
      $temp_dir = \Drupal::service('file_system')->getTempDirectory();
      $pattern = $temp_dir . '/faculty_sync_*.json';
      $files = glob($pattern);
      
      foreach ($files as $file) {
        // Remove files older than 1 hour
        if (file_exists($file) && (time() - filemtime($file)) > 3600) {
          unlink($file);
        }
      }
    } catch (\Exception $e) {
      // Log error but don't interrupt the form
      \Drupal::logger('faculty_sync')->warning('Failed to cleanup temp files: @error', ['@error' => $e->getMessage()]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Default submit handler - specific handlers are defined above
  }

}
