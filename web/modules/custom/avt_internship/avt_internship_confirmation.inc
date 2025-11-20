<?php

/**
 * @file
 * Email debug display for webform confirmation pages.
 */

use Drupal\Core\Render\Markup;

// ============================================
// DEVELOPMENT MODE TOGGLE
// Set to TRUE to show email debug information
// Set to FALSE in production to hide debug panel
// ============================================
define('AVT_INTERNSHIP_IS_DEVELOPMENT', TRUE);

/**
 * Implements hook_webform_confirmation_alter().
 * 
 * Display email sending debug information on confirmation page.
 * Shows when AVT_INTERNSHIP_IS_DEVELOPMENT is TRUE.
 */
function avt_internship_webform_confirmation_alter(array &$confirmation, \Drupal\webform\WebformSubmissionInterface $webform_submission) {
  $submission_id = $webform_submission->id();
  
  // Check if debug mode is enabled
  if (AVT_INTERNSHIP_IS_DEVELOPMENT) {
    // Retrieve email log from tempstore
    $tempstore = \Drupal::service('tempstore.private')->get('avt_internship');
    $email_log = $tempstore->get('email_log_' . $submission_id);
    
    // Log for debugging
    \Drupal::logger('avt_internship')->notice('Debug hook called for submission @id. Email log: @log', [
      '@id' => $submission_id,
      '@log' => print_r($email_log, TRUE),
    ]);
    
    // Always show debug panel when enabled, even if no emails
    $debug_output = '';
    
    if (!empty($email_log)) {
      $debug_output = avt_internship_render_email_debug($email_log);
      
      // Clean up tempstore
      $tempstore->delete('email_log_' . $submission_id);
    } else {
      // Show message that no emails were tracked
      $debug_output = '<div class="email-debug-panel" style="background: #ffffff; border: 3px solid #ffc107; border-radius: 10px; padding: 25px; margin: 20px 0; font-family: Arial, sans-serif; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">';
      $debug_output .= '<h3 style="color: #856404; margin-top: 0; border-bottom: 3px solid #ffc107; padding-bottom: 15px; font-size: 24px;">⚠️ Email Debug: No Emails Tracked</h3>';
      $debug_output .= '<p style="font-size: 16px; line-height: 1.6;">The debug system is enabled but no emails were logged for this submission.</p>';
      $debug_output .= '<p style="font-size: 16px;"><strong>Submission ID:</strong> ' . $submission_id . '</p>';
      $debug_output .= '<p style="font-size: 16px; margin-top: 15px;"><strong>Possible reasons:</strong></p>';
      $debug_output .= '<ul style="font-size: 15px; line-height: 1.8;">';
      $debug_output .= '<li>No reference approval fields are configured in the form</li>';
      $debug_output .= '<li>No faculty were selected in Additional Details</li>';
      $debug_output .= '<li>Email tracking code is not executing properly</li>';
      $debug_output .= '</ul>';
      $debug_output .= '</div>';
    }
    
    // Add debug information after the confirmation message
    if (is_array($confirmation)) {
      $confirmation['email_debug'] = [
        '#type' => 'markup',
        '#markup' => Markup::create($debug_output),
        '#weight' => 100,
        '#allowed_tags' => ['div', 'h3', 'h4', 'p', 'ul', 'li', 'strong', 'span', 'a', 'ol', 'table', 'tr', 'td', 'th', 'br', 'hr'],
      ];
    } else {
      // If confirmation is not an array, append to it
      $confirmation .= Markup::create($debug_output);
    }
  }
}

/**
 * Render email debug information as HTML.
 */
