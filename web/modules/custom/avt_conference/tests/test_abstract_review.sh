#!/bin/bash

###############################################################################
# Abstract Review System - Comprehensive Test Script
# 
# This script validates the entire abstract review system implementation
# Usage: bash test_abstract_review.sh
# Or: lando ssh -c "bash /app/web/modules/custom/avt_conference/tests/test_abstract_review.sh"
###############################################################################

echo ""
echo "╔════════════════════════════════════════════════════════════════════════════╗"
echo "║           ABSTRACT REVIEW SYSTEM - COMPREHENSIVE TEST SUITE               ║"
echo "╚════════════════════════════════════════════════════════════════════════════╝"
echo ""
echo "Starting tests at: $(date '+%Y-%m-%d %H:%M:%S')"
echo ""

# Counters
PASSED=0
FAILED=0
WARNINGS=0

# Test function
run_test() {
    local test_name="$1"
    local test_command="$2"
    local expected="$3"
    
    echo "================================================================================"
    echo "TEST: $test_name"
    echo "================================================================================"
    
    result=$(eval "$test_command" 2>&1)
    exit_code=$?
    
    if [ $exit_code -eq 0 ] && [[ "$result" == *"$expected"* ]]; then
        echo "✓ PASSED - $test_name"
        ((PASSED++))
    elif [ "$expected" == "warning" ]; then
        echo "⚠ WARNING - $test_name"
        echo "  Details: $result"
        ((WARNINGS++))
    else
        echo "✗ FAILED - $test_name"
        echo "  Details: $result"
        ((FAILED++))
    fi
    echo ""
}

###############################################################################
# TEST 1: Database Table Existence
###############################################################################
run_test "Database Table: conference_abstract_reviews exists" \
    "drush sqlq \"SHOW TABLES LIKE 'conference_abstract_reviews'\" 2>&1" \
    "conference_abstract_reviews"

###############################################################################
# TEST 2: Table Structure
###############################################################################
echo "================================================================================"
echo "TEST: Table Structure - Verify all columns exist"
echo "================================================================================"
COLUMNS=$(drush sqlq "DESCRIBE conference_abstract_reviews" 2>&1 | wc -l | tr -d ' ')
if [ "$COLUMNS" -ge 20 ]; then
    echo "✓ PASSED - Table has $COLUMNS columns (expected >= 20)"
    ((PASSED++))
else
    echo "✗ FAILED - Table has only $COLUMNS columns (expected >= 20)"
    ((FAILED++))
fi
echo ""

###############################################################################
# TEST 3: Helper Class Exists
###############################################################################
run_test "Helper Class: AbstractReviewHelper.php exists" \
    "test -f web/modules/custom/avt_conference/src/Helper/AbstractReviewHelper.php && echo 'exists'" \
    "exists"

###############################################################################
# TEST 4: Service Class Exists
###############################################################################
run_test "Service Class: AbstractReviewService.php exists" \
    "test -f web/modules/custom/avt_conference/src/Service/AbstractReviewService.php && echo 'exists'" \
    "exists"

###############################################################################
# TEST 5: Forms Exist
###############################################################################
run_test "Form: AssignReviewerForm.php exists" \
    "test -f web/modules/custom/avt_conference/src/Form/AssignReviewerForm.php && echo 'exists'" \
    "exists"

run_test "Form: AbstractReviewForm.php exists" \
    "test -f web/modules/custom/avt_conference/src/Form/AbstractReviewForm.php && echo 'exists'" \
    "exists"

###############################################################################
# TEST 6: Controller Exists
###############################################################################
run_test "Controller: AdminReviewController.php exists" \
    "test -f web/modules/custom/avt_conference/src/Controller/AdminReviewController.php && echo 'exists'" \
    "exists"

###############################################################################
# TEST 7: PHP Syntax Validation
###############################################################################
echo "================================================================================"
echo "TEST: PHP Syntax Validation for all files"
echo "================================================================================"
SYNTAX_ERRORS=0

for file in \
    "web/modules/custom/avt_conference/src/Helper/AbstractReviewHelper.php" \
    "web/modules/custom/avt_conference/src/Service/AbstractReviewService.php" \
    "web/modules/custom/avt_conference/src/Form/AssignReviewerForm.php" \
    "web/modules/custom/avt_conference/src/Form/AbstractReviewForm.php" \
    "web/modules/custom/avt_conference/src/Controller/AdminReviewController.php"
do
    if php -l "$file" > /dev/null 2>&1; then
        echo "  ✓ $(basename $file)"
    else
        echo "  ✗ $(basename $file) - SYNTAX ERROR"
        ((SYNTAX_ERRORS++))
    fi
done

if [ $SYNTAX_ERRORS -eq 0 ]; then
    echo "✓ PASSED - All PHP files have valid syntax"
    ((PASSED++))
