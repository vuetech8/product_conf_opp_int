<?php

namespace Drupal\avt_conference\Entity;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;

/**
 * Provides a listing of Payment Gateway configurations.
 */
class PaymentGatewayConfigListBuilder extends ConfigEntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['label'] = $this->t('Label');
    $header['id'] = $this->t('Machine name');
    $header['gateway_type'] = $this->t('Gateway Type');
    $header['currency'] = $this->t('Currency');
    $header['test_mode'] = $this->t('Test Mode');
    $header['status'] = $this->t('Status');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity) {
    /** @var \Drupal\avt_conference\Entity\PaymentGatewayConfig $entity */
    $row['label'] = $entity->label();
    $row['id'] = $entity->id();
    $row['gateway_type'] = ucfirst($entity->getGatewayType());
    $row['currency'] = $entity->getCurrency();
    $row['test_mode'] = $entity->isTestMode() ? $this->t('Yes') : $this->t('No');
    $row['status'] = $entity->status() ? $this->t('Enabled') : $this->t('Disabled');
    return $row + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function getDefaultOperations(EntityInterface $entity) {
    $operations = parent::getDefaultOperations($entity);
    
    // Add test transaction operation
    if ($entity->access('update') && $entity->hasLinkTemplate('test-form')) {
      $operations['test'] = [
        'title' => $this->t('Test'),
        'weight' => 20,
        'url' => $entity->toUrl('test-form'),
      ];
    }
    
    return $operations;
  }

}
