# Reference Verification System - Drupal 11 Webform Functional Specification

## Overview

This specification outlines a comprehensive reference verification system built using Drupal 11 Webform module that allows candidates to submit applications with multiple references, automatically sends verification emails to references, and provides both reference feedback and administrative review capabilities within a single integrated form system.

## System Architecture

### Core Components
1. **Main Application Form** - Primary candidate application with reference fields
2. **Reference Verification Module** - Custom module for handling verification logic
3. **Email Automation System** - Automated email sending with unique verification links
4. **Reference Feedback Interface** - Pages for references to verify/reject candidates
5. **Administrative Review Panel** - Admin interface for reviewing and managing applications

## 1. Main Application Form

### Form Structure
**Webform ID**: `candidate_reference_application`
**Title**: "Candidate Application with Reference Verification"

#### Form Pages/Sections

##### Page 1: Candidate Information
- **Full Name** (Required)
- **Email Address** (Required)
- **Phone Number** (Required)
- **Position Applied For** (Select dropdown)
- **Cover Letter** (Text area)
- **Resume Upload** (File upload)

##### Page 2: Reference Information
**Section**: "Professional References"
**Description**: "Please provide 3-5 professional references. Each reference will receive an email to verify your application."

**Repeating Reference Fields** (Min: 3, Max: 5):
- **Reference Name** (Required)
- **Reference Title/Position** (Required)
- **Company/Organization** (Required)
- **Email Address** (Required, Email validation)
- **Phone Number** (Optional)
- **Relationship to Candidate** (Select: Supervisor, Colleague, Client, Other)
- **Years Known** (Number field)

##### Page 3: Additional Information
- **How did you hear about this position?** (Select/Other)
- **Availability Date** (Date field)
- **Salary Expectations** (Optional)
- **Additional Comments** (Text area)

##### Page 4: Consent and Submission
- **Consent Checkbox**: "I authorize the references listed to provide feedback about my professional qualifications"
- **Terms Agreement**: "I agree to the terms and conditions"
- **Final Review** section showing summary of entered data

### Form Behavior
- **Wizard-style** navigation with Previous/Next buttons
- **Save Draft** capability enabled
- **Client-side validation** for email formats and required fields
- **Unique submission** per user (prevent duplicate applications)

## 2. Reference Verification Module

### Module Details
**Module Name**: `reference_verification`
**Description**: "Handles automated reference verification emails and feedback collection"

### Core Functionality

#### Token Generation
- Generate unique, secure verification tokens for each reference
- Token format: `ref_[submission_id]_[reference_index]_[random_hash]`
- Tokens expire after 30 days
- Store tokens in custom database table

#### Database Schema

**Table**: `reference_verification_tokens`
```sql
- id (Primary Key, Auto Increment)
- webform_id (VARCHAR 255)
- submission_id (INT)
- reference_email (VARCHAR 255)
- verification_token (VARCHAR 255, Unique)
- status (ENUM: 'pending', 'completed', 'expired')
- created_timestamp (TIMESTAMP)
- expires_timestamp (TIMESTAMP)
- completed_timestamp (TIMESTAMP, NULL)
```

**Table**: `reference_feedback`
```sql
- id (Primary Key, Auto Increment)
- token_id (Foreign Key to reference_verification_tokens)
- verification_status (ENUM: 'approve', 'reject')
- feedback_text (TEXT)
- reference_rating (INT 1-5, NULL)
- submitted_timestamp (TIMESTAMP)
- reference_ip (VARCHAR 45)
```

#### API Endpoints
- `/reference/verify/{token}` - Reference verification page
- `/reference/submit/{token}` - Handle reference feedback submission
- `/admin/references/{submission_id}` - Admin review interface

## 3. Email Automation System

### Email Templates

#### Template 1: Reference Verification Request
**Subject**: "Reference Verification Request for [candidate_name]"

```html
<!DOCTYPE html>
<html>
<head>
    <title>Reference Verification Request</title>
</head>
<body>
    <h2>Reference Verification Request</h2>
    
    <p>Dear [reference_name],</p>
    
    <p>[candidate_name] has applied for the position of [position] at [organization_name] and has listed you as a professional reference.</p>
    
    <p><strong>Candidate Details:</strong></p>
    <ul>
        <li>Name: [candidate_name]</li>
        <li>Email: [candidate_email]</li>
        <li>Position Applied: [position]</li>
        <li>Relationship: [relationship_to_candidate]</li>
    </ul>
    
    <p>Please click the link below to verify this candidate's application and provide your feedback:</p>
    
    <p><a href="[verification_link]" style="background-color: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Verify Reference</a></p>
    
    <p>This verification link will expire on [expiry_date].</p>
    
    <p>If you have any questions, please contact us at [admin_email].</p>
    
    <p>Best regards,<br>
    [organization_name] HR Team</p>
    
    <hr>
    <p><small>This is an automated email. Please do not reply to this email address.</small></p>
</body>
</html>
```

