# 🔄 DATA FLOW DIAGRAMS & SYSTEM ARCHITECTURE

---

## 1️⃣ CURRENT STATE (localStorage only)

```
┌─────────────────────────────────────────────────────────────────────┐
│                          CURRENT FLOW                               │
└─────────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│ USER BROWSER                                                    │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  1. Open login.html                                            │
│  ↓                                                              │
│  2. Register → Data saved to localStorage {                   │
│              email: "john@nemsu.edu.ph"                        │
│              position: "professor1"                            │
│              firstName: "John"                                 │
│  }                                                              │
│  ↓                                                              │
│  3. Open PROF-1 Q.html                                         │
│  ↓                                                              │
│  4. QUESTIONNAIRE.js retrieves from localStorage               │
│     → Populates name, position, office                         │
│  ↓                                                              │
│  5. User fills form:                                           │
│     Competency 1 → Rating 4                                    │
│     Competency 2 → Rating 3                                    │
│     Competency 3 → Rating 4                                    │
│  ↓                                                              │
│  6. Click "Proceed"                                            │
│  ↓                                                              │
│  7. handleFormSubmission():                                    │
│     - Validates all ratings filled                            │
│     - Validates signatures present                             │
│     - Shows success message                                    │
│     ❌ STOPS HERE - Data only in browser                        │
│  ↓                                                              │
│  8. User sees: "Form submitted successfully!"                 │
│  ↓                                                              │
│  9. Browser closed → All data LOST ❌                           │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘

RESULT: Data is NOT persisted anywhere
        No other users can see this data
        No analytics possible
```

---

## 2️⃣ PROPOSED STATE (Database integration)

```
┌─────────────────────────────────────────────────────────────────────┐
│                        PROPOSED FLOW                                │
└─────────────────────────────────────────────────────────────────────┘

┌────────────────────────────┐
│ USER BROWSER               │
├────────────────────────────┤
│                            │
│ 1. Open login.html         │
│ 2. Register               │
│ 3. Open PROF-1 Q.html     │
│ 4. Fill form with ratings │
│ 5. Click "Proceed"        │
│                            │
│ handleFormSubmission():    │
│  • Validate form          │
│  • Collect ratings        │
│  • Create JSON:           │
│    {                      │
│      email: "john@...",   │
│      position: "prof1",   │
│      ratings: {           │
│        "1": 4,            │
│        "2": 3,            │
│        "3": 4             │
│      }                    │
│    }                      │
│  • Call fetch()           │
│                            │
│  fetch('save_..php', {    │
│    method: 'POST',        │
│    body: JSON              │
│  })                        │
│                            │
└────────────────────────────┘
              ↓ HTTP POST
    ┌─────────────────────────┐
    │ APACHE WEB SERVER       │
    ├─────────────────────────┤
    │ save_assessment.php     │
    │                         │
    │ 1. Receive JSON         │
    │ 2. Validate data        │
    │ 3. Get user_id from DB  │
    │ 4. Create session       │
    │ 5. Insert ratings       │
    │ 6. Log action           │
    │ 7. Return JSON response │
    │                         │
    │ {success: true,         │
    │  session_id: 42,        │
    │  assessments: 3}        │
    │                         │
    └─────────────────────────┘
              ↓ Query
┌─────────────────────────────────────┐
│ MYSQL DATABASE                      │
├─────────────────────────────────────┤
│                                     │
│ INSERT INTO assessments:            │
│ assessment_id: 101                  │
│ user_id: 5                          │
│ competency_id: 1                    │
│ self_rating: 4                      │
│ session_id: 42                      │
│                                     │
│ INSERT INTO assessment_sessions:    │
│ session_id: 42                      │
│ user_id: 5                          │
│ submission_date: 2025-11-25         │
│ status: Completed                   │
│                                     │
└─────────────────────────────────────┘
              ↑ Response
┌────────────────────────────┐
│ USER BROWSER               │
├────────────────────────────┤
│                            │
│ Receive success response   │
│ ↓                          │
│ Show success message       │
│ ✅ Data saved to DB        │
│                            │
└────────────────────────────┘

RESULT: ✓ Data persisted in database
        ✓ Other users can access (via dashboard)
        ✓ Analytics become possible
        ✓ Data audit trail created
```

