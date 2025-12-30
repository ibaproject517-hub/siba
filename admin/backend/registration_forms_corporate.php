<?php
// Start output buffering to prevent any output before JSON
ob_start();

// Suppress error display but keep logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('display_startup_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token');

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }

    $message = sprintf(
        'Corporate registration error [%d] %s in %s on line %d',
        $errno,
        $errstr,
        $errfile,
        $errline
    );
    error_log($message);
    throw new Exception($errstr);
});

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    exit(0);
}

require_once __DIR__ . '/../../database/config.php';
require_once '../../api/notification_service.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function get_request_value(array $body, string $key, $default = null) {
    $sources = [
        $_GET ?? [],
        $_POST ?? [],
        $_REQUEST ?? [],
        $body,
    ];

    foreach ($sources as $source) {
        if (is_array($source) && array_key_exists($key, $source)) {
            $value = $source[$key];
            return is_array($value) ? reset($value) : $value;
        }
    }

    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    if ($queryString !== '') {
        parse_str($queryString, $queryParams);
        if (array_key_exists($key, $queryParams)) {
            $value = $queryParams[$key];
            return is_array($value) ? reset($value) : $value;
        }
    }

    if (!empty($_SERVER['REQUEST_URI'])) {
        $uriQuery = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
        if ($uriQuery) {
            parse_str($uriQuery, $uriParams);
            if (array_key_exists($key, $uriParams)) {
                $value = $uriParams[$key];
                return is_array($value) ? reset($value) : $value;
            }
        }
    }

    return $default;
}

function normalize_positive_int($value) {
    if ($value === null) {
        return null;
    }

    if (is_array($value)) {
        $value = reset($value);
    }

    if ($value === '' || strtolower((string)$value) === 'undefined' || strtolower((string)$value) === 'null') {
        return null;
    }

    if (!is_numeric($value)) {
        return null;
    }

    $intValue = (int)$value;
    return $intValue > 0 ? $intValue : null;
}

function normalize_action($value) {
    if ($value === null) {
        return null;
    }
    if (is_array($value)) {
        $value = reset($value);
    }
    return strtolower(trim((string)$value));
}

function ensureCorporateRegistrationTable(mysqli $conn)
{
    $sql = "CREATE TABLE IF NOT EXISTS internship_registration_forms_corporate (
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
        organization_city VARCHAR(100),
        office_address TEXT,
        office_telephone VARCHAR(20),
        supervisor_name VARCHAR(255),
        supervisor_email VARCHAR(255),
        supervisor_contact VARCHAR(20),
        supervisor_designation VARCHAR(255),
        contact_person_name VARCHAR(255),
        contact_person_designation VARCHAR(255),
        contact_person_number VARCHAR(20),
        contact_person_email VARCHAR(255),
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        throw new Exception('Failed to ensure corporate registration table: ' . $conn->error);
    }
    
    // Add new columns if they don't exist (MySQL doesn't support IF NOT EXISTS, so check first)
    $columnsToAdd = [
        'organization_city' => 'VARCHAR(100) NULL',
        'supervisor_name' => 'VARCHAR(255) NULL',
        'supervisor_email' => 'VARCHAR(255) NULL',
        'supervisor_contact' => 'VARCHAR(20) NULL',
        'supervisor_designation' => 'VARCHAR(255) NULL'
    ];
    
    foreach ($columnsToAdd as $columnName => $columnDef) {
        try {
            $checkResult = $conn->query("SHOW COLUMNS FROM internship_registration_forms_corporate LIKE '$columnName'");
            if ($checkResult->num_rows === 0) {
                $conn->query("ALTER TABLE internship_registration_forms_corporate ADD COLUMN $columnName $columnDef");
            }
        } catch (Exception $e) {
            // Column might already exist or other error - ignore
            error_log("Could not add column $columnName: " . $e->getMessage());
        }
    }
}

function ensureAdminCorporateLogTable(mysqli $conn)
{
    $sql = "CREATE TABLE IF NOT EXISTS admin_registration_forms_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        registration_id INT NOT NULL,
        admin_id INT NOT NULL,
        action ENUM('approve','reject') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
        INDEX idx_registration_id (registration_id),
        INDEX idx_admin_id (admin_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        throw new Exception('Failed to ensure admin corporate log table: ' . $conn->error);
    }
}

