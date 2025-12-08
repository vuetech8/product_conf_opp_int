# Abstract Status Workflow - Testing Guide

## ✅ System Status: READY TO TEST

All components are installed and working:
- ✅ 4 Database tables created
- ✅ AbstractStatusService registered
- ✅ All controllers and forms created
- ✅ Routes configured
- ✅ Email templates added

---

## 🧪 Testing Workflow (Step by Step)

### Step 1: Submit an Abstract (As Participant)

1. **Login as a participant user**
2. **Navigate to conference dashboard**: `/participant/conference/{conference_id}`
   - Replace `{conference_id}` with actual conference node ID
3. **Find "Abstract Submission" form card**
4. **Click "Submit Form"** → Fill out abstract form
5. **Submit the form**

**Expected Result:**
- ✅ Submission saved
- ✅ Record created in `conference_abstract_submissions` table with status = `pending`
- ✅ Record created in `conference_abstract_status_history` table
- ✅ Dashboard shows "Completed" status

**Verify in Database:**
```sql
SELECT * FROM conference_abstract_submissions ORDER BY id DESC LIMIT 1;
SELECT * FROM conference_abstract_status_history ORDER BY id DESC LIMIT 1;
```

---

### Step 2: View Submitted Abstract Status (As Participant)

1. **Go back to conference dashboard**: `/participant/conference/{conference_id}`
2. **Look at Abstract Submission card**

**Expected Result:**
- ✅ Shows "✅ Completed"
- ✅ Shows status badge: "Pending" (yellow)
- ✅ "View Submission" button visible

---

### Step 3: Admin Views All Abstracts

1. **Login as admin/conference_admin**
2. **Navigate to**: `/admin/conference/{conference_id}/abstracts`
   - Replace `{conference_id}` with actual conference node ID

**Expected Result:**
- ✅ Dashboard with filter tabs (All, Pending, Under Review, etc.)
- ✅ Statistics cards showing counts
- ✅ Table listing all abstracts with:
  - ID, Title, Author, Version, Status, Review Progress
  - Action buttons: 👤 Assign, 📋 Versions, ⏱️ Timeline

**Test URL Examples:**
- Conference ID 493: `/admin/conference/493/abstracts`
- With filter: `/admin/conference/493/abstracts?status=pending`

---

### Step 4: Assign Reviewers to Abstract

1. **From admin abstracts dashboard**
2. **Click 👤 button** next to an abstract with "Pending" status
3. **Route**: `/admin/conference/reviews/assign/{submission_id}/{conference_id}`
4. **Select reviewers** from the form
5. **Submit**

**Expected Result:**
- ✅ Reviewers assigned
- ✅ Status automatically changes to `under_review`
- ✅ Email invitations sent to reviewers
- ✅ Dashboard shows "Under Review" badge (blue)

**Verify:**
```sql
SELECT status FROM conference_abstract_submissions WHERE id = {abstract_id};
-- Should show 'under_review'

SELECT * FROM conference_abstract_reviews WHERE submission_id = {submission_id};
-- Should show assigned reviewers
```

---

### Step 5: Reviewers Submit Reviews

1. **Reviewer opens email** and clicks review link
   - OR logs in and goes to `/conference/review/{review_id}`
2. **Fills out review form** with:
   - Ratings (1-5)
   - Recommendation (Accept/Reject/Revision)
   - Comments
3. **Submits review**

**Expected Result:**
- ✅ Review saved with status = `completed`
- ✅ `reviews_completed` count increases in `conference_abstract_submissions`
- ✅ When all reviews complete → status changes to `reviewed`
- ✅ Average rating calculated automatically

**Verify:**
```sql
SELECT reviews_completed, total_reviewers_assigned, status, average_rating 
FROM conference_abstract_submissions 
WHERE id = {abstract_id};
-- When reviews_completed = total_reviewers_assigned, status should be 'reviewed'
```

---

### Step 6: Admin Makes Decision

1. **Go to admin abstracts dashboard**: `/admin/conference/{conference_id}/abstracts`
2. **Filter by "Reviewed"** or click ⚖️ **Decide** button next to reviewed abstract
3. **Route**: `/admin/conference/abstract/{abstract_id}/decision`
4. **Form shows**:
   - Abstract details
   - All reviewer reports with ratings
   - Decision dropdown (Accept/Reject/Minor Revision/Major Revision)
   - Comments to author field
   - Revision instructions field (if revision selected)
5. **Select decision** → Fill comments → **Submit**

**Expected Result:**
- ✅ Decision saved in `conference_admin_decisions` table
- ✅ Abstract status changes based on decision:
  - Accept → `accepted`
  - Reject → `rejected`
  - Minor Revision → `revision_required`
  - Major Revision → `major_revision_required`
- ✅ Email sent to author with decision
- ✅ Status history updated

