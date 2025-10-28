<?php

namespace Drupal\user_management\EventSubscriber;

use Drupal\Core\EventSubscriber\HttpExceptionSubscriberBase;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber to redirect participants from /user to dashboard.
 */
class ParticipantUserPageRedirectSubscriber implements EventSubscriberInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Constructs a new ParticipantUserPageRedirectSubscriber object.
   */
  public function __construct(AccountProxyInterface $current_user) {
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[KernelEvents::REQUEST][] = ['checkForRedirection'];
    return $events;
  }

  /**
   * This method is called when the KernelEvents::REQUEST event is dispatched.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The dispatched event.
   */
  public function checkForRedirection(RequestEvent $event) {
    $request = $event->getRequest();
    
    // Only act on the main request, not sub-requests
    if (!$event->isMainRequest()) {
      return;
    }
    
    // Check if user is on /user page
    if ($request->getPathInfo() === '/user') {
      $user = \Drupal\user\Entity\User::load($this->currentUser->id());
      
      // Redirect participants to their dashboard instead of default user page
      if ($user && $user->hasRole('participant')) {
        $response = new RedirectResponse('/user/dashboard');
        $event->setResponse($response);
      }
    }
  }

}