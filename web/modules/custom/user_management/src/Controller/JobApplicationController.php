<?php

namespace Drupal\user_management\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\webform\Entity\Webform;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Controller for job application functionality.
 */
class JobApplicationController extends ControllerBase {

  /**
   * The job service.
   *
   * @var \Drupal\user_management\Service\JobService
   */
  protected $jobService;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->jobService = $container->get('user_management.job_service');
    return $instance;
  }

  /**
   * Displays job details and application options.
   */
  public function jobDetails($node_id) {
    try {
      $node = Node::load($node_id);
      
      if (!$node || $node->bundle() !== 'news') {
        throw new NotFoundHttpException();
      }

      // Check if user has access to view this node
      if (!$node->access('view')) {
        throw new AccessDeniedHttpException();
      }

      // Get available webforms for this job type
      $webforms = $this->jobService->getJobWebforms();
      
      $build = [
        '#theme' => 'job_details',
        '#node' => $node,
        '#webforms' => $webforms,
        '#cache' => [
          'tags' => $node->getCacheTags(),
        ],
      ];

      return $build;
      
    } catch (\Exception $e) {
      // Log the error for debugging
      \Drupal::logger('user_management')->error('Error loading job details: @message', ['@message' => $e->getMessage()]);
      
      // Show user-friendly error
      $this->messenger()->addError($this->t('Unable to load job details. Please try again later.'));
      return $this->redirect('user_management.dashboard');
    }
  }

  /**
   * Handles job application through webform.
   */
  public function applyJob($node_id, $webform_id) {
    $current_user = $this->currentUser();
    
    if (!$current_user->isAuthenticated()) {
      return $this->redirect('user.login');
    }

    $node = Node::load($node_id);
    $webform = Webform::load($webform_id);
    
    if (!$node || !$webform) {
      throw new NotFoundHttpException();
    }

    // Check if user already applied
    $application_tracker = \Drupal::service('user_management.application_tracker');
    $existing_application = $application_tracker->hasUserApplied($current_user->id(), $webform_id, $node_id);
    
    if ($existing_application) {
      $this->messenger()->addWarning($this->t('You have already applied for this position.'));
      return $this->redirect('user_management.dashboard');
    }

    // Redirect directly to webform URL with context
    $webform_url = '/form/' . $webform_id;
    $url = Url::fromUserInput($webform_url, [
      'query' => [
        'job_node' => $node_id,
        'source' => 'job_application',
      ],
    ]);

    return new RedirectResponse($url->toString());
  }
}