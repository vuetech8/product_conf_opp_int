<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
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
      '#description' => $this->t('Format: YYYY-YY (e.g., "2025-26") (For filter the topics to display in front page)'),
      '#required' => TRUE,
      '#default_value' => $period['academic_year'] ?? '',
      '#maxlength' => 20,
      '#pattern' => '\d{4}-\d{2}',
      '#attributes' => ['class' => ['form-control'], 'placeholder' => '2025-26'],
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
    if (!preg_match('/^\d{4}-\d{2}$/', $academic_year)) {
      $form_state->setErrorByName('academic_year', $this->t('Internship year must be in format YYYY-YY (e.g., 2025-26)'));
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

    // Redirect to periods list
    $form_state->setRedirect('avt_internship.topic_management_hub');
  }

}
