<?php

namespace Drupal\avt_internship\EventSubscriber;

/**
 * DISABLED Event subscriber for internship application notifications.
 * 
 * ============================================================================
 * THIS FILE IS DISABLED AND NOT IN USE
 * ============================================================================
 * 
 * All email notifications are now managed through Webform's native Email
 * Handlers. This provides better control, flexibility, and performance.
 * 
 * To configure email notifications:
 * 1. Go to Structure > Webforms > [Your Webform] > Settings > Emails/Handlers
 * 2. Add Email Handler for each notification type
 * 3. Configure conditions, recipients, and email content
 * 
 * This file is kept for reference only and will not be executed.
 * ============================================================================
 * 
 * This subscriber handles email and SMS notifications for:
 * - New internship applications
 * - Status changes in workflow
 * - Faculty assignments
 * - Dean SA processing updates
 * 
 * Integrates with AVT Communication module for reliable delivery.
 */
class InternshipNotificationSubscriber_DISABLED implements EventSubscriberInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger channel.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Supported internship webform IDs.
   *
   * @var array
   */
  protected $internshipForms = [
    'application_for_iist_summer_inte',
    'application_for_year_round',
    'application_for_phd_visiting'
  ];

  /**
   * Constructs the event subscriber.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger channel factory.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelFactoryInterface $logger_factory,
    ConfigFactoryInterface $config_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->logger = $logger_factory->get('avt_internship');
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      HookEventDispatcherInterface::ENTITY_INSERT => 'onEntityInsert',
      HookEventDispatcherInterface::ENTITY_UPDATE => 'onEntityUpdate',
    ];
  }

  /**
   * Handles new webform submission.
   *
   * @param \Drupal\hook_event_dispatcher\Event\Entity\EntityInsertEvent $event
   *   The entity insert event.
   */
  public function onEntityInsert(EntityInsertEvent $event) {
    $entity = $event->getEntity();
    
    // Only process webform submissions
    if (!($entity instanceof WebformSubmissionInterface)) {
      return;
    }
    
    // Only process internship application forms
    if (!in_array($entity->getWebform()->id(), $this->internshipForms)) {
      return;
    }

    // Check if notifications are enabled
    $config = $this->configFactory->get('avt_internship.notifications');
    if (!$config->get('notifications_enabled')) {
      return;
    }

    $this->sendNewApplicationNotifications($entity);
  }

  /**
   * Handles webform submission updates (status changes).
   *
   * @param \Drupal\hook_event_dispatcher\Event\Entity\EntityUpdateEvent $event
   *   The entity update event.
   */
  public function onEntityUpdate(EntityUpdateEvent $event) {
    $entity = $event->getEntity();
    
    // Only process webform submissions
    if (!($entity instanceof WebformSubmissionInterface)) {
      return;
    }
    
    // Only process internship application forms
    if (!in_array($entity->getWebform()->id(), $this->internshipForms)) {
      return;
    }

    // Check if notifications are enabled
    $config = $this->configFactory->get('avt_internship.notifications');
    if (!$config->get('notifications_enabled')) {
      return;
    }

    // Check if status actually changed to avoid duplicate notifications
    $original_entity = $entity->original ?? NULL;
    if ($original_entity) {
      $current_data = $entity->getData();
      $original_data = $original_entity->getData();
      
      // Only send notifications if status actually changed
      $status_changed = (
        ($current_data['faculty_review_status'] ?? '') !== ($original_data['faculty_review_status'] ?? '') ||
        ($current_data['application_status'] ?? '') !== ($original_data['application_status'] ?? '')
      );
      
      if (!$status_changed) {
        return; // No status change, skip notifications
      }
    }

    $this->sendStatusChangeNotifications($entity);
  }

  /**
   * Send notifications for new internship application.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $submission
   *   The webform submission.
   */
  protected function sendNewApplicationNotifications(WebformSubmissionInterface $submission) {
    $config = $this->configFactory->get('avt_internship.notifications');
    $data = $submission->getData();
    $webform_id = $submission->getWebform()->id();
    $internship_type = $data['internship_type'] ?? $this->getInternshipTypeFromFormId($webform_id);
    
    // Get applicant details
    $applicant_name = $data['name'] ?? '';
    $applicant_email = $data['email_id'] ?? '';
    $applicant_phone = $data['mobile_no'] ?? '';

    // Send confirmation to applicant
    if ($config->get('send_confirmation')) {
      $this->sendApplicantConfirmation($applicant_email, $applicant_phone, $applicant_name, $internship_type, $submission->id());
    }

    // Send notification to admin
    if ($config->get('notify_on_submission')) {
      $this->sendAdminNewApplicationNotification($submission, $applicant_name, $internship_type);
    }

    $this->logger->info('New application notifications sent for submission @id (@type)', [
      '@id' => $submission->id(),
      '@type' => $internship_type,
    ]);
  }

  /**
   * Send notifications for status changes.
   *
   * @param \Drupal\webform\WebformSubmissionInterface $submission
   *   The webform submission.
   */
  protected function sendStatusChangeNotifications(WebformSubmissionInterface $submission) {
    $config = $this->configFactory->get('avt_internship.notifications');
    
    if (!$config->get('send_status_updates')) {
      return;
    }

    $data = $submission->getData();
    $internship_type = $data['internship_type'] ?? $this->getInternshipTypeFromFormId($submission->getWebform()->id());
    
    // Get current status
    $application_status = $data['application_status'] ?? 'submitted';
    $faculty_review_status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
      ? $data['faculty_review_status'] 
      : 'pending';
    
    // Get applicant details
    $applicant_name = $data['name'] ?? '';
    $applicant_email = $data['email_id'] ?? '';
    $applicant_phone = $data['mobile_no'] ?? '';

    // Send notifications based on status changes
    if ($faculty_review_status == 'approved') {
      $this->sendFacultyApprovalNotification($applicant_email, $applicant_phone, $applicant_name, $internship_type);
    } 
    elseif ($faculty_review_status == 'rejected') {
      $this->sendRejectionNotification($applicant_email, $applicant_phone, $applicant_name, $internship_type);
    }

    if ($application_status == 'offer_sent') {
      $this->sendOfferLetterNotification($applicant_email, $applicant_phone, $applicant_name, $internship_type, $submission);
    }
    elseif ($application_status == 'joined') {
      $this->sendJoiningConfirmationNotification($applicant_email, $applicant_phone, $applicant_name, $internship_type);
    }
    elseif ($application_status == 'completed') {
      $this->sendCompletionNotification($applicant_email, $applicant_phone, $applicant_name, $internship_type);
    }

    // Notify assigned faculty when status changes
    if (!empty($data['assigned_faculty']) && $config->get('notify_faculty')) {
      $this->sendFacultyStatusUpdateNotification($data['assigned_faculty'], $submission, $application_status);
    }
  }

  /**
   * Send confirmation email and SMS to applicant.
   */
  protected function sendApplicantConfirmation($email, $phone, $name, $type, $submission_id) {
    if (!function_exists('avt_send_both')) {
      $this->logger->warning('AVT Communication module functions not available');
      return;
    }

    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];

    $type_name = $type_names[$type] ?? 'Internship';

    $result = avt_send_both([
      'phone' => $this->cleanPhoneNumber($phone),
      'email' => $email,
      'name' => $name
    ], [
      'sms' => "Dear {$name}, your {$type_name} application (#I{$submission_id}) has been submitted successfully. You will receive updates via email/SMS. - IIST",
      'email_subject' => "Application Submitted - {$type_name} Program",
      'email_body' => $this->buildConfirmationEmail($name, $type_name, $submission_id)
    ]);

    if (!$result['success']) {
      $this->logger->error('Failed to send applicant confirmation: @message', ['@message' => $result['message']]);
    }
  }

  /**
   * Send notification to admin about new application.
   */
  protected function sendAdminNewApplicationNotification($submission, $applicant_name, $type) {
    if (!function_exists('avt_send_email')) {
      return;
    }

    $admin_emails = $this->getAdminEmails();
    $submission_url = $this->buildSubmissionUrl($submission);
    
    foreach ($admin_emails as $admin_email) {
      $result = avt_send_email($admin_email, 
        "New Internship Application - {$applicant_name}",
        $this->buildAdminNotificationEmail($applicant_name, $type, $submission_url, $submission->id())
      );

      if (!$result['success']) {
        $this->logger->error('Failed to send admin notification to @email: @message', [
          '@email' => $admin_email,
          '@message' => $result['message']
        ]);
      }
    }
  }

  /**
   * Send faculty approval notification.
   */
  protected function sendFacultyApprovalNotification($email, $phone, $name, $type) {
    if (!function_exists('avt_send_both')) {
      return;
    }

    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];
    $type_name = $type_names[$type] ?? 'Internship';

    avt_send_both([
      'phone' => $this->cleanPhoneNumber($phone),
      'email' => $email,
      'name' => $name
    ], [
      'sms' => "Congratulations {$name}! Your {$type_name} application has been approved by faculty. Awaiting final admin processing. - IIST",
      'email_subject' => "Faculty Approval - {$type_name} Application",
      'email_body' => $this->buildApprovalEmail($name, $type_name, 'faculty')
    ]);
  }

  /**
   * Send rejection notification.
   */
  protected function sendRejectionNotification($email, $phone, $name, $type) {
    if (!function_exists('avt_send_both')) {
      return;
    }

    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];
    $type_name = $type_names[$type] ?? 'Internship';

    avt_send_both([
      'phone' => $this->cleanPhoneNumber($phone),
      'email' => $email,
      'name' => $name
    ], [
      'sms' => "Dear {$name}, we regret to inform you that your {$type_name} application was not selected. Thank you for your interest. - IIST",
      'email_subject' => "Application Status - {$type_name} Program",
      'email_body' => $this->buildRejectionEmail($name, $type_name)
    ]);
  }

  /**
   * Send offer letter notification.
   */
  protected function sendOfferLetterNotification($email, $phone, $name, $type, $submission) {
    if (!function_exists('avt_send_both')) {
      return;
    }

    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];
    $type_name = $type_names[$type] ?? 'Internship';

    avt_send_both([
      'phone' => $this->cleanPhoneNumber($phone),
      'email' => $email,
      'name' => $name
    ], [
      'sms' => "Congratulations {$name}! Your {$type_name} offer letter has been sent. Please check your email for details. - IIST",
      'email_subject' => "Offer Letter - {$type_name} Program",
      'email_body' => $this->buildOfferEmail($name, $type_name, $submission)
    ]);
  }

  /**
   * Send joining confirmation notification.
   */
  protected function sendJoiningConfirmationNotification($email, $phone, $name, $type) {
    if (!function_exists('avt_send_both')) {
      return;
    }

    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];
    $type_name = $type_names[$type] ?? 'Internship';

    avt_send_both([
      'phone' => $this->cleanPhoneNumber($phone),
      'email' => $email,
      'name' => $name
    ], [
      'sms' => "Welcome {$name}! Your {$type_name} joining has been confirmed. Wishing you a successful program. - IIST",
      'email_subject' => "Welcome to IIST - {$type_name} Program",
      'email_body' => $this->buildWelcomeEmail($name, $type_name)
    ]);
  }

  /**
   * Send completion notification.
   */
  protected function sendCompletionNotification($email, $phone, $name, $type) {
    if (!function_exists('avt_send_both')) {
      return;
    }

    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];
    $type_name = $type_names[$type] ?? 'Internship';

    avt_send_both([
      'phone' => $this->cleanPhoneNumber($phone),
      'email' => $email,
      'name' => $name
    ], [
      'sms' => "Congratulations {$name}! You have successfully completed your {$type_name} program. Certificate will be issued soon. - IIST",
      'email_subject' => "Program Completion - {$type_name}",
      'email_body' => $this->buildCompletionEmail($name, $type_name)
    ]);
  }

  /**
   * Send status update notification to faculty.
   */
  protected function sendFacultyStatusUpdateNotification($faculty_id, $submission, $status) {
    if (!function_exists('avt_send_email')) {
      return;
    }

    try {
      $faculty = $this->entityTypeManager->getStorage('user')->load($faculty_id);
      if ($faculty && $faculty->getEmail()) {
        $data = $submission->getData();
        $applicant_name = $data['name'] ?? '';
        
        avt_send_email($faculty->getEmail(),
          "Application Status Update - {$applicant_name}",
          $this->buildFacultyUpdateEmail($faculty->getDisplayName(), $applicant_name, $status, $submission->id())
        );
      }
    } catch (\Exception $e) {
      $this->logger->error('Failed to send faculty notification: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Get internship type from webform ID.
   */
  protected function getInternshipTypeFromFormId($webform_id) {
    $mapping = [
      'application_for_iist_summer_inte' => 'summer_internship',
      'application_for_year_round' => 'year_round',
      'application_for_phd_visiting' => 'phd_visiting'
    ];
    
    return $mapping[$webform_id] ?? 'unknown';
  }

  /**
   * Get admin email addresses for notifications.
   */
  protected function getAdminEmails() {
    $config = $this->configFactory->get('avt_internship.notifications');
    $admin_emails = $config->get('admin_emails');
    
    if ($admin_emails) {
      return array_filter(array_map('trim', explode("\n", $admin_emails)));
    }
    
    // Default fallback
    return [
      'internship@iist.ac.in',
      'admin@iist.ac.in'
    ];
  }

  /**
   * Clean phone number for SMS.
   */
  protected function cleanPhoneNumber($phone) {
    // Remove non-digits and country code if present
    $cleaned = preg_replace('/\D/', '', $phone);
    
    // Remove country code +91 if present
    if (strlen($cleaned) == 12 && substr($cleaned, 0, 2) == '91') {
      $cleaned = substr($cleaned, 2);
    }
    
    return $cleaned;
  }

  /**
   * Build submission URL for admin.
   */
  protected function buildSubmissionUrl($submission) {
    $webform_id = $submission->getWebform()->id();
    $submission_id = $submission->id();
    
    return "/admin/structure/webform/manage/{$webform_id}/submission/{$submission_id}/edit";
  }

  /**
   * Build confirmation email content.
   */
  protected function buildConfirmationEmail($name, $type_name, $submission_id) {
    return "
    <h2>Application Submitted Successfully</h2>
    <p>Dear {$name},</p>
    <p>Thank you for applying to the <strong>{$type_name}</strong> program at IIST.</p>
    
    <div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <h3>Application Details:</h3>
      <ul>
        <li><strong>Program:</strong> {$type_name}</li>
        <li><strong>Application ID:</strong> #I{$submission_id}</li>
        <li><strong>Status:</strong> Submitted</li>
        <li><strong>Next Step:</strong> Faculty Review</li>
      </ul>
    </div>
    
    <p><strong>What happens next?</strong></p>
    <ol>
      <li>Your application will be reviewed by faculty members</li>
      <li>You will receive an email/SMS notification about the review outcome</li>
      <li>If approved, admin team will process your application</li>
      <li>Final offer letters will be sent to selected candidates</li>
    </ol>
    
    <p>You will receive updates at each stage via email and SMS.</p>
    
    <p>For any queries, please contact the internship office at internship@iist.ac.in</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

  /**
   * Build admin notification email content.
   */
  protected function buildAdminNotificationEmail($applicant_name, $type, $submission_url, $submission_id) {
    $type_names = [
      'summer_internship' => 'Summer Internship',
      'year_round' => 'Year Round Internship', 
      'phd_visiting' => 'Ph.D. Visiting Student Program'
    ];
    $type_name = $type_names[$type] ?? 'Internship';

    return "
    <h2>New Internship Application Received</h2>
    
    <div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <h3>Application Summary:</h3>
      <ul>
        <li><strong>Applicant:</strong> {$applicant_name}</li>
        <li><strong>Program:</strong> {$type_name}</li>
        <li><strong>Application ID:</strong> #I{$submission_id}</li>
        <li><strong>Status:</strong> Awaiting Faculty Review</li>
      </ul>
    </div>
    
    <p><strong>Required Actions:</strong></p>
    <ol>
      <li>Assign to appropriate faculty for review</li>
      <li>Monitor review progress</li>
      <li>Process application after faculty approval</li>
    </ol>
    
    <p>
      <a href='{$submission_url}' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>
        View Application
      </a>
    </p>
    
    <p>This is an automated notification from the IIST Internship Management System.</p>
    ";
  }

  /**
   * Build approval email content.
   */
  protected function buildApprovalEmail($name, $type_name, $approval_level) {
    return "
    <h2>Application Approved!</h2>
    <p>Dear {$name},</p>
    
    <div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <p>🎉 <strong>Congratulations!</strong> Your <strong>{$type_name}</strong> application has been approved by the faculty review committee.</p>
    </div>
    
    <p><strong>Next Steps:</strong></p>
    <ul>
      <li>Your application is now being processed by the administrative team</li>
      <li>Final approval and offer letter will be sent soon</li>
      <li>You will receive notification once processing is complete</li>
    </ul>
    
    <p>Thank you for your patience during the review process.</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

  /**
   * Build rejection email content.
   */
  protected function buildRejectionEmail($name, $type_name) {
    return "
    <h2>Application Status Update</h2>
    <p>Dear {$name},</p>
    
    <p>Thank you for your interest in the <strong>{$type_name}</strong> program at IIST.</p>
    
    <div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <p>After careful consideration, we regret to inform you that we are unable to offer you a position in this program at this time.</p>
    </div>
    
    <p><strong>Please note:</strong></p>
    <ul>
      <li>This decision was based on competitive selection criteria</li>
      <li>You are welcome to apply for future opportunities</li>
      <li>We encourage you to continue developing your skills and experience</li>
    </ul>
    
    <p>We appreciate your interest in IIST and wish you success in your academic endeavors.</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

  /**
   * Build offer email content.
   */
  protected function buildOfferEmail($name, $type_name, $submission) {
    return "
    <h2>Offer Letter - {$type_name}</h2>
    <p>Dear {$name},</p>
    
    <div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <p>🎉 <strong>Congratulations!</strong> We are pleased to offer you a position in the <strong>{$type_name}</strong> program at IIST.</p>
    </div>
    
    <p><strong>Important:</strong></p>
    <ul>
      <li>Please review the attached offer letter carefully</li>
      <li>Confirm your acceptance by the deadline mentioned</li>
      <li>Complete any required documentation</li>
      <li>Contact us if you have any questions</li>
    </ul>
    
    <p>We look forward to welcoming you to IIST!</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

  /**
   * Build welcome email content.
   */
  protected function buildWelcomeEmail($name, $type_name) {
    return "
    <h2>Welcome to IIST!</h2>
    <p>Dear {$name},</p>
    
    <div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <p>🎉 <strong>Welcome!</strong> Your joining for the <strong>{$type_name}</strong> program has been confirmed.</p>
    </div>
    
    <p><strong>Your Program Details:</strong></p>
    <ul>
      <li>Program: {$type_name}</li>
      <li>Status: Active</li>
      <li>Duration: As per program guidelines</li>
    </ul>
    
    <p><strong>Getting Started:</strong></p>
    <ul>
      <li>Report to your assigned supervisor/faculty</li>
      <li>Complete orientation if required</li>
      <li>Familiarize yourself with IIST policies</li>
      <li>Begin your research/project work</li>
    </ul>
    
    <p>We wish you a successful and enriching experience at IIST!</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

  /**
   * Build completion email content.
   */
  protected function buildCompletionEmail($name, $type_name) {
    return "
    <h2>Program Completion Certificate</h2>
    <p>Dear {$name},</p>
    
    <div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <p>🎓 <strong>Congratulations!</strong> You have successfully completed the <strong>{$type_name}</strong> program at IIST.</p>
    </div>
    
    <p><strong>Completion Details:</strong></p>
    <ul>
      <li>Program: {$type_name}</li>
      <li>Status: Completed Successfully</li>
      <li>Certificate: Will be issued shortly</li>
    </ul>
    
    <p>Your certificate and completion documentation will be processed and made available soon.</p>
    
    <p>Thank you for your dedication and we hope this experience has been valuable for your academic and professional growth.</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

  /**
   * Build faculty update email content.
   */
  protected function buildFacultyUpdateEmail($faculty_name, $applicant_name, $status, $submission_id) {
    return "
    <h2>Application Status Update</h2>
    <p>Dear {$faculty_name},</p>
    
    <p>The status of the internship application has been updated:</p>
    
    <div style='background: #f0f8ff; padding: 15px; border-radius: 5px; margin: 20px 0;'>
      <ul>
        <li><strong>Applicant:</strong> {$applicant_name}</li>
        <li><strong>Application ID:</strong> #I{$submission_id}</li>
        <li><strong>New Status:</strong> {$status}</li>
      </ul>
    </div>
    
    <p>This is an automated notification from the IIST Internship Management System.</p>
    
    <p>Best regards,<br>
    Internship Office<br>
    Indian Institute of Space Science and Technology</p>
    ";
  }

}