# User Management Module

## Overview

The User Management module provides a comprehensive job application and candidate management system for the IIST Opportunity website. It enables users to register as candidates, browse job opportunities, apply for positions, and track their application status through a personalized dashboard.

## Features

### User Registration & Authentication
- Auto-assignment of "Candidate" role to new users
- Automatic redirection to dashboard after login
- Enhanced user registration process

### Dashboard System
- **User Dashboard**: Personalized dashboard showing recent applications and available jobs
- **Application Tracking**: View all submitted applications with status updates
- **Profile Management**: Edit and update user profile information
- **Quick Stats**: Overview of application statistics and activity

### Job Application System
- **Job Browsing**: View available job opportunities from News content
- **Application Forms**: Integration with existing webform-based application system
- **Status Tracking**: Track application status (submitted, under review, accepted, rejected)
- **Application History**: Complete history of all applications

### Admin Features
- **Application Management**: Track and manage all candidate applications
- **Status Updates**: Update application status for candidates
- **Settings Configuration**: Configure module behavior and preferences

## Installation

1. Enable the module:
   ```bash
   drush en user_management -y
   ```

2. Clear cache:
   ```bash
   drush cr
   ```

3. Configure permissions at `/admin/people/permissions`

4. Configure module settings at `/admin/config/user-management/settings`

## Configuration

### Permissions
The module provides these permissions:
- **Access user dashboard**: Allows access to the dashboard and job application features
- **Track job applications**: Allows users to track their application status
- **Manage own profile**: Allows users to manage their profile information

### Settings
Configure the module at `/admin/config/user-management/settings`:
- Auto-assign candidate role to new users
- Redirect candidates to dashboard after login
- Dashboard title and display options
- Number of recent applications and available jobs to show
- Email notification settings

### User Roles
The module works with the existing "candidate" role and enhances it with additional permissions:
- `access user dashboard`
- `track job applications` 
- `manage own profile`
- `access webform submission user`

## Routes

The module provides these main routes:

- `/user/dashboard` - Main user dashboard
- `/user/profile/manage` - Profile management page  
- `/user/dashboard/applications` - View all applications
- `/jobs/{node_id}/apply` - Job details and application page
- `/jobs/{node_id}/apply/{webform_id}` - Apply for specific job with webform

## Database Schema

The module creates a `user_job_applications` table to track applications:

```sql
CREATE TABLE user_job_applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  webform_id VARCHAR(255) NOT NULL,
  submission_id INT NOT NULL,
  job_node_id INT,
  status VARCHAR(50) DEFAULT 'submitted',
  applied_date INT NOT NULL,
  updated_date INT,
  notes TEXT
);
```

## Templates

The module provides custom Twig templates:

- `user-dashboard.html.twig` - Main dashboard layout
- `user-applications.html.twig` - Applications listing page
- `job-details.html.twig` - Job details and application form

## Integration

### Webform Integration
The module automatically tracks applications submitted through webforms that start with "job_application":
- `job_application`
- `job_application_for_faculty`
- `job_application_for_research_ass`
- etc.

### Content Integration  
Jobs are displayed from "News" content type nodes with job-related taxonomy tags or titles containing job keywords.

## Usage

### For Candidates

1. **Register/Login**: New users automatically get candidate role
2. **Dashboard**: Access personalized dashboard at `/user/dashboard`
3. **Browse Jobs**: View available opportunities on dashboard
4. **Apply**: Click "Apply" to view job details and application forms
5. **Track**: Monitor application status from dashboard or applications page
6. **Profile**: Manage profile information

### For Administrators

1. **Job Posting**: Create News nodes with job-related tags
2. **Application Management**: View submissions through webform admin
3. **Status Updates**: Update application status in the database
4. **User Management**: Manage candidate users and permissions

## Hooks

The module implements several Drupal hooks:

- `hook_user_login()` - Redirects candidates to dashboard
- `hook_user_insert()` - Auto-assigns candidate role
- `hook_webform_submission_insert()` - Tracks job applications
- `hook_theme()` - Registers custom templates

## Styling

The module includes CSS for enhanced styling:
- Dashboard layouts and cards
- Application status badges  
- Responsive design
- Bootstrap integration

## Troubleshooting

### Common Issues

1. **Dashboard not accessible**: Check user has "access user dashboard" permission
2. **Applications not tracked**: Verify webform ID starts with "job_application"
3. **Styling issues**: Clear cache and check CSS library loading
4. **Role not assigned**: Check auto-assignment setting in module config

### Debug Steps

1. Clear Drupal cache: `drush cr`
2. Check module is enabled: `drush pm:list | grep user_management`
3. Verify database table exists: Check `user_job_applications` table
4. Check user permissions and roles
5. Review Drupal logs for errors

## Development

### Extending the Module

To extend functionality:

1. Add new routes in `user_management.routing.yml`
2. Create new controllers in `src/Controller/`
3. Add services in `src/Service/`
4. Create templates in `templates/`
5. Add CSS/JS in respective directories

### API Usage

Use the provided services:

```php
// Get application tracker service
$tracker = \Drupal::service('user_management.application_tracker');

// Get job service  
$jobs = \Drupal::service('user_management.job_service');

// Track new application
$tracker->createJobApplication($user_id, $webform_id, $submission_id);

// Get user applications
$applications = $tracker->getUserApplications($user_id);
```

## Support

For issues or questions:
1. Check Drupal logs at `/admin/reports/dblog`
2. Review module configuration
3. Check user permissions and roles
4. Verify webform and content setup

## Version History

- **1.0.0** - Initial release with basic dashboard and application tracking
- Features: User dashboard, application tracking, job browsing, profile management

## License

This module is part of the IIST Opportunity website and follows Drupal's GPL licensing.