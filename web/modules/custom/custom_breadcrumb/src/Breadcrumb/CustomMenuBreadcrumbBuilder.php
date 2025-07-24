<?php

namespace Drupal\custom_breadcrumb\Breadcrumb;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Link;
use Drupal\Core\Menu\MenuActiveTrailInterface;
use Drupal\Core\Menu\MenuLinkManagerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

class CustomMenuBreadcrumbBuilder implements BreadcrumbBuilderInterface {

  protected MenuActiveTrailInterface $activeTrail;
  protected MenuLinkManagerInterface $menuLinkManager;
  protected ConfigFactoryInterface $configFactory;

  public function __construct(MenuActiveTrailInterface $active_trail, MenuLinkManagerInterface $menu_link_manager, ConfigFactoryInterface $config_factory) {
    $this->activeTrail = $active_trail;
    $this->menuLinkManager = $menu_link_manager;
    $this->configFactory = $config_factory;
  }

  public function applies(RouteMatchInterface $route_match) {
    return TRUE;
  }

  public function build(RouteMatchInterface $route_match) {
    $config = $this->configFactory->get('custom_breadcrumb.settings');
    $menu_list_raw = $config->get('menu_names') ?: 'main';
    $menu_names = array_map('trim', explode(',', $menu_list_raw));
    $max_depth = (int) $config->get('max_depth') ?: 10;
    $include_home = (bool) $config->get('include_home');

    $breadcrumb = new Breadcrumb();

    if ($include_home) {
      $breadcrumb->addLink(Link::createFromRoute('Home', '<front>'));
    }

    $activeTrailIds = [];
    $matched_menu = '';

    // Try to find menu match.
    foreach ($menu_names as $menu_name) {
      $trail = $this->activeTrail->getActiveTrailIds($menu_name);
      if (count($trail) > 1) {
        $activeTrailIds = $trail;
        $matched_menu = $menu_name;
        break;
      }
    }

    // If menu match found → build from menu.
    if (!empty($activeTrailIds)) {
      $activeTrailIds = array_reverse($activeTrailIds);
      $depth_count = 0;

      foreach ($activeTrailIds as $menu_link_id) {
        if ($depth_count >= $max_depth) {
          break;
        }

        try {
          $instance = $this->menuLinkManager->createInstance($menu_link_id);
          $definition = $instance->getPluginDefinition();

          if ($definition['route_name'] == '<front>') {
            continue;
          }

          if ($definition['route_name'] == '<nolink>') {
            $breadcrumb->addLink(Link::createFromRoute($definition['title'], '<none>'));
            $depth_count++;
            continue;
          }

          $breadcrumb->addLink(Link::fromTextAndUrl($definition['title'], $instance->getUrlObject()));
          $depth_count++;
        }
        catch (\Exception $e) {
          continue;
        }
      }

      return $breadcrumb;
    }

    // Fallback — handle node pages if no menu trail.
    $parameters = $route_match->getParameters();

    if ($parameters->has('node')) {
      $node = $parameters->get('node');
      if ($node instanceof NodeInterface) {

        // === Customize fallback section here ===
        // Example: which section to show per content type.

        // Load bundle_section_map from config.
        $bundle_section_map_raw = $this->configFactory->get('custom_breadcrumb.settings')->get('bundle_section_map') ?: '';
        $bundle_section_map = [];

        // Parse each line.
        $lines = explode("\n", $bundle_section_map_raw);

        foreach ($lines as $line) {
          $line = trim($line);
          if (empty($line) || strpos($line, '|') === FALSE) {
            continue;
          }

          list($bundle, $section_title, $section_path) = array_map('trim', explode('|', $line, 3));
          if ($bundle && $section_title && $section_path) {
            $bundle_section_map[$bundle] = [
              'section_title' => $section_title,
              'section_path' => $section_path,
            ];
          }
        }


        $bundle = $node->bundle();

        if (isset($bundle_section_map[$bundle])) {
          $section = $bundle_section_map[$bundle];

          // Add Section link.
          $breadcrumb->addLink(Link::fromTextAndUrl($section['section_title'], Url::fromUri('internal:' . $section['section_path'])));
        }

        // Add Node title as last breadcrumb — plain text.
        $breadcrumb->addLink(Link::createFromRoute($node->getTitle(), '<none>'));
      }
    }

    return $breadcrumb;
  }

}
