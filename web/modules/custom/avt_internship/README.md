# AVT Internship Management System

A comprehensive Drupal module for managing Summer Internships, Year Round Programs, and Ph.D. Visiting Student programs at academic institutions.

## 🚀 Features

### Core Functionality
- **Multi-Program Support**: Summer Internships, Year Round Programs, Ph.D. Visiting Students
- **Application Management**: Complete workflow from application to program completion
- **User Role Management**: Students, Faculty, Supervisors, Administrators
- **Approval Workflows**: Multi-stage approval process with notifications
- **Reporting & Analytics**: Comprehensive statistics and reporting tools

### Administrative Interface
- **Dashboard**: Centralized management with real-time statistics
- **Quick Actions**: One-click access to common administrative tasks
- **User Guide**: Built-in documentation and help system
- **Content Management**: Easy configuration of forms and content types
- **System Monitoring**: Health checks and performance indicators

### Student Features
- **Application Portal**: Intuitive application process with progress tracking
- **Document Management**: Upload and manage required documents
- **Status Tracking**: Real-time application status updates
- **Communication**: Integrated messaging with supervisors and administrators
- **Profile Management**: Complete academic and personal profile system

## 📋 System Requirements

### Technical Requirements
- **Drupal**: 10.x or 11.x
- **PHP**: 8.1 or higher
- **Database**: MySQL 8.0+ or PostgreSQL 13+
- **Web Server**: Apache 2.4+ or Nginx 1.18+

### Required Drupal Modules
- **Core Modules**: User, Node, Field, Views, Form API
- **Contrib Modules**: 
  - Webform (for application forms)
  - Views Bulk Operations (for bulk actions)
  - Token (for dynamic content)
  - Pathauto (for clean URLs)
  - Admin Toolbar (enhanced admin experience)

### Recommended Modules
- **Entity Reference**: For linking related content
- **Date Range**: For internship period management
- **File**: For document management
- **Image**: For profile photos and certificates
- **Taxonomy**: For program categorization

## 🛠 Installation

### Method 1: Composer Installation (Recommended)

```bash
# Navigate to your Drupal project
cd /path/to/your/drupal/project

# Install required dependencies
composer require drupal/webform drupal/views_bulk_operations drupal/token drupal/pathauto drupal/admin_toolbar

# Copy module files to custom modules directory
cp -r avt_internship web/modules/custom/

# Enable the module
drush en avt_internship -y

# Import configuration
drush config:import --partial --source=web/modules/custom/avt_internship/config/install/

# Clear caches
drush cr
```

### Method 2: Manual Installation

1. **Download Dependencies**: Install required contrib modules through Drupal admin interface
2. **Copy Files**: Place the `avt_internship` folder in `/modules/custom/`
3. **Enable Module**: Go to `/admin/modules` and enable "AVT Internship Management System"
4. **Configure Permissions**: Set up user permissions at `/admin/people/permissions`
5. **Import Configuration**: Use Configuration Management to import provided configs

### Method 3: Development Setup with Lando

```bash
# Clone the repository
git clone [repository-url]
cd iist_internship

# Start Lando environment
lando start

# Install dependencies
lando composer install

# Enable module
lando drush en avt_internship -y

# Import database (if available)
lando db-import database.sql

# Access the site
# URL will be displayed after lando start (typically https://iist-internship.lndo.site)
```

## ⚙️ Configuration

### Initial Setup

1. **Access Admin Dashboard**: Navigate to `/admin/internship`
2. **Run Quick Setup Wizard**: Follow the automated configuration process
3. **Configure User Roles**: Set up permissions for each user type
4. **Create Content Types**: Configure internship-related content types
5. **Set Up Webforms**: Create application and evaluation forms

### User Roles Configuration
#### Administrator
- Full system access
- User management
- System configuration
- Reporting and analytics

#### Faculty Supervisor
- Review applications
- Manage assigned students
- Submit evaluations
- Access student progress

#### Program Coordinator
- Manage program logistics
- Coordinate with faculty
- Handle communications
- Oversee workflows

#### Student
- Submit applications
- Upload documents
- Track progress
- Communicate with supervisors

### Content Types Setup

The system includes several pre-configured content types:

#### Internship Application
- **Fields**: Student info, program type, research interests, documents
- **Workflow**: Draft → Submitted → Under Review → Approved/Rejected
- **Permissions**: Students can create/edit, Faculty can review

#### Internship Topic
- **Fields**: Title, description, supervisor, requirements, availability
- **Workflow**: Active → Inactive
- **Permissions**: Faculty can create/edit, Students can view

#### Student Profile
- **Fields**: Academic info, contact details, documents, preferences
- **Workflow**: Incomplete → Complete → Verified
- **Permissions**: Student owns, Faculty can view

## 🎯 Usage Guide

### For Administrators

#### Dashboard Overview
- Access comprehensive statistics
- Monitor system health
- Manage user accounts
- Configure system settings

#### Application Management
1. **View Applications**: Use the applications dashboard to see all submissions
2. **Review Process**: Assign applications to faculty reviewers
3. **Status Updates**: Track application progress through workflow stages
4. **Communication**: Send notifications and updates to applicants

#### Reporting
- **Statistics Dashboard**: Real-time metrics and KPIs
- **Export Functions**: Generate reports for external use
- **Analytics**: Track trends and performance indicators

### For Faculty Supervisors

#### Application Review
1. **Access Reviews**: Navigate to your assigned applications
2. **Evaluation Forms**: Complete standardized evaluation forms
3. **Recommendations**: Submit recommendations and feedback
4. **Student Communication**: Direct messaging with applicants

