<?php

namespace Drupal\avt_conference\Service;

use Drupal\webform\Entity\WebformSubmission;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Service for exporting webform submissions to PDF.
 */
class PdfExportService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a PdfExportService.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Export a single submission to PDF.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   PDF file response.
   */
  public function exportSubmissionToPdf($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    
    if (!$submission) {
      throw new \Exception('Submission not found.');
    }

    $webform = $submission->getWebform();
    $html = $this->generateSubmissionHtml($submission);

    // Generate PDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', TRUE);
    $options->set('isPhpEnabled', TRUE);
    $options->set('defaultFont', 'DejaVu Sans');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $pdf_content = $dompdf->output();

    // Create response
    $filename = 'submission_' . $submission_id . '_' . date('Y-m-d') . '.pdf';
    $response = new Response($pdf_content);
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

  /**
   * Generate HTML for submission PDF.
   */
  protected function generateSubmissionHtml(WebformSubmission $submission) {
    $webform = $submission->getWebform();
    $data = $submission->getData();
    $elements = $webform->getElementsDecodedAndFlattened();

    $html = '
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <style>
        body {
          font-family: DejaVu Sans, sans-serif;
          font-size: 12pt;
          line-height: 1.6;
          color: #333;
        }
        .header {
          text-align: center;
          margin-bottom: 30px;
          padding-bottom: 20px;
          border-bottom: 3px solid #31849b;
        }
        .header h1 {
          color: #31849b;
          margin: 0 0 10px 0;
          font-size: 24pt;
        }
        .meta-info {
          background-color: #f5f5f5;
          padding: 15px;
          margin-bottom: 30px;
          border-left: 4px solid #31849b;
        }
        .meta-info p {
          margin: 5px 0;
        }
        .field-group {
          margin-bottom: 25px;
          page-break-inside: avoid;
        }
        .field-label {
          font-weight: bold;
          color: #31849b;
          margin-bottom: 5px;
        }
        .field-value {
          padding: 10px;
          background-color: #f9f9f9;
          border-left: 3px solid #ddd;
          margin-bottom: 15px;
        }
        .footer {
          margin-top: 50px;
          padding-top: 20px;
          border-top: 2px solid #ddd;
          text-align: center;
          font-size: 10pt;
          color: #666;
        }
      </style>
    </head>
    <body>
      <div class="header">
        <h1>' . htmlspecialchars($webform->label()) . '</h1>
        <p>Submission Report</p>
      </div>
      
      <div class="meta-info">
        <p><strong>Submission ID:</strong> ' . $submission->id() . '</p>
        <p><strong>Submitted by:</strong> ' . htmlspecialchars($submission->getOwner()->getDisplayName()) . '</p>
        <p><strong>Email:</strong> ' . htmlspecialchars($submission->getOwner()->getEmail()) . '</p>
        <p><strong>Submission Date:</strong> ' . date('F d, Y H:i:s', $submission->getCreatedTime()) . '</p>
      </div>
      
      <div class="content">';

    // Add form fields
    foreach ($elements as $key => $element) {
      if (isset($element['#type']) && !in_array($element['#type'], ['webform_markup', 'processed_text'])) {
        $label = $element['#title'] ?? $key;
        $value = $data[$key] ?? '';

        // Handle different field types
        if (is_array($value)) {
          $value = implode(', ', $value);
        }

        if (empty($value)) {
          $value = '<em>(Not provided)</em>';
        }

        $html .= '
        <div class="field-group">
          <div class="field-label">' . htmlspecialchars($label) . '</div>
          <div class="field-value">' . nl2br(htmlspecialchars($value)) . '</div>
        </div>';
      }
    }

    $html .= '
      </div>
      
      <div class="footer">
        <p>Generated on ' . date('F d, Y H:i:s') . '</p>
        <p>© IIST Conference Management System</p>
      </div>
    </body>
    </html>';

    return $html;
  }

  /**
   * Export multiple submissions to a single PDF.
   *
   * @param array $submission_ids
   *   Array of submission IDs.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   PDF file response.
   */
  public function exportMultipleSubmissionsToPdf(array $submission_ids) {
    $html = '';
    
    foreach ($submission_ids as $index => $submission_id) {
      $submission = WebformSubmission::load($submission_id);
      
      if ($submission) {
        if ($index > 0) {
          $html .= '<div style="page-break-before: always;"></div>';
        }
        $html .= $this->generateSubmissionHtml($submission);
      }
    }

    // Generate PDF
    $options = new Options();
    $options->set('isHtml5ParserEnabled', TRUE);
    $options->set('isPhpEnabled', TRUE);
    $options->set('defaultFont', 'DejaVu Sans');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $pdf_content = $dompdf->output();

    // Create response
    $filename = 'submissions_bulk_' . date('Y-m-d') . '.pdf';
    $response = new Response($pdf_content);
    $response->headers->set('Content-Type', 'application/pdf');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

  /**
   * Create ZIP file with individual PDFs for each submission.
   *
   * @param array $submission_ids
   *   Array of submission IDs.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   ZIP file response.
   */
  public function exportSubmissionsAsZip(array $submission_ids) {
    $zip = new \ZipArchive();
    $zip_filename = tempnam(sys_get_temp_dir(), 'submissions_') . '.zip';
    
    if ($zip->open($zip_filename, \ZipArchive::CREATE) !== TRUE) {
      throw new \Exception('Cannot create ZIP file.');
    }

    foreach ($submission_ids as $submission_id) {
      $submission = WebformSubmission::load($submission_id);
      
      if ($submission) {
        $html = $this->generateSubmissionHtml($submission);
        
        $options = new Options();
        $options->set('isHtml5ParserEnabled', TRUE);
        $options->set('defaultFont', 'DejaVu Sans');
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        $pdf_content = $dompdf->output();
        $zip->addFromString('submission_' . $submission_id . '.pdf', $pdf_content);
      }
    }

    $zip->close();

    // Read ZIP file content
    $zip_content = file_get_contents($zip_filename);
    unlink($zip_filename);

    // Create response
    $filename = 'submissions_' . date('Y-m-d') . '.zip';
    $response = new Response($zip_content);
    $response->headers->set('Content-Type', 'application/zip');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

}
