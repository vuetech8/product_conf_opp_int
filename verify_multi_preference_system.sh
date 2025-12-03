#!/bin/bash

###############################################################################
# Multi-Preference System - Automated Verification Script
# 
# Purpose: Verify all components of the multi-preference system are working
# Usage: ./verify_multi_preference_system.sh
# Requirements: Lando environment running
###############################################################################

# Colors for output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Counters
PASS=0
FAIL=0
WARN=0

echo "╔════════════════════════════════════════════════════════════════╗"
echo "║   Multi-Preference System Verification                         ║"
echo "║   IIST Summer Internship Program                               ║"
echo "╚════════════════════════════════════════════════════════════════╝"
echo ""

###############################################################################
# Test 1: Services Registration
###############################################################################

echo -e "${BLUE}[Test 1/10]${NC} Checking Services Registration..."

# Check MultiPreferenceReviewService
if lando drush php:eval "try { \Drupal::service('avt_internship.multi_preference_review'); echo 'OK'; } catch (\Exception \$e) { echo 'FAIL'; }" | grep -q "OK"; then
    echo -e "  ${GREEN}✓${NC} MultiPreferenceReviewService registered"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} MultiPreferenceReviewService NOT found"
    ((FAIL++))
fi

# Check OfferManagementService
if lando drush php:eval "try { \Drupal::service('avt_internship.offer_management'); echo 'OK'; } catch (\Exception \$e) { echo 'FAIL'; }" | grep -q "OK"; then
    echo -e "  ${GREEN}✓${NC} OfferManagementService registered"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} OfferManagementService NOT found"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 2: Database Tables
###############################################################################

echo -e "${BLUE}[Test 2/10]${NC} Checking Database Tables..."

# Check avt_internship_faculty_reviews
if lando drush sqlq "SHOW TABLES LIKE 'avt_internship_faculty_reviews';" | grep -q "avt_internship_faculty_reviews"; then
    echo -e "  ${GREEN}✓${NC} Table 'avt_internship_faculty_reviews' exists"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} Table 'avt_internship_faculty_reviews' MISSING"
    ((FAIL++))
fi

# Check avt_internship_offer_tracking
if lando drush sqlq "SHOW TABLES LIKE 'avt_internship_offer_tracking';" | grep -q "avt_internship_offer_tracking"; then
    echo -e "  ${GREEN}✓${NC} Table 'avt_internship_offer_tracking' exists"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} Table 'avt_internship_offer_tracking' MISSING"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 3: Database Columns
###############################################################################

echo -e "${BLUE}[Test 3/10]${NC} Checking Database Columns..."

# Check faculty_reviews columns
EXPECTED_COLS=("id" "submission_id" "faculty_uid" "preference_number" "topic_id" "review_status" "selection_priority" "faculty_comments" "reviewed_at" "created_at")
for col in "${EXPECTED_COLS[@]}"; do
    if lando drush sqlq "DESCRIBE avt_internship_faculty_reviews $col;" &>/dev/null; then
        echo -e "  ${GREEN}✓${NC} Column '$col' exists in faculty_reviews"
        ((PASS++))
    else
        echo -e "  ${RED}✗${NC} Column '$col' MISSING in faculty_reviews"
        ((FAIL++))
    fi
done

# Check offer_tracking new columns
NEW_COLS=("offered_preference" "offered_topic_id" "offered_faculty_uid" "can_fallback_to_next" "previous_offer_id")
for col in "${NEW_COLS[@]}"; do
    if lando drush sqlq "DESCRIBE avt_internship_offer_tracking $col;" &>/dev/null; then
        echo -e "  ${GREEN}✓${NC} Column '$col' exists in offer_tracking"
        ((PASS++))
    else
        echo -e "  ${RED}✗${NC} Column '$col' MISSING in offer_tracking"
        ((FAIL++))
    fi
done

echo ""

###############################################################################
# Test 4: Service Methods
###############################################################################

echo -e "${BLUE}[Test 4/10]${NC} Checking Service Methods..."

# MultiPreferenceReviewService methods
MULTI_METHODS=("getFacultyPreferences" "saveFacultyReview" "getSubmissionReviews" "getBestReviewForPreference" "getAllReviewsForPreference")
for method in "${MULTI_METHODS[@]}"; do
    if lando drush php:eval "\$s = \Drupal::service('avt_internship.multi_preference_review'); echo method_exists(\$s, '$method') ? 'OK' : 'FAIL';" | grep -q "OK"; then
        echo -e "  ${GREEN}✓${NC} Method '$method()' exists"
        ((PASS++))
    else
        echo -e "  ${RED}✗${NC} Method '$method()' MISSING"
        ((FAIL++))
    fi
done

