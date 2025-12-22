<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirmation form for deleting post configuration.
 */
class PostApplyingDeleteForm extends ConfirmFormBase {

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * The post ID to delete.
   *
   * @var int
   */
  protected $postId;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new static();
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_post_applying_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $post_id = NULL) {
    $this->postId = $post_id;
    
    $post_config = $this->postConfigService->getPostConfig($post_id);
    if (!$post_config) {
      $this->messenger()->addError($this->t('Post configuration not found.'));
      return $this->redirect('avt_opportunity.post_config_list');
    }

    // Check for existing applications
    $app_count = $this->postConfigService->getApplicationCount($post_id);
    
    if ($app_count > 0) {
      $form['warning'] = [
        '#markup' => '<div class="alert alert-danger"><strong>' . $this->t('Warning:') . '</strong> ' . 
          $this->t('This post has @count application(s). Deleting it will also remove all application tracking records.', [
            '@count' => $app_count,
          ]) . '</div>',
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    $post_config = $this->postConfigService->getPostConfig($this->postId);
    return $this->t('Are you sure you want to delete the post configuration "@title" (@batch)?', [
      '@title' => $post_config['post_title'],
      '@batch' => $post_config['batch_name'],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('avt_opportunity.post_config_list');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $this->postConfigService->deletePostConfig($this->postId);
      
      $this->messenger()->addStatus($this->t('Post configuration and all related application records have been deleted.'));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error deleting post configuration: @message', [
        '@message' => $e->getMessage(),
      ]));
    }

    $form_state->setRedirect('avt_opportunity.post_config_list');
  }

}
