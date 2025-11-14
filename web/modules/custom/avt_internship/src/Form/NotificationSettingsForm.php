<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure email notification settings for internship applications.
 */
class NotificationSettingsForm extends ConfigFormBase {

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new NotificationSettingsForm object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory service.
   */
  public function __construct(ConfigFactoryInterface $config_factory) {
    parent::__construct($config_factory);
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_notification_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.notifications'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.notifications');

    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General Settings'),
      '#open' => TRUE,
    ];

    $form['general']['notifications_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable email notifications'),
      '#description' => $this->t('Enable or disable all email notifications for internship applications.'),
      '#default_value' => $config->get('notifications_enabled') ?? TRUE,
    ];

    $form['general']['sms_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable SMS notifications'),
      '#description' => $this->t('Enable or disable SMS notifications via AVT Communication module.'),
      '#default_value' => $config->get('sms_enabled') ?? TRUE,
    ];

    $form['admin'] = [
      '#type' => 'details',
      '#title' => $this->t('Admin Notifications'),
      '#open' => TRUE,
    ];

    $form['admin']['admin_emails'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Admin email addresses'),
      '#description' => $this->t('Enter email addresses (one per line) that should receive notifications about new applications.'),
      '#default_value' => $config->get('admin_emails') ?? "internship@iist.ac.in\nadmin@iist.ac.in",
      '#rows' => 4,
    ];

    $form['admin']['notify_on_submission'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify on new submission'),
      '#description' => $this->t('Send email to admins when a new application is submitted.'),
      '#default_value' => $config->get('notify_on_submission') ?? TRUE,
    ];

    $form['applicant'] = [
      '#type' => 'details',
      '#title' => $this->t('Applicant Notifications'),
      '#open' => TRUE,
    ];

    $form['applicant']['send_confirmation'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send submission confirmation'),
      '#description' => $this->t('Send confirmation email/SMS to applicants when they submit their application.'),
      '#default_value' => $config->get('send_confirmation') ?? TRUE,
    ];

    $form['applicant']['send_status_updates'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send status updates'),
      '#description' => $this->t('Send email/SMS notifications when application status changes.'),
      '#default_value' => $config->get('send_status_updates') ?? TRUE,
    ];

    $form['faculty'] = [
      '#type' => 'details',
      '#title' => $this->t('Faculty Notifications'),
      '#open' => TRUE,
    ];

    $form['faculty']['notify_faculty'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Notify assigned faculty'),
      '#description' => $this->t('Send notifications to faculty when they are assigned applications or when status changes.'),
      '#default_value' => $config->get('notify_faculty') ?? TRUE,
    ];

    $form['templates'] = [
      '#type' => 'details',
      '#title' => $this->t('Message Templates'),
      '#open' => FALSE,
    ];

    $form['templates']['confirmation_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Confirmation email subject'),
      '#default_value' => $config->get('confirmation_subject') ?? 'Application Submitted - [type] Program',
      '#description' => $this->t('Use [type] for internship type, [name] for applicant name, [id] for submission ID.'),
    ];

    $form['templates']['confirmation_sms'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Confirmation SMS template'),
      '#default_value' => $config->get('confirmation_sms') ?? 'Dear [name], your [type] application (#I[id]) has been submitted successfully. You will receive updates via email/SMS. - IIST',
      '#description' => $this->t('SMS template for application confirmation. Keep it under 160 characters.'),
      '#rows' => 3,
    ];

    $form['templates']['approval_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Approval email subject'),
      '#default_value' => $config->get('approval_subject') ?? 'Faculty Approval - [type] Application',
    ];

    $form['templates']['approval_sms'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Approval SMS template'),
      '#default_value' => $config->get('approval_sms') ?? 'Congratulations [name]! Your [type] application has been approved by faculty. Awaiting final admin processing. - IIST',
      '#rows' => 3,
    ];

    $form['templates']['rejection_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Rejection email subject'),
      '#default_value' => $config->get('rejection_subject') ?? 'Application Status - [type] Program',
    ];

    $form['templates']['rejection_sms'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Rejection SMS template'),
      '#default_value' => $config->get('rejection_sms') ?? 'Dear [name], we regret to inform you that your [type] application was not selected. Thank you for your interest. - IIST',
      '#rows' => 3,
    ];

    $form['test'] = [
      '#type' => 'details',
      '#title' => $this->t('Test Notifications'),
      '#open' => FALSE,
    ];

    $form['test']['test_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Test email address'),
      '#description' => $this->t('Enter an email address to send a test notification.'),
    ];

    $form['test']['test_phone'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Test phone number'),
      '#description' => $this->t('Enter a phone number (10 digits) to send a test SMS.'),
    ];

    $form['test']['send_test'] = [
      '#type' => 'button',
      '#value' => $this->t('Send Test Notification'),
      '#ajax' => [
        'callback' => '::sendTestNotification',
        'wrapper' => 'test-result',
      ],
    ];

    $form['test']['test_result'] = [
      '#type' => 'markup',
      '#prefix' => '<div id="test-result">',
      '#suffix' => '</div>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * Ajax callback for sending test notification.
   */
  public function sendTestNotification(array &$form, FormStateInterface $form_state) {
    $test_email = $form_state->getValue('test_email');
    $test_phone = $form_state->getValue('test_phone');
    
    $result = ['#markup' => '<div class="messages messages--warning">Please enter test email and/or phone number.</div>'];

    if ($test_email || $test_phone) {
      if (function_exists('avt_send_both') && $test_email && $test_phone) {
        $response = avt_send_both([
          'email' => $test_email,
          'phone' => $test_phone,
          'name' => 'Test User'
        ], [
          'email_subject' => 'Test Notification from IIST Internship System',
          'email_body' => '<h3>Test Email</h3><p>This is a test notification from the IIST Internship Management System.</p><p>If you received this message, the notification system is working correctly.</p>',
          'sms' => 'Test SMS from IIST Internship System. Notification system working correctly.'
        ]);

        if ($response['success']) {
          $result = ['#markup' => '<div class="messages messages--status">Test notification sent successfully!</div>'];
        } else {
          $result = ['#markup' => '<div class="messages messages--error">Failed to send test notification: ' . $response['message'] . '</div>'];
        }
      } 
      elseif (function_exists('avt_send_email') && $test_email) {
        $response = avt_send_email($test_email, 
          'Test Notification from IIST Internship System',
          '<h3>Test Email</h3><p>This is a test notification from the IIST Internship Management System.</p><p>If you received this message, the email notification system is working correctly.</p>'
        );

        if ($response['success']) {
          $result = ['#markup' => '<div class="messages messages--status">Test email sent successfully!</div>'];
        } else {
          $result = ['#markup' => '<div class="messages messages--error">Failed to send test email: ' . $response['message'] . '</div>'];
        }
      }
      else {
        $result = ['#markup' => '<div class="messages messages--warning">AVT Communication module functions not available.</div>'];
      }
    }

    $form['test']['test_result'] = $result;
    return $form['test']['test_result'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    // Validate admin emails
    $admin_emails = $form_state->getValue('admin_emails');
    if ($admin_emails) {
      $emails = array_filter(array_map('trim', explode("\n", $admin_emails)));
      foreach ($emails as $email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
          $form_state->setErrorByName('admin_emails', $this->t('Invalid email address: @email', ['@email' => $email]));
        }
      }
    }

    // Validate test phone number
    $test_phone = $form_state->getValue('test_phone');
    if ($test_phone && !preg_match('/^\d{10}$/', preg_replace('/\D/', '', $test_phone))) {
      $form_state->setErrorByName('test_phone', $this->t('Please enter a valid 10-digit phone number.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.notifications');

    // Save general settings
    $config->set('notifications_enabled', $form_state->getValue('notifications_enabled'))
           ->set('sms_enabled', $form_state->getValue('sms_enabled'));

    // Save admin settings
    $config->set('admin_emails', $form_state->getValue('admin_emails'))
           ->set('notify_on_submission', $form_state->getValue('notify_on_submission'));

    // Save applicant settings
    $config->set('send_confirmation', $form_state->getValue('send_confirmation'))
           ->set('send_status_updates', $form_state->getValue('send_status_updates'));

    // Save faculty settings
    $config->set('notify_faculty', $form_state->getValue('notify_faculty'));

    // Save templates
    $config->set('confirmation_subject', $form_state->getValue('confirmation_subject'))
           ->set('confirmation_sms', $form_state->getValue('confirmation_sms'))
           ->set('approval_subject', $form_state->getValue('approval_subject'))
           ->set('approval_sms', $form_state->getValue('approval_sms'))
           ->set('rejection_subject', $form_state->getValue('rejection_subject'))
           ->set('rejection_sms', $form_state->getValue('rejection_sms'));

    $config->save();

    parent::submitForm($form, $form_state);
  }

}