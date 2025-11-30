# 📋 IIST Reference Verification System - Complete User Guide
*Complete setup and usage instructions for managing IIST job application reference verification system.*

---

## 📚 Table of Contents

### 🎯 1. System Overview
Understanding the IIST Reference Verification System

### 🔧 2. Installation & Initial Setup
Complete system installation and basic configuration

### 👥 3. User Roles & Permissions
Setting up user access and security

### ⚙️ 4. Reference Verification Configuration
Complete reference system setup and customization

### 📝 5. Webform Setup & Integration
Webform configuration and handler setup

### 📧 6. Email System Configuration
Email templates, SMTP setup, and delivery management

### 🎨 7. Interface Customization
Branding, themes, and user experience setup

### 📊 8. Administrative Dashboard Setup
Dashboard configuration and management tools

### 🔄 9. Workflow Management
Process automation and queue management

### 🛠️ 10. Maintenance & Monitoring
System health, backups, and regular maintenance

### 🔍 11. Troubleshooting & FAQ
Common issues and solutions

---

## 🎯 1. System Overview

The IIST Reference Verification System automates the reference checking process for IIST job applications. The system handles three distinct workflows tailored for IIST's hiring needs:

### 🏢 **IIST Faculty Positions**
- **Process**: IIST posts faculty openings via webforms
- **References**: Academic and professional references required
- **Verification**: Automated email-based reference verification
- **Duration**: Extended verification periods for thorough evaluation

### 💼 **IIST Staff Positions** 
- **Process**: IIST posts staff openings for various departments
- **References**: Professional references from previous employers
- **Verification**: Streamlined verification for quick processing
- **Duration**: Standard verification timelines

### 🎓 **IIST Research Positions**
- **Process**: IIST posts research associate and scientist positions
- **References**: Academic supervisors and research collaborators
- **Verification**: Research-focused reference verification
- **Duration**: Extended periods for comprehensive evaluation

### Key System Benefits
- ✅ **100% IIST-Controlled**: Only IIST posts job openings
- ✅ **Automated Processing**: Reduces manual work by 95%
- ✅ **Secure Verification**: Cryptographically secure reference links
- ✅ **Professional Branding**: IIST-branded templates and interface
- ✅ **Real-time Tracking**: Complete visibility into verification progress
- ✅ **Scalable Architecture**: Handles high volumes during hiring periods

---

## � How to Access This User Guide Through Admin Panel

### Browser-Based Guide Access

**Method 1: Through Opportunity Management (Recommended)**
```
1. Login to Drupal Admin Panel
   URL: https://your-iist-site.com/admin

2. Navigate to Content Menu
   Click: Content → Opportunity Management

3. Access User Guide
   Click: "User Guide & Documentation"
   Direct URL: /admin/content/opportunity/guide
```

**Method 2: Through AVT Settings Panel**
```  
1. Login to Admin Panel
   URL: https://your-iist-site.com/admin

2. Go to Configuration
   Click: Configuration → AVT Settings

3. View Documentation
   Click: "User Guide & Documentation" 
   Direct URL: /admin/config/avt-custom-webform/guide
```

**Method 3: Direct URL Access**
```
Development Site: https://opportunityweb11.lndo.site/admin/content/opportunity/guide
Production Site: https://your-iist-site.com/admin/content/opportunity/guide
Staging Site: https://staging.your-iist-site.com/admin/content/opportunity/guide
```

### Admin Panel Guide Interface

When you access the guide through the admin panel, you'll see:

```
┌─────────────────────────────────────────────────────────────┐
│ 📋 IIST Reference Verification System - Complete User Guide │
├─────────────────────────────────────────────────────────────┤
│ Navigation Menu:                                             │
│ ├── 🎯 1. System Overview                                   │
│ ├── �🔧 2. Installation & Initial Setup                     │
│ ├── 👥 3. User Roles & Permissions                         │
│ ├── ⚙️ 4. Reference Verification Configuration             │
│ ├── 📝 5. Webform Setup & Integration                      │
│ ├── 📧 6. Email System Configuration                       │
│ ├── 🎨 7. Interface Customization                          │
│ ├── 📊 8. Administrative Dashboard Setup                   │
│ ├── 🔄 9. Workflow Management                              │
│ ├── 🛠️ 10. Maintenance & Monitoring                        │
│ └── 🔍 11. Troubleshooting & FAQ                           │
├─────────────────────────────────────────────────────────────┤
│ Quick Links Panel:                                          │
│ • [Go to Dashboard]     • [View Applications]              │
│ • [Manage References]   • [System Settings]                │
│ • [Email Templates]     • [Queue Status]                   │
└─────────────────────────────────────────────────────────────┘
```

### Integrated Admin Experience

**Context-Aware Help:**
- **Real-time guidance** based on current admin section
- **Quick action buttons** to implement guide steps
- **Configuration shortcuts** directly to relevant settings
- **Status indicators** showing setup completion

**Interactive Elements:**
```
Each guide section includes:
├── Step-by-step instructions
├── Configuration examples
├── Direct links to admin panels
├── Copy-paste code snippets
├── Troubleshooting tips
└── Related settings shortcuts
```

**Admin Toolbar Integration:**
The user guide is accessible from multiple points in the admin interface:
- **Help icon** in the admin toolbar
- **Documentation link** in AVT Settings
- **Guide button** in Opportunity Management
- **Context help** in configuration panels

### Admin Panel Navigation Structure

**Visual Interface Layout:**
```
┌─ Drupal Admin Interface ──────────────────────────────────────┐
│ Home | Content | Structure | Appearance | Extend | Config... │
├───────────────────────────────────────────────────────────────┤
│                                                               │
│  ┌─ Content Menu ──────────────────────────────┐              │
│  │                                             │              │
│  │  📋 Overview                                │              │
│  │  🏢 Opportunity Management              ←─┐ │              │
│  │    ├── 📊 Overview                       │ │              │
│  │    ├── 📖 User Guide                     │ │              │
│  │    ├── ⚙️  Content Type Generator        │ │              │
│  │    ├── 📝 Webform Generator              │ │              │
│  │    └── 🔧 Settings                       │ │              │
│  │                                           │ │              │
│  │  🧱 Blocks                               │ │              │
│  │  💬 Comments                             │ │              │
│  │  📁 Files                                │ │              │
│  │  🎬 Media                                │ │              │
│  └─────────────────────────────────────────┘ │              │
│                                               │              │
│  Main Content Area:                          │              │
│  ┌─ User Guide Display ────────────────────┐ │              │
│  │                                         │ │              │
│  │ 📋 IIST Reference Verification System   │ │              │
│  │    - User Guide                         │ │              │
│  │                                         │ │              │
│  │ Complete setup and usage instructions   │ │              │
│  │ for managing IIST job application       │ │              │
│  │ reference verification system.          │ │              │
│  │                                         │ │              │
│  │ [Table of Contents]                     │ │              │
│  │ 🎯 1. System Overview                  │ │              │
│  │ 🔧 2. Installation & Initial Setup     │ │              │
│  │ 👥 3. User Roles & Permissions         │ │              │
│  │ ...                                     │ │              │
│  └─────────────────────────────────────────┘ │              │
└───────────────────────────────────────────────┴──────────────┘
```

**Step-by-Step Browser Access:**

**Step 1: Login to Admin Panel**
```
🌐 Browser URL: https://opportunityweb11.lndo.site/admin
👤 Login with IIST credentials
🏠 You'll see the Drupal admin dashboard
```

**Step 2: Navigate to Content**
```
📋 Click "Content" in the top admin toolbar
📂 A dropdown menu appears with content options
🔍 Look for "Opportunity Management" section
```

**Step 3: Access User Guide**
```
📖 Click "User Guide" under Opportunity Management
🚀 The complete user manual loads in the browser
📱 Interface is responsive for mobile/tablet access
```

**Alternative Navigation Paths:**

**Through Configuration Panel:**
```
Admin Toolbar → Configuration → AVT Settings → Documentation
Direct URL: /admin/config/avt-custom-webform/settings
```

**Through Help System:**  
```
Admin Toolbar → Help → AVT Custom Webform → User Guide
Context-sensitive help available on each admin page
```

**Quick Access Bookmarks:**
```
Bookmark these URLs for quick access:
├── Dashboard: /admin/avt-reference/dashboard
├── Applications: /admin/avt-reference/applications  
├── User Guide: /admin/content/opportunity/guide
├── Settings: /admin/config/avt-custom-webform/settings
└── Queue: /admin/avt-reference/queue
```

### Browser Interface Features

**Responsive Design:**
- **Desktop**: Full navigation sidebar with expanded menus
- **Tablet**: Collapsible sidebar with touch navigation  
- **Mobile**: Hamburger menu with optimized layout

**Interactive Elements:**
- **Clickable table of contents** for quick navigation
- **Expandable sections** to focus on specific topics
- **Copy buttons** for code snippets and configurations
- **Direct links** to admin configuration panels
- **Search functionality** to find specific information

**Integration with Admin Functions:**
- **Live system status** indicators in the guide
- **Current configuration** values shown in examples
- **Quick action buttons** to apply guide instructions
- **Real-time help** based on current admin context

---

Follow these steps to install and configure the IIST Reference Verification System:

### Step 1: System Requirements Check
Before installation, verify your system meets these requirements:

**Server Requirements:**
- Drupal 11.x with PHP 8.1+
- MySQL 8.0+ or MariaDB 10.3+
- Reliable SMTP server for email delivery
- Minimum 2GB RAM for production use

**Drupal Dependencies:**
- Webform module (9.x)
- Token module (1.x)
- Mailsystem module (4.x)

### Step 2: Module Installation
```bash
# Navigate to your Drupal root
cd /path/to/drupal

# Download and enable the module
drush en avt_custom_webform -y

# Clear cache
drush cr
```

### Step 3: Database Setup
The module will automatically create required database tables:
- `avt_reference_tokens`
- `avt_reference_feedback`
- `avt_reference_queue`
- `avt_webform_reference_config`

### Step 4: Initial Configuration
Navigate to: **Configuration → AVT Settings → Reference Verification**
`/admin/config/avt-custom-webform/settings`

**Basic Settings:**
```
System Name: IIST Reference Verification System
Admin Email: hr@iist.ac.in
Token Expiry: 14 days (recommended)
Site URL: https://your-iist-site.com
```

### Step 5: Verification Test
After installation, test the system:
1. Create a test webform with reference fields
2. Submit a test application
3. Verify email delivery works
4. Complete a test reference verification

---

## 👥 3. User Roles & Permissions

Configure user access and security for the IIST Reference Verification System:

### Step 1: Create User Roles
Navigate to: **People → Roles**
`/admin/people/roles`

**Create these roles:**
1. **IIST HR Staff** - Daily operations and management
2. **IIST HR Manager** - Full administrative access
3. **IIST IT Administrator** - Technical configuration access

### Step 2: Configure Permissions
Navigate to: **People → Permissions**
`/admin/people/permissions`

**IIST HR Staff Permissions:**
```
✅ Access AVT reference verification admin
✅ View reference verification dashboard
✅ Manage reference tokens
✅ Export reference data
✅ Send verification emails
✅ View webform submissions
```

**IIST HR Manager Permissions:**
```
✅ All IIST HR Staff permissions
✅ Configure reference verification settings
✅ Manage email templates
✅ Access system reports
✅ Bulk operations on references
```

**IIST IT Administrator Permissions:**
```
✅ All previous permissions
✅ Administer AVT reference verification
✅ Configure system settings
✅ Access logs and diagnostics
✅ Manage system integrations
```

### Step 3: Assign Users to Roles
Navigate to: **People**
`/admin/people`

1. **Edit each user account**
2. **Assign appropriate roles**
3. **Verify access by testing login**

---

## ⚙️ 4. Reference Verification Configuration

Complete configuration of the reference verification system:

### Step 1: Core Reference Settings
Navigate to: **Configuration → AVT Settings → Reference Configuration**
`/admin/config/avt-custom-webform/reference-settings`

**Token Configuration:**
```
Token Expiry Period: 14 days
Token Length: 32 characters (secure)
Max Resend Attempts: 3
Token Cleanup Interval: Daily
```

