<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Service for sending lifecycle status change notifications.
 */
class LifecycleNotificationService {

  use StringTranslationTrait;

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
   * Constructs a LifecycleNotificationService object.
   */
  public function __construct(Connection $database, ConfigFactoryInterface $config_factory) {
    $this->database = $database;
    $this->configFactory = $config_factory;
  }

  /**
   * Send notification when lifecycle status changes.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $old_status
   *   The previous lifecycle status.
   * @param string $new_status
   *   The new lifecycle status.
   * @param string $changed_by
   *   Username who made the change.
   *
   * @return bool
   *   TRUE if notification sent successfully.
   */
  public function notifyLifecycleChange($submission_id, $old_status, $new_status, $changed_by = 'System') {
    $config = $this->configFactory->get('avt_internship.offer_letter_settings');
    $admin_emails = $config->get('admin_notification_emails');

    // Load submission
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return FALSE;
    }

    $data = $submission->getData();
    $student_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data);
    $student_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: 'N/A';

    // Status labels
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

    $old_label = $status_labels[$old_status] ?? $old_status;
    $new_label = $status_labels[$new_status] ?? $new_status;

    // Determine color based on new status
    $status_colors = [
      'offer_sent' => '#17a2b8',
      'offer_accepted' => '#28a745',
      'offer_rejected' => '#dc3545',
      'joined' => '#007bff',
      'in_progress' => '#ffc107',
      'completed' => '#28a745',
      'discontinued' => '#dc3545',
    ];

    $color = $status_colors[$new_status] ?? '#6c757d';

    // Prepare email
    $subject = "Internship Lifecycle Update - {$student_name}";

    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
          <h2 style="margin: 0;">🔄 Lifecycle Status Updated</h2>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px; margin-bottom: 20px;">The internship lifecycle status has been updated for a student.</p>
          
          <div style="background: white; padding: 20px; border-left: 4px solid ' . $color . '; margin: 20px 0; border-radius: 4px;">
            <h3 style="margin-top: 0; color: ' . $color . ';">Status Change Details</h3>
            <table style="width: 100%; border-collapse: collapse;">
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Student Name:</strong></td>
                <td style="padding: 8px;">' . htmlspecialchars($student_name) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Email:</strong></td>
                <td style="padding: 8px;">' . htmlspecialchars($student_email) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Submission ID:</strong></td>
                <td style="padding: 8px;">' . $submission_id . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Previous Status:</strong></td>
                <td style="padding: 8px;">' . htmlspecialchars($old_label) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>New Status:</strong></td>
                <td style="padding: 8px;"><strong style="color: ' . $color . ';">' . htmlspecialchars($new_label) . '</strong></td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Changed By:</strong></td>
                <td style="padding: 8px;">' . htmlspecialchars($changed_by) . '</td>
              </tr>
              <tr>
                <td style="padding: 8px; color: #666;"><strong>Date/Time:</strong></td>
                <td style="padding: 8px;">' . date('F d, Y H:i:s') . '</td>
              </tr>
            </table>
          </div>';

    // Add action reminders based on new status
    if ($new_status === 'completed') {
      $body .= '
          <div style="background: #d4edda; border: 1px solid #28a745; padding: 15px; border-radius: 4px; margin: 20px 0;">
            <h4 style="margin-top: 0; color: #155724;">✅ Action Required</h4>
            <p style="margin: 0; color: #155724;">The internship is now complete. Please generate the completion certificate for the student.</p>
          </div>';
    }
    elseif ($new_status === 'offer_accepted') {
      $body .= '
          <div style="background: #d1ecf1; border: 1px solid #17a2b8; padding: 15px; border-radius: 4px; margin: 20px 0;">
            <h4 style="margin-top: 0; color: #0c5460;">ℹ️ Next Steps</h4>
            <p style="margin: 0; color: #0c5460;">Student has accepted the offer. Remember to mark them as "Joined" when they start.</p>
          </div>';
    }

    $body .= '
          <p style="font-size: 13px; color: #666; margin-top: 30px;">
            This is an automated notification from the IIST Internship Management System.
          </p>
        </div>
        
        <div style="background: #343a40; color: #fff; padding: 15px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px;">
          <p style="margin: 0;"><strong>IIST Internship Team</strong></p>
          <p style="margin: 5px 0 0 0;">Indian Institute of Space Science and Technology</p>
        </div>
      </div>
    ';

    // Send to admin if email configured
    if (!empty($admin_emails) && function_exists('avt_send_email')) {
      $emails = explode(',', $admin_emails);
      foreach ($emails as $email) {
        $email = trim($email);
        if (!empty($email)) {
          avt_send_email($email, $subject, $body, ['format_html' => FALSE]);
        }
      }
    }

    // Also notify student for certain status changes
    $student_notification_statuses = ['offer_accepted', 'joined', 'in_progress', 'completed'];
    if (in_array($new_status, $student_notification_statuses)) {
      $this->notifyStudent($submission_id, $new_status);
    }

    return TRUE;
  }

  /**
   * Notify student about lifecycle status change.
   *
   * @param int $submission_id
   *   The webform submission ID.
   * @param string $new_status
   *   The new lifecycle status.
   */
  protected function notifyStudent($submission_id, $new_status) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return;
    }

    $data = $submission->getData();
    $student_name = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentName($data);
    $student_email = \Drupal\avt_internship\Helper\InternshipHelper::fetchStudentEmail($data) ?: NULL;

    if (empty($student_email)) {
      return;
    }

    // Status-specific messages
    $messages = [
      'offer_accepted' => [
        'subject' => 'Your IIST Internship Offer - Confirmed',
        'title' => 'Thank You for Accepting!',
        'message' => 'We have received your acceptance of the internship offer. We look forward to welcoming you to IIST!',
        'icon' => '✅',
        'color' => '#28a745',
      ],
      'joined' => [
        'subject' => 'Welcome to IIST Internship Program',
        'title' => 'Welcome Aboard!',
        'message' => 'Your internship at IIST has officially begun. We wish you a productive and enriching experience.',
        'icon' => '🎓',
        'color' => '#007bff',
      ],
      'in_progress' => [
        'subject' => 'Your IIST Internship is Now In Progress',
        'title' => 'Internship Active',
        'message' => 'Your internship is now actively in progress. Keep up the great work!',
        'icon' => '⏳',
        'color' => '#ffc107',
      ],
      'completed' => [
        'subject' => 'Congratulations - IIST Internship Completed',
        'title' => 'Congratulations!',
        'message' => 'You have successfully completed your internship at IIST. Your completion certificate will be generated shortly.',
        'icon' => '🎉',
        'color' => '#28a745',
      ],
    ];

    if (!isset($messages[$new_status])) {
      return;
    }

    $msg = $messages[$new_status];

    $body = '
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, ' . $msg['color'] . ' 0%, ' . $msg['color'] . 'dd 100%); color: white; padding: 30px; border-radius: 8px 8px 0 0; text-align: center;">
          <div style="font-size: 48px; margin-bottom: 10px;">' . $msg['icon'] . '</div>
          <h2 style="margin: 0;">' . $msg['title'] . '</h2>
        </div>
        
        <div style="padding: 30px 20px; background: #f8f9fa;">
          <p style="font-size: 16px; margin-bottom: 20px;">Dear <strong>' . htmlspecialchars($student_name) . '</strong>,</p>
          
          <p style="font-size: 14px; line-height: 1.6;">' . $msg['message'] . '</p>
          
          <div style="background: white; padding: 20px; border-left: 4px solid ' . $msg['color'] . '; margin: 20px 0; border-radius: 4px;">
            <p style="margin: 0; font-size: 13px; color: #666;">
              <strong>Submission ID:</strong> ' . $submission_id . '<br>
              <strong>Date:</strong> ' . date('F d, Y') . '
            </p>
          </div>
          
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

    if (function_exists('avt_send_email')) {
      avt_send_email($student_email, $msg['subject'], $body, ['name' => $student_name, 'format_html' => FALSE]);
    }
  }

}
