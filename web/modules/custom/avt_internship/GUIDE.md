# AVT Internship Management System - Comprehensive Guide

## Overview

The AVT Internship Management System provides a comprehensive solution for managing three types of internship programs at IIST (Indian Institute of Space Science and Technology):

1. **Summer Internships** - Structured program with centrally managed application periods
2. **Year Round Internships** - Continuous applications with faculty approval workflow  
3. **Ph.D. Visiting Students** - International students with supervisor recommendation requirements

This is a **full-featured module** that provides automated workflows, email notifications, PDF generation, and complete application management.

## Features

### 🚀 **Core Functionality**
- Multi-type internship application management
- Automated email and SMS notifications via AVT Communication module
- Faculty dashboard for application review and management
- Student application tracking and status updates
- PDF certificate and offer letter generation
- Role-based access control and permissions
- Integration with Webform module for application forms

### 📧 **Communication Integration** 
- **Email Notifications**: Application confirmations, faculty alerts, status updates
- **SMS Notifications**: Critical updates via BSNL SMS API integration
- **OTP Verification**: Two-factor authentication for joining confirmations
- **Professional Templates**: Branded email templates for all communications

### 📊 **Reporting & Analytics**
- Application statistics and reporting
- Faculty workload monitoring
- Program completion tracking
- Export capabilities for administrative review

### 🔐 **Security & Access Control**
- Token-based secure links for supervisor recommendations
- Time-limited access tokens with configurable expiry
- Role-based permissions (Super User, Dean SA, Faculty, Coordinator, Students)
- Audit trails for all application status changes

## Installation and Setup

### 1. Prerequisites

**Required Modules** (install via Composer):
```bash
composer require drupal/webform drupal/entity_print drupal/token drupal/smtp
```

**Optional but Recommended**:
```bash
composer require drupal/views_bulk_operations drupal/admin_toolbar
```

### 2. Module Installation

```bash
# Install the AVT Internship module
drush en avt_internship -y

# Clear caches
drush cr
```

### ⚠️ CRITICAL: Faculty Dashboard Field Configuration

**When creating or modifying webforms, you MUST configure fields for faculty dashboard visibility:**

#### Understanding the Detection System

The system uses a **two-layer approach** for detecting which submissions faculty can access:

1. **Manual Checkbox Marking** (Priority 1 - RECOMMENDED)
   - Admin explicitly marks fields using checkboxes
   - Most reliable and recommended method
   - Overrides automatic detection

2. **Automatic Structure Detection** (Fallback)
   - System analyzes field type and configuration
   - Works automatically if no checkboxes marked
   - May not work for non-standard configurations

#### How to Configure Fields

**For Topic Preference Fields:**
1. Edit the webform field (e.g., "first_preference")
2. Scroll to **"👩‍🏫 Faculty Dashboard Access"** section
3. ☑️ Check "This is a Topic Preference field"
4. Select preference position (1st, 2nd, 3rd, etc.)
5. Save

**For Faculty Supervisor Fields:**
1. Edit the webform field (e.g., "assigned_faculty")
2. Scroll to **"👩‍🏫 Faculty Dashboard Access"** section
3. ☑️ Check "This is a Faculty Supervisor field"
4. Save

#### Verification

After configuration, go to **Settings** tab on the webform:
- Look for the field detection panel
- Verify fields show "✅ Manually Configured" or "🔍 Auto-Detected"
- If "⚠️ Not Detected", mark fields manually using checkboxes

**📚 See:** `CHECKBOX_FIELD_MARKING_GUIDE.md` for detailed instructions

### 3. Initial Configuration

After installation, navigate to:
**Administration → Configuration → System → AVT Settings → Internship Settings**

Configure the following:

#### General Settings
- **System Email**: `internships@iist.ac.in` (or your institutional email)
- **Maximum File Upload Size**: `5 MB`
- **Allowed File Extensions**: `pdf,doc,docx`

#### Application Deadlines
- **Summer Internship Deadline**: Set annual deadline
- **Offer Response Period**: `7 days` (recommended)

#### Notification Settings
- **Enable Email Notifications**: ✅ Checked
- **Enable SMS Notifications**: ✅ Checked  
- **Admin Notification Email**: Your admin email address

#### Security Settings
- **Token Expiry**: `72 hours` (for supervisor recommendation links)
- **Maximum Login Attempts**: `5`

## Admin Dashboard Access

