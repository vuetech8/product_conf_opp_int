<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Helper\WebformDataHelper;
use Drupal\avt_opportunity\Service\LifecycleManagementService;
use Drupal\avt_opportunity\Service\OfferLetterService;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for sending offer letters.
 */
class SendOfferForm extends FormBase {

  /**
   * The lifecycle management service.
   *
   * @var \Drupal\avt_opportunity\Service\LifecycleManagementService
   */
  protected $lifecycleService;

  /**
   * The offer letter service.
   *
   * @var \Drupal\avt_opportunity\Service\OfferLetterService
   */
  protected $offerService;

  /**
   * Constructs the form.
   */
  public function __construct(LifecycleManagementService $lifecycle_service, OfferLetterService $offer_service) {
    $this->lifecycleService = $lifecycle_service;
    $this->offerService = $offer_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_opportunity.lifecycle'),
      $container->get('avt_opportunity.offer_letter')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_opportunity_send_offer_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $application_id = NULL) {
    $application = $this->lifecycleService->getApplication($application_id);
    
    if (!$application) {
      $this->messenger()->addError($this->t('Application not found.'));
      return $this->redirect('avt_opportunity.lifecycle_management');
    }

    // Check if already has active offer
    $existing_offer = $this->offerService->getActiveOffer($application_id);
    if ($existing_offer) {
      $this->messenger()->addWarning($this->t('An active offer already exists for this application.'));
    }

    // Load submission for candidate details
    $submission = WebformSubmission::load($application['submission_id']);
    $data = $submission ? $submission->getData() : [];
    $candidate_name = WebformDataHelper::getName($data, 'Unknown');
    $candidate_email = WebformDataHelper::getEmail($data);
    $post_title = $data['post_applying_for_label'] ?? $data['post_applying_for'] ?? 'Position';

    // Store application ID
    $form['application_id'] = [
      '#type' => 'hidden',
      '#value' => $application_id,
    ];

    // Candidate info display
    $form['candidate_info'] = [
      '#markup' => '
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
          <h4 style="margin-top: 0;">📧 Send Offer Letter</h4>
          <table style="width: 100%;">
            <tr>
              <td style="width: 120px; color: #666;"><strong>Candidate:</strong></td>
              <td>' . htmlspecialchars($candidate_name) . '</td>
            </tr>
            <tr>
              <td style="color: #666;"><strong>Email:</strong></td>
              <td>' . htmlspecialchars($candidate_email) . '</td>
            </tr>
            <tr>
              <td style="color: #666;"><strong>Position:</strong></td>
              <td>' . htmlspecialchars($post_title) . '</td>
            </tr>
            <tr>
              <td style="color: #666;"><strong>Status:</strong></td>
              <td>' . $this->lifecycleService->getStatusBadge($application['application_status'], 'application') . '</td>
            </tr>
          </table>
        </div>
      ',
    ];

    // Offer validity
    $form['validity_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Offer Validity (Days)'),
      '#description' => $this->t('Number of days the candidate has to respond to the offer.'),
      '#default_value' => 7,
      '#min' => 1,
      '#max' => 30,
      '#required' => TRUE,
    ];

    // Custom message
    $form['custom_message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Custom Message'),
      '#description' => $this->t('Optional additional message to include in the offer letter email.'),
      '#rows' => 4,
      '#placeholder' => $this->t('Enter any additional information or instructions for the candidate...'),
    ];

    // Preview section
    $form['preview_section'] = [
      '#type' => 'details',
      '#title' => $this->t('📋 Email Preview'),
      '#open' => FALSE,
    ];

    $form['preview_section']['preview'] = [
      '#markup' => '
        <div style="border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #fff;">
          <p>The offer letter email will include:</p>
          <ul>
            <li>Congratulations message</li>
            <li>Position/Post details</li>
            <li>Your custom message (if provided)</li>
            <li><strong>Accept Offer</strong> button</li>
            <li><strong>Decline Offer</strong> button</li>
            <li>Expiry date based on validity days</li>
          </ul>
          <p class="text-muted"><small>The candidate will receive a secure link to accept or decline the offer.</small></p>
        </div>
      ',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('📧 Send Offer Letter'),
      '#attributes' => [
        'class' => ['btn', 'btn-success'],
        'style' => 'background: #28a745; color: #fff; padding: 10px 25px;',
      ],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_opportunity.lifecycle_by_post', ['post_id' => $application['post_config_id']]),
      '#attributes' => [
        'class' => ['btn', 'btn-secondary'],
        'style' => 'padding: 10px 25px; margin-left: 10px;',
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $application_id = $form_state->getValue('application_id');
    $application = $this->lifecycleService->getApplication($application_id);

    if (!$application) {
      $form_state->setErrorByName('application_id', $this->t('Application not found.'));
      return;
    }

    // Must be approved/selected
    if (!in_array($application['application_status'], ['approved', 'selected'])) {
      $form_state->setErrorByName('application_id', $this->t('Application must be Approved or Selected to send offer letter.'));
    }

    // Check for existing active offer
    $existing = $this->offerService->getActiveOffer($application_id);
    if ($existing && $existing['status'] === 'sent') {
      $form_state->setErrorByName('application_id', $this->t('An offer has already been sent and is awaiting response.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $application_id = $form_state->getValue('application_id');
    
    $offer_data = [
      'validity_days' => $form_state->getValue('validity_days'),
      'custom_message' => $form_state->getValue('custom_message'),
    ];

    $result = $this->offerService->createAndSendOffer($application_id, $offer_data);

    if ($result['success']) {
      $this->messenger()->addStatus($result['message']);
    }
    else {
      $this->messenger()->addError($result['message']);
    }

    // Redirect back to post view
    $application = $this->lifecycleService->getApplication($application_id);
    if ($application) {
      $form_state->setRedirect('avt_opportunity.lifecycle_by_post', ['post_id' => $application['post_config_id']]);
    }
    else {
      $form_state->setRedirect('avt_opportunity.lifecycle_management');
    }
  }

}
