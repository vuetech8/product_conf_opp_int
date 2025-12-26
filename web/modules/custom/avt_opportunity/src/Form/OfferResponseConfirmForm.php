<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\avt_opportunity\Service\OfferLetterService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for confirming offer response (accept/reject).
 */
class OfferResponseConfirmForm extends FormBase {

  /**
   * The offer letter service.
   *
   * @var \Drupal\avt_opportunity\Service\OfferLetterService
   */
  protected $offerService;

  /**
   * Constructs the form.
   */
  public function __construct(OfferLetterService $offer_service) {
    $this->offerService = $offer_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_opportunity.offer_letter')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_opportunity_offer_response_confirm_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $token = NULL, $action = NULL) {
    // This form handles the POST from the confirmation pages
    // It's mostly for CSRF protection
    
    $form['token'] = [
      '#type' => 'hidden',
      '#value' => $token,
    ];

    $form['action'] = [
      '#type' => 'hidden',
      '#value' => $action,
    ];

    // Rejection reason (from POST)
    $request = \Drupal::request();
    $rejection_reason = $request->request->get('rejection_reason', '');

    $form['rejection_reason'] = [
      '#type' => 'hidden',
      '#value' => $rejection_reason,
    ];

    // Auto-submit - process immediately
    $this->processResponse($token, $action, $rejection_reason);

    return $form;
  }

  /**
   * Process the response.
   */
  protected function processResponse($token, $action, $rejection_reason = NULL) {
    if ($action === 'accept') {
      $result = $this->offerService->acceptOffer($token);
    }
    elseif ($action === 'reject') {
      $result = $this->offerService->rejectOffer($token, $rejection_reason);
    }
    else {
      $this->messenger()->addError($this->t('Invalid action.'));
      return;
    }

    if ($result['success']) {
      $this->messenger()->addStatus($result['message']);
    }
    else {
      $this->messenger()->addError($result['message']);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Already processed in buildForm
  }

}
