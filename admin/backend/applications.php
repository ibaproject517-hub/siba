<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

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
    
    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        $applicationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($action === 'details' && $applicationId) {
            // Get specific application details
            $stmt = $db->prepare("
                SELECT a.*, s.name as student_name, s.email as student_email, s.phone as student_phone,
                       i.title as internship_title, i.description as internship_description,
                       c.company_name, c.email as company_email
                FROM applications a 
                JOIN students s ON a.student_id = s.id 
                JOIN internships i ON a.internship_id = i.id 
                JOIN companies c ON i.company_id = c.id 
                WHERE a.id = ?
            ");
            $stmt->execute([$applicationId]);
            $application = $stmt->fetch();
            
            if ($application) {
                send_json_response([
                    'success' => true,
                    'data' => [
                        'application' => $application
                    ]
                ]);
            } else {
                send_json_response(['success' => false, 'message' => 'Application not found'], 404);
            }
        } else {
            // Get all applications
            $stmt = $db->prepare("
                SELECT a.*, s.name as student_name, i.title as internship_title, c.company_name
                FROM applications a 
                JOIN students s ON a.student_id = s.id 
                JOIN internships i ON a.internship_id = i.id 
                JOIN companies c ON i.company_id = c.id 
                ORDER BY a.applied_at DESC
            ");
            $stmt->execute();
            $applications = $stmt->fetchAll();
            
            send_json_response([
                'success' => true,
                'data' => [
                    'applications' => $applications,
                    'total' => count($applications)
                ]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle application actions (approve/reject)
        $applicationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if (!$applicationId || !$action) {
            send_json_response(['success' => false, 'message' => 'Missing parameters'], 400);
        }
        
        if ($action === 'accept') {
            $stmt = $db->prepare("UPDATE applications SET status = 'accepted', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$applicationId]);
            send_json_response(['success' => true, 'message' => 'Application accepted successfully']);
        } elseif ($action === 'reject') {
            $stmt = $db->prepare("UPDATE applications SET status = 'rejected', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$applicationId]);
            send_json_response(['success' => true, 'message' => 'Application rejected successfully']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>