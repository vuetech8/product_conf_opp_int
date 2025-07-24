<?php

namespace Drupal\iist_dynamic_blocks\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;

/**
 * Provides a 'Read More/Less Block' block.
 *
 * @Block(
 *   id = "read_more_block",
 *   admin_label = @Translation("Read More/Less Block"),
 *   category = @Translation("IIST Dynamic Blocks")
 * )
 */
class ReadMoreBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'title' => '',
      'content_pages' => [],
      'trim_length' => 300,
      'action_type' => 'read_more_less', // 'read_more_less' or 'open_node'
      'read_more_text' => 'Read more',
      'read_less_text' => 'Read less',
      'custom_class' => '',
      'show_title' => TRUE,
      'animation_enabled' => TRUE,
      'open_in_new_tab' => FALSE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $config = $this->configuration;

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Block Title'),
      '#default_value' => $config['title'],
      '#description' => $this->t('Leave empty to hide the title.'),
    ];

    $form['show_title'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Title'),
      '#default_value' => $config['show_title'],
    ];

    // Content Pages Section
    $form['content_section'] = [
      '#type' => 'details',
      '#title' => $this->t('Content Pages'),
      '#open' => TRUE,
    ];

    // Allow up to 5 content pages
    $content_pages = $config['content_pages'] ?? [];
    for ($i = 0; $i < 5; $i++) {
      $form['content_section']['content_page_' . $i] = [
        '#type' => 'details',
        '#title' => $this->t('Content Page @num', ['@num' => $i + 1]),
        '#open' => $i === 0 || !empty($content_pages[$i]['content']['value']),
      ];

      $form['content_section']['content_page_' . $i]['page_title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Page Title'),
        '#default_value' => $content_pages[$i]['page_title'] ?? '',
        '#description' => $this->t('Optional title for this content section.'),
      ];

      $form['content_section']['content_page_' . $i]['content'] = [
        '#type' => 'text_format',
        '#title' => $this->t('Content'),
        '#format' => 'full_html',
        '#default_value' => $content_pages[$i]['content']['value'] ?? '',
        '#description' => $this->t('Enter the content for this page.'),
      ];

      // Target node for linking
      $form['content_section']['content_page_' . $i]['target_node'] = [
        '#type' => 'entity_autocomplete',
        '#title' => $this->t('Target Page (for "Open Page" action)'),
        '#target_type' => 'node',
        '#default_value' => !empty($content_pages[$i]['target_node']) ? \Drupal\node\Entity\Node::load($content_pages[$i]['target_node']) : NULL,
        '#description' => $this->t('Select the page to link to when action is "Open Page".'),
      ];

      $form['content_section']['content_page_' . $i]['weight'] = [
        '#type' => 'number',
        '#title' => $this->t('Weight'),
        '#default_value' => $content_pages[$i]['weight'] ?? $i,
        '#description' => $this->t('Order of this content (lower numbers appear first).'),
      ];
    }

    // Settings Section
    $form['settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Settings'),
      '#open' => TRUE,
    ];

    $form['settings']['trim_length'] = [
      '#type' => 'number',
      '#title' => $this->t('Characters to show initially'),
      '#default_value' => $config['trim_length'],
      '#min' => 50,
      '#max' => 2000,
      '#description' => $this->t('Number of characters to show before the action link appears.'),
    ];

    $form['settings']['action_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Action Type'),
      '#default_value' => $config['action_type'] ?? 'read_more_less',
      '#options' => [
        'read_more_less' => $this->t('Read More/Less (Expand/Collapse content)'),
        'open_node' => $this->t('Open Page (Link to target pages)'),
      ],
      '#description' => $this->t('Choose what happens when user clicks the action link.'),
    ];

    $form['settings']['read_more_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Action Link Text'),
      '#default_value' => $config['read_more_text'],
      '#description' => $this->t('Text for the action link (e.g., "Read more", "View details", "Learn more").'),
    ];

    $form['settings']['read_less_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Collapse Link Text'),
      '#default_value' => $config['read_less_text'],
      '#description' => $this->t('Text for the collapse link (only used for Read More/Less action).'),
    ];

    $form['settings']['open_in_new_tab'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open links in new tab'),
      '#default_value' => $config['open_in_new_tab'] ?? FALSE,
      '#description' => $this->t('When action is "Open Page", open the links in a new tab/window.'),
    ];

    $form['settings']['animation_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable smooth animation'),
      '#default_value' => $config['animation_enabled'],
      '#description' => $this->t('Add smooth sliding animation for Read More/Less action.'),
    ];

    $form['settings']['custom_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom CSS Class'),
      '#default_value' => $config['custom_class'],
      '#description' => $this->t('Add custom CSS classes to the block wrapper.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['title'] = $form_state->getValue('title');
    $this->configuration['show_title'] = $form_state->getValue('show_title');
    
    // Collect content pages
    $content_pages = [];
    for ($i = 0; $i < 5; $i++) {
      $page_data = $form_state->getValue(['content_section', 'content_page_' . $i]);
      if (!empty($page_data['content']['value'])) {
        $content_page = [
          'page_title' => $page_data['page_title'],
          'content' => $page_data['content'],
          'weight' => $page_data['weight'] ?? $i,
        ];
        
        // Add target node if specified
        if (!empty($page_data['target_node'])) {
          $content_page['target_node'] = $page_data['target_node'];
        }
        
        $content_pages[] = $content_page;
      }
    }
    
    // Sort by weight
    usort($content_pages, function($a, $b) {
      return $a['weight'] <=> $b['weight'];
    });
    
    $this->configuration['content_pages'] = $content_pages;
    
    // Settings
    $settings = $form_state->getValue('settings');
    $this->configuration['trim_length'] = $settings['trim_length'];
    $this->configuration['action_type'] = $settings['action_type'];
    $this->configuration['read_more_text'] = $settings['read_more_text'];
    $this->configuration['read_less_text'] = $settings['read_less_text'];
    $this->configuration['open_in_new_tab'] = $settings['open_in_new_tab'];
    $this->configuration['animation_enabled'] = $settings['animation_enabled'];
    $this->configuration['custom_class'] = $settings['custom_class'];
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $config = $this->configuration;
    $content_pages = $config['content_pages'] ?? [];
    $action_type = $config['action_type'] ?? 'read_more_less';
    
    if (empty($content_pages)) {
      return [
        '#markup' => '<div class="alert alert-info">No content pages configured.</div>',
      ];
    }

    $custom_class = $config['custom_class'];
    $block_id = 'read-more-block-' . uniqid();

    if ($action_type === 'open_node') {
      return $this->buildOpenNodeMode($config, $content_pages, $block_id, $custom_class);
    } else {
      return $this->buildReadMoreLessMode($config, $content_pages, $block_id, $custom_class);
    }
  }

  /**
   * Build the block for Read More/Less mode.
   */
  private function buildReadMoreLessMode($config, $content_pages, $block_id, $custom_class) {
    $trim_length = (int) $config['trim_length'];
    $read_more_text = $config['read_more_text'];
    $read_less_text = $config['read_less_text'];
    $animation_enabled = $config['animation_enabled'];

    // Combine all content
    $full_content = '';
    foreach ($content_pages as $page) {
      if (!empty($page['page_title'])) {
        $full_content .= '<h3>' . htmlspecialchars($page['page_title']) . '</h3>';
      }
      $full_content .= $page['content']['value'];
    }

    // Create trimmed version
    $stripped_content = strip_tags($full_content);
    $needs_trim = mb_strlen($stripped_content) > $trim_length;
    
    if ($needs_trim) {
      // Smart HTML-aware trimming
      $trimmed_content = $this->smartTrimHtml($full_content, $trim_length);
      // Convert to inline format
      $trimmed_content = $this->convertToInlineContent($trimmed_content);
    } else {
      $trimmed_content = $full_content;
    }

    // Convert full content to inline format as well
    $full_content_inline = $this->convertToInlineContent($full_content);

    return [
      '#theme' => 'read_more_block',
      '#block_id' => $block_id,
      '#title' => $config['title'],
      '#show_title' => $config['show_title'],
      '#trimmed_content' => $trimmed_content,
      '#full_content' => $full_content_inline,
      '#needs_trim' => $needs_trim,
      '#read_more_text' => $read_more_text,
      '#read_less_text' => $read_less_text,
      '#custom_class' => $custom_class,
      '#animation_enabled' => $animation_enabled,
      '#mode' => 'read_more_less',
      '#attached' => [
        'library' => ['iist_dynamic_blocks/read_more'],
      ],
    ];
  }

  /**
   * Build the block for Node Page mode.
   */
  private function buildOpenNodeMode($config, $content_pages, $block_id, $custom_class) {
    $trim_length = (int) $config['trim_length'];
    $link_text = $config['read_more_text'] ?? 'Read more';
    $open_in_new_tab = $config['open_in_new_tab'] ?? FALSE;

    $items = [];
    foreach ($content_pages as $page) {
      $content = '';
      if (!empty($page['page_title'])) {
        $content .= '<h3>' . htmlspecialchars($page['page_title']) . '</h3>';
      }
      $content .= $page['content']['value'];

      // Create trimmed version
      $stripped_content = strip_tags($content);
      $needs_trim = mb_strlen($stripped_content) > $trim_length;
      
      if ($needs_trim) {
        $trimmed_content = mb_strimwidth($content, 0, $trim_length, '...');
      } else {
        $trimmed_content = $content;
      }

      $item = [
        'content' => $trimmed_content,
        'link_text' => $link_text,
        'open_in_new_tab' => $open_in_new_tab,
        'has_link' => FALSE,
        'url' => NULL,
      ];

      // Add link if target node is specified
      if (!empty($page['target_node'])) {
        try {
          $node = Node::load($page['target_node']);
          if ($node && $node->access('view')) {
            $item['has_link'] = TRUE;
            $item['url'] = Url::fromRoute('entity.node.canonical', ['node' => $node->id()])->toString();
          }
        } catch (\Exception $e) {
          // Log error or handle gracefully
          \Drupal::logger('iist_dynamic_blocks')->error('Error loading node @nid: @message', [
            '@nid' => $page['target_node'],
            '@message' => $e->getMessage(),
          ]);
        }
      }

      $items[] = $item;
    }

    return [
      '#theme' => 'read_more_block_node_page',
      '#block_id' => $block_id,
      '#title' => $config['title'],
      '#show_title' => $config['show_title'],
      '#items' => $items,
      '#custom_class' => $custom_class,
      '#mode' => 'open_node',
    ];
  }

  /**
   * Smart HTML-aware trimming that preserves the structure for inline links.
   * 
   * @param string $content
   *   The HTML content to trim.
   * @param int $length
   *   The character length to trim to.
   * 
   * @return string
   *   The trimmed content.
   */
  protected function smartTrimHtml($content, $length) {
    // Strip tags for counting
    $stripped = strip_tags($content);
    
    if (mb_strlen($stripped) <= $length) {
      return $content;
    }
    
    // Simple trim first
    $trimmed = mb_strimwidth($content, 0, $length, '');
    
    // Try to end at a word boundary
    $last_space = mb_strrpos($trimmed, ' ');
    if ($last_space !== false && $last_space > $length * 0.8) {
      $trimmed = mb_substr($trimmed, 0, $last_space);
    }
    
    // Check if we're inside an HTML tag and adjust
    $open_tags = [];
    $tag_pattern = '/<\/?([a-zA-Z][a-zA-Z0-9]*)[^>]*>/';
    
    if (preg_match_all($tag_pattern, $trimmed, $matches, PREG_OFFSET_CAPTURE)) {
      foreach ($matches[0] as $i => $match) {
        $full_tag = $match[0];
        $tag_name = strtolower($matches[1][$i][0]);
        
        if (substr($full_tag, 1, 1) === '/') {
          // Closing tag
          $key = array_search($tag_name, array_reverse($open_tags, true));
          if ($key !== false) {
            unset($open_tags[count($open_tags) - 1 - $key]);
          }
        } elseif (substr($full_tag, -2) !== '/>') {
          // Opening tag (not self-closing)
          $open_tags[] = $tag_name;
        }
      }
    }
    
    // Close any open tags
    foreach (array_reverse($open_tags) as $tag) {
      $trimmed .= "</$tag>";
    }
    
    return $trimmed;
  }

  /**
   * Convert content to inline-friendly format by removing paragraph tags.
   *
   * @param string $content
   *   The HTML content to convert.
   *
   * @return string
   *   The content with paragraph tags removed and converted to inline format.
   */
  protected function convertToInlineContent($content) {
    // Remove opening and closing paragraph tags
    $content = preg_replace('/<p[^>]*>/', '', $content);
    $content = str_replace('</p>', ' ', $content);
    
    // Replace multiple spaces with single space
    $content = preg_replace('/\s+/', ' ', $content);
    
    // Trim whitespace
    $content = trim($content);
    
    return $content;
  }

}
