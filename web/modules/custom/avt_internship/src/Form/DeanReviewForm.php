<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Url;
use Drupal\webform\Entity\Webform;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Dean Review Form for webform submissions.
 */
class DeanReviewForm extends FormBase {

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
   * The waitlist management service.
   *
   * @var \Drupal\avt_internship\Service\WaitlistManagementService
   */
  protected $waitlistManagement;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a new DeanReviewForm object.
   */
  public function __construct(AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager, MessengerInterface $messenger, $waitlist_management = NULL) {
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->waitlistManagement = $waitlist_management;
    $this->database = \Drupal::database();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('current_user'),
      $container->get('entity_type.manager'),
      $container->get('messenger'),
      $container->has('avt_internship.waitlist_management') ? $container->get('avt_internship.waitlist_management') : NULL
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_dean_review';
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
    $data = $submission->getData();

    // Check if already reviewed - get from custom table
    $application_status = $this->getDeanDecisionFromTable($submission_id);
    $is_reviewed = !empty($application_status) && $application_status !== 'pending';
    $admin_reviewer = $data['admin_reviewer'] ?? '';
    $admin_review_date = $data['admin_review_date'] ?? '';

    // Store submission ID for use in submit handler
    $form_state->set('submission_id', $submission_id);
    $form_state->set('webform_id', $webform->id());

    // Get webform elements and find admin processing section
    $elements = $webform->getElementsInitialized();
    $admin_section_key = 'admin_processing_section';

    // Use dean form library without JavaScript
    $form['#attached']['library'][] = 'avt_internship/dashboard-styles';
    $form['#attributes']['class'][] = 'dean-review-form';

    $applicant_name = $data['name'] ?? $data['full_name'] ?? 'Unknown Applicant';
    
    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '
      <div class="form-header dean-form-header">
        <h3>👨‍💼 Dean SA Review</h3>
        <p>Dean SA review for <strong>' . htmlspecialchars($applicant_name) . '</strong></p>
        <div class="submission-info">
          <span>Webform: ' . htmlspecialchars($webform->label()) . '</span>
          <span>Submission ID: #' . $submission_id . '</span>
        </div>
      </div>',
    ];

    // If already reviewed, show message and disable form
    if ($is_reviewed) {
      $formatted_date = !empty($admin_review_date) ? date('F j, Y \a\t g:i A', strtotime($admin_review_date)) : 'Unknown date';
      $form['already_reviewed'] = [
        '#type' => 'markup',
        '#markup' => '
        <div class="alert alert-warning" style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 5px;">
          <h4 style="color: #856404; margin-top: 0;">⚠️ Dean SA Review Already Completed</h4>
          <p><strong>Status:</strong> ' . ucfirst(htmlspecialchars($application_status)) . '</p>
          <p><strong>Reviewed by:</strong> ' . htmlspecialchars($admin_reviewer) . '</p>
          <p><strong>Review date:</strong> ' . htmlspecialchars($formatted_date) . '</p>
          <p style="margin-bottom: 0;"><em>This application has already been reviewed. To modify the review, please contact the system administrator.</em></p>
        </div>',
      ];
      
      $form['actions'] = [
        '#type' => 'actions',
      ];
      
      $form['actions']['back'] = [
        '#type' => 'link',
        '#title' => $this->t('← Back to Applications'),
        '#url' => Url::fromRoute('avt_internship.dean_webform_applications', ['webform_id' => $webform->id()]),
        '#attributes' => ['class' => ['btn', 'btn-secondary']],
      ];
      
      return $form;
    }

    // Check if all faculty reviews are complete (for summer internships)
    $internship_type = $data['internship_type'] ?? '';
    $is_summer = $internship_type === 'summer_internship';
    $all_faculty_reviews_complete = TRUE; // Default for non-summer
    
    if ($is_summer) {
      $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
      $review_progress = $multi_pref_service->getFacultyReviewProgress($submission_id);
      $all_faculty_reviews_complete = $review_progress['complete'] ?? FALSE;
    }

