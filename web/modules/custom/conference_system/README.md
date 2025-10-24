# Conference System Module

## Overview

The Conference System module provides the foundation for managing multi-conference portals in Drupal. This is a **lightweight module** that provides helper functions and utilities - you'll create the Conference content type manually through the admin interface for better control and customization.

## Installation and Setup

### 1. Module Installation

The module is already installed and provides:
- Helper functions for conference management
- Theme hooks for conference displays
- Utility functions for webform integration

### 2. Create Conference Content Type Manually

**Navigate to: Structure → Content types → Add content type**

Create a content type called "Conference" with the following **required fields** (field names must match exactly for module functions to work):

#### Core Information Fields:
- **Title** (built-in) - Conference name
- **Body** (built-in) - Conference description
  - **Note**: When adding the body field, you'll see a "Re-use an existing field" dialog
  - **Action**: Click "Re-use" next to the body field - this is the correct approach
  - **Why**: Body field is shared across content types for efficiency

#### Required Date Fields:
- **Conference Dates** - Date range field 
  - **Field name**: `field_conference_dates`
  - **Field type**: Date range
  - **Settings**: Include both date and time
  - **Required**: Yes
  - **Description**: Main conference start and end dates

- **Registration Period** - Date range field
  - **Field name**: `field_registration_period` 
  - **Field type**: Date range
  - **Settings**: Include both date and time
  - **Required**: No (if empty, registration functions return FALSE)
  - **Description**: When users can register (start to end dates)

- **Abstract Submission Period** - Date range field
  - **Field name**: `field_abstract_submission_period`
  - **Field type**: Date range  
  - **Settings**: Include both date and time
  - **Required**: No (if empty, submission functions return FALSE)
  - **Description**: When abstracts can be submitted (start to end dates)

#### Required Status Field:
- **Conference Status** - List field
  - **Field name**: `field_conference_status`
  - **Field type**: List (text)
  - **Required**: Yes
  - **Allowed values** (key|label):
    ```
    planning|Planning
    upcoming|Upcoming
    registration_open|Registration Open
    registration_closed|Registration Closed
    ongoing|Ongoing
    completed|Completed
    cancelled|Cancelled
    ```

#### Optional Information Fields:
- **Venue** - Text field for venue information
- **Conference Website** - Link field for external website
- **Registration Fee** - Decimal field for fees

#### Content Management (Choose One Approach):

**Option A - Individual Rich Text Fields:**
- **Important Dates** - Text (formatted, long)
- **Contact Information** - Text (formatted, long)
- **Program Schedule** - Text (formatted, long)
- **Additional Information** - Text (formatted, long)

**Option B - Paragraph Field (Recommended):**
- **Conference Content** - Paragraph reference field
  - **Field name**: `field_conference_content`
  - **Field type**: Entity reference revisions (Paragraph)
  - **Unlimited values**: Yes
  - **Create paragraph types**: Important Dates, Contact, Program, Banner, Additional Info

**Note**: Speaker and Committee information will be managed through separate Speaker and Committee content types that reference this Conference.

#### Optional Webform Integration Fields:
- **Registration Form** - Entity reference to Webform
- **Abstract Submission Form** - Entity reference to Webform  
- **Travel Form** - Entity reference to Webform

### 3. Field Configuration Tips

**For Webform Reference Fields:**
1. Add field → Reference → Other → Webform
2. Set reference type to "Webform"
3. Configure as select list or autocomplete

**For Paragraph Fields:**
1. Add field → Reference → Other → Paragraph
2. Set reference type to "Paragraph"
3. Configure allowed paragraph types for content sections
4. Enable unlimited values for multiple content sections

**For Date Range Fields:**
1. Add field → Date → Date range
2. Configure date and time settings as needed
3. Set required/optional based on your needs

**For Status Field:**
1. Add field → List → List (text)
2. Set allowed values as shown above
3. Make it required with default value

### 4. Create Additional Content Types

#### Conference Speaker Content Type

Create a content type called "Conference Speaker" with these **required fields**:

**Speaker Information:**
- **Title** (built-in) - Speaker name
- **Body** (built-in) - Speaker bio/description
- **Speaker Photo** - Image field
- **Speaker Conference** - Entity reference to Conference nodes
  - **Field name**: `field_speaker_conference`
  - **Field type**: Entity reference
  - **Reference type**: Content → Conference
  - **Required**: Yes

