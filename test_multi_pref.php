<?php

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$request = Request::createFromGlobals();
$kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();
\Drupal::setContainer($container);

$service = \Drupal::service('avt_internship.multi_preference_review');
$submission_id = 122;
$faculty_uid = 7;

echo "=== Testing Multi-Preference Detection ===\n\n";

$preferences = $service->getFacultyPreferences($submission_id, $faculty_uid);
echo "Faculty Preferences Found: " . count($preferences) . "\n\n";

if (count($preferences) > 0) {
  echo "This IS a multi-preference scenario!\n\n";
  foreach ($preferences as $pref) {
    echo $pref['preference_number'] . ") " . $pref['topic_title'] . " (ID: " . $pref['topic_id'] . ")\n";
  }
} else {
  echo "NO preferences found for this faculty.\n";
}
