<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for the Internship Content Types Manager.
 */
class InternshipContentTypesController extends ControllerBase {

  /**
   * Content types management page.
   *
   * @return array
   *   Render array for the content types manager.
   */
  public function contentTypes() {
    $build = [];
    
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['content-types-header']],
    ];
    
    $build['header']['title'] = [
      '#markup' => '<h1>🏗️ Content Type Manager</h1>',
    ];
    
    $build['header']['description'] = [
      '#markup' => '<p class="lead">Manage and configure content types for the internship system.</p>',
    ];

    // Existing content types
    $build['existing'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['existing-content-types', 'row']],
    ];

    $build['existing']['title'] = [
      '#markup' => '<h2>📋 Existing Content Types</h2>',
      '#weight' => -1,
    ];

    $content_types = $this->getInternshipContentTypes();
    
    foreach ($content_types as $type_id => $type_info) {
      $build['existing'][$type_id] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['col-md-6', 'mb-3']],
      ];

      $status_class = $type_info['exists'] ? 'border-success' : 'border-danger';
      $status_icon = $type_info['exists'] ? '✅' : '❌';

      $build['existing'][$type_id]['card'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card', $status_class]],
      ];

      $build['existing'][$type_id]['card']['body'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['card-body']],
      ];

      $build['existing'][$type_id]['card']['body']['header'] = [
        '#markup' => sprintf('<h5 class="card-title">%s %s %s</h5>', 
          $type_info['icon'], $type_info['label'], $status_icon
        ),
      ];

      $build['existing'][$type_id]['card']['body']['description'] = [
        '#markup' => sprintf('<p class="card-text">%s</p>', $type_info['description']),
      ];

      if ($type_info['exists']) {
        $build['existing'][$type_id]['card']['body']['actions'] = [
          '#markup' => 
            Link::createFromRoute('Edit', 'entity.node_type.edit_form', ['node_type' => $type_id], 
              ['attributes' => ['class' => ['btn', 'btn-sm', 'btn-outline-primary', 'me-2']]])->toString() .
            Link::createFromRoute('Manage Fields', 'entity.node.field_ui_fields', ['node_type' => $type_id], 
              ['attributes' => ['class' => ['btn', 'btn-sm', 'btn-outline-secondary', 'me-2']]])->toString() .
            Link::createFromRoute('Manage Display', 'entity.entity_view_display.node.default', ['node_type' => $type_id], 
              ['attributes' => ['class' => ['btn', 'btn-sm', 'btn-outline-info']]])->toString(),
        ];
      } else {
        $build['existing'][$type_id]['card']['body']['actions'] = [
          '#markup' => '<button class="btn btn-sm btn-outline-warning" disabled>Not Created</button>',
        ];
      }
    }

    // Quick actions
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['quick-actions', 'mt-4']],
    ];

    $build['actions']['title'] = [
      '#markup' => '<h3>⚡ Quick Actions</h3>',
    ];

    $build['actions']['buttons'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['btn-group', 'mb-3']],
    ];

    $build['actions']['buttons']['content'] = [
      '#markup' => 
        Link::createFromRoute('📝 All Content Types', 'entity.node_type.collection', [], 
          ['attributes' => ['class' => ['btn', 'btn-primary']]])->toString() .
        Link::createFromRoute('➕ Add Content Type', 'node.type_add', [], 
          ['attributes' => ['class' => ['btn', 'btn-success', 'ms-2']]])->toString() .
        Link::createFromRoute('🔧 Field Settings', 'entity.field_config.collection', [], 
          ['attributes' => ['class' => ['btn', 'btn-info', 'ms-2']]])->toString(),
    ];

    // Recommended setup
    $build['recommendations'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['recommendations', 'mt-4', 'alert', 'alert-info']],
    ];

    $build['recommendations']['content'] = [
      '#markup' => '
        <h4>💡 Recommended Setup</h4>
        <ul>
          <li><strong>Internship Application:</strong> Main content type for student applications</li>
          <li><strong>Job Opening:</strong> Faculty-posted internship opportunities</li>
          <li><strong>Supervisor Review:</strong> Faculty evaluation forms</li>
          <li><strong>Student Profile:</strong> Extended student information</li>
        </ul>
        <p><small>These content types work together to create a complete internship management system.</small></p>
      ',
    ];

    // Navigation
    $build['navigation'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['navigation', 'mt-4']],
    ];

    $build['navigation']['buttons'] = [
      '#markup' => 
        Link::createFromRoute('🏠 Back to Dashboard', 'avt_internship.admin_dashboard', [], 
          ['attributes' => ['class' => ['btn', 'btn-outline-secondary', 'me-2']]])->toString() .
        Link::createFromRoute('📚 User Guide', 'avt_internship.user_guide', [], 
          ['attributes' => ['class' => ['btn', 'btn-outline-info']]])->toString(),
    ];

    // Add CSS
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'style',
        '#value' => '
        .content-types-header { margin-bottom: 2rem; }
        .card { transition: transform 0.2s; margin-bottom: 1rem; }
        .card:hover { transform: translateY(-2px); }
        .border-success { border-left: 4px solid #28a745 !important; }
        .border-danger { border-left: 4px solid #dc3545 !important; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .recommendations { background: #e3f2fd; border-color: #2196f3; }
        '
      ],
      'content-types-styles'
    ];

    return $build;
  }

  /**
   * Get internship-related content types.
   */
  private function getInternshipContentTypes() {
    $types = [
      'internship_application' => [
        'label' => 'Internship Application',
        'description' => 'Student applications for internship positions',
        'icon' => '📝',
        'exists' => FALSE,
      ],
      'job_opening' => [
        'label' => 'Job Opening',
        'description' => 'Faculty-posted internship opportunities',
        'icon' => '💼',
        'exists' => FALSE,
      ],
      'supervisor_review' => [
        'label' => 'Supervisor Review',
        'description' => 'Faculty evaluation and recommendation forms',
        'icon' => '⭐',
        'exists' => FALSE,
      ],
      'student_profile' => [
        'label' => 'Student Profile',
        'description' => 'Extended student information and portfolios',
        'icon' => '👤',
        'exists' => FALSE,
      ],
    ];

    // Check which content types actually exist
    $node_types = \Drupal::entityTypeManager()->getStorage('node_type')->loadMultiple();
    foreach ($types as $type_id => &$type_info) {
      $type_info['exists'] = isset($node_types[$type_id]);
    }

    return $types;
  }

}