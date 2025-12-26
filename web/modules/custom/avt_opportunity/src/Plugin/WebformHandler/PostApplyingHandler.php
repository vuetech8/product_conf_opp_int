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
   * The review cycle service.
   *
   * @var \Drupal\avt_opportunity\Service\ReviewCycleService
   */
  protected $reviewCycleService;

  /**
   * The field mapping service.
   *
   * @var \Drupal\avt_opportunity\Service\FieldMappingService
   */
  protected $fieldMappingService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    $instance->formBehaviorService = $container->get('avt_opportunity.form_behavior');
    $instance->reviewCycleService = $container->get('avt_opportunity.review_cycle');
    $instance->fieldMappingService = $container->get('avt_opportunity.field_mapping');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    $webform = $webform_submission->getWebform();
    
    // Check if duplicate prevention is enabled via field mapping settings
    if (!$this->fieldMappingService->shouldPreventDuplicates($webform)) {
      return;
    }

    $values = $webform_submission->getData();
    
    // Get post field value using mapped field name
    $post_field = $this->fieldMappingService->getPostField($webform);
    if (!$post_field) {
      return; // Post selection not configured
    }
    
    $post_config_id = $values[$post_field] ?? NULL;
    $current_user = \Drupal::currentUser();

    if (!$post_config_id) {
      return;  // Field not filled yet
    }

    $review_cycle_id = NULL;

    // Check for duplicate application
    if (!$this->postConfigService->canCandidateApply($current_user->id(), $post_config_id, $review_cycle_id)) {
      $post_config = $this->postConfigService->getPostConfig($post_config_id);

      $form_state->setErrorByName($post_field,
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
    $webform = $webform_submission->getWebform();
    
    // Check if application tracking is enabled via field mapping settings
    if (!$this->fieldMappingService->shouldTrackApplications($webform)) {
      return;
    }

    if ($update) {
      return;  // Only track new submissions
    }

    $values = $webform_submission->getData();
    
    // Get field values using mapped field names
    $post_field = $this->fieldMappingService->getPostField($webform);
    $department_field = $this->fieldMappingService->getDepartmentField($webform);
    $faculty_field = $this->fieldMappingService->getFacultyField($webform);
    
    $post_config_id = $post_field ? ($values[$post_field] ?? NULL) : NULL;
    $department_tid = $department_field ? ($values[$department_field] ?? NULL) : NULL;
    $faculty_uid = $faculty_field ? ($values[$faculty_field] ?? NULL) : NULL;
    
    $current_user = \Drupal::currentUser();
    $review_cycle_id = NULL;
    $batch_label = NULL;

    if ($post_config_id) {
      $this->postConfigService->recordApplication(
        $current_user->id(),
        $post_config_id,
        $webform_submission->id(),
        $review_cycle_id,
        $department_tid,
        $faculty_uid,
        $batch_label
      );

      \Drupal::logger('avt_opportunity')->notice('Application recorded: User @uid applied for post @post (Submission @sid)', [
        '@uid' => $current_user->id(),
        '@post' => $post_config_id,
        '@sid' => $webform_submission->id(),
      ]);
    }
  }

}
