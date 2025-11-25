# Step-by-Step Database Setup Guide for Analytics Dashboard

## Overview
This guide walks you through creating a database to store employee competency assessment data and prepare it for analytics/reporting.

---

## **PHASE 1: SETUP & PREPARATION**

### **Step 1: Choose Your Database Platform**

You have several options (running on XAMPP):

#### **Option A: MySQL (RECOMMENDED - Already in XAMPP)**
- Pre-installed with XAMPP
- Best for your current setup
- Easy to use with phpMyAdmin (included in XAMPP)

#### **Option B: SQL Server**
- Enterprise-grade
- Better for large deployments

#### **Option C: PostgreSQL**
- Open-source, powerful
- Better for complex analytics

**→ RECOMMENDATION: Use MySQL since it's already in your XAMPP installation**

---

## **PHASE 2: CREATE THE DATABASE STRUCTURE**

### **Step 2: Access phpMyAdmin**

1. Start XAMPP (Apache & MySQL modules)
2. Open browser → `http://localhost/phpmyadmin`
3. Log in (default: username = `root`, no password)
4. Click "New" on the left sidebar to create a new database

### **Step 3: Create the Main Database**

Name it: `university_competency_assessment`

**SQL Command to run:**
```sql
CREATE DATABASE IF NOT EXISTS university_competency_assessment;
USE university_competency_assessment;
```

---

## **PHASE 3: CREATE DATABASE TABLES**

### **Step 4: Create the USERS Table**

This stores employee information.

```sql
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    office VARCHAR(100),
    supervisor_id INT,
    department VARCHAR(100),
    date_created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id)
);
```

**What this stores:**
- Employee's name, email, position
- Which office/department they work in
- Who their supervisor is
- When they were added to the system

---

### **Step 5: Create the COMPETENCIES Table**

This defines all the competencies and behaviors being assessed.

```sql
CREATE TABLE competencies (
    competency_id INT AUTO_INCREMENT PRIMARY KEY,
    competency_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    sub_category VARCHAR(100),
    description TEXT,
    position_level VARCHAR(50)
);
```

**Example data to insert:**
```sql
INSERT INTO competencies VALUES
(1, 'Energizes and drives others for achieving set objectives', 'Core Competencies', 'Accountability', 'Sample behavior description', 'Professor 1'),
(2, 'Holds others accountable for delivering high standards', 'Core Competencies', 'Accountability', 'Sample behavior description', 'Professor 1'),
(3, 'Maintains a strong focus on priorities', 'Core Competencies', 'Accountability', 'Sample behavior description', 'Professor 1');
```

**What this stores:**
- All the competency questions/behaviors from your questionnaires
- Which category they belong to (Core Competencies, Leadership, etc.)
- Which position level uses this competency

---

### **Step 6: Create the ASSESSMENTS Table**

This is the main table storing all the responses/ratings.

```sql
CREATE TABLE assessments (
    assessment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    competency_id INT NOT NULL,
    self_rating INT CHECK (self_rating >= 0 AND self_rating <= 4),
    supervisor_rating INT CHECK (supervisor_rating >= 0 AND supervisor_rating <= 4),
    assessment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    supervisor_id INT,
    session_id INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (competency_id) REFERENCES competencies(competency_id),
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id),
    FOREIGN KEY (session_id) REFERENCES assessment_sessions(session_id)
);
```

**What this stores:**
- Who took the assessment (user_id)
- Which competency was rated
- What rating they gave themselves (0-4 scale)
- What rating their supervisor gave
- When it was completed
- Which assessment session/form submission it belongs to

---

### **Step 7: Create the ASSESSMENT_SESSIONS Table**

This tracks form submissions and keeps them organized.

```sql
CREATE TABLE assessment_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    questionnaire_type VARCHAR(50),
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'Completed',
    supervisor_id INT,
    employee_signature LONGBLOB,
    supervisor_signature LONGBLOB,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id)
);
```

**What this stores:**
- Which employee submitted a questionnaire
- What type (Professor 1, Instructor 2, etc.)
- When they submitted it
- Their supervisor's ID
- Digital signatures

---

### **Step 8: Create an AUDIT_LOG Table (Optional but Recommended)**

For tracking changes and maintaining data integrity.

