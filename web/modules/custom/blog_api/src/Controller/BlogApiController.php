<?php

declare(strict_types=1);

namespace Drupal\blog_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Drupal\node\Entity\Node;

/**
 * Controller for Blog API.
 * note: maybe needs improv later
 */
final class BlogApiController extends ControllerBase {

  /**
   * Returns a JSON response with blogs.
   */
  public function list(Request $request): JsonResponse {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'blog')
      ->condition('status', 1);

    if ($request->query->get('start') && $request->query->get('end')) {
      $query->condition('created', [
        $request->query->get('start'),
        $request->query->get('end')
      ], 'BETWEEN');
    }

    if ($author = $request->query->get('author')) {
      $query->condition('uid', $author);
    }

    if ($tag = $request->query->get('tag')) {
      $query->condition('field_tags.target_id', $tag);
    }

    $nids = $query->execute();
    $nodes = Node::loadMultiple($nids);

    $items = [];
    foreach ($nodes as $node) {
      $tags = [];
      if ($node->hasField('field_tags')) {
        foreach ($node->get('field_tags')->referencedEntities() as $term) {
          $tags[] = $term->label();
        }
      }

      $items[] = [
        'title' => $node->label(),
        'body' => text_summary($node->body->value, NULL, 200),
        'published_date' => $node->getCreatedTime(),
        'author' => $node->getOwner()->getDisplayName(),
        'tags' => $tags,
      ];
    }

    return new JsonResponse(['items' => $items]);
  }
}
