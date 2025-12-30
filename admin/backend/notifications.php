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
        // Get admin notifications
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        
        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE (user_id = ? AND user_type = 'admin') OR (user_type = 'admin')
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$admin['id'], $limit]);
        $notifications = $stmt->fetchAll();
        
        // Get unread count
        $stmt = $db->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE (user_id = ? AND user_type = 'admin') OR (user_type = 'admin') AND is_read = FALSE");
        $stmt->execute([$admin['id']]);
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
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE id = ? AND ((user_id = ? AND user_type = 'admin') OR (user_type = 'admin'))");
            $stmt->execute([$notificationId, $admin['id']]);
            send_json_response(['success' => true, 'message' => 'Notification marked as read']);
        } elseif ($action === 'read_all') {
            // Mark all notifications as read
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE, read_at = NOW() WHERE ((user_id = ? AND user_type = 'admin') OR (user_type = 'admin')) AND is_read = FALSE");
            $stmt->execute([$admin['id']]);
            send_json_response(['success' => true, 'message' => 'All notifications marked as read']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>