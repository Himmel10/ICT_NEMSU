# 🔧 TECHNICAL IMPLEMENTATION DETAILS & CODE MODIFICATIONS

---

## 1️⃣ CURRENT STATE ANALYSIS

### What's Already Working ✓

```javascript
// Current Frontend Flow (localStorage only):
User Registration → Data saved to localStorage
     ↓
User Login → Checks localStorage
     ↓
Questionnaire Form → Collects ratings
     ↓
handleFormSubmission() → Shows success message
     ↓
STOPS HERE ❌ (Data only in browser, not in database)
```

### What Needs to Be Added

```php
// Missing Backend Integration:
handleFormSubmission() should call save_assessment.php
     ↓
save_assessment.php receives JSON POST
     ↓
Validates data (email exists, ratings 0-4)
     ↓
Inserts into assessments table
     ↓
Returns JSON success response
     ↓
Data now in database ✓
```

---

## 2️⃣ MODIFICATION REQUIRED: QUESTIONNAIRE.js

### Location: `QUESTIONNAIRE.js` (Lines 100-120)

### Current Code (INCOMPLETE):
```javascript
function handleFormSubmission(e) {
    e.preventDefault();
    
    // Validate that all required rating fields are filled
    const selects = document.querySelectorAll('select');
    let allSelected = true;
    
    selects.forEach(select => {
        if (!select.value && select.parentElement.parentElement.tagName === 'TR') {
            allSelected = false;
            select.style.borderColor = '#e74c3c';
        } else if (select.value) {
            select.style.borderColor = '#2ecc71';
        }
    });
    
    if (!allSelected) {
        alert('Please complete all competency ratings before proceeding.');
        return;
    }
    
    // ... signature validation code ...
    
    const position = localStorage.getItem('userPosition');
    const userName = localStorage.getItem('userFirstName') + ' ' + localStorage.getItem('userLastName');
    
    alert(`Form submitted successfully for ${formatPositionName(position)}!\n\nThank you, ${userName}!`);
    
    showSubmissionSuccess();  // ❌ JUST SHOWS MESSAGE, DOESN'T SAVE TO DB
}
```

