<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for reference approval submission.
 */
class ReferenceApprovalForm extends FormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ReferenceApprovalForm object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_reference_approval_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $token = NULL) {
    // Get approval record
    $approval = $this->getApprovalRecord($token);

    if (!$approval) {
      $form['error'] = [
        '#markup' => '
          <div class="container mt-5">
            <div class="alert alert-danger shadow-sm" role="alert">
              <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-2 me-3"></i>
                <div>
                  <h3 class="alert-heading mb-2">Invalid Token</h3>
                  <p class="mb-0">This approval link is invalid or has expired. Please contact the student or IIST administration for assistance.</p>
                </div>
              </div>
            </div>
          </div>
        ',
      ];
      return $form;
    }

    // Check if already submitted
    if ($approval['status'] !== 'pending') {
      $status_badge = $approval['status'] === 'approved' 
        ? '<span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> Approved</span>' 
        : '<span class="badge bg-danger fs-6"><i class="bi bi-x-circle"></i> Rejected</span>';
      
      $form['already_submitted'] = [
        '#markup' => '
          <div class="container my-5 pb-5">
            <div class="card shadow-lg border-0">
              <div class="card-header bg-success text-white py-3">
                <h3 class="mb-0"><i class="bi bi-check-circle-fill"></i> Already Submitted</h3>
              </div>
              <div class="card-body p-4">
                <div class="alert alert-success mb-4" role="alert">
                  <i class="bi bi-check2-all fs-4 me-2"></i>
                  You have already submitted your approval for this application.
                </div>
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <strong class="text-muted d-block mb-2">Status:</strong>
                    ' . $status_badge . '
                  </div>
                  <div class="col-md-6 mb-3">
                    <strong class="text-muted d-block mb-2">Submitted on:</strong>
                    <span class="text-dark">' . date('F d, Y \a\t h:i A', $approval['submitted_at']) . '</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        ',
      ];
      return $form;
    }

    // Load webform submission to get student details
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($approval['submission_id']);

    if ($submission) {
      $data = $submission->getData();
      $webform = $submission->getWebform();
      
      $student_name = avt_internship_get_student_name($data);
      $student_email = avt_internship_get_student_email($data);
      $student_institution = $data['name_and_location_of_institution'] ?? $data['institution'] ?? 'Not specified';
      $student_programme = $data['programme'] ?? 'Not specified';

      // Display student information
      $form['student_info'] = [
        '#type' => 'markup',
        '#markup' => '
          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary bg-gradient text-white py-3">
              <h4 class="mb-0"><i class="bi bi-person-badge-fill"></i> Student Information</h4>
            </div>
            <div class="card-body p-4">
              <div class="row g-3">
                <div class="col-12">
                  <div class="d-flex align-items-start border-bottom pb-3">
                    <i class="bi bi-file-text text-primary fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Application</small>
                      <strong class="text-dark">' . htmlspecialchars($webform->label()) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-person-fill text-success fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Student Name</small>
                      <strong class="text-dark fs-5">' . htmlspecialchars($student_name) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-envelope-fill text-info fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Email</small>
                      <strong class="text-dark">' . htmlspecialchars($student_email) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-book-fill text-warning fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Programme</small>
                      <strong class="text-dark">' . htmlspecialchars($student_programme) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-building text-danger fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Institution</small>
                      <strong class="text-dark">' . htmlspecialchars($student_institution) . '</strong>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        ',
      ];
    }

    // Display approver information
    $form['approver_info'] = [
      '#type' => 'markup',
      '#markup' => '
        <div class="card shadow-sm border-0 mb-4">
          <div class="card-header bg-info bg-gradient text-white py-3">
            <h4 class="mb-0"><i class="bi bi-person-check-fill"></i> Your Details</h4>
          </div>
          <div class="card-body p-4">
            <div class="row g-3">
              <div class="col-md-6">
                <div class="d-flex align-items-start">
                  <i class="bi bi-person-circle text-info fs-5 me-3 mt-1"></i>
                  <div class="flex-grow-1">
                    <small class="text-muted d-block mb-1">Name</small>
                    <strong class="text-dark">' . htmlspecialchars($approval['approver_name']) . '</strong>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="d-flex align-items-start">
                  <i class="bi bi-envelope-at text-info fs-5 me-3 mt-1"></i>
                  <div class="flex-grow-1">
                    <small class="text-muted d-block mb-1">Email</small>
                    <strong class="text-dark">' . htmlspecialchars($approval['approver_email']) . '</strong>
                  </div>
                </div>
              </div>
              ' . (!empty($approval['approver_designation']) ? '
              <div class="col-12">
                <div class="d-flex align-items-start">
                  <i class="bi bi-briefcase-fill text-info fs-5 me-3 mt-1"></i>
                  <div class="flex-grow-1">
                    <small class="text-muted d-block mb-1">Designation</small>
                    <strong class="text-dark">' . htmlspecialchars($approval['approver_designation']) . '</strong>
                  </div>
                </div>
              </div>
              ' : '') . '
            </div>
          </div>
        </div>
      ',
    ];

