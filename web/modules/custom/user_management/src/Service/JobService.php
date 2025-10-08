<?php

namespace Drupal\user_management\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\node\NodeInterface;
use Drupal\webform\Entity\Webform;

/**
 * Service for job-related functionality.
 */
class JobService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Constructs a JobService object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, AccountProxyInterface $current_user) {
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $current_user;
  }

  /**
   * Gets available jobs (news nodes with job-related tags).
   */
  public function getAvailableJobs($limit = NULL) {
    $node_storage = $this->entityTypeManager->getStorage('node');
    
    $query = $node_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'news')
      ->condition('status', 1)
      ->sort('created', 'DESC');

    // Filter by job-related taxonomy terms or tags
    // You might want to add a specific condition here based on your taxonomy setup
    
    if ($limit) {
      $query->range(0, $limit);
    }

    $nids = $query->execute();
    
    if (empty($nids)) {
      return [];
    }

    $nodes = $node_storage->loadMultiple($nids);
    
    $jobs = [];
    foreach ($nodes as $node) {
      // Check if this is a job-related node
      if ($this->isJobNode($node)) {
        // Get basic tags as string
        $basic_tags = '';
        if ($node->hasField('field_basic_tags') && !$node->get('field_basic_tags')->isEmpty()) {
          $tag_entities = $node->get('field_basic_tags')->referencedEntities();
          $tag_names = [];
          foreach ($tag_entities as $tag) {
            $tag_names[] = $tag->getName();
          }
          $basic_tags = implode(', ', $tag_names);
        }

        // Get field values
        $field_page_type = $node->hasField('field_page_type') ? $node->get('field_page_type')->value : '';
        $field_direct_link_url = '';
        $field_file_url = '';
        
        if ($field_page_type == 'direct_link' && $node->hasField('field_direct_link')) {
          $link_field = $node->get('field_direct_link');
          if (!$link_field->isEmpty()) {
            $link_value = $link_field->first()->getValue();
            $uri = $link_value['uri'];
            
            // Handle internal URLs
            if (strpos($uri, 'internal:') === 0) {
              $field_direct_link_url = str_replace('internal:', '', $uri);
            } else {
              $field_direct_link_url = $uri;
            }
          }
        }
        
        if ($field_page_type == 'file' && $node->hasField('field_file')) {
          $file_field = $node->get('field_file');
          if (!$file_field->isEmpty()) {
            $file = $file_field->entity;
            if ($file) {
              $field_file_url = $file->createFileUrl();
            }
          }
        }

        $jobs[] = [
          'id' => $node->id(),
          'title' => $node->getTitle(),
          'url' => $node->toUrl()->toString(),
          'created' => $node->getCreatedTime(),
          'field_date' => $node->hasField('field_date') ? $node->get('field_date')->value : NULL,
          'field_last_date' => $node->hasField('field_last_date') ? $node->get('field_last_date')->value : NULL,
          'field_basic_tags' => $basic_tags,
          'field_page_type' => $field_page_type,
          'field_direct_link_url' => $field_direct_link_url,
          'field_file_url' => $field_file_url,
        ];
      }
    }

    return $jobs;
  }

  /**
   * Gets available webforms for job applications.
   */
  public function getJobWebforms() {
    $webform_storage = $this->entityTypeManager->getStorage('webform');
    
    $query = $webform_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('status', 'open')
      ->condition('id', 'job_application', 'STARTS_WITH');

    $webform_ids = $query->execute();
    
    if (empty($webform_ids)) {
      return [];
    }

    $webforms = $webform_storage->loadMultiple($webform_ids);
    
    $job_webforms = [];
    foreach ($webforms as $webform) {
      $job_webforms[] = [
        'id' => $webform->id(),
        'title' => $webform->label(),
        'description' => '',
        'url' => '/form/' . $webform->id(),
      ];
    }

    return $job_webforms;
  }

  /**
   * Checks if a node is job-related.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node to check.
   *
   * @return bool
   *   TRUE if it's a job node.
   */
  protected function isJobNode(NodeInterface $node) {
    // This is a simple check - you might want to improve this
    // based on your specific taxonomy or field setup
    if ($node->hasField('field_basic_tags')) {
      $tags = $node->get('field_basic_tags')->referencedEntities();
      foreach ($tags as $tag) {
        $tag_name = strtolower($tag->getName());
        if (strpos($tag_name, 'job') !== FALSE || 
            strpos($tag_name, 'position') !== FALSE || 
            strpos($tag_name, 'faculty') !== FALSE ||
            strpos($tag_name, 'career') !== FALSE) {
          return TRUE;
        }
      }
    }
    
    // Also check the title
    $title = strtolower($node->getTitle());
    if (strpos($title, 'job') !== FALSE || 
        strpos($title, 'position') !== FALSE || 
        strpos($title, 'faculty') !== FALSE ||
        strpos($title, 'career') !== FALSE ||
        strpos($title, 'opportunity') !== FALSE) {
      return TRUE;
    }
    
    return FALSE;
  }

  /**
   * Gets job details by node ID.
   */
  public function getJobDetails($node_id) {
    $node = $this->entityTypeManager->getStorage('node')->load($node_id);
    
    if (!$node || $node->bundle() !== 'news' || !$this->isJobNode($node)) {
      return NULL;
    }

    return [
      'id' => $node->id(),
      'title' => $node->getTitle(),
      'body' => $node->hasField('field_body') ? $node->get('field_body')->processed : '',
      'date' => $node->hasField('field_date') ? $node->get('field_date')->value : NULL,
      'last_date' => $node->hasField('field_last_date') ? $node->get('field_last_date')->value : NULL,
      'tags' => $node->hasField('field_basic_tags') ? $node->get('field_basic_tags')->referencedEntities() : [],
      'direct_link' => $node->hasField('field_direct_link') ? $node->get('field_direct_link')->uri : NULL,
      'file' => $node->hasField('field_file') ? $node->get('field_file')->entity : NULL,
    ];
  }
}