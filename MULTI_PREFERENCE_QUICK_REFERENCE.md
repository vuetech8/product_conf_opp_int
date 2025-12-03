# Multi-Preference System - Quick Reference Card

**Print this page for quick access during testing!**

---

## 🎯 At a Glance

**System Purpose:** Students select 3 preferences → Faculty reviews independently → Dean SA sends offers progressively

**Key Rule:** Offers sent sequentially (1st → 2nd → 3rd), one at a time

---

## 👨‍🏫 FACULTY: 5-Second Checklist

```
□ See colored boxes? → Multi-preference form
□ Review EACH preference independently
□ Set priority 1-10 (1 = best)
□ Add specific comments per preference
□ Click "Save All Reviews"
```

**Priority Quick Guide:**
- **1-3** = Top candidates, definitely want
- **4-6** = Good candidates, happy to accept  
- **7-10** = Acceptable, would consider

---

## 👨‍💼 DEAN SA: State Machine Quick Reference

### Visual State Flow
```
Initial: [1st: Send] [2nd: 🔒] [3rd: 🔒]
         ↓ send
Pending: [1st: ⏳] [2nd: 🔒] [3rd: 🔒]
         ↓ reject
Next:    [1st: ❌] [2nd: Send] [3rd: 🔒]
         ↓ accept
Done:    [1st: ❌] [2nd: ✅] [3rd: N/A]
```

### Can I Send This Offer?

| Scenario | Can Send? | Why |
|----------|-----------|-----|
| No offers sent yet | ✅ 1st only | Start with 1st |
| 1st pending response | ❌ None | Wait for student |
| 1st rejected | ✅ 2nd only | Auto-unlocked |
| 2nd pending response | ❌ None | Wait for student |
| 2nd rejected | ✅ 3rd only | Auto-unlocked |
| Any accepted | ❌ None | Process complete! |

### Quick Troubleshooting

**Button not showing?**
```sql
SELECT review_status FROM avt_internship_faculty_reviews
WHERE submission_id = ? AND preference_number = ?;
-- Must be 'approved'
```

**Won't unlock?**
```sql
SELECT status FROM avt_internship_offer_tracking
WHERE submission_id = ? ORDER BY sent_at DESC LIMIT 1;
-- Previous must be 'rejected'
```

---

## 🎓 STUDENT: Decision Tree

```
Receive Offer
    ↓
Do I want this internship?
    ↓
YES → [ACCEPT] → Done! ✅
    ↓
NO → Is next preference better?
    ↓
YES → [REJECT] → Next offer sent
    ↓
UNSURE → Accept (bird in hand)
```

**Response Rules:**
- 7 days to respond
- Only 1 offer at a time
- Accept = final, cannot undo
- Reject = next preference unlocks

---

## 🔍 Status Icons Cheat Sheet

| Icon | Meaning |
|------|---------|
| ✅ | Approved/Accepted |
| ❌ | Rejected |
| ⏳ | Pending |
| 🔒 | Locked (can't send yet) |
| 📧 | Offer sent |
| 🟢 | 1st Preference |
| 🔵 | 2nd Preference |
| 🟠 | 3rd Preference |

---

## 🆘 Emergency Contacts

| Issue | Contact | Speed |
|-------|---------|-------|
| System error | tech-support@iist.ac.in | 1-2 days |
| Urgent (deadline today) | +91-XXX-XXX-XXXX | Immediate |
| Process question | dean_sa@iist.ac.in | Same day |

---

## 🔧 Quick Commands (For Testing)

### Check Faculty Reviews
```sql
SELECT preference_number, review_status, selection_priority
FROM avt_internship_faculty_reviews
WHERE submission_id = ?
ORDER BY preference_number;
```

### Check Offer State
```sql
SELECT offered_preference, status, sent_at, responded_at
FROM avt_internship_offer_tracking
WHERE submission_id = ?
ORDER BY sent_at DESC;
```

### Verify Service Working
```bash
lando drush php:eval "print_r(Drupal::service('avt_internship.multi_preference_review'));"
```

### Clear Cache
```bash
lando drush cr
```

---

## ✅ Quick Test Scenarios

### Test 1: Happy Path (5 min)
```
1. Student submits with 3 preferences
2. Faculty approves all 3
3. Dean sends 1st → Student accepts
4. ✅ Process complete, 2nd & 3rd never sent
```

### Test 2: Cascade (10 min)
```
1. Student submits with 3 preferences
2. Faculty approves all 3
3. Dean sends 1st → Student rejects
4. System auto-unlocks 2nd
5. Dean sends 2nd → Student accepts
6. ✅ Process complete, 3rd never sent
```

### Test 3: All Rejected (15 min)
```
1. Student submits with 3 preferences
2. Faculty approves all 3
3. Dean sends 1st → Student rejects
4. Dean sends 2nd → Student rejects
5. Dean sends 3rd → Student rejects
6. ✅ All exhausted, no placement
```

---

## 📊 Health Check (Run Weekly)

```sql
-- Pending reviews
SELECT COUNT(*) FROM avt_internship_faculty_reviews
WHERE review_status IS NULL OR review_status = 'pending';

-- Pending offers
SELECT COUNT(*) FROM avt_internship_offer_tracking
WHERE status = 'pending';

-- Expired offers
SELECT COUNT(*) FROM avt_internship_offer_tracking
WHERE status = 'pending' AND sent_at < NOW() - INTERVAL 7 DAY;

-- Acceptance rate
SELECT 
  offered_preference,
  ROUND(100.0 * SUM(status='accepted') / COUNT(*), 1) as rate
FROM avt_internship_offer_tracking
GROUP BY offered_preference;
```

**Healthy System:**
- Pending reviews: < 10
- Pending offers: < 5
- Expired offers: 0
- 1st preference acceptance: > 60%

---

## 🎯 Remember

**Faculty:** Each preference = separate evaluation  
**Dean SA:** Sequential offers only, no skipping  
**Students:** Respond promptly, accept = final  

---

## 📖 Full Documentation

**Complete Guide:** `MULTI_PREFERENCE_USER_GUIDE.md` (1,981 lines)  
**Testing Checklist:** `MULTI_PREFERENCE_TESTING_CHECKLIST.md`  
**Development Steps:** `DEVELOPMENT_PROCESS_STEPS.md`

---

**Version:** 1.0 | **Date:** Dec 3, 2025 | **Page:** 1 of 1
