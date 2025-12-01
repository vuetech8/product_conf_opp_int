<?php

namespace Drupal\avt_conference\Plugin\WebformHandler;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Conference Email notification handler.
 *
 * @WebformHandler(
 *   id = "conference_email_handler",
 *   label = @Translation("Conference Email Notifications"),
 *   category = @Translation("Notification"),
 *   description = @Translation("Send email notifications for conference submissions using AVT Communication Service."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_REQUIRED,
 * )
 */
class ConferenceEmailHandler extends WebformHandlerBase {

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    // Use Drupal's mail manager instead of non-existent avt_communication service
    $instance->mailManager = $container->get('plugin.manager.mail');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'send_participant_email' => TRUE,
      'send_organizer_email' => TRUE,
      'organizer_email' => '',
      'participant_subject' => 'Conference Submission Confirmation',
      'organizer_subject' => 'New Conference Submission',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['participant_notifications'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Participant Notifications'),
    ];

    $form['participant_notifications']['send_participant_email'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send confirmation email to participant'),
      '#default_value' => $this->configuration['send_participant_email'],
    ];

    $form['participant_notifications']['participant_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Participant email subject'),
      '#default_value' => $this->configuration['participant_subject'],
      '#states' => [
        'visible' => [
          ':input[name="settings[participant_notifications][send_participant_email]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['organizer_notifications'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Organizer Notifications'),
    ];

    $form['organizer_notifications']['send_organizer_email'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send notification email to organizer'),
      '#default_value' => $this->configuration['send_organizer_email'],
    ];

    $form['organizer_notifications']['organizer_email'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Organizer email address'),
      '#default_value' => $this->configuration['organizer_email'],
      '#description' => $this->t('Email address to receive submission notifications. Leave empty to use site email.'),
      '#states' => [
        'visible' => [
          ':input[name="settings[organizer_notifications][send_organizer_email]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['organizer_notifications']['organizer_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Organizer email subject'),
      '#default_value' => $this->configuration['organizer_subject'],
      '#states' => [
        'visible' => [
          ':input[name="settings[organizer_notifications][send_organizer_email]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    $values = $webform_submission->getData();
    $webform_id = $webform_submission->getWebform()->id();

    // Send participant confirmation email
    if ($this->configuration['send_participant_email'] && !empty($values['email'])) {
      $this->sendParticipantEmail($values, $webform_id);
    }

    // Send organizer notification email
    if ($this->configuration['send_organizer_email']) {
      $this->sendOrganizerEmail($values, $webform_id);
    }
  }

  /**
   * Send confirmation email to participant.
   */
  protected function sendParticipantEmail(array $values, $webform_id) {
    $to = $values['email'];
    $name = $values['full_name'] ?? $values['name'] ?? 'Participant';
    
    $subject = $this->configuration['participant_subject'];
    $body = $this->buildParticipantEmailBody($values, $webform_id, $name);

    // Use Drupal's mail system
    $params = [
      'subject' => $subject,
      'message' => $body,
    ];

    $result = $this->mailManager->mail('avt_conference', 'conference_notification', $to, 'en', $params);

    if ($result['result']) {
      $this->messenger()->addStatus($this->t('Confirmation email sent successfully to @email', ['@email' => $to]));
    } else {
      \Drupal::logger('avt_conference')->error('Failed to send participant email to @email', ['@email' => $to]);
    }
  }

  /**
   * Send notification email to organizer.
   */
  protected function sendOrganizerEmail(array $values, $webform_id) {
    $organizer_email = $this->configuration['organizer_email'] ?: \Drupal::config('system.site')->get('mail');
    
    $subject = $this->configuration['organizer_subject'];
    $body = $this->buildOrganizerEmailBody($values, $webform_id);

    // Use Drupal's mail system
    $params = [
      'subject' => $subject,
      'message' => $body,
    ];

    $result = $this->mailManager->mail('avt_conference', 'conference_notification', $organizer_email, 'en', $params);

    if (!$result['result']) {
      \Drupal::logger('avt_conference')->error('Failed to send organizer email to @email', ['@email' => $organizer_email]);
    }
  }

  /**
   * Build participant confirmation email body.
   */
  protected function buildParticipantEmailBody(array $values, $webform_id, $name) {
    $submission_details = $this->formatSubmissionDetails($values, $webform_id);
    
    $body = "<h2>Dear {$name},</h2>";
    $body .= "<p>Thank you for your submission. We have received your information successfully.</p>";
    
    switch ($webform_id) {
      case 'conference_registration':
        $body .= "<h3>Registration Confirmation</h3>";
        $body .= "<p>Your conference registration has been received. You will receive further instructions via email.</p>";
        break;

      case 'abstract_submission':
        $body .= "<h3>Abstract Submission Confirmation</h3>";
        $body .= "<p>Your abstract has been submitted successfully and will be reviewed by our committee.</p>";
        break;

      case 'payment_proof':
        $body .= "<h3>Payment Proof Confirmation</h3>";
        $body .= "<p>We have received your payment proof. It will be verified shortly.</p>";
        break;

      case 'travel_request':
        $body .= "<h3>Travel Request Confirmation</h3>";
        $body .= "<p>Your travel request has been received and will be processed accordingly.</p>";
        break;
    }

    $body .= "<h3>Submission Details:</h3>";
    $body .= $submission_details;
    
    $body .= "<p>If you have any questions, please contact the conference organizers.</p>";
    $body .= "<p><strong>Best regards,</strong><br>Conference Organizing Committee<br>IIST</p>";

    return $body;
  }

  /**
   * Build organizer notification email body.
   */
  protected function buildOrganizerEmailBody(array $values, $webform_id) {
    $submission_details = $this->formatSubmissionDetails($values, $webform_id);
    $name = $values['full_name'] ?? $values['name'] ?? 'Unknown';
    $email = $values['email'] ?? 'Not provided';
    
    $body = "<h2>New Conference Submission</h2>";
    
    switch ($webform_id) {
      case 'conference_registration':
        $body .= "<h3>New Registration Received</h3>";
        break;

      case 'abstract_submission':
        $body .= "<h3>New Abstract Submitted</h3>";
        break;

      case 'payment_proof':
        $body .= "<h3>New Payment Proof Uploaded</h3>";
        break;

      case 'travel_request':
        $body .= "<h3>New Travel Request Received</h3>";
        break;
    }

    $body .= "<p><strong>Participant:</strong> {$name} ({$email})</p>";
    $body .= "<h3>Submission Details:</h3>";
    $body .= $submission_details;
    
    $body .= "<p><a href=\"" . $this->buildSubmissionUrl($webform_id) . "\">View all submissions</a></p>";

    return $body;
  }

  /**
   * Format submission details as HTML table.
   */
  protected function formatSubmissionDetails(array $values, $webform_id) {
    $output = '<table style="border-collapse: collapse; width: 100%; border: 1px solid #ddd;">';
    $output .= '<thead><tr style="background-color: #f2f2f2;"><th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Field</th><th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Value</th></tr></thead>';
    $output .= '<tbody>';

    foreach ($values as $key => $value) {
      // Skip empty values and file uploads
      if (empty($value) || is_array($value)) {
        continue;
      }

      // Format field name
      $field_name = ucwords(str_replace('_', ' ', $key));
      
      // Truncate long values
      if (is_string($value) && strlen($value) > 200) {
        $value = substr($value, 0, 200) . '...';
      }

      $output .= '<tr>';
      $output .= '<td style="border: 1px solid #ddd; padding: 8px;"><strong>' . htmlspecialchars($field_name) . '</strong></td>';
      $output .= '<td style="border: 1px solid #ddd; padding: 8px;">' . htmlspecialchars($value) . '</td>';
      $output .= '</tr>';
    }

    $output .= '</tbody></table>';
    return $output;
  }

  /**
   * Build submission management URL.
   */
  protected function buildSubmissionUrl($webform_id) {
    return \Drupal::request()->getSchemeAndHttpHost() . '/admin/structure/webform/manage/' . $webform_id . '/results/submissions';
  }

}
