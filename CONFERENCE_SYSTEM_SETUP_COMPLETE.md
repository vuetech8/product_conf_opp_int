# Conference Management System - Complete Setup Guide

## ✅ System Setup Complete!

### Date: November 17, 2025
### Module: avt_conference v1.0.0

---

## 📋 What's Been Configured

### 1. User Roles Created
Five conference-specific roles have been created with appropriate permissions:

| Role | Machine Name | Dashboard Access | Description |
|------|-------------|-----------------|-------------|
| **Conference Organizer** | `organizer` | `/organizer/conference-dashboard` | Manages conferences, reviews all submissions |
| **Conference Committee** | `committee` | `/committee/conference-dashboard` | Reviews submissions, manages participants |
| **Conference Reviewer** | `reviewer` | `/reviewer/conference-dashboard` | Reviews abstracts and submissions |
| **Conference Speaker** | `speaker` | `/speaker/conference-dashboard` | Manages own presentations |
| **Conference Participant** | `participant` | `/participant/conference-dashboard` | Registers and submits to conferences |

### 2. Webforms Created

Four essential webforms for conference management:

#### 🎫 Conference Registration (`conference_registration`)
**URL:** `/form/conference-registration`

**Fields:**
- Personal Information (name, email, phone, organization)
- Conference selection (entity reference)
- Registration type (early bird, regular, student, virtual)
- Attendance type (in-person, virtual, hybrid)
- Dietary requirements
- Special requirements
- How did you hear about us

**Access:**
- Create: Anonymous & Authenticated users
- View submissions: Admin, Organizer, Committee
- Edit submissions: Admin, Organizer

---

#### 📄 Abstract Submission (`abstract_submission`)
**URL:** `/form/abstract-submission`

**Fields:**
- Presenting author information
- Co-authors list
- Conference selection
- Abstract title & text (max 300 words)
- Keywords
- Presentation type (oral, poster, workshop, panel)
- Track/topic area
- File uploads (abstract PDF, supporting materials)
- AV requirements
- Special requirements

**Access:**
- Create: Anonymous & Authenticated users
- View submissions: Admin, Organizer, Committee, Reviewer
- Edit submissions: Admin, Organizer, Reviewer

---

#### 💳 Payment Proof Upload (`payment_proof`)
**URL:** `/form/payment-proof`

**Fields:**
- Participant information
- Conference selection
- Registration ID
- Payment method
- Transaction ID / Reference number
- Payment amount & currency
- Payment date
- Receipt upload (PDF, JPG, PNG)
- Bank details (optional)
- Remarks

**Access:**
- Create: Anonymous & Authenticated users
- View submissions: Admin, Organizer, Committee
- Edit submissions: Admin, Organizer

---

#### ✈️ Travel Request (`travel_request`)
**URL:** `/form/travel-request`

**Fields:**
- Participant information
- Conference & registration ID
- Arrival/departure details
- Mode of travel
- Accommodation requirements
- Check-in/check-out dates
- Roommate preferences
- Dietary & accessibility requirements
- Airport pickup
- Visa assistance
- Emergency contact

**Access:**
- Create: Anonymous & Authenticated users
- View submissions: Admin, Organizer, Committee
- Edit submissions: Admin, Organizer

---

## 🧪 Test Users & Credentials

Five test users have been created for testing each role:

| Username | Email | Password | Role | Dashboard URL |
|----------|-------|----------|------|---------------|
| `organizer_test` | organizer@test.com | test123 | Organizer | `/organizer/conference-dashboard` |
| `committee_test` | committee@test.com | test123 | Committee | `/committee/conference-dashboard` |
| `reviewer_test` | reviewer@test.com | test123 | Reviewer | `/reviewer/conference-dashboard` |
| `speaker_test` | speaker@test.com | test123 | Speaker | `/speaker/conference-dashboard` |
| `participant_test` | participant@test.com | test123 | Participant | `/participant/conference-dashboard` |

### Quick Login Links
Generate one-time login links:
```bash
lando drush user:login --name=organizer_test --uri=https://conferenceweb11.lndo.site
lando drush user:login --name=committee_test --uri=https://conferenceweb11.lndo.site
lando drush user:login --name=reviewer_test --uri=https://conferenceweb11.lndo.site
lando drush user:login --name=speaker_test --uri=https://conferenceweb11.lndo.site
lando drush user:login --name=participant_test --uri=https://conferenceweb11.lndo.site
```

---

## 🎯 Test Conference Created

**Conference:** International Conference on Advanced Computing 2025  
**Node ID:** 439  
**URL:** `/node/439`

---

## 🚀 Admin Dashboard

The admin dashboard has been configured to show:

- **Quick Actions:** Add conference, view all conferences, manage webforms
- **Conference Management:** Create/manage conferences, speakers, committee
- **Registration & Submissions:** View all registrations, abstracts, payments, travel requests
- **Statistics:** Real-time counts of conferences, registrations, abstracts, speakers, payments
- **User Management:** Manage users and permissions

**Access:** `/admin/conference`

---

## 📊 System Statistics Tracked

The dashboard displays:
- Total Conferences
- Active Conferences
- Total Registrations
- Abstract Submissions
- Total Speakers
- Pending Payments

