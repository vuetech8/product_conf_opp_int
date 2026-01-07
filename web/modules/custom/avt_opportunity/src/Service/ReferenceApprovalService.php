<?php

namespace Drupal\avt_opportunity\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Helper\WebformDataHelper;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Drupal\file\Entity\File;

/**
 * Service for managing reference approval data and statistics.
 */
class ReferenceApprovalService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a ReferenceApprovalService object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(Connection $database, MailManagerInterface $mail_manager = NULL, ConfigFactoryInterface $config_factory = NULL) {
    $this->database = $database;
    $this->mailManager = $mail_manager ?: \Drupal::service('plugin.manager.mail');
    $this->configFactory = $config_factory ?: \Drupal::configFactory();
  }

  /**
   * Get reference field settings for a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return array
   *   Array with reference settings.
   */
  public function getReferenceSettings($webform_id) {
    $webform = Webform::load($webform_id);
    if (!$webform) {
      return ['enabled' => FALSE];
    }

    return [
      'enabled' => (bool) $webform->getThirdPartySetting('avt_opportunity', 'reference_enabled', FALSE),
      'reference_field' => $webform->getThirdPartySetting('avt_opportunity', 'reference_field', ''),
      'name_subfield' => $webform->getThirdPartySetting('avt_opportunity', 'reference_name_subfield', 'name'),
      'email_subfield' => $webform->getThirdPartySetting('avt_opportunity', 'reference_email_subfield', 'email'),
      'link_expiry_days' => $webform->getThirdPartySetting('avt_opportunity', 'reference_link_expiry_days', 14),
    ];
  }

  /**
   * Save reference field settings for a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   * @param array $settings
   *   The settings to save.
   */
  public function saveReferenceSettings($webform_id, array $settings) {
    $webform = Webform::load($webform_id);
    if (!$webform) {
      return;
    }

    $webform->setThirdPartySetting('avt_opportunity', 'reference_enabled', !empty($settings['enabled']));
    $webform->setThirdPartySetting('avt_opportunity', 'reference_field', $settings['reference_field'] ?? '');
    $webform->setThirdPartySetting('avt_opportunity', 'reference_name_subfield', $settings['name_subfield'] ?? 'name');
    $webform->setThirdPartySetting('avt_opportunity', 'reference_email_subfield', $settings['email_subfield'] ?? 'email');
    $webform->setThirdPartySetting('avt_opportunity', 'reference_link_expiry_days', $settings['link_expiry_days'] ?? 14);
    $webform->save();
  }

  /**
   * Check if a webform has reference approval enabled.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return bool
   *   TRUE if reference approval is enabled.
   */
  public function webformHasReferenceApproval($webform_id) {
    $settings = $this->getReferenceSettings($webform_id);
    return $settings['enabled'] && !empty($settings['reference_field']);
  }

  /**
   * Extract references from a submission based on settings.
   *
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array
   *   Array of references, each with 'name' and 'email'.
   */
  public function extractReferencesFromSubmission($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return [];
    }

    $webform_id = $submission->getWebform()->id();
    $settings = $this->getReferenceSettings($webform_id);

    if (!$settings['enabled'] || empty($settings['reference_field'])) {
      return [];
    }

    $data = $submission->getData();
    $references = [];

    // Get the reference field data
    $field_data = $data[$settings['reference_field']] ?? [];

    // Handle multi-value composite field
    if (is_array($field_data)) {
      foreach ($field_data as $index => $item) {
        if (is_array($item)) {
          $name = $item[$settings['name_subfield']] ?? '';
          $email = $item[$settings['email_subfield']] ?? '';

          if (!empty($name) && !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $references[] = [
              'name' => trim($name),
              'email' => trim(strtolower($email)),
              'index' => $index,
            ];
          }
        }
      }
    }

    return $references;
  }

  /**
   * Create reference approval records for a submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param int $tracking_id
   *   The tracking ID from avt_post_candidate_applications.
   *
   * @return array
   *   Array of created approval IDs.
   */
  public function createReferenceRecords($submission_id, $tracking_id = NULL) {
    $references = $this->extractReferencesFromSubmission($submission_id);
    $created_ids = [];

    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return $created_ids;
    }

    $settings = $this->getReferenceSettings($submission->getWebform()->id());
    $expiry_days = $settings['link_expiry_days'] ?? 14;

    foreach ($references as $ref) {
      // Check if record already exists for this email and submission
      $existing = $this->database->select('avt_opportunity_reference_approvals', 'r')
        ->fields('r', ['id'])
        ->condition('submission_id', $submission_id)
        ->condition('approver_email', $ref['email'])
        ->execute()
        ->fetchField();

      if ($existing) {
        continue; // Skip duplicate
      }

      // Generate unique token
      $token = $this->generateToken();

      // Build fields array - handle both old and new schema
      $fields = [
        'submission_id' => $submission_id,
        'approver_name' => $ref['name'],
        'approver_email' => $ref['email'],
        'approval_token' => $token,
        'status' => 'pending',
        'created_at' => time(),
        'token_expires_at' => time() + ($expiry_days * 86400),
      ];
      
      // Add optional fields if columns exist
      try {
        $fields['tracking_id'] = $tracking_id;
        $fields['email_sent_count'] = 0;
        // For backward compatibility with old schema
        $fields['field_name'] = $settings['reference_field'] ?? 'references';
        $fields['approver_type'] = 'reference';
      } catch (\Exception $e) {
        // Ignore if columns don't exist
      }

      $id = $this->database->insert('avt_opportunity_reference_approvals')
        ->fields($fields)
        ->execute();

      $created_ids[] = $id;
    }

    return $created_ids;
  }

  /**
   * Generate a unique secure token.
   *
   * @return string
   *   The generated token.
   */
  protected function generateToken() {
    return bin2hex(random_bytes(32));
  }

  /**
   * Send reference approval email.
   *
   * @param int $approval_id
   *   The approval record ID.
   *
   * @return bool
   *   TRUE if email was sent.
   */
  public function sendReferenceEmail($approval_id) {
    $approval = $this->getApprovalById($approval_id);
    if (!$approval) {
      return FALSE;
    }

    $submission = WebformSubmission::load($approval->submission_id);
    if (!$submission) {
      return FALSE;
    }

    // Get candidate info
    $data = $submission->getData();
    $candidate_name = WebformDataHelper::getName($data, 'Applicant');
    $candidate_email = WebformDataHelper::getEmailOrNull($data) ?? '';

    // Get post and department info
    $post_title = $data['post_applying_for_label'] ?? ($data['post_applying_for'] ?? 'Opportunity Position');
    $department_name = $data['department_applying_to_label'] ?? ($data['department_applying_to'] ?? '');

    // Generate feedback URL
    $feedback_url = Url::fromRoute('avt_opportunity.reference_feedback', [
      'token' => $approval->approval_token,
    ], ['absolute' => TRUE])->toString();

    // Get expiry days from email templates config
    /** @var \Drupal\avt_opportunity\Helper\EmailTemplateHelper $email_helper */
    $email_helper = \Drupal::service('avt_opportunity.email_template_helper');
    $expiry_days = $email_helper->getEmailSetting('reference_link_expiry_days', 14);

    // Prepare tokens for template
    $tokens = [
      'referee_name' => $approval->approver_name,
      'candidate_name' => $candidate_name,
      'candidate_email' => $candidate_email,
      'post_title' => $post_title,
      'department_name' => $department_name,
      'feedback_url' => $feedback_url,
      'expiry_days' => $expiry_days,
    ];

    // Check for development mode - skip email sending but simulate success
    if (function_exists('avt_opportunity_is_development_mode') && avt_opportunity_is_development_mode()) {
      \Drupal::logger('avt_opportunity')->notice('DEV MODE: Skipped reference email to @email. Feedback URL: @url', [
        '@email' => $approval->approver_email,
        '@url' => $feedback_url,
      ]);
      
      // Update sent count and timestamp even in dev mode
      $this->database->update('avt_opportunity_reference_approvals')
        ->fields([
          'email_sent_at' => time(),
          'email_sent_count' => $approval->email_sent_count + 1,
        ])
        ->condition('id', $approval_id)
        ->execute();

      return TRUE;
    }

    // Send templated email
    $result = $email_helper->sendTemplatedEmail('reference', $approval->approver_email, $tokens, $approval->approver_name);

    if ($result) {
      // Update sent count and timestamp
      $this->database->update('avt_opportunity_reference_approvals')
        ->fields([
          'email_sent_at' => time(),
          'email_sent_count' => $approval->email_sent_count + 1,
        ])
        ->condition('id', $approval_id)
        ->execute();

      return TRUE;
    }

    return FALSE;
  }

  /**
   * Build email body for reference request.
   * @deprecated Use EmailTemplateHelper instead.
   */
  protected function buildEmailBody($approval, $candidate_name, $feedback_url) {
    $expiry_date = date('F d, Y', $approval->token_expires_at);

    $body = "Dear {$approval->approver_name},\n\n";
    $body .= "{$candidate_name} has listed you as a reference in their application.\n\n";
    $body .= "We kindly request you to provide your feedback about the applicant by clicking the link below:\n\n";
    $body .= "{$feedback_url}\n\n";
    $body .= "This link will expire on {$expiry_date}.\n\n";
    $body .= "If you have any questions, please contact our administration.\n\n";
    $body .= "Thank you for your time.\n\n";
    $body .= "Best regards,\n";
    $body .= "IIST Opportunity Portal";

    return $body;
  }

  /**
   * Send emails to all pending references for a submission.
   *
   * @param int $submission_id
   *   The submission ID.
   *
   * @return array
   *   Array with 'sent' and 'failed' counts.
   */
  public function sendAllPendingEmails($submission_id) {
    $results = ['sent' => 0, 'failed' => 0];

    $approvals = $this->database->select('avt_opportunity_reference_approvals', 'r')
      ->fields('r', ['id'])
      ->condition('submission_id', $submission_id)
      ->condition('status', 'pending')
      ->execute()
      ->fetchAll();

    foreach ($approvals as $approval) {
      if ($this->sendReferenceEmail($approval->id)) {
        $results['sent']++;
      }
      else {
        $results['failed']++;
      }
    }

    return $results;
  }

  /**
   * Get approval record by ID.
   */
  public function getApprovalById($approval_id) {
    return $this->database->select('avt_opportunity_reference_approvals', 'r')
      ->fields('r')
      ->condition('id', $approval_id)
      ->execute()
      ->fetch();
  }

  /**
   * Get approval record by token.
   */
  public function getApprovalByToken($token) {
    return $this->database->select('avt_opportunity_reference_approvals', 'r')
      ->fields('r')
      ->condition('approval_token', $token)
      ->execute()
      ->fetch();
  }

  /**
   * Submit feedback for a reference.
   *
   * @param string $token
   *   The approval token.
   * @param string $status
   *   The status: approved or rejected.
   * @param string $comments
   *   The feedback comments.
   * @param int|null $file_id
   *   Optional file ID.
   *
   * @return bool
   *   TRUE if successful.
   */
  public function submitFeedback($token, $status, $comments, $file_id = NULL) {
    $approval = $this->getApprovalByToken($token);
    if (!$approval) {
      return FALSE;
    }

    // Check if already submitted
    if ($approval->status !== 'pending') {
      return FALSE;
    }

    // Check if token expired
    if ($approval->token_expires_at < time()) {
      return FALSE;
    }

    $fields = [
      'status' => $status,
      'comments' => $comments,
      'submitted_at' => time(),
    ];

    if ($file_id) {
      $fields['file_id'] = $file_id;
    }

    $this->database->update('avt_opportunity_reference_approvals')
      ->fields($fields)
      ->condition('id', $approval->id)
      ->execute();

    return TRUE;
  }

  /**
   * Get reference approval statistics for a submission.
   */
  public function getSubmissionApprovalStats($submission_id) {
    $query = $this->database->select('avt_opportunity_reference_approvals', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->orderBy('created_at', 'DESC');

    $results = $query->execute()->fetchAll();

    $stats = [
      'total' => count($results),
      'pending' => 0,
      'approved' => 0,
      'rejected' => 0,
      'approvals' => [],
    ];

    foreach ($results as $approval) {
      $stats['approvals'][] = [
        'id' => $approval->id,
        'name' => $approval->approver_name,
        'email' => $approval->approver_email,
        'status' => $approval->status,
        'comments' => $approval->comments,
        'file_id' => $approval->file_id,
        'submitted_at' => $approval->submitted_at,
        'created_at' => $approval->created_at,
        'token_expires_at' => $approval->token_expires_at,
        'email_sent_at' => $approval->email_sent_at,
        'email_sent_count' => $approval->email_sent_count,
      ];

      if ($approval->status === 'pending') {
        $stats['pending']++;
      }
      elseif ($approval->status === 'approved') {
        $stats['approved']++;
      }
      elseif ($approval->status === 'rejected') {
        $stats['rejected']++;
      }
    }

    return $stats;
  }

  /**
   * Get approval summary badge HTML.
   */
  public function getApprovalSummaryBadge($submission_id) {
    $stats = $this->getSubmissionApprovalStats($submission_id);

    if ($stats['total'] === 0) {
      return '<span class="badge bg-secondary">No References</span>';
    }

    $badges = [];

    if ($stats['pending'] > 0) {
      $badges[] = '<span class="badge bg-warning text-dark">⏳ ' . $stats['pending'] . ' Pending</span>';
    }
    if ($stats['approved'] > 0) {
      $badges[] = '<span class="badge bg-success">✅ ' . $stats['approved'] . ' Approved</span>';
    }
    if ($stats['rejected'] > 0) {
      $badges[] = '<span class="badge bg-danger">❌ ' . $stats['rejected'] . ' Rejected</span>';
    }

    return implode(' ', $badges);
  }

  /**
   * Get detailed approval information HTML.
   */
  public function getApprovalDetailsHtml($submission_id) {
    $stats = $this->getSubmissionApprovalStats($submission_id);

    if ($stats['total'] === 0) {
      return '<div class="alert alert-secondary">No reference records found.</div>';
    }

    $output = '<div class="reference-approvals-details">';
    $output .= '<div class="mb-3">' . $this->getApprovalSummaryBadge($submission_id) . '</div>';

    $output .= '<table class="table table-sm table-bordered">';
    $output .= '<thead class="table-light">';
    $output .= '<tr>';
    $output .= '<th>Name</th>';
    $output .= '<th>Email</th>';
    $output .= '<th>Status</th>';
    $output .= '<th>Email Sent</th>';
    $output .= '<th>Feedback</th>';
    $output .= '<th>Actions</th>';
    $output .= '</tr>';
    $output .= '</thead>';
    $output .= '<tbody>';

    foreach ($stats['approvals'] as $approval) {
      $status_badge = match($approval['status']) {
        'approved' => '<span class="badge bg-success">✅ Approved</span>',
        'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
        default => '<span class="badge bg-warning text-dark">⏳ Pending</span>',
      };

      // Token expiry warning
      if ($approval['status'] === 'pending') {
        $time_left = $approval['token_expires_at'] - time();
        if ($time_left <= 0) {
          $status_badge .= ' <span class="badge bg-dark">Expired</span>';
        }
        elseif ($time_left < 86400 * 3) {
          $days_left = ceil($time_left / 86400);
          $status_badge .= ' <span class="badge bg-danger">' . $days_left . 'd left</span>';
        }
      }

      $email_sent = $approval['email_sent_at']
        ? date('d M Y, h:i A', $approval['email_sent_at']) . ' (' . $approval['email_sent_count'] . 'x)'
        : '<span class="text-muted">Not sent</span>';

      $feedback = '';
      if ($approval['status'] !== 'pending' && !empty($approval['comments'])) {
        $feedback = '<small>' . nl2br(htmlspecialchars(substr($approval['comments'], 0, 100))) . '</small>';
        if (strlen($approval['comments']) > 100) {
          $feedback .= '...';
        }
      }

      // File download
      if (!empty($approval['file_id'])) {
        $file = File::load($approval['file_id']);
        if ($file) {
          $feedback .= ' <a href="' . $file->createFileUrl() . '" target="_blank" class="btn btn-sm btn-outline-primary">📄 File</a>';
        }
      }

      // Actions
      $actions = '';
      if ($approval['status'] === 'pending') {
        $actions .= '<a href="/opportunity-admin/reference/send/' . $approval['id'] . '" class="btn btn-sm btn-outline-primary me-1" onclick="return confirm(\'Send/resend email to ' . htmlspecialchars($approval['email']) . '?\')">📧 Send</a>';
      }

      $output .= '<tr>';
      $output .= '<td>' . htmlspecialchars($approval['name']) . '</td>';
      $output .= '<td><small>' . htmlspecialchars($approval['email']) . '</small></td>';
      $output .= '<td>' . $status_badge . '</td>';
      $output .= '<td><small>' . $email_sent . '</small></td>';
      $output .= '<td>' . $feedback . '</td>';
      $output .= '<td>' . $actions . '</td>';
      $output .= '</tr>';
    }

    $output .= '</tbody>';
    $output .= '</table>';
    $output .= '</div>';

    return $output;
  }

  /**
   * Regenerate token for an approval (for resend with extended expiry).
   */
  public function regenerateToken($approval_id, $expiry_days = 14) {
    $token = $this->generateToken();

    $updated = $this->database->update('avt_opportunity_reference_approvals')
      ->fields([
        'approval_token' => $token,
        'token_expires_at' => time() + ($expiry_days * 86400),
      ])
      ->condition('id', $approval_id)
      ->condition('status', 'pending')
      ->execute();

    return $updated ? $token : NULL;
  }

}
