<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Service for sending payment-related email notifications using AVT Communication module.
 */
class PaymentEmailService {

  use StringTranslationTrait;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a PaymentEmailService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Sends payment confirmation email.
   *
   * @param object $transaction
   *   The transaction object.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendPaymentConfirmation($transaction) {
    $user = $this->entityTypeManager->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($transaction->conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_email = $user->getEmail();
    $user_name = $user->getDisplayName();
    $conference_title = $conference->getTitle();
    
    $subject = 'Payment Confirmation - ' . $conference_title;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #28a745;">✓ Payment Confirmed</h2>
        <p>Dear ' . htmlspecialchars($user_name) . ',</p>
        <p>Your payment has been <strong>successfully processed</strong> for:</p>
        
        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
          <p style="margin: 5px 0;"><strong>Conference:</strong> ' . htmlspecialchars($conference_title) . '</p>
          <p style="margin: 5px 0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transaction->transaction_reference ?? $transaction->id) . '</p>
          <p style="margin: 5px 0;"><strong>Amount:</strong> ' . htmlspecialchars($transaction->currency) . ' ' . number_format($transaction->amount, 2) . '</p>
          <p style="margin: 5px 0;"><strong>Payment Method:</strong> ' . htmlspecialchars(ucfirst($transaction->payment_method)) . '</p>
          <p style="margin: 5px 0;"><strong>Date:</strong> ' . date('F j, Y, g:i a', $transaction->payment_date ?? time()) . '</p>
        </div>
        
        <p>Your registration is now <strong>confirmed</strong>. You will receive further details about the conference soon.</p>
        
        <p>If you have any questions, please contact us.</p>
        
        <p>Thank you for registering!</p>
        
        <p style="margin-top: 30px; font-size: 12px; color: #666;">
          This is an automated email. Please do not reply directly to this message.
        </p>
      </div>
    ';

    // Check if avt_send_email function exists
    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found. Please enable avt_communication module.');
      return FALSE;
    }

    // Skip email on local development
    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Payment confirmation email skipped for @email (transaction @id)',
        ['@email' => $user_email, '@id' => $transaction->id]
      );
      return TRUE;
    }

    // Send email using AVT Communication module
    avt_send_email($user_email, $subject, $body, ['name' => $user_name]);
    
    $this->loggerFactory->get('avt_conference')->info(
      'Payment confirmation email sent to @email for transaction @id',
      ['@email' => $user_email, '@id' => $transaction->id]
    );

    return TRUE;
  }

  /**
   * Sends payment pending verification email.
   *
   * @param object $transaction
   *   The transaction object.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendPendingVerificationEmail($transaction) {
    $user = $this->entityTypeManager->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($transaction->conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_email = $user->getEmail();
    $user_name = $user->getDisplayName();
    $conference_title = $conference->getTitle();
    
    $subject = 'Payment Received - Pending Verification - ' . $conference_title;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #ffc107;">⏳ Payment Pending Verification</h2>
        <p>Dear ' . htmlspecialchars($user_name) . ',</p>
        <p>We have received your offline payment proof for:</p>
        
        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
          <p style="margin: 5px 0;"><strong>Conference:</strong> ' . htmlspecialchars($conference_title) . '</p>
          <p style="margin: 5px 0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transaction->id) . '</p>
          <p style="margin: 5px 0;"><strong>Amount:</strong> ' . htmlspecialchars($transaction->currency) . ' ' . number_format($transaction->amount, 2) . '</p>
          <p style="margin: 5px 0;"><strong>Status:</strong> Pending Verification</p>
        </div>
        
        <p>Your payment proof is currently under review by our admin team. This typically takes <strong>1-2 business days</strong>.</p>
        
        <p>You will receive a confirmation email once your payment is verified.</p>
        
        <p>If you have any questions, please contact us.</p>
        
        <p>Thank you for your patience!</p>
      </div>
    ';

    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found.');
      return FALSE;
    }

    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Pending verification email skipped for @email',
        ['@email' => $user_email]
      );
      return TRUE;
    }

    avt_send_email($user_email, $subject, $body, ['name' => $user_name]);
    $this->loggerFactory->get('avt_conference')->info(
      'Pending verification email sent to @email',
      ['@email' => $user_email]
    );

    return TRUE;
  }

  /**
   * Sends payment verified email.
   *
   * @param object $transaction
   *   The transaction object.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendPaymentVerifiedEmail($transaction) {
    $user = $this->entityTypeManager->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($transaction->conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_email = $user->getEmail();
    $user_name = $user->getDisplayName();
    $conference_title = $conference->getTitle();
    
    $subject = 'Payment Verified - ' . $conference_title;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #28a745;">✓ Payment Verified!</h2>
        <p>Dear ' . htmlspecialchars($user_name) . ',</p>
        <p>Great news! Your payment has been <strong>verified and approved</strong>.</p>
        
        <div style="background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #28a745;">
          <p style="margin: 5px 0;"><strong>Conference:</strong> ' . htmlspecialchars($conference_title) . '</p>
          <p style="margin: 5px 0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transaction->transaction_reference ?? $transaction->id) . '</p>
          <p style="margin: 5px 0;"><strong>Amount:</strong> ' . htmlspecialchars($transaction->currency) . ' ' . number_format($transaction->amount, 2) . '</p>
          <p style="margin: 5px 0;"><strong>Verified Date:</strong> ' . date('F j, Y') . '</p>
        </div>
        
        <p>Your registration is now <strong>complete and confirmed</strong>. You will receive further details about the conference soon.</p>
        
        <p>Thank you for registering!</p>
      </div>
    ';

    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found.');
      return FALSE;
    }

    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Payment verified email skipped for @email',
        ['@email' => $user_email]
      );
      return TRUE;
    }

    avt_send_email($user_email, $subject, $body, ['name' => $user_name]);
    $this->loggerFactory->get('avt_conference')->info(
      'Payment verified email sent to @email',
      ['@email' => $user_email]
    );

    return TRUE;
  }

  /**
   * Sends payment failed email.
   *
   * @param object $transaction
   *   The transaction object.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendPaymentFailedEmail($transaction) {
    $user = $this->entityTypeManager->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($transaction->conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_email = $user->getEmail();
    $user_name = $user->getDisplayName();
    $conference_title = $conference->getTitle();
    $rejection_reason = $transaction->rejection_reason ?? 'Not specified';
    
    $payment_url = Url::fromRoute('avt_conference.payment_page', [
      'conference' => $transaction->conference_id,
      'submission_id' => $transaction->registration_id,
    ], ['absolute' => TRUE])->toString();
    
    $subject = 'Payment Issue - ' . $conference_title;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #dc3545;">⚠ Payment Issue</h2>
        <p>Dear ' . htmlspecialchars($user_name) . ',</p>
        <p>Unfortunately, there was an issue with your payment for:</p>
        
        <div style="background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc3545;">
          <p style="margin: 5px 0;"><strong>Conference:</strong> ' . htmlspecialchars($conference_title) . '</p>
          <p style="margin: 5px 0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transaction->id) . '</p>
          <p style="margin: 5px 0;"><strong>Amount:</strong> ' . htmlspecialchars($transaction->currency) . ' ' . number_format($transaction->amount, 2) . '</p>
          <p style="margin: 5px 0;"><strong>Reason:</strong> ' . htmlspecialchars($rejection_reason) . '</p>
        </div>
        
        <p>Please try again or contact us for assistance.</p>
        
        <p><a href="' . $payment_url . '" style="display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0;">Retry Payment</a></p>
        
        <p>If you have any questions, please contact us.</p>
      </div>
    ';

    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found.');
      return FALSE;
    }

    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Payment failed email skipped for @email',
        ['@email' => $user_email]
      );
      return TRUE;
    }

    avt_send_email($user_email, $subject, $body, ['name' => $user_name]);
    $this->loggerFactory->get('avt_conference')->info(
      'Payment failed email sent to @email',
      ['@email' => $user_email]
    );

    return TRUE;
  }

  /**
   * Sends payment reminder email.
   *
   * @param int $registration_id
   *   The webform submission ID.
   * @param int $user_id
   *   The user ID.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendPaymentReminder($registration_id, $user_id, $conference_id) {
    $user = $this->entityTypeManager->getStorage('user')->load($user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_email = $user->getEmail();
    $user_name = $user->getDisplayName();
    $conference_title = $conference->getTitle();
    
    $payment_url = Url::fromRoute('avt_conference.payment_page', [
      'conference' => $conference_id,
      'submission_id' => $registration_id,
    ], ['absolute' => TRUE])->toString();
    
    $subject = 'Payment Reminder - ' . $conference_title;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #ffc107;">⏰ Payment Reminder</h2>
        <p>Dear ' . htmlspecialchars($user_name) . ',</p>
        <p>This is a reminder that your payment for <strong>' . htmlspecialchars($conference_title) . '</strong> is still pending.</p>
        
        <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #ffc107;">
          <p style="margin: 5px 0;"><strong>Conference:</strong> ' . htmlspecialchars($conference_title) . '</p>
          <p style="margin: 5px 0;"><strong>Registration ID:</strong> ' . htmlspecialchars($registration_id) . '</p>
        </div>
        
        <p>To complete your registration, please proceed with the payment:</p>
        
        <p><a href="' . $payment_url . '" style="display: inline-block; padding: 12px 25px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 15px 0; font-weight: bold;">Complete Payment Now</a></p>
        
        <p>If you have already made the payment, please disregard this reminder.</p>
        
        <p>If you have any questions, please contact us.</p>
      </div>
    ';

    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found.');
      return FALSE;
    }

    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Payment reminder email skipped for @email',
        ['@email' => $user_email]
      );
      return TRUE;
    }

    avt_send_email($user_email, $subject, $body, ['name' => $user_name]);
    $this->loggerFactory->get('avt_conference')->info(
      'Payment reminder email sent to @email',
      ['@email' => $user_email]
    );

    return TRUE;
  }

  /**
   * Sends payment receipt email.
   *
   * @param object $transaction
   *   The transaction object.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function sendPaymentReceipt($transaction) {
    $user = $this->entityTypeManager->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($transaction->conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_email = $user->getEmail();
    $user_name = $user->getDisplayName();
    $conference_title = $conference->getTitle();
    $site_name = \Drupal::config('system.site')->get('name');
    
    $subject = 'Payment Receipt - ' . $conference_title;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #007bff;">ᾟe Official Payment Receipt</h2>
        <p>Dear ' . htmlspecialchars($user_name) . ',</p>
        <p>This is your official payment receipt for:</p>
        
        <div style="background: #e7f3ff; padding: 20px; border-radius: 5px; margin: 20px 0; border: 2px solid #007bff;">
          <h3 style="margin-top: 0; color: #007bff;">Receipt Details</h3>
          <table style="width: 100%; border-collapse: collapse;">
            <tr>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;"><strong>Receipt Number:</strong></td>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;">' . htmlspecialchars($transaction->transaction_reference ?? 'CONF-' . $transaction->id) . '</td>
            </tr>
            <tr>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;"><strong>Conference:</strong></td>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;">' . htmlspecialchars($conference_title) . '</td>
            </tr>
            <tr>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;"><strong>Amount Paid:</strong></td>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc; font-size: 18px; font-weight: bold; color: #28a745;">' . htmlspecialchars($transaction->currency) . ' ' . number_format($transaction->amount, 2) . '</td>
            </tr>
            <tr>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;"><strong>Payment Method:</strong></td>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;">' . htmlspecialchars(ucfirst($transaction->payment_method)) . '</td>
            </tr>
            <tr>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;"><strong>Payment Date:</strong></td>
              <td style="padding: 8px 0; border-bottom: 1px solid #ccc;">' . date('F j, Y, g:i a', $transaction->payment_date ?? time()) . '</td>
            </tr>
            <tr>
              <td style="padding: 8px 0;"><strong>Status:</strong></td>
              <td style="padding: 8px 0; color: #28a745; font-weight: bold;">✓ PAID</td>
            </tr>
          </table>
        </div>
        
        <p><em>Please keep this receipt for your records.</em></p>
        
        <p>Thank you,<br>' . htmlspecialchars($site_name) . '</p>
      </div>
    ';

    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found.');
      return FALSE;
    }

    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Payment receipt email skipped for @email',
        ['@email' => $user_email]
      );
      return TRUE;
    }

    avt_send_email($user_email, $subject, $body, ['name' => $user_name]);
    $this->loggerFactory->get('avt_conference')->info(
      'Payment receipt email sent to @email',
      ['@email' => $user_email]
    );

    return TRUE;
  }

  /**
   * Notifies admin of new payment requiring verification.
   *
   * @param object $transaction
   *   The transaction object.
   *
   * @return bool
   *   TRUE if email sent successfully, FALSE otherwise.
   */
  public function notifyAdminPaymentVerificationNeeded($transaction) {
    $admin_email = \Drupal::config('system.site')->get('mail');
    
    if (!$admin_email) {
      return FALSE;
    }

    $user = $this->entityTypeManager->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager->getStorage('node')->load($transaction->conference_id);

    if (!$user || !$conference) {
      return FALSE;
    }

    $user_name = $user->getDisplayName();
    $user_email = $user->getEmail();
    $conference_title = $conference->getTitle();
    
    $verification_url = Url::fromRoute('avt_conference.transaction_details', [
      'transaction_id' => $transaction->id,
    ], ['absolute' => TRUE])->toString();
    
    $subject = 'New Payment Requires Verification - Transaction #' . $transaction->id;
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #dc3545;">ὑ4 Action Required: Payment Verification</h2>
        <p>A new offline payment has been submitted and requires your verification:</p>
        
        <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #ffc107;">
          <h3 style="margin-top: 0;">Transaction Details</h3>
          <p style="margin: 5px 0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transaction->id) . '</p>
          <p style="margin: 5px 0;"><strong>Conference:</strong> ' . htmlspecialchars($conference_title) . '</p>
          <p style="margin: 5px 0;"><strong>User:</strong> ' . htmlspecialchars($user_name) . ' (' . htmlspecialchars($user_email) . ')</p>
          <p style="margin: 5px 0;"><strong>Amount:</strong> ' . htmlspecialchars($transaction->currency) . ' ' . number_format($transaction->amount, 2) . '</p>
          <p style="margin: 5px 0;"><strong>Submission Date:</strong> ' . date('F j, Y, g:i a', $transaction->created ?? time()) . '</p>
        </div>
        
        <p><a href="' . $verification_url . '" style="display: inline-block; padding: 12px 25px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 15px 0; font-weight: bold;">Review Payment →</a></p>
        
        <p>Please review the payment proof and verify or reject the transaction.</p>
      </div>
    ';

    if (!function_exists('avt_send_email')) {
      $this->loggerFactory->get('avt_conference')->error('avt_send_email function not found.');
      return FALSE;
    }

    $is_local = (strpos(\Drupal::request()->getHost(), 'lndo.site') !== FALSE || 
                 strpos(\Drupal::request()->getHost(), 'localhost') !== FALSE);
    
    if ($is_local) {
      $this->loggerFactory->get('avt_conference')->notice(
        'LOCAL: Admin verification email skipped for @email',
        ['@email' => $admin_email]
      );
      return TRUE;
    }

    avt_send_email($admin_email, $subject, $body);
    $this->loggerFactory->get('avt_conference')->info(
      'Admin verification email sent to @email for transaction @id',
      ['@email' => $admin_email, '@id' => $transaction->id]
    );

    return TRUE;
  }

}