### Main Dashboard
**URL**: `/admin/internship`
**Permission Required**: `administer internship system`

### Quick Access Menu
Navigate to: **Administration → Content → Internship Management**

The dashboard provides:
- 📖 **User Guide & Setup Instructions**
- ⚡ **Quick Setup Wizard** 
- 🏗️ **Content Type Generator**
- 📝 **Webform Generator**
- ⚙️ **System Settings**
- 📊 **Reports & Analytics**
- 👥 **User Management**

## Content Type Setup

The module automatically creates the following content types during installation:

### 1. Internship Topic
**Machine Name**: `internship_topic`
**Purpose**: Faculty create topics for Summer Internship programs

**Key Fields**:
- **Title**: Topic title
- **Description**: Detailed topic description  
- **Faculty Supervisor**: Reference to faculty user
- **Department**: Taxonomy term  
- **Prerequisites**: Required skills/knowledge
- **Academic Year**: Target year (2025-26, 2026-27, etc.)
- **Published Status**: Published/Unpublished (controls visibility)

### 2. Internship Application
**Machine Name**: `internship_application`
**Purpose**: Student applications for all internship types

**Key Fields**:
- **Application Type**: Summer/Year Round/Ph.D. Visit
- **Candidate**: Reference to student user
- **Topic**: Reference to internship topic (Summer only)
- **Faculty Preference**: Faculty selection (Year Round/Ph.D.)
- **Application Status**: Workflow states
- **Priority**: Waitlist management
- **Documents**: Resume, cover letter, transcripts, etc.
- **Join Date**: When student will start
- **Completion Date**: When internship ends

### 3. Supervisor Recommendation
**Machine Name**: `supervisor_recommendation`
**Purpose**: External supervisor recommendations for Ph.D. visiting students

**Key Fields**:
- **Student Application**: Reference to application
- **Supervisor Details**: Name, institution, contact
- **Recommendation Content**: Structured recommendation data
- **Recommendation Status**: Submitted/Approved/Rejected
- **Submission Token**: Security token for access

## User Roles and Permissions

### 1. Super User (Administrator)
**Role**: `administrator`
- Complete system access
- All internship management functions
- System configuration and settings
- Report generation and analytics

### 2. Dean Student Affairs
**Role**: `dean_sa`
- Announcement creation and management
- Offer letter approval and sending  
- Joining approval for selected candidates
- Final authority on selections
- Access to all program statistics

### 3. Internship Coordinator
**Role**: `internship_coordinator`
- Program coordination and monitoring
- Application review and processing
- Communication with students and faculty
- Report generation
- System administration assistance

### 4. Committee Chair/Convener
**Role**: `committee_chair` / `committee_convener`
- Department-level oversight
- Faculty coordination
- Application review within department
- Resource allocation decisions

### 5. Faculty
**Role**: `faculty`
- Topic creation (Summer internships)
- Application review and selection
- Student supervision and mentoring
- Completion marking and evaluation
- Certificate approval

### 6. Candidate/Student
**Role**: `candidate`
- Application submission
- Status tracking
- Document upload
- Communication with coordinators
- Acceptance/rejection of offers

## Workflow Configuration

### Application Status Workflow

**States**:
1. **Submitted** - Initial application submission
2. **Under Review** - Faculty reviewing application  
3. **Selected** - Approved by faculty
4. **Waitlisted** - Backup candidate
5. **Rejected** - Not approved
6. **Offer Sent** - Offer letter dispatched
7. **Joined** - Student has joined the program
8. **Completed** - Internship successfully completed
9. **Discontinued** - Internship terminated early

**Transitions**:
- Submitted → Under Review (Automatic or Manual)
- Under Review → Selected/Waitlisted/Rejected (Faculty)
- Selected → Offer Sent (Dean SA)
- Offer Sent → Joined (Dean SA after confirmation)
- Joined → Completed/Discontinued (Faculty/Dean SA)
- Waitlisted → Selected (When position becomes available)

## Email Templates & Automation

The system automatically sends the following communications:

### 1. Application Confirmations
**Trigger**: Form submission
**Recipients**: Applicants
**Content**: 
- Application ID and confirmation
- Next steps information
- Contact details for queries
- Timeline expectations

### 2. Faculty Notifications
**Trigger**: New application submission
**Recipients**: Relevant faculty members
**Content**:
- New application alert with applicant summary
- Direct link to application review
- Deadline reminders
- Bulk action options

