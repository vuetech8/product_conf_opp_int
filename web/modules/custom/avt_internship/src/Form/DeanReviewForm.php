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
   * Constructs a new DeanReviewForm object.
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
        <h3>👨‍💼 Dean Administrative Review</h3>
        <p>Administrative review for <strong>' . htmlspecialchars($applicant_name) . '</strong></p>
        <div class="submission-info">
          <span>Webform: ' . htmlspecialchars($webform->label()) . '</span>
          <span>Submission ID: #' . $submission_id . '</span>
        </div>
      </div>',
    ];

    // Display current faculty review status
    $this->addFacultyStatusDisplay($form, $data);

    // Check if admin processing section exists in webform
    if (isset($elements[$admin_section_key])) {
      $admin_section = $elements[$admin_section_key];
      $this->buildAdminReviewFields($form, $admin_section, $data);
    } else {
      // Fallback to default admin fields
      $this->buildDefaultAdminFields($form, $data);
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Administrative Review'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary']],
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
  protected function addFacultyStatusDisplay(&$form, $data) {
    $faculty_status = $data['faculty_review_status'] ?? 'pending';
    $faculty_comments = $data['faculty_comments'] ?? '';
    $faculty_reviewer = $data['faculty_reviewer'] ?? '';
    $faculty_review_date = $data['faculty_review_date'] ?? '';

    $status_icons = [
      'approved' => '✅',
      'rejected' => '❌',
      'needs_revision' => '📝',
      'recommended' => '✅',
      'not_recommended' => '❌',
      'under_review' => '👀',
      'pending' => '⏳'
    ];

    $status_labels = [
      'approved' => 'Approved',
      'rejected' => 'Rejected',
      'needs_revision' => 'Needs Revision',
      'recommended' => 'Faculty Recommended',
      'not_recommended' => 'Not Recommended',
      'under_review' => 'Under Faculty Review',
      'pending' => 'Pending Faculty Review'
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

  /**
   * Build admin review fields dynamically from webform configuration.
   */
  protected function buildAdminReviewFields(&$form, $admin_section, $data) {
    $current_user = $this->currentUser;
    
    // Skip non-field elements
    $skip_keys = ['#type', '#title', '#description', '#access_create_roles', '#access_update_roles', '#access_view_roles'];
    
    foreach ($admin_section as $field_key => $field_config) {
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
        $form[$field_key] = $form_element;
      }
    }
  }

  /**
   * Build default administrative review fields.
   */
  protected function buildDefaultAdminFields(&$form, $data) {
    $form['application_status'] = [
      '#type' => 'select',
      '#title' => $this->t('Application Status'),
      '#options' => [
        '' => '-- Select Status --',
        'approved' => '✅ Approved',
        'rejected' => '❌ Rejected',
        'pending' => '⏳ Pending Review',
        'on_hold' => '⏸️ On Hold',
        'withdrawn' => '🚫 Withdrawn',
      ],
      '#default_value' => $data['application_status'] ?? '',
      '#required' => TRUE,
      '#description' => $this->t('Select the final administrative status for this application.'),
    ];

    $form['assigned_faculty'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Assigned Faculty'),
      '#default_value' => $data['assigned_faculty'] ?? '',
      '#description' => $this->t('Faculty member assigned to supervise this internship.'),
    ];

    $form['admin_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Administrative Comments'),
      '#default_value' => $data['admin_comments'] ?? '',
      '#rows' => 6,
      '#description' => $this->t('Administrative notes and comments for this application.'),
    ];

    $form['admin_review_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Administrative Review Date'),
      '#default_value' => date('Y-m-d'),
      '#attributes' => ['readonly' => 'readonly'],
      '#description' => $this->t('Date of this administrative review (automatically set to today).'),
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
    
    // Example validation: ensure status is selected
    if (isset($values['application_status']) && empty($values['application_status'])) {
      $form_state->setErrorByName('application_status', $this->t('Please select an application status.'));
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

    // Remove form API elements
    unset($form_values['form_build_id'], $form_values['form_token'], $form_values['form_id'], $form_values['op'], $form_values['submit']);

    // Update submission data with admin review data
    foreach ($form_values as $key => $value) {
      if ($key !== 'actions') {
        $current_data[$key] = $value;
      }
    }

    // Add auto-populated fields
    $current_data['admin_reviewer'] = $this->currentUser->getDisplayName();
    $current_data['admin_reviewer_id'] = $this->currentUser->id();
    $current_data['admin_review_timestamp'] = time();
    $current_data['admin_review_date'] = date('Y-m-d H:i:s');

    try {
      // Save updated data to webform submission
      $submission->setData($current_data);
      $submission->save();

      // Add success message based on application status
      $status = $current_data['application_status'] ?? '';
      $status_messages = [
        'approved' => 'Application has been approved and processed successfully.',
        'rejected' => 'Application has been rejected.',
        'pending' => 'Application marked as pending review.',
        'on_hold' => 'Application has been placed on hold.',
        'withdrawn' => 'Application marked as withdrawn.',
      ];

      $message = $status_messages[$status] ?? 'Administrative review has been saved successfully.';
      $this->messenger->addMessage($message);

      // Log the review action
      \Drupal::logger('avt_internship')->notice('Dean administrative review submitted by @user for submission @sid with status @status', [
        '@user' => $this->currentUser->getDisplayName(),
        '@sid' => $submission_id,
        '@status' => $status,
      ]);

    } catch (\Exception $e) {
      \Drupal::logger('avt_internship')->error('Error saving dean review: @message', ['@message' => $e->getMessage()]);
      $this->messenger->addError('Error saving administrative review. Please try again.');
      return;
    }

    // Redirect back to applications list
    $form_state->setRedirect('avt_internship.dean_webform_applications', ['webform_id' => $webform_id]);
  }

}