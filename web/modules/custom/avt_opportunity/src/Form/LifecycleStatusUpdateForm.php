<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\avt_opportunity\Helper\WebformDataHelper;
use Drupal\avt_opportunity\Service\LifecycleManagementService;
use Drupal\avt_opportunity\Service\PostApplyingConfigService;
use Drupal\webform\Entity\WebformSubmission;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for updating application/lifecycle status.
 */
class LifecycleStatusUpdateForm extends FormBase {

  /**
   * The lifecycle management service.
   *
   * @var \Drupal\avt_opportunity\Service\LifecycleManagementService
   */
  protected $lifecycleService;

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * Constructs the form.
   */
  public function __construct(LifecycleManagementService $lifecycle_service, PostApplyingConfigService $post_config_service) {
    $this->lifecycleService = $lifecycle_service;
    $this->postConfigService = $post_config_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_opportunity.lifecycle'),
      $container->get('avt_opportunity.post_config')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_opportunity_lifecycle_status_update_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $application_id = NULL) {
    $application = $this->lifecycleService->getApplication($application_id);
    
    if (!$application) {
      $this->messenger()->addError($this->t('Application not found.'));
      return $this->redirect('avt_opportunity.lifecycle_management');
    }

    // Store application ID
    $form['application_id'] = [
      '#type' => 'hidden',
      '#value' => $application_id,
    ];

    // Load submission for candidate details
    $submission = WebformSubmission::load($application['submission_id']);
    $data = $submission ? $submission->getData() : [];
    $candidate_name = WebformDataHelper::getName($data, 'Unknown');
    $candidate_email = WebformDataHelper::getEmail($data);

    // Candidate info display
    $form['candidate_info'] = [
      '#markup' => '
        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
          <h4 style="margin-top: 0;">👤 Candidate Information</h4>
          <p><strong>Name:</strong> ' . htmlspecialchars($candidate_name) . '</p>
          <p><strong>Email:</strong> ' . htmlspecialchars($candidate_email) . '</p>
          <p><strong>Current Application Status:</strong> ' . $this->lifecycleService->getStatusBadge($application['application_status'], 'application') . '</p>
          <p><strong>Current Lifecycle Status:</strong> ' . $this->lifecycleService->getStatusBadge($application['lifecycle_status'] ?? 'waiting', 'lifecycle') . '</p>
        </div>
      ',
    ];

    // Status type selection
    $form['status_type'] = [
      '#type' => 'radios',
      '#title' => $this->t('What do you want to update?'),
      '#options' => [
        'application' => $this->t('Application Status (Review Stage)'),
        'lifecycle' => $this->t('Lifecycle Status (Post-Approval Stage)'),
      ],
      '#default_value' => 'lifecycle',
      '#required' => TRUE,
    ];

    // Application status select (conditional)
    $form['application_status'] = [
      '#type' => 'select',
      '#title' => $this->t('New Application Status'),
      '#options' => $this->lifecycleService->getApplicationStatuses(),
      '#default_value' => $application['application_status'],
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'application'],
        ],
        'required' => [
          ':input[name="status_type"]' => ['value' => 'application'],
        ],
      ],
    ];

    // Can reapply option (for rejection)
    $form['can_reapply'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Allow candidate to reapply'),
      '#default_value' => $application['can_reapply'] ?? 0,
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'application'],
          ':input[name="application_status"]' => ['value' => 'rejected'],
        ],
      ],
    ];

    // Lifecycle status select (conditional)
    $current_lifecycle = $application['lifecycle_status'] ?? 'waiting';
    $valid_next = $this->lifecycleService->getValidNextLifecycleStatuses($current_lifecycle);
    
    $lifecycle_options = [];
    $all_lifecycle = $this->lifecycleService->getLifecycleStatuses();
    
    // Always include current status
    $lifecycle_options[$current_lifecycle] = $all_lifecycle[$current_lifecycle] . ' (current)';
    
    // Add valid transitions
    foreach ($valid_next as $status) {
      $lifecycle_options[$status] = $all_lifecycle[$status];
    }

    $form['lifecycle_status'] = [
      '#type' => 'select',
      '#title' => $this->t('New Lifecycle Status'),
      '#options' => $lifecycle_options,
      '#default_value' => $current_lifecycle,
      '#description' => $this->t('Only valid status transitions are shown.'),
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'lifecycle'],
        ],
        'required' => [
          ':input[name="status_type"]' => ['value' => 'lifecycle'],
        ],
      ],
    ];

    // Warning if not approved/selected
    if (!in_array($application['application_status'], ['approved', 'selected'])) {
      $form['lifecycle_warning'] = [
        '#markup' => '<div class="messages messages--warning" style="margin: 15px 0;">
          <strong>Note:</strong> Application must be Approved or Selected before lifecycle status can be updated.
        </div>',
        '#states' => [
          'visible' => [
            ':input[name="status_type"]' => ['value' => 'lifecycle'],
          ],
        ],
      ];
    }

    // Date fields for lifecycle transitions
    $form['joining_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Joining Date'),
      '#default_value' => $application['joining_date'] ? date('Y-m-d', $application['joining_date']) : NULL,
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'lifecycle'],
          ':input[name="lifecycle_status"]' => ['value' => 'joined'],
        ],
      ],
    ];

    $form['completion_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Completion Date'),
      '#default_value' => $application['completion_date'] ? date('Y-m-d', $application['completion_date']) : NULL,
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'lifecycle'],
          ':input[name="lifecycle_status"]' => ['value' => 'completed'],
        ],
      ],
    ];

    $form['discontinuation_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Discontinuation Date'),
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'lifecycle'],
          ':input[name="lifecycle_status"]' => ['value' => 'discontinued'],
        ],
      ],
    ];

    $form['discontinuation_reason'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Reason for Discontinuation'),
      '#rows' => 3,
      '#states' => [
        'visible' => [
          ':input[name="status_type"]' => ['value' => 'lifecycle'],
          ':input[name="lifecycle_status"]' => ['value' => 'discontinued'],
        ],
      ],
    ];

    // Comments
    $form['comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Comments / Notes'),
      '#description' => $this->t('Optional notes about this status change. Will be recorded in history.'),
      '#rows' => 3,
    ];

    // Admin notes
    $form['admin_notes'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Admin Notes'),
      '#description' => $this->t('Internal notes (not visible to candidate).'),
      '#default_value' => $application['admin_notes'] ?? '',
      '#rows' => 3,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Update Status'),
      '#attributes' => [
        'class' => ['btn', 'btn-primary'],
        'style' => 'background: #007bff; color: #fff; padding: 10px 25px;',
      ],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('avt_opportunity.lifecycle_by_post', ['post_id' => $application['post_config_id']]),
      '#attributes' => [
        'class' => ['btn', 'btn-secondary'],
        'style' => 'padding: 10px 25px; margin-left: 10px;',
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $status_type = $form_state->getValue('status_type');
    $application_id = $form_state->getValue('application_id');
    $application = $this->lifecycleService->getApplication($application_id);

    if ($status_type === 'lifecycle') {
      // Ensure application is approved/selected
      if (!in_array($application['application_status'], ['approved', 'selected'])) {
        $form_state->setErrorByName('lifecycle_status', $this->t('Application must be Approved or Selected before updating lifecycle status.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $application_id = $form_state->getValue('application_id');
    $status_type = $form_state->getValue('status_type');
    $comments = $form_state->getValue('comments');

    $success = FALSE;

    if ($status_type === 'application') {
      $new_status = $form_state->getValue('application_status');
      $can_reapply = $form_state->getValue('can_reapply');
      
      $success = $this->lifecycleService->updateApplicationStatus(
        $application_id,
        $new_status,
        $comments,
        $can_reapply
      );
    }
    else {
      $new_status = $form_state->getValue('lifecycle_status');
      
      $extra_data = [
        'admin_notes' => $form_state->getValue('admin_notes'),
      ];

      // Handle dates
      if ($new_status === 'joined' && $form_state->getValue('joining_date')) {
        $extra_data['joining_date'] = strtotime($form_state->getValue('joining_date'));
      }
      if ($new_status === 'completed' && $form_state->getValue('completion_date')) {
        $extra_data['completion_date'] = strtotime($form_state->getValue('completion_date'));
      }
      if ($new_status === 'discontinued') {
        if ($form_state->getValue('discontinuation_date')) {
          $extra_data['discontinuation_date'] = strtotime($form_state->getValue('discontinuation_date'));
        }
        if ($form_state->getValue('discontinuation_reason')) {
          $extra_data['discontinuation_reason'] = $form_state->getValue('discontinuation_reason');
        }
      }

      $success = $this->lifecycleService->updateLifecycleStatus(
        $application_id,
        $new_status,
        $comments,
        $extra_data
      );
    }

    if ($success) {
      $this->messenger()->addStatus($this->t('Status updated successfully.'));
    }
    else {
      $this->messenger()->addError($this->t('Failed to update status.'));
    }

    // Redirect back to post view
    $application = $this->lifecycleService->getApplication($application_id);
    if ($application) {
      $form_state->setRedirect('avt_opportunity.lifecycle_by_post', ['post_id' => $application['post_config_id']]);
    }
    else {
      $form_state->setRedirect('avt_opportunity.lifecycle_management');
    }
  }

}
