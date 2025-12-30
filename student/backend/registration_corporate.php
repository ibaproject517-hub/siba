<?php
require_once __DIR__ . '/../../database/config.php';
require_once '../../api/notification_service.php';

function ensureAutoIncrement(PDO $db, string $table, bool $force = false): void {
    static $checked = [];
    if (!$force && !empty($checked[$table])) {
        return;
    }

    try {
        $needsUpdate = $force;
        if (!$needsUpdate) {
            $stmt = $db->prepare("
                SELECT LOWER(COALESCE(EXTRA, '')) AS extra_info
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                  AND TABLE_NAME = ? 
                  AND COLUMN_NAME = 'id'
                LIMIT 1
            ");
            if ($stmt->execute([$table])) {
                $extra = (string)$stmt->fetchColumn();
                if ($extra === '' || strpos($extra, 'auto_increment') === false) {
                    $needsUpdate = true;
                }
            } else {
                $needsUpdate = true;
            }
        }

        if ($needsUpdate) {
            $db->exec("ALTER TABLE `{$table}` MODIFY COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT");
            $db->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        }
    } catch (Exception $e) {
        error_log("ensureAutoIncrement failed for {$table}: " . $e->getMessage());
    }

    $checked[$table] = true;
}

function isPrimaryKeyDuplicateException(Throwable $e): bool {
    if ($e instanceof PDOException) {
        if ((string)$e->getCode() === '23000' && stripos($e->getMessage(), "Duplicate entry '0' for key 'PRIMARY'") !== false) {
            return true;
        }
    }
    return false;
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    ensureAutoIncrement($db, 'internship_registration_forms_corporate');
    
    // Decode token to get user ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];

    // Get user data
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $user = $stmt->fetch();
    
    if (!$user) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }

    // Ensure corporate table exists (separate from social)
    $db->exec("CREATE TABLE IF NOT EXISTS internship_registration_forms_corporate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        cms_id VARCHAR(50) NOT NULL,
        contact_number VARCHAR(20),
        program VARCHAR(100),
        semester VARCHAR(20),
        majors VARCHAR(100),
        enrolled_course ENUM('yes','no') DEFAULT 'no',
        organization_name VARCHAR(255),
        organization_city VARCHAR(100),
        office_address TEXT,
        office_telephone VARCHAR(20),
        supervisor_name VARCHAR(255),
        supervisor_email VARCHAR(255),
        supervisor_contact VARCHAR(20),
        supervisor_designation VARCHAR(255),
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
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // Ensure new columns exist (for existing tables)
    try { $db->exec("ALTER TABLE internship_registration_forms_corporate ADD COLUMN organization_city VARCHAR(100) NULL"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE internship_registration_forms_corporate ADD COLUMN supervisor_name VARCHAR(255) NULL"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE internship_registration_forms_corporate ADD COLUMN supervisor_email VARCHAR(255) NULL"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE internship_registration_forms_corporate ADD COLUMN supervisor_contact VARCHAR(20) NULL"); } catch (Exception $e) {}
    try { $db->exec("ALTER TABLE internship_registration_forms_corporate ADD COLUMN supervisor_designation VARCHAR(255) NULL"); } catch (Exception $e) {}

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // If a problem report system will be extended for corporate in future, it can be added here
        // Get latest registration for corporate
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms_corporate WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id']]);
        $registration = $stmt->fetch();

        if ($registration) {
            send_json_response([
                'success' => true,
                'data' => [
                    'registration' => $registration,
                    'status' => (!empty($registration['status']) ? $registration['status'] : 'pending')
                ]
            ]);
        } else {
            send_json_response([
                'success' => true,
                'data' => [
                    'registration' => null,
                    'status' => 'not_submitted'
                ]
            ]);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }

        $required_fields = ['name','cms_id','program','semester','majors','enrolled_course',
            'organization_name','organization_city','office_address','office_telephone',
            'supervisor_name','supervisor_email','supervisor_contact','supervisor_designation',
            'start_date','end_date','reference_type','campus','number_of_internship'];
        $missing_fields = validate_required_fields($required_fields, $input);
        if (!empty($missing_fields)) {
            send_json_response(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missing_fields)], 400);
        }

        // Number of internship is now required
        $number_of_internship = isset($input['number_of_internship']) && !empty($input['number_of_internship']) 
            ? (int)$input['number_of_internship'] 
            : null;
        
        if ($number_of_internship === null || $number_of_internship < 1) {
            send_json_response(['success' => false, 'message' => 'Number of internship is required and must be at least 1'], 400);
        }

        $campus = sanitize_input($input['campus']);
        if (!in_array($campus, ['Main Campus', 'Sub Campus'])) {
            send_json_response(['success' => false, 'message' => 'Invalid campus selection. Must be Main Campus or Sub Campus'], 400);
        }

        // Check ALL corporate registrations for the same number of internships
        $newNumInternship = $number_of_internship;
        $newOrgName = strtolower(trim(sanitize_input($input['organization_name'] ?? '')));
        
        // Check if there's an APPROVED corporate registration with the same number of internships
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms_corporate WHERE student_id = ? AND number_of_internship = ? AND status = 'approved'");
        $stmt->execute([$user['id'], $newNumInternship]);
        $approvedWithSameNumber = $stmt->fetch();
        
        if ($approvedWithSameNumber) {
            // Cannot apply again for the same number of internships if already approved
            send_json_response([
                'success' => false, 
                'message' => 'You have already applied and been approved for corporate internship number ' . $newNumInternship . '. You cannot apply again for the same number of internships.',
                'data' => ['existing_registration' => $approvedWithSameNumber]
            ], 400);
        }
        
        // Check if there's a PENDING corporate registration with the same number of internships
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms_corporate WHERE student_id = ? AND number_of_internship = ? AND status = 'pending'");
        $stmt->execute([$user['id'], $newNumInternship]);
        $pendingWithSameNumber = $stmt->fetch();
        
        if ($pendingWithSameNumber) {
            // Cannot apply again for the same number if already pending
            send_json_response([
                'success' => false, 
                'message' => 'You have already applied for corporate internship number ' . $newNumInternship . '. Please wait for approval.',
                'data' => ['existing_registration' => $pendingWithSameNumber]
            ], 400);
        }
        
        // Check if there's a REJECTED corporate registration with the same number - allow re-application
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms_corporate WHERE student_id = ? AND number_of_internship = ? AND status = 'rejected' ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id'], $newNumInternship]);
        $rejectedWithSameNumber = $stmt->fetch();
        
        // If rejected, student can re-apply (we'll create a new registration)
        
        // Get the latest corporate registration (for reference, but we'll create new one if data changed)
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms_corporate WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // If existing registration is NOT approved and NOT rejected, check if data changed
            if ($existing['status'] !== 'approved' && $existing['status'] !== 'rejected') {
                // Check if any data changed - if yes, create new registration
                $dataChanged = false;
                if (strtolower(trim($existing['organization_name'] ?? '')) !== $newOrgName) {
                    $dataChanged = true;
                }
                if (($existing['number_of_internship'] ?? null) != $newNumInternship) {
                    $dataChanged = true;
                }
                
                if ($dataChanged) {
                    // Data changed - create new registration instead of updating
                    // Continue to INSERT below
                } else {
                    // Same data - update existing
                    $stmt = $db->prepare("UPDATE internship_registration_forms_corporate SET 
                        name=?, cms_id=?, contact_number=?, program=?, semester=?, majors=?, enrolled_course=?,
                        organization_name=?, organization_city=?, office_address=?, office_telephone=?,
                        supervisor_name=?, supervisor_email=?, supervisor_contact=?, supervisor_designation=?,
                        start_date=?, end_date=?, reference_type=?, number_of_internship=?, campus=?,
                        status='pending', updated_at=NOW()
                        WHERE id = ?");
                    $stmt->execute([
                        sanitize_input($input['name']),
                        sanitize_input($input['cms_id']),
                        sanitize_input($input['contact_number']),
                        sanitize_input($input['program']),
                        sanitize_input($input['semester']),
                        sanitize_input($input['majors']),
                        sanitize_input($input['enrolled_course']),
                        sanitize_input($input['organization_name']),
                        sanitize_input($input['organization_city']),
                        sanitize_input($input['office_address']),
                        sanitize_input($input['office_telephone']),
                        sanitize_input($input['supervisor_name']),
                        sanitize_input($input['supervisor_email']),
                        sanitize_input($input['supervisor_contact']),
                        sanitize_input($input['supervisor_designation']),
                        sanitize_input($input['start_date']),
                        sanitize_input($input['end_date']),
                        sanitize_input($input['reference_type']),
                        $number_of_internship,
                        $campus,
                        $existing['id']
                    ]);
                    
                    send_json_response([
                        'success' => true,
                        'message' => 'Corporate registration form updated successfully',
                        'data' => ['registration_id' => $existing['id']]
                    ]);
                    exit;
                }
            }
            
            // If we reach here, create a NEW registration (data changed or rejected, so new registration)
            // Continue to INSERT below
        }
        
        // Create new corporate registration (for new students, data changes, or rejected re-applications)
        {
            $insertSql = "INSERT INTO internship_registration_forms_corporate (
                student_id, name, cms_id, contact_number, program, semester, majors, enrolled_course,
                organization_name, organization_city, office_address, office_telephone,
                supervisor_name, supervisor_email, supervisor_contact, supervisor_designation,
                start_date, end_date, reference_type, number_of_internship, campus, status, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())";

            $insertParams = [
                $user['id'],
                sanitize_input($input['name']),
                sanitize_input($input['cms_id']),
                sanitize_input($input['contact_number']),
                sanitize_input($input['program']),
                sanitize_input($input['semester']),
                sanitize_input($input['majors']),
                sanitize_input($input['enrolled_course']),
                sanitize_input($input['organization_name']),
                sanitize_input($input['organization_city']),
                sanitize_input($input['office_address']),
                sanitize_input($input['office_telephone']),
                sanitize_input($input['supervisor_name']),
                sanitize_input($input['supervisor_email']),
                sanitize_input($input['supervisor_contact']),
                sanitize_input($input['supervisor_designation']),
                sanitize_input($input['start_date']),
                sanitize_input($input['end_date']),
                sanitize_input($input['reference_type']),
                $number_of_internship,
                $campus
            ];

            $attempts = 0;
            while (true) {
                try {
                    $stmt = $db->prepare($insertSql);
                    $stmt->execute($insertParams);
                    break;
                } catch (PDOException $e) {
                    if ($attempts === 0 && isPrimaryKeyDuplicateException($e)) {
                        $attempts++;
                        ensureAutoIncrement($db, 'internship_registration_forms_corporate', true);
                        continue;
                    }
                    throw $e;
                }
            }
        }

        // Notifications best-effort
        try {
            $notificationService = new NotificationService();
            $notificationService->notifyRegistrationSubmission($user['id'], $input);
        } catch (Exception $e) { error_log('Corporate notify error: ' . $e->getMessage()); }

        send_json_response(['success' => true, 'message' => 'Corporate Internship Registration form submitted successfully']);
    }

} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>


