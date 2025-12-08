<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\InvokeCommand;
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

    // Header
    $form['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 Assign Reviewers</h1>
          <p>' . htmlspecialchars($abstract_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Display submission info
    $form['submission_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
    ];

    $form['submission_info']['content'] = [
      '#markup' => '<div class="card">
        <div class="card-body">
          <h5 class="card-title">📋 Abstract Information</h5>
          <div class="row">
            <div class="col-md-6">
              <p class="mb-0"><strong>Submission ID:</strong> <span class="badge bg-primary">' . $submission_id . '</span></p>
            </div>
            <div class="col-md-6">
              <p class="mb-0"><strong>Conference ID:</strong> <span class="badge bg-info">' . $conference_id . '</span></p>
            </div>
          </div>
        </div>
      </div>',
    ];

    // Existing reviewers
    $existing_reviews = \Drupal\avt_conference\Helper\AbstractReviewHelper::getReviewsBySubmission($submission_id);
    if (!empty($existing_reviews)) {
      $form['existing_reviewers'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
      ];

      $form['existing_reviewers']['header'] = [
        '#markup' => '<h5 class="mb-3">👥 Currently Assigned Reviewers (' . count($existing_reviews) . ')</h5>',
      ];

      $rows = [];
      foreach ($existing_reviews as $review) {
        $rows[] = [
          $review->reviewer_name,
          $review->reviewer_email,
          ucfirst(str_replace('_', ' ', $review->reviewer_type)),
          \Drupal\avt_conference\Helper\AbstractReviewHelper::formatStatusBadge($review->status),
          date('M j, Y', $review->assigned_at),
        ];
      }

      $form['existing_reviewers']['table'] = [
        '#type' => 'table',
        '#header' => [
          $this->t('Name'),
          $this->t('Email'),
          $this->t('Type'),
          $this->t('Status'),
          $this->t('Assigned'),
        ],
        '#rows' => $rows,
        '#empty' => $this->t('No reviewers assigned yet.'),
        '#attributes' => ['class' => ['table', 'table-striped', 'table-hover']],
      ];
    }

    // Two-column layout wrapper
    $form['main_content'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'dashboard-section']],
    ];

    // Left column - Reviewer forms
    $form['main_content']['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-8']],
    ];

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
      '#attributes' => ['class' => ['btn', 'btn-success', 'mb-4', 'w-100']],
      '#prefix' => '<div class="my-3">',
      '#suffix' => '</div>',
    ];

    // Right column - Global settings (sticky)
    $form['main_content']['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-4']],
    ];

    $form['main_content']['right_column']['sticky_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['sticky-top'], 'style' => 'top: 20px;'],
    ];

    // Global settings
    $form['main_content']['right_column']['sticky_wrapper']['global_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('⚙️ Review Settings'),
      '#description' => $this->t('Settings applied to all reviewers'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['card', 'border-primary']],
    ];

    $form['main_content']['right_column']['sticky_wrapper']['global_settings']['review_deadline'] = [
      '#type' => 'date',
      '#title' => $this->t('📅 Review Deadline'),
      '#description' => $this->t('Optional deadline for completing reviews.'),
    ];

    $form['main_content']['right_column']['sticky_wrapper']['global_settings']['token_expiry_days'] = [
      '#type' => 'number',
      '#title' => $this->t('🔗 Link Expiry (Days)'),
      '#description' => $this->t('Days before review links expire.'),
      '#default_value' => 30,
      '#min' => 1,
      '#max' => 365,
    ];

    $form['main_content']['right_column']['sticky_wrapper']['global_settings']['send_invitation'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('📧 Send invitation emails immediately'),
      '#default_value' => TRUE,
    ];

    $form['main_content']['right_column']['sticky_wrapper']['global_settings']['personal_message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('💬 Personal Message'),
      '#description' => $this->t('Add a custom message to invitation emails.'),
      '#rows' => 5,
      '#placeholder' => $this->t('Enter your message here...'),
    ];

    // Actions
    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['form-actions', 'mt-4', 'mb-4']],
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
      '#attributes' => ['class' => ['reviewer-fieldset', 'card', 'mb-3', 'p-3']],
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
  public function addReviewerCallback(array &$form, FormStateInterface $form_state) {
    $reviewer_count = $form_state->get('reviewer_count');
    $form_state->set('reviewer_count', $reviewer_count + 1);
    $form_state->setRebuild();

    return $form['main_content']['left_column']['reviewers_container'];
  } return $form['reviewers_container'];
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
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $reviewers = $form_state->getValue(['main_content', 'left_column', 'reviewers_container']);
    $submission_id = $form_state->get('submission_id');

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
    $submission_id = $form_state->get('submission_id');
    $conference_id = $form_state->get('conference_id');
    $reviewers = $form_state->getValue(['main_content', 'left_column', 'reviewers_container']);
    
    // Global settings
    $global_settings = $form_state->getValue(['main_content', 'right_column', 'sticky_wrapper', 'global_settings']);
    $review_deadline = $global_settings['review_deadline'];
    $review_deadline_timestamp = $review_deadline ? strtotime($review_deadline) : NULL;
    
    $token_expiry_days = $global_settings['token_expiry_days'];
    $send_invitation = $global_settings['send_invitation'];
    $personal_message = $global_settings['personal_message'];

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
