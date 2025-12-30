<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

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
    
    // Get dashboard statistics
    $stats = [];
    
    // Total applications
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM applications WHERE student_id = ?");
    $stmt->execute([$user['id']]);
    $stats['totalApplications'] = $stmt->fetch()['total'];
    
    // Pending applications
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM applications WHERE student_id = ? AND status = 'pending'");
    $stmt->execute([$user['id']]);
    $stats['pendingApplications'] = $stmt->fetch()['total'];
    
    // Accepted applications
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM applications WHERE student_id = ? AND status = 'accepted'");
    $stmt->execute([$user['id']]);
    $stats['acceptedApplications'] = $stmt->fetch()['total'];
    
    // Available internships
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE status = 'active' AND application_deadline >= CURDATE()");
    $stmt->execute();
    $stats['availableInternships'] = $stmt->fetch()['total'];
    
    // Registration status
    $stmt = $db->prepare("SELECT status FROM internship_registration_forms WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$user['id']]);
    $registration = $stmt->fetch();
    $stats['registrationStatus'] = $registration ? $registration['status'] : 'not_submitted';
    
    // Problem reports count
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE student_id = ? AND status = 'pending'");
    $stmt->execute([$user['id']]);
    $stats['problemReportsCount'] = $stmt->fetch()['total'];
    
    // Get recent internships
    $stmt = $db->prepare("
        SELECT i.*, i.company_name 
        FROM internships i 
        WHERE i.status = 'active' AND i.application_deadline >= CURDATE()
        ORDER BY i.created_at DESC 
        LIMIT 6
    ");
    $stmt->execute();
    $recentInternships = $stmt->fetchAll();
    
    // Get recent applications
    $stmt = $db->prepare("
        SELECT a.*, i.title as internship_title, i.company_name 
        FROM applications a 
        JOIN internships i ON a.internship_id = i.id 
        WHERE a.student_id = ? 
        ORDER BY a.applied_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user['id']]);
    $recentApplications = $stmt->fetchAll();
    
    send_json_response([
        'success' => true,
        'data' => [
            'stats' => $stats,
            'recentInternships' => $recentInternships,
            'recentApplications' => $recentApplications,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'gender' => $user['gender']
            ]
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
