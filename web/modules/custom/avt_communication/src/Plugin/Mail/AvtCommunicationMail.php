<?php

namespace Drupal\avt_communication\Plugin\Mail;

use Drupal\avt_communication\Service\AvtCommunicationService;
use Drupal\Core\Mail\MailInterface;
use Drupal\Core\Mail\Plugin\Mail\PhpMail;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * AVT Communication mail plugin.
 * 
 * This plugin integrates the AVT Communication service with Drupal's
 * mail system, allowing emails to be sent via the custom Email API
 * while maintaining compatibility with Drupal's standard mail interface.
 * 
 * @Mail(
 *   id = "avt_communication_mail",
 *   label = @Translation("AVT Communication Mail"),
 *   description = @Translation("Send emails using AVT Communication Email API with Drupal mail system integration.")
 * )
 */
class AvtCommunicationMail extends PhpMail implements MailInterface, ContainerFactoryPluginInterface {

  /**
   * The AVT Communication service.
   *
   * @var \Drupal\avt_communication\Service\AvtCommunicationService
   */
  protected $communicationService;

  /**
   * Constructs a new AvtCommunicationMail object.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, AvtCommunicationService $communication_service) {
    $this->communicationService = $communication_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('avt_communication.service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function mail(array $message) {
    // Extract message components
    $to = $message['to'];
    $subject = $message['subject'];
    $body = $message['body'];
    
    // Convert body array to string if needed
    if (is_array($body)) {
      $body = implode("\n\n", $body);
    }

    // Prepare options from message headers
    $options = [];
    if (!empty($message['headers']['From'])) {
      // Parse "Name <email@example.com>" format
      if (preg_match('/^(.+?)\s*<(.+?)>$/', $message['headers']['From'], $matches)) {
        $options['from'] = $matches[2];
        $options['from_name'] = trim($matches[1]);
      } else {
        $options['from'] = $message['headers']['From'];
      }
    }

    if (!empty($message['headers']['Bcc'])) {
      $options['bcc_id'] = $message['headers']['Bcc'];
    }

    // Extract recipient name if available
    if (preg_match('/^(.+?)\s*<(.+?)>$/', $to, $matches)) {
      $options['to_name'] = trim($matches[1]);
      $to = $matches[2];
    }

    // Attempt to send via AVT Communication API
    try {
      $result = $this->communicationService->sendEmail($to, $subject, $body, $options);
      
      if ($result['success']) {
        \Drupal::logger('avt_communication')->info('Email sent via AVT Communication API to @to', [
          '@to' => $to,
        ]);
        
        // Update message with result
        $message['result'] = TRUE;
        $message['avt_result'] = $result;
        return $message;
      } else {
        // Log API failure and fall back to parent::mail()
        \Drupal::logger('avt_communication')->warning('AVT Communication API failed for @to: @error. Using Drupal mail fallback.', [
          '@to' => $to,
          '@error' => $result['message'],
        ]);
      }
    } catch (\Exception $e) {
      // Log exception and fall back to parent::mail()
      \Drupal::logger('avt_communication')->error('AVT Communication API exception for @to: @error. Using Drupal mail fallback.', [
        '@to' => $to,
        '@error' => $e->getMessage(),
      ]);
    }

    // Fallback to standard Drupal mail system
    return parent::mail($message);
  }

}