# Payment Gateway Implementation - Phase 2 Complete

## Overview
This document details the payment gateway infrastructure implemented for the conference management system, supporting online payments (Razorpay, PayPal, Stripe) and offline payment verification.

## Implementation Date
**Completed:** November 29, 2024

## Components Implemented

### 1. Database Schema

#### Table: `conference_payment_transactions`
Stores all payment transaction records with the following fields:
- `id` - Primary key, auto-increment
- `registration_id` - Links to webform submission ID
- `user_id` - User making the payment
- `conference_id` - Conference node ID
- `amount` - Payment amount (DECIMAL 10,2)
- `currency` - 3-letter currency code (INR, USD, EUR, GBP)
- `payment_method` - Gateway type (razorpay, paypal, stripe, offline)
- `transaction_id` - Gateway transaction reference
- `status` - Payment status (pending, success, failed, refunded, pending_verification)
- `payment_date` - Unix timestamp of payment completion
- `payment_proof_fid` - File ID for offline payment proof upload
- `verified_by` - User ID who verified the payment
- `verification_date` - Unix timestamp of verification
- `gateway_response` - JSON encoded gateway response data
- `created` - Record creation timestamp
- `changed` - Last update timestamp

**Indexes:**
- registration_id, user_id, conference_id, status, payment_method, created

#### Table: `conference_attendance`
Prepared for future check-in/badge/certificate tracking:
- `id`, `user_id`, `conference_id`, `session_id`
- `check_in_time`, `check_out_time`, `qr_code`
- `badge_generated`, `certificate_generated`, `created`

### 2. Configuration Entity: PaymentGatewayConfig

**File:** `src/Entity/PaymentGatewayConfig.php`

**Purpose:** Stores payment gateway credentials and settings as configuration entities.

**Fields:**
- `id` - Machine name
- `label` - Human-readable label
- `gateway_type` - razorpay | paypal | stripe
- `api_key` - Gateway API key
- `api_secret` - Gateway API secret
- `webhook_secret` - Webhook verification secret
- `test_mode` - Boolean for test/live mode
- `currency` - Default currency (INR, USD, EUR, GBP)
- `status` - Enabled/disabled

**Methods:**
- `getGatewayType()` - Returns gateway type
- `getApiKey()` - Returns API key
- `isTestMode()` - Returns test mode status
- `getCurrency()` - Returns currency code

**Handlers:**
- List Builder: `PaymentGatewayConfigListBuilder`
- Forms: `PaymentGatewayConfigForm` (add/edit), `EntityDeleteForm` (delete)
- Route Provider: `AdminHtmlRouteProvider`

### 3. Service: PaymentService

**File:** `src/Service/PaymentService.php`

**Service ID:** `avt_conference.payment_service`

**Dependencies:**
- `@database` - Database connection
- `@entity_type.manager` - Entity type manager
- `@current_user` - Current user service
- `@logger.factory` - Logger factory
- `@messenger` - Messenger service

**Key Methods:**

#### Transaction Management
- `createTransaction($data)` - Creates new payment transaction record
- `updateTransaction($id, $data)` - Updates transaction status/data
- `getTransaction($id)` - Retrieves transaction by ID
- `getTransactionByRegistration($registration_id)` - Gets transaction for a registration
- `getUserTransactions($user_id, $status)` - Gets all user transactions
- `getConferenceTransactions($conference_id, $status)` - Gets all conference transactions

#### Gateway Processing (Stub Implementation)
- `processRazorpayPayment($transaction_id, $gateway_config)` - TODO: Integrate Razorpay SDK
- `processPayPalPayment($transaction_id, $gateway_config)` - TODO: Integrate PayPal SDK
- `processStripePayment($transaction_id, $gateway_config)` - TODO: Integrate Stripe SDK

#### Verification & Reporting
- `verifyOfflinePayment($transaction_id, $verifier_id)` - Admin verification of offline payments
- `getPaymentStatistics($conference_id)` - Revenue and transaction stats
- `generateReceipt($transaction_id)` - Generates payment receipt (TODO)

### 4. Admin Interface

#### Payment Gateway Management
**Route:** `/admin/conference/payment-gateways`

