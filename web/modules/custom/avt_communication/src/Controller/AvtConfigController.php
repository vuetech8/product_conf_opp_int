<?php

namespace Drupal\avt_communication\Controller;

use Drupal\avt_communication\Service\AvtCommunicationService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * AVT Configuration Controller.
 * 
 * Provides dedicated configuration pages for SMS and Email settings.
 */
class AvtConfigController extends ControllerBase {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The AVT Communication service.
   *
   * @var \Drupal\avt_communication\Service\AvtCommunicationService
   */
  protected $avtCommunicationService;

  /**
   * Constructs a new AvtConfigController object.
   */
  public function __construct(ConfigFactoryInterface $config_factory, AvtCommunicationService $avt_communication_service) {
    $this->configFactory = $config_factory;
    $this->avtCommunicationService = $avt_communication_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('avt_communication.service')
    );
  }

  /**
   * SMS Configuration page.
   */
  public function smsConfig() {
    $config = $this->configFactory->get('avt_communication.settings');
    
    $build = [];

    // Header
    $build['header'] = [
      '#markup' => '
        <div class="config-header sms-header">
          <h1>📱 SMS Configuration</h1>
          <p>Configure BSNL SMS API settings and templates</p>
        </div>
      ',
    ];

    // Navigation
    $dashboard_link = Link::fromTextAndUrl('← Back to Dashboard', Url::fromRoute('avt_communication.dashboard'))->toString();
    $test_link = Link::fromTextAndUrl('🧪 Test SMS', Url::fromRoute('avt_communication.test'))->toString();
    $overview_link = Link::fromTextAndUrl('🏠 AVT Overview', Url::fromRoute('avt_communication.overview'))->toString();

    $build['navigation'] = [
      '#markup' => '
        <div class="config-navigation">
          ' . $dashboard_link . '
          ' . $test_link . '
          ' . $overview_link . '
        </div>
      ',
    ];

    // Current Configuration Status
    $sms_url = $config->get('sms_api_url') ?: 'Not configured';
    $sms_token = $config->get('sms_bearer_token') ? 'Configured (Hidden)' : 'Not configured';
    $sms_template = $config->get('sms_template_id') ?: 'Not configured';
    $sms_enabled = $config->get('sms_enabled') ? 'Enabled' : 'Disabled';

    $build['status'] = [
      '#markup' => '
        <div class="config-status-card">
          <h2>📊 Current SMS Configuration Status</h2>
          <div class="status-grid">
            <div class="status-item">
              <label>Service Status:</label>
              <span class="status-value ' . ($sms_enabled ? 'enabled' : 'disabled') . '">' . $sms_enabled . '</span>
            </div>
            <div class="status-item">
              <label>API URL:</label>
              <span class="status-value">' . htmlspecialchars($sms_url) . '</span>
            </div>
            <div class="status-item">
              <label>Bearer Token:</label>
              <span class="status-value">' . $sms_token . '</span>
            </div>
            <div class="status-item">
              <label>Template ID:</label>
              <span class="status-value">' . htmlspecialchars($sms_template) . '</span>
            </div>
          </div>
        </div>
      ',
    ];

    // Configuration Form
    $build['config_form'] = [
      '#markup' => '
        <div class="config-form-card">
          <h2>⚙️ SMS API Configuration</h2>
          <form id="sms-config-form" class="config-form">
            
            <div class="form-section">
              <h3>🔗 API Connection Settings</h3>
              
              <div class="form-group">
                <label for="sms_enabled">
                  <input type="checkbox" id="sms_enabled" name="sms_enabled" ' . ($config->get('sms_enabled') ? 'checked' : '') . '>
                  Enable SMS Service
                </label>
                <small>Check to enable SMS functionality system-wide</small>
              </div>

              <div class="form-group">
                <label for="sms_api_url">SMS API URL *</label>
                <input type="url" id="sms_api_url" name="sms_api_url" value="' . htmlspecialchars($config->get('sms_api_url') ?: '') . '" 
                       placeholder="https://sms.bsnl.co.in/api/v1/send" required>
                <small>BSNL SMS API endpoint URL</small>
              </div>

              <div class="form-group">
                <label for="sms_bearer_token">Bearer Token *</label>
                <input type="password" id="sms_bearer_token" name="sms_bearer_token" 
                       placeholder="' . ($config->get('sms_bearer_token') ? 'Token configured (hidden)' : 'Enter your BSNL API bearer token') . '">
                <small>Your BSNL API authentication token</small>
                <button type="button" onclick="togglePasswordVisibility(\'sms_bearer_token\')" class="toggle-password">👁️ Show</button>
              </div>
            </div>

            <div class="form-section">
              <h3>📋 Template Settings</h3>
              
              <div class="form-group">
                <label for="sms_template_id">DLT Template ID *</label>
                <input type="text" id="sms_template_id" name="sms_template_id" value="' . htmlspecialchars($config->get('sms_template_id') ?: '') . '" 
                       placeholder="1234567890123456789" required>
                <small>19-digit DLT (Distributed Ledger Technology) approved template ID</small>
              </div>

              <div class="form-group">
                <label for="sms_sender_id">Sender ID</label>
                <input type="text" id="sms_sender_id" name="sms_sender_id" value="' . htmlspecialchars($config->get('sms_sender_id') ?: 'AVTCOM') . '" 
                       placeholder="AVTCOM" maxlength="6">
                <small>6-character sender ID (approved by telecom authority)</small>
              </div>
            </div>

            <div class="form-section">
              <h3>⚡ Performance Settings</h3>
              
              <div class="form-group">
                <label for="sms_rate_limit">Rate Limit (per minute)</label>
                <input type="number" id="sms_rate_limit" name="sms_rate_limit" value="' . ($config->get('sms_rate_limit') ?: '60') . '" 
                       min="1" max="1000">
                <small>Maximum SMS messages per minute (default: 60)</small>
              </div>

              <div class="form-group">
                <label for="sms_timeout">Request Timeout (seconds)</label>
                <input type="number" id="sms_timeout" name="sms_timeout" value="' . ($config->get('sms_timeout') ?: '30') . '" 
                       min="5" max="120">
                <small>API request timeout in seconds (default: 30)</small>
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">💾 Save SMS Configuration</button>
              <button type="button" onclick="testSmsConnection()" class="btn btn-secondary">🧪 Test Connection</button>
              <button type="button" onclick="resetSmsForm()" class="btn btn-danger">🔄 Reset Form</button>
            </div>
          </form>
        </div>
      ',
    ];

    // Testing Section
    $build['test_section'] = [
      '#markup' => '
        <div class="test-section-card">
          <h2>🧪 Quick SMS Test</h2>
          <form id="sms-test-form" class="test-form">
            <div class="form-group">
              <label for="test_mobile">Mobile Number</label>
              <input type="tel" id="test_mobile" name="test_mobile" placeholder="+919876543210" pattern="[+][0-9]{12,13}">
              <small>Include country code (e.g., +919876543210)</small>
            </div>
            
            <div class="form-group">
              <label for="test_message">Test Message</label>
              <textarea id="test_message" name="test_message" rows="3" placeholder="This is a test message from AVT Communication System."></textarea>
              <small>Keep message under 160 characters for single SMS</small>
            </div>
            
            <div class="form-actions">
              <button type="submit" class="btn btn-test">📱 Send Test SMS</button>
            </div>
          </form>
          
          <div id="sms-test-result" class="test-result"></div>
        </div>
      ',
    ];

    // Help Section
    $build['help'] = [
      '#markup' => '
        <div class="help-section">
          <h2>❓ SMS Configuration Help</h2>
          <div class="help-content">
            <div class="help-item">
              <h4>🔗 Getting BSNL SMS API Access</h4>
              <p>Contact your BSNL representative or SMS gateway provider to obtain:</p>
              <ul>
                <li>SMS API endpoint URL</li>
                <li>Bearer authentication token</li>
                <li>DLT approved template IDs</li>
                <li>Sender ID registration</li>
              </ul>
            </div>
            
            <div class="help-item">
              <h4>📋 DLT Template Guidelines</h4>
              <p>Distributed Ledger Technology (DLT) compliance:</p>
              <ul>
                <li>All commercial SMS must use DLT approved templates</li>
                <li>Template ID must be 19 digits long</li>
                <li>Message content must match exactly with approved template</li>
                <li>Variables in template use {#var#} format</li>
              </ul>
            </div>
            
            <div class="help-item">
              <h4>⚡ Rate Limiting Best Practices</h4>
              <ul>
                <li>Set rate limits based on your API plan</li>
                <li>Consider peak usage times</li>
                <li>Monitor failed delivery attempts</li>
                <li>Implement retry mechanisms for failed messages</li>
              </ul>
            </div>
          </div>
        </div>
      ',
    ];

    // Add JavaScript and CSS
    $this->addSmsConfigAssets($build);

    return $build;
  }

  /**
   * Email Configuration page.
   */
  public function emailConfig() {
    $config = $this->configFactory->get('avt_communication.settings');
    
    $build = [];

    // Header
    $build['header'] = [
      '#markup' => '
        <div class="config-header email-header">
          <h1>📧 Email Configuration</h1>
          <p>Configure Custom Email API settings and templates</p>
        </div>
      ',
    ];

    // Navigation
    $dashboard_link = Link::fromTextAndUrl('← Back to Dashboard', Url::fromRoute('avt_communication.dashboard'))->toString();
    $test_link = Link::fromTextAndUrl('🧪 Test Email', Url::fromRoute('avt_communication.test'))->toString();
    $overview_link = Link::fromTextAndUrl('🏠 AVT Overview', Url::fromRoute('avt_communication.overview'))->toString();

    $build['navigation'] = [
      '#markup' => '
        <div class="config-navigation">
          ' . $dashboard_link . '
          ' . $test_link . '
          ' . $overview_link . '
        </div>
      ',
    ];

    // Current Configuration Status
    $email_url = $config->get('email_api_url') ?: 'Not configured';
    $from_email = $config->get('email_from_email') ?: 'Not configured';
    $from_name = $config->get('email_from_name') ?: 'Not configured';
    $email_enabled = $config->get('email_enabled') ? 'Enabled' : 'Disabled';

    $build['status'] = [
      '#markup' => '
        <div class="config-status-card">
          <h2>📊 Current Email Configuration Status</h2>
          <div class="status-grid">
            <div class="status-item">
              <label>Service Status:</label>
              <span class="status-value ' . ($email_enabled ? 'enabled' : 'disabled') . '">' . $email_enabled . '</span>
            </div>
            <div class="status-item">
              <label>API URL:</label>
              <span class="status-value">' . htmlspecialchars($email_url) . '</span>
            </div>
            <div class="status-item">
              <label>From Email:</label>
              <span class="status-value">' . htmlspecialchars($from_email) . '</span>
            </div>
            <div class="status-item">
              <label>From Name:</label>
              <span class="status-value">' . htmlspecialchars($from_name) . '</span>
            </div>
          </div>
        </div>
      ',
    ];

    // Configuration Form
    $build['config_form'] = [
      '#markup' => '
        <div class="config-form-card">
          <h2>⚙️ Email API Configuration</h2>
          <form id="email-config-form" class="config-form">
            
            <div class="form-section">
              <h3>🔗 API Connection Settings</h3>
              
              <div class="form-group">
                <label for="email_enabled">
                  <input type="checkbox" id="email_enabled" name="email_enabled" ' . ($config->get('email_enabled') ? 'checked' : '') . '>
                  Enable Email Service
                </label>
                <small>Check to enable email functionality system-wide</small>
              </div>

              <div class="form-group">
                <label for="email_api_url">Email API URL *</label>
                <input type="url" id="email_api_url" name="email_api_url" value="' . htmlspecialchars($config->get('email_api_url') ?: '') . '" 
                       placeholder="https://your-email-api.com/send" required>
                <small>Your custom email API endpoint URL</small>
              </div>
            </div>

            <div class="form-section">
              <h3>📧 Sender Information</h3>
              
              <div class="form-group">
                <label for="email_from_email">From Email Address *</label>
                <input type="email" id="email_from_email" name="email_from_email" value="' . htmlspecialchars($config->get('email_from_email') ?: '') . '" 
                       placeholder="noreply@yourdomain.com" required>
                <small>Default sender email address</small>
              </div>

              <div class="form-group">
                <label for="email_from_name">From Name *</label>
                <input type="text" id="email_from_name" name="email_from_name" value="' . htmlspecialchars($config->get('email_from_name') ?: '') . '" 
                       placeholder="AVT Communication System" required>
                <small>Default sender display name</small>
              </div>

              <div class="form-group">
                <label for="email_reply_to">Reply-To Email</label>
                <input type="email" id="email_reply_to" name="email_reply_to" value="' . htmlspecialchars($config->get('email_reply_to') ?: '') . '" 
                       placeholder="support@yourdomain.com">
                <small>Email address for replies (optional)</small>
              </div>
            </div>

            <div class="form-section">
              <h3>🎨 Template Settings</h3>
              
              <div class="form-group">
                <label for="email_use_html">
                  <input type="checkbox" id="email_use_html" name="email_use_html" ' . (($config->get('email_use_html') !== NULL ? $config->get('email_use_html') : TRUE) ? 'checked' : '') . '>
                  Enable HTML Templates
                </label>
                <small>Use professional HTML email templates with styling</small>
              </div>

              <div class="form-group">
                <label for="email_signature">Default Email Signature</label>
                <textarea id="email_signature" name="email_signature" rows="4" placeholder="Best regards,
AVT Communication System">' . htmlspecialchars($config->get('email_signature') ?: '') . '</textarea>
                <small>Default signature added to all emails (supports HTML if enabled)</small>
              </div>
            </div>

            <div class="form-section">
              <h3>⚡ Performance Settings</h3>
              
              <div class="form-group">
                <label for="email_rate_limit">Rate Limit (per minute)</label>
                <input type="number" id="email_rate_limit" name="email_rate_limit" value="' . ($config->get('email_rate_limit') ?: '120') . '" 
                       min="1" max="1000">
                <small>Maximum emails per minute (default: 120)</small>
              </div>

              <div class="form-group">
                <label for="email_timeout">Request Timeout (seconds)</label>
                <input type="number" id="email_timeout" name="email_timeout" value="' . ($config->get('email_timeout') ?: '60') . '" 
                       min="5" max="300">
                <small>API request timeout in seconds (default: 60)</small>
              </div>

              <div class="form-group">
                <label for="email_batch_size">Batch Size</label>
                <input type="number" id="email_batch_size" name="email_batch_size" value="' . ($config->get('email_batch_size') ?: '50') . '" 
                       min="1" max="100">
                <small>Maximum emails per batch request (default: 50)</small>
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">💾 Save Email Configuration</button>
              <button type="button" onclick="testEmailConnection()" class="btn btn-secondary">🧪 Test Connection</button>
              <button type="button" onclick="resetEmailForm()" class="btn btn-danger">🔄 Reset Form</button>
            </div>
          </form>
        </div>
      ',
    ];

    // Testing Section
    $build['test_section'] = [
      '#markup' => '
        <div class="test-section-card">
          <h2>🧪 Quick Email Test</h2>
          <form id="email-test-form" class="test-form">
            <div class="form-group">
              <label for="test_email_to">To Email Address</label>
              <input type="email" id="test_email_to" name="test_email_to" placeholder="test@example.com" required>
              <small>Email address to send test message</small>
            </div>
            
            <div class="form-group">
              <label for="test_email_subject">Subject</label>
              <input type="text" id="test_email_subject" name="test_email_subject" placeholder="Test Email from AVT Communication System">
              <small>Email subject line</small>
            </div>
            
            <div class="form-group">
              <label for="test_email_body">Message Body</label>
              <textarea id="test_email_body" name="test_email_body" rows="4" placeholder="This is a test email from the AVT Communication System to verify the email configuration is working properly."></textarea>
              <small>Email message content (HTML supported if enabled)</small>
            </div>
            
            <div class="form-actions">
              <button type="submit" class="btn btn-test">📧 Send Test Email</button>
            </div>
          </form>
          
          <div id="email-test-result" class="test-result"></div>
        </div>
      ',
    ];

    // Help Section
    $build['help'] = [
      '#markup' => '
        <div class="help-section">
          <h2>❓ Email Configuration Help</h2>
          <div class="help-content">
            <div class="help-item">
              <h4>🔗 API Integration</h4>
              <p>The system uses a custom JSON API format:</p>
              <ul>
                <li>POST request with JSON payload</li>
                <li>Standard HTTP response codes</li>
                <li>Supports HTML and plain text emails</li>
                <li>BCC support for copies</li>
              </ul>
            </div>
            
            <div class="help-item">
              <h4>🎨 HTML Templates</h4>
              <p>When HTML templates are enabled:</p>
              <ul>
                <li>Professional responsive email design</li>
                <li>Automatic plain text fallback</li>
                <li>Support for custom CSS styling</li>
                <li>Mobile-friendly layout</li>
              </ul>
            </div>
            
            <div class="help-item">
              <h4>⚡ Delivery Best Practices</h4>
              <ul>
                <li>Monitor bounce and spam rates</li>
                <li>Use appropriate rate limiting</li>
                <li>Implement proper error handling</li>
                <li>Test email deliverability regularly</li>
              </ul>
            </div>
          </div>
        </div>
      ',
    ];

    // Add JavaScript and CSS
    $this->addEmailConfigAssets($build);

    return $build;
  }

  /**
   * AJAX endpoint to save SMS configuration.
   */
  public function saveSmsConfig(Request $request) {
    if ($request->getMethod() !== 'POST') {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    if (!$data) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid JSON data'], 400);
    }

    try {
      $config = $this->configFactory->getEditable('avt_communication.settings');
      
      // Save SMS settings
      $config->set('sms_enabled', !empty($data['sms_enabled']));
      $config->set('sms_api_url', $data['sms_api_url'] ?? '');
      
      // Only update token if provided
      if (!empty($data['sms_bearer_token'])) {
        $config->set('sms_bearer_token', $data['sms_bearer_token']);
      }
      
      $config->set('sms_template_id', $data['sms_template_id'] ?? '');
      $config->set('sms_sender_id', $data['sms_sender_id'] ?? 'AVTCOM');
      $config->set('sms_rate_limit', intval($data['sms_rate_limit'] ?? 60));
      $config->set('sms_timeout', intval($data['sms_timeout'] ?? 30));
      
      $config->save();

      return new JsonResponse(['success' => TRUE, 'message' => 'SMS configuration saved successfully']);
    }
    catch (\Exception $e) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Failed to save configuration: ' . $e->getMessage()], 500);
    }
  }

  /**
   * AJAX endpoint to save email configuration.
   */
  public function saveEmailConfig(Request $request) {
    if ($request->getMethod() !== 'POST') {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request method'], 405);
    }

    $data = json_decode($request->getContent(), TRUE);
    if (!$data) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid JSON data'], 400);
    }

    try {
      $config = $this->configFactory->getEditable('avt_communication.settings');
      
      // Save email settings
      $config->set('email_enabled', !empty($data['email_enabled']));
      $config->set('email_api_url', $data['email_api_url'] ?? '');
      $config->set('email_from_email', $data['email_from_email'] ?? '');
      $config->set('email_from_name', $data['email_from_name'] ?? '');
      $config->set('email_reply_to', $data['email_reply_to'] ?? '');
      $config->set('email_use_html', !empty($data['email_use_html']));
      $config->set('email_signature', $data['email_signature'] ?? '');
      $config->set('email_rate_limit', intval($data['email_rate_limit'] ?? 120));
      $config->set('email_timeout', intval($data['email_timeout'] ?? 60));
      $config->set('email_batch_size', intval($data['email_batch_size'] ?? 50));
      
      $config->save();

      return new JsonResponse(['success' => TRUE, 'message' => 'Email configuration saved successfully']);
    }
    catch (\Exception $e) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Failed to save configuration: ' . $e->getMessage()], 500);
    }
  }

  /**
   * Add CSS and JavaScript assets for SMS configuration page.
   */
  protected function addSmsConfigAssets(&$build) {
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => $this->getConfigStyles() . '
          .sms-header {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 50%, #fecfef 100%);
          }
        ',
      ],
      'sms-config-styles',
    ];

    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => $this->getConfigScripts() . '
          // SMS-specific functions
          function testSmsConnection() {
            showNotification("Testing SMS connection...", "info");
            // Implementation for SMS connection test
          }
          
          function resetSmsForm() {
            if (confirm("Are you sure you want to reset the SMS configuration form?")) {
              document.getElementById("sms-config-form").reset();
            }
          }
        ',
      ],
      'sms-config-scripts',
    ];
  }

  /**
   * Add CSS and JavaScript assets for email configuration page.
   */
  protected function addEmailConfigAssets(&$build) {
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => $this->getConfigStyles() . '
          .email-header {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
          }
        ',
      ],
      'email-config-styles',
    ];

    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => $this->getConfigScripts() . '
          // Email-specific functions
          function testEmailConnection() {
            showNotification("Testing email connection...", "info");
            // Implementation for email connection test
          }
          
          function resetEmailForm() {
            if (confirm("Are you sure you want to reset the email configuration form?")) {
              document.getElementById("email-config-form").reset();
            }
          }
        ',
      ],
      'email-config-scripts',
    ];
  }

  /**
   * Get shared CSS styles for configuration pages.
   */
  protected function getConfigStyles() {
    return '
      .config-header {
        padding: 40px;
        color: white;
        text-align: center;
        border-radius: 12px;
        margin-bottom: 30px;
      }

      .config-header h1 {
        font-size: 2.5em;
        margin: 0;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
      }

      .config-navigation {
        text-align: center;
        margin-bottom: 30px;
      }

      .config-navigation a {
        display: inline-block;
        margin: 0 10px;
        padding: 10px 20px;
        background: #f8f9fa;
        color: #495057;
        text-decoration: none;
        border-radius: 6px;
        border: 1px solid #dee2e6;
        transition: all 0.2s ease;
      }

      .config-navigation a:hover {
        background: #007bff;
        color: white;
        border-color: #007bff;
      }

      .config-status-card {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 30px;
      }

      .config-status-card h2 {
        margin: 0 0 20px 0;
        color: #333;
      }

      .status-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
      }

      .status-item {
        display: flex;
        justify-content: space-between;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 6px;
        border: 1px solid #dee2e6;
      }

      .status-item label {
        font-weight: bold;
        color: #495057;
      }

      .status-value {
        color: #6c757d;
      }

      .status-value.enabled {
        color: #28a745;
        font-weight: bold;
      }

      .status-value.disabled {
        color: #dc3545;
        font-weight: bold;
      }

      .config-form-card {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 30px;
        margin-bottom: 30px;
      }

      .config-form-card h2 {
        margin: 0 0 25px 0;
        color: #333;
        border-bottom: 2px solid #f8f9fa;
        padding-bottom: 15px;
      }

      .form-section {
        margin-bottom: 30px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #dee2e6;
      }

      .form-section h3 {
        margin: 0 0 20px 0;
        color: #495057;
        font-size: 1.3em;
      }

      .form-group {
        margin-bottom: 20px;
      }

      .form-group label {
        display: block;
        font-weight: bold;
        margin-bottom: 8px;
        color: #495057;
      }

      .form-group input[type="checkbox"] {
        margin-right: 8px;
      }

      .form-group input,
      .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        font-size: 1em;
        transition: border-color 0.2s ease;
      }

      .form-group input:focus,
      .form-group textarea:focus {
        border-color: #007bff;
        outline: none;
        box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
      }

      .form-group small {
        display: block;
        margin-top: 5px;
        color: #6c757d;
        font-size: 0.9em;
      }

      .toggle-password {
        background: #6c757d;
        color: white;
        border: none;
        padding: 5px 10px;
        border-radius: 4px;
        margin-top: 5px;
        cursor: pointer;
        font-size: 0.8em;
      }

      .form-actions {
        margin-top: 30px;
        text-align: center;
        padding-top: 20px;
        border-top: 1px solid #dee2e6;
      }

      .btn {
        display: inline-block;
        padding: 12px 25px;
        margin: 0 8px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        font-weight: bold;
        transition: all 0.2s ease;
      }

      .btn-primary {
        background: linear-gradient(45deg, #007bff, #0056b3);
        color: white;
      }

      .btn-primary:hover {
        background: linear-gradient(45deg, #0056b3, #004085);
        transform: translateY(-2px);
      }

      .btn-secondary {
        background: #6c757d;
        color: white;
      }

      .btn-secondary:hover {
        background: #545b62;
      }

      .btn-danger {
        background: #dc3545;
        color: white;
      }

      .btn-danger:hover {
        background: #c82333;
      }

      .btn-test {
        background: linear-gradient(45deg, #28a745, #20c997);
        color: white;
      }

      .btn-test:hover {
        background: linear-gradient(45deg, #20c997, #17a2b8);
        transform: translateY(-2px);
      }

      .test-section-card {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 30px;
      }

      .test-section-card h2 {
        margin: 0 0 20px 0;
        color: #333;
      }

      .test-result {
        margin-top: 20px;
        padding: 15px;
        border-radius: 6px;
        display: none;
      }

      .test-result.success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
      }

      .test-result.error {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
      }

      .help-section {
        background: #e9ecef;
        border-radius: 10px;
        padding: 25px;
      }

      .help-section h2 {
        margin: 0 0 20px 0;
        color: #495057;
      }

      .help-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
      }

      .help-item {
        background: white;
        padding: 20px;
        border-radius: 8px;
        border: 1px solid #dee2e6;
      }

      .help-item h4 {
        margin: 0 0 10px 0;
        color: #495057;
      }

      .help-item ul {
        margin: 10px 0;
        padding-left: 20px;
      }

      .help-item li {
        margin: 5px 0;
        color: #6c757d;
      }

      @media (max-width: 768px) {
        .config-header h1 {
          font-size: 2em;
        }
        
        .config-navigation a {
          display: block;
          margin: 5px 0;
        }
        
        .status-grid {
          grid-template-columns: 1fr;
        }
        
        .help-content {
          grid-template-columns: 1fr;
        }
        
        .btn {
          display: block;
          margin: 8px 0;
        }
      }
    ';
  }

  /**
   * Get shared JavaScript for configuration pages.
   */
  protected function getConfigScripts() {
    return '
      // Form submission handlers
      document.addEventListener("DOMContentLoaded", function() {
        const smsForm = document.getElementById("sms-config-form");
        const emailForm = document.getElementById("email-config-form");
        
        if (smsForm) {
          smsForm.addEventListener("submit", function(e) {
            e.preventDefault();
            saveSmsConfiguration();
          });
        }
        
        if (emailForm) {
          emailForm.addEventListener("submit", function(e) {
            e.preventDefault();
            saveEmailConfiguration();
          });
        }
      });

      function saveSmsConfiguration() {
        const form = document.getElementById("sms-config-form");
        const formData = new FormData(form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
          if (key.includes("checkbox")) {
            data[key] = form.querySelector(`[name="${key}"]`).checked;
          } else {
            data[key] = value;
          }
        }
        
        showNotification("Saving SMS configuration...", "info");
        
        fetch("/admin/config/system/avt-communication/save-sms-config", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            showNotification(result.message, "success");
            setTimeout(() => location.reload(), 2000);
          } else {
            showNotification(result.message, "error");
          }
        })
        .catch(error => {
          showNotification("Failed to save configuration: " + error.message, "error");
        });
      }

      function saveEmailConfiguration() {
        const form = document.getElementById("email-config-form");
        const formData = new FormData(form);
        const data = {};
        
        for (let [key, value] of formData.entries()) {
          if (key.includes("checkbox")) {
            data[key] = form.querySelector(`[name="${key}"]`).checked;
          } else {
            data[key] = value;
          }
        }
        
        showNotification("Saving email configuration...", "info");
        
        fetch("/admin/config/system/avt-communication/save-email-config", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
          if (result.success) {
            showNotification(result.message, "success");
            setTimeout(() => location.reload(), 2000);
          } else {
            showNotification(result.message, "error");
          }
        })
        .catch(error => {
          showNotification("Failed to save configuration: " + error.message, "error");
        });
      }

      function togglePasswordVisibility(fieldId) {
        const field = document.getElementById(fieldId);
        const button = field.nextElementSibling.nextElementSibling;
        
        if (field.type === "password") {
          field.type = "text";
          button.textContent = "🙈 Hide";
        } else {
          field.type = "password";
          button.textContent = "👁️ Show";
        }
      }

      function showNotification(message, type) {
        const notification = document.createElement("div");
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        
        notification.style.cssText = `
          position: fixed;
          top: 20px;
          right: 20px;
          padding: 15px 20px;
          border-radius: 6px;
          color: white;
          font-weight: bold;
          z-index: 10000;
          animation: slideInRight 0.3s ease;
        `;
        
        if (type === "success") {
          notification.style.backgroundColor = "#28a745";
        } else if (type === "error") {
          notification.style.backgroundColor = "#dc3545";
        } else {
          notification.style.backgroundColor = "#007bff";
        }
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
          notification.remove();
        }, 5000);
      }
    ';
  }

}