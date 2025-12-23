<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;

/**
 * Dean Topic Approval Form - allows department assignment during approval.
 */
class DeanTopicApprovalForm extends FormBase {

  /**
   * The database connection.
   */
  protected $database;

  /**
   * The entity type manager.
   */
  protected $entityTypeManager;

  /**
   * The current user.
   */
  protected $currentUser;

  /**
   * The submission being reviewed.
   */
  protected $submission;

  /**
   * Constructs a DeanTopicApprovalForm object.
   */
  public function __construct(
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    AccountProxyInterface $current_user
  ) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager'),
      $container->get('current_user')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'dean_topic_approval_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $submission = NULL) {
    $this->submission = $submission;

    $form['#attributes']['class'][] = 'dean-approval-form';

    $form['card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'mt-4']],
    ];

    $form['card']['header'] = [
      '#markup' => '<div class="card-header bg-light">
        <h4 class="mb-0"><i class="fas fa-clipboard-check"></i> Review & Approve Topic</h4>
      </div>',
    ];

    $form['card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    // Show department field ONLY if submission doesn't have one
    if (empty($this->submission->department_tid)) {
      $form['card']['body']['department_required'] = [
        '#markup' => '<div class="alert alert-warning mb-3">
          <i class="fas fa-exclamation-triangle"></i> <strong>Department Assignment Required:</strong> 
          This submission does not have a department assigned. Please select a department before approval.
        </div>',
      ];

      $departments = $this->entityTypeManager->getStorage('taxonomy_term')
        ->loadTree('department', 0, NULL, TRUE);

      $department_options = ['' => $this->t('- Select Department -')];
      foreach ($departments as $term) {
        $department_options[$term->id()] = $term->getName();
      }

      $form['card']['body']['department_tid'] = [
        '#type' => 'select',
        '#title' => $this->t('Assign Department'),
        '#options' => $department_options,
        '#required' => TRUE,
        '#description' => $this->t('Select the department for this research topic.'),
        '#attributes' => ['class' => ['form-select']],
      ];
    }

    // Review comments (optional)
    $form['card']['body']['review_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Review Comments (Optional)'),
      '#rows' => 3,
      '#description' => $this->t('Add any notes or feedback for the faculty member.'),
      '#attributes' => ['class' => ['form-control']],
    ];

    $form['card']['body']['submission_id'] = [
      '#type' => 'hidden',
      '#value' => $submission->id,
    ];

    $form['card']['body']['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['d-flex', 'gap-2', 'mt-3']],
    ];

    $form['card']['body']['actions']['approve'] = [
      '#type' => 'submit',
      '#value' => $this->t('Approve & Create Topic'),
      '#attributes' => ['class' => ['btn', 'btn-success', 'btn-lg']],
      '#submit' => ['::approveSubmission'],
    ];

    $form['card']['body']['actions']['reject'] = [
      '#type' => 'submit',
      '#value' => $this->t('Reject'),
      '#attributes' => ['class' => ['btn', 'btn-danger', 'btn-lg']],
      '#submit' => ['::rejectSubmission'],
    ];

    $form['card']['body']['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_internship.dean_periods_topics', ['period_id' => $this->submission->period_id]),
      '#attributes' => ['class' => ['btn', 'btn-secondary', 'btn-lg']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
  }

