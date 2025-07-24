<?php
// No custom hooks required for now.

// File: src/Plugin/Field/FieldFormatter/ModalTrimmedFormatter.php
namespace Drupal\modal_trim_formatter\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Plugin implementation of the 'modal_trimmed' formatter.
 *
 * @FieldFormatter(
 *   id = "modal_trimmed",
 *   label = @Translation("Modal trimmed"),
 *   field_types = {
 *     "text_long",
 *     "text_with_summary"
 *   }
 * )
 */
class ModalTrimmedFormatter extends FormatterBase {

  public static function defaultSettings() {
    return [
      'trim_length' => 200,
    ] + parent::defaultSettings();
  }

  public function settingsForm(array $form, FormStateInterface $form_state) {
    $elements['trim_length'] = [
      '#type' => 'number',
      '#title' => $this->t('Trimmed length'),
      '#default_value' => $this->getSetting('trim_length'),
      '#min' => 10,
    ];
    return $elements;
  }

  public function settingsSummary() {
    return [
      $this->t('Trimmed at @len characters.', ['@len' => $this->getSetting('trim_length')])
    ];
  }

  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $trim_length = $this->getSetting('trim_length');

    foreach ($items as $delta => $item) {
      $full = $item->value;
      $stripped = strip_tags($full);
      $needs_trimming = mb_strlen($stripped) > $trim_length;
      $summary = $needs_trimming ? mb_strimwidth($stripped, 0, $trim_length, '…') : $stripped;
      $content_id = 'modal-content-' . uniqid();

      $markup = '<div class="modal-trimmed-wrapper">';
      $markup .= '<div class="trimmed-text">' . $summary . '</div>';

      if ($needs_trimming) {
        // Hidden div with full content (follows your existing pattern)
        $markup .= '<div class="item-details d-none" data-index="' . $content_id . '">' . $full . '</div>';
        
        // Button that triggers your existing modal system
        $markup .= '<button class="btn btn-sm btn-link p-0 item-popup" 
                           data-index="' . $content_id . '" 
                           data-title="Full Content">Read more</button>';
      }

      $markup .= '</div>';

      $elements[$delta] = [
        '#markup' => $markup,
        '#allowed_tags' => ['div', 'button', 'span', 'p', 'br', 'strong', 'em', 'ul', 'li', 'ol', 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
      ];
    }

    return $elements;
  }
}
