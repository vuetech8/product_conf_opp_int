<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;

/**
 * Service for fetching and formatting submission details.
 *
 * Provides centralized methods to resolve IDs to names for:
 * - Post configurations
 * - Departments (taxonomy terms)
 * - Categories (taxonomy terms)
 * - Faculty mentors (users)
 * - And other entity references
 */
class SubmissionDetailsService {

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
   * Constructs a SubmissionDetailsService object.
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
   * Get formatted PDF post details from submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array containing formatted post details:
   *   - post_title: The post title
   *   - post_id: The post config ID
   *   - category_name: The category name
   *   - category_id: The category term ID
   *   - department_name: The department name
   *   - department_id: The department term ID
   *   - faculty_name: The faculty mentor name
   *   - faculty_id: The faculty user ID
   *   - for_pdf_ra: The PDF RA type
   *   - raw: Original raw data
   */
  public function getPdfPostDetails($submission_id) {
    $details = [
      'post_title' => '',
      'post_id' => NULL,
      'category_name' => '',
      'category_id' => NULL,
      'department_name' => '',
      'department_id' => NULL,
      'faculty_name' => '',
      'faculty_id' => NULL,
      'for_pdf_ra' => '',
      'raw' => [],
    ];

    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return $details;
    }

    $data = $submission->getData();
    $details['raw'] = $data;

    // Get post apply for (post config)
    if (!empty($data['pdf_post_apply_for'])) {
      $post_id = $data['pdf_post_apply_for'];
      $details['post_id'] = $post_id;
      $details['post_title'] = $this->getPostTitle($post_id);
    }

    // Get category
    if (!empty($data['pdf_post_category_id'])) {
      $category_id = $data['pdf_post_category_id'];
      $details['category_id'] = $category_id;
      $details['category_name'] = $this->getTermName($category_id);
    }

    // Get department
    if (!empty($data['pdf_department_selection'])) {
      $department_id = $data['pdf_department_selection'];
      $details['department_id'] = $department_id;
      $details['department_name'] = $this->getTermName($department_id);
    }

    // Get faculty mentor
    if (!empty($data['pdf_faculty_mentor'])) {
      $faculty_id = $data['pdf_faculty_mentor'];
      $details['faculty_id'] = $faculty_id;
      $details['faculty_name'] = $this->getUserName($faculty_id);
    }

    // Get PDF RA type
    if (!empty($data['for_pdf_ra'])) {
      $details['for_pdf_ra'] = $data['for_pdf_ra'];
    }

