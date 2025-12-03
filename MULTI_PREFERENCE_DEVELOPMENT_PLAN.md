# Multi-Preference System - Practical Development Plan

**Date:** December 3, 2025  
**Approach:** Extend Existing Routes (Recommended)  
**Estimated Time:** 4-5 weeks

---

## Architecture Decision: Same Routes vs Separate Routes

### ✅ **RECOMMENDED: Extend Existing Routes**

**Rationale:**
- ✅ Maintains consistency - same workflow for all internship types
- ✅ Easier maintenance - single codebase for review/offer logic
- ✅ Better UX - faculty/dean don't need to learn different interfaces
- ✅ Conditional logic based on `internship_type` field
- ✅ Reuses existing forms, controllers, services

**Implementation Strategy:**
```php
// Detect internship type and adjust behavior
$internship_type = $data['internship_type'] ?? '';
$is_summer = ($internship_type === 'summer_internship');

if ($is_summer) {
  // Show multi-preference UI
  $this->buildMultiPreferenceReview($form, $data);
} else {
  // Show standard single review
  $this->buildDefaultFacultyFields($form, $data);
}
```

---

## Development Plan

### **Phase 1: Database Foundation (Week 1)**

#### 1.1 Create Faculty Reviews Table

**File:** `avt_internship.install`

**Add to `hook_schema()`:**
```php
$schema['avt_internship_faculty_reviews'] = [
  'description' => 'Stores individual faculty reviews for each preference',
  'fields' => [
    'id' => [
      'type' => 'serial',
      'unsigned' => TRUE,
      'not null' => TRUE,
    ],
    'submission_id' => [
      'type' => 'int',
      'unsigned' => TRUE,
      'not null' => TRUE,
      'description' => 'Webform submission ID',
    ],
    'faculty_uid' => [
      'type' => 'int',
      'unsigned' => TRUE,
      'not null' => TRUE,
      'description' => 'Faculty user ID',
    ],
    'preference_number' => [
      'type' => 'int',
      'size' => 'tiny',
      'not null' => TRUE,
      'description' => '1, 2, or 3 - which preference',
    ],
    'topic_id' => [
      'type' => 'int',
      'unsigned' => TRUE,
      'not null' => TRUE,
      'description' => 'Internship topic node ID',
    ],
    'review_status' => [
      'type' => 'varchar',
      'length' => 20,
      'not null' => TRUE,
      'default' => 'pending',
      'description' => 'pending, approved, rejected, needs_revision',
    ],
    'selection_priority' => [
      'type' => 'int',
      'size' => 'small',
      'description' => 'Faculty ranking 1-10 (1=highest)',
    ],
    'faculty_comments' => [
      'type' => 'text',
      'size' => 'big',
    ],
    'reviewed_at' => [
      'type' => 'int',
      'unsigned' => TRUE,
    ],
  ],
  'primary key' => ['id'],
  'indexes' => [
    'submission' => ['submission_id'],
    'faculty' => ['faculty_uid'],
    'topic' => ['topic_id'],
    'status' => ['review_status'],
  ],
  'unique keys' => [
    'unique_review' => ['submission_id', 'faculty_uid', 'preference_number'],
  ],
];
```

**Add update hook:**
```php
/**
 * Implements hook_update_N().
 * Create faculty reviews table for multi-preference tracking.
 */
function avt_internship_update_9007() {
  $schema = Database::getConnection()->schema();
  
  if (!$schema->tableExists('avt_internship_faculty_reviews')) {
    $spec = [/* table spec from above */];
    $schema->createTable('avt_internship_faculty_reviews', $spec);
    return t('Created avt_internship_faculty_reviews table.');
  }
  
  return t('Table already exists.');
}
```

#### 1.2 Extend Offer Tracking Table

**Add columns to `avt_internship_offer_tracking`:**
```php
function avt_internship_update_9008() {
  $schema = Database::getConnection()->schema();
  $table = 'avt_internship_offer_tracking';
  
  $fields = [
    'offered_preference' => [
      'type' => 'int',
      'size' => 'tiny',
      'description' => '1, 2, or 3 - which preference this offer is for',
    ],
    'offered_topic_id' => [
      'type' => 'int',
      'unsigned' => TRUE,
      'description' => 'Topic node ID for this offer',
    ],
    'offered_faculty_uid' => [
      'type' => 'int',
      'unsigned' => TRUE,
      'description' => 'Faculty UID for this offer',
    ],
    'can_fallback_to_next' => [
      'type' => 'int',
      'size' => 'tiny',
      'default' => 1,
      'description' => 'Allow automatic fallback to next preference',
    ],
    'previous_offer_id' => [
      'type' => 'int',
      'unsigned' => TRUE,
      'description' => 'Link to previous rejected offer (for fallback chain)',
    ],
  ];
  
  foreach ($fields as $field_name => $spec) {
    if (!$schema->fieldExists($table, $field_name)) {
      $schema->addField($table, $field_name, $spec);
    }
  }
  
  // Add indexes
  $schema->addIndex($table, 'idx_preference', ['offered_preference'], []);
  $schema->addIndex($table, 'idx_topic', ['offered_topic_id'], []);
  
  return t('Added multi-preference columns to offer tracking table.');
}
```

---

### **Phase 2: Multi-Preference Review Service (Week 2)**

#### 2.1 Create Service Class

**File:** `src/Service/MultiPreferenceReviewService.php`

