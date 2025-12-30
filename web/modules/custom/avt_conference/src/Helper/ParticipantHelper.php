<?php

namespace Drupal\avt_conference\Helper;

use Drupal\Core\Database\Database;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;

/**
 * Helper class for managing conference participants.
 */
class ParticipantHelper {

  /**
   * Get all participants for a conference with their statuses.
   *
   * @param int $conference_id
   *   The conference node ID.
   * @param array $filters
   *   Optional filters (abstract_status, payment_status, certificate_status, search).
   *
   * @return array
   *   Array of participant data.
   */
  public static function getParticipants($conference_id, array $filters = []) {
    $database = \Drupal::database();
    
    // Get all webforms associated with this conference
    $webform_ids = self::getConferenceWebforms($conference_id);
    
    if (empty($webform_ids)) {
      return [];
    }
    
    // Get all webform submissions for this conference (registrations)
    $query = $database->select('webform_submission', 'ws');
    $query->fields('ws', ['sid', 'uid', 'webform_id', 'created', 'completed']);
    $query->condition('ws.webform_id', $webform_ids, 'IN');
    $query->orderBy('ws.created', 'DESC');
    
    $submissions = $query->execute()->fetchAll();
    
    // Get unique users
    $user_submissions = [];
    foreach ($submissions as $submission) {
      if (!isset($user_submissions[$submission->uid])) {
        $user_submissions[$submission->uid] = [];
      }
      $user_submissions[$submission->uid][] = $submission;
    }
    
    // Build participant data
    $participants = [];
    foreach ($user_submissions as $uid => $subs) {
      $user = User::load($uid);
      if (!$user) {
        continue;
      }
      
      // Get abstract status
      $abstract_data = self::getUserAbstractStatus($uid, $conference_id);
      
      // Get payment status
      $payment_data = self::getUserPaymentStatus($uid, $conference_id);
      
      // Get certificate status
      $certificate_data = self::getUserCertificateStatus($uid, $conference_id);
      
      $participant = [
        'uid' => $uid,
        'name' => $user->getDisplayName(),
        'email' => $user->getEmail(),
        'registration_date' => $subs[0]->created,
        'submission_count' => count($subs),
        'submissions' => $subs,
        'abstract' => $abstract_data,
        'payment' => $payment_data,
        'certificate' => $certificate_data,
      ];
      
      // Apply filters
      if (!empty($filters['search'])) {
        $search = strtolower($filters['search']);
        if (strpos(strtolower($participant['name']), $search) === FALSE &&
            strpos(strtolower($participant['email']), $search) === FALSE) {
          continue;
        }
      }
      
      if (!empty($filters['abstract_status'])) {
        if ($filters['abstract_status'] === 'has_abstract' && !$abstract_data['has_abstract']) {
          continue;
        }
        if ($filters['abstract_status'] === 'no_abstract' && $abstract_data['has_abstract']) {
          continue;
        }
        if ($filters['abstract_status'] === 'approved' && $abstract_data['status'] !== 'approved') {
          continue;
        }
        if ($filters['abstract_status'] === 'pending' && $abstract_data['status'] !== 'pending') {
          continue;
        }
      }
      
      if (!empty($filters['payment_status'])) {
        if ($filters['payment_status'] === 'paid' && $payment_data['status'] !== 'approved') {
          continue;
        }
        if ($filters['payment_status'] === 'unpaid' && $payment_data['status'] === 'approved') {
          continue;
        }
        if ($filters['payment_status'] === 'pending' && $payment_data['status'] !== 'pending') {
          continue;
        }
      }
      
      if (!empty($filters['certificate_status'])) {
        if ($filters['certificate_status'] === 'uploaded' && !$certificate_data['has_certificate']) {
          continue;
        }
        if ($filters['certificate_status'] === 'not_uploaded' && $certificate_data['has_certificate']) {
          continue;
        }
      }
      
      $participants[] = $participant;
    }
    
    return $participants;
  }

