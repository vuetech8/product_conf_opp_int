<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\avt_conference\Service\AbstractReviewService;
use Drupal\avt_conference\Helper\AbstractReviewHelper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for submitting abstract reviews with ratings and comments.
 * 
 * Supports both user-based and link-based (token) authentication.
 * Includes multi-criteria ratings (Quality, Originality, Relevance, Clarity).
 */
class AbstractReviewForm extends FormBase {

  /**
   * The abstract review service.
   *
   * @var \Drupal\avt_conference\Service\AbstractReviewService
   */
  protected $reviewService;

  /**
   * Constructs an AbstractReviewForm object.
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
    return 'avt_conference_abstract_review_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $abstract_id = NULL, $token = NULL) {
    // Check if we should show success page
    $show_success = $form_state->get('show_success');
    $success_type = $form_state->get('success_type');
    
    if ($show_success) {
      return $this->buildSuccessPage($form, $success_type);
    }
    
    // Load review data
    $review = NULL;
    $review_id = NULL;
    
    if ($token) {
      // Token-based access
      $review_data = AbstractReviewHelper::validateReviewToken($token);
      if (!$review_data) {
        $form['error'] = [
          '#markup' => '<div class="alert alert-danger" role="alert">' . 
            '<h4 class="alert-heading">Invalid Review Link</h4>' .
            '<p>' . $this->t('This review link is invalid or has expired. Please contact the conference administrator for assistance.') . '</p>' .
            '</div>',
        ];
        return $form;
      }
      $review = (object) $review_data;
      $review_id = $review->id;
    } elseif ($abstract_id) {
      // User-based access - lookup review by abstract_id and current user
      $current_user = \Drupal::currentUser();
      
      // Find the review assignment for this abstract and user
      $database = \Drupal::database();
      $review_data = $database->select('avt_conference_abstract_reviews', 'r')
        ->fields('r')
        ->condition('r.submission_id', $abstract_id)
        ->condition('r.reviewer_uid', $current_user->id())
        ->execute()
        ->fetchObject();
      
      if (!$review_data) {
        $form['error'] = [
          '#markup' => '<div class="alert alert-danger" role="alert">' . 
            '<h4 class="alert-heading">Review Not Found</h4>' .
            '<p>' . $this->t('You do not have a review assignment for this abstract.') . '</p>' .
            '</div>',
        ];
        return $form;
      }
      
      $review = $review_data;
      $review_id = $review->id;
    }

    if (!$review) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger" role="alert">' . 
          '<h4 class="alert-heading">Review Not Found</h4>' .
          '<p>' . $this->t('The requested review could not be found.') . '</p>' .
          '</div>',
      ];
      return $form;
    }

    // Get the abstract submission - submission_id now directly references webform_submission
    // The intermediate avt_conference_abstract_submissions table has been removed
    $webform_submission_id = $review->submission_id;

    // Load submission data using the webform_submission_id
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($webform_submission_id);
    
    if (!$submission) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger" role="alert">' . 
          '<h4 class="alert-heading">Submission Not Found</h4>' .
          '<p>' . $this->t('The webform submission could not be found.') . '</p>' .
          '</div>',
      ];
      return $form;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id;

    // Get comprehensive abstract data using helper (same as admin form)
    $abstract_data = \Drupal\avt_conference\Helper\AbstractReviewHelper::getAbstractData($webform_submission_id);
    $formatted_fields = $abstract_data ? $abstract_data['fields'] : [];
    $meta = $abstract_data ? $abstract_data['meta'] : [];

    // Load conference data
    $conference = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->load($review->conference_id);
    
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

    // Add custom CSS for the layout
    $form['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
          .review-layout { display: flex; gap: 20px; margin-top: 20px; }
          .review-left { flex: 0 0 45%; }
          .review-right { flex: 1; }
          @media (max-width: 992px) {
            .review-layout { flex-direction: column; }
            .review-left { flex: 1; }
          }
          .abstract-details { position: sticky; top: 20px; }
          .criteria-accordion details { margin-bottom: 15px; border: 1px solid #dee2e6; border-radius: 8px; overflow: hidden; }
          .criteria-accordion summary { padding: 15px; background: #f8f9fa; cursor: pointer; font-weight: 600; list-style: none; }
          .criteria-accordion summary::-webkit-details-marker { display: none; }
          .criteria-accordion summary::before { content: "▶ "; display: inline-block; transition: transform 0.3s; }
          .criteria-accordion details[open] summary::before { transform: rotate(90deg); }
          .criteria-accordion .criteria-content { padding: 20px; background: white; }
          .criteria-accordion .form-item { margin: 15px 0; }
          .form-radios { padding: 10px 0; }
          .form-radios .form-item { margin: 8px 0; }
          .form-radios label { display: block; padding: 12px 15px; margin: 0; border: 1px solid #dee2e6; border-radius: 6px; cursor: pointer; transition: all 0.2s; }
          .form-radios label:hover { background: #f8f9fa; }
          .form-radios input[type="radio"]:checked + label, .form-radios label:has(input[type="radio"]:checked) { background: #e3f2fd; border-color: #2196f3; font-weight: 600; }
          .card-body { padding: 20px !important; }
          .card-body .form-item { margin-bottom: 15px; }
          .card-body .description { margin-top: 8px; margin-bottom: 8px; }
          
          /* Webform submission view styling */
          .abstract-details .webform-submission-data { border: none !important; }
          .abstract-details .webform-submission-data .form-item { margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid #e9ecef; }
          .abstract-details .webform-submission-data .form-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
          .abstract-details .webform-submission-data label,
          .abstract-details .webform-submission-data .form-item__label,
          .abstract-details .webform-submission-data .field__label { 
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            margin-bottom: 0.5rem;
            padding-bottom: 0.25rem;
            border-bottom: 2px solid #0d6efd;
            width: fit-content;
          }
          .abstract-details .webform-submission-data .field__item,
          .abstract-details .webform-submission-data .form-item__value,
          .abstract-details .webform-submission-data .webform-element { 
            font-size: 1rem;
            color: #212529;
            line-height: 1.6;
          }
          .abstract-details .webform-submission-data .field__items { padding-left: 0; list-style: none; }
          .abstract-details .webform-submission-data .field--type-string-long .field__item { white-space: pre-wrap; }
          
          /* Empty value styling */
          .abstract-details .webform-submission-data .field__item:empty::after,
          .abstract-details .webform-submission-data .form-item__value:empty::after { 
            content: "Not provided"; 
            color: #adb5bd; 
            font-style: italic; 
          }
        ',
      ],
      'review_form_styles',
    ];

    // Add Bootstrap container wrapper with custom layout
    $form['#prefix'] = '<div class="container-fluid px-4 py-3">';
    $form['#suffix'] = '</div>';

    // Header with conference info
    $form['header'] = [
      '#markup' => Markup::create('<div class="card mb-3 border-0 shadow-sm">
        <div class="card-header text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
          <h4 class="mb-2">📝 Submit Abstract Review</h4>
          <div class="small">
            <strong>🎓 ' . htmlspecialchars($conference_name) . '</strong>
            ' . ($date_display ? ' | 📅 ' . htmlspecialchars($date_display) : '') . '
            ' . ($venue ? ' | 📍 ' . htmlspecialchars($venue) : '') . '
          </div>
          <div class="small mt-1">
            <strong>Reviewer:</strong> ' . htmlspecialchars($review->reviewer_name) . ' (' . htmlspecialchars($review->reviewer_email) . ')
          </div>
        </div>
      </div>'),
      '#weight' => -100,
    ];

    // Check if already completed
    if ($review->status === 'completed') {
      // Load submission for abstract details
      $submission = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($review->submission_id);
      $reviewed_date = $review->reviewed_at ?? $review->updated_at ?? time();
      
      $form['completed_message'] = [
        '#markup' => '<div class="alert alert-success mb-3" role="alert">' . 
          '<h4 class="alert-heading">✅ Review Already Submitted</h4>' .
          '<p class="mb-0">' . $this->t('You have already submitted your review for this abstract on @date.', [
            '@date' => date('F j, Y', $reviewed_date),
          ]) . '</p>' .
          '</div>',
        '#weight' => -50,
      ];
      
      // Two-column layout
      $form['layout_start'] = [
        '#markup' => '<div class="review-layout">',
        '#weight' => -40,
      ];
      
      // LEFT SIDE - Abstract Details
      $form['left_column'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['review-left']],
        '#weight' => -30,
      ];
      
      $form['left_column']['abstract_card'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['abstract-details']],
      ];

      $form['left_column']['abstract_card']['header'] = [
        '#markup' => '<div class="card shadow-sm"><div class="card-header bg-light"><h5 class="mb-0">📋 Abstract Information</h5></div><div class="card-body">',
      ];

      // Render webform submission using Drupal's view builder
      if ($submission) {
        $form['left_column']['abstract_card']['submission_view'] = \Drupal::entityTypeManager()
          ->getViewBuilder('webform_submission')
          ->view($submission, 'default');
      }

      $form['left_column']['abstract_card']['footer'] = [
        '#markup' => '</div></div>',
      ];
      
      // RIGHT SIDE - Submitted Review
      $form['right_column'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['review-right']],
        '#weight' => -20,
      ];
      
      $form['right_column']['review_summary'] = $this->buildReviewSummary($review);
      
      // Close layout
      $form['layout_end'] = [
        '#markup' => '</div>',
        '#weight' => -10,
      ];
      
      return $form;
    }

    // Store review ID
    $form_state->set('review_id', $review_id);
    $form_state->set('review', $review);
    $form_state->set('start_time', time());

    // Show deadline if set
    $deadline_html = '';
    if ($review->review_deadline) {
      $days_remaining = floor(($review->review_deadline - time()) / 86400);
      $alert_class = $days_remaining <= 3 ? 'alert-danger' : ($days_remaining <= 7 ? 'alert-warning' : 'alert-info');
      
      $deadline_html = '<div class="alert ' . $alert_class . ' mb-3" role="alert">' . 
        '<strong>⏰ Review Deadline:</strong> ' . date('F j, Y', $review->review_deadline) . 
        ' (' . $days_remaining . ' day' . ($days_remaining != 1 ? 's' : '') . ' remaining)' .
        '</div>';
    }

    // Two-column layout container
    $form['layout_start'] = [
      '#markup' => Markup::create($deadline_html . '<div class="review-layout">'),
      '#weight' => -90,
    ];

    // LEFT SIDE - Abstract Details
    $form['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['review-left']],
      '#weight' => -80,
    ];

    // Use Drupal's built-in webform submission view
    $form['left_column']['abstract_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['abstract-details']],
    ];

    $form['left_column']['abstract_card']['header'] = [
      '#markup' => '<div class="card shadow-sm"><div class="card-header bg-light"><h5 class="mb-0">📋 Abstract Information</h5></div><div class="card-body">',
    ];

    // Render webform submission using Drupal's view builder
    $form['left_column']['abstract_card']['submission_view'] = \Drupal::entityTypeManager()
      ->getViewBuilder('webform_submission')
      ->view($submission, 'default');

    $form['left_column']['abstract_card']['footer'] = [
      '#markup' => '</div></div>',
    ];

    // RIGHT SIDE - Review Form
    $form['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['review-right']],
      '#weight' => -70,
    ];

    // Overall Recommendation (MANDATORY)
    $form['right_column']['recommendation'] = [
      '#type' => 'radios',
      '#title' => $this->t('Overall Recommendation'),
      '#title_display' => 'before',
      '#options' => [
        'accept' => $this->t('✅ Accept - Ready for presentation'),
        'reject' => $this->t('❌ Reject - Does not meet standards'),
        'decline' => $this->t('🚫 Decline to Review - Cannot review this abstract'),
      ],
      '#required' => TRUE,
      '#prefix' => '<div class="card mb-3 shadow-sm">
        <div class="card-header bg-success text-white">
          <h5 class="mb-0">💡 Overall Recommendation <span class="badge bg-warning text-dark">Required</span></h5>
        </div>
        <div class="card-body">',
      '#suffix' => '</div></div>',
    ];

    // Decline reason (shown only when decline is selected)
    $form['right_column']['decline_reason_wrapper'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="recommendation"]' => ['value' => 'decline'],
        ],
      ],
    ];
    $form['right_column']['decline_reason_wrapper']['decline_reason'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reason for Declining'),
      '#description' => $this->t('Please briefly explain why you cannot review this abstract.'),
      '#rows' => 3,
      '#required' => FALSE,
      '#states' => [
        'required' => [
          ':input[name="recommendation"]' => ['value' => 'decline'],
        ],
      ],
      '#prefix' => '<div class="card mb-3 shadow-sm border-warning">
        <div class="card-header bg-warning text-dark">
          <h5 class="mb-0">📝 Decline Reason <span class="badge bg-danger">Required when declining</span></h5>
        </div>
        <div class="card-body">',
      '#suffix' => '</div></div>',
    ];

    // Detailed Feedback (shown only for accept/reject, hidden for decline)
    $form['right_column']['feedback_wrapper'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#states' => [
        'invisible' => [
          ':input[name="recommendation"]' => ['value' => 'decline'],
        ],
      ],
    ];
    $form['right_column']['feedback_wrapper']['reviewer_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Detailed Feedback'),
      '#description' => $this->t('Provide constructive feedback for the authors. Focus on strengths and areas for improvement.'),
      '#rows' => 6,
      '#required' => FALSE,
      '#placeholder' => $this->t('Enter your detailed feedback here (optional)...'),
      '#prefix' => '<div class="card mb-3 shadow-sm">
        <div class="card-header bg-info text-white">
          <h5 class="mb-0">💬 Detailed Feedback <span class="badge bg-secondary">Optional</span></h5>
        </div>
        <div class="card-body">',
      '#suffix' => '</div></div>',
    ];

    // Overall Marks (shown only for accept/reject, hidden for decline)
    $form['right_column']['marks_wrapper'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#states' => [
        'invisible' => [
          ':input[name="recommendation"]' => ['value' => 'decline'],
        ],
      ],
    ];
    $form['right_column']['marks_wrapper']['overall_marks'] = [
      '#type' => 'number',
      '#title' => $this->t('Overall Marks (1-10)'),
      '#description' => $this->t('Rate this abstract from 1 to 10. Decimals allowed (e.g., 7.5, 8.2).'),
      '#min' => 1,
      '#max' => 10,
      '#step' => 0.1,
      '#required' => FALSE,
      '#placeholder' => $this->t('e.g., 7.5'),
      '#prefix' => '<div class="card mb-3 shadow-sm">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">⭐ Overall Marks <span class="badge bg-secondary">Optional</span></h5>
        </div>
        <div class="card-body">',
      '#suffix' => '</div></div>',
    ];

    // Actions
    $form['right_column']['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['d-grid', 'gap-2', 'mb-3']],
    ];

    $form['right_column']['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('✅ Submit Review'),
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg', 'w-100']],
    ];

    // Close layout
    $form['layout_end'] = [
      '#markup' => Markup::create('</div>'),
      '#weight' => 100,
    ];

    // Add CSS/JS
    $form['#attached']['library'][] = 'avt_conference/abstract_review_form';

    return $form;
  }

  /**
   * Build review summary display.
   *
   * @param object $review
   *   The review object.
   *
   * @return array
   *   Render array.
   */
  protected function buildReviewSummary($review) {
    $summary = [
      '#type' => 'container',
    ];

    // Card wrapper
    $summary['card_start'] = [
      '#markup' => '<div class="card shadow-sm"><div class="card-header bg-success text-white"><h5 class="mb-0">📝 Your Submitted Review</h5></div><div class="card-body">',
    ];

    // Recommendation
    $recommendation_badges = [
      'accept' => '<span class="badge bg-success fs-6 px-3 py-2">✅ Accept - Ready for presentation</span>',
      'reject' => '<span class="badge bg-danger fs-6 px-3 py-2">❌ Reject - Does not meet standards</span>',
      'decline' => '<span class="badge bg-secondary fs-6 px-3 py-2">🚫 Declined to Review</span>',
    ];
    
    $summary['recommendation'] = [
      '#markup' => '<div class="mb-4">
        <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #198754; display: inline-block; padding-bottom: 3px;">Recommendation</label>
        <div class="mt-2">' . ($recommendation_badges[$review->recommendation] ?? $review->recommendation) . '</div>
      </div>',
    ];

    // For accept/reject, show marks and feedback (even if empty)
    if ($review->recommendation !== 'decline') {
      // Overall marks
      $marks_value = !empty($review->overall_marks) 
        ? '<span class="fs-4 fw-bold text-primary">' . number_format($review->overall_marks, 1) . '</span><span class="text-muted">/10</span><span class="ms-2">⭐</span>'
        : '<span class="text-muted fst-italic">Not provided</span>';
      
      $summary['marks'] = [
        '#markup' => '<div class="mb-4">
          <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #0d6efd; display: inline-block; padding-bottom: 3px;">Overall Marks</label>
          <div class="mt-2">' . $marks_value . '</div>
        </div>',
      ];

      // Feedback
      $feedback_value = !empty($review->reviewer_comments) 
        ? '<div class="p-3 bg-light rounded border" style="white-space: pre-wrap;">' . htmlspecialchars($review->reviewer_comments) . '</div>'
        : '<span class="text-muted fst-italic">No feedback provided</span>';
      
      $summary['comments'] = [
        '#markup' => '<div class="mb-4">
          <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #17a2b8; display: inline-block; padding-bottom: 3px;">Detailed Feedback</label>
          <div class="mt-2">' . $feedback_value . '</div>
        </div>',
      ];
    }

    // Decline reason if available
    if (!empty($review->decline_reason)) {
      $summary['decline_reason'] = [
        '#markup' => '<div class="mb-4">
          <label class="form-label text-muted text-uppercase small fw-bold" style="border-bottom: 2px solid #ffc107; display: inline-block; padding-bottom: 3px;">Reason for Declining</label>
          <div class="mt-2 p-3 bg-warning bg-opacity-10 rounded border border-warning" style="white-space: pre-wrap;">' . 
            htmlspecialchars($review->decline_reason) . 
          '</div>
        </div>',
      ];
    }

    // Submitted date
    $reviewed_at = $review->reviewed_at ?? $review->updated_at ?? time();
    $summary['submitted_date'] = [
      '#markup' => '<div class="text-muted small border-top pt-3 mt-3">
        <i class="bi bi-clock"></i> Submitted on ' . date('F j, Y, g:i a', $reviewed_at) . '
      </div>',
    ];

    // Card close
    $summary['card_end'] = [
      '#markup' => '</div></div>',
    ];

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $recommendation = $form_state->getValue('recommendation');
    
    if (empty($recommendation)) {
      $form_state->setErrorByName('recommendation', $this->t('Please select an overall recommendation.'));
      return;
    }
    
    // If declining, require a reason
    if ($recommendation === 'decline') {
      // Get nested value from decline_reason_wrapper
      $decline_reason_wrapper = $form_state->getValue('decline_reason_wrapper');
      $decline_reason = $decline_reason_wrapper['decline_reason'] ?? '';
      if (empty(trim($decline_reason))) {
        $form_state->setErrorByName('decline_reason_wrapper][decline_reason', $this->t('Please provide a reason for declining this review.'));
      }
    }
    
    // Validate overall_marks if provided
    $marks_wrapper = $form_state->getValue('marks_wrapper');
    $overall_marks = $marks_wrapper['overall_marks'] ?? NULL;
    if (!empty($overall_marks)) {
      if ($overall_marks < 1 || $overall_marks > 10) {
        $form_state->setErrorByName('marks_wrapper][overall_marks', $this->t('Overall marks must be between 1 and 10.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $review_id = $form_state->get('review_id');
    $start_time = $form_state->get('start_time');
    $review_duration = time() - $start_time;
    $recommendation = $form_state->getValue('recommendation');

    // Handle decline separately
    if ($recommendation === 'decline') {
      $decline_reason_wrapper = $form_state->getValue('decline_reason_wrapper');
      $decline_reason = $decline_reason_wrapper['decline_reason'] ?? '';
      $result = $this->reviewService->declineReview($review_id, $decline_reason);
      
      if ($result) {
        $review = $form_state->get('review');
        if ($review->reviewer_type === 'user_based') {
          $this->messenger()->addStatus($this->t('Your decision to decline this review has been recorded. Thank you for informing us.'));
          $form_state->setRedirect('avt_conference.reviewer_my_abstracts');
        } else {
          $form_state->set('show_success', TRUE);
          $form_state->set('success_type', 'declined');
          $form_state->setRebuild();
        }
      } else {
        $this->messenger()->addError($this->t('An error occurred. Please try again.'));
      }
      return;
    }

    // Prepare review data for accept/reject
    $feedback_wrapper = $form_state->getValue('feedback_wrapper');
    $marks_wrapper = $form_state->getValue('marks_wrapper');
    
    // Debug logging to check what values are received
    \Drupal::logger('avt_conference')->notice('Review submission debug - feedback_wrapper: @feedback, marks_wrapper: @marks', [
      '@feedback' => print_r($feedback_wrapper, TRUE),
      '@marks' => print_r($marks_wrapper, TRUE),
    ]);
    
    $review_data = [
      'recommendation' => $recommendation,
      'reviewer_comments' => $feedback_wrapper['reviewer_comments'] ?? '',
      'overall_marks' => $marks_wrapper['overall_marks'] ?? NULL,
      'review_duration' => $review_duration,
    ];
    
    \Drupal::logger('avt_conference')->notice('Review data being submitted: @data', [
      '@data' => print_r($review_data, TRUE),
    ]);

    // Submit review
    $result = $this->reviewService->submitReview($review_id, $review_data);

    if ($result) {
      // Redirect based on reviewer type
      $review = $form_state->get('review');
      if ($review->reviewer_type === 'user_based') {
        $this->messenger()->addStatus($this->t('Thank you! Your review has been submitted successfully.'));
        $form_state->setRedirect('avt_conference.reviewer_my_abstracts');
      } else {
        // For link-based, show success page
        $form_state->set('show_success', TRUE);
        $form_state->set('success_type', 'submitted');
        $form_state->setRebuild();
      }
    } else {
      $this->messenger()->addError($this->t('An error occurred while submitting your review. Please try again or contact the administrator.'));
    }
  }

  /**
   * Submit handler for declining a review.
   * @deprecated Use recommendation='decline' instead.
   */
  public function declineReview(array &$form, FormStateInterface $form_state) {
    $review_id = $form_state->get('review_id');
    $decline_reason = $form_state->getValue('decline_reason');

    $result = $this->reviewService->declineReview($review_id, $decline_reason);

    if ($result) {
      // Redirect based on reviewer type
      $review = $form_state->get('review');
      if ($review->reviewer_type === 'user_based') {
        $this->messenger()->addStatus($this->t('Your decision to decline this review has been recorded. Thank you for informing us.'));
        $form_state->setRedirect('avt_conference.reviewer_my_abstracts');
      } else {
        // For link-based, show success page
        $form_state->set('show_success', TRUE);
        $form_state->set('success_type', 'declined');
        $form_state->setRebuild();
      }
    } else {
      $this->messenger()->addError($this->t('An error occurred. Please try again.'));
    }
  }

  /**
   * Build success page after review submission or decline.
   */
  private function buildSuccessPage(array &$form, $success_type) {
    $form['#prefix'] = '<div class="container-fluid px-4 py-5">';
    $form['#suffix'] = '</div>';

    if ($success_type === 'submitted') {
      $form['success'] = [
        '#markup' => Markup::create('
          <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-6">
              <div class="card border-0 shadow-lg">
                <div class="card-header text-white text-center py-4" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                  <div class="mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-check-circle-fill" viewBox="0 0 16 16">
                      <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                    </svg>
                  </div>
                  <h2 class="mb-0">✅ Review Submitted Successfully!</h2>
                </div>
                <div class="card-body p-5 text-center">
                  <p class="lead mb-4">Thank you for taking the time to review this abstract.</p>
                  <div class="alert alert-success border-0" role="alert">
                    <h5 class="alert-heading"><strong>📨 What happens next?</strong></h5>
                    <hr class="my-3">
                    <p class="mb-2">✓ Your detailed review has been recorded in our system</p>
                    <p class="mb-2">✓ The conference organizers will review your feedback</p>
                    <p class="mb-2">✓ Authors will receive your constructive comments</p>
                    <p class="mb-0">✓ You will be notified of the final decision</p>
                  </div>
                  <div class="mt-4 p-4 bg-light rounded">
                    <p class="mb-0 text-muted">
                      <strong>Important:</strong> This review link is now inactive. If you need to make any changes, 
                      please contact the conference administrator.
                    </p>
                  </div>
                </div>
                <div class="card-footer bg-white text-center py-3">
                  <p class="mb-0 text-muted"><small>Thank you for contributing to the academic community! 🎓</small></p>
                </div>
              </div>
            </div>
          </div>
        '),
      ];
    } elseif ($success_type === 'declined') {
      $form['success'] = [
        '#markup' => Markup::create('
          <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-6">
              <div class="card border-0 shadow-lg">
                <div class="card-header text-white text-center py-4" style="background: linear-gradient(135deg, #0891b2 0%, #06b6d4 100%);">
                  <div class="mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-info-circle-fill" viewBox="0 0 16 16">
                      <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.47l-.451-.081.082-.381 2.29-.287zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/>
                    </svg>
                  </div>
                  <h2 class="mb-0">📋 Review Declined</h2>
                </div>
                <div class="card-body p-5 text-center">
                  <p class="lead mb-4">Your decision to decline this review has been recorded.</p>
                  <div class="alert alert-info border-0" role="alert">
                    <h5 class="alert-heading"><strong>✓ Successfully Declined</strong></h5>
                    <hr class="my-3">
                    <p class="mb-2">Thank you for informing us about your unavailability</p>
                    <p class="mb-2">The conference organizers have been notified</p>
                    <p class="mb-0">We will assign this abstract to another reviewer</p>
                  </div>
                  <div class="mt-4 p-4 bg-light rounded">
                    <p class="mb-0 text-muted">
                      <strong>Note:</strong> We appreciate you taking the time to let us know. 
                      We hope to work with you in future conferences.
                    </p>
                  </div>
                </div>
                <div class="card-footer bg-white text-center py-3">
                  <p class="mb-0 text-muted"><small>Thank you for your time and consideration! 🙏</small></p>
                </div>
              </div>
            </div>
          </div>
        '),
      ];
    }

    return $form;
  }

}
