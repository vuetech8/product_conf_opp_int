# 🚀 AVT Communication Dashboard

## Overview

The **AVT Communication Dashboard** is a comprehensive web-based interface for managing SMS and Email APIs. It provides real-time configuration, testing, and monitoring capabilities all in one user-friendly interface.

## 🌐 Access URLs

### Lando Development Environment
- **Main Dashboard**: `https://opportunityweb11.lndo.site/admin/config/system/avt-communication/dashboard`
- **Direct Dashboard**: `https://opportunityweb11.lndo.site/admin/config/system/avt-communication`

### Production Environment
- **Main Dashboard**: `your-domain.com/admin/config/system/avt-communication/dashboard`
- **Direct Dashboard**: `your-domain.com/admin/config/system/avt-communication`

## 🎯 Features

### 1. **Real-Time Status Monitoring** 📊
- Visual status cards showing SMS and Email API health
- Live connection status indicators  
- Configuration validation alerts
- Service availability checks

### 2. **Dynamic API Configuration** ⚙️
- **SMS API Settings**:
  - Toggle SMS service on/off
  - Configure BSNL API URL
  - Set Bearer Token (JWT)
  - Configure SMS Header/Sender ID
  - Set Entity ID for DLT compliance
  - Configure default Template ID
  
- **Email API Settings**:
  - Toggle Email service on/off
  - Configure Email API URL
  - Set default From email address
  - Set default From name
  - Configure request timeout

### 3. **Interactive Testing Center** 🧪
- **SMS Testing**:
  - Test phone number input
  - Custom message field
  - Template variables support (JSON)
  - Real-time test results
  
- **Email Testing**:
  - Test email address input
  - Custom subject and body
  - Professional formatting toggle
  - HTML email preview

### 4. **One-Click Save & Test** ⚡
- Save configuration with AJAX (no page reload)
- Instant test API connectivity
- Real-time feedback and validation
- Error handling with detailed messages

### 5. **Quick Actions Panel** 🎮
- Refresh status
- View system logs
- Access advanced settings
- Navigation shortcuts

## 🎨 User Interface

### Dashboard Layout
```
┌─────────────────────────────────────────┐
│              🚀 Dashboard Header         │
├─────────────────┬───────────────────────┤
│   📱 SMS Status │   📧 Email Status     │
│   [Active/Inactive] [Active/Inactive]   │
└─────────────────┴───────────────────────┘
┌─────────────────────────────────────────┐
│         ⚙️ API Configuration            │
│  ┌─────────────┬─────────────────────┐   │
│  │ SMS Config  │   Email Config      │   │
│  │ [Settings]  │   [Settings]        │   │
│  │ [💾 Save]   │   [💾 Save]         │   │
│  └─────────────┴─────────────────────┘   │
└─────────────────────────────────────────┘
┌─────────────────────────────────────────┐
│         🧪 API Testing Center           │
│  ┌─────────────┬─────────────────────┐   │
│  │ SMS Test    │   Email Test        │   │
│  │ [Fields]    │   [Fields]          │   │
│  │ [🚀 Test]   │   [🚀 Test]         │   │
│  │ [Results]   │   [Results]         │   │
│  └─────────────┴─────────────────────┘   │
└─────────────────────────────────────────┘
┌─────────────────────────────────────────┐
│         ⚡ Quick Actions                │
│  [🔄 Refresh] [📋 Logs] [⚙️ Settings]   │
└─────────────────────────────────────────┘
```

## 🔧 Usage Instructions

### Initial Setup

1. **Access Dashboard**
   - Login as admin user
   - Navigate to `/admin/config/system/avt-communication`
   - You'll see the main dashboard

2. **Configure SMS API**
   - Check "Enable SMS Service"
   - Enter BSNL API URL: `https://bulksms.bsnl.in:5010/api/Send_SMS`
   - Paste your JWT Bearer Token
   - Set SMS Header: `IISTSV` (or your sender ID)
   - Enter Entity ID: `1401420290000068974`
   - Enter Template ID: `1407173691510025873`
   - Click "💾 Save SMS Configuration"

