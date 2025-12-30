<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Extract bearer token via shared helper
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Decode token to get student
    $tokenData = base64_decode($token);
    $parts = explode('|', $tokenData);
    if (count($parts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    $studentId = $parts[0];
    $studentEmail = $parts[1];

    // Verify student
    $stmt = $db->prepare('SELECT * FROM students WHERE id = ? AND email = ?');
    $stmt->execute([$studentId, $studentEmail]);
    $student = $stmt->fetch();
    if (!$student) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Filters
    $status = isset($_GET['status']) ? $_GET['status'] : 'approved'; // approved|pending|all
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $safeLimit = max(1, min(200, $limit));

    $query = "
        SELECT r.*, i.title AS internship_title, c.company_name
        FROM reviews r
        JOIN internships i ON r.internship_id = i.id
        JOIN companies c ON i.company_id = c.id
        WHERE r.student_id = ?
    ";
    $params = [$student['id']];

    if ($status !== 'all') {
        if ($status === 'approved') {
            $query .= ' AND r.is_approved = 1';
        } elseif ($status === 'pending') {
            $query .= ' AND r.is_approved = 0';
        }
    }

    $query .= " ORDER BY r.created_at DESC LIMIT $safeLimit";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll();

    send_json_response([
        'success' => true,
        'data' => [
            'reviews' => $reviews,
            'total' => count($reviews)
        ]
    ]);

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>


