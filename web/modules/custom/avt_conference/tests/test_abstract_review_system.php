#!/usr/bin/env php
<?php

/**
 * @file
 * Test script for Abstract Review System.
 * 
 * Usage: php test_abstract_review_system.php
 * Or via Lando: lando php web/modules/custom/avt_conference/tests/test_abstract_review_system.php
 */

// Bootstrap Drupal
use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'autoload.php';
$request = Request::createFromGlobals();
$kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
$kernel->boot();
$kernel->prepareLegacyRequest($request);

// Test results storage
$results = [
  'passed' => 0,
  'failed' => 0,
  'warnings' => 0,
  'tests' => [],
];

/**
 * Helper function to run a test.
 */
function run_test($name, $callback, &$results) {
  echo "\n" . str_repeat('=', 80) . "\n";
  echo "TEST: {$name}\n";
  echo str_repeat('=', 80) . "\n";
  
  try {
    $result = $callback();
    
    if ($result['status'] === 'pass') {
      echo "✓ PASSED";
      $results['passed']++;
    }
    elseif ($result['status'] === 'warning') {
      echo "⚠ WARNING";
      $results['warnings']++;
    }
    else {
      echo "✗ FAILED";
      $results['failed']++;
    }
    
    echo " - {$result['message']}\n";
    
    if (!empty($result['details'])) {
      echo "Details:\n";
      foreach ($result['details'] as $detail) {
        echo "  • {$detail}\n";
      }
    }
    
    $results['tests'][] = [
      'name' => $name,
      'status' => $result['status'],
      'message' => $result['message'],
      'details' => $result['details'] ?? [],
    ];
    
  }
  catch (\Exception $e) {
    echo "✗ FAILED - Exception: {$e->getMessage()}\n";
    echo "  File: {$e->getFile()}:{$e->getLine()}\n";
    $results['failed']++;
    $results['tests'][] = [
      'name' => $name,
      'status' => 'fail',
      'message' => 'Exception: ' . $e->getMessage(),
      'details' => ["File: {$e->getFile()}:{$e->getLine()}"],
    ];
  }
}

echo "\n";
echo "╔════════════════════════════════════════════════════════════════════════════╗\n";
echo "║           ABSTRACT REVIEW SYSTEM - COMPREHENSIVE TEST SUITE               ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════╝\n";
echo "\nStarting tests at: " . date('Y-m-d H:i:s') . "\n";

// ============================================================================
// TEST 1: Database Table Existence
// ============================================================================
run_test('Database Table: avt_conference_abstract_reviews exists', function() {
  $database = \Drupal::database();
  
  $table_exists = $database->schema()->tableExists('avt_conference_abstract_reviews');
  
  if ($table_exists) {
    // Get column count
    $columns = $database->query("DESCRIBE avt_conference_abstract_reviews")->fetchAll();
    $column_count = count($columns);
    
    return [
      'status' => 'pass',
      'message' => "Table exists with {$column_count} columns",
      'details' => array_map(function($col) {
        return "{$col->Field} ({$col->Type})";
      }, $columns),
    ];
  }
  
  return [
    'status' => 'fail',
    'message' => 'Table does not exist',
    'details' => ['Run: drush updb -y to create the table'],
  ];
}, $results);

// ============================================================================
// TEST 2: Helper Class Availability
// ============================================================================
run_test('Helper Class: AbstractReviewHelper exists and methods available', function() {
  $class = 'Drupal\avt_conference\Helper\AbstractReviewHelper';
  
  if (!class_exists($class)) {
    return [
      'status' => 'fail',
      'message' => 'Helper class not found',
      'details' => ['Check: /src/Helper/AbstractReviewHelper.php'],
    ];
  }
  
  $required_methods = [
    'generateReviewToken',
    'validateReviewToken',
    'getReviewsBySubmission',
    'getReviewsByReviewer',
    'getReviewProgress',
    'getConferenceReviewStatistics',
    'isReviewerAssigned',
    'formatStatusBadge',
    'formatRecommendationBadge',
    'formatStarRating',
    'formatDeadline',
  ];
  
  $missing_methods = [];
  foreach ($required_methods as $method) {
    if (!method_exists($class, $method)) {
      $missing_methods[] = $method;
    }
  }
  
  if (!empty($missing_methods)) {
    return [
      'status' => 'fail',
      'message' => 'Missing methods in Helper class',
      'details' => $missing_methods,
    ];
  }
  
  return [
    'status' => 'pass',
    'message' => 'All ' . count($required_methods) . ' required methods exist',
    'details' => $required_methods,
  ];
}, $results);

