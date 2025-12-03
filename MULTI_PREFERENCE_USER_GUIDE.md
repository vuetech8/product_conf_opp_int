# Multi-Preference System - Complete User Guide

**For:** IIST Summer Internship Program  
**Version:** 1.0  
**Date:** December 3, 2025  
**Status:** Production Ready - Testing Phase

---

## 📋 System Overview

The Multi-Preference System revolutionizes IIST's summer internship process by allowing students to select **up to 3 topic preferences** in priority order. Faculty review each preference independently, and Dean SA sends offers **progressively** (1st → 2nd → 3rd) based on student responses.

### Key Benefits
- ✅ Students have backup options automatically
- ✅ Faculty see complete context for multi-topic reviews
- ✅ Dean SA has automated workflow with state management
- ✅ Reduces manual coordination and email chains
- ✅ Clear audit trail for all decisions

### System Architecture
```
Student Application (3 preferences)
         ↓
Faculty Reviews (independent per preference)
         ↓
Dean SA Dashboard (progressive offer management)
         ↓
Offer Sending (state-based, sequential)
         ↓
Student Response (accept/reject)
         ↓
Automatic Next Preference (on rejection)
```

---

## 👨‍🏫 FACULTY GUIDE

### Accessing Reviews

1. **Navigate to Faculty Dashboard:**
   - URL: `/faculty/dashboard`
   - Or: Main menu → Faculty → My Dashboard

2. **Find Student Application:**
   - Look for "Pending Reviews" section
   - Click student name or "Review" button

### Multi-Preference Review Form

**When You See It:**
- Student selected 2 or 3 topics that YOU supervise
- System automatically detects this scenario
- Shows specialized multi-preference interface

**Visual Design:**
```
╔══════════════════════════════════════════╗
║  🟢 1st Preference: Machine Learning     ║
║  Student Rationale: [text]               ║
║  Status: [dropdown]  Priority: [1-10]    ║
║  Your Comments: [textarea]               ║
╚══════════════════════════════════════════╝

╔══════════════════════════════════════════╗
║  🔵 2nd Preference: Deep Learning        ║
║  Student Rationale: [text]               ║
║  Status: [dropdown]  Priority: [1-10]    ║
║  Your Comments: [textarea]               ║
╚══════════════════════════════════════════╝

╔══════════════════════════════════════════╗
║  🟠 3rd Preference: Neural Networks      ║
║  Student Rationale: [text]               ║
║  Status: [dropdown]  Priority: [1-10]    ║
║  Your Comments: [textarea]               ║
╚══════════════════════════════════════════╝

[Save All Reviews]
```

### Review Process (Step-by-Step)

**For Each Preference Box:**

1. **Read Student's Rationale**
   - Why they chose this topic
   - Their background relevant to this topic
   - Their goals for this specific area

2. **Select Review Status:**
   - **✅ Approved** - Student is suitable, ready for offer
   - **❌ Rejected** - Not suitable for this topic
   - **⏳ Pending** - Need more time/info
   - **📝 Needs Revision** - Student should improve application

3. **Set Selection Priority (if Approved):**
   - **Priority 1-3:** Top candidates, definitely want them
   - **Priority 4-6:** Good candidates, happy to accept
   - **Priority 7-10:** Acceptable, would consider

4. **Add Comments:**
   - Feedback specific to THIS topic
   - Strengths for this area
   - Concerns (if any)
   - Suggestions for improvement

5. **Click "Save All Reviews":**
   - All 3 preferences saved together
   - Can return later to edit if needed

### Priority System Explained

**Why Priorities Matter:**
- Dean SA may receive multiple approvals for same student
- Helps identify your top choices when comparing students
- Used when capacity constraints exist

**Priority Scale:**
| Range | Meaning | Example Use Case |
|-------|---------|------------------|
| 1-2 | Exceptional, must have | Perfect background, publications, strong motivation |
| 3-4 | Excellent fit | Very good match, eager candidate |
| 5-6 | Good candidate | Suitable, would work well |
| 7-8 | Acceptable | Meets requirements, backup choice |
| 9-10 | Marginal, only if needed | Limited fit, consider only if no other options |

### Standard Review Form

**When You See It:**
- Student selected only 1 of your topics
- OR student's other preferences are supervised by different faculty
- OR system could not detect multi-preference scenario

**Action:**
- Review normally with existing interface
- Same process as before multi-preference system

### Testing Checklist for Faculty

**Before Testing:**
- [ ] Confirm you can access Faculty Dashboard
- [ ] Have at least 1 test submission with multiple YOUR topics
- [ ] Have at least 1 test submission with single topic

**During Testing:**

**Test 1: Multi-Preference Form Display**
- [ ] Form shows all YOUR topics student selected
- [ ] Each preference has distinct color (green/blue/orange)
- [ ] Student rationale displays correctly for each
- [ ] All fields are editable

**Test 2: Review Submission**
- [ ] Select different statuses for each preference
- [ ] Enter different priorities (e.g., 2, 5, 8)
- [ ] Add unique comments for each
- [ ] Click "Save All Reviews"
- [ ] Verify success message appears

**Test 3: Review Editing**
- [ ] Return to same application
- [ ] Verify previous choices are loaded
- [ ] Change one status
- [ ] Save again
- [ ] Verify update successful

**Test 4: Validation**
- [ ] Try saving with empty status - should fail
- [ ] Try saving approved without priority - should fail
- [ ] Try priority outside 1-10 range - should fail
- [ ] Verify error messages are clear

**Test 5: Standard Form**
- [ ] Open application with single topic
- [ ] Verify standard form appears (not multi-preference)
- [ ] Complete review normally
- [ ] Verify save works

**Expected Outcomes:**
- ✅ Multi-preference form only for multiple YOUR topics
- ✅ All fields save correctly and persist
- ✅ Validation prevents invalid submissions
- ✅ Success/error messages display clearly
- ✅ Can edit reviews multiple times

---

## 👨‍💼 DEAN SA GUIDE

### Accessing Multi-Preference Dashboard

1. **Navigate to Dean Dashboard:**
   - URL: `/dean/dashboard`
   - Or: Main menu → Administration → Dean Dashboard

2. **View Application:**
   - Click on student submission
   - Look for "Multi-Preference Faculty Reviews" section
   - Check "Progressive Offer Manager"

### Understanding the Multi-Preference Display

**Faculty Reviews Section:**
```
╔════════════════════════════════════════════════╗
║ Multi-Preference Faculty Reviews               ║
╠════════════════════════════════════════════════╣
║ 🟢 1st Preference: Machine Learning            ║
║    Faculty: Dr. Smith                          ║
║    Status: ✅ Approved (Priority: 2)           ║
║    Comments: "Excellent background in ML..."   ║
╠════════════════════════════════════════════════╣
║ 🔵 2nd Preference: Deep Learning               ║
║    Faculty: Dr. Smith                          ║
║    Status: ✅ Approved (Priority: 5)           ║
║    Comments: "Good fit for DL project..."      ║
╠════════════════════════════════════════════════╣
║ 🟠 3rd Preference: Neural Networks             ║
║    Faculty: Dr. Jones                          ║
║    Status: ✅ Approved (Priority: 4)           ║
║    Comments: "Suitable for NN work..."         ║
╚════════════════════════════════════════════════╝
```

### Progressive Offer Manager

**State Machine Visualization:**

