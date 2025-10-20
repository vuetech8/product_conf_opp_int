<?php

namespace Drupal\avt_custom_webform\Helper;

/**
 * Global Communication Helper for IIST - Unified SMS and Email Access.
 * 
 * This class provides static methods that can be used anywhere in Drupal
 * to send SMS and Email using the IIST communication APIs.
 * 
 * This helper is designed to be reusable across multiple projects and
 * provides a consistent interface for communication services.
 * 
 * Usage Examples:
 * 
 * // Send SMS
 * IistCommunicationHelper::sendSms('9497265942', 'Your OTP is 1234');
 * 
 * // Send OTP SMS
 * IistCommunicationHelper::sendOtp('9497265942', '1234');
 * 
 * // Send Email
 * IistCommunicationHelper::sendEmail('user@example.com', 'Subject', 'Body content');
 * 
 * // Send both SMS and Email
 * IistCommunicationHelper::sendBoth(
 *   ['phone' => '9497265942', 'email' => 'user@example.com'],
 *   ['sms' => 'Your OTP: 1234', 'email_subject' => 'OTP Verification', 'email_body' => 'Your OTP is 1234']
 * );
 * 
 * // Test APIs
 * IistCommunicationHelper::testSms('9497265942');
 * IistCommunicationHelper::testEmail('admin@iist.ac.in');
 */
class IistCommunicationHelper {

  /**
   * Send SMS using BSNL API.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $message
   *   SMS message content.
   * @param array $options
   *   Additional options:
   *   - template_id: SMS template ID
   *   - template_vars: Array of template variables
   *   - message_type: TXN, SE, SI, PML (default: SI)
   * 
   * @return bool
   *   TRUE if SMS sent successfully, FALSE otherwise.
   * 
   * @throws \Exception
   *   If communication service is not available.
   */
  public static function sendSms($phone, $message, array $options = []) {
    $communication_service = static::getCommunicationService();
    $result = $communication_service->sendSms($phone, $message, $options);
    return $result['success'];
  }

