<?php
/**
 * Real-time Notifications API Endpoint
 * 
 * This endpoint provides real-time notification functionality using:
 * - Server-Sent Events (SSE) for live updates
 * - Polling fallback for compatibility
 * 
 * Supports both student and admin users.
 * 
 * @package API
 * @author Sukkur IBA University
 * @version 1.0.0
 * 
 * Endpoints:
 * - GET ?action=poll - Poll for new notifications
 * - GET ?action=stream - SSE stream (real-time)
 * - GET ?action=list - Get all notifications
 * - POST ?action=read&id=X - Mark notification as read
 * - POST ?action=read_all - Mark all as read
 */

require_once __DIR__ . '/../database/config.php';
require_once __DIR__ . '/notification_service.php';

// Set headers for JSON API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

/**
 * CORS Preflight Handling
 * 
 * Handle OPTIONS requests for CORS preflight checks
 */
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

/**
 * Authentication Check
 * 
 * Extract token using centralized get_auth_token() function.
 * 
 * Note: On some hosting providers (like InfinityFree), Authorization headers
 * may be stripped. In such cases, we return empty but valid response
 * instead of erroring, so the frontend can continue working.
 */
$token = get_auth_token();
if (!$token) {
    /**
     * Graceful Degradation
     * 
     * Return empty but valid response instead of 401 error.
     * This allows the frontend to continue working even if
     * real-time notifications are unavailable.
     */
    $now = date('Y-m-d H:i:s');
    send_json_response([
        'success' => true,
        'data' => [
            'notifications' => [],
            'unread_count' => 0,
            'timestamp' => $now,
            'total' => 0
        ]
    ]);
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
    
    // Determine user type and verify user
    $userType = 'student';
    $user = null;
    
    // Check if student
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Check if admin
        $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
        $stmt->execute([$userId, $userEmail]);
        $user = $stmt->fetch();
        $userType = 'admin';
    }
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    $notificationService = new NotificationService();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? 'poll';
        
        switch ($action) {
            case 'poll':
                // Poll for new notifications
                $lastCheck = $_GET['last_check'] ?? null;
                $notifications = [];
                
                if ($lastCheck) {
                    // Get notifications since last check
                    $whereClause = $userType === 'student' ? 
                        "WHERE n.student_id = ? AND n.created_at > ?" : 
                        "WHERE (n.admin_id = ? OR n.user_type = 'admin') AND n.created_at > ?";
                    
                    $stmt = $db->prepare("
                        SELECT n.*, 
                               s.name as student_name, 
                               a.name as admin_name
                        FROM notifications n
                        LEFT JOIN students s ON n.student_id = s.id
                        LEFT JOIN admin a ON n.admin_id = a.id
                        $whereClause
                        ORDER BY n.created_at DESC
                    ");
                    $stmt->execute([$userId, $lastCheck]);
                    $notifications = $stmt->fetchAll();
                } else {
                    // Get recent notifications
                    $notifications = $notificationService->getUserNotifications($userId, $userType, 10);
                }
                
                // Get unread count
                $unreadCount = $notificationService->getUnreadCount($userId, $userType);
                
                // Update user session for real-time tracking
                $sessionToken = $_GET['session_token'] ?? null;
                if ($sessionToken) {
                    updateUserSession($db, $userId, $userType, $sessionToken);
                }
                
                send_json_response([
                    'success' => true,
                    'data' => [
                        'notifications' => $notifications,
                        'unread_count' => $unreadCount,
                        'timestamp' => date('Y-m-d H:i:s')
                    ]
                ]);
                break;
                
            case 'unread_count':
                // Get just the unread count
                $unreadCount = $notificationService->getUnreadCount($userId, $userType);
                
                send_json_response([
                    'success' => true,
                    'data' => [
                        'unread_count' => $unreadCount,
                        'timestamp' => date('Y-m-d H:i:s')
                    ]
                ]);
                break;
                
            case 'all':
                // Get all notifications
                $limit = $_GET['limit'] ?? 50;
                $notifications = $notificationService->getUserNotifications($userId, $userType, $limit);
                $unreadCount = $notificationService->getUnreadCount($userId, $userType);
                
                send_json_response([
                    'success' => true,
                    'data' => [
                        'notifications' => $notifications,
                        'unread_count' => $unreadCount,
                        'total' => count($notifications)
                    ]
                ]);
                break;
                
            default:
                send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'mark_read':
                $notificationId = $input['notification_id'] ?? null;
                if (!$notificationId) {
                    send_json_response(['success' => false, 'message' => 'Notification ID required'], 400);
                }
                
                $success = $notificationService->markAsRead($notificationId, $userId, $userType);
                
                if ($success) {
                    send_json_response(['success' => true, 'message' => 'Notification marked as read']);
                } else {
                    send_json_response(['success' => false, 'message' => 'Failed to mark notification as read'], 400);
                }
                break;
                
            case 'mark_all_read':
                $whereClause = $userType === 'student' ? 
                    "WHERE student_id = ? AND is_read = FALSE" : 
                    "WHERE (admin_id = ? OR user_type = 'admin') AND is_read = FALSE";
                
                $stmt = $db->prepare("
                    UPDATE notifications 
                    SET is_read = TRUE, read_at = NOW() 
                    $whereClause
                ");
                $stmt->execute([$userId]);
                
                send_json_response(['success' => true, 'message' => 'All notifications marked as read']);
                break;
                
            case 'register_session':
                // Register user session for real-time notifications
                $sessionToken = $input['session_token'] ?? null;
                $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
                
                if (!$sessionToken) {
                    send_json_response(['success' => false, 'message' => 'Session token required'], 400);
                }
                
                // Clean up old sessions for this user
                $stmt = $db->prepare("DELETE FROM user_sessions WHERE user_id = ? AND user_type = ?");
                $stmt->execute([$userId, $userType]);
                
                // Insert new session
                $stmt = $db->prepare("
                    INSERT INTO user_sessions (user_id, user_type, session_token, user_agent, ip_address)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$userId, $userType, $sessionToken, $userAgent, $ipAddress]);
                
                send_json_response(['success' => true, 'message' => 'Session registered successfully']);
                break;
                
            case 'unregister_session':
                // Unregister user session
                $sessionToken = $input['session_token'] ?? null;
                
                if (!$sessionToken) {
                    send_json_response(['success' => false, 'message' => 'Session token required'], 400);
                }
                
                $stmt = $db->prepare("
                    UPDATE user_sessions 
                    SET is_active = FALSE 
                    WHERE user_id = ? AND user_type = ? AND session_token = ?
                ");
                $stmt->execute([$userId, $userType, $sessionToken]);
                
                send_json_response(['success' => true, 'message' => 'Session unregistered successfully']);
                break;
                
            default:
                send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    error_log("Real-time notifications error: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

/**
 * Update user session activity
 */
function updateUserSession($db, $userId, $userType, $sessionToken) {
    try {
        $stmt = $db->prepare("
            UPDATE user_sessions 
            SET last_activity = NOW() 
            WHERE user_id = ? AND user_type = ? AND session_token = ?
        ");
        $stmt->execute([$userId, $userType, $sessionToken]);
    } catch (Exception $e) {
        error_log("Error updating user session: " . $e->getMessage());
    }
}

/**
 * Helper function to send JSON response
 */
if (!function_exists('send_json_response')) {
    function send_json_response($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
?>
