<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\webform\Entity\Webform;
use Drupal\avt_internship\Service\WebformTopicFilterService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure AVT Internship settings.
 */
class InternshipSettingsForm extends ConfigFormBase {

  /**
   * The webform topic filter service.
   *
   * @var \Drupal\avt_internship\Service\WebformTopicFilterService
   */
  protected $webformTopicFilterService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->webformTopicFilterService = $container->get('avt_internship.webform_topic_filter');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['avt_internship.settings', 'avt_topic_filter.webform_settings'];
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

    // Topic Filtering Settings
    $form['topic_filtering'] = [
      '#type' => 'details',
      '#title' => $this->t('🎯 Advanced Topic Filtering per Webform'),
      '#description' => $this->t('Configure flexible filtering conditions for internship topics per webform. Perfect for managing multiple concurrent forms (Summer 2025, Summer 2026, etc.) with different topic sets.'),
      '#open' => TRUE,
    ];

    // Get all webforms that might have internship topic fields
    $webforms = Webform::loadMultiple();
    $topic_config = $this->config('avt_topic_filter.webform_settings');
    
    $webforms_with_topics = [];
    foreach ($webforms as $webform_id => $webform) {
      $elements = $webform->getElementsDecoded();
      if ($this->hasInternshipTopicField($elements)) {
        $webforms_with_topics[$webform_id] = $webform->label();
      }
    }
    