**List Builder:** `src/Entity/PaymentGatewayConfigListBuilder.php`
- Displays configured gateways
- Shows: Label, Machine name, Gateway Type, Currency, Test Mode, Status
- Operations: Edit, Delete, Test (future)

**Form:** `src/Form/PaymentGatewayConfigForm.php`
- Add/Edit gateway configurations
- Fields: Label, ID, Gateway Type, API Key, API Secret, Webhook Secret, Test Mode, Currency, Status
- Validates required fields
- Success message on save

**Routes:**
- Collection: `entity.payment_gateway_config.collection`
- Add: `entity.payment_gateway_config.add_form`
- Edit: `entity.payment_gateway_config.edit_form`
- Delete: `entity.payment_gateway_config.delete_form`

### 5. User Payment Flow

#### PaymentController

**File:** `src/Controller/PaymentController.php`

**Methods:**

##### `paymentPage(NodeInterface $conference, $submission_id)`
**Route:** `/conference/{conference}/registration/{submission_id}/payment`
**Purpose:** Displays payment options page
**Features:**
- Verifies user owns the registration
- Checks for existing payments
- Displays registration fee
- Lists available online gateways
- Shows offline payment option with bank details
- Uses template: `payment-page.html.twig`

##### `initiatePayment(Request $request, NodeInterface $conference, $submission_id)`
**Route:** `/conference/{conference}/registration/{submission_id}/payment/initiate` (POST)
**Purpose:** Processes payment initiation
**Flow:**
1. Validates user ownership
2. Gets selected gateway and payment method
3. Creates transaction record
4. For offline: redirects to proof upload
5. For online: calls gateway-specific processing method
6. Redirects to gateway payment page or shows error

##### `uploadPaymentProof($transaction_id)`
**Route:** `/conference/payment/{transaction_id}/upload-proof`
**Purpose:** Displays upload form for offline payment proof
**Features:**
- Verifies user ownership
- Shows transaction amount
- Renders `PaymentProofUploadForm`

##### `paymentCallback(Request $request, $gateway_type)`
**Route:** `/conference/payment/callback/{gateway_type}`
**Purpose:** Handles gateway webhook/callback
**Notes:** Stub for future gateway SDK integration

### 6. Payment Proof Upload Form

**File:** `src/Form/PaymentProofUploadForm.php`

**Form ID:** `payment_proof_upload_form`

**Fields:**
- `payment_proof` - Managed file upload (PDF, PNG, JPG, max 5MB)
- `transaction_reference` - Text field for bank reference number
- `payment_date` - Date field for payment date
- `notes` - Textarea for additional information

**Upload Location:** `private://payment_proofs` (secure, not publicly accessible)

**Submission:**
- Marks file as permanent
- Updates transaction with: payment_proof_fid, transaction_id, payment_date, gateway_response
- Sets status to `pending_verification`
- Redirects to user dashboard with success message

### 7. Template: Payment Page

**File:** `templates/payment-page.html.twig`

**Variables:**
- `conference` - Conference node
- `submission` - Webform submission
- `registration_fee` - Fee amount
- `gateways` - Available payment gateways
- `existing_transaction` - Current transaction (if any)

**Sections:**
1. **Payment Header** - Conference title and dates
2. **Payment Details** - Registration fee amount
3. **Transaction Status** - Shows existing transaction status if applicable
4. **Payment Options:**
   - **Online Payment:** Radio buttons for each enabled gateway
   - **Offline Payment:** Bank details and upload option

**Form Actions:**
- Submit to `avt_conference.initiate_payment`
- Includes CSRF token

**Theme Hook:** Registered in `avt_conference.module` as `payment_page`

## File Structure

