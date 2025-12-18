<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure email templates for all internship notifications.
 */
class EmailTemplateSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'avt_internship.email_templates',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_email_templates_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.email_templates');

    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    
    $form['intro'] = [
      '#markup' => '<div class="alert alert-info mb-4" role="alert">
        <h5 class="alert-heading"><i class="bi bi-envelope-fill"></i> Email Template Management</h5>
        <p class="mb-2">Configure all email templates and settings from this central location. Use tokens for dynamic content.</p>
        <hr>
        <p class="mb-0"><strong>Available Tokens:</strong> <code>[student_name]</code>, <code>[student_email]</code>, <code>[expiry_date]</code>, <code>[acceptance_url]</code>, <code>[document_number]</code>, <code>[faculty_name]</code>, <code>[approval_link]</code>, <code>[referee_name]</code>, <code>[site_name]</code>, <code>[site_url]</code></p>
      </div>',
    ];

    $form['accordion_wrapper'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['accordion'],
        'id' => 'emailTemplateAccordion',
      ],
    ];

    // ==========================================================================
    // OFFER LETTER EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['offer_letters'] = [
      '#type' => 'details',
      '#title' => $this->t('📄 Offer Letter Emails'),
      '#open' => TRUE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['offer_letters']['offer_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Subject'),
      '#default_value' => $config->get('offer_email_subject') ?? 'Internship Offer Letter from IIST',
      '#required' => TRUE,
      '#description' => $this->t('Subject line for offer letter emails. Tokens: [student_name], [document_number]'),
    ];

    $form['accordion_wrapper']['offer_letters']['offer_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Email Body'),
      '#default_value' => $config->get('offer_email_body') ?? $this->getDefaultOfferEmailBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Email body in HTML format. Available tokens: [student_name], [document_number], [expiry_date], [acceptance_url], [site_name], [site_url]'),
    ];

    $form['accordion_wrapper']['offer_letters']['offer_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Offer Expiry Days'),
      '#default_value' => $config->get('offer_expiry_days') ?? 7,
      '#min' => 1,
      '#max' => 365,
      '#required' => TRUE,
      '#description' => $this->t('Number of days before the offer expires (default: 7 days)'),
    ];

    $form['accordion_wrapper']['offer_letters']['offer_max_resends'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum Resend Count'),
      '#default_value' => $config->get('offer_max_resends') ?? 3,
      '#min' => 1,
      '#max' => 10,
      '#required' => TRUE,
      '#description' => $this->t('Maximum number of times an offer can be resent (default: 3)'),
    ];

    // ==========================================================================
    // OFFER RESEND EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['offer_resend'] = [
      '#type' => 'details',
      '#title' => $this->t('🔄 Offer Resend Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['offer_resend']['resend_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Resend Email Subject'),
      '#default_value' => $config->get('resend_email_subject') ?? 'Reminder: Internship Offer Letter from IIST',
      '#required' => TRUE,
      '#description' => $this->t('Subject for resent offer emails'),
    ];

    $form['accordion_wrapper']['offer_resend']['resend_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Resend Email Body'),
      '#default_value' => $config->get('resend_email_body') ?? $this->getDefaultResendEmailBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Email body for resent offers. Same tokens as offer letters.'),
    ];

    // ==========================================================================
    // REFERENCE APPROVAL EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['reference_approval'] = [
      '#type' => 'details',
      '#title' => $this->t('✍️ Reference Approval Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['reference_approval']['reference_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reference Request Subject'),
      '#default_value' => $config->get('reference_email_subject') ?? 'Reference Approval Request - [student_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [student_name], [referee_name]'),
    ];

    $form['accordion_wrapper']['reference_approval']['reference_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Reference Request Body'),
      '#default_value' => $config->get('reference_email_body') ?? $this->getDefaultReferenceEmailBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [referee_name], [student_name], [student_email], [approval_link], [expiry_days], [referee_designation]'),
    ];

    $form['accordion_wrapper']['reference_approval']['reference_link_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Reference Link Expiry Days'),
      '#default_value' => $config->get('reference_link_expiry_days') ?? 14,
      '#min' => 1,
      '#max' => 90,
      '#required' => TRUE,
      '#description' => $this->t('Number of days before the reference approval link expires.'),
    ];

    $form['accordion_wrapper']['reference_approval']['reference_confirmation_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reference Confirmation Subject'),
      '#default_value' => $config->get('reference_confirmation_subject') ?? 'Confirmation: Your Reference Approval Submitted',
      '#required' => TRUE,
      '#description' => $this->t('Email sent to referee after they submit their approval. Tokens: [referee_name], [student_name], [decision_text]'),
    ];

    $form['accordion_wrapper']['reference_approval']['reference_confirmation_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Reference Confirmation Body'),
      '#default_value' => $config->get('reference_confirmation_body') ?? $this->getDefaultReferenceConfirmationBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [referee_name], [student_name], [decision_text], [decision_color], [submission_date]'),
    ];

    // ==========================================================================
    // FACULTY NOTIFICATION EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['faculty_notification'] = [
      '#type' => 'details',
      '#title' => $this->t('👨‍🏫 Faculty Notification Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['faculty_notification']['faculty_notification_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Faculty Notification Subject'),
      '#default_value' => $config->get('faculty_notification_subject') ?? 'New Internship Application - Student Selected Your Topic',
      '#required' => TRUE,
      '#description' => $this->t('Subject when student applies and selects faculty'),
    ];

    $form['accordion_wrapper']['faculty_notification']['faculty_notification_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Faculty Notification Body'),
      '#default_value' => $config->get('faculty_notification_body') ?? $this->getDefaultFacultyNotificationBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [faculty_name], [student_name], [student_email], [student_institution], [topics_list], [dashboard_url]'),
    ];

    // ==========================================================================
    // DEAN NOTIFICATIONS
    // ==========================================================================
    $form['accordion_wrapper']['dean_notification'] = [
      '#type' => 'details',
      '#title' => $this->t('👨‍💼 Dean Notification Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['dean_notification']['dean_new_application_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('New Application Subject'),
      '#default_value' => $config->get('dean_new_application_subject') ?? 'New Internship Application Submitted',
      '#description' => $this->t('Email sent to dean when new application arrives'),
    ];

    $form['accordion_wrapper']['dean_notification']['dean_new_application_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('New Application Body'),
      '#default_value' => $config->get('dean_new_application_body') ?? $this->getDefaultDeanNotificationBody(),
      '#format' => 'full_html',
      '#description' => $this->t('Tokens: [student_name], [student_email], [submission_id], [webform_title]'),
    ];

    // ==========================================================================
    // TOPIC SUBMISSION PERIOD NOTIFICATIONS
    // ==========================================================================
    $form['accordion_wrapper']['topic_period_notification'] = [
      '#type' => 'details',
      '#title' => $this->t('📅 Topic Submission Period Notifications'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['topic_period_notification']['info'] = [
      '#markup' => '<div class="alert alert-info mb-3">
        <strong><i class="fas fa-info-circle"></i> About Topic Period Notifications</strong>
        <p class="mb-0 mt-2">These emails are sent to all faculty members when a new topic submission period is created or updated. Faculty will be notified about the opening dates and can submit their research topics for student internships.</p>
      </div>',
    ];

    $form['accordion_wrapper']['topic_period_notification']['topic_period_new_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('New Period Email Subject'),
      '#default_value' => $config->get('topic_period_new_subject') ?? 'New Topic Submission Period Open: [period_title]',
      '#required' => TRUE,
      '#description' => $this->t('Subject line when a new topic submission period is created. Tokens: [period_title], [academic_year], [site_name]'),
    ];

    $form['accordion_wrapper']['topic_period_notification']['topic_period_new_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('New Period Email Body'),
      '#default_value' => $config->get('topic_period_new_body') ?? $this->getDefaultNewPeriodEmailBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Email sent when new period is created. Tokens: [faculty_name], [period_title], [academic_year], [start_date], [end_date], [description], [submission_url], [site_name], [site_url]'),
    ];

    $form['accordion_wrapper']['topic_period_notification']['topic_period_update_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Period Update Email Subject'),
      '#default_value' => $config->get('topic_period_update_subject') ?? 'Topic Submission Period Updated: [period_title]',
      '#required' => TRUE,
      '#description' => $this->t('Subject line when a period is updated. Tokens: [period_title], [academic_year], [site_name]'),
    ];

    $form['accordion_wrapper']['topic_period_notification']['topic_period_update_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Period Update Email Body'),
      '#default_value' => $config->get('topic_period_update_body') ?? $this->getDefaultUpdatePeriodEmailBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Email sent when period is updated. Tokens: [faculty_name], [period_title], [academic_year], [start_date], [end_date], [description], [submission_url], [site_name], [site_url]'),
    ];

    // ==========================================================================
    // ACCEPTANCE CONFIRMATION EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['acceptance_confirmation'] = [
      '#type' => 'details',
      '#title' => $this->t('✅ Acceptance Confirmation Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['acceptance_confirmation']['acceptance_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Acceptance Confirmation Subject'),
      '#default_value' => $config->get('acceptance_email_subject') ?? 'Internship Offer Accepted - Next Steps',
      '#required' => TRUE,
      '#description' => $this->t('Email sent after student accepts offer'),
    ];

    $form['accordion_wrapper']['acceptance_confirmation']['acceptance_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Acceptance Confirmation Body'),
      '#default_value' => $config->get('acceptance_email_body') ?? $this->getDefaultAcceptanceEmailBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [student_name], [joining_date], [coordinator_email], [site_name]'),
    ];

    // ==========================================================================
    // REJECTION NOTIFICATION EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['rejection_notification'] = [
      '#type' => 'details',
      '#title' => $this->t('❌ Rejection Notification Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['rejection_notification']['rejection_email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Rejection Email Subject'),
      '#default_value' => $config->get('rejection_email_subject') ?? 'Internship Application Status Update',
      '#description' => $this->t('Email sent when application is rejected'),
    ];

    $form['accordion_wrapper']['rejection_notification']['rejection_email_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Rejection Email Body'),
      '#default_value' => $config->get('rejection_email_body') ?? $this->getDefaultRejectionEmailBody(),
      '#format' => 'full_html',
      '#description' => $this->t('Tokens: [student_name], [rejection_reason], [site_name]'),
    ];

    // ==========================================================================
    // GLOBAL EMAIL SETTINGS
    // ==========================================================================
    $form['accordion_wrapper']['global_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('🌐 Global Email Settings'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['global_settings']['from_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('From Name'),
      '#default_value' => $config->get('from_name') ?? 'IIST Internship Portal',
      '#description' => $this->t('Default sender name for all emails'),
    ];

    $form['accordion_wrapper']['global_settings']['from_email'] = [
      '#type' => 'email',
      '#title' => $this->t('From Email Address'),
      '#default_value' => $config->get('from_email') ?? \Drupal::config('system.site')->get('mail'),
      '#description' => $this->t('Default sender email address'),
    ];

    $form['accordion_wrapper']['global_settings']['reply_to_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Reply-To Email'),
      '#default_value' => $config->get('reply_to_email') ?? '',
      '#description' => $this->t('Email address for replies (optional)'),
    ];

    $form['accordion_wrapper']['global_settings']['cc_dean_on_applications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('CC Dean on new applications'),
      '#default_value' => $config->get('cc_dean_on_applications') ?? FALSE,
      '#description' => $this->t('Automatically CC dean on all new application notifications'),
    ];

    $form['accordion_wrapper']['global_settings']['dean_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Dean Email Address'),
      '#default_value' => $config->get('dean_email') ?? '',
      '#description' => $this->t('Dean email for CC (if enabled above)'),
      '#states' => [
        'visible' => [
          ':input[name="cc_dean_on_applications"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="cc_dean_on_applications"]' => ['checked' => TRUE],
        ],
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.email_templates');
    
    // Save all form values
    $values = $form_state->getValues();
    
    // Offer Letter Settings
    $config->set('offer_email_subject', $values['offer_email_subject']);
    $config->set('offer_email_body', is_array($values['offer_email_body']) ? $values['offer_email_body']['value'] : $values['offer_email_body']);
    $config->set('offer_expiry_days', $values['offer_expiry_days']);
    $config->set('offer_max_resends', $values['offer_max_resends']);
    
    // Offer Resend Settings
    $config->set('resend_email_subject', $values['resend_email_subject']);
    $config->set('resend_email_body', is_array($values['resend_email_body']) ? $values['resend_email_body']['value'] : $values['resend_email_body']);
    
    // Reference Approval Settings
    $config->set('reference_email_subject', $values['reference_email_subject']);
    $config->set('reference_email_body', is_array($values['reference_email_body']) ? $values['reference_email_body']['value'] : $values['reference_email_body']);
    $config->set('reference_link_expiry_days', $values['reference_link_expiry_days']);
    $config->set('reference_confirmation_subject', $values['reference_confirmation_subject']);
    $config->set('reference_confirmation_body', is_array($values['reference_confirmation_body']) ? $values['reference_confirmation_body']['value'] : $values['reference_confirmation_body']);
    
    // Faculty Notification Settings
    $config->set('faculty_notification_subject', $values['faculty_notification_subject']);
    $config->set('faculty_notification_body', is_array($values['faculty_notification_body']) ? $values['faculty_notification_body']['value'] : $values['faculty_notification_body']);
    
    // Dean Notification Settings
    $config->set('dean_new_application_subject', $values['dean_new_application_subject']);
    $config->set('dean_new_application_body', is_array($values['dean_new_application_body']) ? $values['dean_new_application_body']['value'] : $values['dean_new_application_body']);
    
    // Acceptance Confirmation Settings
    $config->set('acceptance_email_subject', $values['acceptance_email_subject']);
    $config->set('acceptance_email_body', is_array($values['acceptance_email_body']) ? $values['acceptance_email_body']['value'] : $values['acceptance_email_body']);
    
    // Rejection Notification Settings
    $config->set('rejection_email_subject', $values['rejection_email_subject']);
    $config->set('rejection_email_body', is_array($values['rejection_email_body']) ? $values['rejection_email_body']['value'] : $values['rejection_email_body']);
    
    // Global Settings
    $config->set('from_name', $values['from_name']);
    $config->set('from_email', $values['from_email']);
    $config->set('reply_to_email', $values['reply_to_email']);
    $config->set('cc_dean_on_applications', $values['cc_dean_on_applications']);
    $config->set('dean_email', $values['dean_email']);
    
    $config->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Get default offer email body template.
   */
  private function getDefaultOfferEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
    <h2>Internship Offer Letter</h2>
  </div>
  
  <div style="padding: 30px; background: #f8f9fa;">
    <p>Dear <strong>[student_name]</strong>,</p>
    
    <p>Congratulations! We are pleased to offer you an internship position at <strong>[site_name]</strong>.</p>
    
    <div style="background: white; padding: 20px; border-left: 4px solid #667eea; margin: 20px 0;">
      <h3>Offer Details</h3>
      <p><strong>Document Number:</strong> [document_number]</p>
      <p><strong>Offer Expires:</strong> [expiry_date]</p>
    </div>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[acceptance_url]" style="background: #28a745; color: white; padding: 15px 40px; text-decoration: none; border-radius: 5px; display: inline-block;">
        Review & Accept Offer
      </a>
    </div>
    
    <p>Please review the attached offer letter and respond before <strong>[expiry_date]</strong>.</p>
  </div>
</div>';
  }

  /**
   * Get default resend email body template.
   */
  private function getDefaultResendEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #ffc107; color: #000; padding: 20px; text-align: center;">
    <h2>⏰ Reminder: Internship Offer</h2>
  </div>
  
  <div style="padding: 30px;">
    <p>Dear <strong>[student_name]</strong>,</p>
    
    <p>This is a reminder about your pending internship offer from <strong>[site_name]</strong>.</p>
    
    <p>Your offer will expire on <strong>[expiry_date]</strong>. Please respond as soon as possible.</p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[acceptance_url]" style="background: #28a745; color: white; padding: 15px 40px; text-decoration: none; border-radius: 5px;">
        Review & Accept Offer
      </a>
    </div>
  </div>
