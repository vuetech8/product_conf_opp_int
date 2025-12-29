<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;
use Drupal\Component\Utility\Xss;
use Drupal\Core\Render\Markup;

/**
 * Controller for reviewer's abstract list (assigned abstracts).
 */
class ReviewerAbstractListController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a ReviewerAbstractListController.
   */
  public function __construct(Connection $database, EntityTypeManagerInterface $entity_type_manager) {
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * Display all abstracts assigned to the current reviewer.
   */
  public function myAbstracts() {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header reviewer-header">
        <div class="title-block">
          <h1>📝 My Assigned Abstracts</h1>
          <p>Review and evaluate abstracts assigned to you</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🔍</span>
          <span class="role-text">Reviewer Portal</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    $back_url = Url::fromRoute('avt_conference.reviewer_dashboard')->toString();
    $build['back_button'] = [
      '#markup' => '<div class="dashboard-section mb-3">
        <a href="' . $back_url . '" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> ← Back to Dashboard
        </a>
      </div>',
      '#weight' => -99,
    ];

    // Get assigned abstracts grouped by conference
    $conferences = $this->getAssignedAbstractsByConference($uid);

    if (empty($conferences)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info text-center mt-4">
          <h3>📭 No Assignments Yet</h3>
          <p>You have not been assigned any abstracts to review at this time.</p>
          <p>Check back later or contact the conference administrator if you believe this is an error.</p>
        </div>',
      ];
      return $build;
    }

    // Render each conference section
    $weight = 0;
    foreach ($conferences as $conference_id => $data) {
      $build['conference_' . $conference_id] = [
        '#markup' => Markup::create($this->renderConferenceSection($conference_id, $data)),
        '#weight' => $weight++,
      ];
    }

    return $build;
  }

  /**
   * Get abstracts assigned to reviewer, grouped by conference.
   */
  protected function getAssignedAbstractsByConference($uid) {
    // Query to get all assigned reviews
    // submission_id now references webform_submission directly (old table removed)
    $query = $this->database->select('avt_conference_abstract_reviews', 'r');
    $query->fields('r', ['id', 'submission_id', 'conference_id', 'status', 'assigned_at', 'reviewed_at', 'overall_rating']);
    $query->condition('r.reviewer_uid', $uid);
    $query->orderBy('r.assigned_at', 'DESC');

    $results = $query->execute()->fetchAll();

    if (empty($results)) {
      return [];
    }

    // Enrich results with webform submission data
    $enriched_results = [];
    foreach ($results as $row) {
      // Load webform submission to get abstract details
      $submission = $this->entityTypeManager->getStorage('webform_submission')->load($row->submission_id);
      if (!$submission) {
        continue;
      }
      
      $data = $submission->getData();
      $row->abstract_title = $data['title'] ?? ($data['abstract_title'] ?? 'Untitled');
      $row->author_uid = $submission->getOwnerId();
      $row->version_number = 1;
      $row->submitted_at = $submission->getCreatedTime();
      $row->webform_submission_id = $row->submission_id;
      
      $enriched_results[] = $row;
    }

    // Group by conference
    $conferences = [];
    foreach ($enriched_results as $row) {
      $conference_id = $row->conference_id;
      
      if (!isset($conferences[$conference_id])) {
        $conferences[$conference_id] = [
          'abstracts' => [],
          'stats' => [
            'total' => 0,
            'pending' => 0,
            'completed' => 0,
          ],
        ];
      }

      $conferences[$conference_id]['abstracts'][] = $row;
      $conferences[$conference_id]['stats']['total']++;
      
      if ($row->status === 'pending') {
        $conferences[$conference_id]['stats']['pending']++;
      } elseif ($row->status === 'completed') {
        $conferences[$conference_id]['stats']['completed']++;
      }
    }

    return $conferences;
  }

  /**
   * Render conference section with its abstracts.
   */
  protected function renderConferenceSection($conference_id, $data) {
    // Load conference node
    $conference = $this->entityTypeManager->getStorage('node')->load($conference_id);
    $conference_title = $conference ? $conference->getTitle() : 'Conference #' . $conference_id;

    $stats = $data['stats'];
    $abstracts = $data['abstracts'];

    $html = '<div class="dashboard-section conference-section mb-4">';
    $html .= '<h2>🎓 ' . htmlspecialchars($conference_title) . '</h2>';
    
    // Stats badges
    $html .= '<div class="mb-3">';
    $html .= '<span class="badge bg-primary me-2">Total: ' . $stats['total'] . '</span>';
    $html .= '<span class="badge bg-warning me-2">Pending: ' . $stats['pending'] . '</span>';
    $html .= '<span class="badge bg-success">Completed: ' . $stats['completed'] . '</span>';
    $html .= '</div>';

    // Abstracts table
    $html .= '<div class="table-responsive">';
    $html .= '<table class="table table-striped table-hover">';
    $html .= '<thead class="table-dark">';
    $html .= '<tr>';
    $html .= '<th>Title</th>';
    $html .= '<th>Author</th>';
    $html .= '<th>Assigned</th>';
    $html .= '<th>Status</th>';
    $html .= '<th>My Rating</th>';
    $html .= '<th>Quick Review</th>';
    $html .= '<th>Actions</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';

    foreach ($abstracts as $abstract) {
      // Load author
      $author = $this->entityTypeManager->getStorage('user')->load($abstract->author_uid);
      $author_name = $author ? $author->getDisplayName() : 'Unknown';

      // Format dates
      $assigned_date = date('M j, Y', $abstract->assigned_at);

      // Status badge
      $status_badge = $this->getStatusBadge($abstract->status);

      // Rating
      $rating = $abstract->overall_rating ? $abstract->overall_rating . '/5 ⭐' : 'Not rated';

      // Review button/link
      $review_url = Url::fromRoute('avt_conference.abstract_review', [
        'abstract_id' => $abstract->submission_id,
      ])->toString();

      // Load webform submission to get abstract data (submission_id is now the webform_submission_id)
      $webform_submission = $this->entityTypeManager->getStorage('webform_submission')->load($abstract->submission_id);
      $submission_data = $webform_submission ? $webform_submission->getData() : [];
      $full_abstract_text = $submission_data['abstract'] ?? 'Abstract text not available.';
      $authors = $submission_data['authors'] ?? 'Not specified';
      $affiliation = $submission_data['affiliation'] ?? 'Not specified';
      $keywords = $submission_data['keywords'] ?? 'Not specified';

      // Quick Review buttons (only show if pending)
      $quick_review_html = '';
      if ($abstract->status === 'pending') {
        $quick_review_html = '
          <button type="button" class="btn btn-sm btn-success quick-review-btn" 
                  data-review-id="' . $abstract->id . '" 
                  data-recommendation="accept" 
                  data-abstract-title="' . htmlspecialchars($abstract->abstract_title) . '"
                  onclick="submitQuickReview(this)" 
                  title="Quick Accept">
            ✅ Accept
          </button>
          <button type="button" class="btn btn-sm btn-danger quick-review-btn ms-1" 
                  data-review-id="' . $abstract->id . '" 
                  data-recommendation="reject" 
                  data-abstract-title="' . htmlspecialchars($abstract->abstract_title) . '"
                  onclick="submitQuickReview(this)" 
                  title="Quick Reject">
            ❌ Reject
          </button>';
      } else {
        $quick_review_html = '<span class="text-muted small">Completed</span>';
      }

      // Action buttons
      $action_buttons = '<button type="button" class="btn btn-sm btn-info me-1 view-abstract-btn" data-bs-toggle="modal" data-bs-target="#abstractModal_' . $abstract->id . '"><i class="bi bi-eye"></i> View</button>';
      
      if ($abstract->status === 'completed') {
        $action_buttons .= '<a href="' . $review_url . '" class="btn btn-sm btn-outline-success"><i class="bi bi-file-text"></i> View Review</a>';
      } else {
        $action_buttons .= '<a href="' . $review_url . '" class="btn btn-sm btn-primary"><i class="bi bi-pencil-square"></i> Detailed Review</a>';
      }

      $html .= '<tr>';
      $html .= '<td><strong>' . htmlspecialchars(substr($abstract->abstract_title, 0, 60)) . '...</strong></td>';
      $html .= '<td>' . htmlspecialchars($author_name) . '</td>';
      $html .= '<td><small>' . $assigned_date . '</small></td>';
      $html .= '<td>' . $status_badge . '</td>';
      $html .= '<td>' . $rating . '</td>';
      $html .= '<td>' . $quick_review_html . '</td>';
      $html .= '<td>' . $action_buttons . '</td>';
      $html .= '</tr>';

      // Abstract View Modal
      $html .= '
      <div class="modal fade" id="abstractModal_' . $abstract->id . '" tabindex="-1" aria-labelledby="abstractModalLabel_' . $abstract->id . '" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
          <div class="modal-content">
            <div class="modal-header bg-primary text-white">
              <div class="w-100">
                <h5 class="modal-title" id="abstractModalLabel_' . $abstract->id . '">📋 Abstract Details</h5>
              </div>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="mb-4">
                <h4 class="text-primary">' . htmlspecialchars($abstract->abstract_title) . '</h4>
              </div>
              
              <div class="mb-3">
                <h6 class="text-muted mb-2">Authors</h6>
                <p>' . nl2br(htmlspecialchars($authors)) . '</p>
              </div>
              
              <div class="mb-3">
                <h6 class="text-muted mb-2">Affiliation</h6>
                <p>' . htmlspecialchars($affiliation) . '</p>
              </div>
              
              <div class="mb-3">
                <h6 class="text-muted mb-2">Keywords</h6>
                <p>' . htmlspecialchars($keywords) . '</p>
              </div>
              
              <hr>
              
              <div class="mb-3">
                <h6 class="text-muted mb-2">Abstract</h6>
                <div class="card">
                  <div class="card-body bg-light" style="max-height: 400px; overflow-y: auto;">
                    <p class="mb-0" style="white-space: pre-wrap;">' . nl2br(htmlspecialchars($full_abstract_text)) . '</p>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
              ' . ($abstract->status === 'pending' ? '
              <a href="' . $review_url . '" class="btn btn-primary">📝 Go to Review Form</a>
              ' : '') . '
            </div>
          </div>
        </div>
      </div>';
    }

    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
  }

  /**
   * Get status badge HTML.
   */
  protected function getStatusBadge($status) {
    $badges = [
      'pending' => '<span class="badge bg-warning text-dark">⏳ Pending</span>',
      'completed' => '<span class="badge bg-success">✅ Completed</span>',
      'in_progress' => '<span class="badge bg-info">🔄 In Progress</span>',
    ];

    return $badges[$status] ?? '<span class="badge bg-secondary">' . $status . '</span>';
  }

  /**
   * Quick review submission endpoint.
   */
  public function quickReview($review_id) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Get JSON input
    $request = \Drupal::request();
    $content = $request->getContent();
    $data = json_decode($content, TRUE);

    if (!isset($data['recommendation'])) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => FALSE,
        'message' => 'Recommendation is required',
      ], 400);
    }

    $recommendation = $data['recommendation'];

    // Validate recommendation
    if (!in_array($recommendation, ['accept', 'reject'])) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => FALSE,
        'message' => 'Invalid recommendation',
      ], 400);
    }

    // Load review record
    $review = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('id', $review_id)
      ->condition('reviewer_uid', $uid)
      ->execute()
      ->fetchObject();

    if (!$review) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => FALSE,
        'message' => 'Review not found or access denied',
      ], 404);
    }

    // Check if already completed
    if ($review->status === 'completed') {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => FALSE,
        'message' => 'Review already submitted',
      ], 400);
    }

    // Calculate overall rating based on recommendation
    $overall_rating = $recommendation === 'accept' ? 4 : 2;

    // Update review - only set overall rating, not individual criteria
    try {
      $this->database->update('avt_conference_abstract_reviews')
        ->fields([
          'status' => 'completed',
          'recommendation' => $recommendation,
          'overall_rating' => $overall_rating,
          'reviewer_comments' => 'Quick review: ' . ucfirst($recommendation),
          'reviewed_at' => time(),
          'updated_at' => time(),
        ])
        ->condition('id', $review_id)
        ->execute();

      // Update abstract status if needed
      $abstract_status_service = \Drupal::service('avt_conference.abstract_status');
      $abstract_status_service->updateReviewProgress($review->submission_id);

      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => TRUE,
        'message' => 'Review submitted successfully',
      ]);
    } catch (\Exception $e) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => FALSE,
        'message' => 'Error submitting review: ' . $e->getMessage(),
      ], 500);
    }
  }

}