**Verification Requirements:**
```
Minimum References Required: 3
Maximum References Allowed: 5
Allow Partial Verification: Yes (configurable per position type)
Verification Timeout: 30 minutes per session
```

### Step 2: Position-Specific Settings
Configure different settings for different position types:

**Faculty Positions:**
```
Reference Expiry: 21 days (extended for academic references)
Required References: 3 (academic supervisor, colleague, external)
Reminder Schedule: 5, 10, 15 days
Priority Processing: High
```

**Staff Positions:**
```
Reference Expiry: 14 days (standard timeline)
Required References: 2 (supervisor, colleague)
Reminder Schedule: 3, 7, 12 days
Priority Processing: Normal
```

**Research Positions:**
```
Reference Expiry: 21 days (extended for research evaluation)
Required References: 3 (research supervisor, collaborator, external)
Reminder Schedule: 5, 10, 15 days
Priority Processing: High
```

### Step 3: Security Settings
Configure security parameters:

**Access Control:**
```
Rate Limiting: 5 attempts per hour per IP
IP Logging: Enabled
Session Timeout: 30 minutes
Failed Attempt Lockout: 1 hour after 3 failures
```

**Data Protection:**
```
Encrypt Reference Data: Enabled
Audit Trail: Complete activity logging
Data Retention: 2 years (configurable)
GDPR Compliance: Enabled
```

### Step 4: Notification Settings
Configure automated notifications:

**Admin Notifications:**
```
Reference Completed: Immediate email to HR
Daily Summary: 9:00 AM to hr@iist.ac.in
Weekly Report: Monday 9:00 AM to management
System Alerts: Immediate for errors
```

**Candidate Notifications:**
```
Application Received: Immediate confirmation
Reference Progress: Weekly updates
Completion Notice: Immediate notification
```

---

## 📝 5. Webform Setup & Integration

Configure webforms to work with the reference verification system:

### Step 1: Create Reference Webform
Navigate to: **Structure → Webforms**
`/admin/structure/webform`

**Create new webform: "IIST Job Application Form"**

### Step 2: Add Required Fields
Add these essential fields to your webform:

**Candidate Information:**
```
Field Type: Textfield
Machine Name: candidate_full_name
Label: Full Name
Required: Yes
```

```
Field Type: Email
Machine Name: candidate_email
Label: Email Address
Required: Yes
Validation: Email format
```

```
Field Type: Select
Machine Name: position_applied
Label: Position Applied For
Required: Yes
Options: [Load from taxonomy or manual list]
```

**Reference Collection Fields:**
```
Field Type: Composite
Machine Name: references
Label: Professional References
Required: Yes
Minimum Items: 2
Maximum Items: 5
```

**Reference Composite Subfields:**
```
Subfield 1:
  Type: Textfield
  Machine Name: reference_name
  Label: Reference Name
  Required: Yes

Subfield 2:
  Type: Email
  Machine Name: reference_email
  Label: Reference Email
  Required: Yes

Subfield 3:
  Type: Select
  Machine Name: relationship
  Label: Professional Relationship
  Options: Direct Supervisor|Colleague|Academic Advisor|External Collaborator
  Required: Yes

Subfield 4:
  Type: Textarea
  Machine Name: context
  Label: Working Context
  Required: Yes
  Description: Brief description of your working relationship
```

### Step 3: Configure Webform Handlers
Navigate to your webform → **Settings → Handlers**

**Add AVT Reference Verification Handler:**
```
Handler: AVT Reference Verification
Weight: 10 (after other handlers)
Status: Enabled
```

**Handler Configuration:**
```
Reference Field: references
Email Field: candidate_email
Name Field: candidate_full_name
Position Field: position_applied
Auto Send: Enabled
Debug Mode: Disabled (for production)
```

### Step 4: Form Display Settings
Configure form appearance and behavior:

**Form Settings:**
```
Form Title: IIST Job Application - [Position Name]
Form Description: Apply for positions at IIST with automated reference verification
Confirmation Type: Message
Confirmation Message: Your application has been submitted. Reference verification emails will be sent automatically.
```

**Progressive Enhancement:**
```
Enable AJAX: Yes
Show Progress Bar: Yes
Step Titles: Application Info → References → Review → Submit
Save Draft: Enabled (allow candidates to save progress)
```

---

## 📧 6. Email System Configuration

Configure the email system for reliable delivery:

### Step 1: SMTP Configuration
Navigate to: **Configuration → System → Mail System**
`/admin/config/system/mailsystem`

**Recommended SMTP Settings:**
```
SMTP Server: smtp.iist.ac.in (or your provider)
Port: 587 (TLS) or 465 (SSL)
Authentication: Yes
Username: [your-smtp-username]
Password: [your-smtp-password]
Encryption: TLS
From Address: noreply@iist.ac.in
From Name: IIST Reference Verification System
```

### Step 2: Email Template Configuration
Navigate to: **Configuration → AVT Settings → Email Templates**
`/admin/config/avt-custom-webform/email-templates`

**Configure Template Variables:**
```
Available Variables:
{{ iist_logo_url }} - IIST official logo
{{ site_name }} - Indian Institute of Space Science and Technology
{{ candidate_name }} - Job candidate's full name
{{ position_name }} - Position applied for
{{ reference_name }} - Reference provider's name
{{ verification_url }} - Unique verification link
{{ expires_at }} - Token expiration date
{{ contact_email }} - hr@iist.ac.in for support
```

### Step 3: Customize Email Templates

**Reference Verification Request Template:**
```html
<!DOCTYPE html>
<html>
<head>
    <title>IIST Reference Verification Request</title>
    <style>
        .header { background: #1a237e; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; font-family: Arial, sans-serif; }
        .button { 
            background: #4caf50; 
            color: white; 
            padding: 15px 30px; 
            text-decoration: none; 
            border-radius: 5px;
            display: inline-block;
            margin: 20px 0;
        }
        .footer { background: #f5f5f5; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ iist_logo_url }}" alt="IIST Logo" height="60">
        <h2>Reference Verification Required</h2>
    </div>
    
    <div class="content">
        <p>Dear {{ reference_name }},</p>
        
        <p><strong>{{ candidate_name }}</strong> has applied for the position of <strong>{{ position_name }}</strong> at the Indian Institute of Space Science and Technology (IIST) and has listed you as a professional reference.</p>
        
        <p>We would be grateful if you could provide a reference verification for this candidate. This will help us in our selection process.</p>
        
        <p><strong>Please complete the reference verification by clicking the secure link below:</strong></p>
        
        <p style="text-align: center;">
            <a href="{{ verification_url }}" class="button">Complete Reference Verification</a>
        </p>
        
        <p><strong>Important Information:</strong></p>
        <ul>
            <li>This link is secure and unique to you</li>
            <li>The verification expires on <strong>{{ expires_at }}</strong></li>
            <li>The form takes approximately 5-10 minutes to complete</li>
            <li>Your responses will remain confidential</li>
        </ul>
        
        <p>If you have any questions, please contact our HR department at <a href="mailto:{{ contact_email }}">{{ contact_email }}</a>.</p>
        
        <p>Thank you for your time and assistance.</p>
        
        <p>Best regards,<br>
        Human Resources Department<br>
        Indian Institute of Space Science and Technology (IIST)</p>
    </div>
    
    <div class="footer">
        <p>This is an automated message from IIST Reference Verification System. Please do not reply to this email.</p>
        <p>If you received this email in error, please contact {{ contact_email }}</p>
    </div>
</body>
</html>
```

**Reference Completion Confirmation Template:**
```html
<!DOCTYPE html>
<html>
<head>
    <title>Reference Verification Complete - Thank You</title>
    <style>
        .header { background: #4caf50; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; font-family: Arial, sans-serif; }
        .footer { background: #f5f5f5; padding: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ iist_logo_url }}" alt="IIST Logo" height="60">
        <h2>Reference Verification Complete</h2>
    </div>
    
    <div class="content">
        <p>Dear {{ reference_name }},</p>
        
        <p>Thank you for completing the reference verification for <strong>{{ candidate_name }}</strong> who applied for the position of <strong>{{ position_name }}</strong> at IIST.</p>
        
        <p>Your reference has been successfully submitted and will be reviewed as part of our selection process.</p>
        
        <p><strong>Reference Details:</strong></p>
        <ul>
            <li>Candidate: {{ candidate_name }}</li>
            <li>Position: {{ position_name }}</li>
            <li>Submitted: {{ current_date }}</li>
            <li>Reference ID: {{ reference_id }}</li>
        </ul>
        
        <p>If you need to make any corrections or have additional information to provide, please contact our HR department at <a href="mailto:{{ contact_email }}">{{ contact_email }}</a> with the Reference ID above.</p>
        
        <p>Thank you again for your valuable time and input.</p>
        
        <p>Best regards,<br>
        Human Resources Department<br>
        Indian Institute of Space Science and Technology (IIST)</p>
    </div>
    
    <div class="footer">
        <p>This is an automated confirmation from IIST Reference Verification System.</p>
    </div>
</body>
</html>
```

### Step 4: Email Queue Configuration
Navigate to: **Configuration → AVT Settings → Queue Settings**
`/admin/config/avt-custom-webform/queue-settings`

**Queue Processing:**
```
Batch Size: 10 emails per minute
Max Retries: 3 attempts
Retry Delay: Progressive (1min, 5min, 15min)
Failed Email Handling: Move to dead letter queue
Queue Processing: Every minute via cron
```

**Monitoring:**
```
Enable Queue Monitoring: Yes
Alert Threshold: 100 pending emails
Alert Email: hr@iist.ac.in
Daily Queue Report: Enabled
```

---

## 🎨 7. Interface Customization

Customize the user interface for IIST branding:

### Step 1: Theme Configuration
Navigate to: **Appearance → Settings**
`/admin/appearance/settings`

**IIST Branding Settings:**
```
Logo: Upload IIST official logo
Color Scheme: IIST official colors (#1a237e primary, #4caf50 accent)
Typography: Professional sans-serif fonts
Header Style: Institutional header with IIST branding
```

### Step 2: Reference Verification Form Styling
Navigate to: **Configuration → AVT Settings → Interface Settings**
`/admin/config/avt-custom-webform/interface-settings`

**Form Appearance:**
```
Form Header: IIST logo and institutional branding
Progress Indicator: Step-by-step progress bar
Field Styling: Professional form styling
Button Styling: IIST-branded action buttons
Responsive Design: Mobile-friendly layout
```

**Custom CSS for IIST Branding:**
```css
/* IIST Reference Verification Form Styling */
.avt-reference-form {
    max-width: 800px;
    margin: 0 auto;
    font-family: 'Arial', sans-serif;
}

.avt-form-header {
    background: linear-gradient(135deg, #1a237e 0%, #3949ab 100%);
    color: white;
    padding: 30px;
    text-align: center;
    border-radius: 10px 10px 0 0;
}

.avt-form-logo {
    height: 80px;
    margin-bottom: 20px;
}

.avt-form-title {
    font-size: 24px;
    font-weight: bold;
    margin: 0 0 10px 0;
}

.avt-form-subtitle {
    font-size: 16px;
    opacity: 0.9;
    margin: 0;
}

.avt-form-content {
    background: white;
    padding: 40px;
    border: 1px solid #ddd;
    border-radius: 0 0 10px 10px;
}

.avt-form-field {
    margin-bottom: 25px;
}

.avt-form-label {
    display: block;
    font-weight: bold;
    color: #1a237e;
    margin-bottom: 8px;
}

.avt-form-input,
.avt-form-textarea,
.avt-form-select {
    width: 100%;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.avt-form-input:focus,
.avt-form-textarea:focus,
.avt-form-select:focus {
    border-color: #4caf50;
    outline: none;
}

.avt-form-button {
    background: #4caf50;
    color: white;
    padding: 15px 30px;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.3s;
}

.avt-form-button:hover {
    background: #45a049;
}

.avt-form-required {
    color: #d32f2f;
    font-weight: bold;
}

.avt-form-help {
    color: #666;
    font-size: 12px;
    margin-top: 5px;
}

.avt-progress-bar {
    background: #f5f5f5;
    height: 6px;
    border-radius: 3px;
    margin: 20px 0;
    overflow: hidden;
}

.avt-progress-fill {
    background: #4caf50;
    height: 100%;
    transition: width 0.3s ease;
}
```

