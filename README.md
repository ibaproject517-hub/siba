# Sukkur IBA University - Internship Management System

## 📋 Project Overview

A comprehensive web-based internship management system for Sukkur IBA University that facilitates:
- **Student Registration & Management**: Students can register for social and corporate internships
- **Company Management**: Companies can post internships and manage applications
- **Admin Dashboard**: Complete administrative control over internships, students, companies, and feedback
- **Supervisor Feedback System**: Automated feedback collection from internship supervisors
- **Certificate Management**: Upload, review, and download internship certificates
- **Real-time Notifications**: Live notification system for all user types

## 🏗️ Architecture

### Technology Stack
- **Backend**: PHP 7.4+ (PDO, MySQL)
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla JS)
- **Database**: MySQL/MariaDB
- **Email**: PHPMailer with Gmail OAuth
- **Real-time**: Server-Sent Events (SSE) for notifications

### Project Structure

```
iba/
├── admin/                    # Admin panel files
│   ├── admin-dashboard.php   # Main admin dashboard (14K+ lines)
│   ├── backend/              # Admin API endpoints
│   │   ├── feedback_service.php          # Social internship feedback
│   │   ├── feedback_service_corporate.php # Corporate internship feedback
│   │   ├── certificate_admin.php         # Social certificate management
│   │   ├── certificate_admin_corporate.php # Corporate certificate management
│   │   ├── companies.php                 # Company management
│   │   ├── students.php                  # Student management
│   │   ├── internships.php              # Internship management
│   │   └── download_service.php          # Bulk download service
│   ├── login.php             # Admin login page
│   └── signup.php            # Admin registration
│
├── student/                  # Student portal files
│   ├── student-dashboard.php # Main student dashboard
│   ├── backend/              # Student API endpoints
│   │   ├── registration.php              # Internship registration
│   │   ├── certificate_upload.php        # Certificate upload
│   │   ├── notifications.php             # Student notifications
│   │   └── ...
│   ├── login.php             # Student login
│   └── signup.php            # Student registration
│
├── company/                  # Company portal files
│   ├── company-dashboard.php # Main company dashboard
│   ├── backend/              # Company API endpoints
│   │   ├── internships.php              # Post/manage internships
│   │   ├── applications.php             # View applications
│   │   └── ...
│   ├── login.php             # Company login
│   └── signup.php            # Company registration
│
├── api/                      # Public API endpoints
│   ├── internships.php       # Public internship listings
│   ├── realtime_notifications.php # SSE notification endpoint
│   └── notification_service.php  # Notification API
│
├── database/                 # Database configuration & migrations
│   ├── config.php            # Database connection (uses get_auth_token())
│   ├── create_*.php          # Table creation scripts
│   └── update_*.php          # Table migration scripts
│
├── feedback/                 # Supervisor feedback forms
│   ├── form.php              # Social internship feedback form
│   └── form_social.php       # Social internship specific form
│
├── includes/                 # Shared PHP classes
│   └── GmailService.php      # Email service wrapper
│
├── assets/                   # Static assets
│   ├── images/               # Image files
│   └── js/                    # JavaScript files
│       ├── realtime-notifications.js # Real-time notification client
│       └── google-config.js   # Google OAuth config
│
├── uploads/                  # User-uploaded files
│   ├── certificates/          # Internship certificates
│   └── resume_photos/        # Student resume photos
│
├── logs/                     # Application logs
│   └── feedback_emails_*.txt  # Email logs
│
├── bootstrap.php             # Application initialization
├── index.php                 # Public homepage
└── .htaccess                 # Apache configuration
```

## 🔐 Authentication System

### Token-Based Authentication
All API endpoints use a centralized token authentication system via `get_auth_token()` in `database/config.php`.

**Token Format**: Base64 encoded `admin_id|email` or `student_id|email` or `company_id|email`

**Token Sources** (checked in order):
1. Query parameter: `?token=...`
2. Authorization header: `Authorization: Bearer <token>`
3. X-Auth-Token header: `X-Auth-Token: <token>`

### User Types
- **Admin**: Full system access, manages all entities
- **Student**: Can register for internships, upload certificates, view feedback
- **Company**: Can post internships, view applications, manage their postings

## 📊 Database Schema

### Core Tables
- `students` - Student information
- `companies` - Company information (requires admin approval)
- `admin` - Admin users
- `internships` - Posted internships
- `internship_registration_forms` - Social internship registrations
- `internship_registration_forms_corporate` - Corporate internship registrations
- `student_certificates` - Social internship certificates
- `student_certificates_corporate` - Corporate internship certificates

### Feedback System Tables
- `supervisor_feedback_requests` - Social feedback requests
- `supervisor_feedback_responses` - Social feedback responses
- `supervisor_feedback_requests_corporate` - Corporate feedback requests
- `supervisor_feedback_responses_corporate` - Corporate feedback responses
- `feedback_email_logs` - Email tracking
- `admin_feedback_actions` - Admin action logs

### Notification System
- `notifications` - All notifications (student_id, company_id, or user_type='admin')

## 🚀 Getting Started

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx web server
- Composer (for PHPMailer dependencies)

### Installation

1. **Clone/Download the repository**
   ```bash
   git clone <repository-url>
   cd iba
   ```

