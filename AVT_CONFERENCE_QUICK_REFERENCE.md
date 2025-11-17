# AVT Conference Module - Quick Reference Guide

## Module Information
- **Name:** AVT Conference Management System
- **Machine Name:** `avt_conference`
- **Package:** AVT Conference
- **Version:** 1.0.0

## Installation

### Enable the Module
```bash
drush en avt_conference -y
drush cr
```

### If Migrating from Old Module
```bash
# First uninstall the old module
drush pm:uninstall conference_system -y

# Then enable the new one
drush en avt_conference -y
drush cr
```

## Dashboard URLs

### Admin Dashboards
- **System Overview:** `/admin/conference/overview`
- **Main Dashboard:** `/admin/conference`
- **User Guide:** `/admin/conference/guide`
- **Content Types Generator:** `/admin/conference/content-types`
- **Webform Generator:** `/admin/conference/webforms`

### Role-Based Dashboards
- **General Dashboard:** `/conference/dashboard`
- **Committee Dashboard:** `/committee/conference-dashboard`
- **Committee Webforms:** `/committee/webforms`

### Conference-Specific Routes
- **Conference Dashboard:** `/conference/{nid}/dashboard`
- **Registration:** `/conference/{nid}/register`
- **Abstract Submission:** `/conference/{nid}/abstract`
- **Travel Form:** `/conference/{nid}/travel`

## Permissions Required

### Admin Access
- `administer content` - Full administrative access
- `access admin dashboard` - Access to admin dashboard
- `administer site configuration` - Content type configuration

### Committee Access
- `access committee dashboard` - Access to committee dashboard
- Role: `committee` - Committee member role required

### General Access
- `access conference dashboard` - General conference dashboard access

## Key Features

### 1. Conference Management
- Create and manage multiple conferences
- Set conference dates, venues, and details
- Manage conference status and visibility

### 2. Speaker Management
- Add speaker profiles with bios
- Link speakers to conferences
- Display speaker presentations

### 3. Committee Management
- Organize committee members
- Assign roles and responsibilities
- Committee dashboard access

### 4. Registration System
- Webform-based registration
- Payment tracking
- Participant management

### 5. Abstract Submission
- Collect research abstracts
- Committee review workflow
- Status tracking

### 6. Travel Management
- Travel arrangement forms
- Accommodation tracking
- Logistics management

## Content Types

The module supports the following content types (create via admin interface):

1. **Conference**
   - Main conference information
   - Dates, venue, description
   - Related speakers and committee

2. **Conference Speaker**
   - Speaker profiles
   - Bios and presentations
   - Conference associations

3. **Conference Committee**
   - Committee member profiles
   - Roles and responsibilities
   - Contact information

## Webforms

Create webforms for:
- Conference Registration
- Abstract Submission
- Travel Arrangements
- Committee Reviews

## Dashboard Components

### Admin Dashboard Shows:
- Quick action buttons
- System status
- Recent activity
- Statistics (conferences, speakers, committee)

### Committee Dashboard Shows:
- Accessible webforms
- Submission reviews
- Review statistics
- Quick access to review tools

## Libraries Available

```yaml
# Use in your code:
$build['#attached']['library'][] = 'avt_conference/dashboard-styles';
$build['#attached']['library'][] = 'avt_conference/admin-dashboard';
$build['#attached']['library'][] = 'avt_conference/user-guide';
$build['#attached']['library'][] = 'avt_conference/content-types';
$build['#attached']['library'][] = 'avt_conference/webforms';
$build['#attached']['library'][] = 'avt_conference/frontend';
```

## Routes Available

### Administrative
- `avt_conference.overview` - System overview
- `avt_conference.admin_dashboard` - Admin dashboard
- `avt_conference.user_guide` - User guide
- `avt_conference.content_types` - Content type generator
- `avt_conference.webforms` - Webform generator
- `avt_conference.guide_section` - Guide sections

### Committee
- `avt_conference.committee_dashboard` - Committee dashboard
- `avt_conference.committee_webforms` - Committee webforms list
- `avt_conference.committee_webform_submissions` - Submission list
- `avt_conference.committee_review_submission` - Individual review

### Public/Conference
- `avt_conference.dashboard` - General dashboard
- `avt_conference.conference_dashboard` - Conference-specific dashboard
- `avt_conference.conference_register` - Registration form
- `avt_conference.conference_abstract` - Abstract submission
- `avt_conference.conference_travel` - Travel form

## Customization

### Override Templates
Copy templates from:
```
avt_conference/templates/
```
To your theme's templates directory.

Available templates:
- `node--conference.html.twig`
- `node--conference-speaker.html.twig`
- `node--conference-committee.html.twig`

### Custom CSS
Add your custom CSS by:
1. Copying CSS files from `css/` directory
2. Modifying as needed
3. Creating a new library in your theme

### Extend Controllers
Create custom controllers extending:
- `ConferenceAdminController`
- `CommitteeDashboardController`
- `ConferenceRegistrationController`

## Troubleshooting

### Dashboard Not Loading
```bash
drush cr
drush rebuild
```

### Permissions Issues
Check that user has:
- Appropriate role (committee, admin, etc.)
- Required permissions
- Access to webforms (if applicable)

### Menu Links Not Showing
```bash
drush cr
drush menu:rebuild
```

### CSS Not Loading
```bash
drush cr
# Check library definitions in avt_conference.libraries.yml
```

## Support & Documentation

### Full Documentation
Visit: `/admin/conference/guide`

### System Overview
Visit: `/admin/conference/overview`

### Create Content Types
Visit: `/admin/conference/content-types`

### Create Webforms
Visit: `/admin/conference/webforms`

## Development

### Adding New Dashboard Features
1. Edit appropriate controller in `src/Controller/`
2. Add routes in `avt_conference.routing.yml`
3. Add CSS/JS to libraries if needed
4. Clear cache

### Adding New Roles
1. Create role via Drupal admin
2. Add permission checks in controller
3. Create dashboard methods if needed
4. Add routes with role requirements

## Version History

### Version 1.0.0 (November 17, 2025)
- Initial release as `avt_conference`
- Migrated from `conference_system`
- Added role-based dashboards
- Enhanced admin interface
- Committee dashboard functionality
- Improved styling and interactions

---

For more information, visit the User Guide at `/admin/conference/guide`
