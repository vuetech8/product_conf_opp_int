# Topic Management System - Implementation Guide

## Overview

This document provides complete implementation details for the Topic Management workflow where:
1. Dean SA configures academic year and submission period
2. Faculty submit topics via webform during the period
3. Dean SA reviews and approves/rejects submissions
4. Approved topics become nodes available for student selection

## Architecture

### Components Created

#### 1. Configuration System
- **File**: `TopicSettingsForm.php`
- **Route**: `/dean/topic-settings`
- **Purpose**: Configure academic year, submission period (start/end dates), and manual open/close control
- **Config Storage**: `avt_internship.topic_settings`

#### 2. Topic Review Dashboard
- **File**: `TopicReviewController.php`
- **Route**: `/dean/topic-review`
- **Purpose**: View all faculty topic submissions with statistics and approval actions

#### 3. Approval/Rejection Forms
- **Files**: `TopicApproveForm.php`, `TopicRejectForm.php`
- **Routes**: `/dean/topic-approve/{submission_id}`, `/dean/topic-reject/{submission_id}`
- **Purpose**: Handle approval and rejection workflows with confirmation

#### 4. Topic Approval Service
- **File**: `TopicApprovalService.php`
- **Service**: `avt_internship.topic_approval`
- **Methods**:
  - `approveTopic($submission_id)` - Creates internship_topic node from submission
  - `rejectTopic($submission_id, $reason)` - Marks submission as rejected with reason
  - Email notifications for both actions

#### 5. Faculty Topic Controller
- **File**: `FacultyTopicController.php`
- **Routes**: 
  - `/faculty/submit-topic` - Submit new topic (period-controlled)
  - `/faculty/my-submitted-topics` - View submission history
- **Purpose**: Faculty interface with period validation

#### 6. Faculty Topic Submission Webform
- **File**: `webform.webform.faculty_topic_submission.yml`
- **Webform ID**: `faculty_topic_submission`
- **Fields**:
  - title (textfield)
  - academic_year (select - readonly, auto-filled)
  - department (entity_reference to taxonomy_term)
  - faculty_supervisor (entity_reference to user - readonly, current user)
  - topic_code (textfield - readonly, auto-generated)
  - project_description (textarea with summary)
  - eligibility_criteria (textarea)
  - approval_status (hidden - default: pending_review)

## Installation & Setup

### Step 1: Clear Cache and Import Configuration

```bash
cd /Users/avt/Projects/Drupal/IIST/iist_internship
drush cr
drush config:import
```

### Step 2: Configure Submission Period

1. Log in as Dean SA
2. Navigate to `/dean/topic-settings`
3. Set:
   - Current Academic Year (e.g., 2025-26)
   - Period Start (date and time)
   - Period End (date and time)
   - Submission Status: Open
   - Notification Email: dean@iist.ac.in
4. Save configuration

### Step 3: Test Faculty Submission

1. Log in as a faculty member
2. Navigate to `/faculty/submit-topic`
3. You should see:
   - Status message showing period is open
   - Webform with all fields
   - Academic year and faculty supervisor auto-filled
   - Topic code auto-generated
4. Fill out the form and submit
5. Check email - Dean SA should receive notification

### Step 4: Test Dean SA Approval

1. Log in as Dean SA
2. Navigate to `/dean/topic-review`
3. You should see:
   - List of all submissions
   - Statistics (total, pending, approved, rejected)
   - Approve/Reject/View actions
4. Click "Approve" on a submission
5. Confirm approval
6. Check:
   - New internship_topic node created
   - Faculty receives approval email
   - Submission status updated to "approved"

### Step 5: Test Dean SA Rejection

1. From `/dean/topic-review`
2. Click "Reject" on a submission
3. Enter rejection reason
4. Submit
5. Check:
   - Faculty receives rejection email with reason
   - Submission status updated to "rejected"
   - No node created

## Database Tables

### Webform Submission Data
```sql
-- View all faculty topic submissions
SELECT 
  ws.sid,
  ws.webform_id,
  ws.uid,
  ws.created,
  u.name as faculty_name,
  MAX(CASE WHEN wsd.name = 'title' THEN wsd.value END) as topic_title,
  MAX(CASE WHEN wsd.name = 'topic_code' THEN wsd.value END) as topic_code,
  MAX(CASE WHEN wsd.name = 'approval_status' THEN wsd.value END) as status
FROM webform_submission ws
INNER JOIN users_field_data u ON ws.uid = u.uid
LEFT JOIN webform_submission_data wsd ON ws.sid = wsd.sid
WHERE ws.webform_id = 'faculty_topic_submission'
GROUP BY ws.sid
ORDER BY ws.created DESC;
```

### Approved Topics
```sql
-- View all approved topics with linked nodes
SELECT 
  ws.sid as submission_id,
  MAX(CASE WHEN wsd.name = 'approved_node_id' THEN wsd.value END) as node_id,
  MAX(CASE WHEN wsd.name = 'topic_code' THEN wsd.value END) as topic_code,
  MAX(CASE WHEN wsd.name = 'approved_date' THEN wsd.value END) as approved_date,
  n.title as topic_title,
  n.status as published
FROM webform_submission ws
LEFT JOIN webform_submission_data wsd ON ws.sid = wsd.sid
LEFT JOIN node_field_data n ON n.nid = CAST(wsd.value AS UNSIGNED) AND wsd.name = 'approved_node_id'
WHERE ws.webform_id = 'faculty_topic_submission'
  AND MAX(CASE WHEN wsd.name = 'approval_status' THEN wsd.value END) = 'approved'
GROUP BY ws.sid
ORDER BY approved_date DESC;
```

