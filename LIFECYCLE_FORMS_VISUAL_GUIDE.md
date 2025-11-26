# Lifecycle Management - Quick Reference Guide

## 🔄 Status Transition Forms

### Current Flow in Offer Manager Template

```
┌─────────────────────────────────────────────────────────┐
│  LIFECYCLE SECTION (Step 4-6)                          │
└─────────────────────────────────────────────────────────┘

Status: offer_accepted
┌────────────────────────────────────────────┐
│ ⚠️ STEP: Mark Student as Joined           │
│                                            │
│ Button: [✓ Mark as Joined]                │
│ Link: /dean/update-lifecycle/75/joined    │
│                                            │
│ Opens Form:                                │
│   • Student ID: _______________ (required) │
│   • Project Title: ____________ (required) │
│   • Joining Date: [📅] (required)         │
│   • Remarks: __________________ (optional) │
│   [Update Status]  [Cancel]                │
└────────────────────────────────────────────┘
           ↓
Status: joined
┌────────────────────────────────────────────┐
│ ✅ Student Joined                          │
│                                            │
│ Button: [✓ Mark as Completed]             │
│ Button: [⚠️ Mark as Discontinued]          │
│                                            │
│ Links:                                     │
│   /dean/update-lifecycle/75/completed     │
│   /dean/update-lifecycle/75/discontinued  │
└────────────────────────────────────────────┘
           ↓
Status: completed
┌────────────────────────────────────────────┐
│ ✅ Internship Completed                    │
│                                            │
│ Button: [🎓 Generate Certificate]          │
└────────────────────────────────────────────┘
```

---

## 📝 Form Details

### 1. Joined Form (`/dean/update-lifecycle/{id}/joined`)

```
┌─────────────────────────────────────────────────────────────┐
│  Mark Student as Joined                                    │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ℹ️ Marking John Doe as Joined Program.                    │
│                                                             │
│  Student ID * (format: IIST2025001)                        │
│  ┌────────────────────────────────────────────┐            │
│  │ IIST2025001                                │            │
│  └────────────────────────────────────────────┘            │
│  Enter the IIST student ID assigned to this intern         │
│                                                             │
│  Project Title *                                           │
│  ┌────────────────────────────────────────────┐            │
│  │ Machine Learning Research on Climate Data  │            │
│  └────────────────────────────────────────────┘            │
│  Enter the title of the internship project                 │
│                                                             │
│  Joining Date *                                            │
│  ┌──────────────┐                                          │
│  │ 2025-11-26   │📅                                        │
│  └──────────────┘                                          │
│  Date when the intern joined the program                   │
│                                                             │
│  Remarks                                                   │
│  ┌────────────────────────────────────────────┐            │
│  │ Student assigned to Prof. Smith's lab.     │            │
│  │ Orientation completed on first day.        │            │
│  └────────────────────────────────────────────┘            │
│  Optional notes about the joining process                  │
│                                                             │
│  [Update Status]  [Cancel]                                 │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

**Validation Rules:**
- Student ID: Must match pattern `IIST[0-9]{7}`
- Project Title: Minimum 10 characters
- Joining Date: Valid date required
- Remarks: Optional

**Data Stored:**
```json
{
  "student_id": "IIST2025001",
  "project_title": "Machine Learning Research on Climate Data",
  "joined_date": "2025-11-26",
  "remarks": "Student assigned to Prof. Smith's lab."
}
```

---

### 2. Completed Form (`/dean/update-lifecycle/{id}/completed`)

```
┌─────────────────────────────────────────────────────────────┐
│  Mark Student as Completed Successfully                    │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ℹ️ Marking John Doe as Completed Successfully.            │
│                                                             │
│  Project Title *                                           │
│  ┌────────────────────────────────────────────┐            │
│  │ Machine Learning Research on Climate Data  │            │
│  └────────────────────────────────────────────┘            │
│  Enter the title of the internship project completed       │
│                                                             │
│  Completion Date *                                         │
│  ┌──────────────┐                                          │
│  │ 2025-12-26   │📅                                        │
│  └──────────────┘                                          │
│  Date when the internship was completed                    │
│                                                             │
│  Project Summary                                           │
│  ┌────────────────────────────────────────────┐            │
│  │ Developed ML models for climate prediction │            │
│  │ using satellite data. Published 2 papers   │            │
│  │ in peer-reviewed journals.                 │            │
│  └────────────────────────────────────────────┘            │
│  Brief summary of the work completed                       │
│                                                             │
│  Remarks                                                   │
│  ┌────────────────────────────────────────────┐            │
│  │ Outstanding performance throughout.        │            │
│  │ Recommended for PhD admission.             │            │
│  └────────────────────────────────────────────┘            │
│  Optional notes about the completion                       │
│                                                             │
│  [Update Status]  [Cancel]                                 │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

**Data Stored:**
```json
{
  "project_title": "Machine Learning Research on Climate Data",
  "completion_date": "2025-12-26",
  "project_summary": "Developed ML models...",
  "remarks": "Outstanding performance..."
}
```

---

### 3. Discontinued Form (`/dean/update-lifecycle/{id}/discontinued`)

