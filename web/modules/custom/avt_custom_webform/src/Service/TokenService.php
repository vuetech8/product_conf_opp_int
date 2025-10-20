<?php

namespace Drupal\avt_custom_webform\Service;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;

/**
 * Service for managing verification tokens.
 */
class TokenService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * Constructs a TokenService object.
   */
  public function __construct(Connection $database, ConfigFactoryInterface $config_factory, TimeInterface $time) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->time = $time;
  }

  /**
   * Generate a unique verification token.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $reference_email
   *   The reference email address.
   * @param string $reference_name
   *   The reference name.
   * @param int $reference_index
   *   The reference index (1, 2, 3, etc.).
   * @param string $webform_id
   *   The webform machine name.
   * @param int $expiry_days
   *   Number of days until token expires.
   *
   * @return string
   *   The generated token.
   */
  public function generateToken($submission_id, $reference_email, $reference_name, $reference_index, $webform_id, $expiry_days = 30) {
    // Generate a cryptographically secure token
    $random_bytes = random_bytes(32);
    $timestamp = $this->time->getCurrentTime();
    $token_data = $submission_id . $reference_email . $reference_index . $timestamp;
    $token = 'ref_' . $submission_id . '_' . $reference_index . '_' . hash('sha256', $random_bytes . $token_data);

    // Calculate expiry timestamp
    $expires_timestamp = $timestamp + ($expiry_days * 24 * 60 * 60);

    // Store token in database
    $this->database->insert('avt_reference_verification_tokens')
      ->fields([
        'webform_id' => $webform_id,
        'submission_id' => $submission_id,
        'reference_index' => $reference_index,
        'reference_email' => $reference_email,
        'reference_name' => $reference_name,
        'verification_token' => $token,
        'status' => 'pending',
        'created_timestamp' => $timestamp,
        'expires_timestamp' => $expires_timestamp,
        'reminder_count' => 0,
      ])
      ->execute();

    return $token;
  }

  /**
   * Validate a verification token.
   *
   * @param string $token
   *   The token to validate.
   *
   * @return array|false
   *   Token data if valid, FALSE if invalid or expired.
   */
  public function validateToken($token) {
    $query = $this->database->select('avt_reference_verification_tokens', 't')
      ->fields('t')
      ->condition('verification_token', $token)
      ->execute();

    $token_data = $query->fetchAssoc();

    if (!$token_data) {
      return FALSE;
    }

    // Check if token is expired
    $current_time = $this->time->getCurrentTime();
    if ($token_data['expires_timestamp'] < $current_time) {
      // Mark as expired
      $this->updateTokenStatus($token, 'expired');
      return FALSE;
    }

    // Check if already used
    if ($token_data['status'] === 'completed') {
      return FALSE;
    }

    return $token_data;
  }

  /**
   * Get token data without validation.
   *
   * @param string $token
   *   The token.
   *
   * @return array|false
   *   Token data or FALSE if not found.
   */
  public function getTokenData($token) {
    $query = $this->database->select('avt_reference_verification_tokens', 't')
      ->fields('t')
      ->condition('verification_token', $token)
      ->execute();

    return $query->fetchAssoc();
  }

  /**
   * Mark token as used/completed.
   *
   * @param string $token
   *   The token to mark as used.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function markTokenAsUsed($token) {
    return $this->updateTokenStatus($token, 'completed');
  }

  /**
   * Update token status.
   *
   * @param string $token
   *   The token.
   * @param string $status
   *   The new status.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function updateTokenStatus($token, $status) {
    $fields = ['status' => $status];
    
    if ($status === 'completed') {
      $fields['completed_timestamp'] = $this->time->getCurrentTime();
    }

    $updated = $this->database->update('avt_reference_verification_tokens')
      ->fields($fields)
      ->condition('verification_token', $token)
      ->execute();

    return $updated > 0;
  }

  /**
   * Update email sent timestamp.
   *
   * @param string $token
   *   The token.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function markEmailSent($token) {
    $updated = $this->database->update('avt_reference_verification_tokens')
      ->fields(['email_sent_timestamp' => $this->time->getCurrentTime()])
      ->condition('verification_token', $token)
      ->execute();

    return $updated > 0;
  }

  /**
   * Increment reminder count.
   *
   * @param string $token
   *   The token.
   *
   * @return bool
   *   TRUE if successful, FALSE otherwise.
   */
  public function incrementReminderCount($token) {
    // Get current reminder count
    $current_count = $this->database->select('avt_reference_verification_tokens', 't')
      ->fields('t', ['reminder_count'])
      ->condition('verification_token', $token)
      ->execute()
      ->fetchField();

    if ($current_count !== FALSE) {
      $updated = $this->database->update('avt_reference_verification_tokens')
        ->fields(['reminder_count' => $current_count + 1])
        ->condition('verification_token', $token)
        ->execute();

      return $updated > 0;
    }

    return FALSE;
  }

  /**
   * Get tokens for a specific submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Array of token data.
   */
  public function getTokensForSubmission($submission_id) {
    $query = $this->database->select('avt_reference_verification_tokens', 't')
      ->fields('t')
      ->condition('submission_id', $submission_id)
      ->orderBy('reference_index', 'ASC')
      ->execute();

    return $query->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Get tokens that need reminder emails.
   *
   * @param int $reminder_days
   *   Number of days after which to send reminder.
   * @param int $max_reminders
   *   Maximum number of reminders to send.
   *
   * @return array
   *   Array of token data for reminder emails.
   */
  public function getTokensNeedingReminder($reminder_days = 7, $max_reminders = 2) {
    $current_time = $this->time->getCurrentTime();
    $reminder_threshold = $current_time - ($reminder_days * 24 * 60 * 60);

    $query = $this->database->select('avt_reference_verification_tokens', 't')
      ->fields('t')
      ->condition('status', 'pending')
      ->condition('email_sent_timestamp', $reminder_threshold, '<')
      ->condition('reminder_count', $max_reminders, '<')
      ->condition('expires_timestamp', $current_time, '>')
      ->execute();

    return $query->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Clean up expired tokens.
   *
   * @return int
   *   Number of tokens cleaned up.
   */
  public function cleanupExpiredTokens() {
    $current_time = $this->time->getCurrentTime();

    // Mark expired tokens
    $updated = $this->database->update('avt_reference_verification_tokens')
      ->fields(['status' => 'expired'])
      ->condition('expires_timestamp', $current_time, '<')
      ->condition('status', 'pending')
      ->execute();

    return $updated;
  }

  /**
   * Get token statistics for a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Statistics array.
   */
  public function getTokenStatistics($webform_id = NULL) {
    $query = $this->database->select('avt_reference_verification_tokens', 't');
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression('COUNT(CASE WHEN status = :pending THEN 1 END)', 'pending', [':pending' => 'pending']);
    $query->addExpression('COUNT(CASE WHEN status = :completed THEN 1 END)', 'completed', [':completed' => 'completed']);
    $query->addExpression('COUNT(CASE WHEN status = :expired THEN 1 END)', 'expired', [':expired' => 'expired']);

    if ($webform_id) {
      $query->condition('webform_id', $webform_id);
    }

    $result = $query->execute()->fetchAssoc();

    // Calculate completion rate
    $result['completion_rate'] = $result['total'] > 0 ? 
      round(($result['completed'] / $result['total']) * 100, 2) : 0;

    return $result;
  }

  /**
   * Delete tokens for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return int
   *   Number of tokens deleted.
   */
  public function deleteTokensForSubmission($submission_id) {
    // First delete related feedback
    $token_ids = $this->database->select('avt_reference_verification_tokens', 't')
      ->fields('t', ['id'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchCol();

    if (!empty($token_ids)) {
      $this->database->delete('avt_reference_feedback')
        ->condition('token_id', $token_ids, 'IN')
        ->execute();
    }

    // Then delete tokens
    $deleted = $this->database->delete('avt_reference_verification_tokens')
      ->condition('submission_id', $submission_id)
      ->execute();

    return $deleted;
  }

  /**
   * Check if a token exists for a specific reference.
   *
   * @param int $submission_id
   *   The submission ID.
   * @param int $reference_index
   *   The reference index.
   *
   * @return bool
   *   TRUE if token exists, FALSE otherwise.
   */
  public function tokenExistsForReference($submission_id, $reference_index) {
    $count = $this->database->select('avt_reference_verification_tokens', 't')
      ->condition('submission_id', $submission_id)
      ->condition('reference_index', $reference_index)
      ->countQuery()
      ->execute()
      ->fetchField();

    return $count > 0;
  }

  /**
   * Get pending tokens count for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return int
   *   Number of pending tokens.
   */
  public function getPendingTokensCount($submission_id) {
    $count = $this->database->select('avt_reference_verification_tokens', 't')
      ->condition('submission_id', $submission_id)
      ->condition('status', 'pending')
      ->countQuery()
      ->execute()
      ->fetchField();

    return (int) $count;
  }

  /**
   * Get completed tokens count for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return int
   *   Number of completed tokens.
   */
  public function getCompletedTokensCount($submission_id) {
    $count = $this->database->select('avt_reference_verification_tokens', 't')
      ->condition('submission_id', $submission_id)
      ->condition('status', 'completed')
      ->countQuery()
      ->execute()
      ->fetchField();

    return (int) $count;
  }

}