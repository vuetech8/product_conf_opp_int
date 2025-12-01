# Reviewer Dashboard Redesign Analysis

## Problem Identified

The current `ReviewerDashboardController.php` contains references to internship system concepts that don't apply to the conference system:

### Incorrect Elements:
1. **"Research Topics"** (`conference_topic` content type) - Internship concept
2. **"Create Topic"** action - Not applicable to conference reviewers
3. **Topic management** - Reviewers don't create topics in conferences
4. **`getReviewerTopics()` method** - Queries non-existent content type

### What Reviewers Actually Do in Conference System:

Based on the architecture analysis and routes, reviewers should:

1. **Review Abstract Submissions**
   - View abstracts assigned to them
   - Rate and score submissions
   - Provide feedback and comments
   - Recommend acceptance/rejection

2. **Track Review Progress**
   - See pending reviews
   - View completed reviews
   - Monitor deadlines

3. **Access Conference-Specific Forms**
   - Different conferences have different abstract forms
   - Reviewers may be assigned to specific conferences

## Correct Reviewer Dashboard Structure

### Section A: Assigned Conferences
Shows conferences where the user has reviewer role:
- Conference name
- Number of abstracts to review
- Review deadline
- Quick link to review queue

### Section B: Pending Reviews
List of abstract submissions awaiting review:
- Abstract title
- Submitter name
- Conference
- Submission date
- Quick action: "Review Now"

### Section C: Completed Reviews
History of reviewed submissions:
- Abstract title
- Rating given
- Review date
- Status (Accepted/Rejected/Pending Decision)

### Section D: Statistics
- Total abstracts reviewed
- Pending reviews count
- Average rating given
- Reviews by conference

## Implementation Plan

### Step 1: Remove Internship Concepts
- ❌ Remove `getReviewerTopics()` method
- ❌ Remove "Create Topic" button
- ❌ Remove "Research Topics" section
- ❌ Remove `conference_topic` queries

### Step 2: Add Conference Reviewer Features
- ✅ Add `getAssignedConferences()` - Get conferences user reviews for
- ✅ Add `getPendingReviews()` - Get abstracts needing review
- ✅ Add `getCompletedReviews()` - Get review history
- ✅ Add `getReviewStatistics()` - Get reviewer metrics

### Step 3: Update Routes & Navigation
Current routes (already exist):
- `/reviewer/conference-dashboard` - Main dashboard
- `/reviewer/abstracts` - Abstracts to review
- `/reviewer/webform/{webform_id}/submissions` - Review abstracts
- `/reviewer/review/{submission_id}` - Review interface

### Step 4: Query Logic

#### Get Assigned Conferences
```php
// Option 1: Using field_reviewer_conference on conference nodes
$query = \Drupal::entityQuery('node')
  ->condition('type', 'conference')
  ->condition('field_reviewers', $uid, 'IN')
  ->sort('field_conference_dates.value', 'DESC')
  ->accessCheck(FALSE);

// Option 2: Using reviewer role assignments (if implemented)
// Check conference_reviewer relationship table
```

#### Get Pending Reviews
```php
// Query webform submissions where:
// - Conference abstract submission forms
// - User has reviewer access
// - Not yet reviewed by this user (no review data)
$webform_storage = \Drupal::entityTypeManager()
  ->getStorage('webform_submission');

// Get abstract webforms
$conferences = // get assigned conferences
foreach ($conferences as $conference) {
  $webform_id = $conference->field_abstract_submission_form->target_id;
  // Get submissions without reviewer's review
}
```

#### Get Completed Reviews
```php
// Query webform submissions where:
// - User has submitted review data
// - Contains reviewer_comments, quality_rating fields populated by this user
```

## Data Storage Considerations

### How Reviews Are Stored

Based on the webform guide documentation, reviews are stored in:

**Webform Submission Data:**
- Field: `reviewer_comments` (Textarea)
- Field: `quality_rating` (Number 1-5)
- Field: `review_status` (Select: Pending/Approved/Rejected)
- Field: `reviewer_name` (Hidden, auto-populated)
- Field: `reviewed_date` (Date, auto-populated)

### Tracking Reviewer Assignments

**Option 1: Webform Access Control**
- Use Drupal's webform permissions
- Grant reviewers `submission_view_any` permission
- Reviewers see all submissions for forms they have access to

**Option 2: Conference-Level Assignment**
- Add `field_reviewers` (Entity Reference to User, multiple) on Conference content type
- Only reviewers assigned to conference see its abstract submissions

**Option 3: Individual Abstract Assignment**
- Create `field_assigned_reviewer` on webform submissions
- Manually or automatically assign reviewers to specific submissions

**Current Implementation:** Uses Option 1 (webform permissions) based on existing code

## UI/UX Design

### Dashboard Layout

