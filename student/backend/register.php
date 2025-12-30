<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
}

// Validate required fields
$required_fields = ['name', 'email', 'password', 'cms_id', 'department', 'degree_program', 'major', 'semester', 'contact_number', 'gender'];
$missing_fields = validate_required_fields($required_fields, $input);

if (!empty($missing_fields)) {
    send_json_response([
        'success' => false, 
        'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
    ], 400);
}

// Get raw values for validation first (before sanitization which may modify special chars)
$name_raw = isset($input['name']) ? trim($input['name']) : '';
$email_raw = isset($input['email']) ? trim($input['email']) : '';
$password = $input['password'] ?? '';
$cms_id_raw = isset($input['cms_id']) ? trim($input['cms_id']) : '';
$department_raw = isset($input['department']) ? trim($input['department']) : '';
$degree_program_raw = isset($input['degree_program']) ? trim($input['degree_program']) : '';
$major_raw = isset($input['major']) ? trim($input['major']) : '';
$semester_raw = isset($input['semester']) ? trim($input['semester']) : '';
$contact_number_raw = isset($input['contact_number']) ? trim($input['contact_number']) : '';
$gender_raw = isset($input['gender']) ? trim($input['gender']) : '';

// Validate email
if (!validate_email($email_raw)) {
    send_json_response(['success' => false, 'message' => 'Invalid email format'], 400);
}

// Sanitize inputs (use htmlspecialchars but keep raw for department/program/major to preserve & and special chars)
$name = htmlspecialchars($name_raw, ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($email_raw, ENT_QUOTES, 'UTF-8');
$cms_id = htmlspecialchars($cms_id_raw, ENT_QUOTES, 'UTF-8');
// For department, degree_program, and major: use raw values (already trimmed) since they come from dropdowns
// and need to match validation arrays exactly (especially for "Media & Communication")
$department = $department_raw;
$degree_program = $degree_program_raw;
$major = $major_raw;
$semester = htmlspecialchars($semester_raw, ENT_QUOTES, 'UTF-8');
$contact_number = htmlspecialchars($contact_number_raw, ENT_QUOTES, 'UTF-8');
$gender = htmlspecialchars($gender_raw, ENT_QUOTES, 'UTF-8');

// Validate password strength
if (strlen($password) < 6) {
    send_json_response(['success' => false, 'message' => 'Password must be at least 6 characters long'], 400);
}

// Check for uppercase letter
if (!preg_match('/[A-Z]/', $password)) {
    send_json_response(['success' => false, 'message' => 'Password must contain at least one uppercase letter'], 400);
}

// Check for number
if (!preg_match('/[0-9]/', $password)) {
    send_json_response(['success' => false, 'message' => 'Password must contain at least one number'], 400);
}

// Check for special character
if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
    send_json_response(['success' => false, 'message' => 'Password must contain at least one special character'], 400);
}

// Validate gender
$valid_genders = ['male', 'female', 'other'];
if (!in_array($gender_raw, $valid_genders)) {
    send_json_response(['success' => false, 'message' => 'Invalid gender selection'], 400);
}

// Validate CMS ID format (should be XXX-XX-XXXX)
if (!preg_match('/^\d{3}-\d{2}-\d{4}$/', $cms_id_raw)) {
    send_json_response(['success' => false, 'message' => 'CMS ID must be in format XXX-XX-XXXX (e.g., 023-21-0306)'], 400);
}

// Validate department (use raw value which is already trimmed to avoid htmlspecialchars issues with &)
$valid_departments = [
    'Business Administration',
    'Computer Science',
    'Mathematics',
    'Media & Communication',
    'Physical Education',
    'Electrical Engineering',
    'Computer System Engineering',
    'Education'
];
if (!in_array($department_raw, $valid_departments)) {
    send_json_response(['success' => false, 'message' => 'Invalid department selection. Received: "' . $department_raw . '"'], 400);
}

// Define valid degree programs and majors for each department
$programs_data = [
    'Business Administration' => [
        'BBA' => ['Marketing', 'HRM', 'Finance'],
        'BBA (Agribusiness)' => ['Agribusiness'],
        'BSA' => ['Accounting & Finance - AF'],
        'BS-Economics' => ['Economics'],
        'MBA 2 years' => ['Marketing', 'HRM', 'Finance']
    ],
    'Computer Science' => [
        'BS-Computer Science' => ['Computer Science - CS', 'Software Engineering - SE', 'Computer Science Specialization in Artificial Intelligence', 'BS Artificial Intelligence']
    ],
    'Mathematics' => [
        'BS Mathematics' => ['Mathematics']
    ],
    'Media & Communication' => [
        'BS-Media & Communication' => ['Media & Communication']
    ],
    'Physical Education' => [
        'BS-Physical Education' => ['Physical Education'],
        'Associate Degree (AD)' => ['Physical Education']
    ],
    'Electrical Engineering' => [
        'BE' => ['Electronics', 'Power', 'Energy Systems Engineering (Renewable)']
    ],
    'Computer System Engineering' => [
        'BE-Computer System Engineering' => ['Computer System Engineering']
    ],
    'Education' => [
        'B.Ed 2.5 years Extension' => ['Education'],
        'B.Ed (Hons)' => ['Education']
    ]
];

