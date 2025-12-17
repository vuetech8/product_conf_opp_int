<?php

namespace Drupal\avt_conference\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Listens to the dynamic route events.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    // Ensure webform routes use admin theme
    if ($route = $collection->get('entity.webform.collection')) {
      $route->setOption('_admin_route', TRUE);
    }
  }

}
