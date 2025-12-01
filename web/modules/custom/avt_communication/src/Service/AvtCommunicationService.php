<?php

namespace Drupal\avt_communication\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Render\RendererInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * AVT Communication Service - Universal SMS and Email Handler.
 * 
 * This service provides a unified interface for sending SMS and Email
 * communications using external APIs. Designed to be reusable across
 * multiple projects and Drupal installations.
 * 
 * Features:
 * - SMS sending via BSNL API with JWT authentication
 * - Email sending via custom Email API
 * - Automatic error handling and logging
 * - Rate limiting and bulk operations
 * - Professional templates and formatting
 * - Multi-project compatibility
 * - Easy configuration management
 * 
 * Usage:
 * $communication = \Drupal::service('avt_communication.service');
 * $communication->sendSms('9497265942', 'Hello World');
 * $communication->sendEmail('user@example.com', 'Subject', 'Body');
 */
class AvtCommunicationService {

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The renderer service.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * SMS API configuration.
   *
   * @var array
   */
  protected $smsConfig;

  /**
   * Email API configuration.
   *
   * @var array
   */
  protected $emailConfig;

  /**
   * Constructs an AvtCommunicationService object.
   */
  public function __construct(
    ClientInterface $http_client,
    ConfigFactoryInterface $config_factory,
    LoggerChannelFactoryInterface $logger_factory,
    RendererInterface $renderer
  ) {
    $this->httpClient = $http_client;
    $this->configFactory = $config_factory;
    $this->loggerFactory = $logger_factory;
    $this->renderer = $renderer;
    
    $this->initializeConfigurations();
  }

  /**
   * Initialize SMS and Email configurations.
   */
  protected function initializeConfigurations() {
    $config = $this->configFactory->get('avt_communication.settings');
    
    // SMS Configuration (BSNL API)
    $this->smsConfig = [
      'enabled' => $config->get('sms.enabled') ?? TRUE,
      'api_url' => $config->get('sms.api_url') ?? 'https://bulksms.bsnl.in:5010/api/Send_SMS',
      'bearer_token' => $config->get('sms.bearer_token') ?? 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1bmlxdWVfbmFtZSI6IjExMDA0IDEiLCJuYmYiOjE3MzgwNTg5MjcsImV4cCI6MTc2OTU5NDkyNywiaWF0IjoxNzM4MDU4OTI3LCJpc3MiOiJodHRwczovL2J1bGtzbXMuYnNubC5pbjo1MDEwIiwiYXVkIjoiMTEwMDQgMSJ9.TbvergNC0iFtnCkJZ4JzcGpfxUu9mg0PsfnPEgMm5bI',
      'header' => $config->get('sms.header') ?? 'IISTSV',
      'entity_id' => $config->get('sms.entity_id') ?? '1401420290000068974',
      'default_template_id' => $config->get('sms.default_template_id') ?? '1407173691510025873',
      'message_type' => $config->get('sms.message_type') ?? 'SI',
      'timeout' => $config->get('sms.timeout') ?? 30,
    ];

    // Email Configuration (Custom API)
    $this->emailConfig = [
      'enabled' => $config->get('email.enabled') ?? TRUE,
      'api_url' => $config->get('email.api_url') ?? 'http://172.20.10.112/mailapi/email_api.php',
      'timeout' => $config->get('email.timeout') ?? 30,
      'default_from' => $config->get('email.default_from') ?? 'noreply@iist.ac.in',
      'default_from_name' => $config->get('email.default_from_name') ?? 'IIST Communications',
      'default_bcc_id' => $config->get('email.default_bcc_id') ?? '',
      'default_bcc_name' => $config->get('email.default_bcc_name') ?? '',
      'fallback_to_drupal' => $config->get('email.fallback_to_drupal') ?? TRUE,
    ];
  }

