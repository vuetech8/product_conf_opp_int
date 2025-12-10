<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for registration thank you page.
 */
class RegistrationThankYouController extends ControllerBase {

  /**
   * Display thank you page after registration.
   */
  public function thankYou(Request $request) {
    // Get email from session or query parameter
    $session = $request->getSession();
    $email = $session->get('registration_email');
    
    // Fallback to query parameter
    if (!$email) {
      $email = $request->query->get('email');
    }
    
    // Clear from session
    if ($session->has('registration_email')) {
      $session->remove('registration_email');
    }
    
    return [
      '#theme' => 'registration_thank_you',
      '#email' => $email,
      '#attached' => [
        'library' => [
          'avt_opportunity/registration-thank-you',
        ],
      ],
    ];
  }

}
