# Dynamic Reference Fields in Hybrid Approach

## Overview
The hybrid approach can easily handle variable reference requirements (3, 5, or any number) and dynamic reference fields (mobile, additional info, etc.) through Webform's powerful conditional logic and the custom module's flexible processing.

## Implementation Strategy

### 1. **Flexible Reference Configuration**

#### Webform Configuration with Conditional Logic
```yaml
# Reference Configuration Section
reference_configuration:
  '#type': webform_section
  '#title': 'Reference Requirements'
  
  number_of_references:
    '#type': select
    '#title': 'Number of References Required'
    '#options':
      3: '3 References'
      4: '4 References' 
      5: '5 References'
    '#default_value': 3
    '#required': true

# Dynamic Reference Fields with States
references_section:
  '#type': webform_section
  '#title': 'Professional References'
  
  # Reference 1 (Always visible)
  reference_1:
    '#type': webform_section
    '#title': 'Reference 1'
    
    reference_1_name:
      '#type': textfield
      '#title': 'Full Name'
      '#required': true
      
    reference_1_email:
      '#type': email
      '#title': 'Email Address'
      '#required': true
      
    reference_1_mobile:
      '#type': tel
      '#title': 'Mobile Number'
      '#international': true
      '#required': false
      
    reference_1_title:
      '#type': textfield
      '#title': 'Job Title'
      '#required': true
      
    reference_1_company:
      '#type': textfield
      '#title': 'Company/Organization'
      '#required': true
      
    reference_1_relationship:
      '#type': select
      '#title': 'Relationship'
      '#options':
        supervisor: 'Direct Supervisor'
        manager: 'Manager'
        colleague: 'Colleague'
        client: 'Client'
        other: 'Other'
      '#required': true
      
    reference_1_years_known:
      '#type': number
      '#title': 'Years Known'
      '#min': 0
      '#max': 50
      
    reference_1_linkedin:
      '#type': url
      '#title': 'LinkedIn Profile (Optional)'
      
  # Reference 2 (Always visible)
  reference_2:
    '#type': webform_section
    '#title': 'Reference 2'
    # Same fields as reference_1...
    
  # Reference 3 (Always visible)
  reference_3:
    '#type': webform_section
    '#title': 'Reference 3'
    # Same fields as reference_1...
    
  # Reference 4 (Conditional - only if 4+ selected)
  reference_4:
    '#type': webform_section
    '#title': 'Reference 4'
    '#states':
      visible:
        - ':input[name="number_of_references"]': {value: '4'}
        - 'or'
        - ':input[name="number_of_references"]': {value: '5'}
    # Same fields as reference_1...
    
  # Reference 5 (Conditional - only if 5 selected)
  reference_5:
    '#type': webform_section
    '#title': 'Reference 5'
    '#states':
      visible:
        ':input[name="number_of_references"]': {value: '5'}
    # Same fields as reference_1...
```

### 2. **Form-Specific Reference Requirements**

#### Multiple Webform Templates
```yaml
# Job Application Form A (3 References)
webform_job_application_a:
  elements:
    reference_requirements:
      number_of_references:
        '#default_value': 3
        '#access': false  # Hidden, fixed at 3
    # Only show references 1-3

# Job Application Form B (5 References)  
webform_job_application_b:
  elements:
    reference_requirements:
      number_of_references:
        '#default_value': 5
        '#access': false  # Hidden, fixed at 5
    # Show all references 1-5

# Generic Application Form (User Choice)
webform_generic_application:
  elements:
    reference_requirements:
      number_of_references:
        '#type': select  # User can choose 3-5
```

### 3. **Dynamic Field Configuration**

#### Position-Specific Reference Fields
```yaml
# Executive Position - Requires additional fields
reference_fields_executive:
  reference_1_previous_salary_known:
    '#type': radios
    '#title': 'Does this reference know your previous salary?'
    '#options':
      yes: 'Yes'
      no: 'No'
    '#states':
      visible:
        ':input[name="position_type"]': {value: 'executive'}
        
  reference_1_management_experience:
    '#type': textarea
    '#title': 'Can comment on management experience?'
    '#states':
      visible:
        ':input[name="position_type"]': {value: 'executive'}

# Technical Position - Requires technical skills validation
reference_fields_technical:
  reference_1_technical_skills:
    '#type': checkboxes
    '#title': 'Can verify technical skills in:'
    '#options':
      programming: 'Programming'
      databases: 'Database Management'
      systems: 'System Administration'
    '#states':
      visible:
        ':input[name="position_type"]': {value: 'technical'}
```

