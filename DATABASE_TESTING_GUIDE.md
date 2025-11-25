# 🧪 DATABASE INTEGRATION TESTING & VALIDATION GUIDE

---

## 📋 PRE-DEPLOYMENT TESTING CHECKLIST

### **SECTION 1: DATABASE CONNECTIVITY TESTS**

#### Test 1.1: XAMPP MySQL Service
```
Steps:
1. Open XAMPP Control Panel
2. Check MySQL shows green "Running"
3. If not, click "Start" next to MySQL
4. Wait 5 seconds for it to initialize
5. Check again - should be green

Expected Result: MySQL service running ✓
```

#### Test 1.2: phpMyAdmin Access
```
Steps:
1. Open browser
2. Navigate to: http://localhost/phpmyadmin
3. Should see phpMyAdmin login page
4. Login: root, password: (leave blank)
5. Should see database list

Expected Result: Can access phpMyAdmin ✓
Troubleshooting: If access denied, restart MySQL service
```

#### Test 1.3: Database Creation
```
Steps:
1. Navigate to: http://localhost/xampp/htdocs/ICT/setup.php
2. (Replace with your actual path)
3. Read output carefully
4. Should see 5 green checkmarks ✓

Expected Output:
✓ Database created successfully
✓ Table 'users' created/verified
✓ Table 'competencies' created/verified
✓ Table 'assessments' created/verified
✓ Table 'assessment_sessions' created/verified
✓ All indexes created
✓ All views created

Troubleshooting:
- If you see "✗ Error", check MySQL is running
- If tables already exist, that's fine (rerun is safe)
```

#### Test 1.4: Direct Database Connection Test
```
Create file: c:\xampp\htdocs\ICT\test_connection.php

Content:
<?php
$conn = new mysqli('localhost', 'root', '', 'university_competency_assessment');

if ($conn->connect_error) {
    echo "❌ Connection failed: " . $conn->connect_error;
    exit;
}

echo "✓ Connected successfully!\n";

// Test each table exists
$tables = ['users', 'competencies', 'assessments', 'assessment_sessions', 'audit_log'];

foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✓ Table '$table' exists\n";
    } else {
        echo "❌ Table '$table' missing\n";
    }
}

$conn->close();
?>

Steps:
1. Save file
2. Navigate to: http://localhost/ICT/test_connection.php
3. Should see 5 green checkmarks

Expected Result:
✓ Connected successfully!
✓ Table 'users' exists
✓ Table 'competencies' exists
✓ Table 'assessments' exists
✓ Table 'assessment_sessions' exists
✓ Table 'audit_log' exists
```

---

### **SECTION 2: DATA INTEGRITY TESTS**

#### Test 2.1: User Record Creation
```
Steps:
1. Open phpMyAdmin
2. Select database: university_competency_assessment
3. Select table: users
4. Click "Insert" tab
5. Add test record:
   - email: testuser@nemsu.edu.ph
   - first_name: Test
   - last_name: User
   - position: professor1
   - office: College of Science
   - department: Physics
6. Click "Go"
7. Should see success message

Verification:
1. Click "Browse" tab
2. Should see your test record
3. Verify all fields saved correctly

Expected Result: ✓ Can insert and retrieve records
```

#### Test 2.2: Competency Record Check
```
Steps:
1. Open phpMyAdmin → assessments → competencies table
2. Count how many competencies exist
3. Should have at least 30 (ideally 100+)

If you see 0 competencies:
❌ You must add competencies before testing forms
→ Use SQL script from DATABASE_SETUP_GUIDE.md

Expected: ✓ 30+ competencies present
```

#### Test 2.3: Table Relationships
```
Steps:
1. Open phpMyAdmin
2. For each table, check "Structure" tab
3. Look for Foreign Key constraints

Expected Foreign Keys:
- assessments.user_id → users.user_id ✓
- assessments.competency_id → competencies.competency_id ✓
- assessments.session_id → assessment_sessions.session_id ✓
- assessment_sessions.user_id → users.user_id ✓

If missing, relationships not set up correctly
```

---

### **SECTION 3: BACKEND API TESTS**

