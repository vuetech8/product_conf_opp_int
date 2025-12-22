<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\Component\Render\FormattableMarkup;

/**
 * Controller for managing topic submission periods.
 * 
 * Allows admins to:
 * - Create new submission periods (Summer 2025-26, etc.)
 * - Open/Close periods independently
 * - View historical periods and their statistics
 * - Track submissions grouped by period
 */
class SubmissionPeriodController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a SubmissionPeriodController object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Main page showing all submission periods.
   */
  public function listPeriods() {
    $build = [];

    // Page Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header admin-header">
        <div class="title-block">
          <h1>📅 Topic Submission Period Management</h1>
          <p>Create and manage submission periods for different internship programs</p>
        </div>
        <div class="action-buttons">
          <a href="/dean/periods/create" class="btn btn-primary">
            <span class="btn-icon">➕</span> Create New Period
          </a>
        </div>
      </div>',
    ];

    // Get all periods
    $periods = $this->getAllPeriods();

    // Render periods list
    $build['periods'] = [
      '#type' => 'markup',
      '#markup' => new FormattableMarkup($this->renderPeriodsList($periods), []),
    ];

    // Add custom CSS
    $build['#attached']['library'][] = 'avt_internship/faculty-dashboard-styles';

    return $build;
  }

  /**
   * Get all submission periods from database.
   * Ordered by most recently created first.
   */
  protected function getAllPeriods() {
    $query = $this->database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->orderBy('period_id', 'DESC');
    
    return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
  }

  /**
   * Render periods list with cards.
   */
  protected function renderPeriodsList($periods) {
    if (empty($periods)) {
      return '<div class="empty-state">
        <div class="empty-icon">📭</div>
        <h3>No Submission Periods Created Yet</h3>
        <p>Create your first submission period to start accepting faculty topic submissions</p>
        <a href="/dean/periods/create" class="btn btn-primary">Create First Period</a>
      </div>';
    }

    $html = '<div class="periods-container">';
    
    foreach ($periods as $period) {
      $html .= $this->renderPeriodCard($period);
    }
    
    $html .= '</div>';

    return $html;
  }

  /**
   * Render a single period card.
   */
  protected function renderPeriodCard($period) {
    $status = $period['status'];
    $status_class = $status === 'open' ? 'status-open' : ($status === 'closed' ? 'status-closed' : 'status-draft');
    $status_icon = $status === 'open' ? '🟢' : ($status === 'closed' ? '🔴' : '⚪');
    $status_text = ucfirst($status);

    // Calculate days remaining/elapsed
    $now = new \DateTime();
    $end_date = new \DateTime($period['submission_end']);
    $start_date = new \DateTime($period['submission_start']);
    
    $days_info = '';
    if ($status === 'open') {
      $diff = $now->diff($end_date);
      if ($diff->invert === 0) {
        $days_remaining = $diff->days;
        $days_info = "<div class='period-days days-remaining'>{$days_remaining} days remaining</div>";
      } else {
        $days_info = "<div class='period-days days-overdue'>Overdue</div>";
      }
    } elseif ($status === 'closed') {
      $diff = $now->diff($end_date);
      $days_elapsed = $diff->days;
      $days_info = "<div class='period-days days-closed'>Closed {$days_elapsed} days ago</div>";
    }

    // Get statistics for this period
    $stats = $this->getPeriodStatistics($period['period_id']);
    
    // Show delete button only if there are no submissions
    $delete_button = '';
    if ($stats['total'] === 0) {
      $delete_button = "<a href='/dean/periods/{$period['period_id']}/delete' class='btn-icon btn-delete' title='Delete Period' onclick=\"return confirm('Are you sure you want to delete this period? This action cannot be undone.');\">🗑️</a>";
    }

    $html = "
    <div class='period-card {$status_class}'>
      <div class='period-header'>
        <div class='period-title-block'>
          <h3>
            <span class='status-icon'>{$status_icon}</span>
            {$period['internship_title']} - {$period['academic_year']}
          </h3>
          <div class='period-status-badge {$status_class}'>{$status_text}</div>
        </div>
        <div class='period-actions'>
          <a href='/dean/periods/{$period['period_id']}/edit' class='btn-icon' title='Edit'>✏️</a>
          <a href='/dean/periods/{$period['period_id']}/toggle' class='btn-icon' title='Toggle Status'>🔄</a>
          <a href='/dean/periods/{$period['period_id']}/topics' class='btn-icon' title='View Submissions'>👁️</a>
          {$delete_button}
        </div>
      </div>

      <div class='period-dates'>
        <div class='date-item'>
          <span class='date-label'>Start:</span>
          <span class='date-value'>" . date('j M Y, g:i A', strtotime($period['submission_start'])) . "</span>
        </div>
        <div class='date-item'>
          <span class='date-label'>End:</span>
          <span class='date-value'>" . date('j M Y, g:i A', strtotime($period['submission_end'])) . "</span>
        </div>
      </div>

      {$days_info}

      <div class='period-stats'>
        <div class='stat-card stat-total'>
          <div class='stat-value'>{$stats['total']}</div>
          <div class='stat-label'>Total Topics</div>
        </div>
        <div class='stat-card stat-pending'>
          <div class='stat-value'>{$stats['pending']}</div>
          <div class='stat-label'>Pending</div>
        </div>
        <div class='stat-card stat-approved'>
          <div class='stat-value'>{$stats['approved']}</div>
          <div class='stat-label'>Approved</div>
        </div>
        <div class='stat-card stat-rejected'>
          <div class='stat-value'>{$stats['rejected']}</div>
          <div class='stat-label'>Rejected</div>
        </div>
      </div>

      " . (!empty($period['description']) ? "<div class='period-description'>{$period['description']}</div>" : "") . "
    </div>";

    return $html;
  }

  /**
   * Get statistics for a specific period.
   */
  protected function getPeriodStatistics($period_id) {
    $query = $this->database->select('avt_internship_topic_submissions', 't')
      ->condition('period_id', $period_id);
    
    $query->addExpression('COUNT(*)', 'total');
    $query->addExpression("SUM(CASE WHEN dean_status = 'pending' THEN 1 ELSE 0 END)", 'pending');
    $query->addExpression("SUM(CASE WHEN dean_status = 'approved' THEN 1 ELSE 0 END)", 'approved');
    $query->addExpression("SUM(CASE WHEN dean_status = 'rejected' THEN 1 ELSE 0 END)", 'rejected');
    
    $result = $query->execute()->fetchAssoc();
    
    return [
      'total' => (int)$result['total'],
      'pending' => (int)$result['pending'],
      'approved' => (int)$result['approved'],
      'rejected' => (int)$result['rejected'],
    ];
  }

  /**
   * Create new period form page.
   */
  public function createPeriodForm() {
    return \Drupal::formBuilder()->getForm('Drupal\avt_internship\Form\SubmissionPeriodForm');
  }

  /**
   * Edit existing period form page.
   */
  public function editPeriodForm($period_id) {
    return \Drupal::formBuilder()->getForm('Drupal\avt_internship\Form\SubmissionPeriodForm', $period_id);
  }

  /**
   * Toggle period status (open/closed) - DEPRECATED.
   * Status is now automatically determined by start/end dates.
   */
  public function togglePeriodStatus($period_id) {
    \Drupal::messenger()->addWarning('Period status is now automatically determined by start and end dates. Please edit the period to change dates.');
    
    return $this->redirect('avt_internship.topic_management_hub');
  }

  /**
   * Get currently active period (status = 'open').
   */
  public static function getActivePeriod() {
    $database = \Drupal::database();
    
    $query = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->condition('status', 'open')
      ->orderBy('submission_start', 'DESC')
      ->range(0, 1);
    
    return $query->execute()->fetchAssoc();
  }

  /**
   * Get period by ID.
   */
  public static function getPeriodById($period_id) {
    $database = \Drupal::database();
    
    $query = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->condition('period_id', $period_id);
    
    return $query->execute()->fetchAssoc();
  }

}
