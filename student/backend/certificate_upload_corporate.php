<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

function ensureCorporateTables(PDO $db): void {
    static $ensured = false;
    if ($ensured) { return; }

    $db->exec("CREATE TABLE IF NOT EXISTS internship_registration_forms_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        cms_id VARCHAR(50) NOT NULL,
        contact_number VARCHAR(20),
        program VARCHAR(100),
        semester VARCHAR(20),
        majors VARCHAR(100),
        enrolled_course ENUM('yes', 'no') DEFAULT 'no',
        organization_name VARCHAR(255),
        contact_person_name VARCHAR(255),
        contact_person_designation VARCHAR(255),
        contact_person_number VARCHAR(20),
        contact_person_email VARCHAR(255),
        office_address TEXT,
        office_telephone VARCHAR(20),
        start_date DATE NULL,
        end_date DATE NULL,
        reference_type VARCHAR(100) NULL,
        number_of_internship INT NULL,
        campus VARCHAR(50) NULL,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        can_change_registration BOOLEAN DEFAULT FALSE,
        change_requested BOOLEAN DEFAULT FALSE,
        feedback_sent BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_status (status),
        INDEX idx_dates (start_date, end_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS student_certificates_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        registration_id INT NOT NULL,
        certificate_type VARCHAR(50) DEFAULT 'completion',
        file_name VARCHAR(255),
        file_path VARCHAR(500),
        file_size INT,
        file_type VARCHAR(100),
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        admin_notes TEXT NULL,
        reviewed_by INT NULL,
        reviewed_at TIMESTAMP NULL,
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_registration_id (registration_id),
        INDEX idx_status (status),
        INDEX idx_upload_date (upload_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS completed_corporate_internships (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        registration_id INT NOT NULL,
        company_name VARCHAR(255),
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        number_of_internship INT NULL,
        completion_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
        INDEX idx_student_id (student_id),
        INDEX idx_registration_id (registration_id),
        INDEX idx_completion_date (completion_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    try { $db->exec("ALTER TABLE completed_corporate_internships ADD COLUMN number_of_internship INT NULL"); } catch (Exception $e) {}

    $ensured = true;
}

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    ensureCorporateTables($db);

    // Decode token
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) { http_response_code(401); echo json_encode(['success' => false, 'message' => 'Invalid token format']); exit; }
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];

    // Verify student
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $student = $stmt->fetch();
    if (!$student) { http_response_code(401); echo json_encode(['success' => false, 'message' => 'Invalid token']); exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        if ($action === 'list') {
            $query = "
                SELECT 
                    irf.id as registration_id,
                    irf.student_id,
                    irf.organization_name as company_name,
                    irf.start_date,
                    irf.end_date,
                    irf.number_of_internship,
                    s.name as student_name,
                    s.cms_id,
                    sc.id as certificate_id,
                    sc.status as certificate_status,
                    sc.file_name,
                    sc.upload_date,
                    sc.admin_notes
                FROM internship_registration_forms_corporate irf
                JOIN students s ON irf.student_id = s.id
                LEFT JOIN student_certificates_corporate sc ON irf.id = sc.registration_id
                WHERE irf.student_id = ? AND irf.status = 'approved' AND irf.end_date IS NOT NULL AND irf.end_date <= CURDATE()
                ORDER BY irf.end_date DESC, sc.upload_date DESC
            ";
            $stmt = $db->prepare($query);
            $stmt->execute([$student['id']]);
            $internships = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => ['internships' => $internships]]);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        if ($action === 'upload') {
            $registrationId = $_POST['registration_id'] ?? null;
            $certificateType = $_POST['certificate_type'] ?? 'completion';
            if (!$registrationId) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'Registration ID is required']); exit; }

            // Validate registration
            $stmt = $db->prepare("SELECT irf.* FROM internship_registration_forms_corporate irf WHERE irf.id = ? AND irf.student_id = ? AND irf.status = 'approved' AND irf.end_date IS NOT NULL AND irf.end_date <= CURDATE()");
            $stmt->execute([$registrationId, $student['id']]);
            $registration = $stmt->fetch();
            if (!$registration) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'Invalid registration or internship not ended']); exit; }
            
            $numberOfInternship = $registration['number_of_internship'] ?? null;

            if (!isset($_FILES['certificate']) || $_FILES['certificate']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400); echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']); exit;
            }

            $file = $_FILES['certificate'];
            $allowedTypes = ['application/pdf'];
            $fileType = mime_content_type($file['tmp_name']);
            if (!in_array($fileType, $allowedTypes)) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF files are allowed.']); exit; }
            if ($file['size'] > 5 * 1024 * 1024) { http_response_code(400); echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 5MB allowed.']); exit; }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = 'certificate_corporate_' . $student['id'] . '_' . $registrationId . '_' . time() . '.' . $extension;
            $uploadDirFs = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'certificates' . DIRECTORY_SEPARATOR;
            if (!is_dir($uploadDirFs)) { @mkdir($uploadDirFs, 0775, true); }
            $filePathFs = $uploadDirFs . $fileName;
            $filePathRel = 'uploads/certificates/' . $fileName;
            if (!move_uploaded_file($file['tmp_name'], $filePathFs)) { http_response_code(500); echo json_encode(['success' => false, 'message' => 'Failed to save file']); exit; }

            // Upsert or insert based on existing status
            $checkStmt = $db->prepare("SELECT id, status FROM student_certificates_corporate WHERE registration_id = ?");
            $checkStmt->execute([$registrationId]);
            $existingCertificate = $checkStmt->fetch();
            if ($existingCertificate && $existingCertificate['status'] === 'rejected') {
                $updateStmt = $db->prepare("UPDATE student_certificates_corporate SET certificate_type=?, file_name=?, file_path=?, file_size=?, file_type=?, upload_date=NOW(), status='pending', admin_notes=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE registration_id = ?");
                $updateStmt->execute([$certificateType, $fileName, $filePathRel, $file['size'], $fileType, $registrationId]);
            } elseif ($existingCertificate) {
                http_response_code(400); echo json_encode(['success' => false, 'message' => 'Certificate already exists for this internship']); exit;
            } else {
                $insertStmt = $db->prepare("INSERT INTO student_certificates_corporate (student_id, registration_id, certificate_type, file_name, file_path, file_size, file_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                $insertStmt->execute([$student['id'], $registrationId, $certificateType, $fileName, $filePathRel, $file['size'], $fileType]);
            }

            // Mark internship as completed immediately on upload (as requested)
            $cmpStmt = $db->prepare("SELECT organization_name, start_date, end_date, number_of_internship FROM internship_registration_forms_corporate WHERE id = ?");
            $cmpStmt->execute([$registrationId]);
            $regInfo = $cmpStmt->fetch();
            if ($regInfo) {
                // Avoid duplicate completion rows
                $existsCmp = $db->prepare("SELECT id FROM completed_corporate_internships WHERE student_id = ? AND registration_id = ? LIMIT 1");
                $existsCmp->execute([$student['id'], $registrationId]);
                if (!$existsCmp->fetch()) {
                    $insCmp = $db->prepare("INSERT INTO completed_corporate_internships (student_id, registration_id, company_name, start_date, end_date, number_of_internship, completion_date, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())");
                    $insCmp->execute([$student['id'], $registrationId, $regInfo['organization_name'], $regInfo['start_date'], $regInfo['end_date'], $regInfo['number_of_internship'] ?? null]);
                }
            }

            $message = 'Certificate uploaded successfully';
            if ($numberOfInternship) {
                $message .= ' for internship number ' . $numberOfInternship;
            }
            
            echo json_encode(['success' => true, 'message' => $message, 'data' => ['file_name' => $fileName, 'file_size' => $file['size'], 'file_type' => $fileType, 'number_of_internship' => $numberOfInternship]]);
        }
    } else { http_response_code(405); echo json_encode(['success' => false, 'message' => 'Method not allowed']); }
} catch (Exception $e) { http_response_code(500); echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]); }
?>


