<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

/**
 * Controller for the Internship Webforms Manager.
 */
class InternshipWebformsController extends ControllerBase {

  /**
   * Webforms management page.
   *
   * @return array
   *   Render array for the webforms manager.
   */
  public function webforms() {
    $build = [];
    
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['webforms-header']],
    ];
    
    $build['header']['title'] = [
      '#markup' => '<h1>📝 Webform Generator</h1>',
    ];
    
    $build['header']['description'] = [
      '#markup' => '<p class="lead">Manage webforms for internship applications and evaluations.</p>',
    ];

    // Check if webform module is installed
    $webform_enabled = \Drupal::moduleHandler()->moduleExists('webform');
    
    if (!$webform_enabled) {
      $build['warning'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['alert', 'alert-warning']],
        '#markup' => '
          <h4>⚠️ Webform Module Required</h4>
          <p>The Webform module is not currently installed. To use this feature, you need to:</p>
          <ol>
            <li>Install the Webform module: <code>lando composer require drupal/webform</code></li>
            <li>Enable the module: <code>lando drush en webform</code></li>
            <li>Clear cache: <code>lando drush cr</code></li>
          </ol>
        ',
      ];
    } else {
      // Existing webforms
      $build['existing'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['existing-webforms', 'row']],
      ];

      $build['existing']['title'] = [
        '#markup' => '<h2>📋 Internship Webforms</h2>',
        '#weight' => -1,
      ];

      $webforms = $this->getInternshipWebforms();
      
      foreach ($webforms as $webform_id => $webform_info) {
        $build['existing'][$webform_id] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['col-md-6', 'mb-3']],
        ];

        $status_class = $webform_info['exists'] ? 'border-success' : 'border-warning';
        $status_icon = $webform_info['exists'] ? '✅' : '⏳';

        $build['existing'][$webform_id]['card'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['card', $status_class]],
        ];

        $build['existing'][$webform_id]['card']['body'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['card-body']],
        ];

        $build['existing'][$webform_id]['card']['body']['header'] = [
          '#markup' => sprintf('<h5 class="card-title">%s %s %s</h5>', 
            $webform_info['icon'], $webform_info['label'], $status_icon
          ),
        ];

        $build['existing'][$webform_id]['card']['body']['description'] = [
          '#markup' => sprintf('<p class="card-text">%s</p>', $webform_info['description']),
        ];

        if ($webform_info['exists']) {
          $build['existing'][$webform_id]['card']['body']['actions'] = [
            '#markup' => 
              Link::createFromRoute('Edit', 'entity.webform.edit_form', ['webform' => $webform_id], 
                ['attributes' => ['class' => ['btn', 'btn-sm', 'btn-outline-primary', 'me-2']]])->toString() .
              Link::createFromRoute('Results', 'entity.webform.results_submissions', ['webform' => $webform_id], 
                ['attributes' => ['class' => ['btn', 'btn-sm', 'btn-outline-info', 'me-2']]])->toString() .
              Link::createFromRoute('View', 'entity.webform.canonical', ['webform' => $webform_id], 
                ['attributes' => ['class' => ['btn', 'btn-sm', 'btn-outline-secondary']]])->toString(),
          ];
        } else {
          $build['existing'][$webform_id]['card']['body']['actions'] = [
            '#markup' => '<button class="btn btn-sm btn-outline-warning" disabled>Not Created</button>',
          ];
        }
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

    if ($webform_enabled) {
      $build['actions']['buttons'] = [
        '#markup' => 
          Link::createFromRoute('📋 All Webforms', 'entity.webform.collection', [], 
            ['attributes' => ['class' => ['btn', 'btn-primary', 'me-2']]])->toString() .
          Link::createFromRoute('➕ Add Webform', 'entity.webform.add_form', [], 
            ['attributes' => ['class' => ['btn', 'btn-success', 'me-2']]])->toString() .
          Link::createFromRoute('📊 Results Overview', 'webform.results_submissions', [], 
            ['attributes' => ['class' => ['btn', 'btn-info']]])->toString(),
      ];

      // Templates section
      $build['templates'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['templates', 'mt-4']],
      ];

      $build['templates']['title'] = [
        '#markup' => '<h3>📋 Webform Templates</h3>',
      ];

      $build['templates']['list'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['alert', 'alert-info']],
        '#markup' => '
          <h5>🎯 Recommended Templates</h5>
          <ul>
            <li><strong>Internship Application Form:</strong> Student application with personal details, academic info, and preferences</li>
            <li><strong>Supervisor Evaluation:</strong> Faculty evaluation form for student performance</li>
            <li><strong>Student Feedback:</strong> End-of-internship feedback from students</li>
            <li><strong>Reference Verification:</strong> Automated reference checking system</li>
          </ul>
        ',
      ];
    } else {
      $build['actions']['install'] = [
        '#markup' => '<div class="alert alert-info">Install Webform module to access webform management features.</div>',
      ];
    }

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
        .webforms-header { margin-bottom: 2rem; }
        .card { transition: transform 0.2s; margin-bottom: 1rem; }
        .card:hover { transform: translateY(-2px); }
        .border-success { border-left: 4px solid #28a745 !important; }
        .border-warning { border-left: 4px solid #ffc107 !important; }
        .templates { background: #f8f9fa; padding: 1.5rem; border-radius: 0.5rem; }
        '
      ],
      'webforms-styles'
    ];

    return $build;
  }

  /**
   * Get internship-related webforms.
   */
  private function getInternshipWebforms() {
    $webforms = [
      'internship_application' => [
        'label' => 'Internship Application',
        'description' => 'Main application form for students',
        'icon' => '📝',
        'exists' => FALSE,
      ],
      'supervisor_evaluation' => [
        'label' => 'Supervisor Evaluation',
        'description' => 'Faculty evaluation of student performance',
        'icon' => '⭐',
        'exists' => FALSE,
      ],
      'student_feedback' => [
        'label' => 'Student Feedback',
        'description' => 'End-of-internship student feedback',
        'icon' => '💬',
        'exists' => FALSE,
      ],
      'reference_verification' => [
        'label' => 'Reference Verification',
        'description' => 'Automated reference checking',
        'icon' => '✅',
        'exists' => FALSE,
      ],
    ];

    // Check which webforms actually exist (only if webform module is enabled)
    if (\Drupal::moduleHandler()->moduleExists('webform')) {
      $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
      $existing_webforms = $webform_storage->loadMultiple();
      
      foreach ($webforms as $webform_id => &$webform_info) {
        $webform_info['exists'] = isset($existing_webforms[$webform_id]);
      }
    }

    return $webforms;
  }

}