<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for creating/editing topic submission periods.
 */
class SubmissionPeriodForm extends FormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Period ID for edit mode.
   *
   * @var int
   */
  protected $periodId;

  /**
   * Constructs a SubmissionPeriodForm object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(Connection $database, EntityTypeManagerInterface $entity_type_manager) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_submission_period_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $period_id = NULL) {
    $this->periodId = $period_id;
    $period = NULL;

    // Load existing period for edit mode
    if ($period_id) {
      $period = $this->database->select('avt_internship_submission_periods', 'p')
        ->fields('p')
        ->condition('period_id', $period_id)
        ->execute()
        ->fetchAssoc();
    }

    // Add library
    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Dashboard Header
    $form['header'] = [
      '#markup' => '<div class="dashboard-header dean-header" style="margin-bottom: 30px;">
        <div class="title-block">
          <h1>✏️ ' . ($period ? 'Edit Submission Period' : 'Create New Submission Period') . '</h1>
          <p>' . ($period ? 'Update the details for this submission period' : 'Set up a new topic submission period for faculty') . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Breadcrumb navigation
    $form['breadcrumb'] = [
      '#markup' => '<nav aria-label="breadcrumb" style="margin-bottom: 20px;">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="/dean/internship-dashboard">Home</a></li>
          <li class="breadcrumb-item"><a href="/dean/topic-management">Topic Management</a></li>
          <li class="breadcrumb-item active" aria-current="page">' . ($period ? 'Edit Submission Period' : 'Add New Period') . '</li>
        </ol>
      </nav>',
      '#weight' => -90,
    ];

    $form['#prefix'] = '<div class="container-fluid"><div class="row"><div class="col-lg-8 offset-lg-2">';
    $form['#suffix'] = '</div></div></div>';

    // Card wrapper for form fields
    $form['form_wrapper_start'] = [
      '#markup' => '<div class="card shadow-sm"><div class="card-body p-4">',
      '#weight' => -10,
    ];

    // Internship Title
    $form['internship_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Internship Program Title'),
      '#description' => $this->t('e.g., "Summer Internship", "Year-Round Internship Project", "National Scheme Interns"'),
      '#required' => TRUE,
      '#default_value' => $period['internship_title'] ?? '',
      '#maxlength' => 255,
      '#attributes' => ['class' => ['form-control', 'form-control-lg']],
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div>',
    ];

    // Academic Year
    $form['academic_year'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Internship Year'),
      '#description' => $this->t('Format: YYYY (e.g., "2025", "2026") or YYYYn for multiple periods (e.g., "20251", "20252"). Used for filtering topics - not visible to users.'),
      '#required' => TRUE,
      '#default_value' => $period['academic_year'] ?? '',
      '#maxlength' => 10,
      '#pattern' => '\d{4,6}',
      '#attributes' => ['class' => ['form-control'], 'placeholder' => '2025'],
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div>',
    ];

    // Date/Time fields in a row
    $form['date_row_start'] = [
      '#markup' => '<div class="row mb-4">',
    ];

    // Submission Start Date/Time
    $form['submission_start'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Topic Period Start'),
      '#description' => $this->t('When faculty can begin submitting topics'),
      '#required' => TRUE,
      '#default_value' => $period ? new \Drupal\Core\Datetime\DrupalDateTime($period['submission_start']) : NULL,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    // Submission End Date/Time
    $form['submission_end'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Topic Period End'),
      '#description' => $this->t('When submissions automatically close'),
      '#required' => TRUE,
      '#default_value' => $period ? new \Drupal\Core\Datetime\DrupalDateTime($period['submission_end']) : NULL,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    $form['date_row_end'] = [
      '#markup' => '</div>',
    ];

    // Description
    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description (Optional)'),
      '#description' => $this->t('Additional notes or instructions for this topic submission period for faculty'),
      '#default_value' => $period['description'] ?? '',
      '#rows' => 4,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div>',
    ];
    
    // Email notification section
    $form['email_notification_section'] = [
      '#markup' => '<div class="alert alert-light border" style="margin-top: 30px; margin-bottom: 20px;">
        <h5 class="mb-3"><i class="fas fa-envelope"></i> Faculty Email Notification</h5>
      ',
    ];
    
    $form['send_email_notification'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('📧 Send email notification to all faculty members'),
      '#default_value' => $period ? FALSE : TRUE,
      '#description' => $this->t('When checked, an email will be sent to all users with the "faculty" role informing them about this topic submission period.'),
      '#prefix' => '<div class="mb-3">',
      '#suffix' => '</div></div>',
    ];
    
    // Info box
    $form['info_box'] = [
      '#markup' => '<div class="alert alert-info">
        <i class="fas fa-info-circle"></i> <strong>Note:</strong> The period will be automatically active between the start and end dates. Faculty can only submit topics during this time window.
      </div>',
    ];

    $form['form_wrapper_end'] = [
      '#markup' => '</div></div>',
      '#weight' => 100,
    ];

    // Actions
    $form['actions'] = [
      '#type' => 'actions',
      '#prefix' => '<div class="d-flex gap-2 justify-content-end mt-4" style="display: flex; gap: 10px;">',
      '#suffix' => '</div>',
      '#weight' => 110,
      '#attributes' => ['style' => 'display: inline-flex; gap: 10px;'],
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $period ? $this->t('💾 Update Period') : $this->t('✅ Create Period'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg'], 'style' => 'white-space: nowrap;'],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('avt_internship.topic_management_hub'),
      '#attributes' => ['class' => ['btn', 'btn-secondary', 'btn-lg'], 'style' => 'white-space: nowrap; display: inline-block;'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validate academic year format
    $academic_year = $form_state->getValue('academic_year');
    if (!preg_match('/^\d{4}\d*$/', $academic_year)) {
      $form_state->setErrorByName('academic_year', $this->t('Internship year must be in format YYYY (e.g., 2025) or YYYYn for multiple periods (e.g., 20251, 20252)'));
    }

    // Check if academic year already exists (must be unique)
    $normalized_year = preg_replace('/[^0-9]/', '', trim($academic_year));
    $field_storage = $this->entityTypeManager
      ->getStorage('field_storage_config')
      ->load('node.field_academic_year');
    
    if ($field_storage) {
      $settings = $field_storage->getSettings();
      $allowed_values = $settings['allowed_values'] ?? [];
      
      foreach ($allowed_values as $item) {
        if (is_array($item) && isset($item['value']) && $item['value'] === $normalized_year) {
          // Year exists - check if we're editing and it's the same year
          if (!$this->periodId) {
            // Creating new period - year must not exist
            $form_state->setErrorByName('academic_year', $this->t('Internship year "@year" already exists. Each period must have a unique year. Please use a different year like @suggestion1 or @suggestion2.', [
              '@year' => $academic_year,
              '@suggestion1' => $normalized_year . '1',
              '@suggestion2' => ((int)$normalized_year + 1),
            ]));
            break;
          } else {
            // Editing existing period - check if year changed
            $existing_period = $this->database->select('avt_internship_submission_periods', 'p')
              ->fields('p', ['academic_year'])
              ->condition('period_id', $this->periodId)
              ->execute()
              ->fetchField();
            
            $existing_normalized = preg_replace('/[^0-9]/', '', trim($existing_period));
            if ($normalized_year !== $existing_normalized) {
              // Changed to a year that already exists
              $form_state->setErrorByName('academic_year', $this->t('Internship year "@year" already exists. Each period must have a unique year. Please use a different year like @suggestion1 or @suggestion2.', [
                '@year' => $academic_year,
                '@suggestion1' => $normalized_year . '1',
                '@suggestion2' => ((int)$normalized_year + 1),
              ]));
              break;
            }
          }
        }
      }
    }

    // Validate date range
    $start = $form_state->getValue('submission_start');
    $end = $form_state->getValue('submission_end');
    
    if ($start && $end) {
      if ($start >= $end) {
        $form_state->setErrorByName('submission_end', $this->t('End date must be after start date'));
      }
    }

    // Check for duplicate period (same internship_title + academic_year)
    $internship_title = $form_state->getValue('internship_title');
    $query = $this->database->select('avt_internship_submission_periods', 'p')
      ->fields('p', ['period_id'])
      ->condition('internship_title', $internship_title)
      ->condition('academic_year', $academic_year);
    
    if ($this->periodId) {
      $query->condition('period_id', $this->periodId, '!=');
    }
    
    $existing = $query->execute()->fetchField();
    
    if ($existing) {
      $form_state->setErrorByName('academic_year', $this->t('A period for "@title - @year" already exists. Please use a different combination.', [
        '@title' => $internship_title,
        '@year' => $academic_year,
      ]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = [
      'internship_title' => $form_state->getValue('internship_title'),
      'academic_year' => $form_state->getValue('academic_year'),
      'submission_start' => $form_state->getValue('submission_start')->format('Y-m-d H:i:s'),
      'submission_end' => $form_state->getValue('submission_end')->format('Y-m-d H:i:s'),
      'description' => $form_state->getValue('description'),
      'updated_at' => time(),
    ];

    $is_new = !$this->periodId;
    
    // Add academic year to field_academic_year allowed values ONLY if new period
    // This happens after validation, so duplicate years are already caught
    $academic_year = $form_state->getValue('academic_year');
    
    if ($is_new) {
      $year_added = $this->ensureAcademicYearExists($academic_year);
      
      // NULL means error - show warning but continue
      if ($year_added === NULL) {
        $this->messenger()->addWarning($this->t('The submission period was saved, but there was an issue updating the academic year options.'));
      }
      // FALSE means already exists - should have been caught in validation
      // TRUE means successfully added - normal case, no extra message needed
    }
    
    if ($this->periodId) {
      // Update existing period
      $this->database->update('avt_internship_submission_periods')
        ->fields($values)
        ->condition('period_id', $this->periodId)
        ->execute();
      
      $this->messenger()->addStatus($this->t('✅ Submission period updated successfully!'));
    }
    else {
      // Create new period
      $values['created_by'] = \Drupal::currentUser()->id();
      $values['created_at'] = time();
      
      $this->database->insert('avt_internship_submission_periods')
        ->fields($values)
        ->execute();
      
      $this->messenger()->addStatus($this->t('✅ New submission period created successfully!'));
    }

    // Send email notification to faculty if checkbox is checked
    if ($form_state->getValue('send_email_notification')) {
      $sent_count = $this->sendFacultyNotifications(
        $form_state->getValue('internship_title'),
        $form_state->getValue('academic_year'),
        $form_state->getValue('submission_start')->format('j F Y, g:i A'),
        $form_state->getValue('submission_end')->format('j F Y, g:i A'),
        $form_state->getValue('description'),
        $is_new
      );
      
      if ($sent_count > 0) {
        $this->messenger()->addStatus($this->t('📧 Email notifications sent to @count faculty members.', ['@count' => $sent_count]));
      }
      else {
        $this->messenger()->addWarning($this->t('No faculty members found to send notifications.'));
      }
    }

    // Redirect to periods list
    $form_state->setRedirect('avt_internship.topic_management_hub');
  }
  
  /**
   * Send email notifications to all faculty members.
   */
  protected function sendFacultyNotifications($title, $year, $start_date, $end_date, $description, $is_new) {
    $config = \Drupal::config('avt_internship.email_templates');
    $mail_manager = \Drupal::service('plugin.manager.mail');
    
    // Get all users with faculty role
    $query = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', 'faculty')
      ->accessCheck(FALSE);
    $uids = $query->execute();
    
    if (empty($uids)) {
      return 0;
    }
    
    $users = \Drupal\user\Entity\User::loadMultiple($uids);
    $sent_count = 0;
    
    // Get email template from configuration
    $subject_template = $is_new 
      ? ($config->get('topic_period_new_subject') ?? 'New Topic Submission Period Open: [period_title]')
      : ($config->get('topic_period_update_subject') ?? 'Topic Submission Period Updated: [period_title]');
    
    $body_template = $is_new
      ? ($config->get('topic_period_new_body') ?? $this->getDefaultNewPeriodEmailBody())
      : ($config->get('topic_period_update_body') ?? $this->getDefaultUpdatePeriodEmailBody());
    
    $site_config = \Drupal::config('system.site');
    $site_name = $site_config->get('name') ?? 'IIST';
    $site_url = \Drupal::request()->getSchemeAndHttpHost();
    
    foreach ($users as $user) {
      $faculty_name = $user->getDisplayName();
      $faculty_email = $user->getEmail();
      
      if (empty($faculty_email)) {
        continue;
      }
      
      // Replace tokens in subject
      $subject = str_replace(
        ['[period_title]', '[academic_year]', '[site_name]'],
        [$title, $year, $site_name],
        $subject_template
      );
      
      // Replace tokens in body
      $body = str_replace(
        [
          '[faculty_name]',
          '[period_title]',
          '[academic_year]',
          '[start_date]',
          '[end_date]',
          '[description]',
          '[submission_url]',
          '[site_name]',
          '[site_url]',
        ],
        [
          $faculty_name,
          $title,
          $year,
          $start_date,
          $end_date,
          $description ?: 'No additional description provided.',
          $site_url . '/faculty/topic-submission',
          $site_name,
          $site_url,
        ],
        $body_template
      );
      
      // Send email
      $params = [
        'subject' => $subject,
        'body' => $body,
        'from' => $config->get('from_email') ?? \Drupal::config('system.site')->get('mail'),
        'from_name' => $config->get('from_name') ?? 'IIST Internship Portal',
      ];
      
      $result = $mail_manager->mail(
        'avt_internship',
        'topic_period_notification',
        $faculty_email,
        $user->getPreferredLangcode(),
        $params,
        NULL,
        TRUE
      );
      
      if ($result['result']) {
        $sent_count++;
      }
    }
    
    return $sent_count;
  }
  
  /**
   * Get default email body for new period notification.
   */
  protected function getDefaultNewPeriodEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #17a2b8; color: white; padding: 20px; text-align: center;">
    <h2>📝 New Topic Submission Period</h2>
  </div>
  
  <div style="padding: 30px; background: #f8f9fa;">
    <p>Dear <strong>[faculty_name]</strong>,</p>
    
    <p>A new topic submission period has been opened for the <strong>[period_title]</strong> program.</p>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
      <h3 style="color: #17a2b8; margin-top: 0;">Period Details</h3>
      <p><strong>Program:</strong> [period_title]</p>
      <p><strong>Academic Year:</strong> [academic_year]</p>
      <p><strong>Submission Opens:</strong> [start_date]</p>
      <p><strong>Submission Closes:</strong> [end_date]</p>
      <p><strong>Additional Information:</strong><br>[description]</p>
    </div>
    
    <p>You can now submit research topics for student internships during this period.</p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[submission_url]" style="background: #17a2b8; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Submit Topics Now</a>
    </div>
    
    <p style="font-size: 14px; color: #666;">
      <strong>Important:</strong> Please submit your topics before the deadline. Topics submitted after the end date will not be accepted.
    </p>
  </div>
  
  <div style="background: #e9ecef; padding: 15px; text-align: center; font-size: 12px; color: #666;">
    <p style="margin: 0;">This is an automated notification from [site_name]</p>
    <p style="margin: 5px 0 0 0;"><a href="[site_url]" style="color: #17a2b8;">[site_url]</a></p>
  </div>