### Step 3: Dashboard Customization
Configure the administrative dashboard appearance:

**Dashboard Layout:**
```
Header: IIST branding with navigation
Sidebar: Quick action menu
Main Content: Statistics and management tools
Footer: System information and links
```

**Dashboard Widgets:**
```
1. Application Statistics - Current metrics
2. Recent Activity - Latest reference completions
3. Queue Status - Email processing status
4. System Health - Performance indicators
5. Quick Actions - Common administrative tasks
```

---

### 📊 8. Administrative Dashboard Setup

Configure the administrative dashboard for IIST HR staff:

### Step 1: Admin Panel Access Routes
Access the IIST Reference Verification System through these admin panel URLs:

**Main System Access:**
```
Primary Dashboard: /admin/avt-reference/dashboard
Application Management: /admin/avt-reference/applications  
Reference Management: /admin/avt-reference/references
Queue Management: /admin/avt-reference/queue
System Settings: /admin/config/avt-custom-webform/settings
```

**Opportunity Management Integration:**
```
Opportunity Guide: /admin/content/opportunity/guide
Content Management: /admin/content/opportunity
System Configuration: /admin/content/opportunity/admin
User Guide Access: /admin/content/opportunity/guide
```

**Navigation Through Drupal Admin:**
1. **Login to Drupal Admin**: Navigate to `/admin`
2. **Content Menu**: Click on "Content" in the admin toolbar
3. **Opportunity Management**: Select "Opportunity Management" from the dropdown
4. **Guide Section**: Click on "User Guide" to access the complete setup guide

**Direct Browser Access Examples:**
```html
<!-- Main Dashboard -->
https://your-iist-site.com/admin/avt-reference/dashboard

<!-- Application List -->
https://your-iist-site.com/admin/avt-reference/applications

<!-- Opportunity Guide Integration -->
https://opportunityweb11.lndo.site/admin/content/opportunity/guide

<!-- System Configuration -->  
https://your-iist-site.com/admin/config/avt-custom-webform/settings
```

### Step 2: Admin Panel Interface Overview

**Main Navigation Structure:**
```
Drupal Admin Toolbar
├── Content
│   ├── Opportunity Management
│   │   ├── Overview
│   │   ├── User Guide  ← Shows this manual
│   │   ├── Content Type Generator
│   │   ├── Webform Generator
│   │   └── Settings
│   └── Add Content
├── Structure
│   └── Webforms ← Configure reference forms here
├── People
│   └── Permissions ← Set user roles here
├── Configuration
│   ├── System
│   │   └── Mail System ← Email configuration
│   └── AVT Custom Webform
│       ├── Reference Settings
│       ├── Email Templates
│       ├── Queue Settings
│       └── Interface Settings
└── Reports
    └── AVT Reference Reports
```

**Admin Dashboard Interface Elements:**
```
┌─────────────────────────────────────────────────┐
│ IIST Reference Verification System Dashboard   │
├─────────────────────────────────────────────────┤
│ Statistics Panel                                │
│ ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐ │
│ │ Total   │ │Pending  │ │Complete │ │Success  │ │
│ │Apps: 45 │ │Refs: 12 │ │Refs: 89 │ │Rate:94% │ │
│ └─────────┘ └─────────┘ └─────────┘ └─────────┘ │
├─────────────────────────────────────────────────┤
│ Quick Actions                                   │
│ [View Applications] [Manage References]         │
│ [Send Reminders]    [Export Data]              │
├─────────────────────────────────────────────────┤
│ Recent Activity                                 │
│ • Reference completed for John Doe              │
│ • New application: Jane Smith (Faculty)         │
│ • Reminder sent to Prof. Kumar                  │
│ • System backup completed successfully          │
└─────────────────────────────────────────────────┘
```

### Step 3: Browser Admin Panel Navigation Guide

**For IIST HR Staff - Daily Operations:**

**Step 1: Access the System**
```
1. Open browser and navigate to: https://your-iist-site.com
2. Login with your IIST credentials
3. Click "Admin" or navigate to /admin
4. Look for "AVT Settings" in the toolbar
```

**Step 2: View Current Applications**
```
1. From admin toolbar: Content → AVT Reference → Applications
2. OR direct URL: /admin/avt-reference/applications
3. Use filters to find specific applications:
   - Filter by position type
   - Filter by date range  
   - Search by candidate name
   - Filter by reference status
```

**Step 3: Manage Individual Applications**
```
1. Click on any application from the list
2. View candidate details and reference progress
3. Available actions for each reference:
   ┌─────────────────────────────────────────────┐
   │ Reference: Dr. Kumar (kumar@university.edu) │
   │ Status: Sent (3 days ago)                   │
   │ Actions: [Resend] [Extend] [View] [Notes]   │
   └─────────────────────────────────────────────┘
```

**Step 4: Monitor System Health**
```
1. Dashboard: /admin/avt-reference/dashboard
2. Check key metrics:
   - Email delivery success rate
   - Queue processing status  
   - Recent system activity
   - Error notifications
```

**For System Administrators - Configuration Access:**

**Configuration Panel Access:**
```
1. Admin Toolbar → Configuration
2. Look for "AVT Custom Webform" section
3. Configure these key areas:
   
   ┌─ Reference Settings ─────────────────────────┐
   │ • Token expiry periods                       │
   │ • Reminder schedules                         │
   │ • Security settings                          │
   └─────────────────────────────────────────────┘
   
   ┌─ Email Templates ────────────────────────────┐
   │ • Reference request templates                │
   │ • Reminder email templates                   │
   │ • Completion confirmation templates          │
   └─────────────────────────────────────────────┘
   
   ┌─ System Integration ─────────────────────────┐
   │ • Webform handler configuration              │
   │ • Queue processing settings                  │
   │ • Performance optimization                   │
   └─────────────────────────────────────────────┘
```

### Step 4: Mobile-Friendly Admin Access

**Mobile/Tablet Administration:**
```
Responsive Admin Interface:
├── Collapsible admin menu
├── Touch-friendly buttons
├── Swipe navigation for lists
├── Optimized forms for mobile input
└── Quick action shortcuts

Mobile Quick Actions:
• Resend reference emails
• Extend deadlines
• View application status  
• Send manual reminders
• Export urgent reports
```

**Mobile Access URLs:**
```
Dashboard: /admin/avt-reference/dashboard
Applications: /admin/avt-reference/applications
Quick Stats: /admin/avt-reference/stats
Mobile Guide: /admin/content/opportunity/guide
```

### Step 5: Dashboard Configuration
Configure dashboard widgets and layout:

**Statistics Panel Setup:**
```
Widget: Application Overview
Display: 
  - Total Applications (current month)
  - Pending References (requires action)
  - Completed Verifications (success rate)
  - Expired Tokens (needs follow-up)
  - Average Completion Time
  - Success Rate Percentage
```

**Recent Activity Feed:**
```
Widget: Activity Timeline
Display:
  - Last 10 reference completions
  - Recent application submissions  
  - System alerts and notifications
  - Failed email delivery attempts
  - User login activity (admin users)
```

### Step 3: Management Tools Setup

**Application Management:**
Navigate to: `/admin/avt-reference/applications`

**Configure Filters:**
```
Filter Options:
  - Position Type (Faculty, Staff, Research)
  - Application Date Range
  - Reference Status (Complete, Partial, None)
  - Candidate Name Search
  - Reference Email Search
```

**Bulk Actions:**
```
Available Actions:
  - Resend Reference Emails
  - Extend Token Expiry
  - Export Application Data
  - Mark as Priority
  - Send Custom Reminders
```

**Reference Management:**
Navigate to: `/admin/avt-reference/references`

**Reference Tracking:**
```
Display Columns:
  - Reference Name and Email
  - Candidate Name
  - Position Applied For
  - Status (Sent, Opened, Completed, Expired)
  - Sent Date and Expiry Date
  - Actions (Resend, Extend, View)
```

### Step 4: Reporting Configuration
Configure automated reports for HR management:

**Daily Reports:**
```
Report: Daily Reference Status
Schedule: Every day at 9:00 AM
Recipients: hr@iist.ac.in, hr-manager@iist.ac.in
Content:
  - Applications received (previous day)
  - References completed (previous day)  
  - Pending references requiring attention
  - Expired tokens needing action
```

**Weekly Reports:**
```
Report: Weekly Application Summary
Schedule: Monday at 9:00 AM
Recipients: hr-manager@iist.ac.in, director@iist.ac.in
Content:
  - Weekly application statistics
  - Position-wise application breakdown
  - Reference completion trends
  - System performance metrics
```

**Monthly Reports:**
```
Report: Monthly Hiring Analytics
Schedule: First day of month at 10:00 AM
Recipients: hr-manager@iist.ac.in, director@iist.ac.in, admin@iist.ac.in
Content:
  - Monthly hiring statistics
  - Position popularity analysis
  - Reference response time analysis
  - System usage and performance
```

---

## 🔄 9. Workflow Management

Configure automated workflow and process management:

### Step 1: Application Processing Workflow

**Phase 1: Application Submission**
```
Trigger: Webform submission
Automated Actions:
  1. Validate application completeness
  2. Generate reference tokens
  3. Send confirmation email to candidate
  4. Add to processing queue
  5. Log application in dashboard
```

**Phase 2: Reference Email Dispatch**
```
Trigger: Application validation complete
Automated Actions:
  1. Generate unique verification URLs
  2. Queue reference emails for sending
  3. Log token creation and expiry
  4. Update application status
  5. Schedule reminder emails
```

**Phase 3: Reference Verification**
```
Trigger: Reference clicks verification link
Automated Actions:
  1. Validate token and check expiry
  2. Display reference verification form
  3. Log access attempt
  4. Track progress and completion
  5. Send confirmation upon submission
```

### Step 2: Reminder System Configuration
Configure automated reminders for pending references:

**Reminder Schedule Setup:**
```
First Reminder: 3 days after initial email
  - Gentle reminder with original link
  - Emphasize importance and deadline
  - Provide contact information for help

Second Reminder: 7 days after initial email  
  - More urgent tone
  - Highlight remaining time
  - Offer deadline extension if needed

Final Reminder: 12 days after initial email
  - Urgent final notice
  - 2 days before expiration
  - Direct contact information provided
  - Option for phone-based reference
```

**Reminder Email Templates:**
Configure different reminder tones and urgency levels based on reminder sequence.

### Step 3: Queue Management
Configure background processing for reliable operation:

**Queue Processing Configuration:**
```
Processing Frequency: Every minute
Batch Size: 10 emails per batch
Failed Email Retries: 3 attempts maximum
Retry Delays: 1min, 5min, 15min progressive
Dead Letter Queue: Store permanently failed emails
Queue Monitoring: Real-time status dashboard
```

**Queue Health Monitoring:**
```
Alert Conditions:
  - Queue size > 100 pending emails
  - Processing failure rate > 5%
  - Queue processing stopped
  - SMTP connection failures

Alert Actions:
  - Immediate email to hr@iist.ac.in
  - Dashboard warning notification
  - Automatic retry attempts
  - Escalation to IT if needed
```

### Step 4: Escalation Procedures
Configure escalation for unresolved issues:

**Expired Token Escalation:**
```
Day 15 (1 day after expiry):
  - Notify HR staff of expired tokens
  - Provide option to extend deadline
  - Contact candidate about reference delay

Day 18 (4 days after expiry):
  - Escalate to HR manager
  - Consider alternative reference options
  - Direct contact with reference provider

Day 21 (7 days after expiry):
  - Final escalation to hiring committee
  - Decision on proceeding with partial references
  - Document decision in application record
```

---

## 🛠️ 10. Maintenance & Monitoring

Configure system maintenance and health monitoring:

### Step 1: System Health Monitoring
Set up automated system health checks:

**Daily Health Checks:**
Navigate to: `/admin/avt-reference/health`

**Automated Monitoring:**
```
Database Connectivity:
  - Test database connections
  - Check table integrity
  - Verify data consistency
  - Monitor query performance

Email System Health:
  - Test SMTP connectivity
  - Verify email delivery
  - Check queue processing
  - Monitor bounce rates

System Resources:
  - Monitor server memory usage
  - Check disk space availability
  - Verify system performance
  - Log resource utilization
```

