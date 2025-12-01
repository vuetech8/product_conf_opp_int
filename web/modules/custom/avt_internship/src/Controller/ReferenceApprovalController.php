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
    // Validate token exists and is not expired
    $query = $this->database->select('avt_internship_reference_approvals', 'ara');
    $query->fields('ara', ['id', 'status', 'token_expires_at']);
    $query->condition('ara.approval_token', $token);
    $record = $query->execute()->fetchAssoc();

    if (!$record) {
      return AccessResult::forbidden('Invalid approval token.');
    }

    // Check if token is expired
    if ($record['token_expires_at'] < time()) {
      return AccessResult::forbidden('This approval link has expired.');
    }

    // Allow access if token is valid and not expired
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
      $applicant_name = $data['name'] ?? $data['full_name'] ?? 'Unknown';
      $applicant_email = $data['email'] ?? $data['email_id'] ?? '';
      $webform_title = $submission->getWebform()->label();
    }

    // Send email
    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'avt_internship';
    $key = 'reference_approval_resend';
    $to = $approval['approver_email'];
    $params = [
      'approver_name' => $approval['approver_name'],
      'approver_email' => $approval['approver_email'],
      'approver_designation' => $approval['approver_designation'],
      'submission_id' => $approval['submission_id'],
      'approver_type' => $approval['approver_type'],
      'approval_token' => $new_token,
      'token_expires_at' => $new_expiration,
      'expiry_days' => $expiry_days,
      'applicant_name' => $applicant_name,
      'applicant_email' => $applicant_email,
      'webform_title' => $webform_title,
    ];
    $langcode = \Drupal::currentUser()->getPreferredLangcode();
    $send = true;

    $result = $mailManager->mail($module, $key, $to, $langcode, $params, NULL, $send);

    // Log the mail attempt with full result for debugging
    \Drupal::logger('avt_internship')->notice('Reference approval resend attempted for approval ID @id to @email. Result: @result. Full result: @full', [
      '@id' => $approval_id,
      '@email' => $to,
      '@result' => isset($result['result']) && $result['result'] ? 'SUCCESS' : 'FAILED',
      '@full' => print_r($result, TRUE),
    ]);

    // Check if mail was sent successfully
    // Note: In development, mail may be caught by mailhog/local mail catcher
    if (isset($result['result']) && $result['result'] !== FALSE) {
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
