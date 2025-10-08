<?php

namespace Drupal\user_management\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\user_management\Service\ApplicationTrackerService;
use Drupal\user_management\Service\JobService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Controller for user dashboard functionality.
 */
class UserDashboardController extends ControllerBase {

  /**
   * The application tracker service.
   *
   * @var \Drupal\user_management\Service\ApplicationTrackerService
   */
  protected $applicationTracker;

  /**
   * The job service.
   *
   * @var \Drupal\user_management\Service\JobService
   */
  protected $jobService;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs a new UserDashboardController object.
   *
   * @param \Drupal\user_management\Service\ApplicationTrackerService $application_tracker
   *   The application tracker service.
   * @param \Drupal\user_management\Service\JobService $job_service
   *   The job service.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(ApplicationTrackerService $application_tracker, JobService $job_service, RequestStack $request_stack) {
    $this->applicationTracker = $application_tracker;
    $this->jobService = $job_service;
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('user_management.application_tracker'),
      $container->get('user_management.job_service'),
      $container->get('request_stack')
    );
  }

  /**
   * Display the main dashboard.
   */
  public function dashboard() {
    // Get current user and ensure they're logged in
    $current_user = $this->currentUser();
    
    // Double-check authentication (though route should handle this)
    if ($current_user->isAnonymous()) {
      \Drupal::messenger()->addError('Please log in to access your dashboard.');
      return $this->redirect('user.login');
    }
    
    // Load full user entity to check roles properly
    $user = \Drupal\user\Entity\User::load($current_user->id());
    
    // Debug: Log user roles for debugging
    $user_roles = $user->getRoles();
    \Drupal::logger('user_management')->notice('Dashboard access attempt: User @user (ID: @uid) has roles: @roles', [
      '@user' => $user->getAccountName(),
      '@uid' => $user->id(),
      '@roles' => implode(', ', $user_roles)
    ]);
    
    // Check if user has candidate role or is admin (more permissive check)
    $has_access = $user->hasRole('candidate') || $user->hasRole('administrator') || $user->hasRole('authenticated');
    
    if (!$has_access) {
      \Drupal::messenger()->addError('You do not have permission to access the dashboard. Your roles: ' . implode(', ', $user_roles));
      return $this->redirect('<front>');
    }
    
    // Check for welcome message from login
    $tempstore = \Drupal::service('tempstore.private')->get('user_management');
    $welcome_message = $tempstore->get('login_welcome_message');
    if ($welcome_message) {
      \Drupal::messenger()->addStatus($welcome_message);
      $tempstore->delete('login_welcome_message');
    }
    
    // Get recent job applications
    $recent_applications = $this->applicationTracker->getUserApplications($current_user->id(), 5);
    
    // Get available jobs
    $available_jobs = $this->jobService->getAvailableJobs(10);
    
    // Get base URL for dynamic domain
    $request = $this->requestStack->getCurrentRequest();
    $base_url = $request->getSchemeAndHttpHost();

    $build = [
      '#theme' => 'user_dashboard_simple',
      '#user' => $current_user,
      '#recent_applications' => $recent_applications,
      '#available_jobs' => $available_jobs,
      '#base_url' => $base_url,
      '#cache' => [
        'contexts' => ['user'],
        'tags' => ['user:' . $current_user->id()],
      ],
    ];

    return $build;
  }

  /**
   * Test method to verify routing is working.
   */
  public function test() {
    return [
      '#markup' => '<h1>Test Dashboard Route Working!</h1><p>This route is accessible without login.</p>',
    ];
  }

  /**
   * Display user profile management page.
   */
  public function profile() {
    $current_user = $this->currentUser();
    
    // Check authentication
    if ($current_user->isAnonymous()) {
      $this->messenger()->addError('Please log in to access your profile.');
      return $this->redirect('user.login');
    }

    // Load full user entity
    $user = \Drupal\user\Entity\User::load($current_user->id());
    
    // Check if user has candidate role or is admin
    if (!$user->hasRole('candidate') && !$user->hasRole('administrator')) {
      $this->messenger()->addError('You do not have permission to access this page.');
      return $this->redirect('<front>');
    }

    // Load the profile management form
    $form = \Drupal::formBuilder()->getForm('Drupal\user_management\Form\ProfileManagementForm');
    
    $build = [
      '#theme' => 'profile_management_page',
      '#form' => $form,
      '#user' => $user,
      '#cache' => [
        'contexts' => ['user'],
        'tags' => ['user:' . $current_user->id()],
      ],
    ];

    return $build;
  }

  /**
   * Display user's job applications.
   */
  public function applications() {
    $current_user = $this->currentUser();
    
    // Get all applications for this user
    $applications = $this->applicationTracker->getUserApplications($current_user->id());
    
    $build = [
      '#theme' => 'user_applications',
      '#user' => $current_user,
      '#applications' => $applications,
      '#cache' => [
        'contexts' => ['user'],
        'tags' => ['user:' . $current_user->id()],
      ],
    ];

    return $build;
  }

}