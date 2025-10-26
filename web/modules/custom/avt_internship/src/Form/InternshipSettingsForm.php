<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure AVT Internship settings.
 */
class InternshipSettingsForm extends ConfigFormBase {



  /**
   * Constructs an InternshipSettingsForm object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory
  ) {
    parent::__construct($config_factory);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('config.factory')
    );
  }



  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['avt_internship.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'avt_internship_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('avt_internship.settings');

    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General Settings'),
      '#open' => TRUE,
    ];

    $form['general']['system_email'] = [
      '#type' => 'email',
      '#title' => $this->t('System Email Address'),
      '#description' => $this->t('Email address used for system notifications and communications.'),
      '#default_value' => $config->get('system_email') ?: 'internships@iist.ac.in',
      '#required' => TRUE,
    ];

    $form['general']['max_file_size'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Maximum File Upload Size'),
      '#description' => $this->t('Maximum file size for document uploads (e.g., "5 MB").'),
      '#default_value' => $config->get('max_file_size') ?: '5 MB',
      '#required' => TRUE,
    ];

    $form['general']['allowed_extensions'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Allowed File Extensions'),
      '#description' => $this->t('Comma-separated list of allowed file extensions (e.g., "pdf,doc,docx").'),
      '#default_value' => $config->get('allowed_extensions') ?: 'pdf,doc,docx',
      '#required' => TRUE,
    ];

    $form['deadlines'] = [
      '#type' => 'details',
      '#title' => $this->t('Application Deadlines'),
      '#open' => TRUE,
    ];

    $form['deadlines']['summer_application_deadline'] = [
      '#type' => 'date',
      '#title' => $this->t('Summer Internship Application Deadline'),
      '#description' => $this->t('Last date for summer internship applications.'),
      '#default_value' => $config->get('summer_application_deadline'),
    ];

    $form['deadlines']['offer_response_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Offer Response Period (Days)'),
      '#description' => $this->t('Number of days candidates have to respond to offers.'),
      '#default_value' => $config->get('offer_response_days') ?: 7,
      '#min' => 1,
      '#max' => 30,
      '#required' => TRUE,
    ];

    $form['notifications'] = [
      '#type' => 'details',
      '#title' => $this->t('Notification Settings'),
      '#open' => TRUE,
    ];

    $form['notifications']['enable_email_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Email Notifications'),
      '#description' => $this->t('Send email notifications for application updates.'),
      '#default_value' => $config->get('enable_email_notifications') ?? TRUE,
    ];

    $form['notifications']['enable_sms_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable SMS Notifications'),
      '#description' => $this->t('Send SMS notifications for important updates.'),
      '#default_value' => $config->get('enable_sms_notifications') ?? TRUE,
    ];

    $form['notifications']['admin_notification_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Admin Notification Email'),
      '#description' => $this->t('Email address to receive admin notifications.'),
      '#default_value' => $config->get('admin_notification_email'),
    ];

    $form['security'] = [
      '#type' => 'details',
      '#title' => $this->t('Security Settings'),
      '#open' => FALSE,
    ];

    $form['security']['token_expiry_hours'] = [
      '#type' => 'number',
      '#title' => $this->t('Token Expiry (Hours)'),
      '#description' => $this->t('Number of hours before security tokens expire.'),
      '#default_value' => $config->get('token_expiry_hours') ?: 72,
      '#min' => 1,
      '#max' => 168,
      '#required' => TRUE,
    ];

    $form['security']['max_login_attempts'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum Login Attempts'),
      '#description' => $this->t('Maximum number of failed login attempts before lockout.'),
      '#default_value' => $config->get('max_login_attempts') ?: 5,
      '#min' => 1,
      '#max' => 20,
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    // Validate email addresses
    $system_email = $form_state->getValue('system_email');
    if (!filter_var($system_email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('system_email', $this->t('Please enter a valid system email address.'));
    }

    $admin_email = $form_state->getValue('admin_notification_email');
    if (!empty($admin_email) && !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('admin_notification_email', $this->t('Please enter a valid admin notification email address.'));
    }

    // Validate file size format
    $max_file_size = $form_state->getValue('max_file_size');
    if (!preg_match('/^\d+\s*(B|KB|MB|GB)$/i', $max_file_size)) {
      $form_state->setErrorByName('max_file_size', $this->t('Please enter a valid file size (e.g., "5 MB").'));
    }

    // Validate extensions format
    $extensions = $form_state->getValue('allowed_extensions');
    if (!preg_match('/^[a-zA-Z0-9]+(,[a-zA-Z0-9]+)*$/', $extensions)) {
      $form_state->setErrorByName('allowed_extensions', $this->t('Please enter valid file extensions separated by commas.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('avt_internship.settings');

    $config
      ->set('system_email', $form_state->getValue('system_email'))
      ->set('max_file_size', $form_state->getValue('max_file_size'))
      ->set('allowed_extensions', $form_state->getValue('allowed_extensions'))
      ->set('summer_application_deadline', $form_state->getValue('summer_application_deadline'))
      ->set('offer_response_days', $form_state->getValue('offer_response_days'))
      ->set('enable_email_notifications', $form_state->getValue('enable_email_notifications'))
      ->set('enable_sms_notifications', $form_state->getValue('enable_sms_notifications'))
      ->set('admin_notification_email', $form_state->getValue('admin_notification_email'))
      ->set('token_expiry_hours', $form_state->getValue('token_expiry_hours'))
      ->set('max_login_attempts', $form_state->getValue('max_login_attempts'))
      ->save();

    \Drupal::logger('avt_internship')->info('Internship settings updated by user @uid', [
      '@uid' => $this->currentUser()->id(),
    ]);

    parent::submitForm($form, $form_state);
  }

}