  /**
   * Send SMS using BSNL API.
   * 
   * @param string $phone
   *   Target phone number (with or without country code).
   * @param string $message
   *   SMS message content or template variable value.
   * @param array $options
   *   Additional options:
   *   - template_id: SMS template ID (string)
   *   - template_vars: Array of template variables ['key' => 'value']
   *   - is_unicode: 0 for text, 1 for unicode (default: 0)
   *   - is_flash: 0 for normal, 1 for flash SMS (default: 0)
   *   - message_type: TXN, SE, SI, PML (default: SI)
   *   - entity_id: Entity ID (default: from config)
   *   - header: SMS header/sender ID (default: from config)
   * 
   * @return array
   *   Result array with 'success' boolean, 'message' string, and additional data.
   */
  public function sendSms($phone, $message, array $options = []) {
    if (!$this->smsConfig['enabled']) {
      return [
        'success' => FALSE,
        'message' => 'SMS service is disabled in configuration',
        'method' => 'sms_disabled'
      ];
    }

    // Clean and validate phone number
    $phone = $this->cleanPhoneNumber($phone);
    if (!$this->validatePhoneNumber($phone)) {
      return [
        'success' => FALSE,
        'message' => 'Invalid phone number format: ' . $phone,
        'method' => 'validation_error'
      ];
    }

    // Prepare SMS data according to BSNL API format
    $sms_data = [
      'Header' => $options['header'] ?? $this->smsConfig['header'],
      'Target' => $phone,
      'Is_Unicode' => (string)($options['is_unicode'] ?? '0'),
      'Is_Flash' => (string)($options['is_flash'] ?? '0'),
      'Message_Type' => $options['message_type'] ?? $this->smsConfig['message_type'],
      'Entity_Id' => $options['entity_id'] ?? $this->smsConfig['entity_id'],
      'Content_Template_Id' => $options['template_id'] ?? $this->smsConfig['default_template_id'],
    ];

    // Handle template variables
    if (!empty($options['template_vars'])) {
      $template_keys_values = [];
      foreach ($options['template_vars'] as $key => $value) {
        $template_keys_values[] = [
          'Key' => (string)$key,
          'Value' => (string)$value
        ];
      }
      $sms_data['Template_Keys_and_Values'] = $template_keys_values;
    } else {
      // For simple message, use default OTP template
      $sms_data['Template_Keys_and_Values'] = [
        [
          'Key' => 'otp',
          'Value' => (string)$message
        ]
      ];
    }

    try {
      $response = $this->httpClient->request('POST', $this->smsConfig['api_url'], [
        'headers' => [
          'Content-Type' => 'application/json',
          'Authorization' => 'Bearer ' . $this->smsConfig['bearer_token'],
        ],
        'json' => $sms_data,
        'timeout' => $this->smsConfig['timeout'],
        'verify' => FALSE, // SSL verification off as per BSNL requirements
      ]);

      $response_body = $response->getBody()->getContents();
      $status_code = $response->getStatusCode();

      // Log successful SMS
      $this->loggerFactory->get('avt_communication')->info('SMS sent successfully to @phone: @response', [
        '@phone' => $phone,
        '@response' => $response_body,
      ]);

      if ($status_code >= 200 && $status_code < 300) {
        return [
          'success' => TRUE,
          'message' => 'SMS sent successfully via BSNL API',
          'method' => 'bsnl_api',
          'response' => $response_body,
          'phone' => $phone,
          'api_data' => $sms_data
        ];
      } else {
        return [
          'success' => FALSE,
          'message' => 'BSNL SMS API returned error status: ' . $status_code,
          'method' => 'bsnl_api_error',
          'response' => $response_body,
          'status_code' => $status_code
        ];
      }

    } catch (GuzzleException $e) {
      $this->loggerFactory->get('avt_communication')->error('SMS API request failed for @phone: @message', [
        '@phone' => $phone,
        '@message' => $e->getMessage(),
      ]);

      return [
        'success' => FALSE,
        'message' => 'BSNL SMS API request failed: ' . $e->getMessage(),
        'method' => 'bsnl_api_exception',
        'error' => $e->getMessage()
      ];
    }
  }