#### Test 3.1: save_assessment.php Validation
```
Create file: c:\xampp\htdocs\ICT\test_api.php

Content:
<?php
// Test the save_assessment.php API

$endpoint = 'http://localhost/ICT/save_assessment.php';

// Test 1: Missing required fields
echo "Test 1: Missing required fields\n";
$response = file_get_contents(
    $endpoint, 
    false, 
    stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode(['test' => 'data'])
        ]
    ])
);
echo "Response: $response\n\n";

// Test 2: Valid request format
echo "Test 2: Valid request format\n";
$data = [
    'email' => 'testuser@nemsu.edu.ph',
    'position' => 'professor1',
    'questionnaire_type' => 'PROF-1',
    'ratings' => [
        '1' => 4,
        '2' => 3,
        '3' => 4
    ]
];

$response = file_get_contents(
    $endpoint,
    false,
    stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode($data)
        ]
    ])
);
echo "Response: $response\n";
?>

Steps:
1. Ensure testuser@nemsu.edu.ph exists in users table
2. Ensure competencies 1, 2, 3 exist in competencies table
3. Run test
4. Check response

Expected Response:
{
    "success": true,
    "message": "Assessment saved successfully",
    "session_id": 1,
    "assessments_saved": 3,
    "user_id": 1
}
```

#### Test 3.2: Error Handling
```
Test Case: Invalid email (user doesn't exist)

Send:
{
    "email": "nonexistent@nemsu.edu.ph",
    "position": "professor1",
    "questionnaire_type": "PROF-1",
    "ratings": {"1": 4}
}

Expected Response:
{
    "success": false,
    "error": "User with email 'nonexistent@nemsu.edu.ph' not found in database"
}

Test Case: Invalid rating (outside 0-4 range)

Send:
{
    "email": "testuser@nemsu.edu.ph",
    "position": "professor1",
    "questionnaire_type": "PROF-1",
    "ratings": {"1": 5}  // Invalid: must be 0-4
}

Expected Response:
{
    "success": false,
    "error": "Invalid rating value: 5. Must be 0-4"
}
```

---

### **SECTION 4: FRONTEND FORM TESTS**

#### Test 4.1: Login & Registration Flow
```
Steps:
1. Open: http://localhost/ICT/login.html
2. See two buttons: "Login" and "Register"
3. Try to click Login without registering
4. Should see warning: "Registration Required"
5. Login form should be greyed out
6. Click "Register" button
7. Fill out registration form with:
   - Email: newemp@nemsu.edu.ph
   - Password: Test123!
   - Years of service: 5+
   - Select position and department
8. Click "PROCEED"
9. Should see success message
10. Should switch back to Login tab
11. Login form should now be enabled
12. Try login with same email

Expected Result: ✓ Can register and login
```

#### Test 4.2: Questionnaire Loading
```
Steps:
1. After login, navigate to questionnaire (e.g., PROF-1 Q.html)
2. Should see:
   - Employee name pre-filled from login
   - Position pre-filled from login
   - Office field (empty, can fill or leave)
   - Supervisor field (empty)
   - Table of competencies with dropdowns

Expected Result: ✓ Form loads with user data pre-filled
```

#### Test 4.3: Form Submission
```
Steps:
1. In questionnaire form
2. Fill at least 5 competency ratings (select 0-4)
3. Fill supervisor name or email
4. Scroll to signature areas
5. Draw signature in "Employee Signature" box
6. Draw signature in "Supervisor Signature" box
7. Click "PROCEED" button

Expected Result After Submission:
- Check 1: Success message appears ✓
- Check 2: Assessment ID returned ✓
- Check 3: No JavaScript errors in console ✓
- Check 4: phpMyAdmin shows new record in assessments table ✓

If it fails:
- Check browser console (F12) for errors
- Verify save_assessment.php is being called
- Check PHP errors in XAMPP logs
```

---

### **SECTION 5: DATABASE VERIFICATION AFTER SUBMISSION**

#### Test 5.1: Check Assessments Table
```
Steps:
1. Open phpMyAdmin
2. Select: university_competency_assessment → assessments
3. Click "Browse" tab
4. Should see rows from your form submission

Verify columns:
- assessment_id: auto-generated number ✓
- user_id: matches the employee ✓
- competency_id: 1, 2, 3, 4, etc. ✓
- self_rating: your selected values (0-4) ✓
- supervisor_rating: NULL initially ✓
- assessment_date: timestamp of submission ✓
- session_id: same for all rows in same submission ✓

Expected Result: ✓ All assessment records present
```

