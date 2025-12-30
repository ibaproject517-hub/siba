<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) { send_json_response(['success' => false, 'message' => 'Token required'], 401); }

try {
    $database = new Database();
    $db = $database->getConnection();

    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) { send_json_response(['success' => false, 'message' => 'Invalid token format'], 401); }
    $userId = $tokenParts[0]; $userEmail = $tokenParts[1];

    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $student = $stmt->fetch();
    if (!$student) { send_json_response(['success' => false, 'message' => 'Invalid token'], 401); }

    // Ensure tables exist
    $db->exec("CREATE TABLE IF NOT EXISTS internship_registration_forms_corporate LIKE internship_registration_forms_corporate");
    $db->exec("CREATE TABLE IF NOT EXISTS student_certificates_corporate LIKE student_certificates_corporate");

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';
        if ($action === 'eligible') {
            // Latest approved corporate registration ended already
            $stmt = $db->prepare("SELECT id, organization_name, end_date FROM internship_registration_forms_corporate WHERE student_id = ? AND status = 'approved' AND end_date IS NOT NULL AND end_date < CURDATE() ORDER BY updated_at DESC LIMIT 1");
            $stmt->execute([$student['id']]);
            $reg = $stmt->fetch();
            if (!$reg) { send_json_response(['success' => true, 'data' => ['eligible' => false]]); }

            $stmt = $db->prepare("SELECT COUNT(*) as total FROM student_certificates_corporate WHERE student_id = ? AND registration_id = ?");
            $stmt->execute([$student['id'], $reg['id']]);
            $already = (int)($stmt->fetch()['total'] ?? 0) > 0;

            send_json_response(['success' => true, 'data' => ['eligible' => !$already, 'registration' => ['id' => $reg['id'], 'organization_name' => $reg['organization_name'], 'end_date' => $reg['end_date']]]]);
        } else {
            $stmt = $db->prepare("SELECT * FROM student_certificates_corporate WHERE student_id = ? ORDER BY upload_date DESC");
            $stmt->execute([$student['id']]);
            $certs = $stmt->fetchAll();
            send_json_response(['success' => true, 'data' => ['certificates' => $certs]]);
        }
    } else {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>


