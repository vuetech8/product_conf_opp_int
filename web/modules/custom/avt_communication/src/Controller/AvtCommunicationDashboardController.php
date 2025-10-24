<?php

namespace Drupal\avt_communication\Controller;

use Drupal\avt_communication\Service\AvtCommunicationService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * AVT Communication Dashboard Controller.
 * 
 * Provides a comprehensive dashboard for managing SMS and Email APIs
 * with configuration, testing, and monitoring capabilities.
 */
class AvtCommunicationDashboardController extends ControllerBase {

  /**
   * The AVT Communication service.
   *
   * @var \Drupal\avt_communication\Service\AvtCommunicationService
   */
  protected $communicationService;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new AvtCommunicationDashboardController.
   */
  public function __construct(AvtCommunicationService $communication_service, ConfigFactoryInterface $config_factory) {
    $this->communicationService = $communication_service;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_communication.service'),
      $container->get('config.factory')
    );
  }

  /**
   * Main dashboard page.
   */
  public function dashboard() {
    $config = $this->configFactory->get('avt_communication.settings');
    $sms_config = $this->communicationService->getSmsConfig();
    $email_config = $this->communicationService->getEmailConfig();
    
    $build = [];

    // Dashboard Header
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-header']],
    ];

    $build['header']['title'] = [
      '#markup' => '<h1>🚀 AVT Communication Dashboard</h1>
                   <p class="dashboard-subtitle">Universal SMS & Email API Management System</p>',
    ];

    // Service Status Cards
    $build['status_cards'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['status-cards-container']],
    ];

    $sms_status = $this->communicationService->isSmsServiceAvailable();
    $email_status = $this->communicationService->isEmailServiceAvailable();

    // SMS Status Card
    $build['status_cards']['sms_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['status-card', $sms_status ? 'status-active' : 'status-inactive']],
    ];

    $build['status_cards']['sms_card']['content'] = [
      '#markup' => '
        <div class="status-card-header">
          <h3>📱 SMS Service (BSNL)</h3>
          <span class="status-badge ' . ($sms_status ? 'active' : 'inactive') . '">' 
            . ($sms_status ? 'ACTIVE' : 'INACTIVE') . '</span>
        </div>
        <div class="status-card-body">
          <p><strong>API URL:</strong> ' . ($sms_config['api_url'] ?? 'Not configured') . '</p>
          <p><strong>Header:</strong> ' . ($sms_config['header'] ?? 'Not set') . '</p>
          <p><strong>Entity ID:</strong> ' . ($sms_config['entity_id'] ?? 'Not set') . '</p>
        </div>
      ',
    ];

    // Email Status Card
    $build['status_cards']['email_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['status-card', $email_status ? 'status-active' : 'status-inactive']],
    ];

    $build['status_cards']['email_card']['content'] = [
      '#markup' => '
        <div class="status-card-header">
          <h3>📧 Email Service</h3>
          <span class="status-badge ' . ($email_status ? 'active' : 'inactive') . '">' 
            . ($email_status ? 'ACTIVE' : 'inactive') . '</span>
        </div>
        <div class="status-card-body">
          <p><strong>API URL:</strong> ' . ($email_config['api_url'] ?? 'Not configured') . '</p>
          <p><strong>From:</strong> ' . ($email_config['default_from'] ?? 'Not set') . '</p>
          <p><strong>From Name:</strong> ' . ($email_config['default_from_name'] ?? 'Not set') . '</p>
        </div>
      ',
    ];

    // Configuration Section
    $build['config_section'] = [
      '#type' => 'details',
      '#title' => $this->t('⚙️ API Configuration'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['config-section']],
    ];

    // SMS Configuration Form
    $build['config_section']['sms_config'] = [
      '#type' => 'details',
      '#title' => $this->t('📱 SMS API Configuration'),
      '#open' => !$sms_status,
      '#attributes' => ['class' => ['api-config-form']],
    ];

    $build['config_section']['sms_config']['sms_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable SMS Service'),
      '#default_value' => $config->get('sms.enabled') ?? TRUE,
      '#attributes' => ['id' => 'sms-enabled'],
    ];

    $build['config_section']['sms_config']['sms_api_url'] = [
      '#type' => 'url',
      '#title' => $this->t('SMS API URL'),
      '#default_value' => $config->get('sms.api_url') ?? 'https://bulksms.bsnl.in:5010/api/Send_SMS',
      '#description' => $this->t('BSNL SMS API endpoint URL'),
      '#attributes' => ['id' => 'sms-api-url'],
      '#required' => TRUE,
    ];

    $build['config_section']['sms_config']['sms_bearer_token'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Bearer Token'),
      '#default_value' => $config->get('sms.bearer_token') ?? '',
      '#description' => $this->t('JWT Bearer token for authentication'),
      '#attributes' => ['id' => 'sms-bearer-token'],
      '#rows' => 3,
      '#required' => TRUE,
    ];

    $build['config_section']['sms_config']['sms_header'] = [
      '#type' => 'textfield',
      '#title' => $this->t('SMS Header/Sender ID'),
      '#default_value' => $config->get('sms.header') ?? 'IISTSV',
      '#description' => $this->t('SMS sender ID (6 characters max)'),
      '#attributes' => ['id' => 'sms-header'],
      '#maxlength' => 6,
    ];

    $build['config_section']['sms_config']['sms_entity_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Entity ID'),
      '#default_value' => $config->get('sms.entity_id') ?? '1401420290000068974',
      '#description' => $this->t('DLT Entity ID for compliance'),
      '#attributes' => ['id' => 'sms-entity-id'],
    ];

    $build['config_section']['sms_config']['sms_template_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default Template ID'),
      '#default_value' => $config->get('sms.default_template_id') ?? '1407173691510025873',
      '#description' => $this->t('Default SMS template ID'),
      '#attributes' => ['id' => 'sms-template-id'],
    ];

    $build['config_section']['sms_config']['sms_save'] = [
      '#type' => 'button',
      '#value' => $this->t('💾 Save SMS Configuration'),
      '#attributes' => [
        'class' => ['btn', 'btn-primary', 'config-save-btn'],
        'onclick' => 'saveSmsConfig(); return false;',
      ],
    ];

    // Email Configuration Form
    $build['config_section']['email_config'] = [
      '#type' => 'details',
      '#title' => $this->t('📧 Email API Configuration'),
      '#open' => !$email_status,
      '#attributes' => ['class' => ['api-config-form']],
    ];

    $build['config_section']['email_config']['email_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Email Service'),
      '#default_value' => $config->get('email.enabled') ?? TRUE,
      '#attributes' => ['id' => 'email-enabled'],
    ];

    $build['config_section']['email_config']['email_api_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Email API URL'),
      '#default_value' => $config->get('email.api_url') ?? 'http://172.20.10.112/mailapi/email_api.php',
      '#description' => $this->t('Custom Email API endpoint URL'),
      '#attributes' => ['id' => 'email-api-url'],
      '#required' => TRUE,
    ];

    $build['config_section']['email_config']['email_from'] = [
      '#type' => 'email',
      '#title' => $this->t('Default From Email'),
      '#default_value' => $config->get('email.default_from') ?? 'noreply@iist.ac.in',
      '#description' => $this->t('Default sender email address'),
      '#attributes' => ['id' => 'email-from'],
    ];

    $build['config_section']['email_config']['email_from_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default From Name'),
      '#default_value' => $config->get('email.default_from_name') ?? 'IIST Communications',
      '#description' => $this->t('Default sender name'),
      '#attributes' => ['id' => 'email-from-name'],
    ];

    $build['config_section']['email_config']['email_timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Request Timeout (seconds)'),
      '#default_value' => $config->get('email.timeout') ?? 30,
      '#description' => $this->t('API request timeout'),
      '#attributes' => ['id' => 'email-timeout'],
      '#min' => 5,
      '#max' => 120,
    ];

    $build['config_section']['email_config']['email_save'] = [
      '#type' => 'button',
      '#value' => $this->t('💾 Save Email Configuration'),
      '#attributes' => [
        'class' => ['btn', 'btn-primary', 'config-save-btn'],
        'onclick' => 'saveEmailConfig(); return false;',
      ],
    ];

    // Testing Section
    $build['testing_section'] = [
      '#type' => 'details',
      '#title' => $this->t('🧪 API Testing Center'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['testing-section']],
    ];

    // SMS Testing
    $build['testing_section']['sms_test'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['test-panel', 'sms-test-panel']],
    ];

    $build['testing_section']['sms_test']['header'] = [
      '#markup' => '<h3>📱 SMS API Testing</h3>',
    ];

    $build['testing_section']['sms_test']['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Test Phone Number'),
      '#placeholder' => '9497265942',
      '#description' => $this->t('Enter phone number to test SMS (10 digits)'),
      '#attributes' => ['id' => 'test-sms-phone', 'class' => ['test-input']],
    ];

    $build['testing_section']['sms_test']['message'] = [
      '#type' => 'textfield',
      '#title' => $this->t('SMS Message'),
      '#default_value' => 'TEST' . rand(100, 999),
      '#description' => $this->t('Test message to send'),
      '#attributes' => ['id' => 'test-sms-message', 'class' => ['test-input']],
    ];

    $build['testing_section']['sms_test']['template_vars'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Template Variables (JSON)'),
      '#placeholder' => '{"otp": "123456", "name": "John Doe"}',
      '#description' => $this->t('Optional: Template variables in JSON format'),
      '#attributes' => ['id' => 'test-sms-vars', 'class' => ['test-input']],
      '#rows' => 3,
    ];

    $build['testing_section']['sms_test']['buttons'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['test-buttons']],
    ];

    $build['testing_section']['sms_test']['buttons']['test'] = [
      '#type' => 'button',
      '#value' => $this->t('🚀 Test SMS API'),
      '#attributes' => [
        'class' => ['btn', 'btn-test', 'btn-sms'],
        'onclick' => 'testSmsApi(); return false;',
      ],
    ];

    $build['testing_section']['sms_test']['result'] = [
      '#markup' => '<div id="sms-test-result" class="test-result"></div>',
    ];

    // Email Testing
    $build['testing_section']['email_test'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['test-panel', 'email-test-panel']],
    ];

    $build['testing_section']['email_test']['header'] = [
      '#markup' => '<h3>📧 Email API Testing</h3>',
    ];

    $build['testing_section']['email_test']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Test Email Address'),
      '#placeholder' => 'test@example.com',
      '#description' => $this->t('Enter email address to test'),
      '#attributes' => ['id' => 'test-email-address', 'class' => ['test-input']],
    ];

    $build['testing_section']['email_test']['subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Subject'),
      '#default_value' => 'AVT Communication Test - ' . date('Y-m-d H:i:s'),
      '#description' => $this->t('Email subject line'),
      '#attributes' => ['id' => 'test-email-subject', 'class' => ['test-input']],
    ];

    $build['testing_section']['email_test']['body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Email Body'),
      '#default_value' => '<h2>Test Email</h2><p>This is a test email from AVT Communication Dashboard.</p><p>If you received this, the Email API is working correctly!</p>',
      '#description' => $this->t('Email body content (HTML supported)'),
      '#attributes' => ['id' => 'test-email-body', 'class' => ['test-input']],
      '#rows' => 5,
    ];

    $build['testing_section']['email_test']['format_html'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Format as Professional Email'),
      '#default_value' => TRUE,
      '#description' => $this->t('Apply IIST branding and professional formatting'),
      '#attributes' => ['id' => 'test-email-format'],
    ];

    $build['testing_section']['email_test']['buttons'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['test-buttons']],
    ];

    $build['testing_section']['email_test']['buttons']['test'] = [
      '#type' => 'button',
      '#value' => $this->t('🚀 Test Email API'),
      '#attributes' => [
        'class' => ['btn', 'btn-test', 'btn-email'],
        'onclick' => 'testEmailApi(); return false;',
      ],
    ];

    $build['testing_section']['email_test']['result'] = [
      '#markup' => '<div id="email-test-result" class="test-result"></div>',
    ];

    // Quick Actions
    $build['quick_actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['quick-actions']],
    ];

    $build['quick_actions']['header'] = [
      '#markup' => '<h3>⚡ Quick Actions</h3>',
    ];

    $build['quick_actions']['buttons'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['action-buttons']],
    ];

    $build['quick_actions']['buttons']['refresh'] = [
      '#type' => 'button',
      '#value' => $this->t('🔄 Refresh Status'),
      '#attributes' => [
        'class' => ['btn', 'btn-secondary'],
        'onclick' => 'location.reload(); return false;',
      ],
    ];

    $build['quick_actions']['buttons']['logs'] = [
      '#type' => 'link',
      '#title' => $this->t('📋 View Logs'),
      '#url' => Url::fromRoute('dblog.overview', [], ['query' => ['type' => 'avt_communication']]),
      '#attributes' => ['class' => ['btn', 'btn-info'], 'target' => '_blank'],
    ];

    $build['quick_actions']['buttons']['settings'] = [
      '#type' => 'link',
      '#title' => $this->t('⚙️ Advanced Settings'),
      '#url' => Url::fromRoute('avt_communication.settings'),
      '#attributes' => ['class' => ['btn', 'btn-outline']],
    ];

    // Add CSS and JavaScript
    $this->addDashboardAssets($build);

    return $build;
  }

  /**
   * Save SMS configuration via AJAX.
   */
  public function saveSmsConfig(Request $request) {
    if (!$request->isMethod('POST')) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    
    try {
      $config = $this->configFactory->getEditable('avt_communication.settings');
      
      $config
        ->set('sms.enabled', !empty($data['enabled']))
        ->set('sms.api_url', $data['api_url'] ?? '')
        ->set('sms.bearer_token', $data['bearer_token'] ?? '')
        ->set('sms.header', $data['header'] ?? '')
        ->set('sms.entity_id', $data['entity_id'] ?? '')
        ->set('sms.default_template_id', $data['template_id'] ?? '')
        ->save();

      // Clear cache to reload service with new config
      \Drupal::service('cache.render')->invalidateAll();

      return new JsonResponse([
        'success' => TRUE,
        'message' => 'SMS configuration saved successfully!'
      ]);

    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Error saving SMS configuration: ' . $e->getMessage()
      ]);
    }
  }

  /**
   * Save Email configuration via AJAX.
   */
  public function saveEmailConfig(Request $request) {
    if (!$request->isMethod('POST')) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    
    try {
      $config = $this->configFactory->getEditable('avt_communication.settings');
      
      $config
        ->set('email.enabled', !empty($data['enabled']))
        ->set('email.api_url', $data['api_url'] ?? '')
        ->set('email.default_from', $data['from'] ?? '')
        ->set('email.default_from_name', $data['from_name'] ?? '')
        ->set('email.timeout', $data['timeout'] ?? 30)
        ->save();

      // Clear cache to reload service with new config
      \Drupal::service('cache.render')->invalidateAll();

      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Email configuration saved successfully!'
      ]);

    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Error saving Email configuration: ' . $e->getMessage()
      ]);
    }
  }

  /**
   * Test SMS API via AJAX.
   */
  public function testSms(Request $request) {
    if (!$request->isMethod('POST')) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    
    try {
      $phone = $data['phone'] ?? '';
      $message = $data['message'] ?? 'TEST123';
      $template_vars = !empty($data['template_vars']) ? json_decode($data['template_vars'], TRUE) : [];

      $options = [];
      if (!empty($template_vars)) {
        $options['template_vars'] = $template_vars;
      }

      $result = $this->communicationService->sendSms($phone, $message, $options);
      
      return new JsonResponse($result);

    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'SMS test failed: ' . $e->getMessage()
      ]);
    }
  }

  /**
   * Test Email API via AJAX.
   */
  public function testEmail(Request $request) {
    if (!$request->isMethod('POST')) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    
    try {
      $email = $data['email'] ?? '';
      $subject = $data['subject'] ?? 'Test Email';
      $body = $data['body'] ?? 'Test email body';
      $format_html = !empty($data['format_html']);

      $options = ['format_html' => $format_html];
      
      $result = $this->communicationService->sendEmail($email, $subject, $body, $options);
      
      return new JsonResponse($result);

    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Email test failed: ' . $e->getMessage()
      ]);
    }
  }

  /**
   * Add CSS and JavaScript assets for the dashboard.
   */
  protected function addDashboardAssets(&$build) {
    // Add CSS styles
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => $this->getDashboardCSS(),
      ],
      'avt-communication-dashboard-styles',
    ];

    // Add JavaScript configuration using drupalSettings
    $js_config = [
      'csrfToken' => \Drupal::csrfToken()->get('dashboard_api'),
      'saveSmsUrl' => Url::fromRoute('avt_communication.dashboard_save_sms')->toString(),
      'saveEmailUrl' => Url::fromRoute('avt_communication.dashboard_save_email')->toString(),
      'testSmsUrl' => Url::fromRoute('avt_communication.dashboard_test_sms')->toString(),
      'testEmailUrl' => Url::fromRoute('avt_communication.dashboard_test_email')->toString(),
    ];

    $build['#attached']['drupalSettings']['avtDashboardConfig'] = $js_config;
    $build['#attached']['library'][] = 'core/drupalSettings';

    // Add JavaScript functions
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => $this->getDashboardJavaScript(),
      ],
      'avt-communication-dashboard-script',
    ];
  }

  /**
   * Get dashboard CSS styles.
   */
  protected function getDashboardCSS() {
    return '
      .dashboard-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 30px;
        text-align: center;
      }

      .dashboard-header h1 {
        margin: 0;
        font-size: 2.5em;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
      }

      .dashboard-subtitle {
        font-size: 1.2em;
        opacity: 0.9;
        margin: 10px 0 0 0;
      }

      .status-cards-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
      }

      .status-card {
        border: 2px solid #ddd;
        border-radius: 10px;
        padding: 20px;
        background: white;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: transform 0.2s ease;
      }

      .status-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
      }

      .status-card.status-active {
        border-color: #28a745;
        background: linear-gradient(45deg, #f8fff9, #e8f5e8);
      }

      .status-card.status-inactive {
        border-color: #dc3545;
        background: linear-gradient(45deg, #fff8f8, #f5e8e8);
      }

      .status-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
      }

      .status-card-header h3 {
        margin: 0;
        color: #333;
      }

      .status-badge {
        padding: 5px 12px;
        border-radius: 15px;
        font-size: 0.8em;
        font-weight: bold;
        text-transform: uppercase;
      }

      .status-badge.active {
        background: #28a745;
        color: white;
      }

      .status-badge.inactive {
        background: #dc3545;
        color: white;
      }

      .status-card-body p {
        margin: 8px 0;
        font-size: 0.9em;
        color: #666;
      }

      .config-section, .testing-section {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        margin-bottom: 20px;
      }

      .api-config-form {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        margin-bottom: 15px;
      }

      .test-panel {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
      }

      .sms-test-panel {
        border-left: 4px solid #17a2b8;
      }

      .email-test-panel {
        border-left: 4px solid #28a745;
      }

      .test-input {
        margin-bottom: 15px;
      }

      .test-buttons {
        margin: 20px 0;
      }

      .btn {
        display: inline-block;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        text-decoration: none;
        font-weight: bold;
        transition: all 0.2s ease;
        margin-right: 10px;
      }

      .btn-primary {
        background: #007bff;
        color: white;
      }

      .btn-primary:hover {
        background: #0056b3;
        transform: translateY(-2px);
      }

      .btn-test {
        background: linear-gradient(45deg, #ff6b6b, #ffa726);
        color: white;
        font-size: 1.1em;
        padding: 12px 25px;
      }

      .btn-test:hover {
        background: linear-gradient(45deg, #ff5252, #ff9800);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
      }

      .btn-secondary {
        background: #6c757d;
        color: white;
      }

      .btn-info {
        background: #17a2b8;
        color: white;
      }

      .btn-outline {
        background: transparent;
        border: 2px solid #007bff;
        color: #007bff;
      }

      .config-save-btn {
        background: linear-gradient(45deg, #28a745, #20c997);
        color: white;
        font-size: 1.1em;
      }

      .test-result {
        margin-top: 20px;
        padding: 15px;
        border-radius: 5px;
        min-height: 20px;
        font-family: monospace;
      }

      .test-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }

      .test-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
      }

      .test-loading {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
      }

      .quick-actions {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        padding: 20px;
        border-radius: 10px;
        margin-top: 30px;
      }

      .quick-actions h3 {
        color: white;
        margin-top: 0;
      }

      .action-buttons {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
      }

      .loading-spinner {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid rgba(255,255,255,.3);
        border-radius: 50%;
        border-top-color: #fff;
        animation: spin 1s ease-in-out infinite;
      }

      @keyframes spin {
        to { transform: rotate(360deg); }
      }

      @media (max-width: 768px) {
        .status-cards-container {
          grid-template-columns: 1fr;
        }
        
        .action-buttons {
          flex-direction: column;
        }
        
        .btn {
          width: 100%;
          margin-bottom: 10px;
        }
      }
    ';
  }

  /**
   * Get dashboard JavaScript functionality.
   */
  protected function getDashboardJavaScript() {
    return "
      function saveSmsConfig() {
        const data = {
          enabled: document.getElementById('sms-enabled').checked,
          api_url: document.getElementById('sms-api-url').value,
          bearer_token: document.getElementById('sms-bearer-token').value,
          header: document.getElementById('sms-header').value,
          entity_id: document.getElementById('sms-entity-id').value,
          template_id: document.getElementById('sms-template-id').value
        };

        fetch(drupalSettings.avtDashboardConfig.saveSmsUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': drupalSettings.avtDashboardConfig.csrfToken
          },
          body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            showAlert('✅ ' + result.message, 'success');
            setTimeout(() => location.reload(), 2000);
          } else {
            showAlert('❌ ' + result.message, 'error');
          }
        })
        .catch(error => {
          showAlert('❌ Network error: ' + error.message, 'error');
        });
      }

      function saveEmailConfig() {
        const data = {
          enabled: document.getElementById('email-enabled').checked,
          api_url: document.getElementById('email-api-url').value,
          from: document.getElementById('email-from').value,
          from_name: document.getElementById('email-from-name').value,
          timeout: document.getElementById('email-timeout').value
        };

        fetch(drupalSettings.avtDashboardConfig.saveEmailUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': drupalSettings.avtDashboardConfig.csrfToken
          },
          body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            showAlert('✅ ' + result.message, 'success');
            setTimeout(() => location.reload(), 2000);
          } else {
            showAlert('❌ ' + result.message, 'error');
          }
        })
        .catch(error => {
          showAlert('❌ Network error: ' + error.message, 'error');
        });
      }

      function testSmsApi() {
        const phone = document.getElementById('test-sms-phone').value;
        const message = document.getElementById('test-sms-message').value;
        const template_vars = document.getElementById('test-sms-vars').value;
        const resultDiv = document.getElementById('sms-test-result');

        if (!phone) {
          showTestResult(resultDiv, '❌ Please enter a phone number', 'error');
          return;
        }

        showTestResult(resultDiv, '🔄 Testing SMS API... Please wait.', 'loading');

        const data = { phone, message, template_vars };

        fetch(drupalSettings.avtDashboardConfig.testSmsUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': drupalSettings.avtDashboardConfig.csrfToken
          },
          body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            showTestResult(resultDiv, 
              '✅ <strong>SMS Test Successful!</strong><br>' + 
              result.message + '<br>' +
              '<small>Method: ' + (result.method || 'SMS API') + '</small>' +
              (result.response ? '<br><small>API Response: ' + result.response + '</small>' : ''),
              'success'
            );
          } else {
            showTestResult(resultDiv,
              '❌ <strong>SMS Test Failed!</strong><br>' + result.message,
              'error'
            );
          }
        })
        .catch(error => {
          showTestResult(resultDiv,
            '❌ <strong>Network Error!</strong><br>Request failed: ' + error.message,
            'error'
          );
        });
      }

      function testEmailApi() {
        const email = document.getElementById('test-email-address').value;
        const subject = document.getElementById('test-email-subject').value;
        const body = document.getElementById('test-email-body').value;
        const format_html = document.getElementById('test-email-format').checked;
        const resultDiv = document.getElementById('email-test-result');

        if (!email) {
          showTestResult(resultDiv, '❌ Please enter an email address', 'error');
          return;
        }

        showTestResult(resultDiv, '🔄 Testing Email API... Please wait.', 'loading');

        const data = { email, subject, body, format_html };

        fetch(drupalSettings.avtDashboardConfig.testEmailUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': drupalSettings.avtDashboardConfig.csrfToken
          },
          body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            showTestResult(resultDiv,
              '✅ <strong>Email Test Successful!</strong><br>' + 
              result.message + '<br>' +
              '<small>Method: ' + (result.method || 'Email API') + '</small><br>' +
              '<small>📧 Check the inbox for the test email.</small>',
              'success'
            );
          } else {
            showTestResult(resultDiv,
              '❌ <strong>Email Test Failed!</strong><br>' + result.message,
              'error'
            );
          }
        })
        .catch(error => {
          showTestResult(resultDiv,
            '❌ <strong>Network Error!</strong><br>Request failed: ' + error.message,
            'error'
          );
        });
      }

      function showTestResult(element, message, type) {
        element.className = 'test-result test-' + type;
        element.innerHTML = message;
        element.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }

      function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-' + type;
        alertDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; padding: 15px 20px; border-radius: 5px; color: white; font-weight: bold; background: ' + (type === 'success' ? '#28a745' : '#dc3545') + '; box-shadow: 0 4px 8px rgba(0,0,0,0.2);';
        alertDiv.innerHTML = message;
        
        document.body.appendChild(alertDiv);
        
        setTimeout(() => {
          alertDiv.style.opacity = '0';
          alertDiv.style.transition = 'opacity 0.5s ease';
          setTimeout(() => document.body.removeChild(alertDiv), 500);
        }, 4000);
      }

      // Auto-refresh status every 30 seconds
      setInterval(() => {
        // Optional: Auto-refresh status indicators
      }, 30000);
    ";
  }

}