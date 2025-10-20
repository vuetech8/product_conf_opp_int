# Hybrid Webform + Custom Module Solution

## Why Hybrid is the Best Approach

### 1. **Webform Handles Form Structure**
- Main candidate application form
- Reference fields (can be placed anywhere)
- Admin review fields (hidden from frontend)
- Built-in validation and user experience

### 2. **Custom Module Handles Verification Logic**
- Unique verification links with tokens
- External reference verification pages
- Automated email workflows
- Security and tracking

## Detailed Implementation Strategy

### Webform Configuration

#### Main Form Structure
```yaml
# Candidate Information (Page 1)
candidate_info:
  full_name: textfield
  email: email
  phone: tel
  position: select

# Reference Fields (Can be anywhere in form)
references_section:
  reference_1:
    reference_1_name: textfield
    reference_1_email: email
    reference_1_title: textfield
    reference_1_company: textfield
    reference_1_relationship: select
  
  reference_2:
    # Similar structure...
  
  reference_3:
    # Similar structure...

# Admin Section (Hidden from Frontend)
admin_review_section:
  '#access_create_roles': ['administrator', 'hr_manager']
  '#access_update_roles': ['administrator', 'hr_manager']
  '#access_view_roles': ['administrator', 'hr_manager']
  
  # Reference Status (Auto-populated by module)
  reference_1_status:
    '#type': textfield
    '#readonly': true
    '#default_value': 'Pending'
  
  reference_1_feedback:
    '#type': textarea
    '#readonly': true
  
  reference_1_rating:
    '#type': number
    '#readonly': true
    
  # Admin Fields
  admin_status:
    '#type': select
    '#options':
      pending: 'Pending Review'
      approved: 'Approved'
      rejected: 'Rejected'
      
  admin_notes:
    '#type': textarea
    '#title': 'Internal Notes'
    
  admin_score:
    '#type': number
    '#title': 'Overall Score'
```

### Security Implementation

#### Field Access Control
```yaml
# In webform configuration
admin_review_section:
  '#access_create_roles': ['administrator', 'hr_manager']
  '#access_update_roles': ['administrator', 'hr_manager'] 
  '#access_view_roles': ['administrator', 'hr_manager']
  '#states':
    invisible:
      - ':input[name="current_user_role"]': {value: 'authenticated'}
```

#### Custom Module Security
- Tokens expire after 30 days
- One-time use verification links
- IP tracking for submissions
- CSRF protection on all forms
- Rate limiting on verification attempts

### Workflow Process

#### 1. **Form Submission Process**
```php
// Custom Webform Handler
public function submitForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
  
  // Extract reference data
  $references = $this->extractReferenceData($webform_submission);
  
  // Generate verification tokens
  foreach ($references as $reference) {
    $token = $this->tokenService->generateToken(
      $webform_submission->id(),
      $reference['email'],
      $reference['name']
    );
    
    // Send verification email
    $this->emailService->sendVerificationEmail($token, $reference, $webform_submission);
  }
  
  // Update admin fields with initial status
  $this->updateAdminFields($webform_submission, $references);
}
```

#### 2. **Reference Verification Process**
```php
// External verification page: /reference/verify/{token}
public function verifyReference($token) {
  // Validate token
  $token_data = $this->tokenService->validateToken($token);
  
  if (!$token_data) {
    return $this->redirect('reference_verification.expired');
  }
  
  // Load submission data
  $submission = $this->webformSubmissionStorage->load($token_data['submission_id']);
  
  // Display verification form with candidate info
  return [
    '#theme' => 'reference_verification_form',
    '#candidate_data' => $this->extractCandidateData($submission),
    '#verification_form' => $this->formBuilder->getForm(ReferenceVerificationForm::class, $token),
  ];
}
```

