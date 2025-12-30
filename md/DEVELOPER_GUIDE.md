# Developer Guide - Internship Management System

## 🎯 Purpose
This guide helps developers understand the codebase structure, coding patterns, and best practices for maintaining and extending the system.

## 📁 Directory Structure Explained

### `/admin/` - Admin Panel
**Purpose**: Complete administrative interface for managing the entire system.

**Key Files**:
- `admin-dashboard.php`: Single-page application (SPA) with all admin functionality
  - Contains ~14,000 lines of HTML, CSS, and JavaScript
  - Uses vanilla JavaScript (no frameworks)
  - Modular function-based architecture
  - Sections: Dashboard, Students, Companies, Internships, Feedback, Certificates

**Backend Endpoints** (`admin/backend/`):
- Each file handles a specific domain (students, companies, feedback, etc.)
- All use `get_auth_token()` for authentication
- Return JSON responses
- Use PDO prepared statements

### `/student/` - Student Portal
**Purpose**: Student-facing interface for internship registration and management.

**Key Files**:
- `student-dashboard.php`: Main student interface
- `backend/registration.php`: Handles internship registration (social & corporate)
- `backend/certificate_upload.php`: Certificate upload functionality

### `/company/` - Company Portal
**Purpose**: Company interface for posting internships and managing applications.

**Key Files**:
- `company-dashboard.php`: Main company interface
- `backend/internships.php`: Internship posting and management
- `backend/applications.php`: Application viewing and management

### `/api/` - Public API
**Purpose**: Public endpoints accessible without authentication (or with public tokens).

**Key Files**:
- `internships.php`: Public internship listings
- `realtime_notifications.php`: Server-Sent Events endpoint for notifications

### `/database/` - Database Layer
**Purpose**: Database configuration, migrations, and schema management.

**Key Files**:
- `config.php`: 
  - Database connection class
  - `get_auth_token()` function (centralized authentication)
  - Utility functions (`send_json_response()`, `sanitize_input()`, etc.)
- `create_*.php`: Table creation scripts
- `update_*.php`: Schema migration scripts

### `/includes/` - Shared Classes
**Purpose**: Reusable PHP classes used across the application.

**Key Files**:
- `GmailService.php`: Email sending service using PHPMailer

### `/feedback/` - Feedback Forms
**Purpose**: Supervisor feedback forms (public-facing, token-based access).

**Key Files**:
- `form.php`: General feedback form (handles social internships)
- `form_social.php`: Social internship specific form

## 🔑 Key Concepts

### 1. Authentication Flow

```php
// 1. User logs in via login.php
// 2. Backend validates credentials
// 3. Backend generates token: base64_encode("$userId|$email")
// 4. Token stored in localStorage
// 5. All API calls include token in headers or query string
// 6. Backend uses get_auth_token() to extract token
// 7. Token decoded and user verified
```

**Example**:
```javascript
// Frontend (JavaScript)
const token = localStorage.getItem('token');
fetch('backend/endpoint.php', {
    headers: {
        'Authorization': `Bearer ${token}`,
        'X-Auth-Token': token
    }
});
```

```php
// Backend (PHP)
$token = get_auth_token(); // Checks headers and query params
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}
```

### 2. Database Pattern

**Always use PDO prepared statements**:
```php
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();
```

**Use transactions for multi-step operations**:
```php
$conn->beginTransaction();
try {
    $stmt1->execute();
    $stmt2->execute();
    $conn->commit();
} catch (Exception $e) {
    $conn->rollBack();
    throw $e;
}
```

### 3. API Response Pattern

**Success Response**:
```php
send_json_response([
    'success' => true,
    'data' => $data,
    'message' => 'Optional message'
]);
```

**Error Response**:
```php
send_json_response([
    'success' => false,
    'message' => 'Error description'
], 400); // HTTP status code
```

### 4. Frontend Pattern

**Function-based organization**:
```javascript
// Global variables at top
let allData = [];
let currentFilter = 'all';

// Load data function
async function loadData() {
    const response = await fetch('backend/endpoint.php');
    const result = await response.json();
    if (result.success) {
        allData = result.data;
        renderTable(allData);
    }
}

// Render function
function renderTable(data) {
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = data.map(item => `
        <tr>
            <td>${item.name}</td>
        </tr>
    `).join('');
}

// Filter function
function applyFilters() {
    const filtered = allData.filter(item => {
        // Filter logic
    });
    renderTable(filtered);
}
```

