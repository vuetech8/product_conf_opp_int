<?php

declare(strict_types=1);

namespace Drupal\avt_custom_webform\Controller;

use Drupal\avt_custom_webform\Service\CleanupService;
use Drupal\avt_custom_webform\Service\ReferenceService;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for admin dashboard and management interface.
 */
class AdminController extends ControllerBase implements ContainerInjectionInterface {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The form builder.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface
   */
  protected FormBuilderInterface $formBuilder;

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected MessengerInterface $messenger;

  /**
   * The pager manager.
   *
   * @var \Drupal\Core\Pager\PagerManagerInterface
   */
  protected PagerManagerInterface $pagerManager;

  /**
   * The reference service.
   *
   * @var \Drupal\avt_custom_webform\Service\ReferenceService
   */
  protected ReferenceService $referenceService;

  /**
   * The cleanup service.
   *
   * @var \Drupal\avt_custom_webform\Service\CleanupService
   */
  protected CleanupService $cleanupService;

  /**
   * AdminController constructor.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger service.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\Core\Pager\PagerManagerInterface $pager_manager
   *   The pager manager.
   * @param \Drupal\avt_custom_webform\Service\ReferenceService $reference_service
   *   The reference service.
   * @param \Drupal\avt_custom_webform\Service\CleanupService $cleanup_service
   *   The cleanup service.
   */
  public function __construct(
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    FormBuilderInterface $form_builder,
    LoggerChannelInterface $logger,
    MessengerInterface $messenger,
    PagerManagerInterface $pager_manager,
    ReferenceService $reference_service,
    CleanupService $cleanup_service
  ) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->formBuilder = $form_builder;
    $this->logger = $logger;
    $this->messenger = $messenger;
    $this->pagerManager = $pager_manager;
    $this->referenceService = $reference_service;
    $this->cleanupService = $cleanup_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager'),
      $container->get('form_builder'),
      $container->get('logger.channel.avt_custom_webform'),
      $container->get('messenger'),
      $container->get('pager.manager'),
      $container->get('avt_custom_webform.reference'),
      $container->get('avt_custom_webform.cleanup')
    );
  }

  /**
   * Main admin dashboard.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array
   *   The page render array.
   */
  public function dashboard(Request $request): array {
    try {
      // Get dashboard statistics
      $stats = $this->getDashboardStats();
      
      // Get recent submissions with reference data
      $recent_submissions = $this->getRecentSubmissions(10);
      
      // Get cleanup information
      $cleanup_info = $this->cleanupService->getCleanupInfo();
      
      // Build the settings form
      $settings_form = $this->formBuilder->getForm('Drupal\avt_custom_webform\Form\AdminSettingsForm');

      return [
        '#theme' => 'avt_admin_dashboard',
        '#title' => $this->t('Reference Verification Dashboard'),
        '#stats' => $stats,
        '#recent_submissions' => $recent_submissions,
        '#cleanup_info' => $cleanup_info,
        '#settings_form' => $settings_form,
        '#attached' => [
          'library' => [
            'avt_custom_webform/admin',
          ],
        ],
      ];

    }
    catch (\Exception $e) {
      $this->logger->error('Error loading admin dashboard: @error', [
        '@error' => $e->getMessage(),
      ]);

      $this->messenger->addError($this->t('An error occurred while loading the dashboard. Please check the logs.'));

      return [
        '#markup' => $this->t('Dashboard temporarily unavailable.'),
      ];
    }
  }

  /**
   * Submission details page with reference tracking.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array
   *   The page render array.
   */
  public function submissionDetails(int $submission_id, Request $request): array {
    try {
      // Load submission data
      $submission_data = $this->referenceService->getSubmissionData($submission_id);
      
      if (!$submission_data) {
        $this->messenger->addError($this->t('Submission not found.'));
        
        return [
          '#markup' => $this->t('The requested submission could not be found.'),
        ];
      }

      // Get all reference tokens for this submission
      $reference_tokens = $this->getReferenceTokens($submission_id);
      
      // Get all feedback for this submission
      $feedback_data = $this->getSubmissionFeedback($submission_id);
      
      // Get reference status summary
      $reference_summary = $this->getReferenceStatusSummary($submission_id);

      return [
        '#theme' => 'avt_submission_details',
        '#title' => $this->t('Submission Details: @id', ['@id' => $submission_id]),
        '#submission_data' => $submission_data,
        '#reference_tokens' => $reference_tokens,
        '#feedback_data' => $feedback_data,
        '#reference_summary' => $reference_summary,
        '#attached' => [
          'library' => [
            'avt_custom_webform/admin',
          ],
        ],
      ];

    }
    catch (\Exception $e) {
      $this->logger->error('Error loading submission details for @id: @error', [
        '@id' => $submission_id,
        '@error' => $e->getMessage(),
      ]);

      $this->messenger->addError($this->t('An error occurred while loading submission details.'));

      return [
        '#markup' => $this->t('Submission details temporarily unavailable.'),
      ];
    }
  }

  /**
   * Reference verification overview page.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array
   *   The page render array.
   */
  public function referenceOverview(Request $request): array {
    try {
      $page = $request->query->get('page', 0);
      $status_filter = $request->query->get('status', '');
      $webform_filter = $request->query->get('webform', '');
      
      // Build query with filters
      $query = $this->database->select('avt_reference_verification_tokens', 't');
      $query->leftJoin('webform_submission', 'ws', 't.webform_submission_id = ws.sid');
      $query->leftJoin('avt_reference_feedback', 'f', 't.id = f.token_id');
      
      $query->fields('t');
      $query->addField('ws', 'webform_id');
      $query->addField('f', 'verification_status');
      
      // Apply filters
      if ($status_filter) {
        $query->condition('t.status', $status_filter);
      }
      
      if ($webform_filter) {
        $query->condition('ws.webform_id', $webform_filter);
      }
      
      $query->orderBy('t.created_at', 'DESC');
      
      // Limit results (TODO: Add proper pager support later)
      $query->range(0, 25);
      $results = $query->execute()->fetchAll();
      
      // Get available webforms for filter
      $webform_options = $this->getWebformOptions();
      
      return [
        '#theme' => 'avt_reference_overview',
        '#title' => $this->t('Reference Verification Overview'),
        '#results' => $results,
        '#filters' => [
          'status' => $status_filter,
          'webform' => $webform_filter,
        ],
        '#webform_options' => $webform_options,
        '#pager' => ['#type' => 'pager'],
        '#attached' => [
          'library' => [
            'avt_custom_webform/admin',
          ],
        ],
      ];

    }
    catch (\Exception $e) {
      $this->logger->error('Error loading reference overview: @error', [
        '@error' => $e->getMessage(),
      ]);

      $this->messenger->addError($this->t('An error occurred while loading reference data.'));

      return [
        '#markup' => $this->t('Reference overview temporarily unavailable.'),
      ];
    }
  }

  /**
   * Cleanup management page.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array
   *   The page render array.
   */
  public function cleanupManagement(Request $request): array {
    try {
      // Get cleanup information
      $cleanup_info = $this->cleanupService->getCleanupInfo();
      
      // Check if cleanup was just run
      if ($request->query->get('cleanup') === 'run') {
        $results = $this->cleanupService->performCleanup(TRUE);
        
        if (empty($results['errors'])) {
          $this->messenger->addStatus($this->t('Cleanup completed successfully. Processed @tokens tokens, @feedback feedback records, and @orphaned orphaned records in @time seconds.', [
            '@tokens' => $results['expired_tokens'],
            '@feedback' => $results['old_feedback'], 
            '@orphaned' => $results['orphaned_records'],
            '@time' => $results['execution_time'],
          ]));
        }
        else {
          $this->messenger->addError($this->t('Cleanup completed with errors: @errors', [
            '@errors' => implode(', ', $results['errors']),
          ]));
        }
        
        $cleanup_info = $this->cleanupService->getCleanupInfo();
      }

      return [
        '#theme' => 'avt_cleanup_management',
        '#title' => $this->t('Data Cleanup Management'),
        '#cleanup_info' => $cleanup_info,
        '#manual_cleanup_url' => Url::fromRoute('avt_custom_webform.admin.cleanup', ['cleanup' => 'run'])->toString(),
        '#attached' => [
          'library' => [
            'avt_custom_webform/admin',
          ],
        ],
      ];

    }
    catch (\Exception $e) {
      $this->logger->error('Error in cleanup management: @error', [
        '@error' => $e->getMessage(),
      ]);

      $this->messenger->addError($this->t('An error occurred while managing cleanup.'));

      return [
        '#markup' => $this->t('Cleanup management temporarily unavailable.'),
      ];
    }
  }

  /**
   * AJAX endpoint for dashboard statistics.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with statistics.
   */
  public function getDashboardStatsAjax(Request $request): JsonResponse {
    try {
      $stats = $this->getDashboardStats();
      
      return new JsonResponse([
        'success' => TRUE,
        'data' => $stats,
      ]);

    }
    catch (\Exception $e) {
      $this->logger->error('Error getting dashboard stats: @error', [
        '@error' => $e->getMessage(),
      ]);

      return new JsonResponse([
        'success' => FALSE,
        'error' => 'Failed to load statistics',
      ], 500);
    }
  }

  /**
   * AJAX endpoint for resending verification emails.
   *
   * @param int $token_id
   *   The token ID.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with operation result.
   */
  public function resendVerificationAjax(int $token_id, Request $request): JsonResponse {
    try {
      // Get token data
      $token_data = $this->database->select('avt_reference_verification_tokens')
        ->fields('avt_reference_verification_tokens')
        ->condition('id', $token_id)
        ->execute()
        ->fetchAssoc();

      if (!$token_data) {
        return new JsonResponse([
          'success' => FALSE,
          'error' => 'Token not found',
        ], 404);
      }

      // Check if already used
      if ($token_data['status'] === 'used') {
        return new JsonResponse([
          'success' => FALSE,
          'error' => 'Verification already completed',
        ], 400);
      }

      // Resend verification email
      $new_token = $this->referenceService->resendVerificationEmail(
        $token_data['webform_submission_id'],
        $token_data['reference_field'],
        $token_data['reference_email']
      );

      if ($new_token) {
        return new JsonResponse([
          'success' => TRUE,
          'message' => 'Verification email resent successfully',
          'new_token' => $new_token,
        ]);
      }
      else {
        return new JsonResponse([
          'success' => FALSE,
          'error' => 'Failed to resend verification email',
        ], 500);
      }

    }
    catch (\Exception $e) {
      $this->logger->error('Error resending verification: @error', [
        '@error' => $e->getMessage(),
      ]);

      return new JsonResponse([
        'success' => FALSE,
        'error' => 'Internal server error',
      ], 500);
    }
  }

  /**
   * Gets dashboard statistics.
   *
   * @return array
   *   Dashboard statistics.
   */
  protected function getDashboardStats(): array {
    // Total submissions with references
    $total_submissions = $this->database->select('avt_reference_verification_tokens')
      ->distinct()
      ->fields('avt_reference_verification_tokens', ['webform_submission_id'])
      ->countQuery()
      ->execute()
      ->fetchField();

    // Pending verifications
    $pending_verifications = $this->database->select('avt_reference_verification_tokens')
      ->condition('status', 'pending')
      ->countQuery()
      ->execute()
      ->fetchField();

    // Completed verifications
    $completed_verifications = $this->database->select('avt_reference_verification_tokens')
      ->condition('status', 'used')
      ->countQuery()
      ->execute()
      ->fetchField();

    // Expired tokens
    $expired_tokens = $this->database->select('avt_reference_verification_tokens')
      ->condition('expires_at', time(), '<')
      ->condition('status', 'pending')
      ->countQuery()
      ->execute()
      ->fetchField();

    // Total feedback records
    $total_feedback = $this->database->select('avt_reference_feedback')
      ->countQuery()
      ->execute()
      ->fetchField();

    // Verification rate
    $verification_rate = $total_submissions > 0 
      ? round(($completed_verifications / ($pending_verifications + $completed_verifications)) * 100, 1)
      : 0;

    return [
      'total_submissions' => $total_submissions,
      'pending_verifications' => $pending_verifications,
      'completed_verifications' => $completed_verifications,
      'expired_tokens' => $expired_tokens,
      'total_feedback' => $total_feedback,
      'verification_rate' => $verification_rate,
    ];
  }

  /**
   * Gets recent submissions with reference data.
   *
   * @param int $limit
   *   Number of submissions to return.
   *
   * @return array
   *   Recent submissions data.
   */
  protected function getRecentSubmissions(int $limit = 10): array {
    $query = $this->database->select('webform_submission', 'ws');
    $query->join('avt_reference_verification_tokens', 't', 'ws.sid = t.webform_submission_id');
    $query->fields('ws', ['sid', 'webform_id', 'created']);
    $query->addExpression('COUNT(t.id)', 'reference_count');
    $query->addExpression('SUM(CASE WHEN t.status = "used" THEN 1 ELSE 0 END)', 'completed_count');
    $query->groupBy('ws.sid');
    $query->orderBy('ws.created', 'DESC');
    $query->range(0, $limit);

    $results = $query->execute()->fetchAll();

    foreach ($results as &$result) {
      $result->completion_rate = $result->reference_count > 0 
        ? round(($result->completed_count / $result->reference_count) * 100, 1)
        : 0;
    }

    return $results;
  }

  /**
   * Gets reference tokens for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Reference tokens data.
   */
  protected function getReferenceTokens(int $submission_id): array {
    return $this->database->select('avt_reference_verification_tokens')
      ->fields('avt_reference_verification_tokens')
      ->condition('webform_submission_id', $submission_id)
      ->orderBy('created_at', 'DESC')
      ->execute()
      ->fetchAll();
  }

  /**
   * Gets feedback data for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Feedback data.
   */
  protected function getSubmissionFeedback(int $submission_id): array {
    return $this->database->select('avt_reference_feedback')
      ->fields('avt_reference_feedback')
      ->condition('webform_submission_id', $submission_id)
      ->orderBy('created_at', 'DESC')
      ->execute()
      ->fetchAll();
  }

  /**
   * Gets reference status summary for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Reference status summary.
   */
  protected function getReferenceStatusSummary(int $submission_id): array {
    $query = $this->database->select('avt_reference_verification_tokens', 't');
    $query->addExpression('COUNT(*)', 'total_references');
    $query->addExpression('SUM(CASE WHEN status = "used" THEN 1 ELSE 0 END)', 'completed');
    $query->addExpression('SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END)', 'pending');
    $query->addExpression('SUM(CASE WHEN expires_at < :now AND status = "pending" THEN 1 ELSE 0 END)', 'expired', [':now' => time()]);
    $query->condition('webform_submission_id', $submission_id);

    $result = $query->execute()->fetchAssoc();
    
    $result['completion_rate'] = $result['total_references'] > 0 
      ? round(($result['completed'] / $result['total_references']) * 100, 1)
      : 0;

    return $result;
  }

  /**
   * Gets available webform options for filters.
   *
   * @return array
   *   Webform options.
   */
  protected function getWebformOptions(): array {
    $webform_storage = $this->entityTypeManager->getStorage('webform');
    $webforms = $webform_storage->loadMultiple();
    
    $options = [];
    foreach ($webforms as $webform) {
      $options[$webform->id()] = $webform->label();
    }
    
    return $options;
  }

}