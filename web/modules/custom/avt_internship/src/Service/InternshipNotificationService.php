<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Service for handling internship notifications and communications.
 */
class InternshipNotificationService {

  use StringTranslationTrait;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * Constructs a new InternshipNotificationService object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    LoggerChannelFactoryInterface $logger_factory,
    EntityTypeManagerInterface $entity_type_manager,
    MessengerInterface $messenger,
    MailManagerInterface $mail_manager
  ) {
    $this->configFactory = $config_factory;
    $this->loggerFactory = $logger_factory->get('avt_internship');
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->mailManager = $mail_manager;
  }

  /**
   * Send application confirmation notification.
   *
   * @param array $application_data
   *   The application data containing candidate information.
   * @param string $internship_type
   *   The type of internship (summer, year_round, phd_visit).
   *
   * @return bool
   *   TRUE if notification was sent successfully, FALSE otherwise.
   */
  public function sendApplicationConfirmation(array $application_data, string $internship_type) {
    $candidate_name = $application_data['first_name'] . ' ' . $application_data['last_name'];
    $candidate_email = $application_data['email'];
    $candidate_phone = $application_data['phone'] ?? '';
    $application_id = $application_data['application_id'] ?? uniqid('APP_');

    // Email content
    $email_subject = $this->t('Application Received - @type Internship', ['@type' => ucwords(str_replace('_', ' ', $internship_type))]);
    $email_body = $this->buildApplicationConfirmationEmail($candidate_name, $internship_type, $application_id);

    // SMS content  
    $sms_message = $this->t('Dear @name, your @type application (@id) has been received. Check email for details. - IIST', [
      '@name' => $candidate_name,
      '@type' => ucwords(str_replace('_', ' ', $internship_type)),
      '@id' => $application_id,
    ]);

    // Send notifications using AVT Communication
    $email_result = $this->sendEmailNotification($candidate_email, $email_subject, $email_body, $candidate_name);
    
    $sms_result = TRUE; // Default to true in case SMS is not available
    if (!empty($candidate_phone) && $this->isSmsEnabled()) {
      $sms_result = $this->sendSmsNotification($candidate_phone, $sms_message);
    }

    // Log the notification attempt
    $this->loggerFactory->info('Application confirmation sent to @email (@phone): Email=@email_status, SMS=@sms_status', [
      '@email' => $candidate_email,
      '@phone' => $candidate_phone,
      '@email_status' => $email_result ? 'SUCCESS' : 'FAILED',
      '@sms_status' => $sms_result ? 'SUCCESS' : 'FAILED',
    ]);

    return $email_result && $sms_result;
  }

  /**
   * Send faculty notification for new applications.
   *
   * @param array $faculty_data
   *   Faculty information.
   * @param array $application_data
   *   Application data.
   * @param string $internship_type
   *   Type of internship.
   *
   * @return bool
   *   TRUE if notification sent successfully.
   */
  public function sendFacultyNotification(array $faculty_data, array $application_data, string $internship_type) {
    $faculty_email = $faculty_data['email'];
    $faculty_name = $faculty_data['name'];
    $faculty_phone = $faculty_data['phone'] ?? '';
    
    $candidate_name = $application_data['first_name'] . ' ' . $application_data['last_name'];
    $application_id = $application_data['application_id'] ?? 'N/A';

    // Email content
    $email_subject = $this->t('New @type Application for Review', ['@type' => ucwords(str_replace('_', ' ', $internship_type))]);
    $email_body = $this->buildFacultyNotificationEmail($faculty_name, $candidate_name, $internship_type, $application_id, $application_data);

    // SMS content
    $sms_message = $this->t('New @type application from @candidate (ID: @id) awaits your review. Login to dashboard. - IIST', [
      '@type' => ucwords(str_replace('_', ' ', $internship_type)),
      '@candidate' => $candidate_name,
      '@id' => $application_id,
    ]);

    // Send notifications
    $email_result = $this->sendEmailNotification($faculty_email, $email_subject, $email_body, $faculty_name);
    
    $sms_result = TRUE;
    if (!empty($faculty_phone) && $this->isSmsEnabled()) {
      $sms_result = $this->sendSmsNotification($faculty_phone, $sms_message);
    }

    return $email_result && $sms_result;
  }

  /**
   * Send selection notification and offer letter.
   *
   * @param array $candidate_data
   *   Candidate information.
   * @param array $internship_data
   *   Internship details.
   * @param string $status
   *   Selection status (selected, waitlisted, rejected).
   *
   * @return bool
   *   TRUE if notification sent successfully.
   */
  public function sendSelectionNotification(array $candidate_data, array $internship_data, string $status) {
    $candidate_name = $candidate_data['name'];
    $candidate_email = $candidate_data['email'];
    $candidate_phone = $candidate_data['phone'] ?? '';
    
    $internship_type = $internship_data['type'];
    $topic_name = $internship_data['topic'] ?? 'N/A';

    // Different messages based on status
    switch ($status) {
      case 'selected':
        $email_subject = $this->t('Congratulations! You are selected for @type Internship', ['@type' => ucwords(str_replace('_', ' ', $internship_type))]);
        $email_body = $this->buildOfferLetterEmail($candidate_name, $internship_data);
        $sms_message = $this->t('Congratulations @name! You are SELECTED for @type internship. Check email for offer letter. - IIST', [
          '@name' => $candidate_name,
          '@type' => ucwords(str_replace('_', ' ', $internship_type)),
        ]);
        break;

      case 'waitlisted':
        $email_subject = $this->t('Waitlisted for @type Internship', ['@type' => ucwords(str_replace('_', ' ', $internship_type))]);
        $email_body = $this->buildWaitlistEmail($candidate_name, $internship_data);
        $sms_message = $this->t('Dear @name, you are WAITLISTED for @type internship. Will notify if position opens. - IIST', [
          '@name' => $candidate_name,
          '@type' => ucwords(str_replace('_', ' ', $internship_type)),
        ]);
        break;

      case 'rejected':
        $email_subject = $this->t('Update on your @type Internship Application', ['@type' => ucwords(str_replace('_', ' ', $internship_type))]);
        $email_body = $this->buildRejectionEmail($candidate_name, $internship_data);
        $sms_message = $this->t('Dear @name, thank you for applying to @type internship. Check email for details. - IIST', [
          '@name' => $candidate_name,
          '@type' => ucwords(str_replace('_', ' ', $internship_type)),
        ]);
        break;

      default:
        return FALSE;
    }

    // Send notifications
    $email_result = $this->sendEmailNotification($candidate_email, $email_subject, $email_body, $candidate_name);
    
    $sms_result = TRUE;
    if (!empty($candidate_phone) && $this->isSmsEnabled()) {
      $sms_result = $this->sendSmsNotification($candidate_phone, $sms_message);
    }

    return $email_result && $sms_result;
  }

  /**
   * Send OTP for verification purposes.
   *
   * @param string $phone
   *   Phone number.
   * @param string $email
   *   Email address.
   * @param string $otp
   *   The OTP code.
   * @param string $purpose
   *   Purpose of OTP (registration, joining, etc.).
   *
   * @return bool
   *   TRUE if OTP sent successfully.
   */
  public function sendOtpNotification(string $phone, string $email, string $otp, string $purpose = 'verification') {
    // Use AVT Communication OTP functions
    if (function_exists('avt_send_otp_both')) {
      $contact_data = [
        'phone' => $phone,
        'email' => $email,
      ];
      
      return avt_send_otp_both($contact_data, $otp);
    }
    
    // Fallback to individual sends
    $sms_result = $this->sendSmsOtp($phone, $otp, $purpose);
    $email_result = $this->sendEmailOtp($email, $otp, $purpose);
    
    return $sms_result && $email_result;
  }

  /**
   * Send email notification using AVT Communication.
   *
   * @param string $email
   *   Recipient email.
   * @param string $subject
   *   Email subject.
   * @param string $body
   *   Email body.
   * @param string $name
   *   Recipient name.
   *
   * @return bool
   *   TRUE if email sent successfully.
   */
  protected function sendEmailNotification(string $email, string $subject, string $body, string $name = '') {
    if (function_exists('avt_send_email')) {
      return avt_send_email($email, $subject, $body, $name);
    }
    
    // Fallback to Drupal mail
    return $this->sendDrupalMail($email, $subject, $body);
  }

  /**
   * Send SMS notification using AVT Communication.
   *
   * @param string $phone
   *   Phone number.
   * @param string $message
   *   SMS message.
   *
   * @return bool
   *   TRUE if SMS sent successfully.
   */
  protected function sendSmsNotification(string $phone, string $message) {
    if (function_exists('avt_send_sms')) {
      return avt_send_sms($phone, $message);
    }
    
    // Log that SMS service is not available
    $this->loggerFactory->warning('SMS service not available for sending message to @phone', ['@phone' => $phone]);
    return FALSE;
  }

  /**
   * Send SMS OTP.
   */
  protected function sendSmsOtp(string $phone, string $otp, string $purpose) {
    $message = $this->t('Your IIST internship @purpose OTP is: @otp. Do not share this code.', [
      '@purpose' => $purpose,
      '@otp' => $otp,
    ]);
    
    return $this->sendSmsNotification($phone, $message);
  }

  /**
   * Send Email OTP.
   */
  protected function sendEmailOtp(string $email, string $otp, string $purpose) {
    $subject = $this->t('OTP for @purpose - IIST Internship', ['@purpose' => ucfirst($purpose)]);
    $body = $this->t('Your OTP for @purpose is: <strong>@otp</strong><br><br>This OTP is valid for 10 minutes. Do not share this code with anyone.', [
      '@purpose' => $purpose,
      '@otp' => $otp,
    ]);
    
    return $this->sendEmailNotification($email, $subject, $body);
  }

  /**
   * Check if SMS service is enabled and available.
   */
  protected function isSmsEnabled() {
    if (function_exists('avt_communication_status')) {
      $status = avt_communication_status();
      return $status['sms'] ?? FALSE;
    }
    return FALSE;
  }

  /**
   * Build application confirmation email body.
   */
  protected function buildApplicationConfirmationEmail(string $candidate_name, string $internship_type, string $application_id) {
    return $this->t('
      <h3>Application Received Successfully</h3>
      
      <p>Dear @name,</p>
      
      <p>Thank you for submitting your application for the <strong>@type</strong> program at Indian Institute of Space Science and Technology (IIST).</p>
      
      <div style="background: #f5f5f5; padding: 15px; margin: 20px 0; border-left: 4px solid #2196F3;">
        <strong>Application Details:</strong><br>
        Application ID: <strong>@app_id</strong><br>
        Program: <strong>@type</strong><br>
        Submission Date: <strong>@date</strong>
      </div>
      
      <h4>Next Steps:</h4>
      <ol>
        <li>Your application will be reviewed by the relevant faculty/committee</li>
        <li>You will receive an email notification about the selection status</li>
        <li>Please check your email regularly for updates</li>
        <li>For any queries, contact the Internship Coordinator</li>
      </ol>
      
      <p><strong>Important:</strong> Keep this Application ID (@app_id) for future reference.</p>
      
      <hr>
      <p>Best regards,<br>
      <strong>IIST Internship Team</strong><br>
      Indian Institute of Space Science and Technology<br>
      Email: internships@iist.ac.in</p>
    ', [
      '@name' => $candidate_name,
      '@type' => ucwords(str_replace('_', ' ', $internship_type)),
      '@app_id' => $application_id,
      '@date' => date('F j, Y'),
    ]);
  }

  /**
   * Build faculty notification email body.
   */
  protected function buildFacultyNotificationEmail(string $faculty_name, string $candidate_name, string $internship_type, string $application_id, array $application_data) {
    $institution = $application_data['institution'] ?? 'Not specified';
    $course = $application_data['course'] ?? 'Not specified';
    
    return $this->t('
      <h3>New Application for Review</h3>
      
      <p>Dear @faculty_name,</p>
      
      <p>A new application has been submitted for the <strong>@type</strong> program and requires your review.</p>
      
      <div style="background: #f5f5f5; padding: 15px; margin: 20px 0; border-left: 4px solid #FF9800;">
        <strong>Application Summary:</strong><br>
        Candidate: <strong>@candidate</strong><br>
        Application ID: <strong>@app_id</strong><br>
        Institution: <strong>@institution</strong><br>
        Course: <strong>@course</strong><br>
        Program Type: <strong>@type</strong>
      </div>
      
      <h4>Action Required:</h4>
      <ol>
        <li>Log in to the internship management system</li>
        <li>Review the complete application materials</li>
        <li>Mark the candidate as Selected/Waitlisted/Rejected</li>
        <li>Complete the review process before the deadline</li>
      </ol>
      
      <p><a href="@dashboard_url" style="background: #2196F3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">Review Application</a></p>
      
      <hr>
      <p>Best regards,<br>
      <strong>IIST Internship System</strong></p>
    ', [
      '@faculty_name' => $faculty_name,
      '@candidate' => $candidate_name,
      '@type' => ucwords(str_replace('_', ' ', $internship_type)),
      '@app_id' => $application_id,
      '@institution' => $institution,
      '@course' => $course,
      '@dashboard_url' => 'https://example.com/faculty/dashboard', // This should be dynamic
    ]);
  }

  /**
   * Build offer letter email body.
   */
  protected function buildOfferLetterEmail(string $candidate_name, array $internship_data) {
    $type = ucwords(str_replace('_', ' ', $internship_data['type']));
    $topic = $internship_data['topic'] ?? 'As discussed';
    $faculty = $internship_data['faculty'] ?? 'Faculty Supervisor';
    $start_date = $internship_data['start_date'] ?? 'To be communicated';
    $duration = $internship_data['duration'] ?? 'As specified';
    
    return $this->t('
      <h2 style="color: #2196F3;">Congratulations!</h2>
      
      <p>Dear @name,</p>
      
      <p>We are pleased to inform you that you have been <strong>SELECTED</strong> for the <strong>@type</strong> program at Indian Institute of Space Science and Technology (IIST).</p>
      
      <div style="background: #E8F5E8; padding: 20px; margin: 20px 0; border: 2px solid #4CAF50; border-radius: 8px;">
        <h3 style="color: #2E7D32; margin-top: 0;">Internship Details:</h3>
        <table style="width: 100%; border-collapse: collapse;">
          <tr><td style="padding: 8px 0;"><strong>Program Type:</strong></td><td>@type</td></tr>
          <tr><td style="padding: 8px 0;"><strong>Topic/Area:</strong></td><td>@topic</td></tr>
          <tr><td style="padding: 8px 0;"><strong>Supervisor:</strong></td><td>@faculty</td></tr>
          <tr><td style="padding: 8px 0;"><strong>Start Date:</strong></td><td>@start_date</td></tr>
          <tr><td style="padding: 8px 0;"><strong>Duration:</strong></td><td>@duration</td></tr>
        </table>
      </div>
      
      <h4>Next Steps:</h4>
      <ol>
        <li><strong>Confirm your acceptance</strong> by replying to this email within 7 days</li>
        <li><strong>Submit required documents</strong> as communicated separately</li>
        <li><strong>Complete joining formalities</strong> before the start date</li>
        <li><strong>Contact your supervisor</strong> for detailed instructions</li>
      </ol>
      
      <div style="background: #FFF3E0; padding: 15px; margin: 20px 0; border-left: 4px solid #FF9800;">
        <strong>Important:</strong> Please confirm your acceptance within 7 days. Failure to respond may result in the offer being withdrawn and given to a waitlisted candidate.
      </div>
      
      <p>We look forward to welcoming you to IIST and wish you a successful internship experience.</p>
      
      <hr>
      <p>Best regards,<br>
      <strong>Dean Student Affairs</strong><br>
      Indian Institute of Space Science and Technology<br>
      Thiruvananthapuram, Kerala<br>
      Email: internships@iist.ac.in<br>
      Phone: +91-471-2568000</p>
    ', [
      '@name' => $candidate_name,
      '@type' => $type,
      '@topic' => $topic,
      '@faculty' => $faculty,
      '@start_date' => $start_date,
      '@duration' => $duration,
    ]);
  }

  /**
   * Build waitlist email body.
   */
  protected function buildWaitlistEmail(string $candidate_name, array $internship_data) {
    $type = ucwords(str_replace('_', ' ', $internship_data['type']));
    
    return $this->t('
      <h3>Update on Your Internship Application</h3>
      
      <p>Dear @name,</p>
      
      <p>Thank you for your application to the <strong>@type</strong> program at IIST.</p>
      
      <div style="background: #FFF8E1; padding: 20px; margin: 20px 0; border: 2px solid #FFC107; border-radius: 8px;">
        <h4 style="color: #F57F17; margin-top: 0;">You have been WAITLISTED</h4>
        <p>Your application was competitive, and you have been placed on our waitlist. This means you may be offered a position if any selected candidates decline their offer.</p>
      </div>
      
      <h4>What this means:</h4>
      <ul>
        <li>Your application is still active and under consideration</li>
        <li>You will be notified immediately if a position becomes available</li>
        <li>No action is required from your side at this time</li>
        <li>Please keep your contact information updated</li>
      </ul>
      
      <p><strong>Timeline:</strong> We will notify all waitlisted candidates about the final status within the next 2-3 weeks.</p>
      
      <p>We appreciate your patience and continued interest in the IIST internship program.</p>
      
      <hr>
      <p>Best regards,<br>
      <strong>IIST Internship Team</strong><br>
      Email: internships@iist.ac.in</p>
    ', [
      '@name' => $candidate_name,
      '@type' => $type,
    ]);
  }

  /**
   * Build rejection email body.
   */
  protected function buildRejectionEmail(string $candidate_name, array $internship_data) {
    $type = ucwords(str_replace('_', ' ', $internship_data['type']));
    
    return $this->t('
      <h3>Update on Your Internship Application</h3>
      
      <p>Dear @name,</p>
      
      <p>Thank you for your interest in the <strong>@type</strong> program at Indian Institute of Space Science and Technology (IIST) and for taking the time to submit your application.</p>
      
      <p>After careful consideration of all applications, we regret to inform you that we are unable to offer you a position in this program at this time. The selection process was highly competitive, and we received many excellent applications.</p>
      
      <div style="background: #F3E5F5; padding: 20px; margin: 20px 0; border-left: 4px solid #9C27B0;">
        <h4 style="color: #6A1B9A; margin-top: 0;">Future Opportunities</h4>
        <ul>
          <li>We encourage you to apply for future internship programs</li>
          <li>Consider applying for other programs that may match your interests</li>
          <li>Stay updated with our website for new opportunities</li>
          <li>Continue developing your skills and experience</li>
        </ul>
      </div>
      
      <p>We appreciate your understanding and wish you all the best in your academic and professional endeavors.</p>
      
      <p>Please feel free to reach out if you have any questions about future opportunities at IIST.</p>
      
      <hr>
      <p>Best regards,<br>
      <strong>IIST Internship Team</strong><br>
      Indian Institute of Space Science and Technology<br>
      Email: internships@iist.ac.in</p>
    ', [
      '@name' => $candidate_name,
      '@type' => $type,
    ]);
  }

  /**
   * Fallback Drupal mail send.
   */
  protected function sendDrupalMail(string $email, string $subject, string $body) {
    $params = [
      'subject' => $subject,
      'body' => $body,
    ];
    
    $result = $this->mailManager->mail('avt_internship', 'notification', $email, 'en', $params);
    return $result['result'] ?? FALSE;
  }

}