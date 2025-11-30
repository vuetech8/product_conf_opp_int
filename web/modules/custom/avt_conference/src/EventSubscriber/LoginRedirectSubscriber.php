<?php

namespace Drupal\avt_conference\EventSubscriber;

use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Redirects users to appropriate dashboards after login.
 */
class LoginRedirectSubscriber implements EventSubscriberInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Constructs a new LoginRedirectSubscriber.
   *
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   */
  public function __construct(AccountInterface $current_user) {
    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[KernelEvents::REQUEST][] = ['onRequest', 0];
    return $events;
  }

  /**
   * Redirects user after login based on their role.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   */
  public function onRequest(RequestEvent $event) {
    $request = $event->getRequest();
    $current_path = $request->getPathInfo();
    
    // Only redirect from user pages after login
    if (!$this->currentUser->isAuthenticated()) {
      return;
    }

    // Check if this is a redirect from login (user just logged in)
    $referer = $request->headers->get('referer');
    $is_from_login = $referer && (
      strpos($referer, '/user/login') !== FALSE ||
      strpos($referer, '/user/reset') !== FALSE
    );

    // Only redirect if coming from login or on user page
    if (!$is_from_login && $current_path !== '/user' && !preg_match('#^/user/\d+$#', $current_path)) {
      return;
    }

    // Don't redirect if already on a dashboard or specific user page
    if (strpos($current_path, '/admin') === 0 ||
        strpos($current_path, '/conference-admin') === 0 ||
        strpos($current_path, '/reviewer') === 0 ||
        strpos($current_path, '/participant') === 0 ||
        strpos($current_path, '/user/') === 0 && $current_path !== '/user') {
      return;
    }

    $roles = $this->currentUser->getRoles();
    $redirect_url = NULL;

    // Determine redirect based on user role (highest priority first)
    if (in_array('administrator', $roles)) {
      $redirect_url = Url::fromRoute('avt_conference.admin_dashboard')->toString();
    }
    elseif (in_array('conference_admin', $roles)) {
      $redirect_url = Url::fromRoute('avt_conference.conference_admin_dashboard')->toString();
    }
    elseif (in_array('reviewer', $roles)) {
      $redirect_url = Url::fromRoute('avt_conference.reviewer_dashboard')->toString();
    }
    elseif (in_array('participant', $roles)) {
      $redirect_url = Url::fromRoute('avt_conference.participant_dashboard')->toString();
    }
    elseif (in_array('authenticated', $roles)) {
      $redirect_url = Url::fromRoute('avt_conference.user_dashboard')->toString();
    }

    if ($redirect_url && $current_path !== $redirect_url) {
      $response = new RedirectResponse($redirect_url);
      $event->setResponse($response);
    }
  }

}
