<?php

/**
 * Script to create test submissions across multiple batches (Q2-2024 to Q4-2025).
 * Run with: lando drush php:script scripts/create_multi_batch_submissions.php
 */

use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

// Define batches with their date ranges (mid-point of each quarter)
$batches = [
  'Q2-2024 Apr-Jun' => strtotime('2024-05-15'),
  'Q3-2024 Jul-Sep' => strtotime('2024-08-15'),
  'Q4-2024 Oct-Dec' => strtotime('2024-11-15'),
  'Q1-2025 Jan-Mar' => strtotime('2025-02-15'),
  'Q2-2025 Apr-Jun' => strtotime('2025-05-15'),
  'Q3-2025 Jul-Sep' => strtotime('2025-08-15'),
  'Q4-2025 Oct-Dec' => strtotime('2025-12-15'),
];

// Test candidates
$candidates = [
  ['name' => 'Dr. Rajesh Kumar', 'email' => 'rajesh.kumar@test.com'],
  ['name' => 'Dr. Priya Sharma', 'email' => 'priya.sharma@test.com'],
  ['name' => 'Dr. Amit Patel', 'email' => 'amit.patel@test.com'],
  ['name' => 'Dr. Sneha Gupta', 'email' => 'sneha.gupta@test.com'],
  ['name' => 'Dr. Vikram Singh', 'email' => 'vikram.singh@test.com'],
  ['name' => 'Dr. Ananya Das', 'email' => 'ananya.das@test.com'],
  ['name' => 'Dr. Rohan Mehta', 'email' => 'rohan.mehta@test.com'],
  ['name' => 'Dr. Kavita Nair', 'email' => 'kavita.nair@test.com'],
  ['name' => 'Dr. Sanjay Verma', 'email' => 'sanjay.verma@test.com'],
  ['name' => 'Dr. Meera Iyer', 'email' => 'meera.iyer@test.com'],
  ['name' => 'Dr. Arjun Reddy', 'email' => 'arjun.reddy@test.com'],
  ['name' => 'Dr. Deepika Rao', 'email' => 'deepika.rao@test.com'],
];

// Posts with their submission distribution across batches
// Format: post_id => [batch_name => count]
$post_submissions = [
  3 => [  // Post 3 Batch wise - most active
    'Q2-2024 Apr-Jun' => 2,
    'Q3-2024 Jul-Sep' => 3,
    'Q4-2024 Oct-Dec' => 2,
    'Q1-2025 Jan-Mar' => 1,
    'Q2-2025 Apr-Jun' => 2,
    'Q3-2025 Jul-Sep' => 3,
    'Q4-2025 Oct-Dec' => 4,
  ],
  5 => [  // Abdul Kalam PDF Fellowship
    'Q3-2024 Jul-Sep' => 1,
    'Q4-2024 Oct-Dec' => 2,
    'Q2-2025 Apr-Jun' => 1,
    'Q4-2025 Oct-Dec' => 2,
  ],
  1 => [  // Post 1 Period wise
    'Q4-2024 Oct-Dec' => 1,
    'Q1-2025 Jan-Mar' => 2,
    'Q3-2025 Jul-Sep' => 1,
  ],
  15 => [  // PDF Test Fellowship
    'Q1-2025 Jan-Mar' => 1,
    'Q4-2025 Oct-Dec' => 2,
  ],
  4 => [  // Post 4 Batch wise
    'Q2-2024 Apr-Jun' => 1,
    'Q3-2025 Jul-Sep' => 2,
  ],
];

// Status distribution
$statuses = ['submitted', 'submitted', 'accepted', 'accepted', 'rejected'];

// Get database
$database = \Drupal::database();

// Get webform
$webform = Webform::load('post_doctoral_fellowship_pdf_ext');
if (!$webform) {
  echo "ERROR: Webform not found!\n";
  exit(1);
}

echo "Creating test submissions across 7 batches (Q2-2024 to Q4-2025)...\n\n";

$total_created = 0;
$candidate_index = 0;

