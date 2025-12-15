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
    
    // Get template based on type - config keys are like 'review_invitation_subject' or 'review_invitation_body'
    $template_key = $template_type . '_' . $part;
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
        'subject' => '✅ Abstract Accepted - [conference_name]',
        'body' => '
          <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;">
            <div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); padding: 30px; border-radius: 10px; text-align: center;">
              <h1 style="color: #ffffff; margin: 0; font-size: 28px;">🎉 Congratulations!</h1>
              <p style="color: #ffffff; margin: 10px 0 0 0; font-size: 16px;">Your abstract has been accepted</p>
            </div>
            
            <div style="background-color: #ffffff; padding: 30px; margin-top: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
              <p>Dear <strong>[author_name]</strong>,</p>
              
              <p>We are pleased to inform you that your abstract titled <strong>"[abstract_title]"</strong> has been <span style="color: #11998e; font-weight: bold;">ACCEPTED</span> for presentation at <strong>[conference_name]</strong>.</p>
              
              <div style="background-color: #e7f3ff; padding: 20px; border-left: 4px solid #11998e; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0;"><strong>📊 Review Summary:</strong></p>
                <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                  <li>Total Reviews: [total_reviews]</li>
                  <li>Average Rating: [average_rating]/5</li>
                  <li>Abstract ID: #[abstract_id]</li>
                </ul>
              </div>
              
              <div style="background-color: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0 0 10px 0;"><strong>💬 Comments from Conference Admin:</strong></p>
                <p style="margin: 0; color: #495057;">[decision_comments]</p>
              </div>
              
              <p>Please proceed with the next steps for your presentation preparation.</p>
              
              <p style="margin-top: 30px;">Best regards,<br><strong>Conference Committee</strong></p>
            </div>
          </div>
        ',
      ],
      'decision_reject' => [
        'subject' => 'Abstract Decision - [conference_name]',
        'body' => '
          <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;">
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px; text-align: center;">
              <h1 style="color: #ffffff; margin: 0; font-size: 28px;">Abstract Review Decision</h1>
              <p style="color: #ffffff; margin: 10px 0 0 0; font-size: 16px;">[conference_name]</p>
            </div>
            
            <div style="background-color: #ffffff; padding: 30px; margin-top: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
              <p>Dear <strong>[author_name]</strong>,</p>
              
              <p>Thank you for submitting your abstract titled <strong>"[abstract_title]"</strong> to <strong>[conference_name]</strong>.</p>
              
              <p>After careful review by our committee, we regret to inform you that your abstract was not selected for presentation at this time.</p>
              
              <div style="background-color: #e7f3ff; padding: 20px; border-left: 4px solid #667eea; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0;"><strong>📊 Review Summary:</strong></p>
                <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                  <li>Total Reviews: [total_reviews]</li>
                  <li>Average Rating: [average_rating]/5</li>
                  <li>Abstract ID: #[abstract_id]</li>
                </ul>
              </div>
              
              <div style="background-color: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0 0 10px 0;"><strong>💬 Feedback from Conference Admin:</strong></p>
                <p style="margin: 0; color: #495057;">[decision_comments]</p>
              </div>
              
              <p>We appreciate your interest in our conference and encourage you to submit again in future opportunities.</p>
              
              <p style="margin-top: 30px;">Best regards,<br><strong>Conference Committee</strong></p>
            </div>
          </div>
        ',
      ],
      'decision_revision' => [
        'subject' => '📝 Abstract Revision Required - [conference_name]',
        'body' => '
          <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;">
            <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 30px; border-radius: 10px; text-align: center;">
              <h1 style="color: #ffffff; margin: 0; font-size: 28px;">📝 Revision Required</h1>
              <p style="color: #ffffff; margin: 10px 0 0 0; font-size: 16px;">Your abstract needs revisions</p>
            </div>
            
            <div style="background-color: #ffffff; padding: 30px; margin-top: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
              <p>Dear <strong>[author_name]</strong>,</p>
              
              <p>Thank you for submitting your abstract titled <strong>"[abstract_title]"</strong> to <strong>[conference_name]</strong>.</p>
              
              <p>After reviewing your submission, we would like to give you the opportunity to revise and resubmit your abstract. Your work shows promise, but requires some modifications before acceptance.</p>
              
              <div style="background-color: #e7f3ff; padding: 20px; border-left: 4px solid #f093fb; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0;"><strong>📊 Review Summary:</strong></p>
                <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                  <li>Decision: <strong>[decision]</strong></li>
                  <li>Total Reviews: [total_reviews]</li>
                  <li>Average Rating: [average_rating]/5</li>
                  <li>Abstract ID: #[abstract_id]</li>
                </ul>
              </div>
              
              <div style="background-color: #fff3cd; padding: 20px; border-left: 4px solid #ffc107; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0 0 10px 0;"><strong>📌 Revision Instructions:</strong></p>
                <div style="margin: 0; color: #856404; white-space: pre-line;">[revision_instructions]</div>
              </div>
              
              <div style="background-color: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 5px;">
                <p style="margin: 0 0 10px 0;"><strong>💬 Additional Comments:</strong></p>
                <p style="margin: 0; color: #495057;">[decision_comments]</p>
              </div>
              
              <div style="background-color: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0;">
                <p style="margin: 0; color: #0c5460;"><strong>ℹ️ Next Steps:</strong> Please make the requested revisions and resubmit your abstract through the conference portal.</p>
              </div>
              
              <p style="margin-top: 30px;">Best regards,<br><strong>Conference Committee</strong></p>
            </div>
          </div>
        ',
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
