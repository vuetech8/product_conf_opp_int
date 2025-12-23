<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure email templates for all conference notifications.
 */
class EmailTemplateSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'avt_conference.email_templates',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_email_templates_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_conference.email_templates');

    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    
    $form['intro'] = [
      '#markup' => '<div class="alert alert-info mb-4" role="alert">
        <h5 class="alert-heading"><i class="bi bi-envelope-fill"></i> Email Template Management</h5>
        <p class="mb-2">Configure all email templates and settings from this central location. Use tokens for dynamic content.</p>
        <hr>
        <p class="mb-0"><strong>Common Tokens:</strong> <code>[conference_name]</code>, <code>[user_name]</code>, <code>[author_name]</code>, <code>[reviewer_name]</code>, <code>[abstract_title]</code>, <code>[review_link]</code>, <code>[deadline]</code>, <code>[site_name]</code></p>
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
    // ABSTRACT REVIEW EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['review_emails'] = [
      '#type' => 'details',
      '#title' => $this->t('📝 Abstract Review Emails'),
      '#open' => TRUE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['review_emails']['review_invitation_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Review Invitation Subject'),
      '#default_value' => $config->get('review_invitation_subject') ?? 'Review Invitation - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [reviewer_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_invitation_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Review Invitation Body'),
      '#default_value' => $config->get('review_invitation_body') ?? $this->getDefaultReviewInvitationBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [reviewer_name], [conference_name], [abstract_title], [review_link], [deadline], [personal_message]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_reminder_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Review Reminder Subject'),
      '#default_value' => $config->get('review_reminder_subject') ?? 'Review Reminder - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [reviewer_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_reminder_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Review Reminder Body'),
      '#default_value' => $config->get('review_reminder_body') ?? $this->getDefaultReviewReminderBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [reviewer_name], [conference_name], [abstract_title], [review_link], [days_remaining]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_completed_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Review Completed Subject'),
      '#default_value' => $config->get('review_completed_subject') ?? 'Review Submitted - Thank You',
      '#required' => TRUE,
      '#description' => $this->t('Confirmation email to reviewer. Tokens: [reviewer_name]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_completed_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Review Completed Body'),
      '#default_value' => $config->get('review_completed_body') ?? $this->getDefaultReviewCompletedBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [reviewer_name], [conference_name], [abstract_title], [recommendation]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_declined_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Review Declined Subject (Admin Notification)'),
      '#default_value' => $config->get('review_declined_subject') ?? 'Review Declined - [reviewer_name]',
      '#required' => TRUE,
      '#description' => $this->t('Sent to admin when reviewer declines. Tokens: [reviewer_name]'),
    ];

    $form['accordion_wrapper']['review_emails']['review_declined_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Review Declined Body'),
      '#default_value' => $config->get('review_declined_body') ?? $this->getDefaultReviewDeclinedBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [reviewer_name], [reviewer_email], [conference_name], [abstract_title], [decline_reason]'),
    ];

    // ==========================================================================
    // ABSTRACT DECISION EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['decision_emails'] = [
      '#type' => 'details',
      '#title' => $this->t('✅ Abstract Decision Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['decision_emails']['decision_accept_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Acceptance Subject'),
      '#default_value' => $config->get('decision_accept_subject') ?? 'Abstract Accepted - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [conference_name], [author_name]'),
    ];

    $form['accordion_wrapper']['decision_emails']['decision_accept_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Acceptance Body'),
      '#default_value' => $config->get('decision_accept_body') ?? $this->getDefaultDecisionAcceptBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [author_name], [conference_name], [abstract_title], [decision_comments], [presentation_type]'),
    ];

    $form['accordion_wrapper']['decision_emails']['decision_reject_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Rejection Subject'),
      '#default_value' => $config->get('decision_reject_subject') ?? 'Abstract Decision - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [conference_name], [author_name]'),
    ];

    $form['accordion_wrapper']['decision_emails']['decision_reject_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Rejection Body'),
      '#default_value' => $config->get('decision_reject_body') ?? $this->getDefaultDecisionRejectBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [author_name], [conference_name], [abstract_title], [decision_comments]'),
    ];

    $form['accordion_wrapper']['decision_emails']['decision_revision_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Revision Required Subject'),
      '#default_value' => $config->get('decision_revision_subject') ?? 'Abstract Revision Required - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [conference_name], [author_name]'),
    ];

    $form['accordion_wrapper']['decision_emails']['decision_revision_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Revision Required Body'),
      '#default_value' => $config->get('decision_revision_body') ?? $this->getDefaultDecisionRevisionBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [author_name], [conference_name], [abstract_title], [revision_instructions], [revision_deadline]'),
    ];

    // ==========================================================================
    // PAYMENT EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['payment_emails'] = [
      '#type' => 'details',
      '#title' => $this->t('💳 Payment Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['payment_emails']['payment_confirmation_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Submitted Subject'),
      '#default_value' => $config->get('payment_confirmation_subject') ?? 'Payment Submitted - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_confirmation_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Payment Submitted Body'),
      '#default_value' => $config->get('payment_confirmation_body') ?? $this->getDefaultPaymentConfirmationBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [amount], [transaction_id], [payment_date]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_verified_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Verified Subject'),
      '#default_value' => $config->get('payment_verified_subject') ?? 'Payment Verified - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_verified_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Payment Verified Body'),
      '#default_value' => $config->get('payment_verified_body') ?? $this->getDefaultPaymentVerifiedBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [amount], [transaction_id], [verified_date]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_rejected_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Rejected Subject'),
      '#default_value' => $config->get('payment_rejected_subject') ?? 'Payment Verification Issue - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_rejected_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Payment Rejected Body'),
      '#default_value' => $config->get('payment_rejected_body') ?? $this->getDefaultPaymentRejectedBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [reject_reason], [payment_url]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_pending_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Pending Verification Subject'),
      '#default_value' => $config->get('payment_pending_subject') ?? 'Payment Received - Pending Verification',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_pending_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Payment Pending Verification Body'),
      '#default_value' => $config->get('payment_pending_body') ?? $this->getDefaultPaymentPendingBody(),
      '#format' => 'full_html',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [transaction_id], [amount], [status]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_reminder_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Reminder Subject'),
      '#default_value' => $config->get('payment_reminder_subject') ?? 'Payment Reminder - [conference_name]',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_reminder_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Payment Reminder Body'),
      '#default_value' => $config->get('payment_reminder_body') ?? $this->getDefaultPaymentReminderBody(),
      '#format' => 'full_html',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [registration_id], [payment_url]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_receipt_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Payment Receipt Subject'),
      '#default_value' => $config->get('payment_receipt_subject') ?? 'Payment Receipt - [conference_name]',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['payment_receipt_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Payment Receipt Body'),
      '#default_value' => $config->get('payment_receipt_body') ?? $this->getDefaultPaymentReceiptBody(),
      '#format' => 'full_html',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [receipt_number], [amount], [payment_method], [payment_date], [site_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['admin_payment_verification_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Admin Payment Verification Needed Subject'),
      '#default_value' => $config->get('admin_payment_verification_subject') ?? 'New Payment Requires Verification',
      '#required' => FALSE,
      '#description' => $this->t('Sent to admin. Tokens: [transaction_id], [conference_name]'),
    ];

    $form['accordion_wrapper']['payment_emails']['admin_payment_verification_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Admin Payment Verification Needed Body'),
      '#default_value' => $config->get('admin_payment_verification_body') ?? $this->getDefaultAdminPaymentVerificationBody(),
      '#format' => 'full_html',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [transaction_id], [conference_name], [user_name], [user_email], [amount], [submission_date], [verification_url]'),
    ];

    // ==========================================================================
    // REGISTRATION EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['registration_emails'] = [
      '#type' => 'details',
      '#title' => $this->t('📋 Registration Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['registration_emails']['registration_confirmation_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Registration Confirmation Subject'),
      '#default_value' => $config->get('registration_confirmation_subject') ?? 'Registration Confirmed - [conference_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name]'),
    ];

    $form['accordion_wrapper']['registration_emails']['registration_confirmation_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Registration Confirmation Body'),
      '#default_value' => $config->get('registration_confirmation_body') ?? $this->getDefaultRegistrationConfirmationBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [registration_id], [registration_date], [next_steps]'),
    ];

    $form['accordion_wrapper']['registration_emails']['email_verification_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Verification Subject'),
      '#default_value' => $config->get('email_verification_subject') ?? 'Verify Your Email - [site_name]',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [site_name]'),
    ];

    $form['accordion_wrapper']['registration_emails']['email_verification_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Email Verification Body'),
      '#default_value' => $config->get('email_verification_body') ?? $this->getDefaultEmailVerificationBody(),
      '#format' => 'full_html',
      '#required' => TRUE,
      '#description' => $this->t('Tokens: [user_name], [site_name], [verification_url], [expiry_hours]'),
    ];

    $form['accordion_wrapper']['registration_emails']['email_verification_expiry_hours'] = [
      '#type' => 'number',
      '#title' => $this->t('Verification Link Expiry (hours)'),
      '#default_value' => $config->get('email_verification_expiry_hours') ?? 24,
      '#min' => 1,
      '#max' => 168,
      '#required' => TRUE,
      '#description' => $this->t('Number of hours before the verification link expires (default: 24 hours, max: 7 days)'),
    ];

    $form['accordion_wrapper']['registration_emails']['block_until_verified'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Block users until email verified'),
      '#default_value' => $config->get('block_until_verified') ?? TRUE,
      '#description' => $this->t('If enabled, new user accounts will be blocked until they verify their email address.'),
    ];

    // ==========================================================================
    // REPORT MANAGER EMAILS
    // ==========================================================================
    $form['accordion_wrapper']['report_manager_emails'] = [
      '#type' => 'details',
      '#title' => $this->t('👤 Report Manager Emails'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['report_manager_emails']['report_manager_assigned_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Report Manager Assigned Subject'),
      '#default_value' => $config->get('report_manager_assigned_subject') ?? 'You have been assigned as Report Manager - [conference_name]',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [site_name]'),
    ];

    $form['accordion_wrapper']['report_manager_emails']['report_manager_assigned_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Report Manager Assigned Body'),
      '#default_value' => $config->get('report_manager_assigned_body') ?? '',
      '#format' => 'full_html',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [conference_url], [dashboard_url], [assigned_by_name], [site_name]. Leave empty to use default template.'),
    ];

    $form['accordion_wrapper']['report_manager_emails']['report_manager_removed_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Report Manager Removed Subject'),
      '#default_value' => $config->get('report_manager_removed_subject') ?? 'Report Manager Assignment Removed - [conference_name]',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [site_name]'),
    ];

    $form['accordion_wrapper']['report_manager_emails']['report_manager_removed_body'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Report Manager Removed Body'),
      '#default_value' => $config->get('report_manager_removed_body') ?? '',
      '#format' => 'full_html',
      '#required' => FALSE,
      '#description' => $this->t('Tokens: [user_name], [conference_name], [site_name]. Leave empty to use default template.'),
    ];

    // ==========================================================================
    // GLOBAL EMAIL SETTINGS
    // ==========================================================================
    $form['accordion_wrapper']['global_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('⚙️ Global Email Settings'),
      '#open' => FALSE,
      '#tree' => FALSE,
      '#attributes' => [
        'class' => ['accordion-item', 'mb-2'],
      ],
    ];

    $form['accordion_wrapper']['global_settings']['from_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('From Name'),
      '#default_value' => $config->get('from_name') ?: 'Conference Portal',
      '#required' => TRUE,
      '#description' => $this->t('The display name shown in the "From" field of emails.'),
    ];

    $form['accordion_wrapper']['global_settings']['from_email'] = [
      '#type' => 'email',
      '#title' => $this->t('From Email Address'),
      '#default_value' => $config->get('from_email'),
      '#description' => $this->t('Leave empty to use site default. This email will appear in the "From" field.'),
    ];

    $form['accordion_wrapper']['global_settings']['reply_to_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Reply-To Email Address'),
      '#default_value' => $config->get('reply_to_email'),
      '#description' => $this->t('Email address for replies. Leave empty to use from_email.'),
    ];

    $form['accordion_wrapper']['global_settings']['admin_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Admin Notification Email'),
      '#default_value' => $config->get('admin_email'),
      '#description' => $this->t('Email address to receive admin notifications (reviews declined, etc).'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('avt_conference.email_templates');
    
    // Save all form values
    $values = $form_state->getValues();
    
    // Review Emails
    $config->set('review_invitation_subject', $values['review_invitation_subject']);
    $config->set('review_invitation_body', is_array($values['review_invitation_body']) ? $values['review_invitation_body']['value'] : $values['review_invitation_body']);
    $config->set('review_reminder_subject', $values['review_reminder_subject']);
    $config->set('review_reminder_body', is_array($values['review_reminder_body']) ? $values['review_reminder_body']['value'] : $values['review_reminder_body']);
    $config->set('review_completed_subject', $values['review_completed_subject']);
    $config->set('review_completed_body', is_array($values['review_completed_body']) ? $values['review_completed_body']['value'] : $values['review_completed_body']);
    $config->set('review_declined_subject', $values['review_declined_subject']);
    $config->set('review_declined_body', is_array($values['review_declined_body']) ? $values['review_declined_body']['value'] : $values['review_declined_body']);
    
    // Decision Emails
    $config->set('decision_accept_subject', $values['decision_accept_subject']);
    $config->set('decision_accept_body', is_array($values['decision_accept_body']) ? $values['decision_accept_body']['value'] : $values['decision_accept_body']);
    $config->set('decision_reject_subject', $values['decision_reject_subject']);
    $config->set('decision_reject_body', is_array($values['decision_reject_body']) ? $values['decision_reject_body']['value'] : $values['decision_reject_body']);
    $config->set('decision_revision_subject', $values['decision_revision_subject']);
    $config->set('decision_revision_body', is_array($values['decision_revision_body']) ? $values['decision_revision_body']['value'] : $values['decision_revision_body']);
    
    // Payment Emails
    $config->set('payment_confirmation_subject', $values['payment_confirmation_subject']);
    $config->set('payment_confirmation_body', is_array($values['payment_confirmation_body']) ? $values['payment_confirmation_body']['value'] : $values['payment_confirmation_body']);
    $config->set('payment_verified_subject', $values['payment_verified_subject']);
    $config->set('payment_verified_body', is_array($values['payment_verified_body']) ? $values['payment_verified_body']['value'] : $values['payment_verified_body']);
    $config->set('payment_rejected_subject', $values['payment_rejected_subject']);
    $config->set('payment_rejected_body', is_array($values['payment_rejected_body']) ? $values['payment_rejected_body']['value'] : $values['payment_rejected_body']);
    $config->set('payment_pending_subject', $values['payment_pending_subject'] ?? '');
    $config->set('payment_pending_body', is_array($values['payment_pending_body']) ? $values['payment_pending_body']['value'] : $values['payment_pending_body']);
    $config->set('payment_reminder_subject', $values['payment_reminder_subject'] ?? '');
    $config->set('payment_reminder_body', is_array($values['payment_reminder_body']) ? $values['payment_reminder_body']['value'] : $values['payment_reminder_body']);
    $config->set('payment_receipt_subject', $values['payment_receipt_subject'] ?? '');
    $config->set('payment_receipt_body', is_array($values['payment_receipt_body']) ? $values['payment_receipt_body']['value'] : $values['payment_receipt_body']);
    $config->set('admin_payment_verification_subject', $values['admin_payment_verification_subject'] ?? '');
    $config->set('admin_payment_verification_body', is_array($values['admin_payment_verification_body']) ? $values['admin_payment_verification_body']['value'] : $values['admin_payment_verification_body']);
    
    // Registration Emails
    $config->set('registration_confirmation_subject', $values['registration_confirmation_subject']);
    $config->set('registration_confirmation_body', is_array($values['registration_confirmation_body']) ? $values['registration_confirmation_body']['value'] : $values['registration_confirmation_body']);
    $config->set('email_verification_subject', $values['email_verification_subject']);
    $config->set('email_verification_body', is_array($values['email_verification_body']) ? $values['email_verification_body']['value'] : $values['email_verification_body']);
    $config->set('email_verification_expiry_hours', $values['email_verification_expiry_hours']);
    $config->set('block_until_verified', $values['block_until_verified']);
    
    // Report Manager Emails
    $config->set('report_manager_assigned_subject', $values['report_manager_assigned_subject']);
    $config->set('report_manager_assigned_body', is_array($values['report_manager_assigned_body']) ? $values['report_manager_assigned_body']['value'] : $values['report_manager_assigned_body']);
    $config->set('report_manager_removed_subject', $values['report_manager_removed_subject']);
    $config->set('report_manager_removed_body', is_array($values['report_manager_removed_body']) ? $values['report_manager_removed_body']['value'] : $values['report_manager_removed_body']);
    
    // Global Settings
    $config->set('from_name', $values['from_name']);
    $config->set('from_email', $values['from_email']);
    $config->set('reply_to_email', $values['reply_to_email']);
    $config->set('admin_email', $values['admin_email']);
    
    $config->save();

    parent::submitForm($form, $form_state);
  }

  // Default template methods...
  
  private function getDefaultReviewInvitationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
    <h2>Review Invitation</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[reviewer_name]</strong>,</p>
    
    <p>You have been invited to review an abstract for <strong>[conference_name]</strong>.</p>
    
    <div style="background: #f8f9fa; padding: 15px; margin: 20px 0; border-left: 4px solid #667eea;">
      <p><strong>Abstract Title:</strong> [abstract_title]</p>
      <p><strong>Review Deadline:</strong> [deadline]</p>
    </div>
    
    [personal_message]
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[review_link]" style="background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
        Start Review
      </a>
    </div>
    
    <p>Thank you for your valuable contribution to the review process.</p>
  </div>
