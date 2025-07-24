<?php

namespace Drupal\dynamic_member_display\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\file\Entity\File;
use Drupal\media\Element\MediaLibrary;
use Drupal\media\Entity\Media;

/**
 * Provides a 'Dynamic Member Display' block.
 *
 * @Block(
 *   id = "dynamic_member_display",
 *   admin_label = @Translation("Dynamic Member Display"),
 *   category = @Translation("Custom")
 * )
 */
class DynamicMemberDisplayBlock extends BlockBase {

  public function defaultConfiguration() {
    return [
      'display_mode' => 'slider',
      'items_to_show' => 4,
      'members' => [],
    ];
  }

  public function build() {
    $config = $this->getConfiguration();
    $members = $config['members'] ?? [];
    $slider_settings = [
      'slidesToShow' => (int) ($config['items_to_show'] ?? 4),
      'autoplay' => !empty($config['autoplay']),
      'autoplaySpeed' => (int) ($config['autoplay_speed'] ?? 3000),
      'dots' => !empty($config['dots']),
      'arrows' => !empty($config['arrows']),
      // Add more settings as needed
    ];

    return [
      '#theme' => 'dynamic_member_display',
      '#members' => $members,
      '#mode' => $config['display_mode'],
      '#items_to_show' => $config['items_to_show'],
      '#attached' => [
        'library' => [
          'dynamic_member_display/member_display',
        ],
        'drupalSettings' => [
          'dynamicMemberDisplay' => [
            'sliderSettings' => $slider_settings,
          ],
        ],
      ],
    ];
  }

  public function blockForm($form, FormStateInterface $form_state) {
    $form['display_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Display Mode'),
      '#options' => [
        'slider' => $this->t('Slick Slider'),
        'list' => $this->t('List View'),
      ],
      '#default_value' => $this->configuration['display_mode'],
    ];

    $form['items_to_show'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of items to show (for slider or list)'),
      '#default_value' => $this->configuration['items_to_show'],
      '#min' => 1,
      '#max' => 20,
    ];

    $form['autoplay'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Autoplay'),
      '#default_value' => $this->configuration['autoplay'] ?? TRUE,
    ];
    $form['autoplay_speed'] = [
      '#type' => 'number',
      '#title' => $this->t('Autoplay Speed (ms)'),
      '#default_value' => $this->configuration['autoplay_speed'] ?? 3000,
      '#min' => 100,
      '#step' => 100,
    ];
    $form['dots'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Dots'),
      '#default_value' => $this->configuration['dots'] ?? TRUE,
    ];
    $form['arrows'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Arrows'),
      '#default_value' => $this->configuration['arrows'] ?? TRUE,
    ];

    $form['members'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Members'),
      '#tree' => TRUE,
    ];

    $members = $form_state->get('members') ?? $this->configuration['members'];
    foreach ($members as $index => $member) {
      $form['members'][$index] = [
        '#type' => 'details',
        '#title' => $this->t('Member @num', ['@num' => $index + 1]),
        '#open' => TRUE,
      ];
      $form['members'][$index]['name'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Name'),
        '#default_value' => $member['name'] ?? '',
      ];
      $form['members'][$index]['email'] = [
        '#type' => 'email',
        '#title' => $this->t('Email'),
        '#default_value' => $member['email'] ?? '',
      ];
      $form['members'][$index]['mobile'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Mobile'),
        '#default_value' => $member['mobile'] ?? '',
      ];
      $form['members'][$index]['designation'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Designation'),
        '#default_value' => $member['designation'] ?? '',
      ];
      $form['members'][$index]['programme'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Programme'),
        '#default_value' => $member['programme'] ?? '',
      ];
      // Add institute field
      $form['members'][$index]['institute'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Institute'),
        '#default_value' => $member['institute'] ?? '',
      ];
      // Use Media Library widget for image selection
      $form['members'][$index]['image_media'] = [
        '#type' => 'media_library',
        '#title' => $this->t('Select Image'),
        '#allowed_bundles' => ['image'], // Ensure you have an 'image' media bundle
        '#default_value' => !empty($member['image_media']) ? $member['image_media'] : NULL,
        '#description' => $this->t('Choose or upload an image from the media library.'),
      ];
      // Add Remove button for each member
      $form['members'][$index]['remove_member'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove'),
        '#name' => 'remove_member_' . $index,
        '#submit' => [[get_class($this), 'removeMember']],
        '#limit_validation_errors' => [],
        '#ajax' => [
          'callback' => [get_class($this), 'ajaxCallback'],
          'wrapper' => 'edit-block-form',
        ],
        '#attributes' => ['class' => ['button', 'button--danger']],
      ];
    }

    $form['add_member'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add Member'),
      '#submit' => [[get_class($this), 'addMember']],
      '#limit_validation_errors' => [],
      '#ajax' => [
        'callback' => [get_class($this), 'ajaxCallback'],
        'wrapper' => 'edit-block-form',
      ],
    ];

    $form_state->set('members', $members);
    return $form;
  }

  public static function addMember(array &$form, FormStateInterface $form_state) {
    $members = $form_state->get('members') ?? [];
    $members[] = [];
    $form_state->set('members', $members);
    $form_state->setRebuild();
  }

  public static function ajaxCallback(array &$form, FormStateInterface $form_state) {
    return $form;
  }

  // Add this new static method to handle removing a member
  public static function removeMember(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    $name = $triggering_element['#name'];
    if (preg_match('/remove_member_(\d+)/', $name, $matches)) {
      $remove_index = (int) $matches[1];
      $members = $form_state->get('members') ?? [];
      if (isset($members[$remove_index])) {
        unset($members[$remove_index]);
        $members = array_values($members); // Reindex
        $form_state->set('members', $members);
        $form_state->setRebuild();
      }
    }
  }

  public function blockSubmit($form, FormStateInterface $form_state) {
    $members = $form_state->getValue('members') ?? [];
    // Handle media references
    foreach ($members as $index => &$member) {
      if (!empty($member['image_media'])) {
        $media = Media::load($member['image_media']);
        if ($media) {
          $member['image_media'] = $media->id();
        }
      } else {
        $member['image_media'] = NULL;
      }
      // Remove old image_upload key if exists
      unset($member['image_upload']);
    }
    $this->configuration['display_mode'] = $form_state->getValue('display_mode');
    $this->configuration['items_to_show'] = $form_state->getValue('items_to_show');
    $this->configuration['autoplay'] = $form_state->getValue('autoplay');
    $this->configuration['autoplay_speed'] = $form_state->getValue('autoplay_speed');
    $this->configuration['dots'] = $form_state->getValue('dots');
    $this->configuration['arrows'] = $form_state->getValue('arrows');
    $this->configuration['members'] = $members;
  }
}
