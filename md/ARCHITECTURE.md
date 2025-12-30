# System Architecture Documentation

## 🏛️ High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    CLIENT LAYER (Browser)                    │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Admin      │  │   Student    │  │   Company    │     │
│  │  Dashboard   │  │  Dashboard   │  │  Dashboard  │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│         │                 │                 │               │
│         └─────────────────┼─────────────────┘               │
│                           │                                 │
│                    ┌──────▼──────┐                          │
│                    │   API Layer │                          │
│                    └──────┬──────┘                          │
└───────────────────────────┼─────────────────────────────────┘
                            │
┌───────────────────────────┼─────────────────────────────────┐
│                    APPLICATION LAYER                         │
│  ┌─────────────────────────────────────────────────────┐   │
│  │         Backend API Endpoints (PHP)                 │   │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────┐ │   │
│  │  │   Admin      │  │   Student    │  │ Company  │ │   │
│  │  │  Backend     │  │  Backend     │  │ Backend  │ │   │
│  │  └──────────────┘  └──────────────┘  └──────────┘ │   │
│  │                                                     │   │
│  │  ┌──────────────────────────────────────────────┐  │   │
│  │  │      Shared Services & Utilities             │  │   │
│  │  │  - Authentication (get_auth_token)           │  │   │
│  │  │  - Email Service (GmailService)             │  │   │
│  │  │  - Database Connection (Database class)     │  │   │
│  │  └──────────────────────────────────────────────┘  │   │
│  └─────────────────────────────────────────────────────┘   │
│                           │                                 │
│                    ┌──────▼──────┐                          │
│                    │  Database  │                          │
│                    │   Layer    │                          │
│                    └──────┬──────┘                          │
└───────────────────────────┼─────────────────────────────────┘
                            │
┌───────────────────────────┼─────────────────────────────────┐
│                    DATA LAYER                                │
│                    ┌─────────┐                              │
│                    │  MySQL   │                              │
│                    │ Database │                              │
│                    └─────────┘                              │
└──────────────────────────────────────────────────────────────┘
```

## 🔄 Request Flow

### 1. User Authentication Flow
```
User Login
    │
    ├─► Frontend: login.php (form submission)
    │
    ├─► Backend: backend/login.php
    │   ├─► Validate credentials
    │   ├─► Generate token: base64_encode("$id|$email")
    │   └─► Return token + user data
    │
    ├─► Frontend: Store token in localStorage
    │
    └─► Redirect to dashboard
```

### 2. API Request Flow
```
Frontend JavaScript
    │
    ├─► Fetch API call with token
    │   fetch('backend/endpoint.php?token=...', {
    │       headers: { 'Authorization': 'Bearer ...' }
    │   })
    │
    ├─► Backend: endpoint.php
    │   ├─► Extract token: get_auth_token()
    │   ├─► Verify token: decode and validate user
    │   ├─► Process request: database operations
    │   └─► Return JSON: send_json_response()
    │
    └─► Frontend: Handle response and update UI
```

### 3. Feedback Request Flow
```
Admin sends feedback request
    │
    ├─► Admin Dashboard: Click "Send Feedback"
    │
    ├─► Backend: feedback_service.php
    │   ├─► Create feedback request record
    │   ├─► Generate unique token
    │   ├─► Send email via GmailService
    │   └─► Update request status to 'sent'
    │
    ├─► Supervisor receives email
    │
    ├─► Supervisor clicks link: feedback/form.php?token=...
    │
    ├─► Feedback form validates token
    │
    ├─► Supervisor submits feedback
    │
    ├─► Backend: Save response to database
    │
    └─► Admin sees response in "Responded" tab
```

## 📊 Data Flow Patterns

### Pattern 1: List/View Operations
```
Frontend Request
    │
    ├─► GET backend/endpoint.php?action=list&token=...
    │
    ├─► Backend:
    │   ├─► Authenticate
    │   ├─► Query database
    │   ├─► Format data
    │   └─► Return JSON
    │
    └─► Frontend:
        ├─► Receive data
        ├─► Store in global variable
        ├─► Render table/list
        └─► Apply filters (client-side)
```

### Pattern 2: Create/Update Operations
```
Frontend Form Submission
    │
    ├─► POST backend/endpoint.php?token=...
    │   Body: JSON data
    │
    ├─► Backend:
    │   ├─► Authenticate
    │   ├─► Validate input
    │   ├─► Begin transaction
    │   ├─► Insert/Update database
    │   ├─► Commit transaction
    │   └─► Return success/error
    │
    └─► Frontend:
        ├─► Show success notification
        └─► Reload data
```

### Pattern 3: File Upload Operations
```
Frontend File Selection
    │
    ├─► FormData with file + metadata
    │
    ├─► POST backend/upload.php?token=...
    │
    ├─► Backend:
    │   ├─► Authenticate
    │   ├─► Validate file type/size
    │   ├─► Generate unique filename
    │   ├─► Move to uploads/ directory
    │   ├─► Save record to database
    │   └─► Return file info
    │
    └─► Frontend:
        └─► Show success + file preview
