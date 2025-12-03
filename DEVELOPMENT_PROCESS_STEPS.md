# Multi-Preference System - Step-by-Step Development Process

**Project:** Summer Internship Multi-Preference Workflow  
**Estimated Time:** 4-5 weeks  
**Start Date:** December 3, 2025

---

## Development Process Overview

```
Phase 1: Database    →  Phase 2: Services  →  Phase 3: Faculty UI  →  Phase 4: Dean UI  →  Phase 5: Testing
(3-4 days)              (5-6 days)            (4-5 days)              (5-6 days)           (5-7 days)
```

---

## 📋 Pre-Development Checklist

- [ ] Backup production database
- [ ] Create feature branch: `git checkout -b feature/multi-preference-workflow`
- [ ] Set up local development environment (Lando running)
- [ ] Clear Drupal cache: `lando drush cr`
- [ ] Export current config: `lando drush cex -y`

---

## PHASE 1: Database Foundation (Days 1-4)

### Day 1: Create Faculty Reviews Table

#### Step 1.1: Update Install File

**File:** `web/modules/custom/avt_internship/avt_internship.install`

**Action:** Add new table schema to `hook_schema()`

```bash
# Open file
code web/modules/custom/avt_internship/avt_internship.install
```

**Add after existing schemas (around line 400):**

```php
  // Multi-preference faculty reviews table
  $schema['avt_internship_faculty_reviews'] = [
    'description' => 'Stores individual faculty reviews for each preference',
    'fields' => [
      'id' => [
        'type' => 'serial',
        'unsigned' => TRUE,
        'not null' => TRUE,
        'description' => 'Primary Key: Unique review ID',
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
        'description' => '1, 2, or 3 - which preference this review is for',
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
        'description' => 'Faculty ranking 1-10 (1=highest priority)',
      ],
      'faculty_comments' => [
        'type' => 'text',
        'size' => 'big',
        'description' => 'Faculty feedback for this specific topic',
      ],
      'reviewed_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'description' => 'Unix timestamp of review',
      ],
      'created_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
        'description' => 'Unix timestamp of creation',
      ],
    ],
    'primary key' => ['id'],
    'indexes' => [
      'submission' => ['submission_id'],
      'faculty' => ['faculty_uid'],
      'topic' => ['topic_id'],
      'status' => ['review_status'],
      'preference' => ['preference_number'],
    ],
    'unique keys' => [
      'unique_review' => ['submission_id', 'faculty_uid', 'preference_number'],
    ],
  ];
```

#### Step 1.2: Create Update Hook

**Add at bottom of install file:**

```php
/**
 * Implements hook_update_N().
 * Create faculty reviews table for multi-preference tracking.
 */
function avt_internship_update_9007() {
  $database = \Drupal::database();
  $schema = $database->schema();
  
  if ($schema->tableExists('avt_internship_faculty_reviews')) {
    return t('Table avt_internship_faculty_reviews already exists.');
  }
  
  $spec = [
    'description' => 'Stores individual faculty reviews for each preference',
    'fields' => [
      'id' => [
        'type' => 'serial',
        'unsigned' => TRUE,
        'not null' => TRUE,
        'description' => 'Primary Key: Unique review ID',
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
        'description' => 'Faculty ranking 1-10',
      ],
      'faculty_comments' => [
        'type' => 'text',
        'size' => 'big',
        'description' => 'Faculty feedback',
      ],
      'reviewed_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'description' => 'Unix timestamp of review',
      ],
      'created_at' => [
        'type' => 'int',
        'unsigned' => TRUE,
        'not null' => TRUE,
        'description' => 'Unix timestamp of creation',
      ],
    ],
    'primary key' => ['id'],
    'indexes' => [
      'submission' => ['submission_id'],
      'faculty' => ['faculty_uid'],
      'topic' => ['topic_id'],
      'status' => ['review_status'],
      'preference' => ['preference_number'],
    ],
    'unique keys' => [
      'unique_review' => ['submission_id', 'faculty_uid', 'preference_number'],
    ],
  ];
  
  $schema->createTable('avt_internship_faculty_reviews', $spec);
  
  return t('Created avt_internship_faculty_reviews table for multi-preference tracking.');
}
```

#### Step 1.3: Run Database Update

