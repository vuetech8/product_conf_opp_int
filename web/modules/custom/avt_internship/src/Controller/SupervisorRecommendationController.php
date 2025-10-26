<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Controller for handling supervisor recommendation forms.
 */
class SupervisorRecommendationController extends ControllerBase {

  /**
   * Display supervisor recommendation form.
   */
  public function recommendationForm($token) {
    return [
      '#markup' => '<h2>Supervisor Recommendation Form</h2><p>Token: ' . $token . '</p><p>This is a placeholder for the supervisor recommendation form.</p>',
    ];
  }

}