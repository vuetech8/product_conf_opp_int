<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure User Management settings.
 */
class UserManagementSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'user_management_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_conference.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_conference.settings');

    $form['general'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('General Settings'),
    ];

    $form['general']['auto_assign_candidate_role'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto-assign candidate role to new users'),
      '#default_value' => $config->get('auto_assign_candidate_role') ?? TRUE,
      '#description' => $this->t('Automatically assign the candidate role to new user registrations.'),
    ];

    $form['general']['redirect_after_login'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Redirect candidates to dashboard after login'),
      '#default_value' => $config->get('redirect_after_login') ?? TRUE,
      '#description' => $this->t('Redirect users with candidate role to their dashboard after login.'),
    ];

    $form['dashboard'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Dashboard Settings'),
    ];

    $form['dashboard']['dashboard_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Dashboard Title'),
      '#default_value' => $config->get('dashboard_title') ?? 'My Dashboard',
      '#description' => $this->t('Title to display on the user dashboard.'),
    ];

    $form['dashboard']['recent_applications_count'] = [
      '#type' => 'number',
      '#title' => $this->t('Recent Applications Count'),
      '#default_value' => $config->get('recent_applications_count') ?? 5,
      '#min' => 1,
      '#max' => 20,
      '#description' => $this->t('Number of recent applications to show on dashboard.'),
    ];

    $form['dashboard']['available_conferences_count'] = [
      '#type' => 'number',
      '#title' => $this->t('Available Conferences Count'),
      '#default_value' => $config->get('available_conferences_count') ?? 10,
      '#min' => 1,
      '#max' => 50,
      '#description' => $this->t('Number of available conferences to show on dashboard.'),
    ];

    $form['notifications'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Notification Settings'),
    ];

    $form['notifications']['email_on_application'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send email notification on submission'),
      '#default_value' => $config->get('email_on_application') ?? TRUE,
      '#description' => $this->t('Send email confirmation to user after conference registration or abstract submission.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('avt_conference.settings')
      ->set('auto_assign_candidate_role', $form_state->getValue('auto_assign_candidate_role'))
      ->set('redirect_after_login', $form_state->getValue('redirect_after_login'))
      ->set('dashboard_title', $form_state->getValue('dashboard_title'))
      ->set('recent_applications_count', $form_state->getValue('recent_applications_count'))
      ->set('available_conferences_count', $form_state->getValue('available_conferences_count'))
      ->set('email_on_application', $form_state->getValue('email_on_application'))
      ->save();

    parent::submitForm($form, $form_state);
  }
}