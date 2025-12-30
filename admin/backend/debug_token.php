<?php
/**
 * Diagnostic script to check token status
 */

require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');

$token = $_GET['token'] ?? '';

if (empty($token)) {
    echo json_encode(['error' => 'Token parameter required']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check social table
    $stmt = $db->prepare("SELECT * FROM supervisor_feedback_requests WHERE unique_token = ?");
    $stmt->execute([$token]);
    $socialRequest = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check corporate table
    $stmt2 = $db->prepare("SELECT * FROM supervisor_feedback_requests_corporate WHERE unique_token = ?");
    $stmt2->execute([$token]);
    $corpRequest = $stmt2->fetch(PDO::FETCH_ASSOC);
    
    $result = [
        'token' => substr($token, 0, 20) . '...',
        'found_in_social' => $socialRequest !== false,
        'found_in_corporate' => $corpRequest !== false,
        'social_request' => $socialRequest,
        'corporate_request' => $corpRequest
    ];
    
    if ($socialRequest) {
        // Check student
        $studentStmt = $db->prepare("SELECT name, cms_id FROM students WHERE id = ?");
        $studentStmt->execute([$socialRequest['student_id']]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        $result['student'] = $student;
        
        // Check registration
        $regStmt = $db->prepare("SELECT organization_name, program, majors FROM internship_registration_forms WHERE id = ?");
        $regStmt->execute([$socialRequest['registration_id']]);
        $registration = $regStmt->fetch(PDO::FETCH_ASSOC);
        $result['registration'] = $registration;
        
        // Check if response exists
        $responseStmt = $db->prepare("SELECT id FROM supervisor_feedback_responses WHERE request_id = ?");
        $responseStmt->execute([$socialRequest['id']]);
        $response = $responseStmt->fetch(PDO::FETCH_ASSOC);
        $result['has_response'] = $response !== false;
        
        // Check expiration
        $isExpired = false;
        if ($socialRequest['expires_at']) {
            $expiresTimestamp = strtotime($socialRequest['expires_at']);
            $isExpired = $expiresTimestamp !== false && $expiresTimestamp < time();
        }
        $result['is_expired'] = $isExpired;
        $result['expires_at'] = $socialRequest['expires_at'];
        $result['current_time'] = date('Y-m-d H:i:s');
        
        // Status check
        $result['status_valid'] = in_array($socialRequest['status'], ['sent', 'pending']);
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>

