<?php

namespace Drupal\avt_internship\Helper;

use Drupal\node\Entity\Node;
use Drupal\Core\Render\Markup;

/**
 * General helper class for internship application functionality.
 * 
 * Provides reusable methods for various internship-related operations like
 * multi-preference reviews, status badges, display formatting, and other utilities
 * that can be used across Faculty, Dean, Student, and Admin dashboards.
 */
class InternshipHelper {

  /**
   * Build unified faculty review display for any internship type.
   * 
   * This method automatically detects the internship type (summer vs regular)
   * and generates an appropriate, visually organized display of faculty reviews.
   * For summer internships: shows multi-preference reviews with color-coded cards.
   * For regular internships: shows single topic review with professional styling.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int|null $filter_faculty_uid
   *   Optional. Filter to show only reviews by this faculty user ID.
   *   Used for faculty dashboards. NULL shows all reviews (for Dean/Admin).
   *
   * @return string
   *   HTML markup for the faculty review display.
   */
  public static function buildReviewDisplay($submission_id, $filter_faculty_uid = NULL) {
    if (!$submission_id) {
      return Markup::create('<p>Unable to load faculty reviews.</p>');
    }

    // Load submission to get all data
    $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $submission = $storage->load($submission_id);
    
    if (!$submission) {
      return Markup::create('<p>Unable to load submission data.</p>');
    }
    
    $data = $submission->getData();
    // echo '<pre>';
    // print_r($data);
    // echo '</pre>';
    // Auto-detect internship type based on webform ID
    $webform_id = $submission->getWebform()->id();
    $is_summer = ($webform_id === 'application_for_iist_summer_inte');
    
    // Route to appropriate display method
    if ($is_summer) {
      return self::buildMultiPreferenceDisplay($submission, $data, $filter_faculty_uid);
    } else {
      return self::buildSingleTopicDisplay($submission, $data, $filter_faculty_uid);
    }
  }

