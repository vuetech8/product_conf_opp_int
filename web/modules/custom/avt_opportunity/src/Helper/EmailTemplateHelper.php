<?php

namespace Drupal\avt_opportunity\Helper;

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
   *   Template type: 'verification', 'reference', 'offer', 'reminder', etc.
   * @param array $tokens
   *   Associative array of tokens to replace (without brackets).
   * @param string $part
   *   'subject' or 'body'.
   *
   * @return string
   *   Processed template with tokens replaced.
   */
  public function getProcessedTemplate($template_type, array $tokens = [], $part = 'body') {
    $config = $this->configFactory->get('avt_opportunity.email_templates');
    
    // Get template based on type
    $template_key = $template_type . '_email_' . $part;
    $template = $config->get($template_key);
    
    // Fallback to defaults if not configured
    if (empty($template)) {
      $template = $this->getDefaultTemplate($template_type, $part);
    }
    
    // Add common tokens
    $tokens['site_name'] = $tokens['site_name'] ?? \Drupal::config('system.site')->get('name');
    $tokens['site_url'] = $tokens['site_url'] ?? \Drupal::request()->getSchemeAndHttpHost();
    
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
      $replace[] = $value ?? '';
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
    $config = $this->configFactory->get('avt_opportunity.email_templates');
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
    $config = $this->configFactory->get('avt_opportunity.email_templates');
    
    return [
      'from_name' => $config->get('from_name') ?: 'IIST Opportunity Portal',
      'from_email' => $config->get('from_email') ?: \Drupal::config('system.site')->get('mail'),
      'reply_to_email' => $config->get('reply_to_email') ?: '',
      'cc_admin_on_applications' => $config->get('cc_admin_on_applications') ?: FALSE,
      'admin_email' => $config->get('admin_email') ?: '',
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
      'verification' => [
        'subject' => 'Verify Your Email Address - IIST Opportunity Portal',
        'body' => '<p>Dear <strong>[candidate_name]</strong>,</p><p>Please verify your email address by clicking the link: <a href="[verification_url]">[verification_url]</a></p>',
      ],
      'reference' => [
        'subject' => 'Reference Request for [candidate_name]',
        'body' => '<p>Dear <strong>[referee_name]</strong>,</p><p>You have been requested to provide a reference for <strong>[candidate_name]</strong>.</p><p>Please click: <a href="[feedback_url]">[feedback_url]</a></p>',
      ],
      'reference_confirmation' => [
        'subject' => 'Reference Feedback Submitted Successfully',
        'body' => '<p>Dear <strong>[referee_name]</strong>,</p><p>Thank you for submitting your reference feedback. Your response has been recorded.</p>',
      ],
      'offer' => [
        'subject' => 'Offer Letter - IIST Opportunity Program',
        'body' => '<p>Dear <strong>[candidate_name]</strong>,</p><p>Congratulations! You have been selected for <strong>[post_title]</strong>.</p>',
      ],
      'reminder' => [
        'subject' => 'Reminder: Offer Letter Response Required',
        'body' => '<p>Dear <strong>[candidate_name]</strong>,</p><p>This is a reminder about your pending offer. Please respond before <strong>[expiry_date]</strong>.</p>',
      ],
      'acceptance' => [
        'subject' => 'Offer Accepted - Welcome to IIST',
        'body' => '<p>Dear <strong>[candidate_name]</strong>,</p><p>Thank you for accepting the offer! We look forward to welcoming you.</p>',
      ],
      'rejection' => [
        'subject' => 'Application Status Update',
        'body' => '<p>Dear <strong>[candidate_name]</strong>,</p><p>We regret to inform you that we are unable to proceed with your application at this time.</p>',
      ],
      'admin_new_application' => [
        'subject' => 'New Opportunity Application Submitted',
        'body' => '<p>A new application has been submitted by <strong>[candidate_name]</strong> for <strong>[post_title]</strong>.</p>',
      ],
      'faculty_notification' => [
        'subject' => 'New Application - Candidate Selected You as Mentor',
        'body' => '<p>Dear <strong>[faculty_name]</strong>,</p><p><strong>[candidate_name]</strong> has selected you as their proposed mentor.</p>',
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
   *   Template type (verification, reference, offer, etc.).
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
    if (avt_opportunity_is_development_mode()) {
      \Drupal::logger('avt_opportunity')->info('🔧 DEV MODE: Skipped sending @type email to @email', [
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
      
      $result = avt_send_email($recipient_email, $subject, $body, $params);
      
      $success = is_array($result) ? ($result['success'] ?? FALSE) : ($result === TRUE);
      
      if ($success) {
        \Drupal::logger('avt_opportunity')->info('Sent @type email to @email', [
          '@type' => $template_type,
          '@email' => $recipient_email,
        ]);
      }
      else {
        \Drupal::logger('avt_opportunity')->error('Failed to send @type email to @email', [
          '@type' => $template_type,
          '@email' => $recipient_email,
        ]);
      }
      
      return $success;
    }
    
    \Drupal::logger('avt_opportunity')->error('avt_send_email function not available');
    return FALSE;
  }

  /**
   * Get list of available tokens for a template type.
   *
   * @param string $template_type
   *   The template type.
   *
   * @return array
   *   Array of available token names.
   */
  public function getAvailableTokens($template_type) {
    $common_tokens = ['site_name', 'site_url'];
    
    $template_tokens = [
      'verification' => ['candidate_name', 'verification_url'],
      'reference' => ['referee_name', 'candidate_name', 'candidate_email', 'post_title', 'department_name', 'feedback_url', 'expiry_days'],
      'reference_confirmation' => ['referee_name', 'candidate_name', 'decision_text', 'decision_color', 'submission_date'],
      'offer' => ['candidate_name', 'post_title', 'department_name', 'expiry_date', 'accept_url', 'decline_url', 'custom_message'],
      'reminder' => ['candidate_name', 'post_title', 'days_remaining', 'expiry_date', 'accept_url', 'decline_url'],
      'acceptance' => ['candidate_name', 'post_title'],
      'rejection' => ['candidate_name', 'rejection_reason'],
      'admin_new_application' => ['candidate_name', 'candidate_email', 'post_title', 'department_name', 'submission_date', 'dashboard_url'],
      'faculty_notification' => ['faculty_name', 'candidate_name', 'candidate_email', 'post_title', 'department_name', 'dashboard_url'],
    ];
    
    $tokens = array_merge($common_tokens, $template_tokens[$template_type] ?? []);
    return $tokens;
  }

}
