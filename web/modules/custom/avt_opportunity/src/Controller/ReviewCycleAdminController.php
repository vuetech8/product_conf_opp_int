<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin controller for review cycle management.
 */
class ReviewCycleAdminController extends ControllerBase {

  /**
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * @var \Drupal\avt_opportunity\Service\ReviewCycleService
   */
  protected $reviewCycleService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->postConfigService = $container->get('avt_opportunity.post_config');
    $instance->reviewCycleService = $container->get('avt_opportunity.review_cycle');
    return $instance;
  }

  /**
   * Overview of review cycles per post.
   */
  public function overview() {
    $build = [];

    $posts = $this->postConfigService->getAllPosts();
    if (empty($posts)) {
      $build['empty'] = [
        '#markup' => '<div class="alert alert-info">' . $this->t('No posts found. Create a post configuration first.') . '</div>',
      ];
      return $build;
    }

    $header = [
      $this->t('Post'),
      $this->t('Mode'),
      $this->t('Cycles'),
      $this->t('Operations'),
    ];

    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['mb-3']],
    ];
    $build['actions']['add'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Cycle'),
      '#url' => Url::fromRoute('avt_opportunity.review_cycle_add'),
      '#attributes' => ['class' => ['btn', 'btn-primary', 'btn-sm']],
    ];

    $rows = [];
    foreach ($posts as $post) {
      $cycles = $this->reviewCycleService->getCyclesByPost($post['id']);
      $cycle_links = [];
      foreach ($cycles as $cycle) {
        $cycle_links[] = $cycle['cycle_name'] . ' (' . $cycle['status'] . ') [' .
          Link::fromTextAndUrl($this->t('View'), Url::fromRoute('avt_opportunity.review_cycle_view', ['cycle_id' => $cycle['id']]))->toString() . ' | ' .
          Link::fromTextAndUrl($this->t('Edit'), Url::fromRoute('avt_opportunity.review_cycle_edit', ['cycle_id' => $cycle['id']]))->toString() . ' | ' .
          Link::fromTextAndUrl($this->t('Delete'), Url::fromRoute('avt_opportunity.review_cycle_delete', ['cycle_id' => $cycle['id']]))->toString()
          . ']';
      }

      $ops = [
        Link::fromTextAndUrl($this->t('Generate Quarterly'), Url::fromRoute('avt_opportunity.review_cycle_generate', ['post_id' => $post['id']]))->toString(),
        Link::fromTextAndUrl($this->t('Add Cycle'), Url::fromRoute('avt_opportunity.review_cycle_add'))->toString(),
      ];

      $rows[] = [
        $post['post_title'],
        ucfirst($post['post_mode']),
        empty($cycle_links) ? $this->t('None') : implode('<br>', $cycle_links),
        ['data' => ['#markup' => implode(' | ', $ops)]],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped', 'table-sm']],
    ];

    return $build;
  }

  /**
   * Generate quarterly cycles for a post.
   */
  public function generate($post_id) {
    $post = $this->postConfigService->getPostConfig($post_id);
    if (!$post) {
      $this->messenger()->addError($this->t('Post configuration not found.'));
      return $this->redirect('avt_opportunity.review_cycles_overview');
    }

    $created = $this->reviewCycleService->generateQuarterlyCycles($post_id);
    if ($created) {
      $this->messenger()->addStatus($this->t('Generated @count quarterly cycles for @title.', [
        '@count' => $created,
        '@title' => $post['post_title'],
      ]));
    }
    else {
      $this->messenger()->addWarning($this->t('No new cycles generated (they may already exist).'));
    }

    return $this->redirect('avt_opportunity.review_cycles_overview');
  }

  /**
   * Delete a review cycle.
   */
  public function delete($cycle_id) {
    // Handled by confirm form; keep method for backward compatibility.
    return $this->redirect('avt_opportunity.review_cycles_overview');
  }

  /**
   * View applications for a specific cycle.
   */
  public function viewCycle($cycle_id) {
    $cycle = $this->reviewCycleService->getCycle($cycle_id);
    if (!$cycle) {
      $this->messenger()->addError($this->t('Review cycle not found.'));
      return $this->redirect('avt_opportunity.review_cycles_overview');
    }

    $post = $this->postConfigService->getPostConfig($cycle['post_config_id']);
    $applications = $this->reviewCycleService->getCycleApplications($cycle_id);

    $header = [
      $this->t('Candidate'),
      $this->t('Email'),
      $this->t('Department'),
      $this->t('Faculty'),
      $this->t('Status'),
      $this->t('Applied On'),
      $this->t('Submission ID'),
    ];

    $rows = [];
    foreach ($applications as $app) {
      $candidate = \Drupal\user\Entity\User::load($app['candidate_uid']);
      $candidate_name = $candidate ? $candidate->getDisplayName() : $this->t('Unknown');
      $candidate_email = $candidate ? $candidate->getEmail() : '';

      $faculty_name = $this->t('N/A');
      if (!empty($app['faculty_uid'])) {
        $faculty = \Drupal\user\Entity\User::load($app['faculty_uid']);
        if ($faculty) {
          $faculty_name = $faculty->getDisplayName();
        }
      }

      $dept_name = $this->t('N/A');
      if (!empty($app['department_tid'])) {
        $dept_term = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->load($app['department_tid']);
        if ($dept_term) {
          $dept_name = $dept_term->getName();
        }
      }

      $rows[] = [
        $candidate_name,
        $candidate_email,
        $dept_name,
        $faculty_name,
        $app['application_status'],
        date('M j, Y g:i A', $app['applied_at']),
        $app['submission_id'],
      ];
    }

    $build = [];
    $build['title'] = [
      '#markup' => '<h2>' . $this->t('Cycle: @cycle for @post', [
        '@cycle' => $cycle['cycle_name'],
        '@post' => $post ? $post['post_title'] : $this->t('Unknown post'),
      ]) . '</h2>',
    ];

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#attributes' => ['class' => ['table', 'table-striped', 'table-sm']],
      '#empty' => $this->t('No applications in this cycle.'),
    ];

    return $build;
  }

}
