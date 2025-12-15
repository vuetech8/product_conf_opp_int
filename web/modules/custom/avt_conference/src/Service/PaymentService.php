<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Service for handling payment transactions.
 */
class PaymentService {

  use StringTranslationTrait;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * Constructs a PaymentService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   */
  public function __construct(
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    AccountProxyInterface $current_user,
    LoggerChannelFactoryInterface $logger_factory,
    MessengerInterface $messenger
  ) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
    $this->loggerFactory = $logger_factory;
    $this->messenger = $messenger;
  }

  /**
   * Creates a payment transaction record.
   *
   * @param array $data
   *   Transaction data including:
   *   - registration_id: Webform submission ID
   *   - user_id: User ID
   *   - conference_id: Conference node ID
   *   - amount: Amount to charge
   *   - currency: Currency code
   *   - payment_method: Gateway type
   *
   * @return int|false
   *   The transaction ID or FALSE on failure.
   */
  public function createTransaction(array $data) {
    try {
      $fields = [
        'registration_id' => $data['registration_id'] ?? NULL,
        'user_id' => $data['user_id'] ?? $this->currentUser->id(),
        'conference_id' => $data['conference_id'] ?? NULL,
        'amount' => $data['amount'] ?? 0,
        'currency' => $data['currency'] ?? 'INR',
        'payment_method' => $data['payment_method'] ?? 'offline',
        'status' => $data['status'] ?? 'pending',
        'created' => \Drupal::time()->getRequestTime(),
        'changed' => \Drupal::time()->getRequestTime(),
      ];

      if (!empty($data['transaction_id'])) {
        $fields['transaction_id'] = $data['transaction_id'];
      }

      $id = $this->database->insert('avt_conference_payment_transactions')
        ->fields($fields)
        ->execute();

      $this->loggerFactory->get('avt_conference')->notice('Payment transaction @id created for user @user', [
        '@id' => $id,
        '@user' => $fields['user_id'],
      ]);

      return $id;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_conference')->error('Error creating payment transaction: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Updates a payment transaction.
   *
   * @param int $id
   *   The transaction ID.
   * @param array $data
   *   Data to update.
   *
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public function updateTransaction($id, array $data) {
    try {
      $data['changed'] = \Drupal::time()->getRequestTime();

      $this->database->update('avt_conference_payment_transactions')
        ->fields($data)
        ->condition('id', $id)
        ->execute();

      $this->loggerFactory->get('avt_conference')->notice('Payment transaction @id updated', [
        '@id' => $id,
      ]);

      return TRUE;
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_conference')->error('Error updating payment transaction @id: @message', [
        '@id' => $id,
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Gets a payment transaction by ID.
   *
   * @param int $id
   *   The transaction ID.
   *
   * @return object|false
   *   The transaction object or FALSE if not found.
   */
  public function getTransaction($id) {
    return $this->database->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt')
      ->condition('id', $id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Gets a payment transaction by registration ID.
   *
   * @param int $registration_id
   *   The webform submission ID.
   *
   * @return object|false
   *   The transaction object or FALSE if not found.
   */
  public function getTransactionByRegistration($registration_id) {
    return $this->database->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt')
      ->condition('registration_id', $registration_id)
      ->orderBy('created', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Gets transactions for a user.
   *
   * @param int $user_id
   *   The user ID.
   * @param string $status
   *   Optional status filter.
   *
   * @return array
   *   Array of transaction objects.
   */
  public function getUserTransactions($user_id, $status = NULL) {
    $query = $this->database->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt')
      ->condition('user_id', $user_id)
      ->orderBy('created', 'DESC');

    if ($status) {
      $query->condition('status', $status);
    }

    return $query->execute()->fetchAll();
  }

  /**
   * Gets transactions for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param string $status
   *   Optional status filter.
   *
   * @return array
   *   Array of transaction objects.
   */
  public function getConferenceTransactions($conference_id, $status = NULL) {
    $query = $this->database->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt')
      ->condition('conference_id', $conference_id)
      ->orderBy('created', 'DESC');

    if ($status) {
      $query->condition('status', $status);
    }

    return $query->execute()->fetchAll();
  }

  /**
   * Processes a Razorpay payment.
   *
   * @param array $payment_data
   *   Payment data from Razorpay.
   * @param object $gateway_config
   *   Gateway configuration.
   *
   * @return array
   *   Result with status and message.
   */
  public function processRazorpayPayment(array $payment_data, $gateway_config) {
    // TODO: Implement Razorpay payment processing
    // This will require the Razorpay PHP SDK
    return [
      'status' => 'pending',
      'message' => $this->t('Razorpay integration pending implementation'),
    ];
  }

  /**
   * Processes a PayPal payment.
   *
   * @param array $payment_data
   *   Payment data from PayPal.
   * @param object $gateway_config
   *   Gateway configuration.
   *
   * @return array
   *   Result with status and message.
   */
  public function processPayPalPayment(array $payment_data, $gateway_config) {
    // TODO: Implement PayPal payment processing
    // This will require the PayPal PHP SDK
    return [
      'status' => 'pending',
      'message' => $this->t('PayPal integration pending implementation'),
    ];
  }

  /**
   * Processes a Stripe payment.
   *
   * @param array $payment_data
   *   Payment data from Stripe.
   * @param object $gateway_config
   *   Gateway configuration.
   *
   * @return array
   *   Result with status and message.
   */
  public function processStripePayment(array $payment_data, $gateway_config) {
    // TODO: Implement Stripe payment processing
    // This will require the Stripe PHP SDK
    return [
      'status' => 'pending',
      'message' => $this->t('Stripe integration pending implementation'),
    ];
  }

  /**
   * Verifies offline payment proof.
   *
   * @param int $transaction_id
   *   The transaction ID.
   * @param int $verifier_id
   *   The ID of the user verifying the payment.
   * @param bool $approved
   *   Whether the payment is approved.
   *
   * @return bool
   *   TRUE on success.
   */
  public function verifyOfflinePayment($transaction_id, $verifier_id, $approved = TRUE) {
    $status = $approved ? 'success' : 'failed';
    
    return $this->updateTransaction($transaction_id, [
      'status' => $status,
      'verified_by' => $verifier_id,
      'verification_date' => \Drupal::time()->getRequestTime(),
    ]);
  }

  /**
   * Gets payment statistics for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Statistics array.
   */
  public function getPaymentStatistics($conference_id) {
    $query = $this->database->select('avt_conference_payment_transactions', 'pt')
      ->condition('conference_id', $conference_id);

    $query->addExpression('COUNT(*)', 'total_transactions');
    $query->addExpression('SUM(CASE WHEN status = :status_success THEN amount ELSE 0 END)', 'total_revenue', [':status_success' => 'success']);
    $query->addExpression('SUM(CASE WHEN status = :status_pending THEN 1 ELSE 0 END)', 'pending_count', [':status_pending' => 'pending']);
    $query->addExpression('SUM(CASE WHEN status = :status_failed THEN 1 ELSE 0 END)', 'failed_count', [':status_failed' => 'failed']);

    $result = $query->execute()->fetchAssoc();

    return [
      'total_transactions' => (int) $result['total_transactions'],
      'total_revenue' => (float) $result['total_revenue'],
      'pending_count' => (int) $result['pending_count'],
      'failed_count' => (int) $result['failed_count'],
      'success_count' => (int) $result['total_transactions'] - (int) $result['pending_count'] - (int) $result['failed_count'],
    ];
  }

  /**
   * Generates a payment receipt.
   *
   * @param int $transaction_id
   *   The transaction ID.
   *
   * @return array
   *   Renderable array for the receipt.
   */
  public function generateReceipt($transaction_id) {
    $transaction = $this->getTransaction($transaction_id);
    
    if (!$transaction) {
      return [];
    }

    return [
      '#theme' => 'payment_receipt',
      '#transaction' => $transaction,
      '#cache' => [
        'tags' => ['payment_transaction:' . $transaction_id],
      ],
    ];
  }

}
