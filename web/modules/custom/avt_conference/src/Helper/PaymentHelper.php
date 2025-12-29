<?php

namespace Drupal\avt_conference\Helper;

/**
 * Helper class for conference payment functionality.
 *
 * Provides methods for:
 * - Creating payment records from webform submissions
 * - Getting payment records by various criteria
 * - Approving/Rejecting payments
 * - Getting payment statistics
 */
class PaymentHelper {

  /**
   * Payment status constants.
   */
  const STATUS_PENDING = 'pending';
  const STATUS_APPROVED = 'approved';
  const STATUS_REJECTED = 'rejected';
  const STATUS_RESUBMITTED = 'resubmitted';

  /**
   * Create a payment record from webform submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $user_id
   *   The user ID who made the payment.
   * @param int $conference_id
   *   The conference node ID.
   * @param array $data
   *   Payment data array containing:
   *   - amount: Payment amount
   *   - currency: Currency code (default INR)
   *   - payment_method: Method used (online_transfer, upi, cash, etc.)
   *   - transaction_id: Transaction reference number
   *   - payment_proof_fid: File ID of uploaded proof
   *
   * @return int
   *   The created payment record ID.
   */
  public static function createPaymentRecord($submission_id, $user_id, $conference_id, array $data) {
    $database = \Drupal::database();
    $now = time();

    return $database->insert('avt_conference_payment_transactions')
      ->fields([
        'submission_id' => $submission_id,
        'registration_id' => $data['registration_id'] ?? 0,
        'user_id' => $user_id,
        'conference_id' => $conference_id,
        'amount' => $data['amount'] ?? 0,
        'currency' => $data['currency'] ?? 'INR',
        'payment_method' => $data['payment_method'] ?? 'offline',
        'transaction_id' => $data['transaction_id'] ?? '',
        'status' => self::STATUS_PENDING,
        'payment_date' => $data['payment_date'] ?? $now,
        'payment_proof_fid' => $data['payment_proof_fid'] ?? NULL,
        'created' => $now,
        'changed' => $now,
      ])
      ->execute();
  }

