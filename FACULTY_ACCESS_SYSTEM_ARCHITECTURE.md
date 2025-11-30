# Faculty Dashboard Access - System Architecture

## 🎯 Access Decision Flow

```
Student Submits Application
         ↓
    Submission Created
         ↓
Faculty Logs In to Dashboard
         ↓
System Checks Access (3 Conditions)
         ↓
┌────────────────────────────────────────────────────┐
│                                                    │
│  CONDITION 1: Direct Webform Access                │
│  ✓ Is faculty role in webform Access settings?    │
│                                                    │
├────────────────────────────────────────────────────┤
│                                                    │
│  CONDITION 2: Topic Selection Access               │
│  ┌──────────────────────────────────────────┐     │
│  │ Smart Field Detection                    │     │
│  │ • Scan webform structure                 │     │
│  │ • Find entity_select → internship_topic  │     │
│  │ • Return field names (ANY naming)        │     │
│  └──────────────────────────────────────────┘     │
│         ↓                                          │
│  ✓ Did student select faculty's topic?            │
│  ✓ Match by: node ID, title, or topic code        │
│                                                    │
├────────────────────────────────────────────────────┤
│                                                    │
│  CONDITION 3: Supervisor Assignment                │
│  ┌──────────────────────────────────────────┐     │
│  │ Smart Field Detection                    │     │
│  │ • Scan webform structure                 │     │
│  │ • Find entity_select → user (faculty)    │     │
│  │ • Return field names (ANY naming)        │     │
│  └──────────────────────────────────────────┘     │
│         ↓                                          │
│  ✓ Is faculty assigned as supervisor?             │
│  ✓ Match by: user ID, email, or username          │
│                                                    │
└────────────────────────────────────────────────────┘
         ↓
   IF ANY = TRUE → Show Submission
         ↓
   Faculty Sees in Dashboard ✅
```

---

## 🔍 Smart Field Detection Process

### Topic Preference Fields

```
Webform Structure
    ↓
Analyze All Elements (Recursive)
    ↓
┌─────────────────────────────────────────────┐
│ For Each Element:                           │
│                                             │
│ Is #type = webform_entity_select?           │
│      ↓ YES                                  │
│ Is #target_type = node?                     │
│      ↓ YES                                  │
│ Does it filter internship_topic?            │
│      ↓ YES                                  │
│ ✅ ADD TO DETECTED FIELDS                   │
│                                             │
│ Examples that match:                        │
│ • first_preference                          │
│ • preference_1                              │
│ • pref_1                                    │
│ • topic_choice_1                            │
│ • ANY name that meets criteria              │
└─────────────────────────────────────────────┘
    ↓
Return: ['first_preference', 'second_preference', ...]
    ↓
Use These to Check Submission Data
```

### Faculty Supervisor Fields

```
Webform Structure
    ↓
Analyze All Elements (Recursive)
    ↓
┌─────────────────────────────────────────────┐
│ For Each Element:                           │
│                                             │
│ Is #type = webform_entity_select?           │
│      ↓ YES                                  │
│ Is #target_type = user?                     │
│      ↓ YES                                  │
│ Does it filter faculty role?                │
│      ↓ YES or matches pattern               │
│ ✅ ADD TO DETECTED FIELDS                   │
│                                             │
│ Examples that match:                        │
│ • assigned_faculty                          │
│ • faculty_supervisor                        │
│ • supervisor                                │
│ • ANY name that meets criteria              │
└─────────────────────────────────────────────┘
    ↓
Return: ['assigned_faculty', 'supervisor', ...]
    ↓
Use These to Check Submission Data
```

---

## 📊 Multi-Faculty Topic Selection

### Scenario: Student Selects 3 Different Topics

```
Student Application
    ↓
┌─────────────────────────────────────────────┐
│ First Preference:    Urban Modelling        │
│                      (Faculty A's topic)    │
│                                             │
│ Second Preference:   Quantum AI             │
│                      (Faculty B's topic)    │
│                                             │
│ Third Preference:    Robotics               │
│                      (Faculty C's topic)    │
└─────────────────────────────────────────────┘
    ↓
System Creates Access for ALL 3 Faculty
    ↓
┌─────────────┐  ┌─────────────┐  ┌─────────────┐
│ Faculty A   │  │ Faculty B   │  │ Faculty C   │
│ Dashboard   │  │ Dashboard   │  │ Dashboard   │
│             │  │             │  │             │
│ ✅ Sees     │  │ ✅ Sees     │  │ ✅ Sees     │
│ Submission  │  │ Submission  │  │ Submission  │
└─────────────┘  └─────────────┘  └─────────────┘

Result: All 3 faculty can review the application ✅
```

---

## 🔧 Faculty Topic Ownership

### Topics Linked to Faculty

```
Internship Topic Node
    ↓
┌─────────────────────────────────────────────┐
│ Field: uid (Author)                         │
│ → Created by Faculty A                      │
│                                             │
│ Field: field_faculty_supervisor             │
│ → Assigned to Faculty B                     │
└─────────────────────────────────────────────┘
    ↓
Faculty Topic Query (getFacultyTopics)
    ↓
┌─────────────────────────────────────────────┐
│ Query 1: WHERE uid = Faculty ID             │
│ Query 2: WHERE field_faculty_supervisor     │
│          = Faculty ID                       │
│                                             │
│ Merge & Deduplicate Results                 │
└─────────────────────────────────────────────┘
    ↓
Faculty sees topics where they are:
✅ Author (uid)
✅ Assigned Supervisor (field_faculty_supervisor)
```