### 4. **Custom Module - Dynamic Processing**

#### Flexible Reference Extraction
```php
<?php

/**
 * Service for handling dynamic reference processing
 */
class ReferenceService {
  
  /**
   * Extract references dynamically based on form configuration
   */
  public function extractReferences(WebformSubmissionInterface $submission) {
    $data = $submission->getData();
    $references = [];
    
    // Get the number of references required for this form
    $num_references = $this->getRequiredReferences($submission);
    
    // Extract references dynamically
    for ($i = 1; $i <= $num_references; $i++) {
      if (!empty($data["reference_{$i}_email"])) {
        $reference = $this->buildReferenceData($data, $i);
        if ($this->validateReference($reference)) {
          $references[] = $reference;
        }
      }
    }
    
    return $references;
  }
  
  /**
   * Build reference data dynamically based on available fields
   */
  private function buildReferenceData(array $data, int $index) {
    $reference = [
      'index' => $index,
      'name' => $data["reference_{$index}_name"] ?? '',
      'email' => $data["reference_{$index}_email"] ?? '',
      'title' => $data["reference_{$index}_title"] ?? '',
      'company' => $data["reference_{$index}_company"] ?? '',
      'relationship' => $data["reference_{$index}_relationship"] ?? '',
    ];
    
    // Add optional fields if they exist
    $optional_fields = [
      'mobile', 'years_known', 'linkedin', 'previous_salary_known',
      'management_experience', 'technical_skills'
    ];
    
    foreach ($optional_fields as $field) {
      $field_name = "reference_{$index}_{$field}";
      if (isset($data[$field_name])) {
        $reference[$field] = $data[$field_name];
      }
    }
    
    return $reference;
  }
  
  /**
   * Get required number of references for this webform
   */
  private function getRequiredReferences(WebformSubmissionInterface $submission) {
    $data = $submission->getData();
    $webform = $submission->getWebform();
    
    // Check if user selected number of references
    if (!empty($data['number_of_references'])) {
      return (int) $data['number_of_references'];
    }
    
    // Check webform-specific default
    $webform_config = $webform->getThirdPartySetting('reference_verification', 'config', []);
    if (!empty($webform_config['default_references'])) {
      return (int) $webform_config['default_references'];
    }
    
    // Fallback to counting actual reference fields
    return $this->countReferenceFields($data);
  }
  
  /**
   * Count how many reference fields have data
   */
  private function countReferenceFields(array $data) {
    $count = 0;
    for ($i = 1; $i <= 10; $i++) { // Check up to 10 possible references
      if (!empty($data["reference_{$i}_email"])) {
        $count++;
      }
    }
    return $count;
  }
}
```

### 5. **Configuration Management**

#### Webform-Specific Settings
```php
<?php

/**
 * Admin form to configure reference requirements per webform
 */
class WebformReferenceConfigForm extends FormBase {
  
  public function buildForm(array $form, FormStateInterface $form_state, $webform = NULL) {
    $config = $webform->getThirdPartySetting('reference_verification', 'config', []);
    
    $form['reference_config'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Reference Configuration'),
    ];
    
    $form['reference_config']['required_references'] = [
      '#type' => 'number',
      '#title' => $this->t('Required Number of References'),
      '#default_value' => $config['required_references'] ?? 3,
      '#min' => 1,
      '#max' => 10,
    ];
    
    $form['reference_config']['allow_user_choice'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Allow user to choose number of references'),
      '#default_value' => $config['allow_user_choice'] ?? FALSE,
    ];
    
    $form['reference_config']['additional_fields'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Additional Reference Fields'),
      '#options' => [
        'mobile' => $this->t('Mobile Number'),
        'linkedin' => $this->t('LinkedIn Profile'),
        'years_known' => $this->t('Years Known'),
        'technical_skills' => $this->t('Technical Skills Assessment'),
        'management_experience' => $this->t('Management Experience'),
        'salary_knowledge' => $this->t('Salary Knowledge'),
      ],
      '#default_value' => $config['additional_fields'] ?? [],
    ];
    
    return $form;
  }
}
```

### 6. **Email Template Adaptation**