```bash
# Run the update hook
lando drush updb -y

# Verify table created
lando drush sqlq "SHOW TABLES LIKE 'avt_internship_faculty_reviews'"

# Check table structure
lando drush sqlq "DESCRIBE avt_internship_faculty_reviews"
```

**Expected Output:**
```
+--------------------+--------------+------+
| Field              | Type         | Null |
+--------------------+--------------+------+
| id                 | int          | NO   |
| submission_id      | int          | NO   |
| faculty_uid        | int          | NO   |
| preference_number  | tinyint      | NO   |
| topic_id           | int          | NO   |
| review_status      | varchar(20)  | NO   |
| selection_priority | smallint     | YES  |
| faculty_comments   | longtext     | YES  |
| reviewed_at        | int          | YES  |
| created_at         | int          | NO   |
+--------------------+--------------+------+
```

---

### Day 2: Extend Offer Tracking Table

#### Step 2.1: Create Update Hook for Offer Tracking

**File:** `web/modules/custom/avt_internship/avt_internship.install`

**Add after previous update hook:**

```php
/**
 * Implements hook_update_N().
 * Add multi-preference columns to offer tracking table.
 */
function avt_internship_update_9008() {
  $database = \Drupal::database();
  $schema = $database->schema();
  $table = 'avt_internship_offer_tracking';
  
  if (!$schema->tableExists($table)) {
    return t('Table @table does not exist. Skipping update.', ['@table' => $table]);
  }
  
  $messages = [];
  
  // Add offered_preference column
  if (!$schema->fieldExists($table, 'offered_preference')) {
    $schema->addField($table, 'offered_preference', [
      'type' => 'int',
      'size' => 'tiny',
      'description' => '1, 2, or 3 - which preference this offer is for',
    ]);
    $messages[] = 'Added offered_preference column';
  }
  
  // Add offered_topic_id column
  if (!$schema->fieldExists($table, 'offered_topic_id')) {
    $schema->addField($table, 'offered_topic_id', [
      'type' => 'int',
      'unsigned' => TRUE,
      'description' => 'Topic node ID for this offer',
    ]);
    $messages[] = 'Added offered_topic_id column';
  }
  
  // Add offered_faculty_uid column
  if (!$schema->fieldExists($table, 'offered_faculty_uid')) {
    $schema->addField($table, 'offered_faculty_uid', [
      'type' => 'int',
      'unsigned' => TRUE,
      'description' => 'Faculty UID for this offer',
    ]);
    $messages[] = 'Added offered_faculty_uid column';
  }
  
  // Add can_fallback_to_next column
  if (!$schema->fieldExists($table, 'can_fallback_to_next')) {
    $schema->addField($table, 'can_fallback_to_next', [
      'type' => 'int',
      'size' => 'tiny',
      'default' => 1,
      'description' => 'Allow automatic fallback to next preference (boolean)',
    ]);
    $messages[] = 'Added can_fallback_to_next column';
  }
  
  // Add previous_offer_id column
  if (!$schema->fieldExists($table, 'previous_offer_id')) {
    $schema->addField($table, 'previous_offer_id', [
      'type' => 'int',
      'unsigned' => TRUE,
      'description' => 'Link to previous rejected offer (for fallback chain)',
    ]);
    $messages[] = 'Added previous_offer_id column';
  }
  
  // Add indexes
  try {
    $schema->addIndex($table, 'idx_offered_preference', ['offered_preference'], []);
    $messages[] = 'Added index on offered_preference';
  } catch (\Exception $e) {
    $messages[] = 'Index idx_offered_preference already exists';
  }
  
  try {
    $schema->addIndex($table, 'idx_offered_topic', ['offered_topic_id'], []);
    $messages[] = 'Added index on offered_topic_id';
  } catch (\Exception $e) {
    $messages[] = 'Index idx_offered_topic already exists';
  }
  
  return t('Updated offer tracking table: @messages', [
    '@messages' => implode(', ', $messages)
  ]);
}
```

#### Step 2.2: Run Update and Verify

```bash
# Run update
lando drush updb -y

# Verify columns added
lando drush sqlq "DESCRIBE avt_internship_offer_tracking"

# Check indexes
lando drush sqlq "SHOW INDEXES FROM avt_internship_offer_tracking"
```

---

### Day 3-4: Testing Database Schema

#### Step 3.1: Create Test Data Script

**File:** `test-multi-preference-db.php` (in module root)

