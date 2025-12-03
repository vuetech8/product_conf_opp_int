# Webform Fields Removal Plan

## ✅ **Decision: Remove Both Faculty and Admin Review Sections from Webform**

### **Why Remove?**

**1. Faculty Review Section (Deprecated)**
- ❌ Can only store 1 status per submission
- ❌ Multi-preference needs 3 separate statuses
- ✅ **Replacement**: `avt_internship_faculty_reviews` table

**2. Admin Processing Section (Deprecated)**  
- ❌ `application_status` is single-valued
- ❌ Can't track 3 separate offer statuses
- ❌ Can't support progressive offer workflow
- ✅ **Replacement**: `avt_internship_offer_tracking` table

---

## **New Architecture:**

```
┌──────────────────────────────────────────────────────────────┐
│                    WEBFORM (Student Data Only)                │
├──────────────────────────────────────────────────────────────┤
│  ✅ Personal Details                                          │
│  ✅ Qualifications                                            │
│  ✅ Topic Preferences (1st, 2nd, 3rd)                        │
│  ✅ Reference Details                                         │
│  ✅ Resume Upload                                             │
│                                                                │
│  ❌ Faculty Review Section (REMOVED)                          │
│  ❌ Admin Processing Section (REMOVED)                        │
└──────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────┐
│               CUSTOM TABLES (Review & Processing)             │
├──────────────────────────────────────────────────────────────┤
│                                                                │
│  ✅ avt_internship_faculty_reviews                            │
│     - Multiple rows per submission (one per preference)       │
│     - Fields: submission_id, faculty_uid, preference_number,  │
│               topic_id, review_status, selection_priority,    │
│               faculty_comments, reviewed_at                   │
│                                                                │
│  ✅ avt_internship_offer_tracking                             │
│     - Multiple rows per submission (progressive offers)       │
│     - Fields: submission_id, preference_number, offer_status, │
│               offered_topic_id, offered_faculty_uid,          │
│               offer_sent_date, student_response, etc.         │
│                                                                │
└──────────────────────────────────────────────────────────────┘
```

---

## **Data Flow:**

```
1. Student submits webform
   ↓
   Webform creates submission with:
   - Student data (name, email, qualifications)
   - 3 topic preferences
   - Reference details
   ↓

2. Faculty reviews (custom form)
   ↓
   Saves to: avt_internship_faculty_reviews
   - Row 1: Pref 1 review
   - Row 2: Pref 2 review  
   - Row 3: Pref 3 review
   ↓

3. Dean SA views submission (custom dashboard)
   ↓
   Reads from:
   - Webform: Student data
   - faculty_reviews: All 3 faculty reviews
   ↓

4. Dean SA sends offer (progressive system)
   ↓
   Saves to: avt_internship_offer_tracking
   - Row 1: 1st preference offer (unlocked)
   - Row 2: 2nd preference (locked, fallback)
   - Row 3: 3rd preference (locked, fallback)
   ↓

5. Student responds to offer
   ↓
   Updates: offer_tracking.student_response
   - If rejected → unlock next preference
   - If accepted → lock remaining preferences
```

---

## **Implementation Steps:**

### **Step 1: Remove Webform Sections (Manual)**

**Option A: Edit in UI**
1. Go to: `/admin/structure/webform/manage/application_for_iist_summer_inte`
2. Delete `faculty_review_section` fieldset
3. Delete `admin_processing_section` fieldset
4. Save

**Option B: Export/Import Config**
```bash
# Export current config
lando drush config:export --yes

# Edit: config/sync/webform.webform.application_for_iist_summer_inte.yml
# Remove the two sections

# Import modified config
lando drush config:import --yes
```

**Option C: Programmatic (Recommended)**
```php
// In avt_internship.install or update hook
function avt_internship_update_9009() {
  $webform = \Drupal\webform\Entity\Webform::load('application_for_iist_summer_inte');
  if ($webform) {
    $elements = $webform->getElementsDecoded();
    
    // Remove deprecated sections
    unset($elements['faculty_review_section']);
    unset($elements['admin_processing_section']);
    
    $webform->setElements($elements);
    $webform->save();
    
    return t('Removed deprecated faculty and admin review sections from webform.');
  }
}
```

---

### **Step 2: Update All Code References**

**Files that reference webform fields (need updating):**

1. **Dean SA Dashboard**
   - Currently reads `application_status` from webform
   - Change to: Read from `offer_tracking` table

2. **Faculty Dashboard** 
   - Already fixed (uses custom Views fields)
   - ✅ No changes needed

3. **Submission View Pages**
   - Currently might show webform fields
   - Change to: Query custom tables

4. **Reports/Exports**
   - Update to pull from custom tables
   - Create custom export instead of webform export

---

### **Step 3: Create Dean SA Custom Views Fields**

Similar to faculty, create Views fields for:
- Offer Status (per preference)
- Student Response
- Progressive Offer State

---

### **Step 4: Migration (Optional)**

**For existing data in webform fields:**
```sql
-- Migrate old faculty reviews to new table (if any exist)
INSERT INTO avt_internship_faculty_reviews 
  (submission_id, faculty_uid, preference_number, review_status, faculty_comments, reviewed_at, created_at)
SELECT 
  ws.sid,
  wsd_reviewer.value, -- faculty_reviewer_id
  1, -- preference_number (assume first)
  wsd_status.value, -- faculty_review_status
  wsd_comments.value, -- faculty_comments  
  UNIX_TIMESTAMP(),
  UNIX_TIMESTAMP()
FROM webform_submission ws
LEFT JOIN webform_submission_data wsd_status 
  ON ws.sid = wsd_status.sid AND wsd_status.name = 'faculty_review_status'
LEFT JOIN webform_submission_data wsd_comments
  ON ws.sid = wsd_comments.sid AND wsd_comments.name = 'faculty_comments'
LEFT JOIN webform_submission_data wsd_reviewer
  ON ws.sid = wsd_reviewer.sid AND wsd_reviewer.name = 'faculty_reviewer_id'
WHERE wsd_status.value IS NOT NULL
  AND wsd_status.value != ''
  AND NOT EXISTS (
    SELECT 1 FROM avt_internship_faculty_reviews 
    WHERE submission_id = ws.sid
  );
```

---

## **Benefits:**

✅ **Clean Data Model**
- Webform = student data only
- Custom tables = all processing/workflow

✅ **Flexible Multi-Preference**
- Can handle any number of preferences
- Each preference has independent status

✅ **Progressive Offers**
- Track offer state per preference
- Support fallback logic

✅ **Better UI**
- Custom forms for faculty
- Custom dashboard for Dean SA
- Not constrained by webform limitations

✅ **Accurate Reporting**
- Query exactly what you need
- No ambiguous single-field summaries

---

## **Backwards Compatibility:**

**Old submissions:**
- Can migrate data if needed
- OR: Keep old system for old submissions (they work fine)

**New submissions:**
- Pure custom table approach
- Clean, no webform field clutter

---

## **Recommendation:**

1. **Remove webform sections** (they're not needed, just clutter)
2. **Update hook 9009** to remove them programmatically
3. **Update Dean SA dashboard** to read from offer_tracking
4. **Test with new submissions**
5. **(Optional) Migrate old data** if you want consistency

The webform should **only store student application data**, not review/processing data. All workflow logic belongs in custom tables.

**Would you like me to create the update hook to remove these sections?**