</div>';
  }

  private function getDefaultReviewReminderBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #ffc107; color: #000; padding: 20px; text-align: center;">
    <h2>⏰ Review Reminder</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[reviewer_name]</strong>,</p>
    
    <p>This is a reminder about your pending review for <strong>[conference_name]</strong>.</p>
    
    <p><strong>Abstract:</strong> [abstract_title]</p>
    <p><strong>Days Remaining:</strong> [days_remaining]</p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[review_link]" style="background: #ffc107; color: #000; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
        Complete Review
      </a>
    </div>
  </div>
</div>';
  }

  private function getDefaultReviewCompletedBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #28a745; color: white; padding: 20px; text-align: center;">
    <h2>✓ Review Submitted</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[reviewer_name]</strong>,</p>
    
    <p>Thank you for submitting your review for <strong>[conference_name]</strong>.</p>
    
    <p><strong>Abstract:</strong> [abstract_title]</p>
    <p><strong>Your Recommendation:</strong> [recommendation]</p>
    
    <p>Your contribution to the review process is greatly appreciated.</p>
  </div>
</div>';
  }

  private function getDefaultReviewDeclinedBody() {
    return '<p>Reviewer <strong>[reviewer_name]</strong> ([reviewer_email]) has declined to review the abstract for <strong>[conference_name]</strong>.</p>
<p><strong>Abstract:</strong> [abstract_title]</p>
<p><strong>Reason:</strong> [decline_reason]</p>
<p>Please assign another reviewer.</p>';
  }

  private function getDefaultDecisionAcceptBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #28a745; color: white; padding: 20px; text-align: center;">
    <h2>🎉 Abstract Accepted!</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[author_name]</strong>,</p>
    
    <p>Congratulations! We are pleased to inform you that your abstract has been <strong>accepted</strong> for presentation at <strong>[conference_name]</strong>.</p>
    
    <div style="background: #d4edda; padding: 15px; margin: 20px 0; border-left: 4px solid #28a745;">
      <p><strong>Abstract Title:</strong> [abstract_title]</p>
      <p><strong>Presentation Type:</strong> [presentation_type]</p>
    </div>
    
    <p><strong>Comments from Review Committee:</strong></p>
    <p>[decision_comments]</p>
    
    <p>Please proceed with your registration and payment if not already completed.</p>
  </div>
