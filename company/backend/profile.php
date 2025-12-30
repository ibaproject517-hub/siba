<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Get token from Authorization header
$headers = getallheaders();
$token = null;

if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    }
}

if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Decode token to get user data (base64: id|email|ts)
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    
    $companyId = $tokenParts[0];
    $companyEmail = $tokenParts[1];
    
    // Verify token and get user data
    $stmt = $db->prepare("SELECT * FROM companies WHERE id = ? AND email = ?");
    $stmt->execute([$companyId, $companyEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get profile data
        send_json_response([
            'success' => true,
            'data' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'company_name' => $user['company_name'],
                'industry' => $user['industry'],
                'website' => $user['website'],
                'created_at' => $user['created_at']
            ]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update profile
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }
        
        $name = isset($input['name']) ? sanitize_input($input['name']) : $user['name'];
        $company_name = isset($input['company_name']) ? sanitize_input($input['company_name']) : $user['company_name'];
        $industry = isset($input['industry']) ? sanitize_input($input['industry']) : $user['industry'];
        $website = isset($input['website']) ? sanitize_input($input['website']) : $user['website'];
        
        // Validate required fields
        if (empty($name) || empty($company_name) || empty($industry)) {
            send_json_response(['success' => false, 'message' => 'Name, company name, and industry are required'], 400);
        }
        
        // Update profile
        $stmt = $db->prepare("UPDATE companies SET name = ?, company_name = ?, industry = ?, website = ? WHERE id = ?");
        $stmt->execute([$name, $company_name, $industry, $website, $user['id']]);
        
        send_json_response([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $user['id'],
                'name' => $name,
                'email' => $user['email'],
                'company_name' => $company_name,
                'industry' => $industry,
                'website' => $website
            ]
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
