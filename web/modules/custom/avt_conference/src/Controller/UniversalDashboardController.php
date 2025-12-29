<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;

/**
 * Universal dashboard that shows role-specific cards.
 */
class UniversalDashboardController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Constructs a UniversalDashboardController.
   */
  public function __construct(Connection $database, AccountInterface $current_user) {
    $this->database = $database;
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('current_user')
    );
  }

  /**
   * Universal dashboard showing all role-based cards.
   */
  public function dashboard() {
    $user = \Drupal\user\Entity\User::load($this->currentUser->id());
    $user_name = $user->getDisplayName();
    $roles = $user->getRoles(TRUE); // Exclude 'authenticated' role

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header participant-header">
        <div class="title-block">
          <h1>🎓 Conference Portal</h1>
          <p>Welcome, ' . htmlspecialchars($user_name) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👤</span>
          <span class="role-text">' . count($roles) . ' Role(s)</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Cards container
    $build['cards'] = [
      '#markup' => '<div class="dashboard-section"><div class="row g-4">',
      '#weight' => 0,
    ];

    $weight = 1;

    // Participant card (always show if user is authenticated)
    if (in_array('participant', $roles) || count($roles) === 0) {
      $build['participant_card'] = [
        '#markup' => $this->renderParticipantCard($user->id()),
        '#weight' => $weight++,
      ];
    }

    // Reviewer card
    if (in_array('reviewer', $roles)) {
      $build['reviewer_card'] = [
        '#markup' => $this->renderReviewerCard($user->id()),
        '#weight' => $weight++,
      ];
    }

    // Conference Admin card
    if ($user->hasPermission('access admin dashboard')) {
      $build['admin_card'] = [
        '#markup' => $this->renderAdminCard($user->id()),
        '#weight' => $weight++,
      ];
    }

    // System Admin card
    if ($user->hasPermission('administer content')) {
      $build['system_admin_card'] = [
        '#markup' => $this->renderSystemAdminCard(),
        '#weight' => $weight++,
      ];
    }

    // Close cards container
    $build['cards_close'] = [
      '#markup' => '</div></div>',
      '#weight' => 100,
    ];

    return $build;
  }

  /**
   * Render participant dashboard card.
   */
  protected function renderParticipantCard($uid) {
    // Count registered conferences
    $query = $this->database->select('webform_submission', 'ws');
    $query->join('webform_submission_data', 'wsd', 'ws.sid = wsd.sid');
    $query->condition('wsd.name', 'user_id');
    $query->condition('wsd.value', $uid);
    $registered_count = $query->countQuery()->execute()->fetchField();

    $url = Url::fromRoute('avt_conference.participant_dashboard')->toString();

    return '<div class="col-md-6 col-lg-4">
      <div class="card dashboard-card participant-card h-100">
        <div class="card-body text-center">
          <h2 class="card-title">🎓 Participant Portal</h2>
          <p class="card-text">Register for conferences and submit abstracts</p>
          <div class="dashboard-stat">
            <span class="stat-number">' . $registered_count . '</span>
            <span class="stat-label">Registered Conferences</span>
          </div>
          <a href="' . $url . '" class="btn btn-primary btn-lg mt-3">
            View Portal →
          </a>
        </div>
      </div>
    </div>';
  }

  /**
   * Render reviewer dashboard card.
   */
  protected function renderReviewerCard($uid) {
    // Count pending reviews
    $pending_count = $this->database->select('avt_conference_abstract_reviews', 'r')
      ->condition('r.reviewer_uid', $uid)
      ->condition('r.status', 'pending')
      ->countQuery()
      ->execute()
      ->fetchField();

    $url = Url::fromRoute('avt_conference.reviewer_dashboard')->toString();

    return '<div class="col-md-6 col-lg-4">
      <div class="card dashboard-card reviewer-card h-100">
        <div class="card-body text-center">
          <h2 class="card-title">👩‍🏫 Reviewer Portal</h2>
          <p class="card-text">Review and evaluate assigned abstracts</p>
          <div class="dashboard-stat">
            <span class="stat-number">' . $pending_count . '</span>
            <span class="stat-label">Pending Reviews</span>
          </div>
          <a href="' . $url . '" class="btn btn-success btn-lg mt-3">
            View Portal →
          </a>
        </div>
      </div>
    </div>';
  }

  /**
   * Render conference admin dashboard card.
   */
  protected function renderAdminCard($uid) {
    // Count conferences this user manages
    $conference_count = $this->database->select('node_field_data', 'n')
      ->condition('n.type', 'conference')
      ->condition('n.status', 1)
      ->countQuery()
      ->execute()
      ->fetchField();

    $url = Url::fromRoute('avt_conference.admin_dashboard')->toString();

    return '<div class="col-md-6 col-lg-4">
      <div class="card dashboard-card admin-card h-100">
        <div class="card-body text-center">
          <h2 class="card-title">🎯 Conference Admin</h2>
          <p class="card-text">Manage conferences and review submissions</p>
          <div class="dashboard-stat">
            <span class="stat-number">' . $conference_count . '</span>
            <span class="stat-label">Active Conferences</span>
          </div>
          <a href="' . $url . '" class="btn btn-warning btn-lg mt-3">
            View Portal →
          </a>
        </div>
      </div>
    </div>';
  }

  /**
   * Render system admin dashboard card.
   */
  protected function renderSystemAdminCard() {
    $url = Url::fromRoute('avt_conference.overview')->toString();

    return '<div class="col-md-6 col-lg-4">
      <div class="card dashboard-card system-admin-card h-100">
        <div class="card-body text-center">
          <h2 class="card-title">⚙️ System Admin</h2>
          <p class="card-text">Configure system settings and manage all data</p>
          <div class="dashboard-stat">
            <span class="stat-label">Full System Access</span>
          </div>
          <a href="' . $url . '" class="btn btn-danger btn-lg mt-3">
            View Portal →
          </a>
        </div>
      </div>
    </div>';
  }

}
