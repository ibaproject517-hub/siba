<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT');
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

    // Ensure reference_letters table exists - Auto-create on Infinity server
    try {
        // First check if table exists
        $checkTable = $db->query("SHOW TABLES LIKE 'reference_letters'");
        $tableExists = $checkTable && $checkTable->rowCount() > 0;
        
        if ($tableExists) {
            // Table exists, check and add missing columns
            $columnsToAdd = [
                'letter_type' => "ALTER TABLE reference_letters ADD COLUMN letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate' AFTER student_id",
                'department' => "ALTER TABLE reference_letters ADD COLUMN department VARCHAR(255) NULL AFTER letter_type",
                'internship_type' => "ALTER TABLE reference_letters ADD COLUMN internship_type VARCHAR(100) NULL AFTER department",
                'reference_number' => "ALTER TABLE reference_letters ADD COLUMN reference_number VARCHAR(100) NULL AFTER internship_type",
                'letter_date' => "ALTER TABLE reference_letters ADD COLUMN letter_date DATE NULL AFTER reference_number"
            ];
            
            foreach ($columnsToAdd as $columnName => $alterSql) {
                try {
                    $checkColumn = $db->query("SHOW COLUMNS FROM reference_letters LIKE '$columnName'");
                    if ($checkColumn && $checkColumn->rowCount() == 0) {
                        $db->exec($alterSql);
                        error_log("Added column '$columnName' to reference_letters table");
                    }
                } catch (Exception $e) {
                    error_log("Error adding column '$columnName': " . $e->getMessage());
                }
            }
        } else {
            // Create table if it doesn't exist
            $createTableSql = "CREATE TABLE reference_letters (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate',
                department VARCHAR(255) NULL,
                internship_type VARCHAR(100) NULL,
                reference_number VARCHAR(100) NULL,
                letter_date DATE NULL,
                supervisor_name VARCHAR(255) NOT NULL,
                supervisor_title VARCHAR(255) NOT NULL,
                organization_name VARCHAR(255) NOT NULL,
                supervisor_email VARCHAR(255) NULL,
                supervisor_phone VARCHAR(50) NULL,
                internship_duration VARCHAR(100) NULL,
                internship_start_date DATE NULL,
                internship_end_date DATE NULL,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                generated_at TIMESTAMP NULL,
                reviewed_by INT NULL,
                reviewed_at TIMESTAMP NULL,
                admin_notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_student_id (student_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            // Try with foreign keys first
            try {
                $db->exec($createTableSql . ", FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE");
            } catch (Exception $fkError) {
                // If foreign keys fail (e.g., tables don't exist yet), create without them
                error_log("Creating reference_letters table without foreign keys: " . $fkError->getMessage());
                $db->exec($createTableSql);
            }
            error_log("Reference letters table created successfully");
        }
    } catch (Exception $e) {
        // Try CREATE TABLE IF NOT EXISTS as fallback
        try {
            $db->exec("CREATE TABLE IF NOT EXISTS reference_letters (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                letter_type ENUM('accounting_finance', 'corporate', 'social') DEFAULT 'corporate',
                department VARCHAR(255) NULL,
                internship_type VARCHAR(100) NULL,
                reference_number VARCHAR(100) NULL,
                letter_date DATE NULL,
                supervisor_name VARCHAR(255) NOT NULL,
                supervisor_title VARCHAR(255) NOT NULL,
                organization_name VARCHAR(255) NOT NULL,
                supervisor_email VARCHAR(255) NULL,
                supervisor_phone VARCHAR(50) NULL,
                internship_duration VARCHAR(100) NULL,
                internship_start_date DATE NULL,
                internship_end_date DATE NULL,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                generated_at TIMESTAMP NULL,
                reviewed_by INT NULL,
                reviewed_at TIMESTAMP NULL,
                admin_notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_student_id (student_id),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Exception $e2) {
            error_log("Reference letters table creation error: " . $e2->getMessage());
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get all reference letters for this student
        $stmt = $db->prepare("
            SELECT * FROM reference_letters 
            WHERE student_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$userId]);
        $letters = $stmt->fetchAll();

        send_json_response([
            'success' => true,
            'data' => ['letters' => $letters]
        ]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Create new reference letter request
        $input = json_decode(file_get_contents('php://input'), true);

        $requiredFields = ['supervisor_name', 'supervisor_title', 'organization_name'];
        $missing = validate_required_fields($requiredFields, $input);

        if (!empty($missing)) {
            send_json_response([
                'success' => false,
                'message' => 'Missing required fields: ' . implode(', ', $missing)
            ], 400);
        }

        $supervisorName = sanitize_input($input['supervisor_name']);
        $supervisorTitle = sanitize_input($input['supervisor_title']);
        $organizationName = sanitize_input($input['organization_name']);
        $supervisorEmail = isset($input['supervisor_email']) ? sanitize_input($input['supervisor_email']) : null;
        $supervisorPhone = isset($input['supervisor_phone']) ? sanitize_input($input['supervisor_phone']) : null;
        $letterType = isset($input['letter_type']) ? sanitize_input($input['letter_type']) : 'corporate';
        $department = isset($input['department']) ? sanitize_input($input['department']) : null;
        $internshipType = isset($input['internship_type']) ? sanitize_input($input['internship_type']) : null;
        $internshipDuration = isset($input['internship_duration']) ? sanitize_input($input['internship_duration']) : null;
        $internshipStartDate = isset($input['internship_start_date']) ? sanitize_input($input['internship_start_date']) : null;
        $internshipEndDate = isset($input['internship_end_date']) ? sanitize_input($input['internship_end_date']) : null;

        // Validate email if provided
        if ($supervisorEmail && !validate_email($supervisorEmail)) {
            send_json_response([
                'success' => false,
                'message' => 'Invalid email address'
            ], 400);
        }

        // Check which columns exist in the table
        $columns = [];
        try {
            $columnCheck = $db->query("SHOW COLUMNS FROM reference_letters");
            if ($columnCheck) {
                while ($col = $columnCheck->fetch()) {
                    $columns[] = $col['Field'];
                }
            }
        } catch (Exception $e) {
            error_log("Error checking columns: " . $e->getMessage());
        }
        
        // Build INSERT statement based on available columns
        $insertFields = ['student_id', 'supervisor_name', 'supervisor_title', 'organization_name', 'status'];
        $insertValues = [$userId, $supervisorName, $supervisorTitle, $organizationName, 'pending'];
        
        // Add new columns if they exist
        if (in_array('letter_type', $columns)) {
            $insertFields[] = 'letter_type';
            $insertValues[] = $letterType;
        }
        if (in_array('department', $columns)) {
            $insertFields[] = 'department';
            $insertValues[] = $department;
        }
        if (in_array('internship_type', $columns)) {
            $insertFields[] = 'internship_type';
            $insertValues[] = $internshipType;
        }
        if (in_array('supervisor_email', $columns)) {
            $insertFields[] = 'supervisor_email';
            $insertValues[] = $supervisorEmail;
        }
        if (in_array('supervisor_phone', $columns)) {
            $insertFields[] = 'supervisor_phone';
            $insertValues[] = $supervisorPhone;
        }
        if (in_array('internship_duration', $columns)) {
            $insertFields[] = 'internship_duration';
            $insertValues[] = $internshipDuration;
        }
        if (in_array('internship_start_date', $columns)) {
            $insertFields[] = 'internship_start_date';
            $insertValues[] = $internshipStartDate ?: null;
        }
        if (in_array('internship_end_date', $columns)) {
            $insertFields[] = 'internship_end_date';
            $insertValues[] = $internshipEndDate ?: null;
        }
        
        $placeholders = str_repeat('?,', count($insertValues) - 1) . '?';
        $insertSql = "INSERT INTO reference_letters (" . implode(', ', $insertFields) . ") VALUES ($placeholders)";
        
        $stmt = $db->prepare($insertSql);
        $stmt->execute($insertValues);

        $letterId = $db->lastInsertId();

        send_json_response([
            'success' => true,
            'message' => 'Reference letter request submitted successfully',
            'data' => ['letter_id' => $letterId]
        ]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update reference letter request (only if pending)
        $input = json_decode(file_get_contents('php://input'), true);
        $letterId = $input['id'] ?? null;

        if (!$letterId) {
            send_json_response(['success' => false, 'message' => 'Letter ID is required'], 400);
        }

        // Check if letter exists and belongs to student
        $stmt = $db->prepare("SELECT * FROM reference_letters WHERE id = ? AND student_id = ?");
        $stmt->execute([$letterId, $userId]);
        $letter = $stmt->fetch();

        if (!$letter) {
            send_json_response(['success' => false, 'message' => 'Reference letter not found'], 404);
        }

        if ($letter['status'] !== 'pending') {
            send_json_response([
                'success' => false,
                'message' => 'Cannot update reference letter that is not pending'
            ], 400);
        }

        $supervisorName = isset($input['supervisor_name']) ? sanitize_input($input['supervisor_name']) : $letter['supervisor_name'];
        $supervisorTitle = isset($input['supervisor_title']) ? sanitize_input($input['supervisor_title']) : $letter['supervisor_title'];
        $organizationName = isset($input['organization_name']) ? sanitize_input($input['organization_name']) : $letter['organization_name'];
        $supervisorEmail = isset($input['supervisor_email']) ? sanitize_input($input['supervisor_email']) : $letter['supervisor_email'];
        $supervisorPhone = isset($input['supervisor_phone']) ? sanitize_input($input['supervisor_phone']) : $letter['supervisor_phone'];
        $internshipDuration = isset($input['internship_duration']) ? sanitize_input($input['internship_duration']) : $letter['internship_duration'];
        $internshipStartDate = isset($input['internship_start_date']) ? sanitize_input($input['internship_start_date']) : $letter['internship_start_date'];
        $internshipEndDate = isset($input['internship_end_date']) ? sanitize_input($input['internship_end_date']) : $letter['internship_end_date'];

        $stmt = $db->prepare("
            UPDATE reference_letters 
            SET supervisor_name = ?, supervisor_title = ?, organization_name = ?, 
                supervisor_email = ?, supervisor_phone = ?, internship_duration = ?,
                internship_start_date = ?, internship_end_date = ?
            WHERE id = ? AND student_id = ?
        ");

        $stmt->execute([
            $supervisorName,
            $supervisorTitle,
            $organizationName,
            $supervisorEmail,
            $supervisorPhone,
            $internshipDuration,
            $internshipStartDate ?: null,
            $internshipEndDate ?: null,
            $letterId,
            $userId
        ]);

        send_json_response([
            'success' => true,
            'message' => 'Reference letter updated successfully'
        ]);
    }

} catch (Exception $e) {
    error_log("Reference letters error: " . $e->getMessage());
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>