function ensureCorporateFeedbackTables(mysqli $conn)
{
    // Ensure supervisor_feedback_requests_corporate table exists
    $sql = "CREATE TABLE IF NOT EXISTS supervisor_feedback_requests_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        registration_id INT NOT NULL,
        student_id INT NOT NULL,
        supervisor_email VARCHAR(255) NOT NULL,
        supervisor_name VARCHAR(255),
        company_name VARCHAR(255),
        department VARCHAR(100),
        program VARCHAR(100),
        form_type ENUM('electrical', 'computer_systems', 'general') NOT NULL,
        unique_token VARCHAR(255) UNIQUE NOT NULL,
        status ENUM('pending', 'sent', 'completed', 'expired') DEFAULT 'pending',
        sent_at TIMESTAMP NULL,
        completed_at TIMESTAMP NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms_corporate(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_registration_id (registration_id),
        INDEX idx_student_id (student_id),
        INDEX idx_supervisor_email (supervisor_email),
        INDEX idx_unique_token (unique_token),
        INDEX idx_status (status),
        INDEX idx_expires_at (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        // Ignore error if table already exists
    }
    
    // Ensure supervisor_feedback_responses_corporate table exists
    $sql2 = "CREATE TABLE IF NOT EXISTS supervisor_feedback_responses_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (request_id) REFERENCES supervisor_feedback_requests_corporate(id) ON DELETE CASCADE,
        INDEX idx_request_id (request_id),
        INDEX idx_submitted_at (submitted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql2)) {
        // Ignore error if table already exists
    }
}

