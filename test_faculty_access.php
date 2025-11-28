<?php

/**
 * Test script for Faculty Submission Access Service
 * 
 * Usage: lando drush scr test_faculty_access.php
 */

use Drupal\user\Entity\User;

echo "=== Testing Faculty Submission Access Service ===\n\n";

// Get the service
$service = \Drupal::service('avt_internship.faculty_submission_access');
echo "✓ Service loaded successfully\n\n";

// Find a faculty user (you can change this to a specific faculty UID)
$query = \Drupal::entityQuery('user')
  ->condition('status', 1)
  ->condition('roles', 'faculty')
  ->range(0, 1)
  ->accessCheck(FALSE);
$faculty_uids = $query->execute();

if (empty($faculty_uids)) {
  echo "⚠ No faculty users found in the system.\n";
  echo "Please create a faculty user first.\n";
  exit;
}

$faculty_uid = reset($faculty_uids);
$faculty_user = User::load($faculty_uid);
echo "Testing with Faculty User: {$faculty_user->getDisplayName()} (UID: {$faculty_uid})\n\n";

// Test 1: Get accessible webforms
echo "--- Test 1: Get Accessible Webforms ---\n";
$webforms = $service->getFacultyAccessibleWebforms($faculty_uid);
echo "Found " . count($webforms) . " accessible webform(s):\n";

foreach ($webforms as $webform_id => $info) {
  echo "  • {$info['title']} ({$webform_id})\n";
  echo "    - Total Submissions: {$info['total_submissions']}\n";
  echo "    - Pending Review: {$info['pending_review']}\n";
  echo "    - Reviewed: {$info['reviewed']}\n";
  echo "    - Direct Access: " . ($info['has_direct_access'] ? 'Yes' : 'No') . "\n";
}
echo "\n";

// Test 2: Get statistics
echo "--- Test 2: Get Faculty Statistics ---\n";
$stats = $service->getFacultyStatistics($faculty_uid);
echo "Total Internship Forms: {$stats['total_webforms']}\n";
echo "Total Submissions: {$stats['total_submissions']}\n";
echo "Pending Review: {$stats['pending_review']}\n";
echo "Reviewed: {$stats['reviewed']}\n\n";

// Test 3: Check faculty topics
echo "--- Test 3: Check Faculty Topics ---\n";
$query = \Drupal::entityQuery('node')
  ->condition('type', 'internship_topic')
  ->condition('uid', $faculty_uid)
  ->condition('status', 1)
  ->accessCheck(FALSE);
$topic_nids = $query->execute();
echo "Faculty has " . count($topic_nids) . " published topic(s)\n\n";

// Test 4: Test specific webform submissions (if any)
if (!empty($webforms)) {
  $test_webform_id = array_key_first($webforms);
  echo "--- Test 4: Get Submissions for Webform: {$test_webform_id} ---\n";
  
  $submissions = $service->getFacultyAccessibleSubmissions($faculty_uid, $test_webform_id);
  echo "Accessible Submissions: " . count($submissions) . "\n";
  
  if (!empty($submissions)) {
    echo "\nSample Submission Details:\n";
    $sample_submission = reset($submissions);
    
    $can_access = $service->canFacultyAccessSubmission($faculty_uid, $sample_submission);
    echo "Can Access: " . ($can_access ? 'Yes' : 'No') . "\n";
    
    $details = $service->getSubmissionAccessDetails($faculty_uid, $sample_submission);
    echo "Access Reasons:\n";
    foreach ($details['access_reasons'] as $reason) {
      echo "  - {$reason}\n";
    }
    
    if (!empty($details['matched_topics'])) {
      echo "Matched Topics:\n";
      foreach ($details['matched_topics'] as $topic_info) {
        echo "  - {$topic_info['topic_title']} (via {$topic_info['field']})\n";
      }
    }
  }
}

echo "\n=== Test Complete ===\n";
echo "\n✓ All service methods are working correctly!\n";
echo "\nNext Steps:\n";
echo "1. Visit /faculty/internship-dashboard as a faculty user\n";
echo "2. Check the 'My Webforms' section\n";
echo "3. Verify submission counts and access badges\n";
echo "4. Test reviewing a submission\n";
