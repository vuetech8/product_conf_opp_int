# AVT Custom Webform - Reference Verification System

A comprehensive Drupal 11 module for automated reference verification in IIST (Indian Institute of Space Science and Technology) webforms.

## Overview

This module provides a complete reference verification system that integrates seamlessly with Drupal Webforms. When applicants submit forms with reference information, the system automatically sends verification emails to references with unique, secure links. References can then provide feedback through a professional interface, and administrators receive comprehensive management tools.

## Features

### Core Functionality
- ✅ **Automatic Reference Verification**: Sends emails to references upon form submission
- ✅ **Unique Verification Links**: Secure, time-limited tokens for each reference
- ✅ **Dynamic Reference Fields**: Support for 3-5 references as configured
- ✅ **Professional Email Templates**: IIST-branded HTML email templates
- ✅ **Comprehensive Admin Dashboard**: Full management interface for administrators
- ✅ **Reference Tracking**: Real-time progress tracking and notifications
- ✅ **Reminder System**: Automated reminders for pending verifications
- ✅ **Queue Management**: Background processing for email delivery

### Technical Features
- ✅ **WebForm Integration**: Custom WebForm handler plugin
- ✅ **Database Schema**: Four-table structure for data management
- ✅ **Service Architecture**: Modular service-based design
- ✅ **Permission System**: Role-based access control
- ✅ **Responsive UI**: Mobile-friendly interface design
- ✅ **Email Management**: Multiple email template support
- ✅ **Data Validation**: Comprehensive form validation
- ✅ **Error Handling**: Robust error management and logging

## Requirements

- Drupal 11.x
- Webform module (^6.0)
- PHP 8.1+
- MySQL/PostgreSQL database
- Email delivery system (SMTP recommended)

## Installation

### Method 1: Direct Installation
1. Download the module to `web/modules/custom/avt_custom_webform`
2. Enable the module:
   ```bash
   drush en avt_custom_webform
   ```
3. Import configuration:
   ```bash
   drush cim
   ```

### Method 2: Composer Installation
```bash
# Add to composer.json if available in repository
composer require drupal/avt_custom_webform
drush en avt_custom_webform
```

## Configuration

### Initial Setup
1. Navigate to **Administration** › **AVT Reference** › **Settings**
2. Configure basic settings:
   - Token expiry days (default: 14)
   - Admin email address
   - Reminder intervals
   - Email templates

### Webform Configuration
1. Create or edit a webform
2. Add reference fields using the composite field structure
3. Add "AVT Reference Verification Handler" in Webform handlers
4. Configure handler settings:
   - Map reference fields
   - Set email preferences
   - Configure notification options

## Usage

### For Applicants
1. Complete the webform with reference information
2. Submit the form
3. References automatically receive verification emails
4. Track progress through email notifications

### For References  
1. Receive verification email with unique link
2. Click the verification link
3. Complete the reference form with feedback
4. Submit to complete the verification process

### For Administrators
1. Access dashboard at `/admin/avt-reference/dashboard`
2. View submission statistics and progress
3. Manage reference verifications
4. Send reminder emails
5. Export data for reporting

## File Structure

```
avt_custom_webform/
├── config/
│   └── install/
│       ├── avt_custom_webform.permissions.yml
│       ├── avt_custom_webform.settings.yml
│       └── webform.webform.iist_reference_verification_form.yml
├── css/
│   └── avt-reference-verification.css
├── js/
│   └── avt-reference-verification.js
├── src/
│   ├── Controller/
│   │   ├── AdminController.php
│   │   └── ReferenceVerificationController.php
│   ├── Form/
│   │   ├── AdminSettingsForm.php
│   │   └── ReferenceVerificationForm.php
│   ├── Plugin/
│   │   └── WebformHandler/
│   │       └── ReferenceVerificationHandler.php
│   └── Service/
│       ├── CleanupService.php
│       ├── EmailService.php
│       ├── ReferenceService.php
│       └── TokenService.php
├── templates/
│   ├── email/
│   │   ├── avt-admin-notification-email.html.twig
│   │   ├── avt-verification-confirmation-email.html.twig
│   │   ├── avt-verification-reminder-email.html.twig
│   │   └── avt-verification-request-email.html.twig
│   ├── avt-admin-dashboard.html.twig
│   ├── avt-submission-details.html.twig
│   ├── avt-verification-error.html.twig
│   ├── avt-verification-page.html.twig
│   └── avt-verification-success.html.twig
├── tests/
│   └── src/
│       ├── Functional/
│       ├── Kernel/
│       └── Unit/
├── avt_custom_webform.info.yml
├── avt_custom_webform.install
├── avt_custom_webform.libraries.yml
├── avt_custom_webform.module
├── avt_custom_webform.routing.yml
├── avt_custom_webform.services.yml
├── README.md
└── TESTING.md
```