  /**
   * Build display for summer internships (multi-preference).
   */
  private static function buildMultiPreferenceDisplay($submission, $data, $filter_faculty_uid = NULL) {
    $submission_id = $submission->id();
    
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
    
    // If filtering by faculty, only show preferences that belong to them
    if ($filter_faculty_uid) {
      $faculty_preferences = [];
      foreach ($all_preferences as $pref_num => $topic_id) {
        $topic = Node::load($topic_id);
        if ($topic && $topic->getOwnerId() == $filter_faculty_uid) {
          $faculty_preferences[$pref_num] = $topic_id;
        }
      }
      $all_preferences = $faculty_preferences;
    }
    
    if (count($all_preferences) === 0) {
      $message = $filter_faculty_uid ? 
        'No preferences selected for your topics in this application.' :
        'No preferences selected for this application.';
      return '
      <div class="faculty-status-display">
        <h4>📋 Multi-Preference Faculty Reviews</h4>
        <div class="alert alert-info" style="background-color: #d1ecf1; border: 1px solid #17a2b8; padding: 15px; border-radius: 5px;">
          <p style="margin: 0;">' . $message . '</p>
        </div>
      </div>';
    }

    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    $faculty_reviews = $multi_pref_service->getSubmissionReviews($submission_id);

    // Build output with professional corporate styling
    $output = '<div class="faculty-status-display multi-preference-reviews">';
    $output .= '<div style="background: #495057; color: white; padding: 20px; border-radius: 8px 8px 0 0; margin-bottom: 0; border-bottom: 3px solid #343a40;">';
    $output .= '<h4 style="margin: 0; font-size: 1.5em; font-weight: 600;color:#FFFFFF">📋 Multi-Preference Review</h4>';
    $output .= '<p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 0.95em;">This student selected ' . $total_preferences . ' preference' . ($total_preferences != 1 ? 's' : '') . '. Please review each preference independently below.</p>';
    $output .= '</div>';
    
    $output .= '<div style="background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px;">';
    
    // Loop through all preferences (not just reviewed ones)
    $pref_labels = [1 => '1st', 2 => '2nd', 3 => '3rd'];
    
    foreach ($all_preferences as $pref_num => $topic_id) {
      $pref_label = $pref_labels[$pref_num] ?? $pref_num . 'th';
      
      // Corporate gray styling for each preference
      $border_colors = [1 => '#6c757d', 2 => '#6c757d', 3 => '#6c757d'];
      $bg_colors = [1 => '#f8f9fa', 2 => '#f8f9fa', 3 => '#f8f9fa'];
      $border_color = $border_colors[$pref_num] ?? '#6c757d';
      $bg_color = $bg_colors[$pref_num] ?? '#e9ecef';
      
      $output .= '<fieldset style="margin-bottom: 25px; padding: 0; border: 2px solid #dee2e6; border-left: 4px solid #6c757d; border-radius: 8px; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">';
      $output .= '<legend style="background: #6c757d; color: white; padding: 10px 20px; border-radius: 6px; font-weight: 600; font-size: 1.1em; margin-left: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
      $output .= '📄 ' . $pref_label . ' Preference (#' . $pref_num . ' of ' . $total_preferences . ')';
      $output .= '</legend>';
      
      $output .= '<div style="padding: 20px;">';
      
      // Check if this preference has been reviewed
      if (isset($faculty_reviews[$pref_num]) && !empty($faculty_reviews[$pref_num])) {
        foreach ($faculty_reviews[$pref_num] as $review) {
          // If filtering by faculty, skip reviews by other faculty
          if ($filter_faculty_uid && isset($review['faculty_uid']) && $review['faculty_uid'] != $filter_faculty_uid) {
            continue;
          }
          
          $topic_name = htmlspecialchars($review['topic_title'] ?? 'Unknown Topic');
          $faculty_name = htmlspecialchars($review['faculty_name'] ?? 'Unknown Faculty');
          $status = $review['review_status'] ?? 'pending';
          $review_date = $review['reviewed_at'] ?? '';
          $comments = $review['faculty_comments'] ?? '';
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

          // Build professional card layout
          $output .= '<div style="background: white; border-radius: 8px; padding: 0; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
          
          // Header section with topic and faculty
          $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
          $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
          $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">📚 Topic</div><div style="font-size: 1.05em; font-weight: 600;">' . $topic_name . '</div></div>';
          $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Faculty</div><div style="font-size: 1.05em; font-weight: 600;">' . $faculty_name . '</div></div>';
          $output .= '</div></div>';
          
          // Status and priority section
          $output .= '<div style="padding: 20px; background: #f8f9fa; border-bottom: 1px solid #dee2e6;">';
          $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: center;">';
          
          // Status badge
          $output .= '<div>';
          $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Review Status</div>';
          $output .= '<span style="background: ' . $color . '; color: white; padding: 10px 24px; border-radius: 4px; font-size: 1.05em; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.12);">';
          $output .= '<span style="font-size: 1.2em;">' . $icon . '</span> ' . $label;
          $output .= '</span></div>';
          
          // Priority ranking
          if ($priority) {
            $output .= '<div>';
            $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">🎯 Priority Ranking</div>';
            $output .= '<div style="display: flex; align-items: center; gap: 12px;">';
            $output .= '<span style="background: #495057; color: white; padding: 8px 20px; border-radius: 4px; font-weight: bold; font-size: 1.3em; display: inline-block; box-shadow: 0 1px 3px rgba(0,0,0,0.12); border: 2px solid #343a40;">#' . htmlspecialchars($priority) . '</span>';
            $output .= '<span style="color: #6c757d; font-size: 0.85em; line-height: 1.3;">Lower number<br>= Higher priority</span>';
            $output .= '</div></div>';
          } else {
            $output .= '<div></div>';
          }
          
          $output .= '</div></div>';
          
          // Review date
          if ($review_date) {
            // Check if it's a Unix timestamp (numeric)
            if (is_numeric($review_date)) {
              $formatted_date = date('F j, Y \a\t g:i A', $review_date);
            } else {
              $formatted_date = date('F j, Y \a\t g:i A', strtotime($review_date));
            }
            $output .= '<div style="padding: 12px 20px; background: white; border-top: 1px solid #e9ecef; display: flex; align-items: center; gap: 10px; color: #495057;">';
            $output .= '<span style="font-size: 1.2em;">📅</span>';
            $output .= '<span style="font-weight: 600; color: #6c757d;">Reviewed on:</span>';
            $output .= '<span>' . htmlspecialchars($formatted_date) . '</span>';
            $output .= '</div>';
          }
          
          // Comments section - always show
          $output .= '<div style="padding: 20px; background: white; border-top: 1px solid #e9ecef;">';
          $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 8px;">';
          $output .= '<span style="font-size: 1.5em;">💬</span> Faculty Comments';
          $output .= '</div>';
          $comment_text = $comments ? nl2br(htmlspecialchars($comments)) : '<em style="color: #868e96;">No comments provided</em>';
          $output .= '<div style="background: #f8f9fa; padding: 15px 20px; border-radius: 4px; border-left: 4px solid #6c757d; color: #495057; line-height: 1.7; font-size: 0.95em; border: 1px solid #dee2e6;">' . $comment_text . '</div>';
          $output .= '</div>';
          
          // Dean Decision section - show if dean has reviewed
          $dean_decision = $review['dean_decision'] ?? NULL;
          $dean_comments = $review['dean_comments'] ?? '';
          $dean_reviewed_at = $review['dean_reviewed_at'] ?? '';
          
          if ($dean_decision) {
            $dean_status_icons = [
              'approved' => '✅',
              'rejected' => '❌',
            ];
            
            $dean_status_colors = [
              'approved' => '#28a745',
              'rejected' => '#dc3545',
            ];
            
            $dean_status_labels = [
              'approved' => 'Approved',
              'rejected' => 'Rejected',
            ];
            
            $dean_icon = $dean_status_icons[$dean_decision] ?? '⏳';
            $dean_label = $dean_status_labels[$dean_decision] ?? 'Unknown';
            $dean_color = $dean_status_colors[$dean_decision] ?? '#6c757d';
            
            $output .= '<div style="padding: 20px; background: #e7f3ff; border-top: 3px solid #007bff;">';
            $output .= '<div style="font-size: 0.75em; color: #0056b3; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 8px;">';
            $output .= '<span style="font-size: 1.5em;">👨‍💼</span> Dean SA Decision';
            $output .= '</div>';
            
            // Dean status badge
            $output .= '<div style="margin-bottom: 15px;">';
            $output .= '<span style="background: ' . $dean_color . '; color: white; padding: 10px 24px; border-radius: 4px; font-size: 1.05em; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.12);">';
            $output .= '<span style="font-size: 1.2em;">' . $dean_icon . '</span> ' . $dean_label;
            $output .= '</span>';
            
            // Dean review date
            if ($dean_reviewed_at) {
              $dean_formatted_date = date('F j, Y \a\t g:i A', $dean_reviewed_at);
              $output .= '<span style="margin-left: 15px; color: #495057; font-size: 0.9em;"><span style="font-weight: 600;">Reviewed:</span> ' . htmlspecialchars($dean_formatted_date) . '</span>';
            }
            $output .= '</div>';
            
            // Dean comments
            if ($dean_comments) {
              $output .= '<div style="font-size: 0.75em; color: #0056b3; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Dean Comments</div>';
              $output .= '<div style="background: white; padding: 15px 20px; border-radius: 4px; border-left: 4px solid #007bff; color: #495057; line-height: 1.7; font-size: 0.95em; border: 1px solid #b8daff;">' . nl2br(htmlspecialchars($dean_comments)) . '</div>';
            }
            
            $output .= '</div>';
          }
          
          $output .= '</div>'; // Close card
        }
      } else {
        // No review yet for this preference - load topic info
        $topic = Node::load($topic_id);
        $topic_name = $topic ? htmlspecialchars($topic->getTitle()) : 'Unknown Topic';
        $topic_owner = $topic ? $topic->getOwner()->getDisplayName() : 'Unknown Faculty';
        
        // Pending review card
        $output .= '<div style="background: white; border-radius: 8px; padding: 0; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
        
        $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
        $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
        $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">📚 Topic</div><div style="font-size: 1.05em; font-weight: 600;">' . $topic_name . '</div></div>';
        $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Faculty Owner</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($topic_owner) . '</div></div>';
        $output .= '</div></div>';
        
        $output .= '<div style="padding: 30px; text-align: center; background: #f8f9fa; border-top: 1px solid #dee2e6;">';
        $output .= '<div style="font-size: 3em; margin-bottom: 15px; color: #adb5bd;">⏳</div>';
        $output .= '<p style="margin: 0; color: #6c757d; font-weight: 600; font-size: 1.1em;">Pending Faculty Review</p>';
        $output .= '<p style="margin: 8px 0 0 0; color: #868e96; font-size: 0.9em;">This preference has not been reviewed yet.</p>';
        $output .= '</div>';
        
        $output .= '</div>';
      }
      
      $output .= '</div>'; // Close padding div
      $output .= '</fieldset>';
    }
    
    $output .= '</div>'; // Close background div
    $output .= '</div>'; // Close main container
    
    return Markup::create($output);
  }

