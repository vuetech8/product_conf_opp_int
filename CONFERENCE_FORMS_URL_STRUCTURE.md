# Conference Forms URL Structure

## Overview

All conference-related forms use clean, semantic URLs following the pattern:
```
/conference/{conference_id}/{form_type}
```

This provides a consistent, user-friendly URL structure for all conference forms.

---

## Available Conference Forms

### 1. Conference Registration
**URL Pattern:** `/conference/{node_id}/register`

**Example:** `https://conferenceweb11.lndo.site/conference/493/register`

**Purpose:** Primary registration form for conference participation

**Access Requirements:**
- User must be logged in
- User must have `participant` role
- Conference must be published
- Webform must have `submission_create` access for participant role

**Field Reference:** `field_registration_form` on conference node

---

### 2. Abstract Submission
**URL Pattern:** `/conference/{node_id}/abstract`

**Example:** `https://conferenceweb11.lndo.site/conference/493/abstract`

**Purpose:** Submit research abstracts for conference presentation

**Access Requirements:**
- User must be logged in
- User must have `participant` role
- User must have completed conference registration first
- Conference must be published
- Webform must have `submission_create` access for participant role

**Field Reference:** `field_abstract_submission_form` on conference node

**Additional Features:**
- One submission per user per conference
- Shows "Already Submitted" message if user has existing submission
- Redirects to participant dashboard after submission

---

### 3. Travel Arrangements
**URL Pattern:** `/conference/{node_id}/travel`

**Example:** `https://conferenceweb11.lndo.site/conference/493/travel`

**Purpose:** Request travel assistance and arrange transportation

**Access Requirements:**
- User must be logged in
- User must have `participant` role
- User must have completed conference registration first
- Conference must be published
- Webform must have `submission_create` access for participant role

**Field Reference:** `field_travel_form` on conference node

---

### 4. Accommodation Request
**URL Pattern:** `/conference/{node_id}/accommodations`

**Example:** `https://conferenceweb11.lndo.site/conference/493/accommodations`

**Purpose:** Request accommodation arrangements for conference attendance

**Access Requirements:**
- User must be logged in
- User must have `participant` role
- User must have completed conference registration first
- Conference must be published
- Webform must have `submission_create` access for participant role

**Field Reference:** `field_accommodations_form` on conference node

---

### 5. Payment Proof Upload
**URL Pattern:** `/conference/{node_id}/payment`

**Example:** `https://conferenceweb11.lndo.site/conference/493/payment`

**Purpose:** Upload payment proof for conference fee verification

**Access Requirements:**
- User must be logged in
- User must have `participant` role
- User must have completed conference registration first
- Conference must be published
- Webform must have `submission_create` access for participant role

**Field Reference:** `field_payment_form` on conference node

---

## URL Benefits

### 1. Clean & Semantic
- Easy to remember: `/conference/493/abstract`
- Not: `/webform/abstract_submission/add?conference=493`

### 2. RESTful Design
- Resource-based structure
- Conference ID clearly identifies the resource
- Form type indicates the action

### 3. User-Friendly
- Self-documenting URLs
- Easy to share and bookmark
- Clear navigation path

### 4. SEO-Friendly
- Descriptive URLs
- Hierarchical structure
- No query parameters in main path

---

## Registration-First Workflow

All forms except registration require the user to complete registration first:

```
flowchart TD
    A[User Logs In] --> B[Visits /conference/493/abstract]
    B --> C{Has Registered?}
    C -->|No| D[Show Registration Required Message]
    D --> E[Link to /conference/493/register]
    E --> F[Complete Registration]
    F --> G[Redirected to Abstract Form]
    C -->|Yes| H[Show Abstract Form]
```

### Implementation
The controller checks for existing registration:
```php
protected function userHasRegistered($conference_id, $user_id) {
  $query = $submission_storage->getQuery()
    ->condition('webform_id', 'registration', 'CONTAINS')
    ->condition('uid', $user_id)
    ->condition('entity_type', 'node')
    ->condition('entity_id', $conference_id)
    ->accessCheck(FALSE)
    ->count();
  
  return $query->execute() > 0;
}
```

---

## Access Control Flow

```
User accesses /conference/493/abstract
    ↓
1. Route Access Check (ConferenceRegistrationController::access)
    ✓ Is node a conference?
    ✓ Is conference published?
    ✓ Does user have 'access content' permission?
    ↓
2. Controller Method (conferenceAbstract)
    ✓ Is user logged in?
    ✓ Does conference have abstract form field?
    ✓ Does webform exist?
    ↓
3. Webform Access Check
    ✓ Does webform allow participant role to create submissions?
    ✓ Does user have webform submission permissions?
    ↓
4. Registration Check (except for registration form)
    ✓ Has user completed conference registration?
    ↓
5. Render Form
    ✓ Use $webform->getSubmissionForm() with source entity
    ✓ Attach conference_id and entity_type for redirect
```

---

## Participant Role Permissions

The `participant` role must have these permissions:

