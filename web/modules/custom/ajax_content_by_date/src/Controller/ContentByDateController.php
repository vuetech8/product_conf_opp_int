<?php

namespace Drupal\ajax_content_by_date\Controller;

use Drupal\Core\Render\Renderer;
use Drupal\node\Entity\Node;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class ContentByDateController
{

  /**
   * Returns content by date or title.
   */
  public function getContentByDate($type, Request $request)
  {
    $date = $request->query->get('date');
    $title_slug = $request->query->get('title');
    $nids = $request->query->get('nids');
    $nid = $request->query->get('nid');

    if (!$type || (!$date && !$title_slug && !$nids && !$nid)) {
      return new JsonResponse(['error' => 'Missing parameters.'], 400);
    }

    $query = \Drupal::entityTypeManager()->getStorage('node')->getQuery();
    $query->condition('type', $type)
      ->condition('status', 1)
      ->accessCheck(TRUE);
    //->range(0, 10);

    // if ($date) {
    //   $safeDate = date('Y-m-d', strtotime($date));
    //   $query->condition('field_event_date.value', $safeDate, '<=');
    //   $query->condition('field_event_date.end_value', $safeDate, '>=');
    // }
    if ($date) {
      $safeDate = date('Y-m-d', strtotime($date));
      $start_of_day = $safeDate . 'T00:00:00';
      $end_of_day = $safeDate . 'T23:59:59';

      $query->condition('field_event_date.value', $end_of_day, '<=');
      $query->condition('field_event_date.value', $start_of_day, '>=');
    }

    if ($title_slug) {
      $query->condition('title', str_replace('-', ' ', $title_slug), 'CONTAINS');
    }
    // Filter by nid(s) if provided
    if ($nids) {
      $query->condition('nid', explode(',', $nids), 'IN');
    } elseif ($nid) {
      $query->condition('nid', $nid);
    }

    $nids = $query->execute();
    if (empty($nids)) {
      return new JsonResponse([]);
    }

    $nodes = Node::loadMultiple($nids);
    $data = [];

    foreach ($nodes as $node) {
      $view_builder = \Drupal::entityTypeManager()->getViewBuilder('node');
      $render_array = $view_builder->view($node, 'full');
      $rendered = \Drupal::service('renderer')->renderPlain($render_array);

      $data[] = [
        'nid' => $node->id(),
        'title' => $node->label(),
        'start' => date('d M Y - H:i', strtotime($node->get('field_event_date')->value)),
        'end' => date('d M Y - H:i', strtotime($node->get('field_event_date')->end_value)),
        'body' => $node->hasField('body') ? $node->get('body')->value : '',
        'url' => $node->toUrl()->toString(),
        'rendered' => $rendered,
      ];
    }

    return new JsonResponse($data);
  }
}
