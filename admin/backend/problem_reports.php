<?php
require_once __DIR__ . '/../../database/config.php';
require_once '../../api/notification_service.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();

function sendProblemReportNotification(NotificationService $service, $studentId, string $title, string $message, string $actionType = 'problem_report', string $priority = 'medium'): void {
    if (empty($studentId)) {
        return;
    }

    try {
        $service->createNotification([
            'student_id' => $studentId,
            'user_type' => 'student',
            'title' => $title,
            'message' => $message,
            'action_type' => $actionType,
            'priority' => $priority
        ]);
    } catch (Exception $e) {
        error_log("ProblemReports notification failure: " . $e->getMessage());
    }
}

if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $notificationService = new NotificationService();
    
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
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        $reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($action === 'details' && $reportId) {
            // Get specific problem report details
            $stmt = $db->prepare("
                SELECT pr.*, s.name as student_name, s.email as student_email,
                       rf.organization_name, rf.contact_person_name, rf.contact_person_email,
                       a.name as admin_name
                FROM problem_reports pr
                JOIN students s ON pr.student_id = s.id
                LEFT JOIN internship_registration_forms rf ON pr.registration_form_id = rf.id
                LEFT JOIN admin a ON pr.admin_id = a.id
                WHERE pr.id = ?
            ");
            $stmt->execute([$reportId]);
            $report = $stmt->fetch();
            
            if ($report) {
                send_json_response([
                    'success' => true,
                    'data' => [
                        'problem_report' => $report
                    ]
                ]);
            } else {
                send_json_response(['success' => false, 'message' => 'Problem report not found'], 404);
            }
        } else {
            // Check if problem_reports table exists
            try {
                $checkStmt = $db->prepare("SHOW TABLES LIKE 'problem_reports'");
                $checkStmt->execute();
                if ($checkStmt->rowCount() === 0) {
                    send_json_response([
                        'success' => true,
                        'data' => [
                            'problem_reports' => [],
                            'stats' => [
                                'total' => 0,
                                'pending' => 0,
                                'approved' => 0,
                                'rejected' => 0
                            ]
                        ]
                    ]);
                }
            } catch (Exception $e) {
                // Table might not exist, return empty
                send_json_response([
                    'success' => true,
                    'data' => [
                        'problem_reports' => [],
                        'stats' => [
                            'total' => 0,
                            'pending' => 0,
                            'approved' => 0,
                            'rejected' => 0
                        ]
                    ]
                ]);
            }
            
            // Get all problem reports
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            
            $query = "
                SELECT pr.*, s.name as student_name, s.email as student_email,
                       rf.organization_name, rf.contact_person_name,
                       a.name as admin_name
                FROM problem_reports pr
                JOIN students s ON pr.student_id = s.id
                LEFT JOIN internship_registration_forms rf ON pr.registration_form_id = rf.id
                LEFT JOIN admin a ON pr.admin_id = a.id
                WHERE 1=1
            ";
            
            $params = [];
            
            if (!empty($status)) {
                $query .= " AND pr.status = ?";
                $params[] = $status;
            }
            
            $query .= " ORDER BY pr.created_at DESC";
            
            try {
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $problemReports = $stmt->fetchAll();
            } catch (Exception $e) {
                error_log("Problem reports query error: " . $e->getMessage());
                $problemReports = [];
            }
            
            // Get statistics
            $stats = [];
            
            try {
                // Total reports
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports");
                $stmt->execute();
                $stats['total'] = $stmt->fetch()['total'];
                
                // Pending reports
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE status = 'pending'");
                $stmt->execute();
                $stats['pending'] = $stmt->fetch()['total'];
                
                // Approved reports
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE status = 'approved'");
                $stmt->execute();
                $stats['approved'] = $stmt->fetch()['total'];
                
                // Rejected reports
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM problem_reports WHERE status = 'rejected'");
                $stmt->execute();
                $stats['rejected'] = $stmt->fetch()['total'];
            } catch (Exception $e) {
                error_log("Problem reports stats error: " . $e->getMessage());
                $stats = [
                    'total' => 0,
                    'pending' => 0,
                    'approved' => 0,
                    'rejected' => 0
                ];
            }
            
            send_json_response([
                'success' => true,
                'data' => [
                    'problem_reports' => $problemReports,
                    'stats' => $stats,
                    'total' => count($problemReports)
                ]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle problem report actions (approve/reject)
        $reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if (!$reportId || !$action) {
            send_json_response(['success' => false, 'message' => 'Missing parameters'], 400);
        }
        
        // Get problem report details
        $stmt = $db->prepare("
            SELECT pr.*, s.name as student_name, s.email as student_email
            FROM problem_reports pr
            JOIN students s ON pr.student_id = s.id
            WHERE pr.id = ?
        ");
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();
        
        if (!$report) {
            send_json_response(['success' => false, 'message' => 'Problem report not found'], 404);
        }
        
        if ($action === 'approve') {
            $input = json_decode(file_get_contents('php://input'), true);
            $adminResponse = isset($input['admin_response']) ? sanitize_input($input['admin_response']) : 'Your request has been approved. You can now submit a new registration form.';
            
            // Update problem report status
            $stmt = $db->prepare("
                UPDATE problem_reports 
                SET status = 'approved', admin_response = ?, admin_id = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$adminResponse, $admin['id'], $reportId]);
            
            // Allow student to change registration
            $stmt = $db->prepare("
                UPDATE internship_registration_forms 
                SET can_change_registration = TRUE, change_requested = TRUE 
                WHERE student_id = ?
            ");
            $stmt->execute([$report['student_id']]);
            
            // Send notification to student
            sendProblemReportNotification(
                $notificationService,
                $report['student_id'],
                'Registration Change Approved',
                'Your request to change internship registration has been approved. You can now submit a new registration form.',
                'form_change',
                'high'
            );
            
            send_json_response(['success' => true, 'message' => 'Problem report approved successfully']);
            
        } elseif ($action === 'reject') {
            $input = json_decode(file_get_contents('php://input'), true);
            $adminResponse = isset($input['admin_response']) ? sanitize_input($input['admin_response']) : 'Your request has been rejected.';
            
            // Update problem report status
            $stmt = $db->prepare("
                UPDATE problem_reports 
                SET status = 'rejected', admin_response = ?, admin_id = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$adminResponse, $admin['id'], $reportId]);
            
            // Send notification to student
            sendProblemReportNotification(
                $notificationService,
                $report['student_id'],
                'Registration Change Rejected',
                'Your request to change internship registration has been rejected.',
                'form_change'
            );
            
            send_json_response(['success' => true, 'message' => 'Problem report rejected successfully']);
        } elseif ($action === 'reply') {
            // Simple reply action for queries
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['admin_response']) || empty(trim($input['admin_response']))) {
                send_json_response(['success' => false, 'message' => 'Response message is required'], 400);
            }
            
            $adminResponse = sanitize_input($input['admin_response']);
            
            // Ensure 'replied' status exists in ENUM
            try {
                $db->exec("ALTER TABLE problem_reports MODIFY COLUMN status ENUM('pending','approved','rejected','replied') DEFAULT 'pending'");
            } catch (Exception $e) {
                // If already exists, ignore
            }
            
            // Update query with admin response
            $stmt = $db->prepare("
                UPDATE problem_reports 
                SET status = 'replied', admin_response = ?, admin_id = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$adminResponse, $admin['id'], $reportId]);
            
            // Send notification to student
            sendProblemReportNotification(
                $notificationService,
                $report['student_id'],
                'Response to Your Question',
                'Admin has responded to your question: "' . substr($report['problem_title'], 0, 50) . '..."',
                'problem_report'
            );
            
            send_json_response(['success' => true, 'message' => 'Response sent successfully']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
