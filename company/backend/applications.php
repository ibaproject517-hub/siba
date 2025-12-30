<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PATCH');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Get token from Authorization header
$headers = getallheaders();
$token = null;

// Fallback for environments where getallheaders() might not work
if (!$headers) {
    $headers = [];
    foreach ($_SERVER as $name => $value) {
        if (substr($name, 0, 5) == 'HTTP_') {
            $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
        }
    }
}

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
    
    if (!$db) {
        send_json_response(['success' => false, 'message' => 'Database connection failed'], 500);
    }
    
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
        // Check if requesting specific application
        $application_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        
        if ($application_id) {
            // Get specific application details
            $stmt = $db->prepare("
                SELECT a.*, i.title as internship_title, s.name as student_name, s.email as student_email
                FROM applications a 
                JOIN internships i ON a.internship_id = i.id 
                JOIN students s ON a.student_id = s.id
                WHERE a.id = ? AND i.company_id = ?
            ");
            $stmt->execute([$application_id, $user['id']]);
            $application = $stmt->fetch();
            
            if (!$application) {
                send_json_response(['success' => false, 'message' => 'Application not found'], 404);
            }
            
            send_json_response([
                'success' => true,
                'data' => [
                    'application' => $application
                ]
            ]);
        } else {
            // Get all applications for company's internships
            $stmt = $db->prepare("
                SELECT a.*, i.title as internship_title, s.name as student_name, s.email as student_email
                FROM applications a 
                JOIN internships i ON a.internship_id = i.id 
                JOIN students s ON a.student_id = s.id
                WHERE i.company_id = ? 
                ORDER BY a.applied_at DESC
            ");
            $stmt->execute([$user['id']]);
            $applications = $stmt->fetchAll();
            
            send_json_response([
                'success' => true,
                'data' => [
                    'applications' => $applications,
                    'total' => count($applications)
                ]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
        // Update application status
        $application_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
        
        if (!$application_id) {
            send_json_response(['success' => false, 'message' => 'Application ID required'], 400);
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['status'])) {
            send_json_response(['success' => false, 'message' => 'Status is required'], 400);
        }
        
        $status = sanitize_input($input['status']);
        
        if (!in_array($status, ['accepted', 'rejected', 'pending'])) {
            send_json_response(['success' => false, 'message' => 'Invalid status'], 400);
        }
        
        // Check if application belongs to company's internship
        $stmt = $db->prepare("
            SELECT a.* FROM applications a 
            JOIN internships i ON a.internship_id = i.id 
            WHERE a.id = ? AND i.company_id = ?
        ");
        $stmt->execute([$application_id, $user['id']]);
        $application = $stmt->fetch();
        
        if (!$application) {
            send_json_response(['success' => false, 'message' => 'Application not found'], 404);
        }
        
        // Fetch current application with internship status
        $stmt = $db->prepare("
            SELECT a.status as app_status, i.status as internship_status
            FROM applications a
            JOIN internships i ON a.internship_id = i.id
            WHERE a.id = ?
        ");
        $stmt->execute([$application_id]);
        $row = $stmt->fetch();

        if (!$row) {
            send_json_response(['success' => false, 'message' => 'Application not found'], 404);
        }

        // Check if internship is active
        if ($status === 'accepted' && $row['internship_status'] !== 'active') {
            send_json_response(['success' => false, 'message' => 'Internship is not active'], 400);
        }

        // Update application status
        $stmt = $db->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $result = $stmt->execute([$status, $application_id]);
        
        if (!$result) {
            send_json_response(['success' => false, 'message' => 'Failed to update application status in database'], 500);
        }
        
        if ($stmt->rowCount() === 0) {
            send_json_response(['success' => false, 'message' => 'No application found with the given ID'], 404);
        }
        
        send_json_response([
            'success' => true,
            'message' => 'Application status updated successfully'
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
