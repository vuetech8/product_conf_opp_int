<?php

namespace Drupal\avt_conference\Token;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Entity\Webform;

/**
 * Provides custom tokens for webform conference integration.
 */
class WebformTokens {

  use StringTranslationTrait;

  /**
   * Implements hook_token_info().
   */
  public function tokenInfo() {
    $info = [];

    // Add webform conference tokens.
    $info['tokens']['webform']['conference_id'] = [
      'name' => $this->t('Conference ID'),
      'description' => $this->t('The conference ID assigned to this webform.'),
    ];

    $info['tokens']['webform']['conference_title'] = [
      'name' => $this->t('Conference Title'),
      'description' => $this->t('The conference title assigned to this webform.'),
    ];

    $info['tokens']['webform']['conference_url'] = [
      'name' => $this->t('Conference URL'),
      'description' => $this->t('The conference dashboard URL.'),
    ];

    return $info;
  }

  /**
   * Implements hook_tokens().
   */
  public function tokens($type, $tokens, array $data, array $options, $bubbleable_metadata) {
    $replacements = [];

    if ($type == 'webform' && !empty($data['webform'])) {
      /** @var \Drupal\webform\Entity\Webform $webform */
      $webform = $data['webform'];

      foreach ($tokens as $name => $original) {
        switch ($name) {
          case 'conference_id':
            $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
            if ($conference_id) {
              $replacements[$original] = $conference_id;
            }
            break;

          case 'conference_title':
            $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
            if ($conference_id) {
              $node = \Drupal::entityTypeManager()->getStorage('node')->load($conference_id);
              if ($node) {
                $replacements[$original] = $node->getTitle();
              }
            }
            break;

          case 'conference_url':
            $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
            if ($conference_id) {
              $replacements[$original] = '/participant/conference/' . $conference_id;
            }
            break;
        }
      }
    }

    return $replacements;
  }

}
