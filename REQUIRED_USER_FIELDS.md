# Required User Fields for Faculty Sync

## Current Status
Based on the user field management page, you currently have only **3 fields**:
- ✅ `field_date_of_birth` (Date)
- ✅ `field_force_password_change` (Boolean)
- ✅ `user_picture` (Image)

## Missing Fields Required for Faculty Sync

The faculty sync module needs the following fields to store faculty data from the API:

### 1. **field_full_name** ❌ MISSING
- **Label**: Full Name
- **Field Type**: Text (plain)
- **Max Length**: 255
- **Required**: Yes
- **Description**: Faculty member's full name with title (e.g., "Dr. Biswajit Pathak")
- **API Source**: Concatenation of `sname` + `name`

### 2. **field_department_code** ❌ MISSING
- **Label**: Department Code
- **Field Type**: Text (plain)
- **Max Length**: 10
- **Required**: No
- **Description**: Short code for the department (e.g., "PH" for Physics)
- **API Source**: `department_code`

### 3. **field_department** ❌ MISSING
- **Label**: Department
- **Field Type**: Entity reference (Taxonomy term)
- **Vocabulary**: department
- **Required**: Yes
- **Description**: Reference to the Department taxonomy term
- **API Source**: `department_name` (matched against taxonomy)

### 4. **field_staff_code** ❌ MISSING
- **Label**: Staff Code / ID
- **Field Type**: Text (plain)
- **Max Length**: 20
- **Required**: Yes
- **Description**: Unique staff identifier from IIST system (e.g., "CD00298")
- **API Source**: `id`

## Optional Additional Fields (Recommended)

These fields are available in the API but not currently used by the sync module. You may want to create them:

### 5. **field_designation** (Optional)
- **Label**: Designation
- **Field Type**: Text (plain)
- **Max Length**: 100
- **Required**: No
- **Description**: Faculty designation/position
- **API Source**: `designation_name` (e.g., "Visiting Faculty", "Professor")

### 6. **field_designation_code** (Optional)
- **Label**: Designation Code
- **Field Type**: Text (plain)
- **Max Length**: 10
- **Required**: No
- **Description**: Code for designation
- **API Source**: `designation_code`

### 7. **field_mobile** (Optional)
- **Label**: Mobile Number
- **Field Type**: Telephone
- **Required**: No
- **Description**: Faculty mobile number
- **API Source**: `mobile`

### 8. **field_staff_category** (Optional)
- **Label**: Staff Category
- **Field Type**: Text (plain)
- **Max Length**: 10
- **Required**: No
- **Description**: Staff category code (e.g., "F" for Faculty)
- **API Source**: `staff_category`

## How to Create These Fields

### Step 1: Access Field Management
Navigate to: `/admin/config/people/accounts/fields`

### Step 2: Create Each Field

For each missing field, follow these steps:

#### Creating field_full_name:
1. Click "+ Create a new field"
2. Select "Text (plain)" as field type
3. Set label: "Full Name"
4. Set machine name: `field_full_name`
5. Click "Save and continue"
6. Set "Maximum length": 255
7. Click "Save field settings"
8. Check "Required field"
9. Click "Save settings"

#### Creating field_department_code:
1. Click "+ Create a new field"
2. Select "Text (plain)" as field type
3. Set label: "Department Code"
4. Set machine name: `field_department_code`
5. Click "Save and continue"
6. Set "Maximum length": 10
7. Click "Save field settings"
8. Leave "Required field" unchecked
9. Click "Save settings"

#### Creating field_department:
1. Click "+ Create a new field"
2. Select "Entity reference" as field type
3. Set label: "Department"
4. Set machine name: `field_department`
5. Click "Save and continue"
6. Under "Reference type", select "Taxonomy term"
7. Under "Vocabulary", select "department"
8. Click "Save field settings"
9. Check "Required field"
10. Click "Save settings"

#### Creating field_staff_code:
1. Click "+ Create a new field"
2. Select "Text (plain)" as field type
3. Set label: "Staff Code"
4. Set machine name: `field_staff_code`
5. Click "Save and continue"
6. Set "Maximum length": 20
7. Click "Save field settings"
8. Check "Required field"
9. Click "Save settings"

## Quick Create via Drush (Alternative Method)

If you prefer command line, you can create fields using Drush:

```bash
# Create field_full_name
lando drush field-create user field_full_name \
  --label="Full Name" \
  --type=string \
  --cardinality=1 \
  --required

# Create field_department_code
lando drush field-create user field_department_code \
  --label="Department Code" \
  --type=string \
  --cardinality=1

# Create field_department (entity reference to taxonomy)
lando drush field-create user field_department \
  --label="Department" \
  --type=entity_reference \
  --target-type=taxonomy_term \
  --target-bundle=department \
  --cardinality=1 \
  --required

# Create field_staff_code
lando drush field-create user field_staff_code \
  --label="Staff Code" \
  --type=string \
  --cardinality=1 \
  --required
```

## Verify Fields After Creation

Check that all required fields exist:

```bash
lando drush field-list user | grep -E "(field_full_name|field_department_code|field_department|field_staff_code|field_force_password_change)"
```

Expected output should show all 5 fields.

## Testing After Field Creation

1. **Clear cache**: 
   ```bash
   lando drush cr
   ```

2. **Test faculty sync**:
   - Navigate to: `/admin/config/avt-internship/faculty-sync`
   - Enter API URL: `https://events.iist.ac.in/people_api1.php?type=faculty`
   - Click "Preview Data" to verify
   - Click "Start Sync" to process

3. **Verify user was created**:
   - Go to: `/admin/people`
   - Find a faculty user
   - Click "Edit"
   - Verify all fields are populated:
     - Full Name should have value
     - Department should reference a taxonomy term
     - Department Code should be populated
     - Staff Code should be populated

## Summary

**Minimum Required (Must Create):**
- ✅ field_force_password_change (Already exists)
- ❌ field_full_name (MUST CREATE)
- ❌ field_department_code (MUST CREATE)
- ❌ field_department (MUST CREATE - Entity Reference)
- ❌ field_staff_code (MUST CREATE)

**Optional (Recommended for Future):**
- field_designation
- field_designation_code
- field_mobile
- field_staff_category

**Total to create immediately: 4 fields**

Once these 4 fields are created, the faculty sync will work properly and store all faculty information from the API.
