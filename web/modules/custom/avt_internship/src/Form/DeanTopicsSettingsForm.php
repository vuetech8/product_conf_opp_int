<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\views\Views;

/**
 * Configure Dean Topics Dashboard settings.
 */
class DeanTopicsSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_internship_dean_topics_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['avt_internship.dean_topics_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('avt_internship.dean_topics_settings');

    $form['description'] = [
      '#type' => 'markup',
      '#markup' => '<p>' . $this->t('Configure which view to display on the Dean Topics dashboard page. You can create and customize views from the <a href="@views_url">Views admin page</a>.', [
        '@views_url' => '/admin/structure/views',
      ]) . '</p>',
    ];

    // Get all available views
    $view_options = $this->getViewOptions();

    $form['view_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('View Configuration'),
      '#tree' => FALSE,
    ];

    $form['view_settings']['dean_topics_view_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Select View'),
      '#description' => $this->t('Choose which view to display on the Dean Topics page at /dean/all-topics'),
      '#options' => $view_options,
      '#default_value' => $config->get('dean_topics_view_id') ?: 'internship_topic',
      '#required' => TRUE,
    ];

    $current_view_id = $config->get('dean_topics_view_id') ?: 'internship_topic';
    $view = Views::getView($current_view_id);
    
    if ($view) {
      $displays = $view->storage->get('display');
      $display_options = [];
      
      foreach ($displays as $display_id => $display) {
        $display_options[$display_id] = $display['display_title'];
      }

      $form['view_settings']['dean_topics_view_display'] = [
        '#type' => 'select',
        '#title' => $this->t('Select Display'),
        '#description' => $this->t('Choose which display of the selected view to use.'),
        '#options' => $display_options,
        '#default_value' => $config->get('dean_topics_view_display') ?: 'default',
        '#required' => TRUE,
        '#states' => [
          'visible' => [
            ':input[name="dean_topics_view_id"]' => ['!value' => ''],
          ],
        ],
      ];
    }

    $form['view_settings']['items_per_page'] = [
      '#type' => 'number',
      '#title' => $this->t('Items per page'),
      '#description' => $this->t('Number of topics to display per page. Set to 0 for no pagination.'),
      '#default_value' => $config->get('items_per_page') ?: 50,
      '#min' => 0,
      '#max' => 100,
    ];

    $form['view_settings']['use_ajax'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use AJAX'),
      '#description' => $this->t('Enable AJAX for pagination and filtering (if supported by the view).'),
      '#default_value' => $config->get('use_ajax') ?? TRUE,
    ];

    $form['view_settings']['show_search_filters'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show custom search and filters'),
      '#description' => $this->t('Display the custom search box and filter controls above the view.'),
      '#default_value' => $config->get('show_search_filters') ?? TRUE,
    ];

    $form['view_settings']['enable_export'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable CSV Export'),
      '#description' => $this->t('Show the "Export to CSV" button on the topics page.'),
      '#default_value' => $config->get('enable_export') ?? TRUE,
    ];

    $form['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced Settings'),
      '#open' => FALSE,
    ];

    $form['advanced']['custom_css_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom CSS Class'),
      '#description' => $this->t('Add custom CSS class to the view wrapper.'),
      '#default_value' => $config->get('custom_css_class') ?: '',
    ];

    $form['advanced']['cache_max_age'] = [
      '#type' => 'number',
      '#title' => $this->t('Cache max age (seconds)'),
      '#description' => $this->t('How long to cache the view results. Set to 0 to disable caching.'),
      '#default_value' => $config->get('cache_max_age') ?? 300,
      '#min' => 0,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('avt_internship.dean_topics_settings')
      ->set('dean_topics_view_id', $form_state->getValue('dean_topics_view_id'))
      ->set('dean_topics_view_display', $form_state->getValue('dean_topics_view_display'))
      ->set('items_per_page', $form_state->getValue('items_per_page'))
      ->set('use_ajax', $form_state->getValue('use_ajax'))
      ->set('show_search_filters', $form_state->getValue('show_search_filters'))
      ->set('enable_export', $form_state->getValue('enable_export'))
      ->set('custom_css_class', $form_state->getValue('custom_css_class'))
      ->set('cache_max_age', $form_state->getValue('cache_max_age'))
      ->save();

    parent::submitForm($form, $form_state);
    
    // Clear relevant caches
    \Drupal::service('cache.render')->invalidateAll();
    
    $this->messenger()->addStatus($this->t('Dean Topics settings have been saved. The changes will appear on the <a href="@url">Dean Topics page</a>.', [
      '@url' => '/dean/all-topics',
    ]));
  }

  /**
   * Get available view options.
   */
  protected function getViewOptions() {
    $options = [];
    $views = Views::getEnabledViews();

    foreach ($views as $view) {
      // Filter views that show node content
      if ($view->get('base_table') == 'node_field_data') {
        $options[$view->id()] = $view->label() . ' (' . $view->id() . ')';
      }
    }

    return $options;
  }

}
