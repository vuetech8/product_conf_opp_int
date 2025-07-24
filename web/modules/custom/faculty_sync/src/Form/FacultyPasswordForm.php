<?php

namespace Drupal\faculty_sync\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\RedirectResponse;

class FacultyPasswordForm extends FormBase {

  public function getFormId() {
    return 'faculty_password_change_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $user = \Drupal::currentUser();

    if (!$user->isAuthenticated()) {
      return ['#markup' => $this->t('Access denied.')];
    }

    $form['pass'] = [
      '#type' => 'password_confirm',
      '#title' => $this->t('New password'),
      '#size' => 25,
      '#required' => TRUE,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Change Password'),
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $user = User::load(\Drupal::currentUser()->id());
    $password = $form_state->getValue('pass');

    $user->setPassword($password);
    $user->set('field_force_password_change', 0);
    $user->save();

    \Drupal::messenger()->addMessage($this->t('Password updated successfully.'));
    $form_state->setRedirectUrl(Url::fromRoute('user.page'));
  }
}
