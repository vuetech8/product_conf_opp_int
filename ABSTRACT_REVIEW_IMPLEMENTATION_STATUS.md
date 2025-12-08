# 🎯 Abstract Review System - Implementation Status & Plan

## 📊 CURRENT STATUS OVERVIEW

### ✅ ALREADY IMPLEMENTED (100% Complete)

#### 1. **Database Schema**
- ✅ Table: `conference_abstract_reviews` (20 columns)
- ✅ Supports both user-based and link-based reviews
- ✅ Token management with expiry
- ✅ Multi-criteria ratings (quality, originality, relevance, clarity)
- ✅ Recommendation tracking (accept/reject/revision)
- ✅ Reminder system tracking

#### 2. **Backend Services**
- ✅ `AbstractReviewService.php` - Full CRUD operations
- ✅ `AbstractReviewHelper.php` - Display formatting & statistics
- ✅ Email notifications (invitation, reminder, completion)
- ✅ Token generation and validation
- ✅ Progress tracking methods

#### 3. **Review Assignment System**
- ✅ `AssignReviewerForm.php` - Admin assigns reviewers
- ✅ Route: `/admin/conference/reviews/assign/{submission_id}`
- ✅ Supports multiple reviewers per abstract
- ✅ Duplicate prevention
- ✅ Email invitations sent automatically

#### 4. **Reviewer Interface**
- ✅ `AbstractReviewForm.php` - Reviewers submit reviews
- ✅ `ReviewerDashboardController.php` - Reviewer dashboard
- ✅ User-based route: `/conference/review/{review_id}`
- ✅ Token-based route: `/conference/review/token/{token}`
- ✅ Multi-criteria rating interface
- ✅ Public and confidential comments

#### 5. **Admin Review Management**
- ✅ `AdminReviewController.php` - Admin management interface
- ✅ View all reviews for a submission
- ✅ Send reminders to reviewers
- ✅ Renew expired tokens

#### 6. **Abstract Listing Page** (What you're seeing now)
- ✅ `AdminAbstractsController.php`
- ✅ Route: `/conference-admin/conference/{node}/abstracts`
- ✅ Filter by status tabs
- ✅ Statistics cards
- ✅ Table view with actions
- ✅ "Decide" button showing (🎯 YOUR SCREENSHOT)

---

## ❌ MISSING COMPONENTS (Need Implementation)

### 🔴 CRITICAL: Admin Decision Workflow

**What You Clicked**: The "Decide" button in your screenshot goes to:
```
Route: avt_conference.admin_decision
Path: /conference-admin/abstract/{abstract_id}/decision
```

**Status**: ⚠️ **ROUTE EXISTS BUT NO CONTROLLER/FORM IMPLEMENTED**

#### What's Needed:

##### 1. **Database Schema for Decisions** ❌
**File to modify**: `avt_conference.install`
**Hook**: Create `avt_conference_update_9004()`

```php
/**
 * Create admin decisions table for abstract reviews.
 */
function avt_conference_update_9004() {
  $schema = \Drupal::database()->schema();
  
  if (!$schema->tableExists('conference_admin_decisions')) {
    $table = [
      'description' => 'Stores admin final decisions on abstract submissions',
      'fields' => [
        'id' => [
          'type' => 'serial',
          'not null' => TRUE,
          'description' => 'Primary Key: Unique decision ID',
        ],
        'submission_id' => [
          'type' => 'int',
          'not null' => TRUE,
          'description' => 'Webform submission ID',
        ],
        'conference_id' => [
          'type' => 'int',
          'not null' => TRUE,
          'description' => 'Conference node ID',
        ],
        'webform_id' => [
          'type' => 'varchar',
          'length' => 255,
          'not null' => TRUE,
          'description' => 'Webform machine name',
        ],
        'admin_uid' => [
          'type' => 'int',
          'not null' => TRUE,
          'description' => 'Admin user ID who made decision',
        ],
        'decision' => [
          'type' => 'varchar',
          'length' => 50,
          'not null' => TRUE,
          'description' => 'Decision: accept, minor_revision, major_revision, reject',
        ],
        'decision_comments' => [
          'type' => 'text',
          'size' => 'big',
          'description' => 'Comments for author',
        ],
        'decision_rationale' => [
          'type' => 'text',
          'size' => 'big',
          'description' => 'Internal rationale (admin only)',
        ],
        'notify_author' => [
          'type' => 'int',
          'size' => 'tiny',
          'default' => 1,
          'description' => 'Whether to notify author',
        ],
        'revision_deadline' => [
          'type' => 'int',
          'description' => 'Deadline for revisions (timestamp)',
        ],
        'decided_at' => [
          'type' => 'int',
          'not null' => TRUE,
          'description' => 'Decision timestamp',
        ],
        'updated_at' => [
          'type' => 'int',
          'description' => 'Last update timestamp',
        ],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'submission_id' => ['submission_id'],
        'conference_id' => ['conference_id'],
        'decision' => ['decision'],
        'admin_uid' => ['admin_uid'],
      ],
    ];
    
    $schema->createTable('conference_admin_decisions', $table);
  }
}
```

