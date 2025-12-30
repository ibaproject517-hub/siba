<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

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
    $stmt = $db->prepare("SELECT * FROM companies WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    // Get dashboard statistics
    $stats = [];
    
    // Total internships
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE company_id = ?");
    $stmt->execute([$user['id']]);
    $stats['totalInternships'] = (int)($stmt->fetch()['total'] ?? 0);
    
    // Active internships
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM internships WHERE company_id = ? AND status = 'active'");
    $stmt->execute([$user['id']]);
    $stats['activeInternships'] = (int)($stmt->fetch()['total'] ?? 0);
    
    // Application-related stats (optional if applications table does not exist)
    $stats['totalApplications'] = 0;
    $stats['pendingApplications'] = 0;
    
    try {
        // Check if applications table exists
        $tableCheck = $db->query("SHOW TABLES LIKE 'applications'");
        if ($tableCheck && $tableCheck->rowCount() > 0) {
            // Total applications
            $stmt = $db->prepare("
                SELECT COUNT(*) as total 
                FROM applications a 
                JOIN internships i ON a.internship_id = i.id 
                WHERE i.company_id = ?
            ");
            $stmt->execute([$user['id']]);
            $stats['totalApplications'] = (int)($stmt->fetch()['total'] ?? 0);
            
            // Pending applications
            $stmt = $db->prepare("
                SELECT COUNT(*) as total 
                FROM applications a 
                JOIN internships i ON a.internship_id = i.id 
                WHERE i.company_id = ? AND a.status = 'pending'
            ");
            $stmt->execute([$user['id']]);
            $stats['pendingApplications'] = (int)($stmt->fetch()['total'] ?? 0);
        }
    } catch (Exception $e) {
        // If the applications table doesn't exist or query fails, keep application stats at 0
        error_log('Company dashboard applications stats error: ' . $e->getMessage());
    }
    
    // Get recent internships
    $stmt = $db->prepare("
        SELECT * FROM internships 
        WHERE company_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user['id']]);
    $recentInternships = $stmt->fetchAll();
    
    // Get recent applications (gracefully handle missing applications table)
    $recentApplications = [];
    try {
        $tableCheck = $db->query("SHOW TABLES LIKE 'applications'");
        if ($tableCheck && $tableCheck->rowCount() > 0) {
            $stmt = $db->prepare("
                SELECT a.*, i.title as internship_title, s.name as student_name, s.email as student_email
                FROM applications a 
                JOIN internships i ON a.internship_id = i.id 
                JOIN students s ON a.student_id = s.id
                WHERE i.company_id = ? 
                ORDER BY a.applied_at DESC 
                LIMIT 5
            ");
            $stmt->execute([$user['id']]);
            $recentApplications = $stmt->fetchAll();
        }
    } catch (Exception $e) {
        error_log('Company dashboard recent applications error: ' . $e->getMessage());
        $recentApplications = [];
    }
    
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
                'company_name' => $user['company_name'],
                'industry' => $user['industry']
            ]
        ]
    ]);
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
