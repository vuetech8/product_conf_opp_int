<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;
use Drupal\avt_conference\Helper\ParticipantHelper;
use Drupal\avt_conference\Helper\PaymentHelper;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for managing conference participants.
 */
class ParticipantsController extends ControllerBase {

  /**
   * Main participants list page.
   */
  public function participantsList($node) {
    $conference = Node::load($node);
    if (!$conference || $conference->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }

    $conference_id = $conference->id();
    $conference_title = $conference->getTitle();

    // Get filter from request
    $request = \Drupal::request();
    $filter = $request->query->get('filter', 'all');
    $search = $request->query->get('search', '');

    // Build filters array
    $filters = [];
    if ($search) {
      $filters['search'] = $search;
    }
    
    switch ($filter) {
      case 'has_abstract':
        $filters['abstract_status'] = 'has_abstract';
        break;
      case 'abstract_approved':
        $filters['abstract_status'] = 'approved';
        break;
      case 'abstract_pending':
        $filters['abstract_status'] = 'pending';
        break;
      case 'paid':
        $filters['payment_status'] = 'paid';
        break;
      case 'unpaid':
        $filters['payment_status'] = 'unpaid';
        break;
      case 'has_certificate':
        $filters['certificate_status'] = 'uploaded';
        break;
      case 'no_certificate':
        $filters['certificate_status'] = 'not_uploaded';
        break;
    }

    // Get participants
    $participants = ParticipantHelper::getParticipants($conference_id, $filters);
    $counts = ParticipantHelper::getParticipantCounts($conference_id);

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'avt_conference/participants-management';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 Participants Management</h1>
          <p>' . htmlspecialchars($conference_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];

    // Back button and actions
    $build['actions_bar'] = [
      '#markup' => Markup::create('<div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <a href="/conference-admin/conference/' . $conference_id . '" class="btn btn-outline-secondary">← Back to Conference</a>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-info" id="bulk-email-btn" disabled>📧 Send Bulk Email</button>
          <a href="/conference-admin/conference/' . $conference_id . '/participants/export" class="btn btn-success">📥 Export CSV</a>
        </div>
      </div>'),
    ];

    // Statistics cards
    $build['stats'] = [
      '#markup' => '<div class="row g-3 mb-4">
        <div class="col-md-2">
          <div class="card border-0 shadow-sm h-100 bg-primary text-white">
            <div class="card-body text-center py-3">
              <h3 class="mb-0">' . $counts['total'] . '</h3>
              <small>Total Participants</small>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card border-0 shadow-sm h-100 bg-info text-white">
            <div class="card-body text-center py-3">
              <h3 class="mb-0">' . $counts['with_abstract'] . '</h3>
              <small>With Abstract</small>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card border-0 shadow-sm h-100 bg-success text-white">
            <div class="card-body text-center py-3">
              <h3 class="mb-0">' . $counts['payment_approved'] . '</h3>
              <small>Payment Verified</small>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card border-0 shadow-sm h-100 bg-warning text-dark">
            <div class="card-body text-center py-3">
              <h3 class="mb-0">' . $counts['payment_pending'] . '</h3>
              <small>Payment Pending</small>
            </div>
          </div>
        </div>
        <div class="col-md-2">
          <div class="card border-0 shadow-sm h-100 bg-secondary text-white">
            <div class="card-body text-center py-3">
              <h3 class="mb-0">' . $counts['certificate_uploaded'] . '</h3>
              <small>Certificates</small>
            </div>
          </div>
        </div>
      </div>',
    ];

    // Filter tabs
    $filter_tabs = [
      'all' => ['label' => 'All', 'count' => $counts['total']],
      'has_abstract' => ['label' => 'Has Abstract', 'count' => $counts['with_abstract']],
      'paid' => ['label' => 'Paid', 'count' => $counts['payment_approved']],
      'unpaid' => ['label' => 'Unpaid', 'count' => $counts['payment_pending'] + $counts['payment_none']],
      'has_certificate' => ['label' => 'Has Certificate', 'count' => $counts['certificate_uploaded']],
      'no_certificate' => ['label' => 'No Certificate', 'count' => $counts['certificate_pending']],
    ];

    $tabs_html = '<ul class="nav nav-pills mb-3" id="filter-tabs">';
    foreach ($filter_tabs as $key => $tab) {
      $is_active = ($filter === $key);
      $active_class = $is_active ? ' active bg-primary' : ' bg-light text-dark';
      $badge_class = $is_active ? 'bg-white text-primary' : 'bg-secondary';
      $tabs_html .= '<li class="nav-item me-2">
        <a class="nav-link' . $active_class . '" href="?filter=' . $key . ($search ? '&search=' . urlencode($search) : '') . '" style="border-radius: 20px;">
          ' . $tab['label'] . ' <span class="badge ' . $badge_class . '">' . $tab['count'] . '</span>
        </a>
      </li>';
    }
    $tabs_html .= '</ul>';

    // Filter tabs card
    $search_html = '<div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        ' . $tabs_html . '
      </div>
    </div>';

    $build['filters'] = [
      '#markup' => $search_html,
    ];

    // Participants table
    $table_html = '<div class="card border-0 shadow-sm">
      <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">📋 Participants List</h5>
        <div class="form-check form-check-inline mb-0">
          <input type="checkbox" id="select-all" class="form-check-input bg-white border-white" style="cursor: pointer;">
          <label for="select-all" class="form-check-label text-white" style="cursor: pointer;">Select All</label>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0" id="participants-table">
            <thead class="table-light">
              <tr>
                <th width="40"><input type="checkbox" class="select-all-checkbox form-check-input"></th>
                <th>Participant</th>
                <th>Registration</th>
                <th>Abstract</th>
                <th>Payment</th>
                <th>Certificate</th>
                <th width="120">Actions</th>
              </tr>
            </thead>
            <tbody>';

    if (empty($participants)) {
      $table_html .= '<tr><td colspan="7" class="text-center py-4 text-muted">No participants found</td></tr>';
    } else {
      foreach ($participants as $p) {
        $table_html .= $this->buildParticipantRow($p, $conference_id);
      }
    }

    $table_html .= '</tbody></table></div></div></div>';

    $build['table'] = [
      '#markup' => Markup::create($table_html),
    ];

    // Hidden form for bulk actions
    $build['bulk_form'] = [
      '#markup' => '<form id="bulk-action-form" method="post" action="/conference-admin/conference/' . $conference_id . '/participants/bulk-email">
        <input type="hidden" name="selected_users" id="selected-users-input" value="">
        <input type="hidden" name="conference_id" value="' . $conference_id . '">
      </form>',
    ];

    // Add inline JavaScript for interactions
    $build['#attached']['drupalSettings']['avt_conference']['conference_id'] = $conference_id;

    return $build;
  }

  /**
   * Build a single participant table row.
   */
  protected function buildParticipantRow($participant, $conference_id) {
    $uid = $participant['uid'];
    
    // Abstract status badge
    if ($participant['abstract']['has_abstract']) {
      $status = $participant['abstract']['status'];
      $abstract_badge = match($status) {
        'approved' => '<span class="badge bg-success">✅ Approved</span>',
        'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
        'revision_requested' => '<span class="badge bg-warning text-dark">🔄 Revision</span>',
        default => '<span class="badge bg-info">⏳ Pending</span>',
      };
      $abstract_title = $participant['abstract']['title'] ? '<br><small class="text-muted">' . htmlspecialchars(substr($participant['abstract']['title'], 0, 30)) . '...</small>' : '';
    } else {
      $abstract_badge = '<span class="badge bg-secondary">—</span>';
      $abstract_title = '';
    }

    // Payment status badge
    if ($participant['payment']['has_payment']) {
      $status = $participant['payment']['status'];
      $payment_badge = match($status) {
        'approved' => '<span class="badge bg-success">✅ Paid</span>',
        'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
        default => '<span class="badge bg-warning text-dark">⏳ Pending</span>',
      };
      $amount = $participant['payment']['amount'] > 0 ? '<br><small class="text-muted">₹' . number_format($participant['payment']['amount'], 2) . '</small>' : '';
    } else {
      $payment_badge = '<span class="badge bg-secondary">—</span>';
      $amount = '';
    }

    // Certificate status
    if ($participant['certificate']['has_certificate']) {
      $cert_fid = $participant['certificate']['certificate_fid'];
      $file = File::load($cert_fid);
      $file_url = $file ? \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri()) : '#';
      $certificate_html = '<a href="' . $file_url . '" target="_blank" class="btn btn-sm btn-outline-success">📄 View</a>
        <button type="button" class="btn btn-sm btn-outline-primary upload-cert-btn" data-uid="' . $uid . '" data-bs-toggle="modal" data-bs-target="#uploadCertModal">🔄</button>';
    } else {
      $certificate_html = '<button type="button" class="btn btn-sm btn-primary upload-cert-btn" data-uid="' . $uid . '" data-bs-toggle="modal" data-bs-target="#uploadCertModal">➕ Upload</button>';
    }

    // Registration date
    $reg_date = date('M j, Y', $participant['registration_date']);

    // Actions
    $actions_html = '<div class="btn-group btn-group-sm">
      <a href="/conference-admin/conference/' . $conference_id . '/participants/' . $uid . '/profile" class="btn btn-dark btn-outline-primary" title="View Profile">👁️</a>
      <button type="button" class="btn btn-secondary btn-outline-info single-email-btn" data-uid="' . $uid . '" data-email="' . htmlspecialchars($participant['email']) . '" title="Send Email">📧</button>
    </div>';

    return '<tr data-uid="' . $uid . '">
      <td><input type="checkbox" class="participant-checkbox form-check-input" value="' . $uid . '"></td>
      <td>
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px; font-weight: 600;">' . strtoupper(substr($participant['name'], 0, 1)) . '</div>
          <div>
            <strong>' . htmlspecialchars($participant['name']) . '</strong><br>
            <small class="text-muted">' . htmlspecialchars($participant['email']) . '</small>
          </div>
        </div>
      </td>
      <td><small>' . $reg_date . '</small></td>
      <td>' . $abstract_badge . $abstract_title . '</td>
      <td>' . $payment_badge . $amount . '</td>
      <td>' . $certificate_html . '</td>
      <td>' . $actions_html . '</td>
    </tr>';
  }

