<?php

namespace Drupal\iist_dynamic_blocks\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block to display a specific node with its view mode.
 *
 * @Block(
 *   id = "node_view_block",
 *   admin_label = @Translation("Node View Block"),
 *   category = @Translation("IIST Custom"),
 * )
 */
class NodeViewBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The renderer service.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * Constructs a new NodeViewBlock instance.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager, RendererInterface $renderer) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
    $this->renderer = $renderer;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('renderer')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'node_id' => '',
      'view_mode' => 'full',
      'show_title' => TRUE,
      'custom_title' => '',
      'cache_duration' => 3600,
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->configuration;

    $form['node_selection'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Node Selection'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['node_selection']['node_id'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Select Node'),
      '#target_type' => 'node',
      '#default_value' => !empty($config['node_id']) ? $this->entityTypeManager->getStorage('node')->load($config['node_id']) : NULL,
      '#required' => TRUE,
      '#description' => $this->t('Start typing to search for a node. You can also enter a node ID directly.'),
      '#selection_settings' => [
        'include_anonymous' => FALSE,
      ],
    ];

    // Alternative manual node ID input
    $form['node_selection']['manual_node_id'] = [
      '#type' => 'number',
      '#title' => $this->t('Or Enter Node ID Manually'),
      '#default_value' => $config['node_id'],
      '#description' => $this->t('Enter the node ID directly if you prefer. This will override the autocomplete selection above.'),
      '#min' => 1,
    ];

    $form['display_options'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Display Options'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    // Get available view modes
    $view_modes = $this->getViewModeOptions();
    
    $form['display_options']['view_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('View Mode'),
      '#options' => $view_modes,
      '#default_value' => $config['view_mode'],
      '#required' => TRUE,
      '#description' => $this->t('Select how the node should be displayed. Different view modes show different field configurations and layouts.'),
    ];

    $form['display_options']['show_title'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Node Title'),
      '#default_value' => $config['show_title'],
      '#description' => $this->t('Whether to display the node title.'),
    ];

    $form['display_options']['custom_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom Block Title'),
      '#default_value' => $config['custom_title'],
      '#description' => $this->t('Optional: Override the block title. Leave empty to use the node title or no title.'),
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
      '#description' => $this->t('How long to cache the rendered node content.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    parent::blockValidate($form, $form_state);
    
    $node_id = $form_state->getValue(['node_selection', 'node_id']);
    $manual_node_id = $form_state->getValue(['node_selection', 'manual_node_id']);
    
    // Use manual node ID if provided, otherwise use autocomplete value
    $final_node_id = !empty($manual_node_id) ? $manual_node_id : $node_id;
    
    if (empty($final_node_id)) {
      $form_state->setErrorByName('node_selection][node_id', $this->t('Please select a node or enter a node ID.'));
      return;
    }

    // Validate that the node exists and is accessible
    $node = $this->entityTypeManager->getStorage('node')->load($final_node_id);
    if (!$node) {
      $form_state->setErrorByName('node_selection][node_id', $this->t('The specified node (ID: @id) does not exist.', ['@id' => $final_node_id]));
    } elseif (!$node->access('view')) {
      $form_state->setErrorByName('node_selection][node_id', $this->t('You do not have permission to view the specified node.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    
    $node_id = $form_state->getValue(['node_selection', 'node_id']);
    $manual_node_id = $form_state->getValue(['node_selection', 'manual_node_id']);
    
    // Use manual node ID if provided, otherwise use autocomplete value
    $final_node_id = !empty($manual_node_id) ? $manual_node_id : $node_id;
    
    $this->configuration['node_id'] = $final_node_id;
    $this->configuration['view_mode'] = $form_state->getValue(['display_options', 'view_mode']);
    $this->configuration['show_title'] = $form_state->getValue(['display_options', 'show_title']);
    $this->configuration['custom_title'] = $form_state->getValue(['display_options', 'custom_title']);
    $this->configuration['cache_duration'] = $form_state->getValue(['performance', 'cache_duration']);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    $node_id = $config['node_id'];
    
    if (empty($node_id)) {
      return [
        '#markup' => $this->t('No node selected.'),
      ];
    }

    // Load the node
    $node = $this->entityTypeManager->getStorage('node')->load($node_id);
    
    if (!$node) {
      return [
        '#markup' => $this->t('The specified node (ID: @id) could not be found.', ['@id' => $node_id]),
      ];
    }

    if (!$node->access('view')) {
      return [
        '#markup' => $this->t('You do not have permission to view this content.'),
      ];
    }

    // Get the view builder
    $view_builder = $this->entityTypeManager->getViewBuilder('node');
    
    // Build the render array
    $build = [
      '#theme' => 'node_view_block',
      '#node' => $node,
      '#view_mode' => $config['view_mode'],
      '#show_title' => $config['show_title'],
      '#cache' => [
        'contexts' => ['user.permissions'],
        'tags' => $node->getCacheTags(),
      ],
    ];

    // Set cache duration
    if ($config['cache_duration'] >= 0) {
      $build['#cache']['max-age'] = $config['cache_duration'];
    }

    // Render the node in the specified view mode
    $node_render_array = $view_builder->view($node, $config['view_mode']);
    
    // Hide the title if configured to do so
    if (!$config['show_title']) {
      $node_render_array['#node']->title = NULL;
      if (isset($node_render_array['title'])) {
        $node_render_array['title']['#access'] = FALSE;
      }
    }

    $build['#content'] = $node_render_array;
    
    // Set custom title if provided
    if (!empty($config['custom_title'])) {
      $build['#title'] = $config['custom_title'];
    } elseif ($config['show_title']) {
      $build['#title'] = $node->label();
    }

    return $build;
  }

  /**
   * Get available view modes for nodes.
   */
  protected function getViewModeOptions() {
    $view_modes = [];
    
    // Get entity view modes for nodes
    $entity_view_modes = $this->entityTypeManager->getStorage('entity_view_mode')->loadByProperties(['targetEntityType' => 'node']);
    
    // Add default full view mode
    $view_modes['full'] = $this->t('Full content');
    $view_modes['teaser'] = $this->t('Teaser');
    
    foreach ($entity_view_modes as $view_mode) {
      $view_modes[$view_mode->id()] = $view_mode->label();
    }
    
    return $view_modes;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    $tags = parent::getCacheTags();
    
    // Add node cache tags if node is loaded
    if (!empty($this->configuration['node_id'])) {
      $node = $this->entityTypeManager->getStorage('node')->load($this->configuration['node_id']);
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
    return Cache::mergeContexts(parent::getCacheContexts(), ['user.permissions']);
  }

}
