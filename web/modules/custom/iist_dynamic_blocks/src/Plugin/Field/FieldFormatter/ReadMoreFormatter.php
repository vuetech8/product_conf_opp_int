<?php

namespace Drupal\iist_dynamic_blocks\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;

/**
 * Plugin implementation of the 'read_more_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "read_more_formatter",
 *   label = @Translation("Read More/Less Formatter"),
 *   field_types = {
 *     "text",
 *     "text_long",
 *     "text_with_summary"
 *   }
 * )
 */
class ReadMoreFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'trim_length' => 200,
      'action_type' => 'read_more_less', // 'read_more_less' or 'open_node'
      'read_more_text' => 'Read more',
      'read_less_text' => 'Read less',
      'target_node' => NULL,
      'open_in_new_tab' => FALSE,
      'animation_enabled' => TRUE,
      'show_word_count' => FALSE,
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $elements = parent::settingsForm($form, $form_state);

    $elements['trim_length'] = [
      '#type' => 'number',
      '#title' => $this->t('Trim length'),
      '#default_value' => $this->getSetting('trim_length'),
      '#min' => 50,
      '#max' => 2000,
      '#description' => $this->t('Number of characters to show initially before the action link appears.'),
    ];

    $elements['action_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Action Type'),
      '#default_value' => $this->getSetting('action_type'),
      '#options' => [
        'read_more_less' => $this->t('Read More/Less (Expand/Collapse content)'),
        'open_node' => $this->t('Open Page (Link to target page)'),
      ],
      '#description' => $this->t('Choose what happens when user clicks the action link.'),
    ];

    $elements['read_more_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Action link text'),
      '#default_value' => $this->getSetting('read_more_text'),
      '#description' => $this->t('Text for the action link (e.g., "Read more", "View details", "Learn more").'),
    ];

    $elements['read_less_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Collapse link text'),
      '#default_value' => $this->getSetting('read_less_text'),
      '#description' => $this->t('Text for the collapse link (only used for Read More/Less action).'),
    ];

    $elements['target_node'] = [
      '#type' => 'entity_autocomplete',
      '#title' => $this->t('Target Page (for "Open Page" action)'),
      '#target_type' => 'node',
      '#default_value' => !empty($this->getSetting('target_node')) ? Node::load($this->getSetting('target_node')) : NULL,
      '#description' => $this->t('Select the page to link to when action is "Open Page". Leave empty to link to the current entity.'),
    ];

    $elements['open_in_new_tab'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open links in new tab'),
      '#default_value' => $this->getSetting('open_in_new_tab'),
      '#description' => $this->t('When action is "Open Page", open the links in a new tab/window.'),
    ];

    $elements['animation_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable smooth animation'),
      '#default_value' => $this->getSetting('animation_enabled'),
      '#description' => $this->t('Add smooth sliding animation for Read More/Less action.'),
    ];

    $elements['show_word_count'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show word count'),
      '#default_value' => $this->getSetting('show_word_count'),
      '#description' => $this->t('Display word count information after the text.'),
    ];

    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $summary[] = $this->t('Trim length: @length characters', ['@length' => $this->getSetting('trim_length')]);
    
    $action_type = $this->getSetting('action_type');
    if ($action_type === 'open_node') {
      $summary[] = $this->t('Action: Open Page');
      $target_node = $this->getSetting('target_node');
      if ($target_node) {
        $node = Node::load($target_node);
        if ($node) {
          $summary[] = $this->t('Target: @title', ['@title' => $node->getTitle()]);
        }
      } else {
        $summary[] = $this->t('Target: Current entity');
      }
      if ($this->getSetting('open_in_new_tab')) {
        $summary[] = $this->t('Opens in new tab');
      }
    } else {
      $summary[] = $this->t('Action: Read More/Less');
      $summary[] = $this->t('Read less text: "@text"', ['@text' => $this->getSetting('read_less_text')]);
      if ($this->getSetting('animation_enabled')) {
        $summary[] = $this->t('Animation: Enabled');
      }
    }
    
    $summary[] = $this->t('Action text: "@text"', ['@text' => $this->getSetting('read_more_text')]);
    
    if ($this->getSetting('show_word_count')) {
      $summary[] = $this->t('Word count: Shown');
    }

    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $settings = $this->getSettings();
    $action_type = $settings['action_type'] ?? 'read_more_less';

    foreach ($items as $delta => $item) {
      $value = $item->value;
      
      if (empty($value)) {
        continue;
      }

      // Process the text
      $processed_text = $item->processed ?? $value;
      $stripped_text = strip_tags($processed_text);
      $trim_length = (int) $settings['trim_length'];
      $text_length = mb_strlen($stripped_text);
      $needs_trim = $text_length > $trim_length;
      
      if ($needs_trim) {
        $trimmed_content = $this->smartTrimHtml($processed_text, $trim_length);
        // Convert to inline format
        $trimmed_content = $this->convertToInlineContent($trimmed_content);
      } else {
        $trimmed_content = $processed_text;
      }

      // Convert full content to inline format as well
      $full_content_inline = $this->convertToInlineContent($processed_text);

      $block_id = 'read-more-formatter-' . $delta . '-' . uniqid();

      // Word count calculation
      $word_count = '';
      if ($settings['show_word_count']) {
        $words = str_word_count($stripped_text);
        $word_count = $this->formatPlural($words, '1 word', '@count words');
      }

      if ($action_type === 'open_node') {
        // Open node mode
        $target_url = NULL;
        $has_link = FALSE;
        
        // Get target node
        $target_node_id = $settings['target_node'];
        if ($target_node_id) {
          // Use specified target node
          try {
            $target_node = Node::load($target_node_id);
            if ($target_node && $target_node->access('view')) {
              $target_url = Url::fromRoute('entity.node.canonical', ['node' => $target_node->id()])->toString();
              $has_link = TRUE;
            }
          } catch (\Exception $e) {
            \Drupal::logger('iist_dynamic_blocks')->error('Error loading target node @nid: @message', [
              '@nid' => $target_node_id,
              '@message' => $e->getMessage(),
            ]);
          }
        } else {
          // Use current entity if available
          $entity = $items->getEntity();
          if ($entity && $entity->hasLinkTemplate('canonical')) {
            $target_url = $entity->toUrl('canonical')->toString();
            $has_link = TRUE;
          }
        }

        $elements[$delta] = [
          '#theme' => 'read_more_formatter_node_page',
          '#block_id' => $block_id,
          '#trimmed_content' => $trimmed_content,
          '#link_text' => $settings['read_more_text'],
          '#open_in_new_tab' => $settings['open_in_new_tab'],
          '#has_link' => $has_link,
          '#url' => $target_url,
          '#word_count' => $word_count,
          '#show_word_count' => $settings['show_word_count'],
          '#action_type' => 'open_node',
        ];
      } else {
        // Read more/less mode
        $elements[$delta] = [
          '#theme' => 'read_more_formatter',
          '#block_id' => $block_id,
          '#trimmed_content' => $trimmed_content,
          '#full_content' => $full_content_inline,
          '#needs_trim' => $needs_trim,
          '#read_more_text' => $settings['read_more_text'],
          '#read_less_text' => $settings['read_less_text'],
          '#animation_enabled' => $settings['animation_enabled'],
          '#word_count' => $word_count,
          '#show_word_count' => $settings['show_word_count'],
          '#action_type' => 'read_more_less',
          '#attached' => [
            'library' => ['iist_dynamic_blocks/read_more'],
          ],
        ];
      }
    }

    return $elements;
  }

  /**
   * Smart HTML-aware trimming that preserves HTML structure.
   *
   * @param string $content
   *   The HTML content to trim.
   * @param int $length
   *   The maximum length of characters to keep.
   *
   * @return string
   *   The trimmed HTML content with proper tag closure.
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