**State 1: Initial (No Offers Sent)**
```
┌─────────────────────────────────────┐
│ 1st Preference                      │
│ Status: Ready to Send               │
│ [Send Offer for 1st Preference]    │ ← Only active button
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 2nd Preference                      │
│ Status: 🔒 Locked                   │
│ Must send 1st preference first      │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 3rd Preference                      │
│ Status: 🔒 Locked                   │
│ Must send 1st preference first      │
└─────────────────────────────────────┘
```

**State 2: After Sending 1st Preference**
```
┌─────────────────────────────────────┐
│ 1st Preference                      │
│ Status: ⏳ Pending Student Response │
│ Offer sent: Dec 3, 2025 10:00 AM   │
│ [View Offer Letter]                 │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 2nd Preference                      │
│ Status: 🔒 Locked                   │
│ Waiting for 1st response            │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 3rd Preference                      │
│ Status: 🔒 Locked                   │
│ Waiting for 1st response            │
└─────────────────────────────────────┘
```

**State 3: Student Rejects 1st → 2nd Unlocked**
```
┌─────────────────────────────────────┐
│ 1st Preference                      │
│ Status: ❌ Rejected by Student      │
│ Rejected: Dec 5, 2025 2:30 PM      │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 2nd Preference                      │
│ Status: Ready to Send               │
│ [Send Offer for 2nd Preference]    │ ← Now active
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 3rd Preference                      │
│ Status: 🔒 Locked                   │
│ Must send 2nd preference first      │
└─────────────────────────────────────┘
```

**State 4: Student Accepts 2nd → Process Complete**
```
┌─────────────────────────────────────┐
│ 1st Preference                      │
│ Status: ❌ Rejected by Student      │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 2nd Preference                      │
│ Status: ✅ ACCEPTED ← DONE!         │
│ Accepted: Dec 6, 2025 9:15 AM      │
│ [View Final Offer Letter]           │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ 3rd Preference                      │
│ Status: Not needed (2nd accepted)   │
└─────────────────────────────────────┘
```

### Sending Offers (Detailed Workflow)

**Step 1: Verify Faculty Approvals**
```sql
-- Check review status
SELECT preference_number, review_status, selection_priority
FROM avt_internship_faculty_reviews
WHERE submission_id = [SUBMISSION_ID]
ORDER BY preference_number;
```

Expected: At least 1st preference must be "Approved"

**Step 2: Click "Send Offer" Button**
- Button only appears for current unlocked preference
- System validates state before sending
- Generates offer letter automatically

**Step 3: Verify Email Sent**
- Check "Activity Log" for email confirmation
- Note timestamp for tracking
- Offer status changes to "Pending Response"

**Step 4: Monitor Student Response**
- Wait for student to accept/reject
- System automatically unlocks next preference on rejection
- Process completes on acceptance

### System Rules & Constraints

**❌ System Prevents These Actions:**

| Action Attempt | System Response |
|----------------|-----------------|
| Send 2nd before 1st | Button disabled, shows "🔒 Locked" |
| Send 3rd before 2nd | Button disabled, shows "🔒 Locked" |
| Send while pending response | Button disabled, shows "⏳ Pending" |
| Send rejected preference again | No button shown, marked "❌ Rejected" |
| Send after acceptance | Process complete, no more buttons |

**✅ System Allows These Actions:**

- View all faculty reviews anytime (read-only after offer sent)
- Download offer letters (all sent offers)
- Check offer tracking status
- View complete timeline/audit trail
- Re-send email if needed (via Activity Log)

### Troubleshooting Common Issues

**Issue 1: "Send Offer" Button Not Appearing**

**Check:**
```sql
-- Verify faculty approval
SELECT review_status FROM avt_internship_faculty_reviews
WHERE submission_id = ? AND preference_number = 1;
```

**Possible Causes:**
- Faculty hasn't reviewed yet (status = NULL or 'pending')
- Faculty rejected the preference (status = 'rejected')
- Previous preference still pending response

**Solution:**
- Wait for faculty review if not complete
- Contact faculty if review is "rejected" (cannot override)
- Wait for student response if previous offer pending

**Issue 2: "Offer Already Sent for Different Preference"**

**Check:**
```sql
SELECT offered_preference, status
FROM avt_internship_offer_tracking
WHERE submission_id = ?
ORDER BY sent_at DESC LIMIT 1;
```

**Cause:** Another preference offer is active or accepted

**Solution:**
- If status = 'pending': Wait for student response
- If status = 'accepted': Process complete, no action needed
- If status = 'rejected': Should auto-unlock, clear cache

**Issue 3: "Student Says They Didn't Receive Email"**

**Check:**
```sql
SELECT * FROM avt_internship_activity_log
WHERE submission_id = ? AND action_type = 'offer_sent'
ORDER BY created_at DESC;
```

**Verify:**
- Email address in student profile
- Check spam folder
- Verify mail system logs

**Solution:**
- Re-send offer email from Activity Log
- Update student email if incorrect
- Contact system admin if mail system issue

### Testing Checklist for Dean SA

**Pre-Testing Setup:**
- [ ] Have test submission with 3 preferences approved
- [ ] Have test student email accessible
- [ ] Clear any previous offers for test data

**Test 1: Initial Offer Sending**
- [ ] Navigate to submission with multi-preference
- [ ] Verify "Multi-Preference Faculty Reviews" section displays
- [ ] Confirm 1st preference has "Send Offer" button
- [ ] Confirm 2nd and 3rd show "🔒 Locked"
- [ ] Click "Send Offer for 1st Preference"
- [ ] Verify success message
- [ ] Verify button changes to "⏳ Pending Response"
- [ ] Check Activity Log for email sent

**Test 2: State Locking**
- [ ] After sending 1st offer, refresh page
- [ ] Verify 1st shows "Pending Response"
- [ ] Verify 2nd and 3rd still locked
- [ ] Try accessing send_offer_preference route directly for 2nd
- [ ] Verify system blocks with error message

**Test 3: Rejection and Auto-Unlock**
- [ ] As test student, reject 1st offer via email link
- [ ] Return to Dean dashboard
- [ ] Verify 1st now shows "❌ Rejected"
- [ ] Verify 2nd now shows "Send Offer" button
- [ ] Verify 3rd still locked
- [ ] Send 2nd offer successfully

**Test 4: Acceptance and Completion**
- [ ] As test student, accept 2nd offer
- [ ] Return to Dean dashboard
- [ ] Verify 2nd shows "✅ Accepted"
- [ ] Verify 3rd shows "Not needed" or is hidden
- [ ] Verify no more send buttons appear
- [ ] Check submission status is "offer_accepted"

**Test 5: Edge Case - All Rejected**
- [ ] Create new test with 3 preferences
- [ ] Send and reject 1st offer
- [ ] Send and reject 2nd offer
- [ ] Send and reject 3rd offer
- [ ] Verify system marks all as rejected
- [ ] Verify submission status updates appropriately
- [ ] No more offers can be sent

**Expected Outcomes:**
- ✅ Only current unlocked preference can be offered
- ✅ State machine enforces sequential order
- ✅ Automatic unlock on rejection works
- ✅ Acceptance completes process
- ✅ System prevents out-of-order offers
- ✅ All state transitions logged in Activity Log

---

## 🎓 STUDENT GUIDE

### Application Strategy

**Choosing Your 3 Preferences:**

**Best Practice - Priority Order:**
1. **1st Preference:** Your absolute top choice
   - Topic you're most passionate about
   - Best alignment with career goals
   - Faculty you most want to work with

2. **2nd Preference:** Strong backup option
   - Still very interested
   - Different enough from 1st to show breadth
   - Good alternative if 1st doesn't work out

