# HoD Review - File Upload Analysis

## Issue Report
**Date:** November 24, 2025  
**Submission ID:** 63  
**Issue:** HoD review not showing uploaded file

---

## Database Analysis

Query results for submission #63:

| ID | Type | Name | Email | Status | File ID | Submitted |
|----|------|------|-------|--------|---------|-----------|
| 25 | faculty_reference | Referee1 | sreenidhihm31@gmail.com | approved | NULL | 1763786974 |
| 26 | faculty_reference | refree2 | srinidhihm98@gmail.com | rejected | **8** | 1763787048 |
| 27 | **hod_functionary** | HOD | sreenidhihm31@gmail.com | approved | **NULL** | 1763786945 |

---

## Root Cause Analysis

### System Behavior (As Designed)

The reference approval system has **TWO different approval types** with different requirements:

#### 1. Faculty Reference (`faculty_reference`)
- **Purpose:** Academic recommendation from faculty members
- **Required Fields:**
  - ✅ Comments (about academic performance)
  - ✅ **File Upload** (PDF recommendation letter, max 4 MB)
- **Form Code:** Lines 277-289 in `ReferenceApprovalForm.php`

#### 2. HoD/Functionary (`hod_functionary`)
- **Purpose:** Administrative authentication/verification
- **Required Fields:**
  - ✅ Comments (authentication remarks only)
  - ❌ **NO File Upload Required**
- **Form Code:** File upload field is NOT added for this type

---

## Code Evidence

```php
// File: ReferenceApprovalForm.php, Lines 277-289

// File upload for faculty reference ONLY
if ($approval['approver_type'] === 'faculty_reference') {
  $form['reference_file'] = [
    '#type' => 'managed_file',
    '#title' => $this->t('Upload Recommendation Letter'),
    '#description' => $this->t('Please upload your recommendation letter...'),
    '#upload_location' => 'public://webform/reference_approvals',
    '#upload_validators' => [
      'FileExtension' => ['extensions' => 'pdf'],
    ],
    '#required' => TRUE,
  ];
}
```

**Key Point:** The file upload field is **conditionally added** only when `approver_type === 'faculty_reference'`.

---

## Current Submission #63 Status

### Reference Approvals:

1. **Referee1** (Faculty Reference)
   - Email: sreenidhihm31@gmail.com
   - Status: ✅ Approved
   - File: ❌ NOT uploaded (file_id is NULL)
   - **Issue:** This is a faculty reference but no file was uploaded!

2. **refree2** (Faculty Reference)
   - Email: srinidhihm98@gmail.com
   - Status: ❌ Rejected
   - File: ✅ Uploaded (file_id = 8)
   - **Status:** Working correctly

3. **HOD** (HoD/Functionary)
   - Email: sreenidhihm31@gmail.com
   - Status: ✅ Approved
   - File: ⚠️ NULL (as expected - not required)
   - **Status:** Working as designed

---

## The Actual Problem

### Issue #1: Faculty Reference Without File (ID #25)
**Referee1** completed a **faculty reference** form but somehow submitted without a file, even though it's marked as **required**.

**Possible Causes:**
1. Form validation was bypassed
2. Old submission before file requirement was added
3. File upload failed but form still submitted
4. Direct database manipulation

### Issue #2: Same Email Used for Multiple References
**sreenidhihm31@gmail.com** is used for:
- Referee1 (Faculty Reference)
- HOD (HoD/Functionary)

This violates the duplicate email prevention logic.

---

## Expected Behavior vs. Actual Behavior

### Expected (Correct)
- **Faculty Reference:** Must have comments + file upload
- **HoD/Functionary:** Must have comments only (no file)

### Actual (Current Issue)
- Referee1 (faculty_reference) has NO file but status is approved ❌
- HOD (hod_functionary) has NO file and status is approved ✅ (Correct!)

---

## Display Issue on Review Page

The review page at `/faculty/review/63` shows:

