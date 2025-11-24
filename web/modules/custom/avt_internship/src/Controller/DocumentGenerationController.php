<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Drupal\avt_internship\Service\DocumentGenerationService;
use Drupal\avt_internship\Service\OfferManagementService;
use Drupal\file\Entity\File;

/**
 * Controller for document generation and management actions.
 */
class DocumentGenerationController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The document generation service.
   *
   * @var \Drupal\avt_internship\Service\DocumentGenerationService
   */
  protected $documentGeneration;

  /**
   * The offer management service.
   *
   * @var \Drupal\avt_internship\Service\OfferManagementService
   */
  protected $offerManagement;

  /**
   * Constructs a DocumentGenerationController object.
   */
  public function __construct(Connection $database, DocumentGenerationService $document_generation, OfferManagementService $offer_management) {
    $this->database = $database;
    $this->documentGeneration = $document_generation;
    $this->offerManagement = $offer_management;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('avt_internship.document_generation'),
      $container->get('avt_internship.offer_management')
    );
  }

  /**
   * Generate offer letter.
   */
  public function generateOfferLetter($submission_id) {
    try {
      $result = $this->documentGeneration->generateOfferLetter($submission_id);

      if ($result['success']) {
        $this->messenger()->addStatus($this->t('Offer letter generated successfully. Document Number: @number', [
          '@number' => $result['document_number'],
        ]));

        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }
      else {
        $this->messenger()->addError($this->t('Failed to generate offer letter: @error', [
          '@error' => $result['error'],
        ]));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Send offer letter email.
   */
  public function sendOfferLetter($submission_id) {
    try {
      // Get existing offer letter document
      $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');

      if (!$document) {
        $this->messenger()->addError($this->t('No offer letter found. Please generate one first.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }

      // Generate token and send email
      $token_data = $this->offerManagement->generateOfferToken($submission_id, $document->id);
      $email_sent = $this->offerManagement->sendOfferLetterEmail($submission_id, $document->id, $token_data['token']);

      if ($email_sent) {
        $this->messenger()->addStatus($this->t('Offer letter sent successfully. Expires on: @date', [
          '@date' => $token_data['expiry_date'],
        ]));
      }
      else {
        $this->messenger()->addError($this->t('Failed to send offer letter email.'));
      }

      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Resend offer letter with new token.
   */
  public function resendOfferLetter($submission_id) {
    try {
      $reason = \Drupal::request()->request->get('reason') ?? 'Manual resend by admin';
      $expiry_days = \Drupal::request()->request->get('expiry_days');

      $result = $this->offerManagement->resendOfferEmail($submission_id, $reason, $expiry_days);

      if ($result['success']) {
        $this->messenger()->addStatus($this->t('Offer letter resent successfully.'));
      }
      else {
        $this->messenger()->addError($this->t('Failed to resend offer: @error', [
          '@error' => $result['error'],
        ]));
      }

      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Download offer letter PDF.
   */
  public function downloadOfferLetter($submission_id) {
    try {
      $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');

      if (!$document) {
        $this->messenger()->addError($this->t('Offer letter not found.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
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
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Preview offer letter PDF.
   */
  public function previewOfferLetter($submission_id) {
    try {
      $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');

      if (!$document) {
        $this->messenger()->addError($this->t('Offer letter not found.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }

      $uri = $file->getFileUri();
      $content = file_get_contents($uri);

      $response = new Response($content);
      $response->headers->set('Content-Type', 'application/pdf');
      $response->headers->set('Content-Disposition', 'inline; filename="preview.pdf"');

      return $response;
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Generate completion certificate.
   */
  public function generateCertificate($submission_id) {
    try {
      $result = $this->documentGeneration->generateCertificate($submission_id);

      if ($result['success']) {
        $this->messenger()->addStatus($this->t('Certificate generated successfully. Document Number: @number', [
          '@number' => $result['document_number'],
        ]));
      }
      else {
        $this->messenger()->addError($this->t('Failed to generate certificate: @error', [
          '@error' => $result['error'],
        ]));
      }

      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Download certificate PDF.
   */
  public function downloadCertificate($submission_id) {
    try {
      $document = $this->documentGeneration->getDocument($submission_id, 'certificate');

      if (!$document) {
        $this->messenger()->addError($this->t('Certificate not found.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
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
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Offer management page.
   */
  public function offerManager($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return new RedirectResponse('/admin/internship/submissions');
    }

    $data = $submission->getData();
    $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');
    $offer_status = $this->offerManagement->getOfferStatus($submission_id);
    $can_resend = $this->offerManagement->canResendOffer($submission_id);
    $config = $this->config('avt_internship.offer_letter_settings');

    $build = [
      '#theme' => 'offer_manager',
      '#submission' => $submission,
      '#data' => $data,
      '#document' => $document,
      '#offer_status' => $offer_status,
      '#can_resend' => $can_resend,
      '#config' => $config,
      '#attached' => [
        'library' => [
          'avt_internship/offer_manager',
        ],
      ],
    ];

    return $build;
  }

  /**
   * Get offer status (AJAX).
   */
  public function getOfferStatus($submission_id) {
    $offer = $this->offerManagement->getOfferStatus($submission_id);
    $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');
    $can_resend = $this->offerManagement->canResendOffer($submission_id);

    $data = [
      'offer' => $offer ? [
        'status' => $offer->status,
        'sent_at' => $offer->sent_at ? date('F d, Y H:i', $offer->sent_at) : NULL,
        'expires_at' => $offer->expires_at ? date('F d, Y H:i', $offer->expires_at) : NULL,
        'responded_at' => $offer->responded_at ? date('F d, Y H:i', $offer->responded_at) : NULL,
        'response_type' => $offer->response_type,
        'rejection_reason' => $offer->rejection_reason,
        'resend_count' => $offer->resend_count,
        'reminder_sent_count' => $offer->reminder_sent_count,
      ] : NULL,
      'document' => $document ? [
        'document_number' => $document->document_number,
        'generated_at' => date('F d, Y H:i', $document->generated_at),
        'sent_at' => $document->sent_at ? date('F d, Y H:i', $document->sent_at) : NULL,
      ] : NULL,
      'can_resend' => $can_resend,
    ];

    return new JsonResponse($data);
  }

  /**
   * Resend modal form (AJAX).
   */
  public function resendModal($submission_id) {
    $config = $this->config('avt_internship.offer_letter_settings');
    $reasons = $config->get('resend_reason_options') ?? '';
    $reason_options = array_filter(array_map('trim', explode("\n", $reasons)));

    $build = [
      '#theme' => 'resend_modal',
      '#submission_id' => $submission_id,
      '#reason_options' => $reason_options,
      '#attached' => [
        'library' => [
          'avt_internship/resend_modal',
        ],
      ],
    ];

    return $build;
  }

}
