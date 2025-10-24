<?php

namespace Drupal\avt_communication\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for AVT Communication settings.
 * 
 * This form allows administrators to configure both SMS and Email API
 * settings for the universal communication system.
 */
class AvtCommunicationSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_communication_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_communication.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_communication.settings');

    $form['description'] = [
      '#markup' => '<p><strong>AVT Communication Module</strong> - Universal SMS and Email API configuration for all projects.</p>',
    ];

    // SMS Configuration
    $form['sms'] = [
      '#type' => 'details',
      '#title' => $this->t('SMS Configuration (BSNL API)'),
      '#open' => TRUE,
    ];

    $form['sms']['sms_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable SMS Service'),
      '#default_value' => $config->get('sms.enabled') ?? TRUE,
      '#description' => $this->t('Enable or disable SMS functionality.'),
    ];

    $form['sms']['sms_api_url'] = [
      '#type' => 'url',
      '#title' => $this->t('SMS API URL'),
      '#default_value' => $config->get('sms.api_url') ?? 'https://bulksms.bsnl.in:5010/api/Send_SMS',
      '#description' => $this->t('BSNL SMS API endpoint URL.'),
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['sms']['sms_bearer_token'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Bearer Token'),
      '#default_value' => $config->get('sms.bearer_token') ?? '',
      '#description' => $this->t('JWT Bearer token for BSNL SMS API authentication.'),
      '#rows' => 3,
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['sms']['sms_header'] = [
      '#type' => 'textfield',
      '#title' => $this->t('SMS Header/Sender ID'),
      '#default_value' => $config->get('sms.header') ?? 'IISTSV',
      '#description' => $this->t('SMS sender ID or header (6 characters max).'),
      '#maxlength' => 6,
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['sms']['sms_entity_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Entity ID'),
      '#default_value' => $config->get('sms.entity_id') ?? '1401420290000068974',
      '#description' => $this->t('DLT Entity ID for SMS compliance.'),
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['sms']['sms_default_template_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default Template ID'),
      '#default_value' => $config->get('sms.default_template_id') ?? '1407173691510025873',
      '#description' => $this->t('Default SMS template ID for OTP messages.'),
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['sms']['sms_message_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Default Message Type'),
      '#options' => [
        'TXN' => 'TXN - Transactional',
        'SE' => 'SE - Service Explicit',
        'SI' => 'SI - Service Implicit',
        'PML' => 'PML - Promotional',
      ],
      '#default_value' => $config->get('sms.message_type') ?? 'SI',
      '#description' => $this->t('Default SMS message type for classification.'),
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['sms']['sms_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Request Timeout (seconds)'),
      '#default_value' => $config->get('sms.timeout') ?? 30,
      '#description' => $this->t('Timeout for SMS API requests.'),
      '#min' => 5,
      '#max' => 120,
      '#states' => [
        'visible' => [
          ':input[name="sms_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Email Configuration
    $form['email'] = [
      '#type' => 'details',
      '#title' => $this->t('Email Configuration (Custom API)'),
      '#open' => TRUE,
    ];

    $form['email']['email_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Email Service'),
      '#default_value' => $config->get('email.enabled') ?? TRUE,
      '#description' => $this->t('Enable or disable Email functionality.'),
    ];

    $form['email']['email_api_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Email API URL'),
      '#default_value' => $config->get('email.api_url') ?? 'http://172.20.10.112/mailapi/email_api.php',
      '#description' => $this->t('Custom Email API endpoint URL.'),
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['email']['email_default_from'] = [
      '#type' => 'email',
      '#title' => $this->t('Default From Email'),
      '#default_value' => $config->get('email.default_from') ?? 'noreply@iist.ac.in',
      '#description' => $this->t('Default sender email address.'),
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['email']['email_default_from_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default From Name'),
      '#default_value' => $config->get('email.default_from_name') ?? 'IIST Communications',
      '#description' => $this->t('Default sender name.'),
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['email']['email_default_bcc_id'] = [
      '#type' => 'email',
      '#title' => $this->t('Default BCC Email'),
      '#default_value' => $config->get('email.default_bcc_id') ?? '',
      '#description' => $this->t('Optional default BCC email address.'),
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['email']['email_default_bcc_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default BCC Name'),
      '#default_value' => $config->get('email.default_bcc_name') ?? '',
      '#description' => $this->t('Optional default BCC name.'),
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['email']['email_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Request Timeout (seconds)'),
      '#default_value' => $config->get('email.timeout') ?? 30,
      '#description' => $this->t('Timeout for Email API requests.'),
      '#min' => 5,
      '#max' => 120,
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['email']['email_fallback_to_drupal'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Fallback to Drupal Mail'),
      '#default_value' => $config->get('email.fallback_to_drupal') ?? TRUE,
      '#description' => $this->t('Use Drupal\'s mail system if Email API fails.'),
      '#states' => [
        'visible' => [
          ':input[name="email_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Usage Examples
    $form['usage'] = [
      '#type' => 'details',
      '#title' => $this->t('Usage Examples'),
      '#open' => FALSE,
    ];

    $form['usage']['examples'] = [
      '#markup' => '
        <h4>Global Helper Functions:</h4>
        <pre><code>
// Send SMS
$result = avt_send_sms("9497265942", "Hello World");

// Send Email  
$result = avt_send_email("user@example.com", "Subject", "Body");

// Send OTP
$result = avt_send_otp("9497265942", "123456");

// Send Both SMS and Email
$result = avt_send_both([
  "phone" => "9497265942",
  "email" => "user@example.com",
  "name" => "John Doe"
], [
  "sms" => "Your OTP is 123456", 
  "email_subject" => "OTP Code",
  "email_body" => "Your verification code is 123456"
]);
        </code></pre>
        
        <h4>Using Helper Class:</h4>
        <pre><code>
use Drupal\\avt_communication\\Helper\\AvtCommunicationHelper;

$result = AvtCommunicationHelper::sendSms("9497265942", "Message");
$result = AvtCommunicationHelper::sendEmail("user@example.com", "Subject", "Body");
        </code></pre>
        
        <h4>Using Service:</h4>
        <pre><code>
$service = \\Drupal::service("avt_communication.service");
$result = $service->sendSms("9497265942", "Message");
$result = $service->sendEmail("user@example.com", "Subject", "Body");
        </code></pre>
      ',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    // Validate SMS settings if SMS is enabled
    if ($values['sms_enabled']) {
      if (empty($values['sms_api_url'])) {
        $form_state->setErrorByName('sms_api_url', $this->t('SMS API URL is required when SMS service is enabled.'));
      }
      if (empty($values['sms_bearer_token'])) {
        $form_state->setErrorByName('sms_bearer_token', $this->t('Bearer Token is required when SMS service is enabled.'));
      }
    }

    // Validate Email settings if Email is enabled
    if ($values['email_enabled']) {
      if (empty($values['email_api_url'])) {
        $form_state->setErrorByName('email_api_url', $this->t('Email API URL is required when Email service is enabled.'));
      }
      if (!empty($values['email_default_bcc_id']) && !filter_var($values['email_default_bcc_id'], FILTER_VALIDATE_EMAIL)) {
        $form_state->setErrorByName('email_default_bcc_id', $this->t('Please enter a valid BCC email address.'));
      }
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    
    $this->config('avt_communication.settings')
      ->set('sms.enabled', $values['sms_enabled'])
      ->set('sms.api_url', $values['sms_api_url'])
      ->set('sms.bearer_token', $values['sms_bearer_token'])
      ->set('sms.header', $values['sms_header'])
      ->set('sms.entity_id', $values['sms_entity_id'])
      ->set('sms.default_template_id', $values['sms_default_template_id'])
      ->set('sms.message_type', $values['sms_message_type'])
      ->set('sms.timeout', $values['sms_timeout'])
      ->set('email.enabled', $values['email_enabled'])
      ->set('email.api_url', $values['email_api_url'])
      ->set('email.default_from', $values['email_default_from'])
      ->set('email.default_from_name', $values['email_default_from_name'])
      ->set('email.default_bcc_id', $values['email_default_bcc_id'])
      ->set('email.default_bcc_name', $values['email_default_bcc_name'])
      ->set('email.timeout', $values['email_timeout'])
      ->set('email.fallback_to_drupal', $values['email_fallback_to_drupal'])
      ->save();

    $this->messenger()->addMessage($this->t('AVT Communication settings saved successfully.'));
    
    parent::submitForm($form, $form_state);
  }

}