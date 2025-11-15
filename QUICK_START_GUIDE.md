# 🚀 AVT Internship Management System - Quick Start Guide

**For Production Use** | Updated: 15 November 2025

## 📋 Overview

The AVT Internship Management System is a complete solution for managing internship applications with:

- **Anonymous student applications** (no login required)
- **Role-based dashboards** for staff management
- **Automated notifications** (SMS + Email)
- **Three internship types**: Summer, Year Round, PhD Visiting Student
- **Comprehensive permission system**

---

## 🎯 Quick Access URLs

### **For Students (Public Access)**
- **Summer Internship**: `/form/application-for-iist-summer-inte`
- **Year Round Internship**: `/form/application-for-year-round`  
- **PhD Visiting Student**: `/form/application-for-phd-visiting`

### **For Staff (Login Required)**
- **Faculty Dashboard**: `/faculty/internship-dashboard`
- **Admin Dashboard**: `/admin/internship`
- **Webform Management**: `/admin/structure/webform`
- **User Guide**: `/admin/internship/guide`

---

## 👥 User Roles & Quick Access

### 🎓 **Students/Applicants**
**Access**: Anonymous (no login needed)  
**What they can do**:
- Submit internship applications
- Upload documents
- Receive status notifications via email/SMS

**Direct Links**:
```
🏖️ Summer Internship (Jan-Mar 2026):
   https://your-domain.com/form/application-for-iist-summer-inte

🔄 Year Round Internship (2025):
   https://your-domain.com/form/application-for-year-round

🎓 PhD Visiting Student (2025):
   https://your-domain.com/form/application-for-phd-visiting
```

### 👨‍🏫 **Faculty Members**
**Login Required** | Role: `faculty`  
**Dashboard**: `/faculty/internship-dashboard`

**Quick Tasks**:
- **Create Topics**: Content → Add content → Internship Topic
- **Review Applications**: Faculty Dashboard → Applications tab
- **Manage Content**: Content → Internship Topics
- **View Submissions**: Structure → Webform → Results

### 🏛️ **Coordinators**
**Login Required** | Role: `coordinator`  
**Dashboard**: `/admin/internship`

**Quick Tasks**:
- **System Overview**: Admin Dashboard
- **Manage All Applications**: Structure → Webform → Manage Results
- **User Management**: People → Add user
- **System Settings**: Configuration → AVT Internship

### 🎓 **Dean SA**
**Login Required** | Role: `dean_sa`  
**Dashboard**: `/admin/internship`

**Quick Tasks**:
- **Full System Access**: Admin Dashboard
- **Advanced Configuration**: Structure → Webform → Settings
- **User Role Management**: People → Permissions
- **System Reports**: Reports → Recent log messages

### ⚙️ **Administrators**
**Login Required** | Role: `administrator`  
**Access**: Complete system administration

**Quick Tasks**:
- **System Maintenance**: Administration → Configuration
- **Module Management**: Extend → Install modules
- **Database Management**: Configuration → Development
- **Security Settings**: Configuration → People

---

## 🎯 Common Tasks Quick Reference

### ➕ **Adding New Faculty Member**
```
1. Navigate: People → Add user
2. Username: faculty_email@iist.ac.in
3. Email: [faculty email]
4. Password: [generate secure password]
5. Roles: ☑️ Faculty
6. Status: ☑️ Active
7. Save
```

### 📝 **Creating New Internship Topic**
```
1. Login as Faculty
2. Content → Add content → Internship Topic  
3. Fill required fields:
   - Title: [Topic name]
   - Department: [Select department]
   - Topic Code: [Unique identifier]
   - Description: [Detailed description]
   - Duration: [Internship period]
   - Prerequisites: [Required skills/knowledge]
4. Save
```

### 👀 **Viewing Application Submissions**
```
For Faculty:
1. Faculty Dashboard → Applications tab
2. Filter by: Status, Date, Type

For Admins:
1. Structure → Webform
2. Select webform → Results → Submissions
3. Export: Download → CSV/Excel
```

### 📧 **Managing Notifications**
```
1. Configuration → System → AVT Communication
2. SMS Settings: ☑️ Enable SMS Service
3. Email Settings: ☑️ Enable Email Service
4. Test: Use test buttons to verify
5. Save configuration
```

