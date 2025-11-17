# AVT Conference Dashboard System - Visual Overview

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                    AVT CONFERENCE MANAGEMENT SYSTEM                         │
│                         Dashboard Architecture                              │
└─────────────────────────────────────────────────────────────────────────────┘

                              ┌──────────────────┐
                              │   Admin Role     │
                              │   /admin/        │
                              │   conference     │
                              └────────┬─────────┘
                                       │
        ┌──────────────────────────────┼──────────────────────────────┐
        │                              │                              │
        │                              │                              │
   ┌────▼──────┐              ┌────────▼────────┐            ┌───────▼──────┐
   │ Organizer │              │   Committee     │            │   Reviewer   │
   │ Dashboard │              │   Dashboard     │            │  Dashboard   │
   │ /organizer│              │  /committee     │            │  /reviewer   │
   │ /conference│              │ /conference-    │            │ /conference- │
   │ -dashboard │              │  dashboard      │            │  dashboard   │
   └──────┬────┘              └────────┬────────┘            └──────┬───────┘
          │                              │                            │
          │                              │                            │
    ┌─────▼───────┐              ┌──────▼──────┐            ┌────────▼──────┐
    │   Manage    │              │   Review    │            │    Review     │
    │ Conferences │              │ Submissions │            │   Abstracts   │
    │             │              │             │            │               │
    │ View Regs   │              │   Track     │            │   Provide     │
    │             │              │  Reviews    │            │   Feedback    │
    │ Coordinate  │              │             │            │               │
    └─────────────┘              └─────────────┘            └───────────────┘


        ┌──────────────────────────────┼──────────────────────────────┐
        │                              │                              │
   ┌────▼──────┐              ┌────────▼────────┐            ┌───────▼──────┐
   │  Speaker  │              │  Participant    │            │              │
   │ Dashboard │              │   Dashboard     │            │              │
   │ /speaker  │              │  /participant   │            │              │
   │ /conference│              │ /conference-    │            │              │
   │ -dashboard │              │  dashboard      │            │              │
   └──────┬────┘              └────────┬────────┘            └──────────────┘
          │                              │
          │                              │
    ┌─────▼───────┐              ┌──────▼──────┐
    │   Manage    │              │  View My    │
    │ Presentations│              │Registration │
    │             │              │             │
    │   Upload    │              │   Profile   │
    │  Materials  │              │             │
    │             │              │   Travel    │
    └─────────────┘              └─────────────┘


═══════════════════════════════════════════════════════════════════════════════

                            DASHBOARD FEATURES MATRIX

┌─────────────┬────────┬──────────┬──────────┬──────────┬─────────┬─────────────┐
│   Feature   │ Admin  │Organizer │Committee │ Reviewer │ Speaker │ Participant │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ System      │   ✓    │          │          │          │         │             │
│ Overview    │        │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Create      │   ✓    │    ✓     │          │          │         │             │
│ Conferences │        │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Manage      │   ✓    │    ✓     │          │          │    ✓    │             │
│ Content     │        │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Review      │   ✓    │    ✓     │    ✓     │    ✓     │         │             │
│ Submissions │        │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ View        │   ✓    │    ✓     │          │          │         │             │
│ Registrations│       │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Manage      │   ✓    │    ✓     │    ✓     │    ✓     │    ✓    │      ✓      │
│ Profile     │        │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Upload      │        │          │          │          │    ✓    │             │
│ Presentations│       │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Register    │        │          │          │          │         │      ✓      │
│ for Event   │        │          │          │          │         │             │
├─────────────┼────────┼──────────┼──────────┼──────────┼─────────┼─────────────┤
│ Statistics  │   ✓    │    ✓     │    ✓     │          │         │             │
│ Dashboard   │        │          │          │          │         │             │
└─────────────┴────────┴──────────┴──────────┴──────────┴─────────┴─────────────┘


═══════════════════════════════════════════════════════════════════════════════

                         PERMISSION HIERARCHY

┌──────────────────────────────────────────────────────────────────┐
│                     SYSTEM PERMISSIONS                           │
└──────────────────────────────────────────────────────────────────┘

                    ┌─────────────────────────┐
                    │   administer content    │
                    │  administer site config │
                    └───────────┬─────────────┘
                                │
                    ┌───────────▼────────────┐
                    │ access admin dashboard │
                    └───────────┬────────────┘
                                │
        ┌───────────────────────┼──────────────────────┐
        │                       │                      │
┌───────▼──────────┐  ┌─────────▼─────────┐  ┌────────▼──────────┐
│ access organizer │  │ access committee  │  │ access reviewer   │
│    dashboard     │  │    dashboard      │  │    dashboard      │
└──────────────────┘  └───────────────────┘  └───────────────────┘

        │                       │                      │
        └───────────────────────┼──────────────────────┘
                                │
                    ┌───────────▼────────────┐
                    │ access conference      │
                    │      dashboard         │
                    └───────────┬────────────┘
                                │
        ┌───────────────────────┼──────────────────────┐
        │                       │                      │