  /**
   * View participant profile.
   */
  public function participantProfile($node, $user) {
    $conference = Node::load($node);
    $participant_user = User::load($user);
    
    if (!$conference || !$participant_user) {
      throw new NotFoundHttpException();
    }

    $conference_id = $conference->id();
    $uid = $participant_user->id();

    // Get participant data
    $participants = ParticipantHelper::getParticipants($conference_id, ['search' => $participant_user->getEmail()]);
    $participant = !empty($participants) ? $participants[0] : NULL;

    if (!$participant) {
      throw new NotFoundHttpException('Participant not found in this conference.');
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👤 ' . htmlspecialchars($participant['name']) . '</h1>
          <p>' . htmlspecialchars($participant['email']) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Participant Profile</span>
        </div>
      </div>',
    ];

    // Back button
    $build['back'] = [
      '#markup' => '<div class="mb-4">
        <a href="/conference-admin/conference/' . $conference_id . '/participants" class="btn btn-outline-secondary">← Back to Participants</a>
      </div>',
    ];

    // Profile content
    $profile_html = '<div class="row">';
    
    // Left column - Basic info & Certificate
    $profile_html .= '<div class="col-md-4">';
    
    // Basic Information card
    $profile_html .= '<div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">📋 Basic Information</h5>
        </div>
        <div class="card-body text-center">
          <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem; font-weight: 600;">' . strtoupper(substr($participant['name'], 0, 1)) . '</div>
          <h4>' . htmlspecialchars($participant['name']) . '</h4>
          <p class="text-muted">' . htmlspecialchars($participant['email']) . '</p>
          <hr>
          <p><strong>Registered:</strong> ' . date('F j, Y', $participant['registration_date']) . '</p>
          <p><strong>Submissions:</strong> ' . $participant['submission_count'] . '</p>
        </div>
      </div>';

    // Certificate card (First priority)
    $profile_html .= '<div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-warning text-dark">
        <h5 class="mb-0">🎓 Certificate</h5>
      </div>
      <div class="card-body">';
    
    if ($participant['certificate']['has_certificate']) {
      $file = File::load($participant['certificate']['certificate_fid']);
      $file_url = $file ? \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri()) : '#';
      $profile_html .= '<p><span class="badge bg-success fs-6">✅ Uploaded</span></p>';
      $profile_html .= '<p><strong>Uploaded:</strong> ' . date('F j, Y', $participant['certificate']['uploaded_date']) . '</p>';
      $profile_html .= '<a href="' . $file_url . '" target="_blank" class="btn btn-outline-success me-2 mb-2">📄 Download</a>';
    } else {
      $profile_html .= '<p><span class="badge bg-danger fs-6">❌ Not Uploaded</span></p>';
    }
    
