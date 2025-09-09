<?php

namespace Drupal\auto_assign_role\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for Auto Assign Role module.
 */
class AutoAssignRoleConfigForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['auto_assign_role.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'auto_assign_role_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('auto_assign_role.settings');
    
    // Get all available roles except anonymous and authenticated
    $role_storage = \Drupal::entityTypeManager()->getStorage('user_role');
    $roles = [];
    foreach ($role_storage->loadMultiple() as $role) {
      if (!in_array($role->id(), ['anonymous', 'authenticated'])) {
        $roles[$role->id()] = $role->label();
      }
    }
    
    $form['default_role'] = [
      '#type' => 'select',
      '#title' => $this->t('Default role for new registrations'),
      '#description' => $this->t('Select the role that should be automatically assigned to new user registrations.'),
      '#options' => $roles,
      '#default_value' => $config->get('default_role') ?: 'candidate',
      '#required' => TRUE,
    ];

    $form['enable_auto_assign'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable automatic role assignment'),
      '#description' => $this->t('Check this box to automatically assign the selected role to new user registrations.'),
      '#default_value' => $config->get('enable_auto_assign') ?? TRUE,
    ];

    $form['block_until_verified'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Block users until email verification'),
      '#description' => $this->t('New users will be blocked until they verify their email address.'),
      '#default_value' => $config->get('block_until_verified') ?? TRUE,
    ];

    $form['send_verification_email'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send email verification automatically'),
      '#description' => $this->t('Automatically send verification email to new users.'),
      '#default_value' => $config->get('send_verification_email') ?? TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('auto_assign_role.settings')
      ->set('default_role', $form_state->getValue('default_role'))
      ->set('enable_auto_assign', $form_state->getValue('enable_auto_assign'))
      ->set('block_until_verified', $form_state->getValue('block_until_verified'))
      ->set('send_verification_email', $form_state->getValue('send_verification_email'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
