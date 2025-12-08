# Admin Abstract Review Workflow - Visual Guide

```
                    ADMIN ABSTRACT REVIEW & DECISION WORKFLOW
                    ==========================================

┌─────────────────────────────────────────────────────────────────────────────┐
│                          STEP 1: AUTHOR SUBMITS ABSTRACT                    │
│                                                                               │
│  Author Dashboard (/participant/conference/{id})                             │
│  ┌─────────────────────────────────────────────────────────────────┐       │
│  │ Conference Abstract Submission                                   │       │
│  │ [Submit Abstract] button                                         │       │
│  └─────────────────────────────────────────────────────────────────┘       │
│                                    ↓                                         │
│  System creates entry:                                                       │
│  ├─ Table: avt_conference_abstract_submissions                              │
│  ├─ Status: "pending"                                                        │
│  ├─ Version: 1                                                               │
│  └─ Tracking ID generated                                                    │
└─────────────────────────────────────────────────────────────────────────────┘
                                     ↓
┌─────────────────────────────────────────────────────────────────────────────┐
│                    STEP 2: ADMIN VIEWS SUBMISSIONS                          │
│                                                                               │
│  Route: /conference-admin/conference/{id}/abstracts                           │
│  ┌──────────────────────────────────────────────────────────────────────┐  │
│  │ 📊 Abstract Management Dashboard                                      │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ [All] [Pending:12] [Under Review:8] [Reviewed:5] [Decided:10]       │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ STATISTICS CARDS:                                                     │  │
│  │ ┌────────┬────────┬─────────┬─────────┬──────────┐                  │  │
│  │ │ Total  │Pending │Reviewing│Reviewed │ Decided  │                  │  │
│  │ │   45   │   12   │    8    │    5    │    10    │                  │  │
│  │ └────────┴────────┴─────────┴─────────┴──────────┘                  │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ TABLE:                                                                │  │
│  │ ┌──┬─────────────┬────────┬────────┬───────────┬──────────────────┐│  │
│  │ │ID│ Title       │ Author │ Status │ Reviews   │ Actions          ││  │
│  │ ├──┼─────────────┼────────┼────────┼───────────┼──────────────────┤│  │
│  │ │14│AI in Health │John Doe│⏳Pending│ 0/0       │[👤Assign][👁️]  ││  │
│  │ │15│ML for Data  │Jane S. │📝Review│ 2/3 (67%) │[📊Track][➕]    ││  │
│  │ │16│Deep Learning│Bob J.  │✅Review│ 3/3 (100%)│[⚖️Decide][👁️]  ││  │
│  │ └──┴─────────────┴────────┴────────┴───────────┴──────────────────┘│  │
│  └──────────────────────────────────────────────────────────────────────┘  │
│                                                                               │
│  Admin clicks "👤 Assign" button for Abstract #14                           │
└─────────────────────────────────────────────────────────────────────────────┘
                                     ↓
┌─────────────────────────────────────────────────────────────────────────────┐
│                    STEP 3: ASSIGN REVIEWERS                                 │
│                                                                               │
│  Route: /conference-admin/reviews/assign/{submission_id}/{conference_id}      │
│  ┌──────────────────────────────────────────────────────────────────────┐  │
│  │ 📋 Assign Reviewers - "AI in Healthcare Systems"                     │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ ABSTRACT INFO:                                                        │  │
│  │ Author: John Doe | Keywords: AI, Healthcare | Date: Dec 1, 2025     │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ CURRENTLY ASSIGNED (0)                                                │  │
│  │ [No reviewers assigned yet]                                           │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ ADD REVIEWER #1:                                                      │  │
│  │ Type: ⦿ User-based  ○ Link-based                                     │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ User: [Dr. Sarah Smith▾] (autocomplete)                        │  │  │
│  │ │ Email: sarah@university.edu (auto-filled)                      │  │  │
│  │ │ Deadline: [📅 Dec 15, 2025]                                    │  │  │
│  │ │ Message: "Your expertise in AI would be valuable..."          │  │  │
│  │ │ ☑ Send invitation email                                        │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  │                                                                        │  │
│  │ [➕ Add Another Reviewer]                                             │  │
│  │                                                                        │  │
│  │ ADD REVIEWER #2:                                                      │  │
│  │ Type: ○ User-based  ⦿ Link-based (external reviewer)                 │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ Name: [Prof. Mike Johnson]                                     │  │  │
│  │ │ Email: [mike.j@external.edu]                                   │  │  │
│  │ │ Affiliation: [External University] (optional)                  │  │  │
│  │ │ Deadline: [📅 Dec 15, 2025]                                    │  │  │
│  │ │ Message: "Would appreciate your review..."                     │  │  │
│  │ │ ☑ Send invitation email                                        │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  │                                                                        │  │
│  │ [➕ Add Another Reviewer] [💾 Assign All & Send Invitations]         │  │
│  └──────────────────────────────────────────────────────────────────────┘  │
│                                                                               │
│  Admin adds 3 reviewers and clicks "Assign All & Send"                      │
│                                                                               │
│  SYSTEM ACTIONS:                                                             │
│  ├─ Creates 3 entries in conference_abstract_reviews                        │
│  ├─ Generates secure tokens for link-based reviewers                        │
│  ├─ Sends invitation emails with review links                               │
│  ├─ Updates status to "under_review"                                         │
│  └─ Redirects to review tracking dashboard                                   │
└─────────────────────────────────────────────────────────────────────────────┘
                                     ↓
┌─────────────────────────────────────────────────────────────────────────────┐
│                  STEP 4: REVIEWERS RECEIVE & COMPLETE                       │
│                                                                               │
│  ┌────────────────────────────────────────────────────────────────────┐    │
│  │ EMAIL TO REVIEWERS:                                                 │    │
│  │ ─────────────────────────────────────────────────────────────────  │    │
│  │ Subject: Review Invitation for CIAA 2025                           │    │
│  │                                                                      │    │
│  │ Dear Dr. Smith,                                                     │    │
│  │                                                                      │    │
│  │ You have been invited to review an abstract for CIAA 2025.         │    │
│  │                                                                      │    │
│  │ Abstract Title: "AI in Healthcare Systems"                          │    │
│  │ Keywords: AI, Healthcare, Machine Learning                          │    │
│  │ Review Deadline: December 15, 2025                                  │    │
│  │                                                                      │    │
│  │ Personal message from admin:                                        │    │
│  │ "Your expertise in AI would be valuable for this review."          │    │
│  │                                                                      │    │
│  │ ┌──────────────────────────────────────────────────────┐           │    │
│  │ │         [📝 Submit Your Review Now]                  │           │    │
│  │ └──────────────────────────────────────────────────────┘           │    │
│  │                                                                      │    │
│  │ Review Link: /conference/review/{review_id}                         │    │
│  │ (or /conference/review/token/{token} for link-based)               │    │
│  └────────────────────────────────────────────────────────────────────┘    │
│                                     ↓                                        │
│  ┌────────────────────────────────────────────────────────────────────┐    │
│  │ REVIEW FORM:                                                        │    │
│  │ ─────────────────────────────────────────────────────────────────  │    │
│  │ Abstract: "AI in Healthcare Systems"                                │    │
│  │ Author: John Doe | Deadline: Dec 15 (⏰ 5 days remaining)          │    │
│  │                                                                      │    │
│  │ RATINGS (1-5 stars):                                                │    │
│  │ Quality of Research:     [☆☆☆☆☆] → [★★★★★]                       │    │
│  │ Originality:             [☆☆☆☆☆] → [★★★★☆]                       │    │
│  │ Relevance:               [☆☆☆☆☆] → [★★★★★]                       │    │
│  │ Clarity:                 [☆☆☆☆☆] → [★★★★☆]                       │    │
│  │                                                                      │    │
│  │ RECOMMENDATION:                                                      │    │
│  │ ⦿ Accept                                                            │    │
│  │ ○ Minor Revision Required                                           │    │
│  │ ○ Major Revision Required                                           │    │
│  │ ○ Reject                                                            │    │
│  │                                                                      │    │
│  │ PUBLIC COMMENTS (shared with author):                               │    │
│  │ [Excellent research methodology. The paper addresses...]            │    │
│  │                                                                      │    │
│  │ CONFIDENTIAL COMMENTS (admin only):                                 │    │
│  │ [Strong accept. No concerns about methodology.]                     │    │
│  │                                                                      │    │
│  │ [💾 Submit Review]                                                  │    │
│  └────────────────────────────────────────────────────────────────────┘    │
│                                                                               │
│  Reviewer completes and submits → Status updated in database                │
└─────────────────────────────────────────────────────────────────────────────┘
                                     ↓
┌─────────────────────────────────────────────────────────────────────────────┐
│                STEP 5: ADMIN MONITORS REVIEW PROGRESS                       │
│                                                                               │
│  Route: /conference-admin/reviews/submission/{submission_id}                  │
│  ┌──────────────────────────────────────────────────────────────────────┐  │
│  │ 📊 Review Progress: "AI in Healthcare Systems"                       │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ PROGRESS BAR:                                                         │  │
│  │ ╔═══════════════════════════════════════════════════╗                │  │
│  │ ║████████████████████████████████████░░░░░░░░░░░░░░║ 67% Complete   │  │
│  │ ╚═══════════════════════════════════════════════════╝                │  │
│  │ 2 of 3 reviews completed | Average Rating: 4.5/5                     │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ REVIEWER #1: ✅ Dr. Sarah Smith                                       │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ Status: Completed Dec 10, 2025                                 │  │  │
│  │ │ Recommendation: Accept                                          │  │  │
│  │ │ Ratings: Quality ★★★★★ | Originality ★★★★☆ |                │  │  │
│  │ │          Relevance ★★★★★ | Clarity ★★★★☆                     │  │  │
│  │ │ Overall: 4.5/5                                                  │  │  │
│  │ │ Comments: "Excellent research methodology..."                  │  │  │
│  │ │ Confidential: "Strong accept recommendation."                  │  │  │
│  │ │ [👁️ View Full Review]                                          │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  │                                                                        │  │
│  │ REVIEWER #2: ✅ Prof. Mike Johnson                                    │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ Status: Completed Dec 11, 2025                                 │  │  │
│  │ │ Recommendation: Accept                                          │  │  │
│  │ │ Overall: 4.5/5                                                  │  │  │
│  │ │ [👁️ View Full Review]                                          │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  │                                                                        │  │
│  │ REVIEWER #3: ⏳ Dr. Lisa Chen                                         │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ Status: Pending | Invited Dec 5                                │  │  │
│  │ │ Deadline: Dec 15, 2025 (⚠️ 4 days remaining)                   │  │  │
│  │ │ Token: Valid until Dec 31, 2025                                │  │  │
│  │ │ [✉️ Send Reminder] [🔄 Extend Deadline] [🗑️ Remove]          │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ AGGREGATE STATISTICS:                                                 │  │
│  │ ├─ Reviews Completed: 2/3 (67%)                                      │  │
│  │ ├─ Average Rating: 4.5/5                                             │  │
│  │ ├─ Recommendations: Accept (2), Pending (1)                          │  │
│  │ └─ Consensus: Strong Accept (pending final review)                   │  │
│  │                                                                        │  │
│  │ [📧 Send Reminder to Pending] [👤 Assign More Reviewers]            │  │
│  │ [📊 Export Reviews] [⏭️ Skip to Decision]                           │  │
│  └──────────────────────────────────────────────────────────────────────┘  │
│                                                                               │
│  Admin waits for all reviews OR proceeds with 2/3 consensus                 │
└─────────────────────────────────────────────────────────────────────────────┘
                                     ↓
┌─────────────────────────────────────────────────────────────────────────────┐
│                STEP 6: ALL REVIEWS COMPLETE - MAKE DECISION                 │
│                                                                               │
│  System auto-updates status to "reviewed" when all reviews complete         │
│  Admin clicks "⚖️ Decide" button from abstracts dashboard                  │
│                                                                               │
│  Route: /conference-admin/abstract/{abstract_id}/decision                    │
│  ┌──────────────────────────────────────────────────────────────────────┐  │
│  │ ⚖️ Make Decision - Abstract #14                                      │  │
│  │ "AI in Healthcare Systems" by John Doe                               │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ REVIEW SUMMARY:                                                       │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ Total Reviews: 3                                               │  │  │
│  │ │ Average Rating: 4.5/5 ⭐⭐⭐⭐⭐                               │  │  │
│  │ │                                                                 │  │  │
│  │ │ Recommendations:                                                │  │  │
│  │ │ ✅ Accept: 3 (100%)                                            │  │  │
│  │ │ 🔧 Minor Revision: 0                                           │  │  │
│  │ │ 🔨 Major Revision: 0                                           │  │  │
│  │ │ ❌ Reject: 0                                                   │  │  │
│  │ │                                                                 │  │  │
│  │ │ Consensus: 🎉 STRONG UNANIMOUS ACCEPT                          │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  ├──────────────────────────────────────────────────────────────────────┤  │
│  │ YOUR DECISION:                                                        │  │
│  │ ┌────────────────────────────────────────────────────────────────┐  │  │
│  │ │ Decision: ⦿ Accept                                             │  │  │
│  │ │           ○ Reject                                              │  │  │
│  │ │           ○ Revision Required                                   │  │  │
│  │ │                                                                 │  │  │
│  │ │ Feedback for Author:                                            │  │  │
│  │ │ ┌────────────────────────────────────────────────────────────┐│  │  │
│  │ │ │Congratulations! Your abstract has been accepted for         ││  │  │
│  │ │ │presentation at CIAA 2025. Reviewers praised your           ││  │  │
│  │ │ │methodology and research quality. Please prepare a 20-min   ││  │  │
│  │ │ │presentation. Further details will be sent separately.      ││  │  │
│  │ │ └────────────────────────────────────────────────────────────┘│  │  │
│  │ │                                                                 │  │  │
│  │ │ Internal Notes (not shown to author):                          │  │  │
│  │ │ ┌────────────────────────────────────────────────────────────┐│  │  │
│  │ │ │Unanimous accept. Assign to keynote session.                ││  │  │
│  │ │ └────────────────────────────────────────────────────────────┘│  │  │
│  │ │                                                                 │  │  │
│  │ │ OPTIONS:                                                        │  │  │
│  │ │ ☑ Notify author immediately via email                          │  │  │
│  │ │ ☑ Include aggregated reviewer feedback                         │  │  │
│  │ │ ☑ Add to conference program                                    │  │  │
│  │ │ ☐ Attach detailed review summary PDF                           │  │  │
│  │ │                                                                 │  │  │
│  │ │ [💾 Save Decision] [📧 Save & Notify Author]                  │  │  │
│  │ └────────────────────────────────────────────────────────────────┘  │  │
│  └──────────────────────────────────────────────────────────────────────┘  │
│                                                                               │
│  Admin clicks "Save & Notify Author"                                         │
│                                                                               │
│  SYSTEM ACTIONS:                                                             │
│  ├─ Insert into avt_conference_admin_decisions                              │
│  ├─ Update status in avt_conference_abstract_submissions to "accepted"      │
│  ├─ Create history entry in avt_conference_abstract_status_history          │
│  ├─ Send acceptance email to author with feedback                           │
│  └─ Update dashboard statistics                                              │
└─────────────────────────────────────────────────────────────────────────────┘
                                     ↓
┌─────────────────────────────────────────────────────────────────────────────┐
│                       STEP 7: AUTHOR NOTIFIED                               │
│                                                                               │
│  ┌────────────────────────────────────────────────────────────────────┐    │
│  │ EMAIL TO AUTHOR:                                                    │    │
│  │ ─────────────────────────────────────────────────────────────────  │    │
│  │ Subject: Abstract Acceptance for CIAA 2025                         │    │
│  │                                                                      │    │
│  │ Dear John Doe,                                                      │    │
│  │                                                                      │    │
│  │ Congratulations! We are pleased to inform you that your abstract   │    │
│  │ "AI in Healthcare Systems" has been ACCEPTED for presentation at   │    │
│  │ CIAA 2025.                                                          │    │
│  │                                                                      │    │
│  │ Decision: ✅ ACCEPTED                                               │    │
│  │                                                                      │    │
│  │ Admin Feedback:                                                     │    │
│  │ Congratulations! Your abstract has been accepted for presentation  │    │
│  │ at CIAA 2025. Reviewers praised your methodology and research      │    │
│  │ quality. Please prepare a 20-min presentation.                     │    │
│  │                                                                      │    │
│  │ Reviewer Feedback Summary:                                          │    │
│  │ - Average Rating: 4.5/5                                             │    │
│  │ - "Excellent research methodology..."                               │    │
│  │ - "Strong contribution to the field..."                             │    │
│  │                                                                      │    │
│  │ Next Steps:                                                          │    │
│  │ 1. Prepare your presentation (20 minutes)                           │    │
│  │ 2. Register for the conference                                      │    │
│  │ 3. Submit your full paper by [deadline]                             │    │
│  │                                                                      │    │
│  │ View your submission:                                                │    │
│  │ /participant/conference/{conference_id}                             │    │
│  └────────────────────────────────────────────────────────────────────┘    │
│                                                                               │
│  Author sees updated status on their dashboard:                              │
│  ┌────────────────────────────────────────────────────────────────────┐    │
│  │ Conference Abstract Submission                                      │    │
│  │ ┌────────────────────────────────────────────────────────────────┐│    │
│  │ │ 🎉 Accepted                                                     ││    │
│  │ │ Your abstract "AI in Healthcare Systems" has been accepted!    ││    │
│  │ │ Version 1 | Submitted: Dec 1, 2025                             ││    │
│  │ │                                                                 ││    │
│  │ │ Congratulations! Your abstract has been accepted...            ││    │
│  │ │                                                                 ││    │
│  │ │ [View Feedback] [Download Certificate]                         ││    │
│  │ └────────────────────────────────────────────────────────────────┘│    │
│  └────────────────────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────────────────┘

                              ✅ WORKFLOW COMPLETE

═══════════════════════════════════════════════════════════════════════════════

                          ALTERNATIVE OUTCOMES

───────────────────────────────────────────────────────────────────────────────
SCENARIO A: REJECTION
───────────────────────────────────────────────────────────────────────────────

Admin Decision: ○ Accept  ⦿ Reject  ○ Revision Required

Result:
├─ Status changed to "rejected"
├─ Email sent with feedback and reasons
├─ Author can view decision but cannot resubmit
└─ Abstract archived

Author receives:
"We regret to inform you that your abstract has not been accepted..."

───────────────────────────────────────────────────────────────────────────────
SCENARIO B: REVISION REQUIRED
───────────────────────────────────────────────────────────────────────────────

Admin Decision: ○ Accept  ○ Reject  ⦿ Revision Required

Feedback: "Please address the following points:
1. Expand methodology section
2. Include more references
3. Clarify research objectives
Resubmit by: January 15, 2026"

Result:
├─ Status changed to "revision_required"
├─ Email sent with detailed feedback
├─ "Edit & Resubmit" button appears on author dashboard
└─ Author can modify and resubmit

Author Dashboard Shows:
┌────────────────────────────────────────────────────────────┐
│ 🔄 Revision Required                                       │
│ Your abstract needs revision. Please address the feedback  │
│ and resubmit by January 15, 2026.                         │
│                                                             │
│ Feedback:                                                   │
│ - Expand methodology section                                │
│ - Include more references                                   │
│ - Clarify research objectives                               │
│                                                             │
│ [Edit & Resubmit] [View History]                           │
└────────────────────────────────────────────────────────────┘

When author resubmits:
├─ New version created (version 2)
├─ Status returns to "pending"
├─ Cycle repeats (assign reviewers → review → decision)
└─ Version history preserved

═══════════════════════════════════════════════════════════════════════════════

                           QUICK ACTION REFERENCE

┌────────────────────┬──────────────────────────────────────────────────────┐
│ Status             │ Available Admin Actions                              │
├────────────────────┼──────────────────────────────────────────────────────┤
│ ⏳ pending         │ 👤 Assign Reviewers                                  │
│                    │ 👁️ View Details                                     │
│                    │ 🗑️ Delete (if needed)                               │
├────────────────────┼──────────────────────────────────────────────────────┤
│ 📝 under_review    │ 📊 Track Progress                                    │
│                    │ ➕ Assign More Reviewers                             │
│                    │ ✉️ Send Reminders                                    │
│                    │ 👁️ View Current Reviews                             │
│                    │ ⏭️ Proceed to Decision (if threshold met)           │
├────────────────────┼──────────────────────────────────────────────────────┤
│ ✅ reviewed        │ ⚖️ Make Decision                                     │
│                    │ 📊 View All Reviews                                  │
│                    │ 📊 Export Review Data                                │
│                    │ 👁️ View Aggregate Statistics                        │
├────────────────────┼──────────────────────────────────────────────────────┤
│ 🎉 accepted        │ ✉️ Re-notify Author                                  │
│                    │ 📜 View Decision History                             │
│                    │ 📊 View Reviews                                      │
│                    │ 📄 Generate Certificate                              │
├────────────────────┼──────────────────────────────────────────────────────┤
│ ❌ rejected        │ ✉️ Re-send Notification                              │
│                    │ 📜 View Decision & Reviews                           │
│                    │ 🔄 Reconsider (if needed)                            │
├────────────────────┼──────────────────────────────────────────────────────┤
│ 🔄 revision_req    │ 📝 Track Resubmission                                │
│                    │ ✉️ Remind Author                                     │
│                    │ 🔄 Extend Deadline                                   │
│                    │ 👁️ View Original & Feedback                         │
└────────────────────┴──────────────────────────────────────────────────────┘

═══════════════════════════════════════════════════════════════════════════════
```
