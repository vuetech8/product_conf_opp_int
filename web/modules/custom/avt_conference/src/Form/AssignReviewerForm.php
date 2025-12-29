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

    // Get current status and decision
    $current_status = $status_info['current'];
    $current_decision = $status_info['decision'];
    $decision_comments = $status_info['decision_comments'];
    
    // Check if abstract is accepted or rejected
    $is_accepted = ($current_status === 'accepted' || $current_decision === 'accept');
    $is_rejected = ($current_status === 'rejected' || $current_decision === 'reject');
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

    $form['reviews_section']['header'] = [
      '#markup' => Markup::create('<div class="card border-0 shadow-sm">
        <div class="card-header text-white" style="background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);">
          <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">📝 Review Reports</h5>
            <span class="badge bg-white text-dark">' . $completed_count . '/' . $reviews_count . ' Completed</span>
          </div>
        </div>
        <div class="card-body p-0">'),
    ];

    if (empty($existing_reviews)) {
      $form['reviews_section']['empty'] = [
        '#markup' => '<div class="p-4 text-center text-muted">
          <i class="bi bi-inbox fs-1 d-block mb-2"></i>
          <p class="mb-0">No reviewers assigned yet.</p>
        </div>',
      ];
    } else {
      // Build reviews accordion
      $reviews_html = '<div class="accordion" id="reviewsAccordion">';
      $index = 0;
      foreach ($existing_reviews as $review) {
        $index++;
        $collapsed = $index > 1 ? 'collapsed' : '';
        $show = $index === 1 ? 'show' : '';
        
        $status_badge = \Drupal\avt_conference\Helper\AbstractReviewHelper::formatStatusBadge($review->status);
        
        $review_content = '';
        if ($review->status === 'completed') {
          // Build recommendation badge
          $rec_badge = '';
          switch ($review->recommendation) {
            case 'accept': $rec_badge = '<span class="badge bg-success">✅ Accept</span>'; break;
            case 'minor_revision': $rec_badge = '<span class="badge bg-warning text-dark">📝 Minor Revision</span>'; break;
            case 'major_revision': $rec_badge = '<span class="badge bg-orange text-white">📋 Major Revision</span>'; break;
            case 'reject': $rec_badge = '<span class="badge bg-danger">❌ Reject</span>'; break;
          }
          
          $review_content = '
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <strong>Recommendation:</strong> ' . $rec_badge . '
              </div>
              <div class="col-md-6">
                <strong>Overall Rating:</strong> <span class="badge bg-primary">' . ($review->overall_rating ?? 'N/A') . '/5</span>
              </div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-3"><small class="text-muted">Quality:</small> <span class="badge bg-secondary">' . ($review->quality_rating ?? '-') . '/5</span></div>
              <div class="col-3"><small class="text-muted">Originality:</small> <span class="badge bg-secondary">' . ($review->originality_rating ?? '-') . '/5</span></div>
              <div class="col-3"><small class="text-muted">Relevance:</small> <span class="badge bg-secondary">' . ($review->relevance_rating ?? '-') . '/5</span></div>
              <div class="col-3"><small class="text-muted">Clarity:</small> <span class="badge bg-secondary">' . ($review->clarity_rating ?? '-') . '/5</span></div>
            </div>
            ' . ($review->reviewer_comments ? '<div class="bg-light p-3 rounded mb-2"><strong>Comments:</strong><br>' . nl2br(htmlspecialchars($review->reviewer_comments)) . '</div>' : '') . '
            ' . ($review->confidential_comments ? '<div class="bg-warning bg-opacity-10 border border-warning p-3 rounded"><strong>🔒 Confidential (Admin Only):</strong><br>' . nl2br(htmlspecialchars($review->confidential_comments)) . '</div>' : '');
        } else {
          $review_content = '<p class="text-muted mb-0"><i class="bi bi-hourglass-split"></i> Review pending...</p>';
        }
        
        $reviews_html .= '
          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button ' . $collapsed . '" type="button" data-bs-toggle="collapse" data-bs-target="#review' . $review->id . '">
                <div class="d-flex justify-content-between align-items-center w-100 me-3">
                  <span><strong>' . htmlspecialchars($review->reviewer_name) . '</strong> <small class="text-muted">(' . htmlspecialchars($review->reviewer_email) . ')</small></span>
                  ' . $status_badge . '
                </div>
              </button>
            </h2>
            <div id="review' . $review->id . '" class="accordion-collapse collapse ' . $show . '" data-bs-parent="#reviewsAccordion">
              <div class="accordion-body">
                ' . $review_content . '
              </div>
            </div>
          </div>';
      }
      $reviews_html .= '</div>';
      
      $form['reviews_section']['reviews'] = [
        '#markup' => $reviews_html,
      ];
    }

    $form['reviews_section']['footer'] = [
      '#markup' => '</div></div>',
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

    // Conference info
    $form['main_content']['left_column']['conference_info'] = [
      '#markup' => Markup::create('<div class="card border-0 shadow-sm mb-4">
        <div class="card-header text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
          <h5 class="mb-0 fw-bold">🎓 Conference Details</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-12">
              <strong>' . htmlspecialchars($conference_name) . '</strong>
            </div>
            ' . ($date_display ? '<div class="col-md-6"><small class="text-muted">📅 Date:</small> ' . htmlspecialchars($date_display) . '</div>' : '') . '
            ' . ($venue ? '<div class="col-md-6"><small class="text-muted">📍 Venue:</small> ' . htmlspecialchars($venue) . '</div>' : '') . '
          </div>
        </div>
      </div>'),
    ];

    // Build submission details HTML using formatted fields from helper
    $submission_html = '<div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-light">
        <h5 class="mb-0 fw-bold">📋 Submission Details</h5>
      </div>
      <div class="card-body">
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <small class="text-muted d-block">Submission ID</small>
            <span class="badge bg-primary fs-6">#' . $submission_id . '</span>
          </div>
          <div class="col-md-4">
            <small class="text-muted d-block">Submitted By</small>
            <strong>' . htmlspecialchars($submitter_name) . '</strong>
          </div>
          <div class="col-md-4">
            <small class="text-muted d-block">Email</small>
            <span>' . htmlspecialchars($submitter_email) . '</span>
          </div>
        </div>
        <hr>';
    
    // Display all submission data using formatted fields from helper
    foreach ($formatted_fields as $field) {
      if ($field['is_long']) {
        $submission_html .= '<div class="mb-3">
          <small class="text-muted d-block mb-1">' . htmlspecialchars($field['label']) . '</small>
          <div class="bg-light p-3 rounded" style="max-height: 250px; overflow-y: auto;">' . nl2br(htmlspecialchars($field['value'])) . '</div>
        </div>';
      } else {
        $submission_html .= '<div class="mb-3">
          <small class="text-muted d-block mb-1">' . htmlspecialchars($field['label']) . '</small>
          <p class="mb-0 fw-medium">' . nl2br(htmlspecialchars($field['value'])) . '</p>
        </div>';
      }
    }
    
    $submission_html .= '</div></div>';
    
    $form['main_content']['left_column']['submission_info'] = [
      '#markup' => Markup::create($submission_html),
    ];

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

    if ($is_readonly) {
      // Show decision details (read-only)
      $decision_label = [
        'accept' => '✅ Accepted',
        'reject' => '❌ Rejected',
      ][$current_decision] ?? ucfirst($current_decision);
      
      $form['main_content']['right_column']['decision_card']['body']['decision_display'] = [
        '#markup' => Markup::create('<div class="text-center py-3">
          <h4>' . $decision_label . '</h4>
          ' . ($decision_comments ? '<p class="text-muted">' . htmlspecialchars($decision_comments) . '</p>' : '') . '
        </div>'),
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
    // Prevent submission if abstract is already decided
    if ($form_state->get('is_readonly')) {
      \Drupal::messenger()->addWarning($this->t('Cannot modify decision for an already decided abstract.'));
      return;
    }
    
    $submission_id = $form_state->get('submission_id');
    $conference_id = $form_state->get('conference_id');
    $submission = $form_state->get('webform_submission');
    
    // Get decision form values
    $decision = $form_state->getValue('decision');
    $decision_comments = $form_state->getValue('decision_comments');
    $notify_author = $form_state->getValue('notify_author');

    if (empty($decision)) {
      $this->messenger()->addError($this->t('Please select a decision.'));
      return;
    }

    // Map decision to status
    $status_map = [
      'accept' => 'accepted',
      'reject' => 'rejected',
    ];
    $new_status = $status_map[$decision] ?? 'pending';

    // Update webform submission data
    $data = $submission->getData();
    $data['admin_decision'] = $decision;
    $data['abstract_status'] = $new_status;
    $data['decision_comments'] = $decision_comments;
    $data['decision_date'] = date('Y-m-d H:i:s');
    $data['decision_admin_uid'] = \Drupal::currentUser()->id();
    
    $submission->setData($data);
    $submission->save();

    // Send email notification if requested
    if ($notify_author) {
      $this->sendDecisionNotification($submission, $decision, $decision_comments);
    }

    // Success message
    $decision_labels = [
      'accept' => 'Accepted',
      'reject' => 'Rejected',
    ];
    $this->messenger()->addStatus($this->t('Decision "@decision" has been recorded for this abstract.', [
      '@decision' => $decision_labels[$decision] ?? $decision,
    ]));

    // Redirect back to abstracts list
    $form_state->setRedirect('avt_conference.conference_abstracts', ['conference_id' => $conference_id]);
  }

  /**
   * Send decision notification email to author.
   */
  protected function sendDecisionNotification($submission, $decision, $comments) {
    $author = $submission->getOwner();
    if (!$author) {
      return;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Your Abstract';
    $author_email = $author->getEmail();
    $author_name = $author->getDisplayName();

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
