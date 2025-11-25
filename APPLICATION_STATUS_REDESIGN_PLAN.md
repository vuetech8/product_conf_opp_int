# Application Status Management - Redesign Plan

## Problem Statement

Currently, `application_status` field is being used for TWO different purposes:
1. **Review/Approval Workflow**: approved, rejected, on_hold (Dean decision)
2. **Post-Approval Lifecycle**: joined, completed, discontinued (Student progression)

This causes **data loss** - when you change status to "joined", the original "approved" decision is overwritten.

---

## Solution: Separate Fields for Separate Concerns

### New Field Structure

| Field Name | Purpose | When Used | Possible Values |
|------------|---------|-----------|-----------------|
| **`faculty_review_status`** | Faculty recommendation | Faculty reviews application | pending, recommended, not_recommended, under_review |
| **`application_status`** | Admin/Dean decision | Dean/SA approves/rejects | pending, submitted, approved, rejected, on_hold, withdrawn |
| **`internship_lifecycle_status`** ⭐ NEW | Student progression after approval | After offer accepted | not_applicable, offer_sent, offer_accepted, offer_rejected, joined, in_progress, completed, discontinued |
| **`dean_review_status`** | Final dean approval | Optional final dean sign-off | pending, dean_approved, dean_rejected, dean_on_hold |

---

## Workflow Logic

```
Application Submitted
    ↓
Faculty Reviews → faculty_review_status = "recommended" or "not_recommended"
    ↓
Dean/SA Reviews → application_status = "approved" or "rejected"
    ↓ (if approved)
Offer Letter Generated & Sent → internship_lifecycle_status = "offer_sent"
    ↓
Student Responds → internship_lifecycle_status = "offer_accepted" or "offer_rejected"
    ↓ (if accepted)
Student Joins → internship_lifecycle_status = "joined"
    ↓
Internship In Progress → internship_lifecycle_status = "in_progress"
    ↓
Completion → internship_lifecycle_status = "completed" or "discontinued"
```

---

## Implementation Steps

### Step 1: Add New Webform Field

Add `internship_lifecycle_status` to Year-Round Internship webform:

**Field Configuration:**
- Type: Select dropdown
- Machine name: `internship_lifecycle_status`
- Section: `admin_processing_section` (or new `lifecycle_tracking_section`)
- Access: Restricted to Dean/Admin roles only
- Default value: `not_applicable`

**Options:**
```yaml
not_applicable: 'N/A - Not Yet Approved'
offer_sent: '📧 Offer Letter Sent'
offer_accepted: '✅ Offer Accepted by Student'
offer_rejected: '❌ Offer Rejected by Student'
joined: '🎓 Joined Program'
in_progress: '⏳ Internship In Progress'
completed: '✔️ Completed Successfully'
discontinued: '⚠️ Discontinued/Withdrawn'
```

**Conditional Logic:**
- Show only when `application_status` = "approved"
- Required when `application_status` = "approved"

---

### Step 2: Update `application_status` Field

**Simplified Options** (Dean decision only):
```yaml
pending: '⏳ Pending Review'
submitted: '📝 Submitted'
under_review: '👀 Under Review'
approved: '✅ Approved'
rejected: '❌ Rejected'
on_hold: '⏸️ On Hold'
withdrawn: '🚫 Withdrawn'
```

**Remove** these options (moved to lifecycle):
- ~~joined~~
- ~~completed~~
- ~~discontinued~~

---

### Step 3: Database Migration

**Option A: No Database Changes Needed** (Recommended)
- Webform stores data in `webform_submission_data` table
- New field automatically stored when form updated
- No migration hook needed
- Existing submissions will have `internship_lifecycle_status` = NULL (treated as "not_applicable")

**Option B: Add Tracking Table** (If you want history)
```sql
CREATE TABLE avt_internship_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,
  field_name VARCHAR(128) NOT NULL,
  old_value VARCHAR(255),
  new_value VARCHAR(255),
  changed_by INT NOT NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  reason TEXT,
  INDEX idx_submission (submission_id),
  INDEX idx_field (field_name)
);
```

---

### Step 4: Update Controllers and Display Logic

#### DeanDashboardController Changes

