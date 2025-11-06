# Managing Multiple Concurrent Internship Forms

## Overview

The flexible topic filtering system is designed to handle multiple concurrent internship application forms, each with different requirements and target audiences. This guide explains best practices for managing multiple forms simultaneously.

## Common Multi-Form Scenarios

### 1. **Multiple Academic Years**
Running applications for different academic years simultaneously:

```
📋 Summer Internship 2025 (Academic Year 2025-26)
📋 Summer Internship 2026 (Academic Year 2026-27) 
📋 Summer Internship 2027 (Academic Year 2027-28)
```

**Configuration Example:**
- **Summer 2025**: Academic Year = "2025-26" AND Status = "active"
- **Summer 2026**: Academic Year = "2026-27" AND Status = "active"
- **Summer 2027**: Academic Year = "2027-28" AND Status = "active"

### 2. **Different Program Types**
Different internship programs with varying requirements:

```
🎓 Undergraduate Summer Internship
🔬 PhD Visiting Student Program
📚 Masters Research Internship
🏭 Industry Collaboration Program
```

**Configuration Example:**
- **UG Program**: Prerequisites contains "undergraduate" OR Prerequisites is empty
- **PhD Program**: Prerequisites contains "PhD" AND Department ≠ "Administration"
- **Masters**: Academic Year = "current" AND Prerequisites contains "masters"

### 3. **Department-Specific Forms**
Separate forms for different academic departments:

```
💻 Computer Science Summer Internship
⚛️  Physics Department Internship
🧪 Chemistry Research Program
📐 Mathematics Internship
```

**Configuration Example:**
- **CS Form**: Department = "Computer Science" AND Status = "active"
- **Physics Form**: Department = "Physics" AND Status = "active"
- **Chemistry Form**: Department = "Chemistry" AND Positions Available > 0

### 4. **Seasonal Programs**
Different seasons with varying duration and requirements:

```
☀️ Summer Internship (2-3 months)
❄️ Winter Break Program (1 month)
🍂 Semester Internship (6 months)
🌸 Spring Research Program (4 months)
```

## Management Strategy

### Phase 1: Planning & Setup

#### 1. **Webform Naming Convention**
Use clear, consistent naming:
```
summer_internship_2025    → Summer Internship Application 2025
summer_internship_2026    → Summer Internship Application 2026
winter_program_2025       → Winter Internship Program 2025
phd_visiting_2025         → PhD Visiting Student 2025-26
cs_summer_2025           → Computer Science Summer 2025
```

#### 2. **Topic Organization**
Organize topics with clear academic year and department tags:
```
CS01-2025: Machine Learning Project (Academic Year: 2025-26)
CS01-2026: Machine Learning Project (Academic Year: 2026-27)
PHY15-2025: Quantum Computing Research (Academic Year: 2025-26)
```

#### 3. **Filter Configuration Strategy**
Set up filters systematically:

**Template for Academic Year Forms:**
```
Condition 1: Academic Year equals "[YEAR]"
Logic: AND
Condition 2: Topic Status equals "active" 
Logic: AND
Condition 3: Positions Available greater than "0"
```

**Template for Department Forms:**
```
Condition 1: Department equals "[DEPARTMENT]"
Logic: AND
Condition 2: Academic Year equals "[CURRENT_YEAR]"
Logic: AND  
Condition 3: Topic Status equals "active"
```

### Phase 2: Configuration & Testing

#### 1. **Use the Overview Dashboard**
Navigate to: Configuration > AVT Internship Settings > Topic Filtering

The overview table shows:
- All webforms with topic fields
- Current filter configurations
- Estimated topic counts
- Filter status (filtered/unfiltered)

#### 2. **Apply Quick Presets**
Use preset buttons for rapid configuration:
- **☀️ Summer 2025-26**: Sets up complete summer 2025 filters
- **🌅 Summer 2026-27**: Sets up complete summer 2026 filters  
- **❄️ Winter 2025-26**: Sets up winter program filters
- **💻 Computer Science Only**: Department-specific filtering
- **⚛️ Physics Only**: Physics department filtering