    $profile_html .= '<a href="/conference-admin/conference/' . $conference_id . '/participants/' . $uid . '/certificate" class="btn btn-primary">📤 Upload Certificate</a>';
    $profile_html .= '</div></div>';
    
    $profile_html .= '</div>'; // End left column

    // Right column - All Submissions placeholder
    $profile_html .= '<div class="col-md-8" id="submissions-column">';

    $build['profile'] = [
      '#markup' => Markup::create($profile_html),
    ];

    // Get all submissions for this user in this conference
    $submissions = $participant['submissions'] ?? [];
    
    if (!empty($submissions)) {
      $view_builder = \Drupal::entityTypeManager()->getViewBuilder('webform_submission');
      
      foreach ($submissions as $sub) {
        $submission = WebformSubmission::load($sub->sid);
        if (!$submission) continue;
        
        $webform = $submission->getWebform();
        
        // Skip if webform is not linked to this conference
        $conf_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        if ($conf_id != $conference_id) {
          continue;
        }
        
        $webform_title = $webform->label();
        
        // Determine submission type and get status
        $is_abstract = $webform->getThirdPartySetting('avt_conference', 'is_abstract_form');
        $is_payment = $webform->getThirdPartySetting('avt_conference', 'is_payment_form');
        
        // Card header color based on type
        $header_class = 'bg-secondary';
        $type_icon = '📋';
        $admin_actions = '';
        $status_badge = '';
        
        if ($is_abstract) {
          $header_class = 'bg-info';
          $type_icon = '📝';
          // Get abstract decision status
          $decision = \Drupal::database()->select('avt_conference_abstract_decisions', 'ad')
            ->fields('ad', ['decision'])
            ->condition('submission_id', $sub->sid)
            ->execute()
            ->fetchField();
          
          $status_badge = match($decision) {
            'approved' => '<span class="badge bg-success">✅ Approved</span>',
            'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
            'revision_requested' => '<span class="badge bg-warning text-dark">🔄 Revision Requested</span>',
            default => '<span class="badge bg-warning text-dark">⏳ Pending</span>',
          };
          
          $admin_actions = '<a href="/conference-admin/abstract/' . $sub->sid . '/decision" class="btn btn-sm btn-primary">⚖️ Review Abstract</a>';
        } elseif ($is_payment) {
          $header_class = 'bg-success';
          $type_icon = '💳';
          // Get payment status
          $payment = PaymentHelper::getPaymentBySubmission($sub->sid);
          
          if ($payment) {
            $status_badge = match($payment->status) {
              'approved' => '<span class="badge bg-success">✅ Verified</span>',
              'rejected' => '<span class="badge bg-danger">❌ Rejected</span>',
              default => '<span class="badge bg-warning text-dark">⏳ Pending</span>',
            };
          } else {
            $status_badge = '<span class="badge bg-secondary">No Record</span>';
          }
          
          $admin_actions = '<a href="/conference-admin/conference/' . $conference_id . '/payments/' . $sub->sid . '" class="btn btn-sm btn-success">💳 Verify Payment</a>';
        } else {
          // Regular submission
          $status_badge = '<span class="badge bg-info">📋 Submitted</span>';
          $admin_actions = '<a href="/conference-admin/webforms/' . $webform->id() . '/submission/' . $sub->sid . '" class="btn btn-sm btn-secondary">👁️ View</a>';
        }
        
        // Build submission card with Drupal's native webform submission view
        $build['submission_' . $sub->sid] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4']],
          'header' => [
            '#markup' => '<div class="card-header ' . $header_class . ' text-white d-flex justify-content-between align-items-center">
              <h5 class="mb-0">' . $type_icon . ' ' . htmlspecialchars($webform_title) . '</h5>
              ' . $status_badge . '
            </div>',
          ],
          'body' => [
            '#type' => 'container',
            '#attributes' => ['class' => ['card-body']],
            'submission_view' => $view_builder->view($submission, 'html'),
            'footer' => [
              '#markup' => '<hr><div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">Submitted: ' . date('F j, Y g:i a', $submission->getCreatedTime()) . '</small>
                <div>' . $admin_actions . '</div>
              </div>',
            ],
          ],
        ];
      }
    }
    
    // Close the right column and row
    $build['profile_close'] = [
      '#markup' => '</div></div>', // Close col-md-8 and row
    ];

    return $build;
  }

  /**
   * Export participants to CSV.
   */
  public function exportCsv($node) {
    $conference = Node::load($node);
    if (!$conference) {
      throw new NotFoundHttpException();
    }

    $participants = ParticipantHelper::getParticipants($conference->id());

    $filename = 'participants_' . $conference->id() . '_' . date('Y-m-d') . '.csv';
    
    $headers = [
      'Content-Type' => 'text/csv',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
    ];

    $callback = function() use ($participants) {
      $file = fopen('php://output', 'w');
      
      // Header row
      fputcsv($file, [
        'Name',
        'Email',
        'Registration Date',
        'Abstract Status',
        'Abstract Title',
        'Payment Status',
        'Payment Amount',
        'Certificate Status',
      ]);
      
      // Data rows
      foreach ($participants as $p) {
        fputcsv($file, [
          $p['name'],
          $p['email'],
          date('Y-m-d', $p['registration_date']),
          $p['abstract']['has_abstract'] ? $p['abstract']['status'] : 'None',
          $p['abstract']['title'] ?? '',
          $p['payment']['has_payment'] ? $p['payment']['status'] : 'None',
          $p['payment']['amount'] ?? 0,
          $p['certificate']['has_certificate'] ? 'Uploaded' : 'Not Uploaded',
        ]);
      }
      
      fclose($file);
    };

    return new \Symfony\Component\HttpFoundation\StreamedResponse($callback, 200, $headers);
  }

  /**
   * AJAX endpoint to upload certificate.
   */
  public function uploadCertificateAjax(Request $request, $node, $user) {
    $conference = Node::load($node);
    $participant_user = User::load($user);
    
    if (!$conference || !$participant_user) {
      return new JsonResponse(['success' => FALSE, 'message' => 'Invalid request'], 400);
    }

    $fid = $request->request->get('fid');
    if (!$fid) {
      return new JsonResponse(['success' => FALSE, 'message' => 'No file provided'], 400);
    }

    // Make file permanent
    $file = File::load($fid);
    if ($file) {
      $file->setPermanent();
      $file->save();
    }

    $cert_id = ParticipantHelper::uploadCertificate(
      $participant_user->id(),
      $conference->id(),
      $fid,
      \Drupal::currentUser()->id()
    );

    if ($cert_id) {
      // Add file usage
      \Drupal::service('file.usage')->add($file, 'avt_conference', 'certificate', $cert_id);
      
      return new JsonResponse([
        'success' => TRUE,
        'message' => 'Certificate uploaded successfully',
        'certificate_id' => $cert_id,
      ]);
    }

    return new JsonResponse(['success' => FALSE, 'message' => 'Failed to save certificate'], 500);
  }
}
