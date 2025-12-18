<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for faculty topic submission.
 */
class FacultyTopicController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a FacultyTopicController.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    AccountProxyInterface $current_user,
    ConfigFactoryInterface $config_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('current_user'),
      $container->get('config.factory')
    );
  }

  /**
   * Displays the topic submission page for specific period.
   */
  public function submitTopicPage($period_id) {
    $database = \Drupal::database();
    
    // Get period details
    $period = $database->select('avt_internship_submission_periods', 'p')
      ->fields('p')
      ->condition('period_id', $period_id)
      ->execute()
      ->fetchAssoc();
    
    if (!$period) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Period not found');
    }
    
    // Check if period is currently active
    $now = time();
    $start = strtotime($period['submission_start']);
    $end = strtotime($period['submission_end']);
    $is_active = ($now >= $start && $now <= $end);

    $build = [];
    
    // Add page title
    $build['#title'] = $this->t('Submit Internship Topic');
    
    // Add dashboard styles library
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Add header matching faculty dashboard design
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>🎯 Submit Internship Topic</h1>
          <p>Submit a new research topic for student internships</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    // Add breadcrumb
    $build['breadcrumb'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/periods/' . $period_id . '/topics" class="btn btn-sm btn-secondary">← Back to My Topics</a>
      </div>',
    ];

    if ($is_active) {
      // Display custom form with period_id
      $build['form'] = \Drupal::formBuilder()->getForm('Drupal\avt_internship\Form\TopicSubmissionForm', $period);
    }
    else {
      $build['status'] = [
        '#type' => 'markup',
        '#markup' => '<div class="container mt-4">
          <div class="alert alert-warning" role="alert">
            <h4 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> Topic Submission Not Available</h4>
            <hr>
            <p class="mb-0">This submission period is not currently active. Submissions are only accepted between ' . 
            date('F j, Y', $start) . ' and ' . date('F j, Y', $end) . '.</p>
          </div>
          <div class="mt-3">
            <a href="/faculty/periods/' . $period_id . '/topics" class="btn btn-primary">
              <i class="fas fa-arrow-left"></i> Back to My Topics
            </a>
          </div>
        </div>',
      ];
    }

    return $build;
  }

  /**
   * Displays faculty's submitted topics.
   */
  public function mySubmittedTopics() {
    $build = [];
    
    // Add dashboard styles library
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    // Add header matching faculty dashboard design
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>📋 My Submitted Topics</h1>
          <p>View and track your topic submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">👩‍🏫</span>
          <span class="role-text">Faculty Portal</span>
        </div>
      </div>',
    ];
    
    // Add breadcrumb
    $build['breadcrumb'] = [
      '#markup' => '<div class="mb-3">
        <a href="/faculty/topics-management" class="btn btn-sm btn-secondary">← Back to Topics Management</a>
      </div>',
    ];

    // Link to submit new topic - HIDDEN as per requirement
    // $build['actions'] = [
    //   '#markup' => '<div class="mb-3">
    //     <a href="/faculty/submit-topic" class="btn btn-success">
    //       <i class="fas fa-plus-circle"></i> Submit New Topic
    //     </a>
    //   </div>',
    // ];

    // Load submissions from custom table by current user
    $database = \Drupal::database();
    $query = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('faculty_uid', $this->currentUser->id())
      ->orderBy('created_at', 'DESC');
    
    $submissions = $query->execute()->fetchAll();

    if (empty($submissions)) {
      $build['no_submissions'] = [
        '#markup' => '<div class="alert alert-info">
          <i class="fas fa-info-circle"></i> ' . $this->t('You have not submitted any topics yet.') . '
        </div>',
      ];
      return $build;
    }

    // Build table
    $header = [
      $this->t('Topic Code'),
      $this->t('Title'),
      $this->t('Internship Year'),
      $this->t('Submitted'),
      $this->t('Status'),
      $this->t('Actions'),
    ];

    $rows = [];
    foreach ($submissions as $submission) {
      $status = $submission->status;
      
      $status_labels = [
        'pending' => $this->t('Pending Review'),
        'approved' => $this->t('Approved'),
        'rejected' => $this->t('Rejected'),
        'revision_requested' => $this->t('Revision Requested'),
      ];

      $status_classes = [
        'pending' => 'badge bg-warning',
        'approved' => 'badge bg-success',
        'rejected' => 'badge bg-danger',
        'revision_requested' => 'badge bg-info',
      ];

      // Build action button - show view button for all topics
      $action_markup = '<button type="button" class="btn btn-sm btn-info view-topic-btn" 
        data-submission-id="' . $submission->id . '"
        data-node-id="' . ($submission->node_id ?? '0') . '"
        data-status="' . $status . '"
        data-bs-toggle="modal"
        data-bs-target="#topicModal"
        title="View topic details">
        View
      </button>';
      
      // Add rejection reason if rejected
      if ($status === 'rejected' && !empty($submission->review_comments)) {
        $action_markup .= '<br><small class="text-danger mt-1" style="display:block;">' . htmlspecialchars($submission->review_comments) . '</small>';
      }

      $rows[] = [
        $submission->topic_code,
        $submission->topic_title,
        $submission->academic_year,
        date('M j, Y', $submission->created_at),
        [
          'data' => [
            '#markup' => '<span class="' . $status_classes[$status] . '">' . $status_labels[$status] . '</span>',
          ],
        ],
        [
          'data' => [
            '#markup' => $action_markup,
          ],
        ],
      ];
    }

    $build['table'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['table-responsive']],
    ];
    
    $build['table']['content'] = [
      '#theme' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped', 'table-hover']],
      '#empty' => $this->t('No submissions found.'),
    ];

    // Add custom CSS for modal and view buttons
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
        .view-topic-btn {
          transition: all 0.2s ease;
        }
        .view-topic-btn:hover {
          transform: scale(1.1);
          box-shadow: 0 2px 8px rgba(0,123,255,0.4);
        }
        .topic-details .card {
          border: 1px solid #dee2e6;
          box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .topic-details .card-header {
          font-weight: 600;
        }
        .topic-details .row {
          margin-bottom: 0.5rem;
        }
        ',
      ],
      'faculty-topic-modal-style',
    ];

    // Add Bootstrap Modal
    $build['modal'] = [
      '#markup' => '
      <!-- Topic Details Modal -->
      <div class="modal fade" id="topicModal" tabindex="-1" aria-labelledby="topicModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
          <div class="modal-content">
            <div class="modal-header bg-primary text-white">
              <h5 class="modal-title" id="topicModalLabel">
                Topic Details
              </h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="topicModalBody">
              <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                  <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Loading topic details...</p>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                Close
              </button>
            </div>
          </div>
        </div>
      </div>
      ',
    ];

    // Add JavaScript for AJAX loading and button click handling
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'script',
        '#value' => "
        document.addEventListener('DOMContentLoaded', function() {
          // Handle view topic button clicks
          document.querySelectorAll('.view-topic-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
              var submissionId = this.getAttribute('data-submission-id');
              var topicStatus = this.getAttribute('data-status');
              
              if (!submissionId) return;
              
              var modalBody = document.getElementById('topicModalBody');
              
              // Show loading state immediately
              modalBody.innerHTML = '<div class=\"text-center py-5\"><div class=\"spinner-border text-primary\" role=\"status\"><span class=\"visually-hidden\">Loading...</span></div><p class=\"mt-3\">Loading topic details...</p></div>';
              
              // Fetch topic details via AJAX
              fetch('/faculty/topic-details/' + submissionId)
                .then(response => response.json())
                .then(data => {
                  if (data.error) {
                    modalBody.innerHTML = '<div class=\"alert alert-danger\">Error: ' + data.error + '</div>';
                    return;
                  }
                  
                  // Determine status badge color
                  var statusBadge = '';
                  if (data.status === 'approved') {
                    statusBadge = '<span class=\"badge bg-success\">Approved</span>';
                  } else if (data.status === 'rejected') {
                    statusBadge = '<span class=\"badge bg-danger\">Rejected</span>';
                  } else if (data.status === 'pending') {
                    statusBadge = '<span class=\"badge bg-warning\">Pending Review</span>';
                  } else {
                    statusBadge = '<span class=\"badge bg-info\">' + data.status_label + '</span>';
                  }
                  
                  // Build the content with better styling
                  var content = '<div class=\"topic-details\">';
                  content += '<div class=\"card mb-3\">';
                  content += '<div class=\"card-header bg-light d-flex justify-content-between align-items-center\">';
                  content += '<h5 class=\"mb-0\">Topic Code: ' + data.topic_code + '</h5>';
                  content += statusBadge;
                  content += '</div>';
                  content += '<div class=\"card-body\">';
                  content += '<h4 class=\"text-primary mb-3\">' + data.title + '</h4>';
                  content += '<div class=\"row mb-2\"><div class=\"col-md-4 text-muted\">Department:</div><div class=\"col-md-8\"><strong>' + data.department + '</strong></div></div>';
                  content += '<div class=\"row mb-2\"><div class=\"col-md-4 text-muted\">Internship Year:</div><div class=\"col-md-8\"><strong>' + data.academic_year + '</strong></div></div>';
                  content += '<div class=\"row mb-2\"><div class=\"col-md-4 text-muted\">Duration:</div><div class=\"col-md-8\"><strong>' + data.duration + '</strong></div></div>';
                  content += '<div class=\"row mb-2\"><div class=\"col-md-4 text-muted\">Positions:</div><div class=\"col-md-8\"><strong>' + data.positions + '</strong></div></div>';
                  content += '<div class=\"row mb-2\"><div class=\"col-md-4 text-muted\">Submitted:</div><div class=\"col-md-8\"><strong>' + data.created + '</strong></div></div>';
                  content += '</div></div>';
                  
                  content += '<div class=\"card mb-3\">';
                  content += '<div class=\"card-header bg-light\"><strong>Project Description</strong></div>';
                  content += '<div class=\"card-body\">' + data.description + '</div>';
                  content += '</div>';
                  
                  content += '<div class=\"card mb-3\">';
                  content += '<div class=\"card-header bg-light\"><strong>Prerequisites</strong></div>';
                  content += '<div class=\"card-body\">' + data.prerequisites + '</div>';
                  content += '</div>';
                  
                  // Show review comments if rejected
                  if (data.status === 'rejected' && data.review_comments) {
                    content += '<div class=\"card border-danger\">';
                    content += '<div class=\"card-header bg-danger text-white\"><strong>Rejection Reason</strong></div>';
                    content += '<div class=\"card-body text-danger\">' + data.review_comments + '</div>';
                    content += '</div>';
                  }
                  
                  content += '</div>';
                  
                  modalBody.innerHTML = content;
                })
                .catch(error => {
                  modalBody.innerHTML = '<div class=\"alert alert-danger\">Error loading topic details. Please try again.</div>';
                  console.error('Error:', error);
                });
            });
          });
        });
        ",
      ],
      'faculty-topic-modal-script',
    ];

    // Attach Bootstrap if not already loaded
    $build['#attached']['library'][] = 'core/drupal.dialog.ajax';

    return $build;
  }

  /**
   * Check if submission period is active.
   */
  protected function isSubmissionPeriodActive($config) {
    $status = $config->get('submission_status') ?? 'open';
    
    if ($status === 'closed') {
      return FALSE;
    }

    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');

    if (!$period_start || !$period_end) {
      return FALSE;
    }

    $current_time = new DrupalDateTime();
    $start_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_start);
    $end_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_end);

    return ($current_time >= $start_time && $current_time <= $end_time);
  }

  /**
   * Get status message for current period.
   */
  protected function getStatusMessage($config) {
    $status = $config->get('submission_status') ?? 'open';
    
    if ($status === 'closed') {
      return $this->t('Topic submission is currently closed by the administrator.');
    }

    $period_start = $config->get('period_start');
    $period_end = $config->get('period_end');

    if (!$period_start || !$period_end) {
      return $this->t('Submission period has not been configured yet.');
    }

    $current_time = new DrupalDateTime();
    $start_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_start);
    $end_time = DrupalDateTime::createFromFormat('Y-m-d H:i:s', $period_end);

    if ($current_time < $start_time) {
      return $this->t('Submission period will open on @date', [
        '@date' => $start_time->format('F j, Y g:i A'),
      ]);
    }

    if ($current_time > $end_time) {
      return $this->t('Submission period ended on @date', [
        '@date' => $end_time->format('F j, Y g:i A'),
      ]);
    }

    return $this->t('Submission period is open until @date', [
      '@date' => $end_time->format('F j, Y g:i A'),
    ]);
  }

  /**
   * Get topic details via AJAX for modal display.
   */
  public function getTopicDetails($submission_id) {
    $database = \Drupal::database();
    
    // Load submission from custom table
    $submission = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->condition('faculty_uid', $this->currentUser->id())
      ->execute()
      ->fetchAssoc();
    
    if (!$submission) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => false,
        'message' => 'Topic not found or access denied',
      ], 404);
    }

    // Get faculty name
    $faculty = \Drupal\user\Entity\User::load($submission['faculty_uid']);
    $faculty_name = $faculty ? $faculty->getDisplayName() : 'Unknown';

    // Get department name
    $dept_name = 'Not specified';
    if ($submission['department_tid']) {
      $term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($submission['department_tid']);
      if ($term) {
        $dept_name = $term->getName();
      }
    }

    // Format the data for display - only include fields with actual data
    $topic_data = [
      'topic_code' => $submission['topic_code'],
      'topic_title' => $submission['topic_title'],
      'academic_year' => $submission['academic_year'],
      'faculty_name' => $faculty_name,
      'status' => $submission['status'],
      'created_at' => date('F j, Y g:i A', $submission['created_at']),
    ];

    // Add optional fields only if they have data
    if (!empty($submission['project_description'])) {
      $topic_data['description'] = nl2br(htmlspecialchars($submission['project_description']));
    }
    
    if (!empty($submission['eligibility_criteria'])) {
      $topic_data['eligibility'] = nl2br(htmlspecialchars($submission['eligibility_criteria']));
    }
    
    if (!empty($submission['department_tid'])) {
      $topic_data['department'] = $dept_name;
    }
    
    if (!empty($submission['max_students'])) {
      $topic_data['max_students'] = $submission['max_students'];
    }
    
    if (!empty($submission['duration'])) {
      $topic_data['duration'] = $submission['duration'];
    }
    
    if (isset($submission['prerequisites']) && !empty($submission['prerequisites'])) {
      $topic_data['prerequisites'] = nl2br(htmlspecialchars($submission['prerequisites']));
    }
    
    if (!empty($submission['expected_outcomes'])) {
      $topic_data['expected_outcomes'] = nl2br(htmlspecialchars($submission['expected_outcomes']));
    }
    
    if (!empty($submission['review_notes'])) {
      $topic_data['review_notes'] = nl2br(htmlspecialchars($submission['review_notes']));
    }

    return new \Symfony\Component\HttpFoundation\JsonResponse([
      'success' => true,
      'topic' => $topic_data,
    ]);
  }

  /**
   * Edit topic submission (for pending or rejected topics).
   */
  public function editTopic($period_id, $submission_id) {
    $current_user = $this->currentUser();
    $database = \Drupal::database();
    
    // Get submission
    $submission = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->condition('faculty_uid', $current_user->id())
      ->condition('period_id', $period_id)
      ->execute()
      ->fetchObject();
    
    if (!$submission) {
      $this->messenger()->addError($this->t('Topic not found or access denied.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.faculty_period_topics', ['period_id' => $period_id])->toString());
    }
    
    // Only allow editing pending or rejected topics
    if ($submission->status !== 'pending' && $submission->status !== 'rejected') {
      $this->messenger()->addError($this->t('You can only edit pending or rejected topics.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.faculty_period_topics', ['period_id' => $period_id])->toString());
    }
    
    return \Drupal::formBuilder()->getForm(
      'Drupal\avt_internship\Form\FacultyTopicEditForm',
      $submission
    );
  }

  /**
   * Delete topic submission (pending only).
   */
  public function deleteTopic($submission_id, \Symfony\Component\HttpFoundation\Request $request) {
    $current_user = $this->currentUser();
    $database = \Drupal::database();
    
    // Get submission
    $submission = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->condition('faculty_uid', $current_user->id())
      ->execute()
      ->fetchObject();
    
    if (!$submission) {
      $this->messenger()->addError($this->t('Topic not found or access denied.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.faculty_topics_management')->toString());
    }
    
    // Only allow deleting pending topics
    if ($submission->status !== 'pending') {
      $this->messenger()->addError($this->t('You can only delete pending topics.'));
      return new RedirectResponse(Url::fromRoute('avt_internship.faculty_period_topics', ['period_id' => $submission->period_id])->toString());
    }
    
    // If confirmed, delete
    if ($request->query->get('confirm') === 'yes') {
      try {
        $database->delete('avt_internship_topic_submissions')
          ->condition('id', $submission_id)
          ->execute();
        
        $this->messenger()->addStatus($this->t('Topic "@title" has been deleted.', [
          '@title' => $submission->topic_title,
        ]));
        
        return new RedirectResponse(Url::fromRoute('avt_internship.faculty_period_topics', ['period_id' => $submission->period_id])->toString());
      }
      catch (\Exception $e) {
        $this->messenger()->addError($this->t('Error deleting topic. Please try again.'));
        \Drupal::logger('avt_internship')->error('Topic deletion error: @error', ['@error' => $e->getMessage()]);
      }
    }
    
    // Show confirmation page
    $build = [];
    $build['#attached']['library'][] = 'avt_internship/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header faculty-header">
        <div class="title-block">
          <h1>🗑️ Delete Topic Submission</h1>
          <p>Confirm deletion of your topic submission</p>
        </div>
      </div>',
    ];
    
    $build['content'] = [
      '#markup' => '<div class="card">
        <div class="card-body">
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> This action cannot be undone.
          </div>
          
          <h4>Topic Details:</h4>
          <dl class="row">
            <dt class="col-sm-3">Topic Code:</dt>
            <dd class="col-sm-9">' . htmlspecialchars($submission->topic_code) . '</dd>
            
            <dt class="col-sm-3">Title:</dt>
            <dd class="col-sm-9">' . htmlspecialchars($submission->topic_title) . '</dd>
            
            <dt class="col-sm-3">Status:</dt>
            <dd class="col-sm-9"><span class="badge bg-warning">Pending</span></dd>
            
            <dt class="col-sm-3">Submitted:</dt>
            <dd class="col-sm-9">' . date('F j, Y g:i A', $submission->created_at) . '</dd>
          </dl>
          
          <div class="mt-4">
            <p><strong>Are you sure you want to delete this topic submission?</strong></p>
            <div class="btn-group">
              <a href="/faculty/topics/delete/' . $submission_id . '?confirm=yes" class="btn btn-danger">
                <i class="fas fa-trash"></i> Yes, Delete
              </a>
              <a href="/faculty/periods/' . $submission->period_id . '/topics" class="btn btn-secondary">
                <i class="fas fa-times"></i> No, Cancel
              </a>
            </div>
          </div>
        </div>
      </div>',
    ];
    
    return $build;
  }

}