#### Student Management
- **Monitor Progress**: Track student internship progress
- **Evaluations**: Submit periodic and final evaluations
- **Meeting Scheduling**: Coordinate meetings and check-ins

### For Students

#### Application Process
1. **Create Profile**: Complete your academic and personal profile
2. **Browse Topics**: Explore available internship opportunities
3. **Submit Application**: Complete application forms with required documents
4. **Track Status**: Monitor application progress in real-time

#### Document Management
- **Upload Requirements**: Submit transcripts, CV, research statements
- **Version Control**: Update documents as needed
- **Status Tracking**: See which documents are approved/pending

## 🔧 Advanced Configuration

### Custom Workflows

#### Application Workflow Customization
```yaml
# workflow.yml example
application_review:
  states:
    draft: 'Draft'
    submitted: 'Submitted'
    under_review: 'Under Review'
    approved: 'Approved'
    rejected: 'Rejected'
  transitions:
    submit:
      from: [draft]
      to: submitted
    start_review:
      from: [submitted]
      to: under_review
```

#### Email Notifications
- **Automatic Triggers**: Configure when emails are sent
- **Template Customization**: Modify email templates
- **Recipient Lists**: Define who receives notifications

### Integration Options

#### External Systems
- **Student Information Systems**: Import student data
- **HR Systems**: Export internship records
- **Calendar Integration**: Sync important dates
- **Payment Systems**: Handle stipend payments

#### API Integration
```php
// Example API endpoint usage
$api = \Drupal::service('avt_internship.api');
$applications = $api->getApplications([
  'status' => 'approved',
  'program' => 'summer_internship',
  'year' => 2024
]);
```

## 🛡 Security & Permissions

### Security Features
- **Role-Based Access Control**: Granular permissions system
- **Data Encryption**: Sensitive data protection
- **Audit Logging**: Complete action history
- **Session Management**: Secure authentication

### Permission Matrix

| Action | Student | Faculty | Coordinator | Admin |
|--------|---------|---------|-------------|-------|
| Create Application | ✅ | ❌ | ❌ | ✅ |
| Review Application | ❌ | ✅ | ✅ | ✅ |
| Manage Users | ❌ | ❌ | Limited | ✅ |
| System Config | ❌ | ❌ | ❌ | ✅ |
| View Reports | ❌ | Limited | ✅ | ✅ |

### Data Protection
- **GDPR Compliance**: Right to deletion, data portability
- **Privacy Controls**: Configurable privacy settings
- **Data Retention**: Automated cleanup policies
- **Access Logging**: Complete audit trails

## 📊 Monitoring & Maintenance

### Performance Monitoring
- **Database Performance**: Query optimization and indexing
- **Cache Management**: Automated cache invalidation
- **Error Logging**: Comprehensive error tracking
- **Resource Usage**: Memory and CPU monitoring

### Maintenance Tasks
```bash
# Daily maintenance
drush cron
drush cache:rebuild

# Weekly maintenance
drush sql:sanitize --sanitize-password=admin
drush config:export

# Monthly maintenance
drush database:log
drush watchdog:delete all
```

### Health Checks
- **System Status**: `/admin/reports/status`
- **Database Health**: Automated integrity checks
- **Module Updates**: Security and feature updates
- **Performance Metrics**: Response time monitoring

## 🤝 Contributing

### Development Setup
```bash
# Fork the repository
git fork [repository-url]

# Create feature branch
git checkout -b feature/new-feature

# Install development dependencies
composer install --dev

# Run tests
./vendor/bin/phpunit

# Code quality checks
./vendor/bin/phpcs
./vendor/bin/phpcbf
```

### Coding Standards
- **Drupal Coding Standards**: Follow Drupal.org guidelines
- **Documentation**: PHPDoc for all functions
- **Testing**: Unit tests for all new features
- **Security**: Security review for all changes

### Pull Request Process
1. Create feature branch from main
2. Implement changes with tests
3. Run code quality checks
4. Submit pull request with description
5. Address review feedback
6. Merge after approval

## 📞 Support

### Documentation
- **User Guide**: `/admin/internship/guide`
- **API Documentation**: Available in `/docs/api`
- **Video Tutorials**: Link to tutorial series
- **FAQ**: Common questions and answers

### Community Support
- **Issue Tracker**: GitHub Issues for bug reports
- **Discussion Forum**: Community discussions
- **Slack Channel**: Real-time support chat
- **Email Support**: support@example.com

### Professional Support
- **Implementation Services**: Professional setup assistance
- **Custom Development**: Feature customization
- **Training Services**: Staff training programs
- **Maintenance Contracts**: Ongoing support agreements

## 📄 License

This project is licensed under the GNU General Public License v2.0 - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- **Indian Institute of Space Science and Technology (IIST)**: Original requirements and testing
- **Drupal Community**: Framework and contributed modules
- **Contributors**: All developers who have contributed to this project
- **Beta Testers**: Institutions that provided feedback during development

---

## 📈 Changelog

### Version 2.1.0 (Current)
- ✅ Enhanced admin dashboard with real-time statistics
- ✅ Improved user guide with interactive elements
- ✅ Advanced search and filtering capabilities
- ✅ Mobile-responsive design improvements
- ✅ Performance optimizations

### Version 2.0.0
- ✅ Complete rewrite for Drupal 10/11 compatibility
- ✅ New administrative interface
- ✅ Enhanced workflow management
- ✅ Improved security features

### Version 1.x
- ✅ Initial release for Drupal 9
- ✅ Basic application management
- ✅ Simple reporting features

---

**For the latest updates and documentation, visit: [Project Homepage](https://github.com/your-org/avt-internship)**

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