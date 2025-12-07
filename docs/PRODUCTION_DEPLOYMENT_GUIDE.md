# Production Deployment Guide - Offer Letter System

## 📋 Pre-Deployment Checklist

### 1. Environment Verification
- [ ] Drupal 9/10 installed and running
- [ ] PHP 7.4+ or 8.0+
- [ ] MySQL/MariaDB database
- [ ] Sufficient disk space (1GB+ recommended)
- [ ] SMTP server configured
- [ ] SSL certificate installed (HTTPS required)

### 2. Module Dependencies
- [ ] `entity_print` module installed (v2.18.0+)
- [ ] `dompdf` library installed (v2.0.8+)
- [ ] `webform` module installed and configured
- [ ] All dependencies resolved via Composer

### 3. System Requirements
- [ ] PHP extensions: `gd`, `mbstring`, `dom`, `zip`
- [ ] Write permissions on `/sites/default/files/`
- [ ] Cron configured and running
- [ ] Mail system tested and working

---

## 🚀 Deployment Steps

### Step 1: Code Deployment

#### Option A: Direct File Copy (Development to Production)
```bash
# On production server
cd /path/to/drupal/web/modules/custom/

# Backup existing module (if updating)
mv avt_internship avt_internship.backup.$(date +%Y%m%d)

# Copy new module files
cp -r /path/to/development/avt_internship ./

# Set correct permissions
chown -R www-data:www-data avt_internship
chmod -R 755 avt_internship
```

#### Option B: Git Deployment (Recommended)
```bash
# On production server
cd /path/to/drupal
git pull origin master

# Or specific branch
git checkout production
git pull origin production
```

### Step 2: Composer Dependencies
```bash
cd /path/to/drupal

# Install/update dependencies
composer require drupal/entity_print:^2.18
composer require dompdf/dompdf:^2.0

# Alternative: Install from composer.json
composer install --no-dev --optimize-autoloader
```

### Step 3: Database Updates
```bash
# Clear cache first
drush cr

# Run database updates
drush updatedb -y

# This will execute:
# - avt_internship_update_9002() (creates tables)
# - Any other pending updates

# Verify tables created
drush sqlq "SHOW TABLES LIKE 'avt_internship_%'"
# Expected output:
# avt_internship_documents
# avt_internship_offer_tracking
# avt_internship_reference_approvals
```

### Step 4: Enable Required Modules
```bash
# Enable Entity Print
drush en entity_print -y

# Clear cache
drush cr

# Verify module enabled
drush pm:list --status=enabled | grep entity_print
```

### Step 5: File Directory Setup
```bash
cd /path/to/drupal/web/sites/default/files/

# Create directories
mkdir -p offer_letters
mkdir -p offer_signatures
mkdir -p certificates

# Set permissions
chmod 775 offer_letters
chmod 775 offer_signatures
chmod 775 certificates

# Set ownership
chown -R www-data:www-data offer_letters
chown -R www-data:www-data offer_signatures
chown -R www-data:www-data certificates

# Verify
ls -la | grep -E 'offer|certificate'
```

### Step 6: Configuration Import

#### Import Default Configuration
```bash
# The module's config will be imported automatically on install
# But you can manually import if needed:

drush config:import --partial --source=/path/to/avt_internship/config/install/

# Verify configuration imported
drush config:get avt_internship.offer_letter_settings
```

#### Configure Settings via UI
1. Navigate to `/admin/internship/offer-settings`
2. Review and update all settings:
   - **Email Settings**: Update sender email and name
   - **Expiry Settings**: Confirm default expiry days (15)
   - **Resend Settings**: Set max resend limit (3)
   - **Reminder Settings**: Enable reminders, set schedule
   - **PDF Settings**: Update signatory name and title
   - **Security Settings**: Confirm token length (64)
   - **Notification Settings**: Add admin notification emails
3. Click "Save configuration"

### Step 7: Permissions Configuration
```bash
# Grant permissions via Drush
drush role:perm:add dean_sa 'access internship dashboard'
drush role:perm:add dean_sa 'manage internship settings'
drush role:perm:add faculty 'access internship dashboard'

# Or via UI: /admin/people/permissions
```

### Step 8: Test Email Configuration
```bash
# Test email sending
drush php:eval "
  \$mailManager = \Drupal::service('plugin.manager.mail');
  \$result = \$mailManager->mail('avt_internship', 'test', 'admin@iist.ac.in', 'en', [
    'subject' => 'Test Email',
    'body' => ['Test message from IIST']
  ]);
  print_r(\$result);
"

# Expected: Array with 'result' => TRUE
```

