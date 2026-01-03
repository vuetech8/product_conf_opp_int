# AVT Faculty Sync API - Quick Setup Guide

## Step 1: Create Required User Fields

Before enabling the module, create these fields on the User entity:

### Via Drush (Recommended)
```bash
# Navigate to project directory
cd /Users/avt/Projects/Drupal/IIST/iist_internship

# Create fields
lando drush field:create user user field_full_name --field-label="Full Name" --field-type=string
lando drush field:create user user field_department_code --field-label="Department Code" --field-type=string
lando drush field:create user user field_department --field-label="Department" --field-type=string
lando drush field:create user user field_staff_code --field-label="Staff Code" --field-type=string
lando drush field:create user user field_force_password_change --field-label="Force Password Change" --field-type=boolean
```

### Via UI
1. Go to: `/admin/config/people/accounts/fields`
2. Click "Add field"
3. Create each field with these settings:

| Field Name | Label | Type |
|------------|-------|------|
| field_full_name | Full Name | Text (plain) |
| field_department_code | Department Code | Text (plain) |
| field_department | Department | Text (plain) |
| field_staff_code | Staff Code | Text (plain) |
| field_force_password_change | Force Password Change | Boolean |

## Step 2: Create Faculty Role

```bash
# Create faculty role
lando drush role:create faculty 'Faculty'
```

Or via UI:
1. Go to: `/admin/people/roles`
2. Click "Add role"
3. Role name: `faculty`
4. Label: `Faculty`

## Step 3: Enable Module

```bash
lando drush en avt_faculty_sync_api -y
lando drush cr
```

## Step 4: Run First Sync

1. Go to: `/admin/config/avt-internship/faculty-sync`
2. Click "👁️ Preview Data" to see what will be synced
3. Enable "Test Mode" for first run
4. Click "🔄 Start Sync"
5. Review results
6. Run again without test mode for actual sync

## Step 5: Verify

```bash
# Check created users
lando drush user:list --roles=faculty

# View logs
lando drush watchdog:show --type=avt_faculty_sync_api
```

## Common Commands

```bash
# Re-sync faculty data
# Just visit the sync page again and run sync

# View sync logs
lando drush watchdog:show --type=avt_faculty_sync_api

# List faculty users
lando drush user:list --roles=faculty

# Reset a faculty password
lando drush user:password username "newpassword"
```

## Troubleshooting

### "Field does not exist" error
Run Step 1 to create all required fields.

### "Permission denied"
Login as admin user or user with "administer site configuration" permission.

### API timeout
Reduce batch size in the form (try 10-15 for slow connections).

### Test Mode stuck
Clear session: `lando drush cache:clear session`

## Next Steps

After successful sync, faculty users can:
1. Login with their email username (part before @)
2. Default password: `Faculty@123`
3. They will be forced to change password on first login
4. Access faculty dashboard and submit internship topics
