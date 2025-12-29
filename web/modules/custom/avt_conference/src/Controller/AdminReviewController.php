<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\Core\Link;
use Drupal\avt_conference\Helper\AbstractReviewHelper;
use Drupal\avt_conference\Service\AbstractReviewService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for conference admin to manage abstract reviews.
 */
class AdminReviewController extends ControllerBase {

  /**
   * The abstract review service.
   *
   * @var \Drupal\avt_conference\Service\AbstractReviewService
   */
  protected $reviewService;

  /**
   * Constructs an AdminReviewController object.
   *
   * @param \Drupal\avt_conference\Service\AbstractReviewService $review_service
   *   The abstract review service.
   */
  public function __construct(AbstractReviewService $review_service) {
    $this->reviewService = $review_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.abstract_review_service')
    );
  }

  /**
   * Display admin review management dashboard.
   *
   * @param int $conference_id
   *   The conference node ID (optional).
   */
  public function adminDashboard($conference_id = NULL) {
    $build = [];

    // Conference selector if not specified
    if (!$conference_id) {
      return $this->conferenceSelector();
    }

    // Load conference
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($conference_id);

    if (!$conference || $conference->bundle() !== 'conference') {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    // Get conference statistics
    $stats = AbstractReviewHelper::getConferenceReviewStatistics($conference_id);

    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📊 Review Management</h1>
          <p>' . htmlspecialchars($conference->getTitle()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];

    // Statistics cards
    $build['statistics'] = [
      '#markup' => '
        <div class="admin-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0;">
          <div class="stat-card" style="padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;">' . $stats['total_submissions'] . '</div>
            <div class="stat-label" style="font-size: 0.9em; opacity: 0.9;">Total Submissions</div>
          </div>
          <div class="stat-card" style="padding: 20px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;">' . $stats['reviewed_submissions'] . '</div>
            <div class="stat-label" style="font-size: 0.9em; opacity: 0.9;">Reviewed Submissions</div>
          </div>
          <div class="stat-card" style="padding: 20px; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;">' . $stats['total_reviews'] . '</div>
            <div class="stat-label" style="font-size: 0.9em; opacity: 0.9;">Total Reviews</div>
          </div>
          <div class="stat-card" style="padding: 20px; background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;">' . $stats['completed_reviews'] . '</div>
            <div class="stat-label" style="font-size: 0.9em; opacity: 0.9;">Completed Reviews</div>
          </div>
          <div class="stat-card" style="padding: 20px; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;">' . $stats['pending_reviews'] . '</div>
            <div class="stat-label" style="font-size: 0.9em; opacity: 0.9;">Pending Reviews</div>
          </div>
          <div class="stat-card" style="padding: 20px; background: linear-gradient(135deg, #30cfd0 0%, #330867 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <div class="stat-value" style="font-size: 2.5em; font-weight: bold; margin-bottom: 5px;">' . number_format($stats['average_rating'], 2) . '</div>
            <div class="stat-label" style="font-size: 0.9em; opacity: 0.9;">Average Rating</div>
          </div>
        </div>
      ',
    ];

    // Get all submissions with reviews for this conference
    $submissions = $this->getConferenceSubmissions($conference_id);

    if (empty($submissions)) {
      $build['empty'] = [
        '#markup' => '<div class="messages messages--status">' . 
          $this->t('No abstract submissions found for this conference.') . 
          '</div>',
      ];
      return $build;
    }

    // Build submissions table
    $build['submissions'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Abstract Submissions'),
    ];

    $header = [
      $this->t('Submission ID'),
      $this->t('Title'),
      $this->t('Submitted'),
      $this->t('Reviewers'),
      $this->t('Progress'),
      $this->t('Avg Rating'),
      $this->t('Actions'),
    ];

    $rows = [];
    foreach ($submissions as $submission_data) {
      $submission = $submission_data['submission'];
      $data = $submission->getData();
      $submission_id = $submission->id();
      
      $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Untitled';
      $submitted_date = date('M j, Y', $submission->getCreatedTime());

      // Get review progress
      $progress = AbstractReviewHelper::getReviewProgress($submission_id);
      
      // Calculate average rating
      $reviews = AbstractReviewHelper::getReviewsBySubmission($submission_id);
      $total_rating = 0;
      $rating_count = 0;
      foreach ($reviews as $review) {
        if ($review->status === 'completed' && $review->overall_rating) {
          $total_rating += $review->overall_rating;
          $rating_count++;
        }
      }
      $avg_rating = $rating_count > 0 ? round($total_rating / $rating_count, 2) : 0;

      // Progress bar
      $progress_bar = '
        <div style="display: flex; align-items: center; gap: 10px;">
          <div style="flex: 1; height: 20px; background: #e0e0e0; border-radius: 10px; overflow: hidden;">
            <div style="width: ' . $progress['percentage'] . '%; height: 100%; background: ' . ($progress['percentage'] == 100 ? '#28a745' : '#ffc107') . '; transition: width 0.3s;"></div>
          </div>
          <span style="font-size: 0.9em; color: #666;">' . $progress['completed'] . '/' . $progress['total'] . '</span>
        </div>
      ';

      // Action links
      $assign_link = Link::createFromRoute(
        $this->t('Assign'),
        'avt_conference.assign_reviewer',
        ['submission_id' => $submission_id, 'conference_id' => $conference_id],
        ['attributes' => ['class' => ['button', 'button--small', 'button--primary']]]
      );

      $view_link = Link::createFromRoute(
        $this->t('View Reviews'),
        'avt_conference.view_reviews',
        ['submission_id' => $submission_id],
        ['attributes' => ['class' => ['button', 'button--small']]]
      );

      $rows[] = [
        $submission_id,
        ['data' => ['#markup' => '<strong>' . htmlspecialchars($abstract_title) . '</strong>']],
        $submitted_date,
        $progress['total'],
        ['data' => ['#markup' => $progress_bar]],
        ['data' => AbstractReviewHelper::formatStarRating($avg_rating)],
        ['data' => [
          '#markup' => '<div style="display: flex; gap: 5px;">' . 
            $assign_link->toString() . ' ' . 
            $view_link->toString() . 
            '</div>',
        ]],
      ];
    }

    $build['submissions']['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['admin-submissions-table']],
    ];

    // Bulk actions
    $build['bulk_actions'] = [
      '#type' => 'details',
      '#title' => $this->t('Bulk Actions'),
      '#open' => FALSE,
    ];

    $send_reminders_link = Link::createFromRoute(
      $this->t('Send Reminders to All Pending Reviewers'),
      'avt_conference.send_bulk_reminders',
      ['conference_id' => $conference_id],
      ['attributes' => ['class' => ['button', 'button--action']]]
    );

    $build['bulk_actions']['actions'] = [
      '#markup' => '<div style="padding: 15px;">' . 
        $send_reminders_link->toString() . 
        '</div>',
    ];

    $build['#attached']['library'][] = 'avt_conference/admin_review_dashboard';

    return $build;
  }

  /**
   * Display conference selector.
   */
  protected function conferenceSelector() {
    $build = [];

    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎪 Select Conference</h1>
          <p>Choose a conference to manage reviews</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];

    // Get all conferences
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->accessCheck(TRUE);

    $nids = $query->execute();

    if (empty($nids)) {
      $build['empty'] = [
        '#markup' => '<div class="messages messages--status">' . 
          $this->t('No conferences found.') . 
          '</div>',
      ];
      return $build;
    }

    $conferences = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->loadMultiple($nids);

    $rows = [];
    foreach ($conferences as $conference) {
      $conference_id = $conference->id();
      $stats = AbstractReviewHelper::getConferenceReviewStatistics($conference_id);

      $view_link = Link::createFromRoute(
        $this->t('Manage Reviews'),
        'avt_conference.admin_review_dashboard',
        ['conference_id' => $conference_id],
        ['attributes' => ['class' => ['button', 'button--primary']]]
      );

      $rows[] = [
        $conference->getTitle(),
        date('M j, Y', $conference->getCreatedTime()),
        $stats['total_submissions'],
        $stats['total_reviews'],
        $stats['completed_reviews'] . ' / ' . $stats['pending_reviews'] . ' pending',
        ['data' => $view_link],
      ];
    }

    $build['conferences'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Conference'),
        $this->t('Created'),
        $this->t('Submissions'),
        $this->t('Total Reviews'),
        $this->t('Status'),
        $this->t('Actions'),
      ],
      '#rows' => $rows,
    ];

    return $build;
  }

  /**
   * Display reviews for a specific submission.
   *
   * @param int $submission_id
   *   The webform submission ID.
   */
  public function viewReviews($submission_id) {
    $build = [];

    // Load submission
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);

    if (!$submission) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $submission_id;

    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>📝 Reviews for Abstract</h1>
          <p>' . htmlspecialchars($abstract_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
    ];

    // Abstract information
    $build['abstract_info'] = [
      '#type' => 'details',
      '#title' => $this->t('Abstract Details'),
      '#open' => TRUE,
    ];

    $build['abstract_info']['content'] = [
      '#markup' => '<div style="padding: 15px; background: #f5f5f5;">
        <p><strong>' . $this->t('Submission ID:') . '</strong> ' . $submission_id . '</p>
        <p><strong>' . $this->t('Submitted:') . '</strong> ' . date('F j, Y', $submission->getCreatedTime()) . '</p>
        ' . (!empty($data['authors']) ? '<p><strong>' . $this->t('Authors:') . '</strong> ' . htmlspecialchars($data['authors']) . '</p>' : '') . '
        ' . (!empty($data['abstract']) ? '<p><strong>' . $this->t('Abstract:') . '</strong></p><p>' . nl2br(htmlspecialchars($data['abstract'])) . '</p>' : '') . '
      </div>',
    ];

    // Get reviews
    $reviews = AbstractReviewHelper::getReviewsBySubmission($submission_id);

    if (empty($reviews)) {
      $build['no_reviews'] = [
        '#markup' => '<div class="messages messages--warning">' . 
          $this->t('No reviews have been assigned for this abstract yet.') . 
          '</div>',
      ];
      return $build;
    }

    // Review progress
    $progress = AbstractReviewHelper::getReviewProgress($submission_id);
    
    $build['progress'] = [
      '#markup' => '<div class="review-progress" style="margin: 20px 0; padding: 20px; background: #e7f3ff; border-radius: 8px;">
        <h3>' . $this->t('Review Progress') . '</h3>
        <p><strong>' . $progress['completed'] . '</strong> of <strong>' . $progress['total'] . '</strong> reviews completed (' . $progress['percentage'] . '%)</p>
        <div style="height: 30px; background: #e0e0e0; border-radius: 15px; overflow: hidden;">
          <div style="width: ' . $progress['percentage'] . '%; height: 100%; background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%); transition: width 0.3s;"></div>
        </div>
      </div>',
    ];

    // Reviews table
    foreach ($reviews as $index => $review) {
      $build['review_' . $index] = [
        '#type' => 'details',
        '#title' => $this->t('Review by @name (@status)', [
          '@name' => $review->reviewer_name,
          '@status' => ucfirst($review->status),
        ]),
        '#open' => $review->status === 'completed',
      ];

      if ($review->status === 'completed') {
        $build['review_' . $index]['ratings'] = [
          '#type' => 'table',
          '#header' => [$this->t('Criterion'), $this->t('Rating')],
          '#rows' => [
            [$this->t('Quality'), AbstractReviewHelper::formatStarRating($review->quality_rating)],
            [$this->t('Originality'), AbstractReviewHelper::formatStarRating($review->originality_rating)],
            [$this->t('Relevance'), AbstractReviewHelper::formatStarRating($review->relevance_rating)],
            [$this->t('Clarity'), AbstractReviewHelper::formatStarRating($review->clarity_rating)],
            ['<strong>' . $this->t('Overall') . '</strong>', '<strong>' . AbstractReviewHelper::formatStarRating($review->overall_rating) . '</strong>'],
          ],
        ];

        $build['review_' . $index]['recommendation'] = [
          '#markup' => '<p><strong>' . $this->t('Recommendation:') . '</strong> ' . 
            AbstractReviewHelper::formatRecommendationBadge($review->recommendation) . 
            '</p>',
        ];

        if ($review->reviewer_comments) {
          $build['review_' . $index]['comments'] = [
            '#type' => 'item',
            '#title' => $this->t('Comments for Authors'),
            '#markup' => '<div style="padding: 10px; background: #f5f5f5; border-left: 3px solid #0074bd;">' . 
              nl2br(htmlspecialchars($review->reviewer_comments)) . 
              '</div>',
          ];
        }

        if ($review->confidential_comments) {
          $build['review_' . $index]['confidential'] = [
            '#type' => 'item',
            '#title' => $this->t('Confidential Comments (Admin Only)'),
            '#markup' => '<div style="padding: 10px; background: #fff3cd; border-left: 3px solid #ffc107;">' . 
              nl2br(htmlspecialchars($review->confidential_comments)) . 
              '</div>',
          ];
        }

        $build['review_' . $index]['meta'] = [
          '#markup' => '<p style="color: #666; font-size: 0.9em;"><em>' . 
            $this->t('Reviewed on @date', ['@date' => date('F j, Y', $review->reviewed_at)]) . 
            '</em></p>',
        ];
      } else {
        $build['review_' . $index]['info'] = [
          '#markup' => '<p>' . 
            $this->t('Status: @status', ['@status' => AbstractReviewHelper::formatStatusBadge($review->status)]) . 
            '<br>' . 
            $this->t('Assigned: @date', ['@date' => date('F j, Y', $review->assigned_at)]) . 
            '</p>',
        ];

        if ($review->review_deadline) {
          $build['review_' . $index]['deadline'] = [
            '#markup' => '<p>' . AbstractReviewHelper::formatDeadline($review->review_deadline) . '</p>',
          ];
        }
      }
    }

    return $build;
  }

  /**
   * Get conference submissions with review data.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Array of submission data.
   */
  protected function getConferenceSubmissions($conference_id) {
    // Get webform ID for this conference (adjust based on your setup)
    $database = \Drupal::database();
    
    // Query submissions
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', 'abstract_submission') // Adjust webform ID as needed
      ->sort('created', 'DESC')
      ->accessCheck(FALSE);

    $submission_ids = $query->execute();

    if (empty($submission_ids)) {
      return [];
    }

    $submissions = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->loadMultiple($submission_ids);

    $result = [];
    foreach ($submissions as $submission) {
      // Filter by conference ID if stored in submission data
      $data = $submission->getData();
      if (isset($data['conference_id']) && $data['conference_id'] == $conference_id) {
        $result[] = ['submission' => $submission];
      }
    }

    return $result;
  }

  /**
   * Send bulk reminders to all pending reviewers for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect response.
   */
  public function sendBulkReminders($conference_id) {
    $sent_count = $this->reviewService->sendBulkReminders($conference_id);

    if ($sent_count > 0) {
      $this->messenger()->addStatus($this->t('Sent @count reminder(s) successfully.', [
        '@count' => $sent_count,
      ]));
    }
    else {
      $this->messenger()->addWarning($this->t('No pending reviews found or no reminders were sent.'));
    }

    // Redirect back to admin dashboard
    return $this->redirect('avt_conference.admin_review_dashboard', [
      'conference_id' => $conference_id,
    ]);
  }

}
