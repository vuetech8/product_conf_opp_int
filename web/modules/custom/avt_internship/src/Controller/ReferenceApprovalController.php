<?php

namespace Drupal\avt_internship\Controller;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for reference approval access control.
 */
class ReferenceApprovalController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs a ReferenceApprovalController object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Checks access for the reference approval form.
   *
   * @param string $token
   *   The approval token.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function access($token) {
    // Validate token exists and is not expired
    $query = $this->database->select('avt_internship_reference_approvals', 'ara');
    $query->fields('ara', ['id', 'status', 'token_expires_at']);
    $query->condition('ara.approval_token', $token);
    $record = $query->execute()->fetchAssoc();

    if (!$record) {
      return AccessResult::forbidden('Invalid approval token.');
    }

    // Check if token is expired
    if ($record['token_expires_at'] < time()) {
      return AccessResult::forbidden('This approval link has expired.');
    }

    // Allow access if token is valid and not expired
    return AccessResult::allowed();
  }

  /**
   * Thank you page after successful reference approval submission.
   *
   * @return array
   *   Render array for the thank you page.
   */
  public function thankYou() {
    return [
      '#theme' => 'reference_approval_thank_you',
      '#cache' => [
        'max-age' => 0,
      ],
    ];
  }

}
