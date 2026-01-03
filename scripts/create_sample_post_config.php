<?php

/**
 * @file
 * Script to create sample post configuration for testing.
 * 
 * Usage: lando drush php:script scripts/create_sample_post_config.php
 */

use Drupal\Core\Database\Database;

// Get services
$database = Database::getConnection();
$post_service = \Drupal::service('avt_opportunity.post_config');

echo "Creating sample Post-Doctoral Fellowship configuration...\n";

// Sample data for Post-Doctoral Fellowship
$sample_post = [
  'post_code' => 'PDF-JAN-MAR-2025',
  'post_title' => 'Post-Doctoral Fellowship',
  'post_type' => 'postdoctoral',
  'batch_name' => 'Jan-Mar 2025',
  'start_date' => strtotime('2025-01-01'),
  'end_date' => strtotime('2025-03-31'),
  'status' => 'active',
  'webform_id' => NULL, // Will link manually
];

// Check if already exists
$existing = $database->select('avt_post_applying_config', 'pac')
  ->fields('pac', ['id'])
  ->condition('post_code', $sample_post['post_code'])
  ->execute()
  ->fetchField();

if ($existing) {
  echo "Post configuration '{$sample_post['post_code']}' already exists (ID: $existing).\n";
  echo "Skipping creation.\n";
}
else {
  try {
    $post_id = $post_service->savePostConfig($sample_post);
    echo "✅ Created post configuration: {$sample_post['post_code']} (ID: $post_id)\n";
    echo "\n";
    echo "Details:\n";
    echo "  - Title: {$sample_post['post_title']}\n";
    echo "  - Type: {$sample_post['post_type']}\n";
    echo "  - Batch: {$sample_post['batch_name']}\n";
    echo "  - Start: " . date('Y-m-d', $sample_post['start_date']) . "\n";
    echo "  - End: " . date('Y-m-d', $sample_post['end_date']) . "\n";
    echo "  - Status: {$sample_post['status']}\n";
    echo "\n";
  }
  catch (\Exception $e) {
    echo "❌ Error creating post configuration: " . $e->getMessage() . "\n";
  }
}

// Create second batch for the same position
echo "\nCreating second batch (Apr-Jun 2025) for same position...\n";

$sample_post2 = [
  'post_code' => 'PDF-APR-JUN-2025',
  'post_title' => 'Post-Doctoral Fellowship', // Same title, different batch
  'post_type' => 'postdoctoral',
  'batch_name' => 'Apr-Jun 2025',
  'start_date' => strtotime('2025-04-01'),
  'end_date' => strtotime('2025-06-30'),
  'status' => 'active',
  'webform_id' => NULL,
];

$existing2 = $database->select('avt_post_applying_config', 'pac')
  ->fields('pac', ['id'])
  ->condition('post_code', $sample_post2['post_code'])
  ->execute()
  ->fetchField();

if ($existing2) {
  echo "Post configuration '{$sample_post2['post_code']}' already exists (ID: $existing2).\n";
}
else {
  try {
    $post_id2 = $post_service->savePostConfig($sample_post2);
    echo "✅ Created post configuration: {$sample_post2['post_code']} (ID: $post_id2)\n";
    echo "  - This demonstrates batch-wise continuation of the same position.\n";
    echo "  - Candidates who applied in Jan-Mar batch CAN apply again in Apr-Jun batch.\n";
    echo "\n";
  }
  catch (\Exception $e) {
    echo "❌ Error creating second batch: " . $e->getMessage() . "\n";
  }
}

// Create a Research Associate position
echo "\nCreating Research Associate position...\n";

$sample_post3 = [
  'post_code' => 'RES-Q1-2025',
  'post_title' => 'Research Associate',
  'post_type' => 'research_associate',
  'batch_name' => 'Q1-2025',
  'start_date' => strtotime('2025-01-15'),
  'end_date' => strtotime('2025-04-15'),
  'status' => 'active',
  'webform_id' => NULL,
];

$existing3 = $database->select('avt_post_applying_config', 'pac')
  ->fields('pac', ['id'])
  ->condition('post_code', $sample_post3['post_code'])
  ->execute()
  ->fetchField();

if ($existing3) {
  echo "Post configuration '{$sample_post3['post_code']}' already exists (ID: $existing3).\n";
}
else {
  try {
    $post_id3 = $post_service->savePostConfig($sample_post3);
    echo "✅ Created post configuration: {$sample_post3['post_code']} (ID: $post_id3)\n";
    echo "\n";
  }
  catch (\Exception $e) {
    echo "❌ Error creating research associate: " . $e->getMessage() . "\n";
  }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "Sample post configurations created successfully!\n";
echo str_repeat("=", 70) . "\n\n";

echo "Next steps:\n";
echo "1. Go to: /admin/content/opportunity/post-config\n";
echo "2. You should see all created posts listed\n";
echo "3. Click 'Edit' to modify department/faculty filters\n";
echo "4. Link to webform: post_doctoral_fellowship_pdf_pos\n";
echo "5. Test the form with automatic AJAX filtering\n";
echo "\n";

echo "To convert existing webform:\n";
echo "1. Rename these fields in 'post_doctoral_fellowship_pdf_pos':\n";
echo "   - 'post_applying_for_pdf' → 'post_applying_for'\n";
echo "   - 'department_applying_to_pdf' → 'department_applying_to'\n";
echo "   - 'proposed_faculty_mentor_pdf' → 'proposed_faculty_mentor'\n";
echo "2. Add PostApplyingHandler to the webform handlers\n";
echo "3. The system will auto-detect and enable AJAX filtering\n";
echo "\n";
