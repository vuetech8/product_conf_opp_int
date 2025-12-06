#!/bin/bash

# Conference Admin Webform Permissions Setup Script
# This script configures the Conference Admin role with proper webform management permissions

echo "🔧 Setting up Conference Admin Webform Permissions..."
echo ""

# Navigate to the Drupal root
cd "$(dirname "$0")" || exit 1

# Determine if we should use lando or direct drush
if command -v lando &> /dev/null && [ -f ".lando.yml" ]; then
    DRUSH="lando drush"
    echo "✨ Using Lando environment"
else
    DRUSH="./vendor/bin/drush"
    echo "🔧 Using direct Drush"
fi

# Clear cache first
echo "📦 Clearing cache..."
$DRUSH cr

# Run update hooks
echo "⬆️  Running update hooks..."
$DRUSH updb -y

# Grant admin access permissions
echo "✅ Granting admin access permissions..."
$DRUSH role:perm:add conference_admin 'access administration pages' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access toolbar' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'view the administration theme' 2>/dev/null || echo "  - Permission already exists"

# Grant conference-specific permissions
echo "✅ Granting conference-specific permissions..."
$DRUSH role:perm:add conference_admin 'access conference admin dashboard' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'manage assigned conference webforms' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'view assigned conference submissions' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'edit assigned conference submissions' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'delete assigned conference submissions' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access webform submissions' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'manage webform submissions' 2>/dev/null || echo "  - Permission already exists"

# Grant core Drupal webform permissions
echo "✅ Granting core webform permissions..."
$DRUSH role:perm:add conference_admin 'administer webform' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'administer webform element access' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'administer webform submission' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access any webform configuration' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access webform overview' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access webform submission user' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access webform help' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'create webform' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'edit own webform' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'edit any webform' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'delete own webform' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'delete any webform' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'view any webform submission' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'view own webform submission' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'edit any webform submission' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'edit own webform submission' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'delete any webform submission' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'delete own webform submission' 2>/dev/null || echo "  - Permission already exists"

# Grant content permissions
echo "✅ Granting content management permissions..."
$DRUSH role:perm:add conference_admin 'access content overview' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access content' 2>/dev/null || echo "  - Permission already exists"
$DRUSH role:perm:add conference_admin 'access user profiles' 2>/dev/null || echo "  - Permission already exists"

# Clear cache again
echo "📦 Clearing cache again..."
$DRUSH cr

echo ""
echo "✅ Setup complete!"
echo ""
echo "📝 Next steps:"
echo "1. Ensure the 'field_assigned_conference_admins' field exists on Conference content type"
echo "2. Assign conference admins to conferences via this field"
echo "3. Conference admins can now access /admin/structure/webform"
echo "4. When creating webforms, use the 'Conference Assignment' dropdown in Settings"
echo ""
echo "📖 For more information, see: CONFERENCE_ADMIN_WEBFORM_MANAGEMENT.md"
