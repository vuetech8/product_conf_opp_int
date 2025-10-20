<?php

namespace Drupal\avt_custom_webform\Helper;

use Drupal\Core\DependencyInjection\ServiceProviderBase;

/**
 * Global Email Helper for IIST - Provides easy access to email functionality.
 * 
 * This class provides static methods that can be used anywhere in Drupal
 * to send emails using the IIST email API system.
 * 
 * Usage Examples:
 * 
 * // Send simple email
 * IistEmailHelper::sendEmail('recipient@example.com', 'Subject', 'Body content');
 * 
 * // Send email with options
 * IistEmailHelper::sendEmail(
 *   'recipient@example.com', 
 *   'Subject', 
 *   'Body content',
 *   [
 *     'to_name' => 'Recipient Name',
 *     'from' => 'custom@iist.ac.in',
 *     'from_name' => 'Custom Sender'
 *   ]
 * );
 * 
 * // Send bulk emails
 * $recipients = [
 *   ['email' => 'user1@example.com', 'name' => 'User 1'],
 *   ['email' => 'user2@example.com', 'name' => 'User 2'],
 * ];
 * IistEmailHelper::sendBulkEmail($recipients, 'Subject', 'Body content');
 * 
 * // Send template email
 * IistEmailHelper::sendTemplateEmail(
 *   'verification-request',
 *   ['applicant_name' => 'John Doe', 'verification_url' => 'http://...'],
 *   'recipient@example.com',
 *   'Reference Verification Required'
 * );
 */
class IistEmailHelper {

  /**
   * Send a simple email using the IIST email system.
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
   *   - from: Sender email (default: configured default)
   *   - from_name: Sender name (default: configured default)
   *   - bcc_id: BCC email address
   *   - bcc_name: BCC name
   * 
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   * 
   * @throws \Exception
   *   If email service is not available.
   */
  public static function sendEmail($to, $subject, $body, array $options = []) {
    $communication_helper = static::getCommunicationHelper();
    return $communication_helper->sendMail($to, $subject, $body, $options);
  }

  /**
   * Send email using a Twig template.
   * 
   * @param string $template_name
   *   Template name (e.g., 'verification-request').
   * @param array $variables
   *   Template variables.
   * @param string $to
   *   Recipient email address.
   * @param string $subject
   *   Email subject.
   * @param array $options
   *   Additional options.
   * 
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   * 
   * @throws \Exception
   *   If email service is not available.
   */
  public static function sendTemplateEmail($template_name, array $variables, $to, $subject, array $options = []) {
    $communication_helper = static::getCommunicationHelper();
    return $communication_helper->sendTemplateEmail($template_name, $variables, $to, $subject, $options);
  }

  /**
   * Send bulk emails with rate limiting.
   * 
   * @param array $recipients
   *   Array of recipients: [['email' => 'test@example.com', 'name' => 'Name']].
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Additional options:
   *   - batch_size: Number of emails per batch (default: 10)
   *   - delay: Delay between batches in seconds (default: 1)
   *   - from: Sender email
   *   - from_name: Sender name
   * 
   * @return array
   *   Results summary with 'success', 'failed', and 'errors' keys.
   * 
   * @throws \Exception
   *   If email service is not available.
   */
  public static function sendBulkEmail(array $recipients, $subject, $body, array $options = []) {
    $communication_helper = static::getCommunicationHelper();
    return $communication_helper->sendBulkEmails($recipients, $subject, $body, $options);
  }

  /**
   * Send verification email for reference system.
   * 
   * @param array $token_data
   *   Token data from database.
   * @param array $reference_data
   *   Reference information.
   * @param array $submission_data
   *   Webform submission data.
   * @param array $candidate_data
   *   Candidate information.
   * 
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   * 
   * @throws \Exception
   *   If email service is not available.
   */
  public static function sendVerificationEmail(array $token_data, array $reference_data, array $submission_data, array $candidate_data) {
    $communication_helper = static::getCommunicationHelper();
    // Use generic sendMail since sendVerificationEmail is now handled differently
    $subject = 'Reference Verification Required';
    $body = "Dear " . ($reference_data['name'] ?? 'Reference Provider') . ",\n\n";
    $body .= "Please complete the reference verification using the link provided.\n";
    return $communication_helper->sendMail($reference_data['email'] ?? $token_data['email'], $subject, $body);
  }

