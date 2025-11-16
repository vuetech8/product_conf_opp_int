# Webform Assignment Implementation Guide

## Overview
This implementation uses the built-in webform submission features to handle assignment workflow without requiring additional content types or modules.

## Key Components

### 1. WebformAssignmentService
- **Location**: `src/Service/WebformAssignmentService.php`
- **Purpose**: Core assignment logic using built-in webform submission fields
- **Key Methods**:
  - `assignSubmissionToFaculty($submission_id, $faculty_uid, $notes)`
  - `getAssignedSubmissions()` - Get submissions for current user
  - `getUnassignedSubmissions($webform_id)` - Get submissions with uid=0
  - `bulkAssignSubmissions($assignments, $notes)`

### 2. AssignmentForm
- **Location**: `src/Form/AssignmentForm.php`
- **URL**: `/admin/internship/assignments/internship_application`
- **Purpose**: Admin interface for assigning submissions to faculty
- **Features**:
  - Individual assignment selection
  - Bulk assignment option
  - Assignment notes
  - Faculty member selection

### 3. FacultyAssignmentController
- **Location**: `src/Controller/FacultyAssignmentController.php`
- **URL**: `/faculty/assignments`
- **Purpose**: Faculty dashboard showing their assigned submissions
- **Features**:
  - List of assigned submissions
  - Student name extraction
  - Submission status display
  - Quick action links

## Built-in Webform Fields Used

### Assignment Fields
- **uid**: Webform submission owner (0 = unassigned, >0 = assigned to user)
- **notes**: Assignment notes and tracking information
- **sticky**: Priority flag for important assignments
- **locked**: Prevents modification when needed

### Access Control
- **Webform Settings → Access Tab**: Role-based permissions for view_any, edit_any, delete_any
- **Role Permissions**: Faculty, academic head, department admin access levels

## Usage Workflow

### 1. Admin Assignment Process
```
1. Go to /admin/internship/assignments/internship_application
2. View unassigned submissions (uid = 0)
3. Select faculty member for each submission
4. Add assignment notes (optional)
5. Save assignments or use bulk assign
```

### 2. Faculty Review Process
```
1. Go to /faculty/assignments
2. View all assigned submissions (uid = current_user_id)
3. Click on submission to review details
4. Add notes or status updates
5. Mark as completed when done
```

### 3. Assignment Data Flow
```
Submission Created → uid = 0 (unassigned)
                ↓
Admin Assigns → uid = faculty_user_id
                ↓
Faculty Reviews → notes += review_comments
                ↓
Completion → sticky = FALSE, notes += completion_status
```

## Permissions Required

### New Permission
Add to `avt_internship.permissions.yml`:
```yaml
assign internship submissions:
  title: 'Assign internship submissions to faculty'
  description: 'Allows assigning webform submissions to faculty members'
  restrict access: true
```

### Role Assignments
- **super_admin**: All permissions
- **department_admin**: assign internship submissions
- **academic_head**: assign internship submissions  
- **faculty**: view own assigned submissions
- **student**: submit applications only

## Integration Steps

### 1. Install Assignment System
```bash
# Clear cache to register new services
lando drush cr

# Enable assignment permissions for roles
lando drush user-role-add-perm department_admin 'assign internship submissions'
lando drush user-role-add-perm academic_head 'assign internship submissions'
```

### 2. Update Webform Settings
1. Go to `/admin/structure/webform/manage/internship_application/settings/access`
2. Set role permissions:
   - **View any submission**: faculty, academic_head, department_admin, super_admin
   - **Edit any submission**: academic_head, department_admin, super_admin
   - **Delete any submission**: department_admin, super_admin

### 3. Test Assignment Workflow
```bash
# Create test submission
lando drush webform:submit internship_application

# Assign via code (testing)
lando drush ev "
\$service = \Drupal::service('avt_internship.assignment_service');
\$submissions = \$service->getUnassignedSubmissions('internship_application');
if (\$submissions) {
  \$submission = reset(\$submissions);
  \$faculty_uid = 3; // Replace with actual faculty user ID
  \$result = \$service->assignSubmissionToFaculty(\$submission->id(), \$faculty_uid, 'Test assignment');
  echo \$result ? 'Assignment successful' : 'Assignment failed';
}
"
```

## Benefits of This Approach

### ✅ Advantages
1. **Uses Built-in Features**: No custom entities or complex relationships
2. **Simple Architecture**: Single webform submission entity handles everything  
3. **Role-based Security**: Leverages existing Drupal user/role system
4. **Scalable**: Can handle large numbers of submissions efficiently
5. **Maintainable**: Less custom code to maintain
6. **Familiar Interface**: Uses standard Drupal forms and controllers

### ✅ Core Features Available
- Assignment tracking via uid field
- Notes and communication via notes field
- Priority flagging via sticky field
- Access control via built-in webform permissions
- Bulk operations support
- Faculty dashboard with assigned submissions
- Admin assignment interface

### ⚠️ Considerations
1. **UI Customization**: May need custom styling for assignment interface
2. **Notification Integration**: Will need to integrate with AVT Communication module
3. **Reporting**: May need custom Views for assignment reports
4. **Workflow States**: Limited to basic states (assigned/unassigned/priority)

## Next Steps

1. **Test the assignment system** with real webform submissions
2. **Customize the assignment form** UI/UX as needed  
3. **Integrate with AVT Communication** for assignment notifications
4. **Create assignment Views** for reporting and analytics
5. **Add workflow states** if needed (in_review, completed, etc.)

This implementation provides a solid foundation for assignment management while keeping the architecture simple and maintainable.