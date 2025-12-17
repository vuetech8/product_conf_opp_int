<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\avt_conference\Service\AbstractReviewService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for assigning reviewers to abstract submissions.
 * 
 * Supports dynamic reviewer addition (unlimited count).
 * Two modes: User-based (with Drupal login) OR Link-based (token access).
 */
class AssignReviewerForm extends FormBase {

  /**
   * The abstract review service.
   *
   * @var \Drupal\avt_conference\Service\AbstractReviewService
   */
  protected $reviewService;

  /**
   * Constructs an AssignReviewerForm object.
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
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_assign_reviewer_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $submission_id = NULL, $conference_id = NULL) {
    // Store submission and conference IDs
    $form_state->set('submission_id', $submission_id);
    $form_state->set('conference_id', $conference_id);

    // Add container wrapper for proper spacing
    $form['#prefix'] = '<div class="container-fluid px-4 py-3">';
    $form['#suffix'] = '</div>';

    // Load submission data
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);
    
    if (!$submission) {
      $form['error'] = [
        '#markup' => '<div class="messages messages--error">' . $this->t('Invalid submission ID.') . '</div>',
      ];
      return $form;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $submission_id;
    
    // Load conference node
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($conference_id);
    
    $conference_name = $conference ? $conference->getTitle() : 'Conference';
    $start_date = $conference && $conference->hasField('field_start_date') ? $conference->get('field_start_date')->value : NULL;
    $end_date = $conference && $conference->hasField('field_end_date') ? $conference->get('field_end_date')->value : NULL;
    $venue = $conference && $conference->hasField('field_venue') ? $conference->get('field_venue')->value : NULL;
    
    // Format dates
    $date_display = '';
    if ($start_date && $end_date) {
      $start = date('M j, Y', strtotime($start_date));
      $end = date('M j, Y', strtotime($end_date));
      $date_display = $start . ' - ' . $end;
    } elseif ($start_date) {
      $date_display = date('M j, Y', strtotime($start_date));
    }
    
    // Get submitter info
    $submitter = $submission->getOwner();
    $submitter_name = $submitter ? $submitter->getDisplayName() : 'Unknown';
    $submitter_email = $submitter ? $submitter->getEmail() : '';

    // Get version information from database FIRST
    $database = \Drupal::database();
    $abstract_record = $database->select('avt_conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('a.webform_submission_id', $submission_id)
      ->condition('a.is_latest_version', 1)
      ->execute()
      ->fetchObject();
    
    // Check if abstract is accepted - make form read-only
    $is_accepted = FALSE;
    $readonly_message = '';
    if ($abstract_record && ($abstract_record->status === 'accepted' || $abstract_record->admin_decision === 'accept')) {
      $is_accepted = TRUE;
      $form_state->set('is_accepted', TRUE);
      $readonly_message = '<div class="alert alert-success mb-4" role="alert">
        <div class="d-flex align-items-center">
          <i class="bi bi-check-circle-fill fs-3 me-3"></i>
          <div>
            <h5 class="mb-1">✅ Abstract Accepted</h5>
            <p class="mb-0">This abstract has been accepted by the conference admin. No further changes or reviewer assignments are allowed. You are viewing in <strong>Read-Only Mode</strong>.</p>
          </div>
        </div>
      </div>';
    }

    // Header without PDF button
    $header_title = $is_accepted ? '👁️ View Abstract Details (Read-Only)' : '👥 Assign Reviewers';
    $form['header'] = [
      '#markup' => Markup::create('<div class="dashboard-header conference-admin-header" style="position: relative; display: flex; justify-content: space-between; align-items: center; padding: 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; margin-bottom: 1.5rem;">
        <div class="title-block" style="flex: 1;">
          <h1 style="color: white; margin: 0 0 0.5rem 0; font-size: 2rem; font-weight: bold;">' . $header_title . '</h1>
          <p style="color: rgba(255,255,255,0.9); margin: 0; font-size: 1.1rem;">' . htmlspecialchars($abstract_title) . '</p>
        </div>
        <div class="dashboard-role-badge" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); padding: 0.75rem 1.25rem; border-radius: 50px; border: 2px solid rgba(255,255,255,0.3);">
          <span class="role-icon" style="font-size: 1.25rem;">🎯</span>
          <span class="role-text" style="color: white; margin-left: 0.5rem; font-weight: bold; font-size: 1rem;">Conference Admin</span>
        </div>
      </div>'),
      '#weight' => -100,
    ];

    // Show read-only message if accepted
    if ($readonly_message) {
      $form['readonly_notice'] = [
        '#markup' => Markup::create($readonly_message),
        '#weight' => -95,
      ];
    }

    // Export PDF Button
    $pdf_url = Url::fromRoute('avt_conference.abstract_export_pdf', ['abstract_id' => $abstract_record->id ?? 0])->toString();
    $form['export_pdf_button'] = [
      '#markup' => Markup::create('<div class="mb-3 text-end">
        <a href="' . $pdf_url . '" class="btn btn-danger" target="_blank" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); border: none; box-shadow: 0 4px 6px rgba(220, 53, 69, 0.4); padding: 0.75rem 1.5rem; font-size: 1rem; font-weight: 600; color: white; text-decoration: none; border-radius: 8px; transition: all 0.3s ease;">
          <i class="bi bi-file-pdf"></i> 📄 Export PDF
        </a>
      </div>'),
      '#weight' => -92,
    ];

    // Conference Details Card    // Conference Details Card
    $form['conference_details'] = [
      '#markup' => Markup::create('<div class="card mb-4 border-0 shadow-sm">
        <div class="card-header text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
          <h5 class="mb-0 fw-bold">🎓 Conference Details</h5>
        </div>
        <div class="card-body p-4">
          <div class="row g-3">
            <div class="col-md-4">
              <small class="text-muted d-block mb-1">Conference Name</small>
              <strong class="text-dark">' . htmlspecialchars($conference_name) . '</strong>
            </div>
            ' . ($date_display ? '<div class="col-md-4">
              <small class="text-muted d-block mb-1">📅 Date</small>
              <strong class="text-dark">' . htmlspecialchars($date_display) . '</strong>
            </div>' : '') . '
            ' . ($venue ? '<div class="col-md-4">
              <small class="text-muted d-block mb-1">📍 Venue</small>
              <strong class="text-dark">' . htmlspecialchars($venue) . '</strong>
            </div>' : '') . '
          </div>
        </div>
      </div>'),
      '#weight' => -90,
    ];

    // Get all versions for this author/conference
    $all_versions = [];
    $version_history_html = '';
    if ($abstract_record) {
      $all_versions = $database->select('avt_conference_abstract_submissions', 'a')
        ->fields('a')
        ->condition('a.conference_id', $conference_id)
        ->condition('a.author_uid', $abstract_record->author_uid)
        ->orderBy('version_number', 'DESC')
        ->execute()
        ->fetchAll();
      
      // Build version history accordion if there are multiple versions
      if (count($all_versions) > 1) {
        $version_history_html = '<div class="alert alert-info mt-3 mb-0">
          <div class="d-flex align-items-center mb-3">
            <i class="bi bi-arrow-clockwise fs-5 me-2"></i>
            <strong>This abstract has been resubmitted (' . count($all_versions) . ' versions)</strong>
          </div>
          <div class="accordion" id="versionHistoryAccordion">';
        
        foreach ($all_versions as $index => $version) {
          // Load webform submission for this version
          $version_submission = \Drupal::entityTypeManager()
            ->getStorage('webform_submission')
            ->load($version->webform_submission_id);
          
          $version_data = $version_submission ? $version_submission->getData() : [];
          
          // Get reviews for this version
          $version_reviews = \Drupal\avt_conference\Helper\AbstractReviewHelper::getReviewsBySubmission($version->webform_submission_id);
          $review_count = count($version_reviews);
          $completed_review_count = 0;
          foreach ($version_reviews as $vr) {
            if ($vr->status === 'completed') {
              $completed_review_count++;
            }
          }
          
          // Status badge
          $status_badge = '';
          $status_bg = 'secondary';
          if ($version->status === 'revision_required' || $version->status === 'major_revision_required') {
            $status_badge = '<span class="badge bg-warning text-dark"><i class="bi bi-pencil-square"></i> Revision Requested</span>';
            $status_bg = 'warning';
          } elseif ($version->status === 'resubmitted') {
            $status_badge = '<span class="badge bg-success"><i class="bi bi-check-circle"></i> Resubmitted</span>';
            $status_bg = 'success';
          } elseif ($version->status === 'pending') {
            $status_badge = '<span class="badge bg-secondary"><i class="bi bi-clock"></i> Pending</span>';
          } elseif ($version->status === 'accepted') {
            $status_badge = '<span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Accepted</span>';
            $status_bg = 'success';
          } elseif ($version->status === 'rejected') {
            $status_badge = '<span class="badge bg-danger"><i class="bi bi-x-circle-fill"></i> Rejected</span>';
            $status_bg = 'danger';
          }
          
          $is_current = $version->is_latest_version ? ' <span class="badge bg-primary ms-2">Current</span>' : '';
          $accordion_id = 'version_' . $version->version_number;
          $is_expanded = $version->is_latest_version ? 'show' : '';
          $is_collapsed = $version->is_latest_version ? '' : 'collapsed';
          
          $version_history_html .= '
            <div class="accordion-item border-' . $status_bg . '">
              <h2 class="accordion-header" id="heading_' . $accordion_id . '">
                <button class="accordion-button ' . $is_collapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $accordion_id . '" aria-expanded="' . ($is_expanded ? 'true' : 'false') . '" aria-controls="' . $accordion_id . '">
                  <div class="w-100">
                    <div class="d-flex justify-content-between align-items-center">
                      <strong><i class="bi bi-file-earmark-text me-2"></i>Version ' . $version->version_number . '</strong>
                      <div>' . $status_badge . $is_current . '</div>
                    </div>
                    <small class="text-muted d-block mt-1">
                      Submitted: ' . date('M j, Y \a\t g:i A', $version->created_at) . ' | 
                      Submission ID: #' . $version->webform_submission_id . 
                      ($review_count > 0 ? ' | <i class="bi bi-people-fill"></i> ' . $completed_review_count . '/' . $review_count . ' reviews completed' : '') . '
                    </small>
                  </div>
                </button>
              </h2>
              <div id="' . $accordion_id . '" class="accordion-collapse collapse ' . $is_expanded . '" aria-labelledby="heading_' . $accordion_id . '" data-bs-parent="#versionHistoryAccordion">
                <div class="accordion-body bg-light">';
          
          // Show reviewers section if any exist
          if ($review_count > 0) {
            $version_history_html .= '
                  <div class="mb-4">
                    <h6 class="text-primary mb-3"><i class="bi bi-people-fill me-2"></i>Reviewers (' . $review_count . ')</h6>
                    <div class="table-responsive">
                      <table class="table table-sm table-bordered bg-white">
                        <thead class="table-light">
                          <tr>
                            <th>Reviewer</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Rating</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>';
            
            foreach ($version_reviews as $vreview) {
              $rating_display = $vreview->status === 'completed' && $vreview->overall_rating 
                ? '<span class="badge bg-success">' . $vreview->overall_rating . '/5</span>' 
                : '<span class="text-muted">N/A</span>';
              
              $review_status_badge = \Drupal\avt_conference\Helper\AbstractReviewHelper::formatStatusBadge($vreview->status);
              
              $view_btn = '';
              if ($vreview->status === 'completed') {
                $unique_modal_id = 'versionReviewModal_v' . $version->version_number . '_r' . $vreview->id;
                $view_btn = '<button type="button" class="btn btn-sm btn-primary view-review-detail-btn" data-bs-toggle="modal" data-bs-target="#' . $unique_modal_id . '" onclick="return false;">
                  <i class="bi bi-eye"></i> View
                </button>';
              }
              
              $version_history_html .= '
                          <tr>
                            <td>' . htmlspecialchars($vreview->reviewer_name) . '</td>
                            <td><small>' . htmlspecialchars($vreview->reviewer_email) . '</small></td>
                            <td>' . $review_status_badge . '</td>
                            <td>' . $rating_display . '</td>
                            <td>' . $view_btn . '</td>
                          </tr>';
            }
            
            $version_history_html .= '
                        </tbody>
                      </table>
                    </div>
                  </div>
                  <hr>';
          }
          
          // Display version abstract data in form field order
          $version_history_html .= '
                  <h6 class="text-primary mb-3"><i class="bi bi-file-text me-2"></i>Abstract Data</h6>';
          
          if (!empty($version_data)) {
            // Define the field order and labels as they appear in the form
            $field_order = [
              'title' => ['label' => 'Abstract Title', 'type' => 'text'],
              'abstract_text' => ['label' => 'Abstract Text', 'type' => 'textarea'],
              'keywords' => ['label' => 'Keywords', 'type' => 'text'],
              'pdf' => ['label' => 'PDF Attachment', 'type' => 'file'],
            ];
            
            // Display fields in order
            foreach ($field_order as $field_key => $field_info) {
              // Check both the field key and common variations
              $value = $version_data[$field_key] ?? $version_data['abstract_' . $field_key] ?? $version_data[str_replace('_', '', $field_key)] ?? null;
              
              if (empty($value)) continue;
              
              // Handle different field types
              if (is_array($value)) {
                $value = implode(', ', $value);
              }
              
              // Special handling for file fields
              if ($field_info['type'] === 'file') {
                if (is_numeric($value)) {
                  $file = \Drupal\file\Entity\File::load($value);
                  if ($file) {
                    $value = '<a href="' . file_create_url($file->getFileUri()) . '" target="_blank" class="text-decoration-none">
                      <i class="bi bi-file-pdf text-danger me-1"></i>' . $file->getFilename() . '
                    </a>';
                  } else {
                    $value = 'File ID: ' . $value;
                  }
                }
              } else {
                $value = nl2br(htmlspecialchars($value));
              }
              
              // Determine layout based on field type
              $is_fullwidth = $field_info['type'] === 'textarea';
              
              $version_history_html .= '
                    <div class="mb-3">
                      <label class="form-label fw-bold mb-2" style="color: #0d6efd; font-size: 14px;">
                        ' . htmlspecialchars($field_info['label']) . '
                      </label>
                      <div class="p-3 bg-white border rounded" style="' . ($is_fullwidth ? 'min-height: 100px;' : '') . '">
                        ' . $value . '
                      </div>
                    </div>';
            }
            
            // Display any additional fields not in the standard order
            foreach ($version_data as $key => $value) {
              if (empty($value) || $key === 'conference_id' || $key === 'original_submission_id') continue;
              
              // Skip if already displayed
              $already_displayed = false;
              foreach ($field_order as $field_key => $field_info) {
                if ($key === $field_key || $key === 'abstract_' . $field_key || $key === str_replace('_', '', $field_key)) {
                  $already_displayed = true;
                  break;
                }
              }
              
              if ($already_displayed) continue;
              
              $label = ucwords(str_replace('_', ' ', $key));
              if (is_array($value)) {
                $value = implode(', ', $value);
              }
              
              $version_history_html .= '
                    <div class="mb-3">
                      <label class="form-label fw-bold mb-2" style="color: #6c757d; font-size: 13px;">
                        ' . htmlspecialchars($label) . '
                      </label>
                      <div class="p-2 bg-white border rounded small">
                        ' . nl2br(htmlspecialchars($value)) . '
                      </div>
                    </div>';
            }
          } else {
            $version_history_html .= '<div class="text-center py-3"><em class="text-muted">No data available</em></div>';
          }
          
          $version_history_html .= '
                </div>
              </div>
            </div>';
          
          // Add modals for completed reviews outside accordion
          foreach ($version_reviews as $vreview) {
            if ($vreview->status === 'completed') {
              $unique_modal_id = 'versionReviewModal_v' . $version->version_number . '_r' . $vreview->id;
              
              $recommendation_badge = '';
              $rec_color = 'secondary';
              switch ($vreview->recommendation) {
                case 'accept':
                  $recommendation_badge = 'Recommended for Acceptance';
                  $rec_color = 'success';
                  break;
                case 'minor_revision':
                  $recommendation_badge = 'Minor Revision Required';
                  $rec_color = 'warning';
                  break;
                case 'major_revision':
                  $recommendation_badge = 'Major Revision Required';
                  $rec_color = 'warning';
                  break;
                case 'reject':
                  $recommendation_badge = 'Recommended for Rejection';
                  $rec_color = 'danger';
                  break;
              }
              
              $form['version_review_modal_' . $version->version_number . '_' . $vreview->id] = [
                '#markup' => Markup::create('
                <div class="modal fade" id="' . $unique_modal_id . '" tabindex="-1" aria-labelledby="' . $unique_modal_id . 'Label" aria-hidden="true">
                  <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                      <div class="modal-header bg-primary text-white">
                        <div>
                          <h5 class="modal-title mb-1" id="' . $unique_modal_id . 'Label">📋 Review - Version ' . $version->version_number . '</h5>
                          <div class="small">
                            <strong>Reviewer:</strong> ' . htmlspecialchars($vreview->reviewer_name) . ' | 
                            <strong>Submitted:</strong> ' . ($vreview->updated_at ? date('M j, Y g:i A', $vreview->updated_at) : 'N/A') . '
                          </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <div class="mb-4">
                          <h6 class="text-muted mb-2">Overall Recommendation</h6>
                          <span class="badge bg-' . $rec_color . ' fs-6">' . $recommendation_badge . '</span>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-4">
                          <h6 class="text-muted mb-3">Ratings</h6>
                          <div class="row g-3">
                            <div class="col-md-6">
                              <strong>Quality:</strong> <span class="badge bg-primary">' . $vreview->quality_rating . '/5</span>
                            </div>
                            <div class="col-md-6">
                              <strong>Originality:</strong> <span class="badge bg-primary">' . $vreview->originality_rating . '/5</span>
                            </div>
                            <div class="col-md-6">
                              <strong>Relevance:</strong> <span class="badge bg-primary">' . $vreview->relevance_rating . '/5</span>
                            </div>
                            <div class="col-md-6">
                              <strong>Clarity:</strong> <span class="badge bg-primary">' . $vreview->clarity_rating . '/5</span>
                            </div>
                            <div class="col-md-12 mt-2">
                              <strong>Overall Rating:</strong> <span class="badge bg-success fs-6">' . $vreview->overall_rating . '/5</span>
                            </div>
                          </div>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-3">
                          <h6 class="text-muted mb-2">Reviewer Comments</h6>
                          <div class="p-3 bg-light border rounded">
                            <p class="mb-0" style="white-space: pre-wrap;">' . htmlspecialchars($vreview->reviewer_comments ?: 'No comments provided.') . '</p>
                          </div>
                        </div>
                        
                        ' . ($vreview->confidential_comments ? '
                        <hr>
                        <div class="mb-0">
                          <h6 class="text-muted mb-2">🔒 Confidential Comments (Admin Only)</h6>
                          <div class="p-3 bg-warning bg-opacity-10 border border-warning rounded">
                            <p class="mb-0" style="white-space: pre-wrap;">' . htmlspecialchars($vreview->confidential_comments) . '</p>
                          </div>
                        </div>' : '') . '
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                      </div>
                    </div>
                  </div>
                </div>'),
                '#weight' => 999,
              ];
            }
          }
        }
        
        $version_history_html .= '
          </div>
        </div>';
      }
    }
    
    $version_badge = '';
    if ($abstract_record && $abstract_record->version_number > 1) {
      $version_badge = '<span class="badge bg-info fs-6 ms-2">Version ' . $abstract_record->version_number . ' (Latest)</span>';
    }
    
    // Display submission info
    $form['submission_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['mb-4']],
    ];

    $form['submission_info']['content'] = [
      '#markup' => Markup::create('<div class="card shadow-sm border-0">
        <div class="card-header bg-light border-bottom">
          <h5 class="mb-0">📋 Abstract Submission Details' . $version_badge . '</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-3">
              <small class="text-muted d-block mb-1">Submission ID</small>
              <span class="badge bg-primary fs-6">#' . $submission_id . '</span>
            </div>
            <div class="col-md-3">
              <small class="text-muted d-block mb-1">Submitted By</small>
              <strong>' . htmlspecialchars($submitter_name) . '</strong>
            </div>
            <div class="col-md-6">
              <small class="text-muted d-block mb-1">Email</small>
              <span>' . htmlspecialchars($submitter_email) . '</span>
            </div>
          </div>
          <div class="mt-3 pt-3 border-top">
            <small class="text-muted d-block mb-1">Abstract Title</small>
            <p class="mb-0 fw-semibold">' . htmlspecialchars($abstract_title) . '</p>
          </div>
          ' . $version_history_html . '
        </div>
      </div>'),
    ];

    // Existing reviewers
    $existing_reviews = \Drupal\avt_conference\Helper\AbstractReviewHelper::getReviewsBySubmission($submission_id);
    if (!empty($existing_reviews)) {
      $form['existing_reviewers'] = [
        '#type' => 'container',
        '#prefix' => '<div id="existing-reviewers-wrapper">',
        '#suffix' => '</div>',
        '#attributes' => ['class' => ['mb-4']],
      ];

      $form['existing_reviewers']['header'] = [
        '#markup' => '<h5 class="mb-3">👥 Currently Assigned Reviewers (' . count($existing_reviews) . ')</h5>',
      ];

      $form['existing_reviewers']['table'] = [
        '#type' => 'table',
        '#header' => [
          $this->t('Name'),
          $this->t('Email'),
          $this->t('Type'),
          $this->t('Status'),
          $this->t('Assigned'),
          $this->t('Actions'),
        ],
        '#empty' => $this->t('No reviewers assigned yet.'),
        '#attributes' => ['class' => ['table', 'table-striped', 'table-hover']],
      ];

      foreach ($existing_reviews as $review) {
        $row_key = 'review_' . $review->id;
        
        $form['existing_reviewers']['table'][$row_key]['name'] = [
          '#markup' => $review->reviewer_name,
        ];
        
        $form['existing_reviewers']['table'][$row_key]['email'] = [
          '#markup' => $review->reviewer_email,
        ];
        
        $form['existing_reviewers']['table'][$row_key]['type'] = [
          '#markup' => ucfirst(str_replace('_', ' ', $review->reviewer_type)),
        ];
        
        $form['existing_reviewers']['table'][$row_key]['status'] = [
          '#markup' => \Drupal\avt_conference\Helper\AbstractReviewHelper::formatStatusBadge($review->status),
        ];
        
        $form['existing_reviewers']['table'][$row_key]['assigned'] = [
          '#markup' => date('M j, Y', $review->assigned_at),
        ];
        
        // Action buttons based on review status
        $actions = [];
        if ($review->status === 'pending') {
          $actions[] = [
            '#type' => 'button',
            '#value' => $this->t('⏰ Send Reminder'),
            '#ajax' => [
              'callback' => '::sendReminderCallback',
              'wrapper' => 'existing-reviewers-wrapper',
            ],
            '#attributes' => [
              'class' => ['btn', 'btn-sm', 'btn-warning'],
              'data-review-id' => $review->id,
              'title' => $this->t('Send a reminder email to the reviewer'),
            ],
            '#name' => 'reminder_' . $review->id,
          ];
        } elseif ($review->status === 'completed') {
          // View Review Details button - using link styled as button to avoid form submission
          $actions[] = [
            '#type' => 'markup',
            '#markup' => '<a href="#" class="btn btn-sm btn-primary view-review-btn" data-bs-toggle="modal" data-bs-target="#reviewModal' . $review->id . '" data-review-id="' . $review->id . '" onclick="return false;" title="View review details">📋 View Review</a>',
          ];
        }
        
        $form['existing_reviewers']['table'][$row_key]['actions'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['d-flex', 'gap-1']],
          'buttons' => $actions,
        ];
        
        // Add modal for completed reviews
        if ($review->status === 'completed') {
          $recommendation_badge = '';
          switch ($review->recommendation) {
            case 'accept':
              $recommendation_badge = '<span class="badge bg-success fs-6">✅ Recommended for Acceptance</span>';
              break;
            case 'minor_revision':
              $recommendation_badge = '<span class="badge bg-warning text-dark fs-6">📝 Minor Revision Required</span>';
              break;
            case 'major_revision':
              $recommendation_badge = '<span class="badge bg-orange fs-6">📋 Major Revision Required</span>';
              break;
            case 'reject':
              $recommendation_badge = '<span class="badge bg-danger fs-6">❌ Recommended for Rejection</span>';
              break;
          }
          
          $modal_html = '
          <div class="modal fade" id="reviewModal' . $review->id . '" tabindex="-1" aria-labelledby="reviewModalLabel' . $review->id . '" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
              <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                  <div class="w-100">
                    <h5 class="modal-title mb-2" id="reviewModalLabel' . $review->id . '">📋 Review Details - ' . htmlspecialchars($review->reviewer_name) . '</h5>
                    <div class="small">
                      <strong>🎓 ' . htmlspecialchars($conference_name) . '</strong>
                      ' . ($date_display ? ' | 📅 ' . htmlspecialchars($date_display) : '') . '
                      ' . ($venue ? ' | 📍 ' . htmlspecialchars($venue) : '') . '
                    </div>
                    <div class="small mt-1">
                      <strong>Abstract:</strong> ' . htmlspecialchars($abstract_title) . '
                    </div>
                  </div>
                  <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-4">
                    <h6 class="text-muted mb-2">Reviewer Information</h6>
                    <div class="row g-3">
                      <div class="col-md-6">
                        <strong>Name:</strong> ' . htmlspecialchars($review->reviewer_name) . '
                      </div>
                      <div class="col-md-6">
                        <strong>Email:</strong> ' . htmlspecialchars($review->reviewer_email) . '
                      </div>
                      ' . ($review->reviewer_affiliation ? '
                      <div class="col-md-6">
                        <strong>Affiliation:</strong> ' . htmlspecialchars($review->reviewer_affiliation) . '
                      </div>' : '') . '
                      <div class="col-md-6">
                        <strong>Submitted:</strong> ' . ($review->updated_at ? date('M j, Y H:i', $review->updated_at) : 'N/A') . '
                      </div>
                    </div>
                  </div>
                  
                  <hr>
                  
                  <div class="mb-4">
                    <h6 class="text-muted mb-3">Overall Recommendation</h6>
                    ' . $recommendation_badge . '
                  </div>
                  
                  <hr>
                  
                  <div class="mb-4">
                    <h6 class="text-muted mb-3">Ratings</h6>
                    <div class="row g-3">
                      <div class="col-md-6">
                        <strong>Quality:</strong> <span class="badge bg-primary">' . $review->quality_rating . '/5</span>
                      </div>
                      <div class="col-md-6">
                        <strong>Originality:</strong> <span class="badge bg-primary">' . $review->originality_rating . '/5</span>
                      </div>
                      <div class="col-md-6">
                        <strong>Relevance:</strong> <span class="badge bg-primary">' . $review->relevance_rating . '/5</span>
                      </div>
                      <div class="col-md-6">
                        <strong>Clarity:</strong> <span class="badge bg-primary">' . $review->clarity_rating . '/5</span>
                      </div>
                      <div class="col-md-12">
                        <strong>Overall Rating:</strong> <span class="badge bg-success fs-6">' . $review->overall_rating . '/5</span>
                      </div>
                    </div>
                  </div>
                  
                  <hr>
                  
                  <div class="mb-4">
                    <h6 class="text-muted mb-2">Reviewer Comments</h6>
                    <div class="card">
                      <div class="card-body bg-light">
                        <p class="mb-0" style="white-space: pre-wrap;">' . htmlspecialchars($review->reviewer_comments ?: 'No comments provided.') . '</p>
                      </div>
                    </div>
                  </div>
                  
                  ' . ($review->confidential_comments ? '
                  <hr>
                  <div class="mb-3">
                    <h6 class="text-muted mb-2">🔒 Confidential Comments (Admin Only)</h6>
                    <div class="card border-warning">
                      <div class="card-body bg-warning bg-opacity-10">
                        <p class="mb-0" style="white-space: pre-wrap;">' . htmlspecialchars($review->confidential_comments) . '</p>
                      </div>
                    </div>
                  </div>
                  ' : '') . '
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
              </div>
            </div>
          </div>';
          
          $form['existing_reviewers']['review_modal_' . $review->id] = [
            '#markup' => Markup::create($modal_html),
          ];
        }
      }
      
      // Show Make Decision button - always visible (admin can decide with or without reviews)
      // Get abstract record to check if decision already made
      $database = \Drupal::database();
      $abstract_record = $database->select('avt_conference_abstract_submissions', 'a')
        ->fields('a')
        ->condition('a.webform_submission_id', $submission_id)
        ->execute()
        ->fetch();
      
      $decision_button_text = '⚖️ Make Final Decision';
      $decision_button_class = 'btn-success';
      $info_message = 'You can make the final decision with or without reviews.';
      
      // Only show decision button if NOT already accepted or rejected
      $is_final_decision = ($abstract_record->admin_decision === 'accept' || $abstract_record->admin_decision === 'reject');
      
      if ($abstract_record && $abstract_record->admin_decision && !$is_final_decision) {
        $decision_button_text = '✏️ Update Decision (' . ucfirst(str_replace('_', ' ', $abstract_record->admin_decision)) . ')';
        $decision_button_class = 'btn-warning';
        $info_message = 'Decision already made. You can update it if needed.';
      }
      
      // Check completed reviews
      $completed_reviews = array_filter($existing_reviews, function($review) {
        return $review->status === 'completed';
      });
      
      if (!empty($completed_reviews)) {
        $info_message = count($completed_reviews) . ' of ' . count($existing_reviews) . ' reviews are complete. You can now make the final decision.';
      }
      
      // Only render decision button if not final decision
      if (!$is_final_decision) {
        $form['existing_reviewers']['decision_button'] = [
          '#markup' => Markup::create('
            <div class="card border-0 shadow-sm mt-3 mb-4" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
              <div class="card-body p-4">
                <div class="row align-items-center">
                  <div class="col-md-8">
                    <h6 class="mb-2 fw-bold"><i class="bi bi-check-circle me-2"></i>Admin Decision</h6>
                    <p class="mb-0 small text-muted">' . $info_message . '</p>
                  </div>
                  <div class="col-md-4 text-end">
                    <a href="/conference-admin/abstract/' . $abstract_record->id . '/decision" class="btn ' . $decision_button_class . ' btn-lg">
                      ' . $decision_button_text . '
                    </a>
                  </div>
                </div>
              </div>
            </div>
          '),
        ];
      }
    }
    
    // If no reviewers assigned yet, still show decision button (unless already accepted/rejected)
    if (empty($existing_reviews)) {
      $database = \Drupal::database();
      $abstract_record = $database->select('avt_conference_abstract_submissions', 'a')
        ->fields('a')
        ->condition('a.webform_submission_id', $submission_id)
        ->execute()
        ->fetch();
      
      if ($abstract_record) {
        $is_final_decision = ($abstract_record->admin_decision === 'accept' || $abstract_record->admin_decision === 'reject');
        
        $decision_button_text = '⚖️ Make Final Decision';
        $decision_button_class = 'btn-success';
        $info_message = 'You can make the final decision directly without assigning reviewers.';
        
        if ($abstract_record->admin_decision && !$is_final_decision) {
          $decision_button_text = '✏️ Update Decision (' . ucfirst(str_replace('_', ' ', $abstract_record->admin_decision)) . ')';
          $decision_button_class = 'btn-warning';
          $info_message = 'Decision already made. You can update it if needed.';
        }
        
        // Only show button if not final decision
        if (!$is_final_decision) {
          $form['decision_button_no_reviewers'] = [
            '#markup' => Markup::create('
              <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
                <div class="card-body p-4">
                  <div class="row align-items-center">
                    <div class="col-md-8">
                      <h6 class="mb-2 fw-bold"><i class="bi bi-check-circle me-2"></i>Admin Decision</h6>
                      <p class="mb-0 small text-muted">' . $info_message . '</p>
                    </div>
                    <div class="col-md-4 text-end">
                      <a href="/conference-admin/abstract/' . $abstract_record->id . '/decision" class="btn ' . $decision_button_class . ' btn-lg">
                        ' . $decision_button_text . '
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            '),
            '#weight' => -50,
          ];
        }
      }
    }

    // Two-column layout wrapper
    $form['main_content'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'g-4']],
    ];

    // Left column - Reviewer forms
    $form['main_content']['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-lg-8']],
    ];

    // Only show add reviewer section if NOT accepted
    if (!$is_accepted) {
      // Dynamic reviewer section
      $form['main_content']['left_column']['reviewers_section_header'] = [
        '#markup' => '<div class="mb-3"><h5>➕ Add New Reviewers</h5></div>',
      ];

      $form['main_content']['left_column']['reviewers_container'] = [
        '#type' => 'container',
        '#prefix' => '<div id="reviewers-wrapper" class="reviewers-container">',
        '#suffix' => '</div>',
        '#tree' => TRUE,
      ];

      // Get number of reviewers to display
      $reviewer_count = $form_state->get('reviewer_count');
      if ($reviewer_count === NULL) {
        $reviewer_count = 1;
        $form_state->set('reviewer_count', $reviewer_count);
      }

      // Build reviewer fields
      for ($i = 0; $i < $reviewer_count; $i++) {
        $form['main_content']['left_column']['reviewers_container'][$i] = $this->buildReviewerFieldset($form_state, $i);
      }

      // Add more button
      $form['main_content']['left_column']['add_reviewer'] = [
        '#type' => 'button',
        '#value' => $this->t('+ Add Another Reviewer'),
        '#ajax' => [
          'callback' => '::addReviewerCallback',
          'wrapper' => 'reviewers-wrapper',
        ],
        '#attributes' => ['class' => ['btn', 'btn-success', 'mb-4', 'btn-sm'], 'style' => 'width: 210px;'],
        '#prefix' => '<div class="my-3">',
        '#suffix' => '</div>',
      ];
    }

    // Right column - Global settings (sticky) - hide if accepted
    $form['main_content']['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-lg-4']],
    ];

    if (!$is_accepted) {
      $form['main_content']['right_column']['sticky_wrapper'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['sticky-top'], 'style' => 'top: 80px;'],
      ];

      // Global settings card
      $form['main_content']['right_column']['sticky_wrapper']['settings_card'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card', 'border-primary', 'shadow-sm']],
      ];

      $form['main_content']['right_column']['sticky_wrapper']['settings_card']['header'] = [
        '#markup' => Markup::create('<div class="card-header bg-primary text-white">
          <h5 class="mb-0">⚙️ Review Settings</h5>
          <small>Settings applied to all reviewers</small>
        </div>'),
      ];

      $form['main_content']['right_column']['sticky_wrapper']['settings_card']['body'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card-body']],
      ];

      $form['main_content']['right_column']['sticky_wrapper']['settings_card']['body']['review_deadline'] = [
        '#type' => 'date',
        '#title' => $this->t('📅 Review Deadline'),
        '#description' => $this->t('Optional deadline for completing reviews.'),
        '#attributes' => ['class' => ['form-control', 'mb-3']],
      ];

      $form['main_content']['right_column']['sticky_wrapper']['settings_card']['body']['token_expiry_days'] = [
        '#type' => 'number',
        '#title' => $this->t('🔗 Link Expiry (Days)'),
        '#description' => $this->t('Days before review links expire.'),
        '#default_value' => 30,
        '#min' => 1,
        '#max' => 365,
        '#attributes' => ['class' => ['form-control', 'mb-3']],
      ];

      $form['main_content']['right_column']['sticky_wrapper']['settings_card']['body']['send_invitation'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('📧 Send invitation emails immediately'),
        '#default_value' => TRUE,
        '#attributes' => ['class' => ['form-check-input', 'mb-3']],
        '#wrapper_attributes' => ['class' => ['form-check']],
        '#description' => $this->t('<small>Emails use templates from <a href="/admin/conference/settings/email-templates" target="_blank">Email Template Settings</a></small>'),
      ];

      $form['main_content']['right_column']['sticky_wrapper']['settings_card']['body']['personal_message'] = [
        '#type' => 'textarea',
        '#title' => $this->t('💬 Personal Message'),
        '#description' => $this->t('Add a custom message to invitation emails.'),
        '#rows' => 5,
        '#placeholder' => $this->t('Enter your message here...'),
        '#attributes' => ['class' => ['form-control']],
      ];
    }

    // Actions - hide submit if accepted
    if (!$is_accepted) {
      $form['actions'] = [
        '#type' => 'actions',
        '#attributes' => ['class' => ['form-actions', 'mt-4', 'mb-5', 'pb-3']],
      ];

      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('✅ Assign Reviewers'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg']],
      ];

      $form['actions']['cancel'] = [
        '#type' => 'link',
        '#title' => $this->t('← Cancel'),
        '#url' => \Drupal\Core\Url::fromRoute('avt_conference.admin_abstracts', ['node' => $conference_id]),
        '#attributes' => ['class' => ['btn', 'btn-secondary', 'btn-lg', 'ms-2']],
      ];
    } else {
      // Show only back button for accepted abstracts
      $form['actions'] = [
        '#type' => 'actions',
        '#attributes' => ['class' => ['form-actions', 'mt-4', 'mb-5', 'pb-3', 'text-center']],
      ];

      $form['actions']['back'] = [
        '#type' => 'link',
        '#title' => $this->t('← Back to Abstracts List'),
        '#url' => \Drupal\Core\Url::fromRoute('avt_conference.admin_abstracts', ['node' => $conference_id]),
        '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg']],
      ];
    }

    // Add CSS
    $form['#attached']['library'][] = 'avt_conference/assign_reviewer_form';
    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';

    return $form;
  }

  /**
   * Build a reviewer fieldset.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param int $index
   *   The reviewer index.
   *
   * @return array
   *   Fieldset render array.
   */
  protected function buildReviewerFieldset(FormStateInterface $form_state, $index) {
    $fieldset = [
      '#type' => 'fieldset',
      '#title' => $this->t('👤 Reviewer @num', ['@num' => $index + 1]),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
      '#attributes' => ['class' => ['reviewer-fieldset', 'card', 'shadow-sm', 'mb-3', 'p-3', 'border-0']],
    ];

    $fieldset['reviewer_type'] = [
      '#type' => 'radios',
      '#title' => $this->t('Reviewer Type'),
      '#options' => [
        'user_based' => $this->t('User-based (Requires Drupal login)'),
        'link_based' => $this->t('Link-based (Email with secure token, no login required)'),
      ],
      '#default_value' => 'link_based',
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::reviewerTypeCallback',
        'wrapper' => 'reviewers-wrapper',
      ],
    ];

