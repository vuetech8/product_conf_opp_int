#!/bin/bash

# Script to create required user fields for Faculty Sync module
# Run this from the project root: ./create_faculty_fields.sh

echo "=========================================="
echo "Creating User Fields for Faculty Sync"
echo "=========================================="
echo ""

cd /Users/avt/Projects/Drupal/IIST/iist_opportunity

echo "✅ Checking existing fields..."
echo ""
lando drush field:list user --filter=field_

echo ""
echo "=========================================="
echo "Creating Missing Fields..."
echo "=========================================="
echo ""

# Note: Field creation via Drush might require the field to be defined in code
# The safest way is through the UI, but here's the SQL approach for reference

echo "⚠️  IMPORTANT: Field creation is best done via the Drupal UI"
echo "Please visit: https://opportunitywebu11.lndo.site/admin/config/people/accounts/fields"
echo ""
echo "Or follow these manual SQL commands (USE WITH CAUTION):"
echo ""

cat << 'EOF'

-- Manual field creation requires:
-- 1. Field storage (shared across entities)
-- 2. Field instance (specific to user entity)
-- 3. Configuration entries

This is complex and error-prone. Use the Drupal UI instead by:

1. Go to: /admin/config/people/accounts/fields
2. Click "+ Create a new field"
3. Create these 4 fields:

   A) field_full_name
      - Type: Text (plain)
      - Max length: 255
      - Required: Yes

   B) field_department_code
      - Type: Text (plain)
      - Max length: 10
      - Required: No

   C) field_department
      - Type: Entity reference
      - Target: Taxonomy term
      - Vocabulary: department
      - Required: Yes

   D) field_staff_code
      - Type: Text (plain)
      - Max length: 20
      - Required: Yes

EOF

echo ""
echo "=========================================="
echo "Alternative: Import Field Configuration"
echo "=========================================="
echo ""
echo "If you have these fields in another site, you can:"
echo "1. Export config from that site"
echo "2. Copy the field config files to config/sync/"
echo "3. Run: lando drush cim -y"
echo ""

echo "=========================================="
echo "Verification Command"
echo "=========================================="
echo ""
echo "After creating fields via UI, run:"
echo "  lando drush field:list user | grep -E 'field_(full_name|department|staff_code)'"
echo ""

echo "Then clear cache:"
echo "  lando drush cr"
echo ""

echo "=========================================="
echo "Done! Please create fields via the UI."
echo "=========================================="
