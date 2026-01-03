<?php

namespace Drupal\avt_opportunity\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\avt_opportunity\Service\PostApplyingConfigService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for webform AJAX callbacks.
 *
 * Provides cascading dropdown options for post -> department -> faculty.
 */
class WebformAjaxController extends ControllerBase {

  /**
   * The post config service.
   *
   * @var \Drupal\avt_opportunity\Service\PostApplyingConfigService
   */
  protected $postConfigService;

  /**
   * Constructs a WebformAjaxController.
   *
   * @param \Drupal\avt_opportunity\Service\PostApplyingConfigService $post_config_service
   *   The post config service.
   */
  public function __construct(PostApplyingConfigService $post_config_service) {
    $this->postConfigService = $post_config_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_opportunity.post_config')
    );
  }

  /**
   * Get departments for a selected post.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with departments.
   */
  public function getDepartments(Request $request) {
    $post_id = $request->query->get('post_id');
    
    if (empty($post_id)) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Post ID is required',
        'options' => [],
      ]);
    }

    try {
      $departments = $this->postConfigService->getDepartmentsForPost($post_id);
      
      $options = [];
      $options[''] = $this->t('- Select Department -')->render();
      
      foreach ($departments as $tid => $name) {
        $options[$tid] = $name;
      }

      // Get post's category info for field visibility
      $post_config = $this->postConfigService->getPostConfig($post_id);
      $category_tid = $post_config['category_tid'] ?? NULL;
      $category_name = '';
      
      if ($category_tid) {
        $term = \Drupal\taxonomy\Entity\Term::load($category_tid);
        if ($term) {
          $category_name = $term->getName();
        }
      }

      return new JsonResponse([
        'success' => TRUE,
        'options' => $options,
        'count' => count($departments),
        'category_tid' => $category_tid,
        'category_name' => $category_name,
      ]);
    }
    catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => $e->getMessage(),
        'options' => [],
      ]);
    }
  }

  /**
   * Get faculty for a selected post and department.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with faculty.
   */
  public function getFaculty(Request $request) {
    $post_id = $request->query->get('post_id');
    $department_id = $request->query->get('department_id');
    
    if (empty($post_id)) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => 'Post ID is required',
        'options' => [],
      ]);
    }

    try {
      $faculty = $this->postConfigService->getFacultyForPost($post_id, $department_id);
      
      $options = [];
      $options[''] = $this->t('- Select Faculty Mentor -')->render();
      
      foreach ($faculty as $uid => $name) {
        $options[$uid] = $name;
      }

      return new JsonResponse([
        'success' => TRUE,
        'options' => $options,
        'count' => count($faculty),
      ]);
    }
    catch (\Exception $e) {
      return new JsonResponse([
        'success' => FALSE,
        'message' => $e->getMessage(),
        'options' => [],
      ]);
    }
  }

}
