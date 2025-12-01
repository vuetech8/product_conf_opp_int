# Conference System - Dashboard Redesign Analysis

## 🔍 Issue Identified

The current participant dashboard (and other role dashboards) incorrectly use concepts from the **Internship Management System**, specifically the "Research Topics" concept. This is inappropriate for a Conference Management System.

### Current Problems

1. **Participant Dashboard** shows "My Research Topics" - This is internship-specific
2. **Organizer Dashboard** shows "My Topics" - Incorrect for conference context  
3. **Committee/Reviewer Dashboards** reference topics instead of submissions
4. **No clear participant workflow** - Users don't understand: Register → Then access other forms

## ✅ Correct Conference System Architecture

### User Journey for Participants

```
1. Login → See Upcoming Conferences
2. Click Conference → See Conference Details
3. Must Register First → Submit registration form
4. After Registration → Other forms unlock (Abstract, Travel, etc.)
5. View "My Conferences" → Shows registered conferences with status
```

### Form Access Logic

**Rule**: Registration form is ALWAYS accessible (if conference status allows)

**Rule**: Other forms (Abstract, Travel, Payment) unlock ONLY AFTER registration

**Implementation**:
```php
// Check if user has registered for this conference
$has_registered = checkUserRegistration($conference_id, $user_id);

// Show other forms only if registered
if ($has_registered) {
  // Show abstract submission
  // Show travel request  
  // Show payment proof upload
} else {
  // Show: "Please register first to access other forms"
}
```

## 📊 Conference Content Type Structure

### Key Fields

| Field | Machine Name | Purpose |
|-------|--------------|---------|
| Conference Dates | field_conference_dates | Start and end date |
| Conference Status | field_conference_status | Planning/Upcoming/Registration Open/Ongoing/Completed |
| Registration Form | field_registration_form | Entity reference to webform |
| Abstract Form | field_abstract_submission_form | Entity reference to webform |
| Travel Form | field_travel_form | Entity reference to webform |
| Venue | field_venue | Location |
| Registration Fee | field_registration_fee | Fee amount |

### Conference Status Values

- `planning` - Conference being planned
- `upcoming` - Conference announced, registration not yet open
- `registration_open` - Registration is open
- `registration_closed` - Registration closed, conference upcoming
- `ongoing` - Conference currently happening
- `completed` - Conference finished
- `cancelled` - Conference cancelled

## 🎯 Role-Based Dashboard Requirements

### 1. Participant Dashboard (`/participant/conference-dashboard`)

**Purpose**: Participant views available conferences, registers, submits forms

#### Sections:

##### A. Upcoming Conferences
- Show conferences with status: `upcoming`, `registration_open`
- Display:
  - Conference title
  - Dates
  - Venue
  - Registration status (Open/Closed)
  - Registration fee
  - Quick action: "View Details" or "Register Now"
  
##### B. My Conferences  
- Show conferences where user has registered
- Display:
  - Conference title
  - Registration status: ✅ Registered
  - Form completion status:
    - Registration: ✅ Completed
    - Abstract: ⏳ Pending / ✅ Submitted
    - Travel: ⏳ Pending / ✅ Submitted
  - Quick actions: "View Conference", "Submit Abstract", "Request Travel"

##### C. Statistics
- Total conferences registered: X
- Abstracts submitted: X
- Travel requests: X

### 2. Organizer Dashboard (`/organizer/conference-dashboard`)

**Purpose**: Organize conferences, approve submissions, manage speakers/committee

#### Sections:

##### A. My Conferences (as Organizer)
- Show conferences where user is assigned as organizer (field_assigned_conference_admins)
- Display:
  - Conference title
  - Status
  - Total registrations
  - Pending approvals
  - Abstracts submitted
  - Quick actions: "Manage Conference", "View Registrations", "Review Abstracts"

##### B. Pending Approvals
- List of items requiring organizer approval:
  - Registration verifications
  - Abstract acceptances
  - Travel approvals
  - Payment confirmations

