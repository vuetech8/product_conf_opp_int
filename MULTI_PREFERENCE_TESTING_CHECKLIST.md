# Multi-Preference System Testing Checklist

**Date:** December 3, 2025  
**Status:** Phase 5 - Testing & Validation

---

## ✅ Pre-Testing Verification (COMPLETED)

- [x] Database tables created successfully
  - avt_internship_faculty_reviews (10 columns)
  - avt_internship_offer_tracking extended (5 new columns)
- [x] All services registered and accessible
  - MultiPreferenceReviewService ✅
  - OfferManagementService extended ✅
- [x] Routes registered correctly
  - /dean/send-offer/{id}/preference/{num} ✅
- [x] No syntax errors in PHP files ✅
- [x] Cache cleared successfully ✅

---

## Test Scenario 1: Faculty Reviews Same Student's 3 Topics

### Setup
- [ ] Student submits summer internship application
- [ ] Student selects 3 topics, all belonging to same faculty (Faculty A)
- [ ] Topics: ML-101, DL-201, NN-301

### Faculty A Review Process
- [ ] Login as Faculty A
- [ ] Navigate to applications list
- [ ] Open application - should detect multi-preference
- [ ] Verify multi-preference form displays with 3 fieldsets
- [ ] Check color coding: 1st=green, 2nd=blue, 3rd=orange
- [ ] Review 1st preference: Approve with priority 2
- [ ] Review 2nd preference: Approve with priority 5
- [ ] Review 3rd preference: Reject
- [ ] Submit form
- [ ] Verify success message: "Successfully saved reviews for 3 preferences"

### Database Verification
```sql
SELECT preference_number, review_status, selection_priority, faculty_comments
FROM avt_internship_faculty_reviews
WHERE submission_id = [TEST_SUBMISSION_ID]
ORDER BY preference_number;
```
Expected: 3 rows with correct data

### Dean SA View
- [ ] Login as Dean SA
- [ ] Navigate to dean review page for submission
- [ ] Verify "Multi-Preference Faculty Reviews" section appears
- [ ] Check all 3 preferences display with review details
- [ ] Verify faculty name, status badges, priorities shown

---

## Test Scenario 2: Three Different Faculty Review Same Student

### Setup
- [ ] Student submits summer internship application
- [ ] 1st preference: Topic by Faculty A
- [ ] 2nd preference: Topic by Faculty B  
- [ ] 3rd preference: Topic by Faculty C

### Faculty Reviews
- [ ] Faculty A reviews 1st preference (single review form)
- [ ] Faculty B reviews 2nd preference (single review form)
- [ ] Faculty C reviews 3rd preference (single review form)
- [ ] Each faculty only sees standard review form (not multi-pref)

### Database Verification
```sql
SELECT preference_number, faculty_uid, review_status, topic_id
FROM avt_internship_faculty_reviews
WHERE submission_id = [TEST_SUBMISSION_ID]
ORDER BY preference_number;
```
Expected: 3 rows, different faculty_uid for each

### Dean SA View
- [ ] Multi-preference review section shows all 3 reviews
- [ ] Each preference shows different faculty name
- [ ] All reviews visible to dean

---

## Test Scenario 3: Progressive Offer Sending

### Setup
- [ ] Use submission from Scenario 1 (3 approved preferences)
- [ ] No offers sent yet

### Offer State Check
```bash
lando drush php:eval "
\$offer = \Drupal::service('avt_internship.offer_management');
\$state = \$offer->getOfferState([SUBMISSION_ID]);
print_r(\$state);
"
```
Expected:
- is_multi_preference: TRUE
- current_preference: 1
- can_send_next: TRUE
- locked_preferences: [2, 3]

### Send 1st Preference Offer
- [ ] Login as Dean SA
- [ ] Navigate to: /dean/webform/[WEBFORM]/offer_letters/[SUBMISSION]
- [ ] Verify progressive offer UI displays
- [ ] Check 1st preference shows "Send Offer" button
- [ ] Check 2nd and 3rd preferences show "🔒 Locked" message
- [ ] Click "Send Offer Letter for 1st Preference"
- [ ] Verify success message
- [ ] Check email sent to student

### Database Verification After 1st Offer
```sql
SELECT offered_preference, offered_topic_id, status, expires_at
FROM avt_internship_offer_tracking
WHERE submission_id = [SUBMISSION_ID];
```
Expected: 1 row with offered_preference=1, status='pending'

### Check State After 1st Offer Sent
Expected:
- current_preference: 1
- current_status: 'pending'
- can_send_next: FALSE (must wait for response)
- locked_preferences: [2, 3]

### Try to Send 2nd Preference (Should Fail)
- [ ] Manually navigate to: /dean/send-offer/[ID]/preference/2
- [ ] Should show error: "Cannot send preference 2. Current state: preference 1 is pending"
- [ ] Verify validation working

---

## Test Scenario 4: Offer Rejection & Auto-Unlock

### Student Rejects 1st Offer
- [ ] Open offer email link
- [ ] Click "Reject Offer"
- [ ] Submit rejection

### Database Verification
```sql
SELECT offered_preference, status, rejected_at
FROM avt_internship_offer_tracking
WHERE submission_id = [SUBMISSION_ID]
ORDER BY offered_preference;
```
Expected: Row 1 status='rejected'

### Check State After Rejection
```bash
lando drush php:eval "
\$offer = \Drupal::service('avt_internship.offer_management');
\$state = \$offer->getOfferState([SUBMISSION_ID]);
print_r(\$state);
"
```
Expected:
- current_preference: 2
- current_status: 'not_sent'
- can_send_next: TRUE
- next_preference: NULL

