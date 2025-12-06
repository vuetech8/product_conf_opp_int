# Role & Permission Checklist - Conference Management System

## Quick Reference Guide for System Administrators

---

## Conference Admin Role Requirements

### ✅ Core Setup (Automatic on Deployment)

When you run `drush updb -y`, these are **automatically configured**:

#### 1. Role Creation
- [x] `conference_admin` role created
- [x] Label: "Conference Admin"

#### 2. Admin Access Permissions
- [x] `access administration pages` - Required for `/admin/*` paths
- [x] `access toolbar` - Shows admin toolbar

#### 3. Conference Management Permissions
- [x] `access conference admin dashboard`
- [x] `manage assigned conference webforms`
- [x] `view assigned conference submissions`
- [x] `edit assigned conference submissions`
- [x] `delete assigned conference submissions`

#### 4. Webform Management Permissions (Admin-Level Access)
- [x] `administer webform` - Full webform administration access
- [x] `administer webform element access` - Control element-level access
- [x] `administer webform submission` - Full submission administration
- [x] `access webform overview` - See webform list
- [x] `access webform submission user` - Access submission UI
- [x] `access webform help` - Help pages
- [x] `create webform` - Create new webforms
- [x] `edit own webform` - Edit their webforms
- [x] `edit any webform` - Edit any webform
- [x] `delete own webform` - Delete their webforms
- [x] `delete any webform` - Delete any webform
- [x] `view any webform submission` - View all submissions
- [x] `edit any webform submission` - Edit submissions
- [x] `delete any webform submission` - Delete submissions

#### 5. Content Type Permissions
- [x] `create conference content`
- [x] `edit own conference content`
- [x] `delete own conference content`
- [x] `create conference_speaker content`
- [x] `edit own conference_speaker content`
- [x] `delete own conference_speaker content`
- [x] `create conference_committee content`
- [x] `edit own conference_committee content`
- [x] `delete own conference_committee content`

#### 6. General Permissions
- [x] `access content overview`
- [x] `access content`
- [x] `access user profiles`

---

## Manual Setup Required (One-Time Configuration)

### 1. Conference Content Type Field

**Field Name:** `field_assigned_conference_admins`

**Configuration:**
```
Field Type: Entity Reference
Target Type: User
Label: Assigned Conference Admins
Machine Name: field_assigned_conference_admins
Cardinality: Unlimited (multiple values)
Required: No
```

**How to Create:**

Via UI:
1. Go to `/admin/structure/types/manage/conference/fields`
2. Click "Add field"
3. Select "Reference" → "User"
4. Label: "Assigned Conference Admins"
5. Machine name: `field_assigned_conference_admins`
6. Allow unlimited values
7. Save

Via Drush:
```bash
drush field:create node.conference.field_assigned_conference_admins \
  --field-type=entity_reference \
  --field-label="Assigned Conference Admins" \
  --target-type=user \
  --cardinality=-1
```

**Verification:**
```bash
drush field:info node.conference | grep field_assigned_conference_admins
```

### 2. Assign Conference Admins to Conferences

**For Each Conference:**
1. Edit conference node
2. Find "Assigned Conference Admins" field
3. Search and select conference admin users
4. Save

**Result:** Selected users can manage that conference and its webforms

---

## Deployment Checklist

### Pre-Deployment
- [ ] Code committed to repository
- [ ] Database backup created
- [ ] Verified in staging environment
- [ ] Conference content type exists
- [ ] Reviewed documentation

### Deployment Steps
```bash
# 1. Pull latest code
git pull origin master

# 2. Run database updates (auto-applies permissions)
drush updb -y

# 3. Clear cache
drush cr

# 4. Verify installation
drush updb --show
```

### Post-Deployment Verification
- [ ] Role exists: `drush eval "print_r(\Drupal\user\Entity\Role::load('conference_admin'));"`
- [ ] Permissions granted (see list above)
- [ ] Field exists: `drush field:info node.conference | grep field_assigned_conference_admins`
- [ ] Test conference admin login
- [ ] Test webform access: `/admin/webform`
- [ ] Test webform creation
- [ ] Test conference assignment
- [ ] Test access control (different admins)

---

## User Management Checklist

### Creating New Conference Admin

**Step 1: Create User**
- [ ] Go to `/admin/people/create`
- [ ] Username: _____________
- [ ] Email: _____________
- [ ] Password: (generated or set)
- [ ] Check "Conference Admin" role
- [ ] Save

**Step 2: Assign to Conference(s)**
- [ ] Edit conference node(s)
- [ ] Add user to "Assigned Conference Admins" field
- [ ] Save each conference

**Step 3: Notify User**
- [ ] Send login credentials
- [ ] Share quick start guide: `QUICK_START_WEBFORM_MANAGEMENT.md`
- [ ] Provide conference assignment list
- [ ] Explain webform creation process

**Step 4: Verify Access**
- [ ] User can login
- [ ] User can access `/admin/webform`
- [ ] User sees only assigned conferences in dropdown
- [ ] User can create webforms
- [ ] User can manage submissions

---

## Permission Verification Commands

### Check Role Exists
```bash
drush eval "print_r(\Drupal\user\Entity\Role::load('conference_admin'));"
```

### List All Permissions
```bash
drush eval "print_r(\Drupal\user\Entity\Role::load('conference_admin')->getPermissions());"
```

### Count Permissions
```bash
drush eval "echo count(\Drupal\user\Entity\Role::load('conference_admin')->getPermissions());"
```
**Expected:** At least 30 permissions

