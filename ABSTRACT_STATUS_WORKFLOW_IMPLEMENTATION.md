# Conference Abstract Review System - Complete Implementation Plan
## Status-Based Workflow with Revision Tracking

---

## 📊 WORKFLOW OVERVIEW

```
┌─────────────────────────────────────────────────────────────┐
│                    ABSTRACT WORKFLOW                         │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  1. SUBMISSION                                               │
│     Participant submits → Status: PENDING                   │
│                                                              │
│  2. ASSIGNMENT                                               │
│     Admin assigns reviewers → Status: UNDER REVIEW          │
│                                                              │
│  3. REVIEW                                                   │
│     Reviewers submit feedback → Status: REVIEWED            │
│                                                              │
│  4. ADMIN DECISION                                           │
│     Admin sees all reviews → Makes decision:                │
│     • ACCEPTED                                               │
│     • REJECTED                                               │
│     • REVISION REQUIRED                                      │
│     • MAJOR REVISION REQUIRED                                │
│                                                              │
│  5. REVISION (if required)                                   │
│     Author edits → New version created → Back to step 2     │
│                                                              │
│  6. FINAL                                                    │
│     ACCEPTED → Presentation scheduled                        │
│     REJECTED → Process ends                                  │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## 🗄️ DATABASE SCHEMA

### Table 1: `conference_abstract_submissions`
**Purpose**: Track all abstract versions and their lifecycle

```sql
CREATE TABLE conference_abstract_submissions (
  id INT PRIMARY KEY AUTO_INCREMENT,
  webform_submission_id INT NOT NULL,        -- Original webform submission
  conference_id INT NOT NULL,
  author_uid INT NOT NULL,
  
  -- Version tracking
  version_number INT NOT NULL DEFAULT 1,
  is_latest_version TINYINT DEFAULT 1,
  parent_version_id INT NULL,                -- Links to previous version
  
  -- Status tracking
  status VARCHAR(50) NOT NULL,               -- pending, under_review, reviewed, 
                                             -- accepted, rejected, revision_required,
                                             -- major_revision_required, withdrawn
  previous_status VARCHAR(50),
  status_changed_at TIMESTAMP,
  status_changed_by INT,
  
  -- Content snapshot (for version comparison)
  abstract_title VARCHAR(500),
  abstract_text TEXT,
  keywords TEXT,
  authors TEXT,
  
  -- Review tracking
  total_reviewers_assigned INT DEFAULT 0,
  reviews_completed INT DEFAULT 0,
  average_rating DECIMAL(3,2),
  
  -- Admin decision
  admin_decision VARCHAR(50),                -- accept, reject, minor_revision, major_revision
  admin_decision_uid INT,
  admin_decision_at TIMESTAMP,
  admin_comments TEXT,
  revision_instructions TEXT,                -- What needs to be changed
  
  -- Metadata
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  -- Indexes
  INDEX idx_webform (webform_submission_id),
  INDEX idx_conference (conference_id),
  INDEX idx_author (author_uid),
  INDEX idx_status (status),
  INDEX idx_version (version_number),
  INDEX idx_latest (is_latest_version),
  
  FOREIGN KEY (parent_version_id) REFERENCES conference_abstract_submissions(id)
);
```

### Table 2: `conference_abstract_reviews` (EXISTING - Enhance)
**Already exists - Add these columns:**

```sql
ALTER TABLE conference_abstract_reviews ADD COLUMN:
  abstract_version_id INT,                   -- Links to specific version
  is_final_review TINYINT DEFAULT 0,        -- Last review for this version
  review_round INT DEFAULT 1,                -- 1st review, 2nd review after revision
  
  ADD INDEX idx_version (abstract_version_id),
  ADD FOREIGN KEY (abstract_version_id) REFERENCES conference_abstract_submissions(id);
