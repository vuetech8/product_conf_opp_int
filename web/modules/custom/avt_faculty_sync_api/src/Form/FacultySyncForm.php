<?php

namespace Drupal\avt_faculty_sync_api\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\avt_faculty_sync_api\Service\FacultySyncService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Faculty Sync Form for bulk import from API.
 */
class FacultySyncForm extends FormBase {

  /**
   * The faculty sync service.
   *
   * @var \Drupal\avt_faculty_sync_api\Service\FacultySyncService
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
      $container->get('avt_faculty_sync_api.service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_faculty_sync_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Check if we're continuing chunked processing
    $continue = \Drupal::request()->query->get('continue');
    $session = \Drupal::service('session');
    
    if ($continue && $session->has('faculty_sync_data')) {
      return $this->buildProgressForm($form, $form_state);
    }

    $form['#prefix'] = '<div class="container-fluid faculty-sync-container"><div class="row"><div class="col-lg-10 offset-lg-1">';
    $form['#suffix'] = '</div></div></div>';

    $form['header'] = [
      '#markup' => '<div class="dashboard-header dean-header faculty-sync-header">
        <div class="title-block">
          <h1>👥 Faculty Sync from API</h1>
          <p>Sync faculty data from external API and create Drupal user accounts</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🔄</span>
          <span class="role-text">Sync Tool</span>
        </div>
      </div>',
    ];

    $form['card_start'] = [
      '#markup' => '<div class="card shadow-sm faculty-sync-card"><div class="card-body faculty-sync-card-body">',
    ];

    $form['api_url'] = [
      '#type' => 'url',
      '#title' => $this->t('API URL'),
      '#description' => $this->t('Enter the API URL to fetch faculty data from.'),
      '#default_value' => 'https://events.iist.ac.in/people_api1.php?type=faculty',
      '#required' => TRUE,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div>',
    ];

    $form['batch_size'] = [
      '#type' => 'number',
      '#title' => $this->t('Batch Size'),
      '#description' => $this->t('Number of records to process per batch (recommended: 25-50)'),
      '#default_value' => 25,
      '#min' => 10,
      '#max' => 200,
      '#required' => TRUE,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div>',
    ];

    $form['test_mode'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Test Mode (Preview only - no changes will be made)'),
      '#description' => $this->t('Enable test mode to preview data without importing'),
      '#default_value' => FALSE,
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div>',
    ];

    $form['card_end'] = [
      '#markup' => '</div></div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
      '#prefix' => '<div class="d-flex gap-2 mt-4" style="display: flex; gap: 10px;">',
      '#suffix' => '</div>',
    ];

    $form['actions']['preview'] = [
      '#type' => 'submit',
      '#value' => $this->t('👁️ Preview Data'),
      '#submit' => ['::previewData'],
      '#ajax' => [
        'callback' => '::ajaxPreviewCallback',
        'wrapper' => 'preview-wrapper',
      ],
      '#attributes' => ['class' => ['btn', 'btn-info']],
    ];

    $form['actions']['import'] = [
      '#type' => 'submit',
      '#value' => $this->t('🔄 Start Sync'),
      '#submit' => ['::startSync'],
      '#attributes' => ['class' => ['btn', 'btn-primary']],
    ];

    $form['preview_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'preview-wrapper', 'class' => ['faculty-sync-preview-wrapper']],
    ];

    // Show preview data if available
    if ($form_state->get('preview_data')) {
      $preview_data = $form_state->get('preview_data');
      
      $form['preview_wrapper']['preview_card_start'] = [
        '#markup' => '<div class="card shadow-sm faculty-sync-preview-card"><div class="card-body faculty-sync-preview-card-body">',
      ];

      $form['preview_wrapper']['preview_title'] = [
        '#markup' => '<h3>📋 Data Preview</h3>',
      ];

      $form['preview_wrapper']['summary'] = [
        '#markup' => '<div class="alert alert-info"><strong>' . $this->t('Total faculty records found: @count', ['@count' => $preview_data['total']]) . '</strong></div>',
      ];

      if (!empty($preview_data['sample'])) {
        $rows = [];
        foreach ($preview_data['sample'] as $record) {
          $full_name = trim(($record['sname'] ?? '') . ' ' . ($record['name'] ?? ''));
          $rows[] = [
            $record['id'] ?? '',
            $full_name,
            $record['email'] ?? '',
            $record['department_code'] ?? '',
            $record['department_name'] ?? '',
          ];
        }

        $form['preview_wrapper']['table'] = [
          '#type' => 'table',
          '#header' => [
            $this->t('ID'),
            $this->t('Full Name'),
            $this->t('Email'),
            $this->t('Dept Code'),
            $this->t('Department'),
          ],
          '#rows' => $rows,
          '#caption' => $this->t('Sample records (showing first 10)'),
          '#attributes' => ['class' => ['table', 'table-striped']],
        ];
      }

      $form['preview_wrapper']['preview_card_end'] = [
        '#markup' => '</div></div>',
      ];
    }

    // Add library
    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Add inline CSS for form styling
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .faculty-sync-container { padding: 20px; }
          .faculty-sync-header { margin-bottom: 30px; }
          .faculty-sync-card { margin-bottom: 20px; }
          .faculty-sync-card-body { padding: 30px !important; }
          .faculty-sync-preview-wrapper { margin-top: 20px; padding: 0 15px; }
          .faculty-sync-preview-card { margin-top: 20px; }
          .faculty-sync-preview-card-body { padding: 30px !important; }
        ',
      ],
      'faculty-sync-styles',
    ];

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

    try {
      $preview_data = $this->facultySyncService->previewFacultyData($api_url);
      $form_state->set('preview_data', $preview_data);
      
      if ($preview_data['total'] > 0) {
        $this->messenger()->addStatus($this->t('Found @count faculty records. Review the preview below.', ['@count' => $preview_data['total']]));
      }
      else {
        $this->messenger()->addWarning($this->t('No faculty records found from the API.'));
      }
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error fetching data: @error', ['@error' => $e->getMessage()]));
    }

    $form_state->setRebuild(TRUE);
  }

  /**
   * Start sync submit handler.
   */
  public function startSync(array &$form, FormStateInterface $form_state) {
    $api_url = $form_state->getValue('api_url');
    $batch_size = $form_state->getValue('batch_size');
    $test_mode = $form_state->getValue('test_mode');

    try {
      // Fetch all data
      $data = $this->facultySyncService->fetchFacultyData($api_url);
      
      if (empty($data)) {
        $this->messenger()->addWarning($this->t('No faculty records found to sync.'));
        return;
      }

      // Store data in session for chunked processing
      $session = \Drupal::service('session');
      $session->set('faculty_sync_data', $data);
      $session->set('faculty_sync_batch_size', $batch_size);
      $session->set('faculty_sync_test_mode', $test_mode);
      $session->set('faculty_sync_offset', 0);
      $session->set('faculty_sync_total', count($data));
      $session->set('faculty_sync_results', [
        'processed' => 0,
        'created' => 0,
        'updated' => 0,
        'skipped' => 0,
        'errors' => [],
        'failed_records' => [],
        'success_records' => [],
      ]);

      // Redirect to progress page
      $form_state->setRedirect('avt_faculty_sync_api.progress');
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error starting sync: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Build progress form for chunked processing.
   */
  protected function buildProgressForm(array $form, FormStateInterface $form_state) {
    $session = \Drupal::service('session');
    $data = $session->get('faculty_sync_data', []);
    $batch_size = $session->get('faculty_sync_batch_size', 25);
    $test_mode = $session->get('faculty_sync_test_mode', FALSE);
    $offset = $session->get('faculty_sync_offset', 0);
    $total = $session->get('faculty_sync_total', 0);
    $results = $session->get('faculty_sync_results', []);

    // Process next chunk
    $chunk = array_slice($data, $offset, $batch_size);
    
    if (!empty($chunk)) {
      $chunk_result = $this->facultySyncService->processBatchChunk($chunk, $test_mode);
      
      // Merge results
      $results['processed'] += $chunk_result['processed'];
      $results['created'] += $chunk_result['created'];
      $results['updated'] += $chunk_result['updated'];
      $results['skipped'] += $chunk_result['skipped'];
      $results['errors'] = array_merge($results['errors'], $chunk_result['errors']);
      $results['failed_records'] = array_merge($results['failed_records'] ?? [], $chunk_result['failed_records']);
      $results['success_records'] = array_merge($results['success_records'] ?? [], $chunk_result['success_records']);
      
      $session->set('faculty_sync_results', $results);
      $session->set('faculty_sync_offset', $offset + $batch_size);
    }

    $progress = $total > 0 ? round(($results['processed'] / $total) * 100) : 100;
    $is_complete = $results['processed'] >= $total;

    $form['progress'] = [
      '#markup' => '<div class="progress-container">
        <h2>' . ($test_mode ? 'Test Mode - ' : '') . 'Sync Progress</h2>
        <div class="progress" style="height: 30px;">
          <div class="progress-bar bg-success" role="progressbar" style="width: ' . $progress . '%">' . $progress . '%</div>
        </div>
        <p>Processed: ' . $results['processed'] . ' / ' . $total . '</p>
        <p>Created: ' . $results['created'] . ' | Updated: ' . $results['updated'] . ' | Skipped: ' . $results['skipped'] . '</p>
      </div>',
    ];

    if (!$is_complete) {
      // Auto-refresh for next chunk
      $form['#attached']['html_head'][] = [
        [
          '#tag' => 'meta',
          '#attributes' => [
            'http-equiv' => 'refresh',
            'content' => '2;url=' . \Drupal\Core\Url::fromRoute('avt_faculty_sync_api.sync_form', [], ['query' => ['continue' => 1]])->toString(),
          ],
        ],
        'faculty_sync_refresh',
      ];
    }
    else {
      // Sync complete
      $failed_records = $results['failed_records'] ?? [];
      $success_records = $results['success_records'] ?? [];
      
      $session->remove('faculty_sync_data');
      $session->remove('faculty_sync_batch_size');
      $session->remove('faculty_sync_test_mode');
      $session->remove('faculty_sync_offset');
      $session->remove('faculty_sync_total');
      $session->remove('faculty_sync_results');

      $mode_text = $test_mode ? ' (Test Mode - No Changes Made)' : '';
      $this->messenger()->addStatus($this->t('Faculty sync completed!' . $mode_text . ' Created: @created, Updated: @updated, Skipped: @skipped', [
        '@created' => $results['created'],
        '@updated' => $results['updated'],
        '@skipped' => $results['skipped'],
      ]));

      if (!empty($results['errors'])) {
        $this->messenger()->addWarning($this->t('Some errors occurred during sync: @errors', ['@errors' => implode(', ', array_slice($results['errors'], 0, 5))]));
      }

      // Build detailed report
      $report_html = '<div class="alert alert-success"><h3>✅ Sync Complete!</h3></div>';
      
      // Success records table
      if (!empty($success_records)) {
        $report_html .= '<div style="margin: 20px 0;"><h4 style="color: green;">✓ Successfully Processed (' . count($success_records) . ')</h4>';
        $report_html .= '<table class="table table-striped" style="width: 100%; border-collapse: collapse;">';
        $report_html .= '<thead><tr style="background-color: #d4edda;"><th style="padding: 8px; border: 1px solid #ddd;">ID</th><th style="padding: 8px; border: 1px solid #ddd;">Name</th><th style="padding: 8px; border: 1px solid #ddd;">Email</th><th style="padding: 8px; border: 1px solid #ddd;">Department</th><th style="padding: 8px; border: 1px solid #ddd;">Action</th></tr></thead><tbody>';
        foreach ($success_records as $record) {
          $report_html .= '<tr>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['id']) . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['name']) . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['email']) . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['department'] ?? 'N/A') . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;"><span style="color: green;">✓ ' . htmlspecialchars($record['action']) . '</span></td>';
          $report_html .= '</tr>';
        }
        $report_html .= '</tbody></table></div>';
      }
      
      // Failed records table
      if (!empty($failed_records)) {
        $report_html .= '<div style="margin: 20px 0;"><h4 style="color: red;">✗ Failed Records (' . count($failed_records) . ')</h4>';
        $report_html .= '<p style="color: #856404; background-color: #fff3cd; padding: 10px; border-left: 4px solid #ffc107;">
          <strong>⚠️ Important:</strong> The following faculty members could not be synced because their departments do not exist in the system. 
          Please review the department names and create the missing departments in the taxonomy, or correct the department names in the source data.
        </p>';
        $report_html .= '<table class="table table-striped" style="width: 100%; border-collapse: collapse;">';
        $report_html .= '<thead><tr style="background-color: #f8d7da;"><th style="padding: 8px; border: 1px solid #ddd;">ID</th><th style="padding: 8px; border: 1px solid #ddd;">Name</th><th style="padding: 8px; border: 1px solid #ddd;">Email</th><th style="padding: 8px; border: 1px solid #ddd;">Department (from API)</th><th style="padding: 8px; border: 1px solid #ddd;">Failure Reason</th></tr></thead><tbody>';
        foreach ($failed_records as $record) {
          $report_html .= '<tr>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['id']) . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['name']) . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($record['email']) . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">' . htmlspecialchars($record['department'] ?? 'N/A') . '</td>';
          $report_html .= '<td style="padding: 8px; border: 1px solid #ddd; color: red;">✗ ' . htmlspecialchars($record['reason']) . '</td>';
          $report_html .= '</tr>';
        }
        $report_html .= '</tbody></table></div>';
      }
      
      $report_html .= '<div style="margin-top: 20px;"><a href="/admin/config/avt-internship/faculty-sync" class="btn btn-primary">Start New Sync</a></div>';
      
      $form['complete'] = [
        '#markup' => $report_html,
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // This is handled by custom submit handlers
  }

}
