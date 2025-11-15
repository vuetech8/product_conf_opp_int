# AVT Internship User Roles & Permissions System

## Overview
The AVT Internship Management System implements a comprehensive role-based access control system with five primary user roles, each with specific permissions and dashboard access.

> **🚀 Quick Start**: For immediate setup instructions, see [QUICK_START_GUIDE.md](./QUICK_START_GUIDE.md)

## User Roles

### 1. Student Role
**ID**: `student`  
**Purpose**: For students applying for internships  
**Dashboard**: Student Dashboard (`/internship/dashboard`)

**Permissions**:
- `access content`
- `access internship dashboard`
- `create internship applications`
- `view own internship applications`
- `view internship_topic content`
- `access webform submission user`
- `create internship_application content`
- `edit own internship_application content`

**Capabilities**:
- Apply for internships (Summer, Year Round, PhD)
- Track application status
- View available internship topics
- Edit own applications (before approval)

### 2. Faculty Role  
**ID**: `faculty`  
**Purpose**: For faculty members supervising internships  
**Dashboard**: Faculty Dashboard (`/faculty/internship-dashboard`)

**Key Permissions**:
- `access faculty dashboard`
- `create internship topics`
- `edit own internship topics`
- `approve internship applications`
- `view all internship applications`
- `send internship notifications`
- `supervisor recommend`

**Capabilities**:
- Create and manage internship topics
- Review and approve student applications
- Access webform submissions for their topics
- Send notifications to students
- Submit supervisor recommendations for PhD students

### 3. Coordinator Role
**ID**: `coordinator`  
**Purpose**: For internship program coordinators  
**Dashboard**: Admin Dashboard (`/admin/internship`)

**Key Permissions**:
- `access admin dashboard`
- `manage internship settings`
- `manage internship users`
- `edit all internship topics`
- `manage webform submissions`
- `access internship reports`

**Capabilities**:
- Full administrative access to internship system
- Manage all applications and topics
- Configure system settings
- Manage user roles and permissions
- Access comprehensive statistics and reports

### 4. Dean SA Role
**ID**: `dean_sa`  
**Purpose**: For Dean of Student Affairs oversight  
**Dashboard**: Dean Dashboard (custom view)

**Key Permissions**:
- `access dean dashboard`
- `view all internship applications`
- `approve internship applications`
- `access internship reports`
- `view internship statistics`

**Capabilities**:
- Strategic oversight of internship programs
- Approve high-level applications
- Access program performance metrics
- Review institutional partnerships

### 5. Administrator Role
**ID**: `administrator`  
**Purpose**: Site administrators  
**Special**: `is_admin: true` (inherits all permissions)

**Capabilities**:
- Full system access
- All internship management functions
- User management
- System configuration

## Permission Categories

### Dashboard Access
- `access internship dashboard` - General dashboard access
- `access faculty dashboard` - Faculty-specific dashboard
- `access admin dashboard` - Administrative dashboard
- `access dean dashboard` - Dean SA oversight dashboard

### Application Management
- `create internship applications` - Submit new applications
- `view own internship applications` - View personal applications
- `view all internship applications` - View all system applications
- `edit internship applications` - Modify application content
- `approve internship applications` - Approve/reject applications

### Topic Management
- `create internship topics` - Create new topics
- `edit own internship topics` - Modify own topics
- `edit all internship topics` - Modify any topic

### System Management
- `manage internship settings` - Configure system settings
- `manage internship users` - User role management
- `send internship notifications` - Send SMS/email notifications
- `view internship statistics` - Access system statistics
- `access internship reports` - Access detailed reports

### Webform Integration
- `access webform submissions` - View form submissions
- `manage webform submissions` - Full submission management

## Role Assignment

### Automatic Assignment
- New registered users can be automatically assigned "student" role
- Configure via Role Management form: `/admin/config/system/avt-internship/roles`

### Manual Assignment
- Administrators can assign roles via user management
- Use standard Drupal role assignment at `/admin/people`

## Dashboard Routing Logic

The system automatically routes users to appropriate dashboards based on their primary role:

1. **Administrator/Coordinator** → Admin Dashboard
2. **Faculty** → Faculty Dashboard  
3. **Dean SA** → Dean Dashboard
4. **Student/Default** → Student Dashboard

## Services

### InternshipRoleManager
- `avt_internship.role_manager`
- Manages role assignments and primary role detection
- Provides role-based routing logic

### InternshipPermissionChecker  
- `avt_internship.permission_checker`
- Validates user permissions for specific actions
- Implements fine-grained access control

## Configuration

### Role Management Form
**Path**: `/admin/config/system/avt-internship/roles`

**Settings**:
- Auto-assign default roles to new users
- Default dashboard for authenticated users
- Require specific role for applications

### Quick Links
- **User Management**: `/admin/people`
- **Permissions**: `/admin/people/permissions`
- **Roles**: `/admin/people/roles`
- **Content**: `/admin/content`

## Implementation Files

### Configuration
- `avt_internship.permissions.yml` - Permission definitions
- `user.role.*.yml` - Role configurations
- `avt_internship.routing.yml` - Route permissions

### Services
- `InternshipRoleManager.php` - Role management service
- `InternshipPermissionChecker.php` - Permission validation
- `avt_internship.services.yml` - Service definitions

### Forms & Controllers
- `InternshipRoleManagementForm.php` - Role management interface
- `InternshipDashboardController.php` - Role-based dashboard routing

### Installation
- `avt_internship.install` - Role setup during installation
- Automatic permission assignment for all roles

## Security Features

1. **Role Hierarchy**: Clear priority order for overlapping permissions
2. **Fine-grained Permissions**: Specific permissions for each action
3. **Dashboard Isolation**: Role-appropriate interface presentation
4. **Access Validation**: Service-based permission checking
5. **Automatic Role Detection**: Smart primary role identification

## Usage Examples

### Check User Role
```php
$role_manager = \Drupal::service('avt_internship.role_manager');
$primary_role = $role_manager->getPrimaryInternshipRole();
```

### Validate Permissions
```php
$permission_checker = \Drupal::service('avt_internship.permission_checker');
$can_approve = $permission_checker->canApproveApplication($app_id);
```

### Get Dashboard Route
```php
$dashboard_route = $role_manager->getDashboardRoute();
```

This role and permission system provides secure, scalable access control for the entire internship management workflow.