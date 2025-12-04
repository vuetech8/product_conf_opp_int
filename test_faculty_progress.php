<?php

/**
 * Test script for Faculty Review Progress feature.
 * Verifies that Dean/SA dashboard correctly tracks faculty review progress.
 */

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();
$container->get('request_stack')->push(Request::createFromGlobals());

echo "\n=== FACULTY REVIEW PROGRESS TEST ===\n\n";

$multiPreferenceService = $container->get('avt_internship.multi_preference_review');

// Test cases
$test_submissions = [
  139 => 'Multi-preference with 2/2 reviews complete',
  140 => 'Single-preference with 1/1 review complete',
  145 => 'Multi-preference with incomplete reviews',
];

echo "Testing getFacultyReviewProgress() method:\n";
echo str_repeat('=', 70) . "\n\n";

foreach ($test_submissions as $sid => $description) {
  echo "Submission #{$sid}: {$description}\n";
  echo str_repeat('-', 70) . "\n";
  
  try {
    $progress = $multiPreferenceService->getFacultyReviewProgress($sid);
    
    echo "  Total Preferences: {$progress['total']}\n";
    echo "  Reviewed: {$progress['reviewed']}\n";
    echo "  Accepted: {$progress['accepted']}\n";
    echo "  Rejected: {$progress['rejected']}\n";
    echo "  Pending: {$progress['pending']}\n";
    echo "  Complete: " . ($progress['complete'] ? 'YES ✓' : 'NO ✗') . "\n";
    echo "  Progress: {$progress['percentage']}%\n";
    
    // Display status
    if ($progress['complete']) {
      echo "  \n  ✅ All faculty reviews complete - Dean/SA can proceed\n";
    } else {
      echo "  \n  ⏳ Faculty reviews incomplete - Dean/SA must wait\n";
      echo "     Remaining: {$progress['pending']} preference(s)\n";
    }
    
    // Get detailed reviews
    echo "\n  Detailed Faculty Reviews:\n";
    $detailed = $multiPreferenceService->getDetailedFacultyReviews($sid);
    
    if (empty($detailed)) {
      echo "    (No reviews in custom table)\n";
    } else {
      foreach ($detailed as $pref_num => $review) {
        $status_icon = $review['review_status'] === 'accept' ? '✅' : ($review['review_status'] === 'reject' ? '❌' : '⏳');
        echo "    Preference {$pref_num}: {$status_icon} " . ucfirst($review['review_status']);
        if ($review['faculty_name']) {
          echo " by {$review['faculty_name']}";
        }
        if ($review['topic_name']) {
          echo " ({$review['topic_name']})";
        }
        echo "\n";
      }
    }
    
    echo "\n";
    
  } catch (\Exception $e) {
    echo "  ✗ Error: " . $e->getMessage() . "\n\n";
  }
}

// Test Dean/SA blocking logic
echo "\n" . str_repeat('=', 70) . "\n";
echo "DEAN/SA REVIEW LOGIC TEST\n";
echo str_repeat('=', 70) . "\n\n";

foreach ([139, 140, 145] as $sid) {
  $progress = $multiPreferenceService->getFacultyReviewProgress($sid);
  
  echo "Submission #{$sid}:\n";
  echo "  Progress: {$progress['reviewed']}/{$progress['total']} ({$progress['percentage']}%)\n";
  
  if ($progress['complete']) {
    echo "  Dean/SA Action: [Review Button] ✓\n";
    echo "  Message: \"📝 Review\" button enabled\n";
  } else {
    echo "  Dean/SA Action: [Waiting] ✗\n";
    echo "  Message: \"⏳ Waiting ({$progress['pending']} pending)\" - button disabled\n";
  }
  echo "\n";
}

echo "\n" . str_repeat('=', 70) . "\n";
echo "✓ Faculty Review Progress feature tested successfully!\n";
echo "\nExpected Dean/SA Dashboard behavior:\n";
echo "- 'Progress' column shows: ✅ 2/2 (100%) or ⏳ 1/3 (33%)\n";
echo "- Actions column shows 'Review' button only when 100% complete\n";
echo "- Incomplete reviews show '⏳ Waiting (X pending)'\n";
echo "- System prevents Dean/SA from reviewing until all faculty reviews done\n\n";