```

## 🔐 Security Architecture

### Authentication Layers
1. **Token Generation**: Secure random token on login
2. **Token Storage**: localStorage (client-side)
3. **Token Transmission**: Headers + query params (redundant)
4. **Token Validation**: Backend verifies on every request
5. **Session Management**: Token-based (stateless)

### Authorization Levels
```
Admin:
    ├─► Full system access
    ├─► Can approve/reject companies
    ├─► Can approve/reject internships
    ├─► Can send feedback requests
    ├─► Can review certificates
    └─► Can download reports

Company:
    ├─► Can post internships
    ├─► Can view applications
    ├─► Can manage own profile
    └─► Requires admin approval to activate

Student:
    ├─► Can register for internships
    ├─► Can upload certificates
    ├─► Can view own feedback
    └─► Can manage own profile
```

### Data Protection
- **Input Validation**: All user input validated
- **SQL Injection Prevention**: PDO prepared statements
- **XSS Prevention**: Output sanitization
- **CSRF Protection**: Token-based requests
- **File Upload Security**: Type/size validation

## 📡 Real-time Notification System

### Architecture
```
Client Browser
    │
    ├─► EventSource('/api/realtime_notifications.php')
    │
    ├─► Server-Sent Events (SSE) Connection
    │
    ├─► Backend: realtime_notifications.php
    │   ├─► Maintains persistent connection
    │   ├─► Polls database for new notifications
    │   └─► Sends events to client
    │
    └─► Client: realtime-notifications.js
        ├─► Receives events
        ├─► Updates badge count
        ├─► Shows notification banner
        └─► Updates notification list
```

### Notification Types
- **Student**: Registration approval, certificate approval, feedback received
- **Company**: Internship approval, new applications
- **Admin**: New registrations, pending approvals

## 🗄️ Database Architecture

### Core Entities
```
Students
    ├─► Has many: Internship Registrations
    ├─► Has many: Certificates
    ├─► Has many: Applications
    └─► Has many: Notifications

Companies
    ├─► Has many: Internships
    ├─► Has many: Applications (via internships)
    └─► Requires: Admin Approval

Internships
    ├─► Belongs to: Company
    ├─► Has many: Applications
    └─► Requires: Admin Approval

Internship Registrations
    ├─► Belongs to: Student
    ├─► Has one: Certificate
    ├─► Has one: Feedback Request
    └─► Has one: Feedback Response

Feedback Requests
    ├─► Belongs to: Registration
    ├─► Has one: Feedback Response
    └─► Has many: Email Logs
```

### Key Relationships
- **One-to-One**: Registration → Certificate, Request → Response
- **One-to-Many**: Student → Registrations, Company → Internships
- **Many-to-Many**: Students ↔ Internships (via Applications)

## 🔄 State Management

### Frontend State
- **Global Variables**: Store loaded data (allStudents, allCompanies, etc.)
- **localStorage**: Token, userData, preferences
- **DOM State**: Current section, active filters, modal states

### Backend State
- **Database**: Single source of truth
- **Session**: Stateless (token-based)
- **Cache**: None (always fresh data)

## 📦 Module Dependencies

### Core Dependencies
```
bootstrap.php
    └─► Required by: All PHP files

database/config.php
    ├─► Database class
    ├─► get_auth_token()
    ├─► Utility functions
    └─► Required by: All backend files

includes/GmailService.php
    └─► Required by: Feedback services, notification services
```

### Frontend Dependencies
```
assets/js/realtime-notifications.js
    └─► Used by: All dashboard files

Bootstrap CSS/JS (CDN)
    └─► Used by: All frontend pages

Font Awesome (CDN)
    └─► Used by: All frontend pages
```

## 🚀 Performance Considerations

### Optimization Strategies
1. **Database Indexing**: All foreign keys and frequently queried columns indexed
2. **Query Optimization**: Use JOINs instead of multiple queries
3. **Client-side Filtering**: Filter data in JavaScript after initial load
4. **Lazy Loading**: Load data only when section is viewed
5. **Pagination**: Limit results for large datasets

### Caching Strategy
- **No Server-side Caching**: Always fresh data
- **Client-side Caching**: Store loaded data in JavaScript variables
- **localStorage**: Cache user preferences and token

## 🔧 Extension Points

### Adding New Features
1. **New Entity**: Create table → Create backend endpoint → Add frontend UI
2. **New Filter**: Add filter UI → Update filter function → Update download service
3. **New Notification**: Add notification creation → Update notification service
4. **New Report**: Create download endpoint → Add download button → Format data

### Integration Points
- **Email Service**: Extend GmailService for new email types
- **Authentication**: Extend get_auth_token() for new auth methods
- **Database**: Add new tables via migration scripts
- **API**: Add new endpoints following existing patterns

---

**Last Updated**: 2025-01-XX
**Version**: 1.0.0

