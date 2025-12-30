<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;
use Drupal\avt_conference\Helper\PaymentHelper;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for admin payment verification.
 */
class AdminPaymentController extends ControllerBase {

  /**
   * Display payment verification dashboard for a conference.
   *
   * @param int $node
   *   The conference node ID.
   *
   * @return array
   *   Render array.
   */
  public function paymentDashboard($node) {
    $conference = Node::load($node);

    if (!$conference || $conference->bundle() !== 'conference') {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    $conference_id = $conference->id();
    $conference_title = $conference->getTitle();

    // Get all payments from webform submissions for this conference
    $payments = $this->getPaymentSubmissions($conference_id);

    $build = [];

    // Container wrapper
    $build['container_open'] = [
      '#markup' => '<div class="container-fluid py-3">',
      '#weight' => -101,
    ];

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>💳 Payment Verification</h1>
          <p>' . htmlspecialchars($conference_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    $build['back_link'] = [
      '#markup' => '<div class="mb-4"><a href="/conference-admin/conference/' . $conference_id . '" class="btn btn-outline-secondary">← Back to Conference Dashboard</a></div>',
      '#weight' => -99,
    ];

    // Calculate statistics
    $pending_count = 0;
    $approved_count = 0;
    $rejected_count = 0;
    
    foreach ($payments as $payment) {
      $status = $payment['verification_status'];
      if ($status === 'approved') {
        $approved_count++;
      } elseif ($status === 'rejected') {
        $rejected_count++;
      } else {
        $pending_count++;
      }
    }
    
    $total_count = count($payments);

    $build['stats'] = [
      '#markup' => Markup::create('
        <div class="row g-3 mb-4">
          <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-dark text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $total_count . '</h2>
                <p class="mb-0 opacity-75">📊 Total Submissions</p>
              </div>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-warning text-dark">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $pending_count . '</h2>
                <p class="mb-0 opacity-75">⏳ Pending</p>
              </div>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-success text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $approved_count . '</h2>
                <p class="mb-0 opacity-75">✅ Approved</p>
              </div>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100 bg-danger text-white">
              <div class="card-body text-center py-4">
                <h2 class="display-4 fw-bold mb-1">' . $rejected_count . '</h2>
                <p class="mb-0 opacity-75">❌ Rejected</p>
              </div>
            </div>
          </div>
        </div>
      '),
    ];

    // Filter tabs
    $build['filter_tabs'] = [
      '#markup' => '
        <ul class="nav nav-tabs mb-4" id="paymentTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" href="?status=all">All (' . $total_count . ')</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="?status=pending">⏳ Pending (' . $pending_count . ')</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="?status=approved">✅ Approved (' . $approved_count . ')</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="?status=rejected">❌ Rejected (' . $rejected_count . ')</a>
          </li>
        </ul>
      ',
    ];

    // Get status filter from URL
    $request = \Drupal::request();
    $status_filter = $request->query->get('status');
    
    // Filter payments by status
    if ($status_filter && $status_filter !== 'all') {
      $payments = array_filter($payments, function($p) use ($status_filter) {
        return $p['verification_status'] === $status_filter;
      });
    }

    // Payments table
    if (empty($payments)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info">No payment submissions found.</div>',
      ];
    }
    else {
      $table_rows = '';
      foreach ($payments as $payment) {
        // Format date
        $submitted_date = date('M j, Y H:i', strtotime($payment['created']));

        // Status badge and action button
        $status = $payment['verification_status'];
        if ($status === 'approved') {
          $status_badge = '<span class="badge bg-success">✅ Approved</span>';
          $actions = '<a href="' . Url::fromRoute('avt_conference.admin_payment_view', ['node' => $conference_id, 'submission_id' => $payment['sid']])->toString() . '" class="btn btn-sm btn-success">✅ View</a>';
        } elseif ($status === 'rejected') {
          $status_badge = '<span class="badge bg-danger">❌ Rejected</span>';
          $actions = '<a href="' . Url::fromRoute('avt_conference.admin_payment_view', ['node' => $conference_id, 'submission_id' => $payment['sid']])->toString() . '" class="btn btn-sm btn-danger">❌ View</a>';
        } else {
          $status_badge = '<span class="badge bg-warning text-dark">⏳ Pending</span>';
          $actions = '<a href="' . Url::fromRoute('avt_conference.admin_payment_view', ['node' => $conference_id, 'submission_id' => $payment['sid']])->toString() . '" class="btn btn-sm btn-primary">🔍 Verify</a>';
        }

        // Get payment type - default to Offline if empty or "Online Payment"
        $payment_type = $payment['payment_type'] ?? 'Offline';
        if (empty($payment_type) || $payment_type === 'N/A' || stripos($payment_type, 'online') !== false) {
          $payment_type = 'Offline';
        }

        $table_rows .= '<tr>
          <td><strong>#' . $payment['sid'] . '</strong></td>
          <td><strong>' . htmlspecialchars($payment['user_name']) . '</strong><br><small class="text-muted">' . htmlspecialchars($payment['user_email']) . '</small></td>
          <td>' . htmlspecialchars($payment_type) . '</td>
          <td>' . $submitted_date . '</td>
          <td>' . $status_badge . '</td>
          <td>' . $actions . '</td>
        </tr>';
      }

      $build['table'] = [
        '#markup' => Markup::create('
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
              <thead class="table-dark">
                <tr>
                  <th>ID</th>
                  <th>Participant</th>
                  <th>Payment Type</th>
                  <th>Submitted</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                ' . $table_rows . '
              </tbody>
            </table>
          </div>
        '),
      ];
    }

    // Close container
    $build['container_close'] = [
      '#markup' => '</div>',
      '#weight' => 999,
    ];

    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'avt_conference/payment-verification';

    return $build;
  }

  /**
   * View payment submission with verification form or result.
   *
   * @param int $node
   *   The conference node ID.
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return array|RedirectResponse
   *   Render array or redirect.
   */
  public function viewPayment($node, $submission_id) {
    $conference = Node::load($node);
    $submission = WebformSubmission::load($submission_id);

    if (!$conference || !$submission) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    // Handle form submission
    $request = \Drupal::request();
    if ($request->isMethod('POST') && $request->request->has('submit_verification')) {
      return $this->processVerification($node, $submission_id, $request);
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

    $build = [];

    // Container wrapper
    $build['container_open'] = [
      '#markup' => '<div class="container-fluid py-3">',
      '#weight' => -101,
    ];

    // Header
    $build['header'] = [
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
    $build['back_link'] = [
      '#markup' => '<div class="mb-4"><a href="/conference-admin/conference/' . $conference_id . '/payments" class="btn btn-outline-secondary">← Back to Payments List</a></div>',
      '#weight' => -99,
    ];

    // Add inline styles for webform submission view rendering
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          /* Webform submission view styling for payment details */
          .payment-submission-data .webform-submission-data { border: none !important; margin: 0; padding: 0; }
          .payment-submission-data .webform-submission-data .form-item,
          .payment-submission-data .webform-submission-data .webform-element { 
            margin-bottom: 1.25rem; 
            padding-bottom: 1rem; 
            border-bottom: 1px solid #e9ecef; 
          }
          .payment-submission-data .webform-submission-data .form-item:last-child,
          .payment-submission-data .webform-submission-data .webform-element:last-child { 
            border-bottom: none; 
            margin-bottom: 0; 
            padding-bottom: 0; 
          }
          .payment-submission-data .webform-submission-data label,
          .payment-submission-data .webform-submission-data .form-item__label,
          .payment-submission-data .webform-submission-data .field__label,
          .payment-submission-data .webform-submission-data .webform-element__title { 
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
          .payment-submission-data .webform-submission-data .field__item,
          .payment-submission-data .webform-submission-data .form-item__value,
          .payment-submission-data .webform-submission-data .webform-element__value { 
            font-size: 1rem;
            color: #212529;
            line-height: 1.6;
          }
          .payment-submission-data .webform-submission-data .field__items { 
            padding-left: 0; 
            list-style: none; 
          }
          .payment-submission-data .webform-submission-data .field--type-string-long .field__item { 
            white-space: pre-wrap; 
          }
          /* Empty value styling */
          .payment-submission-data .webform-submission-data .field__item:empty::after,
          .payment-submission-data .webform-submission-data .form-item__value:empty::after { 
            content: "Not provided"; 
            color: #adb5bd; 
            font-style: italic; 
          }
          /* File uploads */
          .payment-submission-data .webform-submission-data .file { 
            display: inline-flex; 
            align-items: center; 
            gap: 0.5rem; 
            padding: 0.5rem 1rem;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 6px;
          }
          .payment-submission-data .webform-submission-data img { 
            max-width: 100%; 
            max-height: 200px; 
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
          }
        ',
      ],
      'payment_submission_styles',
    ];

    // Two column layout
    $build['row_start'] = ['#markup' => '<div class="row">'];

    // LEFT COLUMN - Payment Form Data using Webform Submission View
    $build['left_column_start'] = [
      '#markup' => '<div class="col-md-6">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-primary text-white"><h5 class="mb-0">📋 Payment Form Data</h5></div>
          <div class="card-body">',
    ];
    
    // Participant info header
    $build['participant_info'] = [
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
    
    // Build submission data HTML manually for better control
    $webform = $submission->getWebform();
    $elements = $webform->getElementsDecodedAndFlattened();
    $submission_html = '<div class="webform-submission-data">';
    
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
      
      $submission_html .= '<div class="form-item mb-3 pb-3 border-bottom">';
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
          // Handle arrays (multiple values)
          $submission_html .= '<div class="form-item__value">' . htmlspecialchars(implode(', ', array_filter($value))) . '</div>';
        } else {
          $submission_html .= '<div class="form-item__value text-muted fst-italic">Not provided</div>';
        }
      } else {
        // Handle single values
        $display_value = $value;
        
        // Format specific field types
        if ($element) {
          $type = $element['#type'] ?? '';
          if ($type === 'select' || $type === 'radios' || $type === 'checkboxes') {
            // Get option label from element options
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
    
    $build['submission_view'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['webform-submission-view', 'payment-submission-data']],
      'content' => ['#markup' => Markup::create($submission_html)],
    ];
    
    $build['left_column_end'] = [
      '#markup' => '</div></div></div>',
    ];

    // RIGHT COLUMN - Verification Form OR Verification Result
    $right_html = '<div class="col-md-6">';

    if ($is_pending) {
      // Show verification form
      $right_html .= '<div class="card border-0 shadow-sm mb-4 border-warning">';
      $right_html .= '<div class="card-header bg-warning"><h5 class="mb-0">⚖️ Verify Payment</h5></div>';
      $right_html .= '<div class="card-body">';
      $right_html .= '<p class="text-muted mb-4">Review the payment details on the left and verify this payment.</p>';
      
      // Verification form - using class for JS targeting
      $right_html .= '<form method="post" action="" class="payment-verify-form verification-form">';
      $right_html .= '<input type="hidden" name="form_token" value="' . \Drupal::csrfToken()->get('payment_verify_' . $submission_id) . '">';
      
      $right_html .= '<div class="decision-group mb-4">';
      $right_html .= '<label class="form-label fw-bold">Decision <span class="text-danger">*</span></label>';
      $right_html .= '<div class="decision-options">';
      $right_html .= '<div class="form-check decision-option decision-approve">';
      $right_html .= '<input class="form-check-input" type="radio" name="decision" id="approve" value="approved" required>';
      $right_html .= '<label class="form-check-label" for="approve">✅ Approve Payment</label>';
      $right_html .= '</div>';
      $right_html .= '<div class="form-check decision-option decision-reject">';
      $right_html .= '<input class="form-check-input" type="radio" name="decision" id="reject" value="rejected">';
      $right_html .= '<label class="form-check-label" for="reject">❌ Reject Payment</label>';
      $right_html .= '</div>';
      $right_html .= '</div></div>';
      
      $right_html .= '<div class="mb-3 rejection-reason-group" style="display:none;">';
      $right_html .= '<label class="form-label fw-bold">Rejection Reason <span class="text-danger">*</span></label>';
      $right_html .= '<textarea name="rejection_reason" class="form-control" rows="3" placeholder="Please provide a reason for rejection..."></textarea>';
      $right_html .= '</div>';
      
      $right_html .= '<div class="mb-3">';
      $right_html .= '<label class="form-label">Admin Comments (optional)</label>';
      $right_html .= '<textarea name="admin_comments" class="form-control" rows="2" placeholder="Any additional notes..."></textarea>';
      $right_html .= '</div>';
      
      $right_html .= '<div class="d-grid">';
      $right_html .= '<button type="submit" name="submit_verification" class="btn btn-primary btn-lg btn-submit-verification">✓ Submit Verification</button>';
      $right_html .= '</div>';
      $right_html .= '</form>';
      
      $right_html .= '</div></div>';
    } else {
      // Show verification result
      $status_icon = $verification->status === 'approved' ? '✅' : '❌';
      $status_text = $verification->status === 'approved' ? 'Approved' : 'Rejected';
      $status_bg = $verification->status === 'approved' ? 'success' : 'danger';
      
      $right_html .= '<div class="card border-0 shadow-sm mb-4 border-' . $status_bg . '">';
      $right_html .= '<div class="card-header bg-' . $status_bg . ' text-white"><h5 class="mb-0">' . $status_icon . ' Verification Result</h5></div>';
      $right_html .= '<div class="card-body text-center py-4">';
      
      $right_html .= '<div style="font-size: 4rem;">' . $status_icon . '</div>';
      $right_html .= '<h3 class="fw-bold">' . $status_text . '</h3>';
      $right_html .= '<p class="text-muted">Verified by <strong>' . htmlspecialchars($verifier_name) . '</strong><br>' . date('F j, Y, g:i a', $verification->verification_date) . '</p>';
      
      if ($verification->admin_comments) {
        $right_html .= '<div class="border-top pt-3 mt-3 text-start">';
        $right_html .= '<label class="form-label text-muted text-uppercase small fw-bold">Admin Comments</label>';
        $right_html .= '<div class="p-3 bg-light rounded">' . nl2br(htmlspecialchars($verification->admin_comments)) . '</div>';
        $right_html .= '</div>';
      }
      
      if ($verification->status === 'rejected' && $verification->rejection_reason) {
        $right_html .= '<div class="border-top pt-3 mt-3 text-start">';
        $right_html .= '<label class="form-label text-danger text-uppercase small fw-bold">Rejection Reason</label>';
        $right_html .= '<div class="p-3 bg-danger bg-opacity-10 border border-danger rounded">' . nl2br(htmlspecialchars($verification->rejection_reason)) . '</div>';
        $right_html .= '</div>';
      }
      
      $right_html .= '</div></div>';
    }

    $right_html .= '</div>';

    $build['right_column'] = ['#markup' => $right_html];
    $build['row_end'] = ['#markup' => '</div>'];

    // Close container
    $build['container_close'] = [
      '#markup' => '</div>',
      '#weight' => 999,
    ];

    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'avt_conference/payment-verification';

    return $build;
  }

  /**
   * Handle verification form submission.
   */
  protected function processVerification($node, $submission_id, $request) {
    // Verify CSRF token
    $token = $request->request->get('form_token');
    if (!\Drupal::csrfToken()->validate($token, 'payment_verify_' . $submission_id)) {
      $this->messenger()->addError($this->t('Invalid form submission.'));
      return new RedirectResponse(Url::fromRoute('avt_conference.admin_payment_view', [
        'node' => $node,
        'submission_id' => $submission_id,
      ])->toString());
    }

    $decision = $request->request->get('decision');
    $rejection_reason = $request->request->get('rejection_reason');
    $admin_comments = $request->request->get('admin_comments');
    $current_user = \Drupal::currentUser();

    // Get or create payment record
    $payment = PaymentHelper::getPaymentBySubmission($submission_id);
    
    if (!$payment) {
      // Create new payment record
      $submission = WebformSubmission::load($submission_id);
      if ($submission) {
        $webform = $submission->getWebform();
        $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        
        PaymentHelper::createPaymentRecord([
          'submission_id' => $submission_id,
          'conference_id' => $conference_id ?: $node,
          'user_id' => $submission->getOwnerId(),
          'amount' => 0,
          'status' => 'pending',
        ]);
        $payment = PaymentHelper::getPaymentBySubmission($submission_id);
      }
    }

    if ($payment) {
      if ($decision === 'approved') {
        PaymentHelper::approvePayment($payment->id, $current_user->id(), $admin_comments);
        $this->messenger()->addStatus($this->t('Payment has been approved successfully.'));
      } else {
        PaymentHelper::rejectPayment($payment->id, $current_user->id(), $rejection_reason, $admin_comments);
        $this->messenger()->addStatus($this->t('Payment has been rejected.'));
      }
    }

    return new RedirectResponse(Url::fromRoute('avt_conference.admin_payment_dashboard', ['node' => $node])->toString());
  }

  /**
   * Get payment submissions for a conference from webform.
   */
  protected function getPaymentSubmissions($conference_id) {
    $payments = [];
    
    // Find payment webform for this conference
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    $payment_webform = NULL;
    foreach ($all_webforms as $webform) {
      $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
      
      if ($assigned_conference == $conference_id && $form_type === 'payment') {
        $payment_webform = $webform;
        break;
      }
    }
    
    if (!$payment_webform) {
      return $payments;
    }
    
    // Get submissions for this webform
    $submission_storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
    $query = $submission_storage->getQuery()
      ->condition('webform_id', $payment_webform->id())
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);
    
    $submission_ids = $query->execute();
    $submissions = $submission_storage->loadMultiple($submission_ids);
    
    foreach ($submissions as $submission) {
      $data = $submission->getData();
      $user = User::load($submission->getOwnerId());
      
      // Check if verification exists
      $verification = PaymentHelper::getPaymentBySubmission($submission->id());
      $status = 'pending';
      if ($verification) {
        $status = $verification->status;
      }
      
      $payments[] = [
        'sid' => $submission->id(),
        'user_id' => $submission->getOwnerId(),
        'user_name' => $user ? $user->getDisplayName() : 'Unknown',
        'user_email' => $user ? $user->getEmail() : '',
        'payment_type' => $data['pament_type'] ?? $data['payment_type'] ?? 'N/A',
        'created' => date('Y-m-d H:i:s', $submission->getCreatedTime()),
        'data' => $data,
        'verification_status' => $status,
      ];
    }
    
    return $payments;
  }

}
