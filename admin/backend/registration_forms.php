<?php
// Start output buffering to prevent any output before JSON
ob_start();

// Suppress error display but keep logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    exit(0);
}

require_once __DIR__ . '/../../database/config.php';
require_once '../../api/notification_service.php';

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

function authenticateAdmin($conn = null) {
    // Get token from Authorization / X-Auth-Token / ?token=...
    $token = get_auth_token();
    
    if (!$token) {
        error_log("Admin Auth - No token found");
        return false;
    }
    
    try {
        // Decode the token (format: base64_encode(id|email|timestamp))
        $decoded = base64_decode($token);
        error_log("Admin Auth - Decoded token: " . $decoded);
        
        $parts = explode('|', $decoded);
        error_log("Admin Auth - Token parts: " . print_r($parts, true));
        
        // Accept tokens with 2 or 3 parts (id|email or id|email|timestamp)
        if (count($parts) < 2) {
            error_log("Admin Auth - Invalid token format - expected at least 2 parts, got " . count($parts));
            return false;
        }
        
        $adminId = $parts[0];
        $email = $parts[1];
        
        error_log("Admin Auth - Admin ID: $adminId, Email: $email");
        
        // Use provided connection or global connection
        if (!$conn) {
            global $conn;
        }
        
        if (!$conn) {
            error_log("Admin Auth - Database connection not available");
            return false;
        }
        
        $stmt = $conn->prepare("SELECT id, name, email FROM admin WHERE id = ? AND email = ?");
        $stmt->bind_param("is", $adminId, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("Admin Auth - Admin not found in database");
            return false;
        }
        
        $admin = $result->fetch_assoc();
        error_log("Admin Auth - Admin found: " . print_r($admin, true));
        
        // Return user data in expected format
        return [
            'id' => $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'userType' => 'admin'
        ];
        
    } catch (Exception $e) {
        error_log("Admin Auth - Authentication error: " . $e->getMessage());
        return false;
    }
}

