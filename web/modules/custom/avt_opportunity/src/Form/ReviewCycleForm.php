<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form to create review cycles manually.
 */
class ReviewCycleForm extends FormBase {

  /**
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * @var \Drupal\avt_opportunity\Service\ReviewCycleService
   */
  protected $reviewCycleService;

  /**
   * Current cycle being edited.
   *
   * @var array|null
   */
  protected $cycle;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new static();
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    $instance->reviewCycleService = $container->get('avt_opportunity.review_cycle');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_review_cycle_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $cycle_id = NULL) {
    if ($cycle_id) {
      $this->cycle = $this->reviewCycleService->getCycle($cycle_id);
      if (!$this->cycle) {
        $this->messenger()->addError($this->t('Review cycle not found.'));
        return $form;
      }
    }

    $posts = $this->postConfigService->getAllPosts();
    $post_options = [];
    foreach ($posts as $post) {
      $post_options[$post['id']] = $post['post_title'] . ' (' . $post['post_code'] . ')';
    }

    $form['post_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Post'),
      '#options' => $post_options,
      '#required' => TRUE,
      '#default_value' => $this->cycle['post_config_id'] ?? NULL,
      '#disabled' => !empty($this->cycle),
    ];

    $form['cycle_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Cycle Name'),
      '#description' => $this->t('Example: Q1-2025 or Jan-Mar 2025'),
      '#required' => TRUE,
      '#maxlength' => 100,
      '#default_value' => $this->cycle['cycle_name'] ?? '',
    ];

    $form['cycle_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Cycle Type'),
      '#options' => [
        'batch' => $this->t('Batch'),
        'quarterly' => $this->t('Quarterly'),
      ],
      '#default_value' => 'batch',
      '#required' => TRUE,
      '#default_value' => $this->cycle['cycle_type'] ?? 'batch',
    ];

    $form['start_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Start Date'),
      '#required' => TRUE,
      '#default_value' => !empty($this->cycle['start_date']) ? \Drupal\Core\Datetime\DrupalDateTime::createFromTimestamp($this->cycle['start_date']) : NULL,
    ];

    $form['end_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('End Date'),
      '#required' => TRUE,
      '#default_value' => !empty($this->cycle['end_date']) ? \Drupal\Core\Datetime\DrupalDateTime::createFromTimestamp($this->cycle['end_date']) : NULL,
    ];

    $form['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#options' => [
        'pending' => $this->t('Pending'),
        'active' => $this->t('Active'),
        'reviewing' => $this->t('Reviewing'),
        'completed' => $this->t('Completed'),
        'cancelled' => $this->t('Cancelled'),
      ],
      '#default_value' => $this->cycle['status'] ?? 'pending',
      '#required' => TRUE,
    ];

    $form['selection_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Selection Limit (optional)'),
      '#description' => $this->t('Maximum selections for this cycle, if applicable.'),
      '#min' => 0,
      '#default_value' => $this->cycle['selection_limit'] ?? NULL,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->cycle ? $this->t('Update Cycle') : $this->t('Create Cycle'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $start = $form_state->getValue('start_date');
    $end = $form_state->getValue('end_date');
    if ($start && $end && $end->getTimestamp() <= $start->getTimestamp()) {
      $form_state->setErrorByName('end_date', $this->t('End date must be after start date.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $data = [
      'post_config_id' => $form_state->getValue('post_id'),
      'cycle_name' => $form_state->getValue('cycle_name'),
      'cycle_type' => $form_state->getValue('cycle_type'),
      'start_date' => $form_state->getValue('start_date')->getTimestamp(),
      'end_date' => $form_state->getValue('end_date')->getTimestamp(),
      'status' => $form_state->getValue('status'),
      'selection_limit' => $form_state->getValue('selection_limit') ?: NULL,
    ];

    if ($this->cycle) {
      $this->reviewCycleService->updateCycle($this->cycle['id'], $data);
      $this->messenger()->addStatus($this->t('Review cycle updated.'));
    }
    else {
      $this->reviewCycleService->createCycle($data);
      $this->messenger()->addStatus($this->t('Review cycle created.'));
    }
    $form_state->setRedirect('avt_opportunity.review_cycles_overview');
  }

}
