<?php

declare(strict_types=1);

namespace Drupal\avt_custom_webform\Form;

use Drupal\avt_custom_webform\Service\CleanupService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\webform\Entity\Webform;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration form for AVT Custom Webform settings.
 */
class AdminSettingsForm extends ConfigFormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  // Note: $messenger is inherited from FormBase

  /**
   * The cleanup service.
   *
   * @var \Drupal\avt_custom_webform\Service\CleanupService
   */
  protected CleanupService $cleanupService;

  // Note: $configFactory is inherited from FormBase

  /**
   * AdminSettingsForm constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\avt_custom_webform\Service\CleanupService $cleanup_service
   *   The cleanup service.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager,
    MessengerInterface $messenger,
    CleanupService $cleanup_service
  ) {
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->cleanupService = $cleanup_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('config.factory'),
      $container->get('entity_type.manager'),
      $container->get('messenger'),
      $container->get('avt_custom_webform.cleanup')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['avt_custom_webform.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'avt_custom_webform_admin_settings';
  }

  /**
   * Gets the configuration object.
   *
   * @param string $name
   *   The configuration name.
   *
   * @return \Drupal\Core\Config\Config
   *   The configuration object.
   */
  protected function config($name) {
    return $this->configFactory->getEditable($name);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('avt_custom_webform.settings');

    $form['#tree'] = TRUE;

    // General Settings
    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General Settings'),
      '#open' => TRUE,
    ];

    $form['general']['module_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Reference Verification System'),
      '#description' => $this->t('Enable or disable the reference verification system globally.'),
      '#default_value' => $config->get('module_enabled') ?? TRUE,
    ];

    $form['general']['default_sender_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default Sender Name'),
      '#description' => $this->t('Default name to use as sender in verification emails.'),
      '#default_value' => $config->get('default_sender_name') ?? 'IIST Recruitment System',
      '#required' => TRUE,
    ];

    $form['general']['default_sender_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Default Sender Email'),
      '#description' => $this->t('Default email address to use as sender in verification emails.'),
      '#default_value' => $config->get('default_sender_email') ?? 'noreply@iist.ac.in',
      '#required' => TRUE,
    ];

    // Token Settings
    $form['tokens'] = [
      '#type' => 'details',
      '#title' => $this->t('Token & Security Settings'),
      '#open' => TRUE,
    ];

    $form['tokens']['token_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Token Expiry (Days)'),
      '#description' => $this->t('Number of days after which verification tokens will expire.'),
      '#default_value' => $config->get('token_expiry_days') ?? 7,
      '#min' => 1,
      '#max' => 90,
      '#required' => TRUE,
    ];

    $form['tokens']['max_resend_attempts'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum Resend Attempts'),
      '#description' => $this->t('Maximum number of times a verification email can be resent.'),
      '#default_value' => $config->get('max_resend_attempts') ?? 3,
      '#min' => 1,
      '#max' => 10,
      '#required' => TRUE,
    ];

    // Webform Configuration
    $form['webforms'] = [
      '#type' => 'details',
      '#title' => $this->t('Webform Configuration'),
      '#open' => TRUE,
    ];

    // Get available webforms
    $webform_options = $this->getWebformOptions();
    
    $form['webforms']['enabled_webforms'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Enable Reference Verification for Webforms'),
      '#description' => $this->t('Select which webforms should use the reference verification system.'),
      '#options' => $webform_options,
      '#default_value' => $config->get('enabled_webforms') ?? [],
    ];

    // Reference Field Mapping
    $form['webforms']['reference_field_mapping'] = [
      '#type' => 'details',
      '#title' => $this->t('Reference Field Mapping'),
      '#description' => $this->t('Configure which fields contain reference information for each webform.'),
      '#open' => FALSE,
    ];

    foreach ($webform_options as $webform_id => $webform_title) {
      $form['webforms']['reference_field_mapping'][$webform_id] = [
        '#type' => 'details',
        '#title' => $webform_title,
        '#open' => FALSE,
        '#states' => [
          'visible' => [
            ':input[name="webforms[enabled_webforms][' . $webform_id . ']"]' => ['checked' => TRUE],
          ],
        ],
      ];

      // Get webform fields
      $webform_fields = $this->getWebformFields($webform_id);

      $form['webforms']['reference_field_mapping'][$webform_id]['reference_field'] = [
        '#type' => 'select',
        '#title' => $this->t('Reference Field'),
        '#description' => $this->t('Select the field that contains reference information.'),
        '#options' => $webform_fields + ['_manual' => $this->t('✏️ Enter Custom Field Name (not listed above)')],
        '#default_value' => $config->get("reference_field_mapping.{$webform_id}.reference_field") ?? '',
        '#empty_option' => $this->t('- Select Field -'),
      ];

      $form['webforms']['reference_field_mapping'][$webform_id]['custom_field_name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Custom Field Machine Name'),
        '#description' => $this->t('Enter the exact machine name of your reference field if not detected above.'),
        '#default_value' => $config->get("reference_field_mapping.{$webform_id}.custom_field_name") ?? '',
        '#states' => [
          'visible' => [
            ':input[name="webforms[reference_field_mapping][' . $webform_id . '][reference_field]"]' => ['value' => '_manual'],
          ],
          'required' => [
            ':input[name="webforms[reference_field_mapping][' . $webform_id . '][reference_field]"]' => ['value' => '_manual'],
          ],
        ],
      ];

      $form['webforms']['reference_field_mapping'][$webform_id]['reference_count'] = [
        '#type' => 'number',
        '#title' => $this->t('Expected Reference Count'),
        '#description' => $this->t('Number of references expected for this webform.'),
        '#default_value' => $config->get("reference_field_mapping.{$webform_id}.reference_count") ?? 3,
        '#min' => 1,
        '#max' => 10,
      ];

      $form['webforms']['reference_field_mapping'][$webform_id]['email_subfield'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Email Subfield Key'),
        '#description' => $this->t('Key name for the email field within the composite reference field (e.g., "email").'),
        '#default_value' => $config->get("reference_field_mapping.{$webform_id}.email_subfield") ?? 'email',
      ];

      $form['webforms']['reference_field_mapping'][$webform_id]['name_subfield'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Name Subfield Key'),
        '#description' => $this->t('Key name for the name field within the composite reference field (e.g., "name").'),
        '#default_value' => $config->get("reference_field_mapping.{$webform_id}.name_subfield") ?? 'name',
      ];
    }

    // Email Settings
    $form['email'] = [
      '#type' => 'details',
      '#title' => $this->t('Email Settings'),
      '#open' => TRUE,
    ];

    $form['email']['email_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Verification Email Subject'),
      '#description' => $this->t('Subject line for verification emails. Use [applicant_name] and [webform_title] tokens.'),
      '#default_value' => $config->get('email_subject') ?? 'Reference Verification Request for [applicant_name]',
      '#required' => TRUE,
    ];

    // Email Body Templates Section
    $form['email']['templates'] = [
      '#type' => 'details',
      '#title' => $this->t('Email Body Templates'),
      '#description' => $this->t('Configure custom email content for different types of emails. Available tokens: [applicant_name], [reference_name], [verification_url], [expires_at], [admin_email], [webform_title]'),
      '#open' => FALSE,
    ];

    $default_verification_body = $this->t('Dear [reference_name],

You have been named as a reference for an application to the Indian Institute of Space Science and Technology (IIST). We would appreciate your assistance in providing a reference for the following applicant:

**Applicant:** [applicant_name]
**Program:** [webform_title]

Please complete your reference verification by clicking the link below:
[verification_url]

**Important:** This verification link will expire on [expires_at]. Please complete your reference before this deadline.

If you have any questions, please contact us at [admin_email].

Thank you for your cooperation.

Best regards,
IIST Admissions Team');

    $form['email']['templates']['verification_request_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Verification Request Email Body'),
      '#description' => $this->t('Email content sent to references for initial verification requests.'),
      '#default_value' => $config->get('email_templates.verification_request_body') ?? $default_verification_body,
      '#rows' => 12,
      '#required' => TRUE,
    ];

    $default_reminder_body = $this->t('Dear [reference_name],

This is a friendly reminder that you have a pending reference verification for:

**Applicant:** [applicant_name]  
**Program:** [webform_title]

Your verification is still pending and will expire on [expires_at]. Please complete your reference as soon as possible by clicking the link below:

[verification_url]

If you need assistance or have questions, please contact us at [admin_email].

Thank you for your cooperation.

Best regards,
IIST Admissions Team');

    $form['email']['templates']['reminder_body'] = [
      '#type' => 'textarea', 
      '#title' => $this->t('Reminder Email Body'),
      '#description' => $this->t('Email content for reminder messages sent to references.'),
      '#default_value' => $config->get('email_templates.reminder_body') ?? $default_reminder_body,
      '#rows' => 10,
      '#required' => TRUE,
    ];

    $default_confirmation_body = $this->t('Dear [reference_name],

Thank you for completing the reference verification for [applicant_name].

Your reference has been successfully submitted and recorded. The applicant will be notified that your verification is complete.

**Reference Details:**
- Applicant: [applicant_name]
- Program: [webform_title] 
- Completed: [submission_date]

If you need to make any corrections or have questions, please contact us at [admin_email].

Thank you for your time and support.

Best regards,
IIST Admissions Team');

    $form['email']['templates']['confirmation_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Confirmation Email Body'), 
      '#description' => $this->t('Email content sent to references after successful verification completion.'),
      '#default_value' => $config->get('email_templates.confirmation_body') ?? $default_confirmation_body,
      '#rows' => 10,
      '#required' => TRUE,
    ];

    $default_admin_notification_body = $this->t('A new reference verification has been completed.

**Details:**
- Applicant: [applicant_name]
- Reference Provider: [reference_name] 
- Program: [webform_title]
- Completed: [completion_date]

You can review the complete reference details in the admin dashboard:
[dashboard_link]

This is an automated notification from the AVT Custom Webform Reference Verification System.');

    $form['email']['templates']['admin_notification_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Admin Notification Email Body'),
      '#description' => $this->t('Email content sent to administrators when a reference verification is completed.'),
      '#default_value' => $config->get('email_templates.admin_notification_body') ?? $default_admin_notification_body,
      '#rows' => 8,
      '#required' => TRUE,
    ];

    $form['email']['templates']['use_html_emails'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use HTML Email Format'),
      '#description' => $this->t('Enable HTML formatting in emails. When disabled, emails will be sent as plain text.'),
      '#default_value' => $config->get('email_templates.use_html_emails') ?? TRUE,
    ];

    $form['email']['enable_quick_links'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Quick Approval/Rejection Links'),
      '#description' => $this->t('Include quick approve/reject links in verification emails for faster processing.'),
      '#default_value' => $config->get('enable_quick_links') ?? TRUE,
    ];

    $form['email']['send_completion_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send Completion Notifications'),
      '#description' => $this->t('Send email notifications to applicants when all references are completed.'),
      '#default_value' => $config->get('send_completion_notifications') ?? TRUE,
    ];

    $form['email']['verification_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Verification Email Mode'),
      '#description' => $this->t('Choose when to send reference verification emails.'),
      '#options' => [
        'automatic' => $this->t('Automatic - Send immediately when form is submitted'),
        'manual' => $this->t('Manual - Admin reviews and manually triggers sending'),
      ],
      '#default_value' => $config->get('verification_mode') ?? 'automatic',
      '#required' => TRUE,
    ];

    $form['email']['auto_approve_threshold'] = [
      '#type' => 'number',
      '#title' => $this->t('Auto-Approval Threshold'),
      '#description' => $this->t('Automatically approve applications when this many references are positive (0 to disable).'),
      '#default_value' => $config->get('auto_approve_threshold') ?? 0,
      '#min' => 0,
      '#max' => 10,
      '#states' => [
        'visible' => [
          ':input[name="email[verification_mode]"]' => ['value' => 'automatic'],
        ],
      ],
    ];

    // Data Management
    $form['data'] = [
      '#type' => 'details',
      '#title' => $this->t('Data Management'),
      '#open' => TRUE,
    ];

    $form['data']['feedback_retention_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Feedback Retention (Days)'),
      '#description' => $this->t('Number of days to retain reference feedback data.'),
      '#default_value' => $config->get('feedback_retention_days') ?? 365,
      '#min' => 30,
      '#max' => 3650,
      '#required' => TRUE,
    ];

    $form['data']['cleanup_interval_hours'] = [
      '#type' => 'number',
      '#title' => $this->t('Cleanup Interval (Hours)'),
      '#description' => $this->t('How often to run automatic cleanup of expired data.'),
      '#default_value' => $config->get('cleanup_interval_hours') ?? 24,
      '#min' => 1,
      '#max' => 168,
      '#required' => TRUE,
    ];

    $form['data']['enable_data_archiving'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Data Archiving'),
      '#description' => $this->t('Archive old data instead of deleting it permanently.'),
      '#default_value' => $config->get('enable_data_archiving') ?? FALSE,
    ];

    // System Status
    $form['status'] = [
      '#type' => 'details',
      '#title' => $this->t('System Status'),
      '#open' => FALSE,
    ];

    $cleanup_info = $this->cleanupService->getCleanupInfo();
    
    $form['status']['cleanup_status'] = [
      '#type' => 'item',
      '#title' => $this->t('Data Cleanup Status'),
      '#markup' => $this->formatCleanupStatus($cleanup_info),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    // Validate email settings
    $sender_email = $form_state->getValue(['general', 'default_sender_email']);
    if ($sender_email && !filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('general][default_sender_email', 
        $this->t('Please enter a valid email address.'));
    }

    // Validate enabled webforms have proper field mapping
    $enabled_webforms = array_filter($form_state->getValue(['webforms', 'enabled_webforms']) ?? []);
    $field_mappings = $form_state->getValue(['webforms', 'reference_field_mapping']) ?? [];
    
    foreach ($enabled_webforms as $webform_id => $enabled) {
      if ($enabled) {
        $reference_field = $field_mappings[$webform_id]['reference_field'] ?? '';
        $custom_field_name = $field_mappings[$webform_id]['custom_field_name'] ?? '';
        
        // Validate field selection
        if (empty($reference_field)) {
          $form_state->setErrorByName("webforms][reference_field_mapping][$webform_id][reference_field",
            $this->t('Please select a reference field for the enabled webform: @webform', [
              '@webform' => $form['webforms']['reference_field_mapping'][$webform_id]['#title'],
            ]));
        }
        // If manual entry selected, validate custom field name
        elseif ($reference_field === '_manual' && empty($custom_field_name)) {
          $form_state->setErrorByName("webforms][reference_field_mapping][$webform_id][custom_field_name",
            $this->t('Please enter a custom field machine name for webform: @webform', [
              '@webform' => $form['webforms']['reference_field_mapping'][$webform_id]['#title'],
            ]));
        }
        // Validate custom field name format
        elseif ($reference_field === '_manual' && !preg_match('/^[a-z_][a-z0-9_]*$/', $custom_field_name)) {
          $form_state->setErrorByName("webforms][reference_field_mapping][$webform_id][custom_field_name",
            $this->t('Field machine name must contain only lowercase letters, numbers, and underscores, starting with a letter or underscore.'));
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('avt_custom_webform.settings');
    $values = $form_state->getValues();

    // Save general settings
    $config->set('module_enabled', $values['general']['module_enabled']);
    $config->set('default_sender_name', $values['general']['default_sender_name']);
    $config->set('default_sender_email', $values['general']['default_sender_email']);

    // Save token settings
    $config->set('token_expiry_days', $values['tokens']['token_expiry_days']);
    $config->set('max_resend_attempts', $values['tokens']['max_resend_attempts']);

    // Save webform settings
    $enabled_webforms = array_filter($values['webforms']['enabled_webforms']);
    $config->set('enabled_webforms', $enabled_webforms);

    // Save field mappings for enabled webforms only
    $field_mappings = [];
    foreach ($enabled_webforms as $webform_id => $enabled) {
      if ($enabled && !empty($values['webforms']['reference_field_mapping'][$webform_id])) {
        $mapping = $values['webforms']['reference_field_mapping'][$webform_id];
        
        // If manual entry was selected, use the custom field name
        if ($mapping['reference_field'] === '_manual' && !empty($mapping['custom_field_name'])) {
          $mapping['reference_field'] = $mapping['custom_field_name'];
        }
        
        $field_mappings[$webform_id] = $mapping;
      }
    }
    $config->set('reference_field_mapping', $field_mappings);

    // Save email settings
    $config->set('email_subject', $values['email']['email_subject']);
    $config->set('enable_quick_links', $values['email']['enable_quick_links']);
    $config->set('send_completion_notifications', $values['email']['send_completion_notifications']);

    // Save email templates
    $config->set('email_templates.verification_request_body', $values['email']['templates']['verification_request_body']);
    $config->set('email_templates.reminder_body', $values['email']['templates']['reminder_body']);
    $config->set('email_templates.confirmation_body', $values['email']['templates']['confirmation_body']);
    $config->set('email_templates.admin_notification_body', $values['email']['templates']['admin_notification_body']);
    $config->set('email_templates.use_html_emails', $values['email']['templates']['use_html_emails']);

    // Save data management settings
    $config->set('feedback_retention_days', $values['data']['feedback_retention_days']);
    $config->set('cleanup_interval_hours', $values['data']['cleanup_interval_hours']);
    $config->set('enable_data_archiving', $values['data']['enable_data_archiving']);

    $config->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Gets available webform options.
   *
   * @return array
   *   Array of webform options.
   */
  protected function getWebformOptions(): array {
    try {
      $webform_storage = $this->entityTypeManager->getStorage('webform');
      $webforms = $webform_storage->loadMultiple();
      
      $options = [];
      foreach ($webforms as $webform) {
        $options[$webform->id()] = $webform->label();
      }
      
      return $options;
    }
    catch (\Exception $e) {
      $this->messenger->addError($this->t('Error loading webforms: @error', ['@error' => $e->getMessage()]));
      return [];
    }
  }

  /**
   * Gets fields from a specific webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array of field options.
   */
  protected function getWebformFields(string $webform_id): array {
    try {
      $webform_storage = $this->entityTypeManager->getStorage('webform');
      $webform = $webform_storage->load($webform_id);
      
      if (!$webform) {
        return [];
      }
      
      $options = [];
      
      // Get all webform elements  
      if (!$webform instanceof Webform) {
        // Fallback to defaults if not a proper webform
        return [
          'references' => 'References',
          'referee_details' => 'Referee Details', 
          'reference_contacts' => 'Reference Contacts',
          'recommenders' => 'Recommenders',
        ];
      }
      
      $elements = $webform->getElementsInitialized();
      
      foreach ($elements as $key => $element) {
        if (isset($element['#type'])) {
          $type = $element['#type'];
          $title = $element['#title'] ?? ucwords(str_replace('_', ' ', $key));
          
          // 1. DETECT ALL COMPOSITE FIELDS (regardless of name)
          if ($type === 'webform_composite') {
            // Add ALL composite fields - user can decide which ones are for references
            $options[$key] = $title . ' (Composite)';
            
            // Check if it looks like a reference field (has email + name subfields)
            if (isset($element['#element']) && is_array($element['#element'])) {
              $has_email = FALSE;
              $has_name = FALSE;
              
              foreach ($element['#element'] as $subkey => $subelement) {
                if (isset($subelement['#type'])) {
                  if ($subelement['#type'] === 'email' || 
                      strpos(strtolower($subkey), 'email') !== FALSE || 
                      strpos(strtolower($subkey), 'mail') !== FALSE) {
                    $has_email = TRUE;
                  }
                  if (strpos(strtolower($subkey), 'name') !== FALSE || 
                      strpos(strtolower($subkey), 'contact') !== FALSE ||
                      strpos(strtolower($subkey), 'person') !== FALSE) {
                    $has_name = TRUE;
                  }
                }
              }
              
              // Mark as likely reference field if has email + name
              if ($has_email && $has_name) {
                $options[$key] = $title . ' ⭐ (Likely Reference Field)';
              }
            }
          }
          
          // 2. DETECT FIELDSETS THAT MIGHT CONTAIN REFERENCES
          elseif (in_array($type, ['fieldset', 'container', 'details'])) {
            // Check if fieldset contains multiple elements that could be references
            if (isset($element['#element']) && is_array($element['#element'])) {
              $options[$key] = $title . ' (Fieldset)';
            }
          }
          
          // 3. DETECT ANY FIELDS WITH REFERENCE-LIKE NAMES (broad search)
          elseif (preg_match('/(refer|recomm|contact|people|person|support|endors|valid|witness|guarant)/i', $key)) {
            $options[$key] = $title . ' (Detected by Name)';
          }
          
          // 4. DETECT MULTIPLE/REPEATABLE FIELDS
          elseif (isset($element['#multiple']) && $element['#multiple']) {
            // Any multiple field could potentially be references
            $options[$key] = $title . ' (Multiple Field)';
          }
        }
      }
    
      // If no dynamic fields found, provide common defaults
      if (empty($options)) {
        $options = [
          'references' => 'References',
          'referee_details' => 'Referee Details', 
          'reference_contacts' => 'Reference Contacts',
          'recommenders' => 'Recommenders',
        ];
      }
      
      return $options;
    }
    catch (\Exception $e) {
      $this->messenger->addError($this->t('Error loading webform fields: @error', ['@error' => $e->getMessage()]));
      
      // Return defaults on error
      return [
        'references' => 'References',
        'referee_details' => 'Referee Details', 
        'reference_contacts' => 'Reference Contacts',
        'recommenders' => 'Recommenders',
      ];
    }
  }

  /**
   * Formats cleanup status information.
   *
   * @param array $cleanup_info
   *   Cleanup information array.
   *
   * @return string
   *   Formatted HTML markup.
   */
  protected function formatCleanupStatus(array $cleanup_info): string {
    $last_cleanup = $cleanup_info['last_cleanup'] ?? 0;
    $next_cleanup = $cleanup_info['next_cleanup'] ?? 0;
    $pending = $cleanup_info['pending_cleanup'] ?? [];
    
    $markup = '<div class="cleanup-status">';
    
    if ($last_cleanup > 0) {
      $markup .= '<p><strong>' . $this->t('Last Cleanup:') . '</strong> ' . 
                 \Drupal::service('date.formatter')->format($last_cleanup, 'medium') . '</p>';
    }
    
    if ($next_cleanup > 0) {
      $markup .= '<p><strong>' . $this->t('Next Cleanup:') . '</strong> ' . 
                 \Drupal::service('date.formatter')->format($next_cleanup, 'medium') . '</p>';
    }
    
    if (!empty($pending)) {
      $markup .= '<p><strong>' . $this->t('Pending Cleanup:') . '</strong></p>';
      $markup .= '<ul>';
      
      if ($pending['expired_tokens'] > 0) {
        $markup .= '<li>' . $this->t('@count expired tokens', ['@count' => $pending['expired_tokens']]) . '</li>';
      }
      
      if ($pending['old_feedback'] > 0) {
        $markup .= '<li>' . $this->t('@count old feedback records', ['@count' => $pending['old_feedback']]) . '</li>';
      }
      
      if ($pending['orphaned_records'] > 0) {
        $markup .= '<li>' . $this->t('@count orphaned records', ['@count' => $pending['orphaned_records']]) . '</li>';
      }
      
      $markup .= '</ul>';
    }
    
    $markup .= '</div>';
    
    return $markup;
  }

}