**Session Information:**
- **Session Title** - Text field
- **Session Abstract** - Text (formatted, long)
- **Session DateTime** - Date field with time
  - **Field name**: `field_session_datetime`
  - **Field type**: Date
  - **Settings**: Include time
  - **Required**: No
  - **Note**: Module validates this date falls within conference dates

**Speaker Details:** 
- **Speaker Category** - Entity reference to Speaker Category taxonomy
- **Speaker Expertise** - Text area for expertise description
- **Contact Email** - Email field
- **Organization/Affiliation** - Text field

#### Conference Committee Content Type

Create a content type called "Conference Committee" with these **required fields**:

**Committee Member Information:**
- **Title** (built-in) - Member name
- **Body** (built-in) - Member description/bio
- **Member Photo** - Image field
- **Committee Conference** - Entity reference to Conference nodes
  - **Field name**: `field_committee_conference`
  - **Field type**: Entity reference
  - **Reference type**: Content → Conference
  - **Required**: Yes

**Role Information:**
- **Committee Role** - Entity reference to Committee Roles taxonomy
- **Institution/Organization** - Text field
- **Contact Email** - Email field

#### Conference Abstract Management (Webform-Based Approach) ⭐ **RECOMMENDED**

**Important**: Instead of creating a "Conference Abstract" content type, use a **Webform-based approach** for better scalability, flexibility, and evaluation workflows.

**Why Webform Over Content Type?**
- ✅ **Dynamic Fields**: Different abstract requirements per conference
- ✅ **Better Performance**: Optimized for high-volume submissions  
- ✅ **Evaluation System**: Built-in review and approval workflows
- ✅ **No Account Required**: Anonymous submissions with email verification
- ✅ **Easy Management**: Bulk operations, reviewer assignments, status tracking

**Conference Fields for Abstract Management:**
Add these fields to your **Conference content type**:

- **Abstract Submission Form** - Entity reference to Webform
  - **Field name**: `field_abstract_submission_form`
  - **Field type**: Entity reference
  - **Reference type**: Webform
  - **Required**: No
  - **Description**: Conference-specific abstract submission form

- **Abstract Evaluation Settings** - Text (formatted, long)
  - **Field name**: `field_abstract_evaluation_settings`
  - **Field type**: Text (formatted, long)
  - **Required**: No
  - **Description**: JSON configuration for evaluation workflow

- **Abstract Reviewers** - Entity reference to Users
  - **Field name**: `field_abstract_reviewers`
  - **Field type**: Entity reference
  - **Reference type**: User
  - **Unlimited values**: Yes
  - **Required**: No
  - **Description**: Users assigned to review abstracts

**Implementation Steps:**
1. **Create Conference-Specific Webforms**: Each conference gets its own abstract submission form
2. **Configure Evaluation Workflow**: Set up review processes and approval stages  
3. **Assign Reviewers**: Define who can evaluate submissions
4. **Management Dashboard**: Use admin interface to manage submissions
5. **Optional Content Creation**: Convert accepted abstracts to content nodes for public display

**Alternative: Hybrid Approach**
If you still need abstract content nodes for public display:
1. Use **Webforms for submission collection** (primary system)
2. **Automatically create content nodes** for accepted abstracts only
3. This reduces database overhead while maintaining public display capabilities

## Benefits of Manual Creation

✅ **Full Control** - Customize field types, widgets, and display  
✅ **No Conflicts** - Avoid automated setup issues  
✅ **Better Performance** - Only create fields you actually need  
✅ **Easy Maintenance** - Standard Drupal field management  
✅ **Flexible Design** - Arrange fields exactly as you want  

## Module Field Requirements Summary

The module functions expect these exact field names to work properly:

**Conference Content Type:**
- `field_conference_dates` (Date range)
- `field_registration_period` (Date range) 
- `field_abstract_submission_period` (Date range)
- `field_conference_status` (List text)

**Speaker Content Type:**
- `field_speaker_conference` (Entity reference to Conference)
- `field_session_datetime` (Date with time)

**Committee Content Type:**
- `field_committee_conference` (Entity reference to Conference)

