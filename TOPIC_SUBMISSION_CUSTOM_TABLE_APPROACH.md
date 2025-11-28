# Faculty Topic Submission - Custom Table Approach

## Decision: Use Custom Database Table Instead of Webform

### Why Custom Table is Better

#### 1. **Multi-Year Support**
- ✅ **Custom Table**: One table handles all years with `academic_year` field
- ❌ **Webform**: Would need separate webform for each year OR complex data mixing

```sql
-- Easy to query any year
SELECT * FROM avt_internship_topic_submissions WHERE academic_year = '2024-25';
SELECT * FROM avt_internship_topic_submissions WHERE academic_year = '2025-26';
```

#### 2. **Performance & Scalability**
- ✅ **Custom Table**: Direct database queries, proper indexes, efficient joins
- ❌ **Webform**: Overhead of webform submission entity system, slower queries

#### 3. **Data Integrity**
- ✅ **Custom Table**: 
  - Foreign key relationships
  - Unique constraints (`topic_code` + `academic_year`)
  - Proper data types for each field
  - Indexes for fast lookups
- ❌ **Webform**: All data stored as serialized text, no real foreign keys

#### 4. **Custom Workflow Control**
- ✅ **Custom Table**: Full control over approval workflow
  - Pending → Approved → Node Created
  - Pending → Revision Requested → Updated → Approved
  - Pending → Rejected
- ❌ **Webform**: Limited workflow states, requires handlers and custom code

#### 5. **Better Reporting & Analytics**
- ✅ **Custom Table**: Easy SQL queries for reports
```sql
-- Topics per faculty
SELECT faculty_uid, COUNT(*) as total_topics 
FROM avt_internship_topic_submissions 
GROUP BY faculty_uid;

-- Approval rate by year
SELECT academic_year, status, COUNT(*) 
FROM avt_internship_topic_submissions 
GROUP BY academic_year, status;
```
- ❌ **Webform**: Complex queries through webform submission API

#### 6. **Security & Token-Based Approval**
- ✅ **Custom Table**: Similar to your existing `avt_internship_reference_approvals` system
  - Secure token generation
  - Email-based approval workflow
  - Audit trail
- ❌ **Webform**: Would need custom handlers anyway

#### 7. **API & Integration**
- ✅ **Custom Table**: Clean REST API, easy to integrate with external systems
- ❌ **Webform**: Tied to Drupal's webform structure

## Database Schema

```sql
CREATE TABLE avt_internship_topic_submissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  faculty_uid INT UNSIGNED NOT NULL,
  academic_year VARCHAR(20) NOT NULL,
  internship_title VARCHAR(255),
  topic_title VARCHAR(255) NOT NULL,
  topic_code VARCHAR(50) NOT NULL,
  department_tid INT UNSIGNED NOT NULL,
  project_description LONGTEXT NOT NULL,
  eligibility_criteria TEXT,
  prerequisites TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  reviewed_by_uid INT UNSIGNED,
  review_comments TEXT,
  reviewed_at INT UNSIGNED,
  node_id INT UNSIGNED,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED,
  
  UNIQUE KEY topic_code_year (topic_code, academic_year),
  INDEX faculty (faculty_uid),
  INDEX academic_year (academic_year),
  INDEX status (status),
  INDEX department (department_tid),
  INDEX created (created_at)
);
```

## Workflow

### Faculty Submission
1. Faculty accesses `/faculty/submit-topic` (during submission period)
2. Fills out custom form (not webform)
3. Data saved to `avt_internship_topic_submissions` table
4. Status: `pending`
5. Email sent to Dean SA

### Dean Review
1. Dean accesses `/dean/topic-review`
2. Sees all pending submissions from the custom table
3. Can:
   - **Approve**: Creates `internship_topic` node, updates status to `approved`
   - **Reject**: Updates status to `rejected`, adds comments
   - **Request Revision**: Status to `revision_requested`, faculty can edit

### Faculty Dashboard
1. Shows all submissions from `avt_internship_topic_submissions`
2. Filter by year, status
3. See approved topics (from nodes)
4. See pending/rejected submissions (from table)

## Data Flow

```
Faculty Submits
      ↓
avt_internship_topic_submissions (pending)
      ↓
Dean Reviews → Dean Dashboard queries table
      ↓
Approved? → YES → Create internship_topic node
              → Update submission.status = 'approved'
              → Update submission.node_id = [new node ID]
              → Email faculty
      ↓
Rejected? → YES → Update submission.status = 'rejected'
              → Add review_comments
              → Email faculty
```

## Implementation Files

### 1. Database Schema
- **File**: `avt_internship.install`
- **Table**: `avt_internship_topic_submissions`
- **Update Hook**: `avt_internship_update_9005()`

### 2. Topic Submission Form
- **File**: `src/Form/TopicSubmissionForm.php` (NEW - to be created)
- **Route**: `/faculty/submit-topic`
- **Controller**: `FacultyTopicController::submitTopicPage()`

### 3. Dean Review Dashboard
- **File**: `src/Controller/DeanTopicReviewController.php` (NEW - to be created)
- **Route**: `/dean/topic-review`
- **Features**:
  - List pending submissions
  - Approve/Reject actions
  - Create node on approval

### 4. Faculty Topics Management
- **File**: `src/Controller/FacultyDashboardController.php`
- **Route**: `/faculty/topics-management`
- **Queries**: Both table submissions and approved nodes

## Advantages Summary

| Feature | Custom Table | Webform |
|---------|-------------|---------|
| Multi-year support | ✅ Excellent | ❌ Complex |
| Performance | ✅ Fast | ⚠️ Slower |
| Data integrity | ✅ Full control | ⚠️ Limited |
| Custom workflow | ✅ Easy | ⚠️ Complex |
| Reporting | ✅ Simple SQL | ❌ Complex API |
| Security | ✅ Token-based | ⚠️ Requires handlers |
| Maintenance | ✅ Easy | ⚠️ Webform updates |
| Year transition | ✅ Automatic | ❌ Manual setup |

## Migration from Webform (if needed)

If you had existing webform submissions, you would migrate them:

```php
// Migration script (not needed since no data yet)
$submissions = \Drupal::entityTypeManager()
  ->getStorage('webform_submission')
  ->loadByProperties(['webform_id' => 'faculty_topic_submission']);

foreach ($submissions as $submission) {
  $data = $submission->getData();
  \Drupal::database()->insert('avt_internship_topic_submissions')
    ->fields([
      'faculty_uid' => $submission->getOwnerId(),
      'academic_year' => $data['academic_year'],
      'topic_title' => $data['title'],
      // ... map other fields
    ])
    ->execute();
}
```

## Next Steps

1. ✅ Database table created (`avt_internship_topic_submissions`)
2. 🔄 Create `TopicSubmissionForm.php` (custom Drupal form)
3. 🔄 Update `FacultyTopicController::submitTopicPage()` to use new form
4. 🔄 Create `DeanTopicReviewController.php` for approval workflow
5. 🔄 Update `FacultyDashboardController::getTopicsList()` to query table
6. ✅ Remove dependency on `faculty_topic_submission` webform

## Conclusion

The custom table approach is:
- **More scalable** for multi-year usage
- **Better performance** with direct database queries
- **Easier maintenance** with proper schema
- **More secure** with controlled workflow
- **Better for reporting** and analytics
- **Follows your existing pattern** (like reference_approvals table)

This is the recommended approach for production systems handling multi-year data.