### 3. Selection Notifications
**Trigger**: Status change to Selected/Waitlisted/Rejected  
**Recipients**: Applicants
**Content**:
- Status update with personalized message
- Next steps for selected candidates
- Instructions for offer acceptance
- Feedback for improvement (rejected candidates)

### 4. Offer Letters
**Trigger**: Status change to Offer Sent
**Recipients**: Selected candidates
**Content**:
- Formal offer letter with program details
- Acceptance deadline and instructions
- Required documentation checklist
- Contact information for queries

### 5. Supervisor Recommendations
**Trigger**: Ph.D. visiting student application
**Recipients**: Thesis supervisors  
**Content**:
- Secure link to recommendation form
- Student application summary
- Deadline for submission
- Instructions and guidelines

## Dashboard Features

### Faculty Dashboard
**URL**: `/faculty/internship-dashboard`

**Features**:
- Pending application reviews
- Current supervised internships
- Topic management (Summer internships)
- Student progress tracking  
- Completion marking interface
- Communication tools

### Admin Dashboard  
**URL**: `/admin/internship`

**Features**:
- System-wide statistics
- Application flow monitoring
- User role management
- Email template customization
- Report generation tools
- Configuration settings

### Student Dashboard
**URL**: `/internship/my-applications`  

**Features**:
- Application status tracking
- Document upload interface
- Communication with coordinators
- Offer acceptance/rejection
- Program information access

## API Integration

### Communication APIs

**Email Integration**:
- Custom email API for branded communications
- SMTP fallback for reliability
- Email queue management with retry logic
- Delivery status tracking

**SMS Integration**:  
- BSNL SMS API for critical notifications
- DLT compliance for messaging
- Delivery confirmation tracking
- Cost optimization features

## Troubleshooting

### Common Issues

**1. Email Notifications Not Sending**
- Check AVT Communication module configuration
- Verify SMTP settings in Drupal
- Check email queue status
- Review error logs

**2. File Upload Issues**  
- Check file size limits in PHP and Drupal
- Verify file permissions on server
- Check allowed file extensions
- Review temporary directory settings

**3. Permission Errors**
- Clear Drupal caches: `drush cr`
- Rebuild permissions: `drush php-eval "node_access_rebuild();"`
- Check user role assignments
- Verify content type permissions

**4. Controller Not Callable Errors**
- Ensure all controller classes exist in `src/Controller/`
- Verify correct namespace and class declarations
- Check routing.yml syntax
- Clear all caches and rebuild

### Performance Optimization

**For High Volume Applications**:
```php
// Enable application caching
$config['system.performance']['cache']['page']['max_age'] = 3600;

// Optimize database queries
$config['views.settings']['sql_signature'] = TRUE;

// Enable email queue processing
$config['avt_internship.settings']['email_queue_enabled'] = TRUE;
```

## Support and Maintenance

### Regular Tasks
- **Weekly**: Review application statistics and system performance
- **Monthly**: Clean up temporary files and old notifications  
- **Quarterly**: Update email templates and review user feedback
- **Annually**: Archive completed internship data

### Update Procedures
1. Test updates in staging environment
2. Backup production data
3. Update module code
4. Run database updates: `drush updb`
5. Clear caches: `drush cr`
6. Test critical functionality

## Module Architecture

### Controller Structure
```
src/
├── Controller/
│   ├── SupervisorRecommendationController.php - Handles supervisor recommendation forms
│   ├── InternshipDashboardController.php - Main dashboard and faculty views
│   └── InternshipAdminController.php - Administrative functions
├── Form/
│   └── InternshipSettingsForm.php - System configuration form
└── Service/
    └── InternshipNotificationService.php - Email and SMS handling
```

### Key Services
- `avt_internship.notification` - Handles all email/SMS notifications
- `avt_internship.report_generator` - Generates reports and statistics
- `avt_internship.workflow_manager` - Manages application state transitions

## Conclusion

The AVT Internship Management System provides a comprehensive solution for managing internship programs at educational institutions. With its automated workflows, communication integration, and flexible configuration options, it streamlines the entire internship lifecycle from application to completion.

For additional support or customization requests, contact the development team or refer to the module's documentation.

---

**Module Version**: 1.0.0  
**Drupal Compatibility**: 10.x, 11.x  
**Last Updated**: October 2025  
**License**: GPL-2.0+