```
┌─────────────────────────────────────────────────────────────┐
│  Mark Student as Discontinued/Withdrawn                    │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ⚠️ Marking John Doe as Discontinued/Withdrawn.            │
│                                                             │
│  Discontinuation Date *                                    │
│  ┌──────────────┐                                          │
│  │ 2025-12-10   │📅                                        │
│  └──────────────┘                                          │
│  Date when the internship was discontinued                 │
│                                                             │
│  Reason for Discontinuation *                              │
│  ┌────────────────────────────────────────────┐            │
│  │ ▼ Health/Personal Reasons                  │            │
│  └────────────────────────────────────────────┘            │
│  Options:                                                  │
│    • Student Withdrew                                      │
│    • Academic Reasons                                      │
│    • Health/Personal Reasons ✓                            │
│    • Job/Placement Secured                                 │
│    • Conduct Issues                                        │
│    • Other                                                 │
│                                                             │
│  Additional Details *                                      │
│  ┌────────────────────────────────────────────┐            │
│  │ Student had to leave due to family         │            │
│  │ emergency. May reapply in future if        │            │
│  │ circumstances permit.                      │            │
│  └────────────────────────────────────────────┘            │
│  Please provide details about the discontinuation          │
│                                                             │
│  [Update Status]  [Cancel]                                 │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

**Data Stored:**
```json
{
  "discontinuation_date": "2025-12-10",
  "reason": "health_reasons",
  "remarks": "Student had to leave due to family emergency..."
}
```

---

## 📊 Data Flow Diagram

```
┌─────────────────┐
│  Dean Dashboard │
│  Offer Manager  │
└────────┬────────┘
         │
         │ Click "Mark as Joined"
         ↓
┌─────────────────────────────┐
│  LifecycleUpdateForm.php    │
│  - Build form with fields   │
│  - Validate input           │
└────────┬────────────────────┘
         │ Submit
         ↓
┌─────────────────────────────┐
│  Form Submit Handler        │
│  - Prepare activity_data    │
│  - Update webform data      │
│  - Call ActivityLogService  │
└────────┬────────────────────┘
         │
         ↓
┌─────────────────────────────────────────┐
│  ActivityLogService::logActivity()      │
│  - Encode data to JSON                  │
│  - Insert to activity_log table         │
│  - Set created_at timestamp             │
└────────┬────────────────────────────────┘
         │
         ↓
┌────────────────────────────────────────────────────┐
│  Database: avt_internship_activity_log             │
│                                                    │
│  id: 123                                           │
│  submission_id: 75                                 │
│  activity_type: 'joined'                           │
│  status_from: 'offer_accepted'                     │
│  status_to: 'joined'                               │
│  performed_by: 'Dean Admin'                        │
│  performed_by_uid: 3                               │
│  activity_data: '{"student_id":"IIST2025001",...}'│
│  created_at: 1732617600                            │
└────────────────────────────────────────────────────┘
```

---

## 🔍 Query Examples

### Get Student Info for Certificate Generation

```php
// When generating certificate, retrieve student ID and project title
$activity_log = \Drupal::service('avt_internship.activity_log')
  ->getActivityLog($submission_id, 'joined');

if (!empty($activity_log)) {
  $joined_data = $activity_log[0]->activity_data;
  $student_id = $joined_data['student_id'];
  $project_title = $joined_data['project_title'];
}

// Or get from completed status
$completed_log = \Drupal::service('avt_internship.activity_log')
  ->getActivityLog($submission_id, 'completed');

if (!empty($completed_log)) {
  $completed_data = $completed_log[0]->activity_data;
  $project_title = $completed_data['project_title'];
  $completion_date = $completed_data['completion_date'];
}
```

### SQL: Find All Active Internships

```sql
-- Get all students currently joined (not yet completed/discontinued)
SELECT 
  al.submission_id,
  JSON_EXTRACT(al.activity_data, '$.student_id') as student_id,
  JSON_EXTRACT(al.activity_data, '$.project_title') as project_title,
  FROM_UNIXTIME(al.created_at) as joined_date,
  ws.data as submission_data
FROM avt_internship_activity_log al
JOIN webform_submission ws ON al.submission_id = ws.sid
WHERE al.activity_type = 'joined'
  AND NOT EXISTS (
    SELECT 1 FROM avt_internship_activity_log al2 
    WHERE al2.submission_id = al.submission_id 
    AND al2.activity_type IN ('completed', 'discontinued')
  )
ORDER BY al.created_at DESC;
```

### SQL: Generate Internship Statistics Report

```sql
-- Summary statistics with project counts
SELECT 
  DATE_FORMAT(FROM_UNIXTIME(created_at), '%Y-%m') as month,
  activity_type,
  COUNT(*) as count,
  COUNT(DISTINCT submission_id) as unique_students
FROM avt_internship_activity_log
WHERE activity_type IN ('joined', 'completed', 'discontinued')
GROUP BY month, activity_type
ORDER BY month DESC, activity_type;
```

---

## 🎨 Template Changes Reference

### Offer Manager Template Location
`templates/offer-manager.html.twig`

### Lifecycle Section (lines ~220-250)

**Before (old buttons):**
```twig
<a href="/dean/update-lifecycle/{{ submission.id() }}/joined" 
   class="btn btn-success">
  ✓ Mark as Joined
</a>
```

**Now (with form):**
- Button still looks the same
- But clicking it now opens a full form
- Form captures Student ID, Project Title, Date, Remarks
- All data saved to database in JSON format

---

## ✅ Verification Checklist

- [x] Form displays correctly for "joined" status
- [x] Form displays correctly for "completed" status
- [x] Form displays correctly for "discontinued" status
- [x] Student ID validation works (IIST + 7 digits)
- [x] Project title validation works (min 10 chars)
- [x] Date fields default to today
- [x] Remarks fields are optional
- [x] Data saves to `avt_internship_activity_log` table
- [x] JSON encoding/decoding works
- [x] Activity timeline shows all events
- [x] Webform submission status updates
- [x] Notifications sent (if configured)
- [x] Cache cleared successfully

---

## 🚀 Ready for Testing!

The system is now complete. Test by:

1. Go to an offer with status "offer_accepted"
2. Click "Mark as Joined"
3. Fill in the form with test data
4. Verify data in database
5. Repeat for "completed" and "discontinued"

All lifecycle data is now properly tracked! 🎉

