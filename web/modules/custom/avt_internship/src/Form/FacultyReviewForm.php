<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Url;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Faculty Review Form for webform submissions.
 */
class FacultyReviewForm extends FormBase {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * Constructs a new FacultyReviewForm object.
   */
  public function __construct(AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager, MessengerInterface $messenger) {
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('current_user'),
      $container->get('entity_type.manager'),
      $container->get('messenger')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_faculty_review';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $submission_id = NULL) {
    if (!$submission_id) {
      $this->messenger->addError('Invalid submission ID.');
      return $form;
    }

    // Load the webform submission
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($submission_id);
    if (!$submission) {
      $this->messenger->addError('Submission not found.');
      return $form;
    }

    $webform = $submission->getWebform();
    $webform_id = $webform->id();
    $data = $submission->getData();

    // Check if references allow review
    // NEW LOGIC: Allow review if at least 1 reference is approved
    // Block ONLY if ALL references are rejected
    $can_review = TRUE;
    $reference_approval_service = \Drupal::service('avt_internship.reference_approval');
    if ($reference_approval_service->webformHasReferenceApproval($webform_id)) {
      $approval_stats = $reference_approval_service->getSubmissionApprovalStats($submission_id);
      $expected_count = $reference_approval_service->countReferenceApprovalFields($webform_id);
      
      if ($approval_stats['total'] > 0) {
        // Block if ALL references have rejected
        if ($approval_stats['rejected'] == $approval_stats['total']) {
          $can_review = FALSE;
          $this->messenger->addError('Cannot submit review: All references have been rejected.');
        }
        // Block if no approvals yet and still waiting
        elseif ($approval_stats['approved'] == 0 && $approval_stats['pending'] > 0) {
          $can_review = FALSE;
          $this->messenger->addWarning('Cannot submit review yet: Waiting for at least one reference to approve. Currently ' . $approval_stats['pending'] . ' reference(s) pending.');
        }
        // Allow if at least 1 approved (show info if some rejected/pending)
        elseif ($approval_stats['approved'] > 0 && ($approval_stats['rejected'] > 0 || $approval_stats['pending'] > 0)) {
          $this->messenger->addStatus('Reference status: ' . $approval_stats['approved'] . ' approved, ' . $approval_stats['rejected'] . ' rejected, ' . $approval_stats['pending'] . ' pending. Review is allowed.');
        }
      } elseif ($expected_count > 0) {
        // No references submitted yet
        $can_review = FALSE;
        $this->messenger->addWarning('Cannot submit review yet: Waiting for references to be submitted.');
      }
    }
    
    // Store can_review status for validation
    $form_state->set('can_review', $can_review);

    // Store submission ID for use in submit handler
    $form_state->set('submission_id', $submission_id);
    $form_state->set('webform_id', $webform_id);
    
    // Add capacity alert at the top
    $students_required = isset($data['students_required']) ? (int)$data['students_required'] : 1;
    $capacity_service = \Drupal::service('avt_internship.faculty_capacity');
    $capacity_alert = $capacity_service->buildCapacityAlert($this->currentUser->id(), $students_required);
    
    $form['capacity_alert'] = [
      '#markup' => $capacity_alert,
      '#weight' => -100,
    ];

    // Check for multi-preference scenario (summer internship - use multi-preference form for ALL summer internships)
    $is_summer = ($data['internship_type'] ?? '') === 'summer_internship';
    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    
    if ($is_summer && $can_review) {
      $faculty_preferences = $multi_pref_service->getFacultyPreferences(
        $submission_id,
        $this->currentUser->id()
      );
      
      // Always use multi-preference form for summer internships (even if only 1 preference)
      // This ensures consistent UI and proper read-only handling
      if (count($faculty_preferences) >= 1) {
        // Multi-preference review mode
        return $this->buildMultiPreferenceReview($form, $form_state, $submission_id, $faculty_preferences, $data);
      }
    }

    // Check if this review has already been submitted from custom table (read-only protection for regular internships)
    $database = \Drupal::database();
    $existing_review = $database->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['id'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $this->currentUser->id())
      ->condition('preference_number', 0)
      ->execute()
      ->fetchField();
    
    $is_already_reviewed = !empty($existing_review);
    
    // Store review status
    $form_state->set('is_already_reviewed', $is_already_reviewed);

    // Get webform elements and find faculty review section
    $elements = $webform->getElementsInitialized();
    $faculty_section_key = 'faculty_review_section';

    // Use simple faculty form library without JavaScript
    $form['#attached']['library'][] = 'avt_internship/faculty-form';
    $form['#attributes']['class'][] = 'faculty-review-form';

    // Add header with read-only notice if already reviewed
    if ($is_already_reviewed) {
      $status_icon = $data['faculty_review_status'] === 'accept' ? '✅' : '❌';
      $status_text = $data['faculty_review_status'] === 'accept' ? 'Accepted' : 'Rejected';
      $review_date = $data['faculty_review_date'] ?? 'N/A';
      
      $form['header'] = [
        '#type' => 'markup',
        '#markup' => '<div class="alert alert-info" style="background-color: #cfe2ff; border: 1px solid #b6d4fe; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
          <h3>📋 Faculty Review ' . $status_icon . ' ' . $status_text . '</h3>
          <p><strong>ℹ️ Already Reviewed:</strong> You submitted this review on ' . htmlspecialchars($review_date) . '. All fields are now read-only. Contact admin if changes are needed.</p>
        </div>',
      ];
    } else {
      $form['header'] = [
        '#type' => 'markup',
        '#markup' => '<h3>Faculty Review</h3><p>Review this internship application and provide your decision.</p>',
      ];
    }

    // Check if faculty review section exists in webform
    if (isset($elements[$faculty_section_key])) {
      $faculty_section = $elements[$faculty_section_key];
      $this->buildFacultyReviewFields($form, $faculty_section, $data, $submission_id, $is_already_reviewed);
    } else {
      // Fallback to default fields
      $this->buildDefaultFacultyFields($form, $data, $submission_id, $is_already_reviewed);
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    // Show appropriate submit button based on status
    if ($is_already_reviewed) {
      // Already reviewed - hide submit button, show info message
      $form['reviewed_notice'] = [
        '#type' => 'markup',
        '#markup' => '<div class="alert alert-success" style="background-color: #d1e7dd; border: 1px solid #badbcc; padding: 15px; border-radius: 4px; margin: 20px 0;">
          <strong>✅ Review Completed:</strong> Your review has been submitted and is now read-only.
        </div>',
        '#weight' => 99,
      ];
    } elseif ($can_review) {
      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save Review'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['btn', 'btn-primary', 'mb-2']],
      ];
    } else {
      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save Review'),
        '#button_type' => 'primary',
        '#disabled' => TRUE,
        '#attributes' => ['class' => ['btn', 'btn-secondary', 'mb-2'], 'title' => 'All references must be approved before you can submit your review'],
      ];
    }

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Back to Application'),
      '#url' => Url::fromRoute('avt_internship.faculty_review_submission', ['submission_id' => $submission_id]),
      '#attributes' => ['class' => ['btn', 'btn-secondary']],
    ];

    return $form;
  }

  /**
   * Build faculty review fields dynamically from webform configuration.
   */
  protected function buildFacultyReviewFields(&$form, $faculty_section, $data, $submission_id, $is_already_reviewed = FALSE) {
    $current_user = $this->currentUser;
    $internship_type = $data['internship_type'] ?? '';
    $is_summer_internship = ($internship_type === 'summer_internship');
    
    // Skip non-field elements
    $skip_keys = ['#type', '#title', '#description', '#access_create_roles', '#access_update_roles', '#access_view_roles'];
    
    foreach ($faculty_section as $field_key => $field_config) {
      if (in_array($field_key, $skip_keys) || strpos($field_key, '#') === 0) {
        continue;
      }
      
      // Check if current user has access to this field
      if (isset($field_config['#access_create_roles'])) {
        $user_roles = $current_user->getRoles();
        $allowed_roles = $field_config['#access_create_roles'];
        if (!array_intersect($user_roles, $allowed_roles)) {
          continue;
        }
      }
      
      // Get current value from submission data
      $current_value = $data[$field_key] ?? ($field_config['#default_value'] ?? '');
      
      // Create form element based on webform field configuration
      $form_element = $this->createFormElement($field_key, $field_config, $current_value);
      
      if ($form_element) {
        // Disable field if already reviewed
        if ($is_already_reviewed) {
          $form_element['#disabled'] = TRUE;
        }
        $form[$field_key] = $form_element;
      }
    }
    
    // Add selection priority field after faculty_review_status for summer internship
    if ($is_summer_internship && !isset($form['selection_priority'])) {
      // Get existing priority from custom table
      $existing_priority = '';
      $existing_review = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['selection_priority'])
        ->condition('submission_id', $submission_id)
        ->condition('faculty_uid', $this->currentUser->id())
        ->execute()
        ->fetchField();
      if ($existing_review) {
        $existing_priority = $existing_review;
      }
      
      $form['selection_priority'] = [
        '#type' => 'number',
        '#title' => $this->t('Selection Priority / Ranking'),
        '#min' => 1,
        '#step' => 1,
        '#default_value' => $existing_priority,
        '#description' => $this->t('Rank this candidate (1 = highest priority, higher numbers = lower priority). <strong>Required when approving.</strong> Helps Dean SA identify top candidates for first batch of offers.'),
        '#states' => [
          'visible' => [
            ':input[name="faculty_review_status"]' => ['value' => 'accept'],
          ],
          'required' => [
            ':input[name="faculty_review_status"]' => ['value' => 'accept'],
          ],
        ],
        '#weight' => 5,
        '#prefix' => '<div class="selection-priority-field alert alert-info"><strong>🎯 Summer Internship Priority Ranking</strong><br>',
        '#suffix' => '</div>',
      ];
    }
  }

  /**
   * Build default faculty review fields.
   */
  protected function buildDefaultFacultyFields(&$form, $data, $submission_id, $is_already_reviewed = FALSE) {
    // Check if this is a summer internship for priority ranking
    $internship_type = $data['internship_type'] ?? '';
    $is_summer_internship = ($internship_type === 'summer_internship');
    
    $form['faculty_review_status'] = [
      '#type' => 'select',
      '#title' => $this->t('Faculty Review Status'),
      '#options' => [
        '' => '-- Select Status --',
        'accept' => '✅ Accept',
        'reject' => '❌ Reject',
      ],
      '#default_value' => $data['faculty_review_status'] ?? '',
      '#required' => !$is_already_reviewed,
      '#disabled' => $is_already_reviewed,
      '#description' => $this->t('Accept or Reject this application.'),
    ];
    
    // Add selection priority field for summer internship
    if ($is_summer_internship) {
      // Get existing priority from custom table
      $existing_priority = '';
      $existing_review = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['selection_priority'])
        ->condition('submission_id', $submission_id)
        ->condition('faculty_uid', $this->currentUser->id())
        ->execute()
        ->fetchField();
      if ($existing_review) {
        $existing_priority = $existing_review;
      }
      
      $form['selection_priority'] = [
        '#type' => 'number',
        '#title' => $this->t('Selection Priority / Ranking'),
        '#min' => 1,
        '#step' => 1,
        '#default_value' => $existing_priority,
        '#disabled' => $is_already_reviewed,
        '#description' => $this->t('Rank this candidate (1 = highest priority, higher numbers = lower priority). <strong>Required when approving.</strong> This helps Dean SA identify top candidates for first batch of offers.'),
        '#states' => [
          'visible' => [
            ':input[name="faculty_review_status"]' => ['value' => 'accept'],
          ],
          'required' => [
            ':input[name="faculty_review_status"]' => ['value' => 'accept'],
          ],
        ],
        '#prefix' => '<div class="selection-priority-field">',
        '#suffix' => '</div>',
      ];
    }

    // Get existing comments from custom table
    $existing_comments = '';
    $existing_review = \Drupal::database()->select('avt_internship_faculty_reviews', 'fr')
      ->fields('fr', ['faculty_comments'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $this->currentUser->id())
      ->execute()
      ->fetchField();
    if ($existing_review) {
      $existing_comments = $existing_review;
    }
    
    $form['faculty_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Faculty Comments'),
      '#default_value' => $existing_comments,
      '#rows' => 6,
      '#disabled' => $is_already_reviewed,
      '#description' => $this->t('Provide constructive feedback to help the student.'),
    ];

    $form['faculty_review_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Review Date'),
      '#default_value' => date('Y-m-d'),
      '#attributes' => ['readonly' => 'readonly'],
      '#disabled' => $is_already_reviewed,
      '#description' => $this->t('Date of this review (automatically set to today).'),
    ];
  }

  /**
   * Create form element from webform field configuration.
   */
  protected function createFormElement($field_key, $field_config, $current_value) {
    $element = [
      '#title' => $field_config['#title'] ?? $this->formatFieldLabel($field_key),
      '#default_value' => $current_value,
      '#required' => !empty($field_config['#required']),
    ];
    
    // Add description if available
    if (!empty($field_config['#description'])) {
      $element['#description'] = $field_config['#description'];
    }
    
    // Handle different field types
    $field_type = $field_config['#type'] ?? 'textfield';
    
    switch ($field_type) {
      case 'select':
        $element['#type'] = 'select';
        $element['#options'] = $field_config['#options'] ?? [];
        $element['#empty_option'] = $field_config['#empty_option'] ?? '-- Select --';
        break;
        
      case 'textarea':
        $element['#type'] = 'textarea';
        $element['#rows'] = $field_config['#rows'] ?? 4;
        break;
        
      case 'textfield':
        $element['#type'] = 'textfield';
        break;
        
      case 'email':
        $element['#type'] = 'email';
        break;
        
      case 'date':
        $element['#type'] = 'date';
        break;
        
      case 'radios':
        $element['#type'] = 'radios';
        $element['#options'] = $field_config['#options'] ?? [];
        break;
        
      case 'checkboxes':
        $element['#type'] = 'checkboxes';
        $element['#options'] = $field_config['#options'] ?? [];
        break;
        
      case 'number':
        $element['#type'] = 'number';
        if (isset($field_config['#min'])) $element['#min'] = $field_config['#min'];
        if (isset($field_config['#max'])) $element['#max'] = $field_config['#max'];
        $element['#step'] = $field_config['#step'] ?? 1;
        break;
        
      default:
        $element['#type'] = 'textfield';
        break;
    }
    
    return $element;
  }

  /**
   * Format field label from machine name.
   */
  protected function formatFieldLabel($field_name) {
    return ucwords(str_replace(['_', '-'], ' ', $field_name));
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Check if already reviewed (prevent resubmission)
    $is_already_reviewed = $form_state->get('is_already_reviewed');
    if ($is_already_reviewed === TRUE) {
      $form_state->setErrorByName('', $this->t('This review has already been submitted and cannot be modified. Contact admin if changes are needed.'));
      return;
    }
    
    // Check if review is allowed (all references approved)
    $can_review = $form_state->get('can_review');
    if ($can_review === FALSE) {
      $form_state->setErrorByName('', $this->t('Cannot submit review: All references must be approved first.'));
      return;
    }
    
    // Validate capacity for accept actions
    $capacity_service = \Drupal::service('avt_internship.faculty_capacity');
    $faculty_uid = $this->currentUser->id();
    $submission_id = $form_state->get('submission_id');
    $submission = WebformSubmission::load($submission_id);
    
    if ($submission) {
      $data = $submission->getData();
      $students_required = isset($data['students_required']) ? (int)$data['students_required'] : 1;

      // Multi-preference validation
      if ($form_state->get('is_multi_preference')) {
        $preferences = $form_state->get('faculty_preferences');
        
        foreach ($preferences as $preference) {
          $pref_num = $preference['preference_number'];
          
          // Skip validation for already-reviewed preferences
          $is_reviewed = $form_state->getValue("is_reviewed_{$pref_num}");
          if ($is_reviewed === '1') {
            continue;
          }
          
          $status = $form_state->getValue("status_{$pref_num}");
          $priority = $form_state->getValue("priority_{$pref_num}");
          
          // Check capacity if accepting
          if ($status === 'accept') {
            $capacity_check = $capacity_service->canAcceptStudents($faculty_uid, $students_required);
            if (!$capacity_check['can_accept']) {
              $form_state->setErrorByName("status_{$pref_num}", 
                $this->t('Cannot accept @label: @reason', [
                  '@label' => $this->getPreferenceLabel($pref_num),
                  '@reason' => $capacity_check['reason']
                ])
              );
            }
          }
          
          // If accept, priority is required
          if ($status === 'accept' && empty($priority)) {
            $form_state->setErrorByName("priority_{$pref_num}", 
              $this->t('Priority ranking is required when approving @label.', [
                '@label' => $this->getPreferenceLabel($pref_num)
              ])
            );
          }
        }
        return; // Skip single-preference validation
      }
      
      // Single preference - check capacity
      $faculty_review_status = $form_state->getValue('faculty_review_status');
      if ($faculty_review_status === 'accept') {
        $capacity_check = $capacity_service->canAcceptStudents($faculty_uid, $students_required);
        if (!$capacity_check['can_accept']) {
          $form_state->setErrorByName('faculty_review_status', 
            $this->t('Cannot accept this application: @reason', [
              '@reason' => $capacity_check['reason']
            ])
          );
          return;
        }
      }
    }

    // Validate selection_priority for summer internship
    if ($submission) {
      $data = $submission->getData();
      $internship_type = $data['internship_type'] ?? '';
      $faculty_review_status = $form_state->getValue('faculty_review_status');
      
      // For summer internship, priority is required when approving
      if ($internship_type === 'summer_internship' && $faculty_review_status === 'accept') {
        $selection_priority = $form_state->getValue('selection_priority');
        if (empty($selection_priority)) {
          $form_state->setErrorByName('selection_priority', $this->t('Selection Priority is required when approving summer internship applications.'));
        } elseif ($selection_priority < 1) {
          $form_state->setErrorByName('selection_priority', $this->t('Selection Priority must be 1 or higher.'));
        } else {
          // Check if this priority is already used by another accepted application
          $webform_id = $submission->getWebform()->id();
          $current_user_id = $this->currentUser->id();
          
          // Query to find other submissions with same priority from this faculty
          $database = \Drupal::database();
          $query = $database->select('webform_submission', 'ws');
          $query->join('webform_submission_data', 'wsd_status', 'ws.sid = wsd_status.sid');
          $query->join('webform_submission_data', 'wsd_priority', 'ws.sid = wsd_priority.sid');
          $query->fields('ws', ['sid']);
          $query->fields('wsd_priority', ['value']);
          $query->condition('ws.webform_id', $webform_id);
          $query->condition('ws.uid', $current_user_id);
          $query->condition('ws.sid', $submission_id, '<>'); // Exclude current submission
          $query->condition('wsd_status.name', 'faculty_review_status');
          $query->condition('wsd_status.value', 'accept');
          $query->condition('wsd_priority.name', 'selection_priority');
          $query->condition('wsd_priority.value', (string) $selection_priority);
          
          $existing_count = $query->countQuery()->execute()->fetchField();
          
          if ($existing_count > 0) {
            $this->messenger->addWarning($this->t('⚠️ Note: You have already assigned priority @priority to @count other student(s). When priorities are equal, the system will use application submission date as a tiebreaker. Consider using unique priorities for clearer ranking.', [
              '@priority' => $selection_priority,
              '@count' => $existing_count,
            ]));
          }
        }
      }
    }
    
    // Add any custom validation logic here
    $values = $form_state->getValues();
    
    // Example validation: ensure status is selected
    if (isset($values['faculty_review_status']) && empty($values['faculty_review_status'])) {
      $form_state->setErrorByName('faculty_review_status', $this->t('Please select a review status.'));
    }
    
    // Validate selection_priority for summer internship when approving
    $submission_id = $form_state->get('submission_id');
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($submission_id);
    if ($submission) {
      $data = $submission->getData();
      $internship_type = $data['internship_type'] ?? '';
      $is_summer_internship = ($internship_type === 'summer_internship');
      
      if ($is_summer_internship && $values['faculty_review_status'] === 'accept') {
        $priority = $values['selection_priority'] ?? '';
        if (empty($priority) || !is_numeric($priority) || $priority < 1) {
          $form_state->setErrorByName('selection_priority', $this->t('Selection Priority is required when approving summer internship applications. Please enter a value of 1 or higher.'));
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $submission_id = $form_state->get('submission_id');
    $webform_id = $form_state->get('webform_id');

    // Check if multi-preference mode
    if ($form_state->get('is_multi_preference')) {
      $this->submitMultiPreferenceReview($form, $form_state);
      return;
    }

    // Original single-preference submit logic
    // Load the submission to get topic_id
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($submission_id);
    if (!$submission) {
      $this->messenger->addError('Submission not found.');
      return;
    }

    $form_values = $form_state->getValues();
    $submission_data = $submission->getData();

    try {
      // Save to custom faculty reviews table for regular internships
      // This is the ONLY source of truth for faculty reviews
      // Faculty can only submit once (no updates allowed)
      $database = \Drupal::database();
      $faculty_uid = $this->currentUser->id();
      $review_status = $form_values['faculty_review_status'] ?? 'pending';
      $faculty_comments = $form_values['faculty_comments'] ?? NULL;
      $selection_priority = $form_values['selection_priority'] ?? NULL;
      $now = time();
      
      // Get topic_id if available (for topic-based internships)
      $topic_id = $submission_data['topic_selection'] ?? $submission_data['selected_topic'] ?? $submission_data['topic'] ?? 0;
      
      // Insert new faculty review record (preference_number = 0 for regular internships)
      // Faculty submits only once - form prevents re-submission
      $database->insert('avt_internship_faculty_reviews')
        ->fields([
          'submission_id' => $submission_id,
          'faculty_uid' => $faculty_uid,
          'preference_number' => 0,
          'topic_id' => $topic_id,
          'review_status' => $review_status,
          'selection_priority' => $selection_priority,
          'faculty_comments' => $faculty_comments,
          'reviewed_at' => $now,
          'created_at' => $now,
        ])
        ->execute();

      // Add success message based on review status
      $status = $review_status ?? '';
      $status_messages = [
        'accept' => 'Application has been accepted successfully.',
        'reject' => 'Application has been rejected.',
        'needs_revision' => 'Application marked as needing revision.',
      ];

      $message = $status_messages[$status] ?? 'Faculty review has been saved successfully.';
      $this->messenger->addMessage($message);

      // Log the review action
      \Drupal::logger('avt_internship')->notice('Faculty review submitted by @user for submission @sid with status @status', [
        '@user' => $this->currentUser->getDisplayName(),
        '@sid' => $submission_id,
        '@status' => $status,
      ]);

    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error saving faculty review: @message', ['@message' => $e->getMessage()]);
      $this->messenger->addError('Error saving review. Please try again.');
      return;
    }

    // Redirect back to applications list
    $form_state->setRedirect('avt_internship.faculty_webform_applications', ['webform_id' => $webform_id]);
  }

  /**
   * Build multi-preference review form for summer internships.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param int $submission_id
   *   The submission ID.
   * @param array $faculty_preferences
   *   Array of preferences from MultiPreferenceReviewService.
   * @param array $data
   *   Submission data.
   *
   * @return array
   *   The form array.
   */
  protected function buildMultiPreferenceReview(&$form, FormStateInterface $form_state, $submission_id, $faculty_preferences, $data) {
    $form['#attached']['library'][] = 'avt_internship/faculty-form';
    $form['#attached']['library'][] = 'avt_internship/multi-preference-review';
    $form['#attributes']['class'][] = 'faculty-review-form multi-preference-review';

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
        <h3 style="margin: 0 0 10px 0; font-size: 1.5em; font-weight: 600; color: white;">🎯 Multi-Preference Review</h3>
        <p style="margin: 0; color: rgba(255, 255, 255, 0.95); font-size: 1.05em;"><strong>This student selected ' . count($faculty_preferences) . ' of your topics.</strong> Please review each preference independently below.</p>
      </div>',
      '#weight' => -100,
    ];

    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    
    // Store multi-preference mode flag
    $form_state->set('is_multi_preference', TRUE);
    $form_state->set('faculty_preferences', $faculty_preferences);

    // Build separate review section for each preference
    $has_any_editable = FALSE; // Track if any preference is editable
    
    foreach ($faculty_preferences as $index => $preference) {
      $pref_num = $preference['preference_number'];
      $topic_id = $preference['topic_id'];
      $topic_title = $preference['topic_title'];
      
      $pref_label = $this->getPreferenceLabel($pref_num);
      
      // Get existing review if any
      $existing_review = $multi_pref_service->getBestReviewForPreference($submission_id, $pref_num);
      
      // Check if this preference has already been reviewed
      $is_reviewed = !empty($existing_review) && !empty($existing_review->review_status);
      
      if (!$is_reviewed) {
        $has_any_editable = TRUE;
      }
      
      // Add visual indicator if already reviewed
      $fieldset_classes = ['preference-review-fieldset', "preference-{$pref_num}"];
      $fieldset_title = $this->t('@label: @topic', [
        '@label' => $pref_label,
        '@topic' => $topic_title,
      ]);
      
      if ($is_reviewed) {
        $fieldset_classes[] = 'reviewed-preference';
        $status_icon = $existing_review->review_status === 'accept' ? '✅' : '❌';
        $status_text = $existing_review->review_status === 'accept' ? 'Accepted' : 'Rejected';
        $fieldset_title = $this->t('@label: @topic @icon @status', [
          '@label' => $pref_label,
          '@topic' => $topic_title,
          '@icon' => $status_icon,
          '@status' => "({$status_text})",
        ]);
      }
      
      $form["preference_{$pref_num}"] = [
        '#type' => 'fieldset',
        '#title' => $fieldset_title,
        '#weight' => $pref_num,
        '#attributes' => [
          'class' => $fieldset_classes,
        ],
      ];
      
      // Add reviewed notice if already reviewed
      if ($is_reviewed) {
        $form["preference_{$pref_num}"]["reviewed_notice"] = [
          '#type' => 'markup',
          '#markup' => '<div class="alert alert-info"><strong>ℹ️ Already Reviewed:</strong> This preference has been reviewed and is now read-only. Contact admin if changes are needed.</div>',
          '#weight' => -10,
        ];
      }

      $form["preference_{$pref_num}"]["status_{$pref_num}"] = [
        '#type' => 'select',
        '#title' => $this->t('Review Status'),
        '#options' => [
          '' => '-- Select Status --',
          'accept' => '✅ Accept',
          'reject' => '❌ Reject',
        ],
        '#default_value' => $existing_review->review_status ?? '',
        '#required' => !$is_reviewed, // Not required if already reviewed (disabled field)
        '#disabled' => $is_reviewed, // Disable if already reviewed
        '#description' => $this->t('Accept or Reject this topic preference.'),
      ];

      $form["preference_{$pref_num}"]["priority_{$pref_num}"] = [
        '#type' => 'number',
        '#title' => $this->t('Selection Priority / Ranking'),
        '#min' => 1,
        '#step' => 1,
        '#default_value' => $existing_review->selection_priority ?? '',
        '#disabled' => $is_reviewed, // Disable if already reviewed
        '#description' => $this->t('Rank this candidate (1 = highest priority, higher numbers = lower priority). <strong>Required when approving.</strong>'),
        '#states' => [
          'visible' => [
            ':input[name="status_' . $pref_num . '"]' => ['value' => 'accept'],
          ],
          'required' => [
            ':input[name="status_' . $pref_num . '"]' => ['value' => 'accept'],
          ],
        ],
      ];

      $form["preference_{$pref_num}"]["comments_{$pref_num}"] = [
        '#type' => 'textarea',
        '#title' => $this->t('Comments for this Topic'),
        '#default_value' => $existing_review->faculty_comments ?? '',
        '#rows' => 4,
        '#disabled' => $is_reviewed, // Disable if already reviewed
        '#description' => $this->t('Provide specific feedback for this topic preference.'),
      ];

      // Hidden field to store topic ID
      $form["preference_{$pref_num}"]["topic_id_{$pref_num}"] = [
        '#type' => 'hidden',
        '#value' => $topic_id,
      ];
      
      // Hidden field to track if this preference is already reviewed
      $form["preference_{$pref_num}"]["is_reviewed_{$pref_num}"] = [
        '#type' => 'hidden',
        '#value' => $is_reviewed ? '1' : '0',
      ];
    }
    
    // Store if there are any editable preferences
    $form_state->set('has_any_editable', $has_any_editable);

    $form['actions'] = [
      '#type' => 'actions',
      '#weight' => 100,
    ];

    // Only show submit button if there are editable preferences
    if ($has_any_editable) {
      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save Reviews'),
        '#button_type' => 'primary',
        '#attributes' => ['class' => ['btn', 'btn-primary', 'mb-2']],
      ];
    } else {
      // All preferences already reviewed - show info message
      $form['all_reviewed_notice'] = [
        '#type' => 'markup',
        '#markup' => '<div class="alert alert-success" style="margin: 20px 0;"><strong>✅ All Reviews Complete:</strong> You have reviewed all your assigned preferences for this application. All fields are now read-only.</div>',
        '#weight' => 99,
      ];
    }

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Back to Application'),
      '#url' => Url::fromRoute('avt_internship.faculty_review_submission', ['submission_id' => $submission_id]),
      '#attributes' => ['class' => ['btn', 'btn-secondary']],
    ];

    return $form;
  }

  /**
   * Get label for preference number.
   *
   * @param int $preference_number
   *   1, 2, or 3.
   *
   * @return string
   *   Formatted label.
   */
  protected function getPreferenceLabel($preference_number) {
    $labels = [
      1 => '1st Preference',
      2 => '2nd Preference',
      3 => '3rd Preference',
    ];
    return $labels[$preference_number] ?? "Preference {$preference_number}";
  }

  /**
   * Submit handler for multi-preference reviews.
   */
  protected function submitMultiPreferenceReview(&$form, FormStateInterface $form_state) {
    $submission_id = $form_state->get('submission_id');
    $webform_id = $form_state->get('webform_id');
    $preferences = $form_state->get('faculty_preferences');
    
    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    $saved_count = 0;
    $skipped_count = 0;

    try {
      foreach ($preferences as $preference) {
        $pref_num = $preference['preference_number'];
        
        // Skip already-reviewed preferences
        $is_reviewed = $form_state->getValue("is_reviewed_{$pref_num}");
        if ($is_reviewed === '1') {
          $skipped_count++;
          continue;
        }
        
        $topic_id = $form_state->getValue("topic_id_{$pref_num}");
        $status = $form_state->getValue("status_{$pref_num}");
        $priority = $form_state->getValue("priority_{$pref_num}");
        $comments = $form_state->getValue("comments_{$pref_num}");

        // Save review for this preference
        $multi_pref_service->saveFacultyReview(
          $submission_id,
          $this->currentUser->id(),
          $pref_num,
          $topic_id,
          $status,
          $priority,
          $comments
        );
        
        $saved_count++;
      }

      // Success messages
      if ($saved_count > 0) {
        $this->messenger->addMessage($this->t('✅ Successfully saved reviews for @count preference(s).', [
          '@count' => $saved_count,
        ]));
      }
      
      if ($skipped_count > 0) {
        $this->messenger->addMessage($this->t('ℹ️ Skipped @count already-reviewed preference(s).', [
          '@count' => $skipped_count,
        ]));
      }

      // Log the action
      \Drupal::logger('avt_internship')->notice('Multi-preference review submitted by @user for submission @sid (@count new, @skipped skipped)', [
        '@user' => $this->currentUser->getDisplayName(),
        '@sid' => $submission_id,
        '@count' => $saved_count,
        '@skipped' => $skipped_count,
      ]);

    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error saving multi-preference review: @message', ['@message' => $e->getMessage()]);
      $this->messenger->addError('Error saving reviews. Please try again.');
      return;
    }

    // Redirect back to applications list
    $form_state->setRedirect('avt_internship.faculty_webform_applications', ['webform_id' => $webform_id]);
  }

}