# Status Field Values - System-Wide Consistency

## ✅ FIXED: All Status Values Now Consistent

### **Faculty Review Status** (`faculty_review_status`)
**Used by:** Faculty members when reviewing student applications  
**Field Type:** Select dropdown  
**Values (Static in Code):**
- `''` (empty) - Default/Not yet reviewed
- `accept` - Faculty accepts the application ✅
- `reject` - Faculty rejects the application ❌

**Storage:** Saved to `webform_submission_data` table with field name `faculty_review_status`

---

### **Application Status** (`application_status`)  
**Used by:** Dean SA to track overall application lifecycle  
**Field Type:** Select dropdown  
**Values (from Webform):**
- `submitted` - Application received
- `under_review` - Being reviewed by faculty
- `approved` - Dean SA approved (ready for offer)
- `rejected` - Application rejected
- `offer_sent` - Offer letter sent to student
- `accepted` - Student accepted offer
- `declined` - Student declined offer
- `joined` - Student joined internship
- `completed` - Internship completed
- `discontinued` - Internship discontinued

**Storage:** Saved to `webform_submission_data` table with field name `application_status`

---

### **Multi-Preference Review Status** (`review_status`)
**Used by:** Multi-preference system for tracking individual topic reviews  
**Field Type:** Database column in `avt_internship_faculty_reviews` table  
**Values (Static in Code):**
- `pending` - Not yet reviewed
- `accept` - Faculty accepts this topic preference ✅
- `reject` - Faculty rejects this topic preference ❌

**Storage:** Saved to `avt_internship_faculty_reviews.review_status` column

---

## 🎯 **Key Changes Made:**

### 1. **FacultyReviewForm.php**
- ✅ Standard form now uses: `accept`, `reject`
- ✅ Multi-preference form now uses: `accept`, `reject`
- ✅ Removed "Needs Revision" option completely
- ✅ All validation checks updated to use `accept` instead of `approved`
- ✅ Priority field visibility controlled by `accept` status
- ✅ Success messages updated

### 2. **MultiPreferenceReviewService.php**
- ✅ Method documentation updated: `accept`, `reject`, `pending`
- ✅ Database queries updated to check for `accept` instead of `approved`
- ✅ Statistics array updated: `accept`, `reject` keys
- ✅ Method renamed conceptually: isPreferenceApproved → checks for `accept` status

### 3. **Database Tables**
- `webform_submission_data` 
  - `faculty_review_status` values: `accept`, `reject`
  - `application_status` values: `approved`, `rejected`, etc.
- `avt_internship_faculty_reviews`
  - `review_status` values: `pending`, `accept`, `reject`

---

## 📋 **Consistency Rules:**

1. **Faculty Actions** = `accept` / `reject`
   - Faculty reviews student applications
   - Faculty reviews individual topic preferences (multi-preference)
   - Stored in `faculty_review_status` field
   - Stored in `review_status` column (multi-preference)

2. **Dean SA Actions** = `approved` / `rejected`
   - Dean SA manages overall application status
   - Dean SA sends offers, tracks lifecycle
   - Stored in `application_status` field

3. **Priority Ranking** = Only required when faculty chooses `accept`
   - 1-10 scale (1 = highest priority)
   - Only for summer internships
   - Helps Dean SA identify top candidates

---

## 🔄 **Workflow:**

1. **Student submits** → `application_status` = `submitted`
2. **Faculty reviews** → `faculty_review_status` = `accept` or `reject`
   - If multi-preference: Multiple `review_status` = `accept` or `reject`
   - Priority assigned if accepted
3. **Dean SA processes** → `application_status` = `approved` or `rejected`
4. **Offer sent** → `application_status` = `offer_sent`
5. **Student responds** → `application_status` = `accepted` or `declined`

---

## ✅ **Status Options Are Now Static**

**Decision:** Keep status options **STATIC IN CODE** (not pulled from webform)

**Reasons:**
1. ✅ Consistent across all form types
2. ✅ No dependency on webform configuration
3. ✅ Easier to maintain and debug
4. ✅ Prevents configuration drift
5. ✅ Code is the single source of truth

**Implementation:**
- Faculty forms: Hardcoded `accept`/`reject` options in PHP
- Multi-preference: Hardcoded `accept`/`reject` options in PHP
- Webform fields: Match these values in element configuration
- Database: Stores exactly what code defines

---

## 🎯 **Testing Checklist:**

- [ ] Faculty review form shows: Accept, Reject (no Needs Revision)
- [ ] Multi-preference form shows: Accept, Reject for each topic
- [ ] Priority field appears only when Accept is selected
- [ ] Priority is required when accepting summer internship
- [ ] Success message shows "accepted" not "approved"
- [ ] Database stores correct values: `accept`, `reject`
- [ ] Dean SA dashboard shows proper status badges
- [ ] Offer workflow uses correct status values

---

**Date Fixed:** December 3, 2025  
**Files Modified:** 
- `FacultyReviewForm.php` (8 changes)
- `MultiPreferenceReviewService.php` (5 changes)
