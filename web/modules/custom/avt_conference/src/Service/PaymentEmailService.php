<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Service for sending payment-related email notifications.
 */
class PaymentEmailService {

  use StringTranslationTrait;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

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
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    MailManagerInterface $mail_manager,
    LanguageManagerInterface $language_manager,
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->mailManager = $mail_manager;
    $this->languageManager = $language_manager;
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

    $params = [
      'transaction' => $transaction,
      'user' => $user,
      'conference' => $conference,
      'subject' => $this->t('Payment Confirmation - @conference', [
        '@conference' => $conference->getTitle(),
      ]),
    ];

    $langcode = $user->getPreferredLangcode();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'payment_confirmation',
      $user->getEmail(),
      $langcode,
      $params,
      NULL,
      TRUE
    );

    if ($result['result']) {
      $this->loggerFactory->get('avt_conference')->info(
        'Payment confirmation email sent to @email for transaction @id',
        ['@email' => $user->getEmail(), '@id' => $transaction->id]
      );
    }

    return $result['result'];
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

    $params = [
      'transaction' => $transaction,
      'user' => $user,
      'conference' => $conference,
      'subject' => $this->t('Payment Received - Pending Verification - @conference', [
        '@conference' => $conference->getTitle(),
      ]),
    ];

    $langcode = $user->getPreferredLangcode();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'payment_pending_verification',
      $user->getEmail(),
      $langcode,
      $params,
      NULL,
      TRUE
    );

    return $result['result'];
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

    $params = [
      'transaction' => $transaction,
      'user' => $user,
      'conference' => $conference,
      'subject' => $this->t('Payment Verified - @conference', [
        '@conference' => $conference->getTitle(),
      ]),
    ];

    $langcode = $user->getPreferredLangcode();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'payment_verified',
      $user->getEmail(),
      $langcode,
      $params,
      NULL,
      TRUE
    );

    return $result['result'];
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

    $params = [
      'transaction' => $transaction,
      'user' => $user,
      'conference' => $conference,
      'subject' => $this->t('Payment Failed - @conference', [
        '@conference' => $conference->getTitle(),
      ]),
    ];

    $langcode = $user->getPreferredLangcode();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'payment_failed',
      $user->getEmail(),
      $langcode,
      $params,
      NULL,
      TRUE
    );

    return $result['result'];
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

    $payment_url = Url::fromRoute('avt_conference.payment_page', [
      'conference' => $conference_id,
      'submission_id' => $registration_id,
    ], ['absolute' => TRUE])->toString();

    $params = [
      'registration_id' => $registration_id,
      'user' => $user,
      'conference' => $conference,
      'payment_url' => $payment_url,
      'subject' => $this->t('Payment Reminder - @conference', [
        '@conference' => $conference->getTitle(),
      ]),
    ];

    $langcode = $user->getPreferredLangcode();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'payment_reminder',
      $user->getEmail(),
      $langcode,
      $params,
      NULL,
      TRUE
    );

    return $result['result'];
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

    $params = [
      'transaction' => $transaction,
      'user' => $user,
      'conference' => $conference,
      'subject' => $this->t('Payment Receipt - @conference', [
        '@conference' => $conference->getTitle(),
      ]),
    ];

    $langcode = $user->getPreferredLangcode();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'payment_receipt',
      $user->getEmail(),
      $langcode,
      $params,
      NULL,
      TRUE
    );

    return $result['result'];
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

    $verification_url = Url::fromRoute('avt_conference.transaction_details', [
      'transaction_id' => $transaction->id,
    ], ['absolute' => TRUE])->toString();

    $params = [
      'transaction' => $transaction,
      'user' => $user,
      'conference' => $conference,
      'verification_url' => $verification_url,
      'subject' => $this->t('New Payment Requires Verification - Transaction #@id', [
        '@id' => $transaction->id,
      ]),
    ];

    $langcode = $this->languageManager->getDefaultLanguage()->getId();
    
    $result = $this->mailManager->mail(
      'avt_conference',
      'admin_verification_needed',
      $admin_email,
      $langcode,
      $params,
      NULL,
      TRUE
    );

    return $result['result'];
  }

}
