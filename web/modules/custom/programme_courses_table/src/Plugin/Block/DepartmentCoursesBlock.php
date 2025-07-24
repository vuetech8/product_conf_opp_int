<?php

namespace Drupal\programme_courses_table\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\Entity\Node;
use Drupal\programme_courses_table\Helper\DepartmentCourseHelper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block for displaying department-wise courses.
 *
 * @Block(
 *   id = "department_courses_block",
 *   admin_label = @Translation("Department Courses Table"),
 * )
 */
class DepartmentCoursesBlock extends BlockBase implements BlockPluginInterface, ContainerFactoryPluginInterface {

  protected $routeMatch;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, RouteMatchInterface $route_match) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->routeMatch = $route_match;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_route_match')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'department_nid' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);

    $form['department_nid'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Department'),
      '#target_type' => 'node',
      '#selection_settings' => [
        'target_bundles' => ['department'],
      ],
      '#default_value' => $this->configuration['department_nid'] ? Node::load($this->configuration['department_nid']) : NULL,
      '#required' => TRUE,
      '#description' => $this->t('Select the Department node to display courses for.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    parent::blockSubmit($form, $form_state);
    $this->configuration['department_nid'] = $form_state->getValue('department_nid');
  }

  public function build() {
    $department_nid = $this->configuration['department_nid'];
    if ($department_nid && ($department = Node::load($department_nid)) && $department->bundle() === 'department') {
      $build = DepartmentCourseHelper::getDepartmentWiseCourses($department->id(), 'accordion'); // or 'tabs'
      $build['#attached']['library'][] = 'iist_bootstrap/global-styling';
      return $build;
    }
    return [
      '#markup' => $this->t('No department selected or invalid department.'),
    ];
  }
}