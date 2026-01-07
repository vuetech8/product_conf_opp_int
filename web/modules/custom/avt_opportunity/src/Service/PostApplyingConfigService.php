<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\user\Entity\User;

/**
 * Service for managing Post Applying For configurations.
 */
class PostApplyingConfigService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Constructs a PostApplyingConfigService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   */
  public function __construct(Connection $database, AccountInterface $current_user) {
    $this->database = $database;
    $this->currentUser = $current_user;
  }

  /**
   * Get active posts.
   *
   * @return array
   *   Array of active post configurations.
   */
  public function getActivePosts() {
    $query = $this->database->select('avt_post_applying_config', 'pac')
      ->fields('pac')
      ->condition('status', 'active')
      ->orderBy('post_title', 'ASC');
    
    $results = $query->execute()->fetchAll();
    
    $posts = [];
    $now = \Drupal::time()->getRequestTime();
    foreach ($results as $row) {
      // Respect date window if defined.
      if (!empty($row->start_date) && $now < $row->start_date) {
        continue;
      }
      if (!empty($row->end_date) && $now > $row->end_date) {
        continue;
      }

      $posts[$row->id] = [
        'id' => $row->id,
        'post_code' => $row->post_code,
        'post_title' => $row->post_title,
        'post_type' => $row->post_type ?? $this->derivePostTypeFromCategory($row->category_tid),
        'post_mode' => $row->post_mode ?? $this->derivePostModeFromCategory($row->category_tid),
        'status' => $row->status,
        'batch_name' => $row->batch_name ?? NULL,
        'start_date' => $row->start_date ?? NULL,
        'end_date' => $row->end_date ?? NULL,
        'category_tid' => $row->category_tid ?? NULL,
        'department_filter' => $row->department_filter ? json_decode($row->department_filter, TRUE) : NULL,
        'faculty_filter' => $row->faculty_filter ? json_decode($row->faculty_filter, TRUE) : NULL,
        'webform_id' => $row->webform_id,
      ];
    }
    
    return $posts;
  }

  /**
   * Get all posts for admin (including inactive).
   *
   * @return array
   *   Array of all post configurations.
   */
  public function getAllPosts() {
    $query = $this->database->select('avt_post_applying_config', 'pac')
      ->fields('pac')
      ->orderBy('created_at', 'DESC');
    
    $results = $query->execute()->fetchAll();
    
    $posts = [];
    foreach ($results as $row) {
      $posts[$row->id] = [
        'id' => $row->id,
        'post_code' => $row->post_code,
        'post_title' => $row->post_title,
        'post_type' => $row->post_type ?? $this->derivePostTypeFromCategory($row->category_tid),
        'post_mode' => $row->post_mode ?? $this->derivePostModeFromCategory($row->category_tid),
        'status' => $row->status,
        'batch_name' => $row->batch_name ?? NULL,
        'start_date' => $row->start_date ?? NULL,
        'end_date' => $row->end_date ?? NULL,
        'category_tid' => $row->category_tid ?? NULL,
        'department_filter' => $row->department_filter ? json_decode($row->department_filter, TRUE) : NULL,
        'faculty_filter' => $row->faculty_filter ? json_decode($row->faculty_filter, TRUE) : NULL,
        'webform_id' => $row->webform_id,
        'created_at' => $row->created_at,
        'updated_at' => $row->updated_at,
      ];
    }
    
    return $posts;
  }

  /**
   * Get post configuration by ID.
   *
   * @param int $post_id
   *   The post configuration ID.
   *
   * @return array|null
   *   Post configuration array or NULL if not found.
   */
  public function getPostConfig($post_id) {
    $query = $this->database->select('avt_post_applying_config', 'pac')
      ->fields('pac')
      ->condition('id', $post_id)
      ->range(0, 1);
    
    $row = $query->execute()->fetchObject();
    
    if (!$row) {
      return NULL;
    }
    
    return [
      'id' => $row->id,
      'post_code' => $row->post_code,
      'post_title' => $row->post_title,
      'post_type' => $row->post_type ?? $this->derivePostTypeFromCategory($row->category_tid),
      'post_mode' => $row->post_mode ?? $this->derivePostModeFromCategory($row->category_tid),
      'status' => $row->status,
      'batch_name' => $row->batch_name ?? NULL,
      'start_date' => $row->start_date ?? NULL,
      'end_date' => $row->end_date ?? NULL,
      'category_tid' => $row->category_tid ?? NULL,
      'department_filter' => $row->department_filter ? json_decode($row->department_filter, TRUE) : NULL,
      'faculty_filter' => $row->faculty_filter ? json_decode($row->faculty_filter, TRUE) : NULL,
      'webform_id' => $row->webform_id,
      'created_at' => $row->created_at,
      'updated_at' => $row->updated_at,
    ];
  }

  /**
   * Get post title by ID.
   *
   * @param int $post_id
   *   The post configuration ID.
   *
   * @return string|null
   *   Post title or NULL if not found.
   */
  public function getPostTitle($post_id) {
    $config = $this->getPostConfig($post_id);
    return $config ? $config['post_title'] : NULL;
  }

  /**
   * Get filtered departments for a post.
   *
   * @param int $post_config_id
   *   The post configuration ID.
   *
   * @return array
   *   Array of department term IDs and names.
   */
  public function getDepartmentsForPost($post_config_id) {
    $post_config = $this->getPostConfig($post_config_id);
    
    if (!$post_config) {
      return [];
    }
    
    // If no department filter, return all departments
    if (empty($post_config['department_filter'])) {
      return $this->getAllDepartments();
    }
    
    // Return only filtered departments
    $departments = [];
    foreach ($post_config['department_filter'] as $tid) {
      $term = Term::load($tid);
      if ($term) {
        $departments[$tid] = $term->getName();
      }
    }
    
    return $departments;
  }

  /**
   * Get all departments from taxonomy.
   *
   * @return array
   *   Array of all department term IDs and names.
   */
  public function getAllDepartments() {
    $terms = \Drupal::entityTypeManager()
      ->getStorage('taxonomy_term')
      ->loadTree('department', 0, NULL, TRUE);
    
    $departments = [];
    foreach ($terms as $term) {
      $departments[$term->id()] = $term->getName();
    }
    
    return $departments;
  }

  /**
   * Get filtered faculty for a post and department.
   *
   * @param int $post_config_id
   *   The post configuration ID.
   * @param int $department_tid
   *   The department taxonomy term ID.
   *
   * @return array
   *   Array of faculty user IDs and names.
   */
  public function getFacultyForPost($post_config_id, $department_tid) {
    $post_config = $this->getPostConfig($post_config_id);
    
    if (!$post_config) {
      return [];
    }
    
    // Get all faculty in the department
    $query = \Drupal::entityQuery('user')
      ->condition('status', 1)
      ->condition('roles', 'faculty')
      ->accessCheck(FALSE);
    
    // Filter by department field
    if ($department_tid) {
      $query->condition('field_department', $department_tid);
    }
    
    $uids = $query->execute();
    
    // If post has faculty filter, apply it
    if (!empty($post_config['faculty_filter'])) {
      $uids = array_intersect($uids, $post_config['faculty_filter']);
    }
    
    // Load faculty users and return
    $faculty = [];
    if (!empty($uids)) {
      $users = User::loadMultiple($uids);
      foreach ($users as $user) {
        $faculty[$user->id()] = $user->getDisplayName();
      }
    }
    
    return $faculty;
  }

  /**
   * Check if candidate can apply for a post.
   *
   * Checks if candidate has already applied in the current cycle/batch.
   *
   * @param int $candidate_uid
   *   The candidate user ID.
   * @param int $post_config_id
   *   The post configuration ID.
   * @param int $review_cycle_id
   *   The review cycle ID.
   *
   * @return bool
   *   TRUE if can apply, FALSE if blocked.
   */
  public function canCandidateApply($candidate_uid, $post_config_id, $review_cycle_id = NULL) {
    $post_config = $this->getPostConfig($post_config_id);
    
    if (!$post_config) {
      return FALSE;
    }
    
    // For batch mode: check if candidate has pending application for this post
    $query = $this->database->select('avt_post_candidate_applications', 'pca')
      ->fields('pca')
      ->condition('candidate_uid', $candidate_uid)
      ->condition('post_config_id', $post_config_id)
      ->condition('application_status', ['submitted', 'under_review'], 'IN')
      ->range(0, 1);
    
    $existing = $query->execute()->fetchObject();
    return empty($existing);
  }

  /**
   * Record a new application.
   *
   * @param int $candidate_uid
   *   The candidate user ID.
   * @param int $post_config_id
   *   The post configuration ID.
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $review_cycle_id
   *   The review cycle ID.
   * @param int $department_tid
   *   Selected department term ID.
   * @param int $faculty_uid
   *   Selected faculty UID.
   * @param string $batch_label
   *   Optional batch/cycle label to override post batch.
   *
   * @return int
   *   The new application ID.
   */
  public function recordApplication($candidate_uid, $post_config_id, $submission_id, $review_cycle_id = NULL, $department_tid = NULL, $faculty_uid = NULL, $batch_label = NULL) {
    $post_config = $this->getPostConfig($post_config_id);
    
    if (!$post_config) {
      return NULL;
    }
    
    $current_time = \Drupal::time()->getRequestTime();
    
    $application_id = $this->database->insert('avt_post_candidate_applications')
      ->fields([
        'candidate_uid' => $candidate_uid,
        'post_config_id' => $post_config_id,
        'review_cycle_id' => $review_cycle_id,
        'submission_id' => $submission_id,
        'application_status' => 'submitted',
        'can_reapply' => 0,
        'batch_name' => $batch_label ?? ($post_config['batch_name'] ?? NULL),
        'department_tid' => $department_tid,
        'faculty_uid' => $faculty_uid,
        'webform_id' => $post_config['webform_id'] ?? NULL,
        'applied_at' => $current_time,
      ])
      ->execute();
    
    return $application_id;
  }

  /**
   * Get candidate applications.
   *
   * @param int $candidate_uid
   *   The candidate user ID.
   * @param string $batch_name
   *   Optional batch name to filter.
   *
   * @return array
   *   Array of applications.
   */
  public function getCandidateApplications($candidate_uid, $batch_name = NULL) {
    $query = $this->database->select('avt_post_candidate_applications', 'pca')
      ->fields('pca')
      ->condition('candidate_uid', $candidate_uid);
    
    if ($batch_name) {
      $query->condition('batch_name', $batch_name);
    }
    
    $query->orderBy('applied_at', 'DESC');
    
    $results = $query->execute()->fetchAll();
    
    $applications = [];
    foreach ($results as $row) {
      $post_config = $this->getPostConfig($row->post_config_id);
      
      $applications[] = [
        'id' => $row->id,
        'post_config' => $post_config,
        'batch_name' => $row->batch_name,
        'submission_id' => $row->submission_id,
        'status' => $row->application_status,
        'can_reapply' => $row->can_reapply,
        'applied_at' => $row->applied_at,
      ];
    }
    
    return $applications;
  }

  /**
   * Get applications for admin with filters.
   *
   * @param array $filters
   *   Filters: batch_name, post_config_id, status.
   *
   * @return array
   *   Array of applications with candidate info.
   */
  public function getApplicationsForAdmin(array $filters = []) {
    $query = $this->database->select('avt_post_candidate_applications', 'pca')
      ->fields('pca');
    
    if (!empty($filters['batch_name'])) {
      $query->condition('batch_name', $filters['batch_name']);
    }
    
    if (!empty($filters['post_config_id'])) {
      $query->condition('post_config_id', $filters['post_config_id']);
    }
    
    if (!empty($filters['status'])) {
      $query->condition('application_status', $filters['status']);
    }
    
    $query->orderBy('applied_at', 'DESC');
    
    $results = $query->execute()->fetchAll();
    
    $applications = [];
    foreach ($results as $row) {
      $candidate = User::load($row->candidate_uid);
      $post_config = $this->getPostConfig($row->post_config_id);
      
      $applications[] = [
        'id' => $row->id,
        'candidate' => [
          'uid' => $candidate->id(),
          'name' => $candidate->getDisplayName(),
          'email' => $candidate->getEmail(),
        ],
        'post_config' => $post_config,
        'batch_name' => $row->batch_name,
        'submission_id' => $row->submission_id,
        'status' => $row->application_status,
        'can_reapply' => $row->can_reapply,
        'applied_at' => $row->applied_at,
      ];
    }
    
    return $applications;
  }

  /**
   * Get unique batch names for filtering.
   *
   * @return array
   *   Array of batch names with counts.
   */
  public function getBatches() {
    $query = $this->database->select('avt_post_applying_config', 'pac')
      ->fields('pac', ['batch_name'])
      ->groupBy('batch_name')
      ->orderBy('batch_name', 'DESC');
    
    $batches = [];
    $results = $query->execute()->fetchAll();
    
    foreach ($results as $row) {
      // Count applications in this batch
      $count_query = $this->database->select('avt_post_candidate_applications', 'pca')
        ->condition('batch_name', $row->batch_name);
      $count = $count_query->countQuery()->execute()->fetchField();
      
      $batches[$row->batch_name] = $row->batch_name . ' (' . $count . ' applications)';
    }
    
    return $batches;
  }

  /**
   * Create or update post configuration.
   *
   * @param array $data
   *   Post configuration data.
   *
   * @return int
   *   The post configuration ID.
   */
  public function savePostConfig(array $data) {
    $current_time = \Drupal::time()->getRequestTime();
    
    // Defaults.
    $data['post_mode'] = $data['post_mode'] ?? $this->derivePostModeFromCategory($data['category_tid'] ?? NULL);
    $data['post_type'] = $data['post_type'] ?? $this->derivePostTypeFromCategory($data['category_tid'] ?? NULL);

    // Prepare department and faculty filters as JSON
    $department_filter = !empty($data['department_filter']) ? json_encode($data['department_filter']) : NULL;
    $faculty_filter = !empty($data['faculty_filter']) ? json_encode($data['faculty_filter']) : NULL;
    
    if (!empty($data['id'])) {
      // Update existing
      $this->database->update('avt_post_applying_config')
        ->fields([
          'post_title' => $data['post_title'],
          'post_mode' => $data['post_mode'],
          'post_type' => $data['post_type'],
          'batch_name' => $data['batch_name'] ?? NULL,
          'start_date' => $data['start_date'] ?? NULL,
          'end_date' => $data['end_date'] ?? NULL,
          'category_tid' => $data['category_tid'] ?? NULL,
          'department_filter' => $department_filter,
          'faculty_filter' => $faculty_filter,
          'status' => $data['status'],
          'webform_id' => $data['webform_id'] ?? NULL,
          'updated_at' => $current_time,
        ])
        ->condition('id', $data['id'])
        ->execute();
      
      return $data['id'];
    }
    else {
      // Insert new
      return $this->database->insert('avt_post_applying_config')
        ->fields([
          'post_code' => $data['post_code'],
          'post_title' => $data['post_title'],
          'post_mode' => $data['post_mode'] ?? $this->derivePostModeFromCategory($data['category_tid'] ?? NULL),
          'post_type' => $data['post_type'] ?? $this->derivePostTypeFromCategory($data['category_tid'] ?? NULL),
          'batch_name' => $data['batch_name'] ?? NULL,
          'start_date' => $data['start_date'] ?? NULL,
          'end_date' => $data['end_date'] ?? NULL,
          'category_tid' => $data['category_tid'] ?? NULL,
          'department_filter' => $department_filter,
          'faculty_filter' => $faculty_filter,
          'status' => $data['status'] ?? 'active',
          'webform_id' => $data['webform_id'] ?? NULL,
          'created_at' => $current_time,
          'updated_at' => $current_time,
        ])
        ->execute();
    }
  }

  /**
   * Update application status.
   *
   * @param int $application_id
   *   The application ID.
   * @param string $status
   *   New status: submitted, under_review, approved, rejected.
   * @param bool $can_reapply
   *   Whether candidate can reapply.
   */
  public function updateApplicationStatus($application_id, $status, $can_reapply = FALSE) {
    $this->database->update('avt_post_candidate_applications')
      ->fields([
        'application_status' => $status,
        'can_reapply' => $can_reapply ? 1 : 0,
      ])
      ->condition('id', $application_id)
      ->execute();
  }

  /**
   * Generate unique post code.
   *
   * @param string $post_title
   *   The post title.
   *
   * @return string
   *   Generated post code.
   */
  public function generatePostCode($post_title) {
    // Extract acronym from post title
    $words = preg_split('/\s+/', trim($post_title));
    $prefix = '';
    
    foreach ($words as $word) {
      if (strlen($word) > 0 && ctype_upper($word[0])) {
        $prefix .= strtoupper($word[0]);
      }
    }
    
    // Fallback if no uppercase words
    if (empty($prefix)) {
      $prefix = strtoupper(substr($post_title, 0, 3));
    }
    
    $base_code = $prefix;
    
    // Check if exists
    $query = $this->database->select('avt_post_applying_config', 'pac')
      ->condition('post_code', $base_code)
      ->countQuery();
    
    $count = $query->execute()->fetchField();
    
    if ($count > 0) {
      $base_code .= '-' . ($count + 1);
    }
    
    return $base_code;
  }

  /**
   * Delete post configuration and all related data.
   *
   * @param int $post_id
   *   The post ID to delete.
   *
   * @return bool
   *   TRUE if deleted, FALSE if applications exist.
   *
   * @throws \Exception
   *   If post has submitted applications.
   */
  public function deletePostConfig($post_id) {
    // Check if any applications exist for this post
    $app_count = $this->getApplicationCount($post_id);
    if ($app_count > 0) {
      throw new \Exception(t('Cannot delete post configuration. @count application(s) have been submitted for this post. Please remove or reassign the applications first.', ['@count' => $app_count]));
    }

    // Delete department-faculty mappings
    $this->database->delete('avt_post_department_faculty')
      ->condition('post_config_id', $post_id)
      ->execute();
    
    // Delete post configuration
    $this->database->delete('avt_post_applying_config')
      ->condition('id', $post_id)
      ->execute();

    return TRUE;
  }

  /**
   * Get application count for a post.
   *
   * @param int $post_id
   *   The post ID.
   *
   * @return int
   *   Number of applications.
   */
  public function getApplicationCount($post_id) {
    $query = $this->database->select('avt_post_candidate_applications', 'pca')
      ->condition('post_config_id', $post_id)
      ->countQuery();
    
    return (int) $query->execute()->fetchField();
  }

  /**
   * Get all applications for a post.
   *
   * @param int $post_id
   *   The post ID.
   *
   * @return array
   *   Array of application records.
   */
  public function getApplicationsForPost($post_id) {
    $query = $this->database->select('avt_post_candidate_applications', 'pca')
      ->fields('pca')
      ->condition('post_config_id', $post_id)
      ->orderBy('applied_at', 'DESC');
    
    $results = $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    
    return $results ?: [];
  }

  /**
   * Derive post mode from category (field_review_mode) or default batch.
   *
   * @param int|null $category_tid
   * @return string
   *   'batch' or 'period'
   */
  protected function derivePostModeFromCategory($category_tid) {
    if (!$category_tid) {
      return 'batch';
    }
    $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($category_tid);
    if ($term && $term->hasField('field_review_mode') && !$term->get('field_review_mode')->isEmpty()) {
      $value = $term->get('field_review_mode')->value;
      if (in_array($value, ['batch', 'period'])) {
        return $value;
      }
    }
    return 'batch';
  }

  /**
   * Get post type.
   * 
   * Note: Post system is ONLY for PDF Forms. General forms don't use posts.
   * Always returns 'pdf' since the post system is exclusively for PDF forms.
   *
   * @param int|null $category_tid
   *   The category term ID (unused, kept for backwards compatibility).
   *
   * @return string
   *   Always returns 'pdf' - post system is PDF only.
   */
  protected function derivePostTypeFromCategory($category_tid) {
    // Post system is PDF only - General forms don't use posts
    return 'pdf';
  }

}
