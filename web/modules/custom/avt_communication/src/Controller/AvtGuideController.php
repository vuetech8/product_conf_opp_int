<?php

namespace Drupal\avt_communication\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * AVT User Guide Controller.
 * 
 * Provides comprehensive user guide and documentation for AVT system.
 */
class AvtGuideController extends ControllerBase {

  /**
   * User Guide and Documentation page.
   */
  public function userGuide() {
    $build = [];

    // Header Section
    $build['header'] = [
      '#markup' => '
        <div class="guide-header">
          <h1>📚 AVT System User Guide</h1>
          <p class="subtitle">Complete documentation and navigation help for all AVT modules</p>
        </div>
      ',
    ];

    // Quick Navigation
    $dashboard_link = Link::fromTextAndUrl('🚀 Dashboard', Url::fromRoute('avt_communication.dashboard'))->toString();
    $overview_link = Link::fromTextAndUrl('🏠 AVT Overview', Url::fromRoute('avt_communication.overview'))->toString();
    $sms_config_link = Link::fromTextAndUrl('📱 SMS Config', Url::fromRoute('avt_communication.sms_config'))->toString();
    $email_config_link = Link::fromTextAndUrl('📧 Email Config', Url::fromRoute('avt_communication.email_config'))->toString();

    // Add debug and testing links
    $debug_link = Link::fromTextAndUrl('🔍 Debug Tools', Url::fromRoute('avt_communication.debug'))->toString();
    $testing_link = Link::fromTextAndUrl('🧪 API Testing', Url::fromRoute('avt_communication.test'))->toString();

    $build['quick_nav'] = [
      '#markup' => '
        <div class="guide-quick-nav">
          <h2>🎯 Quick Navigation</h2>
          <div class="nav-cards">
            <div class="nav-card primary">
              <h3>Main Pages</h3>
              <div class="nav-links">
                ' . $overview_link . '
                ' . $dashboard_link . '
              </div>
            </div>
            <div class="nav-card secondary">
              <h3>Configuration</h3>
              <div class="nav-links">
                ' . $sms_config_link . '
                ' . $email_config_link . '
              </div>
            </div>
            <div class="nav-card tertiary">
              <h3>Debug & Testing</h3>
              <div class="nav-links">
                ' . $debug_link . '
                ' . $testing_link . '
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Table of Contents
    $build['toc'] = [
      '#markup' => '
        <div class="guide-toc">
          <h2>📋 Table of Contents</h2>
          <div class="toc-grid">
            <div class="toc-section">
              <h3>📡 Communication System</h3>
              <ul>
                <li><a href="#getting-started">Getting Started</a></li>
                <li><a href="#sms-setup">SMS Setup Guide</a></li>
                <li><a href="#email-setup">Email Setup Guide</a></li>
                <li><a href="#testing">Testing & Troubleshooting</a></li>
              </ul>
            </div>
            <div class="toc-section">
              <h3>📝 AVT Custom Webform</h3>
              <ul>
                <li><a href="#webform-user-guide">Complete User Guide</a></li>
                <li><a href="#communication-integration">Integration Overview</a></li>
                <li><a href="#communication-integration">Architecture Changes</a></li>
                <li><a href="#communication-integration">Using Communication Services</a></li>
                <li><a href="#communication-integration">Reference Verification Workflow</a></li>
                <li><a href="#communication-integration">Configuration & Benefits</a></li>
              </ul>
            </div>
            <div class="toc-section">
              <h3>🔧 Advanced Topics</h3>
              <ul>
                <li><a href="#global-helpers">Global Helper Functions</a></li>
                <li><a href="#api-reference">API Reference</a></li>
                <li><a href="#best-practices">Best Practices</a></li>
                <li><a href="#troubleshooting">Common Issues</a></li>
              </ul>
            </div>
          </div>
        </div>
      ',
    ];

    // Getting Started Section
    $build['getting_started'] = [
      '#markup' => '
        <div id="getting-started" class="guide-section">
          <h2>🚀 Getting Started with AVT Communication System</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>Step 1: Overview & Access</h3>
              <p>The AVT Communication System provides unified SMS and Email functionality for your Drupal site.</p>
              <div class="step-details">
                <h4>Main Entry Points:</h4>
                <ul>
                  <li><strong>AVT Overview:</strong> <code>/admin/config/system/avt-settings</code> - Main system overview and status</li>
                  <li><strong>Communication Dashboard:</strong> <code>/admin/config/system/avt-communication</code> - Interactive control panel</li>
                  <li><strong>SMS Configuration:</strong> <code>/admin/config/system/avt-communication/sms-config</code> - SMS API settings</li>
                  <li><strong>Email Configuration:</strong> <code>/admin/config/system/avt-communication/email-config</code> - Email API settings</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Step 2: Navigation Menu</h3>
              <p>Access all AVT features through the main navigation menu:</p>
              <div class="step-details">
                <h4>Menu Structure:</h4>
                <pre class="code-block">🚀 AVT Settings
├── 📡 Communication System
│   ├── 🚀 Dashboard & Control Panel
│   ├── 📱 SMS Configuration
│   ├── 📧 Email Configuration  
│   ├── 🧪 API Testing Interface
│   └── ⚙️ Advanced Settings
├── 📝 Custom Webform System
│   ├── ⚙️ Webform Settings
│   ├── 📡 Communication Settings
│   └── 🧪 Communication Test
└── 📚 User Guide & Documentation</pre>
              </div>
            </div>

            <div class="guide-step">
              <h3>Step 3: Initial Setup Checklist</h3>
              <div class="checklist">
                <label><input type="checkbox"> Verify module installation and activation</label>
                <label><input type="checkbox"> Configure SMS API settings (URL, token, template)</label>
                <label><input type="checkbox"> Configure Email API settings (URL, sender info)</label>
                <label><input type="checkbox"> Test both SMS and Email functionality</label>
                <label><input type="checkbox"> Review global helper functions availability</label>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // SMS Setup Guide
    $build['sms_setup'] = [
      '#markup' => '
        <div id="sms-setup" class="guide-section">
          <h2>📱 SMS Setup Guide (BSNL API)</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>Prerequisites</h3>
              <div class="step-details">
                <ul>
                  <li><strong>BSNL SMS Gateway Account:</strong> Active account with SMS credits</li>
                  <li><strong>Bearer Token:</strong> Authentication token from BSNL</li>
                  <li><strong>DLT Registration:</strong> Template IDs approved for commercial SMS</li>
                  <li><strong>Sender ID:</strong> Registered 6-character sender identifier</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Configuration Steps</h3>
              <div class="step-details">
                <h4>1. Navigate to SMS Configuration</h4>
                <p>Go to: <strong>AVT Settings → Communication System → SMS Configuration</strong></p>
                
                <h4>2. Enter API Details</h4>
                <ul>
                  <li><strong>SMS API URL:</strong> <code>https://sms.bsnl.co.in/api/v1/send</code> (or your provider URL)</li>
                  <li><strong>Bearer Token:</strong> Your BSNL API authentication token</li>
                  <li><strong>DLT Template ID:</strong> 19-digit approved template identifier</li>
                  <li><strong>Sender ID:</strong> Your registered sender name (max 6 characters)</li>
                </ul>
                
                <h4>3. Performance Settings</h4>
                <ul>
                  <li><strong>Rate Limit:</strong> Messages per minute (default: 60)</li>
                  <li><strong>Timeout:</strong> API request timeout (default: 30 seconds)</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Testing SMS</h3>
              <div class="step-details">
                <p>Use the built-in testing interface:</p>
                <ol>
                  <li>Go to <strong>Communication Dashboard</strong></li>
                  <li>Use the <strong>SMS Testing Panel</strong></li>
                  <li>Enter a valid mobile number (with country code)</li>
                  <li>Write a test message</li>
                  <li>Click <strong>"Send Test SMS"</strong></li>
                </ol>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Email Setup Guide
    $build['email_setup'] = [
      '#markup' => '
        <div id="email-setup" class="guide-section">
          <h2>📧 Email Setup Guide (Custom API)</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>Prerequisites</h3>
              <div class="step-details">
                <ul>
                  <li><strong>Email API Endpoint:</strong> Your custom email service API URL</li>
                  <li><strong>Sender Credentials:</strong> Verified sender email and name</li>
                  <li><strong>Domain Authentication:</strong> SPF, DKIM records configured</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Configuration Steps</h3>
              <div class="step-details">
                <h4>1. Navigate to Email Configuration</h4>
                <p>Go to: <strong>AVT Settings → Communication System → Email Configuration</strong></p>
                
                <h4>2. Enter API Details</h4>
                <ul>
                  <li><strong>Email API URL:</strong> Your email service endpoint</li>
                  <li><strong>From Email:</strong> Default sender email address</li>
                  <li><strong>From Name:</strong> Default sender display name</li>
                  <li><strong>Reply-To Email:</strong> (Optional) Reply address</li>
                </ul>
                
                <h4>3. Template Settings</h4>
                <ul>
                  <li><strong>HTML Templates:</strong> Enable professional email formatting</li>
                  <li><strong>Email Signature:</strong> Default signature for all emails</li>
                </ul>
                
                <h4>4. Performance Settings</h4>
                <ul>
                  <li><strong>Rate Limit:</strong> Emails per minute (default: 120)</li>
                  <li><strong>Timeout:</strong> API request timeout (default: 60 seconds)</li>
                  <li><strong>Batch Size:</strong> Max emails per request (default: 50)</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Testing Email</h3>
              <div class="step-details">
                <p>Use the built-in testing interface:</p>
                <ol>
                  <li>Go to <strong>Communication Dashboard</strong></li>
                  <li>Use the <strong>Email Testing Panel</strong></li>
                  <li>Enter recipient email address</li>
                  <li>Add subject and message body</li>
                  <li>Click <strong>"Send Test Email"</strong></li>
                </ol>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Global Helper Functions
    $build['global_helpers'] = [
      '#markup' => '
        <div id="global-helpers" class="guide-section">
          <h2>🔧 Global Helper Functions</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>Available Helper Functions</h3>
              <div class="step-details">
                <p>The AVT Communication system provides static helper methods for easy access:</p>
                
                <h4>SMS Functions</h4>
                <pre class="code-block">// Send single SMS
AvtCommunicationHelper::sendSms($mobile, $message);

// Send bulk SMS
AvtCommunicationHelper::sendBulkSms($recipients, $message);

// Check SMS service status
AvtCommunicationHelper::isSmsServiceAvailable();</pre>

                <h4>Email Functions</h4>
                <pre class="code-block">// Send single email
AvtCommunicationHelper::sendEmail($to, $subject, $body);

// Send email with options
AvtCommunicationHelper::sendEmail($to, $subject, $body, [
  "from_email" => "custom@example.com",
  "from_name" => "Custom Sender",
  "bcc" => ["admin@example.com"],
  "use_html" => true
]);

// Send bulk emails
AvtCommunicationHelper::sendBulkEmail($recipients, $subject, $body);

// Check email service status
AvtCommunicationHelper::isEmailServiceAvailable();</pre>
              </div>
            </div>

            <div class="guide-step">
              <h3>Usage Examples</h3>
              <div class="step-details">
                <h4>In Custom Modules</h4>
                <pre class="code-block">// In your custom module
use Drupal\\avt_communication\\Helper\\AvtCommunicationHelper;

// Send notification SMS
$result = AvtCommunicationHelper::sendSms("+919876543210", "Your order is ready!");

if ($result["success"]) {
  \\Drupal::messenger()->addMessage("SMS sent successfully");
} else {
  \\Drupal::messenger()->addError("Failed to send SMS: " . $result["message"]);
}</pre>

                <h4>In Webform Handlers</h4>
                <pre class="code-block">// In webform submission handler
$email_result = AvtCommunicationHelper::sendEmail(
  $webform_submission->getData()["email"],
  "Form Submission Confirmation",
  "Thank you for your submission!"
);

$sms_result = AvtCommunicationHelper::sendSms(
  $webform_submission->getData()["mobile"],
  "Your form has been submitted successfully."
);</pre>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Best Practices
    $build['best_practices'] = [
      '#markup' => '
        <div id="best-practices" class="guide-section">
          <h2>⭐ Best Practices & Tips</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>SMS Best Practices</h3>
              <div class="step-details">
                <ul>
                  <li><strong>DLT Compliance:</strong> Always use approved DLT template IDs for commercial SMS</li>
                  <li><strong>Message Length:</strong> Keep messages under 160 characters to avoid multiple SMS charges</li>
                  <li><strong>Rate Limiting:</strong> Configure appropriate rate limits based on your API plan</li>
                  <li><strong>Error Handling:</strong> Always check return values and implement retry logic</li>
                  <li><strong>Testing:</strong> Test with real numbers in development environment</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Email Best Practices</h3>
              <div class="step-details">
                <ul>
                  <li><strong>Deliverability:</strong> Configure proper SPF, DKIM, and DMARC records</li>
                  <li><strong>HTML Templates:</strong> Use responsive HTML templates for better user experience</li>
                  <li><strong>Batch Processing:</strong> Use bulk email functions for multiple recipients</li>
                  <li><strong>Error Monitoring:</strong> Monitor bounce rates and delivery failures</li>
                  <li><strong>Content:</strong> Avoid spam-trigger words and maintain good content quality</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Security Considerations</h3>
              <div class="step-details">
                <ul>
                  <li><strong>API Keys:</strong> Keep bearer tokens and API credentials secure</li>
                  <li><strong>Input Validation:</strong> Always validate mobile numbers and email addresses</li>
                  <li><strong>Rate Limiting:</strong> Implement appropriate rate limits to prevent abuse</li>
                  <li><strong>Logging:</strong> Monitor API usage and potential security issues</li>
                  <li><strong>Permissions:</strong> Restrict configuration access to authorized users only</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Performance Tips</h3>
              <div class="step-details">
                <ul>
                  <li><strong>Bulk Operations:</strong> Use bulk functions for multiple messages</li>
                  <li><strong>Caching:</strong> Cache configuration settings to reduce database queries</li>
                  <li><strong>Queue Processing:</strong> Consider using Drupal\'s queue system for large volumes</li>
                  <li><strong>Error Recovery:</strong> Implement retry mechanisms for failed API calls</li>
                  <li><strong>Monitoring:</strong> Set up logging and monitoring for API performance</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // AVT Custom Webform Integration
    $build['webform_integration'] = [
      '#markup' => '
        <div id="communication-integration" class="guide-section">
          <h2>🔗 AVT Custom Webform Integration</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>Integration Overview</h3>
              <div class="step-details">
                <p>The AVT Custom Webform module has been refactored to use the centralized AVT Communication system. This provides:</p>
                <ul>
                  <li><strong>Unified API:</strong> Single point for all SMS and Email functionality</li>
                  <li><strong>Code Reusability:</strong> Shared communication logic across modules</li>
                  <li><strong>Centralized Configuration:</strong> Manage all communication settings in one place</li>
                  <li><strong>Consistent Error Handling:</strong> Standardized error responses and logging</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Architecture Changes</h3>
              <div class="step-details">
                <h4>Before Integration:</h4>
                <pre class="code-block">avt_custom_webform module
├── EmailService.php (977 lines - REMOVED)
├── CommunicationService.php (667 lines - REMOVED)  
├── EmailApiSettingsForm.php (REMOVED)
├── CommunicationSettingsForm.php (REMOVED)
└── CommunicationTestController.php (REMOVED)</pre>

                <h4>After Integration:</h4>
                <pre class="code-block">avt_custom_webform module
├── AvtCommunicationHelper.php (Bridge to avt_communication)
├── ReferenceService.php (Updated to use helper)
└── IistEmailHelper.php (Updated to use centralized service)

avt_communication module  
├── AvtCommunicationService.php (Centralized logic)
├── Dashboard, Testing, Configuration interfaces
└── Global helper functions</pre>
              </div>
            </div>

            <div class="guide-step">
              <h3>Using Communication in AVT Custom Webform</h3>
              <div class="step-details">
                <h4>Service Integration</h4>
                <p>The webform module now uses a communication helper that bridges to the centralized service:</p>
                <pre class="code-block">// In ReferenceService.php
protected $communicationHelper;

public function __construct(
  Connection $database,
  TokenService $token_service,
  AvtCommunicationHelper $communication_helper,
  EntityTypeManagerInterface $entity_type_manager
) {
  $this->communicationHelper = $communication_helper;
}</pre>

                <h4>Sending Emails</h4>
                <pre class="code-block">// Send reference verification email
$result = $this->communicationHelper->sendMail(
  $reference_email,
  "Reference Verification Required",
  $email_body,
  ["format_html" => TRUE]
);

if ($result["success"]) {
  // Email sent successfully
} else {
  // Handle error: $result["message"]
}</pre>

                <h4>Sending SMS (if configured)</h4>
                <pre class="code-block">// Send OTP or notification SMS
$result = $this->communicationHelper->sendSms(
  $phone_number,
  $message,
  ["template_id" => "your_template_id"]
);

if ($result["success"]) {
  // SMS sent successfully
} else {
  // Handle error: $result["message"] 
}</pre>
              </div>
            </div>

            <div class="guide-step">
              <h3>Reference Verification Workflow</h3>
              <div class="step-details">
                <p>The reference verification system now uses centralized communication for all notifications:</p>
                
                <h4>1. Application Submission</h4>
                <ul>
                  <li>Admin notification sent via AVT Communication</li>
                  <li>Reference verification emails sent to each reference</li>
                  <li>All using consistent templates and error handling</li>
                </ul>

                <h4>2. Reference Completion</h4>
                <ul>
                  <li>Completion notifications sent to applicant</li>
                  <li>Admin notifications when all references complete</li>
                  <li>Reminder emails for pending references</li>
                </ul>

                <h4>3. Error Handling</h4>
                <ul>
                  <li>Automatic fallback to Drupal mail if external API fails</li>
                  <li>Comprehensive logging through AVT Communication logger</li>
                  <li>Consistent error messages and retry mechanisms</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Configuration</h3>
              <div class="step-details">
                <h4>Communication Settings</h4>
                <p>All communication configuration is now managed through AVT Communication:</p>
                <ul>
                  <li><strong>Email API:</strong> Configure in AVT Settings → Communication → Email Config</li>
                  <li><strong>SMS API:</strong> Configure in AVT Settings → Communication → SMS Config</li>
                  <li><strong>Testing:</strong> Test functionality in AVT Settings → Communication → Testing</li>
                </ul>

                <h4>Webform Settings</h4>
                <p>Webform-specific settings remain in the AVT Custom Webform module:</p>
                <ul>
                  <li><strong>Reference Configuration:</strong> Timeout settings, cleanup schedules</li>
                  <li><strong>Form Behavior:</strong> Field validation, submission handling</li>
                  <li><strong>Template Customization:</strong> Email templates, verification pages</li>
                </ul>
              </div>
            </div>

            <div class="guide-step">
              <h3>Global Helper Usage</h3>
              <div class="step-details">
                <p>You can also use global AVT Communication helpers directly in custom code:</p>
                
                <h4>Direct Service Access</h4>
                <pre class="code-block">// Get AVT Communication service directly
$communication_service = \\Drupal::service("avt_communication.service");

// Send email via service
$result = $communication_service->sendEmail($to, $subject, $body);

// Send SMS via service  
$result = $communication_service->sendSms($phone, $message);</pre>

                <h4>Global Function Usage</h4>
                <pre class="code-block">// Use global helper functions
$result = avt_send_email($to, $subject, $body);
$result = avt_send_sms($phone, $message);

// Check service availability
if (avt_email_api_available()) {
  // Email service is ready
}

if (avt_sms_api_available()) {
  // SMS service is ready
}</pre>
              </div>
            </div>

            <div class="guide-step">
              <h3>Benefits of Integration</h3>
              <div class="step-details">
                <h4>For Developers</h4>
                <ul>
                  <li><strong>Consistent API:</strong> Same interface across all modules</li>
                  <li><strong>Less Code Duplication:</strong> Shared logic, easier maintenance</li>
                  <li><strong>Better Error Handling:</strong> Standardized error responses</li>
                  <li><strong>Centralized Testing:</strong> Test communication from one interface</li>
                </ul>

                <h4>For Site Administrators</h4>
                <ul>
                  <li><strong>Single Configuration Point:</strong> Manage all communication settings in one place</li>
                  <li><strong>Unified Dashboard:</strong> Monitor and test all communication channels</li>
                  <li><strong>Consistent Logging:</strong> All communication logs in one location</li>
                  <li><strong>Easier Troubleshooting:</strong> Centralized debug and diagnostic tools</li>
                </ul>

                <h4>For End Users</h4>
                <ul>
                  <li><strong>Reliable Delivery:</strong> Improved error handling and retry mechanisms</li>
                  <li><strong>Consistent Experience:</strong> Uniform message formatting across the site</li>
                  <li><strong>Better Performance:</strong> Optimized communication handling</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Troubleshooting
    $build['troubleshooting'] = [
      '#markup' => '
        <div id="troubleshooting" class="guide-section">
          <h2>🔍 Troubleshooting & Common Issues</h2>
          
          <div class="guide-content">
            <div class="guide-step">
              <h3>SMS Issues</h3>
              <div class="step-details">
                <h4>Common Problems & Solutions:</h4>
                <div class="troubleshoot-item">
                  <h5>❌ SMS not being sent</h5>
                  <ul>
                    <li>Check if SMS service is enabled in configuration</li>
                    <li>Verify bearer token is correct and not expired</li>
                    <li>Ensure DLT template ID is valid and approved</li>
                    <li>Check mobile number format (include country code)</li>
                  </ul>
                </div>
                
                <div class="troubleshoot-item">
                  <h5>⚠️ API timeout errors</h5>
                  <ul>
                    <li>Increase timeout value in SMS configuration</li>
                    <li>Check network connectivity to BSNL API</li>
                    <li>Verify API endpoint URL is correct</li>
                  </ul>
                </div>
                
                <div class="troubleshoot-item">
                  <h5>📵 Rate limit exceeded</h5>
                  <ul>
                    <li>Reduce rate limit in configuration</li>
                    <li>Implement queue system for high volume</li>
                    <li>Contact BSNL to increase your API limits</li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="guide-step">
              <h3>Email Issues</h3>
              <div class="step-details">
                <h4>Common Problems & Solutions:</h4>
                <div class="troubleshoot-item">
                  <h5>❌ Emails not being sent</h5>
                  <ul>
                    <li>Check if email service is enabled in configuration</li>
                    <li>Verify API endpoint URL is accessible</li>
                    <li>Ensure sender email is properly configured</li>
                    <li>Check recipient email address format</li>
                  </ul>
                </div>
                
                <div class="troubleshoot-item">
                  <h5>📧 Emails going to spam</h5>
                  <ul>
                    <li>Configure SPF, DKIM, and DMARC records</li>
                    <li>Use proper sender reputation</li>
                    <li>Avoid spam trigger words in subject/content</li>
                    <li>Maintain good email content quality</li>
                  </ul>
                </div>
                
                <div class="troubleshoot-item">
                  <h5>🐌 Slow email delivery</h5>
                  <ul>
                    <li>Increase API timeout settings</li>
                    <li>Optimize batch size for bulk emails</li>
                    <li>Check email API server performance</li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="guide-step">
              <h3>Debug & Diagnostic Tools</h3>
              <div class="step-details">
                <h4>Built-in Debug Interface</h4>
                <p>Access the comprehensive debug tools at: <strong>AVT Settings → Communication → Debug & Diagnostics</strong></p>
                
                <h5>🔍 Debug Features:</h5>
                <ul>
                  <li><strong>Email API Connection Test:</strong> Test connectivity to your email server</li>
                  <li><strong>SMS API Connection Test:</strong> Verify SMS service availability</li>
                  <li><strong>Network Diagnostics:</strong> Ping email server and check connectivity</li>
                  <li><strong>Configuration Display:</strong> View current settings without sensitive data</li>
                  <li><strong>Response Time Monitoring:</strong> Measure API response times</li>
                </ul>

                <h5>🚨 Common Error Messages:</h5>
                <div class="troubleshoot-item">
                  <h5>Connection timed out after 30001 milliseconds</h5>
                  <p><strong>Cause:</strong> Email server at configured URL is not reachable</p>
                  <p><strong>Solution:</strong> Use debug tools to test connectivity, verify server IP and network access</p>
                </div>

                <div class="troubleshoot-item">
                  <h5>Email sent successfully via Drupal mail system (fallback)</h5>
                  <p><strong>Cause:</strong> External email API failed, system used Drupal fallback</p>
                  <p><strong>Solution:</strong> Check email API connectivity and configuration</p>
                </div>

                <div class="troubleshoot-item">
                  <h5>You have requested a non-existent service</h5>
                  <p><strong>Cause:</strong> Module integration issue or cache problem</p>
                  <p><strong>Solution:</strong> Clear Drupal cache, verify module dependencies</p>
                </div>
              </div>
            </div>

            <div class="guide-step">
              <h3>Integration Troubleshooting</h3>
              <div class="step-details">
                <h4>AVT Custom Webform Issues:</h4>
                <div class="troubleshoot-item">
                  <h5>Communication helper service not found</h5>
                  <ul>
                    <li>Ensure avt_communication module is enabled</li>
                    <li>Clear Drupal cache: <code>drush cr</code></li>
                    <li>Check module dependencies in avt_custom_webform.info.yml</li>
                    <li>Verify services are properly defined in services.yml</li>
                  </ul>
                </div>

                <div class="troubleshoot-item">
                  <h5>Reference emails not sending</h5>
                  <ul>
                    <li>Check AVT Communication configuration</li>
                    <li>Test email functionality through Debug interface</li>
                    <li>Review logs for detailed error messages</li>
                    <li>Verify reference email addresses are valid</li>
                  </ul>
                </div>
              </div>
            </div>

            <div class="guide-step">
              <h3>Debug Information Collection</h3>
              <div class="step-details">
                <p>When reporting issues, include the following information:</p>
                <ul>
                  <li><strong>Drupal Version:</strong> Check at <code>/admin/reports/status</code></li>
                  <li><strong>Module Versions:</strong> AVT Communication and AVT Custom Webform versions</li>
                  <li><strong>Error Messages:</strong> Full error messages from logs</li>
                  <li><strong>Configuration:</strong> Current API settings (without sensitive data)</li>
                  <li><strong>Debug Test Results:</strong> Results from Debug & Diagnostics interface</li>
                  <li><strong>Integration Status:</strong> Service availability and dependency status</li>
                </ul>
                
                <h4>Log Locations:</h4>
                <ul>
                  <li><strong>Drupal Logs:</strong> <code>/admin/reports/dblog</code></li>
                  <li><strong>AVT Communication Logs:</strong> Filter by "avt_communication" type</li>
                  <li><strong>AVT Custom Webform Logs:</strong> Filter by "avt_custom_webform" type</li>
                  <li><strong>Webserver Logs:</strong> Check Apache/Nginx error logs</li>
                </ul>

                <h4>Quick Debug Commands:</h4>
                <pre class="code-block"># Check service availability
drush eval "echo \Drupal::hasService(&#39;avt_communication.service&#39;) ? &#39;Available&#39; : &#39;Not Available&#39;;"

# Test email service directly  
drush eval "\$service = \Drupal::service(&#39;avt_communication.service&#39;); print_r(\$service->getEmailConfig());"

# Check module status
drush pml | grep avt</pre>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Support Information
    $build['support'] = [
      '#markup' => '
        <div class="guide-section support-section">
          <h2>📞 Support & Resources</h2>
          
          <div class="support-cards">
            <div class="support-card">
              <h3>📋 System Status</h3>
              <p>Check current system status and configuration</p>
              ' . $overview_link . '
            </div>
            
            <div class="support-card">
              <h3>🧪 Testing Tools</h3>
              <p>Test SMS and Email functionality</p>
              ' . $dashboard_link . '
            </div>
            
            <div class="support-card">
              <h3>📊 System Logs</h3>
              <p>View system logs and error messages</p>
              ' . Link::fromTextAndUrl('View Logs', Url::fromRoute('dblog.overview'))->toString() . '
            </div>
          </div>
        </div>
      ',
    ];

    // AVT Custom Webform Complete User Guide
    $build['webform_user_guide'] = [
      '#markup' => '
        <div class="guide-section webform-guide">
          <h2 id="webform-user-guide">📝 AVT Custom Webform - Complete User Guide</h2>
          <div class="guide-intro">
            <p>The AVT Custom Webform module provides advanced reference verification functionality for application forms. This guide covers everything you need to know to use and manage the system.</p>
          </div>

          <div class="guide-subsection">
            <h3>🎯 Overview & Purpose</h3>
            <div class="feature-grid">
              <div class="feature-card">
                <h4>📋 Reference Verification System</h4>
                <p>Automated collection and verification of academic/professional references for applications</p>
              </div>
              <div class="feature-card">
                <h4>📧 Email Integration</h4>
                <p>Uses centralized IIST Email API with Drupal fallback for reliable communication</p>
              </div>
              <div class="feature-card">
                <h4>🔄 Workflow Automation</h4>
                <p>Automated reference requests, reminders, and status tracking</p>
              </div>
              <div class="feature-card">
                <h4>👨‍💼 Admin Dashboard</h4>
                <p>Comprehensive management interface for tracking and managing references</p>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>🚀 Getting Started</h3>
            <div class="step-process">
              <div class="step">
                <h4>Step 1: Module Setup</h4>
                <p>Ensure both AVT Communication and AVT Custom Webform modules are enabled:</p>
                <pre class="code-block">lando drush en avt_communication avt_custom_webform -y</pre>
              </div>
              <div class="step">
                <h4>Step 2: Configure Communication</h4>
                <p>Set up email configuration in AVT Communication module first:</p>
                <ul>
                  <li>Visit: /admin/config/system/avt-communication/email-config</li>
                  <li>Configure IIST Email API settings</li>
                  <li>Test email connectivity</li>
                </ul>
              </div>
              <div class="step">
                <h4>Step 3: Configure Email Templates</h4>
                <p>Customize email body content for reference verification:</p>
                <ul>
                  <li>Visit: <a href="/admin/config/avt/settings">/admin/config/avt/settings</a></li>
                  <li>Configure verification, reminder, confirmation, and admin notification email bodies</li>
                  <li>Use available tokens: [applicant_name], [reference_name], [verification_link], etc.</li>
                  <li>Enable HTML email format for professional appearance</li>
                </ul>
              </div>
              <div class="step">
                <h4>Step 4: Webform Settings</h4>
                <p>Configure webform-specific settings:</p>
                <ul>
                  <li>Visit: /admin/config/avt-custom-webform/settings</li>
                  <li>Set token expiry (default: 14 days)</li>
                  <li>Configure admin notifications</li>
                  <li>Set reminder intervals</li>
                </ul>
              </div>
              <div class="step">
                <h4>Step 5: Add Handler to Webform</h4>
                <p>Add the reference verification handler to your webform:</p>
                <ul>
                  <li>Go to your webform → Settings → Emails/Handlers</li>
                  <li>Add "AVT Reference Verification Handler"</li>
                  <li>Map reference email fields</li>
                </ul>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>⚙️ How It Works - User Workflow</h3>
            <div class="workflow-diagram">
              <div class="workflow-step">
                <span class="step-number">1</span>
                <div class="step-content">
                  <h4>Application Submission</h4>
                  <p>User submits webform with reference contact details</p>
                </div>
              </div>
              <div class="workflow-arrow">→</div>
              <div class="workflow-step">
                <span class="step-number">2</span>
                <div class="step-content">
                  <h4>Reference Emails Sent</h4>
                  <p>System automatically sends verification requests to references</p>
                </div>
              </div>
              <div class="workflow-arrow">→</div>
              <div class="workflow-step">
                <span class="step-number">3</span>
                <div class="step-content">
                  <h4>Reference Responds</h4>
                  <p>Reference clicks link and fills verification form</p>
                </div>
              </div>
              <div class="workflow-arrow">→</div>
              <div class="workflow-step">
                <span class="step-number">4</span>
                <div class="step-content">
                  <h4>Admin Notification</h4>
                  <p>System notifies admins of completed verifications</p>
                </div>
              </div>
              <div class="workflow-arrow">→</div>
              <div class="workflow-step">
                <span class="step-number">5</span>
                <div class="step-content">
                  <h4>Auto-Approval Check</h4>
                  <p>System checks positive references against threshold and may auto-approve</p>
                </div>
              </div>
            </div>
            
            <div class="auto-approval-info">
              <h4>🤖 Auto-Approval Details</h4>
              <ul>
                <li><strong>Threshold Check:</strong> When all references are complete, system counts positive ("verified"/"approved") references</li>
                <li><strong>Automatic Decision:</strong> If positive count ≥ threshold, application status is automatically set to "approved"</li>
                <li><strong>Manual Review:</strong> If threshold = 0 or positive count < threshold, manual admin review required</li>
                <li><strong>Enhanced Notifications:</strong> Admin emails clearly indicate auto-approval status and reference summary</li>
                <li><strong>Audit Trail:</strong> All decisions logged with timestamps, reference counts, and approval reasons</li>
              </ul>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>👨‍💼 Admin Functions</h3>
            <div class="admin-functions">
              <div class="function-group">
                <h4>📊 Dashboard & Monitoring</h4>
                <ul>
                  <li><strong>Main Dashboard:</strong> /admin/avt-custom-webform/dashboard</li>
                  <li><strong>View Statistics:</strong> Overall verification status and metrics</li>
                  <li><strong>Recent Activity:</strong> Latest submissions and verifications</li>
                  <li><strong>Pending References:</strong> Outstanding verification requests</li>
                </ul>
              </div>
              <div class="function-group">
                <h4>📈 Reports & Analytics</h4>
                <ul>
                  <li><strong>Reference Reports:</strong> /admin/avt-custom-webform/reports</li>
                  <li><strong>Verification Status:</strong> Completed vs pending references</li>
                  <li><strong>Response Times:</strong> Average time for reference completion</li>
                  <li><strong>Export Data:</strong> Download reports for analysis</li>
                </ul>
              </div>
              <div class="function-group">
                <h4>🛠 Management Tools</h4>
                <ul>
                  <li><strong>Resend Requests:</strong> Manually resend verification emails</li>
                  <li><strong>Extend Deadlines:</strong> Update token expiry dates</li>
                  <li><strong>Manual Verification:</strong> Mark references as verified manually</li>
                  <li><strong>Data Cleanup:</strong> /admin/avt-custom-webform/cleanup</li>
                </ul>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>🔧 Configuration Options</h3>
            <div class="config-options">
              <div class="config-group">
                <h4>⏰ Timing Settings</h4>
                <ul>
                  <li><strong>Token Expiry:</strong> How long verification links remain valid (default: 14 days)</li>
                  <li><strong>Reminder Intervals:</strong> When to send reminder emails (3, 7, 10 days)</li>
                  <li><strong>Cleanup Schedule:</strong> Automatic removal of old data</li>
                </ul>
              </div>
              <div class="config-group">
                <h4>📧 Email Configuration</h4>
                <ul>
                  <li><strong>Admin Email:</strong> Where to send completion notifications</li>
                  <li><strong>Email Body Templates:</strong> Configure custom email content at <a href="/admin/config/avt/settings">/admin/config/avt/settings</a></li>
                  <li><strong>Token Replacement:</strong> Use dynamic tokens like [applicant_name], [verification_link], etc.</li>
                  <li><strong>HTML Support:</strong> Enable HTML formatting for professional emails</li>
                  <li><strong>Fallback Settings:</strong> Drupal mail when API unavailable</li>
                </ul>
              </div>
              <div class="config-group">
                <h4>🤖 Auto-Approval System</h4>
                <ul>
                  <li><strong>Auto-Approval Threshold:</strong> Automatically approve applications when this many references are positive</li>
                  <li><strong>Configuration:</strong> Set at <a href="/admin/config/avt/settings">/admin/config/avt/settings</a> (0 to disable auto-approval)</li>
                  <li><strong>Positive References:</strong> References marked as "verified" or "approved" count toward threshold</li>
                  <li><strong>Manual Override:</strong> Admins can still manually review auto-approved applications</li>
                  <li><strong>Audit Trail:</strong> All auto-approvals are logged with timestamp and reference count</li>
                  <li><strong>Email Notifications:</strong> Admins receive enhanced notifications indicating auto-approval status</li>
                </ul>
              </div>
              <div class="config-group">
                <h4>🔐 Security Settings</h4>
                <ul>
                  <li><strong>Access Control:</strong> Permission-based admin access</li>
                  <li><strong>Token Security:</strong> Secure unique tokens for each reference</li>
                  <li><strong>Rate Limiting:</strong> Prevent spam and abuse</li>
                </ul>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>🎨 Customization Guide</h3>
            <div class="customization-options">
              <div class="custom-group">
                <h4>📧 Email Templates</h4>
                <p><strong>Admin-Configurable Email Bodies:</strong> Configure email content directly from admin panel at <code>/admin/config/avt/settings</code></p>
                <div class="email-config-details">
                  <h5>📝 Email Body Configuration</h5>
                  <ul>
                    <li><strong>Verification Request Email:</strong> Customize body content with dynamic tokens</li>
                    <li><strong>Reminder Email Body:</strong> Configure follow-up message content</li>
                    <li><strong>Confirmation Email Body:</strong> Set success notification message</li>
                    <li><strong>Admin Notification Email:</strong> Customize admin alert content</li>
                  </ul>
                  
                  <h5>🔧 Available Tokens</h5>
                  <div class="token-list">
                    <ul>
                      <li><code>[applicant_name]</code> - Name of the applicant</li>
                      <li><code>[reference_name]</code> - Reference person name</li>
                      <li><code>[reference_email]</code> - Reference person email</li>
                      <li><code>[verification_link]</code> - Unique verification URL</li>
                      <li><code>[opportunity_title]</code> - Title of the opportunity/position</li>
                      <li><code>[deadline_date]</code> - Reference submission deadline</li>
                      <li><code>[site_name]</code> - Website name</li>
                    </ul>
                  </div>
                  
                  <h5>⚙️ Configuration Options</h5>
                  <ul>
                    <li><strong>HTML Email Format:</strong> Enable/disable HTML formatting support</li>
                    <li><strong>Token Replacement:</strong> Automatic substitution with fallback defaults</li>
                    <li><strong>Professional Templates:</strong> Pre-configured professional email formats</li>
                    <li><strong>Live Preview:</strong> Test tokens and formatting before saving</li>
                  </ul>
                </div>
                
                <p><strong>Template Files (Advanced Customization):</strong></p>
                <ul>
                  <li><strong>Verification Request:</strong> avt-verification-request-email.html.twig</li>
                  <li><strong>Reminder Email:</strong> avt-verification-reminder-email.html.twig</li>
                  <li><strong>Confirmation Email:</strong> avt-verification-confirmation-email.html.twig</li>
                  <li><strong>Admin Notification:</strong> avt-admin-notification-email.html.twig</li>
                </ul>
              </div>
              <div class="custom-group">
                <h4>🎨 Page Templates</h4>
                <p>Customize verification page appearance:</p>
                <ul>
                  <li><strong>Verification Page:</strong> avt-verification-page.html.twig</li>
                  <li><strong>Success Page:</strong> avt-verification-success.html.twig</li>
                  <li><strong>Error Page:</strong> avt-verification-error.html.twig</li>
                </ul>
              </div>
              <div class="custom-group">
                <h4>📊 Admin Interface</h4>
                <p>Customize admin dashboard and reports:</p>
                <ul>
                  <li><strong>Dashboard:</strong> avt-admin-dashboard.html.twig</li>
                  <li><strong>Submission Details:</strong> avt-submission-details.html.twig</li>
                  <li><strong>Custom CSS:</strong> avt-reference-verification.css</li>
                </ul>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>🔍 Troubleshooting Common Issues</h3>
            <div class="troubleshooting">
              <div class="issue-group">
                <h4>📧 Email Delivery Problems</h4>
                <div class="solution">
                  <p><strong>Issue:</strong> References not receiving emails</p>
                  <p><strong>Solution:</strong></p>
                  <ul>
                    <li>Check AVT Communication email configuration</li>
                    <li>Test email API connectivity: /admin/config/system/avt-communication/test</li>
                    <li>Verify IIST API server (172.20.10.112) is accessible</li>
                    <li>Check Drupal mail logs if fallback is used</li>
                  </ul>
                  <p><strong>Debug Commands:</strong></p>
                  <pre class="code-block">lando drush avt-comm:test-email test@example.com
lando drush avt-comm:check-connectivity</pre>
                </div>
              </div>
              <div class="issue-group">
                <h4>🔗 Verification Links Not Working</h4>
                <div class="solution">
                  <p><strong>Issue:</strong> "Invalid or expired link" errors</p>
                  <p><strong>Solution:</strong></p>
                  <ul>
                    <li>Check token expiry settings (default: 14 days)</li>
                    <li>Verify database tables exist: avt_reference_tokens</li>
                    <li>Clear Drupal cache: <code>lando drush cr</code></li>
                    <li>Check routing configuration</li>
                  </ul>
                </div>
              </div>
              <div class="issue-group">
                <h4>⚙️ Module Dependencies</h4>
                <div class="solution">
                  <p><strong>Issue:</strong> Module installation or update problems</p>
                  <p><strong>Solution:</strong></p>
                  <ul>
                    <li>Ensure AVT Communication module is installed first</li>
                    <li>Run database updates: <code>lando drush updb</code></li>
                    <li>Check service definitions in services.yml</li>
                    <li>Verify controller inheritance and property definitions</li>
                  </ul>
                </div>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>💡 Best Practices & Tips</h3>
            <div class="best-practices">
              <div class="practice-group">
                <h4>🎯 Setup Recommendations</h4>
                <ul>
                  <li><strong>Test Environment:</strong> Always test email configuration before production</li>
                  <li><strong>Backup Strategy:</strong> Regular backups of reference verification data</li>
                  <li><strong>Monitoring:</strong> Set up log monitoring for email delivery issues</li>
                  <li><strong>Documentation:</strong> Keep admin credentials and API keys secure</li>
                </ul>
              </div>
              <div class="practice-group">
                <h4>📊 Performance Tips</h4>
                <ul>
                  <li><strong>Regular Cleanup:</strong> Use automated cleanup to remove old tokens</li>
                  <li><strong>Database Optimization:</strong> Monitor database size and performance</li>
                  <li><strong>Email Throttling:</strong> Avoid sending too many emails simultaneously</li>
                  <li><strong>Cache Management:</strong> Regular cache clearing during updates</li>
                </ul>
              </div>
              <div class="practice-group">
                <h4>👥 User Experience</h4>
                <ul>
                  <li><strong>Clear Instructions:</strong> Provide clear guidance to references</li>
                  <li><strong>Mobile-Friendly:</strong> Ensure verification forms work on mobile</li>
                  <li><strong>Timely Reminders:</strong> Set appropriate reminder intervals</li>
                  <li><strong>Support Contact:</strong> Provide support contact for issues</li>
                </ul>
              </div>
            </div>
          </div>

          <div class="guide-subsection">
            <h3>🔗 Related Links & Resources</h3>
            <div class="resource-links">
              <div class="link-group">
                <h4>📖 Documentation</h4>
                <ul>
                  <li><a href="#communication-integration">AVT Communication Integration Guide</a></li>
                  <li><a href="/admin/help/webform">Drupal Webform Module Documentation</a></li>
                  <li>README.md in module directory</li>
                </ul>
              </div>
              <div class="link-group">
                <h4>⚙️ Configuration Pages</h4>
                <ul>
                  <li>' . Link::fromTextAndUrl('Webform Settings', Url::fromRoute('avt_custom_webform.admin_settings'))->toString() . '</li>
                  <li>' . Link::fromTextAndUrl('Communication Config', Url::fromRoute('avt_communication.email_config'))->toString() . '</li>
                  <li>' . Link::fromTextAndUrl('System Status', Url::fromRoute('system.status'))->toString() . '</li>
                </ul>
              </div>
              <div class="link-group">
                <h4>🛠 Admin Tools</h4>
                <ul>
                  <li>' . Link::fromTextAndUrl('Reference Dashboard', Url::fromRoute('avt_custom_webform.admin_dashboard'))->toString() . '</li>
                  <li>' . Link::fromTextAndUrl('Verification Reports', Url::fromRoute('avt_custom_webform.admin_reports'))->toString() . '</li>
                  <li>' . Link::fromTextAndUrl('Data Cleanup', Url::fromRoute('avt_custom_webform.admin_cleanup'))->toString() . '</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Add CSS styles
    $this->addGuideStyles($build);

    return $build;
  }

  /**
   * Add CSS styles for the user guide page.
   */
  protected function addGuideStyles(&$build) {
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .guide-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
          }

          .guide-header h1 {
            font-size: 2.5em;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
          }

          .subtitle {
            font-size: 1.2em;
            margin: 15px 0 0 0;
            opacity: 0.9;
          }

          .guide-quick-nav {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
          }

          .guide-quick-nav h2 {
            margin: 0 0 20px 0;
            color: #333;
            text-align: center;
          }

          .nav-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
          }

          .nav-card {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
          }

          .nav-card.primary {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
          }

          .nav-card.secondary {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
          }

          .nav-card.tertiary {
            background: linear-gradient(45deg, #6f42c1, #e83e8c);
            color: white;
          }

          .nav-card h3 {
            margin: 0 0 15px 0;
          }

          .nav-links {
            display: flex;
            flex-direction: column;
            gap: 8px;
          }

          .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
            transition: background 0.2s ease;
          }

          .nav-links a:hover {
            background: rgba(255,255,255,0.3);
          }

          .guide-toc {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
          }

          .guide-toc h2 {
            margin: 0 0 20px 0;
            color: #495057;
            text-align: center;
          }

          .toc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
          }

          .toc-section h3 {
            margin: 0 0 15px 0;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 8px;
          }

          .toc-section ul {
            list-style: none;
            padding: 0;
            margin: 0;
          }

          .toc-section li {
            margin: 8px 0;
          }

          .toc-section a {
            color: #007bff;
            text-decoration: none;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background 0.2s ease;
          }

          .toc-section a:hover {
            background: #007bff;
            color: white;
          }

          .guide-section {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
          }

          .guide-section h2 {
            margin: 0 0 25px 0;
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
          }

          .guide-content {
            line-height: 1.6;
          }

          .guide-step {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #007bff;
          }

          .guide-step h3 {
            margin: 0 0 15px 0;
            color: #495057;
          }

          .guide-step h4 {
            margin: 15px 0 10px 0;
            color: #6c757d;
          }

          .step-details {
            margin-top: 15px;
          }

          .step-details ul, .step-details ol {
            margin: 10px 0;
            padding-left: 20px;
          }

          .step-details li {
            margin: 8px 0;
            color: #495057;
          }

          .code-block {
            background: #2d3748;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 6px;
            font-family: "Courier New", monospace;
            font-size: 0.9em;
            overflow-x: auto;
            margin: 15px 0;
            border: 1px solid #4a5568;
          }

          .checklist {
            margin: 15px 0;
          }

          .checklist label {
            display: block;
            margin: 10px 0;
            padding: 8px 12px;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s ease;
          }

          .checklist label:hover {
            background: #f8f9fa;
          }

          .checklist input[type="checkbox"] {
            margin-right: 10px;
          }

          .troubleshoot-item {
            margin: 20px 0;
            padding: 15px;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 6px;
          }

          .troubleshoot-item h5 {
            margin: 0 0 10px 0;
            color: #495057;
          }

          .support-section {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
          }

          .support-section h2 {
            color: white;
            border-bottom-color: rgba(255,255,255,0.3);
          }

          .support-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
          }

          .support-card {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
          }

          .support-card h3 {
            margin: 0 0 10px 0;
            color: white;
          }

          .support-card p {
            margin: 0 0 15px 0;
            color: rgba(255,255,255,0.9);
          }

          .support-card a {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            transition: background 0.2s ease;
          }

          .support-card a:hover {
            background: rgba(255,255,255,0.3);
          }

          @media (max-width: 768px) {
            .guide-header h1 {
              font-size: 2em;
            }
            
            .nav-cards {
              grid-template-columns: 1fr;
            }
            
            .toc-grid {
              grid-template-columns: 1fr;
            }
            
            .support-cards {
              grid-template-columns: 1fr;
            }
            
            .nav-links {
              flex-direction: column;
            }
          }

          /* Smooth scrolling for anchor links */
          html {
            scroll-behavior: smooth;
          }

          /* Highlight targeted sections */
          .guide-section:target {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
          }

          /* Enhanced Webform Guide Styles */
          .webform-guide {
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border: 2px solid #28a745;
          }

          .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
          }

          .feature-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
          }

          .feature-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
          }

          .feature-card h4 {
            margin: 0 0 10px 0;
            color: #495057;
            font-size: 16px;
          }

          .step-process {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin: 20px 0;
          }

          .step {
            background: white;
            border: 1px solid #dee2e6;
            border-left: 4px solid #007bff;
            border-radius: 6px;
            padding: 20px;
            position: relative;
          }

          .step h4 {
            margin: 0 0 10px 0;
            color: #495057;
            font-size: 18px;
          }

          .workflow-diagram {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
          }

          .workflow-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            flex: 1;
            min-width: 150px;
          }

          .step-number {
            background: #007bff;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-bottom: 10px;
          }

          .step-content h4 {
            margin: 0 0 5px 0;
            font-size: 14px;
            color: #495057;
          }

          .step-content p {
            margin: 0;
            font-size: 12px;
            color: #6c757d;
          }

          .workflow-arrow {
            font-size: 24px;
            color: #007bff;
            font-weight: bold;
          }

          .admin-functions, .config-options, .customization-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
          }

          .function-group, .config-group, .custom-group {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
          }

          .function-group h4, .config-group h4, .custom-group h4 {
            margin: 0 0 15px 0;
            color: #495057;
            font-size: 16px;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 8px;
          }

          .troubleshooting {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin: 20px 0;
          }

          .issue-group {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
          }

          .issue-group h4 {
            margin: 0 0 15px 0;
            color: #856404;
          }

          .solution {
            background: white;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #28a745;
          }

          .solution p strong {
            color: #495057;
          }

          .best-practices {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
          }

          .practice-group {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 20px;
          }

          .practice-group h4 {
            margin: 0 0 15px 0;
            color: #0c5460;
          }

          .resource-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
          }

          .link-group {
            background: #e2e3e5;
            border: 1px solid #d6d8db;
            border-radius: 8px;
            padding: 20px;
          }

          .link-group h4 {
            margin: 0 0 15px 0;
            color: #383d41;
          }

          .guide-intro {
            background: linear-gradient(45deg, #e3f2fd, #ffffff);
            border: 1px solid #bbdefb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            text-align: center;
          }

          .guide-intro p {
            margin: 0;
            font-size: 16px;
            color: #1565c0;
          }
        ',
      ],
      'guide-styles',
    ];
  }

}