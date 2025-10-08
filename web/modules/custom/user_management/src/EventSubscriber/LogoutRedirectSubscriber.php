<?php

namespace Drupal\user_management\EventSubscriber;

use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber for handling logout redirects.
 */
class LogoutRedirectSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[KernelEvents::REQUEST][] = array('checkLogoutRedirect', 30);
    return $events;
  }

  /**
   * Check if we need to handle logout redirect.
   */
  public function checkLogoutRedirect(RequestEvent $event) {
    $request = $event->getRequest();
    
    // Check if this is a logout request
    if ($request->getPathInfo() === '/user/logout') {
      // Store the logout intent in session
      $session = $request->getSession();
      $session->set('user_management_logout_redirect', true);
    }
    
    // Check if we're on the home page after logout
    if ($request->getPathInfo() === '/' || $request->getPathInfo() === '/node/1') {
      $session = $request->getSession();
      if ($session->get('user_management_logout_redirect')) {
        $session->remove('user_management_logout_redirect');
        
        // Add logout message
        \Drupal::messenger()->addStatus('You have been logged out successfully.');
        
        // Redirect to login page
        $login_url = Url::fromRoute('user.login')->toString();
        $response = new TrustedRedirectResponse($login_url);
        $event->setResponse($response);
      }
    }
  }

}