#### Test 5.2: Check Assessment Sessions Table
```
Steps:
1. Select: university_competency_assessment → assessment_sessions
2. Click "Browse" tab
3. Should see 1 row per form submission

Verify columns:
- session_id: matches assessments.session_id ✓
- user_id: employee who submitted ✓
- questionnaire_type: "PROF-1", "INSTRUCTOR-1", etc. ✓
- submission_date: timestamp ✓
- status: "Completed" ✓

Expected Result: ✓ Session record present
```

#### Test 5.3: Check Audit Log
```
Steps:
1. Select: university_competency_assessment → audit_log
2. Click "Browse" tab
3. Should see entry for your submission

Verify:
- user_id: employee who submitted ✓
- action: "Assessment Submission" ✓
- timestamp: matches assessment_date ✓

Expected Result: ✓ Audit trail recorded
```

---

### **SECTION 6: ANALYTICS DASHBOARD TESTS**

#### Test 6.1: Dashboard Access
```
Steps:
1. Open: http://localhost/ICT/dashboard.php
2. Page should load without errors
3. Should display:
   - Total employees assessed
   - Total assessments
   - Average ratings
   - Charts/visualizations

If database empty:
- Should show "0" values
- Should NOT show errors

Expected Result: ✓ Dashboard loads and queries database
```

#### Test 6.2: Dashboard with Data
```
Prerequisites:
- At least 1 employee submitted 1 assessment

Steps:
1. Submit 5+ assessments from different employees
2. Open dashboard.php
3. Should see non-zero values:
   - Total Employees: >= 1
   - Total Assessments: >= 5
   - Average Self Rating: number between 0-4
   - Top Competencies: list of competencies with ratings

Expected Result: ✓ Dashboard displays real data
```

#### Test 6.3: Query Performance
```
Steps:
1. Open dashboard.php
2. Time how long it takes to load
3. Should be < 2 seconds

If loading is slow:
- Check indexes were created (Step 3 of setup.php)
- Check competencies table is populated
- Check no syntax errors in SQL queries

Expected Result: ✓ Dashboard loads within 2 seconds
```

---

### **SECTION 7: VOLUME/STRESS TESTS**

#### Test 7.1: Multiple Submissions
```
Steps:
1. Have 3 different employees each submit assessments
2. Each submit twice (different questionnaires)
3. Total: 6 submissions, 18-30 assessment records
4. Open dashboard.php
5. Should see:
   - Total Employees: 3
   - Total Assessments: 6+
   - Ratings are average of all

Expected Result: ✓ Handles multiple submissions
```

#### Test 7.2: Large Dataset Simulation
```
To test with 100+ records:
1. Insert test data via SQL:

INSERT INTO assessments (user_id, competency_id, self_rating, supervisor_rating, session_id, supervisor_id)
SELECT 
    u.user_id,
    c.competency_id,
    FLOOR(RAND() * 5),
    FLOOR(RAND() * 5),
    1,
    NULL
FROM users u
CROSS JOIN competencies c
LIMIT 100;

2. Open dashboard.php
3. Should still load quickly
4. Should display correct aggregations

Expected Result: ✓ Performs well with 100+ records
```

---

### **SECTION 8: ERROR RECOVERY TESTS**

#### Test 8.1: Database Connection Failure
```
Steps:
1. In MySQL > phpmyadmin, temporarily stop MySQL
2. Try to access dashboard.php
3. Should show error message (not crash)
4. Error message should be helpful

Expected: Connection error message, not blank page ✓
```

#### Test 8.2: Missing Competency ID
```
Steps:
1. Try to submit form with competency_id that doesn't exist
2. API should reject with error
3. Record should NOT be saved

Expected: ✓ Error handling prevents bad data
```

#### Test 8.3: Duplicate Submission Prevention
```
Steps:
1. Submit same form data twice rapidly
2. Check if 1 or 2 sessions created

Current behavior: Creates 2 (no duplicate prevention)
Future improvement: Add unique constraint or check

Expected: Understand current behavior before changing
```

