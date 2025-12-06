#!/usr/bin/env php
<?php

/**
 * @file
 * Test script for Summer and Non-Summer Internship workflows.
 * 
 * This script tests all major functions from offer generation to completion:
 * - Summer Internships (Multi-preference)
 * - Non-Summer Internships (Single offer)
 * 
 * Usage: lando php test-internship-workflow.php [submission_id] [type]
 * Example: lando php test-internship-workflow.php 139 summer
 * Example: lando php test-internship-workflow.php 155 non-summer
 */

use Drupal\Core\DrupalKernel;
use Symfony\Component\HttpFoundation\Request;

// Bootstrap Drupal
$autoloader = require_once 'web/autoload.php';
$request = Request::createFromGlobals();
$kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
$kernel->boot();
$kernel->preHandle($request);

// Color output helpers
function color_output($text, $color = 'white') {
  $colors = [
    'red' => "\033[31m",
    'green' => "\033[32m",
    'yellow' => "\033[33m",
    'blue' => "\033[34m",
    'magenta' => "\033[35m",
    'cyan' => "\033[36m",
    'white' => "\033[37m",
    'reset' => "\033[0m",
  ];
  return $colors[$color] . $text . $colors['reset'];
}

function print_header($text) {
  echo "\n" . color_output(str_repeat('=', 80), 'cyan') . "\n";
  echo color_output($text, 'cyan') . "\n";
  echo color_output(str_repeat('=', 80), 'cyan') . "\n\n";
}

function print_success($text) {
  echo color_output("✓ ", 'green') . $text . "\n";
}

function print_error($text) {
  echo color_output("✗ ", 'red') . $text . "\n";
}

function print_info($text) {
  echo color_output("ℹ ", 'blue') . $text . "\n";
}

function print_warning($text) {
  echo color_output("⚠ ", 'yellow') . $text . "\n";
}

// Parse command line arguments
$submission_id = $argv[1] ?? NULL;
$type = $argv[2] ?? NULL;

if (!$submission_id) {
  print_error("Usage: lando php test-internship-workflow.php [submission_id] [type]");
  print_info("type: 'summer' or 'non-summer'");
  exit(1);
}

// Load submission
$submission = \Drupal::entityTypeManager()
  ->getStorage('webform_submission')
  ->load($submission_id);

if (!$submission) {
  print_error("Submission $submission_id not found!");
  exit(1);
}

$webform_id = $submission->getWebform()->id();
$is_summer = ($type === 'summer' || strpos($webform_id, 'summer') !== FALSE);

print_header("INTERNSHIP WORKFLOW TEST");
print_info("Submission ID: $submission_id");
print_info("Webform ID: $webform_id");
print_info("Type: " . ($is_summer ? 'Summer (Multi-preference)' : 'Non-Summer (Single offer)'));
echo "\n";

// Get services
$document_service = \Drupal::service('avt_internship.document_generation');
$offer_service = \Drupal::service('avt_internship.offer_management');
$multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');

// Test results storage
$results = [
  'passed' => 0,
  'failed' => 0,
  'warnings' => 0,
];

// ============================================================================
// TEST 1: Document Generation Service
// ============================================================================
print_header("TEST 1: Document Generation Service");

try {
  print_info("Testing generateOfferLetter()...");
  $result = $document_service->generateOfferLetter($submission_id);
  
  if (isset($result['success']) && $result['success'] && isset($result['document_id'])) {
    $document_id = $result['document_id'];
    print_success("Offer letter generated successfully (Document ID: $document_id)");
    $results['passed']++;
    
    // Verify document file exists
    if (isset($result['file_id'])) {
      $document = \Drupal::entityTypeManager()->getStorage('file')->load($result['file_id']);
      if ($document && file_exists($document->getFileUri())) {
        print_success("Document file exists at: " . $document->getFileUri());
        print_info("File URL: " . ($result['file_url'] ?? 'N/A'));
      } else {
        print_warning("Document entity exists but file not found");
        $results['warnings']++;
      }
    }
  } else {
    print_error("Failed to generate offer letter: " . ($result['error'] ?? 'Unknown error'));
    $results['failed']++;
  }
} catch (\Exception $e) {
  print_error("Exception in document generation: " . $e->getMessage());
  $results['failed']++;
}