**Conference Abstract Management (Webform-Based):**
- `field_abstract_submission_form` (Entity reference to Webform)
- `field_abstract_evaluation_settings` (Text formatted long - JSON config)
- `field_abstract_reviewers` (Entity reference to Users, unlimited)  

## Usage After Setup

### Creating Conferences

1. **Go to**: Content → Add content → Conference
2. **Fill in** conference details including title and description
3. **Set dates** using the date range field
4. **Select webforms** for registration, abstracts, and travel
5. **Add rich content** for important dates, contact info, program schedule
6. **Configure settings** for registration and submissions

**Speakers and Committee**: Create separate Speaker and Committee content and link them to the Conference using the reference fields.

### Managing Conference Content

- **Edit conferences** through the standard content editing interface
- **Organize fields** using the "Manage form display" and "Manage display" tabs
- **Create views** to list conferences by status, date, or category
- **Set permissions** for different user roles
- **Add speakers** by creating Speaker content and referencing the Conference
- **Add committee members** by creating Committee content and referencing the Conference

## Module Functions Available

The module provides several helper functions:

- `conference_system_is_registration_open($conference_id)` - Check if registration period is currently active
- `conference_system_is_abstract_submission_open($conference_id)` - Check if abstract submission period is currently active  
- `conference_system_get_conferences_by_status($status)` - Get conferences by their status
- `conference_system_get_conference_speakers($conference_id)` - Get speakers for a conference
- `conference_system_get_conference_committee($conference_id)` - Get committee members for a conference
- `conference_system_get_conference_abstract_submissions($conference_id, $status)` - Get webform submissions for conference abstracts
- Form validation and preprocessing functions
- Theme hooks for custom conference displays

**Note:** The registration and abstract submission functions now work with date ranges instead of boolean values, providing more precise control over when these features are available.

## Advanced Abstract Management System

### Webform-Based Abstract Submission (Recommended)

**Why This Approach is Better:**
- 🎯 **Conference-Specific Fields**: Each conference can have different abstract requirements
- 📊 **Built-in Evaluation**: Review, scoring, and approval workflows included
- 🚀 **High Performance**: Handles thousands of submissions efficiently
- 👥 **No User Accounts**: Anonymous submissions with email verification
- 📧 **Smart Notifications**: Automatic emails to authors and reviewers
- 📋 **Bulk Management**: Process multiple abstracts simultaneously

### Setting Up Abstract Management

#### Step 1: Configure Conference Abstract Fields
Add these fields to your **Conference** content type:

```
Abstract Submission Form: field_abstract_submission_form (Entity reference → Webform)
Evaluation Settings: field_abstract_evaluation_settings (Text long)
Abstract Reviewers: field_abstract_reviewers (Entity reference → User, unlimited)
```

#### Step 2: Create Conference-Specific Abstract Forms

1. **Go to**: Structure → Webforms → Add webform
2. **Name**: "Conference Name - Abstract Submission"
3. **Add standard fields**:
   - Abstract Title (Text)
   - Author Name (Text, required)
   - Author Email (Email, required)
   - Author Institution (Text)
   - Co-authors (Textarea)
   - Abstract Content (Textarea with rich text)
   - Keywords (Text)
   - Category/Track (Select list - conference specific)
   - File Upload (for PDF abstracts)

4. **Configure submission settings**:
   - Enable draft saving
   - Set submission limits
   - Configure confirmation emails

#### Step 3: Link Form to Conference

1. **Edit your Conference node**
2. **Select the webform** in "Abstract Submission Form" field
3. **Configure reviewers** in "Abstract Reviewers" field
4. **Set evaluation settings** (JSON format):

```json
{
  "workflow": {
    "submitted": "Under Review",
    "under_review": "Being Evaluated", 
    "accepted": "Accepted",
    "rejected": "Not Accepted",
    "published": "Published"
  },
  "evaluation_criteria": [
    {"name": "Relevance", "weight": 30},
    {"name": "Originality", "weight": 25},
    {"name": "Methodology", "weight": 25},
    {"name": "Clarity", "weight": 20}
  ],
  "auto_notifications": true,
  "reviewer_assignments": "round_robin"
}
```

### Managing Abstract Submissions

