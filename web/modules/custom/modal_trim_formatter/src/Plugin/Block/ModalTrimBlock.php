<?php

namespace Drupal\modal_trim_formatter\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a 'Trimmed Modal Block' block.
 *
 * @Block(
 *   id = "modal_trim_block",
 *   admin_label = @Translation("Modal Trim Block"),
 *   category = @Translation("Custom")
 * )
 */
class ModalTrimBlock extends BlockBase
{

  public function defaultConfiguration()
  {
    return [
      'title' => '',
      'content' => '',
      'trim_enable' => TRUE,
      'trim_length' => 300,
      'display_mode' => 'modal',
      'read_more_block' => '',
      'show_button' => TRUE,
      'modal_custom_id' => '',
      'custom_class' => '',
    ];
  }

  public function blockForm($form, FormStateInterface $form_state)
  {
    // Title and Content fields first
    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#default_value' => $this->configuration['title'],
    ];
    $form['content'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Content'),
      '#format' => 'full_html',
      '#default_value' => $this->configuration['content']['value'] ?? '',
    ];

    // All settings in the details section, at the bottom
    $form['settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Modal Trim Block Settings'),
      '#open' => TRUE,
      '#weight' => 100, // Ensures it's at the bottom
    ];
    $form['settings']['custom_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom Class Name'),
      '#default_value' => $this->configuration['custom_class'],
      '#description' => $this->t('Add a custom class name. This will be rendered before the modal box.'),
    ];
    $form['settings']['trim_enable'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable trim & "Read More"'),
      '#default_value' => $this->configuration['trim_enable'],
    ];
    $form['settings']['trim_length'] = [
      '#type' => 'number',
      '#title' => $this->t('Trim length'),
      '#default_value' => $this->configuration['trim_length'],
      '#states' => [
        'visible' => [
          ':input[name="settings[trim_enable]"]' => ['checked' => TRUE],
        ],
      ],
    ];
    $form['settings']['display_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Display Mode'),
      '#options' => [
        'inline' => $this->t('Inline Expand'),
        'modal' => $this->t('Modal Popup'),
        'block' => $this->t('Block Reference'),
      ],
      '#default_value' => $this->configuration['display_mode'],
      '#states' => [
        'visible' => [
          ':input[name="settings[trim_enable]"]' => ['checked' => TRUE],
        ],
      ],
      '#description' => $this->t('Choose how the trimmed text and "Read More" should appear.'),
    ];
    $form['settings']['show_button'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show button/link to open modal'),
      '#default_value' => $this->configuration['show_button'],
      '#states' => [
        'visible' => [
          [
            [':input[name="settings[display_mode]"]' => ['value' => 'modal']],
            'or',
            [':input[name="settings[display_mode]"]' => ['value' => 'block']],
          ],
        ],
      ],
      '#description' => $this->t('<div class="modal-trigger-info" style="font-size:90%;color:#555;background:#f8f9fa;padding:8px 12px;border-radius:4px;margin-bottom:8px;">'
              . 'To trigger this modal elsewhere, use: '
              . '<code>&lt;button type="button" data-bs-toggle="modal" data-bs-target="#modal-id"&gt;Open Modal&lt;/button&gt;</code>'
              . '</div>'),
    ];
    $form['settings']['modal_custom_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Modal ID (for external trigger)'),
      '#default_value' => $this->configuration['modal_custom_id'],
      '#states' => [
        'visible' => [
          [
            [':input[name="settings[display_mode]"]' => ['value' => 'modal']],
            'or',
            [':input[name="settings[display_mode]"]' => ['value' => 'block']],
          ],
          [':input[name="settings[show_button]"]' => ['checked' => FALSE]],
        ],
      ],
      '#description' => $this->t('Provide a unique modal ID. Use this ID in your external trigger\'s data-bs-target.'),
    ];
    $form['settings']['read_more_block'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Block machine name for Read More (if Block Reference)'),
      '#default_value' => $this->configuration['read_more_block'],
      '#states' => [
        'visible' => [
          ':input[name="settings[display_mode]"]' => ['value' => 'block'],
        ],
      ],
      '#description' => $this->t('Enter the machine name of the block to display in the modal.'),
    ];

    return $form;
  }

  public function blockSubmit($form, FormStateInterface $form_state)
  {
    $settings = $form_state->getValue('settings');
    $this->configuration['custom_class'] = $settings['custom_class'];
    // FIX: Get title/content from root, not settings
    $this->configuration['title'] = $form_state->getValue('title');
    $this->configuration['content'] = $form_state->getValue('content');
    $this->configuration['trim_enable'] = $settings['trim_enable'];
    $this->configuration['trim_length'] = $settings['trim_length'];
    $this->configuration['display_mode'] = $settings['display_mode'];
    $this->configuration['read_more_block'] = $settings['read_more_block'];
    $this->configuration['show_button'] = $settings['show_button'];
    $this->configuration['modal_custom_id'] = $settings['modal_custom_id'];
  }

  public function build()
  {
    $config = $this->configuration;
    $custom_class = $config['custom_class'] ?? '';
    $title = $config['title'];
    $full = $config['content']['value'] ?? '';
    $trim_enable = $config['trim_enable'];
    $trim_length = (int) $config['trim_length'];
    $display_mode = $config['display_mode'] ?? 'modal';
    $read_more_block = $config['read_more_block'] ?? '';
    $show_button = isset($config['show_button']) ? $config['show_button'] : TRUE;
    $modal_custom_id = $config['modal_custom_id'] ?? '';
    $stripped = strip_tags($full);
    $needs_trim = $trim_enable && mb_strlen($stripped) > $trim_length;
    $summary = $needs_trim ? mb_strimwidth($stripped, 0, $trim_length, '…') : $full;

    // Use custom modal ID if provided and button is not shown, else generate one
    $modal_id = (!$show_button && $modal_custom_id) ? $modal_custom_id : 'modal-' . uniqid();

    $output = '';
    if (!empty($custom_class)) {
      $output .= '<div class="' . htmlspecialchars($custom_class) . '">';
    }
    $output .= "<div class='modal-trim-block'>";


    if ($display_mode === 'inline') {
      if ($title) {
        $output .= "<h3>{$title}</h3>";
      }
      $output .= "<div>{$summary}</div>";
      $output .= '<a href="#" class="read-more-inline" data-bs-toggle="modal" data-bs-target="#' . $modal_id . '">Read more</a>';
      $output .= '
          <div class="modal fade" id="' . $modal_id . '" tabindex="-1">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">' . htmlspecialchars($title) . '</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">' . $full . '</div>
              </div>
            </div>
          </div>';
    } elseif ($display_mode === 'modal') {
      if ($show_button) {
        $output .= '<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#' . $modal_id . '">' . htmlspecialchars($title ?: 'Read more') . '</button>';
      }
      $output .= '
          <div class="modal fade" id="' . htmlspecialchars($modal_id) . '" tabindex="-1">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">' . htmlspecialchars($title) . '</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>bbb
                </div>
                <div class="modal-body">' . $full . '</div>
              </div>
            </div>
          </div>';
    } elseif ($display_mode === 'block' && $read_more_block) {
      if ($show_button) {
        $output .= '<button class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#' . $modal_id . '">' . htmlspecialchars($title ?: 'Read more') . '</button>';
      }
      $output .= '
          <div class="modal fade" id="' . htmlspecialchars($modal_id) . '" tabindex="-1">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-titlea">'.$title.'</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">';
                  if (is_numeric($read_more_block)) {
                    $block_content = \Drupal::entityTypeManager()->getStorage('block_content')->load($read_more_block);
                    if ($block_content) {
                      $view_builder = \Drupal::entityTypeManager()->getViewBuilder('block_content');
                      $block_render = $view_builder->view($block_content, 'action_item');
                      $output .= \Drupal::service('renderer')->renderPlain($block_render);
                    } else {
                      $output .= $this->t('Block content not found.');
                    }
                  } else {
                    $block_manager = \Drupal::service('plugin.manager.block');
                    $plugin_block = $block_manager->createInstance($read_more_block, []);
                    if ($plugin_block) {
                      $block_render = $plugin_block->build();
                      $output .= \Drupal::service('renderer')->renderPlain($block_render);
                    } else {
                      $output .= $this->t('Block not found.');
                    }
                  }
            $output .= '</div>';//modal body
          $output .= '</div>';//modal content
        $output .= '</div>';//modal dialog
      $output .= '</div>';//main modal div
    } else {
      $output .= "<div class=\"modal-trim-full\">{$full}</div>";
    }

    $output .= "</div>";
    $output .= "</div>";
    return [
      '#markup' => $output,
      '#allowed_tags' => ['div', 'h3', 'p', 'button', 'strong', 'br', 'em', 'ul', 'li', 'span', 'a', 'code'],
    ];
  }
}
