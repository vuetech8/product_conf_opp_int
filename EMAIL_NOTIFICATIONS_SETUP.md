# Conference Email Notifications Setup Guide

## Overview
Email notifications have been configured using the AVT Communication Service, which uses IIST's email API for reliable delivery.

## ✅ Implementation Complete

### 1. Email Handler Plugin Created
- **Location**: `web/modules/custom/avt_conference/src/Plugin/WebformHandler/ConferenceEmailHandler.php`
- **Service Used**: AVT Communication Service (already enabled)
- **Features**:
  - Participant confirmation emails
  - Organizer notification emails
  - Professional HTML formatting
  - Configurable subjects and recipients

### 2. How to Configure Email Handlers (UI Method)

#### Step 1: Access Webform Settings
Navigate to each webform and add the email handler:

1. **Conference Registration**: `/admin/structure/webform/manage/conference_registration/handlers`
2. **Abstract Submission**: `/admin/structure/webform/manage/abstract_submission/handlers`
3. **Payment Proof**: `/admin/structure/webform/manage/payment_proof/handlers`
4. **Travel Request**: `/admin/structure/webform/manage/travel_request/handlers`

#### Step 2: Add Email Handler
For each webform:

1. Click **"Add handler"** button
2. Search for **"Conference Email Notifications"**
3. Click **"Add handler"**

#### Step 3: Configure Handler Settings

**Participant Notifications:**
- ☑ Send confirmation email to participant
- Subject: `Conference Registration Confirmation - IIST` (adjust per form)

**Organizer Notifications:**
- ☑ Send notification email to organizer
- Organizer email: `conference@iist.ac.in` (or your email)
- Subject: `New Conference Registration Received` (adjust per form)

#### Step 4: Save Configuration
Click **"Save"** to enable email notifications

---

## 📧 Recommended Email Subjects

### Conference Registration
- **Participant**: "Conference Registration Confirmation - IIST"
- **Organizer**: "New Conference Registration Received"

### Abstract Submission
- **Participant**: "Abstract Submission Confirmation - IIST"
- **Organizer**: "New Abstract Submission Received"

### Payment Proof
- **Participant**: "Payment Proof Upload Confirmation - IIST"
- **Organizer**: "New Payment Proof Uploaded"

### Travel Request
- **Participant**: "Travel Request Confirmation - IIST"
- **Organizer**: "New Travel Request Received"

---

## 🔧 Alternative: Command-Line Configuration

If you prefer to configure via command line, use this drush command for each webform:

```bash
# Example for conference_registration
lando drush config:edit webform.webform.conference_registration
```

Then add this to the `handlers` section:

```yaml
handlers:
  email_handler:
    id: conference_email_handler
    handler_id: email_handler
    label: 'Conference Email Notifications'
    notes: 'Sends confirmation to participant and notification to organizer'
    status: true
    conditions: {  }
    weight: 0
    settings:
      send_participant_email: true
      send_organizer_email: true
      organizer_email: conference@iist.ac.in
      participant_subject: 'Conference Registration Confirmation - IIST'
      organizer_subject: 'New Conference Registration Received'
```

---

## 📋 Email Templates

### Participant Confirmation Email
Participants receive:
- Personalized greeting with their name
- Confirmation message for their submission type
- Summary table of submitted information
- Contact information for questions

### Organizer Notification Email
Organizers receive:
- Notification of new submission
- Participant name and email
- Complete submission details in table format
- Direct link to view all submissions

---

## ✅ Testing Email Notifications

### Test via Webform Submission:
1. Go to: `https://conferenceweb11.lndo.site/form/conference_registration`
2. Fill out the form with your email address
3. Submit the form
4. Check both:
   - Your email (participant confirmation)
   - Organizer email (notification)

### Check Email Logs:
```bash
# View AVT Communication logs
lando drush watchdog:show --type=avt_communication

# View all logs
lando drush watchdog:show
```

---

## 🔍 Troubleshooting

### Emails Not Sending?

1. **Check AVT Communication Service Status**
   ```bash
   lando drush config:get avt_communication.settings email.enabled
   ```
   Should return: `true`

2. **Check Email API Configuration**
   ```bash
   lando drush config:get avt_communication.settings email.api_url
   ```
   Should return: `'http://172.20.10.112/mailapi/email_api.php'`

3. **Test Email Service Directly**
   ```bash
   lando drush ev "\$service = \Drupal::service('avt_communication.service'); \$result = \$service->sendEmail('your@email.com', 'Test', 'This is a test'); print_r(\$result);"
   ```

4. **Check Handler is Enabled**
   - Go to webform handlers page
   - Verify "Conference Email Notifications" is enabled (green toggle)

### Email Sent But Not Received?

1. Check spam/junk folder
2. Verify email API is accessible from Lando container:
   ```bash
   lando ssh -c "curl -I http://172.20.10.112/mailapi/email_api.php"
   ```
3. Check AVT Communication logs for API responses

---

## 🎯 Quick Configuration Commands

To quickly enable email notifications for all webforms:

```bash
# Navigate to project directory
cd /Users/avt/Projects/Drupal/IIST/iist_conference

# Clear cache
lando drush cr

# Access each webform's handlers page via browser:
echo "Configure handlers at these URLs:"
echo "1. https://conferenceweb11.lndo.site/admin/structure/webform/manage/conference_registration/handlers"
echo "2. https://conferenceweb11.lndo.site/admin/structure/webform/manage/abstract_submission/handlers"
echo "3. https://conferenceweb11.lndo.site/admin/structure/webform/manage/payment_proof/handlers"
echo "4. https://conferenceweb11.lndo.site/admin/structure/webform/manage/travel_request/handlers"
```

---

## 📊 Email Handler Features

### Automatic Email Formatting
- Professional HTML templates
- Responsive design for mobile devices
- Branded with IIST header
- Clean table formatting for submission data

### Smart Data Handling
- Automatically excludes empty fields
- Truncates long text to prevent email size issues
- Skips file upload fields (provides links instead)
- Formats field names for readability

### Error Handling
- Logs all email attempts
- Falls back to Drupal mail if API fails (configurable)
- Displays user-friendly error messages
- Provides detailed error logs for debugging

---

## 🔐 Security Notes

1. **Email addresses are validated** before sending
2. **HTML content is sanitized** to prevent XSS
3. **Organizer email** can be configured per webform
4. **API credentials** stored securely in configuration
5. **SSL/TLS** used for email transmission

---

## 📞 Support

For issues with:
- **Email Handler**: Check AVT Conference module logs
- **Email API**: Check AVT Communication service configuration
- **Webform Issues**: Check webform module logs

**Log locations**:
- Admin → Reports → Recent log messages
- Filter by type: `avt_communication` or `avt_conference`

---

## ✅ Next Steps

1. **Configure handlers for all 4 webforms** (see Step 1 above)
2. **Update organizer email** to real conference coordinator email
3. **Test each webform** with real email addresses
4. **Customize email templates** if needed (edit ConferenceEmailHandler.php)
5. **Monitor email logs** for first few days

---

**Configuration Status**: ✅ Email handler plugin created and ready  
**Action Required**: Add handlers to webforms via UI (5 minutes per form)  
**Documentation**: Complete ✅