#### Template 2: Admin Notification (New Application)
**Subject**: "New Application Submitted: [candidate_name]"

```html
<!DOCTYPE html>
<html>
<body>
    <h2>New Application Received</h2>
    
    <p>A new application has been submitted and reference verification emails have been sent.</p>
    
    <p><strong>Application Details:</strong></p>
    <ul>
        <li>Candidate: [candidate_name]</li>
        <li>Email: [candidate_email]</li>
        <li>Position: [position]</li>
        <li>Submission Date: [submission_date]</li>
        <li>Number of References: [reference_count]</li>
    </ul>
    
    <p><a href="[admin_review_link]">Review Application</a></p>
</body>
</html>
```

#### Template 3: Reference Completion Notification
**Subject**: "Reference Verified for [candidate_name]"

### Email Handlers

#### Webform Handler Configuration
```yaml
handlers:
  reference_verification_email:
    id: reference_verification_email
    handler_id: reference_verification_handler
    label: 'Reference Verification Email Handler'
    notes: 'Sends verification emails to all references'
    status: true
    conditions: []
    weight: 1
    settings:
      states: [completed]
      to_mail: '[webform_submission:values:reference_email]'
      subject: 'Reference Verification Request for [webform_submission:values:candidate_name]'
      body: '[reference_verification_email_template]'
      
  admin_notification:
    id: email
    handler_id: admin_notification
    label: 'Admin Notification'
    status: true
    weight: 2
    settings:
      to_mail: '[webform:setting:default_admin_email]'
      subject: 'New Application Submitted: [webform_submission:values:candidate_name]'
```

## 4. Reference Verification Interface

### Reference Verification Page
**URL**: `/reference/verify/{token}`

#### Page Structure
```html
<div class="reference-verification-container">
    <h1>Reference Verification</h1>
    
    <div class="candidate-info-panel">
        <h2>Candidate Information</h2>
        <div class="info-grid">
            <div>Name: [candidate_name]</div>
            <div>Position Applied: [position]</div>
            <div>Email: [candidate_email]</div>
            <div>Your Relationship: [relationship]</div>
        </div>
    </div>
    
    <form id="reference-verification-form">
        <div class="verification-section">
            <h3>Verification Status</h3>
            <div class="radio-group">
                <label>
                    <input type="radio" name="verification_status" value="approve" required>
                    I can verify and approve this candidate
                </label>
                <label>
                    <input type="radio" name="verification_status" value="reject" required>
                    I cannot verify this candidate
                </label>
            </div>
        </div>
        
        <div class="rating-section">
            <h3>Overall Rating (Optional)</h3>
            <div class="star-rating">
                <!-- 1-5 star rating system -->
            </div>
        </div>
        
        <div class="feedback-section">
            <h3>Comments/Feedback</h3>
            <textarea name="feedback_text" rows="6" placeholder="Please provide any additional comments about the candidate's qualifications, work ethic, or professional abilities..."></textarea>
        </div>
        
        <div class="contact-section">
            <h3>Contact Information (Optional)</h3>
            <input type="text" name="reference_phone" placeholder="Phone number for follow-up">
        </div>
        
        <button type="submit" class="submit-btn">Submit Verification</button>
    </form>
</div>
```

#### Form Validation
- **Required Fields**: verification_status
- **Optional Fields**: rating, feedback_text, contact_info
- **Security**: CSRF protection, token validation
- **Rate Limiting**: Prevent spam submissions

#### Success/Error Handling
- **Success**: Redirect to thank you page with confirmation
- **Invalid Token**: Display error message with contact information
- **Expired Token**: Display expiry message with request new link option

## 5. Administrative Review Interface

### Admin Dashboard Integration
**Location**: Within main webform as conditional sections
**Access**: Admin role with 'administer webform submissions' permission

#### Admin Review Sections (Conditional Fields)

