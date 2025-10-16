# Conference System Module

## Overview

The Conference System module provides a comprehensive solution for managing multi-conference portals in Drupal. It allows you to create conferences with detailed information, manage speakers and committee members, handle abstract submissions, and enable registration workflows.

## Features

### Content Types Created

1. **Conference** - Main conference entity with all information
   - Conference dates (start and end)
   - Venue information
   - Website URL
   - Conference category and topics
   - Status (Planning, Upcoming, Registration Open, etc.)
   - Registration and abstract submission settings
   - Registration fee
   - Banner image and description

2. **Conference Speaker** - Speaker profiles linked to conferences
   - Conference reference (required)
   - Speaker photo and biography
   - Expertise areas
   - Organization and designation
   - Contact information
   - Presentation details (title, abstract, session time)

3. **Conference Committee Member** - Committee members for conferences
   - Conference reference (required)
   - Member photo and brief bio
   - Committee role (Chair, Program Chair, etc.)
   - Organization and designation
   - Contact information

4. **Conference Abstract** - Abstract submissions for conferences
   - Conference reference (required)
   - Abstract content and authors
   - Keywords and submission details
   - Status tracking (Submitted, Under Review, Accepted, etc.)
   - Presentation type (Oral, Poster, Workshop, Demo)

### Taxonomies Created

- **Conference Categories**: Academic Conference, Industry Summit, Technical Workshop, etc.
- **Conference Topics**: AI, Machine Learning, Data Science, Cybersecurity, etc.
- **Speaker Expertise**: Keynote Speaker, Technical Expert, Industry Leader, etc.
- **Committee Roles**: Conference Chair, Program Chair, Technical Committee, etc.
- **Abstract Status**: Submitted, Under Review, Accepted, Rejected, etc.

### User Roles Created

- **Conference Attendee**: Can register for conferences and view content
- **Conference Organizer**: Can create and manage conferences
- **Conference Speaker**: Can manage speaker profiles and presentations
- **Abstract Reviewer**: Can review and evaluate abstract submissions

## Usage Instructions

### Creating a Conference

1. Navigate to **Content → Add content → Conference**
2. Fill in the required information:
   - Title (e.g., "International Conference on AI & Machine Learning 2025")
   - Conference dates
   - Category and topics
   - Status
   - Enable registration and/or abstract submission as needed
3. Add venue information, website URL, banner image, and description
4. Save the conference

### Adding Speakers

1. Navigate to **Content → Add content → Conference Speaker**
2. Select the conference this speaker belongs to
3. Add speaker information:
   - Name (title field)
   - Photo and biography
   - Organization and designation
   - Expertise areas
   - Presentation details
4. Save the speaker profile

### Adding Committee Members

1. Navigate to **Content → Add content → Conference Committee Member**
2. Select the conference
3. Add member information:
   - Name (title field)
   - Photo and bio
   - Committee role
   - Organization and contact details
4. Save the committee member

### Managing Abstract Submissions

1. Navigate to **Content → Add content → Conference Abstract**
2. Select the conference
3. Fill in abstract details:
   - Title
   - Abstract content and authors
   - Keywords
   - Presentation type
4. The system will automatically set submission date and initial status

## Conference Landing Pages

Each conference automatically gets a dedicated landing page that includes:

- Conference details and description
- List of speakers with their profiles
- Committee members and their roles
- Abstract submission information (if enabled)
- Registration options (if enabled)

## Administrative Functions

### Helper Functions Available

The module provides several helper functions for developers:

- `conference_system_get_conferences_by_status($status)` - Get conferences by status
- `conference_system_get_conference_speakers($conference_id)` - Get speakers for a conference
- `conference_system_get_conference_committee($conference_id)` - Get committee members
- `conference_system_get_conference_abstracts($conference_id, $status)` - Get abstracts
- `conference_system_is_registration_open($conference_id)` - Check if registration is open
- `conference_system_is_abstract_submission_open($conference_id)` - Check if submissions are open

### Form Validation

The module includes custom validation for:

- Conference date validation (end date must be after start date)
- Speaker session times must be within conference dates
- Automatic submission date setting for abstracts

## Integration with Other Modules

The Conference System is designed to work with:

- **Webform module**: For registration and abstract submission forms
- **Paragraphs module**: For flexible content layouts
- **Layout Builder**: For custom conference page layouts
- **Bootstrap theme**: For responsive design

## Next Steps

1. **Create sample conferences** using the web interface
2. **Add speakers and committee members** for each conference
3. **Configure webforms** for registration and abstract submission
4. **Customize themes** for conference landing pages
5. **Set up user permissions** for different roles

## Support

For issues or questions about the Conference System module, check the Drupal logs at **Reports → Recent log messages** or contact your system administrator.

---

**Module Version**: 1.0  
**Drupal Version**: 11.x  
**Dependencies**: Node, Field, Taxonomy, User  
**Author**: Conference Management Team