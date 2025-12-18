<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure topic submission period settings.
 */
class TopicSettingsForm extends ConfigFormBase {

  /**
   * The entity type manager.
   */
  protected $entityTypeManager;

  /**
   * Constructs a TopicSettingsForm object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.topic_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_topic_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.topic_settings');
    
    // Attach dashboard styles
    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';

    // Page header
    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="dashboard-header dean-header" style="margin-bottom: 30px;">
        <div class="title-block">
          <h1>⚙️ Topic Submission Period Settings</h1>
          <p>Configure the Internship year and submission period for faculty topic submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Navigation breadcrumb
    $form['breadcrumb'] = [
      '#type' => 'markup',
      '#markup' => '<div class="topic-actions-bar" style="margin-bottom: 20px;">
        <a href="/dean/topic-management" class="btn-back">← Topic Management</a>
      </div>',
      '#weight' => -99,
    ];

    // Display current period status at the top
    $current_time = new DrupalDateTime();
    $period_start = $config->get('period_start') ? 
      DrupalDateTime::createFromFormat('Y-m-d H:i:s', $config->get('period_start')) : NULL;
    $period_end = $config->get('period_end') ? 
      DrupalDateTime::createFromFormat('Y-m-d H:i:s', $config->get('period_end')) : NULL;
    
    $is_active = FALSE;
    $status_message = '';
    $status_icon = '⏸️';
    $status_class = 'warning';
    
    if ($period_start && $period_end) {
      if ($current_time < $period_start) {
        $days_until = $current_time->diff($period_start)->days;
        $status_message = $this->t('Scheduled to open in @days days (@date)', [
          '@days' => $days_until,
          '@date' => $period_start->format('F j, Y g:i A'),
        ]);
        $status_icon = '🔵';
        $status_class = 'info';
      }
      elseif ($current_time > $period_end) {
        $status_message = $this->t('Period ended on @date - Configure new period to reopen', [
          '@date' => $period_end->format('F j, Y g:i A'),
        ]);
        $status_icon = '⚠️';
        $status_class = 'warning';
      }
      else {
        $is_active = TRUE;
        $days_left = $period_end->diff($current_time)->days;
        $status_message = $this->t('Currently OPEN - Accepting submissions (@days days remaining)', [
          '@days' => $days_left,
        ]);
        $status_icon = '🟢';
        $status_class = 'success';
      }
    }
    else {
      $status_message = $this->t('Not configured - Please set submission period dates below');
      $status_icon = '⚠️';
      $status_class = 'warning';
    }

    $alert_class = $is_active ? 'alert-success' : ($status_class === 'error' ? 'alert-danger' : 'alert-warning');
    $border_color = $is_active ? '#28a745' : ($status_class === 'error' ? '#dc3545' : '#ffc107');
    
    $form['current_status'] = [
      '#type' => 'markup',
      '#markup' => '<div class="mb-4">
        <div class="alert ' . $alert_class . ' shadow-sm" role="alert" style="border-left: 5px solid ' . $border_color . '; border-radius: 8px;">
          <div class="d-flex align-items-center">
            <div class="flex-shrink-0 me-3" style="font-size: 48px;">' . $status_icon . '</div>
            <div class="flex-grow-1">
              <h4 class="alert-heading mb-2">Current Period Status</h4>
              <p class="mb-0">' . $status_message . '</p>
            </div>
          </div>
        </div>
      </div>',
      '#weight' => -90,
    ];

    // Help text
    $form['help'] = [
      '#type' => 'markup',
      '#markup' => '<div class="dashboard-section p-4" style="margin-bottom: 30px; padding: 25px; background: #e7f3ff; border-left: 4px solid #0066cc; border-radius: 8px;">
        <h3 style="margin-top: 0; margin-bottom: 20px; color: #0066cc;">📘 Configuration Instructions</h3>
        <ul style="margin-bottom: 0; line-height: 2.2; padding-left: 25px;">
          <li style="margin-bottom: 12px;">Set the <strong>Internship Title</strong> to help faculty identify the submission period (e.g., "Summer 2025 Internship")</li>
          <li style="margin-bottom: 12px;">Set the <strong>Internship Year</strong> for which topics will be submitted</li>
          <li style="margin-bottom: 12px;">Define <strong>Start Date/Time</strong> when faculty can begin submitting topics</li>
          <li style="margin-bottom: 12px;">Define <strong>End Date/Time</strong> when submissions will automatically close</li>
        </ul>
      </div>',
      '#weight' => -80,
    ];

    // Main configuration section
    $form['configuration'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('📅 Period Configuration'),
      '#weight' => 0,
      '#attributes' => ['class' => ['dashboard-section'], 'style' => 'padding: 35px; margin-bottom: 30px; border: 2px solid #dee2e6; border-radius: 8px; background: #ffffff;'],
    ];

    $form['configuration']['internship_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('📋 Internship Title'),
      '#description' => $this->t('A descriptive title for this submission period (e.g., "Summer 2025 Internship" or "Year-Round Internship 2024-25"). Faculty will see this title when submitting topics.'),
      '#default_value' => $config->get('internship_title') ?? '',
      '#required' => TRUE,
      '#maxlength' => 100,
      '#attributes' => ['style' => 'width: 100%; font-size: 16px; padding: 10px;'],
    ];

    $form['configuration']['current_academic_year'] = [
      '#type' => 'textfield',
      '#title' => $this->t('📚 Internship Year'),
      '#description' => $this->t('The Internship year for which faculty can submit internship topics (e.g., 2024-25, 2025-26).'),
      '#default_value' => $config->get('current_academic_year') ?? '2024-25',
      '#required' => TRUE,
      '#maxlength' => 20,
      '#placeholder' => '2024-25',
      '#attributes' => ['style' => 'max-width: 300px; font-size: 16px; padding: 10px; margin-top: 25px;'],
    ];

    $form['configuration']['dates'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row'], 'style' => 'margin-top: 25px;'],
    ];

    $form['configuration']['dates']['period_start'] = [
      '#type' => 'datetime',
      '#title' => $this->t('🟢 Submission Period Start'),
      '#description' => $this->t('Date and time when faculty can start submitting topics. Submissions will be automatically enabled at this time.'),
      '#default_value' => $config->get('period_start') ? 
        DrupalDateTime::createFromFormat('Y-m-d H:i:s', $config->get('period_start')) : NULL,
      '#required' => TRUE,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    $form['configuration']['dates']['period_end'] = [
      '#type' => 'datetime',
      '#title' => $this->t('🔴 Submission Period End'),
      '#description' => $this->t('Date and time when the submission period closes. Submissions will be automatically disabled after this time.'),
      '#default_value' => $config->get('period_end') ? 
        DrupalDateTime::createFromFormat('Y-m-d H:i:s', $config->get('period_end')) : NULL,
      '#required' => TRUE,
      '#prefix' => '<div class="col-md-6">',
      '#suffix' => '</div>',
    ];

    // Quick tips section
    $form['tips'] = [
      '#type' => 'markup',
      '#markup' => '<div class="dashboard-section" style="margin-top: 30px; padding: 25px; background: #f8f9fa; border-radius: 8px;">
        <h3 style="margin-top: 0; margin-bottom: 20px; color: #6c757d;">💡 Quick Tips</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
          <div style="padding: 20px; background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <strong style="color: #0066cc;">📅 Planning Ahead:</strong><br>
            <span style="color: #666; font-size: 14px; line-height: 1.6;">Set the period dates well in advance and notify faculty via email about the submission window.</span>
          </div>
          <div style="padding: 20px; background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <strong style="color: #0066cc;">⏰ Time Management:</strong><br>
            <span style="color: #666; font-size: 14px; line-height: 1.6;">Allow sufficient time (2-4 weeks) for faculty to prepare and submit quality topics.</span>
          </div>
          <div style="padding: 20px; background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <strong style="color: #0066cc;">🔄 Automatic Control:</strong><br>
            <span style="color: #666; font-size: 14px; line-height: 1.6;">Submissions automatically open/close based on start and end dates. No manual intervention needed.</span>
          </div>
          <div style="padding: 20px; background: white; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <strong style="color: #0066cc;">✏️ Clear Titles:</strong><br>
            <span style="color: #666; font-size: 14px; line-height: 1.6;">Use descriptive internship titles so faculty can easily identify which program they are submitting for.</span>
          </div>
        </div>
      </div>',
      '#weight' => 100,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $period_start = $form_state->getValue('period_start');
    $period_end = $form_state->getValue('period_end');

    if ($period_start instanceof DrupalDateTime && $period_end instanceof DrupalDateTime) {
      if ($period_end <= $period_start) {
        $form_state->setErrorByName('period_end', $this->t('The end date must be after the start date.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $period_start = $form_state->getValue('period_start');
    $period_end = $form_state->getValue('period_end');
    $academic_year = $form_state->getValue('current_academic_year');

    // Add academic year to field_academic_year allowed values if not exists
    $this->addAcademicYearToField($academic_year);

    $this->config('avt_internship.topic_settings')
      ->set('internship_title', $form_state->getValue('internship_title'))
      ->set('current_academic_year', $academic_year)
      ->set('period_start', $period_start instanceof DrupalDateTime ? 
        $period_start->format('Y-m-d H:i:s') : NULL)
      ->set('period_end', $period_end instanceof DrupalDateTime ? 
        $period_end->format('Y-m-d H:i:s') : NULL)
      ->set('submission_status', 'open')
      ->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Add academic year to field_academic_year allowed values.
   */
  protected function addAcademicYearToField($academic_year) {
    if (empty($academic_year)) {
      return;
    }

    try {
      // Convert format from "2024-25" to "2024_25"
      $academic_year_value = str_replace('-', '_', $academic_year);

      // Use config directly to avoid entity save validation issues
      $config_factory = \Drupal::configFactory();
      $config = $config_factory->getEditable('field.storage.node.field_academic_year');
      $allowed_values = $config->get('settings.allowed_values') ?: [];
      
      $value_exists = FALSE;
      foreach ($allowed_values as $item) {
        if (isset($item['value']) && $item['value'] === $academic_year_value) {
          $value_exists = TRUE;
          break;
        }
      }

      if (!$value_exists) {
        // Add new academic year with proper scalar values
        $allowed_values[] = [
          'value' => $academic_year_value,
          'label' => $academic_year,
        ];
        
        $config->set('settings.allowed_values', $allowed_values);
        $config->save();

        // Clear field definition cache
        \Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();

        $this->messenger()->addStatus($this->t('Internship year @year has been added to the system.', [
          '@year' => $academic_year,
        ]));
      }
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error adding Internship year: @message', [
        '@message' => $e->getMessage(),
      ]));
    }
  }

}
