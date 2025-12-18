<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_internship\Service\TopicApprovalService;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Form to approve a topic submission.
 */
class TopicApproveForm extends ConfirmFormBase {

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
   * Constructs a TopicApproveForm.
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
    return 'avt_internship_topic_approve';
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

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to approve this topic submission?');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This will create a published Internship Topic node and notify the faculty member. This action cannot be undone.');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('avt_internship.topic_review');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $node = $this->topicApprovalService->approveTopic($this->submissionId);

    if ($node) {
      $this->messenger()->addStatus($this->t('Topic approved successfully. Node @nid created.', ['@nid' => $node->id()]));
    }
    else {
      $this->messenger()->addError($this->t('Failed to approve topic. Please check the logs.'));
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