#### 3. **Test Each Form**
For each configured webform:
1. Preview the form to verify topic selection works
2. Check that only appropriate topics appear
3. Verify topic formatting (codes, faculty names, availability)
4. Test with different user roles if applicable

### Phase 3: Deployment & Monitoring

#### 1. **Gradual Rollout**
Deploy forms in phases:
```
Week 1: Deploy Summer 2025 form
Week 2: Add PhD and Masters forms  
Week 3: Add department-specific forms
Week 4: Add future year forms (2026, 2027)
```

#### 2. **Monitor Form Usage**
Check regular metrics:
- Number of topic selections per form
- Most popular topics in each form
- Forms with zero/low submissions
- Filter effectiveness (are users finding appropriate topics?)

#### 3. **Maintain Form Status**
Regular maintenance tasks:
- Update academic year filters annually
- Archive old year forms when no longer needed
- Update department lists when departments change
- Refresh topic availability status

## Advanced Multi-Form Configurations

### Dynamic Year-Based Forms

**Scenario:** Automatically show topics from "next academic year" based on current date

```
Field: Academic Year
Operator: Equals  
Value: [Use JavaScript to calculate next academic year]
```

### Cross-Department Collaboration

**Scenario:** Interdisciplinary program showing topics from multiple departments

```
Condition 1: Department is one of "Computer Science,Mathematics,Physics"
Logic: AND
Condition 2: Prerequisites contains "interdisciplinary"
Logic: AND
Condition 3: Academic Year equals "2025-26"
```

### Conditional Availability  

**Scenario:** Show topics only during specific application periods

```
Condition 1: Application Deadline greater than "[current_date]"
Logic: AND  
Condition 2: Application Deadline less than "[current_date + 60 days]"
Logic: AND
Condition 3: Topic Status equals "active"
```

### Research vs Teaching Focus

**Scenario:** Different forms for research-heavy vs teaching-focused internships

**Research Form:**
```
Condition 1: Prerequisites contains "research" 
Logic: OR
Condition 2: Topic Code starts with "R"
Logic: AND
Condition 3: Academic Year equals "current"
```

**Teaching Form:**  
```
Condition 1: Prerequisites contains "teaching"
Logic: OR  
Condition 2: Topic Code starts with "T"
Logic: AND
Condition 3: Academic Year equals "current"
```

## Troubleshooting Multi-Form Issues

### Issue: Topics Appearing in Wrong Forms

**Diagnosis:** Check filter conditions for conflicts
**Solution:** 
1. Review academic year assignments on topics
2. Verify filter logic (AND vs OR)
3. Check for overlapping conditions between forms

### Issue: No Topics Appearing in Form

**Diagnosis:** Filters too restrictive
**Solution:**
1. Use "Clear All Filters" preset to test
2. Add conditions incrementally 
3. Check topic data matches filter criteria exactly

### Issue: Performance Issues with Multiple Forms

**Diagnosis:** Too many concurrent complex queries
**Solution:**
1. Simplify filter conditions where possible
2. Use database indexes on frequently filtered fields
3. Consider caching for static filter results

### Issue: Administrative Overhead

**Diagnosis:** Too many forms to manage manually  
**Solution:**
1. Use consistent naming conventions
2. Document filter configurations  
3. Set up automated annual updates where possible
4. Use the overview dashboard for bulk management

## Best Practices Summary

### ✅ **Do:**
- Use clear, consistent naming conventions
- Test filters before deploying forms  
- Document your filter configurations
- Use the overview dashboard regularly
- Apply filters incrementally and test each step
- Use preset buttons for common configurations
- Plan academic year transitions in advance

### ❌ **Don't:**
- Create overlapping forms without clear differentiation
- Use overly complex filter conditions without documentation
- Deploy multiple forms simultaneously without testing
- Forget to update academic years annually
- Mix different organizational criteria in single forms
- Ignore the overview dashboard warnings

This systematic approach ensures your multiple concurrent forms work smoothly and provide the right topics to the right applicants at the right time.