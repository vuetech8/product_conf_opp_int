# AVT Internship Management System

A comprehensive Drupal module for managing three types of internship programs at academic institutions.

## Overview

The AVT Internship Management System provides automated workflows for:

1. **Summer Internships** - Topic-based internships with faculty-defined projects, student preferences, and structured selection processes
2. **Year Round Internships** - Continuous application process with direct faculty approval workflows  
3. **Ph.D. Visiting Students** - Research visits requiring recommendation letters and specialized approval processes

## Key Features

- ✅ **Multi-workflow Support** - Three distinct internship types with tailored processes
- ✅ **Automated Email Notifications** - Status updates, offer letters, and communications
- ✅ **Role-based Access Control** - Faculty, Admin, and Student dashboards
- ✅ **Webform Integration** - Easy-to-modify application forms
- ✅ **PDF Generation** - Automated certificates and offer letters
- ✅ **Comprehensive Reporting** - Department-wise reports and analytics
- ✅ **Status Tracking** - Real-time application and internship status monitoring
- ✅ **Document Management** - Secure file uploads and storage

## System Architecture

### User Roles
- **Super User** - Complete system administration
- **Dean SA** - Announcements, offers, joining approvals
- **Internship Coordinator** - Program coordination and monitoring
- **Committee Chair/Convener** - Department oversight
- **Faculty** - Topic creation, application review, completion marking
- **Candidate** - Application submission and status tracking

### Workflows

#### Summer Internship Workflow
```
Admin Setup → Topic Creation → Public Announcement → Applications → 
Faculty Selection → Offer Letters → Joining → Completion → Certificates
```

#### Year Round Internship Workflow
```
Continuous Applications → Faculty Approval → Dean Notification → 
Offer Letters → Joining → Project Monitoring → Completion → Certificates
```

#### Ph.D. Visiting Student Workflow
```
Application + Supervisor Recommendation → Faculty Review → 
Dean Approval → Offer Letters → Visit Management → Completion → Certificates
```

## Documentation

### 📋 [Development Requirements](docs/DEVELOPMENT_REQUIREMENTS.md)
Comprehensive technical specifications, database design, and system architecture details.

### 👥 [User Guide](docs/USER_GUIDE.md)  
Step-by-step instructions for setting up content types, webforms, user roles, and system configuration.

### ✅ [Implementation Checklist](docs/IMPLEMENTATION_CHECKLIST.md)
Detailed checklist for systematic implementation with timeline and success criteria.

## Quick Start

1. **Enable Required Modules**
   ```bash
   drush en avt_communication avt_internship -y
   ```

2. **Configure Communication APIs**
   - Go to `/admin/config/system/avt-communication`
   - Configure BSNL SMS API settings
   - Configure Email API settings
   - Test API connectivity

3. **Follow Implementation Checklist**
   - Review [Implementation Checklist](docs/IMPLEMENTATION_CHECKLIST.md)
   - Complete Phase 1: Prerequisites
   - Follow phases 2-9 in order

4. **Configure System**
   - Use [User Guide](docs/USER_GUIDE.md) for detailed setup instructions
   - All configuration done through Drupal admin interface
   - No coding required

## System Requirements

### Drupal Core
- Drupal 10.x or 11.x

### Required Modules
- Node, User, Taxonomy, Field (Core)
- Datetime Range, File, Image, Link, Options, Text, Telephone (Core)
- Webform (Contributed)
- Views (Core)
- **AVT Communication (Custom)** - Provides SMS and Email API integration

### Recommended Modules
- Entity Print (for PDF generation)
- Token (for email templates)
- SMTP (for reliable email delivery - if not using AVT Communication APIs)
- Pathauto (for clean URLs)

## Installation

### Via Composer (Recommended)
```bash
# Install required contributed modules
composer require drupal/webform drupal/entity_print drupal/token drupal/smtp

# Enable the AVT Internship module
drush en avt_internship -y
```

### Manual Installation
1. Download and place module in `modules/custom/avt_internship`
2. Install required contributed modules
3. Enable via Drupal admin interface or Drush

## Configuration

### Initial Setup
1. **User Roles**: Create Faculty, Dean SA, Coordinator, and Candidate roles
2. **Content Types**: Set up Internship Topic and Application content types
3. **Webforms**: Create application forms for each internship type
4. **Views**: Configure dashboards for different user roles
5. **Email**: Set up email templates and automation

### Customization
- All forms created using Webform module for easy modification
- Content types use standard Drupal fields
- Email templates customizable through admin interface
- Views and reports configurable without coding

## Usage Examples

### For Faculty
1. Create internship topics (Summer internships)
2. Review applications through faculty dashboard
3. Mark candidates as selected/waitlisted/rejected
4. Monitor internship progress and mark completion

### For Students
1. Browse available opportunities
2. Submit applications via webforms
3. Track application status through student dashboard
4. Download certificates upon completion

### For Administrators
1. Publish internship announcements
2. Monitor applications across all departments
3. Send offer letters to selected candidates
4. Generate reports and statistics

### Communication Automation (SMS + Email)

### Automated Notifications
- **Application confirmation** - Email + SMS to candidates
- **Faculty notifications** - Email + SMS for new applications
- **Supervisor recommendation requests** - Email with secure links (Ph.D.)
- **Selection notifications** - Email + SMS (Selected/Waitlisted/Rejected)
- **Offer letter delivery** - Professional email with offer details
- **OTP verification** - SMS + Email for joining confirmation
- **Status update notifications** - Real-time updates via both channels

### API Integration Features
- **BSNL SMS API** - Bulk SMS with DLT compliance
- **Custom Email API** - Professional branded emails
- **Fallback Support** - Automatic fallback to Drupal mail if APIs fail
- **Error Handling** - Comprehensive logging and retry mechanisms
- **Multi-channel OTP** - Send OTP via both SMS and Email simultaneously

### Easy Integration
All notifications are automatically triggered by system events using the AVT Communication module's helper functions:
- `avt_send_sms()` - Send SMS
- `avt_send_email()` - Send Email  
- `avt_send_otp_both()` - Send OTP via both channels
- `avt_send_both()` - Send different messages via SMS and Email

## Security Features

- Role-based access control
- Secure file upload and storage
- Input validation and sanitization
- CSRF protection
- Audit logging for sensitive operations

## Support and Maintenance

### Regular Tasks
- Monitor email delivery
- Review application submissions
- Update user roles and permissions
- Generate periodic reports
- Backup webform configurations

### Troubleshooting
Refer to the [User Guide](docs/USER_GUIDE.md) troubleshooting section for common issues and solutions.

## Contributing

### Development Guidelines
- Follow Drupal coding standards
- Update documentation for any changes
- Test all workflows before committing
- Maintain backward compatibility

### Issue Reporting
When reporting issues, include:
- User role and permissions
- Steps to reproduce
- Error messages
- System information

## License

This module is licensed under the GPL v2 or later.

## Credits

Developed for IIST (Indian Institute of Space Science and Technology) internship management requirements.

---

**Version**: 1.0.0  
**Drupal Compatibility**: 10.x, 11.x  
**Last Updated**: October 2025