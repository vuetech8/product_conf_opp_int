<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\node\Entity\Node;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedException;
use Drupal\Core\Render\Markup;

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
    $current_user = \Drupal::currentUser();
    
    // Create a new conference node
    $node = Node::create(['type' => 'conference']);
    
    // Auto-assign current conference admin if not uid 1
    if ($current_user->id() != 1 && $current_user->hasRole('conference_admin')) {
      if ($node->hasField('field_assigned_conference_admins')) {
        $node->set('field_assigned_conference_admins', [['target_id' => $current_user->id()]]);
      }
    }
    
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
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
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
    
    // Check if user has access to this conference
    if (!$this->hasConferenceAccess($node)) {
      throw new AccessDeniedException('You are not assigned to manage this conference.');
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
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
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
    
    // Check if user has access to this conference
    if (!$this->hasConferenceAccess($node)) {
      throw new AccessDeniedException('You are not assigned to manage this conference.');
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
    
    // Check if user has access to this conference
    if (!$this->hasConferenceAccess($node)) {
      throw new AccessDeniedException('You are not assigned to manage this conference.');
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
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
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
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/speakers" class="btn btn-secondary">← Back to Speakers</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Delete speaker.
   */
  public function deleteSpeaker(Node $node) {
    // Verify this is a speaker node
    if ($node->bundle() !== 'conference_speaker') {
      throw new NotFoundHttpException();
    }
    
    // Get the delete form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'delete');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗑️ Delete Speaker</h1>
          <p>Confirm deletion of speaker</p>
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
   * View speaker details.
   */
  public function viewSpeaker(Node $node) {
    // Verify this is a speaker node
    if ($node->bundle() !== 'conference_speaker') {
      throw new NotFoundHttpException();
    } 
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🎤 ' . htmlspecialchars($node->getTitle()) . '</h1>
          <p>Speaker Details</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['actions'] = [
      '#markup' => '<div class="dashboard-section">
        <div class="admin-links mb-3">
          <a href="/conference-admin/speaker/' . $node->id() . '/edit" class="btn btn-primary">✏️ Edit</a>
          <a href="/conference-admin/speaker/' . $node->id() . '/delete" class="btn btn-danger">🗑️ Delete</a>
          <a href="/conference-admin/speakers" class="btn btn-secondary">← Back to List</a>
        </div>
      </div>',
    ];
    
    // Get all field values
    $conference_name = 'N/A';
    if ($node->hasField('field_speaker_conference') && !$node->get('field_speaker_conference')->isEmpty()) {
      $conference = $node->get('field_speaker_conference')->entity;
      if ($conference) {
        $conference_name = $conference->getTitle();
      }
    }
    
    $email = $node->hasField('field_email') && !$node->get('field_email')->isEmpty() 
      ? $node->get('field_email')->value : 'N/A';
    
    $organization = $node->hasField('field_organization_affiliation') && !$node->get('field_organization_affiliation')->isEmpty() 
      ? $node->get('field_organization_affiliation')->value : 'N/A';
    
    $session_title = $node->hasField('field_session_title') && !$node->get('field_session_title')->isEmpty() 
      ? $node->get('field_session_title')->value : 'N/A';
    
    $session_datetime = 'N/A';
    if ($node->hasField('field_session_datetime') && !$node->get('field_session_datetime')->isEmpty()) {
      $datetime = $node->get('field_session_datetime')->value;
      if ($datetime) {
        $session_datetime = \Drupal::service('date.formatter')->format(
          strtotime($datetime),
          'custom',
          'd M Y, h:i A'
        );
      }
    }
    
    $session_abstract = $node->hasField('field_session_abstract') && !$node->get('field_session_abstract')->isEmpty() 
      ? $node->get('field_session_abstract')->value : 'N/A';
    
    $expertise = $node->hasField('field_speaker_expertise') && !$node->get('field_speaker_expertise')->isEmpty() 
      ? $node->get('field_speaker_expertise')->value : 'N/A';
    
    $category = 'N/A';
    if ($node->hasField('field_speaker_category') && !$node->get('field_speaker_category')->isEmpty()) {
      $category_term = $node->get('field_speaker_category')->entity;
      if ($category_term) {
        $category = $category_term->getName();
      }
    }
    
    $bio = '';
    if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
      $bio = $node->get('body')->processed;
    }
    
    $status = $node->isPublished() ? '<span class="badge bg-success">✅ Published</span>' : '<span class="badge bg-warning text-dark">📝 Draft</span>';
    
    // Get thumbnail
    $thumbnail_html = '';
    if ($node->hasField('field_thumbnail') && !$node->get('field_thumbnail')->isEmpty()) {
      $media = $node->get('field_thumbnail')->entity;
      if ($media && $media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
        $file = $media->get('field_media_image')->entity;
        if ($file) {
          $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
          $thumbnail_html = '<img src="' . htmlspecialchars($url) . '" alt="Speaker Photo" class="img-fluid rounded" style="max-width: 200px;">';
        }
      }
    }
    
    $content = '<div class="dashboard-section">
      <div class="row">
        <div class="col-md-8">
          <h3 class="mb-4">📋 Speaker Information</h3>
          
          <div class="info-grid">
            <div class="info-item">
              <div class="info-label">📊 Conference</div>
              <div class="info-value"><strong>' . htmlspecialchars($conference_name) . '</strong></div>
            </div>
            
            <div class="info-item">
              <div class="info-label">📧 Email</div>
              <div class="info-value"><a href="mailto:' . htmlspecialchars($email) . '">' . htmlspecialchars($email) . '</a></div>
            </div>
            
            <div class="info-item">
              <div class="info-label">🏢 Organization</div>
              <div class="info-value">' . htmlspecialchars($organization) . '</div>
            </div>
            
            <div class="info-item">
              <div class="info-label">🏷️ Category</div>
              <div class="info-value">' . htmlspecialchars($category) . '</div>
            </div>
            
            <div class="info-item">
              <div class="info-label">📊 Status</div>
              <div class="info-value">' . $status . '</div>
            </div>
          </div>
          
          <hr class="my-4">
          
          <h3 class="mb-3">🎯 Session Details</h3>
          
          <div class="info-grid">
            <div class="info-item full-width">
              <div class="info-label">📝 Session Title</div>
              <div class="info-value"><strong>' . htmlspecialchars($session_title) . '</strong></div>
            </div>
            
            <div class="info-item full-width">
              <div class="info-label">📅 Session Date & Time</div>
              <div class="info-value">' . htmlspecialchars($session_datetime) . '</div>
            </div>
            
            <div class="info-item full-width">
              <div class="info-label">📄 Session Abstract</div>
              <div class="info-value">' . nl2br(htmlspecialchars($session_abstract)) . '</div>
            </div>
          </div>
          
          ' . ($expertise !== 'N/A' ? '
          <hr class="my-4">
          <h3 class="mb-3">💡 Expertise</h3>
          <div class="content-box">
            ' . nl2br(htmlspecialchars($expertise)) . '
          </div>' : '') . '
          
          ' . ($bio !== '' ? '
          <hr class="my-4">
          <h3 class="mb-3">👤 Biography</h3>
          <div class="content-box">
            ' . $bio . '
          </div>' : '') . '
          
        </div>
        
        <div class="col-md-4">
          ' . ($thumbnail_html !== '' ? '
          <div class="card mb-3">
            <div class="card-body text-center">
              <h5 class="card-title mb-3">📷 Speaker Photo</h5>
              ' . $thumbnail_html . '
            </div>
          </div>' : '') . '
          
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">ℹ️ Quick Info</h5>
              <ul class="list-unstyled mb-0">
                <li class="mb-2"><strong>Created:</strong><br>' . \Drupal::service('date.formatter')->format($node->getCreatedTime(), 'medium') . '</li>
                <li class="mb-2"><strong>Updated:</strong><br>' . \Drupal::service('date.formatter')->format($node->getChangedTime(), 'medium') . '</li>
                <li><strong>Author:</strong><br>' . $node->getOwner()->getDisplayName() . '</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>';
    
    $build['content'] = [
      '#markup' => Markup::create($content),
    ];
    
    return $build;
  }

  /**
   * Get speaker title for route title.
   */
  public function getSpeakerTitle(Node $node) {
    return $node->getTitle();
  }

  /**
   * Add new committee member.
   */
  public function addCommittee() {
    // Create a new committee node
    $node = Node::create(['type' => 'conference_committee']);
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 Add Committee Member</h1>
          <p>Add a new committee member to the conference</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/committee" class="btn btn-secondary">← Back to Committee</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Edit committee member.
   */
  public function editCommittee(Node $node) {
    // Verify this is a committee node
    if ($node->bundle() !== 'conference_committee') {
      throw new NotFoundHttpException();
    }
    
    // Get the node form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>✏️ Edit Committee Member</h1>
          <p>Update committee member information</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>',
    ];
    
    $build['form_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['dashboard-section']],
      'form' => $form,
    ];
    
    $build['links'] = [
      '#markup' => '<div class="admin-links mt-3">
        <a href="/conference-admin/committee" class="btn btn-secondary">← Back to Committee</a>
        <a href="/conference-admin/dashboard" class="btn btn-info">Dashboard</a>
      </div>',
    ];
    
    return $build;
  }

  /**
   * Delete committee member.
   */
  public function deleteCommittee(Node $node) {
    // Verify this is a committee node
    if ($node->bundle() !== 'conference_committee') {
      throw new NotFoundHttpException();
    }
    
    // Get the delete form
    $form = \Drupal::service('entity.form_builder')->getForm($node, 'delete');
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    $build['header'] = [
      '#markup' => '<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>🗑️ Delete Committee Member</h1>
          <p>Confirm deletion of committee member</p>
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
   * View committee member details.
   */
  public function viewCommittee(Node $node) {
    // Verify this is a committee node
    if ($node->bundle() !== 'conference_committee') {
      throw new NotFoundHttpException();
    }
    
    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';
    
    // Header
    $build['header'] = [
      '#markup' => Markup::create('<div class="dashboard-header conference-admin-header">
        <div class="title-block">
          <h1>👥 ' . htmlspecialchars($node->getTitle()) . '</h1>
          <p>Committee Member Details</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">🎯</span>
          <span class="role-text">CONFERENCE ADMIN</span>
        </div>
      </div>'),
    ];
    
    // Action buttons
    $build['actions'] = [
      '#markup' => Markup::create('<div class="admin-actions mb-4">
        <a href="/conference-admin/committee/' . $node->id() . '/edit" class="btn btn-primary">✏️ Edit</a>
        <a href="/conference-admin/committee/' . $node->id() . '/delete" class="btn btn-danger">🗑️ Delete</a>
        <a href="/conference-admin/committee" class="btn btn-secondary">← Back to List</a>
      </div>'),
    ];
    
    // Get field values
    $conference_name = 'Not Assigned';
    if ($node->hasField('field_committee_conference') && !$node->get('field_committee_conference')->isEmpty()) {
      $conference = $node->get('field_committee_conference')->entity;
      if ($conference) {
        $conference_name = $conference->getTitle();
      }
    }
    
    $email = $node->hasField('field_email') && !$node->get('field_email')->isEmpty() 
      ? $node->get('field_email')->value 
      : 'Not provided';
    
    $institution = $node->hasField('field_institution_organization') && !$node->get('field_institution_organization')->isEmpty() 
      ? $node->get('field_institution_organization')->value 
      : 'Not provided';
    
    $role = $node->hasField('field_committee_role') && !$node->get('field_committee_role')->isEmpty() 
      ? $node->get('field_committee_role')->value 
      : 'Not specified';
    
    $bio = '';
    if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
      $bio = $node->get('body')->processed;
    }
    
    $thumbnail_html = '';
    if ($node->hasField('field_thumbnail') && !$node->get('field_thumbnail')->isEmpty()) {
      $media = $node->get('field_thumbnail')->entity;
      if ($media && $media->hasField('field_media_image') && !$media->get('field_media_image')->isEmpty()) {
        $file = $media->get('field_media_image')->entity;
        if ($file) {
          $url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
          $thumbnail_html = '<img src="' . htmlspecialchars($url) . '" alt="' . htmlspecialchars($node->getTitle()) . '" class="img-fluid rounded shadow-sm mb-3">';
        }
      }
    }
    
    $status_badge = $node->isPublished() 
      ? '<span class="badge bg-success">Published</span>' 
      : '<span class="badge bg-warning">Draft</span>';
    
    // Format dates
    $created = date('F j, Y', $node->getCreatedTime());
    $changed = date('F j, Y', $node->getChangedTime());
    $author = $node->getOwner()->getDisplayName();
    
    // Build content
    $content = '<div class="container-fluid mt-4">
      <div class="row">
        <!-- Main Content -->
        <div class="col-md-8">
          <div class="card shadow-sm mb-4">
            <div class="card-body">
              <h2 class="card-title mb-4">Committee Member Information</h2>
              
              <div class="info-grid">
                <div class="info-item">
                  <div class="info-label">🎓 Conference</div>
                  <div class="info-value">' . htmlspecialchars($conference_name) . '</div>
                </div>
                
                <div class="info-item">
                  <div class="info-label">👤 Role/Position</div>
                  <div class="info-value">' . htmlspecialchars($role) . '</div>
                </div>
                
                <div class="info-item">
                  <div class="info-label">📧 Email</div>
                  <div class="info-value">
                    ' . ($email !== 'Not provided' ? '<a href="mailto:' . htmlspecialchars($email) . '">' . htmlspecialchars($email) . '</a>' : $email) . '
                  </div>
                </div>
                
                <div class="info-item">
                  <div class="info-label">🏢 Institution/Organization</div>
                  <div class="info-value">' . htmlspecialchars($institution) . '</div>
                </div>
              </div>
            </div>
          </div>';
    
    if (!empty($bio)) {
      $content .= '<div class="card shadow-sm mb-4">
        <div class="card-body">
          <h3 class="card-title">📝 Biography</h3>
          <div class="content-box">' . $bio . '</div>
        </div>
      </div>';
    }
    
    $content .= '
        </div>
        
        <!-- Sidebar -->
        <div class="col-md-4">
          <div class="card shadow-sm mb-4">
            <div class="card-body text-center">';
    
    if (!empty($thumbnail_html)) {
      $content .= $thumbnail_html;
    } else {
      $content .= '<div class="no-photo-placeholder mb-3">
        <i class="fas fa-user-circle" style="font-size: 120px; color: #dee2e6;"></i>
        <p class="text-muted mt-2">No photo available</p>
      </div>';
    }
    
    $content .= '
              <h3>' . htmlspecialchars($node->getTitle()) . '</h3>
              <p class="text-muted">' . htmlspecialchars($role) . '</p>
              <div class="mb-3">' . $status_badge . '</div>
            </div>
          </div>
          
          <div class="card shadow-sm">
            <div class="card-body">
              <h4 class="card-title">ℹ️ Quick Info</h4>
              <div class="info-grid">
                <div class="info-item">
                  <div class="info-label">Conference</div>
                  <div class="info-value">' . htmlspecialchars($conference_name) . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Institution</div>
                  <div class="info-value">' . htmlspecialchars($institution) . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Created</div>
                  <div class="info-value">' . $created . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Updated</div>
                  <div class="info-value">' . $changed . '</div>
                </div>
                <div class="info-item">
                  <div class="info-label">Author</div>
                  <div class="info-value">' . htmlspecialchars($author) . '</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>';
    
    $build['content'] = [
      '#markup' => Markup::create($content),
    ];
    
    return $build;
  }

  /**
   * Get committee member title for route title.
   */
  public function getCommitteeTitle(Node $node) {
    return $node->getTitle();
  }

  /**
   * Check if current user has access to manage this conference.
   * 
   * @param \Drupal\node\Entity\Node $node
   *   The conference node.
   * 
   * @return bool
   *   TRUE if user has access, FALSE otherwise.
   */
  protected function hasConferenceAccess(Node $node) {
    $current_user = \Drupal::currentUser();
    
    // Admin (uid 1) always has access
    if ($current_user->id() == 1) {
      return TRUE;
    }
    
    // Check if field_assigned_conference_admins exists and has values
    if ($node->hasField('field_assigned_conference_admins') && !$node->get('field_assigned_conference_admins')->isEmpty()) {
      // Field has values - check if current user is in the list
      $assigned_admins = $node->get('field_assigned_conference_admins')->getValue();
      $assigned_uids = array_column($assigned_admins, 'target_id');
      
      return in_array($current_user->id(), $assigned_uids);
    }
    
    // Field is empty - no access (only assigned admins can access)
    return FALSE;
  }

}