##### C. Conference Statistics
- Per-conference breakdown of submissions

### 3. Committee Dashboard (`/committee/conference-dashboard`)

**Purpose**: Review and verify registrations

#### Sections:

##### A. Assigned Conferences
- Conferences where user is committee member
- Display pending registration verifications

##### B. Registration Queue
- List registrations pending committee review
- Quick actions: "Verify", "Request More Info", "Reject"

### 4. Reviewer Dashboard (`/reviewer/conference-dashboard`)

**Purpose**: Review and rate abstract submissions

#### Sections:

##### A. Assigned Conferences
- Conferences where user is reviewer

##### B. Abstract Review Queue
- List abstracts pending review
- Display: Title, Author, Status
- Quick actions: "Review", "Rate", "Comment"

##### C. My Reviews
- Abstracts already reviewed
- Review history

### 5. Conference Admin Dashboard (`/conference-admin/dashboard`)

**Purpose**: Full conference management for assigned conferences

#### Sections:

##### A. Conference Overview
- All assigned conferences
- Statistics per conference

##### B. Quick Access
- Speakers management
- Committee management  
- Webforms management
- Submissions review

---

## 🔧 Implementation Plan

### Phase 1: Participant Dashboard Redesign (PRIORITY)

**File**: `/web/modules/custom/avt_conference/src/Controller/ParticipantDashboardController.php`

#### Changes Required:

1. **Remove "My Research Topics" section**
   - Delete `getParticipantTopics()` method
   - Remove conference_topic references

2. **Add "Upcoming Conferences" section**
   - Query conferences with status `upcoming` or `registration_open`
   - Display cards with conference info
   - Show registration status for each

3. **Add "My Conferences" section**  
   - Query webform submissions where:
     - webform_id = conference's registration form
     - uid = current user
     - completed > 0
   - Get unique conferences from submissions
   - Display with form completion status

4. **Add helper methods**:
   ```php
   protected function getUpcomingConferences()
   protected function getUserRegisteredConferences($uid)
   protected function hasUserRegistered($conference_id, $uid)  
   protected function getConferenceForms($conference_id)
   protected function getFormCompletionStatus($conference_id, $uid)
   ```

### Phase 2: Organizer Dashboard Redesign

**File**: `/web/modules/custom/avt_conference.backup/src/Controller/OrganizerDashboardController.php`

Need to create new version removing topics

### Phase 3: Committee & Reviewer Dashboards  

**Files**: 
- `CommitteeDashboardController.php`
- `ReviewerDashboardController.php`

Update to show conference-specific queues

### Phase 4: Documentation Update

**File**: `/web/modules/custom/avt_conference/src/Controller/ConferenceGuideController.php`

Add Section: "Understanding the Participant Workflow"

---

## 📋 Conference-Webform Assignment Methods

The system supports TWO methods of assigning webforms to conferences:

### Method 1: Conference Node Fields (Legacy - Limited)
- `field_registration_form` on conference node
- `field_abstract_submission_form` on conference node
- `field_travel_form` on conference node

**Limitation**: Only 3 form types supported

### Method 2: Direct Webform Assignment (Recommended)
- `conference_id` field stored directly on webform settings
- Supports UNLIMITED form types
- More flexible and scalable

**System checks BOTH methods** when determining which webforms belong to a conference.

---

## 🚀 Participant Workflow Example

### Scenario: User wants to submit abstract to "IIST AI Conference 2025"

#### Step 1: Login
```
User logs in → Redirected to /participant/conference-dashboard
```

#### Step 2: Browse Conferences
```
Dashboard shows:
┌─────────────────────────────────────┐
│ 📅 Upcoming Conferences             │
├─────────────────────────────────────┤
│                                     │
│  IIST AI Conference 2025            │
│  📅 June 15-17, 2025                │
│  📍 IIST Trivandrum                 │
│  💰 Registration Fee: $150          │
│  🔔 Status: Registration Open       │
│                                     │
│  [View Details] [Register Now]      │
│                                     │
└─────────────────────────────────────┘
```

