<?php

/**
 * @file
 * Script to create test candidate users and submit test applications.
 * 
 * Usage: lando drush php:script scripts/create_test_applications.php
 */

use Drupal\Core\Database\Database;
use Drupal\user\Entity\User;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

// Get database connection
$database = Database::getConnection();
$now = time();

echo "========================================\n";
echo "Test Applications Generator\n";
echo "========================================\n\n";

// Step 1: Create test candidate users
$test_candidates = [
  [
    'name' => 'test_candidate_1',
    'mail' => 'candidate1@avtinstitute.example',
    'full_name' => 'Dr. Amit Kumar Singh',
  ],
  [
    'name' => 'test_candidate_2',
    'mail' => 'candidate2@avtinstitute.example',
    'full_name' => 'Dr. Priya Sharma',
  ],
  [
    'name' => 'test_candidate_3',
    'mail' => 'candidate3@avtinstitute.example',
    'full_name' => 'Dr. Rahul Verma',
  ],
  [
    'name' => 'test_candidate_4',
    'mail' => 'candidate4@avtinstitute.example',
    'full_name' => 'Dr. Neha Patel',
  ],
  [
    'name' => 'test_candidate_5',
    'mail' => 'candidate5@avtinstitute.example',
    'full_name' => 'Dr. Vikram Reddy',
  ],
];

echo "Step 1: Creating test candidate users...\n";
$candidate_uids = [];

foreach ($test_candidates as $candidate) {
  // Check if user already exists
  $existing = user_load_by_name($candidate['name']);
  
  if ($existing) {
    echo "  ⏭️  User '{$candidate['name']}' already exists (UID: {$existing->id()})\n";
    $candidate_uids[] = $existing->id();
    continue;
  }
  
  // Create new user
  $user = User::create([
    'name' => $candidate['name'],
    'mail' => $candidate['mail'],
    'pass' => 'Test@123',
    'status' => 1,
    'roles' => ['candidate'],
  ]);
  $user->save();
  
  echo "  ✅ Created user '{$candidate['name']}' (UID: {$user->id()})\n";
  $candidate_uids[] = $user->id();
}

echo "\n";

// Step 2: Get available posts for applications
echo "Step 2: Getting available posts...\n";

$posts = $database->select('avt_post_applying_config', 'p')
  ->fields('p')
  ->condition('status', 'active')
  ->condition('post_type', 'pdf')
  ->execute()
  ->fetchAll();

if (empty($posts)) {
  echo "  ❌ No active PDF posts found. Please run create_test_posts.php first.\n";
  exit(1);
}

echo "  Found " . count($posts) . " PDF posts\n\n";

// Step 3: Get departments and faculty for PDF applications
echo "Step 3: Getting departments and faculty...\n";

// Try to get some department terms
$departments = [];
try {
  $term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
  $dept_terms = $term_storage->loadByProperties(['vid' => 'department']);
  foreach ($dept_terms as $term) {
    $departments[$term->id()] = $term->getName();
  }
} catch (\Exception $e) {
  echo "  ⚠️  Could not load departments: " . $e->getMessage() . "\n";
}

if (empty($departments)) {
  // Use dummy department IDs
  $departments = [1 => 'Computer Science', 2 => 'Physics', 3 => 'Mathematics'];
  echo "  Using dummy department IDs\n";
} else {
  echo "  Found " . count($departments) . " departments\n";
}

// Get faculty users
$faculty_uids = [];
try {
  $faculty_users = \Drupal::entityTypeManager()->getStorage('user')
    ->loadByProperties(['roles' => 'faculty']);
  foreach ($faculty_users as $user) {
    $faculty_uids[$user->id()] = $user->getDisplayName();
  }
} catch (\Exception $e) {
  echo "  ⚠️  Could not load faculty: " . $e->getMessage() . "\n";
}

if (empty($faculty_uids)) {
  // Use dummy faculty IDs
  $faculty_uids = [1 => 'Admin', 2 => 'Faculty 1'];
  echo "  Using dummy faculty IDs\n";
} else {
  echo "  Found " . count($faculty_uids) . " faculty members\n";
}

echo "\n";

// Step 4: Create test applications
echo "Step 4: Creating test applications...\n";

$applications_created = 0;
$applications_skipped = 0;

// Sample application data
$sample_data = [
  [
    'research_area' => 'Machine Learning and Artificial Intelligence',
    'qualification' => 'Ph.D. in Computer Science',
    'experience' => '3 years post-doctoral research experience',
  ],
  [
    'research_area' => 'Quantum Computing',
    'qualification' => 'Ph.D. in Physics',
    'experience' => '2 years research fellowship',
  ],
  [
    'research_area' => 'Computational Mathematics',
    'qualification' => 'Ph.D. in Applied Mathematics',
    'experience' => '4 years academic experience',
  ],
  [
    'research_area' => 'Aerospace Engineering',
    'qualification' => 'Ph.D. in Aerospace Engineering',
    'experience' => '5 years industry R&D experience',
  ],
  [
    'research_area' => 'Signal Processing',
    'qualification' => 'Ph.D. in Electronics',
    'experience' => '3 years post-doctoral research',
  ],
];

$dept_ids = array_keys($departments);
$faculty_ids = array_keys($faculty_uids);

