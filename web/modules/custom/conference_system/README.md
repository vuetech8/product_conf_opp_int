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
3. 📝 **Create Conference content type** - Go to Structure → Content types → Add content type
4. 🔧 **Add Conference fields** - Add the required fields listed above
5. 📝 **Create Speaker content type** - Conference Speaker with required fields
6. 📝 **Create Committee content type** - Conference Committee with required fields  
7. 🎯 **Set up Abstract Management** - Create webforms for abstract submissions (recommended approach)
8. 📋 **Create additional webforms** - Set up registration and other submission forms
9. 🎨 **Customize display** - Configure how fields appear
10. 🚀 **Create conferences** - Start adding your conferences!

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

---

**Module Version**: 2.1 (Manual Setup Approach)  
**Drupal Version**: 11.x  
**Dependencies**: Node, Field, User  
**Recommended**: Webform, Layout Builder  
**Author**: Conference Management Team