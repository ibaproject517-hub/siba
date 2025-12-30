<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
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
if (!$token) { send_json_response(['success' => false, 'message' => 'Token required'], 401); }

try {
    $database = new Database();
    $db = $database->getConnection();
    ensureCorporateTables($db);

    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    if (count($tokenParts) < 2) { send_json_response(['success' => false, 'message' => 'Invalid token format'], 401); }
    $userId = $tokenParts[0]; $userEmail = $tokenParts[1];

    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    if (!$user) { send_json_response(['success' => false, 'message' => 'Invalid token'], 401); }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Completed derived from explicit completion table (primary)
        $stmt1 = $db->prepare("SELECT company_name, start_date, end_date, number_of_internship, completion_date FROM completed_corporate_internships WHERE student_id = ? ORDER BY completion_date DESC");
        $stmt1->execute([$user['id']]);
        $completedRows = $stmt1->fetchAll();

        $mappedCompleted = array_map(function($row) {
            return [
                'id' => null,
                'student_id' => null,
                'internship_id' => null,
                'company_id' => null,
                'start_date' => $row['start_date'] ?? null,
                'end_date' => $row['end_date'] ?? null,
                'final_grade' => null,
                'supervisor_name' => null,
                'supervisor_email' => null,
                'supervisor_phone' => null,
                'completion_certificate' => null,
                'final_report' => null,
                'status' => 'completed',
                'completion_date' => $row['completion_date'] ?? null,
                'created_at' => $row['completion_date'] ?? null,
                'updated_at' => $row['completion_date'] ?? null,
                'internship_title' => 'Corporate Internship at ' . ($row['company_name'] ?? 'Company'),
                'company_name' => $row['company_name'] ?? 'Company',
                'company_email' => null,
                'source' => 'completion_table',
                'number_of_internship' => $row['number_of_internship'] ?? null,
            ];
        }, $completedRows ?: []);

        // Also keep backward-compat with approved certificates
        $stmt2 = $db->prepare("SELECT irf.organization_name AS company_name, irf.start_date, irf.end_date, irf.number_of_internship, sc.reviewed_at AS completion_date, irf.contact_person_name AS supervisor_name FROM internship_registration_forms_corporate irf JOIN student_certificates_corporate sc ON sc.registration_id = irf.id WHERE irf.student_id = ? AND sc.status = 'approved' ORDER BY sc.reviewed_at DESC, irf.end_date DESC");
        $stmt2->execute([$user['id']]);
        $approved = $stmt2->fetchAll();

        $mappedFromCerts = array_map(function($row) {
            return [
                'id' => null,
                'student_id' => null,
                'internship_id' => null,
                'company_id' => null,
                'start_date' => $row['start_date'] ?? null,
                'end_date' => $row['end_date'] ?? null,
                'final_grade' => null,
                'supervisor_name' => $row['supervisor_name'] ?? null,
                'supervisor_email' => null,
                'supervisor_phone' => null,
                'completion_certificate' => null,
                'final_report' => null,
                'status' => 'completed',
                'completion_date' => $row['completion_date'] ?? null,
                'created_at' => $row['completion_date'] ?? null,
                'updated_at' => $row['completion_date'] ?? null,
                'internship_title' => 'Corporate Internship at ' . ($row['company_name'] ?? 'Company'),
                'company_name' => $row['company_name'] ?? 'Company',
                'company_email' => null,
                'source' => 'certificate',
                'number_of_internship' => $row['number_of_internship'] ?? null,
            ];
        }, $approved ?: []);

        // Merge both sets avoiding duplicates by company+dates
        $merged = $mappedCompleted ?: [];
        foreach ($mappedFromCerts as $ci) {
            $exists = false;
            foreach ($merged as $m) {
                if (($m['company_name'] ?? '') === ($ci['company_name'] ?? '') && ($m['start_date'] ?? '') === ($ci['start_date'] ?? '') && ($m['end_date'] ?? '') === ($ci['end_date'] ?? '')) { $exists = true; break; }
            }
            if (!$exists) { $merged[] = $ci; }
        }

        send_json_response(['success' => true, 'data' => ['completed_internships' => $merged, 'total' => count($merged)]]);
    } else {
        send_json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>


