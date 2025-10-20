<?php

declare(strict_types=1);

namespace Drupal\avt_custom_webform\Controller;

use Drupal\avt_custom_webform\Service\ReferenceService;
use Drupal\avt_custom_webform\Service\TokenService;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for handling reference verification requests.
 */
class ReferenceVerificationController extends ControllerBase implements ContainerInjectionInterface {

  /**
   * The token service.
   *
   * @var \Drupal\avt_custom_webform\Service\TokenService
   */
  protected TokenService $tokenService;

  /**
   * The reference service.
   *
   * @var \Drupal\avt_custom_webform\Service\ReferenceService
   */
  protected ReferenceService $referenceService;

  // Note: $formBuilder is inherited from ControllerBase



  // Note: $messenger is inherited from ControllerBase

  /**
   * ReferenceVerificationController constructor.
   *
   * @param \Drupal\avt_custom_webform\Service\TokenService $token_service
   *   The token service.
   * @param \Drupal\avt_custom_webform\Service\ReferenceService $reference_service
   *   The reference service.
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger service.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   */
  public function __construct(
    TokenService $token_service,
    ReferenceService $reference_service,
    FormBuilderInterface $form_builder,
    LoggerChannelFactoryInterface $loggerFactory,
    MessengerInterface $messenger
  ) {
    $this->tokenService = $token_service;
    $this->referenceService = $reference_service;
    $this->formBuilder = $form_builder;
    $this->loggerFactory = $loggerFactory;
    $this->messenger = $messenger;
  }

