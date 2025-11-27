<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;
use Drupal\avt_internship\Service\ActivityLogService;

/**
 * Form for updating lifecycle status with additional data.
 */
class LifecycleUpdateForm extends FormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The activity log service.
   *
   * @var \Drupal\avt_internship\Service\ActivityLogService
   */
  protected $activityLog;

  /**
   * Constructs a LifecycleUpdateForm object.
   */
  public function __construct(Connection $database, ActivityLogService $activity_log) {
    $this->database = $database;
    $this->activityLog = $activity_log;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('avt_internship.activity_log')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_lifecycle_update_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $submission_id = NULL, $status = NULL) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return $form;
    }

    $form['submission_id'] = [
      '#type' => 'hidden',
      '#value' => $submission_id,
    ];

    $form['status'] = [
      '#type' => 'hidden',
      '#value' => $status,
    ];

    $data = $submission->getData();
    $student_name = $data['student_name'] ?? 'Unknown';
    $old_status = $data['internship_lifecycle_status'] ?? 'offer_accepted';

    $form['old_status'] = [
      '#type' => 'hidden',
      '#value' => $old_status,
    ];

    // Build form based on status
    switch ($status) {
      case 'joined':
        $form['info'] = [
          '#markup' => '<div class="messages messages--status">' . 
            $this->t('Marking @student as <strong>Joined Program</strong>.', ['@student' => $student_name]) . 
            '</div>',
        ];

        $form['student_id'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Student ID'),
          '#description' => $this->t('Enter the student ID assigned to this intern.'),
          '#required' => TRUE,
          '#maxlength' => 100,
          '#placeholder' => 'Enter student ID',
        ];

        $form['project_title'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Project Title'),
          '#description' => $this->t('Enter the title of the internship project assigned to the student.'),
          '#required' => TRUE,
          '#maxlength' => 255,
          '#placeholder' => 'Machine Learning Research on Climate Data',
        ];

        $form['joined_date'] = [
          '#type' => 'date',
          '#title' => $this->t('Joining Date'),
          '#description' => $this->t('Date when the intern joined the program.'),
          '#required' => TRUE,
          '#default_value' => date('Y-m-d'),
        ];

        $form['remarks'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Remarks'),
          '#description' => $this->t('Optional notes about the joining process.'),
          '#rows' => 3,
        ];
        break;

      case 'completed':
        $form['info'] = [
          '#markup' => '<div class="messages messages--status">' . 
            $this->t('Marking @student as <strong>Completed Successfully</strong>.', ['@student' => $student_name]) . 
            '</div>',
        ];

        $form['project_title'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Project Title'),
          '#description' => $this->t('Enter the title of the internship project completed by the student.'),
          '#required' => TRUE,
          '#maxlength' => 255,
          '#placeholder' => 'Machine Learning Research on Climate Data',
        ];

        $form['completion_date'] = [
          '#type' => 'date',
          '#title' => $this->t('Completion Date'),
          '#description' => $this->t('Date when the internship was completed.'),
          '#required' => TRUE,
          '#default_value' => date('Y-m-d'),
        ];

        $form['project_summary'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Project Summary'),
          '#description' => $this->t('Brief summary of the work completed during the internship.'),
          '#rows' => 4,
        ];

        $form['remarks'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Remarks'),
          '#description' => $this->t('Optional notes about the completion.'),
          '#rows' => 3,
        ];
        break;

      case 'discontinued':
        $form['info'] = [
          '#markup' => '<div class="messages messages--warning">' . 
            $this->t('Marking @student as <strong>Discontinued/Withdrawn</strong>.', ['@student' => $student_name]) . 
            '</div>',
        ];

        $form['discontinuation_date'] = [
          '#type' => 'date',
          '#title' => $this->t('Discontinuation Date'),
          '#description' => $this->t('Date when the internship was discontinued.'),
          '#required' => TRUE,
          '#default_value' => date('Y-m-d'),
        ];

        $form['reason'] = [
          '#type' => 'select',
          '#title' => $this->t('Reason for Discontinuation'),
          '#options' => [
            'student_withdrew' => 'Student Withdrew',
            'academic_reasons' => 'Academic Reasons',
            'health_reasons' => 'Health/Personal Reasons',
            'placement_secured' => 'Job/Placement Secured',
            'conduct_issues' => 'Conduct Issues',
            'other' => 'Other',
          ],
          '#required' => TRUE,
        ];

        $form['remarks'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Additional Details'),
          '#description' => $this->t('Please provide details about the discontinuation.'),
          '#required' => TRUE,
          '#rows' => 4,
        ];
        break;

      default:
        $this->messenger()->addError($this->t('Invalid status.'));
        return $form;
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Update Status'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('avt_internship.offer_manager', [
        'webform_id' => $submission->getWebform()->id(),
        'submission_id' => $submission_id,
      ]),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $status = $form_state->getValue('status');

    if ($status === 'joined') {
      $student_id = $form_state->getValue('student_id');
      // Validate student ID is not empty
      if (empty(trim($student_id))) {
        $form_state->setErrorByName('student_id', $this->t('Student ID is required.'));
      }

      $project_title = $form_state->getValue('project_title');
      if (strlen(trim($project_title)) < 10) {
        $form_state->setErrorByName('project_title', $this->t('Project title must be at least 10 characters long.'));
      }
    }

    if ($status === 'completed') {
      $project_title = $form_state->getValue('project_title');
      if (strlen(trim($project_title)) < 10) {
        $form_state->setErrorByName('project_title', $this->t('Project title must be at least 10 characters long.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $submission_id = $form_state->getValue('submission_id');
    $new_status = $form_state->getValue('status');
    $old_status = $form_state->getValue('old_status');

    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return;
      }

      // Prepare activity data based on status
      $activity_data = [];

      switch ($new_status) {
        case 'joined':
          $activity_data = [
            'student_id' => $form_state->getValue('student_id'),
            'project_title' => $form_state->getValue('project_title'),
            'joined_date' => $form_state->getValue('joined_date'),
            'remarks' => $form_state->getValue('remarks'),
          ];
          break;

        case 'completed':
          $activity_data = [
            'project_title' => $form_state->getValue('project_title'),
            'completion_date' => $form_state->getValue('completion_date'),
            'project_summary' => $form_state->getValue('project_summary'),
            'remarks' => $form_state->getValue('remarks'),
          ];
          break;

        case 'discontinued':
          $activity_data = [
            'discontinuation_date' => $form_state->getValue('discontinuation_date'),
            'reason' => $form_state->getValue('reason'),
            'remarks' => $form_state->getValue('remarks'),
          ];
          break;
      }

      // Update submission data
      $data = $submission->getData();
      $data['internship_lifecycle_status'] = $new_status;
      
      // Store additional fields in submission data as well for quick access
      if ($new_status === 'joined') {
        if (!empty($activity_data['student_id'])) {
          $data['assigned_student_id'] = $activity_data['student_id'];
        }
        if (!empty($activity_data['project_title'])) {
          $data['project_title'] = $activity_data['project_title'];
        }
      }
      if ($new_status === 'completed' && !empty($activity_data['project_title'])) {
        $data['project_title'] = $activity_data['project_title'];
      }
      
      $submission->setData($data);
      $submission->save();

      // Log the activity
      $this->activityLog->logActivity(
        $submission_id,
        $new_status,
        $new_status,
        $old_status,
        $activity_data
      );

      // Send notifications if status changed
      if ($old_status !== $new_status) {
        $lifecycle_notification = \Drupal::service('avt_internship.lifecycle_notification');
        $changed_by = $this->currentUser()->getDisplayName();
        $lifecycle_notification->notifyLifecycleChange($submission_id, $old_status, $new_status, $changed_by);
      }

      // Get status label for message
      $status_labels = [
        'joined' => 'Joined Program',
        'completed' => 'Completed Successfully',
        'discontinued' => 'Discontinued/Withdrawn',
      ];

      $status_label = $status_labels[$new_status] ?? $new_status;

      $this->messenger()->addStatus($this->t('Lifecycle status updated to: @status', [
        '@status' => $status_label,
      ]));

      // Log the change
      \Drupal::logger('avt_internship')->info('Lifecycle status updated to @status for submission @sid by @user', [
        '@status' => $new_status,
        '@sid' => $submission_id,
        '@user' => $this->currentUser()->getDisplayName(),
      ]);

      // Redirect back to offer manager
      $form_state->setRedirect('avt_internship.offer_manager', [
        'webform_id' => $submission->getWebform()->id(),
        'submission_id' => $submission_id,
      ]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error updating lifecycle status: @error', [
        '@error' => $e->getMessage(),
      ]));
    }
  }

}
