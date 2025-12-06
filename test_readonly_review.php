<?php

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();

// Test submission ID
$submission_id = 139;

// Get multi-preference service
$multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');

echo "=== Testing Read-Only Review Form Logic ===\n\n";

// Test for summerfaculty (uid 7) - should have 2 reviewed preferences
$faculty_uid = 7;
echo "Faculty: summerfaculty (uid: {$faculty_uid})\n";
echo str_repeat("-", 60) . "\n";

$faculty_preferences = $multi_pref_service->getFacultyPreferences($submission_id, $faculty_uid);

foreach ($faculty_preferences as $preference) {
  $pref_num = $preference['preference_number'];
  $topic_title = $preference['topic_title'];
  
  $existing_review = $multi_pref_service->getBestReviewForPreference($submission_id, $pref_num);
  
  $is_reviewed = !empty($existing_review) && !empty($existing_review->review_status);
  
  echo "\nPreference #{$pref_num}: {$topic_title}\n";
  echo "  Topic ID: {$preference['topic_id']}\n";
  echo "  Is Reviewed: " . ($is_reviewed ? "✅ YES" : "⏳ NO") . "\n";
  
  if ($is_reviewed) {
    echo "  Status: " . ($existing_review->review_status === 'accept' ? '✅ Accept' : '❌ Reject') . "\n";
    echo "  Priority: " . ($existing_review->selection_priority ?? 'N/A') . "\n";
    echo "  Comments: " . (substr($existing_review->faculty_comments ?? '', 0, 50)) . "...\n";
    echo "  📝 Field Behavior: DISABLED (Read-Only)\n";
  } else {
    echo "  📝 Field Behavior: ENABLED (Editable)\n";
  }
}

echo "\n" . str_repeat("=", 60) . "\n\n";

// Test for phdfaculty (uid 9) - should have 1 unreviewed preference
$faculty_uid = 9;
echo "Faculty: phdfaculty (uid: {$faculty_uid})\n";
echo str_repeat("-", 60) . "\n";

$faculty_preferences = $multi_pref_service->getFacultyPreferences($submission_id, $faculty_uid);

foreach ($faculty_preferences as $preference) {
  $pref_num = $preference['preference_number'];
  $topic_title = $preference['topic_title'];
  
  $existing_review = $multi_pref_service->getBestReviewForPreference($submission_id, $pref_num);
  
  $is_reviewed = !empty($existing_review) && !empty($existing_review->review_status);
  
  echo "\nPreference #{$pref_num}: {$topic_title}\n";
  echo "  Topic ID: {$preference['topic_id']}\n";
  echo "  Is Reviewed: " . ($is_reviewed ? "✅ YES" : "⏳ NO") . "\n";
  
  if ($is_reviewed) {
    echo "  Status: " . ($existing_review->review_status === 'accept' ? '✅ Accept' : '❌ Reject') . "\n";
    echo "  Priority: " . ($existing_review->selection_priority ?? 'N/A') . "\n";
    echo "  Comments: " . (substr($existing_review->faculty_comments ?? '', 0, 50)) . "...\n";
    echo "  📝 Field Behavior: DISABLED (Read-Only)\n";
  } else {
    echo "  📝 Field Behavior: ENABLED (Editable)\n";
  }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "\n✅ Read-only logic test complete!\n";
echo "\nExpected Behavior:\n";
echo "  • summerfaculty: Preferences #1 and #2 should be READ-ONLY (already reviewed)\n";
echo "  • phdfaculty: Preference #3 should be EDITABLE (not yet reviewed)\n";
echo "  • Reviewed preferences show ✅/❌ icon in fieldset title\n";
echo "  • Reviewed preferences display blue info alert\n";
echo "  • Disabled fields have grayed-out appearance\n";
echo "  • Submit button hidden if all preferences reviewed\n";