</div>';
  }

  private function getDefaultDecisionRejectBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #6c757d; color: white; padding: 20px; text-align: center;">
    <h2>Abstract Review Decision</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[author_name]</strong>,</p>
    
    <p>Thank you for submitting your abstract to <strong>[conference_name]</strong>.</p>
    
    <p>After careful review, we regret to inform you that your abstract "<strong>[abstract_title]</strong>" was not selected for presentation at this time.</p>
    
    <p><strong>Feedback:</strong></p>
    <p>[decision_comments]</p>
    
    <p>We encourage you to consider submitting to future conferences.</p>
  </div>
</div>';
  }

  private function getDefaultDecisionRevisionBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #ff6b6b; color: white; padding: 20px; text-align: center;">
    <h2>Revision Required</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[author_name]</strong>,</p>
    
    <p>Your abstract "<strong>[abstract_title]</strong>" for <strong>[conference_name]</strong> requires revision before final acceptance.</p>
    
    <p><strong>Revision Instructions:</strong></p>
    <p>[revision_instructions]</p>
    
    <p><strong>Revision Deadline:</strong> [revision_deadline]</p>
    
    <p>Please resubmit your revised abstract by the deadline.</p>
  </div>
</div>';
  }

  private function getDefaultPaymentConfirmationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #17a2b8; color: white; padding: 20px; text-align: center;">
    <h2>Payment Received</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    
    <p>We have received your payment for <strong>[conference_name]</strong>.</p>
    
    <p><strong>Transaction ID:</strong> [transaction_id]</p>
    <p><strong>Amount:</strong> [amount]</p>
    <p><strong>Date:</strong> [payment_date]</p>
    
    <p>Your payment is being verified and you will receive confirmation shortly.</p>
  </div>
