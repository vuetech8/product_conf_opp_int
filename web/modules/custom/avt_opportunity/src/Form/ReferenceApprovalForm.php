<?php

namespace Drupal\avt_opportunity\Form;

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
    return 'avt_opportunity_reference_approval_form';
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
            <div class="card shadow-lg border-danger border-2">
              <div class="card-header bg-danger text-white py-3">
                <h3 class="mb-0"><i class="bi bi-exclamation-triangle-fill"></i> Invalid Link</h3>
              </div>
              <div class="card-body p-4">
                <div class="alert alert-danger mb-4" role="alert">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-x-circle-fill fs-2 me-3"></i>
                    <div>
                      <h4 class="alert-heading mb-2">This Approval Link is Invalid</h4>
                      <p class="mb-0">The link you are trying to access does not exist or is not valid.</p>
                    </div>
                  </div>
                </div>
                
                <div class="border-start border-info border-4 ps-3 py-2 bg-light">
                  <h5 class="text-info mb-2"><i class="bi bi-info-circle"></i> What does this mean?</h5>
                  <ul class="mb-0">
                    <li>The link may have been typed incorrectly</li>
                    <li>The link may have been replaced by a newer one</li>
                    <li>This is not a valid approval request</li>
                  </ul>
                </div>
                
                <div class="alert alert-info mt-4 mb-0" role="alert">
                  <i class="bi bi-envelope-fill me-2"></i>
                  <strong>Need Help?</strong> Please contact the candidate or IIST administration to request a new approval link.
                </div>
              </div>
            </div>
          </div>
        ',
      ];
      return $form;
    }

    // Check if token has expired
    if ($approval['token_expires_at'] < time()) {
      $expired_date = date('F j, Y \a\t h:i A', $approval['token_expires_at']);
      $days_ago = ceil((time() - $approval['token_expires_at']) / (24 * 60 * 60));
      
      $form['expired'] = [
        '#markup' => '
          <div class="container mt-5">
            <div class="card shadow-lg border-warning border-2">
              <div class="card-header bg-warning text-dark py-3">
                <h3 class="mb-0"><i class="bi bi-clock-history"></i> Link Expired</h3>
              </div>
              <div class="card-body p-4">
                <div class="alert alert-warning mb-4" role="alert">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-exclamation-triangle-fill fs-2 me-3"></i>
                    <div>
                      <h4 class="alert-heading mb-2">This Approval Link Has Expired</h4>
                      <p class="mb-2">This reference approval link expired on <strong>' . htmlspecialchars($expired_date) . '</strong></p>
                      <p class="mb-0 text-muted small">(' . $days_ago . ' day' . ($days_ago > 1 ? 's' : '') . ' ago)</p>
                    </div>
                  </div>
                </div>
                
                <div class="border-start border-info border-4 ps-3 py-2 bg-light">
                  <h5 class="text-info mb-2"><i class="bi bi-info-circle"></i> Why did this happen?</h5>
                  <ul class="mb-0">
                    <li>Approval links are time-sensitive for security reasons</li>
                    <li>A new link may have been sent to replace this one</li>
                    <li>The approval deadline may have passed</li>
                  </ul>
                </div>
                
                <div class="alert alert-success mt-4 mb-0" role="alert">
                  <i class="bi bi-envelope-check-fill me-2"></i>
                  <strong>What to do next?</strong>
                  <ul class="mb-0 mt-2">
                    <li>Check your email for a newer approval link</li>
                    <li>Contact the candidate to request a fresh approval link</li>
                    <li>Contact IIST administration if you need assistance</li>
                  </ul>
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

    // Load webform submission to get candidate details
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($approval['submission_id']);

    if ($submission) {
      $data = $submission->getData();
      $webform = $submission->getWebform();
      
      $candidate_name = avt_opportunity_get_candidate_name($data);
      $candidate_email = avt_opportunity_get_candidate_email($data);
      $candidate_institution = $data['name_and_location_of_institution'] ?? $data['institution'] ?? 'Not specified';
      $candidate_programme = $data['programme'] ?? 'Not specified';

      // Display candidate information
      $form['candidate_info'] = [
        '#type' => 'markup',
        '#markup' => '
          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary bg-gradient text-white py-3">
              <h4 class="mb-0"><i class="bi bi-person-badge-fill"></i> Candidate Information</h4>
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
                      <small class="text-muted d-block mb-1">Candidate Name</small>
                      <strong class="text-dark fs-5">' . htmlspecialchars($candidate_name) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-envelope-fill text-info fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Email</small>
                      <strong class="text-dark">' . htmlspecialchars($candidate_email) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-book-fill text-warning fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Programme</small>
                      <strong class="text-dark">' . htmlspecialchars($candidate_programme) . '</strong>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-building text-danger fs-5 me-3 mt-1"></i>
                    <div class="flex-grow-1">
                      <small class="text-muted d-block mb-1">Institution</small>
                      <strong class="text-dark">' . htmlspecialchars($candidate_institution) . '</strong>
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
        'approved' => $this->t('✓ Approve - I recommend this candidate'),
        'rejected' => $this->t('✗ Reject - I do not recommend this candidate'),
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
      ? $this->t('Please provide your comments about the candidate\'s academic performance, research abilities, and co-curricular activities.')
      : $this->t('Please provide your authentication comments regarding the candidate\'s academic performance in the current programme.');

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
          '#description' => $this->t('Please upload your recommendation letter or supporting document (PDF format, max 4 MB). <strong>Required only if you approve the candidate.</strong>'),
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
      $file = $form_state->getValue('reference_file');
      $file_from_wrapper = $form_state->getValue(['file_upload_wrapper', 'reference_file']);
      
      $file_value = !empty($file) ? $file : $file_from_wrapper;
      
      if (empty($file_value[0])) {
        $form_state->setErrorByName('reference_file', $this->t('Recommendation letter is required when approving the candidate.'));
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
    $this->database->update('avt_opportunity_reference_approvals')
      ->fields([
        'status' => $decision,
        'comments' => $comments,
        'file_id' => $file_id,
        'submitted_at' => time(),
      ])
      ->condition('id', $approval['id'])
      ->execute();

    // Log the approval
    \Drupal::logger('avt_opportunity')->info('Reference approval submitted by @email for submission @sid', [
      '@email' => $approval['approver_email'],
      '@sid' => $approval['submission_id'],
    ]);

    // Send confirmation email to approver
    $this->sendConfirmationEmail($approval, $decision, $comments);

    // Redirect to thank you page
    $form_state->setRedirect('avt_opportunity.reference_approval_thank_you');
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
    $query = $this->database->select('avt_opportunity_reference_approvals', 'ara');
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
    $decision_text = $decision === 'approved' ? '✓ Approved' : '✗ Rejected';
    $decision_color = $decision === 'approved' ? '#28a745' : '#dc3545';
    
    $to_email = $approval['approver_email'];
    $to_name = $approval['approver_name'];
    $subject = 'Reference Approval Confirmation';
    
    $html_body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
          <h2 style="margin: 0;">✅ Approval Confirmation</h2>
        </div>
        <div style="background: white; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
          <p>Dear <strong>' . htmlspecialchars($to_name) . '</strong>,</p>
          
          <p>Thank you for submitting your reference approval.</p>
          
          <div style="background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin: 20px 0;">
            <p style="margin: 0;"><strong>Your Decision:</strong> <span style="color: ' . $decision_color . '; font-weight: bold;">' . $decision_text . '</span></p>
            <p style="margin: 10px 0 0 0;"><strong>Submitted on:</strong> ' . date('F d, Y H:i A') . '</p>
          </div>
          
          <p>The candidate will be notified of your response.</p>
          
          <p>Thank you for your time and consideration.</p>
          
          <p style="color: #6c757d; font-size: 14px; margin-top: 30px;">
            This is an automated confirmation from ' . \Drupal::config('system.site')->get('name') . '
          </p>
        </div>
      </div>
    ';

    if (function_exists('avt_send_email') && !avt_opportunity_is_development_mode()) {
      avt_send_email($to_email, $to_name, $subject, $html_body);
    }
  }

}