---

## 🎨 Dashboard Visibility Matrix

| Student Action | Faculty A (Topic Author) | Faculty B (Assigned Supervisor) | Faculty C (Neither) |
|----------------|--------------------------|--------------------------------|---------------------|
| Selects Topic A (first preference) | ✅ SEES | ❌ No access | ❌ No access |
| Selects Topic B (owned by Faculty B) | ❌ No access | ✅ SEES | ❌ No access |
| Assigned Faculty A as supervisor | ✅ SEES | ❌ No access | ❌ No access |
| Selects Topics A, B, C | ✅ SEES | ✅ SEES | ✅ SEES |
| Webform gives Faculty C direct access | ✅ SEES (if direct) | ✅ SEES (if direct) | ✅ SEES |

---

## 🔄 System Resilience

### Dual-Layer Fallback

```
Access Check Request
    ↓
┌─────────────────────────────────────────────┐
│ Layer 1: Smart Detection (PRIMARY)          │
│ • Analyze webform structure                 │
│ • Detect fields by type & config            │
│ • Works with ANY field names                │
│ • Returns: Detected field names             │
└─────────────────────────────────────────────┘
    ↓
  Found fields?
    ↓ YES                    ↓ NO
    ↓                        ↓
Use Detected Fields    ┌─────────────────────┐
    ↓                  │ Layer 2: Fallback   │
Check Submission       │ • Use common        │
    ↓                  │   patterns          │
    ↓                  │ • first_preference  │
    ↓                  │ • assigned_faculty  │
    ↓                  │ • etc.              │
    ↓                  └─────────────────────┘
    ↓                        ↓
    └────────────┬───────────┘
                 ↓
        System ALWAYS works
                 ↓
        ✅ Faculty sees submissions
```

---

## 📈 Performance Optimization

### Efficient Field Detection

```
First Access to Webform
    ↓
Scan webform structure ONCE
    ↓
Detect all topic/supervisor fields
    ↓
Store in memory (during request)
    ↓
Reuse for all submissions in this webform
    ↓
No repeated scanning per submission ✅
```

### Query Optimization

```
Faculty Dashboard Load
    ↓
┌─────────────────────────────────────────────┐
│ 1. Query faculty's topics                   │
│    • uid = faculty_id                       │
│    • field_faculty_supervisor = faculty_id  │
│    • Merge results                          │
│                                             │
│ 2. For each webform:                        │
│    • Get webform structure                  │
│    • Detect fields ONCE                     │
│    • Query submissions                      │
│    • Filter by access rules                 │
│                                             │
│ 3. Return aggregated results                │
└─────────────────────────────────────────────┘
    ↓
Display in Dashboard
```

---

## 🐛 Debug Information Flow

```
Check Access Request
    ↓
Run All 3 Conditions
    ↓
Collect Debug Data
    ↓
┌─────────────────────────────────────────────┐
│ Access Details Return:                      │
│                                             │
│ has_access: TRUE                            │
│                                             │
│ access_reasons: [                           │
│   'Student selected your research topic(s)', │
│   'Assigned as faculty supervisor'          │
│ ]                                           │
│                                             │
│ topic_fields_detected: [                    │
│   'first_preference',                       │
│   'second_preference',                      │
│   'third_preference'                        │
│ ]                                           │
│                                             │
│ supervisor_fields_detected: [               │
│   'assigned_faculty'                        │
│ ]                                           │
│                                             │
│ matched_topics: [                           │
│   {                                         │
│     field: 'first_preference',              │
│     topic_title: 'Urban Modelling',         │
│     topic_id: 42                            │
│   }                                         │
│ ]                                           │
└─────────────────────────────────────────────┘
    ↓
Use for Display/Debugging ✅
```

---

## 📋 Configuration Checklist

### ✅ For Topic Preference Fields

- [ ] Field type: `webform_entity_select` or `entity_autocomplete`
- [ ] Target type: `node`
- [ ] Filter bundle: `internship_topic`
- [ ] Machine name: **ANY name you want**

### ✅ For Faculty Supervisor Fields

- [ ] Field type: `webform_entity_select` or `entity_autocomplete`
- [ ] Target type: `user`
- [ ] Filter role: `faculty`
- [ ] Machine name: **ANY name you want**

### ✅ For Internship Topics

- [ ] Content type: `internship_topic`
- [ ] Field: `field_faculty_supervisor` (entity reference to user)
- [ ] Author (uid): Faculty member
- [ ] Status: Published

---

## 🎯 Key Takeaways

1. **No hardcoded field names** - System adapts to your naming
2. **Structure-based detection** - Analyzes field type & config
3. **Multi-form compatible** - Each webform can use different names
4. **Resilient fallback** - Always works, never breaks
5. **Transparent debug** - See exactly what was detected
6. **Future-proof** - No code updates when fields change

**The system is designed to be flexible and intelligent - it learns from your webform configuration automatically!**