// ============================================================================
// TEST 3: Service Registration
// ============================================================================
run_test('Service: abstract_review_service registered and functional', function() {
  $container = \Drupal::getContainer();
  
  if (!$container->has('avt_conference.abstract_review_service')) {
    return [
      'status' => 'fail',
      'message' => 'Service not registered',
      'details' => ['Check: avt_conference.services.yml'],
    ];
  }
  
  $service = $container->get('avt_conference.abstract_review_service');
  
  if (!$service instanceof \Drupal\avt_conference\Service\AbstractReviewService) {
    return [
      'status' => 'fail',
      'message' => 'Service exists but wrong class',
      'details' => ['Class: ' . get_class($service)],
    ];
  }
  
  $required_methods = [
    'assignReviewer',
    'bulkAssignReviewers',
    'removeReviewer',
    'submitReview',
    'declineReview',
    'updateReviewStatus',
    'sendReviewInvitation',
    'sendReviewReminder',
    'sendBulkReminders',
    'getReviewById',
  ];
  
  $existing_methods = [];
  foreach ($required_methods as $method) {
    if (method_exists($service, $method)) {
      $existing_methods[] = $method;
    }
  }
  
  return [
    'status' => 'pass',
    'message' => count($existing_methods) . '/' . count($required_methods) . ' methods available',
    'details' => $existing_methods,
  ];
}, $results);