#### Reviewer Dashboard
- **View all submissions** for assigned conferences
- **Rate abstracts** based on evaluation criteria
- **Add review comments** and recommendations
- **Track review progress** and deadlines

#### Admin Management
- **Bulk status updates** (accept/reject multiple abstracts)
- **Reviewer assignment** and workload balancing  
- **Statistical reports** (submission rates, acceptance rates)
- **Export data** for external processing
- **Email communications** to authors and reviewers

#### Author Experience
- **Simple submission process** without needing user accounts
- **Draft saving capability** for complex abstracts
- **Email confirmations** and status updates
- **File upload support** for supplementary materials
- **Edit submissions** before deadline (if enabled)

### Integration with Webform

1. **Create webforms separately** using the Webform module
2. **Reference webforms** in your conference content type  
3. **Display webforms** on conference pages automatically
4. **Manage submissions** through enhanced Webform interface with evaluation tools

## Theming and Display

- Use **Layout Builder** for custom conference page layouts
- Create **custom templates** using the provided theme hooks
- **Style fields** using your theme's CSS
- **Create blocks** to display conference information

## Next Steps

1. ✅ **Module installed** - Conference System module is active
2. ✅ **Taxonomies created** - Abstract Status, Committee Roles, Speaker Category
3. ✅ **Create Conference content type** - Conference content type created
4. ✅ **Add Conference fields** - All required fields added
5. ✅ **Create Speaker content type** - Conference Speaker with required fields created
6. ✅ **Create Committee content type** - Conference Committee with required fields created  
7. 🔧 **Fix field requirements** - Make key reference fields required
8. 🧪 **Test module functionality** - Verify helper functions work correctly
9. 📝 **Create sample content** - Test with real conference data
10. 🎯 **Set up webforms** - Create registration and abstract submission forms
11. 🎨 **Configure displays** - Set up views and display modes
12. 🚀 **Go live** - Launch your conference management system!

## Post-Setup Configuration Tasks

### 🔧 **Immediate Tasks (Required)**

#### 1. Fix Field Requirements (5 minutes)
Make key reference fields required for better data integrity:

**Conference Speaker Content Type:**
1. Go to `Structure → Content types → Conference Speaker → Manage fields`
2. Edit `Speaker Conference` field → Check **Required field** → Save

**Conference Committee Content Type:**
1. Go to `Structure → Content types → Conference Committee → Manage fields`  
2. Edit `Committee Conference` field → Check **Required field** → Save

#### 2. Test Module Functions (10 minutes)
Verify the conference system helper functions work:
```bash
# Check module is enabled
lando drush pm:list | grep conference_system

# Clear cache to ensure functions are loaded
lando drush cr
```

### 📝 **Content Creation Tasks**

#### 3. Create Sample Conference (15 minutes)
Test your setup with sample data:
1. Go to `Content → Add content → Conference`
2. Fill in all required fields (see **Creating a New Conference** section below)
3. Save and verify all fields display correctly

#### 4. Create Sample Speaker & Committee (10 minutes)
1. Create a speaker linked to your conference
2. Create a committee member linked to your conference  
3. Verify the relationships work correctly

### 🔗 **Webform Integration Tasks**

#### 5. Create Registration Webform (30 minutes)
1. Go to `Structure → Webforms → Add webform`
2. Create "Conference Registration Form" 
3. Add fields: Name, Email, Phone, Institution, Category
4. Link to conference via `Registration Form` field

#### 6. Create Abstract Submission Webform (45 minutes)
Following the webform-based approach:
1. Create "Abstract Submission Form"
2. Add fields: Title, Author, Email, Institution, Abstract Content, Keywords
3. Set up evaluation workflow
4. Link to conference via `Abstract Submission Form` field

### 🎨 **Display & Views Tasks**

#### 7. Configure Content Displays (20 minutes)
1. Set up view modes: `Structure → Display modes → View modes`
2. Configure field displays: `Structure → Content types → [Type] → Manage display`
3. Create custom templates if needed

#### 8. Create Public Views (60 minutes)
1. **Conference Listing View**: Display all conferences by status
2. **Speaker Directory**: Show speakers for each conference
3. **Committee Members**: Display committee by conference
4. **Upcoming Events**: Filter conferences by dates

