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

    // Verify student
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $student = $stmt->fetch();

    if (!$student) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Best-effort: ensure certificates table exists
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            registration_id INT NULL,
            organization_name VARCHAR(255) NULL,
            file_path VARCHAR(500) NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            INDEX idx_student_id (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    } catch (Exception $e) { /* ignore */ }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';

        if ($action === 'eligible') {
            // Check if student has an approved registration with end_date in the past
            $stmt = $db->prepare("SELECT id, organization_name, end_date FROM internship_registration_forms
                                  WHERE student_id = ? AND status = 'approved' AND end_date IS NOT NULL AND end_date < CURDATE()
                                  ORDER BY updated_at DESC LIMIT 1");
            $stmt->execute([$student['id']]);
            $reg = $stmt->fetch();

            if (!$reg) {
                send_json_response(['success' => true, 'data' => ['eligible' => false]]);
            }

            // Check if certificate already uploaded for this registration (optional if we had registration_id stored)
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM certificates WHERE student_id = ? AND registration_id = ?");
            $stmt->execute([$student['id'], $reg['id']]);
            $already = (int)($stmt->fetch()['total'] ?? 0) > 0;

            send_json_response([
                'success' => true,
                'data' => [
                    'eligible' => !$already,
                    'registration' => [
                        'id' => $reg['id'],
                        'organization_name' => $reg['organization_name'],
                        'end_date' => $reg['end_date']
                    ]
                ]
            ]);
        } else {
            // List certificates for this student
            $stmt = $db->prepare("SELECT * FROM certificates WHERE student_id = ? ORDER BY uploaded_at DESC");
            $stmt->execute([$student['id']]);
            $certs = $stmt->fetchAll();

            send_json_response(['success' => true, 'data' => ['certificates' => $certs]]);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Upload certificate: expect multipart/form-data with file field 'certificate'
        if (!isset($_GET['registration_id'])) {
            send_json_response(['success' => false, 'message' => 'registration_id required'], 400);
        }
        $registrationId = (int)$_GET['registration_id'];

        // Validate registration eligibility
        $stmt = $db->prepare("SELECT organization_name, end_date, status FROM internship_registration_forms WHERE id = ? AND student_id = ?");
        $stmt->execute([$registrationId, $student['id']]);
        $reg = $stmt->fetch();
        if (!$reg) {
            send_json_response(['success' => false, 'message' => 'Registration not found'], 404);
        }
        if ($reg['status'] !== 'approved' || empty($reg['end_date']) || strtotime($reg['end_date']) >= strtotime(date('Y-m-d'))) {
            send_json_response(['success' => false, 'message' => 'Not eligible to upload certificate yet'], 400);
        }

        if (!isset($_FILES['certificate']) || $_FILES['certificate']['error'] !== UPLOAD_ERR_OK) {
            send_json_response(['success' => false, 'message' => 'Certificate file is required'], 400);
        }

        // Ensure upload directory exists
        $uploadDir = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'certificates';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        // Save file
        $origName = basename($_FILES['certificate']['name']);
        $ext = pathinfo($origName, PATHINFO_EXTENSION);
        $safeName = 'cert_' . $student['id'] . '_' . $registrationId . '_' . time() . '.' . $ext;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($_FILES['certificate']['tmp_name'], $targetPath)) {
            send_json_response(['success' => false, 'message' => 'Failed to save file'], 500);
        }

        // Store record
        $relPath = 'uploads/certificates/' . $safeName;
        $stmt = $db->prepare("INSERT INTO certificates (student_id, registration_id, organization_name, file_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$student['id'], $registrationId, $reg['organization_name'], $relPath]);

        send_json_response(['success' => true, 'message' => 'Certificate uploaded successfully', 'data' => ['file_path' => $relPath]]);
    }
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