```
avt_conference/
├── avt_conference.install (updated)
│   └── hook_schema() - Defines database tables
│   └── avt_conference_update_9001() - Creates tables
├── avt_conference.services.yml (updated)
│   └── avt_conference.payment_service - PaymentService registration
├── avt_conference.routing.yml (updated)
│   └── Payment gateway management routes
│   └── Payment processing routes
├── avt_conference.module (updated)
│   └── payment_page theme hook
├── src/
│   ├── Entity/
│   │   ├── PaymentGatewayConfig.php (new)
│   │   └── PaymentGatewayConfigListBuilder.php (new)
│   ├── Service/
│   │   └── PaymentService.php (new)
│   ├── Controller/
│   │   └── PaymentController.php (new)
│   └── Form/
│       ├── PaymentGatewayConfigForm.php (new)
│       └── PaymentProofUploadForm.php (new)
└── templates/
    └── payment-page.html.twig (new)
```

## Routes Summary

### Admin Routes (require 'administer site configuration')
- `entity.payment_gateway_config.collection` - List gateways
- `entity.payment_gateway_config.add_form` - Add gateway
- `entity.payment_gateway_config.edit_form` - Edit gateway
- `entity.payment_gateway_config.delete_form` - Delete gateway

### User Routes (require 'access user dashboard' + logged in)
- `avt_conference.payment_page` - Payment options page
- `avt_conference.initiate_payment` - Process payment (POST)
- `avt_conference.upload_payment_proof` - Upload proof page

### Public Routes
- `avt_conference.payment_callback` - Gateway webhook (no auth required)

## Usage Guide

### For Administrators

#### 1. Configure Payment Gateway
1. Navigate to `/admin/conference/payment-gateways`
2. Click "Add Payment Gateway"
3. Fill in:
   - Label: e.g., "Razorpay Production"
   - Machine name: e.g., "razorpay_prod"
   - Gateway Type: Select Razorpay/PayPal/Stripe
   - API Key: Your gateway API key
   - API Secret: Your gateway secret key
   - Webhook Secret: For payment callbacks
   - Test Mode: Check for testing, uncheck for live
   - Currency: Select INR/USD/EUR/GBP
   - Enabled: Check to activate
4. Save configuration

#### 2. Verify Offline Payments
1. Access payment transaction reports (to be built in Phase 3)
2. View transactions with status "pending_verification"
3. Download/view uploaded payment proof
4. Call `PaymentService::verifyOfflinePayment($transaction_id, $admin_uid)`
5. Status changes to "success" or "failed"

### For Users (Conference Participants)

#### 1. Online Payment Flow
1. Complete conference registration webform
2. Redirected to payment page: `/conference/{nid}/registration/{sid}/payment`
3. Select online payment gateway (Razorpay/PayPal/Stripe)
4. Click "Proceed to Payment"
5. Redirected to gateway payment page
6. Complete payment on gateway site
7. Redirected back to dashboard with payment confirmation

#### 2. Offline Payment Flow
1. Complete conference registration webform
2. Redirected to payment page
3. Note bank account details
4. Make bank transfer/payment offline
5. Click "I Have Made Offline Payment"
6. Upload payment proof:
   - Select file (receipt/screenshot)
   - Enter transaction reference number
   - Select payment date
   - Add notes if needed
7. Submit form
8. Status: "Pending Verification"
9. Wait for admin verification
10. Receive email confirmation (Phase 3)

## Security Features

1. **Private File Storage:** Payment proofs stored in `private://` directory
2. **Access Control:** 
   - Users can only access their own transactions
   - Gateway management requires admin permission
3. **CSRF Protection:** All forms include Drupal token
4. **Validation:**
   - File type validation (PDF, PNG, JPG only)
   - File size limit (5MB)
   - Required fields enforced
5. **Logging:** All payment operations logged via logger.factory

## Database Operations

### Creating a Transaction
```php
$payment_service = \Drupal::service('avt_conference.payment_service');
$transaction_id = $payment_service->createTransaction([
  'registration_id' => 123,
  'user_id' => 5,
  'conference_id' => 10,
  'amount' => 5000.00,
  'currency' => 'INR',
  'payment_method' => 'razorpay',
  'status' => 'pending',
]);
```

### Updating Transaction Status
```php
$payment_service->updateTransaction($transaction_id, [
  'status' => 'success',
  'transaction_id' => 'pay_XXXXXXXXXX',
  'payment_date' => time(),
]);
```

