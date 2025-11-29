<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\avt_conference\Service\ConferenceService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Controller for user dashboard functionality.
 */
class UserDashboardController extends ControllerBase {

  /**
   * The conference service.
   *
   * @var \Drupal\avt_conference\Service\ConferenceService
   */
  protected $conferenceService;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs a new UserDashboardController object.
   *
   * @param \Drupal\avt_conference\Service\ConferenceService $conference_service
   *   The conference service.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(ConferenceService $conference_service, RequestStack $request_stack) {
    $this->conferenceService = $conference_service;
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.conference_service'),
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
    \Drupal::logger('avt_conference')->notice('Dashboard access attempt: User @user (ID: @uid) has roles: @roles', [
      '@user' => $user->getAccountName(),
      '@uid' => $user->id(),
      '@roles' => implode(', ', $user_roles)
    ]);
    
    // Check if user has participant role or is admin (more permissive check)
    $has_access = $user->hasRole('participant') || $user->hasRole('administrator') || $user->hasRole('authenticated');
    
    if (!$has_access) {
      \Drupal::messenger()->addError('You do not have permission to access the dashboard. Your roles: ' . implode(', ', $user_roles));
      return $this->redirect('<front>');
    }
    
    // Check for welcome message from login
    $tempstore = \Drupal::service('tempstore.private')->get('avt_conference');
    $welcome_message = $tempstore->get('login_welcome_message');
    if ($welcome_message) {
      \Drupal::messenger()->addStatus($welcome_message);
      $tempstore->delete('login_welcome_message');
    }
    
    // Get conference submissions and stats
    $conference_submissions = $this->conferenceService->getUserConferenceSubmissions($current_user->id(), 5);
    $conference_stats = $this->conferenceService->getUserConferenceStats($current_user->id());
    
    // Get available conferences
    $available_conferences = $this->conferenceService->getAvailableConferences(10);
    
    // Get base URL for dynamic domain
    $request = $this->requestStack->getCurrentRequest();
    $base_url = $request->getSchemeAndHttpHost();

    // Build dashboard with conference data
    $build = [
      '#theme' => 'user_dashboard_simple',
      '#user' => $current_user,
      '#recent_applications' => $conference_submissions,
      '#available_jobs' => $available_conferences,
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
    
    // Check if user has participant role or is admin
    if (!$user->hasRole('participant') && !$user->hasRole('administrator')) {
      $this->messenger()->addError('You do not have permission to access this page.');
      return $this->redirect('<front>');
    }

    // Load the profile management form
    $form = \Drupal::formBuilder()->getForm('Drupal\avt_conference\Form\ProfileManagementForm');
    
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
   * Display user's conference submissions.
   */
  public function applications() {
    $current_user = $this->currentUser();
    
    // Get all conference submissions for this user
    $submissions = $this->conferenceService->getUserConferenceSubmissions($current_user->id());
    
    $build = [
      '#theme' => 'user_applications',
      '#user' => $current_user,
      '#applications' => $submissions,
      '#cache' => [
        'contexts' => ['user'],
        'tags' => ['user:' . $current_user->id()],
      ],
    ];

    return $build;
  }

  /**
   * Display conference-specific dashboard for a user.
   */
  public function conferenceDashboard($node) {
    $current_user = $this->currentUser();
    
    // Check if user is logged in
    if ($current_user->isAnonymous()) {
      \Drupal::messenger()->addError('Please log in to access this page.');
      return $this->redirect('user.login');
    }
    
    // Load the conference node
    if (!$node || $node->bundle() !== 'conference') {
      \Drupal::messenger()->addError('Conference not found.');
      return $this->redirect('avt_conference.dashboard');
    }
    
    // Get conference details and forms
    $conference_details = $this->conferenceService->getConferenceDetails($node);
    $available_forms = $this->conferenceService->getConferenceForms($node);
    $user_submissions = $this->conferenceService->getUserConferenceSubmissionsForConference($current_user->id(), 50, $node->id());
    
    // Filter submissions for this specific conference
    $conference_submissions = array_filter($user_submissions, function($submission) use ($node) {
      return $submission['conference_id'] == $node->id();
    });
    
    $build = [
      '#theme' => 'conference_dashboard',
      '#user' => $current_user,
      '#conference' => $conference_details,
      '#available_forms' => $available_forms,
      '#user_submissions' => $conference_submissions,
      '#cache' => [
        'contexts' => ['user', 'route'],
        'tags' => ['node:' . $node->id(), 'user:' . $current_user->id()],
      ],
    ];

    return $build;
  }

}