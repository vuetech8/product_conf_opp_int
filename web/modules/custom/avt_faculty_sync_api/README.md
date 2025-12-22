# AVT Faculty Sync API Module

## Overview
This module syncs faculty data from an external API and creates/updates Drupal user accounts for the internship management system.

## Features
- Fetches faculty data from external API (https://events.iist.ac.in/people_api1.php?type=faculty)
- Creates Drupal user accounts with 'faculty' role
- Batch processing to handle large datasets
- Test mode for previewing changes without making them
- Progress tracking for sync operations
- Re-sync capability to update existing users and add new ones

## Faculty Data Structure
The module expects the following JSON structure from the API:
```json
{
  "id": "CD00298",
  "sname": "Dr. ",
  "name": "Biswajit Pathak",
  "email": "biswajitpathak@iist.ac.in",
  "mobile": "",
  "department_code": "PH",
  "department_name": "Physics",
  "designation_code": "39",
  "designation_name": "Visiting Faculty",
  "staff_category": "F"
}
```

## User Fields
The module creates/updates the following user fields:
- **Username**: Extracted from email (part before @)
- **Email**: Primary email from API
- **Full Name**: Concatenation of `sname` + `name` (e.g., "Dr. Biswajit Pathak")
- **Department Code**: `department_code` from API
- **Department Name**: `department_name` from API
- **Staff Code**: `id` from API
- **Role**: Automatically assigned 'faculty' role
- **Default Password**: Faculty@123 (users forced to change on first login)

## Required User Fields
Before using this module, ensure the following fields exist on the User entity:
- `field_full_name` (Text)
- `field_department_code` (Text)
- `field_department` (Text)
- `field_staff_code` (Text)
- `field_force_password_change` (Boolean)

## Installation
1. Enable the module: `drush en avt_faculty_sync_api -y`
2. Clear cache: `drush cr`
3. Navigate to: `/admin/config/avt-internship/faculty-sync`

## Usage

### Preview Mode
1. Go to `/admin/config/avt-internship/faculty-sync`
2. Click "👁️ Preview Data"
3. Review the sample records (first 10)
4. Check the total count

### Test Mode
1. Enable "Test Mode" checkbox
2. Click "🔄 Start Sync"
3. View what would be created/updated without making changes

### Full Sync
1. Uncheck "Test Mode"
2. Adjust batch size (recommended: 25-50 for server, higher for local)
3. Click "🔄 Start Sync"
4. Wait for completion (auto-refreshes every 2 seconds)

### Re-Sync
Simply run the sync again - it will:
- Update existing users (matched by email)
- Create new users that don't exist
- Skip invalid records

## Batch Processing
The module processes records in chunks to avoid timeouts:
- Default batch size: 25 records
- Adjustable from 10 to 200 records per batch
- Progress displayed in real-time
- Auto-refresh for seamless processing

## Logging
All operations are logged to the 'avt_faculty_sync_api' logger channel:
- View logs: `/admin/reports/dblog`
- Filter by: 'avt_faculty_sync_api'

## Permissions
Requires: `administer site configuration`

## Troubleshooting

### API Connection Issues
- Check API URL is accessible
- Verify timeout settings (default: 120s)
- Check firewall/network restrictions

### Field Errors
- Ensure all required user fields exist
- Check field machine names match exactly
- Verify field types are correct

### Memory Issues
- Reduce batch size
- Increase PHP memory limit
- Enable test mode to check data first

## Developer Notes

### Service Class
`Drupal\avt_faculty_sync_api\Service\FacultySyncService`
- Handles API communication
- Validates records
- Processes batches
- Creates/updates users

### Form Class
`Drupal\avt_faculty_sync_api\Form\FacultySyncForm`
- User interface for sync operation
- Preview functionality
- Progress tracking
- Session-based batch processing

## Author
AVT Internship Development Team

## Version
1.0.0