    // Store token in form state
    $form_state->set('approval_token', $token);
    $form_state->set('approval_record', $approval);

    // Add form wrapper
    $form['#prefix'] = '<div class="container my-5"><div class="row justify-content-center"><div class="col-lg-10">';
    $form['#suffix'] = '</div></div></div>';

    // Add decision card wrapper
    $form['decision_wrapper'] = [
      '#type' => 'markup',
      '#markup' => '<div class="card shadow-sm border-0 mb-4"><div class="card-header bg-secondary text-white py-3"><h4 class="mb-0"><i class="bi bi-card-checklist"></i> Approval Decision</h4></div><div class="card-body p-4">',
    ];

    // Approval decision
    $form['approval_decision'] = [
      '#type' => 'radios',
      '#title' => $this->t('Your Decision'),
      '#options' => [
        'approved' => $this->t('✓ Approve - I recommend this student'),
        'rejected' => $this->t('✗ Reject - I do not recommend this student'),
      ],
      '#required' => TRUE,
      '#default_value' => 'approved',
      '#ajax' => [
        'callback' => '::updateFileFieldVisibility',
        'wrapper' => 'file-upload-wrapper',
        'event' => 'change',
      ],
      '#prefix' => '<div class="form-group mb-4">',
      '#suffix' => '</div>',
    ];

    // Comments field
    $comments_description = $approval['approver_type'] === 'faculty_reference'
      ? $this->t('Please provide your comments about the student\'s academic performance, research abilities, and co-curricular activities.')
      : $this->t('Please provide your authentication comments regarding the student\'s academic performance in the current programme.');