---

## 🔐 Permissions Summary

### Dashboard Permissions
All roles have been granted access to their respective dashboards:
- `access organizer dashboard` → Organizer role
- `access committee dashboard` → Committee role
- `access reviewer dashboard` → Reviewer role
- `access speaker dashboard` → Speaker role
- `access participant dashboard` → Participant role
- `access conference dashboard` → All conference roles

### Webform Permissions
Configured in each webform's access settings (see webform details above).

---

## 🧪 Testing Workflow

### For Participants:
1. Browse conferences: `/node/439` (or any conference node)
2. Register: `/form/conference-registration`
3. Submit abstract: `/form/abstract-submission`
4. Upload payment proof: `/form/payment-proof`
5. Request travel: `/form/travel-request`
6. View own submissions: `/participant/conference-dashboard`

### For Organizers:
1. Login as organizer
2. Create new conference: `/node/add/conference`
3. View all submissions: Dashboard links
4. Manage registrations, abstracts, payments

### For Reviewers:
1. Login as reviewer
2. View assigned abstracts
3. Review and provide feedback

### For Committee:
1. Login as committee member
2. View all submissions
3. Coordinate with organizers

### For Speakers:
1. Login as speaker
2. View own presentations
3. Update presentation details

---

## 📁 Important URLs

| Resource | URL |
|----------|-----|
| Admin Dashboard | `/admin/conference` |
| User Guide | `/admin/conference/guide` |
| Add Conference | `/node/add/conference` |
| All Conferences | `/admin/content?type=conference` |
| Manage Speakers | `/admin/content?type=conference_speaker` |
| Manage Committee | `/admin/content?type=conference_committee` |
| All Webforms | `/admin/structure/webform` |
| Webform Submissions | `/admin/structure/webform/submissions/manage` |
| User Management | `/admin/people` |
| Roles & Permissions | `/admin/people/roles` |
| Permissions | `/admin/people/permissions` |

---

## 🔧 Drush Commands

### Generate Login Links
```bash
# Admin login
lando drush uli --uri=https://conferenceweb11.lndo.site

# Specific user login
lando drush user:login --name=USERNAME --uri=https://conferenceweb11.lndo.site
```

### Clear Cache
```bash
lando drush cr
```

### Create New User
```bash
lando drush user:create USERNAME --mail="email@example.com" --password="PASSWORD"
lando drush user:role:add ROLE USERNAME
lando drush user:unblock USERNAME
```

### Export Webform
```bash
lando drush webform:export WEBFORM_ID
```

---

## 🎨 Module Structure

```
avt_conference/
├── src/
│   └── Controller/
│       ├── ConferenceAdminController.php     # Main admin dashboard
│       ├── CommitteeDashboardController.php  # Committee dashboard
│       ├── OrganizerDashboardController.php  # Organizer dashboard
│       ├── ReviewerDashboardController.php   # Reviewer dashboard
│       ├── SpeakerDashboardController.php    # Speaker dashboard
│       ├── ParticipantDashboardController.php # Participant dashboard
│       └── ConferenceGuideController.php     # User guide
├── avt_conference.info.yml               # Module definition
├── avt_conference.routing.yml            # Routes (31+ routes)
├── avt_conference.permissions.yml        # 7 custom permissions
├── avt_conference.module                 # Module hooks
└── config/
    └── sync/
        ├── webform.webform.conference_registration.yml
        ├── webform.webform.abstract_submission.yml
        ├── webform.webform.payment_proof.yml
        └── webform.webform.travel_request.yml
```

---

## 📈 Next Steps

1. **Test the participant flow:** Complete a full registration → abstract → payment workflow
2. **Customize webforms:** Add/modify fields based on specific conference needs
3. **Configure email notifications:** Set up automated emails for form submissions
4. **Create views:** Build custom views for displaying conferences, speakers, etc.
5. **Add payment integration:** Integrate with payment gateways if needed
6. **Set up content moderation:** Configure workflow states for abstracts
7. **Add user profiles:** Extend user profiles with additional fields
8. **Configure menus:** Add conference links to main navigation

---

## 🐛 Troubleshooting

### Routes not appearing?
```bash
lando drush cr
```

### Webforms not showing?
Check at: `/admin/structure/webform`

### Permission denied?
Check role permissions at: `/admin/people/permissions`

### Can't access dashboard?
Verify user has the appropriate role and permission.

---

## 📞 Support

For issues or questions:
- Check the User Guide: `/admin/conference/guide`
- Review permissions: `/admin/people/permissions`
- Check module status: `lando drush pm:list --filter=avt_conference`
- Clear cache: `lando drush cr`

---

## ✅ Checklist

- [x] Module enabled
- [x] 5 user roles created
- [x] Dashboard permissions assigned
- [x] 4 webforms created (registration, abstract, payment, travel)
- [x] Webform permissions configured
- [x] Test conference created
- [x] 5 test users created
- [x] Admin dashboard configured
- [ ] Test complete participant workflow
- [ ] Configure email notifications
- [ ] Customize for production use

---

**Setup Complete!** 🎉

The Conference Management System is now fully configured and ready for testing.
