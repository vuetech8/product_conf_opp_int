<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;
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

    // Load webform submission directly (abstract_id is the webform submission ID)
    $webform_submission = $this->entityTypeManager
      ->getStorage('webform_submission')
      ->load($abstract_id);
    
    if (!$webform_submission) {
      $this->messenger()->addError($this->t('Abstract submission not found.'));
      return $form;
    }

    // Get submission data
    $data = $webform_submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Abstract #' . $abstract_id;
    $current_status = $data['abstract_status'] ?? 'pending';
    $current_decision = $data['admin_decision'] ?? NULL;
    
    // Get conference ID from webform third party settings or source entity
    $webform = $webform_submission->getWebform();
    $conference_id = NULL;
    
    // Try to get from webform third party settings
    $third_party_settings = $webform->getThirdPartySettings('avt_conference');
    if (!empty($third_party_settings['conference_id'])) {
      $conference_id = $third_party_settings['conference_id'];
    }
    
    // Try to get from source entity if not found
    if (!$conference_id) {
      $source_entity = $webform_submission->getSourceEntity();
      if ($source_entity && $source_entity->getEntityTypeId() === 'node') {
        $conference_id = $source_entity->id();
      }
    }
    
    // Build a submission-like object for compatibility
    $submission = (object) [
      'id' => $abstract_id,
      'webform_submission_id' => $abstract_id,
      'conference_id' => $conference_id,
      'author_uid' => $webform_submission->getOwnerId(),
      'abstract_title' => $abstract_title,
      'status' => $current_status,
      'admin_decision' => $current_decision,
      'version_number' => 1,
    ];

    // Check if already accepted - make read-only
    $is_accepted = ($submission->status === 'accepted' || $submission->admin_decision === 'accept');
    $form_state->set('is_accepted', $is_accepted);

    // Get all reviews for this abstract
    $reviews = AbstractReviewHelper::getReviewsBySubmission($abstract_id);

    // Store abstract_id in form state
    $form_state->set('abstract_id', $abstract_id);
    $form_state->set('submission', $submission);
    $form_state->set('webform_submission', $webform_submission);

    // Header
    $form['header'] = [
      '#markup' => Markup::create('<div class="dashboard-header conference-admin-header mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 2rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <div class="d-flex justify-content-between align-items-center">
          <div class="title-block">
            <h1 class="text-white mb-2 d-flex align-items-center">
              <i class="bi bi-gavel me-3"></i>
              Make Final Decision
            </h1>
            <p class="text-white mb-0 fs-5" style="opacity: 0.95;">
              <i class="bi bi-file-earmark-text me-2"></i>
              ' . htmlspecialchars($submission->abstract_title) . '
            </p>
          </div>
          <div class="dashboard-role-badge" style="background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); padding: 1rem 1.5rem; border-radius: 50px; border: 2px solid rgba(255,255,255,0.3);">
            <span class="role-icon" style="font-size: 1.5rem;">🎯</span>
            <span class="role-text text-white ms-2 fw-bold fs-5">Conference Admin</span>
          </div>
        </div>
      </div>'),
      '#weight' => -100,
    ];

    // Back button and PDF export
    $back_url = $submission->conference_id ? Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->conference_id])->toString() : '/admin/conference';
    $pdf_url = Url::fromRoute('avt_conference.abstract_export_pdf', ['abstract_id' => $abstract_id])->toString();
    $form['back_button'] = [
      '#markup' => '<div class="dashboard-section mb-3 d-flex justify-content-between align-items-center">
        <a href="' . $back_url . '" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> ← Back to Abstract List
        </a>
        <a href="' . $pdf_url . '" class="btn btn-danger" target="_blank" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); border: none; box-shadow: 0 4px 6px rgba(220, 53, 69, 0.3);">
          <i class="bi bi-file-pdf"></i> 📄 Export to PDF
        </a>
      </div>',
      '#weight' => -99,
    ];

    // Show read-only notice if already accepted
    if ($is_accepted) {
      $form['accepted_notice'] = [
        '#markup' => Markup::create('<div class="alert alert-success mb-4" role="alert">
          <div class="d-flex align-items-center">
            <i class="bi bi-check-circle-fill fs-3 me-3"></i>
            <div>
              <h5 class="mb-1">✅ Abstract Already Accepted</h5>
              <p class="mb-0">This abstract has been accepted. Decision has been finalized and no further changes are allowed. You are viewing in <strong>Read-Only Mode</strong>.</p>
            </div>
          </div>
        </div>'),
        '#weight' => -98,
      ];
    }

    // Display abstract details - compact version at top
    $form['abstract_details'] = [
      '#markup' => '<div class="card mb-4 border-0 shadow-sm">
        <div class="card-body p-3" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
          <div class="row align-items-center g-3">
            <div class="col-md-3 text-center">
              <small class="text-muted d-block mb-1 fw-semibold">Version</small>
              <span class="badge bg-info fs-6 px-3 py-2">v' . $submission->version_number . '</span>
            </div>
            <div class="col-md-3 text-center">
              <small class="text-muted d-block mb-1 fw-semibold">Current Status</small>
              ' . $this->abstractStatus->getStatusBadge($submission->status) . '
            </div>
            <div class="col-md-3 text-center">
              <small class="text-muted d-block mb-1 fw-semibold">Reviews</small>
              <span class="badge bg-primary fs-6 px-3 py-2">' . count($reviews) . ' completed</span>
            </div>
            <div class="col-md-3 text-center">
              <small class="text-muted d-block mb-1 fw-semibold">Abstract ID</small>
              <span class="badge bg-secondary fs-6 px-3 py-2">#' . $abstract_id . '</span>
            </div>
          </div>
        </div>
      </div>',
      '#weight' => -90,
    ];

    // Two-column layout wrapper
    $form['main_content'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['row', 'g-4']],
      '#weight' => 0,
    ];

    // LEFT COLUMN - Reviews Accordion
    $form['main_content']['left_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-lg-6']],
    ];

    $form['main_content']['left_column']['reviews_header'] = [
      '#markup' => Markup::create('<div class="mb-3 p-3 rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <h5 class="mb-0 text-white fw-bold d-flex align-items-center">
          <i class="bi bi-file-text me-2"></i>
          Review Reports
          <span class="badge bg-white text-dark ms-2 fs-6">' . count($reviews) . ' reviews</span>
        </h5>
      </div>'),
    ];

    if (empty($reviews)) {
      $form['main_content']['left_column']['empty'] = [
        '#markup' => Markup::create('<div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle me-2"></i>
          No reviews submitted yet. You can still make a decision.
        </div>'),
      ];
    }
    else {
      // Build accordion for reviews
      $accordion_html = '<div class="accordion accordion-flush border rounded" id="reviewsAccordion" style="box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);">';
      
      foreach ($reviews as $index => $review) {
        $reviewer_name = $review->reviewer_name ?? 'Unknown Reviewer';
        $reviewer_email = $review->reviewer_email ?? '';
        $collapsed = $index > 0 ? 'collapsed' : '';
        $show = $index === 0 ? 'show' : '';
        
        // Status badge based on review status and recommendation
        $status_display = '';
        if ($review->status === 'completed') {
          $recommendation_badges = [
            'accept' => '<span class="badge bg-success fs-6 px-3 py-1">✅ Accepted</span>',
            'reject' => '<span class="badge bg-danger fs-6 px-3 py-1">❌ Rejected</span>',
            'decline' => '<span class="badge bg-secondary fs-6 px-3 py-1">🚫 Declined</span>',
          ];
          $status_display = $recommendation_badges[$review->recommendation] ?? '<span class="badge bg-success fs-6 px-3 py-1">✅ Completed</span>';
        } elseif ($review->status === 'declined') {
          $status_display = '<span class="badge bg-secondary fs-6 px-3 py-1">🚫 Declined</span>';
        } else {
          $status_display = '<span class="badge bg-warning text-dark fs-6 px-3 py-1">⏳ ' . ucfirst($review->status) . '</span>';
        }

        $accordion_html .= '
          <div class="accordion-item border-0 border-bottom">
            <h2 class="accordion-header" id="heading' . $index . '">
              <button class="accordion-button ' . $collapsed . ' fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' . $index . '" aria-expanded="' . ($index === 0 ? 'true' : 'false') . '" aria-controls="collapse' . $index . '" style="background-color: ' . ($index === 0 ? '#e7f3ff' : '#f8f9fa') . ';">
                <div class="w-100 d-flex justify-content-between align-items-center pe-3">
                  <div class="d-flex flex-column">
                    <span><i class="bi bi-person-badge me-2" style="color: #0d6efd;"></i><strong>' . htmlspecialchars($reviewer_name) . '</strong></span>
                    <small class="text-muted ms-4">' . htmlspecialchars($reviewer_email) . '</small>
                  </div>
                  ' . $status_display . '
                </div>
              </button>
            </h2>
            <div id="collapse' . $index . '" class="accordion-collapse collapse ' . $show . '" aria-labelledby="heading' . $index . '" data-bs-parent="#reviewsAccordion">
              <div class="accordion-body" style="background-color: #ffffff;">
        ';
        
        // Only show review details if completed (not declined)
        if ($review->status === 'completed' && $review->recommendation !== 'decline') {
          // Recommendation
          $recommendation_display = match($review->recommendation) {
            'accept' => '<span class="badge bg-success fs-5 px-3 py-2">✅ Accept - Ready for presentation</span>',
            'reject' => '<span class="badge bg-danger fs-5 px-3 py-2">❌ Reject - Does not meet standards</span>',
            default => '<span class="badge bg-secondary fs-5 px-3 py-2">' . ucfirst($review->recommendation) . '</span>',
          };
          
          $accordion_html .= '
                <div class="mb-4">
                  <h6 class="fw-bold mb-2 text-muted text-uppercase small" style="border-bottom: 2px solid #198754; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Recommendation</h6>
                  <div class="mt-2">' . $recommendation_display . '</div>
                </div>
          ';
          
          // Overall Marks
          if (!empty($review->overall_marks)) {
            $accordion_html .= '
                <div class="mb-4">
                  <h6 class="fw-bold mb-2 text-muted text-uppercase small" style="border-bottom: 2px solid #0d6efd; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Overall Marks</h6>
                  <div class="mt-2">
                    <span class="fs-3 fw-bold text-primary">' . number_format($review->overall_marks, 1) . '</span>
                    <span class="text-muted fs-5">/10</span>
                    <span class="ms-2 fs-5">⭐</span>
                  </div>
                </div>
            ';
          } else {
            $accordion_html .= '
                <div class="mb-4">
                  <h6 class="fw-bold mb-2 text-muted text-uppercase small" style="border-bottom: 2px solid #0d6efd; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Overall Marks</h6>
                  <div class="mt-2"><span class="text-muted fst-italic">Not provided</span></div>
                </div>
            ';
          }
          
          // Detailed Feedback
          if (!empty($review->reviewer_comments)) {
            $accordion_html .= '
                <div class="mb-4">
                  <h6 class="fw-bold mb-2 text-muted text-uppercase small" style="border-bottom: 2px solid #17a2b8; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Detailed Feedback</h6>
                  <div class="mt-2 p-3 bg-light rounded border" style="white-space: pre-wrap; color: #212529; line-height: 1.6;">' . htmlspecialchars($review->reviewer_comments) . '</div>
                </div>
            ';
          } else {
            $accordion_html .= '
                <div class="mb-4">
                  <h6 class="fw-bold mb-2 text-muted text-uppercase small" style="border-bottom: 2px solid #17a2b8; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Detailed Feedback</h6>
                  <div class="mt-2"><span class="text-muted fst-italic">No feedback provided</span></div>
                </div>
            ';
          }
        } 
        // Show decline reason if reviewer declined
        elseif ($review->status === 'declined' || $review->recommendation === 'decline') {
          if (!empty($review->decline_reason)) {
            $accordion_html .= '
                <div class="mb-4">
                  <h6 class="fw-bold mb-2 text-muted text-uppercase small" style="border-bottom: 2px solid #ffc107; display: inline-block; padding-bottom: 3px; letter-spacing: 0.5px;">Reason for Declining</h6>
                  <div class="mt-2 p-3 bg-warning bg-opacity-10 rounded border border-warning" style="white-space: pre-wrap;">' . htmlspecialchars($review->decline_reason) . '</div>
                </div>
            ';
          } else {
            $accordion_html .= '
                <div class="alert alert-secondary mb-0">
                  <i class="bi bi-info-circle me-2"></i>
                  The reviewer declined to review this abstract.
                </div>
            ';
          }
        }
        
        // Timestamp
        $accordion_html .= '
                <div class="text-muted small mt-3 p-2 rounded border-top">
                  <i class="bi bi-clock me-1"></i>
                  <strong>Submitted:</strong> ' . ($review->reviewed_at ? date('F j, Y, g:i a', $review->reviewed_at) : 'Not yet submitted') . '
                </div>
              </div>
            </div>
          </div>
        ';
      }
      
      $accordion_html .= '</div>';

      $form['main_content']['left_column']['reviews'] = [
        '#markup' => Markup::create($accordion_html),
      ];
    }

    // RIGHT COLUMN - Decision Form
    $form['main_content']['right_column'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['col-lg-6']],
    ];

    $form['main_content']['right_column']['decision_card'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['card', 'border-0', 'shadow', 'sticky-top'], 'style' => 'top: 20px;'],
    ];

    $form['main_content']['right_column']['decision_card']['header'] = [
      '#markup' => Markup::create('<div class="card-header text-white py-3" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
        <h5 class="mb-0 fw-bold d-flex align-items-center">
          <i class="bi bi-check-circle me-2"></i>
          Make Final Decision
        </h5>
      </div>'),
    ];

    $form['main_content']['right_column']['decision_card']['body_open'] = [
      '#markup' => Markup::create('<div class="card-body p-4" style="background-color: #f8f9fa;">'),
    ];

    $form['main_content']['right_column']['decision_card']['decision'] = [
      '#type' => 'select',
      '#title' => $this->t('🎯 Final Decision'),
      '#required' => !$is_accepted,
      '#options' => [
        '' => $this->t('- Select Decision -'),
        'accept' => $this->t('✅ Accept'),
        'reject' => $this->t('❌ Reject'),
      ],
      '#description' => $this->t('Select the final decision for this abstract submission.'),
      '#attributes' => ['class' => ['form-select', 'form-select-lg', 'mb-3'], 'style' => 'border: 2px solid #dee2e6; border-radius: 8px;'],
      '#default_value' => $submission->admin_decision ?? '',
      '#disabled' => $is_accepted,
    ];

    $form['main_content']['right_column']['decision_card']['decision_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('💬 Comments to Author'),
      '#description' => $this->t('These comments will be sent to the author. Provide constructive feedback.'),
      '#rows' => 6,
      '#attributes' => ['class' => ['form-control', 'mb-3'], 'placeholder' => 'Enter your feedback to the author...', 'style' => 'border: 2px solid #dee2e6; border-radius: 8px; background-color: #ffffff;'],
      '#default_value' => $submission->admin_comments ?? '',
      '#disabled' => $is_accepted,
    ];

    $form['main_content']['right_column']['decision_card']['notify_author'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('📧 Send email notification to author'),
      '#default_value' => $is_accepted ? 0 : 1,
      '#attributes' => ['class' => ['form-check-input', 'mt-3'], 'style' => 'cursor: pointer;'],
      '#disabled' => $is_accepted,
    ];

    $form['main_content']['right_column']['decision_card']['body_close'] = [
      '#markup' => Markup::create('</div>'),
    ];

    // Submit actions - proper Drupal form elements inside decision card footer
    $form['main_content']['right_column']['decision_card']['footer_open'] = [
      '#markup' => Markup::create('<div class="card-footer p-4" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">'),
      '#weight' => 10,
    ];

    $form['main_content']['right_column']['decision_card']['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['class' => ['d-flex', 'justify-content-center', 'gap-3', 'mb-3']],
      '#weight' => 20,
    ];

    if (!$is_accepted) {
      // Show submit/cancel for non-accepted abstracts
      $form['main_content']['right_column']['decision_card']['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('✅ Submit Decision'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['btn', 'btn-success', 'btn-md', 'px-4'], 'style' => 'background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border: none; box-shadow: 0 4px 6px rgba(17, 153, 142, 0.3); transition: all 0.3s ease;'],
      ];

      $form['main_content']['right_column']['decision_card']['actions']['cancel'] = [
        '#type' => 'link',
        '#title' => $this->t('❌ Cancel'),
        '#url' => Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->conference_id]),
        '#attributes' => ['class' => ['btn', 'btn-outline-secondary', 'btn-md', 'px-4']],
      ];
    } else {
      // Show only back button for accepted abstracts
      $form['main_content']['right_column']['decision_card']['actions']['back'] = [
        '#type' => 'link',
        '#title' => $this->t('← Back to Abstracts'),
        '#url' => Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->conference_id]),
        '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-md', 'px-4']],
      ];
    }

    $form['main_content']['right_column']['decision_card']['guidelines'] = [
      '#markup' => Markup::create('
        <div class="alert alert-info mb-0 small" style="border-left: 4px solid #0d6efd; background-color: rgba(13, 110, 253, 0.1);">
          <strong><i class="bi bi-info-circle me-1"></i>Decision Guidelines:</strong>
          <ul class="mb-0 mt-2" style="padding-left: 1.2rem; line-height: 1.8;">
            <li><strong>Accept:</strong> Ready for publication</li>
            <li><strong>Reject:</strong> Does not meet criteria</li>
          </ul>
        </div>
      '),
      '#weight' => 30,
    ];

    $form['main_content']['right_column']['decision_card']['footer_close'] = [
      '#markup' => Markup::create('</div>'),
      '#weight' => 40,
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
    // No special validation needed for Accept/Reject only
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Prevent submission if already accepted
    if ($form_state->get('is_accepted')) {
      $this->messenger()->addWarning($this->t('Cannot modify decision for an already accepted abstract.'));
      return;
    }
    
    $abstract_id = $form_state->get('abstract_id');
    $submission = $form_state->get('submission');
    $webform_submission = $form_state->get('webform_submission');

    $decision = $form_state->getValue('decision');
    $comments = $form_state->getValue('decision_comments');
    $notify_author = $form_state->getValue('notify_author');

    try {
      // Update webform submission with decision
      $data = $webform_submission->getData();
      $data['admin_decision'] = $decision;
      $data['decision_comments'] = $comments;
      $data['decision_date'] = date('Y-m-d H:i:s');
      $data['decision_by'] = \Drupal::currentUser()->id();
      
      // Map decision to status
      $data['abstract_status'] = ($decision === 'accept') ? 'accepted' : 'rejected';
      
      $webform_submission->setData($data);
      $webform_submission->save();

      $this->messenger()->addStatus($this->t('Decision has been recorded successfully.'));

      // Send email notification if requested
      if (!empty($notify_author)) {
        $this->sendDecisionNotification($webform_submission, $decision, $comments);
        $this->messenger()->addStatus($this->t('Email notification has been sent to the author.'));
      }

      // Redirect to conference admin abstracts page
      if ($submission->conference_id) {
        $form_state->setRedirect('avt_conference.admin_abstracts', ['node' => $submission->conference_id]);
      } else {
        $form_state->setRedirect('avt_conference.conference_dashboard');
      }
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error recording decision: @error', ['@error' => $e->getMessage()]));
    }
  }

  /**
   * Send decision notification email to author.
   */
  protected function sendDecisionNotification($webform_submission, $decision, $comments) {
    $author = $webform_submission->getOwner();
    if (!$author || !$author->getEmail()) {
      return;
    }
    
    $data = $webform_submission->getData();
    $abstract_title = $data['abstract_title'] ?? $data['title'] ?? 'Your abstract';
    
    $decision_labels = [
      'accept' => 'Accepted',
      'reject' => 'Rejected',
    ];
    
    $decision_label = $decision_labels[$decision] ?? ucfirst($decision);
    
    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'avt_conference';
    $key = 'abstract_decision';
    $to = $author->getEmail();
    $langcode = $author->getPreferredLangcode();
    
    $params = [
      'subject' => 'Abstract Decision: ' . $abstract_title,
      'decision' => $decision_label,
      'abstract_title' => $abstract_title,
      'comments' => $comments,
      'author_name' => $author->getDisplayName(),
    ];
    
    $mailManager->mail($module, $key, $to, $langcode, $params, NULL, TRUE);
  }

}
