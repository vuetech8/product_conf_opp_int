# Faculty Sync API - Department Validation

## Overview
The `avt_faculty_sync_api` module has been updated to enforce strict department validation. The module will now **ONLY** sync faculty members whose departments already exist in the Department taxonomy.

## What Changed

### ✅ Module Status
- **Module Enabled**: Yes
- **Location**: `/web/modules/custom/avt_faculty_sync_api`

### 🔄 Key Changes Made

#### 1. **Department Validation (No Auto-Creation)**
- **Previous Behavior**: Module automatically created new department terms if they didn't exist
- **New Behavior**: Module validates against existing departments only
- **Impact**: Faculty with non-existent departments will be marked as FAILED

#### 2. **Enhanced Error Reporting**
The sync report now includes:
- **Department Column**: Shows the department from API for each faculty member
- **Failed Records Section**: 
  - Displays which department the faculty belongs to
  - Shows available departments in the error message
  - Provides clear guidance on what needs to be fixed

#### 3. **Department Matching Logic**
The module tries multiple matching strategies:
1. **Exact Match**: Case-sensitive exact name match
2. **Case-Insensitive**: Matches ignoring case differences
3. **Normalized Match**: Removes special characters, extra spaces

If no match is found, the record fails with details.

## How to Use

### Step 1: Ensure Departments Exist
Before running faculty sync, verify all departments exist in:
- **Path**: `/admin/structure/taxonomy/manage/department/overview`
- **Current Departments** (from screenshot):
  - Aerospace
  - Avionics
  - Chemistry
  - Earth and Space Sciences
  - Humanities and Social Sciences
  - Mathematics
  - Physics

### Step 2: Run Faculty Sync
1. Navigate to: `/admin/config/avt-internship/faculty-sync`
2. Enter API URL: `https://events.iist.ac.in/people_api1.php?type=faculty`
3. Set batch size (recommended: 25-50)
4. Click "Preview Data" to see what will be synced
5. Click "Start Sync" to process

### Step 3: Review Results

#### Success Records Will Show:
- ✅ ID, Name, Email, **Department**, Action (Created/Updated)

#### Failed Records Will Show:
- ❌ ID, Name, Email, **Department (from API)**, Failure Reason
- Error message will include: "Department 'X' does not exist in taxonomy. Available departments: A, B, C..."

### Step 4: Fix Failed Records

For each failed record, you have two options:

**Option A: Create Missing Department**
1. Go to `/admin/structure/taxonomy/manage/department/overview`
2. Click "+ Add term"
3. Enter the exact department name from the API
4. Save
5. Re-run the sync

**Option B: Correct Source Data**
- If the department name in the API is incorrect or misspelled
- Correct the data at the source (API side)
- Re-run the sync

## Example Error Message

```
Department 'Computer Science' does not exist in taxonomy. 
Available departments: Aerospace, Avionics, Chemistry, Earth and Space Sciences, 
Humanities and Social Sciences, Mathematics, Physics. 
Please create this department first or correct the department name.
```

## Benefits

### ✅ Data Integrity
- Prevents accidental creation of duplicate or misspelled departments
- Maintains controlled taxonomy vocabulary
- Ensures consistency with existing department structure

### ✅ Clear Reporting
- Shows exactly which faculty members failed and why
- Lists their departments from the API
- Provides actionable information to fix issues

### ✅ Easy Troubleshooting
- Department mismatches are clearly identified
- Available departments are listed in error messages
- Admin can quickly identify what needs to be created

## Technical Details

### Modified Files
1. **FacultySyncService.php**
   - `getDepartmentTermId()`: Removed auto-creation logic, added available departments list
   - `processFacultyRecord()`: Added pre-validation, throws exception for missing departments
   - `processBatchChunk()`: Enhanced error tracking for department issues

2. **FacultySyncForm.php**
   - Added "Department" column to success table
   - Added "Department (from API)" column to failed records table
   - Added warning message explaining department requirements

### Error Handling
- Department validation happens BEFORE user creation
- Users are NOT created if department doesn't exist
- Detailed exception messages include available departments
- All department mismatches are logged

## Troubleshooting

### Issue: Many faculty failing due to department mismatch
**Solution**: 
1. Export the failed records (visible in the report)
2. Review the department names from API
3. Create missing departments in bulk
4. Re-run sync

### Issue: Department exists but not matching
**Possible Causes**:
- Extra spaces in department name
- Special characters
- Different capitalization

**Solution**: Check the exact spelling in the taxonomy and adjust either the taxonomy term or source data to match exactly.

## Future Enhancements

Possible future improvements:
- CSV export of failed records
- Bulk department creation from API data
- Department mapping configuration (map API names to taxonomy terms)
- Email notifications for failed syncs
