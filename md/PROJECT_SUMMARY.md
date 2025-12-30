# Project Summary - Internship Management System

## 📌 Quick Reference

### What This System Does
A comprehensive web-based internship management platform for Sukkur IBA University that manages:
- Student internship registrations (social & corporate)
- Company internship postings
- Supervisor feedback collection
- Certificate management
- Real-time notifications

### Key Technologies
- **Backend**: PHP 7.4+ with PDO
- **Database**: MySQL/MariaDB
- **Frontend**: Vanilla JavaScript (no frameworks)
- **Email**: PHPMailer with Gmail SMTP
- **Real-time**: Server-Sent Events (SSE)

### Entry Points
- **Public**: `index.php` - Homepage with internship listings
- **Admin**: `admin/admin-dashboard.php` - Admin panel
- **Student**: `student/student-dashboard.php` - Student portal
- **Company**: `company/company-dashboard.php` - Company portal

## 🗂️ File Organization Summary

### Core Configuration Files
| File | Purpose |
|------|---------|
| `database/config.php` | Database connection, authentication, utilities |
| `bootstrap.php` | Application initialization, error handling |
| `.htaccess` | Apache server configuration |

### Main Dashboard Files
| File | Lines | Purpose |
|------|-------|---------|
| `admin/admin-dashboard.php` | ~14,000 | Complete admin interface (SPA) |
| `student/student-dashboard.php` | ~7,000 | Student portal interface |
| `company/company-dashboard.php` | ~? | Company portal interface |

### Backend API Structure
```
admin/backend/
├── feedback_service.php          # Social internship feedback
├── feedback_service_corporate.php # Corporate internship feedback
├── certificate_admin.php         # Social certificate management
├── certificate_admin_corporate.php # Corporate certificate management
├── companies.php                 # Company CRUD operations
├── students.php                  # Student management
├── internships.php              # Internship management
├── download_service.php         # Bulk downloads (CSV/ZIP)
└── notifications.php            # Admin notifications

student/backend/
├── registration.php            # Internship registration
├── certificate_upload.php       # Certificate upload
└── notifications.php            # Student notifications

company/backend/
├── internships.php              # Post/manage internships
└── applications.php             # View applications
```

### Shared Services
| File | Purpose |
|------|---------|
| `includes/GmailService.php` | Email sending service |
| `api/realtime_notifications.php` | Real-time notification endpoint |
| `api/internships.php` | Public internship API |

## 🔑 Key Functions & Classes

### Database Layer (`database/config.php`)
- `Database::getConnection()` - Get PDO connection
- `get_auth_token()` - Extract auth token from request
- `send_json_response()` - Standardized JSON response
- `sanitize_input()` - XSS prevention
- `validate_email()` - Email validation
- `validate_required_fields()` - Input validation

### Email Service (`includes/GmailService.php`)
- `GmailService::sendFeedbackEmail()` - Send supervisor feedback emails
- Uses PHPMailer with Gmail SMTP
- Falls back to PHP mail() if PHPMailer unavailable
- Logs failed emails for manual sending

### Authentication Pattern
```php
// 1. Extract token
$token = get_auth_token();

// 2. Verify token
$tokenData = base64_decode($token);
$parts = explode('|', $tokenData);
$userId = $parts[0];
$email = $parts[1];

// 3. Verify user exists
$stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND email = ?");
$stmt->execute([$userId, $email]);
$user = $stmt->fetch();
```

## 📊 Database Tables Overview

### User Tables
- `students` - Student information
- `companies` - Company information (requires approval)
- `admin` - Admin users

### Internship Tables
- `internships` - Posted internships
- `internship_registration_forms` - Social internship registrations
- `internship_registration_forms_corporate` - Corporate registrations

### Certificate Tables
- `student_certificates` - Social internship certificates
- `student_certificates_corporate` - Corporate certificates

### Feedback Tables
- `supervisor_feedback_requests` - Feedback requests (social)
- `supervisor_feedback_responses` - Feedback responses (social)
- `supervisor_feedback_requests_corporate` - Feedback requests (corporate)
- `supervisor_feedback_responses_corporate` - Feedback responses (corporate)
- `feedback_email_logs` - Email tracking

### System Tables
- `notifications` - All notifications
- `admin_feedback_actions` - Admin action logs

## 🔄 Common Workflows

