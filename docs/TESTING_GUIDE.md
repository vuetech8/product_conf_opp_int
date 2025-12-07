# Offer Letter System - Testing Guide

## Overview
This document provides comprehensive testing procedures for the IIST Internship Offer Letter System.

---

## 🧪 Testing Checklist

### Phase 1: Foundation Testing ✅ (Completed)
- [x] Database tables created successfully
- [x] Configuration schema validated
- [x] Settings form accessible
- [x] File directories have correct permissions
- [x] Composer dependencies installed

### Phase 2: Service Layer Testing

#### DocumentGenerationService
- [ ] **Test generateOfferLetter()**
  ```php
  // Test in Drupal console or custom test script
  $service = \Drupal::service('avt_internship.document_generation');
  $result = $service->generateOfferLetter(SUBMISSION_ID);
  // Expected: PDF file created, database record inserted
  ```

- [ ] **Test generateCertificate()**
  ```php
  $result = $service->generateCertificate(SUBMISSION_ID);
  // Expected: Certificate PDF in landscape orientation
  ```

- [ ] **Test document numbering**
  ```php
  $doc1 = $service->generateOfferLetter(123);
  $doc2 = $service->generateOfferLetter(124);
  // Expected: IIST/OFFER/2025/0001, IIST/OFFER/2025/0002
  ```

- [ ] **Verify file storage**
  - Check `/web/sites/default/files/offer_letters/` directory
  - Verify file permissions (644)
  - Confirm file entity created in database

#### OfferManagementService
- [ ] **Test token generation**
  ```php
  $service = \Drupal::service('avt_internship.offer_management');
  $token_data = $service->generateOfferToken(SUBMISSION_ID, DOCUMENT_ID, 15);
  // Expected: 64-character token, expiry 15 days from now
  ```

- [ ] **Test email sending**
  - Send offer letter email
  - Verify email received with PDF attachment
  - Check acceptance link format
  - Confirm email content matches template

- [ ] **Test resend functionality**
  ```php
  $can_resend = $service->canResendOffer(SUBMISSION_ID);
  // Test various scenarios:
  // 1. Within cooldown period (should fail)
  // 2. Exceeded max resend limit (should fail)
  // 3. Already accepted (should fail)
  // 4. Valid resend request (should succeed)
  ```

- [ ] **Test accept/reject workflow**
  ```php
  // Test acceptance
  $result = $service->acceptOffer(TOKEN);
  // Verify: status updated, timestamp recorded, IP logged
  
  // Test rejection
  $result = $service->rejectOffer(TOKEN, "Found another opportunity");
  // Verify: status updated, reason saved
  ```

- [ ] **Test token validation**
  - Valid token → should pass
  - Expired token → should fail with grace period check
  - Already used token → should fail
  - Invalid token → should fail

### Phase 3: Controller Testing

#### DocumentGenerationController
- [ ] **Test route access**
  - `/admin/internship/generate-offer/{sid}` (dean_sa, faculty)
  - `/admin/internship/send-offer/{sid}` (dean_sa, faculty)
  - `/admin/internship/download-offer/{sid}` (dean_sa, faculty)
  - `/admin/internship/preview-offer/{sid}` (dean_sa, faculty)

- [ ] **Test actions**
  - Generate → PDF created, success message
  - Send → Email sent, token created
  - Download → PDF downloads correctly
  - Preview → PDF opens in browser

- [ ] **Test error handling**
  - Non-existent submission ID
  - Missing document
  - Permission denied

#### OfferAcceptanceController
- [ ] **Test student routes**
  - `/internship/offer/accept/{token}` (public)
  - `/internship/offer/download/{token}` (public)
  - `/internship/offer/thank-you` (public)

- [ ] **Test scenarios**
  - Valid token → show acceptance page
  - Expired token → show error page
  - Already accepted → show error page
  - Invalid token → show error page

- [ ] **Test AJAX endpoints**
  ```javascript
  // Test accept endpoint
  POST /internship/offer/accept
  Body: { token: "..." }
  Expected: { success: true, redirect_url: "..." }
  
  // Test reject endpoint
  POST /internship/offer/reject
  Body: { token: "...", reason: "..." }
  Expected: { success: true, redirect_url: "..." }
  ```

### Phase 4: Frontend Testing

#### Templates
- [ ] **offer-acceptance-page.html.twig**
  - All variables render correctly
  - Buttons functional
  - Modals open/close properly
  - PDF download/preview links work
  - Responsive on mobile devices

- [ ] **offer-manager.html.twig**
  - Student info displays correctly
  - Document status accurate
  - Offer status badge reflects current state
  - Quick actions work
  - Resend modal opens and validates

- [ ] **offer-error.html.twig**
  - Different error states display correctly
  - Contact information visible
  - Links functional

- [ ] **offer-thank-you.html.twig**
  - Acceptance confirmation shows next steps
  - Rejection confirmation is graceful
  - Links work correctly

#### JavaScript
- [ ] **offer-acceptance.js**
  - Modal open/close functionality
  - AJAX accept/reject requests
  - Error handling
  - Loading indicators

- [ ] **offer-manager.js**
  - Auto-refresh status (30s interval)
  - Copy token to clipboard
  - Confirmation prompts

- [ ] **resend-modal.js**
  - Form validation
  - Submit handling
  - Confirmation prompts

#### CSS
- [ ] **Responsive design**
  - Desktop (1920x1080)
  - Tablet (768x1024)
  - Mobile (375x667)
  - Print styles

- [ ] **Cross-browser compatibility**
  - Chrome/Edge
  - Firefox
  - Safari
  - Mobile browsers

### Phase 5: Email System Testing

#### Email Templates
- [ ] **offer_letter**
  - Subject line correct
  - Student name personalized
  - Acceptance link works
  - PDF attachment included
  - Expiry date visible
  - IIST branding present

