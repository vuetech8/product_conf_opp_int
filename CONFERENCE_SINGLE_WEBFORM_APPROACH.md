# Conference Webforms - Single Form Approach with Role-Based Sections

## Overview
This document describes the enhanced conference webforms using the single webform approach with role-based conditional sections for multi-stage approval workflows.

## 🎯 Core Concept

Each webform contains:
1. **Participant Section** - Public submission fields
2. **Review Section** - Role-specific review/approval fields
3. **Admin Section** - Final processing and status management

### Benefits:
- ✅ Single source of truth for each submission
- ✅ Complete workflow history in one place
- ✅ Role-based access control via conditional logic
- ✅ Simplified dashboard views
- ✅ Easier reporting and analytics

---

## 📋 Enhanced Webform Structures

### 1. Abstract Submission Webform
**ID**: `abstract_submission`

#### Section 1: Author Information (All Users)
**Fieldset**: `author_info`  
**Access**: All authenticated users (create), Own submission (edit)

Fields:
- `presenting_author_name` - Textfield, required
- `presenting_author_email` - Email, required
- `presenting_author_affiliation` - Textfield, required
- `co_authors` - Textarea, optional (Name, Affiliation per line)

#### Section 2: Abstract Details (All Users)
**Fieldset**: `abstract_details`  
**Access**: All authenticated users (create), Own submission (edit)

Fields:
- `conference_selection` - Entity autocomplete (Conference), required
- `abstract_title` - Textfield, required, max 250 chars
- `abstract_text` - Textarea, required, max 300 words
- `keywords` - Textfield, comma-separated, max 10
- `presentation_type` - Select (Oral/Poster/Workshop/Panel), required
- `track_topic` - Select (Based on conference tracks)
- `file_upload` - File, PDF/DOC, 5MB max
- `av_requirements` - Checkboxes (Projector/Microphone/Laser Pointer/etc.)

#### Section 3: Reviewer Assessment (Reviewers Only)
**Fieldset**: `reviewer_assessment`  
**Access Create**: None  
**Access Update**: reviewer, committee, organizer, admin  
**Conditional**: Show only when user has reviewer/committee/organizer role

Fields:
- `review_status` - Select, required for reviewers
  - `pending` - ⏳ Pending Review
  - `under_review` - 🔍 Under Review
  - `accepted` - ✅ Accepted
  - `rejected` - ❌ Rejected
  - `needs_revision` - 📝 Needs Revision

- `reviewer_comments` - Textarea, required when status changes, 4 rows
- `quality_rating` - Range (1-5), required
  - 1 = Poor, 2 = Fair, 3 = Good, 4 = Very Good, 5 = Excellent
- `originality_rating` - Range (1-5), required
- `relevance_rating` - Range (1-5), required
- `presentation_quality` - Range (1-5), required
- `review_date` - Date, auto-populated, read-only
- `reviewer_name` - Hidden, auto-populated with current user

#### Section 4: Committee Decision (Committee/Organizer Only)
**Fieldset**: `committee_decision`  
**Access Create**: None  
**Access Update**: committee, organizer, admin  
**Conditional**: Show when review_status != 'pending' AND user has committee/organizer role

Fields:
- `committee_status` - Select, required
  - `approved_oral` - ✅ Approved for Oral Presentation
  - `approved_poster` - ✅ Approved for Poster Presentation
  - `approved_alternate` - 📋 Approved (Alternate Track)
  - `waitlisted` - ⏳ Waitlisted
  - `declined` - ❌ Declined

- `committee_remarks` - Textarea, required, 3 rows
- `session_assignment` - Textfield, optional (Session number/time)
- `presentation_slot` - Datetime, optional
- `committee_decision_date` - Date, auto-populated

#### Section 5: Final Processing (Organizer/Admin Only)
**Fieldset**: `final_processing`  
**Access Create**: None  
**Access Update**: organizer, admin  
**Conditional**: Show when committee_status is set

