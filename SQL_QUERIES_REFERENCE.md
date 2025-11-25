# Database SQL Cheat Sheet for Analytics

This file contains all SQL queries you might need for your analytics dashboard.

---

## 📊 OVERALL STATISTICS

### Total Summary
```sql
SELECT 
    COUNT(DISTINCT user_id) as total_employees,
    COUNT(DISTINCT session_id) as total_submissions,
    COUNT(*) as total_ratings,
    ROUND(AVG(self_rating), 2) as avg_self_rating,
    ROUND(AVG(supervisor_rating), 2) as avg_supervisor_rating,
    MIN(assessment_date) as first_assessment,
    MAX(assessment_date) as last_assessment
FROM assessments;
```

### Response Rate
```sql
SELECT 
    COUNT(DISTINCT u.user_id) as total_employees,
    COUNT(DISTINCT s.user_id) as employees_assessed,
    ROUND(COUNT(DISTINCT s.user_id) * 100 / COUNT(DISTINCT u.user_id), 2) as response_rate_percent
FROM users u
LEFT JOIN assessment_sessions s ON u.user_id = s.user_id;
```

---

## 👥 EMPLOYEE PERFORMANCE

### Individual Employee Profile
```sql
SELECT 
    u.user_id,
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    u.department,
    ROUND(AVG(a.self_rating), 2) as avg_self_rating,
    ROUND(AVG(a.supervisor_rating), 2) as avg_supervisor_rating,
    COUNT(a.assessment_id) as total_competencies_rated,
    MAX(a.assessment_date) as last_assessment_date
FROM users u
LEFT JOIN assessments a ON u.user_id = a.user_id
WHERE u.user_id = [ENTER_USER_ID]
GROUP BY u.user_id;
```

### All Employees Ranked by Performance
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as competencies_rated,
    CASE 
        WHEN AVG(a.supervisor_rating) >= 3.5 THEN 'Excellent'
        WHEN AVG(a.supervisor_rating) >= 2.5 THEN 'Good'
        WHEN AVG(a.supervisor_rating) >= 1.5 THEN 'Fair'
        ELSE 'Needs Improvement'
    END as performance_level
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.user_id
ORDER BY avg_rating DESC;
```

### Top 10 Performers
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.user_id
ORDER BY avg_rating DESC
LIMIT 10;
```

### Bottom 10 Performers (Need Development)
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.user_id
ORDER BY avg_rating ASC
LIMIT 10;
```

---

## 🎯 COMPETENCY ANALYSIS

### All Competencies with Ratings
```sql
SELECT 
    c.competency_name,
    c.category,
    c.sub_category,
    ROUND(AVG(a.self_rating), 2) as avg_self_rating,
    ROUND(AVG(a.supervisor_rating), 2) as avg_supervisor_rating,
    COUNT(a.assessment_id) as times_assessed,
    ROUND(AVG(a.supervisor_rating) - AVG(a.self_rating), 2) as rating_gap
FROM competencies c
LEFT JOIN assessments a ON c.competency_id = a.competency_id
GROUP BY c.competency_id
ORDER BY c.category, c.sub_category;
```

### Top 10 Strongest Competencies
```sql
SELECT 
    c.competency_name,
    c.category,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as assessment_count
FROM assessments a
JOIN competencies c ON a.competency_id = c.competency_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY c.competency_id
ORDER BY avg_rating DESC
LIMIT 10;
```

### Top 10 Weakest Competencies (Training Priorities)
```sql
SELECT 
    c.competency_name,
    c.category,
    c.sub_category,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as times_assessed,
    COUNT(DISTINCT a.user_id) as employees_needing_help
FROM assessments a
JOIN competencies c ON a.competency_id = c.competency_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY c.competency_id
HAVING avg_rating < 2.5
ORDER BY avg_rating ASC
LIMIT 10;
```

### Competency by Category
```sql
SELECT 
    c.category,
    c.sub_category,
    COUNT(c.competency_id) as competency_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as total_assessments
