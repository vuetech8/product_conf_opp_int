#!/bin/bash

# Faculty Sync API - Quick Test Guide

echo "=========================================="
echo "Faculty Sync API - Department Validation Test"
echo "=========================================="
echo ""

echo "✅ Module Status:"
cd /Users/avt/Projects/Drupal/IIST/iist_opportunity
lando drush pm:list | grep faculty_sync

echo ""
echo "=========================================="
echo "📋 Available Departments in Taxonomy:"
echo "=========================================="
lando drush sql-query "SELECT tid, name FROM taxonomy_term_field_data WHERE vid = 'department' ORDER BY name"

echo ""
echo "=========================================="
echo "🔗 Access the Faculty Sync Form:"
echo "=========================================="
echo "URL: https://opportunitywebu11.lndo.site/admin/config/avt-internship/faculty-sync"
echo ""
echo "Or via Lando:"
echo "lando drush uli --uri=https://opportunitywebu11.lndo.site/admin/config/avt-internship/faculty-sync"

echo ""
echo "=========================================="
echo "📝 Testing Steps:"
echo "=========================================="
echo "1. Access the faculty sync form using the URL above"
echo "2. API URL is pre-filled: https://events.iist.ac.in/people_api1.php?type=faculty"
echo "3. Click 'Preview Data' to see sample records"
echo "4. Click 'Start Sync' to begin processing"
echo ""
echo "Expected Behavior:"
echo "  ✅ Faculty with matching departments → Successfully created/updated"
echo "  ❌ Faculty with non-existent departments → Failed with error message"
echo "  📋 Failed records will show:"
echo "     - Faculty name and email"
echo "     - Department name from API"
echo "     - List of available departments"
echo "     - Clear instructions to fix"
echo ""
echo "=========================================="

echo ""
echo "🔍 Check Sync Logs:"
echo "=========================================="
echo "lando drush watchdog:show --filter=avt_faculty_sync_api --count=20"

echo ""
echo "=========================================="
echo "Done!"
echo "=========================================="