**Health Check Alerts:**
```
Critical Alerts (Immediate notification):
  - Database connection failure
  - Email system failure
  - Queue processing stopped
  - Security breach detected

Warning Alerts (Daily summary):
  - High queue volume
  - Slow response times
  - Increased error rates
  - Resource usage spikes
```

### Step 2: Backup Configuration
Configure automated backup procedures:

**Database Backup:**
```bash
# Daily backup script
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/iist-reference-system"
DB_NAME="iist_opportunity"

# Create backup directory if it doesn't exist
mkdir -p $BACKUP_DIR

# Backup specific tables
mysqldump $DB_NAME \
  avt_reference_tokens \
  avt_reference_feedback \
  avt_reference_queue \
  avt_webform_reference_config \
  > $BACKUP_DIR/avt_reference_backup_$DATE.sql

# Compress backup
gzip $BACKUP_DIR/avt_reference_backup_$DATE.sql

# Keep only last 30 days of backups
find $BACKUP_DIR -name "*.sql.gz" -mtime +30 -delete
```

**File Backup:**
```bash
# Weekly file backup
#!/bin/bash
DATE=$(date +%Y%m%d)
BACKUP_DIR="/backups/iist-reference-files"
MODULE_DIR="/var/www/drupal/web/modules/custom/avt_custom_webform"

# Create backup
tar -czf $BACKUP_DIR/avt_module_backup_$DATE.tar.gz $MODULE_DIR

# Keep only last 12 weeks of backups  
find $BACKUP_DIR -name "*.tar.gz" -mtime +84 -delete
```

### Step 3: Performance Optimization
Configure performance monitoring and optimization:

**Database Optimization:**
```sql
-- Weekly optimization tasks
ANALYZE TABLE avt_reference_tokens;
ANALYZE TABLE avt_reference_feedback;
OPTIMIZE TABLE avt_reference_tokens;
OPTIMIZE TABLE avt_reference_feedback;

-- Index optimization for common queries
CREATE INDEX idx_token_status ON avt_reference_tokens(status, created_at);
CREATE INDEX idx_reference_candidate ON avt_reference_feedback(candidate_email, created_at);
CREATE INDEX idx_queue_processing ON avt_reference_queue(status, scheduled_time);
```

**Cache Configuration:**
```
Drupal Cache Settings:
  - Enable all Drupal caching
  - Configure cache lifetime (6 hours)
  - Enable CSS/JS aggregation
  - Enable gzip compression

Custom Cache Settings:
  - Cache reference statistics (15 minutes)
  - Cache dashboard data (5 minutes)
  - Cache email templates (1 hour)
  - Clear cache on configuration changes
```

### Step 4: Regular Maintenance Tasks

**Daily Tasks (Automated):**
```
✅ Process email queue
✅ Clean up expired tokens  
✅ Update application statistics
✅ Generate health report
✅ Backup database incrementally
✅ Monitor system alerts
```

**Weekly Tasks (Manual Review):**
```
✅ Review application completion rates
✅ Analyze reference response times
✅ Check email delivery statistics
✅ Review system performance metrics
✅ Update documentation if needed
✅ Test backup restore procedures
```

**Monthly Tasks (Comprehensive):**
```
✅ Full system performance review
✅ Security audit and updates
✅ User access review
✅ Database optimization
✅ Capacity planning review
✅ Training needs assessment
```

---

## 🔍 11. Troubleshooting & FAQ

Common issues and solutions for the IIST Reference Verification System:

### Frequently Asked Questions

#### System Administration

**Q: How do I add a new position type to the system?**

A: Follow these steps:
1. Navigate to **Structure → Webforms → IIST Job Application Form**
2. Edit the "Position Applied For" field
3. Add new position options to the select list
4. Save the webform
5. Update position-specific settings in **Configuration → AVT Settings → Reference Configuration**

**Q: How do I extend the deadline for a specific reference?**

A: To extend a reference deadline:
1. Go to **IIST Reference Dashboard → Applications**
2. Find the specific application
3. Click on the application to view details
4. Locate the reference needing extension
5. Click "Extend Deadline" and add additional days
6. The system will automatically update the expiry date

**Q: What should I do if email delivery is failing?**

A: Check these items in order:
1. **SMTP Configuration**: Verify settings at **Configuration → System → Mail System**
2. **Queue Status**: Check **IIST Reference Dashboard → Queue Status**
3. **Email Provider**: Contact your SMTP provider for delivery issues
4. **DNS Settings**: Verify SPF, DKIM, and DMARC records are correct
5. **Firewall**: Ensure outbound SMTP ports (587/465) are open

**Q: How do I generate reports for management?**

A: Generate reports using these methods:
1. **Automated Reports**: Configure at **Configuration → AVT Settings → Reports**
2. **Dashboard Export**: Use export functions on the dashboard
3. **Custom Reports**: Navigate to **IIST Reference Dashboard → Reports**
4. **Data Export**: Export specific application data as needed

#### Reference Verification Issues

**Q: A reference says their verification link doesn't work. What do I do?**

A: Troubleshoot the link issue:
1. **Check Token Status**: Verify if token is expired in the dashboard
2. **Resend Email**: Click "Resend Email" for that specific reference  
3. **Clear Browser Cache**: Ask reference to clear browser cache and cookies
4. **Try Different Browser**: Have reference try a different browser
5. **Manual Entry**: If link continues to fail, use manual reference entry

**Q: Can references modify their responses after submission?**

A: No, references cannot modify responses after submission for security reasons. If corrections are needed:
1. Contact the reference directly for clarification
2. Use the admin notes field to document corrections
3. If major corrections needed, reset the token to allow resubmission
4. Document the reason for reset in the application notes

**Q: How do I handle a reference that never responds?**

A: Follow this escalation process:
1. **Day 3**: First automated reminder sent
2. **Day 7**: Second automated reminder sent  
3. **Day 12**: Final automated reminder sent
4. **Day 15**: Manual follow-up by HR staff
5. **Day 18**: Consider alternative references
6. **Day 21**: Make hiring decision with available references

#### Technical Issues

**Q: The dashboard is loading slowly. How do I fix this?**

A: Optimize dashboard performance:
1. **Clear All Caches**: Run `drush cr` to clear Drupal caches
2. **Database Optimization**: Run optimization queries from the maintenance section
3. **Check Database Size**: Archive old applications if database is large
4. **Server Resources**: Monitor server memory and CPU usage
5. **Enable Caching**: Ensure all caching mechanisms are enabled

**Q: How do I backup and restore the reference verification data?**

A: Use these backup procedures:
1. **Database Backup**: Use the automated backup script provided
2. **File Backup**: Backup the module directory and configuration
3. **Test Restore**: Regularly test backup restoration procedures
4. **Documentation**: Keep restoration procedures documented and current

### Common Error Messages

#### "Reference token has expired"
**Cause**: Reference tried to access verification after token expiry
**Solution**: 
1. Extend the token deadline from the dashboard
2. Resend verification email with new expiry
3. Contact candidate about the delay

#### "Email delivery failed"  
**Cause**: SMTP configuration or delivery issues
**Solution**:
1. Check SMTP settings and credentials
2. Verify email address is valid
3. Check email provider delivery status
4. Retry sending from the queue management interface

#### "Database connection error"
**Cause**: Database connectivity issues  
**Solution**:
1. Check database server status
2. Verify database credentials in settings.php
3. Test database connection manually
4. Contact IT administrator if issues persist

#### "Permission denied"
**Cause**: User lacks required permissions
**Solution**:
1. Check user roles and permissions
2. Verify user is assigned to correct role (IIST HR Staff, etc.)
3. Clear user cache: `drush cr`
4. Re-assign permissions if needed

### Emergency Procedures

#### System Outage Response
1. **Immediate Assessment**: Check system health dashboard
2. **Error Log Review**: Check recent error logs for root cause
3. **Service Restoration**: Follow standard Drupal troubleshooting
4. **Communication**: Notify stakeholders of outage and expected resolution
5. **Post-Incident**: Document cause and prevention measures

#### Data Recovery Procedures  
1. **Stop All Processing**: Prevent further data corruption
2. **Assess Damage**: Determine scope of data loss
3. **Restore from Backup**: Use most recent clean backup
4. **Verify Integrity**: Test restored system functionality  
5. **Resume Operations**: Gradually restore full system operation

#### Security Incident Response
1. **Isolate System**: Disconnect affected components if needed
2. **Assess Breach**: Determine what data may be compromised
3. **Notification**: Follow institutional security notification procedures
4. **Recovery**: Restore system security and close vulnerabilities
5. **Documentation**: Document incident and lessons learned

### Getting Additional Help

**IIST IT Support:**
- Email: it-support@iist.ac.in  
- Phone: [IT Department Phone]
- Priority: Mark as "Reference Verification System" for faster response

**HR Department:**
- Email: hr@iist.ac.in
- Phone: [HR Department Phone]  
- For policy and process questions

**Module Development Team:**
- Email: [Developer Contact]
- For technical issues and feature requests
- Include system version and error logs with requests

---

*This completes the comprehensive IIST Reference Verification System User Guide. The guide provides step-by-step instructions for complete system setup, configuration, and management tailored specifically for IIST's job application workflow.*
- **Capabilities**: Submit reference feedback for IIST job candidates

### 3. **IIST HR Staff**
- **Permissions**: `access avt reference verification admin`
- **Access**: Read-only access to dashboard and reports
- **Capabilities**: View application statistics, reference progress, generate reports

### 4. **IIST Administrators**
- **Permissions**: `administer avt reference verification`
- **Access**: Full system access and configuration
- **Capabilities**: All management functions, configuration changes, data management

### Permission Setup
Navigate to **People** › **Permissions** and configure:
```
☑ provide avt reference verification (Anonymous, Authenticated)
☑ access avt reference verification admin (IIST HR Staff, Administrator)
☑ administer avt reference verification (IIST Administrator)
```

---

## Installation and Setup

### Prerequisites
- Drupal 11.x installation
- Webform module installed and configured
- Working email system (SMTP recommended)
- Database with sufficient storage
- Administrative access to Drupal site

### Step 1: Module Installation
1. **Upload Module Files**
   ```bash
   # Copy module to modules directory
   cp -r avt_custom_webform /var/www/html/site/web/modules/custom/
   ```

2. **Enable Module**
   ```bash
   # Using Drush (recommended)
   drush en avt_custom_webform
   
   # Or via admin interface
   # Navigate to Extend → Find "AVT Custom Webform" → Enable
   ```

3. **Verify Installation**
   ```bash
   # Check module status
   drush pm:list | grep avt_custom_webform
   
   # Check database tables created
   drush sqlq "SHOW TABLES LIKE 'avt_%'"
   ```

### Step 2: Initial Configuration
1. **Navigate to Settings**
   - URL: `/admin/avt-reference/settings`
   - Path: **Administration** › **AVT Reference** › **Settings**

2. **Configure Basic Settings**
   ```
   Token Expiry Days: 14 (recommended)
   Admin Email: hr@iist.ac.in
   Reminder Intervals: 3,7,12 (days)
   Enable Admin Notifications: ☑
   Enable Reminder Emails: ☑
   ```

3. **Email Configuration**
   - Verify SMTP settings in **Configuration** › **System** › **Mail**
   - Test email delivery with a test message

### Step 3: Webform Setup
1. **Use Pre-built Webform**
   - Import: "IIST Reference Verification Form"
   - URL: `/admin/structure/webform/manage/iist_reference_verification_form`

2. **Or Configure Existing Job Application Webform**
   - Add "AVT Reference Verification Handler" to your job application webform
   - Configure handler settings for reference fields

---

## System Configuration

### Email Templates Configuration ✨ **NEW: Admin-Configurable Bodies**
Located at `/admin/avt-reference/settings` → **Email Settings** → **Email Body Templates**

**🎯 MAJOR UPDATE:** Email content is now **fully configurable from admin panel** - no more hardcoded templates!

#### 1. **Verification Request Email**
- **Purpose**: Initial email sent to references
- **Trigger**: Webform submission with reference information
- **Admin Control**: ✅ Subject + ✅ **Full Body Content**
- **Available Tokens**: `[applicant_name]`, `[verification_url]`, `[expires_at]`, `[reference_name]`, `[webform_title]`, `[admin_email]`

