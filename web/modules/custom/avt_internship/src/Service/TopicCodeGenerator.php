<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;

/**
 * Service for generating unique topic codes based on department.
 */
class TopicCodeGenerator {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a TopicCodeGenerator object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(Connection $database, EntityTypeManagerInterface $entity_type_manager) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Generate a unique topic code for a faculty member.
   *
   * @param int $faculty_uid
   *   The faculty user ID.
   * @param int|null $period_id
   *   The submission period ID (optional).
   *
   * @return string
   *   The generated topic code (e.g., "AE1", "CS15", "ME3").
   */
  public function generateTopicCode($faculty_uid, $period_id = NULL) {
    // Load faculty user
    $user = $this->entityTypeManager->getStorage('user')->load($faculty_uid);
    
    if (!$user) {
      return $this->generateFallbackCode($period_id);
    }

    // Get department code from user profile
    $dept_code = $this->getDepartmentCode($user);
    
    if (empty($dept_code)) {
      // If no department, use faculty ID as fallback
      return $this->generateFallbackCode($period_id, $faculty_uid);
    }

    // Find next available number for this department
    $next_number = $this->getNextDepartmentNumber($dept_code, $period_id);
    
    return $dept_code . $next_number;
  }

  /**
   * Get department code from user entity.
   *
   * @param \Drupal\user\Entity\User $user
   *   The user entity.
   *
   * @return string|null
   *   The department code or NULL if not found.
   */
  protected function getDepartmentCode($user) {
    // Priority 1: Check for direct department code field (plain text)
    if ($user->hasField('field_department_code') && !$user->get('field_department_code')->isEmpty()) {
      $code = trim($user->get('field_department_code')->value);
      if (!empty($code)) {
        return strtoupper($code);
      }
    }
    
    // Priority 2: Check for department field (could be taxonomy or text)
    if ($user->hasField('field_department') && !$user->get('field_department')->isEmpty()) {
      $field_value = $user->get('field_department')->value;
      
      // If it's a taxonomy term reference
      if ($user->get('field_department')->entity) {
        $term = $user->get('field_department')->entity;
        
        // Check if term has a 'field_code' or 'field_department_code'
        if ($term->hasField('field_code') && !$term->get('field_code')->isEmpty()) {
          return strtoupper(trim($term->get('field_code')->value));
        }
        if ($term->hasField('field_department_code') && !$term->get('field_department_code')->isEmpty()) {
          return strtoupper(trim($term->get('field_department_code')->value));
        }
        
        // Otherwise, try to extract code from term name
        $term_name = $term->getName();
        return $this->extractCodeFromName($term_name);
      }
      // If it's a plain text field
      elseif (!empty($field_value)) {
        return $this->extractCodeFromName($field_value);
      }
    }
    
    // Priority 3: Check for other possible field names
    $other_dept_fields = ['field_dept', 'field_dept_code'];
    foreach ($other_dept_fields as $field_name) {
      if ($user->hasField($field_name) && !$user->get($field_name)->isEmpty()) {
        $value = trim($user->get($field_name)->value);
        if (!empty($value)) {
          return strtoupper($value);
        }
      }
    }

    return NULL;
  }

  /**
   * Extract department code from department name.
   *
   * Examples:
   * - "Aerospace Engineering" -> "AE"
   * - "Computer Science" -> "CS"
   * - "Mechanical Engineering" -> "ME"
   * - "AE - Aerospace Engineering" -> "AE"
   *
   * @param string $name
   *   The department name.
   *
   * @return string
   *   The extracted code.
   */
  protected function extractCodeFromName($name) {
    $name = trim($name);
    
    // If already contains a dash separator (e.g., "AE - Aerospace Engineering")
    if (strpos($name, ' - ') !== FALSE) {
      $parts = explode(' - ', $name);
      return strtoupper(trim($parts[0]));
    }
    
    // If already contains parentheses (e.g., "Aerospace Engineering (AE)")
    if (preg_match('/\(([A-Z]+)\)/', $name, $matches)) {
      return strtoupper($matches[1]);
    }
    
    // Create acronym from first letters of words
    $words = explode(' ', $name);
    $code = '';
    
    foreach ($words as $word) {
      if (!empty($word) && !in_array(strtolower($word), ['and', 'of', 'the', '&'])) {
        $code .= strtoupper($word[0]);
      }
    }
    
    return $code ?: 'GEN'; // Generic department if cannot extract
  }

  /**
   * Get the next available number for a department code.
   *
   * @param string $dept_code
   *   The department code (e.g., "AE", "CS").
   * @param int|null $period_id
   *   The submission period ID (optional).
   *
   * @return int
   *   The next available number.
   */
  protected function getNextDepartmentNumber($dept_code, $period_id = NULL) {
    // Query to find the highest number used for this department code
    $query = $this->database->select('avt_internship_topic_submissions', 't')
      ->condition('topic_code', $dept_code . '%', 'LIKE');
    
    // Optionally filter by period
    if ($period_id) {
      $query->condition('period_id', $period_id);
    }
    
    $query->fields('t', ['topic_code'])
      ->orderBy('topic_code', 'DESC');
    
    $results = $query->execute()->fetchAll();
    
    $max_number = 0;
    
    foreach ($results as $row) {
      $topic_code = $row->topic_code;
      
      // Extract number from topic code (e.g., "AE15" -> 15)
      if (preg_match('/^' . preg_quote($dept_code, '/') . '(\d+)$/', $topic_code, $matches)) {
        $number = (int) $matches[1];
        if ($number > $max_number) {
          $max_number = $number;
        }
      }
    }
    
    return $max_number + 1;
  }

  /**
   * Generate a fallback topic code when department is not available.
   *
   * @param int|null $period_id
   *   The submission period ID.
   * @param int|null $faculty_uid
   *   The faculty user ID.
   *
   * @return string
   *   The fallback topic code.
   */
  protected function generateFallbackCode($period_id = NULL, $faculty_uid = NULL) {
    $prefix = 'GEN'; // Generic prefix
    
    if ($faculty_uid) {
      $prefix = 'F' . $faculty_uid; // Faculty-specific prefix
    }
    
    $next_number = $this->getNextDepartmentNumber($prefix, $period_id);
    
    return $prefix . $next_number;
  }

  /**
   * Check if a topic code already exists.
   *
   * @param string $topic_code
   *   The topic code to check.
   * @param int|null $period_id
   *   The submission period ID (optional).
   *
   * @return bool
   *   TRUE if the code exists, FALSE otherwise.
   */
  public function topicCodeExists($topic_code, $period_id = NULL) {
    $query = $this->database->select('avt_internship_topic_submissions', 't')
      ->condition('topic_code', $topic_code);
    
    if ($period_id) {
      $query->condition('period_id', $period_id);
    }
    
    return (bool) $query->countQuery()->execute()->fetchField();
  }

}
