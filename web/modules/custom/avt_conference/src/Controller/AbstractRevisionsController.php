<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\AbstractStatusService;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Session\AccountInterface;

/**
 * Controller for abstract revision and version management.
 */
class AbstractRevisionsController extends ControllerBase {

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
   * Constructs an AbstractRevisionsController.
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
   * View all versions of an abstract.
   */
  public function viewVersions($submission_id) {
    $webform_submission = $this->entityTypeManager
      ->getStorage('webform_submission')
      ->load($submission_id);

    if (!$webform_submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return ['#markup' => ''];
    }

    // Get all versions
    $versions = $this->abstractStatus->getAllVersions($submission_id);

    $data = $webform_submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $submission_id;
    $conference_id = $data['conference_id'] ?? NULL;

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/abstract_revisions';
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📋 Version History</h1>
          <p>' . htmlspecialchars($abstract_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    if ($conference_id) {
      $back_url = \Drupal\Core\Url::fromRoute('avt_conference.admin_abstracts', ['node' => $conference_id])->toString();
      $build['back_button'] = [
        '#markup' => '<div class="dashboard-section mb-3">
          <a href="' . $back_url . '" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> ← Back to Abstract List
          </a>
        </div>',
        '#weight' => -99,
      ];
    }

    // Check if no versions available
    if (empty($versions)) {
      $build['empty'] = [
        '#markup' => '<div class="dashboard-section">
          <div class="alert alert-info text-center p-5">
            <div class="mb-3">
              <i class="bi bi-info-circle" style="font-size: 3rem;"></i>
            </div>
            <h4>📋 No Version History Available</h4>
            <p class="mb-3">This abstract does not have any version history yet.</p>
            <p class="text-muted">Version history is created when:</p>
            <ul class="list-unstyled text-muted">
              <li>• Abstract is submitted for review</li>
              <li>• Author submits revisions</li>
              <li>• Multiple versions are created</li>
            </ul>
          </div>
        </div>',
      ];
      return $build;
    }

    // Timeline view
    $timeline_html = '<div class="dashboard-section">';
    $timeline_html .= '<div class="abstract-versions-timeline">';

    foreach (array_reverse($versions) as $version) {
      // Get status history for this version
      $history = $this->abstractStatus->getStatusHistory($version->id);

      // Load author
      $author = $this->entityTypeManager->getStorage('user')->load($version->author_uid);

      // Get decision if exists
      $decision = $this->abstractStatus->getDecisionByAbstract($version->id);

      $is_latest = $version->is_latest_version;
      $author_name = $author ? $author->getDisplayName() : 'Unknown';

      // Build version card
      $timeline_html .= '<div class="card mb-3 ' . ($is_latest ? 'border-primary' : '') . '">';
      $timeline_html .= '<div class="card-header ' . ($is_latest ? 'bg-primary text-white' : 'bg-light') . '">';
      $timeline_html .= '<div class="d-flex justify-content-between align-items-center">';
      $timeline_html .= '<div>';
      $timeline_html .= '<h5 class="mb-0">Version ' . $version->version_number;
      if ($is_latest) {
        $timeline_html .= ' <span class="badge bg-success">Latest</span>';
      }
      $timeline_html .= '</h5>';
      $timeline_html .= '<small>' . date('F j, Y g:i A', $version->submitted_at) . '</small>';
      $timeline_html .= '</div>';
      $timeline_html .= '<div>';
      $timeline_html .= $this->abstractStatus->getStatusBadge($version->status);
      $timeline_html .= '</div>';
      $timeline_html .= '</div>';
      $timeline_html .= '</div>';

      $timeline_html .= '<div class="card-body">';
      
      // Author info
      $timeline_html .= '<p class="mb-2"><strong>Author:</strong> ' . htmlspecialchars($author_name) . '</p>';
      
      // Abstract title
      $timeline_html .= '<p class="mb-2"><strong>Title:</strong> ' . htmlspecialchars($version->abstract_title) . '</p>';
      
      // Abstract text preview
      $abstract_preview = strlen($version->abstract_text) > 200 
        ? substr($version->abstract_text, 0, 200) . '...' 
        : $version->abstract_text;
      $timeline_html .= '<p class="mb-2"><strong>Abstract:</strong> ' . nl2br(htmlspecialchars($abstract_preview)) . '</p>';
      
      // Keywords
      if (!empty($version->keywords)) {
        $timeline_html .= '<p class="mb-2"><strong>Keywords:</strong> ' . htmlspecialchars($version->keywords) . '</p>';
      }

      // Show decision if exists
      if ($decision) {
        $timeline_html .= '<div class="alert alert-info mt-3">';
        $timeline_html .= '<strong>Admin Decision:</strong> ' . $this->abstractStatus->getStatusBadge($decision->final_status);
        if (!empty($decision->admin_comments)) {
          $timeline_html .= '<br><small>' . htmlspecialchars($decision->admin_comments) . '</small>';
        }
        $timeline_html .= '</div>';
      }

      $timeline_html .= '</div>';
      $timeline_html .= '</div>';
    }