```

### Table 3: `conference_abstract_status_history`
**Purpose**: Audit trail of all status changes

```sql
CREATE TABLE conference_abstract_status_history (
  id INT PRIMARY KEY AUTO_INCREMENT,
  abstract_version_id INT NOT NULL,
  submission_id INT NOT NULL,
  
  old_status VARCHAR(50),
  new_status VARCHAR(50) NOT NULL,
  
  changed_by_uid INT NOT NULL,
  changed_by_role VARCHAR(50),               -- admin, reviewer, author
  change_reason TEXT,
  
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  INDEX idx_abstract (abstract_version_id),
  INDEX idx_submission (submission_id),
  INDEX idx_status (new_status),
  
  FOREIGN KEY (abstract_version_id) REFERENCES conference_abstract_submissions(id)
);
```

### Table 4: `conference_admin_decisions` (NEW)
**Purpose**: Store detailed admin decisions

```sql
CREATE TABLE conference_admin_decisions (
  id INT PRIMARY KEY AUTO_INCREMENT,
  abstract_version_id INT NOT NULL,
  submission_id INT NOT NULL,
  conference_id INT NOT NULL,
  
  decision VARCHAR(50) NOT NULL,             -- accept, reject, minor_revision, major_revision
  decision_comments TEXT,
  revision_instructions TEXT,                -- Specific changes needed
  revision_deadline DATE,
  
  -- Review summary
  total_reviews INT,
  average_rating DECIMAL(3,2),
  accept_recommendations INT,
  reject_recommendations INT,
  revision_recommendations INT,
  
  -- Metadata
  decided_by_uid INT NOT NULL,
  decided_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  notify_author TINYINT DEFAULT 1,
  notification_sent_at TIMESTAMP,
  
  INDEX idx_abstract (abstract_version_id),
  INDEX idx_decision (decision),
  INDEX idx_conference (conference_id),
  
  FOREIGN KEY (abstract_version_id) REFERENCES conference_abstract_submissions(id)
);
```

---

## 🎯 STATUS DEFINITIONS

### Status Flow Map
```
PENDING 
  ↓ (admin assigns reviewers)
UNDER_REVIEW
  ↓ (all reviews submitted)
REVIEWED
  ↓ (admin makes decision)
  ├→ ACCEPTED → [FINAL]
  ├→ REJECTED → [FINAL]
  ├→ REVISION_REQUIRED → (author edits) → PENDING (new version)
  └→ MAJOR_REVISION_REQUIRED → (author edits) → PENDING (new version)
```

### Status Details

| Status | Who Sees | Actions Available | Color |
|--------|----------|-------------------|-------|
| **PENDING** | Admin, Author | Admin: Assign reviewers<br>Author: View only | 🟡 Yellow |
| **UNDER_REVIEW** | Admin, Author, Reviewers | Admin: View progress<br>Reviewers: Submit review<br>Author: View only | 🔵 Blue |
| **REVIEWED** | Admin, Author | Admin: Make decision<br>Author: View reviews (if allowed) | 🟣 Purple |
| **ACCEPTED** | All | Admin: Schedule presentation<br>Author: View decision | 🟢 Green |
| **REJECTED** | Admin, Author | Author: View reasons | 🔴 Red |
| **REVISION_REQUIRED** | Admin, Author | Author: Edit & resubmit | 🟠 Orange |
| **MAJOR_REVISION_REQUIRED** | Admin, Author | Author: Major edits & resubmit | 🟠 Orange |
| **WITHDRAWN** | Admin, Author | None | ⚫ Gray |

---

## 🔧 IMPLEMENTATION PLAN

### Phase 1: Database Setup (2-3 hours)

**File**: `avt_conference.install`

```php
/**
 * Create abstract submission tracking tables.
 */
