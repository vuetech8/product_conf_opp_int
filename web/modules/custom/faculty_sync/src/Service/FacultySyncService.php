<?php

namespace Drupal\faculty_sync\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use GuzzleHttp\ClientInterface;

/**
 * Service for handling faculty sync operations.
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
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Constructs a new FacultySyncService object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ClientInterface $http_client, LoggerChannelFactoryInterface $logger_factory, FileSystemInterface $file_system) {
    $this->entityTypeManager = $entity_type_manager;
    $this->httpClient = $http_client;
    $this->loggerFactory = $logger_factory;
    $this->fileSystem = $file_system;
  }

  /**
   * Fetch data from API.
   */
  public function fetchApiData($api_url, $data_type) {
    $url = $api_url . '?type=' . $data_type;
    
    try {
      $response = $this->httpClient->get($url, [
        'timeout' => 120,
        'connect_timeout' => 30,
      ]);
      
      $data = json_decode($response->getBody(), TRUE);
      
      if (json_last_error() !== JSON_ERROR_NONE) {
        throw new \Exception('Invalid JSON response from API');
      }
      
      return is_array($data) ? $data : [];
      
    } catch (\Exception $e) {
      $this->loggerFactory->get('faculty_sync')->error('API fetch error: @error', ['@error' => $e->getMessage()]);
      throw $e;
    }
  }

  /**
   * Preview API data without importing.
   */
  public function previewApiData($api_url, $data_type) {
    $data = $this->fetchApiData($api_url, $data_type);
    
    return [
      'total' => count($data),
      'sample' => array_slice($data, 0, 10), // Show first 10 records
    ];
  }

  /**
   * Process a batch chunk of data.
   */
  public function processBatchChunk($chunk, $data_type, $test_mode = FALSE) {
    $result = [
      'processed' => 0,
      'created' => 0,
      'updated' => 0,
      'skipped' => 0,
      'errors' => [],
    ];

    foreach ($chunk as $record) {
      try {
        $result['processed']++;
        
        // Validate record based on type
        if (!$this->validateRecord($record, $data_type)) {
          $result['skipped']++;
          continue;
        }

        $operation_result = $this->processRecord($record, $data_type, $test_mode);
        
        if ($operation_result === 'created') {
          $result['created']++;
        } elseif ($operation_result === 'updated') {
          $result['updated']++;
        } else {
          $result['skipped']++;
        }
        
      } catch (\Exception $e) {
        $result['errors'][] = 'Error processing record: ' . $e->getMessage();
        $this->loggerFactory->get('faculty_sync')->error('Record processing error: @error', ['@error' => $e->getMessage()]);
      }
    }

    return $result;
  }

  /**
   * Validate a record based on data type.
   */
  protected function validateRecord($record, $data_type) {
    switch ($data_type) {
      case 'faculty':
        return !empty($record['email']) && !empty($record['name']);
      
      case 'staff':
      case 'student':
      case 'alumni':
        return !empty($record['id']) && !empty($record['name']);
      
      default:
        return FALSE;
    }
  }

  /**
   * Process a single record.
   */
  protected function processRecord($record, $data_type, $test_mode = FALSE) {
    switch ($data_type) {
      case 'faculty':
        return $this->processFacultyRecord($record, $test_mode);
      
      case 'staff':
        return $this->processStaffRecord($record, $test_mode);
      
      case 'student':
        return $this->processStudentRecord($record, $test_mode);
      
      case 'alumni':
        return $this->processAlumniRecord($record, $test_mode);
      
      default:
        throw new \Exception('Invalid data type: ' . $data_type);
    }
  }

  /**
   * Process faculty record.
   */
  protected function processFacultyRecord($record, $test_mode = FALSE) {
    $email = $record['email'];
    $is_new = FALSE;

    // Check for existing faculty_profile node
    $existing = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'faculty_profile',
        'field_api_faculty_email' => $email,
      ]);
    
    $node = reset($existing);
    if (!$node) {
      $node = Node::create(['type' => 'faculty_profile']);
      $is_new = TRUE;
    }

    if (!$test_mode) {
      // Handle user account
      $this->processFacultyUser($record);
      
      // Set node fields
      $node->setTitle($record['name']);
      $node->set('field_api_staff_code', $record['id'] ?? '');
      $node->set('field_api_faculty_email', $email);
      $node->set('field_api_faculty_contact', $record['mobile'] ?? '');
      $node->set('field_api_department_code', $record['department_code'] ?? '');
      $node->set('field_api_department_name', $record['department_name'] ?? '');
      $node->set('field_api_designation_code', $record['designation_code'] ?? '');
      $node->set('field_api_designation_name', $record['designation_name'] ?? '');
      $node->set('field_api_staff_category', $record['staff_category'] ?? '');

      // Set prefix field if available in API
      if (isset($record['sname']) && !empty($record['sname'])) {
        $node->set('field_prefix', trim($record['sname']));
      }

      // Set department reference
      if (!empty($record['department_code'])) {
        $this->setDepartmentReference($node, $record['department_code'], 'field_department_name');
      }

      // Handle photo
      if (!empty($record['photo'])) {
        $this->setPhoto($node, $record['photo'], $record['id'] ?? '', $record['name']);
      }

      $node->setPublished(TRUE);
      $node->save();
    }

    return $is_new ? 'created' : 'updated';
  }

  /**
   * Process staff record.
   */
  protected function processStaffRecord($record, $test_mode = FALSE) {
    $staff_code = $record['id'];
    $is_new = FALSE;

    $existing = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'staff',
        'field_api_staff_code' => $staff_code,
      ]);
    
    $node = reset($existing);
    if (!$node) {
      $node = Node::create(['type' => 'staff']);
      $is_new = TRUE;
    }

    if (!$test_mode) {
      $node->setTitle($record['name']);
      $node->set('field_api_staff_code', $staff_code);
      $node->set('field_api_staff_email', $record['email'] ?? '');
      $node->set('field_api_staff_contact', $record['mobile'] ?? '');
      $node->set('field_api_department_code', $record['department_code'] ?? '');
      $node->set('field_api_department_name', $record['department_name'] ?? '');
      $node->set('field_api_designation_code', $record['designation_code'] ?? '');
      $node->set('field_api_designation_name', $record['designation_name'] ?? '');
      $node->set('field_api_staff_category', $record['staff_category'] ?? '');

      if (!empty($record['department_code'])) {
        $this->setDepartmentReference($node, $record['department_code'], 'field_department_name');
      }

      if (!empty($record['photo'])) {
        $this->setPhoto($node, $record['photo'], $staff_code, $record['name']);
      }

      $node->setPublished(TRUE);
      $node->save();
    }

    return $is_new ? 'created' : 'updated';
  }

  /**
   * Process student record.
   */
  protected function processStudentRecord($record, $test_mode = FALSE) {
    $student_code = $record['id'];
    $is_new = FALSE;

    $existing = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'student',
        'field_api_student_code' => $student_code,
      ]);
    
    $node = reset($existing);
    if (!$node) {
      $node = Node::create(['type' => 'student']);
      $is_new = TRUE;
    }

    if (!$test_mode) {
      $node->setTitle($record['name']);
      $node->set('field_api_student_code', $student_code);
      $node->set('field_api_student_email', $record['email'] ?? '');
      $node->set('field_api_student_mobile', $record['mobile'] ?? '');
      $node->set('field_api_admission_year', $record['admission_year'] ?? '');
      $node->set('field_api_programme_code', $record['programme_code'] ?? '');
      $node->set('field_api_programme_shortname', $record['programme_shortname'] ?? '');
      $node->set('field_api_programme_name', $record['programme_name'] ?? '');
      $node->set('field_api_branch_code', $record['branch_code'] ?? '');
      $node->set('field_api_branch_name', $record['branch_name'] ?? '');
      $node->set('field_api_branch_shortname', $record['branch_shortname'] ?? '');
      $node->set('field_api_department_code', $record['department_code'] ?? '');
      $node->set('field_api_type', $record['type'] ?? '');

      if (!empty($record['department_code'])) {
        $this->setDepartmentReference($node, $record['department_code'], 'field_department_name');
      }

      if (!empty($record['guide']) && $record['guide'] !== 'null') {
        $this->setFacultyReferenceByStaffCode($node, $record['guide'], 'field_faculty');
      }

      if (!empty($record['photo'])) {
        $this->setPhoto($node, $record['photo'], $student_code, $record['name']);
      }

      $node->setPublished(TRUE);
      $node->save();
    }

    return $is_new ? 'created' : 'updated';
  }

  /**
   * Process alumni record.
   */
  protected function processAlumniRecord($record, $test_mode = FALSE) {
    $alumni_code = $record['id'];
    $is_new = FALSE;

    $existing = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'alumni',
        'field_api_alumni_code' => $alumni_code,
      ]);
    
    $node = reset($existing);
    if (!$node) {
      $node = Node::create(['type' => 'alumni']);
      $is_new = TRUE;
    }

    if (!$test_mode) {
      $node->setTitle($record['name']);
      $node->set('field_api_alumni_code', $alumni_code);
      $node->set('field_api_alumni_email', $record['email'] ?? '');
      $node->set('field_api_alumni_mobile', $record['mobile'] ?? '');
      $node->set('field_api_admission_year', $record['admission_year'] ?? '');
      $node->set('field_api_programme_code', $record['programme_code'] ?? '');
      $node->set('field_api_programme_shortname', $record['programme_shortname'] ?? '');
      $node->set('field_api_programme_name', $record['programme_name'] ?? '');
      $node->set('field_api_branch_code', $record['branch_code'] ?? '');
      $node->set('field_api_branch_name', $record['branch_name'] ?? '');
      $node->set('field_api_branch_shortname', $record['branch_shortname'] ?? '');
      $node->set('field_api_department_code', $record['department_code'] ?? '');
      $node->set('field_api_type', $record['type'] ?? '');

      if (!empty($record['department_code'])) {
        $this->setDepartmentReference($node, $record['department_code'], 'field_department_name');
      }

      if (!empty($record['guide']) && $record['guide'] !== 'null') {
        $this->setFacultyReferenceByStaffCode($node, $record['guide'], 'field_faculty');
      }

      if (!empty($record['photo'])) {
        $this->setPhoto($node, $record['photo'], $alumni_code, $record['name']);
      }

      $node->setPublished(TRUE);
      $node->save();
    }

    return $is_new ? 'created' : 'updated';
  }

  /**
   * Process faculty user account.
   */
  protected function processFacultyUser($record) {
    $email = $record['email'];
    $username = substr($email, 0, strpos($email, '@'));

    $accounts = $this->entityTypeManager
      ->getStorage('user')
      ->loadByProperties(['mail' => $email]);

    $account = reset($accounts);
    if (!$account) {
      $account = User::create([
        'name' => $username,
        'mail' => $email,
        'status' => 1,
        'roles' => ['faculty'],
        'pass' => 'Faculty@123',
      ]);
      $account->enforceIsNew();
      $account->save();
    }
    
    if ($account->hasField('field_force_password_change')) {
      $account->set('field_force_password_change', 1);
      $account->save();
    }

    return $account;
  }

  /**
   * Set department reference on node.
   */
  protected function setDepartmentReference(Node $node, $code, $field_name) {
    $department_nodes = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'department',
        'field_department_code_api' => $code,
      ]);
    
    $department_node = reset($department_nodes);
    if ($department_node) {
      $node->set($field_name, ['target_id' => $department_node->id()]);
    }
  }

  /**
   * Set faculty reference by staff code.
   */
  protected function setFacultyReferenceByStaffCode(Node $target_node, $staff_code, $field_name = 'field_faculty') {
    $faculty_nodes = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([
        'type' => 'faculty_profile',
        'field_api_staff_code' => $staff_code,
      ]);
    
    $faculty_node = reset($faculty_nodes);
    if ($faculty_node) {
      $target_node->set($field_name, ['target_id' => $faculty_node->id()]);
    }
  }

  /**
   * Set photo on node from base64 data.
   */
  protected function setPhoto(Node $node, $photo_data, $id, $name) {
    if (empty($photo_data)) {
      return;
    }

    try {
      $photo_binary = base64_decode($photo_data);
      if ($photo_binary === FALSE) {
        $this->loggerFactory->get('faculty_sync')->warning("Failed to decode photo for ID @id", ['@id' => $id]);
        return;
      }

      $filename = 'profile_' . $id . '.jpg';
      $directory = 'public://profile_photos';
      $file_path = $directory . '/' . $filename;

      // Prepare directory
      $this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

      // Save file
      $result = file_put_contents($this->fileSystem->realpath($directory) . '/' . $filename, $photo_binary);
      if ($result === FALSE) {
        $this->loggerFactory->get('faculty_sync')->error("Failed to save photo file for ID @id", ['@id' => $id]);
        return;
      }

      // Create file entity
      $file = File::create(['uri' => $file_path]);
      $file->setPermanent();
      $file->save();

      // Set on node
      $node->set('field_api_photo', [
        'target_id' => $file->id(),
        'alt' => $name,
        'title' => 'Photo of ' . $name,
      ]);

    } catch (\Exception $e) {
      $this->loggerFactory->get('faculty_sync')->error("Exception while saving photo for ID @id: @error", [
        '@id' => $id,
        '@error' => $e->getMessage()
      ]);
    }
  }

}