</div>';
  }

  private function getDefaultPaymentVerifiedBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #28a745; color: white; padding: 20px; text-align: center;">
    <h2>✓ Payment Verified!</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    
    <p>Great news! Your payment for <strong>[conference_name]</strong> has been verified and approved.</p>
    
    <p><strong>Transaction ID:</strong> [transaction_id]</p>
    <p><strong>Amount:</strong> [amount]</p>
    <p><strong>Verified Date:</strong> [verified_date]</p>
    
    <p>Your registration is now complete. We look forward to seeing you at the conference!</p>
  </div>
</div>';
  }

  private function getDefaultPaymentRejectedBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #dc3545; color: white; padding: 20px; text-align: center;">
    <h2>Payment Verification Issue</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    
    <p>There is an issue with your payment proof for <strong>[conference_name]</strong>.</p>
    
    <p><strong>Reason:</strong> [reject_reason]</p>
    
    <p>Please re-upload your payment proof at: <a href="[payment_url]">[payment_url]</a></p>
  </div>
</div>';
  }

  private function getDefaultRegistrationConfirmationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
  <div style="background: #007bff; color: white; padding: 20px; text-align: center;">
    <h2>Registration Confirmed</h2>
  </div>
  
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    
    <p>Your registration for <strong>[conference_name]</strong> has been confirmed.</p>
    
    <p><strong>Registration ID:</strong> [registration_id]</p>
    <p><strong>Registration Date:</strong> [registration_date]</p>
    
    <p><strong>Next Steps:</strong></p>
    <p>[next_steps]</p>
    
    <p>Thank you for registering!</p>
  </div>