function avt_conference_update_9004() {
  $schema = Database::getConnection()->schema();
  
  // Create conference_abstract_submissions table
  if (!$schema->tableExists('conference_abstract_submissions')) {
    $table = [
      'description' => 'Tracks abstract submissions and versions',
      'fields' => [
        'id' => [
          'type' => 'serial',
          'not null' => TRUE,
        ],
        'webform_submission_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'conference_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'author_uid' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'version_number' => [
          'type' => 'int',
          'not null' => TRUE,
          'default' => 1,
        ],
        'is_latest_version' => [
          'type' => 'int',
          'size' => 'tiny',
          'default' => 1,
        ],
        'parent_version_id' => [
          'type' => 'int',
          'default' => NULL,
        ],
        'status' => [
          'type' => 'varchar',
          'length' => 50,
          'not null' => TRUE,
          'default' => 'pending',
        ],
        'previous_status' => [
          'type' => 'varchar',
          'length' => 50,
        ],
        'status_changed_at' => [
          'type' => 'int',
        ],
        'status_changed_by' => [
          'type' => 'int',
        ],
        'abstract_title' => [
          'type' => 'varchar',
          'length' => 500,
        ],
        'abstract_text' => [
          'type' => 'text',
        ],
        'keywords' => [
          'type' => 'text',
        ],
        'authors' => [
          'type' => 'text',
        ],
        'total_reviewers_assigned' => [
          'type' => 'int',
          'default' => 0,
        ],
        'reviews_completed' => [
          'type' => 'int',
          'default' => 0,
        ],
        'average_rating' => [
          'type' => 'numeric',
          'precision' => 3,
          'scale' => 2,
        ],
        'admin_decision' => [
          'type' => 'varchar',
          'length' => 50,
        ],
        'admin_decision_uid' => [
          'type' => 'int',
        ],
        'admin_decision_at' => [
          'type' => 'int',
        ],
        'admin_comments' => [
          'type' => 'text',
        ],
        'revision_instructions' => [
          'type' => 'text',
        ],
        'submitted_at' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'updated_at' => [
          'type' => 'int',
        ],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'idx_webform' => ['webform_submission_id'],
        'idx_conference' => ['conference_id'],
        'idx_author' => ['author_uid'],
        'idx_status' => ['status'],
        'idx_version' => ['version_number'],
        'idx_latest' => ['is_latest_version'],
      ],
    ];
    $schema->createTable('conference_abstract_submissions', $table);
  }
  
  // Create status history table
  if (!$schema->tableExists('conference_abstract_status_history')) {
    $table = [
      'description' => 'Audit trail for status changes',
      'fields' => [
        'id' => [
          'type' => 'serial',
          'not null' => TRUE,
        ],
        'abstract_version_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'submission_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'old_status' => [
          'type' => 'varchar',
          'length' => 50,
        ],
        'new_status' => [
          'type' => 'varchar',
          'length' => 50,
          'not null' => TRUE,
        ],
        'changed_by_uid' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'changed_by_role' => [
          'type' => 'varchar',
          'length' => 50,
        ],
        'change_reason' => [
          'type' => 'text',
        ],
        'changed_at' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'idx_abstract' => ['abstract_version_id'],
        'idx_submission' => ['submission_id'],
        'idx_status' => ['new_status'],
      ],
    ];
    $schema->createTable('conference_abstract_status_history', $table);
  }
  
  // Create admin decisions table
  if (!$schema->tableExists('conference_admin_decisions')) {
    $table = [
      'description' => 'Admin decisions on abstracts',
      'fields' => [
        'id' => [
          'type' => 'serial',
          'not null' => TRUE,
        ],
        'abstract_version_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'submission_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'conference_id' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'decision' => [
          'type' => 'varchar',
          'length' => 50,
          'not null' => TRUE,
        ],
        'decision_comments' => [
          'type' => 'text',
        ],
        'revision_instructions' => [
          'type' => 'text',
        ],
        'revision_deadline' => [
          'type' => 'int',
        ],
        'total_reviews' => [
          'type' => 'int',
        ],
        'average_rating' => [
          'type' => 'numeric',
          'precision' => 3,
          'scale' => 2,
        ],
        'accept_recommendations' => [
          'type' => 'int',
        ],
        'reject_recommendations' => [
          'type' => 'int',
        ],
        'revision_recommendations' => [
          'type' => 'int',
        ],
        'decided_by_uid' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'decided_at' => [
          'type' => 'int',
          'not null' => TRUE,
        ],
        'notify_author' => [
          'type' => 'int',
          'size' => 'tiny',
          'default' => 1,
        ],
        'notification_sent_at' => [
          'type' => 'int',
        ],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'idx_abstract' => ['abstract_version_id'],
        'idx_decision' => ['decision'],
        'idx_conference' => ['conference_id'],
      ],
    ];
    $schema->createTable('conference_admin_decisions', $table);
  }
  
  return t('Abstract submission tracking tables created successfully.');
}

/**
 * Enhance conference_abstract_reviews table.
 */
function avt_conference_update_9005() {
  $schema = Database::getConnection()->schema();
  
  if ($schema->tableExists('conference_abstract_reviews')) {
    // Add new columns
    if (!$schema->fieldExists('conference_abstract_reviews', 'abstract_version_id')) {
      $schema->addField('conference_abstract_reviews', 'abstract_version_id', [
        'type' => 'int',
        'description' => 'Links to specific version',
      ]);
      $schema->addIndex('conference_abstract_reviews', 'idx_version', ['abstract_version_id']);
    }
    
    if (!$schema->fieldExists('conference_abstract_reviews', 'is_final_review')) {
      $schema->addField('conference_abstract_reviews', 'is_final_review', [
        'type' => 'int',
        'size' => 'tiny',
        'default' => 0,
        'description' => 'Mark as final review for version',
      ]);
    }
    
    if (!$schema->fieldExists('conference_abstract_reviews', 'review_round')) {
      $schema->addField('conference_abstract_reviews', 'review_round', [
        'type' => 'int',
        'default' => 1,
        'description' => 'Review round number',
      ]);
    }
  }
  
  return t('Enhanced conference_abstract_reviews table with version tracking.');
}
```

---

### Phase 2: Service Layer (6-8 hours)

**File**: `src/Service/AbstractStatusService.php`

```php
<?php

