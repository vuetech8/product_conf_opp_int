<?php

namespace Drupal\custom_breadcrumb\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

class CustomBreadcrumbSettingsForm extends ConfigFormBase {

  protected function getEditableConfigNames() {
    return ['custom_breadcrumb.settings'];
  }

  public function getFormId() {
    return 'custom_breadcrumb_settings_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('custom_breadcrumb.settings');

    $form['menu_names'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Menu names (comma-separated)'),
      '#default_value' => $config->get('menu_names') ?: 'main',
      '#description' => $this->t('Enter the machine names of the menus to check for breadcrumb trail, comma-separated. Example: "main, director-menu, aerospace-navigation". The first menu that matches will be used.'),
    ];

    $form['max_depth'] = [
      '#type' => 'number',
      '#title' => $this->t('Max depth'),
      '#default_value' => $config->get('max_depth') ?: 10,
      '#description' => $this->t('Maximum number of breadcrumb levels to show.'),
      '#min' => 1,
    ];

    $form['include_home'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include Home link'),
      '#default_value' => $config->get('include_home'),
    ];

    // New field: bundle_section_map
    $form['bundle_section_map'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Content type to section mapping'),
      '#default_value' => $config->get('bundle_section_map') ?: '',
      '#description' => $this->t('Define section for content types, one per line. Format: "bundle|Section Title|/section-path". Example:<br>news|News|/news<br>event|Events|/events'),
    ];

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('custom_breadcrumb.settings')
      ->set('menu_names', $form_state->getValue('menu_names'))
      ->set('max_depth', $form_state->getValue('max_depth'))
      ->set('include_home', $form_state->getValue('include_home'))
      ->set('bundle_section_map', $form_state->getValue('bundle_section_map'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