## 🛠️ Common Tasks

### Adding a New Admin Feature

1. **Add UI Section** in `admin-dashboard.php`:
```html
<section id="newFeature" class="content-section">
    <div class="page-header">
        <h1>New Feature</h1>
    </div>
    <!-- UI elements -->
</section>
```

2. **Add Navigation Item**:
```html
<li class="nav-item" data-section="newFeature">
    <a href="#" onclick="showSection('newFeature')">New Feature</a>
</li>
```

3. **Create Backend Endpoint** (`admin/backend/new_feature.php`):
```php
<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

// Verify admin
$admin = authenticateAdmin($token);
if (!$admin) {
    send_json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

// Handle request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // GET logic
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // POST logic
}
```

4. **Add JavaScript Functions**:
```javascript
function showNewFeature() {
    hideAllSections();
    document.getElementById('newFeature').style.display = 'block';
    currentSection = 'newFeature';
    loadNewFeatureData();
}

async function loadNewFeatureData() {
    const token = localStorage.getItem('token');
    const response = await fetch(`backend/new_feature.php?token=${token}`);
    const result = await response.json();
    if (result.success) {
        renderNewFeature(result.data);
    }
}
```

### Adding a New Database Table

1. **Create Migration Script** (`database/create_new_table.php`):
```php
<?php
require_once __DIR__ . '/config.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $conn->exec("
        CREATE TABLE IF NOT EXISTS new_table (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    echo "Table created successfully\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

2. **Run the script**:
```bash
php database/create_new_table.php
```

### Adding a New Filter

**Frontend**:
```javascript
function applyFilters() {
    const newFilter = document.getElementById('newFilter')?.value || '';
    
    const filtered = allData.filter(item => {
        if (newFilter && item.field !== newFilter) {
            return false;
        }
        return true;
    });
    
    renderTable(filtered);
}
```

**Backend** (for downloads):
```php
$newFilter = $_GET['new_filter'] ?? '';
if ($newFilter) {
    $whereConditions[] = "table.field = ?";
    $params[] = $newFilter;
}
```

## 🔍 Debugging Tips

### 1. Check Browser Console
- Open Developer Tools (F12)
- Check Console tab for JavaScript errors
- Check Network tab for failed API requests

### 2. Check Server Logs
- PHP errors: `logs/php_errors.log`
- Application logs: `logs/feedback_emails_*.txt`
- Server error logs (check hosting control panel)

### 3. Enable Debug Mode
In `bootstrap.php`, set:
```php
define('ENVIRONMENT', 'development');
```

### 4. Database Debugging
```php
// Log queries
error_log("Query: " . $query);
error_log("Params: " . print_r($params, true));

// Check connection
if (!$conn) {
    error_log("Database connection failed");
}
```

### 5. Token Debugging
```php
// In backend file
error_log("Token received: " . ($token ? "YES" : "NO"));
error_log("Token value: " . substr($token ?? '', 0, 20) . "...");
```

## 📋 Code Review Checklist

- [ ] Uses prepared statements for database queries
- [ ] Validates user input
- [ ] Handles errors gracefully
- [ ] Returns proper JSON responses
- [ ] Includes authentication checks
- [ ] Follows naming conventions
- [ ] Has comments for complex logic
- [ ] Doesn't expose sensitive data
- [ ] Uses `get_auth_token()` for auth
- [ ] Uses `send_json_response()` for responses

## 🚨 Common Pitfalls

1. **Not using prepared statements**: SQL injection risk
2. **Missing authentication checks**: Security vulnerability
3. **Not handling errors**: Poor user experience
4. **Hardcoded paths**: Breaks on different servers
5. **Not checking token**: Unauthorized access
6. **Mixing business logic with presentation**: Hard to maintain
7. **Not using transactions**: Data inconsistency risk

## 📚 Further Reading

- PHP PDO Documentation: https://www.php.net/manual/en/book.pdo.php
- JavaScript Fetch API: https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API
- Server-Sent Events: https://developer.mozilla.org/en-US/docs/Web/API/Server-sent_events

---

**Remember**: When in doubt, check existing code for patterns and follow the same structure!

