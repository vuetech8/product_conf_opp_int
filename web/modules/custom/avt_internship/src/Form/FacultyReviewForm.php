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

    // Check if all references are approved before allowing review
    $can_review = TRUE;
    $reference_approval_service = \Drupal::service('avt_internship.reference_approval');
    if ($reference_approval_service->webformHasReferenceApproval($webform_id)) {
      $approval_stats = $reference_approval_service->getSubmissionApprovalStats($submission_id);
      $expected_count = $reference_approval_service->countReferenceApprovalFields($webform_id);
      
      // Block review if not all references are approved
      // Must check: all references in DB approved AND matches expected count
      if ($approval_stats['total'] > 0 && ($approval_stats['approved'] < $approval_stats['total'] || $approval_stats['approved'] < $expected_count)) {
        $can_review = FALSE;
        if ($approval_stats['rejected'] > 0) {
          $this->messenger->addError('Cannot submit review: One or more references have been rejected.');
        } else {
          $this->messenger->addWarning('Cannot submit review yet: Waiting for all ' . $approval_stats['total'] . ' references to be approved. Currently ' . $approval_stats['approved'] . ' approved.');
        }
      }
    }
    
    // Store can_review status for validation
    $form_state->set('can_review', $can_review);

    // Store submission ID for use in submit handler
    $form_state->set('submission_id', $submission_id);
    $form_state->set('webform_id', $webform_id);

    // Get webform elements and find faculty review section
    $elements = $webform->getElementsInitialized();
    $faculty_section_key = 'faculty_review_section';

    // Use simple faculty form library without JavaScript
    $form['#attached']['library'][] = 'avt_internship/faculty-form';
    $form['#attributes']['class'][] = 'faculty-review-form';

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<h3>Faculty Review</h3><p>Review this internship application and provide your decision.</p>',
    ];

    // Check if faculty review section exists in webform
    if (isset($elements[$faculty_section_key])) {
      $faculty_section = $elements[$faculty_section_key];
      $this->buildFacultyReviewFields($form, $faculty_section, $data);
    } else {
      // Fallback to default fields
      $this->buildDefaultFacultyFields($form, $data);
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    // Disable submit button if references aren't all approved
    if ($can_review) {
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
  protected function buildFacultyReviewFields(&$form, $faculty_section, $data) {
    $current_user = $this->currentUser;
    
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
        $form[$field_key] = $form_element;
      }
    }
  }

  /**
   * Build default faculty review fields.
   */
  protected function buildDefaultFacultyFields(&$form, $data) {
    $form['faculty_review_status'] = [
      '#type' => 'select',
      '#title' => $this->t('Review Status'),
      '#options' => [
        '' => '-- Select Status --',
        'approved' => '✅ Approved',
        'rejected' => '❌ Rejected',
        'needs_revision' => '📝 Needs Revision',
      ],
      '#default_value' => $data['faculty_review_status'] ?? '',
      '#required' => TRUE,
      '#description' => $this->t('Choose the appropriate review status for this application.'),
    ];

    $form['faculty_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Faculty Comments'),
      '#default_value' => $data['faculty_comments'] ?? '',
      '#rows' => 6,
      '#description' => $this->t('Provide constructive feedback to help the student.'),
    ];

    $form['faculty_review_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Review Date'),
      '#default_value' => date('Y-m-d'),
      '#attributes' => ['readonly' => 'readonly'],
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
    // Check if review is allowed (all references approved)
    $can_review = $form_state->get('can_review');
    if ($can_review === FALSE) {
      $form_state->setErrorByName('', $this->t('Cannot submit review: All references must be approved first.'));
      return;
    }
    
    // Add any custom validation logic here
    $values = $form_state->getValues();
    
    // Example validation: ensure status is selected
    if (isset($values['faculty_review_status']) && empty($values['faculty_review_status'])) {
      $form_state->setErrorByName('faculty_review_status', $this->t('Please select a review status.'));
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

    // Update submission data with faculty review data
    foreach ($form_values as $key => $value) {
      if ($key !== 'actions') {
        $current_data[$key] = $value;
      }
    }

    // Add auto-populated fields
    $current_data['faculty_reviewer'] = $this->currentUser->getDisplayName();
    $current_data['faculty_reviewer_id'] = $this->currentUser->id();
    $current_data['faculty_review_timestamp'] = time();
    $current_data['faculty_review_date'] = date('Y-m-d H:i:s');

    try {
      // Save updated data to webform submission
      $submission->setData($current_data);
      $submission->save();

      // Add success message based on review status
      $status = (isset($current_data['faculty_review_status']) && !empty($current_data['faculty_review_status'])) 
        ? $current_data['faculty_review_status'] 
        : '';
      $status_messages = [
        'approved' => 'Application has been approved successfully.',
        'rejected' => 'Application has been rejected.',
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

}