</div>';
  }

  private function getDefaultEmailVerificationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f8f9fa;">
  <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
    <h2 style="margin: 0; font-size: 28px;">✉️ Verify Your Email</h2>
  </div>
  
  <div style="background: white; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
    <p style="font-size: 16px; color: #333;">Dear <strong>[user_name]</strong>,</p>
    
    <p style="font-size: 14px; line-height: 1.6; color: #555;">
      Thank you for registering at <strong>[site_name]</strong>! To complete your registration and activate your account, please verify your email address by clicking the button below:
    </p>
    
    <div style="text-align: center; margin: 30px 0;">
      <a href="[verification_url]" style="display: inline-block; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 15px 40px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px; box-shadow: 0 4px 6px rgba(40,167,69,0.3);">
        ✓ Verify Email Address
      </a>
    </div>
    
    <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 4px;">
      <p style="margin: 0; font-size: 13px; color: #856404;">
        <strong>⏰ Important:</strong> This verification link will expire in <strong>[expiry_hours] hours</strong>. If you don\'t verify within this time, you\'ll need to request a new link.
      </p>
    </div>
    
    <p style="font-size: 13px; color: #666; margin-top: 20px;">
      <strong>Having trouble?</strong> If the button doesn\'t work, copy and paste this link into your browser:<br>
      <span style="word-break: break-all; color: #007bff;">[verification_url]</span>
    </p>
    
    <hr style="border: none; border-top: 1px solid #e9ecef; margin: 20px 0;">
    
    <p style="font-size: 12px; color: #999; margin: 0;">
      If you did not create an account at [site_name], please ignore this email.
    </p>
  </div>