```sql
CREATE TABLE audit_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    table_modified VARCHAR(50),
    record_id INT,
    old_value TEXT,
    new_value TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## **PHASE 4: CREATE INDEXES FOR PERFORMANCE**

### **Step 9: Add Indexes**

Indexes speed up queries for your dashboard.

```sql
-- Create indexes for faster searches
CREATE INDEX idx_user_position ON users(position);
CREATE INDEX idx_user_office ON users(office);
CREATE INDEX idx_assessment_user ON assessments(user_id);
CREATE INDEX idx_assessment_date ON assessments(assessment_date);
CREATE INDEX idx_assessment_competency ON assessments(competency_id);
CREATE INDEX idx_session_date ON assessment_sessions(submission_date);
CREATE INDEX idx_session_status ON assessment_sessions(status);
```

**Why:**
- Makes dashboard queries run faster
- Important when you have thousands of records

---

## **PHASE 5: POPULATE INITIAL DATA**

### **Step 10: Add Employees to the System**

```sql
INSERT INTO users (email, first_name, last_name, position, office, department) 
VALUES 
('john.doe@university.edu', 'John', 'Doe', 'Professor 1', 'College of Science', 'Physics'),
('jane.smith@university.edu', 'Jane', 'Smith', 'Associate Professor 1', 'College of Science', 'Chemistry'),
('mark.wilson@university.edu', 'Mark', 'Wilson', 'Instructor 1', 'College of Engineering', 'Civil Engineering');
```

---

### **Step 11: Assign Supervisors**

```sql
-- Update supervisor relationships
UPDATE users SET supervisor_id = 1 WHERE user_id = 2;
UPDATE users SET supervisor_id = 1 WHERE user_id = 3;
```

---

### **Step 12: Add All Competencies**

Extract competencies from your HTML questionnaires and insert them:

```sql
INSERT INTO competencies (competency_name, category, sub_category, position_level) VALUES
-- Core Competencies - Accountability
('Energizes and drives others for achieving set objectives', 'Core Competencies', 'Accountability', 'Professor 1'),
('Holds others accountable for delivering high standards', 'Core Competencies', 'Accountability', 'Professor 1'),
('Maintains a strong focus on priorities', 'Core Competencies', 'Accountability', 'Professor 1'),

-- Leadership Competencies - Strategic Thinking
('Ensures relevant issues are effectively fed into consideration', 'Leadership Competencies', 'Strategic Thinking', 'Professor 1'),
('Actively seeks out knowledge and shares experiences', 'Leadership Competencies', 'Strategic Thinking', 'Professor 1'),

-- Add more as needed...
```

---

## **PHASE 6: CONNECT YOUR FORMS TO THE DATABASE**

### **Step 13: Update Your JavaScript to Save Data**

Modify your `QUESTIONNAIRE.js` to send data to a backend API instead of just showing a success message.

**Create a new file: `save_assessment.php`**

```php
<?php
header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "university_competency_assessment";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(array("success" => false, "error" => "Connection failed")));
}

// Get JSON data from the form
$data = json_decode(file_get_contents("php://input"), true);

// Extract user info
$user_email = $data['email'];
$position = $data['position'];

// Get user_id from email
$user_query = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$user_query->bind_param("s", $user_email);
$user_query->execute();
$user_result = $user_query->get_result();

if ($user_result->num_rows == 0) {
    die(json_encode(array("success" => false, "error" => "User not found")));
}

$user_row = $user_result->fetch_assoc();
$user_id = $user_row['user_id'];

// Create assessment session
$questionnaire_type = $data['questionnaire_type'];
$supervisor_id = $data['supervisor_id'];

$session_query = $conn->prepare("INSERT INTO assessment_sessions (user_id, questionnaire_type, supervisor_id) VALUES (?, ?, ?)");
$session_query->bind_param("isi", $user_id, $questionnaire_type, $supervisor_id);
$session_query->execute();
$session_id = $conn->insert_id;

// Insert each rating
$ratings = $data['ratings']; // Array of {competency_id: rating}

$stmt = $conn->prepare("INSERT INTO assessments (user_id, competency_id, self_rating, session_id) VALUES (?, ?, ?, ?)");

foreach ($ratings as $competency_id => $rating) {
    $stmt->bind_param("iiii", $user_id, $competency_id, $rating, $session_id);
    $stmt->execute();
}

$conn->close();