    $form['comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Comments'),
      '#description' => $comments_description,
      '#required' => TRUE,
      '#rows' => 8,
      '#prefix' => '<div class="form-group mb-4">',
      '#suffix' => '</div>',
      '#attributes' => ['class' => ['form-control']],
    ];

    // File upload for faculty reference
    if ($approval['approver_type'] === 'faculty_reference') {
      // Wrapper for AJAX updates
      $form['file_upload_wrapper'] = [
        '#type' => 'container',
        '#attributes' => ['id' => 'file-upload-wrapper'],
      ];
      
      // Get current decision
      $current_decision = $form_state->getValue('approval_decision', 'approved');
      
      // Only show file field if decision is 'approved'
      if ($current_decision === 'approved') {
        $form['file_upload_wrapper']['reference_file'] = [
          '#type' => 'managed_file',
          '#title' => $this->t('Upload Recommendation Letter'),
          '#description' => $this->t('Please upload your recommendation letter or supporting document (PDF format, max 4 MB). <strong>Required only if you approve the student.</strong>'),
          '#upload_location' => 'public://webform/reference_approvals',
          '#upload_validators' => [
            'FileExtension' => ['extensions' => 'pdf'],
          ],
          '#required' => FALSE,
          '#prefix' => '<div class="form-group mb-3"><div class="alert alert-info"><i class="bi bi-info-circle"></i> Please upload a PDF document containing your detailed recommendation.</div>',
          '#suffix' => '</div>',
        ];
      }
    }

    // Close decision card wrapper
    $form['decision_close'] = [
      '#type' => 'markup',
      '#markup' => '</div></div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
      '#prefix' => '<div class="d-grid gap-2 mt-4">',
      '#suffix' => '</div>',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Approval'),
      '#button_type' => 'primary',
      '#attributes' => [
        'class' => ['btn', 'btn-primary', 'btn-lg', 'w-100', 'shadow'],
      ],
    ];

    return $form;
  }

  /**
   * AJAX callback to update file field visibility.
   */
  public function updateFileFieldVisibility(array &$form, FormStateInterface $form_state) {
    return $form['file_upload_wrapper'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $token = $form_state->get('approval_token');
    $approval = $this->getApprovalRecord($token);

    // Verify token is still valid
    if (!$approval || $approval['token_expires_at'] < time()) {
      $form_state->setError($form, $this->t('This approval link has expired.'));
    }

    // Verify not already submitted
    if ($approval && $approval['status'] !== 'pending') {
      $form_state->setError($form, $this->t('This approval has already been submitted.'));
    }

    // Validate file upload for faculty reference when approved
    $decision = $form_state->getValue('approval_decision');
    if ($approval['approver_type'] === 'faculty_reference' && $decision === 'approved') {
      // Check in both locations (direct or within wrapper)
      $file = $form_state->getValue('reference_file');
      $file_from_wrapper = $form_state->getValue(['file_upload_wrapper', 'reference_file']);
      
      $file_value = !empty($file) ? $file : $file_from_wrapper;
      
      if (empty($file_value[0])) {
        $form_state->setErrorByName('reference_file', $this->t('Recommendation letter is required when approving the student.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $approval = $form_state->get('approval_record');
    $decision = $form_state->getValue('approval_decision');
    $comments = $form_state->getValue('comments');
    $file_id = NULL;

    // Handle file upload
    if ($approval['approver_type'] === 'faculty_reference') {
      // Check in both locations (direct or within wrapper)
      $file = $form_state->getValue('reference_file');
      $file_from_wrapper = $form_state->getValue(['file_upload_wrapper', 'reference_file']);
      
      $file_value = !empty($file) ? $file : $file_from_wrapper;
      
      if (!empty($file_value[0])) {
        $file_id = $file_value[0];
        // Set file as permanent
        $file_entity = File::load($file_id);
        if ($file_entity) {
          $file_entity->setPermanent();
          $file_entity->save();
        }
      }
    }

    // Update approval record
    $this->database->update('avt_internship_reference_approvals')
      ->fields([
        'status' => $decision,
        'comments' => $comments,
        'file_id' => $file_id,
        'submitted_at' => time(),
      ])
      ->condition('id', $approval['id'])
      ->execute();

    // Log the approval
    \Drupal::logger('avt_internship')->info('Reference approval submitted by @email for submission @sid', [
      '@email' => $approval['approver_email'],
      '@sid' => $approval['submission_id'],
    ]);

    // Send confirmation email to approver
    $this->sendConfirmationEmail($approval, $decision, $comments);

    // Redirect to thank you page
    $form_state->setRedirect('avt_internship.reference_approval_thank_you');
  }

  /**
   * Get approval record by token.
   *
   * @param string $token
   *   The approval token.
   *
   * @return array|false
   *   The approval record or FALSE if not found.
   */
  protected function getApprovalRecord($token) {
    $query = $this->database->select('avt_internship_reference_approvals', 'ara');
    $query->fields('ara');
    $query->condition('ara.approval_token', $token);
    return $query->execute()->fetchAssoc();
  }

  /**
   * Send confirmation email to approver.
   *
   * @param array $approval
   *   The approval record.
   * @param string $decision
   *   The approval decision.
   * @param string $comments
   *   The comments provided.
   */
  protected function sendConfirmationEmail(array $approval, $decision, $comments) {
    $subject = 'Confirmation: Your Reference Approval Submitted';
    
    $decision_text = $decision === 'approved' ? '✓ Approved' : '✗ Rejected';
    $decision_color = $decision === 'approved' ? '#28a745' : '#dc3545';
    
    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
          <h2>✓ Reference Approval Submitted</h2>
        </div>
        
        <div style="padding: 20px; background: #f8f9fa;">
          <p>Dear <strong>' . htmlspecialchars($approval['approver_name']) . '</strong>,</p>
          
          <p>Thank you for submitting your reference approval. Your response has been recorded.</p>
          
          <div style="background: white; padding: 20px; border-left: 4px solid ' . $decision_color . '; margin: 20px 0;">
            <h4>Approval Details:</h4>
            <p><strong>Decision:</strong> <span style="color: ' . $decision_color . ';">' . $decision_text . '</span></p>
            <p><strong>Submitted:</strong> ' . date('F d, Y H:i A') . '</p>
          </div>
          
          <p>The internship team will review your input along with the complete application.</p>
          
          <p>Thank you for your time and support.</p>
          
          <hr style="border: none; border-top: 1px solid #ddd; margin: 30px 0;">
          
          <p style="font-size: 12px; color: #666;">
            <strong>IIST Internship Team</strong><br>
            Indian Institute of Space Science and Technology
          </p>
        </div>
      </div>
    ';

    if (function_exists('avt_send_email')) {
      avt_send_email($approval['approver_email'], $subject, $body, ['name' => $approval['approver_name']]);
    }
  }

}
