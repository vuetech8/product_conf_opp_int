<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for Opportunity System settings.
 */
class OpportunitySettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_opportunity.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_opportunity_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_opportunity.settings');

    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General Settings'),
      '#open' => TRUE,
    ];

    $form['general']['site_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Job Portal Name'),
      '#default_value' => $config->get('site_name'),
      '#description' => $this->t('The name of your job portal.'),
    ];

    $form['general']['contact_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Contact Email'),
      '#default_value' => $config->get('contact_email'),
      '#description' => $this->t('Main contact email for the job portal.'),
    ];

    $form['applications'] = [
      '#type' => 'details',
      '#title' => $this->t('Application Settings'),
      '#open' => TRUE,
    ];

    $form['applications']['auto_acknowledge'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto-acknowledge applications'),
      '#default_value' => $config->get('auto_acknowledge'),
      '#description' => $this->t('Automatically send acknowledgment emails when applications are received.'),
    ];

    $form['applications']['notify_employers'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify employers of new applications'),
      '#default_value' => $config->get('notify_employers'),
      '#description' => $this->t('Send email notifications to employers when new applications are submitted.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('avt_opportunity.settings')
      ->set('site_name', $form_state->getValue('site_name'))
      ->set('contact_email', $form_state->getValue('contact_email'))
      ->set('auto_acknowledge', $form_state->getValue('auto_acknowledge'))
      ->set('notify_employers', $form_state->getValue('notify_employers'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}