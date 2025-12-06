# Conference Abstract Review System - Implementation Plan

## 📋 Overview

Implement a flexible, dynamic abstract review system inspired by the internship reference verification system, supporting both **user-based** and **link-based** (anonymous) review workflows.

---

## 🎯 System Requirements

### Core Features
1. **Dynamic Reviewer Assignment** - Variable number of reviewers per abstract
2. **Dual Authentication Mode**:
   - **User-based**: Assign to registered users with "reviewer" role
   - **Link-based**: Send secure token links to external reviewers (no login required)
3. **Review Management** - Conference admins assign, track, and manage reviews
4. **Review Workflow** - Multi-criteria evaluation with recommendations
5. **Deadline Management** - Expiry dates for review completion
6. **Review Tracking** - Real-time status monitoring and reminders

---

## 🗄️ Database Schema

### Table: `conference_abstract_reviews`

```sql
CREATE TABLE conference_abstract_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL COMMENT 'Webform submission ID',
  conference_id INT NOT NULL COMMENT 'Conference node ID',
  
  -- Reviewer Information
  reviewer_type VARCHAR(20) NOT NULL COMMENT 'user_based or link_based',
  reviewer_uid INT NULL COMMENT 'User ID for registered reviewers',
  reviewer_name VARCHAR(255) NOT NULL COMMENT 'Reviewer full name',
  reviewer_email VARCHAR(255) NOT NULL COMMENT 'Reviewer email address',
  reviewer_affiliation VARCHAR(255) NULL COMMENT 'Institution/Organization',
  
  -- Review Token (for link-based reviews)
  review_token VARCHAR(255) NULL COMMENT 'Secure token for link-based access',
  token_expires_at INT NULL COMMENT 'Unix timestamp for token expiry',
  
  -- Review Assignment
  assigned_by_uid INT NOT NULL COMMENT 'Admin who assigned the review',
  assigned_at INT NOT NULL COMMENT 'Unix timestamp of assignment',
  review_deadline INT NULL COMMENT 'Expected completion deadline',
  
  -- Review Status
  status VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, in_progress, completed, expired, declined',
  
  -- Review Evaluation Criteria (filled after review completion)
  quality_rating INT NULL COMMENT '1-5 scale',
  originality_rating INT NULL COMMENT '1-5 scale',
  relevance_rating INT NULL COMMENT '1-5 scale',
  clarity_rating INT NULL COMMENT '1-5 scale',
  overall_rating INT NULL COMMENT '1-5 scale',
  
  -- Review Decision
  recommendation VARCHAR(50) NULL COMMENT 'accept, minor_revision, major_revision, reject',
  reviewer_comments TEXT NULL COMMENT 'Detailed review feedback',
  confidential_comments TEXT NULL COMMENT 'Comments only visible to admins',
  
  -- Review Completion
  reviewed_at INT NULL COMMENT 'Unix timestamp of review submission',
  review_duration INT NULL COMMENT 'Time spent on review (seconds)',
  
  -- Reminder & Communication
  reminder_sent_count INT DEFAULT 0 COMMENT 'Number of reminder emails sent',
  last_reminder_at INT NULL COMMENT 'Last reminder timestamp',
  
  -- Metadata
  review_ip VARCHAR(45) NULL COMMENT 'IP address of reviewer (IPv6 compatible)',
  created_at INT NOT NULL COMMENT 'Record creation timestamp',
  updated_at INT NULL COMMENT 'Last update timestamp',
  
  INDEX idx_submission (submission_id),
  INDEX idx_conference (conference_id),
  INDEX idx_reviewer_uid (reviewer_uid),
  INDEX idx_reviewer_email (reviewer_email),
  INDEX idx_status (status),
  INDEX idx_token (review_token),
  UNIQUE KEY unique_review (submission_id, reviewer_email)
);
```

---

## 🔧 Technical Architecture

### 1. Service Layer

#### `AbstractReviewService.php`
**Location**: `src/Service/AbstractReviewService.php`

