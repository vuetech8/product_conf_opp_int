# Lifecycle Tracking Database Design & Implementation

## Overview
This document explains the database structure for tracking internship lifecycle management with status-specific data collection (Student ID, Project Title, Dates, Remarks).

---

## Database Architecture

### ✅ Primary Table: `avt_internship_activity_log`

**Purpose:** Store complete lifecycle history with status-specific data in flexible JSON format.

#### Schema:

```sql
CREATE TABLE `avt_internship_activity_log` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `submission_id` INT UNSIGNED NOT NULL,
  `activity_type` VARCHAR(50) NOT NULL COMMENT 'joined, completed, discontinued, etc.',
  `status_from` VARCHAR(50) NULL COMMENT 'Previous status',
  `status_to` VARCHAR(50) NOT NULL COMMENT 'New status',
  `performed_by` VARCHAR(100) NOT NULL COMMENT 'Name of user who performed action',
  `performed_by_uid` INT UNSIGNED NULL COMMENT 'User ID (NULL for student actions)',
  `activity_data` LONGTEXT NULL COMMENT 'JSON data with status-specific fields',
  `created_at` INT UNSIGNED NOT NULL COMMENT 'Unix timestamp',
  
  INDEX `idx_submission` (`submission_id`),
  INDEX `idx_activity_type` (`activity_type`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## Data Storage Strategy

### Status-Specific Data Storage (in `activity_data` JSON field)

#### 1. **"Joined" Status**
```json
{
  "student_id": "IIST2025001",
  "project_title": "Machine Learning Research on Climate Data",
  "joined_date": "2025-11-26",
  "remarks": "Student started on time. Assigned to Prof. Smith's lab."
}
```

#### 2. **"Completed" Status**
```json
{
  "project_title": "Machine Learning Research on Climate Data",
  "completion_date": "2025-12-26",
  "project_summary": "Developed ML models for climate prediction. Published 2 papers.",
  "remarks": "Outstanding performance. Recommended for PhD program."
}
```

#### 3. **"Discontinued" Status**
```json
{
  "discontinuation_date": "2025-12-10",
  "reason": "health_reasons",
  "remarks": "Student had to leave due to family emergency. Eligible for reapplication."
}
```

---

## Why This Design is Optimal

### ✅ Advantages:

1. **Flexible JSON Storage**
   - Each status can have different fields
   - Easy to add new fields without schema changes
   - No NULL columns cluttering the table

2. **Complete Audit Trail**
   - Every status change is logged with timestamp
   - Who made the change is tracked
   - Historical data is preserved

3. **No Duplication**
   - Single table for all lifecycle activities
   - Normalized design
   - Easy to query and report

4. **Scalable**
   - Can handle any number of status types
   - Easy to extend with new lifecycle stages
   - JSON allows nested complex data

### 🚫 Alternative (NOT Recommended): Separate Table

If we created a separate `internship_lifecycle_details` table, we'd have:

**Problems:**
- Many NULL columns (student_id NULL for completed, project_title NULL for discontinued)
- Harder to maintain (two tables to update)
- Redundant timestamps
- Less flexible for future changes

```sql
-- ❌ NOT RECOMMENDED APPROACH
CREATE TABLE `internship_lifecycle_details` (
  `id` INT PRIMARY KEY,
  `submission_id` INT,
  `lifecycle_status` VARCHAR(50),
  `student_id` VARCHAR(50) NULL,        -- Only for 'joined'
  `project_title` VARCHAR(255) NULL,    -- For 'joined' and 'completed'
  `joined_date` DATE NULL,              -- Only for 'joined'
  `completion_date` DATE NULL,          -- Only for 'completed'
  `discontinuation_date` DATE NULL,     -- Only for 'discontinued'
  `reason` VARCHAR(100) NULL,           -- Only for 'discontinued'
  `remarks` TEXT NULL,
  `updated_at` TIMESTAMP,
  `updated_by` INT
);
-- This design has 50% NULL values on average! ❌
```

---

## Implementation Details

### Form Fields by Status

#### Mark as Joined
- **Student ID** (required, format: IIST2025001)
- **Project Title** (required)
- **Joining Date** (required, default: today)
- **Remarks** (optional)

#### Mark as Completed
- **Project Title** (required, min 10 chars)
- **Completion Date** (required, default: today)
- **Project Summary** (optional)
- **Remarks** (optional)

#### Mark as Discontinued
- **Discontinuation Date** (required, default: today)
- **Reason** (required dropdown: student_withdrew, academic_reasons, health_reasons, etc.)
- **Additional Details** (required textarea)

---

## Data Flow

```
User Action (Dean/SA)
    ↓
LifecycleUpdateForm.php
    ↓
Collects status-specific data
    ↓
ActivityLogService.php
    ↓
Stores in avt_internship_activity_log
    ↓
JSON in activity_data field
    ↓
