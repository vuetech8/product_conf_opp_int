<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Database\Connection;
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
    return 'avt_conference_delete_record_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $table = NULL, $id = NULL) {
    $this->table = $table;
    $this->id = $id;

    $primary_key = $this->getPrimaryKeyField($table);

    $form['info'] = [
      '#markup' => '<p><strong>Table:</strong> ' . $table . '</p>
        <p><strong>Record ID:</strong> ' . $id . '</p>
        <p class="warning-message">⚠️ This action cannot be undone!</p>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete this record?');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('avt_conference.database.view_table', ['table' => $this->table]);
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

      $this->messenger()->addStatus($this->t('Record has been deleted successfully.'));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error deleting record: @error', ['@error' => $e->getMessage()]));
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

  /**
   * Get primary key field for a table.
   */
  protected function getPrimaryKeyField($table) {
    $primary_keys = [
      'avt_conference_payment_transactions' => 'id',
      'avt_conference_attendance' => 'id',
      'avt_conference_abstract_reviews' => 'id',
      'avt_conference_abstract_submissions' => 'id',
      'avt_conference_abstract_status_history' => 'id',
      'avt_conference_admin_decisions' => 'id',
    ];

    return $primary_keys[$table] ?? 'id';
  }

}
