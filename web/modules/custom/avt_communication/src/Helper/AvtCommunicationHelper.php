<?php

namespace Drupal\avt_communication\Helper;

/**
 * Global AVT Communication Helper.
 * 
 * This class provides static methods for easy access to communication
 * services from anywhere in Drupal without needing dependency injection.
 * Perfect for quick integration across multiple projects.
 * 
 * Usage Examples:
 * 
 * // Send SMS
 * AvtCommunicationHelper::sendSms('9497265942', 'Hello World');
 * 
 * // Send Email
 * AvtCommunicationHelper::sendEmail('user@example.com', 'Subject', 'Body');
 * 
 * // Send OTP
 * AvtCommunicationHelper::sendOtp('9497265942', '123456');
 * 
 * // Send Both SMS and Email
 * AvtCommunicationHelper::sendBoth([
 *   'phone' => '9497265942',
 *   'email' => 'user@example.com',
 *   'name' => 'John Doe'
 * ], [
 *   'sms' => 'Your OTP is 123456',
 *   'email_subject' => 'OTP Verification',
 *   'email_body' => 'Your OTP is 123456'
 * ]);
 * 
 * // Quick testing
 * AvtCommunicationHelper::testSms('9497265942');
 * AvtCommunicationHelper::testEmail('test@example.com');
 */
class AvtCommunicationHelper {

  /**
   * Get the communication service.
   * 
   * @return \Drupal\avt_communication\Service\AvtCommunicationService
   */
  protected static function getService() {
    return \Drupal::service('avt_communication.service');
  }

  /**
   * Send SMS via BSNL API.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $message
   *   SMS message or OTP.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array with success status and details.
   */
  public static function sendSms($phone, $message, array $options = []) {
    try {
      return static::getService()->sendSms($phone, $message, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper SMS sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'SMS helper error: ' . $e->getMessage(),
        'method' => 'helper_exception'
      ];
    }
  }

  /**
   * Send Email via Email API.
   * 
   * @param string $to
   *   Recipient email address.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array with success status and details.
   */
  public static function sendEmail($to, $subject, $body, array $options = []) {
    try {
      return static::getService()->sendEmail($to, $subject, $body, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper Email sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'Email helper error: ' . $e->getMessage(),
        'method' => 'helper_exception'
      ];
    }
  }

  /**
   * Send OTP via SMS.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $otp
   *   OTP code.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array.
   */
  public static function sendOtp($phone, $otp, array $options = []) {
    try {
      return static::getService()->sendOtpSms($phone, $otp, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper OTP SMS sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'OTP SMS helper error: ' . $e->getMessage(),
        'method' => 'helper_exception'
      ];
    }
  }

  /**
   * Send notification SMS with template variables.
   * 
   * @param string $phone
   *   Target phone number.
   * @param array $template_vars
   *   Template variables.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array.
   */
  public static function sendNotification($phone, array $template_vars, array $options = []) {
    try {
      return static::getService()->sendNotificationSms($phone, $template_vars, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper notification SMS sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'Notification SMS helper error: ' . $e->getMessage(),
        'method' => 'helper_exception'
      ];
    }
  }

  /**
   * Send both SMS and Email to a recipient.
   * 
   * @param array $recipient
   *   Recipient data with 'phone', 'email', and optional 'name'.
   * @param array $messages
   *   Messages data with 'sms', 'email_subject', 'email_body'.
   * @param array $options
   *   Additional options for both SMS and Email.
   * 
   * @return array
   *   Results array with 'sms' and 'email' results.
   */
  public static function sendBoth(array $recipient, array $messages, array $options = []) {
    try {
      return static::getService()->sendBoth($recipient, $messages, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper dual sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'sms' => [
          'success' => FALSE,
          'message' => 'SMS helper error: ' . $e->getMessage(),
          'method' => 'helper_exception'
        ],
        'email' => [
          'success' => FALSE,
          'message' => 'Email helper error: ' . $e->getMessage(),
          'method' => 'helper_exception'
        ]
      ];
    }
  }

  /**
   * Send bulk SMS to multiple recipients.
   * 
   * @param array $recipients
   *   Array of recipient data.
   * @param array $default_template_vars
   *   Default template variables.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Bulk results summary.
   */
  public static function sendBulkSms(array $recipients, array $default_template_vars = [], array $options = []) {
    try {
      return static::getService()->sendBulkSms($recipients, $default_template_vars, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper bulk SMS sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => 0,
        'failed' => count($recipients),
        'errors' => [['message' => 'Bulk SMS helper error: ' . $e->getMessage()]],
        'details' => []
      ];
    }
  }

