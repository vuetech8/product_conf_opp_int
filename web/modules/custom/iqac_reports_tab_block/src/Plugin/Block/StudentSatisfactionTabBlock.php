<?php

namespace Drupal\iqac_reports_tab_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides an 'IQAC Student Satisfaction Survey Tab Block'.
 *
 * @Block(
 *   id = "iqac_student_satisfaction_tab_block",
 *   admin_label = @Translation("IQAC Student Satisfaction Survey Tab Block")
 * )
 */
class StudentSatisfactionTabBlock extends BlockBase implements ContainerFactoryPluginInterface {

  protected $entityTypeManager;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entityTypeManager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entityTypeManager;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  public function build() {
    $vocabulary = 'iqac_s_student_satisfaction_surv';
    $terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadTree($vocabulary, 0, NULL, TRUE);

    $term_data = [];

    foreach ($terms as $term) {
      if ($term->parent->target_id == 0) {
        $children = $this->getChildTermsWithNodes($term->id(), $vocabulary);
        
        // If no children, get nodes for the parent term itself
        $parent_nodes = [];
        if (empty($children)) {
          $parent_nodes = $this->entityTypeManager->getStorage('node')->loadByProperties([
            'type' => 'iqac_s_student_satisfaction_surv',
            'field_basic_tags' => $term->id(),
            'status' => 1,
          ]);
          // Sort nodes by sorting field in descending order
          uasort($parent_nodes, function ($a, $b) {
            try {
              $a_sort = $a->get('field_sorting')->value ?? 0;
              $b_sort = $b->get('field_sorting')->value ?? 0;
              return $b_sort <=> $a_sort;
            } catch (\Exception $e) {
              return 0; // If field doesn't exist, treat as equal
            }
          });
        }
        
        $term_data[] = [
          'term' => $term,
          'children' => $children,
          'nodes' => $parent_nodes,
          'has_children' => !empty($children),
          'weight' => $term->get('weight')->value ?? 0,
        ];
      }
    }

    // Sort term data by taxonomy weight
    usort($term_data, function ($a, $b) {
      return $a['weight'] <=> $b['weight'];
    });

    return [
      '#theme' => 'iqac_student_satisfaction_tab',
      '#terms' => $term_data,
      '#attached' => [
        'library' => [
          'core/drupal.dialog',
          'iqac_reports_tab_block/iqac_student_satisfaction_tab'
        ]
      ],
      '#cache' => ['tags' => ['node_list', 'taxonomy_term_list']],
    ];
  }

  private function getChildTermsWithNodes($parent_tid, $vocabulary) {
    $child_terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadTree($vocabulary, $parent_tid, 1, TRUE);

    $results = [];

    foreach ($child_terms as $term) {
      $nodes = $this->entityTypeManager->getStorage('node')->loadByProperties([
        'type' => 'iqac_s_student_satisfaction_surv',
        'field_basic_tags' => $term->id(),
        'status' => 1,
      ]);
      
      // Sort nodes by sorting field in descending order
      uasort($nodes, function ($a, $b) {
        try {
          $a_sort = $a->get('field_sorting')->value ?? 0;
          $b_sort = $b->get('field_sorting')->value ?? 0;
          return $b_sort <=> $a_sort; // Descending order
        } catch (\Exception $e) {
          return 0; // If field doesn't exist, treat as equal
        }
      });

      $results[] = [
        'term' => $term,
        'nodes' => $nodes,
        'weight' => $term->get('weight')->value ?? 0,
      ];
    }

    // Sort child terms by weight
    usort($results, function ($a, $b) {
      return $a['weight'] <=> $b['weight'];
    });

    return $results;
  }
}