### Enhanced Code (COMPLETE WITH DATABASE):
```javascript
function handleFormSubmission(e) {
    e.preventDefault();
    
    // ===== VALIDATION SECTION =====
    // Validate that all required rating fields are filled
    const selects = document.querySelectorAll('select');
    let allSelected = true;
    
    selects.forEach(select => {
        if (!select.value && select.parentElement.parentElement.tagName === 'TR') {
            allSelected = false;
            select.style.borderColor = '#e74c3c';
        } else if (select.value) {
            select.style.borderColor = '#2ecc71';
        }
    });
    
    if (!allSelected) {
        alert('Please complete all competency ratings before proceeding.');
        return;
    }
    
    // Check if signatures are provided
    const employeeCanvas = document.getElementById('employeeSignature');
    const supervisorCanvas = document.getElementById('supervisorSignature');
    
    let hasEmployeeSignature = false;
    let hasSupervisorSignature = false;
    
    if (employeeCanvas) {
        hasEmployeeSignature = !isCanvasBlank(employeeCanvas);
        if (!hasEmployeeSignature) {
            alert('Please provide your signature before proceeding.');
            employeeCanvas.style.border = '2px solid #e74c3c';
            employeeCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        } else {
            employeeCanvas.style.border = '2px solid #2ecc71';
        }
    }
    
    if (supervisorCanvas) {
        hasSupervisorSignature = !isCanvasBlank(supervisorCanvas);
        if (!hasSupervisorSignature) {
            alert('Please provide supervisor signature before proceeding.');
            supervisorCanvas.style.border = '2px solid #e74c3c';
            supervisorCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        } else {
            supervisorCanvas.style.border = '2px solid #2ecc71';
        }
    }
    
    if (!hasEmployeeSignature || !hasSupervisorSignature) {
        alert('Both employee and supervisor signatures are required to proceed.');
        return;
    }
    
    // ===== DATA COLLECTION SECTION (NEW) =====
    // Collect all form data for submission
    const formData = {
        email: localStorage.getItem('userEmail'),
        first_name: localStorage.getItem('userFirstName'),
        last_name: localStorage.getItem('userLastName'),
        position: localStorage.getItem('userPosition'),
        department: localStorage.getItem('userDepartment'),
        questionnaire_type: getCurrentQuestionnaireName(),
        supervisor_email: document.getElementById('supervisor')?.value || null,
        ratings: collectAllRatings()
    };
    
    // Validate collected data
    if (!formData.email) {
        alert('Error: User email not found. Please log in again.');
        return;
    }
    
    if (Object.keys(formData.ratings).length === 0) {
        alert('Error: No ratings collected. Please fill the form.');
        return;
    }
    
    // ===== DATABASE SUBMISSION SECTION (NEW) =====
    console.log('Submitting form data:', formData);
    
    // Show loading state
    const proceedBtn = document.getElementById('proceed-btn');
    const originalText = proceedBtn.textContent;
    proceedBtn.disabled = true;
    proceedBtn.textContent = 'Submitting...';
    
    // Send data to save_assessment.php
    fetch('save_assessment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(formData)
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        
        // Re-enable button
        proceedBtn.disabled = false;
        proceedBtn.textContent = originalText;
        
        if (data.success) {
            // ✓ Success - data saved to database
            console.log('✓ Assessment saved to database:', data);
            
            const position = localStorage.getItem('userPosition');
            const userName = localStorage.getItem('userFirstName') + ' ' + localStorage.getItem('userLastName');
            
            alert(`Form submitted successfully for ${formatPositionName(position)}!\n\n` +
                  `Thank you, ${userName}!\n\n` +
                  `Session ID: ${data.session_id}\n` +
                  `Assessments Saved: ${data.assessments_saved}`);
            
            showSubmissionSuccess();
            
            // Optional: Redirect or clear form
            // setTimeout(() => {
            //     window.location.href = 'INDEX.html';
            // }, 2000);
        } else {
            // ✗ Error from database
            console.error('✗ Database error:', data.error);
            alert('Error submitting assessment: ' + data.error);
        }
    })
    .catch(error => {
        // ✗ Network error
        console.error('✗ Network error:', error);
        proceedBtn.disabled = false;
        proceedBtn.textContent = originalText;
        alert('Error submitting form: ' + error.message + '\n\nPlease check your internet connection.');
    });
}

// ===== HELPER FUNCTIONS (NEW) =====

/**
 * Get current questionnaire name from page title or URL
 */
function getCurrentQuestionnaireName() {
    // Get from document title
    const pageTitle = document.title || '';
    
    // Map title text to questionnaire type
    if (pageTitle.includes('Professor 1') || pageTitle.includes('PROF-1')) return 'PROF-1';
    if (pageTitle.includes('Professor 2') || pageTitle.includes('PROF-2')) return 'PROF-2';
    if (pageTitle.includes('Professor 3') || pageTitle.includes('PROF-3')) return 'PROF-3';
    if (pageTitle.includes('Professor 4') || pageTitle.includes('PROF-4')) return 'PROF-4';
    if (pageTitle.includes('Professor 5') || pageTitle.includes('PROF-5')) return 'PROF-5';
    if (pageTitle.includes('Professor 6') || pageTitle.includes('PROF-6')) return 'PROF-6';
    
    if (pageTitle.includes('Instructor 1') || pageTitle.includes('INSTRUCTOR-1')) return 'INSTRUCTOR-1';
    if (pageTitle.includes('Instructor 2') || pageTitle.includes('INSTRUCTOR-2')) return 'INSTRUCTOR-2';
    if (pageTitle.includes('Instructor 3') || pageTitle.includes('INSTRUCTOR-3')) return 'INSTRUCTOR-3';
    
    if (pageTitle.includes('Assistant Professor') || pageTitle.includes('ASSIS')) return 'ASSIS-1';
    if (pageTitle.includes('Associate Professor') || pageTitle.includes('ASSOC')) return 'ASSOC-1';
    if (pageTitle.includes('University Professor') || pageTitle.includes('UNIVERSITY')) return 'UNIVERSITY';
    
    // Fallback: try to extract from URL
    const url = window.location.pathname;
    if (url.includes('PROF-1')) return 'PROF-1';
    if (url.includes('INSTRUCTOR-1')) return 'INSTRUCTOR-1';
    
    // Default fallback
    return 'Unknown-Position';
}

/**
 * Collect all rating values from form select dropdowns
 * Competency IDs are sequential starting from 1
 */
function collectAllRatings() {
    const ratings = {};
    const selects = document.querySelectorAll('select');
    let competencyId = 1;
    let foundRating = false;
    
    selects.forEach(select => {
        // Skip empty selects (the "Select" option at top of tables)
        if (select.value && select.value !== '') {
            ratings[competencyId.toString()] = parseInt(select.value);
            competencyId++;
            foundRating = true;
        }
    });
    
    console.log('Collected ratings:', ratings);
    return ratings;
}

/**
 * Format position name for display
 */
function formatPositionName(positionValue) {
    const positionNames = {
        'instructor': 'Instructor',
        'instructor1': 'Instructor 1',
        'instructor2': 'Instructor 2',
        'instructor3': 'Instructor 3',
        'assistant-professor1': 'Assistant Professor 1',
        'assistant-professor2': 'Assistant Professor 2',
        'assistant-professor3': 'Assistant Professor 3',
        'assistant-professor4': 'Assistant Professor 4',
        'associate-professor1': 'Associate Professor 1',
        'associate-professor2': 'Associate Professor 2',
        'associate-professor3': 'Associate Professor 3',
        'associate-professor4': 'Associate Professor 4',
        'associate-professor5': 'Associate Professor 5',
        'professor1': 'Professor 1',
        'professor2': 'Professor 2',
        'professor3': 'Professor 3',
        'professor4': 'Professor 4',
        'professor5': 'Professor 5',
        'professor6': 'Professor 6',
        'university-professor': 'University Professor'
    };
    
    return positionNames[positionValue] || positionValue;
}

/**
 * Check if canvas (signature) is blank
 */
function isCanvasBlank(canvas) {
    if (!canvas) return true;
    
    const context = canvas.getContext('2d');
    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
    const pixelBuffer = new Uint32Array(imageData.data.buffer);
    
    // Check if any pixel is not white (has been drawn on)
    return !pixelBuffer.some(color => {
        const alpha = (color >>> 24) & 0xFF;
        const red = (color >>> 16) & 0xFF;
        const green = (color >>> 8) & 0xFF;
        const blue = color & 0xFF;
        
        // Consider pixel as drawn if it's not white and has sufficient opacity
        return !(red === 255 && green === 255 && blue === 255) && alpha > 10;
    });
}

/**
 * Show success message overlay
 */
function showSubmissionSuccess() {
    const successMessage = document.createElement('div');
    successMessage.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: #2ecc71;
        color: white;
        padding: 30px 40px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        z-index: 10000;
        text-align: center;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 400px;
        width: 90%;
    `;
    successMessage.innerHTML = `
        <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
        <h3 style="margin: 0 0 10px 0; font-size: 24px;">Success!</h3>
        <p style="margin: 0 0 20px 0; font-size: 16px; line-height: 1.5;">
            Your competency assessment has been submitted successfully and saved to the database.
        </p>
        <button onclick="this.parentElement.remove()" style="
            background: #34495e;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        ">Close</button>
    `;
    document.body.appendChild(successMessage);
}
```

---

## 3️⃣ WHAT EACH MODIFICATION DOES

### Addition 1: Data Collection
```javascript
const formData = {
    email: localStorage.getItem('userEmail'),
    first_name: localStorage.getItem('userFirstName'),
    position: localStorage.getItem('userPosition'),
    ratings: collectAllRatings()  // Collect all dropdown values
};
```
**Purpose:** Gathers all form data into a single JSON object

### Addition 2: API Call (fetch)
```javascript
fetch('save_assessment.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(formData)
})
```
**Purpose:** Sends data to backend save_assessment.php

### Addition 3: Response Handling
```javascript
.then(data => {
    if (data.success) {
        // Data saved to database ✓
        alert(`Session ID: ${data.session_id}`);
    } else {
        // Error from database ✗
        alert(`Error: ${data.error}`);
    }
})
```
**Purpose:** Handles response from backend (success or error)

### Addition 4: Helper Functions
```javascript
function collectAllRatings() { ... }
function getCurrentQuestionnaireName() { ... }
```
**Purpose:** Extract ratings and determine which questionnaire

---

## 4️⃣ TESTING THE MODIFICATION

### Before Making Changes:
1. Backup original QUESTIONNAIRE.js
2. Open browser Developer Tools (F12)
3. Go to Console tab

### After Making Changes:
1. Reload questionnaire page
2. Fill out form
3. Click "Proceed"
4. Watch Console tab for:
   - `Submitting form data: {...}` ← Data being sent
   - `Response status: 200` ← Server response
   - `Response data: {...}` ← Success message
5. Check phpMyAdmin → assessments table
6. Should see new record ✓

### If You See Errors:
```
Error 1: "fetch is not defined"
→ Browser too old, use modern browser (Chrome, Firefox, Edge)

