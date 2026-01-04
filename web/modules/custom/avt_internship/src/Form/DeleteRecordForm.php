<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a confirmation form for deleting a database record.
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
  protected $table;

  /**
   * The record ID.
   *
   * @var int
   */
  protected $id;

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
    return 'avt_internship_delete_record_confirm';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $table = NULL, $id = NULL) {
    $this->table = $table;
    $this->id = $id;

    // Get record data
    $primary_key = $this->getPrimaryKeyField($table);
    $record = $this->database->select($table, 't')
      ->fields('t')
      ->condition($primary_key, $id)
      ->execute()
      ->fetchAssoc();

    if (!$record) {
      $this->messenger()->addError($this->t('Record not found.'));
      $form_state->setRedirectUrl(new Url('avt_internship.database.view_table', ['table' => $table]));
      return $form;
    }

    $form['record_info'] = [
      '#markup' => '<div class="record-preview">
        <h3>Record Details:</h3>
        <pre>' . print_r($record, TRUE) . '</pre>
      </div>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete record #@id from @table?', [
      '@id' => $this->id,
      '@table' => $this->table,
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
    return new Url('avt_internship.database.view_table', ['table' => $this->table]);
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
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $primary_key = $this->getPrimaryKeyField($this->table);
      
      $this->database->delete($this->table)
        ->condition($primary_key, $this->id)
        ->execute();
      
      $this->messenger()->addStatus($this->t('Record #@id has been deleted from @table.', [
        '@id' => $this->id,
        '@table' => $this->table,
      ]));

      $this->logger('avt_internship')->notice('Deleted record @id from table @table by user @user', [
        '@id' => $this->id,
        '@table' => $this->table,
        '@user' => $this->currentUser()->getAccountName(),
      ]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error deleting record: @error', [
        '@error' => $e->getMessage(),
      ]));

      $this->logger('avt_internship')->error('Error deleting record @id from @table: @error', [
        '@id' => $this->id,
        '@table' => $this->table,
        '@error' => $e->getMessage(),
      ]);
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

  /**
   * Get primary key field for a table.
   */
  protected function getPrimaryKeyField($table) {
    $primary_keys = [
      'avt_internship_reference_approvals' => 'id',
      'avt_internship_documents' => 'id',
      'avt_internship_offer_tracking' => 'id',
      'avt_internship_faculty_reviews' => 'id',
      'avt_internship_topic_submissions' => 'id',
      'avt_internship_submission_periods' => 'period_id',
      'avt_internship_activity_log' => 'id',
    ];

    return $primary_keys[$table] ?? 'id';
  }

}