### 1. Student Registers for Internship
```
Student fills form → student/backend/registration.php
    → Validates input
    → Creates record in internship_registration_forms
    → Status: 'pending'
    → Admin approves → Status: 'approved'
    → Student can upload certificate
```

### 2. Admin Sends Feedback Request
```
Admin clicks "Send Feedback" → admin/backend/feedback_service.php
    → Creates feedback request record
    → Generates unique token
    → Sends email via GmailService
    → Supervisor receives email with link
    → Supervisor fills form → feedback/form.php
    → Response saved → Admin sees in "Responded" tab
```

### 3. Certificate Upload & Approval
```
Student uploads certificate → student/backend/certificate_upload.php
    → File saved to uploads/certificates/
    → Record created in student_certificates
    → Status: 'pending'
    → Admin reviews → Approves/Rejects
    → Status: 'approved' or 'rejected'
```

## 🎨 Frontend Patterns

### Data Loading Pattern
```javascript
// 1. Load data
async function loadData() {
    const token = localStorage.getItem('token');
    const response = await fetch(`backend/endpoint.php?token=${token}`);
    const result = await response.json();
    
    if (result.success) {
        allData = result.data;
        renderTable(allData);
    }
}

// 2. Store in global variable
let allData = [];

// 3. Filter client-side
function applyFilters() {
    const filtered = allData.filter(item => {
        // Filter logic
    });
    renderTable(filtered);
}
```

### Modal Pattern
```javascript
function showModal(data) {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <!-- Modal content -->
        </div>
    `;
    document.body.appendChild(modal);
}
```

## 🔒 Security Checklist

- ✅ All database queries use prepared statements
- ✅ User input validated and sanitized
- ✅ Authentication required for all endpoints
- ✅ Tokens verified on every request
- ✅ File uploads validated (type, size)
- ✅ Error messages don't expose sensitive info
- ✅ Passwords hashed with password_hash()
- ✅ SQL injection prevented (PDO)
- ✅ XSS prevented (sanitize_input)

## 📝 Code Quality Standards

### PHP
- Use PSR-12 style guide
- 4 spaces indentation
- PHPDoc comments for functions
- Meaningful variable names
- Error handling with try-catch

### JavaScript
- camelCase for functions/variables
- Meaningful function names
- Comments for complex logic
- Consistent error handling

### Database
- snake_case for tables/columns
- Indexed foreign keys
- Proper data types
- NOT NULL where appropriate

## 🚀 Quick Start for Developers

1. **Read Documentation**:
   - `README.md` - Project overview
   - `DEVELOPER_GUIDE.md` - Development patterns
   - `CODE_ORGANIZATION.md` - Code structure
   - `ARCHITECTURE.md` - System architecture

2. **Set Up Environment**:
   - Copy `database/config.local.php.example` to `database/config.local.php`
   - Update database credentials
   - Create `uploads/` and `logs/` directories

3. **Understand Authentication**:
   - Read `get_auth_token()` in `database/config.php`
   - Check how tokens are generated in login files
   - See how tokens are used in backend files

4. **Follow Patterns**:
   - Use existing backend files as templates
   - Follow naming conventions
   - Add proper comments
   - Use utility functions from config.php

## 📚 Documentation Files

| File | Purpose |
|------|---------|
| `README.md` | Main project documentation |
| `DEVELOPER_GUIDE.md` | Developer patterns and practices |
| `CODE_ORGANIZATION.md` | Code structure and standards |
| `ARCHITECTURE.md` | System architecture overview |
| `PROJECT_SUMMARY.md` | This file - quick reference |
| `DEPLOYMENT_GUIDE.md` | Deployment instructions |
| `EMAIL_SETUP_GUIDE.md` | Email configuration |

## 🐛 Common Issues & Solutions

### Issue: "Token required" Error
**Solution**: Check if token is being sent in request headers or query string

### Issue: Database Connection Failed
**Solution**: Verify credentials in `database/config.php`

### Issue: File Upload Fails
**Solution**: Check `uploads/` directory permissions (775 or 777)

### Issue: Email Not Sending
**Solution**: Check Gmail App Password, verify SMTP settings in `GmailService.php`

### Issue: Feedback Not Showing
**Solution**: Check `response_id` in database, verify request status is 'completed'

## 📞 Getting Help

1. Check documentation files
2. Review error logs in `logs/` directory
3. Check browser console for JavaScript errors
4. Verify database connection and permissions
5. Review existing code for patterns

---

**Remember**: When adding new features, follow existing patterns and add proper comments!

