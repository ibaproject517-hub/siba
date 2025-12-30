<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Decode token to get user ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];
    
    // Get user data
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get applications
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        
        $stmt = $db->prepare("
            SELECT a.*, i.title as internship_title, c.company_name 
            FROM applications a 
            JOIN internships i ON a.internship_id = i.id 
            JOIN companies c ON i.company_id = c.id 
            WHERE a.student_id = ? 
            ORDER BY a.applied_at DESC 
            LIMIT " . (int)$limit
        );
        $stmt->execute([$user['id']]);
        $applications = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'data' => [
                'applications' => $applications,
                'total' => count($applications)
            ]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Submit new application
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }
        
        $required_fields = ['internship_id'];
        $missing_fields = validate_required_fields($required_fields, $input);
        
        if (!empty($missing_fields)) {
            send_json_response([
                'success' => false, 
                'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
            ], 400);
        }
        
        $internship_id = (int)$input['internship_id'];
        $cover_letter = isset($input['cover_letter']) ? sanitize_input($input['cover_letter']) : '';
        $motivation = isset($input['motivation']) ? sanitize_input($input['motivation']) : '';
        $skills = isset($input['skills']) ? sanitize_input($input['skills']) : '';
        $availability = isset($input['availability']) ? sanitize_input($input['availability']) : '';
        $expected_learning = isset($input['expected_learning']) ? sanitize_input($input['expected_learning']) : '';
        
        // Check if internship exists and is active
        $stmt = $db->prepare("SELECT * FROM internships WHERE id = ? AND status = 'active'");
        $stmt->execute([$internship_id]);
        $internship = $stmt->fetch();
        
        if (!$internship) {
            send_json_response(['success' => false, 'message' => 'Internship not found or not available'], 404);
        }
        
        // Check if already applied
        $stmt = $db->prepare("SELECT * FROM applications WHERE student_id = ? AND internship_id = ?");
        $stmt->execute([$user['id'], $internship_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            send_json_response(['success' => false, 'message' => 'You have already applied for this internship'], 400);
        }
        
        // Create application with additional fields
        $stmt = $db->prepare("
            INSERT INTO applications (student_id, internship_id, cover_letter, motivation, skills, availability, expected_learning, status, applied_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$user['id'], $internship_id, $cover_letter, $motivation, $skills, $availability, $expected_learning]);
        
        send_json_response([
            'success' => true,
            'message' => 'Application submitted successfully',
            'data' => [
                'application_id' => $db->lastInsertId()
            ]
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
