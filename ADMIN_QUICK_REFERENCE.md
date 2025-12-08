# Admin Quick Reference Card
## Abstract Review & Decision System

### 🎯 PRIMARY DASHBOARD
**URL:** `/conference-admin/conference/{conference_id}/abstracts`

**What You See:**
- Total submissions count
- Filter by status (Pending, Under Review, Reviewed, Accepted, Rejected, Revision)
- Sortable table with review progress
- Quick action buttons per abstract

---

### 🔄 STATUS-BASED ACTIONS

#### ⏳ PENDING (New Submission)
**What to do:** Assign reviewers
1. Click `👤 Assign` button
2. Add 2-3 reviewers (user-based or link-based)
3. Set deadline (recommended: 7-14 days)
4. Click "Assign & Send" → Emails sent automatically
5. Status changes to "under_review"

**Quick Tip:** Mix user-based (Drupal users) with link-based (external experts without accounts)

---

#### 📝 UNDER REVIEW (Reviewers Working)
**What to do:** Monitor progress
1. Click `📊 Track` to see who completed/pending
2. Send reminders to pending reviewers
3. Wait for all reviews OR proceed with majority
4. System auto-updates to "reviewed" when all complete

**Quick Actions:**
- `✉️ Remind` - Send reminder to pending reviewer
- `➕ Add` - Assign additional reviewer
- `🔄 Extend` - Extend deadline

---

#### ✅ REVIEWED (All Reviews In)
**What to do:** Make decision
1. Click `⚖️ Decide` button
2. Review aggregate statistics:
   - Average rating (1-5 scale)
   - Recommendations breakdown (Accept/Revise/Reject)
   - Individual review comments
3. Choose decision: Accept / Reject / Revision Required
4. Write feedback for author
5. Click "Save & Notify" → Email sent to author

**Decision Matrix:**
| Avg Rating | Consensus | Typical Decision |
|------------|-----------|------------------|
| 4.0-5.0 | All/most Accept | ✅ Accept |
| 3.0-3.9 | Mixed | 🔄 Minor Revision |
| 2.0-2.9 | Most Reject | 🔄 Major Revision |
| <2.0 | All Reject | ❌ Reject |

---

#### 🎉 ACCEPTED (Final)
**Done!** Abstract added to conference program.
- Author notified
- Can download acceptance letter
- Track full paper submission

---

#### ❌ REJECTED (Final)
**Done!** Author notified with feedback.
- Cannot resubmit same abstract
- Author can view decision

---

#### 🔄 REVISION REQUIRED (Awaiting Resubmission)
**What to do:** Wait for author to revise and resubmit
- Author has "Edit & Resubmit" button
- When resubmitted → creates Version 2
- Status returns to "pending"
- **Cycle repeats** (assign reviewers again)

**Quick Tip:** Track deadline with reminder emails

---

### 📊 KEY METRICS TO WATCH

**Dashboard Statistics:**
```
┌───────┬────────┬──────────┬──────────┬─────────┐
│ Total │Pending │Reviewing │ Reviewed │ Decided │
└───────┴────────┴──────────┴──────────┴─────────┘
```

**Review Progress:**
- `0/3` = No reviewers assigned yet → Assign reviewers
- `2/3 (67%)` = 2 of 3 completed → Wait or remind pending
- `3/3 (100%)` = All done → Make decision

**Average Ratings:**
- Shows in table: `4.5/5` = High quality
- N/A = No reviews completed yet

---

### 🚀 RECOMMENDED WORKFLOW

**Week 1:**
- [ ] Review new submissions daily
- [ ] Assign reviewers within 2 days of submission
- [ ] Set realistic deadlines (7-14 days)

**Week 2:**
- [ ] Monitor review progress
- [ ] Send reminders 2 days before deadline
- [ ] Add replacement reviewers if someone declines

**Week 3:**
- [ ] Review completed reviews
- [ ] Make decisions based on consensus
- [ ] Send author notifications
- [ ] Update conference program

---

### ⚡ QUICK SHORTCUTS

| Task | Route |
|------|-------|
| Main Dashboard | `/conference-admin/conference/{id}/abstracts` |
| Assign Reviewers | Click `👤 Assign` button |
| Track Progress | Click `📊 Track` button |
| Make Decision | Click `⚖️ Decide` button |
| View History | Click `📋 Versions` button |
| Conference Forms | `/conference-admin/conference/{id}` (View) |

---

### 💡 BEST PRACTICES

**✅ DO:**
- Assign 3 reviewers per abstract (allows majority)
- Give reviewers at least 7 days
- Include personal message in invitation
- Review aggregate stats before deciding
- Provide constructive feedback to authors
- Track revision deadlines

**❌ DON'T:**
- Don't assign less than 2 reviewers (need consensus)
- Don't rush decisions before reviews complete
- Don't assign reviewers with conflicts of interest
- Don't skip author feedback (always provide reasons)
- Don't lose track of revision deadlines

---

### 🔗 INTEGRATION POINTS

**From Conference View:**
1. Go to `/conference-admin/conferences`
2. Click `View` on conference
3. See "Conference Abstract" form card
4. Click `🎯 Manage Abstracts` → Goes to abstracts dashboard

**From Abstract Dashboard:**
- Assign → `/conference-admin/reviews/assign/{sid}/{cid}`
- Track → `/conference-admin/reviews/submission/{sid}`
- Decide → `/conference-admin/abstract/{id}/decision`
- Versions → `/conference/abstract/{sid}/versions`

---

### 📧 EMAIL TEMPLATES

**Reviewer Invitation:**
- Sent when: Admin assigns reviewer
- Contains: Review link, deadline, personal message
- Action: Reviewer clicks link → review form

**Review Reminder:**
- Sent when: Admin clicks "Remind"
- Contains: Deadline reminder, review link
- Action: Reminds pending reviewer

**Decision Notification:**
- Sent when: Admin makes decision
- Contains: Decision, feedback, next steps
- Variants: Acceptance, rejection, revision

---

### 🆘 TROUBLESHOOTING

**Problem:** Reviewer didn't receive email
- **Solution:** Check spam folder, resend invitation, or send reminder

**Problem:** Review progress stuck at 2/3
- **Solution:** Click "Remind" or "Extend deadline" for pending reviewer

**Problem:** Need to replace reviewer
- **Solution:** Remove reviewer, assign new one (from Track view)

**Problem:** Author doesn't see status update
- **Solution:** Check if notification email was sent, clear cache

**Problem:** Can't make decision
- **Solution:** Ensure at least 2 reviews completed, check status is "reviewed"

---

### 📝 NOTES

- **Blind Review:** Reviewer names NOT shown to authors
- **Confidential Comments:** Only admins see these in decision-making
- **Version Control:** Each revision creates new version, history preserved
- **Token Expiry:** Link-based review tokens expire (default: 30 days)
- **Email Logs:** All emails logged in database for audit trail

---

**System:** AVT Conference Module  
**Version:** 1.0  
**Last Updated:** December 7, 2025  
**Support:** Check logs at `/admin/reports/dblog`
