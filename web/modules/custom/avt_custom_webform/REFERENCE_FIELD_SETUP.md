# AVT Custom Webform Reference Field Setup Guide

## How the Reference Field Works

### 1. Field Machine Name Requirements

**Important**: Your webform must have a **composite field** with machine name `references` (or configure a different name in the settings).

#### Setting up the Reference Field in your Webform:

1. **Go to your Webform**: `/admin/structure/webform/manage/YOUR_WEBFORM_ID`
2. **Add a new field**: Click "Add element"
3. **Choose "Webform composite"** as the field type
4. **Set Machine name**: `references` (this is what shows in your dropdown)
5. **Configure the composite subfields**:
   - `email` - Email field for reference person
   - `name` - Text field for reference person's name  
   - `position` - Text field for reference person's position (optional)

#### Example Webform Field Structure:
```yaml
references:
  '#type': webform_composite
  '#title': 'References'
  '#multiple': true  # Allow multiple references
  '#element':
    email:
      '#type': email
      '#title': 'Email Address'
      '#required': true
    name:
      '#type': textfield
      '#title': 'Full Name'
      '#required': true
    position:
      '#type': textfield
      '#title': 'Position/Title'
      '#required': false
```

### 2. Webform Handler Configuration

1. **Go to Webform Handlers**: `/admin/structure/webform/manage/YOUR_WEBFORM_ID/handlers`
2. **Add AVT Reference Verification Handler**
3. **Configure the handler**:
   - **Reference Field Key**: `references` (matches your field machine name)
   - **Expected Reference Count**: `3` (or however many you expect)
   - **Email Subfield Key**: `email` (matches subfield name)
   - **Name Subfield Key**: `name` (matches subfield name)
   - **Position Subfield Key**: `position` (matches subfield name)

## Automatic vs Manual Email Processing

### Automatic Mode (Default)
- **When**: Emails sent immediately when webform is submitted
- **How**: Set "Verification Email Mode" to "Automatic" in admin settings
- **Best for**: Simple workflows where all submissions should be processed immediately

### Manual Mode  
- **When**: Admin reviews submissions first, then manually triggers emails
- **How**: Set "Verification Email Mode" to "Manual" in admin settings
- **Best for**: Applications requiring admin review before contacting references

### How to Switch Between Modes

1. **Go to**: `/admin/config/avt-custom-webform/settings`
2. **Find**: "Email Settings" section
3. **Choose**: 
   - **Automatic**: Emails sent immediately on form submission
   - **Manual**: Admin must manually send emails after review

### Manual Processing Workflow

When in Manual mode:

1. **User submits form** → References are stored but NO emails sent
2. **Admin reviews submission** → Goes to dashboard to see pending submissions  
3. **Admin clicks "Send Verification Emails"** → Emails are sent to references
4. **References receive emails** → Can complete verification as normal

### Admin Dashboard Features

- **Pending Manual Submissions**: Shows submissions waiting for email approval
- **Send Verification Emails Button**: Manually trigger email sending
- **Verification Mode Status**: Shows current mode (Auto/Manual)

## Configuration Steps Summary

### Step 1: Configure Global Settings
```
/admin/config/avt-custom-webform/settings
```
- Set verification mode (Automatic/Manual)
- Configure email settings
- Set token expiry and other options

### Step 2: Enable for Specific Webforms
```
Same page → Webform Configuration section
```
- Check the webforms that should use reference verification
- Configure field mapping for each enabled webform

### Step 3: Add Handler to Webform
```
/admin/structure/webform/manage/YOUR_WEBFORM_ID/handlers
```
- Add "AVT Reference Verification Handler"
- Configure field mappings to match your composite field structure

### Step 4: Test the System
- Submit a test form with reference information
- Check admin dashboard for processing status
- Verify emails are sent (automatic) or pending (manual)

## Troubleshooting

### Reference Field Not Appearing in Dropdown
**Issue**: The dropdown shows "- Select Field -" only  
**Solution**: 
1. Ensure your webform has a composite field
2. Check the machine name matches what's configured
3. Make sure the field has email and name subfields

### No Emails Being Sent
**Issue**: Form submits but no verification emails sent  
**Solution**:
1. Check if webform is enabled in global settings
2. Verify handler is added to the webform
3. If Manual mode: use "Send Verification Emails" button
4. Check email configuration in AVT Communication module

### Field Mapping Errors  
**Issue**: "Reference field not found" errors in logs  
**Solution**:
1. Check subfield key names match exactly (case-sensitive)
2. Verify composite field structure includes required subfields
3. Ensure field machine name matches configuration

## Example Working Configuration

### Webform Field (YAML):
```yaml
references:
  '#type': webform_composite
  '#title': 'Professional References (3 required)'
  '#multiple': true
  '#element':
    name:
      '#type': textfield
      '#title': 'Full Name'
      '#required': true
    email:
      '#type': email  
      '#title': 'Email Address'
      '#required': true
    position:
      '#type': textfield
      '#title': 'Job Title/Position'
```

### Handler Configuration:
- **Reference Field Key**: `references`
- **Expected Reference Count**: `3`
- **Email Subfield Key**: `email`
- **Name Subfield Key**: `name`  
- **Position Subfield Key**: `position`

### Global Settings:
- **Verification Mode**: Manual or Automatic
- **Token Expiry**: 7 days
- **Enable Quick Links**: Yes
- **Send Completion Notifications**: Yes

This setup will create a working reference verification system with either automatic or manual email processing based on your needs.