<?php

namespace Drupal\avt_conference\EventSubscriber;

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
      'webform.submission.insert' => ['onWebformSubmit'],
    ];
  }

  /**
   * Handles the request event.
   */
  public function onRequest(RequestEvent $event) {
    $request = $event->getRequest();
    $route_name = $this->routeMatch->getRouteName();
    
    // Redirect from webform confirmation page to conference details
    if ($route_name === 'entity.webform.confirmation') {
      $query_params = $request->query->all();
      $webform_id = $this->routeMatch->getParameter('webform');
      
      if ($webform_id) {
        // Check if this is a conference-related webform
        $webform = $this->entityTypeManager->getStorage('webform')->load($webform_id);
        
        if ($webform) {
          // Get the most recent submission for this user
          $submission_storage = $this->entityTypeManager->getStorage('webform_submission');
          $query = $submission_storage->getQuery()
            ->condition('webform_id', $webform_id)
            ->condition('uid', $this->currentUser->id())
            ->sort('created', 'DESC')
            ->range(0, 1)
            ->accessCheck(FALSE);
          
          $submission_ids = $query->execute();
          
          if (!empty($submission_ids)) {
            $submission_id = reset($submission_ids);
            $submission = $submission_storage->load($submission_id);
            
            // Check if submission is linked to a conference node
            $source_entity = $submission->getSourceEntity();
            $conference_id = NULL;
            
            // Method 1: Check source entity (when submitted via /conference/{node}/register)
            if ($source_entity && $source_entity->getEntityTypeId() === 'node' && $source_entity->bundle() === 'conference') {
              $conference_id = $source_entity->id();
            }
            
            // Method 2: Check webform data for conference assignment (when accessed directly)
            if (!$conference_id) {
              $submission_data = $submission->getData();
              if (!empty($submission_data['assign_to_conference'])) {
                $conference_id = $submission_data['assign_to_conference'];
              }
            }
            
            // Redirect if conference is identified
            if ($conference_id) {
              $url = \Drupal\Core\Url::fromRoute('avt_conference.participant_conference_details', [
                'node' => $conference_id,
              ]);
              
              $this->messenger->addStatus($this->t('Your form has been submitted successfully!'));
              
              $response = new RedirectResponse($url->toString());
              $event->setResponse($response);
            }
          }
        }
      }
    }
  }

  /**
   * Handles webform submission event.
   */
  public function onWebformSubmit($event) {
    // Additional handler for webform submission events if needed
  }

}