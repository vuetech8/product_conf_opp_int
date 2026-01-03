<?php

namespace Drupal\avt_opportunity\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Url;

/**
 * Provides an 'Opportunity Dashboard Navigation' block.
 *
 * @Block(
 *   id = "opportunity_dashboard_block",
 *   admin_label = @Translation("Opportunity Dashboard Navigation"),
 *   category = @Translation("AVT Opportunity")
 * )
 */
class OpportunityDashboardBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $current_user = \Drupal::currentUser();
    $links = [];

    // Candidate Dashboard Link
    if ($current_user->hasPermission('access candidate dashboard')) {
      $links[] = [
        '#type' => 'link',
        '#title' => $this->t('🎓 Candidate Dashboard'),
        '#url' => Url::fromRoute('avt_opportunity.candidate_dashboard'),
        '#attributes' => [
          'class' => ['btn', 'btn-primary', 'btn-block', 'mb-2'],
        ],
      ];
    }

    // Opportunity Admin Dashboard Link
    if ($current_user->hasPermission('access opportunity admin dashboard')) {
      $links[] = [
        '#type' => 'link',
        '#title' => $this->t('🎯 Opportunity Admin Dashboard'),
        '#url' => Url::fromRoute('avt_opportunity.opportunity_admin_dashboard'),
        '#attributes' => [
          'class' => ['btn', 'btn-success', 'btn-block', 'mb-2'],
        ],
      ];
    }

    // Admin Management Link
    if ($current_user->hasPermission('administer content')) {
      $links[] = [
        '#type' => 'link',
        '#title' => $this->t('💼 Opportunity Management'),
        '#url' => Url::fromRoute('avt_opportunity.admin_dashboard'),
        '#attributes' => [
          'class' => ['btn', 'btn-info', 'btn-block', 'mb-2'],
        ],
      ];
    }

    if (empty($links)) {
      return [];
    }

    return [
      '#theme' => 'item_list',
      '#items' => $links,
      '#attributes' => [
        'class' => ['opportunity-dashboard-nav', 'list-unstyled'],
      ],
      '#cache' => [
        'contexts' => ['user.permissions'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    // Show block if user has any dashboard permission
    if ($account->hasPermission('access candidate dashboard') ||
        $account->hasPermission('access opportunity admin dashboard') ||
        $account->hasPermission('administer content')) {
      return AccessResult::allowed();
    }
    return AccessResult::forbidden();
  }

}
