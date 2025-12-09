<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;

/**
 * Form to resend verification email.
 */
class ResendVerificationForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'resend_verification_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#attributes']['class'][] = 'card';
    $form['#attributes']['class'][] = 'shadow-sm';
    
    $form['header'] = [
      '#markup' => '<div class="card-header bg-primary text-white"><h4 class="mb-0"><i class="fas fa-envelope me-2"></i>Resend Verification Email</h4></div><div class="card-body">',
      '#weight' => -100,
    ];
    
    $form['info'] = [
      '#markup' => '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Enter your email address to resend the verification email.</div>',
      '#weight' => -99,
    ];
    
    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#attributes' => [
        'placeholder' => 'your@email.com',
        'class' => ['form-control'],
      ],
    ];
    
    $form['actions'] = [
      '#type' => 'actions',
      '#weight' => 100,
    ];
    
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Resend Verification Email'),
      '#attributes' => [
        'class' => ['btn', 'btn-primary', 'w-100'],
      ],
    ];
    
    $form['footer'] = [
      '#markup' => '</div><div class="card-footer bg-light text-center"><a href="/user/login" class="text-decoration-none"><i class="fas fa-arrow-left me-1"></i>Back to Login</a></div>',
      '#weight' => 101,
    ];
    
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $email = $form_state->getValue('email');
    
    // Load user by email
    $users = \Drupal::entityTypeManager()
      ->getStorage('user')
      ->loadByProperties(['mail' => $email]);
    
    if (empty($users)) {
      $this->messenger()->addError($this->t('No account found with that email address.'));
      return;
    }
    
    $user = reset($users);
    
    // Check if user is already active
    if (!$user->isBlocked()) {
      $this->messenger()->addWarning($this->t('Your account is already active. You can log in.'));
      $form_state->setRedirect('user.login');
      return;
    }
    
    // Resend verification email
    auto_assign_role_send_verification_email($user);
    
    $this->messenger()->addStatus($this->t('Verification email has been resent to @email. Please check your inbox (and spam folder).', [
      '@email' => $email,
    ]));
    
    \Drupal::logger('auto_assign_role')->info('Verification email resent for user @username', [
      '@username' => $user->getAccountName(),
    ]);
    
    $form_state->setRedirect('user.login');
  }

}