## Support

- **Field setup help**: Structure → Content types → Conference → Manage fields
- **Display configuration**: Structure → Content types → Conference → Manage display  
- **Webform integration**: Structure → Webforms
- **Permissions**: People → Permissions

## Troubleshooting

### Body Field Reuse Errors
If you encounter errors when trying to reuse the body field:

1. **Symptom**: "Call to a member function getDescription() on null" errors
2. **Cause**: Missing article content type or body field configuration
3. **Solution**: The article content type and body field have been automatically created
4. **Action**: Clear cache with `lando drush cache:rebuild` and try again

### Field Creation Tips
- Always **click "Re-use"** when the body field dialog appears
- **Don't create new body fields** - use the existing shared one
- **Clear cache** after any field configuration changes
- **Check field permissions** if fields don't appear as expected

## 🚀 Creating a New Conference: Complete Workflow

### **Phase 1: Conference Setup (10-15 minutes)**

#### Step 1: Create the Conference Node
1. **Navigate to**: `Content → Add content → Conference`
2. **Fill in Core Information**:
   ```
   Title: "IIST Annual Conference 2025"
   Body: Comprehensive conference description with:
   - Conference theme and objectives
   - Target audience
   - Key highlights
   - Background information
   ```

#### Step 2: Configure Dates & Timeline
3. **Set Conference Dates**:
   ```
   Conference Dates: December 15-17, 2025 (start to end)
   Registration Period: October 1 - December 10, 2025
   Abstract Submission Period: August 1 - November 15, 2025
   ```

4. **Set Conference Status**:
   ```
   Choose from: Planning → Upcoming → Registration Open → 
   Registration Closed → Ongoing → Completed → Cancelled
   ```

#### Step 3: Add Location & Details  
5. **Conference Information**:
   ```
   Venue: "IIST Campus, Thiruvananthapuram, Kerala, India"
   Conference Website: https://conference.iist.ac.in
   Registration Fee: 5000.00 (optional)
   ```

#### Step 4: Content Sections
6. **Add Rich Content** (use rich text fields):
   ```
   Important Dates:
   - Abstract Submission Deadline: November 15, 2025
   - Registration Deadline: December 10, 2025  
   - Conference Dates: December 15-17, 2025

   Contact Information:
   - Email: conference@iist.ac.in
   - Phone: +91-471-2568000
   - Address: IIST Campus, Valiamala

   Program Schedule:
   - Day 1: Registration & Opening Ceremony
   - Day 2: Technical Sessions & Keynotes
   - Day 3: Panel Discussions & Closing

   Additional Information:
   - Accommodation arrangements
   - Travel information
   - Local attractions
   ```

7. **Save Conference** - Your base conference is ready!

### **Phase 2: Webform Integration (20-30 minutes)**

#### Step 5: Create Registration Webform
1. **Go to**: `Structure → Webforms → Add webform`
2. **Create**: "Conference Name - Registration Form"
3. **Add Fields**:
   ```
   Personal Information:
   - Full Name (text, required)
   - Email (email, required)
   - Phone (tel, required)
   - Institution/Organization (text, required)
   
   Registration Details:
   - Registration Category (select: Student/Faculty/Industry/Other)
   - Dietary Requirements (textarea, optional)
   - Accommodation Required (radios: Yes/No)
   - Special Assistance (textarea, optional)
   
   Payment Information:
   - Registration Fee Category (select with different amounts)
   - Payment Method (select: Online/Bank Transfer/Demand Draft)
   ```

4. **Configure Webform**:
   - Set submission limits if needed
   - Configure email notifications
   - Set up confirmation messages
   - Enable draft saving

5. **Link to Conference**:
   - Edit your Conference node
   - Select the registration webform in `Registration Form` field
   - Save

#### Step 6: Create Abstract Submission Webform
1. **Create Webform**: "Conference Name - Abstract Submission"
2. **Add Fields**:
   ```
   Abstract Information:
   - Abstract Title (text, required)
   - Abstract Content (textarea with rich text, required)
   - Keywords (text, required)
   - Category/Track (select list - conference specific)
   
   Author Information:
   - Primary Author Name (text, required)
   - Primary Author Email (email, required)
   - Primary Author Institution (text, required)
   - Co-authors (textarea for additional authors)
   
   Supporting Materials:
   - Abstract PDF (file upload, PDF only)
   - Supporting Documents (file upload, multiple)
   
   Submission Details:
   - Presentation Preference (select: Oral/Poster/Either)
   - Special Requirements (textarea)
   ```

