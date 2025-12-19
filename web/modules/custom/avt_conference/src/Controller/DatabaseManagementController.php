<?php

namespace Drupal\avt_conference\Controller;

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
                'url' => Url::fromRoute('avt_conference.database.view_table', ['table' => $table_name]),
              ],
              'truncate' => [
                'title' => $this->t('Empty Table'),
                'url' => Url::fromRoute('avt_conference.database.truncate_table', ['table' => $table_name]),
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
      '#markup' => '<p class="description">' . $this->t('Manage custom database tables created by the AVT Conference module. View data, delete individual records, or empty entire tables.') . '</p>',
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

    $build['#attached']['library'][] = 'avt_conference/database-management';

    return $build;
  }

  /**
   * View table data.
   */
  public function viewTable($table) {
    $tables = $this->getCustomTables();

    if (!isset($tables[$table])) {
      $this->messenger()->addError($this->t('Invalid table name.'));
      return new RedirectResponse(Url::fromRoute('avt_conference.database.list')->toString());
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
      '#url' => Url::fromRoute('avt_conference.database.list'),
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
            'assigned_at', 'reviewed_at', 
            'payment_date', 'verification_date',
            'check_in_time', 'check_out_time',
            'token_expires_at', 'review_deadline', 'last_reminder_at',
            'status_changed_at', 'admin_decision_at', 'submitted_at',
            'changed_at', 'decided_at', 'notification_sent_at',
            'revision_deadline'
          ])) {
            $value = $value ? date('Y-m-d H:i:s', $value) : '-';
          }
          elseif (is_string($value) && strlen($value) > 100) {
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
                'url' => Url::fromRoute('avt_conference.database.delete_record', [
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
        '#url' => Url::fromRoute('avt_conference.database.truncate_table', ['table' => $table]),
        '#attributes' => [
          'class' => ['button', 'button--danger', 'use-ajax'],
          'data-dialog-type' => 'modal',
        ],
      ];
    }

    $build['#attached']['library'][] = 'avt_conference/database-management';
    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $build;
  }

  /**
   * Truncate table confirmation.
   */
  public function truncateTable($table) {
    return $this->formBuilder()->getForm('Drupal\avt_conference\Form\TruncateTableForm', $table);
  }

  /**
   * Delete record confirmation.
   */
  public function deleteRecord($table, $id) {
    return $this->formBuilder()->getForm('Drupal\avt_conference\Form\DeleteRecordForm', $table, $id);
  }

  /**
   * Get list of custom tables.
   */
  protected function getCustomTables() {
    return [
      'avt_conference_payment_transactions' => [
        'label' => 'Payment Transactions',
        'description' => 'Stores payment transaction records for conference registrations',
        'sort_field' => 'created',
      ],
      'avt_conference_attendance' => [
        'label' => 'Conference Attendance',
        'description' => 'Stores conference attendance and check-in records',
        'sort_field' => 'created',
      ],
      'avt_conference_abstract_reviews' => [
        'label' => 'Abstract Reviews',
        'description' => 'Stores abstract review assignments and evaluations',
        'sort_field' => 'assigned_at',
      ],
      'avt_conference_abstract_submissions' => [
        'label' => 'Abstract Submissions',
        'description' => 'Tracks abstract submission versions and status',
        'sort_field' => 'submitted_at',
      ],
      'avt_conference_abstract_status_history' => [
        'label' => 'Abstract Status History',
        'description' => 'Tracks all status changes for abstract submissions',
        'sort_field' => 'changed_at',
      ],
      'avt_conference_admin_decisions' => [
        'label' => 'Admin Decisions',
        'description' => 'Stores admin decisions on abstract submissions',
        'sort_field' => 'decided_at',
      ],
    ];
  }

  /**
   * Get primary key field for a table.
   */
  protected function getPrimaryKeyField($table) {
    $primary_keys = [
      'avt_conference_payment_transactions' => 'id',
      'avt_conference_attendance' => 'id',
      'avt_conference_abstract_reviews' => 'id',
      'avt_conference_abstract_submissions' => 'id',
      'avt_conference_abstract_status_history' => 'id',
      'avt_conference_admin_decisions' => 'id',
    ];

    return $primary_keys[$table] ?? 'id';
  }

}
