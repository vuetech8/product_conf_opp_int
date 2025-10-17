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

Create a content type called "Conference" with the following recommended fields:

#### Basic Information Fields:
- **Title** (built-in) - Conference name
- **Body** (built-in) - Conference description
- **Conference Dates** - Date range field for start/end dates
- **Venue** - Text field for venue information
- **Conference Status** - List field with options:
  - Planning
  - Upcoming  
  - Registration Open
  - Registration Closed
  - Ongoing
  - Completed
  - Cancelled

#### Webform Selection Fields:
- **Registration Form** - Entity reference to Webform
- **Abstract Submission Form** - Entity reference to Webform  
- **Travel Form** - Entity reference to Webform

#### Content Sections (Using Paragraphs):
- **Conference Content** - Paragraph field with multiple paragraph types:
  - Important Dates paragraph
  - Speakers Information paragraph  
  - Committee Information paragraph
  - Contact Information paragraph
  - Program Schedule paragraph
  - Conference Banner paragraph

#### Additional Fields:
- **Conference Website** - Link field for external website
- **Registration Fee** - Decimal field for fees
- **Registration Period** - Date range field (start to end dates for registration)
- **Abstract Submission Period** - Date range field (start to end dates for abstract submission)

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

## Benefits of Manual Creation

✅ **Full Control** - Customize field types, widgets, and display  
✅ **No Conflicts** - Avoid automated setup issues  
✅ **Better Performance** - Only create fields you actually need  
✅ **Easy Maintenance** - Standard Drupal field management  
✅ **Flexible Design** - Arrange fields exactly as you want  

## Usage After Setup

### Creating Conferences

1. **Go to**: Content → Add content → Conference
2. **Fill in** conference details including title and description
3. **Set dates** using the date range field
4. **Select webforms** for registration, abstracts, and travel
5. **Add rich content** for speakers, committee, important dates
6. **Configure settings** for registration and submissions

### Managing Conference Content

- **Edit conferences** through the standard content editing interface
- **Organize fields** using the "Manage form display" and "Manage display" tabs
- **Create views** to list conferences by status, date, or category
- **Set permissions** for different user roles

## Module Functions Available

The module provides several helper functions:

- `conference_system_is_registration_open($conference_id)` - Check if registration period is currently active
- `conference_system_is_abstract_submission_open($conference_id)` - Check if abstract submission period is currently active  
- `conference_system_get_conferences_by_status($status)` - Get conferences by their status
- `conference_system_get_conference_speakers($conference_id)` - Get speakers for a conference
- `conference_system_get_conference_committee($conference_id)` - Get committee members for a conference
- `conference_system_get_conference_abstracts($conference_id, $status)` - Get abstracts for a conference
- Form validation and preprocessing functions
- Theme hooks for custom conference displays

**Note:** The registration and abstract submission functions now work with date ranges instead of boolean values, providing more precise control over when these features are available.

## Integration with Webform

1. **Create webforms separately** using the Webform module
2. **Reference webforms** in your conference content type
3. **Display webforms** on conference pages automatically
4. **Manage submissions** through the Webform interface

## Theming and Display

- Use **Layout Builder** for custom conference page layouts
- Create **custom templates** using the provided theme hooks
- **Style fields** using your theme's CSS
- **Create blocks** to display conference information

## Next Steps

1. ✅ **Module installed** - Conference System module is active
2. 📝 **Create content type** - Go to Structure → Content types → Add content type
3. 🔧 **Add fields** - Add the recommended fields above
4. 📋 **Create webforms** - Set up registration and submission forms
5. 🎨 **Customize display** - Configure how fields appear
6. 🚀 **Create conferences** - Start adding your conferences!

## Support

- **Field setup help**: Structure → Content types → Conference → Manage fields
- **Display configuration**: Structure → Content types → Conference → Manage display  
- **Webform integration**: Structure → Webforms
- **Permissions**: People → Permissions

---

**Module Version**: 2.1 (Manual Setup Approach)  
**Drupal Version**: 11.x  
**Dependencies**: Node, Field, User  
**Recommended**: Webform, Layout Builder  
**Author**: Conference Management Team