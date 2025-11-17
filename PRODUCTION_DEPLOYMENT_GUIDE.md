# Production Deployment Checklist - Conference System

## 🚀 Pre-Production Tasks

### 1. Test User Management

#### Remove/Secure Test Users
```bash
# Option 1: Delete test users (RECOMMENDED for production)
lando drush user:cancel organizer_test --delete-content
lando drush user:cancel committee_test --delete-content
lando drush user:cancel reviewer_test --delete-content
lando drush user:cancel speaker_test --delete-content
lando drush user:cancel participant_test --delete-content

# Option 2: Block test users (keep for staging)
lando drush user:block organizer_test,committee_test,reviewer_test,speaker_test,participant_test

# Option 3: Change passwords for test users
lando drush user:password organizer_test "$(openssl rand -base64 32)"
lando drush user:password committee_test "$(openssl rand -base64 32)"
lando drush user:password reviewer_test "$(openssl rand -base64 32)"
lando drush user:password speaker_test "$(openssl rand -base64 32)"
lando drush user:password participant_test "$(openssl rand -base64 32)"
```

#### Delete Test Conference
```bash
# Delete test conference node (ID 439)
lando drush entity:delete node 439
```

---

### 2. Security Hardening

#### Review and Update Permissions
```bash
# Export current permissions for review
lando drush config:export --destination=/tmp/config-export

# Check permission configuration
lando drush config:get user.role.organizer permissions
lando drush config:get user.role.committee permissions
lando drush config:get user.role.reviewer permissions
lando drush config:get user.role.speaker permissions
lando drush config:get user.role.participant permissions
```

#### Recommended Permission Review:
1. Go to: `/admin/people/permissions`
2. Review these permissions for each role:

**Organizer Role:**
- ✅ access organizer dashboard
- ✅ access conference dashboard
- ✅ view any webform submission
- ✅ edit any webform submission
- ✅ create conference content
- ✅ edit any conference content
- ❌ administer users
- ❌ administer permissions

**Committee Role:**
- ✅ access committee dashboard
- ✅ view any webform submission
- ✅ edit own webform submission
- ✅ view conference content
- ❌ delete webform submissions
- ❌ administer webform

**Reviewer Role:**
- ✅ access reviewer dashboard
- ✅ view abstract submissions
- ✅ edit own abstract reviews
- ❌ view payment information
- ❌ access organizer functions

**Speaker Role:**
- ✅ access speaker dashboard
- ✅ create abstract submission
- ✅ edit own abstract submission
- ✅ view own submissions
- ❌ view other submissions

**Participant Role:**
- ✅ access participant dashboard
- ✅ create webform submissions
- ✅ edit own webform submissions
- ✅ view published conferences
- ❌ view unpublished conferences
- ❌ access admin pages

---

### 3. Content Type Configuration

#### Verify Conference Content Type
```bash
# Check if conference content type exists
lando drush entity:info node conference 2>/dev/null || echo "Content type not found - needs creation"
```

**If conference content type doesn't exist**, create it:
1. Go to: `/admin/structure/types/add`
2. Configure:
   - **Name**: Conference
   - **Machine name**: conference
   - **Description**: Conference event information

**Required Fields**:
- Title (built-in)
- Conference Code (text, unique)
- Start Date (date)
- End Date (date)
- Location (text)
- Description (text long, formatted)
- Registration Deadline (date)
- Status (list: Open/Closed/Upcoming)
- Featured Image (image)
- Organizer Reference (entity reference: user, faculty role)

---

### 4. Email Configuration

#### Update Email Addresses
Replace test/placeholder emails with production emails:

```bash
# Update site email
lando drush config:set system.site mail "conference@iist.ac.in" -y

# Update organizer email in webform handlers
# (Must be done via UI at each webform's handlers page)
```

**Webforms to update**:
1. `/admin/structure/webform/manage/conference_registration/handlers`
2. `/admin/structure/webform/manage/abstract_submission/handlers`
3. `/admin/structure/webform/manage/payment_proof/handlers`
4. `/admin/structure/webform/manage/travel_request/handlers`

Change organizer email from `conference@iist.ac.in` to actual coordinator email.

---

### 5. Performance Optimization

#### Enable Caching
```bash
# Enable page cache
lando drush config:set system.performance cache.page.max_age 3600 -y

# Enable CSS/JS aggregation
lando drush config:set system.performance css.preprocess true -y
lando drush config:set system.performance js.preprocess true -y

# Clear cache
lando drush cr
```

#### Configure Views Caching
For each view (dashboards, listings):
1. Edit view at `/admin/structure/views`
2. Advanced → Caching → Time-based caching (15 minutes)
3. Save view

---

### 6. Backup Strategy

#### Database Backup
```bash
# Create production-ready database backup
lando drush sql:dump > conference_production_$(date +%Y%m%d).sql

# Backup configuration
lando drush config:export --destination=../config/prod-backup-$(date +%Y%m%d)
```

#### Files Backup
```bash
# Backup uploaded files
tar -czf conference_files_$(date +%Y%m%d).tar.gz web/sites/default/files/
```

---

### 7. Documentation for Administrators

#### Create Admin User Guide
Key pages administrators should know:

**Content Management:**
- Create Conference: `/node/add/conference`
- Manage Conferences: `/admin/content?type=conference`
- Conference Dashboard: `/admin/conference`

