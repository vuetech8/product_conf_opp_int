<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;
use Drupal\avt_conference\Helper\PaymentHelper;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Form for admin to verify payment submissions.
 */
class PaymentVerificationForm extends FormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a PaymentVerificationForm.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_payment_verification_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $node = NULL, $submission_id = NULL) {
    // Load conference and submission
    $conference = Node::load($node);
    $submission = WebformSubmission::load($submission_id);

    if (!$conference || !$submission) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger">Payment submission not found.</div>',
      ];
      return $form;
    }

    $conference_id = $conference->id();
    $data = $submission->getData();

    // Load user
    $user = User::load($submission->getOwnerId());
    $user_name = $user ? $user->getDisplayName() : 'Unknown';
    $user_email = $user ? $user->getEmail() : '';

    // Get verification record from custom table
    $verification = PaymentHelper::getPaymentBySubmission($submission_id);
    $is_verified = $verification && in_array($verification->status, ['approved', 'rejected']);
    $is_pending = !$is_verified;

    // Load verifier info
    $verifier_name = '';
    if ($verification && $verification->verified_by) {
      $verifier = User::load($verification->verified_by);
      $verifier_name = $verifier ? $verifier->getDisplayName() : 'Unknown';
    }

    // Store in form state
    $form_state->set('conference_id', $conference_id);
    $form_state->set('submission_id', $submission_id);
    $form_state->set('submission', $submission);
    $form_state->set('verification', $verification);
    $form_state->set('is_pending', $is_pending);

    // Add custom styles
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          /* Payment submission data styling */
          .payment-submission-data .form-item { 
            margin-bottom: 1.25rem; 
            padding-bottom: 1rem; 
            border-bottom: 1px solid #e9ecef; 
          }
          .payment-submission-data .form-item:last-child { 
            border-bottom: none; 
            margin-bottom: 0; 
            padding-bottom: 0; 
          }
          .payment-submission-data .form-item__label { 
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 0.5rem;
            padding-bottom: 0.25rem;
            border-bottom: 2px solid #0d6efd;
            width: fit-content;
          }
          .payment-submission-data .form-item__value { 
            font-size: 1rem;
            color: #212529;
            line-height: 1.6;
          }
        ',
      ],
      'payment_form_styles',
    ];

    // Container wrapper
    $form['#prefix'] = '<div class="container-fluid py-3">';
    $form['#suffix'] = '</div>';

    // Header
    $form['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>💳 Payment Submission #' . $submission_id . '</h1>
          <p>' . htmlspecialchars($user_name) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    $form['back_link'] = [
      '#markup' => '<div class="mb-4"><a href="/conference-admin/conference/' . $conference_id . '/payments" class="btn btn-outline-secondary">← Back to Payments List</a></div>',
      '#weight' => -99,
    ];

    // Two column layout wrapper
    $form['main_content'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row']],
      '#weight' => 0,
    ];

    // LEFT COLUMN - Payment Form Data
    $form['main_content']['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    $form['main_content']['left_column']['card_start'] = [
      '#markup' => '<div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-primary text-white"><h5 class="mb-0">📋 Payment Form Data</h5></div>
        <div class="card-body">',
    ];

    // Participant info header
    $form['main_content']['left_column']['participant_info'] = [
      '#markup' => '<div class="mb-3 pb-3 border-bottom">
        <div class="d-flex align-items-center mb-2">
          <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 1.2rem;">
            ' . strtoupper(substr($user_name, 0, 1)) . '
          </div>
          <div>
            <strong class="d-block">' . htmlspecialchars($user_name) . '</strong>
            <small class="text-muted">' . htmlspecialchars($user_email) . '</small>
          </div>
        </div>
        <small class="text-muted"><strong>Submitted:</strong> ' . date('F j, Y, g:i a', $submission->getCreatedTime()) . '</small>
      </div>',
    ];

    // Build submission data HTML
    $webform = $submission->getWebform();
    $elements = $webform->getElementsDecodedAndFlattened();
    $submission_html = '<div class="payment-submission-data">';

    foreach ($data as $key => $value) {
      // Skip internal fields
      if (in_array($key, ['sid', 'serial', 'token', 'uri', 'created', 'completed', 'changed', 'in_draft', 'current_page', 'remote_addr', 'uid', 'langcode', 'webform_id', 'entity_type', 'entity_id', 'locked', 'sticky', 'notes'])) {
        continue;
      }

      // Get element title from webform definition
      $element = $elements[$key] ?? NULL;
      $label = $element['#title'] ?? ucwords(str_replace('_', ' ', $key));

      // Skip if element is hidden
      if ($element && isset($element['#access']) && $element['#access'] === FALSE) {
        continue;
      }

      $submission_html .= '<div class="form-item">';
      $submission_html .= '<label class="form-item__label">' . htmlspecialchars($label) . '</label>';

      if (is_array($value)) {
        // Handle file uploads
        if (isset($value[0]) && is_numeric($value[0])) {
          $file = File::load($value[0]);
          if ($file) {
            $file_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
            $is_image = preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file->getFilename());

            $submission_html .= '<div class="form-item__value">';
            if ($is_image) {
              $submission_html .= '<a href="' . $file_url . '" target="_blank"><img src="' . $file_url . '" class="img-thumbnail" style="max-height: 200px; display: block; margin-bottom: 10px;"></a>';
            }
            $submission_html .= '<a href="' . $file_url . '" class="btn btn-sm btn-outline-primary" target="_blank">📥 Download: ' . htmlspecialchars($file->getFilename()) . '</a>';
            $submission_html .= '</div>';
          } else {
            $submission_html .= '<div class="form-item__value text-muted fst-italic">File not found</div>';
          }
        } elseif (!empty($value)) {
          $submission_html .= '<div class="form-item__value">' . htmlspecialchars(implode(', ', array_filter($value))) . '</div>';
        } else {
          $submission_html .= '<div class="form-item__value text-muted fst-italic">Not provided</div>';
        }
      } else {
        $display_value = $value;

        // Format specific field types
        if ($element) {
          $type = $element['#type'] ?? '';
          if ($type === 'select' || $type === 'radios' || $type === 'checkboxes') {
            $options = $element['#options'] ?? [];
            $display_value = $options[$value] ?? $value;
          } elseif ($type === 'date') {
            $display_value = $value ? date('F j, Y', strtotime($value)) : '';
          } elseif ($type === 'datetime') {
            $display_value = $value ? date('F j, Y g:i a', strtotime($value)) : '';
          }
        }

        if (!empty($display_value)) {
          $submission_html .= '<div class="form-item__value">' . nl2br(htmlspecialchars($display_value)) . '</div>';
        } else {
          $submission_html .= '<div class="form-item__value text-muted fst-italic">Not provided</div>';
        }
      }

      $submission_html .= '</div>';
    }

    $submission_html .= '</div>';

    $form['main_content']['left_column']['submission_data'] = [
      '#markup' => Markup::create($submission_html),
    ];

    $form['main_content']['left_column']['card_end'] = [
      '#markup' => '</div></div>',
    ];

    // RIGHT COLUMN - Verification Form or Result
    $form['main_content']['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-6']],
    ];

    if ($is_pending) {
      // Show verification form
      $form['main_content']['right_column']['decision_card'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4', 'border-warning']],
      ];

      $form['main_content']['right_column']['decision_card']['header'] = [
        '#markup' => Markup::create('<div class="card-header bg-warning">
          <h5 class="mb-0">⚖️ Verify Payment</h5>
        </div>'),
      ];

      $form['main_content']['right_column']['decision_card']['body_open'] = [
        '#markup' => Markup::create('<div class="card-body">
          <p class="text-muted mb-4">Review the payment details on the left and verify this payment.</p>'),
      ];

      $form['main_content']['right_column']['decision_card']['decision'] = [
        '#type' => 'radios',
        '#title' => $this->t('🎯 Decision'),
        '#required' => TRUE,
        '#options' => [
          'approved' => $this->t('✅ Approve Payment'),
          'rejected' => $this->t('❌ Reject Payment'),
        ],
        '#attributes' => ['class' => ['decision-radios']],
        '#wrapper_attributes' => ['class' => ['mb-4']],
      ];

      $form['main_content']['right_column']['decision_card']['rejection_reason'] = [
        '#type' => 'textarea',
        '#title' => $this->t('📝 Rejection Reason'),
        '#description' => $this->t('Required when rejecting a payment.'),
        '#rows' => 3,
        '#attributes' => [
          'class' => ['form-control'],
          'placeholder' => $this->t('Please provide a reason for rejection...'),
        ],
        '#states' => [
          'visible' => [
            ':input[name="decision"]' => ['value' => 'rejected'],
          ],
          'required' => [
            ':input[name="decision"]' => ['value' => 'rejected'],
          ],
        ],
        '#wrapper_attributes' => ['class' => ['mb-3']],
      ];

      $form['main_content']['right_column']['decision_card']['admin_comments'] = [
        '#type' => 'textarea',
        '#title' => $this->t('💬 Admin Comments (optional)'),
        '#rows' => 2,
        '#attributes' => [
          'class' => ['form-control'],
          'placeholder' => $this->t('Any additional notes...'),
        ],
        '#wrapper_attributes' => ['class' => ['mb-3']],
      ];

      $form['main_content']['right_column']['decision_card']['receipt_file'] = [
        '#type' => 'managed_file',
        '#title' => $this->t('🧾 Money Receipt (optional)'),
        '#description' => $this->t('Upload a money receipt for this payment. You can also upload later.'),
        '#upload_location' => 'private://payment_receipts',
        '#upload_validators' => [
          'FileExtension' => ['extensions' => 'pdf jpg jpeg png gif'],
          'FileSizeLimit' => ['fileLimit' => 10 * 1024 * 1024],
        ],
        '#states' => [
          'visible' => [
            ':input[name="decision"]' => ['value' => 'approved'],
          ],
        ],
        '#wrapper_attributes' => ['class' => ['mb-3']],
      ];

      $form['main_content']['right_column']['decision_card']['body_close'] = [
        '#markup' => Markup::create('</div>'),
      ];

      // Actions
      $form['main_content']['right_column']['decision_card']['footer_open'] = [
        '#markup' => Markup::create('<div class="card-footer p-3" style="background: #f8f9fa;">'),
      ];

      $form['main_content']['right_column']['decision_card']['actions'] = [
        '#type' => 'actions',
        '#attributes' => ['class' => ['d-grid']],
      ];

      $form['main_content']['right_column']['decision_card']['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('✓ Submit Verification'),
        '#button_type' => 'primary',
        '#attributes' => [
          'class' => ['btn', 'btn-primary', 'btn-lg'],
          'style' => 'background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;',
        ],
      ];

      $form['main_content']['right_column']['decision_card']['footer_close'] = [
        '#markup' => Markup::create('</div>'),
      ];

    } else {
      // Show verification result
      $status_icon = $verification->status === 'approved' ? '✅' : '❌';
      $status_text = $verification->status === 'approved' ? 'Approved' : 'Rejected';
      $status_bg = $verification->status === 'approved' ? 'success' : 'danger';

      $result_html = '<div class="card border-0 shadow-sm mb-4 border-' . $status_bg . '">';
      $result_html .= '<div class="card-header bg-' . $status_bg . ' text-white"><h5 class="mb-0">' . $status_icon . ' Verification Result</h5></div>';
      $result_html .= '<div class="card-body text-center py-4">';

      $result_html .= '<div style="font-size: 4rem;">' . $status_icon . '</div>';
      $result_html .= '<h3 class="fw-bold">' . $status_text . '</h3>';
      $result_html .= '<p class="text-muted">Verified by <strong>' . htmlspecialchars($verifier_name) . '</strong><br>' . date('F j, Y, g:i a', $verification->verification_date) . '</p>';

      if ($verification->admin_comments) {
        $result_html .= '<div class="border-top pt-3 mt-3 text-start">';
        $result_html .= '<label class="form-label text-muted text-uppercase small fw-bold">Admin Comments</label>';
        $result_html .= '<div class="p-3 bg-light rounded">' . nl2br(htmlspecialchars($verification->admin_comments)) . '</div>';
        $result_html .= '</div>';
      }

      if ($verification->status === 'rejected' && $verification->rejection_reason) {
        $result_html .= '<div class="border-top pt-3 mt-3 text-start">';
        $result_html .= '<label class="form-label text-danger text-uppercase small fw-bold">Rejection Reason</label>';
        $result_html .= '<div class="p-3 bg-danger bg-opacity-10 border border-danger rounded">' . nl2br(htmlspecialchars($verification->rejection_reason)) . '</div>';
        $result_html .= '</div>';
      }

      // Show existing receipt if uploaded
      if (!empty($verification->receipt_fid)) {
        $receipt_file = File::load($verification->receipt_fid);
        if ($receipt_file) {
          $file_url = \Drupal::service('file_url_generator')->generateAbsoluteString($receipt_file->getFileUri());
          $result_html .= '<div class="border-top pt-3 mt-3 text-start">';
          $result_html .= '<label class="form-label text-success text-uppercase small fw-bold">🧾 Money Receipt</label>';
          $result_html .= '<div class="p-3  border border-success rounded">';
          $result_html .= '<a href="' . $file_url . '" class="btn btn-sm" target="_blank">📥 Download: ' . htmlspecialchars($receipt_file->getFilename()) . '</a>';
          $result_html .= '</div></div>';
        }
      }

      $result_html .= '</div></div>';

      $form['main_content']['right_column']['result'] = [
        '#markup' => Markup::create($result_html),
      ];

      // If approved, show receipt upload/update form
      if ($verification->status === 'approved') {
        $form['main_content']['right_column']['receipt_card'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4']],
        ];

        $form['main_content']['right_column']['receipt_card']['header'] = [
          '#markup' => Markup::create('<div class="card-header bg-info text-white">
            <h5 class="mb-0">🧾 ' . ($verification->receipt_fid ? 'Update' : 'Upload') . ' Money Receipt</h5>
          </div>'),
        ];

        $form['main_content']['right_column']['receipt_card']['body_open'] = [
          '#markup' => Markup::create('<div class="card-body">'),
        ];

        // Show current receipt if exists
        $default_receipt = [];
        if (!empty($verification->receipt_fid)) {
          $default_receipt = [$verification->receipt_fid];
        }

        $form['main_content']['right_column']['receipt_card']['receipt_file'] = [
          '#type' => 'managed_file',
          '#title' => $this->t('Receipt File'),
          '#description' => $this->t('Upload or replace the money receipt for this approved payment.'),
          '#upload_location' => 'private://payment_receipts',
          '#upload_validators' => [
            'FileExtension' => ['extensions' => 'pdf jpg jpeg png gif'],
            'FileSizeLimit' => ['fileLimit' => 10 * 1024 * 1024],
          ],
          '#default_value' => $default_receipt,
          '#wrapper_attributes' => ['class' => ['mb-3']],
        ];

        $form['main_content']['right_column']['receipt_card']['body_close'] = [
          '#markup' => Markup::create('</div>'),
        ];

        $form['main_content']['right_column']['receipt_card']['footer_open'] = [
          '#markup' => Markup::create('<div class="card-footer p-3" style="background: #f8f9fa;">'),
        ];

        $form['main_content']['right_column']['receipt_card']['actions'] = [
          '#type' => 'actions',
          '#attributes' => ['class' => ['d-grid']],
        ];

        $form['main_content']['right_column']['receipt_card']['actions']['update_receipt'] = [
          '#type' => 'submit',
          '#value' => $this->t('📤 ' . ($verification->receipt_fid ? 'Update' : 'Upload') . ' Receipt'),
          '#button_type' => 'primary',
          '#submit' => ['::submitReceiptUpdate'],
          '#attributes' => [
            'class' => ['btn', 'btn-info', 'btn-lg'],
          ],
        ];

        $form['main_content']['right_column']['receipt_card']['footer_close'] = [
          '#markup' => Markup::create('</div>'),
        ];
      }
    }

    // Add libraries
    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $form['#attached']['library'][] = 'avt_conference/payment-verification';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $decision = $form_state->getValue('decision');
    $rejection_reason = $form_state->getValue('rejection_reason');

    if ($decision === 'rejected' && empty(trim($rejection_reason))) {
      $form_state->setErrorByName('rejection_reason', $this->t('Please provide a reason for rejection.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $conference_id = $form_state->get('conference_id');
    $submission_id = $form_state->get('submission_id');
    $submission = $form_state->get('submission');

    $decision = $form_state->getValue('decision');
    $rejection_reason = $form_state->getValue('rejection_reason');
    $admin_comments = $form_state->getValue('admin_comments');
    $receipt_file = $form_state->getValue('receipt_file');
    $current_user = \Drupal::currentUser();

    // Get or create payment record
    $payment = PaymentHelper::getPaymentBySubmission($submission_id);

    if (!$payment) {
      // Create new payment record
      $webform = $submission->getWebform();
      $conf_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');

      PaymentHelper::createPaymentRecord(
        $submission_id,
        $submission->getOwnerId(),
        $conf_id ?: $conference_id,
        [
          'amount' => 0,
          'status' => 'pending',
        ]
      );
      $payment = PaymentHelper::getPaymentBySubmission($submission_id);
    }

    if ($payment) {
      if ($decision === 'approved') {
        // Handle receipt file upload
        $receipt_fid = NULL;
        if (!empty($receipt_file[0])) {
          $receipt_fid = $receipt_file[0];
          // Make the file permanent
          $file = File::load($receipt_fid);
          if ($file) {
            $file->setPermanent();
            $file->save();
            // Add file usage
            \Drupal::service('file.usage')->add($file, 'avt_conference', 'payment_receipt', $payment->id);
          }
        }
        
        PaymentHelper::approvePayment($payment->id, $current_user->id(), $admin_comments, $receipt_fid);
        $this->messenger()->addStatus($this->t('Payment has been approved successfully.'));
      } else {
        PaymentHelper::rejectPayment($payment->id, $current_user->id(), $rejection_reason, $admin_comments);
        $this->messenger()->addStatus($this->t('Payment has been rejected.'));
      }
    }

    // Redirect to payment dashboard
    $form_state->setRedirect('avt_conference.admin_payment_dashboard', ['node' => $conference_id]);
  }

  /**
   * Submit handler for receipt update.
   */
  public function submitReceiptUpdate(array &$form, FormStateInterface $form_state) {
    $conference_id = $form_state->get('conference_id');
    $submission_id = $form_state->get('submission_id');
    $verification = $form_state->get('verification');
    $receipt_file = $form_state->getValue('receipt_file');
    $current_user = \Drupal::currentUser();

    if ($verification && !empty($receipt_file[0])) {
      $receipt_fid = $receipt_file[0];
      
      // Delete old file if exists and different
      if (!empty($verification->receipt_fid) && $verification->receipt_fid != $receipt_fid) {
        $old_file = File::load($verification->receipt_fid);
        if ($old_file) {
          \Drupal::service('file.usage')->delete($old_file, 'avt_conference', 'payment_receipt', $verification->id);
          $old_file->delete();
        }
      }
      
      // Make new file permanent
      $file = File::load($receipt_fid);
      if ($file) {
        $file->setPermanent();
        $file->save();
        \Drupal::service('file.usage')->add($file, 'avt_conference', 'payment_receipt', $verification->id);
      }
      
      PaymentHelper::updateReceipt($verification->id, $receipt_fid, $current_user->id());
      $this->messenger()->addStatus($this->t('Money receipt has been uploaded successfully.'));
    } else {
      $this->messenger()->addWarning($this->t('Please select a file to upload.'));
    }

    // Stay on same page
    $form_state->setRedirect('avt_conference.admin_payment_view', [
      'node' => $conference_id,
      'submission_id' => $submission_id,
    ]);
  }

}
