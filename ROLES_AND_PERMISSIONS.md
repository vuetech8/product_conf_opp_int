# AVT Conference - Roles and Permissions Guide

## Overview
The AVT Conference Management System provides role-based dashboards for different user types. Each role has specific permissions and access to relevant features.

## Roles and Their Dashboards

### 1. Administrator Role
**Dashboard URL:** `/admin/conference`

**Description:** Full system access for managing all aspects of the conference system.

**Permissions Required:**
- `administer content`
- `access admin dashboard`
- `administer site configuration`

**Dashboard Features:**
- System overview and statistics
- Quick actions (create conferences, speakers, committee members)
- System status monitoring
- Recent activity tracking
- Full conference statistics
- Access to all administrative tools

**Key Responsibilities:**
- Create and manage content types
- Configure webforms
- Manage system settings
- Oversee all conferences
- User and role management

---

### 2. Organizer Role
**Dashboard URL:** `/organizer/conference-dashboard`

**Description:** Manage specific conferences, coordinate logistics, and oversee registrations.

**Permissions Required:**
- `access organizer dashboard`
- `access conference dashboard`

**Dashboard Features:**
- Conference management overview
- Registration monitoring
- Participant lists
- Speaker coordination
- Schedule management
- Venue and logistics tracking

**Key Responsibilities:**
- Coordinate conference logistics
- Monitor registrations and attendance
- Manage conference schedules
- Coordinate with speakers and committee
- Handle participant communications

**Routes:**
- `/organizer/conference-dashboard` - Main dashboard
- `/organizer/conferences` - Manage conferences
- `/organizer/webform/{webform_id}/submissions` - View registrations
- `/organizer/conference/{submission_id}` - Conference details

---

### 3. Committee Role
**Dashboard URL:** `/committee/conference-dashboard`

**Description:** Review submissions, manage committee responsibilities, and coordinate reviews.

**Permissions Required:**
- `access committee dashboard`
- `access conference dashboard`

**Dashboard Features:**
- Accessible webforms for review
- Submission management
- Review statistics
- Committee tasks overview
- Decision tracking

**Key Responsibilities:**
- Review abstract submissions
- Evaluate registrations (if applicable)
- Provide feedback and recommendations
- Coordinate with other committee members
- Track review progress

**Routes:**
- `/committee/conference-dashboard` - Main dashboard
- `/committee/webforms` - Accessible webforms
- `/committee/webform/{webform_id}/submissions` - Review submissions
- `/committee/review/{submission_id}` - Individual review

---

### 4. Reviewer Role
**Dashboard URL:** `/reviewer/conference-dashboard`

**Description:** Review and evaluate abstract submissions and papers.

**Permissions Required:**
- `access reviewer dashboard`
- `access conference dashboard`

**Dashboard Features:**
- Abstracts assigned for review
- Review submission interface
- Review status tracking
- Scoring and feedback tools
- Review history

**Key Responsibilities:**
- Review assigned abstracts/papers
- Provide detailed feedback
- Score submissions
- Make acceptance recommendations
- Meet review deadlines

**Routes:**
- `/reviewer/conference-dashboard` - Main dashboard
- `/reviewer/abstracts` - Abstracts to review
- `/reviewer/webform/{webform_id}/submissions` - Review abstracts
- `/reviewer/review/{submission_id}` - Abstract review interface

---

### 5. Speaker Role
**Dashboard URL:** `/speaker/conference-dashboard`

**Description:** Manage speaker profile, presentations, and conference participation.

**Permissions Required:**
- `access speaker dashboard`
- `access conference dashboard`

**Dashboard Features:**
- Speaker profile management
- Presentation scheduling
- Conference information
- Material upload
- Session details

**Key Responsibilities:**
- Maintain speaker profile and bio
- Submit presentation details
- Upload presentation materials
- Manage session information
- Coordinate with organizers

**Routes:**
- `/speaker/conference-dashboard` - Main dashboard
- `/speaker/presentations` - Manage presentations
- `/speaker/webform/{webform_id}/submissions` - View submissions
- `/speaker/profile/{submission_id}` - Manage profile

---

### 6. Participant Role
**Dashboard URL:** `/participant/conference-dashboard`

**Description:** View registration details, conference information, and personal profile.

**Permissions Required:**
- `access participant dashboard`
- `access conference dashboard`

**Dashboard Features:**
- Registration status
- Conference schedule
- Personal profile
- Payment information
- Travel and accommodation details

**Key Responsibilities:**
- Complete registration
- Update personal information
- View conference schedule
- Access conference materials
- Manage travel arrangements

**Routes:**
- `/participant/conference-dashboard` - Main dashboard
- `/participant/registrations` - My registrations
- `/participant/webform/{webform_id}/submissions` - Registration details
- `/participant/profile/{submission_id}` - My profile

---

## Permission Configuration

### Creating Permissions

Go to `/admin/people/permissions` and add these custom permissions:

```yaml
# Add to avt_conference.permissions.yml

access admin dashboard:
  title: 'Access admin dashboard'
  description: 'Allows access to the conference admin dashboard'

access organizer dashboard:
  title: 'Access organizer dashboard'
  description: 'Allows access to the conference organizer dashboard'

access committee dashboard:
  title: 'Access committee dashboard'
  description: 'Allows access to the committee dashboard'

access reviewer dashboard:
  title: 'Access reviewer dashboard'
  description: 'Allows access to the reviewer dashboard'

access speaker dashboard:
  title: 'Access speaker dashboard'
  description: 'Allows access to the speaker dashboard'

access participant dashboard:
  title: 'Access participant dashboard'
  description: 'Allows access to the participant dashboard'

access conference dashboard:
  title: 'Access conference dashboard'
  description: 'Allows access to general conference features'
```

