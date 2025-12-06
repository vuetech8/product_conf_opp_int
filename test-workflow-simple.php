#!/usr/bin/env php
<?php

/**
 * @file
 * Simple workflow test for Summer and Non-Summer Internships.
 */

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

// Bootstrap Drupal
$autoloader = require_once 'web/autoload.php';
$request = Request::createFromGlobals();
$kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
$kernel->boot();
$kernel->preHandle($request);

// Parse arguments
$submission_id = $argv[1] ?? NULL;
$type = $argv[2] ?? 'summer';

if (!$submission_id) {
  echo "Usage: lando php test-workflow-simple.php [submission_id] [type]\n";
  echo "type: 'summer' or 'non-summer'\n";
  exit(1);
}

// Load submission
$submission = \Drupal::entityTypeManager()
  ->getStorage('webform_submission')
  ->load($submission_id);

if (!$submission) {
  echo "❌ Submission $submission_id not found!\n";
  exit(1);
}

$data = $submission->getData();
$webform_id = $submission->getWebform()->id();
$is_summer = ($type === 'summer' || strpos($webform_id, 'summer') !== FALSE);

echo "\n";
echo "══════════════════════════════════════════════════════════════\n";
echo "  INTERNSHIP WORKFLOW TEST - Submission $submission_id\n";
echo "══════════════════════════════════════════════════════════════\n";
echo "Webform: $webform_id\n";
echo "Type: " . ($is_summer ? "Summer (Multi-preference)" : "Non-Summer") . "\n";
echo "Name: " . ($data['name'] ?? 'N/A') . "\n";
echo "Email: " . ($data['email'] ?? 'N/A') . "\n";
echo "══════════════════════════════════════════════════════════════\n\n";

$passed = 0;
$failed = 0;
$warnings = 0;

// Test 1: Check submission data
echo "📋 TEST 1: Submission Data\n";
echo "─────────────────────────────────────────────────────────────\n";
$required_fields = ['name', 'email', 'programme', 'name_and_location_of_institution'];
foreach ($required_fields as $field) {
  if (!empty($data[$field])) {
    echo "✓ $field: " . substr($data[$field], 0, 50) . "\n";
    $passed++;
  } else {
    echo "⚠ $field: Missing\n";
    $warnings++;
  }
}
echo "\n";

// Test 2: Multi-preference data (for summer)
if ($is_summer) {
  echo "📋 TEST 2: Multi-Preference Data\n";
  echo "─────────────────────────────────────────────────────────────\n";
  
  $prefs = [];
  for ($i = 1; $i <= 4; $i++) {
    $dept_key = "preference_{$i}_department";
    $topic_key = "preference_{$i}_topic";
    
    if (!empty($data[$dept_key])) {
      $prefs[$i] = [
        'dept' => $data[$dept_key],
        'topic' => $data[$topic_key] ?? 'N/A'
      ];
      echo "✓ Preference $i: {$prefs[$i]['dept']}\n";
      $passed++;
    }
  }
  
  if (empty($prefs)) {
    echo "⚠ No preferences found\n";
    $warnings++;
  }
  echo "\n";
  
  // Test 3: Faculty Reviews
  echo "📋 TEST 3: Faculty Reviews\n";
  echo "─────────────────────────────────────────────────────────────\n";
  try {
    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    $reviews = $multi_pref_service->getSubmissionReviews($submission_id);
    
    if ($reviews && count($reviews) > 0) {
      echo "✓ Found " . count($reviews) . " faculty reviews\n";
      foreach ($reviews as $review) {
        $status = $review->review_status ?? 'unknown';
        $pref = $review->preference_number ?? '?';
        echo "  - Preference $pref: $status\n";
      }
      $passed++;
    } else {
      echo "⚠ No faculty reviews found\n";
      $warnings++;
    }
  } catch (\Exception $e) {
    echo "❌ Error loading reviews: " . $e->getMessage() . "\n";
    $failed++;
  }
  echo "\n";
}