</div>';
  }

  private function getDefaultPaymentPendingBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
  <div style="background: #ffc107; color: #000; padding: 20px; text-align: center; border-radius: 5px;">
    <h2 style="margin: 0;">⏳ Payment Pending Verification</h2>
  </div>
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    <p>We have received your offline payment proof for:</p>
    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;">
      <p style="margin: 5px 0;"><strong>Conference:</strong> [conference_name]</p>
      <p style="margin: 5px 0;"><strong>Transaction ID:</strong> [transaction_id]</p>
      <p style="margin: 5px 0;"><strong>Amount:</strong> [amount]</p>
      <p style="margin: 5px 0;"><strong>Status:</strong> [status]</p>
    </div>
    <p>Your payment proof is currently under review by our admin team. This typically takes <strong>1-2 business days</strong>.</p>
    <p>You will receive a confirmation email once your payment is verified.</p>
    <p>Thank you for your patience!</p>
  </div>
</div>';
  }

  private function getDefaultPaymentReminderBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
  <div style="background: #ffc107; color: #000; padding: 20px; text-align: center; border-radius: 5px;">
    <h2 style="margin: 0;">⏰ Payment Reminder</h2>
  </div>
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    <p>This is a reminder that your payment for <strong>[conference_name]</strong> is still pending.</p>
    <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #ffc107;">
      <p style="margin: 5px 0;"><strong>Conference:</strong> [conference_name]</p>
      <p style="margin: 5px 0;"><strong>Registration ID:</strong> [registration_id]</p>
    </div>
    <p>To complete your registration, please proceed with the payment:</p>
    <div style="text-align: center; margin: 20px 0;">
      <a href="[payment_url]" style="display: inline-block; padding: 12px 25px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">Complete Payment Now</a>
    </div>
    <p>If you have already made the payment, please disregard this reminder.</p>
  </div>
