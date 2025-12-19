<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for updating faculty student count.
 */
class FacultyStudentCountController extends ControllerBase {

  /**
   * Update faculty current student count.
   */
  public function updateStudentCount(Request $request) {
    $current_user = $this->currentUser();
    
    // Security check
    if (!$current_user->hasRole('faculty')) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Access denied. Only faculty can update student count.',
      ], 403);
    }
    
    $content = json_decode($request->getContent(), TRUE);
    $student_count = isset($content['student_count']) ? (int) $content['student_count'] : NULL;
    
    if ($student_count === NULL || $student_count < 0 || $student_count > 20) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Invalid student count. Must be between 0 and 20.',
      ], 400);
    }
    
    try {
      // Load and update user
      $user = User::load($current_user->id());
      
      if (!$user->hasField('field_current_student_under_me')) {
        return new JsonResponse([
          'success' => FALSE,
          'message' => 'User field not found.',
        ], 500);
      }
      
      $user->set('field_current_student_under_me', $student_count);
      $user->save();
      
      // Get max capacity
      $config = $this->config('avt_internship.settings');
      $max_students = $config->get('max_students_per_faculty') ?: 6;
      $available = max(0, $max_students - $student_count);
      $is_over_capacity = $student_count > $max_students;
      
      // Log the update
      \Drupal::logger('avt_internship')->info('Faculty @uid updated current student count to @count', [
        '@uid' => $current_user->id(),
        '@count' => $student_count,
      ]);
      
      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Student count updated successfully.',
        'data' => [
          'current_count' => $student_count,
          'max_capacity' => $max_students,
          'available_slots' => $available,
          'is_over_capacity' => $is_over_capacity,
        ],
      ]);
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error updating student count: @error', [
        '@error' => $e->getMessage(),
      ]);
      
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'An error occurred while updating student count.',
      ], 500);
    }
  }
  
}