2. **Configure Database**
   - Copy `database/config.local.php.example` to `database/config.local.php`
   - Update database credentials in `database/config.php` or use environment variables
   ```php
   $db_host = getenv('DB_HOST') ?: 'localhost';
   $db_name = getenv('DB_NAME') ?: 'your_database';
   $db_user = getenv('DB_USER') ?: 'your_user';
   $db_pass = getenv('DB_PASS') ?: 'your_password';
   ```

3. **Create Required Directories**
   ```bash
   mkdir -p uploads/certificates uploads/resume_photos logs
   chmod 775 uploads uploads/certificates uploads/resume_photos logs
   ```

4. **Import Database Schema**
   - Run all `database/create_*.php` scripts in order
   - Or import a complete SQL dump

5. **Configure Email (Optional)**
   - Set up Gmail OAuth credentials
   - Update `includes/GmailService.php` with your credentials
   - See `EMAIL_SETUP_GUIDE.md` for details

6. **Set Permissions**
   ```bash
   chmod 644 *.php
   chmod 755 admin/ student/ company/ api/
   chmod 775 uploads/ logs/
   ```

## 📝 Key Features

### Admin Dashboard
- **Dashboard Overview**: Statistics, pending approvals, recent activity
- **Student Management**: View, search, manage student profiles
- **Company Management**: Approve/reject company registrations
- **Internship Management**: Approve/reject posted internships
- **Feedback Management**: 
  - Send supervisor feedback requests
  - View responded feedback
  - Download feedback as CSV
- **Certificate Management**:
  - Review uploaded certificates
  - Approve/reject certificates
  - Download certificates (filtered or bulk)
- **Completed Internships**: View internships with certificates and feedback

### Student Dashboard
- **Profile Management**: Update personal information, upload resume photo
- **Internship Registration**: Register for social or corporate internships
- **Certificate Upload**: Upload internship completion certificates
- **View Feedback**: View supervisor feedback responses
- **Notifications**: Real-time notifications for approvals, feedback, etc.

### Company Dashboard
- **Post Internships**: Create and manage internship postings
- **View Applications**: See student applications for their internships
- **Manage Postings**: Edit, delete, or update internship details

## 🔧 Development Guidelines

### Code Style
- Use PSR-12 coding standards where applicable
- Indent with 4 spaces (not tabs)
- Use meaningful variable and function names
- Add PHPDoc comments for functions

### File Naming
- PHP files: `snake_case.php`
- JavaScript files: `kebab-case.js`
- CSS files: `kebab-case.css`

### Database Queries
- Always use prepared statements (PDO)
- Never concatenate user input into SQL queries
- Use transactions for multi-step operations

### Error Handling
- Use try-catch blocks for database operations
- Log errors to `logs/` directory
- Return JSON responses for API endpoints
- Use `send_json_response()` helper function

### Security Best Practices
- Always validate and sanitize user input
- Use `get_auth_token()` for authentication
- Check user permissions before sensitive operations
- Use HTTPS in production
- Never expose database credentials in code

## 📚 API Documentation

### Authentication
All API endpoints require authentication via token:
```
GET /api/endpoint.php?token=<token>
Authorization: Bearer <token>
X-Auth-Token: <token>
```

### Common Response Format
```json
{
  "success": true|false,
  "message": "Optional message",
  "data": { ... }
}
```

### Key Endpoints

#### Admin Endpoints (`admin/backend/`)
- `feedback_service.php?action=list` - List feedback requests
- `certificate_admin.php?action=list` - List certificates
- `companies.php` - Manage companies
- `download_service.php?action=download_feedback` - Download feedback CSV

#### Student Endpoints (`student/backend/`)
- `registration.php` - Register for internship
- `certificate_upload.php` - Upload certificate
- `notifications.php` - Get notifications

#### Public Endpoints (`api/`)
- `internships.php` - List public internships
- `realtime_notifications.php` - SSE notification stream

## 🐛 Troubleshooting

### Common Issues

1. **"Token required" Error**
   - Check if token is being sent in request
   - Verify `get_auth_token()` function is working
   - Check browser console for network errors

2. **Database Connection Failed**
   - Verify credentials in `database/config.php`
   - Check database server is running
   - Ensure database user has proper permissions

3. **File Upload Fails**
   - Check `uploads/` directory permissions (775 or 777)
   - Verify PHP upload limits in `php.ini`
   - Check `.htaccess` for upload size restrictions

4. **Feedback Not Showing**
   - Check `response_id` is properly set in database
   - Verify feedback request status is 'completed'
   - Check browser console for JavaScript errors

## 📖 Additional Documentation

- `DEPLOYMENT_GUIDE.md` - Detailed deployment instructions
- `EMAIL_SETUP_GUIDE.md` - Email configuration guide
- `QUICK_DEPLOYMENT_CHECKLIST.md` - Quick deployment checklist
- `FIXES_APPLIED.md` - List of fixes and improvements

## 🤝 Contributing

1. Follow the code style guidelines
2. Add comments for complex logic
3. Test your changes thoroughly
4. Update documentation if needed
5. Use meaningful commit messages

## 📄 License

[Your License Here]

## 👥 Authors

Sukkur IBA University - Career Development Center

## 📞 Support

For issues or questions:
1. Check existing documentation
2. Review error logs in `logs/` directory
3. Check browser console for JavaScript errors
4. Verify database connection and permissions

---

**Last Updated**: 2025-01-XX
**Version**: 1.0.0

