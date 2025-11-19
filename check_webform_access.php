<?php

/**
 * Check webform access settings for test_faculty user
 */

use Drupal\webform\Entity\Webform;
use Drupal\user\Entity\User;

// Find the Summer Internship webform
$webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
$target_webform = NULL;

foreach ($webforms as $id => $wf) {
  if (stripos($wf->label(), 'Summer Internship') !== false && stripos($wf->label(), '2026') !== false) {
    echo "Found webform: " . $id . " - " . $wf->label() . PHP_EOL;
    $target_webform = $wf;
    break;
  }
}

if (!$target_webform) {
  echo "Webform not found!" . PHP_EOL;
  exit;
}

echo "\n=== WEBFORM DETAILS ===" . PHP_EOL;
echo "Webform ID: " . $target_webform->id() . PHP_EOL;
echo "Webform Title: " . $target_webform->label() . PHP_EOL;

echo "\n=== ACCESS RULES ===" . PHP_EOL;
$access_rules = $target_webform->getAccessRules();
print_r($access_rules);

echo "\n=== CHECKING test_faculty USER ===" . PHP_EOL;
$users = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['name' => 'test_faculty']);
if ($users) {
  $user = reset($users);
  echo "User ID: " . $user->id() . PHP_EOL;
  echo "User Name: " . $user->getAccountName() . PHP_EOL;
  echo "User Email: " . $user->getEmail() . PHP_EOL;
  echo "User Roles: " . implode(', ', $user->getRoles()) . PHP_EOL;
  
  echo "\n=== ACCESS CHECK ===" . PHP_EOL;
  $has_access = $target_webform->access('submission_view_any', $user);
  echo "Has submission_view_any access: " . ($has_access ? "YES ✓" : "NO ✗") . PHP_EOL;
  
  // Check what gives access
  if ($has_access) {
    echo "\n=== WHY DOES USER HAVE ACCESS? ===" . PHP_EOL;
    
    // Check roles
    if (!empty($access_rules['view_any']['roles'])) {
      echo "Roles with access: " . implode(', ', $access_rules['view_any']['roles']) . PHP_EOL;
      $user_roles = $user->getRoles();
      $matching_roles = array_intersect($user_roles, $access_rules['view_any']['roles']);
      if (!empty($matching_roles)) {
        echo "User has matching roles: " . implode(', ', $matching_roles) . " ✓" . PHP_EOL;
      }
    }
    
    // Check users
    if (!empty($access_rules['view_any']['users'])) {
      echo "Users with access: " . implode(', ', $access_rules['view_any']['users']) . PHP_EOL;
      if (in_array($user->id(), $access_rules['view_any']['users'])) {
        echo "User ID {$user->id()} is directly assigned ✓" . PHP_EOL;
      }
    }
    
    // Check permissions
    if (!empty($access_rules['view_any']['permissions'])) {
      echo "Permissions required: " . implode(', ', $access_rules['view_any']['permissions']) . PHP_EOL;
    }
  }
  
  // Check topics
  echo "\n=== CHECKING FACULTY TOPICS ===" . PHP_EOL;
  $query = \Drupal::entityQuery('node')
    ->condition('type', 'internship_topic')
    ->condition('uid', $user->id())
    ->accessCheck(FALSE);
  $nids = $query->execute();
  
  echo "Topics created by this faculty: " . count($nids) . PHP_EOL;
  if (!empty($nids)) {
    $topics = \Drupal\node\Entity\Node::loadMultiple($nids);
    foreach ($topics as $topic) {
      echo "  - " . $topic->getTitle() . " (ID: " . $topic->id() . ")" . PHP_EOL;
    }
  }
  
  // Check submissions
  echo "\n=== CHECKING SUBMISSIONS ===" . PHP_EOL;
  $submission_query = \Drupal::entityTypeManager()->getStorage('webform_submission')
    ->getQuery()
    ->condition('webform_id', $target_webform->id())
    ->accessCheck(FALSE);
  $submission_ids = $submission_query->execute();
  
  echo "Total submissions for this webform: " . count($submission_ids) . PHP_EOL;
  
  if (!empty($submission_ids)) {
    echo "\n=== ANALYZING FIRST 3 SUBMISSIONS ===" . PHP_EOL;
    $sample_ids = array_slice($submission_ids, 0, 3);
    $submissions = \Drupal::entityTypeManager()->getStorage('webform_submission')->loadMultiple($sample_ids);
    
    foreach ($submissions as $submission) {
      echo "\nSubmission ID: " . $submission->id() . PHP_EOL;
      $data = $submission->getData();
      
      // Check supervisor field
      if (isset($data['faculty_supervisor'])) {
        echo "  Faculty Supervisor: " . print_r($data['faculty_supervisor'], true);
      }
      
      // Check topic fields
      $topic_fields = ['topic_choice_1', 'topic_choice_2', 'topic_choice_3', 
                      'preferred_topic_1', 'preferred_topic_2', 'preferred_topic_3'];
      foreach ($topic_fields as $field) {
        if (isset($data[$field])) {
          echo "  {$field}: " . print_r($data[$field], true);
        }
      }
    }
  }
  
} else {
  echo "test_faculty user not found!" . PHP_EOL;
}

echo "\n=== DONE ===" . PHP_EOL;
