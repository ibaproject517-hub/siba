<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Decode token to get admin ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);

    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
        exit;
    }

    $adminId = $tokenParts[0];
    $adminEmail = $tokenParts[1];

    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$adminId, $adminEmail]);
    $admin = $stmt->fetch();

    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
        exit;
    }

    $type = $_GET['type'] ?? '';

    if ($type === 'majors') {
        // Get distinct majors from students table
        try {
            $stmt = $db->query("SELECT DISTINCT major FROM students WHERE major IS NOT NULL AND major != '' ORDER BY major");
            $majors = $stmt->fetchAll(PDO::FETCH_COLUMN);
            send_json_response([
                'success' => true,
                'data' => ['majors' => $majors ? $majors : []]
            ]);
        } catch (Exception $e) {
            error_log("Filter options majors error: " . $e->getMessage());
            send_json_response([
                'success' => true,
                'data' => ['majors' => []]
            ]);
        }
    } elseif ($type === 'programs') {
        // Get distinct programs from students table
        try {
            $stmt = $db->query("SELECT DISTINCT degree_program FROM students WHERE degree_program IS NOT NULL AND degree_program != '' ORDER BY degree_program");
            $programs = $stmt->fetchAll(PDO::FETCH_COLUMN);
            send_json_response([
                'success' => true,
                'data' => ['programs' => $programs ? $programs : []]
            ]);
        } catch (Exception $e) {
            error_log("Filter options programs error: " . $e->getMessage());
            send_json_response([
                'success' => true,
                'data' => ['programs' => []]
            ]);
        }
    } else {
        send_json_response(['success' => false, 'message' => 'Invalid type parameter'], 400);
    }

} catch (Exception $e) {
    error_log("Filter options error: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Server error'], 500);
}

