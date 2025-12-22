<?php

namespace Drupal\avt_opportunity\Plugin\WebformHandler;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform handler for post applying logic.
 *
 * @WebformHandler(
 *   id = "post_applying_handler",
 *   label = @Translation("Post Applying Handler"),
 *   category = @Translation("AVT Opportunity"),
 *   description = @Translation("Handles post applying for logic, filtering, and batch tracking."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 * )
 */
class PostApplyingHandler extends WebformHandlerBase {

  /**
   * The post applying config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * The form behavior service.
   *
   * @var \Drupal\avt_opportunity\Service\FormBehaviorService
   */
  protected $formBehaviorService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    $instance->formBehaviorService = $container->get('avt_opportunity.form_behavior');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    // Check if this form needs post-applying logic
    $webform = $webform_submission->getWebform();

    if (!$this->formBehaviorService->needsPostApplyingValidation($webform)) {
      // Simple form - skip all validation
      return;
    }

    // ✅ COMPLEX FORM - Apply all validations

    $values = $webform_submission->getData();
    $post_config_id = $values['post_applying_for'] ?? NULL;
    $current_user = \Drupal::currentUser();

    if (!$post_config_id) {
      return;  // Field not filled yet
    }

    // Check for duplicate application in same batch
    if (!$this->postConfigService->canCandidateApply($current_user->id(), $post_config_id)) {
      $post_config = $this->postConfigService->getPostConfig($post_config_id);

      $form_state->setErrorByName('post_applying_for',
        $this->t('You have already applied for "@post" in the @batch batch. You cannot submit multiple applications within the same batch period. Please wait for the results before applying again.', [
          '@post' => $post_config['post_title'],
          '@batch' => $post_config['batch_name'],
        ])
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    // Check if this form needs batch tracking
    $webform = $webform_submission->getWebform();

    if (!$this->formBehaviorService->needsBatchTracking($webform)) {
      // Simple form - no tracking needed
      return;
    }

    // ✅ COMPLEX FORM - Track application

    if ($update) {
      return;  // Only track new submissions
    }

    $values = $webform_submission->getData();
    $post_config_id = $values['post_applying_for'] ?? NULL;
    $current_user = \Drupal::currentUser();

    if ($post_config_id) {
      $this->postConfigService->recordApplication(
        $current_user->id(),
        $post_config_id,
        $webform_submission->id()
      );

      \Drupal::logger('avt_opportunity')->notice('Application recorded: User @uid applied for post @post (Submission @sid)', [
        '@uid' => $current_user->id(),
        '@post' => $post_config_id,
        '@sid' => $webform_submission->id(),
      ]);
    }
  }

}