    // Display current faculty review status
    $this->addFacultyStatusDisplay($form, $data, $submission_id);

    // If faculty reviews are not complete, block the form
    if (!$all_faculty_reviews_complete) {
      $review_progress_text = '';
      if ($is_summer && isset($review_progress)) {
        $review_progress_text = ' Currently ' . $review_progress['reviewed_count'] . ' out of ' . $review_progress['total_count'] . ' faculty reviews completed.';
      }
      
      $form['faculty_pending'] = [
        '#type' => 'markup',
        '#markup' => '
        <div class="alert alert-warning" style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 5px;">
          <h4 style="color: #856404; margin-top: 0;">⏳ Waiting for Faculty Reviews</h4>
          <p>All faculty members must complete their reviews before Dean SA review can begin.' . $review_progress_text . '</p>
          <p style="margin-bottom: 0;"><em>Please check back once all faculty reviews are complete.</em></p>
        </div>',
      ];
      
      $form['actions'] = [
        '#type' => 'actions',
      ];
      
      $form['actions']['back'] = [
        '#type' => 'link',
        '#title' => $this->t('← Back to Applications'),
        '#url' => Url::fromRoute('avt_internship.dean_webform_applications', ['webform_id' => $webform->id()]),
        '#attributes' => ['class' => ['btn', 'btn-secondary']],
      ];
      
      return $form;
    }

