# Dean/SA Review Statistics Fix

## Issue Identified

The Dean/SA Review Rate was incorrectly showing **100%** when applications were still pending review. The problem was that the system was counting **ALL applications** (including those rejected by faculty) in the Dean/SA review rate calculation.

### Root Cause

**Previous Logic (Incorrect):**
```php
// Counted ALL applications for Dean/SA review rate
$dean_sa_review_rate = $total_submissions > 0 
  ? round(($dean_sa_reviewed / $total_submissions) * 100, 1) 
  : 0;

// Example: 12 total applications, 12 reviewed by Dean/SA = 100%
// But if only 4 were faculty-accepted, this is wrong!
```

**The Issue:**
- Faculty rejections should NOT count toward Dean/SA review requirements
- Only **faculty-accepted** applications (`faculty_review_status = 'accept'` or `'recommended'`) require Dean/SA review
- Applications rejected by faculty skip the Dean/SA review stage entirely

### Example Scenario (The Bug)

Looking at the screenshot provided:
- **Total Applications:** 12
- **Faculty Reviewed:** 12 (5 accepted, 7 rejected)
- **Dean/SA Should Review:** Only the 5 faculty-accepted applications
- **Dean/SA Actually Reviewed:** 1

**Before Fix (Incorrect):**
- Dean/SA Review Rate: `1 / 12 = 8.3%` or showing `12 / 12 = 100%` (wrong!)

**After Fix (Correct):**
- Dean/SA Review Rate: `1 / 5 = 20%` ✓
- Dean/SA Pending: 4 applications (the 4 faculty-accepted ones not yet reviewed)

## Solution Implemented

### Changes Made

Modified two key methods in `DeanDashboardController.php`:

#### 1. Main Dashboard Statistics (`getDeanStatistics()`)

**Added:**
```php
$faculty_accepted_total = 0; // Track only faculty-accepted applications
```

**Updated Logic:**
```php
// Only count Dean/SA reviews for faculty-accepted applications
$is_faculty_accepted = in_array($faculty_status, ['accept', 'recommended']);

if ($is_faculty_accepted) {
    $faculty_accepted_total++;
    
    // Count dean/SA reviews - based on application_status changes
    if ($dean_sa_status !== 'pending' && $dean_sa_status !== 'submitted') {
        $dean_sa_reviewed++;
    } else {
        $dean_sa_pending++;
    }
}
```

**Updated Rate Calculation:**
```php
// Dean/SA review rate is based only on faculty-accepted applications
$dean_sa_review_rate = $faculty_accepted_total > 0 
  ? round(($dean_sa_reviewed / $faculty_accepted_total) * 100, 1) 
  : 0;
```

**Updated Display:**
```php
<small>' . $dean_sa_reviewed . ' / ' . $faculty_accepted_total . ' reviewed</small>
```

#### 2. Individual Webform Statistics (`getDeanApplicationStatistics()`)

Applied the same logic for individual webform pages:
- Added `'faculty_accepted_total'` to stats array
- Only count Dean/SA reviews for faculty-accepted applications
- Updated rate calculation to use `$stats['faculty_accepted_total']` as denominator
- Updated display to show correct count

## Expected Behavior After Fix

### Dashboard Statistics

```
┌─────────────────────────────────────────────┐
│ 📊 System Statistics                        │
├─────────────────────────────────────────────┤
│                                             │
│ 📊 Total Applications: 12                   │
│ 👨‍🏫 Faculty Review Rate: 100%              │
│     12 / 12 reviewed                        │
│                                             │
│ 👨‍💼 Dean/SA Review Rate: 20%              │
│     1 / 5 reviewed          ← FIXED!        │
│                                             │
│ ⏳ Total Pending: 4                         │
│     Faculty: 0 | Dean/SA: 4  ← CORRECT!    │
│                                             │
│ 📈 Overall Completion: 20%                  │
└─────────────────────────────────────────────┘
```

### Key Points

1. **Dean/SA Review Rate Denominator**: Only faculty-accepted applications
2. **Dean/SA Pending Count**: Only faculty-accepted applications awaiting Dean/SA review
3. **Faculty Rejected Applications**: Not counted in Dean/SA metrics at all
4. **Accurate Pending Count**: Shows only actionable items for Dean/SA

## Workflow Logic (Correct)

```
Application Submitted
    ↓
Faculty Review
    ↓
┌───────────────────────────┐
│ Faculty Decision          │
├───────────────────────────┤
│                           │
│ ✓ Accept/Recommend        │ → Goes to Dean/SA Review
│   (counted in Dean/SA)    │    (counted in pending)
│                           │
│ ✗ Reject/Not Recommend    │ → Stops here
│   (NOT counted)           │    (no Dean/SA needed)
└───────────────────────────┘
```

## Files Modified

- `/web/modules/custom/avt_internship/src/Controller/DeanDashboardController.php`
  - Line ~288-340: `getDeanStatistics()` method
  - Line ~890-960: `getDeanApplicationStatistics()` method
  - Line ~170-280: `getDeanPendingReviews()` method - **Additional Fix**

## Additional Fix: Pending Dean/SA Reviews Section

### Issue
The "Pending Dean/SA Reviews" section was showing webforms with faculty-pending applications mixed with dean/SA-pending applications.

### Solution
Modified `getDeanPendingReviews()` to:
- **Only show webforms** where there are actual Dean/SA pending applications (faculty-accepted, not yet reviewed by Dean/SA)
- **Exclude webforms** that only have faculty-pending applications
- Updated summary to show "Total Pending Dean/SA Reviews" (not total pending including faculty)

### Before
```
⏳ Pending Dean/SA Reviews
├── Form A: 5 pending (3 faculty review, 2 dean/SA processing)  ← Wrong!
├── Form B: 7 pending (7 faculty review)                        ← Shouldn't show!
└── Total: 12 applications (Faculty: 10 | Dean/SA: 2)
```

### After
```
⏳ Pending Dean/SA Reviews
├── Form A: 2 pending (2 faculty-accepted)                      ← Correct!
└── Total Pending Dean/SA Reviews: 2 applications
    (Only shows forms with faculty-accepted apps awaiting Dean/SA review)
```

## Testing

After clearing cache (`lando drush cr`), verify:

1. ✅ Main dashboard shows correct Dean/SA review rate based on faculty-accepted count
2. ✅ Individual webform pages show correct statistics
3. ✅ Pending counts only include faculty-accepted applications
4. ✅ Dean/SA review rate doesn't show 100% when applications are pending
5. ✅ Display shows `X / Y reviewed` where Y = faculty-accepted total

## Summary

**Problem:** Dean/SA review statistics included all applications, even those rejected by faculty

**Solution:** Only count faculty-accepted applications (status = 'accept' or 'recommended') in Dean/SA review metrics

**Result:** Accurate statistics that reflect actual pending work for Dean/SA reviewers

---

**Date Fixed:** December 1, 2025  
**Issue Reference:** Dean/SA showing 100% review rate with pending applications  
**Status:** ✅ RESOLVED
