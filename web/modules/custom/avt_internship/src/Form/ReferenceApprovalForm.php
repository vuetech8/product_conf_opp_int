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
        '#markup' => '<div class="alert alert-danger"><h3>Invalid Token</h3><p>This approval link is invalid or has expired.</p></div>',
      ];
      return $form;
    }

    // Check if already submitted
    if ($approval['status'] !== 'pending') {
      $form['already_submitted'] = [
        '#markup' => '
          <div class="alert alert-info">
            <h3>✓ Already Submitted</h3>
            <p>You have already submitted your approval for this application.</p>
            <p><strong>Status:</strong> ' . ucfirst($approval['status']) . '</p>
            <p><strong>Submitted on:</strong> ' . date('F d, Y H:i A', $approval['submitted_at']) . '</p>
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
          <div style="background: #f8f9fa; border-left: 4px solid #667eea; padding: 20px; margin-bottom: 30px; border-radius: 4px;">
            <h3 style="margin-top: 0; color: #667eea;">👨‍🎓 Student Information</h3>
            <table style="width: 100%; border-collapse: collapse;">
              <tr>
                <td style="padding: 8px 0; font-weight: bold; width: 30%; color: #666;">Application:</td>
                <td style="padding: 8px 0;">' . htmlspecialchars($webform->label()) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px 0; font-weight: bold; color: #666;">Student Name:</td>
                <td style="padding: 8px 0;"><strong>' . htmlspecialchars($student_name) . '</strong></td>
              </tr>
              <tr>
                <td style="padding: 8px 0; font-weight: bold; color: #666;">Email:</td>
                <td style="padding: 8px 0;">' . htmlspecialchars($student_email) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px 0; font-weight: bold; color: #666;">Programme:</td>
                <td style="padding: 8px 0;">' . htmlspecialchars($student_programme) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px 0; font-weight: bold; color: #666;">Institution:</td>
                <td style="padding: 8px 0;">' . htmlspecialchars($student_institution) . '</td>
              </tr>
            </table>
          </div>
        ',
      ];
    }

    // Display approver information
    $form['approver_info'] = [
      '#type' => 'markup',
      '#markup' => '
        <div style="background: #e3f2fd; border-left: 4px solid #2196F3; padding: 15px; margin-bottom: 30px; border-radius: 4px;">
          <h4 style="margin-top: 0; color: #0c5460;">Your Details</h4>
          <p style="margin: 5px 0;"><strong>Name:</strong> ' . htmlspecialchars($approval['approver_name']) . '</p>
          <p style="margin: 5px 0;"><strong>Email:</strong> ' . htmlspecialchars($approval['approver_email']) . '</p>
          ' . (!empty($approval['approver_designation']) ? '<p style="margin: 5px 0;"><strong>Designation:</strong> ' . htmlspecialchars($approval['approver_designation']) . '</p>' : '') . '
        </div>
      ',
    ];

    // Store token in form state
    $form_state->set('approval_token', $token);
    $form_state->set('approval_record', $approval);

    // Approval decision
    $form['approval_decision'] = [
      '#type' => 'radios',
      '#title' => $this->t('Approval Decision'),
      '#options' => [
        'approved' => $this->t('✓ Approve - I recommend this student'),
        'rejected' => $this->t('✗ Reject - I do not recommend this student'),
      ],
      '#required' => TRUE,
      '#default_value' => 'approved',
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
    ];

    // File upload for faculty reference
    if ($approval['approver_type'] === 'faculty_reference') {
      // Ensure upload directory exists
      $directory = 'private://reference_approvals';
      \Drupal::service('file_system')->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY | \Drupal\Core\File\FileSystemInterface::MODIFY_PERMISSIONS);
      
      $form['reference_file'] = [
        '#type' => 'managed_file',
        '#title' => $this->t('Upload Recommendation Letter'),
        '#description' => $this->t('Please upload your recommendation letter or supporting document (PDF format, max 4 MB).'),
        '#upload_location' => $directory,
        '#upload_validators' => [
          'file_validate_extensions' => ['pdf'],
          'file_validate_size' => [4 * 1024 * 1024], // 4 MB
        ],
        '#required' => TRUE,
      ];
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Approval'),
      '#button_type' => 'primary',
    ];

    return $form;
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
      if (!empty($file[0])) {
        $file_id = $file[0];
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

    // Show success message
    $this->messenger()->addStatus($this->t('Thank you! Your approval has been submitted successfully.'));

    // Redirect to a thank you page
    $form_state->setRedirect('<front>');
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