**Core Methods**:
```php
// Assignment
public function assignReviewer($submission_id, $conference_id, $reviewer_data, $assigned_by_uid);
public function bulkAssignReviewers($submission_id, $reviewers_array);
public function removeReviewer($review_id);

// Review Management
public function getReviewsBySubmission($submission_id);
public function getReviewsByConference($conference_id, $status = NULL);
public function getReviewsByReviewer($reviewer_uid_or_email);
public function getPendingReviews($reviewer_uid_or_email);

// Token Management (for link-based reviews)
public function generateReviewToken();
public function validateReviewToken($token);
public function getReviewByToken($token);
public function renewToken($review_id, $new_expiry);

// Status & Notifications
public function updateReviewStatus($review_id, $status);
public function sendReviewInvitation($review_id);
public function sendReviewReminder($review_id);
public function sendBulkReminders($conference_id);

// Statistics
public function getReviewProgress($submission_id);
public function getConferenceReviewStatistics($conference_id);
public function getReviewerWorkload($reviewer_uid_or_email);

// Review Submission
public function submitReview($review_id, $review_data);
public function declineReview($review_id, $reason);
```

---

### 2. Form Classes

#### `AssignReviewerForm.php`
**Route**: `/admin/conference/{conference_id}/abstract/{submission_id}/assign-reviewer`

**Fields**:
- **Reviewer Type**: Radio buttons (User-based / Link-based)
- **For User-based**:
  - User autocomplete (filtered by "reviewer" role)
  - Auto-populate name and email
- **For Link-based**:
  - Reviewer name (textfield, required)
  - Reviewer email (email, required)
  - Reviewer affiliation (textfield, optional)
- **Review Deadline**: Date field (optional)
- **Send Invitation Email**: Checkbox (default: checked)
- **Personal Message**: Textarea (optional, included in email)

**Functionality**:
- Dynamic field visibility based on reviewer type
- Email validation to prevent duplicates
- Generate secure token for link-based reviews
- Send invitation email with review link
- Create database record

---

#### `AbstractReviewForm.php`
**Route**: `/conference/abstract/review/{token}` (link-based)
**Route**: `/reviewer/abstract/{submission_id}/review` (user-based)

**Sections**:

**1. Abstract Details (Read-only)**
- Title
- Authors
- Abstract text
- Keywords
- Submitted date

**2. Evaluation Criteria**
- Quality Rating (1-5 stars)
- Originality Rating (1-5 stars)
- Relevance Rating (1-5 stars)
- Clarity Rating (1-5 stars)
- Overall Rating (1-5 stars, auto-calculated)

**3. Review Feedback**
- Detailed Comments (Textarea, required)
- Confidential Comments (Textarea, optional - only visible to admins)
- Recommendation (Select: Accept / Minor Revision / Major Revision / Reject)

**4. Actions**
- Submit Review (button)
- Save Draft (button, link-based only)
- Decline Review (link)

**Validation**:
- Check token validity and expiry
- Ensure all required ratings provided
- Minimum comment length
- Track review duration

---

#### `ReviewManagementForm.php`
**Route**: `/admin/conference/{conference_id}/abstract/{submission_id}/manage-reviews`

**Features**:
- Display all assigned reviewers
- Status indicators (pending/completed)
- Quick actions:
  - Send reminder
  - Remove reviewer
  - View review (if completed)
  - Renew token (if expired)
- Assign additional reviewers
- Bulk operations

---

### 3. Controller Classes

#### `ReviewerDashboardController.php`
**Enhanced existing controller**

**New Routes**:
- `/reviewer/dashboard` - Overview of all assigned reviews
- `/reviewer/reviews/pending` - Pending reviews list
- `/reviewer/reviews/completed` - Completed reviews history
- `/reviewer/abstract/{submission_id}` - View abstract details

**Dashboard Widgets**:
- Pending reviews count
- Overdue reviews alert
- Completed reviews this month
- Average review rating
- Review timeline

---

#### `AbstractReviewController.php`
**New controller**

**Routes**:
```php
/conference/abstract/review/{token}
  - Display review form for link-based reviewers
  - Validate token
  - Show abstract details
  - Handle review submission

/conference/abstract/review/{token}/decline
  - Decline review invitation
  - Record reason
  - Notify admin

/conference/abstract/review/{token}/renew
  - Request deadline extension
  - Admin approval flow
```