---

## 🛠️ System Administration

### 📊 **Monitoring System Health**
```bash
# Database status
drush status

# Check for errors
drush watchdog:show --type=avt_internship

# Clear cache
drush cache:rebuild

# Module status
drush pml --type=Custom
```

### 🔐 **Security Checklist**
- [ ] Strong passwords for all admin accounts
- [ ] Regular security updates applied
- [ ] File permissions properly set
- [ ] Database backups scheduled
- [ ] Error logs monitored

### 📈 **Performance Optimization**
- [ ] CSS/JS aggregation enabled
- [ ] Database queries optimized
- [ ] File uploads properly configured
- [ ] Caching settings optimized

---

## 🎓 Training Quick Start

### **For New Faculty**
1. **Login Access**: Get credentials from IT admin
2. **Dashboard Tour**: `/faculty/internship-dashboard`
3. **Create First Topic**: Content → Add content
4. **Review Guide**: `/admin/internship/guide`

### **For New Coordinators**
1. **System Overview**: Review admin dashboard
2. **User Management**: Learn role assignments
3. **Webform Management**: Understand submission workflow
4. **Notification System**: Test SMS/Email functionality

### **For Students (Public Information)**
- **No login required** for applications
- **All forms accessible** from main website
- **Status updates** sent via email/SMS
- **Help available** through contact forms

---

## 🆘 Troubleshooting Quick Fixes

### **Common Issues**

| **Problem** | **Quick Solution** |
|-------------|-------------------|
| Form not loading | Clear cache: `drush cache:rebuild` |
| Email not sending | Check AVT Communication settings |
| Permission denied | Verify user roles and permissions |
| Dashboard not showing data | Check Views configuration |
| SMS not working | Test SMS API in communication dashboard |

### **Emergency Contacts**
- **System Administrator**: [Configure after deployment]
- **Database Administrator**: [Configure after deployment]  
- **Technical Support**: [Configure after deployment]

### **Log Files**
- **Error Logs**: Reports → Recent log messages
- **Webform Logs**: Structure → Webform → Settings → Advanced
- **System Logs**: Configuration → Development → Logging

---

## 📚 Additional Resources

### **Complete Documentation**
- **[ROLES_AND_PERMISSIONS.md](./ROLES_AND_PERMISSIONS.md)**: Detailed permission matrix
- **[PRODUCTION_DEPLOYMENT_CHECKLIST.md](./PRODUCTION_DEPLOYMENT_CHECKLIST.md)**: Complete deployment guide
- **User Guide Controller**: `/admin/internship/guide` (comprehensive online help)

### **System Configuration Files**
- **Module Configuration**: `web/modules/custom/avt_internship/`
- **Permission Definitions**: `avt_internship.permissions.yml`
- **Role Configurations**: `config/sync/user.role.*`

### **Development Resources**
- **Module Code**: Service-based architecture
- **Custom Controllers**: Dashboard and guide controllers
- **Permission System**: Role-based access control
- **Notification Integration**: AVT Communication module

---

## ✅ Quick Verification Checklist

After initial setup, verify these work:

- [ ] **Student can submit application** (test all 3 forms)
- [ ] **Faculty can access dashboard** (login and view)
- [ ] **Notifications are sent** (test SMS and email)
- [ ] **Admin can manage users** (create/edit accounts)
- [ ] **Permissions work correctly** (role-based access)
- [ ] **System performance good** (page load times)

---

## 🎉 Success Indicators

Your system is working correctly when:

✅ **Students can easily apply** without technical issues  
✅ **Faculty efficiently manage applications** through dashboard  
✅ **Administrators have complete oversight** and control  
✅ **Notifications reach applicants** promptly via SMS/Email  
✅ **System performance meets expectations** for user load  
✅ **Security measures protect sensitive data**  

---

**🚀 Ready to Go!** 

Your AVT Internship Management System is production-ready and provides a complete solution for managing internship applications efficiently and securely.

For detailed technical information, refer to the complete documentation suite and online user guides available within the system.

---

*Quick Start Guide - Version 1.0 | Compatible with Drupal 11.1.6 | Updated: November 15, 2025*