echo json_encode(array("success" => true, "message" => "Assessment saved successfully", "session_id" => $session_id));
?>
```

---

### **Step 14: Update QUESTIONNAIRE.js to Submit to Database**

Replace the success message with database submission:

```javascript
function handleFormSubmission(e) {
    e.preventDefault();
    
    // ... validation code ...
    
    // Collect all ratings
    const ratings = {};
    const selects = document.querySelectorAll('select');
    
    let competencyIndex = 1;
    selects.forEach(select => {
        if (select.value) {
            ratings[competencyIndex] = parseInt(select.value);
            competencyIndex++;
        }
    });
    
    // Prepare data for submission
    const submissionData = {
        email: localStorage.getItem('userEmail'),
        position: localStorage.getItem('userPosition'),
        questionnaire_type: document.querySelector('h2').textContent,
        supervisor_id: localStorage.getItem('supervisorId'),
        ratings: ratings
    };
    
    // Send to database
    fetch('save_assessment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(submissionData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSubmissionSuccess();
            // Redirect after 3 seconds
            setTimeout(() => {
                window.location.href = 'INDEX.html';
            }, 3000);
        } else {
            alert('Error saving assessment: ' + data.error);
        }
    })
    .catch(error => console.error('Error:', error));
}
```

---

## **PHASE 7: CREATE VIEWS FOR ANALYTICS**

### **Step 15: Create Summary Views for Dashboard**

These make it easy to pull data for your dashboard.

**Average Ratings by Position:**
```sql
CREATE VIEW vw_avg_ratings_by_position AS
SELECT 
    u.position,
    c.category,
    c.sub_category,
    AVG(a.self_rating) as avg_self_rating,
    AVG(a.supervisor_rating) as avg_supervisor_rating,
    COUNT(a.assessment_id) as total_assessments
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
GROUP BY u.position, c.category, c.sub_category;
```

**Ratings by Office:**
```sql
CREATE VIEW vw_ratings_by_office AS
SELECT 
    u.office,
    u.department,
    c.category,
    AVG(a.self_rating) as avg_self_rating,
    COUNT(DISTINCT u.user_id) as employee_count
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
GROUP BY u.office, u.department, c.category;
```

**Individual Employee Dashboard:**
```sql
CREATE VIEW vw_employee_performance AS
SELECT 
    u.user_id,
    u.first_name,
    u.last_name,
    u.position,
    u.office,
    c.competency_name,
    c.category,
    c.sub_category,
    a.self_rating,
    a.supervisor_rating,
    CASE 
        WHEN a.supervisor_rating > a.self_rating THEN 'Underestimated'
        WHEN a.supervisor_rating < a.self_rating THEN 'Overestimated'
        ELSE 'Accurate'
    END as rating_alignment,
    a.assessment_date
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
ORDER BY u.user_id, c.category;
```

---

## **PHASE 8: BACKUP & MAINTENANCE**

### **Step 16: Create Regular Backups**

In phpMyAdmin:
1. Click on your database name
2. Click "Export" tab
3. Select "SQL" format
4. Click "Go"
5. Save the file with date: `backup_2025-11-25.sql`

**Or use command line:**
```bash
mysqldump -u root university_competency_assessment > backup_$(date +%Y-%m-%d).sql
```

---

## **PHASE 9: CREATE THE ANALYTICS DASHBOARD**

### **Step 17: Dashboard Queries**

Use these queries to pull data for your dashboard:

**1. Overall Performance Overview:**
```sql
SELECT 
    COUNT(DISTINCT user_id) as total_employees,
    COUNT(DISTINCT assessment_id) as total_assessments,
    ROUND(AVG(self_rating), 2) as avg_self_rating,
    ROUND(AVG(supervisor_rating), 2) as avg_supervisor_rating
FROM assessments;
```

**2. Top Performing Competencies:**
```sql
SELECT 
    c.competency_name,
    c.category,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as assessment_count
FROM assessments a
JOIN competencies c ON a.competency_id = c.competency_id
GROUP BY c.competency_id
ORDER BY avg_rating DESC
LIMIT 10;
```

**3. Competencies Needing Improvement:**
```sql
SELECT 
    c.competency_name,
    c.category,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as assessment_count
FROM assessments a
JOIN competencies c ON a.competency_id = c.competency_id
GROUP BY c.competency_id
ORDER BY avg_rating ASC
LIMIT 10;
```

**4. Performance by Department:**
```sql
SELECT 
    u.office,
    u.department,
    COUNT(DISTINCT u.user_id) as employee_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating
FROM assessments a
JOIN users u ON a.user_id = u.user_id
GROUP BY u.office, u.department
ORDER BY avg_rating DESC;
```

---

## **QUICK REFERENCE: Complete Setup SQL Script**

Copy and paste this entire script into phpMyAdmin SQL tab to set up everything at once:

```sql
-- Create Database
CREATE DATABASE IF NOT EXISTS university_competency_assessment;
USE university_competency_assessment;

-- Users Table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    office VARCHAR(100),
    supervisor_id INT,
    department VARCHAR(100),
    date_created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id)
);

