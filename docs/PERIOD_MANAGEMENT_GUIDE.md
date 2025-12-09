# Topic Submission Period Management - Implementation Guide

## Overview
This system allows you to create and manage multiple topic submission periods (e.g., Summer 2025-26, Summer 2026-27, Year-Round 2024-25) and track faculty topic submissions separately for each period.

## Architecture

### Database Schema
```
avt_internship_submission_periods
├── period_id (PK)
├── internship_title (e.g., "Summer Internship")
├── academic_year (e.g., "2025-26")
├── submission_start (datetime)
├── submission_end (datetime)
├── status (draft/open/closed)
├── description
├── created_by
└── created_at, updated_at

avt_internship_topic_submissions
├── id (PK)
├── period_id (FK) → links to submission period
├── faculty_uid
├── topic_title
├── academic_year
└── ... other fields
```

### Key Features
1. **Multiple Periods**: Create unlimited submission periods for different programs/years
2. **Independent Status**: Each period can be open/closed independently
3. **Historical Tracking**: View submissions grouped by period
4. **Period Statistics**: See metrics per period (pending/approved/rejected)
5. **Accordion View**: Organized display with collapsible sections

## Installation Steps

### Step 1: Run Database Schema
```sql
-- Execute these files in order:
1. schema/avt_internship_submission_periods.sql
2. schema/migrate_to_periods.sql
```

```bash
cd /Users/avt/Projects/Drupal/IIST/iist_internship
lando mysql webdevu11_intern < web/modules/custom/avt_internship/schema/avt_internship_submission_periods.sql
lando mysql webdevu11_intern < web/modules/custom/avt_internship/schema/migrate_to_periods.sql
```

### Step 2: Clear Drupal Cache
```bash
lando drush cr
```

### Step 3: Access Period Management
Navigate to: `/admin/internship/periods`

## Usage Guide

### Creating a New Submission Period

1. Go to `/admin/internship/periods`
2. Click **"Create New Period"**
3. Fill in the form:
   - **Internship Title**: e.g., "Summer Internship", "Year-Round Project"
   - **Academic Year**: Format YYYY-YY (e.g., "2025-26")
   - **Start Date/Time**: When faculty can begin submitting
   - **End Date/Time**: When submissions auto-close
   - **Status**: 
     - `Draft` - Not visible, for planning
     - `Open` - Accepting submissions
     - `Closed` - No new submissions
   - **Description**: Optional notes

4. Click **"Create Period"**

### Managing Periods

#### View All Periods
- URL: `/admin/internship/periods`
- Shows cards with:
  - Period title and year
  - Status indicator (🟢 Open / 🔴 Closed / ⚪ Draft)
  - Date range
  - Days remaining (for open periods)
  - Statistics (total/pending/approved/rejected)

#### Edit Period
- Click ✏️ icon on period card
- Modify any field (title, dates, status, etc.)
- Useful for extending deadlines

#### Toggle Status (Open ↔ Closed)
- Click 🔄 icon on period card
- Quick way to open/close submissions

#### View Submissions for Period
- Click 👁️ icon on period card
- Opens Dean Review page filtered to that period

### Faculty Submission Flow

When faculty submit topics:
1. System checks for active period (status = 'open')
2. Auto-assigns `period_id` to submission
3. Links submission to that specific period

### Dean Review with Periods

Navigate to: `/admin/internship/dean/review`

**New Accordion View:**
- Each period shown in collapsible section
- Active period (status = 'open') expanded by default
- Shows period-specific statistics
- Click header to expand/collapse

**Filtering by Period:**
```php
// URL parameter filtering
/admin/internship/dean/review?period_id=3
```

## Code Examples

### Get Active Period
```php
use Drupal\avt_internship\Controller\SubmissionPeriodController;

$active_period = SubmissionPeriodController::getActivePeriod();
if ($active_period) {
  $period_id = $active_period['period_id'];
  $title = $active_period['internship_title'];
  $year = $active_period['academic_year'];
}
```

### Get Period by ID
```php
$period = SubmissionPeriodController::getPeriodById(3);
```

### Query Submissions by Period
```php
$query = \Drupal::database()->select('avt_internship_topic_submissions', 't')
  ->fields('t')
  ->condition('period_id', $period_id)
  ->execute();
```

