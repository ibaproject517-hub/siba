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
        $studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($action === 'details' && $studentId) {
            // Get specific student details with additional information
            $stmt = $db->prepare("
                SELECT s.*, 
                       COUNT(a.id) as application_count,
                       COUNT(CASE WHEN a.status = 'accepted' THEN 1 END) as accepted_applications,
                       COUNT(CASE WHEN a.status = 'pending' THEN 1 END) as pending_applications,
                       COUNT(CASE WHEN a.status = 'rejected' THEN 1 END) as rejected_applications
                FROM students s
                LEFT JOIN applications a ON s.id = a.student_id
                WHERE s.id = ?
                GROUP BY s.id
            ");
            $stmt->execute([$studentId]);
            $student = $stmt->fetch();
            
            if ($student) {
                // Get registration form if exists
                $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$studentId]);
                $registration = $stmt->fetch();
                
                // Merge registration data with student data
                if ($registration) {
                    $student = array_merge($student, [
                        'cms_id' => $registration['cms_id'],
                        'contact_number' => $registration['contact_number'],
                        'program' => $registration['program'],
                        'semester' => $registration['semester'],
                        'majors' => $registration['majors'],
                        'organization_name' => $registration['organization_name'],
                        'registration_status' => $registration['status']
                    ]);
                }
                
                send_json_response([
                    'success' => true,
                    'data' => [
                        'student' => $student
                    ]
                ]);
            } else {
                send_json_response(['success' => false, 'message' => 'Student not found'], 404);
            }
        } else {
            // Get all students with application counts
            $stmt = $db->prepare("
                SELECT s.*, COUNT(a.id) as application_count
                FROM students s
                LEFT JOIN applications a ON s.id = a.student_id
                GROUP BY s.id
                ORDER BY s.created_at DESC
            ");
            $stmt->execute();
            $students = $stmt->fetchAll();
            
            send_json_response([
                'success' => true,
                'data' => [
                    'students' => $students,
                    'total' => count($students)
                ]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle student actions (approve/reject)
        $input = json_decode(file_get_contents('php://input'), true);
        $studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if (!$studentId || !$action) {
            send_json_response(['success' => false, 'message' => 'Missing parameters'], 400);
        }
        
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE students SET status = 'approved' WHERE id = ?");
            $stmt->execute([$studentId]);
            send_json_response(['success' => true, 'message' => 'Student approved successfully']);
        } elseif ($action === 'reject') {
            // Delete student from database when rejected
            $stmt = $db->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$studentId]);
            send_json_response(['success' => true, 'message' => 'Student rejected and removed from database']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>