```
┌─────────────────────────────────────────────────┐
│  Welcome, Dr. Smith                             │
│  Reviewer Dashboard                             │
│  👨‍🏫 Reviewer Portal                            │
└─────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────┐
│  ⚡ Quick Actions                                │
│  [📋 Pending Reviews] [📊 My Statistics]        │
└─────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────┐
│  🎯 Assigned Conferences                         │
│                                                  │
│  ┌─────────────────────────────────────────┐   │
│  │ AI Conference 2025                       │   │
│  │ 5 abstracts pending review               │   │
│  │ Deadline: Dec 15, 2025                   │   │
│  │ [View Abstracts →]                       │   │
│  └─────────────────────────────────────────┘   │
│                                                  │
│  ┌─────────────────────────────────────────┐   │
│  │ Blockchain Summit 2025                   │   │
│  │ 2 abstracts pending review               │   │
│  │ Deadline: Dec 20, 2025                   │   │
│  │ [View Abstracts →]                       │   │
│  └─────────────────────────────────────────┘   │
└─────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────┐
│  📝 Pending Reviews (7)                          │
│                                                  │
│  • "Deep Learning in Healthcare" - John Doe     │
│    Submitted: Nov 20, 2025 | AI Conference      │
│    [Review Now →]                                │
│                                                  │
│  • "Quantum Computing Applications" - Jane      │
│    Submitted: Nov 22, 2025 | AI Conference      │
│    [Review Now →]                                │
└─────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────┐
│  ✅ Recently Completed Reviews                   │
│                                                  │
│  • "Blockchain Security" - Rating: 4/5          │
│    Reviewed: Nov 25, 2025 | Status: Approved    │
│                                                  │
│  • "AI Ethics Framework" - Rating: 3/5          │
│    Reviewed: Nov 24, 2025 | Status: Under Review│
└─────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────┐
│  📊 My Statistics                                │
│                                                  │
│  [12] Total Reviews    [7] Pending              │
│  [5] Completed         [4.2] Avg Rating         │
└─────────────────────────────────────────────────┘
```

## Code Implementation

### New Methods Required

```php
// Get conferences user is assigned to review
protected function getAssignedConferences($uid)

// Get abstracts pending review by this user
protected function getPendingReviews($uid)

// Get abstracts already reviewed by this user  
protected function getCompletedReviews($uid)

// Get reviewer statistics
protected function getReviewerStatistics($uid)

// Check if user has reviewed a submission
protected function hasReviewedSubmission($submission_id, $uid)

// Get review data for a submission by this user
protected function getUserReview($submission_id, $uid)
```

### Updated Dashboard Structure

```php
public function reviewerDashboard() {
  $build = [];
  
  $build['header'] = [
    // Reviewer welcome header
  ];
  
  $build['quick_actions'] = [
    // Quick action buttons
  ];
  
  $build['assigned_conferences'] = [
    // Conferences user reviews for
    'content' => $this->getAssignedConferences($uid),
  ];
  
  $build['pending_reviews'] = [
    // Abstracts needing review
    'content' => $this->getPendingReviews($uid),
  ];
  
  $build['completed_reviews'] = [
    // Review history
    'content' => $this->getCompletedReviews($uid),
  ];
  
  $build['statistics'] = [
    // Reviewer stats
    'content' => $this->getReviewerStatistics($uid),
  ];
  
  return $build;
}
```

## Migration Notes

### Changes Required

1. **Remove References:**
   - `conference_topic` content type
   - Topic creation/management features
   - Department field queries

2. **Add Conference Queries:**
   - Query conference nodes
   - Filter by reviewer assignment
   - Get associated webforms

3. **Add Webform Queries:**
   - Query abstract submission webforms
   - Filter submissions by conference
   - Check review status per reviewer

4. **Update Quick Actions:**
   - Remove "Create Topic"
   - Remove "Manage My Topics"
   - Add "Pending Reviews"
   - Keep "My Webforms" (already exists)

## Testing Checklist

After implementation:

- [ ] No references to `conference_topic` remain
- [ ] No references to internship concepts
- [ ] Dashboard shows only conference-assigned items
- [ ] Pending reviews list works correctly
- [ ] Review history displays properly
- [ ] Statistics calculate correctly
- [ ] Quick actions link to correct pages
- [ ] Access control works (only assigned conferences visible)
- [ ] Performance acceptable with many submissions

## Deployment Notes

### Database Considerations

**No schema changes needed** - Uses existing:
- Conference content type
- Webform submission storage
- User entity references

### Permission Requirements

Reviewers need:
- `access reviewer dashboard`
- `access conference dashboard`
- `submission_view_any` for assigned webforms
- `submission_edit_any` for assigned webforms (to add reviews)

### Configuration Steps

1. Update `ReviewerDashboardController.php`
2. Clear Drupal cache
3. Test with reviewer account
4. Verify conference assignments
5. Check webform access permissions
6. Validate review submission workflow

## Next Steps

1. ✅ Create this analysis document
2. ⏳ Update `ReviewerDashboardController.php` - Remove internship code
3. ⏳ Add conference-specific methods
4. ⏳ Test with sample data
5. ⏳ Update documentation
6. ⏳ Deploy to production
