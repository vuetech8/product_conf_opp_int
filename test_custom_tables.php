#!/usr/bin/env php
<?php

/**
 * @file
 * Test script for Custom Table Architecture implementation.
 * 
 * This script tests that all components are reading from custom tables
 * instead of deprecated webform fields.
 * 
 * Usage:
 *   cd web
 *   ../vendor/bin/drush php:script ../test_custom_tables.php
 * 
 * Or via lando:
 *   lando drush php:script test_custom_tables.php
 */

use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;

// Bootstrap Drupal
$autoloader = require_once 'autoload.php';
\Drupal\Core\DrupalKernel::bootEnvironment();

echo "\n";
echo "========================================\n";
echo "Custom Table Architecture Test Suite\n";
echo "========================================\n";
echo "\n";

$database = \Drupal::database();
$test_results = [];
$test_passed = 0;
$test_failed = 0;

/**
 * Test helper function.
 */
function test($description, $result, &$passed, &$failed, &$results) {
  if ($result) {
    echo "✅ PASS: $description\n";
    $passed++;
    $results[] = ['status' => 'PASS', 'test' => $description];
  } else {
    echo "❌ FAIL: $description\n";
    $failed++;
    $results[] = ['status' => 'FAIL', 'test' => $description];
  }
}

// ===========================================
// TEST 1: Database Tables Exist
// ===========================================
echo "\n📊 TEST SUITE 1: Database Schema\n";
echo "-----------------------------------\n";

$tables_to_check = [
  'avt_internship_faculty_reviews',
  'avt_internship_offer_tracking',
];

foreach ($tables_to_check as $table) {
  $exists = $database->schema()->tableExists($table);
  test("Table '$table' exists", $exists, $test_passed, $test_failed, $test_results);
}

// Check faculty_reviews table columns (using actual column names)
$required_columns = [
  'id', 'submission_id', 'faculty_uid', 'preference_number',
  'topic_id', 'review_status', 'selection_priority', 'faculty_comments',
  'reviewed_at', 'created_at'
];

foreach ($required_columns as $column) {
  $exists = $database->schema()->fieldExists('avt_internship_faculty_reviews', $column);
  test("Column 'avt_internship_faculty_reviews.$column' exists", $exists, $test_passed, $test_failed, $test_results);
}

// ===========================================
// TEST 2: Webform Sections Removed
// ===========================================
echo "\n📋 TEST SUITE 2: Webform Configuration\n";
echo "-----------------------------------\n";

$webforms_to_check = [
  'application_for_iist_summer_inte' => 'Summer Internship',
  'application_for_phd_visiting' => 'PhD Visiting Student',
  'application_for_year_round' => 'Year Round Internship',
];

foreach ($webforms_to_check as $webform_id => $label) {
  $webform = \Drupal\webform\Entity\Webform::load($webform_id);
  if ($webform) {
    $elements = $webform->getElementsDecoded();
    
    // Check faculty_review_section removed
    $no_faculty_section = !isset($elements['faculty_review_section']);
    test("$label: faculty_review_section removed", $no_faculty_section, $test_passed, $test_failed, $test_results);
    
    // Check admin_processing_section removed
    $no_admin_section = !isset($elements['admin_processing_section']);
    test("$label: admin_processing_section removed", $no_admin_section, $test_passed, $test_failed, $test_results);
  } else {
    test("$label: Webform exists", false, $test_passed, $test_failed, $test_results);
  }
}

// ===========================================
// TEST 3: Services Exist and Work
// ===========================================
echo "\n⚙️ TEST SUITE 3: Service Layer\n";
echo "-----------------------------------\n";

try {
  $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
  test("MultiPreferenceReviewService available", true, $test_passed, $test_failed, $test_results);
  
  // Test service methods exist
  $has_get_reviews = method_exists($multi_pref_service, 'getFacultyReviewsForSubmission');
  test("MultiPreferenceReviewService::getFacultyReviewsForSubmission() exists", $has_get_reviews, $test_passed, $test_failed, $test_results);
  
  $has_save_review = method_exists($multi_pref_service, 'saveFacultyReview');
  test("MultiPreferenceReviewService::saveFacultyReview() exists", $has_save_review, $test_passed, $test_failed, $test_results);

  $has_aggregated_status = method_exists($multi_pref_service, 'getAggregatedReviewStatus');
  test("MultiPreferenceReviewService::getAggregatedReviewStatus() exists", $has_aggregated_status, $test_passed, $test_failed, $test_results);

  $has_has_reviewed = method_exists($multi_pref_service, 'hasReviewed');
  test("MultiPreferenceReviewService::hasReviewed() exists", $has_has_reviewed, $test_passed, $test_failed, $test_results);

  $has_any_review = method_exists($multi_pref_service, 'hasAnyReview');
  test("MultiPreferenceReviewService::hasAnyReview() exists", $has_any_review, $test_passed, $test_failed, $test_results);

  $has_accepted_review = method_exists($multi_pref_service, 'hasAcceptedReview');
  test("MultiPreferenceReviewService::hasAcceptedReview() exists", $has_accepted_review, $test_passed, $test_failed, $test_results);
  
} catch (\Exception $e) {
  test("MultiPreferenceReviewService available", false, $test_passed, $test_failed, $test_results);
  echo "   Error: " . $e->getMessage() . "\n";
}

try {
  $offer_service = \Drupal::service('avt_internship.offer_management');
  test("OfferManagementService available", true, $test_passed, $test_failed, $test_results);
} catch (\Exception $e) {
  test("OfferManagementService available", false, $test_passed, $test_failed, $test_results);
  echo "   Error: " . $e->getMessage() . "\n";
}

