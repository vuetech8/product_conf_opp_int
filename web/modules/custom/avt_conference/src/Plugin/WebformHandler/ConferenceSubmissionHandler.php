<?php

namespace Drupal\avt_conference\Plugin\WebformHandler;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\AbstractStatusService;

/**
 * Webform submission handler for conference forms.
 *
 * @WebformHandler(
 *   id = "conference_submission_handler",
 *   label = @Translation("Conference Submission Handler"),
 *   category = @Translation("Conference"),
 *   description = @Translation("Handles conference form submissions with version tracking."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 * )
 */
class ConferenceSubmissionHandler extends WebformHandlerBase {

  /**
   * The abstract status service.
   *
   * @var \Drupal\avt_conference\Service\AbstractStatusService
   */
  protected $abstractStatus;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->abstractStatus = $container->get('avt_conference.abstract_status');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    // Only process on insert (new submission)
    if ($update) {
      return;
    }

    $webform = $webform_submission->getWebform();
    $webform_id = $webform->id();

    // Check if this is an abstract submission (conference_abstract webform)
    if ($webform_id !== 'conference_abstract') {
      return;
    }

    // Get conference ID
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    if (!$conference_id) {
      return;
    }

    // Get submission data
    $data = $webform_submission->getData();

    // Check if this is a revision (update to existing abstract)
    $original_submission_id = $data['original_submission_id'] ?? NULL;

    try {
      if ($original_submission_id) {
        // This is a revision - create new version
        $original_abstract = $this->abstractStatus->getLatestByWebformSubmission($original_submission_id);

        if ($original_abstract) {
          $this->abstractStatus->createRevision(
            $original_abstract->id,
            $webform_submission->id(),
            $data
          );

          \Drupal::messenger()->addStatus($this->t('Your revised abstract has been submitted successfully. It will be reviewed again.'));
        }
      }
      else {
        // New submission - create initial record
        $this->abstractStatus->createSubmission(
          $webform_submission->id(),
          $conference_id,
          $webform_submission->getOwnerId(),
          $data
        );
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error creating abstract submission record: @error', [
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function confirmForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    // Get the conference ID from webform third_party_settings
    $webform = $webform_submission->getWebform();
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');

    if ($conference_id) {
      // Set a success message
      \Drupal::messenger()->addSuccess(
        $this->t('✅ @form_title submitted successfully! Redirecting to conference dashboard...', [
          '@form_title' => $webform->label(),
        ])
      );

      // Redirect to conference dashboard
      $url = \Drupal\Core\Url::fromRoute('avt_conference.participant_conference_details', [
        'node' => $conference_id,
      ]);

      $form_state->setRedirectUrl($url);
    }
  }

}