```php
<?php

namespace Drupal\avt_internship\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Service for managing multi-preference faculty reviews.
 */
class MultiPreferenceReviewService {

  protected $database;
  protected $currentUser;

  public function __construct(Connection $database, AccountProxyInterface $current_user) {
    $this->database = $database;
    $this->currentUser = $current_user;
  }

  /**
   * Get preferences that belong to a specific faculty.
   */
  public function getFacultyPreferences($submission_id, $faculty_uid) {
    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      return [];
    }
    
    $data = $submission->getData();
    $preferences = [];
    
    // Get faculty's topics
    $faculty_topics = $this->getFacultyTopicIds($faculty_uid);
    
    // Check each preference
    foreach ([1, 2, 3] as $pref_num) {
      $field_name = $this->getPreferenceFieldName($pref_num);
      $topic_id = $data[$field_name] ?? NULL;
      
      if ($topic_id && in_array($topic_id, $faculty_topics)) {
        $topic = \Drupal::entityTypeManager()->getStorage('node')->load($topic_id);
        $preferences[] = [
          'preference_number' => $pref_num,
          'topic_id' => $topic_id,
          'topic_title' => $topic ? $topic->getTitle() : 'Unknown',
          'field_name' => $field_name,
        ];
      }
    }
    
    return $preferences;
  }

  /**
   * Save faculty review for a specific preference.
   */
  public function saveFacultyReview($submission_id, $faculty_uid, $preference_number, $review_data) {
    // Get topic ID for this preference
    $submission = WebformSubmission::load($submission_id);
    $data = $submission->getData();
    $field_name = $this->getPreferenceFieldName($preference_number);
    $topic_id = $data[$field_name] ?? NULL;
    
    if (!$topic_id) {
      throw new \Exception("No topic found for preference {$preference_number}");
    }
    
    // Check if review already exists
    $existing = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r', ['id'])
      ->condition('submission_id', $submission_id)
      ->condition('faculty_uid', $faculty_uid)
      ->condition('preference_number', $preference_number)
      ->execute()
      ->fetchField();
    
    $fields = [
      'submission_id' => $submission_id,
      'faculty_uid' => $faculty_uid,
      'preference_number' => $preference_number,
      'topic_id' => $topic_id,
      'review_status' => $review_data['status'],
      'selection_priority' => $review_data['priority'] ?? NULL,
      'faculty_comments' => $review_data['comments'] ?? '',
      'reviewed_at' => time(),
    ];
    
    if ($existing) {
      // Update existing review
      $this->database->update('avt_internship_faculty_reviews')
        ->fields($fields)
        ->condition('id', $existing)
        ->execute();
    } else {
      // Insert new review
      $this->database->insert('avt_internship_faculty_reviews')
        ->fields($fields)
        ->execute();
    }
    
    // Update webform submission data with aggregated status
    $this->updateSubmissionAggregatedStatus($submission_id);
    
    return TRUE;
  }

  /**
   * Get all faculty reviews for a submission.
   */
  public function getSubmissionReviews($submission_id) {
    $reviews = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->orderBy('preference_number', 'ASC')
      ->execute()
      ->fetchAllAssoc('id');
    
    // Load faculty and topic details
    foreach ($reviews as $review) {
      $faculty = \Drupal\user\Entity\User::load($review->faculty_uid);
      $topic = \Drupal::entityTypeManager()->getStorage('node')->load($review->topic_id);
      
      $review->faculty_name = $faculty ? $faculty->getDisplayName() : 'Unknown';
      $review->topic_title = $topic ? $topic->getTitle() : 'Unknown';
    }
    
    return $reviews;
  }

  /**
   * Get best approved review for a specific preference number.
   */
  public function getBestReviewForPreference($submission_id, $preference_number) {
    $review = $this->database->select('avt_internship_faculty_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->condition('preference_number', $preference_number)
      ->condition('review_status', 'approved')
      ->orderBy('selection_priority', 'ASC') // Lower number = higher priority
      ->range(0, 1)
      ->execute()
      ->fetchObject();
    
    if ($review) {
      $topic = \Drupal::entityTypeManager()->getStorage('node')->load($review->topic_id);
      $faculty = \Drupal\user\Entity\User::load($review->faculty_uid);
      
      $review->topic_title = $topic ? $topic->getTitle() : 'Unknown';
      $review->faculty_name = $faculty ? $faculty->getDisplayName() : 'Unknown';
    }
    
    return $review;
  }

  /**
   * Update submission's aggregated review status.
   * This maintains backward compatibility with single-review fields.
   */
  protected function updateSubmissionAggregatedStatus($submission_id) {
    $submission = WebformSubmission::load($submission_id);
    $data = $submission->getData();
    
    // Get all reviews for this submission
    $reviews = $this->getSubmissionReviews($submission_id);
    
    // Determine aggregated status
    $has_approved = FALSE;
    $has_rejected = FALSE;
    $best_priority = 999;
    
    foreach ($reviews as $review) {
      if ($review->review_status === 'approved') {
        $has_approved = TRUE;
        if ($review->selection_priority && $review->selection_priority < $best_priority) {
          $best_priority = $review->selection_priority;
        }
      } elseif ($review->review_status === 'rejected') {
        $has_rejected = TRUE;
      }
    }
    
    // Update webform fields for backward compatibility
    if ($has_approved) {
      $data['faculty_review_status'] = 'approved';
      $data['selection_priority'] = $best_priority;
    } elseif ($has_rejected && !$has_approved) {
      $data['faculty_review_status'] = 'rejected';
    }
    
    $submission->setData($data);
    $submission->save();
  }

  /**
   * Helper to get preference field name.
   */
  protected function getPreferenceFieldName($preference_number) {
    $map = [
      1 => 'first_preference',
      2 => 'second_preference',
      3 => 'third_preference',
    ];
    return $map[$preference_number] ?? 'first_preference';
  }

  /**
   * Get all topic IDs created/supervised by faculty.
   */
  protected function getFacultyTopicIds($faculty_uid) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'internship_topic')
      ->condition('status', 1)
      ->accessCheck(FALSE);
    
    // Topics created by faculty OR assigned as supervisor
    $or = $query->orConditionGroup()
      ->condition('uid', $faculty_uid)
      ->condition('field_faculty_supervisor', $faculty_uid);
    
    $query->condition($or);
    
    return $query->execute();
  }
}
```

