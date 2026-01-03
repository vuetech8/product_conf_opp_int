<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\webform\Entity\Webform;

/**
 * Service to determine and handle form behavior (complex vs simple).
 * 
 * This service now integrates with FieldMappingService to use the new
 * checkbox-based field mapping configuration instead of hardcoded field names.
 */
class FormBehaviorService {

  /**
   * Legacy signature fields (kept for backward compatibility).
   * 
   * @deprecated Use FieldMappingService instead.
   */
  const SIGNATURE_FIELDS = [
    'post_applying_for',
    'department_applying_to',
    'proposed_faculty_mentor',
  ];

  /**
   * Detect if webform uses post-applying logic.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform entity.
   *
   * @return string
   *   'post_applying' or 'simple'.
   */
  public function getFormBehavior(Webform $webform) {
    // NEW: Check field mapping configuration first
    $fieldMappingService = \Drupal::service('avt_opportunity.field_mapping');
    
    // If field mapping is configured, use it
    if ($fieldMappingService->isOpportunityForm($webform)) {
      // Check if any opportunity features are enabled
      if ($fieldMappingService->hasPostSelection($webform)) {
        return 'post_applying';
      }
    }
    
    // LEGACY: Fall back to third party settings
    $settings = $webform->getThirdPartySetting('avt_opportunity', 'form_behavior');
    if ($settings) {
      return $settings;
    }

    // LEGACY: Auto-detect by field names (backward compatibility)
    $elements = $webform->getElementsDecoded();

    foreach (self::SIGNATURE_FIELDS as $field) {
      if (!$this->hasFieldRecursive($elements, $field)) {
        return 'simple';  // Missing signature field
      }
    }

    return 'post_applying';  // Has all signature fields
  }

  /**
   * Recursively search for field in elements.
   *
   * @param array $elements
   *   The webform elements array.
   * @param string $field_name
   *   The field name to search for.
   *
   * @return bool
   *   TRUE if field found, FALSE otherwise.
   */
  protected function hasFieldRecursive($elements, $field_name) {
    if (!is_array($elements)) {
      return FALSE;
    }

    foreach ($elements as $key => $element) {
      if ($key === $field_name) {
        return TRUE;
      }
      if (is_array($element) && $key[0] !== '#') {
        if ($this->hasFieldRecursive($element, $field_name)) {
          return TRUE;
        }
      }
    }
    return FALSE;
  }

  /**
   * Check if form needs post-applying validation.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform entity.
   *
   * @return bool
   *   TRUE if needs validation.
   */
  public function needsPostApplyingValidation(Webform $webform) {
    // NEW: Use FieldMappingService if configured
    $fieldMappingService = \Drupal::service('avt_opportunity.field_mapping');
    
    if ($fieldMappingService->isOpportunityForm($webform)) {
      return $fieldMappingService->shouldPreventDuplicates($webform);
    }
    
    // LEGACY: Fall back to old behavior detection
    return $this->getFormBehavior($webform) === 'post_applying';
  }

  /**
   * Check if form needs batch tracking.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform entity.
   *
   * @return bool
   *   TRUE if needs batch tracking.
   */
  public function needsBatchTracking(Webform $webform) {
    // NEW: Use FieldMappingService if configured
    $fieldMappingService = \Drupal::service('avt_opportunity.field_mapping');
    
    if ($fieldMappingService->isOpportunityForm($webform)) {
      return $fieldMappingService->shouldTrackApplications($webform);
    }
    
    // LEGACY: Fall back to old behavior detection
    return $this->getFormBehavior($webform) === 'post_applying';
  }

  /**
   * Find a field key in nested webform elements.
   *
   * @param array $elements
   *   The webform elements.
   * @param string $field_name
   *   The field name to find.
   * @param array $parents
   *   Current parents path.
   *
   * @return array|null
   *   Array of parent keys leading to field, or NULL.
   */
  public function findFieldPath(array $elements, $field_name, array $parents = []) {
    foreach ($elements as $key => $element) {
      if ($key[0] === '#') {
        continue;
      }

      if ($key === $field_name) {
        return array_merge($parents, [$key]);
      }

      if (is_array($element)) {
        $result = $this->findFieldPath($element, $field_name, array_merge($parents, [$key]));
        if ($result) {
          return $result;
        }
      }
    }

    return NULL;
  }

  /**
   * Get field from nested array using path.
   *
   * @param array $form
   *   The form array.
   * @param array $path
   *   Array of keys to navigate.
   *
   * @return mixed
   *   The field element or NULL.
   */
  public function getFieldByPath(array &$form, array $path) {
    $element = &$form;
    foreach ($path as $key) {
      if (!isset($element[$key])) {
        return NULL;
      }
      $element = &$element[$key];
    }
    return $element;
  }

}
