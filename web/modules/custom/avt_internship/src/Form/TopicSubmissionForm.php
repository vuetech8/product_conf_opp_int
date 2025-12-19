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
      $internship_title = $period['program_name'];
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

    $form['project_details']['wrapper']['card']['body']['students_row']['students_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['project_details']['wrapper']['card']['body']['students_row']['students_col']['students_required'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Students Required'),
      '#required' => TRUE,
      '#min' => 1,
      '#max' => 10,
      '#default_value' => 1,
      '#description' => $this->t('How many students can work on this topic (1-10)'),
      '#attributes' => ['class' => ['form-control']],
    ];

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

    // Check if submission period is active
    $config = $this->configFactory->get('avt_internship.topic_settings');
    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');
    $now = time();

    if ($period_start && $period_end) {
      $start_timestamp = strtotime($period_start);
      $end_timestamp = strtotime($period_end);

      if ($now < $start_timestamp || $now > $end_timestamp) {
        $form_state->setErrorByName('', $this->t('Topic submission period is not currently active.'));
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
