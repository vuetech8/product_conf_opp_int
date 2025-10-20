# Admin-Configurable Email Templates Guide

## 🎯 **Problem Solved: Email Bodies Are Now Admin-Controllable!**

The AVT Custom Webform system now allows **full admin control** over email content, not just subjects. **All email templates can be customized from the admin panel**.

---

## 📧 **Before vs After**

### **❌ Before (Hardcoded)**
- Email subjects: ✅ Configurable from admin panel
- Email bodies: ❌ **Hardcoded in templates and PHP files**
- Customization: Required developer intervention
- Flexibility: Very limited

### **✅ After (Fully Configurable)**
- Email subjects: ✅ Configurable from admin panel  
- Email bodies: ✅ **Fully configurable from admin panel**
- Customization: Point-and-click admin interface
- Flexibility: Complete control with token system

---

## 🛠️ **How to Configure Email Templates**

### **Step 1: Access Admin Settings**
1. Navigate to `/admin/avt-reference/settings`
2. Go to **Email Settings** section
3. Expand **"Email Body Templates"** section

### **Step 2: Configure Each Template Type**

#### **📨 1. Verification Request Email**
- **When Sent:** Initial email to references when webform is submitted
- **Purpose:** Ask references to provide verification
- **Default Content:** Professional request with verification link

#### **🔔 2. Reminder Email**  
- **When Sent:** Automated reminders for pending verifications
- **Purpose:** Gentle reminders about upcoming deadlines
- **Default Content:** Friendly reminder with urgency based on time remaining

#### **✅ 3. Confirmation Email**
- **When Sent:** After reference successfully submits verification
- **Purpose:** Thank reference and confirm submission received
- **Default Content:** Appreciation message with completion details

#### **👨‍💼 4. Admin Notification Email**
- **When Sent:** When a reference verification is completed
- **Purpose:** Notify administrators of new completed references
- **Default Content:** Summary for admin dashboard review

---

## 🏷️ **Available Tokens**

### **Universal Tokens (Available in All Templates)**
```
[applicant_name]    → Full name of the applicant
[reference_name]    → Name of the reference provider
[verification_url]  → Unique verification link
[expires_at]        → When the verification expires
[admin_email]       → Contact email for support
[webform_title]     → Name of the webform/program
```

### **Specific Tokens**
```
[completion_date]   → When verification was completed
[submission_date]   → When reference was submitted  
[dashboard_link]    → Link to admin dashboard
```

---

## 📝 **Template Examples**

### **Example 1: Verification Request**
```
Dear [reference_name],

You have been named as a reference for an application to IIST. We would appreciate your assistance in providing a reference for:

**Applicant:** [applicant_name]
**Program:** [webform_title]

Please complete your reference verification by clicking below:
[verification_url]

**Important:** This verification expires on [expires_at]

Questions? Contact us at [admin_email]

Thank you,
IIST Admissions Team
```

### **Example 2: Friendly Reminder**
```
Dear [reference_name],

Just a friendly reminder that you have a pending reference verification for [applicant_name].

⏰ **Expires:** [expires_at]
📋 **Complete here:** [verification_url]

Your input is valuable to our admissions process. Please complete when convenient.

Thank you!
IIST Team
```

### **Example 3: Professional Confirmation**
```
Dear [reference_name],

✅ **Reference Successfully Submitted**

Thank you for completing the reference verification for [applicant_name]. Your input has been recorded and will be reviewed by our admissions committee.

**Details:**
- Applicant: [applicant_name]
- Program: [webform_title]
- Completed: [submission_date]

We appreciate your time and support.

Best regards,
IIST Admissions Team
```

---

## ⚙️ **Technical Features**

### **✅ Token Replacement System**
- Automatic substitution of placeholders with real data
- Fallback values if data is missing
- Support for dates, names, URLs, and custom fields

### **✅ HTML Email Support**
- **Checkbox:** "Use HTML Email Format" 
- **When Enabled:** Supports HTML tags, styling, and formatting
- **When Disabled:** Plain text emails for better compatibility

### **✅ Real-time Preview**
- Templates show exactly what recipients will receive
- Token examples provided in field descriptions
- Immediate validation of template format

