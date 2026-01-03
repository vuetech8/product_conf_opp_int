<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure email templates for all opportunity notifications.
 */
class EmailTemplateSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'avt_opportunity.email_templates',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_opportunity_email_templates_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_opportunity.email_templates');

    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    
    // Add Bootstrap Icons CSS
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'link',
        '#attributes' => [
          'rel' => 'stylesheet',
          'href' => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css',
        ],
      ],
      'bootstrap_icons',
    ];
    
    // Add custom CSS for better accordion styling
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .email-template-form .accordion-item {
            border: 1px solid #dee2e6;
            border-radius: 8px !important;
            margin-bottom: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
          }
          .email-template-form .accordion-item summary {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 14px 20px;
            font-weight: 600;
            font-size: 1.05rem;
            border-bottom: 1px solid #dee2e6;
            cursor: pointer;
            transition: all 0.2s ease;
            list-style: none;
            display: flex;
            align-items: center;
            gap: 8px;
          }
          .email-template-form .accordion-item summary::-webkit-details-marker {
            display: none;
          }
          .email-template-form .accordion-item summary::before {
            content: "▶";
            font-size: 0.75rem;
            transition: transform 0.2s ease;
            margin-right: 8px;
          }
          .email-template-form .accordion-item[open] summary::before {
            transform: rotate(90deg);
          }
          .email-template-form .accordion-item summary:hover {
            background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
          }
          .email-template-form .accordion-item[open] summary {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            border-bottom-color: #0a58ca;
          }
          .email-template-form .accordion-item > .details-wrapper {
            padding: 20px;
            background: #fff;
          }
          .email-template-form .form-item {
            margin-bottom: 16px;
          }
          .email-template-form .form-item label {
            font-weight: 500;
            margin-bottom: 6px;
            display: block;
          }
          .email-template-form .description {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 4px;
          }
          .email-template-form input[type="text"],
          .email-template-form input[type="email"],
          .email-template-form input[type="number"] {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
          }
          .email-template-form input[type="text"]:focus,
          .email-template-form input[type="email"]:focus,
          .email-template-form input[type="number"]:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
            outline: none;
          }
          .email-template-intro {
            background: linear-gradient(135deg, #cff4fc 0%, #9eeaf9 100%);
            border: 1px solid #9eeaf9;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 24px;
          }
          .email-template-intro h5 {
            margin: 0 0 10px;
            color: #055160;
            font-weight: 600;
          }
          .email-template-intro p {
            margin: 0 0 10px;
            color: #055160;
          }
          .email-template-intro hr {
            border-color: rgba(5, 81, 96, 0.2);
            margin: 12px 0;
          }
          .email-template-intro code {
            background: rgba(5, 81, 96, 0.1);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.85rem;
            color: #055160;
          }
          .token-group {
            margin-bottom: 8px;
          }
          .token-label {
            font-weight: 500;
            color: #055160;
          }
          .email-section-icon {
            font-size: 1.2rem;
          }
          .form-submit {
            background: linear-gradient(135deg, #198754 0%, #157347 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
          }
          .form-submit:hover {
            background: linear-gradient(135deg, #157347 0%, #146c43 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.3);
          }
        ',
      ],
      'email_template_form_styles',
    ];
    
    $form['#attributes']['class'][] = 'email-template-form';

    $form['intro'] = [
      '#markup' => '<div class="email-template-intro">
        <h5><i class="bi bi-envelope-fill"></i> Email Template Management</h5>
        <p>Configure all email templates and settings from this central location. Use tokens for dynamic content.</p>
        <hr>
        <div class="token-group"><span class="token-label">Common:</span> <code>[site_name]</code>, <code>[site_url]</code></div>
        <div class="token-group"><span class="token-label">Candidate:</span> <code>[candidate_name]</code>, <code>[candidate_email]</code></div>
        <div class="token-group"><span class="token-label">Reference:</span> <code>[referee_name]</code>, <code>[feedback_url]</code>, <code>[expiry_days]</code></div>
        <div class="token-group"><span class="token-label">Offer:</span> <code>[post_title]</code>, <code>[department_name]</code>, <code>[expiry_date]</code>, <code>[accept_url]</code>, <code>[decline_url]</code></div>
      </div>',
    ];

    // ==========================================================================
    // VERIFICATION EMAIL
    // ==========================================================================
    $form['verification'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">✉️</span> User Verification Email'),
      '#description' => $this->t('Sent to new users to verify their email address.'),
      '#open' => TRUE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['verification']['verification_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Subject'),
      '#default_value' => $config->get('verification_email_subject') ?? 'Verify Your Email Address - IIST Opportunity Portal',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [site_name]'),
    ];

    $form['verification']['verification_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Email Body'),
      '#default_value' => $config->get('verification_email_body') ?? '',
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [verification_url], [site_name], [site_url]'),
    ];

    // ==========================================================================
    // REFERENCE APPROVAL EMAILS
    // ==========================================================================
    $form['reference'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">✍️</span> Reference Approval Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['reference']['reference_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reference Request Subject'),
      '#default_value' => $config->get('reference_email_subject') ?? 'Reference Request for [candidate_name] - IIST Opportunity Program',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [referee_name], [site_name]'),
    ];

    $form['reference']['reference_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Reference Request Body'),
      '#default_value' => $config->get('reference_email_body') ?? '',
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [referee_name], [candidate_name], [candidate_email], [post_title], [department_name], [feedback_url], [expiry_days], [site_name]'),
    ];

    $form['reference']['reference_link_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Reference Link Expiry (Days)'),
      '#default_value' => $config->get('reference_link_expiry_days') ?? 14,
      '#min' => 1,
      '#max' => 90,
      '#required' => TRUE,
      '#description' => $this->t('Number of days before the reference approval link expires.'),
    ];

    $form['reference']['reference_confirmation_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reference Confirmation Subject'),
      '#default_value' => $config->get('reference_confirmation_subject') ?? 'Reference Feedback Submitted Successfully',
      '#required' => TRUE,
      '#description' => $this->t('Email sent to referee after they submit their feedback.'),
    ];

    $form['reference']['reference_confirmation_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Reference Confirmation Body'),
      '#default_value' => $config->get('reference_confirmation_body') ?? '',
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [referee_name], [candidate_name], [decision_text], [decision_color], [submission_date]'),
    ];

    // ==========================================================================
    // OFFER LETTER EMAILS
    // ==========================================================================
    $form['offer'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">📄</span> Offer Letter Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['offer']['offer_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Offer Email Subject'),
      '#default_value' => $config->get('offer_email_subject') ?? 'Offer Letter - IIST Opportunity Program',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [post_title]'),
    ];

    $form['offer']['offer_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Offer Email Body'),
      '#default_value' => $config->get('offer_email_body') ?? '',
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [post_title], [department_name], [expiry_date], [accept_url], [decline_url], [custom_message], [site_name]'),
    ];

    $form['offer']['offer_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Offer Expiry (Days)'),
      '#default_value' => $config->get('offer_expiry_days') ?? 7,
      '#min' => 1,
      '#max' => 365,
      '#required' => TRUE,
      '#description' => $this->t('Number of days before the offer expires (default: 7 days).'),
    ];

    $form['offer']['offer_max_resends'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum Resend Count'),
      '#default_value' => $config->get('offer_max_resends') ?? 3,
      '#min' => 1,
      '#max' => 10,
      '#required' => TRUE,
      '#description' => $this->t('Maximum number of times an offer email can be resent (default: 3).'),
    ];

    // ==========================================================================
    // OFFER REMINDER EMAILS
    // ==========================================================================
    $form['reminder'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">⏰</span> Offer Reminder Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['reminder']['reminder_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reminder Email Subject'),
      '#default_value' => $config->get('reminder_email_subject') ?? 'Reminder: Offer Letter Response Required - IIST Opportunity',
      '#required' => TRUE,
    ];

    $form['reminder']['reminder_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Reminder Email Body'),
      '#default_value' => $config->get('reminder_email_body') ?? '',
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [post_title], [days_remaining], [expiry_date], [accept_url], [decline_url], [site_name]'),
    ];

    // ==========================================================================
    // ACCEPTANCE CONFIRMATION EMAILS
    // ==========================================================================
    $form['acceptance'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">✅</span> Acceptance Confirmation Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['acceptance']['acceptance_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Acceptance Email Subject'),
      '#default_value' => $config->get('acceptance_email_subject') ?? 'Offer Accepted - Welcome to IIST Opportunity Program',
      '#required' => TRUE,
    ];

    $form['acceptance']['acceptance_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Acceptance Email Body'),
      '#default_value' => $config->get('acceptance_email_body') ?? '',
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [candidate_name], [post_title], [site_name]'),
    ];

    // ==========================================================================
    // REJECTION NOTIFICATION EMAILS
    // ==========================================================================
    $form['rejection'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">❌</span> Rejection Notification Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['rejection']['rejection_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Rejection Email Subject'),
      '#default_value' => $config->get('rejection_email_subject') ?? 'Application Status Update - IIST Opportunity Program',
    ];

    $form['rejection']['rejection_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Rejection Email Body'),
      '#default_value' => $config->get('rejection_email_body') ?? '',
      '#format' => 'full_html',
      '#description' => $this->t('Tokens: [candidate_name], [rejection_reason], [site_name]'),
    ];

    // ==========================================================================
    // ADMIN NOTIFICATION EMAILS
    // ==========================================================================
    $form['admin_notification'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">👨‍💼</span> Admin Notification Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['admin_notification']['admin_new_application_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('New Application Subject'),
      '#default_value' => $config->get('admin_new_application_subject') ?? 'New Opportunity Application Submitted - [candidate_name]',
      '#description' => $this->t('Email sent to admin when new application arrives.'),
    ];

    $form['admin_notification']['admin_new_application_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('New Application Body'),
      '#default_value' => $config->get('admin_new_application_body') ?? '',
      '#format' => 'full_html',
      '#description' => $this->t('Tokens: [candidate_name], [candidate_email], [post_title], [department_name], [submission_date], [dashboard_url]'),
    ];

    // ==========================================================================
    // FACULTY NOTIFICATION EMAILS
    // ==========================================================================
    $form['faculty_notification'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">👨‍🏫</span> Faculty Notification Emails'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['faculty_notification']['faculty_notification_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Faculty Notification Subject'),
      '#default_value' => $config->get('faculty_notification_subject') ?? 'New Application - Candidate Selected You as Mentor',
      '#description' => $this->t('Email sent to faculty when a candidate selects them as mentor.'),
    ];

    $form['faculty_notification']['faculty_notification_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Faculty Notification Body'),
      '#default_value' => $config->get('faculty_notification_body') ?? '',
      '#format' => 'full_html',
      '#description' => $this->t('Tokens: [faculty_name], [candidate_name], [candidate_email], [post_title], [department_name], [dashboard_url]'),
    ];

    // ==========================================================================
    // GLOBAL EMAIL SETTINGS
    // ==========================================================================
    $form['global_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('<span class="email-section-icon">🌐</span> Global Email Settings'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item'],
      ],
    ];

    $form['global_settings']['from_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('From Name'),
      '#default_value' => $config->get('from_name') ?? 'IIST Opportunity Portal',
      '#description' => $this->t('Default sender name for all emails.'),
    ];

    $form['global_settings']['from_email'] = [
      '#type' => 'email',
      '#title' => $this->t('From Email Address'),
      '#default_value' => $config->get('from_email') ?? '',
      '#description' => $this->t('Default sender email address. Leave blank to use site email.'),
    ];

    $form['global_settings']['reply_to_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Reply-To Email'),
      '#default_value' => $config->get('reply_to_email') ?? '',
      '#description' => $this->t('Email address for replies (optional).'),
    ];

    $form['global_settings']['cc_admin_on_applications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('CC Admin on new applications'),
      '#default_value' => $config->get('cc_admin_on_applications') ?? FALSE,
      '#description' => $this->t('Automatically CC admin on all new application notifications.'),
    ];

    $form['global_settings']['admin_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Admin Email Address'),
      '#default_value' => $config->get('admin_email') ?? '',
      '#description' => $this->t('Admin email for notifications and CC (if enabled above).'),
      '#states' => [
        'visible' => [
          ':input[name="cc_admin_on_applications"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="cc_admin_on_applications"]' => ['checked' => TRUE],
        ],
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('avt_opportunity.email_templates');
    
    // Save all form values
    $values = $form_state->getValues();
    
    // Verification Email
    $config->set('verification_email_subject', $values['verification_email_subject']);
    $config->set('verification_email_body', is_array($values['verification_email_body']) ? $values['verification_email_body']['value'] : $values['verification_email_body']);
    
    // Reference Email
    $config->set('reference_email_subject', $values['reference_email_subject']);
    $config->set('reference_email_body', is_array($values['reference_email_body']) ? $values['reference_email_body']['value'] : $values['reference_email_body']);
    $config->set('reference_link_expiry_days', $values['reference_link_expiry_days']);
    $config->set('reference_confirmation_subject', $values['reference_confirmation_subject']);
    $config->set('reference_confirmation_body', is_array($values['reference_confirmation_body']) ? $values['reference_confirmation_body']['value'] : $values['reference_confirmation_body']);
    
    // Offer Email
    $config->set('offer_email_subject', $values['offer_email_subject']);
    $config->set('offer_email_body', is_array($values['offer_email_body']) ? $values['offer_email_body']['value'] : $values['offer_email_body']);
    $config->set('offer_expiry_days', $values['offer_expiry_days']);
    $config->set('offer_max_resends', $values['offer_max_resends']);
    
    // Reminder Email
    $config->set('reminder_email_subject', $values['reminder_email_subject']);
    $config->set('reminder_email_body', is_array($values['reminder_email_body']) ? $values['reminder_email_body']['value'] : $values['reminder_email_body']);
    
    // Acceptance Email
    $config->set('acceptance_email_subject', $values['acceptance_email_subject']);
    $config->set('acceptance_email_body', is_array($values['acceptance_email_body']) ? $values['acceptance_email_body']['value'] : $values['acceptance_email_body']);
    
    // Rejection Email
    $config->set('rejection_email_subject', $values['rejection_email_subject']);
    $config->set('rejection_email_body', is_array($values['rejection_email_body']) ? $values['rejection_email_body']['value'] : $values['rejection_email_body']);
    
    // Admin Notification Email
    $config->set('admin_new_application_subject', $values['admin_new_application_subject']);
    $config->set('admin_new_application_body', is_array($values['admin_new_application_body']) ? $values['admin_new_application_body']['value'] : $values['admin_new_application_body']);
    
    // Faculty Notification Email
    $config->set('faculty_notification_subject', $values['faculty_notification_subject']);
    $config->set('faculty_notification_body', is_array($values['faculty_notification_body']) ? $values['faculty_notification_body']['value'] : $values['faculty_notification_body']);
    
    // Global Settings
    $config->set('from_name', $values['from_name']);
    $config->set('from_email', $values['from_email']);
    $config->set('reply_to_email', $values['reply_to_email']);
    $config->set('cc_admin_on_applications', $values['cc_admin_on_applications']);
    $config->set('admin_email', $values['admin_email']);
    
    $config->save();

    parent::submitForm($form, $form_state);
    
    $this->messenger()->addStatus($this->t('Email template settings have been saved.'));
  }

}