  /**
   * Get webforms associated with a conference.
   */
  public static function getConferenceWebforms($conference_id) {
    $webform_ids = [];
    
    // Get webforms from config
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    foreach ($webforms as $webform) {
      $conf_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      if ($conf_id == $conference_id) {
        $webform_ids[] = $webform->id();
      }
    }
    
    return $webform_ids;
  }

  /**
   * Get user's abstract submission status for a conference.
   */
  public static function getUserAbstractStatus($uid, $conference_id) {
    $database = \Drupal::database();
    
    // Check for abstract submissions
    $abstract_webforms = self::getAbstractWebforms($conference_id);
    
    if (empty($abstract_webforms)) {
      return [
        'has_abstract' => FALSE,
        'status' => NULL,
        'submission_id' => NULL,
        'title' => NULL,
      ];
    }
    
    // Get user's abstract submission
    $query = $database->select('webform_submission', 'ws');
    $query->fields('ws', ['sid', 'created']);
    $query->condition('ws.webform_id', $abstract_webforms, 'IN');
    $query->condition('ws.uid', $uid);
    $query->orderBy('ws.created', 'DESC');
    $query->range(0, 1);
    $submission = $query->execute()->fetchObject();
    
    if (!$submission) {
      return [
        'has_abstract' => FALSE,
        'status' => NULL,
        'submission_id' => NULL,
        'title' => NULL,
      ];
    }
    
    // Get decision status
    $decision = $database->select('avt_conference_abstract_decisions', 'ad')
      ->fields('ad', ['decision'])
      ->condition('submission_id', $submission->sid)
      ->execute()
      ->fetchField();
    
    // Get abstract title from webform submission data
    $title = NULL;
    $ws = \Drupal::entityTypeManager()->getStorage('webform_submission')->load($submission->sid);
    if ($ws) {
      $data = $ws->getData();
      $title = $data['title'] ?? $data['abstract_title'] ?? $data['paper_title'] ?? NULL;
    }
    
    return [
      'has_abstract' => TRUE,
      'status' => $decision ?: 'pending',
      'submission_id' => $submission->sid,
      'title' => $title,
    ];
  }

  /**
   * Get abstract webforms for a conference.
   */
  public static function getAbstractWebforms($conference_id) {
    $abstract_webforms = [];
    $webforms = \Drupal::entityTypeManager()->getStorage('webform')->loadMultiple();
    
    foreach ($webforms as $webform) {
      $conf_id = $webform->getThirdPartySetting('avt_conference', 'conference_id');
      $is_abstract = $webform->getThirdPartySetting('avt_conference', 'is_abstract_form');
      
      if ($conf_id == $conference_id && $is_abstract) {
        $abstract_webforms[] = $webform->id();
      }
    }
    
    return $abstract_webforms;
  }