**Test Decisions:**

**A. Accept Decision:**
```
Decision: Accept
Comments: "Great research! Well presented."
→ Status: accepted (green badge)
→ Email: "Congratulations! Your abstract has been accepted..."
```

**B. Reject Decision:**
```
Decision: Reject
Comments: "Not suitable for this conference."
→ Status: rejected (red badge)
→ Email: "We regret to inform you..."
```

**C. Revision Required:**
```
Decision: Minor Revision
Comments: "Good work but needs improvements."
Revision Instructions: "Please clarify methodology and add more references."
→ Status: revision_required (orange badge)
→ Email: "Your abstract requires revisions..."
```

---

### Step 7: Author Views Decision (For Revision Case)

1. **Participant logs in**
2. **Goes to conference dashboard**: `/participant/conference/{conference_id}`
3. **Looks at Abstract Submission card**

**Expected Result:**
- ✅ Shows status badge: "Revision Required" (orange)
- ✅ Shows admin feedback in alert box
- ✅ Shows revision instructions in warning box
- ✅ **"Edit & Resubmit" button visible** (yellow button)
- ✅ "View Submission" button still available

---

### Step 8: Author Submits Revision

1. **Click "Edit & Resubmit" button**
2. **Route**: `/conference/{conference_id}/abstract` (same as initial submission)
3. **Form loads with existing data pre-filled**
4. **Author makes changes** based on feedback
5. **Submits revised abstract**

**Expected Result:**
- ✅ New webform submission created
- ✅ New version record created in `conference_abstract_submissions`:
  - `version_number` = 2
  - `parent_version_id` = {original abstract id}
  - `status` = `pending`
  - `is_latest_version` = 1
- ✅ Original version marked `is_latest_version` = 0
- ✅ Status history logged
- ✅ Dashboard shows version 2 with "Pending" status

**Verify:**
```sql
SELECT id, version_number, is_latest_version, status, parent_version_id 
FROM conference_abstract_submissions 
WHERE webform_submission_id IN (
  SELECT webform_submission_id FROM conference_abstract_submissions WHERE id = {original_id}
)
ORDER BY version_number;
-- Should show 2 versions: v1 (not latest) and v2 (latest)
```

---

### Step 9: View Version History

1. **Admin or author** can view all versions
2. **Route**: `/conference/abstract/{submission_id}/versions`
3. **Timeline shows**:
   - All versions (v1, v2, v3, etc.)
   - Status changes for each version
   - Decision records
   - Timestamps

**Expected Result:**
- ✅ Complete version history displayed
- ✅ Each version shows:
  - Version number
  - Submission date
  - Status badges
  - Admin decisions
  - Who changed what when

---

### Step 10: Compare Versions (Optional)

1. **From version history page**
2. **Select 2 versions to compare**
3. **Route**: `/conference/abstract/{submission_id}/compare?v1={id1}&v2={id2}`

**Expected Result:**
- ✅ Side-by-side comparison
- ✅ Changes highlighted
- ✅ Differences detected section showing what changed

---

### Step 11: View Status Timeline

1. **Admin or author** views timeline
2. **Route**: `/conference/abstract/{abstract_id}/timeline`

**Expected Result:**
- ✅ Complete audit trail showing:
  - Every status change
  - Who made the change
  - Their role (admin/reviewer/author)
  - Reason for change
  - Timestamps

---

## 🔄 Complete Cycle Test

### Full Workflow Test Scenario:

```
1. Participant submits abstract
   → Status: PENDING ⏳
   
2. Admin assigns 2 reviewers
   → Status: UNDER_REVIEW 🔵
   
3. Reviewer 1 submits review (Accept, 4/5)
   → Status: Still UNDER_REVIEW (1/2 complete)
   
4. Reviewer 2 submits review (Minor Revision, 3/5)
   → Status: REVIEWED ✅ (2/2 complete, avg 3.5/5)
   
5. Admin makes decision: "Minor Revision Required"
   → Status: REVISION_REQUIRED 🟠
   → Email sent to author
   
6. Author sees "Edit & Resubmit" button
   → Opens form → Makes changes → Submits
   → New Version 2 created
   → Status: PENDING ⏳
   
7. Admin assigns same reviewers to v2
   → Status: UNDER_REVIEW 🔵
   
8. Both reviewers approve v2
   → Status: REVIEWED ✅
   
9. Admin accepts v2
   → Status: ACCEPTED 🟢
   → Email sent: "Congratulations!"
   → Process complete
```

---

## 📊 Database Verification Queries

### Check Latest Submission
```sql
SELECT id, version_number, status, abstract_title, 
       reviews_completed, total_reviewers_assigned, average_rating
FROM conference_abstract_submissions 
WHERE is_latest_version = 1 
ORDER BY submitted_at DESC LIMIT 5;
```

