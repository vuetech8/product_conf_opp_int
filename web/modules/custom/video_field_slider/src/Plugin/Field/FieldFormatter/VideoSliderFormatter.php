<?php

namespace Drupal\video_field_slider\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;

/**
 * Plugin implementation of the 'video_slider_colorbox' formatter.
 *
 * @FieldFormatter(
 *   id = "video_slider_colorbox",
 *   label = @Translation("Video Slider / Colorbox"),
 *   field_types = {
 *     "entity_reference"
 *   }
 * )
 */
class VideoSliderFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $slider_id = 'video-slider-' . $items->getName() . '-' . $items->getEntity()->id();

    $output = [
      '#theme' => 'video_field_slider',
      '#videos' => [],
      '#attributes' => [
        'id' => $slider_id,
        'class' => ['video-slider'],
      ],
      '#attached' => [
        'library' => [
          'video_field_slider/video_slider_behavior',
        ],
      ],
    ];

    foreach ($items as $item) {
      if (!empty($item->entity) && $item->entity instanceof MediaInterface) {
        $media = $item->entity;
        $media_type = $media->bundle();

        $video_url = '';
        $thumbnail_url = '';

        if ($media_type === 'remote_video') {
          $raw_url = $media->get('field_media_oembed_video')->value;
          $video_url = '';

          // Transform YouTube URL to embed format
          if (preg_match('/youtube\\.com.*(?:\\/|v=)([a-zA-Z0-9_-]+)/i', $raw_url, $matches)) {
            $video_url = 'https://www.youtube.com/embed/' . $matches[1];
          }
          elseif (preg_match('/youtu\\.be\\/([a-zA-Z0-9_-]+)/i', $raw_url, $matches)) {
            $video_url = 'https://www.youtube.com/embed/' . $matches[1];
          }
          else {
            $video_url = $raw_url; // fallback
          }
        }
        elseif ($media_type === 'video') {
          if (!$media->get('field_media_video_file')->isEmpty()) {
            $video_file = $media->get('field_media_video_file')->entity;
            if ($video_file instanceof FileInterface) {
              $video_url = \Drupal::service('file_url_generator')->generateAbsoluteString($video_file->getFileUri());
            }
          }
        }

        if (!$media->get('thumbnail')->isEmpty()) {
          $thumbnail_file = $media->get('thumbnail')->entity;
          if ($thumbnail_file instanceof FileInterface) {
            $thumbnail_url = \Drupal::service('file_url_generator')->generateAbsoluteString($thumbnail_file->getFileUri());
          }
        }

        if ($video_url && $thumbnail_url) {
          $output['#videos'][] = [
            'video_url' => $video_url,
            'thumbnail_url' => $thumbnail_url,
          ];
        }
      }
    }

    $elements[] = $output;
    return $elements;
  }
}
