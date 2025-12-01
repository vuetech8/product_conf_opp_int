<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;

/**
 * Service to configure webform redirects for conference forms.
 */
class WebformRedirectService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * Constructs a WebformRedirectService object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, MessengerInterface $messenger) {
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
  }

  /**
   * Configure webform to use custom confirmation message and rely on event subscriber for redirect.
   *
   * @param string $webform_id
   *   The webform ID.
   */
  public function configureWebformRedirect($webform_id) {
    $webform_storage = $this->entityTypeManager->getStorage('webform');
    $webform = $webform_storage->load($webform_id);

    if ($webform) {
      $settings = $webform->getSettings();
      
      // Set confirmation type to message (event subscriber will handle redirect)
      $settings['confirmation_type'] = 'message';
      $settings['confirmation_message'] = 'Thank you for your submission. Redirecting you back to the conference page...';
      $settings['confirmation_back'] = FALSE;
      
      $webform->setSettings($settings);
      $webform->save();
      
      return TRUE;
    }
    
    return FALSE;
  }

  /**
   * Configure all conference webforms.
   */
  public function configureAllConferenceWebforms() {
    $webform_ids = ['registration', 'abstract_submission', 'travel_request'];
    $configured = 0;
    
    foreach ($webform_ids as $webform_id) {
      if ($this->configureWebformRedirect($webform_id)) {
        $configured++;
      }
    }
    
    $this->messenger->addStatus($this->t('Configured @count webforms for automatic redirect.', ['@count' => $configured]));
  }

}
