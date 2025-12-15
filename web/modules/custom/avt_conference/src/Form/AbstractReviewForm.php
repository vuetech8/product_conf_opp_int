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
  public function buildForm(array $form, FormStateInterface $form_state, $review_id = NULL, $token = NULL) {
    // Check if we should show success page
    $show_success = $form_state->get('show_success');
    $success_type = $form_state->get('success_type');
    
    if ($show_success) {
      return $this->buildSuccessPage($form, $success_type);
    }
    
    // Load review data
    $review = NULL;
    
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
    } elseif ($review_id) {
      // User-based access
      $review = $this->reviewService->getReviewById($review_id);
      
      // Verify user has permission
      $current_user = \Drupal::currentUser();
      if ($review->reviewer_type === 'user_based' && $review->reviewer_uid != $current_user->id()) {
        $form['error'] = [
          '#markup' => '<div class="alert alert-danger" role="alert">' . 
            '<h4 class="alert-heading">Access Denied</h4>' .
            '<p>' . $this->t('You do not have permission to review this abstract.') . '</p>' .
            '</div>',
        ];
        return $form;
      }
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

    // Load submission data
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($review->submission_id);
    
    if (!$submission) {
      $form['error'] = [
        '#markup' => '<div class="alert alert-danger" role="alert">' . 
          '<h4 class="alert-heading">Submission Not Found</h4>' .
          '<p>' . $this->t('The abstract submission could not be found.') . '</p>' .
          '</div>',
      ];
      return $form;
    }

    $data = $submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id;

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

    // Add Bootstrap container wrapper
    $form['#prefix'] = '<div class="container-fluid px-4 py-3">';
    $form['#suffix'] = '</div>';

    // Header with conference info
    $form['header'] = [
      '#markup' => Markup::create('<div class="card mb-4 border-0 shadow-sm">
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
      $form['completed_message'] = [
        '#markup' => '<div class="alert alert-success" role="alert">' . 
          '<h4 class="alert-heading">✅ Review Already Submitted</h4>' .
          '<p>' . $this->t('You have already submitted your review for this abstract on @date.', [
            '@date' => date('F j, Y', $review->submitted_at),
          ]) . '</p>' .
          '</div>',
      ];
      
      // Show submitted review
      $form['submitted_review'] = $this->buildReviewSummary($review);
      
      return $form;
    }

    // Store review ID
    $form_state->set('review_id', $review_id);
    $form_state->set('review', $review);
    $form_state->set('start_time', time());

    // Abstract information section with better styling
    $form['abstract_info'] = [
      '#type' => 'markup',
      '#markup' => Markup::create('<div class="card mb-4 shadow-sm">
        <div class="card-header bg-light">
          <h5 class="mb-0">📋 Abstract Information</h5>
        </div>
        <div class="card-body">
          <h3 class="text-primary mb-3">' . htmlspecialchars($abstract_title) . '</h3>' .
          (!empty($data['authors']) ? '<p class="mb-3"><strong>Authors:</strong> <span class="text-muted">' . htmlspecialchars($data['authors']) . '</span></p>' : '') .
          (!empty($data['abstract']) ? '
          <div class="mb-0">
            <strong class="d-block mb-2">Abstract:</strong>
            <div class="p-3 bg-light border-start border-primary border-4" style="border-width: 4px !important;">
              ' . nl2br(htmlspecialchars($data['abstract'])) . '
            </div>
          </div>' : '') . '
        </div>
      </div>'),
      '#weight' => -90,
    ];

    // Show deadline if set
    if ($review->review_deadline) {
      $days_remaining = floor(($review->review_deadline - time()) / 86400);
      $alert_class = $days_remaining <= 3 ? 'alert-danger' : ($days_remaining <= 7 ? 'alert-warning' : 'alert-info');
      
      $form['deadline_notice'] = [
        '#markup' => Markup::create('<div class="alert ' . $alert_class . ' mb-4" role="alert">' . 
          '<strong>⏰ Review Deadline:</strong> ' . date('F j, Y', $review->review_deadline) . 
          ' (' . $days_remaining . ' day' . ($days_remaining != 1 ? 's' : '') . ' remaining)' .
          '</div>'),
        '#weight' => -80,
      ];
    }

    // Rating criteria section with Bootstrap cards - Two Column Layout
    $form['ratings'] = [
      '#type' => 'markup',
      '#markup' => Markup::create('<div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">⭐ Review Criteria</h5>
          <small>Please rate each criterion on a scale of 1 to 5</small>
        </div>
        <div class="card-body">
          <div class="row">'),
      '#weight' => 0,
    ];

    $rating_options = [
      1 => '1 - Poor',
      2 => '2 - Fair',
      3 => '3 - Good',
      4 => '4 - Very Good',
      5 => '5 - Excellent',
    ];

    $form['quality_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Quality of Research'),
      '#description' => $this->t('Assess the overall quality, rigor, and soundness of the research methodology.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#prefix' => '<div class="col-md-6"><div class="mb-4 p-3 bg-light rounded">',
      '#suffix' => '</div></div>',
      '#weight' => 1,
    ];

    $form['originality_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Originality & Innovation'),
      '#description' => $this->t('Evaluate the novelty and innovative aspects of the work.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#prefix' => '<div class="col-md-6"><div class="mb-4 p-3 bg-light rounded">',
      '#suffix' => '</div></div>',
      '#weight' => 2,
    ];

    $form['relevance_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Relevance to Conference'),
      '#description' => $this->t('Rate how well the abstract aligns with the conference themes and scope.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#prefix' => '<div class="col-md-6"><div class="mb-4 p-3 bg-light rounded">',
      '#suffix' => '</div></div>',
      '#weight' => 3,
    ];

    $form['clarity_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Clarity & Presentation'),
      '#description' => $this->t('Assess how clearly the abstract is written and presented.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#prefix' => '<div class="col-md-6"><div class="mb-4 p-3 bg-light rounded">',
      '#suffix' => '</div></div></div></div></div>',
      '#weight' => 4,
    ];

    // Overall recommendation with better styling
    $form['recommendation'] = [
      '#type' => 'radios',
      '#title' => $this->t('Overall Recommendation'),
      '#options' => [
        'accept' => $this->t('✅ Accept - Ready for presentation'),
        'minor_revision' => $this->t('📝 Minor Revision Required - Accept with small changes'),
        'major_revision' => $this->t('📋 Major Revision Required - Significant improvements needed'),
        'reject' => $this->t('❌ Reject - Does not meet conference standards'),
      ],
      '#required' => TRUE,
      '#prefix' => '<div class="card mb-4 shadow-sm">
        <div class="card-header bg-success text-white">
          <h5 class="mb-0">💡 Overall Recommendation</h5>
        </div>
        <div class="card-body">
          <div class="p-3">',
      '#suffix' => '</div></div></div>',
      '#weight' => 5,
    ];

    // Comments section with Bootstrap cards
    $form['comments_section'] = [
      '#type' => 'markup',
      '#markup' => Markup::create('<div class="card mb-4 shadow-sm">
        <div class="card-header bg-info text-white">
          <h5 class="mb-0">💬 Detailed Feedback</h5>
        </div>
        <div class="card-body">'),
      '#weight' => 6,
    ];

    $form['reviewer_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Comments for Authors'),
      '#description' => $this->t('Provide constructive feedback that will be shared with the authors. Focus on strengths and areas for improvement.'),
      '#rows' => 8,
      '#required' => TRUE,
      '#placeholder' => $this->t('Enter your detailed feedback here...'),
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="mb-4">',
      '#suffix' => '</div></div></div>',
      '#weight' => 7,
    ];

    // Decline option with better styling
    $form['decline_section'] = [
      '#type' => 'details',
      '#title' => $this->t('❓ Unable to Review?'),
      '#open' => FALSE,
      '#attributes' => ['class' => ['card', 'border-danger', 'mb-4']],
      '#weight' => 9,
    ];

    $form['decline_section']['decline_reason'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reason for Declining (Optional)'),
      '#description' => $this->t('If you cannot complete this review, please provide a brief reason.'),
      '#rows' => 3,
      '#attributes' => ['class' => ['form-control']],
    ];

    $form['decline_section']['decline_button'] = [
      '#type' => 'submit',
      '#value' => $this->t('Decline Review'),
      '#submit' => ['::declineReview'],
      '#attributes' => ['class' => ['btn', 'btn-danger', 'btn-sm']],
      '#limit_validation_errors' => [['decline_reason']],
    ];

    // Actions with Bootstrap styling
    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['d-grid', 'gap-2', 'd-md-flex', 'justify-content-md-end', 'mt-4', 'mb-4']],
      '#weight' => 10,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('✅ Submit Review'),
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg', 'px-5']],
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
      '#type' => 'fieldset',
      '#title' => $this->t('Your Submitted Review'),
    ];

    $summary['ratings_table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Criterion'), $this->t('Rating')],
      '#rows' => [
        [$this->t('Quality of Research'), AbstractReviewHelper::formatStarRating($review->quality_rating)],
        [$this->t('Originality & Innovation'), AbstractReviewHelper::formatStarRating($review->originality_rating)],
        [$this->t('Relevance to Conference'), AbstractReviewHelper::formatStarRating($review->relevance_rating)],
        [$this->t('Clarity & Presentation'), AbstractReviewHelper::formatStarRating($review->clarity_rating)],
        ['<strong>' . $this->t('Overall Rating') . '</strong>', '<strong>' . AbstractReviewHelper::formatStarRating($review->overall_rating) . '</strong>'],
      ],
    ];

    $summary['recommendation'] = [
      '#markup' => '<p><strong>' . $this->t('Recommendation:') . '</strong> ' . 
        AbstractReviewHelper::formatRecommendationBadge($review->recommendation) . 
        '</p>',
    ];

    if ($review->reviewer_comments) {
      $summary['comments'] = [
        '#type' => 'item',
        '#title' => $this->t('Your Comments'),
        '#markup' => '<div style="padding: 10px; background: #f5f5f5; border: 1px solid #ddd;">' . 
          nl2br(htmlspecialchars($review->reviewer_comments)) . 
          '</div>',
      ];
    }

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validate that at least one rating is provided
    $ratings = [
      'quality_rating',
      'originality_rating',
      'relevance_rating',
      'clarity_rating',
    ];

    $has_rating = FALSE;
    foreach ($ratings as $rating) {
      if ($form_state->getValue($rating)) {
        $has_rating = TRUE;
        break;
      }
    }

    if (!$has_rating) {
      $form_state->setErrorByName('ratings', $this->t('Please provide at least one rating.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $review_id = $form_state->get('review_id');
    $start_time = $form_state->get('start_time');
    $review_duration = time() - $start_time;

    // Prepare review data
    $review_data = [
      'quality_rating' => $form_state->getValue('quality_rating'),
      'originality_rating' => $form_state->getValue('originality_rating'),
      'relevance_rating' => $form_state->getValue('relevance_rating'),
      'clarity_rating' => $form_state->getValue('clarity_rating'),
      'recommendation' => $form_state->getValue('recommendation'),
      'reviewer_comments' => $form_state->getValue('reviewer_comments'),
      'review_duration' => $review_duration,
    ];

    // Submit review
    $result = $this->reviewService->submitReview($review_id, $review_data);

    if ($result) {
      // Redirect based on reviewer type
      $review = $form_state->get('review');
      if ($review->reviewer_type === 'user_based') {
        $this->messenger()->addStatus($this->t('Thank you! Your review has been submitted successfully.'));
        $form_state->setRedirect('avt_conference.reviewer_dashboard');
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
        $form_state->setRedirect('avt_conference.reviewer_dashboard');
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