Also updates webform submission
(internship_lifecycle_status field)
```

---

## Query Examples

### Get all lifecycle activities for a submission:
```php
$activities = \Drupal::service('avt_internship.activity_log')
  ->getActivityLog($submission_id);

foreach ($activities as $activity) {
  // $activity->activity_data is already decoded from JSON
  $student_id = $activity->activity_data['student_id'] ?? NULL;
  $project_title = $activity->activity_data['project_title'] ?? NULL;
  $remarks = $activity->activity_data['remarks'] ?? NULL;
}
```

### Get only "joined" activities:
```php
$joined_logs = \Drupal::service('avt_internship.activity_log')
  ->getActivityLog($submission_id, 'joined');
```

### Get lifecycle timeline (formatted):
```php
$timeline = \Drupal::service('avt_internship.activity_log')
  ->getLifecycleTimeline($submission_id);
```

### Direct SQL query:
```sql
-- Get student ID from joined activity
SELECT 
  submission_id,
  JSON_EXTRACT(activity_data, '$.student_id') as student_id,
  JSON_EXTRACT(activity_data, '$.project_title') as project_title,
  FROM_UNIXTIME(created_at) as joined_date
FROM avt_internship_activity_log
WHERE activity_type = 'joined'
  AND submission_id = 75;

-- Get all completed internships with project titles
SELECT 
  submission_id,
  JSON_EXTRACT(activity_data, '$.project_title') as project_title,
  JSON_EXTRACT(activity_data, '$.completion_date') as completion_date,
  JSON_EXTRACT(activity_data, '$.project_summary') as summary
FROM avt_internship_activity_log
WHERE activity_type = 'completed';

-- Get discontinued with reasons
SELECT 
  submission_id,
  JSON_EXTRACT(activity_data, '$.reason') as reason,
  JSON_EXTRACT(activity_data, '$.remarks') as details,
  FROM_UNIXTIME(created_at) as discontinued_at
FROM avt_internship_activity_log
WHERE activity_type = 'discontinued';
```

---

## Reporting Capabilities

### 1. Student ID Lookup
```php
// Find all submissions for a student ID
$query = \Drupal::database()->select('avt_internship_activity_log', 'a')
  ->fields('a', ['submission_id'])
  ->condition('activity_type', 'joined')
  ->condition('activity_data', '%IIST2025001%', 'LIKE');
```

### 2. Project Title Search
```php
// Search all projects by keyword
$query = \Drupal::database()->select('avt_internship_activity_log', 'a')
  ->fields('a')
  ->condition('activity_type', 'completed')
  ->condition('activity_data', '%Machine Learning%', 'LIKE');
```

### 3. Discontinuation Statistics
```php
// Count reasons for discontinuation
$query = \Drupal::database()->query("
  SELECT 
    JSON_EXTRACT(activity_data, '$.reason') as reason,
    COUNT(*) as count
  FROM avt_internship_activity_log
  WHERE activity_type = 'discontinued'
  GROUP BY reason
");
```

---

## Current Implementation Status

### ✅ Already Implemented:
1. Database table `avt_internship_activity_log` created
2. `ActivityLogService.php` with full CRUD operations
3. `LifecycleUpdateForm.php` with status-specific forms
4. Routing for `/dean/update-lifecycle/{submission_id}/{status}`
5. JSON storage and retrieval working
6. Activity log display in offer manager

### 🔧 Needs Update:
1. Add "Project Title" field to "Joined" status form ← **This needs to be done**
2. Update validation rules
3. Ensure all fields are captured properly

---

## Verification Steps

After implementation, verify:

1. **Database Entries:**
```sql
SELECT * FROM avt_internship_activity_log 
WHERE submission_id = 75 
ORDER BY created_at DESC;
```

2. **JSON Data:**
```sql
SELECT 
  activity_type,
  activity_data,
  FROM_UNIXTIME(created_at) as timestamp
FROM avt_internship_activity_log
WHERE submission_id = 75;
```

3. **Service Layer:**
```php
$logs = \Drupal::service('avt_internship.activity_log')
  ->getActivityLog(75);
print_r($logs);
```

---

## Conclusion

**RECOMMENDATION: Use the existing `avt_internship_activity_log` table with JSON storage.**

✅ **Benefits:**
- Already implemented and tested
- Flexible and scalable
- Clean design with no redundancy
- Easy to query and report
- Supports audit trail
- Future-proof

🚫 **Avoid:**
- Creating a separate table with many NULL columns
- Duplicating timestamp/user tracking
- Hard-coding field names in schema
- Losing historical data flexibility

---

## Next Steps

1. ✅ Update `LifecycleUpdateForm.php` to add Project Title for "joined" status
2. ✅ Test all three status changes with data
3. ✅ Verify data is stored correctly in JSON format
4. ✅ Add display of lifecycle data in offer manager dashboard
5. ✅ Create admin report page to view all lifecycle activities