  /**
   * Get user's payment status for a conference.
   */
  public static function getUserPaymentStatus($uid, $conference_id) {
    $database = \Drupal::database();
    
    // Check payment transactions table
    $payment = $database->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt', ['id', 'status', 'amount', 'currency', 'submission_id', 'receipt_fid'])
      ->condition('user_id', $uid)
      ->condition('conference_id', $conference_id)
      ->orderBy('created', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();
    
    if (!$payment) {
      return [
        'has_payment' => FALSE,
        'status' => NULL,
        'amount' => 0,
        'currency' => 'INR',
        'transaction_id' => NULL,
      ];
    }
    
    return [
      'has_payment' => TRUE,
      'status' => $payment->status,
      'amount' => $payment->amount,
      'currency' => $payment->currency,
      'transaction_id' => $payment->id,
      'receipt_fid' => $payment->receipt_fid,
    ];
  }

  /**
   * Get user's certificate status for a conference.
   */
  public static function getUserCertificateStatus($uid, $conference_id) {
    $database = \Drupal::database();
    
    // Check if table exists
    if (!$database->schema()->tableExists('avt_conference_certificates')) {
      return [
        'has_certificate' => FALSE,
        'certificate_fid' => NULL,
        'uploaded_date' => NULL,
      ];
    }
    
    $certificate = $database->select('avt_conference_certificates', 'c')
      ->fields('c', ['id', 'certificate_fid', 'created'])
      ->condition('user_id', $uid)
      ->condition('conference_id', $conference_id)
      ->execute()
      ->fetchObject();
    
    if (!$certificate || !$certificate->certificate_fid) {
      return [
        'has_certificate' => FALSE,
        'certificate_fid' => NULL,
        'uploaded_date' => NULL,
      ];
    }
    
    return [
      'has_certificate' => TRUE,
      'certificate_id' => $certificate->id,
      'certificate_fid' => $certificate->certificate_fid,
      'uploaded_date' => $certificate->created,
    ];
  }

  /**
   * Upload certificate for a participant.
   */
  public static function uploadCertificate($uid, $conference_id, $fid, $uploaded_by) {
    $database = \Drupal::database();
    $now = time();
    
    // Check if certificate already exists
    $existing = $database->select('avt_conference_certificates', 'c')
      ->fields('c', ['id', 'certificate_fid'])
      ->condition('user_id', $uid)
      ->condition('conference_id', $conference_id)
      ->execute()
      ->fetchObject();
    
    if ($existing) {
      // Delete old file if different
      if ($existing->certificate_fid && $existing->certificate_fid != $fid) {
        $old_file = File::load($existing->certificate_fid);
        if ($old_file) {
          \Drupal::service('file.usage')->delete($old_file, 'avt_conference', 'certificate', $existing->id);
          $old_file->delete();
        }
      }
      
      // Update existing record
      $database->update('avt_conference_certificates')
        ->fields([
          'certificate_fid' => $fid,
          'uploaded_by' => $uploaded_by,
          'changed' => $now,
        ])
        ->condition('id', $existing->id)
        ->execute();
      
      return $existing->id;
    }
    
    // Insert new record
    return $database->insert('avt_conference_certificates')
      ->fields([
        'user_id' => $uid,
        'conference_id' => $conference_id,
        'certificate_fid' => $fid,
        'uploaded_by' => $uploaded_by,
        'created' => $now,
        'changed' => $now,
      ])
      ->execute();
  }

  /**
   * Delete certificate for a participant.
   */
  public static function deleteCertificate($uid, $conference_id) {
    $database = \Drupal::database();
    
    $certificate = $database->select('avt_conference_certificates', 'c')
      ->fields('c', ['id', 'certificate_fid'])
      ->condition('user_id', $uid)
      ->condition('conference_id', $conference_id)
      ->execute()
      ->fetchObject();
    
    if ($certificate) {
      // Delete file
      if ($certificate->certificate_fid) {
        $file = File::load($certificate->certificate_fid);
        if ($file) {
          \Drupal::service('file.usage')->delete($file, 'avt_conference', 'certificate', $certificate->id);
          $file->delete();
        }
      }
      
      // Delete record
      $database->delete('avt_conference_certificates')
        ->condition('id', $certificate->id)
        ->execute();
      
      return TRUE;
    }
    
    return FALSE;
  }

  /**
   * Get participant count by status.
   */
  public static function getParticipantCounts($conference_id) {
    $participants = self::getParticipants($conference_id);
    
    $counts = [
      'total' => count($participants),
      'with_abstract' => 0,
      'abstract_approved' => 0,
      'abstract_pending' => 0,
      'payment_approved' => 0,
      'payment_pending' => 0,
      'payment_none' => 0,
      'certificate_uploaded' => 0,
      'certificate_pending' => 0,
    ];
    
    foreach ($participants as $p) {
      if ($p['abstract']['has_abstract']) {
        $counts['with_abstract']++;
        if ($p['abstract']['status'] === 'approved') {
          $counts['abstract_approved']++;
        } else {
          $counts['abstract_pending']++;
        }
      }
      
      if ($p['payment']['has_payment']) {
        if ($p['payment']['status'] === 'approved') {
          $counts['payment_approved']++;
        } else {
          $counts['payment_pending']++;
        }
      } else {
        $counts['payment_none']++;
      }
      
      if ($p['certificate']['has_certificate']) {
        $counts['certificate_uploaded']++;
      } else {
        $counts['certificate_pending']++;
      }
    }
    
    return $counts;
  }
}
