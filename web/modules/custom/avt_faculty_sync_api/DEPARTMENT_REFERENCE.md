# Department Reference - IIST Opportunity Portal

## Current Departments in System
Based on the taxonomy configured in Drupal (as of 22 Dec 2025):

| Term ID | Department Name                    | Status |
|---------|-------------------------------------|--------|
| 49      | Aerospace                          | ✅ Active |
| 51      | Avionics                           | ✅ Active |
| 52      | Chemistry                          | ✅ Active |
| 50      | Earth and Space Sciences           | ✅ Active |
| 54      | Humanities and Social Sciences     | ✅ Active |
| 55      | Mathematics                        | ✅ Active |
| 56      | Physics                            | ✅ Active |

## Faculty Sync Validation

When syncing faculty from the API (`https://events.iist.ac.in/people_api1.php?type=faculty`), each faculty member's department must **exactly match** one of the departments listed above.

### Matching Rules

The system tries to match departments in the following order:

1. **Exact Match** (case-sensitive)
   - API: "Aerospace" → Matches: ✅ "Aerospace"
   
2. **Case-Insensitive Match**
   - API: "aerospace" → Matches: ✅ "Aerospace"
   - API: "AVIONICS" → Matches: ✅ "Avionics"
   
3. **Normalized Match** (removes extra spaces, special characters)
   - API: "Earth  and  Space  Sciences" → Matches: ✅ "Earth and Space Sciences"
   - API: "Humanities & Social Sciences" → Matches: ✅ "Humanities and Social Sciences"

### Common Mismatches

If the API returns departments like these, they will **FAIL**:

❌ "Computer Science" - Not in taxonomy
❌ "Mechanical Engineering" - Not in taxonomy  
❌ "Electrical Engineering" - Not in taxonomy
❌ "Administration" - Not in taxonomy
❌ "Library" - Not in taxonomy

### How to Fix Mismatches

**Option 1: Add Department to Taxonomy**
```bash
# Via Drupal UI
1. Go to: /admin/structure/taxonomy/manage/department/overview
2. Click "+ Add term"
3. Enter exact department name from API
4. Save
```

**Option 2: Correct API Data**
- Work with API maintainers to correct department names
- Ensure API returns department names that match taxonomy

## Adding New Departments

To add a new department to the system:

### Via Drupal UI
1. Navigate to: `/admin/structure/taxonomy/manage/department/overview`
2. Click the "Add term" button
3. Fill in:
   - **Name**: Exact department name (e.g., "Computer Science")
   - **Description**: Optional
4. Click "Save"

### Via Drush
```bash
# Add a single department
lando drush tct department "Computer Science"

# Verify it was created
lando drush sql-query "SELECT tid, name FROM taxonomy_term_field_data WHERE vid = 'department' ORDER BY name"
```

## Bulk Department Creation

If you need to create multiple departments at once:

```bash
# Create a list of departments
departments=(
  "Computer Science"
  "Mechanical Engineering"
  "Electrical Engineering"
)

# Loop through and create each
for dept in "${departments[@]}"; do
  echo "Creating department: $dept"
  lando drush tct department "$dept"
done

# Verify all were created
lando drush sql-query "SELECT tid, name FROM taxonomy_term_field_data WHERE vid = 'department' ORDER BY name"
```

## Checking Faculty Department Distribution

To see which departments have faculty assigned:

```bash
lando drush sql-query "
  SELECT 
    t.name as department,
    COUNT(u.uid) as faculty_count
  FROM taxonomy_term_field_data t
  LEFT JOIN user__field_department ufd ON t.tid = ufd.field_department_target_id
  LEFT JOIN users_field_data u ON ufd.entity_id = u.uid AND u.status = 1
  WHERE t.vid = 'department'
  GROUP BY t.tid, t.name
  ORDER BY faculty_count DESC, t.name
"
```

## Troubleshooting

### Problem: Faculty sync failing for existing departments
**Check:**
1. Exact spelling (including spaces)
2. Character encoding issues
3. Hidden characters in API response

**Debug:**
```bash
# Check what the API is returning
curl -s "https://events.iist.ac.in/people_api1.php?type=faculty" | jq '.[0:5] | .[] | {name: .name, department: .department_name}'
```

### Problem: Need to see failed syncs
**View logs:**
```bash
# Recent sync activity
lando drush watchdog:show --filter=avt_faculty_sync_api --count=50

# Department-specific errors
lando drush watchdog:show --filter=avt_faculty_sync_api | grep -i "department"
```

## Related Files

- **Module Location**: `/web/modules/custom/avt_faculty_sync_api/`
- **Service**: `src/Service/FacultySyncService.php`
- **Form**: `src/Form/FacultySyncForm.php`
- **Documentation**: `DEPARTMENT_VALIDATION.md`
- **Test Script**: `test_sync.sh`
