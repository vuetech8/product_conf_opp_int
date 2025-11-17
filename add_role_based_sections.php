<?php

/**
 * Script to add role-based approval sections to conference webforms.
 * 
 * This implements the single webform approach with conditional sections
 * for multi-stage approval workflows (similar to internship system).
 */

use Drupal\webform\Entity\Webform;

echo "\n🔧 Conference Webforms - Adding Role-Based Approval Sections\n";
echo "============================================================\n\n";

// Define role-based sections for each webform
$webform_updates = [
  'abstract_submission' => [
    'sections' => [
      'reviewer_assessment' => [
        'type' => 'fieldset',
        'title' => 'Reviewer Assessment (Internal Use Only)',
        'access_create_roles' => [],
        'access_update_roles' => ['reviewer', 'committee', 'organizer', 'admin'],
        'states' => [
          'visible' => [
            ':input[name="current_user_role"]' => [
              ['value' => 'reviewer'],
              ['value' => 'committee'],
              ['value' => 'organizer'],
              ['value' => 'admin'],
            ],
          ],
        ],
        'fields' => [
          'review_status' => [
            'type' => 'select',
            'title' => 'Review Status',
            'required' => TRUE,
            'options' => [
              'pending' => '⏳ Pending Review',
              'under_review' => '🔍 Under Review',
              'accepted' => '✅ Accepted',
              'rejected' => '❌ Rejected',
              'needs_revision' => '📝 Needs Revision',
            ],
          ],
          'reviewer_comments' => [
            'type' => 'textarea',
            'title' => 'Reviewer Comments',
            'required' => TRUE,
            'rows' => 4,
          ],
          'quality_rating' => [
            'type' => 'range',
            'title' => 'Quality Rating',
            'min' => 1,
            'max' => 5,
            'step' => 1,
            'output' => '1 = Poor | 5 = Excellent',
          ],
          'review_date' => [
            'type' => 'date',
            'title' => 'Review Date',
            'readonly' => TRUE,
            'default_value' => '[current-date]',
          ],
        ],
      ],
      'committee_decision' => [
        'type' => 'fieldset',
        'title' => 'Committee Decision (Internal Use Only)',
        'access_create_roles' => [],
        'access_update_roles' => ['committee', 'organizer', 'admin'],
        'fields' => [
          'committee_status' => [
            'type' => 'select',
            'title' => 'Committee Decision',
            'required' => TRUE,
            'options' => [
              'approved_oral' => '✅ Approved for Oral Presentation',
              'approved_poster' => '✅ Approved for Poster Presentation',
              'waitlisted' => '⏳ Waitlisted',
              'declined' => '❌ Declined',
            ],
          ],
          'committee_remarks' => [
            'type' => 'textarea',
            'title' => 'Committee Remarks',
            'required' => TRUE,
            'rows' => 3,
          ],
          'session_assignment' => [
            'type' => 'textfield',
            'title' => 'Session Assignment',
          ],
          'committee_decision_date' => [
            'type' => 'date',
            'title' => 'Decision Date',
            'readonly' => TRUE,
            'default_value' => '[current-date]',
          ],
        ],
      ],
    ],
  ],
  
  'conference_registration' => [
    'sections' => [
      'committee_verification' => [
        'type' => 'fieldset',
        'title' => 'Committee Verification (Internal Use Only)',
        'access_create_roles' => [],
        'access_update_roles' => ['committee', 'organizer', 'admin'],
        'fields' => [
          'verification_status' => [
            'type' => 'select',
            'title' => 'Verification Status',
            'required' => TRUE,
            'options' => [
              'pending' => '⏳ Pending Verification',
              'verified' => '✅ Verified',
              'needs_info' => 'ℹ️ Needs Additional Information',
              'rejected' => '❌ Rejected',
            ],
          ],
          'verification_notes' => [
            'type' => 'textarea',
            'title' => 'Verification Notes',
            'rows' => 3,
          ],
          'verification_date' => [
            'type' => 'date',
            'title' => 'Verification Date',
            'readonly' => TRUE,
            'default_value' => '[current-date]',
          ],
        ],
      ],
      'payment_processing' => [
        'type' => 'fieldset',
        'title' => 'Payment Processing (Internal Use Only)',
        'access_create_roles' => [],
        'access_update_roles' => ['organizer', 'admin'],
        'fields' => [
          'payment_status' => [
            'type' => 'select',
            'title' => 'Payment Status',
            'required' => TRUE,
            'options' => [
              'pending' => '⏳ Payment Pending',
              'received' => '✅ Payment Received',
              'verified' => '✅ Payment Verified',
              'refunded' => '💰 Refunded',
            ],
          ],
          'payment_verified_date' => [
            'type' => 'date',
            'title' => 'Payment Verified Date',
            'readonly' => TRUE,
            'default_value' => '[current-date]',
          ],
          'payment_notes' => [
            'type' => 'textarea',
            'title' => 'Payment Notes',
            'rows' => 2,
          ],
        ],
      ],
    ],
  ],
  
  'payment_proof' => [
    'sections' => [
      'payment_verification' => [
        'type' => 'fieldset',
        'title' => 'Payment Verification (Internal Use Only)',
        'access_create_roles' => [],
        'access_update_roles' => ['organizer', 'admin'],
        'fields' => [
          'verification_status' => [
            'type' => 'select',
            'title' => 'Verification Status',
            'required' => TRUE,
            'options' => [
              'pending' => '⏳ Pending Verification',
              'verified' => '✅ Verified',
              'discrepancy' => '⚠️ Discrepancy Found',
              'invalid' => '❌ Invalid',
            ],
          ],
          'verified_amount' => [
            'type' => 'number',
            'title' => 'Verified Amount',
            'step' => 0.01,
          ],
          'verification_notes' => [
            'type' => 'textarea',
            'title' => 'Verification Notes',
            'required' => TRUE,
            'rows' => 3,
          ],
          'verification_date' => [
            'type' => 'date',
            'title' => 'Verification Date',
            'readonly' => TRUE,
            'default_value' => '[current-date]',
          ],
        ],
      ],
    ],
  ],
  
  'travel_request' => [
    'sections' => [
      'travel_arrangements' => [
        'type' => 'fieldset',
        'title' => 'Travel Arrangements (Internal Use Only)',
        'access_create_roles' => [],
        'access_update_roles' => ['organizer', 'admin'],
        'fields' => [
          'approval_status' => [
            'type' => 'select',
            'title' => 'Approval Status',
            'required' => TRUE,
            'options' => [
              'pending' => '⏳ Pending Review',
              'approved' => '✅ Approved',
              'partially_approved' => '📋 Partially Approved',
              'declined' => '❌ Declined',
            ],
          ],
          'hotel_booking_ref' => [
            'type' => 'textfield',
            'title' => 'Hotel Booking Reference',
          ],
          'transport_arranged' => [
            'type' => 'checkbox',
            'title' => 'Transport Arranged',
          ],
          'organizer_notes' => [
            'type' => 'textarea',
            'title' => 'Organizer Notes',
            'rows' => 3,
          ],
        ],
      ],
    ],
  ],
];