  /**
   * Get a payment record by ID.
   *
   * @param int $id
   *   The payment record ID.
   *
   * @return object|null
   *   The payment record or NULL if not found.
   */
  public static function getPayment($id) {
    return \Drupal::database()->select('avt_conference_payment_transactions', 'p')
      ->fields('p')
      ->condition('id', $id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get payment by submission ID.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return object|null
   *   The payment record or NULL if not found.
   */
  public static function getPaymentBySubmission($submission_id) {
    return \Drupal::database()->select('avt_conference_payment_transactions', 'p')
      ->fields('p')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get all payments for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param string|null $status
   *   Optional status filter.
   *
   * @return array
   *   Array of payment records.
   */
  public static function getConferencePayments($conference_id, $status = NULL) {
    $query = \Drupal::database()->select('avt_conference_payment_transactions', 'p')
      ->fields('p')
      ->condition('conference_id', $conference_id);

    if ($status) {
      $query->condition('status', $status);
    }

    $query->orderBy('created', 'DESC');

    return $query->execute()->fetchAll();
  }

  /**
   * Get all payments for a user.
   *
   * @param int $user_id
   *   The user ID.
   * @param int|null $conference_id
   *   Optional conference ID filter.
   *
   * @return array
   *   Array of payment records.
   */
  public static function getUserPayments($user_id, $conference_id = NULL) {
    $query = \Drupal::database()->select('avt_conference_payment_transactions', 'p')
      ->fields('p')
      ->condition('user_id', $user_id);

    if ($conference_id) {
      $query->condition('conference_id', $conference_id);
    }

    $query->orderBy('created', 'DESC');

    return $query->execute()->fetchAll();
  }

  /**
   * Approve a payment.
   *
   * @param int $id
   *   The payment record ID.
   * @param int $admin_uid
   *   The admin user ID who approved.
   * @param string $comments
   *   Optional admin comments.
   * @param int|null $receipt_fid
   *   Optional file ID for money receipt.
   *
   * @return bool
   *   TRUE if successful.
   */
  public static function approvePayment($id, $admin_uid, $comments = '', $receipt_fid = NULL) {
    $database = \Drupal::database();
    $now = time();

    $fields = [
      'status' => self::STATUS_APPROVED,
      'verified_by' => $admin_uid,
      'verification_date' => $now,
      'admin_comments' => $comments,
      'rejection_reason' => NULL,
      'changed' => $now,
    ];

    if ($receipt_fid) {
      $fields['receipt_fid'] = $receipt_fid;
    }

    $updated = $database->update('avt_conference_payment_transactions')
      ->fields($fields)
      ->condition('id', $id)
      ->execute();

    return $updated > 0;
  }

  /**
   * Update money receipt for a payment.
   *
   * @param int $id
   *   The payment record ID.
   * @param int $receipt_fid
   *   File ID for money receipt.
   * @param int $admin_uid
   *   The admin user ID who uploaded.
   *
   * @return bool
   *   TRUE if successful.
   */
  public static function updateReceipt($id, $receipt_fid, $admin_uid) {
    $database = \Drupal::database();
    $now = time();

    $updated = $database->update('avt_conference_payment_transactions')
      ->fields([
        'receipt_fid' => $receipt_fid,
        'changed' => $now,
      ])
      ->condition('id', $id)
      ->execute();

    return $updated > 0;
  }

  /**
   * Reject a payment.
   *
   * @param int $id
   *   The payment record ID.
   * @param int $admin_uid
   *   The admin user ID who rejected.
   * @param string $reason
   *   Rejection reason.
   * @param string $comments
   *   Optional admin comments.
   *
   * @return bool
   *   TRUE if successful.
   */
  public static function rejectPayment($id, $admin_uid, $reason, $comments = '') {
    $database = \Drupal::database();
    $now = time();

    $updated = $database->update('avt_conference_payment_transactions')
      ->fields([
        'status' => self::STATUS_REJECTED,
        'verified_by' => $admin_uid,
        'verification_date' => $now,
        'rejection_reason' => $reason,
        'admin_comments' => $comments,
        'changed' => $now,
      ])
      ->condition('id', $id)
      ->execute();

    return $updated > 0;
  }

  /**
   * Mark payment as resubmitted (user resubmits after rejection).
   *
   * @param int $id
   *   The payment record ID.
   * @param array $data
   *   Updated payment data.
   *
   * @return bool
   *   TRUE if successful.
   */
  public static function resubmitPayment($id, array $data) {
    $database = \Drupal::database();
    $now = time();

    $fields = [
      'status' => self::STATUS_RESUBMITTED,
      'verified_by' => NULL,
      'verification_date' => NULL,
      'changed' => $now,
    ];

    // Update fields if provided
    if (isset($data['amount'])) {
      $fields['amount'] = $data['amount'];
    }
    if (isset($data['payment_method'])) {
      $fields['payment_method'] = $data['payment_method'];
    }
    if (isset($data['transaction_id'])) {
      $fields['transaction_id'] = $data['transaction_id'];
    }
    if (isset($data['payment_proof_fid'])) {
      $fields['payment_proof_fid'] = $data['payment_proof_fid'];
    }
    if (isset($data['payment_date'])) {
      $fields['payment_date'] = $data['payment_date'];
    }

    $updated = $database->update('avt_conference_payment_transactions')
      ->fields($fields)
      ->condition('id', $id)
      ->execute();

    return $updated > 0;
  }

  /**
   * Get payment statistics for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Statistics array with counts and totals.
   */
  public static function getPaymentStats($conference_id) {
    $database = \Drupal::database();

    $stats = [
      'total' => 0,
      'pending' => 0,
      'approved' => 0,
      'rejected' => 0,
      'resubmitted' => 0,
      'total_amount' => 0,
      'approved_amount' => 0,
    ];

    $results = $database->select('avt_conference_payment_transactions', 'p')
      ->fields('p', ['status', 'amount'])
      ->condition('conference_id', $conference_id)
      ->execute()
      ->fetchAll();

    foreach ($results as $row) {
      $stats['total']++;
      $stats['total_amount'] += (float) $row->amount;

      switch ($row->status) {
        case self::STATUS_PENDING:
          $stats['pending']++;
          break;
        case self::STATUS_APPROVED:
          $stats['approved']++;
          $stats['approved_amount'] += (float) $row->amount;
          break;
        case self::STATUS_REJECTED:
          $stats['rejected']++;
          break;
        case self::STATUS_RESUBMITTED:
          $stats['resubmitted']++;
          break;
      }
    }

    return $stats;
  }

  /**
   * Check if user has pending/approved payment for a conference.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Array with 'has_payment', 'status', 'payment' keys.
   */
  public static function checkUserPaymentStatus($user_id, $conference_id) {
    $payment = \Drupal::database()->select('avt_conference_payment_transactions', 'p')
      ->fields('p')
      ->condition('user_id', $user_id)
      ->condition('conference_id', $conference_id)
      ->orderBy('created', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();

    return [
      'has_payment' => !empty($payment),
      'status' => $payment ? $payment->status : NULL,
      'payment' => $payment,
    ];
  }

  /**
   * Get status label for display.
   *
   * @param string $status
   *   The status code.
   *
   * @return string
   *   Human-readable status label.
   */
  public static function getStatusLabel($status) {
    $labels = [
      self::STATUS_PENDING => 'Pending Verification',
      self::STATUS_APPROVED => 'Approved',
      self::STATUS_REJECTED => 'Rejected',
      self::STATUS_RESUBMITTED => 'Resubmitted',
    ];

    return $labels[$status] ?? ucfirst($status);
  }

  /**
   * Get status badge HTML.
   *
   * @param string $status
   *   The status code.
   *
   * @return string
   *   HTML badge markup.
   */
  public static function getStatusBadge($status) {
    $classes = [
      self::STATUS_PENDING => 'bg-warning text-dark',
      self::STATUS_APPROVED => 'bg-success',
      self::STATUS_REJECTED => 'bg-danger',
      self::STATUS_RESUBMITTED => 'bg-info',
    ];

    $icons = [
      self::STATUS_PENDING => '⏳',
      self::STATUS_APPROVED => '✅',
      self::STATUS_REJECTED => '❌',
      self::STATUS_RESUBMITTED => '🔄',
    ];

    $class = $classes[$status] ?? 'bg-secondary';
    $icon = $icons[$status] ?? '';
    $label = self::getStatusLabel($status);

    return '<span class="badge ' . $class . '">' . $icon . ' ' . $label . '</span>';
  }

  /**
   * Delete a payment record.
   *
   * @param int $id
   *   The payment record ID.
   *
   * @return int
   *   Number of deleted records.
   */
  public static function deletePayment($id) {
    return \Drupal::database()->delete('avt_conference_payment_transactions')
      ->condition('id', $id)
      ->execute();
  }

}
