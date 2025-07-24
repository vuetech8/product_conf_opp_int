<?php

namespace Drupal\programme_courses_table\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\programme_courses_table\Helper\ProgrammeCourseHelper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block for displaying semester-wise courses of a programme.
 *
 * @Block(
 *   id = "programme_courses_block",
 *   admin_label = @Translation("Programme Courses Table"),
 * )
 */
class ProgrammeCoursesBlock extends BlockBase implements BlockPluginInterface, ContainerFactoryPluginInterface {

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

  public function build() {
    $node = $this->routeMatch->getParameter('node');
    if ($node && $node->getType() === 'academic_programme') {
      $build = ProgrammeCourseHelper::getSemesterWiseCourses($node->id(),'tabs');//tabs or accordion
      $build['#attached']['library'][] = 'iist_bootstrap/global-styling';
      return $build;
    }
    return [
      '#markup' => $this->t('No programme found or invalid page.'),
    ];
  }
}