</div>';
  }
  
  /**
   * Get default email body for period update notification.
   */
  protected function getDefaultUpdatePeriodEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #fd9226; color: white; padding: 20px; text-align: center;">
    <h2>🔔 Topic Submission Period Updated</h2>
  </div>
  
  <div style="padding: 30px; background: #f8f9fa;">
    <p>Dear <strong>[faculty_name]</strong>,</p>
    
    <p>The topic submission period for <strong>[period_title]</strong> has been updated.</p>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
      <h3 style="color: #fd9226; margin-top: 0;">Updated Period Details</h3>
      <p><strong>Program:</strong> [period_title]</p>
      <p><strong>Academic Year:</strong> [academic_year]</p>
      <p><strong>Submission Opens:</strong> [start_date]</p>
      <p><strong>Submission Closes:</strong> [end_date]</p>
      <p><strong>Additional Information:</strong><br>[description]</p>
    </div>
    
    <p>Please review the updated details and submit your topics accordingly.</p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[submission_url]" style="background: #fd9226; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">View Submission Period</a>
    </div>
  </div>
  
  <div style="background: #e9ecef; padding: 15px; text-align: center; font-size: 12px; color: #666;">
    <p style="margin: 0;">This is an automated notification from [site_name]</p>
    <p style="margin: 5px 0 0 0;"><a href="[site_url]" style="color: #fd9226;">[site_url]</a></p>
  </div>
