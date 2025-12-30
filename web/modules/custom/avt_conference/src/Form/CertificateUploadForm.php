<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;
use Drupal\avt_conference\Helper\ParticipantHelper;

/**
 * Form for uploading participant certificate.
 */
class CertificateUploadForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_certificate_upload_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $node = NULL, $user = NULL) {
    $conference = Node::load($node);
    $participant = User::load($user);

    if (!$conference || !$participant) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger">Invalid request.</div>',
      ];
      return $form;
    }

    $form_state->set('conference_id', $conference->id());
    $form_state->set('user_id', $participant->id());

    // Get existing certificate
    $cert_status = ParticipantHelper::getUserCertificateStatus($participant->id(), $conference->id());

    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $form['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎓 Upload Certificate</h1>
          <p>' . htmlspecialchars($participant->getDisplayName()) . ' - ' . htmlspecialchars($conference->getTitle()) . '</p>
        </div>
      </div>',
    ];

    // Back button
    $form['back'] = [
      '#markup' => '<div class="mb-4">
        <a href="/conference-admin/conference/' . $conference->id() . '/participants/' . $participant->id() . '/profile" class="btn btn-outline-secondary">← Back to Profile</a>
      </div>',
    ];

    $form['card_start'] = [
      '#markup' => '<div class="card border-0 shadow-sm"><div class="card-header bg-primary text-white"><h5 class="mb-0">📤 Certificate Upload</h5></div><div class="card-body">',
    ];

    // Show existing certificate info
    if ($cert_status['has_certificate']) {
      $file = File::load($cert_status['certificate_fid']);
      $file_url = $file ? \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri()) : '#';
      $file_name = $file ? $file->getFilename() : 'Unknown';
      
      $form['existing_cert'] = [
        '#markup' => '<div class="alert alert-success mb-4">
          <strong>✅ Current Certificate:</strong><br>
          <a href="' . $file_url . '" target="_blank">' . htmlspecialchars($file_name) . '</a>
          <br><small class="text-muted">Uploaded: ' . date('F j, Y', $cert_status['uploaded_date']) . '</small>
        </div>
        <p class="text-muted mb-3">Upload a new file to replace the existing certificate.</p>',
      ];
    }

    // Participant info
    $form['participant_info'] = [
      '#markup' => '<div class="mb-4 p-3 bg-light rounded">
        <div class="row">
          <div class="col-md-6">
            <strong>Participant:</strong><br>' . htmlspecialchars($participant->getDisplayName()) . '
          </div>
          <div class="col-md-6">
            <strong>Email:</strong><br>' . htmlspecialchars($participant->getEmail()) . '
          </div>
        </div>
      </div>',
    ];

    // File upload
    $default_value = [];
    if ($cert_status['has_certificate'] && $cert_status['certificate_fid']) {
      $default_value = [$cert_status['certificate_fid']];
    }

    $form['certificate_file'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Certificate File'),
      '#description' => $this->t('Upload the participation/completion certificate (PDF, JPG, PNG). Max 10MB.'),
      '#upload_location' => 'public://certificates',
      '#upload_validators' => [
        'FileExtension' => ['extensions' => 'pdf jpg jpeg png'],
        'FileSizeLimit' => ['fileLimit' => 10 * 1024 * 1024],
      ],
      '#required' => TRUE,
      '#default_value' => $default_value,
    ];

    // Email notification option
    $form['notify_participant'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send email notification to participant'),
      '#default_value' => TRUE,
      '#description' => $this->t('Notify the participant that their certificate has been uploaded.'),
    ];

    $form['card_end'] = [
      '#markup' => '</div>',
    ];

    // Submit button
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $cert_status['has_certificate'] ? $this->t('🔄 Update Certificate') : $this->t('📤 Upload Certificate'),
      '#button_type' => 'primary',
      '#attributes' => [
        'class' => ['btn', 'btn-primary', 'btn-lg'],
      ],
    ];

    $form['card_footer_end'] = [
      '#markup' => '</div>',
    ];

    // Delete option if certificate exists
    if ($cert_status['has_certificate']) {
      $form['actions']['delete'] = [
        '#type' => 'submit',
        '#value' => $this->t('🗑️ Delete Certificate'),
        '#submit' => ['::deleteCertificate'],
        '#attributes' => [
          'class' => ['btn', 'btn-danger'],
          'onclick' => 'return confirm("Are you sure you want to delete this certificate?");',
        ],
        '#limit_validation_errors' => [],
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $conference_id = $form_state->get('conference_id');
    $user_id = $form_state->get('user_id');
    $certificate_file = $form_state->getValue('certificate_file');
    $notify = $form_state->getValue('notify_participant');

    if (!empty($certificate_file[0])) {
      $fid = $certificate_file[0];
      
      // Make file permanent
      $file = File::load($fid);
      if ($file) {
        $file->setPermanent();
        $file->save();
      }

      // Save certificate
      $cert_id = ParticipantHelper::uploadCertificate(
        $user_id,
        $conference_id,
        $fid,
        \Drupal::currentUser()->id()
      );

      if ($cert_id && $file) {
        \Drupal::service('file.usage')->add($file, 'avt_conference', 'certificate', $cert_id);
      }

      // Send notification email if requested
      if ($notify) {
        $this->sendCertificateNotification($user_id, $conference_id, $file);
      }

      $this->messenger()->addStatus($this->t('Certificate has been uploaded successfully.'));
    }

    $form_state->setRedirect('avt_conference.participant_profile', [
      'node' => $conference_id,
      'user' => $user_id,
    ]);
  }

  /**
   * Delete certificate handler.
   */
  public function deleteCertificate(array &$form, FormStateInterface $form_state) {
    $conference_id = $form_state->get('conference_id');
    $user_id = $form_state->get('user_id');

    if (ParticipantHelper::deleteCertificate($user_id, $conference_id)) {
      $this->messenger()->addStatus($this->t('Certificate has been deleted.'));
    } else {
      $this->messenger()->addError($this->t('Failed to delete certificate.'));
    }

    $form_state->setRedirect('avt_conference.participant_profile', [
      'node' => $conference_id,
      'user' => $user_id,
    ]);
  }

  /**
   * Send certificate notification email.
   */
  protected function sendCertificateNotification($user_id, $conference_id, $file) {
    $user = User::load($user_id);
    $conference = Node::load($conference_id);

    if (!$user || !$conference) {
      return;
    }

    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'avt_conference';
    $key = 'certificate_notification';
    $to = $user->getEmail();
    $langcode = $user->getPreferredLangcode();

    $params = [
      'subject' => 'Your Certificate is Ready - ' . $conference->getTitle(),
      'user_name' => $user->getDisplayName(),
      'conference_title' => $conference->getTitle(),
      'message' => 'Your participation certificate for ' . $conference->getTitle() . ' has been uploaded and is ready for download. Please log in to your account to access it.',
    ];

    $result = $mailManager->mail($module, $key, $to, $langcode, $params, NULL, TRUE);
    
    if ($result['result'] !== TRUE) {
      \Drupal::logger('avt_conference')->warning('Certificate notification email failed for user @uid', ['@uid' => $user_id]);
    }
  }
}
