<?php

namespace Drupal\faculty_sync\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class FacultyLoginRedirectSubscriber implements EventSubscriberInterface {

  protected $currentUser;
  protected $requestStack;
  protected $entityTypeManager;

  public function __construct(AccountProxyInterface $current_user, RequestStack $request_stack, EntityTypeManagerInterface $entity_type_manager) {
    $this->currentUser = $current_user;
    $this->requestStack = $request_stack;
    $this->entityTypeManager = $entity_type_manager;
  }

  public function onKernelRequest(RequestEvent $event) {
    $request = $this->requestStack->getCurrentRequest();
    $session = $request->getSession();
    $path = $request->getPathInfo();

    // Redirect after login
    if ($session->has('faculty_login_redirect')) {
      $session->remove('faculty_login_redirect');
      if ($this->currentUser->isAuthenticated() && in_array('faculty', $this->currentUser->getRoles())) {
        $redirect_url = $this->getFacultyProfileEditUrl();
        $event->setResponse(new RedirectResponse($redirect_url));
        return;
      }
    }

    // Always redirect /user or /user/UID for faculty
    if (
      $this->currentUser->isAuthenticated() &&
      in_array('faculty', $this->currentUser->getRoles()) &&
      preg_match('#^/user(/\d+)?$#', $path)
    ) {
      $redirect_url = $this->getFacultyProfileEditUrl();
      $event->setResponse(new RedirectResponse($redirect_url));
      return;
    }
  }

  /**
   * Get the edit URL for the current faculty user's profile.
   *
   * @return string
   *   The URL to redirect to.
   */
  private function getFacultyProfileEditUrl(): string {
    try {
      // Query for faculty profile node where the user field matches current user
      $node_storage = $this->entityTypeManager->getStorage('node');
      $query = $node_storage->getQuery()
        ->condition('type', 'faculty_profile')
        ->condition('field_api_user', $this->currentUser->id())
        ->accessCheck(FALSE)
        ->range(0, 1);
      
      $nids = $query->execute();
      
      if (!empty($nids)) {
        $nid = reset($nids);
        return "/node/{$nid}/edit";
      }
    } catch (\Exception $e) {
      // Log the error but don't break the redirect
      \Drupal::logger('faculty_sync')->error('Error finding faculty profile: @message', ['@message' => $e->getMessage()]);
    }
    
    // Fallback to admin area if profile not found
    return '/admin';
  }

  public static function getSubscribedEvents() {
    return [
      KernelEvents::REQUEST => ['onKernelRequest', 32],
    ];
  }
}
