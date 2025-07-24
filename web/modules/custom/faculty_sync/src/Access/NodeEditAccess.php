<?php

namespace Drupal\faculty_sync\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\node\Entity\Node;

/**
 * Custom access checker for node edit route.
 */
class NodeEditAccess
{
  public static function access(RouteMatchInterface $route_match, AccountInterface $account)
  {
    $node = $route_match->getParameter('node');

    // Only target faculty_profile content type.
    if ($node instanceof Node && $node->bundle() === 'faculty_profile') {
      if (in_array('faculty', $account->getRoles())) {
        return AccessResult::forbidden()->cachePerUser();
      }
      return AccessResult::neutral();
    }

    // Let all other content types use default access.
    return AccessResult::neutral();
  }
}
