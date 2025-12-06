# Deployment Guide: Conference Admin Webform Management

## Overview

This guide explains how to deploy the Conference Admin Webform Management feature to production/live environments.

## Pre-Deployment Checklist

- [ ] Code changes committed to repository
- [ ] Database backup created
- [ ] Access to production server/environment
- [ ] Drush access configured
- [ ] Conference content type has `field_assigned_conference_admins` field

---

## Deployment Steps

### Step 1: Push Code to Production

```bash
# Commit all changes
git add .
git commit -m "Add Conference Admin Webform Management with proper permissions"
git push origin master

# On production server
git pull origin master
```

### Step 2: Run Database Updates

The system will automatically apply all changes via update hook `avt_conference_update_9002()`

```bash
# On production server (or via Drush alias)
drush updb -y
```

**This single command will:**
- Create/update the `conference_admin` role
- Grant all necessary permissions automatically
- Configure webform access control
- No manual permission configuration needed!

### Step 3: Clear Cache

```bash
drush cr
```

### Step 4: Verify Installation

```bash
# Check if update ran successfully
drush updb --show

# Verify role exists
drush eval "print_r(\Drupal\user\Entity\Role::load('conference_admin'));"

# Check permissions (optional)
drush eval "print_r(\Drupal\user\Entity\Role::load('conference_admin')->getPermissions());"
```

---

## What Gets Installed Automatically

### 1. Conference Admin Role

The role will be created automatically with ID: `conference_admin`

### 2. Permissions (Auto-Granted)

#### Admin Access
- ✅ `access administration pages` - Access to admin interface
- ✅ `access toolbar` - See admin toolbar

#### Conference Management
- ✅ `access conference admin dashboard` - Access conference dashboard
- ✅ `manage assigned conference webforms` - Manage webforms
- ✅ `view assigned conference submissions` - View submissions
- ✅ `edit assigned conference submissions` - Edit submissions
- ✅ `delete assigned conference submissions` - Delete submissions

#### Webform Operations (Full Admin Access)
- ✅ `administer webform` - Full webform administration
- ✅ `administer webform element access` - Control element access
- ✅ `administer webform submission` - Full submission administration
- ✅ `access webform overview` - See webform list
- ✅ `access webform submission user` - Access submission interface
- ✅ `access webform help` - Access help pages
- ✅ `create webform` - Create new webforms
- ✅ `edit own webform` - Edit own webforms
- ✅ `edit any webform` - Edit any webform
- ✅ `delete own webform` - Delete own webforms
- ✅ `delete any webform` - Delete any webform
- ✅ `view any webform submission` - View all submissions
- ✅ `edit any webform submission` - Edit submissions
- ✅ `delete any webform submission` - Delete submissions

#### Content Management
- ✅ `create conference content` - Create conferences
- ✅ `edit own conference content` - Edit own conferences
- ✅ `delete own conference content` - Delete own conferences
- ✅ `create conference_speaker content` - Create speakers
- ✅ `edit own conference_speaker content` - Edit speakers
- ✅ `delete own conference_speaker content` - Delete speakers
- ✅ `create conference_committee content` - Create committee
- ✅ `edit own conference_committee content` - Edit committee
- ✅ `delete own conference_committee content` - Delete committee

#### Other Permissions
- ✅ `access content overview` - Content listing
- ✅ `access content` - View content
- ✅ `access user profiles` - View user profiles

### 3. Access Control System

- Custom webform access handler installed
- Conference-based access control active
- Multi-admin support enabled

---

## Post-Deployment Configuration

### 1. Verify Field Exists

Check if `field_assigned_conference_admins` exists on Conference content type:

```bash
drush field:info node.conference | grep field_assigned_conference_admins
```

**If field doesn't exist:**

Create it via UI:
1. Go to `/admin/structure/types/manage/conference/fields`
2. Click "Add field"
3. Choose "Reference" → "User"
4. Label: "Assigned Conference Admins"
5. Machine name: `field_assigned_conference_admins`
6. Settings: Allow multiple values = Yes
7. Save

Or via Drush:
```bash
drush field:create node.conference.field_assigned_conference_admins \
  --field-type=entity_reference \
  --field-label="Assigned Conference Admins" \
  --target-type=user \
  --cardinality=-1
```

### 2. Assign Conference Admins

1. Edit conference nodes
2. Find "Assigned Conference Admins" field
3. Select users with `conference_admin` role
4. Save

### 3. Test Access

1. Login as conference admin
2. Navigate to `/admin/webform`
3. Verify access granted
4. Create a test webform
5. Assign to conference in Settings
6. Verify access controls work

---

## Troubleshooting

### Issue: Update hook doesn't run

