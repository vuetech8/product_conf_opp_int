# Conference Custom Forms - Complete Setup Guide

## ✅ System Status: FULLY OPERATIONAL

The conference system now supports unlimited custom forms associated with conferences through webform settings.

---

## 🎯 How It Works

### 1. **Create Your Webform**
- Go to: **Structure → Webforms → Add Webform**
- Create any form you need (e.g., Accommodations, Dietary Requirements, Special Requests)

### 2. **Associate with Conference**
In the webform settings:
- Click **Settings** tab
- Scroll to **Conference Assignment** section
- Select the conference from dropdown (e.g., "Central Intercollegiate Athletic Association (CIAA)")
- **Save**

### 3. **Automatic Integration**
The form will automatically:
- ✅ Appear on the conference dashboard
- ✅ Require registration before submission
- ✅ Use clean URLs: `/conference/{nid}/form/{webform_id}`
- ✅ Show submitted data with beautiful Bootstrap UI
- ✅ Prevent duplicate submissions
- ✅ Redirect back to dashboard after submission

---

## 📋 Current Setup

### Built-in Form Fields (Conference Content Type)
These have dedicated fields on the conference node:

1. **Registration Form** → `field_registration_form`
   - URL: `/conference/{nid}/register`
   - Always accessible (no registration required)
   - **Required** for accessing other forms

2. **Abstract Submission** → `field_abstract_submission_form`
   - URL: `/conference/{nid}/abstract`
   - Requires registration

3. **Travel Request** → `field_travel_form`
   - URL: `/conference/{nid}/travel`
   - Requires registration

4. **Payment Proof** → `field_payment_form`
   - URL: `/conference/{nid}/payment`
   - Requires registration

### Custom Forms (Via Webform Settings)
These use the third_party_settings association:

- **Accommodations** → webform ID: `accommodations`
  - URL: `/conference/493/form/accommodations`
  - Associated with: Conference 493 (CIAA)
  - Requires registration
  
- **Any Other Custom Form**
  - Just assign in webform settings
  - Automatically appears on conference dashboard
  - Follows same workflow

---

## 🚀 Adding New Forms - Step by Step

### Example: Adding "Dietary Requirements" Form

#### Step 1: Create the Webform
```
Structure → Webforms → Add Webform
- Title: Dietary Requirements
- Machine name: dietary_requirements
- Add your fields (dietary preferences, allergies, etc.)
```

#### Step 2: Associate with Conference
```
Settings Tab → Conference Assignment
- Select: "Central Intercollegiate Athletic Association (CIAA)"
- Save webform
```

#### Step 3: (Optional) Add Handler for Better UX
```
Settings Tab → Emails/Handlers → Add Handler
- Select: "Conference Submission Handler"
- This auto-redirects to dashboard after submission
```

#### Step 4: Test
```
Visit: /participant/conference/493
- You'll see the new form card
- Click "Submit Form"
- Fill and submit
- Automatically redirected to dashboard
- Form shows as "Completed" with green checkmark
```

---

## 🎨 Dashboard Display

Forms appear as Bootstrap cards with:
- **Icon** (📋 for custom forms, specific icons for built-ins)
- **Title** (from webform title)
- **Description** (from webform description)
- **Status Badge** (✅ Completed or ⏳ Not Started)
- **Action Button**:
  - "Register First" (if not registered)
  - "Submit Form" (if ready to submit)
  - "View Submission" (if already submitted)

---

## 🔒 Access Control

### Registration Workflow
```
1. User visits conference dashboard
2. See all forms (registration + custom forms)
3. Only registration is accessible
4. Other forms show "Registration required first"
5. After registration → All forms become accessible
```

### URL Access Protection
```
Direct URL access (e.g., /conference/493/form/accommodations):
- ✅ Checks user is logged in
- ✅ Verifies webform is associated with that conference
- ✅ Checks if user has registered
- ❌ Blocks if not registered
- Shows friendly error with registration link
```

