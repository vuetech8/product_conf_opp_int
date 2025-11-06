# Flexible Topic Filtering System - Usage Guide

## Overview

The flexible topic filtering system allows administrators to configure complex filter conditions for each webform, controlling exactly which internship topics appear in topic selection fields.

## How It Works

### 1. Configuration Location
Navigate to: **Configuration > AVT Internship Settings > Advanced Topic Filtering per Webform**

### 2. Filter Interface

For each webform containing internship topic fields, you can set up multiple filter conditions using a user-friendly interface similar to Drupal's field conditions.

#### Filter Components:
- **Field**: Choose which topic field to filter on
- **Operator**: Select how to compare the field value
- **Value**: Enter the value to compare against
- **Logic**: Connect multiple conditions with AND/OR

## Available Fields

| Field Name | Description | Example Values |
|------------|-------------|----------------|
| Academic Year | The academic year or program type | `2025-26`, `2026-27`, `Phd`, `Masters`, `Winter Program` |
| Department | Department offering the topic | `Physics`, `Computer Science` |
| Topic Status | Current status of the topic | `active`, `inactive`, `draft` |
| Faculty Supervisor | Supervising faculty member | Faculty user ID or name |
| Topic Code | Unique topic identifier | `CS01`, `PHY15` |
| Published Status | Drupal publication status | `1` (published), `0` (unpublished) |
| Positions Available | Number of available positions | `1`, `2`, `3` |
| Application Deadline | Last date to apply | Date in YYYY-MM-DD format |
| Prerequisites | Required qualifications | Text content |
| Created Date | When topic was created | Date in YYYY-MM-DD format |
| Last Modified | When topic was last updated | Date in YYYY-MM-DD format |

## Available Operators

| Operator | Description | Example Use Case |
|----------|-------------|------------------|
| Equals (=) | Exact match | Academic Year equals "2025-26" |
| Not equals (≠) | Does not match | Status not equals "inactive" |
| Contains | Field contains text | Prerequisites contains "programming" |
| Does not contain | Field doesn't contain text | Title does not contain "cancelled" |
| Starts with | Field begins with text | Topic Code starts with "CS" |
| Ends with | Field ends with text | Topic Code ends with "01" |
| Greater than (>) | Numeric/date comparison | Positions Available > 0 |
| Less than (<) | Numeric/date comparison | Created Date < 2025-01-01 |
| Greater than or equal (≥) | Numeric/date comparison | Positions Available >= 1 |
| Less than or equal (≤) | Numeric/date comparison | Deadline <= current date |
| Is empty | Field has no value | Prerequisites is empty |
| Is not empty | Field has a value | Faculty Supervisor is not empty |
| Is NULL | Field is not set | Positions Filled is NULL |
| Is not NULL | Field is set | Application Deadline is not NULL |
| Is one of (comma-separated) | Value in list | Status is one of "active,published" |
| Is none of (comma-separated) | Value not in list | Department is none of "Admin,HR" |

## Example Configurations

### Example 1: Summer Internship 2025 Form
```
Condition 1: Academic Year equals "2025-26"
Logic: AND
Condition 2: Topic Status equals "active"
Logic: AND  
Condition 3: Positions Available greater than "0"
```

### Example 2: Computer Science Topics Only
```
Condition 1: Department equals "Computer Science"
Logic: AND
Condition 2: Published Status equals "1"
```

### Example 3: Available Topics with Flexible Departments
```
Condition 1: Topic Status equals "active"
Logic: AND
Condition 2: Positions Available greater than "0"
Logic: AND
Condition 3: Department is one of "Physics,Chemistry,Mathematics"
```

### Example 4: Exclude Expired or Draft Topics
```
Condition 1: Topic Status not equals "draft"
Logic: AND
Condition 2: Application Deadline greater than "2025-11-06"
Logic: OR
Condition 3: Application Deadline is NULL
```

## Quick Preset Filters

Use preset buttons for common configurations:

- **📅 Current Year (2025-26)**: Shows topics for current academic year
- **✅ Active Topics Only**: Shows only active and published topics
- **👥 With Available Positions**: Shows topics with open positions
- **☀️ Summer 2025**: Complete filter for Summer 2025 applications
- **🗑️ Clear All Filters**: Removes all filter conditions

## Implementation Steps

### Step 1: Create Your Webform
1. Go to Structure > Webforms > Add webform
2. Add an **Entity Reference** field targeting **Content > Internship Topic**
3. Set the **Selection handler** to **"Internship Topic (with Academic Year Filter)"**

### Step 2: Configure Filters
1. Navigate to Configuration > AVT Internship Settings
2. Expand **Advanced Topic Filtering per Webform**
3. Find your webform and click to expand its filter section
4. Add filter conditions using the interface
5. Use preset buttons for quick setups
6. Save the configuration

### Step 3: Test Your Webform
1. Visit your webform
2. Check that the topic selection field shows only the topics matching your filters
3. Verify the topics display with proper formatting (code, faculty, availability)

## Technical Details

### Behind the Scenes
- Filters are stored in configuration: `avt_topic_filter.webform_settings`
- The `InternshipTopicSelection` plugin automatically applies filters
- Webform context is detected automatically
- Multiple conditions are combined with proper AND/OR logic

### Backwards Compatibility
- Existing simple academic year filters continue to work
- Old configurations are automatically migrated
- Manual selection handler settings override webform filters

### Performance Considerations
- Filters are applied at the database query level for efficiency
- Complex conditions may slightly impact autocomplete performance
- Consider using entity reference views for very large datasets (1000+ topics)

## Troubleshooting

### Topics Not Appearing
1. Check if filter conditions are too restrictive
2. Verify topic data matches filter criteria exactly
3. Use "Clear All Filters" preset to test without filters

### Filter Not Working
1. Ensure webform has internship topic fields
2. Check that selection handler is set correctly
3. Verify filter conditions syntax (dates, numbers, text matching)

### Performance Issues
1. Simplify complex OR conditions
2. Use more specific field filters first
3. Consider indexing frequently filtered fields

## Advanced Usage

### Custom Field Integration
To add filtering for custom fields:

1. Update `getTopicFieldOptions()` in `InternshipSettingsForm.php`
2. Add field mapping in `applyConditionToQuery()` in `InternshipTopicSelection.php`
3. Add field suggestions in JavaScript if needed

### AJAX Integration
The filtering interface supports:
- Dynamic condition addition/removal
- Real-time preset application
- Field-aware value suggestions
- Operator-aware input behavior

## Best Practices

1. **Start Simple**: Begin with one or two conditions
2. **Test Thoroughly**: Verify filters work as expected before deployment
3. **Document Filters**: Keep track of which filters are applied to which forms
4. **Regular Maintenance**: Update academic years and review filters annually
5. **User Training**: Train form administrators on the filtering interface

This flexible system provides administrators with powerful control over topic visibility while maintaining an intuitive interface for configuration.