3. **3rd Preference:** Safety option
   - Topic you'd still be happy to do
   - Increases chances of getting an offer
   - Broader area or different faculty

**Common Mistakes to Avoid:**
- ❌ Listing 3 very similar topics (reduces your options)
- ❌ Picking 3rd preference you'd actually reject
- ❌ Not researching faculty's current projects
- ❌ Choosing based on perceived "easiness"

### After Submitting Application

**Timeline:**

1. **Week 1-2: Faculty Review**
   - Faculty reviews your preferences
   - No action needed from you
   - May receive email if revision needed

2. **Week 2-3: Dean SA Processing**
   - Reviews faculty approvals
   - Prepares offer letters
   - Sends 1st preference offer

3. **Week 3-4: Your Response**
   - Check email daily
   - Respond within 7 days
   - Accept or reject thoughtfully

### Receiving Offer Emails

**Email Subject:**
```
IIST Summer Internship Offer - [1st/2nd/3rd] Preference
```

**Email Contents:**
```
Dear [Your Name],

Congratulations! You have received an offer for your 
[1st/2nd/3rd] preference:

Topic: Machine Learning Applications
Faculty: Dr. John Smith
Duration: 8 weeks (May 15 - July 10, 2025)
Stipend: ₹25,000

This offer is for your [1st/2nd/3rd] preference.

Please respond by: December 10, 2025 (7 days)

[Accept Offer] [Reject Offer]

If you reject this offer, your [next] preference will
be processed automatically.
```

**What Each Button Does:**

**"Accept Offer" →**
- Confirms your internship placement
- Sends confirmation email
- Removes you from other pending processes
- **Process complete!** ✅

**"Reject Offer" →**
- Declines this preference
- Automatically triggers next preference offer
- No penalty for rejecting
- Cannot undo rejection

### Decision Making Guide

**When You Receive 1st Preference Offer:**

✅ **Accept If:**
- This is truly your top choice
- You're excited about the topic
- Faculty match is good
- Timing works for you

⚠️ **Consider Rejecting If:**
- You've had second thoughts
- Better opportunity arose elsewhere
- Personal circumstances changed
- 2nd preference now seems better

**When You Receive 2nd Preference Offer:**

✅ **Accept If:**
- Good opportunity despite not being 1st choice
- Better than no internship
- Still interested in topic
- 3rd preference less appealing

⚠️ **Consider Rejecting If:**
- Really hoping for 3rd preference
- Not genuinely interested anymore
- Other external options available
- Would decline internship anyway

**When You Receive 3rd Preference Offer:**

✅ **Probably Accept:**
- This is your last IIST option
- You listed it for a reason
- Better than no internship
- Experience still valuable

⚠️ **Only Reject If:**
- Circumstances truly changed
- Have confirmed external opportunity
- Genuinely cannot commit
- Would not do internship well if forced

### Understanding Offer Timing

**How the System Works:**

```
You submit application with 3 preferences
              ↓
Faculty reviews (1-2 weeks)
              ↓
Dean SA sends 1st preference offer
              ↓
         ┌─────┴─────┐
         ↓           ↓
   You Accept    You Reject
     ↓               ↓
   DONE!       2nd preference offer sent
                     ↓
              ┌──────┴──────┐
              ↓             ↓
         You Accept     You Reject
            ↓               ↓
          DONE!       3rd preference offer sent
                            ↓
                      ┌─────┴─────┐
                      ↓           ↓
                  You Accept  You Reject
                     ↓           ↓
                   DONE!    No more offers
```

**Important Rules:**

1. **Only 1 offer at a time**
   - Won't receive 2nd until you reject 1st
   - Won't receive 3rd until you reject 2nd

2. **Cannot skip or reorder**
   - Must respond to offers in sequence
   - Cannot accept 3rd if 1st is pending

3. **Response required**
   - Must click Accept or Reject
   - Offers expire after 7 days
   - Expired = automatic rejection → next offer

4. **Accept is final**
   - Cannot undo acceptance
   - Commits you to internship
   - No more offers sent

### Testing Checklist for Students

**Test Scenario 1: Application Submission**
- [ ] Submit application with 3 preferences
- [ ] Verify confirmation email received
- [ ] Check application status shows "Under Review"
- [ ] Note submission ID for tracking

**Test Scenario 2: Receiving 1st Offer**
- [ ] Receive email with "1st Preference" in subject
- [ ] Verify topic details are correct
- [ ] Verify faculty name is correct
- [ ] Verify expiry date shows (7 days from sent)
- [ ] Both Accept/Reject buttons work

**Test Scenario 3: Rejecting and Next Offer**
- [ ] Click "Reject Offer" button
- [ ] Verify rejection confirmation shown
- [ ] Wait for 2nd preference email (should be automatic/quick)
- [ ] Verify email says "2nd Preference"
- [ ] Verify different topic (if applicable)

**Test Scenario 4: Accepting Offer**
- [ ] Click "Accept Offer" button
- [ ] Verify acceptance confirmation page
- [ ] Receive confirmation email
- [ ] Check application status = "Offer Accepted"
- [ ] Verify no more offers sent after acceptance

**Test Scenario 5: Offer Expiry**
- [ ] Let offer sit for 7+ days (use test data)
- [ ] Verify system marks as expired
- [ ] Verify next preference offer sent automatically
- [ ] Check Activity Log shows expiry event

**Expected Outcomes:**
- ✅ Receive offers sequentially (1st → 2nd → 3rd)
- ✅ Accept button finalizes placement
- ✅ Reject button triggers next offer
- ✅ Only one offer active at any time
- ✅ Clear communication about which preference
- ✅ Expiry handling works automatically

---

## 🔍 REAL-WORLD SCENARIOS WITH TESTING STEPS

### Scenario 1: All 3 Preferences from Same Faculty

**Setup:**
```
Student: Alice Kumar
1st: Machine Learning (Dr. Smith)
2nd: Deep Learning (Dr. Smith)  
3rd: Neural Networks (Dr. Smith)
```

**What Happens:**

**Faculty Side (Dr. Smith):**
- Receives ONE notification for Alice's application
- Opens review form → sees multi-preference interface
- Three colored boxes (green/blue/orange) for ML/DL/NN
- Reviews all 3 topics in single form
- Might approve all 3, or be selective
- Example: Approves ML (priority 2), DL (priority 5), Rejects NN

**Dean SA Side:**
- Views Alice's application
- Sees all 3 reviews from Dr. Smith
- Offers sent progressively based on approvals:
  1. Sends ML offer (1st preference, approved)
  2. If Alice rejects ML → Sends DL offer (2nd preference, approved)
  3. NN not offered (rejected by faculty)

**Testing Steps:**
1. Create test submission with 3 topics from same faculty
2. Login as that faculty
3. Verify multi-preference form appears
4. Complete all 3 reviews with different statuses
5. Save and verify data persists
6. Login as Dean SA
7. Verify all 3 reviews visible
8. Send 1st offer
9. Reject as student
10. Verify 2nd auto-unlocks

### Scenario 2: Each Preference from Different Faculty

**Setup:**
```
Student: Bob Sharma
1st: Robotics (Dr. Patel)
2nd: AI Ethics (Dr. Kumar)
3rd: Data Mining (Dr. Singh)
```

**What Happens:**

**Faculty Side:**
- **Dr. Patel** sees standard form (only Robotics)
- **Dr. Kumar** sees standard form (only AI Ethics)
- **Dr. Singh** sees standard form (only Data Mining)
- Each reviews independently, no coordination needed