    // All faculty reviews complete - show the dean review form
    // For summer internships, use preference-based review (already built in addFacultyStatusDisplay)
    // For regular internships, show traditional single review fields
    if (!$is_summer) {
      // Check if admin processing section exists in webform
      if (isset($elements[$admin_section_key])) {
        $admin_section = $elements[$admin_section_key];
        $this->buildDeanSAReviewFields($form, $admin_section, $data);
      } else {
        // Fallback to default admin fields
        $this->buildDefaultAdminFields($form, $data);
      }
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Dean/SA Review'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary', 'mb-2']],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Back to Applications'),
      '#url' => Url::fromRoute('avt_internship.dean_webform_applications', ['webform_id' => $webform->id()]),
      '#attributes' => ['class' => ['btn', 'btn-secondary']],
    ];

    return $form;
  }

  /**
   * Add faculty review status display section.
   */
  protected function addFacultyStatusDisplay(&$form, $data, $submission_id) {
    $internship_type = $data['internship_type'] ?? '';
    $is_summer = $internship_type === 'summer_internship';
    
    // For summer internships, show preference-based dean review form
    if ($is_summer) {
      $this->buildPreferenceBasedReviewForm($form, $submission_id);
    } else {
      // For regular internships, show standard single review
      // Get faculty review from custom table
      $review = $this->database->select('avt_internship_faculty_reviews', 'fr')
        ->fields('fr', ['review_status', 'faculty_comments', 'faculty_uid', 'reviewed_at'])
        ->condition('submission_id', $submission_id)
        ->execute()
        ->fetch();
      
      $faculty_status = $review ? $review->review_status : 'pending';
      $faculty_comments = $review ? $review->faculty_comments : '';
      $faculty_reviewer_uid = $review ? $review->faculty_uid : NULL;
      $faculty_reviewer = '';
      if ($faculty_reviewer_uid) {
        $user = \Drupal\user\Entity\User::load($faculty_reviewer_uid);
        $faculty_reviewer = $user ? $user->getDisplayName() : '';
      }
      $faculty_review_date = $review && $review->reviewed_at ? date('Y-m-d', $review->reviewed_at) : '';

      $status_icons = [
        'accept' => '✅',
        'reject' => '❌',
        'pending' => '⏳'
      ];

      $status_labels = [
        'accept' => 'Accepted',
        'reject' => 'Rejected',
        'pending' => 'Pending Review'
      ];

      $icon = $status_icons[$faculty_status] ?? '⏳';
      $label = $status_labels[$faculty_status] ?? 'Unknown Status';

      $faculty_info = '';
      if ($faculty_reviewer) {
        $faculty_info .= '<p><strong>Reviewed by:</strong> ' . htmlspecialchars($faculty_reviewer) . '</p>';
      }
      if ($faculty_review_date) {
        $faculty_info .= '<p><strong>Review date:</strong> ' . htmlspecialchars($faculty_review_date) . '</p>';
      }
      
      if ($faculty_comments) {
        $faculty_info .= '<p><strong>Faculty Comments:</strong></p><div class="faculty-comments">' . nl2br(htmlspecialchars($faculty_comments)) . '</div>';
      }

      $form['faculty_status_display'] = [
        '#type' => 'markup',
        '#markup' => '
        <div class="faculty-status-display">
          <h4>🎓 Faculty Review Status</h4>
          <div class="status-info">
            <div class="status-badge ' . strtolower(str_replace('_', '-', $faculty_status)) . '">
              ' . $icon . ' ' . htmlspecialchars($label) . '
            </div>
            ' . $faculty_info . '
          </div>
        </div>',
      ];
    }
  }

  /**
   * Build preference-based review form for summer internships.
   */
  protected function buildPreferenceBasedReviewForm(&$form, $submission_id) {
    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    $preferences = $multi_pref_service->getPreferencesWithDeanReviewStatus($submission_id);
    
    if (empty($preferences)) {
      $form['no_preferences'] = [
        '#type' => 'markup',
        '#markup' => '<div class="alert alert-warning">No preferences found for this application.</div>',
      ];
      return;
    }

    $form['#tree'] = TRUE;
    
    $form['preferences_header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="preferences-header"><h4>🎓 Preference-Based Dean Review</h4><p>Review and decide on each preference separately:</p></div>',
    ];

    foreach ($preferences as $pref_num => $pref_data) {
      $faculty_review = $pref_data['faculty_review'];
      $dean_review = $pref_data['dean_review'] ?? NULL;
      
      // Faculty status badge
      $faculty_status_badge = '';
      if ($faculty_review) {
        $status_icon = $faculty_review['status'] === 'accept' ? '✅' : '❌';
        $status_text = $faculty_review['status'] === 'accept' ? 'Accepted' : ($faculty_review['status'] === 'reject' ? 'Rejected' : ucfirst($faculty_review['status']));
        $priority = $faculty_review['selection_priority'] ?? 'N/A';
        $badge_class = $faculty_review['status'] === 'accept' ? 'success' : ($faculty_review['status'] === 'reject' ? 'danger' : 'secondary');
        $faculty_status_badge = '<span class="badge bg-' . $badge_class . '">' 
          . $status_icon . ' ' . $status_text . '</span> <span class="badge bg-secondary">Priority: #' . $priority . '</span>';
      } else {
        $faculty_status_badge = '<span class="badge bg-warning">⚠️ Not Reviewed Yet</span>';
      }

      $form['preference_' . $pref_num] = [
        '#type' => 'details',
        '#title' => 'Preference #' . $pref_num . ': ' . $pref_data['topic_title'],
        '#open' => TRUE,
      ];

      $form['preference_' . $pref_num]['info'] = [
        '#type' => 'markup',
        '#markup' => '
          <div class="preference-info" style="background-color: #f8f9fa; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
            <p><strong>Topic:</strong> ' . htmlspecialchars($pref_data['topic_title']) . ' (' . htmlspecialchars($pref_data['topic_code']) . ')</p>
            <p><strong>Faculty:</strong> ' . htmlspecialchars($pref_data['faculty_name']) . '</p>
            <p><strong>Faculty Decision:</strong> ' . $faculty_status_badge . '</p>
          </div>',
      ];

      // Dean review fields for this preference
      $current_dean_decision = '';
      if ($faculty_review && !empty($faculty_review['dean_decision'])) {
        $current_dean_decision = $faculty_review['dean_decision'];
      }
      
      $form['preference_' . $pref_num]['dean_decision'] = [
        '#type' => 'select',
        '#title' => $this->t('Dean Decision'),
        '#options' => [
          '' => '-- Select Decision --',
          'approved' => '✅ Approve',
          'rejected' => '❌ Reject',
        ],
        '#default_value' => $current_dean_decision,
        '#required' => TRUE,
        '#attributes' => ['class' => ['form-select']],
        '#description' => $this->t('Approve or reject this preference. Waitlist and other statuses will be managed in the offer letter stage.'),
      ];

      $current_dean_comments = '';
      if ($faculty_review && !empty($faculty_review['dean_comments'])) {
        $current_dean_comments = $faculty_review['dean_comments'];
      }

      $form['preference_' . $pref_num]['dean_comments'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Dean Comments'),
        '#rows' => 3,
        '#default_value' => $current_dean_comments,
        '#description' => $this->t('Optional comments for this preference.'),
      ];

      // Hidden field to store topic_id
      $form['preference_' . $pref_num]['topic_id'] = [
        '#type' => 'hidden',
        '#value' => $pref_data['topic_id'],
      ];
      
      // Hidden field to store review_id
      $form['preference_' . $pref_num]['review_id'] = [
        '#type' => 'hidden',
        '#value' => $faculty_review ? $faculty_review['id'] : NULL,
      ];
    }
  }

  /**
   * Build multi-preference review display for summer internships.
   * 
   * Uses the unified display method from DeanDashboardController.
   */
  protected function buildMultiPreferenceReviewDisplay($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::buildReviewDisplay($submission_id);
  }  /**
   * Build dean/SA review fields dynamically from webform configuration.
   */
  protected function buildDeanSAReviewFields(&$form, $admin_section, $data) {
    $current_user = $this->currentUser;
    
    // Skip non-field elements
    $skip_keys = ['#type', '#title', '#description', '#access_create_roles', '#access_update_roles', '#access_view_roles'];
    
    // Skip fields managed elsewhere: lifecycle from offer manager, dean decisions from custom table
    $skip_fields = ['internship_lifecycle_status', 'lifecycle_updated_by', 'lifecycle_updated_at', 'application_status', 'dean_review_status', 'admin_comments', 'dean_comments'];
    
    foreach ($admin_section as $field_key => $field_config) {
      if (in_array($field_key, $skip_keys) || in_array($field_key, $skip_fields) || strpos($field_key, '#') === 0) {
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
        $form[$field_key] = $form_element;
      }
    }
  }

  /**
   * Build default administrative review fields.
   */
  protected function buildDefaultAdminFields(&$form, $data) {
    $faculty_status = (isset($data['faculty_review_status']) && !empty($data['faculty_review_status'])) 
      ? $data['faculty_review_status'] 
      : 'pending';
    // Get dean decision from custom table instead of webform data
    $submission_id = \Drupal::request()->get('submission_id');
    $current_admin_status = $submission_id ? $this->getDeanDecisionFromTable($submission_id) : 'pending';
    
    // Show different fields based on workflow stage
    if ($faculty_status === 'accept') {
      if ($current_admin_status === 'pending' || in_array($current_admin_status, ['submitted', 'under_review'])) {
        // Admin processing stage - simplified to Approve/Reject only
        $form['dean_decision_field'] = [
          '#type' => 'select',
          '#title' => $this->t('Administrative Decision'),
          '#options' => [
            '' => '-- Select Administrative Decision --',
            'approved' => '✅ Approve',
            'rejected' => '❌ Reject',
          ],
          '#default_value' => '',
          '#required' => TRUE,
          '#description' => $this->t('Approve or reject this application. Other statuses will be managed in the offer letter stage.'),
        ];

        $form['admin_comments'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Administrative Comments'),
          '#default_value' => $data['admin_comments'] ?? '',
          '#rows' => 4,
          '#description' => $this->t('Optional comments regarding this decision.'),
        ];
        
      } elseif ($current_admin_status === 'approved') {
        // Dean review stage - simplified to Approve/Reject only
        $form['dean_review_status'] = [
          '#type' => 'select',
          '#title' => $this->t('Dean Review Decision'),
          '#options' => [
            '' => '-- Select Dean Decision --',
            'dean_approved' => '✅ Approve',
            'dean_rejected' => '❌ Reject',
          ],
          '#default_value' => '',
          '#required' => TRUE,
          '#description' => $this->t('Approve or reject this application. Other statuses will be managed in the offer letter stage.'),
        ];

        $form['dean_comments'] = [
          '#type' => 'textarea',
          '#title' => $this->t('Dean Comments'),
          '#default_value' => $data['dean_comments'] ?? '',
          '#rows' => 4,
          '#description' => $this->t('Optional comments regarding this decision.'),
        ];
        
        // Show current admin status as read-only
        $form['current_admin_status'] = [
          '#type' => 'item',
          '#title' => $this->t('Administrative Status'),
          '#markup' => '<strong>✅ Approved by Administration</strong>',
          '#description' => $this->t('This application has been approved and is ready for dean review.'),
        ];
      } else {
        // Already processed - show status
        $form['current_status'] = [
          '#type' => 'item',
          '#title' => $this->t('Current Status'),
          '#markup' => '<strong>' . ucfirst(str_replace('_', ' ', $current_admin_status)) . '</strong>',
          '#description' => $this->t('This application has already been processed.'),
        ];
      }
    } else {
      // Faculty rejected or still pending
      $form['faculty_status_info'] = [
        '#type' => 'item',
        '#title' => $this->t('Faculty Review Status'),
        '#markup' => '<strong>' . ucfirst(str_replace('_', ' ', $faculty_status)) . '</strong>',
        '#description' => $faculty_status === 'pending' ? 
          $this->t('This application is still awaiting faculty review.') :
          $this->t('This application was rejected by faculty.'),
      ];
    }

    // Always add reviewer and date fields
    $form['admin_reviewer'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Reviewed By'),
      '#default_value' => $data['admin_reviewer'] ?? $this->currentUser->getDisplayName(),
      '#attributes' => ['readonly' => 'readonly'],
      '#description' => $this->t('Dean/SA conducting this review.'),
    ];

    $form['admin_review_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Review Date'),
      '#default_value' => date('Y-m-d'),
      '#attributes' => ['readonly' => 'readonly'],
      '#description' => $this->t('Date of this Dean/SA review.'),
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
    // Add any custom validation logic here
    $values = $form_state->getValues();
    
    // Check if this is a summer internship (preference-based review)
    $has_preferences = FALSE;
    $all_preferences_have_decisions = TRUE;
    $missing_preference_numbers = [];
    
    foreach ($values as $key => $value) {
      if (strpos($key, 'preference_') === 0 && is_array($value)) {
        $has_preferences = TRUE;
        $pref_num = str_replace('preference_', '', $key);
        
        // Check if dean_decision is set and not empty
        if (!isset($value['dean_decision']) || empty($value['dean_decision'])) {
          $all_preferences_have_decisions = FALSE;
          $missing_preference_numbers[] = $pref_num;
        }
      }
    }
    
    // If this is a preference-based form, validate all preferences have decisions
    if ($has_preferences) {
      if (!$all_preferences_have_decisions) {
        foreach ($missing_preference_numbers as $pref_num) {
          $form_state->setErrorByName('preference_' . $pref_num . '][dean_decision', 
            $this->t('Please select a decision for Preference #@num.', ['@num' => $pref_num]));
        }
      }
    } else {
      // For regular internships, validate that a decision is selected (either dean_decision_field or dean_review_status)
      $has_decision = isset($values['dean_decision_field']) && !empty($values['dean_decision_field']);
      $has_dean_status = isset($values['dean_review_status']) && !empty($values['dean_review_status']);
      
      if (!$has_decision && !$has_dean_status) {
        $form_state->setErrorByName('dean_decision_field', $this->t('Please select a decision.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $submission_id = $form_state->get('submission_id');
    $webform_id = $form_state->get('webform_id');

    // Load the submission
    $submission = $this->entityTypeManager->getStorage('webform_submission')->load($submission_id);
    if (!$submission) {
      $this->messenger->addError('Submission not found.');
      return;
    }

    // Get current data and update with new values
    $current_data = $submission->getData();
    $form_values = $form_state->getValues();
    
    $internship_type = $current_data['internship_type'] ?? '';
    $is_summer = $internship_type === 'summer_internship';

    // Remove form API elements
    unset($form_values['form_build_id'], $form_values['form_token'], $form_values['form_id'], $form_values['op'], $form_values['submit']);

    try {
      // Handle preference-based reviews for summer internships
      if ($is_summer) {
        $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
        $preferences_saved = 0;
        
        foreach ($form_values as $key => $value) {
          if (strpos($key, 'preference_') === 0 && is_array($value)) {
            // Get review_id from hidden field
            $review_id = $value['review_id'] ?? NULL;
            
            if (!$review_id) {
              \Drupal::logger('avt_internship')->warning('Review ID not found for preference @key', ['@key' => $key]);
              continue;
            }
            
            // Save dean review to faculty review record using unique review ID
            $review_data = [
              'dean_decision' => $value['dean_decision'],
              'dean_comments' => $value['dean_comments'] ?? NULL,
            ];
            
            $multi_pref_service->saveDeanReview($review_id, $review_data);
            $preferences_saved++;
          }
        }
        
        // Calculate overall status from preference reviews
        $overall_status = $multi_pref_service->getOverallDeanStatus($submission_id);
        
        // Update submission metadata (status is now in custom table, not webform data)
        $current_data['admin_reviewer'] = $this->currentUser->getDisplayName();
        $current_data['admin_reviewer_id'] = $this->currentUser->id();
        $current_data['admin_review_timestamp'] = time();
        $current_data['admin_review_date'] = date('Y-m-d H:i:s');
        
        $submission->setData($current_data);
        $submission->save();
        
        $this->messenger->addStatus($this->t('Saved @count preference reviews. Overall status: @status', [
          '@count' => $preferences_saved,
          '@status' => ucfirst(str_replace('_', ' ', $overall_status)),
        ]));
        
        // Redirect to offer manager if any preference is approved
        if ($overall_status === 'approved' || $overall_status === 'partially_approved') {
          $form_state->setRedirect('avt_internship.offer_manager', [
            'webform_id' => $webform_id,
            'submission_id' => $submission_id,
          ]);
        } else {
          // Rejected or other status - redirect to applications list
          $form_state->setRedirect('avt_internship.dean_webform_applications', ['webform_id' => $webform_id]);
        }
        
        // Early return for summer internships - redirect already set
        return;
      }
      else {
        // Handle regular (non-summer) internship reviews
        // Save dean decision to custom table (field name is dean_decision_field, not saved to webform data)
        $dean_decision = $form_values['dean_decision_field'] ?? $form_values['dean_review_status'] ?? NULL;
        $dean_comments = $form_values['admin_comments'] ?? $form_values['dean_comments'] ?? NULL;
        
        if ($dean_decision) {
          // Save to custom table (InternshipHelper will handle the storage)
          \Drupal\avt_internship\Helper\InternshipHelper::saveDeanDecision(
            $submission_id,
            $dean_decision,
            $dean_comments,
            $this->currentUser->id()
          );
        }

        // Update only metadata in webform submission (not decision/status)
        $current_data['admin_reviewer'] = $this->currentUser->getDisplayName();
        $current_data['admin_reviewer_id'] = $this->currentUser->id();
        $current_data['admin_review_timestamp'] = time();
        $current_data['admin_review_date'] = date('Y-m-d H:i:s');

        // Save updated metadata to webform submission
        $submission->setData($current_data);
        $submission->save();

        // Add success message for regular internships
        $message = 'Review has been saved successfully.';
        
        if (!empty($form_values['dean_decision_field'])) {
          $status = $form_values['dean_decision_field'];
          $status_messages = [
            'approved' => 'Application has been approved for dean review.',
            'rejected' => 'Application has been rejected.',
            'on_hold' => 'Application has been placed on hold.',
            'withdrawn' => 'Application marked as withdrawn.',
          ];
          $message = $status_messages[$status] ?? $message;
        }
        
        if (!empty($form_values['dean_review_status'])) {
          $dean_status = $form_values['dean_review_status'];
          $dean_messages = [
            'dean_approved' => 'Application has been approved by the dean.',
            'dean_rejected' => 'Application has been rejected by the dean.',
            'dean_on_hold' => 'Application has been placed on hold by the dean.',
            'dean_needs_info' => 'Additional information has been requested.',
          ];
          $message = $dean_messages[$dean_status] ?? $message;
        }

        $this->messenger->addStatus($message);
      }

      // Log the review action
      $log_status = $form_values['dean_review_status'] ?? $form_values['dean_decision_field'] ?? 'unknown';
      \Drupal::logger('avt_internship')->notice('Dean administrative review submitted by @user for submission @sid with status @status', [
        '@user' => $this->currentUser->getDisplayName(),
        '@sid' => $submission_id,
        '@status' => $log_status,
      ]);

      // Check if this is a summer internship rejection - trigger waitlist promotion
      if ($this->waitlistManagement) {
        $is_rejection = ($form_values['dean_decision_field'] ?? '') === 'rejected' || 
                       ($form_values['dean_review_status'] ?? '') === 'dean_rejected';
        
        if ($is_rejection) {
          $webform = $submission->getWebform();
          $elements = $webform->getElementsDecoded();
          $internship_type = $elements['internship_type']['#default_value'] ?? NULL;

          if ($internship_type === 'summer_internship') {
            // Check if this candidate had an offer_batch assigned (was selected for a batch)
            $database = \Drupal::database();
            $offer_batch = $database->select('avt_internship_offer_tracking', 'ot')
              ->fields('ot', ['offer_batch'])
              ->condition('submission_id', $submission_id)
              ->execute()
              ->fetchField();

            // Only promote if this candidate was part of a batch (not just waitlisted)
            if ($offer_batch !== FALSE && $offer_batch !== NULL) {
              $promotion_result = $this->waitlistManagement->promoteNextCandidate($webform->id(), $submission_id);
              
              if ($promotion_result && $promotion_result['success']) {
                \Drupal::logger('avt_internship')->info('Auto-promoted submission @promoted_sid from waitlist after Dean SA rejected @rejected_sid', [
                  '@promoted_sid' => $promotion_result['submission_id'],
                  '@rejected_sid' => $submission_id,
                ]);
                
                $this->messenger->addStatus($this->t('Next candidate (@name) has been automatically promoted from the waitlist.', [
                  '@name' => $promotion_result['applicant_name'],
                ]));
              }
            }
          }
        }
      }

    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error saving dean review: @message', ['@message' => $e->getMessage()]);
      $this->messenger->addError('Error saving administrative review. Please try again.');
      return;
    }

    // Determine redirect based on dean decision
    $dean_decision = $form_values['dean_decision_field'] ?? '';
    $dean_review_status = $form_values['dean_review_status'] ?? '';
    
    // Redirect to offer manager page if approved, otherwise back to applications list
    if ($dean_decision === 'approved' || $dean_review_status === 'dean_approved') {
      // Redirect to offer manager page where user can generate and send offer letter
      $form_state->setRedirect('avt_internship.offer_manager', [
        'webform_id' => $webform_id,
        'submission_id' => $submission_id,
      ]);
    } else {
      // For rejected, on hold, or other statuses, redirect back to applications list
      $form_state->setRedirect('avt_internship.dean_webform_applications', ['webform_id' => $webform_id]);
    }
  }

  /**
   * Get dean decision from custom table (delegates to InternshipHelper).
   */
  protected function getDeanDecisionFromTable($submission_id) {
    return \Drupal\avt_internship\Helper\InternshipHelper::getDeanDecision($submission_id);
  }

}