</div>';
  }

  /**
   * Get default reference email body template.
   */
  private function getDefaultReferenceEmailBody() {
    return '<p>Dear <strong>[referee_name]</strong>,</p>

<p>You have been requested to provide a reference for <strong>[student_name]</strong> ([student_email]) who has applied for an internship program at [site_name].</p>

<p><strong>Your Designation:</strong> [referee_designation]</p>

<p>Please click the link below to review the application and provide your reference:</p>

<p><a href="[approval_link]">[approval_link]</a></p>

<p>This link will expire in <strong>[expiry_days] days</strong>.</p>

<p>If you have any questions, please contact us.</p>

<p>Thank you for your time and consideration.</p>

<p>Best regards,<br>[site_name]</p>';
  }

  /**
   * Get default reference confirmation email body.
   */
  private function getDefaultReferenceConfirmationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
    <h2>✓ Reference Approval Submitted</h2>
  </div>
  
  <div style="padding: 20px; background: #f8f9fa;">
    <p>Dear <strong>[referee_name]</strong>,</p>
    
    <p>Thank you for submitting your reference approval. Your response has been recorded.</p>
    
    <div style="background: white; padding: 20px; border-left: 4px solid [decision_color]; margin: 20px 0;">
      <h4>Approval Details:</h4>
      <p><strong>Decision:</strong> <span style="color: [decision_color];">[decision_text]</span></p>
      <p><strong>Submitted:</strong> [submission_date]</p>
    </div>
    
    <p>The internship team will review your input along with the complete application.</p>
    
    <p>Thank you for your time and support.</p>
    
    <hr style="border: none; border-top: 1px solid #ddd; margin: 30px 0;">
    
    <p style="font-size: 12px; color: #666;">
      <strong>IIST Internship Team</strong><br>
      Indian Institute of Space Science and Technology
    </p>
  </div>