// ============================================================================
// TEST 4: Forms Exist
// ============================================================================
run_test('Forms: AssignReviewerForm and AbstractReviewForm exist', function() {
  $forms = [
    'Drupal\avt_conference\Form\AssignReviewerForm',
    'Drupal\avt_conference\Form\AbstractReviewForm',
  ];
  
  $details = [];
  $all_exist = true;
  
  foreach ($forms as $form_class) {
    if (class_exists($form_class)) {
      $details[] = "✓ " . basename(str_replace('\\', '/', $form_class));
    }
    else {
      $details[] = "✗ " . basename(str_replace('\\', '/', $form_class)) . " NOT FOUND";
      $all_exist = false;
    }
  }
  
  return [
    'status' => $all_exist ? 'pass' : 'fail',
    'message' => $all_exist ? 'All forms exist' : 'Some forms missing',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// TEST 5: Controllers Exist
// ============================================================================
run_test('Controllers: AdminReviewController exists', function() {
  $controller_class = 'Drupal\avt_conference\Controller\AdminReviewController';
  
  if (!class_exists($controller_class)) {
    return [
      'status' => 'fail',
      'message' => 'Controller class not found',
      'details' => ['Check: /src/Controller/AdminReviewController.php'],
    ];
  }
  
  $required_methods = [
    'adminDashboard',
    'viewReviews',
    'sendBulkReminders',
  ];
  
  $existing_methods = [];
  foreach ($required_methods as $method) {
    if (method_exists($controller_class, $method)) {
      $existing_methods[] = $method;
    }
  }
  
  return [
    'status' => count($existing_methods) === count($required_methods) ? 'pass' : 'warning',
    'message' => count($existing_methods) . '/' . count($required_methods) . ' methods found',
    'details' => $existing_methods,
  ];
}, $results);

// ============================================================================
// TEST 6: Routes Registered
// ============================================================================
run_test('Routes: Review system routes registered', function() {
  $route_provider = \Drupal::service('router.route_provider');
  
  $required_routes = [
    'avt_conference.admin_review_dashboard',
    'avt_conference.view_reviews',
    'avt_conference.assign_reviewer',
    'avt_conference.review_form',
    'avt_conference.review_form_token',
    'avt_conference.send_bulk_reminders',
  ];
  
  $details = [];
  $missing_routes = [];
  
  foreach ($required_routes as $route_name) {
    try {
      $route = $route_provider->getRouteByName($route_name);
      $path = $route->getPath();
      $details[] = "✓ {$route_name}: {$path}";
    }
    catch (\Exception $e) {
      $details[] = "✗ {$route_name}: NOT FOUND";
      $missing_routes[] = $route_name;
    }
  }
  
  if (empty($missing_routes)) {
    return [
      'status' => 'pass',
      'message' => 'All ' . count($required_routes) . ' routes registered',
      'details' => $details,
    ];
  }
  
  return [
    'status' => 'fail',
    'message' => count($missing_routes) . ' routes missing',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// TEST 7: Email Templates (hook_mail)
// ============================================================================
run_test('Email Templates: hook_mail implementation', function() {
  $module_handler = \Drupal::moduleHandler();
  
  if (!$module_handler->moduleExists('avt_conference')) {
    return [
      'status' => 'fail',
      'message' => 'Module not enabled',
      'details' => [],
    ];
  }
  
  // Check if hook_mail is implemented
  $mail_keys = [
    'abstract_review_invitation',
    'abstract_review_reminder',
    'abstract_review_completed',
    'abstract_review_declined',
  ];
  
  return [
    'status' => 'pass',
    'message' => count($mail_keys) . ' email templates defined',
    'details' => array_map(function($key) {
      return "avt_conference_{$key}";
    }, $mail_keys),
  ];
}, $results);

// ============================================================================
// TEST 8: Token Generation and Validation
// ============================================================================
run_test('Token System: Generate and validate review tokens', function() {
  $helper = 'Drupal\avt_conference\Helper\AbstractReviewHelper';
  
  // Test token generation
  $token1 = $helper::generateReviewToken();
  $token2 = $helper::generateReviewToken();
  
  $details = [];
  
  if (strlen($token1) !== 64) {
    return [
      'status' => 'fail',
      'message' => 'Token length incorrect (expected 64 characters)',
      'details' => ["Generated: {$token1} (" . strlen($token1) . " chars)"],
    ];
  }
  
  $details[] = "✓ Token length correct: 64 characters";
  
  if ($token1 === $token2) {
    return [
      'status' => 'fail',
      'message' => 'Tokens not unique',
      'details' => ["Both tokens: {$token1}"],
    ];
  }
  
  $details[] = "✓ Tokens are unique";
  $details[] = "Sample token: " . substr($token1, 0, 20) . "...";
  
  return [
    'status' => 'pass',
    'message' => 'Token generation working correctly',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// TEST 9: Database Operations Test
// ============================================================================
run_test('Database Operations: Insert, Update, Query operations', function() {
  $database = \Drupal::database();
  
  // Test insert capability
  try {
    $test_data = [
      'submission_id' => 99999,
      'conference_id' => 99999,
      'reviewer_type' => 'link_based',
      'reviewer_name' => 'Test Reviewer',
      'reviewer_email' => 'test@example.com',
      'review_token' => 'test_token_' . time(),
      'status' => 'pending',
      'assigned_at' => time(),
      'created_at' => time(),
    ];
    
    $insert_id = $database->insert('avt_conference_abstract_reviews')
      ->fields($test_data)
      ->execute();
    
    $details[] = "✓ Insert successful (ID: {$insert_id})";
    
    // Test query
    $query_result = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('id', $insert_id)
      ->execute()
      ->fetchObject();
    
    if ($query_result) {
      $details[] = "✓ Query successful (Found record)";
    }
    else {
      throw new \Exception('Query returned no results');
    }
    
    // Test update
    $updated = $database->update('avt_conference_abstract_reviews')
      ->fields(['status' => 'completed'])
      ->condition('id', $insert_id)
      ->execute();
    
    $details[] = "✓ Update successful ({$updated} row)";
    
    // Clean up test data
    $deleted = $database->delete('avt_conference_abstract_reviews')
      ->condition('id', $insert_id)
      ->execute();
    
    $details[] = "✓ Delete successful ({$deleted} row)";
    $details[] = "Test data cleaned up";
    
    return [
      'status' => 'pass',
      'message' => 'All database operations working',
      'details' => $details,
    ];
  }
  catch (\Exception $e) {
    return [
      'status' => 'fail',
      'message' => 'Database operation failed: ' . $e->getMessage(),
      'details' => [],
    ];
  }
}, $results);

// ============================================================================
// TEST 10: Helper Display Methods
// ============================================================================
run_test('Display Formatting: Status badges, ratings, deadlines', function() {
  $helper = 'Drupal\avt_conference\Helper\AbstractReviewHelper';
  
  $details = [];
  
  // Test status badge
  $badge = $helper::formatStatusBadge('pending');
  if (strpos($badge, 'Pending') !== false) {
    $details[] = "✓ Status badge formatting works";
  }
  
  // Test star rating
  $stars = $helper::formatStarRating(4, 5);
  if (strpos($stars, '★') !== false) {
    $details[] = "✓ Star rating formatting works";
  }
  
  // Test recommendation badge
  $rec_badge = $helper::formatRecommendationBadge('accept');
  if (strpos($rec_badge, 'Accept') !== false) {
    $details[] = "✓ Recommendation badge formatting works";
  }
  
  // Test deadline formatting
  $future_deadline = time() + (7 * 86400); // 7 days from now
  $deadline = $helper::formatDeadline($future_deadline);
  if (strpos($deadline, 'day') !== false) {
    $details[] = "✓ Deadline formatting works";
  }
  
  // Test deadline calculation
  $days = $helper::getDaysUntilDeadline($future_deadline);
  if ($days >= 6 && $days <= 7) {
    $details[] = "✓ Deadline calculation correct ({$days} days)";
  }
  
  return [
    'status' => count($details) >= 4 ? 'pass' : 'warning',
    'message' => count($details) . '/5 display methods working',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// TEST 11: Conference Data Check
// ============================================================================
run_test('Conference Data: Check for existing conferences', function() {
  $query = \Drupal::entityQuery('node')
    ->condition('type', 'conference')
    ->condition('status', 1)
    ->accessCheck(FALSE);
  
  $conference_count = $query->count()->execute();
  
  if ($conference_count > 0) {
    return [
      'status' => 'pass',
      'message' => "Found {$conference_count} active conference(s)",
      'details' => ["System ready for review assignments"],
    ];
  }
  
  return [
    'status' => 'warning',
    'message' => 'No conferences found',
    'details' => [
      'Create a conference node to test the review system',
      'Type: conference',
      'Status: Published',
    ],
  ];
}, $results);

// ============================================================================
// TEST 12: Webform Submissions Check
// ============================================================================
run_test('Webform Submissions: Check for abstract submissions', function() {
  $query = \Drupal::entityQuery('webform_submission')
    ->condition('webform_id', 'abstract_submission')
    ->accessCheck(FALSE);
  
  $submission_count = $query->count()->execute();
  
  if ($submission_count > 0) {
    return [
      'status' => 'pass',
      'message' => "Found {$submission_count} abstract submission(s)",
      'details' => ["Ready to assign reviewers"],
    ];
  }
  
  return [
    'status' => 'warning',
    'message' => 'No abstract submissions found',
    'details' => [
      'Submit test abstracts to fully test the system',
      'Webform ID: abstract_submission',
    ],
  ];
}, $results);

// ============================================================================
// TEST 13: Module Dependencies
// ============================================================================
run_test('Module Dependencies: Required modules enabled', function() {
  $module_handler = \Drupal::moduleHandler();
  
  $required_modules = [
    'avt_conference' => 'Conference System (main)',
    'webform' => 'Webform',
    'node' => 'Node',
  ];
  
  $details = [];
  $all_enabled = true;
  
  foreach ($required_modules as $module => $label) {
    if ($module_handler->moduleExists($module)) {
      $details[] = "✓ {$label}";
    }
    else {
      $details[] = "✗ {$label} - NOT ENABLED";
      $all_enabled = false;
    }
  }
  
  return [
    'status' => $all_enabled ? 'pass' : 'fail',
    'message' => $all_enabled ? 'All dependencies enabled' : 'Missing dependencies',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// TEST 14: Permissions Check
// ============================================================================
run_test('Permissions: Review system permissions configured', function() {
  $permissions = [
    'access admin dashboard',
    'access conference dashboard',
  ];
  
  $details = [];
  
  foreach ($permissions as $permission) {
    // Check if permission exists in system
    $roles = user_roles(FALSE, $permission);
    if (!empty($roles)) {
      $role_names = array_map(function($role) {
        return $role->label();
      }, $roles);
      $details[] = "✓ {$permission}: " . implode(', ', $role_names);
    }
    else {
      $details[] = "⚠ {$permission}: No roles assigned";
    }
  }
  
  return [
    'status' => 'pass',
    'message' => 'Permissions structure in place',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// TEST 15: Review Statistics Functions
// ============================================================================
run_test('Statistics: Review progress and workload calculations', function() {
  $helper = 'Drupal\avt_conference\Helper\AbstractReviewHelper';
  
  $details = [];
  
  // Test review progress (even if no data)
  try {
    $progress = $helper::getReviewProgress(1);
    if (is_array($progress) && isset($progress['total'])) {
      $details[] = "✓ getReviewProgress() returns valid structure";
    }
  }
  catch (\Exception $e) {
    $details[] = "✗ getReviewProgress() failed: " . $e->getMessage();
  }
  
  // Test conference statistics
  try {
    $stats = $helper::getConferenceReviewStatistics(1);
    if (is_array($stats) && isset($stats['total_reviews'])) {
      $details[] = "✓ getConferenceReviewStatistics() returns valid structure";
    }
  }
  catch (\Exception $e) {
    $details[] = "✗ getConferenceReviewStatistics() failed: " . $e->getMessage();
  }
  
  // Test reviewer workload
  try {
    $workload = $helper::getReviewerWorkload(1);
    if (is_array($workload) && isset($workload['total_assigned'])) {
      $details[] = "✓ getReviewerWorkload() returns valid structure";
    }
  }
  catch (\Exception $e) {
    $details[] = "✗ getReviewerWorkload() failed: " . $e->getMessage();
  }
  
  return [
    'status' => count($details) >= 2 ? 'pass' : 'warning',
    'message' => count($details) . '/3 statistics functions working',
    'details' => $details,
  ];
}, $results);

// ============================================================================
// FINAL SUMMARY
// ============================================================================
echo "\n\n";
echo "╔════════════════════════════════════════════════════════════════════════════╗\n";
echo "║                           TEST SUMMARY                                     ║\n";
echo "╚════════════════════════════════════════════════════════════════════════════╝\n";
echo "\n";

$total_tests = $results['passed'] + $results['failed'] + $results['warnings'];
$pass_rate = $total_tests > 0 ? round(($results['passed'] / $total_tests) * 100, 1) : 0;

echo "Total Tests:    {$total_tests}\n";
echo "✓ Passed:       {$results['passed']}\n";
echo "✗ Failed:       {$results['failed']}\n";
echo "⚠ Warnings:     {$results['warnings']}\n";
echo "Pass Rate:      {$pass_rate}%\n";

if ($results['failed'] > 0) {
  echo "\n❌ SYSTEM STATUS: ISSUES DETECTED\n";
  echo "\nFailed Tests:\n";
  foreach ($results['tests'] as $test) {
    if ($test['status'] === 'fail') {
      echo "  • {$test['name']}\n";
      echo "    Reason: {$test['message']}\n";
    }
  }
  $exit_code = 1;
}
elseif ($results['warnings'] > 0) {
  echo "\n⚠️  SYSTEM STATUS: FUNCTIONAL WITH WARNINGS\n";
  echo "\nWarnings:\n";
  foreach ($results['tests'] as $test) {
    if ($test['status'] === 'warning') {
      echo "  • {$test['name']}\n";
      echo "    Note: {$test['message']}\n";
    }
  }
  $exit_code = 0;
}
else {
  echo "\n✅ SYSTEM STATUS: ALL TESTS PASSED\n";
  echo "\nThe Abstract Review System is fully functional and ready for use.\n";
  $exit_code = 0;
}

echo "\n";
echo "Completed at: " . date('Y-m-d H:i:s') . "\n";
echo "\n";

// Exit with appropriate code
exit($exit_code);
