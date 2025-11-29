# Conference Management System - Complete Review & Implementation Plan

**Module:** avt_conference  
**Review Date:** November 29, 2025  
**Status:** In Progress  

---

## 📋 Table of Contents

1. [Executive Summary](#executive-summary)
2. [Current Implementation Status](#current-implementation-status)
3. [Required Features Analysis](#required-features-analysis)
4. [Role Architecture Plan](#role-architecture-plan)
5. [What Needs to be Implemented](#what-needs-to-be-implemented)
6. [What Needs to be Removed](#what-needs-to-be-removed)
7. [Implementation Roadmap](#implementation-roadmap)
8. [Database Schema Updates](#database-schema-updates)

---

## Executive Summary

### Current State
The `avt_conference` module is currently a **hybrid system** that contains:
- ✅ Core conference management features (conferences, speakers, sessions)
- ✅ Role-based dashboards (Admin, Organizer, Committee, Reviewer, Speaker, Participant)
- ✅ Webform-based registration and abstract submission system
- ❌ **Unwanted:** Job application functionality (copied from iist_internship)
- ❌ **Unwanted:** Candidate-related code and references
- ⚠️ **Incomplete:** Payment gateway integration
- ⚠️ **Incomplete:** Complete paper review workflow
- ⚠️ **Incomplete:** Session scheduling and management
- ⚠️ **Incomplete:** Post-conference activities (certificates, feedback)

### Target State
A **pure conference management system** with:
- Conference setup and lifecycle management
- Call for papers and abstract submission
- Multi-stage review process
- Registration with payment integration
- Session scheduling and management
- Attendee management (arrival/departure, accommodation, travel support)
- Post-conference activities (feedback, certificates, reports)

---

## Current Implementation Status

### ✅ Implemented Features

#### 1. Conference Management
- **Status:** ✅ Fully Implemented
- **Content Type:** `conference`
- **Fields Available:**
  - Basic info (title, description, dates, venue)
  - Conference status (upcoming/ongoing/completed)
  - Registration form reference
  - Abstract submission form reference
  - Travel form reference
- **Controllers:**
  - `ConferenceAdminController` - Admin dashboard
  - `ConferenceContentTypesController` - Content type management
  - `ConferenceGuideController` - Documentation
  - `ConferenceWebformsController` - Form setup guides

#### 2. Role-Based Dashboards
- **Status:** ✅ Fully Implemented
- **Dashboards Available:**
  - `/admin/conference` - Administrator
  - `/organizer/conference-dashboard` - Organizer
  - `/committee/conference-dashboard` - Committee
  - `/reviewer/conference-dashboard` - Reviewer
  - `/speaker/conference-dashboard` - Speaker
  - `/participant/conference-dashboard` - Participant
  - `/conference/dashboard` - Generic user dashboard

#### 3. Registration System
- **Status:** ✅ Partially Implemented
- **What Works:**
  - Webform-based registration
  - Conference-specific registration forms
  - Registration form linking to conferences
  - Basic submission tracking
- **What's Missing:**
  - Payment gateway integration
  - Payment proof verification workflow
  - Confirmation email generation
  - Registration reports

#### 4. Abstract Submission
- **Status:** ✅ Partially Implemented
- **What Works:**
  - Webform-based abstract submission
  - Conference-specific abstract forms
  - Reviewer dashboard for viewing abstracts
- **What's Missing:**
  - Complete paper assignment workflow
  - Reviewer evaluation forms
  - Decision notification system
  - Revision request handling
  - Final submission confirmation

#### 5. Speaker Management
- **Status:** ✅ Basic Implementation
- **Content Type:** `conference_speaker`
- **Dashboard:** Available at `/speaker/conference-dashboard`
- **What's Missing:**
  - Session assignment interface
  - Presentation material upload
  - Speaker profile management

#### 6. Session Management
- **Status:** ❌ Not Implemented
- **Missing:**
  - Session content type
  - Session scheduling interface
  - Paper/abstract to session assignment
  - Session chair/moderator assignment
  - Time slot management

### ❌ Not Implemented Features

#### 1. Call for Papers System
- Public announcement page
- Submission guidelines management
- Topic/theme management
- Deadline management with notifications
- Submission portal customization

#### 2. Complete Review Workflow
- Paper assignment to reviewers (automatic/manual)
- Review form with evaluation criteria
- Reviewer scoring system
- Decision-making interface
- Author notification system
- Revision request workflow

#### 3. Payment Gateway Integration
- Payment gateway setup (Razorpay, PayPal, Stripe)
- Registration fee handling
- Payment confirmation workflow
- Payment receipt generation
- Payment status tracking

#### 4. Attendee Management
- **Arrival/Departure Details:** Form and tracking
- **Travel Support Form:** Application and approval workflow
- **Student Form:** Special student registration form
- **Accommodation Booking:** Room allocation and management
- **Poster Upload:** For poster presentations
- **QR Code Generation:** For check-in

#### 5. Email Notification System
- **Status:** ⚠️ Partial (depends on avt_communication module)
- **Missing Templates:**
  - Registration confirmation
  - Payment confirmation
  - Abstract acceptance/rejection
  - Reviewer assignment notification
  - Session scheduling notification
  - Deadline reminders
  - Certificate delivery

#### 6. Session Scheduling
- Create sessions (technical, workshops, keynotes)
- Assign papers to sessions
- Assign moderators/chairs
- Time slot allocation
- Venue assignment
- Schedule publication

#### 7. Conference Day Management
- On-site check-in system
- QR code scanning
- Badge generation
- Session time tracking
- Speaker announcements

#### 8. Post-Conference Activities
- Feedback collection forms
- Certificate generation
- Post-event reports
- Content sharing portal
- Session recordings access

### 🗑️ Code to Remove (Job/Candidate Related)

#### Files to Remove Completely:
1. **`src/Controller/JobApplicationController.php`** - Entire file
2. **`src/Service/JobService.php`** - Entire file
3. **`src/Service/ApplicationTrackerService.php`** - Entire file

#### Routes to Remove:
```yaml
# From avt_conference.routing.yml
avt_conference.job_details
avt_conference.apply_job
```

#### Template References to Remove:
- `templates/user-dashboard.html.twig` - Remove job/application references
- `templates/job-details.html.twig` - Remove entirely if exists

#### Event Subscriber to Update:
- `src/EventSubscriber/WebformSubmissionCheckSubscriber.php` - Remove job application checks

---

## Required Features Analysis

### Feature Breakdown by Your Requirements

#### 1. Conference Setup ✅ (70% Complete)
**Current Status:**
- ✅ Conference content type exists
- ✅ Basic fields (name, dates, venue)
- ✅ Status management
- ❌ Payment gateway setup interface
- ⚠️ Session setup (partially - content type exists but no management interface)
- ⚠️ Theme management
- ⚠️ Menu management for conference page

**Needs:**
- Conference theme/track taxonomy
- Payment gateway configuration form
- Session creation and management interface
- Conference page menu builder

#### 2. Call for Papers ❌ (0% Complete)
**Current Status:**
- ❌ No announcement system
- ❌ No submission portal customization
- ✅ Abstract submission works via webforms

**Needs:**
- Call for Papers content type or page
- Submission guidelines field
- Topics of interest management
- Deadline management system
- Public-facing submission portal

#### 3. Review Process ⚠️ (40% Complete)
**Current Status:**
- ✅ Reviewer dashboard exists
- ✅ Can view submissions
- ❌ No assignment workflow
- ❌ No evaluation form
- ❌ No decision interface
- ❌ No notification system

**Needs:**
- Paper assignment interface (automatic/manual)
- Review evaluation form with criteria
- Scoring system
- Decision-making workflow
- Author notification system

#### 4. Paper Revision & Final Submission ❌ (0% Complete)
**Needs:**
- Revision request system
- Revised submission upload
- Version tracking
- Final confirmation workflow
- Author detail finalization

#### 5. Session Scheduling ⚠️ (20% Complete)
**Current Status:**
- ✅ Session content type exists
- ❌ No scheduling interface
- ❌ No paper assignment to sessions
- ❌ No chair assignment

**Needs:**
- Session scheduling interface
- Time slot management
- Venue/room assignment
- Paper to session linking
- Chair/moderator assignment

#### 6. Registration Process ⚠️ (50% Complete)
**Current Status:**
- ✅ Attendee registration works
- ✅ Webform-based system
- ❌ Payment gateway not integrated
- ❌ Missing arrival/departure details
- ❌ Missing travel support form
- ❌ Missing student form
- ❌ Missing accommodation booking
- ❌ Missing poster upload
- ❌ No confirmation email
- ❌ No reports

**Needs:**
- Payment gateway integration (Razorpay/PayPal/Stripe)
- Additional forms:
  - Arrival/Departure details
  - Travel support application
  - Student registration form
  - Accommodation booking
  - Poster upload form
- Automated confirmation emails
- Comprehensive reports
- QR code generation

#### 7. Conference Communication ⚠️ (30% Complete)
**Current Status:**
- ⚠️ Depends on avt_communication module
- ❌ No email templates
- ❌ No reminder system

**Needs:**
- Email notification templates
- Automated reminder system
- Deadline notifications
- Session change notifications

#### 8. Conference Day ❌ (0% Complete)
**Needs:**
- Session management interface
- On-site check-in system
- QR code scanning
- Badge printing
- Time tracking
- Speaker announcement system

#### 9. Post-Conference Activities ❌ (0% Complete)
**Needs:**
- Feedback collection system
- Certificate generation
- Attendance tracking for certificates
- Analytics and reports
- Content sharing portal
- Session recording access

---

## Role Architecture Plan

### Recommended Roles

Based on your requirements and best practices, here are the essential roles:

#### 1. **Conference Administrator** (Existing: Administrator)
- **Purpose:** Full system access
- **Permissions:**
  - Administer all content
  - Configure system settings
  - Manage all conferences
  - Access all dashboards
  - Generate reports
  - Manage users and roles

#### 2. **Conference Organizer** (Existing: Organizer - ✅ Keep)
- **Purpose:** Manage specific conferences
- **Permissions:**
  - Create/edit conferences
  - Manage conference settings
  - Assign reviewers and committee
  - Make final paper decisions
  - Schedule sessions
  - Generate conference reports
  - Configure payment settings
  - Manage attendees
- **Dashboard:** `/organizer/conference-dashboard`

#### 3. **Reviewer** (Existing: Reviewer - ✅ Keep)
- **Purpose:** Evaluate paper submissions
- **Permissions:**
  - View assigned papers
  - Submit reviews and ratings
  - Provide feedback
  - Track review status
- **Dashboard:** `/reviewer/conference-dashboard`

#### 4. **Participant** (Existing: Participant - ✅ Keep, replaces "Candidate")
- **Purpose:** Attend conference, submit papers
- **Permissions:**
  - Register for conference
  - Submit abstracts/papers
  - View submission status
  - Upload payment proof
  - Request travel support
  - Book accommodation
  - Upload posters
  - Access personal dashboard
- **Dashboard:** `/participant/conference-dashboard`

#### 5. **Session Chair/Moderator** (New - Optional, can use existing roles)
- **Purpose:** Manage conference sessions
- **Permissions:**
  - View assigned sessions
  - Manage session timing
  - Introduce speakers
  - Track attendance
- **Note:** This could be a permission added to Organizer or Committee role

### Roles to Remove or Consolidate

#### ❌ Remove: Candidate Role
- **Reason:** This is for job applications, not conference management
- **Replace with:** Participant role (already exists)

#### ⚠️ Review: Committee Role (Existing: Committee)
- **Current Purpose:** Review submissions
- **Recommendation:** Keep but clarify purpose
- **Suggested Purpose:** Registration verification, general conference coordination
- **Alternative:** Merge with Reviewer or Organizer based on actual needs

#### ⚠️ Review: Speaker Role (Existing: Speaker)
- **Current Purpose:** Manage presentations
- **Recommendation:** Keep as separate role OR make it a flag on Participant
- **Suggested Approach:** A Participant whose paper is accepted becomes a Speaker

### Final Role Structure

```
Administrator
└── Conference Admin (full access)

Conference Staff
├── Organizer (conference management)
└── Reviewer (paper evaluation)

Conference Attendees
└── Participant (registration, submission, attendance)
    └── Speaker (flag: accepted paper presenter)
```

---

## What Needs to be Implemented

### Phase 1: Core Conference Features (High Priority)

#### 1.1 Conference Setup Enhancements
- [ ] **Conference themes/tracks taxonomy**
  - Create taxonomy vocabulary
  - Add to conference content type
  - Allow selection during abstract submission
- [ ] **Payment gateway configuration**
  - Create payment gateway config entity
  - Support multiple gateways (Razorpay, PayPal, Stripe)
  - Link to conferences
- [ ] **Important deadlines management**
  - Abstract submission deadline
  - Registration deadline
  - Payment deadline
  - Camera-ready submission deadline
- [ ] **Conference menu builder**
  - Custom menu for each conference
  - Auto-generate navigation
  - Links to forms, schedule, etc.

#### 1.2 Call for Papers System
- [ ] **Call for Papers content type or page builder**
  - Announcement text
  - Submission guidelines
  - Topics of interest
  - Important dates
  - Submission process
  - Contact information
- [ ] **Public announcement page**
  - Display CFP information
  - Link to submission forms
  - Countdown to deadlines
- [ ] **Submission portal customization**
  - Custom fields per conference
  - File upload requirements
  - Format guidelines

#### 1.3 Enhanced Review Process
- [ ] **Paper assignment system**
  - Manual assignment interface
  - Automatic assignment (round-robin, expertise-based)
  - Workload balancing
- [ ] **Review evaluation form**
  - Configurable criteria (originality, relevance, clarity, etc.)
  - Rating scale (1-5 or 1-10)
  - Comments field
  - Recommendation (accept/reject/revise)
- [ ] **Decision-making interface**
  - Aggregate reviewer scores
  - Final decision workflow
  - Bulk operations
- [ ] **Notification system**
  - Email to authors on decision
  - Email to reviewers on assignment
  - Reviewer reminder emails

#### 1.4 Paper Revision Workflow
- [ ] **Revision request system**
  - Track revision requests
  - Set revision deadlines
  - Version history
- [ ] **Revised submission handling**
  - File upload for revisions
  - Compare versions
  - Re-review workflow
- [ ] **Final submission confirmation**
  - Camera-ready submission
  - Copyright forms
  - Author details finalization
  - Presentation format selection

### Phase 2: Registration Enhancements (High Priority)

#### 2.1 Payment Gateway Integration
- [ ] **Payment gateway module/service**
  - Razorpay integration
  - PayPal integration
  - Stripe integration
  - Payment status tracking
- [ ] **Payment handling workflow**
  - Generate payment link
  - Track payment status
  - Send confirmation
  - Generate receipt
- [ ] **Payment proof verification** (for offline payments)
  - Upload payment proof
  - Admin verification interface
  - Approval/rejection workflow

#### 2.2 Additional Registration Forms
- [ ] **Arrival/Departure Details Form**
  - Arrival date/time
  - Departure date/time
  - Travel mode
  - Flight/train details
- [ ] **Travel Support Form**
  - Eligibility criteria
  - Travel expense estimate
  - Approval workflow
  - Grant amount
- [ ] **Student Registration Form**
  - Student ID proof
  - Institution verification
  - Supervisor details
  - Special student rates
- [ ] **Accommodation Booking**
  - Room preferences
  - Check-in/out dates
  - Room allocation system
  - Roommate requests
- [ ] **Poster Upload Form**
  - For poster presentations
  - File format validation
  - Size requirements
  - Display schedule

#### 2.3 Registration Reports
- [ ] **Registered participants report**
  - Export to CSV/Excel
  - Filter by category
  - Search functionality
- [ ] **Payment status report**
  - Paid/pending/failed
  - Amount collected
  - Outstanding payments
- [ ] **Arrival/departure report**
  - For logistics planning
  - Transportation arrangement
- [ ] **Accommodation report**
  - Room allocation
  - Occupancy status
- [ ] **Travel support report**
  - Applications received
  - Approved/rejected
  - Total grant amount

### Phase 3: Session Management (Medium Priority)

#### 3.1 Session Creation & Scheduling
- [ ] **Session creation interface**
  - Session types (technical, workshop, keynote, panel)
  - Session title and description
  - Track/theme assignment
- [ ] **Session scheduling**
  - Time slot allocation
  - Venue/room assignment
  - Duration management
  - Break scheduling
- [ ] **Paper to session assignment**
  - Assign accepted papers to sessions
  - Presentation order
  - Presentation duration
- [ ] **Chair/moderator assignment**
  - Assign session chairs
  - Moderator responsibilities
  - Session management permissions

#### 3.2 Schedule Publication
- [ ] **Public schedule page**
  - Grid/list view
  - Filter by track/day
  - Search papers
  - Speaker information
- [ ] **Personalized schedule**
  - Participants mark favorite sessions
  - Export to calendar (iCal)
  - Reminder notifications

### Phase 4: Conference Day Features (Medium Priority)

#### 4.1 Check-in System
- [ ] **QR code generation**
  - Generate unique QR for each participant
  - Include in confirmation email
- [ ] **QR code scanning**
  - Mobile-friendly check-in interface
  - Track attendance
  - Badge printing integration
- [ ] **Badge generation**
  - Participant info
  - Conference logo
  - QR code
  - Role identification

#### 4.2 Session Management
- [ ] **Session time tracking**
  - Start/end time logging
  - Overrun alerts
- [ ] **Speaker announcements**
  - Display current session
  - Upcoming sessions
  - Venue information

### Phase 5: Post-Conference Activities (Low Priority)

#### 5.1 Feedback Collection
- [ ] **Feedback forms**
  - Overall conference feedback
  - Session-specific feedback
  - Speaker ratings
- [ ] **Feedback analysis**
  - Aggregate ratings
  - Common themes
  - Reports for organizers

#### 5.2 Certificate Generation
- [ ] **Attendance tracking**
  - Check-in records
  - Session attendance
  - Minimum attendance requirement
- [ ] **Certificate templates**
  - Participant certificate
  - Presenter certificate
  - Reviewer certificate
- [ ] **Automated generation**
  - Generate based on attendance
  - Email delivery
  - Download portal

#### 5.3 Post-Event Reports & Analytics
- [ ] **Comprehensive analytics**
  - Total registrations
  - Attendance by day/session
  - Abstract submission stats
  - Acceptance rate
  - Revenue collected
- [ ] **Content sharing portal**
  - Upload presentation slides
  - Session recordings
  - Photo gallery
  - Proceedings download

---

## What Needs to be Removed

### Files to Delete

#### 1. Controllers
```
src/Controller/JobApplicationController.php
```

#### 2. Services
```
src/Service/JobService.php
src/Service/ApplicationTrackerService.php
```

#### 3. Templates (if they exist)
```
templates/job-details.html.twig
templates/job-application.html.twig
```

### Code to Remove from Existing Files

#### 1. avt_conference.routing.yml
Remove these routes:
```yaml
avt_conference.job_details
avt_conference.apply_job
```

#### 2. avt_conference.services.yml
Remove these service definitions:
```yaml
avt_conference.job_service
avt_conference.application_tracker
```

#### 3. templates/user-dashboard.html.twig
Remove:
- `available_jobs` variable references
- `recent_applications` variable references
- Job-related sections
- Application tracking sections

#### 4. src/EventSubscriber/WebformSubmissionCheckSubscriber.php
Remove:
- Job application webform checks
- Lines checking for `/form/job-application`

#### 5. src/Controller/UserDashboardController.php
Remove:
- Job service injection
- Job data fetching
- Available jobs in render array

### Database Tables (if exist)
```sql
-- Check if these exist and drop if they do
DROP TABLE IF EXISTS user_job_applications;
```

---

## Implementation Roadmap

### Sprint 1: Cleanup & Foundation (Week 1)
**Goal:** Remove unnecessary code, establish clean foundation

1. [ ] Remove all job/candidate related code
2. [ ] Update documentation
3. [ ] Clean up routing
4. [ ] Remove unused templates
5. [ ] Clear cache and verify system

### Sprint 2: Payment Integration (Week 1-2)
**Goal:** Implement payment gateway

1. [ ] Research and select payment gateway(s)
2. [ ] Install payment gateway module
3. [ ] Configure payment settings
4. [ ] Integrate with registration form
5. [ ] Test payment workflow
6. [ ] Add payment reports

### Sprint 3: Enhanced Registration (Week 2-3)
**Goal:** Complete registration system

1. [ ] Create arrival/departure form
2. [ ] Create travel support form
3. [ ] Create student registration form
4. [ ] Create accommodation booking form
5. [ ] Create poster upload form
6. [ ] Implement registration reports
7. [ ] Setup confirmation emails

### Sprint 4: Call for Papers (Week 3-4)
**Goal:** Implement CFP system

1. [ ] Design CFP content structure
2. [ ] Create CFP page builder
3. [ ] Add submission guidelines management
4. [ ] Implement topics/themes management
5. [ ] Setup deadline notifications
6. [ ] Create public announcement page

### Sprint 5: Complete Review Workflow (Week 4-5)
**Goal:** Full paper review system

1. [ ] Design paper assignment interface
2. [ ] Implement automatic assignment logic
3. [ ] Create review evaluation form
4. [ ] Build decision-making interface
5. [ ] Setup reviewer notifications
6. [ ] Add bulk operations
7. [ ] Test complete workflow

### Sprint 6: Session Management (Week 5-6)
**Goal:** Session scheduling system

1. [ ] Enhance session content type
2. [ ] Create session scheduling interface
3. [ ] Implement paper-to-session assignment
4. [ ] Add chair/moderator assignment
5. [ ] Build public schedule page
6. [ ] Add personalized schedule features

### Sprint 7: Conference Day Features (Week 6-7)
**Goal:** On-site management

1. [ ] Implement QR code generation
2. [ ] Create check-in interface
3. [ ] Design badge templates
4. [ ] Build session tracking
5. [ ] Add speaker announcement system

### Sprint 8: Post-Conference (Week 7-8)
**Goal:** Feedback and certificates

1. [ ] Create feedback forms
2. [ ] Implement certificate generation
3. [ ] Build analytics dashboard
4. [ ] Create content sharing portal
5. [ ] Setup post-event reports

### Sprint 9: Polish & Testing (Week 8)
**Goal:** Final touches

1. [ ] Comprehensive testing
2. [ ] Bug fixes
3. [ ] Performance optimization
4. [ ] Documentation updates
5. [ ] User training materials

---

## Database Schema Updates

### New Tables Needed

#### 1. conference_sessions
```sql
CREATE TABLE conference_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conference_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  session_type VARCHAR(50), -- technical, workshop, keynote, panel
  track VARCHAR(100),
  start_time DATETIME,
  end_time DATETIME,
  venue VARCHAR(255),
  chair_user_id INT,
  moderator_user_id INT,
  status VARCHAR(50), -- scheduled, ongoing, completed, cancelled
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_conference (conference_id),
  INDEX idx_time (start_time, end_time)
);
```

#### 2. paper_assignments
```sql
CREATE TABLE paper_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  submission_id INT NOT NULL,
  reviewer_user_id INT NOT NULL,
  assigned_date DATETIME,
  due_date DATETIME,
  status VARCHAR(50), -- assigned, in_review, completed
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_submission (submission_id),
  INDEX idx_reviewer (reviewer_user_id)
);
```

#### 3. paper_reviews
```sql
CREATE TABLE paper_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  submission_id INT NOT NULL,
  reviewer_user_id INT NOT NULL,
  originality_score INT, -- 1-5
  relevance_score INT,
  clarity_score INT,
  methodology_score INT,
  overall_score DECIMAL(3,2),
  comments TEXT,
  recommendation VARCHAR(50), -- accept, reject, revise
  review_date DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_assignment (assignment_id),
  INDEX idx_submission (submission_id)
);
```

#### 4. payment_transactions
```sql
CREATE TABLE payment_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  registration_id INT NOT NULL,
  user_id INT NOT NULL,
  conference_id INT NOT NULL,
  amount DECIMAL(10,2),
  currency VARCHAR(3) DEFAULT 'INR',
  payment_method VARCHAR(50), -- razorpay, paypal, stripe, offline
  transaction_id VARCHAR(255),
  status VARCHAR(50), -- pending, success, failed, refunded
  payment_date DATETIME,
  payment_proof_file INT, -- file entity ID
  verified_by INT, -- admin user ID
  verification_date DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_registration (registration_id),
  INDEX idx_user (user_id),
  INDEX idx_conference (conference_id),
  INDEX idx_status (status)
);
```

#### 5. conference_attendance
```sql
CREATE TABLE conference_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  conference_id INT NOT NULL,
  session_id INT,
  check_in_time DATETIME,
  check_out_time DATETIME,
  qr_code VARCHAR(255) UNIQUE,
  badge_generated BOOLEAN DEFAULT FALSE,
  certificate_generated BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  INDEX idx_conference (conference_id),
  INDEX idx_session (session_id),
  INDEX idx_qr (qr_code)
);
```

#### 6. conference_certificates
```sql
CREATE TABLE conference_certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  conference_id INT NOT NULL,
  certificate_type VARCHAR(50), -- participant, presenter, reviewer, organizer
  certificate_file INT, -- file entity ID
  generated_date DATETIME,
  sent_date DATETIME,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  INDEX idx_conference (conference_id)
);
```

### Tables to Remove

```sql
-- Drop job-related tables if they exist
DROP TABLE IF EXISTS user_job_applications;
DROP TABLE IF EXISTS job_application_tracking;
```

---

## Documentation Updates Needed

### 1. Update CONFERENCE_SETUP_GUIDE.md
- Remove job/candidate references
- Add payment gateway setup
- Add complete registration workflow
- Add session scheduling guide
- Add conference day procedures

### 2. Update ROLES_AND_PERMISSIONS.md
- Remove Candidate role
- Clarify Participant role
- Update permission matrices
- Add session chair permissions (if separate role)

### 3. Create New Documentation
- **PAYMENT_GATEWAY_SETUP.md** - Payment integration guide
- **REVIEW_WORKFLOW_GUIDE.md** - Complete review process documentation
- **SESSION_MANAGEMENT_GUIDE.md** - Session scheduling and management
- **CONFERENCE_DAY_OPERATIONS.md** - On-site management procedures
- **POST_CONFERENCE_GUIDE.md** - Feedback, certificates, reports

### 4. Update README.md
- Remove job application references
- Add new feature documentation
- Update architecture diagrams
- Add workflow diagrams for each phase

---

## Success Criteria

### System is Complete When:

- [ ] No job/candidate code remains
- [ ] Payment gateway fully integrated and tested
- [ ] All registration forms implemented and working
- [ ] Complete paper review workflow functional
- [ ] Session scheduling interface operational
- [ ] QR code check-in system working
- [ ] Certificate generation automated
- [ ] All reports generating correctly
- [ ] Email notifications sending properly
- [ ] Documentation updated and accurate
- [ ] User roles clearly defined and enforced
- [ ] System tested end-to-end for a complete conference lifecycle

---

## Next Steps

1. **Approve this plan** - Review and confirm the approach
2. **Prioritize features** - Decide which sprints are most critical
3. **Begin Sprint 1** - Clean up unnecessary code
4. **Setup development environment** - Prepare for implementation
5. **Create detailed tickets** - Break down each sprint into tasks

---

**Document Version:** 1.0  
**Last Updated:** November 29, 2025  
**Status:** Pending Approval
