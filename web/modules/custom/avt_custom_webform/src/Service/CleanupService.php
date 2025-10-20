<?php

declare(strict_types=1);

namespace Drupal\avt_custom_webform\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\State\StateInterface;

/**
 * Service for cleaning up expired data and maintaining database health.
 */
class CleanupService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected LoggerChannelFactoryInterface $loggerFactory;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected StateInterface $state;

  /**
   * CleanupService constructor.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(
    Connection $database,
    LoggerChannelFactoryInterface $logger_factory,
    ConfigFactoryInterface $config_factory,
    StateInterface $state
  ) {
    $this->database = $database;
    $this->loggerFactory = $logger_factory;
    $this->configFactory = $config_factory;
    $this->state = $state;
  }

  /**
   * Get the logger channel.
   *
   * @return \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected function logger() {
    return $this->loggerFactory->get('avt_custom_webform');
  }

  /**
   * Performs complete cleanup of expired data.
   *
   * @param bool $force
   *   Whether to force cleanup regardless of timing constraints.
   *
   * @return array
   *   Cleanup statistics.
   */
  public function performCleanup(bool $force = FALSE): array {
    $start_time = microtime(TRUE);
    $stats = [
      'expired_tokens' => 0,
      'old_feedback' => 0,
      'orphaned_records' => 0,
      'execution_time' => 0,
      'errors' => [],
    ];

    try {
      // Check if cleanup is needed based on configuration
      if (!$force && !$this->shouldRunCleanup()) {
        $this->logger()->info('Cleanup skipped - not due yet');
        return $stats;
      }

      $this->logger()->info('Starting automated cleanup process');

      // Clean expired tokens
      $stats['expired_tokens'] = $this->cleanExpiredTokens();

      // Clean old feedback records
      $stats['old_feedback'] = $this->cleanOldFeedback();

      // Clean orphaned records
      $stats['orphaned_records'] = $this->cleanOrphanedRecords();

      // Update last cleanup time
      $this->state->set('avt_webform_last_cleanup', time());

      $stats['execution_time'] = round(microtime(TRUE) - $start_time, 2);

      $this->logger()->info('Cleanup completed successfully', [
        'stats' => $stats,
      ]);

    }
    catch (\Exception $e) {
      $stats['errors'][] = $e->getMessage();
      $this->logger()->error('Cleanup failed: @error', [
        '@error' => $e->getMessage(),
      ]);
    }

    return $stats;
  }

  /**
   * Cleans expired verification tokens.
   *
   * @return int
   *   Number of tokens cleaned.
   */
  public function cleanExpiredTokens(): int {
    try {
      $config = $this->configFactory->get('avt_custom_webform.settings');
      $expiry_days = $config->get('token_expiry_days') ?? 7;
      $expiry_timestamp = time() - ($expiry_days * 24 * 60 * 60);

      $query = $this->database->delete('avt_reference_verification_tokens')
        ->condition('expires_timestamp', $expiry_timestamp, '<');

      $deleted = $query->execute();

      if ($deleted > 0) {
        $this->logger()->info('Cleaned @count expired tokens', [
          '@count' => $deleted,
        ]);
      }

      return $deleted;
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to clean expired tokens: @error', [
        '@error' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Cleans old feedback records.
   *
   * @return int
   *   Number of feedback records cleaned.
   */
  public function cleanOldFeedback(): int {
    try {
      $config = $this->configFactory->get('avt_custom_webform.settings');
      $retention_days = $config->get('feedback_retention_days') ?? 365;
      $cutoff_timestamp = time() - ($retention_days * 24 * 60 * 60);

      $query = $this->database->delete('avt_reference_feedback')
        ->condition('submitted_timestamp', $cutoff_timestamp, '<');

      $deleted = $query->execute();

      if ($deleted > 0) {
        $this->logger()->info('Cleaned @count old feedback records', [
          '@count' => $deleted,
        ]);
      }

      return $deleted;
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to clean old feedback: @error', [
        '@error' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Cleans orphaned records that reference non-existent submissions.
   *
   * @return int
   *   Number of orphaned records cleaned.
   */
  public function cleanOrphanedRecords(): int {
    $total_cleaned = 0;

    try {
      // Clean orphaned tokens
      $query = $this->database->select('avt_reference_verification_tokens', 't');
      $query->fields('t', ['id']);
      $query->leftJoin('webform_submission', 'ws', 't.submission_id = ws.sid');
      $query->isNull('ws.sid');
      $orphaned_tokens = $query->execute()->fetchCol();

      if (!empty($orphaned_tokens)) {
        $deleted_tokens = $this->database->delete('avt_reference_verification_tokens')
          ->condition('id', $orphaned_tokens, 'IN')
          ->execute();

        $total_cleaned += $deleted_tokens;

        $this->logger()->info('Cleaned @count orphaned tokens', [
          '@count' => $deleted_tokens,
        ]);
      }

      // Clean orphaned feedback
      $query = $this->database->select('avt_reference_feedback', 'f');
      $query->fields('f', ['id']);
      $query->leftJoin('avt_reference_verification_tokens', 't', 'f.token_id = t.id');
      $query->leftJoin('webform_submission', 'ws', 't.submission_id = ws.sid');
      $query->isNull('ws.sid');
      $orphaned_feedback = $query->execute()->fetchCol();

      if (!empty($orphaned_feedback)) {
        $deleted_feedback = $this->database->delete('avt_reference_feedback')
          ->condition('id', $orphaned_feedback, 'IN')
          ->execute();

        $total_cleaned += $deleted_feedback;

        $this->logger()->info('Cleaned @count orphaned feedback records', [
          '@count' => $deleted_feedback,
        ]);
      }

      return $total_cleaned;
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to clean orphaned records: @error', [
        '@error' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Determines if cleanup should run based on configuration and timing.
   *
   * @return bool
   *   TRUE if cleanup should run.
   */
  protected function shouldRunCleanup(): bool {
    $config = $this->configFactory->get('avt_custom_webform.settings');
    $cleanup_interval = $config->get('cleanup_interval_hours') ?? 24;
    $last_cleanup = $this->state->get('avt_webform_last_cleanup', 0);

    $next_cleanup = $last_cleanup + ($cleanup_interval * 60 * 60);
    return time() >= $next_cleanup;
  }

  /**
   * Gets cleanup statistics and configuration.
   *
   * @return array
   *   Cleanup information.
   */
  public function getCleanupInfo(): array {
    $config = $this->configFactory->get('avt_custom_webform.settings');
    $last_cleanup = $this->state->get('avt_webform_last_cleanup', 0);

    return [
      'last_cleanup' => $last_cleanup,
      'next_cleanup' => $last_cleanup + (($config->get('cleanup_interval_hours') ?? 24) * 60 * 60),
      'token_expiry_days' => $config->get('token_expiry_days') ?? 7,
      'feedback_retention_days' => $config->get('feedback_retention_days') ?? 365,
      'cleanup_interval_hours' => $config->get('cleanup_interval_hours') ?? 24,
      'pending_cleanup' => [
        'expired_tokens' => $this->countExpiredTokens(),
        'old_feedback' => $this->countOldFeedback(),
        'orphaned_records' => $this->countOrphanedRecords(),
      ],
    ];
  }

  /**
   * Counts expired tokens awaiting cleanup.
   *
   * @return int
   *   Number of expired tokens.
   */
  protected function countExpiredTokens(): int {
    try {
      $config = $this->configFactory->get('avt_custom_webform.settings');
      $expiry_days = $config->get('token_expiry_days') ?? 7;
      $expiry_timestamp = time() - ($expiry_days * 24 * 60 * 60);

      return (int) $this->database->select('avt_reference_verification_tokens')
        ->condition('expires_timestamp', $expiry_timestamp, '<')
        ->countQuery()
        ->execute()
        ->fetchField();
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to count expired tokens: @error', [
        '@error' => $e->getMessage(),
      ]);
      return 0;
    }
  }

  /**
   * Counts old feedback records awaiting cleanup.
   *
   * @return int
   *   Number of old feedback records.
   */
  protected function countOldFeedback(): int {
    try {
      $config = $this->configFactory->get('avt_custom_webform.settings');
      $retention_days = $config->get('feedback_retention_days') ?? 365;
      $cutoff_timestamp = time() - ($retention_days * 24 * 60 * 60);

      return (int) $this->database->select('avt_reference_feedback')
        ->condition('submitted_timestamp', $cutoff_timestamp, '<')
        ->countQuery()
        ->execute()
        ->fetchField();
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to count old feedback: @error', [
        '@error' => $e->getMessage(),
      ]);
      return 0;
    }
  }

  /**
   * Counts orphaned records awaiting cleanup.
   *
   * @return int
   *   Number of orphaned records.
   */
  protected function countOrphanedRecords(): int {
    try {
      // Count orphaned tokens
      $query1 = $this->database->select('avt_reference_verification_tokens', 't');
      $query1->leftJoin('webform_submission', 'ws', 't.submission_id = ws.sid');
      $query1->isNull('ws.sid');
      $orphaned_tokens = (int) $query1->countQuery()->execute()->fetchField();

      // Count orphaned feedback
      $query2 = $this->database->select('avt_reference_feedback', 'f');
      $query2->leftJoin('avt_reference_verification_tokens', 't2', 'f.token_id = t2.id');
      $query2->leftJoin('webform_submission', 'ws', 't2.submission_id = ws.sid');
      $query2->isNull('ws.sid');
      $orphaned_feedback = (int) $query2->countQuery()->execute()->fetchField();

      return $orphaned_tokens + $orphaned_feedback;
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to count orphaned records: @error', [
        '@error' => $e->getMessage(),
      ]);
      return 0;
    }
  }

  /**
   * Archives old data instead of deleting it.
   *
   * @param int $submission_id
   *   The webform submission ID to archive.
   *
   * @return bool
   *   TRUE if archiving was successful.
   */
  public function archiveSubmissionData(int $submission_id): bool {
    try {
      $transaction = $this->database->startTransaction();

      // Get all related data
      $tokens = $this->database->select('avt_reference_verification_tokens')
        ->fields('avt_reference_verification_tokens')
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchAll(\PDO::FETCH_ASSOC);

      $feedback = $this->database->select('avt_reference_feedback')
        ->fields('avt_reference_feedback')
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchAll(\PDO::FETCH_ASSOC);

      // Create archive entry
      $archive_data = [
        'submission_id' => $submission_id,
        'tokens' => $tokens,
        'feedback' => $feedback,
        'archived_at' => time(),
      ];

      $this->database->insert('avt_reference_archive')
        ->fields([
          'submission_id' => $submission_id,
          'archive_data' => json_encode($archive_data),
          'archived_at' => time(),
        ])
        ->execute();

      // Remove original records
      $this->database->delete('avt_reference_verification_tokens')
        ->condition('submission_id', $submission_id)
        ->execute();

      $this->database->delete('avt_reference_feedback')
        ->condition('submission_id', $submission_id)
        ->execute();

      $this->logger()->info('Archived data for submission @id', [
        '@id' => $submission_id,
      ]);

      return TRUE;
    }
    catch (\Exception $e) {
      if (isset($transaction)) {
        $transaction->rollBack();
      }

      $this->logger()->error('Failed to archive submission @id: @error', [
        '@id' => $submission_id,
        '@error' => $e->getMessage(),
      ]);

      return FALSE;
    }
  }

  /**
   * Optimizes database tables for better performance.
   *
   * @return array
   *   Optimization results.
   */
  public function optimizeTables(): array {
    $results = [];

    try {
      $tables = [
        'avt_reference_verification_tokens',
        'avt_reference_feedback',
        'avt_webform_reference_config',
      ];

      foreach ($tables as $table) {
        // Analyze table statistics
        $this->database->query("ANALYZE TABLE {{$table}}");
        
        // Optimize table
        $this->database->query("OPTIMIZE TABLE {{$table}}");
        
        $results[$table] = 'optimized';
      }

      $this->logger()->info('Database tables optimized successfully');
    }
    catch (\Exception $e) {
      $this->logger()->error('Failed to optimize tables: @error', [
        '@error' => $e->getMessage(),
      ]);
      $results['error'] = $e->getMessage();
    }

    return $results;
  }

}