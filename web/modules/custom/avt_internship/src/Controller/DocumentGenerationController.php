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
use Drupal\Component\Utility\Xss;
use Drupal\Core\Render\Markup;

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
              'sent_to' => \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data),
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
      // Check if we're in development mode - skip email sending
      if (avt_internship_is_development_mode()) {
        \Drupal::logger('avt_internship')->info('DEV MODE: Skipped sending certificate email for submission @sid', [
          '@sid' => $submission_id,
        ]);
        $this->messenger()->addStatus($this->t('DEV MODE: Certificate email skipped (would send in production)'));
        
        $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission_id);
        $webform_id = $submission ? $submission->getWebform()->id() : 'unknown';
        return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      }
      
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
      $student_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data);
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
      $student_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data);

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
            'format_html' => FALSE,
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

    // Get applicant info using centralized helper
    $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($raw_data, 'Unknown Applicant', $submission);
    $email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($raw_data, $submission) ?: 'N/A';

    // Get webform information
    $webform = $submission->getWebform();
    $webform_title = $webform ? $webform->label() : 'N/A';
    
    // Get submission date
    $submitted_date = date('M d, Y H:i', $submission->getCreatedTime());
    
    // Get faculty review status from custom table
    $faculty_review = $this->database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['review_status', 'dean_decision'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAssoc();
    
    $faculty_status = $faculty_review ? ucfirst(str_replace('_', ' ', $faculty_review['review_status'])) : 'Pending';
    
    // Get dean/admin review status from faculty_reviews table (dean_decision field)
    $dean_status = $faculty_review && !empty($faculty_review['dean_decision']) 
      ? ucfirst(str_replace('_', ' ', $faculty_review['dean_decision'])) 
      : 'Pending';

    // Check if dean approved from custom table
    $dean_approved = $faculty_review && !empty($faculty_review['dean_decision']) && $faculty_review['dean_decision'] === 'approved';
    
    // Get multi-preference state for summer internships
    $multi_pref_state = $this->offerManagement->getOfferState($submission_id);
    
    // Prepare display data - merge custom display fields with raw submission data
    $data = array_merge($raw_data, [
      'name' => $applicant_name,
      'email' => $email,
      'programme' => $webform_title,
      'submitted_date' => $submitted_date,
      'faculty_status' => $faculty_status,
      'dean_status' => $dean_status,
      // Add dean_decision for template compatibility
      'application_status' => $faculty_review && !empty($faculty_review['dean_decision']) 
        ? $faculty_review['dean_decision'] 
        : null,
    ]);

    $build = [
      '#theme' => 'offer_manager',
      '#submission' => $submission,
      '#data' => $data,
      '#document' => $document,
      '#certificateData' => $certificateData,
      '#offer_status' => $offer_status,
      '#dean_approved' => $dean_approved,
      '#can_resend' => $can_resend,
      '#config' => $config,
      '#multi_pref_state' => $multi_pref_state,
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
      $status = \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($submission_id);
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
        <a href="/dean/webform/' . htmlspecialchars($webform_id, ENT_QUOTES) . '/applications" class="btn-back">← Applications</a>
        <a href="/dean/webform/' . htmlspecialchars($webform_id, ENT_QUOTES) . '/certificates" class="btn btn-info">🎓 Certificates</a>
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
            <a href="/dean/webform/' . htmlspecialchars($webform_id, ENT_QUOTES) . '/offer_letters/' . (int)$item['submission_id'] . '" class="btn btn-primary btn-sm">Manage</a>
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
      if (!\Drupal\avt_internship\Helper\InternshipHelper::isDeanApproved($submission_id)) {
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
    //echo '<pre>';print_r($raw_data);echo '</pre>';exit;
    // Get applicant info using centralized helper
    $applicant_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($raw_data, 'Unknown Applicant', $submission);
    $email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($raw_data, $submission) ?: 'N/A';
    
    // Get webform information
    $webform = $submission->getWebform();
    $webform_title = $webform ? $webform->label() : 'N/A';
    
    // Get submission date
    $submitted_date = date('M d, Y H:i', $submission->getCreatedTime());
    
    // Get faculty and dean status from custom table
    $faculty_review = $this->database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['review_status', 'dean_decision'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAssoc();
    
    $faculty_status = $faculty_review ? ucfirst(str_replace('_', ' ', $faculty_review['review_status'])) : 'Pending';
    $dean_status = $faculty_review && !empty($faculty_review['dean_decision']) 
      ? ucfirst(str_replace('_', ' ', $faculty_review['dean_decision'])) 
      : 'Pending';
    
    // Get lifecycle status from webform submission data (this is the actual saved status)
    $saved_lifecycle_status = $raw_data['internship_lifecycle_status'] ?? 'offer_sent';
    
    // These are advanced statuses that should NEVER be overwritten by offer state logic
    // They represent manual updates made after offer acceptance (joined, completed, discontinued)
    $advanced_statuses = ['joined', 'in_progress', 'completed', 'discontinued'];
    
    // If the saved status is an advanced status, use it directly - don't override
    if (in_array($saved_lifecycle_status, $advanced_statuses)) {
      $lifecycle_status = $saved_lifecycle_status;
    }
    else {
      // For non-advanced statuses, determine lifecycle based on current offer state
      $lifecycle_status = $saved_lifecycle_status;
      
      // For multi-preference: Determine lifecycle based on CURRENT ACTIVE preference
      $current_pref = $state['current_preference'] ?? null;
      if ($current_pref && isset($state['offers'][$current_pref])) {
        $current_offer = $state['offers'][$current_pref];
        
        // Map current preference status to lifecycle status
        switch ($current_offer['status']) {
          case 'generated':
          case 'pending':
            $lifecycle_status = 'offer_sent';
            break;
          case 'accepted':
            $lifecycle_status = 'offer_accepted';
            break;
          case 'rejected':
            // Check if there's a next preference available
            $has_next = false;
            for ($next = $current_pref + 1; $next <= 3; $next++) {
              if (!empty($state['preferences'][$next]['topic_id'])) {
                $has_next = true;
                break;
              }
            }
            // Only show as rejected if no more preferences
            $lifecycle_status = $has_next ? 'offer_sent' : 'offer_rejected';
            break;
        }
      }
      // Check if any preference has been accepted (overrides offer_sent status)
      foreach ([1, 2, 3] as $pref_num) {
        if (isset($state['offers'][$pref_num]) && $state['offers'][$pref_num]['status'] == 'accepted') {
          $lifecycle_status = 'offer_accepted';
          break;
        }
      }
      
      // If not set in data and no offers yet, determine from offer state
      if (empty($lifecycle_status) || $lifecycle_status == 'not_applicable') {
        $lifecycle_status = 'offer_sent';
      }
    }
    
    // Find which preference has been accepted (if any)
    $accepted_pref = null;
    foreach ([1, 2, 3] as $pref_num) {
      if (isset($state['offers'][$pref_num]) && $state['offers'][$pref_num]['status'] == 'accepted') {
        $accepted_pref = $pref_num;
        break;
      }
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/offer_manager';
    
    $html = '<div class="offer-manager-dashboard" data-submission-id="' . $submission_id . '">
      <div class="page-header">
        <div class="header-content">
          <div class="header-left">
            <h1>Offer Letter Management</h1>
            <p class="subtitle">Submission ID: ' . $submission_id . '</p>
          </div>
          <div class="header-actions">
            <a href="/dean/webform/' . $webform->id() . '/offer_letters" class="btn-back">← Back to Offer Letters</a>
            <a href="/dean/internship-dashboard" class="btn-dashboard">🏠 Dashboard</a>
          </div>
        </div>
      </div>';
    
    // Workflow Progress Guide
    $html .= '<div class="workflow-progress">
      <h3>📊 Internship Lifecycle Progress</h3>
      <div class="progress-steps">
        <div class="step ' . (in_array($lifecycle_status, ['offer_sent', 'offer_accepted', 'joined', 'completed']) ? 'completed' : 'pending') . '">
          <div class="step-icon">1</div>
          <div class="step-label">Offer Sent</div>
        </div>
        <div class="step ' . (in_array($lifecycle_status, ['offer_accepted', 'joined', 'completed']) ? 'completed' : ($lifecycle_status == 'offer_rejected' ? 'rejected' : 'pending')) . '">
          <div class="step-icon">2</div>
          <div class="step-label">' . ($lifecycle_status == 'offer_rejected' ? 'Rejected' : 'Accepted') . '</div>
        </div>
        <div class="step ' . (in_array($lifecycle_status, ['joined', 'completed']) ? 'completed' : ($lifecycle_status == 'discontinued' ? 'rejected' : 'pending')) . '">
          <div class="step-icon">3</div>
          <div class="step-label">Joined</div>
        </div>
        <div class="step ' . ($lifecycle_status == 'completed' ? 'completed' : ($lifecycle_status == 'discontinued' ? 'rejected' : 'pending')) . '">
          <div class="step-icon">4</div>
          <div class="step-label">' . ($lifecycle_status == 'discontinued' ? 'Discontinued' : 'Completed') . '</div>
        </div>
      </div>';
    
    // Add certificate prompt if completed but no certificate generated
    $certificate = $this->documentGeneration->getDocument($submission_id, 'certificate');
    if ($lifecycle_status == 'completed' && !$certificate) {
      $html .= '<div class="next-action">
        <strong>✅ Ready for Certificate:</strong> The internship is complete. 
        <a href="/dean/generate-certificate/' . $submission_id . '" style="color: #28a745; font-weight: bold;">Generate Certificate Now →</a>
      </div>';
    }
    
    $html .= '</div>';
    
    $html .= '<div class="dashboard-grid">';
    
    // Left side: Main workflow with preferences accordion
    $html .= '<div class="workflow-container">';
    $html .= $this->buildPreferenceAccordion($state, $submission_id, $raw_data);
    $html .= '</div>';
    
    // Right sidebar: Applicant information
    $html .= '<div class="applicant-info">
      <h2>👤 Applicant Information</h2>
      <div class="info-item">
        <span class="info-label">Name:</span>
        <span class="info-value"><strong>' . htmlspecialchars($applicant_name) . '</strong></span>
      </div>
      <div class="info-item">
        <span class="info-label">Email:</span>
        <span class="info-value">' . htmlspecialchars($email) . '</span>
      </div>
      <div class="info-item">
        <span class="info-label">Application Form:</span>
        <span class="info-value">' . htmlspecialchars($webform_title) . '</span>
      </div>
      <div class="info-item">
        <span class="info-label">Submitted Date:</span>
        <span class="info-value">' . $submitted_date . '</span>
      </div>
      <div class="info-item">
        <span class="info-label">Faculty Status:</span>
        <span class="info-value">' . ucfirst(str_replace('_', ' ', $faculty_status)) . '</span>
      </div>
      <div class="info-item">
        <span class="info-label">Dean Status:</span>
        <span class="info-value">' . ucfirst(str_replace('_', ' ', $dean_status)) . '</span>
      </div>
    </div>';
    
    $html .= '</div></div>';
    
    // Add Resend Modal
    $config = $this->config('avt_internship.offer_letter_settings');
    $resend_reasons = $config->get('resend_reason_options');
    
    // If config is empty, use default reasons
    if (empty($resend_reasons)) {
      $resend_reasons = "Student didn't receive email\nEmail went to spam folder\nStudent requested new link\nOther (please specify)";
    }
    
    $reason_options = array_filter(array_map('trim', explode("\n", $resend_reasons)));
    $max_resend_limit = $config->get('max_resend_limit') ?? 3;
    
    $html .= '<div id="resend-modal-multi-pref" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
      <div class="modal-content" style="background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 600px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.2);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #dee2e6; padding-bottom: 10px;">
          <h3 style="margin: 0; color: #007bff;">🔄 Resend Offer Letter</h3>
          <button type="button" class="close-modal" style="background: none; border: none; font-size: 28px; font-weight: bold; color: #aaa; cursor: pointer;">&times;</button>
        </div>
        <div class="modal-body">
          <form id="resend-form-multi-pref">
            <input type="hidden" id="resend-offer-id" name="offer_id">
            <input type="hidden" id="resend-pref-num" name="preference_number">
            <input type="hidden" id="resend-submission-id" name="submission_id">
            
            <div class="form-group" style="margin-bottom: 15px;">
              <label for="resend-reason" style="display: block; font-weight: bold; margin-bottom: 5px;">Reason for Resending: *</label>
              <select name="reason" id="resend-reason" class="form-control" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <option value="">-- Select a reason --</option>';
    
    foreach ($reason_options as $reason) {
      $html .= '<option value="' . htmlspecialchars($reason) . '">' . htmlspecialchars($reason) . '</option>';
    }
    
    $html .= '</select>
            </div>
            
            <div class="form-group" id="other-reason-group-multi-pref" style="display: none; margin-bottom: 15px;">
              <label for="other-reason-text-multi-pref" style="display: block; font-weight: bold; margin-bottom: 5px;">Please specify the reason: *</label>
              <textarea name="other_reason_text" id="other-reason-text-multi-pref" class="form-control" rows="3" placeholder="Please provide details..." style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px;">
              <label for="expiry-days-multi-pref" style="display: block; font-weight: bold; margin-bottom: 5px;">New Expiry Duration:</label>
              <select name="expiry_days" id="expiry-days-multi-pref" class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <option value="">Use default (' . ($config->get('default_expiry_days') ?? 7) . ' days)</option>
                <option value="7">7 days</option>
                <option value="10">10 days</option>
                <option value="15">15 days</option>
                <option value="21">21 days</option>
                <option value="30">30 days</option>
              </select>
            </div>
            
            <div class="info-box" style="background: #e7f3ff; border-left: 4px solid #007bff; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
              <strong style="color: #004085;">Note:</strong> Resending will generate a new secure link and invalidate the previous one. The student will receive a new email with the updated link.
            </div>
            
            <div class="modal-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
              <button type="button" class="btn btn-secondary close-modal" style="padding: 8px 16px; border: 1px solid #6c757d; background: #6c757d; color: white; border-radius: 4px; cursor: pointer;">
                Cancel
              </button>
              <button type="submit" class="btn btn-primary" style="padding: 8px 16px; border: none; background: #007bff; color: white; border-radius: 4px; cursor: pointer;">
                Send New Offer
              </button>
            </div>
            
            <div id="resend-form-message" style="margin-top: 15px; display: none;"></div>
          </form>
        </div>
      </div>
    </div>';
    
    // Use Markup::create to preserve onclick and other JavaScript event handlers
    $build['content'] = [
      '#markup' => Markup::create($html),
    ];
    
    return $build;
  }

  /**
   * Build preference accordion with workflow steps.
   */
  protected function buildPreferenceAccordion($state, $submission_id, $raw_data) {
    if (!$state['is_multi_preference']) {
      return '<p>Not a multi-preference application.</p>';
    }
    
    $html = '<div class="card workflow-card" style="border-left: 4px solid #007bff;">
      <h2>📋 Multi-Preference Offer Management</h2>
      <p style="color: #666; margin-bottom: 25px; font-size: 14px;">Offers are sent sequentially. If student accepts first preference, other preferences are locked.</p>';
    
    // Find which preference has been accepted (if any)
    $accepted_pref = null;
    foreach ([1, 2, 3] as $pref_num) {
      if (isset($state['offers'][$pref_num]) && $state['offers'][$pref_num]['status'] == 'accepted') {
        $accepted_pref = $pref_num;
        break;
      }
    }
    
    // Build accordion for each preference
    $accordion_id = 'preference-accordion-' . $submission_id;
    $html .= '<div class="accordion" id="' . $accordion_id . '">';
    
    foreach ([1, 2, 3] as $pref_num) {
      if (empty($state['preferences'][$pref_num]['topic_id'])) {
        continue;
      }
      
      $topic_id = $state['preferences'][$pref_num]['topic_id'];
      $topic = \Drupal\node\Entity\Node::load($topic_id);
      $topic_title = $topic ? $topic->getTitle() : 'Unknown Topic';
      
      $has_offer = isset($state['offers'][$pref_num]);
      $is_current = ($state['current_preference'] == $pref_num);
      $is_locked = ($accepted_pref && $pref_num > $accepted_pref);
      
      // Determine if this should be expanded by default
      $is_expanded = false;
      if ($accepted_pref == $pref_num) {
        $is_expanded = true; // Expand accepted preference
      } elseif (!$accepted_pref && $is_current) {
        $is_expanded = true; // Expand current preference if none accepted
      }
      
      $pref_label = ['', '1st Preference', '2nd Preference', '3rd Preference'][$pref_num];
      
      // Determine status badge
      $status_badge = '';
      $header_color = '#f8f9fa';
      if ($has_offer) {
        $offer = $state['offers'][$pref_num];
        $status = $offer['status'];
        
        if ($status == 'accepted') {
          $status_badge = '<span class="badge bg-success">✅ Accepted</span>';
          $header_color = '#d4edda';
        } elseif ($status == 'rejected') {
          $status_badge = '<span class="badge bg-danger">❌ Rejected</span>';
          $header_color = '#f8d7da';
        } elseif ($status == 'pending') {
          $status_badge = '<span class="badge bg-warning">⏳ Pending Response</span>';
          $header_color = '#fff3cd';
        }
      } elseif ($is_locked) {
        $status_badge = '<span class="badge bg-secondary">🔒 Locked</span>';
        $header_color = '#e2e3e5';
      } elseif ($is_current) {
        $status_badge = '<span class="badge bg-primary">📧 Ready to Send</span>';
        $header_color = '#cfe2ff';
      } else {
        $status_badge = '<span class="badge bg-secondary">⏳ Waiting</span>';
      }
      
      $collapse_class = $is_expanded ? 'show' : '';
      $button_collapsed = $is_expanded ? '' : 'collapsed';
      
      $html .= '<div class="accordion-item" style="border: 1px solid #dee2e6; margin-bottom: 10px; border-radius: 8px;">
        <h2 class="accordion-header" id="heading-pref-' . $pref_num . '">
          <button class="accordion-button ' . $button_collapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-pref-' . $pref_num . '" aria-expanded="' . ($is_expanded ? 'true' : 'false') . '" aria-controls="collapse-pref-' . $pref_num . '" style="background: ' . $header_color . '; font-weight: 600;">
            <span style="flex: 1;">' . $pref_label . ': ' . htmlspecialchars($topic_title) . '</span>
            ' . $status_badge . '
          </button>
        </h2>
        <div id="collapse-pref-' . $pref_num . '" class="accordion-collapse collapse ' . $collapse_class . '" aria-labelledby="heading-pref-' . $pref_num . '" data-bs-parent="#' . $accordion_id . '">
          <div class="accordion-body">';
      
      // Build workflow steps for this preference
      if ($is_locked) {
        $html .= '<div style="background: #e2e3e5; border: 1px solid #6c757d; padding: 20px; border-radius: 5px; text-align: center;">
          <strong style="color: #383d41; font-size: 16px;">🔒 Preference Locked</strong>
          <p style="color: #383d41; margin: 10px 0 0 0;">Student has already accepted ' . ['', '1st', '2nd', '3rd'][$accepted_pref] . ' preference. This preference is no longer available.</p>
        </div>';
      } else {
        $html .= $this->buildPreferenceWorkflowSteps($state, $pref_num, $submission_id);
      }
      
      $html .= '</div></div></div>';
    }
    
    $html .= '</div>';  // Close accordion
    
    // Add Lifecycle Management Section if any offer is accepted
    if ($accepted_pref) {
      $html .= $this->buildLifecycleManagementSection($submission_id, $raw_data);
    }
    
    $html .= '</div>';  // Close card
    return $html;
  }
  
  /**
   * Build lifecycle management section for multi-preference offers.
   */
  protected function buildLifecycleManagementSection($submission_id, $raw_data) {
    $lifecycle_status = $raw_data['internship_lifecycle_status'] ?? 'offer_accepted';
    
    $html = '<div style="border-top: 3px solid #dee2e6; margin-top: 30px; padding-top: 25px;">
      <h3 style="color: #6f42c1; margin: 0 0 15px 0; font-size: 18px;">🎓 Step 4-6: Lifecycle & Certificate Management</h3>';
    
    if ($lifecycle_status == 'offer_accepted') {
      // Step 1: Mark as Joined
      $html .= '<div class="workflow-step" style="background: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #ffc107; margin-bottom: 15px;">
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
          <span style="background: #ffc107; color: #000; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px;">1</span>
          <h3 style="margin: 0;">Mark Student as Joined</h3>
        </div>
        <p style="margin-left: 55px; color: #856404; margin-bottom: 10px;">Student accepted the offer. Mark them as joined when they start the internship.</p>
        <button type="button" class="btn btn-success" style="margin-left: 55px;" onclick="toggleJoinedForm()">✓ Mark as Joined</button>
        
        <div id="joined-form-container" style="display: none; margin-top: 20px; margin-left: 55px; background: white; padding: 20px; border-radius: 8px; border: 2px solid #28a745;">
          <h4 style="margin: 0 0 15px 0; color: #28a745;">📝 Enter Joining Details</h4>
          <form id="joined-form">
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Student ID *</label>
              <input type="text" name="student_id" id="student_id" required
                     placeholder="Enter student ID"
                     style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
              <small style="color: #666;">Enter the student ID assigned to this intern</small>
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Project Title *</label>
              <input type="text" name="project_title" id="project_title" required
                     minlength="10"
                     placeholder="Machine Learning Research on Climate Data"
                     style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
              <small style="color: #666;">Minimum 10 characters</small>
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Joining Date *</label>
              <input type="date" name="joined_date" id="joined_date" required
                     value="' . date('Y-m-d') . '"
                     style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Remarks</label>
              <textarea name="remarks" id="remarks" rows="3"
                        placeholder="Optional notes about the joining process"
                        style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
            </div>
            
            <div style="display: flex; gap: 10px;">
              <button type="submit" class="btn btn-primary">💾 Save & Update Status</button>
              <button type="button" class="btn btn-secondary" onclick="toggleJoinedForm()">Cancel</button>
            </div>
            
            <div id="joined-form-message" style="margin-top: 15px; display: none;"></div>
          </form>
        </div>
      </div>';
    } elseif ($lifecycle_status == 'joined') {
      // Joined - show completed/discontinued options
      $html .= '<div class="workflow-step" style="background: #d4edda; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #28a745;">
        <div style="display: flex; align-items: center; gap: 15px;">
          <span style="background: #28a745; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">✓</span>
          <h3 style="margin: 0;">Student Joined</h3>
        </div>
      </div>
      
      <div class="workflow-step" style="background: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #ffc107;">
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
          <span style="background: #ffc107; color: #000; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px;">2</span>
          <h3 style="margin: 0;">Complete or Discontinue Internship</h3>
        </div>
        <p style="margin-left: 55px; color: #856404; margin-bottom: 15px;">Student is currently doing the internship. Update status when finished.</p>
        <div style="margin-left: 55px; display: flex; gap: 10px;">
          <button type="button" class="btn btn-success" onclick="toggleCompletedForm()">✓ Mark as Completed</button>
          <button type="button" class="btn btn-warning" onclick="toggleDiscontinuedForm()">⚠️ Mark as Discontinued</button>
        </div>
        
        <!-- Inline Form for Completed Status -->
        <div id="completed-form-container" style="display: none; margin-top: 20px; background: white; padding: 20px; border-radius: 8px; border: 2px solid #28a745;">
          <h4 style="margin: 0 0 15px 0; color: #28a745;">📝 Enter Completion Details</h4>
          <form id="completed-form">
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Project Title</label>
              <input type="text" name="project_title" id="completed_project_title" readonly
                     value="' . htmlspecialchars($raw_data['project_title'] ?? '') . '"
                     placeholder="Project title from joining"
                     style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; background-color: #f5f5f5; color: #666;">
              <small style="color: #666;">This is the project title entered when the student joined</small>
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Completion Date *</label>
              <input type="date" name="completion_date" id="completion_date" required
                     value="' . date('Y-m-d') . '"
                     style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Project Summary</label>
              <textarea name="project_summary" id="project_summary" rows="4"
                        placeholder="Brief summary of work completed..."
                        style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Remarks</label>
              <textarea name="remarks" id="completed_remarks" rows="3"
                        placeholder="Optional notes..."
                        style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
            </div>
            
            <div style="display: flex; gap: 10px;">
              <button type="submit" class="btn btn-primary">💾 Save & Update Status</button>
              <button type="button" class="btn btn-secondary" onclick="toggleCompletedForm()">Cancel</button>
            </div>
            
            <div id="completed-form-message" style="margin-top: 15px; display: none;"></div>
          </form>
        </div>
        
        <!-- Inline Form for Discontinued Status -->
        <div id="discontinued-form-container" style="display: none; margin-top: 20px; background: white; padding: 20px; border-radius: 8px; border: 2px solid #dc3545;">
          <h4 style="margin: 0 0 15px 0; color: #dc3545;">⚠️ Enter Discontinuation Details</h4>
          <form id="discontinued-form">
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Discontinuation Date *</label>
              <input type="date" name="discontinuation_date" id="discontinuation_date" required
                     value="' . date('Y-m-d') . '"
                     style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Reason *</label>
              <select name="reason" id="discontinuation_reason" required
                      style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                <option value="">-- Select Reason --</option>
                <option value="student_withdrew">Student Withdrew</option>
                <option value="academic_reasons">Academic Reasons</option>
                <option value="health_reasons">Health/Personal Reasons</option>
                <option value="placement_secured">Job/Placement Secured</option>
                <option value="conduct_issues">Conduct Issues</option>
                <option value="other">Other</option>
              </select>
            </div>
            
            <div style="margin-bottom: 15px;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Additional Details *</label>
              <textarea name="remarks" id="discontinued_remarks" rows="4" required
                        placeholder="Please provide details about the discontinuation..."
                        style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
            </div>
            
            <div style="display: flex; gap: 10px;">
              <button type="submit" class="btn btn-primary">💾 Save & Update Status</button>
              <button type="button" class="btn btn-secondary" onclick="toggleDiscontinuedForm()">Cancel</button>
            </div>
            
            <div id="discontinued-form-message" style="margin-top: 15px; display: none;"></div>
          </form>
        </div>
      </div>';
    } elseif ($lifecycle_status == 'completed') {
      $html .= '<div class="workflow-step" style="background: #d4edda; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #28a745;">
        <div style="display: flex; align-items: center; gap: 15px;">
          <span style="background: #28a745; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">✓</span>
          <h3 style="margin: 0;">Internship Completed</h3>
        </div>
        <p style="margin-left: 55px; color: #155724; margin: 5px 0 0 55px;">Student has successfully completed the internship.</p>
      </div>';
      
      // Check if certificate already exists
      $certificate = $this->documentGeneration->getDocument($submission_id, 'certificate');
      
      if ($certificate) {
        // Certificate exists - show view/download/email/delete options
        $html .= '<div class="workflow-step" style="background: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;">
          <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
            <span style="background: #28a745; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">✓</span>
            <h3 style="margin: 0;">Certificate Generated</h3>
          </div>
          <div style="margin-left: 55px;">
            <div style="background: white; padding: 12px; border-radius: 5px; margin-bottom: 10px;">
              <strong>📄 ' . htmlspecialchars($certificate->document_number) . '</strong>
              <br><small>Generated: ' . date('F d, Y H:i', $certificate->generated_at) . '</small>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
              <a href="/dean/view-certificate/' . $submission_id . '" class="btn btn-sm btn-success" target="_blank">👁️ View</a>
              <a href="/dean/download-certificate/' . $submission_id . '" class="btn btn-sm btn-primary">📥 Download</a>
              <a href="/dean/send-certificate/' . $submission_id . '" class="btn btn-sm btn-info" onclick="return confirm(\'Send certificate to student?\');">📧 Email</a>
              <a href="/dean/delete-certificate/' . $submission_id . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete certificate ' . htmlspecialchars($certificate->document_number) . '?\');">🗑️ Delete</a>
            </div>
          </div>
        </div>';
      } else {
        // No certificate yet - show generate button
        $html .= '<div class="workflow-step" style="background: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #ffc107;">
          <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
            <span style="background: #ffc107; color: #000; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px;">3</span>
            <h3 style="margin: 0;">Generate Completion Certificate</h3>
          </div>
          <p style="margin-left: 55px; color: #856404; margin-bottom: 10px;">Internship completed successfully. Generate the certificate for the student.</p>
          <a href="/dean/generate-certificate/' . $submission_id . '" class="btn btn-success" style="margin-left: 55px;">
            🎓 Generate Certificate Now
          </a>
        </div>';
      }
    }
    
    $html .= '</div>';  // Close lifecycle section
    return $html;
  }
  
  /**
   * Build workflow steps for a specific preference.
   */
  protected function buildPreferenceWorkflowSteps($state, $pref_num, $submission_id) {
    $html = '<h3 style="color: #007bff; margin: 0 0 15px 0; font-size: 18px;">📄 Step 1-3: Offer Letter & Student Response</h3>';
    //echo '<pre>'; print_r($state); echo '</pre>';
    $has_offer = isset($state['offers'][$pref_num]);
    
    // Check if document exists for this preference
    $document = $this->getDocumentForPreference($submission_id, $pref_num);
    
    if (!$has_offer) {
      // Check if this is the active preference
      if ($state['can_send_next'] && $state['current_preference'] == $pref_num) {
        $pref_label = ['', '1st Preference', '2nd Preference', '3rd Preference'][$pref_num];
        
        if (!$document) {
          // Step 1: Generate Offer Letter
          $html .= '<div class="workflow-step workflow-step-primary">
            <div class="workflow-step-header">
              <div class="workflow-step-icon workflow-step-icon-primary">1</div>
              <h4 class="workflow-step-title">Generate Offer Letter</h4>
            </div>
            <p class="workflow-step-description">Create the offer letter document for this preference before sending.</p>
            <a href="/dean/generate-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-lg btn-primary">
              ➕ Generate Offer Letter for ' . $pref_label . '
            </a>
          </div>';
        } else {
          // Step 1: Document generated - show preview/download
          $html .= '<div class="workflow-step workflow-step-success">
            <div class="workflow-step-header">
              <div class="workflow-step-icon workflow-step-icon-success">✓</div>
              <h4 class="workflow-step-title">Offer Letter Generated</h4>
            </div>
            <div class="workflow-step-content">
              <div class="workflow-info-row">
                <div class="workflow-info-item">
                  <span class="workflow-info-label">Document Number:</span>
                  <span class="workflow-info-value">' . htmlspecialchars($document->document_number) . '</span>
                </div>
              </div>
              <div class="workflow-info-row">
                <div class="workflow-info-item">
                  <span class="workflow-info-label">Generated:</span>
                  <span class="workflow-info-value">' . date('F d, Y H:i', $document->generated_at) . '</span>
                </div>
              </div>
              <div class="workflow-actions">
                <a href="/dean/preview-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-sm btn-outline-secondary" target="_blank">
                  👁️ Preview
                </a>
                <a href="/dean/download-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-sm btn-primary">
                  📥 Download
                </a>
              </div>
            </div>
          </div>';
          
          // Step 2: Send Offer Letter
          $html .= '<div class="workflow-step workflow-step-primary">
            <div class="workflow-step-header">
              <div class="workflow-step-icon workflow-step-icon-primary">2</div>
              <h4 class="workflow-step-title">Send Offer to Student</h4>
            </div>
            <p class="workflow-step-description">Email the offer letter to the student and start tracking their response.</p>
            <a href="/dean/send-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-lg btn-success">
              📧 Send Offer Letter for ' . $pref_label . '
            </a>
          </div>';
        }
      } else {
        // Preference is locked - waiting for previous
        $html .= '<div class="workflow-step workflow-step-primary">
          <div class="workflow-step-header">
            <div class="workflow-step-icon workflow-step-icon-secondary">🔒</div>
            <h4 class="workflow-step-title">Waiting for Previous Preference</h4>
          </div>
          <p class="workflow-step-description" style="color: #6c757d;">This preference is locked until the previous preference is resolved.</p>
        </div>';
      }
    } else {
      $offer = $state['offers'][$pref_num];
      $status = $offer['status'];
      $document = $this->getDocumentForPreference($submission_id, $pref_num);
      $pref_label = ['', '1st Preference', '2nd Preference', '3rd Preference'][$pref_num];
      
      // Check if status is 'generated' (document created but not sent yet)
      if ($status === 'generated') {
        // Step 1: Document generated - matching Year Round design exactly
        $html .= '<div class="workflow-step workflow-step-success">
          <div class="workflow-step-header">
            <div class="workflow-step-icon workflow-step-icon-success">✓</div>
            <h4 class="workflow-step-title">Offer Letter Generated</h4>
          </div>';
        
        if ($document) {
          $html .= '<div class="workflow-step-content">
            <div class="workflow-info-row">
              <div class="workflow-info-item">
                <span class="workflow-info-label">Document Number:</span>
                <span class="workflow-info-value">' . htmlspecialchars($document->document_number) . '</span>
              </div>
            </div>
            <div class="workflow-info-row">
              <div class="workflow-info-item">
                <span class="workflow-info-label">Generated:</span>
                <span class="workflow-info-value">' . date('F d, Y H:i', $document->generated_at) . '</span>
              </div>
            </div>
            <div class="workflow-actions">
              <a href="/dean/preview-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-sm btn-outline-secondary" target="_blank">
                👁️ Preview
              </a>
              <a href="/dean/download-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-sm btn-primary">
                📥 Download
              </a>
            </div>
          </div>';
        }
        
        $html .= '</div>';
        
        // Step 2: Send Offer Letter - matching Year Round design
        $html .= '<div class="workflow-step workflow-step-primary">
          <div class="workflow-step-header">
            <div class="workflow-step-icon workflow-step-icon-primary">2</div>
            <h4 class="workflow-step-title">Review & Send Offer to Student</h4>
          </div>
          <p class="workflow-step-description">Review the generated offer letter and send it to the student via email.</p>
          <div class="workflow-actions">
            <a href="/dean/preview-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-secondary" target="_blank">
              👁️ View Letter
            </a>
            <a href="/dean/send-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-success">
              📧 Send Offer Letter
            </a>
          </div>
          <p class="workflow-step-tip">
            💡 Tip: Review the offer letter before sending to ensure all details are correct.
          </p>
        </div>';
        
        return $html;
      }
      
      // Step 1: Offer sent - show document details
      $html .= '<div class="workflow-step workflow-step-success">
        <div class="workflow-step-header">
          <div class="workflow-step-icon workflow-step-icon-success">✓</div>
          <h4 class="workflow-step-title">Offer Letter Sent</h4>
        </div>
        <div class="workflow-step-content">';
      
      if ($document) {
        $html .= '<div class="workflow-info-row">
            <div class="workflow-info-item">
              <span class="workflow-info-label">Document Number:</span>
              <span class="workflow-info-value">' . htmlspecialchars($document->document_number) . '</span>
            </div>
          </div>';
      }
      
      $html .= '<div class="workflow-info-row">
            <div class="workflow-info-item">
              <span class="workflow-info-label">Sent At:</span>
              <span class="workflow-info-value">' . date('F d, Y H:i', $offer['sent_at']) . '</span>
            </div>
          </div>
          <div class="workflow-info-row">
            <div class="workflow-info-item">
              <span class="workflow-info-label">Expires At:</span>
              <span class="workflow-info-value">' . date('F d, Y H:i', $offer['expires_at']) . '</span>
            </div>
          </div>
          <div class="workflow-actions">
            <a href="/dean/preview-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-sm btn-outline-secondary" target="_blank">
              👁️ Preview
            </a>
            <a href="/dean/download-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-sm btn-primary">
              📥 Download
            </a>
          </div>
        </div>
      </div>';
      
      // Step 2: Student response
      if ($status == 'accepted') {
        $html .= '<div class="workflow-step workflow-step-success">
          <div class="workflow-step-header">
            <div class="workflow-step-icon workflow-step-icon-success">✓</div>
            <h4 class="workflow-step-title">Student Response</h4>
          </div>
          <div class="workflow-step-content">
            <div style="background: #155724; color: white; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
              <strong style="font-size: 16px;">✅ OFFER ACCEPTED</strong>
              <p style="margin: 5px 0 0 0;">🎉 Student accepted the offer on ' . date('F d, Y H:i', $offer['responded_at']) . '</p>
            </div>
            <p style="color: #155724; font-weight: 500;">✓ Proceed to lifecycle management to mark student as joined.</p>
          </div>
        </div>';
      } elseif ($status == 'rejected') {
        $html .= '<div class="workflow-step workflow-step-danger">
          <div class="workflow-step-header">
            <div class="workflow-step-icon workflow-step-icon-danger">✗</div>
            <h4 class="workflow-step-title">Student Response</h4>
          </div>
          <div class="workflow-step-content">
            <div style="background: #721c24; color: white; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
              <strong style="font-size: 16px;">❌ OFFER REJECTED</strong>
              <p style="margin: 5px 0 0 0;">Student declined the offer on ' . date('F d, Y H:i', $offer['responded_at']) . '</p>';
        
        if (!empty($offer['rejection_reason'])) {
          $html .= '<p style="margin: 5px 0 0 0;"><strong>Reason:</strong> ' . htmlspecialchars($offer['rejection_reason']) . '</p>';
        }
        
        $html .= '</div>
            <p style="color: #721c24;">Moving to next preference...</p>
          </div>
        </div>';
      } elseif ($status == 'pending') {
        $html .= '<div class="workflow-step workflow-step-warning">
          <div class="workflow-step-header">
            <div class="workflow-step-icon workflow-step-icon-warning">!</div>
            <h4 class="workflow-step-title">Student Response</h4>
          </div>
          <div class="workflow-step-content">
            <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
              <strong style="color: #856404; font-size: 16px;">⏳ PENDING STUDENT RESPONSE</strong>
              <p style="color: #856404; margin: 5px 0 0 0;">Waiting for student to accept or reject the offer.</p>
            </div>';
        
        // Check if resend is available
        $can_resend = $this->checkCanResendOffer($offer['id']);
        
        $html .= '<div class="workflow-info-row">
              <div class="workflow-info-item">
                <span class="workflow-info-label">Resend Count:</span>
                <span class="workflow-info-value">' . ($offer['resend_count'] ?? 0) . ' / 3</span>
              </div>
            </div>
            <div class="workflow-info-row">
              <div class="workflow-info-item">
                <span class="workflow-info-label">Reminders Sent:</span>
                <span class="workflow-info-value">' . ($offer['reminder_sent_count'] ?? 0) . '</span>
              </div>
            </div>';
        
        if ($can_resend['allowed']) {
          $html .= '<div class="workflow-actions">
              <button type="button" class="btn btn-warning" onclick="openResendModal(' . (int)$offer['id'] . ', ' . (int)$pref_num . ', ' . (int)$submission_id . ')">
                🔄 Resend Offer Letter
              </button>
            </div>';
        } else {
          $html .= '<p class="help-text" style="color: #856404;">' . htmlspecialchars($can_resend['reason']) . '</p>';
        }
        
        $html .= '</div>
        </div>';
      }
    }
    
    return $html;
  }

  /**
   * Build progressive offer UI based on state.
   */
  protected function buildProgressiveOfferUI($state, $submission_id, $raw_data) {
    if (!$state['is_multi_preference']) {
      return '<p>Not a multi-preference application.</p>';
    }
    
    $html = '<div class="dashboard-grid"><div class="workflow-container">';
    
    // Main workflow card
    $html .= '<div class="card workflow-card" style="border-left: 4px solid #007bff;">
      <h2>📋 Complete Internship Workflow</h2>
      <p style="color: #666; margin-bottom: 25px; font-size: 14px;">Follow this step-by-step process for multi-preference offer management</p>';
    
    // Show overall state information
    if ($state['completed']) {
      $html .= '<div style="background: #d4edda; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745;">
        <div style="display: flex; align-items: center; gap: 15px;">
          <span style="background: #28a745; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">✓</span>
          <div>
            <h3 style="margin: 0;">Offer Process Complete</h3>
            <p style="margin: 5px 0 0 0; color: #155724;">This application has been fully processed.</p>
          </div>
        </div>
      </div>';
    }
    
    $html .= '<h3 style="color: #007bff; margin: 20px 0 15px 0; font-size: 18px;">📄 Preference-Based Offer Process</h3>';
    
    // Display each preference with its state
    $step_num = 1;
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
      
      // Determine status and styling
      $status_style = 'background: #f8f9fa; border-left: 4px solid #6c757d;'; // Default/pending
      $icon_bg = '#6c757d';
      $icon_text = $step_num;
      
      if ($has_offer) {
        $offer = $state['offers'][$pref_num];
        $status = $offer['status'];
        
        if ($status == 'accepted') {
          $status_style = 'background: #d4edda; border-left: 4px solid #28a745;';
          $icon_bg = '#28a745';
          $icon_text = '✓';
        } elseif ($status == 'rejected') {
          $status_style = 'background: #f8d7da; border-left: 4px solid #dc3545;';
          $icon_bg = '#dc3545';
          $icon_text = '✗';
        } elseif ($status == 'pending') {
          $status_style = 'background: #fff3cd; border-left: 4px solid #ffc107;';
          $icon_bg = '#ffc107';
          $icon_text = '!';
        }
      } elseif ($is_current && $state['can_send_next']) {
        $status_style = 'background: #e7f3ff; border-left: 4px solid #007bff;';
        $icon_bg = '#007bff';
      } elseif ($is_locked) {
        $icon_text = '🔒';
      }
      
      $pref_label = ['', '1st Preference', '2nd Preference', '3rd Preference'][$pref_num];
      
      $html .= '<div class="workflow-step" style="' . $status_style . ' padding: 20px; border-radius: 8px; margin-bottom: 15px;">';
      
      // Step header
      $html .= '<div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
        <span style="background: ' . $icon_bg . '; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px;">' . $icon_text . '</span>
        <div>
          <h3 style="margin: 0;">' . $pref_label . '</h3>
          <p style="margin: 0; color: #666; font-size: 14px;">' . htmlspecialchars($topic_title) . '</p>
        </div>
      </div>';
      
      $html .= '<div style="margin-left: 55px;">';
      
      if ($has_offer) {
        $offer = $state['offers'][$pref_num];
        $status = $offer['status'];
        
        if ($status == 'pending') {
          $expires_at = date('M j, Y g:i A', $offer['expires_at']);
          $sent_at = date('M j, Y g:i A', $offer['sent_at']);
          $html .= '<div class="status-item" style="margin-bottom: 8px;">
            <span class="status-label">Status:</span>
            <span class="status-value"><span class="badge bg-warning">⏳ Pending Response</span></span>
          </div>';
          $html .= '<div class="status-item" style="margin-bottom: 8px;">
            <span class="status-label">Sent At:</span>
            <span class="status-value">' . $sent_at . '</span>
          </div>';
          $html .= '<div class="status-item" style="margin-bottom: 8px;">
            <span class="status-label">Expires At:</span>
            <span class="status-value">' . $expires_at . '</span>
          </div>';
          $html .= '<p style="color: #856404; margin-top: 10px;"><em>Waiting for student response...</em></p>';
        } elseif ($status == 'rejected') {
          $responded_at = date('M j, Y g:i A', $offer['responded_at']);
          $html .= '<div style="background: #721c24; color: white; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
            <strong style="font-size: 16px;">❌ OFFER REJECTED</strong>
            <p style="margin: 5px 0 0 0;">Student declined this offer on ' . $responded_at . '</p>
          </div>';
          if (!empty($offer['rejection_reason'])) {
            $html .= '<p style="color: #666;"><strong>Reason:</strong> ' . htmlspecialchars($offer['rejection_reason']) . '</p>';
          }
        } elseif ($status == 'accepted') {
          $responded_at = date('M j, Y g:i A', $offer['responded_at']);
          $html .= '<div style="background: #155724; color: white; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
            <strong style="font-size: 16px;">✅ OFFER ACCEPTED</strong>
            <p style="margin: 5px 0 0 0;">🎉 Student accepted this offer on ' . $responded_at . '</p>
          </div>';
          $html .= '<p style="color: #155724; font-weight: 500;">✓ This preference has been finalized. No further action needed.</p>';
        } elseif ($status == 'expired') {
          $html .= '<div style="background: #6c757d; color: white; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
            <strong style="font-size: 16px;">⌛ OFFER EXPIRED</strong>
            <p style="margin: 5px 0 0 0;">The response deadline has passed.</p>
          </div>';
        }
      } elseif ($is_locked) {
        $html .= '<div style="background: #e2e3e5; border: 1px solid #6c757d; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
          <p style="color: #383d41; margin: 0;"><strong>🔒 Locked</strong> - Cannot send offer until previous preference is resolved.</p>
        </div>';
      } elseif ($is_current && $state['can_send_next']) {
        // Show send button
        $html .= '<div style="background: #cce5ff; border: 1px solid #007bff; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
          <strong style="color: #004085;">✓ Ready to send offer for this preference</strong>
        </div>';
        $html .= '<a href="/dean/send-offer/' . $submission_id . '/preference/' . $pref_num . '" class="btn btn-lg btn-success">
          📧 Send Offer Letter for ' . $pref_label . '
        </a>';
      } else {
        $html .= '<p style="color: #666;"><em>Not yet available</em></p>';
      }
      
      $html .= '</div></div>';
      $step_num++;
    }
    
    $html .= '</div></div></div>';
    return $html;
  }

  /**
   * Generate offer letter for specific preference (without sending).
   */
  public function generateOfferForPreference($submission_id, $preference_number) {
    try {
      $result = $this->offerManagement->generateOfferForPreference($submission_id, $preference_number);
      
      if ($result['success']) {
        $pref_label = ['1' => '1st', '2' => '2nd', '3' => '3rd'][$preference_number] ?? $preference_number;
        
        $this->messenger()->addStatus($this->t('✅ Offer letter generated successfully for @pref preference: @topic. Document Number: @doc_num', [
          '@pref' => $pref_label,
          '@topic' => $result['topic'],
          '@doc_num' => $result['document_number'],
        ]));
        
        // Log activity
        if ($this->activityLog) {
          $this->activityLog->logActivity(
            $submission_id,
            'offer_generated_preference',
            'offer_generated',
            'offer_pending',
            [
              'preference_number' => $preference_number,
              'topic_title' => $result['topic'],
              'document_number' => $result['document_number'],
            ]
          );
        }
      } else {
        $this->messenger()->addError($this->t('❌ Failed to generate offer: @error', [
          '@error' => $result['error'],
        ]));
      }
      
      $submission = WebformSubmission::load($submission_id);
      $webform_id = $submission->getWebform()->id();
      
      return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error generating preference offer: @error', [
        '@error' => $e->getMessage()
      ]);
      
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Send offer letter for specific preference.
   * Note: This automatically generates the offer document if it doesn't exist.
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

  /**
   * Preview offer letter for specific preference.
   */
  public function previewOfferForPreference($submission_id, $preference_number) {
    try {
      $document = $this->getDocumentForPreference($submission_id, $preference_number);
      
      if (!$document) {
        $this->messenger()->addError($this->t('No offer letter found for this preference.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      // Load the file and return PDF response
      $file = File::load($document->file_id);
      if (!$file) {
        $this->messenger()->addError($this->t('File not found.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }

      $uri = $file->getFileUri();
      $content = file_get_contents($uri);

      $response = new Response($content);
      $response->headers->set('Content-Type', 'application/pdf');
      $response->headers->set('Content-Disposition', 'inline; filename="preview.pdf"');

      return $response;
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error previewing preference offer: @error', [
        '@error' => $e->getMessage()
      ]);
      
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Download offer letter for specific preference.
   */
  public function downloadOfferForPreference($submission_id, $preference_number) {
    try {
      $document = $this->getDocumentForPreference($submission_id, $preference_number);
      
      if (!$document) {
        $this->messenger()->addError($this->t('No offer letter found for this preference.'));
        return new RedirectResponse('/dean/offer-letters-overview');
      }
      
      // Use the existing downloadDocument method
      return $this->downloadDocument($document->id);
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error downloading preference offer: @error', [
        '@error' => $e->getMessage()
      ]);
      
      $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
      return new RedirectResponse('/dean/offer-letters-overview');
    }
  }

  /**
   * Resend offer letter for specific preference.
   */
  public function resendOfferForPreference() {
    try {
      $request = \Drupal::request();
      $offer_id = $request->request->get('offer_id');
      $preference_number = $request->request->get('preference_number');
      $submission_id = $request->request->get('submission_id');
      $reason = $request->request->get('reason');
      $other_reason = $request->request->get('other_reason_text');
      $expiry_days = $request->request->get('expiry_days');
      
      if (!$offer_id || !$preference_number || !$submission_id) {
        return new JsonResponse([
          'success' => FALSE,
          'error' => 'Missing required parameters',
        ], 400);
      }
      
      // Get the offer
      $offer = $this->database->select('avt_internship_offer_tracking', 'ot')
        ->fields('ot')
        ->condition('id', $offer_id)
        ->execute()
        ->fetchObject();
      
      if (!$offer) {
        return new JsonResponse([
          'success' => FALSE,
          'error' => 'Offer not found',
        ], 404);
      }
      
      // Check if can resend
      $can_resend = $this->checkCanResendOffer($offer_id);
      if (!$can_resend['allowed']) {
        return new JsonResponse([
          'success' => FALSE,
          'error' => $can_resend['reason'],
        ], 400);
      }
      
      // Determine final reason
      $final_reason = $reason;
      if (stripos($reason, 'other') !== FALSE && !empty($other_reason)) {
        $final_reason = $other_reason;
      }
      
      // Determine expiry
      $config = $this->config('avt_internship.settings');
      $default_expiry = $config->get('offer_expiry_days') ?? 7;
      $expiry_days = !empty($expiry_days) ? intval($expiry_days) : $default_expiry;
      $new_expires_at = strtotime("+{$expiry_days} days");
      
      // Generate new token
      $new_token = bin2hex(random_bytes(32));
      
      // Update offer tracking - IMPORTANT: Reset status to 'pending' for resend
      $this->database->update('avt_internship_offer_tracking')
        ->fields([
          'offer_token' => $new_token,
          'status' => 'pending',  // Reset status to pending to allow student response
          'expires_at' => $new_expires_at,
          'resend_count' => ($offer->resend_count ?? 0) + 1,
          'last_resent_at' => time(),
          'resend_reason' => $final_reason,
          'responded_at' => NULL,  // Clear previous response timestamp
          'response_type' => NULL,  // Clear previous response type
          'rejection_reason' => NULL,  // Clear previous rejection reason
        ])
        ->condition('id', $offer_id)
        ->execute();
      
      // Send new email
      $email_sent = $this->offerManagement->sendOfferLetterEmail($submission_id, $offer->document_id, $new_token);
      
      // Log activity
      if ($this->activityLog) {
        $submission = WebformSubmission::load($submission_id);
        $data = $submission->getData();
        
        $this->activityLog->logActivity(
          $submission_id,
          'offer_resent_preference',
          'offer_resent',
          NULL,
          [
            'preference_number' => $preference_number,
            'reason' => $final_reason,
            'resend_count' => ($offer->resend_count ?? 0) + 1,
          ]
        );
      }
      
      $pref_label = ['1' => '1st', '2' => '2nd', '3' => '3rd'][$preference_number] ?? $preference_number;
      
      return new JsonResponse([
        'success' => TRUE,
        'message' => "Offer letter resent successfully for {$pref_label} preference!",
        'new_expiry' => date('F d, Y H:i', $new_expires_at),
      ]);
      
    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error resending preference offer: @error', [
        '@error' => $e->getMessage()
      ]);
      
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'An error occurred: ' . $e->getMessage(),
      ], 500);
    }
  }

  /**
   * Get dean decision from custom table (delegates to InternshipHelper).
   */
  protected function getDeanDecisionFromTable($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($submission_id);
  }

  /**
   * Get faculty review status (delegates to InternshipHelper).
   */
  protected function getFacultyReviewStatusFromTable($submission_id, $is_multi_preference = FALSE) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getFacultyReviewStatus($submission_id, $is_multi_preference);
  }

  /**
   * Check if dean approved (delegates to InternshipHelper).
   */
  protected function isDeanApproved($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::isDeanApproved($submission_id);
  }

  /**
   * Get document record for a specific preference offer.
   * 
   * @param int $submission_id
   *   The submission ID.
   * @param int $preference_number
   *   The preference number (1, 2, or 3).
   * 
   * @return object|null
   *   The document record or NULL if not found.
   */
  protected function getDocumentForPreference($submission_id, $preference_number) {
    // Get the offer tracking record for this preference
    $offer = $this->database->select('avt_internship_offer_tracking', 'ot')
      ->fields('ot', ['document_id'])
      ->condition('submission_id', $submission_id)
      ->condition('offered_preference', $preference_number)
      ->orderBy('id', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
    
    if (!$offer || !isset($offer->document_id) || $offer->document_id === NULL) {
      return NULL;
    }
    
    // Get the document record
    $document = $this->database->select('avt_internship_documents', 'd')
      ->fields('d')
      ->condition('id', $offer->document_id)
      ->execute()
      ->fetchObject();
    
    return $document;
  }

  /**
   * Check if an offer can be resent.
   * 
   * @param int $offer_id
   *   The offer tracking ID.
   * 
   * @return array
   *   Array with 'allowed' (bool) and 'reason' (string) keys.
   */
  protected function checkCanResendOffer($offer_id) {
    $offer = $this->database->select('avt_internship_offer_tracking', 'ot')
      ->fields('ot')
      ->condition('id', $offer_id)
      ->execute()
      ->fetchObject();
    
    if (!$offer) {
      return ['allowed' => FALSE, 'reason' => 'Offer not found'];
    }
    
    if ($offer->status !== 'pending') {
      return ['allowed' => FALSE, 'reason' => 'Offer has already been responded to'];
    }
    
    $config = $this->configFactory ? $this->configFactory->get('avt_internship.offer_letter_settings') : NULL;
    $max_resend = $config ? $config->get('max_resend_limit') ?? 3 : 3;
    $cooldown_minutes = $config ? $config->get('resend_cooldown') ?? 0 : 0;
    
    $resend_count = $offer->resend_count ?? 0;
    
    if ($resend_count >= $max_resend) {
      return ['allowed' => FALSE, 'reason' => 'Maximum resend limit reached'];
    }
    
    // Only check cooldown if it's greater than 0
    if ($cooldown_minutes > 0 && $offer->last_resent_at) {
      $minutes_since_last = (time() - $offer->last_resent_at) / 60;
      if ($minutes_since_last < $cooldown_minutes) {
        $minutes_remaining = ceil($cooldown_minutes - $minutes_since_last);
        return ['allowed' => FALSE, 'reason' => "Please wait {$minutes_remaining} minutes before resending"];
      }
    }
    
    return ['allowed' => TRUE, 'reason' => ''];
  }

}
