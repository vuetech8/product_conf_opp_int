<?php
use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();
$container->get('request_stack')->push(Request::createFromGlobals());

$multiPreferenceService = $container->get('avt_internship.multi_preference_review');

echo "\n=== Submission #140 Topic-Wise Status ===\n\n";
$topic_status = $multiPreferenceService->getTopicWiseFacultyStatus(140);

echo "Summary: " . $topic_status['summary'] . "\n";
echo "All Reviewed: " . ($topic_status['all_reviewed'] ? 'YES' : 'NO') . "\n\n";

foreach ($topic_status['preferences'] as $pref) {
  echo "Preference {$pref['preference_number']}: ";
  echo "{$pref['status_icon']} {$pref['topic_name']} ({$pref['faculty_name']})\n";
}
echo "\n";
