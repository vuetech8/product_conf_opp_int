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
    
    // Get stored token from tempstore
    $tempstore = \Drupal::service('tempstore.private')->get('auto_assign_role');
    $stored_data = $tempstore->get('verify_' . $uid);
    
    if (!$stored_data) {
      $this->messenger()->addError($this->t('Verification link has expired or is invalid. Please contact support or register again.'));
      return $this->redirect('user.register');
    }
    
    // Check if token matches
    if ($token !== $stored_data['token']) {
      $this->messenger()->addError($this->t('Invalid verification link.'));
      return $this->redirect('<front>');
    }
    
    // Check if token has expired
    if (time() > $stored_data['expires']) {
      $tempstore->delete('verify_' . $uid);
      $this->messenger()->addError($this->t('Verification link has expired (valid for 24 hours). Please contact support to resend verification email.'));
      return $this->redirect('user.register');
    }
    
    if ($user->isBlocked()) {
      $user->activate();
      $user->save();
      
      // Delete used token
      $tempstore->delete('verify_' . $uid);
      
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
