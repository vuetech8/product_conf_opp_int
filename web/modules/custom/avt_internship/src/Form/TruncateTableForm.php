<?php

namespace Drupal\avt_internship\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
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
   * The table name.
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
    return 'avt_internship_truncate_table_confirm';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $table = NULL) {
    $this->table = $table;

    // Get record count
    $count = $this->database->select($table, 't')
      ->countQuery()
      ->execute()
      ->fetchField();

    $form['warning'] = [
      '#markup' => '<div class="messages messages--warning">
        <strong>⚠️ Warning:</strong> This action cannot be undone!<br>
        You are about to delete <strong>' . number_format($count) . '</strong> records from the <strong>' . $table . '</strong> table.
      </div>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to empty the @table table?', [
      '@table' => $this->table,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This will permanently delete all records from this table.');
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
    return $this->t('Yes, Empty Table');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $this->database->truncate($this->table)->execute();
      
      $this->messenger()->addStatus($this->t('Table @table has been emptied successfully.', [
        '@table' => $this->table,
      ]));

      $this->logger('avt_internship')->notice('Table @table truncated by user @user', [
        '@table' => $this->table,
        '@user' => $this->currentUser()->getAccountName(),
      ]);
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Error emptying table: @error', [
        '@error' => $e->getMessage(),
      ]));

      $this->logger('avt_internship')->error('Error truncating table @table: @error', [
        '@table' => $this->table,
        '@error' => $e->getMessage(),
      ]);
    }

    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
