<?php

namespace Drupal\faculty_sync\Controller;

use Symfony\Component\HttpFoundation\Response;

/**
 * Class FacultySyncController
 */
class FacultySyncController {

  public function updateFacultySorting() {
	  $nids = \Drupal::entityQuery('node')
	    ->condition('type', 'faculty_profile')
	    ->accessCheck(TRUE)
	    ->execute();

	  $updated = 0;
	  if (!empty($nids)) {
	    $nodes = \Drupal\node\Entity\Node::loadMultiple($nids);
	    foreach ($nodes as $node) {
	      $changed = FALSE;
	      // Update field_sorting if needed
	      if ($node->hasField('field_sorting')) {
		$value = $node->get('field_sorting')->value;
		if ($node->get('field_sorting')->isEmpty() || $value === NULL || $value === '' || $value == 0) {
		  $node->set('field_sorting', 999);
		  $changed = TRUE;
		}
	      }
	      // Update field_api_faculty_contact_code if needed
	      if ($node->hasField('field_api_faculty_contact_code')) {
		$contact_code = $node->get('field_api_faculty_contact_code')->value;
		if ($node->get('field_api_faculty_contact_code')->isEmpty() || $contact_code === NULL || $contact_code === '' || $contact_code == 0) {
		  $node->set('field_api_faculty_contact_code', '+91-471-2568');
		  $changed = TRUE;
		}
	      }
	      if ($changed) {
		$node->save();
		$updated++;
	      }
	    }
	  }
	  return new Response("Updated $updated faculty_profile nodes with empty, 0, or null field_sorting or field_api_faculty_contact_code.");
	}



}