  /**
   * Send Email using custom Email API.
   * 
   * @param string $to
   *   Recipient email address.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body (HTML or plain text).
   * @param array $options
   *   Additional options:
   *   - to_name: Recipient name
   *   - from: Sender email (default: from config)
   *   - from_name: Sender name (default: from config)
   *   - bcc_id: BCC email address
   *   - bcc_name: BCC name
   *   - format_html: Auto-format as professional HTML (default: TRUE)
   * 
   * @return array
   *   Result array with 'success' boolean, 'message' string, and additional data.
   */
  public function sendEmail($to, $subject, $body, array $options = []) {
    // Check if running in local development environment
    // COMMENTED OUT FOR LOCAL TESTING - UNCOMMENT FOR PRODUCTION
    // if ($this->isLocalEnvironment()) {
    //   $this->loggerFactory->get('avt_communication')->info('Email skipped in local environment. To: @to, Subject: @subject', [
    //     '@to' => $to,
    //     '@subject' => $subject,
    //   ]);
    //   return [
    //     'success' => TRUE,
    //     'message' => 'Email skipped (local development environment)',
    //     'method' => 'local_bypass',
    //     'email' => $to,
    //     'subject' => $subject,
    //     'environment' => 'local'
    //   ];
    // }

    if (!$this->emailConfig['enabled']) {
      return [
        'success' => FALSE,
        'message' => 'Email service is disabled in configuration',
        'method' => 'email_disabled'
      ];
    }

    // Validate email address
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
      return [
        'success' => FALSE,
        'message' => 'Invalid email address: ' . $to,
        'method' => 'validation_error'
      ];
    }

    // Auto-format HTML if requested
    if ($options['format_html'] ?? TRUE) {
      $body = $this->formatEmailBody($body, $options);
    }

    // Prepare email parameters according to your API format
    $params = [
      'to' => $to,
      'toname' => $options['to_name'] ?? '',
      'from' => $options['from'] ?? $this->emailConfig['default_from'],
      'fromname' => $options['from_name'] ?? $this->emailConfig['default_from_name'],
      'bccid' => $options['bcc_id'] ?? $this->emailConfig['default_bcc_id'],
      'bccname' => $options['bcc_name'] ?? $this->emailConfig['default_bcc_name'],
      'subject' => $subject,
      'msg' => $body
    ];

