# Webform to Conference Linking Guide

## Overview
This guide explains how to link webforms to specific conferences so they appear in the Conference Admin Dashboard statistics.

## Method 1: Using Webform Element (Recommended)

### Step 1: Edit Your Webform
1. Go to Structure → Webforms
2. Select the webform you want to link to a conference
3. Click "Build" to edit the webform

### Step 2: Add Conference Selection Element
1. Click "+ Add element"
2. Select "Entity reference"
3. Configure the element:
   - **Key**: `conference_selected`
   - **Title**: Conference (or hide it if you don't want users to see it)
   - **Entity type**: Content
   - **Target bundles**: Check "conference"
   - **Selection settings**: Configure as needed
   - **Default value**: Select the specific conference this form belongs to
   - **Hidden**: Check this if you want the field hidden from users

### Step 3: Save the Webform
- Click "Save elements"
- The webform is now linked to the selected conference

## Method 2: Using Third Party Settings (For Developers)

### In Custom Code
You can programmatically link a webform to a conference using third party settings:

```php
$webform = \Drupal\webform\Entity\Webform::load('your_webform_id');
$conference_id = 123; // Replace with actual conference node ID
$webform->setThirdPartySetting('avt_conference', 'conference_id', $conference_id);
$webform->save();
```

## How It Works

### Dashboard Statistics
The Conference Admin Dashboard now shows:

1. **Overview Statistics** - Summary cards showing:
   - Total conferences assigned to you
   - Total speakers across all your conferences
   - Total committee members
   - Total webforms linked to your conferences
   - Total submissions from those webforms
   - Number of active (published) conferences

2. **Conference Breakdown** - Detailed view for each conference showing:
   - Conference title and status (Active/Inactive)
   - Number of speakers
   - Number of committee members
   - Number of linked webforms
   - Number of submissions from those webforms

### Access Control Logic
- Conference admins only see conferences they are assigned to
- They only see webforms linked to their assigned conferences
- Admin (UID 1) sees all conferences and webforms
- Submissions are counted only from webforms linked to accessible conferences

## Example Scenario

**Conference Admin:** John has access to 3 conferences:
1. "Annual Space Conference 2025"
2. "Robotics Symposium 2025"
3. "AI Summit 2025"

**Webforms Created:**
- Registration Form → Linked to "Annual Space Conference 2025"
- Abstract Submission → Linked to "Annual Space Conference 2025"
- Speaker Nomination → Linked to "Robotics Symposium 2025"
- Committee Application → Linked to "AI Summit 2025"
- General Inquiry → Not linked to any conference

**John's Dashboard Will Show:**
- 4 webforms (only the ones linked to his 3 conferences)
- Submission count from those 4 webforms only
- Conference breakdown showing how many forms each conference has

**John Will NOT See:**
- "General Inquiry" webform (not linked to any conference)
- Webforms linked to conferences he doesn't have access to

## Best Practices

1. **Always link webforms to conferences** - This provides better organization and accurate statistics
2. **Use descriptive webform names** - Include the conference name in the webform title
3. **Set appropriate defaults** - Pre-select the conference in the form element
4. **Hide conference field from users** - If the form is specific to one conference, hide the field
5. **Review dashboard regularly** - Check conference breakdown to ensure forms are properly linked

## Troubleshooting

### Webform Not Showing in Dashboard
- Verify the webform has `conference_selected` element with a default value
- OR verify third party setting is set correctly
- Clear Drupal cache: `lando drush cr`

### Incorrect Submission Count
- Ensure all submissions have the correct conference reference
- Check if webform element key is exactly `conference_selected`
- Verify conference ID matches an accessible conference

### Conference Admin Can't See Webforms
- Verify admin is assigned to the conference via `field_assigned_conference_admins`
- Check that conference is not unpublished
- Clear cache and refresh dashboard

## Technical Details

### Database Fields
- **Conference**: `field_assigned_conference_admins` (Entity reference to users)
- **Speaker**: `field_speaker_conference` (Entity reference to conference)
- **Committee**: `field_committee_conference` (Entity reference to conference)

### Statistics Calculation
The dashboard calculates statistics by:
1. Finding all conferences where current user is in `field_assigned_conference_admins`
2. Counting speakers with `field_speaker_conference` = accessible conference IDs
3. Counting committee with `field_committee_conference` = accessible conference IDs
4. Finding webforms with `conference_selected` element default value = accessible conference IDs
5. Counting submissions from those webforms

## Future Enhancements

Possible improvements for better webform-conference integration:
- Automatic webform linking during webform creation
- Webform templates per conference
- Conference-specific submission management
- Bulk webform assignment to conferences
- Webform access control based on conference assignment
