<?php

namespace Drupal\avt_conference\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;
use Drupal\Core\Url;

/**
 * Provides a 'User Authentication Banner' Block.
 *
 * @Block(
 *   id = "user_auth_banner_block",
 *   admin_label = @Translation("User Authentication Banner"),
 *   category = @Translation("Conference"),
 * )
 */
class UserAuthBannerBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    $current_path = \Drupal::service('path.current')->getPath();
    
    // Determine which page we're on
    $page_type = 'login';
    if ($current_path == '/user/register') {
      $page_type = 'register';
    }
    elseif ($current_path == '/user/password') {
      $page_type = 'password';
    }
    
    // Get configuration for current page
    $title = $config[$page_type . '_title'] ?? $this->getDefaultTitle($page_type);
    $subtitle = $config[$page_type . '_subtitle'] ?? $this->getDefaultSubtitle($page_type);
    $banner_image = $config['banner_image'] ?? NULL;
    
    // Get banner image URL
    $banner_url = '/sites/default/files/2025-11/Banner7.jpg'; // Default
    if (!empty($banner_image) && is_numeric($banner_image)) {
      $file = File::load($banner_image);
      if ($file) {
        $banner_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
      }
    }
    
    return [
      '#theme' => 'user_auth_banner',
      '#title' => $title,
      '#subtitle' => $subtitle,
      '#banner_url' => $banner_url,
      '#cache' => [
        'contexts' => ['url.path'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->configuration;

    // Banner Image
    $form['banner_image'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Banner Image'),
      '#description' => $this->t('Upload a banner image for all authentication pages (Login, Register, Password Reset). Recommended size: 1920x400px'),
      '#default_value' => $config['banner_image'] ?? NULL,
      '#upload_location' => 'public://user-auth-banners/',
      '#upload_validators' => [
        'file_validate_extensions' => ['jpg jpeg png gif webp'],
        'file_validate_size' => [5 * 1024 * 1024], // 5MB
      ],
    ];

    // Login Page Settings
    $form['login_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Login Page Settings'),
      '#open' => TRUE,
    ];
    
    $form['login_settings']['login_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Login Page Title'),
      '#default_value' => $config['login_title'] ?? 'Welcome Back',
      '#description' => $this->t('Main heading displayed on login page banner'),
    ];
    
    $form['login_settings']['login_subtitle'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Login Page Subtitle'),
      '#default_value' => $config['login_subtitle'] ?? 'Login to access your conference account',
      '#description' => $this->t('Subtitle text displayed below the title'),
    ];

    // Register Page Settings
    $form['register_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Registration Page Settings'),
      '#open' => TRUE,
    ];
    
    $form['register_settings']['register_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Registration Page Title'),
      '#default_value' => $config['register_title'] ?? 'Join Our Community',
      '#description' => $this->t('Main heading displayed on registration page banner'),
    ];
    
    $form['register_settings']['register_subtitle'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Registration Page Subtitle'),
      '#default_value' => $config['register_subtitle'] ?? 'Create an account to participate in conferences',
      '#description' => $this->t('Subtitle text displayed below the title'),
    ];

    // Password Reset Page Settings
    $form['password_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Password Reset Page Settings'),
      '#open' => TRUE,
    ];
    
    $form['password_settings']['password_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Password Reset Page Title'),
      '#default_value' => $config['password_title'] ?? 'Reset Password',
      '#description' => $this->t('Main heading displayed on password reset page banner'),
    ];
    
    $form['password_settings']['password_subtitle'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Password Reset Page Subtitle'),
      '#default_value' => $config['password_subtitle'] ?? 'Recover access to your account',
      '#description' => $this->t('Subtitle text displayed below the title'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    
    // Save banner image
    $banner_image = $form_state->getValue('banner_image');
    if (!empty($banner_image[0])) {
      $file = File::load($banner_image[0]);
      if ($file) {
        $file->setPermanent();
        $file->save();
      }
      $this->configuration['banner_image'] = $banner_image[0];
    }
    
    // Save login settings
    $this->configuration['login_title'] = $form_state->getValue(['login_settings', 'login_title']);
    $this->configuration['login_subtitle'] = $form_state->getValue(['login_settings', 'login_subtitle']);
    
    // Save register settings
    $this->configuration['register_title'] = $form_state->getValue(['register_settings', 'register_title']);
    $this->configuration['register_subtitle'] = $form_state->getValue(['register_settings', 'register_subtitle']);
    
    // Save password settings
    $this->configuration['password_title'] = $form_state->getValue(['password_settings', 'password_title']);
    $this->configuration['password_subtitle'] = $form_state->getValue(['password_settings', 'password_subtitle']);
  }

  /**
   * Get default title based on page type.
   */
  private function getDefaultTitle($page_type) {
    $defaults = [
      'login' => 'Welcome Back',
      'register' => 'Join Our Community',
      'password' => 'Reset Password',
    ];
    return $defaults[$page_type] ?? 'Welcome';
  }

  /**
   * Get default subtitle based on page type.
   */
  private function getDefaultSubtitle($page_type) {
    $defaults = [
      'login' => 'Login to access your conference account',
      'register' => 'Create an account to participate in conferences',
      'password' => 'Recover access to your account',
    ];
    return $defaults[$page_type] ?? '';
  }

}
