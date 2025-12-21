# Fix: Dashboard Shows Incorrect Review Count

## Problem Description
The reviewer dashboard was showing 1 pending review assignment, but when clicking "View My Assignments", the detail page showed "No Assignments Yet". This discrepancy was causing confusion for reviewers.

## Root Cause
The issue was caused by orphaned records in the `avt_conference_abstract_reviews` table that referenced non-existent abstract submissions:

1. **Dashboard Query**: Counted directly from the `avt_conference_abstract_reviews` table
   - Did not validate that the referenced submissions actually exist
   - Included orphaned review assignments with `submission_id` that didn't exist in `avt_conference_abstract_submissions`

2. **Detail Page Query**: Used an INNER JOIN between reviews and submissions tables
   - Automatically filtered out orphaned assignments
   - Only showed reviews where both the assignment AND the submission exist

### Example Issue
```sql
-- Dashboard query (BEFORE fix) - counted orphaned records
SELECT COUNT(*) FROM avt_conference_abstract_reviews 
WHERE reviewer_uid = 34 AND status = 'pending';
-- Result: 1 (included submission_id 53 which doesn't exist)

-- Detail page query - filtered out orphaned records
SELECT COUNT(*) FROM avt_conference_abstract_reviews r
INNER JOIN avt_conference_abstract_submissions a ON r.submission_id = a.id
WHERE r.reviewer_uid = 34 AND r.status = 'pending' AND a.is_latest_version = 1;
-- Result: 0 (submission_id 53 not found in submissions table)
```

## Solution Implemented

### 1. Fixed Dashboard Queries
Updated `ReviewerDashboardController.php` to use INNER JOIN with the submissions table:

**File**: `/web/modules/custom/avt_conference/src/Controller/ReviewerDashboardController.php`

- `getPendingReviewCount()` - Now joins with `avt_conference_abstract_submissions`
- `getReviewerStatistics()` - All statistics queries now join with submissions table
- Added `a.is_latest_version = 1` condition to ensure only current versions are counted

### 2. Cleaned Up Orphaned Data
Created cleanup script to remove orphaned review assignments:

**File**: `/scripts/cleanup_orphaned_reviews.php`

This script:
- Identifies review assignments with non-existent submissions
- Lists them for review
- Prompts for confirmation before deletion
- Removes orphaned records from the database

**Usage**:
```bash
lando drush php:script scripts/cleanup_orphaned_reviews.php
```

### 3. Added Prevention Measures
Enhanced `AbstractReviewHelper` and `AbstractReviewService` to prevent future orphaned records:

**File**: `/web/modules/custom/avt_conference/src/Helper/AbstractReviewHelper.php`
- Added `submissionExists()` method to validate submissions

**File**: `/web/modules/custom/avt_conference/src/Service/AbstractReviewService.php`
- Added submission validation in `assignReviewer()` method
- Prevents creating review assignments for non-existent submissions

## Changes Summary

### Modified Files
1. `/web/modules/custom/avt_conference/src/Controller/ReviewerDashboardController.php`
   - Updated `getPendingReviewCount()` to join with submissions table
   - Updated `getReviewerStatistics()` to join with submissions table
   
2. `/web/modules/custom/avt_conference/src/Helper/AbstractReviewHelper.php`
   - Added `submissionExists()` validation method
   
3. `/web/modules/custom/avt_conference/src/Service/AbstractReviewService.php`
   - Added submission validation before creating review assignments

### New Files
1. `/scripts/cleanup_orphaned_reviews.php`
   - Utility script to identify and remove orphaned review assignments

## Testing

### Verification Steps
1. Before fix:
   ```bash
   # Dashboard showed 1 pending
   # Detail page showed "No Assignments Yet"
   ```

2. After cleanup:
   ```bash
   lando drush sqlq "SELECT COUNT(*) FROM avt_conference_abstract_reviews"
   # Result: 0 (orphaned records removed)
   ```

3. After code fix:
   - Dashboard and detail page now show consistent counts
   - Both queries use the same JOIN logic
   - System prevents creation of orphaned assignments

## Prevention
The fix includes multiple layers of prevention:

1. **Query Consistency**: Both dashboard and detail pages use the same JOIN logic
2. **Data Validation**: New assignments validate submission existence before insertion
3. **Cleanup Tools**: Script available to identify and remove any future orphaned records
4. **Helper Methods**: Reusable validation methods in AbstractReviewHelper

## Maintenance

### Regular Checks
To periodically check for orphaned records:
```bash
lando drush sqlq "SELECT r.id, r.submission_id, r.reviewer_name FROM avt_conference_abstract_reviews r LEFT JOIN avt_conference_abstract_submissions a ON r.submission_id = a.id WHERE a.id IS NULL"
```

### Cleanup
If orphaned records are found:
```bash
lando drush php:script scripts/cleanup_orphaned_reviews.php
```

## Impact
- ✅ Dashboard counts now accurately reflect actual assignments
- ✅ No more confusion for reviewers
- ✅ Consistent data display across all pages
- ✅ Prevention mechanisms in place to avoid future issues
- ✅ Easy maintenance and monitoring tools available
