<?php

namespace Drupal\avt_opportunity\Helper;

/**
 * Helper class for extracting common fields from webform submission data.
 *
 * This centralizes the logic for fetching fields that may have different
 * machine names across different webforms (e.g., email, email_id, email_address).
 */
class WebformDataHelper {

  /**
   * Possible field names for email.
   *
   * @var array
   */
  protected static $emailFields = [
    'email',
    'email_id',
    'email_address',
    'candidate_email',
    'applicant_email',
    'contact_email',
    'e_mail',
  ];

  /**
   * Possible field names for name.
   *
   * @var array
   */
  protected static $nameFields = [
    'name',
    'full_name',
    'candidate_name',
    'applicant_name',
    'first_name',
    'your_name',
  ];

  /**
   * Possible field names for phone/mobile.
   *
   * @var array
   */
  protected static $phoneFields = [
    'mobile_no',
    'mobile',
    'phone',
    'phone_number',
    'contact_number',
    'mobile_number',
  ];

  /**
   * Get email from webform submission data.
   *
   * Checks multiple possible field names for email and returns the first match.
   *
   * @param array $data
   *   The webform submission data array.
   * @param string $default
   *   Default value if no email field is found.
   *
   * @return string
   *   The email address or default value.
   */
  public static function getEmail(array $data, $default = 'N/A') {
    foreach (self::$emailFields as $field) {
      if (!empty($data[$field])) {
        return $data[$field];
      }
    }
    return $default;
  }

  /**
   * Get name from webform submission data.
   *
   * Checks multiple possible field names for name and returns the first match.
   *
   * @param array $data
   *   The webform submission data array.
   * @param string $default
   *   Default value if no name field is found.
   *
   * @return string
   *   The name or default value.
   */
  public static function getName(array $data, $default = 'N/A') {
    foreach (self::$nameFields as $field) {
      if (!empty($data[$field])) {
        return $data[$field];
      }
    }
    return $default;
  }

  /**
   * Get phone/mobile from webform submission data.
   *
   * Checks multiple possible field names for phone and returns the first match.
   *
   * @param array $data
   *   The webform submission data array.
   * @param string $default
   *   Default value if no phone field is found.
   *
   * @return string
   *   The phone number or default value.
   */
  public static function getPhone(array $data, $default = 'N/A') {
    foreach (self::$phoneFields as $field) {
      if (!empty($data[$field])) {
        return $data[$field];
      }
    }
    return $default;
  }

  /**
   * Get email or NULL (for validation purposes).
   *
   * @param array $data
   *   The webform submission data array.
   *
   * @return string|null
   *   The email address or NULL if not found.
   */
  public static function getEmailOrNull(array $data) {
    return self::getEmail($data, NULL);
  }

  /**
   * Get name or NULL (for validation purposes).
   *
   * @param array $data
   *   The webform submission data array.
   *
   * @return string|null
   *   The name or NULL if not found.
   */
  public static function getNameOrNull(array $data) {
    return self::getName($data, NULL);
  }

}