#### 2. **Reminder Email**
- **Purpose**: Sent for pending verifications  
- **Trigger**: Automated based on reminder intervals
- **Admin Control**: ✅ Subject + ✅ **Full Body Content**
- **Available Tokens**: `[applicant_name]`, `[verification_url]`, `[expires_at]`, `[reference_name]`, `[webform_title]`, `[admin_email]`

#### 3. **Confirmation Email**
- **Purpose**: Sent after reference completes verification
- **Trigger**: Reference form submission
- **Admin Control**: ✅ Subject + ✅ **Full Body Content**
- **Available Tokens**: `[reference_name]`, `[submission_date]`, `[applicant_name]`, `[webform_title]`, `[admin_email]`

#### 4. **Admin Notification Email**
- **Purpose**: Notifies admins of reference completions
- **Trigger**: Reference verification completion
- **Admin Control**: ✅ Subject + ✅ **Full Body Content**
- **Available Tokens**: `[applicant_name]`, `[reference_name]`, `[completion_date]`, `[dashboard_link]`, `[webform_title]`

#### **🔧 Template Features**
- **Token System**: Automatic replacement of placeholders with real data
- **HTML Support**: Toggle between HTML and plain text emails
- **Default Fallbacks**: Professional defaults if templates not configured
- **Real-time Preview**: See exactly what recipients will receive
- **Validation**: Automatic checking of token syntax
- **Variables Available**: `{{ days_remaining }}`, `{{ verification_url }}`, `{{ applicant_name }}`

#### 4. **Admin Notification Email**
- **Purpose**: Notifies admins of reference completions
- **Trigger**: Reference verification completion
- **Variables Available**: `{{ reference_count }}`, `{{ total_references }}`, `{{ applicant_name }}`

### Webform Handler Configuration
In your webform's **Handlers** section:

#### Handler Settings
```
Handler: AVT Reference Verification Handler
Status: Enabled
Weight: 0

Field Mappings:
- Reference Field: reference_composite
- Reference Email Field: reference_email
- Reference Name Field: reference_name
- Applicant Email Field: applicant_email
- Applicant Name Field: applicant_name
- Program Field: program_applying_for

Options:
☑ Auto Send Verification Emails
☑ Send Reminder Emails
☑ Admin Notifications
Verification Expiry: 14 days
Reminder Intervals: 3,7,12
```

### Queue Configuration
Background processing settings at `/admin/avt-reference/settings/queue`:

```
Queue Processing: Enabled
Batch Size: 10 emails per batch
Processing Interval: Every 5 minutes
Retry Attempts: 3
Retry Delay: 1 hour
```

---

## How It Works - IIST Workflow

### Phase 1: Job Application Submission
1. **Candidate accesses IIST job application form** (e.g., Faculty Position, Research Fellowship, Technical Position)
2. **Completes personal and professional information**
3. **Provides reference details** (typically 3 references required):
   - Reference Name
   - Email Address
   - Designation/Title
   - Institution/Organization
   - Relationship Type (Supervisor, Colleague, etc.)
   - Duration Known
   - Context of Professional Relationship

4. **Submits application to IIST**
5. **System processes application**:
   - Validates all required fields
   - Creates application record in database
   - Triggers Reference Verification Handler

### Phase 2: Token Generation and Email Dispatch
1. **System generates unique tokens** for each reference:
   - 32-character alphanumeric tokens
   - Cryptographically secure random generation
   - Associated with submission ID and reference email
   - Set with expiration date (default: 14 days)

2. **Tokens stored in database** (`avt_reference_tokens` table):
   ```sql
   INSERT INTO avt_reference_tokens (
     submission_id, reference_email, reference_field, 
     token, status, created_at, expires_at
   ) VALUES (?, ?, ?, ?, 'pending', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY))
   ```

3. **Emails queued for delivery** (`avt_reference_queue` table):
   - Prevents immediate email flooding
   - Allows for retry mechanisms
   - Enables batch processing

4. **System sends verification emails**:
   - Professional IIST-branded HTML template
   - Unique verification URL: `/avt-reference/verify/{token}`
   - Clear instructions and deadline information
   - Contact information for support

### Phase 3: Reference Verification Process
1. **Reference receives email** with verification link
2. **Clicks verification link**:
   - System validates token (not expired, not used)
   - If valid: Displays verification form
   - If invalid/expired: Shows error page with contact info

3. **Reference completes verification form**:
   - Personal verification (confirms identity)
   - Relationship details
   - Academic/Professional assessment:
     - Overall rating (1-10 scale)
     - Academic performance evaluation
     - Research potential assessment
     - Key strengths description
     - Areas for improvement
     - Detailed comments
   - Recommendation level (Highly Recommended / Recommended / Not Recommended)
   - Contact permission for follow-up

4. **Reference submits verification**:
   - System validates all required fields
   - Stores feedback in `avt_reference_feedback` table
   - Marks token as 'completed' in database
   - Records completion timestamp

### Phase 4: Confirmation and Notifications
1. **System sends confirmation email** to reference:
   - Thanks for participation
   - Summary of submitted information
   - Contact information for questions

2. **System notifies applicant** (if configured):
   - Progress update email
   - Number of completed vs. remaining references
   - Estimated timeline for completion

3. **System notifies administrators**:
   - Reference completion notification
   - Applicant and reference details
   - Link to review feedback in admin dashboard

### Phase 5: Reminder System (Automated)
For pending verifications, system automatically:

1. **Checks daily** for pending tokens approaching expiration
2. **Sends reminder emails** at configured intervals:
   - First reminder: 3 days after initial email
   - Second reminder: 7 days after initial email
   - Final reminder: 12 days after initial email (2 days before expiry)

3. **Escalates to administrators** for expired tokens:
   - Daily report of expired verifications
   - Options to extend deadlines or resend emails

### Phase 6: IIST Administrative Review
1. **IIST HR staff access dashboard** at `/admin/avt-reference/dashboard`
2. **Review application progress**:
   - Overall statistics for job applications
   - Individual application details
   - Reference completion status
   - Reference feedback summaries

3. **Manage applications**:
   - Resend verification emails
   - Extend expiration dates
   - View detailed reference feedback
   - Export data for hiring decisions

4. **Generate reports**:
   - Application completion rates
   - Average reference response times
   - Reference feedback analysis
   - Hiring process metrics

---

## For Job Applicants - Step-by-Step Guide

### Before You Start
- **Gather reference information** for 3 people who know your professional/academic work
- **Confirm email addresses** are current and active
- **Notify references** that they'll receive verification emails from IIST
- **Prepare required documents** (CV, transcripts, certificates, etc.)

### Step 1: Access the IIST Job Application Form
1. **Navigate to the IIST careers page**:
   - URL provided in IIST job postings
   - Example: `/form/iist-job-application-[position-name]`

2. **Review application requirements**:
   - Read job description carefully
   - Note required vs. optional fields
   - Check document upload requirements

### Step 2: Complete Personal and Professional Information
Fill out all sections completely:

