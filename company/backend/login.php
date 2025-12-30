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
    
    // Find company by email
    $query = "SELECT id, name, email, password, company_name, industry, website, approval_status FROM companies WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        send_json_response(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    $company = $stmt->fetch();
    
    // Check if company is approved
    if ($company['approval_status'] !== 'approved') {
        if ($company['approval_status'] === 'pending') {
            send_json_response(['success' => false, 'message' => 'Your registration is pending admin approval. Please wait for approval before logging in.'], 403);
        } elseif ($company['approval_status'] === 'rejected') {
            send_json_response(['success' => false, 'message' => 'Your registration has been rejected. Please contact admin for more information.'], 403);
        } else {
            send_json_response(['success' => false, 'message' => 'Your account is not approved yet. Please contact admin.'], 403);
        }
    }
    
    $passwordMatches = false;

    // Primary: verify using password_hash
    if (verify_password($password, $company['password'])) {
        $passwordMatches = true;
    } else {
        // Legacy compatibility: plain/md5/sha1
        if ($company['password'] === $password || $company['password'] === md5($password) || $company['password'] === sha1($password)) {
            $passwordMatches = true;
            // Upgrade to secure hash immediately
            $newHash = hash_password($password);
            $rehashStmt = $db->prepare("UPDATE companies SET password = :pwd WHERE id = :id");
            $rehashStmt->execute([':pwd' => $newHash, ':id' => $company['id']]);
        }
    }

    if (!$passwordMatches) {
        send_json_response(['success' => false, 'message' => 'Invalid email or password'], 401);
    }
    
    // Generate token
    $token = base64_encode($company['id'] . '|' . $email . '|' . time());
    
    // Update last login
    $update_query = "UPDATE companies SET last_login = NOW() WHERE id = :id";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->bindParam(':id', $company['id']);
    $update_stmt->execute();
    
    // Return success response
    send_json_response([
        'success' => true,
        'message' => 'Login successful',
        'token' => $token,
        'data' => [
            'id' => $company['id'],
            'name' => $company['name'],
            'email' => $company['email'],
            'company_name' => $company['company_name'],
            'industry' => $company['industry'],
            'website' => $company['website'],
            'userType' => 'company'
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
?>
