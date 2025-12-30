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
    
    // Find admin by email
    $query = "SELECT id, name, email, password FROM admin WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        send_json_response(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    $admin = $stmt->fetch();
    
    // Verify password
    if (!verify_password($password, $admin['password'])) {
        send_json_response(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    // Generate token
    $token = base64_encode($admin['id'] . '|' . $email . '|' . time());
    
    // Update last login
    $update_query = "UPDATE admin SET last_login = NOW() WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':id', $admin['id']);
    $update_stmt->execute();
    
    // Return success response
    send_json_response([
        'success' => true,
        'message' => 'Admin login successful',
        'token' => $token,
        'data' => [
            'id' => $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'userType' => 'admin'
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
?>
