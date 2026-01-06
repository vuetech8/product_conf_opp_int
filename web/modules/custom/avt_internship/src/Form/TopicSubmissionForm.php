<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Faculty Topic Submission Form - saves to custom table.
 */
class TopicSubmissionForm extends FormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The topic code generator service.
   *
   * @var \Drupal\avt_internship\Service\TopicCodeGenerator
   */
  protected $topicCodeGenerator;

  /**
   * Constructs a TopicSubmissionForm object.
   */
  public function __construct(
    Connection $database,
    ConfigFactoryInterface $config_factory,
    AccountProxyInterface $current_user,
    EntityTypeManagerInterface $entity_type_manager
  ) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->topicCodeGenerator = \Drupal::service('avt_internship.topic_code_generator');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('config.factory'),
      $container->get('current_user'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_topic_submission_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $period = NULL) {
    // Use provided period or fallback to config
    if ($period) {
      $current_year = $period['academic_year'];
      // Support both 'program_name' (legacy) and 'internship_title' (current DB column)
      $internship_title = $period['internship_title'] ?? $period['program_name'] ?? 'Internship Program';
      $period_id = $period['period_id'];
    }
    else {
      $config = $this->configFactory->get('avt_internship.topic_settings');
      $current_year = $config->get('current_academic_year') ?: date('Y') . '-' . (date('Y') + 1);
      $internship_title = $config->get('internship_title') ?: 'Summer Internship';
      $period_id = NULL;
    }

    $form['#attributes']['class'][] = 'topic-submission-form';
    
    // Add container wrapper for form fields matching the header width
    $form['#prefix'] = '<div class="container-fluid" style="max-width: 100%; padding: 0;">';
    $form['#suffix'] = '</div>';

    // Basic Information
    $form['basic_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'mb-4']],
    ];

    $form['basic_info']['wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-12']],
    ];

    $form['basic_info']['wrapper']['card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'shadow-sm']],
    ];

    $form['basic_info']['wrapper']['card']['header'] = [
      '#markup' => '<div class="card-header bg-light">
        <h4 class="mb-0"><i class="fas fa-id-card"></i> Basic Information</h4>
      </div>',
    ];

    $form['basic_info']['wrapper']['card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    $form['basic_info']['wrapper']['card']['body']['internship_title_display'] = [
      '#markup' => '<div class="alert alert-success mb-3">
        <strong><i class="fas fa-calendar-alt"></i> Program:</strong> ' . $internship_title . ' for ' . $current_year . '
      </div>',
    ];

    // Row for Topic Title and Topic Code
    $form['basic_info']['wrapper']['card']['body']['title_code_row'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row']],
    ];

    // Topic Title - Left column
    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_title_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_title_col']['topic_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Topic Title'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Short, descriptive title for the internship topic'),
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'e.g., Machine Learning for Satellite Image Analysis'],
    ];

    // Load user's department and generate topic code
    $user = $this->entityTypeManager->getStorage('user')->load($this->currentUser->id());
    $user_dept_tid = NULL;
    if ($user->hasField('field_department') && !$user->get('field_department')->isEmpty()) {
      $user_dept_tid = $user->get('field_department')->target_id;
    }

    // Auto-generate topic code
    $generated_code = $this->topicCodeGenerator->generateTopicCode($this->currentUser->id(), $period_id);

    // Topic Code - Right column (Read-only, auto-generated)
    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_code_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_code_col']['topic_code_display'] = [
      '#markup' => '<div class="form-group">
        <label><strong>Topic Code</strong> <span class="text-danger">*</span></label>
        <div class="alert alert-info d-flex align-items-center mb-0" style="padding: 0.75rem;">
          <div class="me-3" style="font-size: 1.5em;">🔖</div>
          <div>
            <div><strong>Auto-Generated Code:</strong> <code style="font-size: 1.1em; background: #fff; padding: 2px 8px; border-radius: 3px;">' . htmlspecialchars($generated_code) . '</code></div>
            <small class="text-muted">This unique code is automatically generated based on your department</small>
          </div>
        </div>
      </div>',
    ];

    // Hidden field to store the generated code
    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_code_col']['topic_code'] = [
      '#type' => 'hidden',
      '#value' => $generated_code,
    ];

    // If no department set, show info message
    if (empty($user_dept_tid)) {
      $form['basic_info']['wrapper']['card']['body']['dept_info'] = [
        '#markup' => '<div class="alert alert-info">
          <i class="fas fa-info-circle"></i> Your profile does not have a department assigned. The Dean SA will assign the department during review.
        </div>',
      ];
    }

    $form['basic_info']['wrapper']['card']['body']['department'] = [
      '#type' => 'hidden',
      '#value' => $user_dept_tid ?: '',
    ];

    // Project Details
    $form['project_details'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'mb-4']],
    ];

    $form['project_details']['wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-12']],
    ];

    $form['project_details']['wrapper']['card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'shadow-sm']],
    ];

    $form['project_details']['wrapper']['card']['header'] = [
      '#markup' => '<div class="card-header bg-light">
        <h4 class="mb-0"><i class="fas fa-align-left"></i> Project Description</h4>
      </div>',
    ];

    $form['project_details']['wrapper']['card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    // Row for Project Description and Eligibility Criteria
    $form['project_details']['wrapper']['card']['body']['desc_row'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row']],
    ];

    // Project Description - Left column
    $form['project_details']['wrapper']['card']['body']['desc_row']['desc_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['project_details']['wrapper']['card']['body']['desc_row']['desc_col']['project_description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Project Description'),
      '#required' => TRUE,
      '#rows' => 8,
      '#description' => $this->t('Detailed description of the internship project, objectives, and expected outcomes'),
      '#attributes' => ['class' => ['form-control']],
    ];

    // Eligibility Criteria - Right column
    $form['project_details']['wrapper']['card']['body']['desc_row']['criteria_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['project_details']['wrapper']['card']['body']['desc_row']['criteria_col']['eligibility_criteria'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Eligibility Criteria'),
      '#required' => TRUE,
      '#rows' => 8,
      '#description' => $this->t('Required skills, qualifications, or prerequisites for students'),
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'e.g., Basic programming knowledge, familiarity with Python'],
    ];

    // Students Required field
    $form['project_details']['wrapper']['card']['body']['students_row'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'mt-3']],
    ];
    
    // Get capacity information for validation
    $current_user_id = $this->currentUser->id();
    $user = $this->entityTypeManager->getStorage('user')->load($current_user_id);
    $capacity_config = $this->configFactory->get('avt_internship.settings');
    $max_students_per_faculty = $capacity_config->get('max_students_per_faculty') ?: 6;
    $current_student_count = $user->hasField('field_current_student_under_me') ? $user->get('field_current_student_under_me')->value : NULL;
    
    // Calculate available slots
    $available_slots = 0;
    if ($current_student_count !== NULL && $current_student_count !== '') {
      $available_slots = max(0, $max_students_per_faculty - (int)$current_student_count);
    } else {
      $available_slots = 0;
    }
    
    // Store capacity info for validation
    $form_state->set('available_slots', $available_slots);
    $form_state->set('max_students_per_faculty', $max_students_per_faculty);
    $form_state->set('current_student_count', $current_student_count);

    $form['project_details']['wrapper']['card']['body']['students_row']['students_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $students_max = ($available_slots > 0) ? min($available_slots, 10) : 0;
    $students_description = ($available_slots > 0) 
      ? $this->t('How many students can work on this topic (Maximum: @max based on your available capacity)', ['@max' => $students_max])
      : $this->t('You have no available capacity to accept new students');

    $form['project_details']['wrapper']['card']['body']['students_row']['students_col']['students_required'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Students Required'),
      '#required' => TRUE,
      '#min' => ($available_slots > 0) ? 1 : 0,
      '#max' => $students_max,
      '#default_value' => ($available_slots > 0) ? 1 : 0,
      '#description' => $students_description,
      '#attributes' => [
        'class' => ['form-control'],
        'data-available-slots' => $available_slots,
        'oninvalid' => "this.setCustomValidity('You can only accept up to " . $students_max . " student(s) based on your available capacity. You currently have " . ($current_student_count ?: 0) . "/" . $max_students_per_faculty . " students.')",
        'oninput' => "this.setCustomValidity('')",
      ],
      '#disabled' => ($available_slots == 0),
    ];
    
    // Add capacity info message below the field
    $capacity_info_message = '';
    if ($current_student_count !== NULL && $current_student_count !== '') {
      if ($available_slots == 0) {
        $capacity_info_message = '<div class="alert alert-danger mt-2 mb-0">
          <i class="fas fa-exclamation-triangle"></i> <strong>No Capacity Available:</strong> 
          You currently have ' . $current_student_count . ' students (maximum allowed: ' . $max_students_per_faculty . '). 
          You cannot create new topics until you have available capacity. 
          Please update your current student count on the dashboard if this is incorrect.
        </div>';
      } elseif ($available_slots > 0) {
        $capacity_info_message = '<div class="alert alert-info mt-2 mb-0">
          <i class="fas fa-info-circle"></i> <strong>Available Capacity:</strong> 
          You can accept up to <strong>' . $available_slots . ' student(s)</strong> for new topics. 
          (Current: ' . $current_student_count . '/' . $max_students_per_faculty . ')
        </div>';
      }
    } else {
      $capacity_info_message = '<div class="alert alert-warning mt-2 mb-0">
        <i class="fas fa-exclamation-triangle"></i> <strong>Student Count Not Set:</strong> 
        Please update your current student count on the faculty dashboard before creating topics.
      </div>';
    }
    
    if (!empty($capacity_info_message)) {
      $form['project_details']['wrapper']['card']['body']['students_row']['students_col']['capacity_info'] = [
        '#markup' => $capacity_info_message,
      ];
    }

    // Hidden fields
    $form['academic_year'] = [
      '#type' => 'hidden',
      '#value' => $current_year,
    ];

    $form['internship_title'] = [
      '#type' => 'hidden',
      '#value' => $internship_title,
    ];
    
    $form['period_id'] = [
      '#type' => 'hidden',
      '#value' => $period_id,
    ];

    // Actions
    $form['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'mt-4']],
    ];

    $form['actions']['wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-12']],
    ];

    $form['actions']['wrapper']['buttons'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['d-flex', 'justify-content-center', 'gap-3', 'mb-4']],
    ];

    $form['actions']['wrapper']['buttons']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Topic for Review'),
      '#attributes' => ['class' => ['btn', 'btn-success', 'btn-lg', 'px-5']],
      '#prefix' => '<i class="fas fa-paper-plane"></i> ',
      '#disabled' => ($available_slots == 0),
    ];

    $form['actions']['wrapper']['buttons']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('avt_internship.faculty_topics_management'),
      '#attributes' => ['class' => ['btn', 'btn-outline-secondary', 'btn-lg', 'px-5']],
    ];

    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    
    // Validate capacity
    $available_slots = $form_state->get('available_slots');
    $max_students_per_faculty = $form_state->get('max_students_per_faculty');
    $current_student_count = $form_state->get('current_student_count');
    $students_required = (int)$form_state->getValue('students_required');
    
    // Check if faculty has set their current student count
    if ($current_student_count === NULL || $current_student_count === '') {
      $form_state->setErrorByName('students_required', $this->t('Please update your current student count on the faculty dashboard before creating topics.'));
      return;
    }
    
    // Check if faculty has available capacity
    if ($available_slots == 0) {
      $form_state->setErrorByName('students_required', $this->t('You have reached your maximum capacity (@current/@max students). Please update your current student count on the dashboard if this is incorrect, or wait until you have available slots.', [
        '@current' => $current_student_count,
        '@max' => $max_students_per_faculty,
      ]));
      return;
    }
    
    // Check if requested students exceeds available capacity
    if ($students_required > $available_slots) {
      $form_state->setErrorByName('students_required', $this->t('You can only accept up to @available student(s) based on your current capacity (@current/@max). Please reduce the number of students required or update your current student count if incorrect.', [
        '@available' => $available_slots,
        '@current' => $current_student_count,
        '@max' => $max_students_per_faculty,
      ]));
      return;
    }
    
    // Check if students_required is at least 1
    if ($students_required < 1) {
      $form_state->setErrorByName('students_required', $this->t('Number of students required must be at least 1.'));
      return;
    }

    // Check if submission period is active using the actual period data from database
    $period_id = $form_state->getValue('period_id');
    $now = time();
    
    if ($period_id) {
      // Fetch period data from database
      $period = $this->database->select('avt_internship_submission_periods', 'p')
        ->fields('p', ['submission_start', 'submission_end'])
        ->condition('period_id', $period_id)
        ->execute()
        ->fetchAssoc();
      
      if ($period) {
        $start_timestamp = strtotime($period['submission_start']);
        $end_timestamp = strtotime($period['submission_end']);
        
        if ($now < $start_timestamp || $now > $end_timestamp) {
          $form_state->setErrorByName('', $this->t('Topic submission period is not currently active.'));
        }
      }
    }
    else {
      // Fallback to config-based validation if no period_id (legacy support)
      $config = $this->configFactory->get('avt_internship.topic_settings');
      $period_start = $config->get('period_start');
      $period_end = $config->get('period_end');

      if ($period_start && $period_end) {
        $start_timestamp = strtotime($period_start);
        $end_timestamp = strtotime($period_end);

        if ($now < $start_timestamp || $now > $end_timestamp) {
          $form_state->setErrorByName('', $this->t('Topic submission period is not currently active.'));
        }
      }
    }
    
    // Validate and potentially auto-increment topic code if it exists
    $topic_code = $form_state->getValue('topic_code');
    $period_id = $form_state->getValue('period_id');
    $academic_year = $form_state->getValue('academic_year');
    
    if ($period_id && $this->topicCodeGenerator->topicCodeExists($topic_code, $period_id)) {
      // Code exists, regenerate with next available number
      $faculty_uid = $this->currentUser->id();
      $new_code = $this->topicCodeGenerator->generateTopicCode($faculty_uid, $period_id);
      
      // Update the form state with new code
      $form_state->setValue('topic_code', $new_code);
      
      // Inform the user
      $this->messenger()->addWarning($this->t('Topic code @old was already in use. Auto-generated new code: @new', [
        '@old' => $topic_code,
        '@new' => $new_code,
      ]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $faculty_uid = $this->currentUser->id();
    $academic_year = $values['academic_year'];
    $department_tid = $values['department'];
    $topic_code = $values['topic_code'];

    // Get internship_id from config (for future use with multiple internship cycles)
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $internship_id = $config->get('internship_id') ?: NULL;

    // Insert into custom table
    try {
      // Prepare fields - set department_tid to NULL if empty
      $fields = [
        'faculty_uid' => $faculty_uid,
        'period_id' => $values['period_id'],
        'internship_id' => $internship_id,
        'academic_year' => $academic_year,
        'internship_title' => $values['internship_title'],
        'topic_title' => $values['topic_title'],
        'topic_code' => $topic_code,
        'department_tid' => !empty($department_tid) ? $department_tid : NULL,
        'project_description' => $values['project_description'],
        'eligibility_criteria' => $values['eligibility_criteria'],
        'students_required' => $values['students_required'] ?: 1,
        'status' => 'pending',
        'created_at' => time(),
      ];

      $submission_id = $this->database->insert('avt_internship_topic_submissions')
        ->fields($fields)
        ->execute();

      $this->messenger()->addStatus($this->t('Your topic submission has been received! Topic Code: <strong>@code</strong>', [
        '@code' => $topic_code,
      ]));

      // Redirect to topics management page
      $form_state->setRedirect('avt_internship.faculty_topics_management');
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Topic submission error: @error', ['@error' => $e->getMessage()]);
      $this->messenger()->addError($this->t('An error occurred while submitting your topic. Please try again or contact support.'));
    }
  }




}