namespace Drupal\avt_conference\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Service for managing abstract submission status and versions.
 */
class AbstractStatusService {

  protected $database;
  protected $currentUser;
  protected $entityTypeManager;

  public function __construct(Connection $database, AccountProxyInterface $current_user, EntityTypeManagerInterface $entity_type_manager) {
    $this->database = $database;
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Create initial abstract submission record.
   */
  public function createSubmission($webform_submission_id, $conference_id, $author_uid, $data) {
    $submission_id = $this->database->insert('conference_abstract_submissions')
      ->fields([
        'webform_submission_id' => $webform_submission_id,
        'conference_id' => $conference_id,
        'author_uid' => $author_uid,
        'version_number' => 1,
        'is_latest_version' => 1,
        'status' => 'pending',
        'abstract_title' => $data['abstract_title'] ?? $data['title'] ?? '',
        'abstract_text' => $data['abstract_text'] ?? $data['abstract'] ?? '',
        'keywords' => $data['keywords'] ?? '',
        'authors' => $data['authors'] ?? '',
        'submitted_at' => time(),
        'updated_at' => time(),
      ])
      ->execute();
    
    // Log status history
    $this->logStatusChange($submission_id, $webform_submission_id, NULL, 'pending', 'Initial submission');
    
    return $submission_id;
  }

  /**
   * Change status of abstract.
   */
  public function changeStatus($abstract_id, $new_status, $reason = NULL) {
    // Get current status
    $current = $this->getSubmission($abstract_id);
    if (!$current) {
      throw new \Exception('Abstract submission not found');
    }
    
    // Update status
    $this->database->update('conference_abstract_submissions')
      ->fields([
        'previous_status' => $current->status,
        'status' => $new_status,
        'status_changed_at' => time(),
        'status_changed_by' => $this->currentUser->id(),
        'updated_at' => time(),
      ])
      ->condition('id', $abstract_id)
      ->execute();
    
    // Log change
    $this->logStatusChange(
      $abstract_id,
      $current->webform_submission_id,
      $current->status,
      $new_status,
      $reason
    );
    
    return TRUE;
  }

  /**
   * Create new version (revision).
   */
  public function createRevision($original_abstract_id, $new_webform_submission_id, $data) {
    // Get original
    $original = $this->getSubmission($original_abstract_id);
    if (!$original) {
      throw new \Exception('Original abstract not found');
    }
    
    // Mark original as not latest
    $this->database->update('conference_abstract_submissions')
      ->fields(['is_latest_version' => 0])
      ->condition('webform_submission_id', $original->webform_submission_id)
      ->execute();
    
    // Create new version
    $new_version_number = $original->version_number + 1;
    
    $new_id = $this->database->insert('conference_abstract_submissions')
      ->fields([
        'webform_submission_id' => $new_webform_submission_id,
        'conference_id' => $original->conference_id,
        'author_uid' => $original->author_uid,
        'version_number' => $new_version_number,
        'is_latest_version' => 1,
        'parent_version_id' => $original_abstract_id,
        'status' => 'pending', // Reset to pending
        'abstract_title' => $data['abstract_title'] ?? $data['title'] ?? '',
        'abstract_text' => $data['abstract_text'] ?? $data['abstract'] ?? '',
        'keywords' => $data['keywords'] ?? '',
        'authors' => $data['authors'] ?? '',
        'submitted_at' => time(),
        'updated_at' => time(),
      ])
      ->execute();
    
    // Log status
    $this->logStatusChange(
      $new_id,
      $new_webform_submission_id,
      NULL,
      'pending',
      "Revision v{$new_version_number} submitted"
    );
    
    return $new_id;
  }

  /**
   * Update review progress.
   */
  public function updateReviewProgress($abstract_id) {
    $reviews = $this->database->select('conference_abstract_reviews', 'r')
      ->fields('r')
      ->condition('abstract_version_id', $abstract_id)
      ->execute()
      ->fetchAll();
    
    $total = count($reviews);
    $completed = 0;
    $total_rating = 0;
    
    foreach ($reviews as $review) {
      if ($review->status == 'completed') {
        $completed++;
        $total_rating += $review->overall_rating ?? 0;
      }
    }
    
    $avg_rating = $completed > 0 ? $total_rating / $completed : NULL;
    
    $this->database->update('conference_abstract_submissions')
      ->fields([
        'reviews_completed' => $completed,
        'average_rating' => $avg_rating,
        'updated_at' => time(),
      ])
      ->condition('id', $abstract_id)
      ->execute();
    
    // If all reviews complete, change status
    if ($completed > 0 && $completed == $total) {
      $this->changeStatus($abstract_id, 'reviewed', 'All reviews completed');
    }
  }

  /**
   * Log status change to history.
   */
  protected function logStatusChange($abstract_id, $submission_id, $old_status, $new_status, $reason) {
    $this->database->insert('conference_abstract_status_history')
      ->fields([
        'abstract_version_id' => $abstract_id,
        'submission_id' => $submission_id,
        'old_status' => $old_status,
        'new_status' => $new_status,
        'changed_by_uid' => $this->currentUser->id(),
        'changed_by_role' => $this->getUserRole(),
        'change_reason' => $reason,
        'changed_at' => time(),
      ])
      ->execute();
  }

  /**
   * Get submission by ID.
   */
  public function getSubmission($abstract_id) {
    return $this->database->select('conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('id', $abstract_id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get latest version by webform submission ID.
   */
  public function getLatestByWebformSubmission($webform_submission_id) {
    return $this->database->select('conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('webform_submission_id', $webform_submission_id)
      ->condition('is_latest_version', 1)
      ->execute()
      ->fetchObject();
  }

  /**
   * Get all versions of an abstract.
   */
  public function getAllVersions($webform_submission_id) {
    // Get the first version
    $first = $this->database->select('conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('webform_submission_id', $webform_submission_id)
      ->execute()
      ->fetchObject();
    
    if (!$first) {
      return [];
    }
    
    // Get all versions in the chain
    $versions = [$first];
    $current_id = $first->id;
    
    while (TRUE) {
      $next = $this->database->select('conference_abstract_submissions', 'a')
        ->fields('a')
        ->condition('parent_version_id', $current_id)
        ->execute()
        ->fetchObject();
      
      if (!$next) {
        break;
      }
      
      $versions[] = $next;
      $current_id = $next->id;
    }
    
    return $versions;
  }

  /**
   * Get status history.
   */
  public function getStatusHistory($abstract_id) {
    return $this->database->select('conference_abstract_status_history', 'h')
      ->fields('h')
      ->condition('abstract_version_id', $abstract_id)
      ->orderBy('changed_at', 'DESC')
      ->execute()
      ->fetchAll();
  }

  /**
   * Get submissions by conference and status.
   */
  public function getSubmissionsByConference($conference_id, $status = NULL) {
    $query = $this->database->select('conference_abstract_submissions', 'a')
      ->fields('a')
      ->condition('conference_id', $conference_id)
      ->condition('is_latest_version', 1);
    
    if ($status) {
      $query->condition('status', $status);
    }
    
    return $query->execute()->fetchAll();
  }

  /**
   * Check if user can edit (revision required).
   */
  public function canAuthorEdit($abstract_id, $uid) {
    $submission = $this->getSubmission($abstract_id);
    
    if (!$submission || $submission->author_uid != $uid) {
      return FALSE;
    }
    
    return in_array($submission->status, [
      'revision_required',
      'major_revision_required'
    ]);
  }

  /**
   * Get user role for logging.
   */
  protected function getUserRole() {
    $roles = $this->currentUser->getRoles();
    if (in_array('administrator', $roles)) return 'admin';
    if (in_array('conference_admin', $roles)) return 'admin';
    if (in_array('reviewer', $roles)) return 'reviewer';
    return 'author';
  }
}
```

Register service in `avt_conference.services.yml`:
```yaml
  avt_conference.abstract_status:
    class: Drupal\avt_conference\Service\AbstractStatusService
    arguments: ['@database', '@current_user', '@entity_type.manager']
```

---

## ✅ IMPLEMENTATION SUMMARY

This plan creates a **complete status-based workflow** with:

1. ✅ **Automatic status progression**
2. ✅ **Version tracking** (keep all revisions)
3. ✅ **Full audit trail** (who changed what when)
4. ✅ **Admin decision workflow**
5. ✅ **Author revision capability**
6. ✅ **Timeline visualization**

**Estimated Time**: 25-30 hours total
- Phase 1 (Database): 3 hours
- Phase 2 (Services): 8 hours
- Phase 3 (Forms): 6 hours
- Phase 4 (Controllers): 6 hours
- Phase 5 (UI/UX): 6 hours

Should I proceed with creating Phase 3 (Forms), Phase 4 (Controllers), and Phase 5 (UI) implementation files?
