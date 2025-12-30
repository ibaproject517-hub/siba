<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Auth-Token');

function cleanupZeroId(PDO $db, string $table): void {
    try {
        $db->exec("DELETE FROM `{$table}` WHERE `id` = 0");
    } catch (Exception $e) {
        error_log("certificate_upload.php: cleanupZeroId delete failed for {$table}: " . $e->getMessage());
    }

    try {
        $stmt = $db->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM `{$table}`");
        $nextId = (int)($stmt ? $stmt->fetchColumn() : 1);
        if ($nextId < 1) {
            $nextId = 1;
        }
        $db->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId}");
    } catch (Exception $e) {
        error_log("certificate_upload.php: cleanupZeroId auto_increment failed for {$table}: " . $e->getMessage());
    }
}

function ensureStudentCertificatesSchema(PDO $db): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }

    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS student_certificates (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                student_id INT NOT NULL,
                registration_id INT NOT NULL,
                certificate_type VARCHAR(50) DEFAULT 'completion',
                file_name VARCHAR(255) NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                file_size INT DEFAULT NULL,
                file_type VARCHAR(50) DEFAULT NULL,
                status ENUM('pending','approved','rejected') DEFAULT 'pending',
                upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                reviewed_by INT DEFAULT NULL,
                reviewed_at TIMESTAMP NULL,
                admin_notes TEXT DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_registration (registration_id),
                KEY idx_student_id (student_id),
                CONSTRAINT fk_student_cert_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                CONSTRAINT fk_student_cert_registration FOREIGN KEY (registration_id) REFERENCES internship_registration_forms(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log("certificate_upload.php: ensure table failed: " . $e->getMessage());
    }

    try {
        $db->exec("ALTER TABLE student_certificates MODIFY COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT");
    } catch (Exception $e) {
        error_log("certificate_upload.php: enforce AUTO_INCREMENT failed: " . $e->getMessage());
    }

    cleanupZeroId($db, 'student_certificates');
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
    ensureStudentCertificatesSchema($db);

    // Decode token to get user ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);

    if (count($tokenParts) < 2) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid token format']);
        exit;
    }

    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];

    // Verify student
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $student = $stmt->fetch();

    if (!$student) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid token']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';

        if ($action === 'list') {
            // Get student's ended internships that need certificates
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
                    sc.upload_date
                FROM internship_registration_forms irf
                JOIN students s ON irf.student_id = s.id
                LEFT JOIN student_certificates sc ON irf.id = sc.registration_id
                WHERE irf.student_id = ? 
                AND irf.status = 'approved' 
                AND irf.end_date IS NOT NULL 
                AND irf.end_date <= CURDATE()
                ORDER BY irf.end_date DESC
            ";
            
            $stmt = $db->prepare($query);
            $stmt->execute([$student['id']]);
            $internships = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => ['internships' => $internships]
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        
        if ($action === 'upload') {
            $registrationId = $_POST['registration_id'] ?? null;
            $certificateType = $_POST['certificate_type'] ?? 'completion';
            
            if (!$registrationId) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Registration ID is required']);
                exit;
            }
            
            // Verify the registration belongs to the student and has ended
            $stmt = $db->prepare("
                SELECT irf.* FROM internship_registration_forms irf 
                WHERE irf.id = ? AND irf.student_id = ? AND irf.status = 'approved' 
                AND irf.end_date IS NOT NULL AND irf.end_date <= CURDATE()
            ");
            $stmt->execute([$registrationId, $student['id']]);
            $registration = $stmt->fetch();
            
            if (!$registration) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid registration or internship not ended']);
                exit;
            }
            
            $numberOfInternship = $registration['number_of_internship'] ?? null;
            
            // Check if file was uploaded
            if (!isset($_FILES['certificate']) || $_FILES['certificate']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
                exit;
            }
            
            $file = $_FILES['certificate'];
            
            // Validate file type (PDF only as requested)
            $allowedTypes = ['application/pdf'];
            $fileType = mime_content_type($file['tmp_name']);
            
            if (!in_array($fileType, $allowedTypes)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF files are allowed.']);
                exit;
            }
            
            // Validate file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'File size too large. Maximum 5MB allowed.']);
                exit;
            }
            
            // Generate unique filename and compute filesystem + web paths
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = 'certificate_' . $student['id'] . '_' . $registrationId . '_' . time() . '.' . $extension;
            $uploadDirFs = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'certificates' . DIRECTORY_SEPARATOR;
            if (!is_dir($uploadDirFs)) {
                @mkdir($uploadDirFs, 0775, true);
            }
            $filePathFs = $uploadDirFs . $fileName; // filesystem path for move
            $filePathRel = 'uploads/certificates/' . $fileName; // web-relative path to store in DB
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filePathFs)) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to save file']);
                exit;
            }
            
            // Check if certificate already exists and its status
            $checkStmt = $db->prepare("SELECT id, status FROM student_certificates WHERE registration_id = ?");
            $checkStmt->execute([$registrationId]);
            $existingCertificate = $checkStmt->fetch();
            
            if ($existingCertificate) {
                // Check if existing certificate is rejected - allow re-upload
                if ($existingCertificate['status'] === 'rejected') {
                    // Update existing rejected certificate
                    $updateStmt = $db->prepare("
                        UPDATE student_certificates 
                        SET certificate_type = ?, file_name = ?, file_path = ?, file_size = ?, file_type = ?, 
                            upload_date = NOW(), status = 'pending', admin_notes = NULL, reviewed_by = NULL, reviewed_at = NULL
                        WHERE registration_id = ?
                    ");
                    $updateStmt->execute([
                        $certificateType,
                        $fileName,
                        $filePathRel,
                        $file['size'],
                        $fileType,
                        $registrationId
                    ]);
                } else {
                    // Certificate already exists and is not rejected (approved or pending)
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Certificate already exists for this internship']);
                    exit;
                }
            } else {
                // Insert new certificate
                $insertStmt = $db->prepare("
                    INSERT INTO student_certificates (
                        student_id, registration_id, certificate_type, file_name, file_path, 
                        file_size, file_type, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $insertStmt->execute([
                    $student['id'],
                    $registrationId,
                    $certificateType,
                    $fileName,
                    $filePathRel,
                    $file['size'],
                    $fileType
                ]);
            }
            
            $message = 'Certificate uploaded successfully';
            if ($numberOfInternship) {
                $message .= ' for internship number ' . $numberOfInternship;
            }
            
            echo json_encode([
                'success' => true,
                'message' => $message,
                'data' => [
                    'file_name' => $fileName,
                    'file_size' => $file['size'],
                    'file_type' => $fileType,
                    'number_of_internship' => $numberOfInternship
                ]
            ]);
        }
        
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