##### Section 1: Reference Status Overview
```yaml
reference_status_overview:
  '#type': webform_section
  '#title': 'Reference Verification Status'
  '#access_create_roles': ['administrator', 'hr_manager']
  '#access_update_roles': ['administrator', 'hr_manager']
  '#access_view_roles': ['administrator', 'hr_manager']
  
  reference_summary_table:
    '#type': webform_table
    '#title': 'Reference Status Summary'
    '#readonly': true
    # Populated dynamically with reference verification status
```

##### Section 2: Admin Notes and Actions
```yaml
admin_review_section:
  '#type': webform_section
  '#title': 'Administrative Review'
  '#states':
    visible:
      - ':input[name="user_role"]': {value: 'administrator'}
  
  admin_overall_status:
    '#type': select
    '#title': 'Application Status'
    '#options':
      pending: 'Pending Review'
      under_review: 'Under Review'
      approved: 'Approved'
      rejected: 'Rejected'
      needs_improvement: 'Needs Improvement'
      on_hold: 'On Hold'
    '#default_value': 'pending'
    
  admin_internal_notes:
    '#type': textarea
    '#title': 'Internal Notes'
    '#description': 'Internal administrative notes (not visible to candidate or references)'
    '#rows': 5
    
  admin_score:
    '#type': number
    '#title': 'Overall Score (1-100)'
    '#min': 1
    '#max': 100
    '#step': 1
    
  admin_interview_scheduled:
    '#type': checkbox
    '#title': 'Interview Scheduled'
    
  admin_interview_date:
    '#type': datetime
    '#title': 'Interview Date'
    '#states':
      visible:
        ':input[name="admin_interview_scheduled"]': {checked: true}
        
  admin_next_actions:
    '#type': checkboxes
    '#title': 'Next Actions Required'
    '#options':
      schedule_interview: 'Schedule Interview'
      request_documents: 'Request Additional Documents'
      background_check: 'Initiate Background Check'
      salary_negotiation: 'Begin Salary Negotiation'
      reference_call: 'Schedule Reference Phone Calls'
      
  admin_assigned_reviewer:
    '#type': entity_autocomplete
    '#title': 'Assigned Reviewer'
    '#target_type': user
    '#selection_settings':
      include_anonymous: false
      filter:
        role: ['administrator', 'hr_manager']
```

##### Section 3: Communication Log
```yaml
communication_log:
  '#type': webform_section
  '#title': 'Communication History'
  
  admin_communication_log:
    '#type': textarea
    '#title': 'Communication Log'
    '#description': 'Record of all communications with candidate and references'
    '#readonly': true
    
  add_communication_entry:
    '#type': textarea
    '#title': 'Add Communication Entry'
    '#placeholder': 'Enter new communication entry...'
```

### Admin Workflow Features

#### Status Workflow
1. **New Application** → Pending Review
2. **References Received** → Under Review
3. **Admin Review** → Approved/Rejected/Needs Improvement
4. **Final Decision** → Closed

#### Notification Triggers
- **Email to Admin**: When all references are completed
- **Email to Candidate**: When status changes to Approved/Rejected
- **Email to HR**: When application moves to interview stage

#### Reporting Features
- **Dashboard Widgets**: 
  - Applications pending reference verification
  - Applications ready for review
  - Average time to complete verification
  - Reference completion rates

## 6. Security and Compliance

### Security Measures
- **Token Security**: Cryptographically secure random tokens
- **Access Control**: Role-based permissions for all interfaces
- **Rate Limiting**: Prevent automated attacks on verification endpoints
- **CSRF Protection**: All forms protected against cross-site request forgery
- **Data Encryption**: Sensitive data encrypted at rest
- **Audit Logging**: All actions logged for compliance

### Privacy Compliance
- **GDPR Compliance**: Data retention policies and right to deletion
- **Consent Management**: Clear consent for reference checking
- **Data Minimization**: Only collect necessary information
- **Access Logging**: Track who accesses what data when

### Data Retention
- **Application Data**: Retained for 2 years
- **Verification Tokens**: Automatically purged after expiration
- **Reference Feedback**: Retained with application data
- **Admin Notes**: Retained per company policy

## 7. Implementation Timeline

### Phase 1: Core Setup (Week 1-2)
- [x] Install and configure required modules
- [x] Create custom reference_verification module
- [x] Set up database schema
- [x] Create basic webform structure

### Phase 2: Email Automation (Week 3)
- [ ] Implement email templates
- [ ] Configure webform handlers
- [ ] Set up token generation system
- [ ] Test email delivery

### Phase 3: Reference Interface (Week 4)
- [ ] Create reference verification pages
- [ ] Implement feedback form
- [ ] Add security measures
- [ ] Test verification workflow

