# User Guide Update - Custom Table Architecture

## Date: December 3, 2025

## Summary

Added comprehensive documentation to the Internship System User Guide explaining the new unified custom table architecture for all internship application forms.

---

## What Was Added

### New Section: 10A. Custom Table Architecture (Multi-Preference Support)

**Location:** `/admin/internship/user-guide` → Section 10A

**Purpose:** Educate admins about the architectural changes and provide guidelines for creating/maintaining internship application webforms.

---

## Key Content Added

### 1. Architecture Overview
- **Old Approach vs New Approach** - Visual comparison with color-coded cards
- **Why Changes Were Made** - Explanation of webform field limitations
- **Unified Architecture Benefits** - Performance, scalability, maintainability

### 2. Critical Admin Notices
⚠️ **Deprecated Webform Sections Removed:**
- `faculty_review_section` - Removed from ALL forms
- `admin_processing_section` - Removed from ALL forms

✅ **Cleaned Webforms:**
- Summer Internship (`application_for_iist_summer_inte`)
- PhD Visiting Student (`application_for_phd_visiting`)
- Year Round Internship (`application_for_year_round`)

📝 **Admin Guidelines:**
- **DO NOT** add faculty review or admin processing sections back
- Webforms should contain **ONLY student application fields**
- All workflow data goes to custom tables automatically

### 3. Database Schema Documentation

**Table 1: `avt_internship_faculty_reviews`**
- Full schema table with 11 columns documented
- Data examples for multi-preference (3 rows per submission)
- Data examples for single-preference (1 row per submission)
- Usage across all internship types

**Table 2: `avt_internship_offer_tracking`**
- Full schema table with 9 columns documented
- Progressive offer logic explained
- Tracking workflow states (pending/sent/accepted/rejected/withdrawn)

### 4. Multi-Preference Detection Logic
- Automatic detection based on field cardinality
- Code example showing detection algorithm
- Configuration table for all 3 internship types:
  - Summer: Multi-preference (up to 3 faculty)
  - PhD Visiting: Single-preference (1 faculty)
  - Year Round: Single-preference (1 faculty)

### 5. Views Integration
**3 Custom Field Plugins Documented:**

1. **FacultyReviewStatusField** (`faculty_review_status_custom`)
   - Aggregated status display
   - Badges: ✅ ACCEPT, ❌ REJECT, 🔀 MIXED, ⏳ PENDING

2. **FacultyReviewPriorityField** (`faculty_review_priority_custom`)
   - Shows best (lowest) priority from accepted reviews
   - Example: Multiple accepts → shows minimum priority

3. **FacultyLastReviewField** (`faculty_last_review_custom`)
   - Most recent review timestamp
   - Format: Dec 03, 2025

**How to Use in Views:**
- Step-by-step instructions for adding custom fields
- Works automatically for all internship types

### 6. Benefits Section
**6 Key Benefits Explained:**
- ✅ True Multi-Preference Support
- ⚡ Better Performance
- 🧹 Clean Data Model
- 📈 Scalability
- ♻️ Code Reusability
- 🔮 Future-Proof Design

### 7. Admin Guidelines for New Forms

**✅ DO:**
- Create webform with student application fields only
- Add personal info, academic info, documents
- Add topic/faculty preference fields
- Configure field cardinality for multi vs single preference
- Use checkbox marking system for preferences

**❌ DO NOT:**
- Add `faculty_review_section` or similar
- Add `admin_processing_section` or similar
- Add status fields like `faculty_review_status`
- Try to store review data in webform fields

**⚡ What Happens Automatically:**
- FacultyReviewForm detects multi vs single preference
- MultiPreferenceReviewService saves to custom table
- OfferManagementService handles offers
- Views plugins display aggregated data
- Same codebase for all internship types

**✔️ Testing Checklist:**
- Student can submit application
- Faculty sees submission in dashboard
- Faculty can review with priority
- Dashboard shows correct status
- Dean SA can send offers
- Progressive offers work (multi-preference)

---

## Visual Elements Included

The documentation includes:
- 🎨 Color-coded comparison cards (red for old, green for new)
- 📊 Full database schema tables
- 💻 Code examples with syntax highlighting
- 🎯 Configuration comparison tables
- ⚠️ Warning boxes with borders
- ✅ Checklists for testing
- 📝 Data examples with formatted output
- 🔌 Plugin cards with usage instructions
- 📋 DO/DON'T sections with visual separation

---

## Admin Access

### Web Interface:
**URL:** `/admin/internship/user-guide`

Navigate to:
- Table of Contents → Section 10A
- Or scroll to "Custom Table Architecture"

### Related Documentation:
- `UNIFIED_INTERNSHIP_ARCHITECTURE.md` - Technical architecture guide
- `MULTI_PREFERENCE_ARCHITECTURE_COMPLETE.md` - Implementation details
- `FACULTY_REVIEW_ARCHITECTURE.md` - Decision rationale
- `STATUS_FIELD_VALUES.md` - Status standardization

---

## Impact on Admins

### Immediate Actions Needed:
1. ✅ Read section 10A of user guide
2. ✅ Understand why webform sections were removed
3. ✅ Review guidelines for creating new forms
4. ✅ Update existing dashboards with custom Views fields

### Long-term Benefits:
1. **Easier Maintenance** - Clear guidelines prevent errors
2. **Better Understanding** - Complete architecture documentation
3. **Faster Onboarding** - New admins have comprehensive reference
4. **Future-Proof** - Adding new internship types is simple

---

## Questions Answered

The guide now answers:

1. ❓ Why were webform sections removed?
   → Single-value limitation, couldn't support multi-preference

2. ❓ Where is review data stored?
   → Custom tables: `faculty_reviews` and `offer_tracking`

3. ❓ Can I add review sections back?
   → No, system won't use them

4. ❓ How to create new internship form?
   → Student fields + checkbox marking, rest is automatic

5. ❓ Does this work for all types?
   → Yes, same architecture for all

6. ❓ How does multi-preference detection work?
   → Checks field cardinality automatically

7. ❓ Where to see review data?
   → Use custom Views field plugins

8. ❓ What if we add 4th internship type?
   → Just create webform, system adapts

---

## File Changes

### Modified File:
`/web/modules/custom/avt_internship/src/Controller/InternshipGuideController.php`

### Changes Made:
1. Added new section 10A (approximately 400 lines)
2. Updated Table of Contents with new entry
3. Fixed section numbering (11.1 instead of 10.1)
4. Cache cleared and verified

---

## Status

| Item | Status |
|------|--------|
| Documentation Written | ✅ Complete |
| Section Added to Guide | ✅ Complete |
| TOC Updated | ✅ Complete |
| Numbering Fixed | ✅ Complete |
| Cache Cleared | ✅ Complete |
| Visual Formatting | ✅ Complete |
| Examples Included | ✅ Complete |
| Guidelines Provided | ✅ Complete |
| Testing Info Added | ✅ Complete |
| Links to Docs Added | ✅ Complete |

---

**Last Updated:** December 3, 2025  
**Status:** ✅ Live and Available at `/admin/internship/user-guide`
