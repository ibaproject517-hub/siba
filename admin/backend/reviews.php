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
        $reviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
        
        if ($action === 'details' && $reviewId) {
            // Get specific review details
            $stmt = $db->prepare("
                SELECT r.*, s.name as student_name, i.title as internship_title, c.company_name
                FROM reviews r 
                JOIN students s ON r.student_id = s.id 
                JOIN internships i ON r.internship_id = i.id 
                JOIN companies c ON i.company_id = c.id 
                WHERE r.id = ?
            ");
            $stmt->execute([$reviewId]);
            $review = $stmt->fetch();
            
            if ($review) {
                send_json_response([
                    'success' => true,
                    'data' => [
                        'review' => $review
                    ]
                ]);
            } else {
                send_json_response(['success' => false, 'message' => 'Review not found'], 404);
            }
        } else {
            // Get all reviews with filters
            $whereClause = '';
            $params = [];
            
            if ($filter === 'pending') {
                $whereClause = 'WHERE r.is_approved = 0';
            } elseif ($filter === 'approved') {
                $whereClause = 'WHERE r.is_approved = 1';
            }
            
            $stmt = $db->prepare("
                SELECT r.*, s.name as student_name, i.title as internship_title, c.company_name
                FROM reviews r 
                JOIN students s ON r.student_id = s.id 
                JOIN internships i ON r.internship_id = i.id 
                JOIN companies c ON i.company_id = c.id 
                $whereClause
                ORDER BY r.created_at DESC
            ");
            $stmt->execute($params);
            $reviews = $stmt->fetchAll();
            
            send_json_response([
                'success' => true,
                'data' => [
                    'reviews' => $reviews,
                    'total' => count($reviews)
                ]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle review actions (approve/reject)
        $reviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if (!$reviewId || !$action) {
            send_json_response(['success' => false, 'message' => 'Missing parameters'], 400);
        }
        
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE reviews SET is_approved = 1, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$reviewId]);
            send_json_response(['success' => true, 'message' => 'Review approved successfully']);
        } elseif ($action === 'reject') {
            $stmt = $db->prepare("UPDATE reviews SET is_approved = 0, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$reviewId]);
            send_json_response(['success' => true, 'message' => 'Review rejected successfully']);
        } else {
            send_json_response(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>