    if (!empty($webforms_with_topics)) {
      // Add overview of existing configurations
      $form['topic_filtering']['overview'] = [
        '#type' => 'details',
        '#title' => $this->t('📊 Current Form Configuration Overview'),
        '#description' => $this->t('Quick overview of all your webforms and their current filter settings.'),
        '#open' => FALSE,
      ];
      
      $overview_data = $this->buildFormsOverview($webforms_with_topics, $topic_config);
      $form['topic_filtering']['overview']['table'] = [
        '#type' => 'table',
        '#header' => [
          $this->t('Webform'),
          $this->t('Filter Summary'),
          $this->t('Estimated Topics'),
          $this->t('Status'),
          $this->t('Actions'),
        ],
        '#rows' => $overview_data,
        '#attributes' => ['class' => ['webform-overview-table']],
      ];

      // Add bulk management tools for multiple forms
      $form['topic_filtering']['bulk_management'] = [
        '#type' => 'details',
        '#title' => $this->t('🔧 Bulk Management Tools'),
        '#description' => $this->t('Tools for managing multiple forms simultaneously. Useful when updating academic years or applying common filters.'),
        '#open' => FALSE,
      ];

      $form['topic_filtering']['bulk_management']['bulk_academic_year'] = [
        '#type' => 'container',
        '#attributes' => ['style' => 'display: flex; gap: 10px; align-items: end; margin: 10px 0;'],
      ];

      $form['topic_filtering']['bulk_management']['bulk_academic_year']['year_select'] = [
        '#type' => 'select',
        '#title' => $this->t('Academic Year'),
        '#options' => [
          '2025-26' => $this->t('2025-26'),
          '2026-27' => $this->t('2026-27'),
          '2027-28' => $this->t('2027-28'),
          '2028-29' => $this->t('2028-29'),
        ],
        '#attributes' => ['style' => 'width: 120px;'],
      ];

      $form['topic_filtering']['bulk_management']['bulk_academic_year']['forms_select'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Apply to forms'),
        '#options' => $webforms_with_topics,
        '#attributes' => ['style' => 'max-height: 120px; overflow-y: auto; border: 1px solid #ccc; padding: 10px;'],
      ];

      $form['topic_filtering']['bulk_management']['bulk_academic_year']['apply_bulk'] = [
        '#type' => 'submit',
        '#value' => $this->t('Apply Academic Year Filter'),
        '#submit' => ['::applyBulkAcademicYear'],
        '#attributes' => ['class' => ['button', 'button--primary']],
      ];

      $form['topic_filtering']['bulk_management']['bulk_templates'] = [
        '#type' => 'container',
        '#attributes' => ['style' => 'margin: 20px 0;'],
      ];

      $form['topic_filtering']['bulk_management']['bulk_templates']['title'] = [
        '#markup' => '<h4>' . $this->t('Quick Templates for New Forms') . '</h4>',
      ];

      $templates = [
        'summer_template' => ['label' => $this->t('Summer Internship Template'), 'icon' => '☀️'],
        'winter_template' => ['label' => $this->t('Winter Program Template'), 'icon' => '❄️'],
        'phd_template' => ['label' => $this->t('PhD Research Template'), 'icon' => '🎓'],
        'dept_template' => ['label' => $this->t('Department-Specific Template'), 'icon' => '🏢'],
      ];

      foreach ($templates as $template_key => $template_info) {
        $form['topic_filtering']['bulk_management']['bulk_templates'][$template_key] = [
          '#type' => 'submit',
          '#value' => $template_info['icon'] . ' ' . $template_info['label'],
          '#submit' => ['::applyTemplate'],
          '#attributes' => ['class' => ['button', 'button--small'], 'style' => 'margin-right: 10px;'],
          '#name' => 'template_' . $template_key,
        ];
      }

      $form['topic_filtering']['info'] = [
        '#markup' => $this->t('<div class="messages messages--info">
          <strong>Multi-Form Management:</strong> Configure different filter conditions for each webform. This allows you to run multiple concurrent forms (e.g., Summer 2025, Summer 2026, Winter 2025) with each showing topics from specific academic years or departments.
          <br><br>
          <strong>Common Use Cases:</strong>
          <ul>
            <li><strong>Multiple Years:</strong> Summer 2025 shows 2025-26 topics, Summer 2026 shows 2026-27 topics</li>
            <li><strong>Department-Specific:</strong> CS Summer Form shows only Computer Science topics</li>
            <li><strong>Program-Specific:</strong> PhD Form shows research-heavy topics, UG Form shows beginner topics</li>
          </ul>
        </div>'),
      ];

      foreach ($webforms_with_topics as $webform_id => $webform_label) {
        $form['topic_filtering']['webform_' . $webform_id] = [
          '#type' => 'details',
          '#title' => $this->t('🎯 Filters for "@title"', ['@title' => $webform_label]),
          '#description' => $this->t('Configure which topics should appear in this webform by setting filter conditions.'),
          '#open' => FALSE,
        ];

        // Get existing conditions
        $existing_conditions = $topic_config->get('webform_settings.' . $webform_id . '.conditions') ?: [];
        
        // Ensure at least one condition row exists
        if (empty($existing_conditions)) {
          $existing_conditions = [['field' => '', 'operator' => 'equals', 'value' => '']];
        }

        $form['topic_filtering']['webform_' . $webform_id]['conditions'] = [
          '#type' => 'container',
          '#tree' => TRUE,
          '#attributes' => ['class' => ['filter-conditions-wrapper']],
        ];

        foreach ($existing_conditions as $condition_index => $condition) {
          $condition_container = &$form['topic_filtering']['webform_' . $webform_id]['conditions'][$condition_index];
          
          $condition_container = [
            '#type' => 'container',
            '#attributes' => ['class' => ['filter-condition-row'], 'style' => 'display: flex; gap: 10px; margin-bottom: 10px; align-items: end;'],
          ];

          if ($condition_index > 0) {
            $condition_container['logic'] = [
              '#type' => 'select',
              '#title' => $condition_index === 1 ? $this->t('Logic') : '',
              '#options' => [
                'AND' => $this->t('AND'),
                'OR' => $this->t('OR'),
              ],
              '#default_value' => $condition['logic'] ?? 'AND',
              '#attributes' => ['style' => 'width: 80px;'],
            ];
          }

          $condition_container['field'] = [
            '#type' => 'select',
            '#title' => $condition_index === 0 ? $this->t('Field') : '',
            '#options' => $this->getTopicFieldOptions(),
            '#default_value' => $condition['field'] ?? '',
            '#empty_option' => $this->t('- Select field -'),
            '#attributes' => ['style' => 'min-width: 150px;'],
          ];

          $condition_container['operator'] = [
            '#type' => 'select',
            '#title' => $condition_index === 0 ? $this->t('Operator') : '',
            '#options' => $this->getOperatorOptionsForField($condition['field'] ?? ''),
            '#default_value' => $condition['operator'] ?? 'is_one_of',
            '#attributes' => [
              'style' => 'min-width: 140px;',
              'class' => ['filter-operator'],
              'data-field' => $condition['field'] ?? '',
            ],
          ];

          // Determine if we should show dropdown or text input based on field and operator
          $field_name = $condition['field'] ?? '';
          $operator = $condition['operator'] ?? 'is_one_of';
          $available_values = $this->getFieldAvailableValues($field_name);
          
          $show_options = !empty($available_values) && in_array($operator, ['is_one_of', 'is_all_of', 'is_none_of']);
          
          if ($show_options) {
            $condition_container['options'] = [
              '#type' => 'select',
              '#title' => $condition_index === 0 ? $this->t('Options') : '',
              '#options' => ['select_all' => $this->t('Select all')] + $available_values,
              '#multiple' => TRUE,
              '#size' => min(6, count($available_values) + 1),
              '#default_value' => !empty($condition['value']) ? explode(',', $condition['value']) : [],
              '#attributes' => ['style' => 'min-width: 180px;'],
            ];
            
            // Hidden field to store the actual value
            $condition_container['value'] = [
              '#type' => 'hidden',
              '#default_value' => $condition['value'] ?? '',
            ];
          } else {
            $condition_container['value'] = [
              '#type' => 'textfield',
              '#title' => $condition_index === 0 ? $this->t('Value') : '',
              '#default_value' => $condition['value'] ?? '',
              '#placeholder' => $this->getValuePlaceholder($field_name, $operator),
              '#attributes' => ['style' => 'min-width: 150px;'],
            ];
          }

          $condition_container['remove'] = [
            '#type' => 'submit',
            '#value' => $this->t('Remove'),
            '#submit' => ['::removeCondition'],
            '#ajax' => [
              'callback' => '::ajaxRebuildConditions',
              'wrapper' => 'webform-' . $webform_id . '-conditions',
              'effect' => 'fade',
            ],
            '#attributes' => [
              'class' => ['button', 'button--small', 'button--danger'],
              'style' => 'margin-top: 0;',
            ],
            '#name' => 'remove_' . $webform_id . '_' . $condition_index,
          ];
        }

        $form['topic_filtering']['webform_' . $webform_id]['add_condition'] = [
          '#type' => 'submit',
          '#value' => $this->t('+ Add Condition'),
          '#submit' => ['::addCondition'],
          '#ajax' => [
            'callback' => '::ajaxRebuildConditions',
            'wrapper' => 'webform-' . $webform_id . '-conditions',
            'effect' => 'fade',
          ],
          '#attributes' => ['class' => ['button', 'button--small']],
          '#name' => 'add_' . $webform_id,
        ];

        // Quick preset filters
        $form['topic_filtering']['webform_' . $webform_id]['presets'] = [
          '#type' => 'details',
          '#title' => $this->t('📋 Quick Preset Filters'),
          '#description' => $this->t('Click to apply common filter combinations instantly.'),
          '#open' => FALSE,
        ];

        $form['topic_filtering']['webform_' . $webform_id]['presets']['preset_buttons'] = [
          '#type' => 'container',
          '#attributes' => ['style' => 'display: flex; gap: 10px; flex-wrap: wrap;'],
        ];

        $presets = [
          'summer_2025' => ['label' => $this->t('Summer 2025-26'), 'icon' => '☀️'],
          'summer_2026' => ['label' => $this->t('Summer 2026-27'), 'icon' => '🌅'],
          'summer_2027' => ['label' => $this->t('Summer 2027-28'), 'icon' => '🌄'],
          'winter_2025' => ['label' => $this->t('Winter 2025-26'), 'icon' => '❄️'],
          'active_only' => ['label' => $this->t('Active Topics Only'), 'icon' => '✅'],
          'with_positions' => ['label' => $this->t('With Available Positions'), 'icon' => '👥'],
          'cs_dept' => ['label' => $this->t('Computer Science Only'), 'icon' => '💻'],
          'physics_dept' => ['label' => $this->t('Physics Only'), 'icon' => '⚛️'],
          'clear_all' => ['label' => $this->t('Clear All Filters'), 'icon' => '🗑️'],
        ];

        foreach ($presets as $preset_key => $preset_info) {
          $form['topic_filtering']['webform_' . $webform_id]['presets']['preset_buttons'][$preset_key] = [
            '#type' => 'submit',
            '#value' => $preset_info['icon'] . ' ' . $preset_info['label'],
            '#submit' => ['::applyPreset'],
            '#attributes' => ['class' => ['button', 'button--small']],
            '#name' => 'preset_' . $webform_id . '_' . $preset_key,
          ];
        }
      }
      
      $form['topic_filtering']['help'] = [
        '#type' => 'details',
        '#title' => $this->t('📚 Setup Examples'),
        '#open' => FALSE,
      ];
      
      $form['topic_filtering']['help']['examples'] = [
        '#markup' => $this->t('
          <h4>Common Setup Patterns:</h4>
          <ul>
            <li><strong>Annual Forms:</strong> Create "Summer Internship 2025" and set academic year to "2025-26"</li>
            <li><strong>Rolling Applications:</strong> Keep academic year empty to show all available topics</li>
            <li><strong>Department-Specific:</strong> Use the entity reference selection handler settings for department filtering</li>
          </ul>
          
          <h4>Using the Enhanced Topic Selection:</h4>
          <ol>
            <li>In your webform, add an <strong>"Internship Topic Select"</strong> element (found in Entity reference elements)</li>
            <li>The element will automatically use the academic year you set here</li>
            <li>Topics will be nicely formatted with codes, faculty names, and availability info</li>
          </ol>
        '),
      ];
    } else {
      $form['topic_filtering']['no_webforms'] = [
        '#markup' => $this->t('
          <div class="messages messages--warning">
            <strong>No webforms with topic fields found.</strong><br>
            To use topic filtering, create a webform and add an <strong>"Internship Topic Select"</strong> element or use 
            <strong>"Entity Select"</strong> targeting internship topic nodes.
          </div>
        '),
      ];
    }

    // Add CSS and JS for enhanced UI
    $form['#attached']['library'][] = 'avt_internship/topic_filtering';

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
    $topic_config = $this->config('avt_topic_filter.webform_settings');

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

    // Save flexible filtering conditions for each webform
    $webforms = Webform::loadMultiple();
    foreach ($webforms as $webform_id => $webform) {
      $elements = $webform->getElementsDecoded();
      
      // Check if this webform has internship topic fields
      if ($this->hasInternshipTopicField($elements)) {
        $webform_key = 'webform_' . $webform_id;
        
        // Get conditions from form state
        $conditions_path = ['topic_filtering', $webform_key, 'conditions'];
        if ($form_state->hasValue($conditions_path)) {
          $conditions = $form_state->getValue($conditions_path) ?: [];
          
          // Filter out empty conditions and process options field
          $valid_conditions = [];
          foreach ($conditions as $condition) {
            if (!empty($condition['field']) && !empty($condition['operator'])) {
              // Handle options field for multi-select operators
              if (!empty($condition['options']) && is_array($condition['options'])) {
                // Remove 'select_all' and convert to comma-separated string
                $options = array_filter($condition['options'], function($val) {
                  return $val !== 'select_all';
                });
                $condition['value'] = implode(',', $options);
                unset($condition['options']); // Clean up
              }
              
              $valid_conditions[] = $condition;
            }
          }
          
          // Save conditions to config
          $topic_config->set('webform_settings.' . $webform_id . '.conditions', $valid_conditions);
          
          // Log the configuration change
          if (!empty($valid_conditions)) {
            \Drupal::logger('avt_internship')->info('Topic filtering conditions updated for webform @webform_id: @conditions', [
              '@webform_id' => $webform_id,
              '@conditions' => json_encode($valid_conditions),
            ]);
          }
        }
      }
    }
    
    $topic_config->save();

    \Drupal::logger('avt_internship')->info('Internship settings and topic filtering updated by user @uid', [
      '@uid' => $this->currentUser()->id(),
    ]);

    parent::submitForm($form, $form_state);
  }

  /**
   * Recursively check if webform elements contain internship topic fields.
   *
   * @param array $elements
   *   The webform elements array.
   *
   * @return bool
   *   TRUE if internship topic fields are found, FALSE otherwise.
   */
  private function hasInternshipTopicField(array $elements): bool {
    foreach ($elements as $element_key => $element) {
      // Skip elements that don't have a type
      if (!isset($element['#type'])) {
        continue;
      }
      
      // Check for webform_entity_select that targets internship_topic nodes
      if ($element['#type'] === 'webform_entity_select' && 
          isset($element['#target_type']) && $element['#target_type'] === 'node' &&
          isset($element['#selection_settings']['target_bundles']['internship_topic'])) {
        return TRUE;
      }
      
      // Also check for traditional select fields with topic-related names or titles
      if ($element['#type'] === 'select' && 
          (strpos($element_key, 'topic') !== FALSE || 
           strpos($element_key, 'internship') !== FALSE ||
           (isset($element['#title']) && strpos(strtolower($element['#title']), 'topic') !== FALSE))) {
        return TRUE;
      }
      
      // Recursively search in nested elements (like wizard pages)
      $nested_elements = [];
      foreach ($element as $key => $value) {
        if (is_array($value) && strpos($key, '#') !== 0) {
          $nested_elements[$key] = $value;
        }
      }
      
      if (!empty($nested_elements) && $this->hasInternshipTopicField($nested_elements)) {
        return TRUE;
      }
    }
    
    return FALSE;
  }

  /**
   * Get available internship topic fields for filtering.
   *
   * @return array
   *   Array of field options keyed by field name.
   */
  protected function getTopicFieldOptions(): array {
    return [
      'field_academic_year' => $this->t('Academic Year'),
      'field_department' => $this->t('Department'), 
      'field_topic_status' => $this->t('Topic Status'),
      'field_faculty_supervisor' => $this->t('Faculty Supervisor'),
      'field_topic_code' => $this->t('Topic Code'),
      'status' => $this->t('Published Status'),
      'field_positions_available' => $this->t('Positions Available'),
      'field_application_deadline' => $this->t('Application Deadline'),
      'field_internship_period' => $this->t('Internship Period'),
      'field_prerequisites' => $this->t('Prerequisites'),
      'created' => $this->t('Created Date'),
      'changed' => $this->t('Last Modified'),
    ];
  }

  /**
   * Get available values for a specific field (dynamic lookup).
   *
   * @param string $field_name
   *   The field name to get values for.
   *
   * @return array
   *   Array of available values for the field.
   */
  protected function getFieldAvailableValues(string $field_name): array {
    $values = [];
    
    switch ($field_name) {
      case 'field_academic_year':
        // Get all unique academic year values currently in use
        $query = \Drupal::database()->select('node__field_academic_year', 'ay');
        $query->fields('ay', ['field_academic_year_value']);
        $query->condition('ay.bundle', 'internship_topic');
        $query->distinct();
        $query->orderBy('field_academic_year_value', 'ASC');
        $result = $query->execute()->fetchCol();
        
        foreach ($result as $value) {
          if (!empty($value)) {
            $values[$value] = $value;
          }
        }
        break;
        
      case 'field_department':
        // Get department taxonomy terms
        $terms = \Drupal::entityTypeManager()
          ->getStorage('taxonomy_term')
          ->loadByProperties(['vid' => 'department']);
        
        foreach ($terms as $term) {
          $values[$term->getName()] = $term->getName();
        }
        break;
        
      case 'field_topic_status':
        // Common topic status values
        $values = [
          'active' => $this->t('Active'),
          'inactive' => $this->t('Inactive'),
          'draft' => $this->t('Draft'),
          'closed' => $this->t('Closed'),
          'pending' => $this->t('Pending'),
        ];
        break;
        
      case 'status':
        $values = [
          '1' => $this->t('Published'),
          '0' => $this->t('Unpublished'),
        ];
        break;
        
      case 'field_positions_available':
        $values = [
          '0' => '0',
          '1' => '1', 
          '2' => '2',
          '3' => '3',
          '4' => '4',
          '5' => '5',
        ];
        break;
        
      default:
        // For other fields, return empty array (will use text input)
        break;
    }
    
    return $values;
  }

  /**
   * Get available filter operators for a specific field.
   *
   * @param string $field_name
   *   The field name to get operators for.
   *
   * @return array
   *   Array of operator options.
   */
  protected function getOperatorOptionsForField(string $field_name = ''): array {
    $base_operators = [
      'is_one_of' => $this->t('Is one of'),
      'is_all_of' => $this->t('Is all of'),
      'is_none_of' => $this->t('Is none of'),
      'equals' => $this->t('Equals'),
      'not_equals' => $this->t('Not equals'),
      'contains' => $this->t('Contains'),
      'not_contains' => $this->t('Does not contain'),
      'starts_with' => $this->t('Starts with'),
      'ends_with' => $this->t('Ends with'),
      'is_empty' => $this->t('Is empty'),
      'is_not_empty' => $this->t('Is not empty'),
    ];
    
    // Add numeric/date operators for appropriate fields
    $numeric_fields = ['field_positions_available', 'created', 'changed', 'field_application_deadline'];
    if (in_array($field_name, $numeric_fields)) {
      $base_operators['greater_than'] = $this->t('Greater than');
      $base_operators['less_than'] = $this->t('Less than');
      $base_operators['greater_equal'] = $this->t('Greater than or equal');
      $base_operators['less_equal'] = $this->t('Less than or equal');
    }
    
    return $base_operators;
  }

  /**
   * Get available filter operators (legacy method for backwards compatibility).
   *
   * @return array
   *   Array of operator options.
   */
  protected function getOperatorOptions(): array {
    return $this->getOperatorOptionsForField();
  }

  /**
   * Get placeholder text for value input based on field and operator.
   *
   * @param string $field_name
   *   The field name.
   * @param string $operator
   *   The operator.
   *
   * @return string
   *   Placeholder text.
   */
  protected function getValuePlaceholder(string $field_name, string $operator): string {
    if (in_array($operator, ['is_empty', 'is_not_empty'])) {
      return $this->t('No value needed')->render();
    }
    
    switch ($field_name) {
      case 'field_academic_year':
        return $this->t('e.g., 2025-26, Phd, Masters')->render();
        
      case 'field_department':
        return $this->t('e.g., Computer Science, Physics')->render();
        
      case 'field_topic_code':
        return $this->t('e.g., CS01, PHY15')->render();
        
      case 'field_positions_available':
        return $this->t('e.g., 1, 2, 3')->render();
        
      case 'field_application_deadline':
        return $this->t('e.g., 2025-12-31')->render();
        
      case 'status':
        return $this->t('1 for published, 0 for unpublished')->render();
        
      default:
        return $this->t('Enter value')->render();
    }
  }

  /**
   * AJAX callback to add a new condition.
   */
  public function addCondition(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    $webform_id = str_replace('add_', '', $triggering_element['#name']);
    
    // Get current conditions and add a new empty one
    $conditions = $form_state->getValue(['topic_filtering', 'webform_' . $webform_id, 'conditions']) ?: [];
    $conditions[] = ['field' => '', 'operator' => 'equals', 'value' => '', 'logic' => 'AND'];
    
    $form_state->setValue(['topic_filtering', 'webform_' . $webform_id, 'conditions'], $conditions);
    $form_state->setRebuild();
    
    return $form['topic_filtering']['webform_' . $webform_id]['conditions'];
  }

  /**
   * AJAX callback to remove a condition.
   */
  public function removeCondition(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    preg_match('/remove_(.+)_(\d+)/', $triggering_element['#name'], $matches);
    
    if ($matches) {
      $webform_id = $matches[1];
      $condition_index = (int) $matches[2];
      
      $conditions = $form_state->getValue(['topic_filtering', 'webform_' . $webform_id, 'conditions']) ?: [];
      unset($conditions[$condition_index]);
      $conditions = array_values($conditions); // Re-index array
      
      $form_state->setValue(['topic_filtering', 'webform_' . $webform_id, 'conditions'], $conditions);
      $form_state->setRebuild();
    }
    
    return $form['topic_filtering']['webform_' . $webform_id]['conditions'];
  }

  /**
   * AJAX callback to rebuild conditions container.
   */
  public function ajaxRebuildConditions(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    
    // Extract webform ID from the triggering element name
    if (strpos($triggering_element['#name'], 'add_') === 0) {
      $webform_id = str_replace('add_', '', $triggering_element['#name']);
    } elseif (strpos($triggering_element['#name'], 'remove_') === 0) {
      preg_match('/remove_(.+)_\d+/', $triggering_element['#name'], $matches);
      $webform_id = $matches[1] ?? '';
    }
    
    if ($webform_id && isset($form['topic_filtering']['webform_' . $webform_id]['conditions'])) {
      return $form['topic_filtering']['webform_' . $webform_id]['conditions'];
    }
    
    return $form['topic_filtering'];
  }

  /**
   * Build an overview of all webforms and their current configurations.
   *
   * @param array $webforms_with_topics
   *   Array of webform IDs and labels that have topic fields.
   * @param object $topic_config
   *   The topic filter configuration object.
   *
   * @return array
   *   Array of table rows for the overview.
   */
  protected function buildFormsOverview(array $webforms_with_topics, $topic_config): array {
    $rows = [];
    
    foreach ($webforms_with_topics as $webform_id => $webform_label) {
      $conditions = $topic_config->get('webform_settings.' . $webform_id . '.conditions') ?: [];
      
      // Build filter summary
      $filter_summary = '';
      if (empty($conditions)) {
        $filter_summary = '<em>No filters configured</em>';
        $status = '⚠️ Unfiltered';
      } else {
        $summary_parts = [];
        foreach ($conditions as $i => $condition) {
          if (empty($condition['field'])) continue;
          
          $field_label = $this->getTopicFieldOptions()[$condition['field']] ?? $condition['field'];
          $operator_label = $this->getOperatorOptions()[$condition['operator']] ?? $condition['operator'];
          $value = $condition['value'] ?? '';
          
          $logic = ($i > 0 && isset($condition['logic'])) ? $condition['logic'] . ' ' : '';
          $summary_parts[] = $logic . $field_label . ' ' . $operator_label . ' "' . $value . '"';
        }
        $filter_summary = implode('<br>', $summary_parts);
        $status = '✅ Filtered (' . count($conditions) . ' conditions)';
      }
      
      // Estimate topics count (simplified)
      $estimated_topics = $this->estimateTopicsCount($conditions);
      
      // Build action links
      $actions = [
        '#type' => 'operations',
        '#links' => [
          'edit' => [
            'title' => $this->t('Configure'),
            'url' => Url::fromRoute('avt_internship.admin_settings', [], ['fragment' => 'edit-topic-filtering-webform-' . str_replace('_', '-', $webform_id)]),
          ],
          'view' => [
            'title' => $this->t('Preview Form'),
            'url' => Url::fromRoute('entity.webform.canonical', ['webform' => $webform_id]),
            'attributes' => ['target' => '_blank'],
          ],
        ],
      ];
      
      $rows[] = [
        'data' => [
          'webform' => [
            'data' => [
              '#markup' => '<strong>' . $webform_label . '</strong><br><small>' . $webform_id . '</small>',
            ],
          ],
          'filters' => [
            'data' => [
              '#markup' => $filter_summary,
            ],
          ],
          'topics' => [
            'data' => [
              '#markup' => '<span class="topics-count">' . $estimated_topics . '</span>',
            ],
          ],
          'status' => [
            'data' => [
              '#markup' => $status,
            ],
          ],
          'actions' => [
            'data' => \Drupal::service('renderer')->render($actions),
          ],
        ],
        'class' => [empty($conditions) ? 'warning' : 'info'],
      ];
    }
    
    return $rows;
  }

  /**
   * Estimate the number of topics that would be shown for given conditions.
   *
   * @param array $conditions
   *   The filter conditions.
   *
   * @return string
   *   Estimated count or description.
   */
  protected function estimateTopicsCount(array $conditions): string {
    if (empty($conditions)) {
      // Count all topics
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'internship_topic')
        ->condition('status', 1)
        ->accessCheck(TRUE);
      $total = $query->count()->execute();
      return $total . ' topics (all)';
    }
    
    // For filtered conditions, we could do a simplified estimate
    // but for now just return a generic message
    $valid_conditions = array_filter($conditions, function($c) {
      return !empty($c['field']) && !empty($c['operator']);
    });
    
    if (count($valid_conditions) === 1) {
      $condition = $valid_conditions[0];
      if ($condition['field'] === 'field_academic_year' && $condition['operator'] === 'equals') {
        return 'Topics from ' . $condition['value'];
      }
    }
    
    return 'Filtered (' . count($valid_conditions) . ' conditions)';
  }

  /**
   * Apply preset filter configurations.
   */
  public function applyPreset(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    preg_match('/preset_(.+)_(.+)/', $triggering_element['#name'], $matches);
    
    if ($matches) {
      $webform_id = $matches[1];
      $preset_type = $matches[2];
      
      $conditions = [];
      
      switch ($preset_type) {
        case 'summer_2025':
          $conditions = [
            ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2025-26'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
            ['field' => 'status', 'operator' => 'equals', 'value' => '1', 'logic' => 'AND'],
          ];
          break;
          
        case 'summer_2026':
          $conditions = [
            ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2026-27'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
            ['field' => 'status', 'operator' => 'equals', 'value' => '1', 'logic' => 'AND'],
          ];
          break;
          
        case 'summer_2027':
          $conditions = [
            ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2027-28'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
            ['field' => 'status', 'operator' => 'equals', 'value' => '1', 'logic' => 'AND'],
          ];
          break;
          
        case 'winter_2025':
          $conditions = [
            ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2025-26'],
            ['field' => 'field_internship_type', 'operator' => 'equals', 'value' => 'winter', 'logic' => 'AND'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
          ];
          break;
          
        case 'active_only':
          $conditions = [
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active'],
            ['field' => 'status', 'operator' => 'equals', 'value' => '1', 'logic' => 'AND'],
          ];
          break;
          
        case 'with_positions':
          $conditions = [
            ['field' => 'field_positions_available', 'operator' => 'greater_than', 'value' => '0'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
          ];
          break;
          
        case 'cs_dept':
          $conditions = [
            ['field' => 'field_department', 'operator' => 'equals', 'value' => 'Computer Science'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
          ];
          break;
          
        case 'physics_dept':
          $conditions = [
            ['field' => 'field_department', 'operator' => 'equals', 'value' => 'Physics'],
            ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
          ];
          break;
          
        case 'clear_all':
          $conditions = [['field' => '', 'operator' => 'equals', 'value' => '']];
          break;
      }
      
      $form_state->setValue(['topic_filtering', 'webform_' . $webform_id, 'conditions'], $conditions);
      $form_state->setRebuild();
      
      $this->messenger()->addStatus($this->t('Preset "@preset" applied to @webform.', [
        '@preset' => $triggering_element['#value'],
        '@webform' => $webform_id,
      ]));
    }
    
    return $form['topic_filtering']['webform_' . $webform_id]['conditions'];
  }

  /**
   * Apply academic year filter to multiple forms at once.
   */
  public function applyBulkAcademicYear(array &$form, FormStateInterface $form_state) {
    $academic_year = $form_state->getValue(['topic_filtering', 'bulk_management', 'bulk_academic_year', 'year_select']);
    $selected_forms = array_filter($form_state->getValue(['topic_filtering', 'bulk_management', 'bulk_academic_year', 'forms_select']));
    
    if (empty($academic_year) || empty($selected_forms)) {
      $this->messenger()->addWarning($this->t('Please select an academic year and at least one form.'));
      return;
    }

    $topic_config = $this->configFactory->getEditable('avt_topic_filter.webform_settings');
    $updated_forms = [];

    foreach ($selected_forms as $webform_id) {
      // Set up standard academic year filter
      $conditions = [
        ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => $academic_year],
        ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
        ['field' => 'status', 'operator' => 'equals', 'value' => '1', 'logic' => 'AND'],
      ];
      
      $topic_config->set('webform_settings.' . $webform_id . '.conditions', $conditions);
      $updated_forms[] = $webform_id;
    }

    $topic_config->save();

    $this->messenger()->addStatus($this->t('Applied academic year @year filter to @count forms: @forms', [
      '@year' => $academic_year,
      '@count' => count($updated_forms),
      '@forms' => implode(', ', $updated_forms),
    ]));

    $form_state->setRebuild();
  }

  /**
   * Apply template configurations to help with new form setup.
   */
  public function applyTemplate(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    $template_type = str_replace('template_', '', $triggering_element['#name']);

    $templates = [
      'summer_template' => [
        'description' => 'Standard summer internship configuration',
        'conditions' => [
          ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2025-26'],
          ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
          ['field' => 'field_positions_available', 'operator' => 'greater_than', 'value' => '0', 'logic' => 'AND'],
        ],
      ],
      'winter_template' => [
        'description' => 'Winter break program configuration',
        'conditions' => [
          ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2025-26'],
          ['field' => 'field_internship_type', 'operator' => 'contains', 'value' => 'winter', 'logic' => 'AND'],
          ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
        ],
      ],
      'phd_template' => [
        'description' => 'PhD research program configuration',
        'conditions' => [
          ['field' => 'field_prerequisites', 'operator' => 'contains', 'value' => 'PhD'],
          ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
          ['field' => 'field_department', 'operator' => 'not_equals', 'value' => 'Administration', 'logic' => 'AND'],
        ],
      ],
      'dept_template' => [
        'description' => 'Department-specific configuration template',
        'conditions' => [
          ['field' => 'field_department', 'operator' => 'equals', 'value' => '[SELECT_DEPARTMENT]'],
          ['field' => 'field_academic_year', 'operator' => 'equals', 'value' => '2025-26', 'logic' => 'AND'],
          ['field' => 'field_topic_status', 'operator' => 'equals', 'value' => 'active', 'logic' => 'AND'],
        ],
      ],
    ];

    if (isset($templates[$template_type])) {
      $template = $templates[$template_type];
      
      $this->messenger()->addStatus($this->t('Template "@template" ready to use: @description. Use the individual webform configuration sections below to apply this template to specific forms.', [
        '@template' => $triggering_element['#value'],
        '@description' => $template['description'],
      ]));

      // Store template in form state for reference
      $form_state->set('active_template', $template);
    }

    $form_state->setRebuild();
  }

}