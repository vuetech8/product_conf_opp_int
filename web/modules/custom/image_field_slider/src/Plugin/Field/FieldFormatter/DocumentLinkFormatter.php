<?php

namespace Drupal\image_field_slider\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;

/**
 * Plugin implementation of the 'document_link_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "document_link_formatter",
 *   label = @Translation("Document Link (Media File, Any Field)"),
 *   field_types = {
 *     "entity_reference"
 *   },
 *   target_type = "media"
 * )
 */
class DocumentLinkFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'link_text' => '',
      'css_class' => '',
      'target' => '_blank',
      'show_full_path' => FALSE,
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $elements['link_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link text'),
      '#description' => $this->t('Leave empty to use the file name. You can use [filename] as a token for the file name.'),
      '#default_value' => $this->getSetting('link_text'),
    ];
    $elements['css_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CSS class'),
      '#description' => $this->t('Add a CSS class to the link.'),
      '#default_value' => $this->getSetting('css_class'),
    ];
    $elements['target'] = [
      '#type' => 'select',
      '#title' => $this->t('Link target'),
      '#options' => [
        '_blank' => $this->t('New tab (_blank)'),
        '_self' => $this->t('Same tab (_self)'),
        '_parent' => $this->t('Parent frame (_parent)'),
        '_top' => $this->t('Top frame (_top)'),
      ],
      '#default_value' => $this->getSetting('target'),
    ];
    $elements['show_full_path'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show full file path as link text'),
      '#default_value' => $this->getSetting('show_full_path'),
    ];
    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $summary[] = $this->t('Link text: @text', ['@text' => $this->getSetting('link_text') ?: $this->t('File name')]);
    $summary[] = $this->t('CSS class: @class', ['@class' => $this->getSetting('css_class') ?: $this->t('None')]);
    $summary[] = $this->t('Target: @target', ['@target' => $this->getSetting('target')]);
    $summary[] = $this->getSetting('show_full_path') ? $this->t('Show full file path') : $this->t('Show file name');
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $link_text_setting = $this->getSetting('link_text');
    $css_class = $this->getSetting('css_class');
    $target = $this->getSetting('target');
    $show_full_path = $this->getSetting('show_full_path');

    foreach ($items as $delta => $item) {
      if ($item->entity instanceof MediaInterface) {
        $media = $item->entity;
        foreach ($media->getFieldDefinitions() as $field_name => $definition) {
          if ($definition->getType() === 'file' && !$media->get($field_name)->isEmpty()) {
            $file = $media->get($field_name)->entity;
            if ($file instanceof FileInterface) {
              $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
              $filename = $file->getFilename();

              if ($show_full_path) {
                // Output only the URL as plain text.
                $elements[$delta] = [
                  '#markup' => $url,
                ];
              }
              else {
                // Output as a link with all settings.
                if (!empty($link_text_setting)) {
                  $link_text = str_replace('[filename]', $filename, $link_text_setting);
                } else {
                  $link_text = $filename;
                }
                $attributes = [];
                if (!empty($css_class)) {
                  $attributes['class'] = [$css_class];
                }
                if (!empty($target)) {
                  $attributes['target'] = $target;
                }
                $elements[$delta] = [
                  '#type' => 'link',
                  '#title' => $link_text,
                  '#url' => \Drupal\Core\Url::fromUri($url),
                  '#attributes' => $attributes,
                ];
              }
              break;
            }
          }
        }
      }
    }

    return $elements;
  }
}