<?php

namespace Drupal\avt_opportunity\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for deleting a single database record.
 */
class DeleteRecordForm extends ConfirmFormBase {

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
   * The record ID.
   *
   * @var int
   */
  protected $recordId;

  /**
   * Constructs a DeleteRecordForm object.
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
    return 'avt_opportunity_delete_record_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete record #@id from %table?', [
      '@id' => $this->recordId,
      '%table' => $this->tableName,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This action cannot be undone.');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return Url::fromRoute('avt_opportunity.database.view_table', ['table' => $this->tableName]);
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Delete');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $table = NULL, $id = NULL) {
    $this->tableName = $table;
    $this->recordId = $id;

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

    // Check if record exists
    $exists = $this->database->select($table, 't')
      ->fields('t', ['id'])
      ->condition('id', $id)
      ->execute()
      ->fetchField();

    if (!$exists) {
      $this->messenger()->addError($this->t('Record not found.'));
      return [];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $this->database->delete($this->tableName)
        ->condition('id', $this->recordId)
        ->execute();

      $this->messenger()->addStatus($this->t('Record #@id has been deleted from %table.', [
        '@id' => $this->recordId,
        '%table' => $this->tableName,
      ]));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Failed to delete record: @error', [
        '@error' => $e->getMessage(),
      ]));
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
