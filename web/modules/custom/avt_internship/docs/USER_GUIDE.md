# AVT Internship Management System - User Guide

## Table of Contents
1. [Getting Started](#getting-started)
2. [Initial Setup](#initial-setup)
3. [User Role Configuration](#user-role-configuration)
4. [Content Type Setup](#content-type-setup)
5. [Field Types Reference Guide](#field-types-reference-guide)
6. [Webform Configuration](#webform-configuration)
7. [Email Template Setup](#email-template-setup)
8. [Views and Reports Setup](#views-and-reports-setup)
9. [Workflow Configuration](#workflow-configuration)
10. [Administrative Tasks](#administrative-tasks)
11. [User Workflows](#user-workflows)
12. [Troubleshooting](#troubleshooting)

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

The Topic content type is the foundation for managing faculty-created internship opportunities. Topics can be filtered by department, academic year, and displayed in organized tabs as shown in the system interface.

Navigate to **Structure > Content types** (`/admin/structure/types`) and click **Add content type**

#### Basic Settings
- **Name:** Internship Topic  
- **Machine name:** `internship_topic`
- **Description:** Faculty-created research topics for internship programs with department-wise organization and annual management
- **Title field label:** Topic Title
- **Preview before submitting:** Optional
- **Create new revisions:** Yes (to track topic changes over years)

#### Configure Fields
Click **Manage fields** and add the following fields in order:

##### 1. Topic Code and Title
- **Field type:** Text (plain)
- **Label:** Topic Code
- **Machine name:** `field_topic_code`
- **Required:** Yes
- **Maximum length:** 50
- **Widget:** Text field
- **Help text:** Unique identifier for the topic (e.g., AE01, AE02, CS15)
- **Example:** "AE01 Plume Analysis of Satellite Thrusters"
- **Validation:** Must be unique within academic year
- **Placeholder:** "AE01, CS15, ME07, etc."

##### 2. Project Description
- **Field type:** Text (formatted, long)
- **Label:** Project Description  
- **Machine name:** `field_project_description`
- **Required:** Yes
- **Text format:** Basic HTML (recommended)
- **Summary field:** Enabled (150 characters)
- **Help text:** Detailed description of the internship project including objectives, methodology, expected outcomes, and learning opportunities
- **Widget:** Text area with summary (5 rows minimum)
- **Display formatter:** Default (with summary on listings)
- **Example:** "Offers an opportunity to explore computational techniques to analyze satellite cold gas and bipropellant thrusters. Students will work with simulation software and data analysis tools."

##### 3. Department
- **Field type:** Entity reference
- **Label:** Department
- **Machine name:** `field_department`
- **Required:** Yes
- **Widget:** Select list (for controlled vocabulary)
- **Display formatter:** Label (plain text)
- **Reference type:** Taxonomy term
- **Target vocabulary:** Department (create if doesn't exist)
- **Number of values:** 1
- **Create referenced entities:** No (use predefined terms only)
- **Help text:** Select the academic department offering this internship
- **Sort criteria:** Alphabetical by term name
- **Department terms to create:**
  - Aerospace Engineering
  - Avionics
  - Chemistry  
  - Earth & Space Sciences
  - Humanities and Social Sciences
  - Mathematics
  - Physics
  - Computer Science & Engineering
  - Mechanical Engineering
  - Electrical Engineering

##### 4. Faculty Supervisor
- **Field type:** Entity reference
- **Label:** Faculty Supervisor
- **Machine name:** `field_faculty_supervisor`
- **Required:** Yes
- **Widget:** Autocomplete (tagging style)
- **Display formatter:** Label (linked to faculty profile)
- **Reference type:** User
- **Reference method:** Default
- **Target bundles:** Users with Faculty role
- **Number of values:** 1 (primary supervisor)
- **Help text:** Select the primary faculty supervisor for this internship topic
- **Auto-complete settings:** Match on username or full name
- **Access control:** Only active faculty members should be selectable
- **Display format:** "Name (Email)" for identification

##### 5. Academic Year
- **Field type:** List (text)
- **Label:** Academic Year
- **Machine name:** `field_academic_year`
- **Required:** Yes
- **Widget:** Select list
- **Display formatter:** Default
- **Default value:** Current academic year
- **Allowed values:** (Update annually)
  ```
  2024-25|Academic Year 2024-25
  2025-26|Academic Year 2025-26
  2026-27|Academic Year 2026-27
  2027-28|Academic Year 2027-28
  2028-29|Academic Year 2028-29
  ```
- **Help text:** Select the academic year for which this topic is available
- **Usage:** For filtering topics in webforms and archival management
- **Administrative note:** Update this list annually before new topic creation

##### 6. Period (Date Range)
- **Field type:** Date range
- **Label:** Internship Period
- **Machine name:** `field_internship_period`
- **Required:** Yes
- **Widget:** Date range picker
- **Display formatter:** Default date range format
- **Help text:** Select the start and end dates for the internship period
- **Example:** June 02, 2025 - July 20, 2025
- **Validation:** End date must be after start date, minimum 4 weeks duration

##### 7. Number of Positions
- **Field type:** Number (integer)
- **Label:** Number of Positions Available
- **Machine name:** `field_positions_available`
- **Required:** Yes
- **Widget:** Number field
- **Display formatter:** Default with suffix
- **Minimum value:** 1
- **Maximum value:** 10 (configurable based on capacity)
- **Step:** 1
- **Suffix:** positions
- **Default value:** 1
- **Help text:** Maximum number of students that can be accommodated for this topic
- **Business rule:** Consider lab capacity, supervision load, and resource availability
- **Example:** "AE01 Plume Analysis (1/2 positions)" in listings

##### 8. Eligibility Criteria
- **Field type:** Text (formatted, long)
- **Label:** Eligibility & Prerequisites  
- **Machine name:** `field_eligibility_criteria`
- **Required:** Yes (recommended to fill)
- **Widget:** Text area (4 rows minimum)
- **Display formatter:** Default
- **Text format:** Basic HTML
- **Help text:** Specify the eligibility requirements including academic qualifications, course completions, skills, and minimum CGPA
- **Example content:**
  - Completion of 6th semester B.Tech in Aerospace/Mechanical Engineering or equivalent
  - CGPA 6.5 AND ABOVE  
  - Knowledge of MATLAB, Python, or similar programming languages
  - Background in fluid mechanics and thermodynamics preferred
- **Placeholder text:** "Enter academic requirements, skills, software knowledge, and minimum CGPA..."
- **Format guidance:** Use bullet points for clarity

##### 9. Topic Status
- **Field type:** List (text)
- **Label:** Topic Status
- **Machine name:** `field_topic_status`
- **Required:** Yes
- **Widget:** Select list
- **Display formatter:** Default with color coding
- **Default value:** draft
- **Allowed values:**
  ```
  draft|Draft (not visible to students)
  active|Active (accepting applications) 
  filled|Filled (all positions occupied)
  closed|Closed (application period ended)
  archived|Archived (past academic year)
  cancelled|Cancelled (topic withdrawn)
  ```
- **Help text:** Current status of this internship topic
- **Automation:** Auto-update based on application deadlines and selections
- **Color coding:** Green=Active, Blue=Draft, Yellow=Filled, Gray=Closed, Red=Cancelled

##### 10. Application Deadline
- **Field type:** Date
- **Label:** Application Deadline
- **Machine name:** `field_application_deadline` 
- **Required:** Yes
- **Widget:** Date picker (HTML5)
- **Display formatter:** Medium date format
- **Default value:** +30 days from current date
- **Validation:** Must be before period start date  
- **Help text:** Last date for receiving applications for this topic
- **Business rules:**
  - Minimum 2 weeks before internship start date
  - Consider selection and notification timeline
  - Coordinated deadline across all topics in same academic year

#### Topic Management Workflow

##### Content Creation Form Settings
Configure the form display order for faculty topic creation:

**Form Display Order:**
1. **Topic Code and Title** (at top for identification)
2. **Department** (required for organization)  
3. **Academic Year** (for filtering and archival)
4. **Faculty Supervisor** (auto-populate current user if possible)
5. **Project Description** (main content area)
6. **Internship Period** (start and end dates)
7. **Number of Positions** (capacity planning)
8. **Eligibility Criteria** (requirements)
9. **Application Deadline** (timeline)
10. **Topic Status** (default to 'draft')

##### Display Settings for Public Listings
Configure how topics appear in different contexts:

**Teaser Display (for listings):**
- Topic Code and Title (linked)
- Faculty Supervisor name and email
- Department badge
- Number of positions available
- Application deadline with countdown

**Card Display (for department tabs):**
- Topic code and title
- Faculty supervisor info
- Project description summary
- Eligibility criteria excerpt  
- Period dates
- Positions available

**Full Display (individual topic page):**
- All fields with full formatting
- Related topics from same faculty
- Application button (if active and deadline not passed)

##### Permission Configuration
Set up role-based access for topic management:

**Faculty Permissions:**
- Create new topics
- Edit own topics only  
- View all active topics in their department
- Cannot change topic status to 'active' (requires coordinator approval)

**Coordinator Permissions:**
- View and edit all topics system-wide
- Change topic status (activate, close, archive)
- Bulk operations on topics
- Manage application deadlines

**Administrator Permissions:**
- Full access to all topics and configurations
- Manage academic year lists
- Configure topic display settings
- Access topic creation reports and analytics

**Student/Public Permissions:**
- View active topics only (through webform integration)
- No direct access to topic content type
- Access filtered by academic year and department

### Step 1b: Topic-Webform Integration & Preference Management

This section covers how to dynamically link topic listings with webform dropdowns and handle student preference selection.

#### Creating Dynamic Topic Selection in Webforms

##### Setting up Topic Reference Fields
When creating webforms, use **Entity Reference** elements to connect with topics:

**Webform Element Configuration:**
- **Element Type:** Entity reference
- **Element Key:** `topic_preferences`
- **Title:** Select Your Topic Preferences
- **Reference Type:** Content
- **Target Type:** Internship Topic (`internship_topic`)
- **Selection Handler:** Default + Conditions
- **Multiple Values:** Yes (for preference ranking)
- **Maximum Items:** 3 (for 1st, 2nd, 3rd preferences)

##### Filtering Topics by Academic Year and Department

**Selection Conditions (add to webform element):**
```yaml
# Filter by current academic year
conditions:
  field_academic_year:
    value: '2025-26'  # Update annually
    operator: '='
  field_topic_status:
    value: 'active'
    operator: '='
```

**Advanced Filtering Options:**
1. **Department-wise filtering:** Add department selection first, then filter topics
2. **Eligibility-based filtering:** Show only topics matching student's profile
3. **Availability filtering:** Hide topics where positions are filled

##### Implementing Preference Selection System

Create separate webform elements for each preference level:

**First Preference:**
```yaml
first_preference:
  '#type': entity_autocomplete
  '#title': 'First Preference Topic'
  '#target_type': node
  '#selection_handler': 'default:node'
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
    sort:
      field: field_topic_code
      direction: ASC
  '#required': true
```

**Second Preference:**
```yaml
second_preference:
  '#type': entity_autocomplete  
  '#title': 'Second Preference Topic'
  '#target_type': node
  '#selection_handler': 'default:node'
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
  '#required': false
  '#states':
    invisible:
      ':input[name="first_preference"]':
        empty: true
```

**Third Preference:**
```yaml
third_preference:
  '#type': entity_autocomplete
  '#title': 'Third Preference Topic' 
  '#target_type': node
  '#selection_handler': 'default:node'
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
  '#required': false
  '#states':
    invisible:
      ':input[name="second_preference"]':
        empty: true
```

#### Department-wise Topic Display

##### Creating Tabbed Interface
To replicate the department-wise tabbed interface shown in the screenshot:

**View Configuration:**
1. Create a **View** of Topic content type
2. Add **Contextual Filter** for Department field
3. Configure **Block Display** for each department
4. Use **Tab** formatting or custom theming

**Department Tab Structure:**
```
- Aerospace (Filter: department = aerospace)
- Avionics (Filter: department = avionics) 
- Chemistry (Filter: department = chemistry)
- Earth & Space Sciences (Filter: department = earth_space)
- Humanities & Social Sciences (Filter: department = humanities)
- Mathematics (Filter: department = mathematics)
- Physics (Filter: department = physics)
```

##### Block Configuration for Each Department
Create department-specific blocks that can be embedded in webforms:

**Block Settings:**
- **Block Type:** View Block
- **View:** Topic Listing 
- **Display:** Department Filter
- **Context:** Department Term ID
- **Cache:** Per department, refreshed daily

#### Annual Topic Management

##### Topic Lifecycle Management

**Beginning of Academic Year:**
1. **Archive Previous Year Topics:**
   - Bulk update previous year topics to 'archived' status
   - Remove from active webform selections
   - Preserve for reporting and reference

2. **Prepare for New Topics:**
   - Update Academic Year field options
   - Clear previous selections in webforms
   - Notify faculty to create new topics

**During Application Period:**
1. **Monitor Topic Status:**
   - Auto-update status based on applications received
   - Mark as 'filled' when positions are occupied
   - Close applications after deadline

2. **Track Preferences:**
   - Monitor first/second/third choice selections
   - Generate preference analysis reports
   - Assist faculty with selection process

##### Automated Status Updates

**Create Rules/Actions for:**
1. **Deadline Management:**
   - Auto-close topics after application deadline
   - Send notifications to faculty
   - Update webform availability

2. **Capacity Management:**
   - Mark as 'filled' when positions reached
   - Remove from future selections
   - Notify students of unavailability

#### Faculty Topic Creation Workflow

##### Annual Topic Creation Process
**Step-by-Step Faculty Workflow:**

1. **Access Topic Creation:**
   - Navigate to `/node/add/internship-topic`
   - Or use Faculty Dashboard quick link

2. **Complete Required Information:**
   - Enter unique topic code (e.g., AE01, CS15)
   - Select correct academic year (current year)
   - Choose appropriate department
   - Add comprehensive project description

3. **Set Timeline and Capacity:**
   - Define internship period dates
   - Specify number of available positions
   - Set application deadline (coordinated)

4. **Define Requirements:**
   - List eligibility criteria clearly
   - Include prerequisite courses
   - Specify required skills and software

5. **Submit for Review:**
   - Save as 'Draft' initially
   - Coordinator reviews and activates
   - Becomes available in webforms

##### Topic Reuse and Templates
**Efficiency Features:**
- **Clone Previous Year Topics:** Copy and update dates/requirements
- **Template Topics:** Create reusable topic templates
- **Bulk Operations:** Update multiple topics simultaneously
- **Import/Export:** Share topics across departments

### Step 2: Create Internship Application Content Type

Navigate to **Structure > Content types** and click **Add content type**

#### Basic Settings
- **Name:** Internship Application
- **Machine name:** `internship_application`
- **Description:** Student applications for all program types with comprehensive tracking and workflow management
- **Features:** Multi-program support, document management, review assignment
- **Integration:** Webform submissions create application entities automatically

#### Configure Fields

##### 1. Application Type
- **Field type:** List (text)
- **Label:** Application Type
- **Machine name:** `field_application_type`
- **Required:** Yes
- **Widget:** Select list (single selection)
- **Display formatter:** Default with program details
- **Default value:** summer (most common)
- **Allowed values:**
  ```
  summer|Summer Internship (6-8 weeks, topic-based)
  year_round|Year Round Internship (flexible, faculty-based)
  phd_visit|Ph.D. Visiting Student (research collaboration)
  ```
- **Help text:** Select the type of internship program you're applying for
- **Dependencies:** Determines required fields (topic vs faculty preference)
- **Validation:** Affects workflow and approval process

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
- **Widget:** Select list (admin only)
- **Display formatter:** Status badge with color coding
- **Default value:** submitted
- **Access control:** Read-only for students, editable by faculty/admin
- **Allowed values:**
  ```
  draft|Draft (incomplete application)
  submitted|Submitted (awaiting review)
  under_review|Under Review (faculty reviewing)
  selected|Selected (chosen for internship)
  waitlisted|Waitlisted (backup candidate)
  rejected|Rejected (not selected)
  offer_sent|Offer Sent (awaiting student response)
  accepted|Accepted (student confirmed)
  joined|Joined (internship started)
  completed|Completed (internship finished)
  discontinued|Discontinued (terminated early)
  ```
- **Workflow:** Automatic transitions based on actions
- **Notifications:** Email triggers on status changes
- **Color coding:** Gray=Draft, Blue=Submitted, Yellow=Review, Green=Selected, Red=Rejected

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
- **Label:** Final Project Report
- **Machine name:** `field_project_report`
- **Required:** No (required at completion)
- **Widget:** File upload with progress bar
- **Display formatter:** Generic file with download link
- **File extensions:** pdf, doc, docx (PDF preferred)
- **Maximum file size:** 25 MB
- **File directory:** private://internship/reports/[date:custom:Y]/[user:uid]
- **Multiple values:** No (single final report)
- **Description field:** Enabled (report title/summary)
- **Help text:** Upload your final internship project report (PDF format recommended, max 25MB)
- **Access control:** Private files, accessible to faculty and admin only
- **Validation:** File uploaded only when status is 'completed'

##### 12. Assigned Reviewer
- **Field type:** Entity reference
- **Label:** Assigned Reviewer
- **Machine name:** `field_assigned_reviewer`
- **Required:** No
- **Reference type:** User
- **Target bundles:** Users with Faculty/Admin roles
- **Widget:** Autocomplete (tagging style)
- **Help text:** Admin can assign to any faculty member for review
- **Access control:** Admin only can assign/change

##### 13. Academic Year
- **Field type:** List (text)
- **Label:** Academic Year
- **Machine name:** `field_academic_year`
- **Required:** Yes
- **Widget:** Select list
- **Default value:** Current academic year
- **Allowed values:**
  ```
  2024-25|Academic Year 2024-25
  2025-26|Academic Year 2025-26
  2026-27|Academic Year 2026-27
  ```
- **Help text:** Academic year for this application (matches webform year)

##### 14. Review Notes
- **Field type:** Text (formatted, long)
- **Label:** Review Notes
- **Machine name:** `field_review_notes`
- **Required:** No
- **Widget:** Text area with rich text editor
- **Access control:** Faculty and Admin only
- **Help text:** Internal reviewer comments and feedback

##### 15. Final Decision Date
- **Field type:** Date
- **Label:** Final Decision Date
- **Machine name:** `field_final_decision_date`
- **Required:** No
- **Widget:** HTML5 date picker
- **Default value:** Set automatically when status changes to selected/rejected

##### 16. Documents Package
- **Field type:** Entity reference
- **Label:** Documents Package
- **Machine name:** `field_documents_package`
- **Required:** Yes
- **Reference type:** Webform submission
- **Target bundles:** Webform submission entity
- **Help text:** Links to original webform submission with all documents

#### Application Management Features

##### 🔄 Workflow Management
- Status-based workflow with automatic notifications
- Deadline tracking for each stage
- Email triggers on status changes

##### 👥 Flexible Assignment
- Admin can assign applications to any faculty member
- Role-based permissions for review access
- Notification system for assigned reviewers

##### 📊 Multi-Program Support
- Single content type handles all three internship programs
- Type-specific field visibility and requirements
- Conditional field logic based on application type

##### 📎 Document Integration
- Direct link to webform submissions
- Secure document access and management
- Private file storage for confidential documents

### Step 3: Create Supervisor Recommendation Content Type

Navigate to **Structure > Content types** and click **Add content type**

#### Basic Settings
- **Name:** Supervisor Recommendation
- **Machine name:** `supervisor_recommendation`
- **Description:** External supervisor recommendations for Ph.D. visiting students with secure collection system
- **Features:** Email-based submission, privacy protection, digital signatures
- **Integration:** Links to Ph.D. application entities with status tracking

#### Configure Fields

##### 1. Recommendation ID
- **Field type:** Text (plain)
- **Label:** Recommendation ID
- **Machine name:** `field_recommendation_id`
- **Required:** Yes
- **Widget:** Textfield
- **Max length:** 20 characters
- **Default value:** Auto-generated (e.g., REC2025001)
- **Help text:** Unique identifier for this recommendation

##### 2. Related Application
- **Field type:** Entity reference
- **Label:** Related Application
- **Machine name:** `field_related_application`
- **Required:** Yes
- **Reference type:** Content
- **Target bundles:** Internship Application
- **Widget:** Autocomplete (tagging style)
- **Help text:** Links to Ph.D. application this recommendation supports

##### 3. Supervisor Name
- **Field type:** Text (plain)
- **Label:** Supervisor Name
- **Machine name:** `field_supervisor_name`
- **Required:** Yes
- **Max length:** 100 characters
- **Help text:** Full name of recommending supervisor

##### 4. Supervisor Title
- **Field type:** Text (plain)
- **Label:** Supervisor Title
- **Machine name:** `field_supervisor_title`
- **Required:** Yes
- **Max length:** 150 characters
- **Help text:** Academic position/designation

##### 5. Institution/University
- **Field type:** Text (plain)
- **Label:** Institution/University
- **Machine name:** `field_institution_university`
- **Required:** Yes
- **Max length:** 200 characters
- **Help text:** Supervisor's affiliated institution

##### 6. Email Address
- **Field type:** Email
- **Label:** Email Address
- **Machine name:** `field_email_address`
- **Required:** Yes
- **Widget:** Email textfield
- **Validation:** Email format validation
- **Help text:** Used for recommendation submission link

##### 7. Phone Number
- **Field type:** Telephone
- **Label:** Phone Number
- **Machine name:** `field_phone_number`
- **Required:** No
- **Widget:** Telephone textfield
- **Help text:** International format support, contact verification

##### 8. Relationship Duration
- **Field type:** Text (plain)
- **Label:** Relationship Duration
- **Machine name:** `field_relationship_duration`
- **Required:** Yes
- **Max length:** 100 characters
- **Help text:** How long they've known the candidate

##### 9. Recommendation Letter
- **Field type:** File
- **Label:** Recommendation Letter
- **Machine name:** `field_recommendation_letter`
- **Required:** Yes
- **File extensions:** pdf
- **Maximum file size:** 10 MB
- **File directory:** private://recommendations/[date:custom:Y]/[user:uid]
- **Help text:** PDF recommendation letter (private storage for confidentiality)

##### 10. Recommendation Text
- **Field type:** Text (formatted, long)
- **Label:** Recommendation Text
- **Machine name:** `field_recommendation_text`
- **Required:** No
- **Widget:** Text area with rich text editor
- **Text format:** Basic HTML
- **Help text:** Alternative to file upload for written recommendations

##### 11. Overall Rating
- **Field type:** List (text)
- **Label:** Overall Rating
- **Machine name:** `field_overall_rating`
- **Required:** Yes
- **Widget:** Select list
- **Allowed values:**
  ```
  excellent|Excellent
  very_good|Very Good
  good|Good
  satisfactory|Satisfactory
  ```

##### 12. Research Aptitude Rating
- **Field type:** Number (integer)
- **Label:** Research Aptitude Rating
- **Machine name:** `field_research_aptitude_rating`
- **Required:** Yes
- **Widget:** Number field
- **Minimum:** 1
- **Maximum:** 10
- **Suffix:** "/10"
- **Help text:** Rate research aptitude on scale 1-10

##### 13. Submission Date
- **Field type:** Date
- **Label:** Submission Date
- **Machine name:** `field_submission_date`
- **Required:** Yes
- **Widget:** HTML5 date picker
- **Default value:** Current date
- **Help text:** When recommendation was submitted

##### 14. Verification Status
- **Field type:** List (text)
- **Label:** Verification Status
- **Machine name:** `field_verification_status`
- **Required:** Yes
- **Widget:** Select list
- **Default value:** pending
- **Allowed values:**
  ```
  pending|Pending
  verified|Verified
  rejected|Rejected
  ```

##### 15. Verification Code
- **Field type:** Text (plain)
- **Label:** Verification Code
- **Machine name:** `field_verification_code`
- **Required:** Yes
- **Max length:** 50 characters
- **Default value:** Auto-generated unique code
- **Help text:** Unique verification identifier

##### 16. Digital Signature
- **Field type:** Text (formatted)
- **Label:** Digital Signature
- **Machine name:** `field_digital_signature`
- **Required:** No
- **Widget:** Text area with basic HTML
- **Text format:** Basic HTML
- **Help text:** Digital signature or authentication method

#### Recommendation Management Features

##### 🔒 Secure Submission
- Email-based secure links with verification codes
- Authentic recommendation collection system
- Protected submission process

##### 📧 Automated Workflow
- Automatic email invitations to supervisors
- Deadline reminders and follow-up notifications
- Status-based email triggers

##### 🛡️ Privacy Protection
- Private file storage for all recommendation documents
- Role-based access ensuring recommendation confidentiality
- Secure data handling throughout process

##### ✅ Verification System
- Multi-step verification process
- Status tracking and authenticity validation
- Verification code system for security

### Step 4: Create Department Taxonomy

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

### 🎯 Field Configuration Tips & Best Practices

#### Post-Creation Field Management

##### Modifying Existing Fields
⚠️ **Important:** Some field settings cannot be changed after creation:
- Field type (Text to Number, etc.)
- Multiple values setting (single to multiple)
- Entity reference target type

**Modifiable settings:**
- Labels and descriptions
- Help text and placeholder text
- Required/optional status
- Widget types and settings
- Display formatters
- Validation rules

##### Field Dependencies & Conditional Logic
For advanced conditional requirements, consider using:
- **Conditional Fields module:** Show/hide fields based on other field values
- **Field Groups:** Organize related fields into sections
- **States API:** Native Drupal conditional display

#### Common Configuration Issues & Solutions

##### Entity Reference Fields Not Showing Options
**Problem:** Dropdown is empty or missing expected options
**Solutions:**
1. Check target bundle selection
2. Verify user permissions for referenced content
3. Ensure referenced entities are published
4. Check entity reference view configuration

##### File Upload Issues
**Problem:** File uploads failing or restricted
**Solutions:**
1. Check file size limits (field settings vs server limits)
2. Verify file extension permissions
3. Ensure upload directory exists and is writable
4. Check private vs public file system configuration

##### Date Field Timezone Problems
**Problem:** Dates displaying in wrong timezone
**Solutions:**
1. Configure site timezone in Regional settings
2. Check user account timezone settings
3. Use Date API for timezone handling
4. Consider storing UTC and displaying local time

#### Field Organization Strategies

##### Grouping Related Fields
Use **Field Groups** module to organize fields:
```yaml
# Example field group structure
Basic Information:
  - Title
  - Description
  - Type

Schedule & Timing:
  - Start Date
  - End Date  
  - Duration
  - Application Deadline

Requirements & Eligibility:
  - Prerequisites
  - Department
  - Faculty

Administrative:
  - Status
  - Notes
  - Priority
```

##### Field Ordering & Display
**Content Entry Form Order:**
1. Essential fields first (Title, Type)
2. Group related fields together
3. Administrative fields last
4. Use descriptive field labels

**Display Order Considerations:**
- Most important information first
- Logical information flow
- User-friendly grouping
- Mobile-responsive layout

#### Performance Optimization

##### Field Count Guidelines
- **Recommended:** Maximum 15-20 fields per content type
- **Performance impact:** Each field adds database queries
- **Alternative:** Use field groups or referenced entities

##### Entity Reference Performance
- **Large datasets:** Use Views-based selection
- **Auto-complete:** Limit results (default 10)
- **Caching:** Enable field-level caching
- **Indexing:** Add database indexes for frequently queried fields

#### Field Access & Security

##### Permission Strategies
**Field-level permissions:**
- Use **Field Permissions** module for granular control
- Consider role-based field access
- Implement edit vs view permissions

**Common permission patterns:**
- Students: Create/edit own applications only
- Faculty: Edit topic fields, view all applications
- Admin: Full access to all fields
- Public: View published topics only

##### Data Security Considerations
**Sensitive Information:**
- Use private file system for documents
- Implement field encryption if needed
- Regular data backup strategies
- GDPR/privacy compliance

#### Troubleshooting Field Issues

##### Field Not Displaying
**Checklist:**
- [ ] Field is attached to correct content type
- [ ] Display settings configured properly
- [ ] User has view permissions
- [ ] Field has a value
- [ ] View mode includes the field

##### Field Value Not Saving
**Checklist:**
- [ ] User has edit permissions
- [ ] Field validation passing
- [ ] Required fields completed
- [ ] No PHP/JavaScript errors
- [ ] Database storage functioning

##### Widget Not Working Properly
**Common fixes:**
- Clear cache after configuration changes
- Check for module conflicts
- Verify widget compatibility with field type
- Update contributed modules
- Check browser compatibility

---

## Webform Configuration & Annual Management

### 📝 Year-wise Webform Strategy

Create separate webforms for each academic year to enable better data management and historical tracking:

#### Webform Naming Convention
- **Summer Internship 2025:** `summer_internship_2025`
- **Year Round Internship 2025:** `year_round_internship_2025`  
- **Ph.D. Visiting Student 2025:** `phd_visiting_student_2025`

#### Benefits of Year-wise Forms
- Easy student filtering by academic year
- Separate data management for each year
- Historical data preservation
- Simplified reporting and analytics
- Clean separation of application cycles

### 🎯 Faculty Topic Creation & Annual Management

#### Summer Internship Topic Workflow
Faculty members create research topics that become available for student selection in Summer Internship applications. Here's the complete annual lifecycle:

##### Phase 1: Topic Creation Period (January-February)
**Faculty Action:** Create research topics for next summer
- Navigate: Content → Add Content → Internship Topic
- Set Academic Year: 2026-27 (next year)
- Define project details, eligibility, positions
- Save as "Draft" status initially

**Admin Review:** Validate and approve topics
- Review topic quality and feasibility
- Check for duplicates across departments
- Approve and set status to "Active"
- Topics become visible in webforms

##### Phase 2: Application Process (March-May)
**Student Application:** Via webform submission
- Access Summer Internship Form 2026
- Browse topics by department tabs
- Select 1st, 2nd, 3rd preference topics
- Upload documents and submit

**Webform Integration:** Entity Reference Configuration
```yaml
Field: first_preference
Type: Entity Autocomplete
Target: node:internship_topic
Selection Criteria:
  - Academic Year: 2026-27
  - Status: Active
  - Application Deadline: >= current_date
Sort: Department, Topic Code
Display: [topic_code]: [title] (Faculty: [faculty_name])
```

##### Phase 3: Completion & Transition (July-August)
**When Summer 2025 Program Completes:**
- Archive 2025 topics (status: "Archived")
- Activate 2026 topics for applications
- Update webform references automatically
- Faculty start creating 2027 topics

#### Topic Status Lifecycle
```
Draft → Active → Filled → Completed → Archived
```

#### Faculty Dashboard Features
- **My Topics Overview:** See topics across multiple years
- **Status Tracking:** Draft → Active → Completed lifecycle
- **Application Monitoring:** See applications per topic
- **Quick Actions:** Create new, copy from previous year

#### Admin Topic Management
- **Topic Review & Approval:** Validate faculty submissions
- **Bulk Status Updates:** Manage multiple topics at once
- **Academic Year Rollover:** Automated transition process
- **Department Oversight:** Monitor topics per department

### 🔄 Complete Application Workflows

#### Summer Internship Workflow (Topic-Based)
```
Topic Creation → Student Applications → Admin Assignment → Faculty Review → Selection/Waitlist → Public Display → Offer Letter → Join → Complete
```

**Key Features:**
- Topic-based selection with preference ranking
- Waitlist automation (when selected candidate rejects)
- Public display of selected candidates
- Presentation requirement for completion

#### Year Round Internship Workflow (Faculty-Based)
```
Application → Admin Assignment → Faculty Review → Approval → Dean SA Notification → Offer Letter → Join → Complete
```

**Key Features:**
- Direct faculty approval (no waitlist)
- Dean SA auto-notification on approval
- Project report upload for completion

#### Ph.D. Visiting Student Workflow (Recommendation-Based)
```
Application → Supervisor Recommendation → Admin Assignment → Faculty Review → Approval → Dean SA Notification → Offer Letter → Join → Complete
```

**Key Features:**
- Supervisor recommendation integration
- Research collaboration focus
- Extended duration tracking

### 📊 Workflow States by Program Type

| Status | Summer | Year Round | Ph.D. | Who Can Change |
|--------|--------|------------|-------|----------------|
| Submitted | ✅ | ✅ | ✅ | Automatic (webform) |
| Assigned for Review | ✅ | ✅ | ✅ | Admin/Coordinator |
| Under Review | ✅ | ✅ | ✅ | Assigned Faculty |
| Selected | ✅ | ❌ | ❌ | Faculty |
| Waitlisted | ✅ | ❌ | ❌ | Faculty |
| Approved | ❌ | ✅ | ✅ | Faculty |
| Rejected | ✅ | ✅ | ✅ | Faculty |
| Dean SA Notified | ❌ | ✅ | ✅ | Automatic |
| Offer Sent | ✅ | ✅ | ✅ | Dean SA |
| Joined | ✅ | ✅ | ✅ | Dean SA |
| Completed | ✅ | ✅ | ✅ | Faculty/Dean SA |
| Discontinued | ✅ | ✅ | ✅ | Dean SA |

### 🎛️ Role-based Permissions

#### Admin/Coordinator
- Assign applications to any faculty
- Bulk assignment operations
- Override status changes (emergency)
- Monitor all workflows
- Generate comprehensive reports

#### Faculty
- Create summer internship topics
- Review assigned applications
- Select/Waitlist/Reject (Summer)
- Approve/Reject (Year Round, PhD)
- Mark completion status
- Add review comments

#### Dean SA
- Send official offer letters
- Manage joining process
- Update ID card information
- Mark discontinuation
- Oversee all programs

#### Students
- Submit applications via webforms
- Track application status
- Upload required documents
- Accept/reject offers
- View certificates

## Field Types Reference Guide

This section provides comprehensive information about Drupal field types used in the internship management system. Understanding these field types will help you create better content structures and make informed decisions when customizing the system.

### 📝 Text Fields

#### Text (Plain)
**Best for:** Short text without formatting (names, codes, IDs)
- **Maximum length:** 255 characters
- **Configuration options:**
  - Maximum length
  - Default value
  - Placeholder text
- **Example usage:** ID Card Number, Reference Code, Short titles
- **Validation:** Automatically validates maximum length

#### Text (Formatted)
**Best for:** Text that needs basic formatting (descriptions, notes)
- **Features:** Rich text editor, HTML tags allowed
- **Configuration options:**
  - Text format (Basic HTML, Full HTML, Plain text)
  - Summary field (optional)
  - Default value
- **Example usage:** Topic descriptions, admin notes, instructions
- **Security:** Text format determines allowed HTML tags

#### Text (Formatted, Long)
**Best for:** Extended content with formatting (detailed descriptions, requirements)
- **Features:** Unlimited length, rich text editor, summary support
- **Configuration options:**
  - Text format selection
  - Summary field length
  - Rows in editor
- **Example usage:** Prerequisites, detailed project descriptions, evaluation criteria
- **Performance:** Consider caching for frequently accessed content

### 🔢 Number Fields

#### Number (Integer)
**Best for:** Whole numbers (counts, quantities, IDs)
- **Range:** -2,147,483,648 to 2,147,483,647
- **Configuration options:**
  - Minimum value
  - Maximum value
  - Step (increment)
  - Prefix/Suffix text
- **Example usage:** Number of students required, duration in weeks, priority ranking
- **Validation:** Automatic range and integer validation

#### Number (Decimal)
**Best for:** Decimal numbers (percentages, ratings, measurements)
- **Precision:** Up to 10 digits with 2 decimal places (configurable)
- **Configuration options:**
  - Precision (total digits)
  - Scale (decimal places)
  - Minimum/Maximum values
  - Step increment
- **Example usage:** CGPA, evaluation scores, budget amounts
- **Storage:** Fixed-point arithmetic for accuracy

#### Number (Float)
**Best for:** Scientific numbers with varying precision
- **Range:** Approximately ±1.18e-38 to ±3.40e+38
- **Configuration options:**
  - Minimum/Maximum values
  - Step increment
  - Prefix/Suffix
- **Example usage:** Statistical calculations, scientific measurements
- **Note:** Use decimal for financial calculations

### 📅 Date and Time Fields

#### Date
**Best for:** Date-only values (deadlines, start dates, birth dates)
- **Format:** YYYY-MM-DD
- **Configuration options:**
  - Default value (current date, specific date, or relative)
  - Date format display
  - Calendar widget settings
- **Example usage:** Application deadline, period start/end dates
- **Timezone:** Stored in UTC, displayed in user's timezone

#### Date Range
**Best for:** Events with start and end dates
- **Components:** Start date and end date
- **Configuration options:**
  - Required start/end dates
  - Default values
  - Display format
- **Example usage:** Internship periods, conference dates, application windows
- **Validation:** Ensures end date is after start date

#### Datetime
**Best for:** Date and time combinations (appointments, timestamps)
- **Format:** YYYY-MM-DD HH:MM:SS
- **Configuration options:**
  - Date and time format
  - Increment (5 min, 15 min, etc.)
  - Default value options
- **Example usage:** Interview schedules, submission timestamps
- **Timezone handling:** Stores UTC, displays in user timezone

### 🔗 Reference Fields

#### Entity Reference
**Best for:** Linking to other content (users, nodes, taxonomy terms)
- **Target types:** Content, Users, Taxonomy terms, Files, etc.
- **Configuration options:**
  - Target entity type
  - Target bundles (content types, user roles, vocabularies)
  - Reference method (default, views)
  - Number of values (single/multiple)
- **Example usage:** Faculty reference, department selection, topic linking
- **Performance:** Use entity reference views for large datasets

##### Entity Reference - User
**Specific for:** Referencing user accounts
- **Common configurations:**
  - Target roles (Faculty, Student, Admin)
  - Display format (username, full name, email)
  - Auto-complete settings
- **Example usage:** Faculty supervisor, application candidate, evaluator
- **Security:** Respects user access permissions

##### Entity Reference - Content
**Specific for:** Linking to other content items
- **Common configurations:**
  - Target content types
  - Published content only
  - Sort criteria
- **Example usage:** Related internship topics, prerequisite courses
- **Relationships:** Enables complex content relationships

##### Entity Reference - Taxonomy
**Specific for:** Categorization and tagging
- **Common configurations:**
  - Target vocabulary
  - Create referenced entities
  - Hierarchy handling
- **Example usage:** Departments, skills, categories, tags
- **Benefits:** Consistent categorization across content

### 📋 Selection Fields

#### List (Text)
**Best for:** Predefined text options (status, types, categories)
- **Storage:** Stores the key value
- **Configuration options:**
  - Allowed values list (key|label format)
  - Number of values (single/multiple)
  - Widget type (select, radios, checkboxes)
- **Example usage:** Application status, internship type, priority levels
- **Format:** `key|Label` (e.g., `submitted|Submitted`)

#### List (Integer) 
**Best for:** Predefined numeric options with labels
- **Storage:** Stores integer values
- **Configuration options:**
  - Allowed values (number|label)
  - Multiple values support
  - Widget selection
- **Example usage:** Rating scales (1|Poor, 2|Fair, 3|Good, 4|Excellent)
- **Benefits:** Numeric storage enables calculations

#### Boolean
**Best for:** Yes/No, True/False, On/Off options
- **Storage:** 1 (TRUE) or 0 (FALSE)
- **Configuration options:**
  - On/Off labels
  - Display format
  - Default value
- **Example usage:** Active status, agreement checkboxes, feature flags
- **Display options:** Checkbox, select list, radio buttons

### 📁 File and Media Fields

#### File
**Best for:** Document uploads (PDFs, Word docs, spreadsheets)
- **Configuration options:**
  - Allowed file extensions
  - Maximum file size
  - File directory path
  - Description field
- **Example usage:** Project reports, transcripts, certificates, resumes
- **Security:** File extension validation, virus scanning (with modules)
- **Storage:** Private or public file system

#### Image
**Best for:** Picture uploads with processing options
- **Additional features:** Image styles, alt text, title attributes
- **Configuration options:**
  - Image resolution restrictions
  - Image styles for display
  - Alt and title text fields
- **Example usage:** Profile photos, project images, certificates
- **Processing:** Automatic resizing, format conversion

### ⚙️ Advanced Field Configuration

#### Field Settings vs Instance Settings
- **Field Settings:** Apply to all instances (storage, type)
- **Instance Settings:** Specific to each field instance (labels, help text, required)

#### Widget Configuration
- **Purpose:** Controls how users input data
- **Common widgets:**
  - Textfield vs Textarea
  - Select list vs Radio buttons vs Checkboxes
  - Autocomplete vs Select list for references
  - Date popup vs Text field

#### Display Formatters
- **Purpose:** Controls how field values are displayed
- **Common formatters:**
  - Plain text vs Trimmed vs Summary
  - Date formats (short, medium, long, custom)
  - Link formatting for references
  - File download links vs embedded display

### 🔧 Field Configuration Best Practices

#### Naming Conventions
- **Machine names:** Use consistent prefixes (`field_`, descriptive names)
- **Labels:** Clear, user-friendly names
- **Help text:** Provide context and examples
- **Placeholder text:** Show expected format

#### Required Fields Strategy
- **Core data:** Make essential fields required
- **User experience:** Balance completeness with usability
- **Conditional requirements:** Use field dependencies when possible

#### Validation and Constraints
- **Data integrity:** Set appropriate limits and formats
- **User feedback:** Provide clear error messages
- **Business rules:** Implement custom validation when needed

#### Performance Considerations
- **Field count:** Limit fields per content type (recommended: <20)
- **Reference fields:** Use views-based selection for large datasets
- **File fields:** Consider file size and storage implications
- **Caching:** Configure field-level caching appropriately

### 🎯 Field Selection Guidelines

#### Choosing the Right Field Type

| Use Case | Recommended Field Type | Notes |
|----------|------------------------|--------|
| Short text (< 255 chars) | Text (plain) | Names, codes, titles |
| Long text with formatting | Text (formatted, long) | Descriptions, requirements |
| Whole numbers | Number (integer) | Counts, durations, IDs |
| Decimal values | Number (decimal) | CGPA, ratings, currency |
| Date only | Date | Deadlines, birth dates |
| Date + Time | Datetime | Appointments, timestamps |
| Yes/No options | Boolean | Flags, agreements |
| Fixed options list | List (text) | Status, types, categories |
| Link to users | Entity reference (User) | Faculty, students |
| Link to content | Entity reference (Content) | Related topics, prerequisites |
| Categories/tags | Entity reference (Taxonomy) | Departments, skills |
| File uploads | File | Documents, reports |
| Images | Image | Photos, diagrams |

#### Common Mistakes to Avoid
- **Using text fields for structured data** → Use appropriate field types
- **Creating too many optional fields** → Focus on essential data
- **Inconsistent naming conventions** → Follow established patterns
- **Missing help text** → Always provide guidance
- **Ignoring permissions** → Configure field-level access properly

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

##### Faculty Review Section (Admin Only)
```yaml
faculty_review_section:
  '#type': webform_section
  '#title': 'Faculty Review'
  '#access_create_roles':
    - administrator
    - dean_sa
    - faculty
  '#access_update_roles':
    - administrator
    - dean_sa
    - faculty
  '#access_view_roles':
    - administrator
    - dean_sa
    - faculty

faculty_review_status:
  '#type': select
  '#title': 'Faculty Review Status'
  '#options':
    pending: 'Pending Review'
    accept: 'Accept'
    reject: 'Reject'
  '#default_value': 'pending'
  '#required': false
  '#access_create_roles':
    - administrator
    - dean_sa
    - faculty
  '#access_update_roles':
    - administrator
    - dean_sa
    - faculty

faculty_comments:
  '#type': textarea
  '#title': 'Faculty Comments'
  '#required': false
  '#access_create_roles':
    - administrator
    - dean_sa
    - faculty
  '#access_update_roles':
    - administrator
    - dean_sa
    - faculty

faculty_reviewer:
  '#type': textfield
  '#title': 'Faculty Reviewer'
  '#default_value': '[current-user:display-name]'
  '#disabled': true

faculty_review_date:
  '#type': date
  '#title': 'Review Date'
  '#default_value': '[current-date:html_date]'
  '#disabled': true
```

**Important Configuration Notes:**

📌 **Faculty Review Status Options:**
The status options in the `faculty_review_status` field should match the values used in the faculty dashboard system. The system is designed to dynamically read these options and display them throughout the interface.

**Default Status Values:**
- `pending` → "Pending Review" 
- `accept` → "Accept"
- `reject` → "Reject"

**Adding Custom Status Options:**
You can add more status options to suit your workflow:
```yaml
'#options':
  pending: 'Pending Review'
  accept: 'Accept'
  reject: 'Reject'
  under_review: 'Under Review'
  on_hold: 'On Hold'
```

**How the System Uses These Values:**
1. **Statistics Dashboard:** Automatically generates statistics cards for each status option
2. **Status Badges:** Displays status with appropriate icons and colors
3. **Filter Options:** Creates filter dropdowns based on available statuses
4. **Reports:** Status-wise reporting uses these exact values

**Customization Best Practices:**
- Use lowercase with underscores for keys (e.g., `accept`, `under_review`)
- Keep labels user-friendly and clear (e.g., "Accept", "Under Review")
- Avoid changing existing status keys to prevent data inconsistency
- Add new statuses at the end to maintain backward compatibility
- Update all webforms consistently when adding new status options

**System Integration:**
The faculty dashboard controller automatically:
- Reads status options from webform configuration
- Generates statistics for each status
- Applies appropriate icons and styling
- Creates dynamic status badges in tables
- Enables filtering by any configured status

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

## Faculty Submission Access System

### Overview

The AVT Internship Management System includes a sophisticated **Faculty Submission Access Service** that determines which webform submissions faculty members can view and review based on multiple conditions. This ensures that faculty members only see relevant applications while maintaining secure access control.

### Three Access Conditions

Faculty members can access student submissions through **any of the following three conditions**:

#### 1. Direct Webform Access (Admin Configuration)

**How it works:**
- Administrators configure access in the webform's "Access" tab
- Faculty with direct access can view ALL submissions for that webform
- Most flexible option for broad access

**Configuration:**
1. Navigate to: Structure → Webforms → [Select Webform] → Access
2. Under "View any submission", add "Faculty" role
3. Save configuration
4. All faculty members with the role can now access all submissions

**Use cases:**
- Department-wide access to all applications
- When all faculty should review applications
- General oversight and monitoring

**Dashboard display:** Shows "📌 Direct Access" badge

#### 2. Topic Selection Access

**How it works:**
- When students select research topics in their application, the faculty who created those topics automatically get access
- Supports multiple topic selections (students can choose 2-3 topics from different faculty)
- Each faculty sees the same submission independently

**Matched field names:**
The service automatically checks these field names in submissions:
- `topic_choice_1`, `topic_choice_2`, `topic_choice_3`
- `preferred_topic_1`, `preferred_topic_2`, `preferred_topic_3`
- `research_topic_1`, `research_topic_2`, `research_topic_3`
- `selected_topics`, `topic_preferences`

**Example scenario:**
```
Student Application:
  - Topic Choice 1: "Machine Learning for Climate" (Dr. Smith)
  - Topic Choice 2: "Neural Networks in Healthcare" (Dr. Jones)
  - Topic Choice 3: "AI Ethics and Governance" (Dr. Brown)

Result: Dr. Smith, Dr. Jones, and Dr. Brown ALL see this submission
```

**Dashboard display:** Shows "🔗 Topic/Supervisor Access" badge

#### 3. Supervisor Assignment Access

**How it works:**
- Students or administrators can assign a specific faculty member as supervisor
- That faculty member automatically gets access to the submission
- Works with the `faculty_supervisor` field in webforms

**Matched field names:**
The service checks these field names:
- `faculty_supervisor` (primary field - machine name)
- `supervisor`, `faculty_supervisor_email`, `supervisor_email`
- `assigned_supervisor`, `preferred_supervisor`

**Webform field setup:**
```
Field Name: Faculty Supervisor
Machine Name: faculty_supervisor
Field Type: Entity Reference (User)
Filter by Role: Faculty
```

**Dashboard display:** Shows "🔗 Topic/Supervisor Access" badge

### Multiple Faculty Review Scenario

#### The Challenge
When a student selects topics from 2-3 different faculty members, how do multiple faculty provide independent feedback without conflicts?

#### The Solution

**Access Model:**
- Each faculty sees the submission independently in their dashboard
- All faculty can review and provide feedback simultaneously
- Each review is stored separately with faculty identification
- No conflicts - reviews are tracked individually

**Workflow Example:**
1. **Student submits** application selecting 3 topics (Faculty A, B, C)
2. **All three faculty** see submission in their dashboards
3. **Faculty A reviews** and recommends → status saved with Faculty A's name
4. **Faculty B reviews** and recommends → status saved with Faculty B's name
5. **Faculty C reviews** and rejects → status saved with Faculty C's name
6. **Admin views** all three reviews in the application
7. **Admin makes** final decision based on all reviews

**Benefits:**
- ✅ Parallel review process (faster)
- ✅ Independent faculty opinions
- ✅ No review conflicts or overwrites
- ✅ Transparent decision-making

### Service Architecture

The core service (`FacultySubmissionAccessService`) provides:

**Service ID:** `avt_internship.faculty_submission_access`

**Key Methods:**

1. **Get Accessible Webforms:** `getFacultyAccessibleWebforms($faculty_uid)`
   - Returns all webforms with submission counts
   - Shows total, pending, and reviewed submissions
   - Indicates access type (direct or topic/supervisor)

2. **Get Accessible Submissions:** `getFacultyAccessibleSubmissions($faculty_uid, $webform_id)`
   - Returns only submissions faculty can access
   - Filtered based on all 3 conditions automatically

3. **Check Access:** `canFacultyAccessSubmission($faculty_uid, $submission)`
   - Verifies if faculty can access specific submission
   - Used for access control

4. **Get Access Details:** `getSubmissionAccessDetails($faculty_uid, $submission)`
   - Shows why faculty has access (reasons and matched topics)
   - Useful for debugging and transparency

5. **Get Statistics:** `getFacultyStatistics($faculty_uid)`
   - Comprehensive dashboard statistics
   - Submissions by webform, pending/reviewed counts

### Faculty Dashboard Features

Faculty members see:

**1. Accessible Webforms Section:**
- All webforms they have access to
- Submission counts (total, pending, reviewed)
- Access type badges (Direct vs Topic/Supervisor)

**2. Application Tables:**
- Shows ONLY submissions faculty can access
- Filtered automatically based on access conditions

**3. Access Badges:**
- 📌 "Direct Access" - via admin configuration
- 🔗 "Topic/Supervisor Access" - via topics or supervisor field

### Configuration for Administrators

**Setting Up Topic-Based Access:**
1. Ensure faculty create research topics
2. Add topic selection fields to webform with machine names: `topic_choice_1`, `topic_choice_2`, `topic_choice_3`
3. Field Type: Entity Reference (Node) → Target: internship_topic

**Setting Up Supervisor Assignment:**
1. Add supervisor field to webform
2. Machine Name: `faculty_supervisor`
3. Field Type: Entity Reference (User) → Filter by Role: Faculty

**Setting Up Direct Access:**
1. Structure → Webforms → [Webform] → Access
2. Add "Faculty" role under "View any submission"

### Testing the System

Run test script:
```bash
lando drush scr test_faculty_access.php
```

For complete documentation, see:
- `docs/FACULTY_ACCESS_SYSTEM.md` - Full system documentation
- `docs/IMPLEMENTATION_SUMMARY.md` - Implementation details
- `FACULTY_ACCESS_README.md` - Quick start guide

---

## Faculty Submission Access System

### Overview

The Faculty Submission Access System is a comprehensive solution that determines which webform submissions faculty members can view and review. The system evaluates three independent access conditions, allowing multiple faculty members to review the same submission when appropriate.

### Access Conditions

Faculty members gain access to student submissions through any of these three conditions:

#### Condition 1: Direct Webform Access (Admin-Provided)

Administrators can directly grant faculty access to specific webforms through Drupal's native webform access control system.

**How it works:**
- Navigate to: Structure → Webforms → [Webform] → Access
- Add faculty role under "View any submission" or "View own submission"
- Grant specific users access through webform settings

**Example Use Case:**
- The Internship Coordinator grants all "Faculty" role users access to "Summer Internship 2025" webform
- Result: All faculty can view all submissions for this webform

**Identifying Direct Access:**
- Faculty dashboard shows "📌 Direct" badge next to webform names
- These webforms appear in the faculty's accessible webforms list

#### Condition 2: Student Topic Selection

Students can select faculty topics as their research preferences, automatically granting those faculty members access to their submissions.

**How it works:**
- Students select topics from dropdown fields: `topic_choice_1`, `topic_choice_2`, `topic_choice_3`
- Alternative field names: `preferred_topic_1/2/3`, `first_preference`, `second_preference`, `third_preference`
- System matches selected topics against faculty's created topics
- Faculty who created the selected topics gain access to the submission

**Example Scenario:**
- Student Rahul applies and selects topics: "AE01: Satellite Analysis", "AE05: Propulsion Study", "ME12: Heat Transfer"
- Dr. Kumar created topics AE01 and AE05
- Dr. Sharma created topic ME12
- Result: Both Dr. Kumar and Dr. Sharma can access Rahul's submission

**Multiple Faculty Review:**
- 2-3 faculty members may review the same submission based on topic overlap
- Each faculty's review is stored independently using `faculty_reviewer` field
- No conflicts occur - each faculty has their own review workflow

**Identifying Topic-Based Access:**
- Dashboard shows "🔗 Topic/Supervisor" badge
- Submission detail page shows which topics matched

#### Condition 3: Faculty Supervisor Assignment

Students or administrators can directly assign a faculty supervisor through specific form fields.

**How it works:**
- Check submission fields: `faculty_supervisor`, `supervisor`, `assigned_faculty`, `faculty_guide`
- System matches field value against faculty user ID, name, or email
- Assigned faculty gains access to the submission

**Example Use Case:**
- PhD student submits application with Dr. Patel selected as supervisor
- Result: Dr. Patel can immediately access and review the submission

**Administrative Assignment:**
- Coordinators can assign faculty supervisors post-submission
- Changes take immediate effect without requiring cache clear

### Multiple Faculty Review Workflow

The system elegantly handles scenarios where multiple faculty need to review the same submission:

**How It Works:**
1. **Independent Access**: Each faculty sees the submission based on their access conditions
2. **Separate Reviews**: Each faculty's review is stored with their user ID in `faculty_reviewer` field
3. **No Conflicts**: Faculty A reviewing doesn't affect Faculty B's ability to review
4. **Parallel Processing**: Multiple reviews can happen simultaneously

**Example Workflow:**
```
Student: Priya applies for Summer Internship 2025
Topics Selected: 
  - Topic 1: "AE01: Satellite Analysis" (created by Dr. Kumar)
  - Topic 2: "ME05: Thermal Systems" (created by Dr. Sharma)
  - Topic 3: "CS10: Machine Learning" (created by Dr. Reddy)

Access Granted To:
  ✅ Dr. Kumar (via Topic Selection)
  ✅ Dr. Sharma (via Topic Selection)
  ✅ Dr. Reddy (via Topic Selection)

Review Process:
  1. Dr. Kumar reviews first → Status: "Under Review by Dr. Kumar"
     - His review stored with faculty_reviewer = 5 (Kumar's UID)
  
  2. Dr. Sharma reviews next → Status: "Under Review by Dr. Sharma"
     - Her review stored with faculty_reviewer = 7 (Sharma's UID)
  
  3. Dr. Reddy reviews last → Status: "Under Review by Dr. Reddy"
     - His review stored with faculty_reviewer = 9 (Reddy's UID)

Final Decision:
  - Coordinator sees all three reviews
  - Makes final selection decision
  - Each faculty's feedback preserved independently
```

### Service Architecture

The system is built using a dedicated service class that handles all access logic:

**Service Class**: `Drupal\avt_internship\Service\FacultySubmissionAccessService`

**Key Methods:**

1. **getFacultyAccessibleWebforms($faculty_uid)**
   - Returns array of webforms the faculty can access
   - Includes submission counts (total, pending, reviewed)
   - Flags direct vs. indirect access

2. **getFacultyAccessibleSubmissions($faculty_uid, $webform_id)**
   - Returns filtered array of submissions based on 3 conditions
   - Used by faculty dashboard to display only relevant submissions

3. **canFacultyAccessSubmission($faculty_uid, $submission)**
   - Boolean check: Can this faculty access this specific submission?
   - Used for access control in review forms

4. **getSubmissionAccessDetails($faculty_uid, $submission)**
   - Returns detailed array explaining WHY faculty has access
   - Used for debugging and admin oversight

5. **getFacultyStatistics($faculty_uid)**
   - Dashboard statistics: total submissions, pending reviews, completed reviews

### Faculty Dashboard Features

**Dashboard URL**: `/faculty/internship-dashboard`

**What Faculty See:**

1. **Overview Section**
   - Total accessible webforms with submission counts
   - Pending reviews requiring attention
   - Completed reviews this academic year

2. **Webform List**
   - All accessible webforms with badges:
     - 📌 Direct: Admin-granted access
     - 🔗 Topic/Supervisor: Topic or supervisor-based access
   - Click webform → View filtered submissions

3. **Submission Tables**
   - Only shows submissions faculty can access (based on 3 conditions)
   - Each submission shows access reason on hover
   - Quick action buttons: Review, View Details

4. **Review Interface**
   - Access-controlled review forms
   - Faculty can only review accessible submissions
   - Reviews stored with faculty identifier

### Configuration Guidelines

**For Administrators:**

1. **Grant Direct Webform Access:**
   ```
   Structure → Webforms → [Webform] → Access
   - Add "Faculty" role to "View any submission"
   - Or add specific users by email/username
   ```

2. **Configure Topic Fields in Webforms:**
   - Add Entity Reference fields: `topic_choice_1`, `topic_choice_2`, `topic_choice_3`
   - Target: Content type "Internship Topic"
   - Allow faculty to create topics via: Content → Add content → Internship Topic

3. **Configure Supervisor Fields:**
   - Add Entity Reference field: `faculty_supervisor`
   - Target: User entity, filter by "Faculty" role
   - Display as dropdown or autocomplete

**For Faculty:**

1. **Create Research Topics:**
   - Navigate to: Content → Add content → Internship Topic
   - Fill in topic details: code, title, description, department
   - Save and publish

2. **Access Dashboard:**
   - Visit: `/faculty/internship-dashboard`
   - View accessible webforms and submissions
   - Click to review student applications

### Testing the System

**Verify Service Registration:**
```bash
lando drush eval "print_r(\Drupal::service('avt_internship.faculty_submission_access'));"
```

**Run Comprehensive Test Script:**
```bash
lando drush scr test_faculty_access.php
```

**Expected Output:**
- Faculty user details
- List of accessible webforms with counts
- Submission access details with reasons
- Statistics summary

**Manual Testing Checklist:**
1. ✅ Create faculty user with Faculty role
2. ✅ Create internship topics as faculty
3. ✅ Create test webform with topic and supervisor fields
4. ✅ Submit test application selecting faculty topics
5. ✅ Login as faculty → check dashboard shows submission
6. ✅ Verify access badges display correctly
7. ✅ Test review submission functionality
8. ✅ Create second faculty user and verify independent review

### Documentation References

For detailed technical documentation, see:
- **Complete System Design**: `docs/FACULTY_ACCESS_SYSTEM.md`
- **Implementation Guide**: `docs/IMPLEMENTATION_SUMMARY.md`
- **Quick Start**: `FACULTY_ACCESS_README.md`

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