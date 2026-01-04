<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Link;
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
                'url' => Url::fromRoute('avt_internship.database.view_table', ['table' => $table_name]),
              ],
              'truncate' => [
                'title' => $this->t('Empty Table'),
                'url' => Url::fromRoute('avt_internship.database.truncate_table', ['table' => $table_name]),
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
      '#markup' => '<p class="description">' . $this->t('Manage custom database tables created by the AVT Internship module. View data, delete individual records, or empty entire tables.') . '</p>',
    ];

    $build['stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['db-stats-container']],
    ];

    $total_records = 0;
    foreach ($tables as $table_name => $table_info) {
      $count = $this->database->select($table_name, 't')
        ->countQuery()
        ->execute()
        ->fetchField();
      $total_records += $count;
    }

    $build['stats']['summary'] = [
      '#markup' => '<div class="stats-summary">
        <div class="stat-card">
          <div class="stat-number">' . count($tables) . '</div>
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

    $build['#attached']['library'][] = 'avt_internship/database-management';

    return $build;
  }

  /**
   * View table data.
   */
  public function viewTable($table) {
    $tables = $this->getCustomTables();

    if (!isset($tables[$table])) {
      $this->messenger()->addError($this->t('Invalid table name.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.database.list')->toString());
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
      '#url' => Url::fromRoute('avt_internship.database.list'),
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
          
          // Format specific fields
          if (in_array($field, ['created_at', 'updated_at', 'submitted_at', 'token_expires_at', 'created', 'updated', 'generated_at', 'sent_at'])) {
            $value = $value ? date('Y-m-d H:i:s', $value) : '-';
          }
          elseif (strlen($value) > 100) {
            $value = substr($value, 0, 100) . '...';
          }
          
          $row[] = $value ?: '-';
        }

        // Add delete operation
        $primary_key = $this->getPrimaryKeyField($table);
        $row[] = [
          'data' => [
            '#type' => 'operations',
            '#links' => [
              'delete' => [
                'title' => $this->t('Delete'),
                'url' => Url::fromRoute('avt_internship.database.delete_record', [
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
        '#url' => Url::fromRoute('avt_internship.database.truncate_table', ['table' => $table]),
        '#attributes' => [
          'class' => ['button', 'button--danger', 'use-ajax'],
          'data-dialog-type' => 'modal',
        ],
      ];
    }

    $build['#attached']['library'][] = 'avt_internship/database-management';
    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $build;
  }

  /**
   * Truncate table confirmation.
   */
  public function truncateTable($table) {
    return $this->formBuilder()->getForm('Drupal\avt_internship\Form\TruncateTableForm', $table);
  }

  /**
   * Delete record confirmation.
   */
  public function deleteRecord($table, $id) {
    return $this->formBuilder()->getForm('Drupal\avt_internship\Form\DeleteRecordForm', $table, $id);
  }

  /**
   * Get list of custom tables.
   */
  protected function getCustomTables() {
    return [
      'avt_internship_reference_approvals' => [
        'label' => 'Reference Approvals',
        'description' => 'Stores reference approval requests and responses for internship applications',
        'sort_field' => 'created_at',
      ],
      'avt_internship_documents' => [
        'label' => 'Documents',
        'description' => 'Generated documents (offer letters, certificates)',
        'sort_field' => 'generated_at',
      ],
      'avt_internship_offer_tracking' => [
        'label' => 'Offer Tracking',
        'description' => 'Track offer workflow for progressive offers (ALL internship types)',
        'sort_field' => 'sent_at',
      ],
      'avt_internship_faculty_reviews' => [
        'label' => 'Faculty Reviews',
        'description' => 'Faculty review decisions for multi-preference applications',
        'sort_field' => 'created_at',
      ],
      'avt_internship_topic_submissions' => [
        'label' => 'Topic Submissions',
        'description' => 'Faculty topic submissions awaiting Dean approval',
        'sort_field' => 'created_at',
      ],
      'avt_internship_submission_periods' => [
        'label' => 'Submission Periods',
        'description' => 'Manage application submission periods',
        'sort_field' => 'created_at',
      ],
      'avt_internship_activity_log' => [
        'label' => 'Activity Log',
        'description' => 'Complete lifecycle activity history tracking',
        'sort_field' => 'created_at',
      ],
    ];
  }

  /**
   * Get primary key field for a table.
   */
  protected function getPrimaryKeyField($table) {
    $primary_keys = [
      'avt_internship_reference_approvals' => 'id',
      'avt_internship_documents' => 'id',
      'avt_internship_offer_tracking' => 'id',
      'avt_internship_faculty_reviews' => 'id',
      'avt_internship_topic_submissions' => 'id',
      'avt_internship_submission_periods' => 'period_id',
      'avt_internship_activity_log' => 'id',
    ];

    return $primary_keys[$table] ?? 'id';
  }

}
