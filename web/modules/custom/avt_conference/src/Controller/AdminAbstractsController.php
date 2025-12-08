<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\AbstractStatusService;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

/**
 * Controller for admin abstract management dashboard.
 */
class AdminAbstractsController extends ControllerBase {

  /**
   * The abstract status service.
   *
   * @var \Drupal\avt_conference\Service\AbstractStatusService
   */
  protected $abstractStatus;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs an AdminAbstractsController.
   */
  public function __construct(AbstractStatusService $abstract_status, EntityTypeManagerInterface $entity_type_manager) {
    $this->abstractStatus = $abstract_status;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.abstract_status'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * Admin dashboard for managing all abstracts in a conference.
   */
  public function abstractsList(NodeInterface $node, Request $request) {
    // Node is automatically loaded by route parameter
    if (!$node || $node->bundle() !== 'conference') {
      $this->messenger()->addError($this->t('Conference not found.'));
      return ['#markup' => ''];
    }

    $conference_id = $node->id();

    // Get filter from query string
    $status_filter = $request->query->get('status', 'all');

    // Get all submissions for this conference
    $submissions = $this->abstractStatus->getSubmissionsByConference(
      $conference_id,
      $status_filter === 'all' ? NULL : $status_filter
    );

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/admin_dashboard';
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📄 Abstract Management</h1>
          <p>' . htmlspecialchars($node->getTitle()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    $back_url = Url::fromRoute('avt_conference.conference_admin_dashboard', ['node' => $conference_id])->toString();
    $build['back_button'] = [
      '#markup' => '<div class="dashboard-section mb-3">
        <a href="' . $back_url . '" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> ← Back to Conference Dashboard
        </a>
      </div>',
      '#weight' => -99,
    ];

    // Filter tabs
    $build['filters'] = [
      '#markup' => $this->renderFilterTabs($conference_id, $status_filter, $submissions),
    ];

    // Statistics cards
    $build['stats'] = [
      '#markup' => $this->renderStatistics($submissions),
    ];

    // Abstracts table
    if (empty($submissions)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info text-center mt-4">
          <i class="bi bi-info-circle"></i> No abstract submissions found.
        </div>',
      ];
    }
    else {
      $build['table'] = [
        '#markup' => $this->renderAbstractsTable($submissions),
      ];
    }

    return $build;
  }

  /**
   * Render filter tabs.
   */
  protected function renderFilterTabs($conference_id, $current_filter, $all_submissions) {
    // Count by status
    $counts = [
      'all' => count($all_submissions),
      'pending' => 0,
      'under_review' => 0,
      'reviewed' => 0,
      'accepted' => 0,
      'rejected' => 0,
      'revision_required' => 0,
      'major_revision_required' => 0,
    ];

    foreach ($all_submissions as $submission) {
      if (isset($counts[$submission->status])) {
        $counts[$submission->status]++;
      }
    }

    $tabs = '<ul class="nav nav-tabs mb-4">';

    $filters = [
      'all' => 'All',
      'pending' => 'Pending',
      'under_review' => 'Under Review',
      'reviewed' => 'Reviewed',
      'accepted' => 'Accepted',
      'rejected' => 'Rejected',
      'revision_required' => 'Needs Revision',
    ];

    foreach ($filters as $key => $label) {
      $active = $current_filter === $key ? ' active' : '';
      $count = $counts[$key] + ($key === 'revision_required' ? $counts['major_revision_required'] : 0);
      $url = Url::fromRoute('avt_conference.admin_abstracts', ['node' => $conference_id], ['query' => ['status' => $key]])->toString();
      $tabs .= '<li class="nav-item">
        <a class="nav-link' . $active . '" href="' . $url . '">
          ' . $label . ' <span class="badge bg-secondary">' . $count . '</span>
        </a>
      </li>';
    }

    $tabs .= '</ul>';
    return $tabs;
  }

  /**
   * Render statistics cards.
   */
  protected function renderStatistics($submissions) {
    $stats = [
      'total' => count($submissions),
      'pending' => 0,
      'under_review' => 0,
      'reviewed' => 0,
      'accepted' => 0,
      'rejected' => 0,
      'revision_required' => 0,
    ];

    foreach ($submissions as $submission) {
      if ($submission->status === 'pending') {
        $stats['pending']++;
      }
      elseif ($submission->status === 'under_review') {
        $stats['under_review']++;
      }
      elseif ($submission->status === 'reviewed') {
        $stats['reviewed']++;
      }
      elseif ($submission->status === 'accepted') {
        $stats['accepted']++;
      }
      elseif ($submission->status === 'rejected') {
        $stats['rejected']++;
      }
      elseif (in_array($submission->status, ['revision_required', 'major_revision_required'])) {
        $stats['revision_required']++;
      }
    }

    $html = '<div class="row mb-4">';

    $cards = [
      ['label' => 'Total Submissions', 'count' => $stats['total'], 'icon' => '📊', 'bg' => 'primary'],
      ['label' => 'Pending', 'count' => $stats['pending'], 'icon' => '⏳', 'bg' => 'warning'],
      ['label' => 'Under Review', 'count' => $stats['under_review'], 'icon' => '🔍', 'bg' => 'info'],
      ['label' => 'Reviewed', 'count' => $stats['reviewed'], 'icon' => '✅', 'bg' => 'success'],
      ['label' => 'Needs Decision', 'count' => $stats['reviewed'], 'icon' => '⚖️', 'bg' => 'danger'],
      ['label' => 'Accepted', 'count' => $stats['accepted'], 'icon' => '🎉', 'bg' => 'success'],
    ];

    foreach ($cards as $card) {
      $html .= '
        <div class="col-md-2">
          <div class="card text-white bg-' . $card['bg'] . ' mb-3">
            <div class="card-body text-center">
              <h1>' . $card['icon'] . '</h1>
              <h2 class="display-4">' . $card['count'] . '</h2>
              <p class="card-text">' . $card['label'] . '</p>
            </div>
          </div>
        </div>
      ';
    }

    $html .= '</div>';
    return $html;
  }

