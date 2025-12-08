# Admin Abstract Review & Decision Workflow
## Complete Implementation Guide

> **Last Updated:** December 7, 2025  
> **Purpose:** Unified admin workflow for managing abstract submissions, assigning reviewers, and making decisions

---

## 🎯 Overview

This document describes the complete admin workflow for managing abstracts from submission to final decision, integrating:
- **Abstract Workflow System** (status tracking, versioning, decisions)
- **Review Assignment System** (reviewer management)
- **Decision Making System** (accept/reject/revise)

---

## 📊 Admin Dashboard Entry Points

### **Primary Entry Point**
```
/conference-admin/conference/{conference_id}/abstracts
```
**Purpose:** Main dashboard showing all abstracts for a conference

**Features:**
- Statistics cards (Total, Pending, Under Review, Accepted, Rejected, Revision Required)
- Filter tabs by status
- Sortable table with:
  - Abstract ID & Title
  - Author name
  - Current version
  - Status badge
  - Review progress (completed/assigned)
  - Average reviewer rating
  - Action buttons

---

## 🔄 Complete Admin Workflow

### **Step 1: View Submitted Abstracts**

**Route:** `/conference-admin/conference/{conference_id}/abstracts`

**Dashboard Elements:**

```
┌─────────────────────────────────────────────────────────┐
│  📊 Abstract Management: Conference Name                │
├─────────────────────────────────────────────────────────┤
│  [All] [Pending] [Under Review] [Reviewed] [Accepted]  │
│  [Rejected] [Revision Required]                         │
├─────────────────────────────────────────────────────────┤
│  ┌───────┬───────┬──────────┬──────────┬──────────┐   │
│  │ Total │Pending│Reviewing │ Reviewed │ Decided  │   │
│  │  45   │  12   │    8     │    15    │    10    │   │
│  └───────┴───────┴──────────┴──────────┴──────────┘   │
├─────────────────────────────────────────────────────────┤
│  TABLE WITH SORTABLE COLUMNS:                           │
│  ┌──┬────────────┬───────────┬────────┬──────────────┐│
│  │ID│ Title      │ Author    │ Status │ Actions      ││
│  ├──┼────────────┼───────────┼────────┼──────────────┤│
│  │1 │ AI in...   │ John Doe  │Pending │[Assign][👁️]││
│  │2 │ ML for...  │ Jane S.   │Review  │[Track][👁️] ││
│  │3 │ Deep...    │ Bob J.    │Reviewed│[Decide][👁️]││
│  └──┴────────────┴───────────┴────────┴──────────────┘│
└─────────────────────────────────────────────────────────┘
```

**Action Buttons by Status:**

| Status | Available Actions | Description |
|--------|------------------|-------------|
| **pending** | `👤 Assign` `👁️ View` | Assign reviewers, view details |
| **under_review** | `📊 Track` `➕ Add Reviewer` `👁️ View` | Monitor progress, assign more reviewers |
| **reviewed** | `⚖️ Decide` `📊 See Reviews` `👁️ View` | Make final decision based on reviews |
| **accepted/rejected** | `✉️ Notify` `👁️ View` `📜 History` | Send notification, view history |
| **revision_required** | `✉️ Notify` `📝 Track Revision` `👁️ View` | Monitor resubmission |

---

### **Step 2: Assign Reviewers**

**Route:** `/conference-admin/reviews/assign/{submission_id}/{conference_id}`

**UI Design:**

```
┌───────────────────────────────────────────────────────────┐
│  📋 Assign Reviewers                                      │
│  Abstract: "AI in Healthcare Systems"                     │
├───────────────────────────────────────────────────────────┤
│  ABSTRACT INFORMATION                                     │
│  ├─ Author: John Doe                                      │
│  ├─ Keywords: AI, Healthcare, ML                          │
│  └─ Submitted: Dec 1, 2025                               │
├───────────────────────────────────────────────────────────┤
│  CURRENTLY ASSIGNED REVIEWERS (2)                         │
│  ┌───────────────────────────────────────────────────┐  │
│  │ 1. Dr. Sarah Smith (sarah@univ.edu)               │  │
│  │    Status: ⏳ Pending | Deadline: Dec 15, 2025    │  │
│  │    [✉️ Remind] [🗑️ Remove] [🔄 Extend]           │  │
│  ├───────────────────────────────────────────────────┤  │
│  │ 2. Prof. Mike Johnson (link-based)                │  │
│  │    Status: ✅ Completed | Rating: 4.5/5           │  │
│  │    [👁️ View Review]                               │  │
│  └───────────────────────────────────────────────────┘  │
├───────────────────────────────────────────────────────────┤
│  ADD NEW REVIEWER                                         │
│  ┌─────────────────────────────────────────────────────┐│
│  │ Reviewer Type: ○ User-based ● Link-based          ││
│  ├─────────────────────────────────────────────────────┤│
│  │ Name:     [________________]                        ││
│  │ Email:    [________________]                        ││
│  │ Affiliation: [________________] (optional)          ││
│  │ Deadline: [📅 Dec 20, 2025]                        ││
│  │ Message:  [_____________________]                   ││
│  │           [_____________________]                   ││
│  │                                                      ││
│  │ ☑ Send invitation email                            ││
│  │                                                      ││
│  │ [➕ Add Another Reviewer]  [💾 Assign & Send]      ││
│  └─────────────────────────────────────────────────────┘│
└───────────────────────────────────────────────────────────┘
```