  /**
   * Approve submission handler.
   */
  public function approveSubmission(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $submission_id = $values['submission_id'];
    $review_comments = $values['review_comments'] ?? '';

    try {

      // Get department from form if not in submission, otherwise use existing
      if (empty($this->submission->department_tid)) {
        $department_tid = $values['department_tid'] ?? NULL;
        
        // Double-check department is provided
        if (empty($department_tid)) {
          $this->messenger()->addError($this->t('Please select a department before approving.'));
          return;
        }
        
        // Update submission with assigned department
        $this->database->update('avt_internship_topic_submissions')
          ->fields(['department_tid' => $department_tid, 'updated_at' => time()])
          ->condition('id', $submission_id)
          ->execute();
      }
      else {
        $department_tid = $this->submission->department_tid;
      }

      // Create internship_topic node
      // Get or create taxonomy term for academic year
      $academic_year_value = preg_replace('/[^0-9]/', '', trim($this->submission->academic_year));
      $academic_year_tid = $this->ensureAcademicYearTerm($academic_year_value);
      
      $node_storage = $this->entityTypeManager->getStorage('node');
      $node = $node_storage->create([
        'type' => 'internship_topic',
        'title' => $this->submission->topic_title,
        'uid' => $this->submission->faculty_uid,
        'status' => 1,
        'field_topic_code' => $this->submission->topic_code,
        'field_academic_year' => $academic_year_tid ? ['target_id' => $academic_year_tid] : NULL,
        'field_department' => $department_tid,
        'field_faculty_supervisor' => $this->submission->faculty_uid,
        'body' => [
          'value' => $this->submission->project_description,
          'format' => 'full_html',
        ],
        'field_eligibility_criteria' => [
          'value' => $this->submission->eligibility_criteria,
          'format' => 'basic_html',
        ],
      ]);
      $node->save();

      // Update submission status
      $this->database->update('avt_internship_topic_submissions')
        ->fields([
          'status' => 'approved',
          'node_id' => $node->id(),
          'reviewed_by_uid' => $this->currentUser->id(),
          'reviewed_at' => time(),
          'review_comments' => $review_comments,
          'updated_at' => time(),
        ])
        ->condition('id', $submission_id)
        ->execute();

      $this->messenger()->addStatus($this->t('Topic approved and published successfully! Topic Code: @code', [
        '@code' => $this->submission->topic_code,
      ]));

      $form_state->setRedirect('avt_internship.dean_periods_topics', ['period_id' => $this->submission->period_id]);
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Topic approval error: @error', ['@error' => $e->getMessage()]);
      $this->messenger()->addError($this->t('Error approving topic. Please try again.'));
    }
  }

  /**
   * Reject submission handler.
   */
  public function rejectSubmission(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $submission_id = $values['submission_id'];
    $review_comments = $values['review_comments'] ?: 'Rejected by Dean SA';
    
    try {
      $this->database->update('avt_internship_topic_submissions')
        ->fields([
          'status' => 'rejected',
          'reviewed_by_uid' => $this->currentUser->id(),
          'reviewed_at' => time(),
          'review_comments' => $review_comments,
          'updated_at' => time(),
        ])
        ->condition('id', $submission_id)
        ->execute();

      $this->messenger()->addStatus($this->t('Topic submission has been rejected.'));
      $form_state->setRedirect('avt_internship.dean_periods_topics', ['period_id' => $this->submission->period_id]);
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Topic rejection error: @error', ['@error' => $e->getMessage()]);
      $this->messenger()->addError($this->t('Error rejecting topic. Please try again.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Default submit - handled by button-specific handlers
  }

  /**
   * Ensure the academic year exists as a taxonomy term.
   *
   * @param string $year_value
   *   The academic year value (e.g., '2025').
   *
   * @return int|null
   *   The taxonomy term ID, or NULL if creation failed.
   */
  protected function ensureAcademicYearTerm($year_value) {
    try {
      // Check if term already exists
      $existing_terms = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->loadByProperties([
          'vid' => 'internship_year',
          'name' => $year_value,
        ]);
      
      if (!empty($existing_terms)) {
        // Term exists, return its ID
        $term = reset($existing_terms);
        return $term->id();
      }
      
      // Create new taxonomy term
      $term = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->create([
          'vid' => 'internship_year',
          'name' => $year_value,
        ]);
      
      $term->save();
      
      \Drupal::logger('avt_internship')->info('Created internship year term "@year" (Dean approval)', [
        '@year' => $year_value,
      ]);
      
      return $term->id();
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Failed to create internship year term "@year": @error', [
        '@year' => $year_value,
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

}
