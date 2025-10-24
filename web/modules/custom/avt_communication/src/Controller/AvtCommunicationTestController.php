<?php

namespace Drupal\avt_communication\Controller;

use Drupal\avt_communication\Service\AvtCommunicationService;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Test controller for AVT Communication APIs.
 * 
 * Provides testing interface for both SMS and Email APIs
 * to verify configuration and connectivity.
 */
class AvtCommunicationTestController extends ControllerBase {

  /**
   * The AVT Communication service.
   *
   * @var \Drupal\avt_communication\Service\AvtCommunicationService
   */
  protected $communicationService;

  /**
   * Constructs a new AvtCommunicationTestController.
   */
  public function __construct(AvtCommunicationService $communication_service) {
    $this->communicationService = $communication_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_communication.service')
    );
  }

  /**
   * Test page for communication APIs.
   * 
   * @return array
   *   Render array for the test page.
   */
  public function testPage() {
    $sms_config = $this->communicationService->getSmsConfig();
    $email_config = $this->communicationService->getEmailConfig();
    
    $build = [];

    // Page header
    $build['header'] = [
      '#markup' => '<h1>AVT Communication API Testing</h1><p>Test SMS and Email API connectivity and configuration.</p>',
    ];

    // Service status
    $build['status'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['communication-status']],
    ];

    $sms_status = $this->communicationService->isSmsServiceAvailable();
    $email_status = $this->communicationService->isEmailServiceAvailable();

    $build['status']['sms_status'] = [
      '#markup' => '<div class="status-item ' . ($sms_status ? 'status-ok' : 'status-error') . '">
        <strong>SMS Service:</strong> ' . ($sms_status ? '✓ Available' : '✗ Not Available') . '</div>',
    ];

    $build['status']['email_status'] = [
      '#markup' => '<div class="status-item ' . ($email_status ? 'status-ok' : 'status-error') . '">
        <strong>Email Service:</strong> ' . ($email_status ? '✓ Available' : '✗ Not Available') . '</div>',
    ];

    // SMS Test Form
    if ($sms_status) {
      $build['sms_test'] = [
        '#type' => 'details',
        '#title' => $this->t('Test SMS API'),
        '#open' => TRUE,
      ];

      $build['sms_test']['sms_phone'] = [
        '#type' => 'tel',
        '#title' => $this->t('Test Phone Number'),
        '#description' => $this->t('Enter phone number to send test SMS (format: 9497265942)'),
        '#placeholder' => '9497265942',
        '#required' => TRUE,
        '#attributes' => ['id' => 'test-sms-phone'],
      ];

      $build['sms_test']['sms_message'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Test Message/OTP'),
        '#description' => $this->t('Test message or OTP to send'),
        '#default_value' => 'TEST' . rand(100, 999),
        '#attributes' => ['id' => 'test-sms-message'],
      ];

      $build['sms_test']['sms_submit'] = [
        '#type' => 'button',
        '#value' => $this->t('Send Test SMS'),
        '#attributes' => [
          'class' => ['button', 'button--primary'],
          'onclick' => 'testSmsApi(); return false;',
        ],
      ];

      $build['sms_test']['sms_result'] = [
        '#markup' => '<div id="sms-test-result" class="test-result"></div>',
      ];

      // SMS Configuration Display
      $build['sms_config'] = [
        '#type' => 'details',
        '#title' => $this->t('SMS Configuration'),
        '#open' => FALSE,
      ];

      $build['sms_config']['config_table'] = [
        '#type' => 'table',
        '#header' => [$this->t('Setting'), $this->t('Value')],
        '#rows' => [
          [$this->t('API URL'), $sms_config['api_url']],
          [$this->t('Header'), $sms_config['header']],
          [$this->t('Entity ID'), $sms_config['entity_id']],
          [$this->t('Default Template ID'), $sms_config['default_template_id']],
          [$this->t('Message Type'), $sms_config['message_type']],
          [$this->t('Bearer Token'), $sms_config['bearer_token']], // Already masked in service
          [$this->t('Timeout'), $sms_config['timeout'] . ' seconds'],
        ],
      ];
    }

    // Email Test Form  
    if ($email_status) {
      $build['email_test'] = [
        '#type' => 'details',
        '#title' => $this->t('Test Email API'),
        '#open' => TRUE,
      ];

      $build['email_test']['email_address'] = [
        '#type' => 'email',
        '#title' => $this->t('Test Email Address'),
        '#description' => $this->t('Enter email address to send test email'),
        '#placeholder' => 'test@example.com',
        '#required' => TRUE,
        '#attributes' => ['id' => 'test-email-address'],
      ];

      $build['email_test']['email_subject'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Test Subject'),
        '#description' => $this->t('Email subject for test'),
        '#default_value' => 'AVT Communication Test - ' . date('Y-m-d H:i:s'),
        '#attributes' => ['id' => 'test-email-subject'],
      ];

      $build['email_test']['email_submit'] = [
        '#type' => 'button',
        '#value' => $this->t('Send Test Email'),
        '#attributes' => [
          'class' => ['button', 'button--primary'],
          'onclick' => 'testEmailApi(); return false;',
        ],
      ];

      $build['email_test']['email_result'] = [
        '#markup' => '<div id="email-test-result" class="test-result"></div>',
      ];

      // Email Configuration Display
      $build['email_config'] = [
        '#type' => 'details',
        '#title' => $this->t('Email Configuration'),
        '#open' => FALSE,
      ];

      $build['email_config']['config_table'] = [
        '#type' => 'table',
        '#header' => [$this->t('Setting'), $this->t('Value')],
        '#rows' => [
          [$this->t('API URL'), $email_config['api_url']],
          [$this->t('Default From'), $email_config['default_from']],
          [$this->t('Default From Name'), $email_config['default_from_name']],
          [$this->t('Default BCC'), $email_config['default_bcc_id'] ?: 'None'],
          [$this->t('Default BCC Name'), $email_config['default_bcc_name'] ?: 'None'],
          [$this->t('Timeout'), $email_config['timeout'] . ' seconds'],
          [$this->t('Fallback to Drupal'), $email_config['fallback_to_drupal'] ? 'Yes' : 'No'],
        ],
      ];
    }

    // Navigation links
    $build['links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['action-links']],
    ];

    $build['links']['settings_link'] = [
      '#type' => 'link',
      '#title' => $this->t('← Back to Settings'),
      '#url' => Url::fromRoute('avt_communication.settings'),
      '#attributes' => ['class' => ['button']],
    ];

    // Add CSS and JavaScript
    $build['#attached']['library'][] = 'core/drupal.ajax';
    $build['#attached']['library'][] = 'core/drupalSettings';
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .communication-status { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
          .status-item { margin: 10px 0; padding: 10px; border-radius: 3px; }
          .status-ok { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
          .status-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
          .test-result { margin: 15px 0; padding: 10px; border-radius: 3px; min-height: 30px; }
          .test-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
          .test-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
          .test-loading { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
          .action-links { margin: 20px 0; }
        ',
      ],
      'avt-communication-test-styles',
    ];

    // Generate JavaScript configuration using JSON encoding for safety
    $js_config = [
      'smsTestUrl' => Url::fromRoute('avt_communication.test_sms')->toString(),
      'emailTestUrl' => Url::fromRoute('avt_communication.test_email')->toString(),
    ];

    // Use Drupal's drupalSettings to safely pass configuration
    $build['#attached']['drupalSettings']['avtTestConfig'] = $js_config;

    // Add JavaScript inline for better control over HTML encoding
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => 'function testSmsApi(){var phone=document.getElementById("test-sms-phone").value,message=document.getElementById("test-sms-message").value,resultDiv=document.getElementById("sms-test-result");if(!phone){resultDiv.innerHTML="<div class=\\"test-error\\">Please enter a phone number</div>";return}resultDiv.innerHTML="<div class=\\"test-loading\\">Testing SMS API... Please wait.</div>";fetch(drupalSettings.avtTestConfig.smsTestUrl,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({phone:phone,message:message})}).then(function(response){return response.json()}).then(function(data){if(data.success){resultDiv.innerHTML="<div class=\\"test-success\\"><strong>SMS Test Success!</strong><br>"+data.message+"<br><small>Response: "+(data.response||"OK")+"</small></div>"}else{resultDiv.innerHTML="<div class=\\"test-error\\"><strong>SMS Test Failed!</strong><br>"+data.message+"</div>"}}).catch(function(error){resultDiv.innerHTML="<div class=\\"test-error\\"><strong>SMS Test Error!</strong><br>Request failed: "+error.message+"</div>"})}function testEmailApi(){var email=document.getElementById("test-email-address").value,subject=document.getElementById("test-email-subject").value,resultDiv=document.getElementById("email-test-result");if(!email){resultDiv.innerHTML="<div class=\\"test-error\\">Please enter an email address</div>";return}resultDiv.innerHTML="<div class=\\"test-loading\\">Testing Email API... Please wait.</div>";fetch(drupalSettings.avtTestConfig.emailTestUrl,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({email:email,subject:subject})}).then(function(response){return response.json()}).then(function(data){if(data.success){resultDiv.innerHTML="<div class=\\"test-success\\"><strong>Email Test Success!</strong><br>"+data.message+"<br><small>Check the inbox for test email.</small></div>"}else{resultDiv.innerHTML="<div class=\\"test-error\\"><strong>Email Test Failed!</strong><br>"+data.message+"</div>"}}).catch(function(error){resultDiv.innerHTML="<div class=\\"test-error\\"><strong>Email Test Error!</strong><br>Request failed: "+error.message+"</div>"})}',
        '#attributes' => ['type' => 'text/javascript'],
      ],
      'avt-communication-test-script',
    ];

    return $build;
  }

  /**
   * Test SMS API endpoint.
   * 
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   * 
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with test results.
   */
  public function testSms(Request $request) {
    if (!$request->isMethod('POST')) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    $phone = $data['phone'] ?? '';
    $message = $data['message'] ?? 'TEST123';

    if (empty($phone)) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Phone number is required']);
    }

    try {
      $result = $this->communicationService->testSmsApi($phone);
      return new JsonResponse($result);
    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'SMS test failed: ' . $e->getMessage(),
        'method' => 'test_exception'
      ]);
    }
  }

  /**
   * Test Email API endpoint.
   * 
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   * 
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with test results.
   */
  public function testEmail(Request $request) {
    if (!$request->isMethod('POST')) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    $email = $data['email'] ?? '';
    $subject = $data['subject'] ?? 'AVT Communication Test - ' . date('Y-m-d H:i:s');

    if (empty($email)) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Email address is required']);
    }

    try {
      $result = $this->communicationService->testEmailApi($email);
      return new JsonResponse($result);
    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Email test failed: ' . $e->getMessage(),
        'method' => 'test_exception'
      ]);
    }
  }

}