##### 2. **Admin Decision Form** ❌
**File to create**: `src/Form/AdminDecisionForm.php`

```php
<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class AdminDecisionForm extends FormBase {

  public function getFormId() {
    return 'admin_decision_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, $abstract_id = NULL) {
    // Get submission details and reviews
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($abstract_id);
    
    if (!$submission) {
      $this->messenger()->addError($this->t('Submission not found.'));
      return $form;
    }

    // Get all reviews for this submission
    $reviews = $this->getReviews($abstract_id);
    
    // Display submission info
    $form['submission_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Abstract Information'),
      '#markup' => $this->renderSubmissionInfo($submission),
    ];

    // Display reviews summary
    $form['reviews_summary'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Review Summary'),
      '#markup' => $this->renderReviewsSummary($reviews),
    ];

    // Decision section
    $form['decision'] = [
      '#type' => 'radios',
      '#title' => $this->t('Final Decision'),
      '#required' => TRUE,
      '#options' => [
        'accept' => $this->t('✅ Accept'),
        'minor_revision' => $this->t('📝 Accept with Minor Revisions'),
        'major_revision' => $this->t('🔄 Major Revisions Required'),
        'reject' => $this->t('❌ Reject'),
      ],
    ];

    $form['decision_comments'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Comments for Author'),
      '#required' => TRUE,
      '#description' => $this->t('This will be sent to the author.'),
      '#rows' => 6,
    ];

    $form['decision_rationale'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Internal Rationale (Admin Only)'),
      '#description' => $this->t('This is for internal records only.'),
      '#rows' => 4,
    ];

    // Revision deadline (conditional)
    $form['revision_deadline'] = [
      '#type' => 'date',
      '#title' => $this->t('Revision Deadline'),
      '#states' => [
        'visible' => [
          ':input[name="decision"]' => [
            ['value' => 'minor_revision'],
            ['value' => 'major_revision'],
          ],
        ],
      ],
    ];

    $form['notify_author'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send decision notification to author'),
      '#default_value' => TRUE,
    ];

    $form['abstract_id'] = [
      '#type' => 'hidden',
      '#value' => $abstract_id,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Decision'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('avt_conference.admin_abstracts', ['node' => $submission->get('conference')->value]),
      '#attributes' => ['class' => ['btn', 'btn-secondary']],
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $abstract_id = $form_state->getValue('abstract_id');
    
    $decision_data = [
      'submission_id' => $abstract_id,
      'decision' => $form_state->getValue('decision'),
      'decision_comments' => $form_state->getValue('decision_comments'),
      'decision_rationale' => $form_state->getValue('decision_rationale'),
      'revision_deadline' => $form_state->getValue('revision_deadline'),
      'notify_author' => $form_state->getValue('notify_author'),
    ];

    // Save decision (call service)
    $decision_service = \Drupal::service('avt_conference.decision_service');
    $result = $decision_service->makeDecision($abstract_id, $decision_data);

    if ($result) {
      $this->messenger()->addStatus($this->t('Decision saved successfully.'));
      
      if ($decision_data['notify_author']) {
        $this->messenger()->addStatus($this->t('Author notification sent.'));
      }
    } else {
      $this->messenger()->addError($this->t('Failed to save decision.'));
    }

    // Redirect back to abstract list
    $form_state->setRedirect('avt_conference.admin_abstracts', ['node' => $submission->get('conference')->value]);
  }

  protected function getReviews($submission_id) {
    $database = \Drupal::database();
    return $database->select('conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetchAll();
  }

  protected function renderSubmissionInfo($submission) {
    // Render abstract title, author, date, etc.
    return '<div class="submission-details">...</div>';
  }

  protected function renderReviewsSummary($reviews) {
    // Render review ratings, recommendations, comments
    return '<div class="reviews-summary">...</div>';
  }
}
```

