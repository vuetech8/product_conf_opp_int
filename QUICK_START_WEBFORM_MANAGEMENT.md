# Quick Start Guide: Conference Admin Webform Management

## For Site Administrators

### Setup (One Time)

1. **Run Setup Script:**
   ```bash
   cd /path/to/iist_conference
   ./setup_conference_admin_permissions.sh
   ```

2. **Verify Conference Field:**
   - Ensure `field_assigned_conference_admins` exists on Conference content type
   - Type: Entity Reference (User)
   - Multiple values: Yes

3. **Assign Conference Admins:**
   - Edit conference node
   - Select users in "Assigned Conference Admins" field
   - Save

That's it! Conference admins can now manage webforms.

---

## For Conference Admins

### Creating a Webform

1. Go to **Dashboard** → **Manage Webforms**
   (Or navigate to `/admin/webform`)

2. Click **"+ Add webform"**

3. Fill in:
   - **Webform title**: E.g., "Conference 2024 Registration"
   - **Description**: Brief description

4. Click **"Save"**

5. **Build Your Form:**
   - Click **"Build"** tab
   - Add elements (Text, Email, Select, etc.)
   - Configure each element
   - Save

6. **Assign to Conference:**
   - Click **"Settings"** tab
   - Find **"Conference Assignment"** section
   - Select your conference from dropdown
   - Click **"Save"**

Done! Your webform is ready.

### Viewing Submissions

1. Go to `/admin/webform`
2. Find your webform
3. Click **"Results"** → **"Submissions"**
4. View, edit, or delete submissions
5. Export data if needed

### Editing a Webform

1. Go to `/admin/webform`
2. Find your webform
3. Click **"Build"** to edit form elements
4. Click **"Settings"** to change configuration
5. Click **"Results"** to manage submissions

### Common Tasks

#### Set Open/Close Dates:
1. Edit webform → **Settings** tab
2. Find **"Scheduling"** section
3. Set open/close dates
4. Save

#### Add Email Notifications:
1. Edit webform → **Emails/Handlers** tab
2. Click **"+ Add email"**
3. Configure recipient, subject, message
4. Save

#### Export Submissions:
1. Go to webform **Results** tab
2. Click **"Download"**
3. Choose format (Excel, CSV)
4. Click **"Download"**

---

## Quick Reference

### Important URLs

| Task | URL |
|------|-----|
| Dashboard | `/conference-admin/dashboard` |
| Manage Webforms | `/admin/webform` |
| Manage Conferences | `/conference-admin/conferences` |
| Manage Speakers | `/conference-admin/speakers` |
| Manage Committee | `/conference-admin/committee` |

### Permissions

Conference admins can:
- ✅ Create webforms for their conferences
- ✅ Edit webforms assigned to their conferences
- ✅ View all submissions from their webforms
- ✅ Edit/delete submissions
- ✅ Export submission data
- ✅ Configure email handlers
- ✅ Set up conditional logic
- ❌ Access other admins' webforms
- ❌ Manage webforms not assigned to their conferences

### Access Rules

- **Admin (UID 1)**: Full access to everything
- **Conference Admin**: Access only to assigned conferences and their webforms
- **Multiple Conference Admins**: Each sees only their own conferences

---

## Troubleshooting

### Can't access /admin/structure/webform?
```bash
# Run setup script
./setup_conference_admin_permissions.sh
```

### Can't see webforms?
- Verify you're assigned to at least one conference
- Check conference has webforms linked to it
- Clear cache: `lando drush cr`

### Access denied when editing webform?
- Verify webform is assigned to your conference
- Check "Conference Assignment" in webform settings
- Contact site administrator

### Conference dropdown is empty?
- No conferences assigned to you
- Contact site administrator
- Verify you have Conference Admin role

---

## Support

📖 **Full Documentation**: `CONFERENCE_ADMIN_WEBFORM_MANAGEMENT.md`

📊 **Implementation Details**: `CONFERENCE_WEBFORM_IMPLEMENTATION_SUMMARY.md`

🔧 **Setup Script**: `./setup_conference_admin_permissions.sh`

---

## Tips

💡 **Use descriptive names**: Include conference name in webform title (e.g., "IIST 2024 Registration")

💡 **Test first**: Always test your webform before publishing

💡 **Set limits**: Use submission limits if needed

💡 **Email notifications**: Set up confirmation emails for users

💡 **Export regularly**: Export data periodically for backup

💡 **Use conditional logic**: Show/hide fields based on user responses

💡 **Add help text**: Use descriptions to help users fill forms correctly
