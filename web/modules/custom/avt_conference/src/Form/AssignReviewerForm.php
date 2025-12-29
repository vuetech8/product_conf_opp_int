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
    $form['#prefix'] = '<div class="container-fluid py-3">';
    $form['#suffix'] = '</div>';

    // Get abstract data using helper function
    $abstract_data = \Drupal\avt_conference\Helper\AbstractReviewHelper::getAbstractData($submission_id);
    
    if (!$abstract_data) {
      $form['error'] = [
        '#markup' => '<div class="messages messages--error">' . $this->t('Invalid submission ID.') . '</div>',
      ];
      return $form;
    }

    // Extract data from helper result
    $submission = $abstract_data['submission'];
    $data = $abstract_data['data'];
    $formatted_fields = $abstract_data['fields'];
    $meta = $abstract_data['meta'];
    $conference_info = $abstract_data['conference'];
    $status_info = $abstract_data['status'];
    
    // Common variables
    $abstract_title = $meta['title'];
    $abstract_number = $meta['abstract_number']; // Auto-generated unique ID
    $submitter_name = $meta['author_name'];
    $submitter_email = $meta['author_email'];
    $conference_name = $conference_info['title'];
    $date_display = $conference_info['date_display'];
    $venue = $conference_info['venue'];

    // Get current status and decision from custom table
    $decision_record = \Drupal\avt_conference\Helper\AbstractReviewHelper::getDecision($submission_id);
    
    // Determine status from custom decision table
    $current_decision = $decision_record ? $decision_record->decision : NULL;
    $decision_comments = $decision_record ? $decision_record->decision_comments : '';
    $presentation_type = $decision_record ? $decision_record->presentation_type : '';
    $decision_date = $decision_record ? $decision_record->changed : NULL;
    
    // Check if abstract is accepted or rejected
    $is_accepted = ($current_decision === 'accept');
    $is_rejected = ($current_decision === 'reject');
    $is_readonly = $is_accepted || $is_rejected;
    
    $form_state->set('is_accepted', $is_accepted);
    $form_state->set('is_rejected', $is_rejected);
    $form_state->set('is_readonly', $is_readonly);
    $form_state->set('webform_submission', $submission);

    // Get existing reviews
    $existing_reviews = \Drupal\avt_conference\Helper\AbstractReviewHelper::getReviewsBySubmission($submission_id);
    $completed_reviews = array_filter($existing_reviews, function($review) {
      return $review->status === 'completed';
    });

    // Header
    $header_bg = $is_accepted ? 'linear-gradient(135deg, #28a745 0%, #20c997 100%)' : ($is_rejected ? 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)' : 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)');
    $status_text = $is_accepted ? '✅ Accepted' : ($is_rejected ? '❌ Rejected' : '📋 Pending Decision');
    $status_badge_class = $is_accepted ? 'bg-success' : ($is_rejected ? 'bg-danger' : 'bg-warning text-dark');
    
    $form['header'] = [
      '#markup' => Markup::create('<div class="dashboard-header conference-admin-header" style="position: relative; text-align: center; padding: 2rem; background: ' . $header_bg . '; border-radius: 12px 12px 0 0; margin-bottom: 0;">
          <h1 style="color: #ffffff !important; margin: 0 0 0.5rem 0; font-size: 1.75rem; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.3);">📄 Abstract Details</h1>
          <p style="color: #ffffff !important; margin: 0; font-size: 1rem; text-shadow: 1px 1px 2px rgba(0,0,0,0.3);">' . htmlspecialchars($abstract_title) . '</p>
          ' . ($abstract_number ? '<p style="color: #ffffff !important; margin: 0.5rem 0 0 0; font-size: 0.9rem; text-shadow: 1px 1px 2px rgba(0,0,0,0.3);"><strong>Abstract No:</strong> ' . htmlspecialchars($abstract_number) . '</p>' : '') . '
      </div>'),
      '#weight' => -100,
    ];

    // Action bar below header
    $form['action_bar'] = [
      '#markup' => Markup::create('<div class="d-flex justify-content-between align-items-center p-3 mb-4 bg-light border" style="border-radius: 0 0 12px 12px; border-top: none !important;">
        <a href="/conference-admin/conference/' . $conference_id . '/abstracts" class="btn btn-outline-secondary">← Back to List</a>
        <span class="badge ' . $status_badge_class . '" style="font-size: 1rem; padding: 0.5rem 1rem;">' . $status_text . '</span>
      </div>'),
      '#weight' => -99,
    ];

    // Status notice for accepted/rejected
    if ($is_readonly) {
      $alert_class = $is_accepted ? 'alert-success' : 'alert-danger';
      $icon = $is_accepted ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
      $title = $is_accepted ? '✅ Abstract Accepted' : '❌ Abstract Rejected';
      $message = $is_accepted 
        ? 'This abstract has been accepted. The decision is final.'
        : 'This abstract has been rejected. The decision is final.';
      
      $form['readonly_notice'] = [
        '#markup' => Markup::create('<div class="alert ' . $alert_class . ' mb-4" role="alert">
          <div class="d-flex align-items-center">
            <i class="bi ' . $icon . ' fs-3 me-3"></i>
            <div>
              <h5 class="mb-1">' . $title . '</h5>
              <p class="mb-0">' . $message . '</p>
              ' . ($decision_comments ? '<p class="mb-0 mt-2"><strong>Admin Comments:</strong> ' . htmlspecialchars($decision_comments) . '</p>' : '') . '
            </div>
          </div>
        </div>'),
        '#weight' => -95,
      ];
    }

    // ==================== REVIEWS SECTION (Full Width) ====================
    $reviews_count = count($existing_reviews);
    $completed_count = count($completed_reviews);
    
    $form['reviews_section'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['mb-4']],
      '#weight' => -80,
    ];

    // Build the entire reviews section as one complete HTML block
    $reviews_section_html = '<div class="card border-0 shadow-sm">
      <div class="card-header text-white" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-bold">📝 Review Reports</h5>
          <span class="badge bg-white text-dark">' . $completed_count . '/' . $reviews_count . ' Completed</span>
        </div>
      </div>
      <div class="card-body">';

    if (empty($existing_reviews)) {
      $reviews_section_html .= '<div class="p-4 text-center text-muted">
          <i class="bi bi-inbox fs-1 d-block mb-2"></i>
          <p class="mb-0">No reviewers assigned yet.</p>
        </div>';
    } else {
      // Build reviews accordion - all collapsed by default
      $reviews_section_html .= '<div class="accordion" id="reviewsAccordion">';
      $index = 0;
      foreach ($existing_reviews as $review) {
        $index++;
        $collapsed = 'collapsed';  // All items collapsed by default
        $show = '';  // None expanded by default
        $aria_expanded = 'false';
        
        // Status badge based on status and recommendation
        $status_display = '';
        if ($review->status === 'completed') {
          $recommendation_badges = [
            'accept' => '<span class="badge bg-success">✅ Accepted</span>',
            'reject' => '<span class="badge bg-danger">❌ Rejected</span>',
            'decline' => '<span class="badge bg-secondary">🚫 Declined</span>',
          ];
          $status_display = $recommendation_badges[$review->recommendation] ?? '<span class="badge bg-success">✅ Completed</span>';
        } elseif ($review->status === 'declined') {
          $status_display = '<span class="badge bg-secondary">🚫 Declined</span>';
        } else {
          $status_display = \Drupal\avt_conference\Helper\AbstractReviewHelper::formatStatusBadge($review->status);
        }
        
        $review_content = '';
        if ($review->status === 'completed' && $review->recommendation !== 'decline') {
          // Recommendation display
          $rec_display = match($review->recommendation) {
            'accept' => '<span class="badge bg-success fs-6 px-3 py-2">✅ Accept - Ready for presentation</span>',
            'reject' => '<span class="badge bg-danger fs-6 px-3 py-2">❌ Reject - Does not meet standards</span>',
            default => '<span class="badge bg-secondary fs-6 px-3 py-2">' . ucfirst($review->recommendation ?? 'N/A') . '</span>',
          };
          
          $review_content = '
            <div class="mb-4">
              <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #198754; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Recommendation</label>
              <div class="mt-2">' . $rec_display . '</div>
            </div>';
          
          // Overall Marks
          if (!empty($review->overall_marks)) {
            $review_content .= '
            <div class="mb-4">
              <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #0d6efd; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Overall Marks</label>
              <div class="mt-2">
                <span class="fs-3 fw-bold text-primary">' . number_format($review->overall_marks, 1) . '</span>
                <span class="text-muted fs-5">/10</span>
                <span class="ms-2 fs-5">⭐</span>
              </div>
            </div>';
          } else {
            $review_content .= '
            <div class="mb-4">
              <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #0d6efd; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Overall Marks</label>
              <div class="mt-2"><span class="text-muted fst-italic">Not provided</span></div>
            </div>';
          }
          
          // Detailed Feedback
          if (!empty($review->reviewer_comments)) {
            $review_content .= '
            <div class="mb-4">
              <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #17a2b8; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Detailed Feedback</label>
              <div class="mt-2 p-3 bg-light rounded border" style="white-space: pre-wrap;">' . htmlspecialchars($review->reviewer_comments) . '</div>
            </div>';
          } else {
            $review_content .= '
            <div class="mb-4">
              <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #17a2b8; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Detailed Feedback</label>
              <div class="mt-2"><span class="text-muted fst-italic">No feedback provided</span></div>
            </div>';
          }
          
          // Submitted timestamp
          $review_content .= '
            <div class="text-muted small border-top pt-3 mt-3">
              <i class="bi bi-clock"></i> Submitted on ' . ($review->reviewed_at ? date('F j, Y, g:i a', $review->reviewed_at) : 'N/A') . '
            </div>';
        } elseif ($review->status === 'declined' || $review->recommendation === 'decline') {
          // Declined review
          if (!empty($review->decline_reason)) {
            $review_content = '
            <div class="mb-4">
              <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #ffc107; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Reason for Declining</label>
              <div class="mt-2 p-3 bg-warning bg-opacity-10 rounded border border-warning" style="white-space: pre-wrap;">' . htmlspecialchars($review->decline_reason) . '</div>
            </div>';
          } else {
            $review_content = '<div class="alert alert-secondary mb-0"><i class="bi bi-info-circle me-2"></i>The reviewer declined to review this abstract.</div>';
          }
        } else {
          $review_content = '<p class="text-muted mb-0"><i class="bi bi-hourglass-split"></i> Review pending...</p>';
        }
        
        $reviews_section_html .= '
          <div class="accordion-item mb-2">
            <h2 class="accordion-header" id="heading' . $review->id . '">
              <button class="accordion-button ' . $collapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' . $review->id . '" aria-expanded="' . $aria_expanded . '" aria-controls="collapse' . $review->id . '">
                <div class="d-flex justify-content-between align-items-center w-100 me-3">
                  <div class="d-flex flex-column">
                    <span class="fw-semibold">' . htmlspecialchars($review->reviewer_name) . '</span>
                    <small class="text-muted">' . htmlspecialchars($review->reviewer_email) . '</small>
                  </div>
                  ' . $status_display . '
                </div>
              </button>
            </h2>
            <div id="collapse' . $review->id . '" class="accordion-collapse collapse ' . $show . '" aria-labelledby="heading' . $review->id . '" data-bs-parent="#reviewsAccordion">
              <div class="accordion-body">
                ' . $review_content . '
              </div>
            </div>
          </div>';
      }
      $reviews_section_html .= '</div>';
    }
    
    $reviews_section_html .= '</div></div>';
    
    $form['reviews_section']['content'] = [
      '#markup' => Markup::create($reviews_section_html),
    ];

    // ==================== TWO COLUMN LAYOUT ====================
    $form['main_content'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'g-4']],
      '#weight' => 0,
    ];

    // LEFT COLUMN - Abstract Details
    $form['main_content']['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-lg-7']],
    ];

    // Build submission details using webform submission view builder (same as reviewer form)
    $form['main_content']['left_column']['submission_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'mb-4','admin-abstract-view']],
    ];
    
    $form['main_content']['left_column']['submission_info']['header'] = [
      '#markup' => '<div class="card-header bg-light"><h5 class="mb-0 fw-bold">📋 Submission Details</h5></div>',
    ];
    
    $form['main_content']['left_column']['submission_info']['body_start'] = [
      '#markup' => '<div class="card-body submission-details p-4">
        <div class="row g-3 mb-3 pb-3 border-bottom">
          <div class="col-md-4">
            <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #0d6efd; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Submission ID</label>
            <div class="mt-1"><span class="badge bg-primary fs-6">#' . $submission_id . '</span></div>
          </div>
          <div class="col-md-4">
            <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #198754; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Submitted By</label>
            <div class="mt-1 fw-semibold">' . htmlspecialchars($submitter_name) . '</div>
          </div>
          <div class="col-md-4">
            <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #17a2b8; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Email</label>
            <div class="mt-1">' . htmlspecialchars($submitter_email) . '</div>
          </div>
        </div>',
    ];
    
    // Render webform submission using Drupal's view builder
    $form['main_content']['left_column']['submission_info']['submission_view'] = \Drupal::entityTypeManager()
      ->getViewBuilder('webform_submission')
      ->view($submission, 'default');
    
    $form['main_content']['left_column']['submission_info']['body_end'] = [
      '#markup' => '</div>',
    ];
    
    // Attach CSS library for submission styling
    $form['#attached']['library'][] = 'avt_conference/abstract-review-admin';

    // Export PDF button
    $pdf_url = Url::fromRoute('avt_conference.abstract_export_pdf', ['abstract_id' => $submission_id])->toString();
    $form['main_content']['left_column']['export_pdf'] = [
      '#markup' => Markup::create('<div class="text-center">
        <a href="' . $pdf_url . '" class="btn btn-danger" target="_blank">
          📄 Export to PDF
        </a>
      </div>'),
    ];

    // RIGHT COLUMN - Decision Form
    $form['main_content']['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-lg-5']],
    ];

    $form['main_content']['right_column']['decision_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow-sm', 'sticky-top'], 'style' => 'top: 20px;'],
    ];

    $decision_header_bg = $is_readonly 
      ? ($is_accepted ? 'linear-gradient(135deg, #28a745 0%, #20c997 100%)' : 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)')
      : 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)';
    
    $form['main_content']['right_column']['decision_card']['header'] = [
      '#markup' => Markup::create('<div class="card-header text-white" style="background: ' . $decision_header_bg . ';">
        <h5 class="mb-0 fw-bold">⚖️ ' . ($is_readonly ? 'Decision Made' : 'Make Final Decision') . '</h5>
      </div>'),
    ];

    $form['main_content']['right_column']['decision_card']['body'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card-body']],
    ];

    // Check if edit mode is requested via URL parameter
    $request = \Drupal::request();
    $is_edit_mode = $request->query->get('edit_decision') === '1';
    
    // presentation_type and decision_date are already set from custom table above
    
    if ($is_readonly && !$is_edit_mode) {
      // Show decision details (read-only) with improved layout
      $decision_icon = $is_accepted ? '✅' : '❌';
      $decision_text = $is_accepted ? 'Accepted' : 'Rejected';
      $decision_bg = $is_accepted ? 'bg-success' : 'bg-danger';
      $decision_border = $is_accepted ? 'border-success' : 'border-danger';
      
      // Format decision date from custom table (Unix timestamp)
      $decision_date_formatted = $decision_date ? date('F j, Y, g:i a', $decision_date) : NULL;
      
      // Presentation type labels
      $presentation_labels = \Drupal\avt_conference\Helper\AbstractReviewHelper::getPresentationTypeLabels();
      $presentation_display = $presentation_labels[$presentation_type] ?? 'Not Assigned';
      
      // Build edit URL
      $edit_url = \Drupal\Core\Url::fromRoute('avt_conference.assign_reviewer', [
        'submission_id' => $submission_id,
        'conference_id' => $conference_id,
      ], ['query' => ['edit_decision' => '1']])->toString();
      
      $decision_html = '
        <div class="text-center py-4">
          <div class="mb-3">
            <span style="font-size: 4rem;">' . $decision_icon . '</span>
          </div>
          <h3 class="mb-3 fw-bold">' . $decision_text . '</h3>
          <span class="badge ' . $decision_bg . ' fs-5 px-4 py-2 mb-3">' . $decision_icon . ' ' . $decision_text . '</span>
        </div>';
      
      // Show presentation type if accepted
      if ($is_accepted) {
        $type_badge_class = !empty($presentation_type) ? 'bg-info' : 'bg-warning';
        $decision_html .= '
        <div class="border-top pt-3 mt-3">
          <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #6c757d; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Type of Presentation</label>
          <div class="mt-2">
            <span class="badge ' . $type_badge_class . ' fs-6 px-3 py-2">🎤 ' . htmlspecialchars($presentation_display) . '</span>
          </div>
        </div>';
      }
      
      // Show comments if available
      if (!empty($decision_comments)) {
        $decision_html .= '
        <div class="border-top pt-3 mt-3">
          <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #6c757d; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Comments to Author</label>
          <div class="mt-2 p-3 bg-light rounded border ' . $decision_border . '" style="white-space: pre-wrap;">' . htmlspecialchars($decision_comments) . '</div>
        </div>';
      }
      
      // Show decision date if available
      if ($decision_date_formatted) {
        $decision_html .= '
        <div class="text-muted small border-top pt-3 mt-3 text-center">
          <i class="bi bi-calendar-check"></i> Decision made on ' . $decision_date_formatted . '
        </div>';
      }
      
      // Add edit button
      $decision_html .= '
        <div class="border-top pt-3 mt-3 text-center">
          <a href="' . $edit_url . '" class="btn btn-outline-primary">
            ✏️ Edit Decision
          </a>
        </div>';
      
      $form['main_content']['right_column']['decision_card']['body']['decision_display'] = [
        '#markup' => Markup::create($decision_html),
      ];
    } elseif ($is_edit_mode) {
      // Edit mode - show form with existing values
      $form['main_content']['right_column']['decision_card']['body']['edit_notice'] = [
        '#markup' => '<div class="alert alert-info mb-3"><strong>📝 Edit Mode:</strong> You are editing a previously submitted decision.</div>',
      ];
      
      $form['main_content']['right_column']['decision_card']['body']['decision'] = [
        '#type' => 'select',
        '#title' => $this->t('🎯 Final Decision'),
        '#options' => [
          '' => '- Select Decision -',
          'accept' => '✅ Accept',
          'reject' => '❌ Reject',
        ],
        '#required' => TRUE,
        '#default_value' => $current_decision ?? '',
        '#attributes' => ['class' => ['form-select', 'form-select-lg', 'mb-3']],
      ];
      
      $form['main_content']['right_column']['decision_card']['body']['presentation_type'] = [
        '#type' => 'select',
        '#title' => $this->t('🎤 Type of Presentation'),
        '#options' => [
          '' => '- Select Presentation Type -',
          'poster' => 'Poster Presentation',
          'oral' => 'Oral Contributory',
          'plenary' => 'Plenary',
          'other' => 'Other',
        ],
        '#default_value' => $presentation_type ?? '',
        '#attributes' => ['class' => ['form-select', 'mb-3']],
        '#states' => [
          'visible' => [
            ':input[name="decision"]' => ['value' => 'accept'],
          ],
        ],
      ];

      $form['main_content']['right_column']['decision_card']['body']['decision_comments'] = [
        '#type' => 'textarea',
        '#title' => $this->t('💬 Comments to Author'),
        '#description' => $this->t('These comments will be sent to the author.'),
        '#rows' => 4,
        '#default_value' => $decision_comments,
        '#attributes' => ['class' => ['form-control', 'mb-3'], 'placeholder' => 'Enter your feedback...'],
      ];

      $form['main_content']['right_column']['decision_card']['body']['notify_author'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('📧 Send email notification to author'),
        '#default_value' => FALSE,
        '#attributes' => ['class' => ['form-check-input']],
        '#wrapper_attributes' => ['class' => ['form-check', 'mb-3']],
      ];
      
      // Hidden field to indicate edit mode
      $form['main_content']['right_column']['decision_card']['body']['is_edit_mode'] = [
        '#type' => 'hidden',
        '#value' => '1',
      ];

      $form['main_content']['right_column']['decision_card']['body']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('💾 Update Decision'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['btn', 'btn-success', 'btn-lg', 'w-100', 'mb-2']],
      ];
      
      // Cancel link
      $cancel_url = \Drupal\Core\Url::fromRoute('avt_conference.assign_reviewer', [
        'submission_id' => $submission_id,
        'conference_id' => $conference_id,
      ])->toString();
      
      $form['main_content']['right_column']['decision_card']['body']['cancel'] = [
        '#markup' => '<a href="' . $cancel_url . '" class="btn btn-outline-secondary w-100">❌ Cancel</a>',
      ];
    } else {
      // Decision form fields
      $form['main_content']['right_column']['decision_card']['body']['decision'] = [
        '#type' => 'select',
        '#title' => $this->t('🎯 Final Decision'),
        '#options' => [
          '' => '- Select Decision -',
          'accept' => '✅ Accept',
          'reject' => '❌ Reject',
        ],
        '#required' => TRUE,
        '#default_value' => $current_decision ?? '',
        '#attributes' => ['class' => ['form-select', 'form-select-lg', 'mb-3']],
      ];
      
      $form['main_content']['right_column']['decision_card']['body']['presentation_type'] = [
        '#type' => 'select',
        '#title' => $this->t('🎤 Type of Presentation'),
        '#options' => [
          '' => '- Select Presentation Type -',
          'poster' => 'Poster Presentation',
          'oral' => 'Oral Contributory',
          'plenary' => 'Plenary',
          'other' => 'Other',
        ],
        '#default_value' => '',
        '#attributes' => ['class' => ['form-select', 'mb-3']],
        '#states' => [
          'visible' => [
            ':input[name="decision"]' => ['value' => 'accept'],
          ],
        ],
      ];

      $form['main_content']['right_column']['decision_card']['body']['decision_comments'] = [
        '#type' => 'textarea',
        '#title' => $this->t('💬 Comments to Author'),
        '#description' => $this->t('These comments will be sent to the author.'),
        '#rows' => 4,
        '#default_value' => $decision_comments,
        '#attributes' => ['class' => ['form-control', 'mb-3'], 'placeholder' => 'Enter your feedback...'],
      ];

      $form['main_content']['right_column']['decision_card']['body']['notify_author'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('📧 Send email notification to author'),
        '#default_value' => TRUE,
        '#attributes' => ['class' => ['form-check-input']],
        '#wrapper_attributes' => ['class' => ['form-check', 'mb-3']],
      ];

      $form['main_content']['right_column']['decision_card']['body']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('✅ Submit Decision'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['btn', 'btn-success', 'btn-lg', 'w-100']],
      ];
    }

    // Add CSS and JS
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
    // Check if we're in edit mode
    $is_edit_mode = $form_state->getValue('is_edit_mode') === '1';
    
    // Prevent submission if abstract is already decided (unless in edit mode)
    if ($form_state->get('is_readonly') && !$is_edit_mode) {
      \Drupal::messenger()->addWarning($this->t('Cannot modify decision for an already decided abstract.'));
      return;
    }
    
    $submission_id = $form_state->get('submission_id');
    $conference_id = $form_state->get('conference_id');
    $submission = $form_state->get('webform_submission');
    
    // Get decision form values
    $decision = $form_state->getValue('decision');
    $decision_comments = $form_state->getValue('decision_comments');
    $presentation_type = $form_state->getValue('presentation_type');
    $notify_author = $form_state->getValue('notify_author');

    if (empty($decision)) {
      $this->messenger()->addError($this->t('Please select a decision.'));
      return;
    }

    // Save decision to custom table
    $admin_uid = \Drupal::currentUser()->id();
    \Drupal\avt_conference\Helper\AbstractReviewHelper::saveDecision(
      $submission_id,
      $conference_id,
      $decision,
      $presentation_type,
      $decision_comments,
      $admin_uid,
      $notify_author
    );

    // Also update webform submission status for backward compatibility
    $status_map = [
      'accept' => 'accepted',
      'reject' => 'rejected',
    ];
    $new_status = $status_map[$decision] ?? 'pending';
    
    $data = $submission->getData();
    $data['abstract_status'] = $new_status;
    $submission->setData($data);
    $submission->save();

    // Send email notification if requested
    if ($notify_author) {
      $this->sendDecisionNotification($submission, $decision, $decision_comments, $presentation_type);
    }

    // Success message
    $decision_labels = [
      'accept' => 'Accepted',
      'reject' => 'Rejected',
    ];
    $action_text = $is_edit_mode ? 'updated' : 'recorded';
    $this->messenger()->addStatus($this->t('Decision "@decision" has been @action for this abstract.', [
      '@decision' => $decision_labels[$decision] ?? $decision,
      '@action' => $action_text,
    ]));

    // Redirect back to the same page to show the updated decision
    $form_state->setRedirect('avt_conference.assign_reviewer', [
      'submission_id' => $submission_id,
      'conference_id' => $conference_id,
    ]);
  }

  /**
   * Send decision notification email to author.
   */
  protected function sendDecisionNotification($submission, $decision, $comments, $presentation_type = '') {
    $author = $submission->getOwner();
    if (!$author) {
      return;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Your Abstract';
    $author_email = $author->getEmail();
    $author_name = $author->getDisplayName();
    
    // Presentation type labels
    $presentation_labels = [
      'poster' => 'Poster Presentation',
      'oral' => 'Oral Contributory',
      'plenary' => 'Plenary',
      'other' => 'Other',
    ];
    $presentation_display = $presentation_labels[$presentation_type] ?? '';

    $decision_messages = [
      'accept' => [
        'subject' => 'Congratulations! Your Abstract Has Been Accepted',
        'status' => 'ACCEPTED ✅',
        'message' => 'We are pleased to inform you that your abstract has been accepted for the conference.',
      ],
      'reject' => [
        'subject' => 'Abstract Submission Decision',
        'status' => 'NOT ACCEPTED',
        'message' => 'After careful review, we regret to inform you that your abstract has not been accepted for the conference.',
      ],
    ];

    $msg = $decision_messages[$decision] ?? $decision_messages['reject'];

    $body = "Dear {$author_name},\n\n";
    $body .= "Regarding your abstract: \"{$abstract_title}\"\n\n";
    $body .= "Decision: {$msg['status']}\n\n";
    $body .= "{$msg['message']}\n\n";
    
    // Include presentation type for accepted abstracts
    if ($decision === 'accept' && !empty($presentation_display)) {
      $body .= "Type of Presentation: {$presentation_display}\n\n";
    }
    
    if (!empty($comments)) {
      $body .= "Comments from the committee:\n{$comments}\n\n";
    }
    
    $body .= "If you have any questions, please contact the conference organizers.\n\n";
    $body .= "Best regards,\nConference Committee";

    try {
      $mailManager = \Drupal::service('plugin.manager.mail');
      $params = [
        'subject' => $msg['subject'],
        'body' => $body,
      ];
      $mailManager->mail('avt_conference', 'abstract_decision', $author_email, 'en', $params, NULL, TRUE);
      \Drupal::messenger()->addStatus(t('Notification email sent to @email', ['@email' => $author_email]));
    } catch (\Exception $e) {
      \Drupal::logger('avt_conference')->error('Failed to send decision email: @error', ['@error' => $e->getMessage()]);
    }
  }

}