# OfferManagementService methods
OFFER_METHODS=("getOfferState" "sendOfferForPreference" "handleOfferRejectionWithFallback")
for method in "${OFFER_METHODS[@]}"; do
    if lando drush php:eval "\$s = \Drupal::service('avt_internship.offer_management'); echo method_exists(\$s, '$method') ? 'OK' : 'FAIL';" | grep -q "OK"; then
        echo -e "  ${GREEN}✓${NC} Method '$method()' exists"
        ((PASS++))
    else
        echo -e "  ${RED}✗${NC} Method '$method()' MISSING"
        ((FAIL++))
    fi
done

echo ""

###############################################################################
# Test 5: Routes
###############################################################################

echo -e "${BLUE}[Test 5/10]${NC} Checking Routes..."

# Check send_offer_preference route
if lando drush route:get avt_internship.send_offer_preference &>/dev/null; then
    echo -e "  ${GREEN}✓${NC} Route 'avt_internship.send_offer_preference' registered"
    ((PASS++))
    
    # Verify route path
    ROUTE_PATH=$(lando drush php:eval "echo \Drupal::service('router.route_provider')->getRouteByName('avt_internship.send_offer_preference')->getPath();")
    if [[ "$ROUTE_PATH" == "/dean/send-offer/{submission_id}/preference/{preference_number}" ]]; then
        echo -e "  ${GREEN}✓${NC} Route path correct: $ROUTE_PATH"
        ((PASS++))
    else
        echo -e "  ${YELLOW}⚠${NC} Route path unexpected: $ROUTE_PATH"
        ((WARN++))
    fi
else
    echo -e "  ${RED}✗${NC} Route 'avt_internship.send_offer_preference' NOT found"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 6: Libraries
###############################################################################

echo -e "${BLUE}[Test 6/10]${NC} Checking Libraries..."

# Check if multi-preference-review library defined
if grep -q "multi-preference-review:" web/modules/custom/avt_internship/avt_internship.libraries.yml 2>/dev/null; then
    echo -e "  ${GREEN}✓${NC} Library 'multi-preference-review' defined"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} Library 'multi-preference-review' NOT defined"
    ((FAIL++))
fi

# Check if CSS file exists
if [ -f "web/modules/custom/avt_internship/css/multi-preference-review.css" ]; then
    echo -e "  ${GREEN}✓${NC} CSS file 'multi-preference-review.css' exists"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} CSS file 'multi-preference-review.css' MISSING"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 7: PHP Classes
###############################################################################

echo -e "${BLUE}[Test 7/10]${NC} Checking PHP Classes..."

# Check MultiPreferenceReviewService.php
if [ -f "web/modules/custom/avt_internship/src/Service/MultiPreferenceReviewService.php" ]; then
    echo -e "  ${GREEN}✓${NC} MultiPreferenceReviewService.php exists"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} MultiPreferenceReviewService.php MISSING"
    ((FAIL++))
fi

# Check FacultyReviewForm.php
if [ -f "web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php" ]; then
    echo -e "  ${GREEN}✓${NC} FacultyReviewForm.php exists"
    ((PASS++))
    
    # Check if buildMultiPreferenceReview method exists
    if grep -q "buildMultiPreferenceReview" web/modules/custom/avt_internship/src/Form/FacultyReviewForm.php; then
        echo -e "  ${GREEN}✓${NC} Method 'buildMultiPreferenceReview()' found in FacultyReviewForm"
        ((PASS++))
    else
        echo -e "  ${RED}✗${NC} Method 'buildMultiPreferenceReview()' NOT found"
        ((FAIL++))
    fi
else
    echo -e "  ${RED}✗${NC} FacultyReviewForm.php MISSING"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 8: Data Integrity
###############################################################################

echo -e "${BLUE}[Test 8/10]${NC} Checking Data Integrity..."

# Check for orphaned reviews
ORPHANED=$(lando drush sqlq "SELECT COUNT(*) FROM avt_internship_faculty_reviews fr LEFT JOIN webform_submission ws ON fr.submission_id = ws.sid WHERE ws.sid IS NULL;" 2>/dev/null)
if [ "$ORPHANED" -eq 0 ]; then
    echo -e "  ${GREEN}✓${NC} No orphaned reviews (all linked to submissions)"
    ((PASS++))
else
    echo -e "  ${YELLOW}⚠${NC} Found $ORPHANED orphaned reviews (submissions deleted?)"
    ((WARN++))
fi

# Check for invalid preference numbers
INVALID_PREFS=$(lando drush sqlq "SELECT COUNT(*) FROM avt_internship_faculty_reviews WHERE preference_number NOT IN (1,2,3);" 2>/dev/null)
if [ "$INVALID_PREFS" -eq 0 ]; then
    echo -e "  ${GREEN}✓${NC} All preference numbers valid (1, 2, or 3)"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} Found $INVALID_PREFS invalid preference numbers"
    ((FAIL++))
fi

# Check for priority validation
INVALID_PRIORITY=$(lando drush sqlq "SELECT COUNT(*) FROM avt_internship_faculty_reviews WHERE review_status='approved' AND (selection_priority < 1 OR selection_priority > 10);" 2>/dev/null)
if [ "$INVALID_PRIORITY" -eq 0 ]; then
    echo -e "  ${GREEN}✓${NC} All priorities within valid range (1-10)"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} Found $INVALID_PRIORITY invalid priorities"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 9: System State
