<?php

/**
 * @file
 * Script to create test PDF posts with various date ranges for testing.
 * 
 * Usage: lando drush php:script scripts/create_test_posts.php
 */

use Drupal\Core\Database\Database;

// Get database connection
$database = Database::getConnection();

// Get current timestamp
$now = time();

// Define date ranges for testing
$test_posts = [
  // BATCH MODE POSTS - Various states
  [
    'post_code' => 'PDF-2024-Q1',
    'post_title' => 'PDF Batch Q1 2024 (Closed - Past Year)',
    'post_type' => 'pdf',
    'post_mode' => 'batch',
    'batch_name' => 'Q1-2024 Jan-Mar',
    'start_date' => strtotime('2024-01-01'),
    'end_date' => strtotime('2024-03-31'),
    'category_tid' => 1, // Post-Doctoral Fellowship PDF/RA
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  [
    'post_code' => 'PDF-2024-Q2',
    'post_title' => 'PDF Batch Q2 2024 (Closed - Past Year)',
    'post_type' => 'pdf',
    'post_mode' => 'batch',
    'batch_name' => 'Q2-2024 Apr-Jun',
    'start_date' => strtotime('2024-04-01'),
    'end_date' => strtotime('2024-06-30'),
    'category_tid' => 1,
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  [
    'post_code' => 'PDF-2024-Q3',
    'post_title' => 'PDF Batch Q3 2024 (Closed - Past Year)',
    'post_type' => 'pdf',
    'post_mode' => 'batch',
    'batch_name' => 'Q3-2024 Jul-Sep',
    'start_date' => strtotime('2024-07-01'),
    'end_date' => strtotime('2024-09-30'),
    'category_tid' => 1,
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  [
    'post_code' => 'PDF-2024-Q4',
    'post_title' => 'PDF Batch Q4 2024 (Recently Closed)',
    'post_type' => 'pdf',
    'post_mode' => 'batch',
    'batch_name' => 'Q4-2024 Oct-Dec',
    'start_date' => strtotime('2024-10-01'),
    'end_date' => strtotime('2024-12-15'), // Closed recently
    'category_tid' => 1,
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  [
    'post_code' => 'PDF-2025-Q2',
    'post_title' => 'PDF Batch Q2 2025 (Upcoming)',
    'post_type' => 'pdf',
    'post_mode' => 'batch',
    'batch_name' => 'Q2-2025 Apr-Jun',
    'start_date' => strtotime('2025-04-01'),
    'end_date' => strtotime('2025-06-30'),
    'category_tid' => 1,
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  
  // PERIOD MODE POSTS - Various states
  [
    'post_code' => 'PDF-PERIOD-2024',
    'post_title' => 'PDF Period 2024 (Closed - Full Year)',
    'post_type' => 'pdf',
    'post_mode' => 'period',
    'batch_name' => NULL,
    'start_date' => strtotime('2024-01-01'),
    'end_date' => strtotime('2024-12-31'),
    'category_tid' => 1,
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  [
    'post_code' => 'PDF-PERIOD-SHORT',
    'post_title' => 'PDF Period Short Window (Closed)',
    'post_type' => 'pdf',
    'post_mode' => 'period',
    'batch_name' => NULL,
    'start_date' => strtotime('2024-11-01'),
    'end_date' => strtotime('2024-11-30'),
    'category_tid' => 1,
    'status' => 'active',
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
  
  // GENERAL/NORMAL TYPE POSTS
  [
    'post_code' => 'GEN-2024-STAFF',
    'post_title' => 'Staff Positions 2024 (Closed)',
    'post_type' => 'normal',
    'post_mode' => 'batch',
    'batch_name' => 'Staff Recruitment 2024',
    'start_date' => strtotime('2024-06-01'),
    'end_date' => strtotime('2024-08-31'),
    'category_tid' => 2, // Assuming 2 is for general category
    'status' => 'active',
    'webform_id' => 'general_opportunity_form',
  ],
  [
    'post_code' => 'GEN-2024-INTERN',
    'post_title' => 'Summer Internship 2024 (Closed)',
    'post_type' => 'normal',
    'post_mode' => 'batch',
    'batch_name' => 'Summer 2024 Internship',
    'start_date' => strtotime('2024-03-01'),
    'end_date' => strtotime('2024-05-15'),
    'category_tid' => 2,
    'status' => 'active',
    'webform_id' => 'general_opportunity_form',
  ],
  
  // INACTIVE POSTS (Manually disabled)
  [
    'post_code' => 'PDF-INACTIVE',
    'post_title' => 'PDF Inactive Post (Manually Disabled)',
    'post_type' => 'pdf',
    'post_mode' => 'batch',
    'batch_name' => 'Test Batch Inactive',
    'start_date' => strtotime('2025-01-01'),
    'end_date' => strtotime('2025-06-30'),
    'category_tid' => 1,
    'status' => 'inactive', // Manually disabled
    'webform_id' => 'post_doctoral_fellowship_pdf_ra',
  ],
];

echo "Creating test posts...\n\n";

$created_count = 0;
$skipped_count = 0;

foreach ($test_posts as $post) {
  // Check if post already exists
  $existing = $database->select('avt_post_applying_config', 'p')
    ->fields('p', ['id'])
    ->condition('post_code', $post['post_code'])
    ->execute()
    ->fetchField();
  
  if ($existing) {
    echo "⏭️  Skipped: {$post['post_code']} - {$post['post_title']} (already exists)\n";
    $skipped_count++;
    continue;
  }
  
  // Insert new post
  $database->insert('avt_post_applying_config')
    ->fields([
      'post_code' => $post['post_code'],
      'post_title' => $post['post_title'],
      'post_type' => $post['post_type'],
      'post_mode' => $post['post_mode'],
      'batch_name' => $post['batch_name'],
      'start_date' => $post['start_date'],
      'end_date' => $post['end_date'],
      'category_tid' => $post['category_tid'],
      'department_filter' => NULL,
      'faculty_filter' => NULL,
      'status' => $post['status'],
      'webform_id' => $post['webform_id'],
      'created_at' => $now,
      'updated_at' => $now,
    ])
    ->execute();
  
  $start_str = date('Y-m-d', $post['start_date']);
  $end_str = date('Y-m-d', $post['end_date']);
  $status_indicator = ($post['end_date'] < $now) ? '🔴 Closed' : (($post['start_date'] > $now) ? '🟡 Upcoming' : '🟢 Open');
  
  echo "✅ Created: {$post['post_code']} - {$post['post_title']}\n";
  echo "   Period: {$start_str} to {$end_str} ({$status_indicator})\n";
  echo "   Type: {$post['post_type']} | Mode: {$post['post_mode']}\n\n";
  
  $created_count++;
}

echo "\n========================================\n";
echo "Summary:\n";
echo "  Created: {$created_count} posts\n";
echo "  Skipped: {$skipped_count} posts (already exist)\n";
echo "========================================\n";

// Display current posts summary
echo "\nCurrent Posts in System:\n";
echo str_repeat('-', 100) . "\n";
printf("%-15s %-40s %-10s %-10s %-20s\n", 'Post Code', 'Title', 'Type', 'Mode', 'Status');
echo str_repeat('-', 100) . "\n";

$all_posts = $database->select('avt_post_applying_config', 'p')
  ->fields('p', ['post_code', 'post_title', 'post_type', 'post_mode', 'start_date', 'end_date', 'status'])
  ->orderBy('start_date', 'DESC')
  ->execute()
  ->fetchAll();

foreach ($all_posts as $post) {
  $date_status = '';
  if ($post->status === 'inactive') {
    $date_status = 'Inactive';
  } elseif ($post->end_date < $now) {
    $date_status = '🔴 Closed';
  } elseif ($post->start_date > $now) {
    $date_status = '🟡 Upcoming';
  } else {
    $date_status = '🟢 Open';
  }
  
  printf("%-15s %-40s %-10s %-10s %-20s\n", 
    $post->post_code, 
    substr($post->post_title, 0, 38), 
    $post->post_type, 
    $post->post_mode,
    $date_status
  );
}

echo "\n✨ Done! Visit /admin/content/opportunity/post-config to see all posts.\n";
