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
    // Log that handler is triggered
    \Drupal::logger('avt_conference')->notice('Handler triggered: postSave called, update=@update, sid=@sid', [
      '@update' => $update ? 'true' : 'false',
      '@sid' => $webform_submission->id(),
    ]);
    
    // Only process on insert (new submission)
    if ($update) {
      \Drupal::logger('avt_conference')->notice('Skipping: update=true');
      return;
    }

    $webform = $webform_submission->getWebform();
    $webform_id = $webform->id();

    // Check if this is an abstract submission webform
    // Allow any webform ID that contains 'abstract' or has conference_id setting
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    
    // Skip if no conference ID is set (not a conference webform)
    if (!$conference_id) {
      \Drupal::logger('avt_conference')->notice('Skipping: no conference_id');
      return;
    }
    
    // Also check if it's an abstract submission based on webform ID pattern
    if (strpos($webform_id, 'abstract') === FALSE) {
      \Drupal::logger('avt_conference')->notice('Skipping: not abstract form');
      return;
    }

    // Get submission data
    $data = $webform_submission->getData();
    
    \Drupal::logger('avt_conference')->notice('Processing submission, data keys: @keys', [
      '@keys' => implode(', ', array_keys($data)),
    ]);

    // Check if this is a revision (update to existing abstract)
    $original_submission_id = $data['original_submission_id'] ?? NULL;
    $is_revision = !empty($original_submission_id);
    
    \Drupal::logger('avt_conference')->notice('Is revision: @rev, original_id: @id', [
      '@rev' => $is_revision ? 'YES' : 'NO',
      '@id' => $original_submission_id ?? 'none',
    ]);

    try {
      if ($is_revision) {
        // This is a revision - create new version
        $original_abstract = $this->abstractStatus->getLatestByWebformSubmission($original_submission_id);

        if ($original_abstract) {
          $new_version_number = $original_abstract->version_number + 1;
          
          // Create new version with 'resubmitted' status
          $new_abstract_id = $this->abstractStatus->createRevision(
            $original_abstract->id,
            $webform_submission->id(),
            $data
          );
          
          // Update status to 'resubmitted' instead of 'pending'
          $connection = \Drupal::database();
          $connection->update('avt_conference_abstract_submissions')
            ->fields(['status' => 'resubmitted'])
            ->condition('id', $new_abstract_id)
            ->execute();

          \Drupal::messenger()->addStatus($this->t('✅ Your revised abstract (Version @version) has been submitted successfully! It will be reviewed again.', [
            '@version' => $new_version_number,
          ]));
          
          \Drupal::logger('avt_conference')->info('Revision submitted: Abstract @id, new version @version, status set to resubmitted', [
            '@id' => $new_abstract_id,
            '@version' => $new_version_number,
          ]);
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
        
        \Drupal::messenger()->addStatus($this->t('✅ Your abstract has been submitted successfully! You can track its status on your conference dashboard.'));
      }
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Error creating abstract submission record: @error', [
        '@error' => $e->getMessage(),
      ]);
      \Drupal::messenger()->addError($this->t('There was an error processing your submission. Please contact the conference administrator.'));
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
      // Suppress confirmation page - redirect immediately
      $url = \Drupal\Core\Url::fromRoute('avt_conference.participant_conference_details', [
        'node' => $conference_id,
      ]);

      $form_state->setRedirectUrl($url);
      
      // Prevent the confirmation page from rendering
      $form_state->disableRedirect(FALSE);
    }
  }

}
