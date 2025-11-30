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
   * Displays the topic submission page with period check.
   */
  public function submitTopicPage() {
    $config = $this->configFactory->get('avt_internship.topic_settings');
    
    // Check if submission period is active
    $is_active = $this->isSubmissionPeriodActive($config);
    $status_message = $this->getStatusMessage($config);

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
        <a href="/faculty/topics-management" class="btn btn-sm btn-secondary">← Back to Topics Management</a>
      </div>',
    ];

    if ($is_active) {
      // Display custom form instead of webform
      $build['form'] = \Drupal::formBuilder()->getForm('Drupal\avt_internship\Form\TopicSubmissionForm');
    }
    else {
      $build['status'] = [
        '#type' => 'markup',
        '#markup' => '<div class="container mt-4">
          <div class="alert alert-warning" role="alert">
            <h4 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> Topic Submission Not Available</h4>
            <hr>
            <p class="mb-0">' . $status_message . '</p>
          </div>
          <div class="mt-3">
            <a href="/faculty/topics-management" class="btn btn-primary">
              <i class="fas fa-arrow-left"></i> Back to Topics Management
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
      $this->t('Academic Year'),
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
                  content += '<div class=\"row mb-2\"><div class=\"col-md-4 text-muted\">Academic Year:</div><div class=\"col-md-8\"><strong>' + data.academic_year + '</strong></div></div>';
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
    $query = $database->select('avt_internship_topic_submissions', 't')
      ->fields('t')
      ->condition('id', $submission_id)
      ->condition('faculty_uid', $this->currentUser->id());
    
    $submission = $query->execute()->fetchObject();
    
    if (!$submission) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'error' => 'Topic not found or access denied',
      ], 404);
    }

    // Build response data
    $data = [
      'title' => $submission->topic_title,
      'topic_code' => $submission->topic_code,
      'department' => $submission->department,
      'description' => $submission->description ?? 'No description available',
      'prerequisites' => $submission->prerequisites ?? 'None specified',
      'duration' => $submission->duration ?? 'N/A',
      'positions' => $submission->positions ?? 1,
      'created' => date('F j, Y', $submission->created_at),
      'status' => $submission->status,
      'academic_year' => $submission->academic_year,
      'review_comments' => $submission->review_comments ?? '',
    ];

    // Add status-specific information
    $status_labels = [
      'pending' => 'Pending Review',
      'approved' => 'Approved',
      'rejected' => 'Rejected',
      'revision_requested' => 'Revision Requested',
    ];
    
    $data['status_label'] = $status_labels[$submission->status] ?? $submission->status;

    return new \Symfony\Component\HttpFoundation\JsonResponse($data);
  }

}
