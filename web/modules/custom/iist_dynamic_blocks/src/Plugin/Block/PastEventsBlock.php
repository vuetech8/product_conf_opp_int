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
 * Provides a past events block.
 *
 * @Block(
 *   id = "past_events_block",
 *   admin_label = @Translation("Past Events Block"),
 *   category = @Translation("IIST Custom"),
 * )
 */
class PastEventsBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new PastEventsBlock instance.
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
      'view_name' => 'events',
      'display_id' => 'block_1',
      'department_id' => '',
      'title' => 'Past Events',
      'items_to_show' => 5,
      'view_all_url' => '',
      'date_field' => 'field_date',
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

    $form['view_configuration']['view_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View Name'),
      '#default_value' => $config['view_name'],
      '#required' => TRUE,
      '#description' => $this->t('The machine name of the view to use.'),
    ];

    $form['view_configuration']['display_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Display ID'),
      '#default_value' => $config['display_id'],
      '#required' => TRUE,
      '#description' => $this->t('The display ID of the view to use.'),
    ];

    $form['view_configuration']['date_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Date Field'),
      '#default_value' => $config['date_field'],
      '#required' => TRUE,
      '#description' => $this->t('The machine name of the date field to filter by.'),
    ];

    $form['filtering'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Filtering Options'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['filtering']['department_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Department Filter'),
      '#options' => ['' => $this->t('- All Departments -')] + $this->getDepartmentOptions(),
      '#default_value' => $config['department_id'],
      '#description' => $this->t('Filter events by department. Leave empty to show all departments.'),
    ];

    $form['display_options'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Display Options'),
      '#collapsible' => TRUE,
      '#collapsed' => FALSE,
    ];

    $form['display_options']['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Block Title'),
      '#default_value' => $config['title'],
      '#description' => $this->t('The title to display for past events.'),
    ];

    $form['display_options']['items_to_show'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Items to Show'),
      '#default_value' => $config['items_to_show'],
      '#min' => 1,
      '#max' => 50,
      '#description' => $this->t('The number of past events to display.'),
    ];

    $form['display_options']['view_all_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('View All URL'),
      '#default_value' => $config['view_all_url'],
      '#description' => $this->t('Optional URL for "View All" link. Examples: /events?timing=2, /events?department=63&timing=2, https://example.com/past-events'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $this->configuration['view_name'] = $form_state->getValue(['view_configuration', 'view_name']);
    $this->configuration['display_id'] = $form_state->getValue(['view_configuration', 'display_id']);
    $this->configuration['date_field'] = $form_state->getValue(['view_configuration', 'date_field']);
    $this->configuration['department_id'] = $form_state->getValue(['filtering', 'department_id']);
    $this->configuration['title'] = $form_state->getValue(['display_options', 'title']);
    $this->configuration['items_to_show'] = $form_state->getValue(['display_options', 'items_to_show']);
    $this->configuration['view_all_url'] = $form_state->getValue(['display_options', 'view_all_url']);
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    
    // Always check if there are upcoming events - hide this block if there are none
    // This prevents duplicate past events when the Upcoming Events Block shows recent events
    $upcoming_count = $this->getEventsCount('upcoming', $config['date_field'], $config['department_id']);
    if ($upcoming_count == 0) {
      // Return empty render array - hide because Upcoming Events Block shows recent events
      return [
        '#markup' => '',
        '#cache' => [
          'max-age' => 3600,
          'contexts' => ['url.path', 'user.roles'],
          'tags' => ['node_list:events'],
        ],
      ];
    }

    $build = [
      '#theme' => 'past_events_block',
      '#title' => $config['title'],
      '#view_all_url' => $config['view_all_url'],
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
      
      // Add date filter for past events
      $this->addDateFilter($view, $config['date_field']);
      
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
      // Date range fields use _value for start date
      $query->condition($date_field . '.value', $current_timestamp, '>=');
    } else {
      // For past events, use the end date if available, otherwise start date
      // Date range fields use _end_value for end date, _value for start date
      $query->condition($date_field . '.end_value', $current_timestamp, '<');
    }

    if (!empty($department_id)) {
      $query->condition('field_department_name.target_id', $department_id);
    }

    return $query->count()->execute();
  }

  /**
   * Add date filter to view for past events.
   */
  protected function addDateFilter($view, $date_field) {
    $current_date = new DrupalDateTime('now');
    $current_date->setTimezone(new \DateTimeZone('UTC'));
    $current_timestamp = $current_date->format('Y-m-d\TH:i:s');

    // Get existing filters and clean up any date filters for this field
    $filters = $view->display_handler->getOption('filters') ?: [];
    
    // Remove any existing date filters for this field to avoid conflicts
    foreach ($filters as $key => $filter) {
      if (strpos($key, $date_field) !== FALSE) {
        unset($filters[$key]);
      }
    }

    // Add date filter for past events using end_value for date ranges
    $filters[$date_field . '_end_value'] = [
      'id' => $date_field . '_end_value',
      'table' => 'node__' . $date_field,
      'field' => $date_field . '_end_value',
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => '',
      'operator' => '<',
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

    // Get existing sorts and clean up any date sorts for this field
    $sorts = $view->display_handler->getOption('sorts') ?: [];
    
    // Remove any existing date sorts for this field
    foreach ($sorts as $key => $sort) {
      if (strpos($key, $date_field) !== FALSE) {
        unset($sorts[$key]);
      }
    }
    
    // Add sort to show most recent past events first using start date
    $sorts[$date_field . '_value'] = [
      'id' => $date_field . '_value',
      'table' => 'node__' . $date_field,
      'field' => $date_field . '_value',
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => '',
      'order' => 'DESC',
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
