<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Service\OfferLetterService;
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
   * Build accept confirmation page.
   */
  protected function buildAcceptConfirmation($token, $offer) {
    $build = [
      '#type' => 'container',
      '#attributes' => [
        'style' => 'max-width: 600px; margin: 40px auto; font-family: Arial, sans-serif;',
      ],
    ];

    $expires_date = date('F d, Y', $offer['expires_at']);

    $build['card'] = [
      '#markup' => '
        <div style="background: #fff; border: 1px solid #ddd; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; text-align: center;">
            <div style="font-size: 48px; margin-bottom: 10px;">✅</div>
            <h2 style="margin: 0;">Accept Offer</h2>
          </div>
          
          <div style="padding: 30px;">
            <p style="font-size: 16px; line-height: 1.6;">You are about to <strong>accept</strong> this offer.</p>
            
            <div style="background: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; margin: 20px 0;">
              <strong>⏰ Offer Valid Until:</strong> ' . $expires_date . '
            </div>
            
            <p>By accepting, you confirm your intention to join the program. You will receive further instructions via email.</p>
            
            <form method="POST" action="' . Url::fromRoute('avt_opportunity.offer_response_confirm', ['token' => $token, 'action' => 'accept'])->toString() . '">
              <div style="display: flex; gap: 15px; margin-top: 30px;">
                <button type="submit" style="flex: 1; padding: 15px 30px; background: #28a745; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;">
                  ✅ Confirm Acceptance
                </button>
                <a href="javascript:history.back()" style="flex: 1; padding: 15px 30px; background: #6c757d; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; text-decoration: none; text-align: center;">
                  Go Back
                </a>
              </div>
            </form>
          </div>
        </div>
      ',
    ];

    return $build;
  }

  /**
   * Build reject confirmation page.
   */
  protected function buildRejectConfirmation($token, $offer) {
    $build = [
      '#type' => 'container',
      '#attributes' => [
        'style' => 'max-width: 600px; margin: 40px auto; font-family: Arial, sans-serif;',
      ],
    ];

    $build['card'] = [
      '#markup' => '
        <div style="background: #fff; border: 1px solid #ddd; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; text-align: center;">
            <div style="font-size: 48px; margin-bottom: 10px;">❌</div>
            <h2 style="margin: 0;">Decline Offer</h2>
          </div>
          
          <div style="padding: 30px;">
            <p style="font-size: 16px; line-height: 1.6;">You are about to <strong>decline</strong> this offer.</p>
            
            <div style="background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 8px; padding: 15px; margin: 20px 0;">
              <strong>⚠️ Please Note:</strong> This action cannot be undone. You will not be able to accept this offer later.
            </div>
            
            <form method="POST" action="' . Url::fromRoute('avt_opportunity.offer_response_confirm', ['token' => $token, 'action' => 'reject'])->toString() . '">
              <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: bold;">Reason for declining (optional):</label>
                <textarea name="rejection_reason" rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px;" placeholder="Please let us know why you are declining..."></textarea>
              </div>
              
              <div style="display: flex; gap: 15px; margin-top: 30px;">
                <button type="submit" style="flex: 1; padding: 15px 30px; background: #dc3545; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;">
                  ❌ Confirm Decline
                </button>
                <a href="javascript:history.back()" style="flex: 1; padding: 15px 30px; background: #6c757d; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; text-decoration: none; text-align: center;">
                  Go Back
                </a>
              </div>
            </form>
          </div>
        </div>
      ',
    ];

    return $build;
  }

  /**
   * Build error page.
   */
  protected function buildErrorPage($title, $message) {
    return [
      '#type' => 'container',
      '#attributes' => [
        'style' => 'max-width: 600px; margin: 40px auto; font-family: Arial, sans-serif;',
      ],
      'card' => [
        '#markup' => '
          <div style="background: #fff; border: 1px solid #ddd; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div style="background: #6c757d; color: white; padding: 30px; text-align: center;">
              <div style="font-size: 48px; margin-bottom: 10px;">⚠️</div>
              <h2 style="margin: 0;">' . $title . '</h2>
            </div>
            <div style="padding: 30px; text-align: center;">
              <p style="font-size: 16px; line-height: 1.6;">' . $message . '</p>
              <a href="/" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 8px;">Return to Home</a>
            </div>
          </div>
        ',
      ],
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