---

## 3️⃣ SYSTEM ARCHITECTURE - COMPLETE OVERVIEW

```
┌────────────────────────────────────────────────────────────────────────────┐
│                                                                            │
│                    COMPETENCY ASSESSMENT SYSTEM                           │
│                                                                            │
└────────────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────────────────┐
│ LAYER 1: PRESENTATION (Client-Side)                                       │
├────────────────────────────────────────────────────────────────────────────┤
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ ENTRY POINT                                                          │ │
│  │ └─ login.html (Registration + Login Gate)                           │ │
│  │    ├─ Registration Form (New users)                                 │ │
│  │    │  └─ Email, Position, Department, Password                     │ │
│  │    └─ Login Form (Existing users)                                  │ │
│  │       └─ Email + Password                                           │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                              ↓                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ QUESTIONNAIRES                                                       │ │
│  │ ├─ PROF-1 through PROF-6 Q.html (Professor positions)              │ │
│  │ ├─ ASSIS-1 through ASSIS-4 PROF Q.html (Assistant Prof)           │ │
│  │ ├─ ASSOC-1 through ASSOC-5 PROF Q.html (Associate Prof)           │ │
│  │ ├─ INSTRUCTOR-1 through INSTRUCTOR-3 Q.html (Instructors)         │ │
│  │ ├─ UNIVERSITY PROF Q.html (University Professor)                  │ │
│  │ └─ INDEX.html (ICT Short Survey)                                  │ │
│  │                                                                      │ │
│  │ Each contains:                                                       │ │
│  │ ├─ Employee info fields (name, position, office)                   │ │
│  │ ├─ Rating dropdowns (0-4 scale)                                    │ │
│  │ ├─ Digital signature canvases                                       │ │
│  │ └─ Competency tables (20-50 behaviors)                             │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                              ↓                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ ANALYTICS DASHBOARD                                                 │ │
│  │ └─ dashboard.php (Admin view)                                       │ │
│  │    ├─ Total assessments                                             │ │
│  │    ├─ Average ratings                                               │ │
│  │    ├─ Top competencies                                              │ │
│  │    ├─ Performance by position                                        │ │
│  │    └─ Performance by department                                      │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  STYLING                                                                   │
│  ├─ style.css (Login & general)                                          │
│  └─ STYLEQ.css (Questionnaires)                                          │
│                                                                            │
│  JAVASCRIPT (Client-side)                                                │
│  ├─ QUESTIONNAIRE.js (Form handling & submission) ← TO BE MODIFIED      │
│  └─ function.js (Checkbox enforcement, data collection)                 │
│                                                                            │
└────────────────────────────────────────────────────────────────────────────┘
                                    ↓
                          HTTP POST/GET Requests
                                    ↓
┌────────────────────────────────────────────────────────────────────────────┐
│ LAYER 2: APPLICATION (Server-Side PHP)                                    │
├────────────────────────────────────────────────────────────────────────────┤
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ API ENDPOINTS                                                        │ │
│  │                                                                      │ │
│  │ save_assessment.php ✓                                               │ │
│  │ ├─ Method: POST                                                     │ │
│  │ ├─ Receives: JSON (email, position, ratings)                       │ │
│  │ ├─ Validates: Email exists, ratings 0-4                            │ │
│  │ ├─ Creates: Assessment session                                      │ │
│  │ ├─ Inserts: Competency ratings                                      │ │
│  │ ├─ Logs: Audit trail                                                │ │
│  │ └─ Returns: JSON (success, session_id, count)                       │ │
│  │                                                                      │ │
│  │ dashboard.php ✓                                                     │ │
│  │ ├─ Method: GET                                                      │ │
│  │ ├─ Queries: Assessment data                                         │ │
│  │ ├─ Calculates: Averages, rankings, trends                           │ │
│  │ ├─ Renders: HTML with metrics                                       │ │
│  │ └─ Displays: Charts & tables                                        │ │
│  │                                                                      │ │
│  │ setup.php ✓ (Run once)                                              │ │
│  │ ├─ Creates: Database                                                │ │
│  │ ├─ Creates: 5 tables                                                │ │
│  │ ├─ Creates: 12 indexes                                              │ │
│  │ ├─ Creates: 3 views                                                 │ │
│  │ └─ Loads: Sample data (optional)                                    │ │
│  │                                                                      │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  FEATURES                                                                  │
│  ├─ CORS headers (cross-origin requests allowed)                         │ │
│  ├─ Prepared statements (SQL injection prevention)                       │ │
│  ├─ Transaction handling (atomic operations)                             │ │
│  ├─ Error handling (meaningful error messages)                           │ │
│  └─ Audit logging (compliance trail)                                     │ │
│                                                                            │
└────────────────────────────────────────────────────────────────────────────┘
                                    ↓
                    SQL Queries with Data Validation
                                    ↓
┌────────────────────────────────────────────────────────────────────────────┐
│ LAYER 3: DATA (MySQL Database)                                            │
├────────────────────────────────────────────────────────────────────────────┤
│                                                                            │
│ DATABASE: university_competency_assessment                                │
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ TABLE: users (Employee master data)                                 │ │
│  ├──────────────────────────────────────────────────────────────────────┤ │
│  │ ├─ user_id (PK, auto-increment)                                     │ │
│  │ ├─ email (UNIQUE)                                                   │ │
│  │ ├─ first_name                                                       │ │
│  │ ├─ last_name                                                        │ │
│  │ ├─ position (FK to positions table if needed)                      │ │
│  │ ├─ office                                                           │ │
│  │ ├─ department                                                       │ │
│  │ ├─ supervisor_id (FK to users table)                               │ │
│  │ └─ date_created                                                     │ │
│  │ INDEX: email, position, office, department                         │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ TABLE: competencies (Assessment questions/behaviors)                │ │
│  ├──────────────────────────────────────────────────────────────────────┤ │
│  │ ├─ competency_id (PK)                                               │ │
│  │ ├─ competency_name (The behavior/question text)                     │ │
│  │ ├─ category (Core Competencies, Leadership, etc.)                   │ │
│  │ ├─ sub_category (Accountability, Ethics, etc.)                     │ │
│  │ ├─ description (More detailed explanation)                          │ │
│  │ ├─ position_level (Which position uses this)                        │ │
│  │ └─ created_date                                                     │ │
│  │ INDEX: category, position_level                                     │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ TABLE: assessments (Main data - Employee ratings)                   │ │
│  ├──────────────────────────────────────────────────────────────────────┤ │
│  │ ├─ assessment_id (PK)                                               │ │
│  │ ├─ user_id (FK → users) [Who filled it]                            │ │
│  │ ├─ competency_id (FK → competencies) [Which behavior]              │ │
│  │ ├─ self_rating (0-4, CHECK constraint)                             │ │
│  │ ├─ supervisor_rating (0-4, CHECK constraint)                       │ │
│  │ ├─ assessment_date (TIMESTAMP)                                      │ │
│  │ ├─ supervisor_id (FK → users) [Who supervised]                     │ │
│  │ ├─ session_id (FK → assessment_sessions) [Which submission]        │ │
│  │ └─ [signature_data] (optional future enhancement)                  │ │
│  │ INDEXES: user_id, competency_id, assessment_date, session_id       │ │
│  │ TOTAL RECORDS: Could grow to 1,000,000+                            │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ TABLE: assessment_sessions (Submission tracking)                    │ │
│  ├──────────────────────────────────────────────────────────────────────┤ │
│  │ ├─ session_id (PK)                                                  │ │
│  │ ├─ user_id (FK → users) [Who submitted]                            │ │
│  │ ├─ questionnaire_type (PROF-1, INSTRUCTOR-1, etc.)                 │ │
│  │ ├─ submission_date (TIMESTAMP)                                      │ │
│  │ ├─ status (Completed, Pending, etc.)                               │ │
│  │ ├─ supervisor_id (FK → users) [Who reviewed]                       │ │
│  │ ├─ employee_signature (BLOB - future)                              │ │
│  │ └─ supervisor_signature (BLOB - future)                            │ │
│  │ INDEXES: user_id, submission_date, status                          │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────┐ │
│  │ TABLE: audit_log (Compliance & Security)                            │ │
│  ├──────────────────────────────────────────────────────────────────────┤ │
│  │ ├─ log_id (PK)                                                      │ │
│  │ ├─ user_id (FK → users) [Who made change]                          │ │
│  │ ├─ action (Assessment Submission, Approval, etc.)                  │ │
│  │ ├─ table_modified (assessments, users, etc.)                       │ │
│  │ ├─ record_id (Which record was affected)                           │ │
│  │ ├─ old_value (Previous value - for updates)                        │ │
│  │ ├─ new_value (New value - for updates)                             │ │
│  │ └─ timestamp (When it happened)                                     │ │
│  │ INDEXES: user_id, timestamp                                         │ │
│  └──────────────────────────────────────────────────────────────────────┘ │
│                                                                            │
│  VIEWS (Pre-built Queries)                                               │
│  ├─ vw_avg_ratings_by_position                                          │ │
│  │  └─ Shows average ratings by position & category                    │ │
│  ├─ vw_ratings_by_office                                                │ │
│  │  └─ Shows average ratings by office & department                    │ │
│  └─ vw_employee_performance                                             │ │
│     └─ Shows individual employee competency ratings                     │ │
│                                                                            │
│  CAPACITY                                                                 │
│  ├─ Current: 5 tables, 12 indexes, 3 views                              │ │
│  ├─ Scale: 10,000 employees × 50 competencies = 500,000+ assessments   │ │
│  └─ Performance: Queries run in < 100ms (with indexes)                 │ │
│                                                                            │
└────────────────────────────────────────────────────────────────────────────┘
```