- [ ] **offer_reminder**
  - Sent at configured intervals (1,2,3,5,7 days)
  - Days remaining calculated correctly
  - Urgency tone appropriate
  - Link still valid

- [ ] **offer_notification**
  - Admin receives notification on accept
  - Admin receives notification on reject
  - Rejection reason included
  - Student details present

#### Email Delivery
- [ ] Test SMTP configuration
- [ ] Verify email queue processing
- [ ] Check spam folder handling
- [ ] Test with various email providers (Gmail, Outlook, Yahoo)

### Phase 6: Automation Testing

#### Cron Job
- [ ] **Manual cron execution**
  ```bash
  lando drush cron
  # Or manually trigger:
  # \Drupal::service('cron')->run();
  ```

- [ ] **Test reminder emails**
  - Create test offer expiring in 3 days
  - Wait for cron run
  - Verify reminder sent

- [ ] **Test auto-expiry**
  - Create test offer with past expiry date
  - Run cron
  - Verify status changed to "expired"

- [ ] **Test grace period**
  - Offer expired but within grace period
  - Should still be accessible
  - After grace period, should be blocked

- [ ] **Verify cron frequency**
  - Default: 6 hours
  - Check state variable: `avt_internship_offer_cron_last_run`
  - Ensure not running too frequently

### Phase 7: Security Testing

#### Token Security
- [ ] Token length configurable (32, 64, 128 chars)
- [ ] Tokens cryptographically random
- [ ] No token reuse after invalidation
- [ ] Token expiry enforced
- [ ] Grace period optional and configurable

#### Access Control
- [ ] Anonymous users cannot access admin routes
- [ ] Faculty cannot access dean-only routes
- [ ] Students cannot access admin functions
- [ ] Token-based routes accessible to public
- [ ] CSRF protection on forms

#### Input Validation
- [ ] XSS prevention in all inputs
- [ ] SQL injection prevention (using database abstraction)
- [ ] File upload validation (PDFs only)
- [ ] Email validation
- [ ] URL validation

#### Rate Limiting
- [ ] Resend cooldown enforced (60 min default)
- [ ] Max resend limit enforced (3 times default)
- [ ] No spam protection on acceptance endpoints

### Phase 8: Performance Testing

#### Load Testing
- [ ] Generate 100 offer letters simultaneously
- [ ] Send 100 emails in batch
- [ ] Handle 50 concurrent acceptance requests
- [ ] Database query optimization

#### File System
- [ ] Check disk space usage
- [ ] Verify file cleanup procedures
- [ ] Test large PDF generation (10+ pages)

### Phase 9: Integration Testing

#### Webform Integration
- [ ] Offer generated from webform submission
- [ ] Submission data correctly populated in PDF
- [ ] Faculty name resolved from user ID
- [ ] Programme and institution data accurate

#### User System Integration
- [ ] Current user tracked for "generated_by"
- [ ] Permissions checked correctly
- [ ] Role-based access working

#### Configuration System
- [ ] Settings form saves correctly
- [ ] Configuration changes reflected in behavior
- [ ] Default values applied on install

### Phase 10: Edge Cases & Error Scenarios

- [ ] **Missing submission data**
  - Generate offer with incomplete submission
  - Expected: Graceful handling with defaults or error

- [ ] **Duplicate generation**
  - Generate offer letter twice for same submission
  - Expected: New document created, no conflicts

- [ ] **Concurrent acceptance attempts**
  - Two users try to accept same offer simultaneously
  - Expected: First succeeds, second gets error

- [ ] **Token manipulation**
  - Try modified token
  - Try token from different submission
  - Expected: All fail validation

- [ ] **Email failures**
  - SMTP server down
  - Invalid email address
  - Expected: Graceful error handling, logged

- [ ] **File system errors**
  - Directory not writable
  - Disk full
  - Expected: Clear error messages

---

## 🐛 Known Issues & Limitations

### Current Limitations
1. No batch processing UI for multiple offers
2. PDF customization limited to configuration
3. Email attachments may be blocked by some providers
4. Cron frequency minimum is 6 hours

### Future Enhancements
1. Batch offer generation and sending
2. Custom PDF templates (theme-based)
3. SMS notifications option
4. Analytics dashboard
5. Offer comparison tool for students with multiple offers

---

## 📊 Test Results Log

### Test Execution Date: _____________
### Tester Name: _____________

| Test Category | Status | Notes |
|--------------|--------|-------|
| Database Setup | ⬜ Pass ⬜ Fail | |
| Service Layer | ⬜ Pass ⬜ Fail | |
| Controllers | ⬜ Pass ⬜ Fail | |
| Frontend/UI | ⬜ Pass ⬜ Fail | |
| Email System | ⬜ Pass ⬜ Fail | |
| Automation | ⬜ Pass ⬜ Fail | |
| Security | ⬜ Pass ⬜ Fail | |
| Performance | ⬜ Pass ⬜ Fail | |
| Integration | ⬜ Pass ⬜ Fail | |

### Critical Bugs Found:
1. ___________________________________________
2. ___________________________________________
3. ___________________________________________

### Recommendations:
- ___________________________________________
- ___________________________________________
- ___________________________________________

---

## 🚀 Go-Live Checklist

Before deploying to production:

- [ ] All tests passed
- [ ] Configuration reviewed and approved
- [ ] Email templates tested with real recipients
- [ ] SMTP credentials configured
- [ ] File directories have correct permissions
- [ ] Cron job scheduled
- [ ] Backup procedures in place
- [ ] Rollback plan documented
- [ ] User training completed
- [ ] Documentation finalized

---

**Last Updated:** November 24, 2025  
**Version:** 1.0
