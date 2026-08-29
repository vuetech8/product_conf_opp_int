<?php

namespace Drupal\avt_opportunity\EventSubscriber;

use Drupal\Core\Routing\UrlGeneratorInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\user\UserInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Keeps candidate account navigation inside the candidate portal.
 */
class CandidatePortalRedirectSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a CandidatePortalRedirectSubscriber object.
   */
  public function __construct(
    protected AccountProxyInterface $currentUser,
    protected UrlGeneratorInterface $urlGenerator,
  ) {}

  /**
   * Redirects a candidate's raw account page to the dashboard.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest() || $this->currentUser->isAnonymous() || !$this->currentUser->hasRole('candidate')) {
      return;
    }

    $request = $event->getRequest();
    if ($request->attributes->get('_route') !== 'entity.user.canonical') {
      return;
    }

    $route_user = $request->attributes->get('user');
    $route_uid = (int) ($route_user instanceof UserInterface ? $route_user->id() : $route_user);

    if ($route_uid === (int) $this->currentUser->id()) {
      $dashboard_url = $this->urlGenerator->generate('avt_opportunity.candidate_dashboard');
      $event->setResponse(new RedirectResponse($dashboard_url));
      $event->stopPropagation();
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Run after routing and parameter conversion so the {user} parameter is
    // consistently available as a user entity.
    return [KernelEvents::REQUEST => ['onRequest', 0]];
  }

}