#### Step 3: Click "Register Now"
```
→ Takes to /conference/{nid}/register
→ Shows conference registration form
→ User fills: Name, Email, Affiliation, etc.
→ Submits form
```

#### Step 4: After Registration
```
Dashboard "My Conferences" section now shows:
┌─────────────────────────────────────┐
│ 🎫 My Conferences                   │
├─────────────────────────────────────┤
│                                     │
│  IIST AI Conference 2025            │
│  ✅ Registered on Dec 1, 2025       │
│                                     │
│  Form Status:                       │
│  ✅ Registration: Completed         │
│  ⏳ Abstract: Not Started           │
│  ⏳ Travel Request: Not Started     │
│                                     │
│  Actions:                           │
│  [Submit Abstract] [Request Travel] │
│                                     │
└─────────────────────────────────────┘
```

#### Step 5: Submit Abstract
```
User clicks "Submit Abstract" → /conference/{nid}/abstract
→ System checks: Has user registered? YES ✅
→ Shows abstract submission form
→ User submits abstract
```

#### Step 6: Updated Status
```
Dashboard now shows:
┌─────────────────────────────────────┐
│  IIST AI Conference 2025            │
│  ✅ Registered on Dec 1, 2025       │
│                                     │
│  Form Status:                       │
│  ✅ Registration: Completed         │
│  ✅ Abstract: Submitted (Pending)   │
│  ⏳ Travel Request: Not Started     │
│                                     │
└─────────────────────────────────────┘
```

---

## 🔐 Access Control Rules

### Registration Form
- **Who**: Anyone (authenticated users)
- **When**: Conference status = `registration_open`
- **Requirement**: None (first step)

### Abstract Submission Form
- **Who**: Registered participants only
- **When**: Conference status = `registration_open` or `upcoming`
- **Requirement**: Must have completed registration

### Travel Request Form
- **Who**: Registered participants only
- **When**: Conference status = `registration_open` or `upcoming`
- **Requirement**: Must have completed registration

### Payment Proof Upload
- **Who**: Registered participants only
- **When**: After registration approval
- **Requirement**: Must have completed registration

---

## 🎨 UI/UX Guidelines

### Conference Cards
```html
<div class="conference-card">
  <div class="conference-header">
    <h3>{Conference Title}</h3>
    <span class="status-badge {status-class}">{Status}</span>
  </div>
  <div class="conference-info">
    <p>📅 {Start Date} - {End Date}</p>
    <p>📍 {Venue}</p>
    <p>💰 Registration Fee: ${Fee}</p>
  </div>
  <div class="conference-actions">
    {Action Buttons}
  </div>
</div>
```

### Status Badges
- 🟢 Registration Open (Green)
- 🟡 Registration Closed (Yellow)
- 🔵 Upcoming (Blue)
- ⚫ Completed (Gray)

### Progress Indicators
```
Forms Completed: ███████░░░ 2/3 (67%)
```

---

## 💡 Key Takeaways

1. **Remove "Topics" concept** - This is from internship system, not relevant to conferences
2. **Implement registration-gated access** - Users must register before accessing other forms
3. **Show upcoming conferences** - Help users discover and join conferences
4. **Track completion status** - Show progress for each conference
5. **Role-specific dashboards** - Each role sees only relevant information
6. **Clear visual hierarchy** - Use cards, badges, progress bars for clarity

---

## 📝 Next Steps

1. ✅ Create this analysis document
2. ⏳ Redesign ParticipantDashboardController.php
3. ⏳ Update other role dashboards (Organizer, Committee, Reviewer)
4. ⏳ Add documentation to Conference User Guide
5. ⏳ Test complete user workflow
6. ⏳ Update routing if needed for new pages

---

**Document Created**: December 1, 2025  
**Author**: System Analysis  
**Version**: 1.0