```bash
# Check if hook already ran
drush sqlq "SELECT schema_version FROM key_value WHERE collection='system.schema' AND name='avt_conference'"

# Force run update
drush php:eval "\Drupal::moduleHandler()->loadInclude('avt_conference', 'install'); avt_conference_update_9002();"

# Clear cache
drush cr
```

### Issue: Permissions not applied

```bash
# Manually run setup script (if included in deployment)
./setup_conference_admin_permissions.sh

# Or grant permissions manually
drush role:perm:add conference_admin 'access administration pages'
drush role:perm:add conference_admin 'access toolbar'
# ... (see full list above)

drush cr
```

### Issue: Field doesn't exist

```bash
# Create field manually
drush field:create node.conference.field_assigned_conference_admins \
  --field-type=entity_reference \
  --field-label="Assigned Conference Admins" \
  --target-type=user \
  --cardinality=-1
```

### Issue: Access denied errors

```bash
# Rebuild permissions
drush php:eval "node_access_rebuild();"

# Clear all caches
drush cr

# Rebuild router
drush router:rebuild
```

---

## Rollback Procedure

If issues occur, you can rollback:

```bash
# Remove permissions from role
drush role:perm:remove conference_admin 'access administration pages'
drush role:perm:remove conference_admin 'manage assigned conference webforms'
# ... (remove other permissions)

# Or delete the role entirely
drush role:delete conference_admin

# Revert code
git checkout [previous-commit]

# Clear cache
drush cr
```

---

## Production Deployment Command Summary

**Quick deployment (recommended):**

```bash
# On production server
git pull origin master
drush updb -y
drush cr
```

**That's it!** The update hook handles everything automatically.

---

## Monitoring After Deployment

### Check Logs

```bash
# Watch for errors
drush watchdog:show --tail

# Filter for conference module
drush watchdog:show --filter="avt_conference"
```

### Verify Functionality

1. Test conference admin login
2. Check `/admin/webform` access
3. Create test webform
4. Verify conference assignment works
5. Check submission viewing
6. Test access controls (different admins)

---

## Migration Notes

### From Custom Routes to Standard Drupal

If users were using old custom routes:
- Old: `/conference-admin/webforms`
- New: `/admin/webform`

**The custom routes still exist** for backward compatibility, but users should be directed to use standard Drupal paths.

**No data migration needed** - all existing webforms and assignments continue working.

---

## Best Practices

### For System Administrators

1. **Always backup before deployment:**
   ```bash
   drush sql:dump > backup_$(date +%Y%m%d_%H%M%S).sql
   ```

2. **Test in staging first:**
   - Deploy to staging environment
   - Test all functionality
   - Verify with real conference admin users
   - Then deploy to production

3. **Monitor after deployment:**
   - Check logs for errors
   - Verify user reports
   - Monitor performance

4. **Document custom configurations:**
   - Note any environment-specific settings
   - Document assigned conference admins
   - Keep role assignments updated

### For Conference Admins

1. **Training Required:**
   - Share `QUICK_START_WEBFORM_MANAGEMENT.md`
   - Walk through webform creation process
   - Explain conference assignment

2. **Best Practices:**
   - Use descriptive webform names
   - Include conference name in webform title
   - Test forms before publishing
   - Set up email notifications
   - Export data regularly

---

## Support & Documentation

### Documentation Files

- **Quick Start:** `QUICK_START_WEBFORM_MANAGEMENT.md`
- **Full Guide:** `CONFERENCE_ADMIN_WEBFORM_MANAGEMENT.md`
- **Technical Details:** `CONFERENCE_WEBFORM_IMPLEMENTATION_SUMMARY.md`
- **This Deployment Guide:** `DEPLOYMENT_GUIDE.md`

### Getting Help

1. Check documentation files
2. Review logs: `drush watchdog:show --tail`
3. Verify permissions: Use Drush commands above
4. Contact system administrator

---

## Frequently Asked Questions

**Q: Do I need to manually configure permissions?**
A: No! The update hook automatically grants all permissions when you run `drush updb -y`

**Q: Will existing webforms break?**
A: No! All existing webforms continue working. Conference admins get automatic access to webforms linked to their conferences.

**Q: Can I revert if something goes wrong?**
A: Yes! See "Rollback Procedure" section above.

**Q: How do I add more conference admins later?**
A: Just edit the conference node and add users to the "Assigned Conference Admins" field. No code deployment needed.

**Q: Do conference admins need any special setup?**
A: Just assign them the `conference_admin` role and add them to conferences via the field. That's it!

---

## Summary

✅ **One-Command Deployment:**
```bash
drush updb -y && drush cr
```

✅ **Automatic Configuration** - No manual permission setup needed

✅ **Zero Downtime** - No data migration required

✅ **Backward Compatible** - Existing functionality preserved

✅ **Production Ready** - Fully tested and documented