</div>';
  }

  /**
   * Get default faculty notification body template.
   */
  private function getDefaultFacultyNotificationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <h2>New Internship Application</h2>
  
  <p>Dear <strong>[faculty_name]</strong>,</p>
  
  <p>A student has applied for an internship and selected your topic(s).</p>
  
  <div style="background: #f8f9fa; padding: 20px; margin: 20px 0; border-left: 4px solid #007bff;">
    <h3>Student Information</h3>
    <p><strong>Name:</strong> [student_name]</p>
    <p><strong>Email:</strong> [student_email]</p>
    <p><strong>Institution:</strong> [student_institution]</p>
    <p><strong>Selected Topics:</strong> [topics_list]</p>
  </div>
  
  <p><a href="[dashboard_url]">View in Faculty Dashboard</a></p>
  
  <p>Please review the application and provide your feedback.</p>
</div>';
  }

  /**
   * Get default dean notification body template.
   */
  private function getDefaultDeanNotificationBody() {
    return '<p>Dear Dean,</p>

<p>A new internship application has been submitted.</p>

<p><strong>Applicant:</strong> [student_name] ([student_email])</p>
<p><strong>Application ID:</strong> [submission_id]</p>
<p><strong>Program:</strong> [webform_title]</p>

<p>Please review the application in the Dean Dashboard.</p>

<p>Best regards,<br>Internship Portal</p>';
  }

  /**
   * Get default acceptance email body template.
   */
  private function getDefaultAcceptanceEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #28a745; color: white; padding: 20px; text-align: center;">
    <h2>✅ Offer Accepted - Next Steps</h2>
  </div>
  
  <div style="padding: 30px;">
    <p>Dear <strong>[student_name]</strong>,</p>
    
    <p>Thank you for accepting the internship offer at <strong>[site_name]</strong>!</p>
    
    <h3>Next Steps:</h3>
    <ol>
      <li>Note your joining date: <strong>[joining_date]</strong></li>
      <li>Prepare necessary documents</li>
      <li>Contact the coordinator if you have questions: [coordinator_email]</li>
    </ol>
    
    <p>We look forward to welcoming you!</p>
  </div>