## Configuration Schema

### avt_internship.topic_settings
```yaml
current_academic_year: '2025_26'
period_start: '2025-01-01 00:00:00'
period_end: '2025-01-31 23:59:59'
submission_status: 'open'  # or 'closed'
notification_email: 'dean@iist.ac.in'
```

## Email Templates

### Topic Approved Email
**Subject**: Your Topic Submission Has Been Approved

**Body**:
```
Dear [faculty_name],

Your topic submission has been approved and is now published in the system.

Topic Details:
- Topic Code: [topic_code]
- Title: [topic_title]

Students will now be able to see and select this topic when they apply for internships.

[View Published Topic Button]

Office of Dean (Student Affairs)
Indian Institute of Space Science and Technology
```

### Topic Rejected Email
**Subject**: Your Topic Submission Has Been Rejected

**Body**:
```
Dear [faculty_name],

We regret to inform you that your topic submission has been rejected by the Dean (Student Affairs).

Topic Details:
- Topic Code: [topic_code]
- Title: [topic_title]

Reason for Rejection:
[rejection_reason]

If you would like to revise and resubmit this topic, please make the necessary changes and submit a new topic during the submission period.

Office of Dean (Student Affairs)
Indian Institute of Space Science and Technology
```

## Routes Summary

| Route | Path | Permission | Description |
|-------|------|------------|-------------|
| `avt_internship.topic_settings` | `/dean/topic-settings` | dean_sa | Configure period |
| `avt_internship.topic_review` | `/dean/topic-review` | dean_sa | Review dashboard |
| `avt_internship.topic_approve` | `/dean/topic-approve/{id}` | dean_sa | Approve submission |
| `avt_internship.topic_reject` | `/dean/topic-reject/{id}` | dean_sa | Reject submission |
| `avt_internship.faculty_submit_topic` | `/faculty/submit-topic` | faculty | Submit topic (period check) |
| `avt_internship.faculty_my_submitted_topics` | `/faculty/my-submitted-topics` | faculty | View submissions |

## Services Summary

### avt_internship.topic_approval
```php
\Drupal::service('avt_internship.topic_approval')->approveTopic($submission_id);
\Drupal::service('avt_internship.topic_approval')->rejectTopic($submission_id, $reason);
```

## Workflow Diagram

```
┌─────────────────┐
│  Dean SA        │
│  Configure      │
│  Period         │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  Faculty        │
│  Submit Topic   │◄── Period Check (Active?)
│  via Webform    │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  Webform        │
│  Submission     │
│  Created        │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│  Email to       │
│  Dean SA        │
└────────┬────────┘
         │
         ▼
┌─────────────────────────────┐
│  Dean SA Reviews            │
│  on Dashboard               │
└────────┬────────────────────┘
         │
    ┌────┴────┐
    ▼         ▼
┌────────┐  ┌────────┐
│Approve │  │Reject  │
└───┬────┘  └───┬────┘
    │           │
    ▼           ▼
┌────────┐  ┌────────────┐
│Create  │  │Mark        │
│Node    │  │Rejected    │
└───┬────┘  └───┬────────┘
    │           │
    ▼           ▼
┌─────────────────┐
│  Email to       │
│  Faculty        │
└─────────────────┘
```

## Security Features

1. **Period Control**: Submissions only accepted during configured period
2. **Role-Based Access**: 
   - Faculty: Can only submit and view own submissions
   - Dean SA: Can view all, approve/reject
3. **Status Tracking**: Prevents duplicate approvals
4. **Audit Trail**: All actions logged with user and timestamp
5. **Email Notifications**: Both parties informed of all actions

## Troubleshooting

### Webform Not Showing
**Issue**: Faculty sees "Form not available"
**Solution**: 
```bash
drush cr
drush config:import --partial --source=/path/to/config/install
```

### Period Check Not Working
**Issue**: Form shows even when period is closed
**Check**:
1. Configuration: `drush cget avt_internship.topic_settings`
2. Dates are in correct format: 'Y-m-d H:i:s'
3. Submission status is 'open'

### Email Not Sending
**Check**:
1. Mail service configured: `drush cget system.mail`
2. Notification email set in topic settings
3. Check mail logs: `drush wd-show --type=mail`

### Node Not Created on Approval
**Check**:
1. Submission data has all required fields
2. User approving has permission to create nodes
3. Check logs: `drush wd-show --type=avt_internship`

## Future Enhancements

### Phase 2 (Not Yet Implemented)
1. **Topic Code Auto-Generation**: Service to generate codes like CS-2025-001
2. **Batch Approval**: Approve multiple topics at once
3. **Revision System**: Allow faculty to edit rejected topics
4. **Duplicate Detection**: Warn if similar topic exists
5. **Application Form Creator**: Automatic webform generation with year filtering

### Recommended Next Steps
1. Create auto topic code service
2. Add statistics dashboard for Dean SA
3. Implement Views for filtering topics by year in student forms
4. Add bulk operations to review dashboard
5. Create faculty notification preferences

## Support

For questions or issues:
- Check logs: `drush wd-show --type=avt_internship`
- Clear cache: `drush cr`
- Review configuration: `drush cget avt_internship.topic_settings`
- Email: avt@iist.ac.in
