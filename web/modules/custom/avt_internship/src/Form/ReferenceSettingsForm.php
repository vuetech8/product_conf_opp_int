<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure reference approval email settings.
 */
class ReferenceSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.reference_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_reference_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.reference_settings');

    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';

    $form['header'] = [
      '#markup' => '<div class="dashboard-header" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; padding: 30px; border-radius: 8px; margin-bottom: 30px;">
        <h1 style="margin: 0 0 10px 0;">✍️ Reference Approval Settings</h1>
        <p style="margin: 0; opacity: 0.95;">Configure email templates and expiry settings for reference approval requests</p>
      </div>',
    ];

    // Email Settings Section
    $form['email_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('📧 Email Template Settings'),
      '#open' => TRUE,
    ];

    $form['email_settings']['reference_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Subject'),
      '#default_value' => $config->get('reference_email_subject') ?: 'Reference Approval Request - [applicant_name]',
      '#required' => TRUE,
      '#description' => $this->t('Available tokens: [applicant_name], [applicant_email], [webform_title], [site_name], [expiry_days]'),
    ];

    $form['email_settings']['reference_email_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Email Body'),
      '#default_value' => $config->get('reference_email_body') ?: $this->getDefaultEmailBody(),
      '#required' => TRUE,
      '#rows' => 15,
      '#description' => $this->t('Available tokens: [applicant_name], [applicant_email], [webform_title], [referee_name], [referee_designation], [approval_link], [expiry_days], [site_name], [site_url]'),
    ];

    $form['email_settings']['reference_email_from_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('From Name'),
      '#default_value' => $config->get('reference_email_from_name') ?: 'IIST Internship Portal',
      '#required' => TRUE,
    ];

    $form['email_settings']['reference_email_from_address'] = [
      '#type' => 'email',
      '#title' => $this->t('From Email Address'),
      '#default_value' => $config->get('reference_email_from_address') ?: \Drupal::config('system.site')->get('mail'),
      '#required' => TRUE,
    ];

    // Expiry Settings Section
    $form['expiry_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('⏱️ Link Expiry Settings'),
      '#open' => TRUE,
    ];

    $form['expiry_settings']['reference_link_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Link Expiry (Days)'),
      '#default_value' => $config->get('reference_link_expiry_days') ?: 14,
      '#required' => TRUE,
      '#min' => 1,
      '#max' => 365,
      '#description' => $this->t('Number of days before the reference approval link expires. Default: 14 days'),
    ];

    $form['expiry_settings']['reference_link_expiry_warning_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Expiry Warning (Days)'),
      '#default_value' => $config->get('reference_link_expiry_warning_days') ?: 3,
      '#required' => TRUE,
      '#min' => 1,
      '#max' => 30,
      '#description' => $this->t('Show warning when link expires in this many days or less. Default: 3 days'),
    ];

    // Reminder Settings Section
    $form['reminder_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🔔 Reminder Settings'),
      '#open' => FALSE,
    ];

    $form['reminder_settings']['enable_auto_reminders'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable automatic reminders'),
      '#default_value' => $config->get('enable_auto_reminders') ?: FALSE,
      '#description' => $this->t('Automatically send reminder emails to referees who haven\'t responded'),
    ];

    $form['reminder_settings']['reminder_days_before_expiry'] = [
      '#type' => 'number',
      '#title' => $this->t('Send reminder (days before expiry)'),
      '#default_value' => $config->get('reminder_days_before_expiry') ?: 3,
      '#min' => 1,
      '#max' => 30,
      '#states' => [
        'visible' => [
          ':input[name="enable_auto_reminders"]' => ['checked' => TRUE],
        ],
      ],
      '#description' => $this->t('Send automatic reminder this many days before link expires'),
    ];

    $form['reminder_settings']['reminder_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reminder Email Subject'),
      '#default_value' => $config->get('reminder_email_subject') ?: 'Reminder: Reference Approval Request - [applicant_name]',
      '#states' => [
        'visible' => [
          ':input[name="enable_auto_reminders"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['reminder_settings']['reminder_email_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reminder Email Body'),
      '#default_value' => $config->get('reminder_email_body') ?: $this->getDefaultReminderBody(),
      '#rows' => 10,
      '#states' => [
        'visible' => [
          ':input[name="enable_auto_reminders"]' => ['checked' => TRUE],
        ],
      ],
      '#description' => $this->t('Available tokens: [applicant_name], [referee_name], [approval_link], [days_remaining], [expiry_date]'),
    ];

    // Token Reference
    $form['token_help'] = [
      '#type' => 'details',
      '#title' => $this->t('📝 Available Tokens'),
      '#open' => FALSE,
    ];

    $form['token_help']['tokens'] = [
      '#markup' => '
        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
          <p><strong>Common Tokens:</strong></p>
          <ul>
            <li><code>[applicant_name]</code> - Name of the applicant</li>
            <li><code>[applicant_email]</code> - Email of the applicant</li>
            <li><code>[webform_title]</code> - Name of the application form</li>
            <li><code>[referee_name]</code> - Name of the referee</li>
            <li><code>[referee_email]</code> - Email of the referee</li>
            <li><code>[referee_designation]</code> - Designation of the referee</li>
            <li><code>[approval_link]</code> - Unique approval link for the referee</li>
            <li><code>[expiry_days]</code> - Number of days before link expires</li>
            <li><code>[expiry_date]</code> - Formatted expiry date</li>
            <li><code>[days_remaining]</code> - Days remaining until expiry</li>
            <li><code>[site_name]</code> - Name of the website</li>
            <li><code>[site_url]</code> - URL of the website</li>
          </ul>
        </div>
      ',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('avt_internship.reference_settings')
      ->set('reference_email_subject', $form_state->getValue('reference_email_subject'))
      ->set('reference_email_body', $form_state->getValue('reference_email_body'))
      ->set('reference_email_from_name', $form_state->getValue('reference_email_from_name'))
      ->set('reference_email_from_address', $form_state->getValue('reference_email_from_address'))
      ->set('reference_link_expiry_days', $form_state->getValue('reference_link_expiry_days'))
      ->set('reference_link_expiry_warning_days', $form_state->getValue('reference_link_expiry_warning_days'))
      ->set('enable_auto_reminders', $form_state->getValue('enable_auto_reminders'))
      ->set('reminder_days_before_expiry', $form_state->getValue('reminder_days_before_expiry'))
      ->set('reminder_email_subject', $form_state->getValue('reminder_email_subject'))
      ->set('reminder_email_body', $form_state->getValue('reminder_email_body'))
      ->save();

    parent::submitForm($form, $form_state);
    
    $this->messenger()->addMessage($this->t('Reference approval settings have been saved successfully.'));
  }

  /**
   * Get default email body template.
   */
  protected function getDefaultEmailBody() {
    return "Dear [referee_name],

You have been requested to provide a reference for [applicant_name] ([applicant_email]) who has applied for an internship program at [site_name].

Application: [webform_title]
Referee Designation: [referee_designation]

Please click the link below to review the application and provide your reference:
[approval_link]

This link will expire in [expiry_days] days.

If you have any questions, please contact us.

Thank you for your time and consideration.

Best regards,
[site_name]
[site_url]";
  }

  /**
   * Get default reminder email body.
   */
  protected function getDefaultReminderBody() {
    return "Dear [referee_name],

This is a reminder that you have a pending reference approval request for [applicant_name].

Your approval link will expire in [days_remaining] days (on [expiry_date]).

Please click the link below to complete your reference:
[approval_link]

If you have any questions, please contact us.

Thank you,
[site_name]";
  }

}