  /**
   * Build display for regular internships (single topic or supervisor-based).
   */
  private static function buildSingleTopicDisplay($submission, $data, $filter_faculty_uid = NULL) {
    $submission_id = $submission->id();
    
    // Check for faculty_supervisor field (used in PhD/visiting/year-round internships)
    $supervisor_uid = $data['faculty_supervisor'] ?? NULL;
    
    // If supervisor-based internship
    if ($supervisor_uid) {
      // Check if this supervisor matches the filtered faculty
      if ($filter_faculty_uid && $supervisor_uid != $filter_faculty_uid) {
        return Markup::create('
        <div class="faculty-status-display">
          <h4>📋 Faculty Review</h4>
          <div class="alert alert-info" style="background-color: #d1ecf1; border: 1px solid #17a2b8; padding: 15px; border-radius: 5px;">
            <p style="margin: 0;">This application is not assigned to you as supervisor.</p>
          </div>
        </div>');
      }
      
      // Build supervisor-based display
      return self::buildSupervisorReviewDisplay($submission, $data, $supervisor_uid);
    }
    
    // Try different possible field names for topic selection (summer internships)
    $topic_id = $data['topic_selection'] ?? $data['selected_topic'] ?? $data['topic'] ?? NULL;
    
    // For regular internships without topic selection or supervisor
    if (!$topic_id) {
      // Check if faculty has been assigned to review this submission
      $faculty_uid = $data['faculty_uid'] ?? $data['assigned_faculty'] ?? NULL;
      
      // If filtering and this isn't their assignment, return
      if ($filter_faculty_uid && $faculty_uid && $faculty_uid != $filter_faculty_uid) {
        return Markup::create('
        <div class="faculty-status-display">
          <h4>📋 Faculty Review</h4>
          <div class="alert alert-info" style="background-color: #d1ecf1; border: 1px solid #17a2b8; padding: 15px; border-radius: 5px;">
            <p style="margin: 0;">This application is not assigned to you.</p>
          </div>
        </div>');
      }
      
      // Build display without topic information
      return self::buildGenericReviewDisplay($submission, $data, $filter_faculty_uid);
    }
    
    $topic = Node::load($topic_id);
    if (!$topic) {
      return Markup::create('<p>Unable to load topic information.</p>');
    }
    
    // Check if this topic belongs to the filtered faculty
    if ($filter_faculty_uid && $topic->getOwnerId() != $filter_faculty_uid) {
      return Markup::create('
      <div class="faculty-status-display">
        <h4>📋 Faculty Review</h4>
        <div class="alert alert-info" style="background-color: #d1ecf1; border: 1px solid #17a2b8; padding: 15px; border-radius: 5px;">
          <p style="margin: 0;">This topic is not assigned to you.</p>
        </div>
      </div>');
    }
    
    $topic_title = htmlspecialchars($topic->getTitle());
    $faculty_owner = $topic->getOwner()->getDisplayName();
    
    // Get faculty review status from custom table
    $database = \Drupal::database();
    $review = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['review_status', 'faculty_comments', 'selection_priority', 'reviewed_at'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetch();
    
    $faculty_status = $review ? $review->review_status : '';
    $faculty_comments = $review ? $review->faculty_comments : '';
    $faculty_priority = $review ? $review->selection_priority : '';
    $reviewed_at = $review ? $review->reviewed_at : '';
    
    $status_icons = [
      'accept' => '✅',
      'reject' => '❌',
      '' => '⏳'
    ];
    
    $status_colors = [
      'accept' => '#28a745',
      'reject' => '#dc3545',
      '' => '#ffc107'
    ];
    
    $status_labels = [
      'accept' => 'Accepted',
      'reject' => 'Rejected',
      '' => 'Pending Review'
    ];
    
    $icon = $status_icons[$faculty_status] ?? '⏳';
    $label = $status_labels[$faculty_status] ?? 'Pending Review';
    $color = $status_colors[$faculty_status] ?? '#ffc107';
    
    // Build professional single-topic display
    $output = '<div class="faculty-status-display">';
    $output .= '<div style="background: #495057; color: white; padding: 20px; border-radius: 8px 8px 0 0; margin-bottom: 0; border-bottom: 3px solid #343a40;">';
    $output .= '<h4 style="margin: 0; font-size: 1.5em; font-weight: 600; color: #FFFFFF;">📋 Faculty Review</h4>';
    $output .= '<p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 0.95em;">Review details for the selected topic.</p>';
    $output .= '</div>';
    
    $output .= '<div style="background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px;">';
    
    // Main review card
    if ($faculty_status) {
      // Reviewed status
      $output .= '<div style="background: white; border-radius: 8px; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
      
      // Header with topic and faculty
      $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">📚 Topic</div><div style="font-size: 1.05em; font-weight: 600;">' . $topic_title . '</div></div>';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Faculty</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($faculty_owner) . '</div></div>';
      $output .= '</div></div>';
      
      // Status and priority section
      $output .= '<div style="padding: 20px; background: #f8f9fa; border-bottom: 1px solid #dee2e6;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: center;">';
      
      // Status badge
      $output .= '<div>';
      $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Review Status</div>';
      $output .= '<span style="background: ' . $color . '; color: white; padding: 10px 24px; border-radius: 4px; font-size: 1.05em; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.12);">';
      $output .= '<span style="font-size: 1.2em;">' . $icon . '</span> ' . $label;
      $output .= '</span></div>';
      
      // Priority ranking
      if ($faculty_priority) {
        $output .= '<div>';
        $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">🎯 Priority Ranking</div>';
        $output .= '<div style="display: flex; align-items: center; gap: 12px;">';
        $output .= '<span style="background: #495057; color: white; padding: 8px 20px; border-radius: 4px; font-weight: bold; font-size: 1.3em; display: inline-block; box-shadow: 0 1px 3px rgba(0,0,0,0.12); border: 2px solid #343a40;">#' . htmlspecialchars($faculty_priority) . '</span>';
        $output .= '<span style="color: #6c757d; font-size: 0.85em; line-height: 1.3;">Lower number<br>= Higher priority</span>';
        $output .= '</div></div>';
      } else {
        $output .= '<div></div>';
      }
      
      $output .= '</div></div>';
      
      // Review date
      if ($reviewed_at) {
        if (is_numeric($reviewed_at)) {
          $formatted_date = date('F j, Y \a\t g:i A', $reviewed_at);
        } else {
          $formatted_date = date('F j, Y \a\t g:i A', strtotime($reviewed_at));
        }
        $output .= '<div style="padding: 12px 20px; background: white; border-top: 1px solid #e9ecef; display: flex; align-items: center; gap: 10px; color: #495057;">';
        $output .= '<span style="font-size: 1.2em;">📅</span>';
        $output .= '<span style="font-weight: 600; color: #6c757d;">Reviewed on:</span>';
        $output .= '<span>' . htmlspecialchars($formatted_date) . '</span>';
        $output .= '</div>';
      }
      
      // Comments section - always show
      $output .= '<div style="padding: 20px; background: white; border-top: 1px solid #e9ecef;">';
      $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 8px;">';
      $output .= '<span style="font-size: 1.5em;">💬</span> Faculty Comments';
      $output .= '</div>';
      $comment_text = $faculty_comments ? nl2br(htmlspecialchars($faculty_comments)) : '<em style="color: #868e96;">No comments provided</em>';
      $output .= '<div style="background: #f8f9fa; padding: 15px 20px; border-radius: 4px; border-left: 4px solid #6c757d; color: #495057; line-height: 1.7; font-size: 0.95em; border: 1px solid #dee2e6;">' . $comment_text . '</div>';
      $output .= '</div>';
      
      $output .= '</div>'; // Close card
      
    } else {
      // Pending review
      $output .= '<div style="background: white; border-radius: 8px; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
      
      $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">📚 Topic</div><div style="font-size: 1.05em; font-weight: 600;">' . $topic_title . '</div></div>';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Faculty Owner</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($faculty_owner) . '</div></div>';
      $output .= '</div></div>';
      
      $output .= '<div style="padding: 30px; text-align: center; background: #f8f9fa; border-top: 1px solid #dee2e6;">';
      $output .= '<div style="font-size: 3em; margin-bottom: 15px; color: #adb5bd;">⏳</div>';
      $output .= '<p style="margin: 0; color: #6c757d; font-weight: 600; font-size: 1.1em;">Pending Faculty Review</p>';
      $output .= '<p style="margin: 8px 0 0 0; color: #868e96; font-size: 0.9em;">This application has not been reviewed yet.</p>';
      $output .= '</div>';
      
      $output .= '</div>';
    }
    
    $output .= '</div>'; // Close background div
    $output .= '</div>'; // Close main container
    
    return Markup::create($output);
  }

  /**
   * Build supervisor-based review display for internships with faculty_supervisor field.
   * Used for PhD, visiting, and year-round internships where student selects supervisor.
   */
  private static function buildSupervisorReviewDisplay($submission, $data, $supervisor_uid) {
    $submission_id = $submission->id();
    
    // Load supervisor info
    $supervisor = \Drupal\user\Entity\User::load($supervisor_uid);
    $supervisor_name = $supervisor ? $supervisor->getDisplayName() : 'Unknown Supervisor';
    
    // Get student name and internship type
    $student_name = $data['name'] ?? $data['full_name'] ?? 'Student';
    $internship_type = $data['internship_type'] ?? $data['phd_visiting'] ?? 'Internship';
    
    // Get faculty review information from custom table
    $database = \Drupal::database();
    $review = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['review_status', 'faculty_comments', 'reviewed_at'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetch();
    
    $faculty_status = $review ? $review->review_status : '';
    $faculty_comments = $review ? $review->faculty_comments : '';
    $reviewed_at = $review ? $review->reviewed_at : '';
    
    $status_icons = [
      'accept' => '✅',
      'reject' => '❌',
      '' => '⏳'
    ];
    
    $status_colors = [
      'accept' => '#28a745',
      'reject' => '#dc3545',
      '' => '#ffc107'
    ];
    
    $status_labels = [
      'accept' => 'Accepted',
      'reject' => 'Rejected',
      '' => 'Pending Review'
    ];
    
    $icon = $status_icons[$faculty_status] ?? '⏳';
    $label = $status_labels[$faculty_status] ?? 'Pending Review';
    $color = $status_colors[$faculty_status] ?? '#ffc107';
    
    // Build professional display
    $output = '<div class="faculty-status-display">';
    $output .= '<div style="background: #495057; color: white; padding: 20px; border-radius: 8px 8px 0 0; margin-bottom: 0; border-bottom: 3px solid #343a40;">';
    $output .= '<h4 style="margin: 0; font-size: 1.5em; font-weight: 600; color: #FFFFFF;">📋 Supervisor Review</h4>';
    $output .= '<p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 0.95em;">Review status for this ' . htmlspecialchars($internship_type) . ' application.</p>';
    $output .= '</div>';
    
    $output .= '<div style="background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px;">';
    
    if ($faculty_status) {
      // Reviewed status
      $output .= '<div style="background: white; border-radius: 8px; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
      
      // Header
      $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👤 Applicant</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($student_name) . '</div></div>';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Supervisor</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($supervisor_name) . '</div></div>';
      $output .= '</div></div>';
      
      // Status section
      $output .= '<div style="padding: 20px; background: #f8f9fa; border-bottom: 1px solid #dee2e6;">';
      $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Review Status</div>';
      $output .= '<span style="background: ' . $color . '; color: white; padding: 10px 24px; border-radius: 4px; font-size: 1.05em; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.12);">';
      $output .= '<span style="font-size: 1.2em;">' . $icon . '</span> ' . $label;
      $output .= '</span></div>';
      
      // Review date
      if ($reviewed_at) {
        if (is_numeric($reviewed_at)) {
          $formatted_date = date('F j, Y \a\t g:i A', $reviewed_at);
        } else {
          $formatted_date = date('F j, Y \a\t g:i A', strtotime($reviewed_at));
        }
        $output .= '<div style="padding: 12px 20px; background: white; border-top: 1px solid #e9ecef; display: flex; align-items: center; gap: 10px; color: #495057;">';
        $output .= '<span style="font-size: 1.2em;">📅</span>';
        $output .= '<span style="font-weight: 600; color: #6c757d;">Reviewed on:</span>';
        $output .= '<span>' . htmlspecialchars($formatted_date) . '</span>';
        $output .= '</div>';
      }
      
      // Comments section - always show
      $output .= '<div style="padding: 20px; background: white; border-top: 1px solid #e9ecef;">';
      $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 8px;">';
      $output .= '<span style="font-size: 1.5em;">💬</span> Supervisor Comments';
      $output .= '</div>';
      $comment_text = $faculty_comments ? nl2br(htmlspecialchars($faculty_comments)) : '<em style="color: #868e96;">No comments provided</em>';
      $output .= '<div style="background: #f8f9fa; padding: 15px 20px; border-radius: 4px; border-left: 4px solid #6c757d; color: #495057; line-height: 1.7; font-size: 0.95em; border: 1px solid #dee2e6;">' . $comment_text . '</div>';
      $output .= '</div>';
      
      $output .= '</div>'; // Close card
    } else {
      // Pending review
      $output .= '<div style="background: white; border-radius: 8px; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
      
      $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👤 Applicant</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($student_name) . '</div></div>';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Supervisor</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($supervisor_name) . '</div></div>';
      $output .= '</div></div>';
      
      $output .= '<div style="padding: 30px; text-align: center; background: #f8f9fa; border-top: 1px solid #dee2e6;">';
      $output .= '<div style="font-size: 3em; margin-bottom: 15px; color: #adb5bd;">⏳</div>';
      $output .= '<p style="margin: 0; color: #6c757d; font-weight: 600; font-size: 1.1em;">Pending Supervisor Review</p>';
      $output .= '<p style="margin: 8px 0 0 0; color: #868e96; font-size: 0.9em;">This application has not been reviewed yet.</p>';
      $output .= '</div>';
      
      $output .= '</div>';
    }
    
    $output .= '</div>'; // Close background div
    $output .= '</div>'; // Close main container
    
    return Markup::create($output);
  }

  /**
   * Build generic review display for internships without topic selection.
   * Used for PhD, visiting, or other types where faculty reviews without topic choice.
   */
  private static function buildGenericReviewDisplay($submission, $data, $filter_faculty_uid = NULL) {
    $submission_id = $submission->id();
    
    // Get student name and internship type
    $student_name = $data['name'] ?? $data['full_name'] ?? 'Student';
    $internship_type = $data['internship_type'] ?? $data['phd_visiting'] ?? 'Internship';
    
    // Get faculty review information from custom table
    $database = \Drupal::database();
    $review = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['review_status', 'faculty_comments', 'reviewed_at', 'faculty_uid'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetch();
    
    $faculty_status = $review ? $review->review_status : 'pending';
    $faculty_comments = $review ? $review->faculty_comments : '';
    $reviewed_at = $review ? $review->reviewed_at : '';
    $reviewer_uid = $review ? $review->faculty_uid : NULL;
    
    // Get reviewer name
    $reviewer_name = 'Faculty';
    if ($reviewer_uid) {
      $reviewer = \Drupal\user\Entity\User::load($reviewer_uid);
      $reviewer_name = $reviewer ? $reviewer->getDisplayName() : 'Faculty';
    } elseif ($filter_faculty_uid) {
      $current_user = \Drupal\user\Entity\User::load($filter_faculty_uid);
      $reviewer_name = $current_user ? $current_user->getDisplayName() : 'Faculty';
    }
    
    $status_icons = [
      'accept' => '✅',
      'reject' => '❌',
      '' => '⏳'
    ];
    
    $status_colors = [
      'accept' => '#28a745',
      'reject' => '#dc3545',
      '' => '#ffc107'
    ];
    
    $status_labels = [
      'accept' => 'Accepted',
      'reject' => 'Rejected',
      '' => 'Pending Review'
    ];
    
    $icon = $status_icons[$faculty_status] ?? '⏳';
    $label = $status_labels[$faculty_status] ?? 'Pending Review';
    $color = $status_colors[$faculty_status] ?? '#ffc107';
    
    // Build professional display
    $output = '<div class="faculty-status-display">';
    $output .= '<div style="background: #495057; color: white; padding: 20px; border-radius: 8px 8px 0 0; margin-bottom: 0; border-bottom: 3px solid #343a40;">';
    $output .= '<h4 style="margin: 0; font-size: 1.5em; font-weight: 600; color: #FFFFFF;">📋 Faculty Review</h4>';
    $output .= '<p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 0.95em;">Review status for this ' . htmlspecialchars($internship_type) . ' application.</p>';
    $output .= '</div>';
    
    $output .= '<div style="background: #f8f9fa; padding: 20px; border-radius: 0 0 8px 8px;">';
    
    if ($faculty_status) {
      // Reviewed status
      $output .= '<div style="background: white; border-radius: 8px; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
      
      // Header
      $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👤 Applicant</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($student_name) . '</div></div>';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👨‍🏫 Reviewer</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($reviewer_name) . '</div></div>';
      $output .= '</div></div>';
      
      // Status section
      $output .= '<div style="padding: 20px; background: #f8f9fa; border-bottom: 1px solid #dee2e6;">';
      $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 8px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Review Status</div>';
      $output .= '<span style="background: ' . $color . '; color: white; padding: 10px 24px; border-radius: 4px; font-size: 1.05em; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.12);">';
      $output .= '<span style="font-size: 1.2em;">' . $icon . '</span> ' . $label;
      $output .= '</span></div>';
      
      // Review date
      if ($reviewed_at) {
        if (is_numeric($reviewed_at)) {
          $formatted_date = date('F j, Y \a\t g:i A', $reviewed_at);
        } else {
          $formatted_date = date('F j, Y \a\t g:i A', strtotime($reviewed_at));
        }
        $output .= '<div style="padding: 12px 20px; background: white; border-top: 1px solid #e9ecef; display: flex; align-items: center; gap: 10px; color: #495057;">';
        $output .= '<span style="font-size: 1.2em;">📅</span>';
        $output .= '<span style="font-weight: 600; color: #6c757d;">Reviewed on:</span>';
        $output .= '<span>' . htmlspecialchars($formatted_date) . '</span>';
        $output .= '</div>';
      }
      
      // Comments section - always show
      $output .= '<div style="padding: 20px; background: white; border-top: 1px solid #e9ecef;">';
      $output .= '<div style="font-size: 0.75em; color: #6c757d; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 8px;">';
      $output .= '<span style="font-size: 1.5em;">💬</span> Faculty Comments';
      $output .= '</div>';
      $comment_text = $faculty_comments ? nl2br(htmlspecialchars($faculty_comments)) : '<em style="color: #868e96;">No comments provided</em>';
      $output .= '<div style="background: #f8f9fa; padding: 15px 20px; border-radius: 4px; border-left: 4px solid #6c757d; color: #495057; line-height: 1.7; font-size: 0.95em; border: 1px solid #dee2e6;">' . $comment_text . '</div>';
      $output .= '</div>';
      
      $output .= '</div>'; // Close card
    } else {
      // Pending review
      $output .= '<div style="background: white; border-radius: 8px; padding: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.08); border: 1px solid #dee2e6; overflow: hidden;">';
      
      $output .= '<div style="background: #6c757d; padding: 15px 20px; color: white; border-bottom: 3px solid #495057;">';
      $output .= '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">👤 Applicant</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($student_name) . '</div></div>';
      $output .= '<div><div style="font-size: 0.75em; opacity: 0.85; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">📋 Type</div><div style="font-size: 1.05em; font-weight: 600;">' . htmlspecialchars($internship_type) . '</div></div>';
      $output .= '</div></div>';
      
      $output .= '<div style="padding: 30px; text-align: center; background: #f8f9fa; border-top: 1px solid #dee2e6;">';
      $output .= '<div style="font-size: 3em; margin-bottom: 15px; color: #adb5bd;">⏳</div>';
      $output .= '<p style="margin: 0; color: #6c757d; font-weight: 600; font-size: 1.1em;">Pending Faculty Review</p>';
      $output .= '<p style="margin: 8px 0 0 0; color: #868e96; font-size: 0.9em;">This application has not been reviewed yet.</p>';
      $output .= '</div>';
      
      $output .= '</div>';
    }
    
    $output .= '</div>'; // Close background div
    $output .= '</div>'; // Close main container
    
    return Markup::create($output);
  }

  /**
   * Get dean decision from custom table for a submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return string
   *   The dean decision status (approved/rejected/etc.) or 'pending' if not found.
   */
  public static function getDeanDecision($submission_id) {
    $database = \Drupal::database();
    $query = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['dean_decision'])
      ->condition('submission_id', $submission_id);
    
    // Get any review with dean_decision (preference doesn't matter for overall status)
    $result = $query->execute()->fetchField();
    
    return $result && !empty($result) ? $result : 'pending';
  }

  /**
   * Get faculty review status from custom table.
   * Handles both single and multi-preference reviews.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param bool $is_multi_preference
   *   TRUE if this is a multi-preference submission.
   * 
   * @return string|array
   *   For single review: Returns status string (accept/reject/pending)
   *   For multi-preference: Returns array keyed by preference number with status
   */
  public static function getFacultyReviewStatus($submission_id, $is_multi_preference = FALSE) {
    $database = \Drupal::database();
    $query = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['preference_number', 'review_status', 'selection_priority'])
      ->condition('submission_id', $submission_id);
    
    $results = $query->execute()->fetchAll();
    
    if (empty($results)) {
      return $is_multi_preference ? [] : 'pending';
    }
    
    if ($is_multi_preference) {
      // Return array keyed by preference number
      $statuses = [];
      foreach ($results as $review) {
        $statuses[$review->preference_number] = [
          'status' => $review->review_status,
          'priority' => $review->selection_priority,
        ];
      }
      return $statuses;
    } else {
      // Single preference - return first review status
      return $results[0]->review_status ?? 'pending';
    }
  }

  /**
   * Check if any faculty review exists for a submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return bool
   *   TRUE if at least one faculty review exists.
   */
  public static function hasFacultyReview($submission_id) {
    $database = \Drupal::database();
    $count = $database->select('avt_internship_faculty_reviews', 'fr')
      ->condition('submission_id', $submission_id)
      ->countQuery()
      ->execute()
      ->fetchField();
    
    return $count > 0;
  }

  /**
   * Check if all multi-preference faculty reviews are complete.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param array $data
   *   The submission data containing preference selections.
   * 
   * @return bool
   *   TRUE if all selected preferences have been reviewed.
   */
  public static function isMultiFacultyReviewComplete($submission_id, array $data) {
    // Get all selected preferences from submission data
    $selected_preferences = [];
    for ($i = 1; $i <= 3; $i++) {
      $pref_key = 'preference_' . $i;
      if (!empty($data[$pref_key])) {
        $selected_preferences[] = $i;
      }
    }
    
    if (empty($selected_preferences)) {
      return FALSE;
    }
    
    // Get all faculty reviews for this submission
    $database = \Drupal::database();
    $query = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['preference_number', 'review_status'])
      ->condition('submission_id', $submission_id);
    
    $results = $query->execute()->fetchAll();
    
    // Check if all selected preferences have been reviewed
    $reviewed_preferences = [];
    foreach ($results as $review) {
      if (!empty($review->review_status) && $review->review_status !== 'pending') {
        $reviewed_preferences[] = $review->preference_number;
      }
    }
    
    // All selected preferences must have been reviewed
    foreach ($selected_preferences as $pref_num) {
      if (!in_array($pref_num, $reviewed_preferences)) {
        return FALSE;
      }
    }
    
    return TRUE;
  }

  /**
   * Get comprehensive review status for a submission.
   * Single source of truth for all status checking.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param array $data
   *   The submission data.
   * 
   * @return array
   *   Array with keys:
   *   - is_multi_preference: Boolean
   *   - faculty_status: String or array depending on type
   *   - faculty_reviewed: Boolean if any review exists
   *   - faculty_complete: Boolean if all reviews complete
   *   - dean_decision: String status
   *   - dean_reviewed: Boolean if dean has reviewed
   *   - overall_status: String (pending/faculty_review/dean_review/approved/rejected)
   */
  public static function getComprehensiveReviewStatus($submission_id, array $data) {
    // Determine if multi-preference
    $internship_type = $data['internship_type'] ?? '';
    $is_multi_preference = ($internship_type === 'summer_internship');
    
    // Get faculty status
    $faculty_status = self::getFacultyReviewStatus($submission_id, $is_multi_preference);
    $faculty_reviewed = self::hasFacultyReview($submission_id);
    $faculty_complete = $is_multi_preference 
      ? self::isMultiFacultyReviewComplete($submission_id, $data)
      : ($faculty_reviewed && $faculty_status !== 'pending');
    
    // Get dean decision
    $dean_decision = self::getDeanDecision($submission_id);
    $dean_reviewed = ($dean_decision !== 'pending');
    
    // Determine overall status
    $overall_status = 'pending';
    if ($dean_reviewed) {
      $overall_status = $dean_decision; // approved/rejected/etc
    } elseif ($faculty_complete) {
      $overall_status = 'dean_review'; // Ready for dean review
    } elseif ($faculty_reviewed) {
      $overall_status = 'faculty_review'; // Faculty review in progress
    }
    
    return [
      'is_multi_preference' => $is_multi_preference,
      'faculty_status' => $faculty_status,
      'faculty_reviewed' => $faculty_reviewed,
      'faculty_complete' => $faculty_complete,
      'dean_decision' => $dean_decision,
      'dean_reviewed' => $dean_reviewed,
      'overall_status' => $overall_status,
    ];
  }

  /**
   * Check if dean approved the submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return bool
   *   TRUE if dean_decision is 'approved'.
   */
  public static function isDeanApproved($submission_id) {
    $decision = self::getDeanDecision($submission_id);
    return $decision === 'approved';
  }

  /**
   * Get all faculty reviews for a submission.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return array
   *   Array of review records from custom table.
   */
  public static function getAllFacultyReviews($submission_id) {
    $database = \Drupal::database();
    $query = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr')
      ->condition('submission_id', $submission_id);
    
    return $query->execute()->fetchAll();
  }

  /**
   * Save dean decision for regular (non-summer) internships to custom table.
   * For regular internships, there's only one preference, so we use preference_number = 0.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $dean_decision
   *   The dean decision (approved/rejected/etc.).
   * @param string|null $dean_comments
   *   Optional dean comments.
   * @param int $dean_uid
   *   The dean user ID.
   * 
   * @return bool
   *   TRUE on success, FALSE on failure.
   */
  public static function saveDeanDecision($submission_id, $dean_decision, $dean_comments = NULL, $dean_uid = NULL) {
    $database = \Drupal::database();
    
    try {
      // Get all faculty review records for this submission (could be multiple for summer internships)
      $records = $database->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['id'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchAll();
      
      if (empty($records)) {
        \Drupal::logger('avt_internship')->error('Cannot save dean decision for submission @sid: No faculty review exists. Faculty must review first.', [
          '@sid' => $submission_id,
        ]);
        return FALSE;
      }
      
      // Update all faculty review records with dean decision
      // For regular internships: updates the single record (preference_number = 0)
      // For summer internships: updates all preference records
      foreach ($records as $record) {
        $database->update('avt_internship_faculty_reviews')
          ->fields([
            'dean_decision' => $dean_decision,
            'dean_comments' => $dean_comments,
            'dean_uid' => $dean_uid,
            'dean_reviewed_at' => time(),
          ])
          ->condition('id', $record->id)
          ->execute();
      }
      
      return TRUE;
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Failed to save dean decision: @error', [
        '@error' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Get faculty review status from custom table for dashboard display.
   * Returns aggregated status: 'accept', 'reject', 'pending', or 'reviewed'.
   * 
   * @param int $submission_id
   *   The webform submission ID.
   * 
   * @return string
   *   The aggregated faculty review status.
   */
  public static function getFacultyReviewStatusFromTable($submission_id) {
    $database = \Drupal::database();
    
    // Get all faculty reviews for this submission
    $reviews = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['review_status'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll();
    
    if (empty($reviews)) {
      return 'pending';
    }
    
    $statuses = array_column($reviews, 'review_status');
    $has_accept = in_array('accept', $statuses);
    $has_reject = in_array('reject', $statuses);
    
    // If any acceptance, return 'accept'
    if ($has_accept) {
      return 'accept';
    }
    
    // If all rejected
    if ($has_reject && !$has_accept) {
      return 'reject';
    }
    
    // Otherwise reviewed (could be mix or other status)
    return 'reviewed';
  }

  /**
   * Fetch student email from webform submission data.
   * Centralized method to get student email with fallback logic.
   * 
   * @param array $data
   *   The webform submission data array.
   * 
   * @return string
   *   The student email address, or empty string if not found.
   */
  public static function fetchStudentEmail(array $data, $submission = NULL) {
    // Try common email field names
    $email_fields = ['email', 'email_address', 'email_id', 'applicant_email', 'e_mail', 'contact_email', 'student_email'];
    foreach ($email_fields as $field) {
      if (!empty($data[$field]) && filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
        return $data[$field];
      }
    }
    
    // Search all data fields for email pattern
    foreach ($data as $key => $value) {
      if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return $value;
      }
    }
    
    // Try getting from submission owner as fallback
    if ($submission) {
      $owner = $submission->getOwner();
      if ($owner) {
        return $owner->getEmail();
      }
    }
    
    return '';
  }

  /**
   * Fetch student name from webform submission data.
   * Centralized method to get student name with fallback logic.
   * 
   * @param array $data
   *   The webform submission data array.
   * @param string $default
   *   Default value if name not found. Defaults to 'Student'.
   * 
   * @return string
   *   The student name, or default value if not found.
   */
  public static function fetchStudentName(array $data, $default = 'Student', $submission = NULL) {
    // Try applicant_name field first (priority field)
    if (!empty($data['applicant_name'])) {
      return $data['applicant_name'];
    }
    
    // Try common name fields
    if (!empty($data['name']) && $data['name'] !== $default) {
      return $data['name'];
    }
    elseif (!empty($data['full_name']) && $data['full_name'] !== $default) {
      return $data['full_name'];
    }
    
    // Try combining first and last name
    $first_name = $data['first_name'] ?? '';
    $last_name = $data['last_name'] ?? '';
    $combined = trim($first_name . ' ' . $last_name);
    
    if (!empty($combined)) {
      return $combined;
    }
    
    // Try getting from submission owner as fallback
    if ($submission) {
      $owner = $submission->getOwner();
      if ($owner) {
        return $owner->getDisplayName();
      }
    }
    
    return $default;
  }

}