**Workflow:**
1. **Click "Assign" button** from abstracts list
2. **View current assignments** (if any)
3. **Add reviewer(s):**
   - **User-based:** Select from Drupal users with "reviewer" role
   - **Link-based:** Enter email (for external reviewers, no Drupal account needed)
4. **Set deadline** (optional, defaults to conference review deadline)
5. **Add personal message** (optional, included in invitation email)
6. **Submit:** Emails sent automatically with review links

**Key Features:**
- Dynamic form with AJAX validation
- Duplicate prevention (checks email)
- Bulk assignment (add multiple reviewers at once)
- Token generation for link-based reviews
- Email preview before sending

---

### **Step 3: Track Review Progress**

**Route:** `/conference-admin/reviews/submission/{submission_id}`

**UI Design:**

```
┌──────────────────────────────────────────────────────────┐
│  📊 Review Progress: "AI in Healthcare Systems"          │
├──────────────────────────────────────────────────────────┤
│  PROGRESS BAR                                            │
│  ╔════════════════════════════════════════════╗         │
│  ║████████████████████░░░░░░░░░░░░░░░░░░░░░║ 60%    │
│  ╚════════════════════════════════════════════╝         │
│  3 of 5 reviews completed                               │
├──────────────────────────────────────────────────────────┤
│  INDIVIDUAL REVIEWS                                      │
│  ┌────────────────────────────────────────────────────┐ │
│  │ ✅ Dr. Sarah Smith                                 │ │
│  │    Recommendation: Accept                          │ │
│  │    Ratings: Quality 5★ | Originality 4★ |         │ │
│  │             Relevance 5★ | Clarity 4★             │ │
│  │    Overall: 4.5/5                                  │ │
│  │    Comments: "Excellent research methodology..."   │ │
│  │    Confidential: "Strong accept recommendation"    │ │
│  │    Completed: Dec 10, 2025                         │ │
│  │    [👁️ View Full Review]                          │ │
│  ├────────────────────────────────────────────────────┤ │
│  │ ⏳ Prof. Mike Johnson (Pending)                    │ │
│  │    Status: Invited | Deadline: Dec 15, 2025       │ │
│  │    Token: Valid until Dec 31, 2025                │ │
│  │    [✉️ Send Reminder] [🔄 Extend Deadline]        │ │
│  ├────────────────────────────────────────────────────┤ │
│  │ ❌ Dr. Jane Wilson (Declined)                      │ │
│  │    Reason: "Conflict of interest"                  │ │
│  │    Declined: Dec 8, 2025                           │ │
│  │    [👤 Assign Replacement]                         │ │
│  └────────────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────────────┤
│  AGGREGATE ANALYSIS                                      │
│  Average Rating: 4.5/5                                   │
│  Recommendations: 2 Accept | 0 Minor Revision |          │
│                   0 Major Revision | 1 Reject            │
│                                                           │
│  [📧 Send Bulk Reminder] [👤 Assign More Reviewers]      │
│  [⚖️ Make Decision] [📊 Export Reviews]                │
└──────────────────────────────────────────────────────────┘
```

**Access From:**
- Click `📊 Track` button in abstracts table
- Or: `/admin/conference/reviews/submission/{submission_id}`

---

### **Step 4: Make Final Decision**

**Route:** `/conference-admin/abstract/{abstract_id}/decision`

**UI Design:**