#### Dynamic Email Content
```php
<?php

/**
 * Email service with dynamic template support
 */
class EmailService {
  
  /**
   * Send verification email with dynamic content
   */
  public function sendVerificationEmail($token_data, $reference_data, $submission) {
    $webform = $submission->getWebform();
    $config = $webform->getThirdPartySetting('reference_verification', 'config', []);
    
    // Build email variables dynamically
    $variables = [
      'candidate_name' => $submission->getData()['full_name'],
      'reference_name' => $reference_data['name'],
      'verification_link' => $this->buildVerificationLink($token_data['token']),
      'additional_fields' => $this->buildAdditionalFieldsText($reference_data, $config),
    ];
    
    // Use different templates based on configuration
    $template = $this->getEmailTemplate($webform, $config);
    $body = $this->tokenService->replace($template, $variables);
    
    $this->mailManager->mail(
      'reference_verification',
      'verification_request',
      $reference_data['email'],
      'en',
      ['body' => $body, 'subject' => $this->getEmailSubject($variables)]
    );
  }
  
  /**
   * Build additional fields text for email
   */
  private function buildAdditionalFieldsText($reference_data, $config) {
    $additional_info = [];
    
    if (!empty($reference_data['mobile'])) {
      $additional_info[] = "Mobile: {$reference_data['mobile']}";
    }
    
    if (!empty($reference_data['linkedin'])) {
      $additional_info[] = "LinkedIn: {$reference_data['linkedin']}";
    }
    
    if (!empty($reference_data['years_known'])) {
      $additional_info[] = "Years Known: {$reference_data['years_known']}";
    }
    
    return implode("\n", $additional_info);
  }
}
```

### 7. **Verification Form Adaptation**

#### Dynamic Verification Questions
```php
<?php

/**
 * Reference verification form with dynamic fields
 */
class ReferenceVerificationForm extends FormBase {
  
  public function buildForm(array $form, FormStateInterface $form_state, $token = NULL) {
    $token_data = $this->tokenService->getTokenData($token);
    $submission = $this->loadSubmission($token_data['submission_id']);
    $webform = $submission->getWebform();
    $config = $webform->getThirdPartySetting('reference_verification', 'config', []);
    
    // Standard verification fields
    $form['verification_status'] = [
      '#type' => 'radios',
      '#title' => $this->t('Verification Status'),
      '#options' => [
        'approve' => $this->t('I can verify and recommend this candidate'),
        'reject' => $this->t('I cannot verify this candidate'),
      ],
      '#required' => TRUE,
    ];
    
    // Add dynamic fields based on configuration
    if (!empty($config['additional_fields']['technical_skills'])) {
      $form['technical_assessment'] = [
        '#type' => 'fieldset',
        '#title' => $this->t('Technical Skills Assessment'),
        '#states' => [
          'visible' => [
            ':input[name="verification_status"]' => ['value' => 'approve'],
          ],
        ],
      ];
      
      $form['technical_assessment']['programming_skills'] = [
        '#type' => 'select',
        '#title' => $this->t('Programming Skills'),
        '#options' => [
          'excellent' => $this->t('Excellent'),
          'good' => $this->t('Good'),
          'average' => $this->t('Average'),
          'unknown' => $this->t('Cannot Assess'),
        ],
      ];
    }
    
    if (!empty($config['additional_fields']['management_experience'])) {
      $form['management_assessment'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Management Experience Comments'),
        '#states' => [
          'visible' => [
            ':input[name="verification_status"]' => ['value' => 'approve'],
          ],
        ],
      ];
    }
    
    return $form;
  }
}
```

## Benefits of This Approach

### ✅ **Maximum Flexibility**
1. **Variable reference counts** (3, 4, 5, or any number)
2. **Dynamic field addition** (mobile, LinkedIn, custom fields)
3. **Position-specific requirements** (technical, executive, etc.)
4. **Form-specific configurations** per webform

### ✅ **Easy Configuration**
1. **Admin interface** to configure each webform
2. **Conditional logic** in Webform UI
3. **No code changes** for new requirements
4. **Template-based** email customization

### ✅ **Scalability**
1. **Supports unlimited** reference fields
2. **Custom field types** can be added
3. **Different workflows** per form type
4. **Multi-language support** ready

### ✅ **User Experience**
1. **Clean, conditional forms** (only show relevant fields)
2. **Professional verification** experience
3. **Mobile-responsive** design
4. **Progress indicators** for complex forms

This hybrid approach gives you unlimited flexibility to handle any reference requirements while maintaining a clean, professional user experience!
