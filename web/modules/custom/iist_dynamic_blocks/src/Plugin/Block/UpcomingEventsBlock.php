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
 * Provides an upcoming events block.
 *
 * @Block(
 *   id = "upcoming_events_block",
 *   admin_label = @Translation("Upcoming Events Block"),
 *   category = @Translation("IIST Custom"),
 * )
 */
class UpcomingEventsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new UpcomingEventsBlock instance.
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
      'view_name' => 'department_event_right_side_event',
      'display_id' => 'block_1',
      'department_id' => '',
      'upcoming_title' => 'Upcoming Events',
      'no_events_title' => 'Recent Events',
      'items_to_show' => 5,
      'upcoming_view_all_url' => '',
      'past_view_all_url' => '',
      'date_field' => 'field_event_date',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);

    // Get department options
    $departments = $this->getDepartmentOptions();

    $form['view_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View Name'),
      '#default_value' => $this->configuration['view_name'],
      '#description' => $this->t('Machine name of the view (e.g., department_event_right_side_event)'),
      '#required' => TRUE,
    ];

    $form['display_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Display ID'),
      '#default_value' => $this->configuration['display_id'],
      '#description' => $this->t('View display ID (e.g., block_1)'),
      '#required' => TRUE,
    ];

    $form['department_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Department'),
      '#default_value' => $this->configuration['department_id'],
      '#description' => $this->t('Select department to filter events. Leave empty for all departments.'),
      '#options' => ['' => $this->t('- All Departments -')] + $departments,
    ];

    $form['upcoming_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Upcoming Events Title'),
      '#default_value' => $this->configuration['upcoming_title'],
      '#description' => $this->t('Title when upcoming events are available'),
      '#required' => TRUE,
    ];

    $form['no_events_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('No Upcoming Events Title'),
      '#default_value' => $this->configuration['no_events_title'],
      '#description' => $this->t('Title when no upcoming events (will show recent past events)'),
      '#required' => TRUE,
    ];

    $form['items_to_show'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Items to Show'),
      '#default_value' => $this->configuration['items_to_show'],
      '#description' => $this->t('Maximum number of events to display'),
      '#min' => 1,
      '#max' => 50,
      '#required' => TRUE,
    ];

    $form['upcoming_view_all_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View All Upcoming Events URL'),
      '#default_value' => $this->configuration['upcoming_view_all_url'],
      '#description' => $this->t('Link to view all upcoming events. Examples: /events, /events?department=63&timing=1, https://example.com/events'),
    ];

    $form['past_view_all_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View All Past Events URL'),
      '#default_value' => $this->configuration['past_view_all_url'],
      '#description' => $this->t('Link to view all past events (when showing recent events). Examples: /events?timing=2, /events?department=63&timing=2'),
    ];

    $form['date_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Date Field Machine Name'),
      '#default_value' => $this->configuration['date_field'],
      '#description' => $this->t('Date field machine name (default: field_event_date)'),
      '#required' => TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $this->configuration['view_name'] = $form_state->getValue('view_name');
    $this->configuration['display_id'] = $form_state->getValue('display_id');
    $this->configuration['department_id'] = $form_state->getValue('department_id');
    $this->configuration['upcoming_title'] = $form_state->getValue('upcoming_title');
    $this->configuration['no_events_title'] = $form_state->getValue('no_events_title');
    $this->configuration['items_to_show'] = $form_state->getValue('items_to_show');
    $this->configuration['upcoming_view_all_url'] = $form_state->getValue('upcoming_view_all_url');
    $this->configuration['past_view_all_url'] = $form_state->getValue('past_view_all_url');
    $this->configuration['date_field'] = $form_state->getValue('date_field');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    
    // Check if there are upcoming events
    $upcoming_count = $this->getEventsCount('upcoming', $config['date_field'], $config['department_id']);
    $has_upcoming = $upcoming_count > 0;
    
    // Determine what to show and title
    $show_upcoming = $has_upcoming;
    $title = $has_upcoming ? $config['upcoming_title'] : $config['no_events_title'];
    $view_all_url = $has_upcoming ? $config['upcoming_view_all_url'] : $config['past_view_all_url'];
    $event_type = $has_upcoming ? 'upcoming' : 'past';

    $build = [
      '#theme' => 'upcoming_events_block',
      '#title' => $title,
      '#view_all_url' => $view_all_url,
      '#has_upcoming' => $has_upcoming,
      '#cache' => [
        'max-age' => 3600, // Cache for 1 hour
        'contexts' => ['url.path', 'user.roles'],
        'tags' => ['node_list:events'],
      ],
    ];

    // Load and render the view
    $view = Views::getView($config['view_name']);
    if ($view && $view->access($config['display_id'])) {
      $view->setDisplay($config['display_id']);
      $view->setItemsPerPage($config['items_to_show']);
      
      // Add date filter
      $this->addDateFilter($view, $config['date_field'], $event_type);
      
      // Add department filter if specified
      if (!empty($config['department_id'])) {
        $this->addDepartmentFilter($view, $config['department_id']);
      }
      
      $view->execute();
      $build['#events'] = $view->render();
    }

    return $build;
  }

  /**
   * Get count of events based on criteria.
   */
  protected function getEventsCount($type, $date_field, $department_id = '') {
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

    if (!empty($department_id)) {
      $query->condition('field_department_name.target_id', $department_id);
    }

    return $query->count()->execute();
  }

  /**
   * Add date filter to view.
   */
  protected function addDateFilter($view, $date_field, $type) {
    $current_date = new DrupalDateTime('now');
    $current_date->setTimezone(new \DateTimeZone('UTC'));
    $current_timestamp = $current_date->format('Y-m-d\TH:i:s');

    $operator = ($type === 'upcoming') ? '>=' : '<';
    $sort_order = ($type === 'upcoming') ? 'ASC' : 'DESC';
    
    // Use appropriate field for date range fields
    $filter_field = ($type === 'upcoming') ? $date_field . '_value' : $date_field . '_end_value';

    // Get existing filters and add our date filter
    $filters = $view->display_handler->getOption('filters') ?: [];
    
    // Remove any existing date filters for this field to avoid conflicts
    foreach ($filters as $key => $filter) {
      if (strpos($key, $date_field) !== FALSE) {
        unset($filters[$key]);
      }
    }
    
    // Add our date filter
    $filters[$filter_field] = [
      'id' => $filter_field,
      'table' => 'node__' . $date_field,
      'field' => $filter_field,
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => '',
      'operator' => $operator,
      'value' => [
        'min' => '',
        'max' => '',
        'value' => $current_timestamp,
        'type' => 'date',
      ],
      'exposed' => FALSE,
      'plugin_id' => 'datetime',
    ];
    $view->display_handler->overrideOption('filters', $filters);

    // Get existing sorts and add our sort
    $sorts = $view->display_handler->getOption('sorts') ?: [];
    
    // Remove any existing date sorts for this field
    foreach ($sorts as $key => $sort) {
      if (strpos($key, $date_field) !== FALSE) {
        unset($sorts[$key]);
      }
    }
    
    // Add our sort - always use start date for sorting
    $sorts[$date_field . '_value'] = [
      'id' => $date_field . '_value',
      'table' => 'node__' . $date_field,
      'field' => $date_field . '_value',
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => '',
      'order' => $sort_order,
      'exposed' => FALSE,
      'plugin_id' => 'datetime',
    ];
    $view->display_handler->overrideOption('sorts', $sorts);
  }

  /**
   * Add department filter to view.
   */
  protected function addDepartmentFilter($view, $department_id) {
    $filters = $view->display_handler->getOption('filters') ?: [];
    
    // Remove any existing department filters to avoid conflicts
    foreach ($filters as $key => $filter) {
      if (strpos($key, 'field_department_name') !== FALSE) {
        unset($filters[$key]);
      }
    }
    
    $filters['field_department_name_target_id'] = [
      'id' => 'field_department_name_target_id',
      'table' => 'node__field_department_name',
      'field' => 'field_department_name_target_id',
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => '',
      'operator' => '=',
      'value' => [
        'min' => '',
        'max' => '',
        'value' => $department_id,
      ],
      'exposed' => FALSE,
      'plugin_id' => 'numeric',
    ];
    $view->display_handler->overrideOption('filters', $filters);
  }

  /**
   * Get department options for the form.
   */
  protected function getDepartmentOptions() {
    $options = [];
    
    // Get department nodes
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->condition('type', 'department')
      ->condition('status', 1)
      ->accessCheck(TRUE)
      ->sort('title', 'ASC');
    
    $nids = $query->execute();
    
    if (!empty($nids)) {
      $departments = $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
      foreach ($departments as $dept) {
        $options[$dept->id()] = $dept->label();
      }
    }
    
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    return Cache::mergeTags(parent::getCacheTags(), ['node_list:events', 'node_list:department']);
  }

}
