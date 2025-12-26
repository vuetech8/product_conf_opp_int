<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a confirmation form for truncating a database table.
 */
class TruncateTableForm extends ConfirmFormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The table to truncate.
   *
   * @var string
   */
  protected $table;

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
    return 'avt_conference_truncate_table_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $table = NULL) {
    $this->table = $table;
    
    $count = $this->database->select($table, 't')
      ->countQuery()
      ->execute()
      ->fetchField();

    $form['info'] = [
      '#markup' => '<p><strong>Table:</strong> ' . $table . '</p>
        <p><strong>Current Records:</strong> ' . $count . '</p>
        <p class="warning-message">⚠️ This action will permanently delete all ' . $count . ' records from this table and cannot be undone!</p>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to empty this table?');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('avt_conference.database.list');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $this->database->truncate($this->table)->execute();
      $this->messenger()->addStatus($this->t('Table @table has been emptied successfully.', ['@table' => $this->table]));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error emptying table: @error', ['@error' => $e->getMessage()]));
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
