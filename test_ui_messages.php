<?php
$controller = \Drupal::service('class_resolver')->getInstanceFromDefinition(\Drupal\avt_internship\Controller\FacultyDashboardController::class);
$reflection = new \ReflectionClass($controller);
$method = $reflection->getMethod('canFacultyReview');
$method->setAccessible(TRUE);

$submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load(139);
$data = $submission->getData();

// Test with phdfaculty (uid 9) - should have 1 pending
$result = $method->invoke($controller, 139, 9, $data);

echo "=== phdfaculty (uid 9) Review Status ===\n";
echo "Total topics assigned: " . $result['total_faculty_topics'] . "\n";
echo "Pending count: " . $result['pending_count'] . "\n";
echo "Reviewed: " . ($result['total_faculty_topics'] - $result['pending_count']) . "\n";

if (!$result['all_preferences_reviewed']) {
  echo "\n📝 Message that will appear:\n";
  echo "⏳ Pending Review: You have reviewed " . ($result['total_faculty_topics'] - $result['pending_count']) . " of " . $result['total_faculty_topics'] . " preference" . ($result['total_faculty_topics'] != 1 ? 's' : '') . ". ";
  echo $result['pending_count'] . " preference" . ($result['pending_count'] != 1 ? 's' : '') . " still need" . ($result['pending_count'] == 1 ? 's' : '') . " your review.\n";
}

// Test with summerfaculty (uid 7) - should be complete
echo "\n=== summerfaculty (uid 7) Review Status ===\n";
$result2 = $method->invoke($controller, 139, 7, $data);
echo "Total topics assigned: " . $result2['total_faculty_topics'] . "\n";
echo "Pending count: " . $result2['pending_count'] . "\n";

if ($result2['all_preferences_reviewed']) {
  echo "\n✅ Message that will appear:\n";
  echo "✅ Review Complete: You have reviewed all " . $result2['total_faculty_topics'] . " preference" . ($result2['total_faculty_topics'] != 1 ? 's' : '') . " assigned to you.\n";
}
