<?php

namespace Drupal\avt_conference\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Session\AccountInterface;
use Drupal\webform\Entity\Webform;
use Drupal\node\Entity\Node;

/**
 * Access control handler for Conference Admin webform management.
 */
class ConferenceWebformAccessControlHandler {

  /**
   * Check if user has access to manage a specific webform.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account.
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform entity.
   * @param string $operation
   *   The operation (view, update, delete, submission_view, etc.).
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public static function checkWebformAccess(AccountInterface $account, Webform $webform = NULL, $operation = 'view') {
    // Admin (uid 1) has full access
    if ($account->id() == 1) {
      return AccessResult::allowed();
    }

    // Users with 'administer webform' permission have full access
    if ($account->hasPermission('administer webform')) {
      return AccessResult::allowed();
    }

    // Conference admin specific access
    if ($account->hasRole('conference_admin')) {
      // If no specific webform, check general permission
      if (!$webform) {
        return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
      }

      // Check if webform is assigned to a conference the user manages
      $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      
      if ($conference_id) {
        $accessible_conferences = self::getAccessibleConferenceIds($account);
        if (in_array($conference_id, $accessible_conferences)) {
          // Check operation-specific permission
          switch ($operation) {
            case 'view':
            case 'view_any':
              return AccessResult::allowed();
              
            case 'update':
            case 'edit':
              return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
              
            case 'delete':
              return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
              
            case 'submission_view':
            case 'submission_view_any':
              return AccessResult::allowedIfHasPermission($account, 'view assigned conference submissions');
              
            case 'submission_update':
            case 'submission_edit':
              return AccessResult::allowedIfHasPermission($account, 'edit assigned conference submissions');
              
            case 'submission_delete':
              return AccessResult::allowedIfHasPermission($account, 'delete assigned conference submissions');
              
            default:
              return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
          }
        }
      }
      
      // Also check if webform is referenced in conference fields
      $referenced_conferences = self::getWebformReferencedConferences($webform);
      $accessible_conferences = self::getAccessibleConferenceIds($account);
      
      $has_access = !empty(array_intersect($referenced_conferences, $accessible_conferences));
      
      if ($has_access) {
        switch ($operation) {
          case 'view':
          case 'view_any':
            return AccessResult::allowed();
            
          case 'update':
          case 'edit':
            return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
            
          case 'delete':
            return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
            
          case 'submission_view':
          case 'submission_view_any':
            return AccessResult::allowedIfHasPermission($account, 'view assigned conference submissions');
            
          case 'submission_update':
          case 'submission_edit':
            return AccessResult::allowedIfHasPermission($account, 'edit assigned conference submissions');
            
          case 'submission_delete':
            return AccessResult::allowedIfHasPermission($account, 'delete assigned conference submissions');
            
          default:
            return AccessResult::allowedIfHasPermission($account, 'manage assigned conference webforms');
        }
      }
    }

    return AccessResult::forbidden();
  }

  /**
   * Get conference IDs accessible to the user.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account.
   *
   * @return array
   *   Array of conference node IDs.
   */
  protected static function getAccessibleConferenceIds(AccountInterface $account) {
    $accessible_ids = [];

    // Admin sees all
    if ($account->id() == 1) {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->accessCheck(FALSE);
      return $query->execute();
    }

    // Get conferences where user is assigned as admin
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->accessCheck(FALSE);
    
    $nids = $query->execute();
    
    if (!empty($nids)) {
      $conferences = Node::loadMultiple($nids);
      
      foreach ($conferences as $conference) {
        if ($conference->hasField('field_assigned_conference_admins') && 
            !$conference->get('field_assigned_conference_admins')->isEmpty()) {
          $assigned_admins = $conference->get('field_assigned_conference_admins')->getValue();
          $assigned_uids = array_column($assigned_admins, 'target_id');
          
          if (in_array($account->id(), $assigned_uids)) {
            $accessible_ids[] = $conference->id();
          }
        }
      }
    }

    return $accessible_ids;
  }

  /**
   * Get conferences that reference a webform.
   *
   * @param \Drupal\webform\Entity\Webform $webform
   *   The webform entity.
   *
   * @return array
   *   Array of conference node IDs.
   */
  protected static function getWebformReferencedConferences(Webform $webform) {
    $conference_ids = [];
    
    $fields_to_check = [
      'field_registration_form',
      'field_abstract_submission_form',
      'field_travel_form',
    ];
    
    foreach ($fields_to_check as $field_name) {
      $query = \Drupal::entityQuery('node')
        ->condition('type', 'conference')
        ->condition($field_name . '.target_id', $webform->id())
        ->accessCheck(FALSE);
      
      $nids = $query->execute();
      $conference_ids = array_merge($conference_ids, $nids);
    }
    
    return array_unique($conference_ids);
  }

}