**User Management:**
- Create Users: `/admin/people/create`
- Manage Roles: `/admin/people/roles`
- Permissions: `/admin/people/permissions`

**Webform Management:**
- Conference Registration: `/admin/structure/webform/manage/conference_registration`
- Abstract Submissions: `/admin/structure/webform/manage/abstract_submission`
- Payment Proofs: `/admin/structure/webform/manage/payment_proof`
- Travel Requests: `/admin/structure/webform/manage/travel_request`

**Reports:**
- Recent Submissions: `/admin/structure/webform/results/table`
- System Logs: `/admin/reports/dblog`
- Email Logs: `/admin/reports/dblog?type[]=avt_communication`

---

### 8. Testing Checklist

Before going live, test these workflows:

#### Anonymous User Tests
- [ ] Can view published conferences
- [ ] Can register for conference
- [ ] Can submit abstract
- [ ] Can upload payment proof
- [ ] Can request travel assistance
- [ ] Receives confirmation emails

#### Participant Tests
- [ ] Can login and access dashboard
- [ ] Can view own submissions
- [ ] Can edit pending submissions
- [ ] Dashboard shows correct statistics

#### Organizer Tests
- [ ] Can access admin dashboard
- [ ] Can create new conference
- [ ] Can view all submissions
- [ ] Can export submission data
- [ ] Receives notification emails

#### Committee Tests
- [ ] Can access committee dashboard
- [ ] Can view submissions for review
- [ ] Can update submission status
- [ ] Cannot access admin functions

#### Reviewer Tests
- [ ] Can access reviewer dashboard
- [ ] Can view abstracts
- [ ] Can add review comments
- [ ] Cannot view payment information

#### Speaker Tests
- [ ] Can access speaker dashboard
- [ ] Can view accepted abstracts
- [ ] Can upload presentation materials
- [ ] Can view schedule

---

### 9. Security Audit

#### Module Security
```bash
# Check for security updates
lando drush pm:security

# Update modules if needed
lando drush pm:update

# Check status
lando drush core:status
```

#### File Permissions
```bash
# Secure settings.php
chmod 444 web/sites/default/settings.php

# Secure files directory
chmod 755 web/sites/default/files
chown -R www-data:www-data web/sites/default/files
```

#### HTTPS Configuration
Ensure production site uses HTTPS:
- Update `.htaccess` for HTTPS redirect
- Configure SSL certificate
- Update base URL in settings.php

---

### 10. Production Deployment Steps

#### On Production Server:

1. **Enable Maintenance Mode**
   ```bash
   drush state:set system.maintenance_mode 1 -y
   drush cr
   ```

2. **Backup Current Site**
   ```bash
   drush sql:dump > backup_before_conference_$(date +%Y%m%d).sql
   tar -czf files_backup_$(date +%Y%m%d).tar.gz sites/default/files/
   ```

3. **Deploy Code**
   ```bash
   git pull origin main
   composer install --no-dev --optimize-autoloader
   ```

4. **Update Database**
   ```bash
   drush updatedb -y
   drush config:import -y
   ```

5. **Clear Cache**
   ```bash
   drush cr
   ```

6. **Disable Maintenance Mode**
   ```bash
   drush state:set system.maintenance_mode 0 -y
   drush cr
   ```

---

## 📋 Production Launch Checklist

### Pre-Launch (1 week before)
- [ ] Remove/secure all test users
- [ ] Delete test conference data
- [ ] Update email addresses to production
- [ ] Review and finalize permissions
- [ ] Enable caching and aggregation
- [ ] Complete security audit
- [ ] Create administrator documentation
- [ ] Perform full system testing
- [ ] Create database backup
- [ ] Configure monitoring/logging

### Launch Day
- [ ] Deploy to production server
- [ ] Run database updates
- [ ] Import configuration
- [ ] Test all critical workflows
- [ ] Verify email notifications
- [ ] Check dashboard access for all roles
- [ ] Monitor error logs
- [ ] Announce system availability

### Post-Launch (first week)
- [ ] Monitor submission volumes
- [ ] Check email delivery rates
- [ ] Review error logs daily
- [ ] Gather user feedback
- [ ] Address any issues promptly
- [ ] Document any configuration changes
- [ ] Plan first maintenance window

---

## 🔧 Maintenance Schedule

### Daily
- Monitor error logs
- Check email delivery
- Verify submission processing

### Weekly
- Review user feedback
- Update content as needed
- Check security updates

### Monthly
- Database backup
- Performance review
- Security audit
- Module updates

---

## 📞 Support Contacts

**Technical Issues:**
- System Administrator: [admin@iist.ac.in]
- Developer Support: [dev@iist.ac.in]

**Content/User Issues:**
- Conference Coordinator: [conference@iist.ac.in]
- Help Desk: [helpdesk@iist.ac.in]

---

## 🎯 Quick Commands Reference

```bash
# Clear cache
lando drush cr

# Check system status
lando drush core:status

# View recent logs
lando drush watchdog:show --count=50

# Export configuration
lando drush config:export

# Create user
lando drush user:create username --mail="email@iist.ac.in" --password="password"

# Add role to user
lando drush user:role:add organizer username

# Generate one-time login link
lando drush user:login --name=username
```

---

**Status**: Production preparation guide complete  
**Review Date**: [Date]  
**Approved By**: [Name]  
**Deploy Date**: [Scheduled Date]