**Register service in `avt_internship.services.yml`:**
```yaml
  avt_internship.multi_preference_review:
    class: Drupal\avt_internship\Service\MultiPreferenceReviewService
    arguments: ['@database', '@current_user']
```

---

### **Phase 3: Update Faculty Review Form (Week 2-3)**

#### 3.1 Detect Multi-Preference Scenario

**File:** `src/Form/FacultyReviewForm.php`

**Add to `buildForm()` method (after line ~120):**

```php
// Detect if this is summer internship with multiple preferences
$is_summer = ($data['internship_type'] ?? '') === 'summer_internship';
$multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');

if ($is_summer) {
  // Check if faculty has multiple preferences for this submission
  $faculty_preferences = $multi_pref_service->getFacultyPreferences(
    $submission_id, 
    $this->currentUser->id()
  );
  
  if (count($faculty_preferences) > 1) {
    // MULTI-PREFERENCE REVIEW
    $this->buildMultiPreferenceReview($form, $form_state, $submission_id, $faculty_preferences, $data);
  } else {
    // SINGLE PREFERENCE (standard flow)
    $this->buildDefaultFacultyFields($form, $data);
  }
} else {
  // NON-SUMMER INTERNSHIP (standard flow)
  $this->buildDefaultFacultyFields($form, $data);
}
```

#### 3.2 Add Multi-Preference Review Builder

**Add new method to `FacultyReviewForm.php`:**

```php
/**
 * Build multi-preference review form for same faculty.
 */
protected function buildMultiPreferenceReview(&$form, FormStateInterface $form_state, $submission_id, $preferences, $data) {
  $form_state->set('multi_preference', TRUE);
  $form_state->set('preferences', $preferences);
  
  $form['multi_pref_intro'] = [
    '#type' => 'markup',
    '#markup' => '<div class="alert alert-info">
      <strong>📋 Multiple Topics Selected</strong><br>
      This student has selected multiple topics that you supervise. 
      Please review each topic separately below.
    </div>',
  ];
  
  // Load existing reviews
  $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
  $existing_reviews = $multi_pref_service->getSubmissionReviews($submission_id);
  $reviews_by_pref = [];
  foreach ($existing_reviews as $review) {
    if ($review->faculty_uid == $this->currentUser->id()) {
      $reviews_by_pref[$review->preference_number] = $review;
    }
  }
  
  // Create fieldset for each preference
  foreach ($preferences as $pref) {
    $pref_num = $pref['preference_number'];
    $existing = $reviews_by_pref[$pref_num] ?? NULL;
    
    $form['preference_' . $pref_num] = [
      '#type' => 'fieldset',
      '#title' => $this->getPreferenceLabel($pref_num) . ': ' . $pref['topic_title'],
      '#attributes' => ['class' => ['preference-review-fieldset']],
    ];
    
    $form['preference_' . $pref_num]['status_' . $pref_num] = [
      '#type' => 'select',
      '#title' => $this->t('Review Decision'),
      '#options' => [
        '' => '-- Select --',
        'approved' => '✅ Approve',
        'rejected' => '❌ Reject',
        'needs_revision' => '📝 Needs Revision',
      ],
      '#default_value' => $existing ? $existing->review_status : '',
      '#required' => TRUE,
    ];
    
    $form['preference_' . $pref_num]['priority_' . $pref_num] = [
      '#type' => 'number',
      '#title' => $this->t('Priority Ranking'),
      '#description' => $this->t('If approving, rank this candidate (1 = highest priority)'),
      '#min' => 1,
      '#max' => 10,
      '#default_value' => $existing ? $existing->selection_priority : '',
      '#states' => [
        'visible' => [
          ':input[name="status_' . $pref_num . '"]' => ['value' => 'approved'],
        ],
        'required' => [
          ':input[name="status_' . $pref_num . '"]' => ['value' => 'approved'],
        ],
      ],
    ];
    
    $form['preference_' . $pref_num]['comments_' . $pref_num] = [
      '#type' => 'textarea',
      '#title' => $this->t('Comments for this topic'),
      '#default_value' => $existing ? $existing->faculty_comments : '',
      '#rows' => 3,
    ];
  }
  
  $form['overall_comments'] = [
    '#type' => 'textarea',
    '#title' => $this->t('Overall Comments (optional)'),
    '#description' => $this->t('General feedback for the student across all topics'),
    '#rows' => 4,
  ];
}

/**
 * Helper to get preference label.
 */
protected function getPreferenceLabel($pref_num) {
  $labels = [
    1 => '1st Preference',
    2 => '2nd Preference',
    3 => '3rd Preference',
  ];
  return $labels[$pref_num] ?? 'Preference';
}
```

#### 3.3 Update Submit Handler

**Modify `submitForm()` method:**

