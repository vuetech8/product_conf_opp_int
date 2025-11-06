<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Entity\Webform;

/**
 * Service for managing webform topic filtering configuration.
 */
class WebformTopicFilterService {

  use StringTranslationTrait;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a WebformTopicFilterService object.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager
  ) {
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Get academic year options for configuration.
   *
   * @param bool $include_current
   *   Whether to include a "current year" option.
   *
   * @return array
   *   Array of academic year options.
   */
  public function getAcademicYearOptions(bool $include_current = TRUE): array {
    $options = [];
    
    if ($include_current) {
      $options['current'] = $this->t('Current Academic Year');
    }
    
    $current_year = (int) date('Y');
    
    // Generate 10 years: 5 past, current, 4 future
    for ($i = -5; $i <= 4; $i++) {
      $year = $current_year + $i;
      $next_year = $year + 1;
      $key = sprintf('%d-%02d', $year, $next_year % 100);
      $options[$key] = $this->t('Academic Year @year', ['@year' => $key]);
    }
    
    return $options;
  }

  /**
   * Get the current academic year.
   *
   * @return string
   *   The current academic year in format YYYY-YY.
   */
  public function getCurrentAcademicYear(): string {
    $current_year = (int) date('Y');
    $current_month = (int) date('n');
    
    // Academic year starts in July (month 7)
    if ($current_month >= 7) {
      return sprintf('%d-%02d', $current_year, ($current_year + 1) % 100);
    } else {
      return sprintf('%d-%02d', $current_year - 1, $current_year % 100);
    }
  }

  /**
   * Get webforms that have internship topic fields.
   *
   * @return array
   *   Array of webform IDs and labels that contain topic fields.
   */
  public function getWebformsWithTopicFields(): array {
    $webforms = Webform::loadMultiple();
    $topic_webforms = [];
    
    foreach ($webforms as $webform_id => $webform) {
      $elements = $webform->getElementsDecoded();
      
      if ($this->hasInternshipTopicField($elements)) {
        $topic_webforms[$webform_id] = $webform->label();
      }
    }
    
    return $topic_webforms;
  }

  /**
   * Get the academic year setting for a specific webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return string|null
   *   The academic year setting, or NULL if not set.
   */
  public function getWebformAcademicYear(string $webform_id): ?string {
    $config = $this->configFactory->get('avt_topic_filter.webform_settings');
    return $config->get('webform_settings.' . $webform_id . '.academic_year');
  }

  /**
   * Set the academic year setting for a specific webform.
   *
   * @param string $webform_id
   *   The webform ID.
   * @param string $academic_year
   *   The academic year to set.
   */
  public function setWebformAcademicYear(string $webform_id, string $academic_year): void {
    $config = $this->configFactory->getEditable('avt_topic_filter.webform_settings');
    $config->set('webform_settings.' . $webform_id . '.academic_year', $academic_year);
    $config->save();
  }

  /**
   * Get configuration summary for a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Configuration summary with filtering info.
   */
  public function getWebformConfigSummary(string $webform_id): array {
    $webform = Webform::load($webform_id);
    if (!$webform) {
      return [];
    }

    $summary = [
      'webform_id' => $webform_id,
      'webform_title' => $webform->label(),
      'has_topic_fields' => FALSE,
      'academic_year' => NULL,
      'topic_field_count' => 0,
      'estimated_topics' => 0,
    ];

    // Check for topic fields
    $elements = $webform->getElementsDecoded();
    $topic_fields = $this->findTopicFields($elements);
    
    $summary['has_topic_fields'] = !empty($topic_fields);
    $summary['topic_field_count'] = count($topic_fields);
    $summary['topic_fields'] = $topic_fields;

    // Get academic year setting
    $summary['academic_year'] = $this->getWebformAcademicYear($webform_id);

    // Estimate number of topics that would be available
    if ($summary['academic_year']) {
      $summary['estimated_topics'] = $this->countTopicsForYear($summary['academic_year']);
    }

    return $summary;
  }

  /**
   * Generate webform configuration recommendations.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array of recommendations.
   */
  public function getConfigurationRecommendations(string $webform_id): array {
    $recommendations = [];
    $summary = $this->getWebformConfigSummary($webform_id);

    if (!$summary['has_topic_fields']) {
      return $recommendations;
    }

    // Check if academic year is set
    if (!$summary['academic_year']) {
      $recommendations[] = [
        'type' => 'warning',
        'title' => $this->t('No Academic Year Set'),
        'message' => $this->t('Consider setting an academic year filter for this webform to limit topic choices.'),
        'action' => 'set_academic_year',
      ];
    }

    // Check if too many topics would be displayed
    if ($summary['estimated_topics'] > 50) {
      $recommendations[] = [
        'type' => 'info',
        'title' => $this->t('Large Number of Topics'),
        'message' => $this->t('This configuration will show @count topics. Consider adding department filtering.', 
          ['@count' => $summary['estimated_topics']]),
        'action' => 'add_department_filter',
      ];
    }

    // Check for multiple topic fields
    if ($summary['topic_field_count'] > 1) {
      $recommendations[] = [
        'type' => 'info',
        'title' => $this->t('Multiple Topic Fields'),
        'message' => $this->t('This webform has @count topic selection fields. Ensure they all use the same academic year filter.', 
          ['@count' => $summary['topic_field_count']]),
        'action' => 'check_consistency',
      ];
    }

    return $recommendations;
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
  protected function hasInternshipTopicField(array $elements): bool {
    foreach ($elements as $element_key => $element) {
      // Skip elements that don't have a type
      if (!isset($element['#type'])) {
        continue;
      }
      
      // Check for our custom internship topic select element
      if ($element['#type'] === 'internship_topic_select') {
        return TRUE;
      }
      
      // Check for webform_entity_select that targets internship_topic nodes
      if ($element['#type'] === 'webform_entity_select' && 
          isset($element['#target_type']) && $element['#target_type'] === 'node' &&
          isset($element['#selection_settings']['target_bundles']['internship_topic'])) {
        return TRUE;
      }
      
      // Check for entity_autocomplete with internship topic configuration
      if ($element['#type'] === 'entity_autocomplete' &&
          isset($element['#target_type']) && $element['#target_type'] === 'node' &&
          isset($element['#selection_handler']) && 
          $element['#selection_handler'] === 'internship_topic_selection') {
        return TRUE;
      }
      
      // Also check for traditional select fields with topic-related names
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
   * Find all topic fields in webform elements.
   *
   * @param array $elements
   *   The webform elements array.
   * @param string $prefix
   *   Prefix for nested element keys.
   *
   * @return array
   *   Array of topic field information.
   */
  protected function findTopicFields(array $elements, string $prefix = ''): array {
    $topic_fields = [];
    
    foreach ($elements as $element_key => $element) {
      $full_key = $prefix ? $prefix . '.' . $element_key : $element_key;
      
      // Skip elements that don't have a type
      if (!isset($element['#type'])) {
        continue;
      }
      
      $field_info = NULL;
      
      // Check for our custom internship topic select element
      if ($element['#type'] === 'internship_topic_select') {
        $field_info = [
          'key' => $full_key,
          'title' => $element['#title'] ?? $element_key,
          'type' => 'internship_topic_select',
          'required' => $element['#required'] ?? FALSE,
        ];
      }
      
      // Check for webform_entity_select that targets internship_topic nodes
      elseif ($element['#type'] === 'webform_entity_select' && 
              isset($element['#target_type']) && $element['#target_type'] === 'node' &&
              isset($element['#selection_settings']['target_bundles']['internship_topic'])) {
        $field_info = [
          'key' => $full_key,
          'title' => $element['#title'] ?? $element_key,
          'type' => 'webform_entity_select',
          'required' => $element['#required'] ?? FALSE,
        ];
      }
      
      // Check for entity_autocomplete with internship topic configuration
      elseif ($element['#type'] === 'entity_autocomplete' &&
              isset($element['#target_type']) && $element['#target_type'] === 'node' &&
              isset($element['#selection_handler']) && 
              $element['#selection_handler'] === 'internship_topic_selection') {
        $field_info = [
          'key' => $full_key,
          'title' => $element['#title'] ?? $element_key,
          'type' => 'entity_autocomplete',
          'required' => $element['#required'] ?? FALSE,
        ];
      }
      
      if ($field_info) {
        $topic_fields[] = $field_info;
      }
      
      // Recursively search in nested elements
      $nested_elements = [];
      foreach ($element as $key => $value) {
        if (is_array($value) && strpos($key, '#') !== 0) {
          $nested_elements[$key] = $value;
        }
      }
      
      if (!empty($nested_elements)) {
        $nested_fields = $this->findTopicFields($nested_elements, $full_key);
        $topic_fields = array_merge($topic_fields, $nested_fields);
      }
    }
    
    return $topic_fields;
  }

  /**
   * Count topics available for a given academic year.
   *
   * @param string $academic_year
   *   The academic year to count topics for.
   *
   * @return int
   *   Number of topics available.
   */
  protected function countTopicsForYear(string $academic_year): int {
    $query = $this->entityTypeManager->getStorage('node')->getQuery();
    $query->condition('type', 'internship_topic');
    $query->condition('status', 1);
    
    if ($academic_year !== 'all') {
      $query->condition('field_academic_year', $academic_year);
    }
    
    return (int) $query->count()->execute();
  }

}