</div>';
  }

  /**
   * Get default rejection email body template.
   */
  private function getDefaultRejectionEmailBody() {
    return '<p>Dear <strong>[student_name]</strong>,</p>

<p>Thank you for your interest in the internship program at [site_name].</p>

<p>After careful review, we regret to inform you that we are unable to offer you a position at this time.</p>

<p><strong>Reason:</strong> [rejection_reason]</p>

<p>We encourage you to apply again in the future.</p>

<p>Best wishes for your academic and professional endeavors.</p>

<p>Sincerely,<br>[site_name]</p>';
  }

  /**
   * Get default email body for new topic submission period.
   */
  private function getDefaultNewPeriodEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #17a2b8; color: white; padding: 20px; text-align: center;">
    <h2>📝 New Topic Submission Period</h2>
  </div>
  
  <div style="padding: 30px; background: #f8f9fa;">
    <p>Dear <strong>[faculty_name]</strong>,</p>
    
    <p>A new topic submission period has been opened for the <strong>[period_title]</strong> program.</p>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
      <h3 style="color: #17a2b8; margin-top: 0;">Period Details</h3>
      <p><strong>Program:</strong> [period_title]</p>
      <p><strong>Academic Year:</strong> [academic_year]</p>
      <p><strong>Submission Opens:</strong> [start_date]</p>
      <p><strong>Submission Closes:</strong> [end_date]</p>
      <p><strong>Additional Information:</strong><br>[description]</p>
    </div>
    
    <p>You can now submit research topics for student internships during this period.</p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[submission_url]" style="background: #17a2b8; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Submit Topics Now</a>
    </div>
    
    <p style="font-size: 14px; color: #666;">
      <strong>Important:</strong> Please submit your topics before the deadline. Topics submitted after the end date will not be accepted.
    </p>
  </div>
  
  <div style="background: #e9ecef; padding: 15px; text-align: center; font-size: 12px; color: #666;">
    <p style="margin: 0;">This is an automated notification from [site_name]</p>
    <p style="margin: 5px 0 0 0;"><a href="[site_url]" style="color: #17a2b8;">[site_url]</a></p>
  </div>
