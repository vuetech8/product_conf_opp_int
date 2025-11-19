# Faculty Submission Access System

## Overview

The Faculty Submission Access System provides a sophisticated mechanism to determine which webform submissions a faculty member can view and review. This system supports multiple access conditions that work together to provide flexible and secure access control.

## Access Conditions

Faculty members can access student submissions through **three different conditions**:

### 1. Direct Webform Access (Admin Configuration)

Faculty can be granted direct access to a webform through the Webform Access settings:

- **How it works**: Administrator configures access in the webform's "Access" tab
- **Access level**: Faculty can view ALL submissions for that webform
- **Configuration**: Admin Panel → Structure → Webforms → [Select Webform] → Access
- **Badge**: Shows "📌 Direct Access" badge on faculty dashboard

**Example Configuration:**
```
Webform: Summer Internship Application
Access Settings:
  - View any submission: Faculty role
  - View own submission: Authenticated users
```

### 2. Topic Selection Access

Faculty can access submissions where students selected their research topics:

- **How it works**: When students select topics in their application, the faculty who created those topics automatically get access to view that submission
- **Fields checked**: 
  - `topic_choice_1`, `topic_choice_2`, `topic_choice_3`
  - `preferred_topic_1`, `preferred_topic_2`, `preferred_topic_3`
  - `research_topic_1`, `research_topic_2`, `research_topic_3`
  - `selected_topics`, `topic_preferences`
- **Matching**: Matches by topic ID, title, or topic code
- **Badge**: Shows "🔗 Topic/Supervisor Access" badge

**Example Scenario:**
```
Student Application:
  - Topic Choice 1: "Machine Learning for Climate Prediction" (by Dr. Smith)
  - Topic Choice 2: "Neural Networks in Healthcare" (by Dr. Jones)
  - Topic Choice 3: "AI Ethics and Governance" (by Dr. Brown)

Result: Dr. Smith, Dr. Jones, and Dr. Brown can ALL review this submission
```

### 3. Supervisor Assignment Access

Faculty can access submissions where they are directly assigned as supervisor:

- **How it works**: Student (or admin) selects the faculty as supervisor using the `faculty_supervisor` field
- **Fields checked**: 
  - `faculty_supervisor` (primary field - machine name)
  - `supervisor`
  - `faculty_supervisor_email`
  - `supervisor_email`
  - `assigned_supervisor`
  - `preferred_supervisor`
- **Matching**: Matches by user ID, email, or username
- **Badge**: Shows "🔗 Topic/Supervisor Access" badge

**Example Configuration:**
```
Webform Field Setup:
  - Field Name: Faculty Supervisor
  - Machine Name: faculty_supervisor
  - Field Type: Entity Reference (User)
  - Filter by Role: Faculty
```

## Multiple Faculty Review Scenario

### Problem Statement
When a student selects 2-3 topics from different faculty members, how do multiple faculty provide feedback?

### Solution

**Access Model**: Each faculty sees the same submission independently
- ✅ Each faculty can review and provide feedback
- ✅ Each faculty's review is stored separately
- ✅ All reviews are visible to administrators

**Review Fields**:
```php
faculty_review_status     // recommended / not_recommended / pending
faculty_comments          // Faculty's review comments
faculty_reviewer          // Name of the faculty who reviewed
faculty_review_date       // Date of review
```

**Workflow**:
1. Student submits application with 3 topic choices (Faculty A, B, C)
2. All three faculty can see this submission in their dashboard
3. Faculty A reviews and recommends → status saved
4. Faculty B reviews and recommends → status saved
5. Faculty C reviews and rejects → status saved
6. Admin sees all three reviews and makes final decision

**Best Practices**:
- Enable "Allow multiple reviews" in webform settings
- Use separate review fields per faculty if needed
- Admin can see summary of all faculty reviews
- Student is notified only after admin makes final decision

## Service Architecture

### FacultySubmissionAccessService

The core service (`FacultySubmissionAccessService`) provides these key methods:

#### 1. Get Accessible Webforms with Counts
```php
$service = \Drupal::service('avt_internship.faculty_submission_access');
$webforms = $service->getFacultyAccessibleWebforms($faculty_uid);

// Returns:
[
  'webform_id' => [
    'webform' => Webform object,
    'title' => 'Summer Internship Application',
    'total_submissions' => 25,
    'pending_review' => 10,
    'reviewed' => 15,
    'has_direct_access' => true,
  ]
]
```

#### 2. Get Accessible Submissions for a Webform
```php
$submissions = $service->getFacultyAccessibleSubmissions($faculty_uid, $webform_id);

// Returns: Array of WebformSubmission objects that faculty can access
```

#### 3. Check if Faculty Can Access Specific Submission
```php
$can_access = $service->canFacultyAccessSubmission($faculty_uid, $submission);

// Returns: TRUE if faculty has access, FALSE otherwise
```

#### 4. Get Access Details and Reasons
```php
$details = $service->getSubmissionAccessDetails($faculty_uid, $submission);

// Returns:
[
  'has_access' => true,
  'access_reasons' => [
    'Student selected your research topic(s)',
    'Assigned as faculty supervisor'
  ],
  'matched_topics' => [
    [
      'field' => 'topic_choice_1',
      'topic_title' => 'Machine Learning Research',
      'topic_id' => 123,
    ]
  ]
]
```

#### 5. Get Faculty Statistics
```php
$stats = $service->getFacultyStatistics($faculty_uid);

// Returns:
[
  'total_webforms' => 3,
  'total_submissions' => 45,
  'pending_review' => 20,
  'reviewed' => 25,
  'by_webform' => [
    'summer_internship' => [
      'title' => 'Summer Internship',
      'submissions' => 25,
      'pending' => 10,
      'reviewed' => 15,
    ]
  ]
]
```

