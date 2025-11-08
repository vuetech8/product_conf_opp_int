# Conference Guide & Documentation Module

A portable, self-contained documentation module for Conference Management Systems. This module includes complete user guides, setup instructions, and navigation help that can be copied to any conference project.

## Features

- **📖 Complete User Guide** - Comprehensive documentation for all system features
- **⚙️ Setup Instructions** - Step-by-step installation and configuration guide
- **🧭 Navigation Help** - Learn how to navigate the system efficiently
- **✨ Features Overview** - Explore all available features
- **🔧 Troubleshooting** - Common issues and solutions
- **🎯 Quick Navigation** - Fast access to all guide sections
- **📱 Mobile Responsive** - Works on all devices
- **🔄 Portable Design** - Copy to any project without modifications

## Installation

### Method 1: Copy Module
```bash
# Copy the entire module folder
cp -r conference_guide /path/to/your/drupal/web/modules/custom/

# Enable the module
drush en conference_guide -y

# Clear cache
drush cr
```

### Method 2: Fresh Installation
1. Copy `conference_guide` folder to `web/modules/custom/`
2. Enable via Drush: `drush en conference_guide -y`
3. Or enable via UI: `/admin/modules`
4. Access guide at: `/admin/conference/guide`

## Usage

### Access Points

- **Main Overview**: `/admin/conference/guide`
- **User Guide**: `/admin/conference/guide/user-guide`
- **Setup Instructions**: `/admin/conference/guide/setup`
- **Navigation Help**: `/admin/conference/guide/navigation`
- **Features**: `/admin/conference/guide/features`
- **Troubleshooting**: `/admin/conference/guide/troubleshooting`

### Integration with Conference System

The module automatically integrates with `conference_system` module if available:
- Appears in Conference Management menu
- Provides context-aware documentation
- Links to relevant conference pages

### Standalone Usage

Can also work independently without `conference_system`:
- All routes still accessible
- Documentation remains complete
- Menu items work standalone

## Structure

```
conference_guide/
├── conference_guide.info.yml          # Module definition
├── conference_guide.routing.yml       # All routes
├── conference_guide.links.menu.yml    # Menu integration
├── conference_guide.libraries.yml     # CSS/JS assets
├── README.md                          # This file
├── INSTALLATION.md                    # Detailed install guide
├── src/
│   └── Controller/
│       └── ConferenceGuideController.php  # All documentation
├── css/
│   └── conference-guide.css          # Styling
└── js/
    └── conference-guide.js           # Interactivity
```

## Customization

### Update Documentation

Edit `/src/Controller/ConferenceGuideController.php`:
- Modify section methods (`getOverviewSection()`, etc.)
- Add new sections
- Update screenshots or examples
- Change navigation structure

### Modify Styling

Edit `/css/conference-guide.css`:
- Change colors and themes
- Adjust layout
- Add custom styles
- Make responsive adjustments

### Add New Pages

1. Add route in `conference_guide.routing.yml`
2. Add menu item in `conference_guide.links.menu.yml`
3. Add method in `ConferenceGuideController.php`
4. Clear cache: `drush cr`

## Portability

This module is designed to be **100% portable**:

✅ **Self-Contained** - All documentation in one module
✅ **No External Dependencies** - Only requires Drupal core
✅ **Project-Agnostic** - Works with any conference system
✅ **Easy to Copy** - Just copy the folder
✅ **Version Independent** - Works with Drupal 10/11
✅ **Complete Documentation** - Everything included

### Copy to New Project

```bash
# From source project
cd /source/drupal/web/modules/custom
tar -czf conference_guide.tar.gz conference_guide/

# To new project
cd /new/drupal/web/modules/custom
tar -xzf conference_guide.tar.gz
drush en conference_guide -y
drush cr
```

## Configuration

No configuration required! The module works out of the box.

Optional: Adjust menu integration in `conference_guide.links.menu.yml` to match your project structure.

## Requirements

- Drupal 10.0.0 or higher
- PHP 8.0 or higher
- No additional modules required

## Permissions

Uses standard Drupal permission: `access content`
- All authenticated users can access guides
- Customize in `/admin/people/permissions` if needed

## Support

### Documentation
- Full user guide included in module
- Setup instructions at `/admin/conference/guide/setup`
- Troubleshooting at `/admin/conference/guide/troubleshooting`

### Getting Help
- Check the built-in user guide first
- Review Drupal logs: `drush watchdog:show`
- Contact your system administrator

## Version History

### 1.0.0 (2025-11-08)
- Initial release
- Complete user guide implementation
- Setup and troubleshooting documentation
- Navigation help and features overview
- Portable design for easy project migration

## License

This module is provided as-is for use in conference management projects.

## Author

AVT/IIST Development Team
