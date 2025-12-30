<?php
require_once __DIR__ . '/../../database/config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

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
        error_log("Post internship ensureAutoIncrement failed for {$table}: " . $e->getMessage());
    }

    $checked[$table] = true;
}

// Get token from Authorization / X-Auth-Token / ?token=...
$token = get_auth_token();
if (!$token) {
    send_json_response(['success' => false, 'message' => 'Token required'], 401);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    // Ensure our critical tables have a proper AUTO_INCREMENT primary key
    // so new rows don't try to insert id = 0 (which causes duplicate key errors)
    ensureAutoIncrement($db, 'internships');
    ensureAutoIncrement($db, 'notifications');
    
    // Decode token to get user ID
    $tokenData = base64_decode($token);
    $tokenParts = explode('|', $tokenData);
    
    if (count($tokenParts) < 2) {
        send_json_response(['success' => false, 'message' => 'Invalid token format'], 401);
    }
    
    $userId = $tokenParts[0];
    $userEmail = $tokenParts[1];
    
    // Verify admin
    $stmt = $db->prepare("SELECT * FROM admin WHERE id = ? AND email = ?");
    $stmt->execute([$userId, $userEmail]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        send_json_response(['success' => false, 'message' => 'Invalid token'], 401);
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Best-effort: ensure required columns exist
        try { $db->exec("ALTER TABLE internships ADD COLUMN department VARCHAR(100) NULL"); } catch (Exception $e) { /* ignore */ }
        try { $db->exec("ALTER TABLE internships ADD COLUMN term VARCHAR(20) NULL"); } catch (Exception $e) { /* ignore */ }
        try { $db->exec("ALTER TABLE internships ADD COLUMN industry VARCHAR(100) NULL"); } catch (Exception $e) { /* ignore */ }
        // Relax legacy NOT NULL constraints so removed fields can be null
        try { $db->exec("ALTER TABLE internships MODIFY COLUMN start_date DATE NULL"); } catch (Exception $e) { /* ignore */ }
        try { $db->exec("ALTER TABLE internships MODIFY COLUMN end_date DATE NULL"); } catch (Exception $e) { /* ignore */ }
        try { $db->exec("ALTER TABLE internships MODIFY COLUMN stipend DECIMAL(10,2) NULL"); } catch (Exception $e) { /* ignore */ }
        
        // Validate required fields (include department)
        $requiredFields = ['title', 'company_name', 'industry', 'location', 'department', 'term', 'duration', 'application_deadline', 'description', 'requirements'];
        $missingFields = validate_required_fields($requiredFields, $input);
        
        if (!empty($missingFields)) {
            send_json_response(['success' => false, 'message' => 'Missing required fields: ' . implode(', ', $missingFields)], 400);
        }
        
        // Sanitize input data
        $title = sanitize_input($input['title']);
        $companyName = sanitize_input($input['company_name']);
        $location = sanitize_input($input['location']);
        $department = sanitize_input($input['department']);
        $duration = sanitize_input($input['duration']);
        $term = sanitize_input($input['term']);
        $startDate = isset($input['start_date']) ? sanitize_input($input['start_date']) : null;
        $endDate = isset($input['end_date']) ? sanitize_input($input['end_date']) : null;
        $applicationDeadline = sanitize_input($input['application_deadline']);
        $applicationUrl = isset($input['application_url']) ? sanitize_input($input['application_url']) : null;
        $description = sanitize_input($input['description']);
        $requirements = sanitize_input($input['requirements']);
        $stipend = null; // stipend removed
        $industry = sanitize_input($input['industry']);
        $maxApplications = isset($input['max_applications']) && !empty($input['max_applications']) ? (int)$input['max_applications'] : 50;
        
        // Validate dates
        $startDateTime = $startDate ? new DateTime($startDate) : null;
        $endDateTime = $endDate ? new DateTime($endDate) : null;
        $deadlineDateTime = new DateTime($applicationDeadline);
        $now = new DateTime();
        
        // start/end date no longer required
        
        if ($deadlineDateTime <= $now) {
            send_json_response(['success' => false, 'message' => 'Application deadline must be in the future'], 400);
        }
        
        // Normalize date formats to YYYY-MM-DD for MySQL
        $startDate = $startDateTime ? $startDateTime->format('Y-m-d') : null;
        $endDate = $endDateTime ? $endDateTime->format('Y-m-d') : null;
        $applicationDeadline = $deadlineDateTime->format('Y-m-d');

        // Insert internship (now includes department)
        $stmt = $db->prepare("INSERT INTO internships (
                title, company_name, industry, department, term, location, description, requirements,
                duration, start_date, end_date, application_deadline,
                application_url, max_applications, posted_by_admin_id, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())");
        
        try {
            $result = $stmt->execute([
                $title, $companyName, $industry, $department, $term, $location, $description, $requirements,
                $duration, $startDate, $endDate, $applicationDeadline,
                $applicationUrl, $maxApplications, $admin['id']
            ]);
        } catch (Exception $e) {
            send_json_response(['success' => false, 'message' => 'DB error: ' . $e->getMessage()], 500);
        }
        
        if ($result) {
            $internshipId = $db->lastInsertId();
            
            // Send notification to all students about new internship
            $stmt = $db->prepare("INSERT INTO notifications (student_id, user_id, user_type, title, message, created_at)
                SELECT id, id, 'student', ?, ?, NOW() FROM students");
            $stmt->execute([
                'New Internship Posted',
                "A new internship '{$title}' at {$companyName} has been posted. Check it out and apply before the deadline!"
            ]);
            
            send_json_response([
                'success' => true, 
                'message' => 'Internship posted successfully',
                'data' => ['internship_id' => $internshipId]
            ]);
        } else {
            send_json_response(['success' => false, 'message' => 'Failed to post internship'], 500);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get all internships posted by admin
        $stmt = $db->prepare("SELECT * FROM internships WHERE posted_by_admin_id = ? ORDER BY created_at DESC");
        $stmt->execute([$admin['id']]);
        $internships = $stmt->fetchAll();
        
        send_json_response([
            'success' => true,
            'data' => ['internships' => $internships]
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Update internship
        $internshipId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if (!$internshipId) {
            send_json_response(['success' => false, 'message' => 'Internship ID required'], 400);
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Check if admin owns this internship
        $stmt = $db->prepare("SELECT * FROM internships WHERE id = ? AND posted_by_admin_id = ?");
        $stmt->execute([$internshipId, $admin['id']]);
        $internship = $stmt->fetch();
        
        if (!$internship) {
            send_json_response(['success' => false, 'message' => 'Internship not found or access denied'], 404);
        }
        
        // Build update query dynamically
        $updateFields = [];
        $updateValues = [];
        
        $allowedFields = ['title', 'company_name', 'department', 'location', 'description', 'requirements', 'duration', 'stipend', 'start_date', 'end_date', 'application_deadline', 'application_url', 'max_applications', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "{$field} = ?";
                if ($field === 'stipend' && empty($input[$field])) {
                    $updateValues[] = null;
                } else {
                    $updateValues[] = sanitize_input($input[$field]);
                }
            }
        }
        
        if (empty($updateFields)) {
            send_json_response(['success' => false, 'message' => 'No fields to update'], 400);
        }
        
        $updateValues[] = $internshipId;
        $updateQuery = "UPDATE internships SET " . implode(', ', $updateFields) . ", updated_at = NOW() WHERE id = ?";
        
        $stmt = $db->prepare($updateQuery);
        $result = $stmt->execute($updateValues);
        
        if ($result) {
            send_json_response(['success' => true, 'message' => 'Internship updated successfully']);
        } else {
            send_json_response(['success' => false, 'message' => 'Failed to update internship'], 500);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Delete internship
        $internshipId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if (!$internshipId) {
            send_json_response(['success' => false, 'message' => 'Internship ID required'], 400);
        }
        
        // Check if admin owns this internship
        $stmt = $db->prepare("SELECT * FROM internships WHERE id = ? AND posted_by_admin_id = ?");
        $stmt->execute([$internshipId, $admin['id']]);
        $internship = $stmt->fetch();
        
        if (!$internship) {
            send_json_response(['success' => false, 'message' => 'Internship not found or access denied'], 404);
        }
        
        $stmt = $db->prepare("DELETE FROM internships WHERE id = ?");
        $result = $stmt->execute([$internshipId]);
        
        if ($result) {
            send_json_response(['success' => true, 'message' => 'Internship deleted successfully']);
        } else {
            send_json_response(['success' => false, 'message' => 'Failed to delete internship'], 500);
        }
    }
    
} catch (Exception $e) {
    send_json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
?>