```
┌──────────────────────────────────────────────────────────┐
│  ⚖️ Make Decision                                        │
│  Abstract #14: "AI in Healthcare Systems"                │
├──────────────────────────────────────────────────────────┤
│  REVIEW SUMMARY                                          │
│  ├─ Total Reviews: 5                                     │
│  ├─ Average Rating: 4.3/5                                │
│  ├─ Recommendations:                                     │
│  │   ✅ Accept: 3                                        │
│  │   🔧 Minor Revision: 1                                │
│  │   🔨 Major Revision: 0                                │
│  │   ❌ Reject: 1                                        │
│  └─ Consensus: Strong Accept                             │
├──────────────────────────────────────────────────────────┤
│  DECISION FORM                                           │
│  ┌────────────────────────────────────────────────────┐ │
│  │ Decision: ● Accepted                               │ │
│  │           ○ Rejected                               │ │
│  │           ○ Revision Required                      │ │
│  ├────────────────────────────────────────────────────┤ │
│  │ Feedback for Author:                               │ │
│  │ [____________________________________________]      │ │
│  │ [____________________________________________]      │ │
│  │ [____________________________________________]      │ │
│  │                                                     │ │
│  │ Internal Notes (not shown to author):              │ │
│  │ [____________________________________________]      │ │
│  │ [____________________________________________]      │ │
│  │                                                     │ │
│  │ ☑ Notify author immediately                        │ │
│  │ ☑ Include reviewer comments                        │ │
│  │ ☐ Attach review summary PDF                        │ │
│  │                                                     │ │
│  │ [💾 Save Decision] [📧 Save & Notify]             │ │
│  └────────────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────────────┘
```

**Decision Options:**

1. **✅ Accepted**
   - Status changes to `accepted`
   - Author notification email sent
   - Abstract added to conference program

2. **❌ Rejected**
   - Status changes to `rejected`
   - Author notification with feedback
   - Can include reviewer comments (optional)

3. **🔄 Revision Required**
   - Status changes to `revision_required`
   - Author receives detailed feedback
   - "Edit & Resubmit" button enabled on participant dashboard
   - New version tracked separately

**What Happens:**
- Decision recorded in `avt_conference_admin_decisions` table
- Status updated in `avt_conference_abstract_submissions`
- History entry created in `avt_conference_abstract_status_history`
- Email sent to author (if selected)
- Dashboard updated with new status

---

## 🔍 Reviewer Experience (Parallel Process)

While admin manages assignments, reviewers receive and complete reviews:

### **Reviewer Workflow:**

1. **Receive Invitation Email**
   ```
   Subject: Review Invitation for CIAA 2025
   
   Dear Dr. Smith,
   
   You have been invited to review an abstract for CIAA 2025.
   
   Abstract: "AI in Healthcare Systems"
   Keywords: AI, Healthcare, ML
   Deadline: December 15, 2025
   
   [Review Now →] or visit: /conference/review/{review_id}
   
   Personal message from admin:
   "Your expertise in AI would be valuable for this review."
   ```

2. **Access Review Form**
   - **User-based:** Log in, click link → `/conference/review/{review_id}`
   - **Link-based:** Click email link → `/conference/review/token/{token}`

3. **Submit Review** (4 criteria rated 1-5)
   - Quality of Research
   - Originality & Innovation
   - Relevance to Conference
   - Clarity & Presentation
   - Overall Recommendation (Accept/Minor Revision/Major Revision/Reject)
   - Public Comments (shared with author)
   - Confidential Comments (admin only)

4. **Confirmation**
   - Email confirmation sent
   - Review appears in admin dashboard
   - Status shows as "completed"

---

## 📋 Complete Status Flow

```
[pending] → (admin assigns reviewers)
    ↓
[under_review] → (reviewers submit reviews)
    ↓
[reviewed] → (admin makes decision)
    ↓
    ├─→ [accepted] → Conference program
    ├─→ [rejected] → Notification sent
    └─→ [revision_required] → Author edits & resubmits
           ↓
       [pending] (new version, cycle repeats)
```

---

## 🎨 UI Best Practices

### **Dashboard Design Principles:**

1. **Status-Based Visibility**
   - Only show relevant actions for current status
   - Disable completed actions
   - Highlight required actions

2. **Progress Indicators**
   - Visual progress bars for review completion
   - Color coding (red=overdue, yellow=pending, green=complete)
   - Percentage completion

3. **Quick Actions**
   - One-click operations (remind, extend, view)
   - Bulk operations (bulk remind, bulk assign)
   - Contextual actions based on state

4. **Information Hierarchy**
   - Critical info at top (deadline, status)
   - Summary statistics in cards
   - Detailed tables below
   - Expandable sections for reviews

### **Color Scheme:**