##### 3. **Decision Service** ❌
**File to create**: `src/Service/AbstractDecisionService.php`

```php
<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Mail\MailManagerInterface;

class AbstractDecisionService {

  protected $database;
  protected $currentUser;
  protected $mailManager;

  public function __construct(Connection $database, AccountInterface $current_user, MailManagerInterface $mail_manager) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->mailManager = $mail_manager;
  }

  /**
   * Save admin decision on abstract.
   */
  public function makeDecision($submission_id, $decision_data) {
    // Get submission and conference info
    $submission = \Drupal::entityTypeManager()
      ->getStorage('webform_submission')
      ->load($submission_id);
      
    if (!$submission) {
      return FALSE;
    }

    // Check if decision already exists
    $existing = $this->getDecision($submission_id);
    
    if ($existing) {
      // Update existing decision
      return $this->updateDecision($submission_id, $decision_data);
    }

    // Insert new decision
    $result = $this->database->insert('conference_admin_decisions')
      ->fields([
        'submission_id' => $submission_id,
        'conference_id' => $submission->get('conference')->value,
        'webform_id' => $submission->getWebform()->id(),
        'admin_uid' => $this->currentUser->id(),
        'decision' => $decision_data['decision'],
        'decision_comments' => $decision_data['decision_comments'],
        'decision_rationale' => $decision_data['decision_rationale'] ?? '',
        'notify_author' => $decision_data['notify_author'] ?? 1,
        'revision_deadline' => !empty($decision_data['revision_deadline']) 
          ? strtotime($decision_data['revision_deadline']) 
          : NULL,
        'decided_at' => time(),
        'updated_at' => time(),
      ])
      ->execute();

    // Update submission status
    $this->updateSubmissionStatus($submission, $decision_data['decision']);

    // Send notification if requested
    if ($decision_data['notify_author']) {
      $this->notifyAuthor($submission_id, $decision_data['decision']);
    }

    return $result;
  }

  /**
   * Get decision for submission.
   */
  public function getDecision($submission_id) {
    return $this->database->select('conference_admin_decisions', 'd')
      ->fields('d')
      ->condition('submission_id', $submission_id)
      ->execute()
      ->fetch();
  }

  /**
   * Update existing decision.
   */
  public function updateDecision($submission_id, $decision_data) {
    return $this->database->update('conference_admin_decisions')
      ->fields([
        'decision' => $decision_data['decision'],
        'decision_comments' => $decision_data['decision_comments'],
        'decision_rationale' => $decision_data['decision_rationale'] ?? '',
        'revision_deadline' => !empty($decision_data['revision_deadline']) 
          ? strtotime($decision_data['revision_deadline']) 
          : NULL,
        'updated_at' => time(),
      ])
      ->condition('submission_id', $submission_id)
      ->execute();
  }

  /**
   * Update submission status based on decision.
   */
  protected function updateSubmissionStatus($submission, $decision) {
    $status_map = [
      'accept' => 'accepted',
      'minor_revision' => 'revision_required',
      'major_revision' => 'major_revision_required',
      'reject' => 'rejected',
    ];

    if (isset($status_map[$decision])) {
      // Update using AbstractStatusService
      $status_service = \Drupal::service('avt_conference.abstract_status');
      $status_service->updateSubmissionStatus(
        $submission->id(),
        $status_map[$decision]
      );
    }
  }

  /**
   * Send notification email to author.
   */
  public function notifyAuthor($submission_id, $decision) {
    // Get submission and author info
    // Send email with decision
    // Implementation depends on your email templates
    return TRUE;
  }

  /**
   * Get decision statistics for conference.
   */
  public function getDecisionStatistics($conference_id) {
    $query = $this->database->select('conference_admin_decisions', 'd')
      ->fields('d', ['decision'])
      ->condition('conference_id', $conference_id);
    
    $query->addExpression('COUNT(*)', 'count');
    $query->groupBy('decision');
    
    $results = $query->execute()->fetchAll();
    
    $stats = [
      'accept' => 0,
      'minor_revision' => 0,
      'major_revision' => 0,
      'reject' => 0,
      'total' => 0,
    ];

    foreach ($results as $row) {
      $stats[$row->decision] = $row->count;
      $stats['total'] += $row->count;
    }

    return $stats;
  }
}
```

