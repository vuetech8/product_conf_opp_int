<?php

declare(strict_types=1);

namespace Drupal\avt_custom_webform\Plugin\WebformHandler;

use Drupal\avt_custom_webform\Service\ReferenceService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform handler for reference verification processing.
 *
 * @WebformHandler(
 *   id = "avt_reference_verification",
 *   label = @Translation("Reference Verification Handler"),
 *   category = @Translation("AVT Custom"),
 *   description = @Translation("Automatically processes reference verification for webform submissions with reference fields."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_IGNORED,
 * )
 */
class ReferenceVerificationHandler extends WebformHandlerBase {

  /**
   * The reference service.
   *
   * @var \Drupal\avt_custom_webform\Service\ReferenceService
   */
  protected ReferenceService $referenceService;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $logger;

  /**
   * ReferenceVerificationHandler constructor.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\avt_custom_webform\Service\ReferenceService $reference_service
   *   The reference service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger service.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    ReferenceService $reference_service,
    ConfigFactoryInterface $config_factory,
    LoggerChannelInterface $logger
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->referenceService = $reference_service;
    $this->configFactory = $config_factory;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('avt_custom_webform.reference'),
      $container->get('config.factory'),
      $container->get('logger.channel.avt_custom_webform')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'reference_field' => 'references',
      'reference_count' => 3,
      'email_subfield' => 'email',
      'name_subfield' => 'name',
      'position_subfield' => 'position',
      'auto_send_emails' => TRUE,
      'require_all_references' => TRUE,
      'notification_delay' => 0,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);

    // Reference field configuration
    $form['reference_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Reference Field Settings'),
      '#open' => TRUE,
    ];

    $form['reference_settings']['reference_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reference Field Key'),
      '#description' => $this->t('The machine name of the webform field that contains reference information (e.g., "references").'),
      '#default_value' => $this->configuration['reference_field'],
      '#required' => TRUE,
    ];

    $form['reference_settings']['reference_count'] = [
      '#type' => 'number',
      '#title' => $this->t('Expected Reference Count'),
      '#description' => $this->t('Number of references expected for this webform.'),
      '#default_value' => $this->configuration['reference_count'],
      '#min' => 1,
      '#max' => 10,
      '#required' => TRUE,
    ];

    // Subfield mapping
    $form['subfield_mapping'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Reference Subfield Mapping'),
      '#description' => $this->t('Map the subfields within your composite reference field.'),
      '#open' => TRUE,
    ];

    $form['subfield_mapping']['email_subfield'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Email Subfield Key'),
      '#description' => $this->t('Key name for the email field within the composite reference field.'),
      '#default_value' => $this->configuration['email_subfield'],
      '#required' => TRUE,
    ];

    $form['subfield_mapping']['name_subfield'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name Subfield Key'),
      '#description' => $this->t('Key name for the name field within the composite reference field.'),
      '#default_value' => $this->configuration['name_subfield'],
      '#required' => TRUE,
    ];

    $form['subfield_mapping']['position_subfield'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Position Subfield Key'),
      '#description' => $this->t('Key name for the position field within the composite reference field.'),
      '#default_value' => $this->configuration['position_subfield'],
      '#required' => FALSE,
    ];

    // Email settings
    $form['email_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Email Settings'),
      '#open' => TRUE,
    ];

    $form['email_settings']['auto_send_emails'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Automatically send verification emails'),
      '#description' => $this->t('Automatically send verification emails to references when the webform is submitted.'),
      '#default_value' => $this->configuration['auto_send_emails'],
    ];

    $form['email_settings']['notification_delay'] = [
      '#type' => 'number',
      '#title' => $this->t('Email Delay (minutes)'),
      '#description' => $this->t('Delay before sending verification emails (0 = immediate). Useful for allowing applicants to review their submission.'),
      '#default_value' => $this->configuration['notification_delay'],
      '#min' => 0,
      '#max' => 1440,
      '#states' => [
        'visible' => [
          ':input[name="settings[email_settings][auto_send_emails]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Validation settings
    $form['validation_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Validation Settings'),
      '#open' => TRUE,
    ];

    $form['validation_settings']['require_all_references'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Require all reference fields to be completed'),
      '#description' => $this->t('Prevent form submission if not all reference fields are filled out.'),
      '#default_value' => $this->configuration['require_all_references'],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::validateConfigurationForm($form, $form_state);

    // Validate reference field exists in webform
    $reference_field = $form_state->getValue(['reference_settings', 'reference_field']);
    if (!empty($reference_field)) {
      $webform = $this->getWebform();
      $elements = $webform->getElementsInitialized();
      
      if (!isset($elements[$reference_field])) {
        $form_state->setErrorByName('reference_settings][reference_field',
          $this->t('The reference field "@field" does not exist in this webform.', [
            '@field' => $reference_field,
          ]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    parent::submitConfigurationForm($form, $form_state);

    $this->configuration['reference_field'] = $form_state->getValue(['reference_settings', 'reference_field']);
    $this->configuration['reference_count'] = $form_state->getValue(['reference_settings', 'reference_count']);
    $this->configuration['email_subfield'] = $form_state->getValue(['subfield_mapping', 'email_subfield']);
    $this->configuration['name_subfield'] = $form_state->getValue(['subfield_mapping', 'name_subfield']);
    $this->configuration['position_subfield'] = $form_state->getValue(['subfield_mapping', 'position_subfield']);
    $this->configuration['auto_send_emails'] = $form_state->getValue(['email_settings', 'auto_send_emails']);
    $this->configuration['notification_delay'] = $form_state->getValue(['email_settings', 'notification_delay']);
    $this->configuration['require_all_references'] = $form_state->getValue(['validation_settings', 'require_all_references']);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission): void {
    if (!$this->configuration['require_all_references']) {
      return;
    }

    $data = $webform_submission->getData();
    $reference_field = $this->configuration['reference_field'];
    $reference_count = $this->configuration['reference_count'];
    $email_subfield = $this->configuration['email_subfield'];

    // Check if reference field exists and has data
    if (empty($data[$reference_field])) {
      $form_state->setError($form, 
        $this->t('Reference information is required for this application.'));
      return;
    }

    $references = $data[$reference_field];
    
    // Ensure it's an array
    if (!is_array($references)) {
      $form_state->setError($form, 
        $this->t('Invalid reference data format.'));
      return;
    }

    // Count valid references (those with email addresses)
    $valid_references = 0;
    foreach ($references as $reference) {
      if (is_array($reference) && !empty($reference[$email_subfield])) {
        $valid_references++;
      }
    }

    // Validate minimum reference count
    if ($valid_references < $reference_count) {
      $form_state->setError($form,
        $this->t('Please provide at least @count complete reference(s). Currently @valid valid reference(s) provided.', [
          '@count' => $reference_count,
          '@valid' => $valid_references,
        ]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE): void {
    // Only process on new submissions (not updates)
    if ($update) {
      return;
    }

    try {
      // Check if module is enabled for this webform
      $config = $this->configFactory->get('avt_custom_webform.settings');
      $enabled_webforms = $config->get('enabled_webforms') ?? [];
      $webform_id = $webform_submission->getWebform()->id();

      if (!in_array($webform_id, $enabled_webforms, TRUE)) {
        $this->logger->debug('Reference verification not enabled for webform @id', [
          '@id' => $webform_id,
        ]);
        return;
      }

      // Check global verification mode setting
      $verification_mode = $config->get('verification_mode') ?? 'automatic';
      $should_auto_send = $this->configuration['auto_send_emails'] && ($verification_mode === 'automatic');

      // Process references if auto-send is enabled
      if ($should_auto_send) {
        $webform_config = [
          'reference_field' => $this->configuration['reference_field'],
          'reference_count' => $this->configuration['reference_count'],
          'email_subfield' => $this->configuration['email_subfield'],
          'name_subfield' => $this->configuration['name_subfield'],
          'position_subfield' => $this->configuration['position_subfield'] ?? '',
        ];

        // Handle delayed sending
        if ($this->configuration['notification_delay'] > 0) {
          $this->scheduleDelayedProcessing($webform_submission, $webform_config);
        }
        else {
          // Process immediately
          $this->processReferences($webform_submission, $webform_config);
        }
      }
      else {
        // Store submission for manual processing later
        if ($verification_mode === 'manual') {
          $this->storeForManualProcessing($webform_submission);
          $this->logger->info('Submission @id stored for manual reference verification processing', [
            '@id' => $webform_submission->id(),
          ]);
        }
      }

    }
    catch (\Exception $e) {
      $this->logger->error('Error in reference verification handler: @error', [
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Processes reference verification for a webform submission.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $webform_submission
   *   The webform submission.
   * @param array $webform_config
   *   The webform configuration.
   */
  protected function processReferences(WebformSubmissionInterface $webform_submission, array $webform_config): void {
    try {
      $processed = $this->referenceService->processSubmissionReferences(
        $webform_submission,
        $webform_config
      );

      if ($processed > 0) {
        $this->logger->info('Processed @count references for submission @id', [
          '@count' => $processed,
          '@id' => $webform_submission->id(),
        ]);
      }
      else {
        $this->logger->warning('No references processed for submission @id', [
          '@id' => $webform_submission->id(),
        ]);
      }

    }
    catch (\Exception $e) {
      $this->logger->error('Failed to process references for submission @id: @error', [
        '@id' => $webform_submission->id(),
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Schedules delayed processing of references.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $webform_submission
   *   The webform submission.
   * @param array $webform_config
   *   The webform configuration.
   */
  protected function scheduleDelayedProcessing(WebformSubmissionInterface $webform_submission, array $webform_config): void {
    // For now, we'll use a simple queue approach
    // In a production environment, you might want to use Drupal's Queue API
    // or a more sophisticated scheduling system
    
    $queue_data = [
      'submission_id' => $webform_submission->id(),
      'webform_config' => $webform_config,
      'scheduled_time' => time() + ($this->configuration['notification_delay'] * 60),
    ];

    // Store in a simple database table for delayed processing
    // This would be processed by a cron job or queue worker
    try {
      \Drupal::database()->insert('avt_reference_queue')
        ->fields([
          'submission_id' => $queue_data['submission_id'],
          'config_data' => json_encode($queue_data),
          'scheduled_time' => $queue_data['scheduled_time'],
          'status' => 'pending',
          'created' => time(),
        ])
        ->execute();

      $this->logger->info('Scheduled delayed reference processing for submission @id', [
        '@id' => $webform_submission->id(),
      ]);

    }
    catch (\Exception $e) {
      $this->logger->error('Failed to schedule delayed processing: @error', [
        '@error' => $e->getMessage(),
      ]);
      
      // Fallback to immediate processing
      $this->processReferences($webform_submission, $webform_config);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getSummary(): array {
    $summary = parent::getSummary();
    
    $summary['#settings'] = [
      'reference_field' => $this->configuration['reference_field'],
      'reference_count' => $this->configuration['reference_count'],
      'auto_send_emails' => $this->configuration['auto_send_emails'],
      'notification_delay' => $this->configuration['notification_delay'],
    ];

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function isEnabled(): bool {
    // Check if the module is globally enabled
    $config = $this->configFactory->get('avt_custom_webform.settings');
    $module_enabled = $config->get('module_enabled') ?? TRUE;
    
    if (!$module_enabled) {
      return FALSE;
    }

    // Check if enabled for this specific webform
    $enabled_webforms = $config->get('enabled_webforms') ?? [];
    $webform_id = $this->getWebform()->id();
    
    return in_array($webform_id, $enabled_webforms, TRUE);
  }

  /**
   * Stores submission for manual processing later.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $webform_submission
   *   The webform submission to store.
   */
  protected function storeForManualProcessing(WebformSubmissionInterface $webform_submission): void {
    try {
      // Use the reference service to store submission with manual status
      $webform_config = [
        'reference_field' => $this->configuration['reference_field'],
        'reference_count' => $this->configuration['reference_count'],
        'email_subfield' => $this->configuration['email_subfield'],
        'name_subfield' => $this->configuration['name_subfield'],
        'position_subfield' => $this->configuration['position_subfield'] ?? '',
      ];

      // Extract references but don't send emails yet
      $submission_data = $webform_submission->getData();
      $reference_field = $webform_config['reference_field'];
      
      if (!isset($submission_data[$reference_field]) || !is_array($submission_data[$reference_field])) {
        $this->logger->warning('Reference field @field not found or invalid in submission @id', [
          '@field' => $reference_field,
          '@id' => $webform_submission->id(),
        ]);
        return;
      }

      // Store in pending manual processing status
      $this->referenceService->storeSubmissionForManualProcessing(
        $webform_submission,
        $webform_config
      );

    } catch (\Exception $e) {
      $this->logger->error('Error storing submission for manual processing: @error', [
        '@error' => $e->getMessage(),
      ]);
    }
  }

}