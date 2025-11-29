<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\PaymentService;

/**
 * Form for verifying offline payment.
 */
class VerifyPaymentForm extends ConfirmFormBase {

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
   * Constructs a VerifyPaymentForm object.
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
    return 'verify_payment_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $transaction_id = NULL) {
    $this->transaction = $this->paymentService->getTransaction($transaction_id);

    if (!$this->transaction) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to verify this payment?');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Transaction ID: @id<br>Amount: @currency @amount<br>User: @user', [
      '@id' => $this->transaction->id,
      '@currency' => $this->transaction->currency,
      '@amount' => number_format($this->transaction->amount, 2),
      '@user' => $this->transaction->user_id,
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
    $current_user = $this->currentUser();
    
    $this->paymentService->verifyOfflinePayment(
      $this->transaction->id,
      $current_user->id()
    );

    // Send verification email
    $email_service = \Drupal::service('avt_conference.payment_email');
    $updated_transaction = $this->paymentService->getTransaction($this->transaction->id);
    $email_service->sendPaymentVerifiedEmail($updated_transaction);
    $email_service->sendPaymentReceipt($updated_transaction);

    $this->messenger()->addStatus($this->t('Payment has been verified successfully. Confirmation email sent.'));
    
    $form_state->setRedirect('avt_conference.payment_transactions');
  }

}