```
Current Review Status
Status: Reject [Red Badge]
Reviewer: summerfaculty
Review Date: 2025-11-22 11:23:54
```

This shows a **different review** (likely the Faculty Review, not Reference Approval).

### Clarification Needed:
The screenshot shows two different review systems:

1. **Reference Approval System** (Top table)
   - Shows Referee1, refree2, and HOD
   - Managed via `ReferenceApprovalForm.php`

2. **Faculty Review System** (Bottom section)
   - Shows "Reviewer: summerfaculty"
   - Managed via `FacultyReviewForm.php`

These are **separate systems** with different purposes!

---

## Solutions

### Solution 1: Fix Missing File for Referee1

**Option A:** Request re-submission
```php
// Mark Referee1 approval as pending and resend email
UPDATE avt_internship_reference_approvals 
SET status = 'pending', submitted_at = NULL 
WHERE id = 25;
```

**Option B:** Allow HoD-type references to not require files
Change Referee1 from `faculty_reference` to `hod_functionary`:
```php
UPDATE avt_internship_reference_approvals 
SET approver_type = 'hod_functionary' 
WHERE id = 25;
```

### Solution 2: Strengthen File Upload Validation

Add server-side validation to prevent faculty references from submitting without files:

```php
// In ReferenceApprovalForm.php validateForm()
public function validateForm(array &$form, FormStateInterface $form_state) {
  parent::validateForm($form, $form_state);
  
  $approval = $form_state->get('approval_record');
  
  // Validate file for faculty reference
  if ($approval['approver_type'] === 'faculty_reference') {
    $file = $form_state->getValue('reference_file');
    if (empty($file[0])) {
      $form_state->setErrorByName('reference_file', 
        $this->t('Recommendation letter upload is required for faculty references.')
      );
    }
  }
}
```

### Solution 3: Display File Status More Clearly

Update the display to show when files are expected but missing:

```php
// In ReferenceApprovalService.php getApprovalDetailsHtml()

$file_html = '<span class="text-muted">-</span>';
if ($approval['type'] === 'faculty_reference') {
  if (!empty($approval['file_id'])) {
    // Show download link (existing code)
  } else {
    // Show warning for missing required file
    $file_html = '<span class="badge bg-danger">⚠️ Missing</span>';
  }
} else {
  $file_html = '<span class="text-muted">Not Required</span>';
}
```

---

## Testing Recommendations

1. **Test HoD Form Submission**
   - Verify NO file upload field appears
   - Verify submission works with comments only
   - ✅ Expected: No file upload field shown

2. **Test Faculty Reference Form Submission**
   - Verify file upload field appears
   - Try submitting without file
   - ✅ Expected: Validation error prevents submission

3. **Check File Display**
   - Faculty references WITH files: Show download link ✅
   - Faculty references WITHOUT files: Show warning ⚠️
   - HoD references: Show "Not Required" message ℹ️

---

## Summary

### Answer to Your Question:
> "In HOD review what field is there not asking to upload file or what is asking then uploaded file not display check it"

**Answer:**
1. **HoD/Functionary reviews DO NOT require file uploads** - this is by design
2. **Only Faculty Reference reviews require file uploads**
3. The system is working correctly for HoD reviews
4. However, there's an issue with Referee1 (faculty reference) that has no file but shows as approved

### What Shows in Each Type:

**HoD/Functionary Form Shows:**
- ✅ Decision (Approve/Reject)
- ✅ Comments field (required)
- ❌ NO file upload field

**Faculty Reference Form Shows:**
- ✅ Decision (Approve/Reject)
- ✅ Comments field (required)
- ✅ File upload field (required)

---

## Recommended Actions

1. ✅ **HoD reviews are working correctly** - no action needed for file uploads
2. ⚠️ **Fix Referee1 validation** - investigate why faculty reference submitted without file
3. ⚠️ **Add duplicate email check** - prevent same email for multiple reference types
4. ✨ **Improve UI clarity** - clearly indicate when files are "Not Required" vs "Missing"

