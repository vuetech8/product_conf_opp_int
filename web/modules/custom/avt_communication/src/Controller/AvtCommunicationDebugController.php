<?php

namespace Drupal\avt_communication\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Debug controller for AVT Communication API connections.
 */
class AvtCommunicationDebugController extends ControllerBase {

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * Constructs a new AvtCommunicationDebugController object.
   */
  public function __construct(ClientInterface $http_client) {
    $this->httpClient = $http_client;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('http_client')
    );
  }

  /**
   * Debug page for testing API connections.
   */
  public function debugPage() {
    $config = $this->config('avt_communication.settings');
    
    $email_api_url = $config->get('email.api_url') ?? 'http://172.20.10.112/mailapi/email_api.php';
    $sms_api_url = $config->get('sms.api_url') ?? 'https://sms.bsnl.co.in:8443/rest_api/sms_api.php';

    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['avt-communication-debug']],
    ];

    $build['title'] = [
      '#type' => 'html_tag',
      '#tag' => 'h1',
      '#value' => 'AVT Communication API Debug',
    ];

    // Email API Testing Section
    $build['email_section'] = [
      '#type' => 'details',
      '#title' => 'Email API Connection Test',
      '#open' => TRUE,
    ];

    $build['email_section']['email_url'] = [
      '#type' => 'item',
      '#title' => 'Email API URL',
      '#markup' => '<code>' . $email_api_url . '</code>',
    ];

    $build['email_section']['test_email_connection'] = [
      '#type' => 'button',
      '#value' => 'Test Email API Connection',
      '#attributes' => [
        'onclick' => 'testEmailConnection(); return false;',
        'class' => ['btn', 'btn-primary'],
      ],
    ];

    $build['email_section']['email_result'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'email-connection-result'],
    ];

    // SMS API Testing Section
    $build['sms_section'] = [
      '#type' => 'details',
      '#title' => 'SMS API Connection Test',
      '#open' => TRUE,
    ];

    $build['sms_section']['sms_url'] = [
      '#type' => 'item',
      '#title' => 'SMS API URL',
      '#markup' => '<code>' . $sms_api_url . '</code>',
    ];

    $build['sms_section']['test_sms_connection'] = [
      '#type' => 'button',
      '#value' => 'Test SMS API Connection',
      '#attributes' => [
        'onclick' => 'testSmsConnection(); return false;',
        'class' => ['btn', 'btn-primary'],
      ],
    ];

    $build['sms_section']['sms_result'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'sms-connection-result'],
    ];

    // Network Diagnostics Section
    $build['network_section'] = [
      '#type' => 'details',
      '#title' => 'Network Diagnostics',
      '#open' => FALSE,
    ];

    $build['network_section']['ping_test'] = [
      '#type' => 'button',
      '#value' => 'Ping Email Server',
      '#attributes' => [
        'onclick' => 'pingEmailServer(); return false;',
        'class' => ['btn', 'btn-secondary'],
      ],
    ];

    $build['network_section']['ping_result'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'ping-result'],
    ];

    // Configuration display
    $build['config_section'] = [
      '#type' => 'details',
      '#title' => 'Current Configuration',
      '#open' => FALSE,
    ];

    $build['config_section']['config_display'] = [
      '#type' => 'item',
      '#markup' => $this->buildConfigDisplay(),
    ];

    // Add CSS
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .avt-communication-debug { padding: 20px; }
          .debug-success { color: #28a745; padding: 10px; border: 1px solid #28a745; background: #d4edda; margin: 10px 0; }
          .debug-error { color: #dc3545; padding: 10px; border: 1px solid #dc3545; background: #f8d7da; margin: 10px 0; }
          .debug-warning { color: #856404; padding: 10px; border: 1px solid #ffc107; background: #fff3cd; margin: 10px 0; }
          .debug-info { color: #0c5460; padding: 10px; border: 1px solid #17a2b8; background: #d1ecf1; margin: 10px 0; }
          .btn { padding: 8px 16px; margin: 5px; border: none; cursor: pointer; }
          .btn-primary { background: #007bff; color: white; }
          .btn-secondary { background: #6c757d; color: white; }
        ',
      ],
      'avt-communication-debug-styles',
    ];

    // Add JavaScript
    $build['#attached']['drupalSettings']['avtDebugConfig'] = [
      'emailTestUrl' => Url::fromRoute('avt_communication.debug_email_connection')->toString(),
      'smsTestUrl' => Url::fromRoute('avt_communication.debug_sms_connection')->toString(),
      'pingTestUrl' => Url::fromRoute('avt_communication.debug_ping')->toString(),
    ];

    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => 'function testEmailConnection(){var resultDiv=document.getElementById("email-connection-result");resultDiv.innerHTML="<div class=\\"debug-info\\">Testing Email API connection... Please wait.</div>";fetch(drupalSettings.avtDebugConfig.emailTestUrl,{method:"POST",headers:{"Content-Type":"application/json"}}).then(function(response){return response.json()}).then(function(data){if(data.success){resultDiv.innerHTML="<div class=\\"debug-success\\"><strong>Email API Connection Success!</strong><br>"+data.message+"<br><small>Response Time: "+(data.response_time||"N/A")+" seconds</small></div>"}else{resultDiv.innerHTML="<div class=\\"debug-error\\"><strong>Email API Connection Failed!</strong><br>"+data.message+"<br><small>Error: "+(data.error||"Unknown error")+"</small></div>"}}).catch(function(error){resultDiv.innerHTML="<div class=\\"debug-error\\"><strong>Request Failed!</strong><br>"+error.message+"</div>"})}function testSmsConnection(){var resultDiv=document.getElementById("sms-connection-result");resultDiv.innerHTML="<div class=\\"debug-info\\">Testing SMS API connection... Please wait.</div>";fetch(drupalSettings.avtDebugConfig.smsTestUrl,{method:"POST",headers:{"Content-Type":"application/json"}}).then(function(response){return response.json()}).then(function(data){if(data.success){resultDiv.innerHTML="<div class=\\"debug-success\\"><strong>SMS API Connection Success!</strong><br>"+data.message+"<br><small>Response Time: "+(data.response_time||"N/A")+" seconds</small></div>"}else{resultDiv.innerHTML="<div class=\\"debug-error\\"><strong>SMS API Connection Failed!</strong><br>"+data.message+"<br><small>Error: "+(data.error||"Unknown error")+"</small></div>"}}).catch(function(error){resultDiv.innerHTML="<div class=\\"debug-error\\"><strong>Request Failed!</strong><br>"+error.message+"</div>"})}function pingEmailServer(){var resultDiv=document.getElementById("ping-result");resultDiv.innerHTML="<div class=\\"debug-info\\">Pinging email server... Please wait.</div>";fetch(drupalSettings.avtDebugConfig.pingTestUrl,{method:"POST",headers:{"Content-Type":"application/json"}}).then(function(response){return response.json()}).then(function(data){if(data.success){resultDiv.innerHTML="<div class=\\"debug-success\\"><strong>Ping Success!</strong><br>"+data.message+"</div>"}else{resultDiv.innerHTML="<div class=\\"debug-warning\\"><strong>Ping Result:</strong><br>"+data.message+"</div>"}}).catch(function(error){resultDiv.innerHTML="<div class=\\"debug-error\\"><strong>Ping Failed!</strong><br>"+error.message+"</div>"})}',
        '#attributes' => ['type' => 'text/javascript'],
      ],
      'avt-communication-debug-script',
    ];

    return $build;
  }

  /**
   * Test Email API connection.
   */
  public function testEmailConnection(Request $request) {
    $config = $this->config('avt_communication.settings');
    $email_api_url = $config->get('email.api_url') ?? 'http://172.20.10.112/mailapi/email_api.php';

    $start_time = microtime(true);

    try {
      // Test connection with minimal data
      $test_data = [
        'to' => 'test@example.com',
        'toname' => 'Test User',
        'from' => 'debug@iist.ac.in',
        'fromname' => 'Debug Test',
        'subject' => 'Connection Test',
        'msg' => 'This is a connection test message'
      ];

      $response = $this->httpClient->request('POST', $email_api_url, [
        'headers' => [
          'Content-Type' => 'application/json',
          'Accept' => 'application/json'
        ],
        'json' => $test_data,
        'timeout' => 10, // Shorter timeout for debug
      ]);

      $end_time = microtime(true);
      $response_time = round($end_time - $start_time, 2);

      $response_body = $response->getBody()->getContents();
      $status_code = $response->getStatusCode();

      return new JsonResponse([
        'success' => ($status_code >= 200 && $status_code < 300),
        'message' => "Connection successful! Status: {$status_code}",
        'response_time' => $response_time,
        'response_body' => $response_body,
        'status_code' => $status_code,
        'url' => $email_api_url
      ]);

    } catch (GuzzleException $e) {
      $end_time = microtime(true);
      $response_time = round($end_time - $start_time, 2);

      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Connection failed: ' . $e->getMessage(),
        'error' => $e->getMessage(),
        'response_time' => $response_time,
        'url' => $email_api_url
      ]);
    }
  }

  /**
   * Test SMS API connection.
   */
  public function testSmsConnection(Request $request) {
    $config = $this->config('avt_communication.settings');
    $sms_api_url = $config->get('sms.api_url') ?? 'https://sms.bsnl.co.in:8443/rest_api/sms_api.php';
    $sms_token = $config->get('sms.bearer_token') ?? '';

    $start_time = microtime(true);

    try {
      // Just test connection, don't actually send SMS
      $response = $this->httpClient->request('GET', $sms_api_url, [
        'headers' => [
          'Authorization' => 'Bearer ' . $sms_token,
          'Accept' => 'application/json'
        ],
        'timeout' => 10,
      ]);

      $end_time = microtime(true);
      $response_time = round($end_time - $start_time, 2);

      $status_code = $response->getStatusCode();

      return new JsonResponse([
        'success' => ($status_code >= 200 && $status_code < 500), // 401/403 is still connection success
        'message' => "Connection successful! Status: {$status_code}",
        'response_time' => $response_time,
        'status_code' => $status_code,
        'url' => $sms_api_url
      ]);

    } catch (GuzzleException $e) {
      $end_time = microtime(true);
      $response_time = round($end_time - $start_time, 2);

      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Connection failed: ' . $e->getMessage(),
        'error' => $e->getMessage(),
        'response_time' => $response_time,
        'url' => $sms_api_url
      ]);
    }
  }

  /**
   * Ping email server.
   */
  public function pingEmailServer(Request $request) {
    $config = $this->config('avt_communication.settings');
    $email_api_url = $config->get('email.api_url') ?? 'http://172.20.10.112/mailapi/email_api.php';
    
    // Extract hostname from URL
    $parsed_url = parse_url($email_api_url);
    $hostname = $parsed_url['host'] ?? '172.20.10.112';

    try {
      $output = shell_exec("ping -c 3 {$hostname} 2>&1");
      
      if (strpos($output, '3 received') !== false || strpos($output, 'bytes from') !== false) {
        return new JsonResponse([
          'success' => TRUE,
          'message' => "Host {$hostname} is reachable via ping.\n\nPing output:\n{$output}"
        ]);
      } else {
        return new JsonResponse([
          'success' => FALSE,
          'message' => "Host {$hostname} is not reachable via ping.\n\nPing output:\n{$output}"
        ]);
      }
    } catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => "Ping test failed: " . $e->getMessage()
      ]);
    }
  }

  /**
   * Build configuration display.
   */
  private function buildConfigDisplay() {
    $config = $this->config('avt_communication.settings');
    
    $display = '<table style="width: 100%; border-collapse: collapse;">';
    $display .= '<tr style="background: #f8f9fa;"><th style="padding: 8px; border: 1px solid #ddd;">Setting</th><th style="padding: 8px; border: 1px solid #ddd;">Value</th></tr>';
    
    $settings = [
      'Email Enabled' => $config->get('email.enabled') ? 'Yes' : 'No',
      'Email API URL' => $config->get('email.api_url') ?? 'Not set',
      'Email Timeout' => $config->get('email.timeout') ?? '30',
      'Email Fallback to Drupal' => $config->get('email.fallback_to_drupal') ? 'Yes' : 'No',
      'SMS Enabled' => $config->get('sms.enabled') ? 'Yes' : 'No',
      'SMS API URL' => $config->get('sms.api_url') ?? 'Not set',
      'SMS Bearer Token' => $config->get('sms.bearer_token') ? 'Set (hidden)' : 'Not set',
    ];

    foreach ($settings as $key => $value) {
      $display .= '<tr><td style="padding: 8px; border: 1px solid #ddd;">' . $key . '</td><td style="padding: 8px; border: 1px solid #ddd;">' . $value . '</td></tr>';
    }
    
    $display .= '</table>';
    return $display;
  }

}