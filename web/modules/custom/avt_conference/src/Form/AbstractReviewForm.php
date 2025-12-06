<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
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
    // Load review data
    $review = NULL;
    
    if ($token) {
      // Token-based access
      $review_data = AbstractReviewHelper::validateReviewToken($token);
      if (!$review_data) {
        $form['error'] = [
          '#markup' => '<div class="messages messages--error">' . 
            $this->t('Invalid or expired review link. Please contact the conference administrator.') . 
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
          '#markup' => '<div class="messages messages--error">' . 
            $this->t('Access denied. You do not have permission to review this abstract.') . 
            '</div>',
        ];
        return $form;
      }
    }

    if (!$review) {
      $form['error'] = [
        '#markup' => '<div class="messages messages--error">' . 
          $this->t('Review not found.') . 
          '</div>',
      ];
      return $form;
    }

    // Check if already completed
    if ($review->status === 'completed') {
      $form['completed_message'] = [
        '#markup' => '<div class="messages messages--status">' . 
          $this->t('You have already submitted your review for this abstract on @date.', [
            '@date' => date('F j, Y', $review->reviewed_at),
          ]) . 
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

    // Load submission data
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($review->submission_id);
    
    if (!$submission) {
      $form['error'] = [
        '#markup' => '<div class="messages messages--error">' . $this->t('Submission not found.') . '</div>',
      ];
      return $form;
    }

    $data = $submission->getData();

    // Abstract information section
    $form['abstract_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Abstract Information'),
      '#collapsible' => FALSE,
    ];

    $form['abstract_info']['title'] = [
      '#markup' => '<h3>' . ($data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $review->submission_id) . '</h3>',
    ];

    if (!empty($data['authors'])) {
      $form['abstract_info']['authors'] = [
        '#markup' => '<p><strong>' . $this->t('Authors:') . '</strong> ' . $data['authors'] . '</p>',
      ];
    }

    if (!empty($data['abstract'])) {
      $form['abstract_info']['abstract'] = [
        '#type' => 'item',
        '#title' => $this->t('Abstract'),
        '#markup' => '<div style="padding: 15px; background: #f5f5f5; border-left: 3px solid #0074bd;">' . 
          nl2br(htmlspecialchars($data['abstract'])) . 
          '</div>',
      ];
    }

    // Show deadline if set
    if ($review->review_deadline) {
      $form['deadline_notice'] = [
        '#markup' => '<div class="messages messages--warning">' . 
          AbstractReviewHelper::formatDeadline($review->review_deadline) . 
          '</div>',
      ];
    }

    // Rating criteria section
    $form['ratings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Review Criteria'),
      '#description' => $this->t('Please rate each criterion on a scale of 1 to 5, where 1 is the lowest and 5 is the highest.'),
      '#collapsible' => FALSE,
    ];

    $rating_options = [
      1 => '1 - Poor',
      2 => '2 - Fair',
      3 => '3 - Good',
      4 => '4 - Very Good',
      5 => '5 - Excellent',
    ];

    $form['ratings']['quality_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Quality of Research'),
      '#description' => $this->t('Assess the overall quality, rigor, and soundness of the research methodology.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#attributes' => ['class' => ['rating-scale']],
    ];

    $form['ratings']['originality_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Originality & Innovation'),
      '#description' => $this->t('Evaluate the novelty and innovative aspects of the work.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#attributes' => ['class' => ['rating-scale']],
    ];

    $form['ratings']['relevance_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Relevance to Conference'),
      '#description' => $this->t('Rate how well the abstract aligns with the conference themes and scope.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#attributes' => ['class' => ['rating-scale']],
    ];

    $form['ratings']['clarity_rating'] = [
      '#type' => 'radios',
      '#title' => $this->t('Clarity & Presentation'),
      '#description' => $this->t('Assess how clearly the abstract is written and presented.'),
      '#options' => $rating_options,
      '#required' => TRUE,
      '#attributes' => ['class' => ['rating-scale']],
    ];

    // Overall recommendation
    $form['recommendation'] = [
      '#type' => 'radios',
      '#title' => $this->t('Overall Recommendation'),
      '#options' => [
        'accept' => $this->t('Accept - Ready for presentation'),
        'minor_revision' => $this->t('Minor Revision Required - Accept with small changes'),
        'major_revision' => $this->t('Major Revision Required - Significant improvements needed'),
        'reject' => $this->t('Reject - Does not meet conference standards'),
      ],
      '#required' => TRUE,
      '#attributes' => ['class' => ['recommendation-options']],
    ];

    // Comments section
    $form['comments'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Detailed Feedback'),
      '#collapsible' => FALSE,
    ];

    $form['comments']['reviewer_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Comments for Authors'),
      '#description' => $this->t('Provide constructive feedback that will be shared with the authors. Focus on strengths and areas for improvement.'),
      '#rows' => 8,
      '#required' => TRUE,
      '#placeholder' => $this->t('Enter your detailed feedback here...'),
    ];

    $form['comments']['confidential_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Confidential Comments (For Organizers Only)'),
      '#description' => $this->t('Optional comments that will only be visible to conference organizers and will not be shared with authors.'),
      '#rows' => 4,
      '#placeholder' => $this->t('Enter any confidential notes here...'),
    ];

    // Reviewer information (for link-based reviews)
    if ($review->reviewer_type === 'link_based') {
      $form['reviewer_info'] = [
        '#type' => 'details',
        '#title' => $this->t('Your Information'),
        '#open' => TRUE,
      ];

      $form['reviewer_info']['reviewer_name_display'] = [
        '#type' => 'item',
        '#title' => $this->t('Name'),
        '#markup' => $review->reviewer_name,
      ];

      $form['reviewer_info']['reviewer_email_display'] = [
        '#type' => 'item',
        '#title' => $this->t('Email'),
        '#markup' => $review->reviewer_email,
      ];
    }

    // Decline option
    $form['decline_section'] = [
      '#type' => 'details',
      '#title' => $this->t('Unable to Review?'),
      '#open' => FALSE,
    ];

    $form['decline_section']['decline_reason'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reason for Declining (Optional)'),
      '#description' => $this->t('If you cannot complete this review, please provide a brief reason.'),
      '#rows' => 3,
    ];

    $form['decline_section']['decline_button'] = [
      '#type' => 'submit',
      '#value' => $this->t('Decline Review'),
      '#submit' => ['::declineReview'],
      '#attributes' => ['class' => ['button', 'button--danger']],
      '#limit_validation_errors' => [['decline_reason']],
    ];

    // Actions
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Review'),
      '#button_type' => 'primary',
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
      'confidential_comments' => $form_state->getValue('confidential_comments'),
      'review_duration' => $review_duration,
    ];

    // Submit review
    $result = $this->reviewService->submitReview($review_id, $review_data);

    if ($result) {
      $this->messenger()->addStatus($this->t('Thank you! Your review has been submitted successfully.'));
      
      // Redirect based on reviewer type
      $review = $form_state->get('review');
      if ($review->reviewer_type === 'user_based') {
        $form_state->setRedirect('avt_conference.reviewer_dashboard');
      } else {
        // For link-based, reload the same page to show completion message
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
      $this->messenger()->addStatus($this->t('Your decision to decline this review has been recorded. Thank you for informing us.'));
      
      // Redirect
      $review = $form_state->get('review');
      if ($review->reviewer_type === 'user_based') {
        $form_state->setRedirect('avt_conference.reviewer_dashboard');
      } else {
        $form_state->setRebuild();
      }
    } else {
      $this->messenger()->addError($this->t('An error occurred. Please try again.'));
    }
  }

}