</div>';
  }

  private function getDefaultPaymentReceiptBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
  <div style="background: #007bff; color: white; padding: 20px; text-align: center; border-radius: 5px;">
    <h2 style="margin: 0;">📄 Official Payment Receipt</h2>
  </div>
  <div style="padding: 20px;">
    <p>Dear <strong>[user_name]</strong>,</p>
    <p>This is your official payment receipt for:</p>
    <div style="background: #e7f3ff; padding: 20px; border-radius: 5px; margin: 20px 0; border: 2px solid #007bff;">
      <h3 style="margin-top: 0; color: #007bff;">Receipt Details</h3>
      <p style="margin: 8px 0;"><strong>Receipt Number:</strong> [receipt_number]</p>
      <p style="margin: 8px 0;"><strong>Conference:</strong> [conference_name]</p>
      <p style="margin: 8px 0;"><strong>Amount Paid:</strong> <span style="font-size: 18px; font-weight: bold; color: #28a745;">[amount]</span></p>
      <p style="margin: 8px 0;"><strong>Payment Method:</strong> [payment_method]</p>
      <p style="margin: 8px 0;"><strong>Payment Date:</strong> [payment_date]</p>
      <p style="margin: 8px 0;"><strong>Status:</strong> <span style="color: #28a745; font-weight: bold;">✓ PAID</span></p>
    </div>
    <p><em>Please keep this receipt for your records.</em></p>
    <p>Thank you,<br>[site_name]</p>
  </div>
</div>';
  }

  private function getDefaultAdminPaymentVerificationBody() {
    return '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
  <div style="background: #dc3545; color: white; padding: 20px; text-align: center; border-radius: 5px;">
    <h2 style="margin: 0;">⚠️ Action Required: Payment Verification</h2>
  </div>
  <div style="padding: 20px;">
    <p>A new offline payment has been submitted and requires your verification:</p>
    <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #ffc107;">
      <h3 style="margin-top: 0;">Transaction Details</h3>
      <p style="margin: 5px 0;"><strong>Transaction ID:</strong> [transaction_id]</p>
      <p style="margin: 5px 0;"><strong>Conference:</strong> [conference_name]</p>
      <p style="margin: 5px 0;"><strong>User:</strong> [user_name] ([user_email])</p>
      <p style="margin: 5px 0;"><strong>Amount:</strong> [amount]</p>
      <p style="margin: 5px 0;"><strong>Submission Date:</strong> [submission_date]</p>
    </div>
    <div style="text-align: center; margin: 20px 0;">
      <a href="[verification_url]" style="display: inline-block; padding: 12px 25px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;">Review Payment →</a>
    </div>
    <p>Please review the payment proof and verify or reject the transaction.</p>
  </div>
</div>';
  }

}