  /**
   * Returns a logger channel for this service.
   *
   * @return \Drupal\Core\Logger\LoggerChannelInterface
   *   The logger channel.
   */
  protected function logger(): LoggerChannelInterface {
    return $this->loggerFactory->get('avt_custom_webform');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('avt_custom_webform.token'),
      $container->get('avt_custom_webform.reference'),
      $container->get('form_builder'),
      $container->get('logger.factory'),
      $container->get('messenger')
    );
  }

  /**
   * Main verification page.
   *
   * @param string $token
   *   The verification token.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return array|\Symfony\Component\HttpFoundation\Response
   *   The page render array or redirect response.
   */
  public function verifyReference(string $token, Request $request) {
    try {
      // Validate the token
      $token_data = $this->tokenService->validateToken($token);
      if (!$token_data) {
        $this->messenger->addError($this->t('Invalid or expired verification link. Please contact the applicant for a new link.'));
        
        return [
          '#theme' => 'avt_verification_error',
          '#title' => $this->t('Verification Link Invalid'),
          '#message' => $this->t('The verification link you used is invalid or has expired. Please contact the applicant for assistance.'),
          '#attached' => [
            'library' => [
              'avt_custom_webform/verification',
            ],
          ],
        ];
      }

      // Check if already submitted
      if ($token_data['status'] === 'used') {
        $this->messenger->addWarning($this->t('This verification has already been completed.'));
        
        return [
          '#theme' => 'avt_verification_completed',
          '#title' => $this->t('Verification Already Completed'),
          '#message' => $this->t('Thank you! You have already provided your verification for this application.'),
          '#submission_id' => $token_data['webform_submission_id'],
          '#reference_field' => $token_data['reference_field'],
          '#attached' => [
            'library' => [
              'avt_custom_webform/verification',
            ],
          ],
        ];
      }

      // Get submission details for context
      $submission_data = $this->referenceService->getSubmissionData($token_data['webform_submission_id']);
      if (!$submission_data) {
        $this->logger()->error('Submission not found for token @token', [
          '@token' => $token,
        ]);

        return [
          '#theme' => 'avt_verification_error',
          '#title' => $this->t('Application Not Found'),
          '#message' => $this->t('The application associated with this verification link could not be found.'),
          '#attached' => [
            'library' => [
              'avt_custom_webform/verification',
            ],
          ],
        ];
      }

      // Build the verification form
      $form = $this->formBuilder->getForm(
        'Drupal\avt_custom_webform\Form\ReferenceVerificationForm',
        $token_data,
        $submission_data
      );

      return [
        '#theme' => 'avt_verification_page',
        '#title' => $this->t('Reference Verification'),
        '#token_data' => $token_data,
        '#submission_data' => $submission_data,
        '#verification_form' => $form,
        '#attached' => [
          'library' => [
            'avt_custom_webform/verification',
          ],
        ],
      ];

    }
    catch (\Exception $e) {
      $this->logger()->error('Error in reference verification: @error', [
        '@error' => $e->getMessage(),
      ]);

      $this->messenger->addError($this->t('An error occurred while processing your verification. Please try again later.'));

      return [
        '#theme' => 'avt_verification_error',
        '#title' => $this->t('Verification Error'),
        '#message' => $this->t('An unexpected error occurred. Please contact support if the problem persists.'),
        '#attached' => [
          'library' => [
            'avt_custom_webform/verification',
          ],
        ],
      ];
    }
  }

  /**
   * Success page after verification submission.
   *
   * @param string $token
   *   The verification token.
   *
   * @return array|\Symfony\Component\HttpFoundation\Response
   *   The page render array or redirect response.
   */
  public function verificationSuccess(string $token) {
    try {
      $token_data = $this->tokenService->validateToken($token);
      
      if (!$token_data) {
        return new RedirectResponse(Url::fromRoute('avt_custom_webform.verify', ['token' => $token])->toString());
      }

      return [
        '#theme' => 'avt_verification_success',
        '#title' => $this->t('Verification Submitted Successfully'),
        '#message' => $this->t('Thank you for providing your verification. Your response has been recorded and the applicant will be notified.'),
        '#token_data' => $token_data,
        '#attached' => [
          'library' => [
            'avt_custom_webform/verification',
          ],
        ],
      ];

    }
    catch (\Exception $e) {
      $this->logger()->error('Error displaying success page: @error', [
        '@error' => $e->getMessage(),
      ]);

      return [
        '#theme' => 'avt_verification_error',
        '#title' => $this->t('Error'),
        '#message' => $this->t('An error occurred while displaying the success page.'),
      ];
    }
  }

  /**
   * Quick verification endpoint for simple approve/reject.
   *
   * @param string $token
   *   The verification token.
   * @param string $action
   *   The action to take (approve or reject).
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The response.
   */
  public function quickVerification(string $token, string $action, Request $request): Response {
    try {
      // Validate token
      $token_data = $this->tokenService->validateToken($token);
      if (!$token_data) {
        $this->messenger->addError($this->t('Invalid or expired verification link.'));
        return new RedirectResponse(Url::fromRoute('<front>')->toString());
      }

      // Validate action
      if (!in_array($action, ['approve', 'reject'], TRUE)) {
        $this->messenger->addError($this->t('Invalid verification action.'));
        return new RedirectResponse(Url::fromRoute('<front>')->toString());
      }

      // Check if already used
      if ($token_data['status'] === 'used') {
        $this->messenger->addWarning($this->t('This verification has already been completed.'));
        return new RedirectResponse(Url::fromRoute('avt_custom_webform.verify', ['token' => $token])->toString());
      }

      // Process the quick verification
      $feedback_data = [
        'verification_status' => $action === 'approve' ? 'verified' : 'rejected',
        'comments' => $action === 'approve' 
          ? 'Quick approval via email link' 
          : 'Quick rejection via email link',
        'contact_permitted' => FALSE,
        'rating' => $action === 'approve' ? 5 : 1,
        'relationship' => 'Not specified',
        'verification_method' => 'quick_link',
      ];

      $success = $this->referenceService->saveReferenceFeedback(
        $token_data['id'],
        $feedback_data
      );

      if ($success) {
        $this->messenger->addStatus($this->t('Your verification has been recorded. Thank you!'));
        
        // Log the quick verification
        $this->logger()->info('Quick verification completed: @action for token @token', [
          '@action' => $action,
          '@token' => $token,
        ]);

        return new RedirectResponse(Url::fromRoute('avt_custom_webform.verify.success', ['token' => $token])->toString());
      }
      else {
        $this->messenger->addError($this->t('Failed to save your verification. Please try again.'));
        return new RedirectResponse(Url::fromRoute('avt_custom_webform.verify', ['token' => $token])->toString());
      }

    }
    catch (\Exception $e) {
      $this->logger()->error('Error in quick verification: @error', [
        '@error' => $e->getMessage(),
      ]);

      $this->messenger->addError($this->t('An error occurred while processing your verification.'));
      return new RedirectResponse(Url::fromRoute('<front>')->toString());
    }
  }

  /**
   * Access check for verification pages.
   *
   * @param string $token
   *   The verification token.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The current user account.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function verificationAccess(string $token, AccountInterface $account): AccessResultInterface {
    try {
      // Token validation is the primary access control
      $token_data = $this->tokenService->validateToken($token);
      
      if (!$token_data) {
        return AccessResult::forbidden('Invalid or expired token')
          ->addCacheContexts(['url.path']);
      }

      // Allow access for valid tokens
      return AccessResult::allowed()
        ->addCacheContexts(['url.path'])
        ->addCacheTags([
          'avt_webform_token:' . $token,
          'webform_submission:' . $token_data['webform_submission_id'],
        ]);

    }
    catch (\Exception $e) {
      $this->logger()->error('Access check error: @error', [
        '@error' => $e->getMessage(),
      ]);

      return AccessResult::forbidden('Access check failed')
        ->addCacheContexts(['url.path']);
    }
  }

  /**
   * Gets verification status for AJAX requests.
   *
   * @param string $token
   *   The verification token.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   JSON response with verification status.
   */
  public function getVerificationStatus(string $token, Request $request): Response {
    try {
      $token_data = $this->tokenService->validateToken($token);
      
      if (!$token_data) {
        return new Response(
          json_encode([
            'status' => 'error',
            'message' => 'Invalid or expired token',
          ]),
          Response::HTTP_BAD_REQUEST,
          ['Content-Type' => 'application/json']
        );
      }

      $feedback = $this->referenceService->getReferenceFeedback(
        $token_data['webform_submission_id'],
        $token_data['reference_field'],
        $token_data['reference_email']
      );

      return new Response(
        json_encode([
          'status' => 'success',
          'token_status' => $token_data['status'],
          'has_feedback' => !empty($feedback),
          'feedback' => $feedback,
          'expires_at' => $token_data['expires_at'],
        ]),
        Response::HTTP_OK,
        ['Content-Type' => 'application/json']
      );

    }
    catch (\Exception $e) {
      $this->logger()->error('Status check error: @error', [
        '@error' => $e->getMessage(),
      ]);

      return new Response(
        json_encode([
          'status' => 'error',
          'message' => 'Internal server error',
        ]),
        Response::HTTP_INTERNAL_SERVER_ERROR,
        ['Content-Type' => 'application/json']
      );
    }
  }

  /**
   * Resends verification email if permitted.
   *
   * @param string $token
   *   The verification token.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   JSON response with operation status.
   */
  public function resendVerification(string $token, Request $request): Response {
    try {
      $token_data = $this->tokenService->validateToken($token);
      
      if (!$token_data) {
        return new Response(
          json_encode([
            'status' => 'error',
            'message' => 'Invalid or expired token',
          ]),
          Response::HTTP_BAD_REQUEST,
          ['Content-Type' => 'application/json']
        );
      }

      // Check if token is still valid for resending
      if ($token_data['status'] === 'used') {
        return new Response(
          json_encode([
            'status' => 'error',
            'message' => 'Verification already completed',
          ]),
          Response::HTTP_BAD_REQUEST,
          ['Content-Type' => 'application/json']
        );
      }

      // Regenerate token and resend email
      $new_token = $this->referenceService->resendVerificationEmail(
        $token_data['webform_submission_id'],
        $token_data['reference_field'],
        $token_data['reference_email']
      );

      if ($new_token) {
        return new Response(
          json_encode([
            'status' => 'success',
            'message' => 'Verification email resent successfully',
            'new_token' => $new_token,
          ]),
          Response::HTTP_OK,
          ['Content-Type' => 'application/json']
        );
      }
      else {
        return new Response(
          json_encode([
            'status' => 'error',
            'message' => 'Failed to resend verification email',
          ]),
          Response::HTTP_INTERNAL_SERVER_ERROR,
          ['Content-Type' => 'application/json']
        );
      }

    }
    catch (\Exception $e) {
      $this->logger()->error('Resend verification error: @error', [
        '@error' => $e->getMessage(),
      ]);

      return new Response(
        json_encode([
          'status' => 'error',
          'message' => 'Internal server error',
        ]),
        Response::HTTP_INTERNAL_SERVER_ERROR,
        ['Content-Type' => 'application/json']
      );
    }
  }

}