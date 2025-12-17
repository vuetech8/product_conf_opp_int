<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for the registration thank you page.
 */
class RegistrationThankYouController extends ControllerBase {

  /**
   * Displays the registration thank you page.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request object.
   *
   * @return array
   *   A render array for the thank you page.
   */
  public function thankYou(Request $request) {
    // Get the user's email from session or query parameter
    $session = $request->getSession();
    $email = $session->get('registration_email');
    
    // If no email in session, check query parameter
    if (!$email) {
      $email = $request->query->get('email');
    }
    
    // Clear the session variable after retrieving
    if ($session->has('registration_email')) {
      $session->remove('registration_email');
    }

    $build = [
      '#theme' => 'registration_thank_you',
      '#email' => $email,
      '#attached' => [
        'library' => [
          'avt_conference/registration-thank-you',
        ],
      ],
    ];

    return $build;
  }

}