  /**
   * Render abstracts table.
   */
  protected function renderAbstractsTable($submissions) {
    $html = '<div class="table-responsive">';
    $html .= '<table class="table table-striped table-hover">';
    $html .= '<thead class="table-dark">';
    $html .= '<tr>';
    $html .= '<th>ID</th>';
    $html .= '<th>Title</th>';
    $html .= '<th>Author</th>';
    $html .= '<th>Version</th>';
    $html .= '<th>Status</th>';
    $html .= '<th>Review Progress</th>';
    $html .= '<th>Avg Rating</th>';
    $html .= '<th>Submitted</th>';
    $html .= '<th>Actions</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';

    foreach ($submissions as $submission) {
      // Load author
      $author = $this->entityTypeManager->getStorage('user')->load($submission->author_uid);
      $author_name = $author ? $author->getDisplayName() : 'Unknown';

      // Review progress
      $review_progress = $submission->reviews_completed . '/' . $submission->total_reviewers_assigned;
      $progress_class = $submission->reviews_completed == $submission->total_reviewers_assigned && $submission->total_reviewers_assigned > 0 ? 'text-success' : 'text-warning';

      // Average rating
      $avg_rating = !empty($submission->average_rating) ? number_format($submission->average_rating, 1) . '/5' : 'N/A';

      // Actions
      $actions = '';

      // Assign/Manage reviewers - ALWAYS show this button
      $assign_url = Url::fromRoute('avt_conference.assign_reviewer', [
        'submission_id' => $submission->webform_submission_id,
        'conference_id' => $submission->conference_id,
      ])->toString();
      $assign_button_text = $submission->total_reviewers_assigned > 0 ? '👥 Manage' : '👤 Assign';
      $actions .= '<a href="' . $assign_url . '" class="btn btn-sm btn-primary me-1" title="Assign/Manage Reviewers">
        ' . $assign_button_text . '
      </a>';

      // View Reviews (if any reviews exist)
      if ($submission->total_reviewers_assigned > 0) {
        $reviews_url = Url::fromRoute('avt_conference.abstract_versions', [
          'submission_id' => $submission->webform_submission_id,
        ])->toString();
        $actions .= '<a href="' . $reviews_url . '" class="btn btn-sm btn-outline-success me-1" title="View Reviews">
          📝 Reviews
        </a>';
      }

      // Make decision (if reviewed or has completed reviews)
      if ($submission->status === 'reviewed' || ($submission->reviews_completed > 0 && $submission->reviews_completed == $submission->total_reviewers_assigned)) {
        $decision_url = Url::fromRoute('avt_conference.admin_decision', [
          'abstract_id' => $submission->id,
        ])->toString();
        $actions .= '<a href="' . $decision_url . '" class="btn btn-sm btn-warning me-1" title="Make Decision">
          ⚖️ Decide
        </a>';
      }

      // View versions
      $versions_url = Url::fromRoute('avt_conference.abstract_versions', [
        'submission_id' => $submission->webform_submission_id,
      ])->toString();
      $actions .= '<a href="' . $versions_url . '" class="btn btn-sm btn-outline-secondary me-1" title="View Versions">
        📋
      </a>';

      // View status timeline
      $timeline_url = Url::fromRoute('avt_conference.status_timeline', [
        'abstract_id' => $submission->id,
      ])->toString();
      $actions .= '<a href="' . $timeline_url . '" class="btn btn-sm btn-outline-info" title="View Timeline">
        ⏱️
      </a>';

      $html .= '<tr>';
      $html .= '<td>' . $submission->id . '</td>';
      $html .= '<td><strong>' . htmlspecialchars(substr($submission->abstract_title, 0, 50)) . '...</strong></td>';
      $html .= '<td>' . htmlspecialchars($author_name) . '</td>';
      $html .= '<td><span class="badge bg-info">v' . $submission->version_number . '</span></td>';
      $html .= '<td>' . $this->abstractStatus->getStatusBadge($submission->status) . '</td>';
      $html .= '<td class="' . $progress_class . '"><strong>' . $review_progress . '</strong></td>';
      $html .= '<td>' . $avg_rating . '</td>';
      $html .= '<td><small>' . date('M j, Y', $submission->submitted_at) . '</small></td>';
      $html .= '<td class="text-nowrap">' . $actions . '</td>';
      $html .= '</tr>';
    }

    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';

    return $html;
  }

}