### Step 9: Cron Configuration

#### Option A: Drupal Cron (Recommended)
```bash
# Enable Drupal cron
drush cron

# Verify cron runs
drush core:cron

# Check last cron run
drush state:get system.cron_last
```

#### Option B: Server Cron Job
```bash
# Add to crontab
sudo crontab -e -u www-data

# Add this line (runs every hour):
0 * * * * /usr/bin/drush -r /path/to/drupal cron > /dev/null 2>&1

# Or via wget/curl:
0 * * * * wget -O - -q -t 1 https://your-site.com/cron/YOUR_CRON_KEY
```

#### Verify Cron Frequency
```bash
# Check cron frequency setting
drush config:get avt_internship.offer_letter_settings cron_frequency
# Expected: 21600 (6 hours in seconds)
```

### Step 10: Cache Clear & Final Verification
```bash
# Clear all caches
drush cr

# Rebuild cache
drush cache:rebuild

# Verify routes registered
drush route | grep offer

# Expected routes:
# avt_internship.generate_offer_letter
# avt_internship.send_offer_letter
# avt_internship.offer_acceptance
# ... (20+ routes)
```

---

## 🔐 Security Hardening

### 1. File Permissions
```bash
# Secure configuration files
chmod 444 /path/to/drupal/web/sites/default/settings.php
chmod 444 /path/to/drupal/web/sites/default/settings.local.php

# Secure module files
chmod -R 755 /path/to/drupal/web/modules/custom/avt_internship
chmod 644 /path/to/drupal/web/modules/custom/avt_internship/*.yml
```

### 2. HTTPS Enforcement
Add to `.htaccess` or web server config:
```apache
# Force HTTPS for offer acceptance pages
RewriteCond %{HTTPS} off
RewriteCond %{REQUEST_URI} ^/internship/offer/
RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
```

### 3. Rate Limiting
Configure in settings:
- Max resend limit: 3 attempts
- Resend cooldown: 60 minutes
- Enable rate limiting in settings form

### 4. Token Security
- Use 64-character tokens (recommended)
- Enable IP tracking
- Set appropriate expiry dates (15 days default)

---

## 🔍 Post-Deployment Verification

### 1. Route Accessibility Test
```bash
# Test admin routes (should require authentication)
curl -I https://your-site.com/admin/internship/offer-settings
# Expected: 302 or 403

# Test public routes (should be accessible)
curl -I https://your-site.com/internship/offer/accept/test-token
# Expected: 200
```

### 2. Service Registration Test
```bash
# Verify services registered
drush devel:services | grep offer

# Expected output:
# avt_internship.document_generation
# avt_internship.offer_management
```

### 3. Database Integrity Check
```bash
# Check table structure
drush sqlq "DESCRIBE avt_internship_documents"
drush sqlq "DESCRIBE avt_internship_offer_tracking"

# Verify no data corruption
drush sqlq "SELECT COUNT(*) FROM avt_internship_documents"
```

### 4. Functional Test
1. **Generate Offer Letter**:
   - Navigate to a webform submission
   - Click "Generate Offer Letter"
   - Verify PDF created and downloadable

2. **Send Offer Letter**:
   - Click "Send Offer Letter"
   - Check email received
   - Verify PDF attachment
   - Test acceptance link

3. **Accept Offer**:
   - Click link in email
   - Review offer details
   - Click "Accept Offer"
   - Verify confirmation page

4. **Check Status**:
   - Navigate to Offer Manager
   - Verify status shows "Accepted"
   - Check timestamps recorded

---

## 🚨 Troubleshooting

### Issue: PDF Generation Fails
**Symptoms**: Error when generating offer letter

**Solutions**:
```bash
# Check dompdf installation
composer show dompdf/dompdf

# Verify PHP extensions
php -m | grep -E 'gd|mbstring|dom'

# Check file permissions
ls -la /path/to/drupal/web/sites/default/files/offer_letters/

# Enable error reporting temporarily
drush config:set system.logging error_level verbose
```

### Issue: Email Not Sending
**Symptoms**: Emails not received

**Solutions**:
```bash
# Check mail configuration
drush config:get system.mail

# Test SMTP connection
drush php:eval "mail('test@example.com', 'Test', 'Test message');"

# Check mail logs
tail -f /var/log/mail.log

# Verify email queue
drush queue:list
```

