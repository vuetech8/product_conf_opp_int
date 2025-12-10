<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\Core\Url;

/**
 * Controller for reference approval related pages.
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
   * Returns access result for resend email functionality.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function access() {
    $current_user = \Drupal::currentUser();
    // Allow users with admin permissions
    return \Drupal\Core\Access\AccessResult::allowedIfHasPermission($current_user, 'administer webform');
  }

  /**
   * Thank you page after reference approval submission.
   *
   * @return array
   *   The render array.
   */
  public function thankYou() {
    return [
      '#markup' => '
        <div class="container my-5 pb-5">
          <div class="card shadow-lg border-0">
            <div class="card-header bg-success text-white py-3">
              <h3 class="mb-0"><i class="bi bi-check-circle-fill"></i> Thank You!</h3>
            </div>
            <div class="card-body p-5 text-center">
              <div class="mb-4">
                <i class="bi bi-check-circle text-success" style="font-size: 5rem;"></i>
              </div>
              <h4 class="mb-3">Your approval has been submitted successfully</h4>
              <p class="lead text-muted mb-4">
                Thank you for taking the time to review and approve this application.
                Your input is valuable and appreciated.
              </p>
              <div class="alert alert-info">
                <i class="bi bi-info-circle-fill me-2"></i>
                The candidate will be notified of your response. You may now close this page.
              </div>
            </div>
          </div>
        </div>
      ',
      '#attached' => [
        'library' => [
          'avt_opportunity/bootstrap-icons',
        ],
      ],
    ];
  }

  /**
   * Resend reference approval email.
   *
   * @param int $approval_id
   *   The approval ID.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect to the previous page.
   */
  public function resendEmail($approval_id) {
    // Get approval record
    $approval = $this->database->select('avt_opportunity_reference_approvals', 'ara')
      ->fields('ara')
      ->condition('ara.id', $approval_id)
      ->execute()
      ->fetchAssoc();

    if (!$approval) {
      \Drupal::messenger()->addError($this->t('Approval record not found.'));
      return new RedirectResponse(Url::fromRoute('<front>')->toString());
    }

    // Check if already submitted
    if ($approval['status'] !== 'pending') {
      \Drupal::messenger()->addWarning($this->t('This approval has already been submitted and cannot be resent.'));
      return $this->redirectToPreviousPage();
    }

    // Generate new token and expiry
    $config = \Drupal::config('avt_opportunity.reference_settings');
    $expiry_days = $config->get('reference_link_expiry_days') ?? 14;
    
    $new_token = bin2hex(random_bytes(32));
    $new_expiry = time() + ($expiry_days * 24 * 60 * 60);

    // Update approval record
    $this->database->update('avt_opportunity_reference_approvals')
      ->fields([
        'approval_token' => $new_token,
        'token_expires_at' => $new_expiry,
      ])
      ->condition('id', $approval_id)
      ->execute();

    // Get submission details
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($approval['submission_id']);

    if (!$submission) {
      \Drupal::messenger()->addError($this->t('Submission not found.'));
      return $this->redirectToPreviousPage();
    }

    $data = $submission->getData();
    $webform = $submission->getWebform();
    
    // Get candidate name and email
    $candidate_name = avt_opportunity_get_candidate_name($data);
    $candidate_email = avt_opportunity_get_candidate_email($data);
    
    // Build approval URL
    $base_url = \Drupal::request()->getSchemeAndHttpHost();
    $approval_url = $base_url . '/opportunity/reference/approve/' . $new_token;

    // Get email template from config
    $email_subject = $config->get('reminder_email_subject') ?? 'Reminder: Reference Approval Request for Opportunity Application';
    $email_body = $config->get('reminder_email_body') ?? $this->getDefaultReminderEmailBody();

    // Replace tokens in email body
    $expiry_date = date('F j, Y \a\t h:i A', $new_expiry);
    $replacements = [
      '[applicant_name]' => $candidate_name,
      '[applicant_email]' => $candidate_email,
      '[webform_title]' => $webform->label(),
      '[referee_name]' => $approval['approver_name'],
      '[referee_email]' => $approval['approver_email'],
      '[referee_designation]' => $approval['approver_designation'] ?? 'N/A',
      '[approval_link]' => $approval_url,
      '[expiry_days]' => $expiry_days,
      '[expiry_date]' => $expiry_date,
      '[days_remaining]' => $expiry_days,
      '[site_name]' => \Drupal::config('system.site')->get('name'),
      '[site_url]' => $base_url,
    ];

    $email_body_replaced = str_replace(array_keys($replacements), array_values($replacements), $email_body);

    // Prepare email
    $to_email = $approval['approver_email'];
    $to_name = $approval['approver_name'];
    $subject = str_replace(array_keys($replacements), array_values($replacements), $email_subject);
    
    // Build HTML email body
    $html_body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
          <h2 style="margin: 0; font-size: 24px;">🔔 Reference Approval Reminder</h2>
        </div>
        <div style="background: white; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          ' . $email_body_replaced . '
          
          <div style="margin-top: 30px; padding: 15px; background-color: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px;">
            <strong>⚠️ Important:</strong> This link will expire on ' . $expiry_date . ' (' . $expiry_days . ' days from now).
          </div>
          
          <div style="margin-top: 20px; text-align: center;">
            <p style="color: #6c757d; font-size: 14px; margin: 0;">
              This is an automated reminder from ' . $replacements['[site_name]'] . '
            </p>
          </div>
        </div>
      </div>
    ';

    // Send email
    if (function_exists('avt_send_email')) {
      // Check development mode
      if (!avt_opportunity_is_development_mode()) {
        $result = avt_send_email(
          $to_email,
          $to_name,
          $subject,
          $html_body
        );

        if ($result) {
          \Drupal::logger('avt_opportunity')->info('Resent reference approval email to @email for submission @sid', [
            '@email' => $to_email,
            '@sid' => $approval['submission_id'],
          ]);
          \Drupal::messenger()->addStatus($this->t('Reference approval email has been resent to @email', ['@email' => $to_email]));
        } else {
          \Drupal::logger('avt_opportunity')->error('Failed to resend reference approval email to @email', [
            '@email' => $to_email,
          ]);
          \Drupal::messenger()->addError($this->t('Failed to send email. Please try again later.'));
        }
      } else {
        \Drupal::logger('avt_opportunity')->info('Development mode: Would resend reference approval email to @email', [
          '@email' => $to_email,
        ]);
        \Drupal::messenger()->addStatus($this->t('Development mode: Email would be sent to @email', ['@email' => $to_email]));
      }
    } else {
      \Drupal::messenger()->addError($this->t('Email service is not available.'));
    }

    return $this->redirectToPreviousPage();
  }

  /**
   * Get default reminder email body template.
   *
   * @return string
   *   The default email body.
   */
  protected function getDefaultReminderEmailBody() {
    return '<p>Dear <strong>[referee_name]</strong>,</p>

<p>This is a reminder that you have a pending reference approval request for an opportunity application.</p>

<p><strong>Candidate Details:</strong></p>
<ul>
  <li><strong>Name:</strong> [applicant_name]</li>
  <li><strong>Email:</strong> [applicant_email]</li>
  <li><strong>Application:</strong> [webform_title]</li>
</ul>

<p>Please click the button below to review and approve/reject the application:</p>

<div style="text-align: center; margin: 30px 0;">
  <a href="[approval_link]" style="display: inline-block; padding: 15px 30px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">
    Review Application
  </a>
</div>

<p>If the button doesn\'t work, please copy and paste this link into your browser:</p>
<p style="word-break: break-all; color: #007bff;">[approval_link]</p>

<p>Thank you for your time and consideration.</p>';
  }

  /**
   * Redirect to previous page or front page.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   The redirect response.
   */
  protected function redirectToPreviousPage() {
    $referer = \Drupal::request()->headers->get('referer');
    if ($referer) {
      return new RedirectResponse($referer);
    }
    return new RedirectResponse(Url::fromRoute('<front>')->toString());
  }

}