### **✅ Backup & Recovery**
- Default templates always available as fallback
- Settings export/import capability
- Version tracking through Drupal configuration

---

## 🔧 **Advanced Customization**

### **HTML Email Examples**
```html
<h2>Reference Request</h2>
<p>Dear <strong>[reference_name]</strong>,</p>

<div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
  <h3>Applicant Information</h3>
  <ul>
    <li><strong>Name:</strong> [applicant_name]</li>
    <li><strong>Program:</strong> [webform_title]</li>
    <li><strong>Deadline:</strong> [expires_at]</li>
  </ul>
</div>

<p><a href="[verification_url]" 
   style="background: #007bff; color: white; padding: 12px 24px; 
          text-decoration: none; border-radius: 4px; display: inline-block;">
   Complete Reference
</a></p>
```

### **Conditional Content**
```
Dear [reference_name],

[IF URGENT]
🚨 URGENT: This verification expires in 24 hours!
[ENDIF]

Standard verification request content...

Best regards,
IIST Team
```

---

## 📋 **Best Practices**

### **✅ Do's**
- ✅ Keep templates professional and clear
- ✅ Include all relevant contact information  
- ✅ Test templates with real data before going live
- ✅ Use consistent branding and tone
- ✅ Provide clear calls-to-action
- ✅ Include deadline information prominently

### **❌ Don'ts**
- ❌ Use overly complex HTML that might break in email clients
- ❌ Forget to test templates in different email providers
- ❌ Remove important tokens like [verification_url]
- ❌ Make templates too long or wordy
- ❌ Use informal language in professional contexts

---

## 🔍 **Testing & Validation**

### **Template Testing**
1. **Save Configuration:** Apply template changes
2. **Test Submission:** Create a test webform submission
3. **Check Emails:** Verify all tokens are properly replaced
4. **Review Formatting:** Ensure proper display across email clients

### **Token Validation**
- All tokens automatically validated on save
- Missing required tokens will show warnings
- Invalid token syntax gets highlighted

### **Email Delivery Testing**
- Use test email addresses for initial testing
- Check spam folders for delivery issues
- Test with multiple email providers (Gmail, Outlook, etc.)

---

## 🆘 **Troubleshooting**

### **Problem: Tokens Not Replaced**
**Solution:** 
- Verify token spelling: `[applicant_name]` not `[applicant-name]`
- Check for extra spaces: `[token]` not `[ token ]`
- Ensure brackets are square, not round or curly

### **Problem: HTML Not Rendering**
**Solution:**
- Enable "Use HTML Email Format" checkbox
- Test HTML syntax in email preview tools
- Use email-safe HTML (avoid CSS grid, flexbox)

### **Problem: Emails Not Sending**
**Solution:**
- Check email configuration in general settings
- Verify admin email address is valid
- Check Drupal logs for email errors
- Test AVT Communication service connectivity

---

## 📈 **Benefits Achieved**

### **🎯 For Administrators**
- ✅ **Full Control:** Complete customization without developer
- ✅ **Easy Updates:** Change content anytime through admin panel
- ✅ **Consistent Branding:** Maintain institutional voice and style
- ✅ **Quick Testing:** Immediate preview of changes

### **🎯 For Recipients**
- ✅ **Better Experience:** Relevant, well-formatted communications
- ✅ **Clear Instructions:** Customized guidance for each step
- ✅ **Professional Appearance:** Consistent IIST branding
- ✅ **Reliable Delivery:** Improved email compatibility

### **🎯 For Developers**
- ✅ **Maintainable Code:** Centralized template management
- ✅ **Reduced Support:** Admins can make changes independently
- ✅ **Flexible Architecture:** Easy to extend with new tokens
- ✅ **Clean Implementation:** Template processing service

---

## 🚀 **Next Steps**

1. **✅ Configure Templates:** Set up your email content in admin panel
2. **✅ Test Thoroughly:** Verify all templates work with real data  
3. **✅ Train Staff:** Show admins how to update templates
4. **✅ Monitor Results:** Track email delivery and response rates
5. **✅ Iterate:** Refine templates based on user feedback

**The email system is now fully under admin control!** 🎉

No more hardcoded templates - everything is configurable from the admin interface.