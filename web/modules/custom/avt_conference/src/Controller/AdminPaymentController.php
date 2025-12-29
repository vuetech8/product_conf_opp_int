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

    // Header
    $build['header'] = [
      '#markup' => Markup::create('
        <div class="dashboard-header conference-admin-header" style="position: relative; text-align: center; padding: 2rem; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border-radius: 12px; margin-bottom: 1.5rem;">
          <h1 style="color: #ffffff !important; margin: 0 0 0.5rem 0; font-size: 1.75rem; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.3);">💳 Payment Verification</h1>
          <p style="color: #ffffff !important; margin: 0; font-size: 1rem; text-shadow: 1px 1px 2px rgba(0,0,0,0.3);">' . htmlspecialchars($conference_title) . '</p>
        </div>
      '),
    ];

    // Back button
    $build['back_link'] = [
      '#markup' => '<div class="mb-4"><a href="/conference-admin/conference/' . $conference_id . '" class="btn btn-outline-secondary">← Back to Conference Dashboard</a></div>',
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
        <div class="payment-stats-grid">
          <div class="payment-stat-card stat-total">
            <div class="stat-number">' . $total_count . '</div>
            <div class="stat-label">Total Submissions</div>
          </div>
          <div class="payment-stat-card stat-pending">
            <div class="stat-number">' . $pending_count . '</div>
            <div class="stat-label">⏳ Pending</div>
          </div>
          <div class="payment-stat-card stat-approved">
            <div class="stat-number">' . $approved_count . '</div>
            <div class="stat-label">✅ Approved</div>
          </div>
          <div class="payment-stat-card stat-rejected">
            <div class="stat-number">' . $rejected_count . '</div>
            <div class="stat-label">❌ Rejected</div>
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
      $rows = [];
      foreach ($payments as $payment) {
        // Format date
        $submitted_date = date('M j, Y H:i', strtotime($payment['created']));

        // Status badge
        $status = $payment['verification_status'];
        if ($status === 'approved') {
          $status_badge = '<span class="status-badge status-approved">✅ Approved</span>';
        } elseif ($status === 'rejected') {
          $status_badge = '<span class="status-badge status-rejected">❌ Rejected</span>';
        } else {
          $status_badge = '<span class="status-badge status-pending">⏳ Pending</span>';
        }

        // Action button - single button based on status
        $view_url = Url::fromRoute('avt_conference.admin_payment_view', [
          'node' => $conference_id,
          'submission_id' => $payment['sid'],
        ])->toString();

        if ($status === 'pending') {
          $actions = '<a href="' . $view_url . '" class="btn btn-sm btn-verify">🔍 Verify</a>';
        } else {
          $actions = '<a href="' . $view_url . '" class="btn btn-sm btn-view">👁️ View</a>';
        }

        $rows[] = [
          '#' . $payment['sid'],
          [
            'data' => [
              '#markup' => '<strong>' . htmlspecialchars($payment['user_name']) . '</strong><br><small class="text-muted">' . htmlspecialchars($payment['user_email']) . '</small>',
            ],
          ],
          htmlspecialchars($payment['payment_type'] ?? 'N/A'),
          $submitted_date,
          ['data' => ['#markup' => $status_badge]],
          ['data' => ['#markup' => $actions]],
        ];
      }

      $build['table'] = [
        '#type' => 'table',
        '#header' => [
          'ID',
          'Participant',
          'Payment Type',
          'Submitted',
          'Status',
          'Action',
        ],
        '#rows' => $rows,
        '#attributes' => ['class' => ['table', 'payment-table']],
      ];
    }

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

    // Header color based on status
    if ($verification && $verification->status === 'approved') {
      $header_bg = 'linear-gradient(135deg, #28a745 0%, #20c997 100%)';
    } elseif ($verification && $verification->status === 'rejected') {
      $header_bg = 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)';
    } else {
      $header_bg = 'linear-gradient(135deg, #ffc107 0%, #fd7e14 100%)';
    }

    $build['header'] = [
      '#markup' => Markup::create('
        <div class="dashboard-header conference-admin-header" style="position: relative; text-align: center; padding: 2rem; background: ' . $header_bg . '; border-radius: 12px; margin-bottom: 1.5rem;">
          <h1 style="color: #ffffff !important; margin: 0 0 0.5rem 0; font-size: 1.75rem; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.3);">💳 Payment Submission #' . $submission_id . '</h1>
          <p style="color: #ffffff !important; margin: 0; font-size: 1rem; text-shadow: 1px 1px 2px rgba(0,0,0,0.3);">' . htmlspecialchars($user_name) . '</p>
        </div>
      '),
    ];

    // Back button
    $build['back_link'] = [
      '#markup' => '<div class="mb-4"><a href="/conference-admin/conference/' . $conference_id . '/payments" class="btn btn-outline-secondary">← Back to Payments List</a></div>',
    ];

    // Two column layout
    $build['row_start'] = ['#markup' => '<div class="row">'];

    // LEFT COLUMN - Payment Form Data
    $left_html = '<div class="col-md-6">';
    $left_html .= '<div class="card border-0 shadow-sm mb-4">';
    $left_html .= '<div class="card-header bg-primary text-white"><h5 class="mb-0">📋 Payment Form Data</h5></div>';
    $left_html .= '<div class="card-body">';
    
    // Show all submitted data
    $left_html .= '<table class="table table-sm table-borderless">';
    $left_html .= '<tr><th width="40%">Participant</th><td><strong>' . htmlspecialchars($user_name) . '</strong><br><small class="text-muted">' . htmlspecialchars($user_email) . '</small></td></tr>';
    $left_html .= '<tr><th>Submitted On</th><td>' . date('F j, Y, g:i a', $submission->getCreatedTime()) . '</td></tr>';
    
    // Show all webform data fields
    foreach ($data as $key => $value) {
      if (is_array($value)) {
        // Handle file uploads
        if (isset($value[0]) && is_numeric($value[0])) {
          $file = File::load($value[0]);
          if ($file) {
            $file_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
            $is_image = preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file->getFilename());
            
            $left_html .= '<tr><th>' . ucwords(str_replace('_', ' ', $key)) . '</th><td>';
            if ($is_image) {
              $left_html .= '<a href="' . $file_url . '" target="_blank"><img src="' . $file_url . '" class="img-thumbnail" style="max-height: 150px;"></a><br>';
            }
            $left_html .= '<a href="' . $file_url . '" class="btn btn-sm btn-outline-primary mt-2" target="_blank">📥 ' . htmlspecialchars($file->getFilename()) . '</a>';
            $left_html .= '</td></tr>';
          }
        } else {
          $left_html .= '<tr><th>' . ucwords(str_replace('_', ' ', $key)) . '</th><td>' . htmlspecialchars(implode(', ', $value)) . '</td></tr>';
        }
      } else {
        $label = ucwords(str_replace('_', ' ', $key));
        $display_value = htmlspecialchars($value ?: 'N/A');
        $left_html .= '<tr><th>' . $label . '</th><td>' . $display_value . '</td></tr>';
      }
    }
    
    $left_html .= '</table>';
    $left_html .= '</div></div></div>';

    $build['left_column'] = ['#markup' => $left_html];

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
