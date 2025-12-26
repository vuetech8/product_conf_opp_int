<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for database table management.
 */
class DatabaseManagementController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a DatabaseManagementController object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * List all custom tables.
   */
  public function listTables() {
    $tables = $this->getCustomTables();

    $rows = [];
    foreach ($tables as $table_name => $table_info) {
      // Check if table exists
      if (!$this->database->schema()->tableExists($table_name)) {
        continue;
      }

      $count = $this->database->select($table_name, 't')
        ->countQuery()
        ->execute()
        ->fetchField();

      $rows[] = [
        'name' => $table_info['label'],
        'table' => $table_name,
        'description' => $table_info['description'],
        'count' => $count,
        'operations' => [
          'data' => [
            '#type' => 'operations',
            '#links' => [
              'view' => [
                'title' => $this->t('View Data'),
                'url' => Url::fromRoute('avt_opportunity.database.view_table', ['table' => $table_name]),
              ],
              'truncate' => [
                'title' => $this->t('Empty Table'),
                'url' => Url::fromRoute('avt_opportunity.database.truncate_table', ['table' => $table_name]),
                'attributes' => [
                  'class' => ['use-ajax'],
                  'data-dialog-type' => 'modal',
                  'data-dialog-options' => json_encode(['width' => 500]),
                ],
              ],
            ],
          ],
        ],
      ];
    }

    $build = [];

    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['database-management-header']],
    ];

    $build['header']['title'] = [
      '#markup' => '<h1>' . $this->t('🗄️ Database Table Management') . '</h1>',
    ];

    $build['header']['description'] = [
      '#markup' => '<p class="description">' . $this->t('Manage custom database tables created by the AVT Opportunity module. View data, delete individual records, or empty entire tables.') . '</p>',
    ];

    $build['stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['db-stats-container']],
    ];

    $total_records = 0;
    $table_count = 0;
    foreach ($tables as $table_name => $table_info) {
      if (!$this->database->schema()->tableExists($table_name)) {
        continue;
      }
      $table_count++;
      $count = $this->database->select($table_name, 't')
        ->countQuery()
        ->execute()
        ->fetchField();
      $total_records += $count;
    }

    $build['stats']['summary'] = [
      '#markup' => '<div class="stats-summary">
        <div class="stat-card">
          <div class="stat-number">' . $table_count . '</div>
          <div class="stat-label">Custom Tables</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">' . number_format($total_records) . '</div>
          <div class="stat-label">Total Records</div>
        </div>
      </div>',
    ];

    $build['table'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Table Name'),
        $this->t('Database Table'),
        $this->t('Description'),
        $this->t('Records'),
        $this->t('Operations'),
      ],
      '#rows' => $rows,
      '#attributes' => ['class' => ['database-tables-list']],
      '#empty' => $this->t('No custom tables found.'),
    ];

    $build['#attached']['library'][] = 'avt_opportunity/database-management';
    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $build;
  }

  /**
   * View table data.
   */
  public function viewTable($table) {
    $tables = $this->getCustomTables();

    if (!isset($tables[$table])) {
      $this->messenger()->addError($this->t('Invalid table name.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.database.list')->toString());
    }

    if (!$this->database->schema()->tableExists($table)) {
      $this->messenger()->addError($this->t('Table does not exist.'));
      return new RedirectResponse(Url::fromRoute('avt_opportunity.database.list')->toString());
    }

    $table_info = $tables[$table];

    // Get table data
    $query = $this->database->select($table, 't')
      ->fields('t')
      ->orderBy($table_info['sort_field'], 'DESC')
      ->range(0, 100);

    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);

    $build = [];

    $build['back_link'] = [
      '#type' => 'link',
      '#title' => $this->t('← Back to Tables List'),
      '#url' => Url::fromRoute('avt_opportunity.database.list'),
      '#attributes' => ['class' => ['back-link']],
    ];

    $build['header'] = [
      '#markup' => '<h1>' . $this->t('@table Data', ['@table' => $table_info['label']]) . '</h1>
        <p class="description">' . $table_info['description'] . '</p>
        <p class="table-count"><strong>Total Records:</strong> ' . count($results) . ($results ? ' (showing first 100)' : '') . '</p>',
    ];

    if (empty($results)) {
      $build['empty'] = [
        '#markup' => '<div class="empty-table-message">
          <p>' . $this->t('No data found in this table.') . '</p>
        </div>',
      ];
    }
    else {
      // Build table header from first row
      $first_row = reset($results);
      $headers = array_keys($first_row);
      $headers[] = $this->t('Operations');

      $rows = [];
      foreach ($results as $record) {
        $row = [];
        foreach (array_keys($first_row) as $field) {
          $value = $record[$field];
          
          // Format specific timestamp fields
          if (in_array($field, [
            'created', 'changed', 'created_at', 'updated_at',
            'start_date', 'end_date', 'applied_at',
            'review_start_date', 'review_end_date',
            'submitted_at', 'responded_at', 'reminder_sent_at',
            'token_expires_at', 'sent_at', 'expires_at',
            'joining_date', 'completion_date', 'discontinuation_date',
            'generated_at',
          ])) {
            $value = $value ? date('Y-m-d H:i:s', $value) : '-';
          }
          elseif (is_string($value) && strlen($value) > 100) {
            $value = substr($value, 0, 100) . '...';
          }
          
          $row[] = $value !== NULL && $value !== '' ? $value : '-';
        }

        // Add delete operation
        $primary_key = $this->getPrimaryKeyField($table);
        $row[] = [
          'data' => [
            '#type' => 'operations',
            '#links' => [
              'delete' => [
                'title' => $this->t('Delete'),
                'url' => Url::fromRoute('avt_opportunity.database.delete_record', [
                  'table' => $table,
                  'id' => $record[$primary_key],
                ]),
                'attributes' => [
                  'class' => ['use-ajax', 'button', 'button--danger', 'button--small'],
                  'data-dialog-type' => 'modal',
                ],
              ],
            ],
          ],
        ];

        $rows[] = $row;
      }

      $build['table'] = [
        '#type' => 'table',
        '#header' => $headers,
        '#rows' => $rows,
        '#attributes' => ['class' => ['database-table-view', 'sticky-header']],
        '#sticky' => TRUE,
      ];

      $build['truncate'] = [
        '#type' => 'link',
        '#title' => $this->t('🗑️ Empty This Table'),
        '#url' => Url::fromRoute('avt_opportunity.database.truncate_table', ['table' => $table]),
        '#attributes' => [
          'class' => ['button', 'button--danger', 'use-ajax'],
          'data-dialog-type' => 'modal',
        ],
      ];
    }

    $build['#attached']['library'][] = 'avt_opportunity/database-management';
    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $build;
  }

  /**
   * Truncate table confirmation.
   */
  public function truncateTable($table) {
    return $this->formBuilder()->getForm('Drupal\avt_opportunity\Form\TruncateTableForm', $table);
  }

  /**
   * Delete record confirmation.
   */
  public function deleteRecord($table, $id) {
    return $this->formBuilder()->getForm('Drupal\avt_opportunity\Form\DeleteRecordForm', $table, $id);
  }

  /**
   * Get list of custom tables.
   */
  protected function getCustomTables() {
    return [
      'avt_post_applying_config' => [
        'label' => 'Post Applying Configuration',
        'description' => 'INSERT: When admin creates a new post/opportunity from Post Config form. UPDATE: When admin edits post settings (dates, filters, status). Used by candidate dashboard to show available opportunities.',
        'sort_field' => 'id',
      ],
      'avt_post_candidate_applications' => [
        'label' => 'Candidate Applications',
        'description' => 'INSERT: When candidate submits webform application (via PostApplyingHandler). UPDATE: When admin changes application_status (submitted→under_review→approved/rejected) or lifecycle_status (offer_sent→offer_accepted→joined→completed). Also updated when offer is sent, accepted, or candidate joins/completes.',
        'sort_field' => 'applied_at',
      ],
      'avt_post_department_faculty' => [
        'label' => 'Department Faculty Mapping',
        'description' => 'INSERT: When admin saves post config with department/faculty filters. DELETE & RE-INSERT: When admin updates filters on existing post. Used to filter department/faculty dropdowns in webform.',
        'sort_field' => 'id',
      ],
      'avt_post_review_cycles' => [
        'label' => 'Review Cycles',
        'description' => 'INSERT: When admin creates review cycle for a post (currently unused in batch/period mode). UPDATE: When cycle dates or status change. Was designed for continuous/rolling admissions.',
        'sort_field' => 'id',
      ],
      'avt_opportunity_reference_approvals' => [
        'label' => 'Reference Approvals',
        'description' => 'INSERT: When candidate submits PDF application with reference emails. UPDATE: When referee clicks approval link and submits response. Stores approval_status, referee details, and response timestamps.',
        'sort_field' => 'id',
      ],
      'avt_opportunity_offer_tracking' => [
        'label' => 'Offer Letter Tracking',
        'description' => 'INSERT: When admin sends offer letter to approved candidate (via Send Offer form). UPDATE: When candidate clicks Accept/Reject link (status→accepted/rejected, responded_at set). Also updated for reminder emails and token expiry.',
        'sort_field' => 'id',
      ],
      'avt_opportunity_documents' => [
        'label' => 'Generated Documents',
        'description' => 'INSERT: When system generates offer letter PDF or other documents. Stores document type (offer_letter, certificate), file path, and generation metadata. Referenced by offer_tracking table.',
        'sort_field' => 'id',
      ],
      'avt_opportunity_status_history' => [
        'label' => 'Status History',
        'description' => 'INSERT: Every time application_status or lifecycle_status changes. Records old_status, new_status, changed_by user, timestamp, IP address, and comments. Used for audit trail - never updated, only inserted.',
        'sort_field' => 'id',
      ],
    ];
  }

  /**
   * Get primary key field for a table.
   */
  protected function getPrimaryKeyField($table) {
    // All our tables use 'id' as primary key
    return 'id';
  }

}
