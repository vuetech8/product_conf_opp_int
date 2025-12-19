<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure AVT Internship settings.
 */
class InternshipSettingsForm extends ConfigFormBase {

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

    // Add Bootstrap container wrapper and custom styling
    $form['#prefix'] = '<div class="container-fluid avt-internship-settings-form"><div class="row"><div class="col-lg-10 offset-lg-1">';
    $form['#suffix'] = '</div></div></div>';
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $form['#attached']['library'][] = 'avt_internship/settings-form-styling';

    // Faculty Capacity Management Section
    $form['faculty_capacity'] = [
      '#type' => 'details',
      '#title' => $this->t('👥 Faculty Supervision Capacity Settings'),
      '#open' => TRUE,
      '#attributes' => [
        'class' => ['card', 'shadow-sm', 'mb-4'],
      ],
    ];

    $form['faculty_capacity']['description'] = [
      '#markup' => '<div class="alert alert-info mb-3">
        <i class="fas fa-info-circle"></i> <strong>Configure global limits for faculty student supervision.</strong><br>
        These settings determine how many students each faculty member can supervise simultaneously during internships.
      </div>',
    ];

    $form['faculty_capacity']['max_students_per_faculty'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum Students Per Faculty'),
      '#description' => $this->t('Maximum number of students a faculty member can supervise simultaneously. This applies globally unless individual limits are set. Faculty cannot create topics or approve students beyond this limit.'),
      '#default_value' => $config->get('max_students_per_faculty') ?: 6,
      '#min' => 1,
      '#max' => 20,
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['faculty_capacity']['capacity_calculation_info'] = [
      '#markup' => '<div class="alert alert-secondary mt-3">
        <strong>📊 How Capacity is Calculated:</strong>
        <ul class="mb-0 mt-2">
          <li><strong>Approved Topics:</strong> Sum of <code>students_required</code> from approved topics</li>
          <li><strong>Active Reviews:</strong> Students with approved faculty reviews</li>
          <li><strong>Ongoing Internships:</strong> Currently active internship supervisions</li>
        </ul>
        <p class="mb-0 mt-2"><em>Faculty will be prevented from creating topics or approving students when they reach this limit.</em></p>
      </div>',
    ];

    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('📧 General Settings'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['card', 'shadow-sm', 'mb-4'],
      ],
    ];

    $form['general']['system_email'] = [
      '#type' => 'email',
      '#title' => $this->t('System Email Address'),
      '#description' => $this->t('Email address used for system notifications and communications.'),
      '#default_value' => $config->get('system_email') ?: 'internships@iist.ac.in',
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['general']['max_file_size'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Maximum File Upload Size'),
      '#description' => $this->t('Maximum file size for document uploads (e.g., "5 MB").'),
      '#default_value' => $config->get('max_file_size') ?: '5 MB',
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['general']['allowed_extensions'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Allowed File Extensions'),
      '#description' => $this->t('Comma-separated list of allowed file extensions (e.g., "pdf,doc,docx").'),
      '#default_value' => $config->get('allowed_extensions') ?: 'pdf,doc,docx',
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['deadlines'] = [
      '#type' => 'details',
      '#title' => $this->t('📅 Offer Response Settings'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['card', 'shadow-sm', 'mb-4'],
      ],
    ];

    $form['deadlines']['offer_response_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Offer Response Period (Days)'),
      '#description' => $this->t('Number of days candidates have to respond to offers.'),
      '#default_value' => $config->get('offer_response_days') ?: 7,
      '#min' => 1,
      '#max' => 30,
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['notifications'] = [
      '#type' => 'details',
      '#title' => $this->t('🔔 Notification Settings'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['card', 'shadow-sm', 'mb-4'],
      ],
    ];

    $form['notifications']['enable_email_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Email Notifications'),
      '#description' => $this->t('Send email notifications for application updates.'),
      '#default_value' => $config->get('enable_email_notifications') ?? TRUE,
      '#attributes' => [
        'class' => ['form-check-input'],
      ],
    ];

    $form['notifications']['enable_sms_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable SMS Notifications'),
      '#description' => $this->t('Send SMS notifications for important updates.'),
      '#default_value' => $config->get('enable_sms_notifications') ?? TRUE,
      '#attributes' => [
        'class' => ['form-check-input'],
      ],
    ];

    $form['notifications']['admin_notification_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Admin Notification Email'),
      '#description' => $this->t('Email address to receive admin notifications.'),
      '#default_value' => $config->get('admin_notification_email'),
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['security'] = [
      '#type' => 'details',
      '#title' => $this->t('🔒 Security Settings'),
      '#open' => FALSE,
      '#attributes' => [
        'class' => ['card', 'shadow-sm', 'mb-4'],
      ],
    ];

    $form['security']['token_expiry_hours'] = [
      '#type' => 'number',
      '#title' => $this->t('Token Expiry (Hours)'),
      '#description' => $this->t('Number of hours before security tokens expire.'),
      '#default_value' => $config->get('token_expiry_hours') ?: 72,
      '#min' => 1,
      '#max' => 168,
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    $form['security']['max_login_attempts'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum Login Attempts'),
      '#description' => $this->t('Maximum number of failed login attempts before lockout.'),
      '#default_value' => $config->get('max_login_attempts') ?: 5,
      '#min' => 1,
      '#max' => 20,
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['form-control'],
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    // Validate faculty capacity settings
    $max_students = $form_state->getValue('max_students_per_faculty');
    if ($max_students < 1 || $max_students > 20) {
      $form_state->setErrorByName('max_students_per_faculty', $this->t('Maximum students per faculty must be between 1 and 20.'));
    }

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
      // Faculty capacity settings
      ->set('max_students_per_faculty', $form_state->getValue('max_students_per_faculty'))
      // General settings
      ->set('system_email', $form_state->getValue('system_email'))
      ->set('max_file_size', $form_state->getValue('max_file_size'))
      ->set('allowed_extensions', $form_state->getValue('allowed_extensions'))
      // Deadline settings
      ->set('offer_response_days', $form_state->getValue('offer_response_days'))
      // Notification settings
      ->set('enable_email_notifications', $form_state->getValue('enable_email_notifications'))
      ->set('enable_sms_notifications', $form_state->getValue('enable_sms_notifications'))
      ->set('admin_notification_email', $form_state->getValue('admin_notification_email'))
      // Security settings
      ->set('token_expiry_hours', $form_state->getValue('token_expiry_hours'))
      ->set('max_login_attempts', $form_state->getValue('max_login_attempts'))
      ->save();

    \Drupal::logger('avt_internship')->info('Internship settings updated by user @uid. Faculty capacity limit set to @limit students.', [
      '@uid' => $this->currentUser()->id(),
      '@limit' => $form_state->getValue('max_students_per_faculty'),
    ]);

    $this->messenger()->addStatus($this->t('Configuration saved successfully. Faculty capacity limit: @limit students per faculty.', [
      '@limit' => $form_state->getValue('max_students_per_faculty'),
    ]));

    parent::submitForm($form, $form_state);
  }

}