```php
<?php

use Drupal\webform\Entity\WebformSubmission;

// Test inserting faculty review
$database = \Drupal::database();

$review_id = $database->insert('avt_internship_faculty_reviews')
  ->fields([
    'submission_id' => 1,
    'faculty_uid' => 123,
    'preference_number' => 1,
    'topic_id' => 456,
    'review_status' => 'approved',
    'selection_priority' => 2,
    'faculty_comments' => 'Test comment for 1st preference',
    'reviewed_at' => time(),
    'created_at' => time(),
  ])
  ->execute();

echo "Inserted review ID: {$review_id}\n";

// Test query
$review = $database->select('avt_internship_faculty_reviews', 'r')
  ->fields('r')
  ->condition('id', $review_id)
  ->execute()
  ->fetchObject();

print_r($review);

// Clean up
$database->delete('avt_internship_faculty_reviews')
  ->condition('id', $review_id)
  ->execute();

echo "Test completed and cleaned up.\n";
```

**Run test:**
```bash
lando drush php:script test-multi-preference-db.php
```

#### Step 3.2: Commit Phase 1

```bash
git add web/modules/custom/avt_internship/avt_internship.install
git commit -m "Phase 1: Add database tables for multi-preference workflow

- Created avt_internship_faculty_reviews table
- Extended avt_internship_offer_tracking table
- Added update hooks 9007 and 9008"
```

---

## PHASE 2: Service Layer (Days 5-10)

### Day 5: Create Multi-Preference Review Service

#### Step 5.1: Create Service File

**File:** `web/modules/custom/avt_internship/src/Service/MultiPreferenceReviewService.php`

```bash
# Create file
touch web/modules/custom/avt_internship/src/Service/MultiPreferenceReviewService.php
```

**Add content:** (Copy from MULTI_PREFERENCE_DEVELOPMENT_PLAN.md Phase 2.1)

#### Step 5.2: Register Service

**File:** `web/modules/custom/avt_internship/avt_internship.services.yml`

**Add after existing services:**

```yaml
  avt_internship.multi_preference_review:
    class: Drupal\avt_internship\Service\MultiPreferenceReviewService
    arguments: ['@database', '@current_user']
```

#### Step 5.3: Clear Cache and Test Service

```bash
# Clear cache
lando drush cr

# Test service is available
lando drush php:eval "print_r(\Drupal::service('avt_internship.multi_preference_review'));"
```

---

### Day 6-7: Extend Offer Management Service

#### Step 6.1: Add Methods to OfferManagementService

**File:** `web/modules/custom/avt_internship/src/Service/OfferManagementService.php`

**Add these methods:** (Copy from MULTI_PREFERENCE_DEVELOPMENT_PLAN.md Phase 5.1)
1. `getOfferState()`
2. `sendOfferForPreference()`
3. `handleOfferRejectionWithFallback()`

```bash
# Open file
code web/modules/custom/avt_internship/src/Service/OfferManagementService.php
```

#### Step 6.2: Test Offer State Logic

**Create test script:** `test-offer-state.php`

```php
<?php

$offer_service = \Drupal::service('avt_internship.offer_management');

// Test with a sample submission ID
$submission_id = 100; // Replace with real ID

$state = $offer_service->getOfferState($submission_id);

print_r($state);
```

```bash
lando drush php:script test-offer-state.php
```

#### Step 6.3: Commit Phase 2

```bash
git add web/modules/custom/avt_internship/src/Service/MultiPreferenceReviewService.php
git add web/modules/custom/avt_internship/avt_internship.services.yml
git add web/modules/custom/avt_internship/src/Service/OfferManagementService.php
git commit -m "Phase 2: Add service layer for multi-preference reviews

- Created MultiPreferenceReviewService
- Extended OfferManagementService with state machine
- Added getOfferState() for progressive disclosure"
```

---

## PHASE 3: Faculty Review Form (Days 11-15)

### Day 11: Update Faculty Review Form

#### Step 11.1: Backup Current Form

```bash
cp web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php \
   web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php.backup
```

#### Step 11.2: Modify buildForm Method

**File:** `web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php`

**Add detection logic around line 120:**

```php
// After loading submission and data...
$is_summer = ($data['internship_type'] ?? '') === 'summer_internship';
$multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');

if ($is_summer) {
  // Check if faculty has multiple preferences
  $faculty_preferences = $multi_pref_service->getFacultyPreferences(
    $submission_id, 
    $this->currentUser->id()
  );
  
  if (count($faculty_preferences) > 1) {
    // Multi-preference review
    $this->buildMultiPreferenceReview($form, $form_state, $submission_id, $faculty_preferences, $data);
    return $form; // Early return
  }
}

// Standard single review (existing code continues)
```