## Database Schema

### Tables Created
- **avt_reference_tokens**: Stores verification tokens and metadata
- **avt_reference_feedback**: Stores reference feedback submissions  
- **avt_webform_reference_config**: Configuration per webform
- **avt_reference_queue**: Queue for background email processing

## API Documentation

### Services Available

#### TokenService
```php
// Generate verification token
$token = \Drupal::service('avt_custom_webform.token_service')
  ->generateToken($submission_id, $reference_email, $reference_field);

// Validate token
$data = \Drupal::service('avt_custom_webform.token_service')
  ->validateToken($token);
```

#### EmailService  
```php
// Send verification email
\Drupal::service('avt_custom_webform.email_service')
  ->sendVerificationEmail($token_data, $submission_data);

// Send reminder email
\Drupal::service('avt_custom_webform.email_service')
  ->sendReminderEmail($token_data);
```

#### ReferenceService
```php
// Create reference tokens for submission
\Drupal::service('avt_custom_webform.reference_service')
  ->createReferenceTokens($submission_id, $references);

// Get statistics
$stats = \Drupal::service('avt_custom_webform.reference_service')
  ->getStatistics();
```

## Customization

### Email Templates
Email templates are located in `templates/email/` and can be customized:
- Modify HTML structure
- Update IIST branding elements
- Add custom styling
- Modify content sections

### CSS Styling
Main stylesheet: `css/avt-reference-verification.css`
- IIST brand colors and fonts
- Responsive design breakpoints
- Component-specific styling
- Print-friendly styles

### JavaScript Enhancement
Main script: `js/avt-reference-verification.js`
- Form validation
- AJAX functionality  
- Progress indicators
- Admin dashboard features

## Permissions

- **administer avt reference verification**: Full administrative access
- **access avt reference verification admin**: Access to admin dashboard
- **provide avt reference verification**: Ability to complete verifications

## Troubleshooting

### Common Issues

**Emails not sending**
- Check email configuration in Drupal
- Verify SMTP settings
- Check server email logs

**Dashboard not loading**
- Verify user permissions
- Check database connectivity
- Clear Drupal caches

**Verification links not working**
- Check token expiration settings
- Verify database integrity
- Check URL rewriting rules

### Debug Commands
```bash
# Check module status
drush pm:list | grep avt_custom_webform

# Clear caches
drush cr

# Check logs
drush watchdog:show --type=avt_custom_webform

# Verify configuration
drush config:get avt_custom_webform.settings
```

## Development

### Contributing
1. Fork the repository
2. Create feature branch
3. Make changes with tests
4. Submit pull request

### Testing
See `TESTING.md` for comprehensive testing procedures including:
- Unit tests
- Integration tests  
- Functional tests
- Manual testing procedures

## Security

- All user inputs are validated and sanitized
- Tokens use cryptographically secure random generation
- Database queries use parameterized statements
- Email content is properly escaped
- Access control through Drupal permissions

## Performance

- Database queries are optimized with proper indexing
- Email sending uses background queue processing  
- Frontend assets are optimized and minified
- Caching implemented where appropriate

## Support

### Documentation
- **Installation Guide**: This README
- **Testing Guide**: `TESTING.md`
- **API Documentation**: Generated from code comments

### Contact
- **Technical Support**: IIST IT Department
- **Module Issues**: GitHub Issues (if available)
- **General Questions**: admissions@iist.ac.in

## Changelog

### Version 1.0.0
- Initial release with complete functionality
- WebForm integration
- Email template system
- Admin dashboard
- Reference verification workflow
- Queue management system

## License

This module is developed specifically for IIST (Indian Institute of Space Science and Technology) and follows institutional licensing requirements.

---

**Developed for IIST by AVT Development Team**  
**Version**: 1.0.0  
**Drupal**: 11.x  
**Last Updated**: 2024