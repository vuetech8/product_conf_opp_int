<?php

namespace Drupal\avt_conference\Plugin\WebformHandler;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Drupal\avt_conference\Helper\PaymentHelper;

/**
 * Webform handler for payment form submissions.
 *
 * Creates a record in avt_conference_payment_transactions table
 * when a payment form is submitted.
 *
 * @WebformHandler(
 *   id = "avt_payment_handler",
 *   label = @Translation("AVT Payment Handler"),
 *   category = @Translation("AVT Conference"),
 *   description = @Translation("Creates payment record in custom table for admin verification."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 * )
 */
class PaymentWebformHandler extends WebformHandlerBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'amount_field' => 'amount',
      'payment_method_field' => 'payment_method',
      'transaction_id_field' => 'transaction_id',
      'payment_proof_field' => 'payment_proof',
      'payment_date_field' => 'payment_date',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['payment_fields'] = [
      '#type' => 'details',
      '#title' => $this->t('Payment Field Mapping'),
      '#open' => TRUE,
      '#description' => $this->t('Map your webform fields to payment data fields.'),
    ];

    $form['payment_fields']['amount_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Amount Field'),
      '#default_value' => $this->configuration['amount_field'],
      '#description' => $this->t('The machine name of the field containing the payment amount.'),
    ];

    $form['payment_fields']['payment_method_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Method Field'),
      '#default_value' => $this->configuration['payment_method_field'],
      '#description' => $this->t('The machine name of the field containing the payment method.'),
    ];

    $form['payment_fields']['transaction_id_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Transaction ID Field'),
      '#default_value' => $this->configuration['transaction_id_field'],
      '#description' => $this->t('The machine name of the field containing the transaction reference.'),
    ];

    $form['payment_fields']['payment_proof_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Proof Field'),
      '#default_value' => $this->configuration['payment_proof_field'],
      '#description' => $this->t('The machine name of the file upload field for payment proof.'),
    ];

    $form['payment_fields']['payment_date_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Date Field'),
      '#default_value' => $this->configuration['payment_date_field'],
      '#description' => $this->t('The machine name of the field containing the payment date.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['amount_field'] = $form_state->getValue(['payment_fields', 'amount_field']);
    $this->configuration['payment_method_field'] = $form_state->getValue(['payment_fields', 'payment_method_field']);
    $this->configuration['transaction_id_field'] = $form_state->getValue(['payment_fields', 'transaction_id_field']);
    $this->configuration['payment_proof_field'] = $form_state->getValue(['payment_fields', 'payment_proof_field']);
    $this->configuration['payment_date_field'] = $form_state->getValue(['payment_fields', 'payment_date_field']);
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    // Only process on new submissions, not updates
    // Unless this is a resubmission after rejection
    $data = $webform_submission->getData();
    
    // Get conference ID from webform settings or source entity
    $webform = $webform_submission->getWebform();
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    
    if (!$conference_id) {
      // Try to get from source entity
      $source_entity = $webform_submission->getSourceEntity();
      if ($source_entity && $source_entity->bundle() === 'conference') {
        $conference_id = $source_entity->id();
      }
    }
    
    if (!$conference_id) {
      // Try from submission data
      $conference_id = $data['conference_id'] ?? NULL;
    }

    if (!$conference_id) {
      \Drupal::logger('avt_conference')->warning('Payment handler: No conference ID found for submission @sid', [
        '@sid' => $webform_submission->id(),
      ]);
      return;
    }

    $submission_id = $webform_submission->id();
    $user_id = $webform_submission->getOwnerId();

    // Check if payment record already exists for this submission
    $existing = PaymentHelper::getPaymentBySubmission($submission_id);

    if ($existing) {
      // If rejected, allow resubmission
      if ($existing->status === PaymentHelper::STATUS_REJECTED) {
        $payment_data = $this->extractPaymentData($data);
        PaymentHelper::resubmitPayment($existing->id, $payment_data);
        
        \Drupal::logger('avt_conference')->notice('Payment resubmitted: submission @sid, payment @pid', [
          '@sid' => $submission_id,
          '@pid' => $existing->id,
        ]);
      }
      return;
    }

    // Create new payment record
    $payment_data = $this->extractPaymentData($data);
    
    $payment_id = PaymentHelper::createPaymentRecord(
      $submission_id,
      $user_id,
      $conference_id,
      $payment_data
    );

    \Drupal::logger('avt_conference')->notice('Payment record created: submission @sid, payment @pid', [
      '@sid' => $submission_id,
      '@pid' => $payment_id,
    ]);
  }

  /**
   * Extract payment data from submission data.
   *
   * @param array $data
   *   The submission data.
   *
   * @return array
   *   Extracted payment data.
   */
  protected function extractPaymentData(array $data) {
    $payment_data = [];

    // Amount
    $amount_field = $this->configuration['amount_field'];
    if (!empty($data[$amount_field])) {
      $payment_data['amount'] = (float) $data[$amount_field];
    }

    // Payment method
    $method_field = $this->configuration['payment_method_field'];
    if (!empty($data[$method_field])) {
      $payment_data['payment_method'] = $data[$method_field];
    }

    // Transaction ID
    $transaction_field = $this->configuration['transaction_id_field'];
    if (!empty($data[$transaction_field])) {
      $payment_data['transaction_id'] = $data[$transaction_field];
    }

    // Payment proof file
    $proof_field = $this->configuration['payment_proof_field'];
    if (!empty($data[$proof_field])) {
      $fid = is_array($data[$proof_field]) ? reset($data[$proof_field]) : $data[$proof_field];
      $payment_data['payment_proof_fid'] = $fid;
    }

    // Payment date
    $date_field = $this->configuration['payment_date_field'];
    if (!empty($data[$date_field])) {
      $payment_data['payment_date'] = strtotime($data[$date_field]);
    }

    return $payment_data;
  }

}