#### Step 11.3: Add Multi-Preference Methods

**Add these methods to FacultyReviewForm.php:**
1. `buildMultiPreferenceReview()`
2. `getPreferenceLabel()`
3. `submitMultiPreferenceReview()`
4. `submitSinglePreferenceReview()`

(Copy from MULTI_PREFERENCE_DEVELOPMENT_PLAN.md Phase 3.2 and 3.3)

#### Step 11.4: Test Faculty Form

```bash
# Clear cache
lando drush cr

# Visit faculty review page
# URL: /faculty/review/{submission_id}/form
```

**Test cases:**
1. Open submission with single topic → should show standard form
2. Open submission with 3 topics from same faculty → should show multi-preference form

---

### Day 12-13: Add CSS/JS for Multi-Preference Form

#### Step 12.1: Create CSS File

**File:** `web/modules/custom/avt_internship/css/multi-preference-review.css`

```css
.preference-review-fieldset {
  margin-bottom: 20px;
  padding: 20px;
  border: 2px solid #e0e0e0;
  border-radius: 8px;
  background: #f9f9f9;
}

.preference-review-fieldset legend {
  font-size: 18px;
  font-weight: bold;
  color: #333;
  padding: 5px 15px;
  background: white;
  border: 2px solid #e0e0e0;
  border-radius: 4px;
}

.preference-review-fieldset.preference-1 {
  border-color: #4CAF50;
}

.preference-review-fieldset.preference-2 {
  border-color: #2196F3;
}

.preference-review-fieldset.preference-3 {
  border-color: #FF9800;
}
```

#### Step 12.2: Update Library Definition

**File:** `web/modules/custom/avt_internship/avt_internship.libraries.yml`

**Add:**

```yaml
multi-preference-review:
  version: 1.0
  css:
    theme:
      css/multi-preference-review.css: {}
  js:
    js/multi-preference-review.js: {}
  dependencies:
    - core/jquery
    - core/drupal
```

#### Step 12.3: Attach Library to Form

**In FacultyReviewForm.php buildMultiPreferenceReview() method:**

```php
$form['#attached']['library'][] = 'avt_internship/multi-preference-review';
```

#### Step 12.4: Commit Phase 3

```bash
git add web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php
git add web/modules/custom/avt_internship/css/multi-preference-review.css
git add web/modules/custom/avt_internship/avt_internship.libraries.yml
git commit -m "Phase 3: Implement multi-preference faculty review form

- Added detection for summer internship + multiple topics
- Created multi-preference review UI
- Added separate fieldsets for each preference
- Added CSS styling for preference forms"
```

---

## PHASE 4: Dean Dashboard (Days 16-20)

### Day 16: Update Dean Review Display

#### Step 16.1: Update Dean Dashboard Controller

**File:** `web/modules/custom/avt_internship/src/Controller/DeanDashboardController.php`

**Find method:** `deanReviewSubmission()`

**Add after existing review display (around line 1900):**

```php
// Check for multi-preference reviews (summer internship)
$data = $submission->getData();
$is_summer = ($data['internship_type'] ?? '') === 'summer_internship';

if ($is_summer) {
  $multi_pref_service = \Drupal::service('avt_internship.multi_preference_review');
  $faculty_reviews = $multi_pref_service->getSubmissionReviews($submission_id);
  
  if (!empty($faculty_reviews)) {
    $reviews_html = $this->buildMultiReviewDisplay($faculty_reviews, $data);
    $build['multi_reviews'] = [
      '#type' => 'markup',
      '#markup' => $reviews_html,
      '#weight' => -5,
    ];
  }
}
```

#### Step 16.2: Add Helper Methods

**Add to DeanDashboardController.php:**
1. `buildMultiReviewDisplay()`
2. `getPreferenceFieldName()`
3. `getPreferenceLabel()`

(Copy from MULTI_PREFERENCE_DEVELOPMENT_PLAN.md Phase 5.2)

---

### Day 17-18: Progressive Offer UI

#### Step 17.1: Create Progressive Offer Method

**File:** `web/modules/custom/avt_internship/src/Controller/DeanDashboardController.php`

