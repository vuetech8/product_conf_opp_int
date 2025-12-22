<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for creating/editing post applying configurations.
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

    // Batch Information
    $form['batch_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Batch & Timeline'),
      '#attributes' => ['class' => ['card', 'mb-4']],
    ];

    $form['batch_info']['batch_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Batch Name'),
      '#description' => $this->t('Identifier for this batch (e.g., Jan-Mar 2025, Q1-2025, Spring-2025)'),
      '#required' => TRUE,
      '#default_value' => $post_config['batch_name'] ?? '',
      '#maxlength' => 100,
    ];

    $form['batch_info']['dates'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row']],
    ];

    $form['batch_info']['dates']['start_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Start Date'),
      '#description' => $this->t('Applications open from this date'),
      '#required' => TRUE,
      '#default_value' => !empty($post_config['start_date']) ? 
        \Drupal\Core\Datetime\DrupalDateTime::createFromTimestamp($post_config['start_date']) : NULL,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    $form['batch_info']['dates']['end_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('End Date'),
      '#description' => $this->t('Applications close on this date'),
      '#required' => TRUE,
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
    ];

    // Get all faculty
    $faculty_query = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', 'faculty')
      ->accessCheck(FALSE);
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

    $form['filters']['faculty_filter'] = [
      '#type' => 'select',
      '#title' => $this->t('Restrict to Specific Faculty'),
      '#description' => $this->t('Only selected faculty will appear in mentor selection. Leave empty for all faculty.'),
      '#options' => $faculty_options,
      '#default_value' => $post_config['faculty_filter'] ?? [],
      '#multiple' => TRUE,
      '#size' => 10,
    ];

    // Advanced Settings
    $form['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced Settings'),
      '#open' => FALSE,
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

    // Get all webforms
    $webforms = \Drupal::entityTypeManager()
      ->getStorage('webform')
      ->loadMultiple();
    
    $webform_options = ['' => $this->t('- None -')];
    foreach ($webforms as $webform) {
      $webform_options[$webform->id()] = $webform->label();
    }

    $form['advanced']['webform_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Associated Webform'),
      '#description' => $this->t('Link this post configuration to a specific webform (optional).'),
      '#options' => $webform_options,
      '#default_value' => $post_config['webform_id'] ?? '',
    ];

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
    // Validate dates
    $start_date = $form_state->getValue('start_date');
    $end_date = $form_state->getValue('end_date');

    if ($start_date && $end_date) {
      $start_timestamp = $start_date->getTimestamp();
      $end_timestamp = $end_date->getTimestamp();

      if ($end_timestamp <= $start_timestamp) {
        $form_state->setErrorByName('end_date', $this->t('End date must be after start date.'));
      }
    }

    // Generate post code if empty
    if (empty($form_state->getValue('post_code')) && empty($form_state->getValue('post_id'))) {
      $batch_name = $form_state->getValue('batch_name');
      
      if ($batch_name) {
        $generated_code = $this->postConfigService->generatePostCode($batch_name);
        $form_state->setValue('post_code', $generated_code);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Prepare data
    $data = [
      'post_title' => $form_state->getValue('post_title'),
      'batch_name' => $form_state->getValue('batch_name'),
      'start_date' => $form_state->getValue('start_date')->getTimestamp(),
      'end_date' => $form_state->getValue('end_date')->getTimestamp(),
      'status' => $form_state->getValue('status'),
      'webform_id' => $form_state->getValue('webform_id') ?: NULL,
    ];

    // Handle filters
    $department_filter = array_filter($form_state->getValue('department_filter'));
    $faculty_filter = $form_state->getValue('faculty_filter');

    if (!empty($department_filter)) {
      $data['department_filter'] = array_values($department_filter);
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

}
