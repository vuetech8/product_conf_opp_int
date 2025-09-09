<?php

namespace Drupal\auto_assign_role\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for email verification.
 */
class VerificationController extends ControllerBase {

  /**
   * Verify user email and activate account.
   */
  public function verify($uid, $token) {
    $user = User::load($uid);
    
    if (!$user) {
      $this->messenger()->addError($this->t('Invalid verification link.'));
      return $this->redirect('<front>');
    }
    
    // Simple token verification (in production, use more secure tokens)
    $expected_token = hash('sha256', $user->getEmail() . $user->getCreatedTime());
    
    if ($token !== $expected_token) {
      $this->messenger()->addError($this->t('Invalid verification link.'));
      return $this->redirect('<front>');
    }
    
    if ($user->isBlocked()) {
      $user->activate();
      $user->save();
      
      $this->messenger()->addStatus($this->t('Your account has been activated! You can now log in.'));
      
      \Drupal::logger('auto_assign_role')->info('User @username (@uid) activated via email verification', [
        '@username' => $user->getAccountName(),
        '@uid' => $user->id(),
      ]);
    }
    else {
      $this->messenger()->addStatus($this->t('Your account is already active.'));
    }
    
    return $this->redirect('user.login');
  }

}