  /**
   * Get detailed result from last email operation.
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
   *   Detailed result with success status, method used, and response.
   * 
   * @throws \Exception
   *   If email service is not available.
   */
  public static function sendEmailWithDetails($to, $subject, $body, array $options = []) {
    $communication_helper = static::getCommunicationHelper();
    $options['to_name'] = $options['to_name'] ?? '';
    return $communication_helper->sendMail($to, $subject, $body, $options);
  }

  /**
   * Check if email API is configured and available.
   * 
   * @return bool
   *   TRUE if email API is available, FALSE otherwise.
   */
  public static function isEmailApiAvailable() {
    try {
      $config = \Drupal::config('avt_custom_webform.settings');
      return $config->get('email_api.enabled') ?? FALSE;
    } catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Get email API configuration.
   * 
   * @return array
   *   Email API configuration array.
   */
  public static function getEmailApiConfig() {
    $config = \Drupal::config('avt_custom_webform.settings');
    
    return [
      'api_url' => $config->get('email_api.url') ?: 'http://172.20.10.112/mailapi/email_api.php',
      'enabled' => $config->get('email_api.enabled') ?: TRUE,
      'fallback_to_drupal' => $config->get('email_api.fallback_to_drupal') ?: TRUE,
      'timeout' => $config->get('email_api.timeout') ?: 30,
      'default_from' => $config->get('email_api.default_from') ?: 'noreply@iist.ac.in',
      'default_from_name' => $config->get('email_api.default_from_name') ?: 'IIST Admissions',
    ];
  }

  /**
   * Send notification email to administrators.
   * 
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param array $options
   *   Additional options.
   * 
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public static function sendAdminNotification($subject, $body, array $options = []) {
    $config = \Drupal::config('avt_custom_webform.settings');
    $admin_email = $config->get('admin_email') ?: \Drupal::config('system.site')->get('mail');
    
    if (empty($admin_email)) {
      \Drupal::logger('avt_custom_webform')->error('No admin email configured for notifications');
      return FALSE;
    }

    $options['to_name'] = $options['to_name'] ?? 'Administrator';
    return static::sendEmail($admin_email, $subject, $body, $options);
  }

  /**
   * Create a professionally formatted email body.
   * 
   * @param string $content
   *   Main email content.
   * @param array $options
   *   Formatting options:
   *   - title: Email title/header
   *   - footer: Custom footer text
   *   - include_logo: Include IIST logo (default: TRUE)
   *   - style: CSS style overrides
   * 
   * @return string
   *   Formatted HTML email body.
   */
  public static function formatEmailBody($content, array $options = []) {
    $title = $options['title'] ?? 'IIST Communication';
    $footer = $options['footer'] ?? 'Indian Institute of Space Science and Technology (IIST)';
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
            </div>
        </div>
    </body>
    </html>";
  }

  /**
   * Get the communication helper instance.
   * 
   * @return \Drupal\avt_custom_webform\Helper\AvtCommunicationHelper
   *   The communication helper.
   * 
   * @throws \Exception
   *   If service is not available.
   */
  protected static function getCommunicationHelper() {
    try {
      return \Drupal::service('avt_custom_webform.communication_helper');
    } catch (\Exception $e) {
      throw new \Exception('Communication helper is not available. Make sure the AVT Custom Webform module is enabled.');
    }
  }

  /**
   * Log email activity.
   * 
   * @param string $message
   *   Log message.
   * @param array $context
   *   Additional context.
   * @param string $level
   *   Log level (info, warning, error).
   */
  public static function log($message, array $context = [], $level = 'info') {
    \Drupal::logger('iist_email_helper')->{$level}($message, $context);
  }

}

/**
 * Convenience function for sending emails globally.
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
  return \Drupal\avt_custom_webform\Helper\IistEmailHelper::sendEmail($to, $subject, $body, $options);
}

/**
 * Convenience function for sending bulk emails.
 * 
 * @param array $recipients
 *   Recipients array.
 * @param string $subject
 *   Email subject.
 * @param string $body
 *   Email body.
 * @param array $options
 *   Additional options.
 * 
 * @return array
 *   Results summary.
 */
function iist_send_bulk_email(array $recipients, $subject, $body, array $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistEmailHelper::sendBulkEmail($recipients, $subject, $body, $options);
}

/**
 * Convenience function for formatting email content.
 * 
 * @param string $content
 *   Email content.
 * @param array $options
 *   Formatting options.
 * 
 * @return string
 *   Formatted HTML.
 */
function iist_format_email($content, array $options = []) {
  return \Drupal\avt_custom_webform\Helper\IistEmailHelper::formatEmailBody($content, $options);
}