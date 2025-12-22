<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a confirmation form for deleting a submission period.
 */
class SubmissionPeriodDeleteForm extends ConfirmFormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The period ID to delete.
   *
   * @var int
   */
  protected $periodId;

  /**
   * The period data.
   *
   * @var array
   */
  protected $period;

  /**
   * Constructs a SubmissionPeriodDeleteForm object.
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
    return 'submission_period_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $period_id = NULL) {
    $this->periodId = $period_id;

    // Load the period
    $this->period = $this->database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->condition('period_id', $period_id)
      ->execute()
      ->fetchAssoc();

    if (!$this->period) {
      $this->messenger()->addError($this->t('Submission period not found.'));
      return $this->redirect('avt_internship.topic_management_hub');
    }

    // Check if there are any submitted topics
    $topic_count = $this->database->select('avt_internship_topic_submissions', 't')
      ->condition('period_id', $period_id)
      ->countQuery()
      ->execute()
      ->fetchField();

    // If there are topics, prevent deletion with styled error message
    if ($topic_count > 0) {
      $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
      
      $form['error'] = [
        '#markup' => '<div class="container mt-5">
          <div class="row justify-content-center">
            <div class="col-md-8">
              <div class="card shadow-sm border-danger">
                <div class="card-header bg-danger text-white">
                  <h4 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Cannot Delete Submission Period</h4>
                </div>
                <div class="card-body">
                  <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                    <i class="fas fa-ban fa-3x me-3"></i>
                    <div>
                      <h5 class="alert-heading mb-2">Deletion Not Allowed</h5>
                      <p class="mb-0">This submission period has <strong>' . $topic_count . ' submitted topic(s)</strong>.</p>
                    </div>
                  </div>
                  
                  <div class="period-details mb-4">
                    <h5 class="mb-3"><i class="far fa-calendar-alt"></i> Period Details</h5>
                    <table class="table table-sm table-bordered">
                      <tbody>
                        <tr>
                          <th class="bg-light" style="width: 30%;">Period Title</th>
                          <td>' . htmlspecialchars($this->period['internship_title']) . '</td>
                        </tr>
                        <tr>
                          <th class="bg-light">Academic Year</th>
                          <td>' . htmlspecialchars($this->period['academic_year']) . '</td>
                        </tr>
                        <tr>
                          <th class="bg-light">Start Date</th>
                          <td>' . date('F j, Y, g:i A', strtotime($this->period['submission_start'])) . '</td>
                        </tr>
                        <tr>
                          <th class="bg-light">End Date</th>
                          <td>' . date('F j, Y, g:i A', strtotime($this->period['submission_end'])) . '</td>
                        </tr>
                        <tr>
                          <th class="bg-light">Submitted Topics</th>
                          <td><span class="badge bg-info text-dark">' . $topic_count . ' topics</span></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  
                  <div class="alert alert-info" role="alert">
                    <i class="fas fa-info-circle"></i> <strong>Why can\'t I delete this?</strong><br>
                    You cannot delete a period that has topic submissions to preserve data integrity. Consider closing the period instead.
                  </div>
                  
                  <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <a href="/dean/topic-management" class="btn btn-primary">
                      <i class="fas fa-arrow-left"></i> Back to Topic Management
                    </a>
                    <a href="/dean/periods/' . $period_id . '/topics" class="btn btn-outline-secondary">
                      <i class="fas fa-eye"></i> View Submitted Topics
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>',
      ];
      
      return $form;
    }

    // Add custom styling for confirm form
    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Add period details in a nice card
    $form['period_info'] = [
      '#type' => 'markup',
      '#markup' => '<div class="alert alert-warning mb-4" role="alert">
        <div class="d-flex align-items-start">
          <i class="fas fa-exclamation-circle fa-2x me-3 mt-1"></i>
          <div>
            <h5 class="alert-heading mb-2">You are about to delete:</h5>
            <table class="table table-sm table-borderless mb-0">
              <tbody>
                <tr>
                  <td class="text-end pe-3" style="width: 40%;"><strong>Period:</strong></td>
                  <td>' . htmlspecialchars($this->period['internship_title']) . '</td>
                </tr>
                <tr>
                  <td class="text-end pe-3"><strong>Academic Year:</strong></td>
                  <td>' . htmlspecialchars($this->period['academic_year']) . '</td>
                </tr>
                <tr>
                  <td class="text-end pe-3"><strong>Date Range:</strong></td>
                  <td>' . date('M j, Y', strtotime($this->period['submission_start'])) . ' - ' . date('M j, Y', strtotime($this->period['submission_end'])) . '</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>',
      '#weight' => -10,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete the submission period "@title"?', [
      '@title' => $this->period['internship_title'] . ' - ' . $this->period['academic_year'],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('<div class="alert alert-info mb-3"><i class="fas fa-info-circle"></i> This action cannot be undone. This period has no submitted topics, so it is safe to delete.</div>');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('avt_internship.topic_management_hub');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Yes, Delete Period');
  }
  
  /**
   * {@inheritdoc}
   */
  public function getCancelText() {
    return $this->t('Cancel');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Double-check no topics exist before deleting
    $topic_count = $this->database->select('avt_internship_topic_submissions', 't')
      ->condition('period_id', $this->periodId)
      ->countQuery()
      ->execute()
      ->fetchField();

    if ($topic_count > 0) {
      $this->messenger()->addError($this->t('Cannot delete period: It has @count submitted topic(s).', [
        '@count' => $topic_count,
      ]));
      $form_state->setRedirect('avt_internship.topic_management_hub');
      return;
    }

    // Delete the period
    try {
      $this->database->delete('avt_internship_submission_periods')
        ->condition('period_id', $this->periodId)
        ->execute();

      $this->messenger()->addStatus($this->t('The submission period "@title" has been deleted.', [
        '@title' => $this->period['internship_title'] . ' - ' . $this->period['academic_year'],
      ]));

      \Drupal::logger('avt_internship')->info('Dean deleted submission period: @title (ID: @id)', [
        '@title' => $this->period['internship_title'],
        '@id' => $this->periodId,
      ]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error deleting period: @error', [
        '@error' => $e->getMessage(),
      ]));
      
      \Drupal::logger('avt_internship')->error('Failed to delete submission period @id: @error', [
        '@id' => $this->periodId,
        '@error' => $e->getMessage(),
      ]);
    }

    $form_state->setRedirect('avt_internship.topic_management_hub');
  }

}