**Add method:** `buildProgressiveOfferUI()`

(Copy complete implementation from MULTI_PREFERENCE_DEVELOPMENT_PLAN.md Phase 5.2)

#### Step 17.2: Integrate into Offer Manager Page

**File:** `web/modules/custom/avt_internship/src/Controller/DocumentGenerationController.php`

**Find method:** `offerManager()`

**Add before existing offer buttons (around line 800):**

```php
// Check if this is summer internship with multi-preference
$data = $submission->getData();
$is_summer = ($data['internship_type'] ?? '') === 'summer_internship';

if ($is_summer) {
  // Check if has multiple preferences
  $has_prefs = !empty($data['first_preference']) || 
                !empty($data['second_preference']) || 
                !empty($data['third_preference']);
  
  if ($has_prefs) {
    $controller = new \Drupal\avt_internship\Controller\DeanDashboardController();
    $progressive_ui = $controller->buildProgressiveOfferUI($submission_id, $data);
    
    $build['progressive_offers'] = [
      '#type' => 'markup',
      '#markup' => $progressive_ui,
      '#weight' => -10,
    ];
    
    // Don't show standard offer buttons
    $build['standard_offer_section']['#access'] = FALSE;
  }
}
```

---

### Day 19: Add Preference-Specific Route

#### Step 19.1: Add Route

**File:** `web/modules/custom/avt_internship/avt_internship.routing.yml`

**Add after existing offer routes (around line 370):**

```yaml
# Dean: Send offer for specific preference
avt_internship.send_offer_preference:
  path: '/dean/send-offer/{submission_id}/preference/{preference_number}'
  defaults:
    _controller: '\Drupal\avt_internship\Controller\DocumentGenerationController::sendOfferForPreference'
    _title: 'Send Offer Letter'
  requirements:
    _role: 'dean_sa'
    submission_id: '\d+'
    preference_number: '[1-3]'
  methods: [GET]
```

#### Step 19.2: Add Controller Method

**File:** `web/modules/custom/avt_internship/src/Controller/DocumentGenerationController.php`

**Add method:**

```php
/**
 * Send offer letter for specific preference.
 */
public function sendOfferForPreference($submission_id, $preference_number) {
  try {
    $result = $this->offerManagement->sendOfferForPreference($submission_id, $preference_number);
    
    if ($result['success']) {
      $pref_label = ['1' => '1st', '2' => '2nd', '3' => '3rd'][$preference_number] ?? $preference_number;
      
      $this->messenger()->addStatus($this->t('✅ Offer letter sent for @pref preference: @topic', [
        '@pref' => $pref_label,
        '@topic' => $result['topic'],
      ]));
      
      // Log activity
      if ($this->activityLog) {
        $submission = WebformSubmission::load($submission_id);
        $data = $submission->getData();
        
        $this->activityLog->logActivity(
          $submission_id,
          'offer_sent_preference',
          'offer_sent',
          'offer_generated',
          [
            'preference_number' => $preference_number,
            'topic_title' => $result['topic'],
            'document_number' => $result['document_id'] ?? '',
          ]
        );
      }
    } else {
      $this->messenger()->addError($this->t('❌ Failed to send offer: @error', [
        '@error' => $result['error'],
      ]));
    }
    
    $submission = WebformSubmission::load($submission_id);
    $webform_id = $submission->getWebform()->id();
    
    return new RedirectResponse('/dean/webform/' . $webform_id . '/offer_letters/' . $submission_id);
    
  } catch (\Exception $e) {
    \Drupal::logger('avt_internship')->error('Error sending preference offer: @error', [
      '@error' => $e->getMessage()
    ]);
    
    $this->messenger()->addError($this->t('Error: @error', ['@error' => $e->getMessage()]));
    return new RedirectResponse('/dean/offer-letters-overview');
  }
}
```

#### Step 19.3: Test Routes

```bash
# Clear cache
lando drush cr

# Test route exists
lando drush router:rebuild
lando drush route:debug avt_internship.send_offer_preference
```

#### Step 19.4: Commit Phase 4

```bash
git add web/modules/custom/avt_internship/src/Controller/DeanDashboardController.php
git add web/modules/custom/avt_internship/src/Controller/DocumentGenerationController.php
git add web/modules/custom/avt_internship/avt_internship.routing.yml
git commit -m "Phase 4: Implement progressive offer UI for Dean SA

- Added multi-review display on dean review page
- Created progressive offer UI with locking
- Added preference-specific offer route
- Implemented state-based button enabling/disabling"
```

