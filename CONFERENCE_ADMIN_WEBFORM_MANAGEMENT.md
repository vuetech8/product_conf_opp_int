# Conference Admin Webform Management Guide

## Overview

Conference admins can now use Drupal's built-in webform management system (`/admin/webform`) instead of custom routes. This provides full access to all webform features including:

- Creating and editing webforms
- Configuring advanced settings
- Managing submissions
- Viewing results and analytics
- Exporting data
- Email handlers and automation
- Conditional logic
- And much more...

## Access Control System

### How It Works

Conference admins can only manage webforms that are assigned to their conferences. Access is controlled through:

1. **Conference Assignment Field**: Each conference node has a `field_assigned_conference_admins` field (Entity Reference to Users)
2. **Webform-Conference Linking**: Webforms are linked to conferences via:
   - Third-party settings: `conference_id` 
   - Legacy field references: `field_registration_form`, `field_abstract_submission_form`, `field_travel_form`

### Permissions

The following permissions have been added for conference admins:

- `manage assigned conference webforms` - Create, edit, delete webforms
- `view assigned conference submissions` - View webform submissions
- `edit assigned conference submissions` - Edit webform submissions  
- `delete assigned conference submissions` - Delete webform submissions

Plus standard Drupal webform permissions (Admin-Level):
- `administer webform` - Full webform administration
- `administer webform element access` - Control element access
- `administer webform submission` - Full submission administration
- `access webform overview`
- `access webform help`
- `create webform`
- `edit own webform`
- `edit any webform`
- `delete own webform`
- `delete any webform`
- `view any webform submission`
- `edit any webform submission`
- `delete any webform submission`

## How to Use

### 1. Assigning Conference Admins

**For Site Administrators:**

1. Edit a conference node
2. Find the **"Assigned Conference Admins"** field (`field_assigned_conference_admins`)
3. Select one or more users with the "Conference Admin" role
4. Save the conference

**Result:** Selected users can now manage that conference and its associated webforms.

### 2. Creating a Webform

**For Conference Admins:**

1. Go to **Dashboard** → **Manage Webforms** (or navigate to `/admin/webform`)
2. Click **"+ Add webform"**
3. Fill in webform details (Title, Description, etc.)
4. Build your form elements
5. Go to the **Settings** tab
6. Find the **"Conference Assignment"** section
7. Select your conference from the dropdown
8. Click **Save**

**Result:** The webform is now linked to your conference and you can manage it fully.

### 3. Managing Webforms

Conference admins have full access to:

#### Standard Drupal Webform Pages:

- **List**: `/admin/webform` - See all your webforms
- **Build**: `/admin/webform/manage/{webform}` - Add/edit form elements
- **Settings**: `/admin/webform/manage/{webform}/settings` - Configure all settings
- **Results**: `/admin/webform/manage/{webform}/results/submissions` - View submissions
- **Download**: `/admin/webform/manage/{webform}/results/download` - Export data
- **Test**: `/admin/webform/manage/{webform}/test` - Test your form

#### Available Features:

✅ **Form Building**
- Drag and drop elements
- Conditional logic
- Computed fields
- File uploads
- Multi-page forms

✅ **Advanced Settings**
- Submission limits
- Scheduling (open/close dates)
- Confirmation messages
- Custom URLs
- Ajax support

✅ **Email Handlers**
- Confirmation emails
- Admin notifications
- Custom templates
- Tokens/placeholders

✅ **Access Control**
- Submission access
- Results access
- Draft support
- Purging rules

✅ **Results & Analytics**
- Table view
- Custom view modes
- Filtering
- Bulk operations
- Export (Excel, CSV, etc.)

### 4. Viewing Submissions

1. Navigate to `/admin/webform`
2. Find your webform in the list
3. Click **"Results"** or **"View"**
4. You'll see all submissions
5. Click on any submission to view details
6. Edit or delete as needed

### 5. Exporting Data

1. Go to your webform's Results page
2. Click **"Download"** tab
3. Choose format (Excel, CSV, JSON, etc.)
4. Select columns to include
5. Click **"Download"**

## Conference Assignment Methods

### Method 1: Third-Party Settings (New System)

When creating/editing a webform, use the **"Conference Assignment"** dropdown in the Settings tab.

**Advantages:**
- ✅ One webform → One conference
- ✅ Clear ownership
- ✅ Full access control
- ✅ Can be changed easily

### Method 2: Field References (Legacy System)

Conferences can reference webforms through three fields:
- `field_registration_form`
- `field_abstract_submission_form`
- `field_travel_form`

**Limitations:**
- ⚠️ Each webform can only be in one field across all conferences
- ⚠️ Validation prevents duplicate assignments
- ⚠️ Less flexible than Method 1

**Note:** Both methods work together. Conference admins can access webforms linked through either method.

## Access Control Logic

The system checks access in this order:

1. **Admin (UID 1)** → Full access to everything
2. **'administer webform' permission** → Full access to everything
3. **Conference Admin role:**
   - Get list of conferences where user is in `field_assigned_conference_admins`
   - Check if webform's `conference_id` matches any accessible conference
   - Also check if webform is referenced in any conference field
   - Grant access if match found

