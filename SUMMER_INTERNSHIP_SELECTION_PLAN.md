# Summer Internship Selection System - Implementation Plan

## Overview

This document outlines the implementation plan for a **preference-based selection system** specifically for Summer Internship applications, where faculty can rank accepted candidates (1st, 2nd, 3rd preference) and Dean SA manages offers based on these rankings with automatic waitlist promotion.

---

## Current vs New System Comparison

### Current System (All Internship Types)
- Faculty reviews application → marks as **Accept/Reject**
- Dean SA reviews accepted applications → sends offer letters
- Simple binary decision (accepted or not)
- No ranking or preference system
- No automatic waitlist management

### New System (Summer Internship Only)
- Faculty reviews application → marks as **Accept/Reject** + **Priority Ranking (1-10)**
- Selected candidates displayed on public webpage by ranking
- Dean SA sees ranked list → sends offers to top N candidates (e.g., top 5-6)
- Remaining accepted candidates automatically become **Waitlist**
- If anyone rejects → next waitlisted candidate automatically promoted
- All tracked with `internship_type = 'summer_internship'` hidden field

---

## System Architecture

### Field Detection Logic
```
IF webform submission has:
  - internship_type field = 'summer_internship'
THEN:
  - Use preference-based selection workflow
  - Show ranking field in faculty review
  - Enable waitlist management in Dean SA dashboard
ELSE:
  - Use standard accept/reject workflow (existing system)
```

---

## Implementation Tasks

### ✅ Phase 1: Database Schema Updates

#### Task 1.1: Add Selection Priority Field to Webform
**File:** Webform configuration (via UI or YAML)
**Changes:**
- Add new field in `faculty_review_section`:
  - `selection_priority` (Number field, range 1-10)
  - Only visible when `faculty_review_status = 'accept'`
  - Required when accepting summer internship applications
  - Description: "Rank this candidate (1 = highest priority, 10 = lowest)"

**Webform YAML Addition:**
```yaml
faculty_review_section:
  selection_priority:
    '#type': number
    '#title': 'Selection Priority'
    '#description': 'Rank this candidate (1 = first preference, 2 = second, etc.)'
    '#min': 1
    '#max': 10
    '#step': 1
    '#default_value': ''
    '#states':
      visible:
        ':input[name="faculty_review_status"]':
          value: 'accept'
      required:
        ':input[name="faculty_review_status"]':
          value: 'accept'
    '#access_create_roles':
      - administrator
      - dean_sa
      - faculty
    '#access_update_roles':
      - administrator
      - dean_sa
      - faculty
```

#### Task 1.2: Add Waitlist Status Field
**Changes:**
- Add `waitlist_status` field (options: none, waitlisted, promoted, expired)
- Add `waitlist_position` field (number)
- Add `offer_batch` field (which batch of offers: 1, 2, 3, etc.)

---

### ✅ Phase 2: Faculty Review Enhancement

#### Task 2.1: Update FacultyReviewForm.php
**File:** `src/Form/FacultyReviewForm.php`
**Changes:**
1. Detect if current webform is summer internship type
2. If yes, show `selection_priority` field
3. Add validation: priority required when status = 'accept'
4. Add JavaScript for conditional visibility

**Key Functions to Modify:**
- `buildForm()` - Add internship type detection
- `buildDefaultFacultyFields()` - Conditionally add priority field
- `validateForm()` - Validate priority when accepting
- `submitForm()` - Save priority value

**Code Logic:**
```php
// Detect summer internship
$data = $submission->getData();
$internship_type = $data['internship_type'] ?? '';
$is_summer_internship = ($internship_type === 'summer_internship');

// Add priority field conditionally
if ($is_summer_internship) {
  $form['selection_priority'] = [
    '#type' => 'number',
    '#title' => $this->t('Selection Priority/Ranking'),
    '#description' => $this->t('Rank this candidate (1 = highest priority). Required when accepting.'),
    '#min' => 1,
    '#max' => 10,
    '#step' => 1,
    '#states' => [
      'visible' => [':input[name="faculty_review_status"]' => ['value' => 'accept']],
      'required' => [':input[name="faculty_review_status"]' => ['value' => 'accept']],
    ],
    '#default_value' => $data['selection_priority'] ?? '',
  ];
}
```