## Controller Integration

The `FacultyDashboardController` has been updated to use the service:

### Dependency Injection
```php
public function __construct(FacultySubmissionAccessService $faculty_access_service) {
  $this->facultyAccessService = $faculty_access_service;
}
```

### Usage in Methods
```php
// Get accessible webforms
$webforms = $this->facultyAccessService->getFacultyAccessibleWebforms($uid);

// Get submissions for a webform
$submissions = $this->facultyAccessService->getFacultyAccessibleSubmissions($uid, $webform_id);

// Check submission access
if (!$this->facultyAccessService->canFacultyAccessSubmission($uid, $submission)) {
  throw new AccessDeniedHttpException();
}
```

## Database Schema

### Webform Submission Data Structure
```
webform_submission_data table:
- sid: Submission ID
- webform_id: Webform ID
- name: Field machine name
- value: Field value

Key Fields for Access Control:
- topic_choice_1, topic_choice_2, topic_choice_3
- faculty_supervisor
- faculty_review_status
- faculty_comments
- faculty_reviewer
- faculty_review_date
```

### Internship Topic Node Structure
```
node table (type: internship_topic):
- nid: Node ID
- uid: Author (Faculty) user ID
- title: Topic title
- status: Published status

field_data_field_topic_code:
- entity_id: Node ID
- field_topic_code_value: Topic code
```

## Configuration Guidelines

### For Administrators

1. **Setting Up Direct Access**:
   - Navigate to: Structure → Webforms → [Webform] → Access
   - Under "View any submission", add "Faculty" role
   - Save configuration

2. **Setting Up Topic Selection Field**:
   ```
   Field Label: Preferred Research Topics
   Machine Name: topic_choice_1, topic_choice_2, topic_choice_3
   Field Type: Entity Reference (Node)
   Filter by Bundle: internship_topic
   Number of Values: 3
   ```

3. **Setting Up Supervisor Field**:
   ```
   Field Label: Faculty Supervisor
   Machine Name: faculty_supervisor
   Field Type: Entity Reference (User)
   Filter by Role: Faculty
   Number of Values: 1
   Required: Yes/No (as needed)
   ```

### For Faculty

1. **Create Research Topics**:
   - Navigate to: Content → Add content → Internship Topic
   - Fill in topic details
   - Publish the topic

2. **Access Dashboard**:
   - Navigate to: /faculty/internship-dashboard
   - View "My Webforms" section
   - See all accessible forms with submission counts

3. **Review Applications**:
   - Click on a webform card
   - See only submissions you have access to
   - Review and provide feedback

### For Students

1. **Select Topics**:
   - Fill out the internship application
   - Select up to 3 preferred topics
   - Topics will be linked to faculty members

2. **Select Supervisor** (if applicable):
   - Choose preferred faculty supervisor
   - This gives that faculty access to your application

## Security Considerations

### Access Control
- ✅ All access checks go through the service layer
- ✅ No direct database queries bypass access control
- ✅ Access exceptions are thrown for unauthorized access
- ✅ Logging of access attempts (can be enabled)

### Data Privacy
- ✅ Faculty only see submissions they should access
- ✅ Student data is not exposed to unauthorized faculty
- ✅ Admin can audit which faculty accessed which submissions

### Performance
- ✅ Queries are optimized with proper indexing
- ✅ Results are cacheable if needed
- ✅ Batch operations for bulk access checks

## Troubleshooting

### Faculty Can't See Any Webforms

**Check:**
1. Does faculty have the "Faculty" role?
2. Are there any webforms with access configured?
3. Have students selected any of their topics?
4. Are their topics published?

### Faculty Sees Wrong Submissions

**Check:**
1. Verify topic matching logic (ID vs title vs code)
2. Check supervisor field machine name
3. Review webform access settings
4. Check topic ownership (uid field)

### Multiple Faculty Reviews Not Working

**Check:**
1. Ensure review fields are not locked after first review
2. Verify each faculty has independent access
3. Check if webform has "Allow multiple submissions" enabled
4. Review field storage configuration

## API Reference

### Service ID
```php
$service = \Drupal::service('avt_internship.faculty_submission_access');
```

### Method Signatures
```php
// Get accessible webforms with counts
public function getFacultyAccessibleWebforms(int $faculty_uid): array

// Get accessible submissions for a webform
public function getFacultyAccessibleSubmissions(int $faculty_uid, string $webform_id): array

// Check if faculty can access submission
public function canFacultyAccessSubmission(int $faculty_uid, WebformSubmission $submission): bool

// Get detailed access information
public function getSubmissionAccessDetails(int $faculty_uid, WebformSubmission $submission): array

// Get faculty statistics
public function getFacultyStatistics(int $faculty_uid): array
```

## Future Enhancements

### Planned Features
- [ ] Email notifications when students select faculty topics
- [ ] Dashboard notifications for new accessible submissions
- [ ] Bulk review operations
- [ ] Export accessible submissions
- [ ] Advanced filtering (by department, date, status)
- [ ] Review workflow with approval chains
- [ ] Automated assignment based on topic load balancing

### Integration Points
- [ ] Integration with email notification system
- [ ] Integration with activity logging
- [ ] Integration with reporting dashboards
- [ ] API endpoints for mobile apps

## Support

For questions or issues, contact the development team or submit an issue in the project repository.

---

**Last Updated**: November 19, 2025
**Version**: 1.0
**Module**: avt_internship
