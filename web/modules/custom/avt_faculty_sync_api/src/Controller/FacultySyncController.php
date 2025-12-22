<?php

namespace Drupal\avt_faculty_sync_api\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Controller for faculty sync progress page.
 */
class FacultySyncController extends ControllerBase {

  /**
   * Progress page that redirects to form with continue parameter.
   */
  public function progress() {
    return $this->redirect('avt_faculty_sync_api.sync_form', [], ['query' => ['continue' => 1]]);
  }

}
