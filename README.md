# IIST Internship Management System

A comprehensive Drupal-based internship management system for handling summer and regular internship applications, reviews, and lifecycle tracking.

## Features

### Multi-Preference Summer Internship System
- Students can select up to 3 topic preferences
- Faculty review each preference independently
- Dean approval workflow for each preference
- Sequential offer generation based on preference priority
- Automatic acceptance tracking

### Regular Internship Management
- Single topic application and review
- Faculty and Dean review workflow
- Offer letter generation and tracking
- Reference approval system

### Core Functionality
- **Faculty Dashboard**: View assigned applications, conduct reviews, track progress
- **Dean Dashboard**: Approve/reject applications, manage offers, view statistics
- **Offer Management**: Generate, preview, send, and track offer letters
- **Lifecycle Tracking**: Monitor student progress from application to completion
- **Document Generation**: Automated PDF generation for offers and certificates
- **Email Notifications**: Automated emails with development mode support
- **Custom Tables**: Efficient data storage for reviews, offers, and tracking

## Architecture

### Custom Database Tables
- `avt_internship_faculty_reviews` - Faculty and dean review decisions
- `avt_internship_documents` - Generated PDFs and certificates
- `avt_internship_offer_tracking` - Offer status and acceptance tracking
- `avt_internship_activity_log` - Audit trail for all actions

### Key Components
- Custom Module: `avt_internship` (web/modules/custom/avt_internship)
- Services: Review management, document generation, offer management, waitlist management
- Controllers: Faculty, Dean, and Student dashboards
- Forms: Review forms, topic submission, lifecycle tracking

## Documentation

Comprehensive documentation is available in the `/docs` directory:

- **[API Documentation](docs/API_DOCUMENTATION.md)** - Service methods and usage
- **[User Guides](docs/)** - Faculty, Student, and Admin guides
- **[Architecture](docs/UNIFIED_INTERNSHIP_ARCHITECTURE.md)** - System design and structure
- **[Testing Guide](docs/TESTING_GUIDE.md)** - Testing procedures and checklists
- **[Production Deployment](docs/PRODUCTION_DEPLOYMENT_GUIDE.md)** - Deployment instructions

## Installation

1. **Prerequisites**
   - Drupal 9.x or 10.x
   - PHP 8.0+
   - MySQL/MariaDB
   - Composer

2. **Setup**
   ```bash
   composer install
   drush cr
   drush updatedb
   ```

3. **Configuration**
   - Configure webforms for summer and regular internships
   - Set up email templates
   - Configure user roles and permissions

## Development

### Local Development with Lando
```bash
lando start
lando drush cr
```

### Development Mode
Email sending is automatically skipped on local/Lando environments. The system checks:
- `AVT_INTERNSHIP_DEVELOPMENT_MODE` constant
- `.lndo.site` domain
- `localhost` hostname

### Code Structure
```
web/modules/custom/avt_internship/
├── src/
│   ├── Controller/       # Dashboard controllers
│   ├── Form/            # Review and submission forms
│   ├── Service/         # Business logic services
│   └── Helper/          # Utility functions
├── templates/           # Twig templates
└── avt_internship.module
```

## Key Workflows

### Summer Internship (Multi-Preference)
1. Student submits application with 3 preferences
2. Faculty review each preference independently
3. Dean approves/rejects each preference
4. System generates offer for highest priority approved preference
5. Student accepts/rejects offer
6. If rejected, next preference offer is sent (if available)

### Regular Internship
1. Student submits application for single topic
2. Faculty reviews and accepts/rejects
3. Dean approves/rejects
4. Offer letter generated and sent
5. Student accepts/rejects
6. Lifecycle tracking (joined → in-progress → completed)

## Support

For issues, questions, or contributions, please contact the development team.

## License

Proprietary - IIST Internal Use Only