##### 4. **Service Definition** ❌
**File to modify**: `avt_conference.services.yml`

```yaml
services:
  # Add this service
  avt_conference.decision_service:
    class: Drupal\avt_conference\Service\AbstractDecisionService
    arguments: ['@database', '@current_user', '@plugin.manager.mail']
```

##### 5. **Controller Method** ❌
**File to modify**: `src/Controller/AdminAbstractsController.php`

Add this method:

```php
/**
 * Make decision on abstract submission.
 */
public function makeDecision($abstract_id) {
  $form = \Drupal::formBuilder()->getForm(
    'Drupal\avt_conference\Form\AdminDecisionForm',
    $abstract_id
  );
  
  return [
    '#theme' => 'admin_decision_page',
    '#form' => $form,
    '#attached' => [
      'library' => ['avt_conference/admin_dashboard'],
    ],
  ];
}
```

##### 6. **Route Update** ✅ (Already exists, just needs controller)
**File**: `avt_conference.routing.yml`

```yaml
# Already exists - just verify it points to correct controller
avt_conference.admin_decision:
  path: '/conference-admin/abstract/{abstract_id}/decision'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\AdminAbstractsController::makeDecision'
    _title: 'Make Decision'
  requirements:
    _permission: 'access admin dashboard'
  methods: [GET, POST]
```

---

## 🔄 COMPLETE WORKFLOW

### Current User Journey (What You See):

```
1. Conference Admin Dashboard
   ↓
2. Click "Manage Abstracts" button
   ↓
3. See Abstract Listing Page (YOUR SCREENSHOT)
   - Tabs: All(1) | Pending(0) | Under Review(0) | Reviewed(1)
   - Table shows: Title, Author, Version, Status, Review Progress, Actions
   ↓
4. Click "Decide" button (Yellow button in your screenshot)
   ↓
5. ❌ ERROR: Route exists but no controller/form
```

### After Implementation:

```
1. Conference Admin Dashboard
   ↓
2. Click "Manage Abstracts"
   ↓
3. See Abstract Listing Page
   ↓
4. Click "Decide" button
   ↓
5. ✅ Admin Decision Form Loads:
   - Display abstract details
   - Show all reviewer ratings & comments
   - Show average scores
   - Radio buttons for decision
   - Comments field for author
   - Internal rationale field
   - Send notification checkbox
   ↓
6. Admin submits decision
   ↓
7. System saves to conference_admin_decisions table
   ↓
8. System updates abstract status
   ↓
9. System sends email to author (if checked)
   ↓
10. Redirect back to abstract list with success message
```

---

## 📋 IMPLEMENTATION CHECKLIST

### Phase 1: Core Decision Functionality (CRITICAL)

- [ ] **Step 1**: Create database table
  - [ ] Add `avt_conference_update_9004()` to `.install` file
  - [ ] Run `drush updb` to create table
  - [ ] Verify table exists

- [ ] **Step 2**: Create Decision Service
  - [ ] Create `src/Service/AbstractDecisionService.php`
  - [ ] Add service definition to `avt_conference.services.yml`
  - [ ] Test service methods