### Retrieving Transactions
```php
// By ID
$transaction = $payment_service->getTransaction($transaction_id);

// By registration
$transaction = $payment_service->getTransactionByRegistration($submission_id);

// By user
$transactions = $payment_service->getUserTransactions($user_id, 'success');

// By conference
$transactions = $payment_service->getConferenceTransactions($conference_id);
```

## Future Work (Phase 3)

### 1. Gateway SDK Integration
- Install Razorpay PHP SDK: `composer require razorpay/razorpay`
- Install PayPal SDK: `composer require paypal/paypal-checkout-sdk`
- Install Stripe SDK: `composer require stripe/stripe-php`
- Implement actual payment processing in PaymentService methods
- Handle webhook verification and callback processing

### 2. Admin Reports Interface
- Payment transactions list with filters (status, date, gateway)
- Revenue dashboard with statistics
- Export transactions to CSV/Excel
- Pending verification queue for offline payments
- One-click verification/rejection buttons

### 3. Email Notifications
- Payment confirmation emails
- Payment receipt with PDF attachment
- Payment reminder emails for incomplete registrations
- Verification notification for offline payments
- Payment failure alerts

### 4. Conference Fee Configuration
- Add `field_registration_fee` to conference content type
- Multiple fee tiers (early bird, regular, student, etc.)
- Discount codes/coupons
- Group registration discounts

### 5. Payment Reports
- Transaction history view for users
- Invoice generation
- Refund processing interface
- Tax/GST invoice generation (Indian requirements)

### 6. Additional Features
- Payment status webhooks to update webform submission
- Automatic email reminders for unpaid registrations
- Partial payment support
- Multiple currency conversion
- Payment plan/installments

## Testing Checklist

- [ ] Configure test payment gateway with test mode enabled
- [ ] Test online payment flow (will fail without SDK, expected)
- [ ] Test offline payment proof upload
- [ ] Verify file uploads to private directory
- [ ] Test transaction status updates
- [ ] Verify access control (users can't access others' transactions)
- [ ] Test admin gateway configuration CRUD operations
- [ ] Verify database table creation
- [ ] Check service injection and dependency resolution
- [ ] Validate form submissions and redirects

## Known Limitations

1. **Gateway SDKs Not Integrated:** Online payment will fail at gateway processing step
2. **Webhook Handling:** Callback processing is stubbed, needs implementation
3. **Email System:** No email notifications implemented yet
4. **Admin Interface:** No UI for viewing/managing transactions
5. **Receipt Generation:** Not implemented
6. **Conference Fee Field:** Must be added manually to conference content type

## Deployment Notes

### Database Updates
Run after deploying code:
```bash
lando drush updatedb
# or manually:
lando drush sql-query "CREATE TABLE IF NOT EXISTS conference_payment_transactions (...)"
```

### Cache Clear
Required after deployment:
```bash
lando drush cr
```

### Configuration Export
After configuring gateways in UI:
```bash
lando drush cex -y
```

### File Permissions
Ensure private files directory is writable:
```bash
chmod 755 private/
```

## Troubleshooting

### Issue: Gateway configuration not saving
- Check database for `config` table
- Verify `avt_conference.payment_gateway_config.*` entries
- Clear cache: `lando drush cr`

### Issue: Payment proof upload fails
- Check private files directory exists and is writable
- Verify file size is under 5MB
- Check allowed extensions (pdf, png, jpg, jpeg)

### Issue: Transaction not created
- Check `conference_payment_transactions` table exists
- Verify PaymentService is properly injected
- Check Drupal logs: `/admin/reports/dblog`

### Issue: Routes not found
- Clear cache: `lando drush cr`
- Verify routing.yml syntax
- Check controller namespace and class name

## Conclusion

Phase 2 payment gateway infrastructure is now complete with:
- ✅ Database schema for transactions and attendance
- ✅ PaymentGatewayConfig entity for managing gateways
- ✅ PaymentService for all transaction operations
- ✅ Admin interface for gateway configuration
- ✅ User payment flow with online/offline options
- ✅ Payment proof upload for offline payments
- ✅ Secure file storage and access control

**Next Steps:** Phase 3 will focus on admin reporting, email notifications, and actual gateway SDK integration.
