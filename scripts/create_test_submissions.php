<?php

/**
 * Script to create test submissions across different posts.
 * Run with: lando drush php:script scripts/create_test_submissions.php
 */

use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;

// Test data - different candidates
$candidates = [
  ['name' => 'Dr. Rajesh Kumar', 'email' => 'rajesh.kumar@test.com'],
  ['name' => 'Dr. Priya Sharma', 'email' => 'priya.sharma@test.com'],
  ['name' => 'Dr. Amit Patel', 'email' => 'amit.patel@test.com'],
  ['name' => 'Dr. Sneha Gupta', 'email' => 'sneha.gupta@test.com'],
  ['name' => 'Dr. Vikram Singh', 'email' => 'vikram.singh@test.com'],
  ['name' => 'Dr. Ananya Das', 'email' => 'ananya.das@test.com'],
  ['name' => 'Dr. Rohan Mehta', 'email' => 'rohan.mehta@test.com'],
  ['name' => 'Dr. Kavita Nair', 'email' => 'kavita.nair@test.com'],
];

// Posts to submit to (different PDF posts)
$posts_to_test = [
  3 => 'Post 3 Batch wise',      // 3 submissions
  5 => 'Abdul Kalam PDF Fellowship', // 2 submissions
  1 => 'Post 1 Period wise',     // 2 submissions
  15 => 'PDF Test Fellowship',   // 1 submission
];

// Get the PDF webform (Externally Funded PDF/RA)
$webform = Webform::load('post_doctoral_fellowship_pdf_ext');
if (!$webform) {
  echo "ERROR: Webform 'post_doctoral_fellowship_pdf_ext' not found!\n";
  exit(1);
}

echo "Found webform: " . $webform->label() . "\n";

// Get database connection
$database = \Drupal::database();

// Create submissions for each post
$submission_count = 0;
$candidate_index = 0;

foreach ($posts_to_test as $post_id => $post_title) {
  // Determine how many submissions for this post
  $num_submissions = match($post_id) {
    3 => 3,   // Post 3: 3 submissions
    5 => 2,   // Abdul Kalam: 2 submissions
    1 => 2,   // Post 1: 2 submissions
    15 => 1,  // PDF Test: 1 submission
    default => 1,
  };
  
  echo "\nCreating $num_submissions submission(s) for: $post_title (ID: $post_id)\n";
  
  for ($i = 0; $i < $num_submissions; $i++) {
    $candidate = $candidates[$candidate_index % count($candidates)];
    $candidate_index++;
    
    // Create webform submission
    $submission_data = [
      'webform_id' => $webform->id(),
      'data' => [
        'pdf_post_apply_for' => $post_id,
        'pdf_post_category_id' => 59, // Post-Doctoral Fellowship PDF/RA
        'pdf_department_selection' => 53, // Avionics
        'pdf_faculty_mentor' => 55, // Sample faculty
        'for_pdf_ra' => 'pdf',
        'nationality' => 'Indian',
        'name' => $candidate['name'],
        'date_of_birth' => '1990-05-15',
        'email' => $candidate['email'],
        'phone_number' => '9876543210',
        'gender' => 'Male',
        'present_address' => '123 Test Street, Test City',
        'permanent_address' => '456 Home Road, Home City',
      ],
    ];
    
    $webform_submission = WebformSubmission::create($submission_data);
    $webform_submission->save();
    
    $sid = $webform_submission->id();
    echo "  Created submission #$sid for {$candidate['name']}\n";
    
    // Calculate batch name based on submission time
    $applied_at = $webform_submission->getCreatedTime();
    $quarter = ceil(date('n', $applied_at) / 3);
    $year = date('Y', $applied_at);
    $quarter_months = [
      1 => 'Jan-Mar',
      2 => 'Apr-Jun',
      3 => 'Jul-Sep',
      4 => 'Oct-Dec',
    ];
    $batch_name = "Q{$quarter}-{$year} {$quarter_months[$quarter]}";
    
    // Create tracking record
    $database->insert('avt_post_candidate_applications')
      ->fields([
        'candidate_uid' => 1, // Admin user for testing
        'post_config_id' => $post_id,
        'submission_id' => $sid,
        'application_status' => ($i === 0) ? 'submitted' : (($i === 1) ? 'accepted' : 'rejected'),
        'lifecycle_status' => 'waiting',
        'can_reapply' => 0,
        'applied_at' => $applied_at,
        'batch_name' => $batch_name,
        'webform_id' => $webform->id(),
      ])
      ->execute();
    
    $submission_count++;
    echo "    Tracked with status: " . (($i === 0) ? 'submitted' : (($i === 1) ? 'accepted' : 'rejected')) . "\n";
  }
}

echo "\n========================================\n";
echo "✅ Created $submission_count test submissions!\n";
echo "========================================\n";

// Show summary
$summary = $database->query("
  SELECT p.post_title, COUNT(*) as count 
  FROM avt_post_candidate_applications a 
  JOIN avt_post_applying_config p ON a.post_config_id = p.id 
  GROUP BY a.post_config_id
")->fetchAll();

echo "\nSubmissions by Post:\n";
foreach ($summary as $row) {
  echo "  - {$row->post_title}: {$row->count}\n";
}