Error 2: "save_assessment.php not found"
→ Check file path is correct relative to current page

Error 3: "User with email not found"
→ Email not registered in users table, re-register

Error 4: "Invalid rating value"
→ Rating outside 0-4 range (shouldn't happen with dropdowns)
```

---

## 5️⃣ VERIFICATION CHECKLIST

After modification, verify:

- [ ] QUESTIONNAIRE.js saved with new code
- [ ] No syntax errors (check Console tab)
- [ ] Form fills out and submits
- [ ] Console shows "Submitting form data"
- [ ] Console shows successful response
- [ ] phpMyAdmin shows new assessments record
- [ ] Assessment_sessions table has new record
- [ ] Success message appears to user
- [ ] Multiple submissions work

---

## 6️⃣ ROLLBACK PROCEDURE

If something goes wrong:

1. Delete your modified QUESTIONNAIRE.js
2. Restore from backup or original version
3. Try again carefully

Or restore from Git if you have version control:
```bash
git checkout QUESTIONNAIRE.js
```

---

## 7️⃣ OPTIONAL ENHANCEMENTS

### Enhancement 1: Clear Form After Success
```javascript
// After successful submission:
setTimeout(() => {
    document.getElementById('registerForm').reset();
}, 2000);
```

### Enhancement 2: Redirect to Dashboard
```javascript
// After successful submission:
setTimeout(() => {
    window.location.href = 'dashboard.php';
}, 2000);
```

### Enhancement 3: Save Signatures to Database
```javascript
// Before sending to API, convert canvas to base64:
const employeeSignature = document.getElementById('employeeSignature')
    .toDataURL('image/png');

formData.employee_signature = employeeSignature;
```

### Enhancement 4: Retry Logic on Network Error
```javascript
.catch(error => {
    if (confirm('Network error. Retry?')) {
        handleFormSubmission(e);  // Retry
    }
});
```

---

## 8️⃣ CONFIGURATION DETAILS

### save_assessment.php Configuration
```php
$db_config = array(
    'servername' => 'localhost',      // Your MySQL server
    'username' => 'root',              // MySQL username
    'password' => '',                  // MySQL password (usually empty for XAMPP)
    'dbname' => 'university_competency_assessment'  // Database name
);
```

**If Using Different Setup:**
- Remote server: Change 'localhost' to server IP/domain
- Different credentials: Update username/password
- Different database name: Update dbname

### CORS Headers (Already in save_assessment.php)
```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
```
**Purpose:** Allows frontend to call backend from different origin

---

## 9️⃣ MONITORING & DEBUGGING

### Enable Detailed Logging
```javascript
// Add to handleFormSubmission:
console.log('Form data:', formData);
console.log('Form data JSON:', JSON.stringify(formData));
console.log('Sending to:', 'save_assessment.php');
```

### Monitor Database Inserts
```php
// In save_assessment.php, add logging:
error_log("Assessment submission: " . json_encode($data));
```

### Check PHP Errors
```
XAMPP → Apache → Logs → error.log
Or check php.ini for error_reporting level
```

---

## 🔟 COMPLETION CRITERIA

Your modification is complete when:

✓ Form fills out correctly
✓ Submit button sends data to save_assessment.php
✓ No JavaScript errors in console
✓ Database receives and saves data
✓ User sees success message
✓ Multiple submissions work
✓ All ratings saved to assessments table
✓ Session created in assessment_sessions table
✓ Audit log entry created
✓ Dashboard shows new data

---

**Status: Ready for Implementation**
**Complexity: Low (copy-paste the new code)**
**Time Required: 15-30 minutes**
**Risk Level: Minimal (can revert easily)**
