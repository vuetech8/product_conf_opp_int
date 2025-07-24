<?php

namespace Drupal\image_field_slider\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;

/**
 * Plugin implementation of the 'image_slider_slick' formatter.
 *
 * @FieldFormatter(
 *   id = "image_slider_slick",
 *   label = @Translation("Image Slider (Slick)"),
 *   field_types = {
 *     "image",
 *     "entity_reference"
 *   }
 * )
 */
class ImageSliderFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [
      'slider_width' => '100%',
      'slider_height' => 'auto',
      'show_dots' => TRUE,
      'show_arrows' => TRUE,
      'autoplay' => TRUE,
      'autoplay_speed' => 3000,
      'custom_class' => '',
    ] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $form = parent::settingsForm($form, $form_state);

    $form['slider_width'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Slider Width'),
      '#default_value' => $this->getSetting('slider_width'),
      '#description' => $this->t('Any valid CSS width value (e.g., 100%, 500px).'),
    ];

    $form['slider_height'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Slider Height'),
      '#default_value' => $this->getSetting('slider_height'),
      '#description' => $this->t('Any valid CSS height value (e.g., auto, 300px).'),
    ];

    $form['show_dots'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show dots'),
      '#default_value' => $this->getSetting('show_dots'),
    ];

    $form['show_arrows'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show arrows'),
      '#default_value' => $this->getSetting('show_arrows'),
    ];

    $form['autoplay'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Autoplay'),
      '#default_value' => $this->getSetting('autoplay'),
    ];

    $form['autoplay_speed'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Autoplay Speed (ms)'),
      '#default_value' => $this->getSetting('autoplay_speed'),
    ];

    $form['custom_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom CSS class'),
      '#default_value' => $this->getSetting('custom_class'),
      '#description' => $this->t('Add a custom class for styling this slider.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    $summary = [];
    $summary[] = $this->t('Width: @width', ['@width' => $this->getSetting('slider_width')]);
    $summary[] = $this->t('Height: @height', ['@height' => $this->getSetting('slider_height')]);
    $summary[] = $this->t('Class: @class', ['@class' => $this->getSetting('custom_class') ?: 'None']);
    $summary[] = $this->getSetting('autoplay') ? $this->t('Autoplay enabled') : $this->t('Autoplay disabled');
    return $summary;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];

    $slider_id = 'slider-' . $items->getName() . '-' . $items->getEntity()->id();

    $output = [
      '#theme' => 'image_field_slider',
      '#images' => [],
      '#slider_width' => $this->getSetting('slider_width'),
      '#slider_height' => $this->getSetting('slider_height'),
      '#attributes' => [
        'id' => $slider_id,
        'class' => ['image-slider'],
      ],
      '#attached' => [
        'library' => [
          'slick/slick',
          'image_field_slider/custom_slider_behavior',
          'image_field_slider/custom_slider_styles',
        ],
        'drupalSettings' => [
          'imageSlider' => [
            $slider_id => [
              'dots' => (bool) $this->getSetting('show_dots'),
              'arrows' => (bool) $this->getSetting('show_arrows'),
              'autoplay' => (bool) $this->getSetting('autoplay'),
              'autoplaySpeed' => (int) $this->getSetting('autoplay_speed'),
            ],
          ],
        ],
      ],
    ];

    $custom_class = $this->getSetting('custom_class');
    if (!empty($custom_class)) {
      $output['#attributes']['class'][] = $custom_class;
    }

    foreach ($items as $item) {
      if (!empty($item->entity)) {
        $file = NULL;

        if ($item->entity instanceof MediaInterface) {
          if ($item->entity->hasField('field_media_image') && !$item->entity->get('field_media_image')->isEmpty()) {
            $file = $item->entity->get('field_media_image')->entity;
          }
        }
        elseif ($item->entity instanceof FileInterface) {
          $file = $item->entity;
        }

        if ($file instanceof FileInterface) {
          $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
          $output['#images'][] = $url;
        }
      }
    }

    $elements[] = $output;
    return $elements;
  }
}