---

## 🎁 Features Included

### For Users
- ✅ Clean, professional Bootstrap UI
- ✅ Clear visual hierarchy (headings vs values)
- ✅ Responsive design (mobile-friendly)
- ✅ One submission per user per conference
- ✅ View submitted data anytime
- ✅ Submission metadata (date, ID)
- ✅ Automatic redirects after submission

### For Admins
- ✅ Unlimited custom forms
- ✅ No code changes needed
- ✅ Simple webform association
- ✅ All submissions stored properly
- ✅ Webform analytics available
- ✅ Export capabilities

---

## 📁 Technical Implementation

### Routes Created
```yaml
# Generic custom form handler
avt_conference.conference_custom_form:
  path: '/conference/{node}/form/{webform_id}'
  controller: ConferenceRegistrationController::conferenceCustomForm
```

### Controller Methods
- `conferenceCustomForm()` - Handles all custom forms
- `getCustomFormTitle()` - Dynamic title callback
- Checks: association, registration, access, existing submissions

### Webform Handler
- **Plugin**: `ConferenceSubmissionHandler`
- **Auto-redirect** to conference dashboard after submission
- **Success message** with form name
- Works for ALL conference-associated webforms

### Dashboard Logic
- Loads forms from conference fields (legacy)
- Loads forms from webform third_party_settings (new)
- Detects form types intelligently
- Shows registration requirements
- Prevents duplicate display

---

## 🐛 Troubleshooting

### Form Not Showing on Dashboard?
1. Check webform **Conference Assignment** setting
2. Verify conference ID is correct (e.g., 493)
3. Clear cache: `lando drush cr`
4. Refresh dashboard page

### "Not Available" Error?
- Old route `/conference/{nid}/accommodations` is deprecated
- System will auto-redirect if webform found
- If no webform associated, shows "Not Available"
- Use new URL: `/conference/{nid}/form/{webform_id}`

### Registration Check Not Working?
- Verify conference has registration form in `field_registration_form`
- Check user has submitted the registration
- Method: `hasUserRegistered()` in controllers

### Confirmation Page Too Basic?
- Add "Conference Submission Handler" to webform
- Or set confirmation_type to "url" in webform settings
- Or customize confirmation message

---

## 📝 Configuration Files

### Webform Config Structure
```yaml
third_party_settings:
  avt_conference:
    conference_id: '493'  # Link to conference node

settings:
  confirmation_type: url
  confirmation_url: /participant/conference/493
```

### Export/Import
```bash
# Export webform
lando drush config:export webform.webform.accommodations

# Import on another site
lando drush config:import --partial --source=/path/to/config
```

---

## ✨ Best Practices

1. **Use Clear Form Titles** - Appears on dashboard
2. **Add Descriptions** - Shows on dashboard cards
3. **Set Proper Field Labels** - Improves submitted data display
4. **Test Full Workflow** - Register → Submit → View
5. **Add Confirmation Handler** - Better UX
6. **Use Webform Conditions** - For complex logic
7. **Enable Autosave** - For long forms
8. **Set Submission Limits** - One per user usually

---

## 🎯 Summary

| Feature | Status |
|---------|--------|
| Built-in Forms (3 fields) | ✅ Working |
| Custom Forms (unlimited) | ✅ Working |
| Registration Requirement | ✅ Enforced |
| Beautiful View Pages | ✅ Implemented |
| Auto-redirect After Submit | ✅ Available |
| Access Control | ✅ Complete |
| Mobile Responsive | ✅ Yes |
| Duplicate Prevention | ✅ Yes |

## 🎉 You're All Set!

The system is production-ready. Add as many custom forms as needed - they'll automatically integrate into the conference workflow!

**Need Help?** Check the code in:
- `ConferenceRegistrationController.php` - Form handlers
- `ParticipantDashboardController.php` - Dashboard display
- `ConferenceSubmissionHandler.php` - Webform handler