foreach ($post_submissions as $post_id => $batch_data) {
  $post_info = $database->query("SELECT post_title FROM avt_post_applying_config WHERE id = :id", [':id' => $post_id])->fetchField();
  echo "📌 Post: $post_info (ID: $post_id)\n";
  
  foreach ($batch_data as $batch_name => $count) {
    $timestamp = $batches[$batch_name];
    
    for ($i = 0; $i < $count; $i++) {
      $candidate = $candidates[$candidate_index % count($candidates)];
      $candidate_index++;
      
      // Randomize time within the batch
      $applied_at = $timestamp + rand(-30*24*3600, 30*24*3600);
      
      // Get status (cycle through statuses)
      $status = $statuses[$total_created % count($statuses)];
      
      // Create webform submission with custom created time
      $submission_data = [
        'webform_id' => $webform->id(),
        'uri' => '/form/post-doctoral-fellowship-pdf',
        'created' => $applied_at,
        'changed' => $applied_at,
        'in_draft' => FALSE,
        'current_page' => '',
        'remote_addr' => '127.0.0.1',
        'uid' => 1,
        'data' => [
          'pdf_post_apply_for' => $post_id,
          'pdf_post_category_id' => 59,
          'pdf_department_selection' => 53,
          'pdf_faculty_mentor' => 55,
          'for_pdf_ra' => 'pdf',
          'nationality' => 'Indian',
          'name' => $candidate['name'],
          'date_of_birth' => '1990-05-15',
          'email' => $candidate['email'],
          'phone_number' => '9876543210',
        ],
      ];
      
      $webform_submission = WebformSubmission::create($submission_data);
      
      // Override created timestamp
      $webform_submission->set('created', $applied_at);
      $webform_submission->set('changed', $applied_at);
      $webform_submission->save();
      
      $sid = $webform_submission->id();
      
      // Create tracking record directly (bypass hook)
      try {
        $database->insert('avt_post_candidate_applications')
          ->fields([
            'candidate_uid' => 1,
            'post_config_id' => $post_id,
            'submission_id' => $sid,
            'application_status' => $status,
            'lifecycle_status' => 'waiting',
            'can_reapply' => 0,
            'applied_at' => $applied_at,
            'batch_name' => $batch_name,
            'webform_id' => $webform->id(),
          ])
          ->execute();
          
        $total_created++;
        $date_str = date('Y-m-d', $applied_at);
        echo "   ✓ $batch_name: {$candidate['name']} ($status) - $date_str\n";
      } catch (Exception $e) {
        // Record might already exist from hook, update it
        $database->update('avt_post_candidate_applications')
          ->fields([
            'application_status' => $status,
            'batch_name' => $batch_name,
            'applied_at' => $applied_at,
          ])
          ->condition('submission_id', $sid)
          ->execute();
        $total_created++;
        echo "   ↺ $batch_name: {$candidate['name']} ($status) - updated\n";
      }
    }
  }
  echo "\n";
}

// Summary
echo "========================================\n";
echo "✅ Created $total_created test submissions!\n";
echo "========================================\n\n";

// Show summary by post
echo "Summary by Post:\n";
$summary = $database->query("
  SELECT p.post_title, COUNT(*) as cnt 
  FROM avt_post_candidate_applications a 
  JOIN avt_post_applying_config p ON a.post_config_id = p.id 
  GROUP BY a.post_config_id 
  ORDER BY cnt DESC
")->fetchAll();

foreach ($summary as $row) {
  echo "  • {$row->post_title}: {$row->cnt} submissions\n";
}

// Show summary by batch
echo "\nSummary by Batch:\n";
$batch_summary = $database->query("
  SELECT batch_name, COUNT(*) as cnt 
  FROM avt_post_candidate_applications 
  GROUP BY batch_name 
  ORDER BY batch_name
")->fetchAll();

foreach ($batch_summary as $row) {
  echo "  • {$row->batch_name}: {$row->cnt} submissions\n";
}

// Show summary by status
echo "\nSummary by Status:\n";
$status_summary = $database->query("
  SELECT application_status, COUNT(*) as cnt 
  FROM avt_post_candidate_applications 
  GROUP BY application_status
")->fetchAll();

foreach ($status_summary as $row) {
  echo "  • {$row->application_status}: {$row->cnt}\n";
}
