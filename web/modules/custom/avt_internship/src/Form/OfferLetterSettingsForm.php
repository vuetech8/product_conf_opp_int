<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure offer letter system settings.
 */
class OfferLetterSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.offer_letter_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_offer_letter_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.offer_letter_settings');

    $form['intro'] = [
      '#markup' => '<div class="messages messages--status">' .
        '<h3>⚙️ Offer Letter System Configuration</h3>' .
        '<p>Configure all aspects of the offer letter system including email templates, expiry settings, resend limits, and more.</p>' .
        '</div>',
    ];

    // EMAIL SETTINGS
    $form['email_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('📧 Email Settings'),
      '#open' => TRUE,
    ];

    $form['email_settings']['offer_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Initial Offer Email Subject'),
      '#default_value' => $config->get('offer_email_subject') ?? 'Internship Offer Letter - IIST',
      '#description' => $this->t('Subject line for initial offer emails.'),
      '#required' => TRUE,
    ];

    $form['email_settings']['resend_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Resend Offer Email Subject'),
      '#default_value' => $config->get('resend_email_subject') ?? '[RESENT] Internship Offer Letter - IIST (Action Required)',
      '#required' => TRUE,
    ];

    $form['email_settings']['sender_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Sender Name'),
      '#default_value' => $config->get('sender_name') ?? 'IIST Dean Office',
      '#description' => $this->t('Name that appears as sender in emails.'),
    ];

    $form['email_settings']['sender_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Sender Address'),
      '#default_value' => $config->get('sender_email') ?? 'dean@iist.ac.in',
      '#description' => $this->t('Email address used as sender.'),
    ];

    $form['email_settings']['reply_to_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Reply-To Email Address'),
      '#default_value' => $config->get('reply_to_email') ?? 'dean@iist.ac.in',
      '#description' => $this->t('Email where replies should go.'),
    ];

    $form['email_settings']['cc_emails'] = [
      '#type' => 'textarea',
      '#title' => $this->t('CC Email Addresses'),
      '#default_value' => $config->get('cc_emails') ?? '',
      '#description' => $this->t('One email per line. These will be CCed on all offer emails.'),
      '#rows' => 3,
    ];

    // EXPIRY & TIMING SETTINGS
    $form['expiry_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('⏰ Expiry & Timing Settings'),
      '#open' => TRUE,
    ];

    $form['expiry_settings']['default_expiry_days'] = [
      '#type' => 'select',
      '#title' => $this->t('Default Offer Expiry Duration'),
      '#options' => [
        7 => $this->t('7 Days'),
        10 => $this->t('10 Days'),
        15 => $this->t('15 Days (Recommended)'),
        21 => $this->t('21 Days'),
        30 => $this->t('30 Days'),
        45 => $this->t('45 Days'),
        60 => $this->t('60 Days'),
      ],
      '#default_value' => $config->get('default_expiry_days') ?? 15,
      '#description' => $this->t('Default duration before offer link expires.'),
      '#required' => TRUE,
    ];

    $form['expiry_settings']['allow_custom_expiry'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Allow Dean to set custom expiry when sending offers'),
      '#default_value' => $config->get('allow_custom_expiry') ?? TRUE,
      '#description' => $this->t('If enabled, Dean can override default expiry per offer.'),
    ];

    $form['expiry_settings']['grace_period_hours'] = [
      '#type' => 'number',
      '#title' => $this->t('Grace Period After Expiry (Hours)'),
      '#default_value' => $config->get('grace_period_hours') ?? 24,
      '#min' => 0,
      '#max' => 168,
      '#description' => $this->t('Students can still respond X hours after expiry (0 = no grace period).'),
    ];

    $form['expiry_settings']['auto_expire_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Automatic Expiry'),
      '#default_value' => $config->get('auto_expire_enabled') ?? TRUE,
      '#description' => $this->t('Cron will automatically mark expired offers.'),
    ];

    $form['expiry_settings']['cron_frequency'] = [
      '#type' => 'select',
      '#title' => $this->t('Expiry Check Frequency'),
      '#options' => [
        3600 => $this->t('Every Hour'),
        10800 => $this->t('Every 3 Hours'),
        21600 => $this->t('Every 6 Hours (Recommended)'),
        43200 => $this->t('Every 12 Hours'),
        86400 => $this->t('Once Daily'),
      ],
      '#default_value' => $config->get('cron_frequency') ?? 21600,
      '#states' => [
        'visible' => [
          ':input[name="auto_expire_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // RESEND SETTINGS
    $form['resend_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🔄 Resend Settings'),
      '#open' => TRUE,
    ];

    $form['resend_settings']['max_resend_limit'] = [
      '#type' => 'select',
      '#title' => $this->t('Maximum Resend Limit'),
      '#options' => [
        1 => $this->t('1 Resend'),
        2 => $this->t('2 Resends'),
        3 => $this->t('3 Resends (Recommended)'),
        4 => $this->t('4 Resends'),
        5 => $this->t('5 Resends'),
        999 => $this->t('Unlimited'),
      ],
      '#default_value' => $config->get('max_resend_limit') ?? 3,
      '#description' => $this->t('Maximum times an offer can be resent.'),
      '#required' => TRUE,
    ];

    $form['resend_settings']['resend_cooldown'] = [
      '#type' => 'number',
      '#title' => $this->t('Resend Cooldown Period (Minutes)'),
      '#default_value' => $config->get('resend_cooldown') ?? 0,
      '#min' => 0,
      '#description' => $this->t('Minimum time between resends to prevent accidental multiple sends. Set to 0 for no cooldown (recommended for immediate resends).'),
    ];

    $form['resend_settings']['resend_reasons'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Resend Reason Options'),
      '#default_value' => $config->get('resend_reasons') ?? 
        "expired|Offer expired - No response from student\n" .
        "not_received|Student didn't receive email\n" .
        "student_request|Student requested resend\n" .
        "technical_issue|Technical issue with email delivery\n" .
        "email_bounce|Email bounced back\n" .
        "other|Other reason (specify)",
      '#description' => $this->t('One per line in format: <code>value|Label</code>'),
      '#rows' => 6,
    ];

    $form['resend_settings']['resend_default_expiry'] = [
      '#type' => 'select',
      '#title' => $this->t('Default Expiry for Resends'),
      '#options' => [
        7 => $this->t('7 Days'),
        10 => $this->t('10 Days'),
        15 => $this->t('15 Days (Recommended)'),
        21 => $this->t('21 Days'),
        30 => $this->t('30 Days'),
      ],
      '#default_value' => $config->get('resend_default_expiry') ?? 15,
      '#description' => $this->t('Default expiry when resending offers.'),
    ];

    $form['resend_settings']['invalidate_old_token'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Invalidate old token when resending'),
      '#default_value' => $config->get('invalidate_old_token') ?? TRUE,
      '#description' => $this->t('Recommended: Old link stops working when new one is sent.'),
    ];

    // REMINDER SETTINGS
    $form['reminder_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🔔 Reminder Email Settings'),
      '#open' => FALSE,
    ];

    $form['reminder_settings']['send_reminders'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Reminder Emails'),
      '#default_value' => $config->get('send_reminders') ?? TRUE,
      '#description' => $this->t('Send reminder emails before offer expires.'),
    ];

    $form['reminder_settings']['reminder_schedule'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Send Reminders At'),
      '#options' => [
        1 => $this->t('1 Day before expiry'),
        2 => $this->t('2 Days before expiry'),
        3 => $this->t('3 Days before expiry'),
        5 => $this->t('5 Days before expiry'),
        7 => $this->t('7 Days before expiry'),
      ],
      '#default_value' => $config->get('reminder_schedule') ?? [3],
      '#description' => $this->t('Select when to send reminder emails.'),
      '#states' => [
        'visible' => [
          ':input[name="send_reminders"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['reminder_settings']['reminder_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reminder Email Subject'),
      '#default_value' => $config->get('reminder_email_subject') ?? 'Reminder: Respond to Your Internship Offer - IIST',
      '#states' => [
        'visible' => [
          ':input[name="send_reminders"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // PDF SETTINGS
    $form['pdf_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('📄 Offer Letter PDF Settings'),
      '#open' => FALSE,
    ];

    $form['pdf_settings']['signatory_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Signatory Name'),
      '#default_value' => $config->get('signatory_name') ?? 'Dr. [Dean Name]',
      '#description' => $this->t('Name of person signing offer letters.'),
    ];

    $form['pdf_settings']['signatory_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Signatory Title'),
      '#default_value' => $config->get('signatory_title') ?? 'Dean (Student Affairs)',
      '#description' => $this->t('Official title of signatory.'),
    ];

    $form['pdf_settings']['required_documents_text'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Required Documents List'),
      '#default_value' => $config->get('required_documents_text') ?? 
        "- No Objection Certificate (NOC) from your institution\n" .
        "- Copy of ID proof\n" .
        "- Medical fitness certificate\n" .
        "- Latest academic transcripts",
      '#description' => $this->t('List of documents students must submit if they accept.'),
      '#rows' => 5,
    ];

    // UI SETTINGS
    $form['ui_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🎨 UI & Display Settings'),
      '#open' => FALSE,
    ];

    $form['ui_settings']['date_format'] = [
      '#type' => 'select',
      '#title' => $this->t('Date Format'),
      '#options' => [
        'F d, Y' => date('F d, Y'),
        'd/m/Y' => date('d/m/Y'),
        'm/d/Y' => date('m/d/Y'),
        'Y-m-d' => date('Y-m-d'),
        'd-M-Y' => date('d-M-Y'),
      ],
      '#default_value' => $config->get('date_format') ?? 'F d, Y',
      '#description' => $this->t('Date format used in emails and PDFs.'),
    ];

    $form['ui_settings']['datetime_format'] = [
      '#type' => 'select',
      '#title' => $this->t('Date & Time Format'),
      '#options' => [
        'F d, Y \a\t h:i A' => date('F d, Y \a\t h:i A'),
        'd/m/Y H:i' => date('d/m/Y H:i'),
        'Y-m-d H:i:s' => date('Y-m-d H:i:s'),
      ],
      '#default_value' => $config->get('datetime_format') ?? 'F d, Y \a\t h:i A',
    ];

    // SECURITY SETTINGS
    $form['security_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🔒 Security Settings'),
      '#open' => FALSE,
    ];

    $form['security_settings']['token_length'] = [
      '#type' => 'select',
      '#title' => $this->t('Token Security Level'),
      '#options' => [
        32 => $this->t('Standard (32 characters)'),
        64 => $this->t('High (64 characters) - Recommended'),
        128 => $this->t('Very High (128 characters)'),
      ],
      '#default_value' => $config->get('token_length') ?? 64,
      '#description' => $this->t('Length of secure acceptance link tokens.'),
    ];

    $form['security_settings']['track_ip'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Track IP Address on Acceptance/Rejection'),
      '#default_value' => $config->get('track_ip') ?? TRUE,
      '#description' => $this->t('Record IP address when student responds to offer.'),
    ];

    $form['security_settings']['log_access'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Log All Offer Link Access'),
      '#default_value' => $config->get('log_access') ?? FALSE,
      '#description' => $this->t('Log every time someone views offer acceptance page (useful for debugging).'),
    ];

    $form['security_settings']['require_confirmation'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Require Confirmation Click for Accept/Reject'),
      '#default_value' => $config->get('require_confirmation') ?? TRUE,
      '#description' => $this->t('Show confirmation dialog before accepting/rejecting offer.'),
    ];

    $form['security_settings']['rate_limit_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Rate Limiting'),
      '#default_value' => $config->get('rate_limit_enabled') ?? TRUE,
      '#description' => $this->t('Prevent multiple rapid requests from same IP.'),
    ];

    $form['security_settings']['rate_limit_attempts'] = [
      '#type' => 'number',
      '#title' => $this->t('Max Attempts Per Hour'),
      '#default_value' => $config->get('rate_limit_attempts') ?? 10,
      '#min' => 1,
      '#max' => 100,
      '#states' => [
        'visible' => [
          ':input[name="rate_limit_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // NOTIFICATION SETTINGS
    $form['notification_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🔔 Admin Notification Settings'),
      '#open' => FALSE,
    ];

    $form['notification_settings']['notify_on_accept'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify admin when student accepts offer'),
      '#default_value' => $config->get('notify_on_accept') ?? TRUE,
    ];

    $form['notification_settings']['notify_on_reject'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify admin when student rejects offer'),
      '#default_value' => $config->get('notify_on_reject') ?? TRUE,
    ];

    $form['notification_settings']['notify_on_expire'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify admin when offer expires'),
      '#default_value' => $config->get('notify_on_expire') ?? FALSE,
    ];

    $form['notification_settings']['admin_notification_emails'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Admin Notification Email Addresses'),
      '#default_value' => $config->get('admin_notification_emails') ?? '',
      '#description' => $this->t('One email per line. These admins receive notifications.'),
      '#rows' => 3,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validate email addresses
    $sender_email = $form_state->getValue('sender_email');
    if ($sender_email && !filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('sender_email', $this->t('Invalid sender email address.'));
    }

    $reply_to_email = $form_state->getValue('reply_to_email');
    if ($reply_to_email && !filter_var($reply_to_email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('reply_to_email', $this->t('Invalid reply-to email address.'));
    }

    // Validate resend limit
    $max_resend = $form_state->getValue('max_resend_limit');
    if ($max_resend < 1) {
      $form_state->setErrorByName('max_resend_limit', $this->t('Resend limit must be at least 1.'));
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.offer_letter_settings');

    // Filter out unchecked reminder_schedule values
    $reminder_schedule = array_filter($form_state->getValue('reminder_schedule'));

    // Save all settings
    $config
      ->set('offer_email_subject', $form_state->getValue('offer_email_subject'))
      ->set('resend_email_subject', $form_state->getValue('resend_email_subject'))
      ->set('sender_name', $form_state->getValue('sender_name'))
      ->set('sender_email', $form_state->getValue('sender_email'))
      ->set('reply_to_email', $form_state->getValue('reply_to_email'))
      ->set('cc_emails', $form_state->getValue('cc_emails'))
      ->set('default_expiry_days', $form_state->getValue('default_expiry_days'))
      ->set('allow_custom_expiry', $form_state->getValue('allow_custom_expiry'))
      ->set('grace_period_hours', $form_state->getValue('grace_period_hours'))
      ->set('auto_expire_enabled', $form_state->getValue('auto_expire_enabled'))
      ->set('cron_frequency', $form_state->getValue('cron_frequency'))
      ->set('max_resend_limit', $form_state->getValue('max_resend_limit'))
      ->set('resend_cooldown', $form_state->getValue('resend_cooldown'))
      ->set('resend_reasons', $form_state->getValue('resend_reasons'))
      ->set('resend_default_expiry', $form_state->getValue('resend_default_expiry'))
      ->set('invalidate_old_token', $form_state->getValue('invalidate_old_token'))
      ->set('send_reminders', $form_state->getValue('send_reminders'))
      ->set('reminder_schedule', array_values($reminder_schedule))
      ->set('reminder_email_subject', $form_state->getValue('reminder_email_subject'))
      ->set('signatory_name', $form_state->getValue('signatory_name'))
      ->set('signatory_title', $form_state->getValue('signatory_title'))
      ->set('required_documents_text', $form_state->getValue('required_documents_text'))
      ->set('date_format', $form_state->getValue('date_format'))
      ->set('datetime_format', $form_state->getValue('datetime_format'))
      ->set('token_length', $form_state->getValue('token_length'))
      ->set('track_ip', $form_state->getValue('track_ip'))
      ->set('log_access', $form_state->getValue('log_access'))
      ->set('require_confirmation', $form_state->getValue('require_confirmation'))
      ->set('rate_limit_enabled', $form_state->getValue('rate_limit_enabled'))
      ->set('rate_limit_attempts', $form_state->getValue('rate_limit_attempts'))
      ->set('notify_on_accept', $form_state->getValue('notify_on_accept'))
      ->set('notify_on_reject', $form_state->getValue('notify_on_reject'))
      ->set('notify_on_expire', $form_state->getValue('notify_on_expire'))
      ->set('admin_notification_emails', $form_state->getValue('admin_notification_emails'))
      ->save();

    $this->messenger()->addStatus($this->t('✅ Offer letter settings have been saved successfully.'));

    parent::submitForm($form, $form_state);
  }

}