FROM competencies c
LEFT JOIN assessments a ON c.competency_id = a.competency_id
GROUP BY c.category, c.sub_category
ORDER BY c.category, avg_rating DESC;
```

---

## 📊 POSITION & ROLE ANALYSIS

### Performance by Position Level
```sql
SELECT 
    u.position,
    COUNT(DISTINCT u.user_id) as employee_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as total_competencies_rated
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.position
ORDER BY avg_rating DESC;
```

### All Positions Ranked
```sql
SELECT 
    u.position,
    COUNT(DISTINCT u.user_id) as employee_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    MIN(a.supervisor_rating) as min_rating,
    MAX(a.supervisor_rating) as max_rating,
    ROUND(STDDEV(a.supervisor_rating), 2) as std_deviation
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.position
ORDER BY avg_rating DESC;
```

---

## 🏢 OFFICE & DEPARTMENT ANALYSIS

### Performance by Office
```sql
SELECT 
    u.office,
    COUNT(DISTINCT u.user_id) as employee_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as total_assessments
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.office
ORDER BY avg_rating DESC;
```

### Performance by Department
```sql
SELECT 
    u.department,
    COUNT(DISTINCT u.user_id) as employee_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
    COUNT(a.assessment_id) as total_assessments
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL AND u.department IS NOT NULL
GROUP BY u.department
ORDER BY avg_rating DESC;
```

### Office & Department Matrix
```sql
SELECT 
    u.office,
    u.department,
    COUNT(DISTINCT u.user_id) as employee_count,
    ROUND(AVG(a.supervisor_rating), 2) as avg_rating
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.office, u.department
ORDER BY u.office, avg_rating DESC;
```

---

## 📈 SUPERVISOR EFFECTIVENESS

### Supervisors and Their Teams
```sql
SELECT 
    CONCAT(sup.first_name, ' ', sup.last_name) as supervisor_name,
    COUNT(DISTINCT emp.user_id) as team_size,
    ROUND(AVG(a.supervisor_rating), 2) as team_avg_rating
FROM users sup
JOIN users emp ON sup.user_id = emp.supervisor_id
JOIN assessments a ON emp.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY sup.user_id
ORDER BY team_avg_rating DESC;
```

### Self-Awareness Analysis (Self vs Supervisor Ratings)
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    ROUND(AVG(a.self_rating), 2) as avg_self_rating,
    ROUND(AVG(a.supervisor_rating), 2) as avg_supervisor_rating,
    ROUND(AVG(a.self_rating) - AVG(a.supervisor_rating), 2) as rating_difference,
    CASE 
        WHEN AVG(a.self_rating) > AVG(a.supervisor_rating) + 0.5 THEN 'Overestimating'
        WHEN AVG(a.self_rating) < AVG(a.supervisor_rating) - 0.5 THEN 'Underestimating'
        ELSE 'Realistic'
    END as self_awareness
FROM users u
JOIN assessments a ON u.user_id = a.user_id
WHERE a.supervisor_rating IS NOT NULL
GROUP BY u.user_id
ORDER BY rating_difference DESC;
```

---

## 📅 TIME-BASED ANALYSIS

### Assessments This Month
```sql
SELECT 
    COUNT(*) as assessments_this_month,
    COUNT(DISTINCT user_id) as unique_employees,
    ROUND(AVG(supervisor_rating), 2) as avg_rating
FROM assessments
WHERE MONTH(assessment_date) = MONTH(NOW())
AND YEAR(assessment_date) = YEAR(NOW());
```

### Assessments by Month (Year to Date)
```sql
SELECT 
    DATE_TRUNC(assessment_date, MONTH) as month,
    COUNT(*) as assessment_count,
    COUNT(DISTINCT user_id) as unique_employees,
    ROUND(AVG(supervisor_rating), 2) as avg_rating
FROM assessments
WHERE YEAR(assessment_date) = YEAR(NOW())
GROUP BY MONTH(assessment_date)
ORDER BY month DESC;
```

### Recent Submissions
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    s.submission_date,
    s.questionnaire_type,
    COUNT(a.assessment_id) as competencies_rated
FROM assessment_sessions s
JOIN users u ON s.user_id = u.user_id
LEFT JOIN assessments a ON s.session_id = a.session_id
ORDER BY s.submission_date DESC
LIMIT 20;
```

### Assessment Timeline
```sql
SELECT 
    DATE(assessment_date) as assessment_date,
    COUNT(*) as daily_assessments,
    COUNT(DISTINCT user_id) as employees_assessed,
    ROUND(AVG(supervisor_rating), 2) as daily_avg_rating
