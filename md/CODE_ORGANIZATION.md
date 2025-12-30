# Code Organization Guide

## 📂 File Organization Principles

### 1. Directory Structure
```
Root Level:
├── index.php              # Public homepage
├── bootstrap.php          # Application initialization
├── README.md              # Project overview
├── DEVELOPER_GUIDE.md     # Developer documentation
└── CODE_ORGANIZATION.md   # This file

User Portals:
├── admin/                 # Admin panel (all admin functionality)
├── student/               # Student portal (all student functionality)
└── company/               # Company portal (all company functionality)

Shared Resources:
├── api/                   # Public API endpoints
├── database/              # Database config and migrations
├── includes/              # Shared PHP classes
├── assets/                # Static assets (CSS, JS, images)
├── feedback/              # Public feedback forms
└── uploads/               # User-uploaded files
```

### 2. Naming Conventions

**PHP Files**:
- Use `snake_case.php` for all PHP files
- Examples: `admin-dashboard.php`, `feedback_service.php`
- Backend API files: `action_name.php` (e.g., `login.php`, `register.php`)

**JavaScript Files**:
- Use `kebab-case.js` for JavaScript files
- Examples: `realtime-notifications.js`, `google-config.js`

**CSS Files**:
- Use `kebab-case.css` for CSS files
- Examples: `home.css`, `dashboard-styles.css`

**Database Tables**:
- Use `snake_case` for table names
- Examples: `internship_registration_forms`, `supervisor_feedback_requests`

**Functions**:
- Use `camelCase` for JavaScript functions
- Use `snake_case` for PHP functions
- Examples: `loadDashboardData()` (JS), `get_auth_token()` (PHP)

**Variables**:
- Use `camelCase` for JavaScript variables
- Use `snake_case` for PHP variables
- Examples: `allStudents` (JS), `$student_id` (PHP)

### 3. Code Structure Patterns

#### PHP Backend Files Pattern
```php
<?php
/**
 * File Purpose Description
 * 
 * This file handles [specific functionality]
 * 
 * @package PackageName
 * @author Author Name
 */

// 1. Headers and includes
require_once __DIR__ . '/../../database/config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// 2. Authentication
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

// 3. Database connection
try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // 4. Request handling
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // GET logic
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // POST logic
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
```

#### JavaScript Frontend Pattern
```javascript
/**
 * Section: Feature Name
 * Purpose: Brief description of what this code does
 */

// ============================================================================
// GLOBAL VARIABLES
// ============================================================================
let allData = [];
let currentFilter = 'all';

// ============================================================================
// INITIALIZATION
// ============================================================================
document.addEventListener('DOMContentLoaded', function() {
    initializeFeature();
    loadData();
    setupEventListeners();
});

// ============================================================================
// DATA LOADING FUNCTIONS
// ============================================================================
async function loadData() {
    try {
        const token = localStorage.getItem('token');
        const response = await fetch(`backend/endpoint.php?token=${token}`);
        const result = await response.json();
        
        if (result.success) {
            allData = result.data;
            renderData(allData);
        } else {
            showError(result.message);
        }
    } catch (error) {
        console.error('Error loading data:', error);
        showError('Failed to load data');
    }
}

// ============================================================================
// RENDERING FUNCTIONS
// ============================================================================
function renderData(data) {
    const container = document.getElementById('container');
    container.innerHTML = data.map(item => createItemHTML(item)).join('');
}

// ============================================================================
// EVENT HANDLERS
// ============================================================================
function setupEventListeners() {
    document.getElementById('filter').addEventListener('change', applyFilters);
}
```

### 4. Comment Standards

#### PHP Comments
```php
/**
 * Function Description
 * 
 * Detailed explanation of what the function does.
 * 
 * @param string $param1 Description of parameter
 * @param int $param2 Description of parameter
 * @return array|false Returns data array on success, false on failure
 * @throws Exception If database connection fails
 * 
 * @example
 *   $result = functionName('value', 123);
 */
function functionName($param1, $param2) {
    // Implementation
}
```

#### JavaScript Comments
```javascript
/**
 * Function Description
 * 
 * @param {string} param1 - Description
 * @param {number} param2 - Description
 * @returns {Promise<Object>} Promise resolving to result object
 * 
 * @example
 *   const result = await functionName('value', 123);
 */
async function functionName(param1, param2) {
    // Implementation
}
```

#### Inline Comments
```php
// Single-line comment explaining WHY, not WHAT
$result = calculateTotal(); // Calculate total including tax

// Multi-line comment for complex logic
/*
 * This algorithm uses a two-pass approach:
 * 1. First pass: Collect all items
 * 2. Second pass: Process items in reverse order
 */
```

### 5. File Header Template

