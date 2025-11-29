# Code Cleanup Plan - Remove Job/Candidate Features

**Purpose:** Remove all job application and candidate-related code from avt_conference module  
**Date:** November 29, 2025  
**Priority:** HIGH - Must be done before implementing new features

---

## Files to Delete Completely

### 1. Controllers
```bash
rm web/modules/custom/avt_conference/src/Controller/JobApplicationController.php
```

### 2. Services
```bash
rm web/modules/custom/avt_conference/src/Service/JobService.php
rm web/modules/custom/avt_conference/src/Service/ApplicationTrackerService.php
```

### 3. Templates (if they exist)
```bash
# Check and remove if exist
find web/modules/custom/avt_conference/templates -name "*job*" -type f
find web/modules/custom/avt_conference/templates -name "*application*" -type f
```

---

## Files to Modify

### 1. avt_conference.routing.yml
**Remove these routes:**
```yaml
# Remove these lines:
avt_conference.job_details:
  path: '/jobs/{node_id}/apply'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\JobApplicationController::jobDetails'
    _title: 'Job Details'
  requirements:
    _permission: 'access content'
  methods: [GET]

avt_conference.apply_job:
  path: '/jobs/{node_id}/apply/{webform_id}'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\JobApplicationController::applyJob'
    _title: 'Apply for Job'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\JobApplicationController::access'
  methods: [GET, POST]
```

### 2. avt_conference.services.yml
**Remove these service definitions:**
```yaml
# Remove these lines:
avt_conference.job_service:
  class: Drupal\avt_conference\Service\JobService
  arguments: ['@entity_type.manager', '@current_user']

avt_conference.application_tracker:
  class: Drupal\avt_conference\Service\ApplicationTrackerService
  arguments: ['@database', '@current_user']
```

### 3. templates/user-dashboard.html.twig
**Remove job-related sections:**
```twig
{# Remove these variable references from the file header: #}
{# * - recent_applications: Array of recent job applications #}
{# * - available_jobs: Array of available job opportunities #}

{# Remove entire "Available Jobs" section (around line 41): #}
<h3 class="text-success">{{ available_jobs|length }}</h3>
<p class="mb-0">{{ 'Available Jobs'|t }}</p>

{# Remove entire job listings section (around line 98-130): #}
<!-- Available Jobs -->
... entire section ...

{# Remove application-related code (around line 65-92): #}
<a href="{{ path('user_management.job_application') }}" ...
... entire section ...
```

### 4. src/EventSubscriber/WebformSubmissionCheckSubscriber.php
**Remove job application checks:**
```php
// Remove these lines (around line 74-90):
// Check if this is a job application webform page
if (strpos($path, '/form/job-application') === 0 && $this->currentUser->isAuthenticated()) {
  ... entire block ...
}
```

### 5. src/Controller/UserDashboardController.php
**Remove job service injection and usage:**
```php
// Remove from class properties:
protected $jobService;

// Remove from create() method:
$instance->jobService = $container->get('avt_conference.job_service');

// Remove job data fetching in dashboard methods
// Remove 'available_jobs' from render arrays
```

---

## Database Cleanup (if tables exist)

### Check for Job-Related Tables
```sql
-- Run in database
SHOW TABLES LIKE '%job%';
SHOW TABLES LIKE '%application%';
```

### Drop if Found
```sql
DROP TABLE IF EXISTS user_job_applications;
DROP TABLE IF EXISTS job_application_tracking;
```

Or via Drush:
```bash
drush sql-query "DROP TABLE IF EXISTS user_job_applications;"
```

---

## Verification Steps

### After Cleanup:

1. **Clear Cache**
```bash
drush cr
```

2. **Check for Errors**
```bash
drush watchdog:show --severity=Error --count=20
```

3. **Verify Routes**
```bash
drush router:rebuild
drush route:debug | grep job
# Should return no results
```

