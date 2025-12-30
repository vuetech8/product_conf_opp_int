<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\webform\Entity\Webform;

/**
 * Service for managing webform field mappings for opportunity forms.
 *
 * This service provides a clean API for reading field mapping configuration
 * from webform third-party settings. Instead of hardcoding field names like
 * 'post_applying_for', admins can map any field to serve as the post, 
 * department, or faculty selection field.
 */
class FieldMappingService {

  /**
   * Default field mapping settings.
   * Note: 'normal' (General Form) is now the default - only has reference approval.
   * 'pdf' (PDF Form) has full post management features.
   */
  const DEFAULT_SETTINGS = [
    'form_type' => 'normal',  // Default to General Form
    'enable_post_selection' => FALSE,
    'post_field' => '',
    'enable_department_selection' => FALSE,
    'department_field' => '',
    'enable_faculty_selection' => FALSE,
    'faculty_field' => '',
    'filter_departments_by_post' => TRUE,
    'filter_faculty_by_department' => TRUE,
    'filter_faculty_by_post' => TRUE,
    'prevent_duplicate_applications' => TRUE,
    'track_applications' => TRUE,
  ];

  /**
   * Get opportunity settings for a webform.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return array
   *   The settings array with defaults applied.
   */
  public function getSettings($webform): array {
    if (is_string($webform)) {
      $webform = Webform::load($webform);
    }

    if (!$webform) {
      return self::DEFAULT_SETTINGS;
    }

    $settings = $webform->getThirdPartySetting('avt_opportunity', 'settings', []);
    return array_merge(self::DEFAULT_SETTINGS, $settings);
  }

  /**
   * Check if this webform is an opportunity form (PDF or Normal).
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if this is a PDF or Normal opportunity form.
   */
  public function isOpportunityForm($webform): bool {
    $settings = $this->getSettings($webform);
    return in_array($settings['form_type'], ['pdf', 'normal']);
  }

  /**
   * Check if this webform is a PDF form.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if this is a PDF form.
   */
  public function isPdfForm($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['form_type'] === 'pdf';
  }

  /**
   * Check if this webform is a Normal/General form.
   * 
   * General forms do NOT use the post system. They only support:
   * - Reference Approval (email collection from references)
   * All other features (department, faculty, category, post selection) are PDF-only.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if this is a Normal/General form.
   */
  public function isNormalForm($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['form_type'] === 'normal';
  }

  /**
   * Get the post selection field name.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return string|null
   *   The field name or NULL if not enabled/configured.
   */
  public function getPostField($webform): ?string {
    $settings = $this->getSettings($webform);
    
    if (!$settings['enable_post_selection'] || empty($settings['post_field'])) {
      return NULL;
    }
    
    return $settings['post_field'];
  }

  /**
   * Get the department selection field name.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return string|null
   *   The field name or NULL if not enabled/configured.
   */
  public function getDepartmentField($webform): ?string {
    $settings = $this->getSettings($webform);
    
    if (!$settings['enable_department_selection'] || empty($settings['department_field'])) {
      return NULL;
    }
    
    return $settings['department_field'];
  }

  /**
   * Get the faculty selection field name.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return string|null
   *   The field name or NULL if not enabled/configured.
   */
  public function getFacultyField($webform): ?string {
    $settings = $this->getSettings($webform);
    
    if (!$settings['enable_faculty_selection'] || empty($settings['faculty_field'])) {
      return NULL;
    }
    
    return $settings['faculty_field'];
  }

  /**
   * Check if post selection is enabled.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if post selection is enabled and field is configured.
   */
  public function hasPostSelection($webform): bool {
    return $this->getPostField($webform) !== NULL;
  }

  /**
   * Check if department selection is enabled.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if department selection is enabled and field is configured.
   */
  public function hasDepartmentSelection($webform): bool {
    return $this->getDepartmentField($webform) !== NULL;
  }

  /**
   * Check if faculty selection is enabled.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if faculty selection is enabled and field is configured.
   */
  public function hasFacultySelection($webform): bool {
    return $this->getFacultyField($webform) !== NULL;
  }

  /**
   * Check if departments should be filtered by post configuration.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if departments should be filtered.
   */
  public function shouldFilterDepartmentsByPost($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['enable_department_selection'] && $settings['filter_departments_by_post'];
  }

  /**
   * Check if faculty should be filtered by department.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if faculty should be filtered by department.
   */
  public function shouldFilterFacultyByDepartment($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['enable_faculty_selection'] && $settings['filter_faculty_by_department'];
  }

  /**
   * Check if faculty should be filtered by post configuration.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if faculty should be filtered by post.
   */
  public function shouldFilterFacultyByPost($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['enable_faculty_selection'] && $settings['filter_faculty_by_post'];
  }

  /**
   * Check if duplicate applications should be prevented.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if duplicates should be prevented.
   */
  public function shouldPreventDuplicates($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['enable_post_selection'] && $settings['prevent_duplicate_applications'];
  }

  /**
   * Check if applications should be tracked in the database.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return bool
   *   TRUE if applications should be tracked.
   */
  public function shouldTrackApplications($webform): bool {
    $settings = $this->getSettings($webform);
    return $settings['enable_post_selection'] && $settings['track_applications'];
  }

  /**
   * Get field value from submission data using mapped field name.
   *
   * @param array $data
   *   The submission data array.
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   * @param string $field_type
   *   The field type: 'post', 'department', or 'faculty'.
   *
   * @return mixed|null
   *   The field value or NULL if not found.
   */
  public function getFieldValue(array $data, $webform, string $field_type) {
    $field_name = NULL;
    
    switch ($field_type) {
      case 'post':
        $field_name = $this->getPostField($webform);
        break;
      case 'department':
        $field_name = $this->getDepartmentField($webform);
        break;
      case 'faculty':
        $field_name = $this->getFacultyField($webform);
        break;
    }
    
    if (!$field_name || !isset($data[$field_name])) {
      return NULL;
    }
    
    return $data[$field_name];
  }

  /**
   * Get all configured field names for a webform.
   *
   * @param string|\Drupal\webform\Entity\Webform $webform
   *   The webform ID or entity.
   *
   * @return array
   *   Array with 'post', 'department', 'faculty' keys and field names or NULL.
   */
  public function getAllFieldMappings($webform): array {
    return [
      'post' => $this->getPostField($webform),
      'department' => $this->getDepartmentField($webform),
      'faculty' => $this->getFacultyField($webform),
    ];
  }

}