### Get Period Statistics
```php
$query = \Drupal::database()->select('avt_internship_topic_submissions', 't')
  ->condition('period_id', $period_id);

$query->addExpression('COUNT(*)', 'total');
$query->addExpression("SUM(CASE WHEN dean_status = 'pending' THEN 1 ELSE 0 END)", 'pending');
$query->addExpression("SUM(CASE WHEN dean_status = 'approved' THEN 1 ELSE 0 END)", 'approved');
$query->addExpression("SUM(CASE WHEN dean_status = 'rejected' THEN 1 ELSE 0 END)", 'rejected');

$stats = $query->execute()->fetchAssoc();
```

## Migration Notes

### Existing Data
The migration script (`migrate_to_periods.sql`) will:
1. Create initial period for "Summer 2025-26"
2. Link all existing submissions to that period
3. Preserve all existing data

### Legacy Support
If `period_id` is NULL, system falls back to `academic_year` filtering.

## Workflows

### Starting New Academic Year

1. Create new period:
   ```
   Title: Summer 2026-2027 Internship
   Year: 2026-27
   Status: Draft
   ```

2. When ready to accept submissions:
   - Edit period → Change status to "Open"
   - Or click 🔄 toggle icon

3. When deadline passes:
   - Click 🔄 to close
   - Or set end date in past (auto-closes)

### Running Multiple Programs Simultaneously

Example: Summer + Year-Round

1. Create both periods:
   ```
   Period 1: Summer Internship - 2025-26 (Open)
   Period 2: Year-Round Project - 2025-26 (Open)
   ```

2. Faculty submissions automatically tagged with correct period

3. Dean can filter by clicking 👁️ on specific period card

## Troubleshooting

### Period Not Showing in Dropdown
- Check status is "Open" or "Closed" (not "Draft")
- Verify dates are reasonable
- Clear cache: `lando drush cr`

### Submissions Not Linking to Period
- Ensure period status = 'open'
- Check submission form passes `period_id`
- Verify foreign key constraint exists

### Statistics Not Matching
- Period statistics query by `period_id`
- Published topics query by `academic_year`
- May have mismatch if legacy data not migrated

## Routes Reference

| Route | Path | Purpose |
|-------|------|---------|
| `avt_internship.submission_periods` | `/admin/internship/periods` | List all periods |
| `avt_internship.submission_periods_create` | `/admin/internship/periods/create` | Create new period |
| `avt_internship.submission_periods_edit` | `/admin/internship/periods/{id}/edit` | Edit period |
| `avt_internship.submission_periods_toggle` | `/admin/internship/periods/{id}/toggle` | Toggle open/closed |

## Files Created/Modified

### New Files
- `src/Controller/SubmissionPeriodController.php`
- `src/Form/SubmissionPeriodForm.php`
- `schema/avt_internship_submission_periods.sql`
- `schema/migrate_to_periods.sql`
- `docs/PERIOD_MANAGEMENT_GUIDE.md` (this file)

### Modified Files
- `avt_internship.routing.yml` (added 4 new routes)
- `src/Controller/DeanTopicReviewController.php`:
  - `getAllSubmissionPeriods()` - now queries database
  - `renderPeriodStatistics()` - filters by period_id
  - `renderSubmissionPeriodStatus()` - accordion with all periods

## Benefits

### Before
- ❌ Single static config-based period
- ❌ Can't track multiple years simultaneously
- ❌ No historical data separation
- ❌ Hard to manage different programs

### After
- ✅ Unlimited dynamic periods in database
- ✅ Run multiple programs concurrently
- ✅ Historical tracking with clear separation
- ✅ Independent open/close per period
- ✅ Better reporting and statistics
- ✅ Scalable for future programs

## Next Steps

1. **Run Migration**: Execute SQL scripts
2. **Clear Cache**: `lando drush cr`
3. **Create First Period**: Use web interface
4. **Test Faculty Submission**: Verify period_id is set
5. **Test Dean Review**: Check accordion view works
6. **Update Faculty UI**: Show active period name on submission form
7. **Add Period Filter**: Add dropdown filter on dean review page

## Support

If you encounter issues:
1. Check database schema is created
2. Verify foreign key exists: `period_id` in topic_submissions
3. Clear Drupal cache
4. Check error logs: `lando logs -f`
5. Verify permissions for period management routes
