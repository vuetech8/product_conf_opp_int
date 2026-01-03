<?php

namespace Drupal\avt_faculty_sync_api\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\user\Entity\User;
use GuzzleHttp\ClientInterface;

/**
 * Service for handling faculty sync operations from API.
 */
class FacultySyncService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a new FacultySyncService object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ClientInterface $http_client, LoggerChannelFactoryInterface $logger_factory) {
    $this->entityTypeManager = $entity_type_manager;
    $this->httpClient = $http_client;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Fetch faculty data from API.
   *
   * @param string $api_url
   *   The API URL.
   *
   * @return array
   *   Array of faculty records.
   */
  public function fetchFacultyData($api_url) {
    try {
      $response = $this->httpClient->get($api_url, [
        'timeout' => 120,
        'connect_timeout' => 30,
        'verify' => FALSE, // Disable SSL verification for local/development
      ]);

      $data = json_decode($response->getBody(), TRUE);

      if (json_last_error() !== JSON_ERROR_NONE) {
        throw new \Exception('Invalid JSON response from API');
      }

      return is_array($data) ? $data : [];
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_faculty_sync_api')->error('API fetch error: @error', ['@error' => $e->getMessage()]);
      throw $e;
    }
  }

  /**
   * Preview faculty data without importing.
   *
   * @param string $api_url
   *   The API URL.
   *
   * @return array
   *   Preview data with total count and sample records.
   */
  public function previewFacultyData($api_url) {
    $data = $this->fetchFacultyData($api_url);

    return [
      'total' => count($data),
      'sample' => array_slice($data, 0, 10), // Show first 10 records
    ];
  }

  /**
   * Process a batch chunk of faculty records.
   *
   * @param array $chunk
   *   Array of faculty records to process.
   * @param bool $test_mode
   *   Whether to run in test mode (preview only).
   *
   * @return array
   *   Processing results.
   */
  public function processBatchChunk($chunk, $test_mode = FALSE) {
    $result = [
      'processed' => 0,
      'created' => 0,
      'updated' => 0,
      'skipped' => 0,
      'errors' => [],
      'failed_records' => [],
      'success_records' => [],
      'department_mismatches' => [],
    ];

    foreach ($chunk as $record) {
      $record_id = $record['id'] ?? 'unknown';
      $record_name = trim(($record['sname'] ?? '') . ' ' . ($record['name'] ?? ''));
      $record_email = $this->extractFirstEmail($record['email'] ?? '');
      $department_name = $record['department_name'] ?? '';
      
      try {
        $result['processed']++;

        // Validate record
        $validation_error = $this->getValidationError($record);
        if ($validation_error) {
          $result['skipped']++;
          $result['failed_records'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'department' => $department_name,
            'reason' => $validation_error,
          ];
          $result['errors'][] = "ID: {$record_id} - {$validation_error}";
          continue;
        }

        $operation_result = $this->processFacultyRecord($record, $test_mode);

        // Handle both string and array results
        $action = is_array($operation_result) ? $operation_result['status'] : $operation_result;
        
        if ($action === 'created') {
          $result['created']++;
          $result['success_records'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'department' => $department_name,
            'action' => 'Created',
          ];
        }
        elseif ($action === 'updated') {
          $result['updated']++;
          $result['success_records'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'department' => $department_name,
            'action' => 'Updated',
          ];
        }
        else {
          $result['skipped']++;
          $result['failed_records'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'department' => $department_name,
            'reason' => 'Unknown processing result',
          ];
        }
      }
      catch (\Exception $e) {
        $error_message = $e->getMessage();
        
        // Check if this is a department mismatch error
        if (strpos($error_message, 'does not exist in taxonomy') !== FALSE) {
          $result['department_mismatches'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'api_department' => $department_name,
            'message' => $error_message,
          ];
        }
        
        $result['failed_records'][] = [
          'id' => $record_id,
          'name' => $record_name,
          'email' => $record_email,
          'department' => $department_name,
          'reason' => $error_message,
        ];
        $result['errors'][] = "ID: {$record_id} ({$record_name}) - Error: {$error_message}";
        $this->loggerFactory->get('avt_faculty_sync_api')->error(
          'Failed to process record @id (@name): @error',
          ['@id' => $record_id, '@name' => $record_name, '@error' => $error_message]
        );
      }
    }

    return $result;
  }

  /**
   * Validate a faculty record.
   *
   * @param array $record
   *   The faculty record.
   *
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  protected function validateFacultyRecord($record) {
    $email = $this->extractFirstEmail($record['email'] ?? '');
    return !empty($email) && !empty($record['name']) && !empty($record['id']);
  }

  /**
   * Get detailed validation error message.
   *
   * @param array $record
   *   The faculty record.
   *
   * @return string|null
   *   Error message or NULL if valid.
   */
  protected function getValidationError($record) {
    if (empty($record['id'])) {
      return 'Missing staff ID';
    }
    if (empty($record['name'])) {
      return 'Missing name';
    }
    $email = $this->extractFirstEmail($record['email'] ?? '');
    if (empty($email)) {
      return 'Missing or invalid email address';
    }
    return NULL;
  }

