<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Service\ReferenceApprovalService;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\file\Entity\File;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for reference approval/feedback functionality.
 */
class ReferenceApprovalController extends ControllerBase {

  /**
   * The reference approval service.
   *
   * @var \Drupal\avt_opportunity\Service\ReferenceApprovalService
   */
  protected $referenceService;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->referenceService = $container->get('avt_opportunity.reference_approval');
    $instance->database = $container->get('database');
    return $instance;
  }

  /**
   * Public reference feedback form.
   */
  public function feedbackForm($token, Request $request) {
    // Get approval record by token
    $approval = $this->referenceService->getApprovalByToken($token);

    if (!$approval) {
      return [
        '#markup' => Markup::create('
          <div class="container py-5">
            <div class="alert alert-danger">
              <h4 class="alert-heading">Invalid Link</h4>
              <p>The reference feedback link is invalid or has been used. Please contact the administrator if you believe this is an error.</p>
            </div>
          </div>
        '),
      ];
    }

    // Check if already submitted
    if ($approval->status !== 'pending') {
      return [
        '#markup' => Markup::create('
          <div class="container py-5">
            <div class="alert alert-info">
              <h4 class="alert-heading">Already Submitted</h4>
              <p>You have already submitted your feedback for this application. Thank you for your response.</p>
              <hr>
              <p class="mb-0">Status: <strong>' . ucfirst($approval->status) . '</strong></p>
            </div>
          </div>
        '),
      ];
    }

    // Check if token expired
    if ($approval->token_expires_at < time()) {
      return [
        '#markup' => Markup::create('
          <div class="container py-5">
            <div class="alert alert-warning">
              <h4 class="alert-heading">Link Expired</h4>
              <p>This reference feedback link has expired. Please contact the administrator to request a new link.</p>
              <hr>
              <p class="mb-0">Expired on: ' . date('F d, Y', $approval->token_expires_at) . '</p>
            </div>
          </div>
        '),
      ];
    }

    // Get submission and candidate info
    $submission = WebformSubmission::load($approval->submission_id);
    $candidate_name = 'Unknown';
    if ($submission) {
      $data = $submission->getData();
      $candidate_name = $data['name'] ?? ($data['applicant_name'] ?? 'the applicant');
    }

    // Handle form submission
    $error_message = '';
    $success = FALSE;

    if ($request->isMethod('POST')) {
      $status = $request->request->get('status');
      $comments = trim($request->request->get('comments', ''));
      $file_id = NULL;

      // Validate
      if (!in_array($status, ['approved', 'rejected'])) {
        $error_message = 'Please select a valid decision.';
      }
      elseif (empty($comments)) {
        $error_message = 'Please provide your feedback comments.';
      }
      else {
        // Handle file upload if present
        $files = $request->files->get('recommendation_file');
        if ($files && $files->isValid()) {
          $destination = 'public://reference_approvals/' . date('Y-m');
          \Drupal::service('file_system')->prepareDirectory($destination, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);

          $file = File::create([
            'uri' => $destination . '/' . $files->getClientOriginalName(),
            'status' => 1,
          ]);
          $files->move($destination, $files->getClientOriginalName());
          $file->save();
          $file_id = $file->id();
        }

        // Submit feedback
        if ($this->referenceService->submitFeedback($token, $status, $comments, $file_id)) {
          $success = TRUE;
          return new RedirectResponse(Url::fromRoute('avt_opportunity.reference_feedback_thanks')->toString());
        }
        else {
          $error_message = 'An error occurred while submitting your feedback. Please try again.';
        }
      }
    }

    // Build form HTML
    $build = [];

    $build['#attached']['library'][] = 'avt_opportunity/admin-dashboard';

    $error_html = $error_message ? '<div class="alert alert-danger">' . htmlspecialchars($error_message) . '</div>' : '';

    $build['content'] = [
      '#markup' => Markup::create('
        <div class="container py-5" style="max-width: 700px;">
          <div class="card shadow">
            <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
              <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="bi bi-person-check me-2"></i>Reference Feedback Form</h4>
                <span class="badge bg-light text-primary">
                  <i class="bi bi-envelope-paper"></i> Referee
                </span>
              </div>
            </div>
            <div class="card-body">
              <div class="alert alert-info mb-4">
                <strong>Dear ' . htmlspecialchars($approval->approver_name) . ',</strong><br>
                You have been listed as a reference by <strong>' . htmlspecialchars($candidate_name) . '</strong>.
                Please provide your feedback below.
              </div>

              ' . $error_html . '

              <form method="POST" enctype="multipart/form-data">
                <div class="mb-4">
                  <label class="form-label fw-bold">Your Decision <span class="text-danger">*</span></label>
                  <div class="d-flex gap-3">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="status" id="status_approved" value="approved" required>
                      <label class="form-check-label" for="status_approved">
                        <span class="badge bg-success fs-6">✅ Recommend / Approve</span>
                      </label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="status" id="status_rejected" value="rejected">
                      <label class="form-check-label" for="status_rejected">
                        <span class="badge bg-danger fs-6">❌ Do Not Recommend</span>
                      </label>
                    </div>
                  </div>
                </div>

                <div class="mb-4">
                  <label for="comments" class="form-label fw-bold">Your Feedback / Comments <span class="text-danger">*</span></label>
                  <textarea class="form-control" id="comments" name="comments" rows="5" required
                            placeholder="Please provide your feedback about the applicant..."></textarea>
                  <small class="text-muted">Your detailed feedback helps us make informed decisions.</small>
                </div>

                <div class="mb-4">
                  <label for="recommendation_file" class="form-label fw-bold">Recommendation Letter (Optional)</label>
                  <input type="file" class="form-control" id="recommendation_file" name="recommendation_file" accept=".pdf,.doc,.docx">
                  <small class="text-muted">Upload a recommendation letter if available (PDF, DOC, DOCX)</small>
                </div>

                <hr>

                <div class="d-grid">
                  <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-send me-2"></i>Submit Feedback
                  </button>
                </div>
              </form>
            </div>
            <div class="card-footer text-muted small">
              This link will expire on: ' . date('F d, Y', $approval->token_expires_at) . '
            </div>
          </div>
        </div>
      '),
    ];

    return $build;
  }

  /**
   * Thank you page after feedback submission.
   */
  public function thankYou() {
    return [
      '#markup' => Markup::create('
        <div class="container py-5" style="max-width: 600px;">
          <div class="card shadow text-center">
            <div class="card-body py-5">
              <div class="mb-4">
                <span style="font-size: 4rem;">✅</span>
              </div>
              <h2 class="text-success mb-3">Thank You!</h2>
              <p class="lead text-muted">Your feedback has been submitted successfully.</p>
              <p class="text-muted">We appreciate your time in providing this reference.</p>
              <hr>
              <p class="small text-muted mb-0">You may close this window.</p>
            </div>
          </div>
        </div>
      '),
    ];
  }

  /**
   * Admin: Send/resend reference email.
   */
  public function sendEmail($approval_id) {
    $approval = $this->referenceService->getApprovalById($approval_id);

    if (!$approval) {
      $this->messenger()->addError($this->t('Reference record not found.'));
      return $this->redirectBack();
    }

    // Regenerate token if expired
    if ($approval->token_expires_at < time()) {
      $this->referenceService->regenerateToken($approval_id, 14);
    }

    if ($this->referenceService->sendReferenceEmail($approval_id)) {
      $this->messenger()->addStatus($this->t('Reference email sent successfully to @email.', [
        '@email' => $approval->approver_email,
      ]));
    }
    else {
      $this->messenger()->addError($this->t('Failed to send email to @email. Please check mail configuration.', [
        '@email' => $approval->approver_email,
      ]));
    }

    return $this->redirectBack();
  }

  /**
   * Admin: Send all pending reference emails for a submission.
   */
  public function sendAllEmails($submission_id) {
    // First ensure records exist
    $this->createRecordsInternal($submission_id);

    $results = $this->referenceService->sendAllPendingEmails($submission_id);

    if ($results['sent'] > 0) {
      $this->messenger()->addStatus($this->t('Sent @count reference email(s) successfully.', [
        '@count' => $results['sent'],
      ]));
    }

    if ($results['failed'] > 0) {
      $this->messenger()->addWarning($this->t('@count email(s) failed to send.', [
        '@count' => $results['failed'],
      ]));
    }

    if ($results['sent'] === 0 && $results['failed'] === 0) {
      $this->messenger()->addWarning($this->t('No pending reference emails to send.'));
    }

    return $this->redirectBack();
  }

  /**
   * Admin: Create reference records for a submission.
   */
  public function createRecords($submission_id) {
    $created = $this->createRecordsInternal($submission_id);

    if (count($created) > 0) {
      $this->messenger()->addStatus($this->t('Created @count reference record(s).', [
        '@count' => count($created),
      ]));
    }
    else {
      $this->messenger()->addWarning($this->t('No new reference records created. Records may already exist or no references found in submission.'));
    }

    return $this->redirectBack();
  }

  /**
   * Internal method to create records.
   */
  protected function createRecordsInternal($submission_id) {
    // Get tracking ID if exists
    $tracking_id = $this->database->select('avt_post_candidate_applications', 'a')
      ->fields('a', ['id'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchField();

    return $this->referenceService->createReferenceRecords($submission_id, $tracking_id ?: NULL);
  }

  /**
   * Redirect back to previous page.
   */
  protected function redirectBack() {
    $destination = \Drupal::request()->query->get('destination');
    if ($destination) {
      return new RedirectResponse($destination);
    }

    // Default redirect to PDF submissions
    return $this->redirect('avt_opportunity.pdf_submissions_review');
  }

}
