# Login Redirect and Dashboard Access Setup

## Overview
Successfully configured automatic login redirection system that routes users to role-appropriate dashboards after authentication.

## Date Completed
December 2024

## Changes Made

### 1. Event Subscriber Created
**File:** `src/EventSubscriber/LoginRedirectSubscriber.php`

**Purpose:** Automatically redirect users to appropriate dashboards based on their role after login

**Logic Flow:**
1. Detects login events by checking the HTTP referer
2. Identifies user's highest-priority role
3. Redirects to appropriate dashboard:
   - **Administrator** → `/admin/conference`
   - **Conference Admin** → `/conference-admin/dashboard`
   - **Reviewer** → `/reviewer/conference-dashboard`
   - **Participant** → `/participant/conference-dashboard`
   - **Authenticated User** → `/user/dashboard`

### 2. Service Registration
**File:** `avt_conference.services.yml`

Added service definition:
```yaml
avt_conference.login_redirect:
  class: Drupal\avt_conference\EventSubscriber\LoginRedirectSubscriber
  arguments: ['@current_user']
  tags:
    - { name: event_subscriber }
```

### 3. Permissions Configuration
**File:** `avt_conference.permissions.yml`

Added 3 new permissions:
- `access user dashboard` - Access general user dashboard
- `view own conference registrations` - View own conference registrations
- `access conference content` - Access conference-related content

### 4. Role Permissions Assigned

#### Authenticated User (Base)
- access content
- access user dashboard
- view own conference registrations
- access conference content

#### Participant
All authenticated user permissions PLUS:
- access participant dashboard

#### Reviewer
All authenticated user permissions PLUS:
- access reviewer dashboard

#### Conference Admin
All authenticated user permissions PLUS:
- access conference admin dashboard
- create conference content
- edit own conference content
- delete own conference content

## Dashboard Routes

### Conference Admin Dashboard
- **Route:** `avt_conference.conference_admin_dashboard`
- **Path:** `/conference-admin/dashboard`
- **Controller:** `ConferenceAdminDashboardController::dashboard()`
- **Permission:** `access conference admin dashboard`

### Reviewer Dashboard
- **Route:** `avt_conference.reviewer_dashboard`
- **Path:** `/reviewer/conference-dashboard`
- **Controller:** `ReviewerDashboardController::reviewerDashboard()`
- **Permission:** `access reviewer dashboard`

### Participant Dashboard
- **Route:** `avt_conference.participant_dashboard`
- **Path:** `/participant/conference-dashboard`
- **Controller:** `ParticipantDashboardController::participantDashboard()`
- **Permission:** `access participant dashboard`

### User Dashboard (Default)
- **Route:** `avt_conference.user_dashboard`
- **Path:** `/user/dashboard`
- **Controller:** `UserDashboardController::dashboard()`
- **Permission:** `access user dashboard`

## Test Users Available

The following test users are configured for testing:

| Username | UID | Role | Dashboard Path |
|----------|-----|------|----------------|
| webmaster | 1 | administrator | /admin/conference |
| vuetech8 | 3 | conference_admin | /conference-admin/dashboard |
| testuser2 | 6 | reviewer | /reviewer/conference-dashboard |
| testcandidate | 4 | participant | /participant/conference-dashboard |

## Testing Instructions

### 1. Clear Cache
```bash
lando drush cr
```

### 2. Test Login Redirects
1. Log out if currently logged in
2. Visit `/user/login`
3. Log in with each test user
4. Verify automatic redirect to appropriate dashboard

### 3. Test Direct Dashboard Access
Try accessing dashboards directly (without login redirect):
- `/conference-admin/dashboard` (as vuetech8)
- `/reviewer/conference-dashboard` (as testuser2)
- `/participant/conference-dashboard` (as testcandidate)

### 4. Test Permissions
Verify each role can:
- View their dashboard
- Access their allowed pages
- See appropriate navigation/content
- NOT access higher-privilege dashboards

## Role Hierarchy

Priority order (highest to lowest):
1. **Administrator** (weight: 10, is_admin: true)
2. **Conference Admin** (weight: 4)
3. **Reviewer** (weight: 3)
4. **Participant** (weight: 2)
5. **Authenticated User** (weight: 1)
6. **Anonymous User** (weight: 0)

Users with multiple roles are redirected based on their highest-priority role.

## Implementation Details

### Event Subscriber Logic
The `LoginRedirectSubscriber` listens to the `KernelEvents::REQUEST` event and:

1. **Checks if redirect needed:**
   - Verifies user came from login page (checks referer)
   - OR user is on `/user` page
   - Skips if already on dashboard or admin pages

2. **Determines destination:**
   - Checks user roles in priority order
   - Uses route names (not hardcoded paths)
   - Generates URL using `Url::fromRoute()`

3. **Performs redirect:**
   - Creates `RedirectResponse` object
   - Sets response on event
   - Only if destination differs from current path

### Benefits
- **User-friendly:** No manual navigation after login
- **Role-based:** Each role sees relevant content immediately
- **Flexible:** Easy to modify redirect rules
- **Maintainable:** Uses route names instead of hardcoded URLs
- **Safe:** Multiple checks prevent redirect loops

## Troubleshooting

### User Still Sees Blank Page
1. Clear cache: `lando drush cr`
2. Check role assignment: `lando drush user:information username`
3. Verify permissions: `lando drush config:get user.role.ROLENAME permissions`
4. Check Drupal logs: `lando drush watchdog:show --severity=Error`

### Redirect Not Working
1. Verify service is registered: Check `avt_conference.services.yml`
2. Check event subscriber: `lando drush debug:event kernel.request`
3. Clear cache again
4. Check browser console for JavaScript errors

### Permission Denied
1. Verify role has required permission
2. Check user has correct role assigned
3. Clear cache after permission changes

## Next Steps

Consider adding:
1. Dashboard icons/cards similar to internship project
2. Quick action buttons on each dashboard
3. Statistics/overview widgets
4. Recent activity feeds
5. Navigation breadcrumbs

## Related Documentation
- See `CONFERENCE_USER_GUIDE.md` for complete system documentation
- See `avt_conference.routing.yml` for all available routes
- See `avt_conference.permissions.yml` for all permissions
