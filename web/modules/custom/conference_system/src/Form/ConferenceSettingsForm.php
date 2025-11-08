<?php

namespace Drupal\conference_system\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Conference system settings form (AVT Settings).
 */
class ConferenceSettingsForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'conference_system_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = \Drupal::config('conference_system.settings');

    $form['header'] = [
      '#markup' => '<div class="settings-header"><h1>🚀 AVT Settings</h1><p>Configure communication and system settings for the conference management system.</p></div>',
    ];

    $form['communication'] = [
      '#type' => 'details',
      '#title' => $this->t('💬 Communication System'),
      '#open' => TRUE,
    ];

    $form['communication']['email_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Email Notifications'),
      '#default_value' => $config->get('email_notifications') ?? TRUE,
      '#description' => $this->t('Send automatic email notifications for registrations and submissions.'),
    ];

    $form['communication']['notification_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Notification Email Address'),
      '#default_value' => $config->get('notification_email') ?? '',
      '#description' => $this->t('Email address to receive system notifications.'),
    ];

    $form['system'] = [
      '#type' => 'details',
      '#title' => $this->t('⚙️ System Settings'),
      '#open' => TRUE,
    ];

    $form['system']['registration_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Default Registration Limit'),
      '#default_value' => $config->get('registration_limit') ?? 100,
      '#description' => $this->t('Maximum number of registrations per conference (0 for unlimited).'),
      '#min' => 0,
    ];

    $form['system']['auto_approve_registration'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto-approve Registrations'),
      '#default_value' => $config->get('auto_approve_registration') ?? FALSE,
      '#description' => $this->t('Automatically approve registrations without manual review.'),
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save configuration'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    \Drupal::configFactory()->getEditable('conference_system.settings')
      ->set('email_notifications', $form_state->getValue('email_notifications'))
      ->set('notification_email', $form_state->getValue('notification_email'))
      ->set('registration_limit', $form_state->getValue('registration_limit'))
      ->set('auto_approve_registration', $form_state->getValue('auto_approve_registration'))
      ->save();

    $this->messenger()->addStatus($this->t('Settings have been saved.'));
  }

}
