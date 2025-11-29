# Conference Management System - Workflow Diagrams

**Module:** avt_conference  
**Purpose:** Visual representation of conference workflows  
**Date:** November 29, 2025

---

## Table of Contents

1. [Complete Conference Lifecycle](#complete-conference-lifecycle)
2. [Conference Setup Workflow](#conference-setup-workflow)
3. [Call for Papers Workflow](#call-for-papers-workflow)
4. [Registration Workflow](#registration-workflow)
5. [Abstract Review Workflow](#abstract-review-workflow)
6. [Session Scheduling Workflow](#session-scheduling-workflow)
7. [Conference Day Workflow](#conference-day-workflow)
8. [Post-Conference Workflow](#post-conference-workflow)
9. [User Role Interactions](#user-role-interactions)

---

## Complete Conference Lifecycle

```
┌─────────────────────────────────────────────────────────────────────┐
│                    COMPLETE CONFERENCE LIFECYCLE                     │
└─────────────────────────────────────────────────────────────────────┘

Phase 1: PLANNING (Weeks 1-4)
┌──────────────────────────────────────────────────────────┐
│ 1. Conference Setup                                       │
│    └─ Create conference                                   │
│    └─ Set dates, venue, deadlines                         │
│    └─ Configure payment gateway                           │
│    └─ Setup themes/tracks                                 │
│    └─ Create conference menus                             │
└──────────────────────────────────────────────────────────┘
                         ↓
┌──────────────────────────────────────────────────────────┐
│ 2. Forms Setup                                            │
│    └─ Create registration webform                         │
│    └─ Create abstract submission webform                  │
│    └─ Create travel support webform                       │
│    └─ Create accommodation webform                        │
│    └─ Link forms to conference                            │
└──────────────────────────────────────────────────────────┘
                         ↓
Phase 2: CALL FOR PAPERS (Weeks 5-12)
┌──────────────────────────────────────────────────────────┐
│ 3. Publish Call for Papers                                │
│    └─ Announce CFP                                        │
│    └─ Open abstract submission                            │
│    └─ Send reminders before deadline                      │
└──────────────────────────────────────────────────────────┘
                         ↓
┌──────────────────────────────────────────────────────────┐
│ 4. Abstract Submission Period                             │
│    └─ Authors submit abstracts                            │
│    └─ System tracks submissions                           │
│    └─ Deadline enforcement                                │
└──────────────────────────────────────────────────────────┘
                         ↓
Phase 3: REVIEW (Weeks 13-16)
┌──────────────────────────────────────────────────────────┐
│ 5. Review Process                                         │
│    └─ Assign papers to reviewers                          │
│    └─ Reviewers evaluate submissions                      │
│    └─ Collect scores and feedback                         │
│    └─ Organizers make decisions                           │
│    └─ Notify authors                                      │
└──────────────────────────────────────────────────────────┘
                         ↓
┌──────────────────────────────────────────────────────────┐
│ 6. Revision Period (if needed)                            │
│    └─ Authors submit revisions                            │
│    └─ Re-review if necessary                              │
│    └─ Final acceptance                                    │
└──────────────────────────────────────────────────────────┘
                         ↓
Phase 4: REGISTRATION (Weeks 13-20)
┌──────────────────────────────────────────────────────────┐
│ 7. Open Registration                                      │
│    └─ Attendees register                                  │
│    └─ Payment processing                                  │
│    └─ Travel support applications                         │
│    └─ Accommodation bookings                              │
│    └─ Poster uploads                                      │
└──────────────────────────────────────────────────────────┘
                         ↓
Phase 5: PREPARATION (Weeks 18-20)
┌──────────────────────────────────────────────────────────┐
│ 8. Session Scheduling                                     │
│    └─ Create sessions                                     │
│    └─ Assign papers to sessions                           │
│    └─ Assign chairs/moderators                            │
│    └─ Publish schedule                                    │
│    └─ Generate QR codes                                   │
└──────────────────────────────────────────────────────────┘
                         ↓
Phase 6: CONFERENCE DAY (Week 21)
┌──────────────────────────────────────────────────────────┐
│ 9. Conference Execution                                   │
│    └─ Check-in attendees                                  │
│    └─ Manage sessions                                     │
│    └─ Track attendance                                    │
│    └─ Support speakers                                    │
└──────────────────────────────────────────────────────────┘
                         ↓
Phase 7: POST-CONFERENCE (Weeks 22-24)
┌──────────────────────────────────────────────────────────┐
│ 10. Post-Event Activities                                 │
│    └─ Collect feedback                                    │
│    └─ Generate certificates                               │
│    └─ Share content (slides, recordings)                  │
│    └─ Generate reports                                    │
│    └─ Archive materials                                   │
└──────────────────────────────────────────────────────────┘
```

---

## Conference Setup Workflow

```
                      CONFERENCE SETUP WORKFLOW
                                
    ┌─────────────┐
    │ Organizer   │
    │ Logs In     │
    └──────┬──────┘
           │
           ↓
    ┌──────────────────────┐
    │ Create Conference    │
    │ (Content Node)       │
    └──────┬───────────────┘
           │
           ↓
    ┌──────────────────────┐      Basic Information:
    │ Fill Basic Info      │      • Conference Name
    └──────┬───────────────┘      • Description
           │                      • Dates (Start/End)
           ↓                      • Venue & Address
    ┌──────────────────────┐      • Conference Website
    │ Configure Deadlines  │      
    └──────┬───────────────┘      Deadlines:
           │                      • Registration Deadline
           ↓                      • Abstract Deadline
    ┌──────────────────────┐      • Payment Deadline
    │ Setup Payment        │      
    └──────┬───────────────┘      Payment:
           │                      • Select Gateway
           ↓                      • Set Fee Amount
    ┌──────────────────────┐      • Currency
    │ Create Themes/Tracks │
    └──────┬───────────────┘      Themes:
           │                      • Technical Sessions
           ↓                      • Workshops
    ┌──────────────────────┐      • Keynotes
    │ Setup Forms          │
    └──────┬───────────────┘      Forms:
           │                      • Registration Form
           ↓                      • Abstract Form
    ┌──────────────────────┐      • Travel Form
    │ Assign Organizers    │      • Accommodation Form
    │ & Committee          │
    └──────┬───────────────┘
           │
           ↓
    ┌──────────────────────┐
    │ Save & Publish       │
    └──────┬───────────────┘
           │
           ↓
    ┌──────────────────────┐
    │ Conference Live      │
    └──────────────────────┘
```

---

## Call for Papers Workflow

```
                    CALL FOR PAPERS WORKFLOW

┌─────────────────────┐           ┌─────────────────────┐
│   ORGANIZER SIDE    │           │    AUTHOR SIDE      │
└─────────────────────┘           └─────────────────────┘
          │                                   │
          ↓                                   │
┌────────────────────┐                        │
│ Create CFP Page    │                        │
│ • Guidelines       │                        │
│ • Topics           │                        │
│ • Deadlines        │                        │
│ • Requirements     │                        │
└────────┬───────────┘                        │
         │                                    │
         ↓                                    │
┌────────────────────┐                        │
│ Publish CFP        │                        │
│ (Make Public)      │                        │
└────────┬───────────┘                        │
         │                                    │
         ↓                                    │
┌────────────────────┐                        │
│ Send Announcements │────────Email──────────→│
│ via Email          │                        │
└────────┬───────────┘                        │
         │                                    ↓
         │                          ┌─────────────────────┐
         │                          │ Receive CFP         │
         │                          │ Announcement        │
         │                          └──────────┬──────────┘
         │                                     │
         │                                     ↓
         │                          ┌─────────────────────┐
         │                          │ Review Guidelines   │
         │                          │ & Requirements      │
         │                          └──────────┬──────────┘
         │                                     │
         │                                     ↓
         │                          ┌─────────────────────┐
         │                          │ Access Submission   │
         │                          │ Portal              │
         │                          └──────────┬──────────┘
         │                                     │
         │                                     ↓
         │                          ┌─────────────────────┐
         │                          │ Fill Abstract Form: │
         │                          │ • Title             │
         │                          │ • Authors           │
         │                          │ • Abstract Text     │
         │                          │ • Keywords          │
         │                          │ • Track/Theme       │
         │                          │ • Upload PDF        │
         │                          └──────────┬──────────┘
         │                                     │
         │                                     ↓
         │                          ┌─────────────────────┐
         │                          │ Submit Abstract     │
         │                          └──────────┬──────────┘
         │                                     │
         │              ┌──────────────────────┘
         │              │
         ↓              ↓
┌────────────────────────────┐
│ Track Submissions          │
│ • Count                    │
│ • By Track                 │
│ • Before Deadline          │
└────────┬───────────────────┘
         │
         ↓
┌────────────────────┐         ┌─────────────────────┐
│ Send Reminders     │────────→│ Reminder Emails     │
│ Before Deadline    │         │ (1 week, 3 days,    │
└────────┬───────────┘         │  1 day before)      │
         │                     └─────────────────────┘
         ↓
┌────────────────────┐
│ Close Submissions  │
│ (Deadline Reached) │
└────────┬───────────┘
         │
         ↓
┌────────────────────┐         ┌─────────────────────┐
│ Send Confirmation  │────────→│ "Thank you for      │
│ to All Authors     │         │  submission" email  │
└────────────────────┘         └─────────────────────┘
```

---

## Registration Workflow

```
                     REGISTRATION WORKFLOW

              ┌───────────────┐
              │  Participant  │
              │  Visits Site  │
              └───────┬───────┘
                      │
                      ↓
              ┌───────────────────┐
              │ Browse Conference │
              │ Information       │
              └───────┬───────────┘
                      │
                      ↓
              ┌───────────────────┐
              │ Click "Register"  │
              └───────┬───────────┘
                      │
                      ↓
        ┌─────────────┴─────────────┐
        │                           │
        ↓                           ↓
┌──────────────┐            ┌──────────────┐
│ Has Account? │            │ New User?    │
│ Login        │            │ Register     │
└──────┬───────┘            └──────┬───────┘
       │                           │
       └──────────┬────────────────┘
                  │
                  ↓
        ┌─────────────────────┐
        │ Registration Form    │
        │ • Personal Info      │
        │ • Category           │
        │ • Dietary            │
        │ • Accommodation      │
        │ • Special Needs      │
        └─────────┬────────────┘
                  │
                  ↓
        ┌─────────────────────┐
        │ Submit Registration │
        └─────────┬────────────┘
                  │
                  ↓
        ┌─────────────────────┐
        │ Payment Required?   │
        └─────────┬────────────┘
                  │
         ┌────────┴────────┐
         │                 │
    YES  ↓                 ↓  NO
┌─────────────────┐  ┌─────────────────┐
│ Payment Gateway │  │ Free/Later      │
│ • Razorpay      │  │ Registration    │
│ • PayPal        │  └────────┬────────┘
│ • Stripe        │           │
└────────┬────────┘           │
         │                    │
         ↓                    │
┌─────────────────┐           │
│ Process Payment │           │
└────────┬────────┘           │
         │                    │
    ┌────┴────┐               │
    │         │               │
SUCCESS  FAILED               │
    │         │               │
    ↓         ↓               │
┌────────┐ ┌──────────┐      │
│Confirm │ │Retry or  │      │
│Payment │ │Offline   │      │
└───┬────┘ └────┬─────┘      │
    │           │            │
    │           ↓            │
    │    ┌──────────────┐   │
    │    │Upload Proof  │   │
    │    │(if offline)  │   │
    │    └──────┬───────┘   │
    │           │            │
    └───────┬───┴────────────┘
            │
            ↓
    ┌───────────────────┐
    │ Generate QR Code  │
    └───────┬───────────┘
            │
            ↓
    ┌───────────────────────┐
    │ Send Confirmation     │
    │ Email with:           │
    │ • Registration Details│
    │ • QR Code             │
    │ • Payment Receipt     │
    │ • Conference Info     │
    └───────┬───────────────┘
            │
            ↓
    ┌───────────────────────┐
    │ Additional Forms:     │
    │ • Arrival/Departure   │
    │ • Travel Support      │
    │ • Accommodation       │
    │ • Poster Upload       │
    └───────┬───────────────┘
            │
            ↓
    ┌───────────────────────┐
    │ Registration Complete │
    │ Access Dashboard      │
    └───────────────────────┘

    ADMIN SIDE:
    ┌───────────────────────┐
    │ Track Registrations   │
    │ • View All            │
    │ • Filter by Category  │
    │ • Export Reports      │
    │ • Verify Payments     │
    └───────────────────────┘
```

---

## Abstract Review Workflow

```
                    ABSTRACT REVIEW WORKFLOW

Phase 1: ASSIGNMENT
┌─────────────────────────────────────────────────────────┐
│                      ORGANIZER                          │
└─────────────────────────────────────────────────────────┘
                            │
                            ↓
                  ┌─────────────────┐
                  │ View Submissions│
                  │ List            │
                  └────────┬────────┘
                           │
              ┌────────────┴────────────┐
              │                         │
              ↓                         ↓
    ┌──────────────────┐      ┌──────────────────┐
    │ Automatic        │      │ Manual           │
    │ Assignment       │      │ Assignment       │
    │ • Round-robin    │      │ • Pick reviewer  │
    │ • Load balancing │      │ • By expertise   │
    │ • By expertise   │      │ • Custom         │
    └────────┬─────────┘      └────────┬─────────┘
             │                         │
             └──────────┬──────────────┘
                        │
                        ↓
              ┌─────────────────────┐
              │ Assign Papers to    │
              │ Reviewers           │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Send Notification   │
              │ to Reviewers        │
              └──────────┬──────────┘
                         │
Phase 2: REVIEW          │
┌─────────────────────────────────────────────────────────┐
│                      REVIEWER                           │
└─────────────────────────────────────────────────────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Receive Email       │
              │ Notification        │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Login to Dashboard  │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ View Assigned       │
              │ Papers List         │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Select Paper to     │
              │ Review              │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Read Abstract       │
              │ • Title             │
              │ • Authors           │
              │ • Content           │
              │ • Keywords          │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Complete Evaluation │
              │ Form:               │
              │                     │
              │ Scores (1-5):       │
              │ • Originality       │
              │ • Relevance         │
              │ • Clarity           │
              │ • Methodology       │
              │                     │
              │ Comments:           │
              │ • Strengths         │
              │ • Weaknesses        │
              │ • Suggestions       │
              │                     │
              │ Recommendation:     │
              │ ○ Accept            │
              │ ○ Revise & Resubmit │
              │ ○ Reject            │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Submit Review       │
              └──────────┬──────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ Review Next Paper   │
              │ (if any)            │
              └─────────────────────┘

Phase 3: DECISION
┌─────────────────────────────────────────────────────────┐
│                      ORGANIZER                          │
└─────────────────────────────────────────────────────────┘
                         │
                         ↓
              ┌─────────────────────┐
              │ View Review Results │
              │ • All reviews       │
              │ • Average scores    │
              │ • Comments          │
              │ • Recommendations   │
              └──────────┬──────────┘
                         │
              ┌──────────┴──────────┐
              │                     │
              ↓                     ↓
    ┌─────────────────┐   ┌─────────────────┐
    │ Unanimous       │   │ Conflicting     │
    │ Decision        │   │ Reviews         │
    └────────┬────────┘   └────────┬────────┘
             │                     │
             ↓                     ↓
    ┌─────────────────┐   ┌─────────────────┐
    │ Accept/Reject   │   │ Organizer Makes │
    │ Automatically   │   │ Final Decision  │
    └────────┬────────┘   └────────┬────────┘
             │                     │
             └──────────┬──────────┘
                        │
                        ↓
         ┌──────────────┴──────────────┐
         │                             │
    ACCEPT                        REJECT
         │                             │
         ↓                             ↓
┌─────────────────┐          ┌─────────────────┐
│ Acceptance Email│          │ Rejection Email │
│ to Author       │          │ to Author       │
│ • Congrats      │          │ • Thank you     │
│ • Next steps    │          │ • Feedback      │
│ • Deadlines     │          │ • Encouragement │
└────────┬────────┘          └─────────────────┘
         │
         ↓
┌─────────────────┐
│ Camera-Ready    │
│ Submission      │
│ Deadline        │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Assign to       │
│ Session         │
└─────────────────┘

REVISE & RESUBMIT
         │
         ↓
┌─────────────────┐
│ Revision Request│
│ Email to Author │
│ • Feedback      │
│ • Guidelines    │
│ • New Deadline  │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Author Submits  │
│ Revised Version │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Re-Review       │
│ Process         │
└─────────────────┘
```

---

## Session Scheduling Workflow

```
                  SESSION SCHEDULING WORKFLOW

┌─────────────────────────────────────────────────────────┐
│                      ORGANIZER                          │
└─────────────────────────────────────────────────────────┘
                            │
                            ↓
                  ┌─────────────────┐
                  │ Create Session  │
                  │ Templates       │
                  └────────┬────────┘
                           │
                  ┌────────┴────────┐
                  │ Session Details:│
                  │ • Type          │
                  │ • Track         │
                  │ • Duration      │
                  │ • Venue         │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ View Accepted   │
                  │ Papers          │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Group Papers    │
                  │ by Theme/Track  │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Assign Papers   │
                  │ to Sessions     │
                  │                 │
                  │ Session 1:      │
                  │ • Paper A       │
                  │ • Paper B       │
                  │ • Paper C       │
                  │                 │
                  │ Session 2:      │
                  │ • Paper D       │
                  │ • Paper E       │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Set Time Slots  │
                  │                 │
                  │ Day 1:          │
                  │ 09:00-10:30     │
                  │ 11:00-12:30     │
                  │ 14:00-15:30     │
                  │                 │
                  │ Day 2:          │
                  │ 09:00-10:30     │
                  │ ...             │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Assign Venues   │
                  │                 │
                  │ • Hall A        │
                  │ • Hall B        │
                  │ • Workshop Room │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Assign Session  │
                  │ Chairs/         │
                  │ Moderators      │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Review Schedule │
                  │ • Check overlaps│
                  │ • Verify times  │
                  │ • Validate      │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Publish Schedule│
                  │ (Make Public)   │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Notify All      │
                  │ Participants    │
                  │ • Speakers      │
                  │ • Chairs        │
                  │ • Attendees     │
                  └─────────────────┘

┌─────────────────────────────────────────────────────────┐
│              PARTICIPANTS VIEW SCHEDULE                  │
└─────────────────────────────────────────────────────────┘
                            │
                            ↓
                  ┌─────────────────┐
                  │ Access Schedule │
                  │ Page            │
                  └────────┬────────┘
                           │
                  ┌────────┴────────┐
                  │ View Options:   │
                  │ • Grid View     │
                  │ • List View     │
                  │ • By Day        │
                  │ • By Track      │
                  │ • Search        │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Mark Favorites  │
                  │ (Personal)      │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Export to       │
                  │ Calendar (iCal) │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Receive         │
                  │ Reminders       │
                  └─────────────────┘
```

---

## Conference Day Workflow

```
                    CONFERENCE DAY WORKFLOW

┌─────────────────────────────────────────────────────────┐
│                     MORNING SETUP                        │
└─────────────────────────────────────────────────────────┘
                            │
                            ↓
                  ┌─────────────────┐
                  │ Registration    │
                  │ Desk Opens      │
                  └────────┬────────┘
                           │
┌──────────────────────────┴─────────────────────────────┐
│                                                        │
↓                                                        ↓
PARTICIPANT ARRIVES                           ORGANIZER/STAFF
                                                         │
┌─────────────────┐                            ┌────────────────┐
│ Arrive at Venue │                            │ Scan QR Code   │
└────────┬────────┘                            │ or Check Badge │
         │                                     └────────┬───────┘
         ↓                                              │
┌─────────────────┐                            ┌────────────────┐
│ Present QR Code │                            │ Verify         │
│ (from email)    │──────────────────────────→ │ Registration   │
└─────────────────┘                            └────────┬───────┘
                                                        │
                                               ┌────────┴───────┐
                                               │                │
                                          VALID           INVALID
                                               │                │
                                               ↓                ↓
                                      ┌─────────────┐  ┌─────────────┐
                                      │ Mark as     │  │ Resolve     │
                                      │ Checked In  │  │ Issue       │
                                      └──────┬──────┘  └─────────────┘
                                             │
                                             ↓
                                      ┌─────────────┐
                                      │ Print Badge │
                                      └──────┬──────┘
                                             │
┌────────────────────────────────────────────┘
│
↓
┌─────────────────┐
│ Receive Badge   │
│ & Materials     │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Attend Sessions │
└────────┬────────┘
         │
         ↓

SESSION MANAGEMENT (Repeats for Each Session)
═══════════════════════════════════════════════

┌─────────────────────────────────────────────────────────┐
│                    SESSION CHAIR                         │
└─────────────────────────────────────────────────────────┘
                            │
                            ↓
                  ┌─────────────────┐
                  │ Arrive 15 min   │
                  │ Before Session  │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Check Setup     │
                  │ • Projector     │
                  │ • Microphones   │
                  │ • Speakers      │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Session Starts  │
                  │ (Mark Start     │
                  │  Time)          │
                  └────────┬────────┘
                           │
                           ↓
                  ┌─────────────────┐
                  │ Introduce       │
                  │ Session & Theme │
                  └────────┬────────┘
                           │
         ┌─────────────────┴─────────────────┐
         │                                   │
         ↓                                   ↓
┌─────────────────┐                 ┌─────────────────┐
│ For Each Paper  │                 │ SPEAKER         │
└────────┬────────┘                 └────────┬────────┘
         │                                   │
         ↓                                   ↓
┌─────────────────┐                 ┌─────────────────┐
│ Introduce       │                 │ Present Paper   │
│ Speaker         │                 │ (15-20 min)     │
└────────┬────────┘                 └────────┬────────┘
         │                                   │
         └──────────┬────────────────────────┘
                    │
                    ↓
         ┌──────────────────┐
         │ Q&A              │
         │ (5-10 min)       │
         └──────┬───────────┘
                │
                ↓
         ┌──────────────────┐
         │ Next Speaker or  │
         │ Break            │
         └──────┬───────────┘
                │
                ↓
         ┌──────────────────┐
         │ Session Ends     │
         │ (Mark End Time)  │
         └──────┬───────────┘
                │
                ↓
         ┌──────────────────┐
         │ Track Attendance │
         │ (via system)     │
         └──────────────────┘

END OF DAY
═══════════
         │
         ↓
┌─────────────────┐
│ Generate Daily  │
│ Attendance      │
│ Report          │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Backup Session  │
│ Data            │
└─────────────────┘
```

---

## Post-Conference Workflow

```
                  POST-CONFERENCE WORKFLOW

┌─────────────────────────────────────────────────────────┐
│                  DAY AFTER CONFERENCE                    │
└─────────────────────────────────────────────────────────┘
                            │
                            ↓
                  ┌─────────────────┐
                  │ Send Thank You  │
                  │ Email to All    │
                  └────────┬────────┘
                           │
         ┌─────────────────┴─────────────────┐
         │                                   │
         ↓                                   ↓
┌─────────────────┐               ┌─────────────────┐
│ Include Feedback│               │ Ask for Photos/ │
│ Form Link       │               │ Comments        │
└────────┬────────┘               └─────────────────┘
         │
         ↓
┌─────────────────────────────────────────────────────────┐
│              FEEDBACK COLLECTION (Week 1)                │
└─────────────────────────────────────────────────────────┘
         │
         ↓
┌─────────────────┐
│ Participants    │
│ Submit Feedback │
│                 │
│ Rate:           │
│ • Overall Event │
│ • Sessions      │
│ • Speakers      │
│ • Venue         │
│ • Organization  │
│                 │
│ Comments:       │
│ • What worked   │
│ • Improvements  │
│ • Suggestions   │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ System          │
│ Aggregates      │
│ Feedback        │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Generate        │
│ Feedback Report │
└────────┬────────┘
         │
         ↓
┌─────────────────────────────────────────────────────────┐
│         CERTIFICATE GENERATION (Week 1-2)                │
└─────────────────────────────────────────────────────────┘
         │
         ↓
┌─────────────────┐
│ System Checks   │
│ Attendance:     │
│                 │
│ • Minimum 80%   │
│ • Checked in    │
│ • Session       │
│   attendance    │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Generate        │
│ Certificates:   │
│                 │
│ For:            │
│ • Participants  │
│ • Speakers      │
│ • Reviewers     │
│ • Organizers    │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Email           │
│ Certificates    │
│ as PDF          │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Also Available  │
│ for Download in │
│ User Dashboard  │
└────────┬────────┘
         │
         ↓
┌─────────────────────────────────────────────────────────┐
│           CONTENT SHARING (Week 2-3)                     │
└─────────────────────────────────────────────────────────┘
         │
         ↓
┌─────────────────┐
│ Collect Content:│
│                 │
│ • Presentation  │
│   Slides        │
│ • Session       │
│   Recordings    │
│ • Photos        │
│ • Videos        │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Create Content  │
│ Sharing Portal  │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Email Link to   │
│ All Attendees   │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Participants    │
│ Access & Share  │
└────────┬────────┘
         │
         ↓
┌─────────────────────────────────────────────────────────┐
│             FINAL REPORTS (Week 3-4)                     │
└─────────────────────────────────────────────────────────┘
         │
         ↓
┌─────────────────┐
│ Generate        │
│ Comprehensive   │
│ Reports:        │
│                 │
│ • Attendance    │
│   Stats         │
│ • Registration  │
│   Numbers       │
│ • Revenue       │
│ • Paper Stats   │
│ • Feedback      │
│   Analysis      │
│ • Session       │
│   Performance   │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Share Reports   │
│ with            │
│ Stakeholders    │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Archive All     │
│ Conference Data │
└────────┬────────┘
         │
         ↓
┌─────────────────┐
│ Plan Next       │
│ Conference      │
│ (Based on       │
│  learnings)     │
└─────────────────┘
```

---

## User Role Interactions

```
                    USER ROLE INTERACTION DIAGRAM

┌─────────────────────────────────────────────────────────────────────┐
│                         ADMINISTRATOR                               │
│                         (Full Access)                               │
└─────────────────────────────────────────────────────────────────────┘
         │                    │                    │
         │                    │                    │
         ↓                    ↓                    ↓
┌──────────────────┐ ┌──────────────────┐ ┌──────────────────┐
│    ORGANIZER     │ │    REVIEWER      │ │   PARTICIPANT    │
│                  │ │                  │ │                  │
│ • Create conf    │ │ • Review papers  │ │ • Register       │
│ • Assign roles   │ │ • Rate & score   │ │ • Submit papers  │
│ • Make decisions │ │ • Recommend      │ │ • Pay fees       │
│ • Schedule       │ │ • Comment        │ │ • Upload docs    │
│ • Generate       │ │ • Track workload │ │ • View schedule  │
│   reports        │ │                  │ │ • Attend         │
└────────┬─────────┘ └────────┬─────────┘ └────────┬─────────┘
         │                    │                    │
         │    Assigns         │                    │
         ├───────────────────→│                    │
         │                    │                    │
         │                    │ Reviews            │
         │                    │ Papers             │
         │                    ├───────────────────→│
         │                    │                    │
         │    Makes           │                    │
         │    Decisions       │                    │
         │───────────────────────────────────────→│
         │                    │                    │
         │                    │    Notifies        │
         ├────────────────────────────────────────→│
         │                    │                    │
         │                    │                    │
         ↓                    ↓                    ↓
┌──────────────────────────────────────────────────────────┐
│                      CONFERENCE SYSTEM                    │
│                                                           │
│ • Stores all data                                         │
│ • Manages workflows                                       │
│ • Sends notifications                                     │
│ • Generates reports                                       │
│ • Tracks all activities                                   │
└──────────────────────────────────────────────────────────┘

WORKFLOW INTERACTIONS:
═════════════════════

1. CONFERENCE CREATION
   Organizer → Creates Conference → System

2. PAPER SUBMISSION
   Participant → Submits Abstract → System → Stores

3. REVIEW ASSIGNMENT
   Organizer → Assigns to Reviewer → System → Notifies Reviewer

4. REVIEW SUBMISSION
   Reviewer → Submits Review → System → Notifies Organizer

5. DECISION MAKING
   Organizer → Makes Decision → System → Notifies Participant

6. REGISTRATION
   Participant → Registers → System → Processes Payment → Confirms

7. SESSION SCHEDULING
   Organizer → Creates Schedule → System → Notifies All

8. CERTIFICATE GENERATION
   System → Checks Attendance → Generates Cert → Sends to Participant

DATA FLOW:
═════════

                Organizer
                    ↕
   Reviewer ← → System ← → Participant
                    ↕
                Administrator

All interactions go through the system which:
• Validates permissions
• Logs activities
• Sends notifications
• Maintains data integrity
• Generates reports
```

---

## Technology Stack & Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    PRESENTATION LAYER                    │
├─────────────────────────────────────────────────────────┤
│ • Drupal Themes                                          │
│ • Twig Templates                                         │
│ • CSS/JavaScript                                         │
│ • Bootstrap (for responsive design)                      │
└─────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────┐
│                   APPLICATION LAYER                      │
├─────────────────────────────────────────────────────────┤
│ Controllers:                                             │
│ • ConferenceAdminController                              │
│ • OrganizerDashboardController                           │
│ • ReviewerDashboardController                            │
│ • ParticipantDashboardController                         │
│                                                          │
│ Services:                                                │
│ • ConferenceService                                      │
│ • ReviewService (to be created)                          │
│ • PaymentService (to be created)                         │
│ • CertificateService (to be created)                     │
│                                                          │
│ Event Subscribers:                                       │
│ • WebformSubmissionCheckSubscriber                       │
│ • LogoutRedirectSubscriber                               │
└─────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────┐
│                     DATA LAYER                           │
├─────────────────────────────────────────────────────────┤
│ Content Types:                                           │
│ • Conference (node)                                      │
│ • Conference Speaker (node)                              │
│ • Conference Session (node)                              │
│                                                          │
│ Webforms:                                                │
│ • Registration Form                                      │
│ • Abstract Submission Form                               │
│ • Travel Support Form                                    │
│ • Accommodation Form                                     │
│ • Feedback Form                                          │
│                                                          │
│ Custom Tables:                                           │
│ • conference_sessions                                    │
│ • paper_assignments                                      │
│ • paper_reviews                                          │
│ • payment_transactions                                   │
│ • conference_attendance                                  │
│ • conference_certificates                                │
└─────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────┐
│                  INTEGRATION LAYER                       │
├─────────────────────────────────────────────────────────┤
│ • Payment Gateways (Razorpay, PayPal, Stripe)            │
│ • Email Service (avt_communication module)               │
│ • QR Code Generation Library                             │
│ • PDF Generation (for certificates)                      │
│ • Calendar Export (iCal)                                 │
└─────────────────────────────────────────────────────────┘
                            ↕
┌─────────────────────────────────────────────────────────┐
│                   DATABASE (MySQL)                       │
└─────────────────────────────────────────────────────────┘
```

---

**Document Version:** 1.0  
**Last Updated:** November 29, 2025  
**Status:** Reference Documentation

*These workflows represent the complete conference management lifecycle. Use this document as a reference when implementing features or explaining system functionality to stakeholders.*
