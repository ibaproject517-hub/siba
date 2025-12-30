<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$rawPayload = $GLOBALS['__COMPANY_REG_TEST_RAW_INPUT'] ?? file_get_contents('php://input');
$input = json_decode($rawPayload, true);

if (!$input) {
    send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
}

// Validate required fields
$required_fields = ['name', 'email', 'password', 'company_name', 'industry', 'gender', 'designation', 'address', 'city'];
$missing_fields = validate_required_fields($required_fields, $input);

if (!empty($missing_fields)) {
    send_json_response([
        'success' => false, 
        'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
    ], 400);
}

// Sanitize input
$name = sanitize_input($input['name']);
$email = sanitize_input($input['email']);
$password = $input['password'];
$gender = sanitize_input($input['gender']);
$designation = sanitize_input($input['designation']);
$company_name = sanitize_input($input['company_name']);
$address = sanitize_input($input['address']);
$city = sanitize_input($input['city']);
$industry = sanitize_input($input['industry']);
$website = isset($input['website']) ? sanitize_input($input['website']) : '';

// Validate email
if (!validate_email($email)) {
    send_json_response(['success' => false, 'message' => 'Invalid email format'], 400);
}

// Validate password strength
if (strlen($password) < 6) {
    send_json_response(['success' => false, 'message' => 'Password must be at least 6 characters long'], 400);
}

// Validate password has uppercase letter
if (!preg_match('/[A-Z]/', $password)) {
    send_json_response(['success' => false, 'message' => 'Password must contain at least one uppercase letter'], 400);
}

// Validate password has special character
if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
    send_json_response(['success' => false, 'message' => 'Password must contain at least one special character'], 400);
}

// Validate website URL if provided
if (!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)) {
    send_json_response(['success' => false, 'message' => 'Invalid website URL'], 400);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Ensure schema requirements (columns + auto-increment id)
    try {
        $columns_to_check = ['gender', 'designation', 'address', 'city', 'approval_status', 'approved_at', 'approved_by'];
        foreach ($columns_to_check as $col) {
            $check = $db->query("SHOW COLUMNS FROM companies LIKE '$col'");
            if ($check && $check->rowCount() == 0) {
                switch($col) {
                    case 'gender':
                        $db->exec("ALTER TABLE companies ADD COLUMN gender VARCHAR(20) DEFAULT NULL");
                        break;
                    case 'designation':
                        $db->exec("ALTER TABLE companies ADD COLUMN designation VARCHAR(255) DEFAULT NULL");
                        break;
                    case 'address':
                        $db->exec("ALTER TABLE companies ADD COLUMN address TEXT DEFAULT NULL");
                        break;
                    case 'city':
                        $db->exec("ALTER TABLE companies ADD COLUMN city VARCHAR(100) DEFAULT NULL");
                        break;
                    case 'approval_status':
                        $db->exec("ALTER TABLE companies ADD COLUMN approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");
                        break;
                    case 'approved_at':
                        $db->exec("ALTER TABLE companies ADD COLUMN approved_at DATETIME DEFAULT NULL");
                        break;
                    case 'approved_by':
                        $db->exec("ALTER TABLE companies ADD COLUMN approved_by INT DEFAULT NULL");
                        break;
                }
            }
        }

        // Ensure there is an auto-increment primary key column named `id`
        $idColumn = $db->query("SHOW COLUMNS FROM companies LIKE 'id'")->fetch();
        if (!$idColumn) {
            // Add new auto-increment column at the beginning
            $db->exec("ALTER TABLE companies ADD COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
        } else {
            $isAutoIncrement = isset($idColumn['Extra']) && stripos($idColumn['Extra'], 'auto_increment') !== false;
            if (!$isAutoIncrement) {
                // Ensure there is no conflicting primary key before modifying
                $pkInfo = $db->query("SHOW KEYS FROM companies WHERE Key_name = 'PRIMARY'")->fetch();
                if ($pkInfo && $pkInfo['Column_name'] !== 'id') {
                    $db->exec("ALTER TABLE companies DROP PRIMARY KEY");
                }
                $db->exec("ALTER TABLE companies MODIFY COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY");
            }
        }
    } catch (Exception $schemaException) {
        // Log or continue silently; insertion will fail if schema is invalid
    }
    
    // Check if email already exists
    $checkEmailStmt = $db->prepare("SELECT id FROM companies WHERE email = :email");
    $checkEmailStmt->bindParam(':email', $email);
    $checkEmailStmt->execute();
    
    if ($checkEmailStmt->rowCount() > 0) {
        send_json_response(['success' => false, 'message' => 'This email address is already registered. Please use a different email.'], 409);
    }

    // Company name must be unique
    $checkCompanyStmt = $db->prepare("SELECT id FROM companies WHERE company_name = :company_name");
    $checkCompanyStmt->bindParam(':company_name', $company_name);
    $checkCompanyStmt->execute();
    
    if ($checkCompanyStmt->rowCount() > 0) {
        send_json_response(['success' => false, 'message' => 'This company name is already in use. Please enter a different company name.'], 409);
    }
    
    // Hash password
    $hashed_password = hash_password($password);
    
    // Insert new company with pending approval status
    $insert_query = "INSERT INTO companies (name, email, password, gender, designation, company_name, address, city, industry, website, approval_status, created_at) 
                     VALUES (:name, :email, :password, :gender, :designation, :company_name, :address, :city, :industry, :website, 'pending', NOW())";
    
    $insert_stmt = $db->prepare($insert_query);
    $insert_stmt->bindParam(':name', $name);
    $insert_stmt->bindParam(':email', $email);
    $insert_stmt->bindParam(':password', $hashed_password);
    $insert_stmt->bindParam(':gender', $gender);
    $insert_stmt->bindParam(':designation', $designation);
    $insert_stmt->bindParam(':company_name', $company_name);
    $insert_stmt->bindParam(':address', $address);
    $insert_stmt->bindParam(':city', $city);
    $insert_stmt->bindParam(':industry', $industry);
    $insert_stmt->bindParam(':website', $website);
    
    if ($insert_stmt->execute()) {
        $company_id = $db->lastInsertId();
        
        // Return success response (no token since not approved yet)
        send_json_response([
            'success' => true,
            'message' => 'Company registered successfully! Your registration is pending admin approval. You will be notified via email once approved.',
            'data' => [
                'id' => $company_id,
                'name' => $name,
                'email' => $email,
                'company_name' => $company_name,
                'approval_status' => 'pending'
            ]
        ], 201);
    } else {
        send_json_response(['success' => false, 'message' => 'Registration failed'], 500);
    }
    
} catch (PDOException $e) {
    if ((int)$e->getCode() === 23000) {
        send_json_response([
            'success' => false,
            'message' => 'Duplicate entry detected. Please ensure the company name and email are unique.'
        ], 409);
    }
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
?>
