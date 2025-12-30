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
    ensureAutoIncrement($db, 'internship_registration_forms');
    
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
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get registration form status
        $stmt = $db->prepare("
            SELECT * FROM internship_registration_forms 
            WHERE student_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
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
        // Submit registration form
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }
        
        $required_fields = ['name', 'cms_id', 'program', 'semester', 'majors', 'enrolled_course', 
                           'organization_name', 'organization_city', 'office_address', 'office_telephone',
                           'supervisor_name', 'supervisor_email', 'supervisor_contact', 'supervisor_designation',
                           'start_date', 'end_date', 'reference_type', 'campus', 'number_of_internship'];
        $missing_fields = validate_required_fields($required_fields, $input);
        
        if (!empty($missing_fields)) {
            send_json_response([
                'success' => false, 
                'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
            ], 400);
        }
        
        // Number of internship is now required
        $number_of_internship = isset($input['number_of_internship']) && !empty($input['number_of_internship']) 
            ? (int)$input['number_of_internship'] 
            : null;
        
        if ($number_of_internship === null || $number_of_internship < 1) {
            send_json_response([
                'success' => false, 
                'message' => 'Number of internship is required and must be at least 1'
            ], 400);
        }
        
        // Validate campus
        $campus = sanitize_input($input['campus']);
        if (!in_array($campus, ['Main Campus', 'Sub Campus'])) {
            send_json_response([
                'success' => false, 
                'message' => 'Invalid campus selection. Must be Main Campus or Sub Campus'
            ], 400);
        }
        
        // Best-effort: ensure date columns exist
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN start_date DATE NULL"); } catch (Exception $e) {}
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN end_date DATE NULL"); } catch (Exception $e) {}
        // Ensure new columns exist
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN number_of_internship INT NULL"); } catch (Exception $e) {}
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN campus VARCHAR(50) NULL"); } catch (Exception $e) {}
        // Ensure new organization and supervisor columns exist
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN organization_city VARCHAR(100) NULL"); } catch (Exception $e) {}
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN supervisor_name VARCHAR(255) NULL"); } catch (Exception $e) {}
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN supervisor_email VARCHAR(255) NULL"); } catch (Exception $e) {}
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN supervisor_contact VARCHAR(20) NULL"); } catch (Exception $e) {}
        try { $db->exec("ALTER TABLE internship_registration_forms ADD COLUMN supervisor_designation VARCHAR(255) NULL"); } catch (Exception $e) {}
        
        // Check ALL registrations for the same number of internships
        // Handle NULL properly - if number_of_internship is NULL, we need to check for NULL values
        $newNumInternship = $number_of_internship;
        $newOrgName = strtolower(trim(sanitize_input($input['organization_name'] ?? '')));
        
        // Check if there's an APPROVED registration with the same number of internships
        // Handle NULL values properly in SQL
        if ($newNumInternship === null) {
            $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? AND number_of_internship IS NULL AND status = 'approved'");
            $stmt->execute([$user['id']]);
        } else {
            $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? AND number_of_internship = ? AND status = 'approved'");
            $stmt->execute([$user['id'], $newNumInternship]);
        }
        $approvedWithSameNumber = $stmt->fetch();
        
        if ($approvedWithSameNumber) {
            // Cannot apply again for the same number of internships if already approved
            $numText = $newNumInternship === null ? 'unlimited' : $newNumInternship;
            send_json_response([
                'success' => false, 
                'message' => 'You have already applied and been approved for internship number ' . $numText . '. You cannot apply again for the same number of internships.',
                'data' => [
                    'existing_registration' => $approvedWithSameNumber
                ]
            ], 400);
        }
        
        // Check if there's a PENDING registration with the same number of internships
        if ($newNumInternship === null) {
            $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? AND number_of_internship IS NULL AND status = 'pending'");
            $stmt->execute([$user['id']]);
        } else {
            $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? AND number_of_internship = ? AND status = 'pending'");
            $stmt->execute([$user['id'], $newNumInternship]);
        }
        $pendingWithSameNumber = $stmt->fetch();
        
        if ($pendingWithSameNumber) {
            // Cannot apply again for the same number if already pending
            $numText = $newNumInternship === null ? 'unlimited' : $newNumInternship;
            send_json_response([
                'success' => false, 
                'message' => 'You have already applied for internship number ' . $numText . '. Please wait for approval.',
                'data' => [
                    'existing_registration' => $pendingWithSameNumber
                ]
            ], 400);
        }
        
        // Check if there's a REJECTED registration with the same number - allow re-application
        if ($newNumInternship === null) {
            $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? AND number_of_internship IS NULL AND status = 'rejected' ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$user['id']]);
        } else {
            $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? AND number_of_internship = ? AND status = 'rejected' ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$user['id'], $newNumInternship]);
        }
        $rejectedWithSameNumber = $stmt->fetch();
        
        // If rejected, student can re-apply (we'll create a new registration)
        
        // Get the latest registration (for reference, but we'll create new one if data changed)
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id']]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            if ($existing['status'] !== 'approved' && $existing['status'] !== 'rejected') {
                $dataChanged = false;
                if (strtolower(trim($existing['organization_name'] ?? '')) !== $newOrgName) {
                    $dataChanged = true;
                }
                if (($existing['number_of_internship'] ?? null) != $newNumInternship) {
                    $dataChanged = true;
                }
                
                if (!$dataChanged) {
                    $stmt = $db->prepare("
                        UPDATE internship_registration_forms SET 
                            name = ?, cms_id = ?, contact_number = ?, program = ?, semester = ?, 
                            majors = ?, enrolled_course = ?, organization_name = ?, organization_city = ?,
                            office_address = ?, office_telephone = ?, supervisor_name = ?, 
                            supervisor_email = ?, supervisor_contact = ?, supervisor_designation = ?,
                            start_date = ?, end_date = ?, reference_type = ?, number_of_internship = ?, campus = ?, 
                            status = 'pending', updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        sanitize_input($input['name']), sanitize_input($input['cms_id']), 
                        sanitize_input($input['contact_number']), sanitize_input($input['program']), 
                        sanitize_input($input['semester']), sanitize_input($input['majors']), 
                        sanitize_input($input['enrolled_course']), sanitize_input($input['organization_name']),
                        sanitize_input($input['organization_city']), sanitize_input($input['office_address']),
                        sanitize_input($input['office_telephone']), sanitize_input($input['supervisor_name']),
                        sanitize_input($input['supervisor_email']), sanitize_input($input['supervisor_contact']),
                        sanitize_input($input['supervisor_designation']), $start_date, $end_date,
                        sanitize_input($input['reference_type']), $number_of_internship, sanitize_input($input['campus']),
                        $existing['id']
                    ]);
                    
                    send_json_response([
                        'success' => true,
                        'message' => 'Registration form updated successfully',
                        'data' => ['registration_id' => $existing['id']]
                    ]);
                    exit;
                }
            }
        }
        
        {
            try {
                $checkIndex = $db->query("SHOW INDEX FROM internship_registration_forms WHERE Key_name = 'uniq_student_type'");
                if ($checkIndex && $checkIndex->rowCount() > 0) {
                    $db->exec("ALTER TABLE internship_registration_forms DROP INDEX uniq_student_type");
                }
            } catch (Exception $e) {
                error_log("Could not drop uniq_student_type constraint: " . $e->getMessage());
            }
            
            $insertSql = "
                INSERT INTO internship_registration_forms (
                    student_id, name, cms_id, contact_number, program, semester, 
                    majors, enrolled_course, organization_name, organization_city,
                    office_address, office_telephone, supervisor_name, 
                    supervisor_email, supervisor_contact, supervisor_designation,
                    start_date, end_date, reference_type, 
                    number_of_internship, campus, status, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
            ";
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
                        ensureAutoIncrement($db, 'internship_registration_forms', true);
                        continue;
                    }
                    throw $e;
                }
            }
        }

        try {
            $notificationService = new NotificationService();
            $notificationService->notifyRegistrationSubmission($user['id'], $input);
            $notificationService->notifyAdminRegistrationSubmission($user['id'], $input);
        } catch (Exception $e) {
            error_log("Failed to send registration notifications: " . $e->getMessage());
        }
        
        send_json_response([
            'success' => true,
            'message' => 'Social Internship Registration form submitted successfully'
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>