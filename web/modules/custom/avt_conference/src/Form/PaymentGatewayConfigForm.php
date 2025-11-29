<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form handler for the PaymentGatewayConfig entity add and edit forms.
 */
class PaymentGatewayConfigForm extends EntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);

    /** @var \Drupal\avt_conference\Entity\PaymentGatewayConfig $payment_gateway_config */
    $payment_gateway_config = $this->entity;

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#maxlength' => 255,
      '#default_value' => $payment_gateway_config->label(),
      '#description' => $this->t('Label for the Payment Gateway configuration.'),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#default_value' => $payment_gateway_config->id(),
      '#machine_name' => [
        'exists' => '\Drupal\avt_conference\Entity\PaymentGatewayConfig::load',
      ],
      '#disabled' => !$payment_gateway_config->isNew(),
    ];

    $form['gateway_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Gateway Type'),
      '#options' => [
        'razorpay' => $this->t('Razorpay'),
        'paypal' => $this->t('PayPal'),
        'stripe' => $this->t('Stripe'),
      ],
      '#default_value' => $payment_gateway_config->getGatewayType(),
      '#required' => TRUE,
      '#description' => $this->t('Select the payment gateway provider.'),
    ];

    $form['api_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API Key'),
      '#default_value' => $payment_gateway_config->getApiKey(),
      '#required' => TRUE,
      '#description' => $this->t('The API key provided by your payment gateway.'),
    ];

    $form['api_secret'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API Secret'),
      '#default_value' => $payment_gateway_config->get('api_secret'),
      '#required' => TRUE,
      '#description' => $this->t('The API secret provided by your payment gateway. Keep this confidential.'),
    ];

    $form['webhook_secret'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Webhook Secret'),
      '#default_value' => $payment_gateway_config->get('webhook_secret'),
      '#description' => $this->t('The webhook secret for verifying payment callbacks (if applicable).'),
    ];

    $form['test_mode'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Test Mode'),
      '#default_value' => $payment_gateway_config->isTestMode(),
      '#description' => $this->t('Enable test mode for development and testing. No real transactions will be processed.'),
    ];

    $form['currency'] = [
      '#type' => 'select',
      '#title' => $this->t('Currency'),
      '#options' => [
        'INR' => $this->t('Indian Rupee (INR)'),
        'USD' => $this->t('US Dollar (USD)'),
        'EUR' => $this->t('Euro (EUR)'),
        'GBP' => $this->t('British Pound (GBP)'),
      ],
      '#default_value' => $payment_gateway_config->getCurrency(),
      '#required' => TRUE,
      '#description' => $this->t('The currency to use for transactions.'),
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#default_value' => $payment_gateway_config->status(),
      '#description' => $this->t('Enable this payment gateway for use.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $payment_gateway_config = $this->entity;
    $status = $payment_gateway_config->save();

    if ($status === SAVED_NEW) {
      $this->messenger()->addStatus($this->t('Created the %label Payment Gateway configuration.', [
        '%label' => $payment_gateway_config->label(),
      ]));
    }
    else {
      $this->messenger()->addStatus($this->t('Saved the %label Payment Gateway configuration.', [
        '%label' => $payment_gateway_config->label(),
      ]));
    }

    $form_state->setRedirectUrl($payment_gateway_config->toUrl('collection'));
  }

}