foreach ($posts as $post) {
  echo "\n  📝 Processing Post: {$post->post_code} - {$post->post_title}\n";
  
  // Determine how many applications to create based on post dates
  $is_closed = ($post->end_date < $now);
  $is_upcoming = ($post->start_date > $now);
  
  if ($is_upcoming) {
    echo "     Skipping - Post is upcoming (applications not open yet)\n";
    continue;
  }
  
  // Create 2-4 applications per post
  $num_apps = rand(2, min(4, count($candidate_uids)));
  $selected_candidates = array_rand(array_flip($candidate_uids), $num_apps);
  if (!is_array($selected_candidates)) {
    $selected_candidates = [$selected_candidates];
  }
  
  foreach ($selected_candidates as $candidate_uid) {
    // Check if application already exists
    $existing_app = $database->select('avt_post_candidate_applications', 'a')
      ->fields('a', ['id'])
      ->condition('candidate_uid', $candidate_uid)
      ->condition('post_config_id', $post->id)
      ->execute()
      ->fetchField();
    
    if ($existing_app) {
      echo "     ⏭️  Skipped: Application already exists for candidate UID {$candidate_uid}\n";
      $applications_skipped++;
      continue;
    }
    
    // Select random department and faculty
    $dept_tid = $dept_ids[array_rand($dept_ids)];
    $faculty_uid = $faculty_ids[array_rand($faculty_ids)];
    $sample = $sample_data[array_rand($sample_data)];
    
    // Generate a unique submission ID (we're not creating actual webform submissions here)
    // In real scenario, this would be the actual webform submission ID
    $dummy_submission_id = 1000 + $applications_created;
    
    // Determine application status - some random distribution
    $statuses = ['submitted', 'submitted', 'submitted', 'accepted', 'rejected'];
    $app_status = $statuses[array_rand($statuses)];
    
    // For closed posts, more likely to have reviewed applications
    if ($is_closed) {
      $statuses = ['submitted', 'accepted', 'accepted', 'rejected', 'rejected'];
      $app_status = $statuses[array_rand($statuses)];
    }
    
    // Set lifecycle status based on application status
    $lifecycle_status = 'waiting';
    if ($app_status === 'accepted') {
      $lifecycle_statuses = ['waiting', 'offer_sent', 'joined', 'completed'];
      $lifecycle_status = $lifecycle_statuses[array_rand($lifecycle_statuses)];
    }
    
    // Insert application record
    $database->insert('avt_post_candidate_applications')
      ->fields([
        'candidate_uid' => $candidate_uid,
        'post_config_id' => $post->id,
        'review_cycle_id' => NULL,
        'submission_id' => $dummy_submission_id,
        'application_status' => $app_status,
        'lifecycle_status' => $lifecycle_status,
        'can_reapply' => ($app_status === 'rejected') ? 1 : 0,
        'batch_name' => $post->batch_name,
        'department_tid' => $dept_tid,
        'faculty_uid' => $faculty_uid,
        'webform_id' => $post->webform_id,
        'applied_at' => $post->start_date + rand(86400, ($is_closed ? ($post->end_date - $post->start_date) : ($now - $post->start_date))),
        'notes' => "Test application - {$sample['research_area']}",
      ])
      ->execute();
    
    $status_icon = match($app_status) {
      'submitted' => '📨',
      'accepted' => '✅',
      'rejected' => '❌',
      default => '📋',
    };
    
    echo "     {$status_icon} Created application: Candidate UID {$candidate_uid} | Status: {$app_status}";
    if ($lifecycle_status !== 'waiting') {
      echo " | Lifecycle: {$lifecycle_status}";
    }
    echo "\n";
    
    $applications_created++;
  }
}

echo "\n========================================\n";
echo "Summary:\n";
echo "  Applications Created: {$applications_created}\n";
echo "  Applications Skipped: {$applications_skipped}\n";
echo "========================================\n";

// Show application statistics
echo "\nApplication Statistics by Post:\n";
echo str_repeat('-', 80) . "\n";
printf("%-15s %-30s %10s %10s %10s\n", 'Post Code', 'Title', 'Submitted', 'Accepted', 'Rejected');
echo str_repeat('-', 80) . "\n";

$stats = $database->query("
  SELECT 
    p.post_code,
    p.post_title,
    COUNT(CASE WHEN a.application_status = 'submitted' THEN 1 END) as submitted,
    COUNT(CASE WHEN a.application_status = 'accepted' THEN 1 END) as accepted,
    COUNT(CASE WHEN a.application_status = 'rejected' THEN 1 END) as rejected
  FROM avt_post_applying_config p
  LEFT JOIN avt_post_candidate_applications a ON p.id = a.post_config_id
  GROUP BY p.id
  ORDER BY p.start_date DESC
")->fetchAll();

foreach ($stats as $stat) {
  printf("%-15s %-30s %10d %10d %10d\n", 
    $stat->post_code,
    substr($stat->post_title, 0, 28),
    $stat->submitted,
    $stat->accepted,
    $stat->rejected
  );
}

echo "\n✨ Done! Visit /admin/content/opportunity/post-config to view applications.\n";
echo "   Test candidate login: test_candidate_1 / Test@123\n";
