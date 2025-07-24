<?php

namespace Drupal\iist_dynamic_blocks\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a dynamic events block.
 *
 * @Block(
 *   id = "dynamic_events_block",
 *   admin_label = @Translation("Dynamic Events Block"),
 *   category = @Translation("IIST Custom"),
 * )
 */
class DynamicEventsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new DynamicEventsBlock instance.
   *
   * @param array $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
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
      'upcoming_view' => 'events',
      'upcoming_display' => 'default',
      'past_view' => 'events',
      'past_display' => 'default',
      'upcoming_title' => 'Upcoming Events',
      'past_title' => 'Past Events',
      'items_to_show' => 5,
      'view_all_link' => '',
      'date_field' => 'field_event_date',
      'department_filter' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);

    $form['upcoming_view'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Upcoming Events View Name'),
      '#default_value' => $this->configuration['upcoming_view'],
      '#description' => $this->t('The machine name of the view to use for upcoming events.'),
      '#required' => TRUE,
    ];

    $form['upcoming_display'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Upcoming Events Display ID'),
      '#default_value' => $this->configuration['upcoming_display'],
      '#description' => $this->t('The display ID of the view to use for upcoming events.'),
      '#required' => TRUE,
    ];

    $form['past_view'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Past Events View Name'),
      '#default_value' => $this->configuration['past_view'],
      '#description' => $this->t('The machine name of the view to use for past events.'),
      '#required' => TRUE,
    ];

    $form['past_display'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Past Events Display ID'),
      '#default_value' => $this->configuration['past_display'],
      '#description' => $this->t('The display ID of the view to use for past events.'),
      '#required' => TRUE,
    ];

    $form['upcoming_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Upcoming Events Title'),
      '#default_value' => $this->configuration['upcoming_title'],
      '#description' => $this->t('Title to display for upcoming events.'),
    ];

    $form['past_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Past Events Title'),
      '#default_value' => $this->configuration['past_title'],
      '#description' => $this->t('Title to display for past events.'),
    ];

    $form['items_to_show'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Items to Show'),
      '#default_value' => $this->configuration['items_to_show'],
      '#description' => $this->t('Maximum number of events to display.'),
      '#min' => 1,
      '#max' => 50,
    ];

    $form['view_all_link'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View All Link'),
      '#default_value' => $this->configuration['view_all_link'],
      '#description' => $this->t('Optional link to view all events page. Examples: /events, /events?department=63, https://example.com/events'),
    ];

    $form['date_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Date Field Machine Name'),
      '#default_value' => $this->configuration['date_field'],
      '#description' => $this->t('The machine name of the date field to use for filtering (e.g., field_event_date).'),
      '#required' => TRUE,
    ];

    $form['department_filter'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department Filter'),
      '#default_value' => $this->configuration['department_filter'],
      '#description' => $this->t('Optional: Filter events by department (leave empty for all departments).'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $this->configuration['upcoming_view'] = $form_state->getValue('upcoming_view');
    $this->configuration['upcoming_display'] = $form_state->getValue('upcoming_display');
    $this->configuration['past_view'] = $form_state->getValue('past_view');
    $this->configuration['past_display'] = $form_state->getValue('past_display');
    $this->configuration['upcoming_title'] = $form_state->getValue('upcoming_title');
    $this->configuration['past_title'] = $form_state->getValue('past_title');
    $this->configuration['items_to_show'] = $form_state->getValue('items_to_show');
    $this->configuration['view_all_link'] = $form_state->getValue('view_all_link');
    $this->configuration['date_field'] = $form_state->getValue('date_field');
    $this->configuration['department_filter'] = $form_state->getValue('department_filter');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    $current_date = new DrupalDateTime('now');
    
    // Check if there are upcoming events
    $upcoming_events_count = $this->getEventsCount('upcoming', $config['date_field'], $config['department_filter']);
    $has_upcoming = $upcoming_events_count > 0;

    $build = [
      '#theme' => 'dynamic_events_block',
      '#has_upcoming' => $has_upcoming,
      '#upcoming_title' => $config['upcoming_title'],
      '#past_title' => $config['past_title'],
      '#view_all_link' => $config['view_all_link'],
      '#cache' => [
        'max-age' => 3600, // Cache for 1 hour
        'contexts' => ['url.path', 'user.roles'],
        'tags' => ['node_list:events'],
      ],
    ];

    if ($has_upcoming) {
      // Show upcoming events in the main section
      $upcoming_view = Views::getView($config['upcoming_view']);
      if ($upcoming_view && $upcoming_view->access($config['upcoming_display'])) {
        $upcoming_view->setDisplay($config['upcoming_display']);
        $upcoming_view->setItemsPerPage($config['items_to_show']);
        
        // Add date filter for upcoming events
        $this->addDateFilter($upcoming_view, $config['date_field'], 'upcoming');
        
        // Add department filter if specified
        if (!empty($config['department_filter'])) {
          $this->addDepartmentFilter($upcoming_view, $config['department_filter']);
        }
        
        $upcoming_view->execute();
        $build['#upcoming_events'] = $upcoming_view->render();
      }

      // Show past events in the secondary section
      $past_view = Views::getView($config['past_view']);
      if ($past_view && $past_view->access($config['past_display'])) {
        $past_view->setDisplay($config['past_display']);
        $past_view->setItemsPerPage($config['items_to_show']);
        
        // Add date filter for past events
        $this->addDateFilter($past_view, $config['date_field'], 'past');
        
        // Add department filter if specified
        if (!empty($config['department_filter'])) {
          $this->addDepartmentFilter($past_view, $config['department_filter']);
        }
        
        $past_view->execute();
        $build['#past_events'] = $past_view->render();
      }
    } else {
      // No upcoming events, show past events in the main section
      $past_view = Views::getView($config['past_view']);
      if ($past_view && $past_view->access($config['past_display'])) {
        $past_view->setDisplay($config['past_display']);
        $past_view->setItemsPerPage($config['items_to_show']);
        
        // Add date filter for past events
        $this->addDateFilter($past_view, $config['date_field'], 'past');
        
        // Add department filter if specified
        if (!empty($config['department_filter'])) {
          $this->addDepartmentFilter($past_view, $config['department_filter']);
        }
        
        $past_view->execute();
        $build['#upcoming_events'] = $past_view->render();
        $build['#upcoming_title'] = $config['past_title'];
      }
      
      // Don't show the secondary past events section
      $build['#past_events'] = NULL;
    }

    return $build;
  }

  /**
   * Get count of events based on date criteria.
   *
   * @param string $type
   *   Either 'upcoming' or 'past'.
   * @param string $date_field
   *   The machine name of the date field.
   * @param string $department_filter
   *   Optional department filter.
   *
   * @return int
   *   Count of events.
   */
  protected function getEventsCount($type, $date_field, $department_filter = '') {
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->condition('status', 1)
      ->condition('type', 'events')
      ->accessCheck(TRUE);

    $current_date = new DrupalDateTime('now');
    $current_date->setTimezone(new \DateTimeZone('UTC'));
    $current_timestamp = $current_date->format('Y-m-d\TH:i:s');

    if ($type === 'upcoming') {
      // For upcoming events, use the start date of the event
      $query->condition($date_field . '.value', $current_timestamp, '>=');
    } else {
      // For past events, use the end date of the event
      $query->condition($date_field . '.end_value', $current_timestamp, '<');
    }

    // Add department filter if specified
    if (!empty($department_filter)) {
      $query->condition('field_department_name.target_id', $department_filter);
    }

    return $query->count()->execute();
  }

  /**
   * Add date filter to view.
   *
   * @param \Drupal\views\ViewExecutable $view
   *   The view object.
   * @param string $date_field
   *   The machine name of the date field.
   * @param string $type
   *   Either 'upcoming' or 'past'.
   */
  protected function addDateFilter($view, $date_field, $type) {
    $current_date = new DrupalDateTime('now');
    $current_date->setTimezone(new \DateTimeZone('UTC'));
    $current_timestamp = $current_date->format('Y-m-d\TH:i:s');

    $operator = ($type === 'upcoming') ? '>=' : '<';
    $sort_order = ($type === 'upcoming') ? 'ASC' : 'DESC';
    
    // Use appropriate field for date range fields
    $filter_field = ($type === 'upcoming') ? $date_field . '_value' : $date_field . '_end_value';

    // Add filter
    $view->display_handler->overrideOption('filters', [
      $filter_field => [
        'id' => $filter_field,
        'table' => 'node__' . $date_field,
        'field' => $filter_field,
        'relationship' => 'none',
        'group_type' => 'group',
        'admin_label' => '',
        'operator' => $operator,
        'value' => [
          'value' => $current_timestamp,
          'type' => 'date',
        ],
        'exposed' => FALSE,
        'plugin_id' => 'datetime',
      ],
    ] + $view->display_handler->getOption('filters'));

    // Add sort - always use start date for sorting
    $view->display_handler->overrideOption('sorts', [
      $date_field . '_value' => [
        'id' => $date_field . '_value',
        'table' => 'node__' . $date_field,
        'field' => $date_field . '_value',
        'relationship' => 'none',
        'group_type' => 'group',
        'admin_label' => '',
        'order' => $sort_order,
        'exposed' => FALSE,
        'plugin_id' => 'datetime',
      ],
    ] + $view->display_handler->getOption('sorts'));
  }

  /**
   * Add department filter to view.
   *
   * @param \Drupal\views\ViewExecutable $view
   *   The view object.
   * @param string $department
   *   The department to filter by.
   */
  protected function addDepartmentFilter($view, $department) {
    $view->display_handler->overrideOption('filters', [
      'field_department_name' => [
        'id' => 'field_department_name',
        'table' => 'node__field_department_name',
        'field' => 'field_department_name_target_id',
        'relationship' => 'none',
        'group_type' => 'group',
        'admin_label' => '',
        'operator' => '=',
        'value' => [$department => $department],
        'exposed' => FALSE,
        'plugin_id' => 'taxonomy_index_tid',
      ],
    ] + $view->display_handler->getOption('filters'));
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    return Cache::mergeTags(parent::getCacheTags(), ['node_list:events']);
  }

}
