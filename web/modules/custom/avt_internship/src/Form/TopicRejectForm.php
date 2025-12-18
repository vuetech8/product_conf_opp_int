<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_internship\Service\TopicApprovalService;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Form to reject a topic submission.
 */
class TopicRejectForm extends FormBase {

  /**
   * The topic approval service.
   *
   * @var \Drupal\avt_internship\Service\TopicApprovalService
   */
  protected $topicApprovalService;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The submission ID.
   *
   * @var int
   */
  protected $submissionId;

  /**
   * Constructs a TopicRejectForm.
   *
   * @param \Drupal\avt_internship\Service\TopicApprovalService $topic_approval_service
   *   The topic approval service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(TopicApprovalService $topic_approval_service, EntityTypeManagerInterface $entity_type_manager) {
    $this->topicApprovalService = $topic_approval_service;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_internship.topic_approval'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_topic_reject';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $submission_id = NULL) {
    $this->submissionId = $submission_id;

    // Load submission to display details
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($submission_id);
    if ($submission) {
      $data = $submission->getData();
      
      $form['details'] = [
        '#theme' => 'item_list',
        '#title' => $this->t('Topic Details'),
        '#items' => [
          $this->t('<strong>Topic Code:</strong> @code', ['@code' => $data['topic_code'] ?? '']),
          $this->t('<strong>Title:</strong> @title', ['@title' => $data['title'] ?? '']),
          $this->t('<strong>Internship Year:</strong> @year', ['@year' => str_replace('_', '-', $data['academic_year'] ?? '')]),
        ],
      ];
    }

    $form['reason'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reason for Rejection'),
      '#description' => $this->t('Please provide a clear reason for rejecting this topic submission. The faculty member will receive this message.'),
      '#required' => TRUE,
      '#rows' => 5,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Reject Topic'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_internship.topic_review'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $reason = $form_state->getValue('reason');
    $success = $this->topicApprovalService->rejectTopic($this->submissionId, $reason);

    if ($success) {
      $this->messenger()->addStatus($this->t('Topic submission has been rejected. The faculty member has been notified.'));
    }
    else {
      $this->messenger()->addError($this->t('Failed to reject topic. Please check the logs.'));
    }

    $form_state->setRedirect('avt_internship.topic_review');
  }

}