    try {
      $response = $this->httpClient->request('POST', $this->emailConfig['api_url'], [
        'headers' => [
          'Content-Type' => 'application/json',
          'Accept' => 'application/json'
        ],
        'json' => $params,
        'timeout' => $this->emailConfig['timeout'],
      ]);

      $response_body = $response->getBody()->getContents();
      $status_code = $response->getStatusCode();

      // Log successful email
      $this->loggerFactory->get('avt_communication')->info('Email sent successfully to @to, Subject: @subject, Response: @response', [
        '@to' => $to,
        '@subject' => $subject,
        '@response' => $response_body,
      ]);

      if ($status_code >= 200 && $status_code < 300) {
        return [
          'success' => TRUE,
          'message' => 'Email sent successfully via Email API',
          'method' => 'email_api',
          'response' => $response_body,
          'email' => $to,
          'api_data' => $params
        ];
      } else {
        // Try Drupal fallback if enabled
        if ($this->emailConfig['fallback_to_drupal']) {
          return $this->sendEmailViaDrupal($to, $subject, $body, $options);
        }
        
        return [
          'success' => FALSE,
          'message' => 'Email API returned error status: ' . $status_code,
          'method' => 'email_api_error',
          'response' => $response_body,
          'status_code' => $status_code
        ];
      }

    } catch (GuzzleException $e) {
      $this->loggerFactory->get('avt_communication')->error('Email API request failed for @to: @message', [
        '@to' => $to,
        '@message' => $e->getMessage(),
      ]);

      // Try Drupal fallback if enabled
      if ($this->emailConfig['fallback_to_drupal']) {
        return $this->sendEmailViaDrupal($to, $subject, $body, $options);
      }

      return [
        'success' => FALSE,
        'message' => 'Email API request failed: ' . $e->getMessage(),
        'method' => 'email_api_exception',
        'error' => $e->getMessage()
      ];
    }
  }

  /**
   * Send OTP via SMS using predefined template.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $otp
   *   OTP code to send.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array.
   */
  public function sendOtpSms($phone, $otp, array $options = []) {
    $template_vars = [
      'otp' => $otp
    ];
    
    return $this->sendSms($phone, $otp, array_merge($options, [
      'template_vars' => $template_vars,
      'message_type' => 'TXN' // Transactional for OTP
    ]));
  }

  /**
   * Send notification SMS with custom template.
   * 
   * @param string $phone
   *   Target phone number.
   * @param array $template_vars
   *   Template variables ['key' => 'value'].
   * @param array $options
   *   Additional options including template_id.
   * 
   * @return array
   *   Result array.
   */
  public function sendNotificationSms($phone, array $template_vars, array $options = []) {
    return $this->sendSms($phone, '', array_merge($options, [
      'template_vars' => $template_vars,
      'message_type' => 'SI' // Service Implicit
    ]));
  }

  /**
   * Send both SMS and Email to a recipient.
   * 
   * @param array $recipient
   *   Recipient data: ['phone' => '1234567890', 'email' => 'user@example.com', 'name' => 'Name'].
   * @param array $messages
   *   Messages data: ['sms' => 'SMS content', 'email_subject' => 'Subject', 'email_body' => 'Body'].
   * @param array $options
   *   Additional options for both SMS and Email.
   * 
   * @return array
   *   Results: ['sms' => array, 'email' => array].
   */
  public function sendBoth(array $recipient, array $messages, array $options = []) {
    $results = ['sms' => NULL, 'email' => NULL];

    // Send SMS if phone number provided
    if (!empty($recipient['phone']) && !empty($messages['sms'])) {
      $results['sms'] = $this->sendSms(
        $recipient['phone'], 
        $messages['sms'], 
        $options['sms_options'] ?? []
      );
    }

    // Send Email if email address provided
    if (!empty($recipient['email']) && !empty($messages['email_subject']) && !empty($messages['email_body'])) {
      $email_options = $options['email_options'] ?? [];
      if (!empty($recipient['name'])) {
        $email_options['to_name'] = $recipient['name'];
      }

      $results['email'] = $this->sendEmail(
        $recipient['email'],
        $messages['email_subject'],
        $messages['email_body'],
        $email_options
      );
    }

    return $results;
  }

  /**
   * Send bulk SMS to multiple recipients.
   * 
   * @param array $recipients
   *   Array of recipients: [['phone' => '1234567890', 'name' => 'Name', 'vars' => [...]]].
   * @param array $default_template_vars
   *   Default template variables (can be overridden per recipient).
   * @param array $options
   *   Additional options including batch_size and delay.
   * 
   * @return array
   *   Results summary with success/failure counts and details.
   */
  public function sendBulkSms(array $recipients, array $default_template_vars = [], array $options = []) {
    $batch_size = $options['batch_size'] ?? 10;
    $delay = $options['delay'] ?? 1; // seconds between batches
    $results = ['success' => 0, 'failed' => 0, 'errors' => [], 'details' => []];

    $batches = array_chunk($recipients, $batch_size);
    
    foreach ($batches as $batch_index => $batch) {
      foreach ($batch as $recipient) {
        $phone = $recipient['phone'];
        $vars = array_merge($default_template_vars, $recipient['vars'] ?? []);
        
        $result = $this->sendSms($phone, '', array_merge($options, [
          'template_vars' => $vars
        ]));
        
        $results['details'][$phone] = $result;
        
        if ($result['success']) {
          $results['success']++;
        } else {
          $results['failed']++;
          $results['errors'][] = [
            'phone' => $phone,
            'message' => $result['message']
          ];
        }
      }
      
      // Add delay between batches
      if ($batch_index < count($batches) - 1 && $delay > 0) {
        sleep($delay);
      }
    }

    $this->loggerFactory->get('avt_communication')->info('Bulk SMS completed: @success successful, @failed failed out of @total total', [
      '@success' => $results['success'],
      '@failed' => $results['failed'],
      '@total' => count($recipients),
    ]);

    return $results;
  }

  /**
   * Send bulk emails to multiple recipients.
   * 
   * @param array $recipients
   *   Array of recipients: [['email' => 'test@example.com', 'name' => 'Name']].
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Additional options including batch_size and delay.
   * 
   * @return array
   *   Results summary with success/failure counts and details.
   */
  public function sendBulkEmail(array $recipients, $subject, $body, array $options = []) {
    $batch_size = $options['batch_size'] ?? 10;
    $delay = $options['delay'] ?? 1; // seconds between batches
    $results = ['success' => 0, 'failed' => 0, 'errors' => [], 'details' => []];

    $batches = array_chunk($recipients, $batch_size);
    
    foreach ($batches as $batch_index => $batch) {
      foreach ($batch as $recipient) {
        $email = $recipient['email'];
        $name = $recipient['name'] ?? '';
        
        $result = $this->sendEmail($email, $subject, $body, array_merge($options, [
          'to_name' => $name
        ]));
        
        $results['details'][$email] = $result;
        
        if ($result['success']) {
          $results['success']++;
        } else {
          $results['failed']++;
          $results['errors'][] = [
            'email' => $email,
            'message' => $result['message']
          ];
        }
      }
      
      // Add delay between batches
      if ($batch_index < count($batches) - 1 && $delay > 0) {
        sleep($delay);
      }
    }

    $this->loggerFactory->get('avt_communication')->info('Bulk Email completed: @success successful, @failed failed out of @total total', [
      '@success' => $results['success'],
      '@failed' => $results['failed'],
      '@total' => count($recipients),
    ]);

    return $results;
  }

  /**
   * Format professional email body with IIST/AVT branding.
   * 
   * @param string $content
   *   Main email content.
   * @param array $options
   *   Formatting options:
   *   - title: Email title/header (default: 'IIST Communication')
   *   - footer: Custom footer text
   *   - include_logo: Include organization logo (default: TRUE)
   *   - style: Additional CSS styles
   *   - organization: Organization name (default: 'IIST')
   * 
   * @return string
   *   Formatted HTML email body.
   */
  public function formatEmailBody($content, array $options = []) {
    $title = $options['title'] ?? 'IIST Communication';
    $organization = $options['organization'] ?? 'Indian Institute of Space Science and Technology (IIST)';
    $footer = $options['footer'] ?? $organization;
    $include_logo = $options['include_logo'] ?? TRUE;
    $custom_style = $options['style'] ?? '';

    $logo_section = '';
    if ($include_logo) {
      $base_url = \Drupal::request()->getSchemeAndHttpHost();
      $logo_section = '
        <div style="text-align: center; margin-bottom: 30px;">
          <img src="' . $base_url . '/themes/custom/iist/logo.png" alt="IIST Logo" style="max-width: 200px; height: auto;">
        </div>';
    }

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1'>
        <title>{$title}</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                line-height: 1.6; 
                color: #333; 
                max-width: 600px; 
                margin: 0 auto; 
                padding: 20px; 
                background-color: #f9f9f9; 
            }
            .email-container { 
                background: white; 
                padding: 30px; 
                border-radius: 8px; 
                box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            }
            .header { 
                border-bottom: 3px solid #003366; 
                margin-bottom: 30px; 
                padding-bottom: 20px; 
            }
            .footer { 
                border-top: 1px solid #ddd; 
                margin-top: 30px; 
                padding-top: 20px; 
                text-align: center; 
                font-size: 12px; 
                color: #666; 
            }
            .button { 
                display: inline-block; 
                padding: 12px 25px; 
                background-color: #003366; 
                color: white; 
                text-decoration: none; 
                border-radius: 5px; 
                margin: 15px 0; 
            }
            h1, h2, h3 { color: #003366; }
            .highlight { background-color: #f0f8ff; padding: 15px; border-left: 4px solid #003366; margin: 20px 0; }
            {$custom_style}
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                {$logo_section}
                <h1 style='color: #003366; margin: 0; text-align: center;'>{$title}</h1>
            </div>
            
            <div class='content'>
                {$content}
            </div>
            
            <div class='footer'>
                <p>{$footer}</p>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p><small>Powered by AVT Communication System</small></p>
            </div>
        </div>
    </body>
    </html>";
  }

  /**
   * Test SMS API connectivity and configuration.
   * 
   * @param string $test_phone
   *   Phone number to send test SMS.
   * 
   * @return array
   *   Test result with success status and details.
   */
  public function testSmsApi($test_phone) {
    return $this->sendOtpSms($test_phone, 'TEST123', [
      'message_type' => 'SI' // Use Service Implicit for testing
    ]);
  }

  /**
   * Test Email API connectivity and configuration.
   * 
   * @param string $test_email
   *   Email address to send test email.
   * 
   * @return array
   *   Test result with success status and details.
   */
  public function testEmailApi($test_email) {
    $subject = 'AVT Communication API Test - ' . date('Y-m-d H:i:s');
    $body = "
      <h2>Communication API Test</h2>
      <p>This is a test email sent from the AVT Communication Service.</p>
      <div class='highlight'>
        <p><strong>Test Details:</strong></p>
        <ul>
          <li><strong>Sent:</strong> " . date('Y-m-d H:i:s T') . "</li>
          <li><strong>To:</strong> {$test_email}</li>
          <li><strong>API:</strong> " . $this->emailConfig['api_url'] . "</li>
        </ul>
      </div>
      <p>If you received this email, the Email API configuration is working correctly.</p>
    ";

    return $this->sendEmail($test_email, $subject, $body);
  }

  /**
   * Get SMS API configuration (safe for display).
   * 
   * @return array
   *   SMS configuration array with sensitive data masked.
   */
  public function getSmsConfig() {
    $config = $this->smsConfig;
    // Mask sensitive token for display
    if (!empty($config['bearer_token'])) {
      $config['bearer_token'] = substr($config['bearer_token'], 0, 20) . '...';
    }
    return $config;
  }

  /**
   * Get Email API configuration.
   * 
   * @return array
   *   Email configuration array.
   */
  public function getEmailConfig() {
    return $this->emailConfig;
  }

  /**
   * Check if SMS service is available and properly configured.
   * 
   * @return bool
   *   TRUE if SMS service is available, FALSE otherwise.
   */
  public function isSmsServiceAvailable() {
    return $this->smsConfig['enabled'] && 
           !empty($this->smsConfig['bearer_token']) && 
           !empty($this->smsConfig['api_url']);
  }

  /**
   * Check if Email service is available and properly configured.
   * 
   * @return bool
   *   TRUE if Email service is available, FALSE otherwise.
   */
  public function isEmailServiceAvailable() {
    return $this->emailConfig['enabled'] && 
           !empty($this->emailConfig['api_url']);
  }

  /**
   * Fallback method to send email via Drupal's mail system.
   * 
   * @param string $to
   *   Recipient email.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array.
   */
  protected function sendEmailViaDrupal($to, $subject, $body, array $options = []) {
    $mail_manager = \Drupal::service('plugin.manager.mail');
    
    $params = [
      'subject' => $subject,
      'body' => [$body],
    ];

    $from = $options['from'] ?? $this->emailConfig['default_from'];
    $langcode = $options['langcode'] ?? \Drupal::languageManager()->getDefaultLanguage()->getId();

    $result = $mail_manager->mail('avt_communication', 'fallback_email', $to, $langcode, $params, $from);

    if ($result['result']) {
      $this->loggerFactory->get('avt_communication')->info('Email sent via Drupal mail fallback to @to', [
        '@to' => $to,
      ]);
      
      return [
        'success' => TRUE,
        'message' => 'Email sent successfully via Drupal mail system (fallback)',
        'method' => 'drupal_mail_fallback',
        'email' => $to
      ];
    } else {
      $this->loggerFactory->get('avt_communication')->error('Failed to send email via Drupal mail fallback to @to', [
        '@to' => $to,
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'Failed to send email via both API and Drupal mail system',
        'method' => 'drupal_mail_failed'
      ];
    }
  }

  /**
   * Check if running in local development environment.
   * 
   * @return bool
   *   TRUE if local environment detected, FALSE otherwise.
   */
  protected function isLocalEnvironment() {
    // Get current host from request
    $request = \Drupal::request();
    $host = $request->getHost();
    
    // Check for common local development indicators
    $local_indicators = [
      '.lndo.site',        // Lando
      'localhost',         // Standard localhost
      '127.0.0.1',         // Loopback IP
      '.local',            // Local domain
      '.test',             // Test domain
      '.dev',              // Dev domain (old)
      '.ddev.site',        // DDEV
      '.docker',           // Docker
      '192.168.',          // Local network
      '10.0.',             // Local network
    ];
    
    foreach ($local_indicators as $indicator) {
      if (stripos($host, $indicator) !== FALSE) {
        return TRUE;
      }
    }
    
    return FALSE;
  }

  /**
   * Clean phone number (remove spaces, dashes, etc.).
   * 
   * @param string $phone
   *   Raw phone number.
   * 
   * @return string
   *   Cleaned phone number.
   */
  protected function cleanPhoneNumber($phone) {
    return preg_replace('/[^0-9+]/', '', $phone);
  }

  /**
   * Validate phone number format.
   * 
   * @param string $phone
   *   Phone number to validate.
   * 
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  protected function validatePhoneNumber($phone) {
    // Basic validation: should be 10-15 digits, optionally starting with +
    return preg_match('/^\+?[1-9]\d{9,14}$/', $phone);
  }

}