---

#### `ConferenceAdminController.php`
**Enhanced existing controller**

**New Routes**:
- `/admin/conference/{conference_id}/reviews` - All reviews overview
- `/admin/conference/{conference_id}/abstract/{submission_id}/reviews` - Submission-specific reviews
- `/admin/conference/{conference_id}/reviewers` - Reviewer management
- `/admin/conference/{conference_id}/reviews/statistics` - Analytics dashboard

**Features**:
- Review assignment interface
- Progress tracking table
- Email communication logs
- Export reviews to CSV
- Generate review reports

---

### 4. Email Templates

#### `abstract-review-invitation.html.twig`
**For**: Initial review invitation

**Tokens**:
- `{{ reviewer_name }}`
- `{{ conference_name }}`
- `{{ abstract_title }}`
- `{{ review_link }}` (link-based only)
- `{{ review_deadline }}`
- `{{ personal_message }}`
- `{{ admin_name }}`

---

#### `abstract-review-reminder.html.twig`
**For**: Reminder for pending reviews

**Tokens**:
- `{{ reviewer_name }}`
- `{{ days_remaining }}`
- `{{ abstract_title }}`
- `{{ review_link }}`

---

#### `abstract-review-submitted.html.twig`
**For**: Confirmation to reviewer after submission

**Tokens**:
- `{{ reviewer_name }}`
- `{{ abstract_title }}`
- `{{ recommendation }}`
- `{{ conference_name }}`

---

#### `abstract-review-admin-notification.html.twig`
**For**: Notify admin when review completed

**Tokens**:
- `{{ admin_name }}`
- `{{ reviewer_name }}`
- `{{ abstract_title }}`
- `{{ recommendation }}`
- `{{ view_review_link }}`

---

## 🚀 Implementation Phases

### Phase 1: Database & Service Layer (Week 1)
**Estimated Time**: 2-3 days

✅ **Tasks**:
1. Create `conference_abstract_reviews` table via update hook
2. Implement `AbstractReviewService.php` with core methods
3. Add helper methods to `ConferenceHelper.php` (similar to InternshipHelper)
4. Write unit tests for service layer

**Deliverables**:
- Database schema implemented
- Service class with CRUD operations
- Token generation and validation
- Email notification methods

---

### Phase 2: Reviewer Assignment System (Week 1-2)
**Estimated Time**: 3-4 days

✅ **Tasks**:
1. Create `AssignReviewerForm.php`
2. Build dynamic UI with reviewer type selection
3. Implement user autocomplete for reviewer role
4. Add email validation and duplicate checking
5. Generate secure tokens for link-based reviews
6. Send invitation emails
7. Create assignment management interface

**Deliverables**:
- Working assignment form
- Email invitation system
- Admin can assign multiple reviewers
- Support both user-based and link-based modes

---

### Phase 3: Review Submission Interface (Week 2)
**Estimated Time**: 3-4 days

✅ **Tasks**:
1. Create `AbstractReviewForm.php`
2. Build evaluation criteria interface (star ratings)
3. Implement comment fields
4. Add token validation for link-based access
5. Handle review submission
6. Send confirmation emails
7. Update review status
8. Implement decline review functionality

**Deliverables**:
- Functional review form
- Token-based access working
- Review data saved to database
- Email confirmations sent

---

### Phase 4: Reviewer Dashboard (Week 2-3)
**Estimated Time**: 2-3 days

✅ **Tasks**:
1. Enhance `ReviewerDashboardController.php`
2. Create pending reviews widget
3. Build completed reviews list
4. Add review timeline
5. Implement statistics display
6. Create quick access buttons

**Deliverables**:
- Enhanced reviewer dashboard
- Easy access to pending reviews
- Review history tracking
- Performance statistics

---

### Phase 5: Admin Management Interface (Week 3)
**Estimated Time**: 3-4 days

