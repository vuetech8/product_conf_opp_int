<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\AbstractStatusService;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\Core\Render\Markup;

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

    // Get ALL submissions for this conference (unfiltered for statistics)
    $all_submissions = $this->abstractStatus->getSubmissionsByConference($conference_id, NULL);

    // Get filtered submissions for display
    $filtered_submissions = $status_filter === 'all' ? 
      $all_submissions : 
      $this->abstractStatus->getSubmissionsByConference($conference_id, $status_filter);

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/admin_dashboard';
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    $build['#attached']['library'][] = 'avt_conference/abstract-bulk-assign';

    // Container wrapper
    $build['container_open'] = [
      '#markup' => '<div class="container-fluid px-4 py-3">',
      '#weight' => -101,
    ];

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header mb-4">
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
      '#markup' => '<div class="mb-4">
        <a href="' . $back_url . '" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> ← Back to Conference Dashboard
        </a>
      </div>',
      '#weight' => -99,
    ];

    // Filter tabs (always use all submissions for accurate counts)
    $build['filters'] = [
      '#markup' => Markup::create($this->renderFilterTabs($conference_id, $status_filter, $all_submissions)),
    ];

    // Statistics cards (always use all submissions for accurate totals)
    $build['stats'] = [
      '#markup' => Markup::create('<div class="mb-4">' . $this->renderStatistics($all_submissions) . '</div>'),
    ];

    // Bulk assign button (only show when there are submissions)
    if (!empty($filtered_submissions)) {
      $build['bulk_actions'] = [
        '#markup' => Markup::create('<div class="mb-3">
          <button id="bulk-assign-btn" class="btn btn-primary" disabled>
            <i class="bi bi-people-fill"></i> Assign Reviewers to Selected
          </button>
          <span id="selected-count" class="ms-3 text-muted">0 selected</span>
        </div>'),
      ];
    }

    // Abstracts table (use filtered submissions)
    if (empty($filtered_submissions)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info text-center mt-4">
          <i class="bi bi-info-circle"></i> No abstract submissions found.
        </div>',
      ];
    }
    else {
      $build['table'] = [
        '#markup' => Markup::create($this->renderAbstractsTable($filtered_submissions, $conference_id)),
      ];
    }

    // Close container
    $build['container_close'] = [
      '#markup' => '</div>',
      '#weight' => 100,
    ];

    return $build;
  }

  /**
   * Render filter tabs.
   */
  protected function renderFilterTabs($conference_id, $current_filter, $all_submissions) {
    // Track unique authors per status
    $unique_authors = [
      'all' => [],
      'pending' => [],
      'under_review' => [],
      'reviewed' => [],
      'accepted' => [],
      'rejected' => [],
    ];

    foreach ($all_submissions as $submission) {
      // Add to all unique authors
      if (!in_array($submission->author_uid, $unique_authors['all'])) {
        $unique_authors['all'][] = $submission->author_uid;
      }

      // Add to specific status unique authors
      if (isset($unique_authors[$submission->status])) {
        if (!in_array($submission->author_uid, $unique_authors[$submission->status])) {
          $unique_authors[$submission->status][] = $submission->author_uid;
        }
      }
    }

    // Convert to counts
    $counts = [
      'all' => count($unique_authors['all']),
      'pending' => count($unique_authors['pending']),
      'under_review' => count($unique_authors['under_review']),
      'reviewed' => count($unique_authors['reviewed']),
      'accepted' => count($unique_authors['accepted']),
      'rejected' => count($unique_authors['rejected']),
    ];

    $tabs = '<ul class="nav nav-tabs mb-4">';

    $filters = [
      'all' => 'All',
      'pending' => 'Pending Reviewer Assignment',
      'under_review' => 'Under Review',
      'reviewed' => 'Reviewed',
      'accepted' => 'Accepted',
      'rejected' => 'Rejected',
    ];

    foreach ($filters as $key => $label) {
      $active = $current_filter === $key ? ' active' : '';
      $count = $counts[$key];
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
    // Track unique authors per status
    $unique_authors = [
      'total' => [],
      'pending' => [],
      'under_review' => [],
      'reviewed' => [],
      'accepted' => [],
      'rejected' => [],
    ];

    foreach ($submissions as $submission) {
      // Add to total unique authors
      if (!in_array($submission->author_uid, $unique_authors['total'])) {
        $unique_authors['total'][] = $submission->author_uid;
      }

      // Add to specific status unique authors
      if ($submission->status === 'pending') {
        if (!in_array($submission->author_uid, $unique_authors['pending'])) {
          $unique_authors['pending'][] = $submission->author_uid;
        }
      }
      elseif ($submission->status === 'under_review') {
        if (!in_array($submission->author_uid, $unique_authors['under_review'])) {
          $unique_authors['under_review'][] = $submission->author_uid;
        }
      }
      elseif ($submission->status === 'reviewed') {
        if (!in_array($submission->author_uid, $unique_authors['reviewed'])) {
          $unique_authors['reviewed'][] = $submission->author_uid;
        }
      }
      elseif ($submission->status === 'accepted') {
        if (!in_array($submission->author_uid, $unique_authors['accepted'])) {
          $unique_authors['accepted'][] = $submission->author_uid;
        }
      }
      elseif ($submission->status === 'rejected') {
        if (!in_array($submission->author_uid, $unique_authors['rejected'])) {
          $unique_authors['rejected'][] = $submission->author_uid;
        }
      }
    }

    // Convert to counts
    $stats = [
      'total' => count($unique_authors['total']),
      'pending' => count($unique_authors['pending']),
      'under_review' => count($unique_authors['under_review']),
      'reviewed' => count($unique_authors['reviewed']),
      'accepted' => count($unique_authors['accepted']),
      'rejected' => count($unique_authors['rejected']),
    ];

    $html = '<div class="row mb-4">';

    $cards = [
      ['label' => 'Total Submissions', 'count' => $stats['total'], 'icon' => '📊', 'bg' => 'dark'],
      ['label' => 'Pending', 'count' => $stats['pending'], 'icon' => '⏳', 'bg' => 'secondary'],
      ['label' => 'Under Review', 'count' => $stats['under_review'], 'icon' => '🔍', 'bg' => 'secondary'],
      ['label' => 'Reviewed', 'count' => $stats['reviewed'], 'icon' => '✅', 'bg' => 'success'],
      ['label' => 'Needs Decision', 'count' => $stats['reviewed'], 'icon' => '⚖️', 'bg' => 'warning'],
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
  protected function renderAbstractsTable($submissions, $conference_id) {
    $html = '<div class="table-responsive">';
    $html .= '<table class="table table-striped table-hover" id="abstracts-table">';
    $html .= '<thead class="table-dark">';
    $html .= '<tr>';
    $html .= '<th><input type="checkbox" id="select-all-abstracts" title="Select All"></th>';
    $html .= '<th>Abstract No</th>';
    $html .= '<th>Title</th>';
    $html .= '<th>Presenter</th>';
    $html .= '<th>Status</th>';
    $html .= '<th>Reviewer Decision</th>';
    $html .= '<th>Avg Marks</th>';
    $html .= '<th>Submitted</th>';
    $html .= '<th>Actions</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';

    foreach ($submissions as $submission) {
      // Load author (presenter)
      $author = $this->entityTypeManager->getStorage('user')->load($submission->author_uid);
      $author_name = $author ? $author->getDisplayName() : 'Unknown';

      // Get reviewer decisions summary
      $reviewer_decision = $this->getReviewerDecisionSummary($submission->webform_submission_id);

      // Average marks (using new 1-10 scale)
      $avg_marks = $this->getAverageMarks($submission->webform_submission_id);

      // Actions
      $actions = '';

      // Check abstract status for button styling
      $is_accepted = ($submission->status === 'accepted' || $submission->admin_decision === 'accept');
      $is_rejected = ($submission->status === 'rejected' || $submission->admin_decision === 'reject');

      // Single View button - color based on status
      $view_url = Url::fromRoute('avt_conference.assign_reviewer', [
        'submission_id' => $submission->webform_submission_id,
        'conference_id' => $submission->conference_id,
      ])->toString();
      
      if ($is_accepted) {
        // Green for accepted
        $actions .= '<a href="' . $view_url . '" class="btn btn-sm btn-success me-1" title="View Details">
          👁️ View
        </a>';
      } elseif ($is_rejected) {
        // Red for rejected
        $actions .= '<a href="' . $view_url . '" class="btn btn-sm btn-danger me-1" title="View Details">
          👁️ View
        </a>';
      } else {
        // Blue (default) for pending/under review - Decision button
        $actions .= '<a href="' . $view_url . '" class="btn btn-sm btn-primary me-1" title="Make Decision">
          ⚖️ Decision
        </a>';
      }

      $html .= '<tr>';
      $html .= '<td><input type="checkbox" class="abstract-checkbox" data-abstract-id="' . $submission->id . '" data-submission-id="' . $submission->webform_submission_id . '" data-conference-id="' . $conference_id . '"></td>';
      $html .= '<td><strong>' . ($submission->abstract_number ? htmlspecialchars($submission->abstract_number) : '#' . $submission->id) . '</strong></td>';
      $html .= '<td><strong>' . htmlspecialchars(substr($submission->abstract_title, 0, 50)) . (strlen($submission->abstract_title) > 50 ? '...' : '') . '</strong></td>';
      $html .= '<td>' . htmlspecialchars($author_name) . '</td>';
      $html .= '<td>' . $this->abstractStatus->getStatusBadge($submission->status) . '</td>';
      $html .= '<td>' . $reviewer_decision . '</td>';
      $html .= '<td>' . $avg_marks . '</td>';
      $html .= '<td><small>' . date('M j, Y', $submission->submitted_at) . '</small></td>';
      $html .= '<td class="text-nowrap">' . $actions . '</td>';
      $html .= '</tr>';
    }

    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';

    return $html;
  }

  /**
   * Get reviewer decision summary for an abstract.
   */
  protected function getReviewerDecisionSummary($submission_id) {
    $database = \Drupal::database();
    
    // Get all reviews for this submission
    $reviews = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['recommendation', 'status'])
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll();

    if (empty($reviews)) {
      return '<span class="badge bg-secondary">No Reviewers</span>';
    }

    $accept = 0;
    $reject = 0;
    $declined = 0;
    $pending = 0;

    foreach ($reviews as $review) {
      if ($review->status === 'completed') {
        if ($review->recommendation === 'accept') {
          $accept++;
        } elseif ($review->recommendation === 'reject') {
          $reject++;
        }
      } elseif ($review->status === 'declined') {
        $declined++;
      } else {
        $pending++;
      }
    }

    $total = count($reviews);
    $completed = $accept + $reject;
    
    $html = '';
    if ($accept > 0) {
      $html .= '<span class="badge bg-success me-1">✅ ' . $accept . '</span>';
    }
    if ($reject > 0) {
      $html .= '<span class="badge bg-danger me-1">❌ ' . $reject . '</span>';
    }
    if ($declined > 0) {
      $html .= '<span class="badge bg-warning text-dark me-1">⚠️ ' . $declined . '</span>';
    }
    if ($pending > 0) {
      $html .= '<span class="badge bg-info me-1">⏳ ' . $pending . '</span>';
    }

    if (empty($html)) {
      $html = '<span class="badge bg-secondary">Awaiting</span>';
    }

    return $html;
  }

  /**
   * Get average marks for an abstract (1-10 scale).
   */
  protected function getAverageMarks($submission_id) {
    $database = \Drupal::database();
    
    // Get all completed reviews with marks for this submission
    $result = $database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r', ['overall_marks'])
      ->condition('submission_id', $submission_id)
      ->condition('status', 'completed')
      ->isNotNull('overall_marks')
      ->execute()
      ->fetchAll();

    if (empty($result)) {
      return '<span class="text-muted">-</span>';
    }

    $total_marks = 0;
    $count = 0;

    foreach ($result as $review) {
      if ($review->overall_marks) {
        $total_marks += (float) $review->overall_marks;
        $count++;
      }
    }

    if ($count === 0) {
      return '<span class="text-muted">-</span>';
    }

    $avg = $total_marks / $count;
    
    // Color code based on average
    if ($avg >= 7) {
      $badge_class = 'bg-success';
    } elseif ($avg >= 5) {
      $badge_class = 'bg-warning text-dark';
    } else {
      $badge_class = 'bg-danger';
    }

    return '<span class="badge ' . $badge_class . '">' . number_format($avg, 1) . '/10</span>';
  }

  /**
   * Redirect old decision page to the new view page.
   *
   * The decision form is now integrated into the View Abstract page.
   */
  public function redirectToViewAbstract($abstract_id) {
    // Load the webform submission to get the conference ID
    $submission = $this->entityTypeManager
      ->getStorage('webform_submission')
      ->load($abstract_id);
    
    if ($submission) {
      $data = $submission->getData();
      $conference_id = $data['conference_id'] ?? NULL;
      
      if ($conference_id) {
        $this->messenger()->addStatus($this->t('The decision form has been moved to the View Abstract page.'));
        return $this->redirect('avt_conference.assign_reviewer_form', [
          'submission_id' => $abstract_id,
          'conference_id' => $conference_id,
        ]);
      }
    }
    
    // Fallback to admin dashboard if we can't determine the conference
    $this->messenger()->addWarning($this->t('Could not determine the conference for this abstract.'));
    return $this->redirect('avt_conference.admin_dashboard');
  }

}
