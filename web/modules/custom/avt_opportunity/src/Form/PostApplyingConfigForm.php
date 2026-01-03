<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for creating/editing post applying configurations.
 * 
 * Note: Post system is ONLY for PDF Forms (Post-Doctoral Fellowship).
 * General Forms do not use the post system - they only have Reference Approval.
 */
class PostApplyingConfigForm extends FormBase {

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new static();
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_post_applying_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $post_id = NULL) {
    $post_config = NULL;
    
    // Load existing config if editing
    if ($post_id) {
      $post_config = $this->postConfigService->getPostConfig($post_id);
      if (!$post_config) {
        $this->messenger()->addError($this->t('Post configuration not found.'));
        return $form;
      }
    }

    // Attach library for faculty search functionality
    $form['#attached']['library'][] = 'avt_opportunity/post-config-form';

    // Add Bootstrap classes
    $form['#attributes']['class'][] = 'post-config-form';

    // Basic Information Section
    $form['basic_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Basic Information'),
      '#attributes' => ['class' => ['card', 'mb-4']],
    ];

    $form['basic_info']['post_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Post Code'),
      '#description' => $this->t('Unique identifier for this post (e.g., PDF-2025-JAN). Leave empty to auto-generate.'),
      '#default_value' => $post_config['post_code'] ?? '',
      '#maxlength' => 50,
      '#disabled' => !empty($post_config), // Can't change code after creation
    ];

    $form['basic_info']['post_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Post Title'),
      '#description' => $this->t('Name of the position (e.g., Post-Doctoral Fellowship, Research Associate)'),
      '#required' => TRUE,
      '#default_value' => $post_config['post_title'] ?? '',
      '#maxlength' => 255,
    ];

    // Category selection - MOVED TO BASIC INFO, AFTER POST TITLE
    $category_terms = \Drupal::entityTypeManager()
      ->getStorage('taxonomy_term')
      ->loadTree('opportunity_categories', 0, NULL, TRUE);
    $category_options = [];
    $category_modes = [];
    foreach ($category_terms as $term) {
      $category_options[$term->id()] = $term->getName();
      // Get review mode for this category
      $mode = 'batch';
      if ($term->hasField('field_review_mode') && !$term->get('field_review_mode')->isEmpty()) {
        $mode = $term->get('field_review_mode')->value;
      }
      $category_modes[$term->id()] = $mode;
    }

    // Store category modes in form for JS access
    $form['#attached']['drupalSettings']['avtOpportunity']['categoryModes'] = $category_modes;

    $form['basic_info']['category_tid'] = [
      '#type' => 'select',
      '#title' => $this->t('Category'),
      '#options' => $category_options,
      '#default_value' => $post_config['category_tid'] ?? '',
      '#description' => $this->t('Select the opportunity category (e.g., PDF/RA). This determines if dates are required.'),
      '#required' => TRUE,
      '#empty_option' => $this->t('- Select Category -'),
      '#ajax' => [
        'callback' => '::updateDateFields',
        'wrapper' => 'date-fields-wrapper',
        'event' => 'change',
      ],
    ];

    // Get selected category from form state or default value
    $selected_category = $form_state->getValue('category_tid');
    if (empty($selected_category)) {
      $selected_category = $post_config['category_tid'] ?? '';
    }

    // Determine if dates are required based on category's review mode
    $dates_required = FALSE;
    $review_mode = 'batch';
    $start_date_required = TRUE; // Start date always required
    $end_date_required = FALSE;
    if ($selected_category && isset($category_modes[$selected_category])) {
      $review_mode = $category_modes[$selected_category];
      // Period mode requires end date, batch mode does not
      $end_date_required = ($review_mode === 'period');
    }

    // Timeline Section (shown/hidden based on category)
    $form['timeline_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Application Period'),
      '#attributes' => ['class' => ['card', 'mb-4']],
      '#prefix' => '<div id="date-fields-wrapper">',
      '#suffix' => '</div>',
    ];

    // Show appropriate message based on mode
    if ($selected_category) {
      if ($review_mode === 'period') {
        $form['timeline_info']['mode_info'] = [
          '#type' => 'markup',
          '#markup' => '<div class="alert alert-info" style="padding: 10px; background: #e3f2fd; border-radius: 4px; margin-bottom: 15px;"><strong>Period Mode:</strong> Start and End dates are required. Applications are accepted during this period only.</div>',
        ];
      }
      else {
        $form['timeline_info']['mode_info'] = [
          '#type' => 'markup',
          '#markup' => '<div class="alert alert-secondary" style="padding: 10px; background: #f8f9fa; border-radius: 4px; margin-bottom: 15px;"><strong>Batch Mode:</strong> Start date is required. Post will be visible from this date. Quarterly batches (e.g., Q1-2025 Jan-Mar) will be auto-generated from the start date. End date is optional.</div>',
        ];
      }
    }
    else {
      $form['timeline_info']['mode_info'] = [
        '#type' => 'markup',
        '#markup' => '<div class="alert alert-warning" style="padding: 10px; background: #fff3cd; border-radius: 4px; margin-bottom: 15px;">Select a category above to see date requirements.</div>',
      ];
    }

    $form['timeline_info']['dates'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row']],
    ];

    $form['timeline_info']['dates']['start_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Start Date'),
      '#description' => $review_mode === 'period' 
        ? $this->t('Required. Applications open from this date.')
        : $this->t('Required. Post visible from this date. Batches generated from this date.'),
      '#required' => TRUE,
      '#default_value' => !empty($post_config['start_date']) ? 
        \Drupal\Core\Datetime\DrupalDateTime::createFromTimestamp($post_config['start_date']) : NULL,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    $form['timeline_info']['dates']['end_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('End Date'),
      '#description' => $end_date_required 
        ? $this->t('Required. Applications close on this date.')
        : $this->t('Optional. If set, applications close on this date.'),
      '#required' => $end_date_required,
      '#default_value' => !empty($post_config['end_date']) ? 
        \Drupal\Core\Datetime\DrupalDateTime::createFromTimestamp($post_config['end_date']) : NULL,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    // Department & Faculty Filters
    $form['filters'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Department & Faculty Filters (Optional)'),
      '#description' => $this->t('Leave empty to show all departments and faculty. Select specific departments/faculty to restrict visibility.'),
      '#attributes' => ['class' => ['card', 'mb-4']],
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Get all departments
    $departments = $this->postConfigService->getAllDepartments();

    $form['filters']['department_filter'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Restrict to Specific Departments'),
      '#description' => $this->t('Only selected departments will see this post. Leave unchecked for all departments.'),
      '#options' => $departments,
      '#default_value' => $post_config['department_filter'] ?? [],
      '#ajax' => [
        'callback' => '::updateFacultyOptions',
        'wrapper' => 'faculty-filter-wrapper',
        'event' => 'change',
      ],
    ];

    // Get selected departments from form state or default value
    $selected_departments = $form_state->getValue('department_filter');
    if (empty($selected_departments)) {
      $selected_departments = $post_config['department_filter'] ?? [];
    }
    // Filter out unchecked values (0)
    $selected_departments = is_array($selected_departments) ? array_filter($selected_departments) : [];

    // Get faculty based on selected departments
    $faculty_options = $this->getFacultyOptions($selected_departments);
    $default_faculty = $post_config['faculty_filter'] ?? [];
    $selected_count = count(array_intersect(array_keys($faculty_options), $default_faculty));

    $form['filters']['faculty_filter_wrapper'] = [
      '#type' => 'container',
      '#prefix' => '<div id="faculty-filter-wrapper">',
      '#suffix' => '</div>',
    ];

    // Show message or faculty list
    if (empty($faculty_options)) {
      $message = empty($selected_departments) 
        ? $this->t('Select departments above to filter faculty, or leave empty to show all faculty on mentor selection.')
        : $this->t('No faculty found in the selected department(s). Please check if faculty users have been assigned to these departments.');
      
      $form['filters']['faculty_filter_wrapper']['no_faculty_message'] = [
        '#type' => 'markup',
        '#markup' => '<div class="faculty-no-results" style="padding: 20px; background: #f8f9fa; border: 1px dashed #dee2e6; border-radius: 8px; text-align: center; color: #6c757d;">
          <span style="font-size: 2rem; display: block; margin-bottom: 10px;">👥</span>
          ' . $message . '
        </div>',
      ];
      
      // Hidden field to preserve empty value
      $form['filters']['faculty_filter_wrapper']['faculty_filter'] = [
        '#type' => 'hidden',
        '#value' => [],
      ];
    }
    else {
      // Search box for filtering faculty
      $form['filters']['faculty_filter_wrapper']['faculty_search'] = [
        '#type' => 'textfield',
        '#attributes' => [
          'placeholder' => $this->t('Search faculty by name...'),
          'class' => ['faculty-search-input'],
          'id' => 'faculty-search-input',
        ],
        '#prefix' => '<div class="faculty-search-wrapper" style="margin-bottom: 15px;">',
        '#suffix' => '</div>',
      ];

      // Selected count display
      $form['filters']['faculty_filter_wrapper']['faculty_count'] = [
        '#type' => 'markup',
        '#markup' => '<div class="faculty-selected-count" id="faculty-selected-count" style="margin-bottom: 10px; padding: 8px 12px; background: #e3f2fd; border-radius: 4px; font-size: 0.9rem;">
          <strong>Selected:</strong> <span id="selected-count-number">' . $selected_count . '</span> of ' . count($faculty_options) . ' faculty
        </div>',
      ];

      // Select all / Deselect all buttons
      $form['filters']['faculty_filter_wrapper']['faculty_actions'] = [
        '#type' => 'markup',
        '#markup' => '<div class="faculty-actions" style="margin-bottom: 15px;">
          <button type="button" class="btn btn-sm btn-outline-primary" id="faculty-select-all" style="margin-right: 10px; padding: 4px 12px; font-size: 0.85rem; cursor: pointer;">Select All Visible</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="faculty-deselect-all" style="padding: 4px 12px; font-size: 0.85rem; cursor: pointer;">Deselect All</button>
        </div>',
      ];

      $form['filters']['faculty_filter_wrapper']['faculty_filter'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Select Faculty'),
        '#title_display' => 'invisible',
        '#options' => $faculty_options,
        '#default_value' => $default_faculty,
        '#attributes' => [
          'class' => ['faculty-checkboxes'],
        ],
        '#prefix' => '<div class="faculty-checkboxes-wrapper" style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 8px; padding: 10px;">',
        '#suffix' => '</div>',
      ];
    }

    $form['filters']['faculty_filter_description'] = [
      '#type' => 'markup', 
      '#markup' => '<div class="description" style="margin-top: 10px; color: #6c757d; font-size: 0.9rem;">Only selected faculty will appear in mentor selection. Leave empty for all faculty.</div>',
    ];

    // Advanced Settings
    $form['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced Settings'),
      '#open' => TRUE,
    ];

    $form['advanced']['status'] = [
      '#type' => 'radios',
      '#title' => $this->t('Status'),
      '#description' => $this->t('Active posts are visible to candidates. Inactive posts are hidden.'),
      '#options' => [
        'active' => $this->t('Active - Visible to candidates'),
        'inactive' => $this->t('Inactive - Hidden from candidates'),
      ],
      '#default_value' => $post_config['status'] ?? 'active',
      '#required' => TRUE,
    ];

    // Webform Selection - After dates
    $webform_options = $this->getFilteredWebforms('pdf');

    if (empty($webform_options)) {
      $form['timeline_info']['no_webforms_message'] = [
        '#type' => 'markup',
        '#markup' => '<div class="webform-no-results" style="padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; color: #856404; margin-top: 15px;">
          <span style="font-size: 1.2rem; margin-right: 8px;">⚠️</span>' . $this->t('No PDF Forms configured. Go to Webform Settings → AVT Opportunity Settings and set Form Type to "PDF Form".') . '
        </div>',
      ];
      
      $form['timeline_info']['webform_id'] = [
        '#type' => 'hidden',
        '#value' => '',
      ];
    }
    else {
      $form['timeline_info']['webform_id'] = [
        '#type' => 'select',
        '#title' => $this->t('Associated Application Form'),
        '#description' => $this->t('Select the PDF application form for this post.'),
        '#options' => $webform_options,
        '#default_value' => $post_config['webform_id'] ?? '',
        '#required' => TRUE,
        '#empty_option' => $this->t('- Select Form -'),
      ];
    }

    // Hidden field for post ID
    if ($post_id) {
      $form['post_id'] = [
        '#type' => 'hidden',
        '#value' => $post_id,
      ];
    }

    // Actions
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $post_id ? $this->t('Update Post Configuration') : $this->t('Create Post Configuration'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary']],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('avt_opportunity.post_config_list'),
      '#attributes' => ['class' => ['btn', 'btn-secondary', 'ml-2']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Skip validation during AJAX callbacks
    if ($form_state->getTriggeringElement() && isset($form_state->getTriggeringElement()['#ajax'])) {
      return;
    }

    // Validate dates based on category's review mode
    $start_date = $form_state->getValue('start_date');
    $end_date = $form_state->getValue('end_date');
    $category_tid = $form_state->getValue('category_tid');
    
    // Start date is always required for both modes
    if (empty($start_date)) {
      $form_state->setErrorByName('start_date', $this->t('Start date is required.'));
    }
    
    // Determine if end date is required based on category's review mode
    $end_date_required = FALSE;
    if ($category_tid) {
      $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($category_tid);
      if ($term && $term->hasField('field_review_mode') && !$term->get('field_review_mode')->isEmpty()) {
        $review_mode = $term->get('field_review_mode')->value;
        // Period mode requires end date
        $end_date_required = ($review_mode === 'period');
      }
    }

    if ($end_date_required && empty($end_date)) {
      $form_state->setErrorByName('end_date', $this->t('End date is required for period-based opportunities.'));
    }

    if ($start_date && $end_date) {
      // Handle both DrupalDateTime objects and array values
      $start_timestamp = $start_date instanceof \Drupal\Core\Datetime\DrupalDateTime 
        ? $start_date->getTimestamp() 
        : (is_array($start_date) && isset($start_date['object']) ? $start_date['object']->getTimestamp() : 0);
      $end_timestamp = $end_date instanceof \Drupal\Core\Datetime\DrupalDateTime 
        ? $end_date->getTimestamp() 
        : (is_array($end_date) && isset($end_date['object']) ? $end_date['object']->getTimestamp() : 0);

      if ($start_timestamp && $end_timestamp && $end_timestamp <= $start_timestamp) {
        $form_state->setErrorByName('end_date', $this->t('End date must be after start date.'));
      }
    }

    // Generate post code if empty (based on category and quarter)
    if (empty($form_state->getValue('post_code')) && empty($form_state->getValue('post_id'))) {
      $category_tid = $form_state->getValue('category_tid');
      if ($category_tid) {
        // Auto-generate batch name and post code
        $batch_name = $this->generateBatchName($start_date);
        $generated_code = $this->postConfigService->generatePostCode($batch_name);
        $form_state->setValue('post_code', $generated_code);
        $form_state->setValue('batch_name', $batch_name);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Get start and end dates, handling both DrupalDateTime objects and array values
    $start_date = $form_state->getValue('start_date');
    $end_date = $form_state->getValue('end_date');
    
    $start_timestamp = NULL;
    $end_timestamp = NULL;
    
    if ($start_date) {
      if ($start_date instanceof \Drupal\Core\Datetime\DrupalDateTime) {
        $start_timestamp = $start_date->getTimestamp();
      }
      elseif (is_array($start_date) && isset($start_date['object'])) {
        $start_timestamp = $start_date['object']->getTimestamp();
      }
    }
    
    if ($end_date) {
      if ($end_date instanceof \Drupal\Core\Datetime\DrupalDateTime) {
        $end_timestamp = $end_date->getTimestamp();
      }
      elseif (is_array($end_date) && isset($end_date['object'])) {
        $end_timestamp = $end_date['object']->getTimestamp();
      }
    }

    // Auto-generate batch name based on start date or current date
    $batch_name = $form_state->getValue('batch_name');
    if (empty($batch_name)) {
      $batch_name = $this->generateBatchName($start_date);
    }

    // Prepare data
    $data = [
      'post_title' => $form_state->getValue('post_title'),
      'batch_name' => $batch_name,
      'start_date' => $start_timestamp,
      'end_date' => $end_timestamp,
      'status' => $form_state->getValue('status'),
      'webform_id' => $form_state->getValue('webform_id') ?: NULL,
      'category_tid' => $form_state->getValue('category_tid') ?: NULL,
    ];

    // Derive post_mode from category.
    // Note: post_type is ALWAYS 'pdf' - Post system is only for PDF Forms.
    // General Forms don't use the post system, only Reference Approval.
    $post_mode = 'batch';
    $post_type = 'pdf'; // Always PDF - post system is PDF only
    if ($data['category_tid']) {
      $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($data['category_tid']);
      if ($term && $term->hasField('field_review_mode') && !$term->get('field_review_mode')->isEmpty()) {
        $post_mode = $term->get('field_review_mode')->value ?: 'batch';
      }
    }
    $data['post_mode'] = $post_mode;
    $data['post_type'] = $post_type;

    // Handle filters
    $department_filter = array_filter($form_state->getValue('department_filter'));
    $faculty_filter = $form_state->getValue('faculty_filter');

    if (!empty($department_filter)) {
      $data['department_filter'] = array_values($department_filter);
    }

    // Handle faculty filter (from checkboxes, filter out unchecked values)
    $faculty_filter = $form_state->getValue('faculty_filter');
    if (is_array($faculty_filter)) {
      $faculty_filter = array_filter($faculty_filter);
    }

    if (!empty($faculty_filter)) {
      $data['faculty_filter'] = array_values($faculty_filter);
    }

    // Add post code and ID if editing
    if ($post_id = $form_state->getValue('post_id')) {
      $data['id'] = $post_id;
      $post_config = $this->postConfigService->getPostConfig($post_id);
      $data['post_code'] = $post_config['post_code'];
    }
    else {
      $data['post_code'] = $form_state->getValue('post_code');
    }

    // Save
    try {
      $id = $this->postConfigService->savePostConfig($data);

      if ($post_id) {
        $this->messenger()->addStatus($this->t('Post configuration updated successfully.'));
      }
      else {
        $this->messenger()->addStatus($this->t('Post configuration created successfully with code: @code', [
          '@code' => $data['post_code'],
        ]));
      }

      // Redirect to listing
      $form_state->setRedirect('avt_opportunity.post_config_list');
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error saving post configuration: @message', [
        '@message' => $e->getMessage(),
      ]));
    }
  }

  /**
   * AJAX callback to update faculty options based on selected departments.
   */
  public function updateFacultyOptions(array &$form, FormStateInterface $form_state) {
    return $form['filters']['faculty_filter_wrapper'];
  }

  /**
   * Get faculty options filtered by departments.
   *
   * @param array $selected_departments
   *   Array of selected department term IDs.
   *
   * @return array
   *   Array of faculty options.
   */
  protected function getFacultyOptions(array $selected_departments = []) {
    $faculty_query = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', 'faculty')
      ->accessCheck(FALSE);
    
    // If departments are selected, filter faculty by those departments
    if (!empty($selected_departments)) {
      $faculty_query->condition('field_department', $selected_departments, 'IN');
    }
    
    $faculty_uids = $faculty_query->execute();
    
    $faculty_options = [];
    if (!empty($faculty_uids)) {
      $faculty_users = \Drupal\user\Entity\User::loadMultiple($faculty_uids);
      foreach ($faculty_users as $user) {
        // Get department if available
        $dept_name = '';
        if ($user->hasField('field_department') && !$user->get('field_department')->isEmpty()) {
          $dept_term = $user->get('field_department')->entity;
          if ($dept_term) {
            $dept_name = ' (' . $dept_term->getName() . ')';
          }
        }
        $faculty_options[$user->id()] = $user->getDisplayName() . $dept_name;
      }
    }
    
    return $faculty_options;
  }

  /**
   * Get webforms filtered by form type.
   *
   * @param string|null $form_type
   *   The form type to filter by ('pdf' or 'other'), or NULL for all forms.
   *
   * @return array
   *   Array of webform options.
   */
  protected function getFilteredWebforms($form_type = NULL) {
    $webforms = \Drupal::entityTypeManager()
      ->getStorage('webform')
      ->loadMultiple();
    
    $options = [];
    
    foreach ($webforms as $webform) {
      $avt_settings = $webform->getThirdPartySetting('avt_opportunity', 'settings', []);
      // Default to 'other' if not set
      $webform_type = $avt_settings['form_type'] ?? 'other';
      
      // If form type filter is provided, only include matching forms
      if ($form_type !== NULL && $webform_type !== $form_type) {
        continue;
      }
      
      // Only include forms when form_type filter is specified
      if ($form_type !== NULL) {
        $options[$webform->id()] = $webform->label();
      }
    }
    
    return $options;
  }

  /**
   * AJAX callback to update date fields based on selected category.
   */
  public function updateDateFields(array &$form, FormStateInterface $form_state) {
    return $form['timeline_info'];
  }

  /**
   * Generate batch name based on date.
   *
   * @param mixed $date
   *   The date value (DrupalDateTime, array, or NULL).
   *
   * @return string
   *   Generated batch name (e.g., "Q1-2025 Jan-Mar").
   */
  protected function generateBatchName($date = NULL) {
    $timestamp = NULL;
    
    if ($date) {
      if ($date instanceof \Drupal\Core\Datetime\DrupalDateTime) {
        $timestamp = $date->getTimestamp();
      }
      elseif (is_array($date) && isset($date['object'])) {
        $timestamp = $date['object']->getTimestamp();
      }
    }
    
    // Use current time if no date provided
    if (!$timestamp) {
      $timestamp = time();
    }
    
    $year = date('Y', $timestamp);
    $month = (int) date('n', $timestamp);
    
    // Determine quarter
    if ($month >= 1 && $month <= 3) {
      $quarter = 'Q1';
      $months = 'Jan-Mar';
    }
    elseif ($month >= 4 && $month <= 6) {
      $quarter = 'Q2';
      $months = 'Apr-Jun';
    }
    elseif ($month >= 7 && $month <= 9) {
      $quarter = 'Q3';
      $months = 'Jul-Sep';
    }
    else {
      $quarter = 'Q4';
      $months = 'Oct-Dec';
    }
    
    return "{$quarter}-{$year} {$months}";
  }

}