**Dean SA Side:**
- Views Bob's application
- Sees 3 separate reviews from 3 faculty
- Example reviews:
  - Robotics: ✅ Approved (Priority 3)
  - AI Ethics: ❌ Rejected
  - Data Mining: ✅ Approved (Priority 6)
- Offers sent:
  1. Sends Robotics (1st, approved)
  2. If Bob rejects → Cannot send AI Ethics (rejected by faculty) → Skips to Data Mining
  3. Sends Data Mining (3rd, approved)

**Testing Steps:**
1. Create submission with 3 topics from 3 different faculty
2. Login as Faculty #1 → Review (approve)
3. Login as Faculty #2 → Review (reject)
4. Login as Faculty #3 → Review (approve)
5. Login as Dean SA → Verify 3 separate reviews
6. Send 1st offer → Verify works
7. Reject as student
8. Verify system skips rejected 2nd, goes to 3rd
9. Verify 3rd offer sent automatically

### Scenario 3: Mixed (2 from one faculty, 1 from another)

**Setup:**
```
Student: Carol Lee
1st: Cloud Computing (Dr. Gupta)
2nd: Blockchain (Dr. Reddy)
3rd: IoT Security (Dr. Reddy)
```

**What Happens:**

**Faculty Side:**
- **Dr. Gupta** sees standard form (only Cloud Computing)
- **Dr. Reddy** sees multi-preference form (Blockchain + IoT Security)
  - Two boxes: 🔵 2nd Preference, 🟠 3rd Preference
  - Reviews both in one form

**Dean SA Side:**
- Views Carol's application
- Sees 2 review entries:
  1. Cloud Computing review (Dr. Gupta)
  2. Blockchain + IoT review (Dr. Reddy, multi)
- Example:
  - Cloud: ✅ Approved (Priority 4)
  - Blockchain: ✅ Approved (Priority 3)
  - IoT: ✅ Approved (Priority 7)
- Offers sent progressively: Cloud → Blockchain → IoT

