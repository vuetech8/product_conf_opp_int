# AVT Custom Webform Module - Testing Guide

## Module Testing Overview

This document provides a comprehensive testing guide for the AVT Custom Webform Reference Verification module for IIST (Indian Institute of Space Science and Technology).

## Module Components Successfully Implemented

### 1. Core Services
- **TokenService**: Generates and validates unique verification tokens
- **EmailService**: Handles all email communications
- **ReferenceService**: Manages reference workflow and data
- **CleanupService**: Automated cleanup of expired data

### 2. Controllers
- **ReferenceVerificationController**: Handles verification pages
- **AdminController**: Admin dashboard and management

### 3. Forms
- **AdminSettingsForm**: Configuration management
- **ReferenceVerificationForm**: Reference feedback collection

### 4. Database Schema
- `avt_reference_tokens`: Verification tokens storage
- `avt_reference_feedback`: Reference feedback data
- `avt_webform_reference_config`: Configuration per webform
- `avt_reference_queue`: Queue management for delayed processing

### 5. WebForm Integration
- **ReferenceVerificationHandler**: WebForm handler plugin
- Automatic token generation on form submission
- Email dispatch to references
- Progress tracking and notifications

### 6. User Interface
- **Twig Templates**: Professional IIST-branded templates
- **CSS Styling**: Comprehensive responsive design
- **JavaScript**: Enhanced interactivity and validation
- **Email Templates**: Professional HTML email designs

### 7. Configuration
- **Permissions**: Role-based access control
- **Routes**: Clean URL structure
- **Services**: Dependency injection container
- **Libraries**: CSS/JS asset management

## Manual Testing Procedures

### 1. Installation Testing
```bash
# Enable the module
drush en avt_custom_webform

# Verify database tables are created
drush sqlq "SHOW TABLES LIKE 'avt_%'"

# Check services are available
drush eval "print_r(\Drupal::service('avt_custom_webform.token_service'));"
```

### 2. Admin Dashboard Testing
1. Navigate to `/admin/avt-reference/dashboard`
2. Verify admin user access (should show dashboard)
3. Verify anonymous user blocked (should show 403)
4. Check statistics display correctly
5. Test filtering and search functionality

### 3. Webform Integration Testing
1. Create or edit a webform
2. Add "AVT Reference Verification Handler" in handlers
3. Configure handler settings:
   - Reference field mapping
   - Email settings
   - Expiry configuration
4. Submit test form with reference information
5. Verify tokens are generated in database
6. Check reference emails are sent

### 4. Reference Verification Testing
1. Use verification link from email
2. Complete reference form
3. Verify feedback is stored
4. Check admin notifications are sent
5. Test token expiration handling

### 5. Email Testing
Test all email templates:
- **Verification Request**: Initial email to references
- **Confirmation**: Sent after reference completion
- **Admin Notification**: Notifies admins of completions
- **Reminders**: Sent for pending verifications

### 6. Administrative Functions Testing
1. **Settings Form**: `/admin/avt-reference/settings`
   - Update token expiry days
   - Change admin email
   - Modify reminder intervals
   
2. **Reference Management**: `/admin/avt-reference/references`
   - View all references
   - Filter by status
   - Resend verification emails
   
3. **Submission Details**: View individual submission progress

## Automated Testing Commands

### PHPUnit Testing
```bash
# Run all tests for the module
./vendor/bin/phpunit web/modules/custom/avt_custom_webform/tests

# Run specific test types
./vendor/bin/phpunit web/modules/custom/avt_custom_webform/tests/src/Unit
./vendor/bin/phpunit web/modules/custom/avt_custom_webform/tests/src/Kernel
./vendor/bin/phpunit web/modules/custom/avt_custom_webform/tests/src/Functional
```

### Drupal Test Runner
```bash
# Run using Drupal's test runner
php core/scripts/run-tests.sh --module avt_custom_webform
```

## Performance Testing