// Test 4: Offer Tracking
echo "📋 TEST 4: Offer Tracking\n";
echo "─────────────────────────────────────────────────────────────\n";
try {
  $database = \Drupal::database();
  $offers = $database->select('avt_internship_offer_tracking', 'o')
    ->fields('o')
    ->condition('submission_id', $submission_id)
    ->execute()
    ->fetchAll();
  
  if ($offers && count($offers) > 0) {
    echo "✓ Found " . count($offers) . " offer record(s)\n";
    foreach ($offers as $offer) {
      $status = $offer->status ?? 'unknown';
      $pref = $offer->offered_preference ?? 'N/A';
      $sent = $offer->sent_at ? date('Y-m-d H:i', $offer->sent_at) : 'N/A';
      echo "  - Offer #$offer->id: Status=$status, Pref=$pref, Sent=$sent\n";
    }
    $passed++;
  } else {
    echo "ℹ️  No offers sent yet\n";
    $warnings++;
  }
} catch (\Exception $e) {
  echo "❌ Error checking offers: " . $e->getMessage() . "\n";
  $failed++;
}
echo "\n";

// Test 5: Document Files
echo "📋 TEST 5: Document Files\n";
echo "─────────────────────────────────────────────────────────────\n";
try {
  $files = $database->select('file_managed', 'f')
    ->fields('f', ['fid', 'filename', 'uri', 'filesize', 'created'])
    ->condition('filename', '%' . $database->escapeLike($submission_id) . '%', 'LIKE')
    ->execute()
    ->fetchAll();
  
  if ($files && count($files) > 0) {
    echo "✓ Found " . count($files) . " document file(s)\n";
    foreach ($files as $file) {
      $size = round($file->filesize / 1024, 2);
      $created = date('Y-m-d H:i', $file->created);
      echo "  - $file->filename ({$size}KB) - $created\n";
    }
    $passed++;
  } else {
    echo "ℹ️  No documents generated yet\n";
    $warnings++;
  }
} catch (\Exception $e) {
  echo "❌ Error checking files: " . $e->getMessage() . "\n";
  $failed++;
}
echo "\n";

// Test 6: Lifecycle Status
echo "📋 TEST 6: Lifecycle Status\n";
echo "─────────────────────────────────────────────────────────────\n";
$lifecycle_status = $data['lifecycle_status'] ?? 'not set';
echo "Current status: $lifecycle_status\n";

$valid_statuses = ['pending', 'offer_sent', 'accepted', 'rejected', 'joined', 'completed', 'discontinued'];
if (in_array($lifecycle_status, $valid_statuses)) {
  echo "✓ Valid lifecycle status\n";
  $passed++;
} elseif ($lifecycle_status === 'not set') {
  echo "⚠ Status not set yet\n";
  $warnings++;
} else {
  echo "❌ Invalid status: $lifecycle_status\n";
  $failed++;
}
echo "\n";

// Test 7: Activity Log
echo "📋 TEST 7: Activity Log\n";
echo "─────────────────────────────────────────────────────────────\n";
try {
  $activities = $database->select('avt_internship_activity_log', 'a')
    ->fields('a')
    ->condition('submission_id', $submission_id)
    ->orderBy('timestamp', 'DESC')
    ->range(0, 5)
    ->execute()
    ->fetchAll();
  
  if ($activities && count($activities) > 0) {
    echo "✓ Found " . count($activities) . " recent activity log entries\n";
    foreach ($activities as $activity) {
      $action = $activity->action_type ?? 'unknown';
      $time = date('Y-m-d H:i', $activity->timestamp);
      echo "  - $time: $action\n";
    }
    $passed++;
  } else {
    echo "ℹ️  No activity logs found\n";
    $warnings++;
  }
} catch (\Exception $e) {
  echo "⚠ Activity log table may not exist: " . $e->getMessage() . "\n";
  $warnings++;
}
echo "\n";

// Final Results
echo "══════════════════════════════════════════════════════════════\n";
echo "  RESULTS\n";
echo "══════════════════════════════════════════════════════════════\n";
echo "✓ Passed:   $passed\n";
echo "❌ Failed:   $failed\n";
echo "⚠ Warnings: $warnings\n";
echo "══════════════════════════════════════════════════════════════\n\n";

if ($failed === 0) {
  echo "✅ All critical tests passed!\n\n";
  exit(0);
} else {
  echo "❌ Some tests failed. Review above for details.\n\n";
  exit(1);
}
