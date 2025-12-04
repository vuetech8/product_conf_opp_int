<?php

/**
 * Debug faculty dashboard statistics for summerfaculty (UID 7)
 */

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

$autoloader = require_once 'web/autoload.php';
$kernel = DrupalKernel::createFromRequest(Request::createFromGlobals(), $autoloader, 'prod');
$kernel->boot();
$container = $kernel->getContainer();
$container->get('request_stack')->push(Request::createFromGlobals());

echo "\n=== FACULTY DASHBOARD DEBUG (Faculty UID 7) ===\n\n";

$database = $container->get('database');
$multiPreferenceService = $container->get('avt_internship.multi_preference_review');

// Get all submissions for summer internship webform
$webform_id = 'application_for_iist_summer_inte';
$submissions = \Drupal::entityTypeManager()
  ->getStorage('webform_submission')
  ->loadByProperties(['webform_id' => $webform_id]);

echo "Total Submissions: " . count($submissions) . "\n\n";

$faculty_uid = 7; // summerfaculty
$reviewed_count = 0;
$pending_count = 0;
$accept_count = 0;

echo "Checking each submission:\n";
echo str_repeat('=', 80) . "\n";

foreach ($submissions as $submission) {
  $sid = $submission->id();
  
  // Check review status
  $status = $multiPreferenceService->getAggregatedReviewStatus($sid, $faculty_uid);
  $latest = $multiPreferenceService->getLatestReview($sid, $faculty_uid);
  
  echo "Submission #{$sid}: ";
  echo "Status = {$status}";
  
  if ($status !== 'pending') {
    $reviewed_count++;
    if ($status === 'accept') {
      $accept_count++;
    }
  } else {
    $pending_count++;
  }
  
  // Check source
  $custom_table_count = $database->select('avt_internship_faculty_reviews', 'r')
    ->condition('submission_id', $sid)
    ->condition('faculty_uid', $faculty_uid)
    ->countQuery()
    ->execute()
    ->fetchField();
  
  $old_format_status = $database->select('webform_submission_data', 'd')
    ->fields('d', ['value'])
    ->condition('sid', $sid)
    ->condition('name', 'faculty_review_status')
    ->execute()
    ->fetchField();
  
  $old_format_reviewer = $database->select('webform_submission_data', 'd')
    ->fields('d', ['value'])
    ->condition('sid', $sid)
    ->condition('name', 'faculty_reviewer_id')
    ->execute()
    ->fetchField();
  
  echo " | Custom Table: {$custom_table_count} reviews";
  
  if ($old_format_status && $old_format_reviewer == $faculty_uid) {
    echo " | Old Format: {$old_format_status}";
  }
  
  echo "\n";
}

echo "\n" . str_repeat('=', 80) . "\n";
echo "STATISTICS SUMMARY:\n";
echo str_repeat('-', 80) . "\n";
echo "Total Applications: " . count($submissions) . "\n";
echo "Reviewed (non-pending): {$reviewed_count}\n";
echo "Accepted: {$accept_count}\n";
echo "Pending: {$pending_count}\n\n";

echo "Expected Faculty Dashboard Stats:\n";
echo "- Total: " . count($submissions) . "\n";
echo "- Pending: {$pending_count}\n";
echo "- Accept: {$accept_count}\n";
echo "- Reviewed: {$reviewed_count}\n\n";
