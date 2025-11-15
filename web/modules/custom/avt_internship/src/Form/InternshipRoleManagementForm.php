<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\avt_internship\Service\InternshipRoleManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configuration form for internship role management.
 */
class InternshipRoleManagementForm extends ConfigFormBase {

  /**
   * The role manager service.
   *
   * @var \Drupal\avt_internship\Service\InternshipRoleManager
   */
  protected $roleManager;

  /**
   * Constructs an InternshipRoleManagementForm object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Drupal\avt_internship\Service\InternshipRoleManager $role_manager
   *   The role manager service.
   */
  public function __construct(ConfigFactoryInterface $config_factory, InternshipRoleManager $role_manager) {
    parent::__construct($config_factory);
    $this->roleManager = $role_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('avt_internship.role_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.role_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_role_management_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.role_settings');
    
    $form['header'] = [
      '#markup' => '<h2>👥 Internship Role Management</h2>
                   <p>Manage user roles and permissions for the internship system. This page shows current role statistics and allows configuration of role-based features.</p>',
    ];

    // Role statistics section
    $stats = $this->roleManager->getRoleStatistics();
    
    $form['statistics'] = [
      '#type' => 'details',
      '#title' => $this->t('📊 Role Statistics'),
      '#open' => TRUE,
    ];

    $stats_markup = '<div class="role-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 15px 0;">';
    foreach ($stats as $role => $count) {
      $role_label = ucwords(str_replace('_', ' ', $role));
      $stats_markup .= '<div style="background: #f8f9fa; padding: 15px; border-radius: 6px; text-align: center; border-left: 4px solid #007bff;">
                          <div style="font-size: 24px; font-weight: bold; color: #007bff;">' . $count . '</div>
                          <div style="color: #666; font-size: 0.9em;">' . $role_label . '</div>
                        </div>';
    }
    $stats_markup .= '</div>';

    $form['statistics']['stats'] = [
      '#markup' => $stats_markup,
    ];

    // Role configuration section
    $form['role_config'] = [
      '#type' => 'details',
      '#title' => $this->t('⚙️ Role Configuration'),
      '#open' => TRUE,
    ];

    $form['role_config']['auto_assign_roles'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Auto-assign default roles'),
      '#description' => $this->t('Automatically assign "student" role to new registered users.'),
      '#default_value' => $config->get('auto_assign_roles') ?? FALSE,
    ];

    $form['role_config']['default_dashboard'] = [
      '#type' => 'select',
      '#title' => $this->t('Default dashboard for authenticated users'),
      '#description' => $this->t('Which dashboard should users without specific roles see?'),
      '#options' => [
        'student' => $this->t('Student Dashboard'),
        'general' => $this->t('General Dashboard'),
      ],
      '#default_value' => $config->get('default_dashboard') ?? 'student',
    ];

    $form['role_config']['require_role_for_application'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Require specific role for applications'),
      '#description' => $this->t('Only users with student/candidate role can submit applications.'),
      '#default_value' => $config->get('require_role_for_application') ?? TRUE,
    ];

    // Permission overview section
    $form['permissions'] = [
      '#type' => 'details',
      '#title' => $this->t('🔐 Permission Overview'),
      '#open' => FALSE,
    ];

    $permission_info = [
      'Student/Candidate' => [
        'access internship dashboard',
        'create internship applications',
        'view own internship applications',
        'view internship topics',
      ],
      'Faculty' => [
        'access faculty dashboard',
        'create internship topics',
        'edit own internship topics',
        'approve internship applications',
        'view all internship applications',
        'send internship notifications',
      ],
      'Dean SA' => [
        'access dean dashboard',
        'view all internship applications',
        'approve internship applications',
        'access internship reports',
        'view internship statistics',
      ],
      'Coordinator' => [
        'access admin dashboard',
        'manage internship settings',
        'manage internship users',
        'edit all internship topics',
        'manage webform submissions',
        'send internship notifications',
      ],
      'Administrator' => [
        'All permissions (is_admin: true)',
      ],
    ];

    $perm_markup = '<div class="permission-overview">';
    foreach ($permission_info as $role => $permissions) {
      $perm_markup .= '<h4>' . $role . '</h4><ul>';
      foreach ($permissions as $permission) {
        $perm_markup .= '<li>' . $permission . '</li>';
      }
      $perm_markup .= '</ul>';
    }
    $perm_markup .= '</div>';

    $form['permissions']['overview'] = [
      '#markup' => $perm_markup,
    ];

    // Quick actions section
    $form['actions_section'] = [
      '#type' => 'details',
      '#title' => $this->t('🚀 Quick Actions'),
      '#open' => FALSE,
    ];

    $form['actions_section']['actions_markup'] = [
      '#markup' => '
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 15px 0;">
          <a href="/admin/people" style="display: block; padding: 15px; background: #007bff; color: white; text-decoration: none; border-radius: 6px; text-align: center; font-weight: 500;">👥 Manage Users</a>
          <a href="/admin/people/permissions" style="display: block; padding: 15px; background: #28a745; color: white; text-decoration: none; border-radius: 6px; text-align: center; font-weight: 500;">🔐 Permissions</a>
          <a href="/admin/people/roles" style="display: block; padding: 15px; background: #17a2b8; color: white; text-decoration: none; border-radius: 6px; text-align: center; font-weight: 500;">👤 Roles</a>
          <a href="/admin/content" style="display: block; padding: 15px; background: #ffc107; color: #212529; text-decoration: none; border-radius: 6px; text-align: center; font-weight: 500;">📄 Content</a>
        </div>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('avt_internship.role_settings')
      ->set('auto_assign_roles', $form_state->getValue('auto_assign_roles'))
      ->set('default_dashboard', $form_state->getValue('default_dashboard'))
      ->set('require_role_for_application', $form_state->getValue('require_role_for_application'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}