### Check All Versions of Abstract
```sql
SELECT id, version_number, status, is_latest_version, submitted_at
FROM conference_abstract_submissions 
WHERE webform_submission_id = {submission_id}
ORDER BY version_number;
```

### Check Status History
```sql
SELECT old_status, new_status, changed_by_role, change_reason, 
       FROM_UNIXTIME(changed_at) as changed_date
FROM conference_abstract_status_history 
WHERE submission_id = {submission_id}
ORDER BY changed_at DESC;
```

### Check Admin Decisions
```sql
SELECT decision, decision_comments, total_reviews, average_rating,
       FROM_UNIXTIME(decided_at) as decision_date
FROM conference_admin_decisions 
WHERE submission_id = {submission_id}
ORDER BY decided_at DESC;
```

### Check Reviews for Abstract
```sql
SELECT r.reviewer_name, r.status, r.recommendation, 
       r.overall_rating, r.submitted_at
FROM conference_abstract_reviews r
JOIN conference_abstract_submissions s ON r.submission_id = s.webform_submission_id
WHERE s.id = {abstract_id};
```

---

## 🎯 Key URLs Reference

| Route | URL Pattern | Purpose |
|-------|-------------|---------|
| Participant Dashboard | `/participant/conference/{nid}` | View forms & status |
| Submit Abstract | `/conference/{nid}/abstract` | Submit/revise abstract |
| Admin Abstracts List | `/admin/conference/{nid}/abstracts` | Manage all abstracts |
| Assign Reviewers | `/admin/conference/reviews/assign/{sid}/{cid}` | Assign reviewers |
| Admin Decision | `/admin/conference/abstract/{aid}/decision` | Make decision |
| Version History | `/conference/abstract/{sid}/versions` | View all versions |
| Compare Versions | `/conference/abstract/{sid}/compare` | Compare 2 versions |
| Status Timeline | `/conference/abstract/{aid}/timeline` | Audit trail |

**Variables:**
- `{nid}` = Conference node ID
- `{sid}` = Webform submission ID
- `{aid}` = Abstract record ID (from conference_abstract_submissions table)
- `{cid}` = Conference ID
- `{rid}` = Review ID

---

## 🐛 Troubleshooting

### Routes Not Working?
```bash
lando drush cr
lando drush cache:rebuild
```

### Service Not Found?
```bash
# Test service
lando drush ev "print(get_class(\Drupal::service('avt_conference.abstract_status')));"
# Should output: Drupal\avt_conference\Service\AbstractStatusService
```

### Tables Not Created?
```bash
# Check tables
lando drush sqlq "SHOW TABLES LIKE 'conference_%';"

# Re-run updates
lando drush updatedb -y
```

### Email Not Sending?
- Check `hook_mail()` in `avt_conference.module` (line ~751)
- Test email template: Decision notification uses key `abstract_decision`

---

## 📋 Quick Validation Checklist

Before declaring success, verify:

- [ ] Can submit abstract → creates record in DB
- [ ] Participant sees status badge on dashboard
- [ ] Admin can view all abstracts at `/admin/conference/{nid}/abstracts`
- [ ] Can assign reviewers → status changes to "under_review"
- [ ] Reviewers can submit reviews
- [ ] When all reviews done → status changes to "reviewed"
- [ ] Admin decision form shows all review data
- [ ] Making decision sends email to author
- [ ] When "revision required" → author sees "Edit & Resubmit" button
- [ ] Submitting revision creates version 2
- [ ] Can view version history and timeline
- [ ] All status changes logged in history table

---

## 🎉 Success Criteria

**The system is working perfectly when:**

1. ✅ Abstracts flow through complete lifecycle: Pending → Under Review → Reviewed → Decision
2. ✅ Authors can revise and resubmit when requested
3. ✅ All versions preserved with complete history
4. ✅ Admin has full visibility and control
5. ✅ Email notifications sent at key points
6. ✅ Status visible to all stakeholders
7. ✅ Audit trail shows complete transaction history

---

## 🚀 Next Steps After Testing

1. **Test with real conference** - Use existing conference node ID
2. **Test revision cycle** - Request revision, submit v2, accept
3. **Test email delivery** - Verify decision emails arrive
4. **UI improvements** - Add CSS/styling if needed
5. **Permissions** - Ensure conference_admin role has access
6. **Documentation** - Train admins on workflow

---

## 💡 Pro Tips

- **Use filter tabs** in admin dashboard to quickly find abstracts by status
- **Status timeline** is great for debugging workflow issues
- **Version comparison** helps verify author made requested changes
- **Review progress** (X/Y) shows at a glance which abstracts need attention
- **Statistics cards** give quick overview of submission status

---

**System is READY!** Start testing with Step 1 above. 🎯
