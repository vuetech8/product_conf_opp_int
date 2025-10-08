<?php

namespace Drupal\user_management\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\EventSubscriber\HttpExceptionSubscriberBase;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber to check webform submissions and redirect if already submitted.
 */
class WebformSubmissionCheckSubscriber implements EventSubscriberInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * Constructs a new WebformSubmissionCheckSubscriber object.
   */
  public function __construct(AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager, MessengerInterface $messenger, RouteMatchInterface $route_match) {
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->routeMatch = $route_match;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      KernelEvents::REQUEST => ['onRequest', 100],
    ];
  }

  /**
   * Handles the request event.
   */
  public function onRequest(RequestEvent $event) {
    $request = $event->getRequest();
    $path = $request->getPathInfo();

    // Check if this is a job application webform page
    if (strpos($path, '/form/job-application') === 0 && $this->currentUser->isAuthenticated()) {
      $webform_id = str_replace('/form/', '', $path);
      
      // Check if user has already submitted this webform
      $storage = $this->entityTypeManager->getStorage('webform_submission');
      $query = $storage->getQuery()
        ->accessCheck(TRUE)
        ->condition('webform_id', $webform_id)
        ->condition('uid', $this->currentUser->id())
        ->condition('completed', 0, '>');
      
      $existing_submissions = $query->execute();
      
      if (!empty($existing_submissions)) {
        $this->messenger->addStatus('You have already submitted this application. You can view your submission details in your dashboard.');
        
        $response = new RedirectResponse('/user/dashboard');
        $event->setResponse($response);
      }
    }
  }

}