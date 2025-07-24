<?php

namespace Drupal\faculty_sync\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\Core\Routing\RoutingEvents;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class RouteSubscriber extends RouteSubscriberBase {

  protected function alterRoutes(RouteCollection $collection) {
    foreach ($collection->all() as $route_name => $route) {
      // Apply only to faculty_profile edit form route
      if (
        $route->getDefault('_entity_form') === 'node.faculty_profile.edit'
      ) {
        $route->setRequirement('_custom_access', '\Drupal\faculty_sync\Access\NodeEditAccess::access');
      }
    }
  }
}
