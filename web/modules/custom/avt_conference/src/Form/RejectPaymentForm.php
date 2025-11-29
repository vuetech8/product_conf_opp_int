<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\PaymentService;

/**
 * Form for rejecting offline payment.
 */
class RejectPaymentForm extends ConfirmFormBase {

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
   * Constructs a RejectPaymentForm object.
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
    return 'reject_payment_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $transaction_id = NULL) {
    $this->transaction = $this->paymentService->getTransaction($transaction_id);

    if (!$this->transaction) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    $form = parent::buildForm($form, $form_state);

    $form['reason'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reason for Rejection'),
      '#required' => TRUE,
      '#description' => $this->t('Please provide a reason for rejecting this payment.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to reject this payment?');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Transaction ID: @id<br>Amount: @currency @amount<br>This action cannot be undone.', [
      '@id' => $this->transaction->id,
      '@currency' => $this->transaction->currency,
      '@amount' => number_format($this->transaction->amount, 2),
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('avt_conference.transaction_details', [
      'transaction_id' => $this->transaction->id,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $reason = $form_state->getValue('reason');
    
    $this->paymentService->updateTransaction($this->transaction->id, [
      'status' => 'failed',
      'gateway_response' => json_encode([
        'rejection_reason' => $reason,
        'rejected_by' => $this->currentUser()->id(),
        'rejected_at' => time(),
      ]),
    ]);

    // Send rejection email
    $email_service = \Drupal::service('avt_conference.payment_email');
    $updated_transaction = $this->paymentService->getTransaction($this->transaction->id);
    $email_service->sendPaymentFailedEmail($updated_transaction);

    $this->messenger()->addStatus($this->t('Payment has been rejected. Notification email sent.'));
    
    $form_state->setRedirect('avt_conference.payment_transactions');
  }

}
