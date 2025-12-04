<?php

/**
 * Test script for topic-wise faculty review status.
 */

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();
$container->get('request_stack')->push(Request::createFromGlobals());

echo "\n=== TOPIC-WISE FACULTY REVIEW STATUS TEST ===\n\n";

$multiPreferenceService = $container->get('avt_internship.multi_preference_review');

echo "Testing Submission #139 (3 preferences, 2 reviewed by Faculty 7, 1 pending from Faculty 9)\n";
echo str_repeat('=', 80) . "\n\n";

$topic_status = $multiPreferenceService->getTopicWiseFacultyStatus(139);

echo "Summary: " . $topic_status['summary'] . "\n";
echo "All Reviewed: " . ($topic_status['all_reviewed'] ? 'YES ✓' : 'NO ✗') . "\n\n";

echo "Preference Details:\n";
echo str_repeat('-', 80) . "\n";

foreach ($topic_status['preferences'] as $pref) {
  echo "Preference {$pref['preference_number']}:\n";
  echo "  Topic: {$pref['topic_name']} (ID: {$pref['topic_id']})\n";
  echo "  Assigned Faculty: {$pref['faculty_name']} (UID: {$pref['faculty_uid']})\n";
  echo "  Review Status: {$pref['status_icon']} " . ucfirst($pref['review_status']) . "\n";
  if ($pref['reviewed_at']) {
    echo "  Reviewed At: " . date('Y-m-d H:i:s', $pref['reviewed_at']) . "\n";
  }
  echo "\n";
}

echo str_repeat('=', 80) . "\n";
echo "Expected Display in Dean/SA Dashboard:\n";
echo str_repeat('-', 80) . "\n";
echo "Faculty Review Column should show:\n";
echo "  ✅ Urban Modelling (summerfaculty)\n";
echo "  ✅ SAR Processing (summerfaculty)\n";
echo "  ⏳ Quantum AI (pendingfaculty)\n\n";

echo "Progress Column should show:\n";
echo "  ⏳ 2/3 (67%)\n\n";

echo "Actions Column should show:\n";
echo "  [👁️ View] button (yellow/warning)\n";
echo "  ⏳ 1 pending (below button)\n\n";

echo "This makes it CLEAR to Dean/SA:\n";
echo "- Which topics have been reviewed\n";
echo "- Which faculty reviewed them\n";
echo "- Which topics are still pending\n";
echo "- Which faculty needs to complete review\n\n";