    return $details;
  }

  /**
   * Get formatted General/Normal post details from submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array containing formatted post details.
   */
  public function getGeneralPostDetails($submission_id) {
    $details = [
      'post_title' => '',
      'post_id' => NULL,
      'category_name' => '',
      'category_id' => NULL,
      'department_name' => '',
      'department_id' => NULL,
      'raw' => [],
    ];

    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return $details;
    }

    $data = $submission->getData();
    $details['raw'] = $data;

    // Get post apply for (post config)
    if (!empty($data['normal_post_apply_for'])) {
      $post_id = $data['normal_post_apply_for'];
      $details['post_id'] = $post_id;
      $details['post_title'] = $this->getPostTitle($post_id);
    }

    // Get category
    if (!empty($data['normal_post_category_id'])) {
      $category_id = $data['normal_post_category_id'];
      $details['category_id'] = $category_id;
      $details['category_name'] = $this->getTermName($category_id);
    }

    // Get department (if applicable)
    if (!empty($data['normal_department_selection'])) {
      $department_id = $data['normal_department_selection'];
      $details['department_id'] = $department_id;
      $details['department_name'] = $this->getTermName($department_id);
    }

    return $details;
  }

  /**
   * Get post title from post config ID.
   *
   * @param int $post_id
   *   The post configuration ID.
   *
   * @return string
   *   The post title or empty string.
   */
  public function getPostTitle($post_id) {
    if (empty($post_id)) {
      return '';
    }

    $result = $this->database->select('avt_post_applying_config', 'p')
      ->fields('p', ['post_title'])
      ->condition('id', $post_id)
      ->execute()
      ->fetchField();

    return $result ?: "Post #$post_id";
  }

  /**
   * Get taxonomy term name from term ID.
   *
   * @param int $term_id
   *   The taxonomy term ID.
   *
   * @return string
   *   The term name or empty string.
   */
  public function getTermName($term_id) {
    if (empty($term_id) || !is_numeric($term_id)) {
      return (string) $term_id;
    }

    try {
      $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($term_id);
      if ($term) {
        return $term->getName();
      }
    }
    catch (\Exception $e) {
      // Term not found
    }

    return "Term #$term_id";
  }

  /**
   * Get taxonomy term with URL.
   *
   * @param int $term_id
   *   The taxonomy term ID.
   *
   * @return array
   *   Array with 'name' and 'url' keys.
   */
  public function getTermWithUrl($term_id) {
    if (empty($term_id) || !is_numeric($term_id)) {
      return ['name' => (string) $term_id, 'url' => ''];
    }

    try {
      $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($term_id);
      if ($term) {
        return [
          'name' => $term->getName(),
          'url' => $term->toUrl()->toString(),
        ];
      }
    }
    catch (\Exception $e) {
      // Term not found
    }

    return ['name' => "Term #$term_id", 'url' => ''];
  }

  /**
   * Get user display name from user ID.
   *
   * @param int $user_id
   *   The user ID.
   *
   * @return string
   *   The user display name or empty string.
   */
  public function getUserName($user_id) {
    if (empty($user_id) || !is_numeric($user_id)) {
      return (string) $user_id;
    }

    $user = User::load($user_id);
    if ($user) {
      return $user->getDisplayName();
    }

    return "User #$user_id";
  }

  /**
   * Get user with email.
   *
   * @param int $user_id
   *   The user ID.
   *
   * @return array
   *   Array with 'name' and 'email' keys.
   */
  public function getUserWithEmail($user_id) {
    if (empty($user_id) || !is_numeric($user_id)) {
      return ['name' => (string) $user_id, 'email' => ''];
    }

    $user = User::load($user_id);
    if ($user) {
      return [
        'name' => $user->getDisplayName(),
        'email' => $user->getEmail(),
      ];
    }

    return ['name' => "User #$user_id", 'email' => ''];
  }

  /**
   * Format a field value - resolve IDs to names based on field key.
   *
   * @param mixed $value
   *   The field value.
   * @param string $field_key
   *   The field key (e.g., 'pdf_department_selection').
   *
   * @return string
   *   The formatted value.
   */
  public function formatFieldValue($value, $field_key) {
    if (empty($value)) {
      return '';
    }

    // If not numeric, return as-is
    if (!is_numeric($value)) {
      return (string) $value;
    }

    $key_lower = strtolower($field_key);

    // Faculty/Mentor fields - load as user
    if (strpos($key_lower, 'mentor') !== FALSE || strpos($key_lower, 'faculty') !== FALSE) {
      return $this->getUserName($value);
    }

    // Post apply for fields - load from config
    if (strpos($key_lower, 'post_apply_for') !== FALSE) {
      return $this->getPostTitle($value);
    }

    // Department, category, or other term fields
    if (strpos($key_lower, 'department') !== FALSE ||
        strpos($key_lower, 'category') !== FALSE ||
        strpos($key_lower, 'selection') !== FALSE ||
        strpos($key_lower, '_id') !== FALSE) {
      return $this->getTermName($value);
    }

    return (string) $value;
  }

  /**
   * Format field value with HTML link if applicable.
   *
   * @param mixed $value
   *   The field value.
   * @param string $field_key
   *   The field key.
   *
   * @return string
   *   HTML formatted value.
   */
  public function formatFieldValueHtml($value, $field_key) {
    if (empty($value)) {
      return '';
    }

    // If not numeric, return escaped
    if (!is_numeric($value)) {
      return htmlspecialchars((string) $value);
    }

    $key_lower = strtolower($field_key);

    // Faculty/Mentor fields - load as user
    if (strpos($key_lower, 'mentor') !== FALSE || strpos($key_lower, 'faculty') !== FALSE) {
      $user = User::load($value);
      if ($user) {
        return htmlspecialchars($user->getDisplayName());
      }
      return "User #$value";
    }

    // Post apply for fields - load from config
    if (strpos($key_lower, 'post_apply_for') !== FALSE) {
      return htmlspecialchars($this->getPostTitle($value));
    }

    // Department, category, or other term fields - return name only (no link)
    if (strpos($key_lower, 'department') !== FALSE ||
        strpos($key_lower, 'category') !== FALSE ||
        strpos($key_lower, 'selection') !== FALSE ||
        strpos($key_lower, '_id') !== FALSE) {
      return htmlspecialchars($this->getTermName($value));
    }

    return htmlspecialchars((string) $value);
  }

}
