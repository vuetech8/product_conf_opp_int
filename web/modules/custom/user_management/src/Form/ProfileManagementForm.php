<?php

namespace Drupal\user_management\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Password\PasswordInterface;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for user profile management.
 */
class ProfileManagementForm extends FormBase {

  /**
   * The password service.
   *
   * @var \Drupal\Core\Password\PasswordInterface
   */
  protected $passwordHasher;

  /**
   * Constructs a new ProfileManagementForm object.
   *
   * @param \Drupal\Core\Password\PasswordInterface $password_hasher
   *   The password service.
   */
  public function __construct(PasswordInterface $password_hasher) {
    $this->passwordHasher = $password_hasher;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('password')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'user_management_profile_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $current_user = $this->currentUser();
    $user = User::load($current_user->id());

    if (!$user) {
      $this->messenger()->addError($this->t('User not found.'));
      return $form;
    }

    $form['profile_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Profile Information'),
      '#collapsible' => FALSE,
      '#collapsed' => FALSE,
    ];

    $form['profile_info']['username'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Username'),
      '#default_value' => $user->getAccountName(),
      '#disabled' => TRUE,
      '#description' => $this->t('Username cannot be changed.'),
    ];

    $form['profile_info']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#default_value' => $user->getEmail(),
      '#required' => TRUE,
      '#description' => $this->t('Enter your email address.'),
    ];

    $form['profile_info']['display_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Display Name'),
      '#default_value' => $user->getDisplayName(),
      '#required' => FALSE,
      '#description' => $this->t('How your name will be displayed on the site.'),
    ];

    // Personal Information Section
    $form['personal_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Personal Information'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Check if user has fields for personal info
    if ($user->hasField('field_first_name')) {
      $form['personal_info']['first_name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('First Name'),
        '#default_value' => $user->get('field_first_name')->value ?? '',
        '#required' => FALSE,
      ];
    } else {
      $form['personal_info']['first_name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('First Name'),
        '#default_value' => '',
        '#required' => FALSE,
        '#description' => $this->t('This field will be saved as a custom attribute.'),
      ];
    }

    if ($user->hasField('field_last_name')) {
      $form['personal_info']['last_name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Last Name'),
        '#default_value' => $user->get('field_last_name')->value ?? '',
        '#required' => FALSE,
      ];
    } else {
      $form['personal_info']['last_name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Last Name'),
        '#default_value' => '',
        '#required' => FALSE,
        '#description' => $this->t('This field will be saved as a custom attribute.'),
      ];
    }

    if ($user->hasField('field_phone')) {
      $form['personal_info']['phone'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Phone Number'),
        '#default_value' => $user->get('field_phone')->value ?? '',
        '#required' => FALSE,
      ];
    } else {
      $form['personal_info']['phone'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Phone Number'),
        '#default_value' => '',
        '#required' => FALSE,
        '#description' => $this->t('This field will be saved as a custom attribute.'),
      ];
    }

    // Password Section
    $form['password_section'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Change Password'),
      '#collapsible' => TRUE,
      '#collapsed' => TRUE,
      '#description' => $this->t('Leave password fields blank if you do not want to change your password.'),
    ];

    $form['password_section']['current_password'] = [
      '#type' => 'password',
      '#title' => $this->t('Current Password'),
      '#description' => $this->t('Enter your current password to confirm changes.'),
    ];

    $form['password_section']['new_password'] = [
      '#type' => 'password',
      '#title' => $this->t('New Password'),
      '#description' => $this->t('Enter your new password.'),
    ];

    $form['password_section']['confirm_password'] = [
      '#type' => 'password',
      '#title' => $this->t('Confirm New Password'),
      '#description' => $this->t('Confirm your new password.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Update Profile'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('user_management.dashboard'),
      '#attributes' => [
        'class' => ['button', 'button--secondary'],
      ],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $current_user = $this->currentUser();
    $user = User::load($current_user->id());

    // Validate email uniqueness
    $email = $form_state->getValue('email');
    if ($email !== $user->getEmail()) {
      $user_storage = \Drupal::entityTypeManager()->getStorage('user');
      $existing_users = $user_storage->loadByProperties(['mail' => $email]);
      if (!empty($existing_users)) {
        $existing_user = reset($existing_users);
        if ($existing_user->id() !== $user->id()) {
          $form_state->setErrorByName('email', $this->t('This email address is already in use by another account.'));
        }
      }
    }

    // Validate password change if any password field is filled
    $current_password = $form_state->getValue('current_password');
    $new_password = $form_state->getValue('new_password');
    $confirm_password = $form_state->getValue('confirm_password');

    if (!empty($new_password) || !empty($confirm_password) || !empty($current_password)) {
      // Check current password
      if (empty($current_password)) {
        $form_state->setErrorByName('current_password', $this->t('Current password is required to change password.'));
      } elseif (!$this->passwordHasher->check($current_password, $user->getPassword())) {
        $form_state->setErrorByName('current_password', $this->t('Current password is incorrect.'));
      }

      // Check new password
      if (empty($new_password)) {
        $form_state->setErrorByName('new_password', $this->t('New password is required.'));
      } elseif (strlen($new_password) < 8) {
        $form_state->setErrorByName('new_password', $this->t('Password must be at least 8 characters long.'));
      }

      // Check password confirmation
      if ($new_password !== $confirm_password) {
        $form_state->setErrorByName('confirm_password', $this->t('New password and confirmation do not match.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $current_user = $this->currentUser();
    $user = User::load($current_user->id());

    if (!$user) {
      $this->messenger()->addError($this->t('User not found.'));
      return;
    }

    try {
      // Update basic profile information
      $user->setEmail($form_state->getValue('email'));

      // Update display name if provided
      $display_name = $form_state->getValue('display_name');
      if (!empty($display_name)) {
        $user->set('field_display_name', $display_name);
      }

      // Update personal information fields
      $first_name = $form_state->getValue('first_name');
      $last_name = $form_state->getValue('last_name');
      $phone = $form_state->getValue('phone');

      // Save to custom fields if they exist, otherwise store as user data
      if ($user->hasField('field_first_name')) {
        $user->set('field_first_name', $first_name);
      } else {
        \Drupal::service('user.data')->set('user_management', $user->id(), 'first_name', $first_name);
      }

      if ($user->hasField('field_last_name')) {
        $user->set('field_last_name', $last_name);
      } else {
        \Drupal::service('user.data')->set('user_management', $user->id(), 'last_name', $last_name);
      }

      if ($user->hasField('field_phone')) {
        $user->set('field_phone', $phone);
      } else {
        \Drupal::service('user.data')->set('user_management', $user->id(), 'phone', $phone);
      }

      // Update password if provided
      $new_password = $form_state->getValue('new_password');
      if (!empty($new_password)) {
        $user->setPassword($new_password);
        $this->messenger()->addStatus($this->t('Password has been successfully updated.'));
      }

      // Save the user
      $user->save();

      $this->messenger()->addStatus($this->t('Profile has been successfully updated.'));
      
      // Redirect back to dashboard
      $form_state->setRedirect('user_management.dashboard');

    } catch (\Exception $e) {
      $this->messenger()->addError($this->t('An error occurred while updating your profile. Please try again.'));
      \Drupal::logger('user_management')->error('Profile update error: @message', ['@message' => $e->getMessage()]);
    }
  }

}