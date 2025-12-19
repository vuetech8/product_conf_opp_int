<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Drupal\avt_conference\Service\PaymentService;

/**
 * Controller for payment processing.
 */
class PaymentController extends ControllerBase {

  /**
   * The payment service.
   *
   * @var \Drupal\avt_conference\Service\PaymentService
   */
  protected $paymentService;

  /**
   * Constructs a PaymentController object.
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
   * Displays the payment page for a registration.
   *
   * @param \Drupal\node\NodeInterface $conference
   *   The conference node.
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   A render array.
   */
  public function paymentPage(NodeInterface $conference, $submission_id) {
    // Load the webform submission.
    $submission = WebformSubmission::load($submission_id);
    
    if (!$submission) {
      throw new NotFoundHttpException('Submission not found.');
    }

    // Verify the current user owns this submission.
    $current_user = $this->currentUser();
    if ($submission->getOwnerId() != $current_user->id()) {
      throw new AccessDeniedHttpException('You do not have permission to access this submission.');
    }

    // Check if payment has already been made.
    $existing_transaction = $this->paymentService->getTransactionByRegistration($submission_id);
    if ($existing_transaction && $existing_transaction->status === 'success') {
      $this->messenger()->addWarning($this->t('Payment has already been completed for this registration.'));
      return new RedirectResponse(Url::fromRoute('avt_conference.user_dashboard')->toString());
    }

    // Payment amount now comes from payment webform submission
    // No longer using field_registration_fee - amount defined in webform

    // Get available payment gateways.
    $gateway_storage = $this->entityTypeManager()->getStorage('payment_gateway_config');
    $gateways = $gateway_storage->loadByProperties(['status' => TRUE]);

    $build = [
      '#theme' => 'payment_page',
      '#conference' => $conference,
      '#submission' => $submission,
      '#gateways' => $gateways,
      '#existing_transaction' => $existing_transaction,
    ];

    return $build;
  }

  /**
   * Initiates payment with the selected gateway.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   * @param \Drupal\node\NodeInterface $conference
   *   The conference node.
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response.
   */
  public function initiatePayment(Request $request, NodeInterface $conference, $submission_id) {
    // Load the webform submission.
    $submission = WebformSubmission::load($submission_id);
    
    if (!$submission) {
      throw new NotFoundHttpException('Submission not found.');
    }

    // Verify the current user owns this submission.
    $current_user = $this->currentUser();
    if ($submission->getOwnerId() != $current_user->id()) {
      throw new AccessDeniedHttpException('You do not have permission to access this submission.');
    }

    // Get payment gateway from request.
    $gateway_id = $request->request->get('payment_gateway');
    $payment_method = $request->request->get('payment_method'); // online or offline
    
    if (!$gateway_id || !$payment_method) {
      $this->messenger()->addError($this->t('Please select a payment method.'));
      return new RedirectResponse(Url::fromRoute('avt_conference.payment_page', [
        'conference' => $conference->id(),
        'submission_id' => $submission_id,
      ])->toString());
    }

    // Get payment amount from webform submission data
    $amount = 0;
    $webform_submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);
    
    if ($webform_submission) {
      $data = $webform_submission->getData();
      $amount = $data['payment_amount'] ?? $data['amount'] ?? $data['registration_fee'] ?? 0;
    }

    // Get currency from gateway config.
    $gateway = $this->entityTypeManager()
      ->getStorage('payment_gateway_config')
      ->load($gateway_id);
    
    if (!$gateway) {
      $this->messenger()->addError($this->t('Invalid payment gateway selected.'));
      return new RedirectResponse(Url::fromRoute('avt_conference.payment_page', [
        'conference' => $conference->id(),
        'submission_id' => $submission_id,
      ])->toString());
    }

    // Create transaction record.
    $transaction_id = $this->paymentService->createTransaction([
      'registration_id' => $submission_id,
      'user_id' => $current_user->id(),
      'conference_id' => $conference->id(),
      'amount' => $amount,
      'currency' => $gateway->getCurrency(),
      'payment_method' => $payment_method === 'offline' ? 'offline' : $gateway->getGatewayType(),
      'status' => 'pending',
    ]);

    if ($payment_method === 'offline') {
      // Redirect to offline payment proof upload page.
      return new RedirectResponse(Url::fromRoute('avt_conference.upload_payment_proof', [
        'transaction_id' => $transaction_id,
      ])->toString());
    }

    // Process online payment based on gateway type.
    $gateway_type = $gateway->getGatewayType();
    
    try {
      switch ($gateway_type) {
        case 'razorpay':
          $result = $this->paymentService->processRazorpayPayment($transaction_id, $gateway);
          break;
        
        case 'paypal':
          $result = $this->paymentService->processPayPalPayment($transaction_id, $gateway);
          break;
        
        case 'stripe':
          $result = $this->paymentService->processStripePayment($transaction_id, $gateway);
          break;
        
        default:
          throw new \Exception('Unsupported payment gateway.');
      }

      if (!empty($result['redirect_url'])) {
        return new RedirectResponse($result['redirect_url']);
      }
      
      $this->messenger()->addError($this->t('Unable to initiate payment. Please try again.'));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Payment error: @message', [
        '@message' => $e->getMessage(),
      ]));
    }

    return new RedirectResponse(Url::fromRoute('avt_conference.payment_page', [
      'conference' => $conference->id(),
      'submission_id' => $submission_id,
    ])->toString());
  }

  /**
   * Handles payment callback from gateway.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   * @param string $gateway_type
   *   The gateway type (razorpay, paypal, stripe).
   *
   * @return array
   *   A render array.
   */
  public function paymentCallback(Request $request, $gateway_type) {
    // Handle gateway-specific callbacks.
    $transaction_data = $request->request->all();
    
    // Log the callback.
    \Drupal::logger('avt_conference')->info('Payment callback received from @gateway: @data', [
      '@gateway' => $gateway_type,
      '@data' => json_encode($transaction_data),
    ]);

    // Update transaction based on callback data.
    // This will be implemented when integrating actual gateway SDKs.
    
    $build = [
      '#markup' => $this->t('Processing payment...'),
    ];

    return $build;
  }

  /**
   * Displays the upload payment proof page for offline payments.
   *
   * @param int $transaction_id
   *   The transaction ID.
   *
   * @return array
   *   A render array.
   */
  public function uploadPaymentProof($transaction_id) {
    $transaction = $this->paymentService->getTransaction($transaction_id);
    
    if (!$transaction) {
      throw new NotFoundHttpException('Transaction not found.');
    }

    // Verify the current user owns this transaction.
    $current_user = $this->currentUser();
    if ($transaction->user_id != $current_user->id()) {
      throw new AccessDeniedHttpException('You do not have permission to access this transaction.');
    }

    $form = $this->formBuilder()->getForm('Drupal\avt_conference\Form\PaymentProofUploadForm', $transaction);

    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['payment-proof-upload']],
      'title' => [
        '#markup' => '<h2>' . $this->t('Upload Payment Proof') . '</h2>',
      ],
      'instructions' => [
        '#markup' => '<p>' . $this->t('Please upload proof of your offline payment (bank transfer receipt, payment screenshot, etc.).') . '</p>',
      ],
      'transaction_info' => [
        '#markup' => '<p><strong>' . $this->t('Amount: @currency @amount', [
          '@currency' => $transaction->currency,
          '@amount' => number_format($transaction->amount, 2),
        ]) . '</strong></p>',
      ],
      'form' => $form,
    ];
  }

}
