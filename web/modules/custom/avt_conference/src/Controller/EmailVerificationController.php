<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\User;

/**
 * Controller for email verification.
 */
class EmailVerificationController extends ControllerBase {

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
    $tempstore = \Drupal::service('tempstore.private')->get('avt_conference');
    $stored_data = $tempstore->get('verify_' . $uid);
    
    if (!$stored_data) {
      $this->messenger()->addError($this->t('Verification link has expired or is invalid. Please <a href="/user/resend-verification">request a new verification email</a>.'));
      return $this->redirect('user.login');
    }
    
    // Check if token matches
    if ($token !== $stored_data['token']) {
      $this->messenger()->addError($this->t('Invalid verification link.'));
      return $this->redirect('<front>');
    }
    
    // Check if token has expired
    if (time() > $stored_data['expires']) {
      $tempstore->delete('verify_' . $uid);
      $this->messenger()->addError($this->t('Verification link has expired (valid for 24 hours). Please <a href="/user/resend-verification">request a new verification email</a>.'));
      return $this->redirect('user.login');
    }
    
    // Activate the account
    if ($user->isBlocked()) {
      $user->activate();
      $user->save();
      
      // Delete used token
      $tempstore->delete('verify_' . $uid);
      
      $this->messenger()->addStatus($this->t('✅ Your email has been verified! Your account is now active. Please log in to continue.'));
      
      \Drupal::logger('avt_conference')->info('User @username (@uid) activated via email verification', [
        '@username' => $user->getAccountName(),
        '@uid' => $user->id(),
      ]);
    }
    else {
      $this->messenger()->addStatus($this->t('Your account is already active. You can log in.'));
    }
    
    return $this->redirect('user.login');
  }

  /**
   * Resend verification email page.
   */
  public function resendForm() {
    return [
      '#theme' => 'page',
      '#title' => 'Resend Verification Email',
      'content' => \Drupal::formBuilder()->getForm('Drupal\avt_conference\Form\ResendVerificationForm'),
    ];
  }

}
