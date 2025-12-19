<?php

namespace Drupal\avt_conference\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\ConferenceService;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;

/**
 * Provides a 'Conference Registration Widget' Block.
 *
 * A smart widget that displays contextual registration/login buttons
 * based on user authentication status and conference registration status.
 *
 * @Block(
 *   id = "conference_registration_widget",
 *   admin_label = @Translation("Conference Registration Widget"),
 *   category = @Translation("Conference"),
 *   context_definitions = {
 *     "node" = @ContextDefinition("entity:node", label = @Translation("Node"), required = FALSE)
 *   }
 * )
 */
class ConferenceRegistrationWidgetBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The conference service.
   *
   * @var \Drupal\avt_conference\Service\ConferenceService
   */
  protected $conferenceService;

  /**
   * The route match service.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * Constructs a new ConferenceRegistrationWidgetBlock instance.
   *
   * @param array $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\avt_conference\Service\ConferenceService $conference_service
   *   The conference service.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The route match service.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    AccountInterface $current_user,
    ConferenceService $conference_service,
    RouteMatchInterface $route_match
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->currentUser = $current_user;
    $this->conferenceService = $conference_service;
    $this->routeMatch = $route_match;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('current_user'),
      $container->get('avt_conference.conference_service'),
      $container->get('current_route_match')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    
    // Get conference node from context or current route
    $conference_node = $this->getConferenceNode();
    
    if (!$conference_node) {
      // If not on a conference page, show generic message
      return [
        '#markup' => '<div class="alert alert-info">' . 
          $this->t('This block should be placed on a Conference page.') . 
          '</div>',
      ];
    }

    // Check user authentication status
    $is_authenticated = $this->currentUser->isAuthenticated();
    $user_id = $this->currentUser->id();
    
    // Get conference details
    $conference_id = $conference_node->id();
    $conference_title = $conference_node->getTitle();
    $conference_details = $this->conferenceService->getConferenceDetails($conference_node);
    
    // Check if user has already registered for this conference
    $has_registered = FALSE;
    $registration_url = NULL;
    
    if ($is_authenticated) {
      $has_registered = $this->checkUserRegistration($user_id, $conference_id);
      
      // Get registration form URL from single source (webform third-party settings)
      $webform_storage = \Drupal::entityTypeManager()->getStorage('webform');
      $all_webforms = $webform_storage->loadMultiple();
      
      foreach ($all_webforms as $webform_id => $webform) {
        $assigned_conference = $webform->getThirdPartySetting('avt_conference', 'conference_id');
        $form_type = $webform->getThirdPartySetting('avt_conference', 'form_type');
        
        if ($assigned_conference == $conference_id && $form_type === 'registration') {
          $registration_url = Url::fromRoute('entity.webform.canonical', [
            'webform' => $webform_id,
          ], [
            'query' => ['source_entity_type' => 'node', 'source_entity_id' => $conference_id],
          ])->toString();
          break;
        }
      }
    }
    
    $build['#theme'] = 'conference_registration_widget';
    $build['#is_authenticated'] = $is_authenticated;
    $build['#has_registered'] = $has_registered;
    $build['#user_name'] = $is_authenticated ? $this->currentUser->getAccountName() : '';
    $build['#conference_title'] = $conference_title;
    $build['#conference_id'] = $conference_id;
    $build['#registration_url'] = $registration_url;
    $build['#registration_open'] = $conference_details['registration_open'];
    $build['#conference_status'] = $conference_details['status'];
    $build['#cache'] = [
      'contexts' => [
        'user',
        'url.path',
      ],
      'tags' => [
        'node:' . $conference_id,
        'user:' . $user_id,
      ],
    ];
    
    // Attach library for styling
    $build['#attached']['library'][] = 'avt_conference/conference-registration-widget';
    
    return $build;
  }

  /**
   * Get the conference node from context or current route.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The conference node or NULL.
   */
  protected function getConferenceNode() {
    // Try to get from block context first
    if ($this->getContextValue('node')) {
      $node = $this->getContextValue('node');
      if ($node instanceof NodeInterface && $node->bundle() === 'conference') {
        return $node;
      }
    }
    
    // Fallback to route match
    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface && $node->bundle() === 'conference') {
      return $node;
    }
    
    return NULL;
  }

  /**
   * Check if user has registered for this conference.
   *
   * @param int $user_id
   *   The user ID.
   * @param int $conference_id
   *   The conference node ID.
   *
   * @return bool
   *   TRUE if user has registered.
   */
  protected function checkUserRegistration($user_id, $conference_id) {
    $submissions = $this->conferenceService->getUserConferenceSubmissions($user_id, 100);
    
    foreach ($submissions as $submission) {
      if ($submission['conference_id'] == $conference_id && 
          $submission['submission_type'] === 'registration' &&
          $submission['status'] === 'submitted') {
        return TRUE;
      }
    }
    
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts() {
    return ['user', 'url.path'];
  }

}
