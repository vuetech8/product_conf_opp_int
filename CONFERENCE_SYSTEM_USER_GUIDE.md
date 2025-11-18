# 📖 AVT Conference Management System - Complete User Guide

**Version:** 1.0 | **Date:** November 17, 2025 | **Status:** Production Ready

Complete setup and usage instructions for managing academic conferences with role-based workflows and single webform approach.

---

## 🔗 Quick Navigation

- [Quick Start Guide](#-quick-start-guide)
- [System Overview](#-1-system-overview)
- [System Architecture](#-2-system-architecture)
- [User Roles & Permissions](#-3-user-roles--permissions)
- [Single Webform Approach](#-4-single-webform-approach-recommended)
- [Webform Structure & Sections](#-5-webform-structure--sections)
- [Role-Based Approval Sections](#-6-role-based-approval-sections)
- [Multi-Stage Approval Workflows](#-7-multi-stage-approval-workflows)
- [Email Notification System](#-8-email-notification-system)
- [Dashboard Usage by Role](#-9-dashboard-usage-by-role)
- [Conference Listing & Landing Pages](#-10-conference-listing--landing-pages)
- [Production Deployment](#-11-production-deployment)
- [Troubleshooting](#-12-troubleshooting)
- [Frequently Asked Questions](#-13-frequently-asked-questions)

---

## 🚀 Quick Start Guide

### For Administrators - Get Started in 5 Minutes

**Step 1: Access Admin Dashboard**
- Navigate to `/admin/conference`
- Review system statistics and pending items

**Step 2: Create First Conference**
- Go to `Content → Add content → Conference`
- Fill in conference details (dates, venue, fees, etc.)
- Select associated webforms
- Publish the conference

**Step 3: Review Webforms**
- Check webforms at `/admin/structure/webform`
- Verify role-based sections are configured:
  - `abstract_submission` - Has reviewer & committee sections
  - `conference_registration` - Has verification & payment sections
  - `payment_proof` - Has verification section
  - `travel_request` - Has arrangements section

**Step 4: Configure Email Handlers**
- For each webform, go to `Handlers` tab
- Add `Conference Email Notifications` handler
- Configure participant and organizer email settings
- Test email delivery

**Step 5: Test Workflows**
- Submit test forms as different roles
- Verify role-based sections appear correctly
- Test approval workflows end-to-end
- Clear test data before going live

---

## 🎯 1. System Overview

The AVT Conference Management System provides a comprehensive solution for managing academic conferences, including:

### Core Features

**📝 Conference Registration**
- Online registration with verification
- Committee approval workflow
- Payment processing integration

**📄 Abstract Submission**
- Multi-stage review process
- Reviewer assessment with ratings
- Committee final decision
- Session assignment

**💳 Payment Management**
- Payment proof upload
- Organizer verification
- Amount validation
- Status tracking

**✈️ Travel Assistance**
- Travel request submission
- Organizer approval
- Hotel booking management
- Transport arrangements

**📊 Role-Based Dashboards**
- Customized views for each role
- Real-time status updates
- Quick action buttons

**📧 Email Notifications**
- Automated notifications using AVT Communication Service
- Status change alerts
- Customizable templates

---

## 🏗️ 2. System Architecture

### 2.1 Core Components

**Content Types**
- **Conference** - Event information with 15+ fields
  - Dates, venue, fees, webform references
  - Status, website, contact information
  - Program details, thumbnail image

**Webforms (Single Form Approach)**
- **conference_registration** - Registration with verification
- **abstract_submission** - Abstracts with review workflow
- **payment_proof** - Payment upload with verification
- **travel_request** - Travel with organizer approval

**Modules**
- **avt_conference** - Main conference management module
- **avt_communication** - Email/SMS service integration
- **webform** - Form builder with conditional logic
- **views** - Content displays and filtering

### 2.2 Technology Stack

- **Drupal:** 10/11 core framework
- **Webform Module:** Advanced form builder with role-based access
- **Views:** Data display and filtering
- **Layout Builder:** Landing page construction
- **Entity Reference:** Content relationships

---

## 👥 3. User Roles & Permissions

### Role Definitions

| Role | Responsibilities | Webform Access | Dashboard |
|------|-----------------|----------------|-----------|
| **Administrator** | Complete system administration | Full access to all sections | `/admin/conference` |
| **Organizer** | Conference organization, final approvals | View all, edit approval sections | `/organizer/conference-dashboard` |
| **Committee** | Registration verification, decisions | View submissions, edit verification | `/committee/conference-dashboard` |
| **Reviewer** | Abstract review and assessment | View abstracts, edit review section | `/reviewer/conference-dashboard` |
| **Speaker** | Present at conference | View own submissions | `/speaker/conference-dashboard` |
| **Participant** | Attend conference, submit forms | Create submissions, view own | `/participant/conference-dashboard` |

### Permission Matrix

| Action | Participant | Speaker | Reviewer | Committee | Organizer | Admin |
|--------|------------|---------|----------|-----------|-----------|-------|
| Submit Forms | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Review Abstracts | ❌ | ❌ | ✅ | ✅ | ✅ | ✅ |
| Verify Registrations | ❌ | ❌ | ❌ | ✅ | ✅ | ✅ |
| Process Payments | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ |
| Create Conferences | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ |

---

## 📝 4. Single Webform Approach (RECOMMENDED)

### 🎯 Why Single Webform with Role-Based Sections?

Similar to the internship system, the conference system uses a **single webform approach** where each form contains multiple sections with role-based access control.

### Core Concept

Instead of creating separate forms for each stage of approval, we use **ONE webform with conditional sections**:

- ✅ **Participant Section:** Public submission fields (everyone can create)
- ✅ **Review Section:** Role-specific review/approval fields (specific roles can update)
- ✅ **Admin Section:** Final processing and status management (admin/organizer only)

### Benefits

| Benefit | Description |
|---------|-------------|
| **Single Source of Truth** | All submission data and approvals in one place |
| **Complete Audit Trail** | Full workflow history tracked in single submission |
| **Role-Based Security** | Field-level access control via conditional logic |
| **Simplified Management** | One form to maintain instead of multiple forms |
| **Better UX** | Users only see relevant fields for their role |
| **Easier Reporting** | All data in structured format for analytics |

### Traditional vs. Single Webform Approach

| Aspect | ❌ Traditional (Multiple Forms) | ✅ Single Webform Approach |
|--------|--------------------------------|----------------------------|
| **Forms Needed** | 4-5 separate forms per workflow | 1 form with conditional sections |
| **Data Storage** | Scattered across multiple submissions | Centralized in one submission |
| **Workflow Tracking** | Manual linking between forms | Automatic via status fields |
| **Reporting** | Complex joins across forms | Simple queries on single source |
| **Maintenance** | Update multiple forms | Update one form |

---

## 🏗️ 5. Webform Structure & Sections

### 5.1 Abstract Submission Webform

**Machine Name:** `abstract_submission`

####📝 Section 1: Author Information (All Users)
**Access:** All authenticated users can create and edit their own submission

Fields:
- Presenting Author Name, Email, Affiliation
- Co-authors (textarea)

#### 📄 Section 2: Abstract Details (All Users)
**Access:** All authenticated users can create and edit

Fields:
- Conference Selection (entity reference)
- Abstract Title (max 250 chars)
- Abstract Text (max 300 words)
- Keywords, Presentation Type, Track/Topic
- File Upload (PDF/DOC, 5MB)
- AV Requirements

#### 🔍 Section 3: Reviewer Assessment (Reviewers Only)
**Access Create:** None  
**Access Update:** reviewer, committee, organizer, administrator

**🔒 This section is HIDDEN from participants**

Fields:
- **review_status:** Pending ⏳ / Under Review 🔄 / Accepted ✅ / Rejected ❌ / Needs Revision 📝
- **reviewer_comments:** Detailed feedback (textarea, 4 rows)
- **quality_rating:** 1-5 scale (range field)
- **originality_rating:** 1-5 scale
- **relevance_rating:** 1-5 scale
- **presentation_quality:** 1-5 scale

#### ✅ Section 4: Committee Decision (Committee/Organizer Only)
**Access Update:** committee, organizer, administrator

**🔒 Hidden from participants and reviewers**

Fields:
- **committee_status:** Approved (Oral 🎤/Poster 📋)/Waitlisted ⏰/Declined ❌
- **committee_remarks:** Final decision notes
- **session_assignment:** Session number/time slot

---

### 5.2 Conference Registration Webform

**Machine Name:** `conference_registration`

#### 👤 Section 1-2: Participant Information & Registration Details
**Access:** All users (including anonymous)

Fields:
- Full Name, Email, Phone, Organization
- Conference Selection
- Registration Type (Early Bird/Regular/Student/Virtual)
- Attendance Type (In-Person/Virtual/Hybrid)
- Dietary Requirements, Special Requirements

#### ✅ Section 3: Committee Verification (Committee/Organizer Only)
**Access Update:** committee, organizer, administrator

Fields:
- **verification_status:** Pending ⏳ / Verified ✅ / Needs Info ⚠️ / Rejected ❌
- **verification_notes:** Committee notes

#### 💰 Section 4: Payment Processing (Organizer/Admin Only)
**Access Update:** organizer, administrator

Fields:
- **payment_status:** Pending ⏳ / Received 💰 / Verified ✅ / Refunded 🔄
- **payment_notes:** Internal payment notes

---

### 5.3 Payment Proof Upload Webform

**Machine Name:** `payment_proof`

#### 💳 Section 1-2: Participant & Payment Information
**Access:** All users

Fields:
- Participant Name, Email, Conference
- Payment Method, Transaction ID, Amount
- Receipt Upload (PDF/JPG/PNG)

#### ✅ Section 3: Payment Verification (Organizer/Admin Only)
**Access Update:** organizer, administrator

Fields:
- **verification_status:** Pending ⏳ / Verified ✅ / Discrepancy ⚠️ / Invalid ❌
- **verified_amount:** Actual amount verified (number field)
- **verification_notes:** Verification details

---

### 5.4 Travel Request Webform

**Machine Name:** `travel_request`

#### ✈️ Section 1: Travel Information
**Access:** All users

Fields:
- Participant Details, Conference
- Arrival/Departure Details
- Accommodation Preferences

#### ✅ Section 2: Travel Arrangements (Organizer Only)
**Access Update:** organizer, administrator

Fields:
- **approval_status:** Pending ⏳ / Approved ✅ / Partially Approved 🔸 / Declined ❌
- **hotel_booking_ref:** Booking confirmation
- **transport_arranged:** Checkbox ✓
- **organizer_notes:** Arrangement details

---

## 🔐 6. Role-Based Approval Sections

### 6.1 How Role-Based Access Works

Each webform section has two key access properties:

```yaml
'#access_create_roles': []
  # Empty = No one can create this section during initial submission
  
'#access_update_roles': ['reviewer', 'committee', 'organizer', 'administrator']
  # Only these roles can EDIT this section when viewing existing submission
```

### 6.2 Access Control Matrix

| Webform Section | Can Create | Can Update | Visibility |
|----------------|------------|------------|------------|
| Author Information | All Users | Author (own) | All |
| Reviewer Assessment | None | Reviewer, Committee, Organizer, Admin | Reviewers+ |
| Committee Decision | None | Committee, Organizer, Admin | Committee+ |
| Payment Processing | None | Organizer, Admin | Organizer+ |

### 6.3 Configuring Role-Based Sections

#### Manual Configuration via UI

1. Go to **Structure → Webforms → [Your Webform] → Build**
2. Add a new **Fieldset** for the role-specific section
3. Click **Advanced** tab on the fieldset
4. Scroll to **Access** section
5. Set **Create roles:** Leave empty for internal sections
6. Set **Update roles:** Select specific roles (reviewer, committee, etc.)
7. Add fields inside the fieldset
8. Save the webform

#### Automated Configuration (Already Done)

All conference webforms have been pre-configured with role-based sections using the automated script. The sections are already in place and working.

### 6.4 Testing Role-Based Access

#### Test as Participant
1. Login as participant user
2. Go to abstract submission form
3. ✅ Should see: Author info, abstract details
4. ❌ Should NOT see: Reviewer assessment, committee decision

#### Test as Reviewer
1. Login as reviewer user
2. Go to abstract submissions list
3. Open an existing submission
4. ✅ Should see: All participant fields + Reviewer assessment section
5. ✅ Can edit: Review status, comments, ratings
6. ❌ Should NOT see: Committee decision section

#### Test as Committee
1. Login as committee user
2. Open submission with completed review
3. ✅ Should see: All sections including committee decision
4. ✅ Can edit: Verification status, committee remarks

---

## 🔄 7. Multi-Stage Approval Workflows

### 7.1 Abstract Submission Workflow

```
┌─────────────────┐      ┌──────────────────┐      ┌─────────────────┐      ┌────────────────┐
│ 1. Participant  │  →   │ 2. Reviewer      │  →   │ 3. Committee    │  →   │ 4. Author      │
│ Submits         │      │ Assessment       │      │ Decision        │      │ Notified       │
│                 │      │                  │      │                 │      │                │
│ Status:         │      │ Status:          │      │ Status:         │      │ Status:        │
│ Submitted       │      │ Under Review     │      │ Approved/       │      │ Complete       │
│                 │      │ → Accepted/      │      │ Waitlisted/     │      │                │
│                 │      │    Rejected      │      │ Declined        │      │                │
└─────────────────┘      └──────────────────┘      └─────────────────┘      └────────────────┘
```

### 7.2 Registration Workflow

```
┌─────────────────┐      ┌──────────────────┐      ┌─────────────────┐      ┌────────────────┐
│ 1. Participant  │  →   │ 2. Committee     │  →   │ 3. Payment      │  →   │ 4. Confirmation│
│ Registers       │      │ Verification     │      │ Processing      │      │                │
│                 │      │                  │      │                 │      │ Badge prepared │
└─────────────────┘      └──────────────────┘      └─────────────────┘      └────────────────┘
```

### 7.3 Payment Verification Workflow

```
┌─────────────────┐      ┌──────────────────┐      ┌─────────────────┐      ┌────────────────┐
│ 1. Upload Proof │  →   │ 2. Organizer     │  →   │ 3. Status       │  →   │ 4. Notification│
│                 │      │ Verifies         │      │ Updated         │      │ Sent           │
└─────────────────┘      └──────────────────┘      └─────────────────┘      └────────────────┘
```

### 7.4 Managing Workflows

#### For Reviewers:
1. Access `/reviewer/conference-dashboard`
2. View pending abstract submissions
3. Click on submission to review
4. Scroll to **Reviewer Assessment** section
5. Select review status and add comments
6. Rate on multiple criteria (1-5)
7. Save the submission
8. Email notification sent to participant

#### For Committee:
1. Access `/committee/conference-dashboard`
2. View reviewed submissions (review_status != pending)
3. Open submission
4. Review participant data + reviewer assessment
5. Scroll to **Committee Decision** section
6. Make final decision and assign session
7. Save and notify participant

#### For Organizers:
1. Access `/organizer/conference-dashboard`
2. View all submissions across all stages
3. Process payments, verify proofs
4. Arrange travel, prepare materials
5. Monitor overall conference status

---

## 📧 8. Email Notification System

### 8.1 AVT Communication Service

The system uses the **AVT Communication Service** for sending emails via IIST's email API.

**Features:**
- ✅ Professional HTML email templates
- ✅ Automatic participant and organizer notifications
- ✅ Fallback to Drupal mail if API unavailable
- ✅ Comprehensive error logging

### 8.2 Email Handler Plugin

A custom webform handler `ConferenceEmailHandler` has been created at:

`web/modules/custom/avt_conference/src/Plugin/WebformHandler/ConferenceEmailHandler.php`

### 8.3 Configuring Email Notifications

#### For Each Webform:

1. Go to **Structure → Webforms → [Webform] → Handlers**
2. Click **Add handler**
3. Select **Conference Email Notifications**
4. Configure settings:
   - **Send participant email:** ✓ Enabled
   - **Participant subject:** "Conference [Type] Confirmation - IIST"
   - **Send organizer email:** ✓ Enabled
   - **Organizer email:** conference@iist.ac.in
   - **Organizer subject:** "New [Type] Submission Received"
5. Save handler configuration

#### Recommended Email Subjects:

| Webform | Participant Subject | Organizer Subject |
|---------|-------------------|-------------------|
| conference_registration | Conference Registration Confirmation - IIST | New Conference Registration Received |
| abstract_submission | Abstract Submission Confirmation - IIST | New Abstract Submission Received |
| payment_proof | Payment Proof Upload Confirmation - IIST | New Payment Proof Uploaded |
| travel_request | Travel Request Confirmation - IIST | New Travel Request Received |

### 8.4 Email Templates

**Participant Confirmation Email Includes:**
- Personalized greeting with participant name
- Confirmation message for submission type
- Summary table of submitted information
- Contact information for questions
- IIST branding and professional formatting

**Organizer Notification Email Includes:**
- New submission alert
- Participant name and contact info
- Complete submission details in table format
- Direct link to view submission
- Action items if needed

### 8.5 Testing Email System

```bash
# Test AVT Communication service directly
lando drush ev "
  \$service = \Drupal::service('avt_communication.service');
  \$result = \$service->sendEmail(
    'your@email.com',
    'Test Email',
    'This is a test email from conference system'
  );
  print_r(\$result);
"

# Check email logs
lando drush watchdog:show --type=avt_communication
```

---

## 📊 9. Dashboard Usage by Role

### 9.1 Admin Dashboard

**URL:** `/admin/conference`

**Statistics Overview:**
- Total Conferences
- Active Conferences
- Total Registrations
- Total Abstracts
- Total Speakers
- Pending Payments

**Quick Actions:**
- Create New Conference
- Manage Conferences
- View All Submissions
- Export Reports
- System Configuration

### 9.2 Organizer Dashboard

**URL:** `/organizer/conference-dashboard`

**Conference Management:**
- My Conferences
- Registration Status
- Abstract Review Status
- Payment Verification Queue
- Travel Requests

### 9.3 Committee Dashboard

**URL:** `/committee/conference-dashboard`

**Content:**
- Registrations Pending Verification
- Abstracts Pending Committee Decision
- Statistics by Conference

### 9.4 Reviewer Dashboard

**URL:** `/reviewer/conference-dashboard`

**Content:**
- Abstracts Assigned for Review
- Pending Reviews
- Completed Reviews
- Review Statistics

### 9.5 Participant Dashboard

**URL:** `/participant/conference-dashboard`

**Content:**
- My Registrations
- My Abstract Submissions
- Payment Status
- Travel Requests
- Available Conferences

---

## 🌐 10. Conference Listing & Landing Pages

### 10.1 Public Conference Listing

A view has been created to display conferences publicly:

**URL:** `/conferences`

**Features:**
- Displays published conferences
- Sortable by date
- Filterable by status
- Pagination (10 per page)
- Links to conference details

### 10.2 Landing Page with Layout Builder

Create a professional landing page using Layout Builder:

**Steps:**
1. Go to **Content → Add content → Basic page**
2. Title: "IIST Conference Management System"
3. Enable **Layout Builder** if prompted
4. Add blocks:
   - **Hero Section:** Custom HTML block with welcome message
   - **Featured Conferences:** View block (conference_listing:block_1)
   - **Quick Links:** Menu block with submission forms
   - **Contact Information:** Custom HTML block
5. Apply the pre-built CSS from `conference-landing.css`
6. Publish the page
7. Set as front page in **Configuration → Basic site settings**

### 10.3 Pre-Built Landing Page Styles

CSS file available at: `web/modules/custom/avt_conference/css/conference-landing.css`

**Includes Styles For:**
- Hero banner with gradient background
- Feature cards grid
- Process timeline
- Quick links section
- Contact cards
- Responsive design for mobile

---

## 🚀 11. Production Deployment

Refer to `PRODUCTION_DEPLOYMENT_GUIDE.md` for complete deployment checklist.

### 11.1 Pre-Launch Checklist

#### Security & Access:
- ☐ Remove test users (organizer_test, committee_test, etc.)
- ☐ Delete test conference (node 439)
- ☐ Review role permissions
- ☐ Secure file permissions
- ☐ Enable HTTPS

#### Email Configuration:
- ☐ Update organizer email addresses
- ☐ Test email delivery
- ☐ Configure email subjects
- ☐ Add email handlers to all webforms

#### Performance:
- ☐ Enable page caching
- ☐ Enable CSS/JS aggregation
- ☐ Configure Views caching
- ☐ Database backup strategy

#### Content:
- ☐ Create real conferences
- ☐ Update landing page content
- ☐ Configure menu items
- ☐ Test all workflows

### 11.2 Quick Deployment Commands

```bash
# Backup database
lando drush sql:dump > conference_production_$(date +%Y%m%d).sql

# Enable production settings
lando drush config:set system.performance cache.page.max_age 3600 -y
lando drush config:set system.performance css.preprocess true -y
lando drush config:set system.performance js.preprocess true -y

# Clear cache
lando drush cr

# Check security updates
lando drush pm:security
```

---

## 🔧 12. Troubleshooting

### 12.1 Role-Based Sections Not Visible

**Problem:** User with correct role cannot see their section

**Solutions:**
1. Clear cache: `lando drush cr`
2. Verify user has correct role: `lando drush user:information username`
3. Check webform configuration:
   - Go to webform → Build
   - Edit the fieldset
   - Check Advanced → Access → Update roles
4. Check if viewing own submission vs. others

### 12.2 Email Notifications Not Sending

**Solutions:**
1. Check AVT Communication service status:
   ```bash
   lando drush config:get avt_communication.settings email.enabled
   ```
2. Test email API directly:
   ```bash
   lando drush ev "\$service = \Drupal::service('avt_communication.service'); print_r(\$service->sendEmail('test@example.com', 'Test', 'Test'));"
   ```
3. Check logs:
   ```bash
   lando drush watchdog:show --type=avt_communication
   ```
4. Verify email handler is added to webform
5. Check spam/junk folder

### 12.3 Webform Submissions Not Visible

**Solutions:**
1. Check view filters (status, role, date range)
2. Verify permissions: `/admin/people/permissions`
3. Clear Views cache
4. Check if submissions exist: `/admin/structure/webform/manage/[webform_id]/results/submissions`

---

## ❓ 13. Frequently Asked Questions

**Q: Can participants see reviewer comments?**  
**A:** No. Role-based access control ensures participants only see their own submission sections. Reviewer assessment and committee decision sections are completely hidden from participants.

**Q: How do I add more reviewers?**  
**A:** Go to **People → Add user**, create the user, and assign the "reviewer" role. They will automatically see the reviewer assessment section on abstracts.

**Q: Can I customize email templates?**  
**A:** Yes. Edit the `ConferenceEmailHandler.php` file to modify email templates. Methods `buildParticipantEmailBody()` and `buildOrganizerEmailBody()` control the email content.

**Q: How do I export submission data?**  
**A:** Go to **Structure → Webforms → [Webform] → Results → Download**. Select format (Excel/CSV) and export options.

**Q: Can I add more approval stages?**  
**A:** Yes. Add new fieldsets to the webform with appropriate access roles. Follow the same pattern as existing sections.

**Q: What happens if email API fails?**  
**A:** The system automatically falls back to Drupal's native mail system if configured (`fallback_to_drupal` setting).

**Q: How do I bulk import conferences?**  
**A:** Use Drupal's Feeds module or create conferences programmatically via Drush. Contact your developer for custom import scripts.

**Q: Can anonymous users submit forms?**  
**A:** Yes, for registration and initial submissions. However, they cannot track submission status without creating an account. Encourage registration for better tracking.

---

## ✅ Implementation Summary

### What's Already Configured:

✅ **Webforms with Role-Based Sections** - All 4 webforms have approval sections configured  
✅ **User Roles & Permissions** - 6 roles defined with appropriate access  
✅ **Email Handler Plugin** - ConferenceEmailHandler ready for configuration  
✅ **Dashboard Controllers** - 6 role-specific dashboards implemented  
✅ **Conference Listing View** - Public conference view at /conferences  
✅ **Landing Page Assets** - CSS/JS ready for Layout Builder  
⏳ **Email Handlers Configuration** - Add handlers via UI to each webform  
⏳ **Landing Page Creation** - Create using Layout Builder  
⏳ **Production Testing** - Test all workflows with real users  

### Quick Reference Links:

- **Admin Dashboard:** `/admin/conference`
- **Manage Webforms:** `/admin/structure/webform`
- **View Roles:** `/admin/people/roles`
- **Permissions:** `/admin/people/permissions`
- **Conference Listing:** `/conferences`

### Support & Documentation:

- `CONFERENCE_SINGLE_WEBFORM_APPROACH.md` - Detailed webform structure
- `EMAIL_NOTIFICATIONS_SETUP.md` - Email configuration guide
- `PRODUCTION_DEPLOYMENT_GUIDE.md` - Deployment checklist
- `QUICK_REFERENCE.md` - Quick reference card

---

## 📞 Support & Contact

For additional assistance:
- Check system logs: `drush ws`
- Review module documentation
- Contact system administrator
- Submit issues to development team

---

**Document Version:** 1.0  
**Last Updated:** November 17, 2025  
**Maintained By:** AVT Development Team