### Role Assignment Matrix

| Permission | Admin | Organizer | Committee | Reviewer | Speaker | Participant |
|-----------|-------|-----------|-----------|----------|---------|-------------|
| administer content | ✓ | | | | | |
| administer site configuration | ✓ | | | | | |
| access admin dashboard | ✓ | | | | | |
| access organizer dashboard | | ✓ | | | | |
| access committee dashboard | | | ✓ | | | |
| access reviewer dashboard | | | | ✓ | | |
| access speaker dashboard | | | | | ✓ | |
| access participant dashboard | | | | | | ✓ |
| access conference dashboard | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

---

## Setup Instructions

### Step 1: Create Roles

Go to `/admin/people/roles` and create:

1. **organizer** - Conference Organizer
2. **committee** - Committee Member
3. **reviewer** - Abstract Reviewer
4. **speaker** - Conference Speaker
5. **participant** - Conference Participant

### Step 2: Assign Permissions

For each role, assign the appropriate permissions from the matrix above.

### Step 3: Configure Webforms

For each webform:
1. Go to webform settings → Access
2. Configure "View any submission" permissions
3. Assign to appropriate roles (committee, reviewer, organizer)

### Step 4: Test Dashboards

Login as each role and verify dashboard access:
- Admin: `/admin/conference`
- Organizer: `/organizer/conference-dashboard`
- Committee: `/committee/conference-dashboard`
- Reviewer: `/reviewer/conference-dashboard`
- Speaker: `/speaker/conference-dashboard`
- Participant: `/participant/conference-dashboard`

---

## Dashboard Features Comparison

| Feature | Admin | Organizer | Committee | Reviewer | Speaker | Participant |
|---------|-------|-----------|-----------|----------|---------|-------------|
| System Overview | ✓ | | | | | |
| Create Conferences | ✓ | ✓ | | | | |
| Manage Speakers | ✓ | ✓ | | | | |
| Review Abstracts | ✓ | ✓ | ✓ | ✓ | | |
| View Registrations | ✓ | ✓ | | | | |
| Manage Profile | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Submit Presentations | | | | | ✓ | |
| Register for Conference | | | | | | ✓ |
| View Statistics | ✓ | ✓ | ✓ | | | |

---

## URL Structure Summary

### Administrative URLs
```
/admin/conference                  - Admin dashboard
/admin/conference/overview         - System overview
/admin/conference/guide            - User guide
/admin/conference/content-types    - Content type generator
/admin/conference/webforms         - Webform generator
```

### Role-Based Dashboard URLs
```
/organizer/conference-dashboard    - Organizer dashboard
/committee/conference-dashboard    - Committee dashboard
/reviewer/conference-dashboard     - Reviewer dashboard
/speaker/conference-dashboard      - Speaker dashboard
/participant/conference-dashboard  - Participant dashboard
```

### Public Conference URLs
```
/conference/dashboard              - General conference dashboard
/conference/{nid}/dashboard        - Specific conference dashboard
/conference/{nid}/register         - Conference registration
/conference/{nid}/abstract         - Abstract submission
/conference/{nid}/travel           - Travel arrangements
```

---

## Troubleshooting

### Dashboard Not Accessible

**Issue:** User cannot access their dashboard

**Solutions:**
1. Verify user has the correct role assigned
2. Check permission configuration
3. Clear cache: `drush cr`
4. Verify routing file is correct

### Webforms Not Showing

**Issue:** Webforms not appearing in dashboard

**Solutions:**
1. Check webform access settings
2. Verify webform has proper access rules configured
3. Ensure user has "view any submission" permission for the webform
4. Check webform is published and active

### Permission Denied Errors

**Issue:** Access denied when trying to access dashboard

**Solutions:**
1. Check user role assignment: `/admin/people`
2. Verify permissions: `/admin/people/permissions`
3. Check module is enabled: `drush en avt_conference`
4. Clear cache: `drush cr`

---

## Best Practices

### Role Assignment
- Assign only necessary roles to users
- Use role hierarchy appropriately
- Regular audit of user roles and permissions

### Webform Configuration
- Configure access rules explicitly
- Use role-based access for sensitive forms
- Document access requirements

### Dashboard Customization
- Customize dashboard content per role needs
- Add role-specific quick actions
- Display relevant statistics only

### Security
- Regularly review permissions
- Use strong access controls on webforms
- Monitor dashboard access logs
- Implement proper data privacy measures

---

## Future Enhancements

Potential additions to role-based dashboards:

1. **Notification System**
   - Role-specific notifications
   - Email alerts for dashboard activities
   - Real-time updates

2. **Advanced Analytics**
   - Role-specific reports
   - Data visualization
   - Export capabilities

3. **Collaboration Tools**
   - Inter-role messaging
   - Task assignment
   - Comment threads

4. **Mobile Optimization**
   - Responsive dashboard design
   - Mobile app integration
   - Push notifications

---

## Support

For issues or questions:
- User Guide: `/admin/conference/guide`
- System Overview: `/admin/conference/overview`
- Documentation: See module README files

**Last Updated:** November 17, 2025
**Module Version:** 1.0.0