✅ **Tasks**:
1. Create review management dashboard
2. Build reviewer assignment table
3. Implement bulk reminder system
4. Add review progress indicators
5. Create review export functionality
6. Build analytics dashboard
7. Implement review conflict detection

**Deliverables**:
- Complete admin interface
- Review tracking dashboard
- Bulk operations support
- Export and reporting tools

---

### Phase 6: Email Automation & Reminders (Week 3-4)
**Estimated Time**: 2 days

✅ **Tasks**:
1. Create email templates
2. Implement automated reminder system
3. Add cron job for deadline checks
4. Build escalation workflow
5. Configure email delivery settings

**Deliverables**:
- All email templates created
- Automated reminder system
- Deadline monitoring
- Email logs and tracking

---

### Phase 7: Testing & Documentation (Week 4)
**Estimated Time**: 2-3 days

✅ **Tasks**:
1. Integration testing
2. User acceptance testing
3. Create user documentation
4. Create admin guide
5. API documentation
6. Performance testing

**Deliverables**:
- Tested system
- Complete documentation
- User guides
- Admin training materials

---

## 📊 Key Differences from Internship System

| Feature | Internship System | Conference System |
|---------|-------------------|-------------------|
| **Purpose** | Reference verification | Abstract peer review |
| **Workflow** | 1-2 references per application | Multiple reviewers per abstract (dynamic) |
| **Evaluation** | Simple approval/rejection | Multi-criteria ratings + comments |
| **Reviewers** | Known contacts (faculty/HOD) | Mix of known users + external experts |
| **Assignment** | Automatic (from form data) | Manual by admin (flexible) |
| **Deadline** | Fixed expiry (30 days) | Configurable per review |
| **Access** | Always link-based | User-based OR link-based |
| **Dashboard** | Minimal (single form) | Full reviewer dashboard |

---

## 🔐 Security Considerations

1. **Token Security**:
   - Use cryptographically secure random tokens (32+ characters)
   - Store hashed tokens in database
   - Implement token expiry
   - Single-use tokens (optional)

2. **Access Control**:
   - Validate token on every request
   - Check expiry before showing form
   - Log all access attempts
   - Rate limiting on review submission

3. **Data Privacy**:
   - Separate public and confidential comments
   - Reviewer anonymity options
   - GDPR compliance for email storage
   - Data retention policies

4. **Email Verification**:
   - Verify reviewer email before sending invites
   - Prevent email spoofing
   - Track email delivery status
   - Handle bounced emails

---

## 📈 Success Metrics

1. **Assignment Metrics**:
   - Time to assign reviewers: < 5 minutes
   - Average reviewers per abstract: 2-3
   - Assignment success rate: > 95%

2. **Review Completion**:
   - Review completion rate: > 80%
   - Average review time: < 30 minutes
   - On-time completion: > 70%

3. **System Performance**:
   - Page load time: < 2 seconds
   - Email delivery: < 5 minutes
   - Token validation: < 1 second

4. **User Satisfaction**:
   - Admin satisfaction: 4.5/5
   - Reviewer satisfaction: 4/5
   - System uptime: 99.5%

---

## 🎨 UI/UX Mockups

### Assignment Interface
```
┌─────────────────────────────────────────────────┐
│ Assign Reviewer to Abstract                     │
├─────────────────────────────────────────────────┤
│ Abstract: "Machine Learning in Healthcare"      │
│ Author: Dr. John Smith                          │
│ Conference: IIST Tech Conference 2025           │
├─────────────────────────────────────────────────┤
│                                                  │
│ Reviewer Type: ◉ User-based ○ Link-based       │
│                                                  │
│ [If User-based]                                 │
│ Select Reviewer: [Search users...    ▼]        │
│   → Dr. Jane Doe (jane@university.edu)         │
│                                                  │
│ [If Link-based]                                 │
│ Reviewer Name: [_______________________]        │
│ Reviewer Email: [_______________________]       │
│ Affiliation: [_______________________]          │
│                                                  │
│ Review Deadline: [2025-12-31] 📅               │
│                                                  │
│ ☑ Send invitation email                        │
│                                                  │
│ Personal Message (optional):                    │
│ [_________________________________________]     │
│ [_________________________________________]     │
│                                                  │
│ [Cancel]              [Assign Reviewer]         │
└─────────────────────────────────────────────────┘
```

