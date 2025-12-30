<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;

/**
 * Simple form for sending bulk emails to participants.
 */
class BulkEmailForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_bulk_email_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $node = NULL) {
    $conference = Node::load($node);
    if (!$conference) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger">Conference not found.</div>',
      ];
      return $form;
    }

    $form_state->set('conference_id', $conference->id());

    // Get selected users from GET parameter
    $request = \Drupal::request();
    $selected_users = $request->query->get('users', '');
    $user_ids = array_filter(explode(',', $selected_users));

    $form_state->set('user_ids', $user_ids);

    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $form['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📧 Send Email</h1>
          <p>' . htmlspecialchars($conference->getTitle()) . '</p>
        </div>
      </div>',
    ];

    // Back button
    $form['back'] = [
      '#markup' => '<div class="mb-4">
        <a href="/conference-admin/conference/' . $conference->id() . '/participants" class="btn btn-outline-secondary">← Back to Participants</a>
      </div>',
    ];

    // Recipients info
    $recipient_count = count($user_ids);
    $recipients_html = '<div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0">📬 Recipients (' . $recipient_count . ')</h5>
      </div>
      <div class="card-body">';

    if ($recipient_count > 0) {
      $recipients_html .= '<div class="row">';
      foreach ($user_ids as $uid) {
        $user = User::load($uid);
        if ($user) {
          $recipients_html .= '<div class="col-md-4 mb-2">
            <span class="badge bg-light text-dark p-2">' . htmlspecialchars($user->getDisplayName()) . ' &lt;' . htmlspecialchars($user->getEmail()) . '&gt;</span>
          </div>';
        }
      }
      $recipients_html .= '</div>';
    } else {
      $recipients_html .= '<p class="text-muted mb-0">No recipients selected. Please go back and select participants.</p>';
    }

    $recipients_html .= '</div></div>';

    $form['recipients_info'] = [
      '#markup' => $recipients_html,
    ];

    if ($recipient_count === 0) {
      return $form;
    }

    // Simple email form
    $form['email_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm']],
    ];

    $form['email_card']['header'] = [
      '#markup' => '<div class="card-header bg-primary text-white"><h5 class="mb-0">✉️ Compose Email</h5></div>',
    ];

    $form['email_card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    $form['email_card']['body']['subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Subject'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#attributes' => [
        'class' => ['form-control'],
        'placeholder' => 'Enter email subject...',
      ],
    ];

    $form['email_card']['body']['message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message'),
      '#required' => TRUE,
      '#rows' => 8,
      '#attributes' => [
        'class' => ['form-control'],
        'placeholder' => 'Enter your message...',
      ],
    ];

    $form['email_card']['footer'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-footer', 'bg-light', 'd-flex', 'justify-content-between', 'align-items-center']],
    ];

    $form['email_card']['footer']['info'] = [
      '#markup' => '<small class="text-muted">Email will be sent to ' . $recipient_count . ' recipient(s)</small>',
    ];

    $form['email_card']['footer']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('📤 Send Email'),
      '#attributes' => [
        'class' => ['btn', 'btn-primary'],
        'onclick' => 'return confirm("Send email to ' . $recipient_count . ' recipients?");',
      ],
    ];

    // Hidden field for user IDs
    $form['selected_users'] = [
      '#type' => 'hidden',
      '#value' => implode(',', $user_ids),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $conference_id = $form_state->get('conference_id');
    $user_ids = $form_state->get('user_ids');
    $subject = $form_state->getValue('subject');
    $message = $form_state->getValue('message');

    $conference = Node::load($conference_id);

    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'avt_conference';
    $key = 'bulk_notification';

    $sent = 0;
    $failed = 0;

    foreach ($user_ids as $uid) {
      $user = User::load($uid);
      if (!$user) {
        $failed++;
        continue;
      }

      $params = [
        'subject' => $subject,
        'message' => $message,
        'user_name' => $user->getDisplayName(),
      ];

      $result = $mailManager->mail($module, $key, $user->getEmail(), $user->getPreferredLangcode(), $params, NULL, TRUE);

      if ($result['result'] === TRUE) {
        $sent++;
      } else {
        $failed++;
      }
    }

    // Log
    \Drupal::logger('avt_conference')->info('Bulk email sent to @sent recipients (failed: @failed) for conference @conf', [
      '@sent' => $sent,
      '@failed' => $failed,
      '@conf' => $conference_id,
    ]);

    if ($sent > 0) {
      $this->messenger()->addStatus($this->t('Email sent successfully to @count recipients.', ['@count' => $sent]));
    }
    if ($failed > 0) {
      $this->messenger()->addWarning($this->t('Failed to send email to @count recipients.', ['@count' => $failed]));
    }

    $form_state->setRedirect('avt_conference.participants_list', ['node' => $conference_id]);
  }
}