---

## PHASE 5: Testing & Refinement (Days 21-25)

### Day 21: Unit Testing Setup

#### Step 21.1: Create Test Submission Data

**Create SQL script:** `test-data-multi-preference.sql`

```sql
-- Insert test topics
INSERT INTO node_field_data (nid, vid, type, langcode, title, uid, status, created, changed)
VALUES 
  (901, 901, 'internship_topic', 'en', 'Machine Learning - Faculty A', 10, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (902, 902, 'internship_topic', 'en', 'Deep Learning - Faculty A', 10, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (903, 903, 'internship_topic', 'en', 'Neural Networks - Faculty A', 10, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Insert test application (you'll need to adjust webform_id)
-- This is just structure - actual submission needs proper webform setup
```

#### Step 21.2: Manual Test Checklist

**Create:** `TESTING_CHECKLIST.md`

```markdown
# Multi-Preference Testing Checklist

## Test 1: Same Faculty, 3 Topics
- [ ] Create submission with 3 topics from Faculty A
- [ ] Login as Faculty A
- [ ] Navigate to review page
- [ ] Verify multi-preference form appears
- [ ] Submit reviews for all 3 preferences
- [ ] Verify data saved in avt_internship_faculty_reviews table
- [ ] Login as Dean SA
- [ ] Verify all 3 reviews display
- [ ] Verify only 1st preference has active button
- [ ] Send 1st preference offer
- [ ] Verify other preferences locked

## Test 2: Three Different Faculty
- [ ] Create submission with 3 topics from different faculty
- [ ] Each faculty reviews their topic
- [ ] Dean sees all 3 reviews
- [ ] Only 1st preference active
- [ ] Test rejection workflow

## Test 3: Offer Cascade
- [ ] Send 1st preference offer
- [ ] Student rejects
- [ ] Verify 2nd preference unlocks
- [ ] Send 2nd preference offer
- [ ] Student accepts
- [ ] Verify final assignment recorded

## Test 4: Error Prevention
- [ ] Try to manually access /dean/send-offer/{id}/preference/2
- [ ] Verify error: "Must send 1st preference first"
- [ ] After sending 1st, try to send 2nd while waiting
- [ ] Verify locked message
```

---

### Day 22-23: Integration Testing

#### Execute All Test Scenarios

```bash
# Run tests from TESTING_CHECKLIST.md
# Document any issues found
```

#### Database Verification Queries

```sql
-- Check faculty reviews
SELECT 
  r.*,
  u.name as faculty_name,
  n.title as topic_title
FROM avt_internship_faculty_reviews r
LEFT JOIN users_field_data u ON r.faculty_uid = u.uid
LEFT JOIN node_field_data n ON r.topic_id = n.nid
WHERE r.submission_id = [TEST_SUBMISSION_ID];

-- Check offer tracking
SELECT 
  o.*
FROM avt_internship_offer_tracking o
WHERE o.submission_id = [TEST_SUBMISSION_ID]
ORDER BY o.offered_preference ASC;

-- Check final assignments
SELECT 
  wsd.sid,
  MAX(CASE WHEN wsd.name = 'accepted_preference_number' THEN wsd.value END) as accepted_pref,
  MAX(CASE WHEN wsd.name = 'final_topic_title' THEN wsd.value END) as final_topic
FROM webform_submission_data wsd
WHERE wsd.sid = [TEST_SUBMISSION_ID]
GROUP BY wsd.sid;
```

---

### Day 24: Bug Fixes & Polish

#### Common Issues to Check

1. **Permission Issues:**
```bash
# Verify faculty can access review form
lando drush role:perm:list faculty
```

2. **Cache Issues:**
```bash
# Clear all caches
lando drush cr
lando drush cc css-js
```

3. **Form Validation:**
- Test required field validation
- Test priority field only required when approving
- Test comments optional

4. **UI Issues:**
- Check mobile responsiveness
- Verify badge colors
- Test locked state messages

---

### Day 25: Documentation & Deployment Prep

#### Step 25.1: Update User Documentation

**File:** `web/modules/custom/avt_internship/docs/MULTI_PREFERENCE_USER_GUIDE.md`