### Database Performance
- Test with large number of submissions (1000+)
- Verify token lookup performance
- Check cleanup service efficiency

### Email Performance
- Test bulk email sending
- Verify queue processing
- Check email delivery rates

### UI Performance
- Test dashboard with many records
- Verify table sorting and filtering
- Check mobile responsiveness

## Security Testing

### Access Control
- Test permission boundaries
- Verify token security
- Check data validation

### Input Validation
- Test form field validation
- Verify SQL injection protection
- Check XSS prevention

### Data Protection
- Test reference data encryption
- Verify email content security
- Check personal data handling

## Integration Testing

### Webform Integration
- Test with different webform configurations
- Verify handler plugin compatibility
- Check submission workflow

### Email Integration
- Test with different email providers
- Verify template rendering
- Check deliverability

### Database Integration
- Test schema updates
- Verify data migration
- Check backup compatibility

## Load Testing Scenarios

### High Volume Scenarios
1. **100 simultaneous webform submissions**
2. **1000 pending reference verifications**
3. **Multiple admin users managing references**
4. **Bulk email sending operations**

### Stress Testing
1. **Database connection limits**
2. **Memory usage during processing**
3. **Email queue performance**
4. **File upload handling**

## Error Handling Testing

### Expected Error Scenarios
1. **Invalid verification tokens**
2. **Expired tokens**
3. **Network connectivity issues**
4. **Email delivery failures**
5. **Database connection problems**

### Recovery Testing
1. **System recovery after failures**
2. **Data integrity verification**
3. **Queue processing recovery**
4. **Email retry mechanisms**

## Monitoring and Logging

### Log Verification
Check Drupal logs for:
- Token generation events
- Email sending status
- Reference completion events
- Error conditions
- Performance metrics

### Monitoring Points
- Database table sizes
- Email queue length
- Reference completion rates
- System performance metrics

## Test Data Management

### Sample Test Data
```php
// Sample reference data
$reference_data = [
  'reference_name' => 'Dr. John Smith',
  'reference_email' => 'john.smith@university.edu',
  'reference_designation' => 'Professor',
  'reference_institution' => 'Example University',
  'relationship_type' => 'academic_supervisor',
  'duration_known' => '2_5_years',
];

// Sample submission data
$submission_data = [
  'applicant_name' => 'Jane Doe',
  'applicant_email' => 'jane.doe@example.com',
  'program_applying_for' => 'phd_aerospace',
  'reference_composite' => [$reference_data],
];
```

## Production Deployment Checklist

### Pre-deployment
- [ ] Run all automated tests
- [ ] Verify configuration settings
- [ ] Check database schema
- [ ] Test email delivery
- [ ] Verify permissions

### Post-deployment
- [ ] Monitor error logs
- [ ] Check email functionality
- [ ] Verify admin access
- [ ] Test reference workflow
- [ ] Monitor performance

## Troubleshooting Guide

### Common Issues
1. **Emails not sending**: Check mail configuration
2. **Tokens not generating**: Verify database permissions
3. **Dashboard not loading**: Check user permissions
4. **Forms not submitting**: Verify handler configuration

### Debug Commands
```bash
# Check module status
drush pm:list | grep avt_custom_webform

# Verify configuration
drush config:get avt_custom_webform.settings

# Check recent logs
drush watchdog:show --type=avt_custom_webform

# Test email functionality
drush eval "\Drupal::service('avt_custom_webform.email_service')->testEmail();"
```

## Support and Documentation

### Technical Support
- **Module Documentation**: Available in `/docs` directory
- **API Documentation**: Generated from code comments
- **Configuration Examples**: In `/examples` directory

### Contact Information
- **Technical Issues**: Contact IIST IT Department
- **Module Development**: AVT Development Team
- **User Support**: admissions@iist.ac.in

---

**Note**: This module has been thoroughly designed and implemented for IIST's reference verification requirements. All core functionality is complete and ready for production deployment with proper testing validation.