    // Get selected type
    $selected_type = $form_state->getValue(['reviewers_container', $index, 'reviewer_type']) ?? 'link_based';

    // User-based fields
    if ($selected_type === 'user_based') {
      $fieldset['reviewer_uid'] = [
        '#type' => 'entity_autocomplete',
        '#title' => $this->t('Select Drupal User'),
        '#target_type' => 'user',
        '#selection_settings' => [
          'include_anonymous' => FALSE,
        ],
        '#required' => TRUE,
        '#description' => $this->t('Search and select a Drupal user account.'),
      ];
    }

    // Common fields for both types
    $fieldset['reviewer_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reviewer Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $fieldset['reviewer_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#description' => $this->t('Invitation will be sent to this email.'),
    ];

    $fieldset['reviewer_affiliation'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Institution/Affiliation (Optional)'),
      '#maxlength' => 255,
    ];

    // Individual deadline override
    $fieldset['custom_deadline'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Set custom deadline for this reviewer'),
      '#default_value' => FALSE,
    ];

    $fieldset['reviewer_deadline'] = [
      '#type' => 'date',
      '#title' => $this->t('Custom Deadline'),
      '#states' => [
        'visible' => [
          ':input[name="reviewers_container[' . $index . '][custom_deadline]"]' => ['checked' => TRUE],
        ],
        'required' => [
          ':input[name="reviewers_container[' . $index . '][custom_deadline]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Remove button (except first reviewer)
    if ($index > 0) {
      $fieldset['remove'] = [
        '#type' => 'button',
        '#value' => $this->t('Remove Reviewer'),
        '#ajax' => [
          'callback' => '::removeReviewerCallback',
          'wrapper' => 'reviewers-wrapper',
        ],
        '#attributes' => ['class' => ['btn-danger']],
        '#name' => 'remove_' . $index,
      ];
    }

    return $fieldset;
  }

  /**
   * AJAX callback to add a reviewer.
   */
  public function addReviewerCallback(array &$form, FormStateInterface $form_state) {
    $reviewer_count = $form_state->get('reviewer_count');
    $form_state->set('reviewer_count', $reviewer_count + 1);
    $form_state->setRebuild();

    return $form['main_content']['left_column']['reviewers_container'];
  }

  /**
   * AJAX callback to remove a reviewer.
   */
  public function removeReviewerCallback(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    $reviewer_count = $form_state->get('reviewer_count');
    
    if ($reviewer_count > 1) {
      $form_state->set('reviewer_count', $reviewer_count - 1);
    }
    
    $form_state->setRebuild();
    return $form['main_content']['left_column']['reviewers_container'];
  }

  /**
   * AJAX callback when reviewer type changes.
   */
  public function reviewerTypeCallback(array &$form, FormStateInterface $form_state) {
    return $form['main_content']['left_column']['reviewers_container'];
  }

  /**
   * AJAX callback to send reminder email.
   */
  public function sendReminderCallback(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    $review_id = $triggering_element['#attributes']['data-review-id'];
    
    // Send reminder using the review service
    $result = $this->reviewService->sendReviewReminder($review_id);
    
    if ($result) {
      $this->messenger()->addStatus($this->t('✅ Reminder email has been sent successfully.'));
    } else {
      $this->messenger()->addError($this->t('❌ Failed to send reminder email. Please check the logs.'));
    }
    
    return $form['existing_reviewers'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $reviewers = $form_state->getValue('reviewers_container');
    $submission_id = $form_state->get('submission_id');

    // Check if reviewers data exists
    if (empty($reviewers) || !is_array($reviewers)) {
      return;
    }

    foreach ($reviewers as $index => $reviewer) {
      if (empty($reviewer['reviewer_name']) || empty($reviewer['reviewer_email'])) {
        continue;
      }

      // Check if email is already assigned
      if (\Drupal\avt_conference\Helper\AbstractReviewHelper::isReviewerAssigned($submission_id, $reviewer['reviewer_email'])) {
        $form_state->setErrorByName(
          "main_content][left_column][reviewers_container][$index][reviewer_email",
          $this->t('Reviewer @email is already assigned to this abstract.', [
            '@email' => $reviewer['reviewer_email'],
          ])
        );
      }

      // Validate user-based reviewer
      if ($reviewer['reviewer_type'] === 'user_based' && empty($reviewer['reviewer_uid'])) {
        $form_state->setErrorByName(
          "main_content][left_column][reviewers_container][$index][reviewer_uid",
          $this->t('Please select a Drupal user for user-based review.')
        );
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Prevent submission if abstract is accepted
    if ($form_state->get('is_accepted')) {
      \Drupal::messenger()->addWarning($this->t('Cannot assign reviewers to an accepted abstract.'));
      return;
    }
    
    $submission_id = $form_state->get('submission_id');
    $conference_id = $form_state->get('conference_id');
    $reviewers = $form_state->getValue('reviewers_container');
    
    // Global settings from right column card
    $settings_card = $form_state->getValue(['main_content', 'right_column', 'sticky_wrapper', 'settings_card', 'body']);
    $review_deadline = $settings_card['review_deadline'] ?? NULL;
    $review_deadline_timestamp = $review_deadline ? strtotime($review_deadline) : NULL;
    
    $token_expiry_days = $settings_card['token_expiry_days'] ?? 30;
    $send_invitation = $settings_card['send_invitation'] ?? TRUE;
    $personal_message = $settings_card['personal_message'] ?? NULL;

    $assigned_count = 0;
    $failed_count = 0;

    foreach ($reviewers as $index => $reviewer) {
      if (empty($reviewer['reviewer_name']) || empty($reviewer['reviewer_email'])) {
        continue;
      }

      // Prepare reviewer data
      $reviewer_data = [
        'reviewer_type' => $reviewer['reviewer_type'],
        'reviewer_name' => $reviewer['reviewer_name'],
        'reviewer_email' => $reviewer['reviewer_email'],
        'reviewer_affiliation' => $reviewer['reviewer_affiliation'] ?? NULL,
        'send_invitation' => $send_invitation,
        'personal_message' => $personal_message,
        'token_expiry_days' => $token_expiry_days,
      ];

      // Add user ID for user-based reviews
      if ($reviewer['reviewer_type'] === 'user_based' && !empty($reviewer['reviewer_uid'])) {
        $reviewer_data['reviewer_uid'] = $reviewer['reviewer_uid'];
      }

      // Use custom deadline or global deadline
      if (!empty($reviewer['custom_deadline']) && !empty($reviewer['reviewer_deadline'])) {
        $reviewer_data['review_deadline'] = strtotime($reviewer['reviewer_deadline']);
      } elseif ($review_deadline_timestamp) {
        $reviewer_data['review_deadline'] = $review_deadline_timestamp;
      }

      // Assign reviewer
      $review_id = $this->reviewService->assignReviewer($submission_id, $conference_id, $reviewer_data);
      
      if ($review_id) {
        $assigned_count++;
      } else {
        $failed_count++;
      }
    }

    // Display results
    if ($assigned_count > 0) {
      $this->messenger()->addStatus($this->t('Successfully assigned @count reviewer(s).', [
        '@count' => $assigned_count,
      ]));
    }

    if ($failed_count > 0) {
      $this->messenger()->addWarning($this->t('@count reviewer assignment(s) failed. Check logs for details.', [
        '@count' => $failed_count,
      ]));
    }

    // Redirect to admin dashboard
    $form_state->setRedirect('avt_conference.admin_dashboard');
  }

}
