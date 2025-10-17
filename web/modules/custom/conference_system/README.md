# Conference System Module

## Overview

The Conference System module provides a comprehensive solution for managing multi-conference portals in Drupal. It uses a **single, unified Conference content type** that includes all necessary information for complete conference management - no separate content types needed!

## Features

### Single Content Type Approach

**Conference** - One complete content type with everything you need:

#### Basic Conference Information
- Conference name (title)
- Conference dates (start and end)
- Venue information
- Conference website URL
- Conference category and topics
- Conference status (Planning, Upcoming, Registration Open, etc.)
- Conference banner image
- Detailed conference description

#### Content Sections with Rich Text Editors
- **Important Dates** - All key dates (abstract deadlines, registration deadlines, etc.)
- **Speakers Information** - Keynote speakers, invited speakers with rich text formatting
- **Committee Information** - Organizing committee, program committee with rich text formatting
- **Contact Information** - Complete contact details for organizers
- **Program Schedule** - Conference program and schedule with rich text formatting

#### Webform Integration
- **Registration Form Selection** - Choose which webform to use for registration
- **Abstract Submission Form Selection** - Choose which webform for abstract submissions
- **Travel Form Selection** - Choose which webform for travel arrangements

#### Registration Settings
- Enable/disable registration
- Enable/disable abstract submission
- Registration fee amount
- Conference status management

### Taxonomies for Organization

- **Conference Categories**: Academic Conference, Industry Summit, Technical Workshop, etc.
- **Conference Topics**: AI, Machine Learning, Data Science, Cybersecurity, etc.

### User Roles for Access Control

- **Conference Attendee**: Can register and view conferences
- **Conference Organizer**: Can create and manage conferences
- **Conference Speaker**: Can manage speaker information
- **Abstract Reviewer**: Can review submissions

## Usage Instructions

### Creating a Complete Conference

1. **Navigate to Content → Add content → Conference**
2. **Fill in basic information:**
   - Conference title
   - Conference dates (start and end)
   - Venue information
   - Category and topics
   - Status
   - Banner image and description

3. **Add content sections using rich text editors:**
   - **Important Dates**: Write all key dates with formatting
     ```
     Abstract Submission Deadline: March 15, 2025
     Registration Deadline: April 30, 2025
     Conference Dates: May 15-17, 2025
     ```
   
   - **Speakers Information**: Add speaker details with formatting
     ```
     Keynote Speakers:
     Dr. Jane Smith - AI Research Director, Tech University
     Prof. John Doe - Machine Learning Expert, Innovation Labs
     ```
   
   - **Committee Information**: List committee members with roles
     ```
     Conference Chair: Dr. Alice Johnson
     Program Chair: Prof. Bob Wilson
     Organizing Committee: Dr. Carol Davis, Dr. David Brown
     ```

4. **Configure webforms:**
   - Select registration webform
   - Select abstract submission webform
   - Select travel arrangement webform

5. **Set registration options:**
   - Enable/disable registration
   - Set registration fees
   - Enable abstract submissions

### Benefits of This Approach

✅ **Simplified Management** - Everything in one place  
✅ **Easy Content Creation** - Rich text editors for all sections  
✅ **Flexible Webform Integration** - Choose forms per conference  
✅ **No Complex Relationships** - No need to link separate content  
✅ **Better Performance** - Fewer database queries  
✅ **Easier Maintenance** - One content type to manage  

## Conference Landing Pages

Each conference automatically gets a comprehensive landing page that includes:

- Conference details and banner
- Important dates section
- Speakers information
- Committee members
- Registration forms (if enabled)
- Abstract submission forms (if enabled)
- Contact information
- Program schedule

## Administrative Functions

### Helper Functions Available

- `conference_system_get_conferences_by_status($status)` - Get conferences by status
- `conference_system_is_registration_open($conference_id)` - Check registration status
- `conference_system_is_abstract_submission_open($conference_id)` - Check submission status

### Form Validation

- Conference date validation (end date must be after start date)
- Automatic status management
- Form integration validation

## Integration with Webform Module

The system integrates seamlessly with the Webform module:

1. **Create webforms separately** for registration, abstracts, travel
2. **Select webforms** in each conference
3. **Forms appear** on conference pages automatically
4. **Manage submissions** through Webform module

## Next Steps

1. **Create your first conference** using the simplified content type
2. **Add rich content** using the text editors for speakers, committee, dates
3. **Create webforms** for registration and submissions
4. **Link webforms** to conferences
5. **Publish and test** your conference portal

## Support

For issues or questions, check **Reports → Recent log messages** or contact your system administrator.

---

**Module Version**: 2.0 (Simplified Single Content Type)  
**Drupal Version**: 11.x  
**Dependencies**: Node, Field, Taxonomy, User, Webform  
**Author**: Conference Management Team