function avt_internship_render_email_debug($email_log) {
  $total_emails = 0;
  $sent_count = 0;
  $skipped_count = 0;
  $failed_count = 0;
  
  $output = '<div class="email-debug-panel" style="background: #ffffff; border: 3px solid #007bff; border-radius: 10px; padding: 25px; margin: 20px 0; font-family: Arial, sans-serif; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">';
  $output .= '<h3 style="color: #007bff; margin-top: 0; border-bottom: 3px solid #007bff; padding-bottom: 15px; font-size: 24px;">';
  $output .= '📧 Email Notification Debug Log';
  $output .= ' <span style="background: #ffc107; color: #000; padding: 5px 12px; border-radius: 4px; font-size: 14px; font-weight: normal; margin-left: 10px;">DEBUG ENABLED</span>';
  $output .= '</h3>';
  
  // Faculty Notifications
  if (!empty($email_log['faculty'])) {
    $output .= '<div style="margin: 20px 0;">';
    $output .= '<h4 style="color: #28a745; margin-bottom: 15px;">👨‍🏫 Faculty Notifications</h4>';
    $output .= '<div style="background: white; border-radius: 5px; padding: 15px;">';
    
    foreach ($email_log['faculty'] as $email) {
      $total_emails++;
      $status_icon = avt_internship_get_status_icon($email['status']);
      $status_class = avt_internship_get_status_class($email['status']);
      
      if ($email['status'] === 'sent') $sent_count++;
      elseif ($email['status'] === 'skipped_local') $skipped_count++;
      else $failed_count++;
      
      $output .= '<div style="border-left: 4px solid ' . $status_class . '; padding: 10px; margin: 10px 0; background: #f8f9fa;">';
      $output .= '<div style="font-weight: bold;">' . $status_icon . ' ' . htmlspecialchars($email['name']) . '</div>';
      $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Email:</strong> ' . htmlspecialchars($email['email']) . '</div>';
      if (!empty($email['topics'])) {
        $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Topics:</strong> ' . htmlspecialchars($email['topics']) . '</div>';
      }
      $output .= '<div style="margin-top: 5px;"><span style="background: ' . $status_class . '; color: white; padding: 3px 10px; border-radius: 3px; font-size: 12px;">' . strtoupper(str_replace('_', ' ', $email['status'])) . '</span></div>';
      $output .= '</div>';
    }
    $output .= '</div></div>';
  }
  
  // Reference Approvals
  if (!empty($email_log['references'])) {
    $output .= '<div style="margin: 20px 0;">';
    $output .= '<h4 style="color: #6f42c1; margin-bottom: 15px;">📝 Reference Approval Requests</h4>';
    $output .= '<div style="background: white; border-radius: 5px; padding: 15px;">';
    
    foreach ($email_log['references'] as $email) {
      $total_emails++;
      $status_icon = avt_internship_get_status_icon($email['status']);
      $status_class = avt_internship_get_status_class($email['status']);
      
      if ($email['status'] === 'sent') $sent_count++;
      elseif ($email['status'] === 'skipped_local') $skipped_count++;
      else $failed_count++;
      
      $output .= '<div style="border-left: 4px solid ' . $status_class . '; padding: 10px; margin: 10px 0; background: #f8f9fa;">';
      $output .= '<div style="font-weight: bold;">' . $status_icon . ' ' . htmlspecialchars($email['name']) . '</div>';
      $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Email:</strong> ' . htmlspecialchars($email['email']) . '</div>';
      $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Type:</strong> ' . htmlspecialchars($email['type']) . '</div>';
      if (!empty($email['field'])) {
        $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Field:</strong> ' . htmlspecialchars($email['field']) . '</div>';
      }
      $output .= '<div style="margin-top: 5px;"><span style="background: ' . $status_class . '; color: white; padding: 3px 10px; border-radius: 3px; font-size: 12px;">' . strtoupper(str_replace('_', ' ', $email['status'])) . '</span></div>';
      $output .= '</div>';
    }
    $output .= '</div></div>';
  }
  
  // Supervisor Notification
  if (!empty($email_log['supervisor'])) {
    $output .= '<div style="margin: 20px 0;">';
    $output .= '<h4 style="color: #fd7e14; margin-bottom: 15px;">🎓 Thesis Supervisor Notification</h4>';
    $output .= '<div style="background: white; border-radius: 5px; padding: 15px;">';
    
    $email = $email_log['supervisor'];
    $total_emails++;
    $status_icon = avt_internship_get_status_icon($email['status']);
    $status_class = avt_internship_get_status_class($email['status']);
    
    if ($email['status'] === 'sent') $sent_count++;
    elseif ($email['status'] === 'skipped_local') $skipped_count++;
    else $failed_count++;
    
    $output .= '<div style="border-left: 4px solid ' . $status_class . '; padding: 10px; background: #f8f9fa;">';
    $output .= '<div style="font-weight: bold;">' . $status_icon . ' ' . htmlspecialchars($email['name']) . '</div>';
    $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Email:</strong> ' . htmlspecialchars($email['email']) . '</div>';
    $output .= '<div style="color: #666; font-size: 14px; margin: 5px 0;"><strong>Type:</strong> ' . htmlspecialchars($email['type']) . '</div>';
    $output .= '<div style="margin-top: 5px;"><span style="background: ' . $status_class . '; color: white; padding: 3px 10px; border-radius: 3px; font-size: 12px;">' . strtoupper(str_replace('_', ' ', $email['status'])) . '</span></div>';
    $output .= '</div>';
    
    $output .= '</div></div>';
  }
  
  // Summary Statistics
  $output .= '<div style="margin: 20px 0; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 5px; color: white;">';
  $output .= '<h4 style="margin: 0 0 10px 0; color: white;">📊 Summary</h4>';
  $output .= '<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-top: 15px;">';
  
  $output .= '<div style="text-align: center;">';
  $output .= '<div style="font-size: 32px; font-weight: bold;">' . $total_emails . '</div>';
  $output .= '<div style="font-size: 12px; opacity: 0.9;">Total Emails</div>';
  $output .= '</div>';
  
  $output .= '<div style="text-align: center;">';
  $output .= '<div style="font-size: 32px; font-weight: bold; color: #28a745;">' . $sent_count . '</div>';
  $output .= '<div style="font-size: 12px; opacity: 0.9;">Sent</div>';
  $output .= '</div>';
  
  $output .= '<div style="text-align: center;">';
  $output .= '<div style="font-size: 32px; font-weight: bold; color: #ffc107;">' . $skipped_count . '</div>';
  $output .= '<div style="font-size: 12px; opacity: 0.9;">Skipped (Local)</div>';
  $output .= '</div>';
  
  $output .= '<div style="text-align: center;">';
  $output .= '<div style="font-size: 32px; font-weight: bold; color: #dc3545;">' . $failed_count . '</div>';
  $output .= '<div style="font-size: 12px; opacity: 0.9;">Failed</div>';
  $output .= '</div>';
  
  $output .= '</div></div>';
  
  // Info Message
  if ($is_dev) {
    $output .= '<div style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; padding: 12px; margin-top: 15px; font-size: 13px;">';
    $output .= '<strong>ℹ️ Development Mode:</strong> Emails are not actually sent in local environment to avoid timeouts. ';
    $output .= 'On production, all emails will be sent normally.';
    $output .= '</div>';
  }
  
  $output .= '</div>';
  
  return Markup::create($output);
}

/**
 * Get status icon based on email status.
 */
function avt_internship_get_status_icon($status) {
  switch ($status) {
    case 'sent':
      return '✅';
    case 'skipped_local':
      return '⏭️';
    case 'failed':
      return '❌';
    default:
      return '❓';
  }
}

/**
 * Get status color based on email status.
 */
function avt_internship_get_status_class($status) {
  switch ($status) {
    case 'sent':
      return '#28a745';
    case 'skipped_local':
      return '#ffc107';
    case 'failed':
      return '#dc3545';
    default:
      return '#6c757d';
  }
}