## Multi-Conference Admin Support

✅ **Each conference admin sees only their assigned conferences**

Example scenario:
- Admin A is assigned to "Conference 2024"
- Admin B is assigned to "Conference 2025"
- Admin C is assigned to both conferences

Result:
- Admin A: Can only manage Conference 2024 and its webforms
- Admin B: Can only manage Conference 2025 and its webforms
- Admin C: Can manage both conferences and all their webforms

## Navigation

### Dashboard Quick Actions

From the Conference Admin Dashboard (`/conference-admin/dashboard`):

- **🎪 Manage Conferences** → List of your conferences
- **📋 Manage Webforms** → Direct link to `/admin/webform`
- **🎤 Manage Speakers** → Speaker management
- **👥 Manage Committee** → Committee management

### Direct Access

Conference admins can also:
- Bookmark `/admin/webform` for quick access
- Use Drupal's admin toolbar if enabled
- Access webform pages directly via URL

## Removed Custom Routes

The following custom routes have been **deprecated** (use standard Drupal URLs instead):

❌ `/conference-admin/webforms` → ✅ `/admin/webform`
❌ `/conference-admin/webforms/{webform}` → ✅ `/admin/webform/manage/{webform}`
❌ Custom webform CRUD routes → ✅ Standard Drupal webform routes

## Benefits of Using Standard Drupal Webform System

### 1. **Full Feature Access**
- No custom implementation needed
- All webform module features available
- Regular updates and bug fixes from community

### 2. **Better User Experience**
- Familiar interface for Drupal users
- Consistent with other admin pages
- Professional and well-tested UI

### 3. **Maintainability**
- Less custom code to maintain
- Easier to upgrade Drupal/Webform
- Standard Drupal best practices

### 4. **Extensibility**
- Works with webform contrib modules
- Supports third-party integrations
- Easy to extend with hooks

### 5. **Documentation**
- Abundant community documentation
- Video tutorials available
- Active support forums

## Troubleshooting

### Issue: "Can't see any webforms"

**Solution:**
1. Verify you have the "Conference Admin" role
2. Check that you're assigned to at least one conference
3. Ensure the conference has webforms linked to it
4. Clear cache: `drush cr`

### Issue: "Access denied when trying to edit webform"

**Solution:**
1. Verify the webform is assigned to your conference
2. Check Conference Assignment in webform settings
3. Ensure you're listed in the conference's `field_assigned_conference_admins`
4. Clear cache and try again

### Issue: "Can't create new webform"

**Solution:**
1. Verify you have the `manage assigned conference webforms` permission
2. Check that the Conference Admin role has `create webform` permission
3. Run update hooks: `drush updb -y`
4. Clear cache: `drush cr`

### Issue: "Conference assignment dropdown is empty"

**Solution:**
1. Create a conference first
2. Assign yourself as conference admin
3. Clear cache
4. Try creating webform again

## Migration from Custom Routes

If you were using the old custom webform routes:

### Before (Custom Routes):
```
/conference-admin/webforms                    → List webforms
/conference-admin/webforms/{webform}          → View webform
/conference-admin/webforms/{webform}/edit     → Edit webform
```

### After (Standard Drupal):
```
/admin/webform                                      → List webforms
/admin/webform/manage/{webform}                     → Manage webform
/admin/webform/manage/{webform}/settings            → Settings
/admin/webform/manage/{webform}/results/submissions → View submissions
```

### Updating Links

Update any hardcoded links in:
- Custom templates
- Block content
- Menu items
- Documentation

Replace:
```php
'/conference-admin/webforms'
```

With:
```php
'/admin/structure/webform'
```

## Best Practices

### For Site Administrators:

1. **Always assign conference admins** to conferences via `field_assigned_conference_admins`
2. **Use Method 1 (Third-Party Settings)** for new webforms
3. **Avoid reusing webforms** across multiple conferences
4. **Grant appropriate permissions** to Conference Admin role
5. **Test access** before giving to users

### For Conference Admins:

1. **Use Conference Assignment dropdown** when creating webforms
2. **Don't share webforms** between conferences
3. **Use descriptive names** for webforms (include conference name)
4. **Configure email handlers** in webform settings
5. **Test forms** before publishing
6. **Export data regularly** for backup

## Update Installation

To apply these changes:

```bash
# Clear cache
drush cr

# Run update hooks
drush updb -y

# Clear cache again
drush cr

# Check permissions
drush role:perm:add conference_admin 'manage assigned conference webforms'
drush role:perm:add conference_admin 'create webform'
drush role:perm:add conference_admin 'edit webform'
```

## Summary

✅ **Conference admins now use `/admin/webform`**
✅ **Full Drupal webform features available**
✅ **Access controlled by conference assignment**
✅ **Multi-admin support with proper isolation**
✅ **No custom routes needed**
✅ **Better maintainability and extensibility**

For questions or issues, contact the system administrator.