---

## 🔧 COMMON ISSUES & SOLUTIONS

### **Issue 1: "Database connection failed"**
```
Cause: MySQL not running or wrong credentials
Solution:
1. Check XAMPP MySQL is green "Running"
2. Verify credentials in setup.php (root, no password)
3. Restart MySQL service
4. Re-run setup.php
```

### **Issue 2: "No tables created"**
```
Cause: Database doesn't exist or already exists with issues
Solution:
1. Check setup.php output for specific errors
2. In phpMyAdmin, manually check for existing tables
3. If issues, delete database and re-run setup.php
4. Or manually run SQL from DATABASE_SETUP_GUIDE.md
```

### **Issue 3: "Form submits but no database record"**
```
Cause: QUESTIONNAIRE.js not calling save_assessment.php
Solution:
1. Check browser console (F12) for errors
2. Add console.log() to verify fetch() is being called
3. Verify save_assessment.php exists and is accessible
4. Ensure JSON being sent is correct format
```

### **Issue 4: "Dashboard shows no data"**
```
Cause 1: No assessments in database
Solution: Submit at least 1 form first

Cause 2: Competencies not populated
Solution: Add competencies using SQL script

Cause 3: Query error
Solution: Check browser console, check PHP error logs
```

### **Issue 5: "Signature not validating"**
```
Cause: Canvas not properly initialized
Solution:
1. Check QUESTIONNAIRE.js setupSignature() function
2. Ensure canvas elements exist with correct IDs
3. Test canvas drawing manually
4. Check for JavaScript errors in console
```

### **Issue 6: "Email validation rejecting valid NEMSU emails"**
```
Cause: Email regex pattern doesn't match
Solution:
1. Check email pattern in login.html: /^[a-zA-Z0-9._%+-]+@nemsu\.edu\.ph$/i
2. Verify test emails match pattern exactly
3. Adjust pattern if NEMSU uses different email format
```

### **Issue 7: "Permissions denied when accessing dashboard"**
```
Current: Dashboard accessible to all
Future improvement: Add authentication check
```

---

## 📊 TEST REPORT TEMPLATE

Use this to document your testing:

```
TEST REPORT
Date: ___________
Tester: ___________

DATABASE CONNECTIVITY:
[ ] MySQL service running
[ ] phpMyAdmin accessible  
[ ] Database created
[ ] 5 tables present
[ ] Indexes created
[ ] Views created

DATA INTEGRITY:
[ ] Can insert test user
[ ] Can insert competencies
[ ] Foreign key relationships working
[ ] Constraints enforced

BACKEND API:
[ ] save_assessment.php accessible
[ ] Can submit valid assessment
[ ] Rejects invalid email
[ ] Rejects invalid ratings
[ ] Creates session records
[ ] Logs audit trail

FRONTEND FORMS:
[ ] Login/registration flow works
[ ] Questionnaire loads user data
[ ] Can select ratings
[ ] Can submit form
[ ] Form calls API (not just localStorage)

DATABASE AFTER SUBMISSION:
[ ] Assessments table has new records
[ ] Assessment_sessions table has entry
[ ] Audit_log has entry
[ ] All data correct

DASHBOARD:
[ ] Page loads
[ ] Shows assessment count > 0
[ ] Shows employee count > 0
[ ] Shows average ratings
[ ] Queries database (not hardcoded)

PERFORMANCE:
[ ] Dashboard loads < 2 seconds
[ ] Multiple submissions work
[ ] 100+ records handled well

ERROR HANDLING:
[ ] Bad email rejected
[ ] Bad ratings rejected
[ ] Missing fields rejected
[ ] Error messages helpful
[ ] No SQL injection possible

ISSUES FOUND:
1. ___________
2. ___________
3. ___________

SIGN-OFF: ___________  Date: ___________
```

---

## ✅ FINAL VALIDATION SIGN-OFF

Once all tests pass, you can confirm:

- ✓ Database is production-ready
- ✓ Forms connect to database
- ✓ Data integrity maintained
- ✓ Analytics working
- ✓ Error handling robust
- ✓ Performance acceptable
- ✓ Ready to deploy

**System Status: VALIDATED ✓**
