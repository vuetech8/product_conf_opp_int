<?php

/**
 * Test script for canFacultyReview and canDeanSAReview functions
 * 
 * Usage: lando drush scr test_review_functions.php
 */

echo "=== Testing Review Permission Functions ===\n\n";

// Test submission ID
$submission_id = 139;

// Load submission
$submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
if (!$submission) {
  echo "❌ Submission $submission_id not found\n";
  exit;
}

$data = $submission->getData();
echo "✓ Loaded submission #$submission_id\n";
echo "  Internship Type: " . ($data['internship_type'] ?? 'not set') . "\n";
echo "  Preferences: " . 
  ($data['first_preference'] ?? '-') . ", " . 
  ($data['second_preference'] ?? '-') . ", " . 
  ($data['third_preference'] ?? '-') . "\n\n";

// Test faculty UIDs
$faculty_uids = [7, 9]; // summerfaculty and phdfaculty

echo "--- Testing canFacultyReview() ---\n\n";

foreach ($faculty_uids as $faculty_uid) {
  $user = \Drupal\user\Entity\User::load($faculty_uid);
  $faculty_name = $user ? $user->getDisplayName() : "Unknown (uid $faculty_uid)";
  
  echo "Faculty: $faculty_name (uid: $faculty_uid)\n";
  
  // Get FacultyDashboardController instance
  $controller = \Drupal::service('class_resolver')->getInstanceFromDefinition(\Drupal\avt_internship\Controller\FacultyDashboardController::class);
  
  // Use reflection to call protected method
  $reflection = new \ReflectionClass($controller);
  $method = $reflection->getMethod('canFacultyReview');
  $method->setAccessible(TRUE);
  
  $result = $method->invoke($controller, $submission_id, $faculty_uid, $data);
  
  echo "  Can Review: " . ($result['can_review'] ? '✅ YES' : '❌ NO') . "\n";
  echo "  All Preferences Reviewed: " . ($result['all_preferences_reviewed'] ? '✅ YES' : '⏳ NO') . "\n";
  echo "  Faculty's Preferences: " . (empty($result['faculty_preferences']) ? 'None' : implode(', ', $result['faculty_preferences'])) . "\n";
  echo "  Reviewed Topics: " . (empty($result['reviewed_topics']) ? 'None' : implode(', ', $result['reviewed_topics'])) . "\n";
  echo "  Pending Topics: " . (empty($result['pending_topics']) ? 'None' : implode(', ', $result['pending_topics'])) . "\n";
  echo "\n";
}

echo "--- Testing canDeanSAReview() ---\n\n";

// Use reflection to call protected method
$reflection = new \ReflectionClass($controller);
$method = $reflection->getMethod('canDeanSAReview');
$method->setAccessible(TRUE);

$dean_result = $method->invoke($controller, $submission_id, $data);

echo "Can Dean Review: " . ($dean_result['can_review'] ? '✅ YES' : '❌ NO (waiting for faculty)') . "\n";
echo "All Faculty Reviews Complete: " . ($dean_result['all_faculty_reviews_complete'] ? '✅ YES' : '⏳ NO') . "\n";
echo "Total Preferences: " . count($dean_result['preferences']) . "\n";
echo "Reviewed: " . $dean_result['reviewed_count'] . "\n";
echo "Pending: " . $dean_result['pending_count'] . "\n";

if (!empty($dean_result['review_status'])) {
  echo "\nPreference Review Status:\n";
  foreach ($dean_result['review_status'] as $topic_id => $status) {
    $status_icon = $status === 'reviewed' ? '✅' : '⏳';
    echo "  Topic $topic_id: $status_icon $status\n";
  }
}

echo "\n=== Test Complete ===\n";
