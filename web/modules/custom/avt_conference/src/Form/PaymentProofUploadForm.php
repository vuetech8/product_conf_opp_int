<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\PaymentService;

/**
 * Form for uploading payment proof for offline payments.
 */
class PaymentProofUploadForm extends FormBase {

  /**
   * The payment service.
   *
   * @var \Drupal\avt_conference\Service\PaymentService
   */
  protected $paymentService;

  /**
   * The transaction object.
   *
   * @var object
   */
  protected $transaction;

  /**
   * Constructs a PaymentProofUploadForm object.
   *
   * @param \Drupal\avt_conference\Service\PaymentService $payment_service
   *   The payment service.
   */
  public function __construct(PaymentService $payment_service) {
    $this->paymentService = $payment_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.payment_service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'payment_proof_upload_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $transaction = NULL) {
    $this->transaction = $transaction;

    $form['payment_proof'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Payment Proof'),
      '#description' => $this->t('Upload a receipt, screenshot, or other proof of your payment. Accepted formats: PDF, PNG, JPG.'),
      '#upload_location' => 'private://payment_proofs',
      '#upload_validators' => [
        'file_validate_extensions' => ['pdf png jpg jpeg'],
        'file_validate_size' => [5 * 1024 * 1024], // 5MB max
      ],
      '#required' => TRUE,
    ];

    $form['transaction_reference'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Transaction Reference Number'),
      '#description' => $this->t('Enter the bank transaction reference number or payment ID.'),
      '#maxlength' => 255,
    ];

    $form['payment_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Payment Date'),
      '#description' => $this->t('When did you make the payment?'),
      '#required' => TRUE,
      '#default_value' => date('Y-m-d'),
    ];

    $form['notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Additional Notes'),
      '#description' => $this->t('Any additional information about your payment.'),
      '#rows' => 3,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Payment Proof'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_conference.user_dashboard'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $file_id = $form_state->getValue('payment_proof');
    
    if (!empty($file_id)) {
      $file_id = reset($file_id);
      $file = File::load($file_id);
      
      if ($file) {
        // Mark file as permanent.
        $file->setPermanent();
        $file->save();

        // Prepare notes with transaction reference.
        $notes = [];
        if ($transaction_ref = $form_state->getValue('transaction_reference')) {
          $notes[] = 'Transaction Reference: ' . $transaction_ref;
        }
        if ($additional_notes = $form_state->getValue('notes')) {
          $notes[] = $additional_notes;
        }
        $notes_text = implode("\n", $notes);

        // Convert payment date to timestamp.
        $payment_date_str = $form_state->getValue('payment_date');
        $payment_date = strtotime($payment_date_str);

        // Update transaction with payment proof.
        $this->paymentService->updateTransaction($this->transaction->id, [
          'payment_proof_fid' => $file_id,
          'transaction_id' => $form_state->getValue('transaction_reference') ?: NULL,
          'payment_date' => $payment_date,
          'gateway_response' => json_encode([
            'notes' => $notes_text,
            'uploaded_at' => \Drupal::time()->getRequestTime(),
          ]),
          'status' => 'pending_verification',
        ]);

        // Send emails
        $email_service = \Drupal::service('avt_conference.payment_email');
        $updated_transaction = $this->paymentService->getTransaction($this->transaction->id);
        $email_service->sendPendingVerificationEmail($updated_transaction);
        $email_service->notifyAdminPaymentVerificationNeeded($updated_transaction);

        $this->messenger()->addStatus($this->t('Payment proof has been uploaded successfully. Your payment is pending verification by the administrator.'));
        
        $form_state->setRedirect('avt_conference.user_dashboard');
      }
    }
  }

}
