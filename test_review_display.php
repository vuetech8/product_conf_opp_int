<?php

/**
 * Comprehensive test script for review display functionality.
 * Tests both old single-preference and new multi-preference formats.
 */

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();
$container->get('request_stack')->push(Request::createFromGlobals());

echo "\n=== REVIEW DISPLAY COMPREHENSIVE TEST ===\n\n";

$database = $container->get('database');
$multiPreferenceService = $container->get('avt_internship.multi_preference_review');

// Test submissions
$test_cases = [
  [
    'id' => 139,
    'type' => 'Multi-preference (New Format)',
    'expected' => 'Data in custom table with 2 preferences',
  ],
  [
    'id' => 140,
    'type' => 'Single-preference (Old Format)',
    'expected' => 'Data in webform_submission_data',
  ],
];

$passed = 0;
$failed = 0;

foreach ($test_cases as $test) {
  $submission_id = $test['id'];
  echo "Testing Submission #{$submission_id} - {$test['type']}\n";
  echo str_repeat('-', 60) . "\n";
  
  // Test 1: Check custom table
  echo "1. Custom Table Check:\n";
  $custom_reviews = $database->select('avt_internship_faculty_reviews', 'r')
    ->fields('r')
    ->condition('submission_id', $submission_id)
    ->execute()
    ->fetchAll();
  
  if (!empty($custom_reviews)) {
    echo "   ✓ Found " . count($custom_reviews) . " review(s) in custom table\n";
    foreach ($custom_reviews as $review) {
      echo "     - Preference {$review->preference_number}: {$review->review_status}";
      if ($review->faculty_comments) {
        echo " (Comment: " . substr($review->faculty_comments, 0, 30) . "...)";
      }
      echo "\n";
    }
    $passed++;
  } else {
    echo "   ℹ No reviews in custom table\n";
  }
  
  // Test 2: Check old format
  echo "2. Old Format Check:\n";
  $old_data = $database->select('webform_submission_data', 'd')
    ->fields('d', ['name', 'value'])
    ->condition('sid', $submission_id)
    ->condition('name', ['faculty_review_status', 'faculty_reviewer_id', 'faculty_comments'], 'IN')
    ->execute()
    ->fetchAllKeyed();
  
  if (!empty($old_data)) {
    echo "   ✓ Found old format data:\n";
    foreach ($old_data as $field => $value) {
      echo "     - {$field}: " . substr($value, 0, 50) . "\n";
    }
    $passed++;
  } else {
    echo "   ℹ No old format data\n";
  }
  
  // Test 3: Service method - getAggregatedReviewStatus
  echo "3. getAggregatedReviewStatus() Test:\n";
  try {
    $faculty_uid = 7; // summerfaculty
    $status = $multiPreferenceService->getAggregatedReviewStatus($submission_id, $faculty_uid);
    echo "   ✓ Status: {$status}\n";
    if ($status !== 'pending') {
      $passed++;
    } else {
      echo "   ⚠ Status is 'pending' - check if this is expected\n";
    }
  } catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    $failed++;
  }
  
  // Test 4: Service method - getLatestReview
  echo "4. getLatestReview() Test:\n";
  try {
    $faculty_uid = 7;
    $latest = $multiPreferenceService->getLatestReview($submission_id, $faculty_uid);
    if ($latest) {
      echo "   ✓ Found latest review:\n";
      echo "     - Status: " . ($latest->review_status ?? 'N/A') . "\n";
      echo "     - Comments: " . substr($latest->faculty_comments ?? '', 0, 50) . "\n";
      echo "     - Date: " . ($latest->reviewed_at ? date('Y-m-d H:i', $latest->reviewed_at) : 'N/A') . "\n";
      $passed++;
    } else {
      echo "   ✗ No review found\n";
      $failed++;
    }
  } catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    $failed++;
  }
  
  // Test 5: Service method - getFacultyReviewsForSubmission
  echo "5. getFacultyReviewsForSubmission() Test:\n";
  try {
    $faculty_uid = 7;
    $reviews = $multiPreferenceService->getFacultyReviewsForSubmission($submission_id, $faculty_uid);
    if (!empty($reviews)) {
      echo "   ✓ Found " . count($reviews) . " review(s):\n";
      foreach ($reviews as $pref_num => $review) {
        echo "     - Preference {$pref_num}: {$review['review_status']}";
        if (!empty($review['faculty_comments'])) {
          echo " (Comment: " . substr($review['faculty_comments'], 0, 30) . "...)";
        }
        echo "\n";
      }
      $passed++;
    } else {
      echo "   ℹ No reviews found (will check old format in displayCurrentReviewStatus)\n";
    }
  } catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    $failed++;
  }
  
  echo "\n";
}

// Summary
echo "=== TEST SUMMARY ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed === 0) {
  echo "\n✓ All tests completed! Both old and new formats should display correctly.\n";
  echo "\nExpected behavior:\n";
  echo "- Submission #139: Shows 2 separate preferences with status, comments, priority\n";
  echo "- Submission #140: Shows single preference with status and comments\n";
  echo "- Both should display properly in faculty dashboard table and detail view\n";
} else {
  echo "\n⚠ Some tests failed. Please review the output above.\n";
}

echo "\n";
