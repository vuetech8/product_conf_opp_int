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
      'departments_created' => [],
    ];

    foreach ($chunk as $record) {
      $record_id = $record['id'] ?? 'unknown';
      $record_name = trim(($record['sname'] ?? '') . ' ' . ($record['name'] ?? ''));
      $record_email = $this->extractFirstEmail($record['email'] ?? '');
      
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
            'action' => 'Created',
          ];
        }
        elseif ($action === 'updated') {
          $result['updated']++;
          $result['success_records'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'action' => 'Updated',
          ];
        }
        else {
          $result['skipped']++;
          $result['failed_records'][] = [
            'id' => $record_id,
            'name' => $record_name,
            'email' => $record_email,
            'reason' => 'Unknown processing result',
          ];
        }
        
        // Track department information
        if (is_array($operation_result) && !empty($operation_result['department_status'])) {
          if ($operation_result['department_status'] === 'created') {
            $result['departments_created'][] = [
              'name' => $record['department_name'] ?? '',
              'faculty' => $record_name,
            ];
          }
          elseif ($operation_result['department_status'] === 'mismatch') {
            $result['department_mismatches'][] = [
              'id' => $record_id,
              'name' => $record_name,
              'email' => $record_email,
              'api_department' => $record['department_name'] ?? '',
              'message' => $operation_result['department_message'] ?? '',
            ];
          }
        }
      }
      catch (\Exception $e) {
        $error_message = $e->getMessage();
        $result['failed_records'][] = [
          'id' => $record_id,
          'name' => $record_name,
          'email' => $record_email,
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
   *   'created', 'updated', or array with status and department info.
   */
  protected function processFacultyRecord($record, $test_mode = FALSE) {
    $email = $this->extractFirstEmail($record['email']);
    $staff_code = $record['id'] ?? '';
    
    // Create full name by merging sname and name
    $full_name = trim(($record['sname'] ?? '') . ' ' . ($record['name'] ?? ''));
    $full_name = ucwords(strtolower($full_name));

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

    // Handle department taxonomy reference
    $department_status = NULL;
    $department_message = NULL;
    if ($user->hasField('field_department') && !empty($record['department_name'])) {
      $department_result = $this->getDepartmentTermId($record['department_name']);
      
      if ($department_result['tid']) {
        $user->set('field_department', $department_result['tid']);
        $department_status = $department_result['created'] ? 'created' : 'found';
      }
      else {
        $department_status = 'mismatch';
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
      $is_new ? 'Created user @email (@name)' : 'Updated user @email (@name)',
      ['@email' => $email, '@name' => $full_name]
    );

    $result = $is_new ? 'created' : 'updated';
    
    // Return array with department status if there's department info
    if ($department_status) {
      return [
        'status' => $result,
        'department_status' => $department_status,
        'department_message' => $department_message,
      ];
    }
    
    return $result;
  }

  /**
   * Get or create department taxonomy term.
   *
   * @param string $department_name
   *   The department name from API.
   *
   * @return array
   *   Array with 'tid', 'created', and 'message' keys.
   */
  protected function getDepartmentTermId($department_name) {
    if (empty($department_name)) {
      return [
        'tid' => NULL,
        'created' => FALSE,
        'message' => 'Empty department name',
      ];
    }

    $department_name = trim($department_name);
    
    try {
      $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');
      
      // First, try exact match
      $terms = $term_storage->loadByProperties([
        'vid' => 'department',
        'name' => $department_name,
      ]);

      if (!empty($terms)) {
        $term = reset($terms);
        return [
          'tid' => $term->id(),
          'created' => FALSE,
          'message' => 'Exact match found',
        ];
      }

      // Try case-insensitive search
      $query = \Drupal::entityQuery('taxonomy_term')
        ->condition('vid', 'department')
        ->accessCheck(FALSE);
      
      $tids = $query->execute();
      
      if (!empty($tids)) {
        $terms = $term_storage->loadMultiple($tids);
        foreach ($terms as $term) {
          if (strcasecmp($term->getName(), $department_name) === 0) {
            return [
              'tid' => $term->id(),
              'created' => FALSE,
              'message' => 'Case-insensitive match found',
            ];
          }
        }
        
        // Check for similar names (ignoring extra spaces, special characters)
        $normalized_api_name = $this->normalizeDepartmentName($department_name);
        foreach ($terms as $term) {
          $normalized_term_name = $this->normalizeDepartmentName($term->getName());
          if ($normalized_api_name === $normalized_term_name) {
            return [
              'tid' => $term->id(),
              'created' => FALSE,
              'message' => 'Similar match found (normalized)',
            ];
          }
        }
      }

      // No match found - create new term
      $new_term = $term_storage->create([
        'vid' => 'department',
        'name' => $department_name,
      ]);
      $new_term->save();

      $this->loggerFactory->get('avt_faculty_sync_api')->notice(
        'Created new department term: @name (ID: @tid)',
        ['@name' => $department_name, '@tid' => $new_term->id()]
      );

      return [
        'tid' => $new_term->id(),
        'created' => TRUE,
        'message' => 'New department term created',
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
    
    // Remove extra spaces
    $normalized = preg_replace('/\s+/', ' ', $normalized);
    
    // Remove special characters except spaces
    $normalized = preg_replace('/[^a-z0-9\s]/', '', $normalized);
    
    // Trim
    $normalized = trim($normalized);
    
    return $normalized;
  }

}
