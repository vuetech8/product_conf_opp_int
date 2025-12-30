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
        'description' => [
          'data' => [
            '#markup' => $table_info['description'],
          ],
        ],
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
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗄️ Database Table Management</h1>
          <p>Manage custom database tables created by the AVT Conference module</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">System Admin</span>
        </div>
      </div>',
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
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📊 ' . $table_info['label'] . ' Data</h1>
          <p>' . $table_info['description'] . ' • Total Records: ' . count($results) . ($results ? ' (showing first 100)' : '') . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">System Admin</span>
        </div>
      </div>',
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
   * Get list of custom tables with comprehensive documentation.
   */
  protected function getCustomTables() {
    return [
      'avt_conference_payment_transactions' => [
        'label' => 'Payment Transactions',
        'description' => '<strong>PURPOSE:</strong> Stores payment transaction records for conference registrations and fee payments.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Participant completes registration webform<br>
          2. System creates pending payment transaction if registration fee required<br>
          3. Participant proceeds to payment page, selects gateway<br>
          4. On successful payment, status updates to "completed"<br>
          5. Admin can verify/approve offline payments manually<br><br>
          <strong>INSERT:</strong> Automatically when participant initiates payment from registration confirmation page. Creates record with transaction_id, amount, gateway details.<br><br>
          <strong>UPDATE:</strong><br>
          • status (pending→completed/failed) on payment gateway callback<br>
          • payment_response stores gateway response data<br>
          • Admin manual approval updates status and adds admin_notes<br><br>
          <strong>USED BY:</strong><br>
          • Payment verification page - participant sees payment status<br>
          • Admin Payment Reports - list all transactions with filters<br>
          • Registration status check - determines if participant has paid<br><br>
          <strong>KEY FIELDS:</strong> user_id, conference_id, submission_id, transaction_id, amount, currency, gateway, status, payment_response, created',
        'sort_field' => 'created',
      ],
      'avt_conference_attendance' => [
        'label' => 'Conference Attendance',
        'description' => '<strong>PURPOSE:</strong> Stores conference attendance and check-in records for physical/virtual event tracking.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Admin sets up attendance sessions/dates for conference<br>
          2. During event, admin marks participant attendance via QR scan or manual entry<br>
          3. System records check-in timestamp and session details<br>
          4. Admin can export attendance reports for certificates<br><br>
          <strong>INSERT:</strong> When admin marks participant as present for a session. Creates record with user_id, conference_id, session info, and check-in timestamp.<br><br>
          <strong>UPDATE:</strong><br>
          • check_out_at when participant leaves session (optional)<br>
          • notes for any special remarks<br><br>
          <strong>USED BY:</strong><br>
          • Attendance tracking dashboard during event<br>
          • Certificate generation - validates participation<br>
          • Attendance reports and analytics<br><br>
          <strong>KEY FIELDS:</strong> user_id, conference_id, session_id, check_in_at, check_out_at, checked_by, notes',
        'sort_field' => 'created',
      ],
      'avt_conference_abstract_reviews' => [
        'label' => 'Abstract Reviews',
        'description' => '<strong>PURPOSE:</strong> Stores abstract review assignments and evaluations by reviewers.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Participant submits abstract via webform → status = "pending"<br>
          2. Conference admin assigns reviewers from Abstract Management page<br>
          3. Record created for each reviewer assignment with status "assigned"<br>
          4. Reviewer logs in → sees assigned abstracts in Reviewer Dashboard<br>
          5. Reviewer submits evaluation with score and comments<br>
          6. Status updates to "completed", admin sees aggregated scores<br>
          7. Admin makes final decision (accept/reject/revision_required)<br><br>
          <strong>INSERT:</strong> Admin clicks "Assign Reviewers" on abstract detail page. Creates one record per reviewer with abstract submission_id and reviewer user_id.<br><br>
          <strong>UPDATE:</strong><br>
          • status (assigned→completed) when reviewer submits evaluation<br>
          • score, comments, recommendation fields filled by reviewer<br>
          • reviewed_at timestamp when review completed<br><br>
          <strong>USED BY:</strong><br>
          • Reviewer Dashboard - lists assigned abstracts<br>
          • Abstract Management - shows review status and scores<br>
          • Final decision making - aggregates all reviewer scores<br>
          • Notification system - reminds reviewers of pending reviews<br><br>
          <strong>KEY FIELDS:</strong> submission_id, reviewer_uid, conference_id, status (assigned/completed), score, comments, recommendation, assigned_at, reviewed_at',
        'sort_field' => 'assigned_at',
      ],
      'avt_conference_reviewer_conferences' => [
        'label' => 'Reviewer Conference Assignments',
        'description' => '<strong>PURPOSE:</strong> Maps which reviewers can review abstracts for which conferences. Enables conference-specific reviewer panels.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Admin creates/edits a user with "reviewer" role<br>
          2. Admin selects which conferences this reviewer can review for<br>
          3. Record created linking reviewer to each selected conference<br>
          4. When assigning reviewers to abstracts, only reviewers assigned to THAT conference appear<br>
          5. Admin can add expertise areas and set max abstracts per reviewer<br><br>
          <strong>INSERT:</strong><br>
          • Admin edits user profile → selects conferences in "Reviewer Conferences" field<br>
          • Bulk assignment from Conference Admin → Manage Reviewers<br><br>
          <strong>UPDATE:</strong><br>
          • status (active→inactive) to temporarily disable a reviewer<br>
          • max_abstracts to limit workload<br>
          • expertise_areas to match with abstract topics<br>
          • notes for admin remarks<br><br>
          <strong>USED BY:</strong><br>
          • Bulk Assign Reviewers modal - filters reviewer list by conference<br>
          • Reviewer Dashboard - shows only assigned conferences<br>
          • Conference Admin - manage reviewer panel<br>
          • Workload balancing - track max_abstracts vs assigned count<br><br>
          <strong>KEY FIELDS:</strong> reviewer_uid, conference_id, status, expertise_areas (JSON), max_abstracts, assigned_at, assigned_by_uid, notes',
        'sort_field' => 'assigned_at',
      ],
      'avt_conference_abstract_decisions' => [
        'label' => 'Abstract Final Decisions',
        'description' => '<strong>PURPOSE:</strong> Stores final admin decisions on abstract submissions (Accept/Reject) with presentation type assignment.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Authors submit abstracts via webform<br>
          2. Reviewers complete their reviews (stored in abstract_reviews table)<br>
          3. Admin reviews all feedback in Abstract Details page<br>
          4. Admin makes final decision: Accept or Reject<br>
          5. If Accept: Admin selects presentation type (Poster/Oral/Plenary/Other)<br>
          6. Decision saved here with optional comments to author<br>
          7. Email notification sent to author (optional)<br>
          8. Decision can be edited later if needed<br><br>
          <strong>INSERT:</strong> When admin clicks "Submit Decision" in Abstract Details page. One record per submission (unique constraint on submission_id).<br><br>
          <strong>UPDATE:</strong><br>
          • Admin edits decision from Abstract Details page (Edit Decision button)<br>
          • decision (accept→reject or vice versa)<br>
          • presentation_type changed<br>
          • decision_comments updated<br>
          • changed timestamp updated, admin_uid tracks who made the change<br><br>
          <strong>USED BY:</strong><br>
          • Abstract Details page - shows/edits final decision<br>
          • Abstract List - displays decision status badges<br>
          • Decision Statistics - counts by decision type, presentation type<br>
          • Conference Dashboard - accepted/rejected/pending counts<br>
          • PDF Export - includes decision and presentation type<br>
          • Author notification emails - decision and comments<br>
          • Programme scheduling - filter by presentation type<br><br>
          <strong>KEY FIELDS:</strong><br>
          • id - Primary key<br>
          • submission_id - Webform submission ID (UNIQUE)<br>
          • conference_id - Conference node ID<br>
          • decision - "accept" or "reject"<br>
          • presentation_type - "poster", "oral", "plenary", "other" (only for accepted)<br>
          • decision_comments - Comments sent to author<br>
          • admin_uid - User ID who made/last updated decision<br>
          • notification_sent - 0/1 whether email was sent<br>
          • created - First decision timestamp<br>
          • changed - Last update timestamp<br><br>
          <strong>HELPER METHODS:</strong> (AbstractReviewHelper class)<br>
          • getDecision($submission_id) - Get decision record<br>
          • saveDecision(...) - Create or update decision<br>
          • hasDecision($submission_id) - Check if decided<br>
          • getConferenceDecisions($conference_id) - All decisions with filters<br>
          • getDecisionStats($conference_id) - Counts for dashboard',
        'sort_field' => 'changed',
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
      'avt_conference_reviewer_conferences' => 'id',
      'avt_conference_abstract_decisions' => 'id',
    ];

    return $primary_keys[$table] ?? 'id';
  }

}