echo "📋 Webforms to update: " . count($webform_updates) . "\n\n";

foreach ($webform_updates as $webform_id => $config) {
  $webform = Webform::load($webform_id);
  
  if (!$webform) {
    echo "❌ Webform '{$webform_id}' not found - skipping\n\n";
    continue;
  }
  
  echo "🔧 Processing: {$webform->label()} ({$webform_id})\n";
  
  $elements = $webform->getElementsDecoded();
  $updated = FALSE;
  
  foreach ($config['sections'] as $section_key => $section_config) {
    // Check if section already exists
    if (isset($elements[$section_key])) {
      echo "   ⚠️  Section '{$section_key}' already exists - skipping\n";
      continue;
    }
    
    // Build section structure
    $section = [
      '#type' => $section_config['type'],
      '#title' => $section_config['title'],
      '#access_create_roles' => $section_config['access_create_roles'],
      '#access_update_roles' => $section_config['access_update_roles'],
    ];
    
    // Add states if defined
    if (isset($section_config['states'])) {
      $section['#states'] = $section_config['states'];
    }
    
    // Add fields to section
    foreach ($section_config['fields'] as $field_key => $field_config) {
      $field = [
        '#type' => $field_config['type'],
        '#title' => $field_config['title'],
      ];
      
      // Add optional properties
      if (isset($field_config['required'])) {
        $field['#required'] = $field_config['required'];
      }
      if (isset($field_config['options'])) {
        $field['#options'] = $field_config['options'];
      }
      if (isset($field_config['rows'])) {
        $field['#rows'] = $field_config['rows'];
      }
      if (isset($field_config['readonly'])) {
        $field['#readonly'] = $field_config['readonly'];
      }
      if (isset($field_config['default_value'])) {
        $field['#default_value'] = $field_config['default_value'];
      }
      if (isset($field_config['min'])) {
        $field['#min'] = $field_config['min'];
      }
      if (isset($field_config['max'])) {
        $field['#max'] = $field_config['max'];
      }
      if (isset($field_config['step'])) {
        $field['#step'] = $field_config['step'];
      }
      if (isset($field_config['output'])) {
        $field['#output'] = $field_config['output'];
      }
      
      $section[$field_key] = $field;
    }
    
    // Add section to elements
    $elements[$section_key] = $section;
    $updated = TRUE;
    
    echo "   ✅ Added section: {$section_config['title']}\n";
    echo "      - Fields: " . count($section_config['fields']) . "\n";
    echo "      - Update roles: " . implode(', ', $section_config['access_update_roles']) . "\n";
  }
  
  if ($updated) {
    $webform->setElements($elements);
    $webform->save();
    echo "   💾 Webform saved successfully\n";
  } else {
    echo "   ℹ️  No updates needed\n";
  }
  
  echo "\n";
}

echo "============================================================\n";
echo "✅ Role-based sections added successfully!\n\n";

echo "📝 Next Steps:\n";
echo "1. Clear cache: drush cr\n";
echo "2. Test each webform with different user roles\n";
echo "3. Configure email notifications for status changes\n";
echo "4. Update dashboard views to show submissions by status\n";
echo "5. Train users on new approval workflows\n\n";

echo "📚 Documentation: CONFERENCE_SINGLE_WEBFORM_APPROACH.md\n\n";