</div>';
  }

  /**
   * Get default email body for topic submission period update.
   */
  private function getDefaultUpdatePeriodEmailBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #fd9226; color: white; padding: 20px; text-align: center;">
    <h2>🔔 Topic Submission Period Updated</h2>
  </div>
  
  <div style="padding: 30px; background: #f8f9fa;">
    <p>Dear <strong>[faculty_name]</strong>,</p>
    
    <p>The topic submission period for <strong>[period_title]</strong> has been updated.</p>
    
    <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
      <h3 style="color: #fd9226; margin-top: 0;">Updated Period Details</h3>
      <p><strong>Program:</strong> [period_title]</p>
      <p><strong>Academic Year:</strong> [academic_year]</p>
      <p><strong>Submission Opens:</strong> [start_date]</p>
      <p><strong>Submission Closes:</strong> [end_date]</p>
      <p><strong>Additional Information:</strong><br>[description]</p>
    </div>
    
    <p>Please review the updated details and submit your topics accordingly.</p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[submission_url]" style="background: #fd9226; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">View Submission Period</a>
    </div>
  </div>
  
  <div style="background: #e9ecef; padding: 15px; text-align: center; font-size: 12px; color: #666;">
    <p style="margin: 0;">This is an automated notification from [site_name]</p>
    <p style="margin: 5px 0 0 0;"><a href="[site_url]" style="color: #fd9226;">[site_url]</a></p>
  </div>
</div>';
  }

}
