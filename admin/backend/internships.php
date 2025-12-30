<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

function deleteExpiredInternships(PDO $db): void {
    try {
        $db->exec("DELETE FROM internships WHERE application_deadline < CURDATE()");
    } catch (Exception $e) {
        error_log('Internship cleanup failed: ' . $e->getMessage());
    }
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
    
    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    try {
        deleteExpiredInternships($db);
    } catch (Exception $e) {
        error_log("Error deleting expired internships: " . $e->getMessage());
    }
    
    // Check if internships table exists
    try {
        $checkStmt = $db->prepare("SHOW TABLES LIKE 'internships'");
        $checkStmt->execute();
        if ($checkStmt->rowCount() === 0) {
            send_json_response([
                'success' => true,
                'data' => [
                    'internships' => [],
                    'total' => 0
                ]
            ]);
        }
    } catch (Exception $e) {
        // Continue
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        $internshipId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($action === 'details') {
            try {
                // Get specific internship details
                $stmt = $db->prepare("
                    SELECT i.*, a.name as posted_by_admin
                    FROM internships i 
                    LEFT JOIN admin a ON i.posted_by_admin_id = a.id 
                    WHERE i.id = ?
                ");
                $stmt->execute([$internshipId]);
                $internship = $stmt->fetch();
                
                if ($internship) {
                    send_json_response([
                        'success' => true,
                        'data' => [
                            'internship' => $internship
                        ]
                    ]);
                } else {
                    send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
                }
            } catch (Exception $e) {
                send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
            }
        } else {
            try {
                // Get all internships (admin can see all, including expired ones)
                // But we'll add a status indicator for deadline
                $stmt = $db->prepare("
                    SELECT i.*, 
                           a.name as posted_by_admin,
                           CASE 
                               WHEN i.application_deadline < CURDATE() THEN 'expired'
                               WHEN i.current_applications >= i.max_applications THEN 'full'
                               WHEN i.start_date <= CURDATE() AND i.end_date >= CURDATE() THEN 'ongoing'
                               WHEN i.start_date > CURDATE() THEN 'upcoming'
                               ELSE 'active'
                           END as application_status
                    FROM internships i 
                    LEFT JOIN admin a ON i.posted_by_admin_id = a.id 
                    ORDER BY i.created_at DESC
                ");
                $stmt->execute();
                $internships = $stmt->fetchAll();
                
                send_json_response([
                    'success' => true,
                    'data' => [
                        'internships' => $internships,
                        'total' => count($internships)
                    ]
                ]);
            } catch (Exception $e) {
                error_log("Internships query error: " . $e->getMessage());
                send_json_response([
                    'success' => true,
                    'data' => [
                        'internships' => [],
                        'total' => 0
                    ]
                ]);
            }
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle internship actions (approve/reject)
        $internshipId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if (!$internshipId || !$action) {
            send_json_response(['success' => false, 'message' => 'Missing parameters'], 400);
        }
        
        // Get internship details first
        $stmt = $db->prepare("SELECT * FROM internships WHERE id = ?");
        $stmt->execute([$internshipId]);
        $internship = $stmt->fetch();
        
        if (!$internship) {
            send_json_response(['success' => false, 'message' => 'Internship not found'], 404);
        }
        
        if ($action === 'approve') {
            // Update status to active
            $stmt = $db->prepare("UPDATE internships SET status = 'active' WHERE id = ?");
            $stmt->execute([$internshipId]);
            
            // Send notification to company
            if ($internship['company_id']) {
                try {
                    // Ensure user_type column supports 'company'
                    try {
                        $db->exec("ALTER TABLE notifications MODIFY COLUMN user_type ENUM('student', 'admin', 'company') DEFAULT 'student'");
                    } catch (Exception $e) {
                        // Column might already support company or error - continue
                    }
                    
                    // Insert notification for company
                    $stmt = $db->prepare("
                        INSERT INTO notifications (user_id, user_type, title, message, action_type, priority, created_at)
                        VALUES (?, 'company', ?, ?, 'internship_approved', 'high', NOW())
                    ");
                    $stmt->execute([
                        $internship['company_id'],
                        'Internship Approved',
                        "Your internship '{$internship['title']}' has been approved and is now visible on the home page."
                    ]);
                } catch (Exception $e) {
                    error_log("Failed to send approval notification: " . $e->getMessage());
                }
            }
            
            send_json_response(['success' => true, 'message' => 'Internship approved successfully']);
        } elseif ($action === 'reject') {
            // Get rejection reason from request body
            $input = json_decode(file_get_contents('php://input'), true);
            $reason = isset($input['reason']) ? sanitize_input($input['reason']) : 'No reason provided';
            
            // Send notification to company BEFORE deletion
            if ($internship['company_id']) {
                try {
                    // Ensure user_type column supports 'company'
                    try {
                        $db->exec("ALTER TABLE notifications MODIFY COLUMN user_type ENUM('student', 'admin', 'company') DEFAULT 'student'");
                    } catch (Exception $e) {
                        // Column might already support company or error - continue
                    }
                    
                    // Insert notification for company with rejection reason
                    $stmt = $db->prepare("
                        INSERT INTO notifications (user_id, user_type, title, message, action_type, priority, created_at)
                        VALUES (?, 'company', ?, ?, 'internship_rejected', 'high', NOW())
                    ");
                    $stmt->execute([
                        $internship['company_id'],
                        'Internship Rejected',
                        "Your internship '{$internship['title']}' has been rejected. Reason: {$reason}"
                    ]);
                } catch (Exception $e) {
                    error_log("Failed to send rejection notification: " . $e->getMessage());
                }
            }
            
            // Delete internship from database so it is removed from both admin and company listings
            $stmt = $db->prepare("DELETE FROM internships WHERE id = ?");
            $stmt->execute([$internshipId]);
            
            send_json_response(['success' => true, 'message' => 'Internship rejected and deleted successfully.']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>