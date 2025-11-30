<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\node\Entity\Node;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Controller for Conference Admin content management.
 */
class ConferenceAdminContentController extends ControllerBase {

  /**
   * The form builder.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface
   */
  protected $formBuilder;

  /**
   * Constructs a ConferenceAdminContentController object.
   *
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder.
   */
  public function __construct(FormBuilderInterface $form_builder) {
    $this->formBuilder = $form_builder;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('form_builder')
    );
  }

  /**
   * Add new conference.
   */
  public function addConference() {
    // Create a new conference node
    $node = Node::create(['type' => 'conference']);
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>➕ Create Conference</h1>
          <p>Add a new conference to the system</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Edit conference.
   */
  public function editConference(Node $node) {
    // Verify this is a conference node
    if ($node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Check access
    if (!$node->access('update')) {
      throw new AccessDeniedHttpException();
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Conference</h1>
          <p>Update conference information</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/conferences" class="btn btn-secondary">← Back to Conferences</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Delete conference.
   */
  public function deleteConference(Node $node) {
    // Verify this is a conference node
    if ($node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Check access
    if (!$node->access('delete')) {
      throw new AccessDeniedHttpException();
    }
    
    // Get the delete form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'delete');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗑️ Delete Conference</h1>
          <p>Confirm deletion of conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    return $build;
  }

  /**
   * View conference details.
   */
  public function viewConference(Node $node) {
    // Verify this is a conference node
    if ($node->bundle() !== 'conference') {
      throw new NotFoundHttpException();
    }
    
    // Build the node view
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('node');
    $view = $view_builder->view($node, 'full');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎪 ' . $node->getTitle() . '</h1>
          <p>Conference Details</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="admin-actions mb-3">
        <a href="/conference-admin/conference/' . $node->id() . '/edit" class="btn btn-primary">✏️ Edit</a>
        <a href="/conference-admin/conference/' . $node->id() . '/delete" class="btn btn-danger">🗑️ Delete</a>
        <a href="/conference-admin/conferences" class="btn btn-secondary">← Back to List</a>
      </div>',
    ];
    
    $build['content'] = $view;
    
    return $build;
  }

  /**
   * Get conference title for route title.
   */
  public function getConferenceTitle(Node $node) {
    return $node->getTitle();
  }

  /**
   * Add new speaker.
   */
  public function addSpeaker() {
    // Create a new speaker node
    $node = Node::create(['type' => 'conference_speaker']);
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎤 Add Speaker</h1>
          <p>Add a new speaker to the conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Edit speaker.
   */
  public function editSpeaker(Node $node) {
    // Verify this is a speaker node
    if ($node->bundle() !== 'conference_speaker') {
      throw new NotFoundHttpException();
    }
    
    // Check access
    if (!$node->access('update')) {
      throw new AccessDeniedHttpException();
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Speaker</h1>
          <p>Update speaker information</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form'] = $form;
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

}
