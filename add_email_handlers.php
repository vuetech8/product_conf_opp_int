<?php

/**
 * Script to add email handlers to conference webforms.
 */

use Drupal\webform\Entity\Webform;

// Load Drupal
$autoload = '/Users/avt/Projects/Drupal/IIST/iist_conference/vendor/autoload.php';
require_once $autoload;
$kernel = \Drupal\Core\DrupalKernel::createFromRequest(
  \Symfony\Component\HttpFoundation\Request::createFromGlobals(),
  $autoload,
  'prod'
);
$kernel->boot();
$kernel->prepareLegacyRequest(\Symfony\Component\HttpFoundation\Request::createFromGlobals());

// Webforms to configure
$webforms = [
  'conference_registration' => [
    'participant_subject' => 'Conference Registration Confirmation - IIST',
    'organizer_subject' => 'New Conference Registration Received',
  ],
  'abstract_submission' => [
    'participant_subject' => 'Abstract Submission Confirmation - IIST',
    'organizer_subject' => 'New Abstract Submission Received',
  ],
  'payment_proof' => [
    'participant_subject' => 'Payment Proof Upload Confirmation - IIST',
    'organizer_subject' => 'New Payment Proof Uploaded',
  ],
  'travel_request' => [
    'participant_subject' => 'Travel Request Confirmation - IIST',
    'organizer_subject' => 'New Travel Request Received',
  ],
];

foreach ($webforms as $webform_id => $subjects) {
  $webform = Webform::load($webform_id);
  
  if (!$webform) {
    echo "❌ Webform {$webform_id} not found\n";
    continue;
  }

  $handlers = $webform->getHandlers();
  
  // Remove existing email handler if present
  if ($handlers->has('email_handler')) {
    $handlers->removeInstanceId('email_handler');
    echo "🗑️  Removed existing email handler from {$webform_id}\n";
  }

  // Add new email handler
  $handler_config = [
    'id' => 'conference_email_handler',
    'handler_id' => 'email_handler',
    'label' => 'Conference Email Notifications',
    'notes' => 'Sends confirmation to participant and notification to organizer using AVT Communication Service',
    'status' => TRUE,
    'conditions' => [],
    'weight' => 0,
    'settings' => [
      'send_participant_email' => TRUE,
      'send_organizer_email' => TRUE,
      'organizer_email' => 'conference@iist.ac.in',
      'participant_subject' => $subjects['participant_subject'],
      'organizer_subject' => $subjects['organizer_subject'],
    ],
  ];

  try {
    $handlers->addInstance($handler_config);
    $webform->save();
    echo "✅ Email handler added to {$webform_id}\n";
    echo "   - Participant subject: {$subjects['participant_subject']}\n";
    echo "   - Organizer subject: {$subjects['organizer_subject']}\n";
  } catch (\Exception $e) {
    echo "❌ Failed to add handler to {$webform_id}: " . $e->getMessage() . "\n";
  }
}

echo "\n✅ Email notification configuration complete!\n";
