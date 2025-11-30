# Webform Conference Assignment System

## Overview
This system allows flexible assignment of webforms to conferences, supporting unlimited forms per conference (not limited to just Registration, Abstract, and Travel forms).

## Two Methods of Assignment

### Method 1: Direct Webform Assignment (NEW - Recommended)
**Location:** Webform Settings Page

**How to Use:**
1. Go to `/admin/structure/webform`
2. Click **Settings** for any webform
3. Find **"Conference Assignment"** section at the top
4. Select which conference this webform belongs to
5. Click **Save**

**Advantages:**
- ✅ Unlimited forms per conference
- ✅ Easy to add new form types (accommodation, visa, payment, etc.)
- ✅ Clear ownership - set directly on the webform
- ✅ Future-proof and scalable

**Field Name:** `conference_id` (stored in third_party_settings)

---

### Method 2: Conference Field References (LEGACY)
**Location:** Conference Edit Page

**How to Use:**
1. Go to conference edit page
2. Select webforms in these fields:
   - Registration Form
   - Abstract Submission Form  
   - Travel Form
3. Save conference

**Limitations:**
- ⚠️ Only 3 forms maximum per conference
- ⚠️ Cannot add custom form types without code changes
- ⚠️ Less flexible

**Field Names:**
- `field_registration_form`
- `field_abstract_submission_form`
- `field_travel_form`

---

## Uniqueness Validation

### What's Enforced:
- Each webform can only belong to ONE conference at a time
- System prevents duplicate assignments
- Shows error with conflicting conference name

### Error Messages:

**When using Method 1 (Webform Settings):**
```
This webform is already assigned to "Conference Name" through the legacy 
field system. Please remove it from that conference first.
```

**When using Method 2 (Conference Fields):**
```
This webform is already assigned to "Conference Name". Each webform can 
only be used by one conference at a time.
```

---

## Migration Path

### Current State:
- Both methods work simultaneously
- Legacy 3-field system still functional
- New direct assignment available

### Recommended Approach:

1. **For Existing Conferences:**
   - Keep using the 3 field references (already configured)
   - No action needed immediately

2. **For New Form Types:**
   - Use Method 1 (Direct Webform Assignment)
   - Example: Create "Accommodation Request" webform
   - Assign directly to conference in webform settings

3. **Future Migration (Optional):**
   - Gradually move all webforms to Method 1
   - Remove the 3 field references from conference content type
   - Simplifies management

---

## How Conference Admins See Webforms

The webform listing page (`/conference-admin/webforms`) shows webforms based on:

1. **Check Method 1:** Webforms with `conference_id` matching admin's conferences
2. **Check Method 2:** Webforms referenced in the 3 conference fields

**Both methods are checked**, so no webforms are missed!

---

## Adding New Form Types

### Example: Adding Accommodation Form

**Old Way (Not Possible):**
- Would need to add `field_accommodation_form` to conference content type
- Requires code changes and deployment
- Still limited to specific types

**New Way (Simple):**
1. Create "Accommodation Request" webform at `/admin/structure/webform/add`
2. Build your form elements
3. Go to webform **Settings**
4. Select conference in **"Conference Assignment"** dropdown
5. Save
6. ✅ Done! Form now appears in that conference's webform list

---

## Technical Details

### Storage Location:
```php
// Third party settings on webform entity
$webform->getThirdPartySetting('avt_conference', 'conference_id');
$webform->setThirdPartySetting('avt_conference', 'conference_id', $conference_id);
```

### Database:
- Stored in webform config entity
- Field: `third_party_settings.avt_conference.conference_id`

### Code Location:
- Module: `avt_conference`
- File: `avt_conference.module`
- Functions:
  - `avt_conference_form_alter()` - Adds conference field to webform settings
  - `avt_conference_webform_settings_validate()` - Validates uniqueness
  - `avt_conference_webform_settings_submit()` - Saves assignment

---

## FAQ

**Q: Can I use both methods together?**
A: Yes, but not for the same webform. Each webform can only be assigned once.

**Q: What happens if I assign a webform using both methods?**
A: You'll get a validation error preventing the duplicate assignment.

**Q: Can I have more than 3 forms per conference?**
A: Yes, when using Method 1 (Direct Webform Assignment). No limit!

**Q: Which method should I use for new forms?**
A: Use Method 1 (Direct Webform Assignment) - it's more flexible.

**Q: Will old conferences break?**
A: No, the 3-field system still works. Both methods are supported.

---

## Benefits Summary

| Feature | Legacy (3 Fields) | New (Direct Assignment) |
|---------|-------------------|------------------------|
| Max Forms | 3 | Unlimited ∞ |
| Custom Types | ❌ Needs code | ✅ Just create webform |
| Easy Setup | ⚠️ Edit conference | ✅ Edit webform |
| Scalable | ❌ | ✅ |
| Future-Proof | ❌ | ✅ |

---

## Recommendation

**For best practices:**
1. Use **Method 1** (Direct Webform Assignment) for all new webforms
2. Keep existing webforms in **Method 2** until ready to migrate
3. Plan gradual migration to Method 1 for cleaner architecture
4. Eventually deprecate the 3-field system

This provides maximum flexibility for handling any type of conference form!
