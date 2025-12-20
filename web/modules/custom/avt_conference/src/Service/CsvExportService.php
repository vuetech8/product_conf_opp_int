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

  /**
   * Export all submissions for a conference to CSV.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   CSV file response.
   */
  public function exportConferenceToCsv($conference_id) {
    $conference = \Drupal\node\Entity\Node::load($conference_id);
    
    if (!$conference || $conference->bundle() !== 'conference') {
      throw new \Exception('Conference not found.');
    }

    $webform_field = $conference->get('field_conference_webforms');
    if ($webform_field->isEmpty()) {
      throw new \Exception('No webforms found for this conference.');
    }

    // Collect all submissions from all webforms
    $all_data = [];
    $headers_added = FALSE;

    foreach ($webform_field as $item) {
      $webform_id = $item->target_id;
      $webform = Webform::load($webform_id);
      
      if (!$webform) {
        continue;
      }

      // Get submissions for this webform
      $query = $this->entityTypeManager->getStorage('webform_submission')
        ->getQuery()
        ->condition('webform_id', $webform_id)
        ->sort('created', 'DESC');

      $sids = $query->execute();
      $submissions = $this->entityTypeManager->getStorage('webform_submission')->loadMultiple($sids);

      // Add webform name to differentiate
      foreach ($submissions as $submission) {
        $data = $submission->getData();
        $data['_webform_name'] = $webform->label();
        $data['_submission_id'] = $submission->id();
        $data['_created'] = date('Y-m-d H:i:s', $submission->getCreatedTime());
        $all_data[] = $data;
      }
    }

    // Generate CSV
    $output = fopen('php://temp', 'w');
    
    if (!empty($all_data)) {
      // Use keys from first submission as headers
      $headers = array_keys($all_data[0]);
      fputcsv($output, $headers);
      
      foreach ($all_data as $row) {
        $csv_row = [];
        foreach ($headers as $header) {
          $value = $row[$header] ?? '';
          if (is_array($value)) {
            $value = implode(', ', $value);
          }
          $csv_row[] = $value;
        }
        fputcsv($output, $csv_row);
      }
    }

    rewind($output);
    $csv_content = stream_get_contents($output);
    fclose($output);

    // Create response
    $date = date('Y-m-d');
    $conf_title = preg_replace('/[^a-z0-9]+/i', '_', strtolower($conference->getTitle()));
    $filename = "{$conf_title}_all_submissions_{$date}.csv";
    
    $response = new Response($csv_content);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
    
    return $response;
  }

}
