<?php

declare(strict_types=1);

namespace Drupal\avt_internship\Plugin\EntityReferenceSelection;

use Drupal\Core\Entity\Plugin\EntityReferenceSelection\DefaultSelection;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\Entity\Node;

/**
 * Enhanced selection handler for Internship Topics with academic year filtering.
 *
 * @EntityReferenceSelection(
 *   id = "internship_topic_selection",
 *   label = @Translation("Internship Topic (with Academic Year Filter)"),
 *   entity_types = {"node"},
 *   group = "internship_topic_selection",
 *   weight = 1
 * )
 */
class InternshipTopicSelection extends DefaultSelection {

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);

    $form['academic_year_filter'] = [
      '#type' => 'select',
      '#title' => $this->t('Academic Year Filter'),
      '#description' => $this->t('Filter topics by academic year. Leave empty to auto-detect from webform settings configured in AVT Internship Settings.'),
      '#options' => [
        '' => $this->t('- Auto-detect from webform settings -'),
        'all' => $this->t('- Show all years -'),
        '2023-24' => $this->t('2023-24'),
        '2024-25' => $this->t('2024-25'),
        '2025-26' => $this->t('2025-26'),
        '2026-27' => $this->t('2026-27'),
        '2027-28' => $this->t('2027-28'),
        '2028-29' => $this->t('2028-29'),
      ],
      '#default_value' => $this->configuration['academic_year_filter'] ?? '',
    ];

    $form['filter_active_only'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show only active topics'),
      '#description' => $this->t('Filter out topics that are not active or have no available positions.'),
      '#default_value' => $this->configuration['filter_active_only'] ?? TRUE,
    ];

    $form['show_department_grouping'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Group by department'),
      '#description' => $this->t('Display topics grouped by department in the selection list.'),
      '#default_value' => $this->configuration['show_department_grouping'] ?? TRUE,
    ];

    $form['sort_by'] = [
      '#type' => 'select',
      '#title' => $this->t('Sort Options'),
      '#description' => $this->t('Choose how to sort the topic list.'),
      '#options' => [
        'department_topic_code' => $this->t('Department, then Topic Code'),
        'topic_code' => $this->t('Topic Code'),
        'title' => $this->t('Title (A-Z)'),
        'faculty_name' => $this->t('Faculty Name'),
        'created' => $this->t('Creation Date (newest first)'),
      ],
      '#default_value' => $this->configuration['sort_by'] ?? 'department_topic_code',
    ];

    // Add information about webform settings integration
    $form['settings_info'] = [
      '#type' => 'details',
      '#title' => $this->t('🎯 Academic Year Integration'),
      '#description' => $this->t('This selection handler integrates with your AVT Internship Settings. Configure academic year filters per webform at: <strong>Configuration > AVT Internship Settings > Topic Filtering</strong>'),
      '#open' => FALSE,
    ];

    $form['settings_info']['help'] = [
      '#markup' => $this->t('<p><strong>How it works:</strong></p>
        <ul>
          <li>If you leave "Academic Year Filter" empty above, this handler will automatically detect which webform is being used</li>
          <li>It will then apply the academic year setting you configured for that specific webform in AVT settings</li>
          <li>This allows different webforms (Summer 2025, Summer 2026, etc.) to show topics from different years</li>
          <li>Override this behavior by selecting a specific year above</li>
        </ul>'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function buildEntityQuery($match = NULL, $match_operator = 'CONTAINS') {
    $query = parent::buildEntityQuery($match, $match_operator);

    // Ensure we're only getting internship topics
    $query->condition('type', 'internship_topic');

    // Apply flexible filter conditions from webform settings
    $this->applyWebformFilterConditions($query);

    // Apply local configuration filters
    $this->applyLocalConfigFilters($query);

    // Apply sorting
    $this->applySorting($query);

    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function getReferenceableEntities($match = NULL, $match_operator = 'CONTAINS', $limit = 0) {
    $target_type = $this->getConfiguration()['target_type'];
    $query = $this->buildEntityQuery($match, $match_operator);
    
    if ($limit > 0) {
      $query->range(0, $limit);
    }

    $result = $query->execute();

    if (empty($result)) {
      return [];
    }

    $options = [];
    $entities = $this->entityTypeManager->getStorage($target_type)->loadMultiple($result);

    foreach ($entities as $entity_id => $entity) {
      $bundle = $entity->bundle();
      
      // Format the display label
      $label = $this->formatTopicLabel($entity);
      
      // Group by department if configured
      if (!empty($this->configuration['show_department_grouping'])) {
        $department = $entity->get('field_department')->entity ? 
                     $entity->get('field_department')->entity->getName() : 
                     $this->t('No Department');
        $options[$department][$entity_id] = $label;
      } else {
        $options[$bundle][$entity_id] = $label;
      }
    }

    return $options;
  }

  /**
   * Get the academic year filter value.
   *
   * Checks multiple sources for the academic year:
   * 1. Configuration setting
   * 2. Request parameter (for AJAX updates)
   * 3. Current webform context (integrates with AVT settings)
   */
  private function getAcademicYearFilter(): ?string {
    // 1. Check configuration
    if (!empty($this->configuration['academic_year_filter'])) {
      return $this->configuration['academic_year_filter'];
    }

    // 2. Check request parameter (for AJAX filtering)
    $request = \Drupal::request();
    if ($request->query->has('academic_year')) {
      return $request->query->get('academic_year');
    }

    // 3. Check if we're in a webform context and get from AVT settings
    $webform_id = $this->getWebformId();
    if ($webform_id) {
      $config = \Drupal::config('avt_topic_filter.webform_settings');
      $academic_year = $config->get('webform_settings.' . $webform_id . '.academic_year');
      if (!empty($academic_year)) {
        return $this->convertYearFormat($academic_year);
      }
    }

    return NULL;
  }

  /**
   * Convert year format from short (2025) to full (2025-26).
   *
   * @param string $year
   *   The year in various formats.
   *
   * @return string
   *   The year in full academic year format.
   */
  private function convertYearFormat(string $year): string {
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

  /**
   * Format the topic label for display.
   */
  private function formatTopicLabel(Node $entity): string {
    $topic_code = $entity->get('field_topic_code')->value ?? '';
    $title = $entity->getTitle();
    $faculty = $entity->get('field_faculty')->entity ? 
               $entity->get('field_faculty')->entity->getDisplayName() : '';
    
    $positions_available = $entity->get('field_positions_available')->value ?? 0;
    $positions_filled = $entity->get('field_positions_filled')->value ?? 0;
    $available = $positions_available - $positions_filled;

    $label = $topic_code ? "[$topic_code] $title" : $title;
    
    if ($faculty) {
      $label .= " (Faculty: $faculty)";
    }
    
    if ($available > 0) {
      $label .= " - {$available} position(s) available";
    } else {
      $label .= " - No positions available";
    }

    return $label;
  }

  /**
   * Get the current webform ID from context.
   */
  private function getWebformId(): ?string {
    $route_match = \Drupal::routeMatch();
    
    // Method 1: Check if we're on a webform submission form
    if ($route_match->getRouteName() === 'entity.webform.canonical') {
      $webform = $route_match->getParameter('webform');
      return $webform ? $webform->id() : NULL;
    }
    
    // Method 2: Check if we're editing a webform submission
    if ($route_match->getRouteName() === 'entity.webform_submission.edit_form') {
      $submission = $route_match->getParameter('webform_submission');
      return $submission ? $submission->getWebform()->id() : NULL;
    }

    // Method 3: Check request query/form parameters for webform ID
    $request = \Drupal::request();
    $webform_id = $request->query->get('webform') ?: $request->request->get('webform');
    if ($webform_id) {
      return $webform_id;
    }

    // Method 4: Check referer URL for webform context
    $referer = $request->headers->get('referer');
    if ($referer && preg_match('/\/form\/([^\/\?]+)/', $referer, $matches)) {
      return $matches[1];
    }

    return NULL;
  }

  /**
   * Get the current academic year in format YYYY-YY.
   */
  private function getCurrentAcademicYear(): string {
    $current_year = (int) date('Y');
    $current_month = (int) date('n');
    
    // Academic year starts in July (month 7)
    if ($current_month >= 7) {
      return $current_year . '-' . substr((string)($current_year + 1), 2);
    } else {
      return ($current_year - 1) . '-' . substr((string)$current_year, 2);
    }
  }

  /**
   * Apply flexible filter conditions from webform settings.
   *
   * @param \Drupal\Core\Entity\Query\QueryInterface $query
   *   The entity query to modify.
   */
  private function applyWebformFilterConditions($query): void {
    $conditions = $this->getWebformFilterConditions();
    
    if (empty($conditions)) {
      return;
    }

    // Group conditions by logic operator
    $and_conditions = [];
    $or_conditions = [];
    
    foreach ($conditions as $condition) {
      if (empty($condition['field']) || empty($condition['operator'])) {
        continue;
      }
      
      $logic = $condition['logic'] ?? 'AND';
      if ($logic === 'OR') {
        $or_conditions[] = $condition;
      } else {
        $and_conditions[] = $condition;
      }
    }

    // Apply AND conditions directly to the query
    foreach ($and_conditions as $condition) {
      $this->applyConditionToQuery($query, $condition);
    }

    // Apply OR conditions as a group
    if (!empty($or_conditions)) {
      $or_group = $query->orConditionGroup();
      foreach ($or_conditions as $condition) {
        $this->applyConditionToQuery($or_group, $condition);
      }
      $query->condition($or_group);
    }
  }

  /**
   * Apply a single condition to a query.
   *
   * @param mixed $query
   *   The query or condition group.
   * @param array $condition
   *   The condition array with 'field', 'operator', and 'value'.
   */
  private function applyConditionToQuery($query, array $condition): void {
    $field = $condition['field'];
    $operator = $condition['operator'];
    $value = $condition['value'] ?? '';

    switch ($operator) {
      case 'is_one_of':
      case 'in_list':
        if (!empty($value)) {
          $values = is_array($value) ? $value : array_map('trim', explode(',', $value));
          $values = array_filter($values); // Remove empty values
          if (!empty($values)) {
            $query->condition($field, $values, 'IN');
          }
        }
        break;
        
      case 'is_all_of':
        if (!empty($value)) {
          $values = is_array($value) ? $value : array_map('trim', explode(',', $value));
          $values = array_filter($values);
          // For "is all of", we need each value to be present (complex query)
          foreach ($values as $single_value) {
            $query->condition($field, '%' . $single_value . '%', 'LIKE');
          }
        }
        break;
        
      case 'is_none_of':
      case 'not_in_list':
        if (!empty($value)) {
          $values = is_array($value) ? $value : array_map('trim', explode(',', $value));
          $values = array_filter($values);
          if (!empty($values)) {
            $query->condition($field, $values, 'NOT IN');
          }
        }
        break;
        
      case 'equals':
        $query->condition($field, $value);
        break;
        
      case 'not_equals':
        $query->condition($field, $value, '<>');
        break;
        
      case 'contains':
        $query->condition($field, '%' . $value . '%', 'LIKE');
        break;
        
      case 'not_contains':
        $query->condition($field, '%' . $value . '%', 'NOT LIKE');
        break;
        
      case 'starts_with':
        $query->condition($field, $value . '%', 'LIKE');
        break;
        
      case 'ends_with':
        $query->condition($field, '%' . $value, 'LIKE');
        break;
        
      case 'greater_than':
        $query->condition($field, $value, '>');
        break;
        
      case 'less_than':
        $query->condition($field, $value, '<');
        break;
        
      case 'greater_equal':
        $query->condition($field, $value, '>=');
        break;
        
      case 'less_equal':
        $query->condition($field, $value, '<=');
        break;
        
      case 'is_empty':
        $or_empty = $query->orConditionGroup()
          ->condition($field, '')
          ->notExists($field);
        $query->condition($or_empty);
        break;
        
      case 'is_not_empty':
        $query->condition($field, '', '<>');
        $query->exists($field);
        break;
        
      case 'is_null':
        $query->notExists($field);
        break;
        
      case 'is_not_null':
        $query->exists($field);
        break;
    }
  }

  /**
   * Get filtering conditions from webform settings.
   *
   * @return array
   *   Array of filter conditions for the current webform.
   */
  private function getWebformFilterConditions(): array {
    $webform_id = $this->getWebformId();
    
    if (!$webform_id) {
      return [];
    }

    // Get webform-specific filter conditions
    $config = \Drupal::config('avt_topic_filter.webform_settings');
    $conditions = $config->get('webform_settings.' . $webform_id . '.conditions') ?: [];
    
    return $conditions;
  }

  /**
   * Apply local configuration filters (backwards compatibility).
   *
   * @param \Drupal\Core\Entity\Query\QueryInterface $query
   *   The entity query to modify.
   */
  private function applyLocalConfigFilters($query): void {
    // Filter by academic year if configured locally
    $academic_year = $this->getAcademicYearFilter();
    if (!empty($academic_year) && $academic_year !== 'all') {
      $query->condition('field_academic_year', $academic_year);
    }

    // Filter active topics only if configured
    if (!empty($this->configuration['filter_active_only'])) {
      $query->condition('field_topic_status', 'active');
      
      // Only show topics with available positions
      $or_group = $query->orConditionGroup()
        ->notExists('field_positions_filled')
        ->condition('field_positions_filled', 0)
        ->condition('field_positions_filled', 'field_positions_available', '<');
      $query->condition($or_group);
    }
  }

  /**
   * Apply sorting to the query based on configuration.
   *
   * @param \Drupal\Core\Entity\Query\QueryInterface $query
   *   The entity query to modify.
   */
  private function applySorting($query): void {
    $sort_by = $this->configuration['sort_by'] ?? 'department_topic_code';
    
    switch ($sort_by) {
      case 'department_topic_code':
        $query->sort('field_department.entity.name', 'ASC');
        $query->sort('field_topic_code', 'ASC');
        break;
        
      case 'topic_code':
        $query->sort('field_topic_code', 'ASC');
        break;
        
      case 'title':
        $query->sort('title', 'ASC');
        break;
        
      case 'faculty_name':
        $query->sort('field_faculty_supervisor.entity.name', 'ASC');
        break;
        
      case 'created':
        $query->sort('created', 'DESC');
        break;
        
      default:
        $query->sort('field_department.entity.name', 'ASC');
        $query->sort('field_topic_code', 'ASC');
    }
  }

}