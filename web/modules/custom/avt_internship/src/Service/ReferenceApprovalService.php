<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\webform\Entity\Webform;
use Drupal\file\Entity\File;

/**
 * Service for managing reference approval data and statistics.
 */
class ReferenceApprovalService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ReferenceApprovalService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Check if a webform has reference approval enabled.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return bool
   *   TRUE if reference approval is enabled, FALSE otherwise.
   */
  public function webformHasReferenceApproval($webform_id) {
    $webform = Webform::load($webform_id);
    if (!$webform) {
      return FALSE;
    }

    $elements = $webform->getElementsDecoded();
    return $this->hasReferenceApprovalFields($elements);
  }

  /**
   * Recursively check if elements have reference approval enabled.
   *
   * @param array $elements
   *   The webform elements.
   *
   * @return bool
   *   TRUE if any element has reference approval enabled.
   */
  protected function hasReferenceApprovalFields(array $elements) {
    foreach ($elements as $key => $element) {
      // Skip property keys
      if (strpos($key, '#') === 0) {
        continue;
      }

      // Check if this element has reference approval enabled
      // Check both #send_reference_approval_email (old) and #send_reference_approval (new)
      if ((isset($element['#send_reference_approval_email']) && $element['#send_reference_approval_email']) ||
          (isset($element['#send_reference_approval']) && $element['#send_reference_approval'])) {
        return TRUE;
      }

      // Check nested elements
      if (is_array($element)) {
        if ($this->hasReferenceApprovalFields($element)) {
          return TRUE;
        }
      }
    }

    return FALSE;
  }

  /**
   * Count how many reference approval fields are configured in a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return int
   *   The number of reference approval fields configured.
   */
  public function countReferenceApprovalFields($webform_id) {
    $webform = Webform::load($webform_id);
    if (!$webform) {
      return 0;
    }

    $elements = $webform->getElementsDecoded();
    return $this->countReferenceFields($elements);
  }

  /**
   * Recursively count reference approval fields in elements.
   *
   * @param array $elements
   *   The webform elements.
   *
   * @return int
   *   The count of reference approval fields.
   */
  protected function countReferenceFields(array $elements) {
    $count = 0;
    
    foreach ($elements as $key => $element) {
      // Skip property keys
      if (strpos($key, '#') === 0) {
        continue;
      }

      // Check if this element has reference approval enabled
      if ((isset($element['#send_reference_approval_email']) && $element['#send_reference_approval_email']) ||
          (isset($element['#send_reference_approval']) && $element['#send_reference_approval'])) {
        $count++;
      }

      // Check nested elements
      if (is_array($element)) {
        $count += $this->countReferenceFields($element);
      }
    }

    return $count;
  }

  /**
   * Get submission approval status for faculty review checks.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $webform_id
   *   The webform ID (optional).
   *
   * @return array
   *   Array with keys:
   *   - all_approved: TRUE if all references are approved
   *   - has_rejections: TRUE if any reference rejected
   *   - pending_count: Number of pending approvals
   *   - approved_count: Number of approved
   *   - rejected_count: Number of rejected
   *   - total_count: Total reference approvals
   */
  public function getSubmissionApprovalStatus($submission_id, $webform_id = NULL) {
    $stats = $this->getSubmissionApprovalStats($submission_id);
    
    // If no references requested, consider it as approved (no blocking)
    if ($stats['total'] === 0) {
      return [
        'all_approved' => TRUE,
        'has_rejections' => FALSE,
        'pending_count' => 0,
        'approved_count' => 0,
        'rejected_count' => 0,
        'total_count' => 0,
      ];
    }
    
    // All references must be approved (no pending, no rejected)
    $all_approved = ($stats['approved'] === $stats['total']) && ($stats['rejected'] === 0);
    
    return [
      'all_approved' => $all_approved,
      'has_rejections' => $stats['rejected'] > 0,
      'pending_count' => $stats['pending'],
      'approved_count' => $stats['approved'],
      'rejected_count' => $stats['rejected'],
      'total_count' => $stats['total'],
    ];
  }

  /**
   * Get reference approval statistics for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array with keys:
   *   - total: Total number of approvals requested
   *   - pending: Number of pending approvals
   *   - approved: Number of approved
   *   - rejected: Number of rejected
   *   - approvals: Array of approval records
   */
  public function getSubmissionApprovalStats($submission_id) {
    $query = $this->database->select('avt_internship_reference_approvals', 'ara')
      ->fields('ara')
      ->condition('submission_id', $submission_id)
      ->orderBy('created_at', 'DESC');
    
    $results = $query->execute()->fetchAll();

    $stats = [
      'total' => count($results),
      'pending' => 0,
      'approved' => 0,
      'rejected' => 0,
      'approvals' => [],
    ];

    foreach ($results as $approval) {
      $stats['approvals'][] = [
        'id' => $approval->id,
        'type' => $approval->approver_type,
        'name' => $approval->approver_name,
        'email' => $approval->approver_email,
        'designation' => $approval->approver_designation,
        'status' => $approval->status,
        'comments' => $approval->comments,
        'file_id' => $approval->file_id,
        'submitted_at' => $approval->submitted_at,
        'created_at' => $approval->created_at,
        'token_expires_at' => $approval->token_expires_at,
        'approval_token' => $approval->approval_token,
      ];

      // Count by status
      if ($approval->status === 'pending') {
        $stats['pending']++;
      } elseif ($approval->status === 'approved') {
        $stats['approved']++;
      } elseif ($approval->status === 'rejected') {
        $stats['rejected']++;
      }
    }

    return $stats;
  }

  /**
   * Get reference approval summary HTML for display in tables.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $webform_id
   *   Optional webform ID to get expected reference count.
   *
   * @return string
   *   HTML string showing approval status summary with progress bar.
   */
  public function getApprovalSummaryBadge($submission_id, $webform_id = NULL) {
    $stats = $this->getSubmissionApprovalStats($submission_id);

    if ($stats['total'] === 0) {
      return '<span class="badge bg-secondary" style="font-size: 0.75rem;">No References</span>';
    }

    // Get expected reference count from webform configuration if provided
    $expected_total = $stats['total']; // Use actual total as default
    if ($webform_id) {
      $configured_count = $this->countReferenceApprovalFields($webform_id);
      if ($configured_count > 0) {
        $expected_total = $configured_count;
      }
    }
    
    // Only show warning if we have fewer references than configured (duplicate email issue)
    $is_incomplete = $stats['total'] < $expected_total;
    
    // Calculate completion percentage based on reviewed vs total
    $completed = $stats['approved'] + $stats['rejected'];
    $percentage = $stats['total'] > 0 ? round(($completed / $stats['total']) * 100) : 0;
    
    // Check for expiring tokens
    $expiring_count = 0;
    foreach ($stats['approvals'] as $approval) {
      if ($approval['status'] === 'pending') {
        $time_left = $approval['token_expires_at'] - time();
        if ($time_left < 86400 && $time_left > 0) {
          $expiring_count++;
        }
      }
    }

    $badges = [];
    
    // Show "Reviewed / Total" format instead of just percentage
    $review_status_text = $completed . '/' . $stats['total'];
    $progress_class = $percentage == 100 ? 'bg-success' : ($percentage >= 50 ? 'bg-primary' : 'bg-warning');
    $badges[] = '<span class="badge ' . $progress_class . ' text-white" style="font-size: 0.75rem;" title="' . $completed . ' reviewed out of ' . $stats['total'] . ' total references">';
    $badges[] = '📊 ' . $review_status_text;
    $badges[] = '</span>';

    if ($stats['pending'] > 0) {
      $pending_badge = '<span class="badge bg-warning text-dark ms-1" style="font-size: 0.75rem;" title="Pending approvals">⏳ ' . $stats['pending'] . '</span>';
      if ($expiring_count > 0) {
        $pending_badge .= ' <span class="badge bg-danger text-white ms-1" style="font-size: 0.65rem;" title="' . $expiring_count . ' expiring soon">🕐</span>';
      }
      $badges[] = $pending_badge;
    }

    if ($stats['approved'] > 0) {
      $badges[] = '<span class="badge bg-success ms-1" style="font-size: 0.75rem;" title="Approved">✅ ' . $stats['approved'] . '</span>';
    }

    if ($stats['rejected'] > 0) {
      $badges[] = '<span class="badge bg-danger ms-1" style="font-size: 0.75rem;" title="Rejected">❌ ' . $stats['rejected'] . '</span>';
    }
    
    // Warning if incomplete references (likely due to duplicate emails)
    if ($is_incomplete) {
      $badges[] = '<span class="badge bg-danger text-white ms-1" style="font-size: 0.75rem;" title="Missing references! Expected ' . $expected_total . ' but only ' . $stats['total'] . ' sent. Check for duplicate emails.">⚠️ ' . $stats['total'] . '/' . $expected_total . '</span>';
    }

    return '<div class="reference-approvals-summary" style="display: flex; gap: 4px; flex-wrap: wrap; align-items: center;">' . implode('', $badges) . '</div>';
  }

  /**
   * Get detailed approval information HTML for display.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return string
   *   HTML string with detailed approval information.
   */
  public function getApprovalDetailsHtml($submission_id) {
    $stats = $this->getSubmissionApprovalStats($submission_id);

    if ($stats['total'] === 0) {
      return '<div class="alert alert-info">No reference approvals requested for this submission.</div>';
    }

    $output = '<div class="reference-approvals-details">';
    $output .= '<h4>📝 Reference Approvals (' . $stats['total'] . ' total)</h4>';
    $output .= '<div class="approval-summary mb-3">';
    $output .= '<span class="badge bg-warning text-dark me-2">⏳ ' . $stats['pending'] . ' Pending</span>';
    $output .= '<span class="badge bg-success me-2">✅ ' . $stats['approved'] . ' Approved</span>';
    $output .= '<span class="badge bg-danger">❌ ' . $stats['rejected'] . ' Rejected</span>';
    $output .= '</div>';

    $output .= '<table class="table table-sm table-bordered">';
    $output .= '<thead class="table-light">';
    $output .= '<tr>';
    $output .= '<th>Type</th>';
    $output .= '<th>Name</th>';
    $output .= '<th>Email</th>';
    $output .= '<th>Designation</th>';
    $output .= '<th>Status</th>';
    $output .= '<th>Submitted</th>';
    $output .= '<th>Files</th>';
    $output .= '<th>Actions</th>';
    $output .= '</tr>';
    $output .= '</thead>';
    $output .= '<tbody>';

    foreach ($stats['approvals'] as $approval) {
      $status_badge = '';
      $token_warning = '';
      
      if ($approval['status'] === 'pending') {
        $status_badge = '<span class="badge bg-warning text-dark">⏳ Pending</span>';
        
        // Check token expiration
        $time_left = $approval['token_expires_at'] - time();
        if ($time_left < 86400 && $time_left > 0) {
          $hours_left = max(1, round($time_left / 3600));
          $token_warning = ' <span class="badge bg-danger text-white ms-1" title="Token expires soon"><i class="bi bi-clock"></i> ' . $hours_left . 'h left</span>';
        } elseif ($time_left <= 0) {
          $token_warning = ' <span class="badge bg-dark ms-1" title="Token expired"><i class="bi bi-x-circle"></i> Expired</span>';
        }
      } elseif ($approval['status'] === 'approved') {
        $status_badge = '<span class="badge bg-success">✅ Approved</span>';
      } else {
        $status_badge = '<span class="badge bg-danger">❌ Rejected</span>';
      }

      $submitted = $approval['submitted_at'] 
        ? date('M d, Y g:i A', $approval['submitted_at'])
        : '<span class="text-muted">Not yet</span>';

      $type_label = $approval['type'] === 'faculty_reference' ? '👨‍🏫 Faculty' : '👔 HoD/Functionary';

      // File download link
      $file_html = '<span class="text-muted">-</span>';
      if (!empty($approval['file_id'])) {
        $file = File::load($approval['file_id']);
        if ($file) {
          $file_url = $file->createFileUrl();
          $file_name = $file->getFilename();
          $file_html = '<a href="' . $file_url . '" target="_blank" class="btn btn-sm btn-outline-primary" title="Download recommendation letter">';
          $file_html .= '<i class="bi bi-file-earmark-pdf"></i> ' . htmlspecialchars($file_name);
          $file_html .= '</a>';
        }
      }

      // Actions column
      $actions_html = '';
      if ($approval['status'] === 'pending') {
        $actions_html .= '<a href="/admin/internship/reference/resend/' . $approval['id'] . '" ';
        $actions_html .= 'class="btn btn-sm btn-outline-secondary me-1" ';
        $actions_html .= 'title="Resend approval email" ';
        $actions_html .= 'onclick="return confirm(\'Resend approval email to ' . htmlspecialchars($approval['email']) . '?\')">';
        $actions_html .= '<i class="bi bi-envelope"></i> Resend';
        $actions_html .= '</a>';
      }

      $output .= '<tr>';
      $output .= '<td>' . $type_label . '</td>';
      $output .= '<td>' . htmlspecialchars($approval['name']) . '</td>';
      $output .= '<td><small>' . htmlspecialchars($approval['email']) . '</small></td>';
      $output .= '<td>' . htmlspecialchars($approval['designation'] ?? 'N/A') . '</td>';
      $output .= '<td>' . $status_badge . $token_warning . '</td>';
      $output .= '<td><small>' . $submitted . '</small></td>';
      $output .= '<td>' . $file_html . '</td>';
      $output .= '<td>' . $actions_html . '</td>';
      $output .= '</tr>';

      // Show comments if available
      if (!empty($approval['comments']) && $approval['status'] !== 'pending') {
        $output .= '<tr class="table-secondary">';
        $output .= '<td colspan="8"><small><strong>Comments:</strong> ' . nl2br(htmlspecialchars($approval['comments'])) . '</small></td>';
        $output .= '</tr>';
      }
    }

    $output .= '</tbody>';
    $output .= '</table>';
    $output .= '</div>';

    return $output;
  }

}