---

## 4️⃣ DATA FLOW - DETAILED SEQUENCE

### Scenario: John submits PROF-1 Assessment

```
TIME    ACTOR              ACTION                          DATA

0:00    John               Opens login.html
0:05    John               Clicks "Register"
0:10    John               Fills registration form
        └─ Email: john@nemsu.edu.ph
           Position: professor1
           Department: College of Science
           Password: ***

0:15    Browser            Saves to localStorage
        └─ userEmail: "john@nemsu.edu.ph"
           userPosition: "professor1"
           userDepartment: "College of Science"

0:20    John               Clicks "PROCEED"
0:25    John               Logs in
0:30    John               Navigates to PROF-1 Q.html
0:35    QUESTIONNAIRE.js   Retrieves from localStorage
        └─ name = "John Doe"
           position = "Professor 1"

0:40    John               Sees form pre-filled
0:45    John               Fills competency ratings
        └─ Competency 1: Rating 4
           Competency 2: Rating 3
           Competency 3: Rating 4
           ... (30 more)

1:00    John               Draws employee signature
1:05    John               Draws supervisor signature
1:10    John               Clicks "Proceed"

1:15    handleFormSubmission()  Validates
        ├─ All ratings filled? ✓
        ├─ Both signatures provided? ✓
        └─ Ready to submit ✓

1:20    QUESTIONNAIRE.js   Creates JSON payload
        {
          email: "john@nemsu.edu.ph",
          position: "professor1",
          questionnaire_type: "PROF-1",
          supervisor_email: "jane@nemsu.edu.ph",
          ratings: {
            "1": 4,
            "2": 3,
            "3": 4,
            ... (30 more)
          }
        }

1:25    Browser            Calls fetch('save_assessment.php')
        └─ Method: POST
           Headers: Content-Type: application/json
           Body: [JSON above]

1:30    ══════════════ NETWORK REQUEST ══════════════

1:35    Apache            Receives HTTP POST
1:40    save_assessment.php   Processes request
        ├─ Parse JSON ✓
        ├─ Validate email exists: john@nemsu.edu.ph
        │  └─ Query users table → user_id = 42 ✓
        ├─ Validate ratings: 0-4 ✓
        └─ Ready to save ✓

1:45    MySQL             BEGIN TRANSACTION

1:50    save_assessment.php   Create session
        INSERT INTO assessment_sessions
        (user_id, questionnaire_type, submission_date, status)
        VALUES (42, 'PROF-1', NOW(), 'Completed')
        └─ Returns: session_id = 156

1:55    save_assessment.php   Insert ratings (loop)
        FOR EACH rating:
        INSERT INTO assessments
        (user_id, competency_id, self_rating, 
         session_id, assessment_date)
        VALUES (42, [comp_id], [rating], 156, NOW())
        
        Iteration 1: competency_id=1, self_rating=4
        Iteration 2: competency_id=2, self_rating=3
        Iteration 3: competency_id=3, self_rating=4
        ... (30 more iterations)

2:05    save_assessment.php   Audit logging
        INSERT INTO audit_log
        (user_id, action, table_modified, record_id)
        VALUES (42, 'Assessment Submission', 
                'assessment_sessions', 156)

2:10    MySQL             COMMIT TRANSACTION ✓
        └─ All data persisted

2:15    save_assessment.php   Returns JSON
        {
          success: true,
          message: "Assessment saved successfully",
          session_id: 156,
          assessments_saved: 33,
          user_id: 42,
          timestamp: "2025-11-25 14:05:30"
        }

2:20    ══════════════ NETWORK RESPONSE ══════════════

2:25    Browser            Receives response
        ├─ Status: 200 OK ✓
        └─ Body: [JSON above]

2:30    QUESTIONNAIRE.js   Process response
        ├─ data.success == true? ✓
        ├─ Show alert with Session ID
        └─ Call showSubmissionSuccess()

2:35    Browser            Shows success overlay ✓
        John sees: "Success! Your assessment has been 
                   submitted successfully and saved to 
                   the database."

2:40    John               Clicks "Close"
2:45    Browser            Overlay closes

                    ══════════════════════════

DATABASE STATE AFTER:

users table:
├─ user_id: 42
├─ email: john@nemsu.edu.ph
├─ first_name: John
├─ position: professor1
└─ ...

assessment_sessions table:
├─ session_id: 156
├─ user_id: 42
├─ questionnaire_type: PROF-1
├─ submission_date: 2025-11-25 14:05:30
└─ status: Completed

assessments table (33 rows):
├─ [Row 1] assessment_id: 5001, user_id: 42, 
│          competency_id: 1, self_rating: 4, session_id: 156
├─ [Row 2] assessment_id: 5002, user_id: 42,
│          competency_id: 2, self_rating: 3, session_id: 156
├─ [Row 3] assessment_id: 5003, user_id: 42,
│          competency_id: 3, self_rating: 4, session_id: 156
└─ ... (30 more rows)

audit_log table:
├─ log_id: 1023
├─ user_id: 42
├─ action: Assessment Submission
├─ table_modified: assessment_sessions
├─ record_id: 156
└─ timestamp: 2025-11-25 14:05:30
```