#### Task 2.2: Update FacultyDashboardController.php
**File:** `src/Controller/FacultyDashboardController.php`
**Changes:**
1. Display priority in applications table for summer internship
2. Add new column "Priority" (only for summer internship)
3. Sort by priority when viewing accepted applications

**Functions to Modify:**
- `getFacultyApplicationsTable()` - Add priority column
- `getApplicationsStatistics()` - Show priority distribution

---

### ✅ Phase 3: Dean SA Dashboard Enhancements

#### Task 3.1: Create Ranked Selection View
**File:** `src/Controller/DeanDashboardController.php`
**Changes:**
1. Add new tab/view for summer internship: "Ranked Selection"
2. Show accepted candidates sorted by priority (1, 2, 3...)
3. Add batch selection interface
4. Show current waitlist status

**New Method:**
```php
public function summerInternshipRankedView($webform_id) {
  // Get all accepted submissions with priority
  // Sort by selection_priority ASC
  // Display in ranked order with actions
  // Allow batch offer sending
}
```

**Table Columns:**
- Rank/Priority (#1, #2, #3...)
- Applicant Name
- Faculty Reviewer
- Priority Score
- Offer Status (Not Sent, Sent, Accepted, Rejected)
- Waitlist Status (None, Waitlisted, Promoted)
- Actions (Send Offer, Move to Waitlist, View Details)

#### Task 3.2: Waitlist Management Interface
**New Route:** `/dean/webform/{webform_id}/waitlist-management`

**Features:**
1. Show all waitlisted candidates in priority order
2. Manual promotion option
3. Automatic promotion when offer rejected
4. Waitlist expiry management

**Key Functions:**
- `viewWaitlist()` - Display waitlist table
- `promoteFromWaitlist()` - Manual promotion
- `autoPromoteNext()` - Automatic promotion (called when offer rejected)

#### Task 3.3: Batch Offer Sending
**New Method:** `sendBatchOffers($webform_id, $submission_ids, $batch_number)`

**Logic:**
1. Select top N candidates (e.g., 5-6)
2. Generate and send offers to selected candidates
3. Mark `offer_batch = 1`
4. Automatically set remaining accepted candidates as `waitlist_status = 'waitlisted'`
5. Assign waitlist positions based on priority

---

### ✅ Phase 4: Public Display (Selected Candidates Page)

#### Task 4.1: Create Public Listing Controller
**New File:** `src/Controller/PublicSelectionController.php`
**Route:** `/internship/summer-2025/selected-candidates`

**Features:**
1. Public page showing selected candidates (offers sent & accepted)
2. Organized by department/topic
3. Show only students who accepted offers
4. Refresh automatically as offers accepted

**Display Format:**
```
Summer Internship 2025 - Selected Candidates

Department: Aerospace Engineering
  Topic: Satellite Systems Design
    1. John Doe (MIT) - Accepted
    2. Jane Smith (IIT Delhi) - Accepted
    3. [Pending Response]

  Topic: Propulsion Systems
    1. Alice Johnson (IISc) - Accepted
    2. [Pending Response]
```

#### Task 4.2: Auto-Update on Acceptance
- When student accepts offer → immediately visible on public page
- When student rejects → removed from public page
- Next waitlisted candidate promoted → offer sent

---

### ✅ Phase 5: Automated Waitlist Promotion

#### Task 5.1: Create Waitlist Service
**New File:** `src/Service/WaitlistManagementService.php`

**Key Methods:**
```php
class WaitlistManagementService {
  
  /**
   * Promote next candidate from waitlist
   */
  public function promoteNextCandidate($webform_id, $rejected_submission_id) {
    // Find next waitlisted candidate by priority
    // Update status: waitlisted → promoted
    // Generate and send offer letter
    // Update waitlist positions for remaining candidates
    // Log promotion activity
  }
  
  /**
   * Get waitlist by priority
   */
  public function getWaitlistByPriority($webform_id) {
    // Get all waitlisted submissions
    // Sort by selection_priority ASC
    // Return ordered list
  }
  
  /**
   * Set initial waitlist after first batch
   */
  public function setInitialWaitlist($webform_id, $offer_batch_size) {
    // Get all accepted candidates
    // Top N → send offers
    // Remaining → set as waitlisted with positions
  }
  
  /**
   * Check and expire old waitlist entries
   */
  public function expireWaitlistEntries($days = 30) {
    // Find waitlisted entries older than X days
    // Update status to 'expired'
    // Send notification to candidates
  }
}
```

#### Task 5.2: Integrate with Offer Rejection Workflow
**File:** `src/Controller/OfferAcceptanceController.php`

**In `rejectOffer()` method:**
```php
public function rejectOffer($token) {
  // ... existing rejection logic ...
  
  // NEW: Check if summer internship
  $webform_id = $submission->getWebform()->id();
  $data = $submission->getData();
  $internship_type = $data['internship_type'] ?? '';
  
  if ($internship_type === 'summer_internship') {
    // Automatically promote next from waitlist
    $waitlist_service = \Drupal::service('avt_internship.waitlist_management');
    $waitlist_service->promoteNextCandidate($webform_id, $submission->id());
  }
  
  // ... rest of logic ...
}
```

---

### ✅ Phase 6: Email Notifications

#### Task 6.1: Waitlist Notification Templates
**New Email Templates:**

1. **Waitlisted Notification:**
   - Subject: "IIST Summer Internship - Application on Waitlist"
   - Content: Inform candidate they're waitlisted with position
   - Explain automatic promotion process

2. **Promoted from Waitlist:**
   - Subject: "IIST Summer Internship - Offer Letter (Promoted from Waitlist)"
   - Content: Congratulations, promoted from waitlist
   - Include offer letter and acceptance link

3. **Waitlist Expired:**
   - Subject: "IIST Summer Internship - Waitlist Status Update"
   - Content: Waitlist period ended, application closed

#### Task 6.2: Update Email Service
**File:** `src/Service/OfferManagementService.php`

**Add methods:**
- `sendWaitlistNotification($submission_id)`
- `sendPromotionNotification($submission_id)`
- `sendWaitlistExpiryNotification($submission_id)`

---

### ✅ Phase 7: Reporting & Analytics

#### Task 7.1: Summer Internship Analytics Dashboard
**New Route:** `/dean/webform/{webform_id}/summer-analytics`

**Metrics:**
1. Total applications received
2. Accepted by faculty (with priority distribution)
3. Offers sent (by batch)
4. Acceptance rate
5. Rejection rate
6. Waitlist status (active, promoted, expired)
7. Average time to acceptance
8. Priority vs. acceptance correlation

#### Task 7.2: Export Functionality
- Export ranked list as CSV/Excel
- Export waitlist status report
- Export offer acceptance timeline

---

## Database Schema Changes

### ✅ Webform Submission Fields (Stored in webform_submission_data)
```yaml
# Add to webform configuration
selection_priority:
  type: number
  description: "Faculty ranking (1-10)"
  min: 1
  max: 10
  required: when faculty_review_status = 'accept'
```

### ✅ Update avt_internship_offer_tracking Table (COMPLETED)
```sql
ALTER TABLE avt_internship_offer_tracking 
ADD COLUMN selection_priority INT DEFAULT NULL COMMENT 'Faculty ranking copied from webform',
ADD COLUMN offer_batch INT DEFAULT NULL COMMENT 'Batch number (NULL = not sent = waitlisted)',
ADD COLUMN promoted_from_waitlist TINYINT DEFAULT 0 COMMENT 'Boolean: 1 if promoted',
ADD COLUMN promotion_date INT UNSIGNED DEFAULT NULL COMMENT 'Unix timestamp of promotion';

CREATE INDEX idx_priority ON avt_internship_offer_tracking(selection_priority);
CREATE INDEX idx_batch ON avt_internship_offer_tracking(offer_batch);
CREATE INDEX idx_promoted ON avt_internship_offer_tracking(promoted_from_waitlist);
```

**Status Detection Logic:**
- **Waitlisted** = `application_status='approved'` + `offer_batch IS NULL`
- **Offer Sent** = `offer_batch IS NOT NULL`
- **Promoted** = `promoted_from_waitlist = 1`

---

## User Workflows

### Faculty Workflow (Summer Internship)
```
1. Login to Faculty Dashboard
2. Navigate to "Summer Internship 2025" applications
3. Review application
4. Click "Review Application" button
5. See standard review form + NEW "Selection Priority" field
6. If accepting:
   - Set status to "Accept"
   - **MUST enter priority ranking (1-10)**
   - Add comments
7. Submit review
8. System saves: faculty_review_status='accept', selection_priority=2
```

### Dean SA Workflow (Summer Internship)
```
1. Login to Dean Dashboard
2. Navigate to "Summer Internship 2025"
3. See new tab: "Ranked Selection"
4. View candidates sorted by priority:
   - #1: John Doe (Priority 1)
   - #2: Jane Smith (Priority 1) 
   - #3: Bob Wilson (Priority 2)
   - #4: Alice Brown (Priority 3)
   - ... (continuing down)
   
5. Select batch approach:
   Option A: Select top 5-6 manually
   Option B: Click "Send First Batch (Top 6)"
   
6. System automatically:
   - Generates offer letters for top 6
   - Sends emails with acceptance links
   - Sets offer_batch = 1
   - Moves remaining to waitlist
   - Assigns waitlist positions (#7, #8, #9...)
   
7. Monitor offer responses
8. When someone rejects:
   - System automatically promotes next from waitlist
   - Generates and sends offer to waitlisted candidate
   - Updates waitlist positions
   
9. View waitlist management page:
   - See current waitlist status
   - Manual promotion option if needed
   - Expire old waitlist entries
```

### Student Experience
```
1. Apply for summer internship
2. Wait for faculty review
3. If accepted with high priority:
   - Receive offer letter email (Batch 1)
   - Accept or reject by deadline
   - If accept → appear on public selected list
   
4. If accepted with lower priority:
   - Receive waitlist notification email
   - Informed of position (#7 in waitlist)
   - Wait for potential promotion
   - If promoted → receive offer letter
   
5. Check public page to see selected candidates
```

---

## Configuration Requirements

### Settings Page Updates
**New Route:** `/dean/summer-internship-settings`

**Settings:**
1. **Batch Size:** How many offers in first batch (default: 6)
2. **Waitlist Validity:** How long waitlist remains active (default: 30 days)
3. **Auto-Promotion:** Enable/disable automatic promotion (default: enabled)
4. **Public Display:** Show selected candidates publicly (default: enabled)
5. **Priority Range:** Min/Max priority values (default: 1-10)

---

## Testing Checklist

### Unit Tests
- [ ] Faculty can set priority when accepting summer internship
- [ ] Priority validation (required for accept, range 1-10)
- [ ] Dean SA can view ranked list
- [ ] Waitlist creation after first batch
- [ ] Automatic promotion on rejection
- [ ] Waitlist position recalculation
- [ ] Email notifications sent correctly

### Integration Tests
- [ ] Complete faculty review workflow
- [ ] Batch offer sending
- [ ] Offer acceptance/rejection cycle
- [ ] Waitlist promotion chain
- [ ] Public page display
- [ ] Multi-candidate scenario (20+ applications)

### User Acceptance Tests
- [ ] Faculty can easily rank candidates
- [ ] Dean SA understands ranked view
- [ ] Waitlist management is intuitive
- [ ] Students receive correct notifications
- [ ] Public page updates in real-time

---

## Deployment Steps

### Pre-Deployment
1. Backup database
2. Export current webform configurations
3. Document current workflow state
4. Prepare rollback plan

### Deployment
1. Update webform configuration (add new fields)
2. Run database migrations (add columns)
3. Deploy new code files:
   - WaitlistManagementService.php
   - PublicSelectionController.php
   - Updated FacultyReviewForm.php
   - Updated DeanDashboardController.php
4. Clear Drupal cache
5. Update email templates
6. Configure settings via admin UI

### Post-Deployment
1. Test with sample submission
2. Verify email sending
3. Check public page display
4. Train Dean SA staff
5. Inform faculty about new ranking system

---

## Key Differences: Summer vs Other Internship Types

| Feature | Summer Internship | Year Round / PhD Visiting |
|---------|-------------------|---------------------------|
| **Faculty Review** | Accept + Priority (1-10) | Accept / Reject (binary) |
| **Selection Display** | Public ranked list | No public display |
| **Waitlist** | Yes, automatic | No |
| **Batch Offers** | Yes (top N first) | Individual offers |
| **Auto-Promotion** | Yes | N/A |
| **Dean SA View** | Ranked selection tab | Standard applications list |

---

## Estimated Development Time

| Phase | Tasks | Estimated Time |
|-------|-------|----------------|
| Phase 1 | Database & Webform Fields | 4 hours |
| Phase 2 | Faculty Review Updates | 8 hours |
| Phase 3 | Dean SA Dashboard | 12 hours |
| Phase 4 | Public Display Page | 6 hours |
| Phase 5 | Waitlist Automation | 10 hours |
| Phase 6 | Email Notifications | 4 hours |
| Phase 7 | Reporting & Analytics | 6 hours |
| **Total** | | **50 hours** |

---

## Risk Mitigation

### Risks & Solutions

1. **Risk:** Faculty forgets to set priority
   - **Solution:** Make priority required field when accepting
   - **Solution:** Add prominent UI indicator

2. **Risk:** Multiple candidates with same priority
   - **Solution:** Use submission date as tiebreaker
   - **Solution:** Allow faculty to update priorities

3. **Risk:** Waitlist candidate misses promotion email
   - **Solution:** Send reminder after 24 hours
   - **Solution:** Show notification on student dashboard

4. **Risk:** Accidental offer to waitlisted candidate
   - **Solution:** Add confirmation step before promotion
   - **Solution:** Log all promotion activities

5. **Risk:** Public page shows outdated information
   - **Solution:** Real-time updates with cache invalidation
   - **Solution:** Add "Last updated" timestamp

---

## Future Enhancements (Post-MVP)

1. **Machine Learning Priority Suggestions**
   - Analyze past acceptance patterns
   - Suggest priority based on application strength

2. **Dynamic Batch Sizing**
   - Adjust batch size based on acceptance rate
   - Predictive modeling for optimal batch size

3. **Candidate Comparison Tool**
   - Side-by-side comparison for faculty
   - Ranking assistance features

4. **Advanced Analytics**
   - Priority vs. performance correlation
   - Faculty ranking accuracy over time
   - Waitlist conversion rates

5. **Mobile App Integration**
   - Push notifications for promotions
   - Quick accept/reject from mobile

---

## Questions for Clarification

Before implementation, please confirm:

1. **Priority Range:** Is 1-10 sufficient, or prefer 1-5 or 1-20?
2. **Batch Size:** Fixed number (e.g., 6) or flexible per year?
3. **Waitlist Expiry:** Auto-expire after 30 days or keep indefinitely?
4. **Public Display:** Show names publicly or just count?
5. **Faculty Edit:** Can faculty change priority after initial submission?
6. **Multiple Faculties:** If multiple faculty review same application, how to handle different priorities?
7. **Topic-based Ranking:** Rank within each topic or globally across all topics?
8. **Offer Deadline:** Different deadlines for different batches?

---

## Summary

This plan implements a **sophisticated preference-based selection system** specifically for Summer Internship applications while maintaining the existing simple workflow for other internship types. The system leverages the `internship_type` field to automatically detect summer internship forms and enable advanced features including:

✅ Faculty priority ranking (1-10)  
✅ Dean SA batch offer management  
✅ Automatic waitlist creation and management  
✅ Auto-promotion when offers rejected  
✅ Public display of selected candidates  
✅ Comprehensive email notifications  
✅ Analytics and reporting  

The implementation is modular, backward-compatible, and doesn't disrupt existing workflows for Year Round or PhD Visiting internships.

**Recommended Next Steps:**
1. Review and approve this plan
2. Clarify outstanding questions
3. Create detailed tickets for each phase
4. Start with Phase 1 (database schema)
5. Iteratively develop and test each phase
6. Deploy to staging environment first
7. Conduct UAT with actual faculty/dean SA users
8. Production deployment after approval