###############################################################################

echo -e "${BLUE}[Test 9/10]${NC} Checking System State..."

# Check pending reviews
PENDING_REVIEWS=$(lando drush sqlq "SELECT COUNT(*) FROM avt_internship_faculty_reviews WHERE review_status IS NULL OR review_status = 'pending';" 2>/dev/null)
echo -e "  ${BLUE}ℹ${NC} Pending reviews: $PENDING_REVIEWS"
if [ "$PENDING_REVIEWS" -lt 10 ]; then
    ((PASS++))
else
    echo -e "  ${YELLOW}⚠${NC} High number of pending reviews ($PENDING_REVIEWS)"
    ((WARN++))
fi

# Check pending offers
PENDING_OFFERS=$(lando drush sqlq "SELECT COUNT(*) FROM avt_internship_offer_tracking WHERE status = 'pending';" 2>/dev/null)
echo -e "  ${BLUE}ℹ${NC} Pending offers: $PENDING_OFFERS"
if [ "$PENDING_OFFERS" -lt 5 ]; then
    ((PASS++))
else
    echo -e "  ${YELLOW}⚠${NC} High number of pending offers ($PENDING_OFFERS)"
    ((WARN++))
fi

# Check expired offers
EXPIRED_OFFERS=$(lando drush sqlq "SELECT COUNT(*) FROM avt_internship_offer_tracking WHERE status = 'pending' AND sent_at < NOW() - INTERVAL 7 DAY;" 2>/dev/null)
if [ "$EXPIRED_OFFERS" -eq 0 ]; then
    echo -e "  ${GREEN}✓${NC} No expired offers pending"
    ((PASS++))
else
    echo -e "  ${RED}✗${NC} Found $EXPIRED_OFFERS expired offers (should auto-reject)"
    ((FAIL++))
fi

echo ""

###############################################################################
# Test 10: Documentation
###############################################################################

echo -e "${BLUE}[Test 10/10]${NC} Checking Documentation..."

DOCS=("MULTI_PREFERENCE_USER_GUIDE.md" "MULTI_PREFERENCE_TESTING_CHECKLIST.md" "MULTI_PREFERENCE_QUICK_REFERENCE.md" "DEVELOPMENT_PROCESS_STEPS.md")
for doc in "${DOCS[@]}"; do
    if [ -f "$doc" ]; then
        echo -e "  ${GREEN}✓${NC} Documentation file '$doc' exists"
        ((PASS++))
    else
        echo -e "  ${YELLOW}⚠${NC} Documentation file '$doc' MISSING"
        ((WARN++))
    fi
done

echo ""

###############################################################################
# Summary
###############################################################################

TOTAL=$((PASS + FAIL + WARN))
PASS_PERCENT=$((PASS * 100 / TOTAL))

echo "╔════════════════════════════════════════════════════════════════╗"
echo "║                      VERIFICATION SUMMARY                       ║"
echo "╚════════════════════════════════════════════════════════════════╝"
echo ""
echo -e "  ${GREEN}Passed:${NC}   $PASS"
echo -e "  ${RED}Failed:${NC}   $FAIL"
echo -e "  ${YELLOW}Warnings:${NC} $WARN"
echo "  ─────────────"
echo "  Total:    $TOTAL"
echo ""

if [ "$FAIL" -eq 0 ] && [ "$WARN" -eq 0 ]; then
    echo -e "${GREEN}╔════════════════════════════════════════════════════════════════╗${NC}"
    echo -e "${GREEN}║  ✓ ALL CHECKS PASSED - SYSTEM READY FOR TESTING               ║${NC}"
    echo -e "${GREEN}╚════════════════════════════════════════════════════════════════╝${NC}"
    exit 0
elif [ "$FAIL" -eq 0 ]; then
    echo -e "${YELLOW}╔════════════════════════════════════════════════════════════════╗${NC}"
    echo -e "${YELLOW}║  ⚠ SYSTEM OPERATIONAL WITH WARNINGS                           ║${NC}"
    echo -e "${YELLOW}║    Review warnings above before proceeding                     ║${NC}"
    echo -e "${YELLOW}╚════════════════════════════════════════════════════════════════╝${NC}"
    exit 0
else
    echo -e "${RED}╔════════════════════════════════════════════════════════════════╗${NC}"
    echo -e "${RED}║  ✗ SYSTEM NOT READY - FIX FAILURES ABOVE                       ║${NC}"
    echo -e "${RED}╚════════════════════════════════════════════════════════════════╝${NC}"
    echo ""
    echo "Suggested actions:"
    echo "  1. Review failed checks above"
    echo "  2. Run: lando drush updb (if database tables missing)"
    echo "  3. Run: lando drush cr (clear cache)"
    echo "  4. Check service registration in avt_internship.services.yml"
    echo "  5. Verify all PHP files exist in correct locations"
    echo ""
    exit 1
fi
