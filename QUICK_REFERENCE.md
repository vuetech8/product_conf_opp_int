# Conference System - Quick Reference Card

## 🔑 Test Login Credentials

| Role | Username | Password | Dashboard |
|------|----------|----------|-----------|
| Admin | admin | (your admin password) | `/admin/conference` |
| Organizer | organizer_test | test123 | `/organizer/conference-dashboard` |
| Committee | committee_test | test123 | `/committee/conference-dashboard` |
| Reviewer | reviewer_test | test123 | `/reviewer/conference-dashboard` |
| Speaker | speaker_test | test123 | `/speaker/conference-dashboard` |
| Participant | participant_test | test123 | `/participant/conference-dashboard` |

## 📝 Webform URLs

| Webform | URL | Purpose |
|---------|-----|---------|
| Conference Registration | `/form/conference-registration` | Register for a conference |
| Abstract Submission | `/form/abstract-submission` | Submit presentation abstract |
| Payment Proof | `/form/payment-proof` | Upload payment receipt |
| Travel Request | `/form/travel-request` | Request travel/accommodation |

## 🎯 Important Admin URLs

```
Main Dashboard:       /admin/conference
User Guide:           /admin/conference/guide
Create Conference:    /node/add/conference
All Conferences:      /admin/content?type=conference
Manage Webforms:      /admin/structure/webform
View Submissions:     /admin/structure/webform/submissions/manage
User Management:      /admin/people
Permissions:          /admin/people/permissions
```

## 🧪 Test Conference

**Title:** International Conference on Advanced Computing 2025  
**URL:** `/node/439`

## ⚡ Quick Commands

```bash
# Clear cache
lando drush cr

# Generate admin login
lando drush uli --uri=https://conferenceweb11.lndo.site

# Generate user login
lando drush user:login --name=organizer_test --uri=https://conferenceweb11.lndo.site

# Check module status
lando drush pm:list --filter=avt_conference

# Create new user
lando drush user:create newuser --mail="user@example.com" --password="pass123"
lando drush user:role:add organizer newuser
lando drush user:unblock newuser
```

## 🔄 Participant Workflow

1. **View Conference** → `/node/439`
2. **Register** → `/form/conference-registration`
3. **Submit Abstract** → `/form/abstract-submission`
4. **Upload Payment** → `/form/payment-proof`
5. **Request Travel** → `/form/travel-request`
6. **Check Status** → `/participant/conference-dashboard`

## 📊 Dashboard Features

Each role dashboard shows:
- Assigned submissions/applications
- Webform listings
- Quick action buttons
- Statistics (admin only)

## 🔐 Permissions Granted

- **Organizer:** View/edit all submissions, manage conferences
- **Committee:** View/edit submissions, coordinate activities
- **Reviewer:** View/edit abstracts for review
- **Speaker:** View own presentations
- **Participant:** Create submissions, view own data

## 🎨 Content Types

- **Conference:** Main conference information
- **Conference Speaker:** Speaker profiles
- **Conference Committee:** Committee member profiles

## 💡 Pro Tips

- Use the User Guide at `/admin/conference/guide` for detailed setup instructions
- Clear cache after any configuration changes
- Test with different user roles to verify permissions
- Check webform settings for email notifications
- Review `/admin/reports/dblog` for any errors

---

**Need help?** Check `CONFERENCE_SYSTEM_SETUP_COMPLETE.md` for full documentation.
