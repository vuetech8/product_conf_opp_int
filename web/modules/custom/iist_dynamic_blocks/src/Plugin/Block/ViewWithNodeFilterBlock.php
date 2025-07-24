<?php

namespace Drupal\iist_dynamic_blocks\Plugin\Block;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block to display a view with optional node ID filtering.
 *
 * @Block(
 *   id = "view_with_node_filter_block",
 *   admin_label = @Translation("View with Node Filter Block"),
 *   category = @Translation("IIST Custom"),
 * )
 */
class ViewWithNodeFilterBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new ViewWithNodeFilterBlock instance.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'entry_method' => 'dropdown',
      'view_name' => '',
      'view_name_manual' => '',
      'display_id' => 'default',
      'display_id_manual' => '',
      'filter_node_id' => '',
      'items_per_page' => 0,
      'show_all_if_no_filter' => TRUE,
      'cache_duration' => 3600,
      'contextual_filter_position' => 0,
      'use_contextual_filter' => FALSE,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->configuration;

    $form['view_configuration'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('View Configuration'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Option to use dropdowns or manual entry
    $form['view_configuration']['entry_method'] = [
      '#type' => 'radios',
      '#title' => $this->t('Configuration Method'),
      '#options' => [
        'dropdown' => $this->t('Use Dropdowns (with AJAX)'),
        'manual' => $this->t('Manual Entry (Machine Names)'),
      ],
      '#default_value' => $config['entry_method'] ?? 'dropdown',
      '#description' => $this->t('Choose how to configure the view. Use manual entry if dropdowns are not working.'),
    ];

    // Dropdown method
    $form['view_configuration']['dropdown_section'] = [
      '#type' => 'container',
      '#states' => [
        'visible' => [
          ':input[name="settings[view_configuration][entry_method]"]' => ['value' => 'dropdown'],
        ],
      ],
    ];

    $form['view_configuration']['dropdown_section']['view_name'] = [
      '#type' => 'select',
      '#title' => $this->t('View'),
      '#options' => ['' => $this->t('- Select a View -')] + $this->getViewOptions(),
      '#default_value' => $config['view_name'],
      '#description' => $this->t('Select the view to display.'),
      '#ajax' => [
        'callback' => [$this, 'updateDisplayOptions'],
        'wrapper' => 'display-id-wrapper',
        'method' => 'replace',
        'disable-refocus' => FALSE,
        'event' => 'change',
        'progress' => [
          'type' => 'throbber',
          'message' => $this->t('Loading displays...'),
        ],
      ],
    ];

    // For initial load, use the config value; for AJAX rebuild, use the submitted value
    $current_view_name = $config['view_name'];
    if ($form_state->isRebuilding()) {
      $user_input = $form_state->getUserInput();
      if (isset($user_input['settings']['view_configuration']['dropdown_section']['view_name'])) {
        $current_view_name = $user_input['settings']['view_configuration']['dropdown_section']['view_name'];
      }
    }
    
    $form['view_configuration']['dropdown_section']['display_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Display'),
      '#options' => $this->getDisplayOptions($current_view_name),
      '#default_value' => $config['display_id'],
      '#description' => $this->t('Select the display of the view to use.'),
      '#prefix' => '<div id="display-id-wrapper">',
      '#suffix' => '</div>',
      '#validated' => TRUE,
    ];

    // Manual entry method
    $form['view_configuration']['manual_section'] = [
      '#type' => 'container',
      '#states' => [
        'visible' => [
          ':input[name="settings[view_configuration][entry_method]"]' => ['value' => 'manual'],
        ],
      ],
    ];

    $form['view_configuration']['manual_section']['view_name_manual'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View Machine Name'),
      '#default_value' => $config['view_name_manual'] ?? $config['view_name'],
      '#description' => $this->t('Enter the machine name of the view (e.g., "alumni_listing_page", "student_welfare", etc.). You can find this in the Views admin interface.'),
      '#placeholder' => 'view_machine_name',
    ];

    $form['view_configuration']['manual_section']['display_id_manual'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Display Machine Name'),
      '#default_value' => $config['display_id_manual'] ?? $config['display_id'],
      '#description' => $this->t('Enter the machine name of the display (e.g., "default", "block_1", "page_1", etc.). Leave empty to use "default".'),
      '#placeholder' => 'default',
    ];

    // Help section for manual entry
    $form['view_configuration']['manual_section']['help'] = [
      '#type' => 'details',
      '#title' => $this->t('Common View Names'),
      '#collapsed' => TRUE,
    ];

    $form['view_configuration']['manual_section']['help']['common_views'] = [
      '#markup' => '<strong>' . $this->t('Common Views:') . '</strong><br>' .
        '• alumni_listing_page (Alumni Undergraduate Listing Page)<br>' .
        '• student_welfare (Student Welfare)<br>' .
        '• awards_honours (Awards & Honours)<br>' .
        '• news (News)<br>' .
        '• events (Events)<br><br>' .
        '<strong>' . $this->t('Common Display Names:') . '</strong><br>' .
        '• default (Master display)<br>' .
        '• block_1, block_2, etc. (Block displays)<br>' .
        '• page_1, page_2, etc. (Page displays)<br>' .
        '• feed_1 (Feed displays)',
    ];

    $form['filtering'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Filtering Options'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['filtering']['filter_node_id'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Filter by Node (Optional)'),
      '#target_type' => 'node',
      '#default_value' => !empty($config['filter_node_id']) ? $this->entityTypeManager->getStorage('node')->load($config['filter_node_id']) : NULL,
      '#description' => $this->t('Optional: Select a specific node to filter the view results. Leave empty to show all results from the view.'),
    ];

    $form['filtering']['manual_filter_node_id'] = [
      '#type' => 'number',
      '#title' => $this->t('Or Enter Node ID Manually'),
      '#default_value' => $config['filter_node_id'],
      '#description' => $this->t('Enter the node ID directly. This will override the autocomplete selection above.'),
      '#min' => 1,
    ];

    $form['filtering']['use_contextual_filter'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use as Contextual Filter'),
      '#default_value' => $config['use_contextual_filter'],
      '#description' => $this->t('If checked, the node ID will be passed as a contextual filter. If unchecked, it will be used as a regular filter on the node ID field.'),
    ];

    $form['filtering']['contextual_filter_position'] = [
      '#type' => 'number',
      '#title' => $this->t('Contextual Filter Position'),
      '#default_value' => $config['contextual_filter_position'],
      '#min' => 0,
      '#max' => 10,
      '#description' => $this->t('Position of the contextual filter (0 for first, 1 for second, etc.). Only used when "Use as Contextual Filter" is checked.'),
      '#states' => [
        'visible' => [
          ':input[name="settings[filtering][use_contextual_filter]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['filtering']['show_all_if_no_filter'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show All Results When No Filter Applied'),
      '#default_value' => $config['show_all_if_no_filter'],
      '#description' => $this->t('If checked, shows all view results when no node filter is specified. If unchecked, shows nothing when no filter is applied.'),
    ];

    $form['display_options'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Display Options'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['display_options']['items_per_page'] = [
      '#type' => 'number',
      '#title' => $this->t('Items per Page'),
      '#default_value' => $config['items_per_page'],
      '#min' => 0,
      '#max' => 100,
      '#description' => $this->t('Number of items to display. Use 0 to use the view\'s default setting.'),
    ];

    $form['display_options']['note'] = [
      '#markup' => '<p><em>' . $this->t('Note: This block will display only the view content without any custom titles or styling. The output will be exactly what the view produces.') . '</em></p>',
    ];

    $form['performance'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Performance Settings'),
      '#collapsible' => TRUE,
      '#collapsed' => TRUE,
    ];

    $form['performance']['cache_duration'] = [
      '#type' => 'select',
      '#title' => $this->t('Cache Duration'),
      '#options' => [
        300 => $this->t('5 minutes'),
        900 => $this->t('15 minutes'),
        1800 => $this->t('30 minutes'),
        3600 => $this->t('1 hour'),
        7200 => $this->t('2 hours'),
        21600 => $this->t('6 hours'),
        43200 => $this->t('12 hours'),
        86400 => $this->t('24 hours'),
        0 => $this->t('No cache'),
        -1 => $this->t('Permanent cache'),
      ],
      '#default_value' => $config['cache_duration'],
      '#description' => $this->t('How long to cache the rendered view content.'),
    ];

    return $form;
  }

  /**
   * AJAX callback to update display options based on selected view.
   */
  public function updateDisplayOptions(array &$form, FormStateInterface $form_state) {
    // Get the selected view name from the triggering element
    $view_name = $form_state->getTriggeringElement()['#value'] ?? '';
    
    // Get display options
    $display_options = $this->getDisplayOptions($view_name);
    
    // Create the updated element
    $element = [
      '#type' => 'select',
      '#title' => $this->t('Display'),
      '#options' => $display_options,
      '#default_value' => '',
      '#required' => TRUE,
      '#description' => $this->t('Select the display of the view to use.'),
      '#prefix' => '<div id="display-id-wrapper">',
      '#suffix' => '</div>',
      '#validated' => TRUE,
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    parent::blockValidate($form, $form_state);
    
    $entry_method = $form_state->getValue(['view_configuration', 'entry_method']);
    if (empty($entry_method)) {
      $entry_method = 'dropdown';
    }
    
    // Get view and display based on entry method
    if ($entry_method === 'manual') {
      $view_name = $form_state->getValue(['view_configuration', 'manual_section', 'view_name_manual']);
      $display_id = $form_state->getValue(['view_configuration', 'manual_section', 'display_id_manual']);
      if (empty($display_id)) {
        $display_id = 'default';
      }
      
      // Validate required fields for manual entry
      if (empty($view_name)) {
        $form_state->setErrorByName('view_configuration][manual_section][view_name_manual', $this->t('View machine name is required when using manual entry.'));
        return;
      }
    } else {
      $view_name = $form_state->getValue(['view_configuration', 'dropdown_section', 'view_name']);
      $display_id = $form_state->getValue(['view_configuration', 'dropdown_section', 'display_id']);
      
      // Validate required fields for dropdown entry
      if (empty($view_name)) {
        $form_state->setErrorByName('view_configuration][dropdown_section][view_name', $this->t('Please select a view.'));
        return;
      }
      if (empty($display_id)) {
        $form_state->setErrorByName('view_configuration][dropdown_section][display_id', $this->t('Please select a display.'));
        return;
      }
    }
    
    // Validate view exists
    if (!empty($view_name)) {
      $view = Views::getView($view_name);
      if (!$view) {
        $field_name = $entry_method === 'manual' ? 'view_configuration][manual_section][view_name_manual' : 'view_configuration][dropdown_section][view_name';
        $form_state->setErrorByName($field_name, $this->t('The specified view "@view" does not exist.', ['@view' => $view_name]));
      } elseif (!empty($display_id)) {
        // Check if the view has display handlers and the display exists
        if ($view->displayHandlers && $view->displayHandlers->has($display_id)) {
          // Display exists, validation passed
        } elseif ($view->storage && $view->storage->get('display')) {
          // Fallback: check display in storage
          $displays = $view->storage->get('display');
          if (!isset($displays[$display_id])) {
            $field_name = $entry_method === 'manual' ? 'view_configuration][manual_section][display_id_manual' : 'view_configuration][dropdown_section][display_id';
            $form_state->setErrorByName($field_name, $this->t('The specified display "@display" does not exist in this view.', ['@display' => $display_id]));
          }
        } else {
          // Can't validate display, but don't fail validation
          // This might happen if the view is not fully loaded
        }
      }
    }
    
    // Validate node if specified
    $node_id = $form_state->getValue(['filtering', 'filter_node_id']);
    $manual_node_id = $form_state->getValue(['filtering', 'manual_filter_node_id']);
    
    $final_node_id = !empty($manual_node_id) ? $manual_node_id : $node_id;
    
    if (!empty($final_node_id)) {
      $node = $this->entityTypeManager->getStorage('node')->load($final_node_id);
      if (!$node) {
        $form_state->setErrorByName('filtering][filter_node_id', $this->t('The specified node (ID: @id) does not exist.', ['@id' => $final_node_id]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    
    $entry_method = $form_state->getValue(['view_configuration', 'entry_method']);
    if (empty($entry_method)) {
      $entry_method = 'dropdown';
    }
    $this->configuration['entry_method'] = $entry_method;
    
    // Handle view and display configuration based on entry method
    if ($entry_method === 'manual') {
      $this->configuration['view_name'] = $form_state->getValue(['view_configuration', 'manual_section', 'view_name_manual']);
      $this->configuration['view_name_manual'] = $form_state->getValue(['view_configuration', 'manual_section', 'view_name_manual']);
      $display_id = $form_state->getValue(['view_configuration', 'manual_section', 'display_id_manual']);
      $this->configuration['display_id'] = !empty($display_id) ? $display_id : 'default';
      $this->configuration['display_id_manual'] = $this->configuration['display_id'];
    } else {
      $this->configuration['view_name'] = $form_state->getValue(['view_configuration', 'dropdown_section', 'view_name']);
      $this->configuration['display_id'] = $form_state->getValue(['view_configuration', 'dropdown_section', 'display_id']);
    }
    
    $node_id = $form_state->getValue(['filtering', 'filter_node_id']);
    $manual_node_id = $form_state->getValue(['filtering', 'manual_filter_node_id']);
    
    // Use manual node ID if provided, otherwise use autocomplete value
    $final_node_id = !empty($manual_node_id) ? $manual_node_id : $node_id;
    
    $this->configuration['filter_node_id'] = $final_node_id;
    $this->configuration['items_per_page'] = $form_state->getValue(['display_options', 'items_per_page']);
    $this->configuration['show_all_if_no_filter'] = $form_state->getValue(['filtering', 'show_all_if_no_filter']);
    $this->configuration['cache_duration'] = $form_state->getValue(['performance', 'cache_duration']);
    $this->configuration['use_contextual_filter'] = $form_state->getValue(['filtering', 'use_contextual_filter']);
    $this->configuration['contextual_filter_position'] = $form_state->getValue(['filtering', 'contextual_filter_position']);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    
    if (empty($config['view_name'])) {
      return [
        '#markup' => '',
      ];
    }

    $view = Views::getView($config['view_name']);
    
    if (!$view) {
      return [
        '#markup' => '',
      ];
    }

    if (!$view->access($config['display_id'])) {
      return [
        '#markup' => '',
      ];
    }

    // Set the display
    $view->setDisplay($config['display_id']);

    // Set items per page if specified
    if (!empty($config['items_per_page'])) {
      $view->setItemsPerPage($config['items_per_page']);
    }

    // Apply node ID filter if specified
    if (!empty($config['filter_node_id'])) {
      // Debug: Log the filtering method being used
      \Drupal::logger('view_with_node_filter_block')->notice('Applying node filter: @node_id, contextual: @contextual, view: @view', [
        '@node_id' => $config['filter_node_id'],
        '@contextual' => $config['use_contextual_filter'] ? 'YES' : 'NO',
        '@view' => $config['view_name'],
      ]);
      
      if ($config['use_contextual_filter']) {
        // Use as contextual filter
        $args = $view->args ?: [];
        $position = (int) $config['contextual_filter_position'];
        
        // Ensure array is large enough
        while (count($args) <= $position) {
          $args[] = 'all';
        }
        
        $args[$position] = $config['filter_node_id'];
        $view->setArguments($args);
        
        \Drupal::logger('view_with_node_filter_block')->notice('Set contextual filter arguments: @args', [
          '@args' => implode(', ', $args),
        ]);
      } else {
        // Use as regular filter - apply before building the view
        $this->addNodeIdFilter($view, $config['filter_node_id']);
        
        \Drupal::logger('view_with_node_filter_block')->notice('Applied regular node ID filter');
      }
    } elseif (!$config['show_all_if_no_filter']) {
      // If no filter is applied and we shouldn't show all results, return empty
      return [
        '#markup' => '',
        '#cache' => [
          'max-age' => $config['cache_duration'] >= 0 ? $config['cache_duration'] : Cache::PERMANENT,
          'contexts' => ['url.path', 'user.permissions'],
          'tags' => ['views_data'],
        ],
      ];
    }

    // Execute and render the view
    $view->execute();
    $view_render_array = $view->render();

    // Return only the view output with proper caching
    $build = $view_render_array;
    
    // Add cache information
    $build['#cache'] = [
      'contexts' => ['url.path', 'user.permissions'],
      'tags' => $view->getCacheTags(),
    ];

    // Set cache duration
    if ($config['cache_duration'] >= 0) {
      $build['#cache']['max-age'] = $config['cache_duration'];
    }

    return $build;
  }

  /**
   * Add node ID filter to view.
   */
  protected function addNodeIdFilter($view, $node_id) {
    // Get the current display handler
    $display_handler = $view->getDisplay();
    $filters = $display_handler->getOption('filters') ?: [];
    
    // Remove any existing nid filters to avoid conflicts
    foreach ($filters as $key => $filter) {
      if ($key === 'nid' || strpos($key, 'nid') !== FALSE) {
        unset($filters[$key]);
      }
    }
    
    // Add node ID filter with a unique key
    $filter_key = 'nid_' . uniqid();
    $filters[$filter_key] = [
      'id' => $filter_key,
      'table' => 'node_field_data',
      'field' => 'nid',
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => 'Node ID Filter',
      'operator' => '=',
      'value' => [
        'min' => '',
        'max' => '',
        'value' => (string) $node_id,
      ],
      'group' => 1,
      'exposed' => FALSE,
      'expose' => [
        'operator_id' => '',
        'label' => '',
        'description' => '',
        'use_operator' => FALSE,
        'operator' => '',
        'identifier' => '',
        'required' => FALSE,
        'remember' => FALSE,
        'multiple' => FALSE,
      ],
      'is_grouped' => FALSE,
      'group_info' => [
        'label' => '',
        'description' => '',
        'identifier' => '',
        'optional' => TRUE,
        'widget' => 'select',
        'multiple' => FALSE,
        'remember' => FALSE,
        'default_group' => 'All',
        'default_group_multiple' => [],
        'group_items' => [],
      ],
      'plugin_id' => 'numeric',
    ];
    
    // Apply the filters to the display
    $display_handler->overrideOption('filters', $filters);
    
    // Also force the view to rebuild its query
    $view->built = FALSE;
    $view->executed = FALSE;
  }

  /**
   * Get available views.
   */
  protected function getViewOptions() {
    $options = [];
    
    $views = Views::getEnabledViews();
    foreach ($views as $view) {
      $options[$view->id()] = $view->label() . ' (' . $view->id() . ')';
    }
    
    ksort($options);
    return $options;
  }

  /**
   * Get display options for a specific view.
   */
  protected function getDisplayOptions($view_name) {
    $options = [];
    
    if (empty($view_name)) {
      return ['' => $this->t('- Select a View First -')];
    }
    
    $view = Views::getView($view_name);
    if ($view && $view->storage) {
      $displays = $view->storage->get('display');
      if ($displays && is_array($displays)) {
        foreach ($displays as $display_id => $display_info) {
          $display_title = isset($display_info['display_title']) ? $display_info['display_title'] : ucfirst(str_replace('_', ' ', $display_id));
          $options[$display_id] = $display_title . ' (' . $display_id . ')';
        }
      }
    }
    
    if (empty($options)) {
      return ['' => $this->t('- No Displays Available -')];
    }
    
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    $tags = parent::getCacheTags();
    
    // Add view cache tags
    if (!empty($this->configuration['view_name'])) {
      $view = Views::getView($this->configuration['view_name']);
      if ($view) {
        $tags = Cache::mergeTags($tags, $view->getCacheTags());
      }
    }
    
    // Add node cache tags if filtering by node
    if (!empty($this->configuration['filter_node_id'])) {
      $node = $this->entityTypeManager->getStorage('node')->load($this->configuration['filter_node_id']);
      if ($node) {
        $tags = Cache::mergeTags($tags, $node->getCacheTags());
      }
    }
    
    return $tags;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    return Cache::mergeContexts(parent::getCacheContexts(), ['url.path', 'user.permissions']);
  }

  /**
   * {@inheritdoc}
   */
  public function label() {
    // Show the configured block title from Layout Builder
    $config = $this->getConfiguration();
    if (!empty($config['label'])) {
      return $config['label'];
    }
    return parent::label();
  }

}
