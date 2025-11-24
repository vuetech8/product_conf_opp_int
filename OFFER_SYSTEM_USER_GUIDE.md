# Offer Letter System - User Guide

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
- Click **Admin** → **Internship Management** → **Offer Letter Settings**
- Set sender email, signatory name, expiry days
- Click **Save configuration**

**Step 3: Access Applications**
- Click **Admin** → **Internship Management** → **Applications**
- See all internship submissions

**Step 4: Generate & Send First Offer**
- Click on any submission
- Click **"Offer Manager"** button
- Click **"Generate Offer Letter"**
- Click **"Send Offer Letter"**
- Student receives email with acceptance link!

**📌 Bookmark These URLs:**
- Dashboard: `http://[site]/dean/internship-dashboard`
- Applications: `http://[site]/dean/webform/internship_application_form/applications`
- Settings: `http://[site]/admin/internship/offer-settings`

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
   - Click **Admin** → **Internship Management** → **Offer Letter Settings**
   - Or use direct URL: `/admin/internship/offer-settings`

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
- Settings: `http://[site-url]/admin/internship/offer-settings`
- Applications: `http://[site-url]/dean/webform/internship_application_form/applications`
- Offer Manager: `http://[site-url]/admin/internship/offer-manager/{submission_id}`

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

#### 1.5 Typical Daily Workflow from Dashboard

**Morning Routine**:
1. Login to admin dashboard
2. Check **"Recent Activity"** widget for overnight acceptances/rejections
3. Review **"Offers Expiring Soon"** (if any)
4. Check **"Pending Applications"** for new submissions

**Processing Applications**:
1. Click **"View Pending Applications"** from dashboard
2. Review student details and preferences
3. Click **"Offer Manager"** on approved applications
4. Generate and send offer letters
5. Return to dashboard to process next application

**Monitoring Offers**:
1. Click **"View Pending Offers"** from dashboard
2. Check days remaining for each offer
3. Resend offers if needed (email issues, student requests)
4. Note: System sends automatic reminders, no manual action needed

**End of Day Review**:
1. Check acceptance/rejection statistics
2. Follow up on any expired offers
3. Generate certificates for completed internships

---

### 2. Initial System Setup

**⚠️ Important: Complete this setup before generating your first offer letter**

**Access Settings**:
- From dashboard: **Admin** → **Internship Management** → **Offer Letter Settings**
- Or go directly to: `/admin/internship/offer-settings`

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

### 2. Managing Offers

#### 2.1 Viewing All Submissions

**From Admin Dashboard**:
1. Log in with dean_sa credentials
2. Navigate to **Admin** → **Internship Management** → **Applications**
3. Or go directly to `/dean/webform/internship_application_form/applications`
4. You'll see a list of all internship applications

**Filtering Submissions**:
- Use filters to find specific applications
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

**From Submission View**:
1. Click on a specific submission
2. Click "Offer Manager" or navigate to `/admin/internship/offer-manager/{submission_id}`
3. Click "Generate Offer Letter"
4. System creates PDF with:
   - Student information
   - Internship details
   - Terms and conditions
   - Unique document number
   - IIST branding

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

Configure in `/admin/internship/offer-settings` → Reminder Settings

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
