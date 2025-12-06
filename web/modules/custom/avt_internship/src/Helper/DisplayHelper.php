<?php

namespace Drupal\avt_internship\Helper;

use Drupal\node\Entity\Node;

/**
 * General display helper class for internship application views.
 * 
 * Provides reusable display methods for various components like
 * multi-preference reviews, status badges, and other UI elements
 * that can be used across Faculty, Dean, and other dashboards.
 */
class DisplayHelper {

  /**
   * Build unified multi-preference faculty review display.
   * 
   * This method generates a consistent, visually organized display
   * of multi-preference reviews with color-coded fieldsets for each preference.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return string
   *   HTML markup for the multi-preference review display.
   */
  public static function buildReviewDisplay($submission_id) {
    if (!$submission_id) {
      return '<p>Unable to load multi-preference reviews.</p>';
    }

    // Load submission to get all preferences
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $submission = $storage->load($submission_id);
    
    if (!$submission) {
      return '<p>Unable to load submission data.</p>';
    }
    
    $data = $submission->getData();
    
    // Get all preferences from submission
    $all_preferences = [];
    if (!empty($data['first_preference'])) {
      $all_preferences[1] = $data['first_preference'];
    }
    if (!empty($data['second_preference'])) {
      $all_preferences[2] = $data['second_preference'];
    }
    if (!empty($data['third_preference'])) {
      $all_preferences[3] = $data['third_preference'];
    }
    
    $total_preferences = count($all_preferences);
    
    if ($total_preferences === 0) {
      return '
      <div class="faculty-status-display">
        <h4>🎯 Multi-Preference Faculty Reviews</h4>
        <div class="alert alert-info" style="background-color: #d1ecf1; border: 1px solid #17a2b8; padding: 15px; border-radius: 5px;">
          <p style="margin: 0;">No preferences selected for this application.</p>
        </div>
      </div>';
    }

    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    $faculty_reviews = $multi_pref_service->getSubmissionReviews($submission_id);

    // Build output with improved styling
    $output = '<div class="faculty-status-display multi-preference-reviews">';
    $output .= '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; margin-bottom: 0;">';
    $output .= '<h4 style="margin: 0; font-size: 1.5em; font-weight: 600;">🎯 Multi-Preference Review</h4>';
    $output .= '<p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 0.95em;">This student selected ' . $total_preferences . ' preference' . ($total_preferences != 1 ? 's' : '') . '. Please review each preference independently below.</p>';
    $output .= '</div>';
    
    $output .= '<div style="background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px;">';
    
    // Loop through all preferences (not just reviewed ones)
    $pref_labels = [1 => '1st', 2 => '2nd', 3 => '3rd'];
    
    foreach ($all_preferences as $pref_num => $topic_id) {
      $pref_label = $pref_labels[$pref_num] ?? $pref_num . 'th';
      
      // Different colors for each preference
      $border_colors = [1 => '#28a745', 2 => '#007bff', 3 => '#ffc107'];
      $bg_colors = [1 => '#d4edda', 2 => '#d1ecf1', 3 => '#fff3cd'];
      $border_color = $border_colors[$pref_num] ?? '#6c757d';
      $bg_color = $bg_colors[$pref_num] ?? '#e9ecef';
      
      $output .= '<fieldset style="margin-bottom: 25px; padding: 0; border: 3px solid ' . $border_color . '; border-radius: 8px; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">';
      $output .= '<legend style="background: ' . $border_color . '; color: white; padding: 10px 20px; border-radius: 6px; font-weight: 600; font-size: 1.1em; margin-left: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">';
      $output .= '📋 ' . $pref_label . ' Preference (#' . $pref_num . ' of ' . $total_preferences . ')';
      $output .= '</legend>';
      
      $output .= '<div style="padding: 20px;">';
      
      // Check if this preference has been reviewed
      if (isset($faculty_reviews[$pref_num]) && !empty($faculty_reviews[$pref_num])) {
        foreach ($faculty_reviews[$pref_num] as $review) {
          $topic_name = htmlspecialchars($review['topic_title'] ?? 'Unknown Topic');
          $faculty_name = htmlspecialchars($review['faculty_name'] ?? 'Unknown Faculty');
          $status = $review['review_status'] ?? 'pending';
          $review_date = $review['reviewed_at'] ?? '';
          $comments = $review['comments'] ?? '';
          $priority = $review['selection_priority'] ?? '';

          $status_icons = [
            'accept' => '✅',
            'reject' => '❌',
            'pending' => '⏳'
          ];

          $status_colors = [
            'accept' => '#28a745',
            'reject' => '#dc3545',
            'pending' => '#ffc107'
          ];

          $status_labels = [
            'accept' => 'Accepted',
            'reject' => 'Rejected',
            'pending' => 'Pending Review'
          ];

          $icon = $status_icons[$status] ?? '⏳';
          $label = $status_labels[$status] ?? 'Unknown';
          $color = $status_colors[$status] ?? '#6c757d';

          $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">';
          $output .= '<div><strong>📚 Topic:</strong><br><span style="color: #495057; font-size: 1.05em;">' . $topic_name . '</span></div>';
          $output .= '<div><strong>👨‍🏫 Faculty:</strong><br><span style="color: #495057; font-size: 1.05em;">' . $faculty_name . '</span></div>';
          $output .= '</div>';
          
          $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">';
          $output .= '<div><strong>Review Status:</strong><br><span style="background: ' . $color . '; color: white; padding: 6px 16px; border-radius: 20px; font-size: 0.95em; display: inline-block; margin-top: 5px;">' . $icon . ' ' . $label . '</span></div>';
          
          if ($priority) {
            $output .= '<div><strong>🎯 Priority Ranking:</strong><br><span style="background: #28a745; color: white; padding: 6px 16px; border-radius: 20px; font-weight: bold; font-size: 1.1em; display: inline-block; margin-top: 5px;">#' . htmlspecialchars($priority) . '</span> <span style="color: #666; font-size: 0.85em; display: block; margin-top: 3px;">Lower = Higher priority</span></div>';
          } else {
            $output .= '<div></div>';
          }
          $output .= '</div>';
          
          if ($review_date) {
            // Check if it's a Unix timestamp (numeric)
            if (is_numeric($review_date)) {
              $formatted_date = date('F j, Y \a\t g:i A', $review_date);
            } else {
              $formatted_date = date('F j, Y \a\t g:i A', strtotime($review_date));
            }
            $output .= '<div style="margin-bottom: 15px;"><strong>📅 Reviewed:</strong> <span style="color: #495057;">' . htmlspecialchars($formatted_date) . '</span></div>';
          }
          
          if ($comments) {
            $output .= '<div style="margin-top: 15px; padding: 15px; background: ' . $bg_color . '; border-left: 4px solid ' . $border_color . '; border-radius: 4px;">';
            $output .= '<strong style="display: block; margin-bottom: 8px; color: ' . $border_color . ';">💬 Comments for this Topic:</strong>';
            $output .= '<div style="color: #495057; line-height: 1.6;">' . nl2br(htmlspecialchars($comments)) . '</div>';
            $output .= '</div>';
          }
        }
      } else {
        // No review yet for this preference - load topic info
        $topic = Node::load($topic_id);
        $topic_name = $topic ? htmlspecialchars($topic->getTitle()) : 'Unknown Topic';
        $topic_owner = $topic ? $topic->getOwner()->getDisplayName() : 'Unknown Faculty';
        
        $output .= '<div style="margin-bottom: 15px;"><strong>📚 Topic:</strong><br><span style="color: #495057; font-size: 1.05em;">' . $topic_name . '</span></div>';
        $output .= '<div style="margin-bottom: 15px;"><strong>👨‍🏫 Faculty Owner:</strong><br><span style="color: #495057; font-size: 1.05em;">' . htmlspecialchars($topic_owner) . '</span></div>';
        $output .= '<div class="alert alert-warning" style="background-color: #fff3cd; border: 2px solid #ffc107; padding: 15px; margin: 10px 0 0 0; border-radius: 6px; display: flex; align-items: center; gap: 10px;">';
        $output .= '<span style="font-size: 2em;">⏳</span>';
        $output .= '<p style="margin: 0; color: #856404; font-weight: 500;">No faculty review yet for this preference.</p>';
        $output .= '</div>';
      }
      
      $output .= '</div>'; // Close padding div
      $output .= '</fieldset>';
    }
    
    $output .= '</div>'; // Close background div
    $output .= '</div>'; // Close main container
    
    return $output;
  }

}
