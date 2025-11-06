<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Plugin\WebformElement;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformElement\WebformEntitySelect;
use Drupal\webform\WebformSubmissionInterface;

/**
 * Provides an enhanced 'internship_topic_select' element for webforms.
 *
 * This element provides:
 * - Automatic academic year filtering based on webform settings
 * - Department grouping and filtering
 * - Enhanced display with topic codes and faculty names
 * - Position availability information
 * - Better accessibility features
 *
 * @WebformElement(
 *   id = "internship_topic_select",
 *   label = @Translation("Internship Topic Select"),
 *   description = @Translation("Enhanced topic selection with academic year filtering and improved UX."),
 *   category = @Translation("Entity reference elements"),
 * )
 */
class InternshipTopicSelect extends WebformEntitySelect {

  /**
   * {@inheritdoc}
   */
  protected function defineDefaultProperties() {
    $properties = parent::defineDefaultProperties() + [
      // Academic year filtering
      'academic_year_filter' => '',
      'auto_detect_year' => TRUE,
      
      // Department filtering
      'department_filter' => '',
      'show_department_filter' => FALSE,
      
      // Display options
      'show_department_grouping' => TRUE,
      'show_position_count' => TRUE,
      'show_topic_codes' => TRUE,
      'show_faculty_names' => TRUE,
      
      // Filtering options
      'filter_active_only' => TRUE,
      'hide_unavailable' => FALSE,
      
      // Sort options
      'sort_by' => 'department_topic_code',
    ];

    // Set defaults for entity select
    $properties['target_type'] = 'node';
    $properties['selection_handler'] = 'internship_topic_selection';
    $properties['selection_settings'] = [
      'target_bundles' => ['internship_topic'],
      'sort' => ['field' => 'title', 'direction' => 'ASC'],
    ];

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function getDefaultProperties() {
    $properties = parent::getDefaultProperties();
    
    // Override target type and selection handler
    $properties['target_type'] = 'node';
    $properties['selection_handler'] = 'internship_topic_selection';
    
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);

    // Remove the target type selector since we're fixed on nodes
    if (isset($form['entity_reference']['target_type'])) {
      $form['entity_reference']['target_type']['#access'] = FALSE;
      $form['entity_reference']['target_type']['#value'] = 'node';
    }

    // Override selection handler
    if (isset($form['entity_reference']['selection_handler'])) {
      $form['entity_reference']['selection_handler']['#access'] = FALSE;
      $form['entity_reference']['selection_handler']['#value'] = 'internship_topic_selection';
    }

    // Academic Year Configuration
    $form['academic_year'] = [
      '#type' => 'details',
      '#title' => $this->t('📅 Academic Year Filtering'),
      '#open' => TRUE,
    ];

    $form['academic_year']['auto_detect_year'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto-detect academic year from webform settings'),
      '#description' => $this->t('Use the academic year configured for this webform in AVT Internship Settings.'),
      '#default_value' => TRUE,
    ];

    $form['academic_year']['academic_year_filter'] = [
      '#type' => 'select',
      '#title' => $this->t('Manual academic year override'),
      '#description' => $this->t('Override auto-detection with a specific academic year.'),
      '#options' => [
        '' => $this->t('- Use auto-detection -'),
        'all' => $this->t('- Show all years -'),
        '2023-24' => $this->t('2023-24'),
        '2024-25' => $this->t('2024-25'),
        '2025-26' => $this->t('2025-26'),
        '2026-27' => $this->t('2026-27'),
        '2027-28' => $this->t('2027-28'),
        '2028-29' => $this->t('2028-29'),
      ],
      '#states' => [
        'visible' => [
          ':input[name="properties[auto_detect_year]"]' => ['checked' => FALSE],
        ],
      ],
    ];

    // Department Configuration
    $form['department'] = [
      '#type' => 'details',
      '#title' => $this->t('🏢 Department Filtering'),
      '#open' => FALSE,
    ];

    $form['department']['show_department_filter'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show department filter to users'),
      '#description' => $this->t('Add a department selection field that filters topics dynamically.'),
    ];

    $form['department']['department_filter'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Pre-filter by department (admin only)'),
      '#description' => $this->t('Restrict topics to a specific department. Leave empty to show all departments.'),
      '#target_type' => 'taxonomy_term',
      '#selection_settings' => [
        'target_bundles' => ['department'],
      ],
    ];

    $form['department']['show_department_grouping'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Group topics by department'),
      '#description' => $this->t('Display topics grouped by department in the selection list.'),
      '#default_value' => TRUE,
    ];

    // Display Configuration
    $form['display'] = [
      '#type' => 'details',
      '#title' => $this->t('🎨 Display Options'),
      '#open' => FALSE,
    ];

    $form['display']['show_topic_codes'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show topic codes'),
      '#description' => $this->t('Display topic codes like [AE01], [CS15] in the selection list.'),
      '#default_value' => TRUE,
    ];

    $form['display']['show_faculty_names'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show faculty names'),
      '#description' => $this->t('Display supervising faculty names in the selection list.'),
      '#default_value' => TRUE,
    ];

    $form['display']['show_position_count'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show position availability'),
      '#description' => $this->t('Display available positions count for each topic.'),
      '#default_value' => TRUE,
    ];

    $form['display']['sort_by'] = [
      '#type' => 'select',
      '#title' => $this->t('Sort topics by'),
      '#options' => [
        'department_topic_code' => $this->t('Department, then Topic Code'),
        'topic_code' => $this->t('Topic Code'),
        'title' => $this->t('Title (A-Z)'),
        'faculty_name' => $this->t('Faculty Name'),
        'created' => $this->t('Creation Date (newest first)'),
      ],
      '#default_value' => 'department_topic_code',
    ];

    // Filtering Configuration
    $form['filtering'] = [
      '#type' => 'details',
      '#title' => $this->t('🔍 Availability Filtering'),
      '#open' => FALSE,
    ];

    $form['filtering']['filter_active_only'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show only active topics'),
      '#description' => $this->t('Filter out topics that are not active.'),
      '#default_value' => TRUE,
    ];

    $form['filtering']['hide_unavailable'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide topics with no available positions'),
      '#description' => $this->t('Completely hide topics where all positions are filled.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function prepareElementSelectionSettingsValue(array &$element) {
    parent::prepareElementSelectionSettingsValue($element);
    
    // Pass our custom settings to the selection handler
    $element['#selection_settings'] = array_merge(
      $element['#selection_settings'] ?? [],
      [
        'academic_year_filter' => $element['#academic_year_filter'] ?? '',
        'department_filter' => $element['#department_filter'] ?? '',
        'sort_by' => $element['#sort_by'] ?? 'department_topic_code',
        'filter_active_only' => $element['#filter_active_only'] ?? TRUE,
        'show_department_grouping' => $element['#show_department_grouping'] ?? TRUE,
      ]
    );
  }

  /**
   * {@inheritdoc}
   */
  public function prepare(array &$element, WebformSubmissionInterface $webform_submission = NULL) {
    parent::prepare($element, $webform_submission);

    // Add custom CSS classes for styling
    $element['#attributes']['class'][] = 'internship-topic-select';
    
    // Add department filter if enabled
    if (!empty($element['#show_department_filter'])) {
      $element = $this->addDepartmentFilter($element);
    }

    // Add help text about academic year filtering
    if (!empty($element['#auto_detect_year'])) {
      $webform_id = $webform_submission ? $webform_submission->getWebform()->id() : NULL;
      if ($webform_id) {
        $config = \Drupal::config('avt_topic_filter.webform_settings');
        $academic_year = $config->get('webform_settings.' . $webform_id . '.academic_year');
        if ($academic_year) {
          $year_display = $this->convertYearFormat($academic_year);
          $element['#description'] = (string) $element['#description'] . ' ' . 
            $this->t('<em>Showing topics for academic year: @year</em>', ['@year' => $year_display]);
        }
      }
    }
  }

  /**
   * Add a department filter field to the element.
   */
  protected function addDepartmentFilter(array $element): array {
    // This would require additional AJAX handling
    // For now, we'll document this as a future enhancement
    return $element;
  }

  /**
   * Convert year format from short (2025) to full (2025-26).
   */
  protected function convertYearFormat(string $year): string {
    // If already in full format, return as is
    if (preg_match('/^\d{4}-\d{2}$/', $year)) {
      return $year;
    }

    // Convert short year to academic year format
    if (preg_match('/^(\d{4})$/', $year, $matches)) {
      $start_year = (int) $matches[1];
      $end_year = $start_year + 1;
      return sprintf('%d-%02d', $start_year, $end_year % 100);
    }

    return $year;
  }

}