### Phase 4: Admin Interface (Week 5)
- [ ] Add admin sections to webform
- [ ] Implement status management
- [ ] Create reporting dashboard
- [ ] Add notification system

### Phase 5: Testing and Deployment (Week 6)
- [ ] User acceptance testing
- [ ] Security testing
- [ ] Performance testing
- [ ] Production deployment

## 8. Testing Requirements

### Functional Testing
- [ ] Application submission workflow
- [ ] Email delivery and template rendering
- [ ] Reference verification process
- [ ] Admin review functionality
- [ ] Status change notifications

### Security Testing
- [ ] Token validation and expiration
- [ ] Access control verification
- [ ] Input sanitization
- [ ] CSRF protection
- [ ] Rate limiting

### Performance Testing
- [ ] Form submission under load
- [ ] Email queue processing
- [ ] Database query optimization
- [ ] Page load times

## 9. Configuration Files

### Required Drupal Modules
```yaml
dependencies:
  - webform
  - webform_ui
  - webform_templates
  - token
  - email (core)
  - user (core)
  - system (core)
```

### Webform Export Configuration
The main webform configuration will be exportable as:
`config/sync/webform.webform.candidate_reference_application.yml`

### Custom Module Structure
```
web/modules/custom/reference_verification/
├── reference_verification.info.yml
├── reference_verification.module
├── reference_verification.routing.yml
├── reference_verification.services.yml
├── reference_verification.install
├── src/
│   ├── Controller/
│   │   ├── ReferenceVerificationController.php
│   │   └── AdminController.php
│   ├── Form/
│   │   ├── ReferenceVerificationForm.php
│   │   └── AdminSettingsForm.php
│   ├── Plugin/
│   │   └── WebformHandler/
│   │       └── ReferenceVerificationHandler.php
│   └── Service/
│       ├── TokenService.php
│       ├── EmailService.php
│       └── ReferenceService.php
├── templates/
│   ├── reference-verification-form.html.twig
│   ├── reference-verification-thank-you.html.twig
│   └── admin-reference-dashboard.html.twig
└── config/
    └── install/
        └── reference_verification.settings.yml
```

## 10. User Experience Flow

### Candidate Journey
1. **Application Submission**
   - Fill out application form
   - Add 3-5 references
   - Submit application
   - Receive confirmation email

2. **Reference Process**
   - References receive verification emails
   - Candidate can track reference status
   - Notifications when references complete

3. **Admin Review**
   - Application moves to admin review
   - Candidate receives status updates
   - Final decision notification

### Reference Journey
1. **Email Notification**
   - Receive verification request email
   - Click secure verification link
   - Land on verification page

2. **Verification Process**
   - Review candidate information
   - Provide approval/rejection
   - Add feedback and rating
   - Submit verification

3. **Confirmation**
   - Receive thank you message
   - Optional: Receive follow-up communications

### Admin Journey
1. **Application Monitoring**
   - Dashboard view of all applications
   - Track reference completion status
   - Priority queue for ready applications

2. **Review Process**
   - Review application and references
   - Add internal notes and scores
   - Update application status
   - Schedule next actions

3. **Communication Management**
   - Send status updates to candidates
   - Coordinate with references if needed
   - Maintain communication log

## 11. Customization Options

### Configurable Settings
- Number of required references (3-10)
- Token expiration time (7-90 days)
- Email template customization
- Status workflow customization
- Notification timing and recipients
- Rating system (stars, numbers, etc.)

### Integration Points
- **CRM Integration**: Export data to external CRM systems
- **HR Systems**: Integration with existing HR workflows
- **Calendar Systems**: Interview scheduling integration
- **Document Management**: Integration with document storage
- **Analytics**: Custom reporting and analytics

## 12. Maintenance and Support

### Regular Tasks
- **Token Cleanup**: Automated cleanup of expired tokens
- **Email Queue Management**: Monitor email delivery
- **Database Maintenance**: Regular optimization and cleanup
- **Backup Procedures**: Regular data backups
- **Security Updates**: Keep modules and core updated

### Monitoring
- **System Health**: Monitor application performance
- **Email Delivery**: Track email success rates
- **User Activity**: Monitor form submission patterns
- **Error Logging**: Track and resolve errors
- **Security Monitoring**: Monitor for suspicious activity

---

This specification provides a complete blueprint for implementing a robust reference verification system within Drupal 11 using the Webform module, ensuring all requirements are met while maintaining security, usability, and administrative control.