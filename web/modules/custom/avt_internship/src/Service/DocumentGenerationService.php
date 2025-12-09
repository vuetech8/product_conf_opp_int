<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\Entity\File;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\user\Entity\User;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Service for generating offer letters and certificates.
 */
class DocumentGenerationService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * Constructs a DocumentGenerationService object.
   */
  public function __construct(Connection $database, ConfigFactoryInterface $config_factory, AccountProxyInterface $current_user, FileSystemInterface $file_system) {
    $this->database = $database;
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
    $this->fileSystem = $file_system;
  }

  /**
   * Generate offer letter PDF.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Result array with success status, document_id, file_id, file_url.
   */
  public function generateOfferLetter($submission_id) {
    try {
      // Load submission data
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        throw new \Exception('Submission not found.');
      }

      $data = $submission->getData();
      $config = $this->configFactory->get('avt_internship.offer_letter_settings');

      // Prepare template variables
      $variables = [
        'student_name' => $data['name'] ?? '',
        'student_email' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
        'programme' => $data['programme'] ?? '',
        'institution' => $data['name_and_location_of_institution'] ?? '',
        'faculty_name' => $this->getFacultyName($data['faculty_supervisor'] ?? ''),
        'start_date' => $data['from_date'] ?? '',
        'end_date' => $data['to_date'] ?? '',
        'document_number' => $this->generateDocumentNumber('OFFER'),
        'generated_date' => date($config->get('date_format') ?? 'F d, Y'),
        'signatory_name' => $config->get('signatory_name') ?? 'Dean',
        'signatory_title' => $config->get('signatory_title') ?? 'Dean (Student Affairs)',
        'required_documents' => $config->get('required_documents_text') ?? '',
        'stipend' => $data['stipend'] ?? 'As per IIST guidelines',
      ];

      // Generate PDF content
      $html = $this->generateOfferLetterHTML($variables);
      $pdf_content = $this->generatePDF($html);

      // Save PDF file - sanitize document number for filename
      $safe_doc_number = str_replace('/', '_', $variables['document_number']);
      $file = $this->savePDFFile($pdf_content, "offer_letter_{$submission_id}_{$safe_doc_number}.pdf", 'offer_letters');

      // Save to documents table
      $document_id = $this->database->insert('avt_internship_documents')
        ->fields([
          'submission_id' => $submission_id,
          'document_type' => 'offer_letter',
          'file_id' => $file->id(),
          'document_number' => $variables['document_number'],
          'generated_by' => $this->currentUser->id(),
          'generated_at' => time(),
          'metadata' => json_encode($variables),
        ])
        ->execute();

      \Drupal::logger('avt_internship')->info('Offer letter generated for submission @sid. Document ID: @doc_id', [
        '@sid' => $submission_id,
        '@doc_id' => $document_id,
      ]);

      return [
        'success' => TRUE,
        'document_id' => $document_id,
        'file_id' => $file->id(),
        'file_url' => $file->createFileUrl(),
        'document_number' => $variables['document_number'],
      ];
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error generating offer letter for submission @sid: @error', [
        '@sid' => $submission_id,
        '@error' => $e->getMessage(),
      ]);

      return [
        'success' => FALSE,
        'error' => $e->getMessage(),
      ];
    }
  }

  /**
   * Generate completion certificate PDF.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Result array with success status, document_id, file_id, file_url.
   */
  public function generateCertificate($submission_id) {
    try {
      // Load submission data
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        throw new \Exception('Submission not found.');
      }

      $data = $submission->getData();
      $config = $this->configFactory->get('avt_internship.offer_letter_settings');

      // Prepare template variables
      $variables = [
        'student_name' => $data['name'] ?? '',
        'programme' => $data['programme'] ?? '',
        'institution' => $data['name_and_location_of_institution'] ?? '',
        'faculty_name' => $this->getFacultyName($data['faculty_supervisor'] ?? ''),
        'start_date' => $data['from_date'] ?? '',
        'end_date' => $data['to_date'] ?? '',
        'document_number' => $this->generateDocumentNumber('CERT'),
        'issue_date' => date($config->get('date_format') ?? 'F d, Y'),
        'signatory_name' => $config->get('signatory_name') ?? 'Dean',
        'signatory_title' => $config->get('signatory_title') ?? 'Dean (Student Affairs)',
      ];

      // Generate PDF content
      $html = $this->generateCertificateHTML($variables);
      $pdf_content = $this->generatePDF($html, 'landscape', 'A4');

      // Save PDF file - sanitize document number for filename
      $safe_doc_number = str_replace('/', '_', $variables['document_number']);
      $file = $this->savePDFFile($pdf_content, "certificate_{$submission_id}_{$safe_doc_number}.pdf", 'certificates');

      // Save to documents table
      $document_id = $this->database->insert('avt_internship_documents')
        ->fields([
          'submission_id' => $submission_id,
          'document_type' => 'certificate',
          'file_id' => $file->id(),
          'document_number' => $variables['document_number'],
          'generated_by' => $this->currentUser->id(),
          'generated_at' => time(),
          'metadata' => json_encode($variables),
        ])
        ->execute();

      \Drupal::logger('avt_internship')->info('Certificate generated for submission @sid. Document ID: @doc_id', [
        '@sid' => $submission_id,
        '@doc_id' => $document_id,
      ]);

      return [
        'success' => TRUE,
        'document_id' => $document_id,
        'file_id' => $file->id(),
        'file_url' => $file->createFileUrl(),
        'document_number' => $variables['document_number'],
      ];
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error generating certificate for submission @sid: @error', [
        '@sid' => $submission_id,
        '@error' => $e->getMessage(),
      ]);

      return [
        'success' => FALSE,
        'error' => $e->getMessage(),
      ];
    }
  }

  /**
   * Get document by submission ID and type.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $document_type
   *   The document type (offer_letter, certificate).
   *
   * @return object|null
   *   Document record or NULL.
   */
  public function getDocument($submission_id, $document_type) {
    return $this->database->select('avt_internship_documents', 'd')
      ->fields('d')
      ->condition('submission_id', $submission_id)
      ->condition('document_type', $document_type)
      ->orderBy('generated_at', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get all documents for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array of document records.
   */
  public function getSubmissionDocuments($submission_id) {
    return $this->database->select('avt_internship_documents', 'd')
      ->fields('d')
      ->condition('submission_id', $submission_id)
      ->orderBy('generated_at', 'DESC')
      ->execute()
      ->fetchAll();
  }

  /**
   * Generate unique document number.
   *
   * @param string $type
   *   Document type prefix (OFFER, CERT).
   *
   * @return string
   *   Unique document number.
   */
  protected function generateDocumentNumber($type) {
    $year = date('Y');
    $count = $this->database->select('avt_internship_documents', 'd')
      ->condition('document_type', $type === 'OFFER' ? 'offer_letter' : 'certificate')
      ->condition('generated_at', strtotime('January 1, ' . $year), '>=')
      ->countQuery()
      ->execute()
      ->fetchField();

    return sprintf('IIST/%s/%s/%04d', $type, $year, $count + 1);
  }

  /**
   * Get faculty name from user ID.
   *
   * @param string $faculty_id
   *   The faculty user ID.
   *
   * @return string
   *   Faculty name.
   */
  protected function getFacultyName($faculty_id) {
    if (empty($faculty_id)) {
      return 'N/A';
    }

    $user = User::load($faculty_id);
    if ($user) {
      return $user->getDisplayName();
    }

    return 'Unknown Faculty';
  }

  /**
   * Generate PDF from HTML content.
   *
   * @param string $html
   *   HTML content.
   * @param string $orientation
   *   Page orientation (portrait or landscape).
   *
   * @return string
   *   PDF binary content.
   */
  protected function generatePDF($html, $orientation = 'portrait', $paper_size = 'A4') {
    $options = new Options();
    $options->set('isHtml5ParserEnabled', TRUE);
    $options->set('isRemoteEnabled', TRUE);
    $options->set('defaultFont', 'Arial');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper($paper_size, $orientation);
    $dompdf->render();

    return $dompdf->output();
  }

  /**
   * Save PDF file to disk.
   *
   * @param string $content
   *   PDF binary content.
   * @param string $filename
   *   File name.
   * @param string $subdirectory
   *   Subdirectory name.
   *
   * @return \Drupal\file\Entity\File
   *   File entity.
   */
  protected function savePDFFile($content, $filename, $subdirectory) {
    $directory = "public://{$subdirectory}";
    $this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

    $destination = $directory . '/' . $filename;
    $uri = $this->fileSystem->saveData($content, $destination, FileSystemInterface::EXISTS_REPLACE);

    $file = File::create([
      'uri' => $uri,
      'status' => 1,
      'uid' => $this->currentUser->id(),
    ]);
    $file->save();

    return $file;
  }

  /**
   * Generate offer letter HTML.
   *
   * @param array $variables
   *   Template variables.
   *
   * @return string
   *   HTML content.
   */
  protected function generateOfferLetterHTML(array $variables) {
    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    body { 
      font-family: 'Times New Roman', Times, serif; 
      margin: 40px;
      line-height: 1.6;
      color: #333;
    }
    .header {
      text-align: center;
      margin-bottom: 30px;
      padding-bottom: 20px;
      border-bottom: 2px solid #0066cc;
    }
    .header h1 {
      color: #0066cc;
      margin: 10px 0;
      font-size: 24px;
    }
    .header p {
      margin: 5px 0;
      font-size: 14px;
    }
    .document-number {
      text-align: right;
      font-weight: bold;
      margin: 20px 0;
    }
    .content {
      margin: 30px 0;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
    }
    table td {
      padding: 10px;
      border: 1px solid #ddd;
    }
    .label {
      font-weight: bold;
      background-color: #f5f5f5;
      width: 40%;
    }
    h3 {
      color: #0066cc;
      margin-top: 30px;
      border-bottom: 1px solid #ddd;
      padding-bottom: 5px;
    }
    ul, ol {
      margin: 15px 0;
      padding-left: 30px;
    }
    li {
      margin: 5px 0;
    }
    .signature {
      margin-top: 50px;
      text-align: right;
    }
    .footer {
      margin-top: 60px;
      text-align: center;
      font-size: 12px;
      color: #666;
      border-top: 1px solid #ddd;
      padding-top: 20px;
    }
  </style>
</head>
<body>
  <div class="header">
    <h1>Indian Institute of Space Science and Technology</h1>
    <p>Thiruvananthapuram, Kerala - 695547</p>
    <p>Email: dean@iist.ac.in | Website: www.iist.ac.in</p>
  </div>
  
  <div class="document-number">
    Ref. No.: {$variables['document_number']}<br>
    Date: {$variables['generated_date']}
  </div>
  
  <div class="content">
    <p>To,<br>
    <strong>{$variables['student_name']}</strong><br>
    {$variables['institution']}</p>
    
    <p>Dear {$variables['student_name']},</p>
    
    <p><strong>Subject: Offer Letter for Internship at IIST</strong></p>
    
    <p>We are pleased to inform you that you have been selected for an internship at the 
    Indian Institute of Space Science and Technology (IIST). Your application has been 
    reviewed and approved by our faculty.</p>
    
    <h3>Internship Details:</h3>
    <table>
      <tr>
        <td class="label">Programme</td>
        <td>{$variables['programme']}</td>
      </tr>
      <tr>
        <td class="label">Supervisor</td>
        <td>{$variables['faculty_name']}</td>
      </tr>
      <tr>
        <td class="label">Duration</td>
        <td>{$variables['start_date']} to {$variables['end_date']}</td>
      </tr>
      <tr>
        <td class="label">Stipend</td>
        <td>{$variables['stipend']}</td>
      </tr>
    </table>
    
    <h3>Terms and Conditions:</h3>
    <ol>
      <li>You must report to the institute on or before {$variables['start_date']}.</li>
      <li>This offer is subject to verification of documents and approval from your parent institution.</li>
      <li>You are required to maintain discipline and follow IIST guidelines throughout the internship.</li>
      <li>Please confirm your acceptance of this offer within 15 days from the date of this letter.</li>
      <li>Any misbehavior or violation of institute rules may lead to termination of the internship.</li>
    </ol>
    
    <h3>Required Documents (to be submitted upon joining):</h3>
    <ul>
HTML;

    $documents = explode("\n", trim($variables['required_documents']));
    foreach ($documents as $doc) {
      $doc = trim($doc, "- \t\n\r\0\x0B");
      if (!empty($doc)) {
        $html .= "<li>{$doc}</li>\n";
      }
    }

    $html .= <<<HTML
    </ul>
    
    <p>We look forward to your positive response and a successful internship at IIST.</p>
    
    <div class="signature">
      <p><strong>{$variables['signatory_name']}</strong><br>
      {$variables['signatory_title']}<br>
      Indian Institute of Space Science and Technology</p>
    </div>
  </div>
  
  <div class="footer">
    <p>This is an official document generated by IIST Internship Management System.</p>
    <p>Document Number: {$variables['document_number']} | Generated on: {$variables['generated_date']}</p>
  </div>
</body>
</html>
HTML;

    return $html;
  }

  /**
   * Generate certificate HTML.
   *
   * @param array $variables
   *   Template variables.
   *
   * @return string
   *   HTML content.
   */
  protected function generateCertificateHTML(array $variables) {
    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    @page { 
      size: A4 landscape; 
      margin: 15mm;
    }
    * { 
      margin: 0; 
      padding: 0; 
      box-sizing: border-box; 
    }
    body { 
      font-family: 'Georgia', serif; 
      margin: 0;
      padding: 0;
    }
    .certificate {
      background: white;
      padding: 20mm 30mm 15mm 30mm;
      border: 10px solid #0066cc;
      min-height: 150mm;
      position: relative;
    }
    .header {
      text-align: center;
      margin-bottom: 20px;
    }
    .header h1 {
      color: #0066cc;
      font-size: 40px;
      margin: 0 0 10px 0;
      text-transform: uppercase;
      letter-spacing: 3px;
    }
    .subheading {
      font-size: 18px;
      color: #666;
      margin: 0;
      font-style: italic;
    }
    .content {
      text-align: center;
      line-height: 1.5;
      font-size: 16px;
      margin: 25px 0;
    }
    .content p {
      margin: 8px 0;
    }
    .student-name {
      font-size: 32px;
      font-weight: bold;
      color: #0066cc;
      margin: 15px 0;
      text-transform: uppercase;
    }
    .details {
      margin: 18px auto;
      text-align: center;
    }
    .details p {
      margin: 5px 0;
    }
    .signature {
      text-align: center;
      margin-top: 25px;
    }
    .signature-line {
      border-top: 2px solid #333;
      width: 200px;
      margin: 20px auto 8px;
    }
    .signature p {
      font-size: 13px;
      line-height: 1.3;
    }
    .footer {
      text-align: center;
      margin-top: 20px;
      padding-top: 15px;
      border-top: 1px solid #e0e0e0;
      font-size: 10px;
      color: #666;
    }
  </style>
</head>
<body>
  <div class="certificate">
    <div class="header">
      <h1>CERTIFICATE OF COMPLETION</h1>
      <p class="subheading">Indian Institute of Space Science and Technology</p>
    </div>
    
    <div class="content">
      <p>This is to certify that</p>
      
      <div class="student-name">{$variables['student_name']}</div>
      
      <p>from <strong>{$variables['institution']}</strong></p>
      
      <p>has successfully completed the internship programme</p>
      
      <div class="details">
        <p><strong>Programme:</strong> {$variables['programme']}</p>
        <p><strong>Supervisor:</strong> {$variables['faculty_name']}</p>
        <p><strong>Duration:</strong> {$variables['start_date']} to {$variables['end_date']}</p>
      </div>
      
      <p>We appreciate their dedication and contribution to the project.</p>
    </div>
    
    <div class="signature">
      <div class="signature-line"></div>
      <p><strong>{$variables['signatory_name']}</strong><br>
      {$variables['signatory_title']}<br>
      Indian Institute of Space Science and Technology</p>
    </div>
    
    <div class="footer">
      <p>Certificate Number: {$variables['document_number']} | Issue Date: {$variables['issue_date']}</p>
    </div>
  </div>
</body>
</html>
HTML;

    return $html;
  }

}