Fields:
- `notification_sent` - Checkbox (Acceptance/Rejection email sent)
- `notification_date` - Date, auto-populated when checked
- `author_response` - Select
  - `accepted` - ✅ Author Accepted
  - `declined` - ❌ Author Declined
  - `no_response` - ⏳ No Response Yet
  
- `presentation_confirmation` - Checkbox (Author confirmed attendance)
- `certificate_issued` - Checkbox
- `admin_notes` - Textarea, internal use, 2 rows

---

### 2. Conference Registration Webform
**ID**: `conference_registration`

#### Section 1: Participant Information (All Users)
**Fieldset**: `participant_info`  
**Access**: All users (anonymous + authenticated)

Fields:
- `full_name` - Textfield, required
- `email` - Email, required
- `phone` - Tel, required
- `organization` - Textfield, required
- `designation` - Textfield
- `country` - Select (country list)

#### Section 2: Registration Details (All Users)
**Fieldset**: `registration_details`

Fields:
- `conference_selection` - Entity autocomplete (Conference), required
- `registration_type` - Select, required
  - `early_bird` - Early Bird (Discounted)
  - `regular` - Regular
  - `student` - Student
  - `virtual` - Virtual Attendance

- `attendance_type` - Select, required
  - `in_person` - In-Person
  - `virtual` - Virtual
  - `hybrid` - Hybrid

- `dietary_requirements` - Checkboxes (Vegetarian/Vegan/etc.)
- `special_requirements` - Textarea (Accessibility/Medical)

#### Section 3: Committee Verification (Committee/Organizer Only)
**Fieldset**: `committee_verification`  
**Access Update**: committee, organizer, admin  
**Conditional**: User has committee/organizer/admin role

Fields:
- `verification_status` - Select, required
  - `pending` - ⏳ Pending Verification
  - `verified` - ✅ Verified
  - `needs_info` - ℹ️ Needs Additional Information
  - `rejected` - ❌ Rejected

- `verification_notes` - Textarea, 3 rows
- `verified_by` - Hidden, auto-populated
- `verification_date` - Date, auto-populated

#### Section 4: Payment Processing (Organizer/Admin Only)
**Fieldset**: `payment_processing`  
**Access Update**: organizer, admin  
**Conditional**: verification_status = 'verified'

Fields:
- `payment_status` - Select, required
  - `pending` - ⏳ Payment Pending
  - `received` - ✅ Payment Received
  - `verified` - ✅ Payment Verified
  - `refunded` - 💰 Refunded

- `payment_amount` - Number (decimal), auto-populated from registration type
- `payment_method` - Select (Bank Transfer/Online/Cash/Cheque)
- `transaction_reference` - Textfield
- `payment_date` - Date
- `payment_verified_by` - Hidden, auto-populated
- `payment_notes` - Textarea, 2 rows

#### Section 5: Badge & Materials (Organizer/Admin Only)
**Fieldset**: `badge_materials`  
**Access Update**: organizer, admin  
**Conditional**: payment_status = 'verified'

Fields:
- `badge_number` - Textfield, auto-generated
- `badge_printed` - Checkbox
- `kit_prepared` - Checkbox
- `kit_collected` - Checkbox, with date
- `certificate_issued` - Checkbox

---

### 3. Payment Proof Upload Webform
**ID**: `payment_proof`

#### Section 1: Participant Details (All Users)
Fields:
- `participant_name` - Textfield, required
- `participant_email` - Email, required
- `conference_selection` - Entity autocomplete, required
- `registration_id` - Textfield (if available)

#### Section 2: Payment Information (All Users)
Fields:
- `payment_method` - Select (Bank Transfer/UPI/Card/etc.)
- `transaction_id` - Textfield, required
- `payment_amount` - Number, required
- `currency` - Select (INR/USD/EUR)
- `payment_date` - Date, required
- `bank_name` - Textfield (for bank transfers)
- `receipt_upload` - File, PDF/JPG/PNG, 5MB max, required
- `additional_remarks` - Textarea

