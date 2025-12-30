<?php
/**
 * Diagnostic script to check feedback request status and token validation
 */

require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Connection failed");
    }
    
    $token = $_GET['token'] ?? '';
    
    if ($token) {
        // Check specific token
        $stmt = $conn->prepare("
            SELECT 
                sfr.*,
                s.name as student_name,
                irf.organization_name as company_name
            FROM supervisor_feedback_requests sfr
            LEFT JOIN students s ON sfr.student_id = s.id
            LEFT JOIN internship_registration_forms irf ON sfr.registration_id = irf.id
            WHERE sfr.unique_token = ?
        ");
        $stmt->execute([$token]);
        $request = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'token' => $token,
            'request' => $request,
            'token_found' => $request !== false,
            'status' => $request['status'] ?? 'not found',
            'expires_at' => $request['expires_at'] ?? null,
            'is_expired' => $request && $request['expires_at'] && strtotime($request['expires_at']) < time()
        ], JSON_PRETTY_PRINT);
    } else {
        // Show all recent requests
        $stmt = $conn->query("
            SELECT 
                sfr.id,
                sfr.registration_id,
                sfr.status,
                sfr.sent_at,
                sfr.expires_at,
                sfr.form_type,
                s.name as student_name,
                sfr.supervisor_email,
                sfr.unique_token
            FROM supervisor_feedback_requests sfr
            LEFT JOIN students s ON sfr.student_id = s.id
            ORDER BY sfr.created_at DESC
            LIMIT 10
        ");
        $requests = $stmt->fetchAll();
        
        // Count by status
        $statusCounts = $conn->query("
            SELECT status, COUNT(*) as cnt 
            FROM supervisor_feedback_requests 
            GROUP BY status
        ")->fetchAll();
        
        echo json_encode([
            'success' => true,
            'recent_requests' => $requests,
            'status_counts' => $statusCounts
        ], JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