FROM assessments
GROUP BY DATE(assessment_date)
ORDER BY assessment_date DESC;
```

---

## 🔍 DATA QUALITY & VALIDATION

### Find Missing Ratings
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    COUNT(*) as assessments_without_supervisor_rating
FROM assessments a
JOIN users u ON a.user_id = u.user_id
WHERE a.supervisor_rating IS NULL
GROUP BY a.user_id;
```

### Incomplete Submissions
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    s.questionnaire_type,
    COUNT(a.assessment_id) as ratings_provided,
    (SELECT COUNT(*) FROM competencies WHERE position_level = u.position) as required_competencies,
    CASE 
        WHEN COUNT(a.assessment_id) < (SELECT COUNT(*) FROM competencies WHERE position_level = u.position) 
        THEN 'INCOMPLETE' 
        ELSE 'COMPLETE' 
    END as status
FROM assessment_sessions s
JOIN users u ON s.user_id = u.user_id
LEFT JOIN assessments a ON s.session_id = a.session_id
GROUP BY s.session_id;
```

### Duplicate Submissions
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    COUNT(s.session_id) as submission_count,
    MIN(s.submission_date) as first_submission,
    MAX(s.submission_date) as latest_submission
FROM assessment_sessions s
JOIN users u ON s.user_id = u.user_id
GROUP BY s.user_id, u.position
HAVING COUNT(s.session_id) > 1
ORDER BY submission_count DESC;
```

---

## 📝 AUDIT & COMPLIANCE

### Audit Log Summary
```sql
SELECT 
    DATE(timestamp) as log_date,
    COUNT(*) as total_actions,
    action,
    COUNT(DISTINCT user_id) as unique_users
FROM audit_log
GROUP BY DATE(timestamp), action
ORDER BY log_date DESC;
```

### Who Changed What
```sql
SELECT 
    al.timestamp,
    CONCAT(u.first_name, ' ', u.last_name) as user_name,
    al.action,
    al.table_modified,
    al.old_value,
    al.new_value
FROM audit_log al
LEFT JOIN users u ON al.user_id = u.user_id
ORDER BY al.timestamp DESC
LIMIT 100;
```

---

## 📊 EXPORT DATA FOR REPORTS

### Export All Assessments
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    u.department,
    c.competency_name,
    c.category,
    c.sub_category,
    a.self_rating,
    a.supervisor_rating,
    a.assessment_date
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
ORDER BY a.assessment_date DESC, u.last_name, c.category;
```

### Export by Position
```sql
SELECT 
    CONCAT(u.first_name, ' ', u.last_name) as employee_name,
    u.position,
    u.office,
    c.competency_name,
    c.category,
    a.self_rating,
    a.supervisor_rating,
    ROUND(AVG(a.supervisor_rating) OVER (PARTITION BY u.position, c.category), 2) as position_avg
FROM assessments a
JOIN users u ON a.user_id = u.user_id
JOIN competencies c ON a.competency_id = c.competency_id
WHERE u.position = '[ENTER_POSITION]'
ORDER BY u.last_name, c.category;
```

---

## 🛠️ MAINTENANCE QUERIES

### Clean Old Audit Logs (Keep 90 days)
```sql
DELETE FROM audit_log 
WHERE timestamp < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

### Count Records by Table
```sql
SELECT 
    'users' as table_name, COUNT(*) as record_count FROM users
UNION ALL
SELECT 'competencies', COUNT(*) FROM competencies
UNION ALL
SELECT 'assessment_sessions', COUNT(*) FROM assessment_sessions
UNION ALL
SELECT 'assessments', COUNT(*) FROM assessments
UNION ALL
SELECT 'audit_log', COUNT(*) FROM audit_log;
```

### Database Size
```sql
SELECT 
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) as size_mb
FROM information_schema.tables
WHERE table_schema = 'university_competency_assessment'
ORDER BY size_mb DESC;
```

---

## 🚀 RUNNING THESE QUERIES

### In phpMyAdmin:
1. Open `http://localhost/phpmyadmin`
2. Select `university_competency_assessment` database
3. Click "SQL" tab
4. Paste query
5. Click "Go"

### In Command Line:
```bash
mysql -u root university_competency_assessment < query.sql
```

### In PHP:
```php
$result = $conn->query("SELECT * FROM users;");
$data = $result->fetch_all(MYSQLI_ASSOC);
```

---

**Need help? Refer to DATABASE_SETUP_GUIDE.md for detailed explanations.**
