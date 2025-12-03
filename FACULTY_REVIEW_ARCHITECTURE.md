# Faculty Review System - Complete Architecture

## ✅ **FINAL RECOMMENDATION: Custom Table with Views Integration**

### **Problem Statement:**
Multi-preference reviews need to store **3 separate reviews** (one per topic), but webform only has **1 faculty_review_status field**. This creates a fundamental mismatch.

---

## **Solution: Abandon Webform Fields, Use Custom Table**

### **Architecture Overview:**

```
┌─────────────────────────────────────────────────────────────┐
│                    DATA STORAGE LAYER                        │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  ✅ avt_internship_faculty_reviews (Custom Table)            │
│     ┌──────────────────────────────────────────────┐        │
│     │ id                    INT (PK)                │        │
│     │ submission_id         INT                     │        │
│     │ faculty_uid           INT                     │        │
│     │ preference_number     TINYINT (1, 2, or 3)   │        │
│     │ topic_id              INT                     │        │
│     │ review_status         VARCHAR (accept/reject)│        │
│     │ selection_priority    SMALLINT (1-10)        │        │
│     │ faculty_comments      LONGTEXT               │        │
│     │ reviewed_at           TIMESTAMP               │        │
│     │ created_at            TIMESTAMP               │        │
│     └──────────────────────────────────────────────┘        │
│                                                               │
│  ❌ Webform Fields (NOT USED - Deprecated)                   │
│     - faculty_review_status                                  │
│     - faculty_comments                                       │
│     - selection_priority                                     │
│                                                               │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                   PRESENTATION LAYER                         │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  ✅ Custom Views Fields (NEW)                                │
│     - Faculty Review Status (Custom)                         │
│       → Queries faculty_reviews table                        │
│       → Shows: ✅ ACCEPT, ❌ REJECT, 🔀 MIXED, ⏳ PENDING    │
│                                                               │
│     - Faculty Review Priority (Custom)                       │
│       → Gets best (lowest) priority from accepted reviews    │
│       → Shows: 1, 2, 3... or "—"                            │
│                                                               │
│     - Faculty Last Review Date (Custom)                      │
│       → Gets most recent review timestamp                    │
│       → Shows: "Dec 03, 2025" or "Not reviewed"             │
│                                                               │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                      DATA FLOW                               │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  1. Faculty submits multi-preference review                  │
│     ↓                                                        │
│  2. FacultyReviewForm saves to faculty_reviews table        │
│     - 3 separate rows for 3 preferences                     │
│     - Each with own status, priority, comments              │
│     ↓                                                        │
│  3. Views custom fields query faculty_reviews                │
│     - Calculate aggregated status                           │
│     - Find best priority                                    │
│     - Get latest review date                                │
│     ↓                                                        │
│  4. Dashboard displays computed values                       │
│     - ✅ ACCEPT (x2) if 2 accepts                           │
│     - 🔀 MIXED if accept + reject                           │
│     - ❌ REJECT (x3) if all rejected                        │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```

---

## **Status Display Logic:**

### **Single Preference (Standard):**
```
Faculty reviews 1 topic
  ├─ Accept → ✅ ACCEPT
  └─ Reject → ❌ REJECT
```

### **Multi-Preference (2-3 topics):**
```
Faculty reviews 2 topics
  ├─ Both Accept      → ✅ ACCEPT (x2)
  ├─ Both Reject      → ❌ REJECT (x2)
  └─ 1 Accept + 1 Reject → 🔀 MIXED (✅❌)

Faculty reviews 3 topics
  ├─ All Accept       → ✅ ACCEPT (x3)
  ├─ All Reject       → ❌ REJECT (x3)
  ├─ 2 Accept + 1 Reject → 🔀 MIXED (✅✅❌)
  └─ 1 Accept + 2 Reject → 🔀 MIXED (✅❌❌)
```

---

## **Priority Display Logic:**

- Shows **best (lowest) priority** from **accepted** reviews only
- If multiple accepts: show lowest number
- If no accepts: show "—"

**Examples:**
```
Accept topic 1 (priority 5), Accept topic 2 (priority 3)
→ Shows: 3

Reject topic 1, Accept topic 2 (priority 7), Reject topic 3  
→ Shows: 7

Reject all topics
→ Shows: —
```

---

## **Implementation Files Created:**

### **1. Views Field Plugins:**
```
/web/modules/custom/avt_internship/src/Plugin/views/field/
├── FacultyReviewStatusField.php     (Status badge)
├── FacultyReviewPriorityField.php   (Best priority)
└── FacultyLastReviewField.php       (Last review date)
```

### **2. Views Data Hook:**
```
/web/modules/custom/avt_internship/avt_internship.module
└── hook_views_data()  (Registers custom fields)
```

### **3. Form Submit Handler (Already Fixed):**
```
/web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php
└── submitMultiPreferenceReview()  (Saves to faculty_reviews table)
```

---

## **How to Use:**

### **Step 1: Edit Faculty Dashboard View**

1. Go to: **Structure → Views → Faculty Summer Internships**
2. Edit the view
3. **Remove old fields:**
   - Faculty Review Status (webform field) ❌
   - Selection Priority (webform field) ❌
   - Last Review (if using webform data) ❌

4. **Add new custom fields:**
   - Faculty Review Status (Custom) ✅
   - Faculty Review Priority (Custom) ✅
   - Faculty Last Review Date (Custom) ✅

5. Save the view

### **Step 2: Clear Cache**
```bash
lando drush cr
```

### **Step 3: Test**
- Faculty dashboard will now show data from `faculty_reviews` table
- Multi-preference reviews will display correctly
- Status shows aggregated result (MIXED, ACCEPT x2, etc.)

---

## **Benefits of This Approach:**

✅ **Accurate Multi-Preference Support**
- Each topic gets its own review
- No data loss or forced summarization

✅ **Clean Separation**
- Custom table for custom logic
- No dependency on webform limitations

✅ **Flexible Display**
- Can show detailed breakdown anywhere
- Dean SA can see all 3 reviews separately

✅ **Maintainable**
- Clear data model
- Easy to extend (add more preferences)

✅ **Performant**
- Indexed queries
- Computed fields cached by Views

---

## **Next Steps:**

1. **Update Views Configuration** (manual UI or export/import)
2. **Update Dean SA Dashboard** to show multi-preference reviews
3. **Create Export Functionality** for faculty reviews (CSV/Excel)
4. **Document for End Users** (faculty training)

---

## **Migration from Old System:**

**Existing submissions with webform fields:**
- Will continue to work
- Can be migrated to new table if needed
- OR: Keep both systems (old submissions use webform, new use custom table)

**New submissions:**
- Use custom table exclusively
- Webform fields can be hidden/deprecated

---

## **Database Query Examples:**

### **Get all reviews for a submission:**
```sql
SELECT * FROM avt_internship_faculty_reviews 
WHERE submission_id = 122
ORDER BY preference_number;
```

### **Get faculty's accepted applications:**
```sql
SELECT DISTINCT submission_id 
FROM avt_internship_faculty_reviews
WHERE faculty_uid = 7 
AND review_status = 'accept';
```

### **Count by status:**
```sql
SELECT review_status, COUNT(*) as count
FROM avt_internship_faculty_reviews
WHERE faculty_uid = 7
GROUP BY review_status;
```

---

## **Conclusion:**

This architecture provides a **clean, scalable solution** for multi-preference reviews while maintaining backwards compatibility and providing flexibility for future enhancements.

The custom table approach is **superior to webform fields** for this use case because it matches the **actual data structure** (multiple reviews per submission) instead of forcing a single-field summary.
