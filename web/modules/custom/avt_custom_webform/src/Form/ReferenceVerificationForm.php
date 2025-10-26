<?php

declare(strict_types=1);

namespace Drupal\avt_custom_webform\Form;

use Drupal\avt_custom_webform\Service\ReferenceService;
use Drupal\avt_custom_webform\Service\TokenService;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Form for reference verification and feedback submission.
 */
class ReferenceVerificationForm extends FormBase {

  /**
   * The token service.
   *
   * @var \Drupal\avt_custom_webform\Service\TokenService
   */
  protected TokenService $tokenService;

  /**
   * The reference service.
   *
   * @var \Drupal\avt_custom_webform\Service\ReferenceService
   */
  protected ReferenceService $referenceService;

  // Note: $messenger is inherited from FormBase

  /**
   * The token data for this form.
   *
   * @var array
   */
  protected array $tokenData;

  /**
   * The submission data for context.
   *
   * @var array
   */
  protected array $submissionData;

  /**
   * ReferenceVerificationForm constructor.
   *
   * @param \Drupal\avt_custom_webform\Service\TokenService $token_service
   *   The token service.
   * @param \Drupal\avt_custom_webform\Service\ReferenceService $reference_service
   *   The reference service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    TokenService $tokenService,
    ReferenceService $referenceService
  ) {
    $this->tokenService = $tokenService;
    $this->referenceService = $referenceService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('avt_custom_webform.token'),
      $container->get('avt_custom_webform.reference')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'avt_reference_verification_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?array $token_data = NULL, ?array $submission_data = NULL): array {
    if (!$token_data || !$submission_data) {
      $this->messenger->addError($this->t('Invalid verification request.'));
      return $form;
    }

    $this->tokenData = $token_data;
    $this->submissionData = $submission_data;

    $form['#attached']['library'][] = 'avt_custom_webform/verification';

    // Hidden fields for form processing
    $form['token'] = [
      '#type' => 'value',
      '#value' => $token_data['token'],
    ];

    $form['token_id'] = [
      '#type' => 'value',
      '#value' => $token_data['id'],
    ];

    // Application context information
    $form['context'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Application Information'),
      '#open' => TRUE,
    ];

    $form['context']['info'] = [
      '#type' => 'item',
      '#markup' => $this->buildContextMarkup($submission_data, $token_data),
    ];

    // Verification decision
    $form['verification'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Your Verification'),
      '#required' => TRUE,
      '#open' => TRUE,
    ];

    $form['verification']['verification_status'] = [
      '#type' => 'radios',
      '#title' => $this->t('Do you verify this candidate?'),
      '#description' => $this->t('Please select your verification decision for this candidate.'),
      '#options' => [
        'verified' => $this->t('Yes, I verify this candidate'),
        'rejected' => $this->t('No, I cannot verify this candidate'),
        'insufficient_info' => $this->t('I need more information to make a decision'),
      ],
      '#required' => TRUE,
    ];

    // Rating section
    $form['rating'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Rating & Assessment'),
      '#open' => TRUE,
      '#states' => [
        'visible' => [
          ':input[name="verification_status"]' => [
            ['value' => 'verified'],
            ['value' => 'insufficient_info'],
          ],
        ],
      ],
    ];

    $form['rating']['overall_rating'] = [
      '#type' => 'select',
      '#title' => $this->t('Overall Rating'),
      '#description' => $this->t('Please rate the candidate on a scale of 1-10 (1 = Poor, 10 = Excellent).'),
      '#options' => array_combine(range(1, 10), range(1, 10)),
      '#empty_option' => $this->t('- Select Rating -'),
      '#states' => [
        'required' => [
          ':input[name="verification_status"]' => ['value' => 'verified'],
        ],
      ],
    ];

    $form['rating']['academic_performance'] = [
      '#type' => 'select',
      '#title' => $this->t('Academic Performance'),
      '#description' => $this->t('Rate the candidate\'s academic performance.'),
      '#options' => [
        'excellent' => $this->t('Excellent'),
        'very_good' => $this->t('Very Good'),
        'good' => $this->t('Good'),
        'satisfactory' => $this->t('Satisfactory'),
        'needs_improvement' => $this->t('Needs Improvement'),
      ],
      '#empty_option' => $this->t('- Select Performance -'),
    ];

    $form['rating']['research_potential'] = [
      '#type' => 'select',
      '#title' => $this->t('Research Potential'),
      '#description' => $this->t('Assess the candidate\'s potential for research work.'),
      '#options' => [
        'outstanding' => $this->t('Outstanding'),
        'very_high' => $this->t('Very High'),
        'high' => $this->t('High'),
        'moderate' => $this->t('Moderate'),
        'limited' => $this->t('Limited'),
      ],
      '#empty_option' => $this->t('- Select Potential -'),
    ];

    // Relationship and context
    $form['relationship'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Relationship & Context'),
      '#open' => TRUE,
    ];

    $form['relationship']['relationship_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Your relationship to the candidate'),
      '#description' => $this->t('Please specify your professional relationship with the candidate.'),
      '#options' => [
        'phd_supervisor' => $this->t('PhD Supervisor'),
        'faculty_advisor' => $this->t('Faculty Advisor'),
        'research_collaborator' => $this->t('Research Collaborator'),
        'department_colleague' => $this->t('Department Colleague'),
        'former_supervisor' => $this->t('Former Supervisor'),
        'other' => $this->t('Other (please specify)'),
      ],
      '#required' => TRUE,
      '#empty_option' => $this->t('- Select Relationship -'),
    ];

    $form['relationship']['relationship_other'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Other relationship (please specify)'),
      '#states' => [
        'visible' => [
          ':input[name="relationship_type"]' => ['value' => 'other'],
        ],
        'required' => [
          ':input[name="relationship_type"]' => ['value' => 'other'],
        ],
      ],
    ];

    $form['relationship']['duration_known'] = [
      '#type' => 'select',
      '#title' => $this->t('How long have you known the candidate?'),
      '#description' => $this->t('Duration of your professional relationship.'),
      '#options' => [
        'less_than_1_year' => $this->t('Less than 1 year'),
        '1_2_years' => $this->t('1-2 years'),
        '2_5_years' => $this->t('2-5 years'),
        '5_10_years' => $this->t('5-10 years'),
        'more_than_10_years' => $this->t('More than 10 years'),
      ],
      '#required' => TRUE,
      '#empty_option' => $this->t('- Select Duration -'),
    ];

    // Comments and feedback
    $form['feedback'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Comments & Feedback'),
      '#open' => TRUE,
    ];

    $form['feedback']['comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Additional Comments'),
      '#description' => $this->t('Please provide any additional comments about the candidate. This information will help in the evaluation process.'),
      '#rows' => 6,
      '#maxlength' => 2000,
    ];

    $form['feedback']['strengths'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Key Strengths'),
      '#description' => $this->t('What are the candidate\'s main strengths and positive qualities?'),
      '#rows' => 4,
      '#maxlength' => 1000,
    ];

    $form['feedback']['areas_improvement'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Areas for Improvement'),
      '#description' => $this->t('Are there any areas where the candidate could improve? (Optional)'),
      '#rows' => 3,
      '#maxlength' => 1000,
    ];

    // Contact permission
    $form['contact'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Contact Permission'),
      '#open' => TRUE,
    ];

    $form['contact']['contact_permitted'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I give permission to be contacted for follow-up questions'),
      '#description' => $this->t('Check this box if the selection committee may contact you for additional information if needed.'),
    ];

    $form['contact']['preferred_contact_method'] = [
      '#type' => 'radios',
      '#title' => $this->t('Preferred contact method'),
      '#options' => [
        'email' => $this->t('Email'),
        'phone' => $this->t('Phone'),
        'either' => $this->t('Either email or phone'),
      ],
      '#states' => [
        'visible' => [
          ':input[name="contact_permitted"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['contact']['contact_phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone number for contact'),
      '#description' => $this->t('Please provide a phone number where you can be reached.'),
      '#states' => [
        'visible' => [
          [':input[name="contact_permitted"]' => ['checked' => TRUE]],
          'and',
          [
            [':input[name="preferred_contact_method"]' => ['value' => 'phone']],
            'or',
            [':input[name="preferred_contact_method"]' => ['value' => 'either']],
          ],
        ],
      ],
    ];

    // Verification statement
    $form['verification_statement'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Verification Statement'),
      '#open' => TRUE,
    ];

    $form['verification_statement']['confirm_accuracy'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I confirm that the information provided above is accurate to the best of my knowledge'),
      '#required' => TRUE,
    ];

    $form['verification_statement']['confirm_authority'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I confirm that I have the authority to provide this reference for the candidate'),
      '#required' => TRUE,
    ];

    // Actions
    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit Verification'),
      '#button_type' => 'primary',
    ];

    $form['actions']['save_draft'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save as Draft'),
      '#submit' => ['::submitDraft'],
      '#limit_validation_errors' => [],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $verification_status = $form_state->getValue('verification_status');
    
    // Require rating if verifying the candidate
    if ($verification_status === 'verified') {
      if (empty($form_state->getValue('overall_rating'))) {
        $form_state->setErrorByName('overall_rating',
          $this->t('Please provide an overall rating when verifying a candidate.'));
      }
    }

    // Validate contact information if permission given
    if ($form_state->getValue('contact_permitted')) {
      $contact_method = $form_state->getValue('preferred_contact_method');
      if (empty($contact_method)) {
        $form_state->setErrorByName('preferred_contact_method',
          $this->t('Please select a preferred contact method.'));
      }
      
      if (in_array($contact_method, ['phone', 'either']) && 
          empty($form_state->getValue('contact_phone'))) {
        $form_state->setErrorByName('contact_phone',
          $this->t('Please provide a phone number for contact.'));
      }
    }

    // Validate other relationship specification
    if ($form_state->getValue('relationship_type') === 'other' &&
        empty($form_state->getValue('relationship_other'))) {
      $form_state->setErrorByName('relationship_other',
        $this->t('Please specify the nature of your relationship with the candidate.'));
    }

    // Check if token is still valid
    $token_data = $this->tokenService->validateToken($form_state->getValue('token'));
    if (!$token_data || $token_data['status'] === 'completed') {
      $form_state->setError($form, 
        $this->t('This verification link has expired or has already been used.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    try {
      // Compile feedback data
      $feedback_data = [
        'verification_status' => $form_state->getValue('verification_status'),
        'overall_rating' => $form_state->getValue('overall_rating'),
        'academic_performance' => $form_state->getValue('academic_performance'),
        'research_potential' => $form_state->getValue('research_potential'),
        'relationship_type' => $form_state->getValue('relationship_type'),
        'relationship_other' => $form_state->getValue('relationship_other'),
        'duration_known' => $form_state->getValue('duration_known'),
        'comments' => $form_state->getValue('comments'),
        'strengths' => $form_state->getValue('strengths'),
        'areas_improvement' => $form_state->getValue('areas_improvement'),
        'contact_permitted' => $form_state->getValue('contact_permitted'),
        'preferred_contact_method' => $form_state->getValue('preferred_contact_method'),
        'contact_phone' => $form_state->getValue('contact_phone'),
        'verification_method' => 'full_form',
        'submitted_at' => time(),
        'is_draft' => FALSE,
      ];

      // Save the feedback
      $success = $this->referenceService->saveReferenceFeedback(
        $form_state->getValue('token_id'),
        $feedback_data
      );

      if ($success) {
        $this->messenger->addStatus($this->t('Your verification has been submitted successfully. Thank you for your time and input.'));
        
        // Log the submission
        $this->logger('avt_custom_webform')->info('Reference verification submitted for token @token', [
          '@token' => $form_state->getValue('token'),
        ]);

        // Redirect to success page
        $form_state->setRedirectUrl(
          Url::fromRoute('avt_custom_webform.verify.success', [
            'token' => $form_state->getValue('token'),
          ])
        );
      }
      else {
        $this->messenger->addError($this->t('There was an error submitting your verification. Please try again.'));
      }

    }
    catch (\Exception $e) {
      $this->logger('avt_custom_webform')->error('Error submitting reference verification: @error', [
        '@error' => $e->getMessage(),
      ]);
      
      $this->messenger->addError($this->t('An unexpected error occurred. Please try again later.'));
    }
  }

  /**
   * Submit handler for draft saving.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public function submitDraft(array &$form, FormStateInterface $form_state): void {
    try {
      // Compile partial feedback data
      $feedback_data = [
        'verification_status' => $form_state->getValue('verification_status'),
        'overall_rating' => $form_state->getValue('overall_rating'),
        'academic_performance' => $form_state->getValue('academic_performance'),
        'research_potential' => $form_state->getValue('research_potential'),
        'relationship_type' => $form_state->getValue('relationship_type'),
        'relationship_other' => $form_state->getValue('relationship_other'),
        'duration_known' => $form_state->getValue('duration_known'),
        'comments' => $form_state->getValue('comments'),
        'strengths' => $form_state->getValue('strengths'),
        'areas_improvement' => $form_state->getValue('areas_improvement'),
        'contact_permitted' => $form_state->getValue('contact_permitted'),
        'preferred_contact_method' => $form_state->getValue('preferred_contact_method'),
        'contact_phone' => $form_state->getValue('contact_phone'),
        'verification_method' => 'draft_form',
        'saved_at' => time(),
        'is_draft' => TRUE,
      ];

      // Save as draft
      $success = $this->referenceService->saveReferenceFeedback(
        $form_state->getValue('token_id'),
        $feedback_data
      );

      if ($success) {
        $this->messenger->addStatus($this->t('Your draft has been saved. You can return to complete the verification later using the same link.'));
        
        $this->logger('avt_custom_webform')->info('Reference verification draft saved for token @token', [
          '@token' => $form_state->getValue('token'),
        ]);
      }
      else {
        $this->messenger->addError($this->t('There was an error saving your draft. Please try again.'));
      }

    }
    catch (\Exception $e) {
      $this->logger('avt_custom_webform')->error('Error saving reference verification draft: @error', [
        '@error' => $e->getMessage(),
      ]);
      
      $this->messenger->addError($this->t('An unexpected error occurred while saving the draft.'));
    }
  }

  /**
   * Builds context markup for the application information.
   *
   * @param array $submission_data
   *   The submission data.
   * @param array $token_data
   *   The token data.
   *
   * @return string
   *   HTML markup for context information.
   */
  protected function buildContextMarkup(array $submission_data, array $token_data): string {
    $markup = '<div class="application-context">';
    
    $markup .= '<h4>' . $this->t('Application Details') . '</h4>';
    $markup .= '<dl>';
    
    if (!empty($submission_data['applicant_name'])) {
      $markup .= '<dt>' . $this->t('Applicant Name') . ':</dt>';
      $markup .= '<dd>' . $this->escapeMarkup($submission_data['applicant_name']) . '</dd>';
    }
    
    if (!empty($submission_data['webform_title'])) {
      $markup .= '<dt>' . $this->t('Position/Program') . ':</dt>';
      $markup .= '<dd>' . $this->escapeMarkup($submission_data['webform_title']) . '</dd>';
    }
    
    if (!empty($token_data['reference_email'])) {
      $markup .= '<dt>' . $this->t('Reference Email') . ':</dt>';
      $markup .= '<dd>' . $this->escapeMarkup($token_data['reference_email']) . '</dd>';
    }
    
    $markup .= '<dt>' . $this->t('Verification Request Date') . ':</dt>';
    $markup .= '<dd>' . \Drupal::service('date.formatter')->format($token_data['created_at'], 'medium') . '</dd>';
    
    $markup .= '</dl>';
    $markup .= '</div>';
    
    return $markup;
  }

  /**
   * Safely escapes markup for output.
   *
   * @param string $text
   *   The text to escape.
   *
   * @return string
   *   The escaped text.
   */
  protected function escapeMarkup(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  }

}