#### Section 3: Verification (Organizer/Admin Only)
**Fieldset**: `payment_verification`  
**Access Update**: organizer, admin

Fields:
- `verification_status` - Select, required
  - `pending` - ⏳ Pending Verification
  - `verified` - ✅ Verified
  - `discrepancy` - ⚠️ Discrepancy Found
  - `invalid` - ❌ Invalid

- `verified_amount` - Number (decimal)
- `verification_notes` - Textarea, required when status != pending
- `verified_by` - Hidden, auto-populated
- `verification_date` - Date, auto-populated

---

### 4. Travel Request Webform
**ID**: `travel_request`

#### Section 1: Participant Information (All Users)
Fields:
- Standard participant fields
- Conference selection
- Arrival/departure details
- Accommodation preferences

#### Section 2: Travel Arrangements (Organizer Only)
**Fieldset**: `travel_arrangements`  
**Access Update**: organizer, admin

Fields:
- `approval_status` - Select
  - `pending` - ⏳ Pending Review
  - `approved` - ✅ Approved
  - `partially_approved` - 📋 Partially Approved
  - `declined` - ❌ Declined

- `hotel_booking_ref` - Textfield
- `hotel_name` - Textfield
- `check_in_date` - Date
- `check_out_date` - Date
- `transport_arranged` - Checkbox
- `pickup_details` - Textarea
- `organizer_notes` - Textarea

---

## 🔧 Implementation Steps

### Step 1: Update Existing Webforms

For each webform (`abstract_submission`, `conference_registration`, `payment_proof`, `travel_request`):

1. Navigate to `/admin/structure/webform/manage/[webform_id]/build`
2. Add new fieldsets for role-specific sections
3. Configure field-level access permissions

### Step 2: Configure Access Rules

For each role-specific fieldset:

```yaml
'#access_create_roles':
  - anonymous
  - authenticated
'#access_update_roles':
  - reviewer  # For reviewer sections
  - committee # For committee sections
  - organizer # For organizer sections
  - admin     # Admin access to all
```

### Step 3: Set Up Conditional Logic

Examples:
- Show reviewer section: `User has 'reviewer' role`
- Show committee section: `User has 'committee' role AND review_status != 'pending'`
- Show admin section: `User has 'organizer' or 'admin' role`

### Step 4: Configure Workflows

Set up status workflows:
1. Submission → Review → Committee Decision → Final Processing
2. Use select fields for status tracking at each stage
3. Make status changes trigger email notifications

---

## 📊 Dashboard Views Configuration

### Abstract Submissions by Status
**Path**: `/reviewer/abstracts`  
**Filters**:
- My assigned abstracts (reviewer)
- All abstracts (committee/organizer)
- By review_status
- By committee_status

### Registrations by Status
**Path**: `/committee/registrations`  
**Filters**:
- By verification_status
- By payment_status
- By conference

### Payment Verifications
**Path**: `/organizer/payments`  
**Filters**:
- Pending verification
- By verification_status
- By conference

---

## 🎯 Benefits of This Approach

1. **Complete Audit Trail**: All actions recorded in single submission
2. **Role-Based Workflow**: Each role sees only relevant fields
3. **Simplified Management**: One form = one workflow
4. **Better Reporting**: All data in one place
5. **Cleaner UX**: Users aren't overwhelmed with irrelevant fields

---

## 📝 Next Steps

1. **Backup existing webforms** before modifications
2. **Test with test users** for each role
3. **Configure email handlers** for status change notifications
4. **Update dashboard views** to show role-specific submissions
5. **Create user documentation** for each role's workflow

---

## 🔒 Security Considerations

- Field-level access prevents unauthorized edits
- Role-based conditional logic hides sensitive fields
- Audit trail tracks all changes with user info
- Payment information visible only to organizers/admin
- Review comments visible only to reviewers and above

---

**Implementation Time**: ~2-3 hours per webform  
**Testing Time**: ~1 hour per role per webform  
**Total Estimated Time**: 12-16 hours for complete implementation
