<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Service\OfferLetterService;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for handling offer responses from candidates.
 */
class OfferResponseController extends ControllerBase {

  /**
   * The offer letter service.
   *
   * @var \Drupal\avt_opportunity\Service\OfferLetterService
   */
  protected $offerService;

  /**
   * Constructs an OfferResponseController object.
   */
  public function __construct(OfferLetterService $offer_service) {
    $this->offerService = $offer_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_opportunity.offer_letter')
    );
  }

  /**
   * Handle offer response (accept/reject).
   */
  public function handleResponse($token, $action, Request $request) {
    // Validate token
    $offer = $this->offerService->getOfferByToken($token);

    if (!$offer) {
      return $this->buildErrorPage($this->t('Invalid Link'), $this->t('This offer link is invalid or has expired. Please contact the administration if you believe this is an error.'));
    }

    // Check if already responded
    if (!in_array($offer['status'], ['sent', 'pending'])) {
      $status_message = $this->getStatusMessage($offer['status']);
      return $this->buildErrorPage($this->t('Already Responded'), $status_message);
    }

    // Check expiry
    $now = \Drupal::time()->getRequestTime();
    if ($now > $offer['expires_at']) {
      return $this->buildErrorPage($this->t('Offer Expired'), $this->t('This offer has expired on @date. Please contact the administration for assistance.', [
        '@date' => date('F d, Y', $offer['expires_at']),
      ]));
    }

    // Load submission data for display
    $submission_data = $this->getSubmissionDetails($offer);
    $offer['submission_details'] = $submission_data;

    // Show confirmation page
    if ($action === 'accept') {
      return $this->buildAcceptConfirmation($token, $offer);
    }
    elseif ($action === 'reject') {
      return $this->buildRejectConfirmation($token, $offer);
    }

    return $this->buildErrorPage($this->t('Invalid Action'), $this->t('Invalid action specified.'));
  }

  /**
   * Get submission details for display.
   */
  protected function getSubmissionDetails($offer) {
    $details = [];
    
    if (!empty($offer['submission_id'])) {
      $submission = WebformSubmission::load($offer['submission_id']);
      if ($submission) {
        $data = $submission->getData();
        $webform = $submission->getWebform();
        
        // Get webform title
        $details['webform_title'] = $webform->label();
        
        // Common fields to look for
        $name_fields = ['name', 'full_name', 'applicant_name', 'candidate_name', 'first_name'];
        $email_fields = ['email', 'email_address', 'applicant_email'];
        $phone_fields = ['phone', 'mobile', 'phone_number', 'contact_number'];
        $post_fields = ['post', 'post_title', 'position', 'applied_for', 'post_applied'];
        $department_fields = ['department', 'dept', 'department_name'];
        $date_fields = ['application_date', 'submission_date'];
        
        // Extract name
        foreach ($name_fields as $field) {
          if (!empty($data[$field])) {
            $details['name'] = is_array($data[$field]) ? implode(' ', $data[$field]) : $data[$field];
            break;
          }
        }
        
        // Extract email
        foreach ($email_fields as $field) {
          if (!empty($data[$field])) {
            $details['email'] = $data[$field];
            break;
          }
        }
        
        // Extract phone
        foreach ($phone_fields as $field) {
          if (!empty($data[$field])) {
            $details['phone'] = $data[$field];
            break;
          }
        }
        
        // Extract post/position
        foreach ($post_fields as $field) {
          if (!empty($data[$field])) {
            $details['post'] = $data[$field];
            break;
          }
        }
        
        // Extract department
        foreach ($department_fields as $field) {
          if (!empty($data[$field])) {
            $details['department'] = $data[$field];
            break;
          }
        }
        
        // Submission date
        $details['submitted_on'] = date('F d, Y', $submission->getCreatedTime());
        
        // Submission ID for reference
        $details['reference_id'] = 'APP-' . str_pad($submission->id(), 6, '0', STR_PAD_LEFT);
      }
    }
    
    return $details;
  }

  /**
   * Build accept confirmation page.
   */
  protected function buildAcceptConfirmation($token, $offer) {
    $expires_date = date('F d, Y', $offer['expires_at']);
    $confirm_url = Url::fromRoute('avt_opportunity.offer_response_confirm', ['token' => $token, 'action' => 'accept'])->toString();
    
    // Get submission details
    $details = $offer['submission_details'] ?? [];

    return [
      '#theme' => 'offer_accept',
      '#webform_title' => $details['webform_title'] ?? 'Opportunity',
      '#name' => $details['name'] ?? '',
      '#email' => $details['email'] ?? '',
      '#post' => $details['post'] ?? '',
      '#department' => $details['department'] ?? '',
      '#submitted_on' => $details['submitted_on'] ?? '',
      '#reference_id' => $details['reference_id'] ?? '',
      '#expires_date' => $expires_date,
      '#confirm_url' => $confirm_url,
    ];
  }

  /**
   * Build reject confirmation page.
   */
  protected function buildRejectConfirmation($token, $offer) {
    $confirm_url = Url::fromRoute('avt_opportunity.offer_response_confirm', ['token' => $token, 'action' => 'reject'])->toString();
    
    // Get submission details
    $details = $offer['submission_details'] ?? [];

    return [
      '#theme' => 'offer_decline',
      '#webform_title' => $details['webform_title'] ?? 'Opportunity',
      '#name' => $details['name'] ?? '',
      '#email' => $details['email'] ?? '',
      '#post' => $details['post'] ?? '',
      '#department' => $details['department'] ?? '',
      '#submitted_on' => $details['submitted_on'] ?? '',
      '#reference_id' => $details['reference_id'] ?? '',
      '#confirm_url' => $confirm_url,
    ];
  }

  /**
   * Build error page.
   */
  protected function buildErrorPage($title, $message) {
    return [
      '#theme' => 'offer_error',
      '#title' => $title,
      '#message' => $message,
    ];
  }

  /**
   * Get status message.
   */
  protected function getStatusMessage($status) {
    $messages = [
      'accepted' => $this->t('You have already accepted this offer. You should have received a confirmation email.'),
      'rejected' => $this->t('You have already declined this offer.'),
      'expired' => $this->t('This offer has expired.'),
      'cancelled' => $this->t('This offer has been cancelled by the administration.'),
    ];

    return $messages[$status] ?? $this->t('This offer is no longer available.');
  }

}
