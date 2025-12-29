<?php

namespace Drupal\avt_conference\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Url;

/**
 * Provides a 'Conference Dynamic Menu' Block.
 *
 * @Block(
 *   id = "conference_dynamic_menu_block",
 *   admin_label = @Translation("Conference Dynamic Menu"),
 *   category = @Translation("Conference"),
 * )
 */
class ConferenceDynamicMenuBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The current route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new ConferenceDynamicMenuBlock instance.
   *
   * @param array $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The current route match.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, RouteMatchInterface $route_match, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->routeMatch = $route_match;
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
      $container->get('current_route_match'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    // Get current node
    $node = $this->routeMatch->getParameter('node');
    
    if (!$node instanceof NodeInterface) {
      return [];
    }

    // Get the conference based on the current node type
    $conference = $this->getConferenceFromNode($node);
    
    if (!$conference) {
      return [];
    }

    // Get all conference pages for this conference
    $conference_pages = $this->getConferencePages($conference->id());
    
    if (empty($conference_pages)) {
      return [];
    }

    // Build hierarchical menu structure
    $menu_tree = $this->buildMenuTree($conference_pages, $conference);
    
    if (empty($menu_tree)) {
      return [];
    }

    // Get current page ID for active state
    $current_page_id = $node->id();

    return [
      '#theme' => 'conference_dynamic_menu',
      '#menu_items' => $menu_tree,
      '#conference' => $conference,
      '#current_page_id' => $current_page_id,
      '#attached' => [
        'library' => ['avt_conference/conference-menu'],
      ],
      '#cache' => [
        'tags' => $this->getCacheTags(),
        'contexts' => ['url.path', 'url.query_args'],
      ],
    ];
  }

  /**
   * Get the conference from the current node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The current node.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The conference node, or NULL if not found.
   */
  protected function getConferenceFromNode(NodeInterface $node) {
    // If we're on a conference page
    if ($node->bundle() === 'conference') {
      return $node;
    }

    // If we're on a conference_page, get the referenced conference
    if ($node->bundle() === 'conference_page') {
      if ($node->hasField('field_conference') && !$node->get('field_conference')->isEmpty()) {
        return $node->get('field_conference')->entity;
      }
    }

    // If we're on a conference_speaker page
    if ($node->bundle() === 'conference_speaker') {
      if ($node->hasField('field_speaker_conference') && !$node->get('field_speaker_conference')->isEmpty()) {
        return $node->get('field_speaker_conference')->entity;
      }
      if ($node->hasField('field_conference') && !$node->get('field_conference')->isEmpty()) {
        return $node->get('field_conference')->entity;
      }
    }

    // If we're on a conference_committee page
    if ($node->bundle() === 'conference_committee') {
      if ($node->hasField('field_committee_conference') && !$node->get('field_committee_conference')->isEmpty()) {
        return $node->get('field_committee_conference')->entity;
      }
      if ($node->hasField('field_conference') && !$node->get('field_conference')->isEmpty()) {
        return $node->get('field_conference')->entity;
      }
    }

    return NULL;
  }

  /**
   * Get all conference pages for a given conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Array of conference page nodes.
   */
  protected function getConferencePages($conference_id) {
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'conference_page')
      ->condition('status', 1)
      ->condition('field_conference', $conference_id)
      ->sort('title', 'ASC');

    $nids = $query->execute();

    if (empty($nids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
  }

  /**
   * Build a hierarchical menu tree from conference pages.
   *
   * @param \Drupal\node\NodeInterface[] $pages
   *   Array of conference page nodes.
   * @param \Drupal\node\NodeInterface $conference
   *   The parent conference node.
   *
   * @return array
   *   Hierarchical menu structure.
   */
  protected function buildMenuTree(array $pages, NodeInterface $conference) {
    $menu_items = [];
    $children_map = [];

    // First, add the conference itself as the first menu item (Home)
    $menu_items['conference_' . $conference->id()] = [
      'id' => $conference->id(),
      'title' => 'Home',
      'url' => $conference->toUrl()->toString(),
      'is_conference' => TRUE,
      'weight' => -100,
      'children' => [],
    ];

    // Organize pages into parent-child relationships
    foreach ($pages as $page) {
      $page_id = $page->id();
      $parent_id = NULL;

      // Check if this page has a parent
      if ($page->hasField('field_parent_page') && !$page->get('field_parent_page')->isEmpty()) {
        $parent_id = $page->get('field_parent_page')->target_id;
      }

      // Get weight/order if available
      $weight = 0;
      if ($page->hasField('field_weight') && !$page->get('field_weight')->isEmpty()) {
        $weight = $page->get('field_weight')->value;
      }

      $menu_item = [
        'id' => $page_id,
        'title' => $page->getTitle(),
        'url' => $page->toUrl()->toString(),
        'is_conference' => FALSE,
        'weight' => $weight,
        'children' => [],
        'parent_id' => $parent_id,
      ];

      if ($parent_id) {
        // Store as child
        if (!isset($children_map[$parent_id])) {
          $children_map[$parent_id] = [];
        }
        $children_map[$parent_id][] = $menu_item;
      } else {
        // Top-level item
        $menu_items[$page_id] = $menu_item;
      }
    }

    // Now attach children to their parents
    foreach ($menu_items as $id => &$item) {
      if (isset($children_map[$item['id']])) {
        $item['children'] = $children_map[$item['id']];
        // Sort children by weight
        usort($item['children'], function($a, $b) {
          return $a['weight'] <=> $b['weight'];
        });
      }
    }

    // Handle nested children (children of children)
    foreach ($children_map as $parent_id => $children) {
      foreach ($children as &$child) {
        if (isset($children_map[$child['id']])) {
          $child['children'] = $children_map[$child['id']];
          usort($child['children'], function($a, $b) {
            return $a['weight'] <=> $b['weight'];
          });
        }
      }
    }

    // Re-process to ensure all nested children are attached
    $this->attachNestedChildren($menu_items, $children_map);

    // Sort top-level items by weight
    uasort($menu_items, function($a, $b) {
      return $a['weight'] <=> $b['weight'];
    });

    return array_values($menu_items);
  }

  /**
   * Recursively attach nested children to menu items.
   *
   * @param array &$items
   *   The menu items array.
   * @param array $children_map
   *   Map of parent IDs to their children.
   */
  protected function attachNestedChildren(array &$items, array $children_map) {
    foreach ($items as &$item) {
      if (!empty($item['children'])) {
        foreach ($item['children'] as &$child) {
          if (isset($children_map[$child['id']])) {
            $child['children'] = $children_map[$child['id']];
            usort($child['children'], function($a, $b) {
              return $a['weight'] <=> $b['weight'];
            });
            // Recursively process deeper levels
            $this->attachNestedChildren($child['children'], $children_map);
          }
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags() {
    // Cache tags to invalidate when conference pages change
    return Cache::mergeTags(parent::getCacheTags(), [
      'node_list:conference_page',
      'node_list:conference',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    return Cache::mergeContexts(parent::getCacheContexts(), ['url.path', 'url.query_args']);
  }

}
