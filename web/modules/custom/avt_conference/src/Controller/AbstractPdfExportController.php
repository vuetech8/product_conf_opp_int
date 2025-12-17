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
    $database = \Drupal::database();
    
    // Get submission data
    $query = $database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('a.id', $abstract_id)
      ->execute();
    $submission = $query->fetchObject();

    if (!$submission) {
      return new Response('Abstract not found', 404);
    }

    // Load webform submission
    $webform_submission = $this->entityTypeManager
      ->getStorage('webform_submission')
      ->load($submission->webform_submission_id);

    if (!$webform_submission) {
      return new Response('Webform submission not found', 404);
    }

    $submission_data = $webform_submission->getData();

    // Get conference details
    $conference = $this->entityTypeManager
      ->getStorage('node')
      ->load($submission->conference_id);

    // Get author details
    $author = $this->entityTypeManager
      ->getStorage('user')
      ->load($submission->author_uid);

    // Get all reviews for this submission
    $reviews_query = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('r.submission_id', $submission->webform_submission_id)
      ->condition('r.status', 'completed')
      ->execute();
    $reviews = $reviews_query->fetchAll();

    // Get reviewer details for each review
    $reviews_data = [];
    foreach ($reviews as $review) {
      $reviewer = null;
      if ($review->reviewer_uid) {
        $reviewer = $this->entityTypeManager
          ->getStorage('user')
          ->load($review->reviewer_uid);
      }
      
      $reviews_data[] = [
        'reviewer_name' => $reviewer ? $reviewer->getDisplayName() : ($review->reviewer_name ?? 'Unknown'),
        'reviewer_email' => $reviewer ? $reviewer->getEmail() : ($review->reviewer_email ?? ''),
        'rating' => $review->overall_rating ?? 'N/A',
        'comments' => $review->reviewer_comments ?? '',
        'recommendation' => $review->recommendation ?? 'N/A',
        'submitted_at' => $review->updated_at ? date('F j, Y, g:i a', $review->updated_at) : 'N/A',
      ];
    }

    // Get all versions
    $versions_query = $database->select('avt_conference_abstract_submissions', 's')
      ->fields('s')
      ->condition('s.conference_id', $submission->conference_id)
      ->condition('s.author_uid', $submission->author_uid)
      ->orderBy('s.version_number', 'ASC')
      ->execute();
    $versions = $versions_query->fetchAll();

    // Generate HTML content
    $html = $this->generatePdfHtml($submission, $submission_data, $conference, $author, $reviews_data, $versions);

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
    $filename = 'abstract_' . $abstract_id . '_v' . $submission->version_number . '_' . date('Ymd_His') . '.pdf';

    // Output PDF
    $response = new Response($dompdf->output());
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

    return $response;
  }

  /**
   * Generate HTML content for PDF.
   */
  protected function generatePdfHtml($submission, $submission_data, $conference, $author, $reviews, $versions) {
    $status_text = $this->getStatusLabel($submission->status);
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <style>
        body {
          font-family: DejaVu Sans, sans-serif;
          font-size: 10pt;
          line-height: 1.6;
          color: #333;
        }
        .header {
          text-align: center;
          background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
          color: white;
          padding: 30px;
          margin-bottom: 30px;
        }
        .header h1 {
          margin: 0 0 10px 0;
          font-size: 24pt;
        }
        .header p {
          margin: 5px 0;
          font-size: 11pt;
        }
        .info-box {
          background: #f8f9fa;
          border-left: 4px solid #667eea;
          padding: 15px;
          margin-bottom: 20px;
        }
        .info-row {
          margin-bottom: 8px;
        }
        .info-label {
          font-weight: bold;
          display: inline-block;
          width: 150px;
          color: #555;
        }
        .section {
          margin-bottom: 25px;
        }
        .section-title {
          background: #667eea;
          color: white;
          padding: 10px 15px;
          font-size: 14pt;
          font-weight: bold;
          margin-bottom: 15px;
        }
        .content-box {
          border: 1px solid #ddd;
          padding: 15px;
          margin-bottom: 15px;
          background: white;
        }
        table {
          width: 100%;
          border-collapse: collapse;
          margin-bottom: 15px;
        }
        table th {
          background: #f1f3f5;
          padding: 10px;
          text-align: left;
          font-weight: bold;
          border: 1px solid #ddd;
        }
        table td {
          padding: 10px;
          border: 1px solid #ddd;
        }
        .review-box {
          border: 1px solid #ddd;
          padding: 15px;
          margin-bottom: 15px;
          background: #fafbfc;
        }
        .review-header {
          background: #e9ecef;
          padding: 8px 12px;
          margin: -15px -15px 15px -15px;
          font-weight: bold;
        }
        .badge {
          display: inline-block;
          padding: 4px 12px;
          border-radius: 4px;
          font-size: 9pt;
          font-weight: bold;
        }
        .badge-info { background: #0dcaf0; color: white; }
        .badge-success { background: #198754; color: white; }
        .badge-warning { background: #ffc107; color: #000; }
        .badge-danger { background: #dc3545; color: white; }
        .footer {
          position: fixed;
          bottom: 0;
          width: 100%;
          text-align: center;
          font-size: 9pt;
          color: #666;
          padding: 10px 0;
          border-top: 1px solid #ddd;
        }
        .page-break {
          page-break-after: always;
        }
      </style>
    </head>
    <body>
      <div class="header">
        <h1>Abstract Submission Report</h1>
        <p><strong>' . ($conference ? $conference->getTitle() : 'Conference') . '</strong></p>
        <p>Generated on ' . date('F j, Y \a\t g:i A') . '</p>
      </div>

      <div class="section">
        <div class="section-title">📋 Submission Information</div>
        <div class="info-box">
          <div class="info-row"><span class="info-label">Abstract ID:</span> #' . $submission->id . '</div>
          <div class="info-row"><span class="info-label">Version:</span> <span class="badge badge-info">Version ' . $submission->version_number . '</span></div>
          <div class="info-row"><span class="info-label">Status:</span> <span class="badge badge-' . $this->getStatusClass($submission->status) . '">' . $status_text . '</span></div>
          <div class="info-row"><span class="info-label">Submitted By:</span> ' . ($author ? $author->getDisplayName() : 'Unknown') . '</div>
          <div class="info-row"><span class="info-label">Email:</span> ' . ($author ? $author->getEmail() : '') . '</div>
          <div class="info-row"><span class="info-label">Submitted On:</span> ' . date('F j, Y, g:i a', $submission->submitted_at) . '</div>
          ' . ($submission->updated_at ? '<div class="info-row"><span class="info-label">Last Updated:</span> ' . date('F j, Y, g:i a', $submission->updated_at) . '</div>' : '') . '
        </div>
      </div>

      <div class="section">
        <div class="section-title">📝 Abstract Details</div>
        <div class="content-box">
          <h3 style="margin-top: 0; color: #667eea;">' . htmlspecialchars($submission_data['title'] ?? 'Untitled') . '</h3>
          
          ' . (isset($submission_data['abstract_text']) ? '
          <div style="margin-bottom: 15px;">
            <strong>Abstract:</strong>
            <div style="text-align: justify; margin-top: 8px;">' . nl2br(htmlspecialchars($submission_data['abstract_text'])) . '</div>
          </div>' : '') . '
          
          ' . (isset($submission_data['keywords']) ? '
          <div style="margin-bottom: 15px;">
            <strong>Keywords:</strong> ' . htmlspecialchars($submission_data['keywords']) . '
          </div>' : '') . '
          
          ' . (isset($submission_data['authors']) ? '
          <div style="margin-bottom: 15px;">
            <strong>Authors:</strong> ' . htmlspecialchars($submission_data['authors']) . '
          </div>' : '') . '
          
          ' . (isset($submission_data['affiliation']) ? '
          <div style="margin-bottom: 15px;">
            <strong>Affiliation:</strong> ' . htmlspecialchars($submission_data['affiliation']) . '
          </div>' : '') . '
        </div>
      </div>';

    // Version History
    if (count($versions) > 1) {
      $html .= '
      <div class="section">
        <div class="section-title">📚 Version History</div>
        <table>
          <thead>
            <tr>
              <th>Version</th>
              <th>Status</th>
              <th>Submitted</th>
              <th>Current</th>
            </tr>
          </thead>
          <tbody>';
      
      foreach ($versions as $ver) {
        $html .= '
            <tr>
              <td>Version ' . $ver->version_number . '</td>
              <td>' . $this->getStatusLabel($ver->status) . '</td>
              <td>' . date('M j, Y g:i A', $ver->submitted_at) . '</td>
              <td>' . ($ver->is_latest_version ? '✓ Latest' : '') . '</td>
            </tr>';
      }
      
      $html .= '
          </tbody>
        </table>
      </div>';
    }

    // Reviews section
    if (!empty($reviews)) {
      $html .= '
      <div class="section page-break">
        <div class="section-title">⭐ Reviewer Feedback (' . count($reviews) . ' reviews)</div>';
      
      foreach ($reviews as $index => $review) {
        $html .= '
        <div class="review-box">
          <div class="review-header">Review #' . ($index + 1) . ' - ' . htmlspecialchars($review['reviewer_name']) . '</div>
          
          <div style="margin-bottom: 10px;">
            <strong>Rating:</strong> <span class="badge badge-warning">' . $review['rating'] . '/5 ⭐</span>
          </div>
          
          ' . (isset($review['recommendation']) ? '
          <div style="margin-bottom: 10px;">
            <strong>Recommendation:</strong> <span class="badge badge-info">' . htmlspecialchars($review['recommendation']) . '</span>
          </div>' : '') . '
          
          ' . (isset($review['comments']) && !empty($review['comments']) ? '
          <div style="margin-bottom: 10px;">
            <strong>Comments:</strong>
            <div style="background: white; padding: 10px; margin-top: 5px; border-left: 3px solid #667eea;">' . nl2br(htmlspecialchars($review['comments'])) . '</div>
          </div>' : '') . '
          
          <div style="font-size: 9pt; color: #666; margin-top: 10px;">
            <em>Submitted on ' . $review['submitted_at'] . '</em>
          </div>
        </div>';
      }
      
      $html .= '
      </div>';
    }

    // Decision section
    if (isset($submission->admin_decision)) {
      $html .= '
      <div class="section">
        <div class="section-title">✅ Admin Decision</div>
        <div class="content-box">
          <div style="margin-bottom: 10px;">
            <strong>Decision:</strong> <span class="badge badge-' . $this->getDecisionClass($submission->admin_decision) . '">' . strtoupper($submission->admin_decision) . '</span>
          </div>
          
          ' . (isset($submission->admin_comments) && !empty($submission->admin_comments) ? '
          <div>
            <strong>Admin Comments:</strong>
            <div style="background: #f8f9fa; padding: 10px; margin-top: 5px; border-left: 3px solid #667eea;">' . nl2br(htmlspecialchars($submission->admin_comments)) . '</div>
          </div>' : '') . '
          
          ' . (isset($submission->revision_instructions) && !empty($submission->revision_instructions) ? '
          <div style="margin-top: 15px;">
            <strong>Revision Instructions:</strong>
            <div style="background: #fff3cd; padding: 10px; margin-top: 5px; border-left: 3px solid #ffc107;">' . nl2br(htmlspecialchars($submission->revision_instructions)) . '</div>
          </div>' : '') . '
        </div>
      </div>';
    }

    $html .= '
      <div class="footer">
        <p>This is an automated report generated by Conference Management System</p>
        <p>© ' . date('Y') . ' IIST Conference. All Rights Reserved.</p>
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