```yaml
permissions:
  # Basic access
  - 'access content'
  - 'access user profiles'
  - 'access toolbar'
  
  # Conference-specific
  - 'access conference content'
  - 'access participant dashboard'
  - 'view own conference registrations'
  
  # Webform submission
  - 'view own webform submission'
  - 'edit own webform submission'
  - 'delete own webform submission'
```

---

## Automatic Redirect After Submission

After submitting any conference form, users are automatically redirected to their conference dashboard:

**Redirect Target:** `/participant/conference/{conference_id}`

**How It Works:**
1. Webform submission includes `entity_type` = 'node' and `entity_id` = conference_id
2. Event subscriber `ConferenceWebformSubmissionSubscriber` detects the submission
3. Redirects to `/participant/conference/{conference_id}`
4. Shows success message: "Your form has been submitted successfully!"

---

## Error Messages

### Form Not Available
```
┌──────────────────────────────────────────────┐
│ ⚠️ Abstract Submission Not Available         │
│                                              │
│ Abstract submission is not currently         │
│ available for this conference.               │
│                                              │
│ ← Back to Conference Dashboard               │
└──────────────────────────────────────────────┘
```

### Access Denied
```
┌──────────────────────────────────────────────┐
│ 🚫 Access Denied                             │
│                                              │
│ You do not have permission to submit this    │
│ form. Please ensure you have registered for  │
│ the conference first.                        │
│                                              │
│ ← Return to Conference Dashboard             │
└──────────────────────────────────────────────┘
```

### Registration Required
```
┌──────────────────────────────────────────────┐
│ ⚠️ Registration Required                     │
│                                              │
│ You must complete the conference             │
│ registration before accessing this form.     │
│                                              │
│ [Complete Registration First]                │
│ ← Back to Conference Dashboard               │
└──────────────────────────────────────────────┘
```

---

## Route Configuration

Routes are defined in `avt_conference.routing.yml`:

```yaml
# Conference registration
avt_conference.conference_register:
  path: '/conference/{node}/register'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::conferenceRegister'
    _title: 'Conference Registration'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::access'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]

# Conference abstract
avt_conference.conference_abstract:
  path: '/conference/{node}/abstract'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::conferenceAbstract'
    _title: 'Submit Abstract'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::access'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]

# Conference travel
avt_conference.conference_travel:
  path: '/conference/{node}/travel'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::conferenceTravel'
    _title: 'Travel Arrangements'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::access'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]

# Conference accommodations
avt_conference.conference_accommodations:
  path: '/conference/{node}/accommodations'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::conferenceAccommodations'
    _title: 'Accommodation Request'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::access'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]

# Conference payment
avt_conference.conference_payment:
  path: '/conference/{node}/payment'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::conferencePayment'
    _title: 'Payment Proof Upload'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::access'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]
```

---

## Testing Checklist

### For Each Form URL:

1. **Logged Out User**
   - [ ] Redirects to login page
   - [ ] After login, returns to intended form

2. **User Without Participant Role**
   - [ ] Shows access denied message
   - [ ] Suggests contacting administrator

3. **Participant Without Registration**
   - [ ] Shows "Registration Required" message (except /register)
   - [ ] Provides link to complete registration
   - [ ] After registration, can access form

4. **Registered Participant**
   - [ ] Form displays correctly
   - [ ] Can submit form
   - [ ] Redirects to dashboard after submission
   - [ ] Success message appears

5. **Multiple Submissions**
   - [ ] Abstract form: Shows "Already Submitted" message
   - [ ] Other forms: Allow multiple submissions (if configured)

---

## Adding New Form Types

To add a new conference form type:

### 1. Add Field to Conference Content Type
```
Field name: field_[form_type]_form
Field type: Entity reference → Webform
```

### 2. Add Route
```yaml
avt_conference.conference_[form_type]:
  path: '/conference/{node}/[form_type]'
  defaults:
    _controller: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::conference[FormType]'
    _title: '[Form Title]'
  requirements:
    _custom_access: '\Drupal\avt_conference\Controller\ConferenceRegistrationController::access'
  options:
    parameters:
      node:
        type: entity:node
  methods: [GET, POST]
```

### 3. Add Controller Method
```php
public function conference[FormType](NodeInterface $node) {
  return $this->renderConferenceForm(
    $node,
    'field_[form_type]_form',
    '[Form Title]',
    '[form_type]',
    '[Description text]'
  );
}
```

### 4. Clear Cache
```bash
lando drush cr
```

That's it! The new form will automatically:
- Use clean URL `/conference/{id}/[form_type]`
- Check for registration (except registration form)
- Validate webform access
- Redirect to dashboard after submission

---

## Related Documentation

- **ROLES_AND_PERMISSIONS.md** - Participant role configuration
- **CONFERENCE_USER_GUIDE.md** - User-facing documentation
- **PARTICIPANT_DASHBOARD_GUIDE.md** - Dashboard functionality
- **ConferenceRegistrationController.php** - Controller implementation
- **avt_conference.routing.yml** - Route definitions
