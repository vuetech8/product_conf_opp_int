<?php

namespace Drupal\avt_conference\Helper;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Helper class for processing email templates with token replacement.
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
   *   Template type: 'review_invitation', 'review_reminder', 'review_completed', 
   *   'review_declined', 'decision_accept', 'decision_reject', 'decision_revision',
   *   'payment_confirmation', 'payment_verified', 'payment_rejected', etc.
   * @param array $tokens
   *   Associative array of tokens to replace (without brackets).
   * @param string $part
   *   'subject' or 'body'.
   *
   * @return string
   *   Processed template with tokens replaced.
   */
  public function getProcessedTemplate($template_type, array $tokens = [], $part = 'body') {
    $config = $this->configFactory->get('avt_conference.email_templates');
    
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
   * Send templated email using AVT Communication module.
   *
   * @param string $template_type
   *   Template type identifier.
   * @param string $to_email
   *   Recipient email address.
   * @param array $tokens
   *   Associative array of token values.
   * @param string $to_name
   *   Recipient name (optional).
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function sendTemplatedEmail($template_type, $to_email, array $tokens = [], $to_name = '') {
    // Check development mode - skip email in local development
    if (function_exists('avt_conference_is_development_mode') && avt_conference_is_development_mode()) {
      \Drupal::logger('avt_conference')->info('🔧 DEVELOPMENT MODE: Skipped @template email to @email (@name)', [
        '@template' => $template_type,
        '@email' => $to_email,
        '@name' => $to_name ?: 'N/A',
      ]);
      return TRUE; // Return success so process continues
    }
    
    // Get subject and body
    $subject = $this->getProcessedTemplate($template_type, $tokens, 'subject');
    $body = $this->getProcessedTemplate($template_type, $tokens, 'body');
    
    // Get global email settings
    $config = $this->configFactory->get('avt_conference.email_templates');
    $from_name = $config->get('from_name') ?: 'Conference Portal';
    $from_email = $config->get('from_email');
    $reply_to = $config->get('reply_to_email');
    
    // Check if AVT Communication module exists
    if (function_exists('avt_send_email')) {
      return avt_send_email(
        $to_email,
        $subject,
        $body,
        [
          'name' => $to_name,
          'from_name' => $from_name,
          'from_email' => $from_email,
          'reply_to' => $reply_to,
          'format_html' => FALSE, // Template is already formatted HTML
        ]
      );
    }
    
    // Fallback to Drupal mail
    $mail_manager = \Drupal::service('plugin.manager.mail');
    $params = [
      'subject' => $subject,
      'body' => $body,
    ];
    
    $result = $mail_manager->mail(
      'avt_conference',
      'templated_email',
      $to_email,
      \Drupal::languageManager()->getDefaultLanguage()->getId(),
      $params
    );
    
    return $result['result'];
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
   *   Default template content.
   */
  private function getDefaultTemplate($template_type, $part) {
    $defaults = [
      'review_invitation' => [
        'subject' => 'Review Invitation - [conference_name]',
        'body' => '<p>Dear <strong>[reviewer_name]</strong>,</p><p>You have been invited to review an abstract for <strong>[conference_name]</strong>.</p>',
      ],
      'review_reminder' => [
        'subject' => 'Review Reminder - [conference_name]',
        'body' => '<p>Dear <strong>[reviewer_name]</strong>,</p><p>This is a reminder about your pending review for <strong>[conference_name]</strong>.</p>',
      ],
      'review_completed' => [
        'subject' => 'Review Submitted - Thank You',
        'body' => '<p>Dear <strong>[reviewer_name]</strong>,</p><p>Thank you for submitting your review.</p>',
      ],
      'review_declined' => [
        'subject' => 'Review Declined - [reviewer_name]',
        'body' => '<p>Reviewer <strong>[reviewer_name]</strong> has declined to review the abstract.</p>',
      ],
      'decision_accept' => [
        'subject' => 'Abstract Accepted - [conference_name]',
        'body' => '<p>Dear <strong>[author_name]</strong>,</p><p>Congratulations! Your abstract has been accepted.</p>',
      ],
      'decision_reject' => [
        'subject' => 'Abstract Decision - [conference_name]',
        'body' => '<p>Dear <strong>[author_name]</strong>,</p><p>Thank you for your submission.</p>',
      ],
      'decision_revision' => [
        'subject' => 'Abstract Revision Required - [conference_name]',
        'body' => '<p>Dear <strong>[author_name]</strong>,</p><p>Your abstract requires revision.</p>',
      ],
      'payment_confirmation' => [
        'subject' => 'Payment Submitted - [conference_name]',
        'body' => '<p>Dear <strong>[user_name]</strong>,</p><p>Your payment has been received and is being verified.</p>',
      ],
      'payment_verified' => [
        'subject' => 'Payment Verified - [conference_name]',
        'body' => '<p>Dear <strong>[user_name]</strong>,</p><p>Your payment has been verified successfully.</p>',
      ],
      'payment_rejected' => [
        'subject' => 'Payment Verification Issue - [conference_name]',
        'body' => '<p>Dear <strong>[user_name]</strong>,</p><p>There is an issue with your payment proof.</p>',
      ],
      'registration_confirmation' => [
        'subject' => 'Registration Confirmed - [conference_name]',
        'body' => '<p>Dear <strong>[user_name]</strong>,</p><p>Your registration has been confirmed.</p>',
      ],
    ];
    
    return $defaults[$template_type][$part] ?? '';
  }

}
