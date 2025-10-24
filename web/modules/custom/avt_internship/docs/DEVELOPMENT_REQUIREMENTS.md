# AVT Internship Management System - Development Requirements Document

## Table of Contents
1. [System Overview](#system-overview)
2. [Internship Types & Workflows](#internship-types--workflows)
3. [User Roles & Permissions](#user-roles--permissions)
4. [Content Types Required](#content-types-required)
5. [Webforms Required](#webforms-required)
6. [Email Automation](#email-automation)
7. [Views & Reports](#views--reports)
8. [Technical Architecture](#technical-architecture)
9. [Integration Requirements](#integration-requirements)
10. [Security & Access Control](#security--access-control)

---

## System Overview

The AVT Internship Management System is a comprehensive platform designed to manage three distinct types of internship programs:

1. **Summer Internships** - Structured topic-based internships with defined periods
2. **Year Round Internships/Projects** - Continuous application process
3. **Ph.D. Visiting Students** - Research visits with recommendation requirements

### Key Features
- Multi-workflow support for different internship types
- Automated email notifications and status updates
- PDF generation for offer letters and certificates
- Role-based access control and approval workflows
- Integration with existing user management system
- Webform-based application process for easy administration

---

## Internship Types & Workflows

### 1. Summer Internship Workflow

#### Phase 1: Setup & Announcement
- **Admin Panel**: Announcement creation with key deadlines
- **Topic Creation**: Faculty creates internship topics with:
  - Topic Name
  - Topic Description
  - Internship Period
  - Number of Students Required
  - Auto-fetched Faculty & Department Details

#### Phase 2: Application Process
- **Public Announcement**: Published by Dean SA
- **Online Applications**: Via webform submissions
- **Topic Selection**: Candidates select preferences during application

#### Phase 3: Selection & Offers
- **Faculty Selection**: Mark selected/waitlisted candidates
- **Public Display**: List of selected candidates
- **Automated Offers**: Email with offer letter to selected candidates
- **Waitlist Management**: Automatic promotion of waitlisted candidates

#### Phase 4: Joining & Tracking
- **Join Confirmation**: Dean SA marks "Joined" status
- **ID Card Update**: ID card number assignment
- **Status Tracking**: Monitor joined/discontinued status

#### Phase 5: Completion
- **Completion Marking**: Faculty marks "Completed" after presentation
- **Certificate Generation**: Automated certificate creation and printing

### 2. Year Round Internship Workflow

#### Phase 1: Continuous Applications
- **Always Available**: Application form permanently accessible
- **Auto Notifications**: Email to faculty upon application submission

#### Phase 2: Faculty Approval
- **Faculty Review**: Login to approve/reject applications
- **Dean SA Notification**: Auto email for approved candidates

#### Phase 3: Offers & Joining
- **Offer Letters**: Automated email to approved candidates
- **Join Process**: Same as Summer Internships
- **Project Tracking**: Monitor project progress

#### Phase 4: Completion
- **Project Report**: Upload requirement upon completion
- **Certificate Generation**: Same as Summer Internships

### 3. Ph.D. Visiting Students Workflow

#### Phase 1: Application with Recommendations
- **Application Form**: Always available
- **Recommendation Upload**: Facility for thesis supervisor
- **Dual Notifications**: 
  - Thesis supervisor (for recommendation)
  - Faculty (for review)

#### Phase 2: Approval Process
- **Faculty Review**: Consider application + recommendation letter
- **Dean SA Notification**: For approved candidates

#### Phase 3: Offers & Visit Management
- **Same as other workflows**: Offer letters and joining process
- **Visit Tracking**: Monitor visit duration and activities

#### Phase 4: Completion
- **Completion Marking**: Faculty confirmation
- **Certificate Generation**: Same process

---

## User Roles & Permissions

### Role Hierarchy & Responsibilities

#### 1. Super User (Site Administrator)
**Permissions:**
- Full system access
- User role assignment
- System configuration
- Module management

**Responsibilities:**
- Initial system setup
- Role assignments
- System maintenance

#### 2. Dean SA (Dean Student Affairs)
**Permissions:**
- Publish announcements
- Mark joining status
- Download consolidated reports
- View all applications
- Update ID card numbers
- Manage discontinuation status

**Responsibilities:**
- Official announcements
- Final joining approvals
- Student status management
- Report generation

#### 3. Internship Coordinator
**Permissions:**
- View all applications by department
- Download topic lists
- Monitor application status
- Generate reports

**Responsibilities:**
- Coordinate between departments
- Application oversight
- Process monitoring

#### 4. Committee Chair
**Permissions:**
- Oversee faculty activities
- View department-wide applications
- Monitor selection process

**Responsibilities:**
- Department-level coordination
- Selection oversight
- Quality assurance

#### 5. Committee Convener
**Permissions:**
- Similar to Committee Chair
- Additional coordination rights

**Responsibilities:**
- Committee management
- Process coordination

#### 6. Faculty
**Permissions:**
- Create internship topics (Summer only)
- View applications for their topics/department
- Mark selected/waitlisted candidates
- Mark completion status
- Upload/manage project reports

**Responsibilities:**
- Topic creation and management
- Candidate selection
- Internship supervision
- Completion assessment

#### 7. Candidate/Student
**Permissions:**
- Submit applications
- View application status
- Update profile information
- Download certificates

**Responsibilities:**
- Application submission
- Status monitoring
- Profile maintenance

---

## Content Types Required

### 1. Internship Topic (for Summer Internships)

**Machine Name:** `internship_topic`

**Fields:**
- **Title** (Text) - Topic name
- **Description** (Text, Long) - Detailed topic description
- **Internship Type** (List) - Summer/Year Round/PhD Visit
- **Period Start** (Date) - Internship start date
- **Period End** (Date) - Internship end date
- **Duration** (Number, Integer) - Duration in weeks/months
- **Students Required** (Number, Integer) - Number of positions
- **Faculty** (Entity Reference) - Reference to faculty user
- **Department** (Entity Reference) - Reference to department taxonomy
- **Prerequisites** (Text, Long) - Required skills/qualifications
- **Application Deadline** (Date) - Last date for applications
- **Status** (List) - Active/Inactive/Closed
- **Created Date** (Date) - Auto-populated
- **Updated Date** (Date) - Auto-populated

**Display Settings:**
- Public listing by department
- Filterable by department, faculty, status
- Downloadable as PDF (for admin roles)

### 2. Internship Application

**Machine Name:** `internship_application`

**Fields:**
- **Title** (Text) - Auto-generated (Candidate Name + Topic/Type)
- **Application Type** (List) - Summer/Year Round/PhD Visit
- **Candidate** (Entity Reference) - Reference to user
- **Topic** (Entity Reference) - Reference to topic (Summer only)
- **Faculty Preference** (Entity Reference) - Reference to faculty (Year Round/PhD)
- **Application Date** (Date) - Auto-populated
- **Status** (List) - Submitted/Under Review/Selected/Waitlisted/Rejected/Joined/Completed/Discontinued
- **Priority** (Number) - For waitlist management
- **Offer Letter Sent** (Boolean) - Tracking flag
- **Offer Letter Date** (Date) - When offer was sent
- **Join Date** (Date) - When candidate joined
- **ID Card Number** (Text) - Assigned upon joining
- **Completion Date** (Date) - When marked complete
- **Certificate Generated** (Boolean) - Tracking flag
- **Notes** (Text, Long) - Admin notes
- **Project Report** (File) - For Year Round/PhD (upload field)

**Access Control:**
- Candidates: View own applications
- Faculty: View applications for their topics/department
- Admin roles: View all applications

### 3. Internship Announcement

**Machine Name:** `internship_announcement`

**Fields:**
- **Title** (Text) - Announcement title
- **Content** (Text, Long, Formatted) - Announcement content
- **Internship Type** (List) - Which type this applies to
- **Publication Date** (Date) - When to publish
- **Deadline** (Date) - Application deadline
- **Status** (List) - Draft/Published/Archived
- **Attachments** (File, Multiple) - Supporting documents
- **Guidelines** (Text, Long, Formatted) - Submission guidelines

**Display:**
- Public display on internship portal
- Email distribution capability

---

## Webforms Required

### 1. Summer Internship Application Form

**Machine Name:** `summer_internship_application`

**Form Elements:**
- **Personal Information Section:**
  - First Name (required)
  - Last Name (required)
  - Email (required, validation)
  - Phone (required)
  - Date of Birth
  - Gender (select)
  - Address (textarea)

- **Academic Information:**
  - Institution Name (required)
  - Course/Program (required)
  - Year of Study (select)
  - CGPA/Percentage (number)
  - Academic Transcript (file upload)

- **Topic Selection:**
  - Topic Preference 1 (entity reference to topics, required)
  - Topic Preference 2 (entity reference to topics)
  - Topic Preference 3 (entity reference to topics)
  - Reason for Topic Choice (textarea, required)

- **Experience & Skills:**
  - Previous Experience (textarea)
  - Technical Skills (textarea)
  - Programming Languages (checkboxes)
  - Projects Done (textarea)

- **Documents:**
  - Resume/CV (file upload, required)
  - Cover Letter (file upload, required)
  - Recommendation Letter (file upload)
  - ID Proof (file upload, required)

- **Declaration:**
  - Terms & Conditions (checkbox, required)
  - Declaration Statement (checkbox, required)

**Form Settings:**
- Save draft capability
- Email confirmation to applicant
- Email notification to relevant faculty
- Submission limit per user
- File upload restrictions (size, type)

### 2. Year Round Internship Application Form

**Machine Name:** `year_round_internship_application`

**Form Elements:**
- **Personal Information:** (Same as Summer)
- **Academic Information:** (Same as Summer)
- **Internship Preferences:**
  - Preferred Faculty (entity reference, required)
  - Preferred Department (select, required)
  - Project Area of Interest (textarea, required)
  - Preferred Duration (select: 2 months, 3 months, 6 months, 1 year)
  - Preferred Start Date (date)

- **Research Interest:**
  - Research Areas (textarea, required)
  - Previous Research Experience (textarea)
  - Publications (if any) (textarea)

- **Documents:** (Same as Summer)
- **Declaration:** (Same as Summer)

**Form Settings:**
- Always available (no deadline)
- Email to preferred faculty
- Email to department coordinator

### 3. Ph.D. Visiting Student Application Form

**Machine Name:** `phd_visiting_student_application`

**Form Elements:**
- **Personal Information:** (Enhanced version)
  - Current Institution (required)
  - Thesis Supervisor Name (required)
  - Thesis Supervisor Email (required)
  - Expected Graduation Date (required)

- **Academic Information:**
  - Ph.D. Program Details (textarea, required)
  - Thesis Title (required)
  - Research Area (textarea, required)
  - Publications (textarea)
  - Conference Presentations (textarea)

- **Visit Details:**
  - Host Faculty Preference (entity reference, required)
  - Visit Purpose (textarea, required)
  - Proposed Duration (select)
  - Preferred Start Date (date)
  - Research Collaboration Details (textarea)

- **Documents:**
  - CV/Resume (file upload, required)
  - Research Proposal (file upload, required)
  - Thesis Progress Report (file upload, required)
  - Transcript (file upload, required)
  - Passport Copy (file upload, required)

- **Supervisor Recommendation:**
  - Supervisor Recommendation Upload (file upload)
  - Supervisor Contact for Verification

**Form Settings:**
- Email to thesis supervisor for recommendation
- Email to host faculty
- Email to international office (if applicable)

### 4. Thesis Supervisor Recommendation Form

**Machine Name:** `supervisor_recommendation`

**Form Elements:**
- **Supervisor Information:**
  - Name (required)
  - Institution (required)
  - Email (required)
  - Phone (required)
  - Position/Title (required)

- **Student Information:**
  - Student Name (pre-filled)
  - Application ID (hidden, pre-filled)

- **Recommendation:**
  - How long have you supervised this student? (select)
  - Student's research abilities (textarea, required)
  - Academic performance (textarea, required)
  - Suitability for visiting program (textarea, required)
  - Overall recommendation (select: Highly Recommend/Recommend/Recommend with Reservations/Do Not Recommend)

- **Documents:**
  - Recommendation Letter (file upload, required)

**Form Settings:**
- Accessible via secure link sent to supervisor
- One-time submission
- Automatic linkage to student application

---

## Email Automation

### Email Templates & Triggers

#### 1. Application Confirmation Emails

**Template: Application Received**
- **Trigger:** Form submission
- **Recipients:** Applicant
- **Content:** 
  - Confirmation of receipt
  - Application ID
  - Next steps
  - Contact information

#### 2. Faculty Notification Emails

**Template: New Application Notification**
- **Trigger:** Application submission (Year Round/PhD)
- **Recipients:** Relevant faculty
- **Content:**
  - New application alert
  - Applicant summary
  - Link to review application
  - Deadline for response

**Template: Topic Application Notification**
- **Trigger:** Topic application (Summer)
- **Recipients:** Topic creator faculty
- **Content:**
  - Application for specific topic
  - Applicant details
  - Application deadline reminder

#### 3. Supervisor Notification Emails

**Template: Recommendation Request**
- **Trigger:** PhD visiting student application
- **Recipients:** Thesis supervisor
- **Content:**
  - Student application notification
  - Secure link to recommendation form
  - Deadline for submission
  - Instructions

#### 4. Selection Notification Emails

**Template: Selection Confirmation**
- **Trigger:** Faculty marks as selected
- **Recipients:** Dean SA
- **Content:**
  - Selected candidate details
  - Action required (send offer letter)
  - Candidate information summary

#### 5. Offer Letter Emails

**Template: Internship Offer Letter**
- **Trigger:** Dean SA approval for offer
- **Recipients:** Selected candidate
- **Content:**
  - Formal offer letter (PDF attachment)
  - Joining instructions
  - Required documents
  - Response deadline
  - Contact information

**Template: Waitlist Promotion**
- **Trigger:** Selected candidate rejection/withdrawal
- **Recipients:** Next waitlisted candidate
- **Content:** Same as offer letter

#### 6. Status Update Emails

**Template: Joining Confirmation**
- **Trigger:** Status marked as "Joined"
- **Recipients:** Candidate, Faculty, Department
- **Content:**
  - Welcome message
  - Program details
  - Important dates
  - Contact persons

**Template: Completion Notification**
- **Trigger:** Status marked as "Completed"
- **Recipients:** Candidate
- **Content:**
  - Completion congratulations
  - Certificate information
  - Follow-up procedures

### Email Queue Management
- Use Drupal's mail queue system
- Retry mechanism for failed emails
- Email logs for tracking
- Template customization through admin interface

---

## Views & Reports

### 1. Faculty Dashboard Views

#### My Topics (Summer Internships)
- **Display:** Table
- **Fields:** Topic Name, Applications Received, Selected, Waitlisted, Available Positions
- **Filters:** Status, Application Deadline
- **Access:** Faculty role only, own topics

#### My Applications (All Types)
- **Display:** Table  
- **Fields:** Candidate Name, Application Type, Topic/Preference, Status, Application Date
- **Filters:** Application Type, Status, Date Range
- **Bulk Operations:** Mark Selected/Waitlisted, Mark Completed
- **Access:** Faculty role, own applications

### 2. Admin Dashboard Views

#### All Applications Overview
- **Display:** Table with summaries
- **Fields:** Application ID, Candidate, Type, Faculty, Status, Dates
- **Filters:** All relevant filters
- **Export:** Excel/CSV capability
- **Access:** Admin roles only

#### Department-wise Topic List
- **Display:** Grouped table
- **Grouping:** By Department
- **Fields:** Topic Name, Faculty, Students Required, Applications, Status
- **Export:** PDF generation capability
- **Access:** Dean SA, Internship Coordinator

#### Status Summary Report
- **Display:** Charts and tables
- **Metrics:** 
  - Applications by type
  - Status distribution
  - Department-wise statistics
  - Monthly trends
- **Access:** Admin roles

### 3. Student Dashboard Views

#### My Applications
- **Display:** Cards or table
- **Fields:** Application Type, Topic/Faculty, Status, Important Dates
- **Actions:** View Details, Download Certificate (if completed)
- **Access:** Own applications only

#### Available Opportunities
- **Display:** Cards with search/filter
- **Fields:** Topic Name, Faculty, Department, Deadline, Requirements
- **Filters:** Department, Faculty, Keywords
- **Actions:** Apply (if eligible)
- **Access:** All registered users

### 4. Public Views

#### Internship Topics (Summer)
- **Display:** Searchable cards/list
- **Fields:** Topic Name, Faculty, Department, Requirements, Deadline
- **Filters:** Department, Faculty, Keywords
- **Access:** Anonymous and authenticated users

#### Selected Candidates
- **Display:** List by department
- **Fields:** Candidate Name, Topic, Faculty (only for selected candidates)
- **Privacy:** Only names and topics, no contact details
- **Access:** Public

---

## Technical Architecture

### Module Structure
```
avt_internship/
├── avt_internship.info.yml
├── avt_internship.module
├── avt_internship.routing.yml
├── avt_internship.services.yml
├── avt_internship.permissions.yml
├── config/
│   ├── install/
│   │   ├── core.entity_form_display.node.internship_topic.default.yml
│   │   ├── core.entity_view_display.node.internship_topic.default.yml
│   │   ├── field.storage.node.field_*.yml
│   │   ├── node.type.internship_*.yml
│   │   └── user.role.*.yml
│   └── schema/
│       └── avt_internship.schema.yml
├── src/
│   ├── Controller/
│   │   ├── DashboardController.php
│   │   ├── ReportController.php
│   │   └── CertificateController.php
│   ├── Service/
│   │   ├── EmailService.php
│   │   ├── PDFService.php
│   │   └── WorkflowService.php
│   ├── Form/
│   │   └── SettingsForm.php
│   └── EventSubscriber/
│       └── ApplicationEventSubscriber.php
├── templates/
│   ├── internship-dashboard.html.twig
│   ├── offer-letter.html.twig
│   └── certificate.html.twig
└── docs/
    ├── DEVELOPMENT.md
    ├── USER_GUIDE.md
    └── IMPLEMENTATION_CHECKLIST.md
```

### Database Considerations
- Use Drupal's entity system (nodes, users, taxonomy)
- No custom database tables required
- Leverage existing field storage
- Use entity references for relationships
- Implement proper indexing for performance

### Performance Optimization
- Caching for public views
- Lazy loading for large datasets
- Batch processing for bulk operations
- Queue system for email processing
- Image optimization for certificates

### Security Measures
- Role-based access control
- CSRF protection for forms
- File upload validation
- Data sanitization
- Audit trails for sensitive operations

---

## Integration Requirements

### 1. User Management Integration
- Extend existing user_management module
- Share user roles and permissions
- Integrate with existing dashboard
- Maintain user profile consistency

### 2. Webform Integration
- Use webform module for all application forms
- Custom webform handlers for processing
- Email integration through webform
- File upload management

### 3. PDF Generation
- Use Entity Print module or custom solution
- Template-based PDF generation
- Digital signature capability (future)
- Batch certificate generation

### 4. Email System Integration
- Drupal mail system
- SMTP configuration
- Email template management
- Queue-based email processing
- Delivery status tracking

### 5. File Management
- Secure file storage
- Access control for uploaded files
- File versioning for documents
- Automatic cleanup of old files

---

## Security & Access Control

### Data Privacy
- GDPR compliance considerations
- Data retention policies
- Secure file storage
- Access logging
- Personal data encryption

### File Security
- Virus scanning for uploads
- File type restrictions
- Size limitations
- Secure download URLs
- Access control per file

### System Security
- Regular security updates
- Input validation
- Output sanitization
- SQL injection prevention
- XSS protection

### Backup & Recovery
- Regular database backups
- File system backups
- Recovery procedures
- Disaster recovery plan

---

## Future Enhancements

### Phase 2 Features
- Mobile app integration
- Advanced analytics and reporting
- Integration with academic systems
- Digital certificate blockchain
- AI-powered candidate matching

### Scalability Considerations
- Multi-site architecture support
- Load balancing capabilities
- Database optimization
- CDN integration for files
- Microservices architecture

---

This development document provides the comprehensive technical requirements for implementing the AVT Internship Management System. The next step is to create the detailed user guide that will help administrators set up and configure the system using Drupal's administrative interface.