function ensureAdminRegistrationLogTable(mysqli $conn) {
    $sql = "CREATE TABLE IF NOT EXISTS admin_registration_forms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        registration_id INT NOT NULL,
        admin_id INT NOT NULL,
        action ENUM('approve','reject') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (registration_id) REFERENCES internship_registration_forms(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
        INDEX idx_registration_id (registration_id),
        INDEX idx_admin_id (admin_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!$conn->query($sql)) {
        throw new Exception("Failed to ensure admin registration log table: " . $conn->error);
    }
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

try {
    error_log("Admin Registration Forms - Starting request processing");
    
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        error_log("Admin Registration Forms - Database connection failed: " . $conn->connect_error);
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    error_log("Admin Registration Forms - Database connected successfully");

    ensureAdminRegistrationLogTable($conn);
    cleanupZeroIdRows($conn, 'internship_registration_forms');

    $admin = authenticateAdmin($conn);
    if (!$admin) {
        error_log("Admin Registration Forms - Authentication failed");
        ob_end_clean();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized - Authentication failed']);
        exit;
    }
    
    error_log("Admin Registration Forms - Admin authenticated: " . print_r($admin, true));

    $rawInput = file_get_contents('php://input');
    $requestBody = json_decode($rawInput, true);
    if (!is_array($requestBody)) {
        $requestBody = [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // For GET requests, read action from query string
        $action = normalize_action($_GET['action'] ?? 'list');
        $id = normalize_positive_int($_GET['id'] ?? $_GET['registration_id'] ?? null);
        
        if ($action === 'list') {
            error_log("Admin Registration Forms - Fetching all registration forms");
            
            // Get all registration forms with student information
            $query = "SELECT 
                irf.*,
                s.email as student_email,
                s.department,
                s.degree_program,
                s.semester,
                s.contact_number as student_contact
                FROM internship_registration_forms irf
                LEFT JOIN students s ON irf.student_id = s.id
                ORDER BY irf.created_at DESC";
            $result = $conn->query($query);
            
            if ($result) {
                $registrations = [];
                while ($row = $result->fetch_assoc()) {
                    $registrations[] = $row;
                }
                
                error_log("Admin Registration Forms - Found " . count($registrations) . " registration forms");
                
                // Clean output buffer and send JSON
                while (ob_get_level()) {
                    ob_end_clean();
                }
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'data' => ['registrations' => $registrations]
                ]);
                exit;
            } else {
                error_log("Admin Registration Forms - Query failed: " . $conn->error);
                while (ob_get_level()) {
                    ob_end_clean();
                }
                http_response_code(500);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to fetch registration forms: ' . $conn->error
                ]);
                exit;
            }
            
        } elseif ($action === 'view' && $id) {
            // Get specific registration form with student information
            $stmt = $conn->prepare("SELECT 
                irf.*,
                s.email as student_email,
                s.department,
                s.degree_program,
                s.semester,
                s.contact_number as student_contact
                FROM internship_registration_forms irf
                LEFT JOIN students s ON irf.student_id = s.id
                WHERE irf.id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $registration = $result->fetch_assoc()) {
                ob_end_clean();
                echo json_encode([
                    'success' => true,
                    'data' => $registration
                ]);
            } else {
                throw new Exception("Registration form not found");
            }
        } elseif ($action === 'view') {
            ob_end_clean();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Registration ID required']);
            exit;
        } else {
            ob_end_clean();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // For POST requests, check both query parameters and request body
        $action = normalize_action($_GET['action'] ?? get_request_value($requestBody, 'action', ''));
        $idRaw = $_GET['id'] ?? get_request_value($requestBody, 'id');
        if ($idRaw === null) {
            $idRaw = $_GET['registration_id'] ?? get_request_value($requestBody, 'registration_id');
        }
        $id = normalize_positive_int($idRaw);
        
        if ($action === 'approve') {
            try {
                if (!$id) {
                    while (ob_get_level()) {
                        ob_end_clean();
                    }
                    http_response_code(400);
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Registration ID required for approval']);
                    exit;
                }
                // Approve registration form - allow student to apply again after approval
                if (!$conn) {
                    throw new Exception("Database connection not available");
                }
                
                $stmt = $conn->prepare("UPDATE internship_registration_forms SET status = 'approved', can_change_registration = TRUE, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                if (!$stmt) {
                    throw new Exception("Failed to prepare statement: " . $conn->error);
                }
                
                $stmt->bind_param("i", $id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Failed to approve registration form: " . $conn->error);
                }
                
                // Get full registration details for feedback request
                $regStmt = $conn->prepare("
                    SELECT irf.*, s.name AS student_name, s.cms_id, s.degree_program AS student_program, s.semester AS student_semester
                    FROM internship_registration_forms irf
                    JOIN students s ON irf.student_id = s.id
                    WHERE irf.id = ?
                ");
                $regStmt->bind_param("i", $id);
                $regStmt->execute();
                $result = $regStmt->get_result();
                $registration = $result->fetch_assoc();
                
                // Log admin action
                    cleanupZeroIdRows($conn, 'admin_registration_forms');
                    $logStmt = $conn->prepare("INSERT INTO admin_registration_forms (registration_id, admin_id, action, created_at) VALUES (?, ?, 'approve', CURRENT_TIMESTAMP)");
                $logStmt->bind_param("ii", $id, $admin['id']);
                $logStmt->execute();
                
                // Send notification to student
                if ($registration && $registration['student_id']) {
                    try {
                        $notificationService = new NotificationService();
                        $notificationService->notifyRegistrationApproval($registration['student_id'], $admin['id']);
                    } catch (Exception $e) {
                        error_log("Failed to send approval notification: " . $e->getMessage());
                    }
                    
                    // Automatically create supervisor feedback request
                    try {
                        // Use supervisor_email if available, otherwise fall back to contact_person_email
                        $supervisorEmail = $registration['supervisor_email'] ?? $registration['contact_person_email'] ?? null;
                        $supervisorName = $registration['supervisor_name'] ?? $registration['contact_person_name'] ?? null;
                        
                        if ($supervisorEmail) {
                            // Check if feedback request already exists (prevent duplicates)
                            $checkStmt = $conn->prepare("SELECT id FROM supervisor_feedback_requests WHERE registration_id = ?");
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
                                    // For social internships, always use 'social' form type (same form for all majors)
                                    $formType = 'social';
                                    
                                    // Generate unique token
                                    $uniqueToken = bin2hex(random_bytes(32));
                                    
                                    // Assign all values to variables for bind_param (must be variables, not expressions)
                                    $regStudentId = $registration['student_id'];
                                    $orgName = $registration['organization_name'] ?? '';
                                    $majors = $registration['majors'] ?? '';
                                    
                                    // Create feedback request
                                    $insertStmt = $conn->prepare("
                                        INSERT INTO supervisor_feedback_requests (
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
                                    
                                    // Note: Email will be sent manually by admin from feedback management section
                                    // The request is created and ready for admin to send
                                } else {
                                    error_log("Cannot create feedback request for registration ID $id: Missing required fields (cms_id, program, or semester)");
                                }
                            } else {
                                error_log("Feedback request already exists for registration ID: $id");
                            }
                        } else {
                            error_log("Cannot create feedback request for registration ID $id: Supervisor email is missing");
                        }
                    } catch (Exception $feedbackError) {
                        error_log("Failed to create feedback request: " . $feedbackError->getMessage());
                        // Don't fail the approval if feedback creation fails
                    }
                }
                
                // Clean any output buffer before sending JSON
                while (ob_get_level()) {
                    ob_end_clean();
                }
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Registration form approved successfully']);
                exit;
            } catch (Exception $approveError) {
                error_log("Error approving registration: " . $approveError->getMessage());
                error_log("Error stack trace: " . $approveError->getTraceAsString());
                // Clean any output buffer before sending JSON
                while (ob_get_level()) {
                    ob_end_clean();
                }
                http_response_code(500);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false, 
                    'message' => 'Failed to approve registration form: ' . $approveError->getMessage(),
                    'error' => $approveError->getMessage()
                ]);
                exit;
            }
            
        } elseif ($action === 'reject') {
            if (!$id) {
                ob_end_clean();
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Registration ID required for rejection']);
                exit;
            }
            // Reject registration form - DELETE it from the table (auto-removed from tab)
            // Get student ID for notification before deletion
            $studentStmt = $conn->prepare("SELECT student_id FROM internship_registration_forms WHERE id = ?");
            $studentStmt->bind_param("i", $id);
            $studentStmt->execute();
            $result = $studentStmt->get_result();
            $registration = $result->fetch_assoc();
            
            // Log admin action before deletion
            cleanupZeroIdRows($conn, 'admin_registration_forms');
            $logStmt = $conn->prepare("INSERT INTO admin_registration_forms (registration_id, admin_id, action, created_at) VALUES (?, ?, 'reject', CURRENT_TIMESTAMP)");
            $logStmt->bind_param("ii", $id, $admin['id']);
            $logStmt->execute();
            
            // DELETE the registration form
            $stmt = $conn->prepare("DELETE FROM internship_registration_forms WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                // Send notification to student
                if ($registration && $registration['student_id']) {
                    try {
                        $notificationService = new NotificationService();
                        $reason = $requestBody['reason'] ?? ($_POST['reason'] ?? 'No reason provided');
                        $notificationService->notifyRegistrationRejection($registration['student_id'], $admin['id'], $reason);
                    } catch (Exception $e) {
                        error_log("Failed to send rejection notification: " . $e->getMessage());
                    }
                }
                
                ob_end_clean();
                echo json_encode(['success' => true, 'message' => 'Registration form rejected and removed successfully']);
            } else {
                throw new Exception("Failed to reject registration form");
            }
        } else {
            ob_end_clean();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        
    } else {
        ob_end_clean();
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    
} catch (Exception $e) {
    error_log("Global error in registration_forms.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'error' => $e->getMessage()
    ]);
    exit;
} catch (Error $e) {
    error_log("Fatal error in registration_forms.php: " . $e->getMessage());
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
    if (isset($conn)) {
        $conn->close();
    }
}
?>