```php
public function submitForm(array &$form, FormStateInterface $form_state) {
  $submission_id = $form_state->get('submission_id');
  
  // Check if multi-preference review
  if ($form_state->get('multi_preference')) {
    $this->submitMultiPreferenceReview($form, $form_state);
  } else {
    // Original single-preference logic
    $this->submitSinglePreferenceReview($form, $form_state);
  }
  
  $this->messenger()->addStatus($this->t('Your review has been saved successfully.'));
  
  // Redirect back to faculty dashboard
  $form_state->setRedirect('avt_internship.faculty_dashboard');
}

/**
 * Submit multi-preference review.
 */
protected function submitMultiPreferenceReview(array &$form, FormStateInterface $form_state) {
  $submission_id = $form_state->get('submission_id');
  $preferences = $form_state->get('preferences');
  $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
  
  foreach ($preferences as $pref) {
    $pref_num = $pref['preference_number'];
    
    $review_data = [
      'status' => $form_state->getValue('status_' . $pref_num),
      'priority' => $form_state->getValue('priority_' . $pref_num),
      'comments' => $form_state->getValue('comments_' . $pref_num),
    ];
    
    $multi_pref_service->saveFacultyReview(
      $submission_id,
      $this->currentUser->id(),
      $pref_num,
      $review_data
    );
  }
  
  // Save overall comments to submission if provided
  $overall_comments = $form_state->getValue('overall_comments');
  if ($overall_comments) {
    $submission = WebformSubmission::load($submission_id);
    $data = $submission->getData();
    $data['faculty_overall_comments'] = $overall_comments;
    $submission->setData($data);
    $submission->save();
  }
}

/**
 * Submit single-preference review (original logic).
 */
protected function submitSinglePreferenceReview(array &$form, FormStateInterface $form_state) {
  // Keep existing submit logic here
  $submission_id = $form_state->get('submission_id');
  $submission = WebformSubmission::load($submission_id);
  $data = $submission->getData();
  
  // Update fields (existing code)
  $data['faculty_review_status'] = $form_state->getValue('faculty_review_status');
  $data['selection_priority'] = $form_state->getValue('selection_priority');
  $data['faculty_comments'] = $form_state->getValue('faculty_comments');
  $data['faculty_review_date'] = $form_state->getValue('faculty_review_date');
  
  $submission->setData($data);
  $submission->save();
}
```

---

### **Phase 4: Update Dean Dashboard (Week 3-4)**

#### 4.1 Show Multi-Review Details

**File:** `src/Controller/DeanDashboardController.php`

**Update `deanReviewSubmission()` method to show all faculty reviews:**

```php
public function deanReviewSubmission($submission_id) {
  // Existing code...
  
  $data = $submission->getData();
  $is_summer = ($data['internship_type'] ?? '') === 'summer_internship';
  
  if ($is_summer) {
    // Check for multi-preference reviews
    $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
    $faculty_reviews = $multi_pref_service->getSubmissionReviews($submission_id);
    
    if (!empty($faculty_reviews)) {
      $reviews_html = $this->buildMultiReviewDisplay($faculty_reviews, $data);
      $build['multi_reviews'] = [
        '#type' => 'markup',
        '#markup' => $reviews_html,
      ];
    }
  }
  
  // Continue with existing code...
  return $build;
}

/**
 * Build display for multiple faculty reviews.
 */
protected function buildMultiReviewDisplay($reviews, $data) {
  $html = '<div class="multi-faculty-reviews">';
  $html .= '<h4>📋 Faculty Reviews by Preference</h4>';
  
  // Group reviews by preference
  $by_preference = [];
  foreach ($reviews as $review) {
    $by_preference[$review->preference_number][] = $review;
  }
  
  foreach ([1, 2, 3] as $pref_num) {
    if (isset($by_preference[$pref_num])) {
      $field_name = $this->getPreferenceFieldName($pref_num);
      $topic_id = $data[$field_name] ?? NULL;
      $topic_title = 'Unknown Topic';
      
      if ($topic_id) {
        $topic = \Drupal::entityTypeManager()->getStorage('node')->load($topic_id);
        $topic_title = $topic ? $topic->getTitle() : 'Unknown';
      }
      
      $html .= '<div class="preference-reviews-group">';
      $html .= '<h5>' . $this->getPreferenceLabel($pref_num) . ': ' . htmlspecialchars($topic_title) . '</h5>';
      
      foreach ($by_preference[$pref_num] as $review) {
        $status_class = $review->review_status === 'approved' ? 'success' : 'danger';
        $status_icon = $review->review_status === 'approved' ? '✅' : '❌';
        
        $html .= '<div class="alert alert-' . $status_class . ' mb-2">';
        $html .= '<strong>' . $status_icon . ' ' . htmlspecialchars($review->faculty_name) . '</strong><br>';
        $html .= 'Status: ' . ucfirst($review->review_status);
        
        if ($review->selection_priority) {
          $html .= ' | Priority: ' . $review->selection_priority;
        }
        
        if ($review->faculty_comments) {
          $html .= '<br><em>' . nl2br(htmlspecialchars($review->faculty_comments)) . '</em>';
        }
        
        $html .= '</div>';
      }
      
      $html .= '</div>';
    }
  }
  
  $html .= '</div>';
  return $html;
}
```

---

### **Phase 5: Progressive Offer Cascade with Locking (Week 4-5)**

#### 5.1 Update Offer Management Service

**File:** `src/Service/OfferManagementService.php`

**Add new method for preference-based offers with validation:**

```php
/**
 * Get current offer state and determine next available preference.
 */
public function getOfferState($submission_id) {
  // Get all offers for this submission, ordered by preference
  $offers = $this->database->select('avt_internship_offer_tracking', 'o')
    ->fields('o')
    ->condition('submission_id', $submission_id)
    ->orderBy('offered_preference', 'ASC')
    ->execute()
    ->fetchAllAssoc('id');
  
  $state = [
    'current_preference' => NULL,
    'current_status' => NULL,
    'can_send_next' => FALSE,
    'next_preference' => NULL,
    'locked_preferences' => [],
    'offers_by_preference' => [],
  ];
  
  foreach ($offers as $offer) {
    $state['offers_by_preference'][$offer->offered_preference] = $offer;
  }
  
  // Determine current active preference
  if (empty($offers)) {
    // No offers sent yet - start with 1st preference
    $state['can_send_next'] = TRUE;
    $state['next_preference'] = 1;
  } else {
    // Find latest offer
    $latest_offer = end($offers);
    $state['current_preference'] = $latest_offer->offered_preference;
    $state['current_status'] = $latest_offer->status;
    
    // Check if we can move to next preference
    if ($latest_offer->status === 'rejected' && $latest_offer->offered_preference < 3) {
      $state['can_send_next'] = TRUE;
      $state['next_preference'] = $latest_offer->offered_preference + 1;
    } elseif ($latest_offer->status === 'pending' || $latest_offer->status === 'sent') {
      // Waiting for student response - lock everything
      $state['can_send_next'] = FALSE;
      $state['locked_preferences'] = [1, 2, 3];
    } elseif ($latest_offer->status === 'accepted') {
      // Accepted - lock everything
      $state['can_send_next'] = FALSE;
      $state['locked_preferences'] = [1, 2, 3];
    }
  }
  
  return $state;
}

/**
 * Send offer letter for specific preference with validation.
 */
public function sendOfferForPreference($submission_id, $preference_number) {
  // CRITICAL: Validate this is the correct preference to send
  $state = $this->getOfferState($submission_id);
  
  if (!$state['can_send_next'] || $state['next_preference'] !== $preference_number) {
    return [
      'success' => FALSE,
      'error' => "Cannot send {$preference_number} preference. Current state: " . 
                 ($state['current_preference'] ? "{$state['current_preference']} preference is {$state['current_status']}" : "Must send in order"),
      'current_state' => $state,
    ];
  }
  
  $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
  
  // Get best approved review for this preference
  $review = $multi_pref_service->getBestReviewForPreference($submission_id, $preference_number);
  
  if (!$review) {
    return [
      'success' => FALSE,
      'error' => "No approved review found for preference {$preference_number}",
    ];
  }
  
  // Generate offer letter with preference context
  $document_service = \Drupal::service('avt_internship.document_generation');
  $result = $document_service->generateOfferLetter($submission_id, [
    'preference_number' => $preference_number,
    'topic_id' => $review->topic_id,
    'topic_title' => $review->topic_title,
    'faculty_uid' => $review->faculty_uid,
    'faculty_name' => $review->faculty_name,
  ]);
  
  if (!$result['success']) {
    return $result;
  }
  
  // Create offer tracking with preference info
  $token_data = $this->generateOfferToken($submission_id, $result['document_id']);
  
  // Save preference details in tracking
  $this->database->update('avt_internship_offer_tracking')
    ->fields([
      'offered_preference' => $preference_number,
      'offered_topic_id' => $review->topic_id,
      'offered_faculty_uid' => $review->faculty_uid,
      'can_fallback_to_next' => ($preference_number < 3) ? 1 : 0,
    ])
    ->condition('token', $token_data['token'])
    ->execute();
  
  // Send email
  $email_sent = $this->sendOfferLetterEmail(
    $submission_id, 
    $result['document_id'], 
    $token_data['token'],
    [
      'preference_number' => $preference_number,
      'topic_title' => $review->topic_title,
    ]
  );
  
  return [
    'success' => TRUE,
    'preference' => $preference_number,
    'topic' => $review->topic_title,
    'document_id' => $result['document_id'],
  ];
}

/**
 * Handle offer rejection with automatic fallback.
 */
public function handleOfferRejectionWithFallback($token, $reason) {
  // Get offer details
  $offer = $this->database->select('avt_internship_offer_tracking', 'o')
    ->fields('o')
    ->condition('token', $token)
    ->execute()
    ->fetchObject();
  
  if (!$offer) {
    return ['success' => FALSE, 'error' => 'Offer not found'];
  }
  
  // Mark current offer as rejected
  $this->database->update('avt_internship_offer_tracking')
    ->fields([
      'status' => 'rejected',
      'responded_at' => time(),
      'response_type' => 'reject',
      'rejection_reason' => $reason,
    ])
    ->condition('id', $offer->id)
    ->execute();
  
  // Check if can fallback
  if ($offer->can_fallback_to_next && $offer->offered_preference < 3) {
    $next_preference = $offer->offered_preference + 1;
    
    // Send offer for next preference
#### 5.2 Update Dean Dashboard with Progressive UI

**File:** `src/Controller/DeanDashboardController.php`

**Add method to display preference-based offer interface:**

```php
/**
 * Build progressive offer UI - only show current available preference.
 */
