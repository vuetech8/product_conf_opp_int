# IIST Opportunity System

Complete opportunity management system for academic positions including Post-Doctoral Fellowships, Research Associates, and other academic opportunities.

## 📖 Documentation

**➡️ [Complete Implementation Guide](README_COMPLETE_GUIDE.md)** - Start here!

This comprehensive guide covers:
- System setup and installation
- Admin interface usage
- Form creation (complex and simple)
- Testing and troubleshooting
- Review cycle management
- Complete API reference

## 🚀 Quick Links

- **First Time Setup**: See [Quick Start Guide](README_COMPLETE_GUIDE.md#quick-start-guide) section
- **Creating Forms**: See [Form Creation Guide](README_COMPLETE_GUIDE.md#form-creation-guide) section
- **Admin Tasks**: See [Admin Guide](README_COMPLETE_GUIDE.md#admin-guide) section
- **Troubleshooting**: See [Testing & Troubleshooting](README_COMPLETE_GUIDE.md#testing--troubleshooting) section

## ✅ What's Implemented

- ✅ Dynamic post configuration with date ranges
- ✅ Department & faculty filtering
- ✅ Batch-wise and continuous application management
- ✅ Duplicate prevention and re-application control
- ✅ Review cycle tracking (quarterly and batch-based)
- ✅ Reference management system
- ✅ AJAX-enabled filtering
- ✅ Admin reporting and CSV export
- ✅ Review cycle UI (generate quarterly, add/edit/delete cycles)
- ✅ Candidate dashboard cards for active posts (batch/date/rolling labels)

## 📊 Module Structure

```
web/modules/custom/avt_opportunity/
├── src/
│   ├── Controller/     - Admin & candidate dashboards
│   ├── Form/          - Configuration forms
│   ├── Service/       - Core business logic
│   └── Plugin/        - Webform handlers
├── css/               - Stylesheets
├── js/                - JavaScript (AJAX)
└── templates/         - Twig templates
```

## 🔧 Quick Commands

```bash
# Enable module
drush en avt_opportunity -y

# Run database updates
drush updb

# Clear cache
drush cr

# Check module status
drush pm:list | grep avt_opportunity
```

## 📝 Key URLs

- Admin Interface: `/admin/content/opportunity/post-config`
- Review Cycles: `/admin/content/opportunity/review-cycles`
- Add New Post: `/admin/content/opportunity/post-config/add`
- Candidate Dashboard: `/candidate/dashboard`

## 🆘 Support

For detailed instructions, troubleshooting, and complete documentation, see [README_COMPLETE_GUIDE.md](README_COMPLETE_GUIDE.md)

---

**Version**: 1.0  
**Last Updated**: December 17, 2025  
**Drupal Version**: 10.x
