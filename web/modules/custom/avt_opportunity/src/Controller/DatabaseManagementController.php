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

      // Create collapsible description with short summary
      $short_desc = $table_info['short_description'] ?? $this->extractShortDescription($table_info['description']);
      $full_desc = $table_info['description'];
      
      $description_html = '
        <div class="desc-short">' . $short_desc . '</div>
        <div class="desc-full" style="display:none;">' . $full_desc . '</div>
        <button type="button" class="desc-toggle btn btn-sm btn-link" onclick="toggleDescription(this)">
          <span class="show-text">Show Details ▼</span>
          <span class="hide-text" style="display:none;">Hide Details ▲</span>
        </button>
      ';

      $rows[] = [
        'name' => $table_info['label'],
        'table' => $table_name,
        'description' => [
          'data' => [
            '#markup' => $description_html,
          ],
        ],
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

    // Get user role for display
    $current_user = \Drupal::currentUser();
    $user_name = $current_user->getDisplayName();
    $user_roles = $current_user->getRoles();
    $role_display = 'User';
    $role_icon = 'bi-person';
    if (in_array('administrator', $user_roles)) {
      $role_display = 'Administrator';
      $role_icon = 'bi-shield-check';
    } elseif (in_array('opportunity_admin', $user_roles)) {
      $role_display = 'Opportunity Admin';
      $role_icon = 'bi-person-gear';
    }
    
    $build['header'] = [
      '#markup' => '<div class="bg-gradient-primary text-white py-4 px-4 rounded-3 shadow-sm mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h1 class="display-6 fw-bold mb-2">🗄️ Database Table Management</h1>
            <p class="lead mb-0">Manage custom database tables created by the AVT Opportunity module</p>
          </div>
          <div class="text-end">
            <span class="badge bg-light text-primary fs-6 px-3 py-2 mb-2 d-block">
              <i class="bi ' . $role_icon . '"></i> ' . $role_display . '
            </span>
            <a href="/opportunity-admin/dashboard" class="btn btn-light btn-sm">
              <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
          </div>
        </div>
      </div>',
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

    // Add inline JavaScript for toggle functionality
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => '
          function toggleDescription(btn) {
            var container = btn.parentElement;
            var shortDesc = container.querySelector(".desc-short");
            var fullDesc = container.querySelector(".desc-full");
            var showText = btn.querySelector(".show-text");
            var hideText = btn.querySelector(".hide-text");
            
            if (fullDesc.style.display === "none") {
              shortDesc.style.display = "none";
              fullDesc.style.display = "block";
              showText.style.display = "none";
              hideText.style.display = "inline";
            } else {
              shortDesc.style.display = "block";
              fullDesc.style.display = "none";
              showText.style.display = "inline";
              hideText.style.display = "none";
            }
          }
        ',
      ],
      'database_toggle_script',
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
   * Get list of custom tables with comprehensive documentation.
   */
  protected function getCustomTables() {
    return [
      'avt_post_applying_config' => [
        'label' => 'Post Applying Configuration',
        'description' => '<strong>PURPOSE:</strong> Stores opportunity/post configurations that candidates can apply for.<br><br>
          <strong>INSERT:</strong> Admin creates from Opportunity Admin → Post Configurations → Add Post. Auto-generates post_code and batch_name (e.g., Q1-2025 Jan-Mar) based on category and dates.<br><br>
          <strong>UPDATE:</strong> Admin edits post title, dates, status (active/inactive), department/faculty filters, or associated webform.<br><br>
          <strong>USED BY:</strong><br>
          • Candidate dashboard shows only active posts matching current date range<br>
          • Webform dropdown "avt_active_posts" pulls from this table<br>
          • Post filters restrict which departments/faculty appear in webform<br><br>
          <strong>KEY FIELDS:</strong> post_title, post_code, batch_name, post_mode (batch/period), post_type (pdf/normal), start_date, end_date, status, webform_id, category_tid',
        'sort_field' => 'id',
      ],
      'avt_post_candidate_applications' => [
        'label' => 'Candidate Applications',
        'description' => '<strong>PURPOSE:</strong> Central tracking table for all submitted applications and their lifecycle.<br><br>
          <strong>INSERT:</strong> Automatically via hook_webform_submission_insert when candidate submits webform AND "Track Applications" is enabled in webform AVT settings. Links submission_id, calculates batch_name from submission quarter.<br><br>
          <strong>UPDATE:</strong><br>
          • Admin changes application_status (submitted→accepted/rejected) from Submissions Review page<br>
          • Admin updates lifecycle_status (offer_sent→joined→completed/discontinued)<br>
          • Admin toggles can_reapply flag to allow candidate to resubmit<br>
          • Admin adds admin_notes for internal remarks<br><br>
          <strong>USED BY:</strong><br>
          • Submissions Review Dashboard - lists all applications with filters<br>
          • Duplicate prevention - blocks resubmission for same post<br>
          • Lifecycle management - tracks offer to completion<br>
          • Reference section links via tracking_id<br><br>
          <strong>KEY FIELDS:</strong> candidate_uid, submission_id, post_config_id, batch_name, application_status, lifecycle_status, can_reapply, applied_at',
        'sort_field' => 'applied_at',
      ],
      'avt_post_department_faculty' => [
        'label' => 'Department Faculty Mapping',
        'description' => '<strong>PURPOSE:</strong> Maps which departments and faculty members are available for each post.<br><br>
          <strong>INSERT:</strong> When admin saves post with department/faculty filter checkboxes selected. Creates one row per department OR faculty allowed for that post.<br><br>
          <strong>DELETE + RE-INSERT:</strong> When admin updates filters, all existing mappings for post are deleted and new ones inserted.<br><br>
          <strong>USED BY:</strong><br>
          • Webform AJAX - filters department dropdown based on selected post<br>
          • Webform AJAX - filters faculty dropdown based on post AND selected department<br>
          • Empty table means "show all" (no restrictions)<br><br>
          <strong>KEY FIELDS:</strong> post_config_id, entity_type (department/faculty), entity_id (term_id or user_id)',
        'sort_field' => 'id',
      ],
      'avt_opportunity_reference_approvals' => [
        'label' => 'Reference Approvals',
        'description' => '<strong>PURPOSE:</strong> Tracks reference/recommendation requests and feedback for PDF applications.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Admin enables "Reference Approval System" in webform settings, selects composite field containing references<br>
          2. Candidate submits application with reference names/emails in composite field<br>
          3. Admin views submission detail → Reference records are auto-created from submission data<br>
          4. Admin clicks "Send" or "Send All" to email references with secure feedback links<br>
          5. Reference clicks link → fills feedback form (Recommend/Don\'t Recommend + Comments + Optional File)<br>
          6. Status updates from pending → approved/rejected<br><br>
          <strong>INSERT:</strong> Automatically when admin views submission detail page. Extracts references from composite field, generates unique tokens.<br><br>
          <strong>UPDATE:</strong><br>
          • email_sent_at + email_sent_count when admin sends/resends email<br>
          • status, comments, file_id, submitted_at when reference submits feedback<br>
          • token_expires_at when admin regenerates expired link<br><br>
          <strong>KEY FIELDS:</strong> submission_id, tracking_id, approver_name, approver_email, approval_token, status (pending/approved/rejected), comments, file_id, email_sent_count, token_expires_at',
        'sort_field' => 'created_at',
      ],
      'avt_opportunity_offer_tracking' => [
        'label' => 'Offer Letter Tracking',
        'description' => '<strong>PURPOSE:</strong> Tracks offer letters sent to accepted candidates and their responses.<br><br>
          <strong>WORKFLOW:</strong><br>
          1. Admin accepts application (application_status = accepted)<br>
          2. Admin clicks "Send Offer Letter" from candidate detail page<br>
          3. System generates PDF offer letter with unique accept/reject tokens<br>
          4. Email sent to candidate with links to accept or reject<br>
          5. Candidate clicks Accept/Reject → status updates<br>
          6. If accepted, lifecycle moves to offer_accepted, then joined when candidate joins<br><br>
          <strong>INSERT:</strong> Admin generates and sends offer letter. Creates record with tokens, PDF reference, expiry date.<br><br>
          <strong>UPDATE:</strong><br>
          • status (pending→accepted/rejected) when candidate responds<br>
          • responded_at timestamp on response<br>
          • reminder_sent_at when admin sends reminder<br><br>
          <strong>KEY FIELDS:</strong> application_id, offer_token, accept_token, reject_token, document_id, status, sent_at, expires_at, responded_at',
        'sort_field' => 'sent_at',
      ],
      'avt_opportunity_documents' => [
        'label' => 'Generated Documents',
        'description' => '<strong>PURPOSE:</strong> Stores metadata for system-generated documents (offer letters, certificates, etc.).<br><br>
          <strong>INSERT:</strong> System generates document (PDF) and stores in private:// filesystem. Record links file to application.<br><br>
          <strong>DOCUMENT TYPES:</strong><br>
          • offer_letter - Generated when admin sends offer<br>
          • joining_letter - Generated when candidate joins<br>
          • completion_certificate - Generated on successful completion<br><br>
          <strong>KEY FIELDS:</strong> application_id, document_type, file_path, file_id (managed file), generated_at, generated_by',
        'sort_field' => 'generated_at',
      ],
      'avt_opportunity_status_history' => [
        'label' => 'Status History (Audit Log)',
        'description' => '<strong>PURPOSE:</strong> Append-only audit trail of all status changes. NEVER updated or deleted - complete history preserved.<br><br>
          <strong>INSERT:</strong> Automatically when any status changes:<br>
          • application_status change (submitted→accepted, submitted→rejected)<br>
          • lifecycle_status change (offer_sent→joined→completed→discontinued)<br>
          • can_reapply toggle<br><br>
          <strong>RECORDS:</strong> Who changed what, when, from what value to what value, IP address, admin comments.<br><br>
          <strong>USED BY:</strong><br>
          • Submission detail page shows timeline of all changes<br>
          • Audit/compliance reporting<br>
          • Dispute resolution - shows exact sequence of events<br><br>
          <strong>KEY FIELDS:</strong> application_id, submission_id, status_type, old_value, new_value, changed_by_uid, changed_by_name, changed_at, ip_address, comment',
        'sort_field' => 'changed_at',
      ],
    ];
  }

  /**
   * Extract short description from full description.
   * 
   * @param string $description
   *   The full description HTML.
   * 
   * @return string
   *   A short summary extracted from PURPOSE section.
   */
  protected function extractShortDescription($description) {
    // Extract the PURPOSE section content
    if (preg_match('/<strong>PURPOSE:<\/strong>\s*([^<]+)/i', $description, $matches)) {
      $short = trim($matches[1]);
      // Limit to reasonable length
      if (strlen($short) > 100) {
        $short = substr($short, 0, 100) . '...';
      }
      return $short;
    }
    // Fallback: just take first sentence
    $text = strip_tags($description);
    $sentences = preg_split('/(?<=[.!?])\s+/', $text, 2);
    return $sentences[0] ?? substr($text, 0, 100) . '...';
  }

  /**
   * Get primary key field for a table.
   */
  protected function getPrimaryKeyField($table) {
    // All our tables use 'id' as primary key
    return 'id';
  }

}