  /**
   * Extract first email from comma-separated email string.
   *
   * @param string $email_string
   *   The email string.
   *
   * @return string
   *   The first valid email or empty string.
   */
  protected function extractFirstEmail($email_string) {
    if (empty($email_string)) {
      return '';
    }

    // Handle comma-separated emails
    $emails = explode(',', $email_string);
    $first_email = trim($emails[0]);

    // Validate the email format
    if (filter_var($first_email, FILTER_VALIDATE_EMAIL)) {
      return $first_email;
    }

    // If first email is invalid, try other emails in the list
    foreach ($emails as $email) {
      $email = trim($email);
      if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
      }
    }

    // Return empty string if no valid email found
    return '';
  }

  /**
   * Process a single faculty record.
   *
   * @param array $record
   *   The faculty record from API.
   * @param bool $test_mode
   *   Whether to run in test mode.
   *
   * @return string|array
   *   'created', 'updated', 'skipped', or array with status and department info.
   *
   * @throws \Exception
   *   If department doesn't exist in taxonomy.
   */
  protected function processFacultyRecord($record, $test_mode = FALSE) {
    $email = $this->extractFirstEmail($record['email']);
    $staff_code = $record['id'] ?? '';
    
    // Create full name by merging sname and name
    $full_name = trim(($record['sname'] ?? '') . ' ' . ($record['name'] ?? ''));
    $full_name = ucwords(strtolower($full_name));
    
    $department_name = $record['department_name'] ?? '';

    // CRITICAL: Check if department exists BEFORE creating/updating user
    if (!empty($department_name)) {
      $department_result = $this->getDepartmentTermId($department_name);
      
      if (!$department_result['tid']) {
        // Department doesn't exist - throw exception with details
        $available = !empty($department_result['available_departments']) 
          ? implode(', ', $department_result['available_departments']) 
          : 'No departments configured';
          
        throw new \Exception(
          "Department '{$department_name}' does not exist in taxonomy. " .
          "Available departments: {$available}. " .
          "Please create this department first or correct the department name."
        );
      }
    }

    if ($test_mode) {
      // In test mode, just return what would happen
      $existing_users = $this->entityTypeManager
        ->getStorage('user')
        ->loadByProperties(['mail' => $email]);
      
      return empty($existing_users) ? 'created' : 'updated';
    }

    // Check if user already exists
    $existing_users = $this->entityTypeManager
      ->getStorage('user')
      ->loadByProperties(['mail' => $email]);

    $user = reset($existing_users);
    $is_new = FALSE;

    if (!$user) {
      // Create new user
      $username = substr($email, 0, strpos($email, '@'));
      
      $user = User::create([
        'name' => $username,
        'mail' => $email,
        'status' => 1,
        'roles' => ['faculty'],
        'pass' => 'Faculty@123', // Default password
      ]);
      
      $user->enforceIsNew();
      $is_new = TRUE;
    }
    else {
      // For existing users, ensure ONLY faculty role is set and activate account
      $user->set('roles', ['faculty']);
      $user->set('status', 1); // Activate the account
    }

    // Update user fields
    if ($user->hasField('field_full_name')) {
      $user->set('field_full_name', $full_name);
    }

    if ($user->hasField('field_department_code')) {
      $user->set('field_department_code', $record['department_code'] ?? '');
    }

    // Handle department taxonomy reference (we already validated it exists above)
    $department_status = NULL;
    $department_message = NULL;
    if ($user->hasField('field_department') && !empty($department_name)) {
      $department_result = $this->getDepartmentTermId($department_name);
      
      if ($department_result['tid']) {
        $user->set('field_department', $department_result['tid']);
        $department_status = 'assigned';
        $department_message = $department_result['message'];
      }
    }

    if ($user->hasField('field_staff_code')) {
      $user->set('field_staff_code', $staff_code);
    }

    // Force password change on first login
    if ($user->hasField('field_force_password_change')) {
      $user->set('field_force_password_change', 1);
    }

    $user->save();

    $this->loggerFactory->get('avt_faculty_sync_api')->info(
      $is_new ? 'Created user @email (@name) with department @dept' : 'Updated user @email (@name) with department @dept',
      ['@email' => $email, '@name' => $full_name, '@dept' => $department_name]
    );

    $result = $is_new ? 'created' : 'updated';
    
    // Return array with department status
    return [
      'status' => $result,
      'department_status' => $department_status,
      'department_message' => $department_message,
      'department_name' => $department_name,
    ];
  }

  /**
   * Get department taxonomy term ID (WITHOUT creating new ones).
   *
   * @param string $department_name
   *   The department name from API.
   *
   * @return array
   *   Array with 'tid', 'created', 'message', and 'available_departments' keys.
   */
  protected function getDepartmentTermId($department_name) {
    if (empty($department_name)) {
      return [
        'tid' => NULL,
        'created' => FALSE,
        'message' => 'Empty department name',
        'available_departments' => [],
      ];
    }

    $department_name = trim($department_name);
    
    try {
      $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');
      
      // Get all existing departments for reference
      $query = \Drupal::entityQuery('taxonomy_term')
        ->condition('vid', 'department')
        ->accessCheck(FALSE);
      
      $tids = $query->execute();
      $available_departments = [];
      
      if (empty($tids)) {
        return [
          'tid' => NULL,
          'created' => FALSE,
          'message' => 'No departments exist in taxonomy. Please create department terms first.',
          'available_departments' => [],
        ];
      }
      
      $terms = $term_storage->loadMultiple($tids);
      foreach ($terms as $term) {
        $available_departments[] = $term->getName();
      }
      
      // First, try exact match
      $exact_match_terms = $term_storage->loadByProperties([
        'vid' => 'department',
        'name' => $department_name,
      ]);

      if (!empty($exact_match_terms)) {
        $term = reset($exact_match_terms);
        return [
          'tid' => $term->id(),
          'created' => FALSE,
          'message' => 'Exact match found',
          'available_departments' => $available_departments,
        ];
      }

      // Try case-insensitive search
      foreach ($terms as $term) {
        if (strcasecmp($term->getName(), $department_name) === 0) {
          return [
            'tid' => $term->id(),
            'created' => FALSE,
            'message' => 'Case-insensitive match found',
            'available_departments' => $available_departments,
          ];
        }
      }
      
      // Check for similar names using fuzzy matching
      // This handles cases like:
      // - "Earth & Space Sciences" vs "Earth and Space Sciences"
      // - "Aerospace Engineering" vs "Aerospace"
      foreach ($terms as $term) {
        if ($this->departmentNamesMatch($department_name, $term->getName())) {
          return [
            'tid' => $term->id(),
            'created' => FALSE,
            'message' => 'Fuzzy match found: "' . $department_name . '" matched to "' . $term->getName() . '"',
            'available_departments' => $available_departments,
          ];
        }
      }

      // No match found - DO NOT CREATE, return error with available options
      $this->loggerFactory->get('avt_faculty_sync_api')->warning(
        'Department "@name" not found in taxonomy. Available departments: @available',
        [
          '@name' => $department_name,
          '@available' => implode(', ', $available_departments),
        ]
      );

      return [
        'tid' => NULL,
        'created' => FALSE,
        'message' => "Department not found in taxonomy",
        'available_departments' => $available_departments,
      ];
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_faculty_sync_api')->error(
        'Error processing department @name: @error',
        ['@name' => $department_name, '@error' => $e->getMessage()]
      );
      
      return [
        'tid' => NULL,
        'created' => FALSE,
        'message' => 'Error: ' . $e->getMessage(),
        'available_departments' => [],
      ];
    }
  }

  /**
   * Normalize department name for comparison.
   *
   * @param string $name
   *   The department name.
   *
   * @return string
   *   Normalized name.
   */
  protected function normalizeDepartmentName($name) {
    // Convert to lowercase
    $normalized = strtolower($name);
    
    // Replace & with 'and' before removing special chars
    $normalized = str_replace('&', 'and', $normalized);
    
    // Remove extra spaces
    $normalized = preg_replace('/\s+/', ' ', $normalized);
    
    // Remove special characters except spaces
    $normalized = preg_replace('/[^a-z0-9\s]/', '', $normalized);
    
    // Trim
    $normalized = trim($normalized);
    
    return $normalized;
  }

  /**
   * Check if API department name matches a taxonomy term using fuzzy logic.
   *
   * @param string $api_name
   *   The department name from API.
   * @param string $term_name
   *   The department name from taxonomy.
   *
   * @return bool
   *   TRUE if names match, FALSE otherwise.
   */
  protected function departmentNamesMatch($api_name, $term_name) {
    // First try exact normalized match
    $normalized_api = $this->normalizeDepartmentName($api_name);
    $normalized_term = $this->normalizeDepartmentName($term_name);
    
    if ($normalized_api === $normalized_term) {
      return TRUE;
    }
    
    // Check if one contains the other (for cases like "Aerospace Engineering" vs "Aerospace")
    // The API name might be longer/more specific than our taxonomy term
    if (strpos($normalized_api, $normalized_term) === 0) {
      // API name starts with our term name (e.g., "aerospace engineering" starts with "aerospace")
      return TRUE;
    }
    
    if (strpos($normalized_term, $normalized_api) === 0) {
      // Our term starts with API name
      return TRUE;
    }
    
    // Check for common word matching (at least first word should match)
    $api_words = explode(' ', $normalized_api);
    $term_words = explode(' ', $normalized_term);
    
    // If first words match and there's significant overlap, consider it a match
    if (!empty($api_words[0]) && !empty($term_words[0]) && $api_words[0] === $term_words[0]) {
      // First word matches - check if it's a significant word (not just "and", "of", etc.)
      $significant_words = ['aerospace', 'avionics', 'chemistry', 'earth', 'humanities', 
                           'mathematics', 'physics', 'space', 'sciences', 'engineering',
                           'social', 'computer', 'electrical', 'mechanical'];
      if (in_array($api_words[0], $significant_words)) {
        return TRUE;
      }
    }
    
    return FALSE;
  }

}
