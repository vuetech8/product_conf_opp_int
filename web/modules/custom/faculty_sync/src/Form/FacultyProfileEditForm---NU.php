<?php

namespace Drupal\faculty_sync\Form;

use Drupal\Core\Entity\EntityFormBuilderInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class FacultyProfileEditForm extends FormBase {

  protected $currentUser;
  protected $entityTypeManager;
  protected $entityFormBuilder;

  public function __construct(AccountProxyInterface $current_user, EntityTypeManagerInterface $entityTypeManager, EntityFormBuilderInterface $entityFormBuilder) {
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entityTypeManager;
    $this->entityFormBuilder = $entityFormBuilder;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('current_user'),
      $container->get('entity_type.manager'),
      $container->get('entity.form_builder')
    );
  }

  public function getFormId() {
    return 'faculty_custom_profile_edit_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $uid = $this->currentUser->id();
    $faculty_nodes = $this->entityTypeManager->getStorage('node')->loadByProperties([
      'type' => 'faculty_profile',
      'field_api_user' => $uid,
    ]);

    $node = reset($faculty_nodes);

    if (!$node) {
      return ['#markup' => $this->t('No faculty profile found.')];
    }

    // Return the node form (edit mode).
    return $this->entityFormBuilder->getForm($node, 'default');
  }

  // ❗ Required even if unused
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // No custom submission logic, handled by embedded node form.
  }
}