### Send 2nd Preference Offer
- [ ] Navigate to offer manager
- [ ] Verify 1st preference shows "❌ Rejected"
- [ ] Verify 2nd preference shows "Send Offer" button (unlocked)
- [ ] Verify 3rd preference still locked
- [ ] Send 2nd preference offer
- [ ] Verify success

### Database Verification
```sql
SELECT offered_preference, status, previous_offer_id
FROM avt_internship_offer_tracking
WHERE submission_id = [SUBMISSION_ID]
ORDER BY offered_preference;
```
Expected: 2 rows, 2nd row has previous_offer_id pointing to 1st

---

## Test Scenario 5: Offer Acceptance & Completion

### Student Accepts 2nd Offer
- [ ] Open 2nd preference offer email
- [ ] Click "Accept Offer"
- [ ] Submit acceptance

### Database Verification
```sql
SELECT offered_preference, status, accepted_at
FROM avt_internship_offer_tracking
WHERE submission_id = [SUBMISSION_ID]
WHERE status = 'accepted';
```
Expected: 1 row with offered_preference=2

### Check Final State
Expected:
- current_preference: 2
- current_status: 'accepted'
- completed: TRUE
- can_send_next: FALSE

### Verify 3rd Preference Never Sent
- [ ] Navigate to offer manager
- [ ] Verify 1st: "❌ Rejected"
- [ ] Verify 2nd: "✅ Accepted"
- [ ] Verify 3rd: Shows no offer (never needed)
- [ ] Process complete

---

## Test Scenario 6: All Preferences Rejected

### Setup
- [ ] New submission with 3 preferences
- [ ] All approved by faculty

### Progressive Rejection
- [ ] Send 1st preference offer → Student rejects
- [ ] Verify 2nd unlocks
- [ ] Send 2nd preference offer → Student rejects
- [ ] Verify 3rd unlocks
- [ ] Send 3rd preference offer → Student rejects
- [ ] Verify all 3 show rejected status

### Check Final State
Expected:
- current_preference: 3
- current_status: 'rejected'
- completed: TRUE
- All offers exhausted

---

## Test Scenario 7: Mixed Faculty & Multi-Preference

### Setup
- [ ] Student selects 3 topics:
  - 1st: Faculty A topic
  - 2nd & 3rd: Two different Faculty B topics

### Faculty A Review
- [ ] See standard single review form (only 1 topic)
- [ ] Submit review

### Faculty B Review
- [ ] See multi-preference form (2 topics)
- [ ] Review 2nd preference
- [ ] Review 3rd preference
- [ ] Submit both

### Database Verification
```sql
SELECT preference_number, faculty_uid, topic_id
FROM avt_internship_faculty_reviews
WHERE submission_id = [SUBMISSION_ID]
ORDER BY preference_number;
```
Expected: 3 rows total, 2 from Faculty B

---

## Edge Cases & Error Handling

### Edge Case 1: Empty Preferences
- [ ] Student submits with only 1st preference filled
- [ ] Other preferences empty
- [ ] Should behave as single-topic application
- [ ] No multi-preference UI

### Edge Case 2: Priority Validation
- [ ] Faculty approves without setting priority
- [ ] Should show validation error
- [ ] Form submission blocked

### Edge Case 3: Expired Offer
- [ ] Send 1st preference offer
- [ ] Wait for expiration (or manually set expiry date past)
- [ ] Verify status changes to 'expired'
- [ ] Verify 2nd preference unlocks

### Edge Case 4: Direct URL Access
- [ ] Try accessing /dean/send-offer/123/preference/3 directly
- [ ] When state is at preference 1
- [ ] Should return error message
- [ ] Should redirect back

---

## Performance Tests

### Load Test: Multiple Reviews
- [ ] Create 10 submissions with multi-preferences
- [ ] Faculty reviews all 10 (30 total reviews)
- [ ] Check database query performance
- [ ] Verify dean dashboard loads without timeout

### Concurrent Access
- [ ] Multiple faculty reviewing same submission
- [ ] Check for race conditions
- [ ] Verify data integrity

---

## UI/UX Tests

### Visual Tests
- [ ] Multi-preference form displays correctly on desktop
- [ ] Mobile responsive design works
- [ ] Color coding visible and distinguishable
- [ ] Badges render properly
- [ ] Progressive UI shows lock icons

### Accessibility
- [ ] Forms keyboard navigable
- [ ] Screen reader compatible
- [ ] Labels properly associated
- [ ] Error messages clear

---

## Integration Tests

### Email System
- [ ] Offer emails contain correct preference info
- [ ] Token links work
- [ ] Acceptance/rejection emails sent

### Activity Log
- [ ] Multi-preference reviews logged
- [ ] Offer sending logged with preference number
- [ ] Acceptance/rejection logged

### Permissions
- [ ] Only dean_sa can send offers
- [ ] Faculty can only see their topics
- [ ] Students can only see their submissions

---

## Rollback Test

### Backup & Rollback
- [ ] Backup database before testing
- [ ] Document rollback procedure
- [ ] Test data cleanup script

```sql
-- Cleanup test data
DELETE FROM avt_internship_faculty_reviews WHERE submission_id IN ([TEST_IDS]);
DELETE FROM avt_internship_offer_tracking WHERE submission_id IN ([TEST_IDS]);
```

---

## Sign-Off Checklist

- [ ] All test scenarios passed
- [ ] No critical bugs found
- [ ] Performance acceptable
- [ ] Documentation complete
- [ ] Training materials prepared
- [ ] Production deployment plan ready

**Tested By:** _________________  
**Date:** _________________  
**Approved By:** _________________  
**Date:** _________________

---

## Known Issues / Notes

_Document any issues or special notes here_

---

## Next Steps After Testing

1. User acceptance testing (UAT)
2. Training for Faculty and Dean SA
3. Production deployment
4. Monitor first week of usage
5. Gather feedback for improvements