**Testing Steps:**
1. Create submission: 1st from Faculty A, 2nd & 3rd from Faculty B
2. Login as Faculty A → Standard form → Review
3. Login as Faculty B → Multi-preference form → Review both
4. Verify Faculty B sees only their 2 topics (not Faculty A's)
5. Login as Dean SA → See all 3 reviews
6. Test progressive offer workflow
7. Verify state machine works correctly

### Scenario 4: Partial Approvals

**Setup:**
```
Student: David Verma
1st: Computer Vision (Dr. Joshi) - Rejected
2nd: NLP (Dr. Kapoor) - Approved
3rd: Reinforcement Learning (Dr. Joshi) - Approved
```

**What Happens:**

**Faculty Side:**
- **Dr. Joshi** sees multi-preference form (CV + RL)
  - Rejects Computer Vision (not qualified)
  - Approves Reinforcement Learning (good fit)
- **Dr. Kapoor** sees standard form (NLP)
  - Approves NLP

**Dean SA Side:**
- Views David's application
- Cannot send 1st offer (rejected by faculty)
- System should indicate: "1st preference rejected, starting with 2nd"
- Sends 2nd offer (NLP, approved)
- If David rejects NLP → Sends 3rd offer (RL, approved)

**Testing Steps:**
1. Create submission with mixed faculty
2. Have Faculty reject 1st preference
3. Have Faculty approve 2nd and 3rd
4. Login as Dean SA
5. **Expected:** System skips rejected 1st, starts with 2nd
6. **Verify:** No button appears for 1st (marked rejected)
7. **Verify:** 2nd preference shows as first available
8. Send 2nd offer
9. Test cascade to 3rd if needed

### Scenario 5: All Preferences Rejected by Faculty

**Setup:**
```
Student: Emma Wilson
1st: Quantum Computing - Rejected (under-qualified)
2nd: Advanced Cryptography - Rejected (no background)
3rd: Bioinformatics - Rejected (different field)
```

**What Happens:**

**Dean SA Side:**
- All 3 preferences show ❌ Rejected
- No "Send Offer" buttons appear
- System displays message: "All preferences rejected by faculty"
- Dean SA should contact student to discuss options

**Testing Steps:**
1. Create submission
2. Have all faculty reject their preferences
3. Login as Dean SA
4. **Verify:** All show rejected status
5. **Verify:** No offer buttons available
6. **Verify:** Submission status reflects "not approved"
7. Check Activity Log for rejection records

### Scenario 6: Student Rejects All Offers

**Setup:**
```
Student: Frank Nair
All 3 preferences approved by faculty
Frank rejects all 3 offers sequentially
```

**What Happens:**

**Timeline:**
- Day 1: Dean sends 1st offer → Frank rejects
- Day 2: System auto-sends 2nd offer → Frank rejects
- Day 3: System auto-sends 3rd offer → Frank rejects
- Day 4: No more offers, process ends

**Dean SA View:**
```
1st: ❌ Rejected by Student
2nd: ❌ Rejected by Student
3rd: ❌ Rejected by Student
Status: No offers accepted
```

**Testing Steps:**
1. Create submission with 3 approved preferences
2. Send 1st offer → Reject
3. Verify 2nd auto-unlocks
4. Send 2nd offer → Reject
5. Verify 3rd auto-unlocks
6. Send 3rd offer → Reject
7. **Verify:** No more buttons
8. **Verify:** Final status = "all offers rejected"
9. Check Activity Log for complete history

### Scenario 7: Offer Acceptance at Each Stage

**Test Matrix:**

| Test | Accept At | Result | Next Steps |
|------|-----------|--------|------------|
| 7A | 1st Preference | ✅ Process Complete | 2nd & 3rd never sent |
| 7B | 2nd Preference | ✅ Process Complete | 3rd never sent |
| 7C | 3rd Preference | ✅ Process Complete | No more preferences |

**Testing Steps for 7A:**
1. Send 1st offer → Student accepts
2. **Verify:** Status = "Offer Accepted"
3. **Verify:** 2nd and 3rd marked "Not needed"
4. **Verify:** No more buttons available
5. **Verify:** Submission marked complete

**Testing Steps for 7B:**
1. Send 1st offer → Student rejects
2. Send 2nd offer → Student accepts
3. **Verify:** 1st shows "Rejected"
4. **Verify:** 2nd shows "Accepted"
5. **Verify:** 3rd marked "Not needed"

**Testing Steps for 7C:**
1. Send 1st → Reject, send 2nd → Reject, send 3rd → Accept
2. **Verify:** All 3 offers in Activity Log
3. **Verify:** Final acceptance recorded
4. **Verify:** Complete timeline visible

---

## ⚠️ COMPREHENSIVE TROUBLESHOOTING

### Faculty Issues

#### Issue 1: "I don't see the multi-preference form"

**Symptoms:**
- Student selected multiple topics but form looks normal
- No colored preference boxes visible
- Only one topic shown

**Diagnostic Steps:**
```sql
-- Check student's actual preferences
SELECT preference_number, topic_id, faculty_uid
FROM avt_internship_preferences
WHERE submission_id = [SUBMISSION_ID]
ORDER BY preference_number;
```

**Common Causes & Solutions:**

| Cause | How to Identify | Solution |
|-------|----------------|----------|
| Student selected only 1 of YOUR topics | Query shows other topics have different faculty_uid | Normal - use standard form |
| Cache not cleared | Recent code deployment | Run `drush cr` |
| Service not registered | Error in logs | Check avt_internship.services.yml |
| Webform version mismatch | Old submission format | Check submission data structure |

#### Issue 2: "Save button doesn't work"

**Check Console Errors:**
- F12 → Console tab → Look for JavaScript errors
- Check Network tab for failed AJAX requests

**Validation Errors:**
- Did you select status for all preferences?
- Did you enter priority (1-10) for approved items?
- Are comments fields filled (if required)?

**Solution:**
```bash
# Clear cache and rebuild
cd /path/to/drupal
lando drush cr
lando drush php:eval "Drupal::service('avt_internship.multi_preference_review');"
# Should show service object, not error
```

#### Issue 3: "Previous reviews disappeared"

**Check Database:**
```sql
SELECT * FROM avt_internship_faculty_reviews
WHERE submission_id = ? AND faculty_uid = ?;
```

**If Empty:** Data wasn't saved originally
**If Present:** Form not loading data correctly

**Solution:**
- Check form's `buildForm()` loads existing reviews
- Verify `getFacultyPreferences()` returns data
- Clear form cache: `drush cc form`

### Dean SA Issues

#### Issue 4: "Cannot send offer for 1st preference"

**Diagnostic Checklist:**

```sql
-- 1. Check faculty approval
SELECT preference_number, review_status, faculty_uid
FROM avt_internship_faculty_reviews
WHERE submission_id = ? AND preference_number = 1;
```

**Expected:** At least one row with `review_status = 'approved'`

```sql
-- 2. Check if offer already sent
SELECT * FROM avt_internship_offer_tracking
WHERE submission_id = ?;
```

**Expected:** No rows, or all rejected

**Common Causes:**

| Cause | Symptom | Solution |
|-------|---------|----------|
| Faculty hasn't reviewed | review_status is NULL | Wait for faculty review |
| Faculty rejected | review_status = 'rejected' | Cannot override - contact faculty |
| Offer already sent | Row exists in offer_tracking | Check current state |
| Permission issue | Access denied error | Verify dean_sa role |

#### Issue 5: "2nd preference won't unlock"

**Check Offer State:**
```sql
SELECT 
  offered_preference,
  status,
  sent_at,
  responded_at
FROM avt_internship_offer_tracking
WHERE submission_id = ?
ORDER BY sent_at DESC;
```

**Expected Flow:**
```
1st offer: status = 'rejected' AND responded_at IS NOT NULL
→ Then 2nd should unlock
```

**If 1st is 'pending':**
- Wait for student response
- Check if offer expired (sent_at + 7 days < now)
- If expired, should auto-reject

**If 1st is 'accepted':**
- Process complete, 2nd shouldn't unlock
- This is correct behavior

**Solution if stuck:**
```php
// Check offer state via Drush
lando drush php:eval "
  \$service = \Drupal::service('avt_internship.offer_management');
  \$state = \$service->getOfferState([SUBMISSION_ID]);
  print_r(\$state);
"
```

#### Issue 6: "Progressive Offer Manager not showing"

**Check:**
1. Is this a multi-preference submission?
   ```sql
   SELECT COUNT(*) FROM avt_internship_preferences
   WHERE submission_id = ?;
   ```
   **Expected:** 2 or 3

2. Is the method being called?
   - Check `DocumentGenerationController::buildProgressiveOfferManager()`
   - Add debug: `\Drupal::logger('avt_internship')->debug('Building progressive UI');`

3. Cache issue?
   ```bash
   lando drush cr
   ```

### Student Issues

#### Issue 7: "Didn't receive offer email"

**Diagnostic Steps:**

```sql
-- 1. Check if email was sent
SELECT * FROM avt_internship_activity_log
WHERE submission_id = ? AND action_type = 'offer_sent'
ORDER BY created_at DESC;
```

**If row exists:** Email WAS sent from system

**Check:**
- Student's email address in user account
- Spam/junk folder
- Email server logs: `lando drush watchdog:show --type=mail`

**Re-send Email:**
```php
// Via Drush
lando drush php:eval "
  \$offer = \Drupal::service('avt_internship.offer_management');
  \$offer->resendOfferEmail([OFFER_ID]);
"
```

#### Issue 8: "Accept/Reject links don't work"

**Check Link Format:**
```
https://example.com/internship/offer/[OFFER_ID]/accept?token=[TOKEN]
```

**Common Issues:**

| Issue | Cause | Solution |
|-------|-------|----------|
| 404 Not Found | Route not registered | Check avt_internship.routing.yml |
| 403 Access Denied | Invalid token | Generate new token, resend email |
| Link expired | Offer past expiry date | Extend expiry, resend |
| Already responded | Status not 'pending' | Show current status page |

**Verify Route:**
```bash
lando drush route:get avt_internship.offer_accept
lando drush route:get avt_internship.offer_reject
```

#### Issue 9: "Waiting for 2nd offer but not receiving"

**Check 1st Offer Status:**
```sql
SELECT status, sent_at, responded_at
FROM avt_internship_offer_tracking
WHERE submission_id = ? AND offered_preference = 1;
```

**If status = 'pending':**
- Student hasn't responded to 1st yet
- Must reject 1st before 2nd is sent
- Check if student clicked reject link

**If status = 'rejected' but no 2nd offer:**
- Check 2nd preference approval:
  ```sql
  SELECT review_status FROM avt_internship_faculty_reviews
  WHERE submission_id = ? AND preference_number = 2;
  ```
- If 'rejected' or NULL → No offer will be sent
- If 'approved' → Dean SA needs to send manually

### System-Wide Issues

#### Issue 10: "Service not found error"

**Error Message:**
```
Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException:
The service "avt_internship.multi_preference_review" has a dependency on 
a non-existent service
```

**Solution:**
```bash
# 1. Verify service registration
cat web/modules/custom/avt_internship/avt_internship.services.yml

# 2. Clear cache
lando drush cr

# 3. Rebuild container
lando drush cc container

# 4. Verify service exists
lando drush php:eval "\\Drupal::service('avt_internship.multi_preference_review');"
```

#### Issue 11: "Database table doesn't exist"

**Error Message:**
```
SQLSTATE[42S02]: Base table or view not found: 1146 Table 
'drupal.avt_internship_faculty_reviews' doesn't exist
```

**Solution:**
```bash
# 1. Check update hooks ran
lando drush updatedb:status

# 2. Run pending updates
lando drush updb

# 3. Verify tables exist
lando drush sqlq "SHOW TABLES LIKE 'avt_internship%';"

# 4. If missing, check install file
# Manually run schema creation if needed
```

#### Issue 12: "Permission denied for Dean SA"

**Check Permissions:**
```sql
SELECT r.rid, p.permission
FROM role_permission p
JOIN user__roles ur ON ur.roles_target_id = p.rid
JOIN users_field_data u ON u.uid = ur.entity_id
WHERE u.name = 'dean_sa_user' AND p.permission LIKE '%internship%';
```

**Required Permissions:**
- `access dean dashboard`
- `manage internship offers`
- `view all submissions`

**Solution:**
```bash
# Grant permissions via Drush
lando drush role:perm:add dean_sa 'manage internship offers'
lando drush role:perm:add dean_sa 'view all submissions'
```

### Performance Issues

#### Issue 13: "Page loads very slowly"

**Check Query Performance:**
```sql
-- Find slow queries
SELECT * FROM avt_internship_faculty_reviews
WHERE submission_id = ?;  -- Should use index

EXPLAIN SELECT * FROM avt_internship_offer_tracking 
WHERE submission_id = ? AND offered_preference = ?;
```

**Expected:** `type = 'ref'`, `key = 'submission_id'`

**Optimize:**
```sql
-- Add indexes if missing
CREATE INDEX idx_submission_preference 
ON avt_internship_offer_tracking(submission_id, offered_preference);

CREATE INDEX idx_faculty_submission 
ON avt_internship_faculty_reviews(faculty_uid, submission_id);
```

#### Issue 14: "State machine not updating"

**Check Caching:**
```bash
# Clear render cache
lando drush cc render

# Clear dynamic page cache
lando drush cc dynamic_page_cache

# Full cache clear
lando drush cr
```

**Check Service Cache:**
- Does `getOfferState()` cache results?
- Add cache tags to invalidate on offer changes
- Use `Cache::invalidateTags(['submission:' . $submission_id])`

### Testing-Specific Issues

#### Issue 15: "Test data cleanup between tests"

**Clean Slate Script:**
```sql
-- Delete test offers
DELETE FROM avt_internship_offer_tracking
WHERE submission_id IN (SELECT id FROM webform_submission WHERE webform_id = 'test_internship');

-- Delete test reviews
DELETE FROM avt_internship_faculty_reviews
WHERE submission_id IN (SELECT id FROM webform_submission WHERE webform_id = 'test_internship');

-- Delete test activity logs
DELETE FROM avt_internship_activity_log
WHERE submission_id IN (SELECT id FROM webform_submission WHERE webform_id = 'test_internship');

-- Reset test submissions
UPDATE webform_submission 
SET data = JSON_SET(data, '$.status', 'under_review')
WHERE webform_id = 'test_internship';
```

#### Issue 16: "Cannot replicate production issue in testing"

**Check Environment Differences:**

| Aspect | Development | Production |
|--------|-------------|------------|
| PHP Version | Check `lando php -v` | Check actual server |
| Drupal Version | Check composer.json | May be different |
| Database | MySQL 5.7/8.0 | Could vary |
| Cache Backend | Database | Redis? Memcached? |
| Email | Disabled/mailhog | Real SMTP |

**Solution:**
- Match PHP/MySQL versions
- Test with production database copy
- Enable production-like caching
- Use staging environment

---

## 📊 STATUS INDICATORS & MEANINGS

### Review Statuses

| Status | Icon | Meaning | Action Required |
|--------|------|---------|-----------------|
| **Approved** | ✅ | Faculty accepted student for this topic | Dean SA can send offer |
| **Rejected** | ❌ | Faculty declined student for this topic | Cannot send offer, skip to next |
| **Pending** | ⏳ | Faculty hasn't reviewed yet | Wait for faculty |
| **Needs Revision** | 📝 | Student must improve application | Student action needed |

### Offer Statuses

| Status | Icon | Meaning | Next Step |
|--------|------|---------|-----------|
| **Not Sent** | - | No offer sent yet | Send when ready |
| **Offer Sent** | 📧 | Email sent, awaiting response | Wait for student |
| **Pending Response** | ⏳ | Waiting for student action | Monitor expiry |
| **Accepted** | ✅ | Student accepted offer | Process complete! |
| **Rejected** | ❌ | Student rejected offer | Send next preference |
| **Expired** | ⌛ | Time limit exceeded (7 days) | Auto-rejected, send next |

### Lock Statuses (Progressive Offer Manager)

| Status | Icon | Meaning | Why Locked |
|--------|------|---------|------------|
| **Ready** | ✅ | Can send offer now | Previous rejected/none sent |
| **Locked** | 🔒 | Cannot send yet | Previous preference hasn't been sent |
| **Waiting** | ⏸️ | Previous offer pending | Waiting for student response |
| **Skipped** | ⏭️ | Not sending (faculty rejected) | Faculty did not approve |
| **Not Needed** | 🚫 | Process complete | Earlier preference accepted |

### Application Workflow States

```
┌─────────────────┐
│   Submitted     │ Student submits application
└────────┬────────┘
         ↓
┌─────────────────┐
│  Under Review   │ Faculty reviewing preferences
└────────┬────────┘
         ↓
   ┌─────┴─────┐
   ↓           ↓
┌─────────┐  ┌──────────┐
│Approved │  │ Rejected │ All preferences rejected
└────┬────┘  └──────────┘         ↓
     ↓                      [Manual Follow-up]
┌─────────────────┐
│  Offer Sent     │ 1st preference offer
└────────┬────────┘
         ↓
   ┌─────┴─────┐
   ↓           ↓
┌─────────┐  ┌──────────┐
│Accepted │  │ Rejected │ → Send 2nd preference
└────┬────┘  └────┬─────┘
     ↓            ↓
┌─────────────┐  (Repeat for 2nd/3rd)
│  Complete   │
└─────────────┘
```

---

## 🆘 SUPPORT & CONTACTS

### Technical Issues

**System Errors, Bugs, Performance:**
- Contact: System Administrator
- Email: tech-support@iist.ac.in
- Portal: https://helpdesk.iist.ac.in
- Response Time: 1-2 business days

**Common Technical Issues:**
- Page not loading
- Error messages
- Email delivery problems
- Database errors
- Permission issues

### Process & Policy Questions

**Application Rules, Deadlines, Requirements:**
- Contact: Dean SA Office
- Email: dean_sa@iist.ac.in
- Phone: +91-XXX-XXX-XXXX
- Office Hours: Mon-Fri, 9:00 AM - 5:00 PM

**Common Process Questions:**
- Eligibility criteria
- Application deadlines
- Offer acceptance rules
- Internship duration
- Stipend information

### Faculty Support

**Review Process, Priority Guidelines:**
- Contact: Faculty Coordinator
- Email: faculty_coord@iist.ac.in
- Department: Academic Affairs

**Common Faculty Questions:**
- How to review applications
- Priority scoring guidelines
- Multi-preference handling
- Revision requests
- Student communication

### Emergency Contacts

**Urgent Issues During Application Season:**
- Emergency Hotline: +91-XXX-XXX-XXXX
- WhatsApp Support: +91-XXX-XXX-XXXX
- Available: 24/7 during peak season

**Urgent Issues Include:**
- System down during deadline
- Cannot submit application
- Offer expiring today
- Critical data loss

---

## 📝 BEST PRACTICES

### For Faculty

#### Review Timing
- ⏰ **Complete reviews within 3-5 business days** of submission
- 🔔 Set calendar reminders for pending reviews
- 📊 Batch-review applications to maintain consistency
- ⚡ Prioritize urgent/time-sensitive applications

#### Priority Assignment
- 📏 **Use full 1-10 scale** (don't cluster at 5-6)
- 🎯 **Reserve 1-3** for truly exceptional candidates
- ⚖️ **Be consistent** across all applications in same cycle
- 📈 **Compare students** before finalizing priorities

#### Review Quality
```
✅ DO:
- Read student's complete background
- Consider topic-specific fit for EACH preference
- Provide constructive, specific feedback
- Differentiate comments between preferences
- Update reviews if student revises application

❌ DON'T:
- Copy-paste same comment for all 3 preferences
- Approve all applicants with same priority
- Reject without specific feedback
- Let personal biases influence technical assessment
- Delay reviews past deadline
```

#### Communication
- 📧 Respond to Dean SA inquiries within 24 hours
- 💬 Provide revision guidance if selecting "Needs Revision"
- 🔄 Update availability if cannot accept more students
- 📞 Coordinate with colleagues for cross-topic applications

### For Dean SA

#### Pre-Offer Checklist
```
□ All faculty reviews complete and approved
□ Student eligibility verified
□ Topic capacity not exceeded
□ Faculty availability confirmed
□ Offer letter template updated with correct details
□ Student contact information verified
□ Expiry date calculated correctly (7 days)
```

#### Offer Management
- 📨 **Send offers within 2 business days** of approval
- 🗓️ **Track expiry dates** in calendar/spreadsheet
- 🔍 **Monitor pending offers** daily
- 📊 **Send reminders** to students 2 days before expiry
- ⚡ **Quickly process rejections** to unlock next preference

#### Data Hygiene
```sql
-- Run weekly consistency checks
SELECT COUNT(*) as pending_offers
FROM avt_internship_offer_tracking
WHERE status = 'pending' AND sent_at < NOW() - INTERVAL 8 DAY;
-- Should be 0 (expired offers should auto-reject)

SELECT submission_id, COUNT(*) as offer_count
FROM avt_internship_offer_tracking
GROUP BY submission_id
HAVING offer_count > 3;
-- Should be empty (max 3 offers per student)
```

#### Communication
- 📧 Send confirmation emails after offers sent
- 🔔 Notify faculty when their offers are accepted
- 📊 Share weekly statistics with stakeholders
- 🆘 Escalate blocked applications to coordinator

### For Students

#### Application Strategy
```
🎯 Preference Selection Framework:

1st Preference (Dream Choice):
✓ Topic you're most passionate about
✓ Aligns perfectly with career goals
✓ Faculty you've researched thoroughly
✓ Would be thrilled to receive this

2nd Preference (Strong Backup):
✓ Still very interested and motivated
✓ Different enough from 1st (diversify)
✓ Realistic fit with your skills
✓ Would gladly accept if offered

3rd Preference (Safety Option):
✓ Genuinely interested (not just filling slot)
✓ Acceptable alternative
✓ Broadens your experience
✓ Better than no internship

❌ AVOID:
- 3 very similar topics (reduces options)
- Topics you'd reject anyway
- Selecting just to reach "3"
- Ignoring faculty's research areas
```

#### Application Quality
- 📝 **Customize rationale for EACH preference** (don't copy-paste)
- 🎓 **Highlight relevant coursework/projects per topic**
- 🔬 **Show knowledge of faculty's recent work**
- 📚 **Proofread everything** (grammar, spelling, formatting)
- 📎 **Attach supporting documents** (resume, transcripts)

#### Offer Response
```
Decision Framework:

ACCEPT IF:
✅ Genuinely interested in topic
✅ Good faculty match
✅ Timing works for you
✅ Better than external alternatives
✅ Would be happy doing this work

REJECT IF:
❌ Genuinely not interested anymore
❌ Have confirmed better opportunity
❌ Personal circumstances changed
❌ Would prefer next preference
❌ Cannot commit fully

⚠️ DON'T REJECT IF:
- Just "waiting to see" next option (be decisive)
- Hoping for vague external possibility
- Minor concerns that can be addressed
- Because it's not 1st preference (2nd/3rd can be great!)
```

#### Timeline Management
- 📅 **Respond within 3-4 days** (don't wait until day 7)
- 🔔 **Set email alerts** for offer notifications
- 📧 **Check spam folder** daily during offer season
- ⏰ **Mark calendar** with offer expiry dates
- 💬 **Ask questions early** if unsure about offer

---

## 📈 METRICS & ANALYTICS

### System Health Metrics

**Track These Weekly:**

```sql
-- 1. Review Completion Rate
SELECT 
  COUNT(DISTINCT faculty_uid) as faculty_with_reviews,
  COUNT(*) as total_reviews,
  AVG(TIMESTAMPDIFF(DAY, fr.created_at, fr.reviewed_at)) as avg_review_days
FROM avt_internship_faculty_reviews fr
WHERE reviewed_at IS NOT NULL;

-- 2. Offer Acceptance by Preference
SELECT 
  offered_preference,
  COUNT(*) as total_offers,
  SUM(CASE WHEN status='accepted' THEN 1 ELSE 0 END) as accepted,
  ROUND(100.0 * SUM(CASE WHEN status='accepted' THEN 1 ELSE 0 END) / COUNT(*), 1) as acceptance_rate,
  ROUND(AVG(TIMESTAMPDIFF(DAY, sent_at, responded_at)), 1) as avg_response_days
FROM avt_internship_offer_tracking
WHERE offered_preference IS NOT NULL
GROUP BY offered_preference
ORDER BY offered_preference;

-- 3. Topics with Highest Demand
SELECT 
  t.title,
  COUNT(DISTINCT p.submission_id) as applications,
  SUM(CASE WHEN fr.review_status = 'approved' THEN 1 ELSE 0 END) as approvals,
  SUM(CASE WHEN ot.status = 'accepted' THEN 1 ELSE 0 END) as acceptances
FROM node_field_data t
LEFT JOIN avt_internship_preferences p ON p.topic_id = t.nid
LEFT JOIN avt_internship_faculty_reviews fr ON fr.topic_id = t.nid
LEFT JOIN avt_internship_offer_tracking ot ON ot.offered_topic_id = t.nid
WHERE t.type = 'internship_topic'
GROUP BY t.nid, t.title
ORDER BY applications DESC
LIMIT 10;

-- 4. Faculty Response Times
SELECT 
  u.name as faculty_name,
  COUNT(*) as reviews_completed,
  AVG(TIMESTAMPDIFF(HOUR, fr.created_at, fr.reviewed_at)) as avg_hours_to_review,
  SUM(CASE WHEN fr.review_status = 'approved' THEN 1 ELSE 0 END) as approvals
FROM avt_internship_faculty_reviews fr
JOIN users_field_data u ON u.uid = fr.faculty_uid
WHERE fr.reviewed_at IS NOT NULL
GROUP BY fr.faculty_uid, u.name
ORDER BY reviews_completed DESC;

-- 5. Multi-Preference vs Single-Preference Outcomes
SELECT 
  CASE 
    WHEN preference_count = 1 THEN '1 Preference'
    WHEN preference_count = 2 THEN '2 Preferences'
    WHEN preference_count = 3 THEN '3 Preferences'
  END as application_type,
  COUNT(DISTINCT submission_id) as total_applications,
  SUM(CASE WHEN has_offer THEN 1 ELSE 0 END) as received_offer,
  SUM(CASE WHEN offer_accepted THEN 1 ELSE 0 END) as accepted_offer
FROM (
  SELECT 
    p.submission_id,
    COUNT(*) as preference_count,
    MAX(CASE WHEN ot.id IS NOT NULL THEN 1 ELSE 0 END) as has_offer,
    MAX(CASE WHEN ot.status = 'accepted' THEN 1 ELSE 0 END) as offer_accepted
  FROM avt_internship_preferences p
  LEFT JOIN avt_internship_offer_tracking ot ON ot.submission_id = p.submission_id
  GROUP BY p.submission_id
) subquery
GROUP BY preference_count
ORDER BY preference_count;
```

### Performance Benchmarks

**Healthy System Indicators:**

| Metric | Target | Warning Threshold |
|--------|--------|-------------------|
| Faculty Review Time | < 5 days | > 7 days |
| Student Response Time | < 4 days | > 6 days |
| 1st Preference Acceptance | > 60% | < 40% |
| Overall Offer Acceptance | > 80% | < 60% |
| Reviews Completed | > 95% | < 85% |
| Expired Offers | < 5% | > 15% |

### Dashboard Visualization Ideas

**Create Views for:**
1. **Real-time Offer Pipeline**
   - Offers sent today/this week
   - Pending responses (with expiry countdown)
   - Recent acceptances/rejections

2. **Faculty Leaderboard**
   - Fastest reviewers
   - Highest approval rates
   - Most sought-after topics

3. **Student Success Metrics**
   - Acceptance by preference position
   - Time to placement
   - Topic category distribution

4. **System Health**
   - Pending reviews count
   - Blocked/stuck applications
   - Error log summary

---

## 🎓 TRAINING & ONBOARDING

### New Faculty Orientation

**30-Minute Training Session:**

1. **Introduction (5 min):**
   - System overview
   - Your role in multi-preference workflow
   - Expected time commitment

2. **Demo: Standard Review (5 min):**
   - Navigate to dashboard
   - Open single-preference application
   - Complete basic review

3. **Demo: Multi-Preference Review (10 min):**
   - Identify multi-preference submission
   - Understand colored boxes
   - Review each preference independently
   - Priority scoring guidelines

4. **Best Practices (5 min):**
   - Response time expectations
   - Priority assignment tips
   - Comment quality

5. **Q&A + Practice (5 min):**
   - Live test with dummy data
   - Common questions
   - Support contacts

### New Dean SA Training

**1-Hour Training Session:**

1. **System Architecture (10 min):**
   - Multi-preference design rationale
   - State machine concept
   - Database structure overview

2. **Dashboard Navigation (15 min):**
   - Viewing faculty reviews
   - Understanding offer states
   - Activity log usage

3. **Offer Management (20 min):**
   - Sending first preference
   - Monitoring responses
   - Handling rejections
   - Troubleshooting locks

4. **Reporting & Analytics (10 min):**
   - Running SQL queries
   - Interpreting metrics
   - Generating reports

5. **Practice Scenarios (5 min):**
   - Complete workflow simulation
   - Edge case handling

### Student Orientation Materials

**Email Template for Applicants:**

```
Subject: How to Apply for Summer Internship (Multi-Preference System)

Dear Students,

Our new multi-preference system allows you to select up to 3 topic
preferences in priority order. Here's what you need to know:

✅ SELECT WISELY: Choose 3 topics you're genuinely interested in
✅ PRIORITIZE CAREFULLY: 1st = top choice, 3rd = backup
✅ RESPOND PROMPTLY: Offers expire in 7 days
✅ ONE AT A TIME: You'll receive offers sequentially

Full guide: [Link to this document]
Video tutorial: [Link if available]

Questions? Reply to this email or visit our help desk.

Good luck!
Dean SA Office
```

---

## 🔐 SECURITY & DATA PRIVACY

### Access Control

**Who Can See What:**

| Data Type | Faculty | Dean SA | Student | Public |
|-----------|---------|---------|---------|--------|
| Own application | ❌ | ✅ | ✅ | ❌ |
| All applications | ❌ | ✅ | ❌ | ❌ |
| Faculty reviews | Own only | ✅ | ❌ | ❌ |
| Offer status | Own topics | ✅ | Own only | ❌ |
| Student contact info | Only if assigned | ✅ | Own only | ❌ |
| Analytics/metrics | ❌ | ✅ | ❌ | ❌ |

### Data Retention Policy

**Retention Periods:**
- Active applications: Indefinitely
- Completed internships: 5 years
- Rejected applications: 2 years
- Activity logs: 3 years
- Email records: 1 year

**Anonymization:**
After retention period, anonymize:
- Student names → Student ID only
- Email addresses → Hashed
- Comments → Sanitized of personal details

### Audit Trail

**All Actions Logged:**
```sql
SELECT 
  action_type,
  actor_uid,
  submission_id,
  details,
  created_at
FROM avt_internship_activity_log
WHERE submission_id = ?
ORDER BY created_at DESC;
```

**Logged Events:**
- Application submitted
- Faculty review submitted
- Offer sent
- Offer accepted/rejected
- Status changes
- Email notifications
- Admin modifications

---

## 📚 APPENDIX

### A. Database Schema Reference

**Table: avt_internship_faculty_reviews**
```
id                 INT PRIMARY KEY AUTO_INCREMENT
submission_id      INT NOT NULL (FK to webform_submission)
faculty_uid        INT NOT NULL (FK to users)
preference_number  INT NOT NULL (1, 2, or 3)
topic_id           INT NOT NULL (FK to node)
review_status      VARCHAR(50) ('approved', 'rejected', 'pending', 'needs_revision')
selection_priority INT (1-10, required if approved)
faculty_comments   TEXT
reviewed_at        TIMESTAMP
created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP

PRIMARY KEY (id)
UNIQUE KEY (submission_id, faculty_uid, preference_number)
INDEX (faculty_uid, review_status)
INDEX (submission_id, preference_number)
```

**Table: avt_internship_offer_tracking (Extended)**
```
id                    INT PRIMARY KEY (existing)
submission_id         INT (existing)
offered_preference    INT NEW (1, 2, or 3)
offered_topic_id      INT NEW (FK to node)
offered_faculty_uid   INT NEW (FK to users)
can_fallback_to_next  TINYINT NEW (0 or 1)
previous_offer_id     INT NEW (FK to self, for chaining)
status                VARCHAR(50) (existing)
sent_at               TIMESTAMP (existing)
responded_at          TIMESTAMP (existing)
...other existing columns...

INDEX (submission_id, offered_preference)
INDEX (offered_faculty_uid)
```

### B. Service Method Reference

**MultiPreferenceReviewService:**
- `getFacultyPreferences($submission_id, $faculty_uid)` - Get faculty's topics for submission
- `saveFacultyReview($data)` - Save single preference review
- `getSubmissionReviews($submission_id)` - Get all reviews for submission
- `getBestReviewForPreference($submission_id, $pref_num)` - Get highest priority review
- `getAllReviewsForPreference($submission_id, $pref_num)` - Get all reviews for preference
- `updateReview($review_id, $data)` - Update existing review
- `deleteReview($review_id)` - Delete review
- `getReviewStatistics($faculty_uid)` - Get faculty's review stats
- `isMultiPreferenceScenario($submission_id, $faculty_uid)` - Check if multi-pref applies

**OfferManagementService (Extended):**
- `getOfferState($submission_id)` - Get current state machine data
- `sendOfferForPreference($submission_id, $pref_num)` - Send specific preference offer
- `handleOfferRejectionWithFallback($offer_id)` - Process rejection, trigger next

### C. Configuration Settings

**System Settings (`/admin/config/internship`):**
```
- Offer expiry days: 7
- Max preferences per application: 3
- Auto-send next preference on rejection: Yes
- Email notifications enabled: Yes
- Require faculty comments: Optional
- Min priority for offer: 1 (send any approved)
- Max priority for offer: 10 (send all)
```

### D. Email Templates

**Located in:** `web/modules/custom/avt_internship/templates/email/`

- `offer-sent-multi-preference.html.twig`
- `offer-accepted-confirmation.html.twig`
- `offer-rejected-notification.html.twig`
- `next-preference-unlocked.html.twig`

---

**Document Version:** 2.0 (Comprehensive Testing Edition)  
**Last Updated:** December 3, 2025  
**Next Review:** March 2026 (After first full cycle)  
**Maintained By:** IIST System Administration Team  

**Questions or Suggestions?**  
Email: tech-support@iist.ac.in  
Documentation Portal: https://docs.iist.ac.in/internship/multi-preference