3. **Configure Email API**
   - Check "Enable Email Service"
   - Enter Email API URL: `http://172.20.10.112/mailapi/email_api.php`
   - Set From Email: `noreply@iist.ac.in`
   - Set From Name: `IIST Communications`
   - Set Timeout: `30` seconds
   - Click "💾 Save Email Configuration"

### Testing APIs

1. **Test SMS**
   - Enter test phone number: `9497265942`
   - Enter test message or use auto-generated
   - Optionally add template variables in JSON format
   - Click "🚀 Test SMS API"
   - Check results below

2. **Test Email**
   - Enter test email address
   - Modify subject and body as needed
   - Toggle professional formatting
   - Click "🚀 Test Email API"
   - Check email inbox and results

### Configuration Management

1. **Changing API URLs**
   - Simply update the URL fields
   - Click save to apply changes
   - Test immediately to verify

2. **Token Updates**
   - Paste new Bearer token in textarea
   - Save configuration
   - Run test to verify new token works

3. **Monitoring Status**
   - Status cards show real-time API health
   - Green = Active and working
   - Red = Inactive or misconfigured
   - Use refresh button to update status

## 🎯 Benefits Over Old System

### Before (Old Configuration)
❌ Separate configuration pages  
❌ No real-time testing  
❌ Manual cache clearing needed  
❌ No status monitoring  
❌ Basic UI with limited feedback  

### Now (Dashboard)
✅ **All-in-one interface**  
✅ **Real-time testing & results**  
✅ **Auto-save with AJAX**  
✅ **Live status monitoring**  
✅ **Professional UI with animations**  
✅ **Instant feedback & validation**  
✅ **Mobile responsive design**  
✅ **One-click actions**  

## 🎨 Visual Features

- **Gradient backgrounds** for modern look
- **Status badges** with color coding
- **Animated buttons** with hover effects
- **Loading spinners** for async operations
- **Success/error alerts** with auto-dismiss
- **Card-based layout** for organization
- **Responsive design** for mobile devices
- **Professional typography** and spacing

## 🔐 Security Features

- **CSRF token protection** for all AJAX requests
- **Permission-based access** (admin only)
- **Input validation** and sanitization
- **Secure configuration storage** in Drupal config
- **Bearer token masking** in display

## 📱 Mobile Responsiveness

The dashboard is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- All modern browsers

## 🚀 Quick Start Guide

1. **Login**: Use generated admin link
2. **Navigate**: Go to Administration → Configuration → System → AVT Communication  
3. **Configure**: Set API URLs and credentials
4. **Test**: Use testing panels to verify setup
5. **Use**: APIs are now available globally via `avt_send_*` functions

## 🔧 Advanced Features

### AJAX Configuration Saving
- No page reloads required
- Instant validation feedback
- Auto-refresh after successful saves
- Error handling with user-friendly messages

### Template Variable Testing
SMS testing supports template variables:
```json
{
  "otp": "123456",
  "name": "John Doe",
  "amount": "500"
}
```

### Professional Email Formatting
Email testing includes:
- IIST branding integration
- Professional HTML templates
- Custom styling options
- Logo inclusion capabilities

## 🎯 Perfect For Your Use Case

You requested: *"make a dashboard for sms and email to change api url and also make there 2 button to on click it will test working or not pass fields to enter email, subject body and for sms same so it will be better to set and from admin if api url change then that can be easily change"*

✅ **Dashboard created** with comprehensive SMS & Email management  
✅ **API URL changing** made simple with instant save  
✅ **Test buttons** with full form fields for SMS and Email  
✅ **Admin-friendly** interface with professional design  
✅ **Easy API URL changes** with immediate validation  

## 🎉 Result

You now have a **complete dashboard** that provides everything you requested and more:
- Modern, professional interface
- Real-time API configuration
- Interactive testing capabilities  
- Instant feedback and validation
- Mobile-responsive design
- Full admin control

**Access your new dashboard at**: `/admin/config/system/avt-communication/dashboard` 🚀