4. **Search for Remaining References**
```bash
# Search for job references
grep -r "job" web/modules/custom/avt_conference/src/ --include="*.php"
grep -r "Job" web/modules/custom/avt_conference/src/ --include="*.php"

# Search for candidate references
grep -r "candidate" web/modules/custom/avt_conference/ --include="*.php"
grep -r "Candidate" web/modules/custom/avt_conference/ --include="*.php"

# Search for application tracker
grep -r "ApplicationTracker" web/modules/custom/avt_conference/ --include="*.php"
grep -r "application_tracker" web/modules/custom/avt_conference/ --include="*.yml"
```

5. **Test Key Functionality**
- [ ] Admin dashboard loads
- [ ] Organizer dashboard loads  
- [ ] Reviewer dashboard loads
- [ ] Participant dashboard loads
- [ ] No PHP errors in logs
- [ ] All menus work correctly

---

## Execution Script

```bash
#!/bin/bash
# cleanup-job-code.sh
# Run from Drupal root

echo "Starting cleanup of job/candidate code from avt_conference..."

# Backup first
echo "Creating backup..."
cp -r web/modules/custom/avt_conference web/modules/custom/avt_conference.backup.$(date +%Y%m%d_%H%M%S)

# Delete files
echo "Deleting controller and service files..."
rm -f web/modules/custom/avt_conference/src/Controller/JobApplicationController.php
rm -f web/modules/custom/avt_conference/src/Service/JobService.php
rm -f web/modules/custom/avt_conference/src/Service/ApplicationTrackerService.php

# Note: Manual edits still required for:
echo ""
echo "Manual edits required in:"
echo "  - avt_conference.routing.yml (remove job routes)"
echo "  - avt_conference.services.yml (remove job services)"
echo "  - templates/user-dashboard.html.twig (remove job sections)"
echo "  - src/EventSubscriber/WebformSubmissionCheckSubscriber.php (remove job checks)"
echo "  - src/Controller/UserDashboardController.php (remove job service)"
echo ""

# Clear cache
echo "Clearing cache..."
drush cr

echo "Cleanup script complete!"
echo "Please manually edit the files listed above, then run verification checks."
```

---

## Post-Cleanup Testing Checklist

- [ ] Visit `/admin/conference` - Should load without errors
- [ ] Visit `/organizer/conference-dashboard` - Should load
- [ ] Visit `/reviewer/conference-dashboard` - Should load  
- [ ] Visit `/participant/conference-dashboard` - Should load
- [ ] Check error logs: `drush watchdog:show`
- [ ] Verify no broken links in navigation
- [ ] Test conference creation
- [ ] Test webform submission
- [ ] Check that all existing functionality still works

---

## Risk Assessment

### Low Risk
- Deleting JobApplicationController.php
- Deleting JobService.php
- Deleting ApplicationTrackerService.php
- These are completely isolated files

### Medium Risk
- Editing routing.yml - Could break routes if not careful
- Editing services.yml - Could break dependency injection
- **Mitigation:** Backup files first, test after each change

### Higher Risk
- Editing UserDashboardController.php - Core dashboard functionality
- Editing user-dashboard.html.twig - Main user interface
- **Mitigation:** 
  - Make backups
  - Test thoroughly
  - Have rollback plan
  - Check in version control first

---

## Rollback Plan

If something breaks:

1. **Restore from backup:**
```bash
cp -r web/modules/custom/avt_conference.backup.[timestamp] web/modules/custom/avt_conference
drush cr
```

2. **Or restore from git:**
```bash
cd web/modules/custom/avt_conference
git checkout .
drush cr
```

3. **Check specific file:**
```bash
git diff [file]
git checkout [file]
```

---

## Timeline

- **Preparation:** 15 minutes (backup, review files)
- **File Deletion:** 5 minutes
- **Manual Edits:** 30-45 minutes
- **Testing:** 30 minutes
- **Total:** ~1.5-2 hours

---

## Notes

- Keep backups until verified working for 24+ hours
- Document any unexpected issues
- Update this checklist if you find additional files
- Consider creating a git branch for this work

---

**Status:** Ready to Execute  
**Assigned To:** TBD  
**Last Updated:** November 29, 2025