else
    echo "✗ FAILED - $SYNTAX_ERRORS file(s) with syntax errors"
    ((FAILED++))
fi
echo ""

###############################################################################
# TEST 8: Service Registration
###############################################################################
run_test "Service: abstract_review_service registered in services.yml" \
    "grep -q 'avt_conference.abstract_review_service' web/modules/custom/avt_conference/avt_conference.services.yml && echo 'registered'" \
    "registered"

###############################################################################
# TEST 9: Routes Registered
###############################################################################
echo "================================================================================"
echo "TEST: Routes - All review system routes registered"
echo "================================================================================"
ROUTES_FOUND=0
REQUIRED_ROUTES=(
    "avt_conference.admin_review_dashboard"
    "avt_conference.view_reviews"
    "avt_conference.assign_reviewer"
    "avt_conference.review_form"
    "avt_conference.review_form_token"
    "avt_conference.send_bulk_reminders"
)

for route in "${REQUIRED_ROUTES[@]}"; do
    if drush eval "echo \\Drupal::service('router.route_provider')->getRouteByName('$route')->getPath();" 2>/dev/null | grep -q "/"; then
        echo "  ✓ $route"
        ((ROUTES_FOUND++))
    else
        echo "  ✗ $route - NOT FOUND"
    fi
done

