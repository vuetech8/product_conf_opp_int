<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\avt_internship\Service\OfferManagementService;
use Drupal\avt_internship\Service\DocumentGenerationService;
use Drupal\file\Entity\File;

/**
 * Controller for student-facing offer acceptance/rejection actions.
 */
class OfferAcceptanceController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The offer management service.
   *
   * @var \Drupal\avt_internship\Service\OfferManagementService
   */
  protected $offerManagement;

  /**
   * The document generation service.
   *
   * @var \Drupal\avt_internship\Service\DocumentGenerationService
   */
  protected $documentGeneration;

  /**
   * Constructs an OfferAcceptanceController object.
   */
  public function __construct(Connection $database, OfferManagementService $offer_management, DocumentGenerationService $document_generation) {
    $this->database = $database;
    $this->offerManagement = $offer_management;
    $this->documentGeneration = $document_generation;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('avt_internship.offer_management'),
      $container->get('avt_internship.document_generation')
    );
  }

  /**
   * Display offer acceptance page.
   */
  public function offerAcceptancePage($token) {
    // Validate token
    $validation = $this->offerManagement->validateOfferToken($token);

    if (!$validation['valid']) {
      // Show error page
      $build = [
        '#theme' => 'offer_error',
        '#error' => $validation['error'],
        '#status' => $validation['status'] ?? NULL,
        '#expired_at' => $validation['expired_at'] ?? NULL,
      ];
      return $build;
    }

    $tracking = $validation['tracking'];
    $submission = WebformSubmission::load($tracking->submission_id);
    
    if (!$submission) {
      return [
        '#markup' => $this->t('Submission not found.'),
      ];
    }

    $data = $submission->getData();
    $document = $this->documentGeneration->getDocument($tracking->submission_id, 'offer_letter');
    $config = $this->config('avt_internship.offer_letter_settings');

    // Calculate days until expiry
    $days_remaining = ceil(($tracking->expires_at - time()) / 86400);
    $is_in_grace = $validation['in_grace_period'] ?? FALSE;

    $build = [
      '#theme' => 'offer_acceptance_page',
      '#token' => $token,
      '#student_name' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data, ''),
      '#student_email' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
      '#programme' => $data['programme'] ?? '',
      '#institution' => $data['name_and_location_of_institution'] ?? '',
      '#start_date' => $data['from_date'] ?? '',
      '#end_date' => $data['to_date'] ?? '',
      '#document_number' => $document->document_number ?? '',
      '#sent_at' => date('F d, Y', $tracking->sent_at),
      '#expires_at' => date('F d, Y', $tracking->expires_at),
      '#days_remaining' => $days_remaining,
      '#is_in_grace' => $is_in_grace,
      '#file_url' => $document ? File::load($document->file_id)->createFileUrl() : NULL,
      '#rejection_reasons' => $this->getRejectionReasons($config),
      '#attached' => [
        'library' => [
          'avt_internship/offer_acceptance',
        ],
      ],
    ];

    return $build;
  }

  /**
   * Accept offer (POST).
   */
  public function acceptOffer(Request $request) {
    // Handle JSON request body
    $data = json_decode($request->getContent(), TRUE);
    $token = $data['token'] ?? $request->request->get('token');

    if (empty($token)) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'Token is required.',
      ], 400);
    }

    try {
      $result = $this->offerManagement->acceptOffer($token);

      if ($result['success']) {
        return new JsonResponse([
          'success' => TRUE,
          'redirect_url' => '/internship/offer/thank-you?action=accepted',
        ]);
      }

      return new JsonResponse([
        'success' => FALSE,
        'error' => $result['error'] ?? 'Failed to accept offer.',
      ], 400);
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error in acceptOffer controller: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'An error occurred while processing your acceptance. Please contact the administrator.',
      ], 500);
    }
  }

  /**
   * Reject offer (POST).
   */
  public function rejectOffer(Request $request) {
    // Handle JSON request body
    $data = json_decode($request->getContent(), TRUE);
    $token = $data['token'] ?? $request->request->get('token');
    $reason = $data['reason'] ?? $request->request->get('reason');

    \Drupal::logger('avt_internship')->info('Decline request received - Token: @token, Reason: @reason', [
      '@token' => $token ? substr($token, 0, 15) . '...' : 'EMPTY',
      '@reason' => $reason ?? 'EMPTY',
    ]);

    if (empty($token)) {
      \Drupal::logger('avt_internship')->error('Decline failed: Token is empty');
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'Token is required.',
      ], 400);
    }

    if (empty($reason)) {
      \Drupal::logger('avt_internship')->error('Decline failed: Reason is empty');
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'Reason is required.',
      ], 400);
    }

    try {
      // First validate token to get offer details
      $validation = $this->offerManagement->validateOfferToken($token);
      
      \Drupal::logger('avt_internship')->info('Token validation result: valid=@valid, error=@error', [
        '@valid' => $validation['valid'] ? 'YES' : 'NO',
        '@error' => $validation['error'] ?? 'none',
      ]);
      
      if (!$validation['valid']) {
        return new JsonResponse([
          'success' => FALSE,
          'error' => $validation['error'] ?? 'Invalid token.',
        ], 400);
      }
      
      $tracking = $validation['tracking'];
      $is_multi_pref = !empty($tracking->offered_preference);
      //echo '<pre>';print_r($tracking);echo '</pre>';
      // Use appropriate method based on offer type
      if ($is_multi_pref) {
        // Use fallback handler for multi-preference
        $result = $this->offerManagement->handleOfferRejectionWithFallback($token, $reason);
      } else {
        // Use standard rejection for single offers
        $result = $this->offerManagement->rejectOffer($token, $reason);
      }
      //die();
      if ($result['success']) {
        $response_data = [
          'success' => TRUE,
          'redirect_url' => '/internship/offer/thank-you?action=rejected',
        ];
        
        // Add fallback info if available
        if (!empty($result['fallback'])) {
          $response_data['fallback'] = TRUE;
          $response_data['next_preference'] = $result['next_preference'] ?? NULL;
        }
        
        return new JsonResponse($response_data);
      }

      return new JsonResponse([
        'success' => FALSE,
        'error' => $result['error'] ?? 'Failed to reject offer.',
      ], 400);
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error in rejectOffer controller: @message', [
        '@message' => $e->getMessage(),
      ]);
      
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'An error occurred while processing your response. Your rejection was recorded, but there was an issue with automated processing.',
      ], 500);
    }
  }

  /**
   * Thank you page after acceptance/rejection.
   */
  public function thankYouPage(Request $request) {
    $action = $request->query->get('action');

    if (!in_array($action, ['accepted', 'rejected'])) {
      return new RedirectResponse('/');
    }

    $build = [
      '#theme' => 'offer_thank_you',
      '#action' => $action,
    ];

    return $build;
  }

  /**
   * Download offer letter from token.
   */
  public function downloadOfferFromToken($token) {
    // Validate token
    $validation = $this->offerManagement->validateOfferToken($token);

    if (!$validation['valid']) {
      $this->messenger()->addError($this->t('Invalid or expired token.'));
      return new RedirectResponse('/');
    }

    $tracking = $validation['tracking'];
    $document = $this->documentGeneration->getDocument($tracking->submission_id, 'offer_letter');

    if (!$document) {
      $this->messenger()->addError($this->t('Document not found.'));
      return new RedirectResponse('/');
    }

    $file = File::load($document->file_id);
    if (!$file) {
      $this->messenger()->addError($this->t('File not found.'));
      return new RedirectResponse('/');
    }

    $uri = $file->getFileUri();
    $filename = basename($uri);
    $content = file_get_contents($uri);

    $response = new Response($content);
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    $response->headers->set('Content-Length', strlen($content));

    return $response;
  }

  /**
   * Preview offer letter from token.
   */
  public function previewOfferFromToken($token) {
    // Validate token
    $validation = $this->offerManagement->validateOfferToken($token);

    if (!$validation['valid']) {
      $this->messenger()->addError($this->t('Invalid or expired token.'));
      return new RedirectResponse('/');
    }

    $tracking = $validation['tracking'];
    $document = $this->documentGeneration->getDocument($tracking->submission_id, 'offer_letter');

    if (!$document) {
      $this->messenger()->addError($this->t('Document not found.'));
      return new RedirectResponse('/');
    }

    $file = File::load($document->file_id);
    if (!$file) {
      $this->messenger()->addError($this->t('File not found.'));
      return new RedirectResponse('/');
    }

    $uri = $file->getFileUri();
    $content = file_get_contents($uri);

    $response = new Response($content);
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'inline; filename="preview.pdf"');

    return $response;
  }

  /**
   * Get rejection reasons from config.
   */
  protected function getRejectionReasons($config) {
    $reasons_text = $config->get('resend_reason_options') ?? '';
    
    // Default reasons if none configured
    if (empty($reasons_text)) {
      return [
        'Found another opportunity',
        'Changed my mind',
        'Unable to commit to dates',
        'Personal reasons',
        'Other',
      ];
    }

    return array_filter(array_map('trim', explode("\n", $reasons_text)));
  }

}
