<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\ReportAssignmentService;

/**
 * Confirmation form for removing report manager assignment.
 */
class RemoveReportManagerForm extends ConfirmFormBase {

  /**
   * The report assignment service.
   *
   * @var \Drupal\avt_conference\Service\ReportAssignmentService
   */
  protected $reportAssignment;

  /**
   * The assignment ID.
   *
   * @var int
   */
  protected $assignmentId;

  /**
   * Constructs a RemoveReportManagerForm.
   */
  public function __construct(ReportAssignmentService $report_assignment) {
    $this->reportAssignment = $report_assignment;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.report_assignment')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'remove_report_manager_confirm_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to remove this report manager assignment?');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This action will remove the report manager\'s access to this conference. The user will be notified by email.');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $assignment_id = NULL) {
    $this->assignmentId = $assignment_id;
    $form_state->set('assignment_id', $assignment_id);

    // Get assignment details to set proper cancel URL
    $database = \Drupal::database();
    $assignment = $database->select('avt_conference_report_assignments', 'r')
      ->fields('r')
      ->condition('id', $assignment_id)
      ->execute()
      ->fetchObject();

    if ($assignment) {
      $form_state->set('conference_id', $assignment->conference_id);
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    $conference_id = \Drupal::request()->query->get('conference_id');
    if ($conference_id) {
      return Url::fromRoute('avt_conference.manage_report_managers', [
        'conference_id' => $conference_id,
      ]);
    }
    return Url::fromRoute('avt_conference.conference_admin_dashboard');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $assignment_id = $form_state->get('assignment_id');
    $conference_id = $form_state->get('conference_id');

    if ($this->reportAssignment->removeAssignment($assignment_id, TRUE)) {
      $this->messenger()->addStatus($this->t('Report manager assignment has been removed.'));
    }

    // Redirect to manage page
    if ($conference_id) {
      $form_state->setRedirect('avt_conference.manage_report_managers', [
        'conference_id' => $conference_id,
      ]);
    }
    else {
      $form_state->setRedirect('avt_conference.conference_admin_dashboard');
    }
  }

}
