<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for truncating a database table.
 */
class TruncateTableForm extends ConfirmFormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The table name.
   *
   * @var string
   */
  protected $tableName;

  /**
   * Constructs a TruncateTableForm object.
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
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_opportunity_truncate_table_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to empty the table %table?', [
      '%table' => $this->tableName,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    $count = $this->database->select($this->tableName, 't')
      ->countQuery()
      ->execute()
      ->fetchField();

    return $this->t('This will permanently delete all @count records from this table. This action cannot be undone.', [
      '@count' => $count,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('avt_opportunity.database.list');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Empty Table');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $table = NULL) {
    $this->tableName = $table;

    // Validate table name
    $valid_tables = [
      'avt_post_applying_config',
      'avt_post_candidate_applications',
      'avt_post_department_faculty',
      'avt_post_review_cycles',
      'avt_opportunity_reference_approvals',
    ];

    if (!in_array($table, $valid_tables)) {
      $this->messenger()->addError($this->t('Invalid table name.'));
      return [];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $this->database->truncate($this->tableName)->execute();
      $this->messenger()->addStatus($this->t('Table %table has been emptied successfully.', [
        '%table' => $this->tableName,
      ]));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Failed to empty table: @error', [
        '@error' => $e->getMessage(),
      ]));
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