**Applications List View:**
```php
// Show both statuses
$application_status = $data['application_status'] ?? 'pending'; // Dean decision
$lifecycle_status = $data['internship_lifecycle_status'] ?? 'not_applicable'; // Student progress

// Display logic
if ($application_status === 'approved') {
  // Show lifecycle status
  echo '<span class="badge approved">✅ Approved</span>';
  if ($lifecycle_status !== 'not_applicable') {
    echo '<span class="badge lifecycle">' . $lifecycle_status_label . '</span>';
  }
} else {
  // Just show application status
  echo '<span class="badge">' . $application_status_label . '</span>';
}
```

**Offer Manager View:**
```php
// Update offer status display to include lifecycle
if ($offer_status['status'] === 'accepted') {
  // Auto-update lifecycle to 'offer_accepted'
  // Show option to mark as 'joined'
}
```

**Review Form:**
```php
// When application_status changes to 'approved'
// Initialize internship_lifecycle_status to 'not_applicable'
// Show new section for lifecycle management after approval
```

---

### Step 5: Update Templates

#### `offer-manager.html.twig`

Add lifecycle status section:
```twig
<div class="card lifecycle-status">
  <h2>🎓 Internship Lifecycle Status</h2>
  {% if data.application_status == 'approved' %}
    <div class="status-badge status-{{ data.internship_lifecycle_status }}">
      {{ lifecycle_status_label }}
    </div>
    
    {% if data.internship_lifecycle_status == 'offer_accepted' %}
      <div class="action-buttons">
        <form action="/dean/update-lifecycle/{{ submission.id() }}" method="post">
          <input type="hidden" name="status" value="joined">
          <button type="submit" class="btn btn-success">
            Mark as Joined
          </button>
        </form>
      </div>
    {% endif %}
  {% else %}
    <p class="muted">Lifecycle tracking available after approval</p>
  {% endif %}
</div>
```

#### Dashboard Statistics

Update stats to show:
- Applications by review status (approved, rejected, pending)
- Approved applications by lifecycle status (joined, in_progress, completed)

---

### Step 6: Automatic Status Updates

**Hook into Offer Acceptance:**

In `OfferManagementService::recordOfferResponse()`:
```php
// When offer is accepted
if ($response_type === 'accept') {
  $submission_data = $submission->getData();
  $submission_data['internship_lifecycle_status'] = 'offer_accepted';
  $submission->setData($submission_data);
  $submission->save();
}

// When offer is rejected
if ($response_type === 'reject') {
  $submission_data = $submission->getData();
  $submission_data['internship_lifecycle_status'] = 'offer_rejected';
  $submission->setData($submission_data);
  $submission->save();
}
```

**Hook into Offer Sending:**

In `OfferManagementService::sendOfferLetterEmail()`:
```php
// When offer is first sent
$submission_data = $submission->getData();
if ($submission_data['application_status'] === 'approved') {
  $submission_data['internship_lifecycle_status'] = 'offer_sent';
  $submission->setData($submission_data);
  $submission->save();
}
```

---

### Step 7: UI Components

**New Status Badge Component:**
```css
.status-badges {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.badge-application {
  /* Dean decision badge */
  background: #0066cc;
  padding: 5px 12px;
  border-radius: 20px;
  color: white;
}

.badge-lifecycle {
  /* Student progress badge */
  background: #28a745;
  padding: 5px 12px;
  border-radius: 20px;
  color: white;
}

.badge-lifecycle.offer-sent { background: #17a2b8; }
.badge-lifecycle.offer-accepted { background: #28a745; }
.badge-lifecycle.offer-rejected { background: #dc3545; }
.badge-lifecycle.joined { background: #007bff; }
.badge-lifecycle.completed { background: #6c757d; }
```

**Display Pattern:**
```html
<!-- For approved applications with lifecycle -->
<div class="status-badges">
  <span class="badge badge-application approved">✅ Approved</span>
  <span class="badge badge-lifecycle joined">🎓 Joined</span>
</div>

<!-- For rejected applications -->
<div class="status-badges">
  <span class="badge badge-application rejected">❌ Rejected</span>
</div>

<!-- For pending applications -->
<div class="status-badges">
  <span class="badge badge-application pending">⏳ Pending Review</span>
</div>
```

