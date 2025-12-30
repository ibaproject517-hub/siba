<?php
require_once __DIR__ . '/../../database/config.php';

// Get the request method and action
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Check authentication via shared helper
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

// Decode token to get user ID
$tokenData = base64_decode($token);
$tokenParts = explode('|', $tokenData);

if (count($tokenParts) < 3) {
    send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
}

$userId = $tokenParts[0];
$email = $tokenParts[1];
$timestamp = $tokenParts[2];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Verify student exists
    $stmt = $db->prepare("SELECT id, name, email FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $email]);
    $student = $stmt->fetch();
    if (!$student) {
        send_json_response(['success' => false, 'message' => 'Student not found'], 404);
    }
    
    if ($action === 'get_dashboard_stats') {
        // Get available internships (active & open)
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM internships i 
            WHERE i.status = 'active' 
            AND i.application_deadline > NOW()
        ");
        $stmt->execute();
        $availableInternships = $stmt->fetch()['total'];

        // Registration status (latest form for this student)
        $stmt = $db->prepare("
            SELECT status, updated_at, created_at
            FROM internship_registration_forms
            WHERE student_id = ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $registration = $stmt->fetch();
        $registrationStatus = $registration ? ($registration['status'] ?: 'pending') : 'not_submitted';

        // Pending problem reports count
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE student_id = ? AND status = 'pending'");
        $stmt->execute([$userId]);
        $pendingProblemReports = $stmt->fetch()['total'];

        // Get recent internships (available ones)
        $stmt = $db->prepare("
            SELECT i.*, 
                   CASE 
                       WHEN a.id IS NOT NULL THEN 'applied'
                       ELSE 'available'
                   END as application_status
            FROM internships i
            LEFT JOIN applications a ON i.id = a.internship_id AND a.student_id = ?
            WHERE i.status = 'active' AND i.application_deadline > NOW()
            ORDER BY i.created_at DESC
            LIMIT 6
        ");
        $stmt->execute([$userId]);
        $recentInternships = $stmt->fetchAll();
        
        // Structure data to match the expected format
        $stats = [
            'registrationStatus' => $registrationStatus,
            'problemReportsCount' => (int)$pendingProblemReports,
            'availableInternships' => (int)$availableInternships
        ];
        
        $data = [
            'stats' => $stats,
            'recentInternships' => $recentInternships,
            'user' => [
                'name' => $student['name'],
                'email' => $student['email']
            ]
        ];
        
        send_json_response(['success' => true, 'data' => $data]);
        
    } else {
        send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
    }
    
} catch (Exception $e) {
    error_log("Student Statistics API Error: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Database error occurred'], 500);
}
?>