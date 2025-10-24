# AVT Internship Management System - User Guide

## Table of Contents
1. [Getting Started](#getting-started)
2. [Initial Setup](#initial-setup)
3. [User Role Configuration](#user-role-configuration)
4. [Content Type Setup](#content-type-setup)
5. [Webform Configuration](#webform-configuration)
6. [Email Template Setup](#email-template-setup)
7. [Views and Reports Setup](#views-and-reports-setup)
8. [Workflow Configuration](#workflow-configuration)
9. [Administrative Tasks](#administrative-tasks)
10. [User Workflows](#user-workflows)
11. [Troubleshooting](#troubleshooting)

---

## Getting Started

This user guide provides step-by-step instructions for setting up and managing the AVT Internship Management System using Drupal's administrative interface. All configurations are done through the web interface - no coding required.

### Prerequisites
- AVT Internship module enabled
- Webform module enabled
- Basic Drupal administrative knowledge
- Super User access for initial setup

### Quick Start Checklist
- [ ] Enable required modules
- [ ] Create user roles
- [ ] Set up content types
- [ ] Create webforms
- [ ] Configure email templates
- [ ] Set up views and dashboards
- [ ] Test workflows

---

## Initial Setup

### Step 1: Enable Required Modules

Navigate to **Extend** (`/admin/modules`) and ensure these modules are enabled:

**Core Modules:**
- Node
- User
- Taxonomy
- Field
- Datetime Range
- File
- Image
- Link
- Options
- Text
- Telephone
- Email

**Contributed Modules:**
- Webform
- Views
- Entity Print (for PDF generation)
- Token (for email templates)
- Pathauto (for clean URLs)

**Custom Modules:**
- AVT Internship
- User Management (existing)
- Auto Assign Role (existing)

### Step 2: Basic Site Configuration

1. **Site Information** (`/admin/config/system/site-information`)
   - Set site name: "IIST Internship Portal"
   - Configure email settings
   - Set default front page

2. **Date and Time** (`/admin/config/regional/date-time`)
   - Set correct timezone
   - Configure date formats for the system

3. **File System** (`/admin/config/media/file-system`)
   - Configure private file path for secure document storage
   - Set temporary file path

---

## User Role Configuration

### Step 1: Create User Roles

Navigate to **People > Roles** (`/admin/people/roles`) and create the following roles:

#### 1. Super User
Already exists as "Administrator" - no changes needed.

#### 2. Dean SA
**Machine Name:** `dean_sa`
- **Label:** Dean Student Affairs
- **Description:** Dean Student Affairs with full internship management access

#### 3. Internship Coordinator  
**Machine Name:** `internship_coordinator`
- **Label:** Internship Coordinator
- **Description:** Coordinates internship programs and applications

#### 4. Committee Chair
**Machine Name:** `committee_chair`
- **Label:** Committee Chair
- **Description:** Department committee chair for internship oversight

#### 5. Committee Convener
**Machine Name:** `committee_convener`  
- **Label:** Committee Convener
- **Description:** Committee convener with coordination responsibilities

#### 6. Faculty
**Machine Name:** `faculty`
- **Label:** Faculty
- **Description:** Faculty members who supervise internships

#### 7. Candidate
**Machine Name:** `candidate`
- **Label:** Candidate
- **Description:** Students applying for internships

### Step 2: Configure Role Permissions

Navigate to **People > Permissions** (`/admin/people/permissions`)

#### Dean SA Permissions
```
Node Permissions:
- Create internship_announcement content
- Edit own internship_announcement content  
- Edit any internship_announcement content
- Delete own internship_announcement content
- View published content
- View own unpublished content

Webform Permissions:
- View any webform submission
- Edit any webform submission
- Delete any webform submission

System Permissions:
- Use the administration pages and help
- View the administration theme
- Access user profiles
```

#### Faculty Permissions
```
Node Permissions:
- Create internship_topic content
- Edit own internship_topic content
- View published content
- View own unpublished content

Webform Permissions:
- View own webform submissions
- Edit own webform submissions

System Permissions:
- Use the administration pages and help
- Access user profiles
```

#### Candidate Permissions
```
Node Permissions:
- View published content

Webform Permissions:
- Create webform submissions
- View own webform submissions
- Edit own webform submissions

System Permissions:
- Access user profiles
- Change own password
```

### Step 3: Configure Auto Role Assignment

If using the Auto Assign Role module:
1. Navigate to **Configuration > People > Auto Assign Role** (`/admin/config/people/auto_assign_role`)
2. Set default role for new registrations to "Candidate"
3. Configure role assignment rules based on email domains (optional)

---

## Content Type Setup

### Step 1: Create Internship Topic Content Type

Navigate to **Structure > Content types** (`/admin/structure/types`) and click **Add content type**

#### Basic Settings
- **Name:** Internship Topic
- **Machine name:** `internship_topic`
- **Description:** Topics available for summer internships

#### Configure Fields
Click **Manage fields** and add the following fields:

##### 1. Topic Description
- **Field type:** Text (formatted, long)
- **Label:** Topic Description
- **Machine name:** `field_topic_description`
- **Required:** Yes
- **Help text:** Detailed description of the internship topic

##### 2. Internship Type
- **Field type:** List (text)
- **Label:** Internship Type
- **Machine name:** `field_internship_type`
- **Required:** Yes
- **Allowed values:**
  ```
  summer|Summer Internship
  year_round|Year Round Internship
  phd_visit|Ph.D. Visiting Student
  ```

##### 3. Period Start Date
- **Field type:** Date
- **Label:** Period Start Date
- **Machine name:** `field_period_start`
- **Required:** Yes

##### 4. Period End Date
- **Field type:** Date
- **Label:** Period End Date  
- **Machine name:** `field_period_end`
- **Required:** Yes

##### 5. Duration
- **Field type:** Number (integer)
- **Label:** Duration (weeks)
- **Machine name:** `field_duration`
- **Required:** Yes
- **Suffix:** weeks

##### 6. Students Required
- **Field type:** Number (integer)
- **Label:** Number of Students Required
- **Machine name:** `field_students_required`
- **Required:** Yes
- **Minimum:** 1

##### 7. Faculty
- **Field type:** Entity reference
- **Label:** Faculty
- **Machine name:** `field_faculty`
- **Required:** Yes
- **Reference type:** User
- **Reference method:** Default
- **Target bundles:** Users with Faculty role

##### 8. Department
- **Field type:** Entity reference
- **Label:** Department
- **Machine name:** `field_department`
- **Required:** Yes
- **Reference type:** Taxonomy term
- **Target vocabulary:** Department (create if doesn't exist)

##### 9. Prerequisites
- **Field type:** Text (formatted, long)
- **Label:** Prerequisites
- **Machine name:** `field_prerequisites`
- **Required:** No
- **Help text:** Required skills and qualifications

##### 10. Application Deadline
- **Field type:** Date
- **Label:** Application Deadline
- **Machine name:** `field_application_deadline`
- **Required:** Yes

##### 11. Status
- **Field type:** List (text)
- **Label:** Status
- **Machine name:** `field_topic_status`
- **Required:** Yes
- **Default value:** active
- **Allowed values:**
  ```
  active|Active
  inactive|Inactive
  closed|Closed
  ```

### Step 2: Create Internship Application Content Type

Navigate to **Structure > Content types** and click **Add content type**

#### Basic Settings
- **Name:** Internship Application
- **Machine name:** `internship_application`
- **Description:** Student applications for internships

#### Configure Fields

##### 1. Application Type
- **Field type:** List (text)
- **Label:** Application Type
- **Machine name:** `field_application_type`
- **Required:** Yes
- **Allowed values:**
  ```
  summer|Summer Internship
  year_round|Year Round Internship
  phd_visit|Ph.D. Visiting Student
  ```

##### 2. Candidate
- **Field type:** Entity reference
- **Label:** Candidate
- **Machine name:** `field_candidate`
- **Required:** Yes
- **Reference type:** User
- **Target bundles:** Users with Candidate role

##### 3. Topic (for Summer Internships)
- **Field type:** Entity reference
- **Label:** Internship Topic
- **Machine name:** `field_internship_topic`
- **Required:** No (conditional)
- **Reference type:** Content
- **Target bundles:** Internship Topic

##### 4. Faculty Preference (for Year Round/PhD)
- **Field type:** Entity reference
- **Label:** Preferred Faculty
- **Machine name:** `field_faculty_preference`
- **Required:** No (conditional)
- **Reference type:** User
- **Target bundles:** Users with Faculty role

##### 5. Application Status
- **Field type:** List (text)
- **Label:** Application Status
- **Machine name:** `field_application_status`
- **Required:** Yes
- **Default value:** submitted
- **Allowed values:**
  ```
  submitted|Submitted
  under_review|Under Review
  selected|Selected
  waitlisted|Waitlisted
  rejected|Rejected
  offer_sent|Offer Sent
  joined|Joined
  completed|Completed
  discontinued|Discontinued
  ```

##### 6. Priority (for waitlist)
- **Field type:** Number (integer)
- **Label:** Waitlist Priority
- **Machine name:** `field_waitlist_priority`
- **Required:** No

##### 7. Application Date
- **Field type:** Date
- **Label:** Application Date
- **Machine name:** `field_application_date`
- **Required:** Yes
- **Default value:** Current date

##### 8. Join Date
- **Field type:** Date
- **Label:** Join Date
- **Machine name:** `field_join_date`
- **Required:** No

##### 9. ID Card Number
- **Field type:** Text (plain)
- **Label:** ID Card Number
- **Machine name:** `field_id_card_number`
- **Required:** No

##### 10. Completion Date
- **Field type:** Date
- **Label:** Completion Date
- **Machine name:** `field_completion_date`
- **Required:** No

##### 11. Project Report
- **Field type:** File
- **Label:** Project Report
- **Machine name:** `field_project_report`
- **Required:** No
- **File extensions:** pdf, doc, docx
- **File directory:** private://internship/reports/[date:custom:Y-m]

##### 12. Notes
- **Field type:** Text (formatted, long)
- **Label:** Admin Notes
- **Machine name:** `field_admin_notes`
- **Required:** No

### Step 3: Create Department Taxonomy

Navigate to **Structure > Taxonomy** (`/admin/structure/taxonomy`) and click **Add vocabulary**

#### Vocabulary Settings
- **Name:** Department
- **Machine name:** `department`
- **Description:** Academic departments offering internships

#### Add Terms
Add terms for each department:
- Computer Science & Engineering
- Electronics & Communication Engineering
- Mechanical Engineering
- Electrical Engineering
- Physics
- Mathematics
- Chemistry
- etc.

---

## Webform Configuration

### Step 1: Create Summer Internship Application Form

Navigate to **Structure > Webforms** (`/admin/structure/webform`) and click **Add webform**

#### Basic Settings
- **Title:** Summer Internship Application
- **Machine name:** `summer_internship_application`
- **Description:** Application form for summer internship program

#### Form Elements
Click **Build** and add the following elements:

##### Personal Information Section
```yaml
personal_info:
  '#type': webform_section
  '#title': 'Personal Information'

first_name:
  '#type': textfield
  '#title': 'First Name'
  '#required': true

last_name:
  '#type': textfield
  '#title': 'Last Name'
  '#required': true

email:
  '#type': email
  '#title': 'Email Address'
  '#required': true

phone:
  '#type': tel
  '#title': 'Phone Number'
  '#required': true

date_of_birth:
  '#type': date
  '#title': 'Date of Birth'
  '#required': true

gender:
  '#type': select
  '#title': 'Gender'
  '#options':
    male: 'Male'
    female: 'Female'
    other: 'Other'
  '#required': true

address:
  '#type': textarea
  '#title': 'Address'
  '#required': true
```

##### Academic Information Section
```yaml
academic_info:
  '#type': webform_section
  '#title': 'Academic Information'

institution:
  '#type': textfield
  '#title': 'Institution Name'
  '#required': true

course:
  '#type': textfield
  '#title': 'Course/Program'
  '#required': true

year_of_study:
  '#type': select
  '#title': 'Year of Study'
  '#options':
    '1': 'First Year'
    '2': 'Second Year'
    '3': 'Third Year'
    '4': 'Fourth Year'
    'pg1': 'PG First Year'
    'pg2': 'PG Second Year'
  '#required': true

cgpa:
  '#type': number
  '#title': 'CGPA/Percentage'
  '#step': 0.01
  '#min': 0
  '#max': 10
  '#required': true

transcript:
  '#type': managed_file
  '#title': 'Academic Transcript'
  '#file_extensions': 'pdf doc docx'
  '#max_filesize': '5 MB'
  '#required': true
```

##### Topic Selection Section
```yaml
topic_selection:
  '#type': webform_section
  '#title': 'Topic Selection'

topic_preference_1:
  '#type': entity_autocomplete
  '#title': 'First Preference'
  '#target_type': node
  '#selection_handler': default:node
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
  '#required': true

topic_preference_2:
  '#type': entity_autocomplete
  '#title': 'Second Preference'
  '#target_type': node
  '#selection_handler': default:node
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic

topic_preference_3:
  '#type': entity_autocomplete
  '#title': 'Third Preference'
  '#target_type': node
  '#selection_handler': default:node
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic

reason_for_choice:
  '#type': textarea
  '#title': 'Reason for Topic Choice'
  '#required': true
```

##### Experience & Skills Section
```yaml
experience_skills:
  '#type': webform_section
  '#title': 'Experience & Skills'

previous_experience:
  '#type': textarea
  '#title': 'Previous Experience'

technical_skills:
  '#type': textarea
  '#title': 'Technical Skills'

programming_languages:
  '#type': checkboxes
  '#title': 'Programming Languages'
  '#options':
    c: 'C'
    cpp: 'C++'
    java: 'Java'
    python: 'Python'
    javascript: 'JavaScript'
    matlab: 'MATLAB'
    r: 'R'
    other: 'Other'

projects:
  '#type': textarea
  '#title': 'Projects Done'
```

##### Documents Section
```yaml
documents:
  '#type': webform_section
  '#title': 'Documents'

resume:
  '#type': managed_file
  '#title': 'Resume/CV'
  '#file_extensions': 'pdf doc docx'
  '#max_filesize': '5 MB'
  '#required': true

cover_letter:
  '#type': managed_file
  '#title': 'Cover Letter'
  '#file_extensions': 'pdf doc docx'
  '#max_filesize': '2 MB'
  '#required': true

recommendation_letter:
  '#type': managed_file
  '#title': 'Recommendation Letter'
  '#file_extensions': 'pdf doc docx'
  '#max_filesize': '5 MB'

id_proof:
  '#type': managed_file
  '#title': 'ID Proof'
  '#file_extensions': 'pdf jpg jpeg png'
  '#max_filesize': '2 MB'
  '#required': true
```

##### Declaration Section
```yaml
declaration:
  '#type': webform_section
  '#title': 'Declaration'

terms_conditions:
  '#type': checkbox
  '#title': 'I accept the terms and conditions'
  '#required': true

declaration_statement:
  '#type': checkbox
  '#title': 'I declare that all information provided is true and accurate'
  '#required': true
```

#### Form Settings

##### Submission Settings
- **Submission limit:** 1 per user
- **Submission limit message:** "You have already submitted an application."

##### Email Settings
Configure multiple email handlers:

**1. Confirmation Email to Applicant**
- **Handler:** Email
- **To email:** `[webform_submission:values:email]`
- **Subject:** "Summer Internship Application Received - [webform_submission:sid]"
- **Body:** Use token for application confirmation template

**2. Notification to Faculty**
- **Handler:** Email  
- **To email:** Extract faculty email from selected topics
- **Subject:** "New Summer Internship Application - [webform_submission:values:topic_preference_1:entity:title]"
- **Body:** Application summary with link to review

### Step 2: Create Year Round Internship Application Form

Follow similar process with these key differences:

#### Modified Elements
- Remove topic selection section
- Add faculty preference field
- Add project area of interest
- Add preferred duration and start date
- Include research interest section

### Step 3: Create Ph.D. Visiting Student Application Form

#### Additional Elements Specific to PhD Applications
```yaml
supervisor_info:
  '#type': webform_section
  '#title': 'Thesis Supervisor Information'

supervisor_name:
  '#type': textfield
  '#title': 'Thesis Supervisor Name'
  '#required': true

supervisor_email:
  '#type': email
  '#title': 'Thesis Supervisor Email'
  '#required': true

supervisor_institution:
  '#type': textfield
  '#title': 'Supervisor Institution'
  '#required': true

phd_details:
  '#type': webform_section
  '#title': 'Ph.D. Program Details'

thesis_title:
  '#type': textfield
  '#title': 'Thesis Title'
  '#required': true

research_area:
  '#type': textarea
  '#title': 'Research Area'
  '#required': true

expected_graduation:
  '#type': date
  '#title': 'Expected Graduation Date'
  '#required': true
```

### Step 4: Create Supervisor Recommendation Form

#### Form Structure
```yaml
supervisor_details:
  '#type': webform_section
  '#title': 'Supervisor Information'

student_name:
  '#type': textfield
  '#title': 'Student Name'
  '#default_value': '[webform_submission:source-entity:field_candidate:entity:display-name]'
  '#disabled': true

application_id:
  '#type': hidden
  '#title': 'Application ID'
  '#default_value': '[webform_submission:source-entity:id]'

recommendation_content:
  '#type': webform_section
  '#title': 'Recommendation'

supervision_duration:
  '#type': select
  '#title': 'How long have you supervised this student?'
  '#options':
    '6months': 'Less than 6 months'
    '1year': '6 months to 1 year'
    '2years': '1-2 years'
    '3years': '2-3 years'
    'more': 'More than 3 years'
  '#required': true

research_abilities:
  '#type': textarea
  '#title': 'Student Research Abilities'
  '#required': true

academic_performance:
  '#type': textarea
  '#title': 'Academic Performance'
  '#required': true

suitability:
  '#type': textarea
  '#title': 'Suitability for Visiting Program'
  '#required': true

overall_recommendation:
  '#type': radios
  '#title': 'Overall Recommendation'
  '#options':
    'highly_recommend': 'Highly Recommend'
    'recommend': 'Recommend'
    'recommend_reservations': 'Recommend with Reservations'
    'not_recommend': 'Do Not Recommend'
  '#required': true

recommendation_letter:
  '#type': managed_file
  '#title': 'Recommendation Letter'
  '#file_extensions': 'pdf doc docx'
  '#required': true
```

---

## Email Template Setup

### Step 1: Configure Site Email Settings

Navigate to **Configuration > System > Site information** (`/admin/config/system/site-information`)
- Set site email address
- Configure email from name

### Step 2: Install and Configure SMTP (Optional but Recommended)

1. Install SMTP Authentication Support module
2. Navigate to **Configuration > System > SMTP Authentication Support**
3. Configure SMTP server settings
4. Test email delivery

### Step 3: Create Email Templates Using Webform Email Handlers

For each webform, configure email handlers with appropriate templates:

#### Application Confirmation Template
```
Subject: Your [webform:title] has been received - Application ID: [webform_submission:sid]

Dear [webform_submission:values:first_name] [webform_submission:values:last_name],

Thank you for submitting your application for the [webform_submission:values:application_type] program.

Application Details:
- Application ID: [webform_submission:sid]
- Submission Date: [webform_submission:created:medium]
- Application Type: [webform_submission:values:application_type]

Next Steps:
1. Your application will be reviewed by the relevant faculty
2. You will receive an email notification about the selection status
3. Please check your email regularly for updates

For any queries, please contact:
Internship Coordinator
Email: internships@iist.ac.in
Phone: +91-XXX-XXXXXXX

Best regards,
IIST Internship Team
```

#### Faculty Notification Template
```
Subject: New Application for Review - [webform_submission:values:topic_preference_1:entity:title]

Dear Faculty,

A new application has been submitted for your internship topic/program.

Application Details:
- Candidate: [webform_submission:values:first_name] [webform_submission:values:last_name]
- Email: [webform_submission:values:email]
- Institution: [webform_submission:values:institution]
- Course: [webform_submission:values:course]
- Application ID: [webform_submission:sid]

Please log in to the system to review the complete application:
[site:url]admin/content/internship-applications

Action Required:
- Review the application materials
- Mark the candidate as Selected/Waitlisted/Rejected
- Complete the review process before the deadline

Best regards,
IIST Internship System
```

---

## Views and Reports Setup

### Step 1: Create Faculty Dashboard View

Navigate to **Structure > Views** (`/admin/structure/views`) and click **Add view**

#### Basic Settings
- **View name:** Faculty Dashboard
- **Machine name:** `faculty_dashboard`
- **Show:** Content of type Internship Application
- **Create a page:** Yes
- **Page title:** My Internship Applications
- **Path:** `/faculty/dashboard`
- **Access:** Role (Faculty)

#### Display Settings
**Fields to display:**
- Application ID (field_application_id)
- Candidate Name (field_candidate)
- Application Type (field_application_type)  
- Topic/Faculty Preference (conditional field)
- Status (field_application_status)
- Application Date (field_application_date)
- Actions (Edit link, View link)

**Filters:**
- Faculty = Current User (contextual filter)
- Application Status (exposed filter)
- Application Type (exposed filter)
- Application Date (exposed filter with date range)

**Sort:** Application Date (DESC)

### Step 2: Create Admin Dashboard View

#### Basic Settings
- **View name:** Admin Dashboard
- **Machine name:** `admin_dashboard`
- **Show:** Content of type Internship Application
- **Create a page:** Yes
- **Page title:** All Internship Applications
- **Path:** `/admin/internships/dashboard`
- **Access:** Role (Dean SA, Internship Coordinator)

#### Display Settings
Include all fields with bulk operations for status updates.

### Step 3: Create Student Dashboard View

#### Basic Settings
- **View name:** Student Dashboard
- **Machine name:** `student_dashboard`
- **Show:** Content of type Internship Application
- **Create a page:** Yes
- **Page title:** My Applications
- **Path:** `/student/dashboard`
- **Access:** Role (Candidate)

#### Contextual Filter
- **User ID:** Current user
- Filter to show only applications by the logged-in user

### Step 4: Create Public Topics View

#### Basic Settings
- **View name:** Available Topics
- **Machine name:** `available_topics`
- **Show:** Content of type Internship Topic
- **Create a page:** Yes
- **Page title:** Available Internship Topics
- **Path:** `/internships/topics`
- **Access:** Permission (View published content)

#### Display Format
- **Format:** Grid or Cards
- **Fields:** Title, Faculty, Department, Duration, Students Required, Deadline
- **Filters:** Department (exposed), Faculty (exposed), Status = Active

---

## Workflow Configuration

### Step 1: Set Up Status Workflow

Create a workflow for application status transitions:

Navigate to **Configuration > Workflow > Workflows** (`/admin/config/workflow/workflows`)

#### Create Internship Application Workflow
- **Label:** Internship Application Status
- **Machine name:** `internship_application_status`
- **Type:** Content moderation
- **Apply to:** Internship Application content type

#### Define States
1. **Submitted** (initial state)
2. **Under Review**
3. **Selected**
4. **Waitlisted**  
5. **Rejected**
6. **Offer Sent**
7. **Joined**
8. **Completed**
9. **Discontinued**

#### Define Transitions
- Submitted → Under Review (Faculty)
- Under Review → Selected/Waitlisted/Rejected (Faculty)
- Selected → Offer Sent (Dean SA)
- Offer Sent → Joined (Dean SA)
- Joined → Completed/Discontinued (Faculty/Dean SA)
- Waitlisted → Selected (Faculty, when position available)

### Step 2: Configure Permissions for Workflow

Set permissions for each role to manage state transitions:
- Faculty: Can transition from Submitted to Under Review to Selected/Waitlisted/Rejected
- Dean SA: Can transition from Selected to Offer Sent to Joined
- System: Automated transitions based on rules

---

## Administrative Tasks

### Step 1: User Management

#### Adding Faculty Members
1. Navigate to **People > Add user** (`/admin/people/create`)
2. Fill user details
3. Assign "Faculty" role
4. Set department in user profile
5. Send account notification email

#### Bulk User Import
1. Use User Import module (if needed)
2. Prepare CSV with user data
3. Map fields correctly
4. Assign appropriate roles
5. Verify imports

### Step 2: Content Management

#### Managing Topics (Summer Internships)
1. Navigate to **Content > Add content > Internship Topic**
2. Fill topic details
3. Set faculty and department
4. Configure application deadline
5. Publish topic

#### Monitoring Applications
1. Use admin dashboard views
2. Filter by status, date, department
3. Export reports as needed
4. Generate PDF summaries

### Step 3: System Maintenance

#### Regular Tasks
- Monitor email queue and delivery
- Review and approve applications
- Update user roles and permissions
- Clean up old files and submissions
- Generate periodic reports
- Backup webform configurations

#### Seasonal Tasks (Summer Internships)
- Create annual announcements
- Reset application deadlines
- Archive previous year's data
- Update topic offerings
- Generate final reports

---

## User Workflows

### For Faculty Members

#### Creating Topics (Summer Internships)
1. Log in to the system
2. Navigate to **Content > Add content > Internship Topic**
3. Fill in all required details
4. Save and publish

#### Reviewing Applications
1. Access Faculty Dashboard
2. Filter applications by topic/status
3. Click on application to review details
4. Mark status as Selected/Waitlisted/Rejected
5. Add notes if needed

#### Managing Completed Internships
1. Monitor joined candidates
2. Upload project reports (if applicable)
3. Mark completion status
4. Verify certificate generation

### For Students/Candidates

#### Applying for Internships
1. Create user account (auto-assigned Candidate role)
2. Browse available topics/programs
3. Complete application form
4. Upload required documents
5. Submit application
6. Monitor status through dashboard

#### Tracking Application Status
1. Log in to student dashboard
2. View application status
3. Respond to offers if selected
4. Download certificates when completed

### For Admin Staff (Dean SA/Coordinator)

#### Publishing Announcements
1. Navigate to **Content > Add content > Internship Announcement**
2. Create comprehensive announcement
3. Set publication dates
4. Distribute via email/website

#### Managing Selections and Offers
1. Monitor faculty selections
2. Generate and send offer letters
3. Track candidate responses
4. Manage waitlist promotions
5. Update joining status

#### Generating Reports
1. Access admin dashboard
2. Apply filters for desired data
3. Export reports in various formats
4. Generate PDF summaries
5. Create statistical analyses

---

## Troubleshooting

### Common Issues and Solutions

#### Email Delivery Problems
**Issue:** Emails not being sent
**Solutions:**
- Check SMTP configuration
- Verify email queue processing
- Test with different email addresses
- Check server email logs

#### File Upload Issues  
**Issue:** Document uploads failing
**Solutions:**
- Check file size limits
- Verify file type restrictions
- Ensure proper folder permissions
- Check private file path configuration

#### Permission Denied Errors
**Issue:** Users cannot access certain functions
**Solutions:**
- Review role permissions
- Check content type access settings
- Verify workflow permissions
- Test with admin account

#### Performance Issues
**Issue:** System running slowly
**Solutions:**
- Enable Drupal caching
- Optimize database queries
- Review view configurations
- Check server resources

### Getting Help

#### Support Resources
- Module documentation in `/docs/` folder
- Drupal community forums
- Webform module documentation
- Site administrator contact

#### Reporting Issues
When reporting issues, include:
- User role and permissions
- Steps to reproduce the problem
- Error messages (if any)
- Browser and system information
- Screenshots (if applicable)

---

This user guide provides comprehensive instructions for setting up and managing the AVT Internship Management System. All configurations are done through Drupal's web interface, making it easy for administrators to maintain and modify the system as requirements change.