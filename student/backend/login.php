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
$required_fields = ['email', 'password'];
$missing_fields = validate_required_fields($required_fields, $input);

if (!empty($missing_fields)) {
    send_json_response([
        'success' => false, 
        'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
    ], 400);
}

// Sanitize input
$email = sanitize_input($input['email']);
$password = $input['password'];

// Validate email
if (!validate_email($email)) {
    send_json_response(['success' => false, 'message' => 'Invalid email format'], 400);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Find student by email
    $query = "SELECT id, name, email, password, gender FROM students WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        send_json_response(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    $student = $stmt->fetch();
    
    $passwordMatches = false;

    // Primary: verify using password_hash
    if (verify_password($password, $student['password'])) {
        $passwordMatches = true;
    } else {
        // Legacy compatibility: plain/md5/sha1
        if ($student['password'] === $password || $student['password'] === md5($password) || $student['password'] === sha1($password)) {
            $passwordMatches = true;
            // Upgrade to secure hash immediately
            $newHash = hash_password($password);
            $rehashStmt = $db->prepare("UPDATE students SET password = :pwd WHERE id = :id");
            $rehashStmt->execute([':pwd' => $newHash, ':id' => $student['id']]);
        }
    }

    if (!$passwordMatches) {
        send_json_response(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    // Generate token
    $token = base64_encode($student['id'] . '|' . $email . '|' . time());
    
    // Update last login
    $update_query = "UPDATE students SET last_login = NOW() WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':id', $student['id']);
    $update_stmt->execute();
    
    // Return success response
    send_json_response([
        'success' => true,
        'message' => 'Login successful',
        'token' => $token,
        'data' => [
            'id' => $student['id'],
            'name' => $student['name'],
            'email' => $student['email'],
            'gender' => $student['gender'],
            'userType' => 'student'
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
?>
