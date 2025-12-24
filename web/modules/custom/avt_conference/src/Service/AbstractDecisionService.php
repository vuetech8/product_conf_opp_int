<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * DEPRECATED: Service for managing admin decisions on abstract submissions.
 * 
 * This service has been simplified as the abstract revision/version tracking
 * system has been removed. All methods now return empty/null values for
 * backward compatibility.
 */
class AbstractDecisionService {

  /**
   * The database connection.
   */
  protected $database;

  /**
   * The current user.
   */
  protected $currentUser;

  /**
   * The logger factory.
   */
  protected $loggerFactory;

  /**
   * Constructs an AbstractDecisionService object.
   */
  public function __construct(
    Connection $database,
    AccountInterface $current_user,
    MailManagerInterface $mail_manager,
    LoggerChannelFactoryInterface $logger_factory,
    EntityTypeManagerInterface $entity_type_manager,
    $abstract_status = NULL,
    $email_template_helper = NULL
  ) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * DEPRECATED: Make decision on abstract submission.
   * Returns NULL for backward compatibility.
   */
  public function makeDecision($submission_id, array $decision_data) {
    $this->loggerFactory->get('avt_conference')
      ->warning('AbstractDecisionService::makeDecision() called but admin_decisions table has been removed.');
    return NULL;
  }

  /**
   * DEPRECATED: Get decision for submission.
   * Returns NULL for backward compatibility.
   */
  public function getDecision($submission_id) {
    return NULL;
  }

  /**
   * DEPRECATED: Get all decisions for submission.
   * Returns empty array for backward compatibility.
   */
  public function getAllDecisions($submission_id) {
    return [];
  }

  /**
   * DEPRECATED: Update decision.
   * Returns FALSE for backward compatibility.
   */
  public function updateDecision($decision_id, array $decision_data) {
    $this->loggerFactory->get('avt_conference')
      ->warning('AbstractDecisionService::updateDecision() called but admin_decisions table has been removed.');
    return FALSE;
  }

  /**
   * DEPRECATED: Create new version after revision request.
   * Returns NULL for backward compatibility.
   */
  public function createRevisionVersion($submission_id, $decision_id) {
    $this->loggerFactory->get('avt_conference')
      ->warning('AbstractDecisionService::createRevisionVersion() called but abstract_submissions table has been removed.');
    return NULL;
  }

  /**
   * DEPRECATED: Check if submission has decision.
   * Returns FALSE for backward compatibility.
   */
  public function hasDecision($submission_id) {
    return FALSE;
  }

  /**
   * DEPRECATED: Get decisions by conference.
   * Returns empty array for backward compatibility.
   */
  public function getConferenceDecisions($conference_id, $filters = []) {
    return [];
  }

  /**
   * DEPRECATED: Get decision statistics.
   * Returns default stats for backward compatibility.
   */
  public function getDecisionStatistics($conference_id) {
    return [
      'total' => 0,
      'accepted' => 0,
      'rejected' => 0,
      'pending' => 0,
    ];
  }

  /**
   * DEPRECATED: All other methods return NULL/FALSE/empty arrays.
   */
  public function __call($method, $args) {
    $this->loggerFactory->get('avt_conference')
      ->warning('AbstractDecisionService::@method() called but this service has been deprecated.', ['@method' => $method]);
    return NULL;
  }

}