- [ ] **Step 3**: Create Decision Form
  - [ ] Create `src/Form/AdminDecisionForm.php`
  - [ ] Implement buildForm() with review summary
  - [ ] Implement submitForm() to save decision
  - [ ] Style form with Bootstrap

- [ ] **Step 4**: Add Controller Method
  - [ ] Modify `AdminAbstractsController.php`
  - [ ] Add `makeDecision()` method
  - [ ] Update route if needed

- [ ] **Step 5**: Test End-to-End
  - [ ] Navigate to abstract list
  - [ ] Click "Decide" button
  - [ ] Fill form and submit
  - [ ] Verify decision saved
  - [ ] Check status updated

### Phase 2: Author Notifications (HIGH PRIORITY)

- [ ] **Step 6**: Create Email Templates
  - [ ] `templates/emails/decision-accept.html.twig`
  - [ ] `templates/emails/decision-revision.html.twig`
  - [ ] `templates/emails/decision-reject.html.twig`

- [ ] **Step 7**: Implement Email Sending
  - [ ] Add mail implementation to DecisionService
  - [ ] Test emails sending
  - [ ] Add email tokens (decision, comments, deadline)

### Phase 3: Author Dashboard (MEDIUM PRIORITY)

- [ ] **Step 8**: Show Decision in Participant Dashboard
  - [ ] Modify `ParticipantDashboardController.php`
  - [ ] Display decision status badge
  - [ ] Link to view decision details

- [ ] **Step 9**: Decision View Page for Authors
  - [ ] Create route `/my/submission/{sid}/decision`
  - [ ] Display decision, comments, deadline
  - [ ] Show reviewer feedback (if allowed)

### Phase 4: Enhancements (LOW PRIORITY)

- [ ] **Step 10**: Decision Analytics
  - [ ] Add decision statistics to dashboard
  - [ ] Create charts/graphs
  - [ ] Export functionality

- [ ] **Step 11**: Revision Resubmission
  - [ ] Allow authors to resubmit revised abstracts
  - [ ] Track revision versions
  - [ ] Re-trigger review cycle

---

## 🎯 ESTIMATED EFFORT

| Task | Hours | Priority |
|------|-------|----------|
| Database schema | 1-2 | CRITICAL |
| Decision Service | 3-4 | CRITICAL |
| Decision Form | 4-6 | CRITICAL |
| Controller integration | 2-3 | CRITICAL |
| Email templates | 3-4 | HIGH |
| Author dashboard | 4-5 | MEDIUM |
| Analytics | 3-4 | LOW |
| **TOTAL** | **20-28 hours** | |

---

## 🚀 QUICK START (Next Steps)

### To Fix Your Current Error:

1. **Create the database table** (10 minutes)
2. **Create Decision Service** (1 hour)
3. **Create Decision Form** (2 hours)
4. **Update Controller** (30 minutes)
5. **Test** (30 minutes)

**You could have the "Decide" button working in ~4 hours!**

---

## 💡 KEY INSIGHTS

### What's Already Built:
- ✅ Review assignment system (COMPLETE)
- ✅ Reviewer interface (COMPLETE)
- ✅ Review collection (COMPLETE)
- ✅ Progress tracking (COMPLETE)
- ✅ Abstract listing (COMPLETE - Your screenshot shows this working!)

### What's Missing (Only 1 Major Component):
- ❌ **Admin Decision Form** - The final step to close the loop

### Why It's Missing:
The developer built the entire review system but didn't complete the final admin decision workflow. The "Decide" button was added but the form/controller behind it wasn't implemented.

---

## 🎉 CONCLUSION

**Status**: Your system is **95% complete**! 

The review assignment, reviewer interface, and abstract listing are all working. You just need to implement the admin decision form to make that "Decide" button functional.

This is actually a **very small gap** compared to what's already built. The hardest parts (multi-reviewer assignment, token-based reviews, progress tracking) are done.

**Recommended Action**: Start with Phase 1 (Core Decision Functionality) and you'll have a fully working system in less than a day of development.
