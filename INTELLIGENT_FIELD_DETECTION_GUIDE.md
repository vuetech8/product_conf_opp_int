# Intelligent Field Detection - Quick Reference Guide

## Overview

The faculty dashboard now uses **intelligent field detection with manual checkbox override** instead of hardcoded field names. This means:

✅ **No code updates needed** when you change field machine names  
✅ **Works with any naming convention** (preference_1, pref_1, topic_choice, etc.)  
✅ **Auto-adapts** to different webforms with different field names  
✅ **Manual override available** - checkbox marking for explicit control  
✅ **Future-proof** - system analyzes webform structure automatically  

---

## 🎯 Two-Layer Detection System (Simplified)

### Priority 1: Manual Checkbox Marking ✅ RECOMMENDED
- Admin explicitly marks fields using checkboxes in field settings
- Go to Build → Edit field → Check "This is a Topic Preference field" or "This is a Faculty Supervisor field"
- Most reliable method - overrides automatic detection
- Shows as "✅ Manually Configured" in Settings tab

### Priority 2: Automatic Structure Detection 🔍 FALLBACK
- System analyzes field configuration automatically
- Works if no checkboxes are marked
- Detects based on field type and entity reference target
- Shows as "🔍 Auto-Detected" in Settings tab

### ❌ REMOVED: Hardcoded Field Name Arrays
- **No longer maintained** - too complex and error-prone
- System does NOT guess field names like preference_1, pref_1, etc.
- If auto-detection fails and no checkbox marked → Field won't work
- **Solution:** Use checkboxes to mark fields explicitly  

---

## How It Works

### Topic Preference Fields

The system **automatically detects** fields that:
1. Are entity reference type (`webform_entity_select`, `entity_autocomplete`)
2. Target `node` entity type
3. Filter for `internship_topic` content type

**You can name them anything**:
- `first_preference` ✅
- `preference_1` ✅
- `pref_1` ✅
- `topic_choice_1` ✅
- `selected_topic` ✅
- `research_area` ✅

### Faculty Supervisor Fields

The system **automatically detects** fields that:
1. Are entity reference type targeting `user` entities
2. Filter for `faculty` role
3. Match common patterns: faculty, supervisor, assigned

**You can name them anything**:
- `assigned_faculty` ✅
- `faculty_supervisor` ✅
- `supervisor` ✅
- `faculty_name` ✅
- `preferred_supervisor` ✅

---

## What This Means For You

### ✅ You CAN:
- Change field machine names anytime
- Use different field names in different webforms
- Create new webforms with custom field names
- Rename existing fields without breaking functionality

### ❌ You DON'T Need To:
- Update code when changing field names
- Maintain a list of field name variations
- Coordinate field names across forms
- Worry about breaking the system

---

## Field Configuration Requirements

### For Topic Preference Fields

**Required Settings**:
```yaml
field_name: [ANY_NAME_YOU_WANT]
'#type': webform_entity_select
'#target_type': node
'#selection_settings':
  target_bundles:
    internship_topic: internship_topic
```

**Example in Webform UI**:
- Field Type: **Entity select** or **Entity autocomplete**
- Entity Type: **Content (node)**
- Filter by Bundle: **Internship Topic** ☑️

### For Faculty Supervisor Fields

**Required Settings**:
```yaml
field_name: [ANY_NAME_YOU_WANT]
'#type': webform_entity_select
'#target_type': user
'#selection_settings':
  filter:
    type: role
    role:
      faculty: faculty
```

**Example in Webform UI**:
- Field Type: **Entity select** or **Entity autocomplete**
- Entity Type: **User**
- Filter by Role: **Faculty** ☑️

---

## Testing Checklist

After creating/modifying a webform:

1. ✅ Add topic preference fields (entity select → internship_topic)
2. ✅ Add faculty supervisor field (entity select → user with faculty role)
3. ✅ Submit a test application
4. ✅ Check faculty dashboard - submission should be visible
5. ✅ No code changes needed!

---

## Troubleshooting

### "Faculty not seeing submissions"

**Check 1: Field Configuration**
- Is the field an entity reference type?
- Does it target the correct entity (node/user)?
- Are bundles/roles filtered correctly?

**Check 2: Topics Setup**
- Are topics published?
- Is faculty set as author OR `field_faculty_supervisor`?

**Check 3: Debug Info**
```php
// Get access details with detected fields
$details = $facultyAccessService->getSubmissionAccessDetails($faculty_uid, $submission);
print_r($details['topic_fields_detected']);
print_r($details['supervisor_fields_detected']);
```

### "Need to use completely different field setup"

**No problem!** The system has a fallback layer:
1. Smart detection tries to find fields by structure
2. If nothing found, uses common naming patterns
3. System always works, even with unusual setups

---

## Examples

### Example 1: Standard Setup
```yaml
first_preference:
  '#type': webform_entity_select
  '#target_type': node
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
```
**Result**: ✅ Auto-detected, faculty sees submissions

### Example 2: Custom Names
```yaml
pref_1:
  '#type': webform_entity_select
  '#target_type': node
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
```
**Result**: ✅ Auto-detected, faculty sees submissions

### Example 3: Different Webform
```yaml
topic_choice_a:
  '#type': entity_autocomplete
  '#target_type': node
  '#selection_settings':
    target_bundles:
      internship_topic: internship_topic
```
**Result**: ✅ Auto-detected, faculty sees submissions

---

## Key Benefits Summary

| Benefit | Description |
|---------|-------------|
| 🔄 **Auto-Adaptive** | System learns field names from webform structure |
| 🛡️ **Future-Proof** | No code updates when field names change |
| 🎯 **Accurate** | Detects by type/config, not by name guessing |
| 🔧 **Maintainable** | Single source of truth (webform structure) |
| 📊 **Transparent** | Shows detected fields in debug info |
| 🌐 **Multi-Form** | Different forms can use different field names |
| ⚡ **Resilient** | Dual-layer fallback ensures it never breaks |

---

## Quick Commands

```bash
# Clear cache after any changes
lando drush cr

# Check webform structure
lando drush config:get webform.webform.YOUR_WEBFORM_ID

# View submission data
lando drush webform:submission:view SUBMISSION_ID
```

---

## Support

If submissions aren't showing up:

1. Check webform field configuration (entity type, bundle filters)
2. Verify faculty has created topics or is assigned via field_faculty_supervisor
3. Check debug info: `getSubmissionAccessDetails()` method
4. Fallback patterns are included, so system should always work

**The system is designed to be flexible and forgiving - it adapts to your field naming choices automatically!**