---

## Alternative: Status History Tracking (Option 2)

If you want to keep single field but track history:

### Add Hidden Field
```yaml
application_status_history:
  '#type': 'hidden'
  '#default_value': ''
```

### Store JSON History
```json
[
  {"status": "submitted", "date": "2025-11-20", "by": "system"},
  {"status": "approved", "date": "2025-11-22", "by": "dean@iist.ac.in", "reason": "Qualified candidate"},
  {"status": "joined", "date": "2025-11-24", "by": "dean@iist.ac.in", "reason": "Student confirmed joining"}
]
```

### Update on Every Status Change
```php
function updateApplicationStatus($submission, $new_status, $reason = '') {
  $data = $submission->getData();
  $old_status = $data['application_status'] ?? 'pending';
  
  // Parse history
  $history = json_decode($data['application_status_history'] ?? '[]', TRUE);
  
  // Add new entry
  $history[] = [
    'status' => $new_status,
    'previous_status' => $old_status,
    'date' => date('Y-m-d H:i:s'),
    'by' => \Drupal::currentUser()->getEmail(),
    'reason' => $reason,
  ];
  
  // Save
  $data['application_status'] = $new_status;
  $data['application_status_history'] = json_encode($history);
  $submission->setData($data);
  $submission->save();
}
```

**Drawbacks:**
- Can't filter by "show me all applications currently approved but not yet joined"
- Complex queries needed
- Harder to report on
- Mixed concerns in single field

---

## Recommendation

**Use Option 1: Separate `internship_lifecycle_status` Field**

### Why?
1. ✅ **Clear separation** - Review decision vs. student progression
2. ✅ **Easy filtering** - "Show approved applications where student joined"
3. ✅ **Better reporting** - Track conversion rates (approved → offer sent → joined)
4. ✅ **Preserved history** - Never lose the dean's decision
5. ✅ **Simple queries** - No JSON parsing needed
6. ✅ **Scalable** - Easy to add new lifecycle stages

### Implementation Order
1. Add new field to webform (5 minutes)
2. Update `application_status` options (2 minutes)
3. Update DeanDashboardController display (15 minutes)
4. Update offer manager template (10 minutes)
5. Add automatic updates in OfferManagementService (10 minutes)
6. Test workflow end-to-end (20 minutes)

**Total Time: ~1 hour**

---

## Migration Strategy for Existing Data

### For Applications Already Marked "joined", "completed", etc.

Run this update script once:

```php
// drush scr migrate-status.php

$storage = \Drupal::entityTypeManager()->getStorage('webform_submission');
$query = $storage->getQuery()
  ->condition('webform_id', 'application_for_year_round')
  ->accessCheck(FALSE);
$sids = $query->execute();

$submissions = $storage->loadMultiple($sids);

foreach ($submissions as $submission) {
  $data = $submission->getData();
  $app_status = $data['application_status'] ?? 'pending';
  
  // Migrate lifecycle statuses
  if (in_array($app_status, ['joined', 'completed', 'discontinued'])) {
    // Move to new field
    $data['internship_lifecycle_status'] = $app_status;
    
    // Reset application_status to 'approved'
    $data['application_status'] = 'approved';
    
    $submission->setData($data);
    $submission->save();
    
    echo "Migrated submission {$submission->id()}: {$app_status} → lifecycle\n";
  }
}
```

---

## Questions to Consider

1. **Do you need approval for status changes?**
   - e.g., Should marking as "joined" require confirmation?
   
2. **Do you want email notifications on status changes?**
   - Send email when student joins, completes, etc.

3. **Do you want students to see their lifecycle status?**
   - Add to student portal/dashboard

4. **Do you need date tracking?**
   - `joined_date`, `completion_date` fields?

5. **Do you want bulk status updates?**
   - "Mark all offer_accepted as joined" action

---

## Next Steps

Would you like me to:
1. ✅ Implement the separate `internship_lifecycle_status` field solution
2. Create the migration script for existing data
3. Update all controllers and templates
4. Add status change notifications
5. Create a status management dashboard

Let me know and I'll implement the complete solution!