### Review Form Interface
```
┌─────────────────────────────────────────────────┐
│ Abstract Review: "Machine Learning..."          │
├─────────────────────────────────────────────────┤
│                                                  │
│ 📄 ABSTRACT DETAILS                            │
│ Title: Machine Learning in Healthcare           │
│ Authors: Dr. John Smith, Dr. Sarah Johnson      │
│ Submitted: December 1, 2025                     │
│ [View Full Abstract]                            │
│                                                  │
├─────────────────────────────────────────────────┤
│                                                  │
│ ⭐ EVALUATION CRITERIA                          │
│                                                  │
│ Quality:      ★★★★☆ (4/5)                     │
│ Originality:  ★★★★★ (5/5)                     │
│ Relevance:    ★★★★☆ (4/5)                     │
│ Clarity:      ★★★☆☆ (3/5)                     │
│                                                  │
│ Overall: 4.0/5 (Auto-calculated)                │
│                                                  │
├─────────────────────────────────────────────────┤
│                                                  │
│ 💬 REVIEW FEEDBACK                              │
│                                                  │
│ Detailed Comments (required): *                 │
│ [_________________________________________]     │
│ [_________________________________________]     │
│ [_________________________________________]     │
│                                                  │
│ Confidential Comments (admin only):             │
│ [_________________________________________]     │
│                                                  │
│ Recommendation: *                               │
│ ◉ Accept                                        │
│ ○ Minor Revision                                │
│ ○ Major Revision                                │
│ ○ Reject                                        │
│                                                  │
├─────────────────────────────────────────────────┤
│                                                  │
│ [Save Draft]  [Submit Review]  [Decline Review] │
│                                                  │
└─────────────────────────────────────────────────┘
```

---

## 🔄 Integration Points

### With Existing Conference Module
1. **Conference Content Type**:
   - Add "Reviewers" field (entity reference, multiple, user)
   - Add "Review Assignment Mode" field (user/link/both)
   - Add "Review Criteria" field (paragraph/config entity)

2. **Abstract Webforms**:
   - Add webform handler for review assignment
   - Trigger review workflow on submission
   - Display review status in submission view

3. **Admin Dashboard**:
   - Add "Abstract Reviews" section
   - Show pending review count
   - Link to assignment interface

### With Drupal Core
1. **User Roles**: "Reviewer" role with appropriate permissions
2. **Email System**: Use Drupal mail API
3. **Token System**: Integrate with Token module for email templates
4. **Views**: Create views for review listings

---

## 📝 Configuration Options

### Admin Settings Page
**Route**: `/admin/config/conference/review-settings`

**Settings**:
- Default review deadline (days)
- Automatic reminder schedule
- Minimum reviewers per abstract
- Maximum reviewers per abstract
- Review criteria customization
- Email template customization
- Token expiry duration
- Enable/disable anonymous reviews
- Review visibility settings

---

## 🎯 Next Steps

1. **Review and Approve Plan** ✅
2. **Create Git Branch**: `feature/abstract-review-system`
3. **Start Phase 1**: Database schema and service layer
4. **Daily Standups**: Track progress and blockers
5. **Iterative Development**: Build → Test → Refine
6. **User Feedback**: Gather feedback from stakeholders

---

## 💡 Future Enhancements (v2.0)

1. **AI-Assisted Review**: Suggest ratings based on content analysis
2. **Plagiarism Detection**: Integrate with plagiarism checking services
3. **Reviewer Matching**: Auto-suggest reviewers based on expertise
4. **Review Conflicts**: Detect and manage conflicts of interest
5. **Blind Review**: Double-blind review option
6. **Review Discussion**: Allow reviewer discussion forum
7. **Mobile App**: Native mobile app for reviewers
8. **Integration**: Connect with external review platforms

---

**Document Version**: 1.0  
**Created**: December 6, 2025  
**Status**: ✅ Ready for Implementation