function ensureAutoIncrementMysqli(mysqli $conn, string $table, bool $force = false): void {
    static $checked = [];
    if (!$force && !empty($checked[$table])) {
        return;
    }

    try {
        $needsUpdate = $force;
        if (!$needsUpdate) {
            $stmt = $conn->prepare("
                SELECT LOWER(COALESCE(EXTRA, '')) AS extra_info
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = ? 
                  AND COLUMN_NAME = 'id'
                LIMIT 1
            ");
            $stmt->bind_param("s", $table);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $extra = (string)$row['extra_info'];
                if ($extra === '' || strpos($extra, 'auto_increment') === false) {
                    $needsUpdate = true;
                }
            } else {
                $needsUpdate = true;
            }
            $stmt->close();
        }

        if ($needsUpdate) {
            $conn->query("ALTER TABLE `{$table}` MODIFY COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");
            $conn->query("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        }
    } catch (Exception $e) {
        error_log("EnsureAutoIncrementMysqli failed for {$table}: " . $e->getMessage());
    }

    $checked[$table] = true;
}

function normalizeCorporateProgramString($value) {
    $value = strtolower($value ?? '');
    $value = str_replace(['/', '_', '-', '(', ')', ',', '&'], ' ', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    return trim($value);
}

function determineCorporateFormType($program, $majors) {
    $combined = normalizeCorporateProgramString(($program ?? '') . ' ' . ($majors ?? ''));

    $computerKeywords = [
        'computer system', 'computer systems', 'computer engineering', 'cse',
        'computer science & engineering'
    ];
    foreach ($computerKeywords as $keyword) {
        if (strpos($combined, $keyword) !== false) {
            return 'computer_systems';
        }
    }

    $electricalKeywords = [
        'electrical', 'power', 'electronics', 'power electronics',
        'energy systems', 'energy system', 'renewable', 'eee',
        'energy systems engineering', 'energy systems engineering renewable'
    ];
    foreach ($electricalKeywords as $keyword) {
        if (strpos($combined, $keyword) !== false) {
            return 'electrical';
        }
    }

    return 'general';
}

function cleanupZeroIdRows(mysqli $conn, string $table): void {
    try {
        $conn->query("DELETE FROM `{$table}` WHERE `id` = 0");
    } catch (Exception $e) {
        error_log("cleanupZeroIdRows delete failed for {$table}: " . $e->getMessage());
    }

    try {
        $result = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM `{$table}`");
        $row = $result ? $result->fetch_assoc() : null;
        $nextId = max(1, (int)($row['next_id'] ?? 1));
        $conn->query("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId}");
    } catch (Exception $e) {
        error_log("cleanupZeroIdRows alter failed for {$table}: " . $e->getMessage());
    }
}

function logCorporateAdminAction(mysqli $conn, int $registrationId, int $adminId, string $action): void {
    cleanupZeroIdRows($conn, 'admin_registration_forms_corporate');
    ensureAutoIncrementMysqli($conn, 'admin_registration_forms_corporate');

    $attempts = 0;
    while ($attempts < 2) {
        try {
            $logStmt = $conn->prepare("
                INSERT INTO admin_registration_forms_corporate (registration_id, admin_id, action, created_at)
                VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->bind_param("iis", $registrationId, $adminId, $action);
            $logStmt->execute();
            return;
        } catch (mysqli_sql_exception $e) {
            $attempts++;
            if ($attempts >= 2 || strpos($e->getMessage(), "Duplicate entry '0' for key 'PRIMARY'") === false) {
                throw $e;
            }
            cleanupZeroIdRows($conn, 'admin_registration_forms_corporate');
            ensureAutoIncrementMysqli($conn, 'admin_registration_forms_corporate', true);
        }
    }
}

function authenticateAdminCorporate($conn = null) {
    // Get token from Authorization / X-Auth-Token / ?token=...
    $token = get_auth_token();
    if (!$token) {
        return false;
    }

    try {
        $decoded = base64_decode($token);
        $parts = explode('|', $decoded);
        // Accept tokens with 2 or 3 parts (id|email or id|email|timestamp)
        if (count($parts) < 2) {
            return false;
        }

        $adminId = $parts[0];
        $email = $parts[1];

        // Use provided connection or global connection
        if (!$conn) {
            global $conn;
        }
        
        if (!$conn) {
            error_log('Corporate Admin Auth - Database connection not available');
            return false;
        }

        $stmt = $conn->prepare("SELECT id, name, email FROM admin WHERE id = ? AND email = ?");
        $stmt->bind_param("is", $adminId, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            return false;
        }

        $admin = $result->fetch_assoc();
        return [
            'id' => $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'userType' => 'admin'
        ];

    } catch (Exception $e) {
        error_log('Corporate Admin Auth error: ' . $e->getMessage());
        return false;
    }
}

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception('Connection failed: ' . $conn->connect_error);
    }

    ensureCorporateRegistrationTable($conn);
    ensureAdminCorporateLogTable($conn);
    ensureCorporateFeedbackTables($conn);
    
    // Ensure AUTO_INCREMENT is properly set
    ensureAutoIncrementMysqli($conn, 'admin_registration_forms_corporate');
    ensureAutoIncrementMysqli($conn, 'supervisor_feedback_requests_corporate');
    cleanupZeroIdRows($conn, 'admin_registration_forms_corporate');
    cleanupZeroIdRows($conn, 'supervisor_feedback_requests_corporate');

    $admin = authenticateAdminCorporate($conn);
    if (!$admin) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized - Authentication failed']);
        exit;
    }

    $rawInput = file_get_contents('php://input');
    $requestBody = json_decode($rawInput, true);
    if (!is_array($requestBody)) {
        $requestBody = [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = normalize_action(get_request_value($requestBody, 'action', 'list'));
        $idParam = get_request_value($requestBody, 'id');
        if ($idParam === null) {
            $idParam = get_request_value($requestBody, 'registration_id');
        }
        $id = normalize_positive_int($idParam);

        if ($action === 'list') {
            $query = "SELECT 
                irf.*,
                s.email AS student_email,
                s.cms_id,
                s.department,
                s.degree_program,
                s.semester,
                s.contact_number AS student_contact
            FROM internship_registration_forms_corporate irf
            LEFT JOIN students s ON irf.student_id = s.id
            ORDER BY irf.created_at DESC";

            $result = $conn->query($query);
            $registrations = [];
            while ($row = $result->fetch_assoc()) {
                $registrations[] = $row;
            }

            echo json_encode(['success' => true, 'data' => ['registrations' => $registrations]]);
        } elseif ($action === 'view' && $id) {
            $stmt = $conn->prepare("SELECT 
                irf.*,
                s.email AS student_email,
                s.department,
                s.degree_program,
                s.semester,
                s.contact_number AS student_contact
            FROM internship_registration_forms_corporate irf
            LEFT JOIN students s ON irf.student_id = s.id
            WHERE irf.id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if (!($registration = $result->fetch_assoc())) {
                throw new Exception('Corporate registration form not found');
            }

            echo json_encode(['success' => true, 'data' => $registration]);
        } elseif ($action === 'view') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Registration ID required']);
            exit;
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // For POST requests, check both query parameters and request body
        $action = normalize_action($_GET['action'] ?? get_request_value($requestBody, 'action', ''));
        $idParam = $_GET['id'] ?? get_request_value($requestBody, 'id');
        if ($idParam === null) {
            $idParam = $_GET['registration_id'] ?? get_request_value($requestBody, 'registration_id');
        }
        $id = normalize_positive_int($idParam);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Registration ID required']);
            exit;
        }

        if ($action === 'approve') {
            try {
                // Approve corporate registration - allow student to apply again after approval
                if (!$conn) {
                    throw new Exception("Database connection not available");
                }
                
                $stmt = $conn->prepare("UPDATE internship_registration_forms_corporate SET status = 'approved', can_change_registration = TRUE, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                if (!$stmt) {
                    throw new Exception("Failed to prepare statement: " . $conn->error);
                }
                
                $stmt->bind_param("i", $id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to approve corporate registration form: " . $conn->error);
                }

            // Get full registration details for feedback request
            $regStmt = $conn->prepare("
                SELECT irf.*, s.name AS student_name, s.cms_id, s.degree_program AS student_program, s.semester AS student_semester
                FROM internship_registration_forms_corporate irf
                JOIN students s ON irf.student_id = s.id
                WHERE irf.id = ?
            ");
            $regStmt->bind_param("i", $id);
            $regStmt->execute();
            $result = $regStmt->get_result();
            $registration = $result->fetch_assoc();

            logCorporateAdminAction($conn, $id, $admin['id'], 'approve');

            if ($registration && $registration['student_id']) {
                try {
                    $notificationService = new NotificationService();
                    $notificationService->notifyRegistrationApproval($registration['student_id'], $admin['id']);
                } catch (Exception $notificationError) {
                    error_log("Failed to send corporate approval notification: " . $notificationError->getMessage());
                }
                
                // Automatically create supervisor feedback request
                try {
                    // Use supervisor_email if available, otherwise fall back to contact_person_email
                    $supervisorEmail = $registration['supervisor_email'] ?? $registration['contact_person_email'] ?? null;
                    $supervisorName = $registration['supervisor_name'] ?? $registration['contact_person_name'] ?? null;
                    
                    if ($supervisorEmail) {
                        // Check if feedback request already exists (prevent duplicates)
                        $checkStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests_corporate WHERE registration_id = ?");
                        $checkStmt->bind_param("i", $id);
                        $checkStmt->execute();
                        $existingRequest = $checkStmt->get_result()->fetch_assoc();
                        
                        if (!$existingRequest) {
                            // Get required fields with fallbacks
                            $cmsId = $registration['cms_id'] ?? '';
                            $program = $registration['program'] ?? $registration['student_program'] ?? '';
                            $semester = $registration['semester'] ?? $registration['student_semester'] ?? '';
                            
                            // Only create feedback request if we have required fields
                            if (!empty($cmsId) && !empty($program) && !empty($semester)) {
                                // Assign majors to variable first for determineCorporateFormType
                                $majors = $registration['majors'] ?? '';
                                $formType = determineCorporateFormType($program, $majors);
                                
                                // Generate unique token
                                $uniqueToken = bin2hex(random_bytes(32));
                                
                                // Assign all values to variables for bind_param (must be variables, not expressions)
                                $regStudentId = $registration['student_id'];
                                $orgName = $registration['organization_name'] ?? '';
                                
                                // Create feedback request
                                $insertStmt = $conn->prepare("
                                    INSERT INTO supervisor_feedback_requests_corporate (
                                        registration_id, student_id, supervisor_email, supervisor_name,
                                        company_name, department, program, form_type, unique_token,
                                        status, expires_at
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', DATE_ADD(NOW(), INTERVAL 30 DAY))
                                ");
                                $insertStmt->bind_param("iisssssss", 
                                    $id,
                                    $regStudentId,
                                    $supervisorEmail,
                                    $supervisorName,
                                    $orgName,
                                    $majors,
                                    $program,
                                    $formType,
                                    $uniqueToken
                                );
                                $insertStmt->execute();
                                $feedbackRequestId = $conn->insert_id;
                                if ($feedbackRequestId > 0) {
                                    error_log("Corporate feedback request created (pending) for registration ID: $id, request ID: {$feedbackRequestId}");
                                }
                            } else {
                                error_log("Cannot create corporate feedback request for registration ID $id: Missing required fields (cms_id, program, or semester)");
                            }
                        } else {
                            error_log("Corporate feedback request already exists for registration ID: $id");
                        }
                    } else {
                        error_log("Cannot create corporate feedback request for registration ID $id: Supervisor email is missing");
                    }
                } catch (Exception $feedbackError) {
                    error_log("Failed to create corporate feedback request: " . $feedbackError->getMessage());
                    // Don't fail the approval if feedback creation fails
                }
            }

                // Clean any output buffer before sending JSON
                while (ob_get_level()) {
                    ob_end_clean();
                }
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Corporate registration form approved successfully. Feedback request added to pending list.']);
                exit;
            } catch (Exception $approveError) {
                error_log("Error approving corporate registration: " . $approveError->getMessage());
                error_log("Error stack trace: " . $approveError->getTraceAsString());
                // Clean any output buffer before sending JSON
                while (ob_get_level()) {
                    ob_end_clean();
                }
                http_response_code(500);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to approve corporate registration form: ' . $approveError->getMessage(),
                    'error' => $approveError->getMessage()
                ]);
                exit;
            }
        } elseif ($action === 'reject') {
            try {
                // Reject corporate registration - DELETE it from the table (auto-removed from tab)
                // Get student ID for notification before deletion
                $studentStmt = $conn->prepare("SELECT student_id FROM internship_registration_forms_corporate WHERE id = ?");
                $studentStmt->bind_param("i", $id);
                $studentStmt->execute();
                $result = $studentStmt->get_result();
                $registration = $result->fetch_assoc();

                // Log admin action before deletion
                logCorporateAdminAction($conn, $id, $admin['id'], 'reject');

                // DELETE the corporate registration form
                $stmt = $conn->prepare("DELETE FROM internship_registration_forms_corporate WHERE id = ?");
                $stmt->bind_param("i", $id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to reject corporate registration form: " . $conn->error);
                }

                if ($registration && $registration['student_id']) {
                    try {
                        $notificationService = new NotificationService();
                        $reason = $requestBody['reason'] ?? ($_POST['reason'] ?? 'No reason provided');
                        $notificationService->notifyRegistrationRejection($registration['student_id'], $admin['id'], $reason);
                    } catch (Exception $notificationError) {
                        error_log("Failed to send corporate rejection notification: " . $notificationError->getMessage());
                    }
                }

                ob_end_clean();
                echo json_encode(['success' => true, 'message' => 'Corporate registration form rejected and removed successfully']);
                exit;
            } catch (Exception $rejectError) {
                error_log("Error rejecting corporate registration: " . $rejectError->getMessage());
                ob_end_clean();
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to reject corporate registration form: ' . $rejectError->getMessage()]);
                exit;
            }
        } else {
            ob_end_clean();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
        }
    } else {
        ob_end_clean();
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }
} catch (Exception $e) {
    error_log("Global error in registration_forms_corporate.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    while (ob_get_level()) {
        ob_end_clean();
    }
    if (http_response_code() < 400) {
        http_response_code(500);
    }
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'error' => $e->getMessage()
    ]);
    exit;
} catch (Error $e) {
    error_log("Fatal error in registration_forms_corporate.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => 'Internal server error: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ]);
    exit;
} finally {
    restore_error_handler();

    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}