### Issue: Routes Not Found (404)
**Symptoms**: 404 errors on offer URLs

**Solutions**:
```bash
# Rebuild routing cache
drush router:rebuild

# Clear all caches
drush cr

# Verify routes exist
drush route | grep offer

# Check .htaccess exists
ls -la /path/to/drupal/web/.htaccess
```

### Issue: Cron Not Running
**Symptoms**: Reminders not sent, offers not expiring

**Solutions**:
```bash
# Manually trigger cron
drush cron

# Check cron last run
drush state:get system.cron_last

# Check cron frequency setting
drush config:get avt_internship.offer_letter_settings cron_frequency

# Verify cron key
drush eval "echo \Drupal::state()->get('system.cron_key');"
```

### Issue: Permission Denied
**Symptoms**: Users cannot access offer manager

**Solutions**:
```bash
# Check role permissions
drush role:perm:list dean_sa | grep internship

# Grant missing permissions
drush role:perm:add dean_sa 'access internship dashboard'
drush role:perm:add faculty 'access internship dashboard'

# Clear cache
drush cr
```

### Issue: Token Validation Fails
**Symptoms**: Valid tokens show as invalid

**Solutions**:
```bash
# Check token in database
drush sqlq "SELECT * FROM avt_internship_offer_tracking WHERE offer_token = 'YOUR_TOKEN'"

# Verify expiry dates
drush sqlq "SELECT expires_at, FROM_UNIXTIME(expires_at) FROM avt_internship_offer_tracking"

# Check grace period setting
drush config:get avt_internship.offer_letter_settings grace_period_hours
```

---

## 📊 Monitoring & Maintenance

### Daily Checks
- [ ] Check error logs for any offer-related errors
- [ ] Monitor email delivery rates
- [ ] Verify cron execution

### Weekly Checks
- [ ] Review offer acceptance rates
- [ ] Check disk space usage in file directories
- [ ] Review admin notifications

### Monthly Maintenance
- [ ] Clean up old expired offers (optional)
- [ ] Archive old PDFs (optional)
- [ ] Review and update settings if needed
- [ ] Check for module updates

### Monitoring Queries
```sql
-- Offers by status
SELECT status, COUNT(*) as count 
FROM avt_internship_offer_tracking 
GROUP BY status;

-- Recent offers (last 7 days)
SELECT * FROM avt_internship_offer_tracking 
WHERE sent_at > UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 7 DAY))
ORDER BY sent_at DESC;

-- Expired offers not yet marked
SELECT * FROM avt_internship_offer_tracking 
WHERE status = 'pending' 
AND expires_at < UNIX_TIMESTAMP();

-- Resend statistics
SELECT AVG(resend_count) as avg_resends, MAX(resend_count) as max_resends
FROM avt_internship_offer_tracking;
```

---

## 🔄 Rollback Procedure

If issues arise after deployment:

### Quick Rollback
```bash
# Restore previous code
cd /path/to/drupal/web/modules/custom/
rm -rf avt_internship
mv avt_internship.backup.YYYYMMDD avt_internship

# Clear cache
drush cr

# Restore database backup if needed
drush sql:cli < backup_YYYYMMDD.sql
```

### Database Rollback
```bash
# Drop new tables (if needed)
drush sqlq "DROP TABLE IF EXISTS avt_internship_documents"
drush sqlq "DROP TABLE IF EXISTS avt_internship_offer_tracking"

# Restore from backup
drush sql:cli < database_backup_before_deployment.sql
```

---

## 📞 Support Contacts

**Technical Issues**:
- System Administrator: [admin@iist.ac.in]
- Development Team: [dev@iist.ac.in]

**User Issues**:
- Dean's Office: [dean@iist.ac.in]
- IT Helpdesk: [helpdesk@iist.ac.in]

---

## 📚 Additional Resources

- **Module Documentation**: `/web/modules/custom/avt_internship/README.md`
- **Testing Guide**: `/TESTING_GUIDE.md`
- **Implementation Plan**: `/DOCUMENT_GENERATION_PLAN.md`
- **Progress Tracking**: `/IMPLEMENTATION_PROGRESS.md`

---

**Deployment Date**: _______________  
**Deployed By**: _______________  
**Version**: 1.0  
**Status**: ⬜ Success ⬜ Failed ⬜ Rolled Back

**Notes**:
_______________________________________________
_______________________________________________
_______________________________________________