  /**
   * Send bulk emails to multiple recipients.
   * 
   * @param array $recipients
   *   Array of recipient data.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Bulk results summary.
   */
  public static function sendBulkEmail(array $recipients, $subject, $body, array $options = []) {
    try {
      return static::getService()->sendBulkEmail($recipients, $subject, $body, $options);
    } catch (\Exception $e) {
      \Drupal::logger('avt_communication')->error('Helper bulk Email sending failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => 0,
        'failed' => count($recipients),
        'errors' => [['message' => 'Bulk Email helper error: ' . $e->getMessage()]],
        'details' => []
      ];
    }
  }

  /**
   * Test SMS API functionality.
   * 
   * @param string $test_phone
   *   Phone number to test with.
   * 
   * @return array
   *   Test result.
   */
  public static function testSms($test_phone) {
    try {
      return static::getService()->testSmsApi($test_phone);
    } catch (\Exception $e) {
      return [
        'success' => FALSE,
        'message' => 'SMS test helper error: ' . $e->getMessage(),
        'method' => 'helper_exception'
      ];
    }
  }

  /**
   * Test Email API functionality.
   * 
   * @param string $test_email
   *   Email address to test with.
   * 
   * @return array
   *   Test result.
   */
  public static function testEmail($test_email) {
    try {
      return static::getService()->testEmailApi($test_email);
    } catch (\Exception $e) {
      return [
        'success' => FALSE,
        'message' => 'Email test helper error: ' . $e->getMessage(),
        'method' => 'helper_exception'
      ];
    }
  }

  /**
   * Get SMS service configuration (safe for display).
   * 
   * @return array
   *   SMS configuration.
   */
  public static function getSmsConfig() {
    try {
      return static::getService()->getSmsConfig();
    } catch (\Exception $e) {
      return [
        'enabled' => FALSE,
        'error' => 'Configuration error: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Get Email service configuration.
   * 
   * @return array
   *   Email configuration.
   */
  public static function getEmailConfig() {
    try {
      return static::getService()->getEmailConfig();
    } catch (\Exception $e) {
      return [
        'enabled' => FALSE,
        'error' => 'Configuration error: ' . $e->getMessage()
      ];
    }
  }

  /**
   * Check if SMS service is available.
   * 
   * @return bool
   *   TRUE if SMS is available, FALSE otherwise.
   */
  public static function isSmsAvailable() {
    try {
      return static::getService()->isSmsServiceAvailable();
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Check if Email service is available.
   * 
   * @return bool
   *   TRUE if Email is available, FALSE otherwise.
   */
  public static function isEmailAvailable() {
    try {
      return static::getService()->isEmailServiceAvailable();
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Check if both services are available.
   * 
   * @return array
   *   Status array: ['sms' => bool, 'email' => bool, 'both' => bool].
   */
  public static function getServiceStatus() {
    $sms_available = static::isSmsAvailable();
    $email_available = static::isEmailAvailable();
    
    return [
      'sms' => $sms_available,
      'email' => $email_available,
      'both' => $sms_available && $email_available,
      'any' => $sms_available || $email_available
    ];
  }

  /**
   * Send quick OTP notification to both SMS and Email.
   * 
   * Convenience method for common OTP use case.
   * 
   * @param array $recipient
   *   Recipient with phone and/or email.
   * @param string $otp
   *   OTP code.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Results for both SMS and Email.
   */
  public static function sendOtpBoth(array $recipient, $otp, array $options = []) {
    $messages = [
      'sms' => $otp, // Will use OTP template
      'email_subject' => $options['email_subject'] ?? 'OTP Verification Code',
      'email_body' => $options['email_body'] ?? "
        <h2>OTP Verification</h2>
        <div class='highlight'>
          <p><strong>Your OTP Code: {$otp}</strong></p>
        </div>
        <p>Use this code to verify your account. This code is valid for a limited time.</p>
        <p><em>If you didn't request this code, please ignore this message.</em></p>
      "
    ];

    return static::sendBoth($recipient, $messages, [
      'sms_options' => ['message_type' => 'TXN'], // Transactional for OTP
      'email_options' => $options['email_options'] ?? []
    ]);
  }

  /**
   * Log communication activity for debugging and monitoring.
   * 
   * @param string $type
   *   Communication type: 'sms', 'email', 'both'.
   * @param array $details
   *   Activity details.
   */
  public static function logActivity($type, array $details) {
    \Drupal::logger('avt_communication')->info('Communication activity (@type): @details', [
      '@type' => $type,
      '@details' => json_encode($details)
    ]);
  }

}