  /**
   * Send OTP SMS with predefined template.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $otp
   *   OTP code to send.
   * @param array $options
   *   Additional options.
   * 
   * @return bool
   *   TRUE if SMS sent successfully, FALSE otherwise.
   */
  public static function sendOtp($phone, $otp, array $options = []) {
    $communication_service = static::getCommunicationService();
    $result = $communication_service->sendOtpSms($phone, $otp, $options);
    return $result['success'];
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
   * @return bool
   *   TRUE if SMS sent successfully, FALSE otherwise.
   */
  public static function sendNotificationSms($phone, array $template_vars, array $options = []) {
    $communication_service = static::getCommunicationService();
    $result = $communication_service->sendNotificationSms($phone, $template_vars, $options);
    return $result['success'];
  }

  /**
   * Send Email using IIST Email API.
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
   *   - from: Sender email
   *   - from_name: Sender name
   *   - bcc_id: BCC email
   *   - bcc_name: BCC name
   * 
   * @return bool
   *   TRUE if Email sent successfully, FALSE otherwise.
   */
  public static function sendEmail($to, $subject, $body, array $options = []) {
    $communication_service = static::getCommunicationService();
    $result = $communication_service->sendEmail($to, $subject, $body, $options);
    return $result['success'];
  }

  /**
   * Send professional formatted email.
   * 
   * @param string $to
   *   Recipient email address.
   * @param string $subject
   *   Email subject.
   * @param string $content
   *   Email content (will be formatted professionally).
   * @param array $options
   *   Formatting and sending options.
   * 
   * @return bool
   *   TRUE if Email sent successfully, FALSE otherwise.
   */
  public static function sendFormattedEmail($to, $subject, $content, array $options = []) {
    $communication_service = static::getCommunicationService();
    $formatted_body = $communication_service->formatEmailBody($content, $options);
    $result = $communication_service->sendEmail($to, $subject, $formatted_body, $options);
    return $result['success'];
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
   *   Results: ['sms' => bool, 'email' => bool].
   */
  public static function sendBoth(array $recipient, array $messages, array $options = []) {
    $results = ['sms' => FALSE, 'email' => FALSE];

    // Send SMS if phone number provided
    if (!empty($recipient['phone']) && !empty($messages['sms'])) {
      $results['sms'] = static::sendSms(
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

      $results['email'] = static::sendEmail(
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
   *   Array of recipients with phone numbers.
   * @param array $template_vars
   *   Default template variables.
   * @param array $options
   *   Bulk options including batch_size and delay.
   * 
   * @return array
   *   Results summary with success/failure counts.
   */
  public static function sendBulkSms(array $recipients, array $template_vars = [], array $options = []) {
    $communication_service = static::getCommunicationService();
    return $communication_service->sendBulkSms($recipients, $template_vars, $options);
  }

  /**
   * Send bulk emails to multiple recipients.
   * 
   * @param array $recipients
   *   Array of recipients with email addresses.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Bulk options including batch_size and delay.
   * 
   * @return array
   *   Results summary with success/failure counts.
   */
  public static function sendBulkEmail(array $recipients, $subject, $body, array $options = []) {
    $communication_service = static::getCommunicationService();
    return $communication_service->sendBulkEmail($recipients, $subject, $body, $options);
  }

  /**
   * Get detailed result from SMS operation.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $message
   *   SMS message content.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Detailed result with success status and response.
   */
  public static function sendSmsWithDetails($phone, $message, array $options = []) {
    $communication_service = static::getCommunicationService();
    return $communication_service->sendSms($phone, $message, $options);
  }

  /**
   * Get detailed result from Email operation.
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
   *   Detailed result with success status and response.
   */
  public static function sendEmailWithDetails($to, $subject, $body, array $options = []) {
    $communication_service = static::getCommunicationService();
    return $communication_service->sendEmail($to, $subject, $body, $options);
  }

  /**
   * Test SMS API connectivity.
   * 
   * @param string $test_phone
   *   Phone number to test with.
   * 
   * @return array
   *   Test result with success status and details.
   */
  public static function testSms($test_phone) {
    $communication_service = static::getCommunicationService();
    return $communication_service->testSmsApi($test_phone);
  }

  /**
   * Test Email API connectivity.
   * 
   * @param string $test_email
   *   Email address to test with.
   * 
   * @return array
   *   Test result with success status and details.
   */
  public static function testEmail($test_email) {
    $communication_service = static::getCommunicationService();
    return $communication_service->testEmailApi($test_email);
  }

  /**
   * Check if SMS service is available and configured.
   * 
   * @return bool
   *   TRUE if SMS service is available, FALSE otherwise.
   */
  public static function isSmsAvailable() {
    try {
      $communication_service = static::getCommunicationService();
      return $communication_service->isSmsServiceAvailable();
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Check if Email service is available and configured.
   * 
   * @return bool
   *   TRUE if Email service is available, FALSE otherwise.
   */
  public static function isEmailAvailable() {
    try {
      $communication_service = static::getCommunicationService();
      return $communication_service->isEmailServiceAvailable();
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Get SMS API configuration.
   * 
   * @return array
   *   SMS configuration array.
   */
  public static function getSmsConfig() {
    $communication_service = static::getCommunicationService();
    return $communication_service->getSmsConfig();
  }

  /**
   * Get Email API configuration.
   * 
   * @return array
   *   Email configuration array.
   */
  public static function getEmailConfig() {
    $communication_service = static::getCommunicationService();
    return $communication_service->getEmailConfig();
  }

  /**
   * Format email content professionally.
   * 
   * @param string $content
   *   Email content.
   * @param array $options
   *   Formatting options.
   * 
   * @return string
   *   Formatted HTML email body.
   */
  public static function formatEmail($content, array $options = []) {
    $communication_service = static::getCommunicationService();
    return $communication_service->formatEmailBody($content, $options);
  }

  /**
   * Send OTP via both SMS and Email.
   * 
   * @param array $recipient
   *   Recipient data with phone and/or email.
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
      'sms' => "Your OTP is: {$otp}. Valid for 10 minutes. Do not share with anyone.",
      'email_subject' => 'OTP Verification - IIST',
      'email_body' => static::formatEmail("
        <h2>OTP Verification</h2>
        <p>Dear User,</p>
        <p>Your One-Time Password (OTP) for verification is:</p>
        <div style='font-size: 24px; font-weight: bold; color: #003366; text-align: center; margin: 20px 0; padding: 15px; background: #f0f8ff; border: 2px solid #003366; border-radius: 8px;'>
          {$otp}
        </div>
        <p><strong>Important:</strong></p>
        <ul>
          <li>This OTP is valid for 10 minutes only</li>
          <li>Do not share this OTP with anyone</li>
          <li>If you did not request this OTP, please contact support</li>
        </ul>
      ", ['title' => 'OTP Verification'])
    ];

    return static::sendBoth($recipient, $messages, $options);
  }

  /**
   * Send admission notification via both channels.
   * 
   * @param array $recipient
   *   Recipient data.
   * @param array $admission_data
   *   Admission information.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Results for both SMS and Email.
   */
  public static function sendAdmissionNotification(array $recipient, array $admission_data, array $options = []) {
    $program = $admission_data['program'] ?? 'Program';
    $status = $admission_data['status'] ?? 'Updated';

    $messages = [
      'sms' => "IIST: Your application for {$program} has been {$status}. Check your email for details.",
      'email_subject' => "Admission Status Update - {$program}",
      'email_body' => static::formatEmail("
        <h2>Admission Status Update</h2>
        <p>Dear {$recipient['name']},</p>
        <p>We are pleased to inform you about an update regarding your application to IIST.</p>
        <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
          <p><strong>Program:</strong> {$program}</p>
          <p><strong>Status:</strong> {$status}</p>
          <p><strong>Date:</strong> " . date('F j, Y') . "</p>
        </div>
        <p>Please log into your application portal for complete details and next steps.</p>
        <p>If you have any questions, please contact our admissions office.</p>
        <p>Best regards,<br>IIST Admissions Team</p>
      ", ['title' => 'Admission Status Update'])
    ];

    return static::sendBoth($recipient, $messages, $options);
  }

  /**
   * Get the communication service instance.
   * 
   * @return \Drupal\avt_communication\Service\AvtCommunicationService
   *   The AVT communication service.
   * 
   * @throws \Exception
   *   If service is not available.
   */
  protected static function getCommunicationService() {
    try {
      return \Drupal::service('avt_communication.service');
    } catch (\Exception $e) {
      throw new \Exception('AVT Communication service is not available. Make sure the AVT Communication module is enabled and properly configured.');
    }
  }

  /**
   * Log communication activity.
   * 
   * @param string $message
   *   Log message.
   * @param array $context
   *   Additional context.
   * @param string $level
   *   Log level (info, warning, error).
   */
  public static function log($message, array $context = [], $level = 'info') {
    \Drupal::logger('iist_communication_helper')->{$level}($message, $context);
  }

}

/**
 * Global convenience functions for SMS and Email communication.
 */

/**
 * Send SMS using IIST communication system.
 * 
 * @param string $phone
 *   Phone number.
 * @param string $message
 *   SMS message.
 * @param array $options
 *   Additional options.
 * 
 * @return bool
 *   TRUE if sent successfully.
 */
function iist_send_sms($phone, $message, array $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistCommunicationHelper::sendSms($phone, $message, $options);
}

/**
 * Send OTP via SMS.
 * 
 * @param string $phone
 *   Phone number.
 * @param string $otp
 *   OTP code.
 * @param array $options
 *   Additional options.
 * 
 * @return bool
 *   TRUE if sent successfully.
 */
function iist_send_otp($phone, $otp, array $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistCommunicationHelper::sendOtp($phone, $otp, $options);
}

/**
 * Send email using IIST communication system.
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
 * @return bool
 *   TRUE if sent successfully.
 */
function iist_send_email($to, $subject, $body, array $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistCommunicationHelper::sendEmail($to, $subject, $body, $options);
}

/**
 * Send professionally formatted email.
 * 
 * @param string $to
 *   Recipient email.
 * @param string $subject
 *   Email subject.
 * @param string $content
 *   Email content.
 * @param array $options
 *   Formatting options.
 * 
 * @return bool
 *   TRUE if sent successfully.
 */
function iist_send_formatted_email($to, $subject, $content, array $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistCommunicationHelper::sendFormattedEmail($to, $subject, $content, $options);
}

/**
 * Send both SMS and Email to a recipient.
 * 
 * @param array $recipient
 *   Recipient data.
 * @param array $messages
 *   Messages data.
 * @param array $options
 *   Additional options.
 * 
 * @return array
 *   Results for both SMS and Email.
 */
function iist_send_both($recipient, $messages, $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistCommunicationHelper::sendBoth($recipient, $messages, $options);
}

/**
 * Send OTP via both SMS and Email.
 * 
 * @param array $recipient
 *   Recipient data.
 * @param string $otp
 *   OTP code.
 * @param array $options
 *   Additional options.
 * 
 * @return array
 *   Results for both channels.
 */
function iist_send_otp_both($recipient, $otp, $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistCommunicationHelper::sendOtpBoth($recipient, $otp, $options);
}