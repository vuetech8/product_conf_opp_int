<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\avt_internship\Service\DocumentGenerationService;
use Drupal\avt_internship\Service\OfferManagementService;
use Drupal\file\Entity\File;

/**
 * Controller for document generation and management actions.
 */
class DocumentGenerationController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The document generation service.
   *
   * @var \Drupal\avt_internship\Service\DocumentGenerationService
   */
  protected $documentGeneration;

  /**
   * The offer management service.
   *
   * @var \Drupal\avt_internship\Service\OfferManagementService
   */
  protected $offerManagement;

  /**
   * The activity log service.
   *
   * @var \Drupal\avt_internship\Service\ActivityLogService
   */
  protected $activityLog;

  /**
   * Constructs a DocumentGenerationController object.
   */
  public function __construct(Connection $database, DocumentGenerationService $document_generation, OfferManagementService $offer_management, $activity_log = NULL) {
    $this->database = $database;
    $this->documentGeneration = $document_generation;
    $this->offerManagement = $offer_management;
    $this->activityLog = $activity_log;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('avt_internship.document_generation'),
      $container->get('avt_internship.offer_management'),
      $container->get('avt_internship.activity_log')
    );
  }

  /**
   * Generate offer letter.
   */
  public function generateOfferLetter($submission_id) {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      $webform_id = $submission->getWebform()->id();
      $result = $this->documentGeneration->generateOfferLetter($submission_id);

      if ($result['success']) {
        // Log offer generation activity
        if ($this->activityLog) {
          $data = $submission->getData();
          $this->activityLog->logActivity(
            $submission_id,
            'offer_generated',
            'offer_generated',
            NULL,
            [
              'document_number' => $result['document_number'],
              'student_name' => $data['student_name'] ?? '',
            ]
          );
        }

        $this->messenger()->addStatus($this->t('Offer letter generated successfully. Document Number: @number', [
          '@number' => $result['document_number'],
        ]));

        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }
      else {
        $this->messenger()->addError($this->t('Failed to generate offer letter: @error', [
          '@error' => $result['error'],
        ]));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Send offer letter email.
   */
  public function sendOfferLetter($submission_id) {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      $webform_id = $submission->getWebform()->id();
      
      // Get existing offer letter document
      $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');

      if (!$document) {
        $this->messenger()->addError($this->t('No offer letter found. Please generate one first.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Generate token and send email
      $token_data = $this->offerManagement->generateOfferToken($submission_id, $document->id);
      $email_sent = $this->offerManagement->sendOfferLetterEmail($submission_id, $document->id, $token_data['token']);

      if ($email_sent) {
        // Log offer sent activity
        if ($this->activityLog) {
          $data = $submission->getData();
          $this->activityLog->logActivity(
            $submission_id,
            'offer_sent',
            'offer_sent',
            'offer_generated',
            [
              'sent_to' => $data['email'] ?? '',
              'document_number' => $document->document_number,
              'expires_at' => $token_data['expiry_date'],
            ]
          );
        }

        $this->messenger()->addStatus($this->t('Offer letter sent successfully. Expires on: @date', [
          '@date' => $token_data['expiry_date'],
        ]));
      }
      else {
        $this->messenger()->addError($this->t('Failed to send offer letter email.'));
      }

      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Resend offer letter with new token.
   */
  public function resendOfferLetter($submission_id) {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      $webform_id = $submission->getWebform()->id();
      $reason = \Drupal::request()->request->get('reason') ?? 'Manual resend by admin';
      $expiry_days = \Drupal::request()->request->get('expiry_days');

      $result = $this->offerManagement->resendOfferEmail($submission_id, $reason, $expiry_days);

      if ($result['success']) {
        $this->messenger()->addStatus($this->t('Offer letter resent successfully.'));
      }
      else {
        $this->messenger()->addError($this->t('Failed to resend offer: @error', [
          '@error' => $result['error'],
        ]));
      }

      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Download offer letter PDF.
   */
  public function downloadOfferLetter($submission_id) {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      $webform_id = $submission->getWebform()->id();
      $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');

      if (!$document) {
        $this->messenger()->addError($this->t('Offer letter not found.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      $uri = $file->getFileUri();
      $filename = basename($uri);
      $content = file_get_contents($uri);

      $response = new Response($content);
      $response->headers->set('Content-Type', 'application/pdf');
      $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
      $response->headers->set('Content-Length', strlen($content));

      return $response;
    }
    catch (\Exception $e) {
      $submission = WebformSubmission::load($submission_id);
      if ($submission) {
        $webform_id = $submission->getWebform()->id();
        $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Preview offer letter PDF.
   */
  public function previewOfferLetter($submission_id) {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      $webform_id = $submission->getWebform()->id();
      $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');

      if (!$document) {
        $this->messenger()->addError($this->t('Offer letter not found.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      $uri = $file->getFileUri();
      $content = file_get_contents($uri);

      $response = new Response($content);
      $response->headers->set('Content-Type', 'application/pdf');
      $response->headers->set('Content-Disposition', 'inline; filename="preview.pdf"');

      return $response;
    }
    catch (\Exception $e) {
      $submission = WebformSubmission::load($submission_id);
      if ($submission) {
        $webform_id = $submission->getWebform()->id();
        $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Generate completion certificate.
   */
  public function generateCertificate($submission_id) {
    try {
      // Get webform_id from submission
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      $webform_id = $submission ? $submission->getWebform()->id() : null;
      
      // Check if certificate already exists
      $existing_certificate = $this->documentGeneration->getDocument($submission_id, 'certificate');
      
      if ($existing_certificate) {
        $this->messenger()->addWarning($this->t('Certificate already exists. Document Number: @number', [
          '@number' => $existing_certificate->document_number,
        ]));
        $redirect_url = $webform_id ? '/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id : '/dean/internship-dashboard';
        return new RedirectResponse($redirect_url);
      }
      
      $result = $this->documentGeneration->generateCertificate($submission_id);

      if ($result['success']) {
        // Log certificate generation activity
        if ($this->activityLog) {
          $data = $submission->getData();
          $this->activityLog->logActivity(
            $submission_id,
            'certificate_generated',
            'certificate_generated',
            'completed',
            [
              'document_number' => $result['document_number'],
              'student_name' => $data['student_name'] ?? '',
            ]
          );
        }

        $this->messenger()->addStatus($this->t('Certificate generated successfully. Document Number: @number', [
          '@number' => $result['document_number'],
        ]));
      }
      else {
        $this->messenger()->addError($this->t('Failed to generate certificate: @error', [
          '@error' => $result['error'],
        ]));
      }

      // Redirect back to offer letters page
      $redirect_url = $webform_id ? '/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id : '/dean/internship-dashboard';
      return new RedirectResponse($redirect_url);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/internship-dashboard');
    }
  }

  /**
   * View certificate PDF inline in browser.
   */
  public function viewCertificate($submission_id) {
    try {
      // Get webform_id from submission
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      $webform_id = $submission ? $submission->getWebform()->id() : null;
      
      $document = $this->documentGeneration->getDocument($submission_id, 'certificate');

      if (!$document) {
        $this->messenger()->addError($this->t('Certificate not found.'));
        $redirect_url = $webform_id ? '/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id : '/dean/internship-dashboard';
        return new RedirectResponse($redirect_url);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        $redirect_url = $webform_id ? '/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id : '/dean/internship-dashboard';
        return new RedirectResponse($redirect_url);
      }

      $uri = $file->getFileUri();
      $filename = basename($uri);
      $content = file_get_contents($uri);

      $response = new Response($content);
      $response->headers->set('Content-Type', 'application/pdf');
      $response->headers->set('Content-Disposition', 'inline; filename="' . $filename . '"');
      $response->headers->set('Content-Length', strlen($content));

      return $response;
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Download certificate PDF.
   */
  public function downloadCertificate($submission_id) {
    try {
      // Get webform_id from submission
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      $webform_id = $submission ? $submission->getWebform()->id() : null;
      
      $document = $this->documentGeneration->getDocument($submission_id, 'certificate');

      if (!$document) {
        $this->messenger()->addError($this->t('Certificate not found.'));
        $redirect_url = $webform_id ? '/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id : '/dean/internship-dashboard';
        return new RedirectResponse($redirect_url);
      }

      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        $redirect_url = $webform_id ? '/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id : '/dean/internship-dashboard';
        return new RedirectResponse($redirect_url);
      }

      $uri = $file->getFileUri();
      $filename = basename($uri);
      $content = file_get_contents($uri);

      $response = new Response($content);
      $response->headers->set('Content-Type', 'application/pdf');
      $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
      $response->headers->set('Content-Length', strlen($content));

      return $response;
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/admin/internship/submissions/' . $submission_id);
    }
  }

  /**
   * Send certificate via email to student.
   */
  public function sendCertificateEmail($submission_id) {
    try {
      // Get webform_id from submission
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/internship-dashboard');
      }

      $webform_id = $submission->getWebform()->id();
      $data = $submission->getData();
      
      // Get certificate document
      $certificate = $this->documentGeneration->getDocument($submission_id, 'certificate');
      if (!$certificate) {
        $this->messenger()->addError($this->t('Certificate not found. Please generate the certificate first.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Get student email
      $student_email = $data['email'] ?? $data['email_address'] ?? $data['email_id'] ?? '';
      if (empty($student_email)) {
        foreach ($data as $key => $value) {
          if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $student_email = $value;
            break;
          }
        }
      }

      if (empty($student_email)) {
        $this->messenger()->addError($this->t('Student email not found.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Get student name
      $student_name = $data['name'] ?? $data['full_name'] ?? 'Student';

      // Get certificate file
      $file = File::load($certificate->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('Certificate file not found.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Prepare email
      $subject = 'Internship Completion Certificate - IIST';
      
      $body = '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
          <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; border-radius: 8px 8px 0 0; text-align: center;">
            <div style="font-size: 48px; margin-bottom: 10px;">🎉</div>
            <h2 style="margin: 0;">Congratulations!</h2>
          </div>
          
          <div style="padding: 30px 20px; background: #f8f9fa;">
            <p style="font-size: 16px; margin-bottom: 20px;">Dear <strong>' . htmlspecialchars($student_name) . '</strong>,</p>
            
            <p style="font-size: 14px; line-height: 1.6;">Congratulations on successfully completing your internship at the <strong>Indian Institute of Space Science and Technology (IIST)</strong>!</p>
            
            <div style="background: white; padding: 20px; border-left: 4px solid #28a745; margin: 20px 0; border-radius: 4px;">
              <h3 style="margin-top: 0; color: #28a745;">Completion Certificate</h3>
              <p style="margin: 0; font-size: 14px;">
                <strong>Document Number:</strong> ' . htmlspecialchars($certificate->document_number) . '<br>
                <strong>Issued Date:</strong> ' . date('F d, Y', $certificate->generated_at) . '
              </p>
            </div>
            
            <p style="font-size: 14px; line-height: 1.6;">Your completion certificate is attached to this email. We wish you all the best in your future endeavors.</p>
            
            <p style="font-size: 13px; color: #666; margin-top: 30px;">
              For any questions, please contact the Internship Coordinator at <a href="mailto:internships@iist.ac.in">internships@iist.ac.in</a>
            </p>
          </div>
          
          <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
            <p style="margin: 0;"><strong>IIST Internship Team</strong></p>
            <p style="margin: 5px 0 0 0;">Indian Institute of Space Science and Technology</p>
          </div>
        </div>
      ';

      // Get file path for attachment
      $file_path = \Drupal::service('file_system')->realpath($file->getFileUri());

      // Send email with attachment
      $result = FALSE;
      if (function_exists('avt_send_email')) {
        $result = avt_send_email(
          $student_email,
          $subject,
          $body,
          [
            'name' => $student_name,
            'attachments' => [$file_path],
          ]
        );
      }

      if ($result) {
        $this->messenger()->addStatus($this->t('Certificate sent successfully to @email', [
          '@email' => $student_email,
        ]));
        
        \Drupal::logger('avt_internship')->info('Certificate emailed to @email for submission @sid', [
          '@email' => $student_email,
          '@sid' => $submission_id,
        ]);
      }
      else {
        $this->messenger()->addError($this->t('Failed to send certificate email.'));
      }

      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/internship-dashboard');
    }
  }

  /**
   * Delete certificate.
   */
  public function deleteCertificate($submission_id) {
    try {
      // Get webform_id from submission
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/internship-dashboard');
      }

      $webform_id = $submission->getWebform()->id();
      
      // Get certificate document
      $certificate = $this->documentGeneration->getDocument($submission_id, 'certificate');
      if (!$certificate) {
        $this->messenger()->addWarning($this->t('No certificate found to delete.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Delete the file if it exists
      if ($certificate->file_id) {
        $file = File::load($certificate->file_id);
        if ($file) {
          $file->delete();
        }
      }

      // Delete the database record
      $connection = \Drupal::database();
      $connection->delete('avt_internship_documents')
        ->condition('submission_id', $submission_id)
        ->condition('document_type', 'certificate')
        ->execute();

      $this->messenger()->addStatus($this->t('Certificate deleted successfully. You can now generate a new certificate.'));
      
      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error deleting certificate: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/internship-dashboard');
    }
  }

  /**
   * Offer management page.
   */
  public function offerManager($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return new RedirectResponse('/admin/internship/submissions');
    }

    $raw_data = $submission->getData();
    
    // Check if this is a multi-preference summer internship
    $is_summer = ($raw_data['internship_type'] ?? '') === 'summer_internship';
    $has_prefs = !empty($raw_data['first_preference']) || 
                 !empty($raw_data['second_preference']) || 
                 !empty($raw_data['third_preference']);
    
    if ($is_summer && $has_prefs) {
      // Use progressive offer UI
      return $this->buildProgressiveOfferManager($submission, $raw_data);
    }
    
    // Standard offer manager for non-multi-preference
    $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');
    $certificate_data = $this->documentGeneration->getDocument($submission_id, 'certificate');
    $offer_status = $this->offerManagement->getOfferStatus($submission_id);
    $can_resend = $this->offerManagement->canResendOffer($submission_id);
    $config = $this->config('avt_internship.offer_letter_settings');
    
    // Format certificate data for template
    $certificateData = NULL;
    if ($certificate_data) {
      $certificateData = [
        'document_number' => $certificate_data->document_number,
        'generated_at' => $certificate_data->generated_at,
        'file_id' => $certificate_data->file_id,
      ];
    }

    // Get applicant name - try all possible field name variations
    $applicant_name = '';
    
    // Try composite name fields first
    if (!empty($raw_data['applicant_name'])) {
      $applicant_name = $raw_data['applicant_name'];
    }
    elseif (!empty($raw_data['name'])) {
      $applicant_name = $raw_data['name'];
    }
    elseif (!empty($raw_data['full_name'])) {
      $applicant_name = $raw_data['full_name'];
    }
    // Try first + last name combinations
    else {
      $first_name = $raw_data['first_name'] ?? $raw_data['name_first'] ?? $raw_data['firstname'] ?? '';
      $last_name = $raw_data['last_name'] ?? $raw_data['name_last'] ?? $raw_data['lastname'] ?? '';
      $applicant_name = trim($first_name . ' ' . $last_name);
    }
    
    // If still empty, try getting from submission owner
    if (empty($applicant_name)) {
      $owner = $submission->getOwner();
      if ($owner) {
        $applicant_name = $owner->getDisplayName();
      }
    }
    
    // Final fallback
    if (empty($applicant_name)) {
      $applicant_name = 'Unknown Applicant';
    }
    
    // Get email - search through all data keys for email field
    $email = '';
    
    // First try common email field names
    $email_fields = ['email', 'email_address', 'applicant_email', 'e_mail', 'contact_email', 'student_email'];
    foreach ($email_fields as $field) {
      if (!empty($raw_data[$field]) && filter_var($raw_data[$field], FILTER_VALIDATE_EMAIL)) {
        $email = $raw_data[$field];
        break;
      }
    }
    
    // If not found, search all fields for email pattern
    if (empty($email)) {
      foreach ($raw_data as $key => $value) {
        if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
          $email = $value;
          break;
        }
      }
    }
    
    // If email not found in data, try getting from submission owner
    if (empty($email)) {
      $owner = $submission->getOwner();
      if ($owner) {
        $email = $owner->getEmail();
      }
    }
    
    // Final fallback
    if (empty($email)) {
      $email = 'N/A';
    }

    // Get webform information
    $webform = $submission->getWebform();
    $webform_title = $webform ? $webform->label() : 'N/A';
    
    // Get submission date
    $submitted_date = date('M d, Y H:i', $submission->getCreatedTime());
    
    // Get faculty review status
    $faculty_status = $raw_data['faculty_review_status'] ?? 'Pending';
    
    // Get dean/admin review status
    $dean_status = $raw_data['application_status'] ?? 'Pending';

    // Prepare display data - merge custom display fields with raw submission data
    $data = array_merge($raw_data, [
      'name' => $applicant_name,
      'email' => $email,
      'programme' => $webform_title,
      'submitted_date' => $submitted_date,
      'faculty_status' => ucfirst(str_replace('_', ' ', $faculty_status)),
      'dean_status' => ucfirst(str_replace('_', ' ', $dean_status)),
    ]);

    $build = [
      '#theme' => 'offer_manager',
      '#submission' => $submission,
      '#data' => $data,
      '#document' => $document,
      '#certificateData' => $certificateData,
      '#offer_status' => $offer_status,
      '#can_resend' => $can_resend,
      '#config' => $config,
      '#attached' => [
        'library' => [
          'avt_internship/offer_manager',
        ],
      ],
    ];

    return $build;
  }

  /**
   * Get offer status (AJAX).
   */
  public function getOfferStatus($submission_id) {
    $offer = $this->offerManagement->getOfferStatus($submission_id);
    $document = $this->documentGeneration->getDocument($submission_id, 'offer_letter');
    $can_resend = $this->offerManagement->canResendOffer($submission_id);

    $data = [
      'offer' => $offer ? [
        'status' => $offer->status,
        'sent_at' => $offer->sent_at ? date('F d, Y H:i', $offer->sent_at) : NULL,
        'expires_at' => $offer->expires_at ? date('F d, Y H:i', $offer->expires_at) : NULL,
        'responded_at' => $offer->responded_at ? date('F d, Y H:i', $offer->responded_at) : NULL,
        'response_type' => $offer->response_type,
        'rejection_reason' => $offer->rejection_reason,
        'resend_count' => $offer->resend_count,
        'reminder_sent_count' => $offer->reminder_sent_count,
      ] : NULL,
      'document' => $document ? [
        'document_number' => $document->document_number,
        'generated_at' => date('F d, Y H:i', $document->generated_at),
        'sent_at' => $document->sent_at ? date('F d, Y H:i', $document->sent_at) : NULL,
      ] : NULL,
      'can_resend' => $can_resend,
    ];

    return new JsonResponse($data);
  }

  /**
   * Resend modal form (AJAX).
   */
  public function resendModal($submission_id) {
    $config = $this->config('avt_internship.offer_letter_settings');
    $reasons = $config->get('resend_reason_options') ?? '';
    $reason_options = array_filter(array_map('trim', explode("\n", $reasons)));

    $build = [
      '#theme' => 'resend_modal',
      '#submission_id' => $submission_id,
      '#reason_options' => $reason_options,
      '#attached' => [
        'library' => [
          'avt_internship/resend_modal',
        ],
      ],
    ];

    return $build;
  }

  /**
   * Dean Offer Letters Overview - All offer letters for a specific webform.
   */
  public function deanOfferLettersOverview($webform_id) {
    $webform = \Drupal::entityTypeManager()->getStorage('webform')->load($webform_id);
    
    if (!$webform) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    // Get all submissions for this webform with approved status
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    $submission_ids = $query->execute();

    $offer_letters = [];
    foreach ($submission_ids as $submission_id) {
      $submission = WebformSubmission::load($submission_id);
      $data = $submission->getData();
      
      // Only show approved applications
      $status = $data['application_status'] ?? 'pending';
      if ($status !== 'approved') {
        continue;
      }

      // Check if offer letter exists
      $document = $this->database->select('avt_internship_documents', 'd')
        ->fields('d')
        ->condition('submission_id', $submission_id)
        ->condition('document_type', 'offer_letter')
        ->execute()
        ->fetchObject();

      // Check offer tracking
      $offer = $this->database->select('avt_internship_offer_tracking', 'o')
        ->fields('o')
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchObject();

      // Get applicant name - try all possible field name variations
      $applicant_name = '';
      
      // Try composite name fields first
      if (!empty($data['applicant_name'])) {
        $applicant_name = $data['applicant_name'];
      }
      elseif (!empty($data['name'])) {
        $applicant_name = $data['name'];
      }
      elseif (!empty($data['full_name'])) {
        $applicant_name = $data['full_name'];
      }
      // Try first + last name combinations
      else {
        $first_name = $data['first_name'] ?? $data['name_first'] ?? $data['firstname'] ?? '';
        $last_name = $data['last_name'] ?? $data['name_last'] ?? $data['lastname'] ?? '';
        $applicant_name = trim($first_name . ' ' . $last_name);
      }
      
      // If still empty, try getting from submission owner
      if (empty($applicant_name)) {
        $owner = $submission->getOwner();
        if ($owner) {
          $applicant_name = $owner->getDisplayName();
        }
      }
      
      // Final fallback
      if (empty($applicant_name)) {
        $applicant_name = 'Unknown Applicant';
      }
      
      // Get email - search through all data keys for email field
      $email = '';
      
      // First try common email field names
      $email_fields = ['email', 'email_address', 'applicant_email', 'e_mail', 'contact_email', 'student_email'];
      foreach ($email_fields as $field) {
        if (!empty($data[$field]) && filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
          $email = $data[$field];
          break;
        }
      }
      
      // If not found, search all fields for email pattern
      if (empty($email)) {
        foreach ($data as $key => $value) {
          if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $email = $value;
            break;
          }
        }
      }
      
      // If email not found in data, try getting from submission owner
      if (empty($email)) {
        $owner = $submission->getOwner();
        if ($owner) {
          $email = $owner->getEmail();
        }
      }
      
      // Final fallback
      if (empty($email)) {
        $email = 'N/A';
      }
      
      $offer_letters[] = [
        'submission_id' => $submission_id,
        'applicant_name' => $applicant_name,
        'email' => $email,
        'created' => date('M d, Y', $submission->getCreatedTime()),
        'document' => $document,
        'offer' => $offer,
      ];
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>📄 Offer Letters - ' . $webform->label() . '</h1>
          <p>Manage offer letters for approved applications</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/webform/' . $webform_id . '/applications" class="btn-back">← Applications</a>
        <a href="/dean/webform/' . $webform_id . '/certificates" class="btn btn-info">🎓 Certificates</a>
      </div>',
    ];

    // Build table matching applications listing design
    $table_html = '<div class="applications-table-wrapper">
      <table class="applications-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>APPLICANT NAME</th>
            <th>EMAIL</th>
            <th>SUBMITTED</th>
            <th>OFFER STATUS</th>
            <th>ACTIONS</th>
          </tr>
        </thead>
        <tbody>';
    
    if (empty($offer_letters)) {
      $table_html .= '<tr><td colspan="6" style="text-align: center; padding: 40px;">📄 No approved applications found for this program.</td></tr>';
    } else {
      foreach ($offer_letters as $item) {
        $status_badge = '<span class="status-badge badge-secondary">NOT GENERATED</span>';
        
        if ($item['document']) {
          if ($item['offer']) {
            if ($item['offer']->status === 'accepted') {
              $status_badge = '<span class="status-badge badge-success">ACCEPTED</span>';
            } elseif ($item['offer']->status === 'rejected') {
              $status_badge = '<span class="status-badge badge-danger">REJECTED</span>';
            } elseif ($item['offer']->status === 'expired') {
              $status_badge = '<span class="status-badge badge-warning">EXPIRED</span>';
            } else {
              $status_badge = '<span class="status-badge badge-info">SENT</span>';
            }
          } else {
            $status_badge = '<span class="status-badge badge-primary">GENERATED</span>';
          }
        }
        
        $table_html .= '<tr>
          <td>#' . htmlspecialchars($item['submission_id']) . '</td>
          <td><strong>' . htmlspecialchars($item['applicant_name']) . '</strong></td>
          <td>' . htmlspecialchars($item['email']) . '</td>
          <td>' . $item['created'] . '</td>
          <td>' . $status_badge . '</td>
          <td>
            <a href="/dean/webform/' . $webform_id . '/offer_letters/' . $item['submission_id'] . '" class="btn btn-primary btn-sm">Manage</a>
          </td>
        </tr>';
      }
    }
    
    $table_html .= '</tbody>
      </table>
    </div>';

    $build['table'] = [
      '#markup' => $table_html,
    ];

    $build['back'] = [
      '#markup' => '<div class="dean-links">
        <a href="/dean/webforms" class="btn btn-secondary">← All Webforms</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Dean Certificates Overview - All certificates for a specific webform.
   */
  public function deanCertificatesOverview($webform_id) {
    $webform = \Drupal::entityTypeManager()->getStorage('webform')->load($webform_id);
    
    if (!$webform) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    // Get all submissions with completed status
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    $submission_ids = $query->execute();

    $certificates = [];
    foreach ($submission_ids as $submission_id) {
      $submission = WebformSubmission::load($submission_id);
      $data = $submission->getData();
      
      // Only show applications where offer was accepted
      $offer = $this->database->select('avt_internship_offer_tracking', 'o')
        ->fields('o')
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetchObject();

      if (!$offer || $offer->status !== 'accepted') {
        continue;
      }

      // Check if certificate exists
      $document = $this->database->select('avt_internship_documents', 'd')
        ->fields('d')
        ->condition('submission_id', $submission_id)
        ->condition('document_type', 'certificate')
        ->execute()
        ->fetchObject();

      // Get applicant name - try all possible field name variations
      $applicant_name = '';
      
      // Try composite name fields first
      if (!empty($data['applicant_name'])) {
        $applicant_name = $data['applicant_name'];
      }
      elseif (!empty($data['name'])) {
        $applicant_name = $data['name'];
      }
      elseif (!empty($data['full_name'])) {
        $applicant_name = $data['full_name'];
      }
      // Try first + last name combinations
      else {
        $first_name = $data['first_name'] ?? $data['name_first'] ?? $data['firstname'] ?? '';
        $last_name = $data['last_name'] ?? $data['name_last'] ?? $data['lastname'] ?? '';
        $applicant_name = trim($first_name . ' ' . $last_name);
      }
      
      // If still empty, try getting from submission owner
      if (empty($applicant_name)) {
        $owner = $submission->getOwner();
        if ($owner) {
          $applicant_name = $owner->getDisplayName();
        }
      }
      
      // Final fallback
      if (empty($applicant_name)) {
        $applicant_name = 'Unknown Applicant';
      }
      
      // Get email - search through all data keys for email field (same as offer letters)
      $email = '';
      
      // First try common email field names
      $email_fields = ['email', 'email_address', 'email_id', 'applicant_email', 'e_mail', 'contact_email', 'student_email'];
      foreach ($email_fields as $field) {
        if (!empty($data[$field]) && filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
          $email = $data[$field];
          break;
        }
      }
      
      // If not found, search all fields for email pattern
      if (empty($email)) {
        foreach ($data as $key => $value) {
          if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $email = $value;
            break;
          }
        }
      }
      
      // If email not found in data, try getting from submission owner
      if (empty($email)) {
        $owner = $submission->getOwner();
        if ($owner) {
          $email = $owner->getEmail();
        }
      }
      
      // Final fallback
      if (empty($email)) {
        $email = 'N/A';
      }
      
      $certificates[] = [
        'submission_id' => $submission_id,
        'applicant_name' => $applicant_name,
        'email' => $email,
        'created' => date('M d, Y', $submission->getCreatedTime()),
        'document' => $document,
      ];
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header dean-header">
        <div class="title-block">
          <h1>🎓 Certificates - ' . $webform->label() . '</h1>
          <p>Generate completion certificates for interns</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👨‍💼</span>
          <span class="role-text">Dean Portal</span>
        </div>
      </div>',
    ];

    $build['actions'] = [
      '#markup' => '<div class="topic-actions-bar">
        <a href="/dean/webform/' . $webform_id . '/applications" class="btn-back">← Applications</a>
        <a href="/dean/webform/' . $webform_id . '/offer_letters" class="btn btn-info">📄 Offer Letters</a>
      </div>',
    ];

    // Build table matching offer letters design
    $table_html = '<div class="applications-table-wrapper">
      <table class="applications-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>APPLICANT NAME</th>
            <th>EMAIL</th>
            <th>SUBMITTED</th>
            <th>CERTIFICATE STATUS</th>
            <th>ACTIONS</th>
          </tr>
        </thead>
        <tbody>';
    
    if (empty($certificates)) {
      $table_html .= '<tr><td colspan="6" style="text-align: center; padding: 40px;">🎓 No interns with accepted offers found for this program.</td></tr>';
    } else {
      foreach ($certificates as $item) {
        $status_badge = '<span class="status-badge badge-secondary">PENDING</span>';
        $action_btn = '<a href="/dean/webform/' . $webform_id . '/offer_letters/' . $item['submission_id'] . '" class="btn btn-primary btn-sm">Manage</a>';
        
        if ($item['document']) {
          $status_badge = '<span class="status-badge badge-success">GENERATED</span>';
          $action_btn = '<a href="/dean/download-certificate/' . $item['submission_id'] . '" class="btn btn-success btn-sm">Download</a>';
        }
        
        $table_html .= '<tr>
          <td>#' . htmlspecialchars($item['submission_id']) . '</td>
          <td><strong>' . htmlspecialchars($item['applicant_name']) . '</strong></td>
          <td>' . htmlspecialchars($item['email']) . '</td>
          <td>' . $item['created'] . '</td>
          <td>' . $status_badge . '</td>
          <td>' . $action_btn . '</td>
        </tr>';
      }
    }
    
    $table_html .= '</tbody>
      </table>
    </div>';

    $build['table'] = [
      '#markup' => $table_html,
    ];

    $build['back'] = [
      '#markup' => '<div class="dean-links">
        <a href="/dean/webforms" class="btn btn-secondary">← All Webforms</a>
      </div>',
    ];

    return $build;
  }

  /**
   * Update internship lifecycle status.
   */
  public function updateLifecycleStatus($submission_id, $status = NULL) {
    try {
      $submission = WebformSubmission::load($submission_id);
      if (!$submission) {
        $this->messenger()->addError($this->t('Submission not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }

      $webform_id = $submission->getWebform()->id();
      $request = \Drupal::request();
      // Get status from URL parameter or POST body
      $new_status = $status ?? $request->request->get('status');

      // Validate status value
      $valid_statuses = [
        'not_applicable',
        'offer_sent',
        'offer_accepted',
        'offer_rejected',
        'joined',
        'in_progress',
        'completed',
        'discontinued',
      ];

      if (!in_array($new_status, $valid_statuses)) {
        if ($request->isXmlHttpRequest()) {
          return new JsonResponse(['success' => FALSE, 'message' => 'Invalid lifecycle status.'], 400);
        }
        $this->messenger()->addError($this->t('Invalid lifecycle status.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Check if application is approved
      $data = $submission->getData();
      if (($data['application_status'] ?? '') !== 'approved') {
        if ($request->isXmlHttpRequest()) {
          return new JsonResponse(['success' => FALSE, 'message' => 'Lifecycle status can only be updated for approved applications.'], 400);
        }
        $this->messenger()->addError($this->t('Lifecycle status can only be updated for approved applications.'));
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }

      // Get old status before updating
      $old_status = $data['internship_lifecycle_status'] ?? 'not_applicable';

      // Prepare activity data based on status and POST data
      $activity_data = [];
      
      if ($new_status === 'joined') {
        $activity_data = [
          'student_id' => $request->request->get('student_id'),
          'project_title' => $request->request->get('project_title'),
          'joined_date' => $request->request->get('joined_date'),
          'remarks' => $request->request->get('remarks'),
        ];
        // Store in submission data for quick access
        if (!empty($activity_data['student_id'])) {
          $data['assigned_student_id'] = $activity_data['student_id'];
        }
        if (!empty($activity_data['project_title'])) {
          $data['project_title'] = $activity_data['project_title'];
        }
      }
      elseif ($new_status === 'completed') {
        $activity_data = [
          'project_title' => $request->request->get('project_title'),
          'completion_date' => $request->request->get('completion_date'),
          'project_summary' => $request->request->get('project_summary'),
          'remarks' => $request->request->get('remarks'),
        ];
        if (!empty($activity_data['project_title'])) {
          $data['project_title'] = $activity_data['project_title'];
        }
      }
      elseif ($new_status === 'discontinued') {
        $activity_data = [
          'discontinuation_date' => $request->request->get('discontinuation_date'),
          'reason' => $request->request->get('reason'),
          'remarks' => $request->request->get('remarks'),
        ];
      }

      // Update the lifecycle status
      $data['internship_lifecycle_status'] = $new_status;
      $submission->setData($data);
      $submission->save();
      
      // Log activity if we have the service
      if (!empty($activity_data)) {
        $activity_log = \Drupal::service('avt_internship.activity_log');
        $activity_log->logActivity(
          $submission_id,
          $new_status,
          $new_status,
          $old_status,
          $activity_data
        );
      }

      // Send notifications if status changed
      if ($old_status !== $new_status) {
        $lifecycle_notification = \Drupal::service('avt_internship.lifecycle_notification');
        $changed_by = $this->currentUser()->getDisplayName();
        $lifecycle_notification->notifyLifecycleChange($submission_id, $old_status, $new_status, $changed_by);
      }

      // Get status label for message
      $status_labels = [
        'not_applicable' => 'N/A - Not Yet Approved',
        'offer_sent' => 'Offer Letter Sent',
        'offer_accepted' => 'Offer Accepted by Student',
        'offer_rejected' => 'Offer Rejected by Student',
        'joined' => 'Joined Program',
        'in_progress' => 'Internship In Progress',
        'completed' => 'Completed Successfully',
        'discontinued' => 'Discontinued/Withdrawn',
      ];

      $status_label = $status_labels[$new_status] ?? $new_status;

      // Log the change
      \Drupal::logger('avt_internship')->info('Lifecycle status updated to @status for submission @sid by @user', [
        '@status' => $new_status,
        '@sid' => $submission_id,
        '@user' => $this->currentUser()->getDisplayName(),
      ]);

      // Return JSON response for AJAX requests
      if ($request->isXmlHttpRequest()) {
        return new JsonResponse([
          'success' => TRUE,
          'message' => 'Lifecycle status updated to: ' . $status_label,
          'status' => $new_status,
        ]);
      }

      // Regular form submission - show message and redirect
      $this->messenger()->addStatus($this->t('Lifecycle status updated to: @status', [
        '@status' => $status_label,
      ]));

      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
    }
    catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error updating lifecycle status: @error', [
        '@error' => $e->getMessage(),
      ]);
      
      // Return JSON error for AJAX requests
      $request = \Drupal::request();
      if ($request->isXmlHttpRequest()) {
        return new JsonResponse([
          'success' => FALSE,
          'message' => 'Error updating lifecycle status: ' . $e->getMessage(),
        ], 500);
      }
      
      $this->messenger()->addError($this->t('Error updating lifecycle status: @error', [
        '@error' => $e->getMessage(),
      ]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Build progressive offer manager UI for multi-preference applications.
   */
  protected function buildProgressiveOfferManager($submission, $raw_data) {
    $submission_id = $submission->id();
    $state = $this->offerManagement->getOfferState($submission_id);
    
    // Get applicant info
    $applicant_name = $raw_data['name'] ?? $raw_data['full_name'] ?? 'Unknown Applicant';
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/offer_manager';
    
    $build['header'] = [
      '#markup' => '<div class="offer-manager-header">
        <h1>🎯 Multi-Preference Offer Management</h1>
        <p><strong>Student:</strong> ' . htmlspecialchars($applicant_name) . ' | <strong>Submission:</strong> #' . $submission_id . '</p>
      </div>',
    ];
    
    // Progressive offer UI
    $build['progressive_offers'] = [
      '#markup' => $this->buildProgressiveOfferUI($state, $submission_id, $raw_data),
    ];
    
    $build['back_link'] = [
      '#markup' => '<div style="margin-top: 30px;">
        <a href="/dean/offer-letters-overview" class="btn btn-secondary">← Back to Overview</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Build progressive offer UI based on state.
   */
  protected function buildProgressiveOfferUI($state, $submission_id, $raw_data) {
    if (!$state['is_multi_preference']) {
      return '<p>Not a multi-preference application.</p>';
    }
    
    $html = '<div class="progressive-offer-container">';
    
    // Show state information
    if ($state['completed']) {
      $html .= '<div class="alert alert-success">
        <h3>✅ Offer Process Complete</h3>
        <p>This application has been fully processed.</p>
      </div>';
    }
    
    // Display each preference with its state
    foreach ([1, 2, 3] as $pref_num) {
      if (empty($state['preferences'][$pref_num]['topic_id'])) {
        continue;
      }
      
      $topic_id = $state['preferences'][$pref_num]['topic_id'];
      $topic = \Drupal\node\Entity\Node::load($topic_id);
      $topic_title = $topic ? $topic->getTitle() : 'Unknown Topic';
      
      $is_current = ($state['current_preference'] == $pref_num);
      $is_locked = in_array($pref_num, $state['locked_preferences'] ?? []);
      $has_offer = isset($state['offers'][$pref_num]);
      
      $border_color = ['', '#4CAF50', '#2196F3', '#FF9800'][$pref_num];
      $bg_color = $is_current ? '#fffbf0' : ($is_locked ? '#f5f5f5' : '#f9f9f9');
      
      $html .= '<div class="preference-offer-box" style="border: 2px solid ' . $border_color . '; padding: 20px; margin-bottom: 20px; background: ' . $bg_color . '; border-radius: 8px; position: relative;">';
      
      // Preference header
      $pref_label = ['', '1st Preference', '2nd Preference', '3rd Preference'][$pref_num];
      $html .= '<h3 style="margin-top: 0;">' . $pref_label . ': ' . htmlspecialchars($topic_title) . '</h3>';
      
      if ($has_offer) {
        $offer = $state['offers'][$pref_num];
        $status = $offer['status'];
        
        $status_badges = [
          'pending' => '<span class="badge bg-warning">⏳ Pending Response</span>',
          'accepted' => '<span class="badge bg-success">✅ Accepted</span>',
          'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
          'expired' => '<span class="badge bg-secondary">⌛ Expired</span>',
        ];
        
        $html .= '<p><strong>Offer Status:</strong> ' . ($status_badges[$status] ?? $status) . '</p>';
        
        if ($status == 'pending') {
          $expires_at = date('M j, Y g:i A', $offer['expires_at']);
          $html .= '<p><strong>Expires:</strong> ' . $expires_at . '</p>';
          $html .= '<p><em>Waiting for student response...</em></p>';
        } elseif ($status == 'rejected') {
          $html .= '<p><em>Student rejected this offer.</em></p>';
        } elseif ($status == 'accepted') {
          $html .= '<p><em>🎉 Student accepted this offer!</em></p>';
        }
      } elseif ($is_locked) {
        $html .= '<div class="alert alert-secondary">
          <p>🔒 <strong>Locked</strong> - Cannot send offer until previous preference is resolved.</p>
        </div>';
      } elseif ($is_current && $state['can_send_next']) {
        // Show send button
        $html .= '<div class="alert alert-primary">
          <p><strong>Ready to send offer for this preference</strong></p>
        </div>';
        $html .= '<a href="/dean/send-offer/' . $submission_id . '/preference/' . $pref_num . '" 
                     class="btn btn-primary btn-lg">
                     📧 Send Offer Letter for ' . $pref_label . '
                  </a>';
      } else {
        $html .= '<p><em>Not yet available</em></p>';
      }
      
      $html .= '</div>';
    }
    
    $html .= '</div>';
    return $html;
  }

  /**
   * Send offer letter for specific preference.
   */
  public function sendOfferForPreference($submission_id, $preference_number) {
    try {
      $result = $this->offerManagement->sendOfferForPreference($submission_id, $preference_number);
      
      if ($result['success']) {
        $pref_label = ['1' => '1st', '2' => '2nd', '3' => '3rd'][$preference_number] ?? $preference_number;
        
        $this->messenger()->addStatus($this->t('✅ Offer letter sent for @pref preference: @topic', [
          '@pref' => $pref_label,
          '@topic' => $result['topic'],
        ]));
        
        // Log activity
        if ($this->activityLog) {
          $submission = WebformSubmission::load($submission_id);
          $data = $submission->getData();
          
          $this->activityLog->logActivity(
            $submission_id,
            'offer_sent_preference',
            'offer_sent',
            'offer_generated',
            [
              'preference_number' => $preference_number,
              'topic_title' => $result['topic'],
              'document_number' => $result['document_id'] ?? '',
            ]
          );
        }
      } else {
        $this->messenger()->addError($this->t('❌ Failed to send offer: @error', [
          '@error' => $result['error'],
        ]));
      }
      
      $submission = WebformSubmission::load($submission_id);
      $webform_id = $submission->getWebform()->id();
      
      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error sending preference offer: @error', [
        '@error' => $e->getMessage()
      ]);
      
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

}