**PHP Files**:
```php
<?php
/**
 * File Name: filename.php
 * 
 * Purpose: Brief description of file purpose
 * 
 * Handles:
 * - Feature 1
 * - Feature 2
 * - Feature 3
 * 
 * @package PackageName
 * @subpackage SubpackageName
 * @author Author Name
 * @version 1.0.0
 * @since 2025-01-XX
 */
```

**JavaScript Files**:
```javascript
/**
 * File: filename.js
 * 
 * Purpose: Brief description of file purpose
 * 
 * Dependencies:
 * - external-library.js
 * - another-file.js
 * 
 * @author Author Name
 * @version 1.0.0
 */
```

### 6. Function Organization

**Order of Functions**:
1. Initialization functions
2. Data loading functions
3. Data processing functions
4. Rendering functions
5. Event handlers
6. Utility functions
7. Helper functions

**Example Structure**:
```javascript
// 1. INITIALIZATION
function initialize() { }

// 2. DATA LOADING
async function loadData() { }
async function loadMoreData() { }

// 3. DATA PROCESSING
function processData(data) { }
function filterData(data) { }

// 4. RENDERING
function renderTable(data) { }
function renderCard(item) { }

// 5. EVENT HANDLERS
function handleClick(event) { }
function handleSubmit(event) { }

// 6. UTILITIES
function formatDate(date) { }
function validateInput(input) { }

// 7. HELPERS
function showError(message) { }
function showSuccess(message) { }
```

### 7. Database Query Organization

```php
// 1. Build WHERE conditions array
$whereConditions = [];
$params = [];

// 2. Add conditions based on filters
if ($filter1) {
    $whereConditions[] = "column1 = ?";
    $params[] = $filter1;
}

if ($filter2) {
    $whereConditions[] = "column2 = ?";
    $params[] = $filter2;
}

// 3. Build final query
$whereClause = !empty($whereConditions) 
    ? "WHERE " . implode(" AND ", $whereConditions) 
    : "";

$query = "
    SELECT column1, column2, column3
    FROM table_name
    $whereClause
    ORDER BY created_at DESC
";

// 4. Execute query
$stmt = $conn->prepare($query);
$stmt->execute($params);
$results = $stmt->fetchAll();
```

### 8. Error Handling Pattern

**PHP**:
```php
try {
    // Main logic
    $result = performOperation();
    
    if (!$result) {
        throw new Exception("Operation failed");
    }
    
    send_json_response([
        'success' => true,
        'data' => $result
    ]);
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => 'Database error occurred'
    ], 500);
    
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    send_json_response([
        'success' => false,
        'message' => $e->getMessage()
    ], 400);
}
```

**JavaScript**:
```javascript
async function performOperation() {
    try {
        const response = await fetch('backend/endpoint.php');
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success) {
            handleSuccess(result.data);
        } else {
            throw new Error(result.message || 'Operation failed');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Operation failed: ' + error.message, 'error');
    }
}
```

### 9. Security Patterns

**Always Validate Input**:
```php
// Validate required fields
$required = ['name', 'email', 'password'];
$missing = validate_required_fields($required, $_POST);
if (!empty($missing)) {
    send_json_response(['success' => false, 'message' => 'Missing fields'], 400);
}

// Validate email format
if (!validate_email($_POST['email'])) {
    send_json_response(['success' => false, 'message' => 'Invalid email'], 400);
}

// Sanitize output
echo sanitize_input($userInput);
```

**Always Use Prepared Statements**:
```php
// ✅ CORRECT
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);

// ❌ WRONG - SQL Injection risk
$query = "SELECT * FROM users WHERE email = '$email'";
```

**Always Check Authentication**:
```php
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

// Verify user
$user = authenticateUser($token);
if (!$user) {
    send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
}
```

### 10. Testing Patterns

**Test Database Operations**:
```php
// Test connection
try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "Database connection successful\n";
} catch (Exception $e) {
    echo "Database connection failed: " . $e->getMessage() . "\n";
}
```

**Test API Endpoints**:
```bash
# Test GET endpoint
curl "http://localhost/backend/endpoint.php?token=test_token"

# Test POST endpoint
curl -X POST "http://localhost/backend/endpoint.php?token=test_token" \
  -H "Content-Type: application/json" \
  -d '{"key": "value"}'
```

## 📋 Checklist for New Code

- [ ] Follows naming conventions
- [ ] Has proper file header comments
- [ ] Functions have PHPDoc/JSDoc comments
- [ ] Uses prepared statements (PHP)
- [ ] Validates all user input
- [ ] Handles errors gracefully
- [ ] Returns proper JSON responses
- [ ] Includes authentication checks
- [ ] Follows code organization patterns
- [ ] No hardcoded credentials
- [ ] Uses utility functions from config.php
- [ ] Logs errors appropriately

---

**Remember**: Consistency is key! Follow these patterns throughout the codebase.