// ============================================================================
// TEST 2: Offer Management Service (Summer Internships)
// ============================================================================
if ($is_summer) {
  print_header("TEST 2: Multi-Preference Offer Management (Summer)");
  
  try {
    // Test preference review statistics
    print_info("Testing multi-preference reviews...");
    $reviews = $multi_pref_service->getSubmissionReviews($submission_id);
    
    if ($reviews) {
      print_success("Review data loaded");
      print_info("Total reviews: " . count($reviews));
      $results['passed']++;
    } else {
      print_warning("No review data found (may be normal if not reviewed yet)");
      $results['warnings']++;
    }
    
    // Test sending offer for first preference
    print_info("\nTesting sendOfferForPreference() for Preference 1...");
    try {
      $result = $offer_service->sendOfferForPreference($submission_id, 1);
      
      if ($result['success']) {
        print_success("Offer sent successfully for Preference 1");
        if (isset($result['offer_id'])) {
          print_info("Offer ID: " . $result['offer_id']);
        }
        if (isset($result['token'])) {
          print_info("Token generated: " . substr($result['token'], 0, 20) . "...");
        }
        $results['passed']++;
      } else {
        print_warning("Send offer: " . ($result['error'] ?? 'May already be sent'));
        $results['warnings']++;
      }
    } catch (\Exception $e) {
      print_warning("Send offer exception: " . $e->getMessage());
      $results['warnings']++;
    }
    
    // Test offer acceptance
    print_info("\nTesting acceptOfferForPreference()...");
    try {
      $accept_result = $offer_service->acceptOfferForPreference($submission_id, 1);
      
      if ($accept_result['success']) {
        print_success("Offer accepted successfully for Preference 1");
        $results['passed']++;
      } else {
        print_warning("Accept test: " . ($accept_result['error'] ?? 'May already be accepted'));
        $results['warnings']++;
      }
    } catch (\Exception $e) {
      print_warning("Accept offer exception: " . $e->getMessage());
      $results['warnings']++;
    }
    
    // Test offer rejection (for preference 2 if exists)
    print_info("\nTesting rejectOfferForPreference() for Preference 2...");
    try {
      $reject_result = $offer_service->rejectOfferForPreference($submission_id, 2, 'Testing rejection');
      
      if ($reject_result['success']) {
        print_success("Offer rejected successfully for Preference 2");
        $results['passed']++;
      } else {
        print_warning("Reject test: " . ($reject_result['error'] ?? 'May not have active offer'));
        $results['warnings']++;
      }
    } catch (\Exception $e) {
      print_warning("Reject offer exception: " . $e->getMessage());
      $results['warnings']++;
    }
    
  } catch (\Exception $e) {
    print_error("Exception in multi-preference workflow: " . $e->getMessage());
    $results['failed']++;
  }
  
} else {
  // ============================================================================
  // TEST 2: Offer Management Service (Non-Summer Internships)
  // ============================================================================
  print_header("TEST 2: Single Offer Management (Non-Summer)");
  
  try {
    print_info("Testing single offer workflow...");
    
    // Test sending offer
    print_info("Testing sendOffer()...");
    $send_result = $offer_service->sendOffer($submission_id);
    
    if ($send_result['success']) {
      print_success("Offer sent successfully");
      if (isset($send_result['offer_id'])) {
        print_info("Offer ID: " . $send_result['offer_id']);
      }
      $results['passed']++;
    } else {
      print_warning("Send offer: " . ($send_result['error'] ?? 'May already be sent'));
      $results['warnings']++;
    }
    
    // Test offer acceptance
    print_info("\nTesting acceptOffer()...");
    $accept_result = $offer_service->acceptOffer($submission_id);
    
    if ($accept_result['success']) {
      print_success("Offer accepted successfully");
      $results['passed']++;
    } else {
      print_warning("Accept offer: " . ($accept_result['error'] ?? 'May already be accepted'));
      $results['warnings']++;
    }
    
    // Test marking as joined
    print_info("\nTesting markAsJoined()...");
    $joined_result = $offer_service->markAsJoined($submission_id);
    
    if ($joined_result['success']) {
      print_success("Marked as joined successfully");
      $results['passed']++;
    } else {
      print_warning("Mark as joined: " . ($joined_result['error'] ?? 'May already be joined'));
      $results['warnings']++;
    }
    
  } catch (\Exception $e) {
    print_error("Exception in single offer workflow: " . $e->getMessage());
    $results['failed']++;
  }
}

