# Reference Verification Module - Implementation Plan

## Overview
This document outlines the step-by-step implementation plan for creating the reference verification module for Drupal 11. The module will integrate with Webform to provide automated reference checking functionality.

## Module Structure
```
web/modules/custom/reference_verification/
├── reference_verification.info.yml          # Module metadata and dependencies
├── reference_verification.install           # Database schema and install hooks
├── reference_verification.module            # Main module file with hooks
├── reference_verification.routing.yml       # URL routing configuration
├── reference_verification.services.yml      # Service definitions
├── reference_verification.permissions.yml   # Permission definitions
├── reference_verification.libraries.yml     # CSS/JS library definitions
├── config/
│   └── install/
│       └── reference_verification.settings.yml
├── src/
│   ├── Controller/
│   │   ├── ReferenceVerificationController.php
│   │   └── AdminController.php
│   ├── Form/
│   │   ├── AdminSettingsForm.php
│   │   └── ReferenceVerificationForm.php
│   ├── Plugin/
│   │   └── WebformHandler/
│   │       └── ReferenceVerificationHandler.php
│   ├── Service/
│   │   ├── TokenService.php
│   │   ├── EmailService.php
│   │   ├── ReferenceService.php
│   │   └── CleanupService.php
│   └── EventSubscriber/
│       └── ReferenceVerificationEventSubscriber.php
├── templates/
│   ├── reference-verification-form.html.twig
│   ├── reference-verification-thank-you.html.twig
│   ├── admin-reference-dashboard.html.twig
│   └── email/
│       ├── reference-verification-request.html.twig
│       └── admin-notification.html.twig
├── css/
│   └── reference-verification.css
├── js/
│   └── reference-verification.js
└── tests/
    ├── src/
    │   ├── Unit/
    │   ├── Kernel/
    │   └── Functional/
    └── fixtures/
```

## Implementation Steps

### Phase 1: Core Module Setup

#### Step 1: Module Info File
**File**: `reference_verification.info.yml`
- Define module metadata
- Specify Drupal 11 compatibility
- List required dependencies (webform, token, user, system)
- Set package and configure route

#### Step 2: Database Schema
**File**: `reference_verification.install`
- Create `reference_verification_tokens` table
- Create `reference_feedback` table
- Add indexes for performance
- Include update hooks for schema changes
- Add uninstall cleanup

#### Step 3: Permissions
**File**: `reference_verification.permissions.yml`
- `administer reference verification`: Full admin access
- `view reference verification`: View verification status
- `submit reference verification`: Submit reference feedback

#### Step 4: Routing Configuration
**File**: `reference_verification.routing.yml`
- `/reference/verify/{token}`: Verification page
- `/reference/submit/{token}`: Submit verification (POST)
- `/reference/thank-you`: Thank you page
- `/admin/config/reference-verification/settings`: Admin settings
- `/admin/reference-verification/dashboard`: Admin dashboard

### Phase 2: Core Services

#### Step 5: Token Service
**File**: `src/Service/TokenService.php`
**Purpose**: Generate and manage verification tokens
**Methods**:
- `generateToken($submission_id, $reference_email, $reference_name)`
- `validateToken($token)`
- `getTokenData($token)`
- `markTokenAsUsed($token)`
- `cleanupExpiredTokens()`

#### Step 6: Email Service
**File**: `src/Service/EmailService.php`
**Purpose**: Handle email sending and template processing
**Methods**:
- `sendVerificationEmail($token_data, $submission_data)`
- `sendAdminNotification($submission_data)`
- `sendReferenceCompletionNotification($token_data)`
- `processEmailTemplate($template, $variables)`

#### Step 7: Reference Service
**File**: `src/Service/ReferenceService.php`
**Purpose**: Manage reference workflow and data
**Methods**:
- `processSubmissionReferences($submission)`
- `saveReferenceFeedback($token_id, $feedback_data)`
- `getReferenceStatus($submission_id)`
- `getAllReferencesForSubmission($submission_id)`
- `updateReferenceStatus($token_id, $status)`

#### Step 8: Cleanup Service
**File**: `src/Service/CleanupService.php`
**Purpose**: Automated maintenance and cleanup
**Methods**:
- `cleanupExpiredTokens()`
- `archiveOldSubmissions()`
- `generateCleanupReport()`

### Phase 3: Controllers and Forms

#### Step 9: Reference Verification Controller
**File**: `src/Controller/ReferenceVerificationController.php`
**Purpose**: Handle reference verification pages
**Methods**:
- `verifyPage($token)`: Display verification form
- `submitVerification(Request $request, $token)`: Process form submission
- `thankYouPage()`: Display thank you message

#### Step 10: Admin Controller
**File**: `src/Controller/AdminController.php`
**Purpose**: Admin dashboard and management
**Methods**:
- `dashboard()`: Admin dashboard with statistics
- `viewApplication($submission_id)`: View specific application
- `exportData()`: Export reference data

