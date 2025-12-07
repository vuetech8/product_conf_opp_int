# Offer Letter System - User Guide

**Version 2.0** - Updated with New Organized Structure

## 🆕 What's New in Version 2.0

### New Three-Tab Organization
The system is now organized by webform (program) with three dedicated tabs:
- **Applications** - Review and approve applications
- **Offer Letters** - Generate and send offers
- **Certificates** - Issue completion certificates

### Updated Routes (All Under `/dean/`)
All routes moved from `/admin/internship/*` to `/dean/*`:
- Settings: `/dean/offer-settings`
- Applications: `/dean/webform/{webform_id}/applications`
- Offer Letters: `/dean/webform/{webform_id}/offer_letters`
- Certificates: `/dean/webform/{webform_id}/certificates`

### Benefits
✅ Better organization by program
✅ Clear workflow: Applications → Offers → Certificates
✅ Quick overview of all offers per program
✅ Easy navigation between related sections

---

## 📘 Table of Contents

1. [Quick Start Guide](#quick-start-guide)
2. [Introduction](#introduction)
3. [For Dean/System Administrators](#for-deansystem-administrators)
4. [For Faculty Members](#for-faculty-members)
5. [For Students](#for-students)
6. [Troubleshooting](#troubleshooting)
7. [FAQs](#faqs)

---

## Quick Start Guide

### 🚀 For Administrators (First Time Setup)

**Step 1: Login**
- Go to `http://[your-site]/user/login`
- Enter dean_sa credentials

**Step 2: Configure Settings** (one-time setup)
- Go to Dean Dashboard → **Settings** button
- Click **Offer Letters** card
- Set sender email, signatory name, expiry days
- Click **Save configuration**

**Step 3: Access Applications**
- From Dean Dashboard, click **"Internship Applications"**
- Select a webform (program)
- Click **Applications** tab
- See all submissions for that program

**Step 4: Approve Application**
- Click **"📝 Review"** on any application
- Select **"Approved"** status
- Submit the review
- **"📄 Offer Manager"** button appears

**Step 5: Generate & Send First Offer**
- Click **"Offer Letters"** tab (or **"📄 Offer Manager"** button)
- Click **"Manage"** for the approved applicant
- Click **"Generate Offer Letter"**
- Click **"Send Offer Letter"**
- Student receives email with acceptance link!

**📌 Bookmark These URLs:**
- Dashboard: `http://[site]/dean/internship-dashboard`
- Applications: `http://[site]/dean/webform/{webform_id}/applications`
- Offer Letters: `http://[site]/dean/webform/{webform_id}/offer_letters`
- Certificates: `http://[site]/dean/webform/{webform_id}/certificates`
- Settings: `http://[site]/dean/offer-settings`

---

### 👥 For Students (Quick Actions)

**You've Received an Offer Email:**
1. Open email from "IIST Dean's Office"
2. Download PDF attachment (your offer letter)
3. Click the acceptance link in the email
4. Review offer details on the webpage
5. Click **"Accept Offer"** or **"Decline Offer"**
6. Done! You'll receive a confirmation email

**Can't Find Email?**
- Check spam/junk folder
- Search for "IIST" or "internship"
- Contact: dean@iist.ac.in

---

## Introduction

The IIST Internship Offer Letter System automates the generation, distribution, and tracking of internship offer letters and completion certificates. This system provides:

- **Automated PDF generation** with IIST branding
- **Secure token-based acceptance** for students
- **Email notifications** to all parties
- **Tracking and management** of offer status
- **Resend functionality** with configurable limits
- **Automated reminders** for expiring offers
- **Organized by webform** - Separate sections for Applications, Offer Letters, and Certificates

### System Organization

The system is organized by webform with three main tabs for each program:

1. **Applications Tab** (`/dean/webform/{webform_id}/applications`)
   - View all applications for a specific program
   - Review and approve/reject applications
   - Filter by faculty review status
   - Filter by admin review status
   - Access offer manager for approved applications

2. **Offer Letters Tab** (`/dean/webform/{webform_id}/offer_letters`)
   - Overview of all offer letters for approved applications
   - See status: Not Generated, Generated, Sent, Accepted, Rejected, Expired
   - Quick access to manage each offer letter
   - Send, resend, and track offers

3. **Certificates Tab** (`/dean/webform/{webform_id}/certificates`)
   - Overview of all certificates for interns who accepted offers
   - Generate completion certificates
   - Download certificates in PDF format

**Navigation Flow:**
```
Dean Dashboard
  ↓
All Webforms (Select Program)
  ├─→ Applications (Review & Approve)
  ├─→ Offer Letters (Generate & Send)
  └─→ Certificates (Generate After Completion)
```

---

## For Dean/System Administrators

### 1. Accessing the System

#### 1.1 From Admin Dashboard (Primary Method)

After logging in with your dean/system administrator credentials:

**Step 1: Login to the System**
- Go to `http://[your-site-url]/user/login`
- Enter your dean_sa credentials
- You'll be redirected to your admin dashboard

**Step 2: Navigate to Internship Management**
- In the admin toolbar (top black bar), click **"Admin"** or **"Manage"**
- Look for **"Internship Management"** section in the dropdown
- You should see the following options:
  - **Applications** - View all internship applications
  - **Offer Letter Settings** - Configure system settings
  - **Reports** - View statistics and reports

**Step 3: Access Specific Features**

From your dashboard, you can:

1. **View All Applications**:
   - Click **Admin** → **Internship Management** → **Applications**
   - Or navigate to **Content** → **Webforms** → **Internship Application Form** → **Results**
   - This shows all submitted applications with offer status

2. **Configure Settings**:
   - Click **Dean Dashboard** → **Settings** → **Offer Letters** card
   - Or use direct URL: `/dean/offer-settings`

3. **Manage Individual Offers**:
   - From the applications list, click on any submission
   - Look for the **"Offer Manager"** button at the top or bottom
   - Or click **"Operations"** dropdown → **"Manage Offer"**

4. **Generate & Send Offers**:
   - Click **"Offer Manager"** on any submission
   - Use the **"Generate Offer Letter"** button
   - Then **"Send Offer Letter"** to email the student

#### 1.2 Alternative Access Methods

**Method 1: Direct URL Access**
Bookmark these URLs for quick access:
- Dashboard: `http://[site-url]/dean/internship-dashboard`
- Settings: `http://[site-url]/dean/offer-settings`
- All Webforms: `http://[site-url]/dean/webforms`
- Applications (by webform): `http://[site-url]/dean/webform/{webform_id}/applications`
- Offer Letters (by webform): `http://[site-url]/dean/webform/{webform_id}/offer_letters`
- Certificates (by webform): `http://[site-url]/dean/webform/{webform_id}/certificates`
- Individual Offer Manager: `http://[site-url]/dean/webform/{webform_id}/offer_letters/{submission_id}`

**Method 2: Via Webforms Interface**
1. Go to **Structure** → **Webforms**
2. Find **"Internship Application Form"**
3. Click **"Results"** tab
4. Select any submission
5. Click **"Offer Manager"** button

**Method 3: From Your User Profile**
1. Click your username in the top right
2. Select **"My Dashboard"** or **"View Profile"**
3. Look for **"Manage Internships"** or **"Offer Letters"** section
4. Click to access the management interface

#### 1.3 Dashboard Overview

When you access your admin dashboard, you should see:

**Quick Stats Card** (if configured):
- Total Applications: 42
- Offers Sent: 30
- Pending Responses: 15
- Accepted: 12
- Rejected: 3
- Expired: 0

**Quick Actions** (if available):
- 🔴 **View Pending Applications** (applications without offers)
- 🟡 **View Pending Offers** (offers awaiting student response)
- 🟢 **View Accepted Offers** (confirmed internships)
- ⚪ **Configure Settings** (system configuration)

**Recent Activity**:
- List of recently generated offers
- Recent acceptances/rejections
- Offers expiring soon

#### 1.4 Access Requirements
- You must have the `dean_sa` role to access admin features
- Faculty members have limited read-only access
- Students cannot access the admin dashboard
- Bookmark the dashboard for quick daily access

#### 1.5 Typical Daily Workflow with New Structure

**Morning Routine**:
1. Login to Dean Dashboard: `/dean/internship-dashboard`
2. Click **"Internship Applications"** to view all webforms
3. Select a program (e.g., "PhD Visiting Student Application")
4. Review new applications in **Applications** tab

**Processing Applications - Complete Workflow**:

**Step 1: Review Applications**
1. Navigate to: `/dean/webform/{webform_id}/applications`
2. Review student details, faculty recommendations
3. Click **"📝 Review"** button for each application
4. Approve or reject the application
5. After approval, **"📄 Offer Manager"** button appears

**Step 2: Manage Offer Letters**
1. Click **"Offer Letters"** tab at the top
2. Navigate to: `/dean/webform/{webform_id}/offer_letters`
3. See overview of all offers:
   - **Not Generated** - Approved but offer not created yet
   - **Generated** - PDF created but not sent
   - **Sent** - Email sent, awaiting student response
   - **Accepted** ✅ - Student accepted the offer
   - **Rejected** ❌ - Student declined
   - **Expired** ⏰ - Validity period ended
4. Click **"Manage"** for specific student

**Step 3: Generate & Send Offers**
1. From Offer Letters overview or Applications table
2. Click **"Manage"** or **"📄 Offer Manager"**
3. On individual offer page: `/dean/webform/{webform_id}/offer_letters/{submission_id}`
4. Click **"Generate Offer Letter"** (if not generated)
5. Review PDF by clicking **"Preview"** or **"Download"**
6. Click **"Send Offer Letter"** to email student
7. System sends email with acceptance link

**Step 4: Monitor Responses**
1. Return to Offer Letters overview page
2. Status automatically updates when students respond
3. Green badges (✅ Accepted) indicate confirmed interns
4. Red badges (❌ Rejected) indicate declined offers
5. Yellow badges (⏰ Expired) need attention

**Step 5: Generate Certificates (After Completion)**
1. Click **"Certificates"** tab at the top
2. Navigate to: `/dean/webform/{webform_id}/certificates`
3. See list of interns who accepted offers
4. Click **"Manage"** for each intern
5. Click **"Generate Certificate"**
6. Download and send to intern

**Managing Multiple Programs**:
- Each webform (program) has its own Applications/Offers/Certificates sections
- Use **"All Webforms"** page to see overview of all programs
- Bookmark frequently used webform URLs for quick access

**Quick Actions from Applications Table**:
- For **approved applications**, the **"📄 Offer Manager"** button provides direct access
- No need to navigate through multiple pages
- Click once to go directly to offer management page

**Resending Offers (When Needed)**:
1. In Offer Letters overview, click **"Manage"**
2. On offer page, click **"Resend Offer Letter"**
3. Select reason (email issue, student request, etc.)
4. Optionally adjust expiry days
5. Click **"Send New Offer"**
6. Old token is invalidated, new email sent

**End of Day Review**:
1. Check Offer Letters overview for each active program
2. Note acceptance/rejection statistics
3. Follow up on expired offers if needed
4. Generate certificates for recently completed internships

---

### 2. Initial System Setup

**⚠️ Important: Complete this setup before generating your first offer letter**

**Access Settings**:
- From dashboard: **Dean Dashboard** → **Settings** button → **Offer Letters** card
- Or go directly to: `/dean/offer-settings`

#### 2.1 Configure Email Settings

Navigate to the **Email Settings** section:

- **Sender Name**: Official name (e.g., "IIST Dean's Office")
- **Sender Email**: Official email address (e.g., dean@iist.ac.in)
- **Email Subject**: Customize initial offer email subject
  - Default: "Internship Offer Letter from IIST"
  - Example: "Your IIST Internship Offer - Action Required"
- **Resend Email Subject**: Customize resend email subject
  - Default: "Resent: Internship Offer Letter from IIST"
- **CC Recipients**: Add additional email addresses (comma-separated)
  - Example: "sa@iist.ac.in, admin@iist.ac.in"
  - Leave empty if no CC needed

**Click "Save configuration" after making changes**

#### 2.2 Configure Expiry Settings

Navigate to the **Expiry & Timing Settings** section:

- **Default Expiry Days**: Number of days offer remains valid
  - Default: 15 days
  - Recommended: 10-20 days for internships
  - Can be changed per-offer when resending
  
- **Grace Period Hours**: Extra time after expiry before auto-expiring
  - Default: 24 hours
  - Gives students a final chance to respond
  
- **Auto-Expire Offers**: Enable automatic expiration via cron
  - ✅ Recommended: Enable this
  - System will mark expired offers automatically
  
- **Cron Frequency**: How often system checks for expired offers
  - Default: 6 hours (every 6 hours)
  - Options: 1, 3, 6, 12, 24 hours
  - More frequent = faster expiry marking

**Click "Save configuration" after making changes**

#### 2.3 Configure Resend Settings

Navigate to the **Resend Settings** section:

- **Max Resend Limit**: Maximum times an offer can be resent
  - Default: 3 times
  - Prevents abuse and excessive resends
  
- **Resend Cooldown**: Minutes between resend attempts
  - Default: 60 minutes
  - Prevents accidental duplicate sends
  
- **Resend Reason Options**: List of reasons for resending (one per line)
  - Default options:
    ```
    Student email bounced
    Student didn't receive email
    Student requested resend
    Email contained errors
    Changed offer terms
    Other
    ```
  - Add your own reasons as needed
  
- **Invalidate Old Token**: Whether old tokens become invalid on resend
  - ✅ Recommended: Enable this for security
  - Old acceptance links won't work after resend

**Click "Save configuration" after making changes**

#### 2.4 Configure PDF Settings

Navigate to the **PDF Settings** section:

- **Signatory Name**: Name appearing on documents
  - Example: "Dr. S. Unnikrishnan Nair"
  - This appears at the bottom of offer letters
  
- **Signatory Title**: Title appearing on documents
  - Example: "Dean (Student Affairs)"
  - Appears below the signatory name
  
- **Required Documents**: List of documents student must bring (one per line)
  - Default list:
    ```
    Printed and signed offer letter
    Valid photo ID proof
    Student ID card from your institution
    NOC from your institution
    Medical fitness certificate
    Two passport-size photographs
    ```
  - Add or remove documents as needed
  - These appear in the offer letter PDF

**Click "Save configuration" after making changes**

#### 2.5 Verify Settings
After configuring all settings:
1. Scroll to bottom of settings page
2. Click **"Save configuration"**
3. You should see: "The configuration options have been saved."
4. Test with a sample submission before going live

### 2. Understanding the Three-Tab System

The offer letter system is organized into three main sections for each webform (program):

#### 2.1 Applications Tab - Review & Approve

**Access**: `/dean/webform/{webform_id}/applications`

**Purpose**: Central hub for reviewing and approving applications

**What You Can Do**:
- View all submitted applications for this program
- See faculty review status (Recommended, Not Recommended, Pending)
- See admin (Dean/SA) review status (Approved, Rejected, Pending)
- Filter applications by status
- Review individual applications
- Approve or reject applications
- Access offer manager for approved applications

**Key Features**:
- **Faculty Status Badge**: Shows if faculty recommended the applicant
- **Admin Status Badge**: Shows your (Dean/SA) decision
- **Actions Column**: 
  - **"📝 Review"** button for pending applications
  - **"👁️ View"** button for reviewed applications
  - **"📄 Offer Manager"** button (appears after approval)

**Navigation**:
```
Applications Tab
  ├─→ Click "Review" to approve/reject
  ├─→ After approval, click "Offer Manager"
  └─→ Or switch to "Offer Letters" tab to see all offers
```

#### 2.2 Offer Letters Tab - Generate & Send

**Access**: `/dean/webform/{webform_id}/offer_letters`

**Purpose**: Overview and management of all offer letters for approved applications

**What You See**:
- Table with all approved applicants
- Current offer status for each:
  - **Not Generated** 📝 - Approved but offer not created
  - **Generated** 📄 - PDF created but not sent
  - **Sent** 📧 - Email sent to student
  - **Accepted** ✅ - Student accepted the offer
  - **Rejected** ❌ - Student declined the offer
  - **Expired** ⏰ - Offer validity period ended

**What You Can Do**:
- See at-a-glance status of all offers
- Click **"Manage"** to open individual offer page
- Generate offer letters in bulk (if configured)
- Track acceptance/rejection rates
- Identify expired offers that need attention

**Individual Offer Page**: `/dean/webform/{webform_id}/offer_letters/{submission_id}`

On this page, you can:
- **Generate Offer Letter** - Create PDF document
- **Preview** - View PDF in browser before sending
- **Download** - Save PDF to your computer
- **Send Offer Letter** - Email to student with acceptance link
- **Resend Offer Letter** - Send again with new token and expiry
- **View Status** - See if student accepted/rejected
- **Track History** - See resend count, reminder emails sent

**Navigation**:
```
Offer Letters Tab (Overview)
  ├─→ Click "Manage" on specific row
  └─→ Individual Offer Page
        ├─→ Generate → Preview → Send
        ├─→ Monitor status
        └─→ Resend if needed
```

#### 2.3 Certificates Tab - Generate After Completion

**Access**: `/dean/webform/{webform_id}/certificates`

**Purpose**: Generate completion certificates for interns who accepted offers

**What You See**:
- List of all interns who **accepted** the offer
- Certificate generation status:
  - **Not Generated** 📝 - Certificate not created yet
  - **Generated** ✅ - Certificate ready for download

**What You Can Do**:
- Generate completion certificates after internship ends
- Download certificates in PDF format (landscape)
- Certificates include:
  - Intern name and details
  - Internship duration
  - Completion date
  - IIST official signatures
  - Unique document number

**When to Use**:
- After intern completes their internship program
- When intern requests completion certificate
- For record-keeping and documentation

**Navigation**:
```
Certificates Tab (Overview)
  ├─→ Lists only accepted interns
  ├─→ Click "Manage" on specific intern
  └─→ Generate Certificate → Download
```

### 3. Complete Workflow Example

**Scenario**: Processing a PhD Visiting Student Application

**Step 1: Applications Tab** (`/dean/webform/application_for_phd_visiting/applications`)
1. See new application from "John Doe"
2. Faculty Status: ✅ Recommended
3. Admin Status: ⏳ Pending
4. Click **"📝 Review"** button
5. Review student details and faculty recommendation
6. Select **"Approved"** from dropdown
7. Add comments if needed
8. Submit review

**Step 2: Still on Applications Tab**
1. Page refreshes, Admin Status now shows: ✅ Approved
2. New button appears: **"📄 Offer Manager"**
3. Can either:
   - Click **"📄 Offer Manager"** directly, OR
   - Click **"Offer Letters"** tab to see overview

**Step 3: Offer Letters Tab** (`/dean/webform/application_for_phd_visiting/offer_letters`)
1. See "John Doe" in the list
2. Status shows: **Not Generated** 📝
3. Click **"Manage"** button

**Step 4: Individual Offer Page** (`/dean/webform/application_for_phd_visiting/offer_letters/123`)
1. Click **"Generate Offer Letter"**
2. Success message: "Offer letter generated successfully"
3. Status changes to: **Generated** 📄
4. Click **"Preview"** to review PDF (optional)
5. Click **"Send Offer Letter"**
6. Success message: "Offer sent to john.doe@example.com"
7. Status changes to: **Sent** 📧

**Step 5: Monitoring (Back to Offer Letters Tab)**
1. Return to overview: `/dean/webform/application_for_phd_visiting/offer_letters`
2. See "John Doe" status: **Sent** 📧
3. Wait for student to respond
4. Status automatically updates when student accepts/rejects

**Step 6: After Student Accepts**
1. Status changes to: **Accepted** ✅
2. Student is now ready to join the program

**Step 7: After Internship Completion (Certificates Tab)**
1. Switch to **"Certificates"** tab: `/dean/webform/application_for_phd_visiting/certificates`
2. See "John Doe" in the list
3. Click **"Manage"**
4. Click **"Generate Certificate"**
5. Click **"Download"** to save PDF
6. Send certificate to intern manually or via email

### 4. Managing Offers

#### 4.1 Viewing All Submissions

**From Dean Dashboard**:
1. Log in with dean_sa credentials
2. Click **"Internship Applications"** button
3. Select webform (program) from the list
4. Navigate to Applications tab
5. See all submitted applications

**Quick Access URLs**:
- All Webforms: `/dean/webforms`
- Specific Program Applications: `/dean/webform/{webform_id}/applications`
- Specific Program Offers: `/dean/webform/{webform_id}/offer_letters`
- Specific Program Certificates: `/dean/webform/{webform_id}/certificates`

**Filtering Submissions**:
- Use filters to find specific applications
- Filter by faculty review status
- Filter by admin review status
- Sort by date, status, or student name
- Search by student email or institution

**Identifying Offer Status**:
- Look for status indicators next to each submission
- **New**: No offer generated yet
- **Offer Sent**: Pending student response
- **Accepted**: Student accepted the offer
- **Rejected**: Student declined the offer
- **Expired**: Offer validity period ended

#### 2.2 Generating an Offer Letter

**New Organized Workflow**:

**Step 1: Navigate to Applications**
1. Go to Dean Dashboard → Select Webform (e.g., "PhD Visiting Application")
2. Navigate to: `/dean/webform/{webform_id}/applications`
3. Review and approve applications

**Step 2: Access Offer Letters Section**
1. From applications page, click **"Offer Letters"** tab
2. Or navigate to: `/dean/webform/{webform_id}/offer_letters`
3. See overview of all offer letters for this webform

**Step 3: Manage Individual Offer**
1. Click **"Manage"** button for specific applicant
2. Or navigate to: `/dean/webform/{webform_id}/offer_letters/{submission_id}`
3. Click **"Generate Offer Letter"**
4. System creates PDF with:
   - Student information
   - Internship details
   - Terms and conditions
   - Unique document number
   - IIST branding

**Quick Access from Applications**:
- For approved applications, click the **"📄 Offer Manager"** button in the Actions column
- This directly opens the offer management page

#### 2.3 Sending an Offer Letter
1. After generating, click "Send Offer Letter"
2. System will:
   - Generate secure token
   - Send email with PDF attachment
   - Create acceptance link
   - Set expiry date
3. Student receives email with:
   - Offer letter PDF
   - Acceptance link
   - Expiry information

#### 2.4 Checking Offer Status
Navigate to Offer Manager to see:
- **Pending**: Sent, awaiting response
- **Accepted**: Student accepted the offer
- **Rejected**: Student declined the offer
- **Expired**: Offer validity period ended
- **Invalidated**: Token superseded by resend

#### 2.5 Resending an Offer
1. In Offer Manager, click "Resend Offer"
2. Select reason from dropdown
3. Optionally change expiry duration
4. Click "Send New Offer"
5. System will:
   - Generate new token
   - Invalidate old token (if configured)
   - Send new email
   - Reset expiry date

**Resend Limitations**:
- Maximum 3 resends per offer (configurable)
- 60-minute cooldown between resends
- Cannot resend if already accepted/rejected

#### 2.6 Downloading/Previewing Documents
- **Download**: Click "Download PDF" to save file
- **Preview**: Click "Preview" to view in browser
- **Student Access**: Students can download via their acceptance link

### 3. Generating Certificates

#### 3.1 After Internship Completion
1. Navigate to submission in Offer Manager
2. Click "Generate Certificate"
3. System creates completion certificate in landscape format
4. Download and send to student manually (or via email module)

### 4. Monitoring and Reports

#### 4.1 Quick Statistics
View in Offer Manager:
- Total offers sent
- Acceptance rate
- Rejection rate
- Expired offers
- Resend statistics

#### 4.2 Database Queries (for admins)
```sql
-- Acceptance rate
SELECT 
  status,
  COUNT(*) as count,
  ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM avt_internship_offer_tracking), 2) as percentage
FROM avt_internship_offer_tracking
GROUP BY status;

-- Offers expiring in next 7 days
SELECT * FROM avt_internship_offer_tracking
WHERE status = 'pending'
AND expires_at BETWEEN UNIX_TIMESTAMP() AND UNIX_TIMESTAMP() + (7 * 86400);
```

### 5. Automated Tasks

#### 5.1 Reminder Emails
System automatically sends reminders at configured intervals:
- 7 days before expiry
- 5 days before expiry
- 3 days before expiry
- 2 days before expiry
- 1 day before expiry

Configure in `/dean/offer-settings` → Reminder Settings

#### 5.2 Auto-Expiry
If enabled, cron job marks offers as expired after grace period.

### 6. Troubleshooting for Admins

#### Student Says Email Not Received
1. Check email queue: `drush queue:list`
2. Verify SMTP settings
3. Check spam folder
4. Resend offer with updated email address

#### Token Not Working
1. Check expiry date in Offer Manager
2. Verify token hasn't been invalidated by resend
3. Check if offer already responded to
4. Generate new offer if needed

#### PDF Generation Fails
1. Check file permissions on `/files/offer_letters/`
2. Verify dompdf library installed
3. Check error logs: `/admin/reports/dblog`
4. Ensure sufficient disk space

---

## For Faculty Members

### 1. Accessing Offer Management

#### 1.1 Your Dashboard
1. Navigate to `/faculty/internship-dashboard`
2. View your assigned internship applications

#### 1.2 Review Applications
1. Click on a submission to review
2. View student details and preferences
3. Approve or request changes

### 2. Managing Offers (Limited Access)

Faculty members can:
- ✅ View offer status
- ✅ Download offer letters
- ✅ Preview documents
- ✅ Check acceptance status
- ❌ Cannot configure system settings
- ❌ Cannot resend offers (dean only)

### 3. Generating Offers

#### 3.1 For Your Students
1. Navigate to application details
2. Click "Offer Manager"
3. Click "Generate Offer Letter"
4. Request dean to send offer (or send if you have permission)

### 4. Tracking Progress

#### 4.1 View Offer Status
In Offer Manager, see:
- When offer was sent
- Current status (pending, accepted, rejected)
- Days until expiry
- Resend history

---

## For Students

### 1. Receiving Your Offer

#### 1.1 Email Notification
You will receive an email with:
- Subject: "Internship Offer Letter from IIST"
- PDF attachment (your offer letter)
- Secure acceptance link
- Expiry date

#### 1.2 Download Offer Letter
- Click attachment in email
- Or use "Download PDF" link in email
- Save for your records

### 2. Reviewing Your Offer

#### 2.1 Access Acceptance Page
1. Click the acceptance link in your email
2. Page displays:
   - Your personal information
   - Internship details (dates, programme, supervisor)
   - Document number
   - Expiry date
   - Days remaining to respond

#### 2.2 Important Information to Review
- **Start and End Dates**: Ensure they match your availability
- **Programme**: Confirm correct internship programme
- **Institution**: Verify your institution name
- **Required Documents**: Note what you need to bring

### 3. Responding to Your Offer

#### 3.1 Accepting the Offer
1. Click "Accept Offer" button
2. Confirm your acceptance in the modal
3. You'll see confirmation page with next steps
4. You'll receive confirmation email

**After Accepting**:
- Prepare required documents
- Wait for pre-joining instructions
- Contact dean's office if you have questions
- Report on specified start date

#### 3.2 Declining the Offer
1. Click "Decline Offer" button
2. Select reason from dropdown:
   - Found another opportunity
   - Changed my mind
   - Unable to commit to dates
   - Personal reasons
   - Other
3. Confirm your decision
4. You'll see thank you page

**After Declining**:
- Your decision is final
- Token becomes invalid
- Admin is notified
- You may reapply in future

### 4. Important Notes

#### 4.1 Expiry Dates
- Offers typically expire in **15 days**
- You'll receive reminder emails
- After expiry, there's a 24-hour grace period
- Expired offers cannot be accepted

#### 4.2 Reminders
You'll receive reminder emails:
- 7 days before expiry
- 3 days before expiry
- 1 day before expiry

#### 4.3 Troubleshooting

**Can't Find Email?**
- Check spam/junk folder
- Search for "IIST" or "internship"
- Contact: dean@iist.ac.in

**Link Not Working?**
- Check if offer expired
- Ensure you're using latest email (if resent)
- Try copying full URL
- Contact: dean@iist.ac.in

**Need to Change Response?**
- Contact dean's office immediately
- Provide your document number
- Explain situation

**Have Questions?**
- Email: dean@iist.ac.in
- Phone: +91-471-256-8500
- Include your document number in communication

### 5. After Acceptance

#### 5.1 What to Expect
1. **Confirmation Email**: Sent immediately after acceptance
2. **Pre-Joining Instructions**: Sent 1-2 weeks before start date
3. **Document Verification**: Upon arrival
4. **Orientation**: First day at IIST

#### 5.2 Required Documents (Typical)
- Offer letter (printed and signed)
- Photo ID proof
- Student ID card
- NOC from your institution
- Medical certificate (if required)
- Passport-size photos

#### 5.3 On Joining Day
- Report to Student Affairs Office
- Present all documents
- Complete joining formalities
- Receive orientation schedule

---

## Troubleshooting

### Common Issues and Solutions

#### Issue: Email Not Received
**Student Actions**:
1. Check spam/junk folder
2. Check email address is correct
3. Wait 10-15 minutes
4. Contact dean's office

**Admin Actions**:
1. Check email logs
2. Verify email address in submission
3. Resend offer with correct email

#### Issue: PDF Won't Download
**Student Actions**:
1. Try different browser
2. Disable pop-up blocker
3. Right-click link → "Save As"
4. Contact admin if issue persists

**Admin Actions**:
1. Check file exists in `/files/offer_letters/`
2. Verify file permissions
3. Generate new PDF if corrupted

#### Issue: Acceptance Link Expired
**Student Actions**:
1. Check if within grace period
2. Contact dean's office immediately
3. Provide document number

**Admin Actions**:
1. Check expiry date and grace period
2. Resend offer with new token
3. Update expiry if needed

#### Issue: Already Accepted/Rejected by Mistake
**Student Actions**:
1. Contact dean's office IMMEDIATELY
2. Provide document number
3. Explain situation

**Admin Actions**:
1. Check database status
2. If recent, may be able to reverse
3. May need to generate new offer
4. Document the change

---

## FAQs

### General Questions

**Q: How long is an offer valid?**  
A: Typically 15 days, but this is configurable by the dean.

**Q: Can I accept an offer after it expires?**  
A: There's a 24-hour grace period, but after that you must contact the dean's office.

**Q: Can I change my mind after accepting?**  
A: Contact the dean's office immediately. Changes may be possible if done quickly.

**Q: How many times can an offer be resent?**  
A: Maximum 3 times, with a 60-minute cooldown between resends.

**Q: Is the acceptance link secure?**  
A: Yes, it uses a 64-character cryptographically secure token unique to your application.

### For Students

**Q: I received multiple offers. Can I accept more than one?**  
A: This system tracks one offer per application. For multiple applications, you'll receive separate emails.

**Q: Can I download the offer letter after accepting?**  
A: Yes, the download link remains active. You can also request a copy from the dean's office.

**Q: Do I need to print and sign the offer letter?**  
A: Yes, bring a printed and signed copy on your joining day.

**Q: What if my institution name is wrong?**  
A: Contact the dean's office before accepting. They can regenerate the offer with correct information.

### For Admins

**Q: Can I customize the PDF template?**  
A: Basic customization is available in settings. Advanced customization requires code changes.

**Q: How do I bulk generate offers?**  
A: Currently manual. Future versions may include batch processing.

**Q: Can I see who has opened the email?**  
A: This requires additional email tracking tools (not included in current version).

**Q: What happens to old offers?**  
A: They remain in the database for record-keeping. You can manually archive if needed.

---

## Support and Contact

### For Students
- **Email**: dean@iist.ac.in
- **Phone**: +91-471-256-8500
- **Office Hours**: 9:00 AM - 5:00 PM (Mon-Fri)

### For Faculty/Staff
- **IT Support**: helpdesk@iist.ac.in
- **System Administrator**: admin@iist.ac.in
- **Dean's Office**: dean@iist.ac.in

### Emergency Contact
For urgent issues during non-office hours:
- **Emergency Line**: [Provide number]

---

## Appendix

### A. Document Number Format
Format: `IIST/OFFER/YYYY/####`
- Example: `IIST/OFFER/2025/0042`
- YYYY = Year
- #### = Sequential number (resets each year)

### B. Email Template Preview
See actual email templates in system configuration.

### C. System Logs
Admins can view system logs at:
- `/admin/reports/dblog`
- Filter by "avt_internship"

### D. Configuration Backup
Regularly export configuration:
```bash
drush config:export avt_internship.offer_letter_settings
```

---

**Document Version**: 1.0  
**Last Updated**: November 24, 2025  
**For IIST Internship Management System**
