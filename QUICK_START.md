# Quick Start Guide - Database & Analytics Dashboard

## 📋 What You Now Have

I've created **4 complete files** to set up your database and analytics system:

1. **DATABASE_SETUP_GUIDE.md** - Complete step-by-step guide (detailed explanation)
2. **setup.php** - Automatic database setup script (one-click setup)
3. **save_assessment.php** - Backend to save form responses to database
4. **dashboard.php** - Analytics dashboard to view reports

---

## 🚀 QUICK START (5 MINUTES)

### Step 1: Open Setup Script
```
http://localhost/LOGIN%20FORM%20-%20ICT%20-%20QUESTIONNAIRES/setup.php
```

This will automatically:
- ✅ Create the database
- ✅ Create all 5 tables
- ✅ Create indexes for speed
- ✅ Create analytics views
- ✅ Add optional sample data

### Step 2: Access Your Dashboard
```
http://localhost/LOGIN%20FORM%20-%20ICT%20-%20QUESTIONNAIRES/dashboard.php
```

This shows:
- 📊 Overall statistics
- 🌟 Top performing competencies
- ⚠️ Areas needing improvement
- 📈 Performance by position
- 🏢 Performance by office
- 📅 Recent submissions

---

## 🗄️ Database Tables Explained

### **users** - Employee Information
Stores: Name, email, position, office, supervisor, department

### **competencies** - Assessment Questions
Stores: All the competency questions/behaviors from your questionnaires

### **assessment_sessions** - Form Submissions
Stores: When employee submitted form, which questionnaire type, status

### **assessments** - Employee Ratings
Stores: The actual ratings (0-4 scale) for each competency

### **audit_log** - Change History
Stores: Who changed what and when (for compliance)

---

## 📝 How Data Flows

```
Employee fills form
        ↓
Clicks "Proceed/Submit"
        ↓
save_assessment.php receives data
        ↓
Saves to assessments table
        ↓
Dashboard.php queries the data
        ↓
Shows analytics & charts
```

---

## 🔧 Configuration

All database settings are in the PHP files:

```php
$servername = "localhost";
$username = "root";           // XAMPP default
$password = "";               // XAMPP default (no password)
$dbname = "university_competency_assessment";
```

**If you changed XAMPP password:**
- Edit `setup.php` line 11
- Edit `save_assessment.php` line 24
- Edit `dashboard.php` line 11

---

## 📊 Dashboard Metrics

### Main Metrics Card (Top Left)
- **Total Employees Assessed** - How many people took the questionnaire
- **Total Assessments** - Total number of competencies rated
- **Average Self Rating** - What employees think of themselves (0-4)
- **Average Supervisor Rating** - What supervisors think (0-4)

### Ratings Scale
- **4** = Advanced Knowledge (Role Model)
- **3** = Sufficient Knowledge (Can guide others)
- **2** = Working Knowledge (Needs minimal guidance)
- **1** = Basic Knowledge (Needs guidance)
- **0** = Did not demonstrate

### Top Performing
Green badges = Competencies where everyone is doing well

### Needs Improvement
Red badges = Competencies where training is needed

---

## 🛠️ Customization

### Change Dashboard Title
Edit `dashboard.php` line 108:
```php
<h1>📊 Your Custom Title Here</h1>
```

### Change Colors
Search for hex codes in `dashboard.php` CSS section:
- `#667eea` = Purple theme color
- `#764ba2` = Second theme color

### Add More Metrics
Query examples in `dashboard.php` lines 28-78

---

## 🔗 Integration with Your Forms

Update your `QUESTIONNAIRE.js` to use the backend:

Replace the success message code with:
```javascript
// Send to database
fetch('save_assessment.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        email: userEmail,
        position: userPosition,
        questionnaire_type: 'Professor 1',
        supervisor_email: supervisorEmail,
        ratings: {
            1: rating1,
            2: rating2,
            // ... all ratings
        }
    })
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        alert('Assessment saved!');
    }
});
```

---

## 📈 Advanced Queries

Access database directly via phpMyAdmin to run custom queries:

### Top 5 Best Employees
```sql
SELECT u.first_name, u.last_name, AVG(a.supervisor_rating) as avg_rating
FROM assessments a
JOIN users u ON a.user_id = u.user_id
GROUP BY u.user_id
ORDER BY avg_rating DESC
LIMIT 5;
```

### Department Performance
```sql
SELECT department, AVG(supervisor_rating) as avg_rating, COUNT(*) as count
FROM assessments a
JOIN users u ON a.user_id = u.user_id
GROUP BY u.department
ORDER BY avg_rating DESC;
```

### Assessments This Month
```sql
SELECT COUNT(*) 
FROM assessments 
WHERE MONTH(assessment_date) = MONTH(NOW())
AND YEAR(assessment_date) = YEAR(NOW());
```

---

## 🔐 Security Features

- ✅ Prepared statements (prevents SQL injection)
- ✅ Input validation
- ✅ Error handling
- ✅ Audit logging
- ✅ Foreign key relationships

---

## 📱 Mobile Friendly

Dashboard is responsive - works on:
- ✅ Desktop
- ✅ Tablet
- ✅ Mobile phones

---

## 🐛 Troubleshooting

### "Database connection failed"
1. Check XAMPP MySQL is running
2. Verify username/password in PHP files
3. Run setup.php again

### "Table doesn't exist"
1. Open setup.php
2. Click "Add Sample Data"
3. Wait for completion

### "No data showing in dashboard"
1. Submit test questionnaire responses
2. Check save_assessment.php error logs
3. Verify competencies exist in database

### "Slow dashboard"
1. Make sure indexes were created (setup.php creates them)
2. Archive old data if you have 1000+ records
3. Consider upgrading database server

---

## 📞 Support Resources

- **phpMyAdmin** - `http://localhost/phpmyadmin`
- **Setup Guide** - Read `DATABASE_SETUP_GUIDE.md`
- **MySQL Documentation** - `https://dev.mysql.com/doc/`

---

## 📋 Checklist

- [ ] Run setup.php
- [ ] Verify database created in phpMyAdmin
- [ ] Access dashboard.php
- [ ] Verify all tables exist
- [ ] Submit test questionnaire
- [ ] Check data appears in dashboard
- [ ] Create backup (Database → Export in phpMyAdmin)
- [ ] Share dashboard link with users

---

## 💡 Tips

1. **Regular Backups** - Export database weekly
2. **Update Competencies** - Add new competencies as needed
3. **Monitor Trends** - Check dashboard monthly
4. **Archive Old Data** - Move old assessments to archive table after 2 years
5. **Train Users** - Show employees how to access dashboard

---

**You're ready to go! 🎉**

Start with: `http://localhost/LOGIN%20FORM%20-%20ICT%20-%20QUESTIONNAIRES/setup.php`
