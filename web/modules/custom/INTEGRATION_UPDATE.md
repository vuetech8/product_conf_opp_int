# AVT Communication Integration Update

## Summary

The AVT Custom Webform module has been successfully updated to use the new standalone **AVT Communication** module instead of its own internal communication service. This provides better modularity, reusability, and maintainability.

## What Changed

### 1. New AVT Communication Module
- **Location**: `/web/modules/custom/avt_communication/`
- **Purpose**: Universal SMS and Email service for all projects
- **Features**: 
  - BSNL SMS API integration with JWT authentication
  - Custom Email API integration
  - Global helper functions
  - Professional email templates
  - Bulk operations
  - Testing interface
  - Configuration management

### 2. Updated AVT Custom Webform Module
- **Dependency Added**: Now requires `avt_communication` module
- **Service Updated**: Uses `avt_communication.service` instead of internal communication service
- **Compatibility**: Maintains backward compatibility with existing code
- **Functions**: Legacy `iist_send_*` functions now redirect to new `avt_send_*` functions

## Usage

### New Recommended Usage (AVT Communication Module)

```php
// Global helper functions (easiest)
$result = avt_send_sms('9497265942', 'Hello World');
$result = avt_send_email('user@example.com', 'Subject', 'Body');
$result = avt_send_otp_both(['phone' => '9497265942', 'email' => 'user@example.com'], '123456');

// Using Helper Class
use Drupal\avt_communication\Helper\AvtCommunicationHelper;
$result = AvtCommunicationHelper::sendSms('9497265942', 'Message');

// Using Service
$service = \Drupal::service('avt_communication.service');
$result = $service->sendSms('9497265942', 'Message');
```

### Legacy Usage (Still Works)

```php
// These still work but are deprecated
$result = iist_send_sms('9497265942', 'Message');
$result = iist_send_email('user@example.com', 'Subject', 'Body');
```

## Configuration

### AVT Communication Settings
- **URL**: `/admin/config/system/avt-communication`
- **Test Interface**: `/admin/config/system/avt-communication/test`

### Migration from Old Settings
The old communication settings in AVT Custom Webform are no longer used. You need to:

1. Go to AVT Communication settings: `/admin/config/system/avt-communication`
2. Configure SMS API settings (BSNL):
   - API URL: `https://bulksms.bsnl.in:5010/api/Send_SMS`
   - Bearer Token: (Your JWT token)
   - Header: `IISTSV`
   - Entity ID: `1401420290000068974`
   - Default Template ID: `1407173691510025873`

3. Configure Email API settings:
   - API URL: `http://172.20.10.112/mailapi/email_api.php`
   - Default From: `noreply@iist.ac.in`
   - Default From Name: `IIST Communications`

4. Test both APIs using the test interface

## Benefits

### 1. Modularity
- Communication functionality is now separate from webform functionality
- Can be used across multiple projects and modules
- Easier to maintain and update

### 2. Reusability
- Any module can use AVT Communication services
- Global helper functions accessible everywhere
- No need to duplicate communication code

### 3. Better Features
- Professional email templates with branding
- Bulk operations with batching
- Better error handling and logging
- Testing interface for debugging
- Configuration validation

### 4. Cross-Project Compatibility
- Same communication system can be used across different Drupal installations
- Consistent API across all projects
- Standardized configuration and usage

## Testing

### 1. Test AVT Communication Module
```bash
# Check if module is enabled
lando drush pm:list --type=module --status=enabled | grep avt

# Test basic functionality
lando drush eval "var_dump(avt_sms_available()); var_dump(avt_email_available());"

# Test sending (replace with your phone/email)
lando drush eval "var_dump(avt_test_sms('9497265942'));"
lando drush eval "var_dump(avt_test_email('test@example.com'));"
```

### 2. Test via Web Interface
- Visit: `https://opportunityweb11.lndo.site/admin/config/system/avt-communication/test`
- Enter test phone number and email
- Click "Send Test SMS" and "Send Test Email"
- Verify results

### 3. Test Legacy Compatibility
```bash
# Test legacy functions still work
lando drush eval "var_dump(iist_send_sms('9497265942', 'TEST'));"
```

## Troubleshooting

### Common Issues

1. **"AVT Communication module not available"**
   - Ensure AVT Communication module is enabled: `lando drush en avt_communication -y`
   - Clear cache: `lando drush cr`

2. **SMS/Email not sending**
   - Check configuration at `/admin/config/system/avt-communication`
   - Use test interface to validate API connectivity
   - Check Drupal logs: `lando drush watchdog:show --type=avt_communication`

3. **Service not found errors**
   - Clear cache: `lando drush cr`
   - Rebuild container if needed: `lando rebuild`

4. **Legacy functions not working**
   - Ensure AVT Communication module is enabled
   - Check function compatibility in module file

## Files Modified

### AVT Custom Webform Module
- `avt_custom_webform.info.yml` - Added AVT Communication dependency
- `avt_custom_webform.services.yml` - Removed old communication service
- `avt_custom_webform.module` - Added compatibility functions
- `src/Helper/IistCommunicationHelper.php` - Updated to use new service

### New AVT Communication Module
- Complete new module created at `/web/modules/custom/avt_communication/`
- All communication functionality moved to this module
- Global helper functions and services available

## Migration Steps (For Other Projects)

To use this system in other projects:

1. Copy the `avt_communication` module to your project
2. Enable the module: `drush en avt_communication -y`
3. Configure SMS and Email API settings
4. Update your code to use new `avt_send_*` functions
5. Test functionality using the built-in test interface

## Support

- **Configuration**: `/admin/config/system/avt-communication`
- **Testing**: `/admin/config/system/avt-communication/test`
- **Logs**: `lando drush watchdog:show --type=avt_communication`
- **Documentation**: See `README.md` in AVT Communication module

## Future Improvements

1. **Queue Integration** - For background processing of bulk operations
2. **Template Management** - Web interface for managing SMS templates
3. **Analytics** - Communication statistics and reporting
4. **Multi-API Support** - Support for multiple SMS/Email providers
5. **Webhook Support** - Delivery status callbacks