3. **Configure Evaluation**:
   - Set submission deadline
   - Configure review workflow
   - Set up status notifications
   - Enable reviewer assignments

4. **Link to Conference**:
   - Edit Conference node
   - Select abstract webform in `Abstract Submission Form` field

#### Step 7: Create Travel/Accommodation Form (Optional)
Follow similar process for travel assistance requests.

### **Phase 3: Team Setup (15-20 minutes)**

#### Step 8: Add Conference Speakers
1. **Go to**: `Content → Add content → Conference Speaker`
2. **For each speaker**:
   ```
   Speaker Information:
   Title: "Dr. John Smith"
   Body: "Comprehensive speaker bio including:
   - Educational background
   - Professional experience  
   - Research interests
   - Notable achievements"
   
   Conference Details:
   Speaker Conference: [Select your conference]
   Speaker Category: [Keynote/Invited/Regular]
   
   Session Information:
   Session Title: "Future of Satellite Technology"
   Session Abstract: "Detailed session description..."
   Session DateTime: December 16, 2025 - 10:00 AM
   
   Contact & Affiliation:
   Email: john.smith@university.edu
   Organization: "Space Research Institute"
   Speaker Expertise: "Satellite systems, Space technology"
   
   Media:
   Thumbnail: [Upload speaker photo]
   ```

3. **Repeat** for all conference speakers

#### Step 9: Add Committee Members  
1. **Go to**: `Content → Add content → Conference Committee`
2. **For each member**:
   ```
   Member Information:
   Title: "Dr. Jane Doe"
   Body: "Committee member bio and role description"
   
   Conference Assignment:
   Committee Conference: [Select your conference]
   Committee Role: [Chair/Co-chair/Organizing/Technical/etc.]
   
   Contact Information:
   Email: jane.doe@iist.ac.in
   Institution: "IIST"
   
   Photo:
   Thumbnail: [Upload member photo]
   ```

### **Phase 4: Testing & Validation (10 minutes)**

#### Step 10: Test Complete Workflow
1. **Test Registration**:
   - Visit conference page
   - Fill out registration form
   - Verify email confirmations

2. **Test Abstract Submission**:
   - Submit a test abstract
   - Check submission confirmations
   - Verify admin notifications

3. **Test Module Functions**:
   - Verify speaker listings appear
   - Check committee member displays
   - Test date-based functions

#### Step 11: Configure Display & Views
1. **Set up Conference Landing Page**:
   - Use Layout Builder or custom templates
   - Display speakers, committee, dates
   - Embed registration forms

2. **Create Public Views**:
   - Conference listing page
   - Speaker directory 
   - Committee pages

### **Phase 5: Launch Preparation (5-10 minutes)**

#### Step 12: Final Checklist
- ✅ All conference information complete
- ✅ Webforms tested and functional  
- ✅ Speakers and committee added
- ✅ Email notifications working
- ✅ Registration process tested
- ✅ Abstract submission tested
- ✅ Public pages displaying correctly
- ✅ Mobile responsiveness checked

#### Step 13: Go Live!
1. **Announce Conference**: Update conference status to "Registration Open"
2. **Share Links**: Distribute registration and submission links
3. **Monitor Submissions**: Use Webform admin to track registrations
4. **Manage Content**: Regular updates to conference information

## 🔄 **Ongoing Management Tasks**

### **Daily Tasks:**
- Monitor new registrations and submissions
- Respond to attendee inquiries
- Update conference information as needed

### **Weekly Tasks:**
- Review abstract submissions
- Update speaker and committee information
- Monitor registration numbers and capacity

### **Monthly Tasks:**
- Generate registration reports
- Update conference status as timeline progresses
- Prepare for conference execution

---

**Module Version**: 2.1 (Manual Setup Approach)  
**Drupal Version**: 11.x  
**Dependencies**: Node, Field, User  
**Recommended**: Webform, Layout Builder  
**Author**: Conference Management Team