// Validate degree program and major combination (use raw values which are already trimmed)
if (!isset($programs_data[$department_raw])) {
    send_json_response(['success' => false, 'message' => 'Invalid department: "' . $department_raw . '"'], 400);
}

if (!isset($programs_data[$department_raw][$degree_program_raw])) {
    send_json_response(['success' => false, 'message' => 'Invalid degree program "' . $degree_program_raw . '" for department "' . $department_raw . '"'], 400);
}

if (!in_array($major_raw, $programs_data[$department_raw][$degree_program_raw])) {
    send_json_response(['success' => false, 'message' => 'Invalid major "' . $major_raw . '" for degree program "' . $degree_program_raw . '"'], 400);
}

// Validate semester (1-8 or pass_out)
$valid_semesters = ['1', '2', '3', '4', '5', '6', '7', '8', 'pass_out'];
if (!in_array($semester_raw, $valid_semesters)) {
    send_json_response(['success' => false, 'message' => 'Semester must be between 1 and 8 or pass_out'], 400);
}

// Validate contact number format
if (!preg_match('/^[\+]?[0-9\s\-\(\)]{10,15}$/', $contact_number_raw)) {
    send_json_response(['success' => false, 'message' => 'Invalid contact number format'], 400);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if email already exists
    $check_query = "SELECT id FROM students WHERE email = :email";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':email', $email);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        send_json_response(['success' => false, 'message' => 'Email already registered'], 409);
    }
    
    // Check if CMS ID already exists
    $check_cms_query = "SELECT id FROM students WHERE cms_id = :cms_id";
    $check_cms_stmt = $db->prepare($check_cms_query);
    $check_cms_stmt->bindParam(':cms_id', $cms_id);
    $check_cms_stmt->execute();
    
    if ($check_cms_stmt->rowCount() > 0) {
        send_json_response(['success' => false, 'message' => 'CMS ID already registered'], 409);
    }
    
    // Hash password
    $hashed_password = hash_password($password);
    
    // Ensure all required columns exist with proper sizes
    // Check and update column sizes to accommodate all department/degree program/major values
    // Helper to safely modify column size
    $ensureColumnSize = function($db, $columnName, $requiredSize) {
        try {
            $check = $db->query("SHOW COLUMNS FROM students LIKE '$columnName'");
            if ($check->rowCount() == 0) {
                $db->exec("ALTER TABLE students ADD COLUMN $columnName VARCHAR($requiredSize) NULL");
            } else {
                // Get current column definition
                $colInfo = $check->fetch();
                $currentType = $colInfo['Type'];
                // Extract current size from VARCHAR(XX) format
                preg_match('/VARCHAR\((\d+)\)/', $currentType, $matches);
                $currentSize = isset($matches[1]) ? (int)$matches[1] : 0;
                // Only modify if current size is smaller than needed
                if ($currentSize < $requiredSize) {
                    $db->exec("ALTER TABLE students MODIFY COLUMN $columnName VARCHAR($requiredSize) NULL");
                }
            }
            return true;
        } catch (Exception $e) {
            error_log("Error modifying column $columnName: " . $e->getMessage());
            return false;
        }
    };
    
    try {
        // Check and add/update department column (longest: "Computer System Engineering" = 29 chars, using 150 for safety)
        $ensureColumnSize($db, 'department', 150);
        
        // Check and add/update degree_program column (longest: "BE-Computer System Engineering" = 33 chars, using 150 for safety)
        $ensureColumnSize($db, 'degree_program', 150);
        
        // Check and add/update major column (longest: "Computer Science Specialization in Artificial Intelligence" = 59 chars, using 200 for safety)
        $ensureColumnSize($db, 'major', 200);
        
        // Ensure other columns exist
        $contact_check = $db->query("SHOW COLUMNS FROM students LIKE 'contact_number'");
        if ($contact_check->rowCount() == 0) {
            $db->exec("ALTER TABLE students ADD COLUMN contact_number VARCHAR(50) NULL");
        }
        
        $gender_check = $db->query("SHOW COLUMNS FROM students LIKE 'gender'");
        if ($gender_check->rowCount() == 0) {
            $db->exec("ALTER TABLE students ADD COLUMN gender VARCHAR(20) NULL");
        }
        
        $semester_check = $db->query("SHOW COLUMNS FROM students LIKE 'semester'");
        if ($semester_check->rowCount() == 0) {
            $db->exec("ALTER TABLE students ADD COLUMN semester VARCHAR(20) NULL");
        }
    } catch (Exception $e) {
        // If column modification fails, log it but try to continue
        // This might fail if existing data is too long, but we'll try the insert anyway
        error_log("Column update warning: " . $e->getMessage());
        // Continue - the insert will fail with a better error message if columns are still too small
    }
    
    // Validate field lengths before insertion to prevent truncation
    if (strlen($department) > 150) {
        send_json_response(['success' => false, 'message' => 'Department name too long (max 150 characters)'], 400);
    }
    if (strlen($degree_program) > 150) {
        send_json_response(['success' => false, 'message' => 'Degree program name too long (max 150 characters)'], 400);
    }
    if (strlen($major) > 200) {
        send_json_response(['success' => false, 'message' => 'Major name too long (max 200 characters)'], 400);
    }
    
    // Insert new student
    $insert_query = "INSERT INTO students (name, cms_id, email, password, department, degree_program, major, semester, contact_number, gender, created_at) 
                     VALUES (:name, :cms_id, :email, :password, :department, :degree_program, :major, :semester, :contact_number, :gender, NOW())";
    
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->bindParam(':name', $name);
    $insert_stmt->bindParam(':cms_id', $cms_id);
    $insert_stmt->bindParam(':email', $email);
    $insert_stmt->bindParam(':password', $hashed_password);
    $insert_stmt->bindParam(':department', $department);
    $insert_stmt->bindParam(':degree_program', $degree_program);
    $insert_stmt->bindParam(':major', $major);
    $insert_stmt->bindParam(':semester', $semester);
    $insert_stmt->bindParam(':contact_number', $contact_number);
    $insert_stmt->bindParam(':gender', $gender);
    
    try {
        if ($insert_stmt->execute()) {
            $student_id = $db->lastInsertId();
            
            // Generate simple token
            $token = base64_encode($student_id . '|' . $email . '|' . time());
            
            // Return success response
            send_json_response([
                'success' => true,
                'message' => 'Student registered successfully',
                'token' => $token,
                'data' => [
                    'id' => $student_id,
                    'name' => $name,
                    'cms_id' => $cms_id,
                    'email' => $email,
                    'department' => $department,
                    'degree_program' => $degree_program,
                    'major' => $major,
                    'semester' => $semester,
                    'contact_number' => $contact_number,
                    'gender' => $gender
                ]
            ], 201);
        } else {
            $errorInfo = $insert_stmt->errorInfo();
            $errorMsg = $errorInfo[2] ?? 'Registration failed';
            
            // Check for data truncation errors
            if (strpos($errorMsg, 'truncated') !== false || strpos($errorMsg, 'Data too long') !== false) {
                send_json_response([
                    'success' => false, 
                    'message' => 'Data truncation error: One or more fields are too long for the database. Please contact administrator.',
                    'debug' => $errorMsg
                ], 500);
            } else {
                send_json_response(['success' => false, 'message' => 'Registration failed: ' . $errorMsg], 500);
            }
        }
    } catch (PDOException $pdoEx) {
        $errorMsg = $pdoEx->getMessage();
        // Check for data truncation errors
        if (strpos($errorMsg, 'truncated') !== false || strpos($errorMsg, 'Data too long') !== false || strpos($errorMsg, '1265') !== false) {
            send_json_response([
                'success' => false, 
                'message' => 'Database error: Data truncation detected. Please ensure database columns are properly sized. Contact administrator.',
                'debug' => $errorMsg
            ], 500);
        } else {
            send_json_response(['success' => false, 'message' => 'Database error: ' . $errorMsg], 500);
        }
    }
    
} catch (Exception $e) {
    $errorMsg = $e->getMessage();
    // Check for data truncation errors in the exception message
    if (strpos($errorMsg, 'truncated') !== false || strpos($errorMsg, 'Data too long') !== false || strpos($errorMsg, '1265') !== false) {
        send_json_response([
            'success' => false, 
            'message' => 'Data truncation error detected. The database columns may be too small. Please contact administrator to fix this issue.',
            'debug' => $errorMsg
        ], 500);
    } else {
        send_json_response(['success' => false, 'message' => 'Server error: ' . $errorMsg], 500);
    }
}
?>
