<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirmation form for deleting a review cycle.
 */
class ReviewCycleDeleteForm extends ConfirmFormBase {

  /**
   * @var \Drupal\avt_opportunity\Service\ReviewCycleService
   */
  protected $reviewCycleService;

  /**
   * @var array|null
   */
  protected $cycle;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->reviewCycleService = $container->get('avt_opportunity.review_cycle');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_review_cycle_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $cycle_id = NULL) {
    $this->cycle = $this->reviewCycleService->getCycle($cycle_id);
    if (!$this->cycle) {
      $this->messenger()->addError($this->t('Review cycle not found.'));
      return $this->redirect('avt_opportunity.review_cycles_overview');
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete the review cycle %name?', ['%name' => $this->cycle['cycle_name']]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('avt_opportunity.review_cycles_overview');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    if ($this->reviewCycleService->deleteCycle($this->cycle['id'])) {
      $this->messenger()->addStatus($this->t('Review cycle %name deleted.', ['%name' => $this->cycle['cycle_name']]));
    }
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
