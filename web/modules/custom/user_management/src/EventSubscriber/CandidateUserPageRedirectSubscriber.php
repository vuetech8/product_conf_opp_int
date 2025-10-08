<?php

namespace Drupal\user_management\EventSubscriber;

use Drupal\Core\EventSubscriber\HttpExceptionSubscriberBase;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber to redirect candidates from /user to dashboard.
 */
class CandidateUserPageRedirectSubscriber implements EventSubscriberInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Constructs a new CandidateUserPageRedirectSubscriber object.
   */
  public function __construct(AccountProxyInterface $current_user) {
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      KernelEvents::REQUEST => ['onRequest', 50],
    ];
  }

  /**
   * Handles the request event.
   */
  public function onRequest(RequestEvent $event) {
    $request = $event->getRequest();
    $path = $request->getPathInfo();

    // Check if this is the /user page and user is authenticated
    if (($path === '/user' || $path === '/user/') && $this->currentUser->isAuthenticated()) {
      // Load full user entity to check roles
      $user = \Drupal\user\Entity\User::load($this->currentUser->id());
      
      if ($user && $user->hasRole('candidate')) {
        $response = new RedirectResponse('/user/dashboard');
        $event->setResponse($response);
      }
    }
  }

}