#### 3. **Admin Review Integration**
```php
// When reference submits feedback
public function submitReferenceFeedback($token, $feedback_data) {
  // Save feedback to database
  $this->referenceService->saveFeedback($token, $feedback_data);
  
  // Update webform submission admin fields
  $this->updateWebformSubmission($token, $feedback_data);
  
  // Send notification to admin
  $this->emailService->sendAdminNotification($token, $feedback_data);
}

private function updateWebformSubmission($token, $feedback_data) {
  $token_data = $this->tokenService->getTokenData($token);
  $submission = $this->webformSubmissionStorage->load($token_data['submission_id']);
  
  // Update reference status fields in webform
  $data = $submission->getData();
  $data["reference_{$token_data['reference_index']}_status"] = $feedback_data['status'];
  $data["reference_{$token_data['reference_index']}_feedback"] = $feedback_data['feedback'];
  $data["reference_{$token_data['reference_index']}_rating"] = $feedback_data['rating'];
  
  $submission->setData($data);
  $submission->save();
}
```

### Advantages of This Hybrid Approach

#### ✅ **Security Benefits**
1. **Admin fields are completely hidden** from frontend users
2. **Role-based access control** at Webform level
3. **External verification** prevents form manipulation
4. **Token-based security** for reference verification
5. **Audit trail** of all actions

#### ✅ **Flexibility Benefits**
1. **Reference fields can be placed anywhere** in the form
2. **Easy to add/remove reference fields** without code changes
3. **Admin can configure** number of required references
4. **Form structure is maintained** in Webform UI
5. **Easy to export/import** form configurations

#### ✅ **User Experience Benefits**
1. **Familiar Webform interface** for form building
2. **Progressive enhancement** with custom functionality
3. **Clean separation** of concerns
4. **Professional verification pages** for references
5. **Real-time status updates** for admins

#### ✅ **Maintenance Benefits**
1. **Leverage Webform's stability** and updates
2. **Custom code focused** on unique requirements
3. **Easy to debug** and troubleshoot
4. **Standard Drupal patterns** for developers
5. **Future-proof architecture**

## Implementation Example

### Webform Handler Integration
```php
/**
 * Custom Webform Handler Plugin
 */
class ReferenceVerificationHandler extends WebformHandlerBase {
  
  public function submitForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    
    $data = $webform_submission->getData();
    
    // Extract all reference fields dynamically
    $references = [];
    for ($i = 1; $i <= 5; $i++) {
      if (!empty($data["reference_{$i}_email"])) {
        $references[] = [
          'index' => $i,
          'name' => $data["reference_{$i}_name"],
          'email' => $data["reference_{$i}_email"],
          'title' => $data["reference_{$i}_title"],
          'company' => $data["reference_{$i}_company"],
          'relationship' => $data["reference_{$i}_relationship"],
        ];
      }
    }
    
    // Process each reference
    foreach ($references as $reference) {
      $this->processReference($webform_submission, $reference);
    }
  }
  
  private function processReference($submission, $reference) {
    // Generate token
    $token = $this->tokenService->generateToken(
      $submission->id(),
      $reference['email'],
      $reference['name']
    );
    
    // Send verification email
    $this->emailService->sendVerificationEmail($token, $reference, $submission);
    
    // Initialize admin status fields
    $data = $submission->getData();
    $data["reference_{$reference['index']}_status"] = 'Email Sent';
    $data["reference_{$reference['index']}_sent_date"] = date('Y-m-d H:i:s');
    $submission->setData($data);
    $submission->save();
  }
}
```

### Form View Integration
```php
/**
 * When viewing the form, all data is visible including reference feedback
 */
public function viewSubmission(WebformSubmissionInterface $submission) {
  
  // Get all submission data
  $data = $submission->getData();
  
  // Admins see everything including:
  // - Original application data
  // - Reference contact information  
  // - Reference verification status
  // - Reference feedback and ratings
  // - Admin notes and decisions
  
  // Frontend users see only their own data
  // Admin fields are automatically hidden by Webform access control
  
  return $submission->getWebform()->getSubmissionForm($submission, 'default');
}
```

## Conclusion

The **Hybrid Webform + Custom Module** approach is definitely the best solution because:

1. **Maximum Security**: Admin fields are protected by Webform's access control
2. **Ultimate Flexibility**: Reference fields can be placed anywhere in the form
3. **Professional Experience**: External verification pages for references
4. **Easy Maintenance**: Leverage Webform's proven stability
5. **Future-Proof**: Can easily extend functionality

This approach gives you the best of both worlds - Webform's powerful form building capabilities with custom verification logic where needed.