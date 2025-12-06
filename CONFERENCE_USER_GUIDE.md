# Conference Management System - Complete Guide

## For Administrators and Developers

Last Updated: November 29, 2024

---

## 📋 Table of Contents

1. [System Overview](#system-overview)
2. [Architecture](#architecture)
3. [User Roles & Permissions](#user-roles-permissions)
4. [Conference Setup](#conference-setup)
5. [Payment System](#payment-system)
6. [Email Notifications](#email-notifications)
7. [Admin Dashboard](#admin-dashboard)
8. [Content Types](#content-types)
9. [Developer Guide](#developer-guide)
10. [Troubleshooting](#troubleshooting)

---

## 1. System Overview

### Purpose
The AVT Conference Management System is a complete Drupal 10/11 module for managing academic conferences, including:
- Conference creation and management
- User registration with payment processing
- Online and offline payment support
- Email notifications
- Admin reporting and analytics
- Multi-role access control

### Key Features
✅ Conference content management
✅ Webform-based registration system
✅ Payment gateway integration (Razorpay, PayPal, Stripe)
✅ Offline payment verification workflow
✅ Automated email notifications
✅ Admin dashboard with statistics
✅ Transaction management and reporting
✅ CSV export functionality
✅ Role-based access control

---

## 2. Architecture

### Module Structure
```
avt_conference/
├── src/
│   ├── Controller/
│   │   ├── ConferenceAdminController.php (Admin dashboard)
│   │   ├── PaymentController.php (Payment processing)
│   │   ├── PaymentReportsController.php (Reports & analytics)
│   │   ├── UserDashboardController.php (User interface)
│   │   └── ConferenceAdminDashboardController.php (Conference admin tools)
│   ├── Service/
│   │   ├── ConferenceService.php (Conference operations)
│   │   ├── PaymentService.php (Payment handling)
│   │   └── PaymentEmailService.php (Email notifications)
│   ├── Entity/
│   │   ├── PaymentGatewayConfig.php (Gateway configuration)
│   │   └── PaymentGatewayConfigListBuilder.php (Admin list)
│   ├── Form/
│   │   ├── PaymentGatewayConfigForm.php (Gateway setup)
│   │   ├── PaymentProofUploadForm.php (Offline payment)
│   │   ├── VerifyPaymentForm.php (Admin verification)
│   │   └── RejectPaymentForm.php (Admin rejection)
│   └── EventSubscriber/
│       └── WebformSubmissionCheckSubscriber.php
├── templates/
│   ├── payment-page.html.twig
│   └── user-dashboard.html.twig
├── css/
│   └── payment-reports.css
└── config/

Database Tables:
├── conference_payment_transactions (Payment records)
└── conference_attendance (Future: Check-in tracking)
```

### Service Layer
**avt_conference.conference_service**
- Conference data retrieval
- User registration checks

**avt_conference.payment_service**
- Transaction creation and management
- Gateway processing
- Payment statistics
- Receipt generation

**avt_conference.payment_email**
- Email notifications
- Receipt delivery
- Admin alerts

---

## 3. User Roles & Permissions

### Available Roles

**Administrator (UID 1)**
- Full system access
- Configure payment gateways
- View all transactions
- Verify/reject payments
- Export reports
- Manage all conferences
- Access all webforms

**Conference Admin** ⭐ NEW WEBFORM MANAGEMENT
- Create and manage conferences (assigned to them)
- **Full webform management via `/admin/webform`**
- Create, edit, delete webforms for assigned conferences
- View and manage webform submissions
- Export submission data
- Configure email handlers and settings
- Manage conference speakers and committee
- View registrations for assigned conferences
- Access conference admin dashboard
- **Can only access conferences they are assigned to**

**Reviewer**
- Review abstracts/papers
- Provide feedback
- Access reviewer dashboard

**Participant**
- Register for conferences
- Make payments
- View registration status
- Access user dashboard

---

### Conference Admin Permissions (Complete List)

When deploying to production, the following permissions are **automatically granted** via update hook:

#### Admin Access
```
✅ access administration pages
✅ access toolbar
```

#### Conference-Specific
```
✅ access conference admin dashboard
✅ manage assigned conference webforms
✅ view assigned conference submissions
✅ edit assigned conference submissions
✅ delete assigned conference submissions
```

#### Webform Management (Full Admin Access)
```
✅ administer webform
✅ administer webform element access
✅ administer webform submission
✅ access webform overview
✅ access webform submission user
✅ access webform help
✅ create webform
✅ edit own webform
✅ edit any webform
✅ delete own webform
✅ delete any webform
✅ view any webform submission
✅ edit any webform submission
✅ delete any webform submission
```

#### Conference Content Management
```
✅ create conference content
✅ edit own conference content
✅ delete own conference content
✅ create conference_speaker content
✅ edit own conference_speaker content
✅ delete own conference_speaker content
✅ create conference_committee content
✅ edit own conference_committee content
✅ delete own conference_committee content
```

#### Other Permissions
```
✅ access content overview
✅ access content
✅ access user profiles
```

---

### Setting Up Conference Admin Users

#### Step 1: Create User with Conference Admin Role
1. Go to `/admin/people/create`
2. Fill in user details
3. Check "Conference Admin" role
4. Save user

#### Step 2: Assign to Conference
1. Edit the conference node
2. Find "Assigned Conference Admins" field (`field_assigned_conference_admins`)
3. Select the conference admin user(s)
4. Save

**Result:** The user can now:
- Access `/admin/webform`
- Create webforms for their conference
- Manage all webform settings and submissions
- Cannot access other conference admins' webforms

---

### Multi-Conference Admin Support

The system supports multiple conference admins with proper isolation:

**Example Scenario:**
- **Admin A** assigned to "Conference 2024"
- **Admin B** assigned to "Conference 2025"  
- **Admin C** assigned to both conferences

**Access Control:**
- Admin A: Can only manage Conference 2024 and its webforms
- Admin B: Can only manage Conference 2025 and its webforms
- Admin C: Can manage both conferences and all their webforms
- Each admin sees only their assigned conferences in dropdowns

---

### Permission Deployment

**For Production/Live Servers:**

When you push code to production, simply run:
```bash
drush updb -y
drush cr
```

The update hook `avt_conference_update_9002()` will automatically:
- Create the `conference_admin` role if it doesn't exist
- Grant ALL necessary permissions listed above
- Configure the access control system
- No manual permission configuration needed!

**See:** `DEPLOYMENT_GUIDE.md` for complete deployment instructions

---

### Webform Access Control

Access is controlled via:

1. **Conference Assignment Field**: `field_assigned_conference_admins` on conference nodes
2. **Webform-Conference Linking**: Via conference assignment dropdown in webform settings
3. **Access Handler**: `ConferenceWebformAccessControlHandler.php` checks permissions

**Access Flow:**
```
Conference Admin tries to access webform
    ↓
Is user UID 1? → Yes → Full Access
    ↓ No
Has 'administer webform' permission? → Yes → Full Access
    ↓ No
Has 'conference_admin' role? → No → Access Denied
    ↓ Yes
Get conferences where user is assigned admin
    ↓
Is webform assigned to any of those conferences?
    ↓
    Yes → Check operation permission → Grant Access
    No → Access Denied
```

---

### Legacy Permission Structure
```yaml
# Still supported for backward compatibility
access admin dashboard
access conference admin dashboard
access reviewer dashboard
access participant dashboard
access user dashboard
access conference dashboard
administer site configuration (for payment gateways)
```

---

## 4. Conference Setup

### Step 1: Create Conference Node
1. Navigate to `/node/add/conference`
2. Fill in required fields:
   - Title (e.g., "International AI Conference 2025")
   - Conference dates (start/end)
   - Location
   - Description
   - Registration fee
   - Conference status
3. Save conference

### Step 2: Configure Registration Webform
1. Create webform at `/admin/webform`
2. Add fields:
   - Personal information (name, email, phone)
   - Affiliation details
   - Paper/abstract submission (optional)
   - Dietary requirements
   - Special requests
3. Configure webform settings:
   - Set open/close dates
   - Enable draft saving
   - Configure submission limits
4. Attach webform to conference node

### Step 3: Set Registration Fee
Add `field_registration_fee` to conference content type:
- Field type: Decimal
- Label: "Registration Fee"
- Description: "Fee amount in configured currency"
- Required: Yes
- Default: 0

### Step 4: Configure Payment Gateway
1. Navigate to `/admin/conference/payment-gateways`
2. Click "Add Payment Gateway"
3. Fill configuration:
   ```
   Label: Razorpay Production
   Machine name: razorpay_prod
   Gateway Type: Razorpay
   API Key: [Your Razorpay Key]
   API Secret: [Your Razorpay Secret]
   Webhook Secret: [Your Webhook Secret]
   Test Mode: Unchecked (for live)
   Currency: INR
   Status: Enabled
   ```
4. Save configuration

### Step 5: Configure Bank Details (Offline Payments)
Edit `/modules/custom/avt_conference/templates/payment-page.html.twig`:
```twig
<div class="bank-details">
  <p><strong>{{ 'Bank Account Details:'|t }}</strong></p>
  <p>{{ 'Account Name:'|t }} Your Conference Account</p>
  <p>{{ 'Account Number:'|t }} 1234567890</p>
  <p>{{ 'IFSC Code:'|t }} ABCD0123456</p>
  <p>{{ 'Bank Name:'|t }} State Bank of India</p>
</div>
```

---

## 5. Payment System

### Payment Flow Diagram
```
User Completes Registration
         ↓
Payment Page Displayed
         ↓
    ┌────┴────┐
    ↓         ↓
Online    Offline
Payment   Payment
    ↓         ↓
Gateway   Upload Proof
Redirect      ↓
    ↓    Admin Review
Success       ↓
    ↓    Verify/Reject
    └────┬────┘
         ↓
  Email Confirmation
         ↓
Registration Complete
```

### Online Payment Setup

**Prerequisites:**
1. Gateway account (Razorpay/PayPal/Stripe)
2. API credentials
3. Webhook URL configured

**Integration Steps:**
1. Install SDK: `composer require razorpay/razorpay`
2. Configure gateway in admin interface
3. Update `PaymentService.php` methods:
   - `processRazorpayPayment()`
   - `processPayPalPayment()`
   - `processStripePayment()`
4. Test with test mode enabled
5. Switch to live mode in production

**Webhook Configuration:**
Set webhook URL: `https://yoursite.com/conference/payment/callback/{gateway_type}`

Example for Razorpay:
```php
public function processRazorpayPayment($transaction_id, $gateway_config) {
  $api = new \Razorpay\Api\Api(
    $gateway_config->getApiKey(),
    $gateway_config->get('api_secret')
  );
  
  $transaction = $this->getTransaction($transaction_id);
  
  $order = $api->order->create([
    'amount' => $transaction->amount * 100, // Amount in paise
    'currency' => $transaction->currency,
    'receipt' => 'TXN_' . $transaction_id,
  ]);
  
  return [
    'redirect_url' => '/payment/razorpay/' . $order['id'],
    'order_id' => $order['id'],
  ];
}
```

### Offline Payment Process

**For Users:**
1. Complete registration webform
2. Note bank account details
3. Make bank transfer
4. Click "I Have Made Offline Payment"
5. Upload payment proof (receipt/screenshot)
6. Enter transaction reference
7. Select payment date
8. Submit form
9. Wait for verification (1-2 business days)

**For Admins:**
1. Receive email notification
2. Navigate to `/admin/conference/payments/transactions`
3. Filter by "Pending Verification"
4. Click transaction to view details
5. Download/view payment proof
6. Verify or reject with reason
7. User receives email notification

### Payment Gateway Configuration

**Test Mode vs Live Mode:**
- Test Mode: No real transactions, use test cards
- Live Mode: Real transactions, actual charges

**Supported Currencies:**
- INR (Indian Rupee)
- USD (US Dollar)
- EUR (Euro)
- GBP (British Pound)

**Security Features:**
- API secrets stored in config entities
- Private file storage for payment proofs
- CSRF token protection
- Access control checks
- Audit logging

---

## 6. Email Notifications

### Email Types

**1. Payment Confirmation**
- Sent: After successful online payment
- Recipients: User
- Contains: Transaction details, amount, receipt number

**2. Pending Verification**
- Sent: After offline payment proof upload
- Recipients: User + Admin
- Contains: Transaction ID, next steps

**3. Payment Verified**
- Sent: Admin approves offline payment
- Recipients: User
- Contains: Verification confirmation, receipt

**4. Payment Failed/Rejected**
- Sent: Payment fails or admin rejects
- Recipients: User
- Contains: Reason, retry instructions

**5. Payment Reminder**
- Sent: Manual trigger for unpaid registrations
- Recipients: User
- Contains: Payment link, deadline

**6. Payment Receipt**
- Sent: With payment verification
- Recipients: User
- Contains: Official receipt with details

**7. Admin Verification Alert**
- Sent: New offline payment uploaded
- Recipients: Site admin email
- Contains: Transaction details, review link

### Email Configuration

**Set Site Email:**
```bash
lando drush config:set system.site mail admin@yourconference.org
```

**Test Email Delivery:**
```php
$email_service = \Drupal::service('avt_conference.payment_email');
$transaction = $payment_service->getTransaction(123);
$email_service->sendPaymentReceipt($transaction);
```

**Email Templates Location:**
`avt_conference.module` - See `hook_mail()` implementation

**Customize Email Content:**
Edit functions in `avt_conference.module`:
- `avt_conference_payment_confirmation_body()`
- `avt_conference_payment_verified_body()`
- etc.

---

## 7. Admin Dashboard

### Dashboard Access
**URL:** `/admin/conference/payments/dashboard`
**Permission:** `administer site configuration`

### Dashboard Sections

**1. Statistics Overview**
- Total Revenue (all successful payments)
- Total Transactions
- Successful Payments
- Pending Verification
- Failed Payments

**2. Quick Links**
- View All Transactions
- Pending Verifications
- Failed Payments
- Configure Payment Gateways

### Transaction Management

**List View:** `/admin/conference/payments/transactions`

**Filters:**
- Status (Pending, Success, Failed, Pending Verification)
- Payment Method (Razorpay, PayPal, Stripe, Offline)
- Conference

**Pagination:** 50 transactions per page

**Actions:**
- View Details
- Verify (for pending)
- Export to CSV

**Transaction Details:** `/admin/conference/payments/transaction/{id}`

Shows:
- User information
- Conference details
- Payment amount and currency
- Payment method
- Transaction status
- Payment proof (if offline)
- Gateway response data
- Verification information
- Timeline (created, updated, verified dates)

### Export Functionality

**CSV Export:** `/admin/conference/payments/export`

Includes:
- Transaction ID
- User ID and Name
- Conference ID and Name
- Registration ID
- Amount and Currency
- Payment Method
- Transaction Reference
- Status
- Payment Date
- Created Date
- Last Updated

**Download Format:** `payment-transactions-YYYY-MM-DD-HHMMSS.csv`

---

## 8. Content Types

### Conference Content Type

**Machine Name:** `conference`

**Required Fields:**
- Title (text)
- Body (text area with summary)
- Conference Start Date (date)
- Conference End Date (date)
- Location (text)
- Conference Status (list)
- Registration Fee (decimal)

**Optional Fields:**
- Registration Form (webform reference)
- Abstract Submission Form (webform reference)
- Featured Image (image)
- Conference Logo (image)
- Conference Admins (entity reference to users)

**Status Options:**
- Planning
- Registration Open
- Registration Closed
- Ongoing
- Completed
- Cancelled

### Speaker Content Type

**Machine Name:** `conference_speaker`

**Fields:**
- Name
- Bio
- Photo
- Affiliation
- Email
- Conference (entity reference)
- Presentation Title
- Abstract

### Committee Content Type

**Machine Name:** `conference_committee`

**Fields:**
- Name
- Role/Position
- Bio
- Photo
- Affiliation
- Conference (entity reference)

---

## 9. Developer Guide

### Service Usage

**Payment Service:**
```php
// Get service
$payment_service = \Drupal::service('avt_conference.payment_service');

// Create transaction
$transaction_id = $payment_service->createTransaction([
  'registration_id' => 123,
  'user_id' => 5,
  'conference_id' => 10,
  'amount' => 5000.00,
  'currency' => 'INR',
  'payment_method' => 'razorpay',
  'status' => 'pending',
]);

// Update transaction
$payment_service->updateTransaction($transaction_id, [
  'status' => 'success',
  'transaction_id' => 'pay_123ABC',
  'payment_date' => time(),
]);

// Get transaction
$transaction = $payment_service->getTransaction($transaction_id);

// Get statistics
$stats = $payment_service->getPaymentStatistics($conference_id);
```

**Email Service:**
```php
// Get service
$email_service = \Drupal::service('avt_conference.payment_email');

// Send confirmation
$email_service->sendPaymentConfirmation($transaction);

// Send reminder
$email_service->sendPaymentReminder(
  $registration_id,
  $user_id,
  $conference_id
);

// Admin notification
$email_service->notifyAdminPaymentVerificationNeeded($transaction);
```

### Database Queries

**Get pending transactions:**
```php
$query = \Drupal::database()->select('conference_payment_transactions', 'pt')
  ->fields('pt')
  ->condition('status', 'pending_verification')
  ->orderBy('created', 'DESC');
$results = $query->execute()->fetchAll();
```

**Get conference revenue:**
```php
$query = \Drupal::database()->select('conference_payment_transactions', 'pt')
  ->condition('conference_id', $conference_id)
  ->condition('status', 'success');
$query->addExpression('SUM(amount)', 'total_revenue');
$revenue = $query->execute()->fetchField();
```

### Hooks and Events

**hook_mail()** - Email template system
```php
function avt_conference_mail($key, &$message, $params) {
  // Implement custom email templates
}
```

**WebformSubmissionCheckSubscriber** - Webform access control
```php
// Prevents unauthorized webform access
// Located in src/EventSubscriber/
```

### Adding New Payment Gateway

1. Add gateway type to `PaymentGatewayConfig.php`:
```php
'gateway_type' => [
  // ... existing
  'new_gateway' => $this->t('New Gateway'),
]
```

2. Add processing method to `PaymentService.php`:
```php
public function processNewGatewayPayment($transaction_id, $gateway_config) {
  // Implement gateway SDK integration
}
```

3. Update payment controller routing

4. Add to template dropdown

---

## 10. Troubleshooting

### Common Issues

**Problem:** Payment gateway not showing
**Solution:** 
- Check gateway is enabled in config
- Clear cache: `lando drush cr`
- Verify gateway configuration saved

**Problem:** Emails not sending
**Solution:**
- Check site email: `lando drush config:get system.site mail`
- Verify mail system configured
- Check mail logs: `/admin/reports/dblog`

**Problem:** Payment proof upload fails
**Solution:**
- Check private files directory exists
- Verify directory permissions: `chmod 755 private/`
- Check file size (5MB limit)
- Verify allowed extensions: pdf, png, jpg, jpeg

**Problem:** Transactions not appearing
**Solution:**
- Verify database table exists:
  ```sql
  SHOW TABLES LIKE 'conference_payment_transactions';
  ```
- Check service is registered in `avt_conference.services.yml`
- Clear cache

**Problem:** 404 on payment routes
**Solution:**
- Clear routing cache: `lando drush cr`
- Rebuild registry: `lando drush rebuild`
- Check `avt_conference.routing.yml` syntax

### Debug Mode

Enable Drupal logging:
```php
// In settings.php
$config['system.logging']['error_level'] = 'verbose';
```

Check logs:
```bash
lando drush watchdog:show --type=avt_conference
```

### Performance Optimization

**Database Indexes:**
All critical fields indexed (user_id, conference_id, status, etc.)

**Caching:**
- Config entities cached automatically
- Service definitions cached
- Use cache tags for custom caching

**Query Optimization:**
- Use pagination for large result sets
- Filter queries at database level
- Avoid loading full entities when not needed

---

## 11. Production Deployment

### Pre-Deployment Checklist

- [ ] Update bank details in payment template
- [ ] Configure live payment gateway credentials
- [ ] Set site email address
- [ ] Test email delivery
- [ ] Disable test mode on gateways
- [ ] Configure webhook URLs
- [ ] Set up SSL certificate
- [ ] Test payment flow end-to-end
- [ ] Configure file permissions
- [ ] Set up backup system
- [ ] Configure error logging
- [ ] Test CSV export
- [ ] Review permission assignments

### Deployment Commands

```bash
# Export configuration
lando drush cex -y

# On production: Import configuration
drush cim -y

# Run database updates
drush updatedb -y

# Clear cache
drush cr

# Check status
drush status
```

### Post-Deployment Verification

1. Create test conference
2. Test registration with payment (test mode)
3. Test offline payment upload
4. Verify email notifications
5. Check admin dashboard loads
6. Test transaction filtering
7. Verify CSV export works
8. Test payment verification workflow
9. Check user dashboard access
10. Verify permission restrictions

### Monitoring

**Log locations:**
- Drupal logs: `/admin/reports/dblog`
- Payment logs: Filter by 'avt_conference'
- Email logs: Filter by 'mail'
- Error logs: Check server error logs

**Set up alerts for:**
- Failed payment processing
- Email delivery failures
- High volume of pending verifications
- Gateway API errors

---

## 12. Quick Reference

### Important URLs

**Admin:**
- `/admin/conference` - Main dashboard
- `/admin/conference/payments/dashboard` - Payment dashboard
- `/admin/conference/payments/transactions` - All transactions
- `/admin/conference/payment-gateways` - Gateway configuration

**User:**
- `/user/dashboard` - User dashboard
- `/conference/{nid}/registration/{sid}/payment` - Payment page
- `/conference/payment/{tid}/upload-proof` - Upload proof

**Configuration:**
- `/admin/webform` - Webform management
- `/admin/structure/types` - Content types
- `/admin/people/permissions` - Permissions

### Command Reference

```bash
# Clear cache
lando drush cr

# View payment logs
lando drush watchdog:show --type=avt_conference

# Check module status
lando drush pm:list --status=enabled | grep conference

# Export configuration
lando drush cex -y

# Database backup
lando drush sql:dump > backup.sql

# Check payment table
lando mysql conference_webdevu11 -e "SELECT COUNT(*) FROM conference_payment_transactions;"

# View recent transactions
lando mysql conference_webdevu11 -e "SELECT id, status, amount, created FROM conference_payment_transactions ORDER BY created DESC LIMIT 10;"
```

### Support Contacts

**Technical Issues:**
- Check documentation: `/admin/conference/guide`
- Review logs: `/admin/reports/dblog`
- Check issue queue: [Module repository]

---

**End of Guide**

*Last updated: November 29, 2024*
*Version: 2.0 (Phase 2 Complete)*
