<?php

namespace Drupal\avt_internship\Helper;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Email template helper for processing email templates with token replacement.
 */
class EmailTemplateHelper {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs an EmailTemplateHelper object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(ConfigFactoryInterface $config_factory) {
    $this->configFactory = $config_factory;
  }

  /**
   * Get processed email template with token replacement.
   *
   * @param string $template_type
   *   Template type: 'offer', 'resend', 'reference', 'faculty_notification', etc.
   * @param array $tokens
   *   Associative array of tokens to replace (without brackets).
   * @param string $part
   *   'subject' or 'body'.
   *
   * @return string
   *   Processed template with tokens replaced.
   */
  public function getProcessedTemplate($template_type, array $tokens = [], $part = 'body') {
    $config = $this->configFactory->get('avt_internship.email_templates');
    
    // Get template based on type
    $template_key = $template_type . '_email_' . $part;
    $template = $config->get($template_key);
    
    // Fallback to defaults if not configured
    if (empty($template)) {
      $template = $this->getDefaultTemplate($template_type, $part);
    }
    
    // Replace tokens
    return $this->replaceTokens($template, $tokens);
  }

  /**
   * Replace tokens in template.
   *
   * @param string $template
   *   Template string with tokens.
   * @param array $tokens
   *   Associative array of token values.
   *
   * @return string
   *   Template with tokens replaced.
   */
  public function replaceTokens($template, array $tokens) {
    if (empty($template)) {
      return '';
    }
    
    // Prepare token replacements
    $search = [];
    $replace = [];
    
    foreach ($tokens as $key => $value) {
      $search[] = '[' . $key . ']';
      $replace[] = $value;
    }
    
    return str_replace($search, $replace, $template);
  }

  /**
   * Get email configuration setting.
   *
   * @param string $setting_name
   *   Setting name (e.g., 'offer_expiry_days', 'reference_link_expiry_days').
   * @param mixed $default
   *   Default value if setting not found.
   *
   * @return mixed
   *   Configuration value or default.
   */
  public function getEmailSetting($setting_name, $default = NULL) {
    $config = $this->configFactory->get('avt_internship.email_templates');
    $value = $config->get($setting_name);
    
    return $value !== NULL ? $value : $default;
  }

  /**
   * Get global email settings (from name, from email, reply-to).
   *
   * @return array
   *   Array with keys: from_name, from_email, reply_to_email.
   */
  public function getGlobalEmailSettings() {
    $config = $this->configFactory->get('avt_internship.email_templates');
    
    return [
      'from_name' => $config->get('from_name') ?: 'IIST Internship Portal',
      'from_email' => $config->get('from_email') ?: \Drupal::config('system.site')->get('mail'),
      'reply_to_email' => $config->get('reply_to_email') ?: '',
    ];
  }

  /**
   * Get default template if not configured.
   *
   * @param string $template_type
   *   Template type.
   * @param string $part
   *   'subject' or 'body'.
   *
   * @return string
   *   Default template.
   */
  private function getDefaultTemplate($template_type, $part) {
    $defaults = [
      'offer' => [
        'subject' => 'Internship Offer Letter from IIST',
        'body' => '<p>Dear <strong>[student_name]</strong>,</p><p>Please find your internship offer letter attached.</p>',
      ],
      'resend' => [
        'subject' => 'Reminder: Internship Offer Letter from IIST',
        'body' => '<p>Dear <strong>[student_name]</strong>,</p><p>This is a reminder about your pending internship offer.</p>',
      ],
      'reference' => [
        'subject' => 'Reference Approval Request - [student_name]',
        'body' => '<p>Dear <strong>[referee_name]</strong>,</p><p>You have been requested to provide a reference for <strong>[student_name]</strong>.</p>',
      ],
      'reference_confirmation' => [
        'subject' => 'Confirmation: Your Reference Approval Submitted',
        'body' => '<p>Dear <strong>[referee_name]</strong>,</p><p>Thank you for submitting your reference approval. Your response has been recorded.</p>',
      ],
      'faculty_notification' => [
        'subject' => 'New Internship Application - Student Selected Your Topic',
        'body' => '<p>Dear <strong>[faculty_name]</strong>,</p><p>A student has applied for an internship and selected your topic(s).</p>',
      ],
      'dean_new_application' => [
        'subject' => 'New Internship Application Submitted',
        'body' => '<p>Dear Dean,</p><p>A new internship application has been submitted.</p>',
      ],
      'acceptance' => [
        'subject' => 'Internship Offer Accepted - Next Steps',
        'body' => '<p>Dear <strong>[student_name]</strong>,</p><p>Thank you for accepting the internship offer!</p>',
      ],
      'rejection' => [
        'subject' => 'Internship Application Status Update',
        'body' => '<p>Dear <strong>[student_name]</strong>,</p><p>Thank you for your interest in our internship program.</p>',
      ],
    ];
    
    if (isset($defaults[$template_type][$part])) {
      return $defaults[$template_type][$part];
    }
    
    return '';
  }

  /**
   * Send email using templates.
   *
   * @param string $template_type
   *   Template type (offer, resend, reference, etc.).
   * @param string $recipient_email
   *   Recipient email address.
   * @param array $tokens
   *   Token values for replacement.
   * @param string $recipient_name
   *   Recipient name (optional).
   * @param array $attachments
   *   File attachments (optional).
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendTemplatedEmail($template_type, $recipient_email, array $tokens = [], $recipient_name = '', array $attachments = []) {
    // Check if in development mode
    if (avt_internship_is_development_mode()) {
      \Drupal::logger('avt_internship')->info('DEV MODE: Skipped sending @type email to @email', [
        '@type' => $template_type,
        '@email' => $recipient_email,
      ]);
      return TRUE;
    }
    
    // Get subject and body
    $subject = $this->getProcessedTemplate($template_type, $tokens, 'subject');
    $body = $this->getProcessedTemplate($template_type, $tokens, 'body');
    
    // Get global settings
    $settings = $this->getGlobalEmailSettings();
    
    // Send email
    if (function_exists('avt_send_email')) {
      $params = [
        'name' => $recipient_name,
        'from_name' => $settings['from_name'],
        'from_email' => $settings['from_email'],
        'format_html' => FALSE, // Templates are already formatted HTML
      ];
      
      if (!empty($settings['reply_to_email'])) {
        $params['reply_to'] = $settings['reply_to_email'];
      }
      
      if (!empty($attachments)) {
        $params['attachments'] = $attachments;
      }
      
      avt_send_email($recipient_email, $subject, $body, $params);
      
      \Drupal::logger('avt_internship')->info('Sent @type email to @email', [
        '@type' => $template_type,
        '@email' => $recipient_email,
      ]);
      
      return TRUE;
    }
    
    return FALSE;
  }

}
