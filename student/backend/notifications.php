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
        // Get student notifications
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE student_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$user['id'], $limit]);
        $notifications = $stmt->fetchAll();
        
        // Get unread count
        $stmt = $db->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE student_id = ? AND is_read = FALSE");
        $stmt->execute([$user['id']]);
        $unreadCount = $stmt->fetch()['unread_count'];
        
        send_json_response([
            'success' => true,
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
                'total' => count($notifications)
            ]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle notification actions (mark as read)
        $notificationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if ($action === 'read' && $notificationId) {
            // Mark notification as read
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE id = ? AND student_id = ?");
            $stmt->execute([$notificationId, $user['id']]);
            send_json_response(['success' => true, 'message' => 'Notification marked as read']);
        } elseif ($action === 'read_all') {
            // Mark all notifications as read
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE student_id = ? AND is_read = FALSE");
            $stmt->execute([$user['id']]);
            send_json_response(['success' => true, 'message' => 'All notifications marked as read']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