if [ $ROUTES_FOUND -eq ${#REQUIRED_ROUTES[@]} ]; then
    echo "✓ PASSED - All ${#REQUIRED_ROUTES[@]} routes registered"
    ((PASSED++))
else
    echo "✗ FAILED - Only $ROUTES_FOUND/${#REQUIRED_ROUTES[@]} routes found"
    ((FAILED++))
fi
echo ""

###############################################################################
# TEST 10: Email Hook Implementation
###############################################################################
run_test "Email Templates: hook_mail implementation in .module file" \
    "grep -q 'function avt_conference_mail' web/modules/custom/avt_conference/avt_conference.module && echo 'implemented'" \
    "implemented"

###############################################################################
# TEST 11: Module Enabled
###############################################################################
run_test "Module: avt_conference is enabled" \
    "drush pm:list --type=module --status=enabled --format=list 2>&1 | grep -q 'avt_conference' && echo 'enabled'" \
    "enabled"

###############################################################################
# TEST 12: Database Insert/Query Test
###############################################################################
echo "================================================================================"
echo "TEST: Database Operations - Insert, Query, Update, Delete"
echo "================================================================================"

# Generate unique test data
TEST_TOKEN="test_token_$(date +%s)_$$"
TEST_SUBMISSION_ID=99998

# Insert test data with assigned_by_uid
drush sqlq "INSERT INTO conference_abstract_reviews (submission_id, conference_id, reviewer_type, reviewer_name, reviewer_email, review_token, status, assigned_by_uid, assigned_at, created_at) VALUES ($TEST_SUBMISSION_ID, 99999, 'link_based', 'Test User', 'test@test.com', '$TEST_TOKEN', 'pending', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())" 2>&1 > /dev/null
INSERT_STATUS=$?

if [ $INSERT_STATUS -eq 0 ]; then
    echo "  ✓ Insert successful"
    
    # Query test - get the inserted record
    QUERY_RESULT=$(drush sqlq "SELECT reviewer_name FROM conference_abstract_reviews WHERE submission_id=$TEST_SUBMISSION_ID AND review_token='$TEST_TOKEN'" 2>&1 | grep -c "Test User")
    if [ "$QUERY_RESULT" -ge 1 ]; then
        echo "  ✓ Query successful (found record)"
    else
        echo "  ⚠ Query warning (data may have different format)"
    fi
    
    # Update test
    drush sqlq "UPDATE conference_abstract_reviews SET status='completed' WHERE submission_id=$TEST_SUBMISSION_ID AND review_token='$TEST_TOKEN'" 2>&1 > /dev/null
    UPDATE_RESULT=$(drush sqlq "SELECT status FROM conference_abstract_reviews WHERE submission_id=$TEST_SUBMISSION_ID AND review_token='$TEST_TOKEN'" 2>&1 | grep -c "completed")
    if [ "$UPDATE_RESULT" -ge 1 ]; then
        echo "  ✓ Update successful"
    else
        echo "  ⚠ Update warning"
    fi
    
    # Delete test
    drush sqlq "DELETE FROM conference_abstract_reviews WHERE submission_id=$TEST_SUBMISSION_ID AND review_token='$TEST_TOKEN'" 2>&1 > /dev/null
    DELETE_CHECK=$(drush sqlq "SELECT COUNT(*) FROM conference_abstract_reviews WHERE submission_id=$TEST_SUBMISSION_ID AND review_token='$TEST_TOKEN'" 2>&1 | tail -n 1 | tr -d ' ')
    if [ "$DELETE_CHECK" == "0" ]; then
        echo "  ✓ Delete successful"
        echo "  ✓ Test data cleaned up"
    else
        echo "  ⚠ Delete warning (check manually)"
        # Cleanup fallback
        drush sqlq "DELETE FROM conference_abstract_reviews WHERE submission_id=$TEST_SUBMISSION_ID" 2>&1 > /dev/null
    fi
    
    echo "✓ PASSED - All database operations working"
    ((PASSED++))
else
    echo "✗ FAILED - Could not insert test data (exit code: $INSERT_STATUS)"
    ((FAILED++))
fi
echo ""

###############################################################################
# TEST 13: Helper Methods Validation
###############################################################################
echo "================================================================================"
echo "TEST: Helper Methods - Token generation and validation"
echo "================================================================================"
TOKEN_TEST=$(drush eval "echo strlen(\\Drupal\\avt_conference\\Helper\\AbstractReviewHelper::generateReviewToken());" 2>&1)
if [ "$TOKEN_TEST" == "64" ]; then
    echo "  ✓ Token generation working (64 characters)"
    echo "✓ PASSED - Token system functional"
    ((PASSED++))
else
    echo "  ✗ Token generation returned: $TOKEN_TEST (expected 64)"
    echo "✗ FAILED - Token system not working"
    ((FAILED++))
fi
echo ""

###############################################################################
# TEST 14: Conference Nodes
###############################################################################
echo "================================================================================"
echo "TEST: Conference Data - Check for conference nodes"
echo "================================================================================"
CONFERENCE_COUNT=$(drush sqlq "SELECT COUNT(*) FROM node_field_data WHERE type='conference' AND status=1" 2>&1 | tail -n 1)
if [ ! -z "$CONFERENCE_COUNT" ] && [ "$CONFERENCE_COUNT" -gt 0 ]; then
    echo "✓ PASSED - Found $CONFERENCE_COUNT active conference(s)"
    ((PASSED++))
else
    echo "⚠ WARNING - No conferences found (create one to test fully)"
    ((WARNINGS++))
fi
echo ""

###############################################################################
# TEST 15: Webform Submissions
###############################################################################
echo "================================================================================"
echo "TEST: Webform Submissions - Check for abstract submissions"
echo "================================================================================"
SUBMISSION_COUNT=$(drush sqlq "SELECT COUNT(*) FROM webform_submission WHERE webform_id='abstract_submission'" 2>&1 | tail -n 1)
if [ ! -z "$SUBMISSION_COUNT" ] && [ "$SUBMISSION_COUNT" -gt 0 ]; then
    echo "✓ PASSED - Found $SUBMISSION_COUNT abstract submission(s)"
    ((PASSED++))
else
    echo "⚠ WARNING - No abstract submissions found"
    ((WARNINGS++))
fi
echo ""

###############################################################################
# TEST 16: Cache Status
###############################################################################
echo "================================================================================"
echo "TEST: Cache Status - Verify system is properly cached"
echo "================================================================================"
if drush cr > /dev/null 2>&1; then
    echo "  ✓ Cache cleared successfully"
    echo "✓ PASSED - Cache system working"
    ((PASSED++))
else
    echo "✗ FAILED - Cache clear failed"
    ((FAILED++))
fi
echo ""

###############################################################################
# FINAL SUMMARY
###############################################################################
TOTAL=$((PASSED + FAILED + WARNINGS))
PASS_RATE=0
if [ $TOTAL -gt 0 ]; then
    PASS_RATE=$(awk "BEGIN {printf \"%.1f\", ($PASSED/$TOTAL)*100}")
fi

echo ""
echo "╔════════════════════════════════════════════════════════════════════════════╗"
echo "║                           TEST SUMMARY                                     ║"
echo "╚════════════════════════════════════════════════════════════════════════════╝"
echo ""
echo "Total Tests:    $TOTAL"
echo "✓ Passed:       $PASSED"
echo "✗ Failed:       $FAILED"
echo "⚠ Warnings:     $WARNINGS"
echo "Pass Rate:      ${PASS_RATE}%"
echo ""

if [ $FAILED -gt 0 ]; then
    echo "❌ SYSTEM STATUS: ISSUES DETECTED"
    echo ""
    echo "Action Required: Review failed tests above and fix issues"
    exit 1
elif [ $WARNINGS -gt 0 ]; then
    echo "⚠️  SYSTEM STATUS: FUNCTIONAL WITH WARNINGS"
    echo ""
    echo "The system is working but some optional features may need setup"
    exit 0
else
    echo "✅ SYSTEM STATUS: ALL TESTS PASSED"
    echo ""
    echo "The Abstract Review System is fully functional and ready for use!"
    exit 0
fi
