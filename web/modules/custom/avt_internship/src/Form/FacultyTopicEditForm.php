<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for faculty to edit their topic submissions.
 */
class FacultyTopicEditForm extends FormBase {

  /**
   * The database connection.
   */
  protected $database;

  /**
   * The entity type manager.
   */
  protected $entityTypeManager;

  /**
   * The submission being edited.
   */
  protected $submission;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new static();
    $instance->database = $container->get('database');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'faculty_topic_edit_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $submission = NULL) {
    $this->submission = $submission;

    $form['#attributes']['class'][] = 'topic-submission-form';
    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $form['#prefix'] = '<div class="container-fluid" style="max-width: 100%; padding: 0;">';
    $form['#suffix'] = '</div>';

    $form['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>✏️ Edit Topic Submission</h1>
          <p>Update your topic submission details</p>
        </div>
      </div>',
    ];

    $form['back'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/periods/' . $submission->period_id . '/topics" class="btn btn-sm btn-secondary">← Back to My Topics</a>
      </div>',
    ];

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
      '#default_value' => $submission->topic_title,
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Short, descriptive title for the internship topic'),
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'e.g., Machine Learning for Satellite Image Analysis'],
    ];

    // Topic Code - Right column
    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_code_col'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['basic_info']['wrapper']['card']['body']['title_code_row']['topic_code_col']['topic_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Topic Code'),
      '#default_value' => $submission->topic_code,
      '#required' => TRUE,
      '#maxlength' => 50,
      '#description' => $this->t('Topic code cannot be changed'),
      '#attributes' => ['class' => ['form-control', 'bg-light'], 'readonly' => 'readonly', 'style' => 'background-color: #e9ecef !important;'],
    ];

    // Department (hidden - from faculty profile)
    $form['basic_info']['wrapper']['card']['body']['department'] = [
      '#type' => 'hidden',
      '#value' => $submission->department_tid ?: '',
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
      '#default_value' => $submission->project_description ?? '',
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
      '#default_value' => $submission->eligibility_criteria ?? '',
      '#required' => TRUE,
      '#rows' => 8,
      '#description' => $this->t('Required skills, qualifications, or prerequisites for students'),
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'e.g., Basic programming knowledge, familiarity with Python'],
    ];

    // Show review feedback if rejected
    if ($submission->status === 'rejected' && !empty($submission->review_comments)) {
      $form['review_feedback'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['row', 'mb-4']],
      ];
      
      $form['review_feedback']['wrapper'] = [
        '#markup' => '<div class="col-12">
          <div class="alert alert-danger">
            <h5><i class="fas fa-exclamation-circle"></i> Previous Review Comments:</h5>
            <p>' . nl2br(htmlspecialchars($submission->review_comments)) . '</p>
          </div>
        </div>',
      ];
    }

    // Actions
    $form['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'mt-4']],
    ];

    $form['actions']['wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-12', 'd-flex', 'justify-content-center', 'gap-3', 'mb-4']],
    ];

    $form['actions']['wrapper']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Update Topic'),
      '#attributes' => ['class' => ['btn', 'btn-success', 'btn-lg', 'px-5']],
      '#prefix' => '<i class="fas fa-save"></i> ',
    ];

    $form['actions']['wrapper']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_internship.faculty_period_topics', ['period_id' => $submission->period_id]),
      '#attributes' => ['class' => ['btn', 'btn-outline-secondary', 'btn-lg', 'px-5']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $this->database->update('avt_internship_topic_submissions')
        ->fields([
          'topic_title' => $form_state->getValue('topic_title'),
          'department_tid' => $form_state->getValue('department') ?: NULL,
          'project_description' => $form_state->getValue('project_description'),
          'eligibility_criteria' => $form_state->getValue('eligibility_criteria'),
          'updated_at' => time(),
        ])
        ->condition('id', $this->submission->id)
        ->execute();

      $this->messenger()->addStatus($this->t('Topic "@title" has been updated successfully.', [
        '@title' => $form_state->getValue('topic_title'),
      ]));

      $form_state->setRedirect('avt_internship.faculty_period_topics', ['period_id' => $this->submission->period_id]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error updating topic. Please try again.'));
      \Drupal::logger('avt_internship')->error('Topic update error: @error', ['@error' => $e->getMessage()]);
    }
  }

}