</div>';
  }
  
  /**
   * Ensure the academic year exists in the field's allowed values.
   * Stores year as simple numeric value (e.g., 2025, 20251, 20252).
   *
   * @param string $academic_year
   *   The academic year value from form (e.g., '2025', '20251').
   *
   * @return bool|null
   *   TRUE if added successfully, FALSE if already exists, NULL if error.
   */
  protected function ensureAcademicYearExists($academic_year) {
    // Clean and normalize: Keep only digits (e.g., '2025', '20251')
    $normalized_year = preg_replace('/[^0-9]/', '', trim($academic_year));
    
    // Load the field storage config
    $field_storage = $this->entityTypeManager
      ->getStorage('field_storage_config')
      ->load('node.field_academic_year');
    
    if (!$field_storage) {
      \Drupal::logger('avt_internship')->error('Field storage for field_academic_year not found');
      return NULL;
    }
    
    // Get current allowed values
    $settings = $field_storage->getSettings();
    $allowed_values = $settings['allowed_values'] ?? [];
    
    // Ensure allowed_values is an array and normalize structure
    if (!is_array($allowed_values)) {
      $allowed_values = [];
    }
    
    // Normalize all values to array format
    $normalized_values = [];
    foreach ($allowed_values as $item) {
      if (is_array($item) && isset($item['value'])) {
        $normalized_values[] = $item;
      }
    }
    $allowed_values = $normalized_values;
    
    // Check if the value already exists
    $value_exists = FALSE;
    foreach ($allowed_values as $allowed_value) {
      if ($allowed_value['value'] === $normalized_year) {
        $value_exists = TRUE;
        break;
      }
    }
    
    // If already exists, return FALSE (should have been caught in validation)
    if ($value_exists) {
      return FALSE;
    }
    
    // Add the new academic year
    // Create display label (e.g., '2025', '20251', '20252')
    $display_label = $normalized_year;
    
    // Simply append the new value (cannot modify existing values when field has data)
    $allowed_values[] = [
      'value' => $normalized_year,
      'label' => $display_label,
    ];
    
    // Save the new value
    try {
      $settings['allowed_values'] = $allowed_values;
      $field_storage->setSettings($settings);
      $field_storage->save();
      
      \Drupal::logger('avt_internship')->info('Added academic year @year to field_academic_year allowed values (Dean SA created period)', [
        '@year' => $display_label,
      ]);
      
      return TRUE;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Failed to add academic year @year: @error', [
        '@year' => $display_label,
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

}