| Status | Color | Icon |
|--------|-------|------|
| Pending | Blue | ⏳ |
| Under Review | Yellow/Warning | 📝 |
| Reviewed | Primary | ✅ |
| Accepted | Success/Green | 🎉 |
| Rejected | Danger/Red | ❌ |
| Revision Required | Warning/Orange | 🔄 |

---

## 🚀 Step-by-Step Admin Process

### **Day 1: Abstract Received**
```
1. Author submits abstract via /conference/{id}/abstract
2. System creates entry in avt_conference_abstract_submissions
3. Status = "pending"
4. Admin sees it in dashboard: /admin/conference/{id}/abstracts
```

### **Day 2: Assign Reviewers**
```
5. Admin clicks "Assign" button
6. Adds 3 reviewers (mix of user-based and link-based)
7. Sets deadline (Dec 15)
8. Clicks "Assign & Send"
9. Status changes to "under_review"
10. Reviewers receive invitation emails
```

### **Day 3-10: Review Period**
```
11. Admin monitors progress at /admin/conference/reviews/submission/{id}
12. Sees progress bar: 2/3 completed
13. Sends reminder to pending reviewer
14. One reviewer declines → assigns replacement
```

### **Day 11: All Reviews In**
```
15. Status auto-changes to "reviewed"
16. Admin clicks "Decide" from dashboard
17. Reviews aggregate statistics:
    - Average: 4.5/5
    - 3 Accept, 0 Reject
18. Admin makes decision: "Accepted"
19. Writes feedback for author
20. Clicks "Save & Notify"
```

### **Day 12: Author Notified**
```
21. Author receives acceptance email
22. Abstract added to conference program
23. Status = "accepted"
24. Workflow complete ✅
```

---

## 📊 Integration Points

### **With Abstract Workflow:**
- Uses `AbstractStatusService` for status management
- Tracks versions in `avt_conference_abstract_submissions`
- Records history in `avt_conference_abstract_status_history`

### **With Review System:**
- Uses `AbstractReviewService` for reviewer operations
- Stores reviews in `conference_abstract_reviews`
- Links via `webform_submission_id`

### **With Decision System:**
- Uses `recordAdminDecision()` from AbstractStatusService
- Stores in `avt_conference_admin_decisions`
- Triggers status changes and notifications

---

## 🔗 Route Reference

| Purpose | Route | Path |
|---------|-------|------|
| Abstract Dashboard | `avt_conference.admin_abstracts` | `/conference-admin/conference/{id}/abstracts` |
| Assign Reviewers | `avt_conference.assign_reviewer` | `/conference-admin/reviews/assign/{sid}/{cid}` |
| Track Reviews | `avt_conference.view_reviews` | `/conference-admin/reviews/submission/{sid}` |
| Make Decision | `avt_conference.admin_decision` | `/conference-admin/abstract/{id}/decision` |
| View Versions | `avt_conference.abstract_versions` | `/conference/abstract/{sid}/versions` |
| Reviewer Form | `avt_conference.review_form` | `/conference/review/{review_id}` |
| Reviewer Form (Token) | `avt_conference.review_form_token` | `/conference/review/token/{token}` |

---

## ✅ Quick Reference Checklist

### **For Each Abstract:**

- [ ] **1. Initial Review** - Check abstract meets criteria
- [ ] **2. Assign Reviewers** - Minimum 2-3 reviewers recommended
- [ ] **3. Set Deadline** - Allow 7-14 days for reviews
- [ ] **4. Monitor Progress** - Check dashboard daily
- [ ] **5. Send Reminders** - 2 days before deadline if pending
- [ ] **6. Review Results** - Check all completed reviews
- [ ] **7. Make Decision** - Based on reviewer recommendations
- [ ] **8. Provide Feedback** - Write constructive comments
- [ ] **9. Notify Author** - Send decision email
- [ ] **10. Track Revisions** - If revision required, monitor resubmission

---

## 🎯 Success Metrics

**Track these KPIs:**
- Average time from submission to decision
- Reviewer response rate
- Average review completion time
- Quality of reviewer feedback
- Author revision success rate
- Overall acceptance rate

---

## 📝 Notes

- **Best Practice:** Assign 3 reviewers per abstract (allows majority consensus)
- **Deadline:** Give reviewers at least 7 days
- **Reminders:** Auto-send 2 days before deadline (can be manual)
- **Blind Review:** Reviewer names NOT shown to authors
- **Confidential Comments:** Only visible to admins in decision-making
- **Version Control:** Each revision creates new version, preserving history

---

**System Status:** ✅ Production Ready  
**Last Updated:** December 7, 2025  
**Next Review:** After first conference cycle
