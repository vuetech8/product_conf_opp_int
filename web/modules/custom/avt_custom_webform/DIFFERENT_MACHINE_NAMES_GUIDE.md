# Different Machine Names for Reference Fields - Complete Guide

## ✅ **ANSWER: YES - Each Webform Can Have Different Machine Names**

You can absolutely create **different machine names** for reference fields across different webforms. The AVT Custom Webform system is designed to handle this through **per-webform configuration**.

## 🎯 **How Different Machine Names Work**

### Example Scenario: 3 Different Webforms

**1. Job Application Form** (`job_application`)
```yaml
employee_references:  # ← Custom machine name
  '#type': webform_composite
  '#title': 'Employment References'
  '#multiple': true
  '#element':
    email:
      '#type': email
      '#title': 'Reference Email'
    name:
      '#type': textfield  
      '#title': 'Reference Name'
```

**2. Academic Application** (`academic_fellowship`)
```yaml
academic_recommenders:  # ← Different machine name  
  '#type': webform_composite
  '#title': 'Academic Recommenders'
  '#multiple': true
  '#element':
    email:
      '#type': email
      '#title': 'Professor Email'
    name:
      '#type': textfield
      '#title': 'Professor Name'
```

**3. Research Proposal** (`research_grant`)
```yaml
scientific_referees:  # ← Another different machine name
  '#type': webform_composite
  '#title': 'Scientific Referees'  
  '#multiple': true
  '#element':
    email:
      '#type': email
      '#title': 'Scientist Email'
    name:
      '#type': textfield
      '#title': 'Scientist Name'
```

## ⚙️ **Configuration in Admin Settings**

Go to: `/admin/config/avt-custom-webform/settings`

Each webform gets **its own mapping section**:

```
📋 Webform Configuration
├── ✓ Job Application Form
├── ✓ Academic Fellowship  
└── ✓ Research Grant

📂 Reference Field Mapping
├── 📝 Job Application Form
│   ├── Reference Field: [employee_references ▼]
│   ├── Expected Count: 3
│   ├── Email Subfield: "email"
│   └── Name Subfield: "name"
│
├── 📝 Academic Fellowship
│   ├── Reference Field: [academic_recommenders ▼]
│   ├── Expected Count: 5
│   ├── Email Subfield: "email" 
│   └── Name Subfield: "name"
│
└── 📝 Research Grant
    ├── Reference Field: [scientific_referees ▼]
    ├── Expected Count: 2
    ├── Email Subfield: "email"
    └── Name Subfield: "name"
```

## 🔄 **System Enhancement: Automatic Detection**

The system has been enhanced to **automatically detect** composite fields in your webforms:

### What Gets Detected:
- ✅ **Webform Composite fields** (`#type: webform_composite`)
- ✅ **Fields with email + name subfields** (automatic recognition)
- ✅ **Fields with names containing "refer" or "recomm"** (smart detection)
- ✅ **Custom machine names** (any name you create)

### Fallback Options:
If no fields are detected, these defaults appear:
- `references` → "References"
- `referee_details` → "Referee Details"
- `reference_contacts` → "Reference Contacts"  
- `recommenders` → "Recommenders"

## 📋 **Step-by-Step Setup for Different Machine Names**

### Step 1: Create Webforms with Different Field Names

**Webform A**: Use machine name `job_references`
**Webform B**: Use machine name `academic_refs`
**Webform C**: Use machine name `professional_contacts`

### Step 2: Enable Webforms in Global Settings
1. Go to `/admin/config/avt-custom-webform/settings`
2. Check all webforms you want to enable
3. Each will get its own configuration section

### Step 3: Configure Field Mapping Per Webform
For **each enabled webform**:
1. Expand its configuration section
2. Select the **Reference Field** from dropdown (your custom machine name will appear)
3. Set **Expected Reference Count** (can be different per webform)
4. Configure **Email/Name Subfield Keys** (usually same: `email`, `name`)

### Step 4: Add Webform Handler to Each Form
For each webform at `/admin/structure/webform/manage/WEBFORM_ID/handlers`:
1. Add "AVT Reference Verification Handler"
2. The handler will automatically use the global field mapping you configured

## 🎯 **Real-World Examples**

### University Application System
```
📝 Undergraduate Application → field: `undergrad_references`
📝 Graduate Application → field: `graduate_recommenders` 
📝 PhD Application → field: `doctoral_referees`
📝 Faculty Position → field: `academic_references`
```

### Job Portal System  
```
📝 Entry Level Jobs → field: `entry_level_refs`
📝 Management Positions → field: `management_references`
📝 Technical Roles → field: `technical_contacts`
📝 Executive Positions → field: `executive_references`
```

### Grant Application System
```
📝 Research Grants → field: `research_referees`
📝 Innovation Grants → field: `innovation_recommenders`
📝 Startup Funding → field: `business_references`
```

## ✅ **Key Benefits of Different Machine Names**

### 1. **Semantic Clarity**
- `job_references` is clearer than generic `references`
- `academic_recommenders` vs `professional_contacts`
- Field names match the context and purpose

### 2. **Different Requirements Per Form**
- **Job applications**: 3 references required
- **Academic positions**: 5 recommenders required  
- **Research grants**: 2 referees required

### 3. **Flexible Email Content**
- Different email templates per webform type
- Context-appropriate subject lines
- Customized instructions for different reference types

### 4. **Separate Data Tracking**
- Analytics per application type
- Different completion rates
- Type-specific reporting

## 🛠 **Technical Implementation**

### Database Storage
Each reference is stored with:
- `webform_id`: Links to specific webform
- `reference_field`: Stores the actual field machine name used
- `webform_submission_id`: Links to submission

### Configuration Storage  
```php
// Stored in config: avt_custom_webform.settings
reference_field_mapping:
  job_application:
    reference_field: 'job_references'
    reference_count: 3
    email_subfield: 'email'
    name_subfield: 'name'
  academic_fellowship:
    reference_field: 'academic_recommenders'  
    reference_count: 5
    email_subfield: 'email'
    name_subfield: 'name'
```

## 🔧 **Best Practices**

### 1. **Naming Convention**
- Use descriptive names: `academic_references` not `refs1`
- Include context: `job_references`, `research_referees`
- Be consistent within your site

### 2. **Subfield Standards**
- Keep `email` and `name` subfield keys consistent
- Use same structure across all reference fields
- Add optional `position` or `title` subfields as needed

### 3. **Documentation**
- Document your field naming scheme
- Keep track of which webforms use which field names
- Maintain consistency in new webforms

## 🎉 **Summary**

**YES** - Each webform can absolutely have **different machine names** for reference fields:

- ✅ **Fully Supported**: Each webform gets individual configuration
- ✅ **Automatic Detection**: System finds your custom field names
- ✅ **Flexible Requirements**: Different reference counts per webform  
- ✅ **Semantic Naming**: Use meaningful names for clarity
- ✅ **Separate Processing**: Each webform type can have different workflows

The enhanced system now automatically detects **any composite field** with email/name subfields, so you have complete freedom in naming your reference fields!