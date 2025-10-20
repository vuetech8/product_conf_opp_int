<?php

namespace Drupal\avt_custom_webform\Helper;

use Drupal\avt_communication\Service\AvtCommunicationService;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * AVT Communication Helper - Bridge to centralized communication service.
 * 
 * This helper provides simplified methods for sending SMS and Email
 * using the centralized AVT Communication module. It acts as a bridge
 * between avt_custom_webform and avt_communication modules.
 * 
 * Usage:
 * $helper = \Drupal::service('avt_custom_webform.communication_helper');
 * $helper->sendMail($to, $subject, $body);
 * $helper->sendSms($phone, $message);
 */
class AvtCommunicationHelper {

  /**
   * The AVT Communication service.
   *
   * @var \Drupal\avt_communication\Service\AvtCommunicationService
   */
  protected $communicationService;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a new AvtCommunicationHelper object.
   */
  public function __construct(
    AvtCommunicationService $communication_service,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->communicationService = $communication_service;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Send email using centralized communication service.
   * 
   * @param string $to
   *   Recipient email address.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body content.
   * @param array $options
   *   Additional options:
   *   - from: Sender email (optional)
   *   - from_name: Sender name (optional)
   *   - format_html: Auto-format as HTML (default: TRUE)
   * 
   * @return array
   *   Result array with 'success' boolean and 'message' string.
   */
  public function sendMail($to, $subject, $body, array $options = []) {
    try {
      $result = $this->communicationService->sendEmail($to, $subject, $body, $options);
      
      $this->loggerFactory->get('avt_custom_webform')->info('Email sent via AVT Communication: @to, Subject: @subject, Success: @success', [
        '@to' => $to,
        '@subject' => $subject,
        '@success' => $result['success'] ? 'Yes' : 'No',
      ]);
      
      return $result;
      
    } catch (\Exception $e) {
      $this->loggerFactory->get('avt_custom_webform')->error('Failed to send email via AVT Communication: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'Email sending failed: ' . $e->getMessage(),
        'method' => 'helper_error'
      ];
    }
  }

  /**
   * Send SMS using centralized communication service.
   * 
   * @param string $phone
   *   Target phone number.
   * @param string $message
   *   SMS message content.
   * @param array $options
   *   Additional options:
   *   - template_id: SMS template ID (optional)
   *   - template_vars: Template variables (optional)
   *   - message_type: TXN, SI, etc. (optional)
   * 
   * @return array
   *   Result array with 'success' boolean and 'message' string.
   */
  public function sendSms($phone, $message, array $options = []) {
    try {
      $result = $this->communicationService->sendSms($phone, $message, $options);
      
      $this->loggerFactory->get('avt_custom_webform')->info('SMS sent via AVT Communication: @phone, Success: @success', [
        '@phone' => $phone,
        '@success' => $result['success'] ? 'Yes' : 'No',
      ]);
      
      return $result;
      
    } catch (\Exception $e) {
      $this->loggerFactory->get('avt_custom_webform')->error('Failed to send SMS via AVT Communication: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return [
        'success' => FALSE,
        'message' => 'SMS sending failed: ' . $e->getMessage(),
        'method' => 'helper_error'
      ];
    }
  }

  /**
   * Send OTP via SMS using centralized service.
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
  public function sendOtpSms($phone, $otp, array $options = []) {
    return $this->communicationService->sendOtpSms($phone, $otp, $options);
  }

  /**
   * Send bulk emails using centralized service.
   * 
   * @param array $recipients
   *   Array of recipient email addresses.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body content.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array with detailed results for each recipient.
   */
  public function sendBulkEmails(array $recipients, $subject, $body, array $options = []) {
    return $this->communicationService->sendBulkEmail($recipients, $subject, $body, $options);
  }

  /**
   * Send bulk SMS using centralized service.
   * 
   * @param array $phones
   *   Array of phone numbers.
   * @param array $template_vars
   *   Default template variables for all recipients.
   * @param array $options
   *   Additional options.
   * 
   * @return array
   *   Result array with detailed results for each phone.
   */
  public function sendBulkSms(array $phones, array $template_vars = [], array $options = []) {
    return $this->communicationService->sendBulkSms($phones, $template_vars, $options);
  }

  /**
   * Get communication service configuration.
   * 
   * @return array
   *   Service configuration status.
   */
  public function getServiceStatus() {
    return [
      'sms_available' => $this->communicationService->isSmsServiceAvailable(),
      'email_available' => $this->communicationService->isEmailServiceAvailable(),
      'sms_config' => $this->communicationService->getSmsConfig(),
      'email_config' => $this->communicationService->getEmailConfig(),
    ];
  }

  /**
   * Check if communication services are available.
   * 
   * @return array
   *   Service availability status.
   */
  public function checkServices() {
    return [
      'sms_available' => TRUE, // Assume available since we have the service
      'email_available' => TRUE,
      'communication_service' => 'AVT Communication Module',
      'helper_version' => '1.0'
    ];
  }

  /**
   * Legacy compatibility method for old sendSimpleEmail calls.
   * 
   * @deprecated Use sendMail() instead.
   */
  public function sendSimpleEmail($to, $subject, $body, $options = []) {
    return $this->sendMail($to, $subject, $body, $options);
  }

  /**
   * Legacy compatibility method for old sendTemplateEmail calls.
   * 
   * @deprecated Use sendMail() with formatted body instead.
   */
  public function sendTemplateEmail($template, $variables, $to, $subject = null) {
    // For compatibility, assume template is HTML content
    $body = is_array($variables) ? strtr($template, $variables) : $template;
    $subject = $subject ?: 'Email from IIST';
    
    return $this->sendMail($to, $subject, $body, ['format_html' => TRUE]);
  }

}