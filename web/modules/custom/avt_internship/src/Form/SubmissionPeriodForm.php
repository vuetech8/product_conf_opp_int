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

    $form['#prefix'] = '<div class="period-form-container">';
    $form['#suffix'] = '</div>';

    // Form title
    $form['title'] = [
      '#markup' => '<h2>' . ($period ? '✏️ Edit Submission Period' : '➕ Create New Submission Period') . '</h2>',
    ];

    // Internship Title
    $form['internship_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Internship Program Title'),
      '#description' => $this->t('e.g., "Summer Internship", "Year-Round Internship Project", "National Scheme Interns"'),
      '#required' => TRUE,
      '#default_value' => $period['internship_title'] ?? '',
      '#maxlength' => 255,
    ];

    // Academic Year
    $form['academic_year'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Academic Year'),
      '#description' => $this->t('Format: YYYY-YY (e.g., "2025-26")'),
      '#required' => TRUE,
      '#default_value' => $period['academic_year'] ?? '',
      '#maxlength' => 20,
      '#pattern' => '\d{4}-\d{2}',
    ];

    // Submission Start Date/Time
    $form['submission_start'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Submission Period Start'),
      '#description' => $this->t('When faculty can begin submitting topics'),
      '#required' => TRUE,
      '#default_value' => $period ? new \Drupal\Core\Datetime\DrupalDateTime($period['submission_start']) : NULL,
    ];

    // Submission End Date/Time
    $form['submission_end'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Submission Period End'),
      '#description' => $this->t('When submissions automatically close'),
      '#required' => TRUE,
      '#default_value' => $period ? new \Drupal\Core\Datetime\DrupalDateTime($period['submission_end']) : NULL,
    ];

    // Status
    $form['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Period Status'),
      '#description' => $this->t('Set to "Open" to allow faculty submissions'),
      '#options' => [
        'draft' => $this->t('Draft (Not visible)'),
        'open' => $this->t('Open (Accepting submissions)'),
        'closed' => $this->t('Closed (No new submissions)'),
      ],
      '#required' => TRUE,
      '#default_value' => $period['status'] ?? 'draft',
    ];

    // Description
    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description (Optional)'),
      '#description' => $this->t('Additional notes or instructions for this submission period'),
      '#default_value' => $period['description'] ?? '',
      '#rows' => 4,
    ];

    // Actions
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $period ? $this->t('Update Period') : $this->t('Create Period'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('avt_internship.submission_periods'),
      '#attributes' => ['class' => ['button']],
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
      $form_state->setErrorByName('academic_year', $this->t('Academic year must be in format YYYY-YY (e.g., 2025-26)'));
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
      'status' => $form_state->getValue('status'),
      'description' => $form_state->getValue('description'),
    ];

    if ($this->periodId) {
      // Update existing period
      $this->database->update('avt_internship_submission_periods')
        ->fields($values)
        ->condition('period_id', $this->periodId)
        ->execute();
      
      $this->messenger()->addStatus($this->t('Submission period updated successfully.'));
    }
    else {
      // Create new period
      $values['created_by'] = \Drupal::currentUser()->id();
      
      $this->database->insert('avt_internship_submission_periods')
        ->fields($values)
        ->execute();
      
      $this->messenger()->addStatus($this->t('New submission period created successfully.'));
    }

    // Redirect to periods list
    $form_state->setRedirect('avt_internship.submission_periods');
  }

}