-- Competencies Table
CREATE TABLE competencies (
    competency_id INT AUTO_INCREMENT PRIMARY KEY,
    competency_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    sub_category VARCHAR(100),
    description TEXT,
    position_level VARCHAR(50)
);

-- Assessment Sessions Table
CREATE TABLE assessment_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    questionnaire_type VARCHAR(50),
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'Completed',
    supervisor_id INT,
    employee_signature LONGBLOB,
    supervisor_signature LONGBLOB,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id)
);

-- Assessments Table
CREATE TABLE assessments (
    assessment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    competency_id INT NOT NULL,
    self_rating INT CHECK (self_rating >= 0 AND self_rating <= 4),
    supervisor_rating INT CHECK (supervisor_rating >= 0 AND supervisor_rating <= 4),
    assessment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    supervisor_id INT,
    session_id INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (competency_id) REFERENCES competencies(competency_id),
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id),
    FOREIGN KEY (session_id) REFERENCES assessment_sessions(session_id)
);

-- Audit Log Table
CREATE TABLE audit_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    table_modified VARCHAR(50),
    record_id INT,
    old_value TEXT,
    new_value TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Indexes
CREATE INDEX idx_user_position ON users(position);
CREATE INDEX idx_user_office ON users(office);
CREATE INDEX idx_assessment_user ON assessments(user_id);
CREATE INDEX idx_assessment_date ON assessments(assessment_date);
CREATE INDEX idx_assessment_competency ON assessments(competency_id);
CREATE INDEX idx_session_date ON assessment_sessions(submission_date);
CREATE INDEX idx_session_status ON assessment_sessions(status);

-- Create Views for Analytics
CREATE VIEW vw_avg_ratings_by_position AS
SELECT 
    u.position,
    c.category,
    c.sub_category,
    AVG(a.self_rating) as avg_self_rating,
    AVG(a.supervisor_rating) as avg_supervisor_rating,
    COUNT(a.assessment_id) as total_assessments
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
GROUP BY u.position, c.category, c.sub_category;

CREATE VIEW vw_ratings_by_office AS
SELECT 
    u.office,
    u.department,
    c.category,
    AVG(a.self_rating) as avg_self_rating,
    COUNT(DISTINCT u.user_id) as employee_count
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
GROUP BY u.office, u.department, c.category;

CREATE VIEW vw_employee_performance AS
SELECT 
    u.user_id,
    u.first_name,
    u.last_name,
    u.position,
    u.office,
    c.competency_name,
    c.category,
    c.sub_category,
    a.self_rating,
    a.supervisor_rating,
    a.assessment_date
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
ORDER BY u.user_id, c.category;
```

---

## **IMPLEMENTATION TIMELINE**

| Phase | Task | Time | Status |
|-------|------|------|--------|
| 1 | Setup MySQL & Access phpMyAdmin | 15 min | Start |
| 2 | Create Database | 5 min | |
| 3 | Create All 5 Tables | 20 min | |
| 4 | Add Indexes | 5 min | |
| 5 | Populate Sample Data | 15 min | |
| 6 | Create PHP Backend | 30 min | |
| 7 | Connect Forms to Database | 20 min | |
| 8 | Create Views | 10 min | |
| 9 | Test & Verify | 20 min | |
| **Total** | | **140 min (2.3 hrs)** | |

---

## **TROUBLESHOOTING COMMON ISSUES**

### **Issue: "Access Denied" when connecting**
- Make sure XAMPP MySQL module is running
- Check username/password in PHP files
- Default XAMPP: username = `root`, password = empty

### **Issue: "Table doesn't exist"**
- Make sure you're using the correct database name
- Check spelling of database and table names
- Use `USE university_competency_assessment;` before queries

### **Issue: Foreign Key Errors**
- Insert parent records first (users before assessments)
- Check that referenced IDs actually exist
- Make sure data types match (INT to INT, etc.)

### **Issue: Slow Dashboard Queries**
- Make sure indexes were created (Step 9)
- Add more indexes on frequently queried columns
- Consider archiving old data to a separate table

---

## **NEXT STEPS**

1. ✅ Follow the steps above to set up the database
2. ✅ Create the PHP backend (`save_assessment.php`)
3. ✅ Update your questionnaire forms to submit data
4. ✅ Build your analytics dashboard (use Power BI, Tableau, or custom HTML)
5. ✅ Set up automated backups
6. ✅ Monitor database performance

---

**Questions? Common Issues? Check the TROUBLESHOOTING section above.**