┌───────▼──────────┐  ┌─────────▼─────────┐          │
│ access speaker   │  │ access participant│          │
│    dashboard     │  │    dashboard      │          │
└──────────────────┘  └───────────────────┘          │


═══════════════════════════════════════════════════════════════════════════════

                            ROUTING STRUCTURE

PUBLIC ROUTES
├── /conference/dashboard                    → General dashboard
├── /conference/{nid}/dashboard              → Conference page
├── /conference/{nid}/register               → Registration
├── /conference/{nid}/abstract               → Abstract submission
└── /conference/{nid}/travel                 → Travel form

ADMIN ROUTES
├── /admin/conference                        → Admin dashboard
├── /admin/conference/overview               → System overview
├── /admin/conference/guide                  → User guide
├── /admin/conference/content-types          → Content type generator
└── /admin/conference/webforms               → Webform generator

ORGANIZER ROUTES
├── /organizer/conference-dashboard          → Main dashboard
├── /organizer/conferences                   → Manage conferences
├── /organizer/webform/{id}/submissions      → View registrations
└── /organizer/conference/{id}               → Conference details

COMMITTEE ROUTES
├── /committee/conference-dashboard          → Main dashboard
├── /committee/webforms                      → Accessible webforms
├── /committee/webform/{id}/submissions      → Review submissions
└── /committee/review/{id}                   → Individual review

REVIEWER ROUTES
├── /reviewer/conference-dashboard           → Main dashboard
├── /reviewer/abstracts                      → Abstracts to review
├── /reviewer/webform/{id}/submissions       → Review abstracts
└── /reviewer/review/{id}                    → Review interface

SPEAKER ROUTES
├── /speaker/conference-dashboard            → Main dashboard
├── /speaker/presentations                   → Manage presentations
├── /speaker/webform/{id}/submissions        → View submissions
└── /speaker/profile/{id}                    → Profile management

PARTICIPANT ROUTES
├── /participant/conference-dashboard        → Main dashboard
├── /participant/registrations               → My registrations
├── /participant/webform/{id}/submissions    → Registration details
└── /participant/profile/{id}                → My profile


═══════════════════════════════════════════════════════════════════════════════

                         CONTROLLER ARCHITECTURE

┌───────────────────────────────────────────────────────────────────┐
│                    Drupal\avt_conference\Controller               │
└───────────────────────────────────────────────────────────────────┘

├── ConferenceAdminController.php
│   ├── overview()                    → System overview page
│   ├── dashboard()                   → Admin dashboard
│   ├── getSystemStatus()             → Status information
│   ├── getRecentActivity()           → Activity tracking
│   └── getStatistics()               → Statistical data
│
├── CommitteeDashboardController.php
│   ├── committeeDashboard()          → Main dashboard
│   ├── committeeWebforms()           → Webform list
│   ├── committeeWebformSubmissions() → Submission list
│   └── committeeReviewSubmission()   → Review interface
│
├── SpeakerDashboardController.php
│   ├── speakerDashboard()            → Main dashboard
│   ├── speakerWebforms()             → Presentation list
│   ├── speakerWebformSubmissions()   → Submission management
│   └── speakerReviewSubmission()     → Profile management
│
├── OrganizerDashboardController.php
│   ├── organizerDashboard()          → Main dashboard
│   ├── organizerWebforms()           → Conference list
│   ├── organizerWebformSubmissions() → Registration list
│   └── organizerReviewSubmission()   → Conference details
│
├── ReviewerDashboardController.php
│   ├── reviewerDashboard()           → Main dashboard
│   ├── reviewerWebforms()            → Abstract list
│   ├── reviewerWebformSubmissions()  → Review interface
│   └── reviewerReviewSubmission()    → Review submission
│
└── ParticipantDashboardController.php
    ├── participantDashboard()        → Main dashboard
    ├── participantWebforms()         → Registration list
    ├── participantWebformSubmissions() → Registration details
    └── participantReviewSubmission()  → Profile view


═══════════════════════════════════════════════════════════════════════════════

                              IMPLEMENTATION STATUS

✓ COMPLETED
├── ✓ 6 Dashboard Controllers Created
├── ✓ 31 Routes Configured
├── ✓ 7 Permissions Defined
├── ✓ Documentation Complete
├── ✓ Routing File Updated
└── ✓ Permissions File Created

⧗ PENDING DEPLOYMENT
├── ⧗ Module Installation/Update
├── ⧗ Role Creation
├── ⧗ Permission Assignment
├── ⧗ Webform Configuration
└── ⧗ User Testing

═══════════════════════════════════════════════════════════════════════════════

                            DEPLOYMENT COMMANDS

# Install/Update Module
drush en avt_conference -y
drush cr

# Import Configuration (if using config management)
drush config:import -y

# Rebuild Cache
drush cache:rebuild

# Update Database
drush updatedb

═══════════════════════════════════════════════════════════════════════════════
```