### Check Specific Permission
```bash
drush eval "echo \Drupal\user\Entity\Role::load('conference_admin')->hasPermission('access administration pages') ? 'YES' : 'NO';"
```

### List Conference Admins
```bash
drush eval "\$users = \Drupal::entityTypeManager()->getStorage('user')->loadByProperties(['roles' => 'conference_admin']); foreach(\$users as \$u) { echo \$u->id() . ': ' . \$u->getDisplayName() . PHP_EOL; }"
```

### Check User's Assigned Conferences
```bash
# Replace USER_ID with actual user ID
drush eval "
\$conferences = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'conference']);
foreach (\$conferences as \$conf) {
  if (\$conf->hasField('field_assigned_conference_admins')) {
    \$admins = \$conf->get('field_assigned_conference_admins')->getValue();
    foreach (\$admins as \$admin) {
      if (\$admin['target_id'] == USER_ID) {
        echo \$conf->id() . ': ' . \$conf->getTitle() . PHP_EOL;
      }
    }
  }
}
"
```

---

## Troubleshooting Checklist

### Issue: Conference Admin Gets "Access Denied"

**Check:**
- [ ] User has `conference_admin` role
- [ ] Permission `access administration pages` is granted
- [ ] Permission `access webform overview` is granted
- [ ] Cache cleared: `drush cr`
- [ ] User is assigned to at least one conference
- [ ] Field `field_assigned_conference_admins` exists

**Fix:**
```bash
# Re-run update hook
drush eval "\Drupal::moduleHandler()->loadInclude('avt_conference', 'install'); avt_conference_update_9002();"
drush cr
```

### Issue: Can't See Webforms

**Check:**
- [ ] User has `access webform overview` permission
- [ ] User has `access administration pages` permission
- [ ] At least one webform is assigned to user's conference
- [ ] Webform has conference assigned in settings
- [ ] Cache cleared

**Fix:**
```bash
# Grant missing permissions
drush role:perm:add conference_admin 'access administration pages'
drush role:perm:add conference_admin 'access webform overview'
drush cr
```

### Issue: Can't Create Webforms

**Check:**
- [ ] User has `create webform` permission
- [ ] User has `access administration pages` permission
- [ ] Cache cleared

**Fix:**
```bash
drush role:perm:add conference_admin 'create webform'
drush cr
```

### Issue: Conference Assignment Dropdown Empty

**Check:**
- [ ] User is assigned to at least one conference
- [ ] Field `field_assigned_conference_admins` contains user
- [ ] Conference is published (status = 1)
- [ ] Cache cleared

**Verify:**
```bash
# Check user's conferences
drush eval "
\$user_id = YOUR_USER_ID;
\$conferences = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'conference', 'status' => 1]);
foreach (\$conferences as \$conf) {
  if (\$conf->hasField('field_assigned_conference_admins')) {
    \$admins = \$conf->get('field_assigned_conference_admins')->getValue();
    \$admin_ids = array_column(\$admins, 'target_id');
    if (in_array(\$user_id, \$admin_ids)) {
      echo 'Conference: ' . \$conf->getTitle() . ' (ID: ' . \$conf->id() . ')' . PHP_EOL;
    }
  }
}
"
```

---

## Quick Command Reference

### Grant All Permissions Manually
```bash
# If update hook fails, use this script
cd /path/to/drupal
./setup_conference_admin_permissions.sh
```

### Reset Role (Nuclear Option)
```bash
# Delete role
drush role:delete conference_admin

# Re-run update hook
drush updb -y

# Clear cache
drush cr
```

### Export Current Permissions
```bash
drush eval "print_r(\Drupal\user\Entity\Role::load('conference_admin')->getPermissions());" > current_permissions.txt
```

---

## Documentation Reference

| Document | Purpose |
|----------|---------|
| `DEPLOYMENT_GUIDE.md` | Production deployment steps |
| `CONFERENCE_USER_GUIDE.md` | Complete system guide |
| `QUICK_START_WEBFORM_MANAGEMENT.md` | User quick reference |
| `CONFERENCE_ADMIN_WEBFORM_MANAGEMENT.md` | Detailed webform guide |
| `CONFERENCE_WEBFORM_IMPLEMENTATION_SUMMARY.md` | Technical implementation |
| This file | Role/permission checklist |

---

## Permission Update History

**Version 1.0 (December 2025)**
- Initial conference admin role with basic permissions
- Dashboard access only

**Version 2.0 (December 2025)** ⭐ CURRENT
- Added `access administration pages` - Critical for admin path access
- Added `access toolbar` - Admin toolbar visibility
- Added webform management permissions (create, edit, delete)
- Added webform submission permissions (view, edit, delete)
- Added `access webform help` - Help page access
- Added `edit own webform` and `delete own webform` - Own webform management
- Implemented access control handler
- Added conference assignment system
- Multi-admin support with isolation

---

## Summary

✅ **Automatic Setup:** Run `drush updb -y` - All permissions granted automatically

✅ **Manual Setup:** Create `field_assigned_conference_admins` field (one-time)

✅ **Per-User Setup:** Assign conference admins to conferences via field

✅ **Testing:** Use verification commands to ensure proper configuration

✅ **Documentation:** Share appropriate guides with users

**Total Permissions Required:** 30+

**Deployment Time:** ~2 minutes (includes cache clear)

**Manual Configuration:** Minimal (only field creation if needed)
