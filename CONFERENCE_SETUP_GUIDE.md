# AVT Conference Management System - Complete Setup Guide

**Version:** 1.0.0  
**Last Updated:** November 29, 2025  
**Module:** avt_conference

## 📋 Table of Contents

1. [System Overview](#1-system-overview)
2. [Prerequisites](#2-prerequisites)
3. [Installation](#3-installation)
4. [System Architecture](#4-system-architecture)
5. [User Roles & Permissions](#5-user-roles--permissions)
6. [Content Types Setup](#6-content-types-setup)
7. [Webform Configuration](#7-webform-configuration)
8. [Role-Based Dashboards](#8-role-based-dashboards)
9. [Email Notification System](#9-email-notification-system)
10. [Multi-Stage Workflows](#10-multi-stage-workflows)
11. [Production Deployment](#11-production-deployment)
12. [Troubleshooting](#12-troubleshooting)

---

## 1. System Overview

### 🎯 Purpose
The AVT Conference Management System is a comprehensive Drupal module designed to manage academic conferences from registration to post-event activities. It provides role-based access control, multi-stage approval workflows, and automated email notifications.

### ✨ Key Features

- **Conference Management**: Create and manage multiple conferences
- **Registration System**: Online registration with verification
- **Abstract Submission**: Multi-stage peer review process
- **Payment Tracking**: Payment proof verification
- **Travel Management**: Travel assistance requests
- **Role-Based Dashboards**: Customized interfaces for each user role
- **Email Notifications**: Automated via AVT Communication Service
- **Reporting**: Comprehensive submission tracking and analytics

### 🏗️ Single Module Approach

**All functionality is consolidated in the `avt_conference` module**, making it:
- ✅ **Portable**: Easy to copy to other Drupal projects
- ✅ **Self-contained**: All dependencies bundled
- ✅ **Maintainable**: Single codebase to manage
- ✅ **Scalable**: Designed for multiple conferences

---

## 2. Prerequisites

### System Requirements

```yaml
Drupal: ^10 || ^11
PHP: >=8.0
Database: MySQL 5.7+ or MariaDB 10.3+
Memory: 256MB minimum (512MB recommended)
```

### Required Drupal Modules

```bash
# Core Modules
- node
- user
- taxonomy
- field
- datetime_range
- file
- image
- link
- options
- text
- telephone
- views
- menu_link_content

# Contrib Modules
- webform (required)
- avt_communication (for emails)
```

### Installation Command

```bash
composer require drupal/webform
drush en webform -y
```

---

## 3. Installation

### Step 1: Enable the Module

```bash
cd /path/to/drupal
drush en avt_conference -y
drush cr
```

### Step 2: Verify Installation

```bash
drush pml | grep avt_conference
```

Expected output:
```
AVT Conference | AVT Conference Management System | Enabled | 1.0.0
```

### Step 3: Configure Permissions

Navigate to `/admin/people/permissions` and assign permissions to roles:

| Permission | Admin | Organizer | Committee | Reviewer | Participant |
|------------|-------|-----------|-----------|----------|-------------|
| Access admin dashboard | ✅ | ❌ | ❌ | ❌ | ❌ |
| Access organizer dashboard | ✅ | ✅ | ❌ | ❌ | ❌ |
| Access committee dashboard | ✅ | ✅ | ✅ | ❌ | ❌ |
| Access reviewer dashboard | ✅ | ✅ | ❌ | ✅ | ❌ |
| Access participant dashboard | ✅ | ✅ | ✅ | ✅ | ✅ |
| Access user dashboard | ✅ | ✅ | ✅ | ✅ | ✅ |
| Track conference submissions | ✅ | ✅ | ✅ | ✅ | ✅ |
| Manage own profile | ✅ | ✅ | ✅ | ✅ | ✅ |

---

## 4. System Architecture

### 🔧 Module Structure

```
avt_conference/
├── src/
│   ├── Controller/
│   │   ├── ConferenceAdminController.php      # Admin dashboard
│   │   ├── ConferenceGuideController.php      # Documentation
│   │   ├── CommitteeDashboardController.php   # Committee interface
│   │   ├── OrganizerDashboardController.php   # Organizer interface
│   │   ├── ReviewerDashboardController.php    # Reviewer interface
│   │   ├── ParticipantDashboardController.php # Participant interface
│   │   ├── SpeakerDashboardController.php     # Speaker interface
│   │   ├── UserDashboardController.php        # General user dashboard
│   │   ├── JobApplicationController.php       # Job applications
│   │   └── ConferenceRegistrationController.php
│   ├── Service/
│   │   ├── ApplicationTrackerService.php      # Track submissions
│   │   ├── ConferenceService.php              # Conference operations
│   │   └── JobService.php                     # Job management
│   ├── EventSubscriber/
│   │   ├── WebformSubmissionCheckSubscriber.php
│   │   ├── ParticipantUserPageRedirectSubscriber.php
│   │   └── LogoutRedirectSubscriber.php
│   ├── Form/
│   │   ├── ProfileManagementForm.php
│   │   └── UserManagementSettingsForm.php
│   └── Plugin/
│       └── WebformHandler/
│           └── ConferenceEmailHandler.php     # Email notifications
├── templates/
│   ├── user-dashboard.html.twig
│   ├── conference-dashboard.html.twig
│   ├── job-details.html.twig
│   └── ...
├── css/
├── js/
└── avt_conference.info.yml
```

### 🎯 Design Philosophy

**Role-Based Dashboard Pattern** (inspired by avt_internship):

1. **Centralized Access Control**: Each role has dedicated controller and dashboard
2. **Single Source of Truth**: All data in one webform submission
3. **Field-Level Permissions**: Role-based access to form sections
4. **Clean Separation**: Controller → Service → Entity pattern
5. **Scalable**: Easy to add new roles or features

---

## 5. User Roles & Permissions

### 👥 Role Hierarchy

```
Administrator
    ├── Organizer (Conference Manager)
    │   ├── Committee (Registration Verifier)
    │   ├── Reviewer (Abstract Evaluator)
    │   └── Speaker (Presentation Manager)
    └── Participant (Attendee)
```

### 🎭 Role Responsibilities

#### Administrator
- **Dashboard**: `/admin/conference`
- **Permissions**: Full system access
- **Responsibilities**:
  - System configuration
  - Module management
  - All conference operations
  - User management
  - Reports and analytics

#### Organizer
- **Dashboard**: `/organizer/conference-dashboard`
- **Permissions**: Conference management
- **Responsibilities**:
  - Create conferences
  - Manage all submissions
  - Approve/reject registrations
  - Assign reviewers
  - Generate reports
  - Final decisions

#### Committee
- **Dashboard**: `/committee/conference-dashboard`
- **Permissions**: Registration verification
- **Responsibilities**:
  - Verify registration details
  - Check payment proofs
  - Approve/reject registrations
  - Add internal notes

#### Reviewer
- **Dashboard**: `/reviewer/conference-dashboard`
- **Permissions**: Abstract evaluation
- **Responsibilities**:
  - Review abstract submissions
  - Rate quality (1-5 scale)
  - Provide feedback
  - Recommend acceptance/rejection

#### Speaker
- **Dashboard**: `/speaker/conference-dashboard`
- **Permissions**: Presentation management
- **Responsibilities**:
  - View assigned sessions
  - Update presentation materials
  - Manage speaker profile

#### Participant
- **Dashboard**: `/participant/conference-dashboard`
- **Permissions**: Self-service
- **Responsibilities**:
  - Register for conferences
  - Submit abstracts
  - Upload payment proofs
  - Request travel assistance
  - View personal dashboard

---

## 6. Content Types Setup

### 📋 Conference Content Type

**Machine name**: `conference`

#### Fields Configuration

| Field Name | Machine Name | Type | Required | Description |
|------------|--------------|------|----------|-------------|
| Title | title | Text | ✅ | Conference name |
| Body | body | Text (formatted, long) | ❌ | Conference description |
| Conference Dates | field_conference_dates | Date range | ✅ | Start and end dates |
| Conference Status | field_conference_status | List (text) | ✅ | Upcoming/Ongoing/Past |
| Venue | field_venue | Text (plain) | ✅ | Location |
| Venue Address | field_venue_address | Address | ❌ | Full address |
| Conference Website | field_conference_website | Link | ❌ | Official URL |
| Registration Fee | field_registration_fee | Number (decimal) | ❌ | Fee amount |
| Registration Deadline | field_registration_deadline | Date | ✅ | Last date to register |
| Abstract Deadline | field_abstract_deadline | Date | ❌ | Last date for abstracts |
| Conference Image | field_conference_image | Image | ❌ | Banner/logo |
| Registration Form | field_registration_form | Entity reference (Webform) | ❌ | Link to registration webform |
| Abstract Form | field_abstract_submission_form | Entity reference (Webform) | ❌ | Link to abstract webform |
| Travel Form | field_travel_form | Entity reference (Webform) | ❌ | Link to travel request form |
| Organizer | field_organizer | Entity reference (User) | ❌ | Main organizer |

#### Status Options

```yaml
- upcoming: Upcoming
- ongoing: Ongoing  
- completed: Completed
- cancelled: Cancelled
```

### 🎤 Conference Speaker Content Type

**Machine name**: `conference_speaker`

#### Fields Configuration

| Field Name | Machine Name | Type | Required |
|------------|--------------|------|----------|
| Title | title | Text | ✅ |
| Body | body | Text (formatted, long) | ❌ |
| Speaker Conference | field_speaker_conference | Entity reference (Node: Conference) | ✅ |
| Speaker Category | field_speaker_category | Taxonomy term | ❌ |
| Session Title | field_session_title | Text (plain) | ❌ |
| Session DateTime | field_session_datetime | Date with time | ❌ |
| Session Duration | field_session_duration | Number (integer) | ❌ |
| Speaker Photo | field_speaker_photo | Image | ❌ |
| Contact Email | field_contact_email | Email | ❌ |
| Organization | field_organization | Text (plain) | ❌ |
| Position/Title | field_position | Text (plain) | ❌ |
| Bio | field_bio | Text (formatted, long) | ❌ |
| LinkedIn Profile | field_linkedin | Link | ❌ |
| Research Interests | field_research_interests | Text (plain, long) | ❌ |

### 🏛️ Conference Committee Content Type

**Machine name**: `conference_committee`

#### Fields Configuration

| Field Name | Machine Name | Type | Required |
|------------|--------------|------|----------|
| Title | title | Text | ✅ |
| Conference | field_committee_conference | Entity reference (Node: Conference) | ✅ |
| Role | field_committee_role | Taxonomy term | ✅ |
| Member Photo | field_committee_photo | Image | ❌ |
| Organization | field_organization | Text (plain) | ❌ |
| Position | field_position | Text (plain) | ❌ |
| Bio | field_bio | Text (formatted) | ❌ |
| Email | field_email | Email | ❌ |
| Phone | field_phone | Telephone | ❌ |
| Display Order | field_display_order | Number (integer) | ❌ |

---

## 7. Webform Configuration

### 📝 Single Webform Approach

**Key Concept**: Use ONE webform per process with role-based sections

#### Benefits:
- ✅ Single source of truth
- ✅ Complete audit trail
- ✅ Field-level access control
- ✅ Simplified management
- ✅ Better user experience

### 🎯 Conference Registration Webform

**Machine name**: `conference_registration`

#### Section 1: Participant Information (All Users)

```yaml
- first_name: Text (required)
- last_name: Text (required)
- email: Email (required)
- phone: Telephone
- organization: Text
- position: Text
- academic_level: Select (Student/Postdoc/Faculty/Industry)
- dietary_requirements: Textarea
- special_needs: Textarea
```

#### Section 2: Committee Verification (Committee/Organizer Only)

```yaml
Access Control:
  '#access_create_roles': []
  '#access_update_roles': ['committee', 'organizer', 'administrator']

Fields:
- committee_status: Select (Pending/Approved/Rejected)
- committee_remarks: Textarea
- verification_date: Date
- verified_by: Hidden (auto-filled)
```

#### Section 3: Payment Processing (Organizer/Admin Only)

```yaml
Access Control:
  '#access_create_roles': []
  '#access_update_roles': ['organizer', 'administrator']

Fields:
- payment_status: Select (Pending/Verified/Failed)
- payment_amount: Number
- payment_date: Date
- transaction_id: Text
- payment_remarks: Textarea
```

### 📄 Abstract Submission Webform

**Machine name**: `abstract_submission`

#### Section 1: Author Information (All Users)

```yaml
- presenting_author: Text (required)
- author_email: Email (required)
- author_affiliation: Text (required)
- co_authors: Textarea
- correspondence_address: Address
```

#### Section 2: Abstract Details (All Users)

```yaml
- conference: Entity reference (required)
- abstract_title: Text (required)
- abstract_text: Textarea (required, max 500 words)
- keywords: Text (required)
- presentation_type: Select (Oral/Poster)
- research_area: Select
- file_upload: File (PDF only, max 5MB)
```

#### Section 3: Reviewer Assessment (Reviewers Only)

```yaml
Access Control:
  '#access_create_roles': []
  '#access_update_roles': ['reviewer', 'organizer', 'administrator']

Fields:
- review_status: Select (Under Review/Reviewed)
- reviewer_comments: Textarea (required)
- quality_rating: Number (1-5, required)
- originality_rating: Number (1-5)
- relevance_rating: Number (1-5)
- recommendation: Select (Accept/Minor Revision/Major Revision/Reject)
- reviewer_name: Hidden (auto-filled)
- review_date: Date (auto-filled)
```

#### Section 4: Committee Decision (Committee/Organizer Only)

```yaml
Access Control:
  '#access_create_roles': []
  '#access_update_roles': ['committee', 'organizer', 'administrator']

Fields:
- committee_status: Select (Accepted/Rejected/Waitlist)
- committee_remarks: Textarea
- session_assignment: Select (Session 1A/Session 2B/etc.)
- presentation_slot: DateTime
- final_decision_by: Hidden (auto-filled)
- decision_date: Date (auto-filled)
```

### 💳 Payment Proof Webform

**Machine name**: `payment_proof`

```yaml
Section 1: Payment Information (All Users):
- registration_reference: Text (required)
- payment_date: Date (required)
- payment_amount: Number (required)
- payment_method: Select (Bank Transfer/Credit Card/Online)
- transaction_id: Text (required)
- payment_proof: File (required, PDF/JPG)

Section 2: Verification (Organizer/Admin Only):
- verification_status: Select (Pending/Verified/Rejected)
- verification_remarks: Textarea
- verified_by: Hidden
- verification_date: Date
```

### ✈️ Travel Request Webform

**Machine name**: `travel_request`

```yaml
Section 1: Travel Information (All Users):
- traveler_name: Text (required)
- travel_from: Text (required)
- travel_to: Text (required)
- departure_date: Date (required)
- return_date: Date (required)
- travel_mode: Select (Flight/Train/Bus/Personal Vehicle)
- estimated_cost: Number
- justification: Textarea (required)
- supporting_documents: File

Section 2: Approval (Organizer/Admin Only):
- approval_status: Select (Pending/Approved/Rejected)
- approved_amount: Number
- approval_remarks: Textarea
- approved_by: Hidden
- approval_date: Date
```

---

## 8. Role-Based Dashboards

### 🎯 Dashboard Architecture (Inspired by avt_internship)

Each role has a dedicated controller following this pattern:

```php
Controller → Service → Entity Manager → Database
```

### 📊 Admin Dashboard

**URL**: `/admin/conference`  
**Controller**: `ConferenceAdminController`

#### Features:
- System overview statistics
- All conferences list
- All submissions (registrations, abstracts, payments, travel)
- User management
- Configuration access
- Reports and analytics

#### Code Structure:

```php
public function dashboard() {
  $build = [];
  
  // Get statistics
  $stats = [
    'total_conferences' => $this->getConferenceCount(),
    'active_conferences' => $this->getActiveConferences(),
    'total_registrations' => $this->getRegistrationCount(),
    'pending_approvals' => $this->getPendingApprovals(),
  ];
  
  // Render dashboard
  $build['stats'] = ['#theme' => 'admin_stats', '#stats' => $stats];
  $build['conferences'] = $this->getConferencesList();
  $build['recent_activity'] = $this->getRecentActivity();
  
  return $build;
}
```

### 👨‍💼 Organizer Dashboard

**URL**: `/organizer/conference-dashboard`  
**Controller**: `OrganizerDashboardController`

#### Features:
- Conferences managed by organizer
- All submissions for their conferences
- Approval workflows
- Reports for their conferences
- Email templates

### 👥 Committee Dashboard

**URL**: `/committee/conference-dashboard`  
**Controller**: `CommitteeDashboardController`

#### Features:
- Registration verifications assigned
- Payment proof reviews
- Internal notes and remarks
- Verification history

### 📝 Reviewer Dashboard

**URL**: `/reviewer/conference-dashboard`  
**Controller**: `ReviewerDashboardController`

#### Features:
- Abstracts assigned for review
- Review submission forms
- Rating and feedback interface
- Review history

### 🎤 Speaker Dashboard

**URL**: `/speaker/conference-dashboard`  
**Controller**: `SpeakerDashboardController`

#### Features:
- Assigned presentations
- Session schedule
- Presentation materials upload
- Speaker profile management

### 🎓 Participant Dashboard

**URL**: `/participant/conference-dashboard`  
**Controller**: `ParticipantDashboardController`

#### Features:
- My registrations
- My abstract submissions
- Payment status
- Travel requests
- Certificates and downloads

### 👤 General User Dashboard

**URL**: `/user/dashboard`  
**Controller**: `UserDashboardController`

#### Smart Routing Logic:

```php
public function dashboard() {
  $user = \Drupal\user\Entity\User::load($this->currentUser()->id());
  $roles = $user->getRoles();
  
  // Route based on primary role
  if (in_array('administrator', $roles)) {
    return $this->redirect('avt_conference.admin_dashboard');
  }
  elseif (in_array('organizer', $roles)) {
    return $this->redirect('avt_conference.organizer_dashboard');
  }
  elseif (in_array('committee', $roles)) {
    return $this->redirect('avt_conference.committee_dashboard');
  }
  elseif (in_array('reviewer', $roles)) {
    return $this->redirect('avt_conference.reviewer_dashboard');
  }
  elseif (in_array('speaker', $roles)) {
    return $this->redirect('avt_conference.speaker_dashboard');
  }
  else {
    return $this->redirect('avt_conference.participant_dashboard');
  }
}
```

---

## 9. Email Notification System

### 📧 AVT Communication Integration

The system uses **AVT Communication Service** for all emails.

#### Email Handler Configuration

**File**: `src/Plugin/WebformHandler/ConferenceEmailHandler.php`

```php
namespace Drupal\avt_conference\Plugin\WebformHandler;

use Drupal\webform\Plugin\WebformHandlerBase;

/**
 * @WebformHandler(
 *   id = "conference_email_handler",
 *   label = @Translation("Conference Email Notifications"),
 *   category = @Translation("Conference"),
 *   description = @Translation("Sends automated emails for conference events"),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_UNLIMITED,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 * )
 */
class ConferenceEmailHandler extends WebformHandlerBase {
  // Implementation
}
```

### 📬 Email Templates

#### Registration Confirmation

```
Subject: Conference Registration Confirmed - {conference_name}

Dear {first_name} {last_name},

Your registration for {conference_name} has been received successfully.

Registration Details:
- Conference: {conference_name}
- Dates: {conference_dates}
- Venue: {venue}
- Registration ID: {submission_id}

Next Steps:
1. Complete payment (if applicable)
2. Upload payment proof
3. Wait for verification

Thank you!

Conference Organizing Committee
```

#### Abstract Acceptance

```
Subject: Abstract Accepted - {conference_name}

Dear {author_name},

Congratulations! Your abstract "{abstract_title}" has been accepted for presentation at {conference_name}.

Presentation Details:
- Type: {presentation_type}
- Session: {session_assignment}
- Date/Time: {presentation_slot}

Please confirm your participation by {deadline}.

Best regards,
Scientific Committee
```

### 🔔 Notification Triggers

| Event | Recipient | Template |
|-------|-----------|----------|
| Registration submission | Participant | Registration received |
| Registration approved | Participant | Registration approved |
| Payment verified | Participant | Payment confirmed |
| Abstract submitted | Author | Abstract received |
| Abstract under review | Author | Review in progress |
| Abstract accepted | Author | Abstract accepted |
| Abstract rejected | Author | Abstract rejected |
| Travel request approved | Applicant | Travel approved |
| General announcement | All participants | Custom message |

### 🧪 Testing Emails

```bash
# Check email logs
lando drush watchdog:show --type=avt_communication

# Test email service
lando drush avt:test-email test@example.com

# Clear email queue
lando drush queue:run avt_communication_email_queue
```

---

## 10. Multi-Stage Workflows

### 🔄 Registration Workflow

```mermaid
graph LR
    A[Participant Submits] --> B[Status: Submitted]
    B --> C[Committee Reviews]
    C --> D{Approved?}
    D -->|Yes| E[Status: Approved]
    D -->|No| F[Status: Rejected]
    E --> G[Payment Verification]
    G --> H[Status: Confirmed]
    H --> I[Certificate Generated]
```

#### Status Progression:

1. **Submitted** → Initial submission
2. **Under Review** → Committee reviewing
3. **Approved** → Committee approved
4. **Payment Pending** → Awaiting payment
5. **Payment Verified** → Payment confirmed
6. **Confirmed** → Registration complete
7. **Cancelled** → Cancelled by user/admin

### 📄 Abstract Review Workflow

```mermaid
graph TD
    A[Author Submits] --> B[Reviewer Assigned]
    B --> C[Reviewer Evaluates]
    C --> D{Rating}
    D -->|High| E[Committee: Accept]
    D -->|Medium| F[Committee: Review]
    D -->|Low| G[Committee: Reject]
    F --> H{Final Decision}
    H -->|Accept| E
    H -->|Reject| G
    E --> I[Author Notified: Accepted]
    G --> J[Author Notified: Rejected]
```

#### Review Stages:

1. **Submitted** → Author submits
2. **Assigned** → Reviewer assigned
3. **Under Review** → Reviewer evaluating
4. **Reviewed** → Reviewer completed
5. **Committee Review** → Final review
6. **Accepted** → Approved for presentation
7. **Rejected** → Not accepted

---

## 11. Production Deployment

### 🚀 Pre-Launch Checklist

#### Configuration

- [ ] Enable caching (`/admin/config/development/performance`)
- [ ] Configure SMTP email (`/admin/config/system/smtp`)
- [ ] Set up cron jobs
- [ ] Configure backup schedule
- [ ] Enable security updates
- [ ] Review permission settings

#### Content

- [ ] Create test conference
- [ ] Test all webforms
- [ ] Verify email templates
- [ ] Test all user roles
- [ ] Check dashboard access
- [ ] Verify file uploads work

#### Security

- [ ] Update all modules
- [ ] Run security review
- [ ] Configure firewall rules
- [ ] Enable SSL/HTTPS
- [ ] Set strong passwords
- [ ] Enable two-factor auth (if available)

### 📦 Deployment Commands

```bash
# 1. Backup database
lando drush sql:dump > backup_$(date +%Y%m%d).sql

# 2. Update code
git pull origin main

# 3. Update dependencies
composer install --no-dev --optimize-autoloader

# 4. Run updates
lando drush updb -y

# 5. Import configuration (if using config management)
lando drush cim -y

# 6. Clear cache
lando drush cr

# 7. Check for security updates
lando drush pm:security

# 8. Verify status
lando drush status
```

### 🔒 Production Settings

**File**: `settings.php`

```php
// Disable development modules
$config['system.performance']['css']['preprocess'] = TRUE;
$config['system.performance']['js']['preprocess'] = TRUE;

// Error logging
$config['system.logging']['error_level'] = 'hide';

// Trusted host patterns
$settings['trusted_host_patterns'] = [
  '^example\.com$',
  '^.+\.example\.com$',
];

// File system
$settings['file_private_path'] = '../private';
$settings['file_temp_path'] = '/tmp';
```

---

## 12. Troubleshooting

### ❌ Common Issues

#### Issue: Role-Based Sections Not Visible

**Symptoms:**
- Reviewer cannot see review section
- Committee cannot see verification fields

**Solutions:**
1. Clear cache: `lando drush cr`
2. Verify user has correct role: `/admin/people`
3. Check webform field access settings
4. Ensure `#access_update_roles` is set correctly

#### Issue: Emails Not Sending

**Symptoms:**
- No email received after submission
- Email queue growing

**Solutions:**
1. Check AVT Communication status
2. Verify SMTP configuration
3. Check logs: `lando drush watchdog:show --type=avt_communication`
4. Test email: `lando drush avt:test-email`
5. Run email queue: `lando drush queue:run`

#### Issue: Dashboard Access Denied

**Symptoms:**
- 403 error on dashboard
- Redirect loop

**Solutions:**
1. Verify user role assignment
2. Check permissions: `/admin/people/permissions`
3. Clear cache
4. Check route requirements in routing.yml

#### Issue: Webform Submissions Not Saving

**Symptoms:**
- Form submits but no record
- Validation errors

**Solutions:**
1. Check webform settings
2. Verify field validations
3. Check file upload limits
4. Review webform handlers
5. Check database logs

### 🔍 Debugging Tools

```bash
# Enable debugging
lando drush config:set system.logging error_level verbose -y

# Watch logs in real-time
lando drush watchdog:tail

# Check specific log types
lando drush watchdog:show --type=avt_conference
lando drush watchdog:show --type=php
lando drush watchdog:show --type=webform

# Check module status
lando drush pml --type=module | grep conference

# Clear specific caches
lando drush cc router
lando drush cc render
lando drush cc discovery

# Rebuild permissions
lando drush php:eval "node_access_rebuild();"
```

### 📞 Getting Help

**Documentation**: `/admin/conference/guide`  
**System Logs**: `/admin/reports/dblog`  
**Status Report**: `/admin/reports/status`  
**Configuration**: `/admin/config/avt-conference`

---

## Appendix A: Quick Reference

### Common URLs

```
Admin Dashboard:        /admin/conference
User Guide:            /admin/conference/guide
Organizer Dashboard:   /organizer/conference-dashboard
Committee Dashboard:   /committee/conference-dashboard
Reviewer Dashboard:    /reviewer/conference-dashboard
Speaker Dashboard:     /speaker/conference-dashboard
Participant Dashboard: /participant/conference-dashboard
User Dashboard:        /user/dashboard
Settings:              /admin/config/avt-conference/user-settings
```

### Common Commands

```bash
# Enable module
drush en avt_conference -y

# Clear cache
drush cr

# Check status
drush pml | grep avt_conference

# View logs
drush watchdog:show --type=avt_conference

# Export configuration
drush cex -y

# Import configuration
drush cim -y

# Update database
drush updb -y
```

### Service Access in Code

```php
// Get application tracker
$tracker = \Drupal::service('avt_conference.application_tracker');

// Get conference service
$service = \Drupal::service('avt_conference.conference_service');

// Get job service
$jobs = \Drupal::service('avt_conference.job_service');
```

---

## Appendix B: API Reference

### Services

#### ApplicationTrackerService

```php
// Get user applications
$applications = $tracker->getUserApplications($uid);

// Get application by ID
$application = $tracker->getApplication($submission_id);

// Get applications by webform
$apps = $tracker->getApplicationsByWebform($webform_id);
```

#### ConferenceService

```php
// Get all conferences
$conferences = $service->getAllConferences();

// Get active conferences
$active = $service->getActiveConferences();

// Get conference by ID
$conference = $service->getConference($nid);

// Get conferences by organizer
$myConferences = $service->getConferencesByOrganizer($uid);
```

#### JobService

```php
// Get all jobs
$jobs = $service->getAllJobs();

// Get job by ID
$job = $service->getJob($nid);

// Get jobs for user
$userJobs = $service->getJobsForUser($uid);
```

---

**End of Document**

For additional support, please refer to the inline documentation in the code or contact your system administrator.
