<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

if (!isset($_FILES['passport_photo'])) {
    send_json_response(['success' => false, 'message' => 'No photo uploaded'], 400);
}

$photo = $_FILES['passport_photo'];
if ($photo['error'] !== UPLOAD_ERR_OK) {
    send_json_response(['success' => false, 'message' => 'Upload failed. Please try again.'], 400);
}

$allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
if (!in_array($photo['type'], $allowedTypes)) {
    send_json_response(['success' => false, 'message' => 'Only JPG and PNG images are allowed.'], 400);
}

if ($photo['size'] > 2 * 1024 * 1024) {
    send_json_response(['success' => false, 'message' => 'File size must be under 2MB.'], 400);
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    $studentId = (int)$tokenParts[0];
    $studentEmail = $tokenParts[1];

    $studentStmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $studentStmt->execute([$studentId, $studentEmail]);
    $student = $studentStmt->fetch();
    if (!$student) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    $uploadDir = __DIR__ . '/../../uploads/resume_photos/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
        $ext = $photo['type'] === 'image/png' ? 'png' : 'jpg';
    }

    $fileName = 'resume_' . $studentId . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . $fileName;

    if (!move_uploaded_file($photo['tmp_name'], $targetPath)) {
        send_json_response(['success' => false, 'message' => 'Failed to save photo'], 500);
    }

    // Build public URL relative to project root
    $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    $photoUrl = $basePath . '/../uploads/resume_photos/' . $fileName;
    $photoUrl = preg_replace('#/+#', '/', $photoUrl);

    // Ensure resume table exists and update photo
    $db->exec("
        CREATE TABLE IF NOT EXISTS student_resumes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            student_id INT UNSIGNED NOT NULL UNIQUE,
            full_name VARCHAR(255) NOT NULL,
            date_of_birth DATE NULL,
            contact_number VARCHAR(50) NULL,
            email VARCHAR(255) NOT NULL,
            home_town VARCHAR(150) NULL,
            current_town VARCHAR(150) NULL,
            specialization VARCHAR(255) NULL,
            photo_path VARCHAR(255) NULL,
            scholastics LONGTEXT NULL,
            achievements LONGTEXT NULL,
            elective_courses LONGTEXT NULL,
            work_experience LONGTEXT NULL,
            certifications LONGTEXT NULL,
            major_projects LONGTEXT NULL,
            extra_curricular LONGTEXT NULL,
            skills LONGTEXT NULL,
            interests LONGTEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    try {
        $colCheck = $db->query("SHOW COLUMNS FROM student_resumes LIKE 'photo_path'");
        if ($colCheck && $colCheck->rowCount() === 0) {
            $db->exec("ALTER TABLE student_resumes ADD COLUMN photo_path VARCHAR(255) NULL AFTER specialization");
        }
    } catch (Exception $e) {
        // ignore
    }

    $upsert = $db->prepare("
        INSERT INTO student_resumes (student_id, full_name, email, photo_path)
        VALUES (:student_id, :full_name, :email, :photo)
        ON DUPLICATE KEY UPDATE photo_path = VALUES(photo_path)
    ");
    $upsert->execute([
        ':student_id' => $studentId,
        ':full_name' => $student['name'],
        ':email' => $student['email'],
        ':photo' => $photoUrl
    ]);

    send_json_response([
        'success' => true,
        'message' => 'Photo uploaded successfully',
        'photo_path' => $photoUrl
    ]);

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

