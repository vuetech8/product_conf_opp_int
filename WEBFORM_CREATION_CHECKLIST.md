# Webform Creation Checklist for Faculty Dashboard

## 📋 Quick Checklist: Creating New Internship Forms

Use this checklist every time you create or modify a webform that needs faculty dashboard integration.

---

## ✅ Step-by-Step Checklist

### 1. Create the Webform
- [ ] Navigate to Structure → Webforms → Add webform
- [ ] Give it a clear name (e.g., "Application for Summer Internship 2026")
- [ ] Configure basic settings

### 2. Add Required Fields
- [ ] Add all necessary fields (name, email, etc.)
- [ ] Add **Topic Preference** fields (entity reference → node → internship_topic)
- [ ] Add **Faculty Supervisor** field (entity reference → user → faculty role)
- [ ] **Note:** You can use ANY machine names - system doesn't rely on specific names!

### 3. Configure Faculty Dashboard Access ⚠️ CRITICAL
For EACH topic preference field:
- [ ] Click **Edit** on the field
- [ ] Scroll to **"👩‍🏫 Faculty Dashboard Access"** section
- [ ] ☑️ Check "This is a Topic Preference field"
- [ ] Select preference position (1st Preference, 2nd Preference, etc.)
- [ ] Click **Save**

For the faculty supervisor field:
- [ ] Click **Edit** on the field
- [ ] Scroll to **"👩‍🏫 Faculty Dashboard Access"** section
- [ ] ☑️ Check "This is a Faculty Supervisor field"
- [ ] Click **Save**

### 4. Verify Configuration
- [ ] Go to webform's **Settings** tab
- [ ] Look for the field detection panel
- [ ] Verify all fields show either:
  - "✅ Manually Configured" (best)
  - "🔍 Auto-Detected" (good)
- [ ] **If any show "⚠️ Not Detected"** → Go back and mark with checkbox

### 5. Test Faculty Dashboard
- [ ] Login as a test faculty member
- [ ] Create a test submission selecting their topic
- [ ] Check faculty dashboard (`/faculty/submissions`)
- [ ] Verify submission appears in faculty's list
- [ ] Verify submission is accessible

### 6. Final Checks
- [ ] Test with different faculty members
- [ ] Test with multiple topic selections
- [ ] Verify email notifications are working
- [ ] Clear Drupal cache: `drush cr`

---

## 🎯 Key Points to Remember

### Machine Names Don't Matter!
You can use ANY machine names:
- ✅ `first_preference`
- ✅ `preference_1`
- ✅ `pref_1`
- ✅ `topic_choice`
- ✅ `selected_topic_1`
- ✅ `my_custom_topic_field`

### Two Ways Fields Get Detected

1. **Manual Checkbox Marking** (RECOMMENDED)
   - Most reliable
   - Full admin control
   - Works with any field configuration
   - **Always mark checkboxes for important fields!**

2. **Automatic Detection** (Fallback)
   - Works for standard entity reference fields
   - Analyzes field type and target
   - May not catch custom configurations
   - Don't rely on this alone!

### What Changed Recently?

**❌ REMOVED:** Hardcoded field name arrays
- System NO LONGER guesses field names
- No more maintaining lists like: preference_1, pref_1, topic_choice_1, etc.
- Cleaner, simpler code
- Forces proper configuration

**✅ NEW:** Checkbox-based marking
- Explicit control in field settings
- Visual confirmation in UI
- Works with any naming convention
- Better developer experience

---

## 🚨 Common Mistakes to Avoid

### ❌ DON'T:
- **DON'T** assume fields will "just work" without marking
- **DON'T** rely on specific machine names
- **DON'T** skip verification in Settings tab
- **DON'T** forget to test with faculty login
- **DON'T** create custom field types without proper entity reference

### ✅ DO:
- **DO** use checkboxes to mark every important field
- **DO** verify in Settings tab after configuration
- **DO** use standard entity reference field types
- **DO** test with real faculty accounts
- **DO** clear cache after webform changes

---

## 📊 Field Detection Criteria

### Topic Preference Fields (Auto-Detection)
The system automatically detects fields with:
- Field type: `webform_entity_select` or `entity_autocomplete`
- Target type: `node`
- Target bundle: `internship_topic` (or appropriate selection settings)

### Faculty Supervisor Fields (Auto-Detection)
The system automatically detects fields with:
- Field type: `webform_entity_select` or `entity_autocomplete`
- Target type: `user`
- Role filter: `faculty` (or machine name contains "faculty"/"supervisor")

**Note:** Auto-detection is a fallback. Always use checkboxes for guaranteed results!

---

## 🔧 Troubleshooting

### Problem: Faculty can't see submissions

**Solution:**
1. Check Settings tab → Field detection panel
2. If fields show "⚠️ Not Detected":
   - Edit each field
   - Check the appropriate checkbox
   - Save and verify again
3. Clear cache: `drush cr`
4. Test again

### Problem: Some submissions visible, others not

**Solution:**
1. Check if student selected faculty's topics
2. Verify topic has `field_faculty_supervisor` set correctly
3. Check webform Access tab settings
4. Review submission data to see which fields were filled

### Problem: Checkbox doesn't appear when editing field

**Solution:**
1. Verify field type is entity reference
2. Check target type is either `node` or `user`
3. Ensure `avt_internship` module is enabled
4. Clear cache: `drush cr`

---

## 📚 Additional Resources

- **Detailed Guide:** `CHECKBOX_FIELD_MARKING_GUIDE.md`
- **Technical Details:** `INTELLIGENT_FIELD_DETECTION_GUIDE.md`
- **System Architecture:** `FACULTY_ACCESS_SYSTEM_ARCHITECTURE.md`
- **Main Module Guide:** `web/modules/custom/avt_internship/GUIDE.md`

---

## 🎓 For Developers

### Code Location
- **Service:** `web/modules/custom/avt_internship/src/Service/FacultySubmissionAccessService.php`
- **Hooks:** `web/modules/custom/avt_internship/avt_internship.module`

### Detection Methods
```php
// Priority 1: Manual marking (recommended)
$this->findManuallyMarkedTopicFields($elements, $topic_fields);

// Priority 2: Auto-detection (fallback)
if (empty($topic_fields)) {
  $this->findTopicFieldsRecursive($elements, $topic_fields);
}

// Field properties used:
// - #faculty_topic_field => TRUE/FALSE
// - #faculty_supervisor_field => TRUE/FALSE  
// - #topic_preference_position => '1'/'2'/'3'/'4'/'5'
```

### Important: No Hardcoded Fallbacks
```php
// ❌ OLD CODE (removed):
if (empty($topic_fields)) {
  $topic_fields = [
    'first_preference', 'second_preference', 'preference_1', 
    'pref_1', 'topic_choice_1', ... // 30+ names!
  ];
}

// ✅ NEW CODE (current):
if (empty($topic_fields)) {
  return FALSE; // Forces proper configuration
}
```

---

## 🎯 Summary

**The Golden Rule:**
> When creating webforms for faculty dashboard, ALWAYS mark fields with checkboxes. Don't rely on automatic detection alone!

**The Safety Net:**
> Go to Settings tab and verify all fields show as "✅ Manually Configured" or "🔍 Auto-Detected"

**The Clean Code Principle:**
> System uses only 2 layers (checkboxes + auto-detect). No hardcoded field name guessing. Clean, predictable, maintainable.
