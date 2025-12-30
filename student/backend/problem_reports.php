<?php
require_once __DIR__ . '/../../database/config.php';
require_once __DIR__ . '/../../api/notification_service.php';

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
        error_log("problem_reports ensureAutoIncrement failed for {$table}: " . $e->getMessage());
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
    ensureAutoIncrement($db, 'problem_reports');
    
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
    
    // Ensure problem_reports table has admin_response column for replies and make reason_for_change nullable
    try { 
        $db->exec("ALTER TABLE problem_reports ADD COLUMN admin_response TEXT NULL"); 
    } catch (Exception $e) {}
    try { 
        $db->exec("ALTER TABLE problem_reports MODIFY COLUMN reason_for_change TEXT NULL"); 
    } catch (Exception $e) {}
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get student's queries (problem reports)
        $stmt = $db->prepare("
            SELECT pr.*, 
                   a.name as admin_name
            FROM problem_reports pr
            LEFT JOIN admin a ON pr.admin_id = a.id
            WHERE pr.student_id = ?
            ORDER BY pr.created_at DESC
        ");
        $stmt->execute([$user['id']]);
        $queries = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'data' => [
                'problem_reports' => $queries,
                'total' => count($queries)
            ]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Submit new query (question)
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            send_json_response(['success' => false, 'message' => 'Invalid JSON data'], 400);
        }
        
        $required_fields = ['problem_title', 'problem_description'];
        $missing_fields = validate_required_fields($required_fields, $input);
        
        if (!empty($missing_fields)) {
            send_json_response([
                'success' => false, 
                'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
            ], 400);
        }
        
        // Get registration form if exists (optional now)
        $stmt = $db->prepare("SELECT * FROM internship_registration_forms WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id']]);
        $registrationForm = $stmt->fetch();
        $registrationFormId = $registrationForm ? $registrationForm['id'] : null;
        
        // Create query (problem report) - reason_for_change is optional for queries
        $insertSql = "
            INSERT INTO problem_reports (
                student_id, registration_form_id, problem_title, problem_description, 
                reason_for_change, status, created_at
            ) VALUES (?, ?, ?, ?, ?, 'pending', NOW())
        ";
        $insertParams = [
            $user['id'],
            $registrationFormId,
            sanitize_input($input['problem_title']),
            sanitize_input($input['problem_description']),
            '' // Empty string for reason_for_change since it's now a query system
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
                    ensureAutoIncrement($db, 'problem_reports', true);
                    continue;
                }
                throw $e;
            }
        }
        
        $queryId = $db->lastInsertId();
        
        // Send notifications
        try {
            $notificationService = new NotificationService();
            $notificationService->notifyAdminProblemReport($user['id'], $queryId);
        } catch (Exception $e) {
            error_log("Failed to send query notifications: " . $e->getMessage());
        }
        
        send_json_response([
            'success' => true,
            'message' => 'Your question has been submitted successfully. Admin will respond soon.',
            'data' => [
                'problem_report_id' => $queryId
            ]
        ]);
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