---

## 5️⃣ DASHBOARD ANALYTICS FLOW

```
┌───────────────────────────────────────────────────────┐
│ Admin opens: dashboard.php                            │
└───────────────────────────────────────────────────────┘
              ↓
┌───────────────────────────────────────────────────────┐
│ dashboard.php executes SQL queries:                   │
├───────────────────────────────────────────────────────┤
│                                                       │
│ Query 1: Total Statistics                            │
│ SELECT COUNT(DISTINCT user_id) as total_employees,   │
│        COUNT(DISTINCT session_id) as total_assess,   │
│        AVG(self_rating) as avg_self_rating,          │
│        AVG(supervisor_rating) as avg_super_rating    │
│ FROM assessments                                      │
│ RESULT: [1 row]                                       │
│  - Total Employees: 5                                │
│  - Total Assessments: 12                             │
│  - Avg Self Rating: 3.2                              │
│  - Avg Supervisor: 3.1                               │
│                                                       │
│ Query 2: Top Competencies                            │
│ SELECT c.competency_name,                            │
│        AVG(a.supervisor_rating) as avg_rating        │
│ FROM assessments a                                   │
│ JOIN competencies c ON a.competency_id = c.id        │
│ GROUP BY c.competency_id                             │
│ ORDER BY avg_rating DESC LIMIT 5                     │
│ RESULT: [5 rows]                                      │
│  1. "Drives innovation" - Avg: 3.8                   │
│  2. "Communicates effectively" - Avg: 3.7            │
│  3. "Manages time well" - Avg: 3.6                   │
│  4. "Leads by example" - Avg: 3.5                    │
│  5. "Builds relationships" - Avg: 3.4                │
│                                                       │
│ Query 3: Performance by Position                     │
│ SELECT u.position,                                   │
│        AVG(a.supervisor_rating) as avg_rating        │
│ FROM assessments a                                   │
│ JOIN users u ON a.user_id = u.id                     │
│ GROUP BY u.position                                  │
│ RESULT: [positions count]                            │
│  - Professor 1: Avg 3.3                              │
│  - Professor 2: Avg 3.4                              │
│  - Associate Prof 1: Avg 3.2                         │
│  - Instructor 1: Avg 3.1                             │
│                                                       │
│ ... (10+ more queries for different views)           │
│                                                       │
└───────────────────────────────────────────────────────┘
              ↓
┌───────────────────────────────────────────────────────┐
│ PHP renders HTML with data                           │
├───────────────────────────────────────────────────────┤
│                                                       │
│ <h2>Total Employees: 5</h2>                         │
│ <h2>Total Assessments: 12</h2>                      │
│ <chart> [Bar chart of top competencies]             │
│ <table> [Top performers]                            │
│ <chart> [Performance by position]                    │
│                                                       │
└───────────────────────────────────────────────────────┘
              ↓
┌───────────────────────────────────────────────────────┐
│ Browser renders dashboard.php HTML                   │
│ Admin sees beautiful analytics dashboard ✓           │
└───────────────────────────────────────────────────────┘
```

---

## 6️⃣ KEY INTEGRATION POINTS

### Connection Point 1: Frontend → Backend
```javascript
// In QUESTIONNAIRE.js (handleFormSubmission)

fetch('save_assessment.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(formData)
})
↓
// This HTTP POST request carries JSON to PHP
```

### Connection Point 2: Backend → Database
```php
// In save_assessment.php

$conn = new mysqli('localhost', 'root', '', 'university_competency_assessment');
$stmt = $conn->prepare("INSERT INTO assessments ...");
$stmt->execute();
↓
// This stores data in MySQL database
```

### Connection Point 3: Database → Dashboard
```php
// In dashboard.php

$result = $conn->query("SELECT ... FROM assessments ...");
$metrics = $result->fetch_all();
↓
// This reads data from MySQL and displays it
```

---

**All three connection points must work for system to function end-to-end.**

**Currently:**
- ✓ Connection Point 1: Partially ready (needs modification)
- ✓ Connection Point 2: Ready
- ✓ Connection Point 3: Ready

**Action Required:** Modify QUESTIONNAIRE.js to activate Connection Point 1
