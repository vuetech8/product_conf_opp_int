<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Drupal\avt_conference\Service\AbstractStatusService;
use Drupal\avt_conference\Helper\AbstractReviewHelper;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Controller for exporting abstract data to PDF.
 */
class AbstractPdfExportController extends ControllerBase {

  /**
   * The abstract status service.
   *
   * @var \Drupal\avt_conference\Service\AbstractStatusService
   */
  protected $abstractStatus;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs an AbstractPdfExportController.
   */
  public function __construct(AbstractStatusService $abstract_status, EntityTypeManagerInterface $entity_type_manager) {
    $this->abstractStatus = $abstract_status;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.abstract_status'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * Export abstract data to PDF.
   */
  public function exportPdf($abstract_id) {
    // Get abstract data using helper function
    $abstract_data = AbstractReviewHelper::getAbstractData($abstract_id);

    if (!$abstract_data) {
      return new Response('Abstract submission not found', 404);
    }

    // Get all reviews for this submission using the helper
    $existing_reviews = AbstractReviewHelper::getReviewsBySubmission($abstract_id);
    $reviews_data = [];
    foreach ($existing_reviews as $review) {
      if ($review->status === 'completed') {
        $reviews_data[] = [
          'reviewer_name' => $review->reviewer_name ?? 'Unknown',
          'reviewer_email' => $review->reviewer_email ?? '',
          'overall_marks' => $review->overall_marks ?? NULL,
          'comments' => $review->reviewer_comments ?? '',
          'recommendation' => $review->recommendation ?? 'N/A',
          'decline_reason' => $review->decline_reason ?? '',
          'submitted_at' => $review->reviewed_at ? date('F j, Y, g:i a', $review->reviewed_at) : 'N/A',
        ];
      }
    }

    // Generate HTML content using helper data
    $html = $this->generatePdfHtml($abstract_data, $reviews_data);

    // Configure Dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    // Create PDF
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Generate filename
    $filename = 'abstract_' . $abstract_id . '_' . date('Ymd_His') . '.pdf';

    // Output PDF
    $response = new Response($dompdf->output());
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

    return $response;
  }

  /**
   * Generate HTML content for PDF.
   */
  protected function generatePdfHtml($abstract_data, $reviews) {
    // Extract data from helper structure
    $meta = $abstract_data['meta'];
    $status = $abstract_data['status'];
    $conference = $abstract_data['conference'];
    $formatted_fields = $abstract_data['fields'];
    $submission_data = $abstract_data['data'];
    
    $status_text = $this->getStatusLabel($status['current']);
    $abstract_title = $meta['title'];
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
          font-family: DejaVu Sans, sans-serif;
          font-size: 10pt;
          line-height: 1.4;
          color: #333;
          background: #f5f5f5;
          padding: 0;
          margin: 0;
        }
        .header {
          background: #4a5568;
          color: white;
          padding: 15px 20px;
          margin: 0;
        }
        .header h1 {
          margin: 0 0 5px 0;
          font-size: 16pt;
        }
        .header p {
          margin: 2px 0;
          font-size: 9pt;
          opacity: 0.9;
        }
        .content {
          padding: 15px 20px;
          background: white;
        }
        .info-table {
          width: 100%;
          border-collapse: collapse;
          margin-bottom: 15px;
          font-size: 9pt;
        }
        .info-table td {
          padding: 6px 10px;
          border: 1px solid #ddd;
        }
        .info-table td:first-child {
          background: #f8f9fa;
          font-weight: bold;
          width: 140px;
          color: #555;
        }
        .section {
          margin-bottom: 15px;
        }
        .section-title {
          background: #667eea;
          color: white;
          padding: 8px 12px;
          font-size: 11pt;
          font-weight: bold;
          margin-bottom: 10px;
        }
        .content-box {
          border: 1px solid #ddd;
          padding: 12px;
          background: #fafbfc;
          font-size: 9pt;
        }
        .abstract-title {
          color: #667eea;
          font-size: 12pt;
          margin-bottom: 10px;
          font-weight: bold;
        }
        .badge {
          display: inline-block;
          padding: 3px 8px;
          border-radius: 3px;
          font-size: 8pt;
          font-weight: bold;
        }
        .badge-info { background: #0dcaf0; color: white; }
        .badge-success { background: #198754; color: white; }
        .badge-warning { background: #ffc107; color: #000; }
        .badge-danger { background: #dc3545; color: white; }
        .review-box {
          border: 1px solid #ddd;
          padding: 10px;
          margin-bottom: 10px;
          background: #fafbfc;
          font-size: 9pt;
        }
        .review-header {
          background: #e9ecef;
          padding: 6px 10px;
          margin: -10px -10px 10px -10px;
          font-weight: bold;
          font-size: 9pt;
        }
        .footer {
          text-align: center;
          font-size: 8pt;
          color: #666;
          padding: 10px;
          border-top: 1px solid #ddd;
          margin-top: 15px;
        }
        .field-row {
          margin-bottom: 8px;
          padding-bottom: 8px;
          border-bottom: 1px solid #eee;
        }
        .field-row:last-child {
          border-bottom: none;
          margin-bottom: 0;
          padding-bottom: 0;
        }
        .field-label {
          font-weight: bold;
          color: #555;
          margin-bottom: 3px;
        }
        .field-value {
          color: #333;
        }
        .field-empty {
          color: #999;
          font-style: italic;
        }
      </style>
    </head>
    <body>
      <div class="header">
        <h1>' . htmlspecialchars($abstract_title) . '</h1>
        <p>' . htmlspecialchars($conference['title']) . ' | Generated: ' . date('M j, Y g:i A') . '</p>
        ' . (!empty($meta['abstract_number']) ? '<p style="margin-top: 5px;"><strong>Abstract No:</strong> ' . htmlspecialchars($meta['abstract_number']) . '</p>' : '') . '
      </div>

      <div class="content">
        <div class="section">
          <div class="section-title">Submission Information</div>
          <table class="info-table">
            ' . (!empty($meta['abstract_number']) ? '<tr><td>Abstract No</td><td><strong>' . htmlspecialchars($meta['abstract_number']) . '</strong></td></tr>' : '') . '
            <tr><td>Submission ID</td><td>#' . $meta['submission_id'] . '</td></tr>
            <tr><td>Status</td><td><span class="badge badge-' . $this->getStatusClass($status['current']) . '">' . $status_text . '</span></td></tr>
            <tr><td>Submitted By</td><td>' . htmlspecialchars($meta['author_name']) . '</td></tr>
            <tr><td>Email</td><td>' . htmlspecialchars($meta['author_email']) . '</td></tr>
            <tr><td>Submitted On</td><td>' . $meta['created_formatted'] . '</td></tr>
            <tr><td>Last Updated</td><td>' . $meta['changed_formatted'] . '</td></tr>
          </table>
        </div>

        <div class="section">
          <div class="section-title">Abstract Details</div>
          <div class="content-box">
            <div class="abstract-title">' . htmlspecialchars($abstract_title) . '</div>';
    
    // Dynamically output all submission fields from helper
    foreach ($formatted_fields as $field) {
      $is_empty = $field['is_empty'] ?? ($field['value'] === '[Empty]');
      $value_class = $is_empty ? 'field-empty' : 'field-value';
      $display_value = $is_empty ? '(Empty)' : nl2br(htmlspecialchars($field['value']));
      
      $html .= '
            <div class="field-row">
              <div class="field-label">' . htmlspecialchars($field['label']) . '</div>
              <div class="' . $value_class . '">' . $display_value . '</div>
            </div>';
    }
    
    $html .= '
          </div>
        </div>';

    // Reviews section
    if (!empty($reviews)) {
      $html .= '
      <div class="section page-break">
        <div class="section-title">Reviewer Feedback (' . count($reviews) . ' reviews)</div>';
      
      foreach ($reviews as $index => $review) {
        // Get recommendation badge
        $rec_badge = '';
        switch ($review['recommendation']) {
          case 'accept':
            $rec_badge = '<span class="badge badge-success">Accept</span>';
            break;
          case 'reject':
            $rec_badge = '<span class="badge badge-danger">Reject</span>';
            break;
          case 'decline':
            $rec_badge = '<span class="badge badge-warning">Declined</span>';
            break;
          default:
            $rec_badge = '<span class="badge badge-info">' . ucfirst(str_replace('_', ' ', $review['recommendation'])) . '</span>';
        }
        
        // Overall marks display
        $marks_display = '';
        if (!empty($review['overall_marks'])) {
          $marks_display = '<span class="badge badge-warning">' . number_format($review['overall_marks'], 1) . '/10</span>';
        } else {
          $marks_display = '<span style="color: #888;">N/A</span>';
        }
        
        $html .= '
        <div class="review-box">
          <div class="review-header">Review #' . ($index + 1) . ' - ' . htmlspecialchars($review['reviewer_email']) . '</div>
          
          <div style="margin-bottom: 8px;">
            <strong>Recommendation:</strong> ' . $rec_badge . '
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Overall Marks:</strong> ' . $marks_display . '
          </div>';
        
        // Show decline reason if declined
        if ($review['recommendation'] === 'decline' && !empty($review['decline_reason'])) {
          $html .= '
          <div style="margin-bottom: 8px;">
            <strong>Reason for Declining:</strong>
            <div style="background: #fff3cd; padding: 8px; margin-top: 3px; border-left: 2px solid #ffc107; font-size: 9pt;">' . nl2br(htmlspecialchars($review['decline_reason'])) . '</div>
          </div>';
        }
        
        // Show feedback if available
        if (!empty($review['comments'])) {
          $html .= '
          <div style="margin-bottom: 8px;">
            <strong>Detailed Feedback:</strong>
            <div style="background: white; padding: 8px; margin-top: 3px; border-left: 2px solid #667eea; font-size: 9pt;">' . nl2br(htmlspecialchars($review['comments'])) . '</div>
          </div>';
        }
        
        $html .= '
          <div style="font-size: 8pt; color: #888;">Submitted: ' . $review['submitted_at'] . '</div>
        </div>';
      }
      
      $html .= '</div>';
    }

    // Decision section from status data
    $admin_decision = $status['decision'];
    if ($admin_decision) {
      $html .= '
        <div class="section">
          <div class="section-title">Admin Decision</div>
          <div class="content-box">
            <div style="margin-bottom: 6px;">
              <strong>Decision:</strong> <span class="badge badge-' . $this->getDecisionClass($admin_decision) . '">' . strtoupper(str_replace('_', ' ', $admin_decision)) . '</span>
            </div>
            
            ' . (!empty($status['decision_comments']) ? '
            <div>
              <strong>Comments:</strong>
              <div style="background: #f8f9fa; padding: 8px; margin-top: 3px; border-left: 2px solid #667eea; font-size: 9pt;">' . nl2br(htmlspecialchars($status['decision_comments'])) . '</div>
            </div>' : '') . '
          </div>
        </div>';
    }

    $html .= '
        <div class="footer">
          Conference Management System | IIST © ' . date('Y') . '
        </div>
      </div>
    </body>
    </html>';

    return $html;
  }

  /**
   * Get Bootstrap class for status.
   */
  protected function getStatusClass($status) {
    $classes = [
      'pending' => 'info',
      'under_review' => 'warning',
      'revision_required' => 'warning',
      'resubmitted' => 'info',
      'accepted' => 'success',
      'rejected' => 'danger',
    ];
    return $classes[$status] ?? 'info';
  }

  /**
   * Get Bootstrap class for decision.
   */
  protected function getDecisionClass($decision) {
    $classes = [
      'accept' => 'success',
      'reject' => 'danger',
      'minor_revision' => 'warning',
      'major_revision' => 'warning',
    ];
    return $classes[$decision] ?? 'info';
  }

  /**
   * Get human-readable status label.
   */
  protected function getStatusLabel($status) {
    $labels = [
      'pending' => 'Pending Review',
      'under_review' => 'Under Review',
      'reviewed' => 'Reviewed',
      'revision_required' => 'Revision Required',
      'resubmitted' => 'Resubmitted',
      'accepted' => 'Accepted',
      'rejected' => 'Rejected',
    ];
    return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
  }

}