#### Step 11: Admin Settings Form
**File**: `src/Form/AdminSettingsForm.php`
**Purpose**: Module configuration interface
**Settings**:
- Token expiration time
- Email templates
- Required number of references
- Admin notification settings
- Auto-cleanup settings

#### Step 12: Reference Verification Form
**File**: `src/Form/ReferenceVerificationForm.php`
**Purpose**: Reference feedback submission form
**Fields**:
- Verification status (approve/reject)
- Rating (1-5 stars)
- Feedback text
- Contact information

### Phase 4: Webform Integration

#### Step 13: Webform Handler Plugin
**File**: `src/Plugin/WebformHandler/ReferenceVerificationHandler.php`
**Purpose**: Process webform submissions
**Functionality**:
- Extract reference data from submission
- Generate verification tokens
- Send verification emails
- Update submission with reference status

### Phase 5: Templates and Frontend

#### Step 14: Twig Templates
**Files**:
- `templates/reference-verification-form.html.twig`
- `templates/reference-verification-thank-you.html.twig`
- `templates/admin-reference-dashboard.html.twig`
- `templates/email/reference-verification-request.html.twig`

#### Step 15: CSS and JavaScript
**Files**:
- `css/reference-verification.css`: Styling for forms and pages
- `js/reference-verification.js`: Interactive features (star rating, form validation)

#### Step 16: Library Definitions
**File**: `reference_verification.libraries.yml`
- Define CSS/JS libraries
- Set dependencies
- Configure browser compatibility

### Phase 6: Webform Configuration

#### Step 17: Main Webform YAML
**File**: `config/sync/webform.webform.candidate_reference_application.yml`
**Structure**:
- Multi-page wizard form
- Candidate information page
- Reference information page (repeating fields)
- Additional information page
- Consent and submission page
- Admin review sections (conditional)

### Phase 7: Testing and Quality Assurance

#### Step 18: Unit Tests
**Directory**: `tests/src/Unit/`
**Coverage**:
- TokenService functionality
- EmailService methods
- ReferenceService logic
- Form validation

#### Step 19: Kernel Tests
**Directory**: `tests/src/Kernel/`
**Coverage**:
- Database operations
- Service integration
- Plugin functionality

#### Step 20: Functional Tests
**Directory**: `tests/src/Functional/`
**Coverage**:
- End-to-end workflows
- Form submissions
- Email delivery
- Admin interface

## Implementation Order and Dependencies

### Week 1: Foundation
1. Module info file
2. Database schema
3. Permissions
4. Routing configuration
5. Services configuration

### Week 2: Core Services
6. Token Service
7. Email Service
8. Reference Service
9. Cleanup Service

### Week 3: Controllers and Forms
10. Reference Verification Controller
11. Admin Controller
12. Admin Settings Form
13. Reference Verification Form

### Week 4: Integration
14. Webform Handler Plugin
15. Templates
16. CSS and JavaScript
17. Main Webform Configuration

### Week 5: Testing
18. Unit Tests
19. Kernel Tests
20. Functional Tests

## Key Considerations

### Security
- CSRF protection on all forms
- Token validation and expiration
- Input sanitization
- Rate limiting for verification attempts
- Secure random token generation

### Performance
- Database indexes on frequently queried fields
- Efficient query patterns
- Caching for reference status
- Background processing for email sending
- Automated cleanup of old data

### Scalability
- Queue system for email processing
- Pagination for admin interfaces
- Configurable limits and timeouts
- Database optimization
- CDN support for assets

### Maintainability
- Clear code documentation
- Consistent coding standards
- Comprehensive test coverage
- Configuration management
- Update and migration paths

### User Experience
- Clear form validation messages
- Progress indicators
- Mobile-responsive design
- Accessibility compliance
- Intuitive navigation

## Configuration Requirements

### Required Modules
- webform (with UI and templates)
- token
- user (core)
- system (core)
- field (core)
- file (core)

### Optional Modules (Recommended)
- mail_system (for enhanced email handling)
- queue_ui (for monitoring email queues)
- views (for custom admin reports)
- admin_toolbar (for admin navigation)

### Server Requirements
- PHP 8.1+ (for Drupal 11)
- MySQL 5.7+ or PostgreSQL 10+
- Email sending capability (SMTP recommended)
- Cron job access for cleanup tasks

## Deployment Checklist

### Pre-deployment
- [ ] Code review completed
- [ ] All tests passing
- [ ] Security review completed
- [ ] Performance testing completed
- [ ] Documentation updated

### Deployment
- [ ] Module installed and enabled
- [ ] Database updates run
- [ ] Configuration imported
- [ ] Permissions configured
- [ ] Email templates tested

### Post-deployment
- [ ] Functionality verification
- [ ] Email delivery testing
- [ ] Admin training completed
- [ ] User documentation provided
- [ ] Monitoring setup verified

This implementation plan provides a comprehensive roadmap for building the reference verification module while ensuring quality, security, and maintainability.