```markdown
# Multi-Preference Workflow User Guide

## For Faculty

### Reviewing Applications with Multiple Topics

If a student selects multiple topics you supervise:

1. You'll see separate review sections for each topic
2. Review each topic independently
3. You can approve some and reject others
4. If approving, rank each topic separately (1-10)
...

## For Dean SA

### Progressive Offer Sending

1. Open application with multiple preferences
2. Only the current actionable preference shows a button
3. Other preferences are locked until previous resolved
4. After rejection, next preference auto-unlocks
...
```

#### Step 25.2: Export Configuration

```bash
# Export all config changes
lando drush cex -y

# Commit config
git add config/sync/
git commit -m "Export configuration for multi-preference system"
```

#### Step 25.3: Create Migration Plan

**File:** `DEPLOYMENT_PLAN.md`

```markdown
# Multi-Preference System Deployment Plan

## Pre-Deployment
1. [ ] Backup production database
2. [ ] Test on staging environment
3. [ ] Document rollback procedure

## Deployment Steps
1. [ ] Pull code to production
2. [ ] Run: drush updb -y
3. [ ] Run: drush cr
4. [ ] Run: drush cim -y
5. [ ] Verify tables created
6. [ ] Test with one sample application

## Post-Deployment
1. [ ] Monitor error logs
2. [ ] Test faculty review process
3. [ ] Test dean offer sending
4. [ ] Verify email notifications working

## Rollback (if needed)
1. [ ] Revert code
2. [ ] Run: drush sql:drop avt_internship_faculty_reviews
3. [ ] Remove columns from offer tracking table
```

---

## Final Commit & Merge

```bash
# Final commit
git add .
git commit -m "Multi-preference workflow complete - ready for review"

# Push feature branch
git push origin feature/multi-preference-workflow

# Create pull request or merge to master
git checkout master
git merge feature/multi-preference-workflow
git push origin master
```

---

## Post-Implementation Checklist

- [ ] All database updates run successfully
- [ ] Services registered and working
- [ ] Faculty can review multiple preferences
- [ ] Dean sees progressive offer UI
- [ ] Offer state machine working correctly
- [ ] Rejection triggers auto-unlock
- [ ] Final assignment tracking works
- [ ] All tests passing
- [ ] Documentation updated
- [ ] Configuration exported
- [ ] Deployment plan ready

---

## Support & Monitoring

### Week 1 After Deployment

**Daily checks:**
```bash
# Check for errors
lando drush watchdog:show --severity=Error --count=50

# Check faculty review submissions
lando drush sqlq "SELECT COUNT(*) FROM avt_internship_faculty_reviews WHERE DATE(FROM_UNIXTIME(created_at)) = CURDATE()"

# Check offer sending
lando drush sqlq "SELECT offered_preference, COUNT(*) FROM avt_internship_offer_tracking GROUP BY offered_preference"
```

### Common Support Queries

```sql
-- Find stuck offers (pending > 7 days)
SELECT * FROM avt_internship_offer_tracking 
WHERE status = 'pending' 
AND sent_at < UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 7 DAY));

-- Find submissions with incomplete reviews
SELECT DISTINCT submission_id 
FROM avt_internship_faculty_reviews 
WHERE review_status = 'pending';

-- Get acceptance rates by preference
SELECT 
  offered_preference,
  COUNT(*) as total,
  SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted,
  ROUND(SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as acceptance_rate
FROM avt_internship_offer_tracking
GROUP BY offered_preference;
```

---

## Timeline Summary

| Phase | Days | Tasks | Deliverables |
|-------|------|-------|-------------|
| Phase 1 | 1-4 | Database setup | Tables created, update hooks |
| Phase 2 | 5-10 | Services | Multi-pref service, state machine |
| Phase 3 | 11-15 | Faculty UI | Multi-preference review form |
| Phase 4 | 16-20 | Dean UI | Progressive offer interface |
| Phase 5 | 21-25 | Testing | All scenarios tested, bugs fixed |

**Total: 25 working days (5 weeks)**

---

## Success Metrics

After 1 month of production use:

- [ ] 90%+ of multi-preference reviews completed without issues
- [ ] 0 cases of wrong preference offers sent
- [ ] Dean SA satisfaction score > 4/5
- [ ] Faculty satisfaction score > 4/5
- [ ] Average time to process multi-preference application < 7 days

---

**Ready to start? Begin with Phase 1, Day 1! 🚀**