protected function buildProgressiveOfferUI($submission_id, $data) {
  $offer_service = \Drupal::service('avt_internship.offer_management');
  $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
  
  // Get offer state
  $state = $offer_service->getOfferState($submission_id);
  
  $html = '<div class="progressive-offer-container">';
  $html .= '<h4>📧 Offer Letter Management</h4>';
  
  // Show all 3 preferences with status
  foreach ([1, 2, 3] as $pref_num) {
    $field_name = $this->getPreferenceFieldName($pref_num);
    $topic_id = $data[$field_name] ?? NULL;
    
    if (!$topic_id) {
      continue; // Skip if no topic selected
    }
    
    $topic = \Drupal::entityTypeManager()->getStorage('node')->load($topic_id);
    $topic_title = $topic ? $topic->getTitle() : 'Unknown';
    
    // Get review for this preference
    $review = $multi_pref_service->getBestReviewForPreference($submission_id, $pref_num);
    
    $html .= '<div class="preference-offer-card mb-3" style="border: 2px solid #ddd; padding: 15px; border-radius: 8px;">';
    $html .= '<div class="d-flex justify-content-between align-items-start">';
    $html .= '<div>';
    $html .= '<h5 style="margin: 0;">' . $this->getPreferenceLabel($pref_num) . '</h5>';
    $html .= '<p style="margin: 5px 0;"><strong>Topic:</strong> ' . htmlspecialchars($topic_title) . '</p>';
    
    if ($review) {
      $html .= '<p style="margin: 5px 0;"><strong>Faculty:</strong> ' . htmlspecialchars($review->faculty_name) . '</p>';
      $html .= '<p style="margin: 5px 0;"><strong>Review:</strong> ';
      
      if ($review->review_status === 'approved') {
        $html .= '<span class="badge bg-success">✅ Approved (Priority: ' . $review->selection_priority . ')</span>';
      } else {
        $html .= '<span class="badge bg-danger">❌ ' . ucfirst($review->review_status) . '</span>';
      }
      
      $html .= '</p>';
    }
    
    $html .= '</div>';
    $html .= '<div>';
    
    // Check if offer exists for this preference
    $offer = $state['offers_by_preference'][$pref_num] ?? NULL;
    
    if ($offer) {
      // Offer already sent - show status
      $html .= $this->buildOfferStatusBadge($offer);
    } elseif ($state['can_send_next'] && $state['next_preference'] === $pref_num) {
      // THIS IS THE ACTIVE PREFERENCE - show send button
      if ($review && $review->review_status === 'approved') {
        $html .= '<a href="/dean/send-offer/' . $submission_id . '/preference/' . $pref_num . '" 
                     class="btn btn-success btn-lg"
                     onclick="return confirm(\'Send offer letter for ' . $this->getPreferenceLabel($pref_num) . '?\')">
                     📧 Send Offer Letter
                  </a>';
      } else {
        $html .= '<span class="badge bg-secondary">No Approval</span>';
      }
    } else {
      // LOCKED - show why
      if (in_array($pref_num, $state['locked_preferences'])) {
        $html .= '<div class="alert alert-warning mb-0" style="padding: 10px;">';
        $html .= '🔒 <strong>Locked</strong><br>';
        
        if ($state['current_preference'] < $pref_num) {
          $html .= '<small>Waiting for ' . $this->getPreferenceLabel($state['current_preference']) . ' response</small>';
        } elseif ($state['current_status'] === 'accepted') {
          $html .= '<small>Student accepted ' . $this->getPreferenceLabel($state['current_preference']) . '</small>';
        }
        
        $html .= '</div>';
      } elseif ($pref_num < $state['current_preference']) {
        $html .= '<span class="badge bg-secondary">Skipped</span>';
      }
    }
    
    $html .= '</div>';
    $html .= '</div>';
    
    // Show offer details if exists
    if ($offer) {
      $html .= '<div class="offer-details mt-2" style="background: #f8f9fa; padding: 10px; border-radius: 4px;">';
      $html .= '<small>';
      $html .= '<strong>Sent:</strong> ' . date('M d, Y g:i A', $offer->sent_at) . '<br>';
      
      if ($offer->expires_at) {
        $expires_text = date('M d, Y g:i A', $offer->expires_at);
        $is_expired = time() > $offer->expires_at;
        $html .= '<strong>Expires:</strong> ' . $expires_text;
        
        if ($is_expired && $offer->status === 'pending') {
          $html .= ' <span class="text-danger">(EXPIRED)</span>';
        }
        
        $html .= '<br>';
      }
      
## Testing Checklist

### Scenario 1: Progressive Offer Sending (Three Different Faculty)
- [ ] Student selects 3 topics from 3 different faculty
- [ ] Each faculty sees and reviews independently
- [ ] Dean SA opens offer management page
- [ ] **Only 1st preference shows "Send Offer" button**
- [ ] 2nd and 3rd preferences show "🔒 Locked - Waiting for 1st response"
- [ ] Dean SA sends 1st preference offer
- [ ] All preferences now locked, showing "⏳ Waiting Response"
- [ ] Student rejects 1st offer
- [ ] 2nd preference unlocks, shows "Send Offer" button
- [ ] 1st preference shows "❌ Rejected" badge
- [ ] 3rd preference still locked
- [ ] Student accepts 2nd offer
- [ ] System records: accepted_preference = 2
- [ ] 3rd preference locked permanently with "Student accepted 2nd"

### Scenario 2: Same Faculty, Multiple Topics - Progressive
- [ ] Student selects 3 topics from same faculty
- [ ] Faculty sees multi-preference review form
- [ ] Faculty approves all 3 with different priorities
- [ ] Dean SA sees offer page with all 3 preferences
- [ ] Only 1st preference has active send button
- [ ] Dean clicks "Send Offer Letter" for 1st preference
- [ ] Confirmation dialog: "Send offer for 1st Preference: Machine Learning?"
- [ ] Offer sent, all preferences locked
- [ ] Student rejects → 2nd unlocks automatically
- [ ] Dean can now send 2nd preference offer

### Scenario 3: Accidental Click Prevention
- [ ] Dean SA on offer page for student with no offers sent
- [ ] Only 1st preference button is active
- [ ] 2nd and 3rd show disabled/locked state
- [ ] Dean tries to manually navigate to `/dean/send-offer/{id}/preference/2`
- [ ] System returns error: "Cannot send 2nd preference. Must send 1st preference first"
- [ ] Dean sends 1st preference correctly
- [ ] Now waiting for response - all buttons locked

### Scenario 4: Complete Fallback Chain
- [ ] 1st preference offered and rejected
- [ ] 2nd preference auto-unlocks, button appears
- [ ] Dean sends 2nd preference offer
- [ ] 2nd preference rejected
- [ ] 3rd preference auto-unlocks, button appears
- [ ] Dean sends 3rd preference offer
- [ ] 3rd preference accepted
- [ ] System records: accepted_preference = 3, final_topic set

### Scenario 5: Mixed Approval States
- [ ] Student applies with 3 preferences
- [ ] Faculty A approves 1st preference
- [ ] Faculty B rejects 2nd preference
- [ ] Faculty C approves 3rd preference
- [ ] Dean SA sees:
  - 1st: ✅ Approved - Send button active
  - 2nd: ❌ Rejected - Grayed out, will be skipped
  - 3rd: ✅ Approved - Locked until 1st resolved
- [ ] If 1st rejected, system skips to 3rd automatically
 */
protected function buildOfferStatusBadge($offer) {
  $html = '<div>';
  
  switch ($offer->status) {
    case 'pending':
    case 'sent':
## Summary

### ✅ Advantages of Same Routes + Progressive Disclosure:

1. **Code Reuse**: 90% of existing logic remains unchanged
2. **Consistent UX**: Faculty/Dean use familiar interfaces
3. **Easier Maintenance**: Single codebase, conditional logic
4. **Gradual Migration**: Can enable/disable features per webform
5. **Backward Compatible**: Old submissions work without changes
6. **🔒 Mistake Prevention**: Only current preference shows send button
7. **Clear Visual Hierarchy**: Dean SA always knows what action to take
8. **Progressive Workflow**: Unlocks next step automatically

### Progressive Disclosure Benefits:

```
┌─────────────────────────────────────────────────────────┐
│ Before Student Action:                                  │
│ ✅ 1st Preference: [Send Offer Letter]  ← ACTIVE       │
│ 🔒 2nd Preference: Locked (Waiting for 1st)            │
│ 🔒 3rd Preference: Locked (Waiting for 1st)            │
└─────────────────────────────────────────────────────────┘

After 1st sent, waiting:
┌─────────────────────────────────────────────────────────┐
│ ⏳ 1st Preference: Waiting Response (Sent Nov 20)      │
│ 🔒 2nd Preference: Locked (Waiting for 1st response)   │
│ 🔒 3rd Preference: Locked (Waiting for 1st response)   │
└─────────────────────────────────────────────────────────┘

After 1st rejected:
┌─────────────────────────────────────────────────────────┐
│ ❌ 1st Preference: Rejected (Nov 22)                    │
│ ✅ 2nd Preference: [Send Offer Letter]  ← ACTIVE       │
│ 🔒 3rd Preference: Locked (Waiting for 2nd)            │
└─────────────────────────────────────────────────────────┘

After 2nd accepted:
┌─────────────────────────────────────────────────────────┐
│ ❌ 1st Preference: Rejected                             │
│ ✅ 2nd Preference: Accepted ✓ (Final Assignment)       │
│ 🔒 3rd Preference: Locked (Student accepted 2nd)       │
└─────────────────────────────────────────────────────────┘
```

### Implementation Timeline:

- **Week 1**: Database schema (Phase 1)
- **Week 2**: Multi-preference service + Faculty form updates (Phases 2-3)
- **Week 3**: Dean dashboard with progressive UI (Phase 4)
- **Week 4-5**: Offer state validation + Progressive unlock (Phase 5)

### Key Files Modified:

- `avt_internship.install` - Database updates
- `avt_internship.routing.yml` - Add preference-specific route
- `avt_internship.services.yml` - New service registration
- `src/Service/MultiPreferenceReviewService.php` - NEW file
- `src/Service/OfferManagementService.php` - Add `getOfferState()` validation
- `src/Form/FacultyReviewForm.php` - Enhanced with multi-pref logic
- `src/Controller/DeanDashboardController.php` - Progressive UI with locking
- `src/Controller/DocumentGenerationController.php` - Preference route handler
- `src/Controller/OfferAcceptanceController.php` - Track accepted preference

### Critical Features:

1. **State Machine**: `getOfferState()` determines which preference can be sent
2. **Validation**: Cannot send 2nd before 1st, cannot send while waiting response
3. **Auto-Unlock**: When offer rejected, next preference unlocks automatically
4. **Visual Feedback**: Clear badges show status (Active/Locked/Rejected/Accepted)
5. **Skip Logic**: If 2nd preference has no approval, automatically skip to 3rd

**No new routes required for base functionality** - All handled through existing routes with conditional logic!
```yaml
# Dean: Send offer for specific preference
avt_internship.send_offer_preference:
  path: '/dean/send-offer/{submission_id}/preference/{preference_number}'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::sendOfferForPreference'
    _title: 'Send Offer Letter'
  requirements:
    _role: 'dean_sa'
    preference_number: '\d+'
  methods: [GET]
```

**File:** `src/Controller/DocumentGenerationController.php`

```php
/**
 * Send offer letter for specific preference.
 */
public function sendOfferForPreference($submission_id, $preference_number) {
  try {
    $result = $this->offerManagement->sendOfferForPreference($submission_id, $preference_number);
    
    if ($result['success']) {
      $this->messenger()->addStatus($this->t('Offer letter sent for @pref preference: @topic', [
        '@pref' => $this->getPreferenceLabel($preference_number),
        '@topic' => $result['topic'],
      ]));
    } else {
      $this->messenger()->addError($this->t('Failed to send offer: @error', [
        '@error' => $result['error'],
      ]));
    }
    
    $submission = WebformSubmission::load($submission_id);
    $webform_id = $submission->getWebform()->id();
    
    return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
  } catch (\Exception $e) {
    $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
    return new RedirectResponse('/dean/offer-letters-overview');
  }
}

protected function getPreferenceLabel($pref_num) {
  $labels = [1 => '1st', 2 => '2nd', 3 => '3rd'];
  return $labels[$pref_num] ?? $pref_num;
}
```

#### 5.3 Update Offer Acceptance Controller

**File:** `src/Controller/OfferAcceptanceController.php`

**Modify `acceptOffer()` to track preference:**

```php
public function acceptOffer($token) {
  $offer_service = \Drupal::service('avt_internship.offer_management');
  $result = $offer_service->acceptOffer($token);
  
  if ($result['success']) {
    // Get offer details to record accepted preference
    $offer = $this->database->select('avt_internship_offer_tracking', 'o')
      ->fields('o')
      ->condition('token', $token)
      ->execute()
      ->fetchObject();
    
    if ($offer) {
      // Update submission with final assignment
      $submission = WebformSubmission::load($offer->submission_id);
      $data = $submission->getData();
      
      $data['accepted_preference_number'] = $offer->offered_preference;
      $data['final_topic_id'] = $offer->offered_topic_id;
      $data['final_faculty_uid'] = $offer->offered_faculty_uid;
      $data['offer_acceptance_date'] = time();
      
      // Load topic and faculty names
      $topic = \Drupal::entityTypeManager()->getStorage('node')->load($offer->offered_topic_id);
      $faculty = \Drupal\user\Entity\User::load($offer->offered_faculty_uid);
      
      $data['final_topic_title'] = $topic ? $topic->getTitle() : '';
      $data['final_faculty_name'] = $faculty ? $faculty->getDisplayName() : '';
      
      $submission->setData($data);
      $submission->save();
    }
  }
  
  return $result;
}
```

---data = $submission->getData();
  
  $mailManager = \Drupal::service('plugin.manager.mail');
  $module = 'avt_internship';
  $key = 'offer_auto_fallback';
  
  // Get dean email from config
  $config = \Drupal::config('avt_internship.offer_letter_settings');
  $to = $config->get('dean_email') ?? 'dean@iist.ac.in';
  
  $params = [
    'student_name' => $data['student_name'] ?? 'Student',
    'submission_id' => $submission_id,
    'preference_number' => $preference_number,
    'topic_title' => $topic_title,
  ];
  
  $mailManager->mail($module, $key, $to, 'en', $params);
}
```

#### 5.2 Update Offer Acceptance Controller

**File:** `src/Controller/OfferAcceptanceController.php`

**Modify `acceptOffer()` to track preference:**

```php
public function acceptOffer($token) {
  $offer_service = \Drupal::service('avt_internship.offer_management');
  $result = $offer_service->acceptOffer($token);
  
  if ($result['success']) {
    // Get offer details to record accepted preference
    $offer = $this->database->select('avt_internship_offer_tracking', 'o')
      ->fields('o')
      ->condition('token', $token)
      ->execute()
      ->fetchObject();
    
    if ($offer) {
      // Update submission with final assignment
      $submission = WebformSubmission::load($offer->submission_id);
      $data = $submission->getData();
      
      $data['accepted_preference_number'] = $offer->offered_preference;
      $data['final_topic_id'] = $offer->offered_topic_id;
      $data['final_faculty_uid'] = $offer->offered_faculty_uid;
      $data['offer_acceptance_date'] = time();
      
      // Load topic and faculty names
      $topic = \Drupal::entityTypeManager()->getStorage('node')->load($offer->offered_topic_id);
      $faculty = \Drupal\user\Entity\User::load($offer->offered_faculty_uid);
      
      $data['final_topic_title'] = $topic ? $topic->getTitle() : '';
      $data['final_faculty_name'] = $faculty ? $faculty->getDisplayName() : '';
      
      $submission->setData($data);
      $submission->save();
    }
  }
  
  return $result;
}
```

---

## Testing Checklist

### Scenario 1: Three Different Faculty
- [ ] Student selects 3 topics from 3 different faculty
- [ ] Each faculty sees the application
- [ ] Each faculty can review independently
- [ ] Dean SA sees all 3 reviews
- [ ] Offer sent for 1st preference
- [ ] Student accepts → records preference = 1
- [ ] Student rejects → auto-fallback to 2nd preference

### Scenario 2: Same Faculty, Multiple Topics
- [ ] Student selects 3 topics from same faculty
- [ ] Faculty sees multi-preference review form
- [ ] Faculty can review all 3 topics separately
- [ ] Dean SA sees breakdown by preference
- [ ] Offer sent respects preference order

### Scenario 3: Mixed Faculty
- [ ] Student selects: 1st (Faculty A), 2nd (Faculty A), 3rd (Faculty B)
- [ ] Faculty A sees multi-preference form for 1st and 2nd
- [ ] Faculty B sees standard form for 3rd
- [ ] All reviews tracked correctly

### Scenario 4: Fallback Chain
- [ ] 1st preference rejected → auto-send 2nd
- [ ] 2nd preference rejected → auto-send 3rd
- [ ] 3rd preference rejected → no more options
- [ ] Dean SA notified at each step

---

## Configuration Options

Add to `OfferLetterSettingsForm.php`:

```php
$form['multi_preference'] = [
  '#type' => 'fieldset',
  '#title' => $this->t('Multi-Preference Settings'),
  '#collapsible' => TRUE,
  '#collapsed' => FALSE,
];

$form['multi_preference']['enable_auto_fallback'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Enable automatic fallback'),
  '#description' => $this->t('Automatically send next preference offer when student rejects'),
  '#default_value' => $config->get('enable_auto_fallback') ?? TRUE,
];

$form['multi_preference']['require_dean_approval_fallback'] = [
  '#type' => 'checkbox',
  '#title' => $this->t('Require Dean approval before fallback'),
  '#description' => $this->t('Send notification to Dean, wait for approval before sending fallback offer'),
  '#default_value' => $config->get('require_dean_approval_fallback') ?? FALSE,
  '#states' => [
    'visible' => [
      ':input[name="enable_auto_fallback"]' => ['checked' => TRUE],
    ],
  ],
];
```

---

## Summary

### ✅ Advantages of Same Routes Approach:

1. **Code Reuse**: 90% of existing logic remains unchanged
2. **Consistent UX**: Faculty/Dean use familiar interfaces
3. **Easier Maintenance**: Single codebase, conditional logic
4. **Gradual Migration**: Can enable/disable features per webform
5. **Backward Compatible**: Old submissions work without changes

### Implementation Timeline:

- **Week 1**: Database schema (Phase 1)
- **Week 2**: Multi-preference service + Faculty form updates (Phases 2-3)
- **Week 3**: Dean dashboard updates (Phase 4)
- **Week 4-5**: Offer cascade logic + Testing (Phase 5)

### Key Files Modified:

- `avt_internship.install` - Database updates
- `avt_internship.services.yml` - New service registration
- `src/Service/MultiPreferenceReviewService.php` - NEW file
- `src/Form/FacultyReviewForm.php` - Enhanced with multi-pref logic
- `src/Controller/DeanDashboardController.php` - Display multi-reviews
- `src/Service/OfferManagementService.php` - Preference-based offers
- `src/Controller/OfferAcceptanceController.php` - Track accepted preference

**No new routes required** - All handled through existing routes with conditional logic!
