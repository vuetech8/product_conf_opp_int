<?php

namespace Drupal\avt_conference\Service;

use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Service for exporting webform submissions to CSV.
 */
class CsvExportService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a CsvExportService.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Export webform submissions to CSV.
   *
   * @param string $webform_id
   *   The webform ID.
   * @param array $submission_ids
   *   Optional array of specific submission IDs to export.
   * @param array $options
   *   Export options (fields to include, etc.).
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   CSV file response.
   */
  public function exportToCsv($webform_id, array $submission_ids = [], array $options = []) {
    $webform = Webform::load($webform_id);
    
    if (!$webform) {
      throw new \Exception('Webform not found.');
    }

    // Get submissions
    $query = $this->entityTypeManager->getStorage('webform_submission')
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition('webform_id', $webform_id)
      ->sort('created', 'DESC');

    if (!empty($submission_ids)) {
      $query->condition('sid', $submission_ids, 'IN');
    }

    $sids = $query->execute();
    $submissions = $this->entityTypeManager->getStorage('webform_submission')->loadMultiple($sids);

    // Generate CSV content
    $csv_data = $this->generateCsvData($webform, $submissions, $options);

    // Create response
    $filename = $this->generateFilename($webform);
    $response = new Response($csv_data);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

  /**
   * Generate CSV data from submissions.
   */
  protected function generateCsvData(Webform $webform, array $submissions, array $options = []) {
    $elements = $webform->getElementsDecodedAndFlattened();
    
    // Build header row
    $header = ['Submission ID', 'Created', 'User', 'Email'];
    
    foreach ($elements as $key => $element) {
      if (isset($element['#type']) && !in_array($element['#type'], ['webform_markup', 'processed_text'])) {
        $header[] = $element['#title'] ?? $key;
      }
    }

    // Start CSV
    $output = fopen('php://temp', 'w');
    fputcsv($output, $header);

    // Add data rows
    foreach ($submissions as $submission) {
      $row = [
        $submission->id(),
        date('Y-m-d H:i:s', $submission->getCreatedTime()),
        $submission->getOwner()->getDisplayName(),
        $submission->getOwner()->getEmail(),
      ];

      $data = $submission->getData();
      
      foreach ($elements as $key => $element) {
        if (isset($element['#type']) && !in_array($element['#type'], ['webform_markup', 'processed_text'])) {
          $value = $data[$key] ?? '';
          
          // Handle arrays (multiple values)
          if (is_array($value)) {
            $value = implode(', ', $value);
          }
          
          $row[] = $value;
        }
      }

      fputcsv($output, $row);
    }

    rewind($output);
    $csv_content = stream_get_contents($output);
    fclose($output);

    return $csv_content;
  }

  /**
   * Generate filename for CSV export.
   */
  protected function generateFilename(Webform $webform) {
    $date = date('Y-m-d');
    $webform_label = preg_replace('/[^a-z0-9]+/i', '_', strtolower($webform->label()));
    return "{$webform_label}_submissions_{$date}.csv";
  }

}