    $timeline_html .= '</div>';
    $timeline_html .= '</div>';

    $build['timeline'] = [
      '#markup' => $timeline_html,
    ];

    return $build;
  }

  /**
   * Compare two versions of an abstract.
   */
  public function compareVersions(Request $request, $submission_id) {
    $version1_id = $request->query->get('v1');
    $version2_id = $request->query->get('v2');

    if (!$version1_id || !$version2_id) {
      $this->messenger()->addError($this->t('Please select two versions to compare.'));
      return $this->redirect('avt_conference.abstract_versions', ['submission_id' => $submission_id]);
    }

    $version1 = $this->abstractStatus->getSubmission($version1_id);
    $version2 = $this->abstractStatus->getSubmission($version2_id);

    if (!$version1 || !$version2) {
      $this->messenger()->addError($this->t('Invalid versions selected.'));
      return $this->redirect('avt_conference.abstract_versions', ['submission_id' => $submission_id]);
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/abstract_revisions';
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🔍 Compare Versions</h1>
          <p>Version ' . $version1->version_number . ' vs Version ' . $version2->version_number . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    $back_url = \Drupal\Core\Url::fromRoute('avt_conference.abstract_versions', ['submission_id' => $submission_id])->toString();
    $build['back_button'] = [
      '#markup' => '<div class="dashboard-section mb-3">
        <a href="' . $back_url . '" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> ← Back to Version History
        </a>
      </div>',
      '#weight' => -99,
    ];

    $build['comparison'] = [
      '#markup' => $this->generateComparisonView($version1, $version2),
    ];

    return $build;
  }

  /**
   * View status history timeline.
   */
  public function statusTimeline($abstract_id) {
    $submission = $this->abstractStatus->getSubmission($abstract_id);

    if (!$submission) {
      $this->messenger()->addError($this->t('Abstract not found.'));
      return ['#markup' => ''];
    }

    $history = $this->abstractStatus->getStatusHistory($abstract_id);

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/abstract_revisions';
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>⏱️ Status Timeline</h1>
          <p>' . htmlspecialchars($submission->abstract_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    if ($submission->conference_id) {
      $back_url = \Drupal\Core\Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->conference_id])->toString();
      $build['back_button'] = [
        '#markup' => '<div class="dashboard-section mb-3">
          <a href="' . $back_url . '" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> ← Back to Abstract List
          </a>
        </div>',
        '#weight' => -99,
      ];
    }

    if (empty($history)) {
      $build['empty'] = [
        '#markup' => '<div class="dashboard-section">
          <div class="alert alert-info text-center p-5">
            <div class="mb-3">
              <i class="bi bi-clock-history" style="font-size: 3rem;"></i>
            </div>
            <h4>⏱️ No Status Changes Recorded</h4>
            <p class="mb-3">This abstract does not have any status history yet.</p>
            <p class="text-muted">Status timeline tracks:</p>
            <ul class="list-unstyled text-muted">
              <li>• Status changes (Pending → Under Review → Reviewed, etc.)</li>
              <li>• Who made the changes and when</li>
              <li>• Reasons for status changes</li>
              <li>• Administrative decisions</li>
            </ul>
            <p class="text-muted small mt-3">Status changes will appear here once the abstract goes through the review process.</p>
          </div>
        </div>',
      ];
      return $build;
    }

    // Timeline
    $timeline = '<div class="status-timeline">';
    foreach ($history as $record) {
      $user = $this->entityTypeManager->getStorage('user')->load($record->changed_by_uid);
      $user_name = $user ? $user->getDisplayName() : 'Unknown';

      $timeline .= '
        <div class="timeline-item">
          <div class="timeline-marker"></div>
          <div class="timeline-content card mb-3">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  ' . (!empty($record->old_status) ? 
                    '<span class="text-muted">' . $this->abstractStatus->getStatusBadge($record->old_status) . '</span> → ' : '') . '
                  ' . $this->abstractStatus->getStatusBadge($record->new_status) . '
                </div>
                <span class="text-muted small">' . date('M j, Y g:i A', $record->changed_at) . '</span>
              </div>
              <p class="mb-1 mt-2">
                <strong>' . htmlspecialchars($user_name) . '</strong>
                <span class="badge bg-secondary">' . htmlspecialchars($record->changed_by_role) . '</span>
              </p>
              ' . (!empty($record->change_reason) ? 
                '<p class="mb-0 text-muted">' . htmlspecialchars($record->change_reason) . '</p>' : '') . '
            </div>
          </div>
        </div>
      ';
    }
    $timeline .= '</div>';

    $build['timeline'] = [
      '#markup' => $timeline,
    ];

    return $build;
  }

  /**
   * Generate comparison view HTML.
   */
  protected function generateComparisonView($version1, $version2) {
    $html = '<div class="container-fluid">';
    $html .= '<div class="row">';

    // Version 1
    $html .= '<div class="col-md-6">';
    $html .= '<div class="card">';
    $html .= '<div class="card-header bg-primary text-white">';
    $html .= '<h5>Version ' . $version1->version_number . '</h5>';
    $html .= '<small>' . date('F j, Y g:i A', $version1->submitted_at) . '</small>';
    $html .= '</div>';
    $html .= '<div class="card-body">';
    $html .= $this->renderVersionContent($version1);
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    // Version 2
    $html .= '<div class="col-md-6">';
    $html .= '<div class="card">';
    $html .= '<div class="card-header bg-success text-white">';
    $html .= '<h5>Version ' . $version2->version_number . '</h5>';
    $html .= '<small>' . date('F j, Y g:i A', $version2->submitted_at) . '</small>';
    $html .= '</div>';
    $html .= '<div class="card-body">';
    $html .= $this->renderVersionContent($version2);
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    $html .= '</div>';

    // Highlight differences
    $html .= '<div class="row mt-4">';
    $html .= '<div class="col-12">';
    $html .= '<div class="card">';
    $html .= '<div class="card-header"><h5>Changes Detected</h5></div>';
    $html .= '<div class="card-body">';
    $html .= $this->detectChanges($version1, $version2);
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';

    $html .= '</div>';

    return $html;
  }

  /**
   * Render version content.
   */
  protected function renderVersionContent($version) {
    $html = '';
    $html .= '<p><strong>Title:</strong> ' . htmlspecialchars($version->abstract_title) . '</p>';
    $html .= '<hr>';
    $html .= '<p><strong>Abstract:</strong></p>';
    $html .= '<div class="abstract-text">' . nl2br(htmlspecialchars($version->abstract_text)) . '</div>';
    $html .= '<hr>';
    $html .= '<p><strong>Keywords:</strong> ' . htmlspecialchars($version->keywords) . '</p>';
    $html .= '<p><strong>Authors:</strong> ' . htmlspecialchars($version->authors) . '</p>';
    $html .= '<p><strong>Status:</strong> ' . $this->abstractStatus->getStatusBadge($version->status) . '</p>';
    return $html;
  }

  /**
   * Detect changes between versions.
   */
  protected function detectChanges($version1, $version2) {
    $changes = [];

    if ($version1->abstract_title !== $version2->abstract_title) {
      $changes[] = '<p><span class="badge bg-warning">Title Changed</span></p>';
    }

    if ($version1->abstract_text !== $version2->abstract_text) {
      $changes[] = '<p><span class="badge bg-warning">Abstract Text Changed</span></p>';
      // Show text diff
      $changes[] = '<div class="row">';
      $changes[] = '<div class="col-md-6"><strong>Previous:</strong><br>' . nl2br(htmlspecialchars(substr($version1->abstract_text, 0, 200))) . '...</div>';
      $changes[] = '<div class="col-md-6"><strong>Updated:</strong><br>' . nl2br(htmlspecialchars(substr($version2->abstract_text, 0, 200))) . '...</div>';
      $changes[] = '</div>';
    }

    if ($version1->keywords !== $version2->keywords) {
      $changes[] = '<p><span class="badge bg-warning">Keywords Changed</span></p>';
      $changes[] = '<p><strong>Previous:</strong> ' . htmlspecialchars($version1->keywords) . '</p>';
      $changes[] = '<p><strong>Updated:</strong> ' . htmlspecialchars($version2->keywords) . '</p>';
    }

    if ($version1->authors !== $version2->authors) {
      $changes[] = '<p><span class="badge bg-warning">Authors Changed</span></p>';
    }

    if (empty($changes)) {
      return '<p class="text-muted">No significant changes detected between these versions.</p>';
    }

    return implode('', $changes);
  }

  /**
   * Access check for viewing versions.
   */
  public function accessViewVersions($submission_id, AccountInterface $account) {
    $webform_submission = $this->entityTypeManager
      ->getStorage('webform_submission')
      ->load($submission_id);

    if (!$webform_submission) {
      return AccessResult::forbidden();
    }

    // Allow admins and conference admins
    if ($account->hasPermission('administer conferences') ||
        $account->hasPermission('manage conference submissions') ||
        $account->hasPermission('access admin dashboard')) {
      return AccessResult::allowed();
    }

    if ($webform_submission->getOwnerId() == $account->id()) {
      return AccessResult::allowed();
    }

    return AccessResult::forbidden();
  }

  /**
   * Access check for status timeline.
   */
  public function accessStatusTimeline($abstract_id, AccountInterface $account) {
    $submission = $this->abstractStatus->getSubmission($abstract_id);

    if (!$submission) {
      return AccessResult::forbidden();
    }

    // Allow admins and conference admins
    if ($account->hasPermission('administer conferences') ||
        $account->hasPermission('manage conference submissions') ||
        $account->hasPermission('access admin dashboard')) {
      return AccessResult::allowed();
    }

    // Allow author
    if ($submission->author_uid == $account->id()) {
      return AccessResult::allowed();
    }

    return AccessResult::forbidden();
  }

}