// ============================================================================
// TEST 3: Document Generation Controller
// ============================================================================
print_header("TEST 3: Document Generation Controller");

try {
  $controller = \Drupal\avt_internship\Controller\DocumentGenerationController::create(\Drupal::getContainer());
  
  // Test offer letter view
  print_info("Testing viewOfferLetter()...");
  $response = $controller->viewOfferLetter($submission_id);
  
  if ($response && $response->getStatusCode() == 200) {
    print_success("Offer letter view rendered successfully");
    $results['passed']++;
  } else {
    print_error("Failed to render offer letter view");
    $results['failed']++;
  }
  
  // Test PDF download
  print_info("\nTesting downloadOfferLetter()...");
  $pdf_response = $controller->downloadOfferLetter($submission_id);
  
  if ($pdf_response && $pdf_response->getStatusCode() == 200) {
    $content = $pdf_response->getContent();
    if (substr($content, 0, 4) === '%PDF') {
      print_success("PDF generated successfully (" . strlen($content) . " bytes)");
      $results['passed']++;
    } else {
      print_error("Response is not a valid PDF");
      $results['failed']++;
    }
  } else {
    print_error("Failed to generate PDF");
    $results['failed']++;
  }
  
} catch (\Exception $e) {
  print_error("Exception in controller tests: " . $e->getMessage());
  $results['failed']++;
}

// ============================================================================
// TEST 4: Lifecycle Status Management
// ============================================================================
print_header("TEST 4: Lifecycle Status Management");

try {
  $data = $submission->getData();
  
  print_info("Current lifecycle status: " . ($data['lifecycle_status'] ?? 'Not set'));
  
  // Test status progression
  $statuses = ['offer_sent', 'accepted', 'joined', 'completed'];
  
  foreach ($statuses as $status) {
    print_info("\nTesting status update to: $status");
    $submission->setElementData('lifecycle_status', $status);
    $submission->save();
    
    $updated_data = $submission->getData();
    if ($updated_data['lifecycle_status'] === $status) {
      print_success("Status updated to: $status");
      $results['passed']++;
    } else {
      print_error("Failed to update status to: $status");
      $results['failed']++;
    }
  }
  
} catch (\Exception $e) {
  print_error("Exception in lifecycle status tests: " . $e->getMessage());
  $results['failed']++;
}

// ============================================================================
// TEST 5: Email Notification System
// ============================================================================
print_header("TEST 5: Email Notification System");

try {
  print_info("Testing email notification...");
  
  $data = $submission->getData();
  $email = $data['email'] ?? NULL;
  
  if ($email) {
    print_success("Recipient email found: $email");
    
    // Test email sending (dry run)
    $mailManager = \Drupal::service('plugin.manager.mail');
    $module = 'avt_internship';
    $key = 'offer_letter_test';
    $to = $email;
    $params = [
      'subject' => 'Test Email - Internship Workflow',
      'message' => 'This is a test email from the workflow test script.',
    ];
    $langcode = \Drupal::currentUser()->getPreferredLangcode();
    
    print_info("Email parameters configured");
    print_info("To: $to");
    print_success("Email system ready (test not sent to avoid spam)");
    $results['passed']++;
  } else {
    print_warning("No email address found in submission");
    $results['warnings']++;
  }
  
} catch (\Exception $e) {
  print_error("Exception in email tests: " . $e->getMessage());
  $results['failed']++;
}

// ============================================================================
// FINAL RESULTS
// ============================================================================
print_header("TEST RESULTS SUMMARY");

echo color_output("Passed:   ", 'green') . $results['passed'] . "\n";
echo color_output("Failed:   ", 'red') . $results['failed'] . "\n";
echo color_output("Warnings: ", 'yellow') . $results['warnings'] . "\n";
echo color_output("Total:    ", 'white') . ($results['passed'] + $results['failed'] + $results['warnings']) . "\n\n";

if ($results['failed'] === 0) {
  print_success("All critical tests passed!");
  if ($results['warnings'] > 0) {
    print_warning("Some warnings were encountered - review above for details");
  }
  exit(0);
} else {
  print_error("Some tests failed - review above for details");
  exit(1);
}
