<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\AbstractStatusService;
use Drupal\avt_conference\Helper\AbstractReviewHelper;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Form for admin to make decision on abstract submission.
 */
class AdminDecisionForm extends FormBase {

  /**
   * The abstract status service.
   *
   * @var \Drupal\avt_conference\Service\AbstractStatusService
   */
  protected $abstractStatus;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs an AdminDecisionForm.
   */
  public function __construct(AbstractStatusService $abstract_status, EntityTypeManagerInterface $entity_type_manager) {
    $this->abstractStatus = $abstract_status;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.abstract_status'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_admin_decision_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $abstract_id = NULL) {
    if (!$abstract_id) {
      $this->messenger()->addError($this->t('Invalid abstract ID.'));
      return $form;
    }

    // Get submission
    $submission = $this->abstractStatus->getSubmission($abstract_id);
    if (!$submission) {
      $this->messenger()->addError($this->t('Abstract submission not found.'));
      return $form;
    }

    // Load webform submission for full data
    $webform_submission = $this->entityTypeManager
      ->getStorage('webform_submission')
      ->load($submission->webform_submission_id);

    // Get all reviews for this abstract
    $reviews = AbstractReviewHelper::getReviewsBySubmission($submission->webform_submission_id);

    // Store abstract_id in form state
    $form_state->set('abstract_id', $abstract_id);
    $form_state->set('submission', $submission);

    // Header
    $form['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>⚖️ Make Decision</h1>
          <p>' . htmlspecialchars($submission->abstract_title) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">Conference Admin</span>
        </div>
      </div>',
      '#weight' => -100,
    ];

    // Back button
    $back_url = Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->conference_id])->toString();
    $form['back_button'] = [
      '#markup' => '<div class="dashboard-section mb-3">
        <a href="' . $back_url . '" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> ← Back to Abstract List
        </a>
      </div>',
      '#weight' => -99,
    ];

    // Display abstract details
    $form['abstract_details'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
    ];

    $form['abstract_details']['info'] = [
      '#markup' => '
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">📄 Abstract Details</h5>
            <div class="row">
              <div class="col-md-6">
                <p><strong>Version:</strong> <span class="badge bg-info">v' . $submission->version_number . '</span></p>
                <p><strong>Current Status:</strong> ' . $this->abstractStatus->getStatusBadge($submission->status) . '</p>
                <p><strong>Submitted:</strong> ' . date('F j, Y g:i A', $submission->submitted_at) . '</p>
              </div>
              <div class="col-md-6">
                <p><strong>Reviews:</strong> <span class="badge bg-primary">' . $submission->reviews_completed . ' completed</span></p>
                ' . (!empty($submission->average_rating) ? '<p><strong>Average Rating:</strong> <span class="badge bg-success">' . number_format($submission->average_rating, 2) . '/5 ⭐</span></p>' : '') . '
                <p><strong>Abstract ID:</strong> <span class="badge bg-secondary">#' . $abstract_id . '</span></p>
              </div>
            </div>
          </div>
        </div>
      ',
    ];

    // Display all reviews
    $form['reviews'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section', 'mb-4']],
    ];

    $form['reviews']['header'] = [
      '#markup' => '<h5 class="mb-3">📝 Review Reports (' . count($reviews) . ' reviews)</h5>',
    ];

    if (empty($reviews)) {
      $form['reviews']['empty'] = [
        '#markup' => '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> No reviews submitted yet.</div>',
      ];
    }
    else {
      $review_markup = '<div class="row">';
      foreach ($reviews as $index => $review) {
        $reviewer = $this->entityTypeManager->getStorage('user')->load($review->reviewer_uid);
        $reviewer_name = $reviewer ? $reviewer->getDisplayName() : 'Unknown';

        $recommendation_badge = match(strtolower($review->recommendation ?? '')) {
          'accept' => '<span class="badge bg-success">Accept</span>',
          'reject' => '<span class="badge bg-danger">Reject</span>',
          'minor_revision' => '<span class="badge bg-warning text-dark">Minor Revision</span>',
          'major_revision' => '<span class="badge bg-warning text-dark">Major Revision</span>',
          default => '<span class="badge bg-secondary">' . htmlspecialchars($review->recommendation ?? 'N/A') . '</span>',
        };

        $review_markup .= '
          <div class="col-md-6 mb-3">
            <div class="card">
              <div class="card-header">
                <strong>Reviewer ' . ($index + 1) . ':</strong> ' . htmlspecialchars($reviewer_name) . '
              </div>
              <div class="card-body">
                <p><strong>Recommendation:</strong> ' . $recommendation_badge . '</p>
                <p><strong>Overall Rating:</strong> ' . ($review->overall_rating ?? 'N/A') . '/5</p>
                <p><strong>Originality:</strong> ' . ($review->originality_rating ?? 'N/A') . '/5</p>
                <p><strong>Technical Quality:</strong> ' . ($review->technical_quality_rating ?? 'N/A') . '/5</p>
                <p><strong>Relevance:</strong> ' . ($review->relevance_rating ?? 'N/A') . '/5</p>
                <p><strong>Presentation:</strong> ' . ($review->presentation_rating ?? 'N/A') . '/5</p>
                <hr>
                <p><strong>Strengths:</strong></p>
                <p>' . nl2br(htmlspecialchars($review->strengths ?? 'N/A')) . '</p>
                <p><strong>Weaknesses:</strong></p>
                <p>' . nl2br(htmlspecialchars($review->weaknesses ?? 'N/A')) . '</p>
                <p><strong>Comments:</strong></p>
                <p>' . nl2br(htmlspecialchars($review->comments ?? 'N/A')) . '</p>
                ' . (!empty($review->confidential_comments) ? '<p><strong>Confidential (Admin Only):</strong></p><p class="text-muted">' . nl2br(htmlspecialchars($review->confidential_comments)) . '</p>' : '') . '
                <p class="text-muted small">Submitted: ' . ($review->submitted_at ? date('F j, Y', $review->submitted_at) : 'N/A') . '</p>
              </div>
            </div>
          </div>
        ';
      }
      $review_markup .= '</div>';

      $form['reviews']['list'] = [
        '#markup' => $review_markup,
      ];
    }

    // Decision section with two-column layout
    $form['decision_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'dashboard-section']],
    ];

    // Left column - Decision details
    $form['decision_wrapper']['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-8']],
    ];

    $form['decision_wrapper']['left_column']['decision_section'] = [
      '#type' => 'details',
      '#title' => $this->t('⚖️ Decision Details'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['card', 'mb-3']],
    ];

    $form['decision_wrapper']['left_column']['decision_section']['decision'] = [
      '#type' => 'select',
      '#title' => $this->t('🎯 Final Decision'),
      '#required' => TRUE,
      '#options' => [
        '' => $this->t('- Select Decision -'),
        'accept' => $this->t('✅ Accept'),
        'reject' => $this->t('❌ Reject'),
        'minor_revision' => $this->t('📝 Minor Revision Required'),
        'major_revision' => $this->t('📋 Major Revision Required'),
      ],
      '#description' => $this->t('Select the final decision for this abstract submission.'),
      '#attributes' => ['class' => ['form-select', 'form-select-lg']],
    ];

    $form['decision_wrapper']['left_column']['decision_section']['decision_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('💬 Comments to Author'),
      '#description' => $this->t('These comments will be sent to the author. Provide constructive feedback.'),
      '#rows' => 6,
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'Enter your feedback to the author...'],
    ];

    $form['decision_wrapper']['left_column']['decision_section']['revision_instructions'] = [
      '#type' => 'textarea',
      '#title' => $this->t('📌 Revision Instructions'),
      '#description' => $this->t('Specific changes needed (shown only if revision required).'),
      '#rows' => 6,
      '#attributes' => ['class' => ['form-control'], 'placeholder' => 'List specific changes required...'],
      '#states' => [
        'visible' => [
          [':input[name="decision"]' => ['value' => 'minor_revision']],
          [':input[name="decision"]' => ['value' => 'major_revision']],
        ],
      ],
    ];

    // Right column - Settings
    $form['decision_wrapper']['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-md-4']],
    ];

    $form['decision_wrapper']['right_column']['sticky_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['sticky-top'], 'style' => 'top: 20px;'],
    ];

    $form['decision_wrapper']['right_column']['sticky_wrapper']['settings'] = [
      '#type' => 'details',
      '#title' => $this->t('⚙️ Decision Settings'),
      '#open' => TRUE,
      '#attributes' => ['class' => ['card', 'border-primary']],
    ];

    $form['decision_wrapper']['right_column']['sticky_wrapper']['settings']['revision_deadline'] = [
      '#type' => 'date',
      '#title' => $this->t('📅 Revision Deadline'),
      '#description' => $this->t('Deadline for submitting revised version.'),
      '#states' => [
        'visible' => [
          [':input[name="decision"]' => ['value' => 'minor_revision']],
          [':input[name="decision"]' => ['value' => 'major_revision']],
        ],
      ],
    ];

    $form['decision_wrapper']['right_column']['sticky_wrapper']['settings']['notify_author'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('📧 Send email notification to author'),
      '#default_value' => 1,
    ];

    $form['decision_wrapper']['right_column']['sticky_wrapper']['settings']['help'] = [
      '#markup' => '<div class="alert alert-info mt-3">
        <h6>ℹ️ Decision Guidelines</h6>
        <ul class="mb-0 small">
          <li><strong>Accept:</strong> Ready for publication</li>
          <li><strong>Reject:</strong> Does not meet criteria</li>
          <li><strong>Minor Revision:</strong> Small changes needed</li>
          <li><strong>Major Revision:</strong> Significant changes required</li>
        </ul>
      </div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['form-actions', 'mt-4', 'mb-4', 'text-center']],
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('✅ Submit Decision'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-lg', 'px-5']],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('← Cancel'),
      '#url' => Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->conference_id]),
      '#attributes' => ['class' => ['btn', 'btn-secondary', 'btn-lg', 'ms-2', 'px-5']],
    ];

    // Add libraries
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';
    $form['#attached']['library'][] = 'avt_conference/dashboard-styles';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $decision = $form_state->getValue('decision');
    $revision_instructions = $form_state->getValue('revision_instructions');

    // Require revision instructions if revision selected
    if (in_array($decision, ['minor_revision', 'major_revision'])) {
      if (empty(trim($revision_instructions))) {
        $form_state->setErrorByName('revision_instructions', $this->t('Revision instructions are required when requesting revisions.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $abstract_id = $form_state->get('abstract_id');
    $submission = $form_state->get('submission');

    $decision_data = [
      'comments' => $form_state->getValue('decision_comments'),
      'revision_instructions' => $form_state->getValue('revision_instructions'),
      'revision_deadline' => $form_state->getValue('revision_deadline'),
      'notify_author' => $form_state->getValue('notify_author'),
    ];

    try {
      $decision_id = $this->abstractStatus->recordAdminDecision(
        $abstract_id,
        $form_state->getValue('decision'),
        $decision_data
      );

      $this->messenger()->addStatus($this->t('Decision has been recorded successfully.'));

      if (!empty($decision_data['notify_author'])) {
        $this->messenger()->addStatus($this->t('Email notification has been sent to the author.'));
      }

      // Redirect to conference admin abstracts page
      $form_state->setRedirect('avt_conference.admin_abstracts', ['node' => $submission->conference_id]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error recording decision: @error', ['@error' => $e->getMessage()]));
    }
  }

}
