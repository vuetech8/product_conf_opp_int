<?php

namespace Drupal\avt_conference\Helper;

use Drupal\Core\Session\AccountInterface;
use Drupal\node\NodeInterface;

/**
 * Helper functions for report manager operations.
 */
class ReportManagerHelper {

  /**
   * Check if a user has access to a conference as report manager.
   *
   * @param int $user_id
   *   The user ID to check.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return bool
   *   TRUE if user has access, FALSE otherwise.
   */
  public static function hasConferenceAccess($user_id, $conference_id) {
    $database = \Drupal::database();
    
    $count = $database->select('avt_conference_report_assignments', 'r')
      ->condition('user_id', $user_id)
      ->condition('conference_id', $conference_id)
      ->condition('status', 'active')
      ->countQuery()
      ->execute()
      ->fetchField();

    return $count > 0;
  }

  /**
   * Check if user can export CSV for a webform.
   *
   * @param int $user_id
   *   The user ID.
   * @param string $webform_id
   *   The webform ID.
   *
   * @return bool
   *   TRUE if user can export, FALSE otherwise.
   */
  public static function canExportCsv($user_id, $webform_id) {
    $conference_id = self::getConferenceIdFromWebform($webform_id);
    if (!$conference_id) {
      return FALSE;
    }

    $permissions = self::getUserPermissions($user_id, $conference_id);
    return isset($permissions['export_csv']) && $permissions['export_csv'];
  }

  /**
   * Check if user can export PDF for a submission.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $submission_id
   *   The webform submission ID.
   *
   * @return bool
   *   TRUE if user can export, FALSE otherwise.
   */
  public static function canExportPdf($user_id, $submission_id) {
    $webform_submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);

    if (!$webform_submission) {
      return FALSE;
    }

    $webform_id = $webform_submission->getWebform()->id();
    $conference_id = self::getConferenceIdFromWebform($webform_id);
    
    if (!$conference_id) {
      return FALSE;
    }

    $permissions = self::getUserPermissions($user_id, $conference_id);
    return isset($permissions['export_pdf']) && $permissions['export_pdf'];
  }

  /**
   * Get user's permissions for a conference.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Array of permissions.
   */
  public static function getUserPermissions($user_id, $conference_id) {
    $database = \Drupal::database();
    
    $permissions_json = $database->select('avt_conference_report_assignments', 'r')
      ->fields('r', ['permissions'])
      ->condition('user_id', $user_id)
      ->condition('conference_id', $conference_id)
      ->condition('status', 'active')
      ->execute()
      ->fetchField();

    if ($permissions_json) {
      return json_decode($permissions_json, TRUE);
    }

    return [];
  }

  /**
   * Get conference ID from webform ID.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return int|null
   *   The conference node ID or NULL.
   */
  public static function getConferenceIdFromWebform($webform_id) {
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $webform = $webform_storage->load($webform_id);
    
    if (!$webform) {
      return NULL;
    }
    
    $conference_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
    
    return $conference_id ? (int) $conference_id : NULL;
  }

  /**
   * Get all webforms for a conference.
   *
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return array
   *   Array of webform IDs.
   */
  public static function getConferenceWebforms($conference_id) {
    $conference = \Drupal\node\Entity\Node::load($conference_id);
    
    if (!$conference || $conference->bundle() !== 'conference') {
      return [];
    }

    $webforms = [];
    $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
    $all_webforms = $webform_storage->loadMultiple();
    
    foreach ($all_webforms as $webform) {
      $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      if ($assigned_conference == $conference_id) {
        $webforms[] = $webform->id();
      }
    }

    return $webforms;
  }

  /**
   * Get submission count for a webform.
   *
   * @param string $webform_id
   *   The webform ID.
   *
   * @return int
   *   Number of submissions.
   */
  public static function getSubmissionCount($webform_id) {
    $database = \Drupal::database();
    
    $count = $database->select('webform_submission', 'ws')
      ->condition('webform_id', $webform_id)
      ->countQuery()
      ->execute()
      ->fetchField();

    return (int) $count;
  }

  /**
   * Get webform submissions with details.
   *
   * @param string $webform_id
   *   The webform ID.
   * @param int $limit
   *   Maximum number of results.
   * @param int $offset
   *   Query offset.
   *
   * @return array
   *   Array of submission data.
   */
  public static function getWebformSubmissions($webform_id, $limit = 50, $offset = 0) {
    $query = \Drupal::entityQuery('webform_submission')
      ->condition('webform_id', $webform_id)
      ->sort('created', 'DESC')
      ->range($offset, $limit)
      ->accessCheck(FALSE);

    $submission_ids = $query->execute();

    $submissions = [];
    if (!empty($submission_ids)) {
      $storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
      $submission_entities = $storage->loadMultiple($submission_ids);

      foreach ($submission_entities as $submission) {
        $submissions[] = [
          'id' => $submission->id(),
          'entity' => $submission,
          'data' => $submission->getData(),
          'created' => $submission->getCreatedTime(),
          'user' => $submission->getOwner(),
        ];
      }
    }

    return $submissions;
  }

  /**
   * Check if user is a report manager (has the role).
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account.
   *
   * @return bool
   *   TRUE if user is report manager.
   */
  public static function isReportManager(AccountInterface $account) {
    return in_array('report_manager', $account->getRoles());
  }

  /**
   * Get total statistics for report manager.
   *
   * @param int $user_id
   *   The user ID.
   *
   * @return array
   *   Statistics array.
   */
  public static function getStatistics($user_id) {
    $service = \Drupal::service('avt_conference.report_assignment');
    return $service->getReportManagerStatistics($user_id);
  }

}
