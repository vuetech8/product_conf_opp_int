<?php

namespace Drupal\avt_user_perf\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Subscribes to admin user creation to log request timing.
 */
class AdminCreateTimingSubscriber implements EventSubscriberInterface {

  /**
   * Start time for the request.
   *
   * @var float|null
   */
  protected ?float $start = NULL;

  /**
   * Logger channel factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected LoggerChannelFactoryInterface $loggerFactory;

  /**
   * Constructs the subscriber.
   */
  public function __construct(LoggerChannelFactoryInterface $loggerFactory) {
    $this->loggerFactory = $loggerFactory;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      KernelEvents::REQUEST => ['onRequest', 0],
      KernelEvents::TERMINATE => ['onTerminate', 0],
    ];
  }

  /**
   * Marks start time for admin user create POST.
   */
  public function onRequest(RequestEvent $event): void {
    // Only track master requests.
    if (!$event->isMainRequest()) {
      return;
    }
    $request = $event->getRequest();
    if ($request->getMethod() === 'POST' && $request->attributes->get('_route') === 'user.admin_create') {
      $this->start = microtime(TRUE);
    }
  }

  /**
   * Logs the duration at kernel terminate.
   */
  public function onTerminate(TerminateEvent $event): void {
    if ($this->start) {
      $duration = round(microtime(TRUE) - $this->start, 3);
      $this->loggerFactory->get('user_perf')->notice('Admin user create POST took @sec sec', ['@sec' => $duration]);
      $this->start = NULL;
    }
  }

}