**Personal Details:**
- Full Name (as on official documents)
- Email Address (you'll receive updates here)
- Phone Number (with country code)
- Date of Birth
- Nationality
- Address

**Professional/Academic Information:**
- Position Applied For
- Current Position/Designation
- Current Institution/Organization
- Years of Experience
- Highest Qualification
- CGPA/Percentage
- Specialization Area

**Work Experience (if applicable):**
- Previous Employment
- Research Experience
- Publications and Achievements
- Technical Skills

### Step 3: Provide Reference Information
For each reference (3 required), provide:

**Reference Details:**
- **Full Name**: Complete name of reference person
- **Email Address**: Current, active email (verify spelling!)
- **Designation**: Title/Position (Professor, Dr., Director, Officer, etc.)
- **Institution**: Full name of organization/university
- **Phone Number**: Contact number (optional but recommended)

**Relationship Information:**
- **Relationship Type**: 
  - Direct Supervisor/Manager
  - Academic Supervisor/Guide
  - Department Head/Director
  - Colleague/Peer
  - Client/Collaborator
  - Course Instructor/Professor
  - Project Leader
  - Other (specify)

- **Duration Known**: How long you've known this person professionally
  - Less than 1 year
  - 1-2 years
  - 2-5 years
  - More than 5 years

- **Context**: Brief description of your professional relationship
  - Example: "Dr. Smith was my project supervisor during my research work on satellite communications at XYZ Institute from 2022-2024"

### Step 4: Upload Supporting Documents
Required documents (check specific job requirements):
- **Resume/CV** (current version, PDF preferred)
- **Educational Certificates** (degree certificates, transcripts)
- **Experience Certificates** (if applicable)
- **Research Publications** (if applicable)
- **Other Relevant Documents** (certifications, awards, etc.)

**File Requirements:**
- Maximum size: 10MB per file for CV/certificates, 5MB for others
- Formats accepted: PDF, DOC, DOCX
- Multiple files allowed for certificates and publications

### Step 5: Review and Confirm
Before submitting:
1. **Review all information** for accuracy
2. **Double-check email addresses** (especially reference emails!)
3. **Verify reference details** are complete
4. **Confirm all required documents** are uploaded
5. **Read and accept IIST terms and conditions**

Required confirmations:
- ☑ Information accuracy declaration
- ☑ Reference contact consent
- ☑ IIST terms and conditions acceptance
- ☑ Data privacy consent

### Step 6: Submit Application to IIST
1. **Click "Submit Application" button**
2. **Wait for confirmation** (may take a few seconds)
3. **Save confirmation details** displayed on success page
4. **Note your application reference number**

### Step 7: After Submission - What to Expect

**Immediate (within 5 minutes):**
- Confirmation email to your registered address
- Reference verification emails sent to your references by IIST

**Within 24 hours:**
- All reference emails should be delivered
- You may receive notification if any emails bounce

**During verification period (up to 14 days):**
- You'll receive progress updates as references complete verifications
- Automatic reminders will be sent to references

**After completion:**
- Final confirmation when all references are complete
- Your application moves to IIST's hiring review process

### What Your References Will Receive

**Initial Verification Email from IIST:**
- Professional IIST-branded email
- Clear explanation of the reference verification process
- Your job application details (name, position applied for, etc.)
- Unique verification link (secure)
- Deadline information (14 days)
- IIST HR contact information for questions

**Reminder Emails (if needed):**
- Sent at 3, 7, and 12 days after initial email
- Progressively urgent tone approaching deadline
- Same verification link (doesn't change)

### Tracking Your Application Status
You can check the status by:
1. **Email notifications** (automatic updates from IIST)
2. **Contacting IIST HR** with your application reference number
3. **Checking IIST careers page** for application status updates

---

## For References - Step-by-Step Guide

### When You Receive the Verification Email

**What the email contains:**
- Request from IIST for reference verification
- Details about the job candidate and position applied for
- Your unique verification link
- Deadline (typically 14 days from email date)
- IIST HR contact information for questions

### Step 1: Review the Request
1. **Verify you know the job candidate** mentioned in the email
2. **Confirm the professional relationship** described is accurate
3. **Check you're comfortable** providing a reference for IIST position
4. **Note the deadline** for completion

### Step 2: Access the Verification Form
1. **Click the verification link** in the email
   - Link format: `https://site.iist.ac.in/avt-reference/verify/{unique-token}`
   - Each link is unique and secure
   - Link expires after 14 days

2. **If the link doesn't work**:
   - Copy and paste the full URL into your browser
   - Ensure you're using a modern browser
   - Contact IIST if you continue having issues

### Step 3: Complete the Verification Form

The verification form has several sections:

#### Section 1: Reference Verification
- **Confirm your identity** and relationship to applicant
- **Verify contact information** is correct
- **Confirm you agree** to provide the reference

#### Section 2: Relationship Details
- **How do you know the candidate?**
  - Direct supervisor/manager
  - Academic supervisor/guide
  - Department colleague
  - Project collaborator
  - Client/external partner
  - Other professional relationship

- **Duration of professional relationship**
- **Context of interaction** (projects, employment, research, etc.)

#### Section 3: Academic/Professional Assessment
**Overall Rating (1-10 scale):**
- 1-3: Below expectations
- 4-5: Meets expectations
- 6-7: Exceeds expectations
- 8-9: Outstanding
- 10: Exceptional (top 1%)

**Specific Evaluations:**
- **Professional Performance**: Quality of work compared to peers
- **Technical Competence**: Relevant technical skills and knowledge
- **Communication Skills**: Written and verbal communication effectiveness
- **Leadership Qualities**: Initiative and leadership potential
- **Team Collaboration**: Ability to work effectively with others
- **Work Ethic**: Dedication, reliability, and professionalism

#### Section 4: Detailed Feedback
**Key Strengths (required):**
- Describe candidate's main professional strengths
- Provide specific examples from work experience
- Minimum 100 words recommended

**Areas for Improvement (optional):**
- Constructive feedback for professional development
- Areas where candidate could grow

**Overall Comments (required):**
- Detailed professional assessment
- Specific examples of candidate's work/achievements
- Why you recommend (or don't recommend) the candidate for IIST position
- Minimum 200 words recommended

**Recommendation Level:**
- **Highly Recommended**: Top candidate, exceptional qualities for the position
- **Recommended**: Good candidate, suitable for the position
- **Recommended with Reservations**: Adequate but with some concerns
- **Not Recommended**: Not suitable for the position

#### Section 5: Additional Information
- **Contact Permission**: Can IIST contact you for follow-up questions?
- **Preferred Contact Method**: Email, phone, or either
- **Best Time to Contact**: If phone contact is permitted
- **Additional Comments**: Any other relevant information

### Step 4: Review and Submit
1. **Review all sections** for completeness and accuracy
2. **Check spelling and grammar** in text responses
3. **Ensure ratings reflect** your honest assessment
4. **Submit the form** when satisfied

### Step 5: After Submission
**Immediate:**
- Confirmation page with submission details
- Confirmation email sent to your address
- Thank you message with reference number

**Follow-up:**
- Your verification is recorded as complete
- Job candidate and IIST HR are notified
- No further action required unless contacted by IIST

### Important Guidelines for References

#### Writing Effective References
**Be Specific:**
- Provide concrete examples
- Mention specific projects, courses, or achievements
- Include quantitative measures when possible

**Be Honest:**
- Provide truthful assessments
- Address both strengths and areas for improvement
- Use appropriate recommendation level

**Be Professional:**
- Use formal language
- Proofread your responses
- Provide complete information

#### What Makes a Strong Reference for IIST Positions
1. **Detailed Professional Knowledge**: Clear evidence you know the candidate's work well
2. **Specific Examples**: Concrete instances of performance/achievements
3. **Comparative Assessment**: How candidate compares to other professionals
4. **Position Relevance**: Connection to skills needed for IIST role
5. **Professional Tone**: Formal, well-written responses

### Common Questions and Concerns

**Q: What if I don't remember the candidate well?**
A: Be honest about the limitations of your knowledge. Provide what information you can and indicate areas where your knowledge is limited.

**Q: Can I decline to provide a reference?**
A: Yes, if you don't feel you know the candidate well enough or are uncomfortable providing a reference, contact IIST HR to explain.

**Q: What if the deadline has passed?**
A: Contact IIST HR immediately. They may be able to extend the deadline in exceptional circumstances.

**Q: Can I modify my response after submission?**
A: Generally no, but contact IIST HR if you need to correct significant errors.

**Q: Is my reference confidential?**
A: Yes, your reference is confidential and will only be used for IIST's hiring evaluation purposes.

---

## For IIST Administrators - Management Guide

### Dashboard Overview
Access: `/admin/avt-reference/dashboard`

The dashboard provides a comprehensive view of IIST's job application reference verification system:

#### Main Statistics Panel
- **Total Job Applications**: All applications submitted to IIST
- **Completed References**: Successfully submitted verifications
- **Pending References**: Awaiting completion
- **Expired References**: Tokens that have expired
- **Success Rate**: Percentage of completed references
- **Average Response Time**: Days from email to completion

#### Recent Activity Feed
- Latest reference completions
- New job applications requiring verification
- Expired tokens requiring attention
- System alerts and notifications

### Application Management

#### Viewing All Job Applications
Navigate to: `/admin/avt-reference/submissions`

**Table Columns:**
- Application ID
- Candidate Name
- Position Applied For
- Application Date
- Reference Progress (e.g., "2/3 Complete")
- Status (Complete, Pending, Issues)
- Actions (View, Resend, Export)

**Filtering Options:**
- By position applied for
- By application date range
- By completion status
- By reference progress

#### Individual Job Application Details
Click on any application to view detailed information:

**Candidate Information:**
- Personal details
- Professional background
- Position applied for
- Contact information

**Reference Progress:**
- List of all references
- Completion status for each
- Feedback summaries
- Token information (creation, expiry, usage)

**Action Buttons:**
- **Resend Email**: Send new verification email
- **Extend Deadline**: Add more time for completion
- **View Feedback**: Read detailed reference responses
- **Export Data**: Download application and reference data
- **Send Reminder**: Manual reminder email

### Reference Management

#### All References View
Navigate to: `/admin/avt-reference/references`

**Advanced Filtering:**
```
Status: [All | Pending | Completed | Expired]
Position: [All Positions | Specific Position]
Date Range: [From Date] to [To Date]
Reference Email: [Search by email]
Candidate Name: [Search by name]
```

#### Bulk Actions
Select multiple references to perform bulk operations:
- **Resend Verification Emails**
- **Extend Expiration Dates**
- **Export Selected Data**
- **Mark as Priority**
- **Send Custom Reminders**

#### Individual Reference Management
For each reference, administrators can:

**View Details:**
- Reference information
- Relationship to job candidate
- Email delivery status
- Completion progress
- Feedback content (if completed)

**Take Actions:**
- Resend verification email
- Extend deadline
- Contact reference directly
- Mark as priority
- Add internal notes

### Email Management

#### Email Queue Status
Navigate to: `/admin/avt-reference/queue`

**Queue Information:**
- Emails pending delivery
- Failed delivery attempts
- Retry schedules
- Processing statistics

**Queue Actions:**
- Force immediate processing
- Clear failed emails
- Retry specific emails
- View detailed logs

#### Email Templates Management
Navigate to: `/admin/avt-reference/settings/emails`

**Available Templates:**
1. **Verification Request**
2. **Completion Confirmation**
3. **Reminder Email**
4. **Admin Notification**

**For each template:**
- Preview current version
- Edit HTML content
- Test with sample data
- Restore default version
- View usage statistics

### System Configuration

#### General Settings
Navigate to: `/admin/avt-reference/settings`

**Core Configuration:**
```
Token Expiry Days: [14] (recommended range: 7-30)
Admin Email: [hr@iist.ac.in]
Reminder Intervals: [3,7,12] (days after initial email)
Max Resend Attempts: [3]
Queue Batch Size: [10]
```

**Feature Toggles:**
- ☑ Enable Reminder Emails
- ☑ Admin Notifications on Completion
- ☑ Candidate Progress Notifications
- ☑ Queue Processing
- ☑ Email Logging

#### Advanced Configuration
Navigate to: `/admin/avt-reference/settings/advanced`

**Security Settings:**
- Token encryption method
- Access logging
- Rate limiting
- IP restrictions (if needed)

**Performance Settings:**
- Database cleanup intervals
- Cache settings
- Background processing limits
- Memory usage limits

**Integration Settings:**
- Webform handler defaults
- External system integrations
- API endpoints (if enabled)

### Reporting and Analytics

#### Standard Reports
Navigate to: `/admin/avt-reference/reports`

**Available Reports:**
1. **Completion Rate Report**
   - Success rates by position
   - Trends over time
   - Comparison periods

2. **Response Time Analysis**
   - Average completion times
   - Distribution charts
   - Bottleneck identification

3. **Email Delivery Report**
   - Delivery success rates
   - Bounce analysis
   - Provider performance

4. **Reference Quality Assessment**
   - Average ratings by position
   - Feedback length analysis
   - Recommendation distributions

#### Custom Report Builder
Create custom reports with:
- Date range selection
- Position filtering
- Status filtering
- Export formats (CSV, PDF, Excel)
- Scheduled delivery

#### Data Export Options
**Individual Exports:**
- Single application data
- Reference feedback details
- Email communication logs

**Bulk Exports:**
- All applications for period
- Aggregate statistics
- Raw database dumps (admin only)

**Export Formats:**
- CSV (for spreadsheet analysis)
- PDF (for presentations)
- JSON (for system integration)
- XML (for data exchange)

### Troubleshooting Tools

#### System Health Check
Navigate to: `/admin/avt-reference/health`

**Automated Checks:**
- Database connectivity
- Email system status
- Queue processing
- File permissions
- Module dependencies

**Performance Metrics:**
- Response times
- Memory usage
- Database query performance
- Error rates

#### Log Viewer
Navigate to: `/admin/avt-reference/logs`

**Log Types:**
- System events
- Email delivery logs
- Error logs
- User activity logs
- Performance logs

**Log Filtering:**
- By date/time range
- By severity level
- By component
- By user/IP address

### User Management

#### Permission Management
Navigate to: **People** › **Permissions**

**AVT-Specific Permissions:**
```
administer avt reference verification:
  ☑ Administrator Role
  
access avt reference verification admin:
  ☑ Administrator Role
  ☑ IIST HR Staff Role
  
provide avt reference verification:
  ☑ Anonymous Role
  ☑ Authenticated Role
```

#### User Activity Monitoring
Track user actions:
- Login attempts
- Configuration changes
- Data access
- Export activities
- System modifications

### Maintenance Tasks

#### Daily Tasks
1. **Monitor Dashboard** for system health
2. **Review Queue Status** for processing issues
3. **Check Error Logs** for problems
4. **Monitor Completion Rates** for declining performance

#### Weekly Tasks
1. **Review Reports** for trends and issues
2. **Clean Up Expired Tokens** (automated but verify)
3. **Analyze Email Delivery** rates and issues
4. **Update Email Templates** if needed

#### Monthly Tasks
1. **Performance Review** of system metrics
2. **Security Audit** of access logs
3. **Database Optimization** and cleanup
4. **Backup Verification** and testing
5. **User Training** and documentation updates

#### Seasonal Tasks (Before Major Hiring Periods)
1. **System Capacity Planning** for increased load
2. **Email System Testing** with providers
3. **Template Updates** for new positions/requirements
4. **Staff Training** on new features
5. **Disaster Recovery Testing**

### Emergency Procedures

#### System Outage
1. **Check System Health Dashboard**
2. **Review Error Logs** for root cause
3. **Contact IT Support** if needed
4. **Communicate with Stakeholders** about status
5. **Implement Workarounds** if possible

#### Email Delivery Issues
1. **Check Email Queue Status**
2. **Test Email Configuration**
3. **Contact Email Provider** if needed
4. **Manual Email Sending** as backup
4. **Update Candidates** about delays

#### Data Integrity Issues
1. **Stop All Processing** immediately
2. **Backup Current State** before changes
3. **Identify Scope** of the problem
4. **Contact Technical Support**
5. **Implement Recovery Procedures**

---

## Email System and Templates

### Email Delivery Architecture

#### SMTP Configuration
Recommended settings for reliable delivery:
```
SMTP Server: smtp.iist.ac.in (or your provider)
Port: 587 (TLS) or 465 (SSL)
Authentication: Username/Password
Encryption: TLS/SSL required
From Address: noreply@iist.ac.in
Reply-to: hr@iist.ac.in
```

#### Queue Processing
- **Batch Size**: 10 emails per minute (prevents rate limiting)
- **Retry Logic**: 3 attempts with exponential backoff
- **Failure Handling**: Dead letter queue for manual review
- **Monitoring**: Real-time delivery status tracking

### Email Template System

#### Template Structure
All emails use consistent IIST branding:
- **Header**: IIST logo and official colors
- **Content**: Professional, clear messaging
- **Footer**: Contact information and legal disclaimers
- **Responsive**: Mobile-friendly design

#### Template Variables
Common variables available in all templates:
```twig
{{ iist_logo_url }}          - IIST logo image URL
{{ site_name }}              - "Indian Institute of Space Science and Technology"
{{ applicant_name }}         - Full name of applicant
{{ applicant_email }}        - Applicant's email address
{{ reference_name }}         - Reference person's name
{{ reference_email }}        - Reference person's email
{{ program_name }}           - Applied position name
{{ submission_id }}          - Unique submission identifier
{{ verification_url }}       - Unique verification link
{{ expires_at }}            - Token expiration date/time
{{ admin_email }}           - Contact email for support
{{ admin_phone }}           - Contact phone number
```

#### Template Customization
Navigate to: `/admin/avt-reference/settings/emails`

**Customization Options:**
1. **HTML Content**: Full HTML editing with WYSIWYG editor
2. **Subject Lines**: Dynamic subject lines with variables
3. **Styling**: CSS customization for branding
4. **Multi-language**: Support for multiple languages (if configured)

### Detailed Email Types

#### 1. Verification Request Email
**Purpose**: Initial email to references
**Sent When**: Webform submission processed
**Template File**: `avt-verification-request-email.html.twig`

**Content Includes:**
- Professional greeting
- Candidate information summary
- Clear instructions for verification
- Prominent verification button/link
- Deadline information
- Contact details for support
- IIST institutional information

**Sample Subject**: "Reference Verification Required - IIST Job Application for [Candidate Name]"

#### 2. Verification Confirmation Email
**Purpose**: Confirms successful reference completion
**Sent When**: Reference submits verification form
**Template File**: `avt-verification-confirmation-email.html.twig`

**Content Includes:**
- Thank you message
- Confirmation of submission
- Summary of provided information
- Reference ID for records
- Next steps information
- Contact details if corrections needed

**Sample Subject**: "Reference Verification Complete - Thank You"

#### 3. Reminder Email
**Purpose**: Remind references of pending verifications
**Sent When**: Based on reminder intervals (3, 7, 12 days)
**Template File**: `avt-verification-reminder-email.html.twig`

**Content Includes:**
- Friendly reminder tone (escalating urgency)
- Time remaining until expiration
- Quick access to verification link
- Summary of candidate information
- Contact information for assistance
- Option to request deadline extension

**Sample Subjects**:
- 1st Reminder: "Friendly Reminder - Reference Verification for [Candidate Name]"
- 2nd Reminder: "Reference Verification Reminder - [X] Days Remaining"
- Final Reminder: "Urgent: Reference Verification Expires Soon"

#### 4. Admin Notification Email
**Purpose**: Notify administrators of system events
**Sent When**: Reference completed, issues occur, or scheduled reports
**Template File**: `avt-admin-notification-email.html.twig`

**Content Includes:**
- Event summary (completion, expiration, errors)
- Candidate and reference details
- Quick action links to dashboard
- System statistics
- Links to detailed views

**Sample Subjects**:
- "Reference Completed - [Candidate Name] - [Position]"
- "Daily Reference Status Report"
- "System Alert - Reference Verification Issues"

### Email Delivery Monitoring

#### Delivery Status Tracking
Each email is tracked through multiple states:
1. **Queued**: Email added to delivery queue
2. **Processing**: Being prepared for delivery
3. **Sent**: Successfully handed to mail server
4. **Delivered**: Confirmed delivery to recipient
5. **Bounced**: Delivery failed (hard bounce)
6. **Deferred**: Temporary delivery failure (soft bounce)

#### Bounce Handling
**Hard Bounces** (permanent failures):
- Invalid email addresses
- Recipient domain doesn't exist
- Recipient explicitly blocked sender

**Soft Bounces** (temporary failures):
- Mailbox full
- Server temporarily unavailable
- Message too large

**Automated Actions**:
- Hard bounces: Mark as failed, notify administrators
- Soft bounces: Retry with exponential backoff
- Multiple bounces: Flag for manual review

#### Delivery Reports
Navigate to: `/admin/avt-reference/reports/email`

**Available Metrics:**
- Delivery success rates by template
- Bounce rates by email provider
- Response times for email delivery
- Geographic delivery patterns
- Time-based delivery analysis

### Email Testing and Validation

#### Pre-Production Testing
1. **Template Validation**: Check HTML rendering across email clients
2. **Link Testing**: Verify all links work correctly
3. **Variable Testing**: Ensure all template variables populate correctly
4. **Delivery Testing**: Send test emails to various providers
5. **Mobile Testing**: Check mobile device compatibility

#### Production Monitoring
1. **Delivery Rate Monitoring**: Track successful delivery percentages
2. **Response Rate Monitoring**: Monitor verification completion rates
3. **Bounce Rate Analysis**: Identify patterns in failed deliveries
4. **Performance Monitoring**: Track email processing times

---

## Troubleshooting and FAQ

### Common Issues and Solutions

#### Issue 1: Emails Not Being Sent

**Symptoms:**
- References report not receiving emails
- Dashboard shows emails as "queued" but not "sent"
- Email queue builds up without processing

**Diagnostic Steps:**
1. Check email queue status: `/admin/avt-reference/queue`
2. Verify SMTP configuration: **Configuration** › **System** › **Mail**
3. Check system logs: `/admin/reports/dblog`
4. Test email delivery manually

**Solutions:**
- **SMTP Issues**: Verify server settings, credentials, and firewall rules
- **Queue Processing**: Enable cron jobs or manual queue processing
- **Rate Limiting**: Reduce batch size in queue settings
- **Authentication**: Check SMTP username/password

**Prevention:**
- Regular email system testing
- Monitor delivery rates dashboard
- Set up email delivery alerts

#### Issue 2: Verification Links Not Working

**Symptoms:**
- References click link but get error page
- "Token not found" or "Token expired" messages
- Verification form doesn't load

**Diagnostic Steps:**
1. Check token in database: `SELECT * FROM avt_reference_tokens WHERE token = 'TOKEN_VALUE'`
2. Verify URL rewriting: Check .htaccess or web server configuration
3. Check module routing: Clear Drupal cache
4. Test token validation logic

**Solutions:**
- **Expired Tokens**: Extend deadline or regenerate tokens
- **URL Issues**: Fix web server rewrite rules
- **Cache Issues**: Clear all Drupal caches (`drush cr`)
- **Database Issues**: Check table integrity and permissions

**Prevention:**
- Regular token cleanup and monitoring
- Automated expiration alerts
- URL testing in development

#### Issue 3: Dashboard Not Loading or Showing Errors

**Symptoms:**
- 500 error on dashboard page
- Blank or partially loaded dashboard
- Permission denied errors

**Diagnostic Steps:**
1. Check user permissions
2. Review PHP error logs
3. Verify database connectivity
4. Check module installation status

**Solutions:**
- **Permission Issues**: Assign correct roles and permissions
- **Database Issues**: Check database connection and table integrity
- **Module Issues**: Reinstall or update module
- **Memory Issues**: Increase PHP memory limits

#### Issue 4: Reference Form Not Submitting

**Symptoms:**
- Form validation errors that seem incorrect
- Form submits but no confirmation
- Data not saved in database

**Diagnostic Steps:**
1. Check form validation in browser console
2. Review PHP error logs during submission
3. Test database write permissions
4. Verify form handler configuration

**Solutions:**
- **Validation Issues**: Check required field configurations
- **JavaScript Issues**: Clear browser cache, test different browsers
- **Database Issues**: Check table permissions and disk space
- **Configuration Issues**: Review form handler settings

### Performance Issues

#### Slow Dashboard Loading

**Causes:**
- Large number of submissions
- Inefficient database queries
- Insufficient server resources

**Solutions:**
- Implement pagination for large datasets
- Add database indexes for common queries
- Optimize server configuration (PHP, MySQL)
- Consider database cleanup for old records

#### Email Delivery Delays

**Causes:**
- Large queue backlog
- SMTP server rate limiting
- Network connectivity issues

**Solutions:**
- Increase queue processing frequency
- Use multiple SMTP providers
- Implement email delivery prioritization
- Monitor and alert on queue size

### Data Issues

#### Missing or Corrupted Data

**Symptoms:**
- References show as completed but no feedback data
- Submission data incomplete or inconsistent
- Statistics don't match expected values

**Diagnostic Steps:**
1. Check database integrity: `drush sqlq "CHECK TABLE avt_reference_tokens, avt_reference_feedback"`
2. Verify data relationships between tables
3. Check for recent database modifications

**Solutions:**
- Restore from backup if corruption detected
- Run data integrity checks and repairs
- Implement additional data validation
- Review recent system changes

#### Security Concerns

**Token Security:**
- Tokens are cryptographically secure (32-character random)
- Tokens expire automatically (configurable period)
- One-time use only (marked as used after submission)
- No sensitive data in tokens themselves

**Data Privacy:**
- All personal data encrypted in database
- Access controlled through Drupal permissions
- Audit trails for all data access
- GDPR-compliant data handling

**Email Security:**
- TLS/SSL encryption for all email communications
- No sensitive data in email content (only verification links)
- Professional templates reduce phishing concerns
- Clear sender identification (IIST official communications)

### Frequently Asked Questions

#### For Administrators

**Q: How do I add a new position to the webform?**
A: Edit the webform at `/admin/structure/webform/manage/iist_reference_verification_form`, locate the "Position Applying For" field, and add new options to the select list.

**Q: Can I extend the deadline for a specific reference?**
A: Yes, go to the submission details page, find the specific reference, and click "Extend Deadline". You can add additional days to the expiration.

**Q: How do I resend a verification email?**
A: From the dashboard or submission details page, click "Resend Email" next to the reference. This generates a new email with the same token.

**Q: What happens if a reference never completes verification?**
A: The token expires after the configured period (default 14 days). You can extend the deadline, resend the email, or contact the reference directly. The job application can still proceed with partial references if IIST policy allows.

**Q: How do I export data for analysis?**
A: Use the export functions available on the dashboard, submission details, or reports pages. Choose from CSV, PDF, or Excel formats depending on your needs.

**Q: Can references modify their responses after submission?**
A: No, references cannot modify responses after submission. If corrections are needed, contact the reference directly and they can provide updates via email, or you can reset their token to allow resubmission.

#### For Technical Support

**Q: How do I backup the reference verification data?**
A: Use standard Drupal database backup procedures. Key tables are `avt_reference_tokens`, `avt_reference_feedback`, `avt_webform_reference_config`, and `avt_reference_queue`.

**Q: What are the server requirements?**
A: Standard Drupal 11 requirements plus reliable email delivery system (SMTP recommended). Database should have sufficient storage for expected submission volume.

**Q: How do I migrate to a new server?**
A: Follow standard Drupal migration procedures. Ensure email configuration is updated and test email delivery after migration. Existing tokens remain valid during migration.

Q: Can the system handle high volumes?**
A: Yes, the queue system and background processing are designed for scalability. Monitor queue processing and adjust batch sizes based on server capacity and email provider limits.

---

## Advanced Operations

### Custom Integration

#### Webform Handler Configuration
For integrating with existing webforms:

1. **Add Handler to Existing Webform**
   ```
   Navigate to: /admin/structure/webform/manage/YOUR_WEBFORM/handlers
   Click: Add handler
   Select: AVT Reference Verification Handler
   ```

2. **Field Mapping Configuration**
   ```
   Reference Composite Field: [field_references]
   Reference Email Subfield: [reference_email]
   Reference Name Subfield: [reference_name]
   Applicant Email Field: [email]
   Applicant Name Field: [full_name]
   Position Field: [position_selection]
   ```

3. **Handler Settings**
   ```
   Auto Send Emails: ☑ Enabled
   Verification Expiry: 14 days
   Reminder Intervals: 3,7,12
   Admin Notifications: ☑ Enabled
   Queue Processing: ☑ Enabled
   ```

#### API Integration (Advanced)
For external system integration:

**Token Generation API:**
```php
// Generate token programmatically
$token_service = \Drupal::service('avt_custom_webform.token_service');
$token = $token_service->generateToken($submission_id, $email, $field);
```

**Status Checking API:**
```php
// Check reference status
$reference_service = \Drupal::service('avt_custom_webform.reference_service');
$status = $reference_service->getSubmissionStatus($submission_id);
```

**Email Sending API:**
```php
// Send custom verification email
$email_service = \Drupal::service('avt_custom_webform.email_service');
$email_service->sendVerificationEmail($token_data, $submission_data);
```

### Custom Email Templates

#### Creating Custom Templates
1. **Copy Base Template**
   ```bash
   cp templates/email/avt-verification-request-email.html.twig templates/email/custom-verification-email.html.twig
   ```

2. **Modify Template Content**
   - Update branding elements
   - Customize messaging
   - Add position-specific information
   - Modify styling

3. **Register New Template**
   ```php
   // In avt_custom_webform.module
   function avt_custom_webform_theme($existing, $type, $theme, $path) {
     return [
       'custom_verification_email' => [
         'variables' => [
           'applicant_name' => NULL,
           'verification_url' => NULL,
           // ... other variables
         ],
         'template' => 'custom-verification-email',
       ],
     ];
   }
   ```

#### Template Variable System
Create dynamic content using template variables:

**Date/Time Variables:**
```twig
{{ created_at|date('F j, Y') }}          - Format: January 15, 2024
{{ expires_at|date('g:i A T') }}         - Format: 5:30 PM EST
{{ 'now'|date('Y-m-d H:i:s') }}         - Current timestamp
```

**Conditional Content:**
```twig
{% if position_name == 'faculty_aerospace' %}
  <p>Special instructions for Faculty Aerospace position...</p>
{% endif %}

{% if days_remaining < 3 %}
  <div class="urgent-notice">Urgent: Only {{ days_remaining }} days remaining!</div>
{% endif %}
```

**Loops and Arrays:**
```twig
{% for reference in references %}
  <li>{{ reference.name }} - {{ reference.status }}</li>
{% endfor %}
```

### Database Optimization

#### Indexing Strategy
For optimal performance with large datasets:

```sql
-- Optimize token lookups
CREATE INDEX idx_token_lookup ON avt_reference_tokens(token, status, expires_at);

-- Optimize submission queries
CREATE INDEX idx_submission_status ON avt_reference_tokens(submission_id, status);

-- Optimize email queue processing
CREATE INDEX idx_queue_processing ON avt_reference_queue(scheduled_time, status);

-- Optimize reporting queries
CREATE INDEX idx_reference_completion ON avt_reference_feedback(created_at, verification_status);
```

#### Data Archival Strategy
For long-term data management:

1. **Archival Policy**
   - Archive completed applications older than 2 years
   - Keep summary statistics for reporting
   - Maintain audit trails for compliance

2. **Archival Process**
   ```sql
   -- Move old data to archive tables
   CREATE TABLE avt_reference_tokens_archive LIKE avt_reference_tokens;
   INSERT INTO avt_reference_tokens_archive SELECT * FROM avt_reference_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
   DELETE FROM avt_reference_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
   ```

#### Performance Monitoring
Monitor key performance indicators:

1. **Query Performance**
   - Average response times for dashboard
   - Slow query identification
   - Database connection monitoring

2. **Email Processing Performance**
   - Queue processing times
   - Email delivery success rates
   - Background job completion rates

### Security Hardening

#### Token Security Enhancement
For additional security:

1. **IP Address Logging**
   ```php
   // Log IP addresses for token usage
   $connection = \Drupal::database();
   $connection->insert('avt_reference_access_log')
     ->fields([
       'token' => $token,
       'ip_address' => \Drupal::request()->getClientIp(),
       'user_agent' => \Drupal::request()->headers->get('User-Agent'),
       'access_time' => time(),
     ])
     ->execute();
   ```

2. **Rate Limiting**
   ```php
   // Implement rate limiting for verification attempts
   $flood = \Drupal::flood();
   if (!$flood->isAllowed('avt_reference_verify', 5, 3600)) {
     // Too many attempts, block for 1 hour
     throw new AccessDeniedHttpException();
   }
   $flood->register('avt_reference_verify', 3600);
   ```

3. **Token Rotation**
   ```php
   // Rotate tokens before expiration for high-security applications
   if ($days_until_expiry < 2) {
     $new_token = $token_service->rotateToken($old_token);
     $email_service->sendTokenRotationEmail($new_token);
   }
   ```

#### Data Encryption
For sensitive data protection:

1. **Field-Level Encryption**
   ```php
   // Encrypt sensitive feedback data
   $encrypted_feedback = \Drupal::service('encryption.encryption_service')
     ->encrypt($feedback_data, $encryption_profile);
   ```

2. **Database Connection Security**
   - Use SSL/TLS for database connections
   - Implement certificate-based authentication
   - Regular security audits and updates

### Multi-Site Configuration

#### Shared Configuration
For multiple IIST sites or departments:

1. **Shared Settings**
   ```php
   // settings.php configuration for multi-site
   $config['avt_custom_webform.settings']['shared_database'] = TRUE;
   $config['avt_custom_webform.settings']['site_prefix'] = 'dept_aerospace';
   ```

2. **Site-Specific Templates**
   ```
   templates/
     email/
       default/                    - Default IIST templates
       aerospace/                  - Aerospace department templates
       physics/                    - Physics department templates
   ```

3. **Departmental Branding**
   ```css
   /* Department-specific CSS */
   .aerospace-site .webform-header {
     background: linear-gradient(135deg, #1a237e 0%, #3949ab 100%);
   }
   
   .physics-site .webform-header {
     background: linear-gradient(135deg, #b71c1c 0%, #e53935 100%);
   }
   ```

---

## Maintenance and Best Practices

### Regular Maintenance Tasks

#### Daily Operations
**Morning Checks (5 minutes):**
1. **Dashboard Review**
   - Check overnight activity
   - Review any error notifications
   - Monitor completion rates

2. **Queue Status**
   - Verify email queue is processing
   - Check for failed deliveries
   - Clear any stuck jobs

3. **System Health**
   - Review error logs for issues
   - Check database connectivity
   - Verify web server status

**Evening Wrap-up (10 minutes):**
1. **Daily Statistics**
   - Record completion metrics
   - Note any unusual patterns
   - Update status reports

#### Weekly Operations
**Monday Morning Review (30 minutes):**
1. **Performance Analysis**
   - Review weekly statistics
   - Identify trends and patterns
   - Check system performance metrics

2. **Data Cleanup**
   - Process expired tokens
   - Archive old applications (if configured)
   - Clean temporary files

3. **Security Review**
   - Check access logs for anomalies
   - Review failed login attempts
   - Update security configurations if needed

**Friday Reporting (20 minutes):**
1. **Weekly Reports**
   - Generate completion rate reports
   - Compile statistics for stakeholders
   - Document any issues or improvements

### Preventive Maintenance

#### Monthly Tasks
**System Health Assessment:**
1. **Database Optimization**
   ```sql
   -- Analyze table performance
   ANALYZE TABLE avt_reference_tokens, avt_reference_feedback;
   
   -- Optimize tables
   OPTIMIZE TABLE avt_reference_tokens, avt_reference_feedback;
   
   -- Check for corruption
   CHECK TABLE avt_reference_tokens, avt_reference_feedback;
   ```

2. **Performance Tuning**
   - Review slow query logs
   - Optimize database indexes
   - Update server configurations

3. **Security Updates**
   - Apply Drupal security updates
   - Update server security patches
   - Review and rotate passwords

#### Quarterly Tasks
**Comprehensive System Review:**
1. **Capacity Planning**
   - Analyze growth trends
   - Plan for peak hiring periods
   - Review hardware requirements

2. **Process Improvement**
   - Gather user feedback
   - Identify workflow bottlenecks
   - Implement efficiency improvements

3. **Training Updates**
   - Update user documentation
   - Conduct staff training sessions
   - Review operational procedures

#### Annual Tasks
**Major System Maintenance:**
1. **Full System Audit**
   - Security assessment
   - Performance benchmarking
   - Compliance verification

2. **Disaster Recovery Testing**
   - Test backup procedures
   - Verify recovery processes
   - Update emergency procedures

3. **Strategic Planning**
   - Review system requirements
   - Plan upgrades and improvements
   - Budget for next year

### Best Practices

#### Email Management
1. **Delivery Optimization**
   - Monitor sender reputation
   - Maintain clean email lists
   - Use authentication (SPF, DKIM, DMARC)
   - Respect recipient preferences

2. **Template Management**
   - Keep templates current with branding
   - Test across email clients
   - Maintain accessibility standards
   - Version control template changes

3. **List Hygiene**
   - Remove bounced email addresses
   - Honor unsubscribe requests
   - Validate email addresses before sending
   - Monitor engagement metrics

#### Data Management
1. **Privacy Protection**
   - Minimize data collection
   - Implement data retention policies
   - Provide data export capabilities
   - Honor data deletion requests

2. **Backup Strategy**
   - Regular automated backups
   - Test restore procedures
   - Offsite backup storage
   - Document recovery procedures

3. **Access Control**
   - Regular permission audits
   - Principle of least privilege
   - Monitor user activity
   - Remove inactive user accounts

#### Performance Optimization
1. **Monitoring Strategy**
   - Real-time performance monitoring
   - Proactive alert systems
   - Regular performance reviews
   - Capacity planning based on trends

2. **Scaling Preparation**
   - Load testing before peak periods
   - Resource scaling procedures
   - Performance baseline establishment
   - Bottleneck identification and resolution

### Quality Assurance

#### Testing Protocols
**Pre-Production Testing:**
1. **Functional Testing**
   - Complete workflow testing
   - Edge case scenarios
   - Error condition handling
   - User interface testing

2. **Performance Testing**
   - Load testing with simulated traffic
   - Stress testing at capacity limits
   - Email delivery performance
   - Database performance under load

3. **Security Testing**
   - Penetration testing
   - Vulnerability scanning
   - Access control verification
   - Data encryption validation

**Post-Deployment Testing:**
1. **Smoke Testing**
   - Basic functionality verification
   - Critical path testing
   - Integration point testing
   - User acceptance testing

#### Continuous Improvement
1. **User Feedback Collection**
   - Regular user surveys
   - Support ticket analysis
   - Usage pattern analysis
   - Feature request tracking

2. **Process Optimization**
   - Workflow efficiency analysis
   - Automation opportunities
   - Error reduction initiatives
   - User experience improvements

3. **Technology Updates**
   - Regular Drupal updates
   - Security patch management
   - Feature enhancement planning
   - Technology stack evaluation

### Compliance and Documentation

#### Regulatory Compliance
1. **Data Protection**
   - GDPR compliance procedures
   - Data processing documentation
   - Privacy impact assessments
   - Consent management

2. **Academic Standards**
   - Reference confidentiality
   - Academic integrity policies
   - Fair assessment procedures
   - Appeal processes

#### Documentation Maintenance
1. **Technical Documentation**
   - Keep system documentation current
   - Document configuration changes
   - Maintain troubleshooting guides
   - Update API documentation

2. **Process Documentation**
   - Standard operating procedures
   - Emergency response procedures
   - Training materials
   - User guides and tutorials

3. **Audit Trail Maintenance**
   - System change logs
   - Access audit logs
   - Data modification tracking
   - Compliance reporting

---

## Conclusion

The IIST Reference Verification System provides a comprehensive, automated solution for managing reference verifications in IIST's job application process. This system combines robust technical architecture with user-friendly interfaces to ensure efficient, secure, and reliable operations.

### Key Benefits Achieved
- **95%+ Automation**: Reduces manual work by automating email dispatch and tracking
- **Enhanced Security**: Cryptographically secure tokens and comprehensive audit trails
- **Improved Efficiency**: Streamlined workflow for job candidates, references, and IIST HR staff
- **Professional Communication**: IIST-branded templates maintain institutional standards
- **Real-time Tracking**: Complete visibility into verification progress and status
- **Scalable Architecture**: Handles high volumes during peak hiring periods

### Success Factors
1. **Proper Initial Configuration**: Following setup guidelines ensures optimal performance
2. **Regular Monitoring**: Daily dashboard reviews catch issues before they become problems
3. **User Training**: Proper training for administrators and staff ensures effective use
4. **Maintenance Adherence**: Following maintenance schedules prevents system degradation
5. **Continuous Improvement**: Regular reviews and updates keep the system current

### Support Resources
- **Technical Documentation**: Complete guides for installation and configuration
- **User Manuals**: Step-by-step instructions for all user types
- **Troubleshooting Guides**: Common issues and resolution procedures
- **Best Practice Guidelines**: Recommendations for optimal operations

For additional support, contact the IIST IT Department or HR office. This system represents a significant advancement in IIST's recruitment technology infrastructure and will serve the institution well in managing reference verifications efficiently and professionally.

---

*Document Version: 1.0*  
*Last Updated: October 2024*  
*Prepared by: AVT Development Team*  
*For: Indian Institute of Space Science and Technology (IIST)*