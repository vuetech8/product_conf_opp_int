<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for reference approval access control.
 */
class ReferenceApprovalController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ReferenceApprovalController object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Checks access for the reference approval form.
   *
   * @param string $token
   *   The approval token.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function access($token) {
    // Always allow access - the form will handle validation and show appropriate messages
    // This ensures users see friendly error messages (expired, invalid, etc.)
    // instead of generic "Access denied" page
    return AccessResult::allowed();
  }

  /**
   * Thank you page after successful reference approval submission.
   *
   * @return array
   *   Render array for the thank you page.
   */
  public function thankYou() {
    return [
      '#theme' => 'reference_approval_thank_you',
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

  /**
   * Resend reference approval email with new token.
   *
   * @param int $approval_id
   *   The approval record ID.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect back to the referring page.
   */
  public function resendEmail($approval_id) {
    // Load approval record
    $query = $this->database->select('avt_internship_reference_approvals', 'ara');
    $query->fields('ara');
    $query->condition('ara.id', $approval_id);
    $approval = $query->execute()->fetchAssoc();

    if (!$approval) {
      $this->messenger()->addError($this->t('Invalid approval record.'));
      return $this->redirect('<front>');
    }

    if ($approval['status'] !== 'pending') {
      $this->messenger()->addWarning($this->t('This reference has already been submitted and cannot be resent.'));
      return $this->redirect('<front>');
    }

    // Load reference settings configured by Dean/SA
    $config = \Drupal::config('avt_internship.reference_settings');
    $expiry_days = $config->get('reference_link_expiry_days') ?: 14;

    // Generate new token and extend expiration based on configured days
    $new_token = bin2hex(random_bytes(32));
    $new_expiration = time() + ($expiry_days * 24 * 60 * 60);

    // Update database
    $this->database->update('avt_internship_reference_approvals')
      ->fields([
        'approval_token' => $new_token,
        'token_expires_at' => $new_expiration,
      ])
      ->condition('id', $approval_id)
      ->execute();

    // Load submission data for email tokens
    $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($approval['submission_id']);
    $applicant_name = 'Unknown';
    $applicant_email = '';
    $webform_title = '';
    
    if ($submission) {
      $data = $submission->getData();
      $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, 'Unknown');
      $applicant_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data);
      $webform_title = $submission->getWebform()->label();
    }

    // Load reference settings for email formatting
    $config = \Drupal::config('avt_internship.reference_settings');
    $reminder_subject = $config->get('reminder_email_subject') ?: 'Reminder: Reference Approval Request - [applicant_name]';
    $reminder_body = $config->get('reminder_email_body') ?: '';
    
    // Generate approval URL
    $approval_url = \Drupal\Core\Url::fromRoute('avt_internship.reference_approval', [
      'token' => $new_token,
    ], ['absolute' => TRUE])->toString();
    
    $site_config = \Drupal::config('system.site');
    $site_name = $site_config->get('name');
    $site_url = \Drupal::request()->getSchemeAndHttpHost();
    
    // Calculate expiry information
    $expiry_date = date('F j, Y', $new_expiration);
    $days_remaining = ceil(($new_expiration - time()) / (24 * 60 * 60));
    
    // Replace tokens in subject
    $subject = str_replace(
      ['[applicant_name]', '[referee_name]', '[webform_title]', '[expiry_days]', '[site_name]'],
      [$applicant_name, $approval['approver_name'], $webform_title, $expiry_days, $site_name],
      $reminder_subject
    );
    
    // Use custom body if configured, otherwise use default
    if (empty($reminder_body)) {
      $body = '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
          <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
            <h2>⏰ Reminder: Reference Approval Request</h2>
          </div>
          
          <div style="padding: 20px; background: #f8f9fa;">
            <p>Dear <strong>' . htmlspecialchars($approval['approver_name']) . '</strong>,</p>
            
            <p>This is a reminder that you have a pending reference approval request for <strong>' . htmlspecialchars($applicant_name) . '</strong>.</p>
            
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;">
              <h4 style="margin-top: 0; color: #856404;">⚠️ Action Required</h4>
              <p style="margin: 0;"><strong>Application:</strong> ' . htmlspecialchars($webform_title) . '</p>
              <p style="margin: 0;"><strong>Expires:</strong> ' . htmlspecialchars($expiry_date) . ' (' . $days_remaining . ' days remaining)</p>
            </div>
            
            <p style="text-align: center; margin: 30px 0;">
              <a href="' . $approval_url . '" style="background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">
                📝 Complete Reference Approval
              </a>
            </p>
            
            <p>Please review and submit your reference before the expiry date. Your input is valuable in our evaluation process.</p>
            
            <p>If you have any questions, please contact us.</p>
            
            <hr style="border: none; border-top: 1px solid #ddd; margin: 30px 0;">
            
            <p style="font-size: 12px; color: #666;">
              <strong>IIST Internship Team</strong><br>
              Indian Institute of Space Science and Technology<br>
              Thiruvananthapuram, Kerala - 695547
            </p>
          </div>
        </div>
      ';
    } else {
      // Replace tokens in custom body
      $body = str_replace(
        [
          '[applicant_name]', '[applicant_email]', '[webform_title]', 
          '[referee_name]', '[referee_email]', '[referee_designation]',
          '[approval_link]', '[expiry_days]', '[expiry_date]', '[days_remaining]',
          '[site_name]', '[site_url]'
        ],
        [
          $applicant_name, $applicant_email, $webform_title,
          $approval['approver_name'], $approval['approver_email'], $approval['approver_designation'],
          $approval_url, $expiry_days, $expiry_date, $days_remaining,
          $site_name, $site_url
        ],
        $reminder_body
      );
      // Convert newlines to <br> for HTML
      $body = nl2br($body);
    }
    
    // Send email using AVT Communication module
    $result = FALSE;
    $to = $approval['approver_email'];
    
    // Check if we're in development mode - skip email sending
    if (avt_internship_is_development_mode()) {
      \Drupal::logger('avt_internship')->info('DEV MODE: Skipped sending reference approval email to @email for approval @id', [
        '@email' => $to,
        '@id' => $approval_id,
      ]);
      $result = TRUE; // Simulate success
    }
    elseif (function_exists('avt_send_email')) {
      $result = avt_send_email(
        $to,
        $subject,
        $body,
        [
          'to_name' => $approval['approver_name'],
          'format_html' => FALSE,
        ]
      );
    }

    // Log the email attempt
    \Drupal::logger('avt_internship')->notice('Reference approval reminder sent for approval ID @id to @email. Result: @result', [
      '@id' => $approval_id,
      '@email' => $to,
      '@result' => $result ? 'SUCCESS' : 'FAILED',
    ]);

    // Check if mail was sent successfully
    if ($result) {
      $this->messenger()->addStatus($this->t('✅ Reference approval email has been resent to @email with a new token valid for @days days.', [
        '@email' => $approval['approver_email'],
        '@days' => $expiry_days,
      ]));
    } else {
      // Token was updated even if mail failed - show informative message
      $this->messenger()->addWarning($this->t('⚠️ The approval token has been refreshed and is valid for @days days, but the email notification could not be sent. You may need to contact @email directly with the new approval link. Please check your email configuration.', [
        '@days' => $expiry_days,
        '@email' => $approval['approver_email'],
      ]));
    }

    // Redirect back to referring page or dashboard
    $referer = \Drupal::request()->headers->get('referer');
    if ($referer) {
      // Extract path from referer URL to avoid external redirects
      $host = \Drupal::request()->getSchemeAndHttpHost();
      if (strpos($referer, $host) === 0) {
        $path = str_replace($host, '', $referer);
        return new \Symfony\Component\HttpFoundation\RedirectResponse($path);
      }
    }

    return $this->redirect('avt_internship.faculty_dashboard');
  }

}