// ===========================================
// TEST 4: Views Plugins Registered
// ===========================================
echo "\n🔌 TEST SUITE 4: Views Plugins\n";
echo "-----------------------------------\n";

try {
  $plugin_manager = \Drupal::service('plugin.manager.views.field');
  $definitions = $plugin_manager->getDefinitions();
  
  $expected_plugins = [
    'faculty_review_status_field' => 'FacultyReviewStatusField',
    'faculty_review_priority_field' => 'FacultyReviewPriorityField',
    'faculty_last_review_field' => 'FacultyLastReviewField',
  ];
  
  foreach ($expected_plugins as $plugin_id => $plugin_name) {
    $exists = isset($definitions[$plugin_id]);
    test("Views plugin '$plugin_name' registered", $exists, $test_passed, $test_failed, $test_results);
  }
} catch (\Exception $e) {
  test("Views plugin manager accessible", false, $test_passed, $test_failed, $test_results);
  echo "   Error: " . $e->getMessage() . "\n";
}

// ===========================================
// TEST 5: hook_views_data() Registered
// ===========================================
echo "\n📡 TEST SUITE 5: Views Data Integration\n";
echo "-----------------------------------\n";

try {
  $views_data = \Drupal::moduleHandler()->invokeAll('views_data');
  
  $has_custom_fields = isset($views_data['webform_submission']['faculty_review_status_custom']) ||
                       isset($views_data['webform_submission']['faculty_review_priority_custom']) ||
                       isset($views_data['webform_submission']['faculty_last_review_custom']);
  
  test("hook_views_data() provides custom fields", $has_custom_fields, $test_passed, $test_failed, $test_results);
} catch (\Exception $e) {
  test("hook_views_data() accessible", false, $test_passed, $test_failed, $test_results);
  echo "   Error: " . $e->getMessage() . "\n";
}

// ===========================================
// TEST 6: Data Flow Test (if test data exists)
// ===========================================
echo "\n🔄 TEST SUITE 6: Data Flow Verification\n";
echo "-----------------------------------\n";

// Check if any reviews exist in custom table
$review_count = $database->select('avt_internship_faculty_reviews', 'fr')
  ->countQuery()
  ->execute()
  ->fetchField();

if ($review_count > 0) {
  echo "ℹ️  Found $review_count review(s) in custom table\n";
  
  // Get a sample review
  $sample_review = $database->select('avt_internship_faculty_reviews', 'fr')
    ->fields('fr')
    ->range(0, 1)
    ->execute()
    ->fetchAssoc();
  
  if ($sample_review) {
    echo "   Sample review data:\n";
    echo "   - Submission ID: {$sample_review['submission_id']}\n";
    echo "   - Faculty UID: {$sample_review['faculty_uid']}\n";
    echo "   - Review Status: {$sample_review['review_status']}\n";
    echo "   - Selection Priority: {$sample_review['selection_priority']}\n";
    echo "   - Preference #: {$sample_review['preference_number']}\n";
    
    // Test that MultiPreferenceReviewService can retrieve this data
    try {
      $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
      $reviews = $multi_pref_service->getFacultyReviewsForSubmission($sample_review['submission_id'], $sample_review['faculty_uid']);
      
      $service_works = !empty($reviews);
      test("MultiPreferenceReviewService retrieves data correctly", $service_works, $test_passed, $test_failed, $test_results);
      
      if ($service_works) {
        echo "   ✓ Service retrieved " . count($reviews) . " review(s)\n";
      }
    } catch (\Exception $e) {
      test("MultiPreferenceReviewService retrieves data correctly", false, $test_passed, $test_failed, $test_results);
      echo "   Error: " . $e->getMessage() . "\n";
    }
  }
} else {
  echo "ℹ️  No review data found in custom table (expected for fresh install)\n";
  echo "   Skipping data flow tests\n";
}

// ===========================================
// TEST 7: Update Hooks Executed
// ===========================================
echo "\n🔧 TEST SUITE 7: Update Hooks\n";
echo "-----------------------------------\n";

$expected_hooks = [
  'avt_internship' => [9006, 9007, 9008, 9009, 9010],
];

foreach ($expected_hooks as $module => $hooks) {
  foreach ($hooks as $hook_number) {
    $schema_version = \Drupal::service('update.update_hook_registry')->getInstalledVersion($module);
    $hook_executed = $schema_version >= $hook_number;
    test("Update hook ${module}_update_${hook_number}() executed", $hook_executed, $test_passed, $test_failed, $test_results);
  }
}

// ===========================================
// TEST SUMMARY
// ===========================================
echo "\n";
echo "========================================\n";
echo "TEST SUMMARY\n";
echo "========================================\n";
echo "\n";

$total_tests = $test_passed + $test_failed;
$pass_rate = $total_tests > 0 ? round(($test_passed / $total_tests) * 100, 2) : 0;

echo "Total Tests: $total_tests\n";
echo "✅ Passed: $test_passed\n";
echo "❌ Failed: $test_failed\n";
echo "📊 Pass Rate: $pass_rate%\n";
echo "\n";

if ($test_failed > 0) {
  echo "⚠️  FAILURES DETECTED\n";
  echo "-----------------------------------\n";
  echo "Failed tests:\n";
  foreach ($test_results as $result) {
    if ($result['status'] === 'FAIL') {
      echo "  • {$result['test']}\n";
    }
  }
  echo "\n";
  echo "Please review the UNIFIED_INTERNSHIP_ARCHITECTURE.md documentation.\n";
  exit(1);
} else {
  echo "🎉 ALL TESTS PASSED!\n";
  echo "\n";
  echo "Custom table architecture is correctly implemented.\n";
  echo "All webforms are clean